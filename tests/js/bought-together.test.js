'use strict';

/**
 * Frequently Bought Together: the total follows the ticked products, the add
 * request carries the right products, the Mini Cart event fires, and a
 * variable product of the page waits for the variation chosen in the page's
 * form. Runs the readable source and the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/bought-together/fbt.js', 'assets/bought-together/fbt.min.js'];
const JQUERY = fs.readFileSync(require.resolve('jquery/dist/jquery.js'), 'utf8');

const row = (id, price, extra = '') =>
	`<li class="imagint-fbt__row"><input type="checkbox" class="imagint-fbt__check" data-id="${id}" ${price === null ? '' : `data-price="${price}"`} ${extra}></li>`;
const pics = (...ids) => ids.map((id) => `<li class="imagint-fbt__pic" data-pic-for="${id}"></li>`).join('');

function page({ variable = false } = {}) {
	const main = variable ? row(1, null, 'data-main="1" data-variable="1" checked disabled') : row(1, 1200.5, 'data-main="1" checked disabled');
	return (
		(variable
			? '<form class="variations_form"><select name="attribute_pa_color"><option value="">Choose</option><option value="red">Red</option></select><input type="hidden" name="variation_id" value="0"></form>'
			: '') +
		`<div data-fbt data-main-id="1" data-variable="${variable ? 1 : 0}" data-btn-text="Add {count} to cart" data-text-choose="Choose options first" data-text-added="Added." data-text-cart="View cart">` +
		`<ul>${pics(1, 2, 3)}</ul><ul>${main}${row(2, 99.5, 'checked')}${row(3, 50, '')}</ul>` +
		'<span class="imagint-fbt__sum"></span><button type="button" class="imagint-fbt__btn"></button><div class="imagint-fbt__msg"></div></div>'
	);
}

function boot(src, opts = {}) {
	const dom = new JSDOM(`<body>${page(opts)}</body>`, { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	win.imagintFbt = { add: '/?wc-ajax=imagint_fbt_add', price: { symbol: 'RM', pos: 'left', dec: 2, dsep: '.', tsep: ',' } };
	win.eval(JQUERY);
	win.requests = [];
	win.fetch = (url, init) => {
		win.requests.push({ url, body: String(init.body) });
		return Promise.resolve({
			text: () =>
				Promise.resolve(
					JSON.stringify(win.reply || { success: true, data: { added: 2, fragments: { 'div.x': '<div class="x"></div>' }, cart_hash: 'h', cart_url: '/cart', errors: [] } })
				),
		});
	};
	win.eval(read(src));
	return new Promise((resolve) => setTimeout(() => resolve(win), 20));
}

const sum = (win) => win.document.querySelector('.imagint-fbt__sum').textContent;
const btnText = (win) => win.document.querySelector('.imagint-fbt__btn').textContent;
const tick = (win, id) => {
	const box = win.document.querySelector(`.imagint-fbt__check[data-id="${id}"]`);
	box.checked = !box.checked;
	box.dispatchEvent(new win.Event('change', { bubbles: true }));
};

for (const src of SOURCES) {
	test(`bought together (${src}): the total and the button follow the ticks, in the shop's price format`, async () => {
		const win = await boot(src);
		assert.equal(sum(win), 'RM1,300.00'); // 1200.50 + 99.50 (product 3 starts unticked)
		assert.equal(btnText(win), 'Add 2 to cart');

		tick(win, 3);
		assert.equal(sum(win), 'RM1,350.00');
		assert.equal(btnText(win), 'Add 3 to cart');
		assert.equal(win.document.querySelector('[data-pic-for="3"]').classList.contains('is-off'), false);

		tick(win, 2);
		assert.equal(sum(win), 'RM1,250.50');
		assert.equal(win.document.querySelector('[data-pic-for="2"]').classList.contains('is-off'), true);
	});

	test(`bought together (${src}): the button adds the ticked products and fires added_to_cart`, async () => {
		const win = await boot(src);
		let fired = null;
		win.jQuery(win.document.body).on('added_to_cart', (e, fragments, hash) => {
			fired = { fragments, hash };
		});

		win.document.querySelector('.imagint-fbt__btn').click();
		await new Promise((r) => setTimeout(r, 20));

		assert.equal(win.requests.length, 1);
		assert.match(win.requests[0].url, /imagint_fbt_add/);
		const sent = new URLSearchParams(win.requests[0].body);
		assert.equal(sent.get('ids'), '1,2');
		assert.equal(sent.get('main_id'), null);
		assert.equal(JSON.stringify(fired), JSON.stringify({ fragments: { 'div.x': '<div class="x"></div>' }, hash: 'h' })); // the objects come from the page's own realm
		const msg = win.document.querySelector('.imagint-fbt__msg');
		assert.match(msg.textContent, /Added\./);
		assert.equal(msg.querySelector('a').getAttribute('href'), '/cart');
	});

	test(`bought together (${src}): a refused add shows the shop's message`, async () => {
		const win = await boot(src);
		win.reply = { success: false, data: { message: 'Out of stock.' } };
		win.document.querySelector('.imagint-fbt__btn').click();
		await new Promise((r) => setTimeout(r, 20));
		const msg = win.document.querySelector('.imagint-fbt__msg');
		assert.equal(msg.textContent, 'Out of stock.');
		assert.equal(msg.classList.contains('is-error'), true);
		assert.equal(win.document.querySelector('.imagint-fbt__btn').disabled, false);
	});

	test(`bought together (${src}): a variable product of the page waits for its options`, async () => {
		const win = await boot(src, { variable: true });
		// Product 1 has no price yet: only product 2 counts, and the total says so.
		assert.equal(sum(win), 'RM99.50+');

		win.document.querySelector('.imagint-fbt__btn').click();
		await new Promise((r) => setTimeout(r, 10));
		assert.equal(win.requests.length, 0);
		assert.equal(win.document.querySelector('.imagint-fbt__msg').textContent, 'Choose options first');

		// The visitor chooses Red in the page's own form: WooCommerce reports the variation.
		win.document.querySelector('select').value = 'red';
		win.jQuery('form.variations_form').trigger('found_variation', [{ variation_id: 77, display_price: 1500 }]);
		assert.equal(sum(win), 'RM1,599.50');
		assert.equal(win.document.querySelector('.imagint-fbt__msg').textContent, '');

		win.document.querySelector('.imagint-fbt__btn').click();
		await new Promise((r) => setTimeout(r, 20));
		const sent = new URLSearchParams(win.requests[0].body);
		assert.equal(sent.get('ids'), '2');
		assert.equal(sent.get('main_id'), '1');
		assert.equal(sent.get('main_variation_id'), '77');
		assert.equal(sent.get('attr[attribute_pa_color]'), 'red');

		// Options cleared again: the product of the page waits once more.
		win.jQuery('form.variations_form').trigger('reset_data');
		assert.equal(sum(win), 'RM99.50+');
	});
}
