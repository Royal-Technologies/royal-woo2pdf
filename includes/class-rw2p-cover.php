<?php
/**
 * Full-page vector SVG cover background builder for Royal Woo2PDF.
 *
 * Generates crisp, edge-to-edge A4 Portrait (210x297) and Landscape (297x210)
 * vector backgrounds tailored to the selected cover design and shop colors.
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RW2P_Cover
 */
class RW2P_Cover {

	/**
	 * Return page dimensions in millimetres for portrait or landscape A4.
	 *
	 * @param string $paper 'portrait' or 'landscape'.
	 * @return array{w:int,h:int,is_landscape:bool}
	 */
	public static function get_dimensions( $paper ) {
		$is_landscape = ( 'landscape' === $paper );
		return array(
			'w'            => $is_landscape ? 297 : 210,
			'h'            => $is_landscape ? 210 : 297,
			'is_landscape' => $is_landscape,
		);
	}

	/**
	 * Build an mPDF-safe full-page vector SVG string for the selected cover design.
	 *
	 * Uses only mPDF-verified primitives (linearGradient, rect, circle, polygon, path, line)
	 * so rendering is sharp and consistent across PHP 7.4 - 8.4 and mPDF 8.2+.
	 *
	 * @param string $design  Effective cover design slug.
	 * @param array  $palette Derived color palette array.
	 * @param string $paper   'portrait' or 'landscape'.
	 * @return string Complete SVG markup.
	 */
	public static function build_svg( $design, $palette, $paper = 'portrait' ) {
		$dim = self::get_dimensions( $paper );
		$w   = $dim['w'];
		$h   = $dim['h'];
		$l   = $dim['is_landscape'];

		$p      = self::safe_hex( $palette['primary'] ?? '#14532d', '#14532d' );
		$pdark  = self::safe_hex( $palette['primary_dark'] ?? RW2P_Settings::shade_hex( $p, 0.28 ), '#0f3f22' );
		$pdeep  = self::safe_hex( $palette['primary_deep'] ?? RW2P_Settings::shade_hex( $p, 0.48 ), '#092414' );
		$pmid   = self::safe_hex( $palette['primary_mid'] ?? RW2P_Settings::tint_hex( $p, 0.65 ), '#94b8a1' );
		$psoft  = self::safe_hex( $palette['primary_soft'] ?? RW2P_Settings::tint_hex( $p, 0.90 ), '#eef5f0' );
		$ppale  = self::safe_hex( $palette['primary_pale'] ?? RW2P_Settings::tint_hex( $p, 0.95 ), '#f6faf7' );
		$a      = self::safe_hex( $palette['accent'] ?? '#d97706', '#d97706' );
		$alight = self::safe_hex( $palette['accent_light'] ?? RW2P_Settings::tint_hex( $a, 0.25 ), '#e6993e' );

		switch ( $design ) {
			case 'diagonal_split':
				$body = self::svg_diagonal_split( $w, $h, $l, $p, $pdark, $pdeep, $psoft, $a, $alight );
				break;

			case 'geometric_dark':
				$body = self::svg_geometric_dark( $w, $h, $l, $p, $pdark, $a, $alight );
				break;

			case 'sidebar_editorial':
				$body = self::svg_sidebar_editorial( $w, $h, $l, $p, $pdark, $pdeep, $pmid, $psoft, $ppale, $a );
				break;

			case 'wave_modern':
				$body = self::svg_wave_modern( $w, $h, $l, $p, $pdark, $pdeep, $pmid, $psoft, $ppale, $a, $alight );
				break;

			case 'luxury_frame':
				$body = self::svg_luxury_frame( $w, $h, $l, $p, $pdark, $pmid, $ppale, $a );
				break;

			case 'spotlight_bold':
				$body = self::svg_spotlight_bold( $w, $h, $l, $p, $pdark, $pdeep, $a, $alight );
				break;

			case 'executive_gradient':
			default:
				$body = self::svg_executive_gradient( $w, $h, $l, $p, $pdark, $pdeep, $a, $alight );
				break;
		}

		return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">' . $body . '</svg>';
	}

