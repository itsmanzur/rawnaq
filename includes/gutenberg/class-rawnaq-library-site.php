<?php
/**
 * Template library: adds a whole site (pages, menu, header and footer) and takes
 * it away again. Nothing that was on the site before is changed, except the
 * front page when the user asks for it.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rawnaq_Library_Site {

	/**
	 * Option with what each site has added: posts and the earlier front page.
	 */
	const OPTION = 'rawnaq_library_sites';

	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes() {
		$id = [
			'type'     => 'string',
			'required' => true,
			'enum'     => array_keys( array_filter( Rawnaq_Library::get_items(), [ __CLASS__, 'is_site' ] ) ),
		];
		register_rest_route(
			'rawnaq/v1',
			'/library/site',
			[
				[
					'methods'             => 'POST',
					'permission_callback' => [ __CLASS__, 'can_manage' ],
					'callback'            => [ $this, 'rest_add' ],
					'args'                => [
						'id'       => $id,
						'front'    => [
							'type'    => 'boolean',
							'default' => false,
						],
						// The pages by key: the editor has put the site's own pictures in them.
						'contents' => [
							'type'                 => 'object',
							'required'             => true,
							'additionalProperties' => [ 'type' => 'string' ],
						],
					],
				],
				[
					'methods'             => 'DELETE',
					'permission_callback' => [ __CLASS__, 'can_manage' ],
					'callback'            => [ $this, 'rest_remove' ],
					'args'                => [ 'id' => $id ],
				],
			]
		);
	}

	public static function can_manage() {
		return current_user_can( 'manage_options' ) && current_user_can( 'publish_pages' ) && current_user_can( 'edit_theme_options' );
	}

	public static function is_site( $item ) {
		return 'site' === $item['type'];
	}

	/**
	 * @param string $id Site.
	 * @return array{posts?: int[], front?: array} What it has added.
	 */
	private static function get_record( $id ) {
		$records = get_option( self::OPTION, [] );
		return $records[ $id ] ?? [];
	}

	private static function set_record( $id, $record ) {
		$records = get_option( self::OPTION, [] );
		if ( $record ) {
			$records[ $id ] = $record;
		} else {
			unset( $records[ $id ] );
		}
		update_option( self::OPTION, $records, false );
	}

	/**
	 * @param string $id Site.
	 * @return bool Whether something it has added is still there.
	 */
	public static function is_installed( $id ) {
		foreach ( self::get_record( $id )['posts'] ?? [] as $post_id ) {
			if ( ! in_array( get_post_status( $post_id ), [ false, 'trash' ], true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Turn links to #key into links to that page, in HTML and in the attributes
	 * of blocks.
	 *
	 * @param string                $content Blocks.
	 * @param array<string, string> $urls    Addresses by key.
	 * @return string
	 */
	public static function link_pages( $content, $urls ) {
		return preg_replace_callback(
			'~(href="|"[a-z_]*(?:link|url)":"|\\\\u0022link\\\\u0022:\\\\u0022)#([a-z]+)(?="|\\\\u0022)~i',
			static function ( $found ) use ( $urls ) {
				if ( ! isset( $urls[ $found[2] ] ) ) {
					return $found[0];
				}
				$url = esc_url_raw( $urls[ $found[2] ] );
				// An "&" cannot stand in HTML or in a block comment as it is.
				return $found[1] . ( 'href="' === $found[1] ? esc_url( $url ) : str_replace( '&', '\\u0026', $url ) );
			},
			$content
		);
	}

	/**
	 * @param array  $item Site.
	 * @param string $area header or footer.
	 * @param int    $menu Post with the menu. The file uses it.
	 * @return string Blocks.
	 */
	private static function get_part( $item, $area, $menu ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		ob_start();
		include $item['folder'] . 'parts/' . $item['parts'][ $area ] . '.php';
		return trim( (string) ob_get_clean() );
	}

	/**
	 * @param array                 $item Site.
	 * @param array<string, string> $urls Addresses by key.
	 * @param array<string, int>    $ids  Pages by key, when they exist.
	 * @return string Blocks of the menu.
	 */
	private static function get_menu( $item, $urls, $ids = [] ) {
		$links = '';
		foreach ( $item['menu'] as $key ) {
			$link = [
				'label' => $item['pages'][ $key ]['title'],
				'url'   => $urls[ $key ],
				'kind'  => 'custom',
			];
			if ( $ids ) {
				$link = [
					'type' => 'page',
					'id'   => $ids[ $key ],
					'kind' => 'post-type',
				] + $link;
			}
			$links .= get_comment_delimited_block_content( 'navigation-link', $link, '' );
		}
		return $links;
	}

	/**
	 * The header or footer with its menu inside, before any of it is saved.
	 *
	 * @param array                 $item Site.
	 * @param string                $area header or footer.
	 * @param array<string, string> $urls Addresses by key.
	 * @return string HTML.
	 */
	public static function get_part_preview( $item, $area, $urls ) {
		$menu   = self::get_menu( $item, $urls );
		$blocks = preg_replace_callback(
			'~<!-- wp:navigation \{"ref":0,(.*?)\} /-->~',
			static function ( $found ) use ( $menu ) {
				return '<!-- wp:navigation {' . $found[1] . '} -->' . $menu . '<!-- /wp:navigation -->';
			},
			self::get_part( $item, $area, 0 )
		);
		return sprintf( '<%1$s class="wp-block-template-part" style="margin-block-start:0">%2$s</%1$s>', $area, do_blocks( $blocks ) );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_add( $request ) {
		$id   = $request['id'];
		$item = Rawnaq_Library::get_items()[ $id ];
		if ( self::is_installed( $id ) ) {
			return new WP_Error( 'rawnaq_library_site', __( 'This site is here already. Remove it first to add it again.', 'rawnaq' ), [ 'status' => 409 ] );
		}
		if ( Rawnaq_Library::get_missing_modules( $item ) || array_diff_key( $item['pages'], $request['contents'] ) ) {
			return new WP_Error( 'rawnaq_library_site', __( 'A part of this site is missing. Reload the editor and try again.', 'rawnaq' ), [ 'status' => 400 ] );
		}

		$record = [
			'posts' => [],
			'front' => [],
		];
		$result = $this->add( $id, $item, $request['contents'], $request['front'], $record );
		if ( is_wp_error( $result ) ) {
			// Half a site is of no use.
			foreach ( $record['posts'] as $post_id ) {
				wp_delete_post( $post_id, true );
			}
			return $result;
		}
		self::set_record( $id, $record );
		return rest_ensure_response( $result );
	}

	/**
	 * @param string                $id       Site.
	 * @param array                 $item     Site.
	 * @param array<string, string> $contents Blocks of the pages by key.
	 * @param bool                  $front    Make its home page the front page.
	 * @param array                 $record   What was added, filled in on the way.
	 * @return array|WP_Error
	 */
	private function add( $id, $item, $contents, $front, &$record ) {
		$insert = static function ( $post ) use ( &$record ) {
			$post_id = wp_insert_post( wp_slash( $post ), true );
			if ( ! is_wp_error( $post_id ) ) {
				$record['posts'][] = $post_id;
			}
			return $post_id;
		};

		// First as drafts: the pages link to each other, so all addresses must be
		// known before the first one goes live.
		$ids  = [];
		$urls = [];
		foreach ( $item['pages'] as $key => $page ) {
			$parent      = isset( $page['parent'] ) ? $ids[ $page['parent'] ] : 0;
			$ids[ $key ] = $insert(
				[
					'post_type'   => 'page',
					'post_status' => 'draft',
					'post_title'  => $page['title'],
					'post_name'   => wp_unique_post_slug( sanitize_title( $page['title'] ), 0, 'publish', 'page', $parent ),
					'post_parent' => $parent,
				]
			);
			if ( is_wp_error( $ids[ $key ] ) ) {
				return $ids[ $key ];
			}
			$urls[ $key ] = get_page_link( $ids[ $key ], false, true );
		}
		$home = key( $ids );
		if ( $front ) {
			$urls[ $home ] = home_url( '/' );
		}

		$template = '';
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			$template = $this->add_template( $item, 'rawnaq-' . $id, self::get_menu( $item, $urls, $ids ), $insert );
			if ( is_wp_error( $template ) ) {
				return $template;
			}
		}

		foreach ( $ids as $key => $post_id ) {
			if ( $template ) {
				update_post_meta( $post_id, '_wp_page_template', $template );
			}
			$saved = wp_update_post(
				wp_slash(
					[
						'ID'           => $post_id,
						'post_status'  => 'publish',
						'post_content' => self::link_pages( $contents[ $key ], $urls ),
					]
				),
				true
			);
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
		}

		if ( $front ) {
			$record['front'] = [
				'show_on_front' => get_option( 'show_on_front' ),
				'page_on_front' => (int) get_option( 'page_on_front' ),
			];
			update_option( 'page_on_front', $ids[ $home ] );
			update_option( 'show_on_front', 'page' );
		}

		return [
			'view' => get_permalink( $ids[ $home ] ),
			'edit' => get_edit_post_link( $ids[ $home ], 'raw' ),
			'list' => admin_url( 'edit.php?post_type=page' ),
		];
	}

	/**
	 * The menu, header, footer and a page template that holds them. Only the
	 * site's own pages use that template, so other pages keep theirs.
	 *
	 * @param array    $item   Site.
	 * @param string   $slug   Name of the template.
	 * @param string   $links  Blocks of the menu.
	 * @param callable $insert Adds a post and notes it.
	 * @return string|WP_Error Name of the template.
	 */
	private function add_template( $item, $slug, $links, $insert ) {
		$theme = get_stylesheet();
		$menu  = $insert(
			[
				'post_type'    => 'wp_navigation',
				'post_status'  => 'publish',
				'post_title'   => $item['title'],
				'post_content' => $links,
			]
		);
		if ( is_wp_error( $menu ) ) {
			return $menu;
		}

		$parts = [
			'header' => __( 'Header', 'rawnaq' ),
			'footer' => __( 'Footer', 'rawnaq' ),
		];
		$tags  = [];
		foreach ( $parts as $area => $name ) {
			$part = $insert(
				[
					'post_type'    => 'wp_template_part',
					'post_status'  => 'publish',
					'post_name'    => $slug . '-' . $area,
					'post_title'   => $item['title'] . ': ' . $name,
					'post_content' => self::get_part( $item, $area, $menu ),
					'tax_input'    => [
						'wp_theme'              => [ $theme ],
						'wp_template_part_area' => [ $area ],
					],
				]
			);
			if ( is_wp_error( $part ) ) {
				return $part;
			}
			$tags[ $area ] = get_comment_delimited_block_content(
				'template-part',
				[
					'slug'    => get_post( $part )->post_name,
					'theme'   => $theme,
					'tagName' => $area,
				],
				''
			);
		}

		$template = $insert(
			[
				'post_type'    => 'wp_template',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $item['title'],
				'post_excerpt' => __( 'Header and footer of the site from the Rawnaq Library.', 'rawnaq' ),
				'post_content' => '<!-- wp:group {"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} --><div class="wp-block-group">'
					. $tags['header']
					. '<!-- wp:group {"tagName":"main","layout":{"type":"default"}} --><main class="wp-block-group"><!-- wp:post-content {"layout":{"type":"constrained"}} /--></main><!-- /wp:group -->'
					. $tags['footer']
					. '</div><!-- /wp:group -->',
				'tax_input'    => [ 'wp_theme' => [ $theme ] ],
			]
		);
		return is_wp_error( $template ) ? $template : get_post( $template )->post_name;
	}

	/**
	 * Move everything a site has added to the trash. Its pictures stay in the
	 * Media Library, because other pages may use them by now.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function rest_remove( $request ) {
		$record = self::get_record( $request['id'] );
		$posts  = $record['posts'] ?? [];

		// First the front page: WordPress resets that setting when the page goes.
		if ( ! empty( $record['front'] ) && 'page' === get_option( 'show_on_front' ) && in_array( (int) get_option( 'page_on_front' ), $posts, true ) ) {
			$before = $record['front'];
			$exists = 'publish' === get_post_status( $before['page_on_front'] );
			update_option( 'show_on_front', $exists ? $before['show_on_front'] : 'posts' );
			update_option( 'page_on_front', $exists ? $before['page_on_front'] : 0 );
		}
		foreach ( $posts as $post_id ) {
			if ( get_post( $post_id ) ) {
				wp_trash_post( $post_id );
			}
		}
		self::set_record( $request['id'], [] );
		return rest_ensure_response( [ 'removed' => count( $posts ) ] );
	}
}
