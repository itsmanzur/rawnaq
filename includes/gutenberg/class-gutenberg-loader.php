<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Rawnaq_Gutenberg_Loader {

    private $modules = [];

    public function __construct() {
        $this->modules = function_exists( 'rawnaq_get_modules' ) ? rawnaq_get_modules() : [];

        add_action( 'init', [ $this, 'register_blocks' ] );
        add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_assets' ] );
        add_action( 'enqueue_block_assets', [ $this, 'enqueue_canvas_assets' ] );
    }

    /**
     * Blocks: folder under blocks/ => module slug and render method.
     * Attributes, supports and assets live in each folder's block.json.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private $blocks = [
        'hub-diagram'         => [ 'hub-diagram', 'render_hub_diagram_block' ],
        'tilt-card'           => [ 'tilt-card', 'render_tilt_card_block' ],
        'scroll-timeline'     => [ 'scroll-timeline', 'render_scroll_timeline_block' ],
        'floating-dock'       => [ 'floating-dock', 'render_floating_dock_block' ],
        'flow-chart'          => [ 'flow-chart', 'render_flow_chart_block' ],
        'material-calc'       => [ 'material-calc', 'render_material_calc_block' ],
        'before-after'        => [ 'before-after', 'render_before_after_block' ],
        'scroll-progress-toc' => [ 'scroll-progress-toc', 'render_scroll_progress_toc_block' ],
        'bento-cell'          => [ 'bento-grid', 'render_bento_cell_block' ],
        'bento-grid'          => [ 'bento-grid', 'render_bento_grid_block' ],
        'scroll-story'        => [ 'scroll-story', 'render_scroll_story_block' ],
        'smart-form'          => [ 'smart-form', 'render_smart_form_block' ],
        'case-study-card'     => [ 'case-study-grid', '' ],
        'case-study-grid'     => [ 'case-study-grid', 'render_case_study_grid_block' ],
    ];

    public function register_blocks() {
        // Register shared assets early so the block.json style handles resolve.
        if ( class_exists( 'Rawnaq_Elements' ) ) {
            Rawnaq_Elements::get_instance()->register_shared_assets();
        }

        $this->register_editor_assets();

        add_filter( 'block_type_metadata', [ $this, 'translate_metadata_defaults' ] );
        foreach ( $this->blocks as $folder => $block ) {
            if ( ! rawnaq_is_module_enabled( $block[0] ) ) {
                continue;
            }
            $args = [];
            if ( $block[1] ) {
                $method = $block[1];
                $args['render_callback'] = function ( $attributes, $content = '', $instance = null ) use ( $method ) {
                    return $this->with_wrapper( $this->$method( $attributes, $content, $instance ) );
                };
            }
            register_block_type( RAWNAQ_PATH . 'blocks/' . $folder, $args );
        }
        remove_filter( 'block_type_metadata', [ $this, 'translate_metadata_defaults' ] );
    }

    /**
     * Editor scripts and styles named in the block.json files.
     */
    private function register_editor_assets() {
        $wp_deps = [ 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-hooks', 'wp-i18n' ];

        wp_register_script( 'rawnaq-block-lib', rawnaq_asset_url( 'js/block-lib.js' ), $wp_deps, RAWNAQ_VERSION, true );
        wp_add_inline_script( 'rawnaq-block-lib', 'window.rawnaqSiteLook = ' . wp_json_encode( rawnaq_site_look() ) . ';', 'before' );
        wp_register_style( 'rawnaq-block-lib', rawnaq_asset_url( 'css/block-lib.css' ), [ 'wp-components' ], RAWNAQ_VERSION );
        wp_register_style( 'rawnaq-blocks-editor', rawnaq_asset_url( 'css/blocks-editor.css' ), [], RAWNAQ_VERSION );

        wp_register_script(
            'rawnaq-block-tilt-card',
            rawnaq_asset_url( 'js/block-tilt-card.js' ),
            [ 'rawnaq-block-lib' ],
            RAWNAQ_VERSION,
            true
        );

        wp_register_script(
            'rawnaq-block-material-calc',
            rawnaq_asset_url( 'js/block-material-calc.js' ),
            [ 'rawnaq-block-lib', 'rawnaq-material-calc' ],
            RAWNAQ_VERSION,
            true
        );
        wp_register_script(
            'rawnaq-block-before-after',
            rawnaq_asset_url( 'js/block-before-after.js' ),
            [ 'rawnaq-block-lib', 'rawnaq-before-after' ],
            RAWNAQ_VERSION,
            true
        );
        if ( function_exists( 'rawnaq_ba_ratios' ) ) {
            wp_localize_script(
                'rawnaq-block-before-after',
                'rawnaqBeforeAfterBlock',
                [ 'ratios' => rawnaq_ba_ratios() ]
            );
        }
        wp_register_script(
            'rawnaq-block-hub-diagram',
            rawnaq_asset_url( 'js/block-hub-diagram.js' ),
            [ 'rawnaq-block-lib', 'rawnaq-hub-diagram' ],
            RAWNAQ_VERSION,
            true
        );

        wp_register_script(
            'rawnaq-block-flow-chart',
            rawnaq_asset_url( 'js/block-flow-chart.js' ),
            [ 'rawnaq-block-lib', 'rawnaq-flow-chart', 'wp-api-fetch' ],
            RAWNAQ_VERSION,
            true
        );

        wp_register_script(
            'rawnaq-block-scroll-timeline',
            rawnaq_asset_url( 'js/block-scroll-timeline.js' ),
            [ 'rawnaq-block-lib', 'wp-server-side-render' ],
            RAWNAQ_VERSION,
            true
        );

        wp_register_script(
            'rawnaq-block-scroll-story',
            rawnaq_asset_url( 'js/block-scroll-story.js' ),
            [ 'rawnaq-block-lib' ],
            RAWNAQ_VERSION,
            true
        );

        wp_register_script(
            'rawnaq-block-bento',
            rawnaq_asset_url( 'js/block-bento.js' ),
            [ 'rawnaq-block-lib', 'wp-api-fetch' ],
            RAWNAQ_VERSION,
            true
        );

        wp_register_script(
            'rawnaq-block-case-study',
            rawnaq_asset_url( 'js/block-case-study.js' ),
            [ 'rawnaq-block-lib', 'wp-server-side-render' ],
            RAWNAQ_VERSION,
            true
        );

        wp_register_script(
            'rawnaq-block-smart-form',
            rawnaq_asset_url( 'js/block-smart-form.js' ),
            [ 'rawnaq-block-lib' ],
            RAWNAQ_VERSION,
            true
        );

        if ( function_exists( 'rawnaq_smart_form_preset_options' ) ) {
            $sf_presets = [];
            foreach ( rawnaq_smart_form_preset_options() as $key => $label ) {
                $pack = rawnaq_smart_form_preset_for_elementor( $key );
                if ( empty( $pack['fields'] ) ) {
                    continue;
                }
                $fields = array_map(
                    static function ( $f ) {
                        // The block stores options one per line.
                        $f['options'] = implode( "\n", $f['options'] );
                        return array_intersect_key( $f, array_flip( [ 'id', 'type', 'label', 'placeholder', 'helpText', 'required', 'options', 'width', 'step', 'accept', 'maxMb', 'ratingMax' ] ) );
                    },
                    rawnaq_smart_form_normalize_fields( $pack['fields'] )
                );
                $sf_presets[ $key ] = [
                    'label'  => $label,
                    'fields' => $fields,
                ];
            }
            wp_localize_script(
                'rawnaq-block-smart-form',
                'rawnaqSmartFormBlock',
                [
                    'presets'        => $sf_presets,
                    'hasDefaultWa'   => function_exists( 'rawnaq_get_default_wa_number' ) && '' !== (string) rawnaq_get_default_wa_number(),
                    'recaptchaReady' => '' !== rawnaq_smart_form_spam_check()['service'],
                ]
            );
        }

        wp_register_script(
            'rawnaq-block-floating-dock',
            rawnaq_asset_url( 'js/block-floating-dock.js' ),
            [ 'rawnaq-block-lib' ],
            RAWNAQ_VERSION,
            true
        );

        if ( function_exists( 'rawnaq_dock_timezone_options' ) ) {
            $dock_zones = [];
            foreach ( rawnaq_dock_timezone_options() as $value => $label ) {
                $dock_zones[] = [
                    'value' => (string) $value,
                    'label' => $label,
                ];
            }
            wp_localize_script(
                'rawnaq-block-floating-dock',
                'rawnaqDockBlock',
                [
                    'timezones'     => $dock_zones,
                    'defaultAvatar' => rawnaq_asset_url( 'img/default-avatar.svg' ),
                    'hasDefaultWa'  => function_exists( 'rawnaq_get_default_wa_number' ) && '' !== (string) rawnaq_get_default_wa_number(),
                ]
            );
        }

        if ( function_exists( 'rawnaq_mc_calculators' ) ) {
            wp_localize_script(
                'rawnaq-block-material-calc',
                'rawnaqMaterialCalcBlock',
                [
                    'calculators' => rawnaq_mc_calculators(),
                    'strings'     => [
                        'calcType' => __( 'Calculator type', 'rawnaq' ),
                        'units'    => __( 'Units', 'rawnaq' ),
                        'metric'   => __( 'Metric', 'rawnaq' ),
                        'imperial' => __( 'Feet / inches', 'rawnaq' ),
                        'note'     => __( 'Estimates only. Quantities depend on site conditions and the materials you use, so confirm with your engineer or supplier before ordering.', 'rawnaq' ),
                    ],
                ]
            );
        }

        wp_register_script(
            'rawnaq-block-scroll-progress-toc',
            rawnaq_asset_url( 'js/block-scroll-progress-toc.js' ),
            [ 'rawnaq-block-lib' ],
            RAWNAQ_VERSION,
            true
        );

        foreach ( [ 'rawnaq-block-lib', 'rawnaq-block-tilt-card', 'rawnaq-block-material-calc', 'rawnaq-block-before-after', 'rawnaq-block-hub-diagram', 'rawnaq-block-flow-chart', 'rawnaq-block-scroll-timeline', 'rawnaq-block-scroll-story', 'rawnaq-block-case-study', 'rawnaq-block-bento', 'rawnaq-block-smart-form', 'rawnaq-block-floating-dock', 'rawnaq-block-scroll-progress-toc' ] as $handle ) {
            wp_set_script_translations( $handle, 'rawnaq', RAWNAQ_PATH . 'languages' );
        }

        if ( function_exists( 'rawnaq_bento_preset_for_gutenberg' ) ) {
            $bento_presets = [];
            foreach ( [ 'featured', 'equal', 'wide' ] as $key ) {
                $pack = rawnaq_bento_preset_for_gutenberg( $key );
                if ( $pack ) {
                    $bento_presets[ $key ] = $pack;
                }
            }
            wp_localize_script( 'rawnaq-block-bento', 'rawnaqBentoPresets', $bento_presets );
        }

        if ( function_exists( 'rawnaq_timeline_preset_for_gutenberg' ) ) {
            $tl_presets = [];
            foreach ( array_keys( rawnaq_timeline_presets() ) as $key ) {
                $pack = rawnaq_timeline_preset_for_gutenberg( $key );
                if ( $pack ) {
                    $tl_presets[ $key ] = $pack;
                }
            }
            wp_localize_script( 'rawnaq-block-scroll-timeline', 'rawnaqTimelinePresets', $tl_presets );
        }
    }

    /**
     * Defaults that block.json cannot hold: translated strings and the sample projects.
     *
     * @param array $metadata Block metadata read from block.json.
     * @return array
     */
    public function translate_metadata_defaults( $metadata ) {
        $name     = $metadata['name'] ?? '';
        $defaults = [];

        if ( 'rawnaq/before-after' === $name ) {
            $defaults = [
                'beforeLabel' => __( 'Before', 'rawnaq' ),
                'afterLabel'  => __( 'After', 'rawnaq' ),
            ];
            if ( function_exists( 'rawnaq_ba_samples' ) ) {
                $metadata['example'] = [
                    'attributes' => [
                        'beforeUrl' => rawnaq_ba_samples()['before'],
                        'afterUrl'  => rawnaq_ba_samples()['after'],
                    ],
                ];
            }
        } elseif ( 'rawnaq/smart-form' === $name ) {
            $defaults = [
                'emailSubject'         => __( 'New website inquiry', 'rawnaq' ),
                'submitLabel'          => __( 'Send message', 'rawnaq' ),
                'successMessage'       => __( 'Message sent successfully.', 'rawnaq' ),
                'errorMessage'         => __( 'Please fill in the required fields correctly.', 'rawnaq' ),
                'consentText'          => __( 'I agree to the processing of my data.', 'rawnaq' ),
                'estimatorLabel'       => __( 'Estimated total', 'rawnaq' ),
                'autoResponderSubject' => __( 'We received your message', 'rawnaq' ),
            ];
        } elseif ( 'rawnaq/case-study-grid' === $name && function_exists( 'rawnaq_case_study_sample_projects' ) ) {
            $projects = array_map(
                static function ( $p ) {
                    return [
                        'title'    => $p['title'],
                        'image'    => '',
                        'gallery'  => [],
                        'sector'   => $p['sector'],
                        'size'     => $p['size'],
                        'budget'   => $p['budget'],
                        'year'     => $p['year'],
                        'client'   => $p['client'],
                        'services' => $p['services'],
                        'excerpt'  => $p['excerpt'],
                        'detail'   => $p['detail'],
                        'link'     => '',
                        'featured' => ! empty( $p['featured'] ),
                        'col'      => $p['col'] ?? 1,
                        'row'      => $p['row'] ?? 1,
                    ];
                },
                rawnaq_case_study_sample_projects()
            );
            $defaults = [ 'projectsJson' => wp_json_encode( $projects ) ?: '[]' ];
        } elseif ( 'rawnaq/bento-grid' === $name ) {
            // block.json cannot name a file of the plugin, so the sample picture is added here.
            $cells = json_decode( (string) ( $metadata['attributes']['cellsJson']['default'] ?? '' ), true );
            if ( is_array( $cells ) ) {
                foreach ( $cells as $i => $cell ) {
                    if ( 'image' === ( $cell['type'] ?? '' ) && empty( $cell['image'] ) ) {
                        $cells[ $i ]['image'] = RAWNAQ_URL . 'assets/img/library/tower.webp';
                    }
                }
                $defaults = [ 'cellsJson' => wp_json_encode( $cells ) ?: '[]' ];
            }
        }

        foreach ( $defaults as $key => $value ) {
            if ( isset( $metadata['attributes'][ $key ] ) ) {
                $metadata['attributes'][ $key ]['default'] = $value;
            }
        }
        return $metadata;
    }

    /**
     * Load Dashicons inside the editor canvas (an iframe), where blocks use them.
     */
    public function enqueue_canvas_assets() {
        if ( is_admin() ) {
            wp_enqueue_style( 'dashicons' );
        }
    }

    /**
     * Put the block wrapper attributes (alignment, anchor, margin, extra class)
     * on the first element of the rendered markup, so no extra div is added.
     *
     * @param string $html Rendered block markup.
     * @return string
     */
    private function with_wrapper( $html ) {
        if ( '' === trim( (string) $html ) || ! function_exists( 'get_block_wrapper_attributes' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
            return $html;
        }

        $wrapper = new WP_HTML_Tag_Processor( '<div ' . get_block_wrapper_attributes() . '>' );
        if ( ! $wrapper->next_tag() ) {
            return $html;
        }
        $class = rawnaq_look_class( (string) $wrapper->get_attribute( 'class' ) );
        $id    = $wrapper->get_attribute( 'id' );
        $style = (string) $wrapper->get_attribute( 'style' );

        $tags = new WP_HTML_Tag_Processor( $html );
        while ( $tags->next_tag() ) {
            if ( in_array( $tags->get_tag(), [ 'STYLE', 'SCRIPT', 'LINK', 'NOSCRIPT', 'TEMPLATE' ], true ) ) {
                continue;
            }
            foreach ( preg_split( '/\s+/', trim( $class ) ) as $name ) {
                if ( '' !== $name ) {
                    $tags->add_class( $name );
                }
            }
            if ( is_string( $id ) && '' !== $id && null === $tags->get_attribute( 'id' ) ) {
                $tags->set_attribute( 'id', $id );
            }
            if ( '' !== $style ) {
                $current = trim( (string) $tags->get_attribute( 'style' ) );
                $tags->set_attribute( 'style', ( '' !== $current ? rtrim( $current, ';' ) . ';' : '' ) . $style );
            }
            return $tags->get_updated_html();
        }
        return $html;
    }

    public function enqueue_editor_assets() {
        // Ensure shared widget assets are registered before enqueue.
        if ( class_exists( 'Rawnaq_Elements' ) ) {
            Rawnaq_Elements::get_instance()->register_shared_assets();
        }

        wp_enqueue_style( 'dashicons' );
        wp_enqueue_style( 'rawnaq-block-lib' );
        wp_enqueue_style( 'rawnaq-hub-diagram' );
        wp_enqueue_style( 'rawnaq-tilt-card' );
        wp_enqueue_style( 'rawnaq-scroll-timeline' );
        wp_enqueue_style( 'rawnaq-floating-dock' );
        wp_enqueue_style( 'rawnaq-flow-chart' );
        wp_enqueue_style( 'rawnaq-scroll-progress-toc' );
        wp_enqueue_style( 'rawnaq-bento-grid' );
        wp_enqueue_style( 'rawnaq-scroll-story' );
        wp_enqueue_style( 'rawnaq-smart-form' );
        wp_enqueue_style( 'rawnaq-case-study-grid' );
        wp_enqueue_style( 'rawnaq-material-calc' );
        wp_enqueue_style( 'rawnaq-before-after' );
        wp_enqueue_script( 'rawnaq-hub-diagram' );
        wp_enqueue_script( 'rawnaq-flow-chart' );
        wp_enqueue_script( 'rawnaq-bento-grid' );
        wp_enqueue_script( 'rawnaq-scroll-story' );
        wp_enqueue_script( 'rawnaq-smart-form' );
        wp_enqueue_script( 'rawnaq-case-study-grid' );
        wp_enqueue_script( 'rawnaq-bridge' );
    }

    // ── Render Callbacks ──

    public function render_hub_diagram_block( $attributes ) {
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_style( 'rawnaq-hub-diagram' );
        wp_enqueue_script( 'rawnaq-hub-diagram' );

        $top = json_decode( $attributes['topNodesJson'], true ) ?: [];
        $bot = json_decode( $attributes['botNodesJson'], true ) ?: [];

        // Each row gets its own id prefix, so hovering a top card does not
        // also light up the bottom card with the same number.
        $map = function( $nodes, $prefix ) {
            $out = [];
            foreach( $nodes as $i => $n ) {
                if ( ! is_array( $n ) ) {
                    continue;
                }
                $out[] = [
                    'id'        => $prefix . $i,
                    'label'     => $n['label'] ?? '',
                    'desc'      => $n['desc'] ?? '',
                    'badge'     => $n['badge'] ?? '',
                    'color'     => rawnaq_sanitize_css_color( $n['color'] ?? '', '#E8793A' ),
                    'cardBg'    => rawnaq_sanitize_css_color( $n['cardBg'] ?? '', '#ffffff' ),
                    'cardColor' => rawnaq_sanitize_css_color( $n['cardColor'] ?? '', '#1a1a1a' ),
                    'icon'      => $n['icon'] ?? '',
                    'link'      => esc_url_raw( $n['link'] ?? '' ),
                    'target'    => ( $n['target'] ?? '' ) === '_blank' ? '_blank' : '_self',
                ];
            }
            return $out;
        };

        // The site script puts a dashicons-* value into a class attribute with
        // innerHTML, so keep only class characters there.
        $center_icon = (string) ( $attributes['centerIcon'] ?? '' );
        if ( 0 === strpos( $center_icon, 'dashicons-' ) ) {
            $center_icon = preg_replace( '/[^A-Za-z0-9_\- ]/', '', $center_icon );
        }

        $cfg = [
            'centerTitle'     => $attributes['centerTitle'] ?? 'STUDY 2D & 3D',
            'centerSubtitle'  => $attributes['centerSubtitle'] ?? '',
            'centerIcon'      => $center_icon,
            'lineColor'       => rawnaq_sanitize_css_color( $attributes['lineColor'] ?? '', '#c2c2c2' ),
            'seg1Color'       => rawnaq_sanitize_css_color( $attributes['seg1Color'] ?? '', '#E8793A' ),
            'seg2Color'       => rawnaq_sanitize_css_color( $attributes['seg2Color'] ?? '', '#D4A92A' ),
            'seg3Color'       => rawnaq_sanitize_css_color( $attributes['seg3Color'] ?? '', '#26B8B8' ),
            'cardShape'       => $attributes['cardShape'] ?? 'rect',
            'lineStyle'       => $attributes['lineStyle'] ?? 'solid',
            'lineCurve'       => $attributes['lineCurve'] ?? 'orthogonal',
            'glowLines'       => $attributes['glowLines'] ?? 'no',
            'pulseEffect'     => $attributes['pulseEffect'] ?? 'yes',
            'showStepNumbers' => ! empty( $attributes['showStepNumbers'] ),
            'centerStyle'     => $attributes['centerStyle'] ?? 'conic',
            'layoutFlow'      => $attributes['layoutFlow'] ?? 'horizontal',
            'importJson'      => $attributes['importJson'] ?? '',
            'export'          => ! isset( $attributes['showExport'] ) || ! empty( $attributes['showExport'] ),
            'top'             => $map( $top, 't' ),
            'bottom'          => $map( $bot, 'b' ),
        ];
        $height = max( 300, min( 1200, absint( $attributes['height'] ?? 540 ) ) );

        // The block's HTML anchor, when set, wins over the generated id.
        $unique_id = ! empty( $attributes['anchor'] ) ? $attributes['anchor'] : 'gb-hub-' . wp_generate_uuid4();
        ob_start();
        ?>
        <div class="hub-diagram-host"
             id="<?php echo esc_attr( $unique_id ); ?>"
             style="height: <?php echo esc_attr( $height ); ?>px;"
             data-hub="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>">
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_tilt_card_block( $attributes ) {
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_style( 'rawnaq-tilt-card' );
        wp_enqueue_script( 'rawnaq-tilt-card' );

        $a = wp_parse_args( $attributes, [
            'title'        => '',
            'desc'         => '',
            'icon'         => '',
            'imageUrl'     => '',
            'imageAlt'     => '',
            'badge'        => '',
            'ctaText'      => '',
            'ctaLink'      => '',
            'link'         => '',
            'target'       => '_self',
            'maxTilt'      => 15,
            'contentAlign' => 'bottom',
            'overlay'      => 0.7,
            'glare'        => 0.45,
            'hoverScale'   => 1.03,
            'radius'       => 20,
            'height'       => 380,
            'cardBg'       => '#ffffff',
            'badgeBg'      => '#6366f1',
            'badgeColor'   => '#ffffff',
            'titleColor'   => '',
            'descColor'    => '',
            'iconColor'    => '',
            'btnBg'        => '#6366f1',
            'btnColor'     => '#ffffff',
            'enableFlip'   => false,
            'flipTrigger'  => 'hover',
            'enableSpotlight' => true,
            'enableHolo'      => false,
            'enableGyro'      => true,
            'backTitle'    => '',
            'backDesc'     => '',
            'backCtaText'  => '',
            'backCtaLink'  => '',
            'backBg'       => '#4338ca',
            'backColor'    => '#ffffff',
        ] );

        $has_image    = ! empty( $a['imageUrl'] );
        $align        = sanitize_html_class( $a['contentAlign'] ?: 'bottom' );
        $enable_flip  = ! empty( $a['enableFlip'] );
        $flip_trigger = ( $a['flipTrigger'] === 'click' ) ? 'click' : 'hover';
        $classes      = [ 'rawnaq-tilt-card', 'align-' . $align ];
        if ( $has_image ) {
            $classes[] = 'has-image';
        }
        if ( ! empty( $a['enableSpotlight'] ) ) {
            $classes[] = 'has-spotlight';
        }
        if ( $enable_flip ) {
            $classes[] = 'is-flip';
            $classes[] = 'flip-' . $flip_trigger;
        }

        $cta_url   = ! empty( $a['ctaLink'] ) ? $a['ctaLink'] : $a['link'];
        $cta_text  = trim( (string) $a['ctaText'] );
        $target    = $a['target'] === '_blank' ? '_blank' : '_self';
        $rel_value = $target === '_blank' ? 'noopener' : '';

        $style_parts = [
            '--overlay:' . esc_attr( (string) $a['overlay'] ),
            '--glare:' . esc_attr( (string) $a['glare'] ),
            '--hover-scale:' . esc_attr( (string) $a['hoverScale'] ),
            'border-radius:' . esc_attr( (string) intval( $a['radius'] ) ) . 'px',
            'height:' . esc_attr( (string) intval( $a['height'] ) ) . 'px',
            '--tilt-card-bg:' . esc_attr( rawnaq_sanitize_css_color( $a['cardBg'], '#ffffff' ) ),
            '--tilt-badge-bg:' . esc_attr( rawnaq_sanitize_css_color( $a['badgeBg'], '#6366f1' ) ),
            '--tilt-badge-color:' . esc_attr( rawnaq_sanitize_css_color( $a['badgeColor'], '#ffffff' ) ),
            '--tilt-btn-bg:' . esc_attr( rawnaq_sanitize_css_color( $a['btnBg'], '#6366f1' ) ),
            '--tilt-btn-color:' . esc_attr( rawnaq_sanitize_css_color( $a['btnColor'], '#ffffff' ) ),
        ];
        foreach ( [ 'titleColor' => '--tilt-title', 'descColor' => '--tilt-desc', 'iconColor' => '--tilt-icon' ] as $key => $var ) {
            $hex = rawnaq_sanitize_css_color( $a[ $key ] ?? '' );
            if ( $hex ) {
                $style_parts[] = $var . ':' . esc_attr( $hex );
            }
        }
        $style = implode( ';', $style_parts ) . ';';

        // Front-face children (shared by flip + non-flip).
        ob_start();
        if ( $has_image ) :
            ?>
            <img class="rawnaq-tilt-image" src="<?php echo esc_url( $a['imageUrl'] ); ?>" alt="<?php echo esc_attr( $a['imageAlt'] ?: $a['title'] ); ?>" loading="lazy" />
            <span class="rawnaq-tilt-overlay" aria-hidden="true"></span>
            <?php
        endif;
        ?>
        <span class="rawnaq-tilt-glare" aria-hidden="true"></span>
        <?php if ( ! empty( $a['enableHolo'] ) ) : ?>
            <span class="rawnaq-tilt-holo" aria-hidden="true"></span>
        <?php endif; ?>
        <?php if ( ! empty( $a['badge'] ) ) : ?>
            <span class="rawnaq-tilt-badge"><?php echo esc_html( $a['badge'] ); ?></span>
        <?php endif; ?>
        <?php if ( ! empty( $a['icon'] ) ) : ?>
            <span class="rawnaq-tilt-icon dashicons <?php echo esc_attr( $a['icon'] ); ?>"></span>
        <?php endif; ?>
        <div class="rawnaq-tilt-content">
            <?php if ( $a['title'] ) : ?>
                <h3 class="rawnaq-tilt-title"><?php echo esc_html( $a['title'] ); ?></h3>
            <?php endif; ?>
            <?php if ( $a['desc'] ) : ?>
                <p class="rawnaq-tilt-desc"><?php echo nl2br( esc_html( $a['desc'] ) ); ?></p>
            <?php endif; ?>
            <?php if ( $cta_text && $cta_url ) : ?>
                <a class="rawnaq-tilt-btn" href="<?php echo esc_url( $cta_url ); ?>" target="<?php echo esc_attr( $target ); ?>"<?php if ( $rel_value ) : ?> rel="<?php echo esc_attr( $rel_value ); ?>"<?php endif; ?>><?php echo esc_html( $cta_text ); ?></a>
            <?php elseif ( $cta_text ) : ?>
                <span class="rawnaq-tilt-btn is-static"><?php echo esc_html( $cta_text ); ?></span>
            <?php endif; ?>
        </div>
        <?php
        $front_html = ob_get_clean();

        $back_bg    = rawnaq_sanitize_css_color( $a['backBg'], '#4338ca' );
        $back_color = rawnaq_sanitize_css_color( $a['backColor'], '#ffffff' );
        $back_style = '--tilt-back-bg:' . $back_bg . ';--tilt-back-color:' . $back_color . ';';
        $back_cta   = trim( (string) $a['backCtaText'] );

        $card_attrs = '';
        if ( $enable_flip && 'click' === $flip_trigger ) {
            $card_attrs = ' tabindex="0" role="button" aria-pressed="false" aria-label="' . esc_attr( $a['title'] ?: __( 'Flip card', 'rawnaq' ) ) . '"';
        }

        ob_start();
        ?>
        <div class="rawnaq-tilt-container">
            <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
                 style="<?php echo esc_attr( $style ); ?>"
                 data-tilt-max="<?php echo esc_attr( $a['maxTilt'] ); ?>"
                 data-hover-scale="<?php echo esc_attr( $a['hoverScale'] ); ?>"
                 data-glare="<?php echo esc_attr( $a['glare'] ); ?>"
                 data-gyro="<?php echo ! empty( $a['enableGyro'] ) ? 'yes' : 'no'; ?>"<?php
					echo $card_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped above.
				?>>
                <?php if ( $enable_flip ) : ?>
                    <div class="rawnaq-tilt-flip">
                        <div class="rawnaq-tilt-face rawnaq-tilt-front">
                            <?php echo $front_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above. ?>
                        </div>
                        <div class="rawnaq-tilt-back" style="<?php echo esc_attr( $back_style ); ?>">
                            <div class="rawnaq-tilt-back-inner">
                                <?php if ( ! empty( $a['backTitle'] ) ) : ?>
                                    <h3 class="rawnaq-tilt-back-title"><?php echo esc_html( $a['backTitle'] ); ?></h3>
                                <?php endif; ?>
                                <?php if ( ! empty( $a['backDesc'] ) ) : ?>
                                    <p class="rawnaq-tilt-back-desc"><?php echo nl2br( esc_html( $a['backDesc'] ) ); ?></p>
                                <?php endif; ?>
                                <?php if ( $back_cta && ! empty( $a['backCtaLink'] ) ) : ?>
                                    <a class="rawnaq-tilt-btn rawnaq-tilt-back-btn" href="<?php echo esc_url( $a['backCtaLink'] ); ?>"><?php echo esc_html( $back_cta ); ?></a>
                                <?php elseif ( $back_cta ) : ?>
                                    <span class="rawnaq-tilt-btn is-static"><?php echo esc_html( $back_cta ); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <?php echo $front_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above. ?>
                    <?php if ( ! empty( $a['link'] ) ) : ?>
                        <a class="rawnaq-tilt-stretch-link" href="<?php echo esc_url( $a['link'] ); ?>" target="<?php echo esc_attr( $target ); ?>"<?php if ( $rel_value ) : ?> rel="<?php echo esc_attr( $rel_value ); ?>"<?php endif; ?> aria-label="<?php echo esc_attr( $a['title'] ?: __( 'Open link', 'rawnaq' ) ); ?>"></a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_scroll_timeline_block( $attributes ) {
        wp_enqueue_style( 'rawnaq-scroll-timeline' );
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_script( 'rawnaq-scroll-timeline' );
        wp_enqueue_script( 'rawnaq-bridge' );

        $source = sanitize_key( $attributes['source'] ?? 'manual' );
        $block_id = ! empty( $attributes['anchor'] )
            ? sanitize_html_class( $attributes['anchor'] )
            : substr( md5( wp_json_encode( $attributes ) ), 0, 8 );
        $fallback_tl = 'rawnaq-tl-' . $block_id;
        $custom_tl   = trim( (string) ( $attributes['timelineName'] ?? '' ) );
        $tl_name     = function_exists( 'rawnaq_timeline_sanitize_tl_name' )
            ? rawnaq_timeline_sanitize_tl_name( $custom_tl ? $custom_tl : $fallback_tl, $fallback_tl )
            : ( $custom_tl ? $custom_tl : $fallback_tl );

        $use_ajax = false;
        $query_b64 = '';
        $ajax_offset = 0;
        $has_more = false;

        if ( 'query' === $source && function_exists( 'rawnaq_timeline_query_result' ) ) {
            $payload = [
                'post_type' => $attributes['postType'] ?? 'post',
                'orderby'   => $attributes['orderby'] ?? 'date',
                'order'     => $attributes['order'] ?? 'DESC',
                'taxonomy'  => $attributes['taxonomy'] ?? '',
                'terms'     => $attributes['terms'] ?? '',
                'include'     => $attributes['includeIds'] ?? '',
                'exclude_ids' => $attributes['excludeIds'] ?? '',
                'max'         => max( 1, absint( $attributes['postsPerPage'] ?? 6 ) ),
                'seed'        => wp_rand( 1, 999999 ),
            ];
            $initial_visible_pre = max( 0, absint( $attributes['initialVisible'] ?? 0 ) );
            // Load more refuses non-public types: print every step and reveal them in the page instead.
            $use_ajax = $initial_visible_pre > 0 && is_post_type_viewable( sanitize_key( $payload['post_type'] ) );
            $max      = (int) $payload['max'];
            $per_page = $use_ajax ? min( $initial_visible_pre, $max ) : $max;
            $result   = rawnaq_timeline_query_result(
                array_merge( $payload, [
                    'posts_per_page' => $per_page,
                    'offset'         => 0,
                ] ),
                [
                    'builder'  => 'gutenberg',
                    'block_id' => $block_id,
                ]
            );
            $steps       = $result['steps'];
            $ajax_offset = $result['fetched'];
            $found       = (int) $result['found_posts'];
            $has_more    = $use_ajax && $ajax_offset < $max && $ajax_offset < $found;
            // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- packing sanitized query args for a data attribute, not obfuscation.
            $query_b64   = base64_encode( wp_json_encode( rawnaq_timeline_sanitize_query_args( $payload ) ) );
        } else {
            $steps = json_decode( $attributes['stepsJson'] ?? '[]', true ) ?: [];
            if ( function_exists( 'rawnaq_timeline_filter_steps' ) ) {
                $steps = rawnaq_timeline_filter_steps( $steps, [
                    'source'   => 'manual',
                    'builder'  => 'gutenberg',
                    'block_id' => $block_id,
                ] );
            }
        }

        $node_style = $attributes['nodeStyle'] ?? 'number';

        $style_vars = [
            '--tl-line-bg'          => rawnaq_sanitize_css_color( $attributes['lineBg'] ?? '', '#e2e8f0' ),
            '--tl-line-active'      => rawnaq_sanitize_css_color( $attributes['lineActive'] ?? '', '#6366f1' ),
            '--tl-line-gradient-to' => rawnaq_sanitize_css_color( $attributes['lineGradientTo'] ?? '', '#f59e0b' ),
            '--tl-glow-color'       => rawnaq_sanitize_css_color( $attributes['glowColor'] ?? '', 'rgba(99, 102, 241, 0.45)' ),
            '--tl-glass-blur'       => max( 0, min( 32, absint( $attributes['glassBlur'] ?? 16 ) ) ) . 'px',
            '--tl-glass-border'     => rawnaq_sanitize_css_color( $attributes['glassBorder'] ?? '', 'rgba(255, 255, 255, 0.45)' ),
            '--tl-line-width'       => max( 1, min( 12, absint( $attributes['lineWidth'] ?? 4 ) ) ) . 'px',
            '--tl-bullet-border'    => rawnaq_sanitize_css_color( $attributes['bulletBorder'] ?? '', '#cbd5e1' ),
            '--tl-bullet-active'    => rawnaq_sanitize_css_color( $attributes['bulletActive'] ?? '', '#6366f1' ),
            '--tl-card-bg'          => rawnaq_sanitize_css_color( $attributes['cardBg'] ?? '', '#ffffff' ),
            '--tl-meta'             => rawnaq_sanitize_css_color( $attributes['metaColor'] ?? '', '#6366f1' ),
            '--tl-title'            => rawnaq_sanitize_css_color( $attributes['titleColor'] ?? '', '#1a1a1a' ),
            '--tl-desc'             => rawnaq_sanitize_css_color( $attributes['descColor'] ?? '', '#666666' ),
            '--tl-cta'              => rawnaq_sanitize_css_color( $attributes['ctaColor'] ?? '', '#6366f1' ),
            '--tl-card-radius'      => max( 0, min( 40, absint( $attributes['cardRadius'] ?? 16 ) ) ) . 'px',
            '--tl-bullet-size'      => max( 16, min( 48, absint( $attributes['bulletSize'] ?? 28 ) ) ) . 'px',
            '--tl-item-pad-y'       => max( 8, min( 80, absint( $attributes['itemGap'] ?? 20 ) ) ) . 'px',
        ];
        // A render callback must return its output: echoed JSON-LD would land
        // outside the block and break the editor's server preview.
        $schema = '';
        if ( 'query' === $source && function_exists( 'rawnaq_schema_print' ) && function_exists( 'rawnaq_schema_timeline' ) ) {
            ob_start();
            rawnaq_schema_print( rawnaq_schema_timeline( $steps ), 'timeline' );
            $schema = (string) ob_get_clean();
        }

        return $schema . rawnaq_timeline_markup( $steps, [
            'layout'          => $attributes['layout'] ?? 'alternating',
            'skin'            => $attributes['skin'] ?? 'classic',
            'node_style'      => $node_style,
            'line_style'      => $attributes['lineStyle'] ?? 'solid',
            'show_numbers'    => ! empty( $attributes['showNumbers'] ),
            'active_glow'     => ! empty( $attributes['activeNodeGlow'] ),
            'card_hover'      => ! empty( $attributes['cardHoverTilt'] ),
            'tl_name'         => $tl_name,
            'sync'            => $attributes['syncSpeed'] ?? 'normal',
            'mobile'          => $attributes['mobileLayout'] ?? 'vertical',
            'initial_visible' => absint( $attributes['initialVisible'] ?? 0 ),
            'load_chunk'      => absint( $attributes['loadChunk'] ?? 3 ),
            'load_more_text'  => (string) ( $attributes['loadMoreText'] ?? '' ),
            'ajax'            => $use_ajax
                ? [
                    'offset'   => $ajax_offset,
                    'query'    => $query_b64,
                    'has_more' => $has_more,
                ]
                : null,
            'style_vars'      => $style_vars,
        ] );
    }

    public function render_floating_dock_block( $attributes ) {
        wp_enqueue_style( 'rawnaq-floating-dock' );
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_script( 'rawnaq-floating-dock' );

        $a = wp_parse_args( $attributes, [
            'position'         => 'bottom',
            'itemsJson'        => '[]',
            'offset'           => 20,
            'hideMobile'       => false,
            'mobileLabels'     => false,
            'dockBg'           => 'rgba(255,255,255,0.55)',
            'dockBorder'       => 'rgba(255,255,255,0.5)',
            'dockBlur'         => 16,
            'dockRadius'       => 24,
            'dockGap'          => 12,
            'dockPad'          => 10,
            'itemBg'           => '#ffffff',
            'iconColor'        => '#444444',
            'itemSize'         => 48,
            'itemRadius'       => 12,
            'badgeBg'          => '#ef4444',
            'badgeColor'       => '#ffffff',
            'magnify'          => true,
            'maxScale'         => 1.6,
            'whatsappMode'     => false,
            'positionWa'       => 'right',
            'primaryChannel'   => 'whatsapp',
            'agentsJson'       => '[]',
            'defaultMsg'       => '',
            'secCall'          => '',
            'secMessenger'     => '',
            'secEmail'         => '',
            'secTelegram'      => '',
            'timezone'         => '',
            'defaultCountry'   => '',
            'scheduleJson'     => '{}',
            'offHoursBehavior' => 'offline_badge',
            'offHoursRedirect' => '',
            'offHoursEmail'    => '',
            'offHoursFormNote' => '',
            'qrFallback'       => true,
            'desktopAction'    => 'choice',
            'triggerDelay'     => 0,
            'triggerScroll'    => 0,
            'greetingText'     => '',
            'hideDesktop'      => false,
            'safeOffset'       => 0,
            'visMode'          => 'all',
            'visIds'           => '',
            'visIncludeFront'  => false,
            'visIncludeProducts' => false,
            'trackClicks'      => true,
            'autohide'         => false,
        ] );

        if ( ! rawnaq_dock_is_visible( [
            'mode'             => $a['visMode'] ?? 'all',
            'ids'              => $a['visIds'] ?? '',
            'include_front'    => ! empty( $a['visIncludeFront'] ),
            'include_products' => ! empty( $a['visIncludeProducts'] ),
        ] ) ) {
            return '';
        }

        $is_wa = ! empty( $a['whatsappMode'] );
        if ( $is_wa ) {
            wp_enqueue_script( 'rawnaq-qrcode' );
        }

        $track_clicks = ! isset( $a['trackClicks'] ) || ! empty( $a['trackClicks'] );

        $cfg = [
            'whatsapp'      => $is_wa,
            'position'      => $is_wa ? $a['positionWa'] : $a['position'],
            'hide_mobile'   => ! empty( $a['hideMobile'] ),
            'hide_desktop'  => ! empty( $a['hideDesktop'] ),
            'mobile_labels' => ! empty( $a['mobileLabels'] ),
            'magnify'       => ! empty( $a['magnify'] ),
            'max_scale'     => floatval( $a['maxScale'] ),
            'item_size'     => absint( $a['itemSize'] ),
            'track_clicks'  => $track_clicks,
            'autohide'      => ! empty( $a['autohide'] ),
            'sizes'         => [
                '--dock-offset'      => $a['offset'],
                '--dock-safe-offset' => $a['safeOffset'],
                '--dock-blur'        => $a['dockBlur'],
                '--dock-radius'      => $a['dockRadius'],
                '--dock-gap'         => $a['dockGap'],
                '--dock-pad'         => $a['dockPad'],
                '--dock-item-size'   => $a['itemSize'],
                '--dock-item-radius' => $a['itemRadius'],
            ],
            'colors'        => [
                '--dock-bg'          => [ $a['dockBg'], 'rgba(255,255,255,0.55)' ],
                '--dock-border'      => [ $a['dockBorder'], 'rgba(255,255,255,0.5)' ],
                '--dock-item-bg'     => [ $a['itemBg'], '#ffffff' ],
                '--dock-icon'        => [ $a['iconColor'], '#444444' ],
                '--dock-badge-bg'    => [ $a['badgeBg'], '#ef4444' ],
                '--dock-badge-color' => [ $a['badgeColor'], '#ffffff' ],
            ],
        ];

        if ( $is_wa ) {
            // The config keys match the attribute names, apart from the JSON ones.
            $cfg['wa'] = rawnaq_dock_wa_config( array_merge( $a, [
                'agents'      => $a['agentsJson'],
                'schedule'    => $a['scheduleJson'],
                'trackClicks' => $track_clicks,
            ] ) );
        } else {
            $cfg['items'] = rawnaq_dock_normalize_items( rawnaq_dock_decode_json( $a['itemsJson'] ), 'gutenberg' );
        }

        return rawnaq_dock_markup( $cfg );
    }

    public function render_flow_chart_block( $attributes ) {
        wp_enqueue_style( 'rawnaq-flow-chart' );
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_script( 'rawnaq-flow-chart' );

        $mode = sanitize_key( $attributes['mode'] ?? 'org' );
        if ( ! in_array( $mode, [ 'org', 'process', 'freeform' ], true ) ) {
            $mode = 'org';
        }
        $conn = sanitize_key( $attributes['connector'] ?? 'curved' );
        if ( ! in_array( $conn, [ 'curved', 'elbow', 'straight', 'dashed' ], true ) ) {
            $conn = 'curved';
        }
        $dir = sanitize_key( $attributes['direction'] ?? 'tb' );
        if ( ! in_array( $dir, [ 'tb', 'lr', 'rl' ], true ) ) {
            $dir = 'tb';
        }
        $shape = sanitize_key( $attributes['shape'] ?? 'rect' );
        if ( 'hexagon' === $shape ) {
            $shape = 'hex';
        }
        if ( ! in_array( $shape, [ 'rect', 'circle', 'hex' ], true ) ) {
            $shape = 'rect';
        }

        $avatar_shape = sanitize_key( $attributes['avatarShape'] ?? 'rounded' );
        if ( ! in_array( $avatar_shape, [ 'rounded', 'circle', 'square' ], true ) ) {
            $avatar_shape = 'rounded';
        }

        $source = sanitize_key( $attributes['dataSource'] ?? 'manual' );
        if ( 'wp_users' === $source && function_exists( 'rawnaq_flow_nodes_from_users' ) ) {
            $nodes = rawnaq_flow_nodes_from_users( [
                'number' => absint( $attributes['usersNumber'] ?? 20 ),
                'role'   => sanitize_key( $attributes['usersRole'] ?? '' ),
            ] );
            if ( 'freeform' === $mode ) {
                $mode = 'org';
            }
            // DFS cycle break.
            $by_id = [];
            foreach ( $nodes as $n ) {
                $by_id[ $n['id'] ] = $n;
            }
            foreach ( $nodes as &$n ) {
                $parent = $n['parent'] ?? '';
                if ( '' === $parent || ! isset( $by_id[ $parent ] ) ) {
                    $n['parent'] = '';
                    continue;
                }
                $walk = [ $n['id'] => true ];
                $cur  = $parent;
                while ( '' !== $cur && isset( $by_id[ $cur ] ) ) {
                    if ( isset( $walk[ $cur ] ) ) {
                        $n['parent'] = '';
                        break;
                    }
                    $walk[ $cur ] = true;
                    $cur = $by_id[ $cur ]['parent'] ?? '';
                }
            }
            unset( $n );
        } else {
        $raw_nodes = json_decode( $attributes['nodesJson'] ?? '[]', true );
        if ( ! is_array( $raw_nodes ) ) {
            $raw_nodes = [];
        }
        $nodes = [];
        $seen  = [];
        foreach ( $raw_nodes as $index => $item ) {
            $id = sanitize_key( $item['id'] ?? ( 'node-' . ( $index + 1 ) ) );
            if ( '' === $id ) {
                $id = 'node-' . ( $index + 1 );
            }
            $base = $id;
            $n    = 2;
            while ( isset( $seen[ $id ] ) ) {
                $id = $base . '-' . $n;
                $n++;
            }
            $seen[ $id ] = true;
            $parent      = sanitize_key( $item['parent'] ?? '' );
            if ( $parent === $id ) {
                $parent = '';
            }
            $x = isset( $item['x'] ) ? (float) $item['x'] : (float) ( $item['x_pos'] ?? 10 );
            $y = isset( $item['y'] ) ? (float) $item['y'] : (float) ( $item['y_pos'] ?? 10 );
            $nodes[] = [
                'id'       => $id,
                'parent'   => $parent,
                'title'    => sanitize_text_field( $item['title'] ?? '' ),
                'role'     => sanitize_text_field( $item['role'] ?? '' ),
                'icon'     => sanitize_text_field( $item['icon'] ?? '' ),
                'image'    => ! empty( $item['image'] ) ? esc_url_raw( $item['image'] ) : ( ! empty( $item['imageUrl'] ) ? esc_url_raw( $item['imageUrl'] ) : '' ),
                'edgeLabel' => sanitize_text_field( $item['edgeLabel'] ?? '' ),
                'lane'     => sanitize_text_field( $item['lane'] ?? '' ),
                'detail'   => sanitize_textarea_field( $item['detail'] ?? '' ),
                'link'     => ! empty( $item['link'] ) ? esc_url_raw( $item['link'] ) : '',
                'decision' => ! empty( $item['decision'] ),
                'x'        => max( 0, min( 100, $x ) ),
                'y'        => max( 0, min( 100, $y ) ),
            ];
        }
        $by_id = [];
        foreach ( $nodes as $n ) {
            $by_id[ $n['id'] ] = $n;
        }
        foreach ( $nodes as &$n ) {
            $parent = $n['parent'];
            if ( '' === $parent || ! isset( $by_id[ $parent ] ) ) {
                $n['parent'] = '';
                continue;
            }
            $walk = [ $n['id'] => true ];
            $cur  = $parent;
            while ( '' !== $cur && isset( $by_id[ $cur ] ) ) {
                if ( isset( $walk[ $cur ] ) ) {
                    $n['parent'] = '';
                    break;
                }
                $walk[ $cur ] = true;
                $cur = $by_id[ $cur ]['parent'] ?? '';
            }
        }
        unset( $n );
        } // end manual nodes

        $cfg = [
            'mode'        => $mode,
            'direction'   => $dir,
            'shape'       => $shape,
            'connector'   => $conn,
            'avatarShape' => $avatar_shape,
            'zoom'        => ! isset( $attributes['enableZoom'] ) || ! empty( $attributes['enableZoom'] ),
            'export'      => ! isset( $attributes['showExport'] ) || ! empty( $attributes['showExport'] ),
            'nodes'       => $nodes,
        ];

        $avatar_size   = max( 24, min( 96, absint( $attributes['avatarSize'] ?? 30 ) ) );
        $avatar_gap    = max( 0, min( 24, absint( $attributes['avatarGap'] ?? 8 ) ) );
        $avatar_icon_s = max( 10, min( 48, absint( $attributes['avatarIconSize'] ?? 14 ) ) );
        $avatar_bw     = max( 0, min( 8, absint( $attributes['avatarBorderWidth'] ?? 0 ) ) );
        $avatar_fit    = sanitize_key( $attributes['avatarObjectFit'] ?? 'cover' );
        if ( ! in_array( $avatar_fit, [ 'cover', 'contain', 'fill' ], true ) ) {
            $avatar_fit = 'cover';
        }
        $avatar_bg     = rawnaq_sanitize_css_color( $attributes['avatarBg'] ?? '', '#FEF3C7' );
        $avatar_icon_c = rawnaq_sanitize_css_color( $attributes['avatarIconColor'] ?? '', '#92400E' );
        $avatar_border = rawnaq_sanitize_css_color( $attributes['avatarBorderColor'] ?? '', 'transparent' );
        $has_shadow    = ! empty( $attributes['avatarShadow'] );

        $accent     = rawnaq_sanitize_css_color( $attributes['accentColor'] ?? '', '#FBBF24' );
        $root_from  = rawnaq_sanitize_css_color( $attributes['rootColorFrom'] ?? '', '#4338CA' );
        $root_to    = rawnaq_sanitize_css_color( $attributes['rootColorTo'] ?? '', '#7C3AED' );
        $line_color = rawnaq_sanitize_css_color( $attributes['lineColor'] ?? '', '#E6E2F0' );
        $node_bg    = rawnaq_sanitize_css_color( $attributes['nodeBg'] ?? '', '#ffffff' );
        $node_radius = max( 0, min( 40, absint( $attributes['nodeRadius'] ?? 14 ) ) );

        $style = sprintf(
            '--fc-amber:%1$s;--fc-indigo:%2$s;--fc-violet:%3$s;--fc-line:%4$s;--fc-panel:%5$s;--fc-radius:%6$dpx;--fc-avatar:%7$dpx;--fc-avatar-gap:%8$dpx;--fc-avatar-bg:%9$s;--fc-avatar-icon:%10$s;--fc-avatar-icon-size:%11$dpx;--fc-avatar-border:%12$s;--fc-avatar-border-w:%13$dpx;--fc-avatar-fit:%14$s;',
            $accent,
            $root_from,
            $root_to,
            $line_color,
            $node_bg,
            $node_radius,
            $avatar_size,
            $avatar_gap,
            $avatar_bg,
            $avatar_icon_c,
            $avatar_icon_s,
            $avatar_border,
            $avatar_bw,
            $avatar_fit
        );

        ob_start();
        ?>
        <div class="rawnaq-flow-chart avatar-<?php echo esc_attr( $avatar_shape ); ?><?php echo $has_shadow ? ' has-avatar-shadow' : ''; ?>"
             style="<?php echo esc_attr( $style ); ?>"
             data-flow="<?php echo esc_attr( rawurlencode( wp_json_encode( $cfg ) ) ); ?>">
            <div class="rawnaq-flow-viewport">
                <div class="rawnaq-flow-stage is-responsive"></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_material_calc_block( $attributes ) {
        wp_enqueue_style( 'rawnaq-material-calc' );
        wp_enqueue_script( 'rawnaq-material-calc' );

        // Wrapper attributes (class, anchor, margin) are added by with_wrapper().
        if ( function_exists( 'rawnaq_mc_cfg_sanitize' ) && function_exists( 'rawnaq_mc_markup' ) ) {
            return rawnaq_mc_markup( rawnaq_mc_cfg_sanitize( (array) $attributes ) );
        }

        return '';
    }

    public function render_before_after_block( $attributes ) {
        return rawnaq_ba_markup( rawnaq_ba_cfg_sanitize( (array) $attributes ) );
    }

    public function render_scroll_progress_toc_block( $attributes ) {
        wp_enqueue_style( 'rawnaq-scroll-progress-toc' );
        wp_enqueue_script( 'rawnaq-scroll-progress-toc' );

        $raw           = $attributes;
        $raw['manual'] = json_decode( $attributes['manualJson'] ?? '[]', true );
        $raw['scope']  = $attributes['contentSelector'] ?? '';

        $cfg = function_exists( 'rawnaq_spt_cfg_sanitize' ) ? rawnaq_spt_cfg_sanitize( $raw ) : $raw;

        // Wrapper attributes (class, anchor) are added by with_wrapper().
        $style_vars = [
            '--spt-accent'      => rawnaq_sanitize_css_color( $attributes['accent'] ?? '', '' ),
            '--spt-accent-deep' => rawnaq_sanitize_css_color( $attributes['accentDeep'] ?? '', '' ),
        ];
        if ( isset( $attributes['barHeight'] ) ) {
            $style_vars['--spt-bar-h'] = max( 2, min( 10, absint( $attributes['barHeight'] ) ) ) . 'px';
        }

        if ( function_exists( 'rawnaq_spt_markup' ) ) {
            return rawnaq_spt_markup( $cfg, $style_vars );
        }

        return '';
    }

    public function render_bento_grid_block( $attributes, $content = '', $block = null ) {
        wp_enqueue_style( 'rawnaq-bento-grid' );
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_script( 'rawnaq-bento-grid' );

        $a = wp_parse_args( $attributes, [
            'preset'      => 'featured',
            'columns'     => 4,
            'rowHeight'   => 140,
            'gap'         => 16,
            'columnGap'   => 16,
            'rowGap'      => 16,
            'radius'      => 18,
            'reveal'      => true,
            'hoverEffect' => 'lift',
            'hairline'    => false,
            'overlayOpacity' => 100,
            'tagBg'       => '#fef3c7',
            'tagColor'    => '#92400e',
            'titleColor'  => '#13231c',
            'subColor'    => '#5c6f66',
            'iconColor'   => '#0f766e',
            'statColor'   => '#0f766e',
            'cellBg'      => '#ffffff',
            'cellBorder'  => '#d7e2dc',
            'featuredFrom'=> '#0f766e',
            'featuredTo'  => '#134e4a',
            'ctaBg'       => '#fbbf24',
            'ctaColor'    => '#92400e',
            'cellsJson'   => '[]',
            'titleTag'    => 'div',
        ] );

        // Every colour ends up inside a style attribute: allow colour syntax only.
        $color = static function ( $key, $fallback ) use ( $a ) {
            return rawnaq_sanitize_css_color( $a[ $key ] ?? '', $fallback );
        };

        $preset = sanitize_key( $a['preset'] );
        if ( 'wide' === $preset ) {
            $cols = 3;
        } elseif ( 'custom' === $preset ) {
            $cols = max( 2, min( 6, absint( $a['columns'] ) ?: 4 ) );
        } else {
            $cols = 4;
        }

        $hover = sanitize_key( $a['hoverEffect'] );
        if ( ! in_array( $hover, [ 'lift', 'zoom', 'tint', 'none' ], true ) ) {
            $hover = 'lift';
        }

        $theme = sanitize_key( $a['cardStyle'] ?? ( $a['theme'] ?? 'elevated' ) );
        if ( ! in_array( $theme, [ 'elevated', 'glass', 'obsidian', 'dark', 'spotlight' ], true ) ) {
            $theme = 'elevated';
        }

        $classes = [ 'rawnaq-bento-grid', 'is-theme-' . $theme ];
        if ( ! empty( $a['hairline'] ) ) {
            $classes[] = 'rawnaq-bento-hairline';
        }

        $overlay_opacity = isset( $a['overlayOpacity'] ) ? floatval( $a['overlayOpacity'] ) : 100;
        $overlay_opacity = max( 0, min( 100, $overlay_opacity ) ) / 100;

        $legacy_gap = absint( $attributes['gap'] ?? 16 );
        $col_gap    = array_key_exists( 'columnGap', $attributes ) ? absint( $a['columnGap'] ) : $legacy_gap;
        $row_gap    = array_key_exists( 'rowGap', $attributes ) ? absint( $a['rowGap'] ) : $legacy_gap;

        $style = sprintf(
            '--bento-row:%dpx;--bento-gap-col:%dpx;--bento-gap-row:%dpx;--bento-radius:%dpx;--bento-tag-bg:%s;--bento-tag-color:%s;--bento-title-color:%s;--bento-sub-color:%s;--bento-icon-color:%s;--bento-stat-color:%s;--bento-panel:%s;--bento-line:%s;--bento-featured-from:%s;--bento-featured-to:%s;--bento-accent:%s;--bento-overlay-opacity:%s;--bento-cta-bg:%s;--bento-cta-color:%s;',
            absint( $a['rowHeight'] ),
            $col_gap,
            $row_gap,
            absint( $a['radius'] ),
            $color( 'tagBg', '#fef3c7' ),
            $color( 'tagColor', '#92400e' ),
            $color( 'titleColor', '#13231c' ),
            $color( 'subColor', '#5c6f66' ),
            $color( 'iconColor', '#0f766e' ),
            $color( 'statColor', '#0f766e' ),
            $color( 'cellBg', '#ffffff' ),
            $color( 'cellBorder', '#d7e2dc' ),
            $color( 'featuredFrom', '#0f766e' ),
            $color( 'featuredTo', '#134e4a' ),
            $color( 'iconColor', '#0f766e' ),
            (string) floatval( $overlay_opacity ),
            $color( 'ctaBg', '#fbbf24' ),
            $color( 'ctaColor', '#92400e' )
        );

        // InnerBlocks path: each Bento Cell block renders itself (render_bento_cell_block).
        if ( is_string( $content ) && '' !== trim( $content ) ) {
            $classes[] = 'is-innerblocks';
            $content   = $this->number_bento_cells( $content );
            ob_start();
            ?>
            <div class="rawnaq-bento-stage">
            <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
                 style="<?php echo esc_attr( $style ); ?>"
                 data-cols="<?php echo esc_attr( (string) $cols ); ?>"
                 data-theme="<?php echo esc_attr( $theme ); ?>"
                 data-reveal="<?php echo ! empty( $a['reveal'] ) ? '1' : '0'; ?>"
                 data-hover="<?php echo esc_attr( $hover ); ?>"
                 role="list">
                <?php
                // Rendered block output: each cell escapes its own fields; free-content cells hold post content.
                echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                ?>
            </div>
            </div>
            <?php
            $html = (string) ob_get_clean();

            // Review JSON-LD for testimonial cells, as the cell-list path prints it.
            if ( $block instanceof WP_Block && ! rawnaq_bento_is_editor_context() && function_exists( 'rawnaq_schema_print' ) && function_exists( 'rawnaq_schema_reviews' ) ) {
                $testimonials = [];
                foreach ( $block->inner_blocks as $inner ) {
                    $ia = $inner->attributes;
                    if ( 'rawnaq/bento-cell' === $inner->name && 'testimonial' === ( $ia['cellType'] ?? '' ) && empty( $inner->inner_blocks ) && '' !== trim( (string) ( $ia['subtitle'] ?? '' ) ) ) {
                        $testimonials[] = [
                            'body'   => rawnaq_plain_text( $ia['subtitle'], true ),
                            'author' => rawnaq_plain_text( $ia['title'] ?? '' ),
                            'rating' => max( 0, min( 5, absint( $ia['rating'] ?? 0 ) ) ),
                        ];
                    }
                }
                if ( $testimonials ) {
                    ob_start();
                    rawnaq_schema_print( rawnaq_schema_reviews( $testimonials ), 'review' );
                    $html .= (string) ob_get_clean();
                }
            }
            return $html;
        }

        $cells_raw = json_decode( (string) $a['cellsJson'], true );
        if ( ! is_array( $cells_raw ) ) {
            $cells_raw = [];
        }

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside rawnaq_bento_markup().
        return rawnaq_bento_markup(
            [
                'source'    => 'gutenberg',
                'cols'      => $cols,
                'theme'     => $theme,
                'reveal'    => ! empty( $a['reveal'] ),
                'hover'     => $hover,
                'classes'   => array_diff( $classes, [ 'rawnaq-bento-grid', 'is-theme-' . $theme ] ),
                'style'     => $style,
                'title_tag' => $a['titleTag'],
            ],
            $cells_raw
        );
    }

    /**
     * Give the cells of a grid their position (data-bento-index), as the
     * cell-list path does; each cell renders without knowing it.
     *
     * @param string $html Rendered cells.
     * @return string
     */
    private function number_bento_cells( $html ) {
        if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
            return $html;
        }
        $tags  = new WP_HTML_Tag_Processor( $html );
        $index = 0;
        while ( $tags->next_tag( [ 'class_name' => 'rawnaq-bento-cell' ] ) ) {
            $tags->set_attribute( 'data-bento-index', (string) $index );
            ++$index;
        }
        return $tags->get_updated_html();
    }

    /**
     * One Bento Cell inside a Bento Grid.
     *
     * A cell with its own fields is drawn by rawnaq_bento_render_cell(), the
     * same renderer as Elementor and Divi. A cell that holds blocks (free
     * content, how every cell worked in the older editor) shows those blocks:
     * saved markup from before is printed as it was saved.
     *
     * @param array         $attributes Cell attributes.
     * @param string        $content    Rendered inner content.
     * @param WP_Block|null $block      Block instance.
     * @return string
     */
    public function render_bento_cell_block( $attributes, $content = '', $block = null ) {
        $a       = is_array( $attributes ) ? $attributes : [];
        $content = is_string( $content ) ? $content : '';
        $type    = sanitize_key( $a['cellType'] ?? 'text' );

        $has_blocks = ( $block instanceof WP_Block && ! empty( $block->inner_blocks ) ) || '' !== trim( $content );
        if ( $has_blocks ) {
            // Saved by the older editor: the wrapper is part of the saved markup.
            if ( preg_match( '/^\s*<(div|a)\b[^>]*\bclass="[^"]*\brawnaq-bento-cell\b/', $content ) ) {
                return $content;
            }
            $layout  = rawnaq_bento_cell_layout(
                [
                    'col'      => $a['colSpan'] ?? 1,
                    'row'      => $a['rowSpan'] ?? 1,
                    'order'    => $a['orderDesk'] ?? 0,
                    'col_md'   => $a['colMd'] ?? 0,
                    'row_md'   => $a['rowMd'] ?? 0,
                    'order_md' => $a['orderMd'] ?? 0,
                    'col_sm'   => $a['colSm'] ?? 0,
                    'row_sm'   => $a['rowSm'] ?? 0,
                    'order_sm' => $a['orderSm'] ?? 0,
                ]
            );
            $classes = array_merge( [ 'rawnaq-bento-cell', 'is-free-content' ], $layout['classes'] );
            $map     = [
                'featured'    => 'is-featured',
                'image'       => 'is-image',
                'video'       => 'is-video',
                'stat'        => 'is-stat',
                'testimonial' => 'is-testimonial',
            ];
            if ( isset( $map[ $type ] ) ) {
                $classes[] = $map[ $type ];
            }
            $align = rawnaq_bento_align_class( $a['align'] ?? '' );
            if ( $align ) {
                $classes[] = $align;
            }
            $style = $layout['style'];
            $bg    = rawnaq_sanitize_css_color( $a['bg'] ?? '' );
            $color = rawnaq_sanitize_css_color( $a['color'] ?? '' );
            $style .= $bg ? 'background-color:' . $bg . ';' : '';
            $style .= $color ? 'color:' . $color . ';' : '';

            $link = rawnaq_bento_link(
                [
                    'url'         => (string) ( $a['link'] ?? '' ),
                    'is_external' => ! empty( $a['linkNewTab'] ),
                ]
            );
            $out  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" style="' . esc_attr( $style ) . '" role="listitem">';
            $out .= '<div class="rawnaq-bento-cell-inner rawnaq-bento-body">' . $content . '</div>';
            if ( '' !== $link['url'] ) {
                $label = rawnaq_plain_text( $a['title'] ?? '' );
                $out  .= '<a class="rawnaq-bento-stretch-link"' . rawnaq_bento_link_attrs( $link ) . ' aria-label="' . esc_attr( '' !== $label ? $label : __( 'Open', 'rawnaq' ) ) . '"></a>';
            }
            return $out . '</div>';
        }

        // A cell with its own fields.
        $media = (string) ( $a['mediaUrl'] ?? '' );
        $raw   = [
            'type'       => $type,
            'col'        => $a['colSpan'] ?? 1,
            'row'        => $a['rowSpan'] ?? 1,
            'order'      => $a['orderDesk'] ?? 0,
            'colMd'      => $a['colMd'] ?? 0,
            'rowMd'      => $a['rowMd'] ?? 0,
            'orderMd'    => $a['orderMd'] ?? 0,
            'colSm'      => $a['colSm'] ?? 0,
            'rowSm'      => $a['rowSm'] ?? 0,
            'orderSm'    => $a['orderSm'] ?? 0,
            'align'      => $a['align'] ?? '',
            'tag'        => $a['tag'] ?? '',
            'tagBg'      => $a['tagBg'] ?? '',
            'tagColor'   => $a['tagColor'] ?? '',
            'title'      => $a['title'] ?? '',
            'subtitle'   => $a['subtitle'] ?? '',
            'icon'       => $a['icon'] ?? '',
            'image'      => '' !== (string) ( $a['image'] ?? '' ) ? $a['image'] : ( 'video' !== $type ? $media : '' ),
            'imageId'    => $a['imageId'] ?? 0,
            'imageAlt'   => $a['imageAlt'] ?? '',
            'video'      => '' !== (string) ( $a['video'] ?? '' ) ? $a['video'] : ( 'video' === $type ? $media : '' ),
            'stat'       => $a['stat'] ?? '',
            'prefix'     => $a['prefix'] ?? '',
            'suffix'     => $a['suffix'] ?? '',
            'role'       => $a['role'] ?? '',
            'rating'     => $a['rating'] ?? 0,
            'avatar'     => $a['avatar'] ?? '',
            'link'       => [
                'url'         => (string) ( $a['link'] ?? '' ),
                'is_external' => ! empty( $a['linkNewTab'] ),
            ],
            'ctaText'    => $a['ctaText'] ?? '',
            'ctaLink'    => [
                'url'         => (string) ( $a['ctaLink'] ?? '' ),
                'is_external' => ! empty( $a['ctaNewTab'] ),
            ],
            'bg'         => $a['bg'] ?? '',
            'color'      => $a['color'] ?? '',
            'timelineSync' => $a['timelineSync'] ?? '',
        ];
        if ( 'post' === $type ) {
            foreach ( [ 'postSource', 'postId', 'postOffset', 'postCategory', 'postDisplayMode', 'postShowImage', 'postShowBadge', 'postShowDate', 'postShowAuthor', 'postExcerptLength', 'postReadMore' ] as $key ) {
                if ( isset( $a[ $key ] ) ) {
                    $raw[ $key ] = $a[ $key ];
                }
            }
        }

        $title_tag = 'div';
        if ( $block instanceof WP_Block && isset( $block->context['rawnaq/bentoTitleTag'] ) ) {
            $title_tag = (string) $block->context['rawnaq/bentoTitleTag'];
        }
        $cell = rawnaq_bento_normalize_cell( $raw, 'gutenberg' );
        return rawnaq_bento_render_cell(
            $cell,
            0,
            [
                'title_tag' => $title_tag,
                'editor'    => rawnaq_bento_is_editor_context(),
            ]
        );
    }

    public function render_scroll_story_block( $attributes ) {
        wp_enqueue_style( 'rawnaq-scroll-story' );
        wp_enqueue_script( 'rawnaq-scroll-story' );
        wp_enqueue_script( 'rawnaq-bridge' );

        $raw = json_decode( $attributes['chaptersJson'] ?? '[]', true );
        if ( ! is_array( $raw ) ) {
            $raw = [];
        }
        // Plain texts keep what was typed, "<" included: the markup escapes them on output.
        $text     = 'rawnaq_plain_text';
        $chapters = [];
        foreach ( $raw as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $chapters[] = [
                'kicker'      => $text( $row['kicker'] ?? '' ),
                'title'       => $text( $row['title'] ?? '' ),
                'body'        => wp_kses_post( $row['body'] ?? '' ),
                'image'       => esc_url_raw( $row['image'] ?? '' ),
                'imageAlt'    => $text( $row['imageAlt'] ?? '' ),
                'video'       => esc_url_raw( $row['video'] ?? '' ),
                'anchor'      => sanitize_title( $row['anchor'] ?? '' ),
                'caption'     => $text( $row['caption'] ?? '' ),
                'ctaText'     => $text( $row['ctaText'] ?? '' ),
                'ctaUrl'      => esc_url_raw( $row['ctaUrl'] ?? '' ),
                'ctaExt'      => ! empty( $row['ctaNewTab'] ),
                'ctaNof'      => false,
                'projectId'   => sanitize_text_field( $row['projectId'] ?? '' ),
                'projectSlug' => sanitize_title( $row['projectSlug'] ?? '' ),
            ];
        }
        if ( ! $chapters ) {
            return '';
        }

        $side   = ( ( $attributes['mediaSide'] ?? 'left' ) === 'right' ) ? 'right' : 'left';
        $accent     = rawnaq_sanitize_css_color( $attributes['accent'] ?? '', '#0f766e' );
        $card_bg    = rawnaq_sanitize_css_color( $attributes['cardBg'] ?? '', '' );
        $text_color = rawnaq_sanitize_css_color( $attributes['textColor'] ?? '', '' );
        $pin_top    = absint( $attributes['pinTop'] ?? 96 );
        $pin_top    = max( 40, min( 180, $pin_top ) );

        $options = [
            'card_style'    => $attributes['cardStyle'] ?? 'cards',
            'media_ratio'   => $attributes['mediaRatio'] ?? '4-5',
            'show_counter'  => ! empty( $attributes['showCounter'] ),
            'show_progress' => ! empty( $attributes['showProgress'] ),
        ];

        $style_vars = sprintf( '--story-accent: %1$s; --story-pin-top: %2$dpx;', $accent, (int) $pin_top );
        if ( $card_bg ) {
            $style_vars .= sprintf( ' --story-card-bg: %s;', $card_bg );
        }
        if ( $text_color ) {
            $style_vars .= sprintf( ' --story-ink: %s;', $text_color );
        }
        $options['style_vars'] = $style_vars;

        ob_start();
        rawnaq_scroll_story_markup( $chapters, $side, $options );
        return ob_get_clean();
    }

    public function render_smart_form_block( $attributes ) {
        wp_enqueue_style( 'rawnaq-smart-form' );
        wp_enqueue_script( 'rawnaq-smart-form' );

        $fields = json_decode( $attributes['fieldsJson'] ?? '[]', true );
        if ( empty( $fields ) && ! empty( $attributes['preset'] ) && function_exists( 'rawnaq_smart_form_preset_for_elementor' ) ) {
            $pack = rawnaq_smart_form_preset_for_elementor( sanitize_key( $attributes['preset'] ) );
            if ( ! empty( $pack['fields'] ) ) {
                $fields = $pack['fields'];
            }
        }
        if ( ! is_array( $fields ) ) {
            $fields = [];
        }

        $cfg = [
            'theme'                 => sanitize_key( $attributes['formTheme'] ?? ( $attributes['theme'] ?? 'elevated' ) ),
            'fields'                => $fields,
            'deliveryEmail'         => ! empty( $attributes['deliveryEmail'] ),
            'deliveryWhatsapp'      => ! empty( $attributes['deliveryWhatsapp'] ),
            'emailTo'               => sanitize_email( $attributes['emailTo'] ?? '' ),
            'emailSubject'          => sanitize_text_field( $attributes['emailSubject'] ?? '' ),
            'waNumber'              => sanitize_text_field( $attributes['waNumber'] ?? '' ),
            'waTemplate'            => sanitize_textarea_field( $attributes['waTemplate'] ?? '' ),
            'afterSubmit'           => sanitize_key( $attributes['afterSubmit'] ?? 'message' ),
            'redirectUrl'           => esc_url_raw( $attributes['redirectUrl'] ?? '' ),
            'submitLabel'           => rawnaq_plain_text( $attributes['submitLabel'] ?? '' ),
            'successMessage'        => sanitize_text_field( $attributes['successMessage'] ?? '' ),
            'errorMessage'          => sanitize_text_field( $attributes['errorMessage'] ?? '' ),
            'consentEnabled'        => ! empty( $attributes['consentEnabled'] ),
            'consentText'           => rawnaq_plain_text( $attributes['consentText'] ?? '' ),
            'logSubmissions'        => ! isset( $attributes['logSubmissions'] ) || ! empty( $attributes['logSubmissions'] ),
            'celebrationEffect'     => isset( $attributes['celebrationEffect'] ) ? ! empty( $attributes['celebrationEffect'] ) : false,
            'urlPrefill'            => ! empty( $attributes['urlPrefill'] ),
            'recaptchaEnabled'      => ! empty( $attributes['recaptchaEnabled'] ),
            'webhookEnabled'        => ! empty( $attributes['webhookEnabled'] ),
            'webhookUrl'            => esc_url_raw( $attributes['webhookUrl'] ?? '' ),
            'emailHtml'             => ! isset( $attributes['emailHtml'] ) || ! empty( $attributes['emailHtml'] ),
            'crmProvider'           => sanitize_key( $attributes['crmProvider'] ?? 'none' ),
            'crmAudience'           => sanitize_text_field( $attributes['crmAudience'] ?? '' ),
            'mailchimpStatus'       => sanitize_key( $attributes['mailchimpStatus'] ?? 'pending' ),
            'buttonFullWidth'       => ! empty( $attributes['buttonFullWidth'] ),
            'inputSize'             => sanitize_key( $attributes['inputSize'] ?? 'md' ),
            // Colours go on the form root (.rawnaq-smart-form), which sets its own defaults:
            // on a parent element they never reached the form.
            'labelColor'            => rawnaq_sanitize_css_color( $attributes['labelColor'] ?? '', '' ),
            'inputBg'               => rawnaq_sanitize_css_color( $attributes['inputBg'] ?? '', '' ),
            'inputBorder'           => rawnaq_sanitize_css_color( $attributes['inputBorder'] ?? '', '' ),
            'inputText'             => rawnaq_sanitize_css_color( $attributes['inputText'] ?? '', '' ),
            'buttonBg'              => rawnaq_sanitize_css_color( $attributes['accent'] ?? ( $attributes['buttonBg'] ?? '' ), '#fbbf24' ),
            'accentDeep'            => rawnaq_sanitize_css_color( $attributes['accentDeep'] ?? '', '#0f766e' ),
            'buttonText'            => rawnaq_sanitize_css_color( $attributes['buttonText'] ?? '', '#92400e' ),
            'radius'                => $this->smart_form_radius( $attributes['radius'] ?? '12px' ),
            'formLabel'             => sanitize_text_field( $attributes['formLabel'] ?? '' ),
            'autoResponderEnabled'  => ! empty( $attributes['autoResponderEnabled'] ),
            'autoResponderSubject'  => sanitize_text_field( $attributes['autoResponderSubject'] ?? '' ),
            'autoResponderMessage'  => sanitize_textarea_field( $attributes['autoResponderMessage'] ?? '' ),
            'autoResponderFromName' => sanitize_text_field( $attributes['autoResponderFromName'] ?? '' ),
            'estimator'             => ! empty( $attributes['estimator'] ),
            'estimatorLabel'        => rawnaq_plain_text( $attributes['estimatorLabel'] ?? __( 'Estimated total', 'rawnaq' ) ),
            'estimatorCurrency'     => sanitize_text_field( $attributes['estimatorCurrency'] ?? '$' ),
        ];

        ob_start();
        $form_id = 'gb-' . absint( get_queried_object_id() ) . '-' . substr( md5( wp_json_encode( $attributes ) ), 0, 12 );
        rawnaq_smart_form_markup( $cfg, $form_id );
        return ob_get_clean();
    }

    /**
     * A corner radius for the Smart Form: a number (pixels) or a CSS length.
     *
     * @param mixed $value Radius from the block.
     * @return string
     */
    private function smart_form_radius( $value ) {
        $value = trim( (string) $value );
        if ( preg_match( '/^\d+(\.\d+)?$/', $value ) ) {
            return $value . 'px';
        }
        return preg_match( '/^\d+(\.\d+)?(px|rem|em|%)$/', $value ) ? $value : '12px';
    }

    public function render_case_study_grid_block( $attributes, $content = '', $block = null ) {
        wp_enqueue_style( 'rawnaq-case-study-grid' );
        wp_enqueue_script( 'rawnaq-case-study-grid' );
        wp_enqueue_script( 'rawnaq-bridge' );

        $source   = sanitize_key( $attributes['source'] ?? 'manual' );
        $projects = [];

        if ( 'query' !== $source && $block instanceof WP_Block && ! empty( $block->inner_blocks ) ) {
            foreach ( $block->inner_blocks as $inner ) {
                if ( 'rawnaq/case-study-card' !== $inner->name ) {
                    continue;
                }
                $a = $inner->attributes;
                $gallery = json_decode( $a['galleryJson'] ?? '[]', true );
                $projects[] = [
                    'id'       => $a['projectId'] ?? '',
                    'slug'     => $a['projectSlug'] ?? '',
                    'title'    => $a['title'] ?? '',
                    'image'    => $a['image'] ?? '',
                    'gallery'  => is_array( $gallery ) ? $gallery : [],
                    'sector'   => $a['sector'] ?? '',
                    'size'     => $a['size'] ?? '',
                    'budget'   => $a['budget'] ?? '',
                    'year'     => $a['year'] ?? '',
                    'client'   => $a['client'] ?? '',
                    'services' => $a['services'] ?? '',
                    'excerpt'  => $a['excerpt'] ?? '',
                    'detail'   => $a['detail'] ?? '',
                    'link'     => $a['link'] ?? '',
                    'featured' => ! empty( $a['featured'] ),
                    'col'      => $a['col'] ?? 1,
                    'row'      => $a['row'] ?? 1,
                ];
            }
        }

        if ( 'query' !== $source && ! $projects ) {
            $decoded = json_decode( $attributes['projectsJson'] ?? '[]', true );
            if ( is_array( $decoded ) ) {
                $projects = $decoded;
            }
        }

        $cfg = [
            'source'         => $source,
            'projects'       => $projects,
            'queryNumber'    => $attributes['queryNumber'] ?? 12,
            'queryOrderby'   => $attributes['queryOrderby'] ?? 'date',
            'queryOrder'     => $attributes['queryOrder'] ?? 'DESC',
            'querySector'    => $attributes['querySector'] ?? '',
            'layout'         => $attributes['layout'] ?? 'bento',
            'columns'        => $attributes['columns'] ?? 3,
            'showFilter'     => ! isset( $attributes['showFilter'] ) || ! empty( $attributes['showFilter'] ),
            'filterYear'     => ! isset( $attributes['filterYear'] ) || ! empty( $attributes['filterYear'] ),
            'filterService'  => ! isset( $attributes['filterService'] ) || ! empty( $attributes['filterService'] ),
            'sort'           => $attributes['sort'] ?? 'custom',
            'hideBudget'     => ! empty( $attributes['hideBudget'] ),
            'hideClient'     => ! empty( $attributes['hideClient'] ),
            'clickAction'    => $attributes['clickAction'] ?? 'modal',
            'discussTarget'  => $attributes['discussTarget'] ?? 'auto',
            'initialVisible' => isset( $attributes['initialVisible'] ) ? absint( $attributes['initialVisible'] ) : 0,
            'loadChunk'      => absint( $attributes['loadChunk'] ?? 6 ),
            'cardStyle'      => sanitize_key( $attributes['cardStyle'] ?? 'elevated' ),
            'accent'         => rawnaq_sanitize_css_color( $attributes['accent'] ?? '', '#0f766e' ),
            'cardBg'         => rawnaq_sanitize_css_color( $attributes['cardBg'] ?? '', '#ffffff' ),
            'cardBorder'     => rawnaq_sanitize_css_color( $attributes['cardBorder'] ?? '', 'rgba(0,0,0,0.08)' ),
            'textColor'      => $attributes['textColor'] ?? '',
            'radius'         => isset( $attributes['radius'] ) ? absint( $attributes['radius'] ) : 18,
        ];

        ob_start();
        rawnaq_case_study_markup( $cfg, 'rawnaq-cs-gb-' . wp_unique_id() );
        $html = (string) ob_get_clean();

        // The grid prints its own id; the block's HTML anchor replaces it.
        $anchor = isset( $attributes['anchor'] ) ? sanitize_html_class( $attributes['anchor'] ) : '';
        if ( '' !== $anchor && class_exists( 'WP_HTML_Tag_Processor' ) ) {
            $tags = new WP_HTML_Tag_Processor( $html );
            if ( $tags->next_tag( [ 'class_name' => 'rawnaq-case-study' ] ) ) {
                $tags->set_attribute( 'id', $anchor );
                $html = $tags->get_updated_html();
            }
        }
        return $html;
    }
}

new Rawnaq_Gutenberg_Loader();
