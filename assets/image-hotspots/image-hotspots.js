/**
 * Image Hotspots
 * Opens / closes the tooltip of each point and keeps it on screen:
 * if the preferred side has no room it flips to the opposite side, and a
 * top / bottom tooltip is nudged sideways so it never leaves the viewport.
 */
(function ($) {
	'use strict';

	var MARGIN = 8;          // Space kept between a tooltip and the screen edge (px).
	var HOVER_DELAY = 150;   // Grace time before a hover tooltip closes (ms).
	var OPPOSITE = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };
	var SELECTOR_OPEN = '.ih-widget:not(.ih-trigger-always):not(.ih-editor-all) .ih-spot.is-open';

	var touchOnly = window.matchMedia && window.matchMedia('(hover: none)').matches;

	function markerOf(spot) {
		return spot.querySelector('.ih-marker');
	}

	function tipOf(spot) {
		return spot.querySelector('.ih-tooltip');
	}

	// Choose a side with enough room, then shift a top/bottom tooltip into view.
	function place(spot) {
		var tip = tipOf(spot);
		var marker = markerOf(spot);
		if (!tip || !marker) { return; }

		var pref = spot.getAttribute('data-pos') || 'top';
		var gap = parseFloat(getComputedStyle(spot).getPropertyValue('--ih-gap')) || 14;
		var vw = document.documentElement.clientWidth;
		var vh = window.innerHeight;
		var m = marker.getBoundingClientRect();
		var w = tip.offsetWidth;
		var h = tip.offsetHeight;

		var room = {
			top: m.top - gap - MARGIN,
			bottom: vh - m.bottom - gap - MARGIN,
			left: m.left - gap - MARGIN,
			right: vw - m.right - gap - MARGIN
		};
		var need = { top: h, bottom: h, left: w, right: w };

		var order = [pref, OPPOSITE[pref], 'top', 'bottom', 'right', 'left'];
		var side = pref;
		for (var i = 0; i < order.length; i++) {
			if (room[order[i]] >= need[order[i]]) { side = order[i]; break; }
		}

		['top', 'bottom', 'left', 'right'].forEach(function (s) {
			spot.classList.toggle('ih-side-' + s, s === side);
		});

		var shift = 0;
		if (side === 'top' || side === 'bottom') {
			var cx = m.left + m.width / 2;
			var leftEdge = cx - w / 2;
			var rightEdge = cx + w / 2;
			if (leftEdge < MARGIN) {
				shift = MARGIN - leftEdge;
			} else if (rightEdge > vw - MARGIN) {
				shift = (vw - MARGIN) - rightEdge;
			}
		}
		spot.style.setProperty('--ih-shift', Math.round(shift) + 'px');
	}

	function open(spot) {
		clearTimeout(spot._ihTimer);
		var marker = markerOf(spot);
		if (!tipOf(spot)) { return; }
		spot.classList.add('is-open');
		if (marker) { marker.setAttribute('aria-expanded', 'true'); }
		place(spot);
	}

	function close(spot) {
		clearTimeout(spot._ihTimer);
		var marker = markerOf(spot);
		spot.classList.remove('is-open');
		if (marker && tipOf(spot)) { marker.setAttribute('aria-expanded', 'false'); }
	}

	function closeOthers(wrap, keep) {
		Array.prototype.forEach.call(wrap.querySelectorAll('.ih-spot.is-open'), function (other) {
			if (other !== keep) { close(other); }
		});
	}

	function init(wrap) {
		if (!wrap || wrap.dataset.ihReady === 'true') { return; }
		wrap.dataset.ihReady = 'true';

		var trigger = wrap.dataset.trigger || 'hover';
		var showAll = trigger === 'always' || wrap.classList.contains('ih-editor-all');
		var single = wrap.dataset.close === 'yes';
		var hover = trigger === 'hover' && !touchOnly;
		var spots = Array.prototype.slice.call(wrap.querySelectorAll('.ih-spot'));

		if (showAll) {
			spots.forEach(open);
			return;
		}

		function show(spot) {
			if (single) { closeOthers(wrap, spot); }
			open(spot);
		}

		spots.forEach(function (spot) {
			var marker = markerOf(spot);
			if (!marker || !tipOf(spot)) { return; }

			if (hover) {
				spot.addEventListener('mouseenter', function () { show(spot); });
				spot.addEventListener('mouseleave', function () {
					clearTimeout(spot._ihTimer);
					spot._ihTimer = setTimeout(function () { close(spot); }, HOVER_DELAY);
				});
				spot.addEventListener('focusin', function () { show(spot); });
				spot.addEventListener('focusout', function (e) {
					if (!e.relatedTarget || !spot.contains(e.relatedTarget)) { close(spot); }
				});
				// A mouse click leaves the hover tooltip alone; Enter / Space
				// (a click with detail 0) toggles it for keyboard users.
				marker.addEventListener('click', function (e) {
					if (e.detail === 0) {
						if (spot.classList.contains('is-open')) { close(spot); } else { show(spot); }
					}
				});
			} else {
				marker.addEventListener('click', function () {
					if (spot.classList.contains('is-open')) { close(spot); } else { show(spot); }
				});
			}
		});
	}

	// One global pair of listeners (not one per widget), so re-rendering a
	// widget in the editor never leaves old listeners behind.
	var globalBound = false;
	function bindGlobal() {
		if (globalBound) { return; }
		globalBound = true;

		document.addEventListener('click', function (e) {
			Array.prototype.forEach.call(document.querySelectorAll(SELECTOR_OPEN), function (spot) {
				if (!spot.contains(e.target)) { close(spot); }
			});
		});

		document.addEventListener('keydown', function (e) {
			if (e.key !== 'Escape' && e.key !== 'Esc') { return; }
			Array.prototype.forEach.call(document.querySelectorAll(SELECTOR_OPEN), function (spot) {
				var hadFocus = spot.contains(document.activeElement);
				close(spot);
				if (hadFocus && markerOf(spot)) { markerOf(spot).focus(); }
			});
		});

		var timer;
		window.addEventListener('resize', function () {
			clearTimeout(timer);
			timer = setTimeout(function () {
				Array.prototype.forEach.call(document.querySelectorAll('.ih-spot.is-open'), place);
			}, 120);
		});
	}

	function boot() {
		bindGlobal();
		Array.prototype.forEach.call(document.querySelectorAll('.ih-widget'), init);
	}

	function register() {
		elementorFrontend.hooks.addAction('frontend/element_ready/imagint_image_hotspots.default', function ($scope) {
			bindGlobal();
			init($scope[0].querySelector('.ih-widget'));
		});
	}

	if (window.elementorFrontend && elementorFrontend.hooks) {
		register();
	} else {
		$(window).on('elementor/frontend/init', register);
	}

	// Pages where the widget markup exists but Elementor's hook already ran.
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})(jQuery);
