<?php
/**
 * The look of widgets and blocks: "Quiet" (ink, paper and one accent colour, no
 * shadows) or "Colourful" (the first look of the plugin).
 *
 * The look of the site decides what a widget looks like until someone chooses a
 * look or colours for that widget. New sites start with Quiet. A site that had
 * the plugin before keeps Colourful until its owner changes the setting, so an
 * update never changes a page.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Look of widgets without a look of their own.
 *
 * @return string "quiet" or "classic".
 */
function rawnaq_site_look() {
	$settings = get_option( 'rawnaq_settings', [] );
	$look     = is_array( $settings ) && 'quiet' === ( $settings['look'] ?? '' ) ? 'quiet' : 'classic';

	/**
	 * Filter the look of the site.
	 *
	 * @param string $look "quiet" or "classic".
	 */
	return 'quiet' === apply_filters( 'rawnaq_site_look', $look ) ? 'quiet' : 'classic';
}

/**
 * Names of the looks.
 *
 * @return array<string, string>
 */
function rawnaq_look_options() {
	return [
		'quiet'   => __( 'Quiet: one accent colour, no shadows', 'rawnaq' ),
		'classic' => __( 'Colourful', 'rawnaq' ),
	];
}

/**
 * The Quiet colour for a default colour of the colourful look.
 *
 * Only defaults go through here, never a colour that someone has chosen.
 *
 * @param string $color Default colour.
 * @param string $key   Name of the setting. Some colours depend on their use, and
 *                      colours that carry a meaning, such as "sold", stay.
 * @return string
 */
function rawnaq_quiet_color( $color, $key = '' ) {
	$key = strtolower( str_replace( '_', '', $key ) );
	if ( preg_match( '/status|sold|reserved|available|success|error/', $key ) ) {
		return $color;
	}

	$hex = strtolower( trim( $color ) );

	// Text and icons on a tinted badge, and text on a button.
	if ( '#92400e' === $hex ) {
		return preg_match( '/button|cta/', $key ) ? '#ffffff' : '#5f493a';
	}
	if ( 'accentdeep' === $key ) {
		return '#5f493a';
	}

	$colors = [
		// First accent.
		'#0f766e' => '#7b5f4c',
		'#6366f1' => '#7b5f4c',
		'#4f46e5' => '#7b5f4c',
		'#e8793a' => '#7b5f4c',
		'#d4a017' => '#7b5f4c',
		'#fbbf24' => '#7b5f4c',
		'#f59e0b' => '#7b5f4c',
		'#ec4899' => '#7b5f4c',
		'#8b5cf6' => '#7b5f4c',
		'#06b6d4' => '#7b5f4c',
		'#10b981' => '#7b5f4c',
		'#ef4444' => '#7b5f4c',
		// Darker and second colours.
		'#4338ca' => '#1f2221',
		'#7c3aed' => '#1f2221',
		'#134e4a' => '#5f493a',
		'#115e59' => '#5f493a',
		'#d4a92a' => '#968177',
		'#26b8b8' => '#66696c',
		// Paper, lines and text.
		'#fef3c7' => '#efebe4',
		'#d7e2dc' => '#e3dfd8',
		'#e2e8f0' => '#e3dfd8',
		'#e6e2f0' => '#d6d1c8',
		'#cbd5e1' => '#cfc9bf',
		'#c2c2c2' => '#cfc9bf',
		'#13231c' => '#1f2221',
		'#5c6f66' => '#66696c',
		'rgba(99, 102, 241, 0.45)' => 'rgba(123, 95, 76, 0.25)',
	];
	return $colors[ $hex ] ?? $color;
}

/**
 * Whether a default is a plain colour.
 *
 * @param mixed $value Default of a setting.
 * @return bool
 */
function rawnaq_is_color_default( $value ) {
	return is_string( $value ) && (bool) preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i', trim( $value ) );
}

/**
 * Replace the colours in a default: a colour, a list of items, or such a list as JSON.
 *
 * @param mixed  $value Default of a setting.
 * @param string $key   Name of the setting.
 * @return mixed
 */
