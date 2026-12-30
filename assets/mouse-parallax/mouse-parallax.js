/**
 * Imagint Mouse Parallax: the direct children of [data-imagint-mp] move by
 * different amounts with the mouse. Uses the CSS `translate` property, so an
 * element's own transform (rotate, scale, entrance animation) is left alone.
 */
(function () {
	'use strict';

	if (!window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
		!window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
		return;
	}

	var mouse = null;
	var raf = 0;
	var active = [];

	function layersOf(root) {
		var box = root;
		// Boxed containers wrap their content in .e-con-inner.
		for (var i = 0; i < root.children.length; i++) {
			if (root.children[i].classList.contains('e-con-inner')) {
				box = root.children[i];
				break;
			}
		}
		return Array.prototype.filter.call(box.children, function (el) {
			return el.classList.contains('elementor-element');
		});
	}

	function depthOf(el, index, count) {
		var own = parseFloat(el.getAttribute('data-imagint-mp-depth'));
		// Automatic: from 2 (first layer) up to 10 (last layer).
		return isNaN(own) ? (count > 1 ? 2 + 8 * index / (count - 1) : 6) : own;
	}

	function state(root) {
		if (!root.__imagintMp) {
			root.__imagintMp = { x: 0, y: 0, layers: [] };
		}
		return root.__imagintMp;
	}

	function target(root) {
		var none = { x: 0, y: 0 };
		if (!mouse) {
			return none;
		}
		var rect;
		if (root.getAttribute('data-imagint-mp-area') === 'window') {
			rect = { left: 0, top: 0, width: window.innerWidth, height: window.innerHeight };
		} else {
			rect = root.getBoundingClientRect();
			if (mouse.x < rect.left || mouse.x > rect.left + rect.width || mouse.y < rect.top || mouse.y > rect.top + rect.height) {
				return none;
			}
		}
		var axis = root.getAttribute('data-imagint-mp-axis');
		return {
			x: axis === 'y' || !rect.width ? 0 : (mouse.x - rect.left) / rect.width * 2 - 1,
			y: axis === 'x' || !rect.height ? 0 : (mouse.y - rect.top) / rect.height * 2 - 1
		};
	}

	function apply(root, s) {
		var strength = parseFloat(root.getAttribute('data-imagint-mp')) || 30;
		var layers = layersOf(root);
		layers.forEach(function (el, i) {
			// Leave a layer alone while Stagger Children has not revealed it yet.
			if (el.classList.contains('isg-c') && !el.classList.contains('isg-in')) {
				return;
			}
			if (el.__imagintMpBase === undefined) {
				var base = window.getComputedStyle(el).translate;
				el.__imagintMpBase = base && base !== 'none' ? base.split(' ') : null;
				s.layers.push(el);
			}
			var move = depthOf(el, i, layers.length) / 10 * strength;
			var x = (s.x * move).toFixed(2) + 'px';
			var y = (s.y * move).toFixed(2) + 'px';
			var own = el.__imagintMpBase;
			if (own) {
				x = 'calc(' + own[0] + ' + ' + x + ')';
				y = 'calc(' + (own[1] || '0px') + ' + ' + y + ')';
			}
			el.style.translate = x + ' ' + y;
		});
	}

	function rest(s) {
		s.layers.forEach(function (el) {
			el.style.translate = '';
			delete el.__imagintMpBase;
		});
		s.layers = [];
	}

	function frame() {
		var moving = false;
		active.forEach(function (root) {
			var s = state(root);
			var t = target(root);
			// Smoothness 1 (snappy) to 10 (floaty).
			var ease = 0.2 - ((parseFloat(root.getAttribute('data-imagint-mp-speed')) || 5) - 1) * 0.019;
			s.x += (t.x - s.x) * ease;
			s.y += (t.y - s.y) * ease;
			var settled = Math.abs(t.x - s.x) < 0.002 && Math.abs(t.y - s.y) < 0.002;
			if (settled) {
				s.x = t.x;
				s.y = t.y;
				if (!t.x && !t.y) {
					rest(s);
					return;
				}
			} else {
				moving = true;
			}
			apply(root, s);
		});
		raf = moving ? window.requestAnimationFrame(frame) : 0;
	}

	function wake() {
		// Looked up each time, so popups and AJAX content work too.
		active = Array.prototype.slice.call(document.querySelectorAll('[data-imagint-mp]'));
		if (!raf && active.length) {
			raf = window.requestAnimationFrame(frame);
		}
	}

	document.addEventListener('pointermove', function (e) {
		if (e.pointerType === 'touch') {
			return;
		}
		mouse = { x: e.clientX, y: e.clientY };
		wake();
	}, { passive: true });

	document.documentElement.addEventListener('mouseleave', function () {
		mouse = null;
		wake();
	});

	window.addEventListener('scroll', function () {
		if (mouse) {
			wake();
		}
	}, { passive: true });
})();
