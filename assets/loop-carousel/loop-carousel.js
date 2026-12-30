/**
 * Loop Carousel
 *
 * The browser does the sliding (CSS scroll-snap); this script adds the arrows,
 * dots, keyboard keys, mouse drag, autoplay and the pause button, and keeps
 * them in sync with the real scroll position.
 *
 * Runs through Elementor's element_ready hook so it also works in the editor.
 */
( function ( $ ) {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function Carousel( root ) {
		var viewport = root.querySelector( '.ilcr-viewport' );
		var track    = root.querySelector( '.ilcr-track' );
		var slides   = track ? Array.prototype.slice.call( track.children ) : [];
		if ( ! viewport || ! slides.length ) {
			return null;
		}

		var prevBtn  = root.querySelector( '.ilcr-prev' );
		var nextBtn  = root.querySelector( '.ilcr-next' );
		var dotsWrap = root.querySelector( '.ilcr-dots' );
		var pauseBtn = root.querySelector( '.ilcr-pause' );

		var inEditor   = document.body.classList.contains( 'elementor-editor-active' );
		var loop       = 'yes' === root.getAttribute( 'data-loop' );
		var dragOn     = 'yes' === root.getAttribute( 'data-drag' );
		var scrollPage = 'page' === root.getAttribute( 'data-scroll-by' );
		var pauseHover = 'yes' === root.getAttribute( 'data-pause-hover' );
		var autoMs     = parseInt( root.getAttribute( 'data-autoplay' ), 10 ) || 0;
		if ( inEditor || reduceMotion ) {
			autoMs = 0; // No moving content while editing or if the visitor asked for less motion.
		}
		var rtl = 'rtl' === window.getComputedStyle( viewport ).direction;

		var stride = 0, step = 1, maxScroll = 0, pages = 1, page = 0;
		var dots = [];
		var timer = 0, raf = 0, resizeRaf = 0;
		var hovering = false, focusing = false, visible = true, userPaused = false;
		var listeners = [];
		var observers = [];

		function on( target, type, fn, opts ) {
			target.addEventListener( type, fn, opts );
			listeners.push( [ target, type, fn, opts ] );
		}

		function pos() {
			return Math.abs( viewport.scrollLeft );
		}

		/* ---------------- Measuring ---------------- */
		function measure() {
			resizeRaf = 0;
			var gap = parseFloat( window.getComputedStyle( track ).columnGap ) || 0;
			stride    = slides[ 0 ].getBoundingClientRect().width + gap;
			maxScroll = Math.max( 0, viewport.scrollWidth - viewport.clientWidth );

			var perView = Math.max( 1, Math.floor( ( viewport.clientWidth + gap + 1 ) / ( stride || 1 ) ) );
			step = scrollPage ? perView : 1;

			var maxIndex = stride ? Math.round( maxScroll / stride ) : 0;
			pages = Math.max( 1, Math.ceil( maxIndex / step ) + 1 );

			root.classList.toggle( 'is-static', maxScroll < 2 );
			buildDots();
			update();
		}

		function buildDots() {
			if ( ! dotsWrap ) {
				return;
			}
			if ( dots.length === pages ) {
				return;
			}
			dotsWrap.innerHTML = '';
			dots = [];
			var label = root.getAttribute( 'data-lbl-dot' ) || 'Go to slide group %d';
			for ( var i = 0; i < pages; i++ ) {
				( function ( index ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'ilcr-dot';
					b.setAttribute( 'aria-label', label.replace( '%d', index + 1 ) );
					b.addEventListener( 'click', function () {
						goTo( index );
						restart();
					} );
					dotsWrap.appendChild( b );
					dots.push( b );
				}( i ) );
			}
		}

		/* ---------------- Position ---------------- */
		function update() {
			raf = 0;
			var p = pos();
			if ( maxScroll - p <= 2 ) {
				page = pages - 1;
			} else {
				page = Math.min( pages - 1, Math.max( 0, Math.round( p / ( ( step * stride ) || 1 ) ) ) );
			}

			dots.forEach( function ( d, i ) {
				var active = i === page;
				d.classList.toggle( 'is-active', active );
				if ( active ) {
					d.setAttribute( 'aria-current', 'true' );
				} else {
					d.removeAttribute( 'aria-current' );
				}
			} );

			setDisabled( prevBtn, ! loop && page <= 0 );
			setDisabled( nextBtn, ! loop && page >= pages - 1 );
		}

		function setDisabled( btn, disabled ) {
			if ( ! btn ) {
				return;
			}
			btn.classList.toggle( 'is-disabled', disabled );
			btn.setAttribute( 'aria-disabled', disabled ? 'true' : 'false' );
		}

		function goTo( index ) {
			index = Math.max( 0, Math.min( pages - 1, index ) );
			var target = Math.min( index * step * stride, maxScroll );
			viewport.scrollTo( { left: rtl ? -target : target, behavior: reduceMotion ? 'auto' : 'smooth' } );
		}

		function next() {
			if ( page >= pages - 1 ) {
				if ( loop ) {
					goTo( 0 );
				}
			} else {
				goTo( page + 1 );
			}
		}

		function prev() {
			if ( page <= 0 ) {
				if ( loop ) {
					goTo( pages - 1 );
				}
			} else {
				goTo( page - 1 );
			}
		}

		/* ---------------- Autoplay ---------------- */
		function canPlay() {
			return autoMs > 0 && ! userPaused && ! ( pauseHover && ( hovering || focusing ) ) && visible && ! document.hidden && pages > 1;
		}

		function stop() {
			window.clearTimeout( timer );
			timer = 0;
		}

		function tick() {
			if ( ! canPlay() ) {
				return;
			}
			if ( page >= pages - 1 ) {
				if ( ! loop ) {
					return; // End reached and not looping: stop.
				}
				goTo( 0 );
			} else {
				goTo( page + 1 );
			}
			timer = window.setTimeout( tick, autoMs );
		}

		function start() {
			stop();
			if ( canPlay() ) {
				timer = window.setTimeout( tick, autoMs );
			}
		}

		function restart() {
			if ( autoMs ) {
				start();
			}
		}

		/* ---------------- Events ---------------- */
		on( viewport, 'scroll', function () {
			if ( ! raf ) {
				raf = window.requestAnimationFrame( update );
			}
		}, { passive: true } );

		if ( prevBtn ) {
			on( prevBtn, 'click', function () {
				prev();
				restart();
			} );
		}
		if ( nextBtn ) {
			on( nextBtn, 'click', function () {
				next();
				restart();
			} );
		}

		on( viewport, 'keydown', function ( e ) {
			var forward = rtl ? 'ArrowLeft' : 'ArrowRight';
			var back    = rtl ? 'ArrowRight' : 'ArrowLeft';
			if ( e.key === forward ) {
				e.preventDefault();
				next();
				restart();
			} else if ( e.key === back ) {
				e.preventDefault();
				prev();
				restart();
			}
		} );

		if ( pauseBtn ) {
			on( pauseBtn, 'click', function () {
				userPaused = ! userPaused;
				pauseBtn.classList.toggle( 'is-paused', userPaused );
				pauseBtn.setAttribute( 'aria-pressed', userPaused ? 'true' : 'false' );
				pauseBtn.setAttribute( 'aria-label', root.getAttribute( userPaused ? 'data-lbl-play' : 'data-lbl-pause' ) || '' );
				if ( userPaused ) {
					stop();
				} else {
					start();
				}
			} );
		}

		if ( autoMs ) {
			on( root, 'mouseenter', function () {
				hovering = true;
				if ( pauseHover ) {
					stop();
				}
			} );
			on( root, 'mouseleave', function () {
				hovering = false;
				start();
			} );
			on( root, 'focusin', function () {
				focusing = true;
				if ( pauseHover ) {
					stop();
				}
			} );
			on( root, 'focusout', function () {
				focusing = false;
				start();
			} );
			on( document, 'visibilitychange', function () {
				if ( document.hidden ) {
					stop();
				} else {
					start();
				}
			} );

			if ( 'IntersectionObserver' in window ) {
				var vio = new IntersectionObserver( function ( entries ) {
					visible = entries[ 0 ].isIntersecting;
					if ( visible ) {
						start();
					} else {
						stop();
					}
				} );
				vio.observe( root );
				observers.push( vio );
			}
		}

		/* ---- Mouse drag (touch already scrolls natively) ---- */
		if ( dragOn ) {
			var drag = null, moved = false, suppressClick = false;

			on( viewport, 'dragstart', function ( e ) {
				e.preventDefault();
			} );

			on( viewport, 'pointerdown', function ( e ) {
				if ( 'mouse' !== e.pointerType || 0 !== e.button || maxScroll < 2 ) {
					return;
				}
				drag  = { x: e.clientX, left: viewport.scrollLeft, id: e.pointerId };
				moved = false;
			} );

			on( window, 'pointermove', function ( e ) {
				if ( ! drag ) {
					return;
				}
				var dx = e.clientX - drag.x;
				if ( ! moved && Math.abs( dx ) > 5 ) {
					moved = true;
					viewport.classList.add( 'is-dragging' );
					try {
						viewport.setPointerCapture( drag.id );
					} catch ( err ) { /* not critical */ }
					stop();
				}
				if ( moved ) {
					viewport.scrollLeft = drag.left - dx;
				}
			} );

			var endDrag = function () {
				if ( ! drag ) {
					return;
				}
				var wasMoved = moved;
				drag = null;
				if ( wasMoved ) {
					viewport.classList.remove( 'is-dragging' ); // Snapping takes over again.
					suppressClick = true;
					window.setTimeout( function () {
						suppressClick = false;
					}, 0 );
					restart();
				}
			};
			on( window, 'pointerup', endDrag );
			on( window, 'pointercancel', endDrag );

			// A drag must not count as a click on a slide's link.
			on( viewport, 'click', function ( e ) {
				if ( suppressClick ) {
					e.preventDefault();
					e.stopPropagation();
				}
			}, true );
		}

		/* ---- Re-measure when the size changes or images load ---- */
		function scheduleMeasure() {
			if ( ! resizeRaf ) {
				resizeRaf = window.requestAnimationFrame( measure );
			}
		}
		if ( 'ResizeObserver' in window ) {
			var ro = new ResizeObserver( scheduleMeasure );
			ro.observe( viewport );
			ro.observe( slides[ 0 ] );
			observers.push( ro );
		} else {
			on( window, 'resize', scheduleMeasure );
		}
		Array.prototype.forEach.call( track.querySelectorAll( 'img' ), function ( img ) {
			if ( ! img.complete ) {
				on( img, 'load', scheduleMeasure, { once: true } );
			}
		} );

		measure();
		start();

		return {
			destroy: function () {
				stop();
				if ( raf ) {
					window.cancelAnimationFrame( raf );
				}
				if ( resizeRaf ) {
					window.cancelAnimationFrame( resizeRaf );
				}
				observers.forEach( function ( o ) {
					o.disconnect();
				} );
				listeners.forEach( function ( l ) {
					l[ 0 ].removeEventListener( l[ 1 ], l[ 2 ], l[ 3 ] );
				} );
			}
		};
	}

	function init( $scope ) {
		var root = $scope[ 0 ].querySelector( '.ilcr' );
		if ( ! root ) {
			return;
		}
		if ( root._ilcr ) {
			root._ilcr.destroy();
			root._ilcr = null;
		}
		root._ilcr = Carousel( root );
	}

	function register() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/imagint_loop_carousel.default', init );
	}

	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		register();
	} else {
		$( window ).on( 'elementor/frontend/init', register );
	}
}( jQuery ) );
