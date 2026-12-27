<?php
/**
 * Must-use plugin for a local WordPress, used by shoot.cjs only: it fills the
 * site with what the WordPress.org screenshots show. Never put it on a public site.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'show_admin_bar', '__return_false' );
add_filter( 'pre_transient_elementor_activation_redirect', '__return_empty_string' );

// The theme gives its fonts three seconds and then stays with a system font. A
// picture has to wait for the right one.
ob_start(
	static function ( $html ) {
		return str_replace( 'font-display:fallback', 'font-display:swap', $html );
	}
);

/** One of our blocks, as the block editor would save it. */
function rawnaq_shots_block( $name, $attributes = [] ) {
	$attributes += [ 'align' => 'wide' ];
	return '<!-- wp:rawnaq/' . $name . ' ' . wp_json_encode( $attributes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES ) . ' /-->';
}

function rawnaq_shots_list( $keys, $rows, $more = [] ) {
	return wp_json_encode(
		array_map(
			static function ( $row ) use ( $keys, $more ) {
				return array_combine( $keys, $row ) + $more;
			},
			$rows
		)
	);
}

/** A section with a small line, a heading and a block, like those of the library. */
function rawnaq_shots_section( $eyebrow, $title, $content ) {
	return '<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"3.5rem","right":"4rem","bottom":"5rem","left":"4rem"},"blockGap":"2.5rem"}},"layout":{"type":"constrained"}} -->'
		. '<div class="wp-block-group alignfull" style="padding-top:3.5rem;padding-right:4rem;padding-bottom:5rem;padding-left:4rem">'
		. '<!-- wp:group {"align":"wide","style":{"spacing":{"blockGap":"1rem"}},"layout":{"type":"default"}} --><div class="wp-block-group alignwide">'
		. '<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8125rem","letterSpacing":"0.12em","textTransform":"uppercase"}}} --><p style="font-size:0.8125rem;letter-spacing:0.12em;text-transform:uppercase">' . $eyebrow . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading {"style":{"typography":{"fontSize":"3rem","lineHeight":"1.1"}}} --><h2 class="wp-block-heading" style="font-size:3rem;line-height:1.1">' . $title . '</h2><!-- /wp:heading -->'
		. '</div><!-- /wp:group -->' . $content . '</div><!-- /wp:group -->';
}

