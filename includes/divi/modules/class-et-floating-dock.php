<?php
/**
 * Rawnaq Divi Module: Floating Dock & Fast Action Bar
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rawnaq_ET_Floating_Dock extends ET_Builder_Module {

	public $slug       = 'rawnaq_et_floating_dock';
	public $vb_support = 'on';

	const DEFAULT_GREETING  = 'আসসালামু আলাইকুম, সাহায্য লাগবে?';
	const DEFAULT_MESSAGE   = 'আসসালামু আলাইকুম, আমি {pageTitle} থেকে যোগাযোগ করছি।';
	const DEFAULT_FORM_NOTE = 'We are offline right now. Leave a message and we will reply by email.';

	public function init() {
		$this->name            = esc_html__( 'Rawnaq Floating Dock', 'rawnaq' );
		$this->icon_path       = 'admin-links';
		$this->main_css_element = '%%order_class%% .rawnaq-dock-container';
	}

	public function get_settings_modal_toggles() {
		return [
			'general' => [
				'toggles' => [
					'main_content' => esc_html__( 'Dock', 'rawnaq' ),
					'items'        => esc_html__( 'Items and Agents', 'rawnaq' ),
					'whatsapp'     => esc_html__( 'WhatsApp Contact Mode', 'rawnaq' ),
					'visibility'   => esc_html__( 'Page Visibility', 'rawnaq' ),
					'style'        => esc_html__( 'Style', 'rawnaq' ),
				],
			],
		];
	}

	/** A text/select field that only shows in WhatsApp mode. */
	private function wa_field( $label, $type, $default = '', $extra = [] ) {
		return array_merge( [
			'label'           => $label,
			'type'            => $type,
			'option_category' => 'basic_option',
			'default'         => $default,
			'show_if'         => [ 'whatsapp_mode' => 'on' ],
			'toggle_slug'     => 'whatsapp',
		], $extra );
	}

	private function toggle_field( $label, $default, $toggle, $extra = [] ) {
		return array_merge( [
			'label'           => $label,
			'type'            => 'yes_no_button',
			'option_category' => 'configuration',
			'options'         => [
				'off' => esc_html__( 'No', 'rawnaq' ),
				'on'  => esc_html__( 'Yes', 'rawnaq' ),
			],
			'default'         => $default,
			'toggle_slug'     => $toggle,
		], $extra );
	}

	public function get_fields() {
		$timezones = function_exists( 'rawnaq_dock_timezone_options' ) ? rawnaq_dock_timezone_options() : [];
		$schedule  = function_exists( 'rawnaq_dock_default_schedule' ) ? wp_json_encode( rawnaq_dock_default_schedule() ) : '';

		return [
			'dock_position' => [
				'label'           => esc_html__( 'Screen Dock Position', 'rawnaq' ),
				'type'            => 'select',
				'option_category' => 'layout',
				'options'         => [
					'bottom' => esc_html__( 'Bottom Center (Mac Dock Style)', 'rawnaq' ),
					'right'  => esc_html__( 'Right Side / Floating Corner', 'rawnaq' ),
					'left'   => esc_html__( 'Left Side', 'rawnaq' ),
				],
				'default'         => 'bottom',
				'show_if'         => [ 'whatsapp_mode' => 'off' ],
				'toggle_slug'     => 'main_content',
			],
			'position_wa' => $this->wa_field( esc_html__( 'Dock Position', 'rawnaq' ), 'select', '', [
				'options'     => [
					''      => esc_html__( 'Automatic (Bottom Right)', 'rawnaq' ),
					'left'  => esc_html__( 'Bottom Left', 'rawnaq' ),
					'right' => esc_html__( 'Bottom Right', 'rawnaq' ),
				],
				'toggle_slug' => 'main_content',
			] ),
			'whatsapp_mode' => [
				'label'           => esc_html__( 'Enable WhatsApp / Omni-Channel Contact Mode', 'rawnaq' ),
				'type'            => 'yes_no_button',
				'option_category' => 'configuration',
				'options'         => [
					'off' => esc_html__( 'No (Classic Action Dock)', 'rawnaq' ),
					'on'  => esc_html__( 'Yes (WhatsApp Multi-Agent)', 'rawnaq' ),
				],
				'default'         => 'off',
				'toggle_slug'     => 'main_content',
			],
			'items_json' => [
				'label'           => esc_html__( 'Dock Action Items JSON', 'rawnaq' ),
				'type'            => 'textarea',
				'option_category' => 'basic_option',
				'description'     => esc_html__( 'JSON array of items with label, icon, link, target, badge, and color', 'rawnaq' ),
				'default'         => '[{"label":"WhatsApp","icon":"dashicons-format-chat","link":"https://wa.me/15551234567","badge":"","color":"#25D366"},{"label":"Call Studio","icon":"dashicons-phone","link":"tel:+15551234567","badge":"","color":"#6366f1"},{"label":"Get Quote","icon":"dashicons-clipboard","link":"#rawnaq-get-quote","badge":"Fast","color":"#f59e0b"},{"label":"Scroll to Top","icon":"dashicons-arrow-up-alt2","link":"#top","badge":"","color":"#10b981"}]',
				'show_if'         => [ 'whatsapp_mode' => 'off' ],
				'toggle_slug'     => 'items',
			],
			'wa_agents_json' => [
				'label'           => esc_html__( 'WhatsApp Agents JSON', 'rawnaq' ),
				'type'            => 'textarea',
				'option_category' => 'basic_option',
				'description'     => esc_html__( 'JSON array of agents [{name, role, number, msg, avatar}]. Numbers: country code, no + or spaces; or enter the local format and set the default country code.', 'rawnaq' ),
				'default'         => '[{"name":"Support Desk","role":"Customer Service","number":"15551234567","msg":"Hello! I have a question about your services."},{"name":"Sales Team","role":"Commercial Inquiries","number":"15559876543","msg":"Hi! I would like to get a quote."}]',
				'show_if'         => [ 'whatsapp_mode' => 'on' ],
				'toggle_slug'     => 'items',
			],

			'primary_channel' => $this->wa_field( esc_html__( 'Primary Floating Channel', 'rawnaq' ), 'select', 'whatsapp', [
				'options' => [
					'whatsapp'  => esc_html__( 'WhatsApp Chat', 'rawnaq' ),
					'call'      => esc_html__( 'Phone Call', 'rawnaq' ),
					'messenger' => esc_html__( 'FB Messenger', 'rawnaq' ),
				],
			] ),
			'default_country' => $this->wa_field( esc_html__( 'Default Country Code', 'rawnaq' ), 'text', '', [
				'description' => esc_html__( 'Digits only. Added to agent numbers typed in local format.', 'rawnaq' ),
			] ),
			'default_msg'     => $this->wa_field( esc_html__( 'Default Prefilled Message', 'rawnaq' ), 'textarea', self::DEFAULT_MESSAGE ),
			'greeting_text'   => $this->wa_field( esc_html__( 'Greeting Bubble Message', 'rawnaq' ), 'text', self::DEFAULT_GREETING ),
			'sec_call'        => $this->wa_field( esc_html__( 'Secondary Phone Number', 'rawnaq' ), 'text' ),
			'sec_messenger'   => $this->wa_field( esc_html__( 'Secondary Messenger User', 'rawnaq' ), 'text' ),
			'sec_email'       => $this->wa_field( esc_html__( 'Secondary Email Address', 'rawnaq' ), 'text' ),
			'sec_telegram'    => $this->wa_field( esc_html__( 'Secondary Telegram User', 'rawnaq' ), 'text' ),

			'timezone'      => $this->wa_field( esc_html__( 'Business Timezone', 'rawnaq' ), 'select', '', [
				'options' => $timezones,
			] ),
			'schedule_json' => $this->wa_field( esc_html__( 'Business Weekly Schedule JSON', 'rawnaq' ), 'textarea', $schedule, [
				'description' => esc_html__( 'Days mon to sun, each {"enabled": true, "open": "09:00", "close": "18:00"} in 24h time. An unreadable value falls back to Monday to Friday, 09:00 to 18:00.', 'rawnaq' ),
			] ),

			'off_hours_behavior'     => $this->wa_field( esc_html__( 'Off-hours Behavior', 'rawnaq' ), 'select', 'offline_badge', [
				'options' => [
					'hide'          => esc_html__( 'Hide Dock Completely', 'rawnaq' ),
					'offline_badge' => esc_html__( 'Show with Offline Badge', 'rawnaq' ),
					'lead_form'     => esc_html__( 'Offline lead / email form', 'rawnaq' ),
					'redirect'      => esc_html__( 'Redirect Clicks to URL', 'rawnaq' ),
				],
			] ),
			'off_hours_redirect_url' => $this->wa_field( esc_html__( 'Offline Redirect URL / Contact link', 'rawnaq' ), 'text', '', [
				'show_if' => [ 'whatsapp_mode' => 'on', 'off_hours_behavior' => 'redirect' ],
			] ),
			'off_hours_email'        => $this->wa_field( esc_html__( 'Offline Lead Email', 'rawnaq' ), 'text', '', [
				'description' => esc_html__( 'Used by the offline lead form (mailto). Falls back to Secondary Email if empty.', 'rawnaq' ),
				'show_if'     => [ 'whatsapp_mode' => 'on', 'off_hours_behavior' => 'lead_form' ],
			] ),
			'off_hours_form_note'    => $this->wa_field( esc_html__( 'Offline Form Note', 'rawnaq' ), 'textarea', self::DEFAULT_FORM_NOTE, [
				'show_if' => [ 'whatsapp_mode' => 'on', 'off_hours_behavior' => 'lead_form' ],
			] ),

			'desktop_action' => $this->wa_field( esc_html__( 'Desktop Chat Action', 'rawnaq' ), 'select', 'choice', [
				'options' => [
					'choice' => esc_html__( 'Show options (Web + QR)', 'rawnaq' ),
					'web'    => esc_html__( 'Open WhatsApp Web directly', 'rawnaq' ),
					'qr'     => esc_html__( 'QR first (Web still available)', 'rawnaq' ),
				],
			] ),
			'trigger_delay'  => $this->wa_field( esc_html__( 'Trigger Delay (sec)', 'rawnaq' ), 'text', '0' ),
			'trigger_scroll' => $this->wa_field( esc_html__( 'Trigger Scroll (%)', 'rawnaq' ), 'text', '0' ),

			'hide_mobile'  => $this->toggle_field( esc_html__( 'Hide on Mobile', 'rawnaq' ), 'off', 'main_content' ),
			'hide_desktop' => $this->toggle_field( esc_html__( 'Hide on Desktop', 'rawnaq' ), 'off', 'main_content' ),
			'autohide'     => $this->toggle_field( esc_html__( 'Hide on scroll down', 'rawnaq' ), 'off', 'main_content' ),
			'safe_offset'  => [
				'label'           => esc_html__( 'Extra Bottom Offset (cookie / banners)', 'rawnaq' ),
				'type'            => 'range',
				'option_category' => 'layout',
				'default'         => '0',
				'range_settings'  => [
					'min'  => 0,
					'max'  => 160,
					'step' => 1,
				],
				'toggle_slug'     => 'main_content',
			],

			'vis_mode'             => [
				'label'           => esc_html__( 'Show Dock On', 'rawnaq' ),
				'type'            => 'select',
				'option_category' => 'configuration',
				'options'         => [
					'all'     => esc_html__( 'Entire site', 'rawnaq' ),
					'include' => esc_html__( 'Only selected pages', 'rawnaq' ),
					// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- UI mode key.
					'exclude' => esc_html__( 'Everywhere except selected', 'rawnaq' ),
				],
				'default'         => 'all',
				'toggle_slug'     => 'visibility',
			],
			'vis_ids'              => [
				'label'           => esc_html__( 'Selected Page / Post IDs', 'rawnaq' ),
				'type'            => 'text',
				'option_category' => 'basic_option',
				'description'     => esc_html__( 'Comma separated, e.g. 12, 40', 'rawnaq' ),
				'default'         => '',
				'toggle_slug'     => 'visibility',
			],
			'vis_include_front'    => $this->toggle_field( esc_html__( 'Also match Front Page', 'rawnaq' ), 'off', 'visibility' ),
			'vis_include_products' => $this->toggle_field( esc_html__( 'Also match WooCommerce Products', 'rawnaq' ), 'off', 'visibility' ),
			'track_clicks'         => $this->toggle_field( esc_html__( 'Track Clicks (site-wide counter)', 'rawnaq' ), 'on', 'visibility' ),

			'enable_magnify' => [
				'label'           => esc_html__( 'Enable Mac OS Fisheye Magnification', 'rawnaq' ),
				'type'            => 'yes_no_button',
				'option_category' => 'configuration',
				'options'         => [
					'on'  => esc_html__( 'Yes', 'rawnaq' ),
					'off' => esc_html__( 'No', 'rawnaq' ),
				],
				'default'         => 'on',
				'toggle_slug'     => 'style',
			],
			'max_scale' => [
				'label'           => esc_html__( 'Magnification Max Scale Factor', 'rawnaq' ),
				'type'            => 'range',
				'option_category' => 'layout',
				'default'         => '1.6',
				'range_settings'  => [
					'min'  => 1.1,
					'max'  => 2.2,
					'step' => 0.05,
				],
				'toggle_slug'     => 'style',
			],
			'item_size' => [
				'label'           => esc_html__( 'Item Base Size (px)', 'rawnaq' ),
				'type'            => 'range',
				'option_category' => 'layout',
				'default'         => '48',
				'range_settings'  => [
					'min'  => 32,
					'max'  => 72,
					'step' => 2,
				],
				'toggle_slug'     => 'style',
			],
			'dock_bg' => [
				'label'        => esc_html__( 'Dock Glass Background', 'rawnaq' ),
				'type'         => 'color-alpha',
				'custom_color' => true,
				'default'      => 'rgba(255, 255, 255, 0.55)',
				'toggle_slug'  => 'style',
			],
			'dock_border' => [
				'label'        => esc_html__( 'Dock Glass Border', 'rawnaq' ),
				'type'         => 'color-alpha',
				'custom_color' => true,
				'default'      => 'rgba(255, 255, 255, 0.5)',
				'toggle_slug'  => 'style',
			],
			'dock_blur' => [
				'label'           => esc_html__( 'Glass Backdrop Blur (px)', 'rawnaq' ),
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
			'dock_radius' => [
				'label'           => esc_html__( 'Dock Border Radius (px)', 'rawnaq' ),
				'type'            => 'range',
				'option_category' => 'layout',
				'default'         => '24',
				'range_settings'  => [
					'min'  => 0,
					'max'  => 40,
					'step' => 1,
				],
				'toggle_slug'     => 'style',
			],
		];
	}

	/** A prop, or the field default when Divi did not pass it at all. */
	private function dock_prop( $key, $default = '' ) {
		return isset( $this->props[ $key ] ) ? $this->props[ $key ] : $default;
	}

	public function render( $attrs, $content = null, $render_slug = '' ) {
		$visible = rawnaq_dock_is_visible( [
			'mode'             => $this->dock_prop( 'vis_mode', 'all' ),
			'ids'              => $this->dock_prop( 'vis_ids' ),
			'include_front'    => 'on' === $this->dock_prop( 'vis_include_front', 'off' ),
			'include_products' => 'on' === $this->dock_prop( 'vis_include_products', 'off' ),
		] );
		if ( ! $visible ) {
			return '';
		}

		wp_enqueue_style( 'rawnaq-floating-dock' );
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_script( 'rawnaq-floating-dock' );

		$is_wa_mode   = 'on' === $this->dock_prop( 'whatsapp_mode', 'off' );
		$track_clicks = 'off' !== $this->dock_prop( 'track_clicks', 'on' );
		$item_size    = absint( $this->dock_prop( 'item_size', 48 ) );

		$position = $this->dock_prop( 'dock_position', 'bottom' );
		if ( $is_wa_mode ) {
			wp_enqueue_script( 'rawnaq-qrcode' );
			// Docks saved before this field existed keep following the screen position.
			$position = $this->dock_prop( 'position_wa' )
				? $this->dock_prop( 'position_wa' )
				: ( 'left' === $position ? 'left' : 'right' );
		}

		$cfg = [
			'whatsapp'     => $is_wa_mode,
			'position'     => $position,
			'hide_mobile'  => 'on' === $this->dock_prop( 'hide_mobile', 'off' ),
			'hide_desktop' => 'on' === $this->dock_prop( 'hide_desktop', 'off' ),
			'magnify'      => 'on' === $this->dock_prop( 'enable_magnify', 'on' ),
			'max_scale'    => floatval( $this->dock_prop( 'max_scale', 1.6 ) ),
			'item_size'    => $item_size,
			'track_clicks' => $track_clicks,
			'autohide'     => 'on' === $this->dock_prop( 'autohide', 'off' ),
			'sizes'        => [
				'--dock-blur'        => intval( $this->dock_prop( 'dock_blur', 16 ) ),
				'--dock-radius'      => intval( $this->dock_prop( 'dock_radius', 24 ) ),
				'--dock-item-size'   => $item_size,
				'--dock-offset'      => 20,
				'--dock-safe-offset' => intval( $this->dock_prop( 'safe_offset', 0 ) ),
			],
			'colors'       => [
				'--dock-bg'     => [ $this->dock_prop( 'dock_bg' ), 'rgba(255, 255, 255, 0.55)' ],
				'--dock-border' => [ $this->dock_prop( 'dock_border' ), 'rgba(255, 255, 255, 0.5)' ],
			],
		];

		if ( $is_wa_mode ) {
			$cfg['wa'] = rawnaq_dock_wa_config( [
				'primaryChannel'   => $this->dock_prop( 'primary_channel', 'whatsapp' ),
				'agents'           => rawnaq_dock_decode_json( $this->dock_prop( 'wa_agents_json', '[]' ) ),
				'defaultCountry'   => $this->dock_prop( 'default_country' ),
				'defaultMsg'       => $this->dock_prop( 'default_msg', self::DEFAULT_MESSAGE ),
				'secCall'          => $this->dock_prop( 'sec_call' ),
				'secMessenger'     => $this->dock_prop( 'sec_messenger' ),
				'secEmail'         => $this->dock_prop( 'sec_email' ),
				'secTelegram'      => $this->dock_prop( 'sec_telegram' ),
				'timezone'         => $this->dock_prop( 'timezone' ),
				'schedule'         => $this->dock_prop( 'schedule_json' ),
				'offHoursBehavior' => $this->dock_prop( 'off_hours_behavior', 'offline_badge' ),
				'offHoursRedirect' => $this->dock_prop( 'off_hours_redirect_url' ),
				'offHoursEmail'    => $this->dock_prop( 'off_hours_email' ),
				'offHoursFormNote' => $this->dock_prop( 'off_hours_form_note', self::DEFAULT_FORM_NOTE ),
				'desktopAction'    => $this->dock_prop( 'desktop_action', 'choice' ),
				'triggerDelay'     => $this->dock_prop( 'trigger_delay', 0 ),
				'triggerScroll'    => $this->dock_prop( 'trigger_scroll', 0 ),
				'greetingText'     => $this->dock_prop( 'greeting_text', self::DEFAULT_GREETING ),
				'trackClicks'      => $track_clicks,
			] );
		} else {
			$cfg['items'] = rawnaq_dock_normalize_items( rawnaq_dock_decode_json( $this->dock_prop( 'items_json' ) ), 'divi' );
		}

		return rawnaq_dock_markup( $cfg );
	}
}
