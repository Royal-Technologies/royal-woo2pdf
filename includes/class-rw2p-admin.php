<?php
/**
 * Admin UI and AJAX handlers for Royal Woo2PDF.
 *
 * Provides a modern tabbed interface with an animated gradient page header,
 * visual template selector, color presets, Settings API form, Files manager,
 * Help guide, and Changelog / GitHub Update checker.
 *
 * @package RoyalWoo2PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RW2P_Admin
 */
class RW2P_Admin {

	/**
	 * Admin page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'royal-woo2pdf';

	/**
	 * Hook into WordPress admin actions.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'maybe_show_wc_notice' ) );

		// AJAX actions (capability + nonce verified in every handler).
		add_action( 'wp_ajax_rw2p_generate_catalog', array( __CLASS__, 'ajax_generate' ) );
		add_action( 'wp_ajax_rw2p_preview_pdf', array( __CLASS__, 'ajax_preview_pdf' ) );
		add_action( 'wp_ajax_rw2p_save_settings', array( __CLASS__, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_rw2p_delete_file', array( __CLASS__, 'ajax_delete_file' ) );
		add_action( 'wp_ajax_rw2p_check_update', array( __CLASS__, 'ajax_check_update' ) );
	}

	/**
	 * Register the top-level admin menu.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'Royal Woo2PDF', 'royal-woo2pdf' ),
			__( 'Royal Woo2PDF', 'royal-woo2pdf' ),
			rw2p_get_admin_capability(),
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-media-document',
			56
		);
	}

	/**
	 * Show global admin notice on our page when WooCommerce is inactive.
	 *
	 * @return void
	 */
	public static function maybe_show_wc_notice() {
		if ( rw2p_is_woocommerce_active() ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( $screen->id, self::PAGE_SLUG ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>' .
			esc_html__( 'Royal Woo2PDF:', 'royal-woo2pdf' ) . '</strong> ' .
			esc_html__( 'WooCommerce is not active. Please install and activate WooCommerce to generate PDF product catalogs.', 'royal-woo2pdf' ) .
			'</p></div>';
	}

	/**
	 * Enqueue CSS and JS only on the Royal Woo2PDF admin page.
	 *
	 * @param string $hook Current admin hook suffix.
	 * @return void
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_style(
			'rw2p-frontend',
			RW2P_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			RW2P_VERSION
		);

		wp_enqueue_style(
			'rw2p-admin',
			RW2P_PLUGIN_URL . 'assets/css/admin.css',
			array( 'wp-color-picker', 'rw2p-frontend' ),
			RW2P_VERSION
		);

		wp_enqueue_script(
			'rw2p-admin',
			RW2P_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ),
			RW2P_VERSION,
			true
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$settings_updated = isset( $_GET['settings-updated'] ) && 'true' === sanitize_key( wp_unslash( $_GET['settings-updated'] ) );

		wp_localize_script(
			'rw2p-admin',
			'rw2pAdmin',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'rw2p_admin_nonce' ),
				'pageUrl'         => admin_url( 'admin.php?page=' . self::PAGE_SLUG ),
				'activeTab'       => self::get_active_tab(),
				'settingsUpdated' => $settings_updated,
				'tabThemes'       => self::get_tab_themes(),
				'i18n'            => array(
					'generating'        => __( 'Generating your PDF catalog... Please wait.', 'royal-woo2pdf' ),
					'generateDone'      => __( 'Catalog generated successfully!', 'royal-woo2pdf' ),
					'generateFailed'    => __( 'Generation failed. Please try again.', 'royal-woo2pdf' ),
					'saving'            => __( 'Saving...', 'royal-woo2pdf' ),
					'saveSettings'      => __( 'Save Settings', 'royal-woo2pdf' ),
					'settingsSaved'     => __( 'Settings Saved!', 'royal-woo2pdf' ),
					'settingsSavedDesc' => __( 'Your catalog settings have been updated.', 'royal-woo2pdf' ),
					'saveFailed'        => __( 'Could not save settings. Please try again.', 'royal-woo2pdf' ),
					'copied'            => __( 'Copied!', 'royal-woo2pdf' ),
					'copyFail'          => __( 'Could not copy automatically. Please select and copy manually.', 'royal-woo2pdf' ),
					'confirmDelete'     => __( 'Delete this dated catalog PDF? latest.pdf will not be affected.', 'royal-woo2pdf' ),
					'deleteTitle'       => __( 'Delete Catalog File?', 'royal-woo2pdf' ),
					'deleteBtn'         => __( 'Delete', 'royal-woo2pdf' ),
					'deletedTitle'      => __( 'Deleted!', 'royal-woo2pdf' ),
					'deletedDesc'       => __( 'The dated catalog PDF has been removed.', 'royal-woo2pdf' ),
					'deleting'          => __( 'Deleting...', 'royal-woo2pdf' ),
					'deleteFailed'      => __( 'Could not delete the file.', 'royal-woo2pdf' ),
					'errorTitle'        => __( 'Error', 'royal-woo2pdf' ),
					'ok'                => __( 'OK', 'royal-woo2pdf' ),
					'cancel'            => __( 'Cancel', 'royal-woo2pdf' ),
					'filesTabLabel'     => __( 'Files', 'royal-woo2pdf' ),
					'chooseLogo'        => __( 'Select Shop Logo', 'royal-woo2pdf' ),
					'useLogo'           => __( 'Use This Logo', 'royal-woo2pdf' ),
					'checkingUpdate'    => __( 'Checking GitHub Releases...', 'royal-woo2pdf' ),
					'upToDate'          => __( 'You are running the latest version.', 'royal-woo2pdf' ),
					'updateAvailable'   => __( 'A new version is available:', 'royal-woo2pdf' ),
					'checkFailed'       => __( 'Could not reach GitHub right now. Please try again later.', 'royal-woo2pdf' ),
					'download'          => __( 'Download', 'royal-woo2pdf' ),
					'copyLink'          => __( 'Copy Link', 'royal-woo2pdf' ),
					'productsLabel'     => __( 'Products', 'royal-woo2pdf' ),
					'pagesLabel'        => __( 'Pages', 'royal-woo2pdf' ),
					'sizeLabel'         => __( 'File Size', 'royal-woo2pdf' ),
					'timeLabel'         => __( 'Time', 'royal-woo2pdf' ),
					'latestFile'        => __( 'Permanent Link (latest.pdf)', 'royal-woo2pdf' ),
					'datedFile'         => __( 'Dated Archive File', 'royal-woo2pdf' ),
					'seconds'           => __( 's', 'royal-woo2pdf' ),
					'viewRelease'       => __( 'View Release on GitHub', 'royal-woo2pdf' ),
					'noLogo'            => __( 'No logo selected', 'royal-woo2pdf' ),
					'customOrder'       => __( 'Custom order', 'royal-woo2pdf' ),
					'defaultOrder'      => __( 'Default order', 'royal-woo2pdf' ),
				),
			)
		);
	}

	/**
	 * Return mapping of tab slugs to header theme CSS classes.
	 *
	 * @return array
	 */
	private static function get_tab_themes() {
		return array(
			'generate'  => 'rw2p-theme-emerald',
			'settings'  => 'rw2p-theme-royal',
			'files'     => 'rw2p-theme-ocean',
			'help'      => 'rw2p-theme-violet',
			'changelog' => 'rw2p-theme-dark',
			'about'     => 'rw2p-theme-teal',
		);
	}

	/**
	 * Return the active tab slug.
	 *
	 * @return string
	 */
	private static function get_active_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'generate';
		$allowed = array( 'generate', 'settings', 'files', 'help', 'changelog', 'about' );
		return in_array( $tab, $allowed, true ) ? $tab : 'generate';
	}

	/**
	 * Render the plugin admin page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( rw2p_get_admin_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'royal-woo2pdf' ) );
		}

		$active_tab = self::get_active_tab();
		$settings   = RW2P_Settings::get_all();
		$wc_active  = rw2p_is_woocommerce_active();

		$tab_themes  = self::get_tab_themes();
		$theme_class = isset( $tab_themes[ $active_tab ] ) ? $tab_themes[ $active_tab ] : 'rw2p-theme-emerald';
		$latest_url  = RW2P_Storage::get_latest_url();
		$last_meta   = get_option( RW2P_LAST_META_KEY, array() );
		$files       = RW2P_Storage::list_files();
		$dated_count = 0;
		foreach ( $files as $f ) {
			if ( empty( $f['is_latest'] ) ) {
				$dated_count++;
			}
		}

		?>
		<div class="wrap rw2p-wrap">
			<!-- Animated Page Header -->
			<div class="rw2p-page-header <?php echo esc_attr( $theme_class ); ?>">
				<span class="rw2p-header-grid" aria-hidden="true"></span>
				<span class="rw2p-header-orb" aria-hidden="true"></span>
				<div class="rw2p-header-inner">
					<div class="rw2p-header-left">
						<div class="rw2p-header-logo" aria-hidden="true">
							<?php if ( file_exists( RW2P_PLUGIN_DIR . 'assets/images/icon-128x128.png' ) ) : ?>
								<img src="<?php echo esc_url( RW2P_PLUGIN_URL . 'assets/images/icon-128x128.png' ); ?>" alt="" width="56" height="56" />
							<?php else : ?>
								<span class="dashicons dashicons-media-document"></span>
							<?php endif; ?>
						</div>
						<div>
							<div class="rw2p-header-title-row">
								<h1><?php esc_html_e( 'Royal Woo2PDF', 'royal-woo2pdf' ); ?></h1>
								<a class="rw2p-ver-pill rw2p-js-tab-link" data-tab-target="changelog" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=changelog' ) ); ?>">
									<?php echo esc_html( 'v' . RW2P_VERSION ); ?>
								</a>
								<span class="rw2p-free-pill"><?php esc_html_e( 'Free & Open Source', 'royal-woo2pdf' ); ?></span>
								<?php if ( $wc_active ) : ?>
									<span class="rw2p-status-pill rw2p-status-ok"><?php esc_html_e( 'WooCommerce Active', 'royal-woo2pdf' ); ?></span>
								<?php else : ?>
									<span class="rw2p-status-pill rw2p-status-err"><?php esc_html_e( 'WooCommerce Inactive', 'royal-woo2pdf' ); ?></span>
								<?php endif; ?>
							</div>
							<p class="rw2p-header-sub">
								<?php esc_html_e( 'Generate printable WooCommerce product catalogs and price lists with Bengali typography, multiple templates, and a permanent latest.pdf download link.', 'royal-woo2pdf' ); ?>
							</p>
						</div>
					</div>
					<div class="rw2p-header-right">
						<a class="rw2p-header-btn" href="https://github.com/<?php echo esc_attr( RW2P_GITHUB_REPO ); ?>" target="_blank" rel="noopener noreferrer">
							<span class="dashicons dashicons-external"></span>
							<?php esc_html_e( 'GitHub', 'royal-woo2pdf' ); ?>
						</a>
					</div>
				</div>
			</div>

			<!-- Navigation Tabs -->
			<nav class="rw2p-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Royal Woo2PDF navigation', 'royal-woo2pdf' ); ?>">
				<?php
				$tabs = array(
					'generate'  => array(
						'label' => __( 'Generate', 'royal-woo2pdf' ),
						'icon'  => 'dashicons-pdf',
					),
					'settings'  => array(
						'label' => __( 'Settings', 'royal-woo2pdf' ),
						'icon'  => 'dashicons-admin-settings',
					),
					'files'     => array(
						'label' => sprintf(
							/* translators: %d: number of files */
							__( 'Files (%d)', 'royal-woo2pdf' ),
							count( $files )
						),
						'icon'  => 'dashicons-portfolio',
					),
					'help'      => array(
						'label' => __( 'Help', 'royal-woo2pdf' ),
						'icon'  => 'dashicons-editor-help',
					),
					'changelog' => array(
						'label' => __( 'Changelog', 'royal-woo2pdf' ),
						'icon'  => 'dashicons-backup',
					),
					'about'     => array(
						'label' => __( 'About', 'royal-woo2pdf' ),
						'icon'  => 'dashicons-building',
					),
				);

				foreach ( $tabs as $slug => $info ) {
					$url       = admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=' . $slug );
					$is_active = ( $active_tab === $slug );
					$class     = $is_active ? 'rw2p-tab rw2p-tab-active' : 'rw2p-tab';
					printf(
						'<a class="%1$s" role="tab" id="rw2p-tab-btn-%5$s" aria-controls="rw2p-panel-%5$s" aria-selected="%6$s" data-tab-target="%5$s" href="%2$s"><span class="dashicons %3$s"></span><span class="rw2p-tab-label">%4$s</span></a>',
						esc_attr( $class ),
						esc_url( $url ),
						esc_attr( $info['icon'] ),
						esc_html( $info['label'] ),
						esc_attr( $slug ),
						$is_active ? 'true' : 'false'
					);
				}
				?>
			</nav>

			<div class="rw2p-tab-body">
				<div class="rw2p-tab-panel" id="rw2p-panel-generate" role="tabpanel" aria-labelledby="rw2p-tab-btn-generate" data-tab="generate" <?php echo 'generate' !== $active_tab ? 'hidden' : ''; ?>>
					<?php self::render_generate_tab( $settings, $wc_active, $last_meta, $latest_url ); ?>
				</div>
				<div class="rw2p-tab-panel" id="rw2p-panel-settings" role="tabpanel" aria-labelledby="rw2p-tab-btn-settings" data-tab="settings" <?php echo 'settings' !== $active_tab ? 'hidden' : ''; ?>>
					<?php self::render_settings_tab( $settings ); ?>
				</div>
				<div class="rw2p-tab-panel" id="rw2p-panel-files" role="tabpanel" aria-labelledby="rw2p-tab-btn-files" data-tab="files" <?php echo 'files' !== $active_tab ? 'hidden' : ''; ?>>
					<?php self::render_files_tab( $files, $dated_count, $settings ); ?>
				</div>
				<div class="rw2p-tab-panel" id="rw2p-panel-help" role="tabpanel" aria-labelledby="rw2p-tab-btn-help" data-tab="help" <?php echo 'help' !== $active_tab ? 'hidden' : ''; ?>>
					<?php self::render_help_tab( $latest_url, $settings, $last_meta ); ?>
				</div>
				<div class="rw2p-tab-panel" id="rw2p-panel-changelog" role="tabpanel" aria-labelledby="rw2p-tab-btn-changelog" data-tab="changelog" <?php echo 'changelog' !== $active_tab ? 'hidden' : ''; ?>>
					<?php self::render_changelog_tab(); ?>
				</div>
				<div class="rw2p-tab-panel" id="rw2p-panel-about" role="tabpanel" aria-labelledby="rw2p-tab-btn-about" data-tab="about" <?php echo 'about' !== $active_tab ? 'hidden' : ''; ?>>
					<?php self::render_about_tab(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Build summary labels for the Generate KPI cards and Files header.
	 *
	 * @param array $settings  Settings array.
	 * @param bool  $wc_active Whether WooCommerce is active.
	 * @return array
	 */
	private static function build_summary_data( $settings, $wc_active ) {
		$templates     = RW2P_Settings::get_templates();
		$tpl_label     = isset( $templates[ $settings['catalog_template'] ]['label'] ) ? $templates[ $settings['catalog_template'] ]['label'] : ucfirst( $settings['catalog_template'] );
		$layout_label  = ( 'list' === $settings['layout'] )
			? __( 'Price List (Rows)', 'royal-woo2pdf' )
			/* translators: %d: column count */
			: sprintf( __( 'Grid (%d Columns)', 'royal-woo2pdf' ), absint( $settings['grid_columns'] ) );
		$paper_label   = ( 'landscape' === $settings['paper'] ) ? __( 'A4 Landscape', 'royal-woo2pdf' ) : __( 'A4 Portrait', 'royal-woo2pdf' );
		$cat_mode_text = ( 'exclude' === $settings['category_mode'] )
			? ( empty( $settings['selected_categories'] ) ? __( 'All categories (none excluded)', 'royal-woo2pdf' ) : sprintf( __( 'Exclude %d selected', 'royal-woo2pdf' ), count( $settings['selected_categories'] ) ) )
			: ( empty( $settings['selected_categories'] ) ? __( 'All categories', 'royal-woo2pdf' ) : sprintf( __( 'Include %d selected', 'royal-woo2pdf' ), count( $settings['selected_categories'] ) ) );

		$product_count = $wc_active ? RW2P_Generator::count_included_products( $settings ) : 0;
		$next_runs     = RW2P_Cron::get_next_runs();

		return array(
			'product_count'    => $product_count,
			'product_count_h'  => number_format_i18n( $product_count ),
			'cat_mode_text'    => $cat_mode_text,
			'tpl_layout_text'  => $tpl_label . ' / ' . $layout_label,
			'paper_label'      => $paper_label,
			'primary_color'    => $settings['primary_color'],
			'accent_color'     => $settings['accent_color'],
			'keep_dated_files' => absint( $settings['keep_dated_files'] ),
			'next_scheduled'   => ! empty( $next_runs['scheduled'] )
				? sprintf(
					/* translators: %s: next scheduled run date/time */
					__( 'Next auto-generation: %s', 'royal-woo2pdf' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next_runs['scheduled'] )
				)
				: '',
			'next_debounced'   => ! empty( $next_runs['debounced'] )
				? sprintf(
					/* translators: %s: next debounced run date/time */
					__( 'Pending regeneration after product changes: %s', 'royal-woo2pdf' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next_runs['debounced'] )
				)
				: '',
		);
	}

	/**
	 * Build the Files keep-limit description text.
	 *
	 * @param int $dated_count Number of dated archive files.
	 * @param int $keep        Keep limit (0 = keep all).
	 * @return string
	 */
	private static function get_files_keep_text( $dated_count, $keep ) {
		if ( $keep > 0 ) {
			return sprintf(
				/* translators: 1: dated count, 2: keep limit */
				__( 'Showing %1$d dated archive(s). Auto-cleanup keeps the newest %2$d dated file(s). latest.pdf is never deleted.', 'royal-woo2pdf' ),
				absint( $dated_count ),
				absint( $keep )
			);
		}
		return __( 'Auto-cleanup is disabled (keeping all dated files). latest.pdf is never deleted.', 'royal-woo2pdf' );
	}

	/**
	 * Render the Generate tab.
	 *
	 * @param array  $settings   Current settings.
	 * @param bool   $wc_active  Whether WooCommerce is active.
	 * @param array  $last_meta  Last generation result metadata.
	 * @param string $latest_url Permanent latest.pdf URL.
	 * @return void
	 */
	private static function render_generate_tab( $settings, $wc_active, $last_meta, $latest_url ) {
		$summary    = self::build_summary_data( $settings, $wc_active );
		$has_latest = RW2P_Storage::latest_exists();
		?>
		<div class="rw2p-kpi-grid">
			<div class="rw2p-kpi-card">
				<span class="rw2p-kpi-icon rw2p-kpi-emerald"><span class="dashicons dashicons-products"></span></span>
				<div>
					<div class="rw2p-kpi-label"><?php esc_html_e( 'Products Included', 'royal-woo2pdf' ); ?></div>
					<div class="rw2p-kpi-val" id="rw2p-kpi-products"><?php echo esc_html( $summary['product_count_h'] ); ?></div>
				</div>
			</div>
			<div class="rw2p-kpi-card">
				<span class="rw2p-kpi-icon rw2p-kpi-royal"><span class="dashicons dashicons-category"></span></span>
				<div>
					<div class="rw2p-kpi-label"><?php esc_html_e( 'Category Mode', 'royal-woo2pdf' ); ?></div>
					<div class="rw2p-kpi-val rw2p-kpi-val-sm" id="rw2p-kpi-cat-mode"><?php echo esc_html( $summary['cat_mode_text'] ); ?></div>
				</div>
			</div>
			<div class="rw2p-kpi-card">
				<span class="rw2p-kpi-icon rw2p-kpi-violet"><span class="dashicons dashicons-art"></span></span>
				<div>
					<div class="rw2p-kpi-label"><?php esc_html_e( 'Template & Layout', 'royal-woo2pdf' ); ?></div>
					<div class="rw2p-kpi-val rw2p-kpi-val-sm" id="rw2p-kpi-tpl-layout"><?php echo esc_html( $summary['tpl_layout_text'] ); ?></div>
				</div>
			</div>
			<div class="rw2p-kpi-card">
				<span class="rw2p-kpi-icon rw2p-kpi-ocean"><span class="dashicons dashicons-media-default"></span></span>
				<div>
					<div class="rw2p-kpi-label"><?php esc_html_e( 'Paper & Colors', 'royal-woo2pdf' ); ?></div>
					<div class="rw2p-kpi-val rw2p-kpi-val-sm rw2p-swatch-inline">
						<span id="rw2p-kpi-paper"><?php echo esc_html( $summary['paper_label'] ); ?></span>
						<span class="rw2p-mini-dot" id="rw2p-kpi-primary-dot" style="background:<?php echo esc_attr( $summary['primary_color'] ); ?>" title="<?php esc_attr_e( 'Primary Color', 'royal-woo2pdf' ); ?>"></span>
						<span class="rw2p-mini-dot" id="rw2p-kpi-accent-dot" style="background:<?php echo esc_attr( $summary['accent_color'] ); ?>" title="<?php esc_attr_e( 'Accent Color', 'royal-woo2pdf' ); ?>"></span>
					</div>
				</div>
			</div>
		</div>

		<div class="rw2p-card rw2p-generate-hero">
			<div class="rw2p-generate-copy">
				<h2><?php esc_html_e( 'Build Your Printable PDF Catalog', 'royal-woo2pdf' ); ?></h2>
				<p>
					<?php esc_html_e( 'Clicking Generate creates a new dated PDF archive file and atomically replaces latest.pdf so your shared Facebook, WhatsApp, and website links always serve the newest catalog.', 'royal-woo2pdf' ); ?>
				</p>
				<div class="rw2p-generate-actions">
					<button type="button" id="rw2p-generate-btn" class="rw2p-btn rw2p-btn-primary rw2p-btn-lg" <?php disabled( ! $wc_active ); ?>>
						<span class="dashicons dashicons-pdf"></span>
						<span><?php esc_html_e( 'Generate Catalog', 'royal-woo2pdf' ); ?></span>
					</button>
					<?php if ( $wc_active ) : ?>
						<?php
						$preview_url = wp_nonce_url(
							admin_url( 'admin-ajax.php?action=rw2p_preview_pdf' ),
							'rw2p_admin_nonce',
							'nonce'
						);
						?>
						<a class="rw2p-btn rw2p-btn-ghost" id="rw2p-preview-btn" href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener noreferrer">
							<span class="dashicons dashicons-visibility"></span>
							<span><?php esc_html_e( 'Preview First Page', 'royal-woo2pdf' ); ?></span>
						</a>
					<?php endif; ?>
					<a class="rw2p-btn rw2p-btn-ghost rw2p-js-tab-link" data-tab-target="settings" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=settings' ) ); ?>">
						<span class="dashicons dashicons-admin-appearance"></span>
						<?php esc_html_e( 'Customize Template & Colors', 'royal-woo2pdf' ); ?>
					</a>
				</div>
				<p class="rw2p-cron-hint" id="rw2p-cron-scheduled" <?php echo empty( $summary['next_scheduled'] ) ? 'hidden' : ''; ?>>
					<span class="dashicons dashicons-clock"></span>
					<span class="rw2p-cron-hint-text"><?php echo esc_html( $summary['next_scheduled'] ); ?></span>
				</p>
				<p class="rw2p-cron-hint" id="rw2p-cron-debounced" <?php echo empty( $summary['next_debounced'] ) ? 'hidden' : ''; ?>>
					<span class="dashicons dashicons-update"></span>
					<span class="rw2p-cron-hint-text"><?php echo esc_html( $summary['next_debounced'] ); ?></span>
				</p>
			</div>

			<div id="rw2p-progress-box" class="rw2p-progress-box" hidden>
				<div class="rw2p-spinner-row">
					<span class="rw2p-spinner" aria-hidden="true"></span>
					<strong id="rw2p-progress-text"><?php esc_html_e( 'Generating your PDF catalog... Please wait.', 'royal-woo2pdf' ); ?></strong>
				</div>
				<div class="rw2p-progress-bar"><span></span></div>
			</div>

			<div id="rw2p-result-box" class="rw2p-result-box" hidden></div>
		</div>

		<?php if ( $has_latest ) : ?>
			<div class="rw2p-card rw2p-latest-banner">
				<div class="rw2p-latest-info">
					<span class="rw2p-badge-perm"><?php esc_html_e( 'Permanent Link', 'royal-woo2pdf' ); ?></span>
					<h3><?php esc_html_e( 'latest.pdf is ready to share', 'royal-woo2pdf' ); ?></h3>
					<p class="rw2p-url-preview">
						<input type="text" readonly value="<?php echo esc_url( $latest_url ); ?>" id="rw2p-latest-url-input" />
					</p>
					<?php if ( is_array( $last_meta ) && ! empty( $last_meta['display_date'] ) ) : ?>
						<p class="rw2p-muted-small">
							<?php
							printf(
								/* translators: 1: date, 2: products, 3: pages, 4: file size */
								esc_html__( 'Last generated: %1$s - %2$s products, %3$s pages, %4$s', 'royal-woo2pdf' ),
								esc_html( $last_meta['display_date'] ),
								esc_html( number_format_i18n( absint( $last_meta['product_count'] ?? 0 ) ) ),
								esc_html( number_format_i18n( absint( $last_meta['page_count'] ?? 0 ) ) ),
								esc_html( $last_meta['file_size_h'] ?? '' )
							);
							?>
						</p>
					<?php endif; ?>
				</div>
				<div class="rw2p-latest-btns">
					<a class="rw2p-btn rw2p-btn-primary" href="<?php echo esc_url( $latest_url ); ?>" target="_blank" rel="noopener noreferrer" download="latest.pdf">
						<span class="dashicons dashicons-download"></span>
						<span><?php esc_html_e( 'Download latest.pdf', 'royal-woo2pdf' ); ?></span>
					</a>
					<button type="button" class="rw2p-btn rw2p-btn-ghost rw2p-copy-btn" data-copy="<?php echo esc_attr( $latest_url ); ?>">
						<span class="dashicons dashicons-admin-links"></span>
						<span><?php esc_html_e( 'Copy Link', 'royal-woo2pdf' ); ?></span>
					</button>
				</div>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render the Settings tab (WordPress Settings API).
	 *
	 * @param array $settings Current settings array.
	 * @return void
	 */
	private static function render_settings_tab( $settings ) {
		$logo_url  = ! empty( $settings['logo_id'] ) ? wp_get_attachment_image_url( absint( $settings['logo_id'] ), 'medium' ) : '';
		$templates = RW2P_Settings::get_templates();
		$presets   = RW2P_Settings::get_color_presets();
		?>
		<?php settings_errors( RW2P_OPTION_KEY ); ?>
		<form method="post" action="options.php" class="rw2p-settings-form">
			<?php settings_fields( 'rw2p_settings_group' ); ?>

			<!-- Templates & Colors -->
			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-art"></span><?php esc_html_e( 'Catalog Templates & Colors', 'royal-woo2pdf' ); ?></h2>
					<p><?php esc_html_e( 'Choose a visual style for your PDF cover page, category headers, and product cards.', 'royal-woo2pdf' ); ?></p>
				</div>

				<div class="rw2p-template-grid">
					<?php foreach ( $templates as $slug => $tpl ) : ?>
						<?php $checked = ( $settings['catalog_template'] === $slug ); ?>
						<label class="rw2p-tpl-option <?php echo $checked ? 'is-selected' : ''; ?>">
							<input type="radio" name="rw2p_settings[catalog_template]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $checked ); ?> />
							<span class="rw2p-tpl-preview rw2p-tpl-prev-<?php echo esc_attr( $slug ); ?>" aria-hidden="true">
								<span class="prev-bar"></span>
								<span class="prev-cards"><i></i><i></i><i></i></span>
								<span class="prev-lines"><i></i><i></i></span>
							</span>
							<span class="rw2p-tpl-name"><?php echo esc_html( $tpl['label'] ); ?></span>
							<span class="rw2p-tpl-desc"><?php echo esc_html( $tpl['description'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>

				<div class="rw2p-divider"></div>

				<div class="rw2p-field-row">
					<div class="rw2p-field-label">
						<strong><?php esc_html_e( 'Quick Color Palettes', 'royal-woo2pdf' ); ?></strong>
						<p><?php esc_html_e( 'Apply a curated primary and accent pair in one click.', 'royal-woo2pdf' ); ?></p>
					</div>
					<div class="rw2p-field-control">
						<div class="rw2p-preset-list">
							<?php foreach ( $presets as $preset_key => $preset ) : ?>
								<button
									type="button"
									class="rw2p-preset-chip"
									data-primary="<?php echo esc_attr( $preset['primary'] ); ?>"
									data-accent="<?php echo esc_attr( $preset['accent'] ); ?>"
								>
									<span class="rw2p-preset-dots">
										<i style="background:<?php echo esc_attr( $preset['primary'] ); ?>"></i>
										<i style="background:<?php echo esc_attr( $preset['accent'] ); ?>"></i>
									</span>
									<span><?php echo esc_html( $preset['label'] ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<div class="rw2p-two-col">
					<div class="rw2p-form-group">
						<label for="rw2p_primary_color"><?php esc_html_e( 'Primary Colour', 'royal-woo2pdf' ); ?></label>
						<input type="text" id="rw2p_primary_color" name="rw2p_settings[primary_color]" value="<?php echo esc_attr( $settings['primary_color'] ); ?>" class="rw2p-color-picker" data-default-color="#14532d" />
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_accent_color"><?php esc_html_e( 'Accent Colour', 'royal-woo2pdf' ); ?></label>
						<input type="text" id="rw2p_accent_color" name="rw2p_settings[accent_color]" value="<?php echo esc_attr( $settings['accent_color'] ); ?>" class="rw2p-color-picker" data-default-color="#d97706" />
					</div>
				</div>
			</section>

			<!-- Branding -->
			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-store"></span><?php esc_html_e( 'Shop Branding & Contact Details', 'royal-woo2pdf' ); ?></h2>
					<p><?php esc_html_e( 'Printed on the cover page, running header, and footer. Bengali text is fully supported with Hind Siliguri.', 'royal-woo2pdf' ); ?></p>
				</div>

				<div class="rw2p-field-row">
					<div class="rw2p-field-label">
						<strong><?php esc_html_e( 'Shop Logo', 'royal-woo2pdf' ); ?></strong>
						<p><?php esc_html_e( 'PNG or JPG recommended for crisp print quality.', 'royal-woo2pdf' ); ?></p>
					</div>
					<div class="rw2p-field-control">
						<div class="rw2p-logo-picker">
							<input type="hidden" id="rw2p_logo_id" name="rw2p_settings[logo_id]" value="<?php echo esc_attr( absint( $settings['logo_id'] ) ); ?>" />
							<div id="rw2p-logo-preview" class="rw2p-logo-preview <?php echo $logo_url ? '' : 'is-empty'; ?>">
								<?php if ( $logo_url ) : ?>
									<img src="<?php echo esc_url( $logo_url ); ?>" alt="" />
								<?php else : ?>
									<span><?php esc_html_e( 'No logo selected', 'royal-woo2pdf' ); ?></span>
								<?php endif; ?>
							</div>
							<div class="rw2p-logo-actions">
								<button type="button" id="rw2p-logo-select" class="rw2p-btn rw2p-btn-ghost rw2p-logo-btn">
									<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Select Logo', 'royal-woo2pdf' ); ?></span>
								</button>
								<button type="button" id="rw2p-logo-remove" class="rw2p-btn rw2p-btn-danger-outline rw2p-logo-btn" <?php echo $logo_url ? '' : 'hidden'; ?>>
									<span class="dashicons dashicons-trash" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Remove', 'royal-woo2pdf' ); ?></span>
								</button>
							</div>
						</div>
					</div>
				</div>

				<div class="rw2p-two-col">
					<div class="rw2p-form-group">
						<label for="rw2p_shop_name"><?php esc_html_e( 'Shop Name', 'royal-woo2pdf' ); ?></label>
						<input type="text" id="rw2p_shop_name" name="rw2p_settings[shop_name]" value="<?php echo esc_attr( $settings['shop_name'] ); ?>" class="regular-text" />
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_tagline"><?php esc_html_e( 'Tagline', 'royal-woo2pdf' ); ?></label>
						<input type="text" id="rw2p_tagline" name="rw2p_settings[tagline]" value="<?php echo esc_attr( $settings['tagline'] ); ?>" class="regular-text" />
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_phone"><?php esc_html_e( 'Phone', 'royal-woo2pdf' ); ?></label>
						<input type="text" id="rw2p_phone" name="rw2p_settings[phone]" value="<?php echo esc_attr( $settings['phone'] ); ?>" class="regular-text" />
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_whatsapp"><?php esc_html_e( 'WhatsApp', 'royal-woo2pdf' ); ?></label>
						<input type="text" id="rw2p_whatsapp" name="rw2p_settings[whatsapp]" value="<?php echo esc_attr( $settings['whatsapp'] ); ?>" class="regular-text" placeholder="8801XXXXXXXXX" />
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_email"><?php esc_html_e( 'Email', 'royal-woo2pdf' ); ?></label>
						<input type="email" id="rw2p_email" name="rw2p_settings[email]" value="<?php echo esc_attr( $settings['email'] ); ?>" class="regular-text" />
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_website"><?php esc_html_e( 'Website', 'royal-woo2pdf' ); ?></label>
						<input type="url" id="rw2p_website" name="rw2p_settings[website]" value="<?php echo esc_attr( $settings['website'] ); ?>" class="regular-text" />
					</div>
				</div>

				<div class="rw2p-two-col">
					<div class="rw2p-form-group">
						<label for="rw2p_address"><?php esc_html_e( 'Address', 'royal-woo2pdf' ); ?></label>
						<textarea id="rw2p_address" name="rw2p_settings[address]" rows="3" class="large-text"><?php echo esc_textarea( $settings['address'] ); ?></textarea>
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_footer_note"><?php esc_html_e( 'Footer Note', 'royal-woo2pdf' ); ?></label>
						<textarea id="rw2p_footer_note" name="rw2p_settings[footer_note]" rows="3" class="large-text"><?php echo esc_textarea( $settings['footer_note'] ); ?></textarea>
					</div>
				</div>
			</section>

			<!-- Catalog Content -->
			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-products"></span><?php esc_html_e( 'Catalog Content & Filters', 'royal-woo2pdf' ); ?></h2>
					<p><?php esc_html_e( 'Control which categories, products, and fields appear in your generated catalog.', 'royal-woo2pdf' ); ?></p>
				</div>

				<div class="rw2p-two-col">
					<div class="rw2p-form-group">
						<label for="rw2p_catalog_title"><?php esc_html_e( 'Catalog Title', 'royal-woo2pdf' ); ?></label>
						<input type="text" id="rw2p_catalog_title" name="rw2p_settings[catalog_title]" value="<?php echo esc_attr( $settings['catalog_title'] ); ?>" class="regular-text" />
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_sort_by"><?php esc_html_e( 'Sort Products By', 'royal-woo2pdf' ); ?></label>
						<select id="rw2p_sort_by" name="rw2p_settings[sort_by]">
							<option value="cat_name" <?php selected( $settings['sort_by'], 'cat_name' ); ?>><?php esc_html_e( 'Category, then Name (A-Z)', 'royal-woo2pdf' ); ?></option>
							<option value="cat_price_asc" <?php selected( $settings['sort_by'], 'cat_price_asc' ); ?>><?php esc_html_e( 'Category, then Price (Low to High)', 'royal-woo2pdf' ); ?></option>
							<option value="cat_price_desc" <?php selected( $settings['sort_by'], 'cat_price_desc' ); ?>><?php esc_html_e( 'Category, then Price (High to Low)', 'royal-woo2pdf' ); ?></option>
							<option value="menu_order" <?php selected( $settings['sort_by'], 'menu_order' ); ?>><?php esc_html_e( 'Category, then Menu Order', 'royal-woo2pdf' ); ?></option>
							<option value="newest" <?php selected( $settings['sort_by'], 'newest' ); ?>><?php esc_html_e( 'Category, then Newest First', 'royal-woo2pdf' ); ?></option>
						</select>
					</div>
				</div>

				<div class="rw2p-form-group">
					<label><?php esc_html_e( 'Category Mode', 'royal-woo2pdf' ); ?></label>
					<div class="rw2p-radio-row">
						<label>
							<input type="radio" name="rw2p_settings[category_mode]" value="include" <?php checked( $settings['category_mode'], 'include' ); ?> />
							<span><?php esc_html_e( 'Include only selected categories (leave empty to include all)', 'royal-woo2pdf' ); ?></span>
						</label>
						<label>
							<input type="radio" name="rw2p_settings[category_mode]" value="exclude" <?php checked( $settings['category_mode'], 'exclude' ); ?> />
							<span><?php esc_html_e( 'Exclude selected categories', 'royal-woo2pdf' ); ?></span>
						</label>
					</div>
				</div>

				<?php
				$custom_order     = RW2P_Settings::sanitize_category_order( isset( $settings['category_order'] ) ? $settings['category_order'] : array() );
				$has_custom_order = ! empty( $custom_order );
				?>
				<div class="rw2p-form-group">
					<div class="rw2p-cat-toolbar">
						<div class="rw2p-cat-toolbar-left">
							<strong><?php esc_html_e( 'Product Categories', 'royal-woo2pdf' ); ?></strong>
							<span id="rw2p-cat-order-badge" class="rw2p-cat-order-badge <?php echo $has_custom_order ? 'is-custom' : ''; ?>">
								<?php echo $has_custom_order ? esc_html__( 'Custom order', 'royal-woo2pdf' ) : esc_html__( 'Default order', 'royal-woo2pdf' ); ?>
							</span>
						</div>
						<div class="rw2p-cat-toolbar-actions">
							<button type="button" class="rw2p-cat-tool-btn" id="rw2p-cat-all"><?php esc_html_e( 'Select All', 'royal-woo2pdf' ); ?></button>
							<span class="rw2p-cat-sep">|</span>
							<button type="button" class="rw2p-cat-tool-btn" id="rw2p-cat-none"><?php esc_html_e( 'Clear All', 'royal-woo2pdf' ); ?></button>
							<span class="rw2p-cat-sep">|</span>
							<button type="button" class="rw2p-cat-tool-btn" id="rw2p-cat-reset-order" <?php disabled( ! $has_custom_order ); ?>><?php esc_html_e( 'Reset Order', 'royal-woo2pdf' ); ?></button>
						</div>
					</div>
					<p class="rw2p-cat-help"><?php esc_html_e( 'Drag the handle or use the Up/Down arrows to set the category order in your PDF catalog. Works with both Include and Exclude modes.', 'royal-woo2pdf' ); ?></p>
					<input type="hidden" id="rw2p_category_order" name="rw2p_settings[category_order]" value="<?php echo esc_attr( implode( ',', $custom_order ) ); ?>" />
					<div class="rw2p-cat-box">
						<?php self::render_category_checklist( 0, $settings['selected_categories'], 0, $custom_order ); ?>
					</div>
				</div>

				<div class="rw2p-check-grid">
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[include_child_categories]" value="1" <?php checked( $settings['include_child_categories'], 1 ); ?> />
						<span><?php esc_html_e( 'Include child categories of selected categories', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[in_stock_only]" value="1" <?php checked( $settings['in_stock_only'], 1 ); ?> />
						<span><?php esc_html_e( 'Only in-stock products (when off, out-of-stock shows Stock Out badge)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[expand_variations]" value="1" <?php checked( $settings['expand_variations'], 1 ); ?> />
						<span><?php esc_html_e( 'Expand variations (each variation gets its own row/card)', 'royal-woo2pdf' ); ?></span>
					</label>
				</div>

				<div class="rw2p-divider"></div>
				<h3 class="rw2p-subhead"><?php esc_html_e( 'Fields to Show', 'royal-woo2pdf' ); ?></h3>

				<div class="rw2p-check-grid">
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_image]" value="1" <?php checked( $settings['show_image'], 1 ); ?> />
						<span><?php esc_html_e( 'Product image', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_sku]" value="1" <?php checked( $settings['show_sku'], 1 ); ?> />
						<span><?php esc_html_e( 'SKU', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_category_grid]" value="1" <?php checked( $settings['show_category_grid'], 1 ); ?> />
						<span><?php esc_html_e( 'Category name (Grid)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_category_list]" value="1" <?php checked( $settings['show_category_list'], 1 ); ?> />
						<span><?php esc_html_e( 'Category name (Price List)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_short_desc_grid]" value="1" <?php checked( $settings['show_short_desc_grid'], 1 ); ?> />
						<span><?php esc_html_e( 'Product short description / specs (Grid)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_short_desc_list]" value="1" <?php checked( $settings['show_short_desc_list'], 1 ); ?> />
						<span><?php esc_html_e( 'Product short description / specs (Price List)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_stock_status]" value="1" <?php checked( $settings['show_stock_status'], 1 ); ?> />
						<span><?php esc_html_e( 'Stock status', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_discounted_price]" value="1" <?php checked( $settings['show_discounted_price'], 1 ); ?> />
						<span><?php esc_html_e( 'Show discounted (sale) price (when off, shows regular price only)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle rw2p-toggle-sale-dep<?php echo empty( $settings['show_discounted_price'] ) ? ' is-disabled' : ''; ?>">
						<input type="checkbox" name="rw2p_settings[show_sale_price]" value="1" <?php checked( $settings['show_sale_price'], 1 ); ?> />
						<span><?php esc_html_e( 'Sale price with regular price struck through', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle rw2p-toggle-sale-dep<?php echo empty( $settings['show_discounted_price'] ) ? ' is-disabled' : ''; ?>">
						<input type="checkbox" name="rw2p_settings[show_discount_badge]" value="1" <?php checked( $settings['show_discount_badge'], 1 ); ?> />
						<span><?php esc_html_e( 'Discount percentage badge', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_new_badge]" value="1" <?php checked( $settings['show_new_badge'], 1 ); ?> />
						<span><?php esc_html_e( 'NEW badge on recently added products', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_featured_badge]" value="1" <?php checked( $settings['show_featured_badge'], 1 ); ?> />
						<span><?php esc_html_e( 'FEATURED badge on featured products', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[enable_product_links]" value="1" <?php checked( $settings['enable_product_links'], 1 ); ?> />
						<span><?php esc_html_e( 'Clickable product links (image & title link to product page)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_product_qr]" value="1" <?php checked( ! empty( $settings['show_product_qr'] ), true ); ?> />
						<span><?php esc_html_e( 'Show QR code per product linking to product page (offline vector QR)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_whatsapp_order_link]" value="1" <?php checked( $settings['show_whatsapp_order_link'], 1 ); ?> />
						<span><?php esc_html_e( 'Show "Order on WhatsApp" link (requires WhatsApp number above)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[use_bangla_numerals]" value="1" <?php checked( $settings['use_bangla_numerals'], 1 ); ?> />
						<span><?php esc_html_e( 'Use Bengali numerals for prices, discounts, counts, dates & page numbers', 'royal-woo2pdf' ); ?></span>
					</label>
				</div>

				<div class="rw2p-divider"></div>
				<div class="rw2p-three-col">
					<div class="rw2p-form-group">
						<label for="rw2p_short_desc_length"><?php esc_html_e( 'Short Description Length (0 = full)', 'royal-woo2pdf' ); ?></label>
						<input type="number" min="0" max="500" id="rw2p_short_desc_length" name="rw2p_settings[short_desc_length]" value="<?php echo esc_attr( absint( $settings['short_desc_length'] ?? 110 ) ); ?>" />
						<p class="rw2p-muted-small"><?php esc_html_e( 'Max characters before clean word-boundary trim (set 0 for full text).', 'royal-woo2pdf' ); ?></p>
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_new_badge_days"><?php esc_html_e( 'NEW Badge Window (Days)', 'royal-woo2pdf' ); ?></label>
						<input type="number" min="1" max="365" id="rw2p_new_badge_days" name="rw2p_settings[new_badge_days]" value="<?php echo esc_attr( absint( $settings['new_badge_days'] ) ); ?>" />
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_whatsapp_order_text"><?php esc_html_e( 'WhatsApp Order Message Template', 'royal-woo2pdf' ); ?></label>
						<input type="text" id="rw2p_whatsapp_order_text" name="rw2p_settings[whatsapp_order_text]" value="<?php echo esc_attr( $settings['whatsapp_order_text'] ); ?>" class="regular-text" />
						<p class="rw2p-muted-small"><?php esc_html_e( 'Placeholders: {name}, {sku}, {price}, {url}. Include country code in WhatsApp number (e.g. 88017...).', 'royal-woo2pdf' ); ?></p>
					</div>
				</div>
			</section>

			<!-- Layout & Page Design -->
			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-layout"></span><?php esc_html_e( 'Layout & Page Setup', 'royal-woo2pdf' ); ?></h2>
				</div>

				<div class="rw2p-three-col">
					<div class="rw2p-form-group">
						<label for="rw2p_layout"><?php esc_html_e( 'Layout', 'royal-woo2pdf' ); ?></label>
						<select id="rw2p_layout" name="rw2p_settings[layout]">
							<option value="grid" <?php selected( $settings['layout'], 'grid' ); ?>><?php esc_html_e( 'Grid (Image Cards)', 'royal-woo2pdf' ); ?></option>
							<option value="list" <?php selected( $settings['layout'], 'list' ); ?>><?php esc_html_e( 'Price List (Compact Rows)', 'royal-woo2pdf' ); ?></option>
						</select>
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_grid_columns"><?php esc_html_e( 'Grid Columns', 'royal-woo2pdf' ); ?></label>
						<select id="rw2p_grid_columns" name="rw2p_settings[grid_columns]">
							<option value="2" <?php selected( (int) $settings['grid_columns'], 2 ); ?>><?php esc_html_e( '2 Columns', 'royal-woo2pdf' ); ?></option>
							<option value="3" <?php selected( (int) $settings['grid_columns'], 3 ); ?>><?php esc_html_e( '3 Columns', 'royal-woo2pdf' ); ?></option>
							<option value="4" <?php selected( (int) $settings['grid_columns'], 4 ); ?>><?php esc_html_e( '4 Columns', 'royal-woo2pdf' ); ?></option>
						</select>
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_paper"><?php esc_html_e( 'Paper Orientation', 'royal-woo2pdf' ); ?></label>
						<select id="rw2p_paper" name="rw2p_settings[paper]">
							<option value="portrait" <?php selected( $settings['paper'], 'portrait' ); ?>><?php esc_html_e( 'A4 Portrait', 'royal-woo2pdf' ); ?></option>
							<option value="landscape" <?php selected( $settings['paper'], 'landscape' ); ?>><?php esc_html_e( 'A4 Landscape', 'royal-woo2pdf' ); ?></option>
						</select>
					</div>
				</div>

				<div class="rw2p-two-col">
					<div class="rw2p-form-group">
						<label for="rw2p_image_size"><?php esc_html_e( 'Product Image Size', 'royal-woo2pdf' ); ?></label>
						<select id="rw2p_image_size" name="rw2p_settings[image_size]">
							<option value="medium" <?php selected( $settings['image_size'], 'medium' ); ?>><?php esc_html_e( 'Medium (Balanced - Default)', 'royal-woo2pdf' ); ?></option>
							<option value="woocommerce_thumbnail" <?php selected( $settings['image_size'], 'woocommerce_thumbnail' ); ?>><?php esc_html_e( 'WooCommerce Thumbnail (Crisp & Compact)', 'royal-woo2pdf' ); ?></option>
							<option value="thumbnail" <?php selected( $settings['image_size'], 'thumbnail' ); ?>><?php esc_html_e( 'Thumbnail (Smallest PDF / WhatsApp-friendly)', 'royal-woo2pdf' ); ?></option>
							<option value="full" <?php selected( $settings['image_size'], 'full' ); ?>><?php esc_html_e( 'Full / Original (Largest File Size)', 'royal-woo2pdf' ); ?></option>
						</select>
					</div>
					<?php
					$cover_designs  = RW2P_Settings::get_cover_designs();
					$active_cover   = isset( $settings['cover_design'] ) ? $settings['cover_design'] : 'auto';
					$resolved_cover = RW2P_Settings::resolve_cover_design( $active_cover, $settings['catalog_template'] );
					$active_label   = isset( $cover_designs[ $active_cover ]['label'] ) ? $cover_designs[ $active_cover ]['label'] : '';
					$active_desc    = isset( $cover_designs[ $active_cover ]['description'] ) ? $cover_designs[ $active_cover ]['description'] : '';
					$is_landscape   = ( 'landscape' === $settings['paper'] );
					?>
					<div class="rw2p-form-group rw2p-cover-field <?php echo empty( $settings['show_cover_page'] ) ? 'is-disabled' : ''; ?>" id="rw2p-cover-design-wrap">
						<label for="rw2p-cover-dd-trigger"><?php esc_html_e( 'Cover Page Design', 'royal-woo2pdf' ); ?></label>
						<select id="rw2p_cover_design" name="rw2p_settings[cover_design]" class="rw2p-sr-only" tabindex="-1" aria-hidden="true">
							<?php foreach ( $cover_designs as $cover_slug => $cover_info ) : ?>
								<option value="<?php echo esc_attr( $cover_slug ); ?>" data-desc="<?php echo esc_attr( $cover_info['description'] ); ?>" <?php selected( $active_cover, $cover_slug ); ?>>
									<?php echo esc_html( $cover_info['label'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>

						<div class="rw2p-cover-dd" id="rw2p-cover-dd">
							<button
								type="button"
								id="rw2p-cover-dd-trigger"
								class="rw2p-cover-dd-trigger"
								aria-haspopup="listbox"
								aria-expanded="false"
								aria-controls="rw2p-cover-dd-menu"
								<?php disabled( empty( $settings['show_cover_page'] ) ); ?>
							>
								<span
									id="rw2p-cover-preview"
									class="rw2p-cover-dd-thumb <?php echo $is_landscape ? 'is-landscape' : ''; ?>"
									data-resolved="<?php echo esc_attr( $resolved_cover ); ?>"
									aria-hidden="true"
								></span>
								<span class="rw2p-cover-dd-meta">
									<strong id="rw2p-cover-dd-label"><?php echo esc_html( $active_label ); ?></strong>
									<small id="rw2p-cover-design-desc"><?php echo esc_html( $active_desc ); ?></small>
								</span>
								<span class="dashicons dashicons-arrow-down-alt2 rw2p-cover-dd-chevron" aria-hidden="true"></span>
							</button>

							<div class="rw2p-cover-dd-menu" id="rw2p-cover-dd-menu" role="listbox" aria-label="<?php esc_attr_e( 'Cover Page Design options', 'royal-woo2pdf' ); ?>" hidden>
								<div class="rw2p-cover-dd-grid">
									<?php foreach ( $cover_designs as $cover_slug => $cover_info ) : ?>
										<?php
										$is_selected = ( $active_cover === $cover_slug );
										$opt_res     = RW2P_Settings::resolve_cover_design( $cover_slug, $settings['catalog_template'] );
										?>
										<button
											type="button"
											role="option"
											class="rw2p-cover-dd-item <?php echo $is_selected ? 'is-selected' : ''; ?>"
											aria-selected="<?php echo $is_selected ? 'true' : 'false'; ?>"
											data-value="<?php echo esc_attr( $cover_slug ); ?>"
											data-resolved="<?php echo esc_attr( $opt_res ); ?>"
											data-label="<?php echo esc_attr( $cover_info['label'] ); ?>"
											data-desc="<?php echo esc_attr( $cover_info['description'] ); ?>"
										>
											<span class="rw2p-cover-dd-card-thumb <?php echo $is_landscape ? 'is-landscape' : ''; ?>" aria-hidden="true"></span>
											<span class="rw2p-cover-dd-card-info">
												<span class="rw2p-cover-dd-card-name"><?php echo esc_html( $cover_info['label'] ); ?></span>
											</span>
											<span class="rw2p-cover-dd-check" aria-hidden="true"><span class="dashicons dashicons-yes"></span></span>
										</button>
									<?php endforeach; ?>
								</div>
								<div class="rw2p-cover-dd-foot" id="rw2p-cover-dd-foot"><?php echo esc_html( $active_desc ); ?></div>
							</div>
						</div>
					</div>
				</div>

				<div class="rw2p-two-col">
					<?php
					$toc_styles      = RW2P_Settings::get_toc_styles();
					$active_toc      = isset( $settings['toc_style'] ) ? $settings['toc_style'] : 'list';
					$active_toc_desc = isset( $toc_styles[ $active_toc ]['description'] ) ? $toc_styles[ $active_toc ]['description'] : '';
					$toc_enabled     = ! empty( $settings['show_toc_page'] );
					?>
					<div class="rw2p-form-group rw2p-cover-field <?php echo $toc_enabled ? '' : 'is-disabled'; ?>" id="rw2p-toc-style-wrap">
						<label for="rw2p_toc_style"><?php esc_html_e( 'Table of Contents Style', 'royal-woo2pdf' ); ?></label>
						<select id="rw2p_toc_style" name="rw2p_settings[toc_style]" aria-disabled="<?php echo $toc_enabled ? 'false' : 'true'; ?>">
							<?php foreach ( $toc_styles as $toc_slug => $toc_info ) : ?>
								<option value="<?php echo esc_attr( $toc_slug ); ?>" data-desc="<?php echo esc_attr( $toc_info['description'] ); ?>" <?php selected( $active_toc, $toc_slug ); ?>>
									<?php echo esc_html( $toc_info['label'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="rw2p-muted-small" id="rw2p-toc-style-desc"><?php echo esc_html( $active_toc_desc ); ?></p>
					</div>
				</div>

				<div class="rw2p-check-grid">
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_cover_page]" value="1" <?php checked( $settings['show_cover_page'], 1 ); ?> />
						<span><?php esc_html_e( 'Include cover page', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_toc_page]" value="1" <?php checked( $toc_enabled, true ); ?> />
						<span><?php esc_html_e( 'Include Table of Contents page (right after cover page)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_header_shop_name]" value="1" <?php checked( ! isset( $settings['show_header_shop_name'] ) || ! empty( $settings['show_header_shop_name'] ), true ); ?> />
						<span><?php esc_html_e( 'Show shop name in PDF header next to logo (always shown if no logo is set)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[category_page_break]" value="1" <?php checked( $settings['category_page_break'], 1 ); ?> />
						<span><?php esc_html_e( 'Start a new page for each category', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_generated_date]" value="1" <?php checked( $settings['show_generated_date'], 1 ); ?> />
						<span><?php esc_html_e( 'Show generated date in header/footer', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[enable_pdf_bookmarks]" value="1" <?php checked( $settings['enable_pdf_bookmarks'], 1 ); ?> />
						<span><?php esc_html_e( 'Add clickable PDF category bookmarks (sidebar outline)', 'royal-woo2pdf' ); ?></span>
					</label>
				</div>
			</section>

			<!-- Automation -->
			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-clock"></span><?php esc_html_e( 'Automation & Cleanup', 'royal-woo2pdf' ); ?></h2>
				</div>

				<div class="rw2p-three-col">
					<div class="rw2p-form-group">
						<label for="rw2p_schedule_mode"><?php esc_html_e( 'Auto-Generate Schedule', 'royal-woo2pdf' ); ?></label>
						<select id="rw2p_schedule_mode" name="rw2p_settings[schedule_mode]">
							<option value="off" <?php selected( $settings['schedule_mode'], 'off' ); ?>><?php esc_html_e( 'Off', 'royal-woo2pdf' ); ?></option>
							<option value="daily" <?php selected( $settings['schedule_mode'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'royal-woo2pdf' ); ?></option>
							<option value="weekly" <?php selected( $settings['schedule_mode'], 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'royal-woo2pdf' ); ?></option>
						</select>
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_schedule_time"><?php esc_html_e( 'Time of Day (Site Time)', 'royal-woo2pdf' ); ?></label>
						<input type="time" id="rw2p_schedule_time" name="rw2p_settings[schedule_time]" value="<?php echo esc_attr( $settings['schedule_time'] ); ?>" />
					</div>
					<div class="rw2p-form-group">
						<label for="rw2p_keep_dated_files"><?php esc_html_e( 'Keep Newest Dated Files (0 = keep all)', 'royal-woo2pdf' ); ?></label>
						<input type="number" min="0" max="500" id="rw2p_keep_dated_files" name="rw2p_settings[keep_dated_files]" value="<?php echo esc_attr( absint( $settings['keep_dated_files'] ) ); ?>" />
					</div>
				</div>

				<div class="rw2p-check-grid">
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[regen_on_product_change]" value="1" <?php checked( $settings['regen_on_product_change'], 1 ); ?> />
						<span><?php esc_html_e( 'Regenerate automatically after product changes (5-minute debounce)', 'royal-woo2pdf' ); ?></span>
					</label>
				</div>
			</section>

			<div class="rw2p-save-bar">
				<p class="rw2p-save-bar-hint">
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Changes apply the next time you generate a catalog.', 'royal-woo2pdf' ); ?></span>
				</p>
				<button type="submit" id="rw2p-save-btn" class="rw2p-btn rw2p-btn-primary rw2p-btn-lg">
					<span class="dashicons dashicons-yes"></span>
					<span class="rw2p-btn-label"><?php esc_html_e( 'Save Settings', 'royal-woo2pdf' ); ?></span>
				</button>
			</div>
		</form>
		<?php
	}

	/**
	 * Render hierarchical sortable checkbox list for product categories.
	 *
	 * @param int   $parent       Parent term ID.
	 * @param int[] $selected     Selected term IDs.
	 * @param int   $depth        Nesting level.
	 * @param int[] $custom_order Optional saved term ID order.
	 * @return void
	 */
	private static function render_category_checklist( $parent, $selected, $depth, $custom_order = array() ) {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			if ( 0 === $depth ) {
				echo '<p class="rw2p-muted-small">' . esc_html__( 'Activate WooCommerce to choose product categories.', 'royal-woo2pdf' ) . '</p>';
			}
			return;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'parent'     => $parent,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			if ( 0 === $depth ) {
				echo '<p class="rw2p-muted-small">' . esc_html__( 'No product categories found yet.', 'royal-woo2pdf' ) . '</p>';
			}
			return;
		}

		$default_sorted = RW2P_Settings::sort_categories( $terms, array() );
		$default_pos    = array();
		foreach ( $default_sorted as $idx => $default_term ) {
			$default_pos[ (int) $default_term->term_id ] = $idx;
		}

		$sorted_terms = empty( $custom_order ) ? $default_sorted : RW2P_Settings::sort_categories( $terms, $custom_order );
		$total_terms  = count( $sorted_terms );
		$selected_ids = array_map( 'absint', (array) $selected );

		echo '<ul class="rw2p-cat-list rw2p-cat-depth-' . esc_attr( min( 5, $depth ) ) . '">';
		foreach ( $sorted_terms as $index => $term ) {
			$term_id  = (int) $term->term_id;
			$checked  = in_array( $term_id, $selected_ids, true );
			$is_first = ( 0 === $index );
			$is_last  = ( ( $total_terms - 1 ) === $index );
			$pos      = isset( $default_pos[ $term_id ] ) ? $default_pos[ $term_id ] : $index;

			echo '<li class="rw2p-cat-item" data-term-id="' . esc_attr( $term_id ) . '" data-default-pos="' . esc_attr( $pos ) . '">';
			echo '<div class="rw2p-cat-row">';
			echo '<span class="rw2p-cat-drag' . ( $total_terms <= 1 ? ' is-disabled' : '' ) . '" title="' . esc_attr__( 'Drag to reorder', 'royal-woo2pdf' ) . '" aria-hidden="true"><span class="dashicons dashicons-move"></span></span>';
			echo '<label class="rw2p-cat-label">';
			echo '<input type="checkbox" class="rw2p-cat-cb" name="rw2p_settings[selected_categories][]" value="' . esc_attr( $term_id ) . '" ' . checked( $checked, true, false ) . ' /> ';
			echo '<span class="rw2p-cat-name">' . esc_html( $term->name ) . '</span> ';
			echo '<span class="rw2p-cat-badge">' . esc_html( $term->count ) . '</span>';
			echo '</label>';
			echo '<span class="rw2p-cat-moves">';
			echo '<button type="button" class="rw2p-cat-move rw2p-cat-move-up" title="' . esc_attr__( 'Move up', 'royal-woo2pdf' ) . '" aria-label="' . esc_attr__( 'Move up', 'royal-woo2pdf' ) . '"' . disabled( $is_first, true, false ) . '><span class="dashicons dashicons-arrow-up-alt2"></span></button>';
			echo '<button type="button" class="rw2p-cat-move rw2p-cat-move-down" title="' . esc_attr__( 'Move down', 'royal-woo2pdf' ) . '" aria-label="' . esc_attr__( 'Move down', 'royal-woo2pdf' ) . '"' . disabled( $is_last, true, false ) . '><span class="dashicons dashicons-arrow-down-alt2"></span></button>';
			echo '</span>';
			echo '</div>';
			self::render_category_checklist( $term_id, $selected_ids, $depth + 1, $custom_order );
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Render the Files history tab.
	 *
	 * @param array $files       File entries from RW2P_Storage::list_files().
	 * @param int   $dated_count Count of dated archive files.
	 * @param array $settings    Current settings.
	 * @return void
	 */
	private static function render_files_tab( $files, $dated_count, $settings ) {
		$keep = absint( $settings['keep_dated_files'] );
		?>
		<section class="rw2p-card">
			<div class="rw2p-card-head">
				<h2><span class="dashicons dashicons-portfolio"></span><?php esc_html_e( 'Generated PDF Files', 'royal-woo2pdf' ); ?></h2>
				<p id="rw2p-files-keep-note" data-dated-count="<?php echo esc_attr( absint( $dated_count ) ); ?>">
					<?php echo esc_html( self::get_files_keep_text( $dated_count, $keep ) ); ?>
				</p>
			</div>

			<div id="rw2p-files-list-wrap">
				<?php echo self::get_files_list_html( $files ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Return escaped HTML for the generated PDF files list or empty state.
	 *
	 * @param array $files File entries from RW2P_Storage::list_files().
	 * @return string
	 */
	private static function get_files_list_html( $files ) {
		ob_start();
		if ( empty( $files ) ) :
			?>
			<div class="rw2p-empty-state">
				<span class="dashicons dashicons-media-document"></span>
				<h3><?php esc_html_e( 'No catalogs generated yet', 'royal-woo2pdf' ); ?></h3>
				<p><?php esc_html_e( 'Head over to the Generate tab to build your first PDF catalog.', 'royal-woo2pdf' ); ?></p>
				<a class="rw2p-btn rw2p-btn-primary rw2p-js-tab-link" data-tab-target="generate" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ); ?>">
					<?php esc_html_e( 'Go to Generate', 'royal-woo2pdf' ); ?>
				</a>
			</div>
			<?php
		else :
			?>
			<div class="rw2p-table-wrap">
				<table class="rw2p-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'File Name', 'royal-woo2pdf' ); ?></th>
							<th><?php esc_html_e( 'Generated Date', 'royal-woo2pdf' ); ?></th>
							<th><?php esc_html_e( 'Size', 'royal-woo2pdf' ); ?></th>
							<th class="rw2p-col-actions"><?php esc_html_e( 'Actions', 'royal-woo2pdf' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $files as $file ) : ?>
							<tr class="<?php echo ! empty( $file['is_latest'] ) ? 'rw2p-row-latest' : ''; ?>" data-filename="<?php echo esc_attr( $file['filename'] ); ?>">
								<td>
									<span class="dashicons dashicons-pdf rw2p-pdf-ico"></span>
									<strong><?php echo esc_html( $file['filename'] ); ?></strong>
									<?php if ( ! empty( $file['is_latest'] ) ) : ?>
										<span class="rw2p-badge-perm"><?php esc_html_e( 'PERMANENT', 'royal-woo2pdf' ); ?></span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $file['mtime'] ) ); ?></td>
								<td><?php echo esc_html( size_format( $file['size'], 2 ) ); ?></td>
								<td class="rw2p-col-actions">
									<div class="rw2p-file-actions">
										<a class="rw2p-btn rw2p-btn-sm rw2p-btn-ghost" href="<?php echo esc_url( $file['url'] ); ?>" target="_blank" rel="noopener noreferrer" download="<?php echo esc_attr( $file['filename'] ); ?>">
											<span class="dashicons dashicons-download" aria-hidden="true"></span>
											<span><?php esc_html_e( 'Download', 'royal-woo2pdf' ); ?></span>
										</a>
										<button type="button" class="rw2p-btn rw2p-btn-sm rw2p-btn-ghost rw2p-copy-btn" data-copy="<?php echo esc_attr( $file['url'] ); ?>">
											<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
											<span><?php esc_html_e( 'Copy Link', 'royal-woo2pdf' ); ?></span>
										</button>
										<?php if ( empty( $file['is_latest'] ) ) : ?>
											<button type="button" class="rw2p-btn rw2p-btn-sm rw2p-btn-danger-outline rw2p-delete-file" data-file="<?php echo esc_attr( $file['filename'] ); ?>">
												<span class="dashicons dashicons-trash" aria-hidden="true"></span>
												<span class="rw2p-btn-label"><?php esc_html_e( 'Delete', 'royal-woo2pdf' ); ?></span>
											</button>
										<?php else : ?>
											<span class="rw2p-protected-note">
												<span class="dashicons dashicons-lock" aria-hidden="true"></span>
												<span><?php esc_html_e( 'Protected', 'royal-woo2pdf' ); ?></span>
											</span>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php
		endif;
		return ob_get_clean();
	}

	/**
	 * Render the Help tab.
	 *
	 * @param string $latest_url Permanent latest.pdf URL.
	 * @param array  $settings   Saved plugin settings.
	 * @param array  $last_meta  Last generation metadata.
	 * @return void
	 */
	private static function render_help_tab( $latest_url, $settings = array(), $last_meta = array() ) {
		$primary_color = isset( $settings['primary_color'] ) ? sanitize_hex_color( $settings['primary_color'] ) : '';
		if ( ! $primary_color ) {
			$primary_color = '#14532d';
		}

		$latest_exists = RW2P_Storage::latest_exists();
		$preview_url   = $latest_url;
		$mtime         = $latest_exists ? (int) @filemtime( RW2P_Storage::get_latest_path() ) : 0; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $mtime > 0 ) {
			$preview_url = add_query_arg( 'v', $mtime, $preview_url );
		}

		$date_text = '';
		if ( is_array( $last_meta ) && ! empty( $last_meta['display_date'] ) ) {
			$date_text = $last_meta['display_date'];
		} elseif ( $mtime > 0 ) {
			$date_text = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $mtime );
		} else {
			$date_text = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
		}

		$icon_svg = RW2P_Shortcode::get_icon_svg();
		?>
		<div class="rw2p-help-grid">
			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-shortcode"></span><?php esc_html_e( 'Download Shortcode', 'royal-woo2pdf' ); ?></h2>
				</div>
				<p><?php esc_html_e( 'Add a styled download button anywhere on your site (uses your primary color, zero jQuery):', 'royal-woo2pdf' ); ?></p>
				<div class="rw2p-code-box">
					<code>[royal_woo2pdf_download]</code>
					<button type="button" class="rw2p-btn rw2p-btn-sm rw2p-btn-ghost rw2p-copy-btn" data-copy="[royal_woo2pdf_download]">
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Copy', 'royal-woo2pdf' ); ?></span>
					</button>
				</div>
				<p><?php esc_html_e( 'With custom label, date stamp, and extra CSS class:', 'royal-woo2pdf' ); ?></p>
				<div class="rw2p-code-box">
					<code>[royal_woo2pdf_download text="Get Price List (PDF)" show_date="yes" class="my-btn"]</code>
					<button type="button" class="rw2p-btn rw2p-btn-sm rw2p-btn-ghost rw2p-copy-btn" data-copy='[royal_woo2pdf_download text="Get Price List (PDF)" show_date="yes" class="my-btn"]'>
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Copy', 'royal-woo2pdf' ); ?></span>
					</button>
				</div>
				<ul class="rw2p-help-list">
					<li><strong>text</strong> - <?php esc_html_e( 'Button label (default: Download Catalog (PDF)).', 'royal-woo2pdf' ); ?></li>
					<li><strong>show_date</strong> - <?php esc_html_e( 'Set yes to show "Updated: <date>" under the button.', 'royal-woo2pdf' ); ?></li>
					<li><strong>class</strong> - <?php esc_html_e( 'Optional custom CSS class names.', 'royal-woo2pdf' ); ?></li>
				</ul>
				<div class="rw2p-shortcode-preview">
					<div class="rw2p-shortcode-preview-head">
						<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Button Preview', 'royal-woo2pdf' ); ?></span>
					</div>
					<div class="rw2p-shortcode-preview-grid">
						<div class="rw2p-shortcode-preview-item">
							<span class="rw2p-shortcode-preview-label"><?php esc_html_e( 'Default', 'royal-woo2pdf' ); ?></span>
							<div class="rw2p-download-wrap rw2p-shortcode-preview-wrap" style="--rw2p-primary:<?php echo esc_attr( $primary_color ); ?>;">
								<?php if ( $latest_exists ) : ?>
									<a class="rw2p-download-btn" href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener noreferrer" download="latest.pdf">
										<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span><?php esc_html_e( 'Download Catalog (PDF)', 'royal-woo2pdf' ); ?></span>
									</a>
								<?php else : ?>
									<span class="rw2p-download-btn" role="presentation">
										<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span><?php esc_html_e( 'Download Catalog (PDF)', 'royal-woo2pdf' ); ?></span>
									</span>
								<?php endif; ?>
							</div>
						</div>
						<div class="rw2p-shortcode-preview-item">
							<span class="rw2p-shortcode-preview-label"><?php esc_html_e( 'Custom text & date', 'royal-woo2pdf' ); ?></span>
							<div class="rw2p-download-wrap rw2p-shortcode-preview-wrap" style="--rw2p-primary:<?php echo esc_attr( $primary_color ); ?>;">
								<?php if ( $latest_exists ) : ?>
									<a class="rw2p-download-btn" href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener noreferrer" download="latest.pdf">
										<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span><?php esc_html_e( 'Get Price List (PDF)', 'royal-woo2pdf' ); ?></span>
									</a>
								<?php else : ?>
									<span class="rw2p-download-btn" role="presentation">
										<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span><?php esc_html_e( 'Get Price List (PDF)', 'royal-woo2pdf' ); ?></span>
									</span>
								<?php endif; ?>
								<span class="rw2p-download-date">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: formatted catalog update date */
											__( 'Updated: %s', 'royal-woo2pdf' ),
											$date_text
										)
									);
									?>
								</span>
							</div>
						</div>
					</div>
					<p class="rw2p-shortcode-preview-note">
						<?php
						if ( $latest_exists ) {
							esc_html_e( 'Live preview using your primary color from Settings. Click either button to download latest.pdf.', 'royal-woo2pdf' );
						} else {
							esc_html_e( 'Live preview using your primary color from Settings. Generate your first catalog so visitors can see this button on the frontend.', 'royal-woo2pdf' );
						}
						?>
					</p>
				</div>
			</section>

			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-admin-links"></span><?php esc_html_e( 'Where Files Are Saved', 'royal-woo2pdf' ); ?></h2>
				</div>
				<p><strong><?php esc_html_e( 'Output Folder:', 'royal-woo2pdf' ); ?></strong><br /><code>wp-content/uploads/royal-woo2pdf/</code></p>
				<p><strong><?php esc_html_e( 'Permanent Public URL:', 'royal-woo2pdf' ); ?></strong></p>
				<div class="rw2p-code-box">
					<code><?php echo esc_url( $latest_url ); ?></code>
					<button type="button" class="rw2p-btn rw2p-btn-sm rw2p-btn-ghost rw2p-copy-btn" data-copy="<?php echo esc_attr( $latest_url ); ?>">
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Copy', 'royal-woo2pdf' ); ?></span>
					</button>
				</div>
				<p class="rw2p-muted-small">
					<?php esc_html_e( 'Share this URL on Facebook, WhatsApp, or email. Every time you regenerate the catalog, latest.pdf is replaced atomically while keeping your older dated archives.', 'royal-woo2pdf' ); ?>
				</p>
			</section>
		</div>

		<section class="rw2p-card">
			<div class="rw2p-card-head">
				<h2><span class="dashicons dashicons-editor-help"></span><?php esc_html_e( 'Frequently Asked Questions', 'royal-woo2pdf' ); ?></h2>
			</div>
			<div class="rw2p-faq-list">
				<div>
					<h4><?php esc_html_e( 'Does this plugin support Bengali product names and shop addresses?', 'royal-woo2pdf' ); ?></h4>
					<p><?php esc_html_e( 'Yes. Hind Siliguri (OFL licensed) is bundled directly inside assets/fonts/ and registered with mPDF OpenType shaping so Bengali conjuncts and vowel signs render accurately.', 'royal-woo2pdf' ); ?></p>
				</div>
				<div>
					<h4><?php esc_html_e( 'What happens to a product that belongs to two included categories?', 'royal-woo2pdf' ); ?></h4>
					<p><?php esc_html_e( 'It appears only once, under the first matching category in category order, so your catalog never contains duplicates.', 'royal-woo2pdf' ); ?></p>
				</div>
				<div>
					<h4><?php esc_html_e( 'Are generated PDFs deleted when I uninstall the plugin?', 'royal-woo2pdf' ); ?></h4>
					<p><?php esc_html_e( 'No. Uninstalling removes plugin settings and scheduled cron events, but keeps wp-content/uploads/royal-woo2pdf/ so shared download links keep working.', 'royal-woo2pdf' ); ?></p>
				</div>
				<div>
					<h4><?php esc_html_e( 'Is there any Pro version or license key?', 'royal-woo2pdf' ); ?></h4>
					<p><?php esc_html_e( 'No. Royal Woo2PDF is 100% free and open-source under GPL-2.0-or-later. All updates come directly from GitHub Releases.', 'royal-woo2pdf' ); ?></p>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Render the Changelog & Updates tab.
	 *
	 * @return void
	 */
	private static function render_changelog_tab() {
		$release = get_transient( RW2P_Updater::TRANSIENT_KEY );
		$has_rel = is_array( $release ) && ! empty( $release['version'] );
		?>
		<div class="rw2p-help-grid">
			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-update"></span><?php esc_html_e( 'GitHub Updates', 'royal-woo2pdf' ); ?></h2>
					<p><?php esc_html_e( 'Checks public GitHub Releases at most once every 12 hours. No token, no tracking, and zero data sent.', 'royal-woo2pdf' ); ?></p>
				</div>
				<div class="rw2p-update-summary">
					<div>
						<span class="rw2p-kpi-label"><?php esc_html_e( 'Installed Version', 'royal-woo2pdf' ); ?></span>
						<div class="rw2p-kpi-val"><?php echo esc_html( 'v' . RW2P_VERSION ); ?></div>
					</div>
					<div>
						<span class="rw2p-kpi-label"><?php esc_html_e( 'Repository', 'royal-woo2pdf' ); ?></span>
						<div class="rw2p-kpi-val rw2p-kpi-val-sm">
							<a href="https://github.com/<?php echo esc_attr( RW2P_GITHUB_REPO ); ?>" target="_blank" rel="noopener noreferrer">
								<?php echo esc_html( RW2P_GITHUB_REPO ); ?>
							</a>
						</div>
					</div>
				</div>
				<div class="rw2p-generate-actions">
					<button type="button" id="rw2p-check-update-btn" class="rw2p-btn rw2p-btn-primary">
						<span class="dashicons dashicons-update"></span>
						<span><?php esc_html_e( 'Check for Updates', 'royal-woo2pdf' ); ?></span>
					</button>
					<a class="rw2p-btn rw2p-btn-ghost" href="https://github.com/<?php echo esc_attr( RW2P_GITHUB_REPO ); ?>/releases" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'All Releases', 'royal-woo2pdf' ); ?>
					</a>
				</div>
				<div id="rw2p-update-status" class="rw2p-update-status" hidden></div>
				<?php if ( $has_rel && version_compare( $release['version'], RW2P_VERSION, '>' ) ) : ?>
					<div class="rw2p-update-banner">
						<strong>
							<?php
							printf(
								/* translators: %s: remote version */
								esc_html__( 'Update available: v%s', 'royal-woo2pdf' ),
								esc_html( $release['version'] )
							);
							?>
						</strong>
						<a href="<?php echo esc_url( $release['html_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View Release', 'royal-woo2pdf' ); ?></a>
					</div>
				<?php endif; ?>
			</section>

			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-backup"></span><?php esc_html_e( 'Changelog', 'royal-woo2pdf' ); ?></h2>
				</div>
				<div class="rw2p-changelog-entry">
					<div class="rw2p-changelog-ver">
						<span class="rw2p-badge-perm">v26.12.23</span>
						<span class="rw2p-muted-small">2026-12-23</span>
					</div>
					<ul class="rw2p-help-list">
						<li><?php esc_html_e( 'Initial open-source release of Royal Woo2PDF.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Bundled mPDF with Hind Siliguri font for accurate Bengali shaping.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Four visual templates (Classic Store, Modern Soft, Minimal Clean, Bold Tech) with primary/accent color pickers and one-click presets.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Grid (2/3/4 columns) and Price List layouts on A4 Portrait or Landscape.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Upgraded the PDF cover page to full-bleed A4 Portrait and Landscape vector SVG designs with zero margins and clean header/footer suppression on page 1.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added Cover Page Design dropdown in Settings (Match Catalog Template, Executive Gradient, Diagonal Split, Dark Geometric, Sidebar Editorial, Modern Wave, Minimal Luxury Frame, Bold Spotlight) with live color-aware mini-preview.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Improved Grid product card spacing with table-based badge rows and roomier padding and line-height so badges, titles, descriptions, and prices never crowd each other.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added custom category ordering in Settings with drag-and-drop handles, Up/Down move buttons, and Reset Order, applied in both Include and Exclude modes with fallback to WooCommerce order and name.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added optional PDF category bookmarks (sidebar outline) using native mPDF bookmarks.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added optional Table of Contents page right after the cover page with selectable Classic List or Category Thumbnails style, clickable category links, product counts, and accurate page numbers.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added optional offline vector QR code per product linking directly to the product page (powered by bundled mpdf/qrcode).', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added optional toggle for clickable product links and optional "Order on WhatsApp" links with customizable message template.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added optional NEW badge (configurable day window) and FEATURED badge for products.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added optional Bengali numerals mode for prices, discount percentages, category counts, dates, and PDF page numbers.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added Product Image Size selector (Medium, WooCommerce Thumbnail, Thumbnail, Full) to optimize PDF file size.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Added Preview First Page button on the Generate tab to stream a quick sample PDF without modifying latest.pdf or archives.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Atomic saving to dated archive file plus permanent latest.pdf link.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'WP-Cron scheduled generation, 5-minute debounced product-change regeneration, and auto-cleanup.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Shortcode [royal_woo2pdf_download] with zero jQuery dependency.', 'royal-woo2pdf' ); ?></li>
						<li><?php esc_html_e( 'Built-in GitHub Releases update checker (12-hour transient cache).', 'royal-woo2pdf' ); ?></li>
					</ul>
				</div>
			</section>
		</div>
		<?php
	}

	/**
	 * Render the About Royal Technologies tab.
	 *
	 * @return void
	 */
	private static function render_about_tab() {
		$services = array(
			array(
				'icon'  => 'dashicons-desktop',
				'title' => __( 'Web Design & Development', 'royal-woo2pdf' ),
				'desc'  => __( 'Corporate, business, and WooCommerce websites built for speed, security, and maintainability.', 'royal-woo2pdf' ),
			),
			array(
				'icon'  => 'dashicons-cloud',
				'title' => __( 'Domain & Web Hosting', 'royal-woo2pdf' ),
				'desc'  => __( 'Domain registration and reliable cPanel & CyberPanel hosting solutions for growing businesses.', 'royal-woo2pdf' ),
			),
			array(
				'icon'  => 'dashicons-admin-tools',
				'title' => __( 'Custom Software Development', 'royal-woo2pdf' ),
				'desc'  => __( 'Tailored business software, ERP platforms, and automation workflows for teams across Bangladesh.', 'royal-woo2pdf' ),
			),
			array(
				'icon'  => 'dashicons-email-alt',
				'title' => __( 'Email Hosting & Marketing', 'royal-woo2pdf' ),
				'desc'  => __( 'Business email hosting solutions and campaign support for reliable customer communication.', 'royal-woo2pdf' ),
			),
			array(
				'icon'  => 'dashicons-chart-line',
				'title' => __( 'SEO & Theme Development', 'royal-woo2pdf' ),
				'desc'  => __( 'Search engine optimization and custom theme engineering to improve visibility and UX.', 'royal-woo2pdf' ),
			),
			array(
				'icon'  => 'dashicons-megaphone',
				'title' => __( 'Digital & Facebook Marketing', 'royal-woo2pdf' ),
				'desc'  => __( 'Targeted online marketing strategies that help brands reach customers and grow sales.', 'royal-woo2pdf' ),
			),
			array(
				'icon'  => 'dashicons-networking',
				'title' => __( 'IT Consulting & Networking', 'royal-woo2pdf' ),
				'desc'  => __( 'Office networking setup, computerization guidance, and ongoing IT infrastructure consulting.', 'royal-woo2pdf' ),
			),
			array(
				'icon'  => 'dashicons-sos',
				'title' => __( 'Remote & Telephone Support', 'royal-woo2pdf' ),
				'desc'  => __( 'Responsive technical assistance and digital maintenance during business hours.', 'royal-woo2pdf' ),
			),
		);

		$software_products = array(
			__( 'Doctor RX (Healthcare Management)', 'royal-woo2pdf' ),
			__( 'EduPark (School Management System)', 'royal-woo2pdf' ),
			__( 'Biz Suite Starter', 'royal-woo2pdf' ),
			__( 'Tailoring ERP', 'royal-woo2pdf' ),
			__( 'Feed Mill ERP', 'royal-woo2pdf' ),
			__( 'Agency ERP', 'royal-woo2pdf' ),
			__( 'Legal ERP', 'royal-woo2pdf' ),
			__( 'Royal Inventory', 'royal-woo2pdf' ),
			__( 'Royal Security', 'royal-woo2pdf' ),
			__( 'Hostel & Mess Management Software', 'royal-woo2pdf' ),
		);
		?>
		<section class="rw2p-card rw2p-about-hero">
			<div class="rw2p-about-hero-inner">
				<div class="rw2p-about-brand">
					<span class="rw2p-about-badge"><?php esc_html_e( 'Developed by', 'royal-woo2pdf' ); ?></span>
					<h2><?php esc_html_e( 'Royal Technologies', 'royal-woo2pdf' ); ?></h2>
					<p>
						<?php esc_html_e( 'Royal Technologies is a comprehensive system integration and IT company in Bangladesh specializing in computerization, web solutions, custom software development, hosting, digital maintenance, and technical support.', 'royal-woo2pdf' ); ?>
					</p>
					<div class="rw2p-generate-actions">
						<a class="rw2p-btn rw2p-btn-primary" href="https://www.royaltechbd.com/" target="_blank" rel="noopener noreferrer">
							<span class="dashicons dashicons-admin-site-alt3"></span>
							<span><?php esc_html_e( 'Visit royaltechbd.com', 'royal-woo2pdf' ); ?></span>
						</a>
						<a class="rw2p-btn rw2p-btn-ghost" href="https://github.com/<?php echo esc_attr( RW2P_GITHUB_REPO ); ?>" target="_blank" rel="noopener noreferrer">
							<span class="dashicons dashicons-external"></span>
							<span><?php esc_html_e( 'GitHub Repository', 'royal-woo2pdf' ); ?></span>
						</a>
					</div>
				</div>
				<div class="rw2p-about-plugin-note">
					<span class="rw2p-kpi-label"><?php esc_html_e( 'About This Plugin', 'royal-woo2pdf' ); ?></span>
					<h3><?php esc_html_e( 'Royal Woo2PDF', 'royal-woo2pdf' ); ?></h3>
					<p>
						<?php
						printf(
							/* translators: %s: plugin version */
							esc_html__( 'Version v%s - 100%% free and open-source under GPL-2.0-or-later. No license key, no locked features, no tracking, and no external PDF API.', 'royal-woo2pdf' ),
							esc_html( RW2P_VERSION )
						);
						?>
					</p>
					<p class="rw2p-about-note-action">
						<a class="rw2p-btn rw2p-btn-ghost rw2p-js-tab-link" data-tab-target="changelog" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=changelog' ) ); ?>">
							<span class="dashicons dashicons-backup"></span>
							<span><?php esc_html_e( 'View Changelog', 'royal-woo2pdf' ); ?></span>
						</a>
					</p>
				</div>
			</div>
		</section>

		<?php
		$plugin_highlights = array(
			__( 'Bengali Typography (Hind Siliguri)', 'royal-woo2pdf' ),
			__( '4 Visual Templates & Color Presets', 'royal-woo2pdf' ),
			__( 'Custom Drag-and-Drop Category Order', 'royal-woo2pdf' ),
			__( 'PDF Category Bookmarks (Optional)', 'royal-woo2pdf' ),
			__( 'Table of Contents: List & Thumbnails (Optional)', 'royal-woo2pdf' ),
			__( 'Product QR Codes (Offline Vector, Optional)', 'royal-woo2pdf' ),
			__( 'Clickable Product Links (Optional)', 'royal-woo2pdf' ),
			__( 'Order on WhatsApp Link (Optional)', 'royal-woo2pdf' ),
			__( 'NEW & FEATURED Badges (Optional)', 'royal-woo2pdf' ),
			__( 'Bengali Numerals Mode (Optional)', 'royal-woo2pdf' ),
			__( 'Preview First Page Button', 'royal-woo2pdf' ),
			__( 'Image Size Selector (WhatsApp-friendly PDF)', 'royal-woo2pdf' ),
			__( 'Atomic latest.pdf & Dated Archives', 'royal-woo2pdf' ),
			__( 'WP-Cron Auto-Generation & Cleanup', 'royal-woo2pdf' ),
		);
		?>
		<section class="rw2p-card">
			<div class="rw2p-card-head">
				<h2><span class="dashicons dashicons-star-filled"></span><?php esc_html_e( 'Royal Woo2PDF Highlights', 'royal-woo2pdf' ); ?></h2>
				<p><?php esc_html_e( 'Core capabilities and optional modern features included in the current release.', 'royal-woo2pdf' ); ?></p>
			</div>
			<div class="rw2p-about-products">
				<?php foreach ( $plugin_highlights as $highlight ) : ?>
					<span class="rw2p-product-pill"><?php echo esc_html( $highlight ); ?></span>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="rw2p-card">
			<div class="rw2p-card-head">
				<h2><span class="dashicons dashicons-portfolio"></span><?php esc_html_e( 'Core Services', 'royal-woo2pdf' ); ?></h2>
				<p><?php esc_html_e( 'IT solutions and digital services offered by Royal Technologies.', 'royal-woo2pdf' ); ?></p>
			</div>
			<div class="rw2p-about-services">
				<?php foreach ( $services as $service ) : ?>
					<div class="rw2p-service-item">
						<span class="rw2p-service-icon"><span class="dashicons <?php echo esc_attr( $service['icon'] ); ?>"></span></span>
						<div>
							<h3><?php echo esc_html( $service['title'] ); ?></h3>
							<p><?php echo esc_html( $service['desc'] ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<div class="rw2p-help-grid">
			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-products"></span><?php esc_html_e( 'Software Products', 'royal-woo2pdf' ); ?></h2>
					<p><?php esc_html_e( 'Standard enterprise software solutions developed by Royal Technologies.', 'royal-woo2pdf' ); ?></p>
				</div>
				<div class="rw2p-about-products">
					<?php foreach ( $software_products as $product_name ) : ?>
						<span class="rw2p-product-pill"><?php echo esc_html( $product_name ); ?></span>
					<?php endforeach; ?>
				</div>
			</section>

			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-location-alt"></span><?php esc_html_e( 'Contact Information', 'royal-woo2pdf' ); ?></h2>
					<p><?php esc_html_e( 'Get in touch with Royal Technologies for support or custom development.', 'royal-woo2pdf' ); ?></p>
				</div>
				<ul class="rw2p-contact-list">
					<li>
						<span class="dashicons dashicons-location"></span>
						<div>
							<strong><?php esc_html_e( 'Address', 'royal-woo2pdf' ); ?></strong>
							<span><?php esc_html_e( 'Royal House, D-408, Housing Estate, Kushtia - 7000, Bangladesh', 'royal-woo2pdf' ); ?></span>
						</div>
					</li>
					<li>
						<span class="dashicons dashicons-phone"></span>
						<div>
							<strong><?php esc_html_e( 'Phone / WhatsApp', 'royal-woo2pdf' ); ?></strong>
							<a href="tel:+8801552333272">+880 1552 333272</a>
						</div>
					</li>
					<li>
						<span class="dashicons dashicons-email"></span>
						<div>
							<strong><?php esc_html_e( 'Email', 'royal-woo2pdf' ); ?></strong>
							<a href="mailto:info@royaltechbd.com">info@royaltechbd.com</a>
						</div>
					</li>
					<li>
						<span class="dashicons dashicons-clock"></span>
						<div>
							<strong><?php esc_html_e( 'Office Hours', 'royal-woo2pdf' ); ?></strong>
							<span><?php esc_html_e( 'Saturday to Thursday, 10:00 AM to 6:00 PM', 'royal-woo2pdf' ); ?></span>
						</div>
					</li>
					<li>
						<span class="dashicons dashicons-admin-site"></span>
						<div>
							<strong><?php esc_html_e( 'Website', 'royal-woo2pdf' ); ?></strong>
							<a href="https://www.royaltechbd.com/" target="_blank" rel="noopener noreferrer">https://www.royaltechbd.com/</a>
						</div>
					</li>
				</ul>
			</section>
		</div>
		<?php
	}

	/**
	 * AJAX handler: generate catalog PDF.
	 *
	 * @return void
	 */
	public static function ajax_generate() {
		check_ajax_referer( 'rw2p_admin_nonce', 'nonce' );

		if ( ! current_user_can( rw2p_get_admin_capability() ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'royal-woo2pdf' ) ),
				403
			);
		}

		$result = RW2P_Generator::generate( null, 'manual' );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				500
			);
		}

		$files       = RW2P_Storage::list_files();
		$dated_count = 0;
		foreach ( $files as $f ) {
			if ( empty( $f['is_latest'] ) ) {
				$dated_count++;
			}
		}
		$settings = RW2P_Settings::get_all();

		$result['files_count'] = count( $files );
		$result['dated_count'] = $dated_count;
		$result['files_html']  = self::get_files_list_html( $files );
		$result['keep_text']   = self::get_files_keep_text( $dated_count, absint( $settings['keep_dated_files'] ) );

		wp_send_json_success( $result );
	}

	/**
	 * AJAX handler: stream a lightweight first-page preview PDF inline.
	 *
	 * Does not modify latest.pdf, dated archives, or last generation metadata.
	 *
	 * @return void
	 */
	public static function ajax_preview_pdf() {
		check_ajax_referer( 'rw2p_admin_nonce', 'nonce' );

		if ( ! current_user_can( rw2p_get_admin_capability() ) ) {
			wp_die( esc_html__( 'Permission denied.', 'royal-woo2pdf' ), esc_html__( 'Forbidden', 'royal-woo2pdf' ), array( 'response' => 403 ) );
		}

		$result = RW2P_Generator::preview();
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), esc_html__( 'Preview Failed', 'royal-woo2pdf' ), array( 'response' => 500 ) );
		}

		$pdf_binary = isset( $result['pdf_binary'] ) ? $result['pdf_binary'] : '';
		if ( '' === $pdf_binary || 0 !== strpos( $pdf_binary, '%PDF-' ) ) {
			wp_die( esc_html__( 'Could not generate a valid preview PDF.', 'royal-woo2pdf' ), esc_html__( 'Preview Failed', 'royal-woo2pdf' ), array( 'response' => 500 ) );
		}

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="royal-woo2pdf-preview.pdf"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . strlen( $pdf_binary ) );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $pdf_binary;
		exit;
	}

	/**
	 * AJAX handler: save plugin settings without full page reload.
	 *
	 * @return void
	 */
	public static function ajax_save_settings() {
		check_ajax_referer( 'rw2p_admin_nonce', 'nonce' );

		if ( ! current_user_can( rw2p_get_admin_capability() ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'royal-woo2pdf' ) ),
				403
			);
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw = isset( $_POST[ RW2P_OPTION_KEY ] ) && is_array( $_POST[ RW2P_OPTION_KEY ] ) ? wp_unslash( $_POST[ RW2P_OPTION_KEY ] ) : array();

		if ( has_filter( 'sanitize_option_' . RW2P_OPTION_KEY ) ) {
			update_option( RW2P_OPTION_KEY, $raw );
		} else {
			update_option( RW2P_OPTION_KEY, RW2P_Settings::sanitize( $raw ) );
		}

		$settings    = RW2P_Settings::get_all();
		$files       = RW2P_Storage::list_files();
		$dated_count = 0;
		foreach ( $files as $f ) {
			if ( empty( $f['is_latest'] ) ) {
				$dated_count++;
			}
		}

		wp_send_json_success(
			array(
				'message'   => __( 'Your catalog settings have been updated.', 'royal-woo2pdf' ),
				'summary'   => self::build_summary_data( $settings, rw2p_is_woocommerce_active() ),
				'keep_text' => self::get_files_keep_text( $dated_count, absint( $settings['keep_dated_files'] ) ),
			)
		);
	}

	/**
	 * AJAX handler: delete a dated catalog file.
	 *
	 * @return void
	 */
	public static function ajax_delete_file() {
		check_ajax_referer( 'rw2p_admin_nonce', 'nonce' );

		if ( ! current_user_can( rw2p_get_admin_capability() ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'royal-woo2pdf' ) ),
				403
			);
		}

		$filename = isset( $_POST['filename'] ) ? sanitize_text_field( wp_unslash( $_POST['filename'] ) ) : '';
		$result   = RW2P_Storage::delete_dated_file( $filename );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		$files       = RW2P_Storage::list_files();
		$dated_count = 0;
		foreach ( $files as $f ) {
			if ( empty( $f['is_latest'] ) ) {
				$dated_count++;
			}
		}
		$settings = RW2P_Settings::get_all();

		wp_send_json_success(
			array(
				'message'     => __( 'Catalog file deleted.', 'royal-woo2pdf' ),
				'filename'    => $filename,
				'files_count' => count( $files ),
				'dated_count' => $dated_count,
				'keep_text'   => self::get_files_keep_text( $dated_count, absint( $settings['keep_dated_files'] ) ),
				'files_html'  => empty( $files ) ? self::get_files_list_html( $files ) : '',
			)
		);
	}

	/**
	 * AJAX handler: manually check GitHub Releases for updates.
	 *
	 * @return void
	 */
	public static function ajax_check_update() {
		check_ajax_referer( 'rw2p_admin_nonce', 'nonce' );

		if ( ! current_user_can( rw2p_get_admin_capability() ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'royal-woo2pdf' ) ),
				403
			);
		}

		$release = RW2P_Updater::get_latest_release( true );
		delete_site_transient( 'update_plugins' );
		if ( ! $release ) {
			wp_send_json_success(
				array(
					'status'  => 'unreachable',
					'version' => RW2P_VERSION,
				)
			);
		}

		$has_update = version_compare( $release['version'], RW2P_VERSION, '>' );
		wp_send_json_success(
			array(
				'status'     => $has_update ? 'update' : 'latest',
				'version'    => $release['version'],
				'html_url'   => $release['html_url'],
				'has_update' => $has_update,
			)
		);
	}
}
