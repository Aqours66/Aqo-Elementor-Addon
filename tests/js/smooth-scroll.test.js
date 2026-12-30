'use strict';

/**
 * Smooth Scroll (page script): the settings reach Lenis in the right units, #anchor links glide
 * with the offset, reduced motion and a missing library do nothing, and the page is paused while a
 * popup locks it. Lenis itself is replaced by a recorder. Runs the readable source and the minified
 * build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/smooth-scroll/smooth-scroll.js', 'assets/smooth-scroll/smooth-scroll.min.js'];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

function boot(src, { reduce = false, lib = true, cfg = {}, html = '' } = {}) {
	const dom = new JSDOM(`<body>${html}<div id="team"></div></body>`, {
		url: 'https://example.test/about/',
		runScripts: 'outside-only',
		pretendToBeVisual: true,
	});
	const win = dom.window;
	win.matchMedia = (q) => ({ matches: reduce && /reduced-motion/.test(q), addEventListener() {} });
	win.imagintSmoothScroll = { duration: 1500, wheel: 120, touch: false, anchors: true, offset: 80, ...cfg };
	win.log = { options: null, scrollTo: [], stop: 0, start: 0 };
	if (lib) {
		win.Lenis = function (options) {
			win.log.options = options;
			this.scrollTo = (t, o) => win.log.scrollTo.push([t, o]);
			this.stop = () => { win.log.stop += 1; };
			this.start = () => { win.log.start += 1; };
			this.destroy = () => {};
		};
	}
	win.eval(read(src));
	return win;
}

for (const src of SOURCES) {
	test(`${src}: settings reach Lenis (milliseconds become seconds, percent becomes a multiplier)`, () => {
		const win = boot(src);
		const o = win.log.options;
		assert.equal(o.duration, 1.5);
		assert.equal(o.wheelMultiplier, 1.2);
		assert.equal(o.syncTouch, false);
		assert.equal(o.autoRaf, true);
		assert.equal(o.easing(1), 1);
		assert.ok(win.imagintLenis);
	});

	test(`${src}: an #anchor on this page glides there, above it by the offset`, () => {
		const win = boot(src, { html: '<a id="a" href="#team">Team</a><a id="b" href="/about/#team">Team</a>' });
		for (const id of ['a', 'b']) {
			const ev = new win.MouseEvent('click', { bubbles: true, cancelable: true, button: 0 });
			win.document.getElementById(id).dispatchEvent(ev);
			assert.equal(ev.defaultPrevented, true, id);
		}
		assert.equal(win.log.scrollTo.length, 2);
		assert.equal(win.log.scrollTo[0][0].id, 'team');
		assert.equal(win.log.scrollTo[0][1].offset, -80);
		assert.equal(win.location.hash, '#team');
	});

	test(`${src}: links to other pages, missing targets and empty # are left alone`, () => {
		const html = '<a id="o" href="/contact/#team">x</a><a id="m" href="#nowhere">x</a><a id="e" href="#">x</a><a id="p" data-lenis-prevent href="#team">x</a>';
		const win = boot(src, { html });
		for (const id of ['o', 'm', 'e', 'p']) {
			const ev = new win.MouseEvent('click', { bubbles: true, cancelable: true, button: 0 });
			win.document.getElementById(id).dispatchEvent(ev);
			assert.equal(ev.defaultPrevented, false, id);
		}
		assert.equal(win.log.scrollTo.length, 0);
	});

	test(`${src}: anchors can be switched off`, () => {
		const win = boot(src, { cfg: { anchors: false }, html: '<a id="a" href="#team">x</a>' });
		const ev = new win.MouseEvent('click', { bubbles: true, cancelable: true, button: 0 });
		win.document.getElementById('a').dispatchEvent(ev);
		assert.equal(ev.defaultPrevented, false);
	});

	test(`${src}: reduced motion and a missing library do nothing`, () => {
		assert.equal(boot(src, { reduce: true }).log.options, null);
		const none = boot(src, { lib: false });
		assert.equal(none.imagintLenis, undefined);
	});

	test(`${src}: the page is paused while a popup locks it and started again after`, async () => {
		const win = boot(src);
		win.document.body.style.overflowY = 'hidden';
		await wait(30);
		assert.equal(win.log.stop, 1);
		win.document.body.style.overflowY = '';
		await wait(30);
		assert.equal(win.log.start, 1);
	});
}
