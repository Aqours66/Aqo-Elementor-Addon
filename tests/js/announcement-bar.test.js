'use strict';

/**
 * Announcement Bar: registration, and the browser script (hides when closed earlier or out of its
 * dates, remembers a close for the session or for days, rotates messages, never hides in the editor).
 * Runs the readable source and the minified build the same way.
 */
const { test, after } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const { ROOT, read } = require('./helpers');

const SOURCES = ['assets/announcement-bar/announcement-bar.js', 'assets/announcement-bar/announcement-bar.min.js'];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

test('Announcement Bar is registered with its own name, assets and minified builds', () => {
	const php = read('widgets/announcement-bar-widget.php');
	const loader = read('includes/class-assets-loader.php');
	assert.match(php, /class Elementor_Announcement_Bar_Widget extends Imagint_Base_Widget/);
	assert.match(php, /return 'imagint_announcement_bar';/);
	assert.match(php, /return array\( 'announcement-bar-script' \);/);
	assert.match(php, /return array\( 'announcement-bar-style' \);/);
	assert.match(loader, /'announcement-bar-script'\s*=>\s*array\(\s*'src'\s*=>\s*'assets\/announcement-bar\/announcement-bar\.js'/);
	assert.match(loader, /'announcement-bar-style'\s*=>\s*array\(\s*'src'\s*=>\s*'assets\/announcement-bar\/announcement-bar\.css'/);
	for (const f of ['announcement-bar.js', 'announcement-bar.min.js', 'announcement-bar.css', 'announcement-bar.min.css']) {
		assert.ok(fs.existsSync(path.join(ROOT, 'assets/announcement-bar', f)), f);
	}
	assert.match(read('includes/class-admin-menu.php'), /'announcement-bar-widget'\s*=>\s*array\(/);
	assert.match(read('includes/class-widget-help.php'), /'announcement-bar-widget'\s*=>\s*array\(/);
});

test('Announcement Bar keeps its settings safe and decides in the browser (cache friendly)', () => {
	const php = read('widgets/announcement-bar-widget.php');
	assert.match(php, /wp_kses_post\( \$item\['text'\] \)/);
	assert.match(php, /'role'\s*=>\s*'region'/);
	assert.match(php, /wp_timezone\(\)/);
	assert.match(php, /data-from/);
	assert.match(php, /Controls_Manager::DATE_TIME/);
	assert.match(php, /preg_replace\( '\/\[\^A-Za-z0-9_-\]\/'/);
	// The inline check runs outside the editor only.
	assert.match(php, /if \( ! \$editing \) :/);
	const css = read('assets/announcement-bar/announcement-bar.css');
	assert.match(css, /\.imagint-ab\[hidden\]\s*\{\s*display:\s*none\s*!important/);
	assert.match(css, /button\.imagint-ab__close:hover/);
	assert.match(css, /prefers-reduced-motion/);
});

const windows = [];
after(() => windows.forEach((w) => w.close()));

function boot(src, { attrs = '', messages = 2, edit = false, store = {}, session = {}, reduce = true } = {}) {
	const items = Array.from({ length: messages }, (_, i) => `<div class="imagint-ab__item${i === 0 ? ' is-active' : ''}">M${i}</div>`).join('');
	const dom = new JSDOM(
		`<body><div id="w"><div id="b" class="imagint-ab imagint-ab--top ${messages > 1 ? 'is-rotating' : ''}" ${attrs} data-key="k1" data-remember="days" data-days="3" data-interval="2" data-placement="top" data-push="yes" data-from="0" data-until="0"><div class="imagint-ab__inner"><div class="imagint-ab__viewport">${items}</div></div><button type="button" class="imagint-ab__close"></button></div></div></body>`,
		{ url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }
	);
	const win = dom.window;
	windows.push(win);
	win.matchMedia = (q) => ({ matches: /reduced-motion/.test(q) ? reduce : false });
	for (const [k, v] of Object.entries(store)) win.localStorage.setItem(k, v);
	for (const [k, v] of Object.entries(session)) win.sessionStorage.setItem(k, v);
	let ready = null;
	win.elementorFrontend = {
		isEditMode: () => edit,
		hooks: { addAction: (name, cb) => { if (/imagint_announcement_bar/.test(name)) ready = cb; } },
	};
	win.jQuery = () => ({ on() {} });
	win.eval(read(src));
	const bar = win.document.getElementById('b');
	Object.defineProperty(bar, 'offsetHeight', { configurable: true, get: () => 40 });
	Object.defineProperty(bar, 'isConnected', { configurable: true, get: () => true });
	ready([win.document.getElementById('w')]);
	return { win, bar };
}

for (const src of SOURCES) {
	test(`${src}: a visible bar pushes the page down and a close hides it and remembers it`, () => {
		const { win, bar } = boot(src, { messages: 1 });
		assert.equal(bar.hidden, false);
		assert.ok(win.document.body.classList.contains('imagint-ab-has-top'));
		assert.equal(win.document.documentElement.style.getPropertyValue('--imagint-ab-top'), '40px');
		let closed = false;
		bar.addEventListener('imagint:announcement-closed', () => { closed = true; });
		bar.querySelector('.imagint-ab__close').click();
		assert.equal(bar.hidden, true);
		assert.equal(closed, true);
		assert.ok(!win.document.body.classList.contains('imagint-ab-has-top'));
		const until = parseInt(win.localStorage.getItem('k1'), 10);
		const days = (until - Date.now()) / 86400000;
		assert.ok(days > 2.9 && days <= 3.01, `remembered ${days} days`);
	});

	test(`${src}: stays hidden when it was closed earlier, and shows again once the days are over`, () => {
		const closed = boot(src, { messages: 1, store: { k1: String(Date.now() + 100000) } });
		assert.equal(closed.bar.hidden, true);
		assert.ok(!closed.win.document.body.classList.contains('imagint-ab-has-top'));
		const expired = boot(src, { messages: 1, store: { k1: String(Date.now() - 1000) } });
		assert.equal(expired.bar.hidden, false);
		assert.equal(expired.win.localStorage.getItem('k1'), null);
	});

	test(`${src}: "until the browser is closed" uses the session, "next page" remembers nothing`, () => {
		const s = boot(src, { messages: 1, attrs: 'data-remember="session"', session: { k1: '1' } });
		assert.equal(s.bar.hidden, true);
		const open = boot(src, { messages: 1, attrs: 'data-remember="session"' });
		open.bar.querySelector('.imagint-ab__close').click();
		assert.equal(open.win.sessionStorage.getItem('k1'), '1');
		const none = boot(src, { messages: 1, attrs: 'data-remember="none"' });
		none.bar.querySelector('.imagint-ab__close').click();
		assert.equal(none.win.localStorage.getItem('k1'), null);
		assert.equal(none.win.sessionStorage.getItem('k1'), null);
	});

	test(`${src}: the schedule hides a bar before its start and after its end`, () => {
		const now = Math.floor(Date.now() / 1000);
		assert.equal(boot(src, { messages: 1, attrs: `data-from="${now + 3600}"` }).bar.hidden, true);
		assert.equal(boot(src, { messages: 1, attrs: `data-until="${now - 3600}"` }).bar.hidden, true);
		assert.equal(boot(src, { messages: 1, attrs: `data-from="${now - 3600}" data-until="${now + 3600}"` }).bar.hidden, false);
	});

	test(`${src}: in the editor the bar always shows and the close button does nothing`, () => {
		const { win, bar } = boot(src, { messages: 1, edit: true, store: { k1: String(Date.now() + 100000) } });
		assert.equal(bar.hidden, false);
		assert.ok(!win.document.body.classList.contains('imagint-ab-has-top'));
		bar.querySelector('.imagint-ab__close').click();
		assert.equal(bar.hidden, false);
		assert.equal(win.localStorage.getItem('k1') !== null, true);
	});

	test(`${src}: several messages take turns`, async () => {
		const { bar } = boot(src, { messages: 3, attrs: 'data-interval="2"' });
		const active = () => Array.from(bar.querySelectorAll('.imagint-ab__item')).map((e) => e.classList.contains('is-active'));
		assert.deepEqual(active(), [true, false, false]);
		await wait(2300);
		assert.deepEqual(active(), [false, true, false]);
	});
}
