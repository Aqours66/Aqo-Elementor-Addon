/**
 * Imagint Grain Overlay: gives every .imagint-grain-yes element its texture layer.
 * A real element is used because ::before and ::after are already taken by
 * Elementor's background overlay, Shine and the gradient border.
 */
(function () {
	'use strict';

	function add(el) {
		for (var i = 0; i < el.children.length; i++) {
			if (el.children[i].classList.contains('imagint-grain')) {
				return;
			}
		}
		var layer = document.createElement('span');
		layer.className = 'imagint-grain';
		layer.setAttribute('aria-hidden', 'true');
		if (window.getComputedStyle(el).position === 'static') {
			el.style.position = 'relative';
		}
		el.appendChild(layer);
	}

	function scan() {
		Array.prototype.forEach.call(document.querySelectorAll('.imagint-grain-yes'), add);
	}

	function start() {
		scan();
		// Popups, AJAX content and the editor add elements or classes later.
		var queued = false;
		new MutationObserver(function () {
			if (!queued) {
				queued = true;
				window.requestAnimationFrame(function () {
					queued = false;
					scan();
				});
			}
		}).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
