/** Size chart: open and close the popup. The browser's dialog handles focus and Esc. */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( e ) {
		var open = e.target.closest( '[data-eaddon-size]' );
		if ( open ) {
			var dialog = document.getElementById( 'eaddon-size-' + open.getAttribute( 'data-eaddon-size' ) );
			if ( dialog && dialog.showModal ) {
				dialog.showModal();
			}
			return;
		}
		var box = e.target.closest( '.eaddon-size__dialog' );
		if ( ! box ) {
			return;
		}
		// The close button, or a click on the dark area around the popup.
		var r = box.getBoundingClientRect();
		var outside = e.target === box && ( e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom );
		if ( outside || e.target.closest( '.eaddon-size__close' ) ) {
			box.close();
		}
	} );
} )();
