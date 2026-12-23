<?php
/**
 * PDF catalog generator for Royal Woo2PDF.
 *
 * Queries WooCommerce products in chunks, groups them by category without duplicates,
 * supports Bengali shaping via Hind Siliguri, handles WebP conversion, renders one of
 * four visual templates in Grid or Price List layout, and saves atomically.
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RW2P_Generator
 */
class RW2P_Generator {

	/**
	 * Chunk size for product queries.
	 *
	 * @var int
	 */
	const CHUNK_SIZE = 100;

	/**
	 * Flag to prevent recursive cron scheduling during generation.
	 *
	 * @var bool
	 */
	public static $is_generating = false;

	/**
	 * Temporary image files created during the current run.
	 *
	 * @var array
	 */
	private $temp_files = array();

	/**
	 * Resolved image path cache keyed by attachment ID.
	 *
	 * @var array
	 */
	private $image_cache = array();

	/**
	 * Settings for the current generation run.
	 *
	 * @var array
	 */
	private $settings = array();

	/**
	 * Return the estimated product count that will be included with current settings.
	 *
	 * @param array|null $settings Optional settings array.
	 * @return int
	 */
	public static function count_included_products( $settings = null ) {
		if ( ! rw2p_is_woocommerce_active() ) {
			return 0;
		}

		if ( null === $settings ) {
			$settings = RW2P_Settings::get_all();
		}

		$instance = new self();
		$terms    = $instance->get_included_categories( $settings );
		if ( empty( $terms ) ) {
			return 0;
		}

		$term_ids = wp_list_pluck( $terms, 'term_id' );
		$args     = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => false,
			'tax_query'      => $instance->build_base_tax_query( $settings, $term_ids ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		);

		$meta_query = $instance->build_base_meta_query( $settings );
		if ( ! empty( $meta_query ) ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$query = new WP_Query( $args );
		return (int) $query->found_posts;
	}

	/**
	 * Convert ASCII digits (0-9) to Bengali digits.
	 *
	 * @param string|int|float $value Input value.
	 * @return string
	 */
	public static function to_bangla_numerals( $value ) {
		static $en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		static $bn = array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' );
		return str_replace( $en, $bn, (string) $value );
	}

	/**
	 * Convert Bengali digits to ASCII digits for URLs and phone links.
	 *
	 * @param string|int|float $value Input value.
	 * @return string
	 */
	public static function to_ascii_numerals( $value ) {
		static $bn = array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' );
		static $en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		return str_replace( $bn, $en, (string) $value );
	}

	/**
	 * Build a clean tel: URI from a phone number string.
	 *
	 * @param string $phone Phone number from settings.
	 * @return string tel: URI or empty string when no digits exist.
	 */
	public static function build_tel_url( $phone ) {
		$normalized = trim( self::to_ascii_numerals( (string) $phone ) );
		if ( '' === $normalized ) {
			return '';
		}
		$has_plus = ( 0 === strpos( $normalized, '+' ) );
		$digits   = preg_replace( '/\D+/', '', $normalized );
		if ( '' === $digits ) {
			return '';
		}
		return 'tel:' . ( $has_plus ? '+' : '' ) . $digits;
	}

	/**
	 * Build a clean wa.me chat URL from a WhatsApp number string.
	 *
	 * @param string $whatsapp_number WhatsApp number from settings.
	 * @return string HTTPS wa.me URL or empty string when no digits exist.
	 */
	public static function build_whatsapp_url( $whatsapp_number ) {
		$digits = preg_replace( '/\D+/', '', self::to_ascii_numerals( (string) $whatsapp_number ) );
		if ( '' === $digits ) {
			return '';
		}
		return 'https://wa.me/' . $digits;
	}

	/**
	 * Truncate text cleanly at a UTF-8 word boundary.
	 *
	 * @param string $text      Cleaned plain text.
	 * @param int    $max_chars Maximum characters (0 = keep full text).
	 * @return string
	 */
	public static function truncate_words( $text, $max_chars = 110 ) {
		$text      = trim( (string) $text );
		$max_chars = absint( $max_chars );
		if ( '' === $text || 0 === $max_chars || mb_strlen( $text, 'UTF-8' ) <= $max_chars ) {
			return $text;
		}

		$limit   = max( 1, $max_chars - 3 );
		$snippet = mb_substr( $text, 0, $limit, 'UTF-8' );
		$next    = mb_substr( $text, $limit, 1, 'UTF-8' );

		// Backtrack to the last space so words are never chopped mid-word.
		if ( '' !== $next && ! preg_match( '/\s/u', $next ) ) {
			$last_space = mb_strrpos( $snippet, ' ', 0, 'UTF-8' );
			if ( false !== $last_space && $last_space >= (int) floor( $limit * 0.5 ) ) {
				$snippet = mb_substr( $snippet, 0, $last_space, 'UTF-8' );
			}
		}

		return rtrim( $snippet, " \t\n\r\0\x0B.,;:-" ) . '...';
	}

	/**
	 * Build a wa.me order URL for a product item.
	 *
	 * @param array  $item             Product item data (name, sku, price_text, url).
	 * @param string $whatsapp_number  Shop WhatsApp number from settings.
	 * @param string $message_template Message template supporting {name}, {sku}, {price}, {url}.
	 * @return string URL or empty string if WhatsApp number has no digits.
	 */
	public static function build_whatsapp_order_url( $item, $whatsapp_number, $message_template = '' ) {
		$base_url = self::build_whatsapp_url( $whatsapp_number );
		if ( '' === $base_url ) {
			return '';
		}

		$template = trim( (string) $message_template );
		if ( '' === $template ) {
			$template = __( 'Hello, I would like to order: {name} ({price})', 'royal-woo2pdf' );
		}

		$sku = isset( $item['sku'] ) && '' !== trim( (string) $item['sku'] ) ? trim( (string) $item['sku'] ) : '-';
		$msg = str_replace(
			array( '{name}', '{sku}', '{price}', '{url}' ),
			array(
				isset( $item['name'] ) ? (string) $item['name'] : '',
				$sku,
				isset( $item['price_text'] ) ? (string) $item['price_text'] : '',
				isset( $item['url'] ) ? (string) $item['url'] : '',
			),
			$template
		);

		return $base_url . '?text=' . rawurlencode( $msg );
	}

	/**
	 * Generate a new catalog PDF and save both dated file and latest.pdf.
	 *
	 * @param array|null $override_settings Optional settings override (used for testing).
	 * @param string     $trigger           Trigger source label (manual, cron, debounce).
	 * @return array|WP_Error Result array on success, WP_Error on failure.
	 */
	public static function generate( $override_settings = null, $trigger = 'manual' ) {
		if ( ! rw2p_is_woocommerce_active() ) {
			return new WP_Error(
				'rw2p_wc_missing',
				__( 'WooCommerce must be active before generating a product catalog.', 'royal-woo2pdf' )
			);
		}

		$instance = new self();
		return $instance->run( $override_settings, $trigger, false );
	}

	/**
	 * Generate a lightweight first-page sample PDF in memory without touching saved files.
	 *
	 * @param array|null $override_settings Optional settings override.
	 * @return array|WP_Error Array containing pdf_binary on success, WP_Error on failure.
	 */
	public static function preview( $override_settings = null ) {
		if ( ! rw2p_is_woocommerce_active() ) {
			return new WP_Error(
				'rw2p_wc_missing',
				__( 'WooCommerce must be active before previewing a product catalog.', 'royal-woo2pdf' )
			);
		}

		$instance = new self();
		return $instance->run( $override_settings, 'preview', true );
	}

	/**
	 * Execute the generation pipeline.
	 *
	 * @param array|null $override_settings Optional settings override.
	 * @param string     $trigger           Trigger label.
	 * @param bool       $is_preview        When true, builds a sample PDF without saving files.
	 * @return array|WP_Error
	 */
	private function run( $override_settings = null, $trigger = 'manual', $is_preview = false ) {
		$start_time = microtime( true );

		$autoload = RW2P_PLUGIN_DIR . 'vendor/autoload.php';
		if ( ! file_exists( $autoload ) ) {
			return new WP_Error(
				'rw2p_missing_vendor',
				__( 'The bundled mPDF library (vendor/autoload.php) is missing. Please install the full release ZIP.', 'royal-woo2pdf' )
			);
		}
		require_once $autoload;

		if ( ! class_exists( '\Mpdf\Mpdf' ) ) {
			return new WP_Error(
				'rw2p_mpdf_missing',
				__( 'Could not load the mPDF class. Please reinstall the plugin from the release ZIP.', 'royal-woo2pdf' )
			);
		}

		require_once RW2P_PLUGIN_DIR . 'includes/class-rw2p-mpdf.php';

		$dir_check = RW2P_Storage::ensure_output_dir();
		if ( is_wp_error( $dir_check ) ) {
			return $dir_check;
		}

		$this->settings = is_array( $override_settings )
			? wp_parse_args( $override_settings, RW2P_Settings::get_defaults() )
			: RW2P_Settings::get_all();

		$this->raise_limits();

		self::$is_generating = true;
		$temp_pdf_path       = '';

		try {
			$categories = $this->get_included_categories( $this->settings );
			if ( empty( $categories ) ) {
				return new WP_Error(
					'rw2p_no_categories',
					__( 'No product categories match your current category filter settings.', 'royal-woo2pdf' )
				);
			}

			$mpdf          = $this->create_mpdf_instance();
			$palette       = $this->build_palette();
			$use_bn        = ! empty( $this->settings['use_bangla_numerals'] );
			$enable_toc    = ! empty( $this->settings['show_toc_page'] ) && ! $is_preview;
			$toc_style     = ( isset( $this->settings['toc_style'] ) && 'thumbnails' === $this->settings['toc_style'] ) ? 'thumbnails' : 'list';
			$is_landscape  = ( 'landscape' === $this->settings['paper'] );
			$generated_at  = current_time( 'Y-m-d H:i:s' );
			$display_date  = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $generated_at ) );
			if ( $use_bn ) {
				$display_date = self::to_bangla_numerals( $display_date );
			}
			$logo_path     = $this->resolve_image_path( absint( $this->settings['logo_id'] ), 'medium' );
			$header_logo   = $this->resolve_image_path( absint( $this->settings['logo_id'] ), 'thumbnail' );
			$layout        = ( 'list' === $this->settings['layout'] ) ? 'list' : 'grid';
			$columns       = in_array( absint( $this->settings['grid_columns'] ), array( 2, 3, 4 ), true ) ? absint( $this->settings['grid_columns'] ) : 3;
			$template_slug = $this->settings['catalog_template'];
			$cover_design  = RW2P_Settings::resolve_cover_design( $this->settings['cover_design'] ?? 'auto', $template_slug );
			$preview_limit = ( 'list' === $layout ) ? 10 : ( $columns * 2 );

			$common_ctx = array(
				'settings'      => $this->settings,
				'palette'       => $palette,
				'template_slug' => $template_slug,
				'cover_design'  => $cover_design,
				'logo_path'     => $logo_path,
				'header_logo'   => $header_logo ? $header_logo : $logo_path,
				'display_date'  => $display_date,
				'layout'        => $layout,
				'columns'       => $columns,
			);

			// Build stylesheet.
			$stylesheet = $this->build_stylesheet( $palette, $template_slug, $columns, $layout );
			$mpdf->WriteHTML( $stylesheet, \Mpdf\HTMLParserMode::HEADER_CSS );

			// Prepare running header and footer HTML.
			$header_html = $this->render_template( 'pdf-header.php', $common_ctx );
			$footer_html = $this->render_template( 'pdf-footer.php', $common_ctx );

			// Cover page (full-bleed A4 with zero margins and no running header/footer).
			if ( ! empty( $this->settings['show_cover_page'] ) ) {
				$dim = RW2P_Cover::get_dimensions( ( 'landscape' === $this->settings['paper'] ) ? 'landscape' : 'portrait' );
				$mpdf->SetHTMLHeader( '' );
				$mpdf->SetHTMLFooter( '' );
				$mpdf->AddPage( '', '', '', '', '', 0, 0, 0, 0, 0, 0 );

				$svg_markup = RW2P_Cover::build_svg( $cover_design, $palette, $dim['is_landscape'] ? 'landscape' : 'portrait' );
				$svg_path   = RW2P_Storage::get_temp_dir() . 'cover-' . wp_generate_password( 10, false ) . '.svg';
				if ( false !== file_put_contents( $svg_path, $svg_markup ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
					$this->temp_files[] = $svg_path;
					$mpdf->Image( $svg_path, 0, 0, $dim['w'], $dim['h'], 'svg', '', true, false );
				}

				$cover_html = $this->render_template( 'pdf-cover.php', $common_ctx );
				$mpdf->WriteFixedPosHTML( $cover_html, 0, 0, $dim['w'], $dim['h'], 'visible' );

				// mPDF applies SetHTMLHeader on the NEXT page and SetHTMLFooter on the CURRENT page.
				$mpdf->SetHTMLHeader( $header_html );
				$mpdf->AddPage( '', '', '', '', '', 10, 10, 24, 18, 6, 6 );
				$mpdf->SetHTMLFooter( $footer_html );
			} else {
				$mpdf->SetHTMLHeader( $header_html );
				$mpdf->SetHTMLFooter( $footer_html );
			}

			// Render products grouped by category in chunks.
			$seen_product_ids = array();
			$total_items      = 0;
			$total_products   = 0;
			$first_category   = true;
			$cat_break        = ! empty( $this->settings['category_page_break'] );
			$tpl_file         = ( 'list' === $layout ) ? 'pdf-list.php' : 'pdf-grid.php';
			$toc_entries      = array();
			$toc_entry_map    = array();

			foreach ( $categories as $term ) {
				$cat_items_rendered = 0;
				$cat_first_img_id   = 0;
				$cat_first_img_path = '';
				$page               = 1;
				$pending_items      = array();
				$heading_written    = false;
				$batch_index        = 0;

				do {
					$query_args = $this->build_category_query_args( $term->term_id, $this->settings, $page, $is_preview );
					$query      = new WP_Query( $query_args );
					$ids        = $query->posts;
					$max_pages  = (int) $query->max_num_pages;

					if ( empty( $ids ) ) {
						break;
					}

					foreach ( $ids as $product_id ) {
						$product_id = (int) $product_id;
						if ( isset( $seen_product_ids[ $product_id ] ) ) {
							continue;
						}
						$seen_product_ids[ $product_id ] = true;

						$product = wc_get_product( $product_id );
						if ( ! $product || 'publish' !== $product->get_status() ) {
							continue;
						}

						if ( 'hidden' === $product->get_catalog_visibility() ) {
							continue;
						}

						$items = $this->build_items_for_product( $product, $term );
						if ( empty( $items ) ) {
							continue;
						}

						$total_products++;
						foreach ( $items as $item ) {
							if ( 0 === $cat_first_img_id && '' === $cat_first_img_path && $enable_toc && 'thumbnails' === $toc_style ) {
								if ( ! empty( $item['image_path'] ) ) {
									$cat_first_img_path = $item['image_path'];
								} elseif ( ! empty( $item['image_id'] ) ) {
									$cat_first_img_id = absint( $item['image_id'] );
								}
							}
							$pending_items[] = $item;
							$cat_items_rendered++;
							$total_items++;
							if ( $is_preview && $total_items >= $preview_limit ) {
								break;
							}
						}

						// Flush HTML in small batches to keep mPDF memory usage low.
						$flush_threshold = ( 'list' === $layout ) ? 20 : ( $columns * 4 );
						if ( count( $pending_items ) >= $flush_threshold ) {
							if ( ! $heading_written ) {
								if ( ! $first_category && $cat_break && ! $is_preview ) {
									$mpdf->AddPage();
								}
								$mpdf->WriteHTML( $this->render_category_heading( $term, $palette, $template_slug ), \Mpdf\HTMLParserMode::HTML_BODY );
								$heading_written = true;
								$first_category  = false;
							}

							$batch_ctx = array_merge(
								$common_ctx,
								array(
									'items'      => $pending_items,
									'category'   => $term,
									'show_thead' => ( 0 === $batch_index ),
								)
							);
							$mpdf->WriteHTML( $this->render_template( $tpl_file, $batch_ctx ), \Mpdf\HTMLParserMode::HTML_BODY );
							$pending_items = array();
							$batch_index++;
						}

						if ( $is_preview && $total_items >= $preview_limit ) {
							break;
						}
					}

					if ( $is_preview && $total_items >= $preview_limit ) {
						break;
					}

					// Free memory between chunks.
					wp_cache_flush_group( 'posts' );
					$page++;
				} while ( $page <= $max_pages );

				// Flush remaining items for this category.
				if ( ! empty( $pending_items ) ) {
					if ( ! $heading_written ) {
						if ( ! $first_category && $cat_break && ! $is_preview ) {
							$mpdf->AddPage();
						}
						$mpdf->WriteHTML( $this->render_category_heading( $term, $palette, $template_slug ), \Mpdf\HTMLParserMode::HTML_BODY );
						$first_category = false;
					}

					$batch_ctx = array_merge(
						$common_ctx,
						array(
							'items'      => $pending_items,
							'category'   => $term,
							'show_thead' => ( 0 === $batch_index ),
						)
					);
					$mpdf->WriteHTML( $this->render_template( $tpl_file, $batch_ctx ), \Mpdf\HTMLParserMode::HTML_BODY );
				}

				if ( $enable_toc && $cat_items_rendered > 0 ) {
					$term_id   = (int) $term->term_id;
					$cat_thumb = '';
					if ( 'thumbnails' === $toc_style ) {
						$term_thumb_id = absint( get_term_meta( $term_id, 'thumbnail_id', true ) );
						if ( $term_thumb_id ) {
							$cat_thumb = $this->resolve_image_path( $term_thumb_id, 'medium' );
						}
						if ( '' === $cat_thumb && '' !== $cat_first_img_path ) {
							$cat_thumb = $cat_first_img_path;
						}
						if ( '' === $cat_thumb && $cat_first_img_id ) {
							$cat_thumb = $this->resolve_image_path( $cat_first_img_id, 'medium' );
						}
					}
					$toc_entry_map[ $term_id ] = count( $toc_entries );
					$toc_entries[]             = array(
						'term_id'    => $term_id,
						'name'       => $term->name,
						'count'      => $cat_items_rendered,
						'image_path' => $cat_thumb,
						'page'       => 0,
					);
				}

				if ( $is_preview && $total_items >= $preview_limit ) {
					break;
				}
			}

			if ( 0 === $total_items ) {
				return new WP_Error(
					'rw2p_no_products',
					__( 'No visible published products matched your filters. Please check your category and stock settings.', 'royal-woo2pdf' )
				);
			}

			// Render Table of Contents pages at the end with exact anchor page numbers, then move right after cover page.
			if ( $enable_toc && ! empty( $toc_entries ) ) {
				if ( 'thumbnails' === $toc_style ) {
					$per_page = $is_landscape ? 8 : 12;
				} else {
					$per_page = $is_landscape ? 12 : 19;
				}

				$toc_chunks      = array_chunk( $toc_entries, $per_page );
				$toc_page_count  = count( $toc_chunks );
				$toc_target_page = ! empty( $this->settings['show_cover_page'] ) ? 2 : 1;

				foreach ( $toc_entries as $i => $entry ) {
					$body_page = $mpdf->get_anchor_page( 'rw2p-cat-' . $entry['term_id'] );
					if ( $body_page < 1 ) {
						$body_page = $toc_target_page;
					}
					$toc_entries[ $i ]['page'] = $body_page + $toc_page_count;
				}

				$toc_chunks     = array_chunk( $toc_entries, $per_page );
				$toc_start_page = (int) $mpdf->page + 1;
				$start_num      = 1;

				foreach ( $toc_chunks as $chunk_idx => $chunk ) {
					$mpdf->AddPage( '', '', '', '', '', 10, 10, 24, 18, 6, 6 );
					$toc_ctx = array_merge(
						$common_ctx,
						array(
							'toc_entries'     => $chunk,
							'toc_style'       => $toc_style,
							'toc_page_index'  => $chunk_idx,
							'toc_total_pages' => $toc_page_count,
							'toc_start_num'   => $start_num,
							'total_cats'      => count( $toc_entries ),
							'total_products'  => $total_items,
							'is_landscape'    => $is_landscape,
						)
					);
					$mpdf->WriteHTML( $this->render_template( 'pdf-toc.php', $toc_ctx ), \Mpdf\HTMLParserMode::HTML_BODY );
					$start_num += count( $chunk );
				}

				$toc_end_page = (int) $mpdf->page;
				$mpdf->MovePages( $toc_target_page, $toc_start_page, $toc_end_page );
			}

			$page_count = (int) $mpdf->page;

			if ( $is_preview ) {
				$pdf_binary = $mpdf->Output( '', \Mpdf\Output\Destination::STRING_RETURN );
				return array(
					'pdf_binary'    => $pdf_binary,
					'product_count' => $total_products,
					'item_count'    => $total_items,
					'page_count'    => $page_count,
					'elapsed'       => round( microtime( true ) - $start_time, 2 ),
				);
			}

			// Write PDF to a temp file first so latest.pdf is never half-written.
			$temp_pdf_path = RW2P_Storage::get_temp_dir() . 'build-' . wp_generate_password( 12, false ) . '.pdf';
			$mpdf->Output( $temp_pdf_path, \Mpdf\Output\Destination::FILE );

			$saved = RW2P_Storage::commit_pdf( $temp_pdf_path );
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}

			// Delete old dated files beyond retention limit (never deletes latest.pdf).
			$deleted_old = RW2P_Storage::cleanup_old_files( absint( $this->settings['keep_dated_files'] ) );
			$elapsed     = round( microtime( true ) - $start_time, 2 );

			$result = array(
				'product_count'  => $total_products,
				'item_count'     => $total_items,
				'page_count'     => $page_count,
				'file_size'      => $saved['file_size'],
				'file_size_h'    => size_format( $saved['file_size'], 2 ),
				'elapsed'        => $elapsed,
				'dated_filename' => $saved['dated_filename'],
				'dated_url'      => $saved['dated_url'],
				'latest_url'     => $saved['latest_url'],
				'generated_at'   => $generated_at,
				'display_date'   => $display_date,
				'deleted_old'    => $deleted_old,
				'trigger'        => sanitize_key( $trigger ),
				'template'       => $template_slug,
				'layout'         => $layout,
			);

			update_option( RW2P_LAST_META_KEY, $result, false );

			return $result;
		} catch ( \Throwable $e ) {
			return new WP_Error(
				'rw2p_generation_failed',
				sprintf(
					/* translators: %s: error message */
					__( 'PDF generation failed: %s', 'royal-woo2pdf' ),
					$e->getMessage()
				)
			);
		} finally {
			self::$is_generating = false;
			RW2P_Storage::safe_unlink( $temp_pdf_path );
			$this->cleanup_temp_images();
		}
	}

	/**
	 * Raise PHP execution time and memory limits when allowed by the server.
	 *
	 * @return void
	 */
	private function raise_limits() {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		if ( function_exists( 'wp_raise_memory_limit' ) ) {
			wp_raise_memory_limit( 'admin' );
		}
		$current = ini_get( 'memory_limit' );
		if ( $current && wp_convert_hr_to_bytes( $current ) < 512 * MB_IN_BYTES ) {
			@ini_set( 'memory_limit', '512M' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.IniSet.memory_limit_Disallowed
		}
	}

	/**
	 * Create and configure the mPDF instance with Hind Siliguri Bengali font.
	 *
	 * @return \Mpdf\Mpdf
	 * @throws \Mpdf\MpdfException On mPDF initialization error.
	 */
	private function create_mpdf_instance() {
		$default_config = ( new \Mpdf\Config\ConfigVariables() )->getDefaults();
		$font_dirs      = $default_config['fontDir'];

		$default_font_config = ( new \Mpdf\Config\FontVariables() )->getDefaults();
		$font_data           = $default_font_config['fontdata'];

		$custom_font_dir = RW2P_PLUGIN_DIR . 'assets/fonts';
		if ( is_dir( $custom_font_dir ) ) {
			$font_dirs[] = $custom_font_dir;
		}

		$font_data['hindsiliguri'] = array(
			'R'      => 'HindSiliguri-Regular.ttf',
			'B'      => 'HindSiliguri-Bold.ttf',
			'useOTL' => 0xFF,
		);

		$is_landscape = ( 'landscape' === $this->settings['paper'] );
		$format       = $is_landscape ? 'A4-L' : 'A4';
		$has_cover    = ! empty( $this->settings['show_cover_page'] );

		$temp_dir = RW2P_Storage::get_temp_dir() . 'mpdf';
		if ( ! is_dir( $temp_dir ) ) {
			wp_mkdir_p( $temp_dir );
		}

		$mpdf = new RW2P_Mpdf(
			array(
				'mode'              => 'utf-8',
				'format'            => $format,
				'margin_left'       => $has_cover ? 0 : 10,
				'margin_right'      => $has_cover ? 0 : 10,
				'margin_top'        => $has_cover ? 0 : 24,
				'margin_bottom'     => $has_cover ? 0 : 18,
				'margin_header'     => $has_cover ? 0 : 6,
				'margin_footer'     => $has_cover ? 0 : 6,
				'fontDir'           => $font_dirs,
				'fontdata'          => $font_data,
				'default_font'      => 'hindsiliguri',
				'autoScriptToLang'  => false,
				'autoLangToFont'    => false,
				'tempDir'           => $temp_dir,
				'default_font_size' => 9,
				'useSubstitutions'  => true,
				'simpleTables'      => true,
				'packTableData'     => true,
				'shrink_tables_to_fit' => 1,
			)
		);

		$shop_name     = ! empty( $this->settings['shop_name'] ) ? $this->settings['shop_name'] : get_bloginfo( 'name' );
		$catalog_title = ! empty( $this->settings['catalog_title'] ) ? $this->settings['catalog_title'] : __( 'Product Catalog & Price List', 'royal-woo2pdf' );

		$mpdf->SetTitle( $shop_name . ' - ' . $catalog_title );
		$mpdf->SetAuthor( $shop_name );
		$mpdf->SetCreator( 'Royal Woo2PDF' );
		$mpdf->SetDisplayMode( 'fullpage' );

		if ( ! empty( $this->settings['use_bangla_numerals'] ) ) {
			$mpdf->defaultPageNumStyle = 'bengali';
		}

		// Adjust top margin after cover page so running header fits cleanly.
		if ( $has_cover ) {
			$mpdf->defHeaderByName( 'blank', array() );
		}

		return $mpdf;
	}

	/**
	 * Build derived color palette from primary and accent settings.
	 *
	 * @return array
	 */
	private function build_palette() {
		$primary = ! empty( $this->settings['primary_color'] ) ? $this->settings['primary_color'] : '#14532d';
		$accent  = ! empty( $this->settings['accent_color'] ) ? $this->settings['accent_color'] : '#d97706';

		return array(
			'primary'       => $primary,
			'primary_dark'  => RW2P_Settings::shade_hex( $primary, 0.28 ),
			'primary_deep'  => RW2P_Settings::shade_hex( $primary, 0.48 ),
			'primary_soft'  => RW2P_Settings::tint_hex( $primary, 0.90 ),
			'primary_pale'  => RW2P_Settings::tint_hex( $primary, 0.95 ),
			'primary_mid'   => RW2P_Settings::tint_hex( $primary, 0.72 ),
			'accent'        => $accent,
			'accent_light'  => RW2P_Settings::tint_hex( $accent, 0.24 ),
			'accent_soft'   => RW2P_Settings::tint_hex( $accent, 0.88 ),
			'text'          => '#1e293b',
			'muted'         => '#64748b',
			'border'        => '#e2e8f0',
			'surface'       => '#f8fafc',
			'danger'        => '#b91c1c',
			'danger_soft'   => '#fef2f2',
			'success'       => '#047857',
			'success_soft'  => '#ecfdf5',
		);
	}

	/**
	 * Return ordered array of WP_Term objects for included product categories.
	 *
	 * @param array $settings Settings array.
	 * @return WP_Term[]
	 */
	private function get_included_categories( $settings ) {
		$all_terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $all_terms ) || empty( $all_terms ) ) {
			return array();
		}

		// Sort by saved custom category order first, then WooCommerce display order meta and name.
		$custom_order = ! empty( $settings['category_order'] ) ? $settings['category_order'] : array();
		$all_terms    = RW2P_Settings::sort_categories( $all_terms, $custom_order );

		$selected      = ! empty( $settings['selected_categories'] ) && is_array( $settings['selected_categories'] )
			? array_map( 'absint', $settings['selected_categories'] )
			: array();
		$mode          = ( 'exclude' === $settings['category_mode'] ) ? 'exclude' : 'include';
		$include_child = ! empty( $settings['include_child_categories'] );

		// Build expanded set of term IDs if child categories are enabled.
		$expanded = array();
		foreach ( $selected as $term_id ) {
			$expanded[ $term_id ] = true;
			if ( $include_child ) {
				$children = get_term_children( $term_id, 'product_cat' );
				if ( ! is_wp_error( $children ) ) {
					foreach ( $children as $child_id ) {
						$expanded[ (int) $child_id ] = true;
					}
				}
			}
		}

		if ( 'include' === $mode ) {
			// Empty selection in include mode means include all categories.
			if ( empty( $selected ) ) {
				return $all_terms;
			}
			return array_values(
				array_filter(
					$all_terms,
					static function ( $term ) use ( $expanded ) {
						return isset( $expanded[ (int) $term->term_id ] );
					}
				)
			);
		}

		// Exclude mode.
		if ( empty( $selected ) ) {
			return $all_terms;
		}
		return array_values(
			array_filter(
				$all_terms,
				static function ( $term ) use ( $expanded ) {
					return ! isset( $expanded[ (int) $term->term_id ] );
				}
			)
		);
	}

	/**
	 * Build base tax_query for product selection.
	 *
	 * @param array $settings Settings array.
	 * @param int[] $term_ids Category term IDs.
	 * @return array
	 */
	private function build_base_tax_query( $settings, $term_ids ) {
		$tax_query = array(
			'relation' => 'AND',
			array(
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => array_map( 'absint', $term_ids ),
				'operator'         => 'IN',
				'include_children' => false,
			),
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'exclude-from-catalog' ),
				'operator' => 'NOT IN',
			),
		);

		return $tax_query;
	}

	/**
	 * Build base meta_query for stock filtering.
	 *
	 * @param array $settings Settings array.
	 * @return array
	 */
	private function build_base_meta_query( $settings ) {
		$meta_query = array();

		if ( ! empty( $settings['in_stock_only'] ) ) {
			$meta_query[] = array(
				'key'     => '_stock_status',
				'value'   => 'instock',
				'compare' => '=',
			);
		}

		return $meta_query;
	}

	/**
	 * Build WP_Query arguments for a single category chunk.
	 *
	 * @param int   $term_id    Category term ID.
	 * @param array $settings   Settings array.
	 * @param int   $page       1-indexed page number.
	 * @param bool  $is_preview When true, fetches only a small batch for fast preview.
	 * @return array
	 */
	private function build_category_query_args( $term_id, $settings, $page, $is_preview = false ) {
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $is_preview ? min( self::CHUNK_SIZE, 20 ) : self::CHUNK_SIZE,
			'paged'          => $page,
			'fields'         => 'ids',
			'tax_query'      => $this->build_base_tax_query( $settings, array( $term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		);

		$meta_query = $this->build_base_meta_query( $settings );
		if ( ! empty( $meta_query ) ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		switch ( $settings['sort_by'] ) {
			case 'cat_price_asc':
				$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = array(
					'meta_value_num' => 'ASC',
					'title'          => 'ASC',
				);
				break;

			case 'cat_price_desc':
				$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = array(
					'meta_value_num' => 'DESC',
					'title'          => 'ASC',
				);
				break;

			case 'menu_order':
				$args['orderby'] = array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				);
				break;

			case 'newest':
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
				break;

			case 'cat_name':
			default:
				$args['orderby'] = 'title';
				$args['order']   = 'ASC';
				break;
		}

		return $args;
	}

	/**
	 * Build renderable item array(s) for a product (expanding variations when enabled).
	 *
	 * @param WC_Product $product Product object.
	 * @param WP_Term    $term    Owning category term.
	 * @return array
	 */
	private function build_items_for_product( $product, $term ) {
		$items      = array();
		$expand     = ! empty( $this->settings['expand_variations'] );
		$parent_url = get_permalink( $product->get_id() );

		if ( $expand && $product->is_type( 'variable' ) ) {
			$children = $product->get_children();
			foreach ( $children as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( ! $variation || 'publish' !== $variation->get_status() ) {
					continue;
				}
				if ( ! empty( $this->settings['in_stock_only'] ) && ! $variation->is_in_stock() ) {
					continue;
				}

				$attr_summary = $this->format_variation_attributes( $variation );
				$name         = $product->get_name();
				if ( $attr_summary !== '' ) {
					$name .= ' - ' . $attr_summary;
				}

				$image_id = $variation->get_image_id();
				if ( ! $image_id ) {
					$image_id = $product->get_image_id();
				}

				$sku = $variation->get_sku();
				if ( '' === $sku ) {
					$sku = $product->get_sku();
				}

				$short_desc = $variation->get_description();
				if ( '' === $short_desc ) {
					$short_desc = $product->get_short_description();
				}

				$items[] = $this->format_item_data(
					$variation,
					$name,
					$sku,
					$image_id,
					$short_desc,
					$term->name,
					$variation->get_permalink() ? $variation->get_permalink() : $parent_url,
					$product
				);
			}

			if ( ! empty( $items ) ) {
				return $items;
			}
		}

		$items[] = $this->format_item_data(
			$product,
			$product->get_name(),
			$product->get_sku(),
			$product->get_image_id(),
			$product->get_short_description(),
			$term->name,
			$parent_url,
			$product
		);

		return $items;
	}

	/**
	 * Format a single product or variation into a normalized template array.
	 *
	 * @param WC_Product      $product        Product or variation object.
	 * @param string          $name           Display name.
	 * @param string          $sku            SKU string.
	 * @param int             $image_id       Attachment ID.
	 * @param string          $short_desc     Raw short description.
	 * @param string          $cat_name       Category name.
	 * @param string          $url            Product permalink.
	 * @param WC_Product|null $parent_product Parent product (for featured/new checks on variations).
	 * @return array
	 */
	private function format_item_data( $product, $name, $sku, $image_id, $short_desc, $cat_name, $url, $parent_product = null ) {
		$price_info = $this->build_price_info( $product );
		$meta_prod  = $parent_product ? $parent_product : $product;
		$use_bn     = ! empty( $this->settings['use_bangla_numerals'] );

		if ( $use_bn && empty( $price_info['call_price'] ) ) {
			$price_info['price_text'] = self::to_bangla_numerals( $price_info['price_text'] );
			if ( '' !== $price_info['regular_text'] ) {
				$price_info['regular_text'] = self::to_bangla_numerals( $price_info['regular_text'] );
			}
		}

		$clean_desc = wp_strip_all_tags( strip_shortcodes( (string) $short_desc ) );
		$clean_desc = preg_replace( '/\s+/u', ' ', trim( $clean_desc ) );
		$max_desc   = isset( $this->settings['short_desc_length'] ) ? absint( $this->settings['short_desc_length'] ) : 110;
		$clean_desc = self::truncate_words( $clean_desc, $max_desc );

		$image_size = ! empty( $this->settings['image_size'] ) ? $this->settings['image_size'] : 'medium';
		$image_path = '';
		if ( ! empty( $this->settings['show_image'] ) && $image_id ) {
			$image_path = $this->resolve_image_path( absint( $image_id ), $image_size );
		}

		$is_new = false;
		if ( ! empty( $this->settings['show_new_badge'] ) ) {
			$days       = max( 1, min( 365, absint( isset( $this->settings['new_badge_days'] ) ? $this->settings['new_badge_days'] : 30 ) ) );
			$created_dt = $meta_prod->get_date_created();
			if ( $created_dt ) {
				$cutoff = time() - ( $days * DAY_IN_SECONDS );
				$is_new = ( $created_dt->getTimestamp() >= $cutoff );
			}
		}

		$is_featured = ! empty( $this->settings['show_featured_badge'] ) && $meta_prod->is_featured();

		$whatsapp_url = '';
		if ( ! empty( $this->settings['show_whatsapp_order_link'] ) && ! empty( $this->settings['whatsapp'] ) ) {
			$wa_tpl       = isset( $this->settings['whatsapp_order_text'] ) ? (string) $this->settings['whatsapp_order_text'] : '';
			$whatsapp_url = self::build_whatsapp_order_url(
				array(
					'name'       => $name,
					'sku'        => $sku,
					'price_text' => $price_info['price_text'],
					'url'        => $url,
				),
				$this->settings['whatsapp'],
				$wa_tpl
			);
		}

		return array(
			'name'         => $name,
			'sku'          => $sku,
			'image_id'     => absint( $image_id ),
			'image_path'   => $image_path,
			'short_desc'   => $clean_desc,
			'category'     => $cat_name,
			'url'          => $url,
			'whatsapp_url' => $whatsapp_url,
			'in_stock'     => $product->is_in_stock(),
			'is_new'       => $is_new,
			'is_featured'  => $is_featured,
			'price_text'   => $price_info['price_text'],
			'regular_text' => $price_info['regular_text'],
			'is_on_sale'   => $price_info['is_on_sale'],
			'discount_pct' => $price_info['discount_pct'],
			'call_price'   => $price_info['call_price'],
		);
	}

	/**
	 * Build plain-text price details using WooCommerce currency formatting.
	 *
	 * @param WC_Product $product Product or variation object.
	 * @return array
	 */
	private function build_price_info( $product ) {
		$result = array(
			'price_text'   => __( 'Call for price', 'royal-woo2pdf' ),
			'regular_text' => '',
			'is_on_sale'   => false,
			'discount_pct' => 0,
			'call_price'   => true,
		);

		$show_discounted = ! isset( $this->settings['show_discounted_price'] ) || ! empty( $this->settings['show_discounted_price'] );

		if ( $product->is_type( 'variable' ) ) {
			if ( $show_discounted ) {
				$min_price = $product->get_variation_price( 'min', true );
				$max_price = $product->get_variation_price( 'max', true );
			} else {
				$min_price = $product->get_variation_regular_price( 'min', true );
				$max_price = $product->get_variation_regular_price( 'max', true );
			}

			if ( '' === $min_price && '' === $max_price ) {
				return $result;
			}

			$min_val = (float) $min_price;
			$max_val = (float) $max_price;

			$result['call_price'] = false;
			if ( $min_val === $max_val ) {
				$result['price_text'] = $this->format_plain_price( $min_val );
			} else {
				$result['price_text'] = $this->format_plain_price( $min_val ) . ' - ' . $this->format_plain_price( $max_val );
			}

			// Compute max discount across variable children if on sale.
			if ( $show_discounted && $product->is_on_sale() && ! empty( $this->settings['show_discount_badge'] ) ) {
				$max_pct = 0;
				$prices  = $product->get_variation_prices( true );
				if ( ! empty( $prices['regular_price'] ) && ! empty( $prices['sale_price'] ) ) {
					foreach ( $prices['regular_price'] as $vid => $reg ) {
						$sale = isset( $prices['sale_price'][ $vid ] ) ? (float) $prices['sale_price'][ $vid ] : 0;
						$reg  = (float) $reg;
						if ( $reg > 0 && $sale > 0 && $sale < $reg ) {
							$pct = (int) round( ( ( $reg - $sale ) / $reg ) * 100 );
							if ( $pct > $max_pct ) {
								$max_pct = $pct;
							}
						}
					}
				}
				$result['discount_pct'] = $max_pct;
				$result['is_on_sale']   = $max_pct > 0;
			}

			return $result;
		}

		$raw_price   = $product->get_price();
		$raw_regular = $product->get_regular_price();
		$raw_sale    = $product->get_sale_price();

		if ( '' === $raw_price || null === $raw_price ) {
			return $result;
		}

		$price_val   = (float) $raw_price;
		$regular_val = ( '' !== $raw_regular ) ? (float) $raw_regular : 0.0;
		$sale_val    = ( '' !== $raw_sale ) ? (float) $raw_sale : 0.0;

		$result['call_price'] = false;

		if ( ! $show_discounted ) {
			$display_val          = ( $regular_val > 0 ) ? $regular_val : $price_val;
			$result['price_text'] = $this->format_plain_price( wc_get_price_to_display( $product, array( 'price' => $display_val ) ) );
			return $result;
		}

		$result['price_text'] = $this->format_plain_price( wc_get_price_to_display( $product, array( 'price' => $price_val ) ) );

		if ( $product->is_on_sale() && $regular_val > 0 && $sale_val > 0 && $sale_val < $regular_val ) {
			$result['is_on_sale']   = true;
			$result['regular_text'] = $this->format_plain_price( wc_get_price_to_display( $product, array( 'price' => $regular_val ) ) );
			$result['discount_pct'] = (int) round( ( ( $regular_val - $sale_val ) / $regular_val ) * 100 );
		}

		return $result;
	}

	/**
	 * Format a numeric price using WooCommerce formatting, stripping HTML tags and decoding entities.
	 *
	 * @param float $amount Price amount.
	 * @return string
	 */
	private function format_plain_price( $amount ) {
		$html = wc_price( $amount );
		$text = wp_strip_all_tags( $html );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		// Replace non-breaking spaces with normal spaces so PDF wrapping stays clean.
		$text = str_replace( array( "\xC2\xA0", '&nbsp;' ), ' ', $text );
		return trim( preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Format variation attributes into a concise human-readable string.
	 *
	 * @param WC_Product_Variation $variation Variation object.
	 * @return string
	 */
	private function format_variation_attributes( $variation ) {
		$attrs = $variation->get_variation_attributes();
		if ( empty( $attrs ) ) {
			return '';
		}

		$parts = array();
		foreach ( $attrs as $tax_key => $value ) {
			if ( '' === $value ) {
				continue;
			}
			$taxonomy = str_replace( 'attribute_', '', $tax_key );
			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				if ( $term && ! is_wp_error( $term ) ) {
					$parts[] = $term->name;
					continue;
				}
			}
			$parts[] = ucfirst( str_replace( array( '-', '_' ), ' ', $value ) );
		}

		return implode( ' / ', $parts );
	}

	/**
	 * Resolve a local filesystem image path for an attachment (medium size preferred).
	 *
	 * Converts WebP images to JPEG temp files so mPDF embeds them reliably.
	 * Never returns remote URLs.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $size          Preferred image size.
	 * @return string Local file path or empty string.
	 */
	private function resolve_image_path( $attachment_id, $size = 'medium' ) {
		$attachment_id = absint( $attachment_id );
		if ( 0 === $attachment_id ) {
			return '';
		}

		$cache_key = $attachment_id . ':' . $size;
		if ( isset( $this->image_cache[ $cache_key ] ) ) {
			return $this->image_cache[ $cache_key ];
		}

		$full_file = get_attached_file( $attachment_id );
		if ( ! $full_file || ! is_file( $full_file ) ) {
			$this->image_cache[ $cache_key ] = '';
			return '';
		}

		$chosen_path = $full_file;
		if ( 'full' !== $size ) {
			$inter = image_get_intermediate_size( $attachment_id, $size );
			if ( is_array( $inter ) && ! empty( $inter['file'] ) ) {
				$candidate = trailingslashit( dirname( $full_file ) ) . $inter['file'];
				if ( is_file( $candidate ) && is_readable( $candidate ) ) {
					$chosen_path = $candidate;
				}
			}
		}

		$ext = strtolower( pathinfo( $chosen_path, PATHINFO_EXTENSION ) );
		if ( 'webp' === $ext ) {
			$converted = $this->convert_webp_to_jpeg( $chosen_path );
			if ( $converted ) {
				$chosen_path = $converted;
			} else {
				$this->image_cache[ $cache_key ] = '';
				return '';
			}
		}

		$allowed_exts = array( 'jpg', 'jpeg', 'png', 'gif' );
		$final_ext    = strtolower( pathinfo( $chosen_path, PATHINFO_EXTENSION ) );
		if ( ! in_array( $final_ext, $allowed_exts, true ) ) {
			$this->image_cache[ $cache_key ] = '';
			return '';
		}

		$normalized                      = wp_normalize_path( $chosen_path );
		$this->image_cache[ $cache_key ] = $normalized;
		return $normalized;
	}

	/**
	 * Convert a WebP file to a temporary JPEG file with a white background.
	 *
	 * @param string $webp_path Local WebP file path.
	 * @return string Temporary JPEG path on success, empty string on failure.
	 */
	private function convert_webp_to_jpeg( $webp_path ) {
		if ( ! is_file( $webp_path ) ) {
			return '';
		}

		$target = RW2P_Storage::get_temp_dir() . 'webp-' . md5( $webp_path . filemtime( $webp_path ) ) . '.jpg';
		if ( is_file( $target ) && filesize( $target ) > 0 ) {
			return $target;
		}

		// Try GD first for speed and white-background flattening.
		if ( function_exists( 'imagecreatefromwebp' ) && function_exists( 'imagejpeg' ) ) {
			$im = @imagecreatefromwebp( $webp_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( $im ) {
				$w      = imagesx( $im );
				$h      = imagesy( $im );
				$canvas = imagecreatetruecolor( $w, $h );
				$white  = imagecolorallocate( $canvas, 255, 255, 255 );
				imagefilledrectangle( $canvas, 0, 0, $w, $h, $white );
				imagecopy( $canvas, $im, 0, 0, 0, 0, $w, $h );
				$ok = @imagejpeg( $canvas, $target, 84 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				imagedestroy( $canvas );
				imagedestroy( $im );
				if ( $ok && is_file( $target ) ) {
					$this->temp_files[] = $target;
					return $target;
				}
			}
		}

		// Fallback to WordPress image editor (supports Imagick).
		$editor = wp_get_image_editor( $webp_path );
		if ( ! is_wp_error( $editor ) ) {
			$editor->set_quality( 84 );
			$saved = $editor->save( $target, 'image/jpeg' );
			if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) && is_file( $saved['path'] ) ) {
				$this->temp_files[] = $saved['path'];
				return $saved['path'];
			}
		}

		return '';
	}

	/**
	 * Remove all temporary converted image files created during generation.
	 *
	 * @return void
	 */
	private function cleanup_temp_images() {
		foreach ( $this->temp_files as $path ) {
			RW2P_Storage::safe_unlink( $path );
		}
		$this->temp_files = array();
	}

	/**
	 * Render a PHP template file inside templates/.
	 *
	 * @param string $template_file Template filename.
	 * @param array  $context       Variables extracted for template scope.
	 * @return string
	 */
	private function render_template( $template_file, $context ) {
		$path = RW2P_PLUGIN_DIR . 'templates/' . $template_file;
		if ( ! is_file( $path ) ) {
			return '';
		}

		ob_start();
		extract( $context, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		include $path;
		return (string) ob_get_clean();
	}

	/**
	 * Render a category heading block matching the active catalog template.
	 *
	 * @param WP_Term $term          Category term.
	 * @param array   $palette       Color palette array.
	 * @param string  $template_slug Template slug.
	 * @return string
	 */
	private function render_category_heading( $term, $palette, $template_slug ) {
		$name  = esc_html( $term->name );
		$count = sprintf(
			/* translators: %d: number of products in category */
			_n( '%d product', '%d products', (int) $term->count, 'royal-woo2pdf' ),
			(int) $term->count
		);
		if ( ! empty( $this->settings['use_bangla_numerals'] ) ) {
			$count = self::to_bangla_numerals( $count );
		}
		$count_html = '<span class="rw2p-cat-count">' . esc_html( $count ) . '</span>';
		$bookmark   = '';
		if ( ! empty( $this->settings['enable_pdf_bookmarks'] ) ) {
			$bookmark = '<bookmark content="' . esc_attr( wp_strip_all_tags( $term->name ) ) . '" level="0" />';
		}
		$anchor = '<a name="rw2p-cat-' . absint( $term->term_id ) . '"></a>';

		switch ( $template_slug ) {
			case 'modern':
				return $bookmark . '<div class="rw2p-cat-heading rw2p-cat-modern">' . $anchor . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td class="rw2p-cat-title-cell" style="color:' . esc_attr( $palette['primary'] ) . ';">' . $name . '</td><td class="rw2p-cat-count-cell" align="right" style="color:' . esc_attr( $palette['accent'] ) . '; font-weight:bold;">' . $count_html . '</td></tr></table></div>';

			case 'minimal':
				return $bookmark . '<div class="rw2p-cat-heading rw2p-cat-minimal">' . $anchor . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td class="rw2p-cat-title-cell" style="color:' . esc_attr( $palette['primary'] ) . '; padding-left:0;">' . $name . '</td><td class="rw2p-cat-count-cell" align="right" style="color:' . esc_attr( $palette['muted'] ) . '; padding-right:0;">' . $count_html . '</td></tr></table></div>';

			case 'bold':
				return $bookmark . '<div class="rw2p-cat-heading rw2p-cat-bold">' . $anchor . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td class="rw2p-cat-title-cell" style="color:#ffffff;">' . $name . '</td><td class="rw2p-cat-count-cell" align="right" style="color:' . esc_attr( $palette['accent'] ) . '; font-weight:bold;">' . $count_html . '</td></tr></table></div>';

			case 'classic':
			default:
				return $bookmark . '<div class="rw2p-cat-heading rw2p-cat-classic">' . $anchor . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td class="rw2p-cat-title-cell" style="color:#ffffff;">' . $name . '</td><td class="rw2p-cat-count-cell" align="right" style="color:#ffffff;">' . $count_html . '</td></tr></table></div>';
		}
	}

	/**
	 * Build PDF stylesheet tailored to template, colors, layout, and columns.
	 *
	 * @param array  $palette       Derived colors.
	 * @param string $template_slug Template slug.
	 * @param int    $columns       Grid column count (2, 3, or 4).
	 * @param string $layout        Layout (grid or list).
	 * @return string
	 */
	private function build_stylesheet( $palette, $template_slug, $columns, $layout ) {
		$p     = $palette['primary'];
		$psoft = $palette['primary_soft'];
		$ppale = $palette['primary_pale'];
		$pmid  = $palette['primary_mid'];
		$a     = $palette['accent'];
		$asoft = $palette['accent_soft'];
		$text  = $palette['text'];
		$muted = $palette['muted'];
		$brd   = $palette['border'];
		$surf  = $palette['surface'];
		$dng   = $palette['danger'];
		$dngs  = $palette['danger_soft'];
		$ok    = $palette['success'];
		$oks   = $palette['success_soft'];

		$img_height = ( 4 === $columns ) ? '95px' : ( ( 2 === $columns ) ? '145px' : '115px' );
		if ( 'landscape' === $this->settings['paper'] ) {
			$img_height = ( 4 === $columns ) ? '105px' : '125px';
		}

		$css = "
		body {
			font-family: hindsiliguri, sans-serif;
			font-size: 9pt;
			color: {$text};
			line-height: 1.38;
		}
		a {
			color: inherit;
			text-decoration: none;
		}
		.rw2p-header-wrap {
			width: 100%;
			border-bottom: 2px solid {$p};
			padding-bottom: 5px;
		}
		.rw2p-header-table {
			width: 100%;
			border-collapse: collapse;
			border-spacing: 0;
		}
		.rw2p-header-shop {
			font-size: 11.5pt;
			font-weight: bold;
			color: {$p};
			line-height: 1.2;
		}
		.rw2p-header-meta {
			font-size: 7.5pt;
			color: {$muted};
			line-height: 1.35;
		}
		.rw2p-header-meta a {
			color: {$p};
			text-decoration: none;
		}
		.rw2p-header-logo {
			max-height: 28px;
			max-width: 110px;
		}
		.rw2p-header-logo-only {
			max-height: 32px;
			max-width: 130px;
		}
		.rw2p-footer-wrap {
			width: 100%;
			border-top: 1px solid {$brd};
			padding-top: 4px;
		}
		.rw2p-footer-table {
			width: 100%;
			border-collapse: collapse;
			border-spacing: 0;
			font-size: 7pt;
			color: {$muted};
			line-height: 1.32;
		}
		.rw2p-footer-contact {
			font-size: 7pt;
			color: {$muted};
			line-height: 1.32;
		}
		.rw2p-footer-contact a {
			color: {$p};
			text-decoration: none;
		}
		.rw2p-footer-note {
			font-size: 6.7pt;
			color: {$muted};
			line-height: 1.3;
		}
		.rw2p-footer-page {
			font-size: 7.5pt;
			font-weight: bold;
			color: {$p};
		}

		/* Category headings */
		.rw2p-cat-heading {
			margin-top: 12px;
			margin-bottom: 7px;
			page-break-after: avoid;
		}
		.rw2p-cat-title-cell {
			font-size: 11.5pt;
			font-weight: bold;
			padding: 6px 10px;
		}
		.rw2p-cat-count-cell {
			padding: 6px 10px;
			font-size: 7.5pt;
			width: 90px;
		}
		.rw2p-cat-classic {
			background-color: {$p};
			color: #ffffff;
		}
		.rw2p-cat-classic .rw2p-cat-count {
			color: #ffffff;
		}
		.rw2p-cat-modern {
			background-color: {$psoft};
			border-left: 4px solid {$p};
			border-bottom: 1px solid {$pmid};
			color: {$p};
		}
		.rw2p-cat-modern .rw2p-cat-count {
			color: {$a};
			font-weight: bold;
		}
		.rw2p-cat-minimal {
			background-color: #ffffff;
			border-bottom: 2px solid {$p};
			color: {$text};
		}
		.rw2p-cat-minimal .rw2p-cat-title-cell {
			padding-left: 0;
			font-size: 12pt;
			color: {$p};
		}
		.rw2p-cat-minimal .rw2p-cat-count-cell {
			padding-right: 0;
			color: {$muted};
		}
		.rw2p-cat-bold {
			background-color: #0f172a;
			border-left: 6px solid {$a};
			color: #ffffff;
		}
		.rw2p-cat-bold .rw2p-cat-count {
			color: {$a};
			font-weight: bold;
		}

		/* Grid layout */
		.rw2p-grid-table {
			width: 100%;
			border-collapse: separate;
			border-spacing: 0;
			table-layout: fixed;
		}
		.rw2p-grid-cell {
			vertical-align: top;
			padding: 5.5px;
		}
		.rw2p-card {
			width: 100%;
			border-collapse: separate;
			border-spacing: 0;
			background-color: #ffffff;
		}
		.rw2p-tpl-classic .rw2p-card {
			border: 1px solid {$brd};
		}
		.rw2p-tpl-modern .rw2p-card {
			border: 1px solid {$pmid};
			background-color: {$ppale};
		}
		.rw2p-tpl-minimal .rw2p-card {
			border: 0;
			border-bottom: 1px solid {$brd};
			background-color: #ffffff;
		}
		.rw2p-tpl-bold .rw2p-card {
			border: 1px solid #cbd5e1;
			border-top: 3px solid {$p};
			background-color: #ffffff;
		}
		.rw2p-card-img-cell {
			text-align: center;
			vertical-align: middle;
			height: {$img_height};
			background-color: #ffffff;
			padding: 9px 8px;
			border-bottom: 1px solid #f1f5f9;
		}
		.rw2p-card-img {
			max-height: {$img_height};
			max-width: 100%;
		}
		.rw2p-placeholder-box {
			border: 1px dashed #cbd5e1;
			background-color: {$surf};
			color: #94a3b8;
			font-size: 7.5pt;
			text-align: center;
			padding: 24px 6px;
		}
		.rw2p-placeholder-sm {
			border: 1px dashed #cbd5e1;
			background-color: {$surf};
			color: #94a3b8;
			font-size: 6pt;
			text-align: center;
			padding: 10px 2px;
		}
		.rw2p-card-body {
			padding: 9px 10px 8px 10px;
			vertical-align: top;
		}
		.rw2p-badge-tbl {
			border-collapse: collapse;
			border-spacing: 0;
		}
		.rw2p-badge-gap {
			width: 4px;
			font-size: 1pt;
		}
		.rw2p-card-spacer-sm {
			height: 6px;
			line-height: 6px;
			font-size: 1pt;
		}
		.rw2p-card-spacer-xs {
			height: 4px;
			line-height: 4px;
			font-size: 1pt;
		}
		.rw2p-badge-row {
			margin-bottom: 5px;
			font-size: 6.8pt;
		}
		.rw2p-badge-discount {
			background-color: {$a};
			color: #ffffff;
			font-weight: bold;
			font-size: 6.5pt;
			padding: 2px 5px;
			line-height: 1.2;
		}
		.rw2p-badge-out {
			background-color: {$dngs};
			color: {$dng};
			border: 1px solid #fecaca;
			font-weight: bold;
			font-size: 6.3pt;
			padding: 2px 5px;
			line-height: 1.2;
		}
		.rw2p-badge-in {
			background-color: {$oks};
			color: {$ok};
			font-weight: bold;
			font-size: 6.3pt;
			padding: 2px 5px;
			line-height: 1.2;
		}
		.rw2p-badge-new {
			background-color: #dbeafe;
			color: #1d4ed8;
			font-weight: bold;
			font-size: 6.3pt;
			padding: 2px 5px;
			line-height: 1.2;
		}
		.rw2p-badge-featured {
			background-color: #fef3c7;
			color: #92400e;
			font-weight: bold;
			font-size: 6.3pt;
			padding: 2px 5px;
			line-height: 1.2;
		}
		.rw2p-wa-wrap {
			margin-top: 4px;
		}
		.rw2p-wa-link {
			color: #15803d;
			font-size: 7pt;
			font-weight: bold;
			text-decoration: underline;
		}
		.rw2p-wa-link-sm {
			color: #15803d;
			font-size: 6.8pt;
			font-weight: bold;
			text-decoration: underline;
		}
		.rw2p-prod-cat {
			font-size: 6.8pt;
			color: {$muted};
			margin-bottom: 3px;
		}
		.rw2p-prod-name {
			font-size: 8.6pt;
			font-weight: bold;
			color: {$text};
			line-height: 1.38;
			margin-bottom: 4px;
		}
		.rw2p-prod-sku {
			font-size: 6.9pt;
			color: {$muted};
			margin-top: 2px;
			margin-bottom: 3px;
		}
		.rw2p-prod-desc {
			font-size: 7.2pt;
			color: #475569;
			line-height: 1.44;
			margin-bottom: 4px;
		}
		.rw2p-price-box {
			padding: 7px 10px 8px 10px;
			border-top: 1px solid #f1f5f9;
			vertical-align: middle;
		}
		.rw2p-tpl-modern .rw2p-price-box {
			background-color: #ffffff;
			border-top: 1px solid {$pmid};
			padding: 7px 10px 8px 10px;
		}
		.rw2p-tpl-bold .rw2p-price-box {
			background-color: {$psoft};
			border-top: 1px solid {$pmid};
			padding: 7px 10px 8px 10px;
		}
		.rw2p-price-sale {
			font-size: 9.6pt;
			font-weight: bold;
			color: {$p};
		}
		.rw2p-price-regular {
			font-size: 7.5pt;
			color: #94a3b8;
			text-decoration: line-through;
		}
		.rw2p-price-call {
			font-size: 8pt;
			font-weight: bold;
			color: {$a};
		}

		/* List layout */
		.rw2p-list-table {
			width: 100%;
			border-collapse: separate;
			border-spacing: 0;
		}
		.rw2p-list-table th {
			background-color: {$psoft};
			color: {$p};
			font-size: 7.6pt;
			font-weight: bold;
			text-align: left;
			padding: 5px 6px;
			border-bottom: 1.5px solid {$p};
		}
		.rw2p-tpl-bold .rw2p-list-table th {
			background-color: {$p};
			color: #ffffff;
			border-bottom: 2px solid {$a};
		}
		.rw2p-tpl-minimal .rw2p-list-table th {
			background-color: #ffffff;
			border-bottom: 1px solid {$p};
			color: {$p};
		}
		.rw2p-list-table td {
			padding: 5px 6px;
			border-bottom: 1px solid {$brd};
			vertical-align: middle;
			font-size: 8.2pt;
		}
		.rw2p-list-zebra {
			background-color: {$surf};
		}
		.rw2p-list-img {
			max-height: 36px;
			max-width: 36px;
		}

		/* Cover page */
		.rw2p-cover-wrap {
			width: 100%;
			border-collapse: separate;
			border-spacing: 0;
		}
		.rw2p-cover-top-bar {
			background-color: {$p};
			color: #ffffff;
			padding: 18px 24px;
		}
		.rw2p-cover-accent-strip {
			background-color: {$a};
			height: 6px;
			font-size: 1pt;
		}
		.rw2p-cover-logo {
			max-height: 110px;
			max-width: 240px;
		}
		.rw2p-cover-shop {
			font-size: 24pt;
			font-weight: bold;
			color: {$p};
			line-height: 1.25;
		}
		.rw2p-cover-tagline {
			font-size: 11.5pt;
			color: {$muted};
			margin-top: 4px;
		}
		.rw2p-cover-title-box {
			background-color: {$psoft};
			border-left: 5px solid {$a};
			padding: 16px 20px;
			margin-top: 24px;
			margin-bottom: 24px;
		}
		.rw2p-cover-title {
			font-size: 20pt;
			font-weight: bold;
			color: {$text};
			line-height: 1.25;
		}
		.rw2p-cover-date {
			font-size: 10pt;
			color: {$p};
			font-weight: bold;
			margin-top: 6px;
		}
		.rw2p-cover-contact {
			background-color: {$surf};
			border: 1px solid {$brd};
			padding: 14px 18px;
			font-size: 9.5pt;
			line-height: 1.65;
		}
		.rw2p-cover-bold-hero {
			background-color: #0f172a;
			color: #ffffff;
			padding: 36px 28px;
			border-bottom: 6px solid {$a};
		}
		.rw2p-cover-bold-shop {
			font-size: 26pt;
			font-weight: bold;
			color: #ffffff;
			line-height: 1.25;
		}
		.rw2p-cover-bold-tagline {
			font-size: 11.5pt;
			color: #cbd5e1;
		}
		.rw2p-cover-modern-band {
			background-color: {$psoft};
			border: 1px solid {$pmid};
			padding: 28px 24px;
		}
		.rw2p-cover-minimal-box {
			border-top: 3px solid {$p};
			border-bottom: 1px solid {$brd};
			padding: 32px 0;
		}

		/* QR codes */
		.rw2p-qr-code {
			color: #0f172a;
			padding: 0;
			margin: 0;
		}
		.rw2p-qr-box {
			background-color: #ffffff;
			border: 1px solid {$brd};
			padding: 2px;
			display: inline-block;
		}
		.rw2p-list-qr-cell {
			text-align: center;
			vertical-align: middle;
			padding: 3px 4px;
		}

		/* Table of Contents */
		.rw2p-toc-wrap {
			width: 100%;
		}
		.rw2p-toc-head {
			margin-bottom: 14px;
		}
		.rw2p-toc-head-cont {
			margin-bottom: 10px;
		}
		.rw2p-toc-title {
			font-size: 18pt;
			font-weight: bold;
			line-height: 1.2;
		}
		.rw2p-toc-head-cont .rw2p-toc-title {
			font-size: 13pt;
		}
		.rw2p-toc-subtitle {
			font-size: 9pt;
			color: {$muted};
			margin-top: 3px;
		}
		.rw2p-toc-summary {
			font-size: 8pt;
			font-weight: bold;
			color: {$p};
			background-color: {$psoft};
			border: 1px solid {$pmid};
			padding: 4px 10px;
		}
		.rw2p-toc-accent-line {
			height: 3px;
			font-size: 1pt;
			line-height: 3px;
			margin-top: 8px;
		}
		.rw2p-toc-list-table {
			width: 100%;
			border-collapse: collapse;
			border-spacing: 0;
		}
		.rw2p-toc-list-table td {
			padding: 8px 6px;
			border-bottom: 1px dotted #cbd5e1;
			vertical-align: middle;
			font-size: 10pt;
		}
		.rw2p-toc-list-zebra td {
			background-color: {$surf};
		}
		.rw2p-toc-idx-cell {
			font-size: 9.5pt;
			font-weight: bold;
		}
		.rw2p-toc-name-cell {
			font-size: 10pt;
		}
		.rw2p-toc-count-inline {
			font-size: 8pt;
			font-weight: normal;
		}
		.rw2p-toc-pg-cell {
			font-size: 10pt;
			font-weight: bold;
		}
		.rw2p-toc-grid {
			width: 100%;
			border-collapse: separate;
			border-spacing: 0;
			table-layout: fixed;
		}
		.rw2p-toc-grid-cell {
			vertical-align: top;
			padding: 5px;
		}
		.rw2p-toc-card {
			width: 100%;
			border-collapse: separate;
			border-spacing: 0;
			border: 1px solid {$brd};
			background-color: #ffffff;
		}
		.rw2p-tpl-modern .rw2p-toc-card {
			border: 1px solid {$pmid};
			background-color: {$ppale};
		}
		.rw2p-tpl-bold .rw2p-toc-card {
			border: 1px solid #cbd5e1;
			border-top: 3px solid {$p};
		}
		.rw2p-toc-thumb-cell {
			text-align: center;
			vertical-align: middle;
			background-color: #ffffff;
			padding: 6px;
			border-bottom: 1px solid #f1f5f9;
		}
		.rw2p-toc-thumb-img {
			max-width: 100%;
		}
		.rw2p-toc-thumb-placeholder {
			background-color: {$psoft};
			color: {$p};
			font-size: 18pt;
			font-weight: bold;
			padding: 20px 6px;
			text-align: center;
			border: 1px dashed {$pmid};
		}
		.rw2p-toc-card-foot {
			padding: 6px 8px;
			vertical-align: middle;
		}
		.rw2p-toc-card-name {
			font-size: 8.6pt;
			font-weight: bold;
			color: {$text};
			line-height: 1.25;
		}
		.rw2p-toc-card-count {
			font-size: 7pt;
			color: {$muted};
			margin-top: 2px;
		}
		.rw2p-toc-page-badge {
			border-collapse: collapse;
			border-spacing: 0;
		}
		";

		// Slight spacing tweak for landscape vs portrait list columns.
		if ( 'list' === $layout ) {
			$css .= "\n.rw2p-list-table td { padding: 4.5px 6px; }\n";
		}

		return $css;
	}
}
