<?php
/**
 * Template library for the block editor: sections and pages made of blocks.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A text for use inside the JSON of a block comment.
 *
 * @param string $text  Text.
 * @param int    $depth 1 for a block attribute, 2 for a text in an attribute
 *                      that holds JSON itself.
 * @return string Escaped, without the quotes around it.
 */
function rawnaq_library_json( $text, $depth = 1 ) {
	for ( $i = 0; $i < $depth; $i++ ) {
		$text = substr( (string) wp_json_encode( $text, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 1, -1 );
	}
	// As serialize_block_attributes() does, so the text cannot end the comment.
	return strtr(
		$text,
		[
			'--'  => '\\u002d\\u002d',
			'<'   => '\\u003c',
			'>'   => '\\u003e',
			'&'   => '\\u0026',
			'\\"' => '\\u0022',
		]
	);
}

/**
 * Address of a library picture in the plugin it belongs to.
 *
 * @param string $name   File name without the extension.
 * @param string $source Key from Rawnaq_Library::get_sources().
 * @return string
 */
function rawnaq_library_image( $name, $source = 'free' ) {
	return esc_url( Rawnaq_Library::get_sources()[ $source ]['url'] . 'assets/img/library/' . $name . '.webp' );
}

require_once __DIR__ . '/class-rawnaq-library-site.php';

class Rawnaq_Library {

	const PREVIEW = 'rawnaq_library_preview';

	public function __construct() {
		// The sections use grid layouts and lazily loaded patterns.
		if ( ! is_wp_version_compatible( '6.5' ) ) {
			return;
		}
		new Rawnaq_Library_Site();
		add_action( 'init', [ $this, 'register_patterns' ], 20 );
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'fit_theme' ], 20 );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue' ] );
		add_action( 'template_redirect', [ $this, 'maybe_preview' ], -1 );
	}

	/**
	 * Twenty Twenty-One makes a full-width block inside a coloured group wider than
	 * the group, to undo the 30px of padding that the theme gives such a group. In a
	 * group with a padding of its own, that makes the page wider than the screen.
	 */
	public function fit_theme(): void {
		if ( 'twentytwentyone' !== get_template() ) {
			return;
		}
		wp_add_inline_style(
			'twenty-twenty-one-style',
			'.wp-block-group.alignfull[style*="padding-left"]>.wp-block-group__inner-container>.alignfull{width:100%;max-width:100%;margin-left:0;margin-right:0}'
		);
	}

	/**
	 * Where templates come from. Each source is a folder with templates/ and
	 * assets/img/library/ laid out as in this plugin. Rawnaq Pro adds its own.
	 *
	 * @return array<string, array> path, url, label (shown on its templates) and
	 *                              categories by key.
	 */
	public static function get_sources() {
		$sources = [
			'free' => [
				'path' => RAWNAQ_PATH,
				'url'  => RAWNAQ_URL,
			],
		];
		foreach ( (array) apply_filters( 'rawnaq_library_sources', [] ) as $key => $source ) {
			if ( ! isset( $sources[ $key ] ) && ! empty( $source['path'] ) && ! empty( $source['url'] ) ) {
				$sources[ $key ] = $source;
			}
		}
		return $sources;
	}

	/**
	 * @return array<string, string>
	 */
	public static function get_categories() {
		$categories = [
			'architecture' => __( 'Architecture', 'rawnaq' ),
			'hero'         => __( 'Hero', 'rawnaq' ),
			'about'        => __( 'Studio and team', 'rawnaq' ),
			'services'     => __( 'Services', 'rawnaq' ),
			'projects'     => __( 'Projects', 'rawnaq' ),
			'process'      => __( 'Process', 'rawnaq' ),
			'trust'        => __( 'Figures and clients', 'rawnaq' ),
			'tools'        => __( 'Calculators', 'rawnaq' ),
			'faq'          => __( 'Questions', 'rawnaq' ),
			'contact'      => __( 'Contact', 'rawnaq' ),
		];
		foreach ( self::get_sources() as $source ) {
			$categories += $source['categories'] ?? [];
		}
		return $categories;
	}

	/**
	 * @return array<string, array> Templates by id.
	 */
	public static function get_items() {
		static $items = null;
		if ( null === $items ) {
			$items = [];
			foreach ( self::get_sources() as $key => $source ) {
				$folder = $source['path'] . 'templates/';
				foreach ( require $folder . 'library.php' as $id => $item ) {
					$item          += [
						'type'    => 'section',
						'modules' => [],
					];
					$item['source'] = $key;
					$item['folder'] = $folder;
					// A site is shown and searched by its home page.
					$item['file'] = $folder . ( 'site' === $item['type'] ? 'pages/' . reset( $item['pages'] )['template'] : $item['type'] . 's/' . $id ) . '.php';
					$items       += [ $id => $item ];
				}
			}
		}
		return $items;
	}

	/**
	 * @param array $item Template.
	 * @return string[] Names of the modules it needs that are switched off.
	 */
	public static function get_missing_modules( $item ) {
		$off   = [];
		foreach ( $item['modules'] as $slug ) {
			if ( ! rawnaq_is_module_enabled( $slug ) ) {
				$off[] = ucwords( str_replace( '-', ' ', $slug ) );
			}
		}
		return $off;
	}

	/**
	 * @param string $id   Template.
	 * @param string $page For a site: key of the page, or nothing for its home page.
	 * @return string
	 */
	private static function get_preview_url( $id, $page = '' ) {
		return add_query_arg(
			array_filter(
				[
					self::PREVIEW         => $id,
					'rawnaq_library_page' => $page,
					'_wpnonce'            => wp_create_nonce( self::PREVIEW ),
				]
			),
			home_url( '/' )
		);
	}

	private static function get_content( $item ) {
		ob_start();
		include $item['file'];
		return trim( (string) ob_get_clean() );
	}

	/**
	 * The templates are block patterns too, so WordPress's own inserter has them.
	 */
	public function register_patterns() {
		register_block_pattern_category( 'rawnaq-sections', [ 'label' => __( 'Rawnaq sections', 'rawnaq' ) ] );
		register_block_pattern_category( 'rawnaq-pages', [ 'label' => __( 'Rawnaq pages', 'rawnaq' ) ] );

		foreach ( self::get_items() as $id => $item ) {
			// Pages one by one are patterns, a whole site is not.
			if ( 'site' === $item['type'] ) {
				continue;
			}
			// The block of a module that is off is not registered.
			if ( self::get_missing_modules( $item ) ) {
				continue;
			}
			// Without the "post-content" block type: WordPress would open its pattern
			// window on every new page because of it.
			register_block_pattern(
				'rawnaq/library-' . $id,
				[
					'title'         => $item['title'],
					'description'   => $item['description'],
					'categories'    => [ 'page' === $item['type'] ? 'rawnaq-pages' : 'rawnaq-sections' ],
					'keywords'      => explode( ' ', $item['keywords'] ),
					'viewportWidth' => 1280,
					'filePath'      => $item['file'],
				]
			);
		}
	}

	public function register_routes() {
		register_rest_route(
			'rawnaq/v1',
			'/library',
			[
				'methods'             => 'GET',
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'callback'            => [ $this, 'rest_items' ],
			]
		);
		register_rest_route(
			'rawnaq/v1',
			'/library/image',
			[
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'upload_files' );
				},
				'callback'            => [ $this, 'rest_import_image' ],
				'args'                => [
					'name'   => [
						'type'     => 'string',
						'required' => true,
						'pattern'  => '^[a-z0-9-]+$',
					],
					'source' => [
						'type'    => 'string',
						'default' => 'free',
						'enum'    => array_keys( self::get_sources() ),
					],
				],
			]
		);
	}

	public function rest_items() {
		$list = [];
		foreach ( self::get_items() as $id => $item ) {
			$source = self::get_sources()[ $item['source'] ];
			$thumb  = 'assets/img/library/thumbs/' . $id . '.webp';
			$list[] = [
				'id'          => $id,
				'type'        => $item['type'],
				'source'      => $item['source'],
				'label'       => $source['label'] ?? '',
				'category'    => $item['category'],
				'title'       => $item['title'],
				'description' => $item['description'],
				'keywords'    => $item['keywords'],
				'missing'     => self::get_missing_modules( $item ),
				'thumbnail'   => file_exists( $source['path'] . $thumb ) ? $source['url'] . $thumb : '',
				'preview'     => self::get_preview_url( $id ),
				'content'     => 'site' === $item['type'] ? '' : self::get_content( $item ),
				'pages'       => self::get_page_list( $item ),
				'installed'   => 'site' === $item['type'] && Rawnaq_Library_Site::is_installed( $id ),
			];
		}
		return rest_ensure_response( $list );
	}

	/**
	 * @param array $item Template.
	 * @return array[] Pages of a site, in order: key, template and title.
	 */
	private static function get_page_list( $item ) {
		$list = [];
		foreach ( $item['pages'] ?? [] as $key => $page ) {
			$list[] = [ 'key' => $key ] + $page;
		}
		return $list;
	}

	/**
	 * Copy a library picture to the Media Library, once.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_import_image( $request ) {
		$name = $request['name'];
		$file = self::get_sources()[ $request['source'] ]['path'] . 'assets/img/library/' . $name . '.webp';
		// Two plugins can have a picture with the same name.
		$key = 'free' === $request['source'] ? $name : $request['source'] . '/' . $name;
		if ( ! file_exists( $file ) ) {
			return new WP_Error( 'rawnaq_library_image', __( 'This picture is not in the library.', 'rawnaq' ), [ 'status' => 404 ] );
		}

		$found = get_posts(
			[
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_rawnaq_library_image', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			]
		);
		$id    = $found ? $found[0] : 0;

		if ( ! $id ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			$copy = wp_tempnam( $name . '.webp' );
			if ( ! $copy || ! copy( $file, $copy ) ) {
				return new WP_Error( 'rawnaq_library_image', __( 'The picture could not be copied.', 'rawnaq' ), [ 'status' => 500 ] );
			}
			$id = media_handle_sideload(
				[
					'name'     => 'rawnaq-' . $name . '.webp',
					'tmp_name' => $copy,
				],
				0
			);
			if ( is_wp_error( $id ) ) {
				wp_delete_file( $copy );
				return $id;
			}
			update_post_meta( $id, '_rawnaq_library_image', $key );
		}

		return rest_ensure_response(
			[
				'id'  => $id,
				'url' => wp_get_attachment_url( $id ),
			]
		);
	}

	public function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->base, [ 'post', 'site-editor' ], true ) ) {
			return;
		}
		wp_enqueue_style( 'rawnaq-library', rawnaq_asset_url( 'css/library.css' ), [ 'wp-components' ], RAWNAQ_VERSION );
		wp_enqueue_script(
			'rawnaq-library',
			rawnaq_asset_url( 'js/library.js' ),
			[ 'wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-notices', 'wp-plugins' ],
			RAWNAQ_VERSION,
			true
		);
		wp_set_script_translations( 'rawnaq-library', 'rawnaq', RAWNAQ_PATH . 'languages' );
		$images = [];
		foreach ( self::get_sources() as $key => $source ) {
			$images[ $key ] = $source['url'] . 'assets/img/library/';
		}
		wp_localize_script(
			'rawnaq-library',
			'rawnaqLibrary',
			[
				'categories' => self::get_categories(),
				'images'     => $images,
				'canUpload'  => current_user_can( 'upload_files' ),
				'canAddSite' => current_user_can( 'manage_options' ),
				'blockTheme' => function_exists( 'wp_is_block_theme' ) && wp_is_block_theme(),
				'frontPage'  => 'page' === get_option( 'show_on_front' ) ? get_the_title( (int) get_option( 'page_on_front' ) ) : '',
				'modulesUrl' => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=rawnaq' ) : '',
			]
		);
	}

	/**
	 * Show one template as a page of the site, for the preview in the library.
	 */
	public function maybe_preview() {
		if ( ! isset( $_GET[ self::PREVIEW ] ) ) {
			return;
		}
		$items = self::get_items();
		$id    = sanitize_key( wp_unslash( $_GET[ self::PREVIEW ] ) );
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! isset( $items[ $id ] ) || ! wp_verify_nonce( $nonce, self::PREVIEW ) || ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'This preview has expired. Open the library again.', 'rawnaq' ), '', [ 'response' => 403 ] );
		}

		status_header( 200 );
		nocache_headers();
		add_filter( 'show_admin_bar', '__return_false' );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );

		$item    = $items[ $id ];
		$content = '';
		$header  = '';
		$footer  = '';
		if ( 'site' === $item['type'] ) {
			// All its pages, with links between their previews.
			$page = isset( $_GET['rawnaq_library_page'] ) ? sanitize_key( wp_unslash( $_GET['rawnaq_library_page'] ) ) : '';
			$page = isset( $item['pages'][ $page ] ) ? $page : key( $item['pages'] );
			$urls = [];
			foreach ( array_keys( $item['pages'] ) as $key ) {
				$urls[ $key ] = self::get_preview_url( $id, $key );
			}
			$content = Rawnaq_Library_Site::link_pages( self::get_content( $items[ $item['pages'][ $page ]['template'] ] ), $urls );
			if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
				$header = Rawnaq_Library_Site::get_part_preview( $item, 'header', $urls );
				$footer = Rawnaq_Library_Site::get_part_preview( $item, 'footer', $urls );
			}
		} else {
			$content = self::get_content( $item );
		}

		// Before wp_head(), so the styles of the blocks reach the head.
		$html = do_blocks( $content );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
	<style>form { pointer-events: none; }</style>
</head>
<body <?php body_class(); ?>>
	<div class="wp-site-blocks">
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks from the plugin's own files.
		echo $header;
		?>
		<main style="margin-block-start:0" class="entry-content wp-block-post-content has-global-padding is-layout-constrained"><?php echo $html; ?></main>
		<?php
		echo $footer;
		// phpcs:enable
		?>
	</div>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
		exit;
	}
}