	/**
	 * Executive Gradient: deep full-bleed primary gradient with concentric rings,
	 * dot accents, subtle inner frame, and bottom accent bar.
	 */
	private static function svg_executive_gradient( $w, $h, $l, $p, $pdark, $pdeep, $a, $alight ) {
		$cx1 = $w + 6;
		$cy1 = $l ? 22 : 34;
		$r1  = $l ? 96 : 108;
		$r2  = $l ? 68 : 76;
		$r3  = $l ? 42 : 48;

		$cx2 = -8;
		$cy2 = $h - ( $l ? 18 : 30 );
		$ra1 = $l ? 68 : 82;
		$ra2 = $l ? 46 : 56;

		// Subtle dot matrix in top-left.
		$dots = '';
		$dx0  = 14;
		$dy0  = 14;
		for ( $row = 0; $row < 5; $row++ ) {
			for ( $col = 0; $col < 6; $col++ ) {
				$dots .= '<circle cx="' . ( $dx0 + $col * 5.2 ) . '" cy="' . ( $dy0 + $row * 5.2 ) . '" r="0.85" fill="#ffffff" fill-opacity="0.22" />';
			}
		}

		$bar_h = 5.5;
		$inset = 9;
		$fw    = $w - ( $inset * 2 );
		$fh    = $h - ( $inset * 2 ) - $bar_h;

		$diag_x1 = $l ? 185 : 112;
		$diag_x2 = $l ? 245 : 170;

		return '
		<defs>
			<linearGradient id="rw2p_exec_bg" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="' . $pdeep . '" />
				<stop offset="52%" stop-color="' . $pdark . '" />
				<stop offset="100%" stop-color="' . $p . '" />
			</linearGradient>
			<linearGradient id="rw2p_exec_acc" x1="0%" y1="0%" x2="100%" y2="0%">
				<stop offset="0%" stop-color="' . $a . '" />
				<stop offset="100%" stop-color="' . $alight . '" />
			</linearGradient>
		</defs>
		<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="url(#rw2p_exec_bg)" />
		<polygon points="' . $diag_x1 . ',0 ' . $diag_x2 . ',0 ' . $w . ',' . ( $h * 0.48 ) . ' ' . $w . ',0" fill="#ffffff" fill-opacity="0.04" />
		<circle cx="' . $cx1 . '" cy="' . $cy1 . '" r="' . $r1 . '" fill="#ffffff" fill-opacity="0.055" />
		<circle cx="' . $cx1 . '" cy="' . $cy1 . '" r="' . $r2 . '" fill="#ffffff" fill-opacity="0.05" />
		<circle cx="' . $cx1 . '" cy="' . $cy1 . '" r="' . $r3 . '" fill="none" stroke="#ffffff" stroke-opacity="0.16" stroke-width="0.6" />
		<circle cx="' . $cx2 . '" cy="' . $cy2 . '" r="' . $ra1 . '" fill="' . $a . '" fill-opacity="0.14" />
		<circle cx="' . $cx2 . '" cy="' . $cy2 . '" r="' . $ra2 . '" fill="' . $a . '" fill-opacity="0.10" />
		' . $dots . '
		<rect x="' . $inset . '" y="' . $inset . '" width="' . $fw . '" height="' . $fh . '" fill="none" stroke="#ffffff" stroke-opacity="0.16" stroke-width="0.45" />
		<rect x="0" y="' . ( $h - $bar_h ) . '" width="' . $w . '" height="' . $bar_h . '" fill="url(#rw2p_exec_acc)" />
		<rect x="0" y="0" width="4" height="' . ( $h - $bar_h ) . '" fill="' . $a . '" fill-opacity="0.85" />
		';
	}

