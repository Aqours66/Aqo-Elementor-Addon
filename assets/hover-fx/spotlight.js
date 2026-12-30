/**
 * Imagint Hover Effects: Spotlight. A soft light follows the mouse inside any
 * element with the class imagint-hfx-spot-yes. The light is its own layer, so it
 * works together with Shine, gradient borders and background overlays.
 */
(function () {
	'use strict';

	var SELECTOR = '.imagint-hfx-spot-yes';
	var lit = [];
	var mouse = null;
	var raf = 0;

	function lightOf(el) {
		for (var i = 0; i < el.children.length; i++) {
			if (el.children[i].classList.contains('imagint-spot')) {
				return el.children[i];
			}
		}
		var light = document.createElement('span');
		light.className = 'imagint-spot';
		light.setAttribute('aria-hidden', 'true');
		if (window.getComputedStyle(el).position === 'static') {
			el.style.position = 'relative';
		}
		el.appendChild(light);
		return light;
	}

	function update() {
		raf = 0;
		var next = [];
		var node = mouse ? document.elementFromPoint(mouse.x, mouse.y) : null;
		// Every spotlight element under the pointer, so nested cards both light up.
		for (var el = node && node.closest(SELECTOR); el; el = el.parentElement && el.parentElement.closest(SELECTOR)) {
			var light = lightOf(el);
			var rect = el.getBoundingClientRect();
			light.style.setProperty('--ihfx-x', (mouse.x - rect.left - el.clientLeft) + 'px');
			light.style.setProperty('--ihfx-y', (mouse.y - rect.top - el.clientTop) + 'px');
			light.classList.add('is-on');
			next.push(light);
		}
		lit.forEach(function (light) {
			if (next.indexOf(light) === -1) {
				light.classList.remove('is-on');
			}
		});
		lit = next;
	}

	function queue() {
		if (!raf) {
			raf = window.requestAnimationFrame(update);
		}
	}

	document.addEventListener('pointermove', function (e) {
		if (e.pointerType === 'touch') {
			return;
		}
		mouse = { x: e.clientX, y: e.clientY };
		queue();
	}, { passive: true });

	document.documentElement.addEventListener('mouseleave', function () {
		mouse = null;
		queue();
	});

	window.addEventListener('scroll', function () {
		if (mouse) {
			queue();
		}
	}, { passive: true });
})();
