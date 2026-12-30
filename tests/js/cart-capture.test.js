'use strict';

/**
 * Abandoned cart recovery, the checkout script: it sends a guest's email once it is valid, after they
 * stop typing (or leave the field), never an invalid address, never the same address twice, and
 * includes the first name when the checkout has it.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');
const { clock } = require('./fake-clock');

const SOURCES = ['assets/cart-recovery/capture.js', 'assets/cart-recovery/capture.min.js'];

function boot(src, html = '<input type="email" id="billing_email"><input id="billing_first_name" value=""><input type="text" id="other">') {
	const dom = new JSDOM('<html><body>' + html + '</body></html>', { url: 'https://shop.test/checkout/', runScripts: 'outside-only' });
	const win = dom.window;
	const ck = clock(win);
	const sent = [];
	win.imagintCartCapture = { url: '/wp-admin/admin-ajax.php', nonce: 'N1' };
	win.fetch = (url, init) => {
		sent.push({ url, body: init.body });
		return Promise.resolve({});
	};
	win.eval(read(src));
	const type = (el, value, ev = 'input') => {
		el.value = value;
		el.dispatchEvent(new win.Event(ev, { bubbles: true }));
	};
	return { win, doc: win.document, ck, sent, type, email: win.document.getElementById('billing_email') };
}

for (const src of SOURCES) {
	test(`${src}: a valid address is sent after the shopper stops typing`, () => {
		const t = boot(src);
		t.type(t.email, 'anna@example.test');
		t.ck.tick(800);
		assert.equal(t.sent.length, 0, 'still waiting for them to finish');
		t.ck.tick(200);
		assert.equal(t.sent.length, 1);
		assert.equal(t.sent[0].url, '/wp-admin/admin-ajax.php');
		assert.equal(t.sent[0].body.get('action'), 'imagint_ac_capture');
		assert.equal(t.sent[0].body.get('nonce'), 'N1');
		assert.equal(t.sent[0].body.get('email'), 'anna@example.test');
	});

	test(`${src}: typing on restarts the wait, so half-typed addresses are never sent`, () => {
		const t = boot(src);
		t.type(t.email, 'anna@exa');
		t.ck.tick(500);
		t.type(t.email, 'anna@example.test');
		t.ck.tick(500);
		assert.equal(t.sent.length, 0);
		t.ck.tick(500);
		assert.equal(t.sent.length, 1);
		assert.equal(t.sent[0].body.get('email'), 'anna@example.test');
	});

	test(`${src}: leaving the field sends at once`, () => {
		const t = boot(src);
		t.type(t.email, 'anna@example.test', 'change');
		t.ck.tick(1);
		assert.equal(t.sent.length, 1);
	});

	test(`${src}: an invalid address is never sent`, () => {
		const t = boot(src);
		for (const bad of ['', 'anna', 'anna@', '@example.test', 'anna@example', 'an na@example.test']) {
			t.type(t.email, bad, 'change');
			t.ck.tick(2000);
		}
		assert.equal(t.sent.length, 0);
	});

	test(`${src}: the same address is sent once, a new one is sent too`, () => {
		const t = boot(src);
		t.type(t.email, 'anna@example.test', 'change');
		t.ck.tick(1);
		t.type(t.email, 'anna@example.test', 'change');
		t.ck.tick(1);
		assert.equal(t.sent.length, 1);

		t.type(t.email, 'ben@example.test', 'change');
		t.ck.tick(1);
		assert.equal(t.sent.length, 2);
	});

	test(`${src}: the first name is sent along when the checkout has it`, () => {
		const t = boot(src);
		t.doc.getElementById('billing_first_name').value = ' Anna ';
		t.type(t.email, 'anna@example.test', 'change');
		t.ck.tick(1);
		assert.equal(t.sent[0].body.get('name'), 'Anna');
	});

	test(`${src}: other fields are ignored, and the block checkout field is found`, () => {
		const t = boot(src, '<input type="text" id="other"><input type="email" id="email">');
		t.type(t.doc.getElementById('other'), 'anna@example.test', 'change');
		t.ck.tick(1000);
		assert.equal(t.sent.length, 0, 'a text field is not the email field');

		t.type(t.doc.getElementById('email'), 'anna@example.test', 'change');
		t.ck.tick(1);
		assert.equal(t.sent.length, 1);
	});

	test(`${src}: a failed request is silent`, () => {
		const t = boot(src);
		t.win.fetch = () => Promise.reject(new Error('offline'));
		t.type(t.email, 'anna@example.test', 'change');
		assert.doesNotThrow(() => t.ck.tick(10));
	});

	test(`${src}: without settings it does nothing`, () => {
		const dom = new JSDOM('<html><body><input type="email" id="e"></body></html>', { runScripts: 'outside-only' });
		let called = 0;
		dom.window.fetch = () => {
			called++;
			return Promise.resolve({});
		};
		dom.window.eval(read(src));
		const e = dom.window.document.getElementById('e');
		e.value = 'a@b.co';
		e.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
		assert.equal(called, 0);
	});
}
