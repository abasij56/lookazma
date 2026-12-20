<?php
/**
 * Elementor widget: Lookazma Products.
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lookazma product cards grid + pagination.
 */
class Hello_Elementor_Child_Lookazma_Products_Widget extends \Elementor\Widget_Base {

	/**
	 * @return string
	 */
	public function get_name() {
		return 'lookazma_products';
	}

	/**
	 * @return string
	 */
	public function get_title() {
		return 'Lookazma Products';
	}

	/**
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products';
	}

	/**
	 * @return array<int, string>
	 */
	public function get_categories() {
		return array( 'lookazma', 'general' );
	}

	/**
	 * @return array<int, string>
	 */
	public function get_keywords() {
		return array( 'products', 'lookazma', 'shop', 'archive', 'محصول', 'کارت' );
	}

	/**
	 * @return array<int, string>
	 */
	public function get_style_depends() {
		return array( 'lk-lookazma-products' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_query',
			array(
				'label' => __( 'نمایش محصولات', 'hello-elementor-child' ),
			)
		);

		$this->add_control(
			'per_page',
			array(
				'label'   => __( 'تعداد کارت در هر صفحه', 'hello-elementor-child' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 48,
				'step'    => 1,
				'default' => 12,
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'تعداد کارت در هر ردیف', 'hello-elementor-child' ),
				'type'           => \Elementor\Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'step'           => 1,
				'default'        => 4,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array(
					'{{WRAPPER}} .lk-lookazma-products__grid' => '--lk-shop-cols: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'show_pagination',
			array(
				'label'        => __( 'صفحه‌بندی', 'hello-elementor-child' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'نمایش', 'hello-elementor-child' ),
				'label_off'    => __( 'مخفی', 'hello-elementor-child' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Front-end render.
	 */
	protected function render() {
		if ( class_exists( 'Hello_Elementor_Child_Lookazma_Products' ) ) {
			Hello_Elementor_Child_Lookazma_Products::enqueue_assets();
		}

		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'Hello_Elementor_Child_Archive_Product_Filter' ) ) {
			$editor = isset( \Elementor\Plugin::$instance->editor ) ? \Elementor\Plugin::$instance->editor : null;
			if ( $editor && method_exists( $editor, 'is_edit_mode' ) && $editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'WooCommerce برای این ویجت لازم است.', 'hello-elementor-child' ) . '</p>';
			}
			return;
		}

		$settings = $this->get_settings_for_display();
		$per_page = isset( $settings['per_page'] ) ? max( 1, (int) $settings['per_page'] ) : 12;
		$columns  = isset( $settings['columns'] ) ? max( 1, (int) $settings['columns'] ) : 4;
		$show_nav = isset( $settings['show_pagination'] ) && 'yes' === $settings['show_pagination'];

		$paged = max(
			1,
			(int) get_query_var( 'paged' ),
			(int) get_query_var( 'page' )
		);

		$query = Hello_Elementor_Child_Lookazma_Products::query_products( $per_page, $paged );

		$term      = get_queried_object();
		$term_id   = ( $term instanceof WP_Term ) ? (int) $term->term_id : 0;
		$taxonomy  = ( $term instanceof WP_Term ) ? (string) $term->taxonomy : '';
		if ( ! in_array( $taxonomy, array( 'product_cat', 'product_tag' ), true ) ) {
			$term_id  = 0;
			$taxonomy = '';
		}

		$cards_html = Hello_Elementor_Child_Archive_Product_Filter::render_products_grid_html(
			$query,
			'shop',
			array(
				'subtitle'   => 'english',
				'image_size' => 'woocommerce_single',
			)
		);

		$pagination_html = '';
		if ( $show_nav ) {
			$pagination_html = Hello_Elementor_Child_Archive_Product_Filter::render_pagination_html(
				$query,
				$term_id,
				$paged,
				$taxonomy
			);
		}

		wp_reset_postdata();
		?>
		<div class="lk-lookazma-products">
			<div
				id="lk-archive-products"
				class="lk-lookazma-products__grid lk-archive-products__grid lk-shop-products-grid"
				data-lk-widget="products"
				data-lk-per-page="<?php echo esc_attr( (string) $per_page ); ?>"
				data-lk-columns="<?php echo esc_attr( (string) $columns ); ?>"
				data-lk-subtitle="english"
				style="--lk-shop-cols: <?php echo esc_attr( (string) $columns ); ?>;"
			>
				<?php echo $cards_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<nav
				id="lk-archive-products-pagination"
				class="lk-shop-pagination lk-archive-products__pagination"
				aria-label="<?php echo esc_attr__( 'صفحه‌بندی محصولات', 'hello-elementor-child' ); ?>"
				<?php echo '' === $pagination_html ? 'hidden' : ''; ?>
			>
				<?php echo $pagination_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</nav>
		</div>
		<?php
	}
}
