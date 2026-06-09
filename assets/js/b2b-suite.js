/**
 * WooCommerce B2B Suite – Front-end JS.
 *
 * Handles:
 *  - Quick Add to Cart (AJAX) from product grid and FBT sections.
 *  - Quantity input validation (enforce MOQ).
 */

( function ( $, wcB2B ) {
	'use strict';

	// ── Quick Add to Cart ──────────────────────────────────────────────────

	$( document ).on( 'click', '.wc-b2b-btn--add-to-cart[data-product-id]', function ( e ) {
		e.preventDefault();

		var $btn       = $( this );
		var productId  = $btn.data( 'product-id' );
		var $wrap      = $btn.closest( '.wc-b2b-quick-add' );
		var $qtyInput  = $wrap.length ? $wrap.find( '.wc-b2b-qty-input' ) : null;
		var quantity   = ( $qtyInput && $qtyInput.length ) ? parseInt( $qtyInput.val(), 10 ) || 1 : 1;

		if ( $btn.hasClass( 'is-loading' ) ) {
			return;
		}

		var originalText = $btn.text();
		$btn.addClass( 'is-loading' ).text( wcB2B.i18n.adding );

		$.ajax( {
			url:    wcB2B.ajaxUrl,
			method: 'POST',
			data: {
				action:     'woocommerce_add_to_cart',
				product_id: productId,
				quantity:   quantity,
				nonce:      wcB2B.nonce,
			},
		} )
		.done( function () {
			$btn.text( wcB2B.i18n.added );

			// Trigger WooCommerce cart fragment refresh.
			$( document.body ).trigger( 'wc_fragment_refresh' );

			setTimeout( function () {
				$btn.removeClass( 'is-loading' ).text( originalText );
			}, 2000 );
		} )
		.fail( function () {
			$btn.removeClass( 'is-loading' ).text( wcB2B.i18n.error );
			setTimeout( function () {
				$btn.text( originalText );
			}, 3000 );
		} );
	} );

	// ── Quantity input: enforce minimum ───────────────────────────────────

	$( document ).on( 'change', '.wc-b2b-qty-input', function () {
		var $input = $( this );
		var min    = parseInt( $input.attr( 'min' ), 10 ) || 1;
		var val    = parseInt( $input.val(), 10 );

		if ( isNaN( val ) || val < min ) {
			$input.val( min );
		}
	} );

}( jQuery, window.wcB2B || {} ) );
