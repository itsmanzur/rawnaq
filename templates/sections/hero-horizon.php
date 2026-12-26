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
<!-- wp:cover {"url":"<?php echo rawnaq_library_image( 'hill' ); ?>","alt":"<?php echo rawnaq_library_json( __( 'White house with small deep windows under a dark blue sky', 'rawnaq' ), 1 ); ?>","minHeight":88,"minHeightUnit":"vh","customGradient":"linear-gradient(180deg,rgba(20,28,26,0.1) 0%,rgba(20,28,26,0.15) 35%,rgba(20,28,26,0.72) 70%,rgba(20,28,26,0.92) 100%)","contentPosition":"bottom center","tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Hero', 'rawnaq' ) ); ?>"},"align":"full","style":{"color":{"text":"#ffffff"},"elements":{"heading":{"color":{"text":"#ffffff"}}},"spacing":{"padding":{"top":"8rem","bottom":"clamp(2.5rem, 5vw, 4.5rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<section class="wp-block-cover alignfull has-custom-content-position is-position-bottom-center has-text-color" style="color:#ffffff;margin-top:0;margin-bottom:0;padding-top:8rem;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(2.5rem, 5vw, 4.5rem);padding-left:clamp(1.25rem, 5vw, 4rem);min-height:88vh"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim wp-block-cover__gradient-background has-background-gradient" style="background:linear-gradient(180deg,rgba(20,28,26,0.1) 0%,rgba(20,28,26,0.15) 35%,rgba(20,28,26,0.72) 70%,rgba(20,28,26,0.92) 100%)"></span><img class="wp-block-cover__image-background" alt="<?php esc_attr_e( 'White house with small deep windows under a dark blue sky', 'rawnaq' ); ?>" src="<?php echo rawnaq_library_image( 'hill' ); ?>" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"verticalAlignment":"bottom","width":"66%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:66%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Architecture studio', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"style":{"typography":{"fontSize":"clamp(2.75rem, 7vw, 6.5rem)","lineHeight":"1","letterSpacing":"-0.02em"}}} -->
<h1 class="wp-block-heading" style="font-size:clamp(2.75rem, 7vw, 6.5rem);letter-spacing:-0.02em;line-height:1"><?php esc_html_e( 'Houses that belong to their ground', 'rawnaq' ); ?></h1>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"34%","style":{"spacing":{"blockGap":"1.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:34%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"1.0625rem","lineHeight":"1.6"}}} -->
<p style="font-size:1.0625rem;line-height:1.6"><?php esc_html_e( 'We design homes and small public buildings that start with the site: its light, its slope and the people who will live there.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"style":{"color":{"background":"#ffffff","text":"#1f2221"}}} -->
<div class="wp-block-button"><a class="wp-block-button__link has-text-color has-background wp-element-button" href="#projects" style="color:#1f2221;background-color:#ffffff"><?php esc_html_e( 'See our projects', 'rawnaq' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#contact"><?php esc_html_e( 'Talk to us', 'rawnaq' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div></section>
<!-- /wp:cover -->
