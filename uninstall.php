<?php
/**
 * Uninstall handler for Royal Woo2PDF.
 *
 * Removes plugin options, update transient, and scheduled cron events.
 * Generated PDF files inside wp-content/uploads/royal-woo2pdf/ are intentionally kept
 * because the store may still share or need those files.
 *
 * @package RoyalWoo2PDF
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Delete plugin options and cached update data.
delete_option( 'rw2p_settings' );
delete_option( 'rw2p_last_generation' );
delete_transient( 'rw2p_github_update' );

// Clear scheduled WP-Cron hooks.
wp_clear_scheduled_hook( 'rw2p_scheduled_generate' );
wp_clear_scheduled_hook( 'rw2p_debounced_generate' );
