<?php
/**
 * PDF Table of Contents template for Royal Woo2PDF.
 *
 * Supports two styles:
 * - 'list': Classic list with category names, product counts, dotted leaders, and clickable page numbers.
 * - 'thumbnails': Visual card grid with category thumbnail (or first product image) and clickable page badges.
 *
 * @package RoyalWoo2PDF
 *
 * @var array  $toc_entries     Entries for the current TOC page.
 * @var string $toc_style       'list' or 'thumbnails'.
 * @var int    $toc_page_index  0-indexed chunk index.
 * @var int    $toc_total_pages Total number of TOC pages.
 * @var int    $toc_start_num   1-indexed starting item number on this page.
 * @var int    $total_cats      Total included categories.
 * @var int    $total_products  Total included products.
 * @var bool   $is_landscape    Whether page orientation is landscape.
 * @var array  $palette         Color palette array.
 * @var array  $settings        Plugin settings.
 * @var string $template_slug   Active catalog template slug.
 */

defined( 'ABSPATH' ) || exit;

$use_bn      = ! empty( $settings['use_bangla_numerals'] );
$fmt_num     = static function ( $n ) use ( $use_bn ) {
	return $use_bn ? RW2P_Generator::to_bangla_numerals( (string) $n ) : (string) $n;
};
$is_first    = ( 0 === (int) $toc_page_index );
$toc_heading = $is_first
	? __( 'Table of Contents', 'royal-woo2pdf' )
	: __( 'Table of Contents (continued)', 'royal-woo2pdf' );

$cats_label = sprintf(
	/* translators: %s: number of categories */
	_n( '%s Category', '%s Categories', (int) $total_cats, 'royal-woo2pdf' ),
	$fmt_num( (int) $total_cats )
);
$prods_label = sprintf(
	/* translators: %s: number of products */
	_n( '%s Product', '%s Products', (int) $total_products, 'royal-woo2pdf' ),
	$fmt_num( (int) $total_products )
);