	/**
	 * Diagonal Split: bold diagonal primary canvas above crisp white editorial lower half.
	 */
	private static function svg_diagonal_split( $w, $h, $l, $p, $pdark, $pdeep, $psoft, $a, $alight ) {
		$y_left  = $l ? 114 : 154;
		$y_right = $l ? 70 : 108;
		$band    = $l ? 6.5 : 8;
		$echo    = $l ? 13 : 16;

		return '
		<defs>
			<linearGradient id="rw2p_diag_bg" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="' . $pdeep . '" />
				<stop offset="60%" stop-color="' . $pdark . '" />
				<stop offset="100%" stop-color="' . $p . '" />
			</linearGradient>
			<linearGradient id="rw2p_diag_acc" x1="0%" y1="0%" x2="100%" y2="0%">
				<stop offset="0%" stop-color="' . $a . '" />
				<stop offset="100%" stop-color="' . $alight . '" />
			</linearGradient>
		</defs>
		<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="#ffffff" />
		<polygon points="0,0 ' . $w . ',0 ' . $w . ',' . ( $y_right + $echo ) . ' 0,' . ( $y_left + $echo ) . '" fill="' . $psoft . '" />
		<polygon points="0,0 ' . $w . ',0 ' . $w . ',' . ( $y_right + $band ) . ' 0,' . ( $y_left + $band ) . '" fill="url(#rw2p_diag_acc)" />
		<polygon points="0,0 ' . $w . ',0 ' . $w . ',' . $y_right . ' 0,' . $y_left . '" fill="url(#rw2p_diag_bg)" />
		<circle cx="' . ( $w - 18 ) . '" cy="' . ( $l ? 20 : 28 ) . '" r="' . ( $l ? 56 : 64 ) . '" fill="#ffffff" fill-opacity="0.06" />
		<circle cx="' . ( $w - 18 ) . '" cy="' . ( $l ? 20 : 28 ) . '" r="' . ( $l ? 36 : 42 ) . '" fill="none" stroke="#ffffff" stroke-opacity="0.14" stroke-width="0.6" />
		<polygon points="' . ( $w - 52 ) . ',' . $h . ' ' . $w . ',' . $h . ' ' . $w . ',' . ( $h - 46 ) . '" fill="' . $psoft . '" />
		<rect x="0" y="' . ( $h - 4 ) . '" width="' . $w . '" height="4" fill="' . $p . '" />
		<rect x="0" y="' . ( $h - 4 ) . '" width="' . ( $l ? 84 : 62 ) . '" height="4" fill="' . $a . '" />
		';
	}

	/**
	 * Dark Geometric Tech: obsidian background with layered geometric facets and bright accent bars.
	 */
	private static function svg_geometric_dark( $w, $h, $l, $p, $pdark, $a, $alight ) {
		// Faint tech grid lines across upper half.
		$grid = '';
		$step = 18;
		$gh   = $l ? 115 : 155;
		for ( $x = $step; $x < $w; $x += $step ) {
			$grid .= '<line x1="' . $x . '" y1="0" x2="' . $x . '" y2="' . $gh . '" stroke="#ffffff" stroke-opacity="0.045" stroke-width="0.35" />';
		}
		for ( $y = $step; $y < $gh; $y += $step ) {
			$grid .= '<line x1="0" y1="' . $y . '" x2="' . $w . '" y2="' . $y . '" stroke="#ffffff" stroke-opacity="0.045" stroke-width="0.35" />';
		}

		$p1_x = $l ? 182 : 106;
		$p2_x = $l ? 225 : 148;
		$p3_y = $l ? 118 : 150;

		return '
		<defs>
			<linearGradient id="rw2p_geo_bg" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="#090e1a" />
				<stop offset="55%" stop-color="#0f172a" />
				<stop offset="100%" stop-color="#1e293b" />
			</linearGradient>
			<linearGradient id="rw2p_geo_acc" x1="0%" y1="0%" x2="100%" y2="0%">
				<stop offset="0%" stop-color="' . $a . '" />
				<stop offset="100%" stop-color="' . $alight . '" />
			</linearGradient>
			<linearGradient id="rw2p_geo_pri" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="' . $p . '" />
				<stop offset="100%" stop-color="' . $pdark . '" />
			</linearGradient>
		</defs>
		<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="url(#rw2p_geo_bg)" />
		' . $grid . '
		<polygon points="' . $p1_x . ',0 ' . $w . ',0 ' . $w . ',' . $p3_y . '" fill="url(#rw2p_geo_pri)" fill-opacity="0.58" />
		<polygon points="' . $p2_x . ',0 ' . $w . ',0 ' . $w . ',' . ( $p3_y * 0.56 ) . '" fill="' . $p . '" fill-opacity="0.45" />
		<polygon points="' . ( $w - 58 ) . ',0 ' . ( $w - 28 ) . ',0 ' . $w . ',' . ( $l ? 40 : 52 ) . ' ' . $w . ',' . ( $l ? 62 : 76 ) . '" fill="' . $a . '" fill-opacity="0.32" />
		<polygon points="0,' . ( $h - 54 ) . ' ' . ( $l ? 88 : 74 ) . ',' . $h . ' 0,' . $h . '" fill="' . $p . '" fill-opacity="0.35" />
		<polygon points="' . ( $w - 92 ) . ',' . $h . ' ' . $w . ',' . ( $h - 68 ) . ' ' . $w . ',' . $h . '" fill="' . $a . '" fill-opacity="0.16" />
		<line x1="' . $p1_x . '" y1="0" x2="' . $w . '" y2="' . $p3_y . '" stroke="' . $a . '" stroke-opacity="0.8" stroke-width="0.9" />
		<rect x="0" y="0" width="6" height="' . $h . '" fill="url(#rw2p_geo_pri)" />
		<rect x="0" y="0" width="6" height="' . ( $l ? 62 : 90 ) . '" fill="url(#rw2p_geo_acc)" />
		<rect x="0" y="0" width="' . $w . '" height="3.5" fill="url(#rw2p_geo_acc)" />
		<rect x="0" y="' . ( $h - 3.5 ) . '" width="' . $w . '" height="3.5" fill="url(#rw2p_geo_acc)" />
		';
	}

