<?php
/**
 * Before/After slider: two pictures of the same place, compared with a handle.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shapes of the frame, by their CSS aspect ratio.
 *
 * @return array<string, string>
 */
function rawnaq_ba_ratios() {
	return [
		'16/9' => __( 'Wide (16:9)', 'rawnaq' ),
		'3/2'  => __( 'Photo (3:2)', 'rawnaq' ),
		'4/3'  => __( 'Classic (4:3)', 'rawnaq' ),
		'1/1'  => __( 'Square', 'rawnaq' ),
		'3/4'  => __( 'Portrait (3:4)', 'rawnaq' ),
		'auto' => __( 'As the pictures are', 'rawnaq' ),
	];
}

/**
 * Pictures shown until someone chooses their own.
 *
 * @return array{before: string, after: string}
 */
function rawnaq_ba_samples() {
	return [
		'before' => RAWNAQ_URL . 'assets/img/library/sketch.webp',
		'after'  => RAWNAQ_URL . 'assets/img/library/pavilion.webp',
	];
}

/**
 * Clean the settings of a slider.
 *
 * @param array $raw Settings from a block, widget or module.
 * @return array
 */
function rawnaq_ba_cfg_sanitize( array $raw ) {
	$position = isset( $raw['position'] ) && is_numeric( $raw['position'] ) ? (float) $raw['position'] : 50;
	$ratio    = (string) ( $raw['ratio'] ?? '3/2' );

	return [
		'beforeUrl'   => esc_url_raw( (string) ( $raw['beforeUrl'] ?? '' ) ),
		'beforeId'    => absint( $raw['beforeId'] ?? 0 ),
		'beforeAlt'   => sanitize_text_field( (string) ( $raw['beforeAlt'] ?? '' ) ),
		'beforeLabel' => sanitize_text_field( (string) ( $raw['beforeLabel'] ?? __( 'Before', 'rawnaq' ) ) ),
		'afterUrl'    => esc_url_raw( (string) ( $raw['afterUrl'] ?? '' ) ),
		'afterId'     => absint( $raw['afterId'] ?? 0 ),
		'afterAlt'    => sanitize_text_field( (string) ( $raw['afterAlt'] ?? '' ) ),
		'afterLabel'  => sanitize_text_field( (string) ( $raw['afterLabel'] ?? __( 'After', 'rawnaq' ) ) ),
		'caption'     => sanitize_text_field( (string) ( $raw['caption'] ?? '' ) ),
		'orientation' => 'vertical' === ( $raw['orientation'] ?? '' ) ? 'vertical' : 'horizontal',
		'ratio'       => isset( rawnaq_ba_ratios()[ $ratio ] ) ? $ratio : '3/2',
		'position'    => max( 0, min( 100, $position ) ),
		'showLabels'  => ! empty( $raw['showLabels'] ),
		'followMouse' => ! empty( $raw['followMouse'] ),
	];
}

/**
 * One picture, with its smaller sizes when it is in the media library.
 *
 * @param int    $id    Attachment.
 * @param string $url   Address of the picture.
 * @param string $alt   Alternative text.
 * @param string $class Class.
 * @return string
 */
function rawnaq_ba_image( $id, $url, $alt, $class ) {
	$attributes = [
		'class'     => $class,
		'alt'       => $alt,
		'loading'   => 'lazy',
		'decoding'  => 'async',
		'draggable' => 'false',
	];
	if ( $id && wp_attachment_is_image( $id ) ) {
		if ( '' === $alt ) {
			unset( $attributes['alt'] ); // WordPress takes it from the media library.
		}
		return wp_get_attachment_image( $id, 'large', false, $attributes );
	}
	$html = '<img src="' . esc_url( $url ) . '"';
	foreach ( $attributes as $name => $value ) {
		$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
	}
	return $html . ' />';
}

/**
 * Markup of a slider. Empty without two pictures.
 *
 * @param array $cfg Settings from rawnaq_ba_cfg_sanitize().
 * @return string
 */
function rawnaq_ba_markup( array $cfg ) {
	if ( '' === $cfg['beforeUrl'] || '' === $cfg['afterUrl'] ) {
		return '';
	}
	$vertical = 'vertical' === $cfg['orientation'];
	$name     = trim( $cfg['beforeLabel'] . ' / ' . $cfg['afterLabel'], ' /' );
	$style    = '--ba-pos:' . round( $cfg['position'], 1 ) . '%;';
	if ( 'auto' !== $cfg['ratio'] ) {
		$style .= '--ba-ratio:' . $cfg['ratio'] . ';';
	}

	ob_start();
	?>
	<figure class="rawnaq-ba<?php echo $vertical ? ' is-vertical' : ''; ?><?php echo 'auto' === $cfg['ratio'] ? ' is-natural' : ''; ?>" data-rawnaq-ba<?php echo $cfg['followMouse'] ? ' data-follow' : ''; ?> style="<?php echo esc_attr( $style ); ?>">
		<div class="rawnaq-ba-stage">
			<?php
			echo rawnaq_ba_image( $cfg['beforeId'], $cfg['beforeUrl'], $cfg['beforeAlt'], 'rawnaq-ba-img rawnaq-ba-before' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
			echo rawnaq_ba_image( $cfg['afterId'], $cfg['afterUrl'], $cfg['afterAlt'], 'rawnaq-ba-img rawnaq-ba-after' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
			?>
			<?php if ( $cfg['showLabels'] && '' !== $cfg['beforeLabel'] ) : ?>
				<span class="rawnaq-ba-label is-before"><?php echo esc_html( $cfg['beforeLabel'] ); ?></span>
			<?php endif; ?>
			<?php if ( $cfg['showLabels'] && '' !== $cfg['afterLabel'] ) : ?>
				<span class="rawnaq-ba-label is-after"><?php echo esc_html( $cfg['afterLabel'] ); ?></span>
			<?php endif; ?>
			<div class="rawnaq-ba-handle" role="slider" tabindex="0" aria-orientation="<?php echo $vertical ? 'vertical' : 'horizontal'; ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) round( $cfg['position'] ) ); ?>" aria-label="<?php echo esc_attr( '' !== $name ? $name : __( 'Compare the pictures', 'rawnaq' ) ); ?>">
				<span class="rawnaq-ba-knob" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5"/></svg></span>
			</div>
		</div>
		<?php if ( '' !== $cfg['caption'] ) : ?>
			<figcaption class="rawnaq-ba-caption"><?php echo esc_html( $cfg['caption'] ); ?></figcaption>
		<?php endif; ?>
	</figure>
	<?php
	return (string) ob_get_clean();
}
