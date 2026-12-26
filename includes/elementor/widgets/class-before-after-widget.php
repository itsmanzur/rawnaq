<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rawnaq_Before_After_Widget extends Rawnaq_Elementor_Widget {

	public function get_name() {
		return 'rawnaq_before_after';
	}

	public function get_title() {
		return esc_html__( 'Before/After Slider', 'rawnaq' );
	}

	public function get_icon() {
		return 'eicon-image-before-after';
	}

	public function get_categories() {
		return [ 'rawnaq' ];
	}

	public function get_keywords() {
		return [ 'before', 'after', 'compare', 'image', 'renovation', 'slider' ];
	}

	public function get_style_depends() {
		return [ 'rawnaq-before-after' ];
	}

	public function get_script_depends() {
		return [ 'rawnaq-before-after' ];
	}

	protected function register_controls() {
		$samples = rawnaq_ba_samples();

		$this->start_controls_section( 's_pictures', [
			'label' => esc_html__( 'Pictures', 'rawnaq' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'before', [
			'label'       => esc_html__( 'Before', 'rawnaq' ),
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'description' => esc_html__( 'Take both pictures from the same spot.', 'rawnaq' ),
			'default'     => [ 'url' => $samples['before'] ],
		] );
		$this->add_control( 'before_label', [
			'label'   => esc_html__( 'Label', 'rawnaq' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => esc_html__( 'Before', 'rawnaq' ),
		] );
		$this->add_control( 'after', [
			'label'     => esc_html__( 'After', 'rawnaq' ),
			'type'      => \Elementor\Controls_Manager::MEDIA,
			'default'   => [ 'url' => $samples['after'] ],
			'separator' => 'before',
		] );
		$this->add_control( 'after_label', [
			'label'   => esc_html__( 'Label', 'rawnaq' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => esc_html__( 'After', 'rawnaq' ),
		] );
		$this->add_control( 'caption', [
			'label'     => esc_html__( 'Caption', 'rawnaq' ),
			'type'      => \Elementor\Controls_Manager::TEXT,
			'separator' => 'before',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 's_slider', [
			'label' => esc_html__( 'Slider', 'rawnaq' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'orientation', [
			'label'   => esc_html__( 'Direction', 'rawnaq' ),
			'type'    => \Elementor\Controls_Manager::SELECT,
			'options' => [
				'horizontal' => esc_html__( 'Side by side', 'rawnaq' ),
				'vertical'   => esc_html__( 'Top and bottom', 'rawnaq' ),
			],
			'default' => 'horizontal',
		] );
		$this->add_control( 'ratio', [
			'label'   => esc_html__( 'Shape', 'rawnaq' ),
			'type'    => \Elementor\Controls_Manager::SELECT,
			'options' => array_map( 'esc_html', rawnaq_ba_ratios() ),
			'default' => '3/2',
		] );
		$this->add_control( 'position', [
			'label'   => esc_html__( 'Start of the handle (%)', 'rawnaq' ),
			'type'    => \Elementor\Controls_Manager::SLIDER,
			'range'   => [
				'px' => [
					'min' => 0,
					'max' => 100,
				],
			],
			'default' => [ 'size' => 50 ],
		] );
		$this->add_control( 'show_labels', [
			'label'        => esc_html__( 'Show the labels', 'rawnaq' ),
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );
		$this->add_control( 'follow_mouse', [
			'label'        => esc_html__( 'Handle follows the mouse', 'rawnaq' ),
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		] );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		$this->print_slider( [
			'beforeUrl'   => $s['before']['url'] ?? '',
			'beforeId'    => $s['before']['id'] ?? 0,
			'beforeAlt'   => $s['before']['alt'] ?? '',
			'beforeLabel' => $s['before_label'] ?? '',
			'afterUrl'    => $s['after']['url'] ?? '',
			'afterId'     => $s['after']['id'] ?? 0,
			'afterAlt'    => $s['after']['alt'] ?? '',
			'afterLabel'  => $s['after_label'] ?? '',
			'caption'     => $s['caption'] ?? '',
			'orientation' => $s['orientation'] ?? '',
			'ratio'       => $s['ratio'] ?? '',
			'position'    => $s['position']['size'] ?? 50,
			'showLabels'  => 'yes' === ( $s['show_labels'] ?? '' ),
			'followMouse' => 'yes' === ( $s['follow_mouse'] ?? '' ),
		] );
	}

	/**
	 * @param array $settings Settings for rawnaq_ba_cfg_sanitize().
	 */
	private function print_slider( $settings ) {
		echo rawnaq_ba_markup( rawnaq_ba_cfg_sanitize( $settings ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
	}
}
