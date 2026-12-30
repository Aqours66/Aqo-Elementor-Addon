/**
 * Imagint Sticky.
 *
 * Every element with the class "imagint-sticky-yes" (set by Advanced > Sticky) is handled here.
 * All settings arrive as classes and CSS variables, so the same script works on the live page and
 * inside the Elementor editor preview:
 *   imagint-sticky-mode-parent | -page   where it sticks
 *   imagint-sticky-edge-top | -bottom    which edge it sticks to
 *   imagint-sticky-fix-yes               repair parents that block position: sticky
 *   imagint-sticky-smart-yes             page mode only: hide while scrolling down, show on scroll up
 *   --imagint-sticky-offset              space to keep from the edge (px)
 *   --imagint-sticky-after               scroll distance before "imagint-is-stuck" is added (px)
 *   --imagint-sticky-admin               WordPress admin bar height to add (px)
 *   --imagint-sticky-on                  "sticky" or "static" (a device where it is switched off)
 *
 * Mode "parent" is plain CSS position: sticky. This script only repairs parents that stop it from
 * working (overflow: hidden, a flex row that stretches the element) and adds the class
 * "imagint-is-stuck" while the element is stuck, so it can be styled.
 *
 * Mode "page" keeps the element fixed to the screen once the visitor scrolls past it, and leaves an
 * empty placeholder behind so the page does not jump. It never runs inside the editor.
 */
