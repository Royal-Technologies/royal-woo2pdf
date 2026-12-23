<?php
/**
 * PDF Grid Layout template for Royal Woo2PDF.
 *
 * Renders 2, 3, or 4 column product cards using rock-solid HTML tables for mPDF.
 *
 * @package RoyalWoo2PDF
 *
 * @var array  $items
 * @var array  $settings
 * @var string $template_slug
 * @var int    $columns
 */

defined( 'ABSPATH' ) || exit;

$cols       = in_array( (int) $columns, array( 2, 3, 4 ), true ) ? (int) $columns : 3;
$cell_width = round( 100 / $cols, 2 ) . '%';
$rows       = array_chunk( $items, $cols );
$show_img   = ! empty( $settings['show_image'] );
$show_sku   = ! empty( $settings['show_sku'] );
$show_cat   = ! empty( $settings['show_category_grid'] );
$show_desc  = ! empty( $settings['show_short_desc_grid'] );
$show_stock = ! empty( $settings['show_stock_status'] );
$show_sale    = ! empty( $settings['show_sale_price'] );
$show_disc    = ! empty( $settings['show_discount_badge'] );
$show_new     = ! empty( $settings['show_new_badge'] );
$show_feat    = ! empty( $settings['show_featured_badge'] );
$enable_links = ! isset( $settings['enable_product_links'] ) || ! empty( $settings['enable_product_links'] );
$show_qr      = ! empty( $settings['show_product_qr'] );
$show_wa      = ! empty( $settings['show_whatsapp_order_link'] );
$use_bn       = ! empty( $settings['use_bangla_numerals'] );
$qr_size      = ( 4 === $cols ) ? '0.44' : ( ( 2 === $cols ) ? '0.58' : '0.50' );
$qr_col_w     = ( 4 === $cols ) ? '40' : ( ( 2 === $cols ) ? '50' : '44' );
?>
<div class="rw2p-tpl-<?php echo esc_attr( $template_slug ); ?>">
	<?php foreach ( $rows as $row ) : ?>
		<table class="rw2p-grid-table" cellpadding="0" cellspacing="0" autosize="1">
			<tr>
				<?php for ( $i = 0; $i < $cols; $i++ ) : ?>
					<td class="rw2p-grid-cell" width="<?php echo esc_attr( $cell_width ); ?>">
						<?php if ( isset( $row[ $i ] ) ) : ?>
							<?php $item = $row[ $i ]; ?>
							<table class="rw2p-card" cellpadding="0" cellspacing="0">
								<?php if ( $show_img ) : ?>
									<tr>
										<td class="rw2p-card-img-cell">
											<?php if ( $enable_links && ! empty( $item['url'] ) ) : ?>
												<a href="<?php echo esc_url( $item['url'] ); ?>">
											<?php endif; ?>
											<?php if ( ! empty( $item['image_path'] ) ) : ?>
												<img class="rw2p-card-img" src="<?php echo esc_attr( $item['image_path'] ); ?>" alt="" />
											<?php else : ?>
												<div class="rw2p-placeholder-box"><?php esc_html_e( 'No Image', 'royal-woo2pdf' ); ?></div>
											<?php endif; ?>
											<?php if ( $enable_links && ! empty( $item['url'] ) ) : ?>
												</a>
											<?php endif; ?>
										</td>
									</tr>
								<?php endif; ?>
								<tr>
									<td class="rw2p-card-body">
										<?php
										$has_disc = $show_disc && ! empty( $item['is_on_sale'] ) && (int) $item['discount_pct'] > 0;
										$has_new  = $show_new && ! empty( $item['is_new'] );
										$has_feat = $show_feat && ! empty( $item['is_featured'] );
										$has_out  = empty( $item['in_stock'] );
										$show_in  = $show_stock && ! empty( $item['in_stock'] );
										$disc_str = $use_bn ? RW2P_Generator::to_bangla_numerals( (int) $item['discount_pct'] ) : (string) (int) $item['discount_pct'];
										?>
										<?php if ( $has_disc || $has_new || $has_feat || $has_out || $show_in ) : ?>
											<?php
											$badge_cells = array();
											if ( $has_disc ) {
												$badge_cells[] = '<td class="rw2p-badge-discount">-' . esc_html( $disc_str ) . '%</td>';
											}
											if ( $has_new ) {
												$badge_cells[] = '<td class="rw2p-badge-new">' . esc_html__( 'NEW', 'royal-woo2pdf' ) . '</td>';
											}
											if ( $has_feat ) {
												$badge_cells[] = '<td class="rw2p-badge-featured">' . esc_html__( 'FEATURED', 'royal-woo2pdf' ) . '</td>';
											}
											if ( $has_out ) {
												$badge_cells[] = '<td class="rw2p-badge-out">' . esc_html__( 'Stock Out', 'royal-woo2pdf' ) . '</td>';
											} elseif ( $show_in ) {
												$badge_cells[] = '<td class="rw2p-badge-in">' . esc_html__( 'In Stock', 'royal-woo2pdf' ) . '</td>';
											}
											?>
											<table class="rw2p-badge-tbl" cellpadding="0" cellspacing="0">
												<tr>
													<?php echo implode( '<td class="rw2p-badge-gap">&nbsp;</td>', $badge_cells ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												</tr>
											</table>
											<div class="rw2p-card-spacer-sm">&nbsp;</div>
										<?php endif; ?>

										<?php if ( $show_cat && '' !== $item['category'] ) : ?>
											<div class="rw2p-prod-cat"><?php echo esc_html( $item['category'] ); ?></div>
										<?php endif; ?>

										<div class="rw2p-prod-name">
											<?php if ( $enable_links && ! empty( $item['url'] ) ) : ?>
												<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
											<?php else : ?>
												<?php echo esc_html( $item['name'] ); ?>
											<?php endif; ?>
										</div>

										<?php if ( $show_sku && '' !== $item['sku'] ) : ?>
											<div class="rw2p-prod-sku"><?php echo esc_html__( 'SKU:', 'royal-woo2pdf' ) . ' ' . esc_html( $item['sku'] ); ?></div>
										<?php endif; ?>

										<?php if ( $show_desc && '' !== $item['short_desc'] ) : ?>
											<div class="rw2p-card-spacer-xs">&nbsp;</div>
											<div class="rw2p-prod-desc"><?php echo esc_html( $item['short_desc'] ); ?></div>
										<?php endif; ?>
									</td>
								</tr>
								<tr>
									<td class="rw2p-price-box">
										<?php if ( $show_qr && ! empty( $item['url'] ) ) : ?>
											<table width="100%" cellpadding="0" cellspacing="0">
												<tr>
													<td valign="middle">
														<?php if ( ! empty( $item['call_price'] ) ) : ?>
															<span class="rw2p-price-call"><?php echo esc_html( $item['price_text'] ); ?></span>
														<?php else : ?>
															<span class="rw2p-price-sale"><?php echo esc_html( $item['price_text'] ); ?></span>
															<?php if ( $show_sale && ! empty( $item['is_on_sale'] ) && '' !== $item['regular_text'] ) : ?>
																<br /><span class="rw2p-price-regular"><?php echo esc_html( $item['regular_text'] ); ?></span>
															<?php endif; ?>
														<?php endif; ?>
														<?php if ( $show_wa && ! empty( $item['whatsapp_url'] ) ) : ?>
															<div class="rw2p-wa-wrap">
																<a class="rw2p-wa-link" href="<?php echo esc_url( $item['whatsapp_url'] ); ?>"><?php esc_html_e( 'Order on WhatsApp', 'royal-woo2pdf' ); ?></a>
															</div>
														<?php endif; ?>
													</td>
													<td align="right" valign="middle" width="<?php echo esc_attr( $qr_col_w ); ?>">
														<barcode code="<?php echo esc_attr( esc_url_raw( $item['url'] ) ); ?>" type="QR" class="rw2p-qr-code" size="<?php echo esc_attr( $qr_size ); ?>" error="L" disableborder="1" />
													</td>
												</tr>
											</table>
										<?php else : ?>
											<?php if ( ! empty( $item['call_price'] ) ) : ?>
												<span class="rw2p-price-call"><?php echo esc_html( $item['price_text'] ); ?></span>
											<?php else : ?>
												<span class="rw2p-price-sale"><?php echo esc_html( $item['price_text'] ); ?></span>
												<?php if ( $show_sale && ! empty( $item['is_on_sale'] ) && '' !== $item['regular_text'] ) : ?>
													&nbsp;<span class="rw2p-price-regular"><?php echo esc_html( $item['regular_text'] ); ?></span>
												<?php endif; ?>
											<?php endif; ?>
											<?php if ( $show_wa && ! empty( $item['whatsapp_url'] ) ) : ?>
												<div class="rw2p-wa-wrap">
													<a class="rw2p-wa-link" href="<?php echo esc_url( $item['whatsapp_url'] ); ?>"><?php esc_html_e( 'Order on WhatsApp', 'royal-woo2pdf' ); ?></a>
												</div>
											<?php endif; ?>
										<?php endif; ?>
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
</div>
