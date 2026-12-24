<?php
/**
 * Scroll Sync Timeline: shared markup for Elementor, Gutenberg, Divi and AJAX load-more.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keep a value only when it is in the allowed list.
 *
 * @param mixed  $value    Raw value.
 * @param array  $allowed  Allowed values.
 * @param string $fallback Value used otherwise.
 * @return string
 */
function rawnaq_timeline_choice( $value, $allowed, $fallback ) {
	$value = is_string( $value ) ? $value : '';
	return in_array( $value, $allowed, true ) ? $value : $fallback;
}

/** @return string alternating|left|right|horizontal */
function rawnaq_timeline_layout( $value ) {
	return rawnaq_timeline_choice( $value, [ 'alternating', 'left', 'right', 'horizontal' ], 'alternating' );
}

/** @return string classic|glass|minimal|glow|process */
function rawnaq_timeline_skin( $value ) {
	return rawnaq_timeline_choice( $value, [ 'classic', 'glass', 'minimal', 'glow', 'process' ], 'classic' );
}

/** @return string number|icon|dot|date_pill */
function rawnaq_timeline_node_style( $value ) {
	return rawnaq_timeline_choice( $value, [ 'number', 'icon', 'dot', 'date_pill' ], 'number' );
}

/** @return string solid|dashed|dotted|gradient */
function rawnaq_timeline_line_style( $value ) {
	return rawnaq_timeline_choice( $value, [ 'solid', 'dashed', 'dotted', 'gradient' ], 'solid' );
}

/** @return string slow|normal|fast */
function rawnaq_timeline_sync_speed( $value ) {
	return rawnaq_timeline_choice( $value, [ 'slow', 'normal', 'fast' ], 'normal' );
}

/** @return string vertical|scroll */
function rawnaq_timeline_mobile_layout( $value ) {
	return rawnaq_timeline_choice( $value, [ 'vertical', 'scroll' ], 'vertical' );
}

/**
 * First valid dashicon class in a string ("dashicons dashicons-star-filled" works too).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function rawnaq_timeline_dashicon( $value ) {
	foreach ( preg_split( '/\s+/', is_string( $value ) ? trim( $value ) : '' ) as $token ) {
		if ( preg_match( '/^dashicons-[a-z0-9-]+$/', $token ) ) {
			return $token;
		}
	}
	return '';
}

/**
 * Side class for a timeline item index + layout.
 *
 * @param int    $index  Zero-based index.
 * @param string $layout Layout mode.
 * @return string
 */
