/**
 * Imagint Wishlist.
 *
 * One small store shared by the Wishlist Button, the Wishlist Counter and the
 * Loop Grid / Loop Carousel "Wishlist" source.
 *
 *  - The list lives in a first-party cookie (imagint_wishlist, post IDs, newest
 *    first). It is written here, in the browser, so it also works when the
 *    page comes from a page cache.
 *  - For a logged-in visitor the list is also saved in their user meta, so it
 *    follows them to other devices. The cookie is a copy: on the first page
 *    view the server list is read (and the list built before logging in is
 *    merged into it, once), after that every change is sent to the server.
 *  - Buttons and counters are printed neutral by PHP. This script reads the
 *    list and paints them, also for items that arrive later (Load more, a
 *    Wishlist loop filling in, the Elementor editor).
 *
 *  - Share: the Wishlist Share widget turns the list into a link (page address
 *    + ?imagint_wl=12,34). Opened from such a link the list is shown read-only,
 *    and a banner can offer to copy it into the visitor's own wishlist.
 *  - Back In Stock: a Wishlist Button can carry the "Notify me" form of an out
 *    of stock product. It shows while the product is saved, and hides again when
 *    the product is taken out.
 *
 * Public API: window.ImagintWishlist { has, add, remove, toggle, ids, count, whenReady, shareUrl, sharedIds }
 * Event:      "imagint:wishlist" on document, detail { type, id, ids, count }
 */
