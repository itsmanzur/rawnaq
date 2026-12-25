<?php
/**
 * Template library part of a site. Registered in templates/library.php.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- both helpers escape.
?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem","left":"clamp(1.25rem, 5vw, 4rem)","right":"clamp(1.25rem, 5vw, 4rem)"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:1.25rem;padding-right:clamp(1.25rem, 5vw, 4rem);padding-bottom:1.25rem;padding-left:clamp(1.25rem, 5vw, 4rem)"><!-- wp:group {"align":"wide","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group alignwide"><!-- wp:site-title {"level":0,"style":{"typography":{"fontSize":"1.25rem","lineHeight":"1.2"}}} /-->

<!-- wp:navigation {"ref":<?php echo absint( $menu ); ?>,"layout":{"type":"flex","justifyContent":"right"},"style":{"spacing":{"blockGap":"2rem"},"typography":{"fontSize":"1rem"}}} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
