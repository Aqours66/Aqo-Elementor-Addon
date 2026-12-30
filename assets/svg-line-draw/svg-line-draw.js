/**
 * SVG Line Draw
 *
 * Runs through Elementor's element_ready hook so it also works in the editor
 * (the widget markup is re-rendered on every control change).
 *
 * Every line of the SVG gets stroke-dasharray = its length and a
 * stroke-dashoffset between "fully hidden" and 0 ("fully drawn"). One function,
 * setProgress(0..1), moves all lines; each trigger just decides how progress
 * changes over time:
 *
 *   scroll    progress follows the scroll position (optionally smoothed)
 *   viewport  tween 0 -> 1 when the SVG enters the screen (IntersectionObserver)
 *   load      tween 0 -> 1 straight away
 *   hover     tween to 1 on mouse enter, back to 0 on leave (optional)
 *   loop      draw, hold, erase, hold, repeat, but only while visible
 *
 * With prefers-reduced-motion, or when the SVG cannot be measured, the
 * finished drawing is shown and nothing animates.
 *
 * Each instance keeps a destroy() on the root element. A new init (editor
 * re-render) calls the old one first, and handlers also destroy themselves if
 * their widget has been removed from the page.
 */
( function ( $ ) {
	'use strict';

	var EASE = {
		linear: function ( t ) {
			return t;
		},
		easeIn: function ( t ) {
			return t * t * t;
		},
		easeOut: function ( t ) {
			return 1 - Math.pow( 1 - t, 3 );
		},
		easeInOut: function ( t ) {
			return t < 0.5 ? 4 * t * t * t : 1 - Math.pow( -2 * t + 2, 3 ) / 2;
		}
	};

	function clamp( v, min, max ) {
		return Math.max( min, Math.min( max, v ) );
	}

	function reduceMotion() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	function readConfig( root ) {
		try {
			return JSON.parse( root.getAttribute( 'data-config' ) || '{}' );
		} catch ( e ) {
			return {};
		}
	}

	function Draw( root, cfg ) {
		var svg = root.querySelector( 'svg.svgld-svg' );
		if ( ! svg ) {
			root.classList.remove( 'svgld-pending' );
			return null;
		}

		var shapes   = [];
		var prepared = false;
		var progress = 0;
		var raf      = 0;
		var timer    = 0;
		var tween    = null;
		var dead     = false;
		var cleanups = [];

		/* ---------- Setup ---------- */

		Array.prototype.forEach.call( svg.querySelectorAll( 'path, line, polyline, polygon, circle, ellipse, rect' ), function ( el ) {
			// Shapes inside these are helpers (clip paths, masks...), not artwork.
			if ( el.closest( 'defs, clipPath, mask, symbol, pattern, marker' ) ) {
				return;
			}
			el.setAttribute( 'data-svgld', '' );
			shapes.push( { el: el, len: 0, pad: 2, dash: '' } );
		} );

		// Measure every line. Runs again later if the SVG was not rendered yet
		// (e.g. inside a closed tab), because then lengths come back as 0.
		function prepare() {
			var ok = false;

			shapes.forEach( function ( s ) {
				var len = 0;
				try {
					len = s.el.getTotalLength();
				} catch ( e ) {
					len = 0;
				}
				s.len = len;
				if ( ! ( len > 0 ) ) {
					return;
				}

				var cs = window.getComputedStyle( s.el );
				if ( cfg.forceStroke && ( ! cs.stroke || 'none' === cs.stroke ) ) {
					s.el.classList.add( 'svgld-forced' );
					cs = window.getComputedStyle( s.el );
				}

				// Extra gap so round line ends never leave a dot at the start.
				s.pad  = ( parseFloat( cs.strokeWidth ) || 2 ) * 1.5 + 2;
				s.dash = len + ' ' + ( len + s.pad * 2 );
				ok = true;
			} );

			prepared = ok;
		}

		/* ---------- Core ---------- */

		function setProgress( p ) {
			if ( ! prepared ) {
				prepare();
			}

			p = clamp( p, 0, 1 );
			progress = p;

			var n = shapes.length;
			var s = cfg.stagger || 0;
			// Every line gets a window of width w, starting s*i/n apart.
			var w = n > 1 ? 1 - ( s * ( n - 1 ) ) / n : 1;

			shapes.forEach( function ( sh, i ) {
				if ( ! sh.len ) {
					return;
				}

				var start = n > 1 ? ( s * i ) / n : 0;
				var local = w > 0 ? clamp( ( p - start ) / w, 0, 1 ) : ( p >= start ? 1 : 0 );

				if ( local >= 1 ) {
					// Fully drawn: remove the dashes so closed shapes have no seam.
					sh.el.style.strokeDasharray  = 'none';
					sh.el.style.strokeDashoffset = '0';
				} else {
					var off = ( sh.len + sh.pad ) * ( 1 - local );
					sh.el.style.strokeDasharray  = sh.dash;
					sh.el.style.strokeDashoffset = String( cfg.reverse ? -off : off );
				}
			} );

			root.classList.toggle( 'is-drawn', p >= 0.999 );
		}

		function stopMotion() {
			tween = null;
			if ( raf ) {
				window.cancelAnimationFrame( raf );
				raf = 0;
			}
			if ( timer ) {
				window.clearTimeout( timer );
				timer = 0;
			}
		}

		// Move from the current progress to `target`. The time scales with the
		// distance, so erasing from half-way takes half as long.
		function tweenTo( target, duration, delay, done ) {
			stopMotion();

			var from    = progress;
			var dur     = Math.max( 1, duration * Math.abs( target - from ) );
			var ease    = EASE[ cfg.easing ] || EASE.easeInOut;
			var startAt = window.performance.now() + ( delay || 0 );
			var token   = {};
			tween = token;

			function frame( now ) {
				if ( tween !== token || dead ) {
					return;
				}
				if ( now < startAt ) {
					raf = window.requestAnimationFrame( frame );
					return;
				}
				var t = clamp( ( now - startAt ) / dur, 0, 1 );
				setProgress( from + ( target - from ) * ease( t ) );
				if ( t < 1 ) {
					raf = window.requestAnimationFrame( frame );
				} else {
					tween = null;
					raf   = 0;
					if ( done ) {
						done();
					}
				}
			}

			raf = window.requestAnimationFrame( frame );
		}

		function on( el, type, fn, opts ) {
			el.addEventListener( type, fn, opts );
			cleanups.push( function () {
				el.removeEventListener( type, fn, opts );
			} );
		}

		function destroy() {
			if ( dead ) {
				return;
			}
			dead = true;
			stopMotion();
			cleanups.forEach( function ( fn ) {
				fn();
			} );
		}

		function reveal() {
			root.classList.remove( 'svgld-pending' );
		}

		/* ---------- Triggers ---------- */

		function startScroll() {
			var target   = 0;
			var maxSeen  = 0;
			var ticking  = false;
			var smoothing = false;

			function measure() {
				var r  = root.getBoundingClientRect();
				var vh = window.innerHeight || document.documentElement.clientHeight;
				var startY = ( vh * cfg.scrollStart ) / 100;
				var endY   = ( vh * cfg.scrollEnd ) / 100;
				// Distance the SVG travels from "top at start line" to "bottom at end line".
				var dist = Math.max( 1, startY - endY + r.height );
				var p    = clamp( ( startY - r.top ) / dist, 0, 1 );
				if ( cfg.keep ) {
					maxSeen = Math.max( maxSeen, p );
					p = maxSeen;
				}
				return p;
			}

			function smoothFrame() {
				raf = 0;
				if ( dead ) {
					return;
				}
				var diff = target - progress;
				if ( Math.abs( diff ) < 0.0005 ) {
					setProgress( target );
					smoothing = false;
					return;
				}
				setProgress( progress + diff * 0.14 );
				raf = window.requestAnimationFrame( smoothFrame );
			}

			function update() {
				ticking = false;
				if ( dead ) {
					return;
				}
				if ( ! root.isConnected ) {
					destroy();
					return;
				}
				target = measure();
				if ( cfg.smooth ) {
					if ( ! smoothing ) {
						smoothing = true;
						raf = window.requestAnimationFrame( smoothFrame );
					}
				} else {
					setProgress( target );
				}
			}

			function onScroll() {
				if ( ! ticking ) {
					ticking = true;
					window.requestAnimationFrame( update );
				}
			}

			// Start from the right state straight away, without easing in from 0.
			target = measure();
			setProgress( target );
			reveal();

			on( window, 'scroll', onScroll, { passive: true } );
			on( window, 'resize', onScroll );
		}

		function startViewport() {
			setProgress( 0 );
			reveal();

			if ( ! ( 'IntersectionObserver' in window ) ) {
				tweenTo( 1, cfg.duration, cfg.delay );
				return;
			}

			var io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( dead ) {
						return;
					}
					if ( entry.isIntersecting ) {
						tweenTo( 1, cfg.duration, cfg.delay );
						if ( ! cfg.repeat ) {
							io.disconnect();
						}
					} else if ( cfg.repeat ) {
						stopMotion();
						setProgress( 0 );
					}
				} );
			}, { threshold: cfg.threshold } );

			io.observe( root );
			cleanups.push( function () {
				io.disconnect();
			} );
		}

		function startLoad() {
			setProgress( 0 );
			reveal();
			tweenTo( 1, cfg.duration, cfg.delay );
		}

		function startHover() {
			setProgress( 0 );
			reveal();

			on( svg, 'pointerenter', function () {
				tweenTo( 1, cfg.duration, 0 );
			} );
			on( svg, 'pointerleave', function () {
				if ( cfg.reverseLeave ) {
					tweenTo( 0, cfg.duration, 0 );
				}
			} );
		}

		function startLoop() {
			var visible = false;

			function cycle() {
				if ( dead || ! visible ) {
					return;
				}
				tweenTo( 1, cfg.duration, 0, function () {
					timer = window.setTimeout( function () {
						if ( dead || ! visible ) {
							return;
						}
						tweenTo( 0, cfg.duration, 0, function () {
							timer = window.setTimeout( cycle, cfg.hold );
						} );
					}, cfg.hold );
				} );
			}

			setProgress( 0 );
			reveal();

			if ( ! ( 'IntersectionObserver' in window ) ) {
				visible = true;
				cycle();
				return;
			}

			// Only animate while on screen.
			var io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					visible = entry.isIntersecting;
					if ( visible ) {
						cycle();
					} else {
						stopMotion();
					}
				} );
			}, { threshold: 0.05 } );

			io.observe( root );
			cleanups.push( function () {
				io.disconnect();
			} );
		}

		/* ---------- Go ---------- */

		prepare();

		// Cannot measure, or the visitor asked for less motion: show it finished.
		if ( reduceMotion() ) {
			setProgress( 1 );
			reveal();
			return destroy;
		}

		var trigger = cfg.trigger;

		// Touch screens have no hover, so draw when it comes into view instead.
		if ( 'hover' === trigger && window.matchMedia && window.matchMedia( '(hover: none)' ).matches ) {
			trigger = 'viewport';
		}

		try {
			if ( 'viewport' === trigger ) {
				startViewport();
			} else if ( 'load' === trigger ) {
				startLoad();
			} else if ( 'hover' === trigger ) {
				startHover();
			} else if ( 'loop' === trigger ) {
				startLoop();
			} else {
				startScroll();
			}
		} catch ( e ) {
			// Never leave the SVG hidden if something goes wrong.
			setProgress( 1 );
			reveal();
		}

		return destroy;
	}

	function init( root ) {
		if ( root._svgldDestroy ) {
			root._svgldDestroy();
			root._svgldDestroy = null;
		}

		var destroy = Draw( root, readConfig( root ) );
		if ( destroy ) {
			root._svgldDestroy = destroy;
		}
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/svg_line_draw.default', function ( $scope ) {
			var root = $scope[ 0 ].querySelector( '.svgld-root' );
			if ( root ) {
				init( root );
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
