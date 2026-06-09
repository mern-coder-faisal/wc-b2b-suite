<?php
/**
 * Custom B2B registration form, pending-status logic, and admin approval flow.
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Handles B2B user registration with admin approval workflow.
 */
class Registration {

	/** The nonce action for the registration form. */
	const NONCE_ACTION = 'wc_b2b_register';

	public static function init(): void {
		// Shortcode: [wc_b2b_register_form].
		add_shortcode( 'wc_b2b_register_form', [ __CLASS__, 'render_form' ] );
		add_shortcode( 'wc_b2b_login_form', [ __CLASS__, 'render_login_form' ] );
		add_shortcode( 'wc_b2b_login_widget', [ __CLASS__, 'render_login_widget' ] );

		// Handle form submission.
		add_action( 'init', [ __CLASS__, 'handle_submission' ] );
		add_action( 'init', [ __CLASS__, 'handle_login_submission' ] );

		// Send admin notification when a new B2B user registers.
		add_action( 'wc_b2b_user_registered', [ __CLASS__, 'notify_admin' ] );

		// Send user notification when approved.
		add_action( 'wc_b2b_user_approved',   [ __CLASS__, 'notify_user_approved' ] );

		// Replace default WooCommerce login/register form on My Account page.
		add_action( 'woocommerce_before_customer_login_form', [ __CLASS__, 'replace_login_form' ] );
	}

	/** Replace default WC login form with B2B login/register forms. */
	public static function replace_login_form(): void {
		echo '<style>#customer_login, .woocommerce-form-login, .woocommerce-form-register { display: none !important; }</style>';
		
		if ( isset( $_GET['show'] ) && 'register' === $_GET['show'] ) {
			echo self::render_form();
		} else {
			echo self::render_login_form();
		}
	}

	/** Render the registration form HTML. */
	public static function render_form(): string {
		if ( is_user_logged_in() ) {
			return '<p>' . esc_html__( 'You are already logged in.', 'wc-b2b-suite' ) . '</p>';
		}

		ob_start();
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::get_form_html();
		return ob_get_clean();
	}

