<?php
/**
 * Floating Dock: one data normalizer and one renderer shared by the Elementor
 * widget, the Gutenberg block and the Divi module.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current request renders inside a page builder or the block editor.
 * Logged-in editors viewing the public page do not count.
 */
function rawnaq_dock_is_editor() {
	if ( class_exists( '\Elementor\Plugin' ) ) {
		$el = \Elementor\Plugin::$instance;
		if ( ! empty( $el->editor ) && method_exists( $el->editor, 'is_edit_mode' ) && $el->editor->is_edit_mode() ) {
			return true;
		}
		if ( ! empty( $el->preview ) && method_exists( $el->preview, 'is_preview_mode' ) && $el->preview->is_preview_mode() ) {
			return true;
		}
	}

	// Block editor server-side preview (block-renderer route with context=edit).
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only detection, capability checked.
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST && isset( $_GET['context'] ) && 'edit' === sanitize_key( wp_unslash( $_GET['context'] ) ) && current_user_can( 'edit_posts' ) ) {
		return true;
	}

	// Divi visual builder, on the page itself and in its AJAX re-renders.
	if ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) {
		return true;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only detection, capability checked.
	if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && 0 === strpos( sanitize_key( wp_unslash( $_REQUEST['action'] ) ), 'et_fb' ) && current_user_can( 'edit_posts' ) ) {
		return true;
	}

	return false;
}

/**
 * Timezone choices for the builder selects. '' follows the site setting.
 *
 * @return array<string, string>
 */
function rawnaq_dock_timezone_options() {
	return [
		/* translators: %s: the WordPress site timezone */
		''                    => sprintf( __( 'Site timezone (%s)', 'rawnaq' ), function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'UTC' ),
		'UTC'                 => 'UTC (GMT)',
		'America/New_York'    => 'New York (Eastern)',
		'America/Chicago'     => 'Chicago (Central)',
		'America/Los_Angeles' => 'Los Angeles (Pacific)',
		'America/Sao_Paulo'   => 'São Paulo',
		'Europe/London'       => 'London',
		'Europe/Paris'        => 'Paris / Berlin',
		'Europe/Istanbul'     => 'Istanbul',
		'Africa/Cairo'        => 'Cairo',
		'Asia/Dubai'          => 'Dubai',
		'Asia/Riyadh'         => 'Riyadh',
		'Asia/Karachi'        => 'Karachi',
		'Asia/Kolkata'        => 'India (Kolkata)',
		'Asia/Dhaka'          => 'Bangladesh (Dhaka)',
		'Asia/Jakarta'        => 'Jakarta',
		'Asia/Singapore'      => 'Singapore',
		'Asia/Shanghai'       => 'China (Shanghai)',
		'Asia/Tokyo'          => 'Tokyo',
		'Australia/Sydney'    => 'Sydney',
		// Legacy fixed offsets (kept for backward compatibility).
		'UTC+0'               => 'UTC+0 (legacy)',
		'UTC+1'               => 'UTC+1 (legacy)',
		'UTC+5.5'             => 'UTC+5:30 (legacy)',
		'UTC+6'               => 'UTC+6 (legacy)',
		'UTC+7'               => 'UTC+7 (legacy)',
		'UTC+8'               => 'UTC+8 (legacy)',
	];
}

/**
 * Resolve a stored timezone into something the frontend script understands:
 * an IANA zone ("Asia/Dhaka") or a fixed offset ("UTC+5.5").
 *
 * @param mixed $timezone Stored setting; '' means "use the site timezone".
 */
function rawnaq_dock_timezone( $timezone ) {
	$tz = is_string( $timezone ) ? trim( sanitize_text_field( $timezone ) ) : '';
	if ( '' === $tz ) {
		$tz = function_exists( 'wp_timezone_string' ) ? (string) wp_timezone_string() : '';
	}
	// A manual site offset arrives as "+05:30"; the script reads "UTC+5.5".
	if ( preg_match( '/^([+-])(\d{2}):(\d{2})$/', $tz, $m ) ) {
		return 'UTC' . $m[1] . ( (int) $m[2] + (int) $m[3] / 60 );
	}
	// A bare "UTC" would be read by the script as its old UTC+6 fallback.
	if ( '' === $tz || 'UTC' === $tz ) {
		return 'UTC+0';
	}
	return $tz;
}