function rawnaq_shots_pages() {
	$img    = static function ( $name ) {
		return RAWNAQ_URL . "assets/img/library/$name.webp";
	};
	$walnut = '#7b5f4c';
	$ink    = '#1f2221';
	$node   = [ 'color' => $walnut, 'cardBg' => '#ffffff', 'cardColor' => $ink, 'link' => '', 'target' => '_self' ];

	$article = '<!-- wp:paragraph {"style":{"typography":{"fontSize":"1.2rem"}}} --><p style="font-size:1.2rem">How a house on a ridge went from a notebook page to a front door key, told by the people who drew it.</p><!-- /wp:paragraph -->';
	foreach ( [
		'The site'         => 'The plot slopes four metres from north to south. We walked it three times before we drew anything: early, at noon and in the rain. The old oak stays, so the house bends around it.',
		'The first sketch' => 'One wall follows the ridge and shelters everything behind it. The rooms open to the valley, and the entrance is where the wind is not.',
		'The walls'        => 'Thick walls keep the house cool in summer and warm in winter. Each window frames one thing: the valley, the oak or the road home.',
		'The terrace'      => 'The terrace catches the last sun of the day. Its railing is made of thin steel bars, so you see through it when you sit down.',
		'The handover'     => 'The keys came with the drawings, a list of who to call and a date for our visit after the first winter.',
	] as $title => $text ) {
		$article .= '<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">' . $title . '</h2><!-- /wp:heading --><!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>We wrote one page after every visit: what was done, what comes next and what needs a decision. The client could read it in two minutes.</p><!-- /wp:paragraph -->';
	}

	$quote = [ 'accent' => $walnut, 'accentDeep' => '#5f493a', 'buttonText' => '#ffffff', 'radius' => '4px', 'deliveryWhatsapp' => false, 'estimatorLabel' => 'First estimate' ];
	$field = static function ( $id, $type, $label, $step, $more = [] ) {
		return $more + [ 'id' => $id, 'type' => $type, 'label' => $label, 'step' => $step, 'placeholder' => '', 'required' => false, 'options' => '', 'width' => '100' ];
	};

	return [
		'before-after' => rawnaq_shots_section(
			'Ridge House',
			'From the drawing to the building',
			rawnaq_shots_block(
				'before-after',
				[
					'beforeUrl'   => content_url( 'uploads/house-drawing.webp' ),
					'beforeAlt'   => 'Line drawing of the house',
					'beforeLabel' => 'Drawing',
					'afterUrl'    => $img( 'hill' ),
					'afterAlt'    => 'The finished house',
					'afterLabel'  => 'Building',
					'ratio'       => '16/9',
					'position'    => 52,
				]
			)
		),
		'quote-form'   => rawnaq_shots_section(
			'Start a project',
			'Tell us what you would like to build',
			rawnaq_shots_block(
				'smart-form',
				$quote + [
					'formLabel'   => 'Quote request',
					'submitLabel' => 'Send the request',
					'estimator'   => true,
					'fieldsJson'  => wp_json_encode(
						[
							$field( 'type', 'cards', 'What are you planning?', 1, [ 'required' => true, 'options' => "New house ($180,000)\nExtension ($60,000)\nInterior ($35,000)" ] ),
							$field( 'stage', 'select', 'Where are you now?', 1, [ 'width' => '50', 'options' => "We have a plot\nWe are looking for a plot\nWe own the building" ] ),
							$field( 'area', 'slider', 'Size', 1, [ 'width' => '50', 'min' => 40, 'max' => 400, 'step_val' => 10, 'defaultValue' => '180', 'unit_suffix' => ' m²' ] ),
							$field( 'brief', 'textarea', 'What matters most to you?', 2 ),
							$field( 'drawings', 'file', 'Drawings or photos', 2, [ 'maxMb' => 10, 'accept' => '.pdf,.jpg,.png,.zip', 'helpText' => 'PDF, JPG, PNG or ZIP, up to 10 MB' ] ),
							$field( 'sign', 'signature', 'Signature', 2 ),
							$field( 'name', 'text', 'Your name', 3, [ 'required' => true, 'width' => '50' ] ),
							$field( 'email', 'email', 'Email', 3, [ 'required' => true, 'width' => '50' ] ),
						]
					),
				]
			)
		),
		'bento'        => rawnaq_shots_section(
			'The studio',
			'Small on purpose',
			rawnaq_shots_block(
				'bento-grid',
				[
					'rowHeight'    => 170,
					'radius'       => 6,
					'reveal'       => false,
					'tagBg'        => '#efede8',
					'tagColor'     => $ink,
					'titleColor'   => $ink,
					'subColor'     => '#6b6762',
					'iconColor'    => $walnut,
					'statColor'    => $ink,
					'cellBorder'   => '#e5e2db',
					'featuredFrom' => '#2a2623',
					'featuredTo'   => '#2a2623',
					'cellsJson'    => rawnaq_shots_list(
						[ 'type', 'col', 'row', 'tag', 'title', 'subtitle', 'image', 'stat', 'icon' ],
						[
							[ 'image', 2, 2, 'Homes', 'Ridge House', 'A white house at the top of the ridge.', $img( 'hill' ), '', '' ],
							[ 'featured', 2, 1, '', 'We draw slowly, so that you can build once', 'Every project starts on site, with a notebook.', '', '', '' ],
							[ 'stat', 1, 1, '', '', 'drawings for one good house', '', '64', '' ],
							[ 'text', 1, 1, '', 'One phone number', 'The person who draws is the person who answers.', '', '', '' ],
							[ 'text', 1, 1, '', 'A page a week', 'What was done, and what comes next.', '', '', '' ],
							[ 'stat', 1, 1, '', '', 'people around one long table', '', '6', '' ],
							[ 'image', 2, 1, 'Interiors', 'Arch Room', '', $img( 'interior' ), '', '' ],
						],
						[ 'video' => '', 'suffix' => '', 'prefix' => '', 'link' => '' ]
					),
				]
			)
		),
		'flow-chart'   => rawnaq_shots_section(
			'Who does what',
			'One person answers for the whole house',
			rawnaq_shots_block(
				'flow-chart',
				[
					'avatarBg'        => '#efede8',
					'avatarIconColor' => $ink,
					'accentColor'     => $walnut,
					'rootColorFrom'   => '#2a2623',
					'rootColorTo'     => '#2a2623',
					'lineColor'       => '#cfcac2',
					'nodeRadius'      => 6,
					'nodesJson'       => rawnaq_shots_list(
						[ 'id', 'parent', 'title', 'role', 'icon' ],
						[
							[ 'a', '', 'Design lead', 'Signs every drawing', '1' ],
							[ 'b', 'a', 'Architecture', 'Plans and permits', '2' ],
							[ 'c', 'a', 'Interiors', 'Rooms and materials', '3' ],
							[ 'd', 'a', 'Site', 'Weekly visits', '4' ],
							[ 'e', 'b', 'Model room', 'Scale models', '5' ],
							[ 'g', 'c', 'Samples', 'Stone, wood, paint', '6' ],
							[ 'f', 'd', 'Handover', 'Keys and papers', '7' ],
						],
						[ 'detail' => '', 'image' => '', 'link' => '', 'decision' => false, 'x' => 40, 'y' => 5 ]
					),
				]
			)
		),
		'hub-diagram'  => rawnaq_shots_section(
			'How we work together',
			'Everyone around the same drawing',
			rawnaq_shots_block(
				'hub-diagram',
				[
					'centerTitle'    => 'One house',
					'centerSubtitle' => "Everyone who\nworks on it",
					'lineColor'      => '#cfcac2',
					'seg1Color'      => $walnut,
					'seg2Color'      => '#b9ab9d',
					'seg3Color'      => '#3a3633',
					'topNodesJson'   => rawnaq_shots_list( [ 'label', 'icon' ], [ [ 'Architect', 'dashicons-art' ], [ 'Engineer', 'dashicons-admin-tools' ], [ 'Interior', 'dashicons-admin-home' ], [ 'Planning office', 'dashicons-clipboard' ] ], $node ),
					'botNodesJson'   => rawnaq_shots_list( [ 'label', 'icon' ], [ [ 'Quantities', 'dashicons-list-view' ], [ 'Drawings', 'dashicons-portfolio' ], [ 'Site', 'dashicons-hammer' ], [ 'Handover', 'dashicons-admin-network' ] ], $node ),
				]
			)
		),
		'article'      => '<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"3.5rem"}}}} --><h1 class="wp-block-heading" style="margin-top:3.5rem">The house on the ridge</h1><!-- /wp:heading -->'
			. $article . rawnaq_shots_block( 'scroll-progress-toc', [ 'accent' => $walnut, 'accentDeep' => '#2a2623', 'tocPosition' => 'floating', 'align' => '' ] ),
		'dock'         => '<!-- wp:cover {"url":"' . $img( 'library' ) . '","dimRatio":30,"minHeight":100,"minHeightUnit":"vh","align":"full"} --><div class="wp-block-cover alignfull" style="min-height:100vh"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-30 has-background-dim"></span><img class="wp-block-cover__image-background" alt="" src="' . $img( 'library' ) . '" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:heading {"textAlign":"center","style":{"typography":{"fontSize":"4rem"}}} --><h2 class="wp-block-heading has-text-align-center" style="font-size:4rem">A reading room behind timber fins</h2><!-- /wp:heading --></div></div><!-- /wp:cover -->'
			. rawnaq_shots_block(
				'floating-dock',
				[
					'dockBg'    => 'rgba(255,255,255,0.85)',
					'iconColor' => $ink,
					'itemsJson' => rawnaq_shots_list(
						[ 'label', 'icon' ],
						[ [ 'Home', 'dashicons-admin-home' ], [ 'Projects', 'dashicons-portfolio' ], [ 'Visit us', 'dashicons-location' ], [ 'Call us', 'dashicons-phone' ], [ 'Write to us', 'dashicons-email-alt' ] ],
						[ 'link' => '#', 'target' => '_self', 'badge' => '', 'color' => $walnut ]
					),
				]
			),
		'whatsapp'     => '%%STUDIO%%' . rawnaq_shots_block(
			'floating-dock',
			[
				'whatsappMode'   => true,
				'positionWa'     => 'right',
				'agentsJson'     => rawnaq_shots_list(
					[ 'name', 'role', 'number' ],
					[ [ 'Design', 'New houses and extensions', '15550100101' ], [ 'Interiors', 'Rooms, colours and samples', '15550100102' ], [ 'On site', 'Projects under construction', '15550100103' ] ],
					[ 'avatar' => '', 'msg' => 'Hello, I am writing from {pageTitle}.' ]
				),
				'defaultMsg'     => 'Hello, I am writing from {pageTitle}.',
				'secCall'        => '+15550100101',
				'secEmail'       => 'hello@example.com',
				'greetingText'   => '',
				'scheduleJson'   => wp_json_encode( array_fill_keys( [ 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ], [ 'enabled' => true, 'open' => '00:00', 'close' => '23:59' ] ) ),
			]
		),
	];
}

