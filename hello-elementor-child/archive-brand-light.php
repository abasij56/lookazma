<?php
/**
 * Light brands CPT archive – Timber entry (/brands/).
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Timber\Timber' )
	|| ! class_exists( 'Hello_Elementor_Child_Custom_Brands_Archive' )
	|| ! class_exists( 'Hello_Elementor_Child_Brand_Cpt' )
) {
	status_header( 500 );
	wp_die( esc_html__( 'Timber یا تمپلیت آرشیو برند در دسترس نیست.', 'hello-elementor-child' ) );
}

$context = \Timber\Timber::context();
if ( class_exists( 'Hello_Elementor_Child_Light_Product_Template' ) ) {
	$context = array_merge( $context, Hello_Elementor_Child_Light_Product_Template::get_chrome_context() );
}

ob_start();
language_attributes();
$context['html_language_attributes'] = trim( ob_get_clean() );
$context['body_class']               = implode( ' ', get_body_class( 'lk-light-product lk-light-brands-archive lz-chrome' ) );

$css_file = HELLO_ELEMENTOR_CHILD_PATH . 'assets/css/archive-light-product.css';
$context['light_css_url'] = HELLO_ELEMENTOR_CHILD_URI . 'assets/css/archive-light-product.css';
$context['light_css_ver'] = file_exists( $css_file ) ? (string) filemtime( $css_file ) : HELLO_ELEMENTOR_CHILD_VERSION;

$brands_css = HELLO_ELEMENTOR_CHILD_PATH . 'assets/css/archive-light-brands.css';
$context['brands_css_url'] = HELLO_ELEMENTOR_CHILD_URI . 'assets/css/archive-light-brands.css';
$context['brands_css_ver'] = file_exists( $brands_css ) ? (string) filemtime( $brands_css ) : HELLO_ELEMENTOR_CHILD_VERSION;

$breadcrumb_html = function_exists( 'hello_elementor_child_get_breadcrumb_html' )
	? hello_elementor_child_get_breadcrumb_html()
	: '';

$hero_image = apply_filters(
	'lk_brands_archive_hero_image_url',
	'https://lookazma.com/wp-content/uploads/2025/12/banner-0223.webp'
);
if ( ! is_string( $hero_image ) ) {
	$hero_image = '';
}

$context['brands_archive'] = array(
	'title'           => __( 'شرکت ها', 'hello-elementor-child' ),
	'hero_image_url'  => $hero_image,
	'breadcrumb_html' => $breadcrumb_html,
	'cards'           => Hello_Elementor_Child_Custom_Brands_Archive::get_brand_cards(),
);

Hello_Elementor_Child_Custom_Brands_Archive::enqueue_light_assets();

echo '<!-- LK-LIGHT-BRANDS-ARCHIVE-ACTIVE -->' . "\n";

\Timber\Timber::render( 'woo/archive-brands.twig', $context );