function rawnaq_timeline_side_class( $index, $layout ) {
	$layout = rawnaq_timeline_layout( $layout );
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
 * First non-empty scalar among several step keys.
 *
 * @param array $step Step.
 * @param array $keys Keys in priority order.
 * @return string
 */
function rawnaq_timeline_step_value( $step, $keys ) {
	foreach ( $keys as $key ) {
		if ( isset( $step[ $key ] ) && is_scalar( $step[ $key ] ) && '' !== trim( (string) $step[ $key ] ) ) {
			return trim( (string) $step[ $key ] );
		}
	}
	return '';
}

/**
 * Bring a step from any builder (or a query) into one shape.
 *
 * @param array $step Raw step.
 * @return array
 */
function rawnaq_timeline_normalize_step( $step ) {
	$step  = is_array( $step ) ? $step : [];
	$image = isset( $step['image'] ) && is_array( $step['image'] ) ? $step['image'] : [];
	$video = isset( $step['video_url'] ) && is_array( $step['video_url'] ) ? $step['video_url'] : [];
	$link  = isset( $step['cta_link'] ) && is_array( $step['cta_link'] ) ? $step['cta_link'] : [];
	$title = rawnaq_timeline_step_value( $step, [ 'title' ] );

	$image_url = rawnaq_timeline_step_value( $step, [ 'imageUrl' ] );
	if ( '' === $image_url ) {
		$image_url = rawnaq_timeline_step_value( $image, [ 'url' ] );
	}

	// Alt: the step's own alt, else the media library alt, else the title.
	$alt = rawnaq_timeline_step_value( $step, [ 'imageAlt', 'alt' ] );
	if ( '' === $alt ) {
		$alt = rawnaq_timeline_step_value( $image, [ 'alt' ] );
	}
	if ( '' === $alt && '' !== $image_url ) {
		$image_id = absint( $step['imageId'] ?? ( $image['id'] ?? 0 ) );
		if ( $image_id ) {
			$alt = trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
		}
	}

	$video_url = rawnaq_timeline_step_value( $step, [ 'video', 'video_url' ] );
	if ( '' === $video_url ) {
		$video_url = rawnaq_timeline_step_value( $video, [ 'url' ] );
	}

	$cta_url = rawnaq_timeline_step_value( $link, [ 'url' ] );
	if ( '' === $cta_url ) {
		$cta_url = rawnaq_timeline_step_value( $step, [ 'ctaLink', 'link', 'cta_link' ] );
	}

	$project_id = rawnaq_timeline_step_value( $step, [ 'projectId', 'project_id' ] );
	if ( '' === $project_id && ! empty( $step['post_id'] ) ) {
		$project_id = 'post-' . absint( $step['post_id'] );
	}

	$selected_icon = isset( $step['selected_icon'] ) && is_array( $step['selected_icon'] ) ? $step['selected_icon'] : [];

	return [
		'meta'          => rawnaq_timeline_step_value( $step, [ 'meta' ] ),
		'title'         => $title,
		'desc'          => rawnaq_timeline_step_value( $step, [ 'desc' ] ),
		'status'        => rawnaq_timeline_step_value( $step, [ 'status_badge', 'status' ] ),
		'dashicon'      => rawnaq_timeline_dashicon( $step['icon'] ?? '' ),
		'selected_icon' => ! empty( $selected_icon['value'] ) ? $selected_icon : [],
		'video'         => $video_url,
		'image_url'     => $image_url,
		'image_alt'     => '' !== $alt ? $alt : $title,
		'cta_text'      => rawnaq_timeline_step_value( $step, [ 'ctaText', 'cta_text' ] ),
		'cta_url'       => $cta_url,
		'cta_external'  => ! empty( $link['is_external'] ),
		'cta_nofollow'  => ! empty( $link['nofollow'] ),
		'project_id'    => $project_id,
		'project_slug'  => rawnaq_timeline_step_value( $step, [ 'projectSlug', 'project_slug' ] ),
		'color'         => rawnaq_sanitize_css_color( rawnaq_timeline_step_value( $step, [ 'color' ] ) ),
	];
}

/**
 * Print an Elementor icon or a dashicon. Elementor wins when both are set.
 *
 * @param array  $step  Normalized step.
 * @param string $class Wrapper class.
 * @return void
 */
function rawnaq_timeline_print_icon( $step, $class ) {
	if ( $step['selected_icon'] && class_exists( '\Elementor\Icons_Manager' ) ) {
		echo '<span class="' . esc_attr( $class ) . '">';
		\Elementor\Icons_Manager::render_icon( $step['selected_icon'], [ 'aria-hidden' => 'true' ] );
		echo '</span>';
		return;
	}
	if ( $step['dashicon'] ) {
		echo '<span class="' . esc_attr( $class ) . '"><span class="dashicons ' . esc_attr( $step['dashicon'] ) . '" aria-hidden="true"></span></span>';
	}
}

/**
 * Render timeline item HTML fragments (for SSR + AJAX).
 *
 * @param array  $steps        Steps.
 * @param string $layout       Layout mode.
 * @param bool   $show_numbers Show numbers.
 * @param int    $start_index  Numbering offset (0-based index of first step).
 * @param string $node_style   Node indicator style.
 * @return string
 */
function rawnaq_timeline_render_items_html( $steps, $layout = 'alternating', $show_numbers = true, $start_index = 0, $node_style = 'number' ) {
	$steps       = is_array( $steps ) ? array_values( $steps ) : [];
	$layout      = rawnaq_timeline_layout( $layout );
	$node_style  = rawnaq_timeline_node_style( $node_style );
	$start_index = max( 0, (int) $start_index );

	ob_start();
	foreach ( $steps as $i => $raw ) {
		$step   = rawnaq_timeline_normalize_step( $raw );
		$index  = $start_index + $i;
		$class  = 'rawnaq-timeline-item ' . rawnaq_timeline_side_class( $index, $layout );
		$class .= $step['color'] ? ' has-step-color' : '';
		$has_icon = $step['dashicon'] || $step['selected_icon'];
		?>
		<div class="<?php echo esc_attr( $class ); ?>" role="listitem"
			<?php if ( $step['color'] ) : ?>style="<?php echo esc_attr( '--tl-step-color:' . $step['color'] ); ?>"<?php endif; ?>
			<?php if ( $step['project_id'] ) : ?>data-project-id="<?php echo esc_attr( $step['project_id'] ); ?>"<?php endif; ?>
			<?php if ( $step['project_slug'] ) : ?>data-project-slug="<?php echo esc_attr( $step['project_slug'] ); ?>"<?php endif; ?>>
			<span class="rawnaq-timeline-bullet">
				<?php if ( 'icon' === $node_style && $has_icon ) : ?>
					<?php rawnaq_timeline_print_icon( $step, 'bullet-icon' ); ?>
				<?php elseif ( 'date_pill' === $node_style && $step['meta'] ) : ?>
					<span class="bullet-date"><?php echo esc_html( $step['meta'] ); ?></span>
				<?php elseif ( 'dot' === $node_style ) : ?>
					<span class="bullet-dot"></span>
				<?php elseif ( $show_numbers ) : ?>
					<span class="num"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
				<?php endif; ?>
			</span>
			<div class="rawnaq-timeline-card">
				<?php if ( $step['video'] && function_exists( 'rawnaq_bento_video_markup' ) ) : ?>
					<div class="rawnaq-timeline-media">
						<?php echo rawnaq_bento_video_markup( $step['video'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper. ?>
					</div>
				<?php elseif ( $step['image_url'] ) : ?>
					<img class="rawnaq-timeline-thumb" src="<?php echo esc_url( $step['image_url'] ); ?>" alt="<?php echo esc_attr( $step['image_alt'] ); ?>" loading="lazy" />
				<?php endif; ?>
				<?php if ( $step['status'] ) : ?>
					<span class="rawnaq-timeline-status"><?php echo esc_html( $step['status'] ); ?></span>
				<?php endif; ?>
				<?php if ( $step['meta'] && 'date_pill' !== $node_style ) : ?>
					<span class="rawnaq-timeline-meta"><?php echo esc_html( $step['meta'] ); ?></span>
				<?php endif; ?>
				<?php if ( 'icon' !== $node_style && $has_icon ) : ?>
					<?php rawnaq_timeline_print_icon( $step, 'rawnaq-timeline-icon' ); ?>
				<?php endif; ?>
				<?php if ( $step['title'] ) : ?>
					<h4><?php echo esc_html( $step['title'] ); ?></h4>
				<?php endif; ?>
				<?php if ( $step['desc'] ) : ?>
					<p><?php echo nl2br( esc_html( $step['desc'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped first, then line breaks. ?></p>
				<?php endif; ?>
				<?php if ( $step['cta_text'] && $step['cta_url'] ) : ?>
					<?php
					$rel = array_filter( [ $step['cta_external'] ? 'noopener' : '', $step['cta_nofollow'] ? 'nofollow' : '' ] );
					?>
					<a class="rawnaq-timeline-cta" href="<?php echo esc_url( $step['cta_url'] ); ?>"<?php if ( $step['cta_external'] ) : ?> target="_blank"<?php endif; ?><?php if ( $rel ) : ?> rel="<?php echo esc_attr( implode( ' ', $rel ) ); ?>"<?php endif; ?>><?php echo esc_html( $step['cta_text'] ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
	return (string) ob_get_clean();
}

/**
 * The whole timeline: wrapper, lines, items and load-more button.
 *
 * @param array $steps Steps.
 * @param array $args  layout, skin, node_style, line_style, show_numbers, active_glow, card_hover,
 *                     tl_name, sync, mobile, initial_visible, load_chunk, load_more_text,
 *                     ajax (null or offset/query/has_more), style_vars, is_editor.
 * @return string
 */
function rawnaq_timeline_markup( $steps, $args = [] ) {
	$steps = is_array( $steps ) ? array_values( $steps ) : [];
	$args  = array_merge(
		[
			'layout'          => 'alternating',
			'skin'            => 'classic',
			'node_style'      => 'number',
			'line_style'      => 'solid',
			'show_numbers'    => true,
			'active_glow'     => true,
			'card_hover'      => true,
			'tl_name'         => 'rawnaq-tl',
			'sync'            => 'normal',
			'mobile'          => 'vertical',
			'initial_visible' => 0,
			'load_chunk'      => 3,
			'load_more_text'  => '',
			'ajax'            => null,
			'style_vars'      => [],
			'is_editor'       => false,
		],
		$args
	);

	$layout       = rawnaq_timeline_layout( $args['layout'] );
	$node_style   = rawnaq_timeline_node_style( $args['node_style'] );
	$show_numbers = (bool) $args['show_numbers'];
	$numbered     = $show_numbers && 'number' === $node_style;
	$tl_name      = rawnaq_timeline_sanitize_tl_name( $args['tl_name'] );
	$ajax         = is_array( $args['ajax'] ) ? $args['ajax'] : null;
	$initial      = max( 0, (int) $args['initial_visible'] );
	$show_load    = $ajax ? ! empty( $ajax['has_more'] ) : ( $initial > 0 && count( $steps ) > $initial );

	$class = 'rawnaq-timeline-wrapper layout-' . $layout
		. ' skin-' . rawnaq_timeline_skin( $args['skin'] )
		. ' node-' . $node_style
		. ' line-' . rawnaq_timeline_line_style( $args['line_style'] )
		. ( $numbered ? ' show-numbers' : '' )
		. ( $args['active_glow'] ? ' has-node-glow' : '' )
		. ( $args['card_hover'] ? ' has-card-hover' : '' )
		. ( $args['is_editor'] ? ' is-editor' : '' );

	$style = '';
	foreach ( (array) $args['style_vars'] as $prop => $value ) {
		$style .= $prop . ':' . $value . ';';
	}

	$button = trim( (string) $args['load_more_text'] );
	// 'Load more' is the block's saved default: translate it like an empty label.
	if ( '' === $button || 'Load more' === $button ) {
		$button = rawnaq_translate( 'load_more', __( 'Load more', 'rawnaq' ) );
	} else {
		$button = rawnaq_translate( 'load_more', $button );
	}

	ob_start();
	?>
	<div
		class="<?php echo esc_attr( $class ); ?>"
		data-show-numbers="<?php echo $show_numbers ? '1' : '0'; ?>"
		data-tl-name="<?php echo esc_attr( $tl_name ); ?>"
		data-sync="<?php echo esc_attr( rawnaq_timeline_sync_speed( $args['sync'] ) ); ?>"
		data-mobile="<?php echo esc_attr( rawnaq_timeline_mobile_layout( $args['mobile'] ) ); ?>"
		data-initial-visible="<?php echo esc_attr( (string) ( $ajax ? 0 : $initial ) ); ?>"
		data-load-chunk="<?php echo esc_attr( (string) max( 1, min( 20, (int) $args['load_chunk'] ) ) ); ?>"
		<?php if ( $ajax ) : ?>
			data-tl-ajax="1"
			data-tl-offset="<?php echo esc_attr( (string) (int) $ajax['offset'] ); ?>"
			data-tl-query="<?php echo esc_attr( (string) $ajax['query'] ); ?>"
			data-tl-layout="<?php echo esc_attr( $layout ); ?>"
		<?php endif; ?>
		<?php if ( $style ) : ?>style="<?php echo esc_attr( $style ); ?>"<?php endif; ?>
	>
		<?php if ( $args['is_editor'] ) : ?>
			<div class="rawnaq-timeline-engine-badge" aria-hidden="true">
				<?php echo esc_html( rawnaq_translate( 'engine_badge', __( 'Native CSS scroll animations — no motion JS in this browser.', 'rawnaq' ) ) ); ?>
			</div>
		<?php endif; ?>
		<div class="rawnaq-timeline-line-bg" aria-hidden="true"></div>
		<div class="rawnaq-timeline-line-active" aria-hidden="true"></div>
		<div class="rawnaq-timeline-items" role="list">
			<?php echo rawnaq_timeline_render_items_html( $steps, $layout, $show_numbers, 0, $node_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper. ?>
		</div>
		<?php if ( $show_load ) : ?>
			<div class="rawnaq-timeline-load-more">
				<button type="button"><?php echo esc_html( $button ); ?></button>
			</div>
			<div class="rawnaq-timeline-live" role="status" aria-live="polite"></div>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Per-visitor limit for the public load-more endpoint (cached pages cannot carry a nonce).
 *
 * @return bool False when the visitor is over the limit for this minute.
 */
function rawnaq_timeline_rate_limit_ok() {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$limit = (int) apply_filters( 'rawnaq_timeline_rate_limit', 120 );
	$key   = 'rawnaq_tl_rl_' . wp_hash( $ip . '|' . floor( time() / MINUTE_IN_SECONDS ) );
	$hits  = (int) get_transient( $key );
	if ( $limit > 0 && $hits >= $limit ) {
		return false;
	}
	set_transient( $key, $hits + 1, MINUTE_IN_SECONDS );
	return true;
}
