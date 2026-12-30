/**
 * Gift options: gift wrap and gift message at checkout.
 *
 * Classic checkout: the box is printed by PHP. Here we only tick the wrap box when a wrap style is
 * chosen, so one click is enough.
 * Block checkout: the box is drawn here, under the order notes. A wrap choice goes to the Store API
 * (extensionCartUpdate) so the order summary shows the fee; the name and message are sent with the
 * Place order request (checkout extension data), so they are never lost to a race between typing
 * and clicking the button.
 */
( function () {
	'use strict';

	var cfg = window.imagintGift;
	if ( ! cfg ) {
		return;
	}

	var BOX_ID = 'imagint-gift';
	var state = {
		wrap: !! ( cfg.state && cfg.state.wrap ),
		style: cfg.state && cfg.state.style ? +cfg.state.style : 0,
		to: cfg.state && cfg.state.to ? String( cfg.state.to ) : '',
		message: cfg.state && cfg.state.message ? String( cfg.state.message ) : ''
	};
	var prices = cfg.prices || [];
	var visible = true;
	var lastSeen = '';

	function isBlock() {
		return !! document.querySelector( '.wp-block-woocommerce-checkout' );
	}

	function blocks() {
		return window.wc && window.wc.blocksCheckout ? window.wc.blocksCheckout : null;
	}

	/* Classic checkout: a chosen style ticks the wrap box. */
	document.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( ! t || t.name !== 'imagint_gift_style' || isBlock() ) {
			return;
		}
		var tick = document.querySelector( '#' + BOX_ID + ' input[name="imagint_gift_wrap"]' );
		if ( tick && ! tick.checked ) {
			tick.checked = true;
		}
	} );

	/* ---- Block checkout ---- */

	function el( tag, attrs, kids ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( k === 'text' ) {
				node.textContent = attrs[ k ];
			} else if ( attrs[ k ] !== false && attrs[ k ] !== null ) {
				node.setAttribute( k, attrs[ k ] === true ? '' : attrs[ k ] );
			}
		} );
		( kids || [] ).forEach( function ( kid ) {
			if ( kid ) {
				node.appendChild( kid );
			}
		} );
		return node;
	}

	function send( data, undo ) {
		var api = blocks();
		if ( ! api || ! api.extensionCartUpdate ) {
			return;
		}
		var box = document.getElementById( BOX_ID );
		var error = box ? box.querySelector( '.imagint-gift__error' ) : null;
		if ( error ) {
			error.hidden = true;
		}
		api.extensionCartUpdate( { namespace: cfg.ns, data: data } ).then( null, function () {
			if ( undo ) {
				undo();
			}
			if ( error ) {
				error.textContent = cfg.error;
				error.hidden = false;
			}
		} );
	}

	/* The name and message ride along with the Place order request. */
	function setExtensionData() {
		if ( ! window.wp || ! window.wp.data ) {
			return;
		}
		var store = window.wp.data.dispatch( 'wc/store/checkout' );
		var fn = store && ( store.setExtensionData || store.__unstableSetExtensionData );
		if ( fn ) {
			fn.call( store, cfg.ns, { to: state.to, message: state.message } );
		}
	}

	function build() {
		var box = el( 'div', { id: BOX_ID, class: 'imagint-gift imagint-gift--block' } );
		box.appendChild( el( 'h3', { class: 'imagint-gift__title', text: cfg.title } ) );

		if ( cfg.wrapOn ) {
			var multi = cfg.styles.length > 1;
			var tick = el( 'input', { type: 'checkbox', class: 'imagint-gift__tick', name: 'imagint_gift_wrap', value: '1', checked: state.wrap } );
			tick.checked = state.wrap;
			box.appendChild( el( 'label', { class: 'imagint-gift__wrap' }, [
				tick,
				el( 'span', { class: 'imagint-gift__wrap-text', text: cfg.wrapText } ),
				multi ? null : el( 'span', { class: 'imagint-gift__price', text: prices[ 0 ] || '' } )
			] ) );

			tick.addEventListener( 'change', function () {
				state.wrap = tick.checked;
				send( { wrap: tick.checked ? 1 : 0 }, function () {
					tick.checked = ! tick.checked;
					state.wrap = tick.checked;
				} );
			} );

			if ( multi ) {
				var list = el( 'div', { class: 'imagint-gift__styles' } );
				cfg.styles.forEach( function ( name, i ) {
					var radio = el( 'input', { type: 'radio', name: 'imagint_gift_style', value: String( i ) } );
					radio.checked = state.style === i;
					radio.addEventListener( 'change', function () {
						state.style = i;
						state.wrap = true;
						tick.checked = true;
						send( { wrap: 1, style: i } );
					} );
					list.appendChild( el( 'label', { class: 'imagint-gift__style' }, [
						radio,
						el( 'span', { text: name } ),
						el( 'span', { class: 'imagint-gift__price', text: prices[ i ] || '' } )
					] ) );
				} );
				box.appendChild( list );
			}
		}

		if ( cfg.messageOn ) {
			if ( cfg.toOn ) {
				var to = el( 'input', { type: 'text', id: 'imagint_gift_to', class: 'imagint-gift__input', maxlength: String( cfg.maxTo ), autocomplete: 'off' } );
				to.value = state.to;
				to.addEventListener( 'input', function () {
					state.to = to.value;
					setExtensionData();
				} );
				to.addEventListener( 'change', function () {
					send( { to: to.value } );
				} );
				box.appendChild( el( 'p', { class: 'imagint-gift__field' }, [
					el( 'label', { for: 'imagint_gift_to', text: cfg.toLabel } ),
					to
				] ) );
			}
			var msg = el( 'textarea', { id: 'imagint_gift_message', class: 'imagint-gift__input', rows: '3', maxlength: String( cfg.max ) } );
			msg.value = state.message;
			msg.addEventListener( 'input', function () {
				state.message = msg.value;
				setExtensionData();
			} );
			msg.addEventListener( 'change', function () {
				send( { message: msg.value } );
			} );
			box.appendChild( el( 'p', { class: 'imagint-gift__field' }, [
				el( 'label', { for: 'imagint_gift_message', text: cfg.msgLabel } ),
				msg
			] ) );
		}

		box.appendChild( el( 'p', { class: 'imagint-gift__error', role: 'alert', hidden: true } ) );
		return box;
	}

	function place() {
		if ( ! isBlock() ) {
			return;
		}
		var box = document.getElementById( BOX_ID );
		var notes = document.querySelector( '.wc-block-checkout__order-notes' );
		var actions = document.querySelector( '.wc-block-checkout__actions' );
		var anchor = notes || actions;
		if ( ! anchor || ! visible ) {
			if ( box ) {
				box.remove();
			}
			return;
		}
		if ( ! box ) {
			box = build();
			setExtensionData();
		}
		var inPlace = notes ? notes.nextSibling === box : actions.previousSibling === box;
		if ( ! inPlace ) {
			anchor.parentNode.insertBefore( box, notes ? notes.nextSibling : actions );
		}
	}

	/* The server is right about the prices and about what is ticked: copy them into the box. */
	function sync( data ) {
		var key = JSON.stringify( data );
		if ( key === lastSeen ) {
			return;
		}
		lastSeen = key;
		visible = data.visible !== false;
		if ( data.prices && data.prices.length ) {
			prices = data.prices;
		}
		var box = document.getElementById( BOX_ID );
		if ( box ) {
			var spans = box.querySelectorAll( '.imagint-gift__price' );
			for ( var i = 0; i < spans.length; i++ ) {
				spans[ i ].textContent = prices[ i ] || '';
			}
			var tick = box.querySelector( 'input[name="imagint_gift_wrap"]' );
			if ( tick && typeof data.wrap === 'boolean' ) {
				tick.checked = data.wrap;
				state.wrap = data.wrap;
			}
		}
		place();
	}

	function start() {
		if ( ! isBlock() || ! window.wp || ! window.wp.data ) {
			return;
		}
		window.wp.data.subscribe( function () {
			var store = window.wp.data.select( 'wc/store/cart' );
			if ( ! store || ! store.getCartData ) {
				return;
			}
			var cart = store.getCartData();
			var data = cart && cart.extensions ? cart.extensions[ cfg.ns ] : null;
			if ( data ) {
				sync( data );
			}
		} );
		// The block checkout draws itself after load and may redraw: put the box back when it does.
		new window.MutationObserver( place ).observe( document.body, { childList: true, subtree: true } );
		place();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
