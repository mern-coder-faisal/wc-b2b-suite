<?php
/**
 * Admin panel: B2B user approvals, settings page.
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * WP-Admin UI for managing B2B users and plugin settings.
 */
class Admin {

	public static function init(): void {
		add_action( 'admin_menu',            [ __CLASS__, 'add_menu_pages' ] );
		add_action( 'admin_init',            [ __CLASS__, 'handle_approval_action' ] );
		add_action( 'wp_ajax_wc_b2b_process_approval', [ __CLASS__, 'handle_approval_ajax' ] );
		add_action( 'admin_init',            [ __CLASS__, 'register_settings' ] );

		// Add user meta fields in the WP user profile editor.
		add_action( 'show_user_profile',     [ __CLASS__, 'render_user_b2b_fields' ] );
		add_action( 'edit_user_profile',     [ __CLASS__, 'render_user_b2b_fields' ] );
		add_action( 'personal_options_update',  [ __CLASS__, 'save_user_b2b_fields' ] );
		add_action( 'edit_user_profile_update', [ __CLASS__, 'save_user_b2b_fields' ] );

		// Add "B2B Status" column to the Users list.
		add_filter( 'manage_users_columns',       [ __CLASS__, 'add_users_column' ] );
		add_filter( 'manage_users_custom_column', [ __CLASS__, 'render_users_column' ], 10, 3 );
	}

	// -----------------------------------------------------------------------
	// Menu pages.
	// -----------------------------------------------------------------------

	public static function add_menu_pages(): void {
		add_submenu_page(
			'woocommerce',
			__( 'B2B Suite', 'wc-b2b-suite' ),
			__( 'B2B Suite', 'wc-b2b-suite' ),
			'manage_woocommerce',
			'wc-b2b-suite',
			[ __CLASS__, 'render_settings_page' ]
		);

		add_submenu_page(
			'woocommerce',
			__( 'B2B Pending Approvals', 'wc-b2b-suite' ),
			__( 'B2B Approvals', 'wc-b2b-suite' ),
			'manage_woocommerce',
			'wc-b2b-approvals',
			[ __CLASS__, 'render_approvals_page' ]
		);
	}

	// -----------------------------------------------------------------------
	// Settings page.
	// -----------------------------------------------------------------------

