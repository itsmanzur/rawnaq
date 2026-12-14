<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared helpers for Rawnaq modules / settings.
 */

/**
 * Build a URL for a plugin asset, swapping in the minified build unless
 * SCRIPT_DEBUG is on. Falls back to the unminified file if no .min build
 * exists on disk, so this is always safe to call.
 *
 * @param string $relative_path Path relative to the plugin's assets/ folder,
 *                               e.g. 'css/bento-grid.css' or 'js/bento-grid.js'.
 * @return string Fully qualified asset URL.
 */
function rawnaq_asset_url( $relative_path ) {
	$relative_path = ltrim( str_replace( '\\', '/', $relative_path ), '/' );
	$is_debug      = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;

	if ( ! $is_debug && ! preg_match( '/\.min\.(css|js)$/', $relative_path ) ) {
		$min_relative = preg_replace( '/\.(css|js)$/', '.min.$1', $relative_path );
		if ( $min_relative && file_exists( RAWNAQ_PATH . 'assets/' . $min_relative ) ) {
			$relative_path = $min_relative;
		}
	}

	return RAWNAQ_URL . 'assets/' . $relative_path;
}

function rawnaq_default_modules() {
	$modules = [
		'hub-diagram'         => '1',
		'tilt-card'           => '1',
		'scroll-timeline'     => '1',
		'floating-dock'       => '1',
		'flow-chart'          => '1',
		'scroll-progress-toc' => '1',
		'bento-grid'          => '1',
		'scroll-story'        => '1',
		'smart-form'          => '1',
		'case-study-grid'     => '1',
		'material-calc'       => '1',
	];

	/**
	 * Filter the complete module defaults map.
	 *
	 * Companion plugins can register modules here so they participate in the
	 * same settings persistence and enable/disable checks as core modules.
	 *
	 * @param array<string, string> $modules Module slug => '1'|'0'.
	 */
	return apply_filters( 'rawnaq_default_modules', $modules );
}

/**
 * Render Scroll Story / Scrollytelling chapter markup (Elementor + Gutenberg).
 *
 * @param array  $chapters List of chapter arrays (title, body, kicker, image, caption, ctaText, ctaUrl, ctaExt, ctaNof).
 * @param string $side     left|right for pinned media.
 * @param array  $options  Optional display settings (style, media_ratio, show_counter, show_progress).
 */
function rawnaq_scroll_story_markup( $chapters, $side = 'left', $options = [] ) {
	if ( ! is_array( $chapters ) || ! $chapters ) {
		return;
	}
	$side          = ( 'right' === $side ) ? 'right' : 'left';
	$theme_style   = sanitize_key( $options['card_style'] ?? ( $options['style'] ?? 'cards' ) );
	if ( ! in_array( $theme_style, [ 'cards', 'minimal', 'spotlight' ], true ) ) {
		$theme_style = 'cards';
	}
	$media_ratio   = sanitize_key( $options['media_ratio'] ?? '4-5' );
	if ( ! in_array( $media_ratio, [ '4-5', '16-10', '1-1' ], true ) ) {
		$media_ratio = '4-5';
	}
	$show_counter  = isset( $options['show_counter'] ) ? (bool) $options['show_counter'] : true;
	$show_progress = isset( $options['show_progress'] ) ? (bool) $options['show_progress'] : true;
	$count         = count( $chapters );

	$wrapper_classes = [
		'rawnaq-story',
		'is-theme-' . $theme_style,
		'is-ratio-' . $media_ratio,
	];
	$layout_class = 'rawnaq-story-layout' . ( 'right' === $side ? ' is-media-right' : '' );
	?>
	<div class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>" data-theme="<?php echo esc_attr( $theme_style ); ?>">
		<div class="<?php echo esc_attr( $layout_class ); ?>">
			<aside class="rawnaq-story-pin">
				<?php if ( $show_counter || $show_progress ) : ?>
					<div class="rawnaq-story-pin-header">
						<?php if ( $show_counter ) : ?>
							<div class="rawnaq-story-counter" aria-label="<?php esc_attr_e( 'Story Progress Counter', 'rawnaq' ); ?>">
								<span class="rawnaq-story-counter-current">01</span>
								<span class="rawnaq-story-counter-divider">/</span>
								<span class="rawnaq-story-counter-total"><?php echo esc_html( str_pad( (string) $count, 2, '0', STR_PAD_LEFT ) ); ?></span>
							</div>
						<?php endif; ?>
						<?php if ( $show_progress ) : ?>
							<div class="rawnaq-story-tracker" aria-hidden="true">
								<div class="rawnaq-story-tracker-fill" style="width: <?php echo esc_attr( number_format( ( 1 / max( 1, $count ) ) * 100, 1 ) ); ?>%;"></div>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="rawnaq-story-media-stack">
					<?php foreach ( $chapters as $i => $ch ) : ?>
						<?php
						$chapter_num = str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT );
						$fallback_kicker = ! empty( $ch['kicker'] ) ? $ch['kicker'] : sprintf( __( 'Chapter %s', 'rawnaq' ), $chapter_num );
						?>
						<div class="rawnaq-story-media<?php echo 0 === $i ? ' is-active' : ''; ?>" data-index="<?php echo esc_attr( (string) $i ); ?>">
							<?php if ( ! empty( $ch['video'] ) ) : ?>
								<video class="rawnaq-story-video" src="<?php echo esc_url( $ch['video'] ); ?>"
									muted loop playsinline preload="metadata"
									<?php echo ! empty( $ch['image'] ) ? 'poster="' . esc_url( $ch['image'] ) . '"' : ''; ?>></video>
							<?php elseif ( ! empty( $ch['image'] ) ) : ?>
								<img class="rawnaq-story-img" src="<?php echo esc_url( $ch['image'] ); ?>" alt="<?php echo esc_attr( $ch['imageAlt'] ?? '' ); ?>" loading="<?php echo 0 === $i ? 'eager' : 'lazy'; ?>" />
							<?php else : ?>
								<div class="rawnaq-story-media-fallback">
									<div class="rawnaq-story-fallback-canvas">
										<div class="rawnaq-story-fallback-glow"></div>
										<div class="rawnaq-story-fallback-badge">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
											<span><?php echo esc_html( $fallback_kicker ); ?></span>
										</div>
										<h4 class="rawnaq-story-fallback-title"><?php echo esc_html( ! empty( $ch['title'] ) ? $ch['title'] : sprintf( __( 'Chapter %s', 'rawnaq' ), $chapter_num ) ); ?></h4>
										<div class="rawnaq-story-fallback-wireframe">
											<div class="rawnaq-story-wire-chip"></div>
											<div class="rawnaq-story-wire-lines">
												<span></span>
												<span></span>
												<span class="short"></span>
											</div>
										</div>
									</div>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<p class="rawnaq-story-caption"<?php echo empty( $chapters[0]['caption'] ) ? ' hidden' : ''; ?>><?php echo esc_html( $chapters[0]['caption'] ?? '' ); ?></p>

				<ol class="rawnaq-story-dots" aria-label="<?php echo esc_attr__( 'Story navigation', 'rawnaq' ); ?>">
					<?php foreach ( $chapters as $i => $ch ) : ?>
						<li>
							<button type="button"
								class="rawnaq-story-dot<?php echo 0 === $i ? ' is-active' : ''; ?>"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %d: chapter number */ __( 'Go to chapter %d', 'rawnaq' ), $i + 1 ) ); ?>"
								aria-current="<?php echo 0 === $i ? 'true' : 'false'; ?>">
								<span class="rawnaq-story-dot-num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
							</button>
						</li>
					<?php endforeach; ?>
				</ol>
			</aside>

			<div class="rawnaq-story-chapters">
				<?php foreach ( $chapters as $i => $ch ) : ?>
					<?php
					$chapter_num = str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT );
					$anchor = ! empty( $ch['anchor'] ) ? sanitize_title( $ch['anchor'] ) : ( ! empty( $ch['title'] ) ? sanitize_title( $ch['title'] ) : 'chapter-' . ( $i + 1 ) );
					$kicker = ! empty( $ch['kicker'] ) ? $ch['kicker'] : sprintf( __( 'Chapter %s', 'rawnaq' ), $chapter_num );
					?>
					<section class="rawnaq-story-chapter<?php echo 0 === $i ? ' is-active' : ''; ?>"
						id="<?php echo esc_attr( $anchor ); ?>"
						data-index="<?php echo esc_attr( (string) $i ); ?>"
						data-anchor="<?php echo esc_attr( $anchor ); ?>"
						data-caption="<?php echo esc_attr( $ch['caption'] ?? '' ); ?>"
						<?php if ( ! empty( $ch['projectId'] ) ) : ?>
							data-project-id="<?php echo esc_attr( (string) $ch['projectId'] ); ?>"
						<?php endif; ?>
						<?php if ( ! empty( $ch['projectSlug'] ) ) : ?>
							data-project-slug="<?php echo esc_attr( (string) $ch['projectSlug'] ); ?>"
						<?php endif; ?>>
						<div class="rawnaq-story-card-inner">
							<div class="rawnaq-story-kicker-wrap">
								<span class="rawnaq-story-kicker"><?php echo esc_html( $kicker ); ?></span>
							</div>
							<?php if ( ! empty( $ch['title'] ) ) : ?>
								<h3 class="rawnaq-story-title"><?php echo esc_html( $ch['title'] ); ?></h3>
							<?php endif; ?>
							<?php if ( ! empty( $ch['body'] ) ) : ?>
								<?php
								// Allow safe rich HTML (links, emphasis, lists) in chapter body.
								$body_html = $ch['body'];
								if ( false === strpos( $body_html, '<' ) ) {
									$body_html = wpautop( esc_html( $body_html ) );
								} else {
									$body_html = wp_kses_post( $body_html );
								}
								echo '<div class="rawnaq-story-body">' . $body_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses_post / esc_html above.
								?>
							<?php endif; ?>
							<?php if ( ! empty( $ch['ctaText'] ) && ! empty( $ch['ctaUrl'] ) ) : ?>
								<?php
								$rel = [];
								if ( ! empty( $ch['ctaExt'] ) ) {
									$rel[] = 'noopener';
								}
								if ( ! empty( $ch['ctaNof'] ) ) {
									$rel[] = 'nofollow';
								}
								?>
								<div class="rawnaq-story-cta-wrap">
									<a class="rawnaq-story-cta" href="<?php echo esc_url( $ch['ctaUrl'] ); ?>"
										<?php echo ! empty( $ch['ctaExt'] ) ? ' target="_blank"' : ''; ?>
										<?php echo $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : ''; ?>
									>
										<span><?php echo esc_html( $ch['ctaText'] ); ?></span>
										<svg class="rawnaq-story-cta-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
									</a>
								</div>
							<?php endif; ?>
						</div>
					</section>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Build Flow Chart nodes from WordPress users (org chart seed).
 *
 * Parent resolution: user meta `rawnaq_reports_to` (user ID), else non-admins
 * nest under the first administrator found.
 *
 * @param array $args {
 *     @type int    $number Max users.
 *     @type string $role   Optional role slug filter.
 * }
 * @return array<int, array<string, mixed>>
 */
