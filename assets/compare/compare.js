/**
 * Imagint Compare.
 *
 * One small store shared by the Compare Button, the Compare Bar and the
 * Compare Table.
 *
 *  - The list of products lives in a first-party cookie (imagint_compare,
 *    product IDs, newest first). It is written here, in the browser, so it
 *    also works when the page comes from a page cache. It is not saved on the
 *    server: a comparison is a short-lived choice.
 *  - Buttons and the bar are printed neutral by PHP. This script reads the
 *    list and paints them, also for items that arrive later (Load more, the
 *    Elementor editor).
 *  - The bar asks the server for the name and picture of each product, and
 *    the table asks for the whole table, once per change of the list. Both
 *    run through WooCommerce's wc-ajax route.
 *
 * Public API: window.ImagintCompare { has, add, remove, toggle, clear, ids, count, max, whenReady }
 * Event:      "imagint:compare" on document, detail { type, id, ids, count }
 *             type is add, remove, clear, sync, full or ready.
 */
( function () {
	'use strict';

	var COOKIE   = 'imagint_compare';
	var BUTTON   = '.imagint-cmp-btn';
	var BAR      = '.imagint-cmp-bar';
	var TABLE    = '.imagint-cmp-table-wrap';
	var SELECTOR = BUTTON + ', ' + BAR + ', ' + TABLE;

	var state = {
		ids: [],
		ready: false,
		started: false,
		queue: [],
		cards: {},
		pending: {}
	};

	var channel   = null;
	var fullTimer = null;
	var live      = null;

	/* ---------------- helpers ---------------- */

	function cfg() {
		return window.imagintCompare || {};
	}

	function toInt( v ) {
		var n = parseInt( v, 10 );
		return n > 0 ? n : 0;
	}

	function inEditor() {
		return !! ( document.body && document.body.classList.contains( 'elementor-editor-active' ) );
	}

	function maxItems() {
		return Math.max( 2, Math.min( 8, toInt( cfg().max ) || 4 ) );
	}

	function readCookie( name ) {
		var m = document.cookie.match( new RegExp( '(?:^|; )' + name + '=([^;]*)' ) );
		return m ? decodeURIComponent( m[ 1 ] ) : '';
	}

	function writeCookie( name, value, days ) {
		try {
			document.cookie = name + '=' + encodeURIComponent( value ) +
				'; max-age=' + Math.round( days * 86400 ) + '; path=/; SameSite=Lax' +
				( 'https:' === window.location.protocol ? '; Secure' : '' );
		} catch ( e ) { /* cookies blocked: the list lives in memory until the page closes */ }
	}

	function eraseCookie( name ) {
		try {
			document.cookie = name + '=; max-age=0; path=/; SameSite=Lax';
		} catch ( e ) { /* nothing to erase */ }
	}

	function clean( list ) {
		var seen = {};
		var out  = [];
		( list || [] ).forEach( function ( v ) {
			var n = toInt( v );
			if ( n && ! seen[ n ] ) {
				seen[ n ] = true;
				out.push( n );
			}
		} );
		return out.slice( 0, maxItems() );
	}

	function readIds() {
		var raw = readCookie( COOKIE );
		return raw ? clean( raw.split( ',' ) ) : [];
	}

	function persist() {
		var days = Math.max( 1, toInt( cfg().days ) || 30 );
		if ( state.ids.length ) {
			writeCookie( COOKIE, state.ids.join( ',' ), days );
		} else {
			eraseCookie( COOKIE );
		}
	}

	/** Replace {n} and {max} in a text. */
	function fmt( text, n ) {
		return String( text || '' ).replace( /\{max\}/g, maxItems() ).replace( /\{n\}/g, null == n ? state.ids.length : n );
	}

	/** GET a wc-ajax endpoint. A PHP notice printed before the JSON must not break it. */
	function getJson( base, params ) {
		if ( ! base || ! window.fetch ) {
			return Promise.reject( new Error( 'no ajax' ) );
		}
		var query = Object.keys( params ).map( function ( k ) {
			return encodeURIComponent( k ) + '=' + encodeURIComponent( params[ k ] );
		} ).join( '&' );
		var url = base + ( base.indexOf( '?' ) > -1 ? '&' : '?' ) + query;

		return window.fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( res ) {
				return res.text();
			} )
			.then( function ( text ) {
				var start = text.indexOf( '{"success"' );
				var json  = JSON.parse( start > 0 ? text.slice( start ) : text );
				if ( ! json || ! json.success ) {
					throw new Error( 'refused' );
				}
				return json.data || {};
			} );
	}

	/* ---------------- painting ---------------- */

	function announce( text ) {
		if ( ! text ) {
			return;
		}
		if ( ! live ) {
			live = document.createElement( 'div' );
			live.className = 'imagint-cmp-sr';
			live.setAttribute( 'role', 'status' );
			live.setAttribute( 'aria-live', 'polite' );
			document.body.appendChild( live );
		}
		live.textContent = '';
		window.setTimeout( function () {
			live.textContent = text;
		}, 30 );
	}

	function setText( el, text ) {
		if ( el && null !== text && el.textContent !== text ) {
			el.textContent = text;
		}
	}

	function paintButton( btn ) {
		var id     = toInt( btn.getAttribute( 'data-cmp-id' ) );
		var active = !! id && state.ids.indexOf( id ) > -1;

		btn.classList.toggle( 'is-active', active );
		btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );

		var label = active ? btn.getAttribute( 'data-aria-added' ) : btn.getAttribute( 'data-aria-add' );
		if ( label ) {
			btn.setAttribute( 'aria-label', label );
		}
		var text = btn.querySelector( '.imagint-cmp-btn__text' );
		if ( text ) {
			setText( text, active ? btn.getAttribute( 'data-text-added' ) : btn.getAttribute( 'data-text-add' ) );
		}
	}

	/** True when the bar's own "Compare page" is the page being shown (the bar is not needed there). */
	function onOwnPage( bar ) {
		var page = bar.getAttribute( 'data-page' );
		if ( ! page || '1' !== bar.getAttribute( 'data-hide-on-page' ) ) {
			return false;
		}
		try {
			var a    = document.createElement( 'a' );
			a.href   = page;
			var trim = function ( p ) {
				return String( p ).replace( /\/+$/, '' );
			};
			return trim( a.pathname ) === trim( window.location.pathname ) && a.search === window.location.search;
		} catch ( e ) {
			return false;
		}
	}

	function makeItem( id ) {
		var card = state.cards[ id ];
		var li   = document.createElement( 'li' );
		li.className = 'imagint-cmp-bar__item';
		li.setAttribute( 'data-id', id );

		if ( ! card ) {
			li.classList.add( 'is-loading' );
			return li;
		}

		var thumb = document.createElement( card.url ? 'a' : 'span' );
		thumb.className = 'imagint-cmp-bar__thumb';
		if ( card.url ) {
			thumb.setAttribute( 'href', card.url );
		}
		if ( card.img ) {
			var img = document.createElement( 'img' );
			img.src = card.img;
			img.alt = card.title || '';
			img.loading = 'lazy';
			thumb.appendChild( img );
		}
		li.appendChild( thumb );
		return li;
	}

	function fillItems( bar, list ) {
		var slots = '1' === bar.getAttribute( 'data-slots' );
		var key   = state.ids.map( function ( id ) {
			return id + ( state.cards[ id ] ? '+' : '-' );
		} ).join( ',' ) + '|' + ( slots ? maxItems() : 0 );

		if ( list.__key === key ) {
			return;
		}
		list.__key = key;
		list.textContent = '';

		var tpl = bar.getAttribute( 'data-aria-remove' ) || 'Remove %s';
		state.ids.forEach( function ( id ) {
			var li = makeItem( id );
			var rm = document.createElement( 'button' );
			rm.type = 'button';
			rm.className = 'imagint-cmp-bar__remove';
			rm.setAttribute( 'data-cmp-remove', id );
			rm.setAttribute( 'aria-label', tpl.replace( '%s', state.cards[ id ] ? state.cards[ id ].title : '' ).trim() );
			rm.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>';
			li.appendChild( rm );
			list.appendChild( li );
		} );

		if ( slots ) {
			for ( var i = state.ids.length; i < maxItems(); i++ ) {
				var empty = document.createElement( 'li' );
				empty.className = 'imagint-cmp-bar__slot';
				empty.setAttribute( 'aria-hidden', 'true' );
				list.appendChild( empty );
			}
		}
	}

	function paintBar( bar ) {
		if ( bar.classList.contains( 'is-preview' ) ) {
			return;
		}
		var n       = state.ids.length;
		var min     = toInt( bar.getAttribute( 'data-min' ) ) || 1;
		var visible = ! onOwnPage( bar ) && n >= min;

		bar.classList.toggle( 'is-visible', visible );
		bar.setAttribute( 'aria-hidden', visible ? 'false' : 'true' );

		setText( bar.querySelector( '.imagint-cmp-bar__count' ), fmt( bar.getAttribute( 'data-text-count' ) || '{n}/{max}' ) );

		var list = bar.querySelector( '.imagint-cmp-bar__items' );
		if ( list ) {
			fillItems( bar, list );
		}

		var go = bar.querySelector( '.imagint-cmp-bar__go' );
		if ( go ) {
			var off = n < 2;
			go.classList.toggle( 'is-disabled', off );
			if ( off ) {
				go.setAttribute( 'aria-disabled', 'true' );
				go.setAttribute( 'title', bar.getAttribute( 'data-text-need' ) || '' );
			} else {
				go.removeAttribute( 'aria-disabled' );
				go.removeAttribute( 'title' );
			}
		}
	}

	/** Keep the end of the page clear of a bar that is stuck to the bottom of the screen. */
	function syncPadding() {
		var any = false;
		var h   = 0;
		Array.prototype.forEach.call( document.querySelectorAll( BAR ), function ( bar ) {
			if ( bar.classList.contains( 'is-visible' ) && '1' === bar.getAttribute( 'data-pad' ) && ! bar.classList.contains( 'imagint-cmp-bar--top' ) ) {
				any = true;
				h   = Math.max( h, bar.offsetHeight );
			}
		} );
		document.documentElement.style.setProperty( '--imagint-cmp-bar-h', any ? ( h + 24 ) + 'px' : '0px' );
		document.body.classList.toggle( 'imagint-cmp-has-bar', any );
	}

	/** Ask the server for the name and picture of the products the bar does not know yet. */
	function loadCards() {
		var missing = state.ids.filter( function ( id ) {
			return ! state.cards[ id ] && ! state.pending[ id ];
		} );
		if ( ! missing.length ) {
			return;
		}
		missing.forEach( function ( id ) {
			state.pending[ id ] = true;
		} );

		getJson( cfg().items, { ids: missing.join( ',' ) } ).then( function ( data ) {
			var valid = clean( data.ids );
			( data.items || [] ).forEach( function ( item ) {
				var id = toInt( item.id );
				if ( id ) {
					state.cards[ id ] = { id: id, title: String( item.title || '' ), url: String( item.url || '' ), img: String( item.img || '' ) };
				}
			} );
			missing.forEach( function ( id ) {
				delete state.pending[ id ];
			} );
			prune( valid, missing );
			paintBars();
		} ).catch( function () {
			// Not reachable: show a plain slot so the product can still be taken out.
			missing.forEach( function ( id ) {
				delete state.pending[ id ];
				state.cards[ id ] = { id: id, title: '', url: '', img: '' };
			} );
			paintBars();
		} );
	}

	/**
	 * A product the server no longer knows (deleted, now a draft) is taken out of the list.
	 *
	 * @param {number[]} valid   IDs the server accepted.
	 * @param {number[]} checked IDs that were asked about (others are left alone). Empty means all.
	 */
	function prune( valid, checked ) {
		var keep = state.ids.filter( function ( id ) {
			return valid.indexOf( id ) > -1 || ( checked && checked.indexOf( id ) < 0 );
		} );
		if ( keep.length !== state.ids.length ) {
			state.ids = keep;
			persist();
			emit( 'sync' );
		}
	}

	function paintBars() {
		Array.prototype.forEach.call( document.querySelectorAll( BAR ), paintBar );
		syncPadding();
	}

	function initTable( wrap ) {
		if ( wrap.__init ) {
			return;
		}
		wrap.__init = true;
		var box = wrap.querySelector( '[data-cmp-diff]' );
		if ( box ) {
			wrap.classList.toggle( 'is-diff-only', box.checked );
		}
	}

	function paintTable( wrap, force ) {
		initTable( wrap );
		if ( wrap.hasAttribute( 'data-preview' ) ) {
			return;
		}

		var n    = state.ids.length;
		var none = wrap.querySelector( '.imagint-cmp-empty--none' );
		var one  = wrap.querySelector( '.imagint-cmp-empty--one' );
		var tool = wrap.querySelector( '.imagint-cmp-toolbar' );
		var body = wrap.querySelector( '.imagint-cmp-table-body' );
		if ( ! body ) {
			return;
		}

		if ( n < 2 ) {
			if ( none ) {
				none.hidden = 0 !== n;
			}
			if ( one ) {
				one.hidden = 1 !== n;
			}
			if ( tool ) {
				tool.hidden = true;
			}
			body.textContent = '';
			wrap.__key = '';
			wrap.__seq = ( wrap.__seq || 0 ) + 1;
			wrap.classList.remove( 'is-loading' );
			return;
		}

		if ( none ) {
			none.hidden = true;
		}
		if ( one ) {
			one.hidden = true;
		}
		if ( tool ) {
			tool.hidden = false;
		}

		var key = state.ids.join( ',' );
		if ( ! force && wrap.__key === key ) {
			return;
		}
		wrap.__key = key;
		var seq    = ( wrap.__seq = ( wrap.__seq || 0 ) + 1 );
		wrap.classList.add( 'is-loading' );

		getJson( cfg().table, {
			ids: key,
			rows: wrap.getAttribute( 'data-rows' ) || '',
			remove: '0' === wrap.getAttribute( 'data-remove' ) ? '0' : '1',
			words: wrap.getAttribute( 'data-words' ) || '20'
		} ).then( function ( data ) {
			if ( seq !== wrap.__seq ) {
				return;
			}
			wrap.classList.remove( 'is-loading' );
			body.innerHTML = data.html || '';
			prune( clean( data.ids ), null );
		} ).catch( function () {
			if ( seq !== wrap.__seq ) {
				return;
			}
			wrap.classList.remove( 'is-loading' );
			wrap.__key = '';
			body.textContent = wrap.getAttribute( 'data-text-error' ) || '';
		} );
	}

	function paintAll( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( BUTTON ), paintButton );
		Array.prototype.forEach.call( scope.querySelectorAll( BAR ), paintBar );
		Array.prototype.forEach.call( scope.querySelectorAll( TABLE ), function ( wrap ) {
			paintTable( wrap, false );
		} );
		syncPadding();
		if ( document.querySelector( BAR ) ) {
			loadCards();
		}
	}

	/** "You can compare up to 4 products": shown for a moment in the bar. */
	function showFull() {
		Array.prototype.forEach.call( document.querySelectorAll( BAR ), function ( bar ) {
			var note = bar.querySelector( '.imagint-cmp-bar__notice' );
			if ( ! note || bar.classList.contains( 'is-preview' ) ) {
				return;
			}
			note.textContent = fmt( bar.getAttribute( 'data-msg-full' ) );
			note.hidden = false;
		} );
		window.clearTimeout( fullTimer );
		fullTimer = window.setTimeout( function () {
			Array.prototype.forEach.call( document.querySelectorAll( '.imagint-cmp-bar__notice' ), function ( note ) {
				note.hidden = true;
			} );
		}, 3500 );
	}

	function emit( type, id ) {
		paintAll( document );
		if ( 'full' === type ) {
			showFull();
		}
		try {
			document.dispatchEvent( new CustomEvent( 'imagint:compare', {
				detail: { type: type, id: id || 0, ids: state.ids.slice(), count: state.ids.length }
			} ) );
		} catch ( e ) { /* very old browser: the painting above is what matters */ }
	}

	/* ---------------- start ---------------- */

	function markReady() {
		state.ready = true;
		var queued = state.queue.splice( 0 );
		queued.forEach( function ( fn ) {
			fn();
		} );
		emit( 'ready' );
	}

	function start() {
		if ( state.started ) {
			return;
		}
		state.started = true;
		state.ids     = readIds();

		try {
			if ( window.BroadcastChannel ) {
				channel = new window.BroadcastChannel( 'imagint-compare' );
				channel.onmessage = function () {
					state.ids = readIds();
					emit( 'sync' );
				};
			}
		} catch ( e ) { /* other tabs refresh on their next page view */ }

		if ( inEditor() ) {
			// Designing a page: nothing is saved, buttons only preview their look.
			state.ids = [];
		}
		markReady();
	}

	function whenReady( fn ) {
		start();
		if ( state.ready ) {
			fn();
		} else {
			state.queue.push( fn );
		}
	}

	/* ---------------- changes ---------------- */

	function has( id ) {
		return state.ids.indexOf( toInt( id ) ) > -1;
	}

	function tell() {
		try {
			if ( channel ) {
				channel.postMessage( 1 );
			}
		} catch ( e ) { /* ignore */ }
	}

	/** @return {string} added, removed, full, or an empty string when nothing changed. */
	function change( op, id ) {
		id = toInt( id );
		if ( ! id ) {
			return '';
		}

		if ( 'add' === op ) {
			if ( has( id ) ) {
				return '';
			}
			if ( state.ids.length >= maxItems() ) {
				emit( 'full', id );
				return 'full';
			}
			state.ids.unshift( id );
			state.ids = clean( state.ids );
		} else {
			if ( ! has( id ) ) {
				return '';
			}
			state.ids = state.ids.filter( function ( x ) {
				return x !== id;
			} );
		}

		persist();
		emit( op, id );
		tell();
		return 'add' === op ? 'added' : 'removed';
	}

	function clear() {
		if ( ! state.ids.length ) {
			return;
		}
		state.ids = [];
		persist();
		emit( 'clear' );
		tell();
	}

	function add( id ) {
		whenReady( function () {
			change( 'add', id );
		} );
	}

	function remove( id ) {
		whenReady( function () {
			change( 'remove', id );
		} );
	}

	function toggle( id ) {
		whenReady( function () {
			change( has( id ) ? 'remove' : 'add', id );
		} );
	}

	/* ---------------- events ---------------- */

	document.addEventListener( 'click', function ( e ) {
		var target = e.target && e.target.closest ? e.target : null;
		if ( ! target ) {
			return;
		}

		var rm = target.closest( '[data-cmp-remove]' );
		if ( rm ) {
			e.preventDefault();
			if ( ! inEditor() ) {
				var rid = toInt( rm.getAttribute( 'data-cmp-remove' ) );
				whenReady( function () {
					change( 'remove', rid );
				} );
			}
			return;
		}

		if ( target.closest( '[data-cmp-clear]' ) ) {
			e.preventDefault();
			if ( ! inEditor() ) {
				whenReady( clear );
			}
			return;
		}

		var go = target.closest( '.imagint-cmp-bar__go' );
		if ( go ) {
			if ( inEditor() || go.classList.contains( 'is-disabled' ) ) {
				e.preventDefault();
			}
			return;
		}

		var btn = target.closest( BUTTON );
		if ( ! btn ) {
			return;
		}
		e.preventDefault();

		if ( inEditor() ) {
			var on = ! btn.classList.contains( 'is-active' );
			btn.classList.toggle( 'is-active', on );
			btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			var preview = btn.querySelector( '.imagint-cmp-btn__text' );
			var t       = on ? btn.getAttribute( 'data-text-added' ) : btn.getAttribute( 'data-text-add' );
			if ( preview && null !== t ) {
				preview.textContent = t;
			}
			return;
		}

		var id = toInt( btn.getAttribute( 'data-cmp-id' ) );
		if ( ! id ) {
			return;
		}

		whenReady( function () {
			var wasAdded = has( id );
			var result   = change( wasAdded ? 'remove' : 'add', id );

			if ( 'full' === result ) {
				announce( fmt( btn.getAttribute( 'data-msg-full' ) ) );
			} else if ( wasAdded ) {
				announce( btn.getAttribute( 'data-msg-removed' ) );
			} else {
				announce( btn.getAttribute( 'data-msg-added' ) );
				if ( btn.classList.contains( 'imagint-cmp-btn--pop' ) ) {
					btn.classList.remove( 'is-pop' );
					void btn.offsetWidth;
					btn.classList.add( 'is-pop' );
				}
			}
		} );
	} );

	/** "Only show differences" in the table. */
	document.addEventListener( 'change', function ( e ) {
		var box = e.target && e.target.closest ? e.target.closest( '[data-cmp-diff]' ) : null;
		if ( ! box ) {
			return;
		}
		var wrap = box.closest( TABLE );
		if ( wrap ) {
			wrap.classList.toggle( 'is-diff-only', box.checked );
		}
	} );

	/** New buttons, bars and tables appear after load (Load more, the editor): paint them. */
	function watch() {
		if ( ! window.MutationObserver ) {
			return;
		}
		var queued = false;
		var run    = function () {
			queued = false;
			if ( ! state.started ) {
				start();
			}
			if ( state.ready ) {
				paintAll( document );
			}
		};
		new window.MutationObserver( function ( mutations ) {
			if ( queued ) {
				return;
			}
			for ( var i = 0; i < mutations.length; i++ ) {
				var added = mutations[ i ].addedNodes;
				for ( var j = 0; j < added.length; j++ ) {
					var node = added[ j ];
					// Only our own widgets count: painting the bar or the table never retriggers this.
					if ( 1 === node.nodeType && ( node.matches( SELECTOR ) || node.querySelector( SELECTOR ) ) ) {
						queued = true;
						window.requestAnimationFrame( run );
						return;
					}
				}
			}
		} ).observe( document.body, { childList: true, subtree: true } );
	}

	function boot() {
		if ( document.querySelector( SELECTOR ) ) {
			start();
		}
		watch();
	}

	window.ImagintCompare = {
		has: function ( id ) {
			return has( id );
		},
		add: add,
		remove: remove,
		toggle: toggle,
		clear: function () {
			whenReady( clear );
		},
		ids: function () {
			return state.ids.slice();
		},
		count: function () {
			return state.ids.length;
		},
		max: maxItems,
		whenReady: whenReady
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
