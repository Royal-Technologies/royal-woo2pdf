<?php
/**
 * PDF Full-Page Cover template for Royal Woo2PDF.
 *
 * Layered cleanly on top of the full-bleed SVG background created by RW2P_Cover.
 * Tailored layout per effective cover design and supports both A4 Portrait and Landscape.
 *
 * @package RoyalWoo2PDF
 *
 * @var array  $settings
 * @var array  $palette
 * @var string $template_slug
 * @var string $cover_design
 * @var string $logo_path
 * @var string $display_date
 */

defined( 'ABSPATH' ) || exit;

$shop_name     = ! empty( $settings['shop_name'] ) ? $settings['shop_name'] : get_bloginfo( 'name' );
$tagline       = isset( $settings['tagline'] ) ? trim( (string) $settings['tagline'] ) : '';
$catalog_title = ! empty( $settings['catalog_title'] ) ? $settings['catalog_title'] : __( 'Product Catalog & Price List', 'royal-woo2pdf' );
$address       = isset( $settings['address'] ) ? trim( (string) $settings['address'] ) : '';
$phone         = isset( $settings['phone'] ) ? trim( (string) $settings['phone'] ) : '';
$whatsapp      = isset( $settings['whatsapp'] ) ? trim( (string) $settings['whatsapp'] ) : '';
$email         = isset( $settings['email'] ) ? trim( (string) $settings['email'] ) : '';
$website       = isset( $settings['website'] ) ? trim( (string) $settings['website'] ) : '';
$show_date     = ! empty( $settings['show_generated_date'] );
$is_landscape  = ( isset( $settings['paper'] ) && 'landscape' === $settings['paper'] );

$dim   = RW2P_Cover::get_dimensions( $is_landscape ? 'landscape' : 'portrait' );
$eff   = ! empty( $cover_design ) ? $cover_design : RW2P_Settings::resolve_cover_design( $settings['cover_design'] ?? 'auto', $template_slug ?? 'classic' );
$p     = $palette['primary'];
$pdark = $palette['primary_dark'];
$pdeep = $palette['primary_deep'];
$psoft = $palette['primary_soft'];
$a     = $palette['accent'];
$text  = $palette['text'];
$muted = $palette['muted'];

$has_logo    = ( ! empty( $logo_path ) && is_file( $logo_path ) );
$logo_badge  = $has_logo
	? '<table cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:6px;"><tr><td style="padding:10px 14px; text-align:center; vertical-align:middle;"><img class="rw2p-cover-logo" src="' . esc_attr( $logo_path ) . '" alt="" /></td></tr></table>'
	: '';
$logo_plain  = $has_logo
	? '<img class="rw2p-cover-logo" src="' . esc_attr( $logo_path ) . '" alt="" />'
	: '';
$logo_badge_centered = $has_logo
	? '<table cellpadding="0" cellspacing="0" align="center" style="margin:0 auto; background:#ffffff; border-radius:6px;"><tr><td style="padding:10px 14px; text-align:center; vertical-align:middle;"><img class="rw2p-cover-logo" src="' . esc_attr( $logo_path ) . '" alt="" /></td></tr></table>'
	: '';
$logo_sidebar = $has_logo
	? '<table cellpadding="0" cellspacing="0" align="center" style="margin:0 auto; background:#ffffff; border-radius:6px;"><tr><td style="padding:8px 10px; text-align:center; vertical-align:middle;"><img class="rw2p-cover-logo-side" src="' . esc_attr( $logo_path ) . '" alt="" style="max-width:30mm; max-height:30mm;" /></td></tr></table>'
	: '';

// Build contact segments (rendered as clickable links inside $render_contact_rows).
$phone_url    = '' !== $phone ? RW2P_Generator::build_tel_url( $phone ) : '';
$whatsapp_url = '' !== $whatsapp ? RW2P_Generator::build_whatsapp_url( $whatsapp ) : '';

