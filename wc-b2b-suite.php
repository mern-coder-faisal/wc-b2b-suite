<?php
/**
 * Username:          @faisal182250
 * Plugin Name:       WooCommerce B2B Suite
 * Plugin URI:        https://wordpress.org/plugins/wc-b2b-suite/
 * SVN URL:           https://plugins.svn.wordpress.org/wc-b2b-suite/	
 * Description:       A comprehensive B2B & B2C role-based WooCommerce plugin with wholesale pricing tiers, catalog mode, enquiry buttons, quick reorder, and Elementor widget support.
 * Version:           1.0.0
 * Author:            Faisal Ahmed
 * Author URI:        https://profiles.wordpress.org/faisal182250
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wc-b2b-suite
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

// Plugin constants.
define( 'WC_B2B_SUITE_VERSION',     '1.0.0' );
define( 'WC_B2B_SUITE_FILE',        __FILE__ );
define( 'WC_B2B_SUITE_PATH',        plugin_dir_path( __FILE__ ) );
define( 'WC_B2B_SUITE_URL',         plugin_dir_url( __FILE__ ) );
define( 'WC_B2B_SUITE_BASENAME',    plugin_basename( __FILE__ ) );

/**
 * Main plugin bootstrap — loaded once all plugins are ready.
 */
final class Plugin {

	/** @var Plugin|null Singleton instance. */
	private static ?Plugin $instance = null;

	/** Private constructor — use instance(). */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/** Returns (and lazily creates) the singleton. */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** Load all module files. */
	private function load_dependencies(): void {
		$includes = [
			'includes/class-roles.php',
			'includes/class-access-control.php',
			'includes/class-pricing.php',
			'includes/class-registration.php',
			'includes/class-product-display.php',
			'includes/class-enquiry-buttons.php',
			'includes/class-quick-reorder.php',
			'includes/class-catalog-mode.php',
			'includes/class-admin.php',
			'includes/class-dashboard.php',
			'includes/class-assets.php',
			'includes/class-elementor-widget.php',
		];

		foreach ( $includes as $file ) {
			require_once WC_B2B_SUITE_PATH . $file;
		}
	}

	/** Register top-level hooks. */
	private function init_hooks(): void {
		add_action( 'plugins_loaded',         [ $this, 'load_textdomain' ] );
		add_action( 'plugins_loaded',         [ $this, 'init_modules' ], 20 );
		add_action( 'before_woocommerce_init', [ $this, 'declare_hpos_compat' ] );
	}

	/** Load plugin translations. */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'wc-b2b-suite',
			false,
			dirname( WC_B2B_SUITE_BASENAME ) . '/languages/'
		);
	}

	/** Boot every module. */
	public function init_modules(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_woocommerce_missing' ] );
			return;
		}

		Roles::init();
		Access_Control::init();
		Pricing::init();
		Registration::init();
		Product_Display::init();
		Enquiry_Buttons::init();
		Quick_Reorder::init();
		Catalog_Mode::init();
		Admin::init();
		Dashboard::init();
		Assets::init();

		// Elementor widget — only when Elementor is active.
		if ( did_action( 'elementor/loaded' ) ) {
			Elementor_Widget::init();
		}
	}

	/** Declare WooCommerce HPOS compatibility. */
	public function declare_hpos_compat(): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				WC_B2B_SUITE_FILE,
				true
			);
		}
	}

	/** Admin notice when WooCommerce is not active. */
	public function notice_woocommerce_missing(): void {
		echo '<div class="notice notice-error"><p>' .
			esc_html__( 'WooCommerce B2B Suite requires WooCommerce to be installed and active.', 'wc-b2b-suite' ) .
			'</p></div>';
	}
}

// Activation & deactivation hooks (outside namespace for WP compatibility).
register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\deactivate' );

function activate(): void {
	// The activation hook fires before `plugins_loaded`, so the includes loaded
	// by Plugin::instance() are not yet available. Require the Roles class
	// explicitly here so create_roles() can run safely at activation time.
	require_once WC_B2B_SUITE_PATH . 'includes/class-roles.php';
	Roles::create_roles();
	flush_rewrite_rules();
}

function deactivate(): void {
	flush_rewrite_rules();
}

// Bootstrap.
add_action( 'plugins_loaded', [ Plugin::class, 'instance' ], 0 );
