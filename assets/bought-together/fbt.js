/**
 * Imagint Frequently Bought Together.
 *
 *  - Ticking or unticking a product updates the total, the button text and
 *    fades its picture.
 *  - "Add to cart" sends the ticked products to WooCommerce in one request
 *    (wc-ajax), then fires the usual "added_to_cart" event so the Mini Cart
 *    and cart fragments refresh by themselves.
 *  - When the product of the page is a variable product, the widget listens to
 *    the page's own variation form (WooCommerce's found_variation event) and
 *    uses the chosen variation and its price.
 */
( function ( $ ) {
	'use strict';

	var SELECTOR = '[data-fbt]';

	function cfg() {
		return window.imagintFbt || {};
	}

	function inEditor() {
		return !! ( document.body && document.body.classList.contains( 'elementor-editor-active' ) );
	}

	/** Write a number like the shop does (symbol, side, decimals, separators). */
	function money( n ) {
		var p     = cfg().price || { symbol: '', pos: 'left', dec: 2, dsep: '.', tsep: ',' };
		var fixed = Math.abs( n ).toFixed( p.dec );
		var parts = fixed.split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, p.tsep );
		var num = parts.join( p.dsep );
		var s   = p.symbol || '';

		switch ( p.pos ) {
			case 'right':
				return num + s;
			case 'left_space':
				return s + '\u00a0' + num;
			case 'right_space':
				return num + '\u00a0' + s;
			default:
				return s + num;
		}
	}

	function parseResponse( res ) {
		return res.text().then( function ( text ) {
			// A PHP notice printed before the JSON must not break it.
			var start = text.indexOf( '{"success"' );
			var json  = JSON.parse( start > 0 ? text.slice( start ) : text );
			return json || {};
		} );
	}

	function init( root ) {
		if ( root.__fbt ) {
			return;
		}
		root.__fbt = true;

		var checks   = Array.prototype.slice.call( root.querySelectorAll( '.imagint-fbt__check' ) );
		var btn      = root.querySelector( '.imagint-fbt__btn' );
		var sumEl    = root.querySelector( '.imagint-fbt__sum' );
		var msg      = root.querySelector( '.imagint-fbt__msg' );
		var variable = '1' === root.getAttribute( 'data-variable' );
		var form     = variable ? document.querySelector( 'form.variations_form' ) : null;
		var mainVar  = null; // { id, price } of the variation chosen in the page's form.
		var busy     = false;

		function say( text, kind, cartUrl ) {
			if ( ! msg ) {
				return;
			}
			msg.textContent = text || '';
			msg.className   = 'imagint-fbt__msg' + ( kind ? ' is-' + kind : '' );
			if ( cartUrl && text ) {
				var link = document.createElement( 'a' );
				link.className = 'imagint-fbt__cart';
				link.setAttribute( 'href', cartUrl );
				link.textContent = root.getAttribute( 'data-text-cart' ) || '';
				msg.appendChild( document.createTextNode( ' ' ) );
				msg.appendChild( link );
			}
		}

		function priceOf( chk ) {
			if ( chk.hasAttribute( 'data-main' ) && variable ) {
				return mainVar ? mainVar.price : null;
			}
			var p = parseFloat( chk.getAttribute( 'data-price' ) );
			return isNaN( p ) ? 0 : p;
		}

		function update() {
			var total   = 0;
			var count   = 0;
			var waiting = false;

			checks.forEach( function ( chk ) {
				var id  = chk.getAttribute( 'data-id' );
				var on  = chk.checked;
				var pic = root.querySelector( '.imagint-fbt__pic[data-pic-for="' + id + '"]' );
				var plus = root.querySelector( '.imagint-fbt__plus[data-plus-for="' + id + '"]' );
				if ( pic ) {
					pic.classList.toggle( 'is-off', ! on );
				}
				if ( plus ) {
					plus.classList.toggle( 'is-off', ! on );
				}
				if ( on ) {
					count++;
					var p = priceOf( chk );
					if ( null === p ) {
						waiting = true;
					} else {
						total += p;
					}
				}
			} );

			if ( sumEl ) {
				// A "+" after the total: the options of the product of the page are not chosen yet.
				sumEl.textContent = money( total ) + ( waiting ? '+' : '' );
			}
			if ( btn ) {
				var tpl = root.getAttribute( 'data-btn-text' ) || '{count}';
				btn.textContent = tpl.replace( /\{count\}/g, count );
				btn.disabled    = busy || 0 === count;
			}
		}

		/* ---- the product of the page is a variable product ---- */
		if ( variable && form && $ ) {
			var $form = $( form );

			$form.on( 'found_variation', function ( e, v ) {
				var price = v ? parseFloat( v.display_price ) : NaN;
				mainVar   = ( v && v.variation_id && ! isNaN( price ) ) ? { id: parseInt( v.variation_id, 10 ), price: price } : null;
				if ( mainVar ) {
					say( '', '' );
				}
				update();
			} );
			$form.on( 'show_variation', function ( e, v, purchasable ) {
				if ( false === purchasable ) {
					mainVar = null;
					update();
				}
			} );
			$form.on( 'hide_variation reset_data', function () {
				mainVar = null;
				update();
			} );

			// The visitor may already have a variation chosen (default options) before this script ran.
			var input = form.querySelector( 'input[name="variation_id"]' );
			var vid   = input ? parseInt( input.value, 10 ) : 0;
			var all   = $form.data( 'product_variations' );
			if ( vid && Array.isArray( all ) ) {
				all.forEach( function ( v ) {
					if ( parseInt( v.variation_id, 10 ) === vid && ! isNaN( parseFloat( v.display_price ) ) ) {
						mainVar = { id: vid, price: parseFloat( v.display_price ) };
					}
				} );
			}
		}

		checks.forEach( function ( chk ) {
			chk.addEventListener( 'change', function () {
				say( '', '' );
				update();
			} );
		} );

		if ( btn ) {
			btn.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				if ( busy || inEditor() ) {
					return;
				}

				var ids = [];
				checks.forEach( function ( chk ) {
					// A variable product of the page goes in with its variation, below.
					if ( chk.checked && ! ( variable && chk.hasAttribute( 'data-main' ) ) ) {
						ids.push( chk.getAttribute( 'data-id' ) );
					}
				} );

				var body = new URLSearchParams();
				body.set( 'ids', ids.join( ',' ) );

				if ( variable ) {
					if ( ! mainVar ) {
						say( root.getAttribute( 'data-text-choose' ) || '', 'warn' );
						if ( form && form.scrollIntoView ) {
							form.scrollIntoView( { behavior: 'smooth', block: 'center' } );
						}
						return;
					}
					body.set( 'main_id', root.getAttribute( 'data-main-id' ) );
					body.set( 'main_variation_id', mainVar.id );
					Array.prototype.forEach.call( form.querySelectorAll( 'select[name^="attribute_"], input[name^="attribute_"]' ), function ( field ) {
						if ( 'radio' === field.type && ! field.checked ) {
							return;
						}
						body.append( 'attr[' + field.name + ']', field.value );
					} );
				}

				busy = true;
				root.classList.add( 'is-busy' );
				update();
				say( '', '' );

				window.fetch( cfg().add, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { Accept: 'application/json' },
					body: body
				} ).then( parseResponse ).then( function ( json ) {
					if ( ! json.success ) {
						throw new Error( ( json.data && json.data.message ) || '' );
					}
					var data = json.data || {};
					var text = root.getAttribute( 'data-text-added' ) || '';
					if ( data.errors && data.errors.length ) {
						text += ' ' + data.errors.join( ' ' );
					}
					say( text, 'ok', data.cart_url );

					// The same event WooCommerce fires after its own AJAX add to cart: the Mini Cart refreshes.
					if ( $ ) {
						$( document.body ).trigger( 'added_to_cart', [ data.fragments || {}, data.cart_hash || '', $( btn ) ] );
					}
					try {
						document.dispatchEvent( new CustomEvent( 'imagint:fbt-added', { detail: { added: data.added || 0 } } ) );
					} catch ( err ) { /* very old browser: the cart is updated all the same */ }
				} ).catch( function ( err ) {
					say( ( err && err.message ) || root.getAttribute( 'data-text-error' ) || 'Could not add to cart.', 'error' );
				} ).then( function () {
					busy = false;
					root.classList.remove( 'is-busy' );
					update();
				} );
			} );
		}

		update();
	}

	function scan( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( SELECTOR ), init );
	}

	function boot() {
		scan( document );

		// Widgets that appear after load (the Elementor editor, popups): start them too.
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
