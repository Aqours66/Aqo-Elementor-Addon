/**
 * Imagint Progress Bar
 *
 * Bars and circles are drawn by CSS from the --ipb-value variable, so without this script (or with
 * reduced motion) they show their final value. This script adds the animation:
 *   1. .ipb--ready on the widget switches the CSS to "start empty".
 *   2. When an item scrolls into view it gets .is-in (the CSS fills it) and its number counts up.
 *      Items that appear together start one after another (data-stagger).
 *   3. With data-repeat="true" an item empties again once it has left the screen.
 *
 * Runs through Elementor's element_ready hook so it also works in the editor.
 */
( function ( $ ) {
	'use strict';

	function easeOutCubic( t ) {
		return 1 - Math.pow( 1 - t, 3 );
	}

	function decimalsOf( text ) {
		var parts = String( text ).split( '.' );
		return parts.length > 1 ? Math.min( parts[ 1 ].length, 2 ) : 0;
	}

	function ProgressBar( root ) {
		if ( ! root || root.getAttribute( 'data-ipb-ready' ) === 'true' ) {
			return;
		}
		if ( root.getAttribute( 'data-animate' ) !== 'true' ) {
			return;
		}
		if ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return;
		}
		if ( ! ( 'IntersectionObserver' in window ) ) {
			return;
		}

		root.setAttribute( 'data-ipb-ready', 'true' );

		var items    = Array.prototype.slice.call( root.querySelectorAll( '.ipb-item' ) );
		var count    = root.getAttribute( 'data-count' ) === 'true';
		var repeat   = root.getAttribute( 'data-repeat' ) === 'true';
		var stagger  = parseInt( root.getAttribute( 'data-stagger' ), 10 ) || 0;
		var duration = parseInt( root.getAttribute( 'data-duration' ), 10 ) || 1200;
		var timers   = [];
		var frames   = [];

		function numberEl( item ) {
			return item.querySelector( '.ipb-num' );
		}

		function setNumber( item, value, decimals ) {
			var el = numberEl( item );
			if ( el ) {
				el.textContent = value.toFixed( decimals );
			}
		}

		function reset( item, index ) {
			window.clearTimeout( timers[ index ] );
			window.cancelAnimationFrame( frames[ index ] );
			item.classList.remove( 'is-in' );
			if ( count && numberEl( item ) ) {
				setNumber( item, 0, decimalsOf( item.getAttribute( 'data-value' ) ) );
			}
		}

		function countUp( item, index, delay ) {
			var el = numberEl( item );
			if ( ! el ) {
				return;
			}
			var target   = parseFloat( item.getAttribute( 'data-value' ) ) || 0;
			var decimals = decimalsOf( item.getAttribute( 'data-value' ) );
			var begin    = null;

			function step( now ) {
				if ( ! root.isConnected ) {
					return;
				}
				if ( null === begin ) {
					begin = now;
				}
				var t = Math.min( ( now - begin ) / duration, 1 );
				setNumber( item, target * easeOutCubic( t ), decimals );
				if ( t < 1 ) {
					frames[ index ] = window.requestAnimationFrame( step );
				} else {
					setNumber( item, target, decimals );
				}
			}

			timers[ index ] = window.setTimeout( function () {
				frames[ index ] = window.requestAnimationFrame( step );
			}, delay );
		}

		// Start empty. The number is zeroed too so it can count up.
		root.classList.add( 'ipb--ready' );
		if ( count ) {
			items.forEach( function ( item ) {
				if ( numberEl( item ) ) {
					setNumber( item, 0, decimalsOf( item.getAttribute( 'data-value' ) ) );
				}
			} );
		}

		var observer = new IntersectionObserver( function ( entries ) {
			if ( ! root.isConnected ) {
				observer.disconnect();
				return;
			}

			// Items that enter in the same batch start one after another, in page order.
			var entering = entries.filter( function ( entry ) {
				return entry.isIntersecting;
			} ).sort( function ( a, b ) {
				return items.indexOf( a.target ) - items.indexOf( b.target );
			} );

			entering.forEach( function ( entry, k ) {
				var item  = entry.target;
				var index = items.indexOf( item );
				if ( item.classList.contains( 'is-in' ) ) {
					return;
				}
				var delay = k * stagger;
				item.style.setProperty( '--ipb-i', String( k ) );
				if ( count ) {
					countUp( item, index, delay );
				}
				// The CSS delays the fill by the same amount (--ipb-i x --ipb-stagger).
				item.classList.add( 'is-in' );
				if ( ! repeat ) {
					observer.unobserve( item );
				}
			} );

			if ( repeat ) {
				entries.forEach( function ( entry ) {
					if ( ! entry.isIntersecting ) {
						reset( entry.target, items.indexOf( entry.target ) );
					}
				} );
			}
		}, { threshold: 0.35 } );

		items.forEach( function ( item ) {
			observer.observe( item );
		} );
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_progress_bar.default', function ( $scope ) {
			ProgressBar( $scope[ 0 ].querySelector( '.ipb' ) );
		} );
	}

	// elementorFrontend.hooks only exists once Elementor's frontend has initialised.
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