(function () {
	'use strict';

	var CLS_ON = 'imagint-sticky-yes';
	var CLS_STUCK = 'imagint-is-stuck';
	var CLS_FIXED = 'imagint-sticky-fixed';
	var CLS_HIDDEN = 'imagint-sticky-hidden';
	var CLS_MEASURE = 'imagint-sticky-measure';

	var items = [];
	var known = typeof WeakSet === 'function' ? new WeakSet() : null;
	var ticking = false;

	function inEditor() {
		return !!(document.body && document.body.classList.contains('elementor-editor-active'));
	}

	function has(el, cls) {
		return el.classList.contains(cls);
	}

	function cssNum(cs, name) {
		var v = parseFloat(cs.getPropertyValue(name));
		return isNaN(v) ? 0 : v;
	}

	// The element's current settings, read fresh so changes made in the editor are picked up.
	function read(it) {
		var el = it.el;
		var cs = window.getComputedStyle(el);
		var edge = has(el, 'imagint-sticky-edge-bottom') ? 'bottom' : 'top';
		var on = has(el, CLS_ON) && String(cs.getPropertyValue('--imagint-sticky-on') || '').trim() !== 'static';
		var offset = cssNum(cs, '--imagint-sticky-offset');
		var admin = edge === 'top' ? cssNum(cs, '--imagint-sticky-admin') : 0;
		it.on = on;
		it.edge = edge;
		it.mode = has(el, 'imagint-sticky-mode-page') ? 'page' : 'parent';
		it.smart = has(el, 'imagint-sticky-smart-yes') && edge === 'top';
		it.repair = has(el, 'imagint-sticky-fix-yes');
		it.line = offset + admin; // Distance between the screen edge and the element when stuck.
		it.after = cssNum(cs, '--imagint-sticky-after'); // Scroll distance before the stuck styles apply.
		return cs;
	}

	// A flex row (or grid) stretches its children to the full height, which leaves nothing to
	// travel. Keep the element at its own height so it has room to move.
	function repairAlign(it) {
		var el = it.el;
		var p = el.parentElement;
		if (!p || it.alignDone) {
			return;
		}
		var pcs = window.getComputedStyle(p);
		var d = String(pcs.display || '');
		var isGrid = d.indexOf('grid') !== -1;
		var isFlex = d.indexOf('flex') !== -1;
		if (!isGrid && !isFlex) {
			return;
		}
		if (isFlex && String(pcs.flexDirection || '').indexOf('column') === 0) {
			return;
		}
		var self = String(window.getComputedStyle(el).alignSelf || '');
		var eff = (self === '' || self === 'auto' || self === 'normal') ? String(pcs.alignItems || '') : self;
		if (eff === '' || eff === 'normal' || eff === 'stretch') {
			el.style.alignSelf = isGrid ? 'start' : 'flex-start';
			it.alignDone = true;
		}
	}

	// position: sticky stops working inside a parent that clips with overflow: hidden.
	// overflow: clip looks the same but does not create a scroll container.
	function repairOverflow(it) {
		if (it.overflowDone) {
			return;
		}
		it.overflowDone = true;
		for (var a = it.el.parentElement; a && a !== document.documentElement; a = a.parentElement) {
			var cs = window.getComputedStyle(a);
			if (cs.overflowX === 'hidden') {
				a.style.setProperty('overflow-x', 'clip');
			}
			if (cs.overflowY === 'hidden') {
				a.style.setProperty('overflow-y', 'clip');
			}
		}
	}

	// The element's height with and without the stuck styles, measured with transitions off.
	function measure(el, stuck) {
		var had = has(el, CLS_STUCK);
		el.classList.add(CLS_MEASURE);
		el.classList.toggle(CLS_STUCK, stuck);
		var h = el.offsetHeight;
		el.classList.toggle(CLS_STUCK, had);
		void el.offsetHeight; // Settle before transitions come back.
		el.classList.remove(CLS_MEASURE);
		return h;
	}

	// In mode "parent" the element is part of the page flow, so a thinner header would pull the
	// content up (and flicker around the threshold). The lost height goes into the bottom margin.
	function setStuck(it, stuck) {
		if (it.stuck === stuck) {
			return;
		}
		it.stuck = stuck;
		var el = it.el;
		var diff = 0;
		if (stuck && !it.fixed) {
			diff = measure(el, false) - measure(el, true);
		}
		if (diff) {
			el.style.marginBottom = ((parseFloat(window.getComputedStyle(el).marginBottom) || 0) + diff) + 'px';
			it.comp = true;
		} else if (it.comp) {
			el.style.marginBottom = '';
			it.comp = false;
		}
		el.classList.toggle(CLS_STUCK, stuck);
	}

	// ---- Mode "parent" ----------------------------------------------------------------------

	function updateParent(it) {
		var r = it.el.getBoundingClientRect();
		var stuck;
		if (it.edge === 'bottom') {
			stuck = r.bottom >= window.innerHeight - it.line - 1.5;
		} else {
			stuck = r.top <= it.line + 1.5 && (window.pageYOffset || 0) > 1;
		}
		setStuck(it, stuck && (window.pageYOffset || 0) >= it.after);
	}

	// ---- Mode "page" ------------------------------------------------------------------------

	function makePlaceholder(it, r) {
		var el = it.el;
		var cs = window.getComputedStyle(el);
		var ph = document.createElement('div');
		ph.className = 'imagint-sticky-placeholder';
		ph.setAttribute('aria-hidden', 'true');
		ph.style.height = r.height + 'px';
		ph.style.width = r.width + 'px';
		if (cs.margin) {
			ph.style.margin = cs.margin;
		}
		if (cs.order) {
			ph.style.order = cs.order;
		}
		if (cs.gridArea && cs.gridArea !== 'auto / auto / auto / auto') {
			ph.style.gridArea = cs.gridArea;
		}
		return ph;
	}

	function fix(it) {
		var el = it.el;
		var r = el.getBoundingClientRect();
		var ph = makePlaceholder(it, r);
		if (!el.parentNode) {
			return;
		}
		el.parentNode.insertBefore(ph, el);
		it.ph = ph;
		it.fixed = true;
		el.style.left = r.left + 'px';
		el.style.width = r.width + 'px';
		el.classList.add(CLS_FIXED);
	}

	function unfix(it) {
		var el = it.el;
		if (it.ph && it.ph.parentNode) {
			it.ph.parentNode.removeChild(it.ph);
		}
		it.ph = null;
		it.fixed = false;
		el.style.left = '';
		el.style.width = '';
		el.classList.remove(CLS_FIXED);
		el.classList.remove(CLS_HIDDEN);
		it.hidden = false;
		setStuck(it, false);
	}

	// Keeps a fixed element lined up with the spot it left behind (window resized, content changed).
	function syncFixed(it) {
		if (!it.fixed || !it.ph) {
			return;
		}
		var pr = it.ph.getBoundingClientRect();
		it.el.style.left = pr.left + 'px';
		it.el.style.width = pr.width + 'px';
		// The placeholder always keeps the full (not shrunk) height.
		var h = it.stuck ? measure(it.el, false) : it.el.offsetHeight;
		if (h && Math.abs(h - pr.height) > 0.5) {
			it.ph.style.height = h + 'px';
		}
	}

	function updatePage(it, y) {
		var nat = it.fixed && it.ph ? it.ph.getBoundingClientRect() : it.el.getBoundingClientRect();
		var pin;
		if (it.edge === 'bottom') {
			pin = nat.bottom > window.innerHeight - it.line + 0.5;
		} else {
			pin = nat.top < it.line - 0.5;
		}

		if (pin && !it.fixed) {
			fix(it);
		} else if (!pin && it.fixed) {
			unfix(it);
		}
		setStuck(it, it.fixed && y >= it.after);

		// Smart header: scrolling down by a few pixels hides it, scrolling up brings it back.
		var dy = y - it.lastY;
		it.lastY = y;
		if (dy > 0) {
			it.acc = (it.acc > 0 ? it.acc : 0) + dy;
		} else if (dy < 0) {
			it.acc = (it.acc < 0 ? it.acc : 0) + dy;
		}
		if (it.fixed && it.smart) {
			var h = it.el.offsetHeight || 0;
			if (it.acc > 6 && y > h) {
				if (!it.hidden) {
					it.hidden = true;
					it.el.classList.add(CLS_HIDDEN);
				}
			} else if (it.acc < -6 && it.hidden) {
				it.hidden = false;
				it.el.classList.remove(CLS_HIDDEN);
			}
		}
	}

	// ---- Shared -----------------------------------------------------------------------------

	function release(it) {
		if (it.fixed) {
			unfix(it);
		}
		setStuck(it, false);
		if (it.alignDone) {
			it.el.style.alignSelf = '';
			it.alignDone = false;
		}
	}

	function updateOne(it, y) {
		var el = it.el;
		if (!el.isConnected) {
			release(it);
			it.dead = true;
			return;
		}
		read(it);
		if (!it.on) {
			release(it);
			return;
		}
		if (it.mode === 'page') {
			if (inEditor()) {
				release(it);
				return;
			}
			updatePage(it, y);
			return;
		}
		// Mode "parent": leave a page-mode leftover behind if the mode was just changed.
		if (it.fixed) {
			unfix(it);
		}
		if (it.repair) {
			repairAlign(it);
			repairOverflow(it);
		}
		updateParent(it);
	}

	function run() {
		ticking = false;
		var y = window.pageYOffset || 0;
		for (var i = 0; i < items.length; i++) {
			updateOne(items[i], y);
		}
		items = items.filter(function (it) {
			return !it.dead;
		});
	}

	function schedule() {
		if (!ticking) {
			ticking = true;
			window.requestAnimationFrame(run);
		}
	}

	function register(el) {
		if (known ? known.has(el) : el.__imagintSticky) {
			return;
		}
		var it = { el: el, stuck: false, fixed: false, hidden: false, ph: null, lastY: window.pageYOffset || 0, acc: 0 };
		el.__imagintSticky = it;
		if (known) {
			known.add(el);
		}
		el.classList.add('imagint-sticky-ready'); // Turns the transitions on.
		items.push(it);
	}

	function scan() {
		var list = document.querySelectorAll('.' + CLS_ON);
		for (var i = 0; i < list.length; i++) {
			register(list[i]);
		}
		schedule();
	}

	function onResize() {
		for (var i = 0; i < items.length; i++) {
			if (items[i].fixed) {
				syncFixed(items[i]);
			}
		}
		schedule();
	}

	window.addEventListener('scroll', schedule, { passive: true });
	window.addEventListener('resize', onResize);
	window.addEventListener('load', function () {
		scan();
		onResize();
	});

	// Elements added later (AJAX grids, popups), and the class the editor adds when Sticky is switched on.
	if (window.MutationObserver) {
		var timer = 0;
		new MutationObserver(function (list) {
			var need = false;
			for (var i = 0; i < list.length && !need; i++) {
				var m = list[i];
				if (m.type === 'childList') {
					need = true;
				} else if (m.target.classList && m.target.classList.contains(CLS_ON) && !(known ? known.has(m.target) : m.target.__imagintSticky)) {
					need = true;
				}
			}
			if (need) {
				window.clearTimeout(timer);
				timer = window.setTimeout(scan, 150);
			}
		}).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', scan);
	} else {
		scan();
	}
})();
