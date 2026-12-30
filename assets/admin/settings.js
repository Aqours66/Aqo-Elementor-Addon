/**
 * Elementor Addon: tabs of the Settings and WooCommerce screens.
 * Without JavaScript the tabs are normal links (?tab=...) and still work.
 */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
	}

	ready(function () {
		var bar = document.getElementById('eaa-settings-tabs');
		if (!bar) { return; }

		var tabs = Array.prototype.slice.call(bar.querySelectorAll('.eaa-tab'));
		var panes = Array.prototype.slice.call(document.querySelectorAll('.eaa-wrap .eaa-pane[data-pane]'));
		var actions = document.getElementById('eaa-main-actions');
		var fields = document.querySelectorAll('.eaa-settings-tab-field');

		function show(name, updateUrl) {
			var found = false;
			tabs.forEach(function (t) {
				var on = t.getAttribute('data-tab') === name;
				if (on) { found = true; }
				t.classList.toggle('is-active', on);
				t.setAttribute('aria-selected', on ? 'true' : 'false');
				t.setAttribute('tabindex', on ? '0' : '-1');
			});
			if (!found) { return; }
			panes.forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== name; });
			// Tabs marked data-nosave have their own buttons; the shared Save button belongs to the others.
			if (actions) {
				tabs.forEach(function (t) {
					if (t.getAttribute('data-tab') === name) { actions.hidden = t.getAttribute('data-nosave') === '1'; }
				});
			}
			Array.prototype.forEach.call(fields, function (f) { f.value = name; });
			if (updateUrl && window.history && window.history.replaceState) {
				try {
					var url = new URL(window.location.href);
					url.searchParams.set('tab', name);
					url.hash = '';
					window.history.replaceState(null, '', url.toString());
				} catch (err) { /* old browser: the tab still switches */ }
			}
		}

		tabs.forEach(function (t, i) {
			t.addEventListener('click', function (e) {
				e.preventDefault();
				show(t.getAttribute('data-tab'), true);
			});
			// Arrow keys move between tabs, as on any tab list.
			t.addEventListener('keydown', function (e) {
				var next = null;
				if (e.key === 'ArrowRight') { next = tabs[(i + 1) % tabs.length]; }
				if (e.key === 'ArrowLeft') { next = tabs[(i - 1 + tabs.length) % tabs.length]; }
				if (!next) { return; }
				e.preventDefault();
				next.focus();
				show(next.getAttribute('data-tab'), true);
			});
		});

		// Settings screen: one grouped, searchable menu for every card, one card at a time.
		// Without JavaScript the tabs stay and every card shows, one under the other.
		var form = document.querySelector('.eaa-settings[data-sections]');
		if (form) {
			var items = [];
			var groups = {};
			var wrap = bar.parentNode;
			var shell = document.createElement('div');
			var side = document.createElement('div');
			var main = document.createElement('div');
			var search = document.createElement('input');
			var nav = document.createElement('nav');
			shell.className = 'eaa-shell';
			side.className = 'eaa-sidenav';
			main.className = 'eaa-shell-main';
			search.type = 'search';
			search.placeholder = form.getAttribute('data-search');
			search.setAttribute('aria-label', search.placeholder);
			nav.setAttribute('aria-label', bar.querySelector('.eaa-tabs').getAttribute('aria-label'));

			var open = function (item, updateUrl) {
				show(item.pane, updateUrl);
				items.forEach(function (o) {
					o.card.classList.toggle('is-section-off', o !== item);
					o.button.setAttribute('aria-current', o === item ? 'true' : 'false');
				});
				// Remembered so that saving returns to the same section.
				try { window.sessionStorage.setItem('eaaSection:' + item.pane, String(item.index)); } catch (err) { /* storage blocked */ }
			};

			panes.forEach(function (pane) {
				var name = pane.getAttribute('data-pane');
				Array.prototype.slice.call(pane.querySelectorAll(':scope > .eaa-card')).forEach(function (card, index) {
					var group = card.getAttribute('data-group');
					if (!groups[group]) {
						groups[group] = document.createElement('div');
						var heading = document.createElement('p');
						heading.textContent = group;
						groups[group].appendChild(heading);
						nav.appendChild(groups[group]);
					}
					var button = document.createElement('button');
					button.type = 'button';
					button.textContent = card.querySelector('h2').textContent.trim();
					var item = { card: card, button: button, pane: name, index: index, group: group };
					button.addEventListener('click', function () { open(item, true); });
					groups[group].appendChild(button);
					items.push(item);
				});
			});

			// Tools (the group of the last card) goes to the bottom of the menu.
			if (items.length) { nav.appendChild(groups[items[items.length - 1].group]); }

			var filter = function () {
				var q = search.value.trim().toLowerCase();
				items.forEach(function (o) { o.button.hidden = o.card.textContent.toLowerCase().indexOf(q) === -1; });
				Object.keys(groups).forEach(function (g) {
					groups[g].hidden = !items.some(function (o) { return o.group === g && !o.button.hidden; });
				});
			};
			search.addEventListener('input', filter);
			search.addEventListener('keydown', function (e) {
				if (e.key !== 'Enter') { return; }
				e.preventDefault();
				var first = items.filter(function (o) { return !o.button.hidden; })[0];
				if (first) { open(first, true); }
			});

			// Put the menu beside everything that follows the tab bar (forms and the backup pane).
			side.appendChild(search);
			side.appendChild(nav);
			shell.appendChild(side);
			shell.appendChild(main);
			while (bar.nextElementSibling && !bar.nextElementSibling.classList.contains('eaa-footnote')) {
				main.appendChild(bar.nextElementSibling);
			}
			wrap.insertBefore(shell, bar.nextSibling);
			bar.hidden = true;

			// A field with a bad value may sit in a hidden section: show it,
			// otherwise the browser refuses to save and says nothing.
			var revealed = false;
			form.addEventListener('invalid', function (e) {
				if (revealed) { return; }
				revealed = true;
				window.setTimeout(function () { revealed = false; }, 0);
				items.forEach(function (o) {
					if (o.card.contains(e.target)) { open(o, true); }
				});
			}, true);
		}

		// Old links such as ...-settings#eaa-backup open the matching tab.
		var current = bar.querySelector('.eaa-tab.is-active');
		var start = window.location.hash === '#eaa-backup' ? 'backup' : (current ? current.getAttribute('data-tab') : 'general');
		show(start, false);

		if (form) {
			var tab = window.location.hash === '#eaa-backup' ? 'backup' : start;
			var saved = 0;
			try { saved = parseInt(window.sessionStorage.getItem('eaaSection:' + tab), 10) || 0; } catch (err) { /* storage blocked */ }
			var inTab = items.filter(function (o) { return o.pane === tab; });
			if (inTab.length) { open(inTab[saved] || inTab[0], false); }
		}
	});
})();


/* Page preloader: "Choose image" opens the media library and fills the logo field. */
(function () {
	'use strict';
	document.addEventListener('click', function (e) {
		var btn = e.target && e.target.closest ? e.target.closest('.eaa-pick-image') : null;
		if (!btn || !window.wp || !window.wp.media) {
			return;
		}
		e.preventDefault();
		var input = document.getElementById(btn.getAttribute('data-target'));
		if (!input) {
			return;
		}
		var frame = window.wp.media({ multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			var file = frame.state().get('selection').first().toJSON();
			input.value = file.url;
		});
		frame.open();
	});
})();