$website_display = '';
if ( '' !== $website ) {
	$website_display = preg_replace( '#^https?://#', '', untrailingslashit( $website ) );
}

$has_contact = ( '' !== $address || '' !== $phone || '' !== $whatsapp || '' !== $email || '' !== $website_display );

$date_label = sprintf(
	/* translators: %s: formatted date */
	__( 'Updated: %s', 'royal-woo2pdf' ),
	$display_date
);
$edition_label = sprintf(
	/* translators: %s: formatted date */
	__( 'Edition: %s', 'royal-woo2pdf' ),
	$display_date
);

$render_contact_rows = static function ( $label_color, $value_color, $sep_color, $link_color = '' ) use ( $address, $phone, $phone_url, $whatsapp, $whatsapp_url, $email, $website, $website_display ) {
	if ( '' === $link_color ) {
		$link_color = $value_color;
	}
	$link_style = 'color:' . esc_attr( $link_color ) . '; text-decoration:none;';
	$rows       = array();

	if ( '' !== $address ) {
		$rows[] = '<span style="color:' . esc_attr( $label_color ) . ';"><strong>' . esc_html__( 'Address:', 'royal-woo2pdf' ) . '</strong></span> <span style="color:' . esc_attr( $value_color ) . ';">' . esc_html( preg_replace( '/\s+/u', ' ', $address ) ) . '</span>';
	}

	$primary_items = array();
	if ( '' !== $phone ) {
		$p_val           = '' !== $phone_url
			? '<a href="' . esc_url( $phone_url, array( 'tel' ) ) . '" style="' . $link_style . '">' . esc_html( $phone ) . '</a>'
			: esc_html( $phone );
		$primary_items[] = '<strong>' . esc_html__( 'Phone:', 'royal-woo2pdf' ) . '</strong> ' . $p_val;
	}
	if ( '' !== $whatsapp ) {
		$w_val           = '' !== $whatsapp_url
			? '<a href="' . esc_url( $whatsapp_url ) . '" style="' . $link_style . '">' . esc_html( $whatsapp ) . '</a>'
			: esc_html( $whatsapp );
		$primary_items[] = '<strong>' . esc_html__( 'WhatsApp:', 'royal-woo2pdf' ) . '</strong> ' . $w_val;
	}
	if ( ! empty( $primary_items ) ) {
		$line   = implode( ' <span style="color:' . esc_attr( $sep_color ) . ';">&nbsp;|&nbsp;</span> ', $primary_items );
		$rows[] = '<span style="color:' . esc_attr( $value_color ) . ';">' . $line . '</span>';
	}

	$links_line = array();
	if ( '' !== $email ) {
		$links_line[] = '<strong>' . esc_html__( 'Email:', 'royal-woo2pdf' ) . '</strong> <a href="' . esc_url( 'mailto:' . $email, array( 'mailto' ) ) . '" style="' . $link_style . '">' . esc_html( $email ) . '</a>';
	}
	if ( '' !== $website_display ) {
		$links_line[] = '<strong>' . esc_html__( 'Web:', 'royal-woo2pdf' ) . '</strong> <a href="' . esc_url( $website ) . '" style="' . $link_style . '">' . esc_html( $website_display ) . '</a>';
	}
	if ( ! empty( $links_line ) ) {
		$line   = implode( ' <span style="color:' . esc_attr( $sep_color ) . ';">&nbsp;|&nbsp;</span> ', $links_line );
		$rows[] = '<span style="color:' . esc_attr( $value_color ) . ';">' . $line . '</span>';
	}

	return implode( '<br />', $rows );
};

$h_mm = $dim['h'];
?>

