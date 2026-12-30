/**
 * Loop Grid
 *
 * - Masonry: the grid uses 1px rows and every item spans as many rows as it is
 *   tall, so items of different heights pack together without gaps.
 * - Entrance animation: items fade / rise / zoom in when they scroll into view.
 * - Load More + Infinite Scroll: fetch the next page of items over AJAX
 *   (the server reads the widget's saved settings, see Imagint_Loop_Ajax).
 *
 * - Loading skeleton: shimmering placeholder cards while a filter / Load More
 *   request runs (also used by the Loop Taxonomy / Dropdown Filter scripts,
 *   through window.ImagintLoop).
 * - New items animation: items added by Load More, or the whole list after a
 *   filter swap, play a short entrance.
 *
 * Runs through Elementor's element_ready hook so it also works in the editor.
 */
( function ( $ ) {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/* ---------------- Loading skeleton (shared) ---------------- */
	function skeletonOff( root ) {
		Array.prototype.slice.call( root.querySelectorAll( '.ilg-skel' ) ).forEach( function ( el ) {
			el.parentNode.removeChild( el );
		} );
		var temp = root.querySelector( '.ilg-skel-grid' );
		if ( temp && temp.parentNode ) {
			temp.parentNode.removeChild( temp );
		}
		root.classList.remove( 'is-skeleton', 'is-skeleton-replace' );
	}

	/** replace = true hides the current items (a filter swap); false appends below them (Load More). */
	function skeletonOn( root, replace ) {
		skeletonOff( root );

		var count = parseInt( root.getAttribute( 'data-skeleton' ), 10 ) || 0;
		if ( count < 1 ) {
			return;
		}

		var grid = root.querySelector( '.ilg-grid' );
		if ( ! grid ) {
			// The list was empty, so there is no grid yet: borrow one (it gets the same columns from the widget CSS).
			grid = document.createElement( 'div' );
			grid.className = 'ilg-grid ilg-skel-grid';
			root.appendChild( grid );
		}

		var span = 0;
		if ( root.classList.contains( 'ilg--masonry' ) ) {
			// Masonry rows are 1px tall, so every placeholder needs an explicit height in rows.
			var imgH   = parseFloat( window.getComputedStyle( root ).getPropertyValue( '--ilg-skel-h' ) ) || 180;
			var rowGap = parseFloat( window.getComputedStyle( grid ).getPropertyValue( '--ilg-row-gap' ) ) || 0;
			span = Math.ceil( imgH + 90 + rowGap );
		}

		for ( var i = 0; i < count; i++ ) {
			var el = document.createElement( 'div' );
			el.className = 'ilg-skel';
			el.setAttribute( 'aria-hidden', 'true' );
			el.innerHTML = '<span class="ilg-skel-img"></span><span class="ilg-skel-line"></span><span class="ilg-skel-line ilg-skel-line--short"></span>';
			if ( span ) {
				el.style.gridRowEnd = 'span ' + span;
			}
			grid.appendChild( el );
		}

		root.classList.add( 'is-skeleton' );
		if ( replace ) {
			root.classList.add( 'is-skeleton-replace' );
		}
	}

	window.ImagintLoop = window.ImagintLoop || {};
	window.ImagintLoop.skeletonOn  = skeletonOn;
	window.ImagintLoop.skeletonOff = skeletonOff;

	function LoopGrid( root ) {
		var grid = root.querySelector( '.ilg-grid' );
		if ( ! grid ) {
			return null;
		}

		var inEditor = document.body.classList.contains( 'elementor-editor-active' );
		var masonry  = root.classList.contains( 'ilg--masonry' );
		var animated = root.classList.contains( 'ilg--anim' ) && ! inEditor && ! reduceMotion && 'IntersectionObserver' in window;
		var stagger  = parseInt( root.getAttribute( 'data-stagger' ), 10 ) || 0;
		var newAnim  = root.getAttribute( 'data-new-anim' ) || '';
		var newStag  = parseInt( root.getAttribute( 'data-new-stagger' ), 10 ) || 0;
		var swapped  = root.hasAttribute( 'data-ilg-swapped' );
		var mode     = root.getAttribute( 'data-pagination' );
		var page     = parseInt( root.getAttribute( 'data-page' ), 10 ) || 1;
		var maxPages = parseInt( root.getAttribute( 'data-max-pages' ), 10 ) || 1;
		var button   = root.querySelector( '.ilg-more' );
		var sentinel = root.querySelector( '.ilg-sentinel' );
		var status   = root.querySelector( '.ilg-status' );
		var countEl  = root.querySelector( '.ilg-count' );
		var loading  = false;
		var raf      = 0;
		var ro       = null;
		var io       = null;
		var sio      = null;
		var onResize;

		/* ---------------- Masonry ---------------- */
		function layout() {
			raf = 0;
			if ( ! masonry ) {
				return;
			}
			var rowGap = parseFloat( window.getComputedStyle( grid ).getPropertyValue( '--ilg-row-gap' ) ) || 0;
			Array.prototype.forEach.call( grid.children, function ( item ) {
				var h = item.getBoundingClientRect().height;
				item.style.gridRowEnd = 'span ' + Math.max( 1, Math.ceil( h + rowGap ) );
			} );
		}

		function scheduleLayout() {
			if ( masonry && ! raf ) {
				raf = window.requestAnimationFrame( layout );
			}
		}

		function watch( items ) {
			if ( ! masonry ) {
				return;
			}
			if ( ! ro && 'ResizeObserver' in window ) {
				ro = new ResizeObserver( scheduleLayout );
			}
			items.forEach( function ( item ) {
				if ( ro ) {
					ro.observe( item );
				}
				Array.prototype.forEach.call( item.querySelectorAll( 'img' ), function ( img ) {
					if ( ! img.complete ) {
						img.addEventListener( 'load', scheduleLayout, { once: true } );
					}
				} );
			} );
			scheduleLayout();
		}

		/* ---------------- Entrance animation ---------------- */
		function arm( items ) {
			if ( ! animated ) {
				return;
			}
			if ( ! io ) {
				io = new IntersectionObserver( function ( entries ) {
					entries.forEach( function ( entry ) {
						// Items above the viewport (page opened scrolled down) just show.
						if ( entry.isIntersecting || entry.boundingClientRect.top < 0 ) {
							entry.target.classList.add( 'is-in' );
							io.unobserve( entry.target );
						}
					} );
				}, { threshold: 0.12 } );
			}
			root.classList.add( 'ilg-js' );

			var cols = ( window.getComputedStyle( grid ).gridTemplateColumns || '' ).split( ' ' ).length || 1;
			items.forEach( function ( item, i ) {
				item.style.setProperty( '--ilg-delay', ( ( i % cols ) * stagger ) + 'ms' );
				io.observe( item );
			} );
		}

		/* ---------------- New items animation ---------------- */
		// Returns false when nothing was animated, so the caller can fall back to the entrance animation.
		function animateNew( items ) {
			if ( ! newAnim || inEditor || reduceMotion ) {
				return false;
			}

			var cols = ( window.getComputedStyle( grid ).gridTemplateColumns || '' ).split( ' ' ).length || 1;
			items.forEach( function ( item, i ) {
				if ( ! item.classList ) {
					return;
				}
				// The entrance animation (if on) must not keep these items hidden.
				item.classList.add( 'is-in' );
				item.style.setProperty( '--ilg-delay', ( ( i % cols ) * newStag ) + 'ms' );
				item.classList.add( 'ilg-new', 'ilg-new--' + newAnim );
				item.addEventListener( 'animationend', function done( e ) {
					if ( e.target !== item ) {
						return;
					}
					item.classList.remove( 'ilg-new', 'ilg-new--' + newAnim );
					item.removeEventListener( 'animationend', done );
				} );
			} );
			return true;
		}

		/* ---------------- Load more / infinite scroll ---------------- */
		function say( text ) {
			if ( status ) {
				status.textContent = text;
			}
		}

		/** Keep "Showing 1–12 of 40 results" in step with the items Load More has added. */
		function updateCount() {
			if ( ! countEl ) {
				return;
			}
			var total = parseInt( countEl.getAttribute( 'data-total' ), 10 ) || 0;
			var tpl   = countEl.getAttribute( 'data-tpl' ) || '';
			if ( total < 2 || ! tpl ) {
				return;
			}
			var shown = Array.prototype.filter.call( grid.children, function ( el ) {
				return el.classList && el.classList.contains( 'ilg-item' );
			} ).length;
			shown = Math.max( 1, Math.min( total, shown ) );

			function fmt( n ) {
				try {
					return n.toLocaleString( document.documentElement.lang || undefined );
				} catch ( e ) {
					return String( n );
				}
			}
			countEl.textContent = tpl
				.replace( /\{from\}/g, fmt( 1 ) )
				.replace( /\{to\}/g, fmt( shown ) )
				.replace( /\{total\}/g, fmt( total ) );
		}

		function finish() {
			if ( button ) {
				var holder = button.parentNode;
				if ( holder && holder.parentNode ) {
					holder.parentNode.removeChild( holder );
				}
				button = null;
			}
			if ( sio ) {
				sio.disconnect();
				sio = null;
			}
			if ( sentinel && sentinel.parentNode ) {
				sentinel.parentNode.removeChild( sentinel );
				sentinel = null;
			}
		}

		function runElementorHandlers( nodes ) {
			if ( ! window.elementorFrontend || ! window.elementorFrontend.elementsHandler ) {
				return;
			}
			nodes.forEach( function ( node ) {
				var found = [];
				if ( node.matches && node.matches( '.elementor-element' ) ) {
					found.push( node );
				}
				Array.prototype.push.apply( found, node.querySelectorAll( '.elementor-element' ) );
				found.forEach( function ( el ) {
					try {
						window.elementorFrontend.elementsHandler.runReadyTrigger( el );
					} catch ( e ) { /* a handler that can't run twice is not worth breaking the grid */ }
				} );
			} );
		}

		function loadNext() {
			if ( loading || page >= maxPages ) {
				return;
			}
			var url = root.getAttribute( 'data-ajax-url' );
			if ( ! url ) {
				return;
			}

			loading = true;
			root.classList.add( 'is-loading' );
			skeletonOn( root, false );
			if ( button ) {
				button.setAttribute( 'aria-busy', 'true' );
				button.textContent = root.getAttribute( 'data-lbl-loading' ) || '…';
			}

			var body = new FormData();
			body.append( 'action', 'imagint_loop_page' );
			body.append( 'post_id', root.getAttribute( 'data-doc-id' ) );
			body.append( 'widget_id', root.getAttribute( 'data-widget-id' ) );
			body.append( 'page', page + 1 );
			body.append( 'ctx', root.getAttribute( 'data-ctx' ) || '0' );

			// A list narrowed by the Loop Taxonomy Filter keeps that term on every page.
			var filterTerm = root.getAttribute( 'data-filter-term' );
			if ( filterTerm ) {
				body.append( 'tax', root.getAttribute( 'data-filter-tax' ) || '' );
				body.append( 'term', filterTerm );
				if ( root.getAttribute( 'data-filter-rel' ) ) {
					body.append( 'rel', root.getAttribute( 'data-filter-rel' ) );
				}
			}
			// ... and an ACF / custom field chosen in the Loop Taxonomy Filter.
			var filterMf = root.getAttribute( 'data-filter-mf' );
			if ( filterMf ) {
				body.append( 'mf_doc', root.getAttribute( 'data-filter-mf-doc' ) || '' );
				body.append( 'mf_id', root.getAttribute( 'data-filter-mf-id' ) || '' );
				body.append( 'mf', filterMf );
			}
			// ... and the sort chosen in the Loop Dropdown Filter.
			var filterSort = root.getAttribute( 'data-filter-sort' );
			if ( filterSort ) {
				body.append( 'sort', filterSort );
			}
			// ... and the Product Filters (price, attributes, stock, sale).
			var filterPf = root.getAttribute( 'data-filter-pf' );
			if ( filterPf ) {
				body.append( 'pf', filterPf );
			}

			window.fetch( url, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( res ) {
					return res.json();
				} )
				.then( function ( json ) {
					if ( ! json || ! json.success || ! json.data ) {
						throw new Error( 'bad response' );
					}

					var tpl = document.createElement( 'template' );
					tpl.innerHTML = String( json.data.html || '' ).trim();
					var nodes = Array.prototype.slice.call( tpl.content.children );
					skeletonOff( root );
					grid.appendChild( tpl.content );
					page++;

					runElementorHandlers( nodes );
					watch( nodes );
					if ( ! animateNew( nodes ) ) {
						arm( nodes );
					}
					updateCount();
					say( root.getAttribute( 'data-lbl-done' ) || '' );

					// Keyboard users continue from the first new item.
					if ( 'load_more' === mode && nodes[ 0 ] ) {
						var focusable = nodes[ 0 ].querySelector( 'a[href], button' );
						if ( focusable ) {
							focusable.focus( { preventScroll: true } );
						}
					}

					if ( ! json.data.has_more || page >= maxPages ) {
						finish();
					}
				} )
				.catch( function () {
					say( root.getAttribute( 'data-lbl-error' ) || '' );
				} )
				.then( function () {
					loading = false;
					skeletonOff( root );
					root.classList.remove( 'is-loading' );
					if ( button ) {
						button.removeAttribute( 'aria-busy' );
						button.textContent = root.getAttribute( 'data-lbl-more' ) || '';
					}
				} );
		}

		if ( button ) {
			button.addEventListener( 'click', loadNext );
		}
		if ( 'infinite' === mode && sentinel && 'IntersectionObserver' in window && ! inEditor ) {
			sio = new IntersectionObserver( function ( entries ) {
				if ( entries[ 0 ].isIntersecting ) {
					loadNext();
				}
			}, { rootMargin: '400px 0px' } );
			sio.observe( sentinel );
		}

		/* ---------------- Start ---------------- */
		var first = Array.prototype.slice.call( grid.children );
		watch( first );
		if ( swapped ) {
			// This list just replaced the previous one after a filter change.
			root.removeAttribute( 'data-ilg-swapped' );
		}
		if ( ! ( swapped && animateNew( first ) ) ) {
			arm( first );
		}

		onResize = scheduleLayout;
		if ( masonry ) {
			window.addEventListener( 'resize', onResize );
		}

		return {
			destroy: function () {
				window.removeEventListener( 'resize', onResize );
				if ( raf ) {
					window.cancelAnimationFrame( raf );
				}
				[ ro, io, sio ].forEach( function ( o ) {
					if ( o ) {
						o.disconnect();
					}
				} );
			}
		};
	}

	function init( $scope ) {
		var root = $scope[ 0 ].querySelector( '.ilg' );
		if ( ! root ) {
			return;
		}
		if ( root._ilg ) {
			root._ilg.destroy();
			root._ilg = null;
		}
		root._ilg = LoopGrid( root );
	}

	function register() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_loop_grid.default', init );
	}

	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
