<?php
/**
 * Template library page. Registered in templates/library.php.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- both helpers escape.
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Process', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"clamp(3rem, 7vw, 6rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:clamp(3rem, 7vw, 6rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"62%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:62%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Process', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"style":{"typography":{"fontSize":"clamp(2.5rem, 6vw, 5.5rem)","lineHeight":"1.04","letterSpacing":"-0.02em"}}} -->
<h1 class="wp-block-heading" style="font-size:clamp(2.5rem, 6vw, 5.5rem);letter-spacing:-0.02em;line-height:1.04"><?php esc_html_e( 'You always know what happens next', 'rawnaq' ); ?></h1>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"38%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.25rem)","lineHeight":"1.6"}}} -->
<p style="font-size:clamp(1.0625rem, 1.3vw, 1.25rem);line-height:1.6"><?php esc_html_e( 'Building takes a long time, and most worry comes from not knowing. So we write down every step, who does it and what it costs.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide"><!-- wp:image {"aspectRatio":"16/9","scale":"cover","sizeSlug":"full","linkDestination":"none","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<figure class="wp-block-image size-full" style="margin-top:0;margin-bottom:0"><img src="<?php echo rawnaq_library_image( 'frame' ); ?>" alt="<?php esc_attr_e( 'Concrete frame with two cranes and stacks of material on site', 'rawnaq' ); ?>" style="aspect-ratio:16/9;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<?php require RAWNAQ_PATH . 'templates/sections/process-timeline.php'; ?>

<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Who does what', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:0;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"60%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Who does what', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'Your part takes about an hour a week', 'rawnaq' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'We prepare, you decide. These are the decisions only you can make.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:group {"align":"wide","style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide"><!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"24%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:24%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Brief', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'We ask, measure and write it down.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'You tell us how you live and what you can spend.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"24%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:24%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Design', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'We draw two directions and build a model of each.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'You choose one, and say what still bothers you.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"24%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:24%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Prices', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'We compare three builders on the same list.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'You pick the one you trust.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"24%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:24%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Construction', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'We visit every week and send you notes.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'You approve changes before they are built.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"24%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:24%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Handover', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'We walk through every room with a list.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'You get the keys and a folder that explains the house.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<?php require RAWNAQ_PATH . 'templates/sections/faq.php'; ?>

<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Next page', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:0;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:group {"align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem"},"blockGap":"0.5rem"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;padding-top:1.5rem"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Next', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2.25rem, 6vw, 5rem)","lineHeight":"1.1","letterSpacing":"-0.02em"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2.25rem, 6vw, 5rem);letter-spacing:-0.02em;line-height:1.1"><a href="#contact"><?php esc_html_e( 'Start with a visit', 'rawnaq' ); ?></a></h2>
<!-- /wp:heading --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