	/**
	 * Sidebar Editorial: full-height bold left band with accent trim on a soft tinted canvas.
	 */
	private static function svg_sidebar_editorial( $w, $h, $l, $p, $pdark, $pdeep, $pmid, $psoft, $ppale, $a ) {
		$sw = $l ? 68 : 54;

		return '
		<defs>
			<linearGradient id="rw2p_side_bg" x1="0%" y1="0%" x2="0%" y2="100%">
				<stop offset="0%" stop-color="' . $pdeep . '" />
				<stop offset="55%" stop-color="' . $pdark . '" />
				<stop offset="100%" stop-color="' . $p . '" />
			</linearGradient>
		</defs>
		<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="' . $ppale . '" />
		<rect x="' . $sw . '" y="0" width="' . ( $w - $sw ) . '" height="' . $h . '" fill="#ffffff" fill-opacity="0.55" />
		<circle cx="' . ( $w + 6 ) . '" cy="' . ( $h - 24 ) . '" r="' . ( $l ? 78 : 86 ) . '" fill="' . $psoft . '" />
		<circle cx="' . ( $w + 6 ) . '" cy="' . ( $h - 24 ) . '" r="' . ( $l ? 54 : 60 ) . '" fill="none" stroke="' . $pmid . '" stroke-opacity="0.55" stroke-width="0.6" />
		<rect x="0" y="0" width="' . $sw . '" height="' . $h . '" fill="url(#rw2p_side_bg)" />
		<circle cx="' . ( $sw / 2 ) . '" cy="' . ( $h - 28 ) . '" r="38" fill="#ffffff" fill-opacity="0.06" />
		<circle cx="' . ( $sw / 2 ) . '" cy="' . ( $h - 28 ) . '" r="24" fill="none" stroke="#ffffff" fill-opacity="0.0" stroke-opacity="0.16" stroke-width="0.5" />
		<rect x="' . $sw . '" y="0" width="3.5" height="' . $h . '" fill="' . $a . '" />
		<rect x="' . ( $w - 34 ) . '" y="14" width="20" height="2" fill="' . $a . '" />
		<rect x="' . ( $sw + 3.5 ) . '" y="' . ( $h - 4 ) . '" width="' . ( $w - $sw - 3.5 ) . '" height="4" fill="' . $p . '" />
		';
	}

