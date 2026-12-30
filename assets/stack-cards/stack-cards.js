/**
 * Imagint Stack Cards
 *
 * The pile itself is CSS position: sticky. This script:
 *   1. Repairs parents that stop sticky from working: an ancestor with overflow: hidden is changed
 *      to overflow: clip, which looks the same but does not create a scroll container
 *      (data-repair="true").
 *   2. Sets --isc-p on each card, from 0 to 1, while the next card slides over it. The CSS uses it
 *      to shrink and darken the covered card. Cards that are not stuck (stacking switched off on
 *      this screen size) stay at 0.
 *
 * Runs through Elementor's element_ready hook so it also works in the editor.
 */
( function ( $ ) {
	'use strict';

	function repairOverflow( root ) {
		for ( var a = root.parentElement; a && a !== document.documentElement; a = a.parentElement ) {
			var cs = window.getComputedStyle( a );
			if ( cs.overflowX === 'hidden' ) {
				a.style.setProperty( 'overflow-x', 'clip' );
			}
			if ( cs.overflowY === 'hidden' ) {
				a.style.setProperty( 'overflow-y', 'clip' );
			}
		}
	}

	function StackCards( root ) {
		if ( ! root || root.getAttribute( 'data-isc-ready' ) === 'true' ) {
			return;
		}
		root.setAttribute( 'data-isc-ready', 'true' );

		var cards = Array.prototype.slice.call( root.children ).filter( function ( el ) {
			return el.classList.contains( 'isc-card' );
		} );

		if ( root.getAttribute( 'data-repair' ) === 'true' ) {
			repairOverflow( root );
		}

		var effects = root.classList.contains( 'isc--shrink' ) || root.classList.contains( 'isc--dim' );
		if ( ! effects || cards.length < 2 ) {
			return;
		}
		if ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return;
		}

		var tops     = []; // Where each card stops, in px from the top of the screen.
		var isSticky = [];
		var raf      = 0;

		function measure() {
			cards.forEach( function ( card, i ) {
				var cs      = window.getComputedStyle( card );
				isSticky[ i ] = cs.position === 'sticky';
				tops[ i ]     = parseFloat( cs.top ) || 0;
			} );
		}

		function cleanup() {
			window.removeEventListener( 'scroll', schedule );
			window.removeEventListener( 'resize', onResize );
			window.removeEventListener( 'load', onResize );
		}

		function update() {
			raf = 0;
			if ( ! root.isConnected ) {
				cleanup();
				return;
			}

			var r = root.getBoundingClientRect();
			if ( r.bottom < -300 || r.top > window.innerHeight + 300 ) {
				return;
			}

			for ( var i = 0; i < cards.length - 1; i++ ) {
				var p = 0;
				if ( isSticky[ i ] && isSticky[ i + 1 ] ) {
					var nextTop   = cards[ i + 1 ].getBoundingClientRect().top;
					var coverFrom = tops[ i ] + cards[ i ].offsetHeight; // Next card touches this one.
					var coverTo   = tops[ i + 1 ];                        // Next card has stopped.
					var span      = coverFrom - coverTo;
					p = span > 0 ? ( coverFrom - nextTop ) / span : ( nextTop <= coverTo ? 1 : 0 );
					p = Math.min( Math.max( p, 0 ), 1 );
				}
				var value = p.toFixed( 3 );
				if ( cards[ i ].__iscP !== value ) {
					cards[ i ].__iscP = value;
					cards[ i ].style.setProperty( '--isc-p', value );
				}
			}
		}

		function schedule() {
			if ( ! raf ) {
				raf = window.requestAnimationFrame( update );
			}
		}

		function onResize() {
			measure();
			schedule();
		}

		measure();
		update();

		window.addEventListener( 'scroll', schedule, { passive: true } );
		window.addEventListener( 'resize', onResize );
		window.addEventListener( 'load', onResize );

		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( onResize ).observe( root );
		}
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_stack_cards.default', function ( $scope ) {
			StackCards( $scope[ 0 ].querySelector( '.isc' ) );
		} );
	}

	// elementorFrontend.hooks only exists once Elementor's frontend has initialised.
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
