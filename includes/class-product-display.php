<?php
/**
 * Product page & loop display enhancements.
 *
 * Adds: Product Code (SKU), Size/Spec, Packing Qty, MOQ, Stock Status,
 *       "Frequently Bought Together" section, and Quantity selector for B2B.
 *
 * Meta keys stored on products:
 *   _b2b_size_spec      — size / specification string
 *   _b2b_packing_qty    — packing quantity
 *   _b2b_moq            — minimum order quantity
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Enhances product display with B2B-specific information.
 */
class Product_Display {

	public static function init(): void {
		// Single product page — product meta table.
		add_action( 'woocommerce_product_meta_start', [ __CLASS__, 'render_product_meta_table' ], 5 );

		// "Frequently Bought Together" section (B2B only).
		add_action( 'woocommerce_after_single_product_summary', [ __CLASS__, 'render_frequently_bought_together' ], 25 );

		// Product loops — show SKU under the product title.
		add_action( 'woocommerce_shop_loop_item_title', [ __CLASS__, 'render_loop_sku' ], 20 );

		// Admin: add custom field inputs on product edit page.
		add_action( 'woocommerce_product_options_sku', [ __CLASS__, 'add_product_custom_fields' ] );
		add_action( 'woocommerce_process_product_meta',  [ __CLASS__, 'save_product_custom_fields' ] );

		// Remove default related products for B2B.
		add_action( 'wp', [ __CLASS__, 'remove_default_related_products' ] );

		// MOQ Enforcement.
		add_filter( 'woocommerce_quantity_input_args', [ __CLASS__, 'enforce_quantity_input_args' ], 10, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', [ __CLASS__, 'validate_add_to_cart_moq' ], 10, 3 );
		add_action( 'woocommerce_check_cart_items', [ __CLASS__, 'check_cart_items_moq' ] );
	}

	// -----------------------------------------------------------------------
	// Front-end output
	// -----------------------------------------------------------------------

	/** Renders the B2B meta table on single product pages. */
	public static function render_product_meta_table(): void {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$sku         = $product->get_sku();
		$size_spec   = $product->get_meta( '_b2b_size_spec' );
		$packing_qty = $product->get_meta( '_b2b_packing_qty' );
		$stock       = $product->get_stock_status();

		$moq = '';
		if ( Roles::is_approved_b2b() ) {
			$tier = Roles::get_pricing_tier();
			if ( $tier ) {
				$moq = $product->get_meta( '_b2b_moq_' . $tier );
			}
		}

		include WC_B2B_SUITE_PATH . 'templates/product-meta-table.php';
	}

	/** Renders the "Frequently Bought Together" section (B2B only). */
	public static function render_frequently_bought_together(): void {
		if ( ! Roles::is_approved_b2b() ) {
			return;
		}

		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$related_ids = wc_get_related_products( $product->get_id(), 4 );
		if ( empty( $related_ids ) ) {
			return;
		}

		$related_products = array_filter(
			array_map( 'wc_get_product', $related_ids ),
			fn( $p ) => $p && $p->is_visible()
		);

		if ( empty( $related_products ) ) {
			return;
		}

		include WC_B2B_SUITE_PATH . 'templates/frequently-bought-together.php';
	}

	/** Removes default WooCommerce related products for B2B users. */
	public static function remove_default_related_products(): void {
		if ( is_singular( 'product' ) && Roles::is_approved_b2b() ) {
			remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
		}
	}

	/** Outputs SKU beneath the product title in loops. */
	public static function render_loop_sku(): void {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$sku = $product->get_sku();
		if ( $sku ) {
			echo '<span class="b2b-loop-sku">' .
				esc_html__( 'Code:', 'wc-b2b-suite' ) . ' <strong>' .
				esc_html( $sku ) .
				'</strong></span>';
		}
	}

	// -----------------------------------------------------------------------
	// MOQ Enforcement
	// -----------------------------------------------------------------------

	private static function get_product_moq( \WC_Product $product ): int {
		if ( ! Roles::is_approved_b2b() ) {
			return 1;
		}
		$tier = Roles::get_pricing_tier();
		if ( ! $tier ) {
			return 1;
		}
		$moq = (int) $product->get_meta( '_b2b_moq_' . $tier );
		return $moq > 0 ? $moq : 1;
	}

	public static function enforce_quantity_input_args( array $args, \WC_Product $product ): array {
		$moq = self::get_product_moq( $product );
		if ( $moq > 1 ) {
			$args['min_value'] = max( $args['min_value'] ?? 1, $moq );
			if ( isset( $args['input_value'] ) && $args['input_value'] < $moq ) {
				$args['input_value'] = $moq;
			}
		}
		return $args;
	}

	public static function validate_add_to_cart_moq( bool $passed, int $product_id, int $quantity ): bool {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return $passed;
		}

		$moq = self::get_product_moq( $product );
		if ( $quantity < $moq ) {
			wc_add_notice(
				sprintf(
					/* translators: 1: Minimum order quantity, 2: Product name */
					__( 'You must add at least %1$s of "%2$s" to your cart to meet the minimum order requirement.', 'wc-b2b-suite' ),
					$moq,
					$product->get_name()
				),
				'error'
			);
			return false;
		}

		return $passed;
	}

