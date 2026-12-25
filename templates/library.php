<?php
/**
 * The templates in the plugin: one entry for each file in sections/ and pages/,
 * and for each site made of those pages.
 *
 * modules: the Rawnaq modules whose blocks the template uses.
 * pages:   the pages of a site by key, the home page first. A link to #key in a
 *          template leads to that page once the site is added.
 * menu:    the keys in the site's menu.
 * parts:   the files in parts/ with the site's header and footer.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [
	'architecture-site'     => [
		'type'        => 'site',
		'category'    => 'architecture',
		'title'       => __( 'Architecture studio', 'rawnaq' ),
		'description' => __( 'Seven pages with a menu, header and footer, for a studio that shows its work and its way of working.', 'rawnaq' ),
		'keywords'    => 'architect interior house portfolio full site',
		'modules'     => [ 'case-study-grid', 'material-calc', 'scroll-story', 'scroll-timeline', 'smart-form' ],
		'pages'       => [
			'home'     => [
				'template' => 'architecture-studio',
				'title'    => __( 'Home', 'rawnaq' ),
			],
			'studio'   => [
				'template' => 'architecture-about',
				'title'    => __( 'Studio', 'rawnaq' ),
			],
			'services' => [
				'template' => 'architecture-services',
				'title'    => __( 'Services', 'rawnaq' ),
			],
			'projects' => [
				'template' => 'architecture-projects',
				'title'    => __( 'Projects', 'rawnaq' ),
			],
			'project'  => [
				'template' => 'architecture-project',
				'title'    => __( 'Fin Library', 'rawnaq' ),
				'parent'   => 'projects',
			],
			'process'  => [
				'template' => 'architecture-process',
				'title'    => __( 'Process', 'rawnaq' ),
			],
			'contact'  => [
				'template' => 'architecture-contact',
				'title'    => __( 'Contact', 'rawnaq' ),
			],
		],
		'menu'        => [ 'projects', 'services', 'process', 'studio', 'contact' ],
		'parts'       => [
			'header' => 'architecture-header',
			'footer' => 'architecture-footer',
		],
	],
	'architecture-studio'   => [
		'type'        => 'page',
		'category'    => 'architecture',
		'title'       => __( 'Architecture studio: home', 'rawnaq' ),
		'description' => __( 'Hero, studio, projects, services, process, figures, client’s words, questions and contact.', 'rawnaq' ),
		'keywords'    => 'architect interior house portfolio landing',
		'modules'     => [ 'case-study-grid', 'scroll-story', 'smart-form' ],
	],
	'architecture-about'    => [
		'type'        => 'page',
		'category'    => 'architecture',
		'title'       => __( 'Architecture studio: studio', 'rawnaq' ),
		'description' => __( 'Principles, story, team and open positions.', 'rawnaq' ),
		'keywords'    => 'architect interior about people team jobs',
	],
	'architecture-services' => [
		'type'        => 'page',
		'category'    => 'architecture',
		'title'       => __( 'Architecture studio: services', 'rawnaq' ),
		'description' => __( 'Four services with pictures, how you charge and a material calculator.', 'rawnaq' ),
		'keywords'    => 'architect interior offer price fees',
		'modules'     => [ 'material-calc' ],
	],
	'architecture-projects' => [
		'type'        => 'page',
		'category'    => 'architecture',
		'title'       => __( 'Architecture studio: projects', 'rawnaq' ),
		'description' => __( 'Projects with a filter, one featured story and a list of earlier work.', 'rawnaq' ),
		'keywords'    => 'architect interior portfolio work case study',
		'modules'     => [ 'case-study-grid' ],
	],
	'architecture-project'  => [
		'type'        => 'page',
		'category'    => 'architecture',
		'title'       => __( 'Architecture studio: one project', 'rawnaq' ),
		'description' => __( 'The story of one building with facts, pictures and a drawing that explains it.', 'rawnaq' ),
		'keywords'    => 'architect interior case study portfolio detail',
	],
	'architecture-process'  => [
		'type'        => 'page',
		'category'    => 'architecture',
		'title'       => __( 'Architecture studio: process', 'rawnaq' ),
		'description' => __( 'A timeline, who does what at each stage and common questions.', 'rawnaq' ),
		'keywords'    => 'architect interior steps timeline faq',
		'modules'     => [ 'scroll-timeline' ],
	],
	'architecture-contact'  => [
		'type'        => 'page',
		'category'    => 'architecture',
		'title'       => __( 'Architecture studio: contact', 'rawnaq' ),
		'description' => __( 'Form, address, what happens next and how to find you.', 'rawnaq' ),
		'keywords'    => 'architect interior form address visit',
		'modules'     => [ 'smart-form' ],
	],
	'hero-horizon'          => [
		'category'    => 'hero',
		'title'       => __( 'Hero with a wide picture', 'rawnaq' ),
		'description' => __( 'One picture over the full screen, with a large heading at the bottom.', 'rawnaq' ),
		'keywords'    => 'cover banner header image',
	],
	'hero-split'            => [
		'category'    => 'hero',
		'title'       => __( 'Hero with a tall picture', 'rawnaq' ),
		'description' => __( 'Heading and buttons on the left, a tall picture on the right.', 'rawnaq' ),
		'keywords'    => 'banner header two columns',
	],
	'statement'             => [
		'category'    => 'about',
		'title'       => __( 'Studio statement', 'rawnaq' ),
		'description' => __( 'A large opening sentence, a picture and how you work.', 'rawnaq' ),
		'keywords'    => 'about intro story',
	],
	'team'                  => [
		'category'    => 'about',
		'title'       => __( 'Team', 'rawnaq' ),
		'description' => __( 'The people, their roles and a picture of the studio. No portraits needed.', 'rawnaq' ),
		'keywords'    => 'people staff about',
	],
	'services-index'        => [
		'category'    => 'services',
		'title'       => __( 'Services as a list', 'rawnaq' ),
		'description' => __( 'Numbered lines with what you do and what the client gets.', 'rawnaq' ),
		'keywords'    => 'offer table',
	],
	'services-cards'        => [
		'category'    => 'services',
		'title'       => __( 'Services as picture cards', 'rawnaq' ),
		'description' => __( 'Three tall cards that lean towards the pointer.', 'rawnaq' ),
		'keywords'    => 'offer tilt card',
		'modules'     => [ 'tilt-card' ],
	],
	'projects-grid'         => [
		'category'    => 'projects',
		'title'       => __( 'Projects with a filter', 'rawnaq' ),
		'description' => __( 'Five projects in a grid. A click opens the story of a project.', 'rawnaq' ),
		'keywords'    => 'portfolio case study work gallery',
		'modules'     => [ 'case-study-grid' ],
	],
	'project-feature'       => [
		'category'    => 'projects',
		'title'       => __( 'One featured project', 'rawnaq' ),
		'description' => __( 'A wide picture, the short story and a table of facts.', 'rawnaq' ),
		'keywords'    => 'portfolio case study work',
	],
	'process-story'         => [
		'category'    => 'process',
		'title'       => __( 'Process as a scroll story', 'rawnaq' ),
		'description' => __( 'Four stages. The picture stays and changes while the visitor reads.', 'rawnaq' ),
		'keywords'    => 'steps how it works',
		'modules'     => [ 'scroll-story' ],
	],
	'process-timeline'      => [
		'category'    => 'process',
		'title'       => __( 'Project timeline', 'rawnaq' ),
		'description' => __( 'A project month by month, on a line that fills while scrolling.', 'rawnaq' ),
		'keywords'    => 'steps schedule how it works',
		'modules'     => [ 'scroll-timeline' ],
	],
	'numbers'               => [
		'category'    => 'trust',
		'title'       => __( 'A project in numbers', 'rawnaq' ),
		'description' => __( 'Four figures on a dark band.', 'rawnaq' ),
		'keywords'    => 'stats figures facts',
	],
	'quote'                 => [
		'category'    => 'trust',
		'title'       => __( 'Client’s words', 'rawnaq' ),
		'description' => __( 'One large quote beside a picture of the project.', 'rawnaq' ),
		'keywords'    => 'testimonial review',
	],
	'calculator'            => [
		'category'    => 'tools',
		'title'       => __( 'Material calculator', 'rawnaq' ),
		'description' => __( 'Visitors work out concrete, bricks, tiles, paint and steel.', 'rawnaq' ),
		'keywords'    => 'estimate quantity tool',
		'modules'     => [ 'material-calc' ],
	],
	'faq'                   => [
		'category'    => 'faq',
		'title'       => __( 'Questions and answers', 'rawnaq' ),
		'description' => __( 'Five answers that open with a click.', 'rawnaq' ),
		'keywords'    => 'faq accordion help',
	],
	'cta-band'              => [
		'category'    => 'contact',
		'title'       => __( 'Call to action with a picture', 'rawnaq' ),
		'description' => __( 'A large question and one button over a picture.', 'rawnaq' ),
		'keywords'    => 'cta banner button',
	],
	'contact'               => [
		'category'    => 'contact',
		'title'       => __( 'Contact with a form', 'rawnaq' ),
		'description' => __( 'Contact details and a short form. Messages go to your email.', 'rawnaq' ),
		'keywords'    => 'form email phone address',
		'modules'     => [ 'smart-form' ],
	],
];
