<?php
/**
 * Settings management for Royal Woo2PDF.
 *
 * Stores all plugin configuration inside one option array (rw2p_settings)
 * and registers it with the WordPress Settings API.
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RW2P_Settings
 */
class RW2P_Settings {

	/**
	 * Initialize Settings API hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Register the single rw2p_settings option.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			'rw2p_settings_group',
			RW2P_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Return default settings array.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			// Branding.
			'logo_id'                 => 0,
			'shop_name'               => get_bloginfo( 'name' ),
			'tagline'                 => get_bloginfo( 'description' ),
			'address'                 => '',
			'phone'                   => '',
			'whatsapp'                => '',
			'email'                   => '',
			'website'                 => home_url( '/' ),
			'footer_note'             => __( 'Prices and stock may change without notice. Please call to confirm before ordering.', 'royal-woo2pdf' ),
			'primary_color'           => '#14532d',
			'accent_color'            => '#d97706',

			// Catalog content.
			'catalog_title'           => __( 'Product Catalog & Price List', 'royal-woo2pdf' ),
			'category_mode'           => 'include',
			'selected_categories'     => array(),
			'category_order'          => array(),
			'include_child_categories' => 1,
			'in_stock_only'           => 0,
			'sort_by'                 => 'cat_name',
			'expand_variations'       => 0,
			'show_image'              => 1,
			'show_sku'                => 1,
			'show_category_grid'      => 0,
			'show_category_list'      => 1,
			'show_short_desc_grid'    => 1,
			'show_short_desc_list'    => 0,
			'show_stock_status'       => 1,
			'show_sale_price'         => 1,
			'show_discount_badge'     => 1,

			// Design.
			'catalog_template'        => 'classic',
			'layout'                  => 'grid',
			'grid_columns'            => 3,
			'paper'                   => 'portrait',
			'show_cover_page'         => 1,
			'category_page_break'     => 0,
			'show_generated_date'     => 1,

			// Automation.
			'schedule_mode'           => 'off',
			'schedule_time'           => '02:00',
			'regen_on_product_change' => 0,
			'keep_dated_files'        => 30,
		);
	}

	/**
	 * Return all available catalog visual templates.
	 *
	 * @return array
	 */
	public static function get_templates() {
		return array(
			'classic' => array(
				'label'       => __( 'Classic Store', 'royal-woo2pdf' ),
				'description' => __( 'Solid category bands, crisp bordered cards, and a balanced retail look.', 'royal-woo2pdf' ),
			),
			'modern'  => array(
				'label'       => __( 'Modern Soft', 'royal-woo2pdf' ),
				'description' => __( 'Soft tinted surfaces, left-accent headers, and prominent price badges.', 'royal-woo2pdf' ),
			),
			'minimal' => array(
				'label'       => __( 'Minimal Clean', 'royal-woo2pdf' ),
				'description' => __( 'Airy whitespace, subtle hairline dividers, and a refined boutique aesthetic.', 'royal-woo2pdf' ),
			),
			'bold'    => array(
				'label'       => __( 'Bold Tech', 'royal-woo2pdf' ),
				'description' => __( 'High-contrast dark header bars and punchy accent callouts for tech shops.', 'royal-woo2pdf' ),
			),
		);
	}

	/**
	 * Return one-click color palette presets.
	 *
	 * @return array
	 */
	public static function get_color_presets() {
		return array(
			'emerald'  => array(
				'label'   => __( 'Royal Emerald', 'royal-woo2pdf' ),
				'primary' => '#14532d',
				'accent'  => '#d97706',
			),
			'navy'     => array(
				'label'   => __( 'Deep Navy', 'royal-woo2pdf' ),
				'primary' => '#1e3a8a',
				'accent'  => '#0ea5e9',
			),
			'slate'    => array(
				'label'   => __( 'Slate Tech', 'royal-woo2pdf' ),
				'primary' => '#0f172a',
				'accent'  => '#10b981',
			),
			'crimson'  => array(
				'label'   => __( 'Crimson Retail', 'royal-woo2pdf' ),
				'primary' => '#991b1b',
				'accent'  => '#f59e0b',
			),
			'violet'   => array(
				'label'   => __( 'Royal Violet', 'royal-woo2pdf' ),
				'primary' => '#4c1d95',
				'accent'  => '#ec4899',
			),
			'teal'     => array(
				'label'   => __( 'Ocean Teal', 'royal-woo2pdf' ),
				'primary' => '#0f766e',
				'accent'  => '#f97316',
			),
		);
	}