	/**
	 * Modern Wave: sweeping layered SVG waves top & bottom framing a soft tinted canvas.
	 */
	private static function svg_wave_modern( $w, $h, $l, $p, $pdark, $pdeep, $pmid, $psoft, $ppale, $a, $alight ) {
		$top_h = $l ? 78 : 112;
		$bot_y = $h - ( $l ? 42 : 52 );

		$top_wave_main = sprintf(
			'M 0,0 L %1$d,0 L %1$d,%2$s C %3$s,%4$s %5$s,%6$s 0,%7$s Z',
			$w,
			$top_h - 14,
			round( $w * 0.68 ),
			$top_h + 24,
			round( $w * 0.30 ),
			$top_h - 28,
			$top_h + 2
		);
		$top_wave_mid = sprintf(
			'M 0,0 L %1$d,0 L %1$d,%2$s C %3$s,%4$s %5$s,%6$s 0,%7$s Z',
			$w,
			$top_h - 4,
			round( $w * 0.66 ),
			$top_h + 34,
			round( $w * 0.28 ),
			$top_h - 16,
			$top_h + 12
		);
		$top_wave_acc = sprintf(
			'M 0,0 L %1$d,0 L %1$d,%2$s C %3$s,%4$s %5$s,%6$s 0,%7$s Z',
			$w,
			$top_h - 10,
			round( $w * 0.67 ),
			$top_h + 29,
			round( $w * 0.29 ),
			$top_h - 22,
			$top_h + 6
		);

		$bot_wave_soft = sprintf(
			'M 0,%1$s C %2$s,%3$s %4$s,%5$s %6$d,%7$s L %6$d,%8$d L 0,%8$d Z',
			$bot_y - 10,
			round( $w * 0.34 ),
			$bot_y - 26,
			round( $w * 0.70 ),
			$bot_y + 10,
			$w,
			$bot_y - 16,
			$h
		);
		$bot_wave_main = sprintf(
			'M 0,%1$s C %2$s,%3$s %4$s,%5$s %6$d,%7$s L %6$d,%8$d L 0,%8$d Z',
			$bot_y + 2,
			round( $w * 0.36 ),
			$bot_y - 14,
			round( $w * 0.72 ),
			$bot_y + 16,
			$w,
			$bot_y - 6,
			$h
		);

		return '
		<defs>
			<linearGradient id="rw2p_wave_top" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="' . $pdeep . '" />
				<stop offset="60%" stop-color="' . $pdark . '" />
				<stop offset="100%" stop-color="' . $p . '" />
			</linearGradient>
			<linearGradient id="rw2p_wave_bot" x1="0%" y1="0%" x2="100%" y2="0%">
				<stop offset="0%" stop-color="' . $pdark . '" />
				<stop offset="100%" stop-color="' . $p . '" />
			</linearGradient>
			<linearGradient id="rw2p_wave_acc" x1="0%" y1="0%" x2="100%" y2="0%">
				<stop offset="0%" stop-color="' . $a . '" />
				<stop offset="100%" stop-color="' . $alight . '" />
			</linearGradient>
		</defs>
		<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="' . $ppale . '" />
		<circle cx="' . ( $w - 22 ) . '" cy="' . ( $l ? 128 : 185 ) . '" r="38" fill="' . $psoft . '" />
		<circle cx="24" cy="' . ( $l ? 120 : 172 ) . '" r="28" fill="' . $psoft . '" />
		<path d="' . $top_wave_mid . '" fill="' . $pmid . '" fill-opacity="0.45" />
		<path d="' . $top_wave_acc . '" fill="url(#rw2p_wave_acc)" />
		<path d="' . $top_wave_main . '" fill="url(#rw2p_wave_top)" />
		<circle cx="22" cy="18" r="36" fill="#ffffff" fill-opacity="0.06" />
		<circle cx="' . ( $w - 18 ) . '" cy="28" r="46" fill="#ffffff" fill-opacity="0.05" />
		<path d="' . $bot_wave_soft . '" fill="' . $pmid . '" fill-opacity="0.42" />
		<path d="' . $bot_wave_main . '" fill="url(#rw2p_wave_bot)" />
		';
	}

