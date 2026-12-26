<?php
/**
 * The page of a single project (case study): big picture, facts, gallery and
 * the next project around the text written in the editor.
 *
 * It works through the content of the page, so the theme keeps its own header,
 * title and footer. New sites have it on. A site that had the plugin before
 * keeps its pages until its owner turns it on in the settings.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the plugin fills in the project pages.
 *
 * @return bool
 */
function rawnaq_project_page_enabled() {
	$settings = get_option( 'rawnaq_settings', [] );
	$on       = is_array( $settings ) && ! empty( $settings['project_page'] );

	/**
	 * Filter whether project pages show the facts, gallery and next project.
	 *
	 * @param bool $on Whether they do.
	 */
	return (bool) apply_filters( 'rawnaq_project_page', $on ) && rawnaq_is_module_enabled( 'case-study-grid' );
}

/**
 * Make the addresses of project pages known to WordPress after an install, an
 * update or a change of the Case-Study module. Without it they are "not found"
 * until someone saves the permalink settings.
 */
function rawnaq_project_page_addresses() {
	$state = RAWNAQ_VERSION . ( post_type_exists( 'rawnaq_case_study' ) ? '+' : '-' );
	if ( get_option( 'rawnaq_addresses' ) !== $state ) {
		update_option( 'rawnaq_addresses', $state );
		flush_rewrite_rules( false );
	}
}
add_action( 'wp_loaded', 'rawnaq_project_page_addresses' );

/**
 * Facts of a project, as label and text. The budget is left out: some owners
 * hide it in the grid.
 *
 * @param array $project Project from rawnaq_case_study_project_from_post().
 * @return array<string, string>
 */
function rawnaq_project_page_facts( $project ) {
	$facts = [
		__( 'Sector', 'rawnaq' )   => $project['sector'],
		__( 'Size', 'rawnaq' )     => $project['size'],
		__( 'Year', 'rawnaq' )     => $project['year'],
		__( 'Client', 'rawnaq' )   => $project['client'],
		__( 'Services', 'rawnaq' ) => implode( ', ', $project['services'] ),
	];

	/**
	 * Filter the facts on a project page.
	 *
	 * @param array<string, string> $facts   Text by label.
	 * @param array                 $project The project.
	 */
	return array_filter( (array) apply_filters( 'rawnaq_project_page_facts', $facts, $project ), 'strlen' );
}

/**
 * Note that the theme has shown the featured picture itself.
 *
 * @param string $html    Markup of the picture.
 * @param int    $post_id The post it belongs to.
 * @return string
 */
function rawnaq_project_page_watch_picture( $html, $post_id ) {
	if ( '' !== $html && is_singular( 'rawnaq_case_study' ) && get_queried_object_id() === (int) $post_id ) {
		$GLOBALS['rawnaq_project_picture_shown'] = true;
	}
	return $html;
}
add_filter( 'post_thumbnail_html', 'rawnaq_project_page_watch_picture', 10, 2 );

/**
 * A picture from its address, with its smaller sizes when it is in the media library.
 *
 * @param string $url   Address.
 * @param string $sizes The sizes attribute.
 * @return string
 */
function rawnaq_project_page_picture( $url, $sizes ) {
	$id = attachment_url_to_postid( $url );
	if ( $id ) {
		return wp_get_attachment_image( $id, 'large', false, [ 'sizes' => $sizes ] );
	}
	return '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async" />';
}

/**
 * The project after this one, by date. After the last comes the first again.
 *
 * @param int $post_id This project.
 * @return WP_Post|null
 */
function rawnaq_project_page_next( $post_id ) {
	$next = get_adjacent_post( false, '', true );
	if ( ! $next ) {
		$posts = get_posts(
			[
				'post_type'    => 'rawnaq_case_study',
				'numberposts'  => 1,
				'post__not_in' => [ $post_id ], // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
				'has_password' => false,
			]
		);
		$next  = $posts ? $posts[0] : null;
	}
	return $next;
}

/**
 * Put the parts of the page around the text of the project.
 *
 * @param string $content Text of the project.
 * @return string
 */