function rawnaq_flow_nodes_from_users( $args = [] ) {
	$number = isset( $args['number'] ) ? max( 1, min( 50, absint( $args['number'] ) ) ) : 20;
	$query  = [
		'number'  => $number,
		'orderby' => 'display_name',
		'order'   => 'ASC',
		'fields'  => 'all_with_meta',
	];
	if ( ! empty( $args['role'] ) ) {
		$query['role'] = sanitize_key( $args['role'] );
	}

	$users = get_users( $query );
	if ( ! $users ) {
		return [];
	}

	$admin_node = '';
	$nodes      = [];

	foreach ( $users as $user ) {
		$uid  = (int) $user->ID;
		$id   = 'user-' . $uid;
		$roles = is_array( $user->roles ) ? $user->roles : [];
		if ( ! $admin_node && in_array( 'administrator', $roles, true ) ) {
			$admin_node = $id;
		}
	}

	foreach ( $users as $user ) {
		$uid   = (int) $user->ID;
		$id    = 'user-' . $uid;
		$roles = is_array( $user->roles ) ? $user->roles : [];
		$role  = $roles ? ucwords( str_replace( '_', ' ', $roles[0] ) ) : __( 'Team', 'rawnaq' );

		$parent_meta = absint( get_user_meta( $uid, 'rawnaq_reports_to', true ) );
		$parent      = $parent_meta > 0 ? 'user-' . $parent_meta : '';
		if ( '' === $parent && $admin_node && $id !== $admin_node && ! in_array( 'administrator', $roles, true ) ) {
			$parent = $admin_node;
		}
		if ( $parent === $id ) {
			$parent = '';
		}

		$avatar = '';
		if ( function_exists( 'get_avatar_url' ) ) {
			$avatar = esc_url_raw( (string) get_avatar_url( $uid, [ 'size' => 96 ] ) );
		}

		$nodes[] = [
			'id'       => $id,
			'parent'   => $parent,
			'title'    => $user->display_name ? $user->display_name : $user->user_login,
			'role'     => $role,
			'icon'     => 'fas fa-user',
			'image'    => $avatar,
			'detail'   => '',
			'link'     => get_author_posts_url( $uid ),
			'decision' => false,
			'x'        => 10,
			'y'        => 10,
		];
	}

	/**
	 * Filter org nodes generated from WP users.
	 *
	 * @param array $nodes Nodes.
	 * @param array $args  Query args.
	 */
	return apply_filters( 'rawnaq_flow_user_nodes', $nodes, $args );
}

/**
 * Convert an Elementor Icons control value to a CSS class / emoji token for JS widgets.
 *
 * @param array|string $icon Elementor icon array or legacy string.
 * @param string       $legacy Optional legacy dashicon/emoji string.
 * @return string
 */
function rawnaq_elementor_icon_token( $icon, $legacy = '' ) {
	if ( is_string( $icon ) && '' !== $icon ) {
		return sanitize_text_field( $icon );
	}
	if ( is_array( $icon ) && ! empty( $icon['value'] ) && is_string( $icon['value'] ) ) {
		$token = trim( $icon['value'] );
		// Dashicons library often stores bare name without prefix.
		if ( isset( $icon['library'] ) && 'dashicons' === $icon['library'] && 0 !== strpos( $token, 'dashicons-' ) ) {
			$token = 'dashicons-' . ltrim( $token, '-' );
		}
		return sanitize_text_field( $token );
	}
	if ( is_string( $legacy ) && '' !== $legacy ) {
		return sanitize_text_field( $legacy );
	}
	return '';
}

/**
 * Return enabled modules map (slug => '1'|'0').
 * Defaults only when the option has never been saved.
 */
function rawnaq_get_modules() {
	$settings = get_option( 'rawnaq_settings', null );

	// Fresh install / never saved.
	if ( null === $settings || false === $settings || ! is_array( $settings ) || ! isset( $settings['modules'] ) || ! is_array( $settings['modules'] ) ) {
		return rawnaq_default_modules();
	}

	$modules = $settings['modules'];

	// Repair legacy empty save caused by sanitize_text_field() stripping %XX in AJAX form data.
	if ( empty( $modules ) && empty( $settings['modules_repaired'] ) ) {
		$defaults                   = rawnaq_default_modules();
		$settings['modules']        = $defaults;
		$settings['modules_repaired'] = 1;
		update_option( 'rawnaq_settings', $settings );
		return $defaults;
	}

	$out = [];
	foreach ( rawnaq_default_modules() as $slug => $default ) {
		if ( array_key_exists( $slug, $modules ) ) {
			$out[ $slug ] = ! empty( $modules[ $slug ] ) ? '1' : '0';
		} else {
			// Newly introduced modules inherit their default (usually on).
			$out[ $slug ] = $default;
		}
	}
	return $out;
}

/**
 * Whether a module is enabled.
 */
function rawnaq_is_module_enabled( $slug ) {
	$modules = rawnaq_get_modules();
	return isset( $modules[ $slug ] ) && $modules[ $slug ] === '1';
}

/**
 * Page/product context for WhatsApp message placeholders.
 *
 * Supported tokens (resolved in JS at click time, with this as server fallback):
 * {pageTitle}, {title}, {url}, {currentURL}, {siteTitle}, {siteName},
 * {date}, {time}, {productName}, {price}, {sku}, {productUrl}, {productId}
 *
 * @return array<string, string>
 */
function rawnaq_get_wa_page_context() {
	$url = '';
	if ( is_singular() ) {
		$url = (string) get_permalink();
	}
	if ( ! $url ) {
		global $wp;
		$path = isset( $wp->request ) ? (string) $wp->request : '';
		$url  = home_url( '/' . ltrim( $path, '/' ) );
	}

	$ctx = [
		'pageTitle'   => wp_get_document_title(),
		'url'         => $url ? $url : home_url( '/' ),
		'siteTitle'   => get_bloginfo( 'name' ),
		'productName' => '',
		'price'       => '',
		'sku'         => '',
		'productUrl'  => '',
		'productId'   => '',
	];

	if ( function_exists( 'is_product' ) && is_product() && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( get_the_ID() );
		if ( $product ) {
			$product_url          = (string) get_permalink( $product->get_id() );
			$ctx['productName']   = $product->get_name();
			$ctx['sku']           = (string) $product->get_sku();
			$ctx['productId']     = (string) $product->get_id();
			$ctx['productUrl']    = $product_url;
			$ctx['pageTitle']     = $product->get_name();
			$ctx['url']           = $product_url;

			if ( function_exists( 'wc_get_price_to_display' ) && function_exists( 'wc_price' ) ) {
				$ctx['price'] = html_entity_decode(
					wp_strip_all_tags( wc_price( wc_get_price_to_display( $product ) ) ),
					ENT_QUOTES,
					'UTF-8'
				);
			} else {
				$ctx['price'] = (string) $product->get_price();
			}
		}
	}

	/**
	 * Filter WhatsApp page context used for dynamic prefilled messages.
	 *
	 * @param array<string, string> $ctx Context map.
	 */
	return apply_filters( 'rawnaq_wa_page_context', $ctx );
}

/**
 * Parse comma/space separated IDs into a unique int list.
 *
 * @param mixed $raw IDs as array or string.
 * @return int[]
 */
