<?php
/**
 * Shortcode handler for Royal Woo2PDF.
 *
 * Registers [royal_woo2pdf_download] with zero jQuery dependency and lightweight CSS.
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RW2P_Shortcode
 */
class RW2P_Shortcode {

	/**
	 * Register shortcode and frontend assets.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'royal_woo2pdf_download', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register frontend stylesheet (enqueued lazily only when shortcode runs).
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style(
			'rw2p-frontend',
			RW2P_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			RW2P_VERSION
		);
	}

	/**
	 * Return the download icon SVG used by the shortcode button and admin preview.
	 *
	 * @return string
	 */
	public static function get_icon_svg() {
		return '<svg class="rw2p-btn-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>';
	}

	/**
	 * Render [royal_woo2pdf_download].
	 *
	 * Supported attributes:
	 * - text:      Button label (default: Download Catalog (PDF))
	 * - class:     Optional extra CSS class(es)
	 * - show_date: yes|no (default: no)
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'text'      => __( 'Download Catalog (PDF)', 'royal-woo2pdf' ),
				'class'     => '',
				'show_date' => 'no',
			),
			$atts,
			'royal_woo2pdf_download'
		);

		$exists = RW2P_Storage::latest_exists();

		if ( ! $exists ) {
			// Visitors see nothing; admins see a subtle reminder.
			if ( current_user_can( rw2p_get_admin_capability() ) ) {
				wp_enqueue_style( 'rw2p-frontend' );
				$admin_url = admin_url( 'admin.php?page=royal-woo2pdf' );
				return '<div class="rw2p-admin-notice">' .
					esc_html__( 'No PDF catalog has been generated yet.', 'royal-woo2pdf' ) . ' ' .
					'<a href="' . esc_url( $admin_url ) . '">' . esc_html__( 'Generate Catalog Now', 'royal-woo2pdf' ) . '</a>' .
					'</div>';
			}
			return '';
		}

		wp_enqueue_style( 'rw2p-frontend' );

		$primary_color = sanitize_hex_color( RW2P_Settings::get( 'primary_color', '#14532d' ) );
		if ( ! $primary_color ) {
			$primary_color = '#14532d';
		}

		$extra_classes = array();
		if ( ! empty( $atts['class'] ) ) {
			foreach ( preg_split( '/\s+/', (string) $atts['class'] ) as $cls ) {
				$sanitized = sanitize_html_class( $cls );
				if ( '' !== $sanitized ) {
					$extra_classes[] = $sanitized;
				}
			}
		}

		$btn_classes = trim( 'rw2p-download-btn ' . implode( ' ', $extra_classes ) );
		$show_date   = in_array( strtolower( (string) $atts['show_date'] ), array( 'yes', 'true', '1' ), true );
		$latest_url  = RW2P_Storage::get_latest_url();

		// Append lightweight version query string based on mtime so browsers serve the freshest PDF.
		$mtime = (int) @filemtime( RW2P_Storage::get_latest_path() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $mtime > 0 ) {
			$latest_url = add_query_arg( 'v', $mtime, $latest_url );
		}

		$date_html = '';
		if ( $show_date ) {
			$meta      = get_option( RW2P_LAST_META_KEY, array() );
			$date_text = '';
			if ( is_array( $meta ) && ! empty( $meta['display_date'] ) ) {
				$date_text = $meta['display_date'];
			} elseif ( $mtime > 0 ) {
				$date_text = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $mtime );
			}

			if ( '' !== $date_text ) {
				$date_html = '<span class="rw2p-download-date">' .
					esc_html(
						sprintf(
							/* translators: %s: formatted catalog update date */
							__( 'Updated: %s', 'royal-woo2pdf' ),
							$date_text
						)
					) .
					'</span>';
			}
		}

		$icon_svg = self::get_icon_svg();

		return sprintf(
			'<div class="rw2p-download-wrap" style="--rw2p-primary:%1$s;"><a class="%2$s" href="%3$s" target="_blank" rel="noopener noreferrer" download="latest.pdf">%4$s<span>%5$s</span></a>%6$s</div>',
			esc_attr( $primary_color ),
			esc_attr( $btn_classes ),
			esc_url( $latest_url ),
			$icon_svg,
			esc_html( $atts['text'] ),
			$date_html
		);
	}
}
