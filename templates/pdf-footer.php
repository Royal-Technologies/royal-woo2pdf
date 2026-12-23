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
$footer_note = trim( (string) ( $settings['footer_note'] ?? '' ) );
$show_date   = ! empty( $settings['show_generated_date'] );
?>
<table class="rw2p-footer-table" cellpadding="0" cellspacing="0">
	<tr>
		<td width="76%" style="vertical-align: top;">
			<?php if ( '' !== $address ) : ?>
				<div><?php echo esc_html( $address ); ?></div>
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
