<?php
/**
 * PDF Running Header template for Royal Woo2PDF.
 *
 * Displayed on every page except the cover page.
 *
 * @package RoyalWoo2PDF
 *
 * @var array  $settings
 * @var string $header_logo
 * @var string $display_date
 */

defined( 'ABSPATH' ) || exit;

$shop_name      = ! empty( $settings['shop_name'] ) ? $settings['shop_name'] : get_bloginfo( 'name' );
$phone          = trim( (string) ( $settings['phone'] ?? '' ) );
$whatsapp       = trim( (string) ( $settings['whatsapp'] ?? '' ) );
$website        = trim( (string) ( $settings['website'] ?? '' ) );
$has_logo       = ( ! empty( $header_logo ) && is_file( $header_logo ) );
$show_shop_name = ! isset( $settings['show_header_shop_name'] ) || ! empty( $settings['show_header_shop_name'] ) || ! $has_logo;

$contact_parts = array();
if ( '' !== $phone ) {
	$tel_url  = RW2P_Generator::build_tel_url( $phone );
	$tel_text = esc_html__( 'Tel:', 'royal-woo2pdf' ) . ' ' . esc_html( $phone );
	$contact_parts[] = '' !== $tel_url
		? '<a href="' . esc_url( $tel_url, array( 'tel' ) ) . '">' . $tel_text . '</a>'
		: $tel_text;
}
if ( '' !== $whatsapp ) {
	$wa_url  = RW2P_Generator::build_whatsapp_url( $whatsapp );
	$wa_text = esc_html__( 'WA:', 'royal-woo2pdf' ) . ' ' . esc_html( $whatsapp );
	$contact_parts[] = '' !== $wa_url
		? '<a href="' . esc_url( $wa_url ) . '">' . $wa_text . '</a>'
		: $wa_text;
}
if ( '' !== $website ) {
	$contact_parts[] = '<a href="' . esc_url( $website ) . '">' . esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $website ) ) ) . '</a>';
}

$title_meta = '';
if ( ! empty( $settings['catalog_title'] ) ) {
	$title_meta = ! empty( $settings['show_generated_date'] )
		? $settings['catalog_title'] . ' - ' . $display_date
		: $settings['catalog_title'];
}

// Compute tight logo cell width from aspect ratio so there is no wide gap beside the shop name.
$logo_cell_w = 40;
if ( $has_logo ) {
	$max_h   = $show_shop_name ? 28 : 32;
	$max_w   = $show_shop_name ? 110 : 130;
	$imginfo = @getimagesize( $header_logo ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	if ( is_array( $imginfo ) && ! empty( $imginfo[0] ) && ! empty( $imginfo[1] ) ) {
		$rendered_w  = (int) round( ( $imginfo[0] / $imginfo[1] ) * $max_h );
		$rendered_w  = max( 18, min( $max_w, $rendered_w ) );
		$logo_cell_w = $rendered_w + 10;
	}
}
?>
<div class="rw2p-header-wrap">
	<table class="rw2p-header-table" cellpadding="0" cellspacing="0">
		<tr>
			<?php if ( $has_logo ) : ?>
				<td width="<?php echo esc_attr( $show_shop_name ? $logo_cell_w : 140 ); ?>" style="vertical-align: middle; padding-right: 10px;">
					<img class="<?php echo esc_attr( $show_shop_name ? 'rw2p-header-logo' : 'rw2p-header-logo-only' ); ?>" src="<?php echo esc_attr( $header_logo ); ?>" alt="" />
				</td>
			<?php endif; ?>
			<?php if ( $show_shop_name ) : ?>
				<td style="vertical-align: middle;">
					<div class="rw2p-header-shop"><?php echo esc_html( $shop_name ); ?></div>
					<?php if ( '' !== $title_meta ) : ?>
						<div class="rw2p-header-meta"><?php echo esc_html( $title_meta ); ?></div>
					<?php endif; ?>
				</td>
			<?php endif; ?>
			<td align="right" style="vertical-align: middle;">
				<?php if ( ! empty( $contact_parts ) ) : ?>
					<div class="rw2p-header-meta"><?php echo implode( ' &nbsp;|&nbsp; ', $contact_parts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endif; ?>
				<?php if ( ! $show_shop_name && '' !== $title_meta ) : ?>
					<div class="rw2p-header-meta"><?php echo esc_html( $title_meta ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
	</table>
</div>
