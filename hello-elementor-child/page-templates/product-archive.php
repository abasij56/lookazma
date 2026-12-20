<?php
/**
 * Template Name: Product Archive Template
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$listing = trailingslashit( get_stylesheet_directory() ) . 'woocommerce/archive-light-product.php';
if ( file_exists( $listing ) ) {
	include $listing;
	return;
}

get_header();
if ( have_posts() ) {
	while ( have_posts() ) {
		the_post();
		the_content();
	}
}
get_footer();