function rawnaq_shots_seed() {
	// The site is filled once.
	if ( get_option( 'rawnaq_shots' ) ) {
		return get_option( 'rawnaq_shots' );
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	update_option( 'blogname', 'Ridge Studio' );
	update_option( 'blogdescription', 'Architecture and interiors' );
	update_option( 'admin_email', 'hello@example.com' );
	update_option( 'timezone_string', 'UTC' );
	wp_update_user( [ 'ID' => 1, 'display_name' => 'Studio' ] );
	copy( RAWNAQ_PATH . 'bin/screenshots/house-drawing.webp', wp_upload_dir()['basedir'] . '/house-drawing.webp' );
	$settings            = (array) get_option( 'rawnaq_settings', [] );
	$settings['project_pages'] = true;
	update_option( 'rawnaq_settings', $settings );

	// The whole architecture site, as the library adds it.
	$items = Rawnaq_Library::get_items();
	$site  = new WP_REST_Request( 'GET', '/rawnaq/v1/library' );
	$found = rest_do_request( $site )->get_data();
	$by_id = array_column( $found, null, 'id' );
	$pages = [];
	foreach ( $items['architecture-site']['pages'] as $key => $page ) {
		$pages[ $key ] = $by_id[ $page['template'] ]['content'];
	}
	$add = new WP_REST_Request( 'POST', '/rawnaq/v1/library/site' );
	$add->set_param( 'id', 'architecture-site' );
	$add->set_param( 'front', true );
	$add->set_param( 'contents', $pages );
	$added = rest_do_request( $add );
	$out   = [ 'site' => $added->get_data() ];

	// Projects under Rawnaq > Case Studies.
	$media = [];
	foreach ( [ 'hill', 'court', 'library', 'fins', 'reading', 'stair', 'interior', 'pavilion', 'tower' ] as $name ) {
		$file           = wp_upload_bits( $name . '.webp', null, file_get_contents( RAWNAQ_PATH . "assets/img/library/$name.webp" ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$media[ $name ] = wp_insert_attachment( [ 'post_mime_type' => 'image/webp', 'post_title' => ucfirst( $name ), 'post_status' => 'inherit' ], $file['file'] );
		wp_update_attachment_metadata( $media[ $name ], wp_generate_attachment_metadata( $media[ $name ], $file['file'] ) );
	}
	foreach ( [
		[ 'Drum Hall', 'pavilion', 'Culture', '640 m²', '2023', 'Two round halls for music, wrapped in curved metal panels.', [ 'stair' ] ],
		[ 'Garden Tower', 'tower', 'Housing', '9,600 m²', '2023', 'Thirty flats, each with a balcony deep enough for a table.', [ 'stair' ] ],
		[ 'Courtyard School', 'court', 'Education', '1,850 m²', '2024', 'Six classrooms around a yard with one tree in the middle.', [ 'reading' ] ],
		[ 'Ridge House', 'hill', 'Homes', '420 m²', '2025', 'A white house at the top of the ridge, with few windows and thick walls.', [ 'interior', 'stair' ] ],
		[ 'Fin Library', 'library', 'Public', '3,200 m²', '2024', 'A reading room that glows behind timber fins.', [ 'fins', 'reading', 'stair' ] ],
	] as $i => $project ) {
		$id = wp_insert_post(
			[
				'post_type'    => 'rawnaq_case_study',
				'post_status'  => 'publish',
				'post_date'    => gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * ( 9 - $i ) ),
				'post_title'   => $project[0],
				'post_excerpt' => $project[5],
				'post_content' => '<!-- wp:paragraph --><p>The fins turn with the sun path: open to the north, closed to the west. On a winter morning the light reaches the last table, and in July the room stays cool without curtains.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>We built a piece of the wall at full size first and left it outside for a year.</p><!-- /wp:paragraph -->',
			]
		);
		set_post_thumbnail( $id, $media[ $project[1] ] );
		wp_set_object_terms( $id, $project[2], 'rawnaq_cs_sector' );
		update_post_meta( $id, '_rawnaq_cs_size', $project[3] );
		update_post_meta( $id, '_rawnaq_cs_year', $project[4] );
		update_post_meta( $id, '_rawnaq_cs_services', 'Architecture, Site supervision' );
		update_post_meta(
			$id,
			'_rawnaq_cs_gallery',
			implode(
				"\n",
				array_map(
					static function ( $name ) use ( $media ) {
						return wp_get_attachment_url( $media[ $name ] );
					},
					$project[6]
				)
			)
		);
		$out['projects'][ $project[0] ] = [ 'id' => $id, 'link' => get_permalink( $id ) ];
	}

	// Pages that show one widget.
	foreach ( rawnaq_shots_pages() as $key => $content ) {
		$content                = str_replace( '%%STUDIO%%', $by_id['hero-split']['content'], $content );
		$id                     = wp_insert_post( wp_slash( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => ucfirst( str_replace( '-', ' ', $key ) ), 'post_content' => $content, 'page_template' => 'page-no-title' ] ) );
		$out['pages'][ $key ]   = [ 'id' => $id, 'link' => get_permalink( $id ) ];
	}
	foreach ( [ 'projects-grid', 'process-story', 'process-timeline', 'calculator', 'services-cards' ] as $key ) {
		$id                   = wp_insert_post( wp_slash( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $by_id[ $key ]['title'], 'post_content' => $by_id[ $key ]['content'], 'page_template' => 'page-no-title' ] ) );
		$out['pages'][ $key ] = [ 'id' => $id, 'link' => get_permalink( $id ) ];
	}

	// A page made with Elementor, where it is installed.
	if ( defined( 'ELEMENTOR_VERSION' ) ) {
		$id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Ridge House' ] );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $id, '_wp_page_template', 'elementor_canvas' );
		update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
		update_post_meta(
			$id,
			'_elementor_data',
			wp_slash(
				wp_json_encode(
					[
						[
							'id'       => 'c000001',
							'elType'   => 'container',
							'settings' => [ 'padding' => [ 'unit' => 'px', 'top' => '56', 'right' => '40', 'bottom' => '56', 'left' => '40', 'isLinked' => false ], 'background_background' => 'classic', 'background_color' => '#f9f8f6' ],
							'elements' => [
								[ 'id' => 'h000001', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => [ 'title' => 'From the drawing to the building', 'title_color' => '#1f2221', 'typography_typography' => 'custom', 'typography_font_weight' => '500', 'typography_font_size' => [ 'unit' => 'px', 'size' => 40 ] ], 'elements' => [] ],
								[ 'id' => 'w000001', 'elType' => 'widget', 'widgetType' => 'rawnaq_before_after', 'settings' => [ 'before' => [ 'url' => content_url( 'uploads/house-drawing.webp' ) ], 'before_label' => 'Drawing', 'after' => [ 'url' => wp_get_attachment_url( $media['hill'] ), 'id' => $media['hill'] ], 'after_label' => 'Building', 'ratio' => '16/9' ], 'elements' => [] ],
							],
						],
					]
				)
			)
		);
		$out['pages']['elementor'] = [ 'id' => $id, 'link' => get_permalink( $id ) ];
	}

	// Answers to the form. The people do not exist.
	foreach ( [
		[ 'Sample Person One', 'one@example.com', 'Interior', '90' ],
		[ 'Sample Person Two', 'two@example.com', 'Extension', '60' ],
		[ 'Sample Person Three', 'three@example.com', 'New house', '240' ],
		[ 'Sample Person Four', 'four@example.com', 'New house', '180' ],
	] as $i => $entry ) {
		$values = [ 'name' => $entry[0], 'email' => $entry[1], 'type' => $entry[2], 'area' => $entry[3] ];
		$id     = wp_insert_post( [ 'post_type' => 'rawnaq_sf_entry', 'post_status' => 'private', 'post_title' => 'Inquiry from ' . $entry[0], 'post_content' => '', 'post_date' => gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS * ( 60 - $i * 17 ) ) ] );
		foreach ( [ 'email' => $entry[1], 'form_label' => 'Quote request', 'form_id' => 'quote-request', 'values' => $values, 'unread' => $i > 1 ? '1' : '', 'channels' => [ 'email' => true, 'whatsapp' => false ] ] as $key => $value ) {
			update_post_meta( $id, '_rawnaq_sf_' . $key, $value );
		}
	}
	update_option( 'rawnaq_sf_registered_forms', [ 'quote-request' => 'Quote request' ], false );
	flush_rewrite_rules();
	update_option( 'rawnaq_shots', $out, false );
	return $out;
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'rawnaq-shots/v1',
			'/seed',
			[
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => 'rawnaq_shots_seed',
			]
		);
	}
);
