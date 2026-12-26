<?php
/**
 * Template library section. Registered in templates/library.php.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- both helpers escape.
?>
<!-- wp:cover {"url":"<?php echo rawnaq_library_image( 'pavilion' ); ?>","alt":"<?php echo rawnaq_library_json( __( 'Round hall clad in curved metal panels, seen from below', 'rawnaq' ), 1 ); ?>","dimRatio":60,"customOverlayColor":"#1f2221","minHeight":70,"minHeightUnit":"vh","tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Call to action', 'rawnaq' ) ); ?>"},"align":"full","style":{"color":{"text":"#ffffff"},"elements":{"heading":{"color":{"text":"#ffffff"}}},"spacing":{"padding":{"top":"clamp(4rem, 9vw, 8rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<section class="wp-block-cover alignfull has-text-color" style="color:#ffffff;margin-top:0;margin-bottom:0;padding-top:clamp(4rem, 9vw, 8rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem);min-height:70vh"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-60 has-background-dim" style="background-color:#1f2221"></span><img class="wp-block-cover__image-background" alt="<?php esc_attr_e( 'Round hall clad in curved metal panels, seen from below', 'rawnaq' ); ?>" src="<?php echo rawnaq_library_image( 'pavilion' ); ?>" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:heading {"textAlign":"center","style":{"typography":{"fontSize":"clamp(2.25rem, 5.4vw, 4.75rem)","lineHeight":"1.05","letterSpacing":"-0.02em"}}} -->
<h2 class="wp-block-heading has-text-align-center" style="font-size:clamp(2.25rem, 5.4vw, 4.75rem);letter-spacing:-0.02em;line-height:1.05"><?php esc_html_e( 'Have a plot, an old house or only an idea?', 'rawnaq' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"clamp(1.0625rem, 1.4vw, 1.25rem)","lineHeight":"1.6"}}} -->
<p class="has-text-align-center" style="font-size:clamp(1.0625rem, 1.4vw, 1.25rem);line-height:1.6"><?php esc_html_e( 'The first conversation is free and takes about half an hour.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"margin":{"top":"2rem"}}}} -->
<div class="wp-block-buttons" style="margin-top:2rem"><!-- wp:button {"style":{"color":{"background":"#ffffff","text":"#1f2221"}}} -->
<div class="wp-block-button"><a class="wp-block-button__link has-text-color has-background wp-element-button" href="#contact" style="color:#1f2221;background-color:#ffffff"><?php esc_html_e( 'Tell us about it', 'rawnaq' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></section>
<!-- /wp:cover -->
