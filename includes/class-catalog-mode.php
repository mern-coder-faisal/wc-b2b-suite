<?php
/**
 * Catalog mode for guests: disable cart fragments, cart widget, checkout.
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the site into a digital catalogue for non-logged-in users.
 */
class Catalog_Mode {

	public static function init(): void {
		// Only apply catalog restrictions for guests.
		if ( is_user_logged_in() ) {
			return;
		}

		// Dequeue WooCommerce cart fragments AJAX script (performance win).
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'dequeue_cart_fragments' ], 99 );

		// Remove mini-cart widget content.
		remove_action( 'woocommerce_widget_shopping_cart_total',   'woocommerce_widget_shopping_cart_subtotal', 10 );
		remove_action( 'woocommerce_widget_shopping_cart_buttons', 'woocommerce_widget_shopping_cart_proceed_to_checkout', 20 );

		// Remove "Add to Cart" from loops completely (button replaced by enquiry buttons).
		remove_action( 'woocommerce_after_shop_loop_item',         'woocommerce_template_loop_add_to_cart', 10 );

		// Disable the WC session cookie for guests so no unnecessary cookies are set.
		add_filter( 'woocommerce_set_cookie_enabled', [ __CLASS__, 'disable_cart_cookie' ] );

		// Override woocommerce_add_to_cart_fragments to return empty.
		add_filter( 'woocommerce_add_to_cart_fragments', '__return_empty_array', 99 );
	}

	/** Dequeue wc-cart-fragments for guests. */
	public static function dequeue_cart_fragments(): void {
		wp_dequeue_script( 'wc-cart-fragments' );
	}

	/**
	 * Disable WC session cookie for guests to prevent unnecessary DB writes.
	 *
	 * @param bool $enabled Cookie enabled flag.
	 * @return bool
	 */
	public static function disable_cart_cookie( bool $enabled ): bool {
		return false;
	}
}
