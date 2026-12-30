'use strict';

/**
 * Sticky (page script): the "stuck" class in mode "parent", the repairs for a flex row and an
 * overflow: hidden parent, and mode "page" (fixed element + placeholder, offset, per-device off,
 * smart hide, editor). The browser layout is simulated: the test says where the element would sit
 * naturally (win.__nat, in viewport pixels) and the stubbed rectangle follows from that. Runs the
 * readable source and the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/sticky/sticky.js', 'assets/sticky/sticky.min.js'];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

const ON = 'imagint-sticky-yes';

/**
 * @param {string} src     Script to run.
 * @param {object} o
 * @param {string} o.cls   Extra classes for the sticky element.
 * @param {object} o.data  data-* settings read by the stubbed getComputedStyle (offset, admin, on, ...).
 * @param {object} o.parent data-* settings of the parent box (display, flexDirection, alignItems, overflowX ...).
 * @param {number} o.nat   Where the element would sit with no sticky at the start, in viewport pixels.
 */
function boot(src, { cls = '', data = {}, parent = {}, editor = false, nat = 500 } = {}) {
	const attrs = (obj) => Object.keys(obj).map((k) => `data-${k.replace(/[A-Z]/g, (c) => '-' + c.toLowerCase())}="${obj[k]}"`).join(' ');
	const dom = new JSDOM(
		`<body class="${editor ? 'elementor-editor-active' : ''}"><div id="p" ${attrs(parent)}><div id="s" class="${ON} ${cls}" ${attrs(data)}></div></div></body>`,
		{ url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }
	);
	const win = dom.window;
	win.__nat = nat; // Where the element would sit with no sticky, in viewport pixels.
	win.pageYOffset = 0;

	win.getComputedStyle = (el) => {
		const d = el.dataset || {};
		return {
			display: d.display || 'block',
			flexDirection: d.flexDirection || 'row',
			alignItems: d.alignItems || 'normal',
			alignSelf: d.alignSelf || 'auto',
			overflowX: d.overflowX || 'visible',
			overflowY: d.overflowY || 'visible',
			margin: '',
			order: '',
			gridArea: '',
			getPropertyValue: (name) => {
				if (name === '--imagint-sticky-offset') return (d.offset || '0') + 'px';
				if (name === '--imagint-sticky-admin') return (d.admin || '0') + 'px';
				if (name === '--imagint-sticky-on') return d.on || '';
				return '';
			},
		};
	};

	win.Element.prototype.getBoundingClientRect = function () {
		const h = 50;
		const d = this.dataset || {};
		const line = parseFloat(d.offset || 0) + parseFloat(d.admin || 0);
		let top = 0;
		if (this.classList.contains('imagint-sticky-placeholder')) {
			top = win.__nat;
		} else if (this.id === 's') {
			if (this.classList.contains('imagint-sticky-fixed')) {
				top = line;
			} else if (this.classList.contains('imagint-sticky-mode-parent')) {
				// What position: sticky does in a browser.
				top = this.classList.contains('imagint-sticky-edge-bottom') ? Math.min(win.__nat, win.innerHeight - parseFloat(d.offset || 0) - h) : Math.max(win.__nat, line);
			} else {
				top = win.__nat;
			}
		}
		return { left: 20, top, width: 100, height: h, right: 120, bottom: top + h, x: 20, y: top };
	};

	win.eval(read(src));
	return win;
}

const el = (win) => win.document.getElementById('s');
async function scrollTo(win, y, nat) {
	win.pageYOffset = y;
	win.__nat = nat;
	win.dispatchEvent(new win.Event('scroll'));
	await wait(60);
}

