<?php
/**
 * PDF Cover Page template for Royal Woo2PDF.
 *
 * Tailored layout per selected catalog_template (classic, modern, minimal, bold).
 *
 * @package RoyalWoo2PDF
 *
 * @var array  $settings
 * @var array  $palette
 * @var string $template_slug
 * @var string $logo_path
 * @var string $display_date
 */

defined( 'ABSPATH' ) || exit;

$shop_name     = ! empty( $settings['shop_name'] ) ? $settings['shop_name'] : get_bloginfo( 'name' );
$tagline       = isset( $settings['tagline'] ) ? $settings['tagline'] : '';
$catalog_title = ! empty( $settings['catalog_title'] ) ? $settings['catalog_title'] : __( 'Product Catalog & Price List', 'royal-woo2pdf' );
$address       = isset( $settings['address'] ) ? $settings['address'] : '';
$phone         = isset( $settings['phone'] ) ? $settings['phone'] : '';
$whatsapp      = isset( $settings['whatsapp'] ) ? $settings['whatsapp'] : '';
$email         = isset( $settings['email'] ) ? $settings['email'] : '';
$website       = isset( $settings['website'] ) ? $settings['website'] : '';

$logo_html = '';
if ( ! empty( $logo_path ) && is_file( $logo_path ) ) {
	$logo_html = '<img class="rw2p-cover-logo" src="' . esc_attr( $logo_path ) . '" alt="" />';
}

