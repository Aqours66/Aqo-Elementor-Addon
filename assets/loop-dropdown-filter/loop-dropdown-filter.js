/**
 * Loop Dropdown Filter
 *
 * Pick a category and / or a sort order and the linked Loop Grid / Loop
 * Carousel is replaced, over AJAX, by the same widget with that term and
 * sort applied. The server reads the loop widget's saved settings (see
 * Imagint_Loop_Ajax); only the term id and the sort key come from the browser.
 *
 * Runs through Elementor's element_ready hook. In the editor the dropdowns
 * only change their look (the editor shows unsaved settings, the server does not).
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

	function Filter( root ) {
		var termSel  = root.querySelector( 'select[data-role="term"]' );
		var sortSel  = root.querySelector( 'select[data-role="sort"]' );
		var inEditor = document.body.classList.contains( 'elementor-editor-active' );
		var tax      = root.getAttribute( 'data-tax' ) || '';
		var url      = root.getAttribute( 'data-ajax-url' ) || '';
		var pTerm    = root.getAttribute( 'data-url-term' ) || '';
		var pSort    = root.getAttribute( 'data-url-sort' ) || '';
		var seq      = 0;
		var last     = { term: '0', sort: '' };

		/* ---------------- Shop / archive mode: reload with ?orderby=... like WooCommerce ---------------- */
		if ( 'reload' === root.getAttribute( 'data-mode' ) ) {
			if ( sortSel && ! inEditor && window.URL ) {
				sortSel.addEventListener( 'change', function () {
					var u = new URL( window.location.href );
					if ( sortSel.value ) {
						u.searchParams.set( 'orderby', sortSel.value );
					} else {
						u.searchParams.delete( 'orderby' );
					}
					// A new order starts again on page 1.
					u.searchParams.delete( 'paged' );
					u.pathname = u.pathname.replace( /\/page\/\d+\/?$/, '/' );
					root.classList.add( 'is-loading' );
					window.location.assign( u.toString() );
				} );
			}
			return;
		}

		function optionBy( select, attr, value ) {
			var found = null;
			Array.prototype.forEach.call( select.options, function ( o ) {
				if ( ! found && ( 'value' === attr ? o.value : o.getAttribute( attr ) ) === value ) {
					found = o;
				}
			} );
			return found;
		}

		/* ---------------- URL sync (?cat=news&sort=date_asc) ---------------- */
		function writeUrl( state ) {
			if ( ( ! pTerm && ! pSort ) || ! window.URL || ! window.history || ! window.history.replaceState ) {
				return;
			}
			var u = new URL( window.location.href );

			if ( pTerm && termSel ) {
				var opt  = optionBy( termSel, 'value', state.term );
				var slug = opt ? ( opt.getAttribute( 'data-slug' ) || '' ) : '';
				if ( state.term !== '0' && slug ) {
					u.searchParams.set( pTerm, slug );
				} else {
					u.searchParams.delete( pTerm );
				}
			}
			if ( pSort && sortSel ) {
				if ( state.sort ) {
					u.searchParams.set( pSort, state.sort );
				} else {
					u.searchParams.delete( pSort );
				}
			}
			window.history.replaceState( window.history.state, '', u.toString() );
		}

		function current() {
			return {
				term: termSel ? termSel.value : '0',
				sort: sortSel ? sortSel.value : ''
			};
		}

		function restore( state ) {
			if ( termSel ) {
				termSel.value = state.term;
			}
			if ( sortSel ) {
				sortSel.value = state.sort;
			}
		}

		function onChange() {
			var now = current();
			if ( now.term === last.term && now.sort === last.sort ) {
				return;
			}

			var previous = last;
			if ( inEditor || ! url ) {
				last = now;
				return;
			}

			var target = findTarget( root );
			var cfg    = target ? readConfig( target ) : null;
			if ( ! cfg ) {
				restore( previous );
				return;
			}

			var mine = ++seq;
			root.classList.add( 'is-loading' );
			target.root.classList.add( 'is-loading' );
			target.root.setAttribute( 'aria-busy', 'true' );
			if ( window.ImagintLoop && target.root.classList.contains( 'ilg' ) ) {
				window.ImagintLoop.skeletonOn( target.root, true );
			}

			var body = new FormData();
			body.append( 'action', 'imagint_loop_page' );
			body.append( 'mode', 'full' );
			body.append( 'post_id', cfg.doc );
			body.append( 'widget_id', cfg.widgetId );
			body.append( 'page', 1 );
			body.append( 'ctx', cfg.ctx );
			if ( now.term && now.term !== '0' ) {
				body.append( 'tax', tax );
				body.append( 'term', now.term );
			}
			if ( now.sort ) {
				body.append( 'sort', now.sort );
			}

			window.fetch( url, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( res ) {
					return res.text().then( function ( text ) {
						// A PHP notice printed before the JSON must not break the filter.
						var start = text.indexOf( '{"success"' );
						try {
							return JSON.parse( start > 0 ? text.slice( start ) : text );
						} catch ( e ) {
							throw new Error( 'not JSON (HTTP ' + res.status + '): ' + text.slice( 0, 200 ) );
						}
					} );
				} )
				.then( function ( json ) {
					if ( mine !== seq ) {
						return; // A newer change is already on its way.
					}
					if ( ! json || ! json.success || ! json.data ) {
						var d = json && json.data ? json.data : {};
						throw new Error( 'server said: ' + ( d.message || 'unknown' ) + ( d.detail ? ' - ' + d.detail : '' ) );
					}
					swap( target, json.data.html );
					last = now;
					writeUrl( now );
				} )
				.catch( function ( err ) {
					if ( window.console && console.warn ) {
						console.warn( '[Loop Dropdown Filter]', err && err.message ? err.message : err );
					}
					if ( mine === seq ) {
						restore( previous );
						writeUrl( previous );
						if ( window.ImagintLoop && target.root.classList.contains( 'ilg' ) ) {
							window.ImagintLoop.skeletonOff( target.root );
						}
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

		if ( termSel ) {
			termSel.addEventListener( 'change', onChange );
		}
		if ( sortSel ) {
			sortSel.addEventListener( 'change', onChange );
		}

		// Opened with ?cat=...&sort=... in the address: show that list straight away.
		if ( ( pTerm || pSort ) && ! inEditor && window.URL ) {
			var q       = new URL( window.location.href ).searchParams;
			var changed = false;

			if ( pTerm && termSel && q.get( pTerm ) ) {
				var t = optionBy( termSel, 'data-slug', q.get( pTerm ) );
				if ( t ) {
					termSel.value = t.value;
					changed = true;
				}
			}
			if ( pSort && sortSel && q.get( pSort ) ) {
				var o = optionBy( sortSel, 'value', q.get( pSort ) );
				if ( o && o.value ) {
					sortSel.value = o.value;
					changed = true;
				}
			}
			if ( changed ) {
				// Wait until every Elementor widget on the page has started.
				window.setTimeout( onChange, 0 );
			}
		}
	}

	function init( $scope ) {
		var root = $scope[ 0 ].querySelector( '.ild' );
		if ( ! root || root._ild ) {
			return;
		}
		root._ild = new Filter( root );
	}

	function register() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_loop_dropdown_filter.default', init );
	}

	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
