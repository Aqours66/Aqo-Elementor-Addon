'use strict';

/**
 * Compare: buttons are painted from the cookie, a click adds and removes, the
 * list is capped, the bar follows, and the table is filled from the server.
 * Runs the readable source and the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/compare/compare.js', 'assets/compare/compare.min.js'];

const btn = (id) =>
	`<button type="button" class="imagint-cmp-btn" data-cmp-id="${id}" aria-pressed="false" ` +
	`data-text-add="Compare" data-text-added="Added" data-msg-full="Up to {max}"><span class="imagint-cmp-btn__text">Compare</span></button>`;

const bar =
	'<div class="imagint-cmp-bar" data-min="1" data-slots="1" data-text-count="{n} of {max}" data-msg-full="Up to {max}">' +
	'<span class="imagint-cmp-bar__count"></span><ul class="imagint-cmp-bar__items"></ul>' +
	'<div class="imagint-cmp-bar__notice" hidden></div>' +
	'<a class="imagint-cmp-bar__go is-disabled" href="/compare">Go</a></div>';

function boot(src, { cookie = '', html = '', cfg = {}, fetchImpl } = {}) {
	const dom = new JSDOM(`<body>${html}</body>`, { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	if (cookie) {
		win.document.cookie = cookie;
	}
	win.imagintCompare = Object.assign({ days: 30, max: 3, items: '/?wc-ajax=items', table: '/?wc-ajax=table' }, cfg);
	if (fetchImpl) {
		win.fetch = fetchImpl;
	}
	win.eval(read(src));
	return new Promise((resolve) => setTimeout(() => resolve(win), 20));
}

const ids = (win) => JSON.stringify(win.ImagintCompare.ids());
const json = (data) => Promise.resolve({ text: () => Promise.resolve(JSON.stringify({ success: true, data })) });

for (const src of SOURCES) {
	test(`compare (${src}): buttons are painted from the cookie`, async () => {
		const win = await boot(src, { cookie: 'imagint_compare=7%2C9', html: btn(7) + btn(8) });
		const [a, b] = win.document.querySelectorAll('.imagint-cmp-btn');
		assert.equal(a.classList.contains('is-active'), true);
		assert.equal(a.getAttribute('aria-pressed'), 'true');
		assert.equal(a.querySelector('.imagint-cmp-btn__text').textContent, 'Added');
		assert.equal(b.classList.contains('is-active'), false);
	});

	test(`compare (${src}): a click adds, writes the cookie, and a second click removes`, async () => {
		const win = await boot(src, { html: btn(5) });
		const button = win.document.querySelector('.imagint-cmp-btn');
		button.click();
		assert.equal(button.classList.contains('is-active'), true);
		assert.match(win.document.cookie, /imagint_compare=5/);
		assert.equal(ids(win), '[5]');
		button.click();
		assert.equal(button.classList.contains('is-active'), false);
		assert.doesNotMatch(win.document.cookie, /imagint_compare=5/);
	});

	test(`compare (${src}): the list is capped and says so`, async () => {
		const win = await boot(src, {
			cookie: 'imagint_compare=1%2C2%2C3',
			html: btn(4) + bar,
			fetchImpl: () => Promise.reject(new Error('offline')),
		});
		win.document.querySelector('.imagint-cmp-btn').click();
		assert.equal(ids(win), '[1,2,3]');
		const note = win.document.querySelector('.imagint-cmp-bar__notice');
		assert.equal(note.hidden, false);
		assert.equal(note.textContent, 'Up to 3');
	});

	test(`compare (${src}): the bar shows with the products, and Go waits for 2`, async () => {
		const fetchImpl = () => json({ ids: [11], items: [{ id: 11, title: 'Shirt', url: '/shirt', img: '/shirt.jpg' }] });
		const win = await boot(src, { cookie: 'imagint_compare=11', html: bar, fetchImpl });
		await new Promise((r) => setTimeout(r, 20));
		const el = win.document.querySelector('.imagint-cmp-bar');
		assert.equal(el.classList.contains('is-visible'), true);
		assert.equal(el.querySelector('.imagint-cmp-bar__count').textContent, '1 of 3');
		assert.equal(el.querySelector('.imagint-cmp-bar__item img').getAttribute('src'), '/shirt.jpg');
		assert.equal(el.querySelectorAll('.imagint-cmp-bar__slot').length, 2);
		assert.equal(el.querySelector('.imagint-cmp-bar__go').classList.contains('is-disabled'), true);
		win.ImagintCompare.add(12);
		assert.equal(el.querySelector('.imagint-cmp-bar__go').classList.contains('is-disabled'), false);
	});

	test(`compare (${src}): a product the server no longer knows is dropped`, async () => {
		const fetchImpl = () => json({ ids: [11], items: [{ id: 11, title: 'Shirt', url: '/s', img: '' }] });
		const win = await boot(src, { cookie: 'imagint_compare=11%2C99', html: bar, fetchImpl });
		await new Promise((r) => setTimeout(r, 20));
		assert.equal(ids(win), '[11]');
	});

	test(`compare (${src}): the table is filled once two products are picked`, async () => {
		const calls = [];
		const fetchImpl = (url) => {
			calls.push(url);
			return json({ ids: [1, 2], html: '<table class="imagint-cmp-table"></table>' });
		};
		const html =
			'<div class="imagint-cmp-table-wrap" data-cmp-table data-rows="price,cart" data-remove="1">' +
			'<div class="imagint-cmp-empty imagint-cmp-empty--none" hidden></div><div class="imagint-cmp-empty imagint-cmp-empty--one" hidden></div>' +
			'<div class="imagint-cmp-table-body"></div></div>';
		const win = await boot(src, { cookie: 'imagint_compare=1%2C2', html, fetchImpl });
		await new Promise((r) => setTimeout(r, 20));
		assert.equal(calls.length, 1);
		assert.match(calls[0], /ids=1%2C2/);
		assert.match(calls[0], /rows=price%2Ccart/);
		assert.ok(win.document.querySelector('.imagint-cmp-table-body .imagint-cmp-table'));
	});

	test(`compare (${src}): with fewer than two products the table shows its message`, async () => {
		const html =
			'<div class="imagint-cmp-table-wrap" data-cmp-table>' +
			'<div class="imagint-cmp-empty imagint-cmp-empty--none" hidden></div><div class="imagint-cmp-empty imagint-cmp-empty--one" hidden></div>' +
			'<div class="imagint-cmp-table-body"></div></div>';
		const win = await boot(src, { html });
		assert.equal(win.document.querySelector('.imagint-cmp-empty--none').hidden, false);
		assert.equal(win.document.querySelector('.imagint-cmp-empty--one').hidden, true);
		win.ImagintCompare.add(1);
		assert.equal(win.document.querySelector('.imagint-cmp-empty--none').hidden, true);
		assert.equal(win.document.querySelector('.imagint-cmp-empty--one').hidden, false);
	});

	test(`compare (${src}): clear empties the list and the cookie`, async () => {
		const win = await boot(src, { cookie: 'imagint_compare=1%2C2', html: btn(1) });
		win.ImagintCompare.clear();
		assert.equal(ids(win), '[]');
		assert.doesNotMatch(win.document.cookie, /imagint_compare=/);
	});
}