$contact_lines = array();
if ( '' !== trim( $address ) ) {
	$contact_lines[] = '<strong>' . esc_html__( 'Address:', 'royal-woo2pdf' ) . '</strong> ' . nl2br( esc_html( trim( $address ) ) );
}
$nums = array();
if ( '' !== trim( $phone ) ) {
	$nums[] = '<strong>' . esc_html__( 'Phone:', 'royal-woo2pdf' ) . '</strong> ' . esc_html( trim( $phone ) );
}
if ( '' !== trim( $whatsapp ) ) {
	$nums[] = '<strong>' . esc_html__( 'WhatsApp:', 'royal-woo2pdf' ) . '</strong> ' . esc_html( trim( $whatsapp ) );
}
if ( ! empty( $nums ) ) {
	$contact_lines[] = implode( ' &nbsp; | &nbsp; ', $nums );
}
$links = array();
if ( '' !== trim( $email ) ) {
	$links[] = '<strong>' . esc_html__( 'Email:', 'royal-woo2pdf' ) . '</strong> ' . esc_html( trim( $email ) );
}
if ( '' !== trim( $website ) ) {
	$links[] = '<strong>' . esc_html__( 'Website:', 'royal-woo2pdf' ) . '</strong> <a href="' . esc_url( $website ) . '">' . esc_html( $website ) . '</a>';
}
if ( ! empty( $links ) ) {
	$contact_lines[] = implode( ' &nbsp; | &nbsp; ', $links );
}
?>
<?php if ( 'bold' === $template_slug ) : ?>
	<table class="rw2p-cover-wrap" cellpadding="0" cellspacing="0">
		<tr>
			<td class="rw2p-cover-bold-hero">
				<?php if ( $logo_html ) : ?>
					<div style="margin-bottom: 18px;"><?php echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endif; ?>
				<div class="rw2p-cover-bold-shop"><?php echo esc_html( $shop_name ); ?></div>
				<?php if ( '' !== trim( $tagline ) ) : ?>
					<div class="rw2p-cover-bold-tagline" style="margin-top: 6px;"><?php echo esc_html( $tagline ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
	</table>
	<div style="height: 36px;"></div>
	<div class="rw2p-cover-title-box">
		<div class="rw2p-cover-title"><?php echo esc_html( $catalog_title ); ?></div>
		<?php if ( ! empty( $settings['show_generated_date'] ) ) : ?>
			<div class="rw2p-cover-date">
				<?php
				printf(
					/* translators: %s: formatted date */
					esc_html__( 'Updated: %s', 'royal-woo2pdf' ),
					esc_html( $display_date )
				);
				?>
			</div>
		<?php endif; ?>
	</div>
<?php elseif ( 'modern' === $template_slug ) : ?>
	<table class="rw2p-cover-wrap" cellpadding="0" cellspacing="0">
		<tr>
			<td class="rw2p-cover-accent-strip">&nbsp;</td>
		</tr>
		<tr>
			<td class="rw2p-cover-modern-band">
				<?php if ( $logo_html ) : ?>
					<div style="margin-bottom: 16px;"><?php echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endif; ?>
				<div class="rw2p-cover-shop"><?php echo esc_html( $shop_name ); ?></div>
				<?php if ( '' !== trim( $tagline ) ) : ?>
					<div class="rw2p-cover-tagline"><?php echo esc_html( $tagline ); ?></div>
				<?php endif; ?>
				<div style="height: 22px;"></div>
				<div style="font-size: 21pt; font-weight: bold; color: <?php echo esc_attr( $palette['text'] ); ?>;"><?php echo esc_html( $catalog_title ); ?></div>
				<?php if ( ! empty( $settings['show_generated_date'] ) ) : ?>
					<div class="rw2p-cover-date">
						<?php
						printf(
							/* translators: %s: formatted date */
							esc_html__( 'Generated on %s', 'royal-woo2pdf' ),
							esc_html( $display_date )
						);
						?>
					</div>
				<?php endif; ?>
			</td>
		</tr>
	</table>
<?php elseif ( 'minimal' === $template_slug ) : ?>
	<div style="height: 45px;"></div>
	<div class="rw2p-cover-minimal-box">
		<?php if ( $logo_html ) : ?>
			<div style="margin-bottom: 20px;"><?php echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
		<div class="rw2p-cover-shop" style="font-weight: normal;"><?php echo esc_html( $shop_name ); ?></div>
		<?php if ( '' !== trim( $tagline ) ) : ?>
			<div class="rw2p-cover-tagline"><?php echo esc_html( $tagline ); ?></div>
		<?php endif; ?>
		<div style="height: 28px;"></div>
		<div style="font-size: 19pt; font-weight: bold; color: <?php echo esc_attr( $palette['text'] ); ?>;"><?php echo esc_html( $catalog_title ); ?></div>
		<?php if ( ! empty( $settings['show_generated_date'] ) ) : ?>
			<div class="rw2p-cover-date" style="font-weight: normal; color: <?php echo esc_attr( $palette['muted'] ); ?>;">
				<?php
				printf(
					/* translators: %s: formatted date */
					esc_html__( 'Edition: %s', 'royal-woo2pdf' ),
					esc_html( $display_date )
				);
				?>
			</div>
		<?php endif; ?>
	</div>
<?php else : ?>
	<table class="rw2p-cover-wrap" cellpadding="0" cellspacing="0">
		<tr>
			<td class="rw2p-cover-top-bar">
				<span style="font-size: 10pt; font-weight: bold; letter-spacing: 1px;"><?php echo esc_html( strtoupper( $shop_name ) ); ?></span>
			</td>
		</tr>
		<tr>
			<td class="rw2p-cover-accent-strip">&nbsp;</td>
		</tr>
	</table>
	<div style="height: 36px;"></div>
	<div style="text-align: center;">
		<?php if ( $logo_html ) : ?>
			<div style="margin-bottom: 18px;"><?php echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
		<div class="rw2p-cover-shop"><?php echo esc_html( $shop_name ); ?></div>
		<?php if ( '' !== trim( $tagline ) ) : ?>
			<div class="rw2p-cover-tagline"><?php echo esc_html( $tagline ); ?></div>
		<?php endif; ?>
	</div>
	<div class="rw2p-cover-title-box" style="text-align: center; border-left: 0; border-top: 3px solid <?php echo esc_attr( $palette['accent'] ); ?>; border-bottom: 3px solid <?php echo esc_attr( $palette['accent'] ); ?>;">
		<div class="rw2p-cover-title"><?php echo esc_html( $catalog_title ); ?></div>
		<?php if ( ! empty( $settings['show_generated_date'] ) ) : ?>
			<div class="rw2p-cover-date">
				<?php
				printf(
					/* translators: %s: formatted date */
					esc_html__( 'Updated: %s', 'royal-woo2pdf' ),
					esc_html( $display_date )
				);
				?>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ( ! empty( $contact_lines ) ) : ?>
	<div style="height: 28px;"></div>
	<div class="rw2p-cover-contact">
		<?php echo implode( '<br />', $contact_lines ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
<?php endif; ?>
