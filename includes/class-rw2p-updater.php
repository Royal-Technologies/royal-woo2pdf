<?php
/**
 * GitHub Releases updater for Royal Woo2PDF.
 *
 * Checks the public GitHub Releases API for Royal-Technologies/royal-woo2pdf
 * at most once every 12 hours (cached in a transient). No token, no tracking,
 * and fails silently when GitHub is unreachable.
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RW2P_Updater
 */
class RW2P_Updater {

	/**
	 * Transient key for cached release metadata.
	 *
	 * @var string
	 */
	const TRANSIENT_KEY = 'rw2p_github_update';

	/**
	 * Cache lifetime in seconds for successful lookups (12 hours).
	 *
	 * @var int
	 */
	const CACHE_TTL = 43200;

	/**
	 * Cache lifetime in seconds after failed lookups (15 minutes).
	 *
	 * @var int
	 */
	const ERROR_CACHE_TTL = 900;

	/**
	 * In-memory per-request cache so duplicate transient writes only fetch once.
	 *
	 * Uses false for "not fetched yet" and null for "fetched and unavailable".
	 *
	 * @var array|false|null
	 */
	private static $request_cache = false;

	/**
	 * Whether a forced check was requested on update-core.php?force-check=1.
	 *
	 * @var bool
	 */
	private static $force_checked = false;

