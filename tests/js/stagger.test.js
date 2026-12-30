'use strict';

/**
 * Stagger Children (page script): children are tagged and put in their start look, the order
 * setting decides who goes first, they settle when the container comes into view, the tags are
 * removed afterwards, and reduced motion / a missing observer simply show the content.
 * Runs the readable source and the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/stagger/stagger.js', 'assets/stagger/stagger.min.js'];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

function boot(src, { reduce = false, observer = true, attrs = {}, kids = 4, editor = false } = {}) {
	const data = Object.assign({ effect: 'fade_up', step: 100, dur: 50, delay: 20, order: 'forward', repeat: 'no' }, attrs);
	const dataAttrs = Object.keys(data).map((k) => `data-isg-${k}="${data[k]}"`).join(' ');
	let cards = '';
	for (let i = 0; i < kids; i++) cards += `<div class="elementor-element card">${i}</div>`;
	const dom = new JSDOM(
		`<body class="${editor ? 'elementor-editor-active' : ''}"><div id="host" data-imagint-stagger="1" ${dataAttrs}>${cards}</div></body>`,
		{ url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }
	);
	const win = dom.window;
	win.matchMedia = (q) => ({ matches: /reduced-motion/.test(q) ? reduce : false });
	win.__io = null;
	if (observer) {
		win.IntersectionObserver = function (cb) {
			win.__io = { cb, disconnected: false, observe() {}, disconnect() { this.disconnected = true; } };
			return win.__io;
		};
	}
	win.eval(read(src));
	return win;
}

const kids = (win) => Array.from(win.document.querySelectorAll('.card'));
const delays = (win) => kids(win).map((k) => parseInt(k.style.getPropertyValue('--isg-t'), 10));
const see = (win, on = true) => win.__io.cb([{ isIntersecting: on }]);

for (const src of SOURCES) {
	test(`stagger: ${src} tags the children and lifts the hidden style`, () => {
		const win = boot(src);
		const host = win.document.getElementById('host');
		assert.ok(host.classList.contains('imagint-isg-ready'));
		kids(win).forEach((k) => {
			assert.ok(k.classList.contains('isg-c'));
			assert.equal(k.getAttribute('data-isg-fx'), 'fade_up');
			assert.ok(!k.classList.contains('isg-in'));
		});
		assert.deepEqual(delays(win), [20, 120, 220, 320]);
	});

	test(`stagger: ${src} order setting changes who goes first`, () => {
		assert.deepEqual(delays(boot(src, { attrs: { order: 'reverse' } })), [320, 220, 120, 20]);
		assert.deepEqual(delays(boot(src, { attrs: { order: 'center' } })), [120, 20, 20, 120]);
		assert.deepEqual(delays(boot(src, { attrs: { order: 'edges' } })), [20, 120, 120, 20]);
		const random = delays(boot(src, { attrs: { order: 'random' } })).sort((a, b) => a - b);
		assert.deepEqual(random, [20, 120, 220, 320]);
	});

	test(`stagger: ${src} plays when seen, then gives the children back untouched`, async () => {
		const win = boot(src);
		see(win);
		kids(win).forEach((k) => assert.ok(k.classList.contains('isg-in')));
		assert.ok(win.__io.disconnected, 'plays once');
		await wait(600);
		kids(win).forEach((k) => {
			assert.ok(!k.classList.contains('isg-c'));
			assert.ok(!k.classList.contains('isg-in'));
			assert.equal(k.getAttribute('data-isg-fx'), null);
			assert.equal(k.style.getPropertyValue('--isg-t'), '');
		});
	});

	test(`stagger: ${src} "play again" re-arms when the container leaves the screen`, () => {
		const win = boot(src, { attrs: { repeat: 'yes' } });
		see(win);
		assert.ok(kids(win).every((k) => k.classList.contains('isg-in')));
		see(win, false);
		assert.ok(kids(win).every((k) => k.classList.contains('isg-c') && !k.classList.contains('isg-in')));
		assert.ok(!win.__io.disconnected);
		see(win);
		assert.ok(kids(win).every((k) => k.classList.contains('isg-in')));
	});

	test(`stagger: ${src} custom selector picks the cards inside the container`, () => {
		const dom = new JSDOM(
			'<body><div id="host" data-imagint-stagger="1" data-isg-selector=".pick" data-isg-step="10" data-isg-dur="50"><div><span class="pick">a</span></div><span class="pick">b</span><p>no</p></div></body>',
			{ url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }
		);
		const win = dom.window;
		win.matchMedia = () => ({ matches: false });
		win.IntersectionObserver = function () { return { observe() {}, disconnect() {} }; };
		win.eval(read(src));
		assert.equal(win.document.querySelectorAll('.isg-c').length, 2);
		assert.equal(win.document.querySelector('p').classList.contains('isg-c'), false);
	});

	test(`stagger: ${src} reduced motion, no observer and the editor just show the content`, () => {
		const reduced = boot(src, { reduce: true });
		assert.ok(reduced.document.getElementById('host').classList.contains('imagint-isg-ready'));
		assert.equal(reduced.document.querySelectorAll('.isg-c').length, 0);

		const noIo = boot(src, { observer: false });
		assert.ok(noIo.document.getElementById('host').classList.contains('imagint-isg-ready'));
		assert.equal(noIo.document.querySelectorAll('.isg-c').length, 0);

		const editor = boot(src, { editor: true });
		assert.equal(editor.document.querySelectorAll('.isg-c').length, 0);
	});
}

test('stagger: the PHP side keeps the selector safe and covers the default children', () => {
	const php = read('extensions/extend-stagger.php');
	assert.match(php, /function clean_selector/);
	assert.match(php, /scripting:enabled/);
	assert.match(php, /imagint-isg-failsafe/);
	assert.match(php, /is_edit_mode\(\)/);
	assert.match(php, /\.e-con-inner > \.elementor-element/);
});

for (const src of SOURCES) {
	test(`stagger: ${src} waits for the logo marquee and counts each group on its own`, () => {
		const item = '<div class="lmq-item"></div>';
		const win = new JSDOM(
			`<body><div id="host" data-imagint-stagger="1" data-isg-selector=".lmq-item" data-isg-step="100"><div class="lmq-marquee"><div class="lmq-group">${item}${item}</div><div class="lmq-group">${item}${item}</div></div></div></body>`,
			{ runScripts: 'outside-only' }
		).window;
		win.IntersectionObserver = class { observe() {} disconnect() {} };
		win.eval(read(src));
		win.document.dispatchEvent(new win.Event('DOMContentLoaded'));
		assert.equal(win.document.querySelectorAll('.isg-c').length, 0);
		win.document.querySelector('.lmq-marquee').dispatchEvent(new win.CustomEvent('imagint:lmq-built'));
		const delays = [...win.document.querySelectorAll('.isg-c')].map((el) => el.style.getPropertyValue('--isg-t'));
		assert.deepEqual(delays, ['0ms', '100ms', '0ms', '100ms']);
		win.close();
	});
}

for (const src of SOURCES) {
	test(`stagger: ${src} a switched-off screen size just shows the content`, () => {
		// matchMedia says the current size is not in the list: nothing is tagged.
		const dom = new JSDOM('<body><div id="host" data-imagint-stagger="1" data-isg-media="(min-width:1025px)"><div class="elementor-element">a</div></div></body>', { url: 'https://example.test/', runScripts: 'outside-only' });
		const win = dom.window;
		let asked = '';
		win.matchMedia = (q) => { asked = q; return { matches: false }; };
		win.IntersectionObserver = function () { return { observe() {}, disconnect() {} }; };
		win.eval(read(src));
		assert.equal(asked, '(min-width:1025px)');
		assert.ok(win.document.getElementById('host').classList.contains('imagint-isg-ready'));
		assert.equal(win.document.querySelectorAll('.isg-c').length, 0);
	});

	test(`stagger: ${src} an allowed screen size still animates`, () => {
		const dom = new JSDOM('<body><div id="host" data-imagint-stagger="1" data-isg-media="(max-width:767.98px)"><div class="elementor-element">a</div></div></body>', { url: 'https://example.test/', runScripts: 'outside-only' });
		const win = dom.window;
		win.matchMedia = (q) => ({ matches: !/reduced/.test(q) });
		win.IntersectionObserver = function () { return { observe() {}, disconnect() {} }; };
		win.eval(read(src));
		assert.equal(win.document.querySelectorAll('.isg-c').length, 1);
	});

	test(`stagger: ${src} preview() plays once for the editor and leaves nothing behind`, async () => {
		const win = boot(src, { editor: true, kids: 3 });
		assert.equal(kids(win).filter((k) => k.classList.contains('isg-c')).length, 0, 'the editor stays still by itself');
		const host = win.document.getElementById('host');
		const count = win.ImagintStagger.preview(host, { effect: 'zoom_in', order: 'reverse', step: 10, dur: 30, delay: 5, dist: 20 });
		assert.equal(count, 3);
		assert.deepEqual(delays(win), [25, 15, 5]);
		assert.ok(kids(win).every((k) => k.getAttribute('data-isg-fx') === 'zoom_in' && k.classList.contains('isg-c')));
		await wait(80);
		assert.ok(kids(win).every((k) => k.classList.contains('isg-in')), 'they settle');
		await wait(250);
		kids(win).forEach((k) => {
			assert.ok(!k.classList.contains('isg-c') && !k.classList.contains('isg-in'));
			assert.equal(k.getAttribute('data-isg-fx'), null);
			assert.equal(k.style.getPropertyValue('--isg-t'), '');
		});
	});

	test(`stagger: ${src} preview() uses a selector, reports nothing found and restarts on a second press`, async () => {
		const win = boot(src, { editor: true, kids: 2 });
		const host = win.document.getElementById('host');
		assert.equal(win.ImagintStagger.preview(host, { selector: '.nope' }), 0);
		assert.equal(win.ImagintStagger.preview(host, { selector: '[[bad' }), 0, 'a broken selector is not an error');
		win.ImagintStagger.preview(host, { step: 10, dur: 30 });
		win.ImagintStagger.preview(host, { step: 10, dur: 30 });
		await wait(250);
		assert.equal(win.document.querySelectorAll('.isg-c').length, 0);
	});
}

test('stagger: the PHP side only hides the children on the screen sizes that are on', () => {
	const php = read('extensions/extend-stagger.php');
	assert.match(php, /data-isg-media/);
	assert.match(php, /@media \(scripting:enabled\) and /);
});
