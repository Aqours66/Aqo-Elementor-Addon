'use strict';

/**
 * Gift options, block checkout script: the box is placed under the order notes (or above the Place
 * order button), a wrap choice goes to the Store API, the name and message ride along with the
 * Place order request, a failed update undoes the tick, and the classic checkout only gets the
 * "a style ticks the wrap box" help. Runs the readable source and the minified build.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/gift-options/gift-options.js', 'assets/gift-options/gift-options.min.js'];

const CFG = {
	ns: 'imagint-gift',
	title: 'Gift options',
	wrapOn: true,
	wrapText: 'Wrap my order as a gift',
	styles: ['Gift wrap'],
	prices: ['RM 5.00'],
	messageOn: true,
	toOn: true,
	toLabel: 'To',
	msgLabel: 'Gift message',
	max: 200,
	maxTo: 60,
	state: { wrap: false, style: 0, to: '', message: '' },
	error: 'Could not update.',
};

function boot(src, { cfg = CFG, html, failUpdate = false } = {}) {
	const body =
		html ||
		'<div class="wp-block-woocommerce-checkout"><div class="wc-block-checkout__order-notes"></div><div class="wc-block-checkout__actions"></div></div>';
	const dom = new JSDOM(`<body>${body}</body>`, { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	win.imagintGift = JSON.parse(JSON.stringify(cfg));
	win.updates = [];
	win.extension = [];
	win.wc = {
		blocksCheckout: {
			extensionCartUpdate: (arg) => {
				win.updates.push(arg);
				return failUpdate ? Promise.reject(new Error('no')) : Promise.resolve({});
			},
		},
	};
	let listener = null;
	win.wp = {
		data: {
			subscribe: (fn) => {
				listener = fn;
			},
			select: () => ({ getCartData: () => ({ extensions: win.cartExt ? { 'imagint-gift': win.cartExt } : {} }) }),
			dispatch: () => ({ setExtensionData: (ns, data) => win.extension.push([ns, data]) }),
		},
	};
	win.eval(read(src));
	win.tick = () => listener && listener();
	return win;
}

// Objects made inside jsdom have another Object prototype: compare them as JSON.
const same = (actual, expected, message) => assert.equal(JSON.stringify(actual), JSON.stringify(expected), message);

const settle = () => new Promise((r) => setTimeout(r, 0));

for (const src of SOURCES) {
	test(`${src}: the box sits right under the order notes`, () => {
		const win = boot(src);
		const box = win.document.getElementById('imagint-gift');
		assert.ok(box, 'box was drawn');
		assert.equal(box.previousElementSibling.className, 'wc-block-checkout__order-notes');
		assert.equal(box.querySelector('.imagint-gift__title').textContent, 'Gift options');
		assert.equal(box.querySelector('.imagint-gift__price').textContent, 'RM 5.00');
	});

	test(`${src}: without order notes it goes above the Place order button`, () => {
		const win = boot(src, { html: '<div class="wp-block-woocommerce-checkout"><div class="wc-block-checkout__actions"></div></div>' });
		const box = win.document.getElementById('imagint-gift');
		assert.equal(box.nextElementSibling.className, 'wc-block-checkout__actions');
	});

	test(`${src}: nothing happens on a classic checkout page`, () => {
		const win = boot(src, { html: '<form class="woocommerce-checkout"></form>' });
		assert.equal(win.document.getElementById('imagint-gift'), null);
	});

	test(`${src}: ticking the wrap box sends the choice to the Store API`, () => {
		const win = boot(src);
		const tick = win.document.querySelector('input[name="imagint_gift_wrap"]');
		tick.checked = true;
		tick.dispatchEvent(new win.Event('change', { bubbles: true }));
		same(win.updates, [{ namespace: 'imagint-gift', data: { wrap: 1 } }]);
	});

	test(`${src}: a failed update undoes the tick and says so`, async () => {
		const win = boot(src, { failUpdate: true });
		const tick = win.document.querySelector('input[name="imagint_gift_wrap"]');
		tick.checked = true;
		tick.dispatchEvent(new win.Event('change', { bubbles: true }));
		await settle();
		assert.equal(tick.checked, false);
		const error = win.document.querySelector('.imagint-gift__error');
		assert.equal(error.hidden, false);
		assert.equal(error.textContent, 'Could not update.');
	});

	test(`${src}: the name and message travel with the Place order request`, () => {
		const win = boot(src);
		const to = win.document.getElementById('imagint_gift_to');
		const msg = win.document.getElementById('imagint_gift_message');
		to.value = 'Mum';
		to.dispatchEvent(new win.Event('input', { bubbles: true }));
		msg.value = 'Happy birthday';
		msg.dispatchEvent(new win.Event('input', { bubbles: true }));
		same(win.extension.pop(), ['imagint-gift', { to: 'Mum', message: 'Happy birthday' }]);
		assert.equal(msg.getAttribute('maxlength'), '200');
		// Typing alone does not reload the order summary; leaving the field saves it in the session.
		assert.equal(win.updates.length, 0);
		msg.dispatchEvent(new win.Event('change', { bubbles: true }));
		same(win.updates, [{ namespace: 'imagint-gift', data: { message: 'Happy birthday' } }]);
	});

	test(`${src}: with several styles, choosing one ticks the wrap and sends both`, () => {
		const win = boot(src, { cfg: Object.assign({}, CFG, { styles: ['Kraft', 'Ribbon'], prices: ['RM 4.00', 'RM 6.00'] }) });
		const radios = win.document.querySelectorAll('input[name="imagint_gift_style"]');
		assert.equal(radios.length, 2);
		radios[1].checked = true;
		radios[1].dispatchEvent(new win.Event('change', { bubbles: true }));
		assert.equal(win.document.querySelector('input[name="imagint_gift_wrap"]').checked, true);
		same(win.updates, [{ namespace: 'imagint-gift', data: { wrap: 1, style: 1 } }]);
	});

	test(`${src}: prices and the tick follow what the server says, and the box can hide`, () => {
		const win = boot(src);
		win.cartExt = { visible: true, wrap: true, style: 0, prices: ['Free'] };
		win.tick();
		const box = win.document.getElementById('imagint-gift');
		assert.equal(box.querySelector('.imagint-gift__price').textContent, 'Free');
		assert.equal(box.querySelector('input[name="imagint_gift_wrap"]').checked, true);
		win.cartExt = { visible: false, wrap: true, style: 0, prices: ['Free'] };
		win.tick();
		assert.equal(win.document.getElementById('imagint-gift'), null);
	});

	test(`${src}: classic checkout: a chosen style ticks the wrap box`, () => {
		const win = boot(src, {
			html:
				'<form class="woocommerce-checkout"><div id="imagint-gift"><input type="checkbox" name="imagint_gift_wrap" value="1"><input type="radio" name="imagint_gift_style" value="0"><input type="radio" name="imagint_gift_style" value="1"></div></form>',
		});
		const radio = win.document.querySelectorAll('input[name="imagint_gift_style"]')[1];
		radio.checked = true;
		radio.dispatchEvent(new win.Event('change', { bubbles: true }));
		assert.equal(win.document.querySelector('input[name="imagint_gift_wrap"]').checked, true);
	});
}