function rawnaq_project_page_content( $content ) {
	static $done = false;
	$post_id = get_the_ID();
	if ( $done || ! is_singular( 'rawnaq_case_study' ) || get_queried_object_id() !== $post_id || doing_filter( 'get_the_excerpt' )
		|| is_feed() || post_password_required() || ! rawnaq_project_page_enabled() ) {
		return $content;
	}
	$done    = true;
	$project = rawnaq_case_study_project_from_post( $post_id );
	$facts   = rawnaq_project_page_facts( $project );
	$gallery = array_values( array_diff( $project['gallery'], [ $project['image'] ] ) );
	$next    = rawnaq_project_page_next( $post_id );
	$look    = rawnaq_look_class( '' );

	ob_start();
	if ( has_post_thumbnail() && empty( $GLOBALS['rawnaq_project_picture_shown'] ) ) :
		?>
		<figure class="rawnaq-project-hero alignwide <?php echo esc_attr( $look ); ?>"><?php the_post_thumbnail( 'full', [ 'loading' => 'eager', 'fetchpriority' => 'high' ] ); ?></figure>
	<?php endif; ?>
	<?php if ( $facts ) : ?>
		<dl class="rawnaq-project-facts alignwide">
			<?php foreach ( $facts as $label => $text ) : ?>
				<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $text ); ?></dd></div>
			<?php endforeach; ?>
		</dl>
	<?php endif; ?>
	<?php
	$before = ob_get_clean();

	ob_start();
	if ( $gallery ) :
		?>
		<div class="rawnaq-project-gallery alignwide <?php echo esc_attr( $look ); ?>">
			<?php foreach ( $gallery as $index => $url ) : ?>
				<a href="<?php echo esc_url( $url ); ?>">
					<?php
					// Every third picture has the whole row.
					$picture = rawnaq_project_page_picture( $url, 0 === $index % 3 ? '(min-width: 1200px) 1200px, 100vw' : '(min-width: 1200px) 600px, (min-width: 700px) 50vw, 100vw' );
					echo $picture; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
					?>
					<span class="screen-reader-text"><?php /* translators: %d: number of the picture */ echo esc_html( sprintf( __( 'Open picture %d', 'rawnaq' ), $index + 1 ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if ( $next ) : ?>
		<nav class="rawnaq-project-next alignwide <?php echo esc_attr( $look ); ?>" aria-label="<?php esc_attr_e( 'Next project', 'rawnaq' ); ?>">
			<a href="<?php echo esc_url( get_permalink( $next ) ); ?>">
				<span>
					<small><?php esc_html_e( 'Next project', 'rawnaq' ); ?></small>
					<strong><?php echo esc_html( get_the_title( $next ) ); ?></strong>
				</span>
				<?php echo get_the_post_thumbnail( $next, 'medium_large', [ 'alt' => '' ] ); ?>
				<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
			</a>
		</nav>
	<?php endif; ?>
	<?php
	return $before . $content . ob_get_clean();
}
// After blocks, shortcodes and paragraphs, so they leave this markup alone.
add_filter( 'the_content', 'rawnaq_project_page_content', 20 );

/**
 * Leave out the theme's own link to the next project: the page has one.
 *
 * @param string $html Markup of the block.
 * @return string
 */
function rawnaq_project_page_no_second_link( $html ) {
	return is_singular( 'rawnaq_case_study' ) && rawnaq_project_page_enabled() ? '' : $html;
}
add_filter( 'render_block_core/post-navigation-link', 'rawnaq_project_page_no_second_link' );

/**
 * Load the styles in the head of a project page.
 */
function rawnaq_project_page_assets() {
	if ( is_singular( 'rawnaq_case_study' ) && rawnaq_project_page_enabled() ) {
		wp_enqueue_style( 'rawnaq-project-page', rawnaq_asset_url( 'css/project-page.css' ), [], RAWNAQ_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'rawnaq_project_page_assets' );

/**
 * A button next to the gallery field that picks pictures from the media library.
 *
 * @param string $hook Admin page.
 */
function rawnaq_project_page_admin_assets( $hook ) {
	if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || 'rawnaq_case_study' !== get_post_type() ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'rawnaq-project-gallery', rawnaq_asset_url( 'js/project-gallery.js' ), [ 'media-editor' ], RAWNAQ_VERSION, true );
	wp_localize_script(
		'rawnaq-project-gallery',
		'rawnaqProjectGallery',
		[
			'button' => __( 'Add pictures', 'rawnaq' ),
			'title'  => __( 'Pictures of the project', 'rawnaq' ),
		]
	);
}
add_action( 'admin_enqueue_scripts', 'rawnaq_project_page_admin_assets' );
