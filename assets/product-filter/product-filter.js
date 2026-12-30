/**
 * Product Filters
 *
 * Price slider, attribute swatches / buttons / checkboxes, "In stock only" and
 * "On sale" for a Loop Grid / Loop Carousel that lists products, with live
 * option counts ("Red (12)") and an Active Filters bar (chips + Clear all). A change
 * replaces the linked loop widget, over AJAX, by the same widget with the
 * filter applied. The server reads the loop widget's saved settings (see
 * Imagint_Loop_Ajax); only the chosen values come from the browser, as JSON:
 *
 *   { "min": 20, "max": 150, "stock": 1, "sale": 1, "attrs": { "pa_color": [ "red" ] } }
 *
 * The same request carries "pf_facets" (the attributes that show a count) and the
 * answer holds "counts": { "pa_color": { "red": 12, "blue": 3 } }, worked out with
 * every other filter applied. When the page opens, a "counts" request (no markup)
 * replaces the static numbers of the first render.
 *
 * Runs through Elementor's element_ready hook. In the editor the controls only
 * change their look (the editor shows unsaved settings, the server does not).
 */
( function ( $ ) {
	'use strict';

	var LOOP = '.ilg, .ilcr';

	/** The loop widget this filter points at (CSS ID, or the first one on the page). */
	function findTarget( root ) {
		var id = String( root.getAttribute( 'data-target' ) || '' ).replace( /^#/, '' ).trim();
		var el = null;

		if ( id ) {
			var byId = document.getElementById( id );
			if ( byId ) {
				el = byId.matches( LOOP ) ? byId : byId.querySelector( LOOP );
			}
		} else {
			el = document.querySelector( LOOP );
		}
		if ( ! el ) {
			return null;
		}
		return { root: el, widget: el.closest( '.elementor-widget' ) || el.parentNode };
	}

	/** Which widget / page to ask the server for. Remembered, because an empty result has no markup to read it from. */
	function readConfig( target ) {
		var cfg = target.widget._ilfCfg;
		if ( cfg ) {
			return cfg;
		}
		cfg = {
			widgetId: target.root.getAttribute( 'data-widget-id' ) || target.widget.getAttribute( 'data-id' ) || '',
			doc: target.root.getAttribute( 'data-doc-id' ) || '',
			ctx: target.root.getAttribute( 'data-ctx' ) || '0'
		};
		if ( cfg.widgetId && cfg.doc ) {
			target.widget._ilfCfg = cfg;
			return cfg;
		}
		return null;
	}

	function startHandlers( widget, fresh ) {
		if ( ! window.elementorFrontend || ! window.elementorFrontend.elementsHandler ) {
			return;
		}
		var handlers = window.elementorFrontend.elementsHandler;

		try {
			handlers.runReadyTrigger( $( widget ) );
		} catch ( e ) { /* the loop widget still works without it */ }

		// Widgets inside the item templates.
		Array.prototype.forEach.call( fresh.querySelectorAll( '.elementor-element' ), function ( el ) {
			try {
				handlers.runReadyTrigger( $( el ) );
			} catch ( e ) { /* one handler failing must not stop the rest */ }
		} );
	}

	function swap( target, html ) {
		var tpl = document.createElement( 'template' );
		tpl.innerHTML = String( html || '' ).trim();
		var fresh = tpl.content.querySelector( LOOP );
		if ( ! fresh ) {
			throw new Error( 'no markup' );
		}

		var old = target.root;
		if ( old._ilg ) {
			old._ilg.destroy();
			old._ilg = null;
		}
		if ( old._ilcr ) {
			old._ilcr.destroy();
			old._ilcr = null;
		}

		if ( fresh.classList.contains( 'ilg' ) ) {
			fresh.setAttribute( 'data-ilg-swapped', '1' );
		}
		old.parentNode.replaceChild( fresh, old );
		startHandlers( target.widget, fresh );
	}

	function skeleton( target, on ) {
		if ( window.ImagintLoop && target.root.classList.contains( 'ilg' ) ) {
			if ( on ) {
				window.ImagintLoop.skeletonOn( target.root, true );
			} else {
				window.ImagintLoop.skeletonOff( target.root );
			}
		}
	}

	function round2( n ) {
		return Math.round( n * 100 ) / 100;
	}

	function Filter( root ) {
		var inEditor = document.body.classList.contains( 'elementor-editor-active' );
		var url      = root.getAttribute( 'data-ajax-url' ) || '';
		var instant  = 'button' !== root.getAttribute( 'data-mode' );
		var prefix   = root.getAttribute( 'data-url-prefix' ) || '';
		var cur      = root.getAttribute( 'data-currency' ) || '';
		var curPos   = root.getAttribute( 'data-currency-pos' ) || 'left';

		var lo       = parseFloat( root.getAttribute( 'data-min' ) );
		var hi       = parseFloat( root.getAttribute( 'data-max' ) );
		var hasPrice = ! isNaN( lo ) && ! isNaN( hi ) && hi > lo;
		var step     = parseFloat( root.getAttribute( 'data-step' ) ) || 1;

		var rMin   = root.querySelector( '.ipf-r--min' );
		var rMax   = root.querySelector( '.ipf-r--max' );
		var nMin   = root.querySelector( '.ipf-num--min' );
		var nMax   = root.querySelector( '.ipf-num--max' );
		var range  = root.querySelector( '.ipf-range' );
		var out    = root.querySelector( '.ipf-out' );
		var stock  = root.querySelector( '[data-role="stock"]' );
		var sale   = root.querySelector( '[data-role="sale"]' );
		var apply  = root.querySelector( '.ipf-apply' );
		var reset  = root.querySelector( '.ipf-reset' );
		var bar    = root.querySelector( '.ipf-active' );
		var chips  = root.querySelector( '.ipf-fchips' );
		var clear  = root.querySelector( '.ipf-clear' );
		var groups = Array.prototype.map.call( root.querySelectorAll( '.ipf-group--attr' ), function ( g ) {
			return {
				tax: g.getAttribute( 'data-attr' ) || '',
				title: g.getAttribute( 'data-title' ) || '',
				counts: '1' === g.getAttribute( 'data-counts' ),
				items: Array.prototype.slice.call( g.querySelectorAll( '[data-slug]' ) )
			};
		} );

		// Attributes that show "(12)" next to their options.
		var facets = groups.filter( function ( g ) {
			return g.counts && g.tax;
		} ).map( function ( g ) {
			return g.tax;
		} );

		var zero      = root.getAttribute( 'data-zero' ) || 'dim';
		var withGroup = '0' !== root.getAttribute( 'data-group-name' );
		var txt       = { from: 'From %s', upto: 'Up to %s', remove: 'Remove filter: %s', price: 'Price' };
		try {
			var words = JSON.parse( root.getAttribute( 'data-i18n' ) || '{}' );
			Object.keys( words ).forEach( function ( k ) {
				if ( 'string' === typeof words[ k ] && words[ k ] ) {
					txt[ k ] = words[ k ];
				}
			} );
		} catch ( e ) { /* the English words stay */ }

		var seq       = 0;
		var cseq      = 0;
		var timer     = 0;
		var refocus   = false;
		var committed = { state: emptyState(), json: '' };

		function emptyState() {
			return { min: null, max: null, stock: false, sale: false, attrs: {} };
		}

		/* ---------------- Small helpers ---------------- */
		function itemOn( el ) {
			return 'INPUT' === el.tagName ? el.checked : el.classList.contains( 'is-active' );
		}

		function setItem( el, on ) {
			if ( 'INPUT' === el.tagName ) {
				el.checked = on;
				return;
			}
			el.classList.toggle( 'is-active', on );
			el.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		}

		function money( n ) {
			var txt = Number( n ).toLocaleString( undefined, { maximumFractionDigits: 2 } );
			if ( 'right' === curPos ) {
				return txt + cur;
			}
			if ( 'right_space' === curPos ) {
				return txt + '\u00a0' + cur;
			}
			if ( 'left_space' === curPos ) {
				return cur + '\u00a0' + txt;
			}
			return cur + txt;
		}

		function snap( v ) {
			v = Math.min( hi, Math.max( lo, v ) );
			return round2( lo + Math.round( ( v - lo ) / step ) * step );
		}

		function fmt( tpl, value ) {
			return String( tpl ).replace( '%s', value );
		}

		function cloneState( st ) {
			return JSON.parse( JSON.stringify( st ) );
		}

		function itemLabel( el ) {
			return el.getAttribute( 'data-label' ) || el.getAttribute( 'data-slug' ) || '';
		}

		/* ---------------- State <-> screen ---------------- */
		function readState() {
			var st = emptyState();

			if ( hasPrice && rMin && rMax ) {
				var a = parseFloat( rMin.value );
				var b = parseFloat( rMax.value );
				if ( ! isNaN( a ) && a > lo ) {
					st.min = round2( a );
				}
				if ( ! isNaN( b ) && b < hi ) {
					st.max = round2( b );
				}
			}
			st.stock = !! ( stock && stock.checked );
			st.sale  = !! ( sale && sale.checked );

			groups.forEach( function ( g ) {
				var slugs = g.items.filter( itemOn ).map( function ( el ) {
					return el.getAttribute( 'data-slug' );
				} ).sort();
				if ( slugs.length ) {
					st.attrs[ g.tax ] = slugs;
				}
			} );
			return st;
		}

		/** The text sent to the server ('' when nothing is chosen). Same state, same text. */
		function serialize( st ) {
			var p = {};
			if ( null !== st.min ) {
				p.min = st.min;
			}
			if ( null !== st.max ) {
				p.max = st.max;
			}
			if ( st.stock ) {
				p.stock = 1;
			}
			if ( st.sale ) {
				p.sale = 1;
			}
			var keys = Object.keys( st.attrs ).sort();
			if ( keys.length ) {
				p.attrs = {};
				keys.forEach( function ( k ) {
					p.attrs[ k ] = st.attrs[ k ];
				} );
			}
			return Object.keys( p ).length ? JSON.stringify( p ) : '';
		}

		function paintPrice() {
			if ( ! hasPrice || ! rMin || ! rMax ) {
				return;
			}
			var a = parseFloat( rMin.value );
			var b = parseFloat( rMax.value );
			var span = hi - lo;
			if ( range ) {
				range.style.setProperty( '--ipf-from', ( ( a - lo ) / span * 100 ) + '%' );
				range.style.setProperty( '--ipf-to', ( ( b - lo ) / span * 100 ) + '%' );
			}
			// When both handles sit at the far right, the left one must stay reachable.
			rMin.classList.toggle( 'is-top', a > lo + span / 2 );
			if ( nMin && document.activeElement !== nMin ) {
				nMin.value = rMin.value;
			}
			if ( nMax && document.activeElement !== nMax ) {
				nMax.value = rMax.value;
			}
			if ( out ) {
				out.textContent = money( a ) + ' \u2013 ' + money( b );
			}
		}

		function paintActions( st ) {
			if ( reset ) {
				reset.hidden = ! serialize( st ) && ! inEditor;
			}
		}

		/* ---------------- Active filters (chips) ---------------- */
		function chipsFor( st ) {
			var list = [];

			if ( null !== st.min || null !== st.max ) {
				var range = ( null !== st.min && null !== st.max )
					? money( st.min ) + ' \u2013 ' + money( st.max )
					: ( null !== st.min ? fmt( txt.from, money( st.min ) ) : fmt( txt.upto, money( st.max ) ) );
				list.push( { kind: 'price', label: txt.price + ': ' + range } );
			}
			if ( st.stock && stock ) {
				list.push( { kind: 'stock', label: itemLabel( stock ) } );
			}
			if ( st.sale && sale ) {
				list.push( { kind: 'sale', label: itemLabel( sale ) } );
			}
			groups.forEach( function ( g ) {
				( st.attrs[ g.tax ] || [] ).forEach( function ( slug ) {
					var el = g.items.filter( function ( it ) {
						return slug === it.getAttribute( 'data-slug' );
					} )[ 0 ];
					if ( ! el ) {
						return;
					}
					var label = itemLabel( el );
					list.push( {
						kind: 'attr',
						tax: g.tax,
						slug: slug,
						label: ( withGroup && g.title ) ? g.title + ': ' + label : label
					} );
				} );
			} );
			return list;
		}

		/** Draw one chip per filter the list is showing now. In the editor the sample chips stay. */
		function paintChips( st ) {
			if ( ! bar || ! chips || inEditor ) {
				return;
			}
			var list = chipsFor( st );

			while ( chips.firstChild ) {
				chips.removeChild( chips.firstChild );
			}
			list.forEach( function ( c ) {
				var li  = document.createElement( 'li' );
				var btn = document.createElement( 'button' );
				var t   = document.createElement( 'span' );
				var x   = document.createElement( 'span' );

				btn.type      = 'button';
				btn.className = 'ipf-fchip';
				btn.setAttribute( 'data-kind', c.kind );
				if ( c.tax ) {
					btn.setAttribute( 'data-chip-tax', c.tax );
					btn.setAttribute( 'data-chip-slug', c.slug );
				}
				btn.setAttribute( 'aria-label', fmt( txt.remove, c.label ) );
				t.className = 'ipf-fchip-t';
				t.textContent = c.label;
				x.className = 'ipf-fchip-x';
				x.setAttribute( 'aria-hidden', 'true' );
				btn.appendChild( t );
				btn.appendChild( x );
				li.appendChild( btn );
				chips.appendChild( li );
			} );
			bar.hidden = ! list.length;

			if ( refocus ) {
				refocus = false;
				var next = chips.querySelector( '.ipf-fchip' ) || root.querySelector( '.ipf-group summary, .ipf-group input:not([disabled]), .ipf-group button:not([disabled])' );
				if ( next && next.focus ) {
					next.focus();
				}
			}
		}

		function removeChip( btn ) {
			var st   = cloneState( committed.state );
			var kind = btn.getAttribute( 'data-kind' );

			if ( 'price' === kind ) {
				st.min = null;
				st.max = null;
			} else if ( 'stock' === kind ) {
				st.stock = false;
			} else if ( 'sale' === kind ) {
				st.sale = false;
			} else if ( 'attr' === kind ) {
				var tax  = btn.getAttribute( 'data-chip-tax' );
				var slug = btn.getAttribute( 'data-chip-slug' );
				st.attrs[ tax ] = ( st.attrs[ tax ] || [] ).filter( function ( x ) {
					return x !== slug;
				} );
				if ( ! st.attrs[ tax ].length ) {
					delete st.attrs[ tax ];
				}
			}
			refocus = true;
			applyState( st );
			commit();
		}

		function clearAll() {
			refocus = true;
			applyState( emptyState() );
			commit();
		}

		/* ---------------- Live option counts ---------------- */
		function paintCounts( counts ) {
			if ( ! counts || 'object' !== typeof counts ) {
				return;
			}
			var lang = document.documentElement.lang || undefined;

			groups.forEach( function ( g ) {
				if ( ! g.counts || ! counts[ g.tax ] || 'object' !== typeof counts[ g.tax ] ) {
					return;
				}
				g.items.forEach( function ( el ) {
					var slug   = el.getAttribute( 'data-slug' );
					var n      = parseInt( counts[ g.tax ][ slug ], 10 ) || 0;
					var holder = 'INPUT' === el.tagName ? el.parentNode : el;
					var num    = holder.querySelector( '.ipf-count' );
					var shown  = n.toLocaleString( lang );

					if ( num ) {
						num.textContent = shown;
					}
					if ( el.classList.contains( 'ipf-swatch' ) ) {
						var name = itemLabel( el );
						var sr   = el.querySelector( '.ipf-sr' );
						el.setAttribute( 'title', name + ' (' + shown + ')' );
						if ( sr ) {
							sr.textContent = name + ' (' + shown + ')';
						}
					}

					// An option that gives nothing can't be picked, unless it is already chosen (so it can be undone).
					if ( 'show' !== zero ) {
						var dead = 0 === n && ! itemOn( el );
						holder.classList.toggle( 'is-empty', dead );
						el.disabled = dead;
						holder.hidden = 'hide' === zero && dead;
					}
				} );
			} );
		}

		function applyState( st ) {
			if ( hasPrice && rMin && rMax ) {
				rMin.value = null !== st.min ? st.min : lo;
				rMax.value = null !== st.max ? st.max : hi;
			}
			if ( stock ) {
				stock.checked = !! st.stock;
			}
			if ( sale ) {
				sale.checked = !! st.sale;
			}
			groups.forEach( function ( g ) {
				var chosen = st.attrs[ g.tax ] || [];
				g.items.forEach( function ( el ) {
					setItem( el, chosen.indexOf( el.getAttribute( 'data-slug' ) ) > -1 );
				} );
			} );
			paintPrice();
			paintActions( st );
		}

		/* ---------------- URL sync (?pf_color=red&pf_max=200) ---------------- */
		function shortName( tax ) {
			return String( tax ).replace( /^pa_/, '' );
		}

		function writeUrl( st ) {
			if ( ! prefix || ! window.URL || ! window.history || ! window.history.replaceState ) {
				return;
			}
			var u = new URL( window.location.href );
			var drop = [];
			u.searchParams.forEach( function ( v, k ) {
				if ( 0 === k.indexOf( prefix + '_' ) ) {
					drop.push( k );
				}
			} );
			drop.forEach( function ( k ) {
				u.searchParams.delete( k );
			} );

			if ( null !== st.min ) {
				u.searchParams.set( prefix + '_min', st.min );
			}
			if ( null !== st.max ) {
				u.searchParams.set( prefix + '_max', st.max );
			}
			if ( st.stock ) {
				u.searchParams.set( prefix + '_stock', '1' );
			}
			if ( st.sale ) {
				u.searchParams.set( prefix + '_sale', '1' );
			}
			Object.keys( st.attrs ).forEach( function ( tax ) {
				u.searchParams.set( prefix + '_' + shortName( tax ), st.attrs[ tax ].join( ',' ) );
			} );
			window.history.replaceState( window.history.state, '', u.toString().replace( /%2C/gi, ',' ) );
		}

		function readUrl() {
			var st = emptyState();
			if ( ! prefix || ! window.URL ) {
				return st;
			}
			var q = new URL( window.location.href ).searchParams;

			if ( hasPrice ) {
				var a = parseFloat( q.get( prefix + '_min' ) );
				var b = parseFloat( q.get( prefix + '_max' ) );
				if ( ! isNaN( a ) && a > lo && a < hi ) {
					st.min = snap( a );
				}
				if ( ! isNaN( b ) && b < hi && b > lo ) {
					st.max = snap( b );
				}
			}
			st.stock = !! ( stock && '1' === q.get( prefix + '_stock' ) );
			st.sale  = !! ( sale && '1' === q.get( prefix + '_sale' ) );

			groups.forEach( function ( g ) {
				var raw = q.get( prefix + '_' + shortName( g.tax ) );
				if ( ! raw ) {
					return;
				}
				var known = g.items.map( function ( el ) {
					return el.getAttribute( 'data-slug' );
				} );
				var slugs = raw.split( ',' ).map( function ( x ) {
					return x.trim();
				} ).filter( function ( x ) {
					return x && known.indexOf( x ) > -1;
				} ).sort();
				if ( slugs.length ) {
					st.attrs[ g.tax ] = slugs;
				}
			} );
			return st;
		}

		/* ---------------- Ask the server ---------------- */
		function commit() {
			window.clearTimeout( timer );
			var st   = readState();
			var json = serialize( st );
			paintActions( st );

			if ( json === committed.json ) {
				return;
			}
			var previous = committed;
			if ( inEditor || ! url ) {
				committed = { state: st, json: json };
				paintChips( st );
				return;
			}

			var target = findTarget( root );
			var cfg    = target ? readConfig( target ) : null;
			if ( ! cfg ) {
				applyState( previous.state );
				return;
			}

			var mine = ++seq;
			root.classList.add( 'is-loading' );
			target.root.classList.add( 'is-loading' );
			target.root.setAttribute( 'aria-busy', 'true' );
			skeleton( target, true );

			post( cfg, 'full', json )
				.then( function ( data ) {
					if ( mine !== seq ) {
						return; // A newer change is already on its way.
					}
					if ( ! data || ! data.success || ! data.data ) {
						var d = data && data.data ? data.data : {};
						throw new Error( 'server said: ' + ( d.message || 'unknown' ) + ( d.detail ? ' - ' + d.detail : '' ) );
					}
					swap( target, data.data.html );
					committed = { state: st, json: json };
					writeUrl( st );
					paintChips( st );
					paintCounts( data.data.counts );
				} )
				.catch( function ( err ) {
					if ( window.console && console.warn ) {
						console.warn( '[Product Filters]', err && err.message ? err.message : err );
					}
					if ( mine === seq ) {
						applyState( previous.state );
						writeUrl( previous.state );
						paintChips( previous.state );
						skeleton( target, false );
						target.root.classList.remove( 'is-loading' );
						target.root.removeAttribute( 'aria-busy' );
					}
				} )
				.then( function () {
					if ( mine === seq ) {
						root.classList.remove( 'is-loading' );
					}
				} );
		}

		/** Ask the server (the same endpoint as the Loop Taxonomy Filter). The answer is JSON, even when PHP printed a notice first. */
		function post( cfg, mode, json ) {
			var body = new FormData();
			body.append( 'action', 'imagint_loop_page' );
			body.append( 'mode', mode );
			body.append( 'post_id', cfg.doc );
			body.append( 'widget_id', cfg.widgetId );
			body.append( 'page', 1 );
			body.append( 'ctx', cfg.ctx );
			if ( json ) {
				body.append( 'pf', json );
			}
			if ( facets.length ) {
				body.append( 'pf_facets', JSON.stringify( facets ) );
			}

			return window.fetch( url, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( res ) {
					return res.text().then( function ( text ) {
						var start = text.indexOf( '{"success"' );
						try {
							return JSON.parse( start > 0 ? text.slice( start ) : text );
						} catch ( e ) {
							throw new Error( 'not JSON (HTTP ' + res.status + '): ' + text.slice( 0, 200 ) );
						}
					} );
				} );
		}

		/** When the page opens: replace the first render's totals by counts that follow the loop's own query. */
		function loadCounts() {
			if ( inEditor || ! url || ! facets.length ) {
				return;
			}
			var target = findTarget( root );
			var cfg    = target ? readConfig( target ) : null;
			if ( ! cfg ) {
				return;
			}
			var mine = ++cseq;
			var from = seq;

			post( cfg, 'counts', committed.json )
				.then( function ( data ) {
					// A filter chosen in the meantime brings its own, newer counts.
					if ( mine !== cseq || from !== seq || ! data || ! data.success || ! data.data ) {
						return;
					}
					paintCounts( data.data.counts );
				} )
				.catch( function ( err ) {
					if ( window.console && console.warn ) {
						console.warn( '[Product Filters] counts:', err && err.message ? err.message : err );
					}
				} );
		}

		/** Instant mode: ask now (or in a moment, for typing). Apply-button mode: wait for the button. */
		function changed( wait ) {
			var st = readState();
			paintActions( st );
			if ( ! instant ) {
				return;
			}
			window.clearTimeout( timer );
			if ( wait ) {
				timer = window.setTimeout( commit, wait );
			} else {
				commit();
			}
		}

		/* ---------------- Events ---------------- */
		if ( hasPrice && rMin && rMax ) {
			// Moving a handle: keep the two in order, update the numbers, ask when it is let go.
			rMin.addEventListener( 'input', function () {
				if ( parseFloat( rMin.value ) > parseFloat( rMax.value ) ) {
					rMin.value = rMax.value;
				}
				paintPrice();
			} );
			rMax.addEventListener( 'input', function () {
				if ( parseFloat( rMax.value ) < parseFloat( rMin.value ) ) {
					rMax.value = rMin.value;
				}
				paintPrice();
			} );
			rMin.addEventListener( 'change', function () {
				changed( 150 );
			} );
			rMax.addEventListener( 'change', function () {
				changed( 150 );
			} );

			// Typing a price.
			[ [ nMin, rMin, true ], [ nMax, rMax, false ] ].forEach( function ( pair ) {
				var box = pair[ 0 ];
				if ( ! box ) {
					return;
				}
				box.addEventListener( 'change', function () {
					var v = parseFloat( box.value );
					if ( isNaN( v ) ) {
						v = pair[ 2 ] ? lo : hi;
					}
					v = snap( v );
					if ( pair[ 2 ] ) {
						v = Math.min( v, parseFloat( rMax.value ) );
					} else {
						v = Math.max( v, parseFloat( rMin.value ) );
					}
					pair[ 1 ].value = v;
					box.value = pair[ 1 ].value;
					paintPrice();
					changed( 0 );
				} );
				box.addEventListener( 'keydown', function ( e ) {
					if ( 'Enter' === e.key ) {
						e.preventDefault();
						// The change handler asks the server in instant mode; with an Apply button, Enter applies too.
						box.dispatchEvent( new Event( 'change' ) );
						if ( ! instant ) {
							commit();
						}
					}
				} );
			} );
		}

		[ stock, sale ].forEach( function ( box ) {
			if ( box ) {
				box.addEventListener( 'change', function () {
					changed( 0 );
				} );
			}
		} );

		groups.forEach( function ( g ) {
			g.items.forEach( function ( el ) {
				if ( 'INPUT' === el.tagName ) {
					el.addEventListener( 'change', function () {
						changed( 0 );
					} );
				} else {
					el.addEventListener( 'click', function () {
						setItem( el, ! itemOn( el ) );
						changed( 0 );
					} );
				}
			} );
		} );

		if ( apply ) {
			apply.addEventListener( 'click', commit );
		}
		if ( reset ) {
			reset.addEventListener( 'click', clearAll );
		}
		if ( clear ) {
			clear.addEventListener( 'click', clearAll );
		}
		if ( chips ) {
			chips.addEventListener( 'click', function ( e ) {
				var btn = e.target && e.target.closest ? e.target.closest( '.ipf-fchip' ) : null;
				if ( btn && ! inEditor ) {
					removeChip( btn );
				}
			} );
		}

		/* ---------------- Start ---------------- */
		paintPrice();
		paintActions( readState() );

		// Opened with ?pf_color=red in the address: show that list straight away (its answer brings the counts too).
		var fromUrl = ( prefix && ! inEditor ) ? readUrl() : null;
		if ( fromUrl && serialize( fromUrl ) ) {
			applyState( fromUrl );
			// Wait until every Elementor widget on the page has started.
			window.setTimeout( commit, 0 );
		} else if ( facets.length && ! inEditor ) {
			window.setTimeout( loadCounts, 0 );
		}
	}

	function init( $scope ) {
		var root = $scope[ 0 ].querySelector( '.ipf' );
		if ( ! root || root._ipf ) {
			return;
		}
		root._ipf = new Filter( root );
	}

	function register() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_product_filter.default', init );
	}

	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );

/*
 * Product Filters: the drawer for small screens.
 *
 * A filter box with data-drawer="767|1024" (set by "Mobile Drawer" in the widget) becomes a panel that
 * slides in from the side when the screen is that narrow or narrower. This code adds a "Filters"
 * button (with the number of active filters), a dark overlay and a "Show results" button, and takes
 * them away again on wider screens. The filters themselves are not touched: it is the same box, so
 * every filter keeps working as before.
 *
 * Closing: the overlay, the close button, "Show results", Escape, and (when the widget uses an Apply
 * button) Apply. Focus goes into the drawer when it opens, stays in it while it is open (Tab wraps),
 * and returns to the Filters button when it closes. The page behind does not scroll while it is open.
 */
(function () {
	'use strict';

	function setup(box) {
		if (box.__ipfDrawer || !box.hasAttribute('data-drawer')) {
			return;
		}
		box.__ipfDrawer = true;

		var width = parseInt(box.getAttribute('data-drawer'), 10) || 767;
		var side = box.getAttribute('data-drawer-side') || 'left';
		var mq = window.matchMedia('(max-width: ' + width + 'px)');

		var toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'ipf-drawer-toggle';
		toggle.setAttribute('aria-expanded', 'false');
		var label = document.createElement('span');
		label.textContent = box.getAttribute('data-drawer-label') || 'Filters';
		var badge = document.createElement('span');
		badge.className = 'ipf-drawer-count';
		badge.hidden = true;
		toggle.appendChild(label);
		toggle.appendChild(badge);

		var overlay = document.createElement('div');
		overlay.className = 'ipf-drawer-overlay';
		overlay.hidden = true;

		var head = document.createElement('div');
		head.className = 'ipf-drawer-head';
		var close = document.createElement('button');
		close.type = 'button';
		close.className = 'ipf-drawer-close';
		close.setAttribute('aria-label', box.getAttribute('data-drawer-close') || 'Close filters');
		close.textContent = '\u00d7';
		head.appendChild(close);

		var foot = document.createElement('div');
		foot.className = 'ipf-drawer-foot';
		var done = document.createElement('button');
		done.type = 'button';
		done.className = 'ipf-drawer-done';
		done.textContent = box.getAttribute('data-drawer-done') || 'Show results';
		foot.appendChild(done);

		function count() {
			var n = box.querySelectorAll('.ipf-fchips .ipf-fchip').length;
			badge.textContent = String(n);
			badge.hidden = n === 0;
		}

		function open() {
			box.classList.add('is-open');
			overlay.hidden = false;
			toggle.setAttribute('aria-expanded', 'true');
			document.documentElement.classList.add('ipf-drawer-lock');
			box.setAttribute('role', 'dialog');
			box.setAttribute('aria-modal', 'true');
			close.focus();
		}

		function shut(returnFocus) {
			box.classList.remove('is-open');
			overlay.hidden = true;
			toggle.setAttribute('aria-expanded', 'false');
			document.documentElement.classList.remove('ipf-drawer-lock');
			box.setAttribute('role', 'group');
			box.removeAttribute('aria-modal');
			if (returnFocus) {
				toggle.focus();
			}
		}

		function enable() {
			box.classList.add('is-drawer', 'is-drawer--' + side);
			box.parentNode.insertBefore(toggle, box);
			box.parentNode.insertBefore(overlay, box);
			box.insertBefore(head, box.firstChild);
			box.appendChild(foot);
			count();
		}

		function disable() {
			shut(false);
			box.classList.remove('is-drawer', 'is-drawer--' + side);
			[toggle, overlay, head, foot].forEach(function (n) {
				if (n.parentNode) {
					n.parentNode.removeChild(n);
				}
			});
		}

		function sync() {
			if (mq.matches) {
				enable();
			} else {
				disable();
			}
		}

		toggle.addEventListener('click', open);
		overlay.addEventListener('click', function () {
			shut(true);
		});
		close.addEventListener('click', function () {
			shut(true);
		});
		done.addEventListener('click', function () {
			shut(true);
		});

		// "Apply" (button mode) also closes the drawer, so the visitor sees the new list.
		box.addEventListener('click', function (e) {
			if (e.target && e.target.closest && e.target.closest('.ipf-apply') && box.classList.contains('is-open')) {
				setTimeout(function () {
					shut(true);
				}, 0);
			}
		});

		box.addEventListener('keydown', function (e) {
			if (!box.classList.contains('is-open')) {
				return;
			}
			if (e.key === 'Escape') {
				e.stopPropagation();
				shut(true);
				return;
			}
			if (e.key === 'Tab') {
				var f = box.querySelectorAll('button:not([hidden]), input:not([disabled]), select, a[href]');
				if (!f.length) {
					return;
				}
				var first = f[0];
				var last = f[f.length - 1];
				if (e.shiftKey && document.activeElement === first) {
					e.preventDefault();
					last.focus();
				} else if (!e.shiftKey && document.activeElement === last) {
					e.preventDefault();
					first.focus();
				}
			}
		});

		// The number on the button follows the active filter chips.
		if (window.MutationObserver) {
			new window.MutationObserver(count).observe(box, { childList: true, subtree: true });
		}

		if (mq.addEventListener) {
			mq.addEventListener('change', sync);
		} else if (mq.addListener) {
			mq.addListener(sync);
		}
		sync();
	}

	function scan(root) {
		Array.prototype.forEach.call((root || document).querySelectorAll('.ipf[data-drawer]'), setup);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			scan();
		});
	} else {
		scan();
	}
})();