/**
 * Weekly schedule used when none (or an unreadable one) is stored.
 *
 * @return array<string, array{enabled:bool,open:string,close:string}>
 */
function rawnaq_dock_default_schedule() {
	$out = [];
	foreach ( [ 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ] as $day ) {
		$out[ $day ] = [
			'enabled' => ! in_array( $day, [ 'sat', 'sun' ], true ),
			'open'    => '09:00',
			'close'   => '18:00',
		];
	}
	return $out;
}

/**
 * Decode a JSON setting. Divi stores quotes, brackets and backslashes encoded,
 * so a second attempt undoes that.
 *
 * @param mixed $raw JSON string or array.
 * @return array
 */
function rawnaq_dock_decode_json( $raw ) {
	if ( is_array( $raw ) ) {
		return $raw;
	}
	$raw  = trim( (string) $raw );
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		$clean = str_replace(
			[ '%22', '%91', '%93', '%92', '&#91;', '&#93;', '&quot;', '&#8220;', '&#8221;', '&#8243;', '“', '”', '″', '<br />', '<br>', '<p>', '</p>' ],
			[ '"', '[', ']', '\\', '[', ']', '"', '"', '"', '"', '"', '"', '"', ' ', ' ', ' ', ' ' ],
			$raw
		);
		$data = json_decode( $clean, true );
	}
	return is_array( $data ) ? $data : [];
}

/**
 * Normalize a weekly schedule. Days missing from a partial schedule stay closed.
 *
 * @param mixed $raw Array or JSON string.
 * @return array<string, array{enabled:bool,open:string,close:string}>
 */
function rawnaq_dock_schedule( $raw ) {
	$data = rawnaq_dock_decode_json( $raw );
	$days = [ 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ];
	if ( ! array_intersect( $days, array_keys( $data ) ) ) {
		return rawnaq_dock_default_schedule();
	}

	$time = static function ( $value, $fallback ) {
		return is_string( $value ) && preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', trim( $value ) ) ? trim( $value ) : $fallback;
	};

	$out = [];
	foreach ( $days as $day ) {
		$row         = isset( $data[ $day ] ) && is_array( $data[ $day ] ) ? $data[ $day ] : [];
		$out[ $day ] = [
			'enabled' => ! empty( $row['enabled'] ),
			'open'    => $time( $row['open'] ?? '', '09:00' ),
			'close'   => $time( $row['close'] ?? '', '18:00' ),
		];
	}
	return $out;
}

/**
 * Digits for a wa.me link, or '' when the number cannot be dialled internationally.
 *
 * @param string $number  Number as typed.
 * @param string $country Default country code, applied to local numbers (leading 0).
 */
function rawnaq_dock_wa_digits( $number, $country = '' ) {
	$digits  = preg_replace( '/\D+/', '', (string) $number );
	$country = preg_replace( '/\D+/', '', (string) $country );

	if ( 0 === strpos( $digits, '00' ) ) {
		$digits = substr( $digits, 2 );
	} elseif ( '' !== $country && 0 === strpos( $digits, '0' ) ) {
		$digits = $country . ltrim( $digits, '0' );
	}

	$length = strlen( $digits );
	return ( $length >= 8 && $length <= 15 && '0' !== $digits[0] ) ? $digits : '';
}

/**
 * True when a WhatsApp agent is hidden only because no default country code is set.
 *
 * @param array $wa Config from rawnaq_dock_wa_config().
 */
