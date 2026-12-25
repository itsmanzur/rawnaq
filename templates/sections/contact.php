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
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Contact', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"clamp(4rem, 9vw, 8rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" id="contact" style="margin-top:0;margin-bottom:0;padding-top:clamp(4rem, 9vw, 8rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"42%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:42%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Contact', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'Tell us about the place', 'rawnaq' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'A few lines are enough. Tell us where it is, what you hope to do there and when you would like to start.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:group {"style":{"spacing":{"blockGap":"0","margin":{"top":"1.5rem"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group" style="margin-top:1.5rem"><!-- wp:columns {"isStackedOnMobile":false,"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"0.875rem","bottom":"0.875rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"left":"1rem"}}}} -->
<div class="wp-block-columns is-not-stacked-on-mobile" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:0.875rem;padding-bottom:0.875rem"><!-- wp:column {"width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Email', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"60%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'hello@example.com', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"isStackedOnMobile":false,"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"0.875rem","bottom":"0.875rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"left":"1rem"}}}} -->
<div class="wp-block-columns is-not-stacked-on-mobile" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:0.875rem;padding-bottom:0.875rem"><!-- wp:column {"width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Phone', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"60%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( '+00 000 000 000', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"isStackedOnMobile":false,"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"0.875rem","bottom":"0.875rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"left":"1rem"}}}} -->
<div class="wp-block-columns is-not-stacked-on-mobile" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:0.875rem;padding-bottom:0.875rem"><!-- wp:column {"width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Studio', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"60%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Street and number, city', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"isStackedOnMobile":false,"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"0.875rem","bottom":"0.875rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"left":"1rem"}}}} -->
<div class="wp-block-columns is-not-stacked-on-mobile" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:0.875rem;padding-bottom:0.875rem"><!-- wp:column {"width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Open', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"60%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Monday to Friday, 9 to 17', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"58%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:58%"><!-- wp:rawnaq/smart-form {"fieldsJson":"[{\u0022id\u0022:\u0022name\u0022,\u0022type\u0022:\u0022text\u0022,\u0022label\u0022:\u0022<?php echo rawnaq_library_json( __( 'Your name', 'rawnaq' ), 2 ); ?>\u0022,\u0022placeholder\u0022:\u0022\u0022,\u0022required\u0022:true,\u0022options\u0022:\u0022\u0022,\u0022width\u0022:\u002250\u0022,\u0022step\u0022:1},{\u0022id\u0022:\u0022email\u0022,\u0022type\u0022:\u0022email\u0022,\u0022label\u0022:\u0022<?php echo rawnaq_library_json( __( 'Email', 'rawnaq' ), 2 ); ?>\u0022,\u0022placeholder\u0022:\u0022\u0022,\u0022required\u0022:true,\u0022options\u0022:\u0022\u0022,\u0022width\u0022:\u002250\u0022,\u0022step\u0022:1},{\u0022id\u0022:\u0022type\u0022,\u0022type\u0022:\u0022select\u0022,\u0022label\u0022:\u0022<?php echo rawnaq_library_json( __( 'What is it about?', 'rawnaq' ), 2 ); ?>\u0022,\u0022placeholder\u0022:\u0022\u0022,\u0022required\u0022:false,\u0022options\u0022:\u0022<?php echo rawnaq_library_json( __( 'A new house', 'rawnaq' ), 2 ); ?>\\n<?php echo rawnaq_library_json( __( 'An extension', 'rawnaq' ), 2 ); ?>\\n<?php echo rawnaq_library_json( __( 'An interior', 'rawnaq' ), 2 ); ?>\\n<?php echo rawnaq_library_json( __( 'A public building', 'rawnaq' ), 2 ); ?>\\n<?php echo rawnaq_library_json( __( 'Something else', 'rawnaq' ), 2 ); ?>\u0022,\u0022width\u0022:\u002250\u0022,\u0022step\u0022:1},{\u0022id\u0022:\u0022place\u0022,\u0022type\u0022:\u0022text\u0022,\u0022label\u0022:\u0022<?php echo rawnaq_library_json( __( 'Where is it?', 'rawnaq' ), 2 ); ?>\u0022,\u0022placeholder\u0022:\u0022\u0022,\u0022required\u0022:false,\u0022options\u0022:\u0022\u0022,\u0022width\u0022:\u002250\u0022,\u0022step\u0022:1},{\u0022id\u0022:\u0022message\u0022,\u0022type\u0022:\u0022textarea\u0022,\u0022label\u0022:\u0022<?php echo rawnaq_library_json( __( 'What do you have in mind?', 'rawnaq' ), 2 ); ?>\u0022,\u0022placeholder\u0022:\u0022\u0022,\u0022required\u0022:true,\u0022options\u0022:\u0022\u0022,\u0022width\u0022:\u0022100\u0022,\u0022step\u0022:1}]","deliveryWhatsapp":false,"submitLabel":"<?php echo rawnaq_library_json( __( 'Send', 'rawnaq' ), 1 ); ?>","successMessage":"<?php echo rawnaq_library_json( __( 'Thank you. We have your message.', 'rawnaq' ), 1 ); ?>","accent":"#a5573a","accentDeep":"#7d3f29","buttonText":"#ffffff","radius":"4px"} /--></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
