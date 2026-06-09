<?php
/**
 * Role-based access control for WooCommerce prices and purchasing.
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks into WooCommerce to hide/show prices and purchasing for non-B2B users.
 */
class Access_Control {

	public static function init(): void {
		// Price HTML.
		add_filter( 'woocommerce_get_price_html',      [ __CLASS__, 'filter_price_html' ], 10, 2 );

		// Purchasability.
		add_filter( 'woocommerce_is_purchasable',      [ __CLASS__, 'filter_is_purchasable' ], 10, 2 );

		// Hide "Add to Cart" text with empty string when not purchasable.
		add_filter( 'woocommerce_product_add_to_cart_text', [ __CLASS__, 'filter_add_to_cart_text' ], 10, 2 );

		// Remove checkout/cart for guests.
		add_filter( 'woocommerce_checkout_redirect_empty_cart', '__return_true' );

		// Redirect guests away from checkout & cart pages.
		add_action( 'template_redirect', [ __CLASS__, 'redirect_guests_from_restricted_pages' ] );
	}

	/**
	 * Replace price HTML for non-B2B users.
	 *
	 * @param string              $price_html Original HTML.
	 * @param \WC_Product         $product    Product object.
	 * @return string
	 */
	public static function filter_price_html( string $price_html, \WC_Product $product ): string {
		if ( Roles::is_approved_b2b() ) {
			return $price_html; // B2B sees normal pricing (filtered by Pricing class).
		}

		if ( is_user_logged_in() && Roles::is_pending() ) {
			return '<span class="b2b-price-pending">' .
				esc_html__( 'Approval pending — price hidden', 'wc-b2b-suite' ) .
				'</span>';
		}

		return '<span class="b2b-price-hidden">' .
			esc_html__( 'Login or register for pricing', 'wc-b2b-suite' ) .
			'</span>';
	}

	/**
	 * Prevent non-B2B users from purchasing.
	 *
	 * @param bool        $is_purchasable Original value.
	 * @param \WC_Product $product        Product object.
	 * @return bool
	 */
	public static function filter_is_purchasable( bool $is_purchasable, \WC_Product $product ): bool {
		if ( ! Roles::is_approved_b2b() ) {
			return false;
		}
		return $is_purchasable;
	}

	/**
	 * Replace "Add to Cart" text for non-B2B visitors.
	 *
	 * @param string      $text    Button text.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public static function filter_add_to_cart_text( string $text, \WC_Product $product ): string {
		if ( ! Roles::is_approved_b2b() ) {
			return ''; // Buttons rendered by Enquiry_Buttons class instead.
		}
		return $text;
	}

	/** Redirect guests away from cart and checkout pages. */
	public static function redirect_guests_from_restricted_pages(): void {
		if ( is_user_logged_in() ) {
			return;
		}

		if ( is_cart() || is_checkout() ) {
			wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
			exit;
		}
	}
}
