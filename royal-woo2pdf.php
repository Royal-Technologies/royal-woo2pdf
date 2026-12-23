<?php
/**
 * Plugin Name:       Royal Woo2PDF - PDF Catalog
 * Plugin URI:        https://github.com/Royal-Technologies/royal-woo2pdf
 * Update URI:        https://github.com/Royal-Technologies/royal-woo2pdf
 * Description:       Generate printable PDF product catalogs and price lists from WooCommerce with full Bengali font support, multiple templates, color presets, permanent latest.pdf link, WP-Cron automation, and a download shortcode.
 * Version:           26.12.23.4
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Royal Technologies
 * Author URI:        https://www.royaltechbd.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       royal-woo2pdf
 * Domain Path:       /languages
 * WC requires at least: 6.0
 * WC tested up to:   11.5
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

define( 'RW2P_VERSION', '26.12.23.4' );
define( 'RW2P_PLUGIN_FILE', __FILE__ );
define( 'RW2P_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RW2P_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RW2P_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'RW2P_OPTION_KEY', 'rw2p_settings' );
define( 'RW2P_LAST_META_KEY', 'rw2p_last_generation' );
define( 'RW2P_GITHUB_REPO', 'Royal-Technologies/royal-woo2pdf' );

// Load core classes.
require_once RW2P_PLUGIN_DIR . 'includes/class-rw2p-settings.php';
require_once RW2P_PLUGIN_DIR . 'includes/class-rw2p-storage.php';
require_once RW2P_PLUGIN_DIR . 'includes/class-rw2p-cover.php';
require_once RW2P_PLUGIN_DIR . 'includes/class-rw2p-generator.php';
require_once RW2P_PLUGIN_DIR . 'includes/class-rw2p-cron.php';
require_once RW2P_PLUGIN_DIR . 'includes/class-rw2p-shortcode.php';
require_once RW2P_PLUGIN_DIR . 'includes/class-rw2p-admin.php';
require_once RW2P_PLUGIN_DIR . 'includes/class-rw2p-updater.php';

/**
 * Check whether WooCommerce is active and loaded.
 *
 * @return bool
 */
function rw2p_is_woocommerce_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * Return the required admin capability for Royal Woo2PDF.
 *
 * Uses manage_woocommerce when WooCommerce registers it, otherwise falls back to manage_options.
 *
 * @return string
 */
function rw2p_get_admin_capability() {
	$role = get_role( 'administrator' );
	if ( $role && $role->has_cap( 'manage_woocommerce' ) ) {
		return 'manage_woocommerce';
	}
	if ( current_user_can( 'manage_woocommerce' ) ) {
		return 'manage_woocommerce';
	}
	return 'manage_options';
}

/**
 * Declare WooCommerce HPOS and Cart/Checkout Blocks compatibility.
 *
 * @return void
 */
function rw2p_declare_wc_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'rw2p_declare_wc_compatibility' );

/**
 * Plugin activation callback.
 *
 * Sets default settings if missing, creates the output folder, and configures cron schedule.
 *
 * @return void
 */
function rw2p_activate() {
	if ( false === get_option( RW2P_OPTION_KEY ) ) {
		add_option( RW2P_OPTION_KEY, RW2P_Settings::get_defaults() );
	}

	RW2P_Storage::ensure_output_dir();
	RW2P_Cron::reschedule( RW2P_Settings::get_all() );
}
register_activation_hook( __FILE__, 'rw2p_activate' );

/**
 * Plugin deactivation callback.
 *
 * Clears all scheduled cron events without removing generated PDFs or saved settings.
 *
 * @return void
 */
function rw2p_deactivate() {
	RW2P_Cron::clear_events();
}
register_deactivation_hook( __FILE__, 'rw2p_deactivate' );

/**
 * Load plugin text domain and initialize components.
 *
 * @return void
 */
function rw2p_init() {
	load_plugin_textdomain( 'royal-woo2pdf', false, dirname( RW2P_PLUGIN_BASENAME ) . '/languages' );

	RW2P_Settings::init();
	RW2P_Cron::init();
	RW2P_Shortcode::init();
	RW2P_Admin::init();
	RW2P_Updater::init();
}
add_action( 'plugins_loaded', 'rw2p_init' );

/**
 * Add quick links to the Plugins list screen.
 *
 * @param array $links Existing action links.
 * @return array
 */
function rw2p_plugin_action_links( $links ) {
	$settings_url = admin_url( 'admin.php?page=royal-woo2pdf&tab=settings' );
	$generate_url = admin_url( 'admin.php?page=royal-woo2pdf' );

	$custom_links = array(
		'<a href="' . esc_url( $generate_url ) . '">' . esc_html__( 'Generate', 'royal-woo2pdf' ) . '</a>',
		'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'royal-woo2pdf' ) . '</a>',
	);

	return array_merge( $custom_links, $links );
}
add_filter( 'plugin_action_links_' . RW2P_PLUGIN_BASENAME, 'rw2p_plugin_action_links' );
