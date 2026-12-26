<?php
/**
 * What every Rawnaq widget in Elementor shares.
 *
 * - A "Look" setting, and the default colours of the site's look.
 * - Dynamic tags for text, links and pictures.
 * - The site's global colours, also where a colour is used by PHP.
 * - No extra wrapper element when Elementor's optimized markup is on.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Rawnaq_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Whether the "Look" setting has been added.
	 *
	 * @var bool
	 */
	private $has_look = false;

	/**
	 * Leave out the inner wrapper when the site uses Elementor's optimized markup.
	 */
	public function has_widget_inner_wrapper(): bool {
		$plugin = \Elementor\Plugin::$instance;
		return empty( $plugin->experiments ) || ! $plugin->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * Add the "Look" section in front of the widget's own sections.
	 *
	 * @param string $section_id Section.
	 * @param array  $args       Settings of the section.
	 */
	public function start_controls_section( $section_id, array $args = [] ) {
		if ( ! $this->has_look ) {
			$this->has_look = true;
			parent::start_controls_section( 'rawnaq_look_section', [
				'label' => esc_html__( 'Look', 'rawnaq' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			] );
			parent::add_control( 'rawnaq_look', [
				'label'        => esc_html__( 'Look', 'rawnaq' ),
				'type'         => \Elementor\Controls_Manager::SELECT,
				'options'      => [
					'quiet'   => esc_html__( 'Quiet', 'rawnaq' ),
					'classic' => esc_html__( 'Soft', 'rawnaq' ),
				],
				'default'      => rawnaq_site_look(),
				'prefix_class' => 'is-style-',
				'description'  => esc_html__( 'Quiet has thin lines and no shadows. Soft has rounder corners and shadows. The colours below stay as they are.', 'rawnaq' ),
			] );
			parent::end_controls_section();
		}
		parent::start_controls_section( $section_id, $args );
	}

	/**
	 * Add a control with the defaults of the site's look and with dynamic tags.
	 *
	 * @param string $id      Control.
	 * @param array  $args    Settings of the control.
	 * @param array  $options Options.
	 * @return bool
	 */
	public function add_control( $id, array $args, $options = [] ) {
		return parent::add_control( $id, $this->prepare_control( $id, $args ), $options );
	}

	/**
	 * Settings with the site's global colours in place of their references.
	 *
	 * Elementor writes global colours into the page's CSS. Colours that a widget
	 * reads in PHP need the CSS variable instead.
	 *
	 * @param string $setting_key Optional. One setting.
	 * @return mixed
	 */
	public function get_settings_for_display( $setting_key = null ) {
		$settings = parent::get_settings_for_display();
		if ( is_array( $settings ) ) {
			$settings = $this->with_global_colors( $settings, $this->get_controls() );
			if ( $setting_key ) {
				return $settings[ $setting_key ] ?? null;
			}
			return $settings;
		}
		return $setting_key ? parent::get_settings_for_display( $setting_key ) : $settings;
	}

	/**
	 * @param array $settings Settings of the widget or of one item of a list.
	 * @param array $controls Controls the settings belong to.
	 * @return array
	 */
	private function with_global_colors( $settings, $controls ) {
		$globals = isset( $settings['__globals__'] ) && is_array( $settings['__globals__'] ) ? $settings['__globals__'] : [];
		foreach ( (array) $controls as $key => $control ) {
			$name = is_string( $key ) ? $key : ( $control['name'] ?? '' );
			$type = $control['type'] ?? '';
			if ( 'color' === $type && ! empty( $globals[ $name ] ) && preg_match( '/colors\?id=([\w-]+)/', $globals[ $name ], $match ) ) {
				$settings[ $name ] = 'var(--e-global-color-' . $match[1] . ')';
			} elseif ( 'repeater' === $type && ! empty( $settings[ $name ] ) && is_array( $settings[ $name ] ) ) {
				foreach ( $settings[ $name ] as $index => $item ) {
					if ( is_array( $item ) && ! empty( $item['__globals__'] ) ) {
						$settings[ $name ][ $index ] = $this->with_global_colors( $item, $control['fields'] ?? [] );
					}
				}
			}
		}
		return $settings;
	}

	/**
	 * @param string $id   Control.
	 * @param array  $args Settings of the control.
	 * @return array
	 */
	private function prepare_control( $id, $args ) {
		$type = $args['type'] ?? '';
		if ( in_array( $type, [ 'text', 'textarea', 'wysiwyg', 'url', 'media' ], true ) && ! isset( $args['dynamic'] ) ) {
			$args['dynamic'] = [ 'active' => true ];
		}
		if ( 'repeater' === $type && isset( $args['fields'] ) && is_array( $args['fields'] ) ) {
			foreach ( $args['fields'] as $key => $field ) {
				if ( is_array( $field ) ) {
					$args['fields'][ $key ] = $this->prepare_control( is_string( $key ) ? $key : ( $field['name'] ?? '' ), $field );
				}
			}
		}
		if ( isset( $args['default'] ) && 'quiet' === rawnaq_site_look() ) {
			$args['default'] = rawnaq_quiet_module_default( rawnaq_module_from_name( $this->get_name() ), $id, $args['default'] );
		}
		return $args;
	}
}
