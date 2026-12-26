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
<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Services', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"clamp(3rem, 7vw, 6rem)","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:clamp(3rem, 7vw, 6rem);padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"62%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:62%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Services', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"style":{"typography":{"fontSize":"clamp(2.5rem, 6vw, 5.5rem)","lineHeight":"1.04","letterSpacing":"-0.02em"}}} -->
<h1 class="wp-block-heading" style="font-size:clamp(2.5rem, 6vw, 5.5rem);letter-spacing:-0.02em;line-height:1.04"><?php esc_html_e( 'From the first walk to the last handle', 'rawnaq' ); ?></h1>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"38%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.25rem)","lineHeight":"1.6"}}} -->
<p style="font-size:clamp(1.0625rem, 1.3vw, 1.25rem);line-height:1.6"><?php esc_html_e( 'Take the whole path with us, or only the part you need. Each part has its own price and ends with something you can keep.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Service details', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"5.5rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:0;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"50%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:image {"aspectRatio":"4/3","scale":"cover","sizeSlug":"full","linkDestination":"none","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<figure class="wp-block-image size-full" style="margin-top:0;margin-bottom:0"><img src="<?php echo rawnaq_library_image( 'plan' ); ?>" alt="<?php esc_attr_e( 'Floor plan drawn at one to a hundred, with furniture', 'rawnaq' ); ?>" style="aspect-ratio:4/3;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( '01 · Feasibility', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(1.75rem, 3.4vw, 2.75rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(1.75rem, 3.4vw, 2.75rem);line-height:1.1"><?php esc_html_e( 'Can it be done here?', 'rawnaq' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.25rem)","lineHeight":"1.6"}}} -->
<p style="font-size:clamp(1.0625rem, 1.3vw, 1.25rem);line-height:1.6"><?php esc_html_e( 'Before you buy or build, we look at what the plot allows, what the ground is like and what it would cost.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:list {"style":{"typography":{"lineHeight":"1.6"},"spacing":{"padding":{"left":"1.25rem"}}}} -->
<ul style="padding-left:1.25rem;line-height:1.6"><!-- wp:list-item -->
<li><?php esc_html_e( 'What the rules allow, in plain words', 'rawnaq' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Two or three possible layouts', 'rawnaq' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'A first cost range', 'rawnaq' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"50%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( '02 · Architecture', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(1.75rem, 3.4vw, 2.75rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(1.75rem, 3.4vw, 2.75rem);line-height:1.1"><?php esc_html_e( 'A building that fits its place', 'rawnaq' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.25rem)","lineHeight":"1.6"}}} -->
<p style="font-size:clamp(1.0625rem, 1.3vw, 1.25rem);line-height:1.6"><?php esc_html_e( 'We go from sketch to approved drawings, with a model at every turn so you can see what you are deciding.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:list {"style":{"typography":{"lineHeight":"1.6"},"spacing":{"padding":{"left":"1.25rem"}}}} -->
<ul style="padding-left:1.25rem;line-height:1.6"><!-- wp:list-item -->
<li><?php esc_html_e( 'Drawings for permits and for the builder', 'rawnaq' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Models at 1:200 and 1:50', 'rawnaq' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Prices from three builders, compared line by line', 'rawnaq' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:image {"aspectRatio":"4/3","scale":"cover","sizeSlug":"full","linkDestination":"none","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<figure class="wp-block-image size-full" style="margin-top:0;margin-bottom:0"><img src="<?php echo rawnaq_library_image( 'model' ); ?>" alt="<?php esc_attr_e( 'Site model with the new building in clay', 'rawnaq' ); ?>" style="aspect-ratio:4/3;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"50%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:image {"aspectRatio":"4/3","scale":"cover","sizeSlug":"full","linkDestination":"none","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<figure class="wp-block-image size-full" style="margin-top:0;margin-bottom:0"><img src="<?php echo rawnaq_library_image( 'interior' ); ?>" alt="<?php esc_attr_e( 'Room with arched windows, armchairs and low tables', 'rawnaq' ); ?>" style="aspect-ratio:4/3;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( '03 · Interiors', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(1.75rem, 3.4vw, 2.75rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(1.75rem, 3.4vw, 2.75rem);line-height:1.1"><?php esc_html_e( 'Rooms down to the last shelf', 'rawnaq' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.25rem)","lineHeight":"1.6"}}} -->
<p style="font-size:clamp(1.0625rem, 1.3vw, 1.25rem);line-height:1.6"><?php esc_html_e( 'Joinery, light, stone and paint, drawn together with the walls that hold them.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:list {"style":{"typography":{"lineHeight":"1.6"},"spacing":{"padding":{"left":"1.25rem"}}}} -->
<ul style="padding-left:1.25rem;line-height:1.6"><!-- wp:list-item -->
<li><?php esc_html_e( 'A book with every room on two pages', 'rawnaq' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Samples you can touch in daylight', 'rawnaq' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Drawings for the joiner', 'rawnaq' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"center","align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"50%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( '04 · Site supervision', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(1.75rem, 3.4vw, 2.75rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(1.75rem, 3.4vw, 2.75rem);line-height:1.1"><?php esc_html_e( 'Someone who says no to the wrong tile', 'rawnaq' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"clamp(1.0625rem, 1.3vw, 1.25rem)","lineHeight":"1.6"}}} -->
<p style="font-size:clamp(1.0625rem, 1.3vw, 1.25rem);line-height:1.6"><?php esc_html_e( 'We are on site every week. You read our notes the same day, with photos and what we decided.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:list {"style":{"typography":{"lineHeight":"1.6"},"spacing":{"padding":{"left":"1.25rem"}}}} -->
<ul style="padding-left:1.25rem;line-height:1.6"><!-- wp:list-item -->
<li><?php esc_html_e( 'One visit and one report a week', 'rawnaq' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'Changes priced before they are built', 'rawnaq' ); ?></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><?php esc_html_e( 'A final walk with a list, room by room', 'rawnaq' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:image {"aspectRatio":"4/3","scale":"cover","sizeSlug":"full","linkDestination":"none","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<figure class="wp-block-image size-full" style="margin-top:0;margin-bottom:0"><img src="<?php echo rawnaq_library_image( 'frame' ); ?>" alt="<?php esc_attr_e( 'Concrete frame with two cranes and stacks of material on site', 'rawnaq' ); ?>" style="aspect-ratio:4/3;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'How we charge', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:0;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"2rem","left":"4rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"60%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column" style="flex-basis:60%"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'How we charge', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2rem, 4.2vw, 3.5rem)","lineHeight":"1.1"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2rem, 4.2vw, 3.5rem);line-height:1.1"><?php esc_html_e( 'A price for each stage, agreed before it starts', 'rawnaq' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"40%","style":{"spacing":{"blockGap":"1.25rem"}}} -->
<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:40%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'You can stop after any stage and take the drawings with you.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:group {"align":"wide","style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide"><!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"34%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:34%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'First visit', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"28%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:28%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Free', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'We meet on the site for about an hour.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"34%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:34%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Feasibility', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"28%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:28%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Fixed price', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Paid when you get the report.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"34%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:34%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Design and drawings', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"28%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:28%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Fixed price, in three parts', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Each part is paid when you have signed its drawings.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"verticalAlignment":"top","align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"},"margin":{"top":"0","bottom":"0"},"blockGap":{"top":"0.5rem","left":"2.5rem"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-top" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;margin-top:0;margin-bottom:0;padding-top:1.5rem;padding-bottom:1.5rem"><!-- wp:column {"verticalAlignment":"top","width":"34%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:34%"><!-- wp:heading {"level":3,"style":{"typography":{"fontSize":"clamp(1.25rem, 1.8vw, 1.5rem)","lineHeight":"1.1"}}} -->
<h3 class="wp-block-heading" style="font-size:clamp(1.25rem, 1.8vw, 1.5rem);line-height:1.1"><?php esc_html_e( 'Site supervision', 'rawnaq' ); ?></h3>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"28%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:28%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Monthly', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"top","width":"38%","style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-column is-vertically-aligned-top" style="flex-basis:38%"><!-- wp:paragraph {"style":{"typography":{"lineHeight":"1.6"}}} -->
<p style="line-height:1.6"><?php esc_html_e( 'Only for the months we are on site.', 'rawnaq' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<?php require RAWNAQ_PATH . 'templates/sections/calculator.php'; ?>

<!-- wp:group {"tagName":"section","metadata":{"name":"<?php echo rawnaq_library_json( __( 'Next page', 'rawnaq' ) ); ?>"},"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"clamp(4rem, 9vw, 8rem)","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"},"margin":{"top":"0","bottom":"0"},"blockGap":"3rem"}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:0;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:clamp(4rem, 9vw, 8rem);padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:group {"align":"wide","style":{"border":{"top":{"color":"currentColor","width":"1px","style":"solid"}},"spacing":{"padding":{"top":"1.5rem"},"blockGap":"0.5rem"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide" style="border-top-color:currentColor;border-top-style:solid;border-top-width:1px;padding-top:1.5rem"><!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}}} -->
<p style="font-size:0.8125rem;letter-spacing:0.12em;line-height:1.4;text-transform:uppercase"><?php esc_html_e( 'Next', 'rawnaq' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"typography":{"fontSize":"clamp(2.25rem, 6vw, 5rem)","lineHeight":"1.1","letterSpacing":"-0.02em"}}} -->
<h2 class="wp-block-heading" style="font-size:clamp(2.25rem, 6vw, 5rem);letter-spacing:-0.02em;line-height:1.1"><a href="#process"><?php esc_html_e( 'How a project goes', 'rawnaq' ); ?></a></h2>
<!-- /wp:heading --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
