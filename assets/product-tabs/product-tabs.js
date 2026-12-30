/**
 * Imagint WooCommerce Product Tabs.
 *
 *  - Tabs (tab list with arrow-key navigation) or accordion, from the same markup.
 *  - Optional switch to an accordion on tablet / mobile (uses Elementor's own
 *    breakpoint values, so it follows custom breakpoints).
 *  - Links to something inside a hidden tab, such as WooCommerce's "(3 customer
 *    reviews)" link to #reviews, a #comment-12 link or a #respond link, open that
 *    tab first and then scroll to the target.
 *
 * ARIA: in tabs mode the buttons of the tab list are role=tab and the panels are
 * role=tabpanel. In accordion mode the panels become regions labelled by their
 * accordion header, and the headers carry aria-expanded.
 */
(function ($) {
	'use strict';

	var REDUCED = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

	function breakpoint(name, fallback) {
		var cfg = window.elementorFrontend && window.elementorFrontend.config && window.elementorFrontend.config.responsive;
		var bp = cfg && cfg.activeBreakpoints && cfg.activeBreakpoints[name];
		return bp && bp.value ? parseInt(bp.value, 10) : fallback;
	}

	function init($scope) {
		var $root = $scope.find('.imagint-pt').first();
		if (!$root.length || $root.data('imagintPt')) {
			return;
		}
		$root.data('imagintPt', true);

		var root = $root[0];
		var tabs = Array.prototype.slice.call(root.querySelectorAll('.imagint-pt__tab'));
		var accs = Array.prototype.slice.call(root.querySelectorAll('.imagint-pt__acc'));
		var items = Array.prototype.slice.call(root.querySelectorAll('.imagint-pt__item'));
		var panels = Array.prototype.slice.call(root.querySelectorAll('.imagint-pt__panel'));

		var keys = items.map(function (it) {
			return it.getAttribute('data-tab');
		});
		if (!keys.length) {
			return;
		}

		var layout = root.getAttribute('data-layout');
		var below = root.getAttribute('data-accordion-below') || 'none';
		var multiple = root.getAttribute('data-multiple') === '1';
		var firstOpen = root.getAttribute('data-first-open') === '1';
		var more = root.querySelector('.imagint-pt__more');
		var clamp = root.querySelector('.imagint-pt__clamp');
		var expanded = false;
		var vertical = layout === 'tabs-side';
		var isRtl = window.getComputedStyle(root).direction === 'rtl';
		var ns = '.imagintPt' + Math.floor(Math.random() * 1e9);

		var mode = root.getAttribute('data-mode') === 'accordion' ? 'accordion' : 'tabs';
		var activeKey = keys[0];
		var openKeys = firstOpen ? [keys[0]] : [];

		function idx(key) {
			return keys.indexOf(key);
		}

		/* ---------------- Mode ---------------- */

		function computeMode() {
			if (layout === 'accordion') {
				return 'accordion';
			}
			if (below === 'none') {
				return 'tabs';
			}
			var width = below === 'tablet' ? breakpoint('tablet', 1024) : breakpoint('mobile', 767);
			return window.matchMedia('(max-width:' + width + 'px)').matches ? 'accordion' : 'tabs';
		}

		/* ---------------- Read more ---------------- */

		// Heights are only real while the panel is visible, so this runs after every paint.
		function fit() {
			if (!more || !clamp || clamp.closest('.imagint-pt__panel').hidden) {
				return;
			}
			var limit = parseInt(window.getComputedStyle(root).getPropertyValue('--pt-clamp'), 10) || 220;
			var long = clamp.scrollHeight > limit + 40;
			clamp.classList.toggle('is-clamped', long && !expanded);
			more.hidden = !long;
			more.setAttribute('aria-expanded', expanded ? 'true' : 'false');
			more.textContent = more.getAttribute(expanded ? 'data-less' : 'data-more');
		}

		function expand(on) {
			expanded = on;
			fit();
		}

		/* ---------------- Paint the current state ---------------- */

		function paint() {
			root.setAttribute('data-mode', mode);

			keys.forEach(function (key, i) {
				var isOpen = mode === 'tabs' ? key === activeKey : openKeys.indexOf(key) > -1;
				var panel = panels[i];
				var tab = tabs[i];
				var acc = accs[i];

				items[i].classList.toggle('is-active', isOpen);

				if (panel) {
					panel.hidden = !isOpen;
					if (mode === 'tabs') {
						panel.setAttribute('role', 'tabpanel');
						panel.setAttribute('tabindex', '0');
						if (tab) {
							panel.setAttribute('aria-labelledby', tab.id);
						}
					} else {
						panel.setAttribute('role', 'region');
						panel.removeAttribute('tabindex');
						if (acc) {
							panel.setAttribute('aria-labelledby', acc.id);
						}
					}
				}

				if (tab) {
					tab.classList.toggle('is-active', key === activeKey);
					tab.setAttribute('aria-selected', key === activeKey ? 'true' : 'false');
					tab.setAttribute('tabindex', key === activeKey ? '0' : '-1');
				}
				if (acc) {
					acc.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
				}
			});
			fit();
		}

		function setMode(next) {
			if (next === mode) {
				return;
			}
			if (next === 'accordion') {
				// What was the open tab becomes the open item.
				openKeys = [activeKey];
			} else {
				activeKey = openKeys.length ? openKeys[0] : keys[0];
			}
			mode = next;
			paint();
		}

		/* ---------------- Open something ---------------- */

		function showTab(key, focus) {
			if (idx(key) < 0) {
				return;
			}
			activeKey = key;
			paint();
			if (focus && tabs[idx(key)]) {
				tabs[idx(key)].focus();
			}
		}

		function toggleItem(key) {
			var at = openKeys.indexOf(key);
			if (at > -1) {
				openKeys.splice(at, 1);
			} else {
				openKeys = multiple ? openKeys.concat(key) : [key];
			}
			paint();
		}

		// Make one tab visible, whichever mode we are in.
		function reveal(key) {
			if (idx(key) < 0) {
				return;
			}
			if (mode === 'tabs') {
				if (activeKey !== key) {
					showTab(key, false);
				}
			} else if (openKeys.indexOf(key) < 0) {
				openKeys = multiple ? openKeys.concat(key) : [key];
				paint();
			}
		}

		/* ---------------- Events ---------------- */

		tabs.forEach(function (tab, i) {
			tab.addEventListener('click', function () {
				showTab(keys[i], false);
				// Stuck tab bar: bring the new content back to its start.
				if (root.closest('.imagint-pt-sticky-yes') && root.getBoundingClientRect().top < 0) {
					scrollTo(root);
				}
			});

			tab.addEventListener('keydown', function (e) {
				var step = 0;
				var next = vertical ? 'ArrowDown' : isRtl ? 'ArrowLeft' : 'ArrowRight';
				var prev = vertical ? 'ArrowUp' : isRtl ? 'ArrowRight' : 'ArrowLeft';

				if (e.key === next) {
					step = 1;
				} else if (e.key === prev) {
					step = -1;
				} else if (e.key === 'Home') {
					step = -keys.length;
				} else if (e.key === 'End') {
					step = keys.length;
				}
				if (!step) {
					return;
				}
				e.preventDefault();
				var target;
				if (Math.abs(step) === 1) {
					target = (i + step + keys.length) % keys.length;
				} else {
					target = step < 0 ? 0 : keys.length - 1;
				}
				showTab(keys[target], true);
			});
		});

		accs.forEach(function (acc, i) {
			acc.addEventListener('click', function () {
				toggleItem(keys[i]);
			});
		});

		/* ---------------- Links into a hidden tab ---------------- */

		function alive() {
			if (document.body.contains(root)) {
				return true;
			}
			$(document).off(ns);
			$(window).off(ns);
			return false;
		}

		function scrollTo(el) {
			window.requestAnimationFrame(function () {
				if (el && el.scrollIntoView) {
					el.scrollIntoView({ behavior: REDUCED.matches ? 'auto' : 'smooth', block: 'start' });
				}
			});
		}

		// Returns the key of the tab that holds the element, or ''.
		function keyOf(el) {
			var panel = el && el.closest ? el.closest('.imagint-pt__panel') : null;
			if (!panel || !root.contains(panel)) {
				return '';
			}
			var item = panel.closest('.imagint-pt__item');
			return item ? item.getAttribute('data-tab') || '' : '';
		}

		function targetFromHash(hash) {
			if (!hash || hash.length < 2) {
				return null;
			}
			var id = hash.slice(1);
			try {
				id = decodeURIComponent(id);
			} catch (err) {
				return null;
			}
			return document.getElementById(id);
		}

		// What a hash points at: an element inside a tab, or a tab's short name (#shipping).
		function find(hash) {
			var el = targetFromHash(hash);
			if (el) {
				return keyOf(el) ? { el: el, key: keyOf(el) } : null;
			}
			var name = String(hash || '').slice(1).toLowerCase();
			for (var i = 0; name && i < items.length; i++) {
				var slug = items[i].getAttribute('data-slug') || '';
				// WordPress stores non-Latin slugs percent-encoded, so compare both forms.
				if (slug && (slug === name || safeDecode(slug) === safeDecode(name))) {
					return { el: root, key: keys[i], slug: true };
				}
			}
			return null;
		}

		function safeDecode(text) {
			try {
				return decodeURIComponent(text).toLowerCase();
			} catch (err) {
				return text;
			}
		}

		function open(hit) {
			reveal(hit.key);
			if (clamp && hit.el !== clamp && clamp.contains(hit.el)) {
				expand(true);
			}
			scrollTo(hit.el);
		}

		function followHash(hash) {
			var hit = find(hash);
			if (hit) {
				open(hit);
			}
		}

		$(document).on('click' + ns, 'a[href*="#"]', function (e) {
			if (!alive() || e.defaultPrevented || e.which > 1 || e.metaKey || e.ctrlKey || e.shiftKey) {
				return;
			}
			var a = this;
			if (!a.hash || a.host !== window.location.host || a.pathname.replace(/\/$/, '') !== window.location.pathname.replace(/\/$/, '')) {
				return;
			}
			var hit = find(a.hash);
			if (!hit) {
				return;
			}
			// An element that is already visible: the browser's own jump works.
			var panel = hit.slug ? null : hit.el.closest('.imagint-pt__panel');
			if (panel && !panel.hidden && !(clamp && clamp.classList.contains('is-clamped') && clamp.contains(hit.el))) {
				return;
			}
			e.preventDefault();
			open(hit);
			if (window.history && window.history.pushState) {
				window.history.pushState(null, '', a.hash);
			}
		});

		$(window).on('hashchange' + ns, function () {
			if (alive()) {
				followHash(window.location.hash);
			}
		});

		var resizeTimer = null;
		$(window).on('resize' + ns, function () {
			if (!alive()) {
				return;
			}
			window.clearTimeout(resizeTimer);
			resizeTimer = window.setTimeout(function () {
				setMode(computeMode());
				fit();
			}, 120);
		});

		if (more && clamp) {
			more.addEventListener('click', function () {
				expand(!expanded);
				if (!expanded && root.getBoundingClientRect().top < 0) {
					scrollTo(root);
				}
			});
			// Keyboard users must never land on something that is cut off.
			clamp.addEventListener('focusin', function () {
				expand(true);
			});
			// Images that arrive late change the height ("load" does not bubble).
			clamp.addEventListener('load', fit, true);
		}

		/* ---------------- Start ---------------- */

		mode = computeMode();
		paint();

		// A link such as /product/shirt/#reviews opens the tab from the start.
		if (window.location.hash && !(window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode())) {
			window.setTimeout(function () {
				followHash(window.location.hash);
			}, 150);
		}

		// The opening animation is for clicks only, not for the first paint.
		window.setTimeout(function () {
			root.classList.add('imagint-pt--ready');
		}, 50);
	}

	$(window).on('elementor/frontend/init', function () {
		window.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_product_tabs.default', init);
	});
})(jQuery);