function rawnaq_parse_id_list( $raw ) {
	if ( is_array( $raw ) ) {
		$parts = $raw;
	} else {
		$parts = preg_split( '/[\s,]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY );
	}
	$ids = [];
	foreach ( (array) $parts as $part ) {
		$id = absint( $part );
		if ( $id > 0 ) {
			$ids[ $id ] = $id;
		}
	}
	return array_values( $ids );
}

/**
 * Whether the floating dock should render on the current request.
 *
 * @param array $args {
 *     @type string $mode            all|include|exclude
 *     @type array  $ids             Post IDs
 *     @type bool   $include_front   Match front page in include mode
 *     @type bool   $include_products Match Woo products in include mode
 * }
 * @return bool
 */
function rawnaq_dock_is_visible( $args ) {
	$mode = isset( $args['mode'] ) ? sanitize_key( $args['mode'] ) : 'all';
	if ( ! in_array( $mode, [ 'all', 'include', 'exclude' ], true ) ) {
		$mode = 'all';
	}

	// Builders / preview: always show so editors can configure.
	if ( is_admin() ) {
		return true;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return true;
	}
	if ( function_exists( 'rawnaq_dock_is_editor' ) && rawnaq_dock_is_editor() ) {
		return true;
	}

	if ( 'all' === $mode ) {
		return true;
	}

	$ids              = rawnaq_parse_id_list( $args['ids'] ?? [] );
	$include_front    = ! empty( $args['include_front'] );
	$include_products = ! empty( $args['include_products'] );
	// Only real pages have comparable IDs: on a term archive the queried object ID
	// is a term ID, which can collide with a selected page ID.
	$current_id = 0;
	if ( is_singular() ) {
		$current_id = (int) get_queried_object_id();
	} elseif ( is_home() ) {
		$current_id = (int) get_option( 'page_for_posts' );
	}
	$matched_id       = $current_id > 0 && in_array( $current_id, $ids, true );
	$matched_front    = $include_front && is_front_page();
	$matched_product  = $include_products && function_exists( 'is_product' ) && is_product();
	$matched          = $matched_id || $matched_front || $matched_product;

	if ( 'include' === $mode ) {
		return $matched;
	}

	// exclude
	return ! $matched;
}

/**
 * Site-wide manual override for the WhatsApp dock's online/offline state,
 * so an admin can flip status without editing the widget's weekly schedule.
 *
 * @return string One of 'auto', 'online', 'offline'.
 */
function rawnaq_dock_get_status_override() {
	$value = get_option( 'rawnaq_dock_status_override', 'auto' );
	return in_array( $value, [ 'auto', 'online', 'offline' ], true ) ? $value : 'auto';
}

/**
 * Default click counter shape.
 *
 * @return array<string, int|string>
 */
function rawnaq_dock_click_defaults() {
	return [
		'fab'       => 0,
		'agent'     => 0,
		'web'       => 0,
		'chooser'   => 0,
		'secondary' => 0,
		'classic'   => 0,
		'offline'   => 0,
		'total'     => 0,
		'updated'   => 0,
	];
}

/**
 * @return array<string, int|string>
 */
function rawnaq_dock_get_clicks() {
	$stored = get_option( 'rawnaq_dock_clicks', [] );
	if ( ! is_array( $stored ) ) {
		$stored = [];
	}
	return array_merge( rawnaq_dock_click_defaults(), $stored );
}

/**
 * Visitor IP for rate limiting. A proxy header is only read when the site names
 * one through the 'rawnaq_dock_trusted_proxy_header' filter.
 *
 * @return string
 */
function rawnaq_dock_client_ip() {
	$header = apply_filters( 'rawnaq_dock_trusted_proxy_header', '' );
	if ( is_string( $header ) && '' !== $header ) {
		$key = strtoupper( str_replace( '-', '_', $header ) );
		if ( 0 !== strpos( $key, 'HTTP_' ) ) {
			$key = 'HTTP_' . $key;
		}
		if ( ! empty( $_SERVER[ $key ] ) ) {
			foreach ( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) ) as $candidate ) {
				$candidate = trim( $candidate );
				if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
					return $candidate;
				}
			}
		}
	}
	return ! empty( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
}

/**
 * Increment a dock click counter (rate-limited per IP).
 *
 * @param string $type Counter key.
 * @return bool
 */
function rawnaq_dock_track_click( $type ) {
	$type = sanitize_key( $type );
	$allowed = [ 'fab', 'agent', 'web', 'chooser', 'secondary', 'classic', 'offline' ];
	if ( ! in_array( $type, $allowed, true ) ) {
		return false;
	}

	$rate_key = 'rawnaq_dock_rl_' . md5( rawnaq_dock_client_ip() . '|' . gmdate( 'YmdH' ) );
	$hits     = (int) get_transient( $rate_key );
	if ( $hits >= 60 ) {
		return false;
	}
	set_transient( $rate_key, $hits + 1, HOUR_IN_SECONDS );

	// Drop the cached copy so the read is as close to the write as possible.
	wp_cache_delete( 'rawnaq_dock_clicks', 'options' );
	$data            = rawnaq_dock_get_clicks();
	$data[ $type ]   = absint( $data[ $type ] ) + 1;
	$data['total']   = absint( $data['total'] ) + 1;
	$data['updated'] = time();
	update_option( 'rawnaq_dock_clicks', $data, false );
	return true;
}

/**
 * Scroll Timeline agency presets (shared Elementor + Gutenberg).
 *
 * @return array<string, array{label:string,steps:array<int,array<string,string>>}>
 */
function rawnaq_timeline_presets() {
	$presets = [
		'company-story' => [
			'label' => __( 'Company Story', 'rawnaq' ),
			'steps' => [
				[
					'meta'  => '2018',
					'title' => __( 'Founded', 'rawnaq' ),
					'desc'  => __( 'Started with a small team and a clear product vision.', 'rawnaq' ),
				],
				[
					'meta'  => '2020',
					'title' => __( 'First Product Launch', 'rawnaq' ),
					'desc'  => __( 'Shipped v1 to early customers and refined the roadmap from real usage.', 'rawnaq' ),
				],
				[
					'meta'  => '2023',
					'title' => __( 'Scale & Partners', 'rawnaq' ),
					'desc'  => __( 'Expanded the team, opened new markets, and built lasting partnerships.', 'rawnaq' ),
				],
				[
					'meta'  => 'Today',
					'title' => __( 'What We Build Now', 'rawnaq' ),
					'desc'  => __( 'Focused on performance-first tools agencies and brands rely on daily.', 'rawnaq' ),
				],
			],
		],
		'changelog'     => [
			'label' => __( 'Changelog', 'rawnaq' ),
			'steps' => [
				[
					'meta'  => 'v1.0',
					'title' => __( 'Initial Release', 'rawnaq' ),
					'desc'  => __( 'Core modules, dual builder support, and modular asset loading.', 'rawnaq' ),
				],
				[
					'meta'  => 'v1.5',
					'title' => __( 'Flow & TOC', 'rawnaq' ),
					'desc'  => __( 'Added Flow Chart and Scroll Progress + TOC for structure and reading UX.', 'rawnaq' ),
				],
				[
					'meta'  => 'v1.7',
					'title' => __( 'CSS Scroll Timeline', 'rawnaq' ),
					'desc'  => __( 'Native animation-timeline path with JS fallback and horizontal layouts.', 'rawnaq' ),
				],
				[
					'meta'  => 'v1.10',
					'title' => __( 'Suite Polish', 'rawnaq' ),
					'desc'  => __( 'Freeform charts, TOC dock attach, WPML readiness, and trust/parity fixes.', 'rawnaq' ),
				],
			],
		],
		'case-study'    => [
			'label' => __( 'Case Study Journey', 'rawnaq' ),
			'steps' => [
				[
					'meta'  => __( '01 · Challenge', 'rawnaq' ),
					'title' => __( 'The Problem', 'rawnaq' ),
					'desc'  => __( 'Clarify the business goal, constraints, and what success looks like.', 'rawnaq' ),
				],
				[
					'meta'  => __( '02 · Approach', 'rawnaq' ),
					'title' => __( 'How We Worked', 'rawnaq' ),
					'desc'  => __( 'Research, prototypes, and a phased plan aligned with stakeholders.', 'rawnaq' ),
				],
				[
					'meta'  => __( '03 · Launch', 'rawnaq' ),
					'title' => __( 'Go Live', 'rawnaq' ),
					'desc'  => __( 'Ship, train the team, and monitor the first weeks of real traffic.', 'rawnaq' ),
				],
				[
					'meta'  => __( '04 · Results', 'rawnaq' ),
					'title' => __( 'Outcomes', 'rawnaq' ),
					'desc'  => __( 'Measurable impact — conversions, speed, or engagement — with room to iterate.', 'rawnaq' ),
				],
			],
		],
	];

	/**
	 * Filter timeline agency presets.
	 *
	 * @param array $presets Preset map.
	 */
	return apply_filters( 'rawnaq_timeline_presets', $presets );
}

/**
 * Preset steps shaped for Elementor repeater fields.
 *
 * @param string $key Preset key.
 * @return array{label:string,steps:array<int,array<string,string>>}|null
 */
