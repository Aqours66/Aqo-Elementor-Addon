/**
 * Image Trail / Cursor Follower
 *
 * Runs through Elementor's element_ready hook so it also works in the
 * editor (the widget markup is re-rendered on every control change).
 * No libraries: the trail uses the Web Animations API, the follower uses
 * requestAnimationFrame.
 *
 * Both effects only react to mouse and pen. Touch gets a tap spawn in Trail
 * mode and a plain list in Follow mode.
 *
 * Every instance keeps a destroy() on the root element. A new init (editor
 * re-render) calls the old one first, and every event handler also destroys
 * itself if its widget has been removed from the page.
 */
( function ( $ ) {
	'use strict';

	var reduceMotion = function () {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	};

	function clamp( v, min, max ) {
		return Math.max( min, Math.min( max, v ) );
	}

	function readConfig( root ) {
		try {
			return JSON.parse( root.getAttribute( 'data-config' ) || '{}' );
		} catch ( e ) {
			return {};
		}
	}

	/* ------------------------------------------------------------------
	 * Trail
	 * ---------------------------------------------------------------- */
	function Trail( root, cfg ) {
		var urls = ( cfg.images || [] ).filter( Boolean );
		if ( ! urls.length ) {
			return null;
		}

		var area = root;
		if ( 'parent' === cfg.area ) {
			area = root.closest( '.e-con, .elementor-section' ) || root;
		}

		// Make sure the layer can be positioned against the area.
		var madeRelative = false;
		if ( area !== root && 'static' === window.getComputedStyle( area ).position ) {
			area.style.position = 'relative';
			madeRelative = true;
		}

		var layer = document.createElement( 'div' );
		layer.className = 'imt-layer';
		layer.setAttribute( 'aria-hidden', 'true' );
		area.appendChild( layer );

		// Warm the cache so the first images do not pop in blank.
		urls.forEach( function ( url ) {
			var img = new Image();
			img.src = url;
		} );

		var distance = Math.max( 10, cfg.distance || 100 );
		var lifetime = Math.max( 300, cfg.lifetime || 1400 );
		var maxItems = Math.max( 2, cfg.max || 10 );
		var items    = [];
		var index    = 0;
		var zTop     = 1;
		var lastX    = null;
		var lastY    = null;
		var dead     = false;

		function nextUrl() {
			if ( 'random' === cfg.order ) {
				return urls[ Math.floor( Math.random() * urls.length ) ];
			}
			var url = urls[ index % urls.length ];
			index++;
			return url;
		}

		function keyframes( rot, tx, ty, inT, outT ) {
			var reduced = reduceMotion();
			var kind    = reduced ? 'fade' : cfg.in;
			var shrink  = ! reduced && 'shrink' === cfg.exit;

			function pose( o, scale, slide ) {
				return 'translate(' + ( tx * o ).toFixed( 1 ) + 'px,' + ( ty * o + slide ).toFixed( 1 ) + 'px) rotate(' + rot.toFixed( 1 ) + 'deg) scale(' + scale + ')';
			}

			var startScale = 'scale' === kind ? 0.4 : 1;
			var startSlide = 'slide' === kind ? 36 : 0;

			var frames = [
				{ offset: 0, opacity: 0, transform: pose( 0, startScale, startSlide ), easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
				{ offset: inT, opacity: 1, transform: pose( inT, 1, 0 ), easing: 'linear' },
				{ offset: outT, opacity: 1, transform: pose( outT, 1, 0 ), easing: 'ease-in' },
				{ offset: 1, opacity: 0, transform: pose( 1, shrink ? 0.5 : 1, 0 ) }
			];

			if ( 'reveal' === kind ) {
				frames[ 0 ].clipPath = 'inset(100% 0 0 0)';
				frames[ 1 ].clipPath = 'inset(0 0 0 0)';
				frames[ 2 ].clipPath = 'inset(0 0 0 0)';
				frames[ 3 ].clipPath = 'inset(0 0 100% 0)';
			}
			return frames;
		}

		function remove( item ) {
			var i = items.indexOf( item );
			if ( i > -1 ) {
				items.splice( i, 1 );
			}
			if ( item.parentNode ) {
				item.parentNode.removeChild( item );
			}
		}

		function spawn( x, y, dx, dy ) {
			var item = document.createElement( 'div' );
			item.className = 'imt-item';
			item.style.left   = x + 'px';
			item.style.top    = y + 'px';
			item.style.zIndex = ++zTop;

			var img = document.createElement( 'img' );
			img.className = 'imt-pic';
			img.alt       = '';
			img.decoding  = 'async';
			img.draggable = false;
			img.src       = nextUrl();
			item.appendChild( img );
			layer.appendChild( item );
			items.push( item );

			// Too many on screen: jump the oldest straight to its exit.
			while ( items.length > maxItems ) {
				var oldest = items.shift();
				if ( oldest._anim ) {
					var exitStart = oldest._exitStart || 0;
					if ( oldest._anim.currentTime < exitStart ) {
						oldest._anim.currentTime = exitStart;
					}
				} else {
					remove( oldest );
				}
			}

			if ( ! item.animate ) {
				window.setTimeout( function () {
					remove( item );
				}, lifetime );
				return;
			}

			var reduced = reduceMotion();
			var rot     = reduced ? 0 : ( Math.random() * 2 - 1 ) * ( cfg.rotation || 0 );
			var len     = Math.sqrt( dx * dx + dy * dy ) || 1;
			var drift   = reduced ? 0 : ( cfg.drift || 0 );
			var inDur   = Math.min( 380, lifetime * 0.3 );
			var outDur  = Math.min( 520, lifetime * 0.4 );

			var anim = item.animate(
				keyframes( rot, ( dx / len ) * drift, ( dy / len ) * drift, inDur / lifetime, 1 - outDur / lifetime ),
				{ duration: lifetime, fill: 'forwards' }
			);
			item._anim      = anim;
			item._exitStart = lifetime - outDur;
			anim.onfinish   = function () {
				remove( item );
			};
		}

		function inside( e ) {
			var r = area.getBoundingClientRect();
			return e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
		}

		function onMove( e ) {
			if ( ! root.isConnected ) {
				destroy();
				return;
			}
			if ( 'touch' === e.pointerType || ! inside( e ) ) {
				return;
			}
			var r = layer.getBoundingClientRect();
			var x = e.clientX - r.left;
			var y = e.clientY - r.top;

			if ( null === lastX ) {
				lastX = x;
				lastY = y;
				return;
			}

			var dx = x - lastX;
			var dy = y - lastY;
			if ( Math.sqrt( dx * dx + dy * dy ) >= distance ) {
				spawn( x, y, dx, dy );
				lastX = x;
				lastY = y;
			}
		}

		function onLeave() {
			lastX = null;
			lastY = null;
		}

		function onDown( e ) {
			if ( 'touch' !== e.pointerType || ! cfg.tap || ! inside( e ) ) {
				return;
			}
			var r = layer.getBoundingClientRect();
			spawn( e.clientX - r.left, e.clientY - r.top, 0, -1 );
		}

		// Listening on the area keeps working even if the layer is behind text.
		area.addEventListener( 'pointermove', onMove );
		area.addEventListener( 'pointerleave', onLeave );
		area.addEventListener( 'pointerdown', onDown );

		function destroy() {
			if ( dead ) {
				return;
			}
			dead = true;
			area.removeEventListener( 'pointermove', onMove );
			area.removeEventListener( 'pointerleave', onLeave );
			area.removeEventListener( 'pointerdown', onDown );
			if ( layer.parentNode ) {
				layer.parentNode.removeChild( layer );
			}
			if ( madeRelative ) {
				area.style.position = '';
			}
		}

		return destroy;
	}

	/* ------------------------------------------------------------------
	 * Follow
	 * ---------------------------------------------------------------- */
	function Follow( root, cfg ) {
		var list     = root.querySelector( '.imt-list' );
		var follower = root.querySelector( '.imt-follower' );
		if ( ! list || ! follower ) {
			return null;
		}

		var inner = follower.querySelector( '.imt-follower-inner' );
		var pics  = follower.querySelectorAll( '.imt-pic' );
		var rows  = list.querySelectorAll( '.imt-row' );

		// 0..100 slider -> lerp factor: 0 = instant, 100 = very slow.
		var smooth  = clamp( ( cfg.smooth === undefined ? 80 : cfg.smooth ), 0, 100 );
		var ease    = 1 - smooth / 100 * 0.93; // 1 ... 0.07
		var tilt    = cfg.tilt || 0;
		var offX    = cfg.offsetX || 0;
		var offY    = cfg.offsetY || 0;

		var tx = 0, ty = 0, cx = 0, cy = 0, rot = 0;
		var active = false;
		var raf    = 0;
		var dead   = false;

		function showPic( i ) {
			for ( var p = 0; p < pics.length; p++ ) {
				pics[ p ].classList.toggle( 'is-current', String( i ) === pics[ p ].getAttribute( 'data-index' ) );
			}
		}

		function place() {
			follower.style.transform = 'translate3d(' + cx.toFixed( 1 ) + 'px,' + cy.toFixed( 1 ) + 'px,0) translate(-50%,-50%)';
			inner.style.transform    = 'rotate(' + rot.toFixed( 2 ) + 'deg)';
		}

		function tick() {
			raf = 0;
			if ( dead ) {
				return;
			}
			if ( ! root.isConnected ) {
				destroy();
				return;
			}

			var lagX = tx - cx;
			cx += lagX * ease;
			cy += ( ty - cy ) * ease;

			var wanted = reduceMotion() || ! active ? 0 : clamp( lagX * tilt * 0.02, -tilt, tilt );
			rot += ( wanted - rot ) * 0.2;
			place();

			if ( active || Math.abs( tx - cx ) > 0.1 || Math.abs( ty - cy ) > 0.1 || Math.abs( rot ) > 0.05 ) {
				raf = window.requestAnimationFrame( tick );
			}
		}

		function start() {
			if ( ! raf ) {
				raf = window.requestAnimationFrame( tick );
			}
		}

		function setTarget( clientX, clientY ) {
			var r = root.getBoundingClientRect();
			tx = clientX - r.left + offX;
			ty = clientY - r.top + offY;
		}

		function activate( i, snap ) {
			showPic( i );
			if ( ! active && snap ) {
				cx = tx;
				cy = ty;
				rot = 0;
				place();
			}
			active = true;
			follower.classList.add( 'is-active' );
			start();
		}

		function deactivate() {
			active = false;
			follower.classList.remove( 'is-active' );
			start();
		}

		var cleanups = [];
		function on( el, type, fn ) {
			el.addEventListener( type, fn );
			cleanups.push( function () {
				el.removeEventListener( type, fn );
			} );
		}

		Array.prototype.forEach.call( rows, function ( row ) {
			var i = row.getAttribute( 'data-index' );

			on( row, 'pointerenter', function ( e ) {
				if ( 'touch' === e.pointerType ) {
					return;
				}
				setTarget( e.clientX, e.clientY );
				activate( i, true );
			} );

			on( row, 'pointermove', function ( e ) {
				if ( 'touch' === e.pointerType ) {
					return;
				}
				setTarget( e.clientX, e.clientY );
				start();
			} );

			// Keyboard: show the image beside the focused row.
			on( row, 'focusin', function () {
				var rr = row.getBoundingClientRect();
				var rt = root.getBoundingClientRect();
				tx = rr.left - rt.left + rr.width * 0.7 + offX;
				ty = rr.top - rt.top + rr.height / 2 + offY;
				activate( i, true );
			} );

			on( row, 'focusout', function () {
				deactivate();
			} );
		} );

		on( list, 'pointerleave', deactivate );

		function destroy() {
			if ( dead ) {
				return;
			}
			dead = true;
			if ( raf ) {
				window.cancelAnimationFrame( raf );
			}
			cleanups.forEach( function ( fn ) {
				fn();
			} );
		}

		return destroy;
	}

	/* ------------------------------------------------------------------ */

	function init( root ) {
		if ( root._imtDestroy ) {
			root._imtDestroy();
			root._imtDestroy = null;
		}

		var cfg = readConfig( root );
		var destroy = 'follow' === cfg.mode ? Follow( root, cfg ) : Trail( root, cfg );
		if ( destroy ) {
			root._imtDestroy = destroy;
		}
	}

	function register() {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/image_trail.default', function ( $scope ) {
			var root = $scope[ 0 ].querySelector( '.imt-root' );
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
