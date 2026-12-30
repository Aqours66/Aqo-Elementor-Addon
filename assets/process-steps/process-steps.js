/**
 * Imagint Process Steps
 *
 * Everything is visible without this script. When "appear one by one" is on, the script adds
 * .ips--ready (the CSS then starts the steps hidden) and gives each step .is-in as it scrolls
 * into view. Steps that enter together appear one after another (data-stagger). The connecting
 * line draws itself after its step, from CSS, using the --ips-d delay set here.
 *
 * Runs through Elementor's element_ready hook so it also works in the editor.
 */
( function ( $ ) {
	'use strict';

	function ProcessSteps( root ) {
		if ( ! root || root.getAttribute( 'data-ips-ready' ) === 'true' ) {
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

		root.setAttribute( 'data-ips-ready', 'true' );

		var steps   = Array.prototype.slice.call( root.querySelectorAll( '.ips-step' ) );
		var stagger = parseInt( root.getAttribute( 'data-stagger' ), 10 ) || 0;

		root.classList.add( 'ips--ready' );

		var observer = new IntersectionObserver( function ( entries ) {
			if ( ! root.isConnected ) {
				observer.disconnect();
				return;
			}

			var entering = entries.filter( function ( entry ) {
				return entry.isIntersecting;
			} ).sort( function ( a, b ) {
				return steps.indexOf( a.target ) - steps.indexOf( b.target );
			} );

			entering.forEach( function ( entry, k ) {
				entry.target.style.setProperty( '--ips-d', k * stagger + 'ms' );
				entry.target.classList.add( 'is-in' );
				observer.unobserve( entry.target );
			} );
		}, { threshold: 0.3, rootMargin: '0px 0px -6% 0px' } );

		steps.forEach( function ( step ) {
			observer.observe( step );
		} );
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_process_steps.default', function ( $scope ) {
			ProcessSteps( $scope[ 0 ].querySelector( '.ips' ) );
		} );
	}

	// elementorFrontend.hooks only exists once Elementor's frontend has initialised.
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
