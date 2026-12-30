'use strict';

/**
 * Product Filters, the mobile drawer: it appears only at or below the chosen width, adds the Filters
 * button (with the count of active filters), the overlay and the "Show results" button, opens and closes
 * with the right accessibility (focus, Escape, Tab trap, aria), closes after Apply, locks the page
 * scroll while open, and takes everything away on wide screens.
 */
const fs = require('fs');
const path = require('path');
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { ROOT, read } = require('./helpers');

const JQUERY = fs.readFileSync(path.join(ROOT, 'node_modules', 'jquery', 'dist', 'jquery.js'), 'utf8');
const SOURCES = ['assets/product-filter/product-filter.js', 'assets/product-filter/product-filter.min.js'];

function boot(src, { narrow = true, drawer = '767', side = 'left', apply = false, chips = 0 } = {}) {
	const chipHtml = Array.from({ length: chips }, () => '<span class="ipf-fchip">x</span>').join('');
	const html = `<div id="scope"><div class="ipf" role="group" data-target="products" data-ajax-url="/x" data-mode="instant" data-currency="RM" data-currency-pos="left" data-min="0" data-max="200" data-step="1"
		data-drawer="${drawer}" data-drawer-side="${side}" data-drawer-label="Filters" data-drawer-done="Show results" data-drawer-close="Close filters">
		<div class="ipf-fchips">${chipHtml}</div>
		<div class="ipf-group ipf-group--avail"><input type="checkbox" data-role="stock"></div>
		${apply ? '<div class="ipf-actions"><button type="button" class="ipf-apply">Apply</button></div>' : ''}</div></div>
		<div class="elementor-widget" data-id="abc"><div class="ilg" id="products" data-widget-id="abc" data-doc-id="7" data-ctx="0">OLD</div></div>`;
	const dom = new JSDOM('<!doctype html><body>' + html + '</body>', { runScripts: 'outside-only', url: 'https://shop.test/shop/' });
	const win = dom.window;

	// matchMedia that can change: tests flip "narrow" and call the listeners.
	const listeners = [];
	const state = { matches: narrow, query: '' };
	win.matchMedia = (q) => {
		state.query = q;
		return { get matches() { return state.matches; }, addEventListener: (_t, fn) => listeners.push(fn) };
	};
	win.fetch = () => Promise.resolve({ status: 200, text: () => Promise.resolve('{"success":true,"data":{"html":"<div class=\\"ilg\\" id=\\"products\\">NEW</div>"}}') });
	win.console.warn = () => {};
	win.elementorFrontend = { hooks: { addAction: () => {} } };
	win.eval(JQUERY);
	win.eval(read(src));

	const doc = win.document;
	const $ = (s) => doc.querySelector(s);
	return {
		win, doc, $, state,
		box: $('.ipf'),
		setNarrow: (v) => { state.matches = v; listeners.forEach((fn) => fn()); },
		key: (k, extra = {}) => $('.ipf').dispatchEvent(new win.KeyboardEvent('keydown', Object.assign({ key: k, bubbles: true, cancelable: true }, extra))),
	};
}

