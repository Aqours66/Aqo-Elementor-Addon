/**
 * Loop Taxonomy Filter
 *
 * Click a term and the linked Loop Grid / Loop Carousel is replaced, over
 * AJAX, by the same widget filtered to that term. The server reads the loop
 * widget's saved settings (see Imagint_Loop_Ajax); only the term comes from
 * the browser.
 *
 * Runs through Elementor's element_ready hook. In the editor the buttons only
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

	function Filter( root ) {
		var buttons  = Array.prototype.slice.call( root.querySelectorAll( '.ilf-btn' ) );
		var inEditor = document.body.classList.contains( 'elementor-editor-active' );
		var tax      = root.getAttribute( 'data-tax' ) || '';
		var fieldId  = root.getAttribute( 'data-field-filter' ) || '';
		var url      = root.getAttribute( 'data-ajax-url' ) || '';
		var multi    = 'yes' === root.getAttribute( 'data-multi' );
		var relation = 'and' === root.getAttribute( 'data-relation' ) ? 'and' : 'or';
		var param    = root.getAttribute( 'data-url-param' ) || '';
		var seq      = 0;
		var allBtn   = null;
		var termBtns = [];

		buttons.forEach( function ( b ) {
			if ( '0' === ( b.getAttribute( 'data-term' ) || '0' ) ) {
				allBtn = b;
			} else {
				termBtns.push( b );
			}
		} );

		function termOf( b ) {
			return b.getAttribute( 'data-term' ) || '0';
		}

		function setOn( b, on ) {
			b.classList.toggle( 'is-active', on );
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		}

		/** Ids (strings) of the chosen terms. Empty = "All". */
		function selectedIds() {
			return termBtns.filter( function ( b ) {
				return b.classList.contains( 'is-active' );
			} ).map( termOf );
		}

		function applyState( ids ) {
			termBtns.forEach( function ( b ) {
				setOn( b, ids.indexOf( termOf( b ) ) > -1 );
			} );
			if ( allBtn ) {
				setOn( allBtn, ! ids.length );
			}
		}

		/* ---------------- URL sync (?cat=news,events) ---------------- */
		function writeUrl( ids ) {
			if ( ! param || ! window.URL || ! window.history || ! window.history.replaceState ) {
				return;
			}
			var u = new URL( window.location.href );
			var slugs = termBtns.filter( function ( b ) {
				return ids.indexOf( termOf( b ) ) > -1;
			} ).map( function ( b ) {
				return b.getAttribute( 'data-slug' ) || '';
			} ).filter( Boolean );

			if ( slugs.length ) {
				u.searchParams.set( param, slugs.join( ',' ) );
			} else {
				u.searchParams.delete( param );
			}
			window.history.replaceState( window.history.state, '', u.toString().replace( /%2C/gi, ',' ) );
		}

		function readUrl() {
			if ( ! param || ! window.URL ) {
				return [];
			}
			var raw = new URL( window.location.href ).searchParams.get( param );
			if ( ! raw ) {
				return [];
			}
			var slugs = raw.split( ',' ).map( function ( x ) {
				return x.trim();
			} ).filter( Boolean );
			var ids = termBtns.filter( function ( b ) {
				return slugs.indexOf( b.getAttribute( 'data-slug' ) ) > -1;
			} ).map( termOf );
			return multi ? ids : ids.slice( 0, 1 );
		}

		/* ---------------- Ask the server ---------------- */
		function run( ids, previous ) {
			if ( inEditor || ! url ) {
				return;
			}

			var target = findTarget( root );
			var cfg    = target ? readConfig( target ) : null;
			if ( ! cfg ) {
				return;
			}

			var mine = ++seq;
			root.classList.add( 'is-loading' );
			target.root.classList.add( 'is-loading' );
			target.root.setAttribute( 'aria-busy', 'true' );
			skeleton( target, true );

			var body = new FormData();
			body.append( 'action', 'imagint_loop_page' );
			body.append( 'mode', 'full' );
			body.append( 'post_id', cfg.doc );
			body.append( 'widget_id', cfg.widgetId );
			body.append( 'page', 1 );
			body.append( 'ctx', cfg.ctx );
			if ( ids.length ) {
				if ( fieldId ) {
					// ACF / custom field mode: the server reads the field and its allowed values from this
					// filter widget's saved settings; only short choice keys are sent.
					body.append( 'mf_doc', root.getAttribute( 'data-field-doc' ) || '' );
					body.append( 'mf_id', fieldId );
					body.append( 'mf', ids.join( ',' ) );
				} else {
					body.append( 'tax', tax );
					body.append( 'term', ids.join( ',' ) );
					if ( multi && ids.length > 1 ) {
						body.append( 'rel', relation );
					}
				}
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
						return; // A newer click is already on its way.
					}
					if ( ! json || ! json.success || ! json.data ) {
						var d = json && json.data ? json.data : {};
						throw new Error( 'server said: ' + ( d.message || 'unknown' ) + ( d.detail ? ' - ' + d.detail : '' ) );
					}
					swap( target, json.data.html );
					writeUrl( ids );
				} )
				.catch( function ( err ) {
					if ( window.console && console.warn ) {
						console.warn( '[Loop Filter]', err && err.message ? err.message : err );
					}
					if ( mine === seq ) {
						applyState( previous );
						writeUrl( previous );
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

		function onClick( e ) {
			var btn      = e.currentTarget;
			var previous = selectedIds();
			var term     = termOf( btn );
			var ids;

			if ( btn === allBtn ) {
				if ( ! previous.length ) {
					return;
				}
				ids = [];
			} else if ( multi ) {
				ids = previous.indexOf( term ) > -1 ? previous.filter( function ( x ) {
					return x !== term;
				} ) : previous.concat( term );
			} else {
				if ( btn.classList.contains( 'is-active' ) ) {
					return;
				}
				ids = [ term ];
			}

			applyState( ids );
			run( ids, previous );
		}

		buttons.forEach( function ( b ) {
			b.addEventListener( 'click', onClick );
		} );

		// Opened with ?cat=... in the address: show that filter straight away.
		if ( param && ! inEditor ) {
			var fromUrl = readUrl();
			if ( fromUrl.length ) {
				applyState( fromUrl );
				// Wait until every Elementor widget on the page has started.
				window.setTimeout( function () {
					run( fromUrl, [] );
				}, 0 );
			}
		}
	}

	function init( $scope ) {
		var root = $scope[ 0 ].querySelector( '.ilf' );
		if ( ! root || root._ilf ) {
			return;
		}
		root._ilf = new Filter( root );
	}

	function register() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_loop_filter.default', init );
	}

	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
