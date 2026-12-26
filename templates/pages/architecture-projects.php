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
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Projects', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"clamp(3rem, 7vw, 6rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:clamp(3rem, 7vw, 6rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"62%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:62%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Projects', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"style":{"typography":{"fontSize":"clamp(2.5rem, 6vw, 5.5rem)","lineHeight":"1.04","letterSpacing":"-0.02em"}}} -->
<h1 class="wp-block-heading" style="font-size:clamp(2.5rem, 6vw, 5.5rem);letter-spacing:-0.02em;line-height:1.04"><?php esc_html_e( 'Buildings, and what each one taught us', 'rawnaq' ); ?></h1>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"38%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.25rem)","lineHeight":"1.6"}}} -->
<p style="font-size:clamp(1.0625rem, 1.3vw, 1.25rem);line-height:1.6"><?php esc_html_e( 'Homes, schools and small public places. Filter by the kind of work, and open a project to read the short version.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:rawnaq/case-study-grid {"className":"is-style-quiet","projectsJson":"[{\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Ridge House', 'rawnaq' ), 2 ); ?>\u0022,\u0022image\u0022:\u0022<?php echo rawnaq_library_image( 'hill' ); ?>\u0022,\u0022gallery\u0022:[],\u0022sector\u0022:\u0022<?php echo rawnaq_library_json( __( 'Homes', 'rawnaq' ), 2 ); ?>\u0022,\u0022size\u0022:\u0022<?php echo rawnaq_library_json( __( '420 m²', 'rawnaq' ), 2 ); ?>\u0022,\u0022budget\u0022:\u0022\u0022,\u0022year\u0022:\u00222025\u0022,\u0022client\u0022:\u0022\u0022,\u0022services\u0022:\u0022<?php echo rawnaq_library_json( __( 'Architecture, Interiors', 'rawnaq' ), 2 ); ?>\u0022,\u0022excerpt\u0022:\u0022<?php echo rawnaq_library_json( __( 'A white house at the top of the ridge, with few windows and thick walls.', 'rawnaq' ), 2 ); ?>\u0022,\u0022detail\u0022:\u0022<?php echo rawnaq_library_json( __( 'Each window frames one thing: the valley, the old oak, the road home. The terrace catches the evening sun.', 'rawnaq' ), 2 ); ?>\u0022,\u0022link\u0022:\u0022\u0022,\u0022featured\u0022:true,\u0022col\u0022:2,\u0022row\u0022:2},{\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Courtyard School', 'rawnaq' ), 2 ); ?>\u0022,\u0022image\u0022:\u0022<?php echo rawnaq_library_image( 'court' ); ?>\u0022,\u0022gallery\u0022:[],\u0022sector\u0022:\u0022<?php echo rawnaq_library_json( __( 'Education', 'rawnaq' ), 2 ); ?>\u0022,\u0022size\u0022:\u0022<?php echo rawnaq_library_json( __( '1,850 m²', 'rawnaq' ), 2 ); ?>\u0022,\u0022budget\u0022:\u0022\u0022,\u0022year\u0022:\u00222024\u0022,\u0022client\u0022:\u0022\u0022,\u0022services\u0022:\u0022<?php echo rawnaq_library_json( __( 'Architecture', 'rawnaq' ), 2 ); ?>\u0022,\u0022excerpt\u0022:\u0022<?php echo rawnaq_library_json( __( 'Six classrooms around a yard with one tree in the middle.', 'rawnaq' ), 2 ); ?>\u0022,\u0022detail\u0022:\u0022<?php echo rawnaq_library_json( __( 'Deep arches keep the sun off the glass, so the classrooms stay cool until the afternoon.', 'rawnaq' ), 2 ); ?>\u0022,\u0022link\u0022:\u0022\u0022,\u0022featured\u0022:false,\u0022col\u0022:1,\u0022row\u0022:1},{\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Fin Library', 'rawnaq' ), 2 ); ?>\u0022,\u0022image\u0022:\u0022<?php echo rawnaq_library_image( 'library' ); ?>\u0022,\u0022gallery\u0022:[],\u0022sector\u0022:\u0022<?php echo rawnaq_library_json( __( 'Public', 'rawnaq' ), 2 ); ?>\u0022,\u0022size\u0022:\u0022<?php echo rawnaq_library_json( __( '3,200 m²', 'rawnaq' ), 2 ); ?>\u0022,\u0022budget\u0022:\u0022\u0022,\u0022year\u0022:\u00222024\u0022,\u0022client\u0022:\u0022\u0022,\u0022services\u0022:\u0022<?php echo rawnaq_library_json( __( 'Architecture, Site supervision', 'rawnaq' ), 2 ); ?>\u0022,\u0022excerpt\u0022:\u0022<?php echo rawnaq_library_json( __( 'A reading room that glows behind timber fins.', 'rawnaq' ), 2 ); ?>\u0022,\u0022detail\u0022:\u0022<?php echo rawnaq_library_json( __( 'The fins turn with the sun path: open to the north, closed to the west.', 'rawnaq' ), 2 ); ?>\u0022,\u0022link\u0022:\u0022#project\u0022,\u0022featured\u0022:false,\u0022col\u0022:1,\u0022row\u0022:1},{\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Garden Tower', 'rawnaq' ), 2 ); ?>\u0022,\u0022image\u0022:\u0022<?php echo rawnaq_library_image( 'tower' ); ?>\u0022,\u0022gallery\u0022:[],\u0022sector\u0022:\u0022<?php echo rawnaq_library_json( __( 'Housing', 'rawnaq' ), 2 ); ?>\u0022,\u0022size\u0022:\u0022<?php echo rawnaq_library_json( __( '9,600 m²', 'rawnaq' ), 2 ); ?>\u0022,\u0022budget\u0022:\u0022\u0022,\u0022year\u0022:\u00222023\u0022,\u0022client\u0022:\u0022\u0022,\u0022services\u0022:\u0022<?php echo rawnaq_library_json( __( 'Architecture', 'rawnaq' ), 2 ); ?>\u0022,\u0022excerpt\u0022:\u0022<?php echo rawnaq_library_json( __( 'Thirty flats, each with a balcony deep enough for a table.', 'rawnaq' ), 2 ); ?>\u0022,\u0022detail\u0022:\u0022<?php echo rawnaq_library_json( __( 'The balconies face the trees. By the third year, the lower four floors were in their shade.', 'rawnaq' ), 2 ); ?>\u0022,\u0022link\u0022:\u0022\u0022,\u0022featured\u0022:false,\u0022col\u0022:1,\u0022row\u0022:1},{\u0022title\u0022:\u0022<?php echo rawnaq_library_json( __( 'Drum Hall', 'rawnaq' ), 2 ); ?>\u0022,\u0022image\u0022:\u0022<?php echo rawnaq_library_image( 'pavilion' ); ?>\u0022,\u0022gallery\u0022:[],\u0022sector\u0022:\u0022<?php echo rawnaq_library_json( __( 'Culture', 'rawnaq' ), 2 ); ?>\u0022,\u0022size\u0022:\u0022<?php echo rawnaq_library_json( __( '640 m²', 'rawnaq' ), 2 ); ?>\u0022,\u0022budget\u0022:\u0022\u0022,\u0022year\u0022:\u00222023\u0022,\u0022client\u0022:\u0022\u0022,\u0022services\u0022:\u0022<?php echo rawnaq_library_json( __( 'Architecture, Interiors', 'rawnaq' ), 2 ); ?>\u0022,\u0022excerpt\u0022:\u0022<?php echo rawnaq_library_json( __( 'Two round halls for music, wrapped in curved metal panels.', 'rawnaq' ), 2 ); ?>\u0022,\u0022detail\u0022:\u0022<?php echo rawnaq_library_json( __( 'The walls lean outwards, so the sound stays warm and the entrance stays dry.', 'rawnaq' ), 2 ); ?>\u0022,\u0022link\u0022:\u0022\u0022,\u0022featured\u0022:false,\u0022col\u0022:1,\u0022row\u0022:1}]","filterYear":false,"filterService":false,"accent":"#7b5f4c","radius":4,"align":"wide"} /--></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Featured project', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:0;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"58%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:58%"><!-- wp:image {"aspectRatio":"4/3","scale":"cover","sizeSlug":"full","linkDestination":"none","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<figure class="wp-block-image size-full" style="margin-top:0;margin-bottom:0"><img src="<?php echo rawnaq_library_image( 'reading' ); ?>" alt="<?php esc_attr_e( 'Brick stair in the library, with low sun on the timber steps', 'rawnaq' ); ?>" style="aspect-ratio:4/3;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"42%","style":{"spacing":{"blockGap":"1.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:42%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'The long version', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'How Fin Library stays open until nine', 'rawnaq' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'The old building closed at four because the west sun made it too hot to read. We wrote down how the new one solved it, with the drawing that convinced the city.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#project"><?php esc_html_e( 'Read the story', 'rawnaq' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Earlier work', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:0;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"60%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Earlier work', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'Smaller, older and still in use', 'rawnaq' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Not everything needs a photo. These are the ones people still call us about.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:group {"align":"wide","style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide"><!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"12%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:12%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( '2022', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"30%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:30%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Orchard House', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"42%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:42%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'A home in two halves with a kitchen between them', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"16%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:16%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Homes', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"12%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:12%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( '2021', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"30%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:30%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Market Roof', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"42%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:42%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'A timber roof over an open square, built in nine weeks', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"16%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:16%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Public', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"12%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:12%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( '2020', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"30%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:30%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Two Desks', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"42%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:42%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'A studio flat with a wall that folds into an office', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"16%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:16%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Interiors', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"12%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:12%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( '2019', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"30%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:30%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Boat Shed', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"42%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:42%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Storage below, one long room with a view above', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"16%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:16%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9375rem","lineHeight":"1.6"}}} -->
<p style="font-size:0.9375rem;line-height:1.6"><?php esc_html_e( 'Homes', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Next page', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:0;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:group {"align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem"},"blockGap":"0.5rem"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;padding-top:1.5rem"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Next', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2.25rem, 6vw, 5rem)","lineHeight":"1.1","letterSpacing":"-0.02em"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2.25rem, 6vw, 5rem);letter-spacing:-0.02em;line-height:1.1"><a href="#contact"><?php esc_html_e( 'Tell us about yours', 'rawnaq' ); ?></a></h2>
<!-- /wp:heading --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
