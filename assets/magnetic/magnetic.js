/**
 * Imagint Magnetic Hover.
 *
 * Every element with data-imagint-mag leans toward the mouse pointer while the pointer is
 * inside its "reach" zone (the element's box plus data-imagint-mag-reach pixels all round),
 * and settles back when the pointer leaves. Settings are data attributes:
 *   data-imagint-mag-strength  percent of the distance to the pointer that is followed (5-100)
 *   data-imagint-mag-max       furthest movement in px
 *   data-imagint-mag-reach     extra reach around the box in px
 *   data-imagint-mag-smooth    1 (snappy) to 10 (floaty)
 *   data-imagint-mag-inner     "yes": the content inside moves 40% further than the box
 *
 * Movement uses the CSS "translate" property, so it never replaces a transform from another
 * effect. Only runs for a mouse (hover + fine pointer), not for reduced motion, not in the editor.
 */
(function () {
	'use strict';

	if (!window.matchMedia || !window.CSS || !CSS.supports || !CSS.supports('translate', '1px 1px')) {
		return;
	}
	if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		return;
	}
	if (document.body && document.body.classList.contains('elementor-editor-active')) {
		return;
	}

	var items = [];
	var known = typeof WeakSet === 'function' ? new WeakSet() : null;
	var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
		entries.forEach(function (en) {
			var it = en.target.__imagintMag;
			if (it) {
				it.visible = en.isIntersecting;
				if (!it.visible && (it.x !== 0 || it.y !== 0)) {
					reset(it);
				}
			}
		});
	}, { rootMargin: '300px' }) : null;

	var px = -9999;
	var py = -9999;
	var pointerIn = false;
	var running = false;
	var dirty = false; // The pointer moved (or the page scrolled) since the last frame.

	function num(el, name, fallback) {
		var v = parseFloat(el.getAttribute('data-imagint-mag-' + name));
		return isNaN(v) ? fallback : v;
	}

	function register(el) {
		if (known ? known.has(el) : el.__imagintMag) {
			return;
		}
		var inner = null;
		if (el.getAttribute('data-imagint-mag-inner') === 'yes') {
			// Direct children only (a widget's container, or a container's inner box).
			for (var c = 0; c < el.children.length; c++) {
				if (el.children[c].classList.contains('elementor-widget-container') || el.children[c].classList.contains('e-con-inner')) {
					inner = el.children[c];
					break;
				}
			}
		}
		var it = {
			el: el,
			inner: inner,
			strength: num(el, 'strength', 35) / 100,
			max: num(el, 'max', 40),
			reach: num(el, 'reach', 80),
			// Smoothness 1..10 becomes an easing factor per frame, 0.32 (snappy) .. 0.05 (floaty).
			ease: 0.32 - (Math.max(1, Math.min(10, num(el, 'smooth', 5))) - 1) * 0.03,
			x: 0,
			y: 0,
			visible: !io
		};
		el.__imagintMag = it;
		if (known) {
			known.add(el);
		}
		items.push(it);
		if (io) {
			io.observe(el);
		}
	}

	function scan() {
		var list = document.querySelectorAll('[data-imagint-mag]');
		for (var i = 0; i < list.length; i++) {
			register(list[i]);
		}
	}

	function apply(it) {
		var v = it.x.toFixed(2) + 'px ' + it.y.toFixed(2) + 'px';
		it.el.style.translate = v;
		if (it.inner) {
			it.inner.style.translate = (it.x * 0.4).toFixed(2) + 'px ' + (it.y * 0.4).toFixed(2) + 'px';
		}
	}

	// Back to rest: forget the movement and remove the inline translate completely.
	function reset(it) {
		it.x = 0;
		it.y = 0;
		it.el.style.translate = '';
		if (it.inner) {
			it.inner.style.translate = '';
		}
	}

	function clamp(v, lim) {
		return v > lim ? lim : (v < -lim ? -lim : v);
	}

	function frame() {
		var busy = false;
		dirty = false;

		for (var i = 0; i < items.length; i++) {
			var it = items[i];
			if (!it.visible) {
				continue;
			}
			if (!it.el.isConnected) {
				continue;
			}

			var tx = 0;
			var ty = 0;

			if (pointerIn) {
				var r = it.el.getBoundingClientRect();
				// The box without the movement we added ourselves, so the maths stays stable.
				var cx = r.left + r.width / 2 - it.x;
				var cy = r.top + r.height / 2 - it.y;
				var dx = px - cx;
				var dy = py - cy;
				if (Math.abs(dx) <= r.width / 2 + it.reach && Math.abs(dy) <= r.height / 2 + it.reach) {
					tx = clamp(dx * it.strength, it.max);
					ty = clamp(dy * it.strength, it.max);
				}
			}

			var nx = it.x + (tx - it.x) * it.ease;
			var ny = it.y + (ty - it.y) * it.ease;

			if (Math.abs(tx - nx) < 0.05 && Math.abs(ty - ny) < 0.05) {
				nx = tx;
				ny = ty;
			} else {
				busy = true;
			}

			if (nx !== it.x || ny !== it.y) {
				it.x = nx;
				it.y = ny;
				if (nx === 0 && ny === 0) {
					reset(it);
				} else {
					apply(it);
				}
			}
		}

		// Keep going while something is still easing, or the pointer moved during this frame.
		if (busy || dirty) {
			window.requestAnimationFrame(frame);
		} else {
			running = false;
		}
	}

	function wake() {
		dirty = true;
		if (!running) {
			running = true;
			window.requestAnimationFrame(frame);
		}
	}

	document.addEventListener('pointermove', function (e) {
		if (e.pointerType && e.pointerType !== 'mouse' && e.pointerType !== 'pen') {
			return;
		}
		px = e.clientX;
		py = e.clientY;
		pointerIn = true;
		wake();
	}, { passive: true });

	document.documentElement.addEventListener('mouseleave', function () {
		pointerIn = false;
		wake();
	});

	// Scrolling moves elements under a still pointer.
	window.addEventListener('scroll', function () {
		if (pointerIn) {
			wake();
		}
	}, { passive: true });

	// Elements added later (AJAX grids, popups).
	if (window.MutationObserver) {
		var timer = 0;
		new MutationObserver(function () {
			window.clearTimeout(timer);
			timer = window.setTimeout(scan, 150);
		}).observe(document.documentElement, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', scan);
	} else {
		scan();
	}
})();