	public static function check_cart_items_moq(): void {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$product = $cart_item['data'];
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}
			$moq = self::get_product_moq( $product );
			if ( $cart_item['quantity'] < $moq ) {
				wc_add_notice(
					sprintf(
						/* translators: 1: Minimum order quantity, 2: Product name */
						__( 'You must have at least %1$s of "%2$s" in your cart to meet the minimum order requirement.', 'wc-b2b-suite' ),
						$moq,
						$product->get_name()
					),
					'error'
				);
			}
		}
	}

	// -----------------------------------------------------------------------
	// Admin fields
	// -----------------------------------------------------------------------

	/** Adds custom field inputs in the WC product editor. */
	public static function add_product_custom_fields(): void {
		echo '<div class="options_group wc-b2b-product-fields">';
		echo '<h4 style="padding-left:12px;">' . esc_html__( 'B2B Product Details', 'wc-b2b-suite' ) . '</h4>';

		woocommerce_wp_text_input(
			[
				'id'          => '_b2b_size_spec',
				'label'       => __( 'Size / Spec', 'wc-b2b-suite' ),
				'placeholder' => __( 'e.g. 500ml, 10x20cm', 'wc-b2b-suite' ),
				'desc_tip'    => true,
				'description' => __( 'Displayed on the product page for B2B buyers.', 'wc-b2b-suite' ),
			]
		);

		woocommerce_wp_text_input(
			[
				'id'          => '_b2b_packing_qty',
				'label'       => __( 'Packing Qty', 'wc-b2b-suite' ),
				'placeholder' => __( 'e.g. 12 per carton', 'wc-b2b-suite' ),
				'desc_tip'    => true,
				'description' => __( 'Units per carton or packaging unit.', 'wc-b2b-suite' ),
			]
		);

		woocommerce_wp_text_input(
			[
				'id'                => '_b2b_moq_tier1',
				'label'             => __( 'MOQ (Tier 1)', 'wc-b2b-suite' ),
				'placeholder'       => '1',
				'desc_tip'          => true,
				'description'       => __( 'Minimum Order Quantity for Tier 1.', 'wc-b2b-suite' ),
				'type'              => 'number',
				'custom_attributes' => [ 'min' => '1', 'step' => '1' ],
			]
		);

		woocommerce_wp_text_input(
			[
				'id'                => '_b2b_moq_tier2',
				'label'             => __( 'MOQ (Tier 2)', 'wc-b2b-suite' ),
				'placeholder'       => '1',
				'desc_tip'          => true,
				'description'       => __( 'Minimum Order Quantity for Tier 2.', 'wc-b2b-suite' ),
				'type'              => 'number',
				'custom_attributes' => [ 'min' => '1', 'step' => '1' ],
			]
		);

		echo '</div>';
	}

	/** Saves custom product fields. */
	public static function save_product_custom_fields( int $post_id ): void {
		$fields = [ '_b2b_size_spec', '_b2b_packing_qty', '_b2b_moq_tier1', '_b2b_moq_tier2' ];
		foreach ( $fields as $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$value = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
			update_post_meta( $post_id, $field, $value );
		}
	}
}
