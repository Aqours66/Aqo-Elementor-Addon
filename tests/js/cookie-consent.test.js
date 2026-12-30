'use strict';

/**
 * Cookie Consent (front end): the notice, the saved choice, the preferences, holding back scripts
 * and embeds, the Consent Mode defaults and update. Runs the readable source and the minified build.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/cookie-consent/cookie-consent.js', 'assets/cookie-consent/cookie-consent.min.js'];
const HEADS = ['assets/cookie-consent/consent-mode.js', 'assets/cookie-consent/consent-mode.min.js'];

const T = {
	title: 'Privacy', message: 'We use cookies.', accept: 'Accept all', reject: 'Reject all', customize: 'Customize',
	save: 'Save choices', policy: 'Cookie policy', policyUrl: 'https://example.test/privacy/', prefsTitle: 'Preferences',
	prefsIntro: 'Choose.', always: 'Always active', close: 'Close', fab: 'Cookie settings',
	blocked: 'This content needs %s cookies.', allow: 'Allow %s cookies',
};
const CATS = [
	{ id: 'preferences', label: 'Preferences', desc: 'p' },
	{ id: 'analytics', label: 'Statistics', desc: 'a' },
	{ id: 'marketing', label: 'Marketing', desc: 'm' },
];
const base = (over = {}) => ({
	name: 'imagint_consent', version: '1.abcd', days: 180, layout: 'bar-bottom', reject: true, fab: true, fabPos: 'left',
	gcm: true, necessary: { label: 'Necessary', desc: 'n' }, cats: CATS, t: T, ...over,
});
const stored = (c, over = {}) => encodeURIComponent(JSON.stringify({ v: '1.abcd', t: Date.now(), c, ...over }));

function boot(src, { cfg = base(), cookie = '', html = '', gtag = true } = {}) {
	const dom = new JSDOM(`<!doctype html><html><body>${html}<p id="page">Hello</p></body></html>`, {
		url: 'https://example.test/', runScripts: 'dangerously', pretendToBeVisual: true,
	});
	const win = dom.window;
	if (cookie) {
		win.document.cookie = `imagint_consent=${cookie}; path=/`;
	}
	win.dataLayer = [];
	if (gtag) {
		win.gtag = function () { win.dataLayer.push(arguments); };
	}
	win.imagintCookieConsent = cfg;
	win.eval(read(src));
	return win;
}

// Objects made inside the jsdom window have another prototype; compare plain copies.
const plain = (x) => JSON.parse(JSON.stringify(x));
const q = (win, sel) => win.document.querySelector(sel);
const cookieData = (win) => {
	const m = /imagint_consent=([^;]+)/.exec(win.document.cookie);
	return m ? JSON.parse(decodeURIComponent(m[1])) : null;
};
const click = (win, el) => el.dispatchEvent(new win.MouseEvent('click', { bubbles: true, cancelable: true }));
const btn = (win, text) => Array.from(win.document.querySelectorAll('.imagint-cc__btn')).find((b) => b.textContent === text);

for (const src of SOURCES) {
	test(`${src}: with no choice the notice shows first in the page, with equal Accept and Reject`, () => {
		const win = boot(src);
		const root = q(win, '.imagint-cc');
		assert.ok(root && !root.hidden);
		assert.equal(win.document.body.firstElementChild, root, 'first in the page for keyboard users');
		assert.equal(q(win, '.imagint-cc__panel').getAttribute('role'), 'dialog');
		const accept = btn(win, 'Accept all');
		const reject = btn(win, 'Reject all');
		assert.ok(accept && reject && btn(win, 'Customize'));
		assert.equal(accept.className, reject.className, 'refusing looks exactly like accepting');
		assert.equal(win.imagintConsent.get(), null);
		assert.equal(q(win, '.imagint-cc-fab'), null, 'no cookie button while the notice is open');
	});

	test(`${src}: the Reject button can be left out`, () => {
		const win = boot(src, { cfg: base({ reject: false }) });
		assert.equal(btn(win, 'Reject all'), undefined);
	});

	test(`${src}: Accept all saves every category, closes the notice and shows the cookie button`, () => {
		const win = boot(src);
		click(win, btn(win, 'Accept all'));
		assert.ok(q(win, '.imagint-cc').hidden);
		const data = cookieData(win);
		assert.deepEqual(data.c, { preferences: 1, analytics: 1, marketing: 1 });
		assert.equal(data.v, '1.abcd');
		assert.equal(win.imagintConsent.has('marketing'), true);
		assert.ok(q(win, '.imagint-cc-fab') && !q(win, '.imagint-cc-fab').hidden);
	});

	test(`${src}: Reject all saves nothing optional`, () => {
		const win = boot(src);
		click(win, btn(win, 'Reject all'));
		assert.deepEqual(plain(cookieData(win).c), { preferences: 0, analytics: 0, marketing: 0 });
		assert.equal(win.imagintConsent.has('analytics'), false);
		assert.equal(win.imagintConsent.has('necessary'), true);
	});

	test(`${src}: preferences start unticked, necessary is locked, Save keeps only what was ticked`, () => {
		const win = boot(src);
		click(win, btn(win, 'Customize'));
		assert.equal(q(win, '.imagint-cc').getAttribute('data-view'), 'prefs');
		assert.equal(q(win, '.imagint-cc__panel').getAttribute('aria-modal'), 'true');
		const boxes = win.document.querySelectorAll('.imagint-cc__switch');
		assert.equal(boxes.length, 3);
		boxes.forEach((b) => assert.equal(b.checked, false, 'nothing ticked in advance'));
		assert.ok(q(win, '.imagint-cc__always'));
		boxes[1].checked = true;
		click(win, btn(win, 'Save choices'));
		assert.deepEqual(plain(cookieData(win).c), { preferences: 0, analytics: 1, marketing: 0 });
	});

	test(`${src}: Escape or the close button in the preferences returns to the notice when nothing is saved`, () => {
		const win = boot(src);
		click(win, btn(win, 'Customize'));
		win.document.dispatchEvent(new win.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
		assert.equal(q(win, '.imagint-cc').getAttribute('data-view'), 'notice');
		assert.equal(cookieData(win), null);
	});

	test(`${src}: a saved choice is applied without showing the notice, and the cookie button reopens the preferences`, () => {
		const win = boot(src, { cookie: stored({ preferences: 0, analytics: 1, marketing: 0 }) });
		assert.equal(q(win, '.imagint-cc'), null, 'no notice');
		assert.deepEqual(plain(win.imagintConsent.get()), { necessary: true, preferences: false, analytics: true, marketing: false });
		click(win, q(win, '.imagint-cc-fab'));
		const root = q(win, '.imagint-cc');
		assert.equal(root.getAttribute('data-view'), 'prefs');
		const boxes = win.document.querySelectorAll('.imagint-cc__switch');
		assert.equal(boxes[1].checked, true, 'shows the saved choice');
		assert.equal(boxes[0].checked, false);
	});

	test(`${src}: a choice for another version, an old choice or a broken cookie asks again`, () => {
		for (const cookie of [
			stored({ analytics: 1 }, { v: 'other' }),
			stored({ analytics: 1 }, { t: Date.now() - 200 * 86400000 }),
			'not-json',
		]) {
			const win = boot(src, { cookie });
			assert.ok(q(win, '.imagint-cc'), 'asks again');
			assert.equal(win.imagintConsent.get(), null);
		}
	});

	test(`${src}: scripts wait for their category, run in order once allowed, and only once`, () => {
		const html = '<script type="text/plain" data-imagint-consent="analytics">window.order=(window.order||[]).concat("a1")</script>' +
			'<script type="text/plain" data-imagint-consent="analytics">window.order=(window.order||[]).concat("a2")</script>' +
			'<script type="text/plain" data-imagint-consent="marketing">window.order=(window.order||[]).concat("m")</script>';
		const win = boot(src, { html });
		assert.equal(win.order, undefined, 'nothing runs before a choice');
		win.document.querySelectorAll('script[type="text/plain"]').forEach((s) => assert.ok(s.type === 'text/plain'));
		click(win, btn(win, 'Customize'));
		win.document.querySelectorAll('.imagint-cc__switch')[1].checked = true;
		click(win, btn(win, 'Save choices'));
		assert.deepEqual(plain(win.order), ['a1', 'a2'], 'only the allowed category, in order');
		click(win, q(win, '.imagint-cc-fab'));
		click(win, btn(win, 'Save choices'));
		assert.deepEqual(plain(win.order), ['a1', 'a2'], 'not run twice');
	});

	test(`${src}: an embed shows an Allow button, and loads after the visitor allows its category`, () => {
		const win = boot(src, { html: '<iframe id="f" data-imagint-consent="marketing" data-src="https://video.example/embed/1"></iframe>' });
		const frame = q(win, '#f');
		assert.equal(frame.getAttribute('src'), null);
		assert.equal(frame.style.display, 'none');
		const holder = q(win, '.imagint-cc-embed');
		assert.match(holder.textContent, /marketing cookies/);
		click(win, holder.querySelector('button'));
		assert.equal(frame.getAttribute('src'), 'https://video.example/embed/1');
		assert.equal(q(win, '.imagint-cc-embed'), null);
		assert.deepEqual(plain(cookieData(win).c), { preferences: 0, analytics: 0, marketing: 1 });
	});

	test(`${src}: Consent Mode gets an update, the dataLayer an event, and the document an event`, () => {
		const win = boot(src);
		let detail = null;
		win.document.addEventListener('imagint:consent', (e) => { detail = e.detail; });
		let heard = null;
		win.imagintConsent.onChange((c) => { heard = c; });
		click(win, btn(win, 'Customize'));
		const boxes = win.document.querySelectorAll('.imagint-cc__switch');
		boxes[1].checked = true;
		click(win, btn(win, 'Save choices'));
		const update = win.dataLayer.find((a) => a[0] === 'consent' && a[1] === 'update');
		assert.ok(update, 'gtag consent update');
		assert.deepEqual(plain(update[2]), {
			ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
			analytics_storage: 'granted', functionality_storage: 'denied', personalization_storage: 'denied',
		});
		assert.ok(win.dataLayer.find((e) => e && e.event === 'imagint_consent'));
		assert.equal(detail.categories.analytics, true);
		assert.equal(heard.marketing, false);
	});

	test(`${src}: a trigger class, attribute or #cookie-settings link opens the preferences`, () => {
		const win = boot(src, {
			cookie: stored({ analytics: 1 }),
			html: '<a id="a" href="#cookie-settings">x</a><button id="b" class="imagint-cookie-settings">y</button><span id="c" data-imagint-cookie-settings>z</span>',
		});
		for (const id of ['a', 'b', 'c']) {
			click(win, q(win, '#' + id));
			assert.equal(q(win, '.imagint-cc').getAttribute('data-view'), 'prefs', id);
			win.document.dispatchEvent(new win.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
			assert.ok(q(win, '.imagint-cc').hidden, id + ' closes');
		}
	});

	test(`${src}: only the text of the settings is used, never HTML`, () => {
		const win = boot(src, { cfg: base({ t: { ...T, title: '<img src=x onerror=window.pwned=1>' } }) });
		assert.equal(q(win, '.imagint-cc__title').textContent, '<img src=x onerror=window.pwned=1>');
		assert.equal(q(win, '.imagint-cc img'), null);
	});
}

for (const src of HEADS) {
	const run = (cookie) => {
		const dom = new JSDOM('<!doctype html><html><body></body></html>', { url: 'https://example.test/', runScripts: 'outside-only' });
		const win = dom.window;
		if (cookie) {
			win.document.cookie = `imagint_consent=${cookie}; path=/`;
		}
		win.imagintConsentHead = { name: 'imagint_consent', version: '1.abcd', days: 180 };
		win.eval(read(src));
		return win.dataLayer.map((a) => Array.from(a));
	};

	test(`${src}: everything starts denied before any Google tag`, () => {
		const layer = run('');
		assert.equal(layer.length, 1);
		assert.equal(layer[0][0], 'consent');
		assert.equal(layer[0][1], 'default');
		for (const k of ['ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage', 'functionality_storage', 'personalization_storage']) {
			assert.equal(layer[0][2][k], 'denied', k);
		}
		assert.equal(layer[0][2].security_storage, 'granted');
	});

	test(`${src}: a returning visitor is restored right after the defaults`, () => {
		const layer = run(stored({ preferences: 0, analytics: 1, marketing: 0 }));
		assert.equal(layer.length, 2);
		assert.equal(layer[1][1], 'update');
		assert.equal(layer[1][2].analytics_storage, 'granted');
		assert.equal(layer[1][2].ad_storage, 'denied');
	});

	test(`${src}: an expired or other-version choice stays denied`, () => {
		assert.equal(run(stored({ analytics: 1 }, { v: 'x' })).length, 1);
		assert.equal(run(stored({ analytics: 1 }, { t: Date.now() - 400 * 86400000 })).length, 1);
	});
}

test('the stylesheet respects reduced motion, print and keyboard focus', () => {
	const css = read('assets/cookie-consent/cookie-consent.css');
	assert.match(css, /prefers-reduced-motion:\s*no-preference/);
	assert.match(css, /@media print/);
	assert.match(css, /:focus-visible/);
});
