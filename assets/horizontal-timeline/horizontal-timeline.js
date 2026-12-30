/**
 * Imagint Horizontal Timeline
 *
 * 1. Resolves the orientation for the current device (desktop / tablet /
 *    mobile settings) and toggles .imht--horizontal / .imht--vertical.
 * 2. Vertical: sizes the line from the first to the last marker centre and
 *    fills it as the page scrolls.
 *    Horizontal: fills the line as the track scrolls sideways; prev/next
 *    arrows scroll the track and hide when everything already fits.
 * 3. Marks every item whose marker has been passed as .is-active.
 *
 * Runs through Elementor's element_ready hook so it also works in the editor.
 */
( function ( $ ) {
	'use strict';

	function deviceKey() {
		var mode = 'desktop';

		if ( window.elementorFrontend && 'function' === typeof window.elementorFrontend.getCurrentDeviceMode ) {
			mode = window.elementorFrontend.getCurrentDeviceMode() || 'desktop';
		} else if ( window.innerWidth <= 767 ) {
			mode = 'mobile';
		} else if ( window.innerWidth <= 1024 ) {
			mode = 'tablet';
		}

		if ( 0 === mode.indexOf( 'mobile' ) ) {
			return 'mobile';
		}
		if ( 0 === mode.indexOf( 'tablet' ) ) {
			return 'tablet';
		}
		return 'desktop';
	}

	function resolveOrientation( root ) {
		var desktop = root.getAttribute( 'data-orient-desktop' ) || 'horizontal';
		var tablet  = root.getAttribute( 'data-orient-tablet' ) || '';
		var mobile  = root.getAttribute( 'data-orient-mobile' ) || '';
		var key     = deviceKey();
		var value   = desktop;

		if ( 'tablet' === key ) {
			value = tablet || desktop;
		} else if ( 'mobile' === key ) {
			value = mobile || tablet || desktop;
		}

		return 'vertical' === value ? 'vertical' : 'horizontal';
	}

	function Timeline( root ) {
		var track   = root.querySelector( '.imht-track' );
		var list    = root.querySelector( '.imht-items' );
		var items   = Array.prototype.slice.call( root.querySelectorAll( '.imht-item' ) );
		var markers = items.map( function ( item ) {
			return item.querySelector( '.imht-marker' );
		} );
		var nav  = root.querySelector( '.imht-nav' );
		var prev = root.querySelector( '.imht-arrow--prev' );
		var next = root.querySelector( '.imht-arrow--next' );

		if ( ! track || ! list || ! items.length ) {
			return;
		}

		var progressOn = 'true' === root.getAttribute( 'data-progress' );
		var offset     = ( parseFloat( root.getAttribute( 'data-offset' ) ) || 50 ) / 100;
		var orient     = root.classList.contains( 'imht--vertical' ) ? 'vertical' : 'horizontal';
		var raf        = 0;
		var observer   = null;

		// Marker centres relative to the list's own edge (top for vertical,
		// left for horizontal), so a scroll only needs one rect read.
		var start   = 0;
		var length  = 1;
		var centres = [];

		function reducedMotion() {
			return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		}

		function alive() {
			// The editor replaces the markup on every change; drop listeners for the old copy.
			if ( ! root.isConnected ) {
				cleanup();
				return false;
			}
			return true;
		}

		function applyOrientation() {
			var wanted = resolveOrientation( root );

			root.setAttribute( 'data-orientation', wanted );

			if ( wanted !== orient || ! root.classList.contains( 'imht--' + wanted ) ) {
				orient = wanted;
				root.classList.toggle( 'imht--horizontal', 'horizontal' === wanted );
				root.classList.toggle( 'imht--vertical', 'vertical' === wanted );
			}
		}

		function measure() {
			var rect = list.getBoundingClientRect();

			centres = markers.map( function ( marker ) {
				var r = marker.getBoundingClientRect();
				return 'vertical' === orient ? r.top + r.height / 2 - rect.top : r.left + r.width / 2 - rect.left;
			} );

			start  = centres[ 0 ];
			length = Math.max( centres[ centres.length - 1 ] - centres[ 0 ], 1 );

			if ( 'vertical' === orient ) {
				root.style.setProperty( '--imht-line-top', start + 'px' );
				root.style.setProperty( '--imht-line-bottom', ( rect.height - centres[ centres.length - 1 ] ) + 'px' );
			} else {
				root.style.removeProperty( '--imht-line-top' );
				root.style.removeProperty( '--imht-line-bottom' );
			}
		}

		function overflows() {
			return track.scrollWidth > track.clientWidth + 1;
		}

		function updateNav() {
			var canScroll = 'horizontal' === orient && overflows();

			// Only keyboard-focusable while it can actually scroll.
			if ( canScroll ) {
				track.setAttribute( 'tabindex', '0' );
				track.setAttribute( 'role', 'region' );
				track.setAttribute( 'aria-label', root.getAttribute( 'data-label' ) || 'Timeline' );
			} else {
				track.removeAttribute( 'tabindex' );
				track.removeAttribute( 'role' );
				track.removeAttribute( 'aria-label' );
			}

			if ( ! nav ) {
				return;
			}

			nav.hidden = ! canScroll;

			if ( canScroll ) {
				prev.disabled = track.scrollLeft <= 1;
				next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
			}
		}

		function update() {
			raf = 0;

			if ( ! alive() ) {
				return;
			}

			updateNav();

			if ( ! progressOn ) {
				return;
			}

			var rect = list.getBoundingClientRect();
			var trigger;

			if ( 'vertical' === orient ) {
				trigger = window.innerHeight * offset - rect.top;
			} else {
				var trackRect = track.getBoundingClientRect();
				var atEnd     = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;

				// Nothing to scroll, or scrolled all the way: everything is reached.
				trigger = ( ! overflows() || atEnd ) ? Infinity : trackRect.left + trackRect.width * offset - rect.left;
			}

			var progress = Infinity === trigger ? 1 : Math.min( Math.max( ( trigger - start ) / length, 0 ), 1 );

			root.style.setProperty( '--imht-progress', progress.toFixed( 4 ) );

			items.forEach( function ( item, i ) {
				item.classList.toggle( 'is-active', trigger >= centres[ i ] );
			} );
		}

		function schedule() {
			if ( ! raf ) {
				raf = window.requestAnimationFrame( update );
			}
		}

		function refresh() {
			if ( ! alive() ) {
				return;
			}
			applyOrientation();
			measure();
			schedule();
		}

		function step() {
			var gap = centres.length > 1 ? centres[ 1 ] - centres[ 0 ] : track.clientWidth;
			// Scroll by a whole "page" of items.
			return gap * Math.max( 1, Math.floor( track.clientWidth / gap ) );
		}

		function scrollByStep( dir ) {
			track.scrollBy( {
				left: dir * step(),
				behavior: reducedMotion() ? 'auto' : 'smooth',
			} );
		}

		function cleanup() {
			window.removeEventListener( 'scroll', schedule );
			window.removeEventListener( 'resize', refresh );
			window.removeEventListener( 'load', refresh );
			if ( observer ) {
				observer.disconnect();
				observer = null;
			}
		}

		applyOrientation();
		measure();

		if ( progressOn ) {
			// .imht-ready switches the CSS from "everything reached" to the scroll state.
			root.classList.add( 'imht-ready' );
		}

		update();

		track.addEventListener( 'scroll', schedule, { passive: true } );

		if ( prev && next ) {
			prev.addEventListener( 'click', function () {
				scrollByStep( -1 );
			} );
			next.addEventListener( 'click', function () {
				scrollByStep( 1 );
			} );
		}

		window.addEventListener( 'scroll', schedule, { passive: true } );
		window.addEventListener( 'resize', refresh );
		window.addEventListener( 'load', refresh );

		// Layout can change after load (images, fonts, editor changes).
		if ( 'ResizeObserver' in window ) {
			observer = new ResizeObserver( refresh );
			observer.observe( root );
			observer.observe( list );
		}
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_horizontal_timeline.default', function ( $scope ) {
			var root = $scope[ 0 ].querySelector( '.imht' );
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
