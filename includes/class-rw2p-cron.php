<?php
/**
 * WP-Cron automation and debounced regeneration for Royal Woo2PDF.
 *
 * Handles daily/weekly scheduled catalog generation and single 5-minute debounced
 * regeneration after product or stock/price changes.
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RW2P_Cron
 */
class RW2P_Cron {

	/**
	 * Hook name for scheduled periodic catalog generation.
	 *
	 * @var string
	 */
	const SCHEDULE_HOOK = 'rw2p_scheduled_generate';

	/**
	 * Hook name for debounced regeneration after product updates.
	 *
	 * @var string
	 */
	const DEBOUNCE_HOOK = 'rw2p_debounced_generate';

	/**
	 * Debounce delay in seconds (5 minutes).
	 *
	 * @var int
	 */
	const DEBOUNCE_DELAY = 300;

	/**
	 * Register cron and product-change hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::SCHEDULE_HOOK, array( __CLASS__, 'run_scheduled' ) );
		add_action( self::DEBOUNCE_HOOK, array( __CLASS__, 'run_debounced' ) );

		// Product change triggers (all funnel into a single 5-minute debounce).
		add_action( 'save_post_product', array( __CLASS__, 'handle_product_save' ), 20, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'handle_post_delete' ), 20 );
		add_action( 'trashed_post', array( __CLASS__, 'handle_post_delete' ), 20 );
		add_action( 'untrashed_post', array( __CLASS__, 'handle_post_delete' ), 20 );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'schedule_debounced_regen' ), 20 );
		add_action( 'woocommerce_update_product_variation', array( __CLASS__, 'schedule_debounced_regen' ), 20 );
		add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'schedule_debounced_regen' ), 20 );
		add_action( 'woocommerce_product_set_stock', array( __CLASS__, 'schedule_debounced_regen' ), 20 );
		add_action( 'woocommerce_variation_set_stock', array( __CLASS__, 'schedule_debounced_regen' ), 20 );
		add_action( 'woocommerce_product_set_stock_status', array( __CLASS__, 'schedule_debounced_regen' ), 20 );
		add_action( 'woocommerce_variation_set_stock_status', array( __CLASS__, 'schedule_debounced_regen' ), 20 );
	}

	/**
	 * Reschedule the recurring generation event from saved settings.
	 *
	 * @param array $settings Settings array.
	 * @return void
	 */
	public static function reschedule( $settings ) {
		wp_clear_scheduled_hook( self::SCHEDULE_HOOK );

		$mode = isset( $settings['schedule_mode'] ) ? $settings['schedule_mode'] : 'off';
		if ( ! in_array( $mode, array( 'daily', 'weekly' ), true ) ) {
			return;
		}

		$time_str = isset( $settings['schedule_time'] ) ? $settings['schedule_time'] : '02:00';
		if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $time_str, $matches ) ) {
			$hour   = 2;
			$minute = 0;
		} else {
			$hour   = (int) $matches[1];
			$minute = (int) $matches[2];
		}

		$tz  = wp_timezone();
		$now = new DateTimeImmutable( 'now', $tz );
		$run = $now->setTime( $hour, $minute, 0 );
		if ( $run->getTimestamp() <= $now->getTimestamp() ) {
			$run = $run->modify( '+1 day' );
		}

		wp_schedule_event( $run->getTimestamp(), $mode, self::SCHEDULE_HOOK );
	}

	/**
	 * Clear all Royal Woo2PDF cron events.
	 *
	 * @return void
	 */
	public static function clear_events() {
		wp_clear_scheduled_hook( self::SCHEDULE_HOOK );
		wp_clear_scheduled_hook( self::DEBOUNCE_HOOK );
	}

	/**
	 * Handle product save_post_product hook.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function handle_product_save( $post_id, $post ) {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! $post || 'product' !== $post->post_type ) {
			return;
		}
		if ( 'auto-draft' === $post->post_status ) {
			return;
		}
		self::schedule_debounced_regen();
	}

	/**
	 * Handle post delete / trash / untrash events for products.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function handle_post_delete( $post_id ) {
		if ( 'product' === get_post_type( $post_id ) ) {
			self::schedule_debounced_regen();
		}
	}

	/**
	 * Schedule a single debounced regeneration 5 minutes from now.
	 *
	 * Replaces any existing pending debounced run so editing 50 products triggers only one build.
	 *
	 * @return void
	 */
	public static function schedule_debounced_regen() {
		if ( RW2P_Generator::$is_generating ) {
			return;
		}

		if ( ! RW2P_Settings::get( 'regen_on_product_change', 0 ) ) {
			return;
		}

		if ( ! rw2p_is_woocommerce_active() ) {
			return;
		}

		$existing = wp_next_scheduled( self::DEBOUNCE_HOOK );
		if ( $existing ) {
			wp_unschedule_event( $existing, self::DEBOUNCE_HOOK );
		}

		wp_schedule_single_event( time() + self::DEBOUNCE_DELAY, self::DEBOUNCE_HOOK );
	}

	/**
	 * Execute scheduled recurring generation.
	 *
	 * @return void
	 */
	public static function run_scheduled() {
		if ( ! rw2p_is_woocommerce_active() ) {
			return;
		}
		RW2P_Generator::generate( null, 'cron' );
	}

	/**
	 * Execute debounced product-change regeneration.
	 *
	 * @return void
	 */
	public static function run_debounced() {
		if ( ! rw2p_is_woocommerce_active() ) {
			return;
		}
		RW2P_Generator::generate( null, 'debounce' );
	}

	/**
	 * Return timestamps for next scheduled and debounced events.
	 *
	 * @return array
	 */
	public static function get_next_runs() {
		return array(
			'scheduled' => wp_next_scheduled( self::SCHEDULE_HOOK ),
			'debounced' => wp_next_scheduled( self::DEBOUNCE_HOOK ),
		);
	}
}
