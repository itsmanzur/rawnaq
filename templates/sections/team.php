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
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Team', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"clamp(4rem, 9vw, 8rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:clamp(4rem, 9vw, 8rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"42%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:42%"><!-- wp:image {"aspectRatio":"4/5","scale":"cover","sizeSlug":"full","linkDestination":"none","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<figure class="wp-block-image size-full" style="margin-top:0;margin-bottom:0"><img src="<?php echo rawnaq_library_image( 'interior' ); ?>" alt="<?php esc_attr_e( 'Room with arched windows, armchairs and low tables', 'rawnaq' ); ?>" style="aspect-ratio:4/5;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"58%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:58%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'People', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'Small on purpose', 'rawnaq' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Six people, one long table. Replace the names below with your own.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:group {"style":{"spacing":{"blockGap":"0 2rem","margin":{"top":"1.5rem"}}},"layout":{"type":"grid","minimumColumnWidth":"14rem"}} -->
<div class="wp-block-group" style="margin-top:1.5rem"><!-- wp:group {"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"blockGap":"0.375rem","padding":{"top":"1.25rem","bottom":"1.25rem"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;padding-top:1.25rem;padding-bottom:1.25rem"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Name Surname', 'rawnaq' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Principal architect', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Leads design from first visit to handover', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"blockGap":"0.375rem","padding":{"top":"1.25rem","bottom":"1.25rem"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;padding-top:1.25rem;padding-bottom:1.25rem"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Name Surname', 'rawnaq' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Project architect', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Permits, details and the weekly site visit', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"blockGap":"0.375rem","padding":{"top":"1.25rem","bottom":"1.25rem"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;padding-top:1.25rem;padding-bottom:1.25rem"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Name Surname', 'rawnaq' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Interior designer', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Materials, joinery and light', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"blockGap":"0.375rem","padding":{"top":"1.25rem","bottom":"1.25rem"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;padding-top:1.25rem;padding-bottom:1.25rem"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Name Surname', 'rawnaq' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Site supervisor', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Quality, schedule and builders', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
