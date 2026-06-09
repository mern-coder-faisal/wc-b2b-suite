<?php
/**
 * Quick Reorder system for B2B users.
 *
 * Adds a "Quick Reorder" button on:
 *   - My Account → Orders table
 *   - My Account → Dashboard welcome panel
 *   - A [wc_b2b_popular_products] shortcode widget
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Enables one-click re-ordering from the user dashboard.
 */
class Quick_Reorder {

	public static function init(): void {
		if ( ! Roles::is_approved_b2b() ) {
			return;
		}

		// Add "Reorder" action column to My Account Orders table.
		add_filter( 'woocommerce_my_account_my_orders_actions', [ __CLASS__, 'add_reorder_action' ], 10, 2 );

		// Handle the reorder request.
		add_action( 'init', [ __CLASS__, 'handle_reorder' ] );

		// Dashboard section.
		add_action( 'woocommerce_account_dashboard', [ __CLASS__, 'render_dashboard_quick_reorder' ] );

		// Shortcode for popular products widget.
		add_shortcode( 'wc_b2b_popular_products', [ __CLASS__, 'render_popular_products_widget' ] );
	}

	// -----------------------------------------------------------------------
	// My Account – Orders table action.
	// -----------------------------------------------------------------------

	/**
	 * Adds a Reorder action button to each order row.
	 *
	 * @param array     $actions Existing actions.
	 * @param \WC_Order $order   Order object.
	 * @return array
	 */
	public static function add_reorder_action( array $actions, \WC_Order $order ): array {
		$actions['reorder'] = [
			'url'  => self::get_reorder_url( $order->get_id() ),
			'name' => __( 'Quick Reorder', 'wc-b2b-suite' ),
		];
		return $actions;
	}

	// -----------------------------------------------------------------------
	// Handle reorder request.
	// -----------------------------------------------------------------------

