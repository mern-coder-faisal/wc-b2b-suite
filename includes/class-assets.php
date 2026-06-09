<?php
/**
 * Enqueue front-end and admin assets.
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and enqueues plugin stylesheets and scripts.
 */
class Assets {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts',    [ __CLASS__, 'enqueue_frontend' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_admin' ] );
	}

	/** Enqueue front-end CSS & JS. */
	public static function enqueue_frontend(): void {
		if ( ! self::should_enqueue_frontend_assets() ) {
			return;
		}

		wp_enqueue_style(
			'wc-b2b-suite',
			WC_B2B_SUITE_URL . 'assets/css/b2b-suite.css',
			[ 'woocommerce-general' ],
			WC_B2B_SUITE_VERSION
		);
		wp_add_inline_style( 'wc-b2b-suite', self::get_design_css_variables() );

		if ( Roles::is_approved_b2b() ) {
			wp_enqueue_script(
				'wc-b2b-suite',
				WC_B2B_SUITE_URL . 'assets/js/b2b-suite.js',
				[ 'jquery', 'wc-add-to-cart' ],
				WC_B2B_SUITE_VERSION,
				true
			);

			wp_localize_script(
				'wc-b2b-suite',
				'wcB2B',
				[
					'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
					'nonce'     => wp_create_nonce( 'wc_b2b_ajax' ),
					'cartUrl'   => wc_get_cart_url(),
					'i18n'      => [
						'added'   => __( 'Added to cart!', 'wc-b2b-suite' ),
						'error'   => __( 'Could not add to cart.', 'wc-b2b-suite' ),
						'adding'  => __( 'Adding…', 'wc-b2b-suite' ),
					],
				]
			);
		}

		wp_enqueue_script(
			'wc-b2b-suite-auth',
			WC_B2B_SUITE_URL . 'assets/js/b2b-suite-auth.js',
			[],
			WC_B2B_SUITE_VERSION,
			true
		);
	}

	/** Enqueue admin-only CSS. */
	public static function enqueue_admin( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, [ 'woocommerce_page_wc-b2b-suite', 'woocommerce_page_wc-b2b-approvals' ], true ) ) {
			return;
		}
		wp_enqueue_style(
			'wc-b2b-suite-admin',
			WC_B2B_SUITE_URL . 'assets/css/b2b-suite-admin.css',
			[],
			WC_B2B_SUITE_VERSION
		);
		wp_add_inline_style( 'wc-b2b-suite-admin', self::get_design_css_variables() );

		if ( 'woocommerce_page_wc-b2b-approvals' === $hook_suffix ) {
			wp_enqueue_script(
				'wc-b2b-suite-admin',
				WC_B2B_SUITE_URL . 'assets/js/b2b-suite-admin.js',
				[ 'jquery' ],
				WC_B2B_SUITE_VERSION,
				true
			);

			wp_localize_script(
				'wc-b2b-suite-admin',
				'wcB2BAdmin',
				[
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'wc_b2b_admin_approval' ),
					'i18n'    => [
						'processing' => __( 'Processing...', 'wc-b2b-suite' ),
						'rejectConfirm' => __( 'Reject this application?', 'wc-b2b-suite' ),
						'failed' => __( 'Something went wrong. Please try again.', 'wc-b2b-suite' ),
					],
				]
			);
		}
	}

	private static function should_enqueue_frontend_assets(): bool {
		if ( is_woocommerce() || is_account_page() || is_cart() || is_checkout() ) {
			return true;
		}

		if ( is_singular() ) {
			$post = get_post();
			if ( $post instanceof \WP_Post ) {
				$content = (string) $post->post_content;
				if ( has_shortcode( $content, 'wc_b2b_register_form' ) || has_shortcode( $content, 'wc_b2b_login_form' ) ) {
					return true;
				}
			}
		}

		return false;
	}

	private static function get_design_css_variables(): string {
		$primary      = sanitize_hex_color( (string) get_option( 'wc_b2b_primary_color', '#2563eb' ) ) ?: '#2563eb';
		$primary_hover= sanitize_hex_color( (string) get_option( 'wc_b2b_primary_hover', '#1d4ed8' ) ) ?: '#1d4ed8';
		$whatsapp     = sanitize_hex_color( (string) get_option( 'wc_b2b_whatsapp_color', '#25d366' ) ) ?: '#25d366';
		$email        = sanitize_hex_color( (string) get_option( 'wc_b2b_email_color', '#6b7280' ) ) ?: '#6b7280';
		$dash_bg      = sanitize_hex_color( (string) get_option( 'wc_b2b_dashboard_bg', '#f8fafc' ) ) ?: '#f8fafc';
		$dash_text    = sanitize_hex_color( (string) get_option( 'wc_b2b_dashboard_text', '#374151' ) ) ?: '#374151';
		$dash_heading = sanitize_hex_color( (string) get_option( 'wc_b2b_dashboard_heading', '#111827' ) ) ?: '#111827';
		$dash_font    = sanitize_text_field( (string) get_option( 'wc_b2b_dashboard_font', 'inherit' ) );
		$radius       = absint( get_option( 'wc_b2b_radius', 8 ) );

		return sprintf(
			':root{--b2b-primary:%1$s;--b2b-primary-hover:%2$s;--b2b-whatsapp:%3$s;--b2b-email:%4$s;--b2b-radius:%5$spx;--b2b-dash-bg:%6$s;--b2b-dash-text:%7$s;--b2b-dash-heading:%8$s;--b2b-dash-font:%9$s;}',
			$primary,
			$primary_hover,
			$whatsapp,
			$email,
			min( $radius, 24 ),
			$dash_bg,
			$dash_text,
			$dash_heading,
			$dash_font
		);
	}
}
