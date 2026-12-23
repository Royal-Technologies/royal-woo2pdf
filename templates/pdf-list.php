<?php
/**
 * PDF Price List Layout template for Royal Woo2PDF.
 *
 * Renders compact tabular rows with optional thumbnail, SKU, category, description,
 * stock status, discount badge, and sale/regular prices.
 *
 * @package RoyalWoo2PDF
 *
 * @var array  $items
 * @var array  $settings
 * @var string $template_slug
 */

defined( 'ABSPATH' ) || exit;

$show_img   = ! empty( $settings['show_image'] );
$show_sku   = ! empty( $settings['show_sku'] );
$show_cat   = ! empty( $settings['show_category_list'] );
$show_desc  = ! empty( $settings['show_short_desc_list'] );
$show_stock = ! empty( $settings['show_stock_status'] );
$show_sale    = ! empty( $settings['show_sale_price'] );
$show_disc    = ! empty( $settings['show_discount_badge'] );
$show_new     = ! empty( $settings['show_new_badge'] );
$show_feat    = ! empty( $settings['show_featured_badge'] );
$enable_links = ! isset( $settings['enable_product_links'] ) || ! empty( $settings['enable_product_links'] );
$show_qr      = ! empty( $settings['show_product_qr'] );
$show_wa      = ! empty( $settings['show_whatsapp_order_link'] );
$use_bn       = ! empty( $settings['use_bangla_numerals'] );
$show_thead   = ! isset( $show_thead ) || ! empty( $show_thead );
?>
<div class="rw2p-tpl-<?php echo esc_attr( $template_slug ); ?>">
	<table class="rw2p-list-table" cellpadding="0" cellspacing="0">
		<?php if ( $show_thead ) : ?>
		<thead>
			<tr>
				<?php if ( $show_img ) : ?>
					<th width="46"><?php esc_html_e( 'Image', 'royal-woo2pdf' ); ?></th>
				<?php endif; ?>
				<th><?php esc_html_e( 'Product', 'royal-woo2pdf' ); ?></th>
				<?php if ( $show_sku ) : ?>
					<th width="82"><?php esc_html_e( 'SKU', 'royal-woo2pdf' ); ?></th>
				<?php endif; ?>
				<?php if ( $show_cat ) : ?>
					<th width="100"><?php esc_html_e( 'Category', 'royal-woo2pdf' ); ?></th>
				<?php endif; ?>
				<?php if ( $show_stock ) : ?>
					<th width="70" style="text-align:center;"><?php esc_html_e( 'Stock', 'royal-woo2pdf' ); ?></th>
				<?php endif; ?>
				<?php if ( $show_qr ) : ?>
					<th width="46" style="text-align:center;"><?php esc_html_e( 'QR', 'royal-woo2pdf' ); ?></th>
				<?php endif; ?>
				<th width="120" style="text-align:right;"><?php esc_html_e( 'Price', 'royal-woo2pdf' ); ?></th>
			</tr>
		</thead>
		<?php endif; ?>
		<tbody>
			<?php foreach ( $items as $idx => $item ) : ?>
				<?php
				$row_class = ( 1 === $idx % 2 ) ? 'rw2p-list-zebra' : '';
				$has_disc  = $show_disc && ! empty( $item['is_on_sale'] ) && (int) $item['discount_pct'] > 0;
				$has_new   = $show_new && ! empty( $item['is_new'] );
				$has_feat  = $show_feat && ! empty( $item['is_featured'] );
				$disc_str  = $use_bn ? RW2P_Generator::to_bangla_numerals( (int) $item['discount_pct'] ) : (string) (int) $item['discount_pct'];
				?>
				<tr class="<?php echo esc_attr( $row_class ); ?>">
					<?php if ( $show_img ) : ?>
					<td align="center" width="46">
						<?php if ( $enable_links && ! empty( $item['url'] ) ) : ?>
							<a href="<?php echo esc_url( $item['url'] ); ?>">
						<?php endif; ?>
						<?php if ( ! empty( $item['image_path'] ) ) : ?>
							<img class="rw2p-list-img" src="<?php echo esc_attr( $item['image_path'] ); ?>" alt="" />
						<?php else : ?>
							<div class="rw2p-placeholder-sm"><?php esc_html_e( 'N/A', 'royal-woo2pdf' ); ?></div>
						<?php endif; ?>
						<?php if ( $enable_links && ! empty( $item['url'] ) ) : ?>
							</a>
						<?php endif; ?>
					</td>
				<?php endif; ?>
				<td>
					<div class="rw2p-prod-name" style="margin-bottom:0;">
						<?php if ( $enable_links && ! empty( $item['url'] ) ) : ?>
							<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $item['name'] ); ?>
						<?php endif; ?>
						<?php if ( $has_disc ) : ?>
							&nbsp;<span class="rw2p-badge-discount">-<?php echo esc_html( $disc_str ); ?>%</span>
						<?php endif; ?>
						<?php if ( $has_new ) : ?>
							&nbsp;<span class="rw2p-badge-new"><?php esc_html_e( 'NEW', 'royal-woo2pdf' ); ?></span>
						<?php endif; ?>
						<?php if ( $has_feat ) : ?>
							&nbsp;<span class="rw2p-badge-featured"><?php esc_html_e( 'FEATURED', 'royal-woo2pdf' ); ?></span>
						<?php endif; ?>
					</div>
					<?php if ( $show_desc && '' !== $item['short_desc'] ) : ?>
						<div class="rw2p-prod-desc" style="margin-bottom:0;"><?php echo esc_html( $item['short_desc'] ); ?></div>
					<?php endif; ?>
					<?php if ( $show_wa && ! empty( $item['whatsapp_url'] ) ) : ?>
						<div class="rw2p-wa-wrap">
							<a class="rw2p-wa-link-sm" href="<?php echo esc_url( $item['whatsapp_url'] ); ?>"><?php esc_html_e( 'Order on WhatsApp', 'royal-woo2pdf' ); ?></a>
						</div>
					<?php endif; ?>
				</td>
				<?php if ( $show_sku ) : ?>
					<td width="82" style="font-size:7.6pt; color:#475569;"><?php echo '' !== $item['sku'] ? esc_html( $item['sku'] ) : '-'; ?></td>
				<?php endif; ?>
				<?php if ( $show_cat ) : ?>
					<td width="100" style="font-size:7.6pt; color:#475569;"><?php echo esc_html( $item['category'] ); ?></td>
				<?php endif; ?>
				<?php if ( $show_stock ) : ?>
					<td width="70" align="center">
						<?php if ( empty( $item['in_stock'] ) ) : ?>
							<span class="rw2p-badge-out"><?php esc_html_e( 'Stock Out', 'royal-woo2pdf' ); ?></span>
						<?php else : ?>
							<span class="rw2p-badge-in"><?php esc_html_e( 'In Stock', 'royal-woo2pdf' ); ?></span>
						<?php endif; ?>
					</td>
				<?php endif; ?>
				<?php if ( $show_qr ) : ?>
					<td width="46" align="center" class="rw2p-list-qr-cell">
						<?php if ( ! empty( $item['url'] ) ) : ?>
							<barcode code="<?php echo esc_attr( esc_url_raw( $item['url'] ) ); ?>" type="QR" class="rw2p-qr-code" size="0.40" error="L" disableborder="1" />
						<?php else : ?>
							-
						<?php endif; ?>
					</td>
				<?php endif; ?>
				<td width="120" align="right" style="white-space:nowrap;">
						<?php if ( ! empty( $item['call_price'] ) ) : ?>
							<span class="rw2p-price-call"><?php echo esc_html( $item['price_text'] ); ?></span>
						<?php else : ?>
							<span class="rw2p-price-sale"><?php echo esc_html( $item['price_text'] ); ?></span>
							<?php if ( $show_sale && ! empty( $item['is_on_sale'] ) && '' !== $item['regular_text'] ) : ?>
								<br /><span class="rw2p-price-regular"><?php echo esc_html( $item['regular_text'] ); ?></span>
							<?php endif; ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
