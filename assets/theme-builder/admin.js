/* Theme Builder: the "Display on" rows and the type-dependent options. */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var box = document.querySelector('.imagint-tb');
		if (!box) return;

		var rows = box.querySelector('.imagint-tb-rows');
		var tpl = box.querySelector('.imagint-tb-row-template');
		var addBtn = box.querySelector('.imagint-tb-add');
		var typeSel = box.querySelector('#imagint_tb_type');
		var headerOnly = box.querySelectorAll('.imagint-tb-header-only');
		var condOnly = box.querySelectorAll('.imagint-tb-cond-only');
		var loopOnly = box.querySelectorAll('.imagint-tb-loop-only');
		var singleOnly = box.querySelectorAll('.imagint-tb-single-only');
		var productOnly = box.querySelectorAll('.imagint-tb-product-only');
		var sectionOnly = box.querySelectorAll('.imagint-tb-section-only');
		var previewOnly = box.querySelectorAll('.imagint-tb-preview-only');
		var popupOnly = box.querySelectorAll('.imagint-tb-popup-only');
		var searchOnly = box.querySelectorAll('.imagint-tb-search-only');
		var notFoundOnly = box.querySelectorAll('.imagint-tb-notfound-only');
		var prodCatOnly = box.querySelectorAll('.imagint-tb-prodcat-only');
		var authorOnly = box.querySelectorAll('.imagint-tb-author-only');
		var dateOnly = box.querySelectorAll('.imagint-tb-date-only');
		var popupFields = box.querySelectorAll('[data-show-for]');
		var scrollToggle = box.querySelector('.imagint-tb-scroll-toggle');
		var scrollOptions = box.querySelector('.imagint-tb-scroll-options');
		var idHelp = box.querySelector('.imagint-tb-idhelp');
		var typeHint = box.querySelector('.imagint-tb-type-hint');
		var counter = Date.now();

		function syncRow(row) {
			var sel = row.querySelector('.imagint-tb-loc');
			var picker = row.querySelector('.imagint-tb-picker');
			var opt = sel.options[sel.selectedIndex];
			if (picker) picker.style.display = opt && opt.getAttribute('data-ids') === '1' ? '' : 'none';
		}

		/* ---- Search picker (specific pages / terms) ---- */
		var cfg = window.ImagintTB || {};
		var timer = null;
		var reqId = 0;

		function getIds(row) {
			var v = row.querySelector('.imagint-tb-ids').value;
			return v.split(',').map(function (x) { return parseInt(x, 10); }).filter(function (x) { return x > 0; });
		}

		function setIds(row, list) {
			row.querySelector('.imagint-tb-ids').value = list.join(', ');
		}

		function closeResults(row) {
			var ul = row.querySelector('.imagint-tb-results');
			if (ul) { ul.hidden = true; ul.innerHTML = ''; }
		}

		function addChip(row, id, title) {
			var list = getIds(row);
			if (list.indexOf(id) !== -1) return;
			list.push(id);
			setIds(row, list);

			var chip = document.createElement('span');
			chip.className = 'imagint-tb-chip';
			chip.setAttribute('data-id', String(id));
			var t = document.createElement('span');
			t.className = 'imagint-tb-chip-t';
			t.textContent = title;
			var small = document.createElement('small');
			small.textContent = '#' + id;
			var x = document.createElement('button');
			x.type = 'button';
			x.className = 'imagint-tb-chip-x';
			x.setAttribute('aria-label', 'Remove');
			x.innerHTML = '&times;';
			chip.appendChild(t);
			chip.appendChild(document.createTextNode(' '));
			chip.appendChild(small);
			chip.appendChild(x);
			row.querySelector('.imagint-tb-chips').appendChild(chip);
		}

		function runSearch(row) {
			var input = row.querySelector('.imagint-tb-search');
			var ul = row.querySelector('.imagint-tb-results');
			var sel = row.querySelector('.imagint-tb-loc');
			if (!input || !ul || !cfg.ajax) return;
			var my = ++reqId;
			var url = cfg.ajax + '?action=imagint_tb_search&nonce=' + encodeURIComponent(cfg.nonce) +
				'&loc=' + encodeURIComponent(sel.value) + '&q=' + encodeURIComponent(input.value);
			fetch(url, { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (my !== reqId) return;
					var chosen = getIds(row);
					var items = (res && res.success && res.data ? res.data : []).filter(function (it) {
						return chosen.indexOf(it.id) === -1;
					});
					ul.innerHTML = '';
					if (!items.length) {
						var none = document.createElement('li');
						none.className = 'imagint-tb-none';
						none.textContent = cfg.noMatch || 'No results';
						ul.appendChild(none);
					} else {
						items.forEach(function (it) {
							var li = document.createElement('li');
							li.setAttribute('data-id', String(it.id));
							li.setAttribute('data-title', it.title);
							var b = document.createElement('strong');
							b.textContent = it.title;
							var m = document.createElement('small');
							m.textContent = it.meta || '';
							li.appendChild(b);
							li.appendChild(m);
							ul.appendChild(li);
						});
					}
					ul.hidden = false;
				})
				.catch(function () { closeResults(row); });
		}

		rows.addEventListener('focusin', function (e) {
			if (e.target.classList.contains('imagint-tb-search')) runSearch(e.target.closest('.imagint-tb-row'));
		});

		rows.addEventListener('input', function (e) {
			if (!e.target.classList.contains('imagint-tb-search')) return;
			var row = e.target.closest('.imagint-tb-row');
			clearTimeout(timer);
			timer = setTimeout(function () { runSearch(row); }, 250);
		});

		rows.addEventListener('keydown', function (e) {
			if (!e.target.classList.contains('imagint-tb-search')) return;
			var row = e.target.closest('.imagint-tb-row');
			if (e.key === 'Enter') {
				e.preventDefault(); // never submit the post form from the search box
				var first = row.querySelector('.imagint-tb-results li[data-id]');
				if (first) first.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
			} else if (e.key === 'Escape') {
				closeResults(row);
			}
		});

		// mousedown (not click) so it fires before the input loses focus.
		rows.addEventListener('mousedown', function (e) {
			var li = e.target.closest ? e.target.closest('.imagint-tb-results li[data-id]') : null;
			if (!li) return;
			e.preventDefault();
			var row = li.closest('.imagint-tb-row');
			addChip(row, parseInt(li.getAttribute('data-id'), 10), li.getAttribute('data-title') || '');
			var input = row.querySelector('.imagint-tb-search');
			input.value = '';
			closeResults(row);
			input.focus();
		});

		rows.addEventListener('focusout', function (e) {
			if (!e.target.classList.contains('imagint-tb-search')) return;
			var row = e.target.closest('.imagint-tb-row');
			setTimeout(function () { closeResults(row); }, 150);
		});

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && e.target.classList && e.target.classList.contains('imagint-tb-search')) e.preventDefault();
		}, true);

		function syncAll() {
			var any = false;
			Array.prototype.forEach.call(rows.querySelectorAll('.imagint-tb-row'), function (row) {
				syncRow(row);
				var sel = row.querySelector('.imagint-tb-loc');
				var opt = sel.options[sel.selectedIndex];
				if (opt && opt.getAttribute('data-ids') === '1') any = true;
			});
			if (idHelp) idHelp.style.display = any ? '' : 'none';
		}

		function syncType() {
			if (typeSel) {
				if (typeHint) {
					var chosen = typeSel.options[typeSel.selectedIndex];
					typeHint.textContent = chosen ? (chosen.getAttribute('data-hint') || '') : '';
				}
				Array.prototype.forEach.call(headerOnly, function (el) {
					el.style.display = typeSel.value === 'header' ? '' : 'none';
				});
				Array.prototype.forEach.call(condOnly, function (el) {
					// Loop items and sections are picked in a widget; Search Results, 404, Author and Date Archives and the WooCommerce Cart, Checkout, My Account and Thank You pages match by the page itself.
					el.style.display = ['loop-item', 'section', 'search', 'not-found', 'author-archive', 'date-archive', 'cart', 'checkout', 'my-account', 'order-received'].indexOf(typeSel.value) > -1 ? 'none' : '';
				});
				Array.prototype.forEach.call(loopOnly, function (el) {
					el.style.display = typeSel.value === 'loop-item' ? '' : 'none';
				});
				Array.prototype.forEach.call(sectionOnly, function (el) {
					el.style.display = typeSel.value === 'section' ? '' : 'none';
				});
				Array.prototype.forEach.call(singleOnly, function (el) {
					el.style.display = typeSel.value === 'single' ? '' : 'none';
				});
				Array.prototype.forEach.call(productOnly, function (el) {
					el.style.display = typeSel.value === 'single-product' ? '' : 'none';
				});
				Array.prototype.forEach.call(previewOnly, function (el) {
					el.style.display = (typeSel.value === 'loop-item' || typeSel.value === 'single' || typeSel.value === 'single-product') ? '' : 'none';
				});
				Array.prototype.forEach.call(searchOnly, function (el) {
					el.style.display = typeSel.value === 'search' ? '' : 'none';
				});
				Array.prototype.forEach.call(notFoundOnly, function (el) {
					el.style.display = typeSel.value === 'not-found' ? '' : 'none';
				});
				Array.prototype.forEach.call(prodCatOnly, function (el) {
					el.style.display = typeSel.value === 'product-category' ? '' : 'none';
				});
				Array.prototype.forEach.call(authorOnly, function (el) {
					el.style.display = typeSel.value === 'author-archive' ? '' : 'none';
				});
				Array.prototype.forEach.call(dateOnly, function (el) {
					el.style.display = typeSel.value === 'date-archive' ? '' : 'none';
				});
				Array.prototype.forEach.call(popupOnly, function (el) {
					el.style.display = typeSel.value === 'popup' ? '' : 'none';
				});
			}
		}

		/* Popup fields that belong to one trigger / one "how often" choice ("trigger:load", "freq:days"). */
		function syncPopup() {
			Array.prototype.forEach.call(popupFields, function (el) {
				var rule = (el.getAttribute('data-show-for') || '').split(':');
				var select = rule[0] === 'trigger' ? box.querySelector('#imagint_tb_popup_trigger') : box.querySelector('#imagint_tb_popup_freq');
				// A rule may list several values ("freq:days,confirm").
				el.style.display = !select || (rule[1] || '').split(',').indexOf(select.value) !== -1 ? '' : 'none';
			});
		}

		function syncScroll() {
			if (scrollToggle && scrollOptions) {
				scrollOptions.style.display = scrollToggle.checked ? '' : 'none';
			}
		}

		function addRow() {
			if (!tpl) return;
			var html = tpl.innerHTML.replace(/__i__/g, String(counter++));
			var holder = document.createElement('div');
			holder.innerHTML = html.trim();
			var row = holder.firstElementChild;
			if (row) {
				rows.appendChild(row);
				syncAll();
			}
		}

		rows.addEventListener('change', function (e) {
			if (e.target.classList.contains('imagint-tb-loc')) {
				// IDs of one kind (posts / a taxonomy) mean nothing for another, so start clean.
				var row = e.target.closest('.imagint-tb-row');
				setIds(row, []);
				row.querySelector('.imagint-tb-chips').innerHTML = '';
				row.querySelector('.imagint-tb-search').value = '';
				closeResults(row);
				syncAll();
			}
		});

		rows.addEventListener('click', function (e) {
			if (e.target.classList.contains('imagint-tb-chip-x')) {
				e.preventDefault();
				var chip = e.target.closest('.imagint-tb-chip');
				var crow = e.target.closest('.imagint-tb-row');
				var cid = parseInt(chip.getAttribute('data-id'), 10);
				setIds(crow, getIds(crow).filter(function (x) { return x !== cid; }));
				chip.remove();
				return;
			}
			if (e.target.classList.contains('imagint-tb-remove')) {
				e.preventDefault();
				var row = e.target.closest('.imagint-tb-row');
				if (row) row.remove();
				syncAll();
			}
		});

		if (addBtn) addBtn.addEventListener('click', addRow);
		if (typeSel) typeSel.addEventListener('change', syncType);
		if (scrollToggle) scrollToggle.addEventListener('change', syncScroll);
		Array.prototype.forEach.call(box.querySelectorAll('#imagint_tb_popup_trigger, #imagint_tb_popup_freq'), function (el) {
			el.addEventListener('change', syncPopup);
		});

		/* ---- Popup preset library: fills the form fields, nothing is saved until Update ---- */
		Array.prototype.forEach.call(box.querySelectorAll('.imagint-tb-preset'), function (card) {
			card.addEventListener('click', function () {
				var values = {};
				try { values = JSON.parse(card.getAttribute('data-values') || '{}'); } catch (err) { return; }
				Object.keys(values).forEach(function (key) {
					var field = box.querySelector('[name="imagint_tb_popup[' + key + ']"]');
					if (!field) return;
					if (field.type === 'checkbox') {
						field.checked = !!Number(values[key]);
					} else {
						field.value = String(values[key]);
					}
				});
				syncPopup();
				Array.prototype.forEach.call(box.querySelectorAll('.imagint-tb-preset'), function (c) {
					c.classList.toggle('is-active', c === card);
				});
				var status = box.querySelector('.imagint-tb-preset-status');
				if (status) {
					status.textContent = '\u201c' + card.querySelector('.imagint-tb-preset__name').textContent + '\u201d applied. Review the settings below, then click Update to save.';
				}
			});
		});

		/* ---- Loop item: single "preview post" picker ---- */
		var prevBox = box.querySelector('.imagint-tb-prev-picker');
		if (prevBox) {
			var pIn = prevBox.querySelector('.imagint-tb-search');
			var pUl = prevBox.querySelector('.imagint-tb-results');
			var pId = prevBox.querySelector('.imagint-tb-prev-id');
			var pChips = prevBox.querySelector('.imagint-tb-chips');
			var pType = box.querySelector('#imagint_tb_preview_pt');
			var pTimer = null;
			var pReq = 0;

			var pClose = function () { pUl.hidden = true; pUl.innerHTML = ''; };

			var pSet = function (id, title) {
				pId.value = id ? String(id) : '';
				pChips.innerHTML = '';
				if (!id) return;
				var chip = document.createElement('span');
				chip.className = 'imagint-tb-chip';
				chip.setAttribute('data-id', String(id));
				var t = document.createElement('span');
				t.className = 'imagint-tb-chip-t';
				t.textContent = title;
				var small = document.createElement('small');
				small.textContent = '#' + id;
				var x = document.createElement('button');
				x.type = 'button';
				x.className = 'imagint-tb-chip-x';
				x.setAttribute('aria-label', 'Remove');
				x.innerHTML = '&times;';
				chip.appendChild(t);
				chip.appendChild(document.createTextNode(' '));
				chip.appendChild(small);
				chip.appendChild(x);
				pChips.appendChild(chip);
			};

			var pSearch = function () {
				if (!cfg.ajax) return;
				var my = ++pReq;
				var url = cfg.ajax + '?action=imagint_tb_search&nonce=' + encodeURIComponent(cfg.nonce) +
					'&loc=singular_id&pt=' + encodeURIComponent(pType ? pType.value : '') + '&q=' + encodeURIComponent(pIn.value);
				fetch(url, { credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (res) {
						if (my !== pReq) return;
						var items = res && res.success && res.data ? res.data : [];
						pUl.innerHTML = '';
						if (!items.length) {
							var none = document.createElement('li');
							none.className = 'imagint-tb-none';
							none.textContent = cfg.noMatch || 'No results';
							pUl.appendChild(none);
						} else {
							items.forEach(function (it) {
								var li = document.createElement('li');
								li.setAttribute('data-id', String(it.id));
								li.setAttribute('data-title', it.title);
								var b = document.createElement('strong');
								b.textContent = it.title;
								var m = document.createElement('small');
								m.textContent = it.meta || '';
								li.appendChild(b);
								li.appendChild(m);
								pUl.appendChild(li);
							});
						}
						pUl.hidden = false;
					})
					.catch(pClose);
			};

			pIn.addEventListener('focus', pSearch);
			pIn.addEventListener('input', function () {
				clearTimeout(pTimer);
				pTimer = setTimeout(pSearch, 250);
			});
			pIn.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					var first = pUl.querySelector('li[data-id]');
					if (first) first.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
				} else if (e.key === 'Escape') {
					pClose();
				}
			});
			pIn.addEventListener('blur', function () { setTimeout(pClose, 150); });
			pUl.addEventListener('mousedown', function (e) {
				var li = e.target.closest ? e.target.closest('li[data-id]') : null;
				if (!li) return;
				e.preventDefault();
				pSet(parseInt(li.getAttribute('data-id'), 10), li.getAttribute('data-title') || '');
				pIn.value = '';
				pClose();
			});
			pChips.addEventListener('click', function (e) {
				if (e.target.classList.contains('imagint-tb-chip-x')) {
					e.preventDefault();
					pSet(0);
				}
			});
			// A post of another type no longer fits, so start clean.
			if (pType) pType.addEventListener('change', function () { pSet(0); pIn.value = ''; pClose(); });
		}

		syncAll();
		syncType();
		syncScroll();
		syncPopup();
	});
})();
