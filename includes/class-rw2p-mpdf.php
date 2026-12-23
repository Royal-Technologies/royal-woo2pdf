<?php
/**
 * Custom mPDF subclass for Royal Woo2PDF.
 *
 * Restores tel: hyperlinks that stock mPDF misclassifies as internal anchor links
 * because tel: URIs do not contain a dot character.
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RW2P_Mpdf
 */
class RW2P_Mpdf extends \Mpdf\Mpdf {

	/**
	 * Convert tel: internal link IDs back to real PDF URI annotations.
	 *
	 * Stock mPDF assumes any href without a dot and not starting with '@' is an
	 * internal anchor link and replaces it with an integer ID from AddLink().
	 *
	 * @param float      $x    Left position.
	 * @param float      $y    Top position.
	 * @param float      $w    Width.
	 * @param float      $h    Height.
	 * @param int|string $link Link ID or URI string.
	 * @return void
	 */
	public function Link( $x, $y, $w, $h, $link ) {
		if ( is_int( $link ) && ! empty( $this->internallink ) ) {
			$raw = array_search( $link, $this->internallink, true );
			if ( is_string( $raw ) ) {
				$clean = ltrim( $raw, '#' );
				if ( 0 === stripos( $clean, 'tel:' ) ) {
					$link = $clean;
				}
			}
		}

		parent::Link( $x, $y, $w, $h, $link );
	}
}
