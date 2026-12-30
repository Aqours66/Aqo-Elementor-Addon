'use strict';

/**
 * Variation swatches: a click sets WooCommerce's dropdown and fires "change",
 * a second click takes the choice back, options WooCommerce removed show as
 * unavailable, and the chosen name appears next to the attribute label.
 * Runs the readable source and the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/swatches/swatches.js', 'assets/swatches/swatches.min.js'];

const html =
	'<form class="variations_form"><label for="pa_color">Colour</label>' +
	'<div class="imagint-sw" data-show-value="1"><div class="imagint-sw__select">' +
	'<select id="pa_color"><option value="">Choose</option><option value="red">Red</option><option value="blue">Blue</option></select></div>' +
	'<ul class="imagint-sw__list">' +
	'<li><button type="button" class="imagint-sw__item" data-value="red" data-label="Red" aria-pressed="false"></button></li>' +
	'<li><button type="button" class="imagint-sw__item" data-value="blue" data-label="Blue" aria-pressed="false"></button></li>' +
	'<li><button type="button" class="imagint-sw__item" data-value="green" data-label="Green" aria-pressed="false"></button></li>' +
	'</ul></div></form>';

function boot(src) {
	const dom = new JSDOM(`<body>${html}</body>`, { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	win.eval(read(src));
	return new Promise((resolve) => setTimeout(() => resolve(win), 20));
}

for (const src of SOURCES) {
	test(`swatches (${src}): the dropdown is hidden from users, swatches are ready, a missing option is unavailable`, async () => {
		const win = await boot(src);
		const wrap = win.document.querySelector('.imagint-sw');
		assert.equal(wrap.classList.contains('is-ready'), true);
		assert.equal(wrap.querySelector('select').getAttribute('aria-hidden'), 'true');
		const [red, , green] = win.document.querySelectorAll('.imagint-sw__item');
		assert.equal(red.classList.contains('is-unavailable'), false);
		// "green" is not in the dropdown: WooCommerce removed it because no variation matches.
		assert.equal(green.classList.contains('is-unavailable'), true);
		assert.equal(green.getAttribute('aria-disabled'), 'true');
	});

	test(`swatches (${src}): a click sets the dropdown, fires change and names the choice`, async () => {
		const win = await boot(src);
		const select = win.document.querySelector('select');
		let changes = 0;
		select.addEventListener('change', () => changes++);
		const [red, blue] = win.document.querySelectorAll('.imagint-sw__item');

		red.click();
		assert.equal(select.value, 'red');
		assert.ok(changes >= 1);
		assert.equal(red.classList.contains('is-selected'), true);
		assert.equal(red.getAttribute('aria-pressed'), 'true');
		assert.equal(win.document.querySelector('.imagint-sw__value').textContent, ': Red');

		blue.click();
		assert.equal(select.value, 'blue');
		assert.equal(red.classList.contains('is-selected'), false);
	});

	test(`swatches (${src}): a second click takes the choice back, an unavailable swatch does nothing`, async () => {
		const win = await boot(src);
		const select = win.document.querySelector('select');
		const [red, , green] = win.document.querySelectorAll('.imagint-sw__item');

		red.click();
		red.click();
		assert.equal(select.value, '');
		assert.equal(red.classList.contains('is-selected'), false);
		assert.equal(win.document.querySelector('.imagint-sw__value').textContent, '');

		green.click();
		assert.equal(select.value, '');
	});

	test(`swatches (${src}): a change made by WooCommerce (the Clear link) updates the swatches`, async () => {
		const win = await boot(src);
		const select = win.document.querySelector('select');
		const red = win.document.querySelector('.imagint-sw__item');
		red.click();
		select.value = '';
		select.dispatchEvent(new win.Event('change', { bubbles: true }));
		assert.equal(red.classList.contains('is-selected'), false);
	});
}
