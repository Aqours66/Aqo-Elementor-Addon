/**
 * Elementor Addon: Widgets manager screen.
 * Tabs, search, category chips, On/Off filter, tile grid with a detail panel, bulk switches, live counts and an unsaved-changes bar.
 * Without JavaScript the page still works: tabs are normal links and every switch submits.
 */
(function () {
	'use strict';

	var cfg = window.EAAAdmin || {};

	function ready(fn) {
		if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
	}

	ready(function () {
		var form = document.getElementById('eaa-manager-form');
		if (!form) { return; }

		var panes = form.querySelectorAll('.eaa-pane');
		var tabs = form.querySelectorAll('.eaa-tab');
		var tabField = document.getElementById('eaa-tab-field');
		var search = document.getElementById('eaa-search');
		var segBtns = form.querySelectorAll('.eaa-seg-btn[data-status]');
		var bulkBtns = form.querySelectorAll('[data-bulk]');
		var emptyMsg = form.querySelector('.eaa-empty');
		var status = form.querySelector('.eaa-savebar-status');
		var savebar = form.querySelector('.eaa-savebar');
		var statusFilter = 'all';
		var catFilter = 'all';
		var catBar = form.querySelector('.eaa-cats');
		var catBtns = form.querySelectorAll('.eaa-cat');
		var submitting = false;

		function activePane() {
			var found = null;
			Array.prototype.forEach.call(panes, function (p) { if (!p.hidden) { found = p; } });
			return found || panes[0];
		}

		function rowsOf(pane) {
			return pane.querySelectorAll('.eaa-row');
		}

		function rowCheckbox(row) {
			return row.querySelector('input[type="checkbox"]');
		}

		/* ---- Filtering (search + category + On/Off) ---- */
		function rowMatches(row, q, withCat) {
			var cb = rowCheckbox(row);
			var main = row.querySelector('.eaa-row-main');
			var text = row.eaaText || (main ? main.textContent.toLowerCase() : '');
			var okText = q === '' || text.indexOf(q) !== -1;
			var okStatus = statusFilter === 'all' || (statusFilter === 'unused' ? row.getAttribute('data-used') === '0' : cb.checked === (statusFilter === 'on'));
			var rowCat = row.getAttribute('data-cat');
			var okCat = !withCat || catFilter === 'all' || !rowCat || rowCat === catFilter;
			return okText && okStatus && okCat;
		}

		// Chip numbers show how many widgets that category has for the current search and On/Off filter.
		function updateChips(pane, q) {
			if (!catBar) { return; }
			var counts = { all: 0 };
			Array.prototype.forEach.call(rowsOf(pane), function (row) {
				var key = row.getAttribute('data-cat');
				if (!key || !rowMatches(row, q, false)) { return; }
				counts.all++;
				counts[key] = (counts[key] || 0) + 1;
			});
			Array.prototype.forEach.call(catBtns, function (btn) {
				var key = btn.getAttribute('data-cat');
				var n = counts[key] || 0;
				var badge = btn.querySelector('[data-cat-count]');
				if (badge) { badge.textContent = String(n); }
				btn.classList.toggle('is-empty', n === 0 && key !== catFilter);
			});
		}

		function applyFilter() {
			var pane = activePane();
			var q = search ? search.value.trim().toLowerCase() : '';
			var anyVisible = false;
			var isWidgets = pane.getAttribute('data-pane') === 'widgets';

			if (catBar) { catBar.hidden = !isWidgets; }
			var unused = form.querySelector('[data-status="unused"]');
			if (unused) { unused.hidden = !isWidgets; }

			Array.prototype.forEach.call(rowsOf(pane), function (row) {
				row.hidden = !rowMatches(row, q, isWidgets);
				if (!row.hidden) { anyVisible = true; }
			});

			Array.prototype.forEach.call(pane.querySelectorAll('.eaa-list-group'), function (group) {
				var visible = group.querySelectorAll('.eaa-row:not([hidden])').length;
				group.hidden = visible === 0;
			});

			if (isWidgets) {
				updateChips(pane, q);
				if (!selected || selected.hidden) { select(wide && wide.matches ? pane.querySelector('.eaa-row:not([hidden])') : null); }
			}
			if (emptyMsg) { emptyMsg.hidden = anyVisible; }
		}

		/* ---- Counts and unsaved changes ---- */
		function setOff(row, off) {
			row.classList.toggle('is-off', off);
			if (row.eaaDetail) { row.eaaDetail.classList.toggle('is-off', off); }
		}

		function updateCounts() {
			Array.prototype.forEach.call(panes, function (pane) {
				var all = rowsOf(pane).length;
				var on = 0;
				Array.prototype.forEach.call(rowsOf(pane), function (row) {
					if (rowCheckbox(row).checked) { on++; }
				});
				var tabCount = form.querySelector('[data-count-for="' + pane.getAttribute('data-pane') + '"]');
				if (tabCount) { tabCount.textContent = on + '/' + all; }

				Array.prototype.forEach.call(pane.querySelectorAll('.eaa-list-group'), function (group) {
					var rows = group.querySelectorAll('.eaa-row');
					var gOn = 0;
					Array.prototype.forEach.call(rows, function (row) { if (rowCheckbox(row).checked) { gOn++; } });
					var badge = group.querySelector('[data-group-count]');
					if (badge) {
						badge.textContent = gOn + '/' + rows.length;
						badge.classList.toggle('is-partial', gOn !== rows.length);
					}
				});
			});
		}

		function dirtyCount() {
			var n = 0;
			Array.prototype.forEach.call(form.querySelectorAll('.eaa-row input[type="checkbox"]'), function (cb) {
				if (cb.checked !== (cb.getAttribute('data-initial') === '1')) { n++; }
			});
			return n;
		}

		function updateStatus() {
			var n = dirtyCount();
			if (status) {
				if (n === 0) { status.textContent = cfg.none || 'No changes yet'; }
				else if (n === 1) { status.textContent = cfg.changes_1 || '1 unsaved change'; }
				else { status.textContent = (cfg.changes_n || '%d unsaved changes').replace('%d', String(n)); }
			}
			if (savebar) { savebar.classList.toggle('has-changes', n > 0); }
		}

		form.addEventListener('change', function (e) {
			var cb = e.target;
			if (!cb || cb.type !== 'checkbox') { return; }
			var row = cb.closest('.eaa-row');
			if (row) { setOff(row, !cb.checked); }
			updateCounts();
			updateStatus();
		});

		/* ---- Tabs ---- */
		function showTab(name, pushUrl) {
			Array.prototype.forEach.call(panes, function (p) {
				p.hidden = p.getAttribute('data-pane') !== name;
			});
			Array.prototype.forEach.call(tabs, function (t) {
				var on = t.getAttribute('data-tab') === name;
				t.classList.toggle('is-active', on);
				t.setAttribute('aria-selected', on ? 'true' : 'false');
			});
			if (tabField) { tabField.value = name; }
			if (pushUrl && window.history && window.history.replaceState) {
				try {
					var url = new URL(window.location.href);
					if (name === 'widgets') { url.searchParams.delete('tab'); } else { url.searchParams.set('tab', name); }
					window.history.replaceState(null, '', url.toString());
				} catch (err) { /* old browser: the tab still switches */ }
			}
			applyFilter();
		}

		Array.prototype.forEach.call(tabs, function (t) {
			t.addEventListener('click', function (e) {
				e.preventDefault();
				showTab(t.getAttribute('data-tab'), true);
			});
		});

		/* ---- Search, filter, bulk ---- */
		if (search) { search.addEventListener('input', applyFilter); }

		Array.prototype.forEach.call(segBtns, function (btn) {
			btn.addEventListener('click', function () {
				statusFilter = btn.getAttribute('data-status');
				Array.prototype.forEach.call(segBtns, function (b) { b.classList.toggle('is-active', b === btn); });
				applyFilter();
			});
		});

		Array.prototype.forEach.call(catBtns, function (btn) {
			btn.addEventListener('click', function () {
				catFilter = btn.getAttribute('data-cat');
				Array.prototype.forEach.call(catBtns, function (b) {
					var on = b === btn;
					b.classList.toggle('is-active', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				applyFilter();
			});
		});

		/* ---- Detail panel: beside the grid on wide screens, inside the tile on narrow ones ---- */
		var panel = form.querySelector('.eaa-detail');
		var wide = window.matchMedia ? window.matchMedia('(min-width: 1200px)') : null;
		var widgetRows = form.querySelectorAll('.eaa-pane[data-pane="widgets"] .eaa-row');
		var selected = null;

		function place() {
			Array.prototype.forEach.call(widgetRows, function (row) {
				var beside = row === selected && wide && wide.matches;
				(beside ? panel : row.eaaMain).appendChild(row.eaaDetail);
			});
			panel.hidden = !(selected && wide && wide.matches);
		}

		function select(row) {
			if (selected) {
				selected.classList.remove('is-selected');
				selected.eaaMain.setAttribute('aria-pressed', 'false');
			}
			selected = row;
			if (row) {
				row.classList.add('is-selected');
				row.eaaMain.setAttribute('aria-pressed', 'true');
				panel.querySelector('h2').textContent = row.querySelector('.eaa-row-name').textContent;
			}
			place();
		}

		if (panel) {
			form.classList.add('has-panel');
			Array.prototype.forEach.call(widgetRows, function (row) {
				row.eaaMain = row.querySelector('.eaa-row-main');
				row.eaaDetail = row.querySelector('.eaa-row-detail');
				row.eaaText = row.eaaMain.textContent.toLowerCase();
				row.eaaMain.setAttribute('role', 'button');
				row.eaaMain.setAttribute('tabindex', '0');
				row.eaaMain.setAttribute('aria-pressed', 'false');
				function open(e) {
					// Links and "How to use it" inside an expanded tile keep working.
					if (e.target.closest('.eaa-row-detail')) { return; }
					e.preventDefault();
					select(row);
				}
				row.eaaMain.addEventListener('click', open);
				row.eaaMain.addEventListener('keydown', function (e) {
					if (e.key === 'Enter' || e.key === ' ') { open(e); }
				});
			});
			if (wide && wide.addEventListener) { wide.addEventListener('change', place); }
		}

		Array.prototype.forEach.call(bulkBtns, function (btn) {
			btn.addEventListener('click', function () {
				var turnOn = btn.getAttribute('data-bulk') === 'on';
				Array.prototype.forEach.call(rowsOf(activePane()), function (row) {
					if (row.hidden) { return; }
					var cb = rowCheckbox(row);
					if (cb.checked !== turnOn) {
						cb.checked = turnOn;
						setOff(row, !turnOn);
					}
				});
				updateCounts();
				updateStatus();
			});
		});

		/* ---- "Used on" popovers: one open at a time, close on outside click or Escape ---- */
		var popovers = form.querySelectorAll('.eaa-usage');
		Array.prototype.forEach.call(popovers, function (d) {
			d.addEventListener('toggle', function () {
				if (!d.open) { return; }
				Array.prototype.forEach.call(popovers, function (o) { if (o !== d) { o.open = false; } });
			});
		});
		document.addEventListener('click', function (e) {
			if (e.target.closest && e.target.closest('.eaa-usage')) { return; }
			Array.prototype.forEach.call(popovers, function (o) { o.open = false; });
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				Array.prototype.forEach.call(popovers, function (o) { o.open = false; });
			}
		});

		/* ---- Leave warning ---- */
		form.addEventListener('submit', function () { submitting = true; });
		window.addEventListener('beforeunload', function (e) {
			if (submitting || dirtyCount() === 0) { return; }
			e.preventDefault();
			e.returnValue = cfg.unsaved || '';
		});

		updateCounts();
		updateStatus();

		/* ---- Search sent from the Dashboard (?q=) ---- */
		var sent = new URL(window.location.href).searchParams.get('q');
		if (search && sent) { search.value = sent; }
		applyFilter();
		// Nothing among the widgets: the match may be an extension.
		if (sent && emptyMsg && !emptyMsg.hidden) { showTab('extensions', true); }
	});
})();
