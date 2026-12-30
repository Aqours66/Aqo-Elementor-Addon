/**
 * Imagint Page Helpers (extensions/extend-page-helpers.php)
 * Drives the reading progress bar and the Back to top button.
 */
( function () {
	'use strict';

	var bar = document.querySelector( '.imagint-progress' );
	var btn = document.querySelector( '.imagint-btt' );
	if ( ! bar && ! btn ) {
		return;
	}

	var fill = bar ? bar.firstElementChild : null;
	var target = null;
	var offset = btn ? parseInt( btn.getAttribute( 'data-offset' ), 10 ) || 400 : 0;
	var ticking = false;
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	if ( bar && bar.getAttribute( 'data-selector' ) ) {
		try {
			target = document.querySelector( bar.getAttribute( 'data-selector' ) );
		} catch ( e ) {
			target = null; // An invalid selector falls back to the whole page.
		}
	}

	function clamp( n ) {
		return n < 0 ? 0 : n > 1 ? 1 : n;
	}

	function progress( y, vh ) {
		var p;
		if ( target ) {
			var top = target.getBoundingClientRect().top + y;
			var h = target.offsetHeight;
			p = h > vh ? ( y - top ) / ( h - vh ) : ( y + vh - top ) / Math.max( h, 1 );
		} else {
			var max = document.documentElement.scrollHeight - vh;
			p = max > 0 ? y / max : 0;
		}
		return clamp( p );
	}

	function update() {
		ticking = false;
		var y = window.pageYOffset || document.documentElement.scrollTop || 0;
		var vh = window.innerHeight || document.documentElement.clientHeight;

		if ( fill ) {
			fill.style.transform = 'scaleX(' + progress( y, vh ).toFixed( 4 ) + ')';
		}

		if ( btn ) {
			var show = y > offset;
			btn.classList.toggle( 'is-visible', show );
			// Keep the hidden button out of the tab order and away from screen readers.
			btn.setAttribute( 'aria-hidden', show ? 'false' : 'true' );
			btn.setAttribute( 'tabindex', show ? '0' : '-1' );
		}
	}

	function onScroll() {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( update );
		}
	}

	if ( btn ) {
		btn.addEventListener( 'click', function () {
			window.scrollTo( { top: 0, behavior: reduce ? 'auto' : 'smooth' } );
			btn.blur();
		} );
	}

	window.addEventListener( 'scroll', onScroll, { passive: true } );
	window.addEventListener( 'resize', onScroll );
	window.addEventListener( 'load', onScroll );
	update();
} )();
