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

// Cloudflare's answer to the spam check: only the token "good" passes.
add_filter(
	'pre_http_request',
	static function ( $response, $args, $url ) {
		if ( 'https://challenges.cloudflare.com/turnstile/v0/siteverify' !== $url ) {
			return $response;
		}
		$passed = 'test-secret' === ( $args['body']['secret'] ?? '' ) && 'good' === ( $args['body']['response'] ?? '' );
		return [
			'headers'  => [],
			'body'     => wp_json_encode( [ 'success' => $passed ] ),
			'response' => [
				'code'    => 200,
				'message' => 'OK',
			],
			'cookies'  => [],
		];
	},
	10,
	3
);
add_filter( 'pre_wp_mail', '__return_true' );

add_action(
	'rest_api_init',
	static function () {
		$allowed = static function () {
			return current_user_can( 'manage_options' );
		};
		// Change settings of the plugin.
		register_rest_route(
			'rawnaq-test/v1',
			'/settings',
			[
				'methods'             => 'POST',
				'permission_callback' => $allowed,
				'callback'            => static function ( $request ) {
					update_option( 'rawnaq_settings', array_merge( (array) get_option( 'rawnaq_settings', [] ), $request->get_json_params() ) );
					return get_option( 'rawnaq_settings' );
				},
			]
		);
		// Two projects with a picture, facts and a gallery.
		register_rest_route(
			'rawnaq-test/v1',
			'/projects',
			[
				'methods'             => 'POST',
				'permission_callback' => $allowed,
				'callback'            => static function () {
					require_once ABSPATH . 'wp-admin/includes/image.php';
					$pictures = [];
					foreach ( [ 'pavilion', 'court', 'stair' ] as $name ) {
						$file = wp_upload_bits( $name . '.webp', null, file_get_contents( RAWNAQ_PATH . 'assets/img/library/' . $name . '.webp' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
						$id   = wp_insert_attachment(
							[
								'post_mime_type' => 'image/webp',
								'post_title'     => $name,
							],
							$file['file']
						);
						wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
						$pictures[ $name ] = $id;
					}
					$links = [];
					foreach ( [ 'Test Pavilion' => 'pavilion', 'Test House' => 'court' ] as $title => $picture ) {
						$id = wp_insert_post(
							[
								'post_type'    => 'rawnaq_case_study',
								'post_status'  => 'publish',
								'post_title'   => $title,
								'post_content' => '<!-- wp:paragraph --><p>About the project.</p><!-- /wp:paragraph -->',
							]
						);
						set_post_thumbnail( $id, $pictures[ $picture ] );
						update_post_meta( $id, '_rawnaq_cs_size', '1,200 m²' );
						update_post_meta( $id, '_rawnaq_cs_year', '2024' );
						update_post_meta( $id, '_rawnaq_cs_budget', 'Secret budget' );
						update_post_meta( $id, '_rawnaq_cs_gallery', wp_get_attachment_url( $pictures['stair'] ) );
						$links[] = get_permalink( $id );
					}
					return $links;
				},
			]
		);
	}
);
