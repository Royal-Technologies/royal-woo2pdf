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

$shop_name = ! empty( $settings['shop_name'] ) ? $settings['shop_name'] : get_bloginfo( 'name' );
$phone     = trim( (string) ( $settings['phone'] ?? '' ) );
$whatsapp  = trim( (string) ( $settings['whatsapp'] ?? '' ) );
$website   = trim( (string) ( $settings['website'] ?? '' ) );

$contact_parts = array();
if ( '' !== $phone ) {
	$contact_parts[] = esc_html__( 'Tel:', 'royal-woo2pdf' ) . ' ' . esc_html( $phone );
}
if ( '' !== $whatsapp ) {
	$contact_parts[] = esc_html__( 'WA:', 'royal-woo2pdf' ) . ' ' . esc_html( $whatsapp );
}
if ( '' !== $website ) {
	$contact_parts[] = '<a href="' . esc_url( $website ) . '">' . esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $website ) ) ) . '</a>';
}
?>
<table class="rw2p-header-table" cellpadding="0" cellspacing="0">
	<tr>
		<?php if ( ! empty( $header_logo ) && is_file( $header_logo ) ) : ?>
			<td width="115" style="vertical-align: middle; padding-right: 8px;">
				<img class="rw2p-header-logo" src="<?php echo esc_attr( $header_logo ); ?>" alt="" />
			</td>
		<?php endif; ?>
		<td style="vertical-align: middle;">
			<div class="rw2p-header-shop"><?php echo esc_html( $shop_name ); ?></div>
			<?php if ( ! empty( $settings['show_generated_date'] ) && ! empty( $settings['catalog_title'] ) ) : ?>
				<div class="rw2p-header-meta"><?php echo esc_html( $settings['catalog_title'] ); ?> - <?php echo esc_html( $display_date ); ?></div>
			<?php elseif ( ! empty( $settings['catalog_title'] ) ) : ?>
				<div class="rw2p-header-meta"><?php echo esc_html( $settings['catalog_title'] ); ?></div>
			<?php endif; ?>
		</td>
		<td align="right" style="vertical-align: middle;">
			<?php if ( ! empty( $contact_parts ) ) : ?>
				<div class="rw2p-header-meta"><?php echo implode( ' &nbsp;|&nbsp; ', $contact_parts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php endif; ?>
		</td>
	</tr>
</table>