	/** Build form HTML. */
	private static function get_form_html(): string {
		$error   = self::get_form_error();
		$success = self::get_form_success();

		ob_start();
		?>
		<div class="wc-b2b-registration-wrap">
			<?php if ( $error ) : ?>
				<div class="wc-b2b-notice wc-b2b-notice--error"><?php echo esc_html( $error ); ?></div>
			<?php elseif ( $success ) : ?>
				<div class="wc-b2b-notice wc-b2b-notice--success"><?php echo esc_html( $success ); ?></div>
			<?php else : ?>

			<form method="post" class="wc-b2b-register-form wc-b2b-auth-card" novalidate>
				<?php wp_nonce_field( self::NONCE_ACTION, '_b2b_nonce' ); ?>
				<input type="hidden" name="action" value="wc_b2b_register">

				<h2><?php esc_html_e( 'Apply for a Wholesale Account', 'wc-b2b-suite' ); ?></h2>
				<p class="wc-b2b-form-intro">
					<?php esc_html_e( 'Fill in your business details below. Our team will review and approve your application within 1–2 business days.', 'wc-b2b-suite' ); ?>
				</p>

				<div class="wc-b2b-form-row">
					<label for="b2b_first_name"><?php esc_html_e( 'First Name', 'wc-b2b-suite' ); ?> <abbr title="required">*</abbr></label>
					<input type="text" name="b2b_first_name" id="b2b_first_name" required autocomplete="given-name">
				</div>

				<div class="wc-b2b-form-row">
					<label for="b2b_last_name"><?php esc_html_e( 'Last Name', 'wc-b2b-suite' ); ?> <abbr title="required">*</abbr></label>
					<input type="text" name="b2b_last_name" id="b2b_last_name" required autocomplete="family-name">
				</div>

				<div class="wc-b2b-form-row">
					<label for="b2b_company"><?php esc_html_e( 'Company Name', 'wc-b2b-suite' ); ?> <abbr title="required">*</abbr></label>
					<input type="text" name="b2b_company" id="b2b_company" required autocomplete="organization">
				</div>

				<div class="wc-b2b-form-row">
					<label for="b2b_email"><?php esc_html_e( 'Business Email', 'wc-b2b-suite' ); ?> <abbr title="required">*</abbr></label>
					<input type="email" name="b2b_email" id="b2b_email" required autocomplete="email">
				</div>

				<div class="wc-b2b-form-row">
					<label for="b2b_phone"><?php esc_html_e( 'Phone Number', 'wc-b2b-suite' ); ?></label>
					<input type="tel" name="b2b_phone" id="b2b_phone" autocomplete="tel">
				</div>

				<div class="wc-b2b-form-row">
					<label for="b2b_business_type"><?php esc_html_e( 'Business Type', 'wc-b2b-suite' ); ?> <abbr title="required">*</abbr></label>
					<select name="b2b_business_type" id="b2b_business_type" required>
						<option value=""><?php esc_html_e( '— Select —', 'wc-b2b-suite' ); ?></option>
						<option value="retailer"><?php esc_html_e( 'Retailer', 'wc-b2b-suite' ); ?></option>
						<option value="distributor"><?php esc_html_e( 'Distributor', 'wc-b2b-suite' ); ?></option>
						<option value="manufacturer"><?php esc_html_e( 'Manufacturer', 'wc-b2b-suite' ); ?></option>
						<option value="other"><?php esc_html_e( 'Other', 'wc-b2b-suite' ); ?></option>
					</select>
				</div>

				<div class="wc-b2b-form-row">
					<label for="b2b_message"><?php esc_html_e( 'Additional Information', 'wc-b2b-suite' ); ?></label>
					<textarea name="b2b_message" id="b2b_message" rows="4"></textarea>
				</div>

				<div class="wc-b2b-form-row">
					<label for="b2b_password"><?php esc_html_e( 'Password', 'wc-b2b-suite' ); ?> <abbr title="required">*</abbr></label>
					<input type="password" name="b2b_password" id="b2b_password" required autocomplete="new-password">
				</div>

				<div class="wc-b2b-form-row">
					<label for="b2b_password_confirm"><?php esc_html_e( 'Confirm Password', 'wc-b2b-suite' ); ?> <abbr title="required">*</abbr></label>
					<input type="password" name="b2b_password_confirm" id="b2b_password_confirm" required autocomplete="new-password">
				</div>

				<div class="wc-b2b-form-row">
					<button type="submit" class="button wc-b2b-submit-btn">
						<?php esc_html_e( 'Submit Application', 'wc-b2b-suite' ); ?>
					</button>
				</div>
				<p class="wc-b2b-auth-switch">
					<?php esc_html_e( 'Already approved?', 'wc-b2b-suite' ); ?>
					<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Login to your account', 'wc-b2b-suite' ); ?></a>
				</p>
			</form>

			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_login_form(): string {
		if ( is_user_logged_in() ) {
			return '<p>' . esc_html__( 'You are already logged in.', 'wc-b2b-suite' ) . '</p>';
		}

		ob_start();
		?>
		<div class="wc-b2b-registration-wrap">
			<form method="post" class="wc-b2b-register-form wc-b2b-auth-card" novalidate>
				<?php wp_nonce_field( 'wc_b2b_login', '_b2b_login_nonce' ); ?>
				<input type="hidden" name="action" value="wc_b2b_login">
				<h2><?php esc_html_e( 'B2B Account Login', 'wc-b2b-suite' ); ?></h2>
				<p class="wc-b2b-form-intro">
					<?php esc_html_e( 'Sign in to access wholesale pricing, order history, and quick reorder options.', 'wc-b2b-suite' ); ?>
				</p>
				<div class="wc-b2b-form-row">
					<label for="b2b_login_email"><?php esc_html_e( 'Email Address', 'wc-b2b-suite' ); ?></label>
					<input type="email" name="b2b_login_email" id="b2b_login_email" required autocomplete="email">
				</div>
				<div class="wc-b2b-form-row">
					<label for="b2b_login_password"><?php esc_html_e( 'Password', 'wc-b2b-suite' ); ?></label>
					<input type="password" name="b2b_login_password" id="b2b_login_password" required autocomplete="current-password">
				</div>
				<div class="wc-b2b-form-row">
					<button type="submit" class="button wc-b2b-submit-btn"><?php esc_html_e( 'Log In', 'wc-b2b-suite' ); ?></button>
				</div>
				<p class="wc-b2b-auth-switch">
					<?php esc_html_e( 'Need a wholesale account?', 'wc-b2b-suite' ); ?>
					<a href="<?php echo esc_url( add_query_arg( 'show', 'register', wc_get_page_permalink( 'myaccount' ) ) ); ?>"><?php esc_html_e( 'Apply for B2B access', 'wc-b2b-suite' ); ?></a>
				</p>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/** Render the login widget / avatar. */
	public static function render_login_widget(): string {
		if ( is_user_logged_in() ) {
			$user = wp_get_current_user();
			$first_name = $user->first_name ? $user->first_name : $user->display_name;
			$initial = strtoupper( substr( $first_name, 0, 1 ) );
			$dashboard_url = wc_get_page_permalink( 'myaccount' );
			
			ob_start();
			?>
			<a href="<?php echo esc_url( $dashboard_url ); ?>" class="wc-b2b-widget-avatar" title="<?php esc_attr_e( 'My Account', 'wc-b2b-suite' ); ?>">
				<span class="wc-b2b-avatar-circle"><?php echo esc_html( $initial ); ?></span>
			</a>
			<?php
			return ob_get_clean();
		}

		$login_url = wc_get_page_permalink( 'myaccount' );
		ob_start();
		?>
		<a href="<?php echo esc_url( $login_url ); ?>" class="wc-b2b-btn wc-b2b-widget-login-btn">
			<?php esc_html_e( 'B2B Login', 'wc-b2b-suite' ); ?>
		</a>
		<?php
		return ob_get_clean();
	}

	/** Process the form POST. */
	public static function handle_submission(): void {
		if (
			! isset( $_POST['action'] ) ||
			'wc_b2b_register' !== $_POST['action'] ||
			! isset( $_POST['_b2b_nonce'] )
		) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_key( $_POST['_b2b_nonce'] ), self::NONCE_ACTION ) ) {
			self::set_form_error( __( 'Security check failed. Please try again.', 'wc-b2b-suite' ) );
			return;
		}

		// Sanitize inputs.
		$first_name    = sanitize_text_field( wp_unslash( $_POST['b2b_first_name'] ?? '' ) );
		$last_name     = sanitize_text_field( wp_unslash( $_POST['b2b_last_name'] ?? '' ) );
		$company       = sanitize_text_field( wp_unslash( $_POST['b2b_company'] ?? '' ) );
		$email         = sanitize_email( wp_unslash( $_POST['b2b_email'] ?? '' ) );
		$phone         = sanitize_text_field( wp_unslash( $_POST['b2b_phone'] ?? '' ) );
		$business_type = sanitize_key( wp_unslash( $_POST['b2b_business_type'] ?? '' ) );
		$message       = sanitize_textarea_field( wp_unslash( $_POST['b2b_message'] ?? '' ) );
		$password      = wp_unslash( $_POST['b2b_password'] ?? '' );
		$password_conf = wp_unslash( $_POST['b2b_password_confirm'] ?? '' );

		// Validate.
		if ( ! $first_name || ! $last_name || ! $company || ! $email || ! $business_type || ! $password ) {
			self::set_form_error( __( 'Please fill in all required fields.', 'wc-b2b-suite' ) );
			return;
		}

		if ( ! is_email( $email ) ) {
			self::set_form_error( __( 'Please enter a valid email address.', 'wc-b2b-suite' ) );
			return;
		}

		if ( email_exists( $email ) ) {
			self::set_form_error( __( 'An account with this email already exists.', 'wc-b2b-suite' ) );
			return;
		}

		if ( $password !== $password_conf ) {
			self::set_form_error( __( 'Passwords do not match.', 'wc-b2b-suite' ) );
			return;
		}

		if ( strlen( $password ) < 8 ) {
			self::set_form_error( __( 'Password must be at least 8 characters.', 'wc-b2b-suite' ) );
			return;
		}

		// Create user with pending role.
		$username = wc_create_new_customer_username( $email );
		$user_id  = wp_insert_user(
			[
				'user_login'  => $username,
				'user_email'  => $email,
				'user_pass'   => $password,
				'first_name'  => $first_name,
				'last_name'   => $last_name,
				'role'        => Roles::ROLE_B2B_PENDING,
			]
		);

		if ( is_wp_error( $user_id ) ) {
			self::set_form_error( $user_id->get_error_message() );
			return;
		}

		// Save business meta.
		update_user_meta( $user_id, 'b2b_company',       $company );
		update_user_meta( $user_id, 'b2b_phone',         $phone );
		update_user_meta( $user_id, 'b2b_business_type', $business_type );
		update_user_meta( $user_id, 'b2b_message',       $message );
		update_user_meta( $user_id, 'billing_company',   $company );
		update_user_meta( $user_id, 'billing_phone',     $phone );
		update_user_meta( $user_id, 'b2b_application_status', 'pending' );

		/**
		 * Fires after a new B2B user is registered.
		 *
		 * @param int $user_id Newly created user ID.
		 */
		do_action( 'wc_b2b_user_registered', $user_id );

		self::set_form_success(
			__( 'Thank you! Your application has been submitted. Admin approval is required before you can log in.', 'wc-b2b-suite' )
		);
	}

