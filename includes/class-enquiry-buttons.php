<?php
/**
 * WhatsApp and Email enquiry buttons for B2C / guest users.
 *
 * @package WC_B2B_Suite
 */

namespace WC_B2B_Suite;

defined( 'ABSPATH' ) || exit;

/**
 * Renders enquiry buttons in place of the Add-to-Cart button for non-B2B users.
 */
class Enquiry_Buttons {

	public static function init(): void {
		// Render buttons on single product page.
		add_action( 'woocommerce_single_product_summary', [ __CLASS__, 'render_enquiry_buttons' ], 31 );

		// Render buttons in product loop (archive / shop).
		add_action( 'woocommerce_after_shop_loop_item', [ __CLASS__, 'render_loop_enquiry_buttons' ], 10 );
	}

	/** Outputs enquiry buttons on single product pages (non-B2B only). */
	public static function render_enquiry_buttons(): void {
		if ( Roles::is_approved_b2b() ) {
			return;
		}

		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		echo self::get_buttons_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/** Outputs compact enquiry buttons in product loop (non-B2B only). */
	public static function render_loop_enquiry_buttons(): void {
		if ( Roles::is_approved_b2b() ) {
			return;
		}

		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		echo self::get_buttons_html( $product, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Build the HTML for the enquiry buttons.
	 *
	 * @param \WC_Product $product Product object.
	 * @param bool        $compact Whether to render compact (loop) variant.
	 * @return string
	 */
	public static function get_buttons_html( \WC_Product $product, bool $compact = false ): string {
		$whatsapp_number = get_option( 'wc_b2b_whatsapp_number', '' );
		$enquiry_email   = get_option( 'wc_b2b_enquiry_email', get_option( 'admin_email' ) );

		$product_name = $product->get_name();
		$sku          = $product->get_sku();
		$moq          = $product->get_meta( '_b2b_moq' ) ?: '1';

		// Build WhatsApp message: "Hi, I want to order {MOQ} of {Name} (Code: {SKU})."
		$wa_message = sprintf(
			/* translators: 1: Quantity, 2: Product name, 3: SKU */
			__( 'Hi, I want to order %1$s of %2$s (Code: %3$s).', 'wc-b2b-suite' ),
			$moq,
			$product_name,
			$sku
		);
		$wa_url = 'https://wa.me/' . rawurlencode( preg_replace( '/[^0-9]/', '', $whatsapp_number ) ) .
				  '?text=' . rawurlencode( $wa_message );

		$email_subject = sprintf(
			/* translators: %s: Product name */
			__( 'Product Enquiry: %s', 'wc-b2b-suite' ),
			$product_name
		);
		$email_body = sprintf(
			/* translators: 1: Product name, 2: SKU, 3: Product URL */
			__( "Hi,\n\nI am interested in: %1\$s (Code: %2\$s)\n%3\$s\n\nPlease send me more details.", 'wc-b2b-suite' ),
			$product_name,
			$sku,
			get_permalink( $product->get_id() )
		);
		$mail_url = 'mailto:' . rawurlencode( $enquiry_email ) .
					'?subject=' . rawurlencode( $email_subject ) .
					'&body=' . rawurlencode( $email_body );

		$class = $compact ? 'wc-b2b-enquiry-buttons wc-b2b-enquiry-buttons--compact' : 'wc-b2b-enquiry-buttons';

		ob_start();
		?>
		<div class="<?php echo esc_attr( $class ); ?>">
			<?php if ( $whatsapp_number ) : ?>
			<a href="<?php echo esc_url( $wa_url ); ?>"
			   class="wc-b2b-btn wc-b2b-btn--whatsapp"
			   target="_blank"
			   rel="noopener noreferrer">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
				<?php esc_html_e( 'WhatsApp Enquiry', 'wc-b2b-suite' ); ?>
			</a>
			<?php endif; ?>

			<a href="<?php echo esc_url( $mail_url ); ?>"
			   class="wc-b2b-btn wc-b2b-btn--email">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
				<?php esc_html_e( 'Email Enquiry', 'wc-b2b-suite' ); ?>
			</a>
		</div>
		<?php
		return ob_get_clean();
	}
}
