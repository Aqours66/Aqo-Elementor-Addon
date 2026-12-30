/**
 * Filterable Gallery
 *
 * Runs through Elementor's element_ready hook so it also works in the editor.
 * Uses GSAP Flip (already registered by the plugin) for the animation and
 * degrades to a plain show/hide when Flip is missing, animation is switched
 * off, or the visitor prefers reduced motion.
 *
 * Pagination (numbers or "load more") is client side and works together with
 * the filters: the filter picks the matching items, the pager slices them.
 */
( function ( $ ) {
	'use strict';

	function FilterableGallery( root ) {
		var grid = root.querySelector( '.lfg-grid' );
		if ( ! grid ) {
			return;
		}

		var buttons = Array.prototype.slice.call( root.querySelectorAll( '.lfg-filter' ) );
		var items   = Array.prototype.slice.call( grid.querySelectorAll( '.lfg-item' ) );
		var pager   = root.querySelector( '.lfg-pagination' );
		if ( ! items.length || ( ! buttons.length && ! pager ) ) {
			return;
		}

		var status    = root.querySelector( '.lfg-status' );
		var statusTpl = root.getAttribute( 'data-status' ) || '';
		var duration  = parseFloat( root.getAttribute( 'data-duration' ) ) || 0.5;

		var pagType = root.getAttribute( 'data-pagination' ) || 'none';
		var perPage = parseInt( root.getAttribute( 'data-per-page' ), 10 ) || 0;
		if ( ! pager || ! perPage || 'none' === pagType ) {
			pagType = 'none';
		}

		var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var wantsMotion  = root.getAttribute( 'data-animate' ) === 'yes' && ! reduceMotion;
		var canFlip      = wantsMotion && window.gsap && window.Flip;

		if ( canFlip ) {
			window.gsap.registerPlugin( window.Flip );
		} else {
			root.classList.add( 'lfg-simple' );
		}

		var categories = items.map( function ( item ) {
			try {
				return JSON.parse( item.getAttribute( 'data-categories' ) || '[]' );
			} catch ( e ) {
				return [];
			}
		} );

		var activeButton = root.querySelector( '.lfg-filter.is-active' );
		var filter       = activeButton ? activeButton.getAttribute( 'data-filter' ) : '*';
		var page         = 1;
		var running      = null;
		var moreButton   = null;

		function matching() {
			return items.filter( function ( item, i ) {
				return filter === '*' || categories[ i ].indexOf( filter ) !== -1;
			} );
		}

		function totalPages( count ) {
			return pagType === 'numbers' && perPage ? Math.max( 1, Math.ceil( count / perPage ) ) : 1;
		}

		// The items that should be visible right now.
		function visibleSet( matched ) {
			if ( pagType === 'numbers' ) {
				return matched.slice( ( page - 1 ) * perPage, page * perPage );
			}
			if ( pagType === 'load_more' ) {
				return matched.slice( 0, page * perPage );
			}
			return matched;
		}

		function announce( visibleCount ) {
			if ( ! status || ! statusTpl ) {
				return;
			}
			status.textContent = statusTpl.replace( '%d', visibleCount );
		}

		/* ---------------- Pager ---------------- */

		function pageButton( label, extraClass, onClick ) {
			var b = document.createElement( 'button' );
			b.type        = 'button';
			b.className   = 'lfg-page' + ( extraClass ? ' ' + extraClass : '' );
			b.textContent = label;
			b.addEventListener( 'click', onClick );
			return b;
		}

		function goToPage( n, focusKey ) {
			var pages = totalPages( matching().length );
			n = Math.min( Math.max( 1, n ), pages );
			if ( n === page ) {
				return;
			}
			page = n;
			apply( true, focusKey );

			// Bring the top of the gallery back into view if the visitor scrolled past it.
			if ( root.getBoundingClientRect().top < 0 ) {
				root.scrollIntoView( { behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' } );
			}
		}

		function pageWindow( pages ) {
			var wanted = {};
			[ 1, pages, page - 1, page, page + 1 ].forEach( function ( n ) {
				if ( n >= 1 && n <= pages ) {
					wanted[ n ] = true;
				}
			} );
			var list = Object.keys( wanted ).map( Number ).sort( function ( a, b ) {
				return a - b;
			} );
			var out = [];
			list.forEach( function ( n, i ) {
				if ( i && n - list[ i - 1 ] > 1 ) {
					out.push( 0 ); // 0 = ellipsis
				}
				out.push( n );
			} );
			return out;
		}

		function renderPager( matchedCount, focusKey ) {
			if ( ! pager ) {
				return;
			}

			if ( pagType === 'load_more' ) {
				if ( ! moreButton ) {
					moreButton = pageButton( root.getAttribute( 'data-more' ) || 'Load More', 'lfg-more', function () {
						page++;
						apply( true );
					} );
					pager.appendChild( moreButton );
				}
				var remaining = page * perPage < matchedCount;
				pager.hidden = ! remaining;
				return;
			}

			// Numbers.
			var pages = totalPages( matchedCount );
			pager.innerHTML = '';
			pager.hidden    = pages <= 1;
			if ( pages <= 1 ) {
				return;
			}

			var pageTpl = root.getAttribute( 'data-page-label' ) || 'Page %d';

			var prev = pageButton( root.getAttribute( 'data-prev' ) || 'Prev', 'lfg-prev', function () {
				goToPage( page - 1, 'prev' );
			} );
			prev.disabled = page <= 1;
			pager.appendChild( prev );

			pageWindow( pages ).forEach( function ( n ) {
				if ( ! n ) {
					var gap = document.createElement( 'span' );
					gap.className   = 'lfg-page-gap';
					gap.textContent = '\u2026';
					gap.setAttribute( 'aria-hidden', 'true' );
					pager.appendChild( gap );
					return;
				}
				var b = pageButton( String( n ), n === page ? 'is-active' : '', function () {
					goToPage( n, 'p' + n );
				} );
				b.setAttribute( 'data-page', n );
				b.setAttribute( 'aria-label', pageTpl.replace( '%d', n ) );
				if ( n === page ) {
					b.setAttribute( 'aria-current', 'page' );
				}
				pager.appendChild( b );
			} );

			var next = pageButton( root.getAttribute( 'data-next' ) || 'Next', 'lfg-next', function () {
				goToPage( page + 1, 'next' );
			} );
			next.disabled = page >= pages;
			pager.appendChild( next );

			// The buttons were rebuilt: give keyboard focus back to the equivalent one.
			if ( focusKey ) {
				var target = null;
				if ( focusKey === 'prev' && ! prev.disabled ) {
					target = prev;
				} else if ( focusKey === 'next' && ! next.disabled ) {
					target = next;
				}
				if ( ! target ) {
					target = pager.querySelector( '.lfg-page.is-active' );
				}
				if ( target ) {
					target.focus( { preventScroll: true } );
				}
			}
		}

		/* ---------------- Apply filter + page ---------------- */

		function apply( animated, focusKey ) {
			// Finish a running animation so a fast second click starts clean.
			if ( running ) {
				running.progress( 1 );
				running = null;
			}

			var matched = matching();
			var pages   = totalPages( matched.length );
			if ( page > pages ) {
				page = pages;
			}
			var visible = visibleSet( matched );

			var flip  = animated && canFlip;
			var state = flip ? window.Flip.getState( items ) : null;

			if ( flip ) {
				// Hold the height so the page below doesn't jump mid-animation.
				grid.style.minHeight = grid.offsetHeight + 'px';
			}

			items.forEach( function ( item ) {
				item.classList.toggle( 'lfg-is-hidden', visible.indexOf( item ) === -1 );
			} );

			if ( flip ) {
				running = window.Flip.from( state, {
					duration: duration,
					ease: 'power2.inOut',
					scale: true,
					absolute: true,
					onEnter: function ( els ) {
						return window.gsap.fromTo(
							els,
							{ opacity: 0, scale: 0.85 },
							{ opacity: 1, scale: 1, duration: duration, clearProps: 'opacity,transform' }
						);
					},
					onLeave: function ( els ) {
						return window.gsap.to( els, { opacity: 0, scale: 0.85, duration: duration } );
					},
					onComplete: function () {
						grid.style.minHeight = '';
						running = null;
					}
				} );
			}

			renderPager( matched.length, focusKey );
			announce( visible.length );
		}

		/* ---------------- Filter buttons ---------------- */

		buttons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				if ( button.classList.contains( 'is-active' ) ) {
					return;
				}
				buttons.forEach( function ( other ) {
					var on = other === button;
					other.classList.toggle( 'is-active', on );
					other.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				} );
				root.classList.add( 'lfg-interacted' );
				filter = button.getAttribute( 'data-filter' );
				page   = 1; // A new filter always starts on the first page.
				apply( true );
			} );
		} );

		// Initial state: PHP already hid everything past the first page, so no animation.
		var initial = matching();
		renderPager( initial.length );
		announce( visibleSet( initial ).length );
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/filterable_gallery.default', function ( $scope ) {
			var root = $scope[ 0 ].querySelector( '.lfg-wrap' );
			if ( root ) {
				FilterableGallery( root );
			}
		} );
	}

	// elementorFrontend.hooks only exists once Elementor's frontend has initialised.
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