for (const src of SOURCES) {
	// Height 80px normally, 50px with the stuck styles.
	const shrinks = (win) => Object.defineProperty(el(win), 'offsetHeight', { get() { return this.classList.contains('imagint-is-stuck') ? 50 : 80; } });

	test(`${src}: "Start After Scrolling" delays the stuck styles`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-page imagint-sticky-edge-top' });
		const style = win.getComputedStyle;
		win.getComputedStyle = (node) => {
			const cs = style(node);
			const get = cs.getPropertyValue;
			cs.getPropertyValue = (name) => (name === '--imagint-sticky-after' ? '100' : get(name));
			return cs;
		};
		await wait(60);
		await scrollTo(win, 40, -40);
		assert.ok(el(win).classList.contains('imagint-sticky-fixed'), 'already fixed');
		assert.ok(!el(win).classList.contains('imagint-is-stuck'), 'not yet restyled');
		await scrollTo(win, 150, -150);
		assert.ok(el(win).classList.contains('imagint-is-stuck'));
	});

	test(`${src}: a shrinking element in mode parent keeps the page flow height`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-parent imagint-sticky-edge-top' });
		shrinks(win);
		await wait(60);
		await scrollTo(win, 800, -300);
		assert.equal(el(win).style.marginBottom, '30px');
		await scrollTo(win, 0, 500);
		assert.equal(el(win).style.marginBottom, '');
	});

	test(`${src}: resizing while shrunk keeps the placeholder at the full height`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-page imagint-sticky-edge-top' });
		shrinks(win);
		await wait(60);
		await scrollTo(win, 700, -200);
		win.dispatchEvent(new win.Event('resize'));
		await wait(60);
		assert.equal(el(win).previousElementSibling.style.height, '80px');
		assert.ok(el(win).classList.contains('imagint-is-stuck'));
		assert.equal(el(win).style.marginBottom, '');
	});

	test(`${src}: mode parent adds the stuck class once the element reaches its edge`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-parent imagint-sticky-edge-top', data: { offset: 20 } });
		await wait(60);
		assert.ok(!el(win).classList.contains('imagint-is-stuck'), 'not stuck at the top of the page');

		await scrollTo(win, 800, -300); // Natural spot is far above: it sits at the 20px line.
		assert.ok(el(win).classList.contains('imagint-is-stuck'));

		await scrollTo(win, 200, 300); // Natural spot is back in view below the line.
		assert.ok(!el(win).classList.contains('imagint-is-stuck'));
	});

	test(`${src}: mode parent with a bottom edge is stuck while it sits below the screen`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-parent imagint-sticky-edge-bottom', data: { offset: 10 }, nat: 900 });
		await wait(60);
		assert.ok(el(win).classList.contains('imagint-is-stuck'), 'pinned to the bottom while its natural spot is off screen');

		await scrollTo(win, 600, 300); // Natural spot is inside the screen: it sits there.
		assert.ok(!el(win).classList.contains('imagint-is-stuck'));
	});

	test(`${src}: a flex row that stretches the element is repaired, a column and a centred row are not`, async () => {
		let win = boot(src, { cls: 'imagint-sticky-mode-parent imagint-sticky-fix-yes', parent: { display: 'flex', flexDirection: 'row', alignItems: 'normal' } });
		await wait(60);
		assert.equal(el(win).style.alignSelf, 'flex-start');

		win = boot(src, { cls: 'imagint-sticky-mode-parent imagint-sticky-fix-yes', parent: { display: 'flex', flexDirection: 'column' } });
		await wait(60);
		assert.equal(el(win).style.alignSelf, '');

		win = boot(src, { cls: 'imagint-sticky-mode-parent imagint-sticky-fix-yes', parent: { display: 'flex', flexDirection: 'row', alignItems: 'center' } });
		await wait(60);
		assert.equal(el(win).style.alignSelf, '');

		win = boot(src, { cls: 'imagint-sticky-mode-parent', parent: { display: 'flex', flexDirection: 'row', alignItems: 'normal' } });
		await wait(60);
		assert.equal(el(win).style.alignSelf, '', 'the repair switch is off');
	});

	test(`${src}: a parent with overflow hidden is changed to clip`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-parent imagint-sticky-fix-yes', parent: { overflowX: 'hidden', overflowY: 'hidden' } });
		await wait(60);
		const p = win.document.getElementById('p');
		assert.equal(p.style.getPropertyValue('overflow-x'), 'clip');
		assert.equal(p.style.getPropertyValue('overflow-y'), 'clip');
	});

	test(`${src}: mode page fixes the element and leaves a placeholder, then gives it back`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-page imagint-sticky-edge-top' });
		await wait(60);
		assert.ok(!el(win).classList.contains('imagint-sticky-fixed'), 'not fixed while it is still in view');
		assert.equal(win.document.querySelectorAll('.imagint-sticky-placeholder').length, 0);

		await scrollTo(win, 700, -200);
		assert.ok(el(win).classList.contains('imagint-sticky-fixed'));
		assert.ok(el(win).classList.contains('imagint-is-stuck'));
		assert.equal(el(win).style.width, '100px');
		const ph = el(win).previousElementSibling;
		assert.ok(ph && ph.classList.contains('imagint-sticky-placeholder'), 'a placeholder keeps the space');
		assert.equal(ph.style.height, '50px');

		await scrollTo(win, 100, 400);
		assert.ok(!el(win).classList.contains('imagint-sticky-fixed'));
		assert.ok(!el(win).classList.contains('imagint-is-stuck'));
		assert.equal(win.document.querySelectorAll('.imagint-sticky-placeholder').length, 0);
		assert.equal(el(win).style.width, '');
	});

	test(`${src}: mode page waits for the offset plus the admin bar`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-page imagint-sticky-edge-top', data: { offset: 80, admin: 32 } });
		await wait(60);
		await scrollTo(win, 400, 150); // 150px from the top: still below the 112px line.
		assert.ok(!el(win).classList.contains('imagint-sticky-fixed'));
		await scrollTo(win, 450, 100); // Crossed the line.
		assert.ok(el(win).classList.contains('imagint-sticky-fixed'));
	});

	test(`${src}: mode page with a bottom edge is fixed while its natural spot is below the screen`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-page imagint-sticky-edge-bottom', data: { offset: 0 }, nat: 900 });
		await wait(60);
		assert.ok(el(win).classList.contains('imagint-sticky-fixed'), 'natural spot is below the 768px screen');
		await scrollTo(win, 600, 300);
		assert.ok(!el(win).classList.contains('imagint-sticky-fixed'));
	});

	test(`${src}: a screen size set to "Not sticky" leaves the element alone`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-page imagint-sticky-edge-top', data: { on: 'static' } });
		await wait(60);
		await scrollTo(win, 700, -200);
		assert.ok(!el(win).classList.contains('imagint-sticky-fixed'));
		assert.ok(!el(win).classList.contains('imagint-is-stuck'));
	});

	test(`${src}: mode page never runs inside the editor`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-page imagint-sticky-edge-top', editor: true });
		await wait(60);
		await scrollTo(win, 700, -200);
		assert.ok(!el(win).classList.contains('imagint-sticky-fixed'));
		assert.equal(win.document.querySelectorAll('.imagint-sticky-placeholder').length, 0);
	});

	test(`${src}: smart header hides when scrolling down and returns when scrolling up`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-page imagint-sticky-edge-top imagint-sticky-smart-yes' });
		await wait(60);
		await scrollTo(win, 300, -300);
		await scrollTo(win, 340, -340);
		assert.ok(el(win).classList.contains('imagint-sticky-hidden'), 'hidden on the way down');

		await scrollTo(win, 320, -320);
		assert.ok(!el(win).classList.contains('imagint-sticky-hidden'), 'back on the way up');
	});

	test(`${src}: switching Sticky off releases a fixed element`, async () => {
		const win = boot(src, { cls: 'imagint-sticky-mode-page imagint-sticky-edge-top' });
		await wait(60);
		await scrollTo(win, 700, -200);
		assert.ok(el(win).classList.contains('imagint-sticky-fixed'));

		el(win).classList.remove(ON);
		await scrollTo(win, 710, -210);
		assert.ok(!el(win).classList.contains('imagint-sticky-fixed'));
		assert.equal(win.document.querySelectorAll('.imagint-sticky-placeholder').length, 0);
	});
}
