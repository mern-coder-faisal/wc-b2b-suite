<?php
/**
 * Elementor widget: B2B Product Grid with Quick Add.
 *
 * @package WC_B2B_Suite\Elementor
 */

namespace WC_B2B_Suite\Elementor;

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use WC_B2B_Suite\Roles;
use WC_B2B_Suite\Enquiry_Buttons;
use WC_B2B_Suite\Quick_Reorder;

/**
 * Elementor widget that renders a B2B-aware product grid.
 */
class Widget_B2B_Product_Grid extends Widget_Base {

	public function get_name(): string {
		return 'wc_b2b_product_grid';
	}

	public function get_title(): string {
		return esc_html__( 'B2B Product Grid', 'wc-b2b-suite' );
	}

	public function get_icon(): string {
		return 'eicon-products';
	}

	public function get_categories(): array {
		return [ 'woocommerce-elements' ];
	}

	/** Register Elementor controls. */
	protected function register_controls(): void {
		// ── Content Section ────────────────────────────────────────────────
		$this->start_controls_section(
			'section_content',
			[
				'label' => esc_html__( 'Query', 'wc-b2b-suite' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'posts_per_page',
			[
				'label'   => esc_html__( 'Products per page', 'wc-b2b-suite' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 12,
				'min'     => 1,
				'max'     => 100,
			]
		);

		$this->add_control(
			'orderby',
			[
				'label'   => esc_html__( 'Order by', 'wc-b2b-suite' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => [
					'date'       => esc_html__( 'Date', 'wc-b2b-suite' ),
					'popularity' => esc_html__( 'Popularity', 'wc-b2b-suite' ),
					'rating'     => esc_html__( 'Rating', 'wc-b2b-suite' ),
					'price'      => esc_html__( 'Price', 'wc-b2b-suite' ),
					'title'      => esc_html__( 'Title', 'wc-b2b-suite' ),
					'rand'       => esc_html__( 'Random', 'wc-b2b-suite' ),
				],
			]
		);

		$this->add_control(
			'category',
			[
				'label'       => esc_html__( 'Category slug', 'wc-b2b-suite' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Leave blank for all', 'wc-b2b-suite' ),
			]
		);

		$this->end_controls_section();

		// ── Layout Section ─────────────────────────────────────────────────
		$this->start_controls_section(
			'section_layout',
			[
				'label' => esc_html__( 'Layout', 'wc-b2b-suite' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'columns',
			[
				'label'   => esc_html__( 'Columns', 'wc-b2b-suite' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '3',
				'options' => [
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
				],
			]
		);

		$this->add_control(
			'show_sku',
			[
				'label'        => esc_html__( 'Show SKU', 'wc-b2b-suite' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'wc-b2b-suite' ),
				'label_off'    => esc_html__( 'No', 'wc-b2b-suite' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_stock',
			[
				'label'        => esc_html__( 'Show Stock Status', 'wc-b2b-suite' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->end_controls_section();
	}

	/** Render the widget output. */
	protected function render(): void {
		$settings = $this->get_settings_for_display();

		$args = [
			'limit'    => (int) $settings['posts_per_page'],
			'orderby'  => sanitize_key( $settings['orderby'] ),
			'status'   => 'publish',
		];

		if ( ! empty( $settings['category'] ) ) {
			$args['category'] = sanitize_key( $settings['category'] );
		}

		$products = wc_get_products( $args );

		if ( empty( $products ) ) {
			echo '<p>' . esc_html__( 'No products found.', 'wc-b2b-suite' ) . '</p>';
			return;
		}

		$cols      = absint( $settings['columns'] );
		$show_sku  = 'yes' === $settings['show_sku'];
		$show_stk  = 'yes' === $settings['show_stock'];
		$is_b2b    = Roles::is_approved_b2b();

		echo '<div class="wc-b2b-product-grid wc-b2b-product-grid--cols-' . esc_attr( $cols ) . '">';

		foreach ( $products as $product ) {
			/** @var \WC_Product $product */
			$sku        = $product->get_sku();
			$stock      = $product->get_stock_status();
			$permalink  = get_permalink( $product->get_id() );
			$moq        = $product->get_meta( '_b2b_moq' ) ?: '1';

			echo '<div class="wc-b2b-grid-item">';
			echo '<div class="wc-b2b-grid-item__image">';
			echo '<a href="' . esc_url( $permalink ) . '">';
			echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) );
			echo '</a>';
			echo '</div>';

			echo '<div class="wc-b2b-grid-item__body">';
			echo '<h3 class="wc-b2b-grid-item__title"><a href="' . esc_url( $permalink ) . '">' . esc_html( $product->get_name() ) . '</a></h3>';

			if ( $show_sku && $sku ) {
				echo '<span class="b2b-loop-sku">' . esc_html__( 'Code:', 'wc-b2b-suite' ) . ' <strong>' . esc_html( $sku ) . '</strong></span>';
			}

			if ( $show_stk ) {
				$stock_label = 'instock' === $stock
					? __( 'In Stock', 'wc-b2b-suite' )
					: __( 'Out of Stock', 'wc-b2b-suite' );
				$stock_class = 'instock' === $stock ? 'b2b-stock b2b-stock--in' : 'b2b-stock b2b-stock--out';
				echo '<span class="' . esc_attr( $stock_class ) . '">' . esc_html( $stock_label ) . '</span>';
			}

			echo '<div class="wc-b2b-grid-item__price">' . wp_kses_post( $product->get_price_html() ) . '</div>';

			if ( $is_b2b && $product->is_purchasable() && $product->is_in_stock() ) {
				// B2B: MOQ + Quick Add.
				echo '<div class="wc-b2b-quick-add" data-product-id="' . esc_attr( $product->get_id() ) . '">';
				echo '<input type="number" class="wc-b2b-qty-input" value="' . esc_attr( $moq ) . '" min="' . esc_attr( $moq ) . '" step="1">';
				echo '<button class="wc-b2b-btn wc-b2b-btn--add-to-cart"';
				echo ' data-product-id="' . esc_attr( $product->get_id() ) . '">';
				echo esc_html__( '+ Add to Cart', 'wc-b2b-suite' );
				echo '</button>';
				echo '</div>';
			} else {
				echo wp_kses_post( Enquiry_Buttons::get_buttons_html( $product, true ) );
			}

			echo '</div>'; // .body
			echo '</div>'; // .grid-item
		}

		echo '</div>'; // .product-grid
	}
}
