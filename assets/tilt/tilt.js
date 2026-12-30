/**
 * Imagint 3D Tilt Hover: elements with data-imagint-tilt tip toward the mouse, and,
 * with data-imagint-tilt-gyro="yes", follow the motion sensor on phones.
 * The tilt is put in front of the element's own transform and removed on rest.
 */
(function () {
	'use strict';

	if (!window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		return;
	}
	var mouse = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
	var touch = !mouse && window.matchMedia('(pointer: coarse)').matches;
	if (!mouse && !(touch && window.DeviceOrientationEvent)) {
		return;
	}

	function num(el, name) {
		return parseFloat(el.getAttribute('data-imagint-tilt-' + name)) || 0;
	}

	function start(el) {
		var style = window.getComputedStyle(el);
		var rect = el.getBoundingClientRect();
		var state = {
			// Measured flat, so the tilt itself never moves the hit area.
			left: rect.left + window.pageXOffset,
			top: rect.top + window.pageYOffset,
			width: rect.width || 1,
			height: rect.height || 1,
			base: style.transform === 'none' ? '' : ' ' + style.transform,
			old: { transform: el.style.transform, transition: el.style.transition, position: el.style.position, transformStyle: el.style.transformStyle },
			x: 0, y: 0, on: 0, tx: 0, ty: 0, target: 1, raf: 0, layers: [], glare: null
		};
		el.style.transition = 'background .3s, border-color .3s, box-shadow .3s, opacity .3s';

		var depth = num(el, 'depth');
		if (depth) {
			el.style.transformStyle = 'preserve-3d';
			Array.prototype.forEach.call(el.children, function (child) {
				if (!child.classList.contains('imagint-tilt-glare')) {
					state.layers.push({ node: child, old: child.style.transform, depth: depth });
				}
			});
		}

		if (el.getAttribute('data-imagint-tilt-glare') === 'yes') {
			if (style.position === 'static') {
				el.style.position = 'relative';
			}
			var glare = document.createElement('span');
			glare.className = 'imagint-tilt-glare';
			glare.setAttribute('aria-hidden', 'true');
			glare.style.cssText = 'position:absolute;inset:0;pointer-events:none;z-index:9;border-radius:inherit;opacity:0;margin:0;';
			el.appendChild(glare);
			state.glare = glare;
		}
		el.__imagintTilt = state;
		return state;
	}

	function stop(el, state) {
		el.style.transform = state.old.transform;
		el.style.transition = state.old.transition;
		el.style.position = state.old.position;
		el.style.transformStyle = state.old.transformStyle;
		state.layers.forEach(function (layer) {
			layer.node.style.transform = layer.old;
		});
		if (state.glare) {
			state.glare.remove();
		}
		delete el.__imagintTilt;
	}

	function frame(el) {
		var s = el.__imagintTilt;
		if (!s) {
			return;
		}
		// Smoothness 1 (snappy) to 10 (floaty).
		var ease = 0.32 - (num(el, 'speed') - 1) * 0.03;
		s.x += (s.tx - s.x) * ease;
		s.y += (s.ty - s.y) * ease;
		s.on += (s.target - s.on) * ease;

		var settled = Math.abs(s.tx - s.x) < 0.002 && Math.abs(s.ty - s.y) < 0.002 && Math.abs(s.target - s.on) < 0.002;
		if (settled && s.target === 0) {
			stop(el, s);
			return;
		}

		var max = num(el, 'max') * (el.getAttribute('data-imagint-tilt-reverse') === 'yes' ? -1 : 1);
		// No zoom with the gyroscope: it would leave every card on screen enlarged.
		var scale = s.gyro ? 1 : 1 + (num(el, 'scale') / 100 - 1) * s.on;
		el.style.transform = 'perspective(' + num(el, 'perspective') + 'px) rotateX(' + (s.y * max * 2).toFixed(2) + 'deg) rotateY(' + (-s.x * max * 2).toFixed(2) + 'deg) scale(' + scale.toFixed(4) + ')' + s.base;
		s.layers.forEach(function (layer) {
			layer.node.style.transform = 'translateZ(' + (layer.depth * s.on).toFixed(1) + 'px)';
		});
		if (s.glare) {
			s.glare.style.opacity = (s.on * num(el, 'glare-opacity') / 100).toFixed(3);
			s.glare.style.background = 'radial-gradient(circle at ' + ((s.x + 0.5) * 100).toFixed(1) + '% ' + ((s.y + 0.5) * 100).toFixed(1) + '%, #fff, rgba(255,255,255,0) 70%)';
		}
		s.raf = settled ? 0 : window.requestAnimationFrame(function () { frame(el); });
	}

	function wake(el) {
		var s = el.__imagintTilt;
		if (s && !s.raf) {
			s.raf = window.requestAnimationFrame(function () {
				s.raf = 0;
				frame(el);
			});
		}
	}

	function clamp(v) {
		return Math.max(-0.5, Math.min(0.5, v));
	}

	if (mouse) {
		// Delegated, so popups and AJAX-loaded cards work without re-scanning.
		document.addEventListener('pointermove', function (e) {
			if (e.pointerType === 'touch' || document.body.classList.contains('elementor-editor-active')) {
				return;
			}
			var el = e.target.closest && e.target.closest('[data-imagint-tilt]');
			if (!el) {
				return;
			}
			var s = el.__imagintTilt || start(el);
			s.target = 1;
			s.tx = clamp((e.pageX - s.left) / s.width - 0.5);
			s.ty = clamp((e.pageY - s.top) / s.height - 0.5);
			wake(el);
		}, { passive: true });

		document.addEventListener('pointerout', function (e) {
			var el = e.target.closest && e.target.closest('[data-imagint-tilt]');
			// Nested tilt elements: leave every one the pointer is no longer inside.
			while (el) {
				if (el.__imagintTilt && !el.contains(e.relatedTarget)) {
					el.__imagintTilt.target = 0;
					el.__imagintTilt.tx = 0;
					el.__imagintTilt.ty = 0;
					wake(el);
				}
				el = el.parentElement && el.parentElement.closest('[data-imagint-tilt]');
			}
		});
		return;
	}

	// ---- Gyroscope (phones and tablets) -------------------------------------------------

	var GYRO = '[data-imagint-tilt-gyro="yes"]';
	var RANGE = 40; // Degrees of phone movement from one edge of the effect to the other.
	var STORE = 'imagint-tilt-motion';
	var zero = null; // The way the phone is being held: the flat position of the effect.
	var reading = null;
	var queued = false;

	function screenAngle() {
		var o = window.screen && window.screen.orientation;
		var a = o && typeof o.angle === 'number' ? o.angle : window.orientation || 0;
		return (a + 360) % 360;
	}

	// Left/right and front/back as the visitor sees the screen, in any rotation.
	function axes(e) {
		var angle = screenAngle();
		if (angle === 90) {
			return { x: e.beta, y: -e.gamma };
		}
		if (angle === 270) {
			return { x: -e.beta, y: e.gamma };
		}
		if (angle === 180) {
			return { x: -e.gamma, y: -e.beta };
		}
		return { x: e.gamma, y: e.beta };
	}

	function apply() {
		queued = false;
		if (!reading || document.body.classList.contains('elementor-editor-active')) {
			return;
		}
		var now = reading;
		// A sudden big jump is the sensor wrapping around or the phone being turned over.
		if (!zero || Math.abs(now.x - zero.x) > 90 || Math.abs(now.y - zero.y) > 90) {
			zero = { x: now.x, y: now.y };
		}
		// Drift toward how the phone is held now, so a new grip becomes the new flat.
		zero.x += (now.x - zero.x) * 0.01;
		zero.y += (now.y - zero.y) * 0.01;
		var tx = clamp((now.x - zero.x) / RANGE);
		var ty = clamp((now.y - zero.y) / RANGE);

		Array.prototype.forEach.call(document.querySelectorAll(GYRO), function (el) {
			var r = el.getBoundingClientRect();
			var seen = r.bottom > 0 && r.top < window.innerHeight && r.width > 0;
			var s = el.__imagintTilt;
			if (!seen && !s) {
				return;
			}
			s = s || start(el);
			s.gyro = true;
			s.target = seen ? 1 : 0;
			s.tx = seen ? tx : 0;
			s.ty = seen ? ty : 0;
			wake(el);
		});
	}

	function onOrientation(e) {
		if (e.beta === null || e.gamma === null || e.beta === undefined || e.gamma === undefined) {
			return;
		}
		reading = axes(e);
		if (!queued) {
			queued = true;
			window.requestAnimationFrame(apply);
		}
	}

	function listen() {
		window.addEventListener('deviceorientation', onOrientation, { passive: true });
	}

	function remember(value) {
		try {
			window.sessionStorage.setItem(STORE, value);
		} catch (e) {}
	}

	function recall() {
		try {
			return window.sessionStorage.getItem(STORE);
		} catch (e) {
			return null;
		}
	}

	// iOS only hands out motion data after requestPermission() is called from a tap.
	function ask() {
		return window.DeviceOrientationEvent.requestPermission().then(function (result) {
			remember(result);
			if (result === 'granted') {
				listen();
			}
		}).catch(function () {});
	}

	function button(text) {
		var box = document.createElement('div');
		box.className = 'imagint-tilt-prompt';
		box.style.cssText = 'position:fixed;left:50%;transform:translateX(-50%);bottom:calc(16px + env(safe-area-inset-bottom, 0px));z-index:99999;display:flex;align-items:center;background:#111827;color:#fff;border-radius:999px;box-shadow:0 6px 20px rgba(0,0,0,.25);white-space:nowrap;';
		var yes = document.createElement('button');
		yes.type = 'button';
		yes.textContent = text;
		var no = document.createElement('button');
		no.type = 'button';
		no.textContent = '\u00d7';
		no.setAttribute('aria-label', 'Close');
		[yes, no].forEach(function (b) {
			b.style.cssText = 'background:none;border:0;color:inherit;font:inherit;font-size:14px;line-height:1;padding:14px 16px;margin:0;cursor:pointer;';
			box.appendChild(b);
		});
		yes.addEventListener('click', function () {
			ask();
			box.remove();
		});
		no.addEventListener('click', function () {
			remember('dismissed');
			box.remove();
		});
		document.body.appendChild(box);
	}

	function gyro() {
		var first = document.querySelector(GYRO);
		if (!first || document.body.classList.contains('elementor-editor-active')) {
			return;
		}
		if (typeof window.DeviceOrientationEvent.requestPermission !== 'function') {
			listen(); // Android and others: no permission step.
			return;
		}
		var before = recall();
		if (before === 'granted') {
			// Already allowed on an earlier page: the next tap switches it on without a dialog.
			document.addEventListener('click', ask, { once: true });
		} else if (!before) {
			button(first.getAttribute('data-imagint-tilt-gyro-label') || 'Enable motion effect');
		}
	}

	window.addEventListener('orientationchange', function () {
		zero = null;
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', gyro);
	} else {
		gyro();
	}
})();