	/**
	 * Return merged settings with defaults.
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved = get_option( RW2P_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Optional fallback value.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::get_all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Sanitize settings on save and reschedule WP-Cron.
	 *
	 * @param array $input Raw posted values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$defaults = self::get_defaults();
		$clean    = array();

		// Branding.
		$clean['logo_id']       = isset( $input['logo_id'] ) ? absint( $input['logo_id'] ) : 0;
		$clean['shop_name']     = isset( $input['shop_name'] ) ? sanitize_text_field( $input['shop_name'] ) : '';
		$clean['tagline']       = isset( $input['tagline'] ) ? sanitize_text_field( $input['tagline'] ) : '';
		$clean['address']       = isset( $input['address'] ) ? sanitize_textarea_field( $input['address'] ) : '';
		$clean['phone']         = isset( $input['phone'] ) ? sanitize_text_field( $input['phone'] ) : '';
		$clean['whatsapp']      = isset( $input['whatsapp'] ) ? sanitize_text_field( $input['whatsapp'] ) : '';
		$clean['email']         = isset( $input['email'] ) ? sanitize_email( $input['email'] ) : '';
		$clean['website']       = isset( $input['website'] ) ? esc_url_raw( $input['website'] ) : '';
		$clean['footer_note']   = isset( $input['footer_note'] ) ? sanitize_textarea_field( $input['footer_note'] ) : '';

		$primary_color          = isset( $input['primary_color'] ) ? sanitize_hex_color( $input['primary_color'] ) : '';
		$clean['primary_color'] = $primary_color ? $primary_color : $defaults['primary_color'];

		$accent_color          = isset( $input['accent_color'] ) ? sanitize_hex_color( $input['accent_color'] ) : '';
		$clean['accent_color'] = $accent_color ? $accent_color : $defaults['accent_color'];

		// Catalog content.
		$clean['catalog_title'] = isset( $input['catalog_title'] ) ? sanitize_text_field( $input['catalog_title'] ) : $defaults['catalog_title'];

		$category_mode          = isset( $input['category_mode'] ) ? sanitize_key( $input['category_mode'] ) : 'include';
		$clean['category_mode'] = in_array( $category_mode, array( 'include', 'exclude' ), true ) ? $category_mode : 'include';

		$selected_categories = array();
		if ( ! empty( $input['selected_categories'] ) && is_array( $input['selected_categories'] ) ) {
			$selected_categories = array_values( array_unique( array_filter( array_map( 'absint', $input['selected_categories'] ) ) ) );
		}
		$clean['selected_categories'] = $selected_categories;

		$clean['category_order'] = self::sanitize_category_order( isset( $input['category_order'] ) ? $input['category_order'] : array() );

		$checkbox_keys = array(
			'include_child_categories',
			'in_stock_only',
			'expand_variations',
			'show_image',
			'show_sku',
			'show_category_grid',
			'show_category_list',
			'show_short_desc_grid',
			'show_short_desc_list',
			'show_stock_status',
			'show_sale_price',
			'show_discount_badge',
			'show_cover_page',
			'category_page_break',
			'show_generated_date',
			'regen_on_product_change',
		);

		foreach ( $checkbox_keys as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] ) ? 1 : 0;
		}

		$allowed_sorts    = array( 'cat_name', 'cat_price_asc', 'cat_price_desc', 'menu_order', 'newest' );
		$sort_by          = isset( $input['sort_by'] ) ? sanitize_key( $input['sort_by'] ) : 'cat_name';
		$clean['sort_by'] = in_array( $sort_by, $allowed_sorts, true ) ? $sort_by : 'cat_name';

		// Design.
		$allowed_templates         = array_keys( self::get_templates() );
		$catalog_template          = isset( $input['catalog_template'] ) ? sanitize_key( $input['catalog_template'] ) : 'classic';
		$clean['catalog_template'] = in_array( $catalog_template, $allowed_templates, true ) ? $catalog_template : 'classic';

		$layout          = isset( $input['layout'] ) ? sanitize_key( $input['layout'] ) : 'grid';
		$clean['layout'] = in_array( $layout, array( 'grid', 'list' ), true ) ? $layout : 'grid';

		$grid_columns          = isset( $input['grid_columns'] ) ? absint( $input['grid_columns'] ) : 3;
		$clean['grid_columns'] = in_array( $grid_columns, array( 2, 3, 4 ), true ) ? $grid_columns : 3;

		$paper          = isset( $input['paper'] ) ? sanitize_key( $input['paper'] ) : 'portrait';
		$clean['paper'] = in_array( $paper, array( 'portrait', 'landscape' ), true ) ? $paper : 'portrait';

		// Automation.
		$allowed_schedules      = array( 'off', 'daily', 'weekly' );
		$schedule_mode          = isset( $input['schedule_mode'] ) ? sanitize_key( $input['schedule_mode'] ) : 'off';
		$clean['schedule_mode'] = in_array( $schedule_mode, $allowed_schedules, true ) ? $schedule_mode : 'off';

		$schedule_time = isset( $input['schedule_time'] ) ? sanitize_text_field( $input['schedule_time'] ) : '02:00';
		if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $schedule_time ) ) {
			$schedule_time = '02:00';
		}
		$clean['schedule_time'] = $schedule_time;

		$keep_dated_files          = isset( $input['keep_dated_files'] ) ? absint( $input['keep_dated_files'] ) : 30;
		$clean['keep_dated_files'] = min( 500, $keep_dated_files );

		// Reschedule WP-Cron immediately when settings are saved.
		RW2P_Cron::reschedule( $clean );

		return $clean;
	}

	/**
	 * Sanitize a custom category order value (comma-separated string or array of term IDs).
	 *
	 * @param string|array $raw Raw category order input.
	 * @return int[]
	 */
	public static function sanitize_category_order( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = ( '' === trim( $raw ) ) ? array() : explode( ',', $raw );
		}

