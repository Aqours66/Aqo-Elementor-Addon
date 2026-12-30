/**
 * Imagint Timeline
 *
 * 1. Sizes the line so it runs from the first marker's centre to the last
 *    marker's centre (CSS falls back to the full height without JS).
 * 2. On scroll, fills the line up to a trigger point in the viewport and marks
 *    every item whose marker has been passed as .is-active.
 *
 * Runs through Elementor's element_ready hook so it also works in the editor.
 */
( function ( $ ) {
	'use strict';

	function Timeline( root ) {
		var line    = root.querySelector( '.imt-line' );
		var items   = Array.prototype.slice.call( root.querySelectorAll( '.imt-item' ) );
		var markers = items.map( function ( item ) {
			return item.querySelector( '.imt-marker' );
		} );

		if ( ! line || ! items.length ) {
			return;
		}

		var progressOn = 'true' === root.getAttribute( 'data-progress' );
		var offset     = ( parseFloat( root.getAttribute( 'data-offset' ) ) || 50 ) / 100;
		var raf        = 0;
		var observer   = null;

		// Positions are cached relative to the root (not the viewport) so a
		// scroll only needs one getBoundingClientRect call.
		var lineTop    = 0;
		var lineHeight = 0;
		var centres    = [];

		function measure() {
			var rootRect = root.getBoundingClientRect();
			var first    = markers[ 0 ].getBoundingClientRect();
			var last     = markers[ markers.length - 1 ].getBoundingClientRect();

			var firstCentre = first.top + first.height / 2 - rootRect.top;
			var lastCentre  = last.top + last.height / 2 - rootRect.top;

			root.style.setProperty( '--imt-line-top', firstCentre + 'px' );
			root.style.setProperty( '--imt-line-bottom', ( rootRect.height - lastCentre ) + 'px' );

			lineTop    = firstCentre;
			lineHeight = Math.max( lastCentre - firstCentre, 1 );
			centres    = markers.map( function ( marker ) {
				var r = marker.getBoundingClientRect();
				return r.top + r.height / 2 - rootRect.top;
			} );
		}

		function cleanup() {
			window.removeEventListener( 'scroll', schedule );
			window.removeEventListener( 'resize', remeasure );
			window.removeEventListener( 'load', remeasure );
			if ( observer ) {
				observer.disconnect();
			}
		}

		function update() {
			raf = 0;

			// The editor replaces the markup on every change; drop listeners for the old copy.
			if ( ! root.isConnected ) {
				cleanup();
				return;
			}

			var rootTop  = root.getBoundingClientRect().top;
			var trigger  = window.innerHeight * offset - rootTop; // trigger point, relative to root
			var progress = Math.min( Math.max( ( trigger - lineTop ) / lineHeight, 0 ), 1 );

			root.style.setProperty( '--imt-progress', progress.toFixed( 4 ) );

			items.forEach( function ( item, i ) {
				item.classList.toggle( 'is-active', trigger >= centres[ i ] );
			} );
		}

		function schedule() {
			if ( ! raf ) {
				raf = window.requestAnimationFrame( update );
			}
		}

		function remeasure() {
			measure();
			if ( progressOn ) {
				schedule();
			}
		}

		measure();

		if ( ! progressOn ) {
			return;
		}

		var motionQuery = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;
		var running     = false;

		function start() {
			if ( running ) {
				return;
			}
			running = true;

			// .imt-ready switches the CSS from "everything reached" to the scroll state.
			root.classList.add( 'imt-ready' );
			update();

			window.addEventListener( 'scroll', schedule, { passive: true } );
			window.addEventListener( 'resize', remeasure );
			window.addEventListener( 'load', remeasure );

			// Layout can change after load (images, fonts, editor changes).
			if ( 'ResizeObserver' in window ) {
				observer = new ResizeObserver( remeasure );
				observer.observe( root );
			}
		}

		// Reduced motion: no scroll-driven fill, the whole timeline shows as reached.
		function stop() {
			if ( ! running ) {
				return;
			}
			running = false;
			cleanup();
			observer = null;
			root.classList.remove( 'imt-ready' );
			root.style.removeProperty( '--imt-progress' );
			items.forEach( function ( item ) {
				item.classList.remove( 'is-active' );
			} );
		}

		function sync() {
			if ( motionQuery && motionQuery.matches ) {
				stop();
			} else {
				start();
			}
		}

		sync();

		if ( motionQuery ) {
			var onMotionChange = function () {
				if ( ! root.isConnected ) {
					if ( motionQuery.removeEventListener ) {
						motionQuery.removeEventListener( 'change', onMotionChange );
					}
					return;
				}
				sync();
			};
			if ( motionQuery.addEventListener ) {
				motionQuery.addEventListener( 'change', onMotionChange );
			}
		}
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_timeline.default', function ( $scope ) {
			var root = $scope[ 0 ].querySelector( '.imt' );
			if ( root ) {
				Timeline( root );
			}
		} );
	}

	// elementorFrontend.hooks only exists once Elementor's frontend has initialised.
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
