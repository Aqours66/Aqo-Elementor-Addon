'use strict';

/**
 * Theme Builder template screen: picking a type shows its own help box and hides
 * the "Where to show it" rows for the types the page decides by itself (Search
 * Results, 404, Author Archive, Date Archive, and the WooCommerce Cart, Checkout,
 * My Account and Thank You pages). Runs the readable source and the
 * minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = [
	'assets/theme-builder/admin.js',
	'assets/theme-builder/admin.min.js',
];

const TYPES = [
	'header', 'footer', 'loop-item', 'section', 'single', 'single-product',
	'product-archive', 'product-category', 'author-archive', 'date-archive',
	'cart', 'checkout', 'my-account', 'order-received',
	'search', 'not-found', 'popup',
];

// Which help box (if any) belongs to which type.
const BOXES = {
	'single-product': 'imagint-tb-product-only',
	'product-category': 'imagint-tb-prodcat-only',
	'author-archive': 'imagint-tb-author-only',
	'date-archive': 'imagint-tb-date-only',
	search: 'imagint-tb-search-only',
	'not-found': 'imagint-tb-notfound-only',
};

// Types whose "Where to show it" rows are hidden.
const NO_CONDITIONS = ['loop-item', 'section', 'search', 'not-found', 'author-archive', 'date-archive', 'cart', 'checkout', 'my-account', 'order-received'];

function boot(src) {
	const options = TYPES.map((t) => `<option value="${t}" data-hint="hint for ${t}">${t}</option>`).join('');
	const boxes = Object.values(BOXES).map((c) => `<section class="${c}"></section>`).join('');
	const dom = new JSDOM(
		'<div class="imagint-tb">' +
			`<select id="imagint_tb_type">${options}</select>` +
			'<p class="imagint-tb-type-hint"></p>' +
			'<section class="imagint-tb-cond-only"><div class="imagint-tb-rows"></div></section>' +
			boxes +
			'<button type="button" class="imagint-tb-add"></button>' +
			'</div>',
		{ runScripts: 'outside-only' }
	);
	const win = dom.window;
	win.eval(read(src));
	win.document.dispatchEvent(new win.Event('DOMContentLoaded'));

	const doc = win.document;
	const select = doc.getElementById('imagint_tb_type');
	return {
		choose(type) {
			select.value = type;
			select.dispatchEvent(new win.Event('change', { bubbles: true }));
		},
		shown(cls) {
			return doc.querySelector('.' + cls).style.display !== 'none';
		},
		hint() {
			return doc.querySelector('.imagint-tb-type-hint').textContent;
		},
	};
}

for (const src of SOURCES) {
	test(`${src}: the conditions rows are hidden only for types the page decides`, () => {
		const ui = boot(src);
		for (const type of TYPES) {
			ui.choose(type);
			assert.equal(
				ui.shown('imagint-tb-cond-only'),
				!NO_CONDITIONS.includes(type),
				`conditions for ${type}`
			);
		}
	});

	test(`${src}: each type shows its own help box and no other`, () => {
		const ui = boot(src);
		for (const type of TYPES) {
			ui.choose(type);
			for (const [boxType, cls] of Object.entries(BOXES)) {
				assert.equal(ui.shown(cls), boxType === type, `${cls} while ${type} is chosen`);
			}
		}
	});

	test(`${src}: the one-line hint follows the chosen type`, () => {
		const ui = boot(src);
		ui.choose('author-archive');
		assert.equal(ui.hint(), 'hint for author-archive');
		ui.choose('date-archive');
		assert.equal(ui.hint(), 'hint for date-archive');
		ui.choose('product-category');
		assert.equal(ui.hint(), 'hint for product-category');
	});
}
