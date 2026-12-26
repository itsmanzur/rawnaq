<?php
/**
 * Rawnaq Divi Module: Before/After Slider
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rawnaq_ET_Before_After extends ET_Builder_Module {

	public $slug       = 'rawnaq_et_before_after';
	public $vb_support = 'on';

	public function init() {
		$this->name             = esc_html__( 'Rawnaq Before/After Slider', 'rawnaq' );
		$this->icon_path        = 'image';
		$this->main_css_element = '%%order_class%% .rawnaq-ba';
	}

	public function get_fields() {
		$samples = rawnaq_ba_samples();
		$common  = [
			'option_category' => 'basic_option',
			'toggle_slug'     => 'main_content',
		];
		$switch  = $common + [
			'type'    => 'yes_no_button',
			'options' => [
				'on'  => esc_html__( 'Yes', 'rawnaq' ),
				'off' => esc_html__( 'No', 'rawnaq' ),
			],
		];
		$upload  = $common + [
			'type'               => 'upload',
			'upload_button_text' => esc_attr__( 'Upload an image', 'rawnaq' ),
			'choose_text'        => esc_attr__( 'Choose an image', 'rawnaq' ),
			'update_text'        => esc_attr__( 'Set as image', 'rawnaq' ),
			'data_type'          => 'image',
		];

		return [
			'before_image' => $upload + [
				'label'       => esc_html__( 'Before', 'rawnaq' ),
				'default'     => $samples['before'],
				'description' => esc_html__( 'Take both pictures from the same spot.', 'rawnaq' ),
			],
			'before_label' => $common + [
				'label'   => esc_html__( 'Label of the first picture', 'rawnaq' ),
				'type'    => 'text',
				'default' => esc_html__( 'Before', 'rawnaq' ),
			],
			'after_image'  => $upload + [
				'label'   => esc_html__( 'After', 'rawnaq' ),
				'default' => $samples['after'],
			],
			'after_label'  => $common + [
				'label'   => esc_html__( 'Label of the second picture', 'rawnaq' ),
				'type'    => 'text',
				'default' => esc_html__( 'After', 'rawnaq' ),
			],
			'caption'      => $common + [
				'label' => esc_html__( 'Caption', 'rawnaq' ),
				'type'  => 'text',
			],
			'orientation'  => $common + [
				'label'   => esc_html__( 'Direction', 'rawnaq' ),
				'type'    => 'select',
				'options' => [
					'horizontal' => esc_html__( 'Side by side', 'rawnaq' ),
					'vertical'   => esc_html__( 'Top and bottom', 'rawnaq' ),
				],
				'default' => 'horizontal',
			],
			'ratio'        => $common + [
				'label'   => esc_html__( 'Shape', 'rawnaq' ),
				'type'    => 'select',
				'options' => array_map( 'esc_html', rawnaq_ba_ratios() ),
				'default' => '3/2',
			],
			'position'     => $common + [
				'label'          => esc_html__( 'Start of the handle (%)', 'rawnaq' ),
				'type'           => 'range',
				'default'        => '50',
				'range_settings' => [
					'min'  => 0,
					'max'  => 100,
					'step' => 1,
				],
			],
			'show_labels'  => $switch + [
				'label'   => esc_html__( 'Show the labels', 'rawnaq' ),
				'default' => 'on',
			],
			'follow_mouse' => $switch + [
				'label'   => esc_html__( 'Handle follows the mouse', 'rawnaq' ),
				'default' => 'off',
			],
		];
	}

	public function render( $attrs, $content = null, $render_slug = '' ) {
		wp_enqueue_style( 'rawnaq-before-after' );
		wp_enqueue_script( 'rawnaq-before-after' );

		$p       = $this->props;
		$samples = rawnaq_ba_samples();
		return rawnaq_ba_markup(
			rawnaq_ba_cfg_sanitize(
				[
					'beforeUrl'   => ! empty( $p['before_image'] ) ? $p['before_image'] : $samples['before'],
					'beforeLabel' => $p['before_label'] ?? '',
					'afterUrl'    => ! empty( $p['after_image'] ) ? $p['after_image'] : $samples['after'],
					'afterLabel'  => $p['after_label'] ?? '',
					'caption'     => $p['caption'] ?? '',
					'orientation' => $p['orientation'] ?? '',
					'ratio'       => $p['ratio'] ?? '',
					'position'    => isset( $p['position'] ) ? (float) $p['position'] : 50,
					'showLabels'  => 'off' !== ( $p['show_labels'] ?? 'on' ),
					'followMouse' => 'on' === ( $p['follow_mouse'] ?? 'off' ),
				]
			)
		);
	}
}
