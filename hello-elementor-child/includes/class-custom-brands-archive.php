<?php
/**
 * Light brands CPT archive — /brands/ listing with hero + card grid.
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Forces the brand post-type archive onto the Timber light template.
 */
final class Hello_Elementor_Child_Custom_Brands_Archive {

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_filter( 'timber/locations', array( __CLASS__, 'add_timber_locations' ) );

		add_filter( 'woocommerce_get_breadcrumb', array( __CLASS__, 'filter_breadcrumb' ), 20 );

		add_filter( 'archive_template', array( __CLASS__, 'filter_archive_template' ), PHP_INT_MAX );
		add_filter( 'archive_template_hierarchy', array( __CLASS__, 'filter_archive_template_hierarchy' ), PHP_INT_MAX );
		add_action( 'template_redirect', array( __CLASS__, 'unhook_elementor_chrome' ), -6 );
		add_action( 'template_redirect', array( __CLASS__, 'force_light_template' ), -1 );
		add_filter( 'template_include', array( __CLASS__, 'maybe_use_custom_template' ), PHP_INT_MAX );
		add_filter( 'elementor/theme/need_override_location', array( __CLASS__, 'disable_elementor_locations' ), PHP_INT_MAX, 2 );
		add_filter( 'elementor/theme/get_location_templates', array( __CLASS__, 'remove_popup_templates' ), PHP_INT_MAX, 2 );
		add_filter( 'elementor/theme/get_location_templates/popup', array( __CLASS__, 'deny_popup_templates' ), PHP_INT_MAX );
		add_filter( 'elementor/frontend/builder_content_data', array( __CLASS__, 'empty_popup_builder_data' ), PHP_INT_MAX, 2 );
		add_action( 'wp_footer', array( __CLASS__, 'unhook_elementor_popups' ), 0 );
		add_filter( 'jet-theme-core/template-include', array( __CLASS__, 'disable_jet_theme_core_template' ), PHP_INT_MAX );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_light_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dequeue_listing_assets' ), 100 );
		add_action( 'wp_print_styles', array( __CLASS__, 'dequeue_listing_assets' ), 100 );
		add_action( 'wp_print_scripts', array( __CLASS__, 'dequeue_listing_assets' ), 100 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ), 99 );
	}

	/**
	 * @param array<int, string> $locations Locations.
	 * @return array<int, string>
	 */
	public static function add_timber_locations( array $locations ): array {
		$path = HELLO_ELEMENTOR_CHILD_PATH . 'views';
		if ( ! in_array( $path, $locations, true ) ) {
			array_unshift( $locations, $path );
		}
		return $locations;
	}

	/**
	 * Whether the light brands archive is active.
	 */
	public static function is_enabled(): bool {
		if ( wp_doing_cron() || wp_doing_ajax() ) {
			return false;
		}
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		return is_post_type_archive( Hello_Elementor_Child_Brand_Cpt::POST_TYPE );
	}

	/**
	 * Archive request without relying only on is_post_type_archive() timing.
	 */
	public static function is_brands_archive_request(): bool {
		if ( wp_doing_cron() || ( is_admin() && ! wp_doing_ajax() ) ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		if ( self::is_enabled() ) {
			return true;
		}

		global $wp_query;
		if ( $wp_query instanceof WP_Query && $wp_query->is_post_type_archive( Hello_Elementor_Child_Brand_Cpt::POST_TYPE ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Light template PHP path.
	 */
	public static function get_light_template_path(): string {
		$light = HELLO_ELEMENTOR_CHILD_PATH . 'archive-brand-light.php';
		if ( file_exists( $light ) ) {
			return $light;
		}
		$native = HELLO_ELEMENTOR_CHILD_PATH . 'archive-brand.php';
		return file_exists( $native ) ? $native : $light;
	}

	/**
	 * @param array<int, string> $templates Hierarchy.
	 * @return array<int, string>
	 */
	public static function filter_archive_template_hierarchy( array $templates ): array {
		if ( ! self::is_brands_archive_request() ) {
			return $templates;
		}
		return array_values(
			array_unique(
				array_merge(
					array( 'archive-brand-light.php', 'archive-brand.php' ),
					$templates
				)
			)
		);
	}

	/**
	 * @param string $template Resolved archive template.
	 */
	public static function filter_archive_template( string $template ): string {
		if ( ! self::is_brands_archive_request() ) {
			return $template;
		}
		$custom = self::get_light_template_path();
		return file_exists( $custom ) ? $custom : $template;
	}

	/**
	 * @param array<int, array{0?: string, 1?: string}> $crumbs Crumbs.
	 * @return array<int, array{0?: string, 1?: string}>
	 */
	public static function filter_breadcrumb( array $crumbs ): array {
		if ( ! self::is_enabled() ) {
			return $crumbs;
		}

		$home_label = __( 'خانه', 'hello-elementor-child' );
		$home_url   = home_url( '/' );
		if ( isset( $crumbs[0] ) && is_array( $crumbs[0] ) ) {
			$home_label = isset( $crumbs[0][0] ) ? (string) $crumbs[0][0] : $home_label;
			$home_url   = isset( $crumbs[0][1] ) ? (string) $crumbs[0][1] : $home_url;
		}

		$shop_label = function_exists( 'hello_elementor_child_get_shop_label' )
			? hello_elementor_child_get_shop_label()
			: __( 'فروشگاه', 'hello-elementor-child' );
		$shop_url   = function_exists( 'hello_elementor_child_get_shop_url' )
			? hello_elementor_child_get_shop_url()
			: home_url( '/' );

		return array(
			array( $home_label, $home_url ),
			array( $shop_label, $shop_url ),
			array( __( 'شرکت ها', 'hello-elementor-child' ), '' ),
		);
	}

	/**
	 * Strip Elementor Theme Builder chrome.
	 */
	public static function unhook_elementor_chrome(): void {
		if ( ! self::is_brands_archive_request() ) {
			return;
		}
		foreach ( array(
			'elementor/theme/before_do_header',
			'elementor/theme/after_do_header',
			'elementor/theme/before_do_footer',
			'elementor/theme/after_do_footer',
			'elementor/theme/before_do_single',
			'elementor/theme/after_do_single',
			'elementor/theme/before_do_archive',
			'elementor/theme/after_do_archive',
			'elementor/theme/before_do_popup',
			'elementor/theme/after_do_popup',
		) as $hook ) {
			remove_all_actions( $hook );
		}
		if ( ! class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
			return;
		}
		$module = \ElementorPro\Modules\ThemeBuilder\Module::instance();
		if ( ! $module || ! method_exists( $module, 'get_locations_manager' ) ) {
			return;
		}
		$manager = $module->get_locations_manager();
		if ( ! $manager ) {
			return;
		}
		foreach ( array( 'wp_body_open', 'get_header', 'get_footer', 'wp_footer', 'wp_head' ) as $hook ) {
			remove_action( $hook, array( $manager, 'do_location' ) );
			remove_action( $hook, array( $manager, 'do_header' ) );
			remove_action( $hook, array( $manager, 'do_footer' ) );
			remove_action( $hook, array( $manager, 'print_locations' ) );
		}
	}

	/**
	 * Hard takeover before Elementor/Jet templates.
	 */
	public static function force_light_template(): void {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}
		if ( ! self::is_brands_archive_request() ) {
			return;
		}

		$custom = self::get_light_template_path();
		if ( ! file_exists( $custom ) ) {
			return;
		}

		self::unhook_elementor_chrome();
		status_header( 200 );
		include $custom;
		exit;
	}

	/**
	 * @param string $template Current template.
	 */
	public static function maybe_use_custom_template( string $template ): string {
		if ( ! self::is_brands_archive_request() ) {
			return $template;
		}
		$custom = self::get_light_template_path();
		return file_exists( $custom ) ? $custom : $template;
	}

	/**
	 * @param bool   $need     Whether Elementor should override.
	 * @param string $location Location name.
	 * @return bool
	 */
	public static function disable_elementor_locations( $need, $location = '' ) {
		return self::is_brands_archive_request() ? false : $need;
	}

	/**
	 * @param array<int, mixed> $templates Templates.
	 * @param string            $location  Location.
	 * @return array<int, mixed>
	 */
	public static function remove_popup_templates( $templates, $location = '' ) {
		if ( ! self::is_brands_archive_request() ) {
			return $templates;
		}
		return ( 'popup' === $location ) ? array() : $templates;
	}

	/**
	 * @param array<int, mixed> $templates Popup templates.
	 * @return array<int, mixed>
	 */
	public static function deny_popup_templates( $templates ) {
		return self::is_brands_archive_request() ? array() : $templates;
	}

	/**
	 * @param array<int, mixed> $data    Builder data.
	 * @param int               $post_id Post ID.
	 * @return array<int, mixed>
	 */
	public static function empty_popup_builder_data( $data, $post_id = 0 ) {
		return self::is_brands_archive_request() ? array() : $data;
	}

	/**
	 * Kill Jet Theme Core template swap.
	 *
	 * @param string $template Template path.
	 */
	public static function disable_jet_theme_core_template( $template ) {
		return self::is_brands_archive_request() ? '' : $template;
	}

	/**
	 * Unhook Elementor popup printer late.
	 */
	public static function unhook_elementor_popups(): void {
		if ( ! self::is_brands_archive_request() ) {
			return;
		}
		remove_all_actions( 'elementor/theme/before_do_popup' );
		remove_all_actions( 'elementor/theme/after_do_popup' );
	}

	/**
	 * One-line card excerpt from brand excerpt or content.
	 *
	 * @param WP_Post $brand Brand post.
	 */
	public static function get_card_excerpt( WP_Post $brand ): string {
		$excerpt = trim( (string) $brand->post_excerpt );
		if ( '' === $excerpt ) {
			$excerpt = trim( wp_strip_all_tags( (string) $brand->post_content ) );
		} else {
			$excerpt = trim( wp_strip_all_tags( $excerpt ) );
		}

		$collapsed = preg_replace( '/\s+/u', ' ', $excerpt );
		$excerpt   = is_string( $collapsed ) ? $collapsed : $excerpt;
		if ( '' === $excerpt ) {
			return '';
		}

		$max = 90;
		if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
			if ( mb_strlen( $excerpt ) > $max ) {
				return mb_substr( $excerpt, 0, $max ) . '…';
			}
			return $excerpt;
		}

		if ( strlen( $excerpt ) > $max ) {
			return substr( $excerpt, 0, $max ) . '…';
		}
		return $excerpt;
	}

	/**
	 * Build card rows for the Twig grid.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function get_brand_cards(): array {
		$cards = array();
		$query = $GLOBALS['wp_query'] ?? null;

		if ( $query instanceof WP_Query && $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$post = get_post();
				if ( ! $post instanceof WP_Post ) {
					continue;
				}
				$card = self::map_brand_card( $post );
				if ( null !== $card ) {
					$cards[] = $card;
				}
			}
			wp_reset_postdata();
			return $cards;
		}

		$posts = get_posts(
			array(
				'post_type'        => Hello_Elementor_Child_Brand_Cpt::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => -1,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);

		foreach ( $posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$card = self::map_brand_card( $post );
			if ( null !== $card ) {
				$cards[] = $card;
			}
		}

		return $cards;
	}

	/**
	 * @param WP_Post $brand Brand post.
	 * @return array<string, string>|null
	 */
	private static function map_brand_card( WP_Post $brand ): ?array {
		$link = get_permalink( $brand );
		if ( ! is_string( $link ) || '' === $link ) {
			return null;
		}

		$image_url = '';
		$image_alt = $brand->post_title;
		$thumb_id  = (int) get_post_thumbnail_id( $brand->ID );
		if ( $thumb_id > 0 ) {
			$maybe = wp_get_attachment_image_url( $thumb_id, 'medium' );
			if ( is_string( $maybe ) && '' !== $maybe ) {
				$image_url = $maybe;
			}
			$meta_alt = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
			if ( '' !== $meta_alt ) {
				$image_alt = $meta_alt;
			}
		}

		return array(
			'id'        => (string) $brand->ID,
			'title'     => $brand->post_title,
			'excerpt'   => self::get_card_excerpt( $brand ),
			'link'      => $link,
			'image_url' => $image_url,
			'image_alt' => $image_alt,
		);
	}

	/**
	 * Front-end assets.
	 */
	public static function enqueue_light_assets(): void {
		if ( ! self::is_brands_archive_request() ) {
			return;
		}

		wp_enqueue_style(
			'lk-light-product',
			HELLO_ELEMENTOR_CHILD_URI . 'assets/css/archive-light-product.css',
			array( HELLO_ELEMENTOR_CHILD_VAZIRMATN_HANDLE ),
			HELLO_ELEMENTOR_CHILD_VERSION
		);

		$brands_css = HELLO_ELEMENTOR_CHILD_PATH . 'assets/css/archive-light-brands.css';
		if ( file_exists( $brands_css ) ) {
			wp_enqueue_style(
				'lk-light-brands',
				HELLO_ELEMENTOR_CHILD_URI . 'assets/css/archive-light-brands.css',
				array( 'lk-light-product' ),
				(string) filemtime( $brands_css )
			);
		}

		$chrome_js = HELLO_ELEMENTOR_CHILD_PATH . 'assets/js/light-archive-chrome.js';
		if ( file_exists( $chrome_js ) ) {
			wp_enqueue_script(
				'lk-light-archive-chrome',
				HELLO_ELEMENTOR_CHILD_URI . 'assets/js/light-archive-chrome.js',
				array(),
				(string) filemtime( $chrome_js ),
				true
			);
		}
	}

	/**
	 * Drop Elementor/Jet chrome + listing assets.
	 */
	public static function dequeue_listing_assets(): void {
		if ( ! self::is_brands_archive_request() ) {
			return;
		}

		$style_handles = array(
			'elementor-frontend',
			'elementor-icons',
			'elementor-animations',
			'e-animations',
			'hello-elementor-theme-style',
			'hello-elementor',
			'jet-woo-builder',
			'jet-woo-builder-frontend-font',
			'jet-smart-filters',
			'jet-engine-frontend',
			'lk-archive-product-light',
			'lk-spl-css',
		);
		$script_handles = array(
			'elementor-frontend',
			'elementor-webpack-runtime',
			'elementor-frontend-modules',
			'elementor-pro-frontend',
			'webpack-pro',
			'pro-elements-handlers',
			'elementor-pro',
			'jet-woo-builder',
			'jet-smart-filters',
			'jet-engine-frontend',
			'lk-spl-js',
		);

		foreach ( $style_handles as $handle ) {
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
		}
		foreach ( $script_handles as $handle ) {
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
		}

		global $wp_styles, $wp_scripts;
		if ( $wp_styles instanceof WP_Styles ) {
			foreach ( (array) $wp_styles->queue as $handle ) {
				$h = strtolower( (string) $handle );
				if (
					false !== strpos( $h, 'elementor' )
					|| false !== strpos( $h, 'jet-woo' )
					|| false !== strpos( $h, 'jet-smart-filter' )
					|| false !== strpos( $h, 'menu-cart' )
				) {
					wp_dequeue_style( $handle );
				}
			}
		}
		if ( $wp_scripts instanceof WP_Scripts ) {
			foreach ( (array) $wp_scripts->queue as $handle ) {
				$h = strtolower( (string) $handle );
				if (
					false !== strpos( $h, 'elementor' )
					|| false !== strpos( $h, 'jet-woo' )
					|| false !== strpos( $h, 'jet-smart-filter' )
				) {
					wp_dequeue_script( $handle );
				}
			}
		}
	}

	/**
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public static function body_class( array $classes ): array {
		if ( ! self::is_brands_archive_request() ) {
			return $classes;
		}
		$classes[] = 'lk-light-product';
		$classes[] = 'lk-light-brands-archive';
		$classes[] = 'lz-chrome';
		return array_values( array_unique( $classes ) );
	}
}
