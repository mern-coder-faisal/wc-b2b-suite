( function ( $, config ) {
	'use strict';

	if ( ! config || ! config.ajaxUrl || ! config.nonce ) {
		return;
	}

	function showNotice( message ) {
		var $notice = $( '.wc-b2b-admin-notice' );
		if ( ! $notice.length ) {
			alert( message );
			return;
		}

		$notice.find( 'p' ).remove();
		$notice.append( $( '<p />' ).text( message ) ).show();
		alert( message );
	}

	$( document ).on( 'click', '.wc-b2b-approval-action', function () {
		var $btn    = $( this );
		var userId  = $btn.data( 'user-id' );
		var action  = $btn.data( 'action' );
		var role    = $btn.data( 'role' ) || '';
		var $row    = $btn.closest( '.wc-b2b-approval-row' );
		var $pill   = $row.find( '.wc-b2b-pill' );
		var $buttons= $row.find( '.wc-b2b-approval-action' );
		var originalText = $btn.text();

		if ( 'reject' === action && ! window.confirm( config.i18n.rejectConfirm ) ) {
			return;
		}

		$buttons.prop( 'disabled', true );
		$btn.text( config.i18n.processing );

		$.post(
			config.ajaxUrl,
			{
				action: 'wc_b2b_process_approval',
				nonce: config.nonce,
				user_id: userId,
				approval_action: action,
				role: role
			}
		).done( function ( response ) {
			if ( ! response || ! response.success || ! response.data ) {
				showNotice( config.i18n.failed );
				return;
			}

			$pill
				.removeClass( 'wc-b2b-pill--pending wc-b2b-pill--approved wc-b2b-pill--rejected wc-b2b-pill--neutral' )
				.addClass( response.data.status_class )
				.text( response.data.status_label );

			showNotice( response.data.success_notice );
		} ).fail( function () {
			showNotice( config.i18n.failed );
		} ).always( function () {
			$buttons.prop( 'disabled', false );
			$btn.text( originalText );
		} );
	} );
}( jQuery, window.wcB2BAdmin || {} ) );
