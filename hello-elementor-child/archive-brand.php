<?php
/**
 * Brands CPT archive wrapper — prefers light template.
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$light = HELLO_ELEMENTOR_CHILD_PATH . 'archive-brand-light.php';
if ( file_exists( $light ) ) {
	include $light;
	return;
}

status_header( 500 );
wp_die( esc_html__( 'تمپلیت آرشیو برند یافت نشد.', 'hello-elementor-child' ) );
