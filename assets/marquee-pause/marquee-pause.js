/**
 * Marquee pause button (Logo Marquee + Text Marquee).
 * Delegated click handler, so it also works for markup the Elementor editor
 * re-renders. The paused state lives on the wrapper as a class; CSS does the rest.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target && e.target.closest ? e.target.closest( '.imagint-mq-pause' ) : null;
		if ( ! btn ) {
			return;
		}
		var wrap = btn.closest( '.imagint-mq-wrap' );
		if ( ! wrap ) {
			return;
		}
		var paused = wrap.classList.toggle( 'imagint-mq-paused' );
		btn.setAttribute( 'aria-pressed', paused ? 'true' : 'false' );
		btn.setAttribute( 'aria-label', paused ? ( btn.getAttribute( 'data-label-play' ) || 'Play animation' ) : ( btn.getAttribute( 'data-label-pause' ) || 'Pause animation' ) );
	} );
}() );