function rawnaq_quiet_default( $value, $key = '' ) {
	if ( is_array( $value ) ) {
		foreach ( $value as $name => $item ) {
			$value[ $name ] = rawnaq_quiet_default( $item, is_string( $name ) ? $name : $key );
		}
		return $value;
	}
	if ( rawnaq_is_color_default( $value ) ) {
		return rawnaq_quiet_color( $value, $key );
	}
	if ( is_string( $value ) && '[' === substr( ltrim( $value ), 0, 1 ) && false !== strpos( $value, '#' ) ) {
		$list = json_decode( $value, true );
		if ( is_array( $list ) ) {
			return wp_json_encode( rawnaq_quiet_default( $list, $key ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		}
	}
	return $value;
}

/**
 * The name of a module from the name of its block, Elementor widget or Divi module.
 *
 * @param string $name Such as "rawnaq/hub-diagram", "rawnaq_hub_diagram" or "et_pb_rawnaq_hub_diagram".
 * @return string Such as "hub-diagram".
 */
function rawnaq_module_from_name( $name ) {
	$name = preg_replace( '/^(rawnaq(-pro)?\/|et_pb_rawnaq_|rawnaq_(pro_)?et_|rawnaq_)/', '', $name );
	return str_replace( '_', '-', $name );
}

/**
 * The Quiet default of one setting of a module.
 *
 * @param string $module Name of the module.
 * @param string $key    Name of the setting.
 * @param mixed  $value  Default of the colourful look.
 * @return mixed
 */
function rawnaq_quiet_module_default( $module, $key, $value ) {
	static $own = [];
	if ( ! isset( $own[ $module ] ) ) {
		/**
		 * Quiet defaults a module chooses itself, for example a pale accent on a dark panel.
		 *
		 * @param array  $defaults Defaults by the name of the setting.
		 * @param string $module   Name of the module.
		 */
		$own[ $module ] = (array) apply_filters( 'rawnaq_quiet_defaults', [], $module );
	}
	return $own[ $module ][ $key ] ?? rawnaq_quiet_default( $value, $key );
}

/**
 * Give the blocks of Rawnaq and Rawnaq Pro the look of the site.
 *
 * @param array $metadata Block metadata read from block.json.
 * @return array
 */
function rawnaq_look_block_metadata( $metadata ) {
	$name = (string) ( $metadata['name'] ?? '' );
	if ( 0 !== strpos( $name, 'rawnaq/' ) && 0 !== strpos( $name, 'rawnaq-pro/' ) ) {
		return $metadata;
	}
	if ( 'quiet' !== rawnaq_site_look() ) {
		return $metadata;
	}
	$module = rawnaq_module_from_name( $name );
	foreach ( $metadata['attributes'] ?? [] as $key => $attribute ) {
		if ( isset( $attribute['default'] ) ) {
			$metadata['attributes'][ $key ]['default'] = rawnaq_quiet_module_default( $module, $key, $attribute['default'] );
		}
	}
	if ( ! empty( $metadata['styles'] ) ) {
		$metadata['styles'] = [
			[
				'name'      => 'quiet',
				'label'     => __( 'Quiet', 'rawnaq' ),
				'isDefault' => true,
			],
			[
				'name'  => 'classic',
				'label' => __( 'Soft', 'rawnaq' ),
			],
		];
	}
	return $metadata;
}
// After the defaults that are filled in while the blocks are registered.
add_filter( 'block_type_metadata', 'rawnaq_look_block_metadata', 20 );

/**
 * The class for the look of the site, when a widget has no look of its own.
 *
 * @param string $class Classes of the widget.
 * @return string Classes with the look.
 */
function rawnaq_look_class( $class ) {
	if ( 'quiet' === rawnaq_site_look() && ! preg_match( '/(^|\s)is-style-(?!default(\s|$))/', $class ) ) {
		$class = trim( $class . ' is-style-quiet' );
	}
	return $class;
}

/**
 * Add a class to the first element of rendered markup.
 *
 * @param string $html  Markup.
 * @param string $class Classes, separated by spaces.
 * @return string
 */
function rawnaq_add_class_to_markup( $html, $class ) {
	if ( '' === trim( $class ) || '' === trim( $html ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		if ( in_array( $tags->get_tag(), [ 'STYLE', 'SCRIPT', 'LINK', 'NOSCRIPT', 'TEMPLATE' ], true ) ) {
			continue;
		}
		foreach ( preg_split( '/\s+/', trim( $class ) ) as $name ) {
			$tags->add_class( $name );
		}
		return $tags->get_updated_html();
	}
	return $html;
}

/**
 * Elementor keeps the styles of each page in a file. Make them again when the
 * look of the site changes, as it changes the default colours.
 *
 * @param mixed $old Settings before.
 * @param mixed $new Settings after.
 */
function rawnaq_look_clear_elementor_css( $old, $new ) {
	$before = is_array( $old ) ? ( $old['look'] ?? '' ) : '';
	$after  = is_array( $new ) ? ( $new['look'] ?? '' ) : '';
	if ( $before !== $after && did_action( 'elementor/loaded' ) && ! empty( \Elementor\Plugin::$instance->files_manager ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
}
add_action( 'update_option_rawnaq_settings', 'rawnaq_look_clear_elementor_css', 10, 2 );

/**
 * Whether a tag is one of the plugin's Divi modules.
 *
 * @param string $slug Slug of the module.
 * @return bool
 */
function rawnaq_is_divi_module( $slug ) {
	return is_string( $slug ) && (bool) preg_match( '/^(et_pb_)?rawnaq_/', $slug );
}

/**
 * Give a Divi module a "Look" setting and the default colours of the site's look.
 *
 * @param array $fields Settings of the module.
 * @return array
 */
function rawnaq_look_divi_fields( $fields ) {
	$slug = substr( current_filter(), strlen( 'et_pb_all_fields_unprocessed_' ) );
	if ( ! is_array( $fields ) ) {
		return $fields;
	}
	if ( 'quiet' === rawnaq_site_look() ) {
		$module = rawnaq_module_from_name( $slug );
		foreach ( $fields as $key => $field ) {
			if ( is_array( $field ) && isset( $field['default'] ) ) {
				$fields[ $key ]['default'] = rawnaq_quiet_module_default( $module, $key, $field['default'] );
			}
		}
	}
	$fields['rawnaq_look'] = [
		'label'           => esc_html__( 'Look', 'rawnaq' ),
		'type'            => 'select',
		'option_category' => 'layout',
		'options'         => [
			''        => esc_html__( 'As set for the site', 'rawnaq' ),
			'quiet'   => esc_html__( 'Quiet', 'rawnaq' ),
			'classic' => esc_html__( 'Soft', 'rawnaq' ),
		],
		'default'         => '',
		'tab_slug'        => 'general',
		'toggle_slug'     => 'main_content',
		'description'     => esc_html__( 'Quiet has thin lines and no shadows. Soft has rounder corners and shadows.', 'rawnaq' ),
	];
	return $fields;
}

/**
 * Watch the fields of the plugin's Divi modules. Divi names the filter after the module.
 */
function rawnaq_look_watch_divi() {
	$modules = [ 'before_after', 'bento_grid', 'case_study_grid', 'floating_dock', 'flow_chart', 'hub_diagram', 'material_calc', 'scroll_progress_toc', 'scroll_story', 'scroll_timeline', 'smart_form', 'tilt_card' ];

	/**
	 * Filter the slugs of the Divi modules that follow the look of the site.
	 *
	 * @param string[] $slugs Slugs.
	 */
	$slugs = apply_filters( 'rawnaq_divi_module_slugs', preg_filter( '/^/', 'rawnaq_et_', $modules ) );
	foreach ( $slugs as $slug ) {
		add_filter( 'et_pb_all_fields_unprocessed_' . $slug, 'rawnaq_look_divi_fields' );
	}
}
// Before the modules are made, which is at the default priority.
add_action( 'et_builder_ready', 'rawnaq_look_watch_divi', 5 );

/**
 * Put the class of the look on a Divi module.
 *
 * @param string|array $output Markup, or data in the builder.
 * @param string       $slug   Slug of the module.
 * @param object       $module The module.
 * @return string|array
 */
function rawnaq_look_divi_output( $output, $slug = '', $module = null ) {
	if ( ! is_string( $output ) || ! rawnaq_is_divi_module( $slug ) ) {
		return $output;
	}
	$look  = is_object( $module ) && isset( $module->props['rawnaq_look'] ) ? $module->props['rawnaq_look'] : '';
	$class = in_array( $look, [ 'quiet', 'classic' ], true ) ? 'is-style-' . $look : rawnaq_look_class( '' );
	return rawnaq_add_class_to_markup( $output, $class );
}
add_filter( 'et_module_shortcode_output', 'rawnaq_look_divi_output', 10, 3 );
