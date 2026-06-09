<?php
/**
 * Modern B2B customer dashboard and profile management.
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

class Dashboard {

	public static function init(): void {
		add_action( 'woocommerce_account_dashboard', [ __CLASS__, 'render_dashboard' ], 5 );
		add_action( 'init', [ __CLASS__, 'handle_profile_update' ] );
		add_action( 'wp', [ __CLASS__, 'remove_wc_dashboard_navigation' ] );
	}

	public static function remove_wc_dashboard_navigation(): void {
		if ( is_account_page() && Roles::is_approved_b2b() ) {
			remove_action( 'woocommerce_account_navigation', 'woocommerce_account_navigation' );
			add_action( 'wp_head', function() {
				echo '<style>.woocommerce-MyAccount-navigation { display: none !important; } .woocommerce-MyAccount-content { width: 100% !important; float: none !important; }</style>';
			} );
		}
	}

	public static function render_dashboard(): void {
		if ( ! is_user_logged_in() || ! Roles::is_approved_b2b() ) {
			return;
		}

		$user_id = get_current_user_id();
		$user    = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		$orders = wc_get_orders(
			[
				'customer' => $user_id,
				'limit'    => 5,
				'orderby'  => 'date',
				'order'    => 'DESC',
			]
		);

		$total_spent   = wc_price( wc_get_customer_total_spent( $user_id ) );
		$total_orders  = wc_get_customer_order_count( $user_id );
		$pricing_tier  = strtoupper( Roles::get_pricing_tier( $user_id ) );
		$profile_data  = self::get_profile_data( $user_id, $user );
		?>
		<section class="wc-b2b-customer-dashboard">
			<header class="wc-b2b-dash-head">
				<h2><?php esc_html_e( 'B2B Dashboard', 'wc-b2b-suite' ); ?></h2>
				<p><?php esc_html_e( 'Manage your account, track wholesale orders, and keep your business details up to date.', 'wc-b2b-suite' ); ?></p>
			</header>

			<div class="wc-b2b-dash-stats">
				<div class="wc-b2b-dash-stat">
					<span><?php esc_html_e( 'B2B Tier', 'wc-b2b-suite' ); ?></span>
					<strong><?php echo esc_html( $pricing_tier ); ?></strong>
				</div>
				<div class="wc-b2b-dash-stat">
					<span><?php esc_html_e( 'Total Orders', 'wc-b2b-suite' ); ?></span>
					<strong><?php echo esc_html( (string) $total_orders ); ?></strong>
				</div>
				<div class="wc-b2b-dash-stat">
					<span><?php esc_html_e( 'Total Spent', 'wc-b2b-suite' ); ?></span>
					<strong><?php echo wp_kses_post( $total_spent ); ?></strong>
				</div>
			</div>

			<div class="wc-b2b-dash-grid">
				<div class="wc-b2b-dash-card">
					<h3><?php esc_html_e( 'Business Profile', 'wc-b2b-suite' ); ?></h3>
					<form method="post" class="wc-b2b-profile-form">
						<?php wp_nonce_field( 'wc_b2b_dashboard_profile', '_wc_b2b_dash_nonce' ); ?>
						<input type="hidden" name="action" value="wc_b2b_update_dashboard_profile">

						<div class="wc-b2b-dash-form-grid">
							<?php self::render_input( 'first_name', __( 'First Name', 'wc-b2b-suite' ), $profile_data['first_name'] ); ?>
							<?php self::render_input( 'last_name', __( 'Last Name', 'wc-b2b-suite' ), $profile_data['last_name'] ); ?>
							<?php self::render_input( 'email', __( 'Email', 'wc-b2b-suite' ), $profile_data['email'], 'email' ); ?>
							<?php self::render_input( 'phone', __( 'Phone', 'wc-b2b-suite' ), $profile_data['phone'] ); ?>
							<?php self::render_input( 'company', __( 'Company', 'wc-b2b-suite' ), $profile_data['company'] ); ?>
							<?php self::render_select(
								'business_type',
								__( 'Business Type', 'wc-b2b-suite' ),
								$profile_data['business_type'],
								[
									'retailer'     => __( 'Retailer', 'wc-b2b-suite' ),
									'distributor'  => __( 'Distributor', 'wc-b2b-suite' ),
									'manufacturer' => __( 'Manufacturer', 'wc-b2b-suite' ),
									'other'        => __( 'Other', 'wc-b2b-suite' ),
								]
							); ?>
							<?php self::render_input( 'billing_address_1', __( 'Address Line 1', 'wc-b2b-suite' ), $profile_data['billing_address_1'] ); ?>
							<?php self::render_input( 'billing_city', __( 'City', 'wc-b2b-suite' ), $profile_data['billing_city'] ); ?>
						</div>

						<button class="wc-b2b-btn wc-b2b-btn--add-to-cart" type="submit">
							<?php esc_html_e( 'Save Profile', 'wc-b2b-suite' ); ?>
						</button>
					</form>
				</div>

				<div class="wc-b2b-dash-card">
					<h3><?php esc_html_e( 'Recent Orders', 'wc-b2b-suite' ); ?></h3>
					<?php if ( empty( $orders ) ) : ?>
						<p><?php esc_html_e( 'No orders yet.', 'wc-b2b-suite' ); ?></p>
					<?php else : ?>
						<ul class="wc-b2b-dash-orders">
							<?php foreach ( $orders as $order ) : /** @var \WC_Order $order */ ?>
								<li>
									<div>
										<strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong>
										<span><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></span>
									</div>
									<div>
										<span><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></span>
										<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
									</div>
									<a class="wc-b2b-btn wc-b2b-btn--reorder" href="<?php echo esc_url( $order->get_view_order_url() ); ?>">
										<?php esc_html_e( 'View', 'wc-b2b-suite' ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
	}

	public static function handle_profile_update(): void {
		if (
			! isset( $_POST['action'] ) ||
			'wc_b2b_update_dashboard_profile' !== $_POST['action'] ||
			! isset( $_POST['_wc_b2b_dash_nonce'] ) ||
			! is_user_logged_in()
		) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_key( $_POST['_wc_b2b_dash_nonce'] ), 'wc_b2b_dashboard_profile' ) ) {
			wc_add_notice( __( 'Security check failed. Please try again.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		$user_id = get_current_user_id();
		if ( ! Roles::is_approved_b2b( $user_id ) ) {
			wc_add_notice( __( 'You are not allowed to update this profile.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		if ( ! $email || ! is_email( $email ) ) {
			wc_add_notice( __( 'Please enter a valid email address.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		$existing = get_user_by( 'email', $email );
		if ( $existing && (int) $existing->ID !== $user_id ) {
			wc_add_notice( __( 'This email is already in use by another account.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		wp_update_user(
			[
				'ID'         => $user_id,
				'first_name' => sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ),
				'last_name'  => sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ),
				'user_email' => $email,
			]
		);

		$meta_fields = [
			'b2b_phone'         => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
			'b2b_company'       => sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) ),
			'b2b_business_type' => sanitize_key( wp_unslash( $_POST['business_type'] ?? '' ) ),
			'billing_address_1' => sanitize_text_field( wp_unslash( $_POST['billing_address_1'] ?? '' ) ),
			'billing_city'      => sanitize_text_field( wp_unslash( $_POST['billing_city'] ?? '' ) ),
			'billing_phone'     => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
			'billing_company'   => sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) ),
		];

		foreach ( $meta_fields as $key => $value ) {
			update_user_meta( $user_id, $key, $value );
		}

		wc_add_notice( __( 'Profile updated successfully.', 'wc-b2b-suite' ), 'success' );
		wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
		exit;
	}

	private static function get_profile_data( int $user_id, \WP_User $user ): array {
		return [
			'first_name'        => $user->first_name,
			'last_name'         => $user->last_name,
			'email'             => $user->user_email,
			'phone'             => (string) get_user_meta( $user_id, 'b2b_phone', true ),
			'company'           => (string) get_user_meta( $user_id, 'b2b_company', true ),
			'business_type'     => (string) get_user_meta( $user_id, 'b2b_business_type', true ),
			'billing_address_1' => (string) get_user_meta( $user_id, 'billing_address_1', true ),
			'billing_city'      => (string) get_user_meta( $user_id, 'billing_city', true ),
		];
	}

	private static function render_input( string $name, string $label, string $value, string $type = 'text' ): void {
		?>
		<div class="wc-b2b-form-row">
			<label for="wc_b2b_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="<?php echo esc_attr( $type ); ?>" id="wc_b2b_<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		</div>
		<?php
	}

	private static function render_select( string $name, string $label, string $value, array $options ): void {
		?>
		<div class="wc-b2b-form-row">
			<label for="wc_b2b_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<select id="wc_b2b_<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>">
				<?php foreach ( $options as $opt_value => $opt_label ) : ?>
					<option value="<?php echo esc_attr( $opt_value ); ?>" <?php selected( $value, $opt_value ); ?>>
						<?php echo esc_html( $opt_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}
}
