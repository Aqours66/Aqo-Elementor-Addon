/* Search Form widget: clear button and optional live suggestions. */
(function () {
	'use strict';

	function decode(str) {
		var t = document.createElement('textarea');
		t.innerHTML = str;
		return t.value;
	}

	function init(root) {
		if (!root || root.getAttribute('data-sf-ready')) return;
		root.setAttribute('data-sf-ready', '1');

		var form = root.querySelector('.imagint-sf__form');
		var input = root.querySelector('.imagint-sf__input');
		var clear = root.querySelector('.imagint-sf__clear');
		var box = root.querySelector('.imagint-sf__results');
		if (!form || !input) return;

		var editing = !!(window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode());

		// Inside the Elementor editor a submit would load the site inside the preview.
		form.addEventListener('submit', function (e) {
			if (editing) e.preventDefault();
		});

		function syncClear() {
			if (clear) clear.hidden = input.value === '';
		}

		input.addEventListener('input', syncClear);
		syncClear();

		/* ---- Live suggestions ---- */
		var live = root.getAttribute('data-live') === '1' && box && !editing;
		var timer = null;
		var seq = 0;
		var controller = null;
		var active = -1;

		function items() {
			return box ? box.querySelectorAll('.imagint-sf__item') : [];
		}

		function close() {
			if (!box) return;
			box.hidden = true;
			box.innerHTML = '';
			active = -1;
			input.setAttribute('aria-expanded', 'false');
			input.removeAttribute('aria-activedescendant');
		}

		function open() {
			box.hidden = false;
			input.setAttribute('aria-expanded', 'true');
		}

		function setActive(n) {
			var list = items();
			if (!list.length) return;
			if (n < 0) n = list.length - 1;
			if (n >= list.length) n = 0;
			Array.prototype.forEach.call(list, function (el, i) {
				var on = i === n;
				el.classList.toggle('is-active', on);
				el.setAttribute('aria-selected', on ? 'true' : 'false');
				if (on) {
					input.setAttribute('aria-activedescendant', el.id);
					if (el.scrollIntoView) el.scrollIntoView({ block: 'nearest' });
				}
			});
			active = n;
		}

		function message(text) {
			var m = document.createElement('div');
			m.className = 'imagint-sf__msg';
			m.textContent = text;
			box.appendChild(m);
		}

		function allUrl(q) {
			var u = new URL(root.getAttribute('data-home') || '/', window.location.href);
			u.searchParams.set('s', q);
			var types = (root.getAttribute('data-types') || '').split(',').filter(Boolean);
			if (types.length === 1) {
				u.searchParams.set('post_type', types[0]);
			} else {
				types.forEach(function (t) { u.searchParams.append('post_type[]', t); });
			}
			return u.toString();
		}

		function show(results, q) {
			var labels = {};
			try { labels = JSON.parse(root.getAttribute('data-labels') || '{}') || {}; } catch (e) { labels = {}; }
			var showType = !!root.getAttribute('data-labels');

			box.innerHTML = '';
			active = -1;

			if (!results.length) {
				var empty = root.getAttribute('data-empty');
				if (empty) {
					message(empty);
					open();
				} else {
					close();
				}
				return;
			}

			results.forEach(function (r, i) {
				var a = document.createElement('a');
				a.className = 'imagint-sf__item';
				a.href = r.url;
				a.id = root.id + '-opt-' + i;
				a.setAttribute('role', 'option');
				a.setAttribute('aria-selected', 'false');

				var t = document.createElement('span');
				t.className = 'imagint-sf__title';
				t.textContent = decode(r.title || '') || r.url;
				a.appendChild(t);

				if (showType && r.subtype) {
					var k = document.createElement('span');
					k.className = 'imagint-sf__type';
					k.textContent = labels[r.subtype] || r.subtype;
					a.appendChild(k);
				}
				box.appendChild(a);
			});

			var all = root.getAttribute('data-all');
			if (all) {
				var more = document.createElement('a');
				more.className = 'imagint-sf__all';
				more.href = allUrl(q);
				more.textContent = all;
				box.appendChild(more);
			}
			open();
		}

		function search(q) {
			var u = new URL(root.getAttribute('data-rest'), window.location.href);
			u.searchParams.set('search', q);
			u.searchParams.set('per_page', root.getAttribute('data-count') || '5');
			var types = root.getAttribute('data-types');
			if (types) {
				u.searchParams.set('type', 'post');
				u.searchParams.set('subtype', types);
			}

			var mine = ++seq;
			if (controller && controller.abort) controller.abort();
			controller = window.AbortController ? new AbortController() : null;

			fetch(u.toString(), { credentials: 'same-origin', signal: controller ? controller.signal : undefined })
				.then(function (r) { return r.ok ? r.json() : []; })
				.then(function (data) {
					if (mine !== seq) return;
					show(Array.isArray(data) ? data : [], q);
				})
				.catch(function () {
					// REST blocked or request cancelled: the form still works as a normal search.
				});
		}

		if (live) {
			var min = parseInt(root.getAttribute('data-min'), 10) || 2;

			input.addEventListener('input', function () {
				var q = input.value.trim();
				clearTimeout(timer);
				if (q.length < min) {
					seq++;
					close();
					return;
				}
				timer = setTimeout(function () { search(q); }, 250);
			});

			input.addEventListener('keydown', function (e) {
				if (box.hidden) return;
				if (e.key === 'ArrowDown') {
					e.preventDefault();
					setActive(active + 1);
				} else if (e.key === 'ArrowUp') {
					e.preventDefault();
					setActive(active - 1);
				} else if (e.key === 'Escape') {
					close();
				} else if (e.key === 'Enter' && active > -1) {
					var list = items();
					if (list[active]) {
						e.preventDefault();
						window.location.href = list[active].href;
					}
				}
			});

			input.addEventListener('focus', function () {
				if (input.value.trim().length >= min && !box.children.length) {
					search(input.value.trim());
				} else if (box.children.length) {
					open();
				}
			});

			document.addEventListener('click', function (e) {
				if (!root.contains(e.target)) close();
			});
		}

		if (clear) {
			clear.addEventListener('click', function () {
				input.value = '';
				syncClear();
				if (live) { seq++; close(); }
				input.focus();
			});
		}
	}

	function boot() {
		Array.prototype.forEach.call(document.querySelectorAll('.imagint-sf'), init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}

	// Elementor editor: runs each time the widget is (re)rendered in the preview.
	function hookElementor() {
		elementorFrontend.hooks.addAction('frontend/element_ready/imagint_search_form.default', function ($scope) {
			var el = $scope && $scope[0] ? $scope[0].querySelector('.imagint-sf') : null;
			init(el);
		});
	}

	if (window.elementorFrontend && elementorFrontend.hooks) {
		hookElementor();
	} else if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', hookElementor);
	}
})();