function rawnaq_timeline_preset_for_elementor( $key ) {
	$presets = rawnaq_timeline_presets();
	if ( empty( $presets[ $key ]['steps'] ) ) {
		return null;
	}
	$steps = [];
	foreach ( $presets[ $key ]['steps'] as $step ) {
		$steps[] = [
			'meta'          => $step['meta'] ?? '',
			'title'         => $step['title'] ?? '',
			'desc'          => $step['desc'] ?? '',
			'selected_icon' => [
				'value'   => ! empty( $step['icon'] ) ? $step['icon'] : '',
				'library' => ! empty( $step['icon'] ) ? 'dashicons' : '',
			],
			'image'         => [
				'url' => ! empty( $step['image'] ) ? $step['image'] : '',
				'id'  => '',
			],
			'video_url'     => [
				'url'         => ! empty( $step['video'] ) ? $step['video'] : '',
				'is_external' => false,
				'nofollow'    => false,
			],
			'cta_text'      => $step['cta_text'] ?? '',
			'cta_link'      => [
				'url'         => ! empty( $step['cta_link'] ) ? $step['cta_link'] : '',
				'is_external' => false,
				'nofollow'    => false,
			],
			'project_id'    => $step['project_id'] ?? '',
			'project_slug'  => $step['project_slug'] ?? '',
		];
	}
	return [
		'label' => $presets[ $key ]['label'] ?? $key,
		'steps' => $steps,
	];
}

/**
 * Preset steps shaped for Gutenberg stepsJson objects.
 *
 * @param string $key Preset key.
 * @return array{label:string,steps:array<int,array<string,mixed>>}|null
 */
function rawnaq_timeline_preset_for_gutenberg( $key ) {
	$presets = rawnaq_timeline_presets();
	if ( empty( $presets[ $key ]['steps'] ) ) {
		return null;
	}
	$steps = [];
	foreach ( $presets[ $key ]['steps'] as $step ) {
		$steps[] = [
			'meta'     => $step['meta'] ?? '',
			'title'    => $step['title'] ?? '',
			'desc'     => $step['desc'] ?? '',
			'icon'     => $step['icon'] ?? '',
			'imageUrl' => '',
			'imageId'  => 0,
			'video'    => '',
			'ctaText'  => $step['cta_text'] ?? '',
			'ctaLink'  => '',
		];
	}
	return [
		'label' => $presets[ $key ]['label'] ?? $key,
		'steps' => $steps,
	];
}

/**
 * Bento Grid layout presets (shared Elementor + Gutenberg).
 *
 * @return array<string, array{columns:int,cells:array<int,array<string,mixed>>}>
 */
function rawnaq_bento_presets() {
	$presets = [
		'featured' => [
			'columns' => 4,
			'cells'   => [
				[
					'type'       => 'featured',
					'col'        => 2,
					'row'        => 2,
					'tag'        => 'Spatial Intelligence',
					'title'      => 'Autonomous Spatial Design & AI Architecture',
					'subtitle'   => 'End-to-end cognitive spatial modeling and real-time biometric telemetry delivering 99.8% operational precision.',
					'icon_fa'    => 'fas fa-layer-group',
					'icon_dash'  => 'dashicons-networking',
					'stat'       => '',
					'suffix'     => '',
					'prefix'     => '',
				],
				[
					'type'       => 'image',
					'col'        => 2,
					'row'        => 1,
					'tag'        => 'Global Landmark',
					'title'      => 'Turnkey Penthouse & Commercial Flagships',
					'subtitle'   => 'Award-winning sustainable luxury landmarks delivered across 18 countries.',
					'icon_fa'    => '',
					'icon_dash'  => '',
					'stat'       => '',
					'suffix'     => '',
					'prefix'     => '',
				],
				[
					'type'       => 'stat',
					'col'        => 1,
					'row'        => 1,
					'tag'        => 'Growth Index',
					'title'      => '',
					'subtitle'   => 'Average Client ROI',
					'icon_fa'    => '',
					'icon_dash'  => '',
					'stat'       => '240',
					'suffix'     => '%',
					'prefix'     => '+',
				],
				[
					'type'       => 'text',
					'col'        => 1,
					'row'        => 1,
					'tag'        => 'Core Tech',
					'title'      => 'Sub-50ms Telemetry',
					'subtitle'   => 'Streaming WebSocket events',
					'icon_fa'    => 'fas fa-bolt',
					'icon_dash'  => 'dashicons-performance',
					'stat'       => '',
					'suffix'     => '',
					'prefix'     => '',
				],
			],
		],
		'equal'    => [
			'columns' => 4,
			'cells'   => [
				[
					'type'      => 'text',
					'col'       => 1,
					'row'       => 1,
					'tag'       => 'Intelligence',
					'title'     => 'AI Diagnostic Engine',
					'subtitle'  => 'Multi-modal patient record synthesis',
					'icon_fa'   => 'fas fa-brain',
					'icon_dash' => 'dashicons-analytics',
					'stat'      => '',
					'suffix'    => '',
					'prefix'    => '',
				],
				[
					'type'      => 'stat',
					'col'       => 1,
					'row'       => 1,
					'tag'       => 'Performance',
					'title'     => '',
					'subtitle'  => 'Revenue Velocity',
					'icon_fa'   => '',
					'icon_dash' => '',
					'stat'      => '320',
					'suffix'    => '%',
					'prefix'    => '+',
				],
				[
					'type'      => 'image',
					'col'       => 1,
					'row'       => 1,
					'tag'       => 'Sustainable',
					'title'     => 'Luxury Sustainable Fashion',
					'subtitle'  => 'Headless 3D previews',
					'icon_fa'   => '',
					'icon_dash' => '',
					'stat'      => '',
					'suffix'    => '',
					'prefix'    => '',
				],
				[
					'type'      => 'featured',
					'col'       => 1,
					'row'       => 1,
					'tag'       => 'Security',
					'title'     => 'Zero-Trust Pipeline',
					'subtitle'  => 'HIPAA & SOC-2 compliance',
					'icon_fa'   => 'fas fa-shield-alt',
					'icon_dash' => 'dashicons-shield',
					'stat'      => '',
					'suffix'    => '',
					'prefix'    => '',
				],
			],
		],
		'wide'     => [
			'columns' => 3,
			'cells'   => [
				[
					'type'      => 'image',
					'col'       => 2,
					'row'       => 2,
					'tag'       => 'Mobility',
					'title'     => 'Autonomous Mobility & Fleet Telemetry',
					'subtitle'  => 'Real-time geospatial fleet tracking and smart charging optimization.',
					'icon_fa'   => '',
					'icon_dash' => '',
					'stat'      => '',
					'suffix'    => '',
					'prefix'    => '',
				],
				[
					'type'      => 'text',
					'col'       => 1,
					'row'       => 1,
					'tag'       => 'Network',
					'title'     => 'Global Edge Delivery',
					'subtitle'  => 'Sub-millisecond routing',
					'icon_fa'   => 'fas fa-globe',
					'icon_dash' => 'dashicons-admin-site-alt3',
					'stat'      => '',
					'suffix'    => '',
					'prefix'    => '',
				],
				[
					'type'      => 'stat',
					'col'       => 1,
					'row'       => 1,
					'tag'       => 'Volume',
					'title'     => '',
					'subtitle'  => 'Connected EV Fleets',
					'icon_fa'   => '',
					'icon_dash' => '',
					'stat'      => '450',
					'suffix'    => 'k',
					'prefix'    => '',
				],
				[
					'type'      => 'text',
					'col'       => 1,
					'row'       => 1,
					'tag'       => 'Motion',
					'title'     => 'Tactile 3D Physics',
					'subtitle'  => 'Gyroscope tilt interaction',
					'icon_fa'   => 'fas fa-cube',
					'icon_dash' => 'dashicons-image-flip-horizontal',
					'stat'      => '',
					'suffix'    => '',
					'prefix'    => '',
				],
				[
					'type'      => 'featured',
					'col'       => 1,
					'row'       => 1,
					'tag'       => 'Uptime',
					'title'     => '99.99% Availability',
					'subtitle'  => 'High-availability cluster',
					'icon_fa'   => 'fas fa-server',
					'icon_dash' => 'dashicons-cloud',
					'stat'      => '',
					'suffix'    => '',
					'prefix'    => '',
				],
			],
		],
	];

	/**
	 * Filter Bento Grid presets.
	 *
	 * @param array $presets Preset map.
	 */
	return apply_filters( 'rawnaq_bento_presets', $presets );
}

/**
 * Map a preset key to Elementor repeater rows.
 *
 * @param string $preset Preset key.
 * @return array{columns:int,cells:array<int,array<string,mixed>>}|null
 */
