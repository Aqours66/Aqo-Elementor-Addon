'use strict';

/**
 * Progress Bar, Process Steps and Stack Cards (the scripts that run on the page).
 *
 * Elementor and the browser are stubbed: element_ready hooks are captured and fired by hand, and
 * IntersectionObserver is replaced by one the test can trigger. The readable source and the
 * minified build are run the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const both = (dir, name) => [`assets/${dir}/${name}.js`, `assets/${dir}/${name}.min.js`];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

/**
 * @param {string} src
 * @param {string} html
 * @param {object} o
 * @param {boolean} o.io      Provide IntersectionObserver (default true).
 * @param {boolean} o.reduced Visitor asks for reduced motion.
 */
function boot(src, html, { io = true, reduced = false } = {}) {
	const dom = new JSDOM(`<body><div id="scope">${html}</div></body>`, { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	win.__hooks = {};
	win.__observers = [];
	win.jQuery = () => ({ on() {} });
	win.elementorFrontend = { hooks: { addAction: (name, cb) => { win.__hooks[name] = cb; } } };
	if (reduced) {
		win.matchMedia = () => ({ matches: true, addEventListener() {} });
	}
	if (io) {
		win.IntersectionObserver = class {
			constructor(cb) {
				this.cb = cb;
				this.targets = new Set();
				win.__observers.push(this);
			}
			observe(el) { this.targets.add(el); }
			unobserve(el) { this.targets.delete(el); }
			disconnect() { this.targets.clear(); }
		};
	} else {
		delete win.IntersectionObserver;
	}
	win.eval(read(src));
	return win;
}

// Starts the widget the way Elementor does, then returns its root element.
function start(win, widgetName, selector) {
	const scope = win.document.getElementById('scope');
	win.__hooks[`frontend/element_ready/${widgetName}.default`]([scope]);
	return scope.querySelector(selector);
}

// Tells the page's observer that these elements are (or are no longer) on screen.
function see(win, els, visible = true) {
	const obs = win.__observers[0];
	obs.cb(els.map((target) => ({ target, isIntersecting: visible })));
}

/* ------------------------------------------------------------------ */
/* Progress Bar                                                        */
/* ------------------------------------------------------------------ */

const bars = (extra = '') => `
<div class="ipb ipb--bar" data-animate="true" data-count="true" data-repeat="false" data-stagger="100" data-duration="60" ${extra}>
  <div class="ipb-items">
    <div class="ipb-item" data-value="80"><div class="ipb-head"><span class="ipb-title">A</span><span class="ipb-pct"><span class="ipb-num">80</span>%</span></div><div class="ipb-track"><span class="ipb-fill"></span></div></div>
    <div class="ipb-item" data-value="87.5"><div class="ipb-head"><span class="ipb-title">B</span><span class="ipb-pct"><span class="ipb-num">87.5</span>%</span></div><div class="ipb-track"><span class="ipb-fill"></span></div></div>
  </div>
</div>`;

for (const src of both('progress-bar', 'progress-bar')) {
	const label = src.endsWith('.min.js') ? 'min' : 'source';

	test(`progress bar (${label}): starts empty, then fills and counts up when seen`, async () => {
		const win = boot(src, bars());
		const root = start(win, 'imagint_progress_bar', '.ipb');
		const [a] = root.querySelectorAll('.ipb-item');

		assert.ok(root.classList.contains('ipb--ready'));
		assert.equal(a.querySelector('.ipb-num').textContent, '0', 'number starts at zero');
		assert.ok(!a.classList.contains('is-in'));

		see(win, [a]);
		assert.ok(a.classList.contains('is-in'));
		await wait(200);
		assert.equal(a.querySelector('.ipb-num').textContent, '80');
	});

	test(`progress bar (${label}): decimals are kept and items that appear together are staggered`, async () => {
		const win = boot(src, bars());
		const root = start(win, 'imagint_progress_bar', '.ipb');
		const [a, b] = root.querySelectorAll('.ipb-item');

		assert.equal(b.querySelector('.ipb-num').textContent, '0.0');
		see(win, [b, a]); // Arrives out of order; page order wins.
		assert.equal(a.style.getPropertyValue('--ipb-i'), '0');
		assert.equal(b.style.getPropertyValue('--ipb-i'), '1');
		await wait(300);
		assert.equal(b.querySelector('.ipb-num').textContent, '87.5');
	});

	test(`progress bar (${label}): an item is only animated once unless repeat is on`, async () => {
		const win = boot(src, bars());
		const root = start(win, 'imagint_progress_bar', '.ipb');
		const [a] = root.querySelectorAll('.ipb-item');
		see(win, [a]);
		assert.ok(!win.__observers[0].targets.has(a), 'no longer observed');
	});

	test(`progress bar (${label}): with repeat on, an item empties again once it has left the screen`, async () => {
		const win = boot(src, bars().replace('data-repeat="false"', 'data-repeat="true"'));
		const root = start(win, 'imagint_progress_bar', '.ipb');
		const [a] = root.querySelectorAll('.ipb-item');
		see(win, [a]);
		await wait(150);
		assert.equal(a.querySelector('.ipb-num').textContent, '80');

		see(win, [a], false);
		assert.ok(!a.classList.contains('is-in'));
		assert.equal(a.querySelector('.ipb-num').textContent, '0');
		assert.ok(win.__observers[0].targets.has(a), 'still observed so it can run again');
	});

	test(`progress bar (${label}): animation off, reduced motion or no observer leave the final values`, () => {
		for (const [html, opts] of [
			[bars().replace('data-animate="true"', 'data-animate="false"'), {}],
			[bars(), { reduced: true }],
			[bars(), { io: false }],
		]) {
			const win = boot(src, html, opts);
			const root = start(win, 'imagint_progress_bar', '.ipb');
			assert.ok(!root.classList.contains('ipb--ready'));
			assert.equal(root.querySelector('.ipb-num').textContent, '80');
		}
	});

	test(`progress bar (${label}): counting can be switched off while the bar still fills`, () => {
		const win = boot(src, bars().replace('data-count="true"', 'data-count="false"'));
		const root = start(win, 'imagint_progress_bar', '.ipb');
		const [a] = root.querySelectorAll('.ipb-item');
		assert.ok(root.classList.contains('ipb--ready'));
		assert.equal(a.querySelector('.ipb-num').textContent, '80', 'number is left alone');
		see(win, [a]);
		assert.ok(a.classList.contains('is-in'));
	});
}

/* ------------------------------------------------------------------ */
/* Process Steps                                                       */
/* ------------------------------------------------------------------ */

const steps = (attrs = 'data-animate="true"') => `
<div class="ips ips--horizontal" ${attrs} data-stagger="200">
  <ol class="ips-steps">
    <li class="ips-step"><span class="ips-marker">1</span></li>
    <li class="ips-step"><span class="ips-marker">2</span></li>
    <li class="ips-step"><span class="ips-marker">3</span></li>
  </ol>
</div>`;

for (const src of both('process-steps', 'process-steps')) {
	const label = src.endsWith('.min.js') ? 'min' : 'source';

	test(`process steps (${label}): steps appear in order with a growing delay`, () => {
		const win = boot(src, steps());
		const root = start(win, 'imagint_process_steps', '.ips');
		const list = Array.from(root.querySelectorAll('.ips-step'));

		assert.ok(root.classList.contains('ips--ready'));
		assert.ok(list.every((s) => !s.classList.contains('is-in')));

		see(win, [list[2], list[0], list[1]]);
		assert.deepEqual(list.map((s) => s.style.getPropertyValue('--ips-d')), ['0ms', '200ms', '400ms']);
		assert.ok(list.every((s) => s.classList.contains('is-in')));
		assert.equal(win.__observers[0].targets.size, 0, 'each step is released once shown');
	});

	test(`process steps (${label}): a step that comes into view later starts without delay`, () => {
		const win = boot(src, steps());
		const root = start(win, 'imagint_process_steps', '.ips');
		const list = Array.from(root.querySelectorAll('.ips-step'));
		see(win, [list[0]]);
		see(win, [list[1]]);
		assert.equal(list[1].style.getPropertyValue('--ips-d'), '0ms');
	});

	test(`process steps (${label}): animation off, reduced motion or no observer leave everything visible`, () => {
		for (const [html, opts] of [
			[steps('data-animate="false"'), {}],
			[steps(), { reduced: true }],
			[steps(), { io: false }],
		]) {
			const win = boot(src, html, opts);
			const root = start(win, 'imagint_process_steps', '.ips');
			assert.ok(!root.classList.contains('ips--ready'));
		}
	});
}

/* ------------------------------------------------------------------ */
/* Stack Cards                                                         */
/* ------------------------------------------------------------------ */

const cards = (rootAttrs = 'data-repair="true"', rootClass = 'isc isc--shrink isc--dim') => `
<div id="clip" data-overflow="hidden">
  <div class="${rootClass}" ${rootAttrs}>
    <div class="isc-card" style="--isc-i:0;"></div>
    <div class="isc-card" style="--isc-i:1;"></div>
    <div class="isc-card" style="--isc-i:2;"></div>
  </div>
</div>`;

/**
 * Simulates what the browser reports: every card is sticky (unless told otherwise), stops at
 * 100 + 24 x its number, and is 400px tall. win.__nextTops[i] is where card i sits on screen.
 */
function stubLayout(win, { sticky = true } = {}) {
	win.__nextTops = [500, 500, 500];
	win.getComputedStyle = (el) => {
		const i = parseInt((el.getAttribute('style') || '').replace(/.*--isc-i:\s*(\d+).*/, '$1'), 10);
		return {
			position: el.classList.contains('isc-card') ? (sticky ? 'sticky' : 'relative') : 'static',
			top: el.classList.contains('isc-card') ? `${100 + 24 * (isNaN(i) ? 0 : i)}px` : 'auto',
			overflowX: el.dataset && el.dataset.overflow ? el.dataset.overflow : 'visible',
			overflowY: el.dataset && el.dataset.overflow ? el.dataset.overflow : 'visible',
		};
	};
	win.Element.prototype.getBoundingClientRect = function () {
		let top = 0;
		if (this.classList.contains('isc-card')) {
			const i = Array.from(this.parentNode.children).indexOf(this);
			top = win.__nextTops[i];
		}
		return { top, bottom: top + 400, left: 0, right: 100, width: 100, height: 400 };
	};
	Object.defineProperty(win.HTMLElement.prototype, 'offsetHeight', { configurable: true, get() { return 400; } });
}

const flush = () => wait(60);

for (const src of both('stack-cards', 'stack-cards')) {
	const label = src.endsWith('.min.js') ? 'min' : 'source';

	test(`stack cards (${label}): a covered card gets a 0 to 1 progress as the next card slides over it`, async () => {
		const win = boot(src, cards());
		stubLayout(win);
		const root = start(win, 'imagint_stack_cards', '.isc');
		const [c0, c1] = root.querySelectorAll('.isc-card');
		await flush();
		assert.equal(c0.style.getPropertyValue('--isc-p'), '0.000', 'next card has not reached it yet');

		// Card 1 starts covering card 0 at y=500 (card 0 stops at 100 and is 400 tall)
		// and has stopped for good at y=124. Halfway between those:
		win.__nextTops = [100, 312, 500];
		win.dispatchEvent(new win.Event('scroll'));
		await flush();
		assert.equal(c0.style.getPropertyValue('--isc-p'), '0.500');

		win.__nextTops = [100, 124, 148];
		win.dispatchEvent(new win.Event('scroll'));
		await flush();
		assert.equal(c0.style.getPropertyValue('--isc-p'), '1.000');
		assert.equal(c1.style.getPropertyValue('--isc-p'), '1.000');
	});

	test(`stack cards (${label}): the last card is never covered, so it gets no progress`, async () => {
		const win = boot(src, cards());
		stubLayout(win);
		const root = start(win, 'imagint_stack_cards', '.isc');
		const last = root.querySelectorAll('.isc-card')[2];
		win.__nextTops = [100, 124, 148];
		win.dispatchEvent(new win.Event('scroll'));
		await flush();
		assert.equal(last.style.getPropertyValue('--isc-p'), '');
	});

	test(`stack cards (${label}): with stacking switched off on this screen size nothing is animated`, async () => {
		const win = boot(src, cards());
		stubLayout(win, { sticky: false });
		const root = start(win, 'imagint_stack_cards', '.isc');
		win.__nextTops = [100, 124, 148];
		win.dispatchEvent(new win.Event('scroll'));
		await flush();
		assert.equal(root.querySelector('.isc-card').style.getPropertyValue('--isc-p'), '0.000');
	});

	test(`stack cards (${label}): reduced motion keeps the pile but skips the effects`, async () => {
		const win = boot(src, cards(), { reduced: true });
		stubLayout(win);
		const root = start(win, 'imagint_stack_cards', '.isc');
		win.__nextTops = [100, 124, 148];
		win.dispatchEvent(new win.Event('scroll'));
		await flush();
		assert.equal(root.querySelector('.isc-card').style.getPropertyValue('--isc-p'), '');
	});

	test(`stack cards (${label}): no shrink and no darken means no scroll work at all`, async () => {
		const win = boot(src, cards('data-repair="true"', 'isc'));
		stubLayout(win);
		const root = start(win, 'imagint_stack_cards', '.isc');
		win.__nextTops = [100, 124, 148];
		win.dispatchEvent(new win.Event('scroll'));
		await flush();
		assert.equal(root.querySelector('.isc-card').style.getPropertyValue('--isc-p'), '');
	});

	test(`stack cards (${label}): a parent with overflow hidden is changed to clip, unless repair is off`, () => {
		let win = boot(src, cards());
		stubLayout(win);
		start(win, 'imagint_stack_cards', '.isc');
		const clip = win.document.getElementById('clip');
		assert.equal(clip.style.getPropertyValue('overflow-x'), 'clip');
		assert.equal(clip.style.getPropertyValue('overflow-y'), 'clip');

		win = boot(src, cards('data-repair="false"'));
		stubLayout(win);
		start(win, 'imagint_stack_cards', '.isc');
		assert.equal(win.document.getElementById('clip').style.getPropertyValue('overflow-x'), '');
	});
}
