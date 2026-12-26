<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Rawnaq_Admin_Dashboard {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_menu_page' ], 9 );
        add_action( 'admin_menu', [ $this, 'prioritize_dashboard_submenu' ], 999 );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
        add_action( 'wp_ajax_rawnaq_save_modules', [ $this, 'save_modules_via_ajax' ] );
        add_action( 'wp_ajax_rawnaq_sf_test_mailchimp', [ $this, 'ajax_test_mailchimp' ] );
        add_action( 'wp_ajax_rawnaq_sf_test_email', [ $this, 'ajax_test_email' ] );
        add_action( 'wp_ajax_rawnaq_sf_test_webhook', [ $this, 'ajax_test_webhook' ] );
    }

    public function add_menu_page() {
        add_menu_page(
            esc_html__( 'Rawnaq', 'rawnaq' ),
            esc_html__( 'Rawnaq', 'rawnaq' ),
            'manage_options',
            'rawnaq',
            [ $this, 'render_dashboard' ],
            'dashicons-superhero',
            59
        );

        // Keep Dashboard as first submenu so the top-level "Rawnaq" link
        // opens the settings UI instead of the first CPT (Case Studies).
        add_submenu_page(
            'rawnaq',
            esc_html__( 'Dashboard', 'rawnaq' ),
            esc_html__( 'Dashboard', 'rawnaq' ),
            'manage_options',
            'rawnaq',
            [ $this, 'render_dashboard' ]
        );
    }

    /**
     * Ensure Dashboard stays the first submenu under Rawnaq.
     */
    public function prioritize_dashboard_submenu() {
        global $submenu;
        if ( empty( $submenu['rawnaq'] ) || ! is_array( $submenu['rawnaq'] ) ) {
            return;
        }
        $dash = null;
        $rest = [];
        foreach ( $submenu['rawnaq'] as $item ) {
            if ( isset( $item[2] ) && 'rawnaq' === $item[2] ) {
                $dash = $item;
            } else {
                $rest[] = $item;
            }
        }
        if ( $dash ) {
            // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- intentional reorder of our own admin submenu so Dashboard sits first.
            $submenu['rawnaq'] = array_merge( [ $dash ], $rest );
        }
    }

    public function enqueue_admin_assets( $hook ) {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        $is_rawnaq = (
            'toplevel_page_rawnaq' === $hook ||
            'rawnaq_page_rawnaq' === $hook ||
            ( isset( $_GET['page'] ) && 'rawnaq' === $_GET['page'] ) ||
            ( $screen && in_array( $screen->id, [ 'toplevel_page_rawnaq', 'rawnaq_page_rawnaq', 'rawnaq' ], true ) )
        );

        if ( ! $is_rawnaq ) {
            return;
        }

        $css_file = RAWNAQ_PATH . 'assets/css/admin.css';
        $js_file  = RAWNAQ_PATH . 'assets/js/admin.js';
        $css_ver  = file_exists( $css_file ) ? filemtime( $css_file ) : RAWNAQ_VERSION;
        $js_ver   = file_exists( $js_file ) ? filemtime( $js_file ) : RAWNAQ_VERSION;

        wp_enqueue_style(
            'rawnaq-admin-css',
            rawnaq_asset_url( 'css/admin.css' ),
            [],
            $css_ver
        );

        wp_enqueue_script(
            'rawnaq-admin-js',
            rawnaq_asset_url( 'js/admin.js' ),
            [ 'jquery' ],
            $js_ver,
            true
        );

        wp_localize_script( 'rawnaq-admin-js', 'rawnaq_admin_vars', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'rawnaq_admin_nonce' ),
        ] );
    }

    public function render_dashboard() {
        // Ensure helpers are available for consistent module state.
        if ( ! function_exists( 'rawnaq_get_modules' ) ) {
            require_once RAWNAQ_PATH . 'includes/rawnaq-helpers.php';
        }
        $modules = rawnaq_get_modules();
        $settings = get_option( 'rawnaq_settings', [] );
        if ( ! is_array( $settings ) ) {
            $settings = [];
        }
        $clicks  = function_exists( 'rawnaq_dock_get_clicks' ) ? rawnaq_dock_get_clicks() : [];
        $dock_status_override = function_exists( 'rawnaq_dock_get_status_override' ) ? rawnaq_dock_get_status_override() : 'auto';

        // Check compatibility
        $php_version = phpversion();
        $wp_version  = get_bloginfo( 'version' );
        $elementor_ok     = (bool) did_action( 'elementor/loaded' );
        $elementor_active = $elementor_ok
            ? __( 'Active', 'rawnaq' )
            : __( 'Inactive', 'rawnaq' );
        $clicks_updated = ! empty( $clicks['updated'] ) ? (int) $clicks['updated'] : 0;
        ?>
        <div class="rawnaq-admin-wrap">
            <!-- Header Banner -->
            <header class="rawnaq-header">
                <div class="rawnaq-logo">
                    <span class="logo-mark" aria-hidden="true">R</span>
                    <div>
                        <h1><?php esc_html_e( 'Rawnaq', 'rawnaq' ); ?></h1>
                        <p><?php esc_html_e( 'Performance addons for WordPress builders', 'rawnaq' ); ?></p>
                    </div>
                </div>
                <div class="plugin-badge">v<?php echo esc_html( RAWNAQ_VERSION ); ?></div>
            </header>

            <div class="rawnaq-layout">
                <!-- Navigation Tabs -->
                <aside class="rawnaq-sidebar">
                    <nav class="rawnaq-nav">
                        <a href="#welcome" class="nav-item active" data-tab="welcome">
                            <span class="nav-icon" aria-hidden="true">&#x1F3E0;</span> <?php esc_html_e( 'Dashboard', 'rawnaq' ); ?>
                        </a>
                        <a href="#modules" class="nav-item" data-tab="modules">
                            <span class="nav-icon" aria-hidden="true">&#x9881;</span> <?php esc_html_e( 'Elements Manager', 'rawnaq' ); ?>
                        </a>
                        <a href="#docs" class="nav-item" data-tab="docs">
                            <span class="nav-icon" aria-hidden="true">&#x1F4D6;</span> <?php esc_html_e( 'Documentation', 'rawnaq' ); ?>
                        </a>
                        <a href="#dock-stats" class="nav-item" data-tab="dock-stats">
                            <span class="nav-icon" aria-hidden="true">&#x1F4CA;</span> <?php esc_html_e( 'Dock Stats', 'rawnaq' ); ?>
                        </a>
                        <a href="#system" class="nav-item" data-tab="system">
                            <span class="nav-icon" aria-hidden="true">&#x1F4BB;</span> <?php esc_html_e( 'System Info', 'rawnaq' ); ?>
                        </a>
                    </nav>
                    <div class="sidebar-footer">
                        <p><?php esc_html_e( 'Need help?', 'rawnaq' ); ?></p>
                        <a href="https://github.com/itsmanzur/rawnaq/issues" target="_blank" rel="noopener noreferrer" class="doc-btn"><?php esc_html_e( 'Open Support Ticket', 'rawnaq' ); ?></a>
                    </div>
                </aside>

                <!-- Content Area -->
                <main class="rawnaq-content">
                    <!-- TAB 1: WELCOME -->
                    <div id="tab-welcome" class="tab-panel active">
                        <div class="welcome-banner">
                            <h2><?php esc_html_e( 'Welcome to Rawnaq!', 'rawnaq' ); ?></h2>
                            <p><?php esc_html_e( 'An elite, speed-first modular library. Enable only the elements you need and keep your site running at lightning speeds.', 'rawnaq' ); ?></p>
                        </div>

                        <div class="grid-2">
                            <div class="rawnaq-card">
                                <h3><?php esc_html_e( 'Quick Start', 'rawnaq' ); ?></h3>
                                <p><?php esc_html_e( 'To use our widgets, search for any active element in Elementor or Gutenberg: Hub Diagram, 3D Tilt Card, Scroll Sync Timeline, Floating Dock, Flow Chart, Scroll Progress + TOC, Bento Grid, Scroll Story Chapters, Smart Form, or Case-Study Grid.', 'rawnaq' ); ?></p>
                                <a href="#modules" class="btn btn-primary trigger-tab-change" data-target="modules"><?php esc_html_e( 'Manage Elements', 'rawnaq' ); ?></a>
                            </div>
                            <div class="rawnaq-card">
                                <h3><?php esc_html_e( 'Speed First Principle', 'rawnaq' ); ?></h3>
                                <p><?php esc_html_e( 'We do not load external libraries, frameworks, or jQuery on the frontend for our elements. Everything is written in clean vanilla code, loading dynamically only where used.', 'rawnaq' ); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: MODULES MANAGER -->
                    <div id="tab-modules" class="tab-panel">
                        <?php
                        $is_pro_active = (bool) apply_filters( 'rawnaq_pro_active', false );
                        $category_map = [
                            // Free Core
                            'hub-diagram'                => 'layout',
                            'tilt-card'                  => 'layout',
                            'scroll-timeline'            => 'layout',
                            'floating-dock'              => 'interactions',
                            'flow-chart'                 => 'layout',
                            'scroll-progress-toc'        => 'layout',
                            'bento-grid'                 => 'layout',
                            'scroll-story'               => 'layout',
                            'smart-form'                 => 'interactions',
                            'case-study-grid'            => 'showcase',
                            'material-calc'              => 'estimation',
                            'before-after'               => 'showcase',

                            // Pro Extensions
                            'widget-actions'             => 'interactions',
                            'services-pricing'           => 'estimation',
                            'spatial-slider'             => 'spatial',
                            'moodboard-builder'          => 'spatial',
                            'project-pinboard'           => 'showcase',
                            'roi-calculator'             => 'estimation',
                            'spatial-3d'                 => 'spatial',
                            'milestone-tracker'          => 'showcase',
                            'floorplan-navigator'        => 'spatial',
                            'global-project-map'         => 'showcase',
                            'boq-estimator'              => 'estimation',
                            'team-radar'                 => 'showcase',
                            'scope-matrix'               => 'estimation',
                            'eco-audit'                  => 'estimation',
                            'audio-testimonial'          => 'showcase',
                            'timeline-budget-simulator'  => 'estimation',
                            'sunlight-simulator'         => 'spatial',
                            'building-stacker'           => 'spatial',
                            'material-restyler'          => 'spatial',
                            'timelapse-scrubber'         => 'showcase',
                            'sustainability-scorecard'   => 'estimation',
                            'acoustic-visualizer'        => 'spatial',
                        ];

                        $module_defs = [
                            [
                                'key'         => 'hub-diagram',
                                'badge'       => __( 'Diagram', 'rawnaq' ),
                                'tone'        => 'tone-diagram',
                                'title'       => __( 'Hub Diagram', 'rawnaq' ),
                                'desc'        => __( 'Interactive radial workflow chart with spokes and glow particle flow.', 'rawnaq' ),
                                'icon'        => 'hub',
                            ],
                            [
                                'key'         => 'tilt-card',
                                'badge'       => __( 'Visuals', 'rawnaq' ),
                                'tone'        => 'tone-visuals',
                                'title'       => __( '3D Tilt Card', 'rawnaq' ),
                                'desc'        => __( 'Perspective mouse-tilt cards with glare, overlay, and parallax depth.', 'rawnaq' ),
                                'icon'        => 'tilt',
                            ],
                            [
                                'key'         => 'scroll-timeline',
                                'badge'       => __( 'Layouts', 'rawnaq' ),
                                'tone'        => 'tone-layouts',
                                'title'       => __( 'Scroll Sync Timeline', 'rawnaq' ),
                                'desc'        => __( 'Vertical milestone timeline with a scroll-driven progress line.', 'rawnaq' ),
                                'icon'        => 'timeline',
                            ],
                            [
                                'key'         => 'floating-dock',
                                'badge'       => __( 'Navigation', 'rawnaq' ),
                                'tone'        => 'tone-nav',
                                'title'       => __( 'Floating Dock Menu', 'rawnaq' ),
                                'desc'        => __( 'macOS-style floating dock with proximity magnification and badges.', 'rawnaq' ),
                                'icon'        => 'dock',
                            ],
                            [
                                'key'         => 'flow-chart',
                                'badge'       => __( 'Diagram', 'rawnaq' ),
                                'tone'        => 'tone-diagram',
                                'title'       => __( 'Flow Chart', 'rawnaq' ),
                                'desc'        => __( 'Org tree and process flow diagrams with animated connectors.', 'rawnaq' ),
                                'icon'        => 'flow',
                            ],
                            [
                                'key'         => 'scroll-progress-toc',
                                'badge'       => __( 'Layouts', 'rawnaq' ),
                                'tone'        => 'tone-layouts',
                                'title'       => __( 'Scroll Progress + TOC', 'rawnaq' ),
                                'desc'        => __( 'Reading progress bar/ring with smart auto-highlighting table of contents.', 'rawnaq' ),
                                'icon'        => 'toc',
                            ],
                            [
                                'key'         => 'bento-grid',
                                'badge'       => __( 'Layouts', 'rawnaq' ),
                                'tone'        => 'tone-layouts',
                                'title'       => __( 'Bento Grid', 'rawnaq' ),
                                'desc'        => __( 'Apple-style asymmetric CSS grid with presets, stats, image & featured cells.', 'rawnaq' ),
                                'icon'        => 'bento',
                            ],
                            [
                                'key'         => 'scroll-story',
                                'badge'       => __( 'Layouts', 'rawnaq' ),
                                'tone'        => 'tone-layouts',
                                'title'       => __( 'Scroll Story Chapters', 'rawnaq' ),
                                'desc'        => __( 'Scrollytelling: pinned media column that swaps as chapter text scrolls into view.', 'rawnaq' ),
                                'icon'        => 'story',
                            ],
                            [
                                'key'         => 'smart-form',
                                'badge'       => __( 'Conversion', 'rawnaq' ),
                                'tone'        => 'tone-nav',
                                'title'       => __( 'Smart Form', 'rawnaq' ),
                                'desc'        => __( 'Lead form with email + WhatsApp redirect (Phase 1), honeypot spam guard, admin logs.', 'rawnaq' ),
                                'icon'        => 'form',
                            ],
                            [
                                'key'         => 'case-study-grid',
                                'badge'       => __( 'Portfolio', 'rawnaq' ),
                                'tone'        => 'tone-layouts',
                                'title'       => __( 'Case-Study Grid', 'rawnaq' ),
                                'desc'        => __( 'CPT/manual portfolio with Discuss CTA (Form/Dock) and Story/Timeline highlight sync.', 'rawnaq' ),
                                'icon'        => 'cases',
                            ],
                            [
                                'key'         => 'material-calc',
                                'badge'       => __( 'Construction', 'rawnaq' ),
                                'tone'        => 'tone-nav',
                                'title'       => __( 'Material Quantity Calculator', 'rawnaq' ),
                                'desc'        => __( 'Concrete, bricks, tiles, paint and steel quantities in metric or feet and inches.', 'rawnaq' ),
                                'icon'        => 'calculators',
                            ],
                            [
                                'key'         => 'before-after',
                                'badge'       => __( 'Renovation', 'rawnaq' ),
                                'tone'        => 'tone-hero',
                                'title'       => __( 'Before/After Slider', 'rawnaq' ),
                                'desc'        => __( 'Two pictures of the same place, compared with a handle. Side by side or top and bottom.', 'rawnaq' ),
                                'icon'        => 'comparison',
                            ],
                        ];

                        /**
                         * Filter the cards shown in Elements Manager.
                         */
                        $module_defs = apply_filters( 'rawnaq_module_definitions', $module_defs );
                        $total_modules_count = count( $module_defs );

                        // Calculate counts server-side for instant accurate rendering
                        $count_active = 0;
                        $count_pro    = 0;
                        $count_free   = 0;
                        $cat_counts   = [
                            'spatial'      => 0,
                            'estimation'   => 0,
                            'showcase'     => 0,
                            'interactions' => 0,
                            'layout'       => 0,
                        ];

                        foreach ( $module_defs as $mod_item ) {
                            $m_key   = $mod_item['key'];
                            $m_cat   = isset( $mod_item['category'] ) ? $mod_item['category'] : ( $category_map[ $m_key ] ?? 'layout' );
                            $m_is_pro = ( isset( $mod_item['tone'] ) && 'tone-hero' === $mod_item['tone'] ) || ( isset( $mod_item['badge'] ) && false !== stripos( $mod_item['badge'], 'Pro' ) );
                            $m_is_on  = isset( $modules[ $m_key ] ) && $modules[ $m_key ] === '1';

                            if ( $m_is_on ) {
                                $count_active++;
                            }
                            if ( $m_is_pro ) {
                                $count_pro++;
                            } else {
                                $count_free++;
                            }
                            if ( isset( $cat_counts[ $m_cat ] ) ) {
                                $cat_counts[ $m_cat ]++;
                            } else {
                                $cat_counts[ $m_cat ] = 1;
                            }
                        }
                        ?>

                        <!-- Header Control Bar -->
                        <div class="rawnaq-modules-header-bar">
                            <div class="rawnaq-modules-intro">
                                <div class="modules-kicker-row">
                                    <span class="modules-kicker"><?php esc_html_e( 'Performance & Modular Engine', 'rawnaq' ); ?></span>
                                    <span class="rawnaq-active-pill" id="modules-active-stat" aria-live="polite">
                                        <span class="pulse-dot"></span>
                                        <span id="modules-active-count"><?php echo esc_html( (string) $count_active ); ?></span> / <span id="modules-total-count"><?php echo esc_html( (string) $total_modules_count ); ?></span> <?php esc_html_e( 'Active', 'rawnaq' ); ?>
                                    </span>
                                </div>
                                <h2><?php esc_html_e( 'Elements Manager', 'rawnaq' ); ?></h2>
                                <p class="section-desc"><?php esc_html_e( 'Toggle elements on or off. Disabled modules never enqueue frontend assets to guarantee ultimate site performance.', 'rawnaq' ); ?></p>
                            </div>

                            <div class="rawnaq-modules-toolbar">
                                <div class="rawnaq-modules-search-wrap">
                                    <span class="dashicons dashicons-search rawnaq-search-icon"></span>
                                    <input type="text" id="rawnaq-modules-search" class="rawnaq-modules-search-input" placeholder="<?php esc_attr_e( 'Search elements (3D, ROI, Form, Divi)...', 'rawnaq' ); ?>" autocomplete="off">
                                    <button type="button" id="rawnaq-modules-search-clear" class="rawnaq-search-clear" title="Clear search">&times;</button>
                                </div>
                                <div class="rawnaq-bulk-actions-group">
                                    <button type="button" id="btn-enable-all-modules" class="btn-bulk btn-bulk-enable" title="<?php esc_attr_e( 'Enable all available modules', 'rawnaq' ); ?>">
                                        <span class="dashicons dashicons-yes"></span> <?php esc_html_e( 'Enable All', 'rawnaq' ); ?>
                                    </button>
                                    <button type="button" id="btn-disable-all-modules" class="btn-bulk btn-bulk-disable" title="<?php esc_attr_e( 'Disable all modules', 'rawnaq' ); ?>">
                                        <span class="dashicons dashicons-no-alt"></span> <?php esc_html_e( 'Disable All', 'rawnaq' ); ?>
                                    </button>
                                    <?php if ( $is_pro_active ) : ?>
                                        <button type="button" id="btn-enable-pro-modules" class="btn-bulk btn-bulk-pro" title="<?php esc_attr_e( 'Enable only Pro modules', 'rawnaq' ); ?>">
                                            ⚡ <?php esc_html_e( 'Enable Pro', 'rawnaq' ); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Category Filter Pills -->
                        <div class="rawnaq-modules-filter-pills">
                            <button type="button" class="module-filter-btn active" data-module-filter="all">🌟 <?php esc_html_e( 'All Elements', 'rawnaq' ); ?> <span class="filter-count"><?php echo esc_html( (string) $total_modules_count ); ?></span></button>
                            <button type="button" class="module-filter-btn" data-module-filter="pro">⚡ <?php esc_html_e( 'Pro Solutions', 'rawnaq' ); ?> <span class="filter-count"><?php echo esc_html( (string) $count_pro ); ?></span></button>
                            <button type="button" class="module-filter-btn" data-module-filter="free">🧩 <?php esc_html_e( 'Free Core', 'rawnaq' ); ?> <span class="filter-count"><?php echo esc_html( (string) $count_free ); ?></span></button>
                            <button type="button" class="module-filter-btn" data-module-filter="spatial">🏢 <?php esc_html_e( 'Spatial & 3D', 'rawnaq' ); ?> <span class="filter-count"><?php echo esc_html( (string) ( $cat_counts['spatial'] ?? 0 ) ); ?></span></button>
                            <button type="button" class="module-filter-btn" data-module-filter="estimation">💰 <?php esc_html_e( 'Estimation & ROI', 'rawnaq' ); ?> <span class="filter-count"><?php echo esc_html( (string) ( $cat_counts['estimation'] ?? 0 ) ); ?></span></button>
                            <button type="button" class="module-filter-btn" data-module-filter="showcase">🏆 <?php esc_html_e( 'Showcase & Authority', 'rawnaq' ); ?> <span class="filter-count"><?php echo esc_html( (string) ( $cat_counts['showcase'] ?? 0 ) ); ?></span></button>
                            <button type="button" class="module-filter-btn" data-module-filter="interactions">⚡ <?php esc_html_e( 'Interactions & Leads', 'rawnaq' ); ?> <span class="filter-count"><?php echo esc_html( (string) ( $cat_counts['interactions'] ?? 0 ) ); ?></span></button>
                            <button type="button" class="module-filter-btn" data-module-filter="layout">📐 <?php esc_html_e( 'Layout & Motion', 'rawnaq' ); ?> <span class="filter-count"><?php echo esc_html( (string) ( $cat_counts['layout'] ?? 0 ) ); ?></span></button>
                        </div>

                        <form id="rawnaq-modules-form">
                            <div class="modules-grid">
                                <?php
                                foreach ( $module_defs as $mod ) :
                                    $checked = isset( $modules[ $mod['key'] ] ) && $modules[ $mod['key'] ] === '1';
                                    $mod_key = $mod['key'];
                                    $cat     = isset( $mod['category'] ) ? $mod['category'] : ( $category_map[ $mod_key ] ?? 'layout' );
                                    $is_pro  = ( isset( $mod['tone'] ) && 'tone-hero' === $mod['tone'] ) || ( isset( $mod['badge'] ) && false !== stripos( $mod['badge'], 'Pro' ) );
                                    $search_text = strtolower( $mod['title'] . ' ' . ( $mod['desc'] ?? '' ) . ' ' . ( $mod['badge'] ?? '' ) . ' ' . $cat . ( $is_pro ? ' pro' : ' free' ) );
                                    ?>
                                    <div class="module-card <?php echo esc_attr( $mod['tone'] ); ?><?php echo $checked ? ' is-on' : ''; ?>"
                                         data-category="<?php echo esc_attr( $cat ); ?>"
                                         data-pro="<?php echo $is_pro ? '1' : '0'; ?>"
                                         data-search-text="<?php echo esc_attr( $search_text ); ?>">
                                        <div class="module-card-top">
                                            <div class="module-icon" aria-hidden="true">
                                                <?php if ( 'hub' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="3.5"/><circle cx="12" cy="3.5" r="1.5"/><circle cx="20" cy="8" r="1.5"/><circle cx="20" cy="16" r="1.5"/><circle cx="12" cy="20.5" r="1.5"/><circle cx="4" cy="16" r="1.5"/><circle cx="4" cy="8" r="1.5"/><path d="M12 8.5V5M16 10.2l2.8-1.6M16 13.8l2.8 1.6M12 15.5v3.5M8 13.8l-2.8 1.6M8 10.2 5.2 8.6"/></svg>
                                                <?php elseif ( 'tilt' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="5" y="4" width="14" height="16" rx="2.5" transform="rotate(-8 12 12)"/><path d="M9 10h6M9 14h4"/></svg>
                                                <?php elseif ( 'timeline' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 3v18"/><circle cx="12" cy="7" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="17" r="2"/><path d="M14.5 7H19M5 12h7M14.5 17H19"/></svg>
                                                <?php elseif ( 'dock' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="14" width="18" height="6" rx="3"/><rect x="5" y="16" width="3.2" height="3.2" rx="0.8"/><rect x="10.4" y="15.2" width="4" height="4" rx="1"/><rect x="16.2" y="16" width="3.2" height="3.2" rx="0.8"/></svg>
                                                <?php elseif ( 'flow' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="8" y="2" width="8" height="5" rx="1.5"/><rect x="2" y="17" width="7" height="5" rx="1.5"/><rect x="15" y="17" width="7" height="5" rx="1.5"/><path d="M12 7v4M12 11H5.5v6M12 11h6.5v6"/></svg>
                                                <?php elseif ( 'toc' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 6h16M4 12h10M4 18h14"/><circle cx="19" cy="12" r="2.5"/></svg>
                                                <?php elseif ( 'bento' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="3" width="10" height="10" rx="2"/><rect x="15" y="3" width="6" height="4" rx="1.5"/><rect x="15" y="9" width="6" height="4" rx="1.5"/><rect x="3" y="15" width="6" height="6" rx="1.5"/><rect x="11" y="15" width="10" height="6" rx="1.5"/></svg>
                                                <?php elseif ( 'story' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="4" width="8" height="16" rx="2"/><path d="M14 7h7M14 12h7M14 17h5"/></svg>
                                                <?php elseif ( 'form' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                                                <?php elseif ( 'cases' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="4" width="8" height="7" rx="1.5"/><rect x="13" y="4" width="8" height="10" rx="1.5"/><rect x="3" y="13" width="8" height="7" rx="1.5"/><rect x="13" y="16" width="8" height="4" rx="1.5"/></svg>
                                                <?php elseif ( 'actions' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M9.5 14.5 14.5 9"/><path d="M7.2 17.8 5.8 19.2a3.5 3.5 0 0 1-5-5l3-3a3.5 3.5 0 0 1 5 0" transform="translate(2 -2)"/><path d="m16.8 6.2 1.4-1.4a3.5 3.5 0 0 1 5 5l-3 3a3.5 3.5 0 0 1-5 0" transform="translate(-2 2)"/><path d="M17 14v5M14.5 16.5h5"/></svg>
                                                <?php elseif ( 'calculators' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="4" y="2" width="16" height="20" rx="3"/><line x1="8" y1="6" x2="16" y2="6"/><circle cx="8" cy="11" r="1"/><circle cx="12" cy="11" r="1"/><circle cx="16" cy="11" r="1"/><circle cx="8" cy="15" r="1"/><circle cx="12" cy="15" r="1"/><circle cx="16" cy="15" r="1"/><circle cx="8" cy="19" r="1"/><circle cx="12" cy="19" r="1"/><circle cx="16" cy="19" r="1"/></svg>
                                                <?php elseif ( 'comparison' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="2" y="3" width="20" height="18" rx="2.5"/><line x1="12" y1="3" x2="12" y2="21"/><path d="m8 10-3 2 3 2M16 10l3 2-3 2"/></svg>
                                                <?php elseif ( 'templates' === $mod['icon'] ) : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 2 2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                                                <?php else : ?>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="14" width="18" height="6" rx="3"/><rect x="5" y="16" width="3.2" height="3.2" rx="0.8"/><rect x="10.4" y="15.2" width="4" height="4" rx="1"/><rect x="16.2" y="16" width="3.2" height="3.2" rx="0.8"/></svg>
                                                <?php endif; ?>
                                            </div>
                                            <div class="module-card-badges-wrap">
                                                <span class="module-badge"><?php echo esc_html( $mod['badge'] ); ?></span>
                                                <label class="switch" title="<?php echo esc_attr( $mod['title'] ); ?>">
                                                    <input type="checkbox" name="modules[<?php echo esc_attr( $mod['key'] ); ?>]" value="1" <?php checked( $checked ); ?> class="module-toggle-input">
                                                    <span class="slider round"></span>
                                                    <?php
                                                    /* translators: %s: module / widget title */
                                                    $enable_label = sprintf( __( 'Enable %s', 'rawnaq' ), $mod['title'] );
                                                    ?>
                                                    <span class="screen-reader-text"><?php echo esc_html( $enable_label ); ?></span>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="module-info">
                                            <h4><?php echo esc_html( $mod['title'] ); ?></h4>
                                            <p><?php echo esc_html( $mod['desc'] ); ?></p>
                                            <div class="module-meta">
                                                <span title="Elementor Widget">Elementor</span>
                                                <span title="Gutenberg Block">Gutenberg</span>
                                                <span title="Divi Module">Divi</span>
                                                <?php if ( $is_pro ) : ?>
                                                    <span title="WordPress Shortcode">[shortcode]</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <?php if ( ! $is_pro_active ) : ?>
                                    <!-- PRO UPGRADE TEASER CARDS (When Pro Plugin is not active) -->
                                    <div class="module-card tone-pro is-pro-locked" data-category="interactions" data-pro="1" data-search-text="get quote lead engine cost estimator pro">
                                        <div class="module-card-top">
                                            <div class="module-icon" aria-hidden="true" style="background:#e0e7ff;color:#4f46e5;">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                                            </div>
                                            <span class="pro-locked-badge">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                <?php esc_html_e( 'PRO LOCKED', 'rawnaq' ); ?>
                                            </span>
                                        </div>
                                        <div class="module-info">
                                            <span class="module-badge" style="background:#4f46e5;color:#fff;"><?php esc_html_e( 'PRO EXTENSION', 'rawnaq' ); ?></span>
                                            <h4><?php esc_html_e( 'Get Quote Lead Engine', 'rawnaq' ); ?></h4>
                                            <p><?php esc_html_e( 'Multi-step interactive cost estimator, room breakdown, quality tiers, magic link portal, digital signatures, and PDF contracts.', 'rawnaq' ); ?></p>
                                            <div class="module-meta">
                                                <a href="https://rawnaq.pro" target="_blank" rel="noopener noreferrer" style="color:#4f46e5;font-weight:700;text-decoration:none;font-size:12px;">
                                                    <?php esc_html_e( 'Unlock with Rawnaq Pro →', 'rawnaq' ); ?>
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="module-card tone-pro is-pro-locked" data-category="estimation" data-pro="1" data-search-text="services pricing calculator area slider pro">
                                        <div class="module-card-top">
                                            <div class="module-icon" aria-hidden="true" style="background:#fef3c7;color:#d97706;">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/><path d="M6 8h.01M10 8h.01M14 8h.01M18 8h.01M6 12h12"/></svg>
                                            </div>
                                            <span class="pro-locked-badge">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                <?php esc_html_e( 'PRO LOCKED', 'rawnaq' ); ?>
                                            </span>
                                        </div>
                                        <div class="module-info">
                                            <span class="module-badge" style="background:#d97706;color:#fff;"><?php esc_html_e( 'PRO EXTENSION', 'rawnaq' ); ?></span>
                                            <h4><?php esc_html_e( 'Services & Pricing Calculator', 'rawnaq' ); ?></h4>
                                            <p><?php esc_html_e( 'Live dynamic area slider, 3-tier comparative matrix, real-time scope allocation breakdown bars, and seamless Get Quote bridge.', 'rawnaq' ); ?></p>
                                            <div class="module-meta">
                                                <a href="https://rawnaq.pro" target="_blank" rel="noopener noreferrer" style="color:#4f46e5;font-weight:700;text-decoration:none;font-size:12px;">
                                                    <?php esc_html_e( 'Unlock with Rawnaq Pro →', 'rawnaq' ); ?>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- No search results state -->
                            <div id="rawnaq-modules-no-results" class="rawnaq-no-results" style="display: none;">
                                <span class="dashicons dashicons-search"></span>
                                <h3><?php esc_html_e( 'No matching elements found', 'rawnaq' ); ?></h3>
                                <p><?php esc_html_e( 'Try searching for a different keyword or select another category filter above.', 'rawnaq' ); ?></p>
                            </div>

                            <!-- Dedicated Global Integrations & API Keys Section -->
                            <div class="rawnaq-integrations-card">
                                <div class="rawnaq-integrations-header" id="btn-toggle-integrations" role="button" tabindex="0" aria-expanded="true">
                                    <div class="integrations-title-wrap">
                                        <div class="integrations-icon-badge">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                                        </div>
                                        <div>
                                            <h3><?php esc_html_e( 'Look, Integrations & API Keys', 'rawnaq' ); ?></h3>
                                            <p class="section-desc"><?php esc_html_e( 'The look of your widgets, and the WhatsApp, spam check, Mailchimp and HubSpot settings of Smart Form and Floating Dock.', 'rawnaq' ); ?></p>
                                        </div>
                                    </div>
                                    <span class="dashicons dashicons-arrow-up-alt2 rawnaq-integrations-toggle-icon"></span>
                                </div>
                                <div class="rawnaq-integrations-body" id="rawnaq-integrations-body">
                                    <?php
                                    $sf_settings    = is_array( $settings ) ? $settings : [];
                                    $default_wa     = sanitize_text_field( $sf_settings['default_wa_number'] ?? '' );
                                    $rc_site        = sanitize_text_field( $sf_settings['recaptcha_site_key'] ?? '' );
                                    $rc_secret      = sanitize_text_field( $sf_settings['recaptcha_secret_key'] ?? '' );
                                    $ts_site        = sanitize_text_field( $sf_settings['turnstile_site_key'] ?? '' );
                                    $ts_secret      = sanitize_text_field( $sf_settings['turnstile_secret_key'] ?? '' );
                                    // A site that already uses reCAPTCHA keeps it until its owner chooses.
                                    $spam_check     = $sf_settings['spam_check'] ?? ( $rc_site ? 'recaptcha' : 'turnstile' );
                                    $mc_key         = sanitize_text_field( $sf_settings['mailchimp_api_key'] ?? '' );
                                    $hs_portal      = sanitize_text_field( $sf_settings['hubspot_portal_id'] ?? '' );
                                    $max_up         = isset( $sf_settings['sf_max_upload_mb'] ) ? absint( $sf_settings['sf_max_upload_mb'] ) : 5;
                                    if ( $max_up < 1 ) {
                                        $max_up = 5;
                                    }
                                    $del_files      = isset( $sf_settings['sf_delete_files_days'] ) ? absint( $sf_settings['sf_delete_files_days'] ) : 0;
                                    $del_entries    = isset( $sf_settings['sf_delete_entries_days'] ) ? absint( $sf_settings['sf_delete_entries_days'] ) : 0;
                                    $webhook_secret = function_exists( 'rawnaq_smart_form_webhook_secret' ) ? rawnaq_smart_form_webhook_secret() : '';
                                    ?>
                                    <div class="integrations-grid">
                                        <div class="integration-field">
                                            <label for="rawnaq-look"><strong><?php esc_html_e( 'Look of widgets and blocks', 'rawnaq' ); ?></strong></label>
                                            <select id="rawnaq-look" name="look">
                                                <?php foreach ( rawnaq_look_options() as $look_key => $look_label ) : ?>
                                                    <option value="<?php echo esc_attr( $look_key ); ?>"<?php selected( rawnaq_site_look(), $look_key ); ?>><?php echo esc_html( $look_label ); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <span class="field-hint"><?php esc_html_e( 'Applies to every widget and block, also on published pages. Colours you chose yourself stay.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-project-page"><strong><?php esc_html_e( 'Project pages', 'rawnaq' ); ?></strong></label>
                                            <select id="rawnaq-project-page" name="project_page">
                                                <option value="1"<?php selected( ! empty( $sf_settings['project_page'] ) ); ?>><?php esc_html_e( 'With facts, gallery and next project', 'rawnaq' ); ?></option>
                                                <option value="0"<?php selected( empty( $sf_settings['project_page'] ) ); ?>><?php esc_html_e( 'Only the text, as the theme shows it', 'rawnaq' ); ?></option>
                                            </select>
                                            <span class="field-hint"><?php esc_html_e( 'The page of each case study.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-default-wa"><strong><?php esc_html_e( 'Default WhatsApp Number', 'rawnaq' ); ?></strong></label>
                                            <input type="text" class="regular-text" id="rawnaq-default-wa" name="default_wa_number" value="<?php echo esc_attr( $default_wa ); ?>" placeholder="e.g. 8801700000000" />
                                            <span class="field-hint"><?php esc_html_e( 'Fallback agent phone in international format without + or hyphens.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-sf-max-mb"><strong><?php esc_html_e( 'Smart Form Max Upload (MB)', 'rawnaq' ); ?></strong></label>
                                            <input type="number" min="1" max="25" id="rawnaq-sf-max-mb" name="sf_max_upload_mb" value="<?php echo esc_attr( (string) $max_up ); ?>" />
                                            <span class="field-hint"><?php esc_html_e( 'Maximum allowable file size per attachment (1 - 25 MB).', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-sf-del-files"><strong><?php esc_html_e( 'Delete Uploaded Files After (Days)', 'rawnaq' ); ?></strong></label>
                                            <input type="number" min="0" max="365" id="rawnaq-sf-del-files" name="sf_delete_files_days" value="<?php echo esc_attr( (string) $del_files ); ?>" />
                                            <span class="field-hint"><?php esc_html_e( 'Auto-delete uploaded files after N days (0 to keep indefinitely).', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-sf-del-entries"><strong><?php esc_html_e( 'Delete Form Entries After (Days)', 'rawnaq' ); ?></strong></label>
                                            <input type="number" min="0" max="365" id="rawnaq-sf-del-entries" name="sf_delete_entries_days" value="<?php echo esc_attr( (string) $del_entries ); ?>" />
                                            <span class="field-hint"><?php esc_html_e( 'Auto-delete stored form submissions after N days (0 to keep indefinitely).', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-spam-check"><strong><?php esc_html_e( 'Spam check for Smart Form', 'rawnaq' ); ?></strong></label>
                                            <select id="rawnaq-spam-check" name="spam_check">
                                                <option value="turnstile"<?php selected( $spam_check, 'turnstile' ); ?>><?php esc_html_e( 'Cloudflare Turnstile', 'rawnaq' ); ?></option>
                                                <option value="recaptcha"<?php selected( $spam_check, 'recaptcha' ); ?>><?php esc_html_e( 'Google reCAPTCHA v3', 'rawnaq' ); ?></option>
                                            </select>
                                            <span class="field-hint"><?php esc_html_e( 'Used when the keys of both are filled in. Otherwise the one with keys is used.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-ts-site"><strong><?php esc_html_e( 'Cloudflare Turnstile Site Key', 'rawnaq' ); ?></strong></label>
                                            <input type="text" class="regular-text" id="rawnaq-ts-site" name="turnstile_site_key" value="<?php echo esc_attr( $ts_site ); ?>" placeholder="0x4AAAAAAA..." />
                                            <span class="field-hint"><?php esc_html_e( 'Checks visitors without a puzzle. Turn on "Spam check" in the form too.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-ts-secret"><strong><?php esc_html_e( 'Cloudflare Turnstile Secret Key', 'rawnaq' ); ?></strong></label>
                                            <div class="secret-field-wrapper" data-field="turnstile_secret_key">
                                                <?php if ( $ts_secret ) : ?>
                                                    <div class="secret-masked-view" style="display:flex;gap:8px;align-items:center;">
                                                        <input type="text" class="regular-text" value="••••••••••••••••" disabled readonly style="letter-spacing:2px;font-family:monospace;background:#f0f0f1;" />
                                                        <button type="button" class="button button-secondary btn-toggle-secret-edit"><?php esc_html_e( 'Change', 'rawnaq' ); ?></button>
                                                    </div>
                                                    <div class="secret-edit-view" style="display:none;gap:8px;align-items:center;">
                                                        <input type="password" class="regular-text secret-input" id="rawnaq-ts-secret" name="turnstile_secret_key" value="" autocomplete="new-password" placeholder="<?php esc_attr_e( 'Enter new secret key', 'rawnaq' ); ?>" />
                                                        <button type="button" class="button button-secondary btn-cancel-secret-edit"><?php esc_html_e( 'Cancel', 'rawnaq' ); ?></button>
                                                    </div>
                                                <?php else : ?>
                                                    <div class="secret-edit-view" style="display:flex;gap:8px;align-items:center;">
                                                        <input type="password" class="regular-text secret-input" id="rawnaq-ts-secret" name="turnstile_secret_key" value="" autocomplete="new-password" placeholder="<?php esc_attr_e( 'Enter secret key', 'rawnaq' ); ?>" />
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <span class="field-hint"><?php esc_html_e( 'Private server validation key.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-rc-site"><strong><?php esc_html_e( 'Google reCAPTCHA v3 Site Key', 'rawnaq' ); ?></strong></label>
                                            <input type="text" class="regular-text" id="rawnaq-rc-site" name="recaptcha_site_key" value="<?php echo esc_attr( $rc_site ); ?>" placeholder="6LeIxacbAAAAA..." />
                                            <span class="field-hint"><?php esc_html_e( 'Public site key for invisible spam verification score.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-rc-secret"><strong><?php esc_html_e( 'Google reCAPTCHA v3 Secret Key', 'rawnaq' ); ?></strong></label>
                                            <div class="secret-field-wrapper" data-field="recaptcha_secret_key">
                                                <?php if ( $rc_secret ) : ?>
                                                    <div class="secret-masked-view" style="display:flex;gap:8px;align-items:center;">
                                                        <input type="text" class="regular-text" value="••••••••••••••••" disabled readonly style="letter-spacing:2px;font-family:monospace;background:#f0f0f1;" />
                                                        <button type="button" class="button button-secondary btn-toggle-secret-edit"><?php esc_html_e( 'Change', 'rawnaq' ); ?></button>
                                                    </div>
                                                    <div class="secret-edit-view" style="display:none;gap:8px;align-items:center;">
                                                        <input type="password" class="regular-text secret-input" id="rawnaq-rc-secret" name="recaptcha_secret_key" value="" autocomplete="new-password" placeholder="<?php esc_attr_e( 'Enter new secret key', 'rawnaq' ); ?>" />
                                                        <button type="button" class="button button-secondary btn-cancel-secret-edit"><?php esc_html_e( 'Cancel', 'rawnaq' ); ?></button>
                                                    </div>
                                                <?php else : ?>
                                                    <div class="secret-edit-view" style="display:flex;gap:8px;align-items:center;">
                                                        <input type="password" class="regular-text secret-input" id="rawnaq-rc-secret" name="recaptcha_secret_key" value="" autocomplete="new-password" placeholder="<?php esc_attr_e( 'Enter secret key', 'rawnaq' ); ?>" />
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <span class="field-hint"><?php esc_html_e( 'Private server validation key.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-mc-key"><strong><?php esc_html_e( 'Mailchimp API Key', 'rawnaq' ); ?></strong></label>
                                            <div class="secret-field-wrapper" data-field="mailchimp_api_key">
                                                <?php if ( $mc_key ) : ?>
                                                    <div class="secret-masked-view" style="display:flex;gap:8px;align-items:center;">
                                                        <input type="text" class="regular-text" value="••••••••••••••••" disabled readonly style="letter-spacing:2px;font-family:monospace;background:#f0f0f1;" />
                                                        <button type="button" class="button button-secondary btn-toggle-secret-edit"><?php esc_html_e( 'Change', 'rawnaq' ); ?></button>
                                                    </div>
                                                    <div class="secret-edit-view" style="display:none;gap:8px;align-items:center;">
                                                        <input type="password" class="regular-text secret-input" id="rawnaq-mc-key" name="mailchimp_api_key" value="" autocomplete="new-password" placeholder="<?php esc_attr_e( 'Enter new API key (e.g. xxxxxxxx-us21)', 'rawnaq' ); ?>" />
                                                        <button type="button" class="button button-secondary btn-cancel-secret-edit"><?php esc_html_e( 'Cancel', 'rawnaq' ); ?></button>
                                                    </div>
                                                <?php else : ?>
                                                    <div class="secret-edit-view" style="display:flex;gap:8px;align-items:center;">
                                                        <input type="password" class="regular-text secret-input" id="rawnaq-mc-key" name="mailchimp_api_key" value="" autocomplete="new-password" placeholder="<?php esc_attr_e( 'Enter API key (e.g. xxxxxxxx-us21)', 'rawnaq' ); ?>" />
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                                <button type="button" class="button button-secondary" id="btn-test-mailchimp">
                                                    <span class="dashicons dashicons-update" style="vertical-align:middle;font-size:16px;"></span> <?php esc_html_e( 'Test Connection', 'rawnaq' ); ?>
                                                </button>
                                                <span class="test-feedback" id="mailchimp-test-status" style="font-size:12px;"></span>
                                            </div>
                                            <span class="field-hint"><?php esc_html_e( 'Required when Smart Form CRM routing is set to Mailchimp.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-hs-portal"><strong><?php esc_html_e( 'HubSpot Portal ID', 'rawnaq' ); ?></strong></label>
                                            <input type="text" class="regular-text" id="rawnaq-hs-portal" name="hubspot_portal_id" value="<?php echo esc_attr( $hs_portal ); ?>" placeholder="1234567" />
                                            <span class="field-hint"><?php esc_html_e( 'Required when Smart Form CRM routing is set to HubSpot.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label><strong><?php esc_html_e( 'Test Email Delivery', 'rawnaq' ); ?></strong></label>
                                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                                <button type="button" class="button button-secondary" id="btn-test-email">
                                                    <span class="dashicons dashicons-email-alt" style="vertical-align:middle;font-size:16px;"></span> <?php esc_html_e( 'Send Test Email', 'rawnaq' ); ?>
                                                </button>
                                                <span class="test-feedback" id="email-test-status" style="font-size:12px;"></span>
                                            </div>
                                            <span class="field-hint"><?php echo esc_html( sprintf( /* translators: %s: admin email address */ __( 'Sends a test email to default recipient (%s).', 'rawnaq' ), get_option( 'admin_email' ) ) ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-webhook-secret"><strong><?php esc_html_e( 'Webhook Secret (HMAC-SHA256)', 'rawnaq' ); ?></strong></label>
                                            <div style="display:flex;gap:8px;align-items:center;">
                                                <input type="text" class="regular-text" id="rawnaq-webhook-secret" value="<?php echo esc_attr( $webhook_secret ); ?>" readonly style="background:#f0f0f1;font-family:monospace;" />
                                                <button type="button" class="button button-secondary rawnaq-copy-badge" data-copy="<?php echo esc_attr( $webhook_secret ); ?>">
                                                    <span class="dashicons dashicons-admin-page" style="vertical-align:middle;font-size:16px;"></span> <?php esc_html_e( 'Copy', 'rawnaq' ); ?>
                                                </button>
                                            </div>
                                            <span class="field-hint"><?php esc_html_e( 'Secret key sent in X-Rawnaq-Signature header on webhook requests.', 'rawnaq' ); ?></span>
                                        </div>
                                        <div class="integration-field">
                                            <label for="rawnaq-test-webhook-url"><strong><?php esc_html_e( 'Test Webhook Endpoint', 'rawnaq' ); ?></strong></label>
                                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                                <input type="url" class="regular-text" id="rawnaq-test-webhook-url" placeholder="https://hooks.slack.com/... or https://..." style="flex:1;min-width:220px;" />
                                                <button type="button" class="button button-secondary" id="btn-test-webhook">
                                                    <span class="dashicons dashicons-rest-api" style="vertical-align:middle;font-size:16px;"></span> <?php esc_html_e( 'Test Webhook', 'rawnaq' ); ?>
                                                </button>
                                            </div>
                                            <div style="margin-top:4px;">
                                                <span class="test-feedback" id="webhook-test-status" style="font-size:12px;"></span>
                                            </div>
                                            <span class="field-hint"><?php esc_html_e( 'Dispatches sample payload with unique delivery ID and HMAC signature.', 'rawnaq' ); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-footer modules-footer">
                                <div class="footer-summary">
                                    <span class="summary-text"><?php esc_html_e( 'Save will instantly persist all active modules and integration keys.', 'rawnaq' ); ?></span>
                                </div>
                                <div class="footer-actions">
                                    <span class="save-status" id="save-status-msg"></span>
                                    <button type="submit" class="btn btn-save" id="btn-save-settings">
                                        <span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Changes', 'rawnaq' ); ?>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- TAB 3: DOCUMENTATION -->
                    <div id="tab-docs" class="tab-panel">
                        <div class="rawnaq-docs-header-bar">
                            <div class="rawnaq-docs-intro">
                                <h2><?php esc_html_e( 'Documentation & Usage Guide', 'rawnaq' ); ?></h2>
                                <p class="section-desc"><?php esc_html_e( 'Interactive reference guides, ready-to-copy shortcodes, and dynamic triggers for all modules.', 'rawnaq' ); ?></p>
                            </div>
                            <div class="rawnaq-docs-actions">
                                <div class="rawnaq-docs-search-wrap">
                                    <span class="dashicons dashicons-search rawnaq-docs-search-icon"></span>
                                    <input type="text" id="rawnaq-docs-search" class="rawnaq-docs-search-input" placeholder="<?php esc_attr_e( 'Search guides, shortcodes, attributes...', 'rawnaq' ); ?>" autocomplete="off">
                                    <button type="button" id="rawnaq-docs-search-clear" class="rawnaq-docs-search-clear" title="Clear search">&times;</button>
                                </div>
                                <button type="button" id="btn-toggle-all-docs" class="btn-toggle-docs">
                                    <span class="dashicons dashicons-menu-alt3"></span>
                                    <span class="toggle-text"><?php esc_html_e( 'Expand All', 'rawnaq' ); ?></span>
                                </button>
                            </div>
                        </div>

                        <div class="rawnaq-docs-filter-pills">
                            <button type="button" class="docs-filter-btn active" data-filter="all">🌟 <?php esc_html_e( 'All Guides', 'rawnaq' ); ?> <span class="filter-count">29</span></button>
                            <button type="button" class="docs-filter-btn" data-filter="pro">⚡ <?php esc_html_e( 'Pro Solutions', 'rawnaq' ); ?> <span class="filter-count">22</span></button>
                            <button type="button" class="docs-filter-btn" data-filter="snippets">📋 <?php esc_html_e( 'Quick Cheat Sheet', 'rawnaq' ); ?> <span class="filter-count">1</span></button>
                            <button type="button" class="docs-filter-btn" data-filter="free">🧩 <?php esc_html_e( 'Core Widgets', 'rawnaq' ); ?> <span class="filter-count">6</span></button>
                        </div>

                        <!-- CHEAT SHEET & DYNAMIC HOOKS -->
                        <div class="rawnaq-doc-card is-pro is-expanded" data-category="snippets">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #6366f1, #4338ca); color: #fff;">
                                        <span class="dashicons dashicons-editor-code"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( 'Quick Cheat Sheet & Dynamic Triggers', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-cheat"><?php esc_html_e( 'Cheat Sheet', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Instant 1-click copy shortcodes, modal trigger anchors, and dynamic context prefill attributes.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <h4><?php esc_html_e( '1. Dynamic Post & External Button Triggers for Get Quote Modal', 'rawnaq' ); ?></h4>
                                <p><?php esc_html_e( 'Open the Get Quote modal from ANY button, menu item, or link on your site (including Elementor Loop Grids, Archive Cards, and Single Post templates):', 'rawnaq' ); ?></p>
                                <table class="rawnaq-snippet-table">
                                    <thead>
                                        <tr>
                                            <th><?php esc_html_e( 'Trigger Method', 'rawnaq' ); ?></th>
                                            <th><?php esc_html_e( 'Code / Snippet (Click to Copy)', 'rawnaq' ); ?></th>
                                            <th><?php esc_html_e( 'How to Use', 'rawnaq' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>Anchor Link (URL)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="#rawnaq-get-quote">#rawnaq-get-quote <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Set as the link/URL of any button, menu item, or card.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>CSS Class</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="rawnaq-gq-open-modal">rawnaq-gq-open-modal <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Add this CSS class to any Elementor button or HTML element.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Data Attribute</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='data-rawnaq-open-quote="1"'>data-rawnaq-open-quote="1" <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Add custom HTML attribute to any interactive tag.</td>
                                        </tr>
                                    </tbody>
                                </table>

                                <h4><?php esc_html_e( '2. Dynamic Context Prefilling Attributes (For Posts, Portfolios & Services)', 'rawnaq' ); ?></h4>
                                <p><?php esc_html_e( 'Attach these data attributes to your trigger button or card to auto-select services, fill project names, and preset quantities inside the modal:', 'rawnaq' ); ?></p>
                                <table class="rawnaq-snippet-table">
                                    <thead>
                                        <tr>
                                            <th><?php esc_html_e( 'Attribute', 'rawnaq' ); ?></th>
                                            <th><?php esc_html_e( 'Example Code', 'rawnaq' ); ?></th>
                                            <th><?php esc_html_e( 'Prefill Action in Modal', 'rawnaq' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>Project / Post Title</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='data-gq-project="{post_title}"'>data-gq-project="Luxury Villa Palm" <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Pre-fills project/case-study name in client inquiry.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Service Category</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='data-gq-service="Interior Design"'>data-gq-service="Interior Design" <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Automatically selects this service in the dropdown/step.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Property / Space Type</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='data-gq-property="Commercial Office"'>data-gq-property="Commercial Office" <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Auto-selects property/space type in dropdown.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Estimated Area / Scope</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='data-gq-area="3500"'>data-gq-area="3500" <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Sets the area/scope range slider or input value.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Budget Level</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='data-gq-budget="Premium"'>data-gq-budget="Premium" <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Auto-selects budget option (Standard / Premium / Luxury).</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Quantity / Units</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='data-gq-quantity="4"'>data-gq-quantity="4" <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Sets room/unit quantity stepper count.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Custom Requirements / Notes</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='data-gq-notes="Inquiry from Portfolio page"'>data-gq-notes="Custom note" <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Pre-populates the additional notes / requirements textarea.</td>
                                        </tr>
                                    </tbody>
                                </table>

                                <h4><?php esc_html_e( '3. Ready-to-Use Shortcodes', 'rawnaq' ); ?></h4>
                                <table class="rawnaq-snippet-table">
                                    <thead>
                                        <tr>
                                            <th><?php esc_html_e( 'Feature / Module', 'rawnaq' ); ?></th>
                                            <th><?php esc_html_e( 'Shortcode (Click to Copy)', 'rawnaq' ); ?></th>
                                            <th><?php esc_html_e( 'Description', 'rawnaq' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>Pricing Calculator (Default)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_pricing_calculator]">[rawnaq_pricing_calculator] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Embeds interactive pricing calculator with auto-calculation.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Pricing Calculator (Interior)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='[rawnaq_pricing_calculator preset="interior_design"]'>[rawnaq_pricing_calculator preset="interior_design"] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Embeds calculator pre-configured for Interior Design.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Pricing Calculator (Software)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='[rawnaq_pricing_calculator preset="software_dev"]'>[rawnaq_pricing_calculator preset="software_dev"] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Embeds calculator pre-configured for Software & Web.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Pricing Calculator (Marketing)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy='[rawnaq_pricing_calculator preset="marketing_seo"]'>[rawnaq_pricing_calculator preset="marketing_seo"] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Embeds calculator pre-configured for Marketing & SEO.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Get Quote Modal / Form</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_get_quote]">[rawnaq_get_quote] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Embeds Get Quote wizard or trigger button anywhere.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Spatial Spec Slider (Sprint 1)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_spatial_slider]">[rawnaq_spatial_slider] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Multi-layer before/after CAD & spec slider with 2x zoom loupe.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Moodboard & Finishes Builder (Sprint 2)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_moodboard]">[rawnaq_moodboard] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Interactive materials & finishes palette with PDF/PNG spec export.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Project Pinboard Map (Sprint 3)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_project_pinboard]">[rawnaq_project_pinboard] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Vector map pinboard (World, GCC, Europe, USA, BD, Dubai) with pulse pins.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>ROI & Payback Visualizer (Sprint 4)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_roi_calculator]">[rawnaq_roi_calculator] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Dynamic financial payback curve with live crossover breakeven stats.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>360° Panorama & 3D Viewer (Sprint 5)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_spatial_3d]">[rawnaq_spatial_3d] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Zero-dependency WebGL 360° VR panorama and GLTF 3D model viewer.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Milestone Tracker Portal (Sprint 6)</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_milestone_tracker]">[rawnaq_milestone_tracker] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Client project tracking portal with photo logs & PM direct connect.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Floor Plan & Space Navigator</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_floorplan]">[rawnaq_floorplan] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Interactive 2D/3D multi-floor blueprint navigator with SVG room zoning & quote bridge.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Global Project Map & Geo-Locator</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_global_map]">[rawnaq_global_map] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Lightweight SVG vector world map with pulsing location pins & floating Bento cards.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Interactive BOQ Cost Estimator Table</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_boq_estimator]">[rawnaq_boq_estimator] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Bill of Quantities cost schedule with safety contingency sliders & PDF export.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Team Skill Radar & Booking Drawer</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_team_radar]">[rawnaq_team_radar] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Leadership team skill hexagon radar with vCard download & 1-click consultation drawer.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Scope Matrix & Deliverables Table</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_scope_matrix]">[rawnaq_scope_matrix] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Multi-tier contract deliverable comparison matrix with phase breakdown & live search.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Eco-Efficiency & Sustainability Audit</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_eco_audit]">[rawnaq_eco_audit] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Green building energy audit card with circular SVG gauge, LEED scoring & CO2 offset.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Client Audio Story & Waveform Showcase</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_audio_testimonial]">[rawnaq_audio_testimonial] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Voice note testimonial card with 36-bar animated audio waveform & quote bridge.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Fast-Track vs Budget Simulator</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_timeline_budget_simulator]">[rawnaq_timeline_budget_simulator] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Schedule velocity vs budget trade-off simulator with live compressed critical path Gantt.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>3D Sunlight & Shadow Simulator</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_sunlight_simulator]">[rawnaq_sunlight_simulator] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Real-time 24h solar trajectory, daylight penetration, compass azimuth dial & dynamic shadow casting.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>High-Rise Stacking Plan & Cutaway</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_building_stacker]">[rawnaq_building_stacker] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Building elevation floor plates stacker with interactive cutaway previews, unit status & reservations.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Live Material Finishes Restyler</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_material_restyler]">[rawnaq_material_restyler] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Clickable surface hotspots to swap luxury marble, timber & millwork finishes in real-time with budget sync.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Time-Lapse & Drone Progression Scrubber</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_timelapse_scrubber]">[rawnaq_timelapse_scrubber] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Interactive 365-day construction progression timeline with high-res drone telemetry & auto-play.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>LEED Net-Zero ESG Scorecard</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_sustainability_scorecard]">[rawnaq_sustainability_scorecard] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Green building ESG scorecard with Solar BIPV, Geothermal, CO2 offset tons & annual utility savings.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Room Acoustic & Sound Simulator</strong></td>
                                            <td><span class="rawnaq-copy-badge" data-copy="[rawnaq_acoustic_visualizer]">[rawnaq_acoustic_visualizer] <span class="dashicons dashicons-admin-page"></span></span></td>
                                            <td>Interactive room acoustic wave dampening simulation with RT60 reverberation decay & STC soundproofing ratings.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- PRO MODULE 1: GET QUOTE ENTERPRISE ENGINE -->
                        <div class="rawnaq-doc-card is-pro is-expanded" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #0f766e, #115e59); color: #fff;">
                                        <span class="dashicons dashicons-clipboard"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '1. Get Quote Enterprise Engine', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Pro Enterprise', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Multi-step quotation wizard, Google Sheets auto-sync, CRM webhooks, WhatsApp, proposals & PDF export.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'The Get Quote Enterprise Engine is a high-converting, multi-step quotation system designed for agencies, studios, and high-ticket service businesses. It supports custom dynamic steps, real-time validations, Google Sheet auto-sync, CRM webhooks, WhatsApp routing, digital interactive proposals, and instant PDF invoice downloads.', 'rawnaq' ); ?></p>

                                <h4><?php esc_html_e( 'Key Capabilities & Modes:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Form Layout Modes:</strong> Choose between a <em>Multi-Step Animated Wizard</em> (guided step-by-step experience) or a streamlined <em>Single-Step Compact Form</em> in the Elementor settings.</li>
                                    <li><strong>100% Customizable Elements:</strong> Customize step titles, step subtitles, step badge numbers/icons, progress bars, and navigation button text ("Next", "Previous", "Submit").</li>
                                    <li><strong>Dynamic Scope & Area Inputs:</strong> Allow clients to input square footage, square meters, or unit dimensions with customizable units and range slider steps.</li>
                                    <li><strong>Preferred Communication Mode & Time Slots:</strong> Client can choose their preferred contact method (WhatsApp, Phone, Email, Video Consultation) along with custom time windows (Morning, Afternoon, Evening).</li>
                                    <li><strong>File & Floor Plan Attachments:</strong> Secure drag-and-drop file uploader with extension validation and file size limits.</li>
                                </ul>

                                <h4><?php esc_html_e( 'Enterprise Integrations & Automations:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Google Sheets 1-Click Sync:</strong> Automatically append every quote submission as a new row in your connected Google Sheet in real time.</li>
                                    <li><strong>CRM Webhook Dispatcher:</strong> Send JSON webhooks on every submission directly to Zapier, Make, HubSpot, Slack, or custom CRM webhooks.</li>
                                    <li><strong>WhatsApp Direct Routing:</strong> Notify sales agents instantly or redirect the client with a prefilled WhatsApp message containing their quote summary.</li>
                                    <li><strong>Interactive Digital Proposal Portal:</strong> Generates a shareable URL (<code>/rawnaq-proposal/?quote_id=...</code>) where clients can review scope, pricing, and approve proposals interactively.</li>
                                    <li><strong>Instant PDF Download:</strong> Built-in vector PDF generator creates branded proposals and invoices with agency logo, quote breakdown, and terms.</li>
                                    <li><strong>WooCommerce "Request a Quote" Integration:</strong> Embeds instant quote buttons on single product pages, variable product selectors, and shop cards with live quantity prefilling and B2B catalog mode.</li>
                                </ul>

                                <div class="rawnaq-doc-tip">
                                    <strong>💡 Pro Tip:</strong> To trigger the Get Quote modal from an Elementor Loop Grid or Portfolio card, simply set the button link to <span class="rawnaq-copy-badge" data-copy="#rawnaq-get-quote">#rawnaq-get-quote</span> and add custom attributes like <span class="rawnaq-copy-badge" data-copy='data-gq-project="Villa 101"'>data-gq-project="Villa 101"</span>.
                                </div>
                            </div>
                        </div>

                        <!-- PRO MODULE 2: SERVICES & PRICING CALCULATOR -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #d97706, #b45309); color: #fff;">
                                        <span class="dashicons dashicons-calculator"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '2. Services & Interactive Pricing Calculator', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Pro Enterprise', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Interactive estimate builder with 7 industry presets, scope sliders, promo codes, currencies & quote bridge.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'The Services & Pricing Calculator allows your clients to build custom project estimates in real time, choose service tiers, toggle add-on options, apply promo codes, switch currencies, and seamlessly bridge their calculation into the Get Quote system.', 'rawnaq' ); ?></p>

                                <h4><?php esc_html_e( '7 Ready-to-Use Industry Presets:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>1. Interior Design & Architecture:</strong> Calculates area (sq ft / sq m), residential vs commercial packages, 3D visualization add-ons, and site supervision.</li>
                                    <li><strong>2. Software & Web Development:</strong> Calculates app pages/screens, MVP vs Enterprise tiers, API integrations, and ongoing maintenance.</li>
                                    <li><strong>3. Marketing & SEO:</strong> Calculates monthly budget, organic search optimization, PPC management, and content creation add-ons.</li>
                                    <li><strong>4. Photography & Video Production:</strong> Calculates shooting hours, commercial licensing, drone footage, and rush color grading.</li>
                                    <li><strong>5. Construction & Renovation:</strong> Calculates floor area, structural tier levels, premium material add-ons, and permits.</li>
                                    <li><strong>6. Event & Wedding Planning:</strong> Calculates guest count, decor tier, catering coordination, and audiovisual staging.</li>
                                    <li><strong>7. Custom / General Agency:</strong> Fully customizable blank canvas for any subscription, service, or product package.</li>
                                </ul>

                                <h4><?php esc_html_e( 'Dynamic Calculation Features:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Dynamic Scope Slider:</strong> Live slider with custom minimum, maximum, step, base price, and unit rate (Formula: <code>Total = Base + (Metric Value × Rate)</code>).</li>
                                    <li><strong>Tier Radio Cards & Add-on Repeaters:</strong> Unlimited tiers (Standard, Pro, Enterprise) and checkbox add-ons with fixed or percentage pricing.</li>
                                    <li><strong>Quantity Stepper:</strong> Incremental counter for rooms, pages, or units with instant multiplier calculation.</li>
                                    <li><strong>Urgency Speed Multiplier:</strong> Offers Standard (1.0x), Express (1.25x), and Rush (1.5x) project turnaround speeds.</li>
                                    <li><strong>Promo Code Engine:</strong> Validates coupons (e.g. <code>SAVE20</code>, <code>FLAT50</code>) with percentage or flat discounts, minimum spend rules, and expiry dates.</li>
                                    <li><strong>Multi-Currency Switcher:</strong> Real-time conversion between USD, EUR, GBP, SAR, AED, BDT, and custom currencies.</li>
                                    <li><strong>1-Click Get Quote Bridge:</strong> Clients can click "Get Official Quote" to open the quote modal with their exact calculated breakdown, tier, and total price pre-populated!</li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 3: MULTI-LAYER SPATIAL SPEC SLIDER -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff;">
                                        <span class="dashicons dashicons-images-alt2"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '3. Multi-Layer Spatial Spec Slider', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Spatial Innovation', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Multi-layer Before/After/CAD compare slider, 2x inspection loupe lens, interactive hotspot pins & quote bridge.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Goes far beyond ordinary 2-image before/after sliders. Allows stacking unlimited architectural layers (e.g., As-Built Site ➔ 3D Photoreal Render ➔ Structural CAD / Night Lighting Blueprint) with interactive hotspot pins and precision zoom.', 'rawnaq' ); ?></p>

                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Multi-Layer Stacking:</strong> Stack Base Underlay + multiple Overlay layers with interactive layer switcher pill navigation.</li>
                                    <li><strong>Magnifying Inspection Lens:</strong> Circular 2x precision optical loupe that follows mouse/touch cursor for zooming into architectural joints, materials, and textures.</li>
                                    <li><strong>Hotspot Callout Pins:</strong> Place custom coordinate pins on any layer with title, spec badges, dimensions, material tags, and direct "Inquire about this spec" buttons.</li>
                                    <li><strong>Dual Layout Modes:</strong> Split Slider (Horizontal or Vertical with glassmorphic handle) or Side-by-Side Synchronized comparison.</li>
                                    <li><strong>Zero Bloat:</strong> 100% vanilla JavaScript with GPU hardware-accelerated clipping masks and pointer capture.</li>
                                </ul>

                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> Search for <em>Spatial Spec Slider (Pro)</em> in the widget panel.</li>
                                    <li><strong>Gutenberg Block:</strong> Add <em>Multi-Layer Spatial Slider</em> block with live preview and inspector controls.</li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_spatial_slider]">[rawnaq_spatial_slider]</span> or <span class="rawnaq-copy-badge" data-copy='[rawnaq_spatial_slider mode="horizontal" lens="true"]'>[rawnaq_spatial_slider mode="horizontal" lens="true"]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 4: DYNAMIC SPATIAL MOODBOARD BUILDER -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #8b5cf6, #6d28d9); color: #fff;">
                                        <span class="dashicons dashicons-art"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '4. Dynamic Spatial Moodboard & Finishes Palette', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Spatial Innovation', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Interactive client material palette builder, finish specs, high-res spec sheet export & quote integration.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'An interactive material curation workspace for architects and interior designers. Clients can explore textures, finishes, eco-certifications, and price indices, assemble custom schemes, and download formal finish schedules.', 'rawnaq' ); ?></p>

                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Material Swatch Catalog:</strong> Marble, timber, metals, fabrics, acoustic panels with high-res textures, hex codes, and manufacturer references.</li>
                                    <li><strong>Interactive Canvas Layouts:</strong> Freeform Board, Masonry Grid, Split Contrast, and Hero Palette arrangements.</li>
                                    <li><strong>Material Metadata Inspector:</strong> Shows finish type (Polished, Honed, Brushed), durability rating, sustainability badges, and price tier ($–$$$$).</li>
                                    <li><strong>Specification Sheet Export:</strong> Instant 1-click print-ready PDF and high-res image export complete with material swatch legends and color codes.</li>
                                    <li><strong>Lead Bridge:</strong> Clients can click "Estimate this Palette" to transfer their chosen finishes into the Get Quote discovery wizard.</li>
                                </ul>

                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> Add <em>Spatial Moodboard & Palette (Pro)</em> widget to showcase design collections.</li>
                                    <li><strong>Gutenberg Block:</strong> Add <em>Spatial Moodboard & Palette</em> block with customizable swatches and live canvas.</li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_moodboard]">[rawnaq_moodboard]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 5: INTERACTIVE VECTOR MAP & PROJECT PINBOARD -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #10b981, #047857); color: #fff;">
                                        <span class="dashicons dashicons-location-alt"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '5. Interactive Vector Map & Global Project Pinboard', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Spatial Innovation', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Zero-API vector SVG global maps (World, GCC, Europe, USA, BD, Dubai), pulse radar pins & project popups.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Showcase global architectural footprint without loading heavy Google Maps or Mapbox scripts. Pure vector SVG with smooth pan/zoom, sector filter pills, and pulse radar pins.', 'rawnaq' ); ?></p>

                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>6 Built-in Vector Projections:</strong> World, GCC / Middle East, Europe, North America, Bangladesh, and Dubai Urban Districts.</li>
                                    <li><strong>Zero External API Keys:</strong> Completely self-contained SVG geometry for instant 100/100 PageSpeed scores.</li>
                                    <li><strong>Category Filter Pills:</strong> Instant filtering by sector (Luxury Residential, Commercial Towers, Hospitality, Cultural, Masterplans).</li>
                                    <li><strong>Project Preview Popovers:</strong> Click or hover pins to reveal project imagery, area footprint, completion year, and Case-Study links.</li>
                                    <li><strong>Interactive Radar Locator:</strong> Mini-map locator overview and smooth zoom/pan controls with touch support.</li>
                                </ul>

                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> Add <em>Global Project Pinboard (Pro)</em> widget with full pin repeater controls.</li>
                                    <li><strong>Gutenberg Block:</strong> Add <em>Project Map & Pinboard</em> block with map projection selector and category badges.</li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy='[rawnaq_project_pinboard map="world"]'>[rawnaq_project_pinboard map="world"]</span> (Supported maps: <code>world</code>, <code>gcc</code>, <code>europe</code>, <code>north-america</code>, <code>bangladesh</code>, <code>dubai</code>)</li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 6: INTERACTIVE ROI & COST-SAVINGS PAYBACK VISUALIZER -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #f59e0b, #b45309); color: #fff;">
                                        <span class="dashicons dashicons-chart-area"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '6. Interactive ROI & Cost-Savings Payback Visualizer', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Conversion Engine', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Real-time financial payback curve, crossover break-even crossover points, inflation adjustment & quote bridge.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Converts analytical enterprise clients by visually proving the long-term ROI of architectural upgrades, green building retrofits, solar installations, and high-spec turnkey fitouts.', 'rawnaq' ); ?></p>

                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Dynamic Vector Payback Curve:</strong> Pure SVG chart displaying Upfront Cost vs Cumulative Savings over 5 to 15 years with smooth Bézier curves.</li>
                                    <li><strong>Break-Even Crossover Detection:</strong> Calculates the exact year and month of investment payback with a glowing visual milestone badge.</li>
                                    <li><strong>4 Industry Preset Calculators:</strong> Green Architecture & HVAC, Solar PV / Energy Efficiency, Commercial Fitout Productivity, and Turnkey Renovation Yield.</li>
                                    <li><strong>Customizable Variable Inputs:</strong> Area size, initial cost/sqft, annual savings rate, utility inflation factor, and currency symbol.</li>
                                    <li><strong>1-Click Lead Lock-in:</strong> Pre-fills ROI calculations and payback timeframe directly into the Get Quote lead form.</li>
                                </ul>

                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> Add <em>ROI & Payback Visualizer (Pro)</em> widget with live graph color and formula settings.</li>
                                    <li><strong>Gutenberg Block:</strong> Add <em>ROI Payback Visualizer</em> block with formula presets and interactive sliders.</li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy='[rawnaq_roi_calculator mode="energy"]'>[rawnaq_roi_calculator mode="energy"]</span> (Presets: <code>energy</code>, <code>turnkey</code>, <code>solar</code>, <code>commercial</code>)</li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 7: 360 SPATIAL PANORAMA & 3D VIEWER -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #ec4899, #be185d); color: #fff;">
                                        <span class="dashicons dashicons-visibility"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '7. 360° Spatial Panorama & Lightweight GLTF 3D Viewer', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Spatial Innovation', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Zero-dependency WebGL equirectangular VR viewer, 3D GLTF model orbit, gyro mobile support & spherical hotspots.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'A performance-optimized 3D spatial viewer featuring an in-house WebGL GLSL equirectangular fragment shader for 360° virtual tours and a seamless GLTF/GLB 3D model orbit viewer.', 'rawnaq' ); ?></p>

                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Pure WebGL Shader Engine:</strong> Zero heavy 300KB+ external libraries. Renders 360° panoramas with ultra-fast startup and 60fps framerates.</li>
                                    <li><strong>Spherical Hotspot Callouts:</strong> Place hotspots anchored in <code>(yaw, pitch)</code> coordinates that billboard and open spatial popovers or quote triggers.</li>
                                    <li><strong>GLTF / GLB 3D Model Mode:</strong> Orbit, zoom, and inspect architectural 3D models with HDR lighting, auto-spin, and pitch limits.</li>
                                    <li><strong>Mobile Gyroscope & Fullscreen:</strong> Enable VR device motion tracking for mobile visitors and immersive fullscreen view.</li>
                                    <li><strong>Inertia & Touch Gestures:</strong> Smooth momentum dragging with bounded pointer capture.</li>
                                </ul>

                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> Add <em>360° Panorama & 3D Viewer (Pro)</em> widget and toggle between Panorama and 3D Model modes.</li>
                                    <li><strong>Gutenberg Block:</strong> Add <em>360° Panorama & 3D Viewer</em> block with hotspot repeaters and auto-spin controls.</li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy='[rawnaq_spatial_3d mode="panorama"]'>[rawnaq_spatial_3d mode="panorama"]</span> or <span class="rawnaq-copy-badge" data-copy='[rawnaq_spatial_3d mode="model3d"]'>[rawnaq_spatial_3d mode="model3d"]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 8: LIVE CLIENT PROJECT MILESTONE TRACKER -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #06b6d4, #0891b2); color: #fff;">
                                        <span class="dashicons dashicons-calendar-alt"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '8. Live Client Project Milestone Tracker', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Client Portal', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Client project portal, overall completion gauge, weekly on-site photo stream & PM direct connect.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'A modern client-facing project tracker portal that builds trust and transparency for luxury residential and commercial architecture projects during active construction.', 'rawnaq' ); ?></p>

                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Project Completion Gauge:</strong> Radial and linear completion meters showing real-time overall construction progress (e.g. 74% Complete).</li>
                                    <li><strong>Structured Milestone Timeline:</strong> Discovery ➔ Blueprint Approval ➔ Structural MEP ➔ Interior Fitout ➔ Final Handover with status badges (Completed, In Progress, Upcoming).</li>
                                    <li><strong>On-Site Photo Stream & Logs:</strong> Supervisor date-tagged photo updates showing weekly construction milestones with lightbox view.</li>
                                    <li><strong>Project Manager Quick Connect:</strong> Dedicated direct WhatsApp and phone call buttons to the assigned lead architect.</li>
                                    <li><strong>Change-Order Request Modal:</strong> Allows clients to submit scope variations and revision requests directly from their portal.</li>
                                </ul>

                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> Add <em>Client Milestone Tracker (Pro)</em> widget to build private client progress dashboards.</li>
                                    <li><strong>Gutenberg Block:</strong> Add <em>Client Milestone Tracker</em> block with dynamic milestone repeater controls.</li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_milestone_tracker]">[rawnaq_milestone_tracker]</span> or <span class="rawnaq-copy-badge" data-copy='[rawnaq_milestone_tracker project_id="PRJ-101"]'>[rawnaq_milestone_tracker project_id="PRJ-101"]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 9: ARCHITECTURAL FLOOR PLAN & SPACE NAVIGATOR -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #4f46e5, #3730a3); color: #fff;">
                                        <span class="dashicons dashicons-layout"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '9. Architectural Floor Plan & Space Zoning Navigator', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Spatial Innovation', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Interactive 2D/3D blueprint explorer, layer toggles, multi-room footprint calculator, VR teleport & A4 export.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'An enterprise spatial exploration engine built for architectural studios, interior fitout agencies, and luxury real estate developers. Allows visitors to navigate multi-story plans, switch between 2D CAD blueprints and 3D axonometric isometric views, toggle architectural layers, calculate live multi-room footprints, measure distances, teleport to 360° VR spaces, and export A4 specification schedules.', 'rawnaq' ); ?></p>

                                <h4><?php esc_html_e( '6 Advanced Enterprise Maturity Features:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>1. 2D Blueprint vs 3D Isometric View Mode Switcher:</strong> Instant live toggle between technical 2D CAD schematics and 3D Axonometric Isometric perspective projections with seamless asset swapping.</li>
                                    <li><strong>2. Floating Architectural Layer Toggles:</strong> Glassmorphic layer control panel allowing clients to toggle <em>Dimensions & Grid</em>, <em>Furniture Layout</em>, <em>Electrical & Lighting</em>, and <em>Zoning Highlights</em> on demand.</li>
                                    <li><strong>3. Multi-Room Selection & Live Footprint Calculator:</strong> Multi-select mode with sticky bottom aggregation bar calculating combined area (sq ft / m²) and turnkey fitout budget ranges ($25–$45/sqft) with direct quote wizard bridge.</li>
                                    <li><strong>4. Direct 360° VR Room Teleport Bridge:</strong> Dedicated "360° VR Teleport" button situated on inspection renders that smoothly transitions directly into Sprint 5’s <code>spatial-3d</code> panorama viewer.</li>
                                    <li><strong>5. Interactive Digital Tape Measure / Ruler Tool:</strong> Precision point-to-point Euclidean distance ruler tool with dynamic SVG dimension lines displaying live calibrated distances in both feet (ft) and meters (m).</li>
                                    <li><strong>6. 1-Click A4 Architectural Spec Sheet Export:</strong> High-resolution printable stylesheet converting blueprint graphics, room zoning schedules, and finish specifications into a clean landscape A4 PDF document.</li>
                                </ul>

                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> Search for <em>Floor Plan & Space Navigator (Pro)</em> in the widget panel with full repeaters for levels, room zones, 3D renders, and VR links.</li>
                                    <li><strong>Gutenberg Block:</strong> Add <em>Architectural Floor Plan Navigator</em> block with live editor canvas mock and sidebar inspector controls.</li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_floorplan]">[rawnaq_floorplan]</span> or <span class="rawnaq-copy-badge" data-copy='[rawnaq_floorplan show_filter="true" show_zoom="true"]'>[rawnaq_floorplan show_filter="true" show_zoom="true"]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 10: GLOBAL PROJECT MAP & GEO-LOCATOR -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff;">
                                        <span class="dashicons dashicons-location-alt"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '10. Global Project Map & Vector Geo-Locator', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Showcase · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Zero-API vector SVG world map with pulse beacons, sector filters & floating Bento preview cards.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Showcase your international architectural commissions and landmark projects across the globe with a high-performance vector SVG map without loading heavy external Google Maps or Mapbox scripts.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Pulsing Geo-Beacons:</strong> Animated radar pins with category colors (Commercial, Residential, Hospitality, Civic).</li>
                                    <li><strong>Floating Bento Cards:</strong> Hover or click reveals project thumbnail, valuation, footprint sqft, and direct case study links.</li>
                                    <li><strong>Dual Modes:</strong> Interactive SVG Map Canvas and synchronized split-directory list view.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Global Project Map (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/global-project-map</code></li>
                                    <li><strong>Divi Module:</strong> <code>rawnaq_global_project_map</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_global_map]">[rawnaq_global_map]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 11: BOQ & MATERIAL ESTIMATOR TABLE -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #d97706, #92400e); color: #fff;">
                                        <span class="dashicons dashicons-calculator"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '11. Interactive BOQ & Material Estimator Table', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Estimation · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Itemized Bill of Quantities construction cost scheduler with safety contingencies & PDF export.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Empower clients and contractors to customize construction line items, trade breakdown subtotals, safety contingencies, and statutory taxes with real-time preliminary budget updates.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Trade Breakdown:</strong> Substructure, Superstructure, MEP Engineering, Luxury Interior Joinery, and Finishes.</li>
                                    <li><strong>Live Modifiers:</strong> Dynamic contingency slider (0% to 20%) and VAT calculation.</li>
                                    <li><strong>Export Suite:</strong> 1-Click Print / PDF Schedule and CSV spreadsheet download.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>BOQ & Material Estimator Table (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/boq-estimator</code></li>
                                    <li><strong>Divi Module:</strong> <code>rawnaq_boq_estimator</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_boq_estimator]">[rawnaq_boq_estimator]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 12: TEAM SKILL RADAR & BOOKING DRAWER -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #6366f1, #4338ca); color: #fff;">
                                        <span class="dashicons dashicons-businessperson"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '12. Team Skill Radar & Booking Drawer', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Authority · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Leadership showcase with interactive SVG hexagon skill radars, vCard download & booking drawer.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Showcase principal architects, design directors, and structural consultants with interactive SVG radar polygons, credential metrics, and slide-out consultation drawers.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>SVG Hexagon Radar:</strong> Visualizes competency across Spatial Planning, Structural Feasibility, Sustainable Design, BIM/Revit, and Luxury Finishes.</li>
                                    <li><strong>1-Click vCard (.vcf):</strong> Instant phone contact download for high-net-worth clients.</li>
                                    <li><strong>Consultation Drawer:</strong> Direct booking request sliding panel prefilled with selected architect profile.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Team Skill Radar (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/team-radar</code></li>
                                    <li><strong>Divi Module:</strong> <code>rawnaq_team_radar</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_team_radar]">[rawnaq_team_radar]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 13: SCOPE MATRIX & DELIVERABLES COMPARISON -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #10b981, #059669); color: #fff;">
                                        <span class="dashicons dashicons-grid-view"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '13. Scope Matrix & Deliverables Comparison', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Matrix · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Multi-tier contract deliverable comparison table with milestone phases, tooltips & quote prefill.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'A transparent contract matrix comparing Concept, Executive Construction, and Turnkey EPC packages across every project phase.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Phase Breakdown:</strong> Feasibility, Technical Engineering, Permits, and Turnkey Execution.</li>
                                    <li><strong>Interactive Tooltips:</strong> Clear architectural glossary explaining BIM models, MEP dossiers, and SNAG inspections.</li>
                                    <li><strong>Mobile Column Switcher:</strong> Clean responsive tabbed selector for smartphone viewports.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Scope Matrix & Comparison (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/scope-matrix</code></li>
                                    <li><strong>Divi Module:</strong> <code>rawnaq_scope_matrix</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_scope_matrix]">[rawnaq_scope_matrix]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 14: ECO-EFFICIENCY & SUSTAINABILITY AUDIT CARD -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #059669, #047857); color: #fff;">
                                        <span class="dashicons dashicons-heart"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '14. Eco-Efficiency & Sustainability Audit Card', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Sustainability · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Green building energy calculator with LEED/BREEAM scoring, carbon offset & utility savings.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Simulate thermal envelope upgrades, solar PV generation, and projected LEED certification ROI in real-time.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Interactive Parameters:</strong> Floor Area slider, R-Value Insulation tiers, High-Performance Glazing, and Rooftop Solar PV array (kWp).</li>
                                    <li><strong>Radial SVG Eco-Gauge:</strong> Live Eco Score (0–100) and LEED Level predictor (Certified, Silver, Gold, Platinum).</li>
                                    <li><strong>Financial & Ecological Impact:</strong> Calculates annual utility savings ($), 25-year lifetime value, CO2 offset tons, and tree equivalents.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Eco-Efficiency & Sustainability Audit (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/eco-audit</code></li>
                                    <li><strong>Divi Module:</strong> <code>rawnaq_eco_audit</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_eco_audit]">[rawnaq_eco_audit]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 15: CLIENT AUDIO-VISUAL STORY SHOWCASE -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #ec4899, #be185d); color: #fff;">
                                        <span class="dashicons dashicons-format-audio"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '15. Client Audio-Visual Story & Waveform Showcase', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Story · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'High-trust client voice notes with interactive 36-bar audio waveform player & commission metrics.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Authentic client voice note testimonial showcase with interactive waveform audio playback, client commission tags, and project outcome metrics.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Interactive Waveform:</strong> 36-bar animated waveform player with click-to-seek scrubbing and time tracking.</li>
                                    <li><strong>Commission Footprint:</strong> Highlights location, scope valuation ($), project title, and verified client badge.</li>
                                    <li><strong>Lead Synergy:</strong> 1-Click "Request Similar Scope Quote" prefilling story context into the lead funnel.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Audio Story & Testimonial Showcase (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/audio-testimonial</code></li>
                                    <li><strong>Divi Module:</strong> <code>rawnaq_audio_testimonial</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_audio_testimonial]">[rawnaq_audio_testimonial]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 16: FAST-TRACK VS BUDGET TRADE-OFF SIMULATOR -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #d97706, #b45309); color: #fff;">
                                        <span class="dashicons dashicons-clock"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '16. Fast-Track vs Budget Trade-off Simulator', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Simulation · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Project schedule acceleration velocity against resource allocation and net economic value.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'A dynamic financial and project management modeler allowing enterprise clients to simulate fast-tracking project delivery speeds against contractor shift costs.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Schedule Velocity:</strong> Target duration slider from 6 to 48 months with live speedup percentages.</li>
                                    <li><strong>Shift Allocation:</strong> Standard 8h single shift, 16h double shift, and 24/7 continuous triple shift.</li>
                                    <li><strong>Net Economic Gain:</strong> Computes early commercial revenue / avoided holding costs vs acceleration fee.</li>
                                    <li><strong>Compressed Gantt Visualizer:</strong> Dynamic critical path bars showing real-time timeline compression.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Fast-Track vs Budget Simulator (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/timeline-budget-simulator</code></li>
                                    <li><strong>Divi Module:</strong> <code>rawnaq_timeline_budget_simulator</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_timeline_budget_simulator]">[rawnaq_timeline_budget_simulator]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 17: 3D SUNLIGHT & SHADOW SIMULATOR -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff;">
                                        <span class="dashicons dashicons-lightbulb"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '17. 3D Sunlight & Shadow Path Simulator', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Solar · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Real-time solar trajectory, daylight penetration, golden hour ambient glow, and dynamic shadow casting.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Interactive architectural solar path simulator calibrated to real-world solar azimuth angles, seasonal solstices, and dynamic shadow projections.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>24-Hour Solar Scrubber:</strong> Smooth crossfading between morning sunrise, zenith midday, golden hour sunset, and night lighting layers.</li>
                                    <li><strong>Solstice Modes:</strong> Summer Solstice (78° high zenith), Equinox (55° balanced), and Winter Solstice (32° elongated low shadow angle).</li>
                                    <li><strong>Solar Azimuth Dial & Lux Meter:</strong> Live compass needle rotation, daylight illuminance (Lux), and UV index metrics.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Sunlight & Shadow Simulator (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/sunlight-simulator</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_sunlight_simulator]">[rawnaq_sunlight_simulator]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 18: HIGH-RISE STACKING PLAN & CUTAWAY -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #4f46e5, #3730a3); color: #fff;">
                                        <span class="dashicons dashicons-building"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '18. High-Rise Stacking Plan & Cutaway Explorer', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Tower · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Interactive building elevation cross-section stacker with unit inventory availability and live reservation.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'The essential presale and leasing tool for high-rise residential towers, commercial headquarters, and mixed-use developments.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Multi-Level Tower Stacker:</strong> Interactive vertical plate navigation with hover highlights and smooth inspection transitions.</li>
                                    <li><strong>Cutaway Detail Card:</strong> 3D isometric cutaways, floor gross area, ceiling clearances, price guides, and inventory status badges.</li>
                                    <li><strong>Usage Category Filters:</strong> Instant filtering by Residential, Commercial Offices, and Sky Deck Amenities.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Building Stacking Plan & Cutaway (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/building-stacker</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_building_stacker]">[rawnaq_building_stacker]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 19: LIVE MATERIAL FINISHES & ROOM RESTYLER -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #ec4899, #be185d); color: #fff;">
                                        <span class="dashicons dashicons-art"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '19. Live Material Finishes & Room Restyler', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Palette · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Clickable surface hotspots on photoreal room perspectives to live-swap luxury marble, timber & millwork finishes.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Real-time interior room customizer enabling clients to test luxury material combinations before construction begins.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Surface Hotspots:</strong> Interactive pulsing beacons over flooring, feature wall millwork, and island countertops.</li>
                                    <li><strong>Material Swatch Drawer:</strong> Live swatch palette with manufacturer SKUs, texture previews, and unit pricing ($/sqft).</li>
                                    <li><strong>Running Budget Schedule:</strong> Computes cumulative material palette cost range and prefills lead specifications.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Live Material & Room Restyler (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/material-restyler</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_material_restyler]">[rawnaq_material_restyler]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 20: PROJECT TIME-LAPSE & DRONE PROGRESSION SCRUBBER -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #06b6d4, #0891b2); color: #fff;">
                                        <span class="dashicons dashicons-video-alt3"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '20. Project Time-Lapse & Drone Progression Scrubber', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Progress · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Interactive 365-day construction timeline scrubber with high-res drone shots and site telemetry logs.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Interactive construction progression portal showcasing site evolution from groundbreaking foundation to luxury turnkey handover.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Timeline Milestone Scrubber:</strong> Drag slider across construction days with automatic milestone snapping.</li>
                                    <li><strong>Drone Telemetry HUD:</strong> Displays current phase, days elapsed, completion percentage, and supervisor notes.</li>
                                    <li><strong>Playback Speeds:</strong> Auto-play timelapse animation with 1x, 2x, and 4x speed toggles.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Time-Lapse & Drone Progression (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/timelapse-scrubber</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_timelapse_scrubber]">[rawnaq_timelapse_scrubber]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 21: LEED NET-ZERO & CARBON OFFSET SCORECARD -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #10b981, #059669); color: #fff;">
                                        <span class="dashicons dashicons-chart-pie"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '21. LEED Net-Zero & Carbon Offset Scorecard', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'ESG · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Interactive ESG green building scorecard with Solar BIPV, Geothermal, and live annual power savings.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Simulate green building technologies to project ESG compliance, annual energy savings, and LEED certification ratings.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>6 Green System Toggles:</strong> Solar Photovoltaic BIPV, Low-E Argon Glazing, Geothermal HVAC, Rainwater Harvesting, Living Bio-Roof, and AI Smart BMS.</li>
                                    <li><strong>Financial ROI & Savings:</strong> Real-time annual power savings ($/yr), 10-year cumulative projections, and green tax credits.</li>
                                    <li><strong>Environmental Metrics:</strong> Carbon offset tons (CO₂/yr), trees planted equivalent, and LEED Platinum/Gold badge.</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>LEED & Net-Zero ESG Calculator (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/sustainability-scorecard</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_sustainability_scorecard]">[rawnaq_sustainability_scorecard]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- PRO MODULE 22: ROOM ACOUSTIC & SOUND ISOLATION SIMULATOR -->
                        <div class="rawnaq-doc-card is-pro" data-category="pro">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: linear-gradient(135deg, #8b5cf6, #6d28d9); color: #fff;">
                                        <span class="dashicons dashicons-controls-volumeon"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '22. Room Acoustic & Sound Isolation Simulator', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-pro"><?php esc_html_e( 'Audio · Pro', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Interactive room acoustic wave dampening simulation with RT60 reverberation decay & STC ratings.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Acoustic architecture engineering visualizer for private screening cinemas, executive glass boardrooms, and recording suites.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'Key Capabilities:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Animated Sound Wave Pulse:</strong> Emit virtual sound pulses to visualize reverberation decay and wall dampening.</li>
                                    <li><strong>4 Treatment Toggles:</strong> Micro-perforated timber panels, laminated acoustic glazing, floating floor, and drop-seal doors.</li>
                                    <li><strong>Acoustic Telemetry:</strong> RT60 reverberation time (seconds), Sound Transmission Class (STC score), and Speech Clarity Index (STI).</li>
                                </ul>
                                <h4><?php esc_html_e( 'Shortcode & Builder Usage:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Elementor:</strong> <em>Room Acoustic & Sound Simulator (Pro)</em> widget.</li>
                                    <li><strong>Gutenberg Block:</strong> <code>rawnaq-pro/acoustic-visualizer</code></li>
                                    <li><strong>Shortcode:</strong> <span class="rawnaq-copy-badge" data-copy="[rawnaq_acoustic_visualizer]">[rawnaq_acoustic_visualizer]</span></li>
                                </ul>
                            </div>
                        </div>

                        <!-- FREE MODULE 1: SMART FORM -->
                        <div class="rawnaq-doc-card" data-category="free">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: #e6f3ef; color: var(--rq-accent-deep);">
                                        <span class="dashicons dashicons-feedback"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '23. Smart Form & WhatsApp Delivery', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-free"><?php esc_html_e( 'Core Feature', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Lightweight lead generation form with multi-step support, conditional logic, and WhatsApp template delivery.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Smart Form is Rawnaq’s lightweight lead capture form for agency and SMB sites. Submissions are delivered via email (wp_mail) and/or open WhatsApp with a prefilled message template.', 'rawnaq' ); ?></p>
                                <h4><?php esc_html_e( 'What you can configure:', 'rawnaq' ); ?></h4>
                                <ul>
                                    <li><strong>Field Types:</strong> Text, Email, Phone, Textarea, Select dropdown, Checkboxes, Date, Number, URL, Rating, and File uploads with multi-step grouping and "Show if" conditionals.</li>
                                    <li><strong>Spam Protection:</strong> Built-in silent honeypot + time trap prevents automated bot spam without irritating CAPTCHAs.</li>
                                    <li><strong>Template Placeholders:</strong> Use <code>{field_id}</code>, <code>{pageTitle}</code>, <code>{url}</code>, <code>{date}</code>, and <code>{time}</code> in your Email and WhatsApp message templates.</li>
                                </ul>
                            </div>
                        </div>

                        <!-- FREE MODULE 2: FLOATING DOCK MENU -->
                        <div class="rawnaq-doc-card" data-category="free">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: #e6f3ef; color: var(--rq-accent-deep);">
                                        <span class="dashicons dashicons-format-chat"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '24. Floating Dock Menu (WhatsApp Contact Mode)', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-free"><?php esc_html_e( 'Core Feature', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'macOS-style dock menu, multi-agent WhatsApp routing, business hours, and click counters.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Combines a macOS-style icon magnification dock with WhatsApp Contact Mode for business websites.', 'rawnaq' ); ?></p>
                                <ul>
                                    <li><strong>Multi-Agent Routing:</strong> Route inquiries to different team members (e.g. Sales, Support, Consultation) based on topic or schedule.</li>
                                    <li><strong>Business Hours & Timezone:</strong> Automatically display online status or off-hours message based on your company timezone.</li>
                                    <li><strong>Desktop QR Chooser:</strong> Visitors on desktop can scan a live QR code on their mobile phone or launch WhatsApp Web instantly.</li>
                                    <li><strong>Click Analytics:</strong> Built-in click counter tracks visitor interactions across all contact channels.</li>
                                </ul>
                            </div>
                        </div>

                        <!-- FREE MODULE 3: SCROLL SYNC TIMELINE -->
                        <div class="rawnaq-doc-card" data-category="free">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: #e6f3ef; color: var(--rq-accent-deep);">
                                        <span class="dashicons dashicons-backup"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '25. Scroll Sync Timeline', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-free"><?php esc_html_e( 'Core Feature', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Native CSS animation-timeline 60fps compositor scroll animations, CPT queries & Bento sync.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Flagship motion module. Uses native CSS animation-timeline: view() for compositor-thread 60fps animations with lightweight vanilla JS fallback.', 'rawnaq' ); ?></p>
                                <ul>
                                    <li>Supports horizontal & vertical layouts, RTL, media embeds, and CPT Query sources.</li>
                                    <li>Supports Named Timeline Sync with Bento Grid to highlight related cards as visitors scroll.</li>
                                </ul>
                            </div>
                        </div>

                        <!-- FREE MODULE 4: FLOW CHART & HUB DIAGRAM -->
                        <div class="rawnaq-doc-card" data-category="free">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: #e6f3ef; color: var(--rq-accent-deep);">
                                        <span class="dashicons dashicons-networking"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '26. Flow Chart & Hub Diagram', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-free"><?php esc_html_e( 'Core Feature', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Process flows, Org Trees from WP Users, 360° radial workflows, and PNG/SVG export.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Interactive tree structures, organizational charts, and radial process diagrams.', 'rawnaq' ); ?></p>
                                <ul>
                                    <li><strong>Flow Chart:</strong> Supports Org Trees, Process Flows, and Freeform nodes. Can dynamically build company org charts directly from WordPress Users. Includes high-res PNG / SVG export.</li>
                                    <li><strong>Hub Diagram:</strong> Radial workflow diagram connecting spokes to a center circle with responsive auto-timeline on mobile and glowing animated particle lines.</li>
                                </ul>
                            </div>
                        </div>

                        <!-- FREE MODULE 5: BENTO GRID, SCROLL STORY & TOC -->
                        <div class="rawnaq-doc-card" data-category="free">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: #e6f3ef; color: var(--rq-accent-deep);">
                                        <span class="dashicons dashicons-grid-view"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '27. Bento Grid, Scroll Story & Progress TOC', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-free"><?php esc_html_e( 'Core Feature', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'CSS Grid bento cards, Scrollytelling chapters, and auto-reading progress TOC indicator.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Advanced layout and interactive storytelling components.', 'rawnaq' ); ?></p>
                                <ul>
                                    <li><strong>Bento Grid:</strong> Modern CSS Grid marketing layouts with Elementor canvas drag-resize handles and Gutenberg InnerBlocks.</li>
                                    <li><strong>Scroll Story Chapters:</strong> Scrollytelling layout with sticky pinned media that swaps dynamically as each chapter enters view.</li>
                                    <li><strong>Scroll Progress + TOC:</strong> Live reading progress bar/ring with automatic H2–H4 heading index, search filter, and mobile floating action button.</li>
                                </ul>
                            </div>
                        </div>

                        <!-- FREE MODULE 6: CASE STUDY GRID -->
                        <div class="rawnaq-doc-card" data-category="free">
                            <div class="rawnaq-doc-card-header">
                                <div class="header-left">
                                    <div class="doc-icon-box" style="background: #e6f3ef; color: var(--rq-accent-deep);">
                                        <span class="dashicons dashicons-portfolio"></span>
                                    </div>
                                    <div class="header-titles">
                                        <h3><?php esc_html_e( '28. Case-Study Grid (Portfolio Engine)', 'rawnaq' ); ?> <span class="rawnaq-doc-badge badge-free"><?php esc_html_e( 'Core Feature', 'rawnaq' ); ?></span></h3>
                                        <p class="header-sub"><?php esc_html_e( 'Portfolio showcase with lightbox gallery, sector filters, NDA confidential masking & quote triggers.', 'rawnaq' ); ?></p>
                                    </div>
                                </div>
                                <span class="dashicons dashicons-arrow-down-alt2 rawnaq-card-toggle-icon"></span>
                            </div>
                            <div class="rawnaq-doc-card-body">
                                <p><?php esc_html_e( 'Structured portfolio showcase for AEC firms, agencies, and studios. Source projects from the built-in Case Studies CPT or manual repeaters.', 'rawnaq' ); ?></p>
                                <ul>
                                    <li>Supports multi-image lightbox sliders, sector & service filters, and client-side AJAX load more.</li>
                                    <li>NDA confidentiality toggles allow hiding sensitive budgets and client names on cards while keeping metadata in editor.</li>
                                    <li>Integrated "Discuss This Project" button that prefills project name and details directly into Get Quote modal or Smart Form.</li>
                                </ul>
                            </div>
                        </div>

                        <?php
                        /**
                         * Action hook for third-party or companion plugins to inject documentation cards.
                         */
                        do_action( 'rawnaq_admin_documentation_cards' );
                        ?>

                        <!-- NO RESULTS EMPTY STATE -->
                        <div id="rawnaq-docs-no-results" class="rawnaq-no-results">
                            <h4><?php esc_html_e( 'No matching documentation found', 'rawnaq' ); ?></h4>
                            <p><?php esc_html_e( 'Try searching with different keywords like "calculator", "quote", "shortcode", or clear your filter.', 'rawnaq' ); ?></p>
                        </div>

                    </div>

                    <!-- TAB: DOCK STATS -->
                    <div id="tab-dock-stats" class="tab-panel">
                        <h2><?php esc_html_e( 'Floating Dock Stats', 'rawnaq' ); ?></h2>
                        <p class="section-desc"><?php esc_html_e( 'Simple site-wide click counters for Floating Dock / WhatsApp Contact Mode. Enable tracking per widget.', 'rawnaq' ); ?></p>

                        <div class="grid-2" style="margin-bottom: 20px;">
                            <div class="rawnaq-card">
                                <h3 style="margin-top:0;"><?php esc_html_e( 'Total clicks', 'rawnaq' ); ?></h3>
                                <p class="dock-stat-big" id="dock-stat-total"><?php echo esc_html( (string) absint( $clicks['total'] ?? 0 ) ); ?></p>
                                <p class="section-desc" style="margin:0;">
                                    <?php
                                    if ( $clicks_updated ) {
                                        printf(
                                            /* translators: %s: localized datetime */
                                            esc_html__( 'Last update: %s', 'rawnaq' ),
                                            esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $clicks_updated ) )
                                        );
                                    } else {
                                        esc_html_e( 'No clicks recorded yet.', 'rawnaq' );
                                    }
                                    ?>
                                </p>
                            </div>
                            <div class="rawnaq-card">
                                <h3 style="margin-top:0;"><?php esc_html_e( 'Actions', 'rawnaq' ); ?></h3>
                                <p><?php esc_html_e( 'Reset clears all counters. This cannot be undone.', 'rawnaq' ); ?></p>
                                <button type="button" class="btn btn-save" id="btn-reset-dock-clicks"><?php esc_html_e( 'Reset Counters', 'rawnaq' ); ?></button>
                                <span class="save-status" id="dock-stats-status"></span>
                            </div>
                            <div class="rawnaq-card">
                                <h3 style="margin-top:0;"><?php esc_html_e( 'WhatsApp Status Override', 'rawnaq' ); ?></h3>
                                <p><?php esc_html_e( 'Force the WhatsApp dock online or offline site-wide without editing the widget\'s weekly schedule.', 'rawnaq' ); ?></p>
                                <select id="rawnaq-dock-status-override">
                                    <option value="auto" <?php selected( $dock_status_override, 'auto' ); ?>><?php esc_html_e( 'Auto (follow weekly schedule)', 'rawnaq' ); ?></option>
                                    <option value="online" <?php selected( $dock_status_override, 'online' ); ?>><?php esc_html_e( 'Force Online', 'rawnaq' ); ?></option>
                                    <option value="offline" <?php selected( $dock_status_override, 'offline' ); ?>><?php esc_html_e( 'Force Offline', 'rawnaq' ); ?></option>
                                </select>
                                <span class="save-status" id="dock-status-override-status"></span>
                            </div>
                        </div>

                        <div class="rawnaq-card">
                            <table class="system-table" id="dock-stats-table">
                                <tr>
                                    <td><strong><?php esc_html_e( 'FAB / main button', 'rawnaq' ); ?></strong></td>
                                    <td id="dock-stat-fab"><?php echo esc_html( (string) absint( $clicks['fab'] ?? 0 ) ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong><?php esc_html_e( 'Agent selected', 'rawnaq' ); ?></strong></td>
                                    <td id="dock-stat-agent"><?php echo esc_html( (string) absint( $clicks['agent'] ?? 0 ) ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong><?php esc_html_e( 'WhatsApp opened (Web / mobile)', 'rawnaq' ); ?></strong></td>
                                    <td id="dock-stat-web"><?php echo esc_html( (string) absint( $clicks['web'] ?? 0 ) ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong><?php esc_html_e( 'Desktop chooser shown (QR + Web)', 'rawnaq' ); ?></strong></td>
                                    <td id="dock-stat-chooser"><?php echo esc_html( (string) absint( $clicks['chooser'] ?? 0 ) ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong><?php esc_html_e( 'Secondary channel', 'rawnaq' ); ?></strong></td>
                                    <td id="dock-stat-secondary"><?php echo esc_html( (string) absint( $clicks['secondary'] ?? 0 ) ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong><?php esc_html_e( 'Classic dock item', 'rawnaq' ); ?></strong></td>
                                    <td id="dock-stat-classic"><?php echo esc_html( (string) absint( $clicks['classic'] ?? 0 ) ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong><?php esc_html_e( 'Offline diverted (lead / redirect)', 'rawnaq' ); ?></strong></td>
                                    <td id="dock-stat-offline"><?php echo esc_html( (string) absint( $clicks['offline'] ?? 0 ) ); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 4: SYSTEM INFO -->
                    <div id="tab-system" class="tab-panel">
                        <h2><?php esc_html_e( 'System Information', 'rawnaq' ); ?></h2>
                        <p class="section-desc"><?php esc_html_e( 'Review your site\'s parameters and configuration settings below.', 'rawnaq' ); ?></p>

                        <div class="rawnaq-card">
                            <table class="system-table">
                                <tr>
                                    <td><strong><?php esc_html_e( 'WordPress Version:', 'rawnaq' ); ?></strong></td>
                                    <td><?php echo esc_html( $wp_version ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong><?php esc_html_e( 'PHP Version:', 'rawnaq' ); ?></strong></td>
                                    <td><?php echo esc_html( $php_version ); ?></td>
                                </tr>
                                <tr>
                                    <td><strong><?php esc_html_e( 'Elementor Status:', 'rawnaq' ); ?></strong></td>
                                    <td>
                                        <span class="status-badge <?php echo $elementor_ok ? 'active' : 'inactive'; ?>">
                                            <?php echo esc_html( $elementor_active ); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong><?php esc_html_e( 'Gutenberg Status:', 'rawnaq' ); ?></strong></td>
                                    <td><span class="status-badge active"><?php esc_html_e( 'Compatible', 'rawnaq' ); ?></span></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </main>
            </div>
        </div>
        <?php
    }

    public function save_modules_via_ajax() {
        check_ajax_referer( 'rawnaq_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( esc_html__( 'Unauthorized user request.', 'rawnaq' ) );
        }

        // Do NOT use sanitize_text_field() on the serialized blob — it strips %XX
        // from jQuery.serialize() (e.g. %5B/%5D) and breaks parse_str(). Values are
        // whitelisted and sanitized below.
        $form_data = [];
        if ( isset( $_POST['form_data'] ) && is_string( $_POST['form_data'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Whitelist-sanitized after parse_str().
            $raw = wp_unslash( $_POST['form_data'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Whitelist-sanitized after parse_str().
            parse_str( $raw, $form_data );
        }

        $posted  = ( isset( $form_data['modules'] ) && is_array( $form_data['modules'] ) )
            ? $form_data['modules']
            : [];
        $allowed = function_exists( 'rawnaq_default_modules' )
            ? array_keys( rawnaq_default_modules() )
            : [ 'hub-diagram', 'tilt-card', 'scroll-timeline', 'floating-dock', 'flow-chart', 'scroll-progress-toc', 'bento-grid', 'scroll-story', 'smart-form', 'case-study-grid', 'material-calc', 'before-after' ];

        $sanitized_modules = [];
        foreach ( $allowed as $slug ) {
            $sanitized_modules[ $slug ] = ! empty( $posted[ $slug ] ) ? '1' : '0';
        }

        $settings            = get_option( 'rawnaq_settings', [] );
        if ( ! is_array( $settings ) ) {
            $settings = [];
        }
        $settings['modules'] = $sanitized_modules;
        $settings['default_wa_number']    = isset( $form_data['default_wa_number'] ) ? sanitize_text_field( $form_data['default_wa_number'] ) : '';
        $settings['recaptcha_site_key']   = isset( $form_data['recaptcha_site_key'] ) ? sanitize_text_field( $form_data['recaptcha_site_key'] ) : '';

        // Only update secret key if non-empty submitted; otherwise keep old value untouched.
        if ( isset( $form_data['recaptcha_secret_key'] ) && '' !== trim( (string) $form_data['recaptcha_secret_key'] ) ) {
            $settings['recaptcha_secret_key'] = sanitize_text_field( trim( (string) $form_data['recaptcha_secret_key'] ) );
        }

        $settings['turnstile_site_key'] = isset( $form_data['turnstile_site_key'] ) ? sanitize_text_field( $form_data['turnstile_site_key'] ) : '';
        if ( isset( $form_data['turnstile_secret_key'] ) && '' !== trim( (string) $form_data['turnstile_secret_key'] ) ) {
            $settings['turnstile_secret_key'] = sanitize_text_field( trim( (string) $form_data['turnstile_secret_key'] ) );
        }
        if ( isset( $form_data['spam_check'] ) ) {
            $settings['spam_check'] = 'recaptcha' === $form_data['spam_check'] ? 'recaptcha' : 'turnstile';
        }
        if ( isset( $form_data['project_page'] ) ) {
            $settings['project_page'] = '1' === (string) $form_data['project_page'] ? '1' : '0';
        }
        if ( isset( $form_data['look'] ) && array_key_exists( (string) $form_data['look'], rawnaq_look_options() ) ) {
            $settings['look'] = (string) $form_data['look'];
        }

        // Only update Mailchimp API key if non-empty submitted; otherwise keep old value untouched.
        if ( isset( $form_data['mailchimp_api_key'] ) && '' !== trim( (string) $form_data['mailchimp_api_key'] ) ) {
            $settings['mailchimp_api_key'] = sanitize_text_field( trim( (string) $form_data['mailchimp_api_key'] ) );
        }

        $settings['hubspot_portal_id']      = isset( $form_data['hubspot_portal_id'] ) ? sanitize_text_field( $form_data['hubspot_portal_id'] ) : '';
        $settings['sf_max_upload_mb']       = isset( $form_data['sf_max_upload_mb'] ) ? max( 1, min( 25, absint( $form_data['sf_max_upload_mb'] ) ) ) : 5;
        $settings['sf_delete_files_days']   = isset( $form_data['sf_delete_files_days'] ) ? absint( $form_data['sf_delete_files_days'] ) : 0;
        $settings['sf_delete_entries_days'] = isset( $form_data['sf_delete_entries_days'] ) ? absint( $form_data['sf_delete_entries_days'] ) : 0;
        update_option( 'rawnaq_settings', $settings );

        wp_send_json_success( esc_html__( 'Settings saved successfully!', 'rawnaq' ) );
    }

    /**
     * AJAX: Test Mailchimp API connection via GET /ping.
     */
    public function ajax_test_mailchimp() {
        check_ajax_referer( 'rawnaq_admin_nonce', 'security' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized user request.', 'rawnaq' ) ] );
        }

        $key = function_exists( 'rawnaq_smart_form_mailchimp_key' ) ? rawnaq_smart_form_mailchimp_key() : '';
        if ( ! empty( $_POST['key'] ) ) {
            $key = sanitize_text_field( wp_unslash( $_POST['key'] ) );
        }

        if ( ! $key ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Mailchimp API key is not configured.', 'rawnaq' ) ] );
        }

        $parts = explode( '-', $key );
        $dc    = end( $parts );
        if ( ! $dc || $dc === $key ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Invalid Mailchimp API key format (missing datacenter suffix, e.g. -us21).', 'rawnaq' ) ] );
        }

        $url = 'https://' . rawurlencode( $dc ) . '.api.mailchimp.com/3.0/ping';
        $res = wp_remote_get(
            $url,
            [
                'timeout' => 8,
                'headers' => [
                    'Authorization' => 'apikey ' . $key,
                ],
            ]
        );

        if ( is_wp_error( $res ) ) {
            wp_send_json_error( [ 'message' => sprintf( /* translators: %s: error message */ esc_html__( 'Connection failed: %s', 'rawnaq' ), $res->get_error_message() ) ] );
        }

        $code = wp_remote_retrieve_response_code( $res );
        $body = json_decode( wp_remote_retrieve_body( $res ), true );

        if ( 200 === $code && ! empty( $body['health_status'] ) ) {
            wp_send_json_success( [ 'message' => sprintf( /* translators: %s: health status message */ esc_html__( 'Mailchimp connected! (%s)', 'rawnaq' ), sanitize_text_field( $body['health_status'] ) ) ] );
        }

        $msg = $body['detail'] ?? ( $body['title'] ?? sprintf( /* translators: %d: HTTP status code */ esc_html__( 'HTTP %d response', 'rawnaq' ), $code ) );
        wp_send_json_error( [ 'message' => sprintf( /* translators: %s: error detail */ esc_html__( 'Mailchimp error: %s', 'rawnaq' ), sanitize_text_field( (string) $msg ) ) ] );
    }

    /**
     * AJAX: Send a test email to default recipient (admin_email).
     */
    public function ajax_test_email() {
        check_ajax_referer( 'rawnaq_admin_nonce', 'security' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized user request.', 'rawnaq' ) ] );
        }

        $to = sanitize_email( get_option( 'admin_email' ) );
        if ( ! $to ) {
            wp_send_json_error( [ 'message' => esc_html__( 'No admin email address configured in WordPress.', 'rawnaq' ) ] );
        }

        $subject = sprintf( /* translators: %s: site name */ __( '[%s] Smart Form Test Email', 'rawnaq' ), get_bloginfo( 'name' ) );
        $message = sprintf(
            /* translators: 1: site name, 2: formatted time */
            __( "Hello,\n\nThis is a test notification from %1\$s Smart Form sent at %2\$s.\n\nIf you received this message, your WordPress email delivery configuration is working correctly.", 'rawnaq' ),
            get_bloginfo( 'name' ),
            wp_date( 'Y-m-d H:i:s' )
        );

        $mail_err = '';
        $cb       = function( $wp_err ) use ( &$mail_err ) {
            if ( is_wp_error( $wp_err ) ) {
                $mail_err = $wp_err->get_error_message();
            }
        };
        add_action( 'wp_mail_failed', $cb );
        $sent = wp_mail( $to, $subject, $message, [ 'Content-Type: text/plain; charset=UTF-8' ] );
        remove_action( 'wp_mail_failed', $cb );

        if ( $sent ) {
            wp_send_json_success( [ 'message' => sprintf( /* translators: %s: email address */ esc_html__( 'Test email sent successfully to %s!', 'rawnaq' ), $to ) ] );
        } else {
            $err = $mail_err ?: __( 'wp_mail returned false. Please check your mail server configuration.', 'rawnaq' );
            wp_send_json_error( [ 'message' => sprintf( /* translators: %s: error message */ esc_html__( 'Email delivery failed: %s', 'rawnaq' ), esc_html( $err ) ) ] );
        }
    }

    /**
     * AJAX: Send a sample webhook payload with delivery ID and signature.
     */
    public function ajax_test_webhook() {
        check_ajax_referer( 'rawnaq_admin_nonce', 'security' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized user request.', 'rawnaq' ) ] );
        }

        $url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
        if ( ! $url ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Please enter a webhook URL to test.', 'rawnaq' ) ] );
        }

        if ( ! function_exists( 'rawnaq_smart_form_send_webhook' ) ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Smart Form webhook handler not found.', 'rawnaq' ) ] );
        }

        $sample_payload = [
            'subject' => __( '[Test] Rawnaq Smart Form Webhook Test', 'rawnaq' ),
            'form_id' => 'test-webhook-ping',
            'test'    => true,
            'fields'  => [
                'name'    => 'Rawnaq Test User',
                'email'   => 'test@example.com',
                'message' => 'This is a test webhook payload sent from Rawnaq settings dashboard.',
            ],
            'page'    => [
                'title' => get_bloginfo( 'name' ) . ' Settings',
                'url'   => admin_url( 'admin.php?page=rawnaq' ),
            ],
        ];

        $res = rawnaq_smart_form_send_webhook( $url, $sample_payload );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( [ 'message' => sprintf( /* translators: %s: error message */ esc_html__( 'Webhook test failed: %s', 'rawnaq' ), $res->get_error_message() ) ] );
        } else {
            wp_send_json_success( [ 'message' => esc_html__( 'Webhook delivered successfully! (HTTP 200)', 'rawnaq' ) ] );
        }
    }
}
