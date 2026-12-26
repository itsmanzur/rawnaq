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
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'About', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"clamp(4rem, 9vw, 8rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" id="studio" style="margin-top:0;margin-bottom:0;padding-top:clamp(4rem, 9vw, 8rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide"><!-- wp:paragraph {"style":{"typography":{"fontSize":"clamp(1.75rem, 3.8vw, 3.25rem)","lineHeight":"1.2","letterSpacing":"-0.01em"}}} -->
<p style="font-size:clamp(1.75rem, 3.8vw, 3.25rem);letter-spacing:-0.01em;line-height:1.2"><?php esc_html_e( 'We are a small studio. The person who draws your house is the person who picks up the phone, visits the site and argues about door handles.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"58%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:58%"><!-- wp:image {"aspectRatio":"4/3","scale":"cover","sizeSlug":"full","linkDestination":"none","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<figure class="wp-block-image size-full" style="margin-top:0;margin-bottom:0"><img src="<?php echo rawnaq_library_image( 'model' ); ?>" alt="<?php esc_attr_e( 'Site model with the new building in clay among white neighbours', 'rawnaq' ); ?>" style="aspect-ratio:4/3;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"42%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:42%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'How we work', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'We take on a few projects at a time and stay with each one until the keys are handed over. That keeps the drawings and the building the same thing.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Most of our work begins with a walk around the site and a long list of questions. The first sketch comes later than you expect, and changes less than you fear.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#studio"><?php esc_html_e( 'Meet the studio', 'rawnaq' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