	/** Processes a reorder request, adds items to cart, and redirects. */
	public static function handle_reorder(): void {
		if ( ! isset( $_GET['wc_b2b_reorder'] ) || ! isset( $_GET['_wpnonce'] ) ) {
			return;
		}

		$order_id = absint( $_GET['wc_b2b_reorder'] );
		if ( ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'wc_b2b_reorder_' . $order_id ) ) {
			wc_add_notice( __( 'Security check failed.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		if ( ! Roles::is_approved_b2b() ) {
			wc_add_notice( __( 'You do not have permission to reorder.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_customer_id() !== get_current_user_id() ) {
			wc_add_notice( __( 'Order not found.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		$added = 0;
		foreach ( $order->get_items() as $item ) {
			/** @var \WC_Order_Item_Product $item */
			$product_id   = $item->get_product_id();
			$variation_id = $item->get_variation_id();
			$quantity     = $item->get_quantity();
			$product      = wc_get_product( $product_id );

			if ( $product && $product->is_in_stock() && $product->is_purchasable() ) {
				WC()->cart->add_to_cart( $product_id, $quantity, $variation_id );
				$added++;
			}
		}

		if ( $added > 0 ) {
			wc_add_notice(
				sprintf(
					/* translators: %d: number of items added */
					_n( '%d item added to your cart.', '%d items added to your cart.', $added, 'wc-b2b-suite' ),
					$added
				),
				'success'
			);
			wp_safe_redirect( wc_get_cart_url() );
		} else {
			wc_add_notice( __( 'No items from that order are currently available.', 'wc-b2b-suite' ), 'notice' );
			wp_safe_redirect( wc_get_account_endpoint_url( 'orders' ) );
		}
		exit;
	}

	// -----------------------------------------------------------------------
	// Dashboard widget.
	// -----------------------------------------------------------------------

	/** Renders the last-5-orders quick-reorder panel on the dashboard. */
	public static function render_dashboard_quick_reorder(): void {
		$customer_orders = wc_get_orders(
			[
				'customer' => get_current_user_id(),
				'limit'    => 5,
				'status'   => [ 'completed', 'processing' ],
			]
		);

		if ( empty( $customer_orders ) ) {
			return;
		}

		echo '<div class="wc-b2b-dashboard-reorder">';
		echo '<div class="wc-b2b-dashboard-reorder__head">';
		echo '<h3>' . esc_html__( 'Quick Reorder', 'wc-b2b-suite' ) . '</h3>';
		echo '<p>' . esc_html__( 'Re-add items from your recent completed orders in one click.', 'wc-b2b-suite' ) . '</p>';
		echo '</div>';
		echo '<ul class="wc-b2b-dashboard-reorder__list">';
		foreach ( $customer_orders as $order ) {
			/** @var \WC_Order $order */
			$items_summary = implode(
				', ',
				array_map(
					fn( $item ) => $item->get_name(),
					array_slice( $order->get_items(), 0, 3 )
				)
			);
			printf(
				'<li class="wc-b2b-order-card"><span class="b2b-order-ref">#%s</span><span class="b2b-order-items">%s</span><a href="%s" class="wc-b2b-btn wc-b2b-btn--reorder">%s</a></li>',
				esc_html( $order->get_order_number() ),
				esc_html( $items_summary ),
				esc_url( self::get_reorder_url( $order->get_id() ) ),
				esc_html__( 'Reorder', 'wc-b2b-suite' )
			);
		}
		echo '</ul>';
		echo '</div>';
	}

	// -----------------------------------------------------------------------
	// Popular products shortcode widget.
	// -----------------------------------------------------------------------

	/** Renders a popular/best-selling products widget with Quick Add buttons. */
	public static function render_popular_products_widget( array $atts ): string {
		$atts = shortcode_atts(
			[
				'limit' => 6,
				'title' => __( 'Popular Products', 'wc-b2b-suite' ),
			],
			$atts,
			'wc_b2b_popular_products'
		);

		$products = wc_get_products(
			[
				'limit'   => absint( $atts['limit'] ),
				'orderby' => 'popularity',
				'order'   => 'DESC',
				'status'  => 'publish',
			]
		);

		if ( empty( $products ) ) {
			return '';
		}

		ob_start();
		?>
		<div class="wc-b2b-popular-products">
			<h3><?php echo esc_html( $atts['title'] ); ?></h3>
			<div class="wc-b2b-popular-grid">
			<?php foreach ( $products as $product ) : /** @var \WC_Product $product */ ?>
				<div class="wc-b2b-popular-item">
					<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>">
						<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
						<span class="b2b-popular-name"><?php echo esc_html( $product->get_name() ); ?></span>
					</a>
					<?php if ( $product->get_sku() ) : ?>
					<span class="b2b-loop-sku">
						<?php esc_html_e( 'Code:', 'wc-b2b-suite' ); ?>
						<strong><?php echo esc_html( $product->get_sku() ); ?></strong>
					</span>
					<?php endif; ?>
					<?php if ( Roles::is_approved_b2b() && $product->is_purchasable() && $product->is_in_stock() ) : ?>
					<a href="<?php echo esc_url( self::get_quick_add_url( $product->get_id() ) ); ?>"
					   class="wc-b2b-btn wc-b2b-btn--quick-add">
						<?php esc_html_e( '+ Quick Add', 'wc-b2b-suite' ); ?>
					</a>
					<?php else : ?>
						<?php echo wp_kses_post( Enquiry_Buttons::get_buttons_html( $product, true ) ); ?>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	// -----------------------------------------------------------------------
	// URL helpers.
	// -----------------------------------------------------------------------

	/** Returns the nonce-protected reorder URL for a given order ID. */
	public static function get_reorder_url( int $order_id ): string {
		return add_query_arg(
			[
				'wc_b2b_reorder' => $order_id,
				'_wpnonce'       => wp_create_nonce( 'wc_b2b_reorder_' . $order_id ),
			],
			wc_get_cart_url()
		);
	}

	/** Returns the URL to quick-add a single product to the cart. */
	public static function get_quick_add_url( int $product_id ): string {
		return add_query_arg(
			[
				'add-to-cart' => $product_id,
				'quantity'    => 1,
			],
			wc_get_cart_url()
		);
	}
}
