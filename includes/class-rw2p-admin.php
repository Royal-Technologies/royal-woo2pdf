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
			'rw2p-admin',
			RW2P_PLUGIN_URL . 'assets/css/admin.css',
			array( 'wp-color-picker' ),
			RW2P_VERSION
		);

		wp_enqueue_script(
			'rw2p-admin',
			RW2P_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			RW2P_VERSION,
			true
		);

		wp_localize_script(
			'rw2p-admin',
			'rw2pAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'rw2p_admin_nonce' ),
				'i18n'    => array(
					'generating'      => __( 'Generating your PDF catalog... Please wait.', 'royal-woo2pdf' ),
					'generateDone'    => __( 'Catalog generated successfully!', 'royal-woo2pdf' ),
					'generateFailed'  => __( 'Generation failed. Please try again.', 'royal-woo2pdf' ),
					'copied'          => __( 'Copied!', 'royal-woo2pdf' ),
					'copyFail'        => __( 'Could not copy automatically. Please select and copy manually.', 'royal-woo2pdf' ),
					'confirmDelete'   => __( 'Delete this dated catalog PDF? latest.pdf will not be affected.', 'royal-woo2pdf' ),
					'deleting'        => __( 'Deleting...', 'royal-woo2pdf' ),
					'deleteFailed'    => __( 'Could not delete the file.', 'royal-woo2pdf' ),
					'chooseLogo'      => __( 'Select Shop Logo', 'royal-woo2pdf' ),
					'useLogo'         => __( 'Use This Logo', 'royal-woo2pdf' ),
					'checkingUpdate'  => __( 'Checking GitHub Releases...', 'royal-woo2pdf' ),
					'upToDate'        => __( 'You are running the latest version.', 'royal-woo2pdf' ),
					'updateAvailable' => __( 'A new version is available:', 'royal-woo2pdf' ),
					'checkFailed'     => __( 'Could not reach GitHub right now. Please try again later.', 'royal-woo2pdf' ),
					'download'        => __( 'Download', 'royal-woo2pdf' ),
					'copyLink'        => __( 'Copy Link', 'royal-woo2pdf' ),
					'productsLabel'   => __( 'Products', 'royal-woo2pdf' ),
					'pagesLabel'      => __( 'Pages', 'royal-woo2pdf' ),
					'sizeLabel'       => __( 'File Size', 'royal-woo2pdf' ),
					'timeLabel'       => __( 'Time', 'royal-woo2pdf' ),
					'latestFile'      => __( 'Permanent Link (latest.pdf)', 'royal-woo2pdf' ),
					'datedFile'       => __( 'Dated Archive File', 'royal-woo2pdf' ),
					'seconds'         => __( 's', 'royal-woo2pdf' ),
					'viewRelease'     => __( 'View Release on GitHub', 'royal-woo2pdf' ),
				),
			)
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
		$allowed = array( 'generate', 'settings', 'files', 'help', 'changelog' );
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

		$tab_themes = array(
			'generate'  => 'rw2p-theme-emerald',
			'settings'  => 'rw2p-theme-royal',
			'files'     => 'rw2p-theme-ocean',
			'help'      => 'rw2p-theme-violet',
			'changelog' => 'rw2p-theme-dark',
		);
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
							<span class="dashicons dashicons-media-document"></span>
						</div>
						<div>
							<div class="rw2p-header-title-row">
								<h1><?php esc_html_e( 'Royal Woo2PDF', 'royal-woo2pdf' ); ?></h1>
								<a class="rw2p-ver-pill" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=changelog' ) ); ?>">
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
			<nav class="rw2p-tabs" aria-label="<?php esc_attr_e( 'Royal Woo2PDF navigation', 'royal-woo2pdf' ); ?>">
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
				);

				foreach ( $tabs as $slug => $info ) {
					$url   = admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=' . $slug );
					$class = ( $active_tab === $slug ) ? 'rw2p-tab rw2p-tab-active' : 'rw2p-tab';
					printf(
						'<a class="%1$s" href="%2$s"><span class="dashicons %3$s"></span><span>%4$s</span></a>',
						esc_attr( $class ),
						esc_url( $url ),
						esc_attr( $info['icon'] ),
						esc_html( $info['label'] )
					);
				}
				?>
			</nav>

			<div class="rw2p-tab-body">
				<?php
				if ( 'settings' === $active_tab ) {
					self::render_settings_tab( $settings );
				} elseif ( 'files' === $active_tab ) {
					self::render_files_tab( $files, $dated_count, $settings );
				} elseif ( 'help' === $active_tab ) {
					self::render_help_tab( $latest_url );
				} elseif ( 'changelog' === $active_tab ) {
					self::render_changelog_tab();
				} else {
					self::render_generate_tab( $settings, $wc_active, $last_meta, $latest_url );
				}
				?>
			</div>
		</div>
		<?php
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
		$has_latest    = RW2P_Storage::latest_exists();
		$next_runs     = RW2P_Cron::get_next_runs();
		?>
		<div class="rw2p-kpi-grid">
			<div class="rw2p-kpi-card">
				<span class="rw2p-kpi-icon rw2p-kpi-emerald"><span class="dashicons dashicons-products"></span></span>
				<div>
					<div class="rw2p-kpi-label"><?php esc_html_e( 'Products Included', 'royal-woo2pdf' ); ?></div>
					<div class="rw2p-kpi-val"><?php echo esc_html( number_format_i18n( $product_count ) ); ?></div>
				</div>
			</div>
			<div class="rw2p-kpi-card">
				<span class="rw2p-kpi-icon rw2p-kpi-royal"><span class="dashicons dashicons-category"></span></span>
				<div>
					<div class="rw2p-kpi-label"><?php esc_html_e( 'Category Mode', 'royal-woo2pdf' ); ?></div>
					<div class="rw2p-kpi-val rw2p-kpi-val-sm"><?php echo esc_html( $cat_mode_text ); ?></div>
				</div>
			</div>
			<div class="rw2p-kpi-card">
				<span class="rw2p-kpi-icon rw2p-kpi-violet"><span class="dashicons dashicons-art"></span></span>
				<div>
					<div class="rw2p-kpi-label"><?php esc_html_e( 'Template & Layout', 'royal-woo2pdf' ); ?></div>
					<div class="rw2p-kpi-val rw2p-kpi-val-sm"><?php echo esc_html( $tpl_label . ' / ' . $layout_label ); ?></div>
				</div>
			</div>
			<div class="rw2p-kpi-card">
				<span class="rw2p-kpi-icon rw2p-kpi-ocean"><span class="dashicons dashicons-media-default"></span></span>
				<div>
					<div class="rw2p-kpi-label"><?php esc_html_e( 'Paper & Colors', 'royal-woo2pdf' ); ?></div>
					<div class="rw2p-kpi-val rw2p-kpi-val-sm rw2p-swatch-inline">
						<span><?php echo esc_html( $paper_label ); ?></span>
						<span class="rw2p-mini-dot" style="background:<?php echo esc_attr( $settings['primary_color'] ); ?>" title="<?php esc_attr_e( 'Primary Color', 'royal-woo2pdf' ); ?>"></span>
						<span class="rw2p-mini-dot" style="background:<?php echo esc_attr( $settings['accent_color'] ); ?>" title="<?php esc_attr_e( 'Accent Color', 'royal-woo2pdf' ); ?>"></span>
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
					<a class="rw2p-btn rw2p-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=settings' ) ); ?>">
						<span class="dashicons dashicons-admin-appearance"></span>
						<?php esc_html_e( 'Customize Template & Colors', 'royal-woo2pdf' ); ?>
					</a>
				</div>
				<?php if ( ! empty( $next_runs['scheduled'] ) ) : ?>
					<p class="rw2p-cron-hint">
						<span class="dashicons dashicons-clock"></span>
						<?php
						printf(
							/* translators: %s: next scheduled run date/time */
							esc_html__( 'Next auto-generation: %s', 'royal-woo2pdf' ),
							esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next_runs['scheduled'] ) )
						);
						?>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $next_runs['debounced'] ) ) : ?>
					<p class="rw2p-cron-hint">
						<span class="dashicons dashicons-update"></span>
						<?php
						printf(
							/* translators: %s: next debounced run date/time */
							esc_html__( 'Pending regeneration after product changes: %s', 'royal-woo2pdf' ),
							esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next_runs['debounced'] ) )
						);
						?>
					</p>
				<?php endif; ?>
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
						<?php esc_html_e( 'Download latest.pdf', 'royal-woo2pdf' ); ?>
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
								<button type="button" id="rw2p-logo-select" class="button"><?php esc_html_e( 'Select Logo', 'royal-woo2pdf' ); ?></button>
								<button type="button" id="rw2p-logo-remove" class="button-link-delete" <?php echo $logo_url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'royal-woo2pdf' ); ?></button>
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
						<input type="text" id="rw2p_whatsapp" name="rw2p_settings[whatsapp]" value="<?php echo esc_attr( $settings['whatsapp'] ); ?>" class="regular-text" />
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

				<div class="rw2p-form-group">
					<div class="rw2p-cat-toolbar">
						<strong><?php esc_html_e( 'Product Categories', 'royal-woo2pdf' ); ?></strong>
						<span>
							<button type="button" class="button-link" id="rw2p-cat-all"><?php esc_html_e( 'Select All', 'royal-woo2pdf' ); ?></button>
							|
							<button type="button" class="button-link" id="rw2p-cat-none"><?php esc_html_e( 'Clear All', 'royal-woo2pdf' ); ?></button>
						</span>
					</div>
					<div class="rw2p-cat-box">
						<?php self::render_category_checklist( 0, $settings['selected_categories'], 0 ); ?>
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
						<span><?php esc_html_e( 'Short description (Grid)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_short_desc_list]" value="1" <?php checked( $settings['show_short_desc_list'], 1 ); ?> />
						<span><?php esc_html_e( 'Short description (Price List)', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_stock_status]" value="1" <?php checked( $settings['show_stock_status'], 1 ); ?> />
						<span><?php esc_html_e( 'Stock status', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_sale_price]" value="1" <?php checked( $settings['show_sale_price'], 1 ); ?> />
						<span><?php esc_html_e( 'Sale price with regular price struck through', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_discount_badge]" value="1" <?php checked( $settings['show_discount_badge'], 1 ); ?> />
						<span><?php esc_html_e( 'Discount percentage badge', 'royal-woo2pdf' ); ?></span>
					</label>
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

				<div class="rw2p-check-grid">
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_cover_page]" value="1" <?php checked( $settings['show_cover_page'], 1 ); ?> />
						<span><?php esc_html_e( 'Include cover page', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[category_page_break]" value="1" <?php checked( $settings['category_page_break'], 1 ); ?> />
						<span><?php esc_html_e( 'Start a new page for each category', 'royal-woo2pdf' ); ?></span>
					</label>
					<label class="rw2p-toggle">
						<input type="checkbox" name="rw2p_settings[show_generated_date]" value="1" <?php checked( $settings['show_generated_date'], 1 ); ?> />
						<span><?php esc_html_e( 'Show generated date in header/footer', 'royal-woo2pdf' ); ?></span>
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
				<button type="submit" class="rw2p-btn rw2p-btn-primary rw2p-btn-lg">
					<span class="dashicons dashicons-yes"></span>
					<?php esc_html_e( 'Save Settings', 'royal-woo2pdf' ); ?>
				</button>
			</div>
		</form>
		<?php
	}

	/**
	 * Render hierarchical checkbox list for product categories.
	 *
	 * @param int   $parent   Parent term ID.
	 * @param int[] $selected Selected term IDs.
	 * @param int   $depth    Nesting level.
	 * @return void
	 */
	private static function render_category_checklist( $parent, $selected, $depth ) {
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

		echo '<ul class="rw2p-cat-list rw2p-cat-depth-' . esc_attr( min( 5, $depth ) ) . '">';
		foreach ( $terms as $term ) {
			$checked = in_array( (int) $term->term_id, array_map( 'absint', (array) $selected ), true );
			echo '<li>';
			echo '<label>';
			echo '<input type="checkbox" class="rw2p-cat-cb" name="rw2p_settings[selected_categories][]" value="' . esc_attr( $term->term_id ) . '" ' . checked( $checked, true, false ) . ' /> ';
			echo '<span class="rw2p-cat-name">' . esc_html( $term->name ) . '</span> ';
			echo '<span class="rw2p-cat-badge">' . esc_html( $term->count ) . '</span>';
			echo '</label>';
			self::render_category_checklist( $term->term_id, $selected, $depth + 1 );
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
				<p>
					<?php
					if ( $keep > 0 ) {
						printf(
							/* translators: 1: dated count, 2: keep limit */
							esc_html__( 'Showing %1$d dated archive(s). Auto-cleanup keeps the newest %2$d dated file(s). latest.pdf is never deleted.', 'royal-woo2pdf' ),
							absint( $dated_count ),
							absint( $keep )
						);
					} else {
						esc_html_e( 'Auto-cleanup is disabled (keeping all dated files). latest.pdf is never deleted.', 'royal-woo2pdf' );
					}
					?>
				</p>
			</div>

			<?php if ( empty( $files ) ) : ?>
				<div class="rw2p-empty-state">
					<span class="dashicons dashicons-media-document"></span>
					<h3><?php esc_html_e( 'No catalogs generated yet', 'royal-woo2pdf' ); ?></h3>
					<p><?php esc_html_e( 'Head over to the Generate tab to build your first PDF catalog.', 'royal-woo2pdf' ); ?></p>
					<a class="rw2p-btn rw2p-btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ); ?>">
						<?php esc_html_e( 'Go to Generate', 'royal-woo2pdf' ); ?>
					</a>
				</div>
			<?php else : ?>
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
										<a class="button button-small" href="<?php echo esc_url( $file['url'] ); ?>" target="_blank" rel="noopener noreferrer" download="<?php echo esc_attr( $file['filename'] ); ?>">
											<?php esc_html_e( 'Download', 'royal-woo2pdf' ); ?>
										</a>
										<button type="button" class="button button-small rw2p-copy-btn" data-copy="<?php echo esc_attr( $file['url'] ); ?>">
											<?php esc_html_e( 'Copy Link', 'royal-woo2pdf' ); ?>
										</button>
										<?php if ( empty( $file['is_latest'] ) ) : ?>
											<button type="button" class="button button-small rw2p-btn-danger-outline rw2p-delete-file" data-file="<?php echo esc_attr( $file['filename'] ); ?>">
												<?php esc_html_e( 'Delete', 'royal-woo2pdf' ); ?>
											</button>
										<?php else : ?>
											<span class="rw2p-protected-note"><?php esc_html_e( 'Protected', 'royal-woo2pdf' ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Render the Help tab.
	 *
	 * @param string $latest_url Permanent latest.pdf URL.
	 * @return void
	 */
	private static function render_help_tab( $latest_url ) {
		?>
		<div class="rw2p-help-grid">
			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-shortcode"></span><?php esc_html_e( 'Download Shortcode', 'royal-woo2pdf' ); ?></h2>
				</div>
				<p><?php esc_html_e( 'Add a styled download button anywhere on your site (uses your primary color, zero jQuery):', 'royal-woo2pdf' ); ?></p>
				<div class="rw2p-code-box">
					<code>[royal_woo2pdf_download]</code>
					<button type="button" class="button button-small rw2p-copy-btn" data-copy="[royal_woo2pdf_download]"><?php esc_html_e( 'Copy', 'royal-woo2pdf' ); ?></button>
				</div>
				<p><?php esc_html_e( 'With custom label, date stamp, and extra CSS class:', 'royal-woo2pdf' ); ?></p>
				<div class="rw2p-code-box">
					<code>[royal_woo2pdf_download text="Get Price List (PDF)" show_date="yes" class="my-btn"]</code>
					<button type="button" class="button button-small rw2p-copy-btn" data-copy='[royal_woo2pdf_download text="Get Price List (PDF)" show_date="yes" class="my-btn"]'><?php esc_html_e( 'Copy', 'royal-woo2pdf' ); ?></button>
				</div>
				<ul class="rw2p-help-list">
					<li><strong>text</strong> - <?php esc_html_e( 'Button label (default: Download Catalog (PDF)).', 'royal-woo2pdf' ); ?></li>
					<li><strong>show_date</strong> - <?php esc_html_e( 'Set yes to show "Updated: <date>" under the button.', 'royal-woo2pdf' ); ?></li>
					<li><strong>class</strong> - <?php esc_html_e( 'Optional custom CSS class names.', 'royal-woo2pdf' ); ?></li>
				</ul>
			</section>

			<section class="rw2p-card">
				<div class="rw2p-card-head">
					<h2><span class="dashicons dashicons-admin-links"></span><?php esc_html_e( 'Where Files Are Saved', 'royal-woo2pdf' ); ?></h2>
				</div>
				<p><strong><?php esc_html_e( 'Output Folder:', 'royal-woo2pdf' ); ?></strong><br /><code>wp-content/uploads/royal-woo2pdf/</code></p>
				<p><strong><?php esc_html_e( 'Permanent Public URL:', 'royal-woo2pdf' ); ?></strong></p>
				<div class="rw2p-code-box">
					<code><?php echo esc_url( $latest_url ); ?></code>
					<button type="button" class="button button-small rw2p-copy-btn" data-copy="<?php echo esc_attr( $latest_url ); ?>"><?php esc_html_e( 'Copy', 'royal-woo2pdf' ); ?></button>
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

		wp_send_json_success( $result );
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

		wp_send_json_success(
			array(
				'message'  => __( 'Catalog file deleted.', 'royal-woo2pdf' ),
				'filename' => $filename,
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