<?php if ( 'diagonal_split' === $eff ) : ?>
	<?php
	$top_h   = $is_landscape ? 76 : 112;
	$mid_h   = $is_landscape ? 88 : 124;
	$bot_h   = $h_mm - $top_h - $mid_h - 4;
	$pad_x   = $is_landscape ? '22mm' : '20mm';
	?>
	<table cellpadding="0" cellspacing="0" width="100%" style="width:100%; border-collapse:collapse;">
		<tr>
			<td style="height:<?php echo esc_attr( $top_h ); ?>mm; vertical-align:middle; padding:18mm <?php echo esc_attr( $pad_x ); ?> 6mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $logo_badge ) : ?>
					<div style="margin-bottom:16px;"><?php echo $logo_badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endif; ?>
				<div style="font-size:<?php echo $is_landscape ? '26pt' : '28pt'; ?>; font-weight:bold; color:#ffffff; line-height:1.18;"><?php echo esc_html( $shop_name ); ?></div>
				<?php if ( '' !== $tagline ) : ?>
					<div style="font-size:11.5pt; color:#e2e8f0; margin-top:6px; line-height:1.35;"><?php echo esc_html( $tagline ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $mid_h ); ?>mm; vertical-align:middle; padding:14mm <?php echo esc_attr( $pad_x ); ?> 4mm <?php echo esc_attr( $pad_x ); ?>;">
				<table cellpadding="0" cellspacing="0" style="margin-bottom:12px;">
					<tr>
						<td style="background-color:<?php echo esc_attr( $a ); ?>; color:#ffffff; font-size:8pt; font-weight:bold; letter-spacing:1.4px; padding:4px 12px; border-radius:3px;">
							<?php echo esc_html( strtoupper( __( 'Product Catalog', 'royal-woo2pdf' ) ) ); ?>
						</td>
					</tr>
				</table>
				<div style="font-size:<?php echo $is_landscape ? '26pt' : '29pt'; ?>; font-weight:bold; color:<?php echo esc_attr( $text ); ?>; line-height:1.2;"><?php echo esc_html( $catalog_title ); ?></div>
				<table cellpadding="0" cellspacing="0" style="margin-top:14px; margin-bottom:12px;">
					<tr>
						<td style="width:46mm; height:3px; line-height:3px; background-color:<?php echo esc_attr( $p ); ?>; font-size:1pt;">&nbsp;</td>
						<td style="width:16mm; height:3px; line-height:3px; background-color:<?php echo esc_attr( $a ); ?>; font-size:1pt;">&nbsp;</td>
					</tr>
				</table>
				<?php if ( $show_date ) : ?>
					<div style="font-size:10.5pt; font-weight:bold; color:<?php echo esc_attr( $p ); ?>;"><?php echo esc_html( $date_label ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $bot_h ); ?>mm; vertical-align:bottom; padding:0 <?php echo esc_attr( $pad_x ); ?> 12mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $has_contact ) : ?>
					<table cellpadding="0" cellspacing="0" width="100%" style="background-color:<?php echo esc_attr( $psoft ); ?>; border-left:4px solid <?php echo esc_attr( $a ); ?>;">
						<tr>
							<td style="padding:12px 16px; font-size:9.2pt; line-height:1.65;">
								<?php echo $render_contact_rows( $p, $text, '#94a3b8', $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</td>
						</tr>
					</table>
				<?php endif; ?>
			</td>
		</tr>
	</table>

<?php elseif ( 'geometric_dark' === $eff ) : ?>
	<?php
	$top_h = $is_landscape ? 58 : 82;
	$mid_h = $is_landscape ? 104 : 150;
	$bot_h = $h_mm - $top_h - $mid_h - 4;
	$pad_x = $is_landscape ? '24mm' : '22mm';
	?>
	<table cellpadding="0" cellspacing="0" width="100%" style="width:100%; border-collapse:collapse;">
		<tr>
			<td style="height:<?php echo esc_attr( $top_h ); ?>mm; vertical-align:bottom; padding:16mm <?php echo esc_attr( $pad_x ); ?> 4mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $logo_badge ) : ?>
					<?php echo $logo_badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div style="height:14px; line-height:14px; font-size:1pt;">&nbsp;</div>
				<?php endif; ?>
				<table cellpadding="0" cellspacing="0">
					<tr>
						<td style="background-color:<?php echo esc_attr( $a ); ?>; color:#0f172a; font-size:8pt; font-weight:bold; letter-spacing:1.4px; padding:4px 12px;">
							<?php echo esc_html( strtoupper( __( 'Official Price List', 'royal-woo2pdf' ) ) ); ?>
						</td>
					</tr>
				</table>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $mid_h ); ?>mm; vertical-align:middle; padding:6mm <?php echo esc_attr( $pad_x ); ?> 6mm <?php echo esc_attr( $pad_x ); ?>;">
				<div style="font-size:<?php echo $is_landscape ? '26pt' : '30pt'; ?>; font-weight:bold; color:#ffffff; line-height:1.18;"><?php echo esc_html( $shop_name ); ?></div>
				<?php if ( '' !== $tagline ) : ?>
					<div style="font-size:11.5pt; color:#cbd5e1; margin-top:6px; line-height:1.35;"><?php echo esc_html( $tagline ); ?></div>
				<?php endif; ?>
				<table cellpadding="0" cellspacing="0" style="margin-top:20px; margin-bottom:20px;">
					<tr>
						<td style="width:28mm; height:4px; line-height:4px; background-color:<?php echo esc_attr( $a ); ?>; font-size:1pt;">&nbsp;</td>
						<td style="width:42mm; height:4px; line-height:4px; background-color:<?php echo esc_attr( $p ); ?>; font-size:1pt;">&nbsp;</td>
					</tr>
				</table>
				<div style="font-size:<?php echo $is_landscape ? '22pt' : '24pt'; ?>; font-weight:bold; color:#f8fafc; line-height:1.25;"><?php echo esc_html( $catalog_title ); ?></div>
				<?php if ( $show_date ) : ?>
					<table cellpadding="0" cellspacing="0" style="margin-top:16px;">
						<tr>
							<td style="border:1px solid <?php echo esc_attr( $a ); ?>; color:<?php echo esc_attr( $a ); ?>; font-size:9.5pt; font-weight:bold; padding:5px 14px;">
								<?php echo esc_html( $edition_label ); ?>
							</td>
						</tr>
					</table>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $bot_h ); ?>mm; vertical-align:bottom; padding:0 <?php echo esc_attr( $pad_x ); ?> 14mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $has_contact ) : ?>
					<table cellpadding="0" cellspacing="0" width="100%" style="background-color:#162033; border-top:2.5px solid <?php echo esc_attr( $a ); ?>;">
						<tr>
							<td style="padding:12px 16px; font-size:9pt; line-height:1.68;">
								<?php echo $render_contact_rows( $a, '#e2e8f0', '#64748b', '#f8fafc' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</td>
						</tr>
					</table>
				<?php endif; ?>
			</td>
		</tr>
	</table>

<?php elseif ( 'sidebar_editorial' === $eff ) : ?>
	<?php
	$side_w = $is_landscape ? 68 : 54;
	$side_t = $side_w + 3.5;
	?>
	<table cellpadding="0" cellspacing="0" width="100%" style="width:100%; border-collapse:collapse;">
		<tr>
			<td style="width:<?php echo esc_attr( $side_t ); ?>mm; height:<?php echo esc_attr( $h_mm - 2 ); ?>mm; vertical-align:top; padding:22mm 6mm 16mm 6mm; text-align:center;">
				<?php if ( $logo_sidebar ) : ?>
					<?php echo $logo_sidebar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>
			</td>
			<td style="height:<?php echo esc_attr( $h_mm - 2 ); ?>mm; vertical-align:top; padding:0 16mm 0 12mm;">
				<table cellpadding="0" cellspacing="0" width="100%">
					<tr>
						<td style="height:<?php echo $is_landscape ? 26 : 36; ?>mm; vertical-align:bottom; padding-bottom:6px;">
							<div style="font-size:8.5pt; font-weight:bold; letter-spacing:2px; color:<?php echo esc_attr( $a ); ?>;">
								<?php echo esc_html( strtoupper( __( 'Product Catalog', 'royal-woo2pdf' ) ) ); ?>
							</div>
						</td>
					</tr>
					<tr>
						<td style="height:<?php echo $is_landscape ? 118 : 178; ?>mm; vertical-align:middle;">
							<div style="font-size:<?php echo $is_landscape ? '24pt' : '27pt'; ?>; font-weight:bold; color:<?php echo esc_attr( $p ); ?>; line-height:1.18;"><?php echo esc_html( $shop_name ); ?></div>
							<?php if ( '' !== $tagline ) : ?>
								<div style="font-size:11pt; color:<?php echo esc_attr( $muted ); ?>; margin-top:6px; line-height:1.38;"><?php echo esc_html( $tagline ); ?></div>
							<?php endif; ?>
							<table cellpadding="0" cellspacing="0" style="margin-top:20px; margin-bottom:20px;">
								<tr>
									<td style="width:42mm; height:3.5px; line-height:3.5px; background-color:<?php echo esc_attr( $a ); ?>; font-size:1pt;">&nbsp;</td>
								</tr>
							</table>
							<div style="font-size:<?php echo $is_landscape ? '24pt' : '26pt'; ?>; font-weight:bold; color:<?php echo esc_attr( $text ); ?>; line-height:1.22;"><?php echo esc_html( $catalog_title ); ?></div>
							<?php if ( $show_date ) : ?>
								<table cellpadding="0" cellspacing="0" style="margin-top:16px;">
									<tr>
										<td style="background-color:<?php echo esc_attr( $psoft ); ?>; border-left:3px solid <?php echo esc_attr( $p ); ?>; color:<?php echo esc_attr( $p ); ?>; font-size:9.5pt; font-weight:bold; padding:6px 14px;">
											<?php echo esc_html( $edition_label ); ?>
										</td>
									</tr>
								</table>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td style="height:<?php echo $is_landscape ? 60 : 76; ?>mm; vertical-align:bottom; padding-bottom:16mm;">
							<?php if ( $has_contact ) : ?>
								<table cellpadding="0" cellspacing="0" width="100%" style="border-top:1.5px solid <?php echo esc_attr( $p ); ?>;">
									<tr>
										<td style="padding-top:12px; font-size:9pt; line-height:1.68;">
											<?php echo $render_contact_rows( $p, $text, '#94a3b8', $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</td>
									</tr>
								</table>
							<?php endif; ?>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>

<?php elseif ( 'wave_modern' === $eff ) : ?>
	<?php
	$top_h = $is_landscape ? 72 : 106;
	$bot_h = $is_landscape ? 38 : 48;
	$mid_h = $h_mm - $top_h - $bot_h - 1;
	$pad_x = $is_landscape ? '24mm' : '20mm';
	?>
	<table cellpadding="0" cellspacing="0" width="100%" style="width:100%; border-collapse:collapse;">
		<tr>
			<td style="height:<?php echo esc_attr( $top_h ); ?>mm; vertical-align:middle; text-align:center; padding:12mm <?php echo esc_attr( $pad_x ); ?> 8mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $logo_badge_centered ) : ?>
					<div style="margin-bottom:14px;"><?php echo $logo_badge_centered; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endif; ?>
				<div style="font-size:<?php echo $is_landscape ? '25pt' : '28pt'; ?>; font-weight:bold; color:#ffffff; line-height:1.18;"><?php echo esc_html( $shop_name ); ?></div>
				<?php if ( '' !== $tagline ) : ?>
					<div style="font-size:11pt; color:#e2e8f0; margin-top:5px; line-height:1.35;"><?php echo esc_html( $tagline ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $mid_h ); ?>mm; vertical-align:middle; text-align:center; padding:6mm <?php echo esc_attr( $pad_x ); ?> 6mm <?php echo esc_attr( $pad_x ); ?>;">
				<table cellpadding="0" cellspacing="0" align="center" style="margin:0 auto 14px auto;">
					<tr>
						<td style="background-color:<?php echo esc_attr( $a ); ?>; color:#ffffff; font-size:8pt; font-weight:bold; letter-spacing:1.4px; padding:4px 16px; border-radius:999px;">
							<?php echo esc_html( strtoupper( __( 'Catalog & Price List', 'royal-woo2pdf' ) ) ); ?>
						</td>
					</tr>
				</table>
				<div style="font-size:<?php echo $is_landscape ? '26pt' : '29pt'; ?>; font-weight:bold; color:<?php echo esc_attr( $pdeep ); ?>; line-height:1.22;"><?php echo esc_html( $catalog_title ); ?></div>
				<table cellpadding="0" cellspacing="0" align="center" style="margin:14px auto;">
					<tr>
						<td style="width:48mm; height:3px; line-height:3px; background-color:<?php echo esc_attr( $a ); ?>; font-size:1pt;">&nbsp;</td>
					</tr>
				</table>
				<?php if ( $show_date ) : ?>
					<div style="font-size:10.5pt; font-weight:bold; color:<?php echo esc_attr( $p ); ?>;"><?php echo esc_html( $date_label ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $bot_h ); ?>mm; vertical-align:middle; text-align:center; padding:6mm <?php echo esc_attr( $pad_x ); ?> 4mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $has_contact ) : ?>
					<div style="font-size:9pt; line-height:1.68; color:#f1f5f9;">
						<?php echo $render_contact_rows( '#ffffff', '#f1f5f9', $a, '#ffffff' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>
			</td>
		</tr>
	</table>

<?php elseif ( 'luxury_frame' === $eff ) : ?>
	<?php
	$top_h = $is_landscape ? 58 : 88;
	$mid_h = $is_landscape ? 92 : 126;
	$bot_h = $h_mm - $top_h - $mid_h - 1;
	$pad_x = $is_landscape ? '32mm' : '26mm';
	?>
	<table cellpadding="0" cellspacing="0" width="100%" style="width:100%; border-collapse:collapse;">
		<tr>
			<td style="height:<?php echo esc_attr( $top_h ); ?>mm; vertical-align:bottom; text-align:center; padding:22mm <?php echo esc_attr( $pad_x ); ?> 6mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $logo_plain ) : ?>
					<?php echo $logo_plain; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div style="height:18px; line-height:18px; font-size:1pt;">&nbsp;</div>
				<?php endif; ?>
				<div style="font-size:8.5pt; font-weight:bold; letter-spacing:2.4px; color:<?php echo esc_attr( $a ); ?>;">
					<?php echo esc_html( strtoupper( __( 'Official Collection', 'royal-woo2pdf' ) ) ); ?>
				</div>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $mid_h ); ?>mm; vertical-align:middle; text-align:center; padding:6mm <?php echo esc_attr( $pad_x ); ?>;">
				<div style="font-size:<?php echo $is_landscape ? '24pt' : '27pt'; ?>; font-weight:bold; color:<?php echo esc_attr( $p ); ?>; line-height:1.22;"><?php echo esc_html( $shop_name ); ?></div>
				<?php if ( '' !== $tagline ) : ?>
					<div style="font-size:11pt; color:<?php echo esc_attr( $muted ); ?>; margin-top:6px; line-height:1.38;"><?php echo esc_html( $tagline ); ?></div>
				<?php endif; ?>
				<table cellpadding="0" cellspacing="0" align="center" style="margin:22px auto;">
					<tr>
						<td style="width:24mm; height:1.5px; line-height:1.5px; background-color:<?php echo esc_attr( $a ); ?>; font-size:1pt;">&nbsp;</td>
						<td style="width:4mm; height:1.5px; line-height:1.5px; font-size:1pt;">&nbsp;</td>
						<td style="width:5mm; height:5px; line-height:5px; background-color:<?php echo esc_attr( $p ); ?>; font-size:1pt;">&nbsp;</td>
						<td style="width:4mm; height:1.5px; line-height:1.5px; font-size:1pt;">&nbsp;</td>
						<td style="width:24mm; height:1.5px; line-height:1.5px; background-color:<?php echo esc_attr( $a ); ?>; font-size:1pt;">&nbsp;</td>
					</tr>
				</table>
				<div style="font-size:<?php echo $is_landscape ? '22pt' : '24pt'; ?>; font-weight:bold; color:<?php echo esc_attr( $text ); ?>; line-height:1.25;"><?php echo esc_html( $catalog_title ); ?></div>
				<?php if ( $show_date ) : ?>
					<div style="font-size:9.8pt; color:<?php echo esc_attr( $muted ); ?>; margin-top:12px; letter-spacing:0.4px;"><?php echo esc_html( $edition_label ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $bot_h ); ?>mm; vertical-align:bottom; text-align:center; padding:0 <?php echo esc_attr( $pad_x ); ?> 24mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $has_contact ) : ?>
					<table cellpadding="0" cellspacing="0" align="center" style="margin:0 auto 10px auto;">
						<tr>
							<td style="width:34mm; height:1.5px; line-height:1.5px; background-color:<?php echo esc_attr( $p ); ?>; font-size:1pt;">&nbsp;</td>
						</tr>
					</table>
					<div style="font-size:9pt; line-height:1.68;">
						<?php echo $render_contact_rows( $p, $text, $a, $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>
			</td>
		</tr>
	</table>

<?php elseif ( 'spotlight_bold' === $eff ) : ?>
	<?php
	$bot_h  = $is_landscape ? 35 : 47;
	$hero_h = $h_mm - $bot_h - 1;
	$pad_x  = $is_landscape ? '26mm' : '22mm';
	?>
	<table cellpadding="0" cellspacing="0" width="100%" style="width:100%; border-collapse:collapse;">
		<tr>
			<td style="height:<?php echo esc_attr( $hero_h ); ?>mm; vertical-align:middle; text-align:center; padding:18mm <?php echo esc_attr( $pad_x ); ?> 12mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $logo_badge_centered ) : ?>
					<div style="margin-bottom:20px;"><?php echo $logo_badge_centered; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endif; ?>
				<div style="font-size:<?php echo $is_landscape ? '28pt' : '32pt'; ?>; font-weight:bold; color:#ffffff; line-height:1.18;"><?php echo esc_html( $shop_name ); ?></div>
				<?php if ( '' !== $tagline ) : ?>
					<table cellpadding="0" cellspacing="0" align="center" style="margin:12px auto 0 auto;">
						<tr>
							<td style="background-color:<?php echo esc_attr( $a ); ?>; color:#ffffff; font-size:10pt; font-weight:bold; padding:5px 18px; border-radius:999px;">
								<?php echo esc_html( $tagline ); ?>
							</td>
						</tr>
					</table>
				<?php endif; ?>
				<table cellpadding="0" cellspacing="0" align="center" style="margin:24px auto 18px auto;">
					<tr>
						<td style="width:52mm; height:2px; line-height:2px; background-color:#ffffff; font-size:1pt;">&nbsp;</td>
					</tr>
				</table>
				<div style="font-size:<?php echo $is_landscape ? '22pt' : '25pt'; ?>; font-weight:bold; color:#f8fafc; line-height:1.25;"><?php echo esc_html( $catalog_title ); ?></div>
				<?php if ( $show_date ) : ?>
					<div style="font-size:10.5pt; color:#e2e8f0; margin-top:12px; font-weight:bold;"><?php echo esc_html( $date_label ); ?></div>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $bot_h ); ?>mm; vertical-align:middle; text-align:center; padding:4mm <?php echo esc_attr( $pad_x ); ?> 4mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $has_contact ) : ?>
					<div style="font-size:9.2pt; line-height:1.68;">
						<?php echo $render_contact_rows( $p, $text, $a, $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>
			</td>
		</tr>
	</table>

<?php else : ?>
	<?php
	// Executive Gradient (full-bleed primary gradient).
	$top_h = $is_landscape ? 58 : 88;
	$mid_h = $is_landscape ? 92 : 134;
	$bot_h = $h_mm - $top_h - $mid_h - 6;
	$pad_x = $is_landscape ? '24mm' : '22mm';
	?>
	<table cellpadding="0" cellspacing="0" width="100%" style="width:100%; border-collapse:collapse;">
		<tr>
			<td style="height:<?php echo esc_attr( $top_h ); ?>mm; vertical-align:bottom; padding:20mm <?php echo esc_attr( $pad_x ); ?> 6mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $logo_badge ) : ?>
					<?php echo $logo_badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div style="height:14px; line-height:14px; font-size:1pt;">&nbsp;</div>
				<?php endif; ?>
				<table cellpadding="0" cellspacing="0">
					<tr>
						<td style="background-color:<?php echo esc_attr( $a ); ?>; color:#ffffff; font-size:8pt; font-weight:bold; letter-spacing:1.6px; padding:4px 13px;">
							<?php echo esc_html( strtoupper( __( 'Official Product Catalog', 'royal-woo2pdf' ) ) ); ?>
						</td>
					</tr>
				</table>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $mid_h ); ?>mm; vertical-align:middle; padding:6mm <?php echo esc_attr( $pad_x ); ?> 6mm <?php echo esc_attr( $pad_x ); ?>;">
				<div style="font-size:<?php echo $is_landscape ? '27pt' : '32pt'; ?>; font-weight:bold; color:#ffffff; line-height:1.18;"><?php echo esc_html( $shop_name ); ?></div>
				<?php if ( '' !== $tagline ) : ?>
					<div style="font-size:12pt; color:#e2e8f0; margin-top:7px; line-height:1.38;"><?php echo esc_html( $tagline ); ?></div>
				<?php endif; ?>
				<table cellpadding="0" cellspacing="0" style="margin-top:20px; margin-bottom:20px;">
					<tr>
						<td style="width:52mm; height:4px; line-height:4px; background-color:<?php echo esc_attr( $a ); ?>; font-size:1pt;">&nbsp;</td>
					</tr>
				</table>
				<div style="font-size:<?php echo $is_landscape ? '22pt' : '24pt'; ?>; font-weight:bold; color:#f8fafc; line-height:1.25;"><?php echo esc_html( $catalog_title ); ?></div>
				<?php if ( $show_date ) : ?>
					<table cellpadding="0" cellspacing="0" style="margin-top:16px;">
						<tr>
							<td style="background-color:<?php echo esc_attr( $pdeep ); ?>; border-left:3.5px solid <?php echo esc_attr( $a ); ?>; color:#f8fafc; font-size:9.8pt; font-weight:bold; padding:6px 14px;">
								<?php echo esc_html( $date_label ); ?>
							</td>
						</tr>
					</table>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td style="height:<?php echo esc_attr( $bot_h ); ?>mm; vertical-align:bottom; padding:0 <?php echo esc_attr( $pad_x ); ?> 14mm <?php echo esc_attr( $pad_x ); ?>;">
				<?php if ( $has_contact ) : ?>
					<table cellpadding="0" cellspacing="0" width="100%" style="background-color:<?php echo esc_attr( $pdeep ); ?>; border-top:2px solid <?php echo esc_attr( $a ); ?>;">
						<tr>
							<td style="padding:12px 16px; font-size:9.2pt; line-height:1.68;">
								<?php echo $render_contact_rows( $a, '#f1f5f9', '#94a3b8', '#ffffff' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</td>
						</tr>
					</table>
				<?php endif; ?>
			</td>
		</tr>
	</table>
<?php endif; ?>
