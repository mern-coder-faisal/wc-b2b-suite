( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var successNotice = document.querySelector( '.wc-b2b-notice--success' );
		if ( successNotice ) {
			window.alert( successNotice.textContent.trim() );
		}

		var params = new URLSearchParams( window.location.search );
		if ( 'pending' === params.get( 'b2b_status' ) ) {
			window.alert( 'Your registration is submitted. Approval is required before login.' );
		}

		if ( 'approved' === params.get( 'b2b_status' ) ) {
			window.alert( 'Your B2B account has been approved. Please login now.' );
		}
	} );
}() );
