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
$show_sale  = ! empty( $settings['show_sale_price'] );
$show_disc  = ! empty( $settings['show_discount_badge'] );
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
											<a href="<?php echo esc_url( $item['url'] ); ?>">
												<?php if ( ! empty( $item['image_path'] ) ) : ?>
													<img class="rw2p-card-img" src="<?php echo esc_attr( $item['image_path'] ); ?>" alt="" />
												<?php else : ?>
													<div class="rw2p-placeholder-box"><?php esc_html_e( 'No Image', 'royal-woo2pdf' ); ?></div>
												<?php endif; ?>
											</a>
										</td>
									</tr>
								<?php endif; ?>
								<tr>
									<td class="rw2p-card-body">
										<?php
										$has_disc = $show_disc && ! empty( $item['is_on_sale'] ) && (int) $item['discount_pct'] > 0;
										$has_out  = empty( $item['in_stock'] );
										$show_in  = $show_stock && ! empty( $item['in_stock'] );
										?>
										<?php if ( $has_disc || $has_out || $show_in ) : ?>
											<div class="rw2p-badge-row">
												<?php if ( $has_disc ) : ?>
													<span class="rw2p-badge-discount">-<?php echo esc_html( (int) $item['discount_pct'] ); ?>%</span>
												<?php endif; ?>
												<?php if ( $has_out ) : ?>
													<span class="rw2p-badge-out"><?php esc_html_e( 'Stock Out', 'royal-woo2pdf' ); ?></span>
												<?php elseif ( $show_in ) : ?>
													<span class="rw2p-badge-in"><?php esc_html_e( 'In Stock', 'royal-woo2pdf' ); ?></span>
												<?php endif; ?>
											</div>
										<?php endif; ?>

										<?php if ( $show_cat && '' !== $item['category'] ) : ?>
											<div class="rw2p-prod-cat"><?php echo esc_html( $item['category'] ); ?></div>
										<?php endif; ?>

										<div class="rw2p-prod-name">
											<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
										</div>

										<?php if ( $show_sku && '' !== $item['sku'] ) : ?>
											<div class="rw2p-prod-sku"><?php echo esc_html__( 'SKU:', 'royal-woo2pdf' ) . ' ' . esc_html( $item['sku'] ); ?></div>
										<?php endif; ?>

										<?php if ( $show_desc && '' !== $item['short_desc'] ) : ?>
											<div class="rw2p-prod-desc"><?php echo esc_html( $item['short_desc'] ); ?></div>
										<?php endif; ?>
									</td>
								</tr>
								<tr>
									<td class="rw2p-price-box">
										<?php if ( ! empty( $item['call_price'] ) ) : ?>
											<span class="rw2p-price-call"><?php echo esc_html( $item['price_text'] ); ?></span>
										<?php else : ?>
											<span class="rw2p-price-sale"><?php echo esc_html( $item['price_text'] ); ?></span>
											<?php if ( $show_sale && ! empty( $item['is_on_sale'] ) && '' !== $item['regular_text'] ) : ?>
												&nbsp;<span class="rw2p-price-regular"><?php echo esc_html( $item['regular_text'] ); ?></span>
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
