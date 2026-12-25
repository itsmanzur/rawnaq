<?php
/**
 * Test harness only: never shipped (see .distignore).
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Playground answers one request at a time: a cron request to itself, or the
// dashboard waiting for wordpress.org, would hold up the tests.
defined( 'DISABLE_WP_CRON' ) || define( 'DISABLE_WP_CRON', true );
defined( 'WP_HTTP_BLOCK_EXTERNAL' ) || define( 'WP_HTTP_BLOCK_EXTERNAL', true );

// No welcome guide or pattern window over the editor.
add_filter(
	'get_user_metadata',
	static function ( $value, $user_id, $key ) {
		global $wpdb;
		if ( $wpdb->get_blog_prefix() . 'persisted_preferences' !== $key ) {
			return $value;
		}
		return [
			[
				'core'           => [ 'enableChoosePatternModal' => false ],
				'core/edit-post' => [ 'welcomeGuide' => false ],
				'core/edit-site' => [ 'welcomeGuide' => false ],
				'_modified'      => gmdate( 'Y-m-d\TH:i:s.000\Z' ),
			],
		];
	},
	10,
	3
);
