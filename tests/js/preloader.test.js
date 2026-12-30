'use strict';

/**
 * Page Preloader (page script): it leaves only after the page has loaded AND the minimum time, never
 * stays past the maximum, removes the cover and the classes when done, remembers "once per session",
 * moves the progress, and cleans up when the head script did not start it. Runs the readable source
 * and the minified build.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/preloader/preloader.js', 'assets/preloader/preloader.min.js'];
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const BOX = '<div id="imagint-preloader" class="imagint-pl-box"><div class="imagint-pl-inner"><span data-imagint-pl-count>0</span></div></div>';

/** readyState: 'loading' | 'complete' (what the page is like when the script runs). */
function boot(src, { cfg = {}, started = true, box = true, ready = 'complete' } = {}) {
	const dom = new JSDOM(`<html class="${started ? 'imagint-pl' : ''}"><body>${box ? BOX : ''}</body></html>`, { url: 'https://example.test/', runScripts: 'outside-only' });
	const win = dom.window;
	// jsdom fires a real "load" by itself a moment after creating the page, which would end the wait early:
	// hold the script's load listeners and let the test fire them when it wants to.
	const loadHandlers = [];
	if (ready !== 'complete') {
		Object.defineProperty(win.document, 'readyState', { get: () => ready, configurable: true });
		const add = win.addEventListener.bind(win);
		win.addEventListener = (type, fn, o) => (type === 'load' ? loadHandlers.push(fn) : add(type, fn, o));
	}
	const fireLoad = () => loadHandlers.forEach((fn) => fn());
	win.imagintPreloader = Object.assign({ min: 100, max: 3000, once: true, exitMs: 50 }, cfg);
	const done = [];
	win.document.addEventListener('imagint-preloader:done', () => done.push(Date.now()));
	const t0 = Date.now();
	win.eval(read(src));
	return { win, doc: win.document, root: win.document.documentElement, done, t0, fireLoad };
}

const has = (doc) => !!doc.getElementById('imagint-preloader');

for (const src of SOURCES) {
	test(`${src}: it waits for the minimum time even when the page is already loaded`, async () => {
		const { doc, root, done, t0 } = boot(src, { cfg: { min: 300 } });
		await sleep(150);
		assert.equal(has(doc), true, 'still covering at 150 ms');
		assert.ok(root.classList.contains('imagint-pl'));
		await sleep(600);
		assert.equal(has(doc), false);
		assert.equal(root.classList.contains('imagint-pl'), false);
		assert.equal(root.classList.contains('imagint-pl-out'), false);
		assert.equal(done.length, 1);
		assert.ok(done[0] - t0 >= 300, 'not before the minimum');
	});

	test(`${src}: it waits for the window load event too`, async () => {
		const { fireLoad, doc, done } = boot(src, { ready: 'loading', cfg: { min: 50 } });
		await sleep(300);
		assert.equal(has(doc), true, 'minimum passed but the page has not loaded');
		fireLoad();
		await sleep(400);
		assert.equal(has(doc), false);
		assert.equal(done.length, 1);
	});

	test(`${src}: it never stays past the longest time`, async () => {
		const { doc, done } = boot(src, { ready: 'loading', cfg: { min: 50, max: 1000 } });
		await sleep(700);
		assert.equal(has(doc), true);
		await sleep(900);
		assert.equal(has(doc), false, 'gave up after the maximum');
		assert.equal(done.length, 1);
	});

	test(`${src}: the exit starts with a class and the cover goes after the exit time`, async () => {
		const { root, doc } = boot(src, { cfg: { min: 0, exitMs: 400 } });
		await sleep(300);
		assert.ok(root.classList.contains('imagint-pl-out'), 'exit running');
		assert.equal(has(doc), true, 'the cover is still there while it leaves');
		await sleep(500);
		assert.equal(has(doc), false);
	});

	test(`${src}: it remembers the visit for this session when once per session is on`, async () => {
		const a = boot(src, { cfg: { min: 0, once: true } });
		await sleep(400);
		assert.equal(a.win.sessionStorage.getItem('imagint_pl'), '1');

		const b = boot(src, { cfg: { min: 0, once: false } });
		await sleep(400);
		assert.equal(b.win.sessionStorage.getItem('imagint_pl'), null);
	});

	test(`${src}: the progress moves toward 100 and the counter follows it`, async () => {
		const { doc, fireLoad } = boot(src, { ready: 'loading', cfg: { min: 50, max: 5000 } });
		await sleep(400);
		const box = doc.getElementById('imagint-preloader');
		const mid = parseFloat(box.style.getPropertyValue('--imagint-pl-p'));
		const count = parseInt(box.querySelector('[data-imagint-pl-count]').textContent, 10);
		assert.ok(mid > 0.1 && mid <= 0.9, 'moving but never past 90% before the page has loaded: ' + mid);
		assert.equal(count, Math.round(mid * 100));

		fireLoad();
		await sleep(120);
		assert.equal(box.style.getPropertyValue('--imagint-pl-p'), '1');
		assert.equal(box.querySelector('[data-imagint-pl-count]').textContent, '100');
	});

	test(`${src}: another script can end it early`, async () => {
		const { doc, done } = boot(src, { ready: 'loading', cfg: { min: 5000, max: 9000 } });
		doc.dispatchEvent(new doc.defaultView.Event('imagint-preloader:hide'));
		await sleep(400);
		assert.equal(has(doc), false);
		assert.equal(done.length, 1);
	});

	test(`${src}: it ends once, however many things ask`, async () => {
		const { win, doc, done, fireLoad } = boot(src, { ready: 'loading', cfg: { min: 0, max: 1000 } });
		fireLoad();
		doc.dispatchEvent(new win.Event('imagint-preloader:hide'));
		await sleep(1500);
		assert.equal(done.length, 1);
	});

	test(`${src}: when the head script did not start it, the unused cover is removed`, () => {
		const { doc, done } = boot(src, { started: false });
		assert.equal(has(doc), false);
		assert.equal(done.length, 0);
	});

	test(`${src}: with no cover in the page it only clears the class`, () => {
		const { root } = boot(src, { box: false });
		assert.equal(root.classList.contains('imagint-pl'), false);
	});

	test(`${src}: settings outside their limits are kept inside them`, async () => {
		// min above 5000 is cut to 5000, so it is still covering after a second; a junk max falls back to 6000.
		const { doc } = boot(src, { cfg: { min: 99999, max: 'x', exitMs: 'y' } });
		await sleep(1000);
		assert.equal(has(doc), true);
	});

	test(`${src}: storage that throws does not stop it leaving`, async () => {
		const dom = new JSDOM(`<html class="imagint-pl"><body>${BOX}</body></html>`, { url: 'https://example.test/', runScripts: 'outside-only' });
		const win = dom.window;
		Object.defineProperty(win, 'sessionStorage', {
			get() {
				throw new Error('blocked');
			},
		});
		win.imagintPreloader = { min: 0, max: 3000, once: true, exitMs: 20 };
		win.eval(read(src));
		await sleep(400);
		assert.equal(!!win.document.getElementById('imagint-preloader'), false);
	});
}
