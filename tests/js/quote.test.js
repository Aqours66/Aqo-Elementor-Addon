'use strict';

/**
 * Request a quote (page script): opening the form from a product or cart button, what it sends, closing
 * it (Escape, X, backdrop, focus back), checking the form before sending, success, errors, and the
 * retry with a fresh token when the page's token has expired. Runs the source and the minified build.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');
const { settle } = require('./fake-clock');

const SOURCES = ['assets/quote/quote.js', 'assets/quote/quote.min.js'];

const PAGE = `
<form class="cart"><input class="qty" name="quantity" value="3"><input type="hidden" name="variation_id" value="0">
  <button type="button" id="pbtn" data-imagint-quote="product" data-product="42">Request a quote</button></form>
<button type="button" id="cbtn" data-imagint-quote="cart" data-product="0">Quote the cart</button>
<div class="imagint-quote-modal" id="imagint-quote-modal" role="dialog" hidden>
  <div class="imagint-quote-box"><button type="button" class="imagint-quote-close" data-imagint-quote-close>x</button>
  <form class="imagint-quote-form" novalidate>
    <input type="hidden" name="source" value="product"><input type="hidden" name="product_id" value="0"><input type="hidden" name="qty" value="1">
    <input type="text" name="name"><input type="email" name="email"><input type="text" name="message"><input type="text" name="website" tabindex="-1">
    <p class="imagint-quote-status"></p><button type="submit" class="imagint-quote-send">Send</button>
  </form></div></div>`;

function boot(src, replies = []) {
	const dom = new JSDOM('<html><body>' + PAGE + '</body></html>', { url: 'https://shop.test/', runScripts: 'outside-only' });
	const win = dom.window;
	const calls = [];
	win.imagintQuote = { url: '/wp-admin/admin-ajax.php', nonce: 'N1', sending: 'Sending...', error: 'Oops' };
	win.fetch = (url, init) => {
		calls.push({ url, body: init.body });
		const next = replies.shift();
		if (next instanceof Error) {
			return Promise.reject(next);
		}
		return Promise.resolve({ json: () => Promise.resolve(next || { success: true, data: { message: 'Thanks!' } }) });
	};
	win.eval(read(src));
	const doc = win.document;
	const $ = (s) => doc.querySelector(s);
	const fill = (name, email) => {
		$('input[name="name"]').value = name;
		$('input[name="email"]').value = email;
	};
	const submit = () => $('.imagint-quote-form').dispatchEvent(new win.Event('submit', { bubbles: true, cancelable: true }));
	const key = (k, extra = {}) => doc.dispatchEvent(new win.KeyboardEvent('keydown', Object.assign({ key: k, bubbles: true }, extra)));
	return { win, doc, $, calls, fill, submit, key, modal: () => $('#imagint-quote-modal') };
}

for (const src of SOURCES) {
	test(`${src}: a product button opens the form for that product with the quantity beside it`, () => {
		const t = boot(src);
		t.$('#pbtn').click();
		assert.equal(t.modal().hidden, false);
		assert.equal(t.$('input[name="source"]').value, 'product');
		assert.equal(t.$('input[name="product_id"]').value, '42');
		assert.equal(t.$('input[name="qty"]').value, '3');
		assert.ok(t.doc.documentElement.classList.contains('imagint-quote-open'));
	});

	test(`${src}: a chosen variation is quoted instead of the parent product`, () => {
		const t = boot(src);
		t.$('input[name="variation_id"]').value = '77';
		t.$('#pbtn').click();
		assert.equal(t.$('input[name="product_id"]').value, '77');
	});

	test(`${src}: a nonsense quantity becomes 1 and a huge one is capped`, () => {
		const t = boot(src);
		t.$('.qty').value = 'abc';
		t.$('#pbtn').click();
		assert.equal(t.$('input[name="qty"]').value, '1');
		t.$('.qty').value = '5000';
		t.$('#pbtn').click();
		assert.equal(t.$('input[name="qty"]').value, '999');
	});

	test(`${src}: the cart button asks for the cart`, () => {
		const t = boot(src);
		t.$('#cbtn').click();
		assert.equal(t.$('input[name="source"]').value, 'cart');
		assert.equal(t.$('input[name="qty"]').value, '1');
	});

	test(`${src}: Escape, the X and the backdrop close it, and focus goes back to the button`, () => {
		const t = boot(src);
		for (const how of ['escape', 'x', 'backdrop']) {
			t.$('#pbtn').focus();
			t.$('#pbtn').click();
			assert.equal(t.modal().hidden, false, how);
			if (how === 'escape') {
				t.key('Escape');
			} else if (how === 'x') {
				t.$('.imagint-quote-close').click();
			} else {
				t.modal().click();
			}
			assert.equal(t.modal().hidden, true, how);
			assert.equal(t.doc.activeElement.id, 'pbtn', how + ': focus returns');
			assert.equal(t.doc.documentElement.classList.contains('imagint-quote-open'), false);
		}
	});

	test(`${src}: a click inside the box does not close it`, () => {
		const t = boot(src);
		t.$('#pbtn').click();
		t.$('.imagint-quote-box').click();
		assert.equal(t.modal().hidden, false);
	});

	test(`${src}: Tab stays inside the form`, () => {
		const t = boot(src);
		t.$('#pbtn').click();
		const last = t.$('.imagint-quote-send');
		last.focus();
		t.key('Tab');
		assert.equal(t.doc.activeElement, t.$('.imagint-quote-close'), 'wraps to the first control');
	});

	test(`${src}: nothing is sent without a name or with a bad email`, () => {
		const t = boot(src);
		t.$('#pbtn').click();
		t.fill('', 'a@b.co');
		t.submit();
		assert.equal(t.calls.length, 0);
		assert.match(t.$('.imagint-quote-status').textContent, /name/i);

		t.fill('Anna', 'nope');
		t.submit();
		assert.equal(t.calls.length, 0);
		assert.ok(t.$('.imagint-quote-status').classList.contains('is-error'));
	});

	test(`${src}: a good form is sent with the token and shows the thank-you`, async () => {
		const t = boot(src);
		t.$('#pbtn').click();
		t.fill('Anna', 'anna@example.test');
		t.submit();
		await settle();

		assert.equal(t.calls.length, 1);
		assert.equal(t.calls[0].url, '/wp-admin/admin-ajax.php');
		const body = t.calls[0].body;
		assert.equal(body.get('action'), 'imagint_quote_submit');
		assert.equal(body.get('nonce'), 'N1');
		assert.equal(body.get('name'), 'Anna');
		assert.equal(body.get('email'), 'anna@example.test');
		assert.equal(body.get('product_id'), '42');
		assert.equal(body.get('qty'), '3');
		assert.equal(body.get('website'), '', 'the trap field is sent empty, for the server to check');

		assert.equal(t.$('.imagint-quote-status').textContent, 'Thanks!');
		assert.ok(t.$('.imagint-quote-form').classList.contains('is-done'));
		assert.equal(t.$('.imagint-quote-send').disabled, false);
	});

	test(`${src}: a refusal from the server is shown`, async () => {
		const t = boot(src, [{ success: false, data: { message: 'Too many requests.' } }]);
		t.$('#pbtn').click();
		t.fill('Anna', 'a@b.co');
		t.submit();
		await settle();
		assert.equal(t.$('.imagint-quote-status').textContent, 'Too many requests.');
		assert.ok(t.$('.imagint-quote-status').classList.contains('is-error'));
		assert.equal(t.$('.imagint-quote-send').disabled, false, 'the visitor can try again');
	});

	test(`${src}: an expired token is replaced and the request is sent once more`, async () => {
		const t = boot(src, [{ success: false, data: { nonce: true } }, { success: true, data: { nonce: 'N2' } }, { success: true, data: { message: 'Thanks!' } }]);
		t.$('#pbtn').click();
		t.fill('Anna', 'a@b.co');
		t.submit();
		await settle();

		assert.equal(t.calls.length, 3);
		assert.equal(t.calls[1].body.get('action'), 'imagint_quote_nonce');
		assert.equal(t.calls[2].body.get('nonce'), 'N2');
		assert.equal(t.$('.imagint-quote-status').textContent, 'Thanks!');
	});

	test(`${src}: it only retries once`, async () => {
		const t = boot(src, [{ success: false, data: { nonce: true } }, { success: true, data: { nonce: 'N2' } }, { success: false, data: { nonce: true, message: 'Still no' } }]);
		t.$('#pbtn').click();
		t.fill('Anna', 'a@b.co');
		t.submit();
		await settle();
		assert.equal(t.calls.length, 3, 'no endless loop');
		assert.equal(t.$('.imagint-quote-status').textContent, 'Still no');
	});

	test(`${src}: a network failure shows the error text and frees the button`, async () => {
		const t = boot(src, [new Error('offline')]);
		t.$('#pbtn').click();
		t.fill('Anna', 'a@b.co');
		t.submit();
		await settle();
		assert.equal(t.$('.imagint-quote-status').textContent, 'Oops');
		assert.equal(t.$('.imagint-quote-send').disabled, false);
	});

	test(`${src}: the form does not open when the page has no form`, () => {
		const dom = new JSDOM('<html><body><button data-imagint-quote="product" data-product="1">q</button></body></html>', { url: 'https://shop.test/', runScripts: 'outside-only' });
		dom.window.imagintQuote = {};
		dom.window.eval(read(src));
		assert.doesNotThrow(() => dom.window.document.querySelector('button').click());
	});
}