function rawnaq_bento_preset_for_elementor( $preset ) {
	$all = rawnaq_bento_presets();
	$key = sanitize_key( $preset );
	if ( empty( $all[ $key ] ) ) {
		return null;
	}

	$rows = [];
	foreach ( $all[ $key ]['cells'] as $cell ) {
		$type = sanitize_key( $cell['type'] ?? 'text' );
		$row  = [
			'cell_type'     => $type,
			'col_span'      => max( 1, absint( $cell['col'] ?? 1 ) ),
			'row_span'      => max( 1, absint( $cell['row'] ?? 1 ) ),
			'content_align' => '',
			'order_desktop' => 0,
			'col_span_tablet'  => 0,
			'row_span_tablet'  => 0,
			'order_tablet'     => 0,
			'col_span_mobile'  => 0,
			'row_span_mobile'  => 0,
			'order_mobile'     => 0,
			'tag'           => (string) ( $cell['tag'] ?? '' ),
			'cell_tag_bg'   => '',
			'cell_tag_color'=> '',
			'title'         => (string) ( $cell['title'] ?? '' ),
			'subtitle'      => (string) ( $cell['subtitle'] ?? '' ),
			'stat_value'    => (string) ( $cell['stat'] ?? '' ),
			'stat_suffix'   => (string) ( $cell['suffix'] ?? '' ),
			'stat_prefix'   => (string) ( $cell['prefix'] ?? '' ),
			'bg_color'      => '',
			'image'         => [ 'url' => '', 'id' => '' ],
			'video_url'     => [ 'url' => '', 'is_external' => '' ],
			'link'          => [ 'url' => '', 'is_external' => '', 'nofollow' => '' ],
			'cta_text'      => '',
			'cta_link'      => [ 'url' => '', 'is_external' => '', 'nofollow' => '' ],
			'testimonial_role'   => '',
			'testimonial_avatar' => [ 'url' => '', 'id' => '' ],
			'testimonial_rating' => 0,
			'selected_icon' => [
				'value'   => (string) ( $cell['icon_fa'] ?? 'fas fa-bolt' ),
				'library' => 'fa-solid',
			],
		];
		$rows[] = $row;
	}

	return [
		'columns' => absint( $all[ $key ]['columns'] ),
		'cells'   => $rows,
	];
}

/**
 * Map a preset key to Gutenberg cell objects.
 *
 * @param string $preset Preset key.
 * @return array{columns:int,cells:array<int,array<string,mixed>>}|null
 */
function rawnaq_bento_preset_for_gutenberg( $preset ) {
	$all = rawnaq_bento_presets();
	$key = sanitize_key( $preset );
	if ( empty( $all[ $key ] ) ) {
		return null;
	}

	$cells = [];
	foreach ( $all[ $key ]['cells'] as $cell ) {
		$cells[] = [
			'type'     => sanitize_key( $cell['type'] ?? 'text' ),
			'col'      => max( 1, absint( $cell['col'] ?? 1 ) ),
			'row'      => max( 1, absint( $cell['row'] ?? 1 ) ),
			'align'    => '',
			'order'    => 0,
			'colMd'    => 0,
			'rowMd'    => 0,
			'orderMd'  => 0,
			'colSm'    => 0,
			'rowSm'    => 0,
			'orderSm'  => 0,
			'tag'      => (string) ( $cell['tag'] ?? '' ),
			'tagBg'    => '',
			'tagColor' => '',
			'title'    => (string) ( $cell['title'] ?? '' ),
			'subtitle' => (string) ( $cell['subtitle'] ?? '' ),
			'icon'     => (string) ( $cell['icon_dash'] ?? '' ),
			'image'    => '',
			'video'    => '',
			'stat'     => (string) ( $cell['stat'] ?? '' ),
			'suffix'   => (string) ( $cell['suffix'] ?? '' ),
			'prefix'   => (string) ( $cell['prefix'] ?? '' ),
			'link'     => '',
			'ctaText'  => '',
			'ctaLink'  => '',
			'role'     => '',
			'avatar'   => '',
			'rating'   => 0,
		];
	}

	return [
		'columns' => absint( $all[ $key ]['columns'] ),
		'cells'   => $cells,
	];
}

/**
 * Sanitize a CSS colour value that will be printed inside a style attribute.
 *
 * Accepts #hex (3/4/6/8 digits), rgb()/rgba(), hsl()/hsla(), transparent,
 * currentColor and var(--name). Everything else (including anything that could
 * smuggle another declaration such as "red;position:fixed") is rejected.
 *
 * @param mixed  $value   Input colour.
 * @param string $default Returned when the value is not a safe colour.
 * @return string
 */
function rawnaq_sanitize_css_color( $value, $default = '' ) {
	if ( ! is_string( $value ) ) {
		return $default;
	}
	$value = trim( $value );
	if ( '' === $value ) {
		return $default;
	}

	// Reject dangerous characters or directives.
	if ( preg_match( '/[;{}<>"\'\\\\]/', $value ) ) {
		return $default;
	}
	if ( preg_match( '/(?:url|expression|@import)\s*\(/i', $value ) ) {
		return $default;
	}

	// Keywords.
	if ( preg_match( '/^(?:transparent|currentcolor)$/i', $value ) ) {
		return $value;
	}
	// Hex (3, 4, 6, 8 digits).
	if ( preg_match( '/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value ) ) {
		return $value;
	}
	// rgb() / rgba().
	if ( preg_match( '/^rgba?\(\s*[\d.]+%?(?:[\s,]+[\d.]+%?){2}(?:\s*(?:,|\/)\s*[\d.]+%?)?\s*\)$/i', $value ) ) {
		return $value;
	}
	// hsl() / hsla().
	if ( preg_match( '/^hsla?\(\s*[\d.]+(?:deg|turn|rad)?(?:[\s,]+[\d.]+%?){2}(?:\s*(?:,|\/)\s*[\d.]+%?)?\s*\)$/i', $value ) ) {
		return $value;
	}
	// var(--custom-name).
	if ( preg_match( '/^var\(\s*--[a-zA-Z0-9_-]+\s*\)$/', $value ) ) {
		return $value;
	}

	return $default;
}

/**
 * Build inline layout CSS for a bento cell (desktop + optional tablet/mobile overrides).
 *
 * Override values of 0 mean "inherit / auto" (var not emitted).
 * On mobile, unset col span keeps full-bleed stacking; set col span enables custom width.
 *
 * @param array $layout {
 *     @type int $col       Desktop column span.
 *     @type int $row       Desktop row span.
 *     @type int $order     Desktop order (0 = natural).
 *     @type int $col_md    Tablet column span (0 = inherit desktop).
 *     @type int $row_md    Tablet row span (0 = inherit).
 *     @type int $order_md  Tablet order (0 = inherit).
 *     @type int $col_sm    Mobile column span (0 = full width).
 *     @type int $row_sm    Mobile row span (0 = auto/1).
 *     @type int $order_sm  Mobile order (0 = inherit).
 * }
 * @return array{style:string,classes:string[]}
 */
function rawnaq_bento_cell_layout( array $layout ) {
	$col = max( 1, min( 6, absint( $layout['col'] ?? 1 ) ) );
	$row = max( 1, min( 6, absint( $layout['row'] ?? 1 ) ) );

	// Spans are expressed as classes (is-col-N …) so the container-query CSS can clamp
	// them per breakpoint. Inline grid-column/grid-row would beat any stylesheet rule.
	// The custom properties stay inline: the editor drag handle reads/writes them.
	$parts = [
		sprintf( '--bento-span-col:%d', $col ),
		sprintf( '--bento-span-row:%d', $row ),
	];

	$order = isset( $layout['order'] ) ? max( -20, min( 20, intval( $layout['order'] ) ) ) : 0;
	if ( 0 !== $order ) {
		$parts[] = sprintf( '--bento-order:%d', $order );
	}

	$col_md   = max( 0, min( 6, absint( $layout['col_md'] ?? 0 ) ) );
	$row_md   = max( 0, min( 6, absint( $layout['row_md'] ?? 0 ) ) );
	$order_md = isset( $layout['order_md'] ) ? max( -20, min( 20, intval( $layout['order_md'] ) ) ) : 0;
	$col_sm   = max( 0, min( 6, absint( $layout['col_sm'] ?? 0 ) ) );
	$row_sm   = max( 0, min( 6, absint( $layout['row_sm'] ?? 0 ) ) );
	$order_sm = isset( $layout['order_sm'] ) ? max( -20, min( 20, intval( $layout['order_sm'] ) ) ) : 0;

	if ( $col_md > 0 ) {
		$parts[] = sprintf( '--bento-span-col-md:%d', $col_md );
	}
	if ( $row_md > 0 ) {
		$parts[] = sprintf( '--bento-span-row-md:%d', $row_md );
	}
	if ( 0 !== $order_md ) {
		$parts[] = sprintf( '--bento-order-md:%d', $order_md );
	}
	if ( $col_sm > 0 ) {
		$parts[] = sprintf( '--bento-span-col-sm:%d', $col_sm );
	}
	if ( $row_sm > 0 ) {
		$parts[] = sprintf( '--bento-span-row-sm:%d', $row_sm );
	}
	if ( 0 !== $order_sm ) {
		$parts[] = sprintf( '--bento-order-sm:%d', $order_sm );
	}

	$classes = [
		'is-col-' . $col,
		'is-row-' . $row,
	];
	if ( $col_md > 0 ) {
		$classes[] = 'is-col-md-' . $col_md;
	}
	if ( $row_md > 0 ) {
		$classes[] = 'is-row-md-' . $row_md;
	}
	if ( $col_sm > 0 ) {
		$classes[] = 'is-col-sm-' . $col_sm;
	}
	if ( $row_sm > 0 ) {
		$classes[] = 'is-row-sm-' . $row_sm;
	}
	if ( $col_sm > 0 || $row_sm > 0 ) {
		$classes[] = 'has-sm-span';
	}

	return [
		'style'   => implode( ';', $parts ) . ';',
		'classes' => $classes,
	];
}

/**
 * Build class/style for a bento tag with optional per-cell color overrides.
 *
 * @param string $bg    Background hex (empty = inherit global / featured default).
 * @param string $color Text hex (empty = inherit).
 * @return array{class:string,style:string}
 */
function rawnaq_bento_tag_attrs( $bg = '', $color = '' ) {
	$bg    = rawnaq_sanitize_css_color( $bg );
	$color = rawnaq_sanitize_css_color( $color );

	$class = 'rawnaq-bento-tag';
	$parts = [];

	if ( $bg || $color ) {
		$class .= ' has-custom';
	}
	if ( $bg ) {
		$parts[] = '--bento-tag-cell-bg:' . $bg;
		$parts[] = 'background:' . $bg;
	}
	if ( $color ) {
		$parts[] = '--bento-tag-cell-color:' . $color;
		$parts[] = 'color:' . $color;
	}

	return [
		'class' => $class,
		'style' => $parts ? implode( ';', $parts ) . ';' : '',
	];
}

/**
 * CSS class for per-cell vertical content alignment.
 *
 * @param string $align top|center|bottom|empty (type default).
 * @return string Class name or empty string.
 */
function rawnaq_bento_align_class( $align ) {
	$align = sanitize_key( (string) $align );
	if ( in_array( $align, [ 'top', 'center', 'bottom' ], true ) ) {
		return 'is-align-' . $align;
	}
	return '';
}

/**
 * Parse a bento video URL into file or YouTube/Vimeo embed data.
 *
 * @param string $url Raw video URL.
 * @return array{kind:string,src:string,embed:string}|null
 */
function rawnaq_bento_parse_video( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return null;
	}

	// YouTube: watch, youtu.be, embed, shorts.
	// "~" delimiter: the pattern itself contains "#" in [^#].
	if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~i', $url, $m ) ) {
		$id = sanitize_text_field( $m[1] );
		return [
			'kind'  => 'youtube',
			'src'   => $url,
			'embed' => 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $id ) . '?rel=0&modestbranding=1',
		];
	}

	// Vimeo: vimeo.com/ID or player.vimeo.com/video/ID.
	if ( preg_match( '#(?:player\.)?vimeo\.com/(?:video/)?(\d+)#i', $url, $m ) ) {
		$id = absint( $m[1] );
		if ( $id > 0 ) {
			return [
				'kind'  => 'vimeo',
				'src'   => $url,
				'embed' => 'https://player.vimeo.com/video/' . $id . '?title=0&byline=0&portrait=0',
			];
		}
	}

	return [
		'kind'  => 'file',
		'src'   => esc_url_raw( $url ),
		'embed' => '',
	];
}

