/**
 * Imagint animation presets: the box at the top of the Stagger Children / Stagger Items,
 * Hover Effects and Animated Gradient sections. Save the current setup, apply a saved one,
 * or copy / paste it as text (also between sites).
 */
(function () {
	'use strict';

	var config = window.imagintPresets;
	if (!config) return;
	var t = config.i18n;
	var presets = config.presets || [];
	var PREFIX = { stagger: 'imagint_isg_', hover: 'imagint_hfx_', gradient: 'imagint_iag_' };
	var STORE = 'imagintPresetClipboard';

	function selected() {
		var el = window.elementor;
		var list = el && el.selection && el.selection.getElements ? el.selection.getElements() : [];
		if (!list.length && el && el.getPanelView) {
			var view = el.getPanelView().getCurrentPageView();
			var edited = view && view.getOption && view.getOption('editedElementView');
			if (edited) list = [edited.getContainer()];
		}
		return list;
	}

	/** The control names of this type that the element really has. */
	function keys(container, type) {
		return Object.keys(container.settings.controls || {}).filter(function (key) {
			return key.indexOf(PREFIX[type]) === 0 && key !== PREFIX[type] + 'presets';
		});
	}

	function read(container, type) {
		var all = container.settings.toJSON();
		var refs = all.__globals__ || {};
		var data = { imagintPreset: 1, type: type, settings: {}, globals: {} };
		keys(container, type).forEach(function (key) {
			if (all[key] !== undefined) data.settings[key] = all[key];
			if (refs[key]) data.globals[key] = refs[key];
		});
		return data;
	}

	/** Sets the whole group: anything the preset does not mention goes back to its default. */
	function apply(data) {
		var list = selected();
		var done = false;
		list.forEach(function (container) {
			var names = keys(container, data.type);
			if (!names.length) return;
			var controls = container.settings.controls;
			var refs = container.settings.get('__globals__') || {};
			var next = {};
			names.forEach(function (key) {
				var value = Object.prototype.hasOwnProperty.call(data.settings, key) ? data.settings[key] : controls[key].default;
				if (value === undefined) value = '';
				next[key] = value && typeof value === 'object' ? JSON.parse(JSON.stringify(value)) : value;
			});
			names.forEach(function (key) {
				if (refs[key]) {
					var off = {};
					off[key] = '';
					window.$e.run('document/globals/disable', { container: container, settings: off });
				}
			});
			window.$e.run('document/elements/settings', { container: container, settings: next, options: { external: true } });
			names.forEach(function (key) {
				if (data.globals && data.globals[key]) {
					var on = {};
					on[key] = data.globals[key];
					window.$e.run('document/globals/enable', { container: container, settings: on });
				}
			});
			done = true;
		});
		return done;
	}

	function parse(text, type) {
		try {
			var data = JSON.parse(text);
			if (data && data.imagintPreset === 1 && data.type === type && data.settings && typeof data.settings === 'object') return data;
		} catch (e) { /* not our text */ }
		return null;
	}

	function post(action, fields, done, fail) {
		var body = new window.URLSearchParams(Object.assign({ action: action, nonce: config.nonce }, fields));
		window.fetch(config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(function (r) {
				if (!r || !r.success) return fail(r && typeof r.data === 'string' ? r.data : t.failed);
				presets = r.data;
				done();
			})
			.catch(function () { fail(t.failed); });
	}

	function make(tag, cls, text) {
		var el = document.createElement(tag);
		if (cls) el.className = cls;
		if (text) el.textContent = text;
		if (tag === 'button') {
			el.type = 'button';
			el.className += ' elementor-button';
		}
		return el;
	}

	function fill(select, type) {
		var current = select.value;
		select.textContent = '';
		select.appendChild(new window.Option(t.choose, ''));
		presets.forEach(function (p) {
			if (p.type === type) select.appendChild(new window.Option(p.name, p.id));
		});
		select.value = current;
		if (select.selectedIndex < 0) select.value = '';
	}

	function build(box) {
		var type = box.getAttribute('data-type');
		if (!PREFIX[type]) return;
		box.setAttribute('data-ready', '1');

		var message = make('div', 'ip-msg elementor-control-field-description');
		function say(text) { message.textContent = text; }
		function row() {
			var el = make('div', 'ip-row');
			for (var i = 0; i < arguments.length; i++) el.appendChild(arguments[i]);
			box.appendChild(el);
			return el;
		}

		var select = make('select', 'ip-list');
		var use = make('button', 'ip-apply', t.apply);
		var remove = make('button', 'ip-delete', t.remove);
		remove.hidden = !config.canManage;
		fill(select, type);
		row(select, use, remove);

		function chosen() {
			return presets.filter(function (p) { return p.id === select.value; })[0];
		}
		function disarm() {
			remove.removeAttribute('data-armed');
			remove.textContent = t.remove;
		}
		select.addEventListener('change', disarm);
		use.addEventListener('click', function () {
			var p = chosen();
			if (p) say(apply(p) ? t.applied : t.failed);
		});
		remove.addEventListener('click', function () {
			var p = chosen();
			if (!p) return;
			if (!remove.hasAttribute('data-armed')) {
				remove.setAttribute('data-armed', '1');
				remove.textContent = t.confirm;
				return;
			}
			disarm();
			post('imagint_preset_delete', { id: p.id }, function () {
				fill(select, type);
				say(t.deleted);
			}, say);
		});

		if (config.canManage) {
			var name = make('input', 'ip-name');
			name.type = 'text';
			name.maxLength = 60;
			name.placeholder = t.name;
			var save = make('button', 'ip-save', t.save);
			row(name, save);
			save.addEventListener('click', function () {
				var container = selected()[0];
				if (!container || !name.value.trim()) {
					name.focus();
					return;
				}
				var data = read(container, type);
				post('imagint_preset_save', {
					type: type,
					name: name.value.trim(),
					settings: JSON.stringify(data.settings),
					globals: JSON.stringify(data.globals)
				}, function () {
					fill(select, type);
					name.value = '';
					say(t.saved);
				}, say);
			});
		}

		var copy = make('button', 'ip-copy', t.copy);
		var paste = make('button', 'ip-paste', t.paste);
		row(copy, paste);
		var area = make('textarea', 'ip-text');
		area.placeholder = t.pasteBox;
		area.hidden = true;
		box.appendChild(area);
		box.appendChild(message);

		copy.addEventListener('click', function () {
			var container = selected()[0];
			if (!container) return;
			var text = JSON.stringify(read(container, type));
			try { window.localStorage.setItem(STORE + type, text); } catch (e) { /* private window */ }
			function byHand() {
				area.hidden = false;
				area.value = text;
				area.select();
				say(t.copyHand);
			}
			if (!window.navigator.clipboard) return byHand();
			window.navigator.clipboard.writeText(text).then(function () { say(t.copied); }, byHand);
		});
		var use2 = make('button', 'ip-apply-text', t.apply);
		use2.hidden = true;
		box.insertBefore(use2, message);
		paste.addEventListener('click', function () {
			area.hidden = use2.hidden = false;
			// Pre-filled with what was last copied on this site; Ctrl+V replaces it.
			try { area.value = window.localStorage.getItem(STORE + type) || ''; } catch (e) { area.value = ''; }
			area.focus();
			area.select();
		});
		use2.addEventListener('click', function () {
			var data = parse(area.value.trim(), type);
			if (!data) return say(t.bad);
			area.hidden = use2.hidden = true;
			say(apply(data) ? t.applied : t.failed);
		});
	}

	function scan() {
		Array.prototype.forEach.call(document.querySelectorAll('.imagint-presets:not([data-ready])'), build);
	}

	new window.MutationObserver(scan).observe(document.body, { childList: true, subtree: true });
	scan();
})();
