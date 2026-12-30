/**
 * Imagint Back In Stock signup (Product Stock widget).
 *
 *  - Sends the email to WooCommerce's AJAX endpoint (wc-ajax) and shows the
 *    answer in the widget's own wording (the texts are printed on the widget).
 *  - On a variable product that is in stock overall, the form stays hidden until
 *    the visitor chooses a variation that is out of stock (WooCommerce's
 *    found_variation event), and the signup is then for that variation.
 *  - Fills in the email of a logged-in customer (or a returning shopper's billing
 *    email) with one small request to imagintBis.me. The address is never printed
 *    in the page, because pages are cached and shared. Guests get an empty answer.
 *  - In the Elementor editor the form is only a preview: nothing is sent.
 */
( function ( $ ) {
	'use strict';

	var SELECTOR = '[data-imagint-bis]';
	var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

	function cfg() {
		return window.imagintBis || {};
	}

	function inEditor() {
		return !! ( document.body && document.body.classList.contains( 'elementor-editor-active' ) );
	}

	function parseResponse( res ) {
		return res.text().then( function ( text ) {
			// A PHP notice printed before the JSON must not break it.
			var start = text.indexOf( '{"success"' );
			return JSON.parse( start > 0 ? text.slice( start ) : text ) || {};
		} );
	}

	var mePromise = null;

	// The visitor's own email (one request per page, shared by every form on it), or ''.
	function loadMe() {
		if ( ! cfg().me || ! window.fetch || inEditor() ) {
			return Promise.resolve( '' );
		}
		if ( ! mePromise ) {
			mePromise = window
				.fetch( cfg().me, { credentials: 'same-origin' } )
				.then( parseResponse )
				.then( function ( json ) {
					var value = json && json.success && json.data && json.data.email ? String( json.data.email ).trim() : '';
					return EMAIL_RE.test( value ) ? value : '';
				} )
				.catch( function () {
					return '';
				} );
		}
		return mePromise;
	}

	function encode( form ) {
		var pairs = [];
		Array.prototype.forEach.call( form.elements, function ( el ) {
			if ( ! el.name || el.disabled ) {
				return;
			}
			if ( ( 'checkbox' === el.type || 'radio' === el.type ) && ! el.checked ) {
				return;
			}
			pairs.push( encodeURIComponent( el.name ) + '=' + encodeURIComponent( el.value ) );
		} );
		return pairs.join( '&' );
	}

	function init( root ) {
		if ( root.__bis ) {
			return;
		}
		root.__bis = true;

		var form    = root.querySelector( 'form' );
		var msg     = root.querySelector( '.imagint-bis__msg' );
		var email   = root.querySelector( '.imagint-bis__input' );
		var btn     = root.querySelector( '.imagint-bis__btn' );
		var variant = root.querySelector( 'input[name="variation_id"]' );
		var consent = root.querySelector( 'input[name="consent"]' );
		if ( ! form || ! msg || ! email ) {
			return;
		}

		// Fill in the visitor's own address, unless they started typing already.
		loadMe().then( function ( value ) {
			if ( value && ! email.value ) {
				email.value = value;
			}
		} );

		function say( text, kind ) {
			msg.textContent = text || '';
			msg.className   = 'imagint-bis__msg' + ( kind ? ' imagint-bis__msg--' + kind : '' );
		}

		function text( key ) {
			return root.getAttribute( 'data-text-' + key ) || '';
		}

		// A variable product: show the form only for a variation that is out of stock.
		if ( '1' === root.getAttribute( 'data-variable' ) && $ ) {
			$( 'form.variations_form' ).each( function () {
				var $form = $( this );
				var pid   = String( $form.attr( 'data-product_id' ) || '' );
				if ( pid && pid !== root.getAttribute( 'data-product' ) ) {
					return;
				}
				$form.on( 'found_variation', function ( e, v ) {
					if ( v && false === v.is_in_stock ) {
						variant.value = String( v.variation_id || 0 );
						root.classList.remove( 'is-done' );
						say( '' );
						root.hidden = false;
					} else {
						variant.value = '0';
						root.hidden   = true;
					}
				} );
				$form.on( 'reset_data hide_variation', function () {
					variant.value = '0';
					root.hidden   = true;
				} );
			} );
		}

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( inEditor() || btn.disabled ) {
				return;
			}

			var value = String( email.value || '' ).trim();
			if ( ! EMAIL_RE.test( value ) ) {
				say( text( 'invalid' ), 'err' );
				email.focus();
				return;
			}
			if ( consent && ! consent.checked ) {
				say( text( 'consent' ), 'err' );
				return;
			}
			if ( ! cfg().url || ! window.fetch ) {
				say( text( 'error' ), 'err' );
				return;
			}

			email.value = value;
			btn.disabled = true;
			root.classList.add( 'is-busy' );
			say( '' );

			window
				.fetch( cfg().url, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: encode( form ),
				} )
				.then( parseResponse )
				.then( function ( json ) {
					var code = json && json.data && json.data.code ? json.data.code : '';
					if ( json && json.success ) {
						say( text( 'exists' === code ? 'exists' : 'success' ), 'ok' );
						root.classList.add( 'is-done' );
						email.value = '';
						return;
					}
					if ( 'invalid_email' === code ) {
						say( text( 'invalid' ), 'err' );
					} else if ( 'in_stock' === code ) {
						say( text( 'instock' ), 'ok' );
					} else {
						say( text( 'error' ), 'err' );
					}
				} )
				.catch( function () {
					say( text( 'error' ), 'err' );
				} )
				.then( function () {
					btn.disabled = false;
					root.classList.remove( 'is-busy' );
				} );
		} );
	}

	function scan( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( SELECTOR ), init );
	}

	function boot() {
		scan( document );

		// Widgets that appear after load (the Elementor editor, popups, Quick View): start them too.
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