		if ( ! is_array( $raw ) ) {
			return array();
		}

		return array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) );
	}

	/**
	 * Sort product category terms by custom order first, then WooCommerce order meta and name.
	 *
	 * @param WP_Term[] $terms        Category term objects.
	 * @param int[]     $custom_order Optional saved term ID order.
	 * @return WP_Term[]
	 */
	public static function sort_categories( $terms, $custom_order = array() ) {
		if ( empty( $terms ) || ! is_array( $terms ) ) {
			return array();
		}

		$custom_order = self::sanitize_category_order( $custom_order );
		$order_map    = ! empty( $custom_order ) ? array_flip( $custom_order ) : array();
		$meta_orders  = array();

		foreach ( $terms as $term ) {
			$term_id                 = (int) $term->term_id;
			$meta_orders[ $term_id ] = (int) get_term_meta( $term_id, 'order', true );
		}

		$sorted = array_values( $terms );
		usort(
			$sorted,
			static function ( $a, $b ) use ( $order_map, $meta_orders ) {
				$id_a = (int) $a->term_id;
				$id_b = (int) $b->term_id;

				if ( ! empty( $order_map ) ) {
					$has_a = isset( $order_map[ $id_a ] );
					$has_b = isset( $order_map[ $id_b ] );
					if ( $has_a && $has_b && $order_map[ $id_a ] !== $order_map[ $id_b ] ) {
						return $order_map[ $id_a ] - $order_map[ $id_b ];
					}
					if ( $has_a && ! $has_b ) {
						return -1;
					}
					if ( ! $has_a && $has_b ) {
						return 1;
					}
				}

				$order_a = isset( $meta_orders[ $id_a ] ) ? $meta_orders[ $id_a ] : 0;
				$order_b = isset( $meta_orders[ $id_b ] ) ? $meta_orders[ $id_b ] : 0;
				if ( $order_a !== $order_b ) {
					return $order_a - $order_b;
				}
				return strcasecmp( $a->name, $b->name );
			}
		);

		return $sorted;
	}

	/**
	 * Convert a hex color to a lighter tint hex color for soft PDF surfaces.
	 *
	 * @param string $hex   Base hex color.
	 * @param float  $ratio Blend ratio towards white (0.0 to 1.0).
	 * @return string
	 */
	public static function tint_hex( $hex, $ratio = 0.9 ) {
		$hex = ltrim( $hex, '#' );
		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( strlen( $hex ) !== 6 ) {
			return '#f1f5f9';
		}

		$ratio = max( 0.0, min( 1.0, (float) $ratio ) );
		$r     = hexdec( substr( $hex, 0, 2 ) );
		$g     = hexdec( substr( $hex, 2, 2 ) );
		$b     = hexdec( substr( $hex, 4, 2 ) );

		$r = (int) round( $r + ( 255 - $r ) * $ratio );
		$g = (int) round( $g + ( 255 - $g ) * $ratio );
		$b = (int) round( $b + ( 255 - $b ) * $ratio );

		return sprintf( '#%02x%02x%02x', $r, $g, $b );
	}
}