/**
 * HTML markup for a bento video/media layer (file, YouTube, or Vimeo).
 *
 * @param string $url   Video URL.
 * @param string $label Accessible name (usually the cell title). Optional.
 * @return string Safe HTML.
 */
function rawnaq_bento_video_markup( $url, $label = '' ) {
	$parsed = rawnaq_bento_parse_video( $url );
	$label  = trim( (string) $label );
	if ( ! $parsed ) {
		return '<div class="rawnaq-bento-media" style="background:#1e1b2e;" aria-hidden="true"></div>';
	}

	if ( in_array( $parsed['kind'], [ 'youtube', 'vimeo' ], true ) && ! empty( $parsed['embed'] ) ) {
		$title = 'youtube' === $parsed['kind']
			? __( 'YouTube video', 'rawnaq' )
			: __( 'Vimeo video', 'rawnaq' );
		if ( '' !== $label ) {
			$title = $label;
		}

		return sprintf(
			'<iframe class="rawnaq-bento-embed" src="%1$s" title="%2$s" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>',
			esc_url( $parsed['embed'] ),
			esc_attr( $title )
		);
	}

	if ( empty( $parsed['src'] ) ) {
		return '<div class="rawnaq-bento-media" style="background:#1e1b2e;" aria-hidden="true"></div>';
	}

	return sprintf(
		'<video class="rawnaq-bento-video" muted playsinline loop preload="metadata" aria-label="%1$s" src="%2$s"></video>',
		esc_attr( '' !== $label ? $label : __( 'Video', 'rawnaq' ) ),
		esc_url( $parsed['src'] )
	);
}

/**
 * Retrieve post data for Bento Grid WordPress Post cell.
 *
 * @param array $cell Cell settings array.
 * @return array Normalized post data
 */
function rawnaq_bento_get_post_data( array $cell ) {
	$source         = sanitize_key( $cell['post_source'] ?? $cell['postSource'] ?? 'latest' );
	$post_id        = absint( $cell['post_id'] ?? $cell['postId'] ?? 0 );
	$offset         = absint( $cell['post_offset'] ?? $cell['postOffset'] ?? 0 );
	$category       = sanitize_text_field( $cell['post_category'] ?? $cell['postCategory'] ?? '' );
	$display_mode   = sanitize_key( $cell['post_display_mode'] ?? $cell['postDisplayMode'] ?? 'cover' );
	$show_image     = ( ( $cell['post_show_image'] ?? $cell['postShowImage'] ?? 'yes' ) !== 'no' && ( $cell['post_show_image'] ?? $cell['postShowImage'] ?? true ) !== false );
	$show_date      = ( ( $cell['post_show_date'] ?? $cell['postShowDate'] ?? 'yes' ) === 'yes' || ( $cell['post_show_date'] ?? $cell['postShowDate'] ?? false ) === true );
	$show_author    = ( ( $cell['post_show_author'] ?? $cell['postShowAuthor'] ?? 'no' ) === 'yes' || ( $cell['post_show_author'] ?? $cell['postShowAuthor'] ?? false ) === true );
	$show_badge     = ( ( $cell['post_show_badge'] ?? $cell['postShowBadge'] ?? 'yes' ) === 'yes' || ( $cell['post_show_badge'] ?? $cell['postShowBadge'] ?? true ) === true );
	$excerpt_length = max( 5, min( 100, absint( $cell['post_excerpt_length'] ?? $cell['postExcerptLength'] ?? 15 ) ) );
	$read_more      = sanitize_text_field( $cell['post_read_more'] ?? $cell['postReadMore'] ?? $cell['cta_text'] ?? $cell['ctaText'] ?? '' );

	$post = null;
	if ( 'specific' === $source ) {
		// A specific ID is attacker-influenceable builder data: never expose a draft, private,
		// scheduled, trashed, password-protected or non-public post.
		$candidate = $post_id > 0 ? get_post( $post_id ) : null;
		if (
			$candidate instanceof WP_Post
			&& 'publish' === $candidate->post_status
			&& is_post_type_viewable( $candidate->post_type )
			&& ! post_password_required( $candidate )
		) {
			$post = $candidate;
		}
	} else {
		$args = [
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'offset'           => $offset,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => false,
		];
		if ( ! empty( $category ) ) {
			if ( is_numeric( $category ) ) {
				$args['cat'] = absint( $category );
			} else {
				$args['category_name'] = $category;
			}
		}
		$posts = get_posts( $args );
		if ( ! empty( $posts ) ) {
			$post = $posts[0];
		}
	}

	if ( ! $post || ! ( $post instanceof WP_Post ) ) {
		return [
			'found'         => false,
			'id'            => 0,
			'title'         => ! empty( $cell['title'] ) ? $cell['title'] : __( 'WordPress Post', 'rawnaq' ),
			'excerpt'       => ! empty( $cell['subtitle'] ) ? $cell['subtitle'] : __( 'Select a valid post or check latest posts.', 'rawnaq' ),
			'link'          => '#',
			'image'         => '',
			'tag'           => ! empty( $cell['tag'] ) ? $cell['tag'] : __( 'Blog', 'rawnaq' ),
			'date'          => '',
			'author'        => '',
			'author_avatar' => '',
			'display_mode'  => $display_mode,
			'show_image'    => $show_image,
			'show_date'     => $show_date,
			'show_author'   => $show_author,
			'show_badge'    => $show_badge,
			'read_more'     => $read_more,
		];
	}

	$pid    = $post->ID;
	$title  = get_the_title( $post );
	$link   = get_permalink( $post );
	$image  = $show_image && has_post_thumbnail( $pid ) ? (string) get_the_post_thumbnail_url( $pid, 'large' ) : '';

	// Excerpt: never derived from a password-protected post's body (or its hand-written excerpt).
	if ( post_password_required( $post ) ) {
		$raw_excerpt = '';
	} elseif ( has_excerpt( $post ) ) {
		$raw_excerpt = get_the_excerpt( $post );
	} else {
		$raw_excerpt = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	}
	$excerpt = wp_trim_words( $raw_excerpt, $excerpt_length, '…' );

	// Category badge
	$tag = ! empty( $cell['tag'] ) ? sanitize_text_field( $cell['tag'] ) : '';
	if ( empty( $tag ) && $show_badge ) {
		$cats = get_the_category( $pid );
		if ( ! empty( $cats ) && ! is_wp_error( $cats ) ) {
			$tag = $cats[0]->name;
		}
	}

	$date   = $show_date ? get_the_date( '', $post ) : '';
	$author = $show_author ? get_the_author_meta( 'display_name', $post->post_author ) : '';
	$avatar = ( $show_author && function_exists( 'get_avatar_url' ) ) ? (string) get_avatar_url( $post->post_author, [ 'size' => 48 ] ) : '';

	return [
		'found'         => true,
		'id'            => $pid,
		'title'         => $title,
		'excerpt'       => $excerpt,
		'link'          => $link,
		'image'         => $image,
		'tag'           => $tag,
		'date'          => $date,
		'author'        => $author,
		'author_avatar' => $avatar,
		'display_mode'  => $display_mode,
		'show_image'    => $show_image,
		'show_date'     => $show_date,
		'show_author'   => $show_author,
		'show_badge'    => $show_badge,
		'read_more'     => $read_more,
	];
}


