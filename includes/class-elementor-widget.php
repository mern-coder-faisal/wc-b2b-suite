<?php
/**
 * Elementor Widget: B2B Product Grid with Quick Add.
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Elementor widget bootstrap.
 */
class Elementor_Widget {

	public static function init(): void {
		add_action( 'elementor/widgets/register', [ __CLASS__, 'register_widgets' ] );
	}

	public static function register_widgets( \Elementor\Widgets_Manager $widgets_manager ): void {
		require_once WC_B2B_SUITE_PATH . 'includes/elementor/class-widget-b2b-product-grid.php';
		$widgets_manager->register( new Elementor\Widget_B2B_Product_Grid() );
	}
}