function rawnaq_dock_wa_needs_country( array $wa ): bool {
	if ( 'whatsapp' !== ( $wa['primaryChannel'] ?? 'whatsapp' ) || ! empty( $wa['defaultCountry'] ) ) {
		return false;
	}
	foreach ( (array) ( $wa['agents'] ?? [] ) as $agent ) {
		$digits = preg_replace( '/\D+/', '', (string) ( $agent['number'] ?? '' ) );
		if ( 0 === strpos( $digits, '0' ) && 0 !== strpos( $digits, '00' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Map builder rows into one item schema.
 *
 * @param array  $raw    Elementor repeater rows, or decoded Gutenberg/Divi items JSON.
 * @param string $source elementor|gutenberg|divi.
 * @return array<int, array<string, mixed>>
 */
function rawnaq_dock_normalize_items( array $raw, string $source ): array {
	$text = static function ( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	};

	$out = [];
	foreach ( $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$link = $row['link'] ?? '';
		if ( is_array( $link ) ) { // Elementor URL control.
			$url      = $text( $link['url'] ?? '' );
			$blank    = ! empty( $link['is_external'] );
			$nofollow = ! empty( $link['nofollow'] );
		} else {
			$url      = $text( $link );
			$blank    = '_blank' === ( $row['target'] ?? '' );
			$nofollow = ! empty( $row['nofollow'] );
		}

		$selected_icon = ! empty( $row['selected_icon']['value'] ) ? $row['selected_icon'] : null;
		$dashicon      = $text( $row['icon'] ?? '' );
		if ( '' === $dashicon && 'elementor' !== $source ) {
			$dashicon = 'dashicons-admin-generic';
		}

		$out[] = [
			'label'         => $text( $row['label'] ?? ( $row['title'] ?? '' ) ),
			'url'           => $url,
			'blank'         => $blank,
			'nofollow'      => $nofollow,
			'badge'         => $text( $row['badge'] ?? '' ),
			'color'         => rawnaq_sanitize_css_color( $row['color'] ?? '', '#6366f1' ),
			'dashicon'      => $dashicon,
			'selected_icon' => $selected_icon,
		];
	}
	return $out;
}

/**
 * Reduce a URL to "host/path" for current-page matching. Query and fragment are
 * dropped, except the variables plain permalinks use to identify a page.
 *
 * @return string '' when the URL does not point at a page of this site.
 */
function rawnaq_dock_url_key( $url ) {
	$url = trim( (string) $url );
	// Pure fragments and queries are on-page actions, not links to "this page".
	if ( '' === $url || '#' === $url[0] || '?' === $url[0] ) {
		return '';
	}

	$parts = wp_parse_url( $url );
	if ( false === $parts || ( isset( $parts['scheme'] ) && ! in_array( strtolower( $parts['scheme'] ), [ 'http', 'https' ], true ) ) ) {
		return '';
	}

	$home_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$host      = isset( $parts['host'] ) ? strtolower( $parts['host'] ) : $home_host;
	if ( $host !== $home_host ) {
		return '';
	}

	$key = $host . '/' . trim( rawurldecode( $parts['path'] ?? '' ), '/' );

	if ( ! empty( $parts['query'] ) ) {
		parse_str( $parts['query'], $query );
		$routing = array_intersect_key( $query, array_flip( [ 'p', 'page_id', 'cat', 'tag', 'product', 'post_type' ] ) );
		if ( $routing ) {
			ksort( $routing );
			$key .= '?' . http_build_query( $routing );
		}
	}
	return $key;
}

/**
 * Whether an item URL is the page being viewed.
 */
function rawnaq_dock_is_current_url( $url ) {
	$key = rawnaq_dock_url_key( $url );
	if ( '' === $key || empty( $_SERVER['REQUEST_URI'] ) ) {
		return false;
	}
	$request = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
	$home    = wp_parse_url( home_url() );
	return rawnaq_dock_url_key( ( $home['scheme'] ?? 'http' ) . '://' . ( $home['host'] ?? '' ) . '/' . ltrim( $request, '/' ) ) === $key;
}

/**
 * Classic dock items.
 *
 * @param array $items Output of rawnaq_dock_normalize_items().
 */
function rawnaq_dock_items_markup( array $items ): string {
	$out = '';
	foreach ( $items as $item ) {
		$label = (string) ( $item['label'] ?? '' );
		$href  = esc_url( (string) ( $item['url'] ?? '' ) );
		if ( '' === $href && '' === $label ) {
			continue;
		}

		$class = 'rawnaq-dock-item';
		$style = '--hover-color: ' . rawnaq_sanitize_css_color( $item['color'] ?? '', '#6366f1' ) . ';';

		if ( '' === $href ) {
			$out .= '<span class="' . $class . '" role="presentation" style="' . esc_attr( $style ) . '">';
		} else {
			$current = rawnaq_dock_is_current_url( $item['url'] );
			$attrs   = ' href="' . $href . '"';
			$rel     = [];
			if ( ! empty( $item['blank'] ) ) {
				$attrs .= ' target="_blank"';
				$rel    = [ 'noopener', 'noreferrer' ];
			}
			if ( ! empty( $item['nofollow'] ) ) {
				$rel[] = 'nofollow';
			}
			if ( $rel ) {
				$attrs .= ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
			}
			if ( $current ) {
				$class .= ' is-current';
				$attrs .= ' aria-current="page"';
			}
			if ( '' !== $label ) {
				$attrs .= ' aria-label="' . esc_attr( $label ) . '"';
			}
			$out .= '<a class="' . $class . '"' . $attrs . ' style="' . esc_attr( $style ) . '">';
		}

		if ( ! empty( $item['selected_icon'] ) && class_exists( '\Elementor\Icons_Manager' ) ) {
			ob_start();
			\Elementor\Icons_Manager::render_icon( $item['selected_icon'], [ 'aria-hidden' => 'true' ] );
			$out .= '<span class="rawnaq-dock-icon">' . ob_get_clean() . '</span>';
		} elseif ( ! empty( $item['dashicon'] ) ) {
			$classes = implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', $item['dashicon'] ) ) ) );
			$out    .= '<span class="rawnaq-dock-icon"><span class="dashicons ' . esc_attr( $classes ) . '" aria-hidden="true"></span></span>';
		}

		$badge = (string) ( $item['badge'] ?? '' );
		if ( '' !== $badge ) {
			$out .= '<span class="rawnaq-dock-badge">' . esc_html( $badge ) . '</span>';
		}
		if ( '' !== $label ) {
			$out .= '<span class="rawnaq-dock-tooltip">' . esc_html( $label ) . '</span>';
			$out .= '<span class="rawnaq-dock-mobile-label">' . esc_html( $label ) . '</span>';
		}
		$out .= '' === $href ? '</span>' : '</a>';
	}
	return $out;
}

/**
 * The data-wa-dock config, built one way for every builder.
 *
 * @param array $a Settings keyed like the config itself. Agents may use either
 *                 name/role/number/avatar/msg or Elementor's agent_* keys.
 */
function rawnaq_dock_wa_config( array $a ): array {
	$text = static function ( $key ) use ( $a ) {
		return isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) ? sanitize_text_field( (string) $a[ $key ] ) : '';
	};
	$area = static function ( $value ) {
		return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
	};
	$pick = static function ( $key, array $allowed, $fallback ) use ( $a ) {
		$value = isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) ? sanitize_key( (string) $a[ $key ] ) : '';
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	};

	$default_number = function_exists( 'rawnaq_get_default_wa_number' ) ? rawnaq_get_default_wa_number() : '';

	$agents = [];
	foreach ( rawnaq_dock_decode_json( $a['agents'] ?? [] ) as $agent ) {
		if ( ! is_array( $agent ) ) {
			continue;
		}
		$field  = static function ( $key ) use ( $agent ) {
			$value = $agent[ 'agent_' . $key ] ?? ( $agent[ $key ] ?? '' );
			if ( is_array( $value ) ) { // Elementor media control.
				$value = $value['url'] ?? '';
			}
			return is_scalar( $value ) ? (string) $value : '';
		};
		$number = sanitize_text_field( $field( 'number' ) );

		$agents[] = [
			'name'   => rawnaq_plain_text( $field( 'name' ) ),
			'role'   => rawnaq_plain_text( $field( 'role' ) ),
			'number' => $number ? $number : $default_number,
			'avatar' => $field( 'avatar' ) ? esc_url_raw( $field( 'avatar' ) ) : '',
			'msg'    => $area( $field( 'msg' ) ),
		];
	}

	$desktop = $pick( 'desktopAction', [ 'choice', 'web', 'qr' ], 'choice' );

	return [
		'whatsappMode'     => true,
		'primaryChannel'   => $pick( 'primaryChannel', [ 'whatsapp', 'call', 'messenger' ], 'whatsapp' ),
		'agents'           => $agents,
		'defaultCountry'   => preg_replace( '/\D+/', '', $text( 'defaultCountry' ) ),
		'defaultMsg'       => $area( $a['defaultMsg'] ?? '' ),
		'pageContext'      => function_exists( 'rawnaq_get_wa_page_context' ) ? rawnaq_get_wa_page_context() : [],
		'secCall'          => $text( 'secCall' ),
		'secMessenger'     => $text( 'secMessenger' ),
		'secEmail'         => sanitize_email( $text( 'secEmail' ) ),
		'secTelegram'      => $text( 'secTelegram' ),
		'timezone'         => rawnaq_dock_timezone( $a['timezone'] ?? '' ),
		'schedule'         => rawnaq_dock_schedule( $a['schedule'] ?? [] ),
		'offHoursBehavior' => $pick( 'offHoursBehavior', [ 'hide', 'offline_badge', 'lead_form', 'redirect' ], 'offline_badge' ),
		'offHoursRedirect' => esc_url_raw( $text( 'offHoursRedirect' ) ),
		'offHoursEmail'    => sanitize_email( $text( 'offHoursEmail' ) ),
		'offHoursFormNote' => $area( $a['offHoursFormNote'] ?? '' ),
		'qrFallback'       => 'web' !== $desktop,
		'desktopAction'    => $desktop,
		'triggerDelay'     => absint( $a['triggerDelay'] ?? 0 ),
		'triggerScroll'    => min( 100, absint( $a['triggerScroll'] ?? 0 ) ),
		'greetingText'     => rawnaq_plain_text( $a['greetingText'] ?? '' ),
		'trackClicks'      => ! isset( $a['trackClicks'] ) || ! empty( $a['trackClicks'] ),
		'statusOverride'   => function_exists( 'rawnaq_dock_get_status_override' ) ? rawnaq_dock_get_status_override() : 'auto',
	];
}

/**
 * The dock wrapper with its items (classic mode) or config (WhatsApp mode).
 *
 * @param array $cfg {
 *     @type bool   $whatsapp      WhatsApp contact mode.
 *     @type string $position      bottom|left|right.
 *     @type bool   $hide_mobile   Also: hide_desktop, mobile_labels.
 *     @type bool   $magnify
 *     @type float  $max_scale
 *     @type int    $item_size
 *     @type bool   $track_clicks
 *     @type array  $sizes         CSS var => pixels.
 *     @type array  $colors        CSS var => [ value, fallback ].
 *     @type array  $items         Normalized items (classic mode).
 *     @type array  $wa            Output of rawnaq_dock_wa_config() (WhatsApp mode).
 * }
 */
function rawnaq_dock_markup( array $cfg ): string {
	$is_wa    = ! empty( $cfg['whatsapp'] );
	$allowed  = $is_wa ? [ 'left', 'right' ] : [ 'bottom', 'left', 'right' ];
	$position = (string) ( $cfg['position'] ?? '' );
	if ( ! in_array( $position, $allowed, true ) ) {
		$position = $is_wa ? 'right' : 'bottom';
	}

	$classes = [ 'rawnaq-dock-container', 'pos-' . $position ];
	if ( $is_wa ) {
		$classes[] = 'rawnaq-whatsapp-dock-mode';
	}
	foreach ( [ 'hide_mobile' => 'hide-mobile', 'hide_desktop' => 'hide-desktop', 'mobile_labels' => 'mobile-labels' ] as $key => $class ) {
		if ( ! empty( $cfg[ $key ] ) ) {
			$classes[] = $class;
		}
	}

	if ( ! empty( $cfg['instance'] ) ) {
		$classes[] = 'rawnaq-dock-' . sanitize_html_class( (string) $cfg['instance'] );
	}

	$style = '';
	foreach ( (array) ( $cfg['sizes'] ?? [] ) as $var => $value ) {
		$style .= $var . ':' . absint( $value ) . 'px;';
	}
	foreach ( (array) ( $cfg['colors'] ?? [] ) as $var => $pair ) {
		$color = rawnaq_sanitize_css_color( $pair[0] ?? '', $pair[1] ?? '' );
		if ( '' !== $color ) {
			$style .= $var . ':' . $color . ';';
		}
	}

	$max_scale = floatval( $cfg['max_scale'] ?? 1.6 );
	if ( $max_scale < 1.1 ) {
		$max_scale = 1.6;
	}
	$item_size    = absint( $cfg['item_size'] ?? 48 );
	$track_clicks = ! isset( $cfg['track_clicks'] ) || ! empty( $cfg['track_clicks'] );

	$out = '';
	if ( rawnaq_dock_is_editor() ) {
		$status = $is_wa
			? __( 'WhatsApp Contact Mode · Live floating at screen corner', 'rawnaq' )
			/* translators: %s: dock position (Bottom, Left or Right) */
			: sprintf( __( 'Fixed Navigation Dock · Live floating at %s', 'rawnaq' ), ucfirst( $position ) );

		$out .= '<div class="rawnaq-dock-editor-indicator" aria-hidden="true"><span class="dashicons dashicons-menu-alt"></span>'
			. '<div class="rawnaq-dock-editor-info"><strong>' . esc_html__( 'Floating Dock Menu', 'rawnaq' ) . '</strong>'
			. '<span class="rawnaq-dock-editor-sub">' . esc_html( $status ) . '</span></div></div>';

		if ( $is_wa && rawnaq_dock_wa_needs_country( (array) ( $cfg['wa'] ?? [] ) ) ) {
			$out .= '<div class="rawnaq-dock-editor-warning" role="note">'
				. esc_html__( 'A WhatsApp number starts with 0, so that agent is hidden. Add a default country code (for example 880).', 'rawnaq' )
				. '</div>';
		}
	}

	$tag = $is_wa ? 'div' : 'nav';

	$out .= '<' . $tag . ' class="' . esc_attr( implode( ' ', $classes ) ) . '"';
	if ( $is_wa ) {
		$out .= ' role="region" aria-label="' . esc_attr__( 'Contact', 'rawnaq' ) . '"';
	} else {
		$out .= ' aria-label="' . esc_attr__( 'Floating dock', 'rawnaq' ) . '"';
	}
	if ( '' !== $style ) {
		$out .= ' style="' . esc_attr( $style ) . '"';
	}
	$out .= ' data-magnify="' . ( ! empty( $cfg['magnify'] ) ? '1' : '0' ) . '"'
		. ' data-max-scale="' . esc_attr( (string) $max_scale ) . '"'
		. ' data-base-size="' . esc_attr( (string) $item_size ) . '"'
		. ' data-track-clicks="' . ( $track_clicks ? '1' : '0' ) . '"'
		. ( empty( $cfg['autohide'] ) ? '' : ' data-autohide="1"' );

	if ( ! $is_wa ) {
		return $out . '>' . rawnaq_dock_items_markup( (array) ( $cfg['items'] ?? [] ) ) . '</' . $tag . '>';
	}

	$wa   = (array) ( $cfg['wa'] ?? [] );
	$out .= ' data-wa-dock="' . esc_attr( rawurlencode( wp_json_encode( $wa ) ) ) . '">';

	// Without JavaScript the script-built button never appears, so offer a plain link.
	foreach ( (array) ( $wa['agents'] ?? [] ) as $agent ) {
		$digits = rawnaq_dock_wa_digits( $agent['number'] ?? '', $wa['defaultCountry'] ?? '' );
		if ( '' !== $digits ) {
			$out .= '<noscript><a href="' . esc_url( 'https://wa.me/' . $digits ) . '">' . esc_html__( 'Chat on WhatsApp', 'rawnaq' ) . '</a></noscript>';
			break;
		}
	}

	return $out . '</' . $tag . '>';
}

/**
 * Strings the frontend script shows. Keys are read from rawnaqDock.i18n.
 *
 * @return array<string, string>
 */
function rawnaq_dock_i18n(): array {
	return [
		'close'                => __( 'Close', 'rawnaq' ),
		'dismiss'              => __( 'Dismiss', 'rawnaq' ),
		'chooserTitle'         => __( 'Start WhatsApp chat', 'rawnaq' ),
		'chooserTitleQr'       => __( 'Scan to chat on WhatsApp', 'rawnaq' ),
		'chooserLead'          => __( 'Pick the easiest way for you.', 'rawnaq' ),
		'chooserLeadWeb'       => __( 'Continue here, or scan the code with your phone.', 'rawnaq' ),
		'chooserLeadQr'        => __( 'Use your phone camera, or open WhatsApp on this device below.', 'rawnaq' ),
		'chooserContinue'      => __( 'Continue on this device', 'rawnaq' ),
		'chooserOpenDevice'    => __( 'Open WhatsApp on this device', 'rawnaq' ),
		'chooserOr'            => __( 'or', 'rawnaq' ),
		'chooserScanHint'      => __( 'Scan with your phone camera', 'rawnaq' ),
		'qrUnavailable'        => __( 'QR unavailable — use the button above.', 'rawnaq' ),
		'drawerTitle'          => __( 'Connect with us', 'rawnaq' ),
		'drawerLabel'          => __( 'Choose an agent', 'rawnaq' ),
		'agentFallbackName'    => __( 'Agent', 'rawnaq' ),
		'otherChannels'        => __( 'Other contact channels', 'rawnaq' ),
		'callUs'               => __( 'Call us', 'rawnaq' ),
		'messengerLabel'       => __( 'Facebook Messenger', 'rawnaq' ),
		'emailUs'              => __( 'Email us', 'rawnaq' ),
		'telegramLabel'        => __( 'Telegram', 'rawnaq' ),
		'chatWhatsApp'         => __( 'Chat on WhatsApp', 'rawnaq' ),
		'messageMessenger'     => __( 'Message on Messenger', 'rawnaq' ),
		'offBadge'             => __( 'Off', 'rawnaq' ),
		/* translators: %s: opening time */
		'opensToday'           => __( 'Opens today at %s', 'rawnaq' ),
		/* translators: 1: weekday, 2: opening time */
		'opensOn'              => __( 'Opens %1$s at %2$s', 'rawnaq' ),
		'daySun'               => __( 'Sun', 'rawnaq' ),
		'dayMon'               => __( 'Mon', 'rawnaq' ),
		'dayTue'               => __( 'Tue', 'rawnaq' ),
		'dayWed'               => __( 'Wed', 'rawnaq' ),
		'dayThu'               => __( 'Thu', 'rawnaq' ),
		'dayFri'               => __( 'Fri', 'rawnaq' ),
		'daySat'               => __( 'Sat', 'rawnaq' ),
		'currentlyOffline'     => __( 'Currently offline', 'rawnaq' ),
		'leadNote'             => __( 'We are offline right now. Leave a message and we will reply by email.', 'rawnaq' ),
		'leadName'             => __( 'Name', 'rawnaq' ),
		'leadEmail'            => __( 'Email', 'rawnaq' ),
		'leadMessage'          => __( 'Message', 'rawnaq' ),
		'leadSubmit'           => __( 'Send message', 'rawnaq' ),
		'leadMissingFields'    => __( 'Please fill in all fields.', 'rawnaq' ),
		/* translators: %s: visitor name */
		'leadSubject'          => __( 'Website offline lead — %s', 'rawnaq' ),
		/* translators: %s: visitor name */
		'leadBodyName'         => __( 'Name: %s', 'rawnaq' ),
		/* translators: %s: visitor email */
		'leadBodyEmail'        => __( 'Email: %s', 'rawnaq' ),
		'leadOpeningEmail'     => __( 'Opening your email app…', 'rawnaq' ),
	];
}
