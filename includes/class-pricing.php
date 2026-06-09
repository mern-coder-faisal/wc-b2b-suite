<?php
/**
 * Wholesale pricing tiers for B2B roles.
 *
 * Meta keys on each product:
 *   _b2b_price_tier1   — Tier 1 wholesale price
 *   _b2b_price_tier2   — Tier 2 wholesale price
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Applies tiered pricing for B2B users.
 */
class Pricing {

	public static function init(): void {
		// Override the raw price used in calculations.
		add_filter( 'woocommerce_product_get_price',         [ __CLASS__, 'get_wholesale_price' ], 10, 2 );
		add_filter( 'woocommerce_product_get_sale_price',    [ __CLASS__, 'get_wholesale_price' ], 10, 2 );
		add_filter( 'woocommerce_product_get_regular_price', [ __CLASS__, 'get_wholesale_price' ], 10, 2 );

		// Variable product variation prices.
		add_filter( 'woocommerce_variation_prices_price',         [ __CLASS__, 'get_wholesale_price' ], 10, 2 );
		add_filter( 'woocommerce_variation_prices_regular_price', [ __CLASS__, 'get_wholesale_price' ], 10, 2 );

		// Add tier price fields to the product admin panel.
		add_action( 'woocommerce_product_options_pricing', [ __CLASS__, 'add_tier_price_fields' ] );
		add_action( 'woocommerce_process_product_meta',    [ __CLASS__, 'save_tier_price_fields' ] );
	}

	/**
	 * Return the appropriate price for the current user's tier.
	 *
	 * @param string      $price   Original price string.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public static function get_wholesale_price( string $price, \WC_Product $product ): string {
		$tier = Roles::get_pricing_tier();

		if ( ! $tier ) {
			return $price;
		}

		$meta_key       = "_b2b_price_{$tier}";
		$wholesale_price = $product->get_meta( $meta_key, true );

		if ( '' !== $wholesale_price && is_numeric( $wholesale_price ) ) {
			return (string) $wholesale_price;
		}

		return $price;
	}

	/** Render tier price input fields in the WC product data pricing tab. */
	public static function add_tier_price_fields(): void {
		echo '<div class="options_group">';
		$tiers = [
			'tier1' => __( 'Wholesale Price (Tier 1)', 'wc-b2b-suite' ),
			'tier2' => __( 'Wholesale Price (Tier 2)', 'wc-b2b-suite' ),
		];
		foreach ( $tiers as $tier => $label ) {
			woocommerce_wp_text_input(
				[
					'id'                => "_b2b_price_{$tier}",
					'label'             => $label . ' (' . get_woocommerce_currency_symbol() . ')',
					'placeholder'       => __( 'Same as regular price', 'wc-b2b-suite' ),
					'description'       => __( 'Leave blank to use the regular price.', 'wc-b2b-suite' ),
					'desc_tip'          => true,
					'type'              => 'text',
					'data_type'         => 'price',
					'custom_attributes' => [ 'step' => 'any', 'min' => '0' ],
				]
			);
		}
		echo '</div>';
	}

	/**
	 * Save tier price fields when the product is saved.
	 *
	 * @param int $post_id Product post ID.
	 */
	public static function save_tier_price_fields( int $post_id ): void {
		foreach ( [ 'tier1', 'tier2' ] as $tier ) {
			$key = "_b2b_price_{$tier}";
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC handles nonce.
			$value = isset( $_POST[ $key ] ) ? wc_clean( wp_unslash( $_POST[ $key ] ) ) : '';
			update_post_meta( $post_id, $key, $value );
		}
	}
}
