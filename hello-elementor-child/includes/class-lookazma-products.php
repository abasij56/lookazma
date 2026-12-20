<?php
/**
 * Lookazma Products — Elementor listing widget + filter handshake.
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Elementor products grid widget.
 */
final class Hello_Elementor_Child_Lookazma_Products {

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'init', array( __CLASS__, 'register_assets' ), 20 );
	}

	/**
	 * Register Elementor category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Manager.
	 */
	public static function register_category( $elements_manager ): void {
		if ( ! is_object( $elements_manager ) || ! method_exists( $elements_manager, 'add_category' ) ) {
			return;
		}
		$elements_manager->add_category(
			'lookazma',
			array(
				'title' => 'Lookazma',
				'icon'  => 'fa fa-plug',
			)
		);
	}

	/**
	 * Register the widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Manager.
	 */
	public static function register_widget( $widgets_manager ): void {
		$widget_file = HELLO_ELEMENTOR_CHILD_PATH . 'includes/elementor/widgets/class-lookazma-products-widget.php';
		if ( ! file_exists( $widget_file ) ) {
			return;
		}
		require_once $widget_file;
		if ( class_exists( 'Hello_Elementor_Child_Lookazma_Products_Widget' ) ) {
			$widgets_manager->register( new Hello_Elementor_Child_Lookazma_Products_Widget() );
		}
	}

	/**
	 * Register front-end assets.
	 */
	public static function register_assets(): void {
		$css      = HELLO_ELEMENTOR_CHILD_PATH . 'assets/css/lookazma-products.css';
		$shop_css = HELLO_ELEMENTOR_CHILD_PATH . 'assets/css/archive-product-shop-cards.css';

		$deps = array( HELLO_ELEMENTOR_CHILD_VAZIRMATN_HANDLE );
		if ( file_exists( $shop_css ) ) {
			wp_register_style(
				'lk-archive-shop-cards',
				HELLO_ELEMENTOR_CHILD_URI . 'assets/css/archive-product-shop-cards.css',
				array(),
				(string) filemtime( $shop_css )
			);
			$deps[] = 'lk-archive-shop-cards';
		}

		if ( file_exists( $css ) ) {
			wp_register_style(
				'lk-lookazma-products',
				HELLO_ELEMENTOR_CHILD_URI . 'assets/css/lookazma-products.css',
				$deps,
				(string) filemtime( $css )
			);
		}
	}

	/**
	 * Enqueue assets when the widget renders.
	 */
	public static function enqueue_assets(): void {
		wp_enqueue_style( 'lk-lookazma-products' );
		if ( function_exists( 'wp_enqueue_script' ) ) {
			wp_enqueue_script( 'wc-add-to-cart' );
		}
	}

	/**
	 * Whether Elementor is editing or previewing a canvas.
	 */
	public static function is_elementor_canvas(): bool {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}
		$plugin = \Elementor\Plugin::$instance;
		if ( isset( $plugin->editor ) && method_exists( $plugin->editor, 'is_edit_mode' ) && $plugin->editor->is_edit_mode() ) {
			return true;
		}
		if ( isset( $plugin->preview ) && method_exists( $plugin->preview, 'is_preview_mode' ) && $plugin->preview->is_preview_mode() ) {
			return true;
		}
		return false;
	}

	/**
	 * Query products for the widget (current archive + active filters).
	 *
	 * @param int $per_page Cards per page.
	 * @param int $paged    Page number.
	 */
	public static function query_products( int $per_page, int $paged = 1 ): WP_Query {
		$per_page = max( 1, $per_page );
		$paged    = max( 1, $paged );

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
		);

		$use_archive_scope = ! self::is_elementor_canvas()
			|| ( function_exists( 'is_shop' ) && is_shop() )
			|| ( function_exists( 'is_product_category' ) && is_product_category() )
			|| ( function_exists( 'is_product_tag' ) && is_product_tag() )
			|| is_tax( 'product_cat' )
			|| is_tax( 'product_tag' )
			|| ( class_exists( 'Hello_Elementor_Child_Archive_Product_Filter' )
				&& Hello_Elementor_Child_Archive_Product_Filter::is_product_search_context() );

		if ( $use_archive_scope ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term && in_array( $term->taxonomy, array( 'product_cat', 'product_tag' ), true ) ) {
				$args['tax_query'] = array(
					array(
						'taxonomy'         => $term->taxonomy,
						'field'            => 'term_id',
						'terms'            => array( (int) $term->term_id ),
						'include_children' => ( 'product_cat' === $term->taxonomy ),
					),
				);
			}

			if ( class_exists( 'Hello_Elementor_Child_Archive_Product_Filter' )
				&& Hello_Elementor_Child_Archive_Product_Filter::is_product_search_context()
			) {
				$search = trim( (string) get_search_query( false ) );
				if ( '' !== $search ) {
					$args['s'] = $search;
				}
			}

			if ( class_exists( 'Hello_Elementor_Child_Archive_Product_Filter' ) ) {
				$args = Hello_Elementor_Child_Archive_Product_Filter::apply_fragments_to_args( $args );
			}
		}

		return new WP_Query( $args );
	}
}
