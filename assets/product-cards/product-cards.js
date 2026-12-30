/**
 * Imagint product cards: the Recently Viewed Products and Cart Cross-sells widgets.
 *
 *  - Recently viewed is printed empty (it is different for every visitor, and the
 *    page may come from a cache). This script asks the server for the cards, which
 *    reads the visitor's own cookie, and fills the list in.
 *  - Cross-sells are printed by the server. This script asks for fresh cards
 *    whenever the cart changes, so a product that was just added disappears from
 *    the offer, and the offer follows what is left in the cart.
 *  - In the Elementor editor nothing is requested: the sample cards are only for styling.
 *
 * Event: "imagint_product_cards_loaded" on document.body, with the widget element.
 * Event: "imagint_pc_request" on the widget element asks for fresh cards now.
 */
( function ( $ ) {
	'use strict';

	var SELECTOR = '[data-imagint-pc]';
	var CART_EVENTS = 'updated_cart_totals updated_wc_div added_to_cart removed_from_cart';

	function inEditor() {
		return !! ( document.body && document.body.classList.contains( 'elementor-editor-active' ) );
	}

	function fill( root, data ) {
		var list = root.querySelector( '.imagint-pc__list' );
		if ( ! list ) {
			return;
		}
		var html = String( ( data && data.html ) || '' ).trim();
		list.innerHTML = html;
		root.removeAttribute( 'aria-busy' );
		root.classList.toggle( 'is-empty', '' === html );
		root.hidden = '' === html && '1' === root.getAttribute( 'data-hide-empty' );
		$( document.body ).trigger( 'imagint_product_cards_loaded', [ root ] );
	}

	function request( root ) {
		var url = root.getAttribute( 'data-endpoint' );
		if ( ! url || ! window.fetch || inEditor() ) {
			return;
		}

		// Only the answer to the newest request is used (the cart can change twice in a row).
		root.__pcToken = ( root.__pcToken || 0 ) + 1;
		var mine = root.__pcToken;

		var body = new URLSearchParams();
		[ 'source', 'limit', 'show', 'size', 'exclude' ].forEach( function ( name ) {
			body.append( name, root.getAttribute( 'data-' + name ) || '' );
		} );

		root.setAttribute( 'aria-busy', 'true' );

		window.fetch( url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		} )
			.then( function ( res ) {
				return res.text();
			} )
			.then( function ( text ) {
				// A PHP notice printed before the JSON must not break the list.
				var start = text.indexOf( '{"success"' );
				var json  = JSON.parse( start > 0 ? text.slice( start ) : text );
				if ( ! json || ! json.success || ! json.data ) {
					throw new Error( 'bad response' );
				}
				if ( mine === root.__pcToken ) {
					fill( root, json.data );
				}
			} )
			.catch( function () {
				// Keep what is on the page: a failed refresh must never empty a working list.
				if ( mine === root.__pcToken ) {
					root.removeAttribute( 'aria-busy' );
				}
			} );
	}

	function init( root ) {
		if ( root.__pcReady ) {
			return;
		}
		root.__pcReady = true;

		if ( inEditor() ) {
			return;
		}

		if ( '1' === root.getAttribute( 'data-lazy' ) ) {
			request( root );
		}

		// Ask for the cards on demand (the Mini Cart does this when its panel opens).
		root.addEventListener( 'imagint_pc_request', function () {
			request( root );
		} );

		if ( '1' === root.getAttribute( 'data-refresh' ) ) {
			var timer = 0;
			$( document.body ).on( CART_EVENTS, function () {
				if ( ! document.body.contains( root ) ) {
					return;
				}
				window.clearTimeout( timer );
				timer = window.setTimeout( function () {
					request( root );
				}, 200 );
			} );
		}
	}

	function scan( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( SELECTOR ), init );
	}

	function boot() {
		scan( document );

		// Widgets that appear after load (popups, tabs, the Elementor editor).
		if ( window.MutationObserver ) {
			var queued = false;
			new window.MutationObserver( function ( mutations ) {
				if ( queued ) {
					return;
				}
				for ( var i = 0; i < mutations.length; i++ ) {
					var added = mutations[ i ].addedNodes;
					for ( var j = 0; j < added.length; j++ ) {
						var node = added[ j ];
						if ( 1 === node.nodeType && ( node.matches( SELECTOR ) || node.querySelector( SELECTOR ) ) ) {
							queued = true;
							window.requestAnimationFrame( function () {
								queued = false;
								scan( document );
							} );
							return;
						}
					}
				}
			} ).observe( document.body, { childList: true, subtree: true } );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}( window.jQuery ) );
