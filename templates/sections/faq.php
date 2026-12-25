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
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Questions', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"clamp(4rem, 9vw, 8rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:clamp(4rem, 9vw, 8rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"38%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Questions', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'What people ask first', 'rawnaq' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Something else on your mind? Write to us, we answer in plain words.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"62%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:62%"><!-- wp:group {"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:details {"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem"},"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.1875rem)"}}} -->
<details class="wp-block-details" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.25rem;padding-bottom:1.25rem;font-size:clamp(1.0625rem, 1.3vw, 1.1875rem)"><summary><?php esc_html_e( 'What does an architect cost?', 'rawnaq' ); ?></summary><!-- wp:paragraph {"style":{"typography":{"fontSize":"1rem","lineHeight":"1.6"}}} -->
<p style="font-size:1rem;line-height:1.6"><?php esc_html_e( 'It depends on the size and on how much of the path you want us to take. After the first visit you get a fixed price for each stage, so you can stop after any of them.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<!-- wp:details {"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem"},"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.1875rem)"}}} -->
<details class="wp-block-details" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.25rem;padding-bottom:1.25rem;font-size:clamp(1.0625rem, 1.3vw, 1.1875rem)"><summary><?php esc_html_e( 'Can you work with my builder?', 'rawnaq' ); ?></summary><!-- wp:paragraph {"style":{"typography":{"fontSize":"1rem","lineHeight":"1.6"}}} -->
<p style="font-size:1rem;line-height:1.6"><?php esc_html_e( 'Yes. We share the drawings early and price the work together. If you have no builder yet, we ask three for a price on the same list.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<!-- wp:details {"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem"},"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.1875rem)"}}} -->
<details class="wp-block-details" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.25rem;padding-bottom:1.25rem;font-size:clamp(1.0625rem, 1.3vw, 1.1875rem)"><summary><?php esc_html_e( 'How long does a house take?', 'rawnaq' ); ?></summary><!-- wp:paragraph {"style":{"typography":{"fontSize":"1rem","lineHeight":"1.6"}}} -->
<p style="font-size:1rem;line-height:1.6"><?php esc_html_e( 'Around a year and a half for most homes: a third for drawings and permits, the rest on site.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<!-- wp:details {"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem"},"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.1875rem)"}}} -->
<details class="wp-block-details" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.25rem;padding-bottom:1.25rem;font-size:clamp(1.0625rem, 1.3vw, 1.1875rem)"><summary><?php esc_html_e( 'Do you take small projects?', 'rawnaq' ); ?></summary><!-- wp:paragraph {"style":{"typography":{"fontSize":"1rem","lineHeight":"1.6"}}} -->
<p style="font-size:1rem;line-height:1.6"><?php esc_html_e( 'Yes, if we can do them properly. A good kitchen needs the same questions as a house.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->

<!-- wp:details {"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem"},"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.1875rem)"}}} -->
<details class="wp-block-details" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.25rem;padding-bottom:1.25rem;font-size:clamp(1.0625rem, 1.3vw, 1.1875rem)"><summary><?php esc_html_e( 'What should I bring to the first meeting?', 'rawnaq' ); ?></summary><!-- wp:paragraph {"style":{"typography":{"fontSize":"1rem","lineHeight":"1.6"}}} -->
<p style="font-size:1rem;line-height:1.6"><?php esc_html_e( 'The plot plan if you have it, a rough budget, and a list of what annoys you about where you live now.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
