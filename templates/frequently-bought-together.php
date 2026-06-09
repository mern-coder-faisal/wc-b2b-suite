<?php
/**
 * Template: Frequently Bought Together (B2B only).
 *
 * Variables available:
 *   $product          \WC_Product   Current product.
 *   $related_products \WC_Product[] Array of related products.
 *
 * @package WC_B2B_Suite
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="wc-b2b-fbt">
	<h2 class="wc-b2b-fbt__title"><?php esc_html_e( 'Frequently Bought Together', 'wc-b2b-suite' ); ?></h2>

	<div class="wc-b2b-fbt__grid">
		<?php foreach ( $related_products as $related ) : /** @var \WC_Product $related */ ?>
		<div class="wc-b2b-fbt__item">
			<a href="<?php echo esc_url( get_permalink( $related->get_id() ) ); ?>">
				<?php echo wp_kses_post( $related->get_image( 'woocommerce_thumbnail' ) ); ?>
				<span class="wc-b2b-fbt__name"><?php echo esc_html( $related->get_name() ); ?></span>
			</a>
			<?php if ( $related->get_sku() ) : ?>
			<span class="b2b-loop-sku">
				<?php esc_html_e( 'Code:', 'wc-b2b-suite' ); ?>
				<strong><?php echo esc_html( $related->get_sku() ); ?></strong>
			</span>
			<?php endif; ?>
			<div class="wc-b2b-fbt__price"><?php echo wp_kses_post( $related->get_price_html() ); ?></div>

			<?php if ( $related->is_purchasable() && $related->is_in_stock() ) : ?>
				<a href="<?php echo esc_url( \WC_B2B_Suite\Quick_Reorder::get_quick_add_url( $related->get_id() ) ); ?>"
				   class="wc-b2b-btn wc-b2b-btn--add-to-cart">
					<?php esc_html_e( '+ Add', 'wc-b2b-suite' ); ?>
				</a>
			<?php endif; ?>
		</div>
		<?php endforeach; ?>
	</div>
</section>
