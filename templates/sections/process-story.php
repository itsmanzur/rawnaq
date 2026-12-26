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
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'How it goes', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'From an empty plot to the first evening at home', 'rawnaq' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Four stages. You always know which one you are in, what it costs and what comes next.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:rawnaq/scroll-story {"className":"is-style-quiet","cardStyle":"minimal","accent":"#7b5f4c","chaptersJson":"[{\u0022kicker\u0022:\u0022<?php echo rawnaq_library_json( __( '1 · Listen and measure', 'rawnaq' ), 2 ); ?>\u0022,\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'A plan of how you live', 'rawnaq' ), 2 ); ?>\u0022,\u0022body\u0022:\u0022<?php echo rawnaq_library_json( __( 'We visit the site, measure it and ask about mornings, guests, bicycles and storage. You get two or three layouts to argue with.', 'rawnaq' ), 2 ); ?>\u0022,\u0022image\u0022:\u0022<?php echo rawnaq_library_image( 'plan' ); ?>\u0022,\u0022caption\u0022:\u0022<?php echo rawnaq_library_json( __( 'Layout at 1:100 with furniture', 'rawnaq' ), 2 ); ?>\u0022,\u0022ctaText\u0022:\u0022\u0022,\u0022ctaUrl\u0022:\u0022\u0022},{\u0022kicker\u0022:\u0022<?php echo rawnaq_library_json( __( '2 · Test it in a model', 'rawnaq' ), 2 ); ?>\u0022,\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'See it among its neighbours', 'rawnaq' ), 2 ); ?>\u0022,\u0022body\u0022:\u0022<?php echo rawnaq_library_json( __( 'A model shows in a minute what a drawing hides: height, shadow, and what you see from the kitchen.', 'rawnaq' ), 2 ); ?>\u0022,\u0022image\u0022:\u0022<?php echo rawnaq_library_image( 'model' ); ?>\u0022,\u0022caption\u0022:\u0022<?php echo rawnaq_library_json( __( 'Site model at 1:200', 'rawnaq' ), 2 ); ?>\u0022,\u0022ctaText\u0022:\u0022\u0022,\u0022ctaUrl\u0022:\u0022\u0022},{\u0022kicker\u0022:\u0022<?php echo rawnaq_library_json( __( '3 · Build', 'rawnaq' ), 2 ); ?>\u0022,\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'One set of drawings, one weekly visit', 'rawnaq' ), 2 ); ?>\u0022,\u0022body\u0022:\u0022<?php echo rawnaq_library_json( __( 'The builder prices the same drawings you signed. We are on site every week and you read our notes the same day.', 'rawnaq' ), 2 ); ?>\u0022,\u0022image\u0022:\u0022<?php echo rawnaq_library_image( 'frame' ); ?>\u0022,\u0022caption\u0022:\u0022<?php echo rawnaq_library_json( __( 'Frame going up, week 22', 'rawnaq' ), 2 ); ?>\u0022,\u0022ctaText\u0022:\u0022\u0022,\u0022ctaUrl\u0022:\u0022\u0022},{\u0022kicker\u0022:\u0022<?php echo rawnaq_library_json( __( '4 · Move in', 'rawnaq' ), 2 ); ?>\u0022,\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'And a visit a year later', 'rawnaq' ), 2 ); ?>\u0022,\u0022body\u0022:\u0022<?php echo rawnaq_library_json( __( 'We hand over with a folder that explains the house. After four seasons we come back and fix what the weather found.', 'rawnaq' ), 2 ); ?>\u0022,\u0022image\u0022:\u0022<?php echo rawnaq_library_image( 'hill' ); ?>\u0022,\u0022caption\u0022:\u0022<?php echo rawnaq_library_json( __( 'The first evening', 'rawnaq' ), 2 ); ?>\u0022,\u0022ctaText\u0022:\u0022\u0022,\u0022ctaUrl\u0022:\u0022\u0022}]","align":"wide"} /--></section>
<!-- /wp:group -->
