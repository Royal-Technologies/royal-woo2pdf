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

	/**
	 * Return the 1-indexed PDF page number where a named HTML anchor landed.
	 *
	 * @param string $anchor Anchor name without leading '#'.
	 * @return int Page number, or 0 if not recorded.
	 */
	public function get_anchor_page( $anchor ) {
		$name = ltrim( (string) $anchor, '#' );
		foreach ( array( $name, strtoupper( $name ), strtolower( $name ) ) as $key ) {
			if ( isset( $this->internallink[ $key ] ) && is_array( $this->internallink[ $key ] ) && ! empty( $this->internallink[ $key ]['PAGE'] ) ) {
				return (int) $this->internallink[ $key ]['PAGE'];
			}
		}
		return 0;
	}
}
