<?php
/**
 * Template: Product meta table (SKU, Spec, Packing Qty, MOQ, Stock Status).
 *
 * Variables available:
 *   $product     \WC_Product
 *   $sku         string
 *   $size_spec   string
 *   $packing_qty string
 *   $moq         string
 *   $stock       string  — 'instock' | 'outofstock' | 'onbackorder'
 *
 * @package WC_B2B_Suite
 */

defined( 'ABSPATH' ) || exit;

$stock_labels = [
	'instock'      => __( 'In Stock', 'wc-b2b-suite' ),
	'outofstock'   => __( 'Out of Stock', 'wc-b2b-suite' ),
	'onbackorder'  => __( 'On Backorder', 'wc-b2b-suite' ),
];
$stock_label = $stock_labels[ $stock ] ?? ucwords( str_replace( '-', ' ', $stock ) );
$stock_class = 'b2b-stock--' . esc_attr( $stock );
?>
<table class="wc-b2b-product-meta-table">
	<tbody>
		<?php if ( $sku ) : ?>
		<tr>
			<th><?php esc_html_e( 'Product Code', 'wc-b2b-suite' ); ?></th>
			<td><strong class="b2b-product-sku"><?php echo esc_html( $sku ); ?></strong></td>
		</tr>
		<?php endif; ?>

		<?php if ( $size_spec ) : ?>
		<tr>
			<th><?php esc_html_e( 'Size / Spec', 'wc-b2b-suite' ); ?></th>
			<td><?php echo esc_html( $size_spec ); ?></td>
		</tr>
		<?php endif; ?>

		<?php if ( $packing_qty ) : ?>
		<tr>
			<th><?php esc_html_e( 'Packing Qty', 'wc-b2b-suite' ); ?></th>
			<td><?php echo esc_html( $packing_qty ); ?></td>
		</tr>
		<?php endif; ?>

		<?php if ( $moq ) : ?>
		<tr>
			<th><?php esc_html_e( 'MOQ', 'wc-b2b-suite' ); ?></th>
			<td><?php echo esc_html( $moq ); ?></td>
		</tr>
		<?php endif; ?>

		<tr>
			<th><?php esc_html_e( 'Stock Status', 'wc-b2b-suite' ); ?></th>
			<td><span class="b2b-stock <?php echo esc_attr( $stock_class ); ?>"><?php echo esc_html( $stock_label ); ?></span></td>
		</tr>
	</tbody>
</table>