( function () {
	'use strict';

	var COOKIE      = 'imagint_wishlist';
	var USER_COOKIE = 'imagint_wishlist_u';
	var BUTTON      = '.imagint-wl-btn';
	var COUNTER     = '.imagint-wl-counter';
	var SHARE       = '.imagint-wl-share';
	var PARAM       = 'imagint_wl';
	var SELECTOR    = BUTTON + ', ' + COUNTER + ', ' + SHARE;

	var cfg = window.imagintWishlist || {};

	var state = {
		ids: [],
		ready: false,
		started: false,
		nonce: '',
		queue: []
	};

	var channel = null;

	/* ---------------- helpers ---------------- */

	function toInt( v ) {
		var n = parseInt( v, 10 );
		return n > 0 ? n : 0;
	}

	function inEditor() {
		return !! ( document.body && document.body.classList.contains( 'elementor-editor-active' ) );
	}

	function ajaxUrl() {
		if ( cfg.ajaxUrl ) {
			return cfg.ajaxUrl;
		}
		var f = window.elementorFrontend;
		if ( f && f.config && f.config.urls && f.config.urls.ajaxurl ) {
			return f.config.urls.ajaxurl;
		}
		return '';
	}

	function maxItems() {
		return Math.max( 1, Math.min( 200, toInt( cfg.max ) || 100 ) );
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
		var days = Math.max( 1, toInt( cfg.days ) || 180 );
		if ( state.ids.length ) {
			writeCookie( COOKIE, state.ids.join( ',' ), days );
		} else {
			eraseCookie( COOKIE );
		}
		if ( cfg.sync && cfg.userId ) {
			writeCookie( USER_COOKIE, String( cfg.userId ), days );
		}
	}

	/** POST to admin-ajax. A PHP notice printed before the JSON must not break it. */
	function post( data ) {
		var url = ajaxUrl();
		if ( ! url || ! window.fetch ) {
			return Promise.reject( new Error( 'no ajax' ) );
		}
		var body = new FormData();
		Object.keys( data ).forEach( function ( k ) {
			body.append( k, data[ k ] );
		} );
		return window.fetch( url, { method: 'POST', body: body, credentials: 'same-origin' } )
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

	var live = null;

	function announce( text ) {
		if ( ! text ) {
			return;
		}
		if ( ! live ) {
			live = document.createElement( 'div' );
			live.className = 'imagint-wl-sr';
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
		if ( el && text !== null && el.textContent !== text ) {
			el.textContent = text;
		}
	}

	function paintButton( btn ) {
		var id     = toInt( btn.getAttribute( 'data-wl-id' ) );
		var active = !! id && state.ids.indexOf( id ) > -1;

		btn.classList.toggle( 'is-active', active );
		btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );

		var label = active ? btn.getAttribute( 'data-aria-added' ) : btn.getAttribute( 'data-aria-add' );
		if ( label ) {
			btn.setAttribute( 'aria-label', label );
		}
		var text = btn.querySelector( '.imagint-wl-btn__text' );
		if ( text ) {
			var t = active ? btn.getAttribute( 'data-text-added' ) : btn.getAttribute( 'data-text-add' );
			setText( text, null === t ? null : t );
		}

		// Back In Stock: the "Notify me" form of an out of stock product shows while the product is saved.
		var wrap = btn.closest( '.imagint-wl' );
		var bis  = wrap ? wrap.querySelector( '.imagint-wl-bis' ) : null;
		if ( bis && bis.hidden === active ) {
			bis.hidden = ! active;
		}
	}

	/* ---------------- share ---------------- */

	/** The IDs in the address of this page (a shared link), or []. */
	function sharedIds() {
		var m = window.location.search.match( new RegExp( '[?&]' + PARAM + '=([0-9,%C]*)', 'i' ) );
		if ( ! m ) {
			return [];
		}
		var raw = m[ 1 ];
		try {
			raw = decodeURIComponent( raw );
		} catch ( e ) { /* keep the raw text */ }
		return clean( raw.split( ',' ) );
	}

	/** Page address + the list. base: the wishlist page (optional), else this page without its own share argument. */
	function shareUrl( base ) {
		var u;
		try {
			u = new URL( base || window.location.href, window.location.href );
		} catch ( e ) {
			return '';
		}
		u.searchParams.delete( PARAM );
		u.hash = '';
		var url = u.toString();
		return url + ( url.indexOf( '?' ) > -1 ? '&' : '?' ) + PARAM + '=' + state.ids.join( ',' );
	}

	function copyText( text ) {
		if ( window.navigator.clipboard && window.isSecureContext ) {
			return window.navigator.clipboard.writeText( text );
		}
		return new Promise( function ( resolve, reject ) {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.setAttribute( 'readonly', '' );
			ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0;';
			document.body.appendChild( ta );
			ta.select();
			var ok = false;
			try {
				ok = document.execCommand( 'copy' );
			} catch ( e ) { /* handled below */ }
			document.body.removeChild( ta );
			ok ? resolve() : reject( new Error( 'copy failed' ) );
		} );
	}

	function paintShare( box ) {
		var banner = box.querySelector( '.imagint-wl-share__banner' );
		if ( ! banner || inEditor() ) {
			return;
		}
		var shared = sharedIds();
		banner.hidden = ! shared.length;
		var save = banner.querySelector( '.imagint-wl-share__saveall' );
		if ( save ) {
			var missing = shared.filter( function ( id ) {
				return state.ids.indexOf( id ) < 0;
			} );
			save.hidden = ! missing.length;
		}
	}

	function shareMsg( box, text, bad ) {
		var msg = box.querySelector( '.imagint-wl-share__msg' );
		if ( ! msg ) {
			return;
		}
		msg.textContent = '';
		msg.classList.toggle( 'is-error', !! bad );
		window.setTimeout( function () {
			msg.textContent = text || '';
		}, 30 );
	}

	function doShare( btn ) {
		var box = btn.closest( SHARE );
		if ( ! box ) {
			return;
		}
		var attr = function ( name ) {
			return box.getAttribute( name ) || '';
		};
		if ( ! state.ids.length ) {
			shareMsg( box, attr( 'data-msg-empty' ), true );
			return;
		}
		var url = shareUrl( attr( 'data-url' ) );
		if ( ! url ) {
			shareMsg( box, attr( 'data-msg-error' ), true );
			return;
		}

		// Phones and tablets: the device's own share sheet. Computers: copy the link.
		var touch = window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches;
		if ( '1' === attr( 'data-native' ) && touch && window.navigator.share ) {
			window.navigator.share( { title: attr( 'data-title' ), url: url } ).catch( function ( err ) {
				if ( err && 'AbortError' === err.name ) {
					return;
				}
				copyText( url ).then( function () {
					shareMsg( box, attr( 'data-msg-copied' ) );
				} ).catch( function () {
					shareMsg( box, attr( 'data-msg-error' ), true );
				} );
			} );
			return;
		}
		copyText( url ).then( function () {
			shareMsg( box, attr( 'data-msg-copied' ) );
		} ).catch( function () {
			shareMsg( box, attr( 'data-msg-error' ), true );
		} );
	}

	function saveAllShared( btn ) {
		var box = btn.closest( SHARE );
		var ids = sharedIds().filter( function ( id ) {
			return state.ids.indexOf( id ) < 0;
		} );
		// Oldest first, so the list keeps the order of the link (add puts each one in front).
		ids.slice().reverse().forEach( function ( id ) {
			change( 'add', id );
		} );
		if ( box ) {
			shareMsg( box, box.getAttribute( 'data-msg-saved' ) || '' );
		}
	}

	function paintCounter( el, bump ) {
		var n   = state.ids.length;
		var num = el.querySelector( '.imagint-wl-counter__count' );
		setText( num, String( n ) );
		if ( num ) {
			num.setAttribute( 'data-count', n );
		}
		el.classList.toggle( 'is-empty', 0 === n );

		if ( bump && el.classList.contains( 'imagint-wl-counter--bump' ) ) {
			el.classList.remove( 'is-bump' );
			// Restart the animation.
			void el.offsetWidth;
			el.classList.add( 'is-bump' );
		}
	}

	function paintAll( root, bump ) {
		var scope = root && root.querySelectorAll ? root : document;
		Array.prototype.forEach.call( scope.querySelectorAll( BUTTON ), paintButton );
		Array.prototype.forEach.call( scope.querySelectorAll( COUNTER ), function ( el ) {
			paintCounter( el, bump );
		} );
		Array.prototype.forEach.call( scope.querySelectorAll( SHARE ), paintShare );
	}

	function emit( type, id ) {
		paintAll( document, 'add' === type || 'remove' === type );
		try {
			document.dispatchEvent( new CustomEvent( 'imagint:wishlist', {
				detail: { type: type, id: id || 0, ids: state.ids.slice(), count: state.ids.length }
			} ) );
		} catch ( e ) { /* very old browser: the painting above is what matters */ }
	}

	/* ---------------- server (logged-in visitors) ---------------- */

	function fetchSync() {
		return post( { action: 'imagint_wishlist_sync' } ).then( function ( data ) {
			state.nonce = String( data.nonce || '' );
			return clean( data.ids );
		} );
	}

	/** Send one change. If the nonce is old, get a new one and try once more. */
	function serverSave( op, id, ids ) {
		if ( ! cfg.sync || ! cfg.userId ) {
			return Promise.resolve( null );
		}
		var send = function () {
			var body = { action: 'imagint_wishlist_save', nonce: state.nonce, op: op, id: id || 0 };
			if ( ids ) {
				body.ids = ids.join( ',' );
			}
			return post( body );
		};
		var first = state.nonce ? send() : Promise.reject( new Error( 'no nonce' ) );

		return first.catch( function () {
			return fetchSync().then( send );
		} ).then( function ( data ) {
			return clean( data.ids );
		} );
	}

	/** After a failed save, show what the server really has. */
	function resync() {
		if ( ! cfg.sync || ! cfg.userId ) {
			return;
		}
		fetchSync().then( function ( ids ) {
			state.ids = ids;
			persist();
			emit( 'sync' );
		} ).catch( function () { /* offline: keep the local list */ } );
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

		var local = readIds();
		var mark  = readCookie( USER_COOKIE );

		state.ids = local;

		try {
			if ( window.BroadcastChannel ) {
				channel = new window.BroadcastChannel( 'imagint-wishlist' );
				channel.onmessage = function () {
					state.ids = readIds();
					emit( 'sync' );
				};
			}
		} catch ( e ) { /* other tabs refresh on their next page view */ }

		if ( inEditor() ) {
			// Designing a page: nothing is saved, buttons only preview their look.
			state.ids = [];
			markReady();
			return;
		}

		if ( cfg.sync && cfg.userId ) {
			// The cookie may hold the list of another account (shared computer): never merge that one.
			var guest = ( '' === mark ) ? local : [];

			fetchSync().then( function ( serverIds ) {
				if ( guest.length ) {
					return serverSave( 'merge', 0, guest ).then( function ( merged ) {
						return merged || serverIds;
					} );
				}
				return serverIds;
			} ).then( function ( ids ) {
				state.ids = ids;
				persist();
			} ).catch( function () {
				// Server not reachable: the cookie copy still works.
			} ).then( markReady );
			return;
		}

		// A guest. A mark means the cookie belongs to an account that has logged out since.
		if ( mark ) {
			state.ids = [];
			eraseCookie( COOKIE );
			eraseCookie( USER_COOKIE );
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

	function change( op, id ) {
		id = toInt( id );
		if ( ! id ) {
			return;
		}
		var before = state.ids.slice();

		if ( 'add' === op ) {
			if ( has( id ) ) {
				return;
			}
			state.ids.unshift( id );
			state.ids = clean( state.ids );
		} else {
			if ( ! has( id ) ) {
				return;
			}
			state.ids = state.ids.filter( function ( x ) {
				return x !== id;
			} );
		}

		persist();
		emit( op, id );

		try {
			if ( channel ) {
				channel.postMessage( 1 );
			}
		} catch ( e ) { /* ignore */ }

		serverSave( op, id ).then( function ( ids ) {
			if ( ids && ids.join() !== state.ids.join() ) {
				state.ids = ids;
				persist();
				emit( 'sync' );
			}
		} ).catch( function () {
			// The server refused (for example the post is not public any more): go back to its list.
			if ( before.join() !== state.ids.join() ) {
				resync();
			}
		} );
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

	/* ---------------- Wishlist loop: take a removed item out ---------------- */

	function dropFromList( btn ) {
		var list = btn.closest( '[data-wl-list]' );
		var item = btn.closest( '[data-post-id]' );
		if ( ! list || ! item || ! list.contains( item ) || list.hasAttribute( 'data-wl-shared' ) ) {
			return;
		}

		var finish = function () {
			if ( item.parentNode ) {
				item.parentNode.removeChild( item );
			}
			if ( list.querySelector( '[data-post-id]' ) ) {
				return;
			}
			// That was the last one: show the "empty" message.
			list.classList.add( 'ilg--empty' );
			var grid = list.querySelector( '.ilg-grid' );
			var text = list.getAttribute( 'data-wl-empty' ) || '';
			Array.prototype.forEach.call( list.querySelectorAll( '.ilg-pg, .ilg-count, .ilg-sentinel' ), function ( el ) {
				el.parentNode.removeChild( el );
			} );
			if ( grid && text ) {
				var p = document.createElement( 'p' );
				p.className = 'ilc-empty imagint-wl-empty';
				p.textContent = text;
				grid.parentNode.replaceChild( p, grid );
			}
		};

		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		if ( reduce ) {
			finish();
			return;
		}
		item.classList.add( 'imagint-wl-removing' );
		window.setTimeout( finish, 260 );
	}

	/* ---------------- events ---------------- */

	document.addEventListener( 'click', function ( e ) {
		var shareBtn = e.target && e.target.closest ? e.target.closest( '.imagint-wl-share__btn, .imagint-wl-share__saveall' ) : null;
		if ( shareBtn ) {
			e.preventDefault();
			if ( inEditor() ) {
				return;
			}
			whenReady( function () {
				if ( shareBtn.classList.contains( 'imagint-wl-share__saveall' ) ) {
					saveAllShared( shareBtn );
				} else {
					doShare( shareBtn );
				}
			} );
			return;
		}

		var counter = e.target && e.target.closest ? e.target.closest( COUNTER ) : null;
		if ( counter && inEditor() ) {
			e.preventDefault();
			return;
		}

		var btn = e.target && e.target.closest ? e.target.closest( BUTTON ) : null;
		if ( ! btn ) {
			return;
		}
		e.preventDefault();

		if ( inEditor() ) {
			var on = ! btn.classList.contains( 'is-active' );
			btn.classList.toggle( 'is-active', on );
			btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			var preview = btn.querySelector( '.imagint-wl-btn__text' );
			var t       = on ? btn.getAttribute( 'data-text-added' ) : btn.getAttribute( 'data-text-add' );
			if ( preview && null !== t ) {
				preview.textContent = t;
			}
			return;
		}

		var id = toInt( btn.getAttribute( 'data-wl-id' ) );
		if ( ! id ) {
			return;
		}

		whenReady( function () {
			var wasSaved = has( id );
			change( wasSaved ? 'remove' : 'add', id );

			if ( wasSaved ) {
				announce( btn.getAttribute( 'data-msg-removed' ) );
				dropFromList( btn );
			} else {
				announce( btn.getAttribute( 'data-msg-added' ) );
				var bisWrap  = btn.closest( '.imagint-wl' );
				var bisEmail = bisWrap ? bisWrap.querySelector( '.imagint-wl-bis .imagint-bis__input' ) : null;
				if ( bisEmail ) {
					// The "Notify me" form just appeared: put the cursor in it.
					window.setTimeout( function () {
						bisEmail.focus( { preventScroll: true } );
					}, 60 );
				}
				if ( btn.classList.contains( 'imagint-wl-btn--pop' ) ) {
					btn.classList.remove( 'is-pop' );
					void btn.offsetWidth;
					btn.classList.add( 'is-pop' );
				}
			}
		} );
	} );

	/** New buttons and counters appear after load (Load more, the Wishlist loop, the editor): paint them. */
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
				paintAll( document, false );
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
					// Text nodes (our own painting) are ignored on purpose, so painting never retriggers this.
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
			if ( state.ready ) {
				paintAll( document, false );
			}
		}
		watch();
	}

	window.ImagintWishlist = {
		has: function ( id ) {
			return has( id );
		},
		add: add,
		remove: remove,
		toggle: toggle,
		ids: function () {
			return state.ids.slice();
		},
		count: function () {
			return state.ids.length;
		},
		whenReady: whenReady,
		shareUrl: function ( base ) {
			return shareUrl( base );
		},
		sharedIds: sharedIds
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
