/**
 * Order bump: tick to add an offer at checkout.
 * Classic checkout: the boxes are printed by PHP and refreshed by WooCommerce.
 * Block checkout: the boxes are fetched and placed above the Place order button.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.imagintBump;
	if ( ! cfg ) {
		return;
	}

	function endpoint( name ) {
		return cfg.url.replace( '%%endpoint%%', name );
	}

	function isBlock() {
		return !! document.querySelector( '.wp-block-woocommerce-checkout' );
	}

	var html = '';

	function place() {
		var actions = document.querySelector( '.wc-block-checkout__actions' );
		if ( ! actions ) {
			return;
		}
		var box = document.querySelector( '.imagint-bumps' );
		if ( ! html ) {
			if ( box ) {
				box.remove();
			}
			return;
		}
		if ( ! box ) {
			box = document.createElement( 'div' );
			box.className = 'imagint-bumps';
			actions.parentNode.insertBefore( box, actions );
		}
		if ( box.imagintHtml !== html ) {
			box.innerHTML = html;
			box.imagintHtml = html;
		}
	}

	function refresh() {
		$.get( endpoint( 'imagint_bump_state' ) ).done( function ( res ) {
			if ( res && res.success ) {
				html = res.data.html;
				var box = document.querySelector( '.imagint-bumps' );
				if ( box ) {
					box.imagintHtml = null;
				}
				place();
			}
		} );
	}

	function failed( input ) {
		input.checked = ! input.checked;
		input.disabled = false;
		window.alert( cfg.error );
	}

	$( document ).on( 'change', '.imagint-bump__box', function () {
		var input = this;
		var on = input.checked;
		input.disabled = true;

		if ( isBlock() ) {
			window.wc.blocksCheckout.extensionCartUpdate( {
				namespace: 'imagint-order-bump',
				data: { rule: input.value, on: on ? 1 : 0 }
			} ).then( refresh, function () {
				failed( input );
			} );
			return;
		}

		$.post( endpoint( 'imagint_bump' ), { rule: input.value, on: on ? 1 : 0, nonce: cfg.nonce } )
			.done( function ( res ) {
				if ( ! res || ! res.success ) {
					failed( input );
				}
				$( document.body ).trigger( 'update_checkout' );
			} )
			.fail( function () {
				failed( input );
			} );
	} );

	$( function () {
		if ( ! isBlock() || ! window.wp || ! window.wp.data ) {
			return;
		}
		var last = null;
		window.wp.data.subscribe( function () {
			var store = window.wp.data.select( 'wc/store/cart' );
			if ( ! store ) {
				return;
			}
			var cart = store.getCartData();
			var now = JSON.stringify( [ cart.totals && cart.totals.total_price, cart.itemsCount ] );
			if ( now !== last ) {
				last = now;
				refresh();
			}
		} );
		// The block checkout draws itself after load and may redraw: put the boxes back when it does.
		new window.MutationObserver( place ).observe( document.body, { childList: true, subtree: true } );
		refresh();
	} );
} )( window.jQuery );
