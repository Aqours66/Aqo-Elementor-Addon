/**
 * Imagint Tooltip
 *
 * Document-level delegation: elements opt in with the class
 * .imagint-tooltip-yes and a data-imagint-tt attribute (printed by
 * extensions/extend-tooltip.php). One shared tooltip node lives in <body>.
 * No per-element init is needed, so it also works after Elementor re-renders
 * an element inside the editor.
 */
(function () {
	'use strict';

	if (window.__imagintTooltip) {
		return;
	}
	window.__imagintTooltip = true;

	var SELECTOR = '.imagint-tooltip-yes[data-imagint-tt]';
	var VARS = [
		'--imagint-tt-bg',
		'--imagint-tt-color',
		'--imagint-tt-size',
		'--imagint-tt-width',
		'--imagint-tt-pad',
		'--imagint-tt-radius',
		'--imagint-tt-gap'
	];
	var ID = 'imagint-tt-' + Math.random().toString(36).slice(2, 8);
	var EDGE = 8; // minimum distance to the viewport edge
	var ARROW_INSET = 14; // keep the arrow away from rounded corners

	var tip = null;
	var bodyEl = null;
	var current = null; // host whose tooltip is open
	var pending = null; // host waiting for its show delay
	var showTimer = null;
	var rafId = 0;
	var lastTouch = 0;
	var gap = 10;

	function closestHost(node) {
		if (!node || node.nodeType !== 1) {
			node = node && node.parentElement;
		}
		return node && node.closest ? node.closest(SELECTOR) : null;
	}

	function recentTouch() {
		return Date.now() - lastTouch < 800;
	}

	function build() {
		if (tip) {
			return;
		}
		tip = document.createElement('div');
		tip.className = 'imagint-tt';
		tip.id = ID;
		tip.setAttribute('role', 'tooltip');

		bodyEl = document.createElement('div');
		bodyEl.className = 'imagint-tt__body';

		var arrow = document.createElement('span');
		arrow.className = 'imagint-tt__arrow';

		tip.appendChild(bodyEl);
		tip.appendChild(arrow);
		document.body.appendChild(tip);
	}

	function clearTimer() {
		if (showTimer) {
			clearTimeout(showTimer);
			showTimer = null;
		}
		pending = null;
	}

	function fits(placement, r, tw, th, vw, vh) {
		switch (placement) {
			case 'top':    return r.top - gap - th >= EDGE;
			case 'bottom': return vh - r.bottom - gap - th >= EDGE;
			case 'left':   return r.left - gap - tw >= EDGE;
			default:       return vw - r.right - gap - tw >= EDGE;
		}
	}

	var OPPOSITE = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };

	function position() {
		if (!current || !tip) {
			return;
		}

		var r = current.getBoundingClientRect();
		var tw = tip.offsetWidth;
		var th = tip.offsetHeight;
		var vw = document.documentElement.clientWidth;
		var vh = document.documentElement.clientHeight;

		var wanted = current.getAttribute('data-imagint-tt-position') || 'top';
		var placement = wanted;
		var order = [wanted, OPPOSITE[wanted], 'bottom', 'top', 'right', 'left'];
		for (var i = 0; i < order.length; i++) {
			if (fits(order[i], r, tw, th, vw, vh)) {
				placement = order[i];
				break;
			}
		}

		var x;
		var y;
		if (placement === 'top' || placement === 'bottom') {
			x = r.left + r.width / 2 - tw / 2;
			y = placement === 'top' ? r.top - gap - th : r.bottom + gap;
		} else {
			y = r.top + r.height / 2 - th / 2;
			x = placement === 'left' ? r.left - gap - tw : r.right + gap;
		}

		x = Math.max(EDGE, Math.min(x, vw - tw - EDGE));
		y = Math.max(EDGE, Math.min(y, vh - th - EDGE));

		tip.style.left = Math.round(x) + 'px';
		tip.style.top = Math.round(y) + 'px';
		tip.setAttribute('data-placement', placement);

		// Point the arrow at the center of the element, even after clamping.
		if (placement === 'top' || placement === 'bottom') {
			var ax = r.left + r.width / 2 - x;
			ax = Math.max(ARROW_INSET, Math.min(ax, tw - ARROW_INSET));
			tip.style.setProperty('--imagint-tt-ax', Math.round(ax) + 'px');
		} else {
			var ay = r.top + r.height / 2 - y;
			ay = Math.max(ARROW_INSET, Math.min(ay, th - ARROW_INSET));
			tip.style.setProperty('--imagint-tt-ay', Math.round(ay) + 'px');
		}
	}

	function schedulePosition() {
		if (rafId || !current) {
			return;
		}
		rafId = requestAnimationFrame(function () {
			rafId = 0;
			if (current && !document.body.contains(current)) {
				hide();
				return;
			}
			position();
		});
	}

	function open(host) {
		var html = host.getAttribute('data-imagint-tt');
		if (!html) {
			return;
		}

		build();

		if (current && current !== host) {
			current.removeAttribute('aria-describedby');
		}
		current = host;

		// Content was sanitized server-side (wp_kses, basic inline tags only).
		bodyEl.innerHTML = html;

		// Copy this element's style variables onto the shared tooltip.
		var cs = window.getComputedStyle(host);
		for (var i = 0; i < VARS.length; i++) {
			var value = cs.getPropertyValue(VARS[i]).trim();
			if (value) {
				tip.style.setProperty(VARS[i], value);
			} else {
				tip.style.removeProperty(VARS[i]);
			}
		}
		gap = parseFloat(cs.getPropertyValue('--imagint-tt-gap'));
		if (isNaN(gap)) {
			gap = 10;
		}

		tip.setAttribute('data-anim', host.getAttribute('data-imagint-tt-animation') || 'fade');
		tip.setAttribute('data-arrow', host.getAttribute('data-imagint-tt-arrow') === 'no' ? 'no' : 'yes');

		// Measure and place while still hidden, then reveal.
		tip.classList.remove('is-visible');
		position();
		host.setAttribute('aria-describedby', ID);
		requestAnimationFrame(function () {
			if (current === host) {
				tip.classList.add('is-visible');
			}
		});
	}

	function hide() {
		clearTimer();

		if (current) {
			current.removeAttribute('aria-describedby');
			current = null;
		}
		if (tip) {
			tip.classList.remove('is-visible');
		}
	}

	function request(host, immediate) {
		if (host === current || host === pending) {
			return;
		}
		clearTimer();

		var delay = immediate ? 0 : parseInt(host.getAttribute('data-imagint-tt-delay'), 10) || 0;
		if (delay > 0) {
			pending = host;
			showTimer = setTimeout(function () {
				showTimer = null;
				pending = null;
				if (document.body.contains(host)) {
					open(host);
				}
			}, delay);
		} else {
			open(host);
		}
	}

	function triggerOf(host) {
		return host.getAttribute('data-imagint-tt-trigger') === 'click' ? 'click' : 'hover';
	}

	/* ---------------- Events ---------------- */

	document.addEventListener('pointerdown', function (e) {
		if (e.pointerType === 'touch') {
			lastTouch = Date.now();
		}
	}, true);
	document.addEventListener('touchstart', function () {
		lastTouch = Date.now();
	}, { passive: true, capture: true });

	document.addEventListener('mouseover', function (e) {
		if (recentTouch()) {
			return; // touch emulates mouse events; taps are handled in click
		}
		var host = closestHost(e.target);
		if (!host || triggerOf(host) !== 'hover') {
			return;
		}
		request(host, false);
	});

	document.addEventListener('mouseout', function (e) {
		if (recentTouch()) {
			return;
		}
		var host = closestHost(e.target);
		if (!host || triggerOf(host) !== 'hover') {
			return;
		}
		if (e.relatedTarget && host.contains(e.relatedTarget)) {
			return; // still inside the same element
		}
		if (host === current || host === pending) {
			hide();
		}
	});

	document.addEventListener('focusin', function (e) {
		var host = closestHost(e.target);
		if (!host || triggerOf(host) !== 'hover') {
			return;
		}
		// Only keyboard focus; mouse/touch focus is handled by hover/click.
		try {
			if (!e.target.matches(':focus-visible')) {
				return;
			}
		} catch (err) {
			return;
		}
		request(host, true);
	});

	document.addEventListener('focusout', function (e) {
		var host = closestHost(e.target);
		if (!host) {
			return;
		}
		if (e.relatedTarget && host.contains(e.relatedTarget)) {
			return;
		}
		if (host === current || host === pending) {
			hide();
		}
	});

	document.addEventListener('click', function (e) {
		var host = closestHost(e.target);

		if (!host) {
			if (current || pending) {
				hide();
			}
			return;
		}

		// Click trigger, or a tap on a hover-trigger element (no hover on touch).
		if (triggerOf(host) === 'click' || recentTouch()) {
			if (host === current) {
				hide();
			} else {
				request(host, true);
			}
		}
	});

	document.addEventListener('keydown', function (e) {
		if ((e.key === 'Escape' || e.key === 'Esc') && (current || pending)) {
			hide();
		}
	});

	window.addEventListener('scroll', schedulePosition, { passive: true, capture: true });
	window.addEventListener('resize', schedulePosition, { passive: true });
})();