$p     = $palette['primary'];
$psoft = $palette['primary_soft'];
$a     = $palette['accent'];
$muted = $palette['muted'];
$text  = $palette['text'];
$brd   = $palette['border'];
?>
<div class="rw2p-toc-wrap rw2p-tpl-<?php echo esc_attr( $template_slug ); ?>">
	<div class="rw2p-toc-head <?php echo $is_first ? '' : 'rw2p-toc-head-cont'; ?>">
		<table width="100%" cellpadding="0" cellspacing="0">
			<tr>
				<td valign="middle">
					<div class="rw2p-toc-title" style="color:<?php echo esc_attr( 'bold' === $template_slug ? '#0f172a' : $p ); ?>;">
						<?php echo esc_html( $toc_heading ); ?>
					</div>
					<?php if ( $is_first && ! empty( $settings['catalog_title'] ) ) : ?>
						<div class="rw2p-toc-subtitle"><?php echo esc_html( $settings['catalog_title'] ); ?></div>
					<?php endif; ?>
				</td>
				<?php if ( $is_first ) : ?>
					<td align="right" valign="middle" width="180">
						<div class="rw2p-toc-summary">
							<?php echo esc_html( $cats_label . ' | ' . $prods_label ); ?>
						</div>
					</td>
				<?php endif; ?>
			</tr>
		</table>
		<div class="rw2p-toc-accent-line" style="background-color:<?php echo esc_attr( $a ); ?>;">&nbsp;</div>
	</div>

	<?php if ( 'thumbnails' === $toc_style ) : ?>
		<?php
		$cols       = ! empty( $is_landscape ) ? 4 : 3;
		$cell_width = round( 100 / $cols, 2 ) . '%';
		$rows       = array_chunk( $toc_entries, $cols );
		$img_h      = ! empty( $is_landscape ) ? '96px' : '90px';
		?>
		<?php foreach ( $rows as $row ) : ?>
			<table class="rw2p-toc-grid" cellpadding="0" cellspacing="0" autosize="1">
				<tr>
					<?php for ( $i = 0; $i < $cols; $i++ ) : ?>
						<td class="rw2p-toc-grid-cell" width="<?php echo esc_attr( $cell_width ); ?>">
							<?php if ( isset( $row[ $i ] ) ) : ?>
								<?php
								$entry      = $row[ $i ];
								$anchor_url = '#rw2p-cat-' . absint( $entry['term_id'] );
								$page_num   = $fmt_num( (int) $entry['page'] );
								$cnt_num    = $fmt_num( (int) $entry['count'] );
								$cnt_text   = sprintf(
									/* translators: %s: product count in category */
									_n( '%s item', '%s items', (int) $entry['count'], 'royal-woo2pdf' ),
									$cnt_num
								);
								$card_name  = RW2P_Generator::truncate_words( $entry['name'], 34 );
								?>
								<table class="rw2p-toc-card" cellpadding="0" cellspacing="0">
									<tr>
										<td class="rw2p-toc-thumb-cell" style="height:<?php echo esc_attr( $img_h ); ?>;">
											<a href="<?php echo esc_attr( $anchor_url ); ?>">
												<?php if ( ! empty( $entry['image_path'] ) ) : ?>
													<img class="rw2p-toc-thumb-img" style="max-height:<?php echo esc_attr( $img_h ); ?>;" src="<?php echo esc_attr( $entry['image_path'] ); ?>" alt="" />
												<?php else : ?>
													<div class="rw2p-toc-thumb-placeholder"><?php echo esc_html( mb_substr( $entry['name'], 0, 2, 'UTF-8' ) ); ?></div>
												<?php endif; ?>
											</a>
										</td>
									</tr>
									<tr>
										<td class="rw2p-toc-card-foot">
											<table width="100%" cellpadding="0" cellspacing="0">
												<tr>
													<td valign="middle">
														<div class="rw2p-toc-card-name">
															<a href="<?php echo esc_attr( $anchor_url ); ?>"><?php echo esc_html( $card_name ); ?></a>
														</div>
														<div class="rw2p-toc-card-count"><?php echo esc_html( $cnt_text ); ?></div>
													</td>
													<td align="right" valign="middle" width="44">
														<a href="<?php echo esc_attr( $anchor_url ); ?>" class="rw2p-toc-page-badge-link">
															<table class="rw2p-toc-page-badge" cellpadding="0" cellspacing="0">
																<tr>
																	<td style="background-color:<?php echo esc_attr( 'bold' === $template_slug ? '#0f172a' : $p ); ?>; color:#ffffff; padding:3px 7px; font-size:8pt; font-weight:bold; text-align:center;">
																		<?php echo esc_html( $page_num ); ?>
																	</td>
																</tr>
															</table>
														</a>
													</td>
												</tr>
											</table>
										</td>
									</tr>
								</table>
							<?php else : ?>
								&nbsp;
							<?php endif; ?>
						</td>
					<?php endfor; ?>
				</tr>
			</table>
		<?php endforeach; ?>
	<?php else : ?>
		<table class="rw2p-toc-list-table" cellpadding="0" cellspacing="0">
			<?php foreach ( $toc_entries as $idx => $entry ) : ?>
				<?php
				$anchor_url = '#rw2p-cat-' . absint( $entry['term_id'] );
				$row_num    = (int) $toc_start_num + $idx;
				$num_str    = $fmt_num( str_pad( (string) $row_num, 2, '0', STR_PAD_LEFT ) );
				$page_num   = $fmt_num( (int) $entry['page'] );
				$cnt_num    = $fmt_num( (int) $entry['count'] );
				$cnt_text   = sprintf(
					/* translators: %s: product count in category */
					_n( '%s product', '%s products', (int) $entry['count'], 'royal-woo2pdf' ),
					$cnt_num
				);
				$row_class  = ( 1 === $idx % 2 ) ? 'rw2p-toc-list-zebra' : '';
				?>
				<tr class="<?php echo esc_attr( $row_class ); ?>">
					<td class="rw2p-toc-idx-cell" width="32" style="color:<?php echo esc_attr( $a ); ?>;">
						<a href="<?php echo esc_attr( $anchor_url ); ?>"><?php echo esc_html( $num_str ); ?></a>
					</td>
					<td class="rw2p-toc-name-cell">
						<a href="<?php echo esc_attr( $anchor_url ); ?>" style="color:<?php echo esc_attr( $text ); ?>; font-weight:bold;">
							<?php echo esc_html( $entry['name'] ); ?>
						</a>
						&nbsp;<span class="rw2p-toc-count-inline" style="color:<?php echo esc_attr( $muted ); ?>;">(<?php echo esc_html( $cnt_text ); ?>)</span>
					</td>
					<td class="rw2p-toc-leader-cell" width="60">&nbsp;</td>
					<td class="rw2p-toc-pg-cell" width="52" align="right">
						<a href="<?php echo esc_attr( $anchor_url ); ?>" style="color:<?php echo esc_attr( 'bold' === $template_slug ? '#0f172a' : $p ); ?>; font-weight:bold;">
							<?php echo esc_html( $page_num ); ?>
						</a>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
	<?php endif; ?>
</div>