	/**
	 * Minimal Luxury Frame: refined warm ivory paper with double hairline border and corner ornaments.
	 */
	private static function svg_luxury_frame( $w, $h, $l, $p, $pdark, $pmid, $ppale, $a ) {
		$o  = 11;
		$i  = 14.5;
		$ow = $w - ( $o * 2 );
		$oh = $h - ( $o * 2 );
		$iw = $w - ( $i * 2 );
		$ih = $h - ( $i * 2 );

		$cx = $w / 2;

		return '
		<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="#fcfbf7" />
		<polygon points="0,0 56,0 0,56" fill="' . $ppale . '" />
		<polygon points="' . $w . ',0 ' . ( $w - 56 ) . ',0 ' . $w . ',56" fill="' . $ppale . '" />
		<polygon points="0,' . $h . ' 56,' . $h . ' 0,' . ( $h - 56 ) . '" fill="' . $ppale . '" />
		<polygon points="' . $w . ',' . $h . ' ' . ( $w - 56 ) . ',' . $h . ' ' . $w . ',' . ( $h - 56 ) . '" fill="' . $ppale . '" />
		<rect x="' . $o . '" y="' . $o . '" width="' . $ow . '" height="' . $oh . '" fill="none" stroke="' . $p . '" stroke-width="0.75" />
		<rect x="' . $i . '" y="' . $i . '" width="' . $iw . '" height="' . $ih . '" fill="none" stroke="' . $a . '" stroke-width="0.45" />
		<rect x="' . ( $o - 1.5 ) . '" y="' . ( $o - 1.5 ) . '" width="6" height="6" fill="' . $pdark . '" />
		<rect x="' . ( $w - $o - 4.5 ) . '" y="' . ( $o - 1.5 ) . '" width="6" height="6" fill="' . $pdark . '" />
		<rect x="' . ( $o - 1.5 ) . '" y="' . ( $h - $o - 4.5 ) . '" width="6" height="6" fill="' . $pdark . '" />
		<rect x="' . ( $w - $o - 4.5 ) . '" y="' . ( $h - $o - 4.5 ) . '" width="6" height="6" fill="' . $pdark . '" />
		<rect x="' . ( $cx - 16 ) . '" y="' . ( $o - 2 ) . '" width="32" height="4" fill="#fcfbf7" />
		<polygon points="' . $cx . ',' . ( $o - 3 ) . ' ' . ( $cx + 3 ) . ',' . $o . ' ' . $cx . ',' . ( $o + 3 ) . ' ' . ( $cx - 3 ) . ',' . $o . '" fill="' . $a . '" />
		<rect x="' . ( $cx - 16 ) . '" y="' . ( $h - $o - 2 ) . '" width="32" height="4" fill="#fcfbf7" />
		<polygon points="' . $cx . ',' . ( $h - $o - 3 ) . ' ' . ( $cx + 3 ) . ',' . ( $h - $o ) . ' ' . $cx . ',' . ( $h - $o + 3 ) . ' ' . ( $cx - 3 ) . ',' . ( $h - $o ) . '" fill="' . $a . '" />
		';
	}

	/**
	 * Bold Spotlight: full-page primary color canvas with concentric spotlight circles
	 * and a crisp white pedestal band at the bottom for contact details.
	 */
	private static function svg_spotlight_bold( $w, $h, $l, $p, $pdark, $pdeep, $a, $alight ) {
		$cx = $w / 2;
		$cy = $l ? 84 : 118;
		$pedestal_y = $h - ( $l ? 36 : 48 );

		return '
		<defs>
			<linearGradient id="rw2p_spot_bg" x1="0%" y1="0%" x2="100%" y2="100%">
				<stop offset="0%" stop-color="' . $p . '" />
				<stop offset="55%" stop-color="' . $pdark . '" />
				<stop offset="100%" stop-color="' . $pdeep . '" />
			</linearGradient>
			<linearGradient id="rw2p_spot_acc" x1="0%" y1="0%" x2="100%" y2="0%">
				<stop offset="0%" stop-color="' . $a . '" />
				<stop offset="100%" stop-color="' . $alight . '" />
			</linearGradient>
		</defs>
		<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="url(#rw2p_spot_bg)" />
		<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ( $l ? 115 : 128 ) . '" fill="#ffffff" fill-opacity="0.045" />
		<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ( $l ? 84 : 94 ) . '" fill="#ffffff" fill-opacity="0.05" />
		<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ( $l ? 56 : 64 ) . '" fill="#ffffff" fill-opacity="0.05" />
		<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ( $l ? 100 : 112 ) . '" fill="none" stroke="' . $a . '" stroke-opacity="0.22" stroke-width="0.6" />
		<polygon points="0,0 44,0 0,44" fill="' . $a . '" fill-opacity="0.88" />
		<polygon points="' . $w . ',0 ' . ( $w - 30 ) . ',0 ' . $w . ',30" fill="#ffffff" fill-opacity="0.14" />
		<rect x="0" y="' . $pedestal_y . '" width="' . $w . '" height="' . ( $h - $pedestal_y ) . '" fill="#ffffff" />
		<rect x="0" y="' . ( $pedestal_y - 3 ) . '" width="' . $w . '" height="3.5" fill="url(#rw2p_spot_acc)" />
		';
	}

	/**
	 * Validate a hex color string strictly before inserting into SVG XML.
	 *
	 * @param string $hex      Candidate hex color.
	 * @param string $fallback Safe fallback hex color.
	 * @return string
	 */
	private static function safe_hex( $hex, $fallback ) {
		$hex = trim( (string) $hex );
		if ( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex ) ) {
			return $hex;
		}
		return $fallback;
	}
}
