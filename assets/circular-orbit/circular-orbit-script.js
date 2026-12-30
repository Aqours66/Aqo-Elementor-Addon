/**
 * Circular Orbit widget
 *
 * Runs once per widget instance (Elementor "element_ready" hook), so several
 * orbits on one page work independently and re-render cleanly in the editor.
 */
(function ($) {
	'use strict';

	function initOrbit($scope) {
		var container = $scope[0] ? $scope[0].querySelector('.orbit-spotlight-container') : null;
		if (!container) {
			return;
		}

		// Clear a timer left over from a previous render of this element
		if (container._orbitTimer) {
			clearInterval(container._orbitTimer);
		}

		var ring = container.querySelector('.orbit-spotlight-ring');
		if (!ring) {
			return;
		}
		var items = Array.prototype.slice.call(ring.querySelectorAll('.orbit-spotlight-image'));
		var total = items.length;
		var speed = parseInt(container.getAttribute('data-speed'), 10) || 5000;
		var directions = {};
		try {
			directions = JSON.parse(container.getAttribute('data-directions') || '{}') || {};
		} catch (e) {
			directions = {};
		}
		var fallbackDirection = container.getAttribute('data-direction');

		// Direction can differ per device, so it is read at each step (follows resizes).
		function isReverse() {
			var value = directions.direction || fallbackDirection;
			if (window.elementorFrontend && typeof elementorFrontend.getCurrentDeviceSetting === 'function' && directions.direction) {
				value = elementorFrontend.getCurrentDeviceSetting(directions, 'direction') || directions.direction;
			}
			return value === 'counterclockwise';
		}
		var pauseOnHover = container.getAttribute('data-pause') === 'yes';
		var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

		if (total < 2 || reduceMotion) {
			return;
		}

		var positions = items.map(function (_, i) {
			var angle = ((360 / total) * i - 90) * (Math.PI / 180);
			return { cx: Math.cos(angle), cy: Math.sin(angle) };
		});

		var order = items.slice();

		function apply() {
			order.forEach(function (el, i) {
				el.style.setProperty('--cx', positions[i].cx.toFixed(5));
				el.style.setProperty('--cy', positions[i].cy.toFixed(5));
			});
		}

		function step() {
			if (isReverse()) {
				order.push(order.shift());
			} else {
				order.unshift(order.pop());
			}
			apply();
		}

		var paused = false;
		var hovered = false;
		var focused = false;
		function syncPaused() { paused = hovered || focused; }
		if (pauseOnHover) {
			container.addEventListener('mouseenter', function () { hovered = true; syncPaused(); });
			container.addEventListener('mouseleave', function () { hovered = false; syncPaused(); });
		}
		// Keyboard users: never move links while one of them has focus (WCAG 2.2.2)
		container.addEventListener('focusin', function () { focused = true; syncPaused(); });
		container.addEventListener('focusout', function (e) {
			if (e.relatedTarget && container.contains(e.relatedTarget)) { return; }
			focused = false;
			syncPaused();
		});

		container._orbitTimer = setInterval(function () {
			// Widget was re-rendered / removed (Elementor editor): stop this timer
			if (!container.isConnected) {
				clearInterval(container._orbitTimer);
				return;
			}
			if (!paused) {
				step();
			}
		}, speed);
	}

	function register() {
		elementorFrontend.hooks.addAction(
			'frontend/element_ready/circular_orbit_widget.default',
			initOrbit
		);
	}

	// elementorFrontend.hooks only exists once Elementor's frontend has initialised;
	// if this script loads late (deferred / delayed JS) the init event already fired.
	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		register();
	} else {
		$(window).on('elementor/frontend/init', register);
	}
})(jQuery);