/**
 * Sanitize a CSS scroll-timeline custom-ident (without leading --).
 *
 * @param string $name     Proposed name.
 * @param string $fallback Fallback when empty/invalid.
 * @return string
 */
function rawnaq_timeline_sanitize_tl_name( $name, $fallback = 'rawnaq-tl' ) {
	$name = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $name );
	if ( '' === $name ) {
		$name = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $fallback );
	}
	if ( '' === $name ) {
		$name = 'rawnaq-tl';
	}
	if ( preg_match( '/^[0-9]/', $name ) ) {
		$name = 'tl-' . $name;
	}
	return $name;
}

/**
 * Default UI strings registered for WPML / Polylang.
 *
 * @return array<string, string> name => default English string
 */
function rawnaq_i18n_strings() {
	return [
		'load_more'     => 'Load more',
		'read_more'     => 'Read more',
		'engine_badge'  => 'Native CSS scroll animations — no motion JS in this browser.',
		'query_mode'    => 'Query mode',
		'posts_frontend'=> 'Posts load on the frontend',
		'posts_preview' => 'Save and preview the page to see live CPT / post results.',
		'named_timeline'=> 'Named timeline:',
	];
}

/**
 * Register plugin strings with WPML String Translation and Polylang.
 */
function rawnaq_register_i18n_strings() {
	$strings = rawnaq_i18n_strings();
	foreach ( $strings as $name => $value ) {
		if ( function_exists( 'icl_register_string' ) ) {
			icl_register_string( 'rawnaq', $name, $value );
		} elseif ( has_action( 'wpml_register_single_string' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API hook.
			do_action( 'wpml_register_single_string', 'rawnaq', $name, $value );
		}
		if ( function_exists( 'pll_register_string' ) ) {
			pll_register_string( $name, $value, 'Rawnaq', false );
		}
	}
}
add_action( 'init', 'rawnaq_register_i18n_strings', 20 );

/**
 * Translate a registered Rawnaq UI string (WPML / Polylang aware).
 *
 * @param string $name    String name from rawnaq_i18n_strings().
 * @param string $default Fallback (usually __() result).
 * @return string
 */
function rawnaq_translate( $name, $default = '' ) {
	$catalog = rawnaq_i18n_strings();
	if ( '' === $default && isset( $catalog[ $name ] ) ) {
		$default = $catalog[ $name ];
	}

	if ( function_exists( 'icl_t' ) ) {
		return (string) icl_t( 'rawnaq', $name, $default );
	}
	if ( has_filter( 'wpml_translate_single_string' ) ) {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API filter.
		return (string) apply_filters( 'wpml_translate_single_string', $default, 'rawnaq', $name );
	}
	if ( function_exists( 'pll__' ) ) {
		return (string) pll__( $default );
	}

	return (string) $default;
}

/**
 * Resolve a post ID through WPML when available.
 *
 * @param int    $id        Post ID.
 * @param string $post_type Post type.
 * @return int
 */
function rawnaq_timeline_resolve_post_id( $id, $post_type = 'post' ) {
	$id = absint( $id );
	if ( $id <= 0 ) {
		return 0;
	}
	if ( has_filter( 'wpml_object_id' ) ) {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API filter.
		$translated = apply_filters( 'wpml_object_id', $id, $post_type, true );
		if ( $translated ) {
			$id = absint( $translated );
		}
	}
	return $id;
}

/**
 * Filter timeline steps (manual or query) for WPML/tools.
 *
 * @param array $steps   Step arrays.
 * @param array $context Context (source, widget_id, …).
 * @return array
 */
function rawnaq_timeline_filter_steps( $steps, $context = [] ) {
	$steps = is_array( $steps ) ? $steps : [];
	/**
	 * Filter Scroll Timeline step arrays before render.
	 *
	 * @param array $steps   Steps.
	 * @param array $context Context.
	 */
	return apply_filters( 'rawnaq_timeline_steps', $steps, $context );
}

/**
 * Sanitize timeline query args from widget / AJAX.
 *
 * @param array $args Raw args.
 * @return array
 */
function rawnaq_timeline_sanitize_query_args( $args ) {
	$args = is_array( $args ) ? $args : [];
	$post_type = sanitize_key( $args['post_type'] ?? 'post' );
	if ( '' === $post_type ) {
		$post_type = 'post';
	}

	$orderby = sanitize_key( $args['orderby'] ?? 'date' );
	$allowed_orderby = [ 'date', 'title', 'menu_order', 'modified', 'rand', 'ID' ];
	if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
		$orderby = 'date';
	}

	$order = strtoupper( (string) ( $args['order'] ?? 'DESC' ) );
	if ( ! in_array( $order, [ 'ASC', 'DESC' ], true ) ) {
		$order = 'DESC';
	}

	$max = isset( $args['max'] ) ? (int) $args['max'] : ( isset( $args['posts_per_page'] ) ? (int) $args['posts_per_page'] : 6 );
	if ( $max < 1 ) {
		$max = 6;
	}
	if ( $max > 50 ) {
		$max = 50;
	}

	$per_page = isset( $args['posts_per_page'] ) ? (int) $args['posts_per_page'] : $max;
	if ( $per_page < 1 ) {
		$per_page = $max;
	}
	if ( $per_page > 50 ) {
		$per_page = 50;
	}

	$offset = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;

	return [
		'post_type'      => $post_type,
		'posts_per_page' => $per_page,
		'offset'         => $offset,
		'max'            => $max,
		'orderby'        => $orderby,
		'order'          => $order,
		'taxonomy'       => sanitize_key( $args['taxonomy'] ?? '' ),
		'terms'          => is_array( $args['terms'] ?? null ) ? $args['terms'] : (string) ( $args['terms'] ?? '' ),
		'include'        => $args['include'] ?? ( $args['include_ids'] ?? '' ),
		'exclude_ids'    => $args['exclude_ids'] ?? ( $args['exclude'] ?? '' ),
	];
}

/**
 * Build timeline steps from a WP_Query (posts / CPT) with optional offset.
 *
 * @param array $args    Query args (see rawnaq_timeline_sanitize_query_args).
 * @param array $context Extra context passed to rawnaq_timeline_steps.
 * @return array{steps: array, found_posts: int, offset: int, posts_per_page: int}
 */
