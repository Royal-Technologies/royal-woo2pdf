<?php
/**
 * PDF Running Footer template for Royal Woo2PDF.
 *
 * Displayed on every page with address, footer note, generated date, and Page X of Y.
 *
 * @package RoyalWoo2PDF
 *
 * @var array  $settings
 * @var string $display_date
 */

defined( 'ABSPATH' ) || exit;

$address     = preg_replace( '/\s+/u', ' ', trim( (string) ( $settings['address'] ?? '' ) ) );
$phone       = trim( (string) ( $settings['phone'] ?? '' ) );
$whatsapp    = trim( (string) ( $settings['whatsapp'] ?? '' ) );
$footer_note = trim( (string) ( $settings['footer_note'] ?? '' ) );
$show_date   = ! empty( $settings['show_generated_date'] );

$footer_contacts = array();
if ( '' !== $phone ) {
	$tel_url  = RW2P_Generator::build_tel_url( $phone );
	$tel_text = esc_html__( 'Tel:', 'royal-woo2pdf' ) . ' ' . esc_html( $phone );
	$footer_contacts[] = '' !== $tel_url
		? '<a href="' . esc_url( $tel_url, array( 'tel' ) ) . '">' . $tel_text . '</a>'
		: $tel_text;
}
if ( '' !== $whatsapp ) {
	$wa_url  = RW2P_Generator::build_whatsapp_url( $whatsapp );
	$wa_text = esc_html__( 'WA:', 'royal-woo2pdf' ) . ' ' . esc_html( $whatsapp );
	$footer_contacts[] = '' !== $wa_url
		? '<a href="' . esc_url( $wa_url ) . '">' . $wa_text . '</a>'
		: $wa_text;
}
?>
<div class="rw2p-footer-wrap">
	<table class="rw2p-footer-table" cellpadding="0" cellspacing="0">
		<tr>
			<td width="76%" style="vertical-align: top;">
				<?php if ( '' !== $address ) : ?>
					<div><?php echo esc_html( $address ); ?></div>
				<?php endif; ?>
				<?php if ( ! empty( $footer_contacts ) ) : ?>
					<div class="rw2p-footer-contact"><?php echo implode( ' &nbsp;|&nbsp; ', $footer_contacts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endif; ?>
				<?php if ( '' !== $footer_note ) : ?>
					<div class="rw2p-footer-note"><?php echo esc_html( $footer_note ); ?></div>
				<?php endif; ?>
			</td>
			<td width="24%" align="right" style="vertical-align: top;">
				<div class="rw2p-footer-page"><?php esc_html_e( 'Page {PAGENO} of {nbpg}', 'royal-woo2pdf' ); ?></div>
				<?php if ( $show_date ) : ?>
					<div class="rw2p-footer-note"><?php echo esc_html( $display_date ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
	</table>
</div>
