<?php
/**
 * Template library page. Registered in templates/library.php.
 *
 * @package Rawnaq
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( [ 'hero-horizon', 'statement', 'projects-grid', 'services-index', 'process-story', 'numbers', 'quote', 'faq', 'contact' ] as $rawnaq_section ) {
	include RAWNAQ_PATH . 'templates/sections/' . $rawnaq_section . '.php';
}
