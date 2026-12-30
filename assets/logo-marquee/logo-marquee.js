/**
 * Logo Marquee
 *
 * Runs through Elementor's element_ready hook so it also works inside the
 * editor (the widget markup is re-rendered on every control change).
 *
 * The PHP output already contains two copies of the logos. Here we:
 *  1. repeat the logos inside the first group until it is at least as wide
 *     as the widget (otherwise a short list would leave a gap), and
 *  2. rebuild the second group as an exact copy of the first, and
 *  3. set the animation duration from the group width, so the speed in
 *     px/second is the same however many logos there are.
 */
( function ( $ ) {
	'use strict';

	// Reduced motion turns the strip into a plain scrollable row. A scrollable
	// area must be reachable with the keyboard, so give it focus + a name.
	function scrollAccess( root ) {
		var mq = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;
		if ( ! mq ) {
			return;
		}

		function apply() {
			if ( ! root.isConnected ) {
				return;
			}
			var scrollable = mq.matches && root.scrollWidth > root.clientWidth + 1;
			if ( scrollable ) {
				root.setAttribute( 'tabindex', '0' );
				root.setAttribute( 'role', 'region' );
				root.setAttribute( 'aria-label', root.getAttribute( 'data-scroll-label' ) || 'Scrollable list' );
			} else {
				root.removeAttribute( 'tabindex' );
				root.removeAttribute( 'role' );
				root.removeAttribute( 'aria-label' );
			}
		}

		if ( mq.addEventListener ) {
			mq.addEventListener( 'change', apply );
		}
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( apply ).observe( root );
		}
		apply();
	}

	function LogoMarquee( root ) {
		var track = root.querySelector( '.lmq-track' );
		if ( ! track ) {
			return;
		}

		var groups = track.querySelectorAll( '.lmq-group' );
		if ( groups.length < 2 ) {
			return;
		}

		var primary   = groups[ 0 ];
		var copy      = groups[ 1 ];
		var originals = Array.prototype.slice.call( primary.children );
		if ( ! originals.length ) {
			return;
		}

		var speed   = parseFloat( root.getAttribute( 'data-speed' ) ) || 60;
		var lastKey = '';
		var raf     = 0;
		var ro      = null;

		function cleanup() {
			if ( ro ) {
				ro.disconnect();
				ro = null;
			}
			window.removeEventListener( 'resize', schedule );
		}

		function makeClone( node ) {
			var clone = node.cloneNode( true );
			clone.classList.add( 'lmq-clone' );
			// A copy must not inherit the Stagger Items start look, or it stays hidden.
			clone.classList.remove( 'isg-c', 'isg-in', 'isg-reset' );
			clone.removeAttribute( 'data-isg-fx' );
			clone.setAttribute( 'aria-hidden', 'true' );
			if ( clone.matches( 'a' ) ) {
				clone.setAttribute( 'tabindex', '-1' );
			}
			Array.prototype.forEach.call( clone.querySelectorAll( 'a' ), function ( a ) {
				a.setAttribute( 'tabindex', '-1' );
			} );
			Array.prototype.forEach.call( clone.querySelectorAll( 'img' ), function ( img ) {
				img.setAttribute( 'alt', '' );
			} );
			return clone;
		}

		function build() {
			// Reset to the originals only.
			Array.prototype.slice.call( primary.children ).forEach( function ( node ) {
				if ( node.classList.contains( 'lmq-clone' ) ) {
					primary.removeChild( node );
				}
			} );

			var containerWidth = root.clientWidth;
			var baseWidth      = primary.getBoundingClientRect().width;
			if ( ! containerWidth || ! baseWidth ) {
				return;
			}

			var repeats = Math.max( 0, Math.ceil( containerWidth / baseWidth ) - 1 );
			for ( var r = 0; r < repeats; r++ ) {
				originals.forEach( function ( node ) {
					primary.appendChild( makeClone( node ) );
				} );
			}

			// Second group = exact copy of the (now wide enough) first group.
			copy.textContent = '';
			Array.prototype.slice.call( primary.children ).forEach( function ( node ) {
				copy.appendChild( makeClone( node ) );
			} );

			var groupWidth = primary.getBoundingClientRect().width;
			root.style.setProperty( '--lmq-duration', ( groupWidth / speed ).toFixed( 2 ) + 's' );

			// Tells Stagger Items that the copies are in place.
			root.setAttribute( 'data-lmq-built', '' );
			root.dispatchEvent( new window.CustomEvent( 'imagint:lmq-built' ) );
		}

		// Only rebuild when something that affects the layout actually changed.
		function signature() {
			var parts = [ root.clientWidth ];
			originals.forEach( function ( node ) {
				parts.push( Math.round( node.getBoundingClientRect().width ) );
			} );
			parts.push( window.getComputedStyle( primary ).paddingRight );
			return parts.join( '|' );
		}

		function refresh() {
			raf = 0;

			// The editor replaces the markup on every change; drop observers for the old copy.
			if ( ! root.isConnected ) {
				cleanup();
				return;
			}

			var key = signature();
			if ( key === lastKey ) {
				return;
			}
			lastKey = key;
			build();
		}

		function schedule() {
			if ( ! raf ) {
				raf = window.requestAnimationFrame( refresh );
			}
		}

		if ( 'ResizeObserver' in window ) {
			ro = new ResizeObserver( schedule );
			ro.observe( root );
			originals.forEach( function ( node ) {
				ro.observe( node );
			} );
		} else {
			window.addEventListener( 'resize', schedule );
			Array.prototype.forEach.call( primary.querySelectorAll( 'img' ), function ( img ) {
				img.addEventListener( 'load', schedule );
			} );
		}

		schedule();
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/logo_marquee.default', function ( $scope ) {
			var root = $scope[ 0 ].querySelector( '.lmq-marquee' );
			if ( root ) {
				scrollAccess( root );
				LogoMarquee( root );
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
