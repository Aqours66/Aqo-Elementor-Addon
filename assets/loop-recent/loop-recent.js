/**
 * Loop Grid / Loop Carousel: "Recently viewed products" source.
 *
 * Two jobs:
 *
 *  1. On a product page, remember the product in a first-party cookie
 *     (imagint_recent, newest first). Written here, in the browser, so it also
 *     works when the product page comes from a page cache.
 *
 *  2. A Loop Grid / Carousel whose source is "Recently viewed" is printed as an
 *     empty shell (data-lazy="recent"). This script asks the server for the
 *     real list (the cookie travels with the request) and swaps it in, then
 *     starts the widget's own scripts, exactly like the Loop Taxonomy Filter
 *     does after a filter click.
 */
( function ( $ ) {
	'use strict';

	var COOKIE = 'imagint_recent';
	var DAYS   = 30;

	/* ---------------- 1. remember the product ---------------- */

	function readIds() {
		var m = document.cookie.match( new RegExp( '(?:^|; )' + COOKIE + '=([^;]*)' ) );
		if ( ! m ) {
			return [];
		}
		return decodeURIComponent( m[ 1 ] ).split( ',' ).map( function ( x ) {
			return parseInt( x, 10 );
		} ).filter( function ( n ) {
			return n > 0;
		} );
	}

	function track() {
		var cfg = window.imagintRecent;
		if ( ! cfg || ! cfg.id ) {
			return;
		}
		// Never record while someone designs the page.
		if ( document.body.classList.contains( 'elementor-editor-active' ) ) {
			return;
		}
		var id  = parseInt( cfg.id, 10 );
		var max = Math.max( 1, parseInt( cfg.max, 10 ) || 20 );
		var ids = readIds().filter( function ( n ) {
			return n !== id;
		} );
		ids.unshift( id );
		ids = ids.slice( 0, max );

		try {
			document.cookie = COOKIE + '=' + ids.join( ',' ) +
				'; max-age=' + ( DAYS * 86400 ) + '; path=/; SameSite=Lax' +
				( 'https:' === window.location.protocol ? '; Secure' : '' );
		} catch ( e ) { /* cookies blocked: the list simply stays empty */ }
	}

	/* ---------------- 2. fill the shell ---------------- */

	function startHandlers( widget, fresh ) {
		if ( ! window.elementorFrontend || ! window.elementorFrontend.elementsHandler ) {
			return;
		}
		var handlers = window.elementorFrontend.elementsHandler;

		try {
			handlers.runReadyTrigger( $( widget ) );
		} catch ( e ) { /* the list still shows without it */ }

		// Widgets inside the Loop Item template.
		Array.prototype.forEach.call( fresh.querySelectorAll( '.elementor-element' ), function ( el ) {
			try {
				handlers.runReadyTrigger( $( el ) );
			} catch ( e ) { /* one handler failing must not stop the rest */ }
		} );
	}

	function fill( shell ) {
		if ( shell._ilrBusy ) {
			return;
		}
		shell._ilrBusy = true;

		var url    = shell.getAttribute( 'data-ajax-url' );
		var widget = shell.closest( '.elementor-widget' ) || shell.parentNode;

		var body = new FormData();
		body.append( 'action', 'imagint_loop_page' );
		body.append( 'mode', 'full' );
		body.append( 'post_id', shell.getAttribute( 'data-doc-id' ) || '' );
		body.append( 'widget_id', shell.getAttribute( 'data-widget-id' ) || '' );
		body.append( 'page', 1 );
		body.append( 'ctx', shell.getAttribute( 'data-ctx' ) || '0' );

		window.fetch( url, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( res ) {
				return res.text().then( function ( text ) {
					// A PHP notice printed before the JSON must not break the list.
					var start = text.indexOf( '{"success"' );
					return JSON.parse( start > 0 ? text.slice( start ) : text );
				} );
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success || ! json.data ) {
					throw new Error( 'bad response' );
				}
				var tpl = document.createElement( 'template' );
				tpl.innerHTML = String( json.data.html || '' ).trim();
				var fresh = tpl.content.querySelector( '.ilg, .ilcr' );
				if ( ! fresh ) {
					throw new Error( 'no markup' );
				}
				if ( fresh.classList.contains( 'ilg' ) ) {
					fresh.setAttribute( 'data-ilg-swapped', '1' );
				}
				shell.parentNode.replaceChild( fresh, shell );
				startHandlers( widget, fresh );
			} )
			.catch( function () {
				// Nothing to show (or the server said no): leave the shell empty.
				shell.removeAttribute( 'aria-busy' );
				shell._ilrBusy = false;
			} );
	}

	function scan( $scope ) {
		var root = $scope && $scope[ 0 ] ? $scope[ 0 ] : document;
		Array.prototype.forEach.call( root.querySelectorAll( '[data-lazy="recent"]' ), fill );
	}

	function register() {
		var hooks = window.elementorFrontend.hooks;
		hooks.addAction( 'frontend/element_ready/imagint_loop_grid.default', scan );
		hooks.addAction( 'frontend/element_ready/imagint_loop_carousel.default', scan );
	}

	track();

	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