for (const src of SOURCES) {
	test(`${src}: on a wide screen nothing is added`, () => {
		const t = boot(src, { narrow: false });
		assert.equal(t.$('.ipf-drawer-toggle'), null);
		assert.equal(t.$('.ipf-drawer-overlay'), null);
		assert.equal(t.box.classList.contains('is-drawer'), false);
	});

	test(`${src}: on a narrow screen the button, the overlay and the buttons inside appear`, () => {
		const t = boot(src, { side: 'right' });
		assert.ok(t.$('.ipf-drawer-toggle'));
		assert.equal(t.$('.ipf-drawer-toggle span').textContent, 'Filters');
		assert.equal(t.$('.ipf-drawer-overlay').hidden, true);
		assert.ok(t.box.classList.contains('is-drawer'));
		assert.ok(t.box.classList.contains('is-drawer--right'));
		assert.equal(t.$('.ipf-drawer-done').textContent, 'Show results');
		assert.equal(t.$('.ipf-drawer-close').getAttribute('aria-label'), 'Close filters');
		assert.equal(t.$('.ipf-drawer-toggle').nextElementSibling.className, 'ipf-drawer-overlay', 'the button and overlay sit before the box');
		assert.equal(t.box.classList.contains('is-open'), false, 'closed to begin with');
	});

	test(`${src}: the breakpoint in the markup is the one that is asked for`, () => {
		const t = boot(src, { drawer: '1024' });
		assert.equal(t.state.query, '(max-width: 1024px)');
	});

	test(`${src}: the button opens it: dialog, focus inside, page scroll locked`, () => {
		const t = boot(src);
		t.$('.ipf-drawer-toggle').click();
		assert.ok(t.box.classList.contains('is-open'));
		assert.equal(t.$('.ipf-drawer-overlay').hidden, false);
		assert.equal(t.$('.ipf-drawer-toggle').getAttribute('aria-expanded'), 'true');
		assert.equal(t.box.getAttribute('role'), 'dialog');
		assert.equal(t.box.getAttribute('aria-modal'), 'true');
		assert.equal(t.doc.activeElement, t.$('.ipf-drawer-close'));
		assert.ok(t.doc.documentElement.classList.contains('ipf-drawer-lock'));
	});

	test(`${src}: the X, "Show results", the overlay and Escape each close it and return focus to the button`, () => {
		const t = boot(src);
		const closers = {
			x: () => t.$('.ipf-drawer-close').click(),
			done: () => t.$('.ipf-drawer-done').click(),
			overlay: () => t.$('.ipf-drawer-overlay').click(),
			escape: () => t.key('Escape'),
		};
		for (const [name, close] of Object.entries(closers)) {
			t.$('.ipf-drawer-toggle').click();
			assert.ok(t.box.classList.contains('is-open'), name + ' opened');
			close();
			assert.equal(t.box.classList.contains('is-open'), false, name);
			assert.equal(t.$('.ipf-drawer-overlay').hidden, true, name);
			assert.equal(t.$('.ipf-drawer-toggle').getAttribute('aria-expanded'), 'false', name);
			assert.equal(t.doc.activeElement, t.$('.ipf-drawer-toggle'), name + ' focus');
			assert.equal(t.doc.documentElement.classList.contains('ipf-drawer-lock'), false, name + ' scroll unlocked');
			assert.equal(t.box.getAttribute('role'), 'group', name + ' role back');
			assert.equal(t.box.hasAttribute('aria-modal'), false);
		}
	});

	test(`${src}: Tab wraps inside the open drawer`, () => {
		const t = boot(src);
		t.$('.ipf-drawer-toggle').click();
		t.$('.ipf-drawer-done').focus();
		t.key('Tab');
		assert.equal(t.doc.activeElement, t.$('.ipf-drawer-close'), 'last control to the first');
		t.$('.ipf-drawer-close').focus();
		t.key('Tab', { shiftKey: true });
		assert.equal(t.doc.activeElement, t.$('.ipf-drawer-done'), 'first control to the last');
	});

	test(`${src}: Tab does nothing special while the drawer is closed`, () => {
		const t = boot(src);
		const before = t.doc.activeElement;
		t.key('Tab');
		t.key('Escape');
		assert.equal(t.doc.activeElement, before);
	});

	test(`${src}: Apply (button mode) closes the drawer`, async () => {
		const t = boot(src, { apply: true });
		t.$('.ipf-drawer-toggle').click();
		t.$('.ipf-apply').click();
		await new Promise((r) => setTimeout(r, 10));
		assert.equal(t.box.classList.contains('is-open'), false);
	});

	test(`${src}: the button shows how many filters are active`, async () => {
		const t = boot(src, { chips: 2 });
		const badge = () => t.$('.ipf-drawer-count');
		assert.equal(badge().textContent, '2');
		assert.equal(badge().hidden, false);

		t.$('.ipf-fchips').innerHTML = '';
		await new Promise((r) => setTimeout(r, 10)); // the observer runs after the change
		assert.equal(badge().hidden, true, 'no active filter, no number');

		t.$('.ipf-fchips').innerHTML = '<span class="ipf-fchip">a</span>';
		await new Promise((r) => setTimeout(r, 10));
		assert.equal(badge().textContent, '1');
	});

	test(`${src}: widening the window takes the drawer away, narrowing brings it back`, () => {
		const t = boot(src);
		t.$('.ipf-drawer-toggle').click();
		t.setNarrow(false);
		assert.equal(t.$('.ipf-drawer-toggle'), null);
		assert.equal(t.box.classList.contains('is-drawer'), false);
		assert.equal(t.box.classList.contains('is-open'), false, 'closed on the way out');
		assert.equal(t.doc.documentElement.classList.contains('ipf-drawer-lock'), false, 'scroll unlocked on the way out');
		assert.equal(t.$('.ipf-drawer-close'), null);
		assert.equal(t.$('.ipf-drawer-done'), null);

		t.setNarrow(true);
		assert.ok(t.$('.ipf-drawer-toggle'));
		assert.equal(t.doc.querySelectorAll('.ipf-drawer-toggle').length, 1, 'never two buttons');
	});

	test(`${src}: a filter box without the drawer setting is left alone`, () => {
		const dom = new JSDOM('<!doctype html><body><div id="scope"><div class="ipf" data-target="products" data-ajax-url="/x" data-mode="instant"></div></div></body>', { runScripts: 'outside-only', url: 'https://shop.test/' });
		const win = dom.window;
		win.matchMedia = () => ({ matches: true, addEventListener() {} });
		win.elementorFrontend = { hooks: { addAction() {} } };
		win.eval(JQUERY);
		win.eval(read(src));
		assert.equal(win.document.querySelector('.ipf-drawer-toggle'), null);
		assert.equal(win.document.querySelector('.ipf').classList.contains('is-drawer'), false);
	});
}
