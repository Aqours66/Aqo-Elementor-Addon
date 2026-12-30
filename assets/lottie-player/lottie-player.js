/**
 * Lottie Animation (scroll-controlled or on hover)
 *
 * Runs through Elementor's element_ready hook so it also works in the editor
 * (the widget markup is re-rendered on every control change).
 *
 * The animation is created paused. One function, setProgress(0..1), moves it
 * to a frame between "from" and "to"; each trigger only decides how progress
 * changes over time:
 *
 *   scroll    progress follows the scroll position (optionally smoothed)
 *   hover     tween forward on mouse enter; pause, rewind or loop on leave
 *   viewport  tween 0 -> 1 when it enters the screen (IntersectionObserver)
 *   load      tween 0 -> 1 straight away
 *
 * Because the widget drives the frames itself (goToAndStop) there is a single
 * code path for every trigger, and nothing runs while it is off screen.
 *
 * The Lottie file is only loaded once the widget is near the screen.
 * With prefers-reduced-motion a still frame is shown and nothing plays.
 *
 * Each instance keeps a destroy() on the root element. A new init (editor
 * re-render) calls the old one first, and handlers also destroy themselves if
 * their widget has been removed from the page.
 */
( function ( $ ) {
	'use strict';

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

	function readInlineData( root ) {
		var tag = root.querySelector( 'script.lotp-data' );
		if ( ! tag ) {
			return null;
		}
		try {
			return JSON.parse( tag.textContent );
		} catch ( e ) {
			return null;
		}
	}

	function Player( root, cfg ) {
		var box = root.querySelector( '.lotp-anim' );
		if ( ! box || ! window.lottie ) {
			root.classList.remove( 'lotp-pending' );
			return null;
		}

		var anim      = null;
		var ready     = false;
		var progress  = 0;
		var raf       = 0;
		var timer     = 0;
		var tween     = null;
		var dead      = false;
		var inView    = false;
		var started   = false;
		var cleanups  = [];
		var total     = 0; // frames
		var fps       = 30;
		var from      = clamp( cfg.from, 0, 1 );
		var to        = clamp( cfg.to, 0, 1 );

		if ( from === to ) {
			to = Math.min( 1, from + 0.01 );
		}

		/* ---------- Core ---------- */

		// Progress 0..1 is "start of the range" .. "end of the range"
		// (or the other way round with "Play Backwards").
		function frameFor( p ) {
			var q = cfg.reverse ? 1 - p : p;
			return ( from + ( to - from ) * q ) * Math.max( 0, total - 1 );
		}

		function setProgress( p ) {
			p        = clamp( p, 0, 1 );
			progress = p;
			if ( ready ) {
				anim.goToAndStop( frameFor( p ), true );
			}
		}

		function showStill() {
			if ( ready ) {
				anim.goToAndStop( clamp( cfg.still, 0, 1 ) * Math.max( 0, total - 1 ), true );
			}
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

		// Seconds the whole range takes at speed 1.
		function rangeSeconds() {
			return Math.max( 0.05, ( Math.abs( to - from ) * Math.max( 1, total - 1 ) ) / fps );
		}

		// Move from the current progress to `target` at the animation's own
		// speed (linear: the easing is already inside the animation).
		function tweenTo( target, delay, done ) {
			stopMotion();

			var startP  = progress;
			var dur     = Math.max( 16, ( rangeSeconds() * 1000 * Math.abs( target - startP ) ) / ( cfg.speed || 1 ) );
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
				setProgress( startP + ( target - startP ) * t );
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
			if ( anim ) {
				try {
					anim.destroy();
				} catch ( e ) {}
				anim = null;
			}
		}

		function reveal() {
			root.classList.remove( 'lotp-pending' );
		}

		/* ---------- Triggers ---------- */

		function startScroll() {
			var target    = 0;
			var ticking   = false;
			var smoothing = false;

			function measure() {
				var r  = root.getBoundingClientRect();
				var vh = window.innerHeight || document.documentElement.clientHeight;
				var startY = ( vh * cfg.scrollStart ) / 100;
				var endY   = ( vh * cfg.scrollEnd ) / 100;
				// Distance from "top at the start line" to "bottom at the end line".
				var dist = Math.max( 1, startY - endY + r.height );
				return clamp( ( startY - r.top ) / dist, 0, 1 );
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
				if ( ! inView || ticking ) {
					return;
				}
				ticking = true;
				window.requestAnimationFrame( update );
			}

			// Start from the right state straight away, without easing in from 0.
			target = measure();
			setProgress( target );
			reveal();

			on( window, 'scroll', onScroll, { passive: true } );
			on( window, 'resize', function () {
				ticking = false;
				onScroll();
			} );

			// Wake up whenever it comes close to the screen (the scroll handler
			// does nothing while it is far away).
			if ( 'IntersectionObserver' in window ) {
				var io = new IntersectionObserver( function ( entries ) {
					entries.forEach( function ( entry ) {
						inView = entry.isIntersecting;
						if ( inView ) {
							onScroll();
						}
					} );
				}, { rootMargin: '150px 0px' } );
				io.observe( root );
				cleanups.push( function () {
					io.disconnect();
				} );
			} else {
				inView = true;
			}
		}

		function startHover() {
			var area = root;
			if ( 'container' === cfg.hoverArea ) {
				area = root.closest( '.e-con, .elementor-column, .elementor-section, .elementor-widget-wrap' ) || root;
				// The widget wrapper itself is not a useful "container".
				if ( area === root ) {
					area = root.parentElement || root;
				}
			}

			setProgress( 0 );
			reveal();

			function loopForward() {
				tweenTo( 1, 0, function () {
					setProgress( 0 );
					loopForward();
				} );
			}

			on( area, 'pointerenter', function ( e ) {
				if ( e.pointerType === 'touch' ) {
					return;
				}
				if ( 'restart' === cfg.hoverMode ) {
					stopMotion();
					setProgress( 0 );
					tweenTo( 1, 0 );
				} else if ( 'loop' === cfg.hoverMode ) {
					if ( progress >= 1 ) {
						setProgress( 0 );
					}
					loopForward();
				} else {
					// Finished last time: start over instead of sitting on the last frame.
					if ( 'play_pause' === cfg.hoverMode && progress >= 1 ) {
						setProgress( 0 );
					}
					tweenTo( 1, 0 );
				}
			} );

			on( area, 'pointerleave', function ( e ) {
				if ( e.pointerType === 'touch' ) {
					return;
				}
				if ( 'play_reverse' === cfg.hoverMode ) {
					tweenTo( 0, 0 );
				} else if ( 'play_pause' === cfg.hoverMode || 'loop' === cfg.hoverMode ) {
					stopMotion();
				}
				// "restart": let the animation finish by itself.
			} );
		}

		function playOnce() {
			function again() {
				if ( dead ) {
					return;
				}
				setProgress( 0 );
				tweenTo( 1, 0, cfg.loop ? again : null );
			}
			setProgress( 0 );
			tweenTo( 1, cfg.delay, cfg.loop ? again : null );
		}

		function startViewport() {
			setProgress( 0 );
			reveal();

			if ( ! ( 'IntersectionObserver' in window ) ) {
				playOnce();
				return;
			}

			var io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( dead ) {
						return;
					}
					if ( entry.isIntersecting ) {
						playOnce();
						if ( ! cfg.repeat && ! cfg.loop ) {
							io.disconnect();
						}
					} else if ( cfg.repeat || cfg.loop ) {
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
			reveal();
			playOnce();
		}

		/* ---------- Load the file, then start ---------- */

		function begin() {
			if ( dead || started ) {
				return;
			}
			started = true;

			var opts = {
				container: box,
				renderer: 'svg',
				loop: false,
				autoplay: false,
				rendererSettings: {
					preserveAspectRatio: cfg.fit || 'xMidYMid meet',
					progressiveLoad: false,
					hideOnTransparent: true
				}
			};

			var inline = readInlineData( root );
			if ( inline ) {
				opts.animationData = inline;
			} else if ( cfg.src ) {
				opts.path = cfg.src;
			} else {
				reveal();
				return;
			}

			try {
				anim = window.lottie.loadAnimation( opts );
			} catch ( e ) {
				reveal();
				return;
			}

			function onReady() {
				if ( dead || ready ) {
					return;
				}
				ready = true;
				total = anim.totalFrames || 0;
				fps   = anim.frameRate || 30;

				// Reserve the right shape if the file was loaded from a URL.
				if ( ! box.style.aspectRatio && anim.animationData && anim.animationData.w && anim.animationData.h ) {
					box.style.aspectRatio = anim.animationData.w + ' / ' + anim.animationData.h;
				}

				if ( reduceMotion() ) {
					showStill();
					reveal();
					return;
				}

				try {
					var trigger = cfg.trigger;

					// Touch screens have no hover, so play when it comes into view instead.
					if ( 'hover' === trigger && window.matchMedia && window.matchMedia( '(hover: none)' ).matches ) {
						trigger = 'viewport';
					}

					if ( 'hover' === trigger ) {
						startHover();
					} else if ( 'viewport' === trigger ) {
						startViewport();
					} else if ( 'load' === trigger ) {
						startLoad();
					} else {
						startScroll();
					}
				} catch ( e ) {
					// Never leave it blank if something goes wrong.
					showStill();
					reveal();
				}
			}

			anim.addEventListener( 'DOMLoaded', onReady );
			anim.addEventListener( 'data_failed', function () {
				reveal();
			} );
			anim.addEventListener( 'error', function () {
				reveal();
			} );
			// Inline data can be ready already.
			if ( anim.isLoaded ) {
				onReady();
			}
		}

		// Load the file only once the widget is near the screen.
		if ( 'IntersectionObserver' in window && ! root.closest( '.elementor-editor-active' ) ) {
			var loader = new IntersectionObserver( function ( entries ) {
				if ( entries.some( function ( e ) {
					return e.isIntersecting;
				} ) ) {
					loader.disconnect();
					begin();
				}
			}, { rootMargin: '300px 0px' } );
			loader.observe( root );
			cleanups.push( function () {
				loader.disconnect();
			} );
		} else {
			begin();
		}

		return destroy;
	}

	// lottie-web is not a script dependency of this file. It is fetched the first time a player
	// is close to the screen (URL from window.imagintVendors.lottie, printed by the plugin), so a
	// page that only has an animation far below the fold never downloads it. One request is
	// shared by every player on the page.
	var lottieLib = null;

	function loadLottieLib( url ) {
		if ( window.lottie ) {
			return Promise.resolve();
		}
		if ( ! lottieLib ) {
			lottieLib = new Promise( function ( resolve, reject ) {
				var s = document.createElement( 'script' );
				s.src   = url;
				s.async = true;
				s.onload = function () {
					window.lottie ? resolve() : reject( new Error( 'lottie-web missing after load' ) );
				};
				s.onerror = function () {
					lottieLib = null;
					if ( s.parentNode ) {
						s.parentNode.removeChild( s );
					}
					reject( new Error( 'lottie-web failed to load' ) );
				};
				document.head.appendChild( s );
			} );
		}
		return lottieLib;
	}

	/**
	 * Run the player once lottie-web is available. Loads it when the player is within a
	 * screen of the viewport (immediately inside the Elementor editor). If the library
	 * cannot be loaded, run() is still called: Player() reveals the box and gives up quietly.
	 */
	function whenLottie( root, run ) {
		var url = window.imagintVendors && window.imagintVendors.lottie;
		if ( window.lottie || ! url ) {
			run();
			return;
		}

		var cancelled = false;
		var io        = null;
		var editing   = window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode();

		function go() {
			if ( io ) {
				io.disconnect();
				io = null;
			}
			loadLottieLib( url ).then(
				function () { if ( ! cancelled ) { run(); } },
				function () { if ( ! cancelled ) { run(); } }
			);
		}

		root._lotpCancel = function () {
			cancelled = true;
			if ( io ) {
				io.disconnect();
				io = null;
			}
		};

		if ( editing || ! ( 'IntersectionObserver' in window ) ) {
			go();
			return;
		}

		io = new IntersectionObserver( function ( entries ) {
			for ( var i = 0; i < entries.length; i++ ) {
				if ( entries[ i ].isIntersecting ) {
					go();
					return;
				}
			}
		}, { rootMargin: '400px 0px' } );
		io.observe( root );
	}

	function init( root ) {
		if ( root._lotpDestroy ) {
			root._lotpDestroy();
			root._lotpDestroy = null;
		}
		if ( root._lotpCancel ) {
			root._lotpCancel();
			root._lotpCancel = null;
		}

		whenLottie( root, function () {
			var destroy = Player( root, readConfig( root ) );
			if ( destroy ) {
				root._lotpDestroy = destroy;
			}
		} );
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/lottie_player.default', function ( $scope ) {
			var root = $scope[ 0 ].querySelector( '.lotp-root' );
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
