/**
 * Imagint Cookie Consent (front end).
 *
 * Reads the visitor's saved choice from one first-party cookie. With no valid choice it shows the
 * notice (banner, box or centred dialog); "Customize" opens the preferences dialog with one switch
 * per category. Nothing optional is ticked in advance, and "Reject all" is as easy to reach as
 * "Accept all".
 *
 * Until a category is allowed:
 *   - <script type="text/plain" data-imagint-consent="analytics"> stays inert, then runs (in order)
 *   - <iframe data-imagint-consent="marketing" data-src="..."> shows a notice instead of loading
 *
 * Public API: window.imagintConsent { get, has, open, acceptAll, rejectAll, set, onChange }
 * Events:     document "imagint:consent" (detail: { categories, source })
 * Triggers:   any element with the class imagint-cookie-settings, the attribute
 *             data-imagint-cookie-settings, or a link to #cookie-settings opens the preferences.
 *
 * Config comes from PHP as window.imagintCookieConsent (see extend-cookie-consent.php).
 */
(function () {
	'use strict';

	var cfg = window.imagintCookieConsent;
	if (!cfg || window.imagintConsent) {
		return;
	}

	var doc = document;
	var t = cfg.t || {};
	var cats = Array.isArray(cfg.cats) ? cfg.cats : [];
	var ids = cats.map(function (c) { return c.id; });
	var labels = {};
	cats.forEach(function (c) { labels[c.id] = c.label; });

	var state = null;          // { c: { id: bool }, t: ms } once the visitor has decided.
	var root = null;
	var panel = null;
	var fab = null;
	var lastFocus = null;
	var listeners = [];
	var uid = 'imagint-cc-' + Math.floor(Math.random() * 1e6);

	/* ------------------------------------------------------------------ cookie */

	function readCookie() {
		var name = cfg.name + '=';
		var parts = (doc.cookie || '').split(';');
		for (var i = 0; i < parts.length; i++) {
			var p = parts[i].replace(/^\s+/, '');
			if (p.indexOf(name) !== 0) {
				continue;
			}
			try {
				var data = JSON.parse(decodeURIComponent(p.slice(name.length)));
				var maxAge = (parseInt(cfg.days, 10) || 180) * 86400000;
				if (!data || typeof data !== 'object' || String(data.v) !== String(cfg.version) ||
					typeof data.t !== 'number' || Date.now() - data.t > maxAge || !data.c || typeof data.c !== 'object') {
					return null;
				}
				var c = {};
				ids.forEach(function (id) { c[id] = data.c[id] === 1 || data.c[id] === true; });
				return { c: c, t: data.t };
			} catch (e) {
				return null;
			}
		}
		return null;
	}

	function writeCookie(choices) {
		var c = {};
		ids.forEach(function (id) { c[id] = choices[id] ? 1 : 0; });
		var value = encodeURIComponent(JSON.stringify({ v: String(cfg.version), t: Date.now(), c: c }));
		var days = parseInt(cfg.days, 10) || 180;
		doc.cookie = cfg.name + '=' + value + '; path=/; max-age=' + (days * 86400) + '; SameSite=Lax' +
			(window.location.protocol === 'https:' ? '; Secure' : '');
	}

	/* ------------------------------------------------------------------ helpers */

	function el(tag, attrs, kids) {
		var n = doc.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'text') {
				n.textContent = attrs[k];
			} else if (attrs[k] !== null && attrs[k] !== undefined && attrs[k] !== false) {
				n.setAttribute(k, attrs[k] === true ? '' : attrs[k]);
			}
		});
		(kids || []).forEach(function (k) { if (k) { n.appendChild(k); } });
		return n;
	}

	function button(text, cls, onClick) {
		var b = el('button', { type: 'button', 'class': 'imagint-cc__btn ' + cls, text: text });
		b.addEventListener('click', onClick);
		return b;
	}

	function copy(c) {
		var o = { necessary: true };
		ids.forEach(function (id) { o[id] = !!(c && c[id]); });
		return o;
	}

	function has(cat) {
		if (cat === 'necessary') {
			return true;
		}
		return !!(state && state.c[cat] === true);
	}

	/* ------------------------------------------------------------------ gating */

	function runScripts(list) {
		var i = 0;
		(function next() {
			if (i >= list.length) {
				return;
			}
			var old = list[i++];
			old.setAttribute('data-imagint-consent-done', '1');
			var s = doc.createElement('script');
			for (var a = 0; a < old.attributes.length; a++) {
				var at = old.attributes[a];
				if (at.name !== 'type' && at.name !== 'data-imagint-consent' && at.name !== 'data-imagint-consent-done') {
					s.setAttribute(at.name, at.value);
				}
			}
			var src = old.getAttribute('src');
			if (src) {
				s.async = false;
				s.onload = next;
				s.onerror = next;
				s.src = src;
				old.parentNode.insertBefore(s, old.nextSibling);
				return;
			}
			s.text = old.text;
			old.parentNode.insertBefore(s, old.nextSibling);
			next();
		}());
	}

	function applyScripts() {
		var list = [];
		doc.querySelectorAll('script[type="text/plain"][data-imagint-consent]:not([data-imagint-consent-done])').forEach(function (s) {
			if (has(s.getAttribute('data-imagint-consent'))) {
				list.push(s);
			}
		});
		if (list.length) {
			runScripts(list);
		}
	}

	function applyEmbeds() {
		doc.querySelectorAll('[data-imagint-consent][data-src]').forEach(function (n) {
			if (n.tagName === 'SCRIPT') {
				return;
			}
			var cat = n.getAttribute('data-imagint-consent');
			if (has(cat)) {
				if (n.__imagintHolder && n.__imagintHolder.parentNode) {
					n.__imagintHolder.parentNode.removeChild(n.__imagintHolder);
				}
				n.style.display = n.__imagintDisplay || '';
				n.setAttribute('src', n.getAttribute('data-src'));
				n.removeAttribute('data-src');
				n.setAttribute('data-imagint-consent-done', '1');
				return;
			}
			if (n.__imagintHolder) {
				return;
			}
			n.__imagintDisplay = n.style.display;
			n.style.display = 'none';
			var label = String(labels[cat] || cat).toLowerCase();
			var holder = el('div', { 'class': 'imagint-cc-embed' }, [
				el('p', { text: String(t.blocked || 'This content needs %s cookies.').replace('%s', label) }),
				button(String(t.allow || 'Allow %s').replace('%s', label), 'imagint-cc__btn--solid', function () {
					var next = copy(state ? state.c : null);
					next[cat] = true;
					commit(next, 'embed');
				}),
			]);
			n.__imagintHolder = holder;
			n.parentNode.insertBefore(holder, n);
		});
	}

	function consentModeUpdate(c) {
		if (!cfg.gcm || typeof window.gtag !== 'function') {
			return;
		}
		var g = function (v) { return v ? 'granted' : 'denied'; };
		window.gtag('consent', 'update', {
			ad_storage: g(c.marketing),
			ad_user_data: g(c.marketing),
			ad_personalization: g(c.marketing),
			analytics_storage: g(c.analytics),
			functionality_storage: g(c.preferences),
			personalization_storage: g(c.preferences),
		});
	}

	/* ------------------------------------------------------------------ state changes */

	function announce(source) {
		var c = copy(state.c);
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push({ event: 'imagint_consent', imagint_consent: c, imagint_consent_source: source });
		try {
			doc.dispatchEvent(new CustomEvent('imagint:consent', { detail: { categories: c, source: source } }));
		} catch (e) { /* very old browsers: the API and dataLayer still work */ }
		listeners.slice().forEach(function (fn) {
			try { fn(c, source); } catch (e) { /* a faulty listener must not stop the others */ }
		});
	}

	/** Saves a choice made by the visitor and applies it. */
	function commit(choices, source) {
		var before = state ? state.c : null;
		var next = {};
		ids.forEach(function (id) { next[id] = !!choices[id]; });

		// A category that was running and is now switched off cannot be undone in place: reload.
		var needsReload = false;
		if (before) {
			ids.forEach(function (id) {
				if (before[id] && !next[id] && doc.querySelector('[data-imagint-consent="' + id + '"][data-imagint-consent-done]')) {
					needsReload = true;
				}
			});
		}

		writeCookie(next);
		state = { c: next, t: Date.now() };
		hide();
		applyScripts();
		applyEmbeds();
		consentModeUpdate(next);
		announce(source);
		showFab();

		if (needsReload) {
			window.location.reload();
		}
	}

	/* ------------------------------------------------------------------ interface */

	function isModal() {
		return !!root && (root.getAttribute('data-view') === 'prefs' || cfg.layout === 'modal');
	}

	function focusables() {
		return Array.prototype.slice.call(panel.querySelectorAll('button:not([disabled]), a[href], input:not([disabled])'));
	}

	function onKeydown(e) {
		if (!root || root.hidden) {
			return;
		}
		if (e.key === 'Escape' && root.getAttribute('data-view') === 'prefs') {
			e.preventDefault();
			back();
			return;
		}
		if (e.key === 'Tab' && isModal()) {
			var f = focusables();
			if (!f.length) {
				return;
			}
			var first = f[0];
			var last = f[f.length - 1];
			if (e.shiftKey && (doc.activeElement === first || doc.activeElement === panel)) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && doc.activeElement === last) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	function ensureRoot() {
		if (root) {
			return;
		}
		panel = el('div', { 'class': 'imagint-cc__panel', role: 'dialog', tabindex: '-1', 'data-lenis-prevent': true });
		root = el('div', { 'class': 'imagint-cc imagint-cc--' + cfg.layout, hidden: true }, [
			el('div', { 'class': 'imagint-cc__backdrop' }),
			panel,
		]);
		// First in the page, so keyboard and screen reader users meet it straight away.
		doc.body.insertBefore(root, doc.body.firstChild);
		doc.addEventListener('keydown', onKeydown);
	}

	function setModal(on) {
		panel.setAttribute('aria-modal', on ? 'true' : 'false');
		doc.documentElement.classList.toggle('imagint-cc-lock', !!on);
	}

	function policyLink() {
		if (!t.policyUrl) {
			return null;
		}
		return el('a', { 'class': 'imagint-cc__link', href: t.policyUrl, text: t.policy || 'Cookie policy' });
	}

	function showNotice() {
		ensureRoot();
		panel.textContent = '';
		root.setAttribute('data-view', 'notice');
		panel.setAttribute('data-view', 'notice');
		panel.setAttribute('aria-labelledby', uid + '-title');
		panel.setAttribute('aria-describedby', uid + '-text');

		var link = policyLink();
		var text = el('div', { 'class': 'imagint-cc__body' }, [
			el('h2', { id: uid + '-title', 'class': 'imagint-cc__title', text: t.title }),
			el('p', { id: uid + '-text', 'class': 'imagint-cc__text' }, [
				doc.createTextNode(t.message + (link ? ' ' : '')),
				link,
			]),
		]);
		var actions = el('div', { 'class': 'imagint-cc__actions' });
		if (cfg.reject) {
			actions.appendChild(button(t.reject, 'imagint-cc__btn--solid', function () { commit({}, 'banner'); }));
		}
		if (ids.length) {
			actions.appendChild(button(t.customize, 'imagint-cc__btn--ghost', function () { showPrefs(); }));
		}
		actions.appendChild(button(t.accept, 'imagint-cc__btn--solid', acceptAll));
		panel.appendChild(text);
		panel.appendChild(actions);

		root.hidden = false;
		setModal(cfg.layout === 'modal');
		if (cfg.layout === 'modal') {
			panel.focus();
		}
		hideFab();
	}

	function showPrefs() {
		ensureRoot();
		if (!lastFocus) {
			lastFocus = doc.activeElement;
		}
		panel.textContent = '';
		root.setAttribute('data-view', 'prefs');
		panel.setAttribute('data-view', 'prefs');
		panel.setAttribute('aria-labelledby', uid + '-ptitle');
		panel.removeAttribute('aria-describedby');

		var current = state ? state.c : {};
		var boxes = {};
		var list = el('div', { 'class': 'imagint-cc__cats' });

		function row(id, label, desc, locked) {
			var cid = uid + '-c-' + id;
			var did = uid + '-d-' + id;
			var input = null;
			if (!locked) {
				input = el('input', {
					type: 'checkbox', role: 'switch', id: cid, 'class': 'imagint-cc__switch',
					'aria-describedby': did, checked: !!current[id],
				});
				boxes[id] = input;
			}
			return el('div', { 'class': 'imagint-cc__cat' }, [
				el('div', { 'class': 'imagint-cc__cat-head' }, [
					locked ? el('span', { 'class': 'imagint-cc__cat-title', text: label }) : el('label', { 'class': 'imagint-cc__cat-title', 'for': cid, text: label }),
					locked ? el('span', { 'class': 'imagint-cc__always', text: t.always }) : input,
				]),
				el('p', { id: did, 'class': 'imagint-cc__cat-desc', text: desc }),
			]);
		}

		if (cfg.necessary) {
			list.appendChild(row('necessary', cfg.necessary.label, cfg.necessary.desc, true));
		}
		cats.forEach(function (c) { list.appendChild(row(c.id, c.label, c.desc, false)); });

		var head = el('div', { 'class': 'imagint-cc__prefs-head' }, [
			el('h2', { id: uid + '-ptitle', 'class': 'imagint-cc__title', text: t.prefsTitle }),
			el('button', { type: 'button', 'class': 'imagint-cc__close', 'aria-label': t.close, text: '\u00d7' }),
		]);
		head.lastChild.addEventListener('click', back);

		var link = policyLink();
		var intro = el('p', { 'class': 'imagint-cc__text' }, [doc.createTextNode(t.prefsIntro + (link ? ' ' : '')), link]);

		var actions = el('div', { 'class': 'imagint-cc__actions' });
		if (cfg.reject) {
			actions.appendChild(button(t.reject, 'imagint-cc__btn--ghost', function () { commit({}, 'preferences'); }));
		}
		actions.appendChild(button(t.save, 'imagint-cc__btn--ghost', function () {
			var chosen = {};
			ids.forEach(function (id) { chosen[id] = !!(boxes[id] && boxes[id].checked); });
			commit(chosen, 'preferences');
		}));
		actions.appendChild(button(t.accept, 'imagint-cc__btn--solid', acceptAll));

		panel.appendChild(head);
		panel.appendChild(intro);
		panel.appendChild(list);
		panel.appendChild(actions);

		root.hidden = false;
		setModal(true);
		hideFab();
		panel.focus();
	}

	function hide() {
		if (!root) {
			return;
		}
		root.hidden = true;
		setModal(false);
		if (lastFocus && lastFocus.focus && doc.contains(lastFocus)) {
			try { lastFocus.focus(); } catch (e) { /* element can no longer take focus */ }
		}
		lastFocus = null;
	}

	/** Back / close from the preferences: to the notice if nothing is saved yet, else close. */
	function back() {
		if (state) {
			hide();
			showFab();
		} else {
			showNotice();
		}
	}

	function showFab() {
		if (!cfg.fab) {
			return;
		}
		if (!fab) {
			fab = el('button', { type: 'button', 'class': 'imagint-cc-fab imagint-cc-fab--' + cfg.fabPos, 'aria-label': t.fab, title: t.fab });
			fab.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-4-4 4 4 0 0 1-4-4 2 2 0 0 1-2-2Zm-3 6.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm-1 6a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Zm6 1.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Z"/></svg>';
			fab.addEventListener('click', function () { openPrefs(); });
			doc.body.appendChild(fab);
		}
		fab.hidden = false;
	}

	function hideFab() {
		if (fab) {
			fab.hidden = true;
		}
	}

	function acceptAll() {
		var all = {};
		ids.forEach(function (id) { all[id] = true; });
		commit(all, 'banner');
	}

	function openPrefs() {
		lastFocus = doc.activeElement;
		showPrefs();
	}

	/* ------------------------------------------------------------------ triggers and API */

	doc.addEventListener('click', function (e) {
		var n = e.target && e.target.closest ? e.target.closest('.imagint-cookie-settings, [data-imagint-cookie-settings], a[href="#cookie-settings"]') : null;
		if (n) {
			e.preventDefault();
			openPrefs();
		}
	});

	window.imagintConsent = {
		/** The saved choice as { necessary, <category>: bool }, or null before the visitor decides. */
		get: function () { return state ? copy(state.c) : null; },
		has: has,
		open: openPrefs,
		acceptAll: acceptAll,
		rejectAll: function () { commit({}, 'api'); },
		set: function (choices) { commit(choices || {}, 'api'); },
		onChange: function (fn) { if (typeof fn === 'function') { listeners.push(fn); } },
	};

	/* ------------------------------------------------------------------ start */

	function start() {
		state = readCookie();
		if (state) {
			applyScripts();
			applyEmbeds();
			consentModeUpdate(state.c);
			announce('stored');
			showFab();
		} else {
			applyEmbeds();
			showNotice();
		}
	}

	if (doc.readyState === 'loading') {
		doc.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
}());