	public static function handle_login_submission(): void {
		if (
			! isset( $_POST['action'] ) ||
			'wc_b2b_login' !== $_POST['action'] ||
			! isset( $_POST['_b2b_login_nonce'] )
		) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_key( $_POST['_b2b_login_nonce'] ), 'wc_b2b_login' ) ) {
			wc_add_notice( __( 'Security check failed. Please try again.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		$email    = sanitize_email( wp_unslash( $_POST['b2b_login_email'] ?? '' ) );
		$password = (string) wp_unslash( $_POST['b2b_login_password'] ?? '' );
		$user     = get_user_by( 'email', $email );

		if ( ! $user ) {
			wc_add_notice( __( 'No user found with this email address.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		$signon = wp_signon(
			[
				'user_login'    => $user->user_login,
				'user_password' => $password,
				'remember'      => true,
			],
			is_ssl()
		);

		if ( is_wp_error( $signon ) ) {
			wc_add_notice( __( 'Login failed. Check your credentials and try again.', 'wc-b2b-suite' ), 'error' );
			return;
		}

		if ( Roles::is_pending( (int) $signon->ID ) ) {
			wp_logout();
			wc_add_notice( __( 'Your B2B application is still pending approval.', 'wc-b2b-suite' ), 'notice' );
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}

		$application_status = (string) get_user_meta( (int) $signon->ID, 'b2b_application_status', true );
		if ( 'rejected' === $application_status ) {
			wp_logout();
			wc_add_notice( __( 'Your B2B application was rejected. Please contact support or submit a new request.', 'wc-b2b-suite' ), 'error' );
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}

		wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
		exit;
	}

	/** Send admin notification email. */
	public static function notify_admin( int $user_id ): void {
		$user    = get_userdata( $user_id );
		$company = get_user_meta( $user_id, 'b2b_company', true );
		$subject = sprintf(
			/* translators: %s: Company name */
			__( 'New B2B Account Application: %s', 'wc-b2b-suite' ),
			$company
		);
		$approve_url = add_query_arg(
			[
				'page'    => 'wc-b2b-approvals',
				'user_id' => $user_id,
				'action'  => 'approve',
				'_wpnonce'=> wp_create_nonce( 'b2b_approve_' . $user_id ),
			],
			admin_url( 'admin.php' )
		);
		$body = sprintf(
			/* translators: 1: Full name, 2: Email, 3: Company, 4: Approve URL */
			__( "A new B2B account application has been received.\n\nName: %1\$s\nEmail: %2\$s\nCompany: %3\$s\n\nApprove this account: %4\$s", 'wc-b2b-suite' ),
			$user->display_name,
			$user->user_email,
			$company,
			$approve_url
		);
		$admin_email = get_option( 'wc_b2b_admin_email', get_option( 'admin_email' ) );
		wp_mail( $admin_email, $subject, $body );
	}

	/** Send approval notification to the user. */
	public static function notify_user_approved( int $user_id ): void {
		$user    = get_userdata( $user_id );
		$subject = get_bloginfo( 'name' ) . ' — ' . __( 'Your wholesale account has been approved!', 'wc-b2b-suite' );
		$body    = sprintf(
			/* translators: 1: User's first name, 2: Login URL */
			__( "Hi %1\$s,\n\nGreat news! Your B2B wholesale account has been approved.\nYou can now log in and access wholesale pricing: %2\$s\n\nThank you!", 'wc-b2b-suite' ),
			$user->first_name ?: $user->display_name,
			add_query_arg(
				[
					'b2b_status' => 'approved',
				],
				wc_get_page_permalink( 'myaccount' )
			)
		);
		wp_mail( $user->user_email, $subject, $body );
	}

	// -----------------------------------------------------------------------
	// Session-based form feedback helpers.
	// -----------------------------------------------------------------------

	private static function set_form_error( string $msg ): void {
		WC()->session && WC()->session->set( 'b2b_form_error', $msg );
	}

	private static function get_form_error(): string {
		if ( ! WC()->session ) {
			return '';
		}
		$err = (string) WC()->session->get( 'b2b_form_error', '' );
		WC()->session->set( 'b2b_form_error', '' );
		return $err;
	}

	private static function set_form_success( string $msg ): void {
		WC()->session && WC()->session->set( 'b2b_form_success', $msg );
	}

	private static function get_form_success(): string {
		if ( ! WC()->session ) {
			return '';
		}
		$msg = (string) WC()->session->get( 'b2b_form_success', '' );
		WC()->session->set( 'b2b_form_success', '' );
		return $msg;
	}
}