	public static function register_settings(): void {
		register_setting( 'wc_b2b_settings', 'wc_b2b_admin_email',     [ 'sanitize_callback' => 'sanitize_email' ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_whatsapp_number', [ 'sanitize_callback' => 'sanitize_text_field' ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_enquiry_email',   [ 'sanitize_callback' => 'sanitize_email' ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_primary_color',   [ 'sanitize_callback' => [ __CLASS__, 'sanitize_color' ] ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_primary_hover',   [ 'sanitize_callback' => [ __CLASS__, 'sanitize_color' ] ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_whatsapp_color',  [ 'sanitize_callback' => [ __CLASS__, 'sanitize_color' ] ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_email_color',     [ 'sanitize_callback' => [ __CLASS__, 'sanitize_color' ] ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_radius',          [ 'sanitize_callback' => [ __CLASS__, 'sanitize_radius' ] ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_dashboard_bg',    [ 'sanitize_callback' => [ __CLASS__, 'sanitize_color' ] ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_dashboard_text',  [ 'sanitize_callback' => [ __CLASS__, 'sanitize_color' ] ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_dashboard_heading',[ 'sanitize_callback' => [ __CLASS__, 'sanitize_color' ] ] );
		register_setting( 'wc_b2b_settings', 'wc_b2b_dashboard_font',  [ 'sanitize_callback' => 'sanitize_text_field' ] );
	}

	public static function render_settings_page(): void {
		$design_fields = [
			'wc_b2b_primary_color'  => [ __( 'Primary Color', 'wc-b2b-suite' ), '#2563eb' ],
			'wc_b2b_primary_hover'  => [ __( 'Primary Hover', 'wc-b2b-suite' ), '#1d4ed8' ],
			'wc_b2b_whatsapp_color' => [ __( 'WhatsApp Color', 'wc-b2b-suite' ), '#25d366' ],
			'wc_b2b_email_color'    => [ __( 'Email Button Color', 'wc-b2b-suite' ), '#6b7280' ],
			'wc_b2b_dashboard_bg'   => [ __( 'Dashboard Background', 'wc-b2b-suite' ), '#f8fafc' ],
			'wc_b2b_dashboard_text' => [ __( 'Dashboard Text', 'wc-b2b-suite' ), '#374151' ],
			'wc_b2b_dashboard_heading' => [ __( 'Dashboard Heading', 'wc-b2b-suite' ), '#111827' ],
		];
		?>
		<div class="wrap wc-b2b-admin-wrap">
			<h1><?php esc_html_e( 'WooCommerce B2B Suite Settings', 'wc-b2b-suite' ); ?></h1>
			<p class="wc-b2b-admin-intro">
				<?php esc_html_e( 'Control contact channels and the visual style of all B2B plugin components from one place.', 'wc-b2b-suite' ); ?>
			</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'wc_b2b_settings' ); ?>
				<div class="wc-b2b-settings-grid">
					<section class="wc-b2b-settings-card">
						<h2><?php esc_html_e( 'Contact Settings', 'wc-b2b-suite' ); ?></h2>
						<table class="form-table">
							<tr>
								<th><label for="wc_b2b_admin_email"><?php esc_html_e( 'Admin Notification Email', 'wc-b2b-suite' ); ?></label></th>
								<td>
									<input type="email" id="wc_b2b_admin_email" name="wc_b2b_admin_email"
										value="<?php echo esc_attr( get_option( 'wc_b2b_admin_email', get_option( 'admin_email' ) ) ); ?>"
										class="regular-text">
									<p class="description"><?php esc_html_e( 'Receives "Pending Approval" emails for new registrations.', 'wc-b2b-suite' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><label for="wc_b2b_whatsapp_number"><?php esc_html_e( 'WhatsApp Number', 'wc-b2b-suite' ); ?></label></th>
								<td>
									<input type="text" id="wc_b2b_whatsapp_number" name="wc_b2b_whatsapp_number"
										value="<?php echo esc_attr( get_option( 'wc_b2b_whatsapp_number', '' ) ); ?>"
										placeholder="+601234567890" class="regular-text">
									<p class="description"><?php esc_html_e( 'Include country code, e.g. +601234567890', 'wc-b2b-suite' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><label for="wc_b2b_enquiry_email"><?php esc_html_e( 'Enquiry Email', 'wc-b2b-suite' ); ?></label></th>
								<td>
									<input type="email" id="wc_b2b_enquiry_email" name="wc_b2b_enquiry_email"
										value="<?php echo esc_attr( get_option( 'wc_b2b_enquiry_email', get_option( 'admin_email' ) ) ); ?>"
										class="regular-text">
								</td>
							</tr>
						</table>
					</section>

					<section class="wc-b2b-settings-card">
						<h2><?php esc_html_e( 'UI Design Settings', 'wc-b2b-suite' ); ?></h2>
						<table class="form-table">
							<?php foreach ( $design_fields as $field_id => $field_data ) : ?>
							<tr>
								<th><label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field_data[0] ); ?></label></th>
								<td>
									<input type="color"
										id="<?php echo esc_attr( $field_id ); ?>"
										name="<?php echo esc_attr( $field_id ); ?>"
										value="<?php echo esc_attr( get_option( $field_id, $field_data[1] ) ); ?>">
								</td>
							</tr>
							<?php endforeach; ?>
							<tr>
								<th><label for="wc_b2b_radius"><?php esc_html_e( 'Border Radius (px)', 'wc-b2b-suite' ); ?></label></th>
								<td>
									<input type="number" min="0" max="24" step="1" id="wc_b2b_radius" name="wc_b2b_radius"
										value="<?php echo esc_attr( get_option( 'wc_b2b_radius', 8 ) ); ?>">
								</td>
							</tr>
							<tr>
								<th><label for="wc_b2b_dashboard_font"><?php esc_html_e( 'Dashboard Font Family', 'wc-b2b-suite' ); ?></label></th>
								<td>
									<input type="text" id="wc_b2b_dashboard_font" name="wc_b2b_dashboard_font"
										value="<?php echo esc_attr( get_option( 'wc_b2b_dashboard_font', 'inherit' ) ); ?>"
										class="regular-text"
										placeholder="Inter, Arial, sans-serif">
								</td>
							</tr>
						</table>
					</section>
				</div>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	// -----------------------------------------------------------------------
	// Approvals page.
	// -----------------------------------------------------------------------

	public static function render_approvals_page(): void {
		$applicants = self::get_b2b_applicants();
		?>
		<div class="wrap wc-b2b-admin-wrap">
			<h1><?php esc_html_e( 'B2B Pending Approvals', 'wc-b2b-suite' ); ?></h1>
			<p class="wc-b2b-admin-intro">
				<?php esc_html_e( 'Review B2B applications and update status without reloading this page.', 'wc-b2b-suite' ); ?>
			</p>
			<div class="notice notice-success wc-b2b-admin-notice is-dismissible" style="display:none;"></div>

			<?php if ( empty( $applicants ) ) : ?>
				<div class="wc-b2b-empty-state"><?php esc_html_e( 'No pending B2B applications.', 'wc-b2b-suite' ); ?></div>
			<?php else : ?>
				<div class="wc-b2b-approvals-table-wrap">
					<table class="widefat striped wc-b2b-approvals-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Name', 'wc-b2b-suite' ); ?></th>
								<th><?php esc_html_e( 'Email', 'wc-b2b-suite' ); ?></th>
								<th><?php esc_html_e( 'Company', 'wc-b2b-suite' ); ?></th>
								<th><?php esc_html_e( 'Business Type', 'wc-b2b-suite' ); ?></th>
								<th><?php esc_html_e( 'Registered', 'wc-b2b-suite' ); ?></th>
								<th><?php esc_html_e( 'Status', 'wc-b2b-suite' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'wc-b2b-suite' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $applicants as $user ) : ?>
								<?php $status_data = self::get_user_status_data( $user ); ?>
								<tr class="wc-b2b-approval-row" data-user-id="<?php echo esc_attr( (string) $user->ID ); ?>">
									<td><?php echo esc_html( $user->display_name ); ?></td>
									<td><?php echo esc_html( $user->user_email ); ?></td>
									<td><?php echo esc_html( (string) get_user_meta( $user->ID, 'b2b_company', true ) ); ?></td>
									<td><?php echo esc_html( (string) get_user_meta( $user->ID, 'b2b_business_type', true ) ); ?></td>
									<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $user->user_registered ) ) ); ?></td>
									<td>
										<span class="wc-b2b-pill <?php echo esc_attr( $status_data['class'] ); ?>">
											<?php echo esc_html( $status_data['label'] ); ?>
										</span>
									</td>
									<td class="wc-b2b-approval-actions">
										<?php foreach ( [ Roles::ROLE_B2B_TIER1 => __( 'Approve Tier 1', 'wc-b2b-suite' ), Roles::ROLE_B2B_TIER2 => __( 'Approve Tier 2', 'wc-b2b-suite' ) ] as $role => $label ) : ?>
											<button
												type="button"
												class="button button-primary wc-b2b-approval-action"
												data-action="approve"
												data-role="<?php echo esc_attr( $role ); ?>"
												data-user-id="<?php echo esc_attr( (string) $user->ID ); ?>"
											>
												<?php echo esc_html( $label ); ?>
											</button>
										<?php endforeach; ?>
										<button
											type="button"
											class="button button-secondary wc-b2b-approval-action"
											data-action="reject"
											data-user-id="<?php echo esc_attr( (string) $user->ID ); ?>"
										>
											<?php esc_html_e( 'Reject', 'wc-b2b-suite' ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Handle approve/reject admin action. */
	public static function handle_approval_action(): void {
		if (
			! isset( $_GET['page'], $_GET['action'], $_GET['user_id'], $_GET['_wpnonce'] ) ||
			'wc-b2b-approvals' !== $_GET['page']
		) {
			return;
		}

		$user_id = absint( $_GET['user_id'] );
		$action  = sanitize_key( $_GET['action'] );

		if ( ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'b2b_approve_' . $user_id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wc-b2b-suite' ) );
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'wc-b2b-suite' ) );
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_safe_redirect( admin_url( 'admin.php?page=wc-b2b-approvals&notice=user_not_found' ) );
			exit;
		}

		if ( 'approve' === $action ) {
			$new_role = sanitize_key( $_GET['role'] ?? Roles::ROLE_B2B_TIER1 );
			if ( ! in_array( $new_role, Roles::APPROVED_ROLES, true ) ) {
				$new_role = Roles::ROLE_B2B_TIER1;
			}
			$user->set_role( $new_role );
			update_user_meta( $user_id, 'b2b_application_status', 'approved' );
			delete_user_meta( $user_id, 'b2b_rejected_at' );
			do_action( 'wc_b2b_user_approved', $user_id );
		} elseif ( 'reject' === $action ) {
			$user->set_role( 'customer' );
			update_user_meta( $user_id, 'b2b_application_status', 'rejected' );
			update_user_meta( $user_id, 'b2b_rejected_at', current_time( 'mysql' ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=wc-b2b-approvals&notice=done' ) );
		exit;
	}

	/** Handle approval actions via AJAX for instant row updates. */
	public static function handle_approval_ajax(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( [ 'message' => __( 'You do not have permission.', 'wc-b2b-suite' ) ], 403 );
		}

		check_ajax_referer( 'wc_b2b_admin_approval', 'nonce' );

		$user_id = absint( $_POST['user_id'] ?? 0 );
		$action  = sanitize_key( wp_unslash( $_POST['approval_action'] ?? '' ) );
		$role    = sanitize_key( wp_unslash( $_POST['role'] ?? '' ) );

		if ( ! $user_id || ! in_array( $action, [ 'approve', 'reject' ], true ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid request.', 'wc-b2b-suite' ) ], 400 );
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( [ 'message' => __( 'User not found.', 'wc-b2b-suite' ) ], 404 );
		}

		if ( 'approve' === $action ) {
			if ( ! in_array( $role, Roles::APPROVED_ROLES, true ) ) {
				$role = Roles::ROLE_B2B_TIER1;
			}

			$user->set_role( $role );
			update_user_meta( $user_id, 'b2b_application_status', 'approved' );
			delete_user_meta( $user_id, 'b2b_rejected_at' );
			do_action( 'wc_b2b_user_approved', $user_id );
		} else {
			$user->set_role( 'customer' );
			update_user_meta( $user_id, 'b2b_application_status', 'rejected' );
			update_user_meta( $user_id, 'b2b_rejected_at', current_time( 'mysql' ) );
		}

		$updated_user = get_userdata( $user_id );
		$status_data  = self::get_user_status_data( $updated_user ?: $user );

		wp_send_json_success(
			[
				'status_label'   => $status_data['label'],
				'status_class'   => $status_data['class'],
				'success_notice' => 'approve' === $action
					? __( 'Application approved successfully.', 'wc-b2b-suite' )
					: __( 'Application rejected and moved to customer role.', 'wc-b2b-suite' ),
			]
		);
	}

	// -----------------------------------------------------------------------
	// Users screen column.
	// -----------------------------------------------------------------------

	public static function add_users_column( array $columns ): array {
		$columns['b2b_status'] = __( 'B2B Status', 'wc-b2b-suite' );
		return $columns;
	}

	public static function render_users_column( string $output, string $column_name, int $user_id ): string {
		if ( 'b2b_status' !== $column_name ) {
			return $output;
		}
		$user = get_userdata( $user_id );
		if ( in_array( Roles::ROLE_B2B_PENDING, (array) $user->roles, true ) ) {
			return '<span style="color:orange;">⏳ ' . esc_html__( 'Pending', 'wc-b2b-suite' ) . '</span>';
		}
		if ( Roles::is_approved_b2b( $user_id ) ) {
			$tier = Roles::get_pricing_tier( $user_id );
			return '<span style="color:green;">✔ ' . esc_html( ucfirst( $tier ) ) . '</span>';
		}
		return '—';
	}

	// -----------------------------------------------------------------------
	// User profile fields.
	// -----------------------------------------------------------------------

	public static function render_user_b2b_fields( \WP_User $user ): void {
		?>
		<h2><?php esc_html_e( 'B2B Account Details', 'wc-b2b-suite' ); ?></h2>
		<table class="form-table">
			<?php
			$fields = [
				'b2b_company'       => __( 'Company', 'wc-b2b-suite' ),
				'b2b_phone'         => __( 'Phone', 'wc-b2b-suite' ),
				'b2b_business_type' => __( 'Business Type', 'wc-b2b-suite' ),
			];
			foreach ( $fields as $key => $label ) :
				?>
				<tr>
					<th><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td>
						<input type="text" id="<?php echo esc_attr( $key ); ?>"
						       name="<?php echo esc_attr( $key ); ?>"
						       value="<?php echo esc_attr( get_user_meta( $user->ID, $key, true ) ); ?>"
						       class="regular-text">
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
		<?php wp_nonce_field( 'save_b2b_user_fields_' . $user->ID, '_b2b_user_nonce' ); ?>
		<?php
	}

	public static function save_user_b2b_fields( int $user_id ): void {
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		if ( ! isset( $_POST['_b2b_user_nonce'] ) ||
			 ! wp_verify_nonce( sanitize_key( $_POST['_b2b_user_nonce'] ), 'save_b2b_user_fields_' . $user_id ) ) {
			return;
		}
		foreach ( [ 'b2b_company', 'b2b_phone', 'b2b_business_type' ] as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				update_user_meta( $user_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
	}

	// -----------------------------------------------------------------------
	// Helpers.
	// -----------------------------------------------------------------------

	private static function get_action_url( int $user_id, string $action, string $role = '' ): string {
		$args = [
			'page'     => 'wc-b2b-approvals',
			'action'   => $action,
			'user_id'  => $user_id,
			'_wpnonce' => wp_create_nonce( 'b2b_approve_' . $user_id ),
		];
		if ( $role ) {
			$args['role'] = $role;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Get all users who have applied for B2B, regardless of current status.
	 *
	 * @return \WP_User[]
	 */
	private static function get_b2b_applicants(): array {
		$users_by_meta = get_users(
			[
				'number'     => -1,
				'orderby'    => 'registered',
				'order'      => 'DESC',
				'meta_query' => [
					[
						'key'     => 'b2b_application_status',
						'compare' => 'EXISTS',
					],
				],
			]
		);

		$pending_users = get_users(
			[
				'role'    => Roles::ROLE_B2B_PENDING,
				'number'  => -1,
				'orderby' => 'registered',
				'order'   => 'DESC',
			]
		);

		$indexed = [];
		foreach ( array_merge( $users_by_meta, $pending_users ) as $user ) {
			$indexed[ $user->ID ] = $user;
		}

		return array_values( $indexed );
	}

	/**
	 * Resolve status label/class from current role and application state.
	 *
	 * @return array{label:string,class:string}
	 */
	private static function get_user_status_data( \WP_User $user ): array {
		$user_id = (int) $user->ID;
		if ( Roles::is_pending( $user_id ) ) {
			return [
				'label' => __( 'Pending Approval', 'wc-b2b-suite' ),
				'class' => 'wc-b2b-pill--pending',
			];
		}

		if ( Roles::is_approved_b2b( $user_id ) ) {
			$tier_label = 'tier2' === Roles::get_pricing_tier( $user_id ) ? __( 'Approved (Tier 2)', 'wc-b2b-suite' ) : __( 'Approved (Tier 1)', 'wc-b2b-suite' );
			return [
				'label' => $tier_label,
				'class' => 'wc-b2b-pill--approved',
			];
		}

		$status = (string) get_user_meta( $user_id, 'b2b_application_status', true );
		if ( 'rejected' === $status ) {
			return [
				'label' => __( 'Rejected (Customer)', 'wc-b2b-suite' ),
				'class' => 'wc-b2b-pill--rejected',
			];
		}

		return [
			'label' => __( 'Customer', 'wc-b2b-suite' ),
			'class' => 'wc-b2b-pill--neutral',
		];
	}

	public static function sanitize_color( string $value ): string {
		$sanitized = sanitize_hex_color( $value );
		return $sanitized ?: '#2563eb';
	}

	public static function sanitize_radius( $value ): int {
		$radius = absint( $value );
		return min( $radius, 24 );
	}
}
