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
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Services', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"clamp(4rem, 9vw, 8rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" id="services" style="margin-top:0;margin-bottom:0;padding-top:clamp(4rem, 9vw, 8rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"60%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'What we do', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'Three kinds of work, one way of working', 'rawnaq' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Whatever the size, you get the same people and the same care for how a place feels at seven in the morning.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:group {"align":"wide","style":{"spacing":{"blockGap":"1.5rem"}},"layout":{"type":"grid","minimumColumnWidth":"19.5rem"}} -->
<div class="wp-block-group alignwide"><!-- wp:rawnaq/tilt-card {"title":"<?php echo rawnaq_library_json( __( 'Private houses', 'rawnaq' ), 1 ); ?>","desc":"<?php echo rawnaq_library_json( __( 'New homes, courtyards and extensions for people who plan to stay.', 'rawnaq' ), 1 ); ?>","icon":"","imageUrl":"<?php echo rawnaq_library_image( 'court' ); ?>","badge":"<?php echo rawnaq_library_json( __( 'Homes', 'rawnaq' ), 1 ); ?>","ctaText":"<?php echo rawnaq_library_json( __( 'Read more', 'rawnaq' ), 1 ); ?>","ctaLink":"#contact","maxTilt":6,"overlay":0.95,"glare":0.15,"hoverScale":1.01,"radius":4,"height":480,"cardBg":"#1f2221","badgeBg":"#ffffff","badgeColor":"#1f2221","titleColor":"#ffffff","descColor":"#ffffff","btnBg":"#7b5f4c","enableSpotlight":false} /-->

<!-- wp:rawnaq/tilt-card {"title":"<?php echo rawnaq_library_json( __( 'Rooms and fit-outs', 'rawnaq' ), 1 ); ?>","desc":"<?php echo rawnaq_library_json( __( 'Flats, offices and shops, down to the last shelf and switch.', 'rawnaq' ), 1 ); ?>","icon":"","imageUrl":"<?php echo rawnaq_library_image( 'interior' ); ?>","badge":"<?php echo rawnaq_library_json( __( 'Interiors', 'rawnaq' ), 1 ); ?>","ctaText":"<?php echo rawnaq_library_json( __( 'Read more', 'rawnaq' ), 1 ); ?>","ctaLink":"#contact","maxTilt":6,"overlay":0.95,"glare":0.15,"hoverScale":1.01,"radius":4,"height":480,"cardBg":"#1f2221","badgeBg":"#ffffff","badgeColor":"#1f2221","titleColor":"#ffffff","descColor":"#ffffff","btnBg":"#7b5f4c","enableSpotlight":false} /-->

<!-- wp:rawnaq/tilt-card {"title":"<?php echo rawnaq_library_json( __( 'Small public buildings', 'rawnaq' ), 1 ); ?>","desc":"<?php echo rawnaq_library_json( __( 'Libraries, schools and clinics that are easy to find your way in.', 'rawnaq' ), 1 ); ?>","icon":"","imageUrl":"<?php echo rawnaq_library_image( 'library' ); ?>","badge":"<?php echo rawnaq_library_json( __( 'Public', 'rawnaq' ), 1 ); ?>","ctaText":"<?php echo rawnaq_library_json( __( 'Read more', 'rawnaq' ), 1 ); ?>","ctaLink":"#contact","maxTilt":6,"overlay":0.95,"glare":0.15,"hoverScale":1.01,"radius":4,"height":480,"cardBg":"#1f2221","badgeBg":"#ffffff","badgeColor":"#1f2221","titleColor":"#ffffff","descColor":"#ffffff","btnBg":"#7b5f4c","enableSpotlight":false} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
