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
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Process', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"clamp(4rem, 9vw, 8rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" id="process" style="margin-top:0;margin-bottom:0;padding-top:clamp(4rem, 9vw, 8rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"60%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Timeline', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'Your project, month by month', 'rawnaq' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'An example for a family house. Yours gets its own dates in the first meeting.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:rawnaq/scroll-timeline {"stepsJson":"[{\u0022meta\u0022:\u0022<?php echo rawnaq_library_json( __( 'Month 1', 'rawnaq' ), 2 ); ?>\u0022,\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Site and brief', 'rawnaq' ), 2 ); ?>\u0022,\u0022desc\u0022:\u0022<?php echo rawnaq_library_json( __( 'We measure the plot, check the rules and write down what the house has to do.', 'rawnaq' ), 2 ); ?>\u0022,\u0022icon\u0022:\u0022\u0022,\u0022imageUrl\u0022:\u0022\u0022,\u0022imageId\u0022:0,\u0022video\u0022:\u0022\u0022,\u0022ctaText\u0022:\u0022\u0022,\u0022ctaLink\u0022:\u0022\u0022},{\u0022meta\u0022:\u0022<?php echo rawnaq_library_json( __( 'Months 2–4', 'rawnaq' ), 2 ); ?>\u0022,\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Design', 'rawnaq' ), 2 ); ?>\u0022,\u0022desc\u0022:\u0022<?php echo rawnaq_library_json( __( 'Sketches, a model and two rounds of changes. You sign one drawing.', 'rawnaq' ), 2 ); ?>\u0022,\u0022icon\u0022:\u0022\u0022,\u0022imageUrl\u0022:\u0022\u0022,\u0022imageId\u0022:0,\u0022video\u0022:\u0022\u0022,\u0022ctaText\u0022:\u0022\u0022,\u0022ctaLink\u0022:\u0022\u0022},{\u0022meta\u0022:\u0022<?php echo rawnaq_library_json( __( 'Months 5–7', 'rawnaq' ), 2 ); ?>\u0022,\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Permits and prices', 'rawnaq' ), 2 ); ?>\u0022,\u0022desc\u0022:\u0022<?php echo rawnaq_library_json( __( 'We file the papers and compare three builders on the same list.', 'rawnaq' ), 2 ); ?>\u0022,\u0022icon\u0022:\u0022\u0022,\u0022imageUrl\u0022:\u0022\u0022,\u0022imageId\u0022:0,\u0022video\u0022:\u0022\u0022,\u0022ctaText\u0022:\u0022\u0022,\u0022ctaLink\u0022:\u0022\u0022},{\u0022meta\u0022:\u0022<?php echo rawnaq_library_json( __( 'Months 8–18', 'rawnaq' ), 2 ); ?>\u0022,\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Construction', 'rawnaq' ), 2 ); ?>\u0022,\u0022desc\u0022:\u0022<?php echo rawnaq_library_json( __( 'Weekly visits, photos and notes. Changes are priced before they are built.', 'rawnaq' ), 2 ); ?>\u0022,\u0022icon\u0022:\u0022\u0022,\u0022imageUrl\u0022:\u0022\u0022,\u0022imageId\u0022:0,\u0022video\u0022:\u0022\u0022,\u0022ctaText\u0022:\u0022\u0022,\u0022ctaLink\u0022:\u0022\u0022},{\u0022meta\u0022:\u0022<?php echo rawnaq_library_json( __( 'Month 19', 'rawnaq' ), 2 ); ?>\u0022,\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Handover', 'rawnaq' ), 2 ); ?>\u0022,\u0022desc\u0022:\u0022<?php echo rawnaq_library_json( __( 'A walk through every room with a list, then the keys.', 'rawnaq' ), 2 ); ?>\u0022,\u0022icon\u0022:\u0022\u0022,\u0022imageUrl\u0022:\u0022\u0022,\u0022imageId\u0022:0,\u0022video\u0022:\u0022\u0022,\u0022ctaText\u0022:\u0022\u0022,\u0022ctaLink\u0022:\u0022\u0022}]","lineActive":"#a5573a","bulletActive":"#a5573a","metaColor":"#a5573a","titleColor":"#24312e","ctaColor":"#a5573a","cardRadius":4,"activeNodeGlow":false,"cardHoverTilt":false,"align":"wide"} /--></section>
<!-- /wp:group -->