	/**
	 * Hook into WordPress plugin update checks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'load-update-core.php', array( __CLASS__, 'maybe_force_check' ), 5 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'clear_cache_after_upgrade' ), 10, 2 );
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check_update' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 10, 3 );
	}

	/**
	 * Bypass cached GitHub metadata when clicking "Check again." on update-core.php.
	 *
	 * WordPress core only passes force-check=1 to wp_version_check(), not to
	 * custom plugin updaters. Running at priority 5 clears our cache and the
	 * update_plugins transient before wp_update_plugins() runs at priority 10.
	 *
	 * @return void
	 */
	public static function maybe_force_check() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['force-check'] ) ) {
			return;
		}

		self::$force_checked = true;
		self::$request_cache = false;
		delete_transient( self::TRANSIENT_KEY );
		delete_site_transient( 'update_plugins' );
	}

	/**
	 * Clear cached release info after this plugin is updated.
	 *
	 * @param WP_Upgrader $upgrader   WP_Upgrader instance.
	 * @param array       $hook_extra Update details.
	 * @return void
	 */
	public static function clear_cache_after_upgrade( $upgrader, $hook_extra ) {
		unset( $upgrader );

		if (
			empty( $hook_extra['action'] ) ||
			'update' !== $hook_extra['action'] ||
			empty( $hook_extra['type'] ) ||
			'plugin' !== $hook_extra['type']
		) {
			return;
		}

		$plugins = array();
		if ( ! empty( $hook_extra['plugins'] ) && is_array( $hook_extra['plugins'] ) ) {
			$plugins = $hook_extra['plugins'];
		} elseif ( ! empty( $hook_extra['plugin'] ) && is_string( $hook_extra['plugin'] ) ) {
			$plugins = array( $hook_extra['plugin'] );
		}

		if ( in_array( RW2P_PLUGIN_BASENAME, $plugins, true ) ) {
			self::$request_cache = false;
			delete_transient( self::TRANSIENT_KEY );
		}
	}

	/**
	 * Fetch latest release info from GitHub API with web redirect fallback.
	 *
	 * Falls back to the public /releases/latest redirect and expanded_assets
	 * endpoint when api.github.com is rate-limited (HTTP 403) or unreachable.
	 *
	 * @param bool $force Bypass cache when explicitly triggered by admin.
	 * @return array|null Normalized release data or null on failure.
	 */
	public static function get_latest_release( $force = false ) {
		if ( ! $force ) {
			if ( false !== self::$request_cache ) {
				return self::$request_cache;
			}

			$cached = get_transient( self::TRANSIENT_KEY );
			if ( is_array( $cached ) ) {
				self::$request_cache = ! empty( $cached['version'] ) ? $cached : null;
				return self::$request_cache;
			}
		}

		$release = self::fetch_release_via_api();
		if ( ! is_array( $release ) ) {
			$release = self::fetch_release_via_web();
		}

		if ( is_array( $release ) && ! empty( $release['version'] ) && ! empty( $release['download_url'] ) ) {
			self::$request_cache = $release;
			set_transient( self::TRANSIENT_KEY, $release, self::CACHE_TTL );
			return $release;
		}

		self::$request_cache = null;
		set_transient(
			self::TRANSIENT_KEY,
			array(
				'empty'      => true,
				'checked_at' => time(),
			),
			self::ERROR_CACHE_TTL
		);
		return null;
	}

	/**
	 * Fetch latest release metadata from the GitHub REST API.
	 *
	 * @return array|null
	 */
	private static function fetch_release_via_api() {
		$api_url  = 'https://api.github.com/repos/' . RW2P_GITHUB_REPO . '/releases/latest';
		$response = wp_remote_get(
			$api_url,
			array(
				'timeout' => 8,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'Royal-Woo2PDF/' . RW2P_VERSION,
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['tag_name'] ) ) {
			return null;
		}

		$zip_url = '';
		if ( ! empty( $body['assets'] ) && is_array( $body['assets'] ) ) {
			foreach ( $body['assets'] as $asset ) {
				if (
					! empty( $asset['browser_download_url'] ) &&
					! empty( $asset['name'] ) &&
					substr( strtolower( $asset['name'] ), -4 ) === '.zip'
				) {
					$zip_url = esc_url_raw( $asset['browser_download_url'] );
					break;
				}
			}
		}

		if ( '' === $zip_url ) {
			return null;
		}

		return array(
			'version'      => ltrim( sanitize_text_field( $body['tag_name'] ), 'vV' ),
			'download_url' => $zip_url,
			'html_url'     => ! empty( $body['html_url'] ) ? esc_url_raw( $body['html_url'] ) : 'https://github.com/' . RW2P_GITHUB_REPO . '/releases',
			'published_at' => ! empty( $body['published_at'] ) ? sanitize_text_field( $body['published_at'] ) : '',
			'body'         => ! empty( $body['body'] ) ? wp_kses_post( wpautop( $body['body'] ) ) : '',
			'checked_at'   => time(),
		);
	}

	/**
	 * Fallback: discover latest release tag and ZIP URL via public GitHub pages.
	 *
	 * Does not consume the 60 requests/hour unauthenticated REST API quota.
	 *
	 * @return array|null
	 */
	private static function fetch_release_via_web() {
		$latest_url = 'https://github.com/' . RW2P_GITHUB_REPO . '/releases/latest';
		$response   = wp_remote_get(
			$latest_url,
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'headers'     => array(
					'User-Agent' => 'Royal-Woo2PDF/' . RW2P_VERSION,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( ! in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
			return null;
		}

		$location = wp_remote_retrieve_header( $response, 'location' );
		if ( ! is_string( $location ) || ! preg_match( '~/releases/tag/([^/?#]+)$~', $location, $matches ) ) {
			return null;
		}

		$tag = rawurldecode( $matches[1] );
		if ( ! preg_match( '/^[A-Za-z0-9._-]+$/', $tag ) ) {
			return null;
		}

		$version = ltrim( sanitize_text_field( $tag ), 'vV' );
		if ( '' === $version ) {
			return null;
		}

		$zip_url    = '';
		$assets_url = 'https://github.com/' . RW2P_GITHUB_REPO . '/releases/expanded_assets/' . rawurlencode( $tag );
		$assets_res = wp_remote_get(
			$assets_url,
			array(
				'timeout' => 8,
				'headers' => array(
					'User-Agent' => 'Royal-Woo2PDF/' . RW2P_VERSION,
				),
			)
		);

		if ( ! is_wp_error( $assets_res ) && 200 === (int) wp_remote_retrieve_response_code( $assets_res ) ) {
			$assets_html = wp_remote_retrieve_body( $assets_res );
			$prefix      = '/' . RW2P_GITHUB_REPO . '/releases/download/' . $tag . '/';
			if (
				is_string( $assets_html ) &&
				preg_match( '#href="(' . preg_quote( $prefix, '#' ) . '[^"]+\.zip)"#i', $assets_html, $asset_match )
			) {
				$zip_url = esc_url_raw( 'https://github.com' . $asset_match[1] );
			}
		}

		if ( '' === $zip_url ) {
			return null;
		}

		return array(
			'version'      => $version,
			'download_url' => $zip_url,
			'html_url'     => esc_url_raw( 'https://github.com/' . RW2P_GITHUB_REPO . '/releases/tag/' . rawurlencode( $tag ) ),
			'published_at' => '',
			'body'         => '',
			'checked_at'   => time(),
		);
	}

	/**
	 * Build local plugin icon URLs for WordPress Updates / Plugin Info UI.
	 *
	 * @return array
	 */
	public static function get_icons() {
		$icons = array();
		if ( file_exists( RW2P_PLUGIN_DIR . 'assets/images/icon-128x128.png' ) ) {
			$icons['1x'] = RW2P_PLUGIN_URL . 'assets/images/icon-128x128.png';
		}
		if ( file_exists( RW2P_PLUGIN_DIR . 'assets/images/icon-256x256.png' ) ) {
			$icons['2x'] = RW2P_PLUGIN_URL . 'assets/images/icon-256x256.png';
		}
		if ( empty( $icons['1x'] ) && ! empty( $icons['2x'] ) ) {
			$icons['1x'] = $icons['2x'];
		}
		return $icons;
	}

	/**
	 * Build local plugin banner URLs for WordPress "View version details" modal.
	 *
	 * @return array
	 */
	public static function get_banners() {
		$banners = array();
		if ( file_exists( RW2P_PLUGIN_DIR . 'assets/images/banner-772x250.png' ) ) {
			$banners['low'] = RW2P_PLUGIN_URL . 'assets/images/banner-772x250.png';
		}
		if ( file_exists( RW2P_PLUGIN_DIR . 'assets/images/banner-1544x500.png' ) ) {
			$banners['high'] = RW2P_PLUGIN_URL . 'assets/images/banner-1544x500.png';
		}
		if ( empty( $banners['low'] ) && ! empty( $banners['high'] ) ) {
			$banners['low'] = $banners['high'];
		}
		return $banners;
	}

	/**
	 * Inject update or no_update object into WordPress update_plugins transient.
	 *
	 * Populating no_update when no newer release is available (or when GitHub is
	 * temporarily unreachable) ensures WordPress keeps showing the native
	 * "Enable auto-updates" / "Disable auto-updates" toggle on the Plugins screen.
	 *
	 * @param object $transient Update plugins transient.
	 * @return object
	 */
	public static function check_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
			$transient->no_update = array();
		}

		$item               = new stdClass();
		$item->id           = 'https://github.com/' . RW2P_GITHUB_REPO;
		$item->slug         = 'royal-woo2pdf';
		$item->plugin       = RW2P_PLUGIN_BASENAME;
		$item->new_version  = RW2P_VERSION;
		$item->url          = 'https://github.com/' . RW2P_GITHUB_REPO;
		$item->package      = '';
		$item->requires     = '6.0';
		$item->requires_php = '7.4';

		$icons   = self::get_icons();
		$banners = self::get_banners();
		if ( ! empty( $icons ) ) {
			$item->icons = $icons;
		}
		if ( ! empty( $banners ) ) {
			$item->banners = $banners;
		}

		$force               = self::$force_checked;
		self::$force_checked = false;
		$release             = self::get_latest_release( $force );
		if (
			is_array( $release ) &&
			! empty( $release['version'] ) &&
			! empty( $release['download_url'] ) &&
			version_compare( $release['version'], RW2P_VERSION, '>' )
		) {
			$item->new_version                           = $release['version'];
			$item->package                               = $release['download_url'];
			$transient->response[ RW2P_PLUGIN_BASENAME ] = $item;
			unset( $transient->no_update[ RW2P_PLUGIN_BASENAME ] );
		} else {
			$transient->no_update[ RW2P_PLUGIN_BASENAME ] = $item;
			unset( $transient->response[ RW2P_PLUGIN_BASENAME ] );
		}

		return $transient;
	}

	/**
	 * Populate the WordPress "View version details" modal.
	 *
	 * @param false|object|array $result Current result.
	 * @param string             $action API action.
	 * @param object             $args   Request args.
	 * @return false|object|array
	 */
	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'royal-woo2pdf' !== $args->slug ) {
			return $result;
		}

		$release = self::get_latest_release( false );
		if ( ! $release ) {
			return $result;
		}

		$info                = new stdClass();
		$info->name          = 'Royal Woo2PDF - PDF Catalog';
		$info->slug          = 'royal-woo2pdf';
		$info->version       = $release['version'];
		$info->author        = '<a href="https://www.royaltechbd.com/">Royal Technologies</a>';
		$info->homepage      = 'https://github.com/' . RW2P_GITHUB_REPO;
		$info->requires      = '6.0';
		$info->requires_php  = '7.4';
		$info->last_updated  = $release['published_at'];
		$info->download_link = $release['download_url'];
		$icons   = self::get_icons();
		$banners = self::get_banners();
		if ( ! empty( $icons ) ) {
			$info->icons = $icons;
		}
		if ( ! empty( $banners ) ) {
			$info->banners = $banners;
		}

		$info->sections      = array(
			'description' => '<p>' . esc_html__( 'Free and open-source WooCommerce PDF catalog and price list generator with full Bengali font support, multiple catalog templates, color presets, permanent latest.pdf link, WP-Cron automation, and a frontend download shortcode.', 'royal-woo2pdf' ) . '</p>',
			'changelog'   => ! empty( $release['body'] ) ? $release['body'] : '<p>' . esc_html__( 'See the GitHub Releases page for full release notes.', 'royal-woo2pdf' ) . '</p>',
		);

		return $info;
	}
}
