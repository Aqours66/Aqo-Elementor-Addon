/**
 * Imagint Variation Swatches.
 *
 * PHP prints swatches next to WooCommerce's own dropdown of each attribute.
 * This script makes them work: a click sets the dropdown and tells WooCommerce
 * (the "change" event), so variations, prices, stock and images are handled by
 * WooCommerce as always. When WooCommerce hides a combination that is not
 * available (it removes the option from the dropdown), the matching swatch is
 * shown as unavailable.
 *
 * It also runs for forms that arrive later, such as the Quick View popup:
 * WooCommerce fires "wc_variation_form" on every variation form it starts.
 */
( function ( $ ) {
	'use strict';

	var SELECTOR = '.imagint-sw';

	function fire( select ) {
		if ( $ ) {
			$( select ).trigger( 'change' );
		} else {
			select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	}

	function setup( wrap ) {
		if ( wrap.__imagintSw ) {
			return;
		}
		var select = wrap.querySelector( 'select' );
		if ( ! select ) {
			return;
		}
		wrap.__imagintSw = true;

		var items = Array.prototype.slice.call( wrap.querySelectorAll( '.imagint-sw__item' ) );

		// The dropdown stays for WooCommerce, but nobody sees or tabs to it.
		select.setAttribute( 'tabindex', '-1' );
		select.setAttribute( 'aria-hidden', 'true' );

		// "Colour: Red" next to the attribute name.
		var valueEl = null;
		if ( '1' === wrap.getAttribute( 'data-show-value' ) && select.id ) {
			var label = document.querySelector( 'label[for="' + select.id.replace( /"/g, '\\"' ) + '"]' );
			if ( label ) {
				valueEl = label.querySelector( '.imagint-sw__value' );
				if ( ! valueEl ) {
					valueEl = document.createElement( 'span' );
					valueEl.className = 'imagint-sw__value';
					label.appendChild( valueEl );
				}
			}
		}

		function sync() {
			// WooCommerce keeps only the options that can still be chosen in the dropdown.
			var available = {};
			Array.prototype.forEach.call( select.options, function ( opt ) {
				if ( ! opt.disabled ) {
					available[ opt.value ] = true;
				}
			} );

			var chosen = select.value;
			var name   = '';

			items.forEach( function ( item ) {
				var value = item.getAttribute( 'data-value' );
				var on    = '' !== chosen && value === chosen;
				var off   = ! on && ! available[ value ];

				item.classList.toggle( 'is-selected', on );
				item.classList.toggle( 'is-unavailable', off );
				item.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				if ( off ) {
					item.setAttribute( 'aria-disabled', 'true' );
				} else {
					item.removeAttribute( 'aria-disabled' );
				}
				if ( on ) {
					name = item.getAttribute( 'data-label' ) || '';
				}
			} );

			if ( valueEl ) {
				valueEl.textContent = name ? ': ' + name : '';
			}
		}

		wrap.addEventListener( 'click', function ( e ) {
			var item = e.target.closest ? e.target.closest( '.imagint-sw__item' ) : null;
			if ( ! item || ! wrap.contains( item ) ) {
				return;
			}
			e.preventDefault();
			if ( item.classList.contains( 'is-unavailable' ) ) {
				return;
			}
			var value = item.getAttribute( 'data-value' );
			// A second click on the chosen swatch takes the choice back.
			select.value = ( select.value === value ) ? '' : value;
			fire( select );
			sync();
		} );

		select.addEventListener( 'change', sync );

		var form = select.closest( 'form' );
		if ( form && $ ) {
			$( form ).on( 'woocommerce_update_variation_values reset_data found_variation check_variations show_variation hide_variation', sync );
		}

		sync();
	}

	function scan( root ) {
		Array.prototype.forEach.call( ( root || document ).querySelectorAll( SELECTOR ), setup );
		Array.prototype.forEach.call( ( root || document ).querySelectorAll( SELECTOR ), function ( wrap ) {
			wrap.classList.add( 'is-ready' );
		} );
	}

	if ( $ ) {
		// A variation form was started (also in the Quick View popup, after it was filled).
		$( document ).on( 'wc_variation_form', 'form.variations_form', function () {
			scan( this );
		} );
	}

	function boot() {
		scan( document );

		// Swatches that arrive without WooCommerce starting a form (a theme that builds its own).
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
