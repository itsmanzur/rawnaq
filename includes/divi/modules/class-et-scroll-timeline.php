<?php
/**
 * Rawnaq Divi Module: Interactive Scroll Timeline
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rawnaq_ET_Scroll_Timeline extends ET_Builder_Module {

	public $slug       = 'rawnaq_et_scroll_timeline';
	public $vb_support = 'on';

	public function init() {
		$this->name            = esc_html__( 'Rawnaq Scroll Timeline', 'rawnaq' );
		$this->icon_path       = 'clock';
		$this->main_css_element = '%%order_class%% .rawnaq-timeline-wrapper';
	}

	public function get_fields() {
		return [
			'timeline_layout' => [
				'label'           => esc_html__( 'Timeline Layout', 'rawnaq' ),
				'type'            => 'select',
				'option_category' => 'layout',
				'options'         => [
					'alternating' => esc_html__( 'Alternating (Zig-Zag)', 'rawnaq' ),
					'left'        => esc_html__( 'Left Spine (Cards on Right)', 'rawnaq' ),
					'right'       => esc_html__( 'Right Spine (Cards on Left)', 'rawnaq' ),
					'horizontal'  => esc_html__( 'Horizontal Process Bar', 'rawnaq' ),
				],
				'default'         => 'alternating',
				'toggle_slug'     => 'main_content',
			],
			'timeline_skin' => [
				'label'           => esc_html__( 'Timeline Visual Theme / Skin', 'rawnaq' ),
				'type'            => 'select',
				'option_category' => 'layout',
				'options'         => [
					'classic' => esc_html__( 'Classic Card', 'rawnaq' ),
					'glass'   => esc_html__( 'Glassmorphism Blur', 'rawnaq' ),
					'minimal' => esc_html__( 'Minimal Editorial', 'rawnaq' ),
					'glow'    => esc_html__( 'Gradient Glow', 'rawnaq' ),
					'process' => esc_html__( 'Process Roadmap', 'rawnaq' ),
				],
				'default'         => 'classic',
				'toggle_slug'     => 'main_content',
			],
			'node_style' => [
				'label'           => esc_html__( 'Node Spine Style', 'rawnaq' ),
				'type'            => 'select',
				'option_category' => 'layout',
				'options'         => [
					'number' => esc_html__( 'Step Numbers (01, 02...)', 'rawnaq' ),
					'icon'   => esc_html__( 'Custom Icons', 'rawnaq' ),
					'dot'    => esc_html__( 'Minimal Pulsing Dot', 'rawnaq' ),
				],
				'default'         => 'number',
				'toggle_slug'     => 'main_content',
			],
			'line_style' => [
				'label'           => esc_html__( 'Line Connector Style', 'rawnaq' ),
				'type'            => 'select',
				'option_category' => 'layout',
				'options'         => [
					'solid'    => esc_html__( 'Solid Line', 'rawnaq' ),
					'dashed'   => esc_html__( 'Dashed Line', 'rawnaq' ),
					'dotted'   => esc_html__( 'Dotted Line', 'rawnaq' ),
					'gradient' => esc_html__( 'Gradient Flow', 'rawnaq' ),
				],
				'default'         => 'solid',
				'toggle_slug'     => 'main_content',
			],
			'active_node_glow' => [
				'label'           => esc_html__( 'Active Node Glow Shadow', 'rawnaq' ),
				'type'            => 'yes_no_button',
				'option_category' => 'configuration',
				'options'         => [
					'on'  => esc_html__( 'Yes', 'rawnaq' ),
					'off' => esc_html__( 'No', 'rawnaq' ),
				],
				'default'         => 'on',
				'toggle_slug'     => 'effects',
			],
			'card_hover_tilt' => [
				'label'           => esc_html__( 'Card 3D Hover Tilt', 'rawnaq' ),
				'type'            => 'yes_no_button',
				'option_category' => 'configuration',
				'options'         => [
					'on'  => esc_html__( 'Yes', 'rawnaq' ),
					'off' => esc_html__( 'No', 'rawnaq' ),
				],
				'default'         => 'on',
				'toggle_slug'     => 'effects',
			],
			'steps_json' => [
				'label'           => esc_html__( 'Timeline Milestones (JSON)', 'rawnaq' ),
				'type'            => 'textarea',
				'option_category' => 'basic_option',
				'description'     => esc_html__( 'JSON array of up to 50 milestones [{title, desc, meta, icon, link, ctaText, color}]', 'rawnaq' ),
				'default'         => '[{"meta":"2021","title":"Studio Founded","desc":"Established in Dubai with a vision for minimal luxury spatial architecture.","icon":"dashicons-building"},{"meta":"2023","title":"International Design Award","desc":"Recognized for pioneering eco-sustainable luxury hospitality spaces.","icon":"dashicons-awards"},{"meta":"2025","title":"50+ Turnkey Landmarks","desc":"Over 50 bespoke residential and commercial landmarks delivered worldwide.","icon":"dashicons-location-alt"}]',
				'toggle_slug'     => 'items',
			],
			'sync_speed' => [
				'label'           => esc_html__( 'Sync Speed', 'rawnaq' ),
				'type'            => 'select',
				'option_category' => 'layout',
				'options'         => [
					'slow' => esc_html__( 'Slow', 'rawnaq' ),
					'normal' => esc_html__( 'Normal', 'rawnaq' ),
					'fast' => esc_html__( 'Fast', 'rawnaq' ),
				],
				'default'         => 'normal',
				'toggle_slug'     => 'style',
			],
			'mobile_layout' => [
				'label'           => esc_html__( 'Mobile Layout (horizontal only)', 'rawnaq' ),
				'type'            => 'select',
				'option_category' => 'layout',
				'options'         => [
					'vertical' => esc_html__( 'Vertical (stacked)', 'rawnaq' ),
					'scroll' => esc_html__( 'Horizontal scroll', 'rawnaq' ),
				],
				'default'         => 'vertical',
				'toggle_slug'     => 'style',
			],
			'title_color' => [
				'label'       => esc_html__( 'Title Color', 'rawnaq' ),
				'type'        => 'color',
				'default'     => '#1a1a1a',
				'toggle_slug' => 'style',
			],
			'desc_color' => [
				'label'       => esc_html__( 'Description Color', 'rawnaq' ),
				'type'        => 'color',
				'default'     => '#666666',
				'toggle_slug' => 'style',
			],
			'bullet_size' => [
				'label'           => esc_html__( 'Bullet Size (px)', 'rawnaq' ),
				'type'            => 'range',
				'option_category' => 'layout',
				'default'         => '28',
				'range_settings'  => [
					'min'  => 16,
					'max'  => 48,
					'step' => 1,
				],
				'toggle_slug'     => 'style',
			],
			'line_width' => [
				'label'           => esc_html__( 'Line Thickness (px)', 'rawnaq' ),
				'type'            => 'range',
				'option_category' => 'layout',
				'default'         => '4',
				'range_settings'  => [
					'min'  => 1,
					'max'  => 12,
					'step' => 1,
				],
				'toggle_slug'     => 'style',
			],
			'line_active' => [
				'label'        => esc_html__( 'Active Progress Line Color', 'rawnaq' ),
				'type'         => 'color-alpha',
				'custom_color' => true,
				'default'      => '#6366f1',
				'toggle_slug'  => 'style',
			],
			'line_bg' => [
				'label'        => esc_html__( 'Inactive Spine Background', 'rawnaq' ),
				'type'         => 'color-alpha',
				'custom_color' => true,
				'default'      => '#e2e8f0',
				'toggle_slug'  => 'style',
			],
			'card_bg' => [
				'label'        => esc_html__( 'Card Background Color', 'rawnaq' ),
				'type'         => 'color-alpha',
				'custom_color' => true,
				'default'      => '#ffffff',
				'toggle_slug'  => 'style',
			],
			'meta_color' => [
				'label'        => esc_html__( 'Meta / Year Badge Color', 'rawnaq' ),
				'type'         => 'color-alpha',
				'custom_color' => true,
				'default'      => '#6366f1',
				'toggle_slug'  => 'style',
			],
			'card_radius' => [
				'label'           => esc_html__( 'Card Border Radius (px)', 'rawnaq' ),
				'type'            => 'range',
				'option_category' => 'layout',
				'default'         => '16',
				'range_settings'  => [
					'min'  => 0,
					'max'  => 40,
					'step' => 1,
				],
				'toggle_slug'     => 'style',
			],
			'item_gap' => [
				'label'           => esc_html__( 'Vertical Item Spacing (px)', 'rawnaq' ),
				'type'            => 'range',
				'option_category' => 'layout',
				'default'         => '24',
				'range_settings'  => [
					'min'  => 8,
					'max'  => 80,
					'step' => 2,
				],
				'toggle_slug'     => 'style',
			],
		];
	}

	/**
	 * Clean the JSON textarea: known keys only, 50 steps at most.
	 *
	 * @param mixed $raw Raw JSON.
	 * @return array
	 */
	public static function sanitize_steps( $raw ) {
		$steps = json_decode( is_string( $raw ) ? $raw : '', true );
		if ( ! is_array( $steps ) ) {
			return [];
		}
		$text  = [ 'meta', 'title', 'ctaText', 'imageAlt', 'status', 'status_badge', 'color', 'projectId', 'projectSlug' ];
		$urls  = [ 'link', 'ctaLink', 'imageUrl', 'video' ];
		$clean = [];
		foreach ( array_slice( array_values( array_filter( $steps, 'is_array' ) ), 0, 50 ) as $step ) {
			$step = array_filter( $step, 'is_scalar' );
			$item = [];
			foreach ( $text as $key ) {
				if ( isset( $step[ $key ] ) ) {
					$item[ $key ] = sanitize_text_field( (string) $step[ $key ] );
				}
			}
			foreach ( $urls as $key ) {
				if ( isset( $step[ $key ] ) ) {
					$item[ $key ] = esc_url_raw( (string) $step[ $key ] );
				}
			}
			if ( isset( $step['desc'] ) ) {
				$item['desc'] = sanitize_textarea_field( (string) $step['desc'] );
			}
			if ( isset( $step['icon'] ) ) {
				$item['icon'] = rawnaq_timeline_dashicon( (string) $step['icon'] );
			}
			if ( isset( $step['imageId'] ) ) {
				$item['imageId'] = absint( $step['imageId'] );
			}
			$clean[] = $item;
		}
		return $clean;
	}

	public function render( $attrs, $content = null, $render_slug = '' ) {
		wp_enqueue_style( 'rawnaq-scroll-timeline' );
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_script( 'rawnaq-scroll-timeline' );
		wp_enqueue_script( 'rawnaq-bridge' );

		$node_style = rawnaq_timeline_node_style( $this->props['node_style'] ?? 'number' );
		$raw_steps  = $this->props['steps_json'] ?? '';

		$steps = self::sanitize_steps( $raw_steps );
		if ( ! $steps ) {
			$steps = [
				[ 'meta' => '2021', 'title' => 'Studio Founded', 'desc' => 'Established in Dubai with a vision for minimal luxury spatial architecture.', 'icon' => 'dashicons-building' ],
				[ 'meta' => '2023', 'title' => 'International Design Award', 'desc' => 'Recognized for pioneering eco-sustainable luxury hospitality spaces.', 'icon' => 'dashicons-awards' ],
				[ 'meta' => '2025', 'title' => '50+ Turnkey Landmarks', 'desc' => 'Over 50 bespoke residential and commercial landmarks delivered worldwide.', 'icon' => 'dashicons-location-alt' ],
			];
		}

		$line_active = rawnaq_sanitize_css_color( $this->props['line_active'] ?? '', '#6366f1' );
		$line_bg     = rawnaq_sanitize_css_color( $this->props['line_bg'] ?? '', '#e2e8f0' );
		$card_bg     = rawnaq_sanitize_css_color( $this->props['card_bg'] ?? '', '#ffffff' );
		$meta_color  = rawnaq_sanitize_css_color( $this->props['meta_color'] ?? '', '#6366f1' );
		$card_radius = intval( $this->props['card_radius'] ?? 16 );
		$item_gap    = intval( $this->props['item_gap'] ?? 24 );

		$title_color = rawnaq_sanitize_css_color( $this->props['title_color'] ?? '', '#1a1a1a' );
		$desc_color  = rawnaq_sanitize_css_color( $this->props['desc_color'] ?? '', '#666666' );
		$bullet_size = max( 16, min( 48, absint( $this->props['bullet_size'] ?? 28 ) ) );
		$line_width  = max( 1, min( 12, absint( $this->props['line_width'] ?? 4 ) ) );
		$card_radius = max( 0, min( 40, $card_radius ) );
		$item_gap    = max( 8, min( 80, $item_gap ) );
		$style_vars = [
			'--tl-line-bg'          => $line_bg,
			'--tl-line-active'      => $line_active,
			'--tl-line-gradient-to' => '#f59e0b',
			'--tl-glow-color'       => 'rgba(99, 102, 241, 0.45)',
			'--tl-glass-blur'       => '16px',
			'--tl-glass-border'     => 'rgba(255, 255, 255, 0.45)',
			'--tl-line-width'       => $line_width . 'px',
			'--tl-bullet-border'    => '#cbd5e1',
			'--tl-bullet-active'    => $line_active,
			'--tl-card-bg'          => $card_bg,
			'--tl-meta'             => $meta_color,
			'--tl-title'            => $title_color,
			'--tl-desc'             => $desc_color,
			'--tl-cta'              => $line_active,
			'--tl-card-radius'      => $card_radius . 'px',
			'--tl-bullet-size'      => $bullet_size . 'px',
			'--tl-item-pad-y'       => $item_gap . 'px',
		];

		return rawnaq_timeline_markup( $steps, [
			'layout'       => $this->props['timeline_layout'] ?? 'alternating',
			'skin'         => $this->props['timeline_skin'] ?? 'classic',
			'node_style'   => $node_style,
			'line_style'   => $this->props['line_style'] ?? 'solid',
			'show_numbers' => 'number' === $node_style,
			'active_glow'  => ( $this->props['active_node_glow'] ?? 'on' ) === 'on',
			'card_hover'   => ( $this->props['card_hover_tilt'] ?? 'on' ) === 'on',
			'tl_name'      => 'rawnaq-divi-tl-' . wp_unique_id(),
			'sync'         => $this->props['sync_speed'] ?? 'normal',
			'mobile'       => $this->props['mobile_layout'] ?? 'vertical',
			'style_vars'   => $style_vars,
		] );
	}
}
