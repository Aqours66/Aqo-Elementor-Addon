'use strict';

/**
 * Gift cards, the balance check box: sends the code, shows the answer as plain text, ignores an empty
 * box and shows the fallback text when the request fails.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');
const { settle } = require('./fake-clock');

const SOURCES = ['assets/gift-card/gift-card.js', 'assets/gift-card/gift-card.min.js'];

function boot(src, reply) {
	const dom = new JSDOM('<html><body><form data-imagint-gc-balance><input name="code"><button type="submit">Check</button><p class="imagint-gc-balance-result"></p></form></body></html>', { url: 'https://shop.test/', runScripts: 'outside-only' });
	const win = dom.window;
	const calls = [];
	win.imagintGiftCard = { url: '/wp-admin/admin-ajax.php', nonce: 'N1', error: 'Oops' };
	win.fetch = (url, init) => {
		calls.push({ url, body: init.body });
		return reply instanceof Error ? Promise.reject(reply) : Promise.resolve({ json: () => Promise.resolve(reply) });
	};
	win.eval(read(src));
	const form = win.document.querySelector('form');
	return {
		calls,
		out: () => win.document.querySelector('.imagint-gc-balance-result'),
		submit: (code) => {
			form.elements.code.value = code;
			form.dispatchEvent(new win.Event('submit', { bubbles: true, cancelable: true }));
		},
	};
}

for (const src of SOURCES) {
	test(`${src}: the code is sent and the balance is shown`, async () => {
		const t = boot(src, { success: true, data: { message: 'Balance: $25.00' } });
		t.submit('  GC-AAAA-BBBB-CCCC ');
		await settle();
		assert.equal(t.calls.length, 1);
		assert.equal(t.calls[0].body.get('action'), 'imagint_gc_balance');
		assert.equal(t.calls[0].body.get('nonce'), 'N1');
		assert.equal(t.calls[0].body.get('code'), 'GC-AAAA-BBBB-CCCC', 'trimmed');
		assert.equal(t.out().textContent, 'Balance: $25.00');
	});

	test(`${src}: an unknown card shows the message from the server`, async () => {
		const t = boot(src, { success: false, data: { message: 'We could not find that gift card.' } });
		t.submit('GC-X');
		await settle();
		assert.equal(t.out().textContent, 'We could not find that gift card.');
	});

	test(`${src}: the answer is placed as text, never as HTML`, async () => {
		const t = boot(src, { success: true, data: { message: '<img src=x onerror=alert(1)>' } });
		t.submit('GC-X');
		await settle();
		assert.equal(t.out().querySelector('img'), null);
		assert.equal(t.out().textContent, '<img src=x onerror=alert(1)>');
	});

	test(`${src}: an empty box sends nothing`, async () => {
		const t = boot(src, { success: true, data: { message: 'x' } });
		t.submit('   ');
		await settle();
		assert.equal(t.calls.length, 0);
	});

	test(`${src}: a failed request or an odd answer shows the fallback text`, async () => {
		const a = boot(src, new Error('offline'));
		a.submit('GC-X');
		await settle();
		assert.equal(a.out().textContent, 'Oops');

		const b = boot(src, { success: false });
		b.submit('GC-X');
		await settle();
		assert.equal(b.out().textContent, 'Oops');
	});
}