function rawnaq_timeline_query_result( $args = [], $context = [] ) {
	$args = rawnaq_timeline_sanitize_query_args( $args );
	$post_type = $args['post_type'];
	$per_page  = $args['posts_per_page'];
	$offset    = $args['offset'];
	$orderby   = $args['orderby'];
	$order     = $args['order'];

	$include = rawnaq_parse_id_list( $args['include'] );
	$exclude = rawnaq_parse_id_list( $args['exclude_ids'] );

	$include = array_values( array_filter( array_map(
		static function ( $id ) use ( $post_type ) {
			return rawnaq_timeline_resolve_post_id( $id, $post_type );
		},
		$include
	) ) );
	$exclude = array_values( array_filter( array_map(
		static function ( $id ) use ( $post_type ) {
			return rawnaq_timeline_resolve_post_id( $id, $post_type );
		},
		$exclude
	) ) );

	$query_args = [
		'post_type'           => $post_type,
		'post_status'         => 'publish',
		'posts_per_page'      => $per_page,
		'offset'              => $offset,
		'orderby'             => $orderby,
		'order'               => $order,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => false,
	];

	if ( $include ) {
		$query_args['post__in'] = $include;
		$query_args['orderby']  = 'post__in';
	}
	if ( $exclude ) {
		// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- intentional optional exclude for timeline query UI.
		$query_args['post__not_in'] = $exclude;
	}

	$taxonomy  = $args['taxonomy'];
	$terms_raw = $args['terms'];
	if ( is_array( $terms_raw ) ) {
		$term_slugs = array_values( array_filter( array_map( 'sanitize_title', $terms_raw ) ) );
	} else {
		$term_slugs = array_values( array_filter( array_map(
			'sanitize_title',
			preg_split( '/[\s,]+/', (string) $terms_raw, -1, PREG_SPLIT_NO_EMPTY ) ?: []
		) ) );
	}

	if ( $taxonomy && $term_slugs && taxonomy_exists( $taxonomy ) ) {
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- optional taxonomy filter for timeline CPT queries.
		$query_args['tax_query'] = [
			[
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $term_slugs,
			],
		];
	}

	$q     = new WP_Query( $query_args );
	$steps = [];
	$cta_label = function_exists( 'rawnaq_translate' )
		? rawnaq_translate( 'read_more', __( 'Read more', 'rawnaq' ) )
		: __( 'Read more', 'rawnaq' );

	if ( $q->have_posts() ) {
		while ( $q->have_posts() ) {
			$q->the_post();
			$post_id = get_the_ID();
			$thumb   = get_the_post_thumbnail_url( $post_id, 'medium_large' );
			$video   = (string) get_post_meta( $post_id, 'rawnaq_timeline_video', true );
			$excerpt = get_the_excerpt( $post_id );
			if ( '' === trim( (string) $excerpt ) ) {
				$excerpt = wp_trim_words( wp_strip_all_tags( get_the_content( null, false, $post_id ) ), 24 );
			}

			$steps[] = [
				'meta'      => get_the_date( '', $post_id ),
				'title'     => get_the_title( $post_id ),
				'desc'      => $excerpt,
				'image'     => [
					'url' => $thumb ? $thumb : '',
					'alt' => get_the_title( $post_id ),
				],
				'imageUrl'  => $thumb ? $thumb : '',
				'imageId'   => (int) get_post_thumbnail_id( $post_id ),
				'video'     => $video,
				'video_url' => [ 'url' => $video ],
				'cta_text'  => $cta_label,
				'ctaText'   => $cta_label,
				'cta_link'  => [
					'url'         => get_permalink( $post_id ),
					'is_external' => false,
					'nofollow'    => false,
				],
				'ctaLink'   => get_permalink( $post_id ),
				'post_id'   => $post_id,
			];
		}
		wp_reset_postdata();
	}

	$context = array_merge(
		[
			'source'    => 'query',
			'post_type' => $post_type,
			'offset'    => $offset,
		],
		is_array( $context ) ? $context : []
	);

	$steps = rawnaq_timeline_filter_steps( $steps, $context );
	$found = (int) $q->found_posts;
	$max   = (int) $args['max'];
	if ( $max > 0 && $found > $max ) {
		$found = $max;
	}

	return [
		'steps'          => $steps,
		'found_posts'    => $found,
		'offset'         => $offset,
		'posts_per_page' => $per_page,
	];
}

/**
 * Build timeline steps from a WP_Query (posts / CPT).
 *
 * @param array $args    Query args.
 * @param array $context Extra context.
 * @return array Step arrays.
 */
function rawnaq_timeline_query_steps( $args = [], $context = [] ) {
	$result = rawnaq_timeline_query_result( $args, $context );
	return $result['steps'];
}

/**
 * Side class for a timeline item index + layout.
 *
 * @param int    $index  Zero-based index.
 * @param string $layout Layout mode.
 * @return string
 */
function rawnaq_timeline_side_class( $index, $layout ) {
	if ( 'horizontal' === $layout ) {
		return 'h-item';
	}
	if ( 'left' === $layout ) {
		return 'left-item';
	}
	if ( 'right' === $layout ) {
		return 'right-item';
	}
	return ( 0 === ( (int) $index % 2 ) ) ? 'left-item' : 'right-item';
}

/**
 * Render timeline item HTML fragments (for SSR + AJAX).
 *
 * @param array  $steps        Steps.
 * @param string $layout       Layout mode.
 * @param bool   $show_numbers Show numbers.
 * @param int    $start_index  Numbering offset (0-based index of first step).
 * @return string
 */
function rawnaq_timeline_render_items_html( $steps, $layout = 'alternating', $show_numbers = true, $start_index = 0, $node_style = 'number' ) {
	$steps      = is_array( $steps ) ? $steps : [];
	$layout     = sanitize_html_class( $layout );
	$node_style = sanitize_key( $node_style ? $node_style : 'number' );
	if ( ! in_array( $layout, [ 'alternating', 'left', 'right', 'horizontal' ], true ) ) {
		$layout = 'alternating';
	}
	$start_index = max( 0, (int) $start_index );
	ob_start();
	foreach ( $steps as $i => $step ) {
		$index        = $start_index + (int) $i;
		$side         = rawnaq_timeline_side_class( $index, $layout );
		$num          = str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT );
		$meta         = $step['meta'] ?? '';
		$title        = $step['title'] ?? '';
		$desc         = $step['desc'] ?? '';
		$icon         = $step['icon'] ?? '';
		$status_badge = trim( (string) ( $step['status_badge'] ?? ( $step['status'] ?? '' ) ) );
		$img          = $step['imageUrl'] ?? ( $step['image']['url'] ?? '' );
		$video        = trim( (string) ( $step['video'] ?? ( $step['video_url']['url'] ?? '' ) ) );
		$cta_text     = trim( (string) ( $step['ctaText'] ?? ( $step['cta_text'] ?? '' ) ) );
		$cta_link     = $step['ctaLink'] ?? ( $step['cta_link']['url'] ?? '' );
		$project_id   = (string) ( $step['projectId'] ?? ( $step['project_id'] ?? '' ) );
		if ( ! $project_id && ! empty( $step['post_id'] ) ) {
			$project_id = 'post-' . absint( $step['post_id'] );
		}
		$project_slug = (string) ( $step['projectSlug'] ?? ( $step['project_slug'] ?? '' ) );
		?>
		<div class="rawnaq-timeline-item <?php echo esc_attr( $side ); ?>"
			<?php if ( $project_id ) : ?>data-project-id="<?php echo esc_attr( $project_id ); ?>"<?php endif; ?>
			<?php if ( $project_slug ) : ?>data-project-slug="<?php echo esc_attr( $project_slug ); ?>"<?php endif; ?>>
			<span class="rawnaq-timeline-bullet">
				<?php if ( 'icon' === $node_style && ! empty( $step['selected_icon']['value'] ) && class_exists( '\Elementor\Icons_Manager' ) ) : ?>
					<span class="bullet-icon"><?php \Elementor\Icons_Manager::render_icon( $step['selected_icon'], [ 'aria-hidden' => 'true' ] ); ?></span>
				<?php elseif ( 'icon' === $node_style && ! empty( $icon ) ) : ?>
					<span class="bullet-icon"><span class="dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span></span>
				<?php elseif ( 'date_pill' === $node_style && ! empty( $meta ) ) : ?>
					<span class="bullet-date"><?php echo esc_html( $meta ); ?></span>
				<?php elseif ( 'dot' === $node_style ) : ?>
					<span class="bullet-dot"></span>
				<?php elseif ( $show_numbers ) : ?>
					<span class="num"><?php echo esc_html( $num ); ?></span>
				<?php endif; ?>
			</span>
			<div class="rawnaq-timeline-card">
				<?php if ( $video && function_exists( 'rawnaq_bento_video_markup' ) ) : ?>
					<div class="rawnaq-timeline-media">
						<?php echo rawnaq_bento_video_markup( $video ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php elseif ( $img ) : ?>
					<img class="rawnaq-timeline-thumb" src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
				<?php endif; ?>
				<?php if ( $status_badge ) : ?>
					<span class="rawnaq-timeline-status"><?php echo esc_html( $status_badge ); ?></span>
				<?php endif; ?>
				<?php if ( $meta && 'date_pill' !== $node_style ) : ?>
					<span class="rawnaq-timeline-meta"><?php echo esc_html( $meta ); ?></span>
				<?php endif; ?>
				<?php if ( 'icon' !== $node_style && $icon ) : ?>
					<span class="rawnaq-timeline-icon"><span class="dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span></span>
				<?php endif; ?>
				<?php if ( 'icon' !== $node_style && ! empty( $step['selected_icon']['value'] ) && class_exists( '\Elementor\Icons_Manager' ) ) : ?>
					<span class="rawnaq-timeline-icon">
						<?php \Elementor\Icons_Manager::render_icon( $step['selected_icon'], [ 'aria-hidden' => 'true' ] ); ?>
					</span>
				<?php endif; ?>
				<?php if ( $title ) : ?>
					<h4><?php echo esc_html( $title ); ?></h4>
				<?php endif; ?>
				<?php if ( $desc ) : ?>
					<p><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
				<?php if ( $cta_text && $cta_link ) : ?>
					<a class="rawnaq-timeline-cta" href="<?php echo esc_url( $cta_link ); ?>"><?php echo esc_html( $cta_text ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
	return (string) ob_get_clean();
}

require_once RAWNAQ_PATH . 'includes/rawnaq-smart-form.php';
require_once RAWNAQ_PATH . 'includes/rawnaq-case-study.php';
require_once RAWNAQ_PATH . 'includes/rawnaq-schema.php';

if ( rawnaq_is_module_enabled( 'floating-dock' ) ) {
	require_once RAWNAQ_PATH . 'includes/rawnaq-dock.php';
}

if ( rawnaq_is_module_enabled( 'bento-grid' ) ) {
	require_once RAWNAQ_PATH . 'includes/rawnaq-bento.php';
}

if ( rawnaq_is_module_enabled( 'scroll-progress-toc' ) ) {
	require_once RAWNAQ_PATH . 'includes/rawnaq-scroll-progress-toc.php';
}

if ( rawnaq_is_module_enabled( 'material-calc' ) ) {
	require_once RAWNAQ_PATH . 'includes/rawnaq-material-calc.php';
}

