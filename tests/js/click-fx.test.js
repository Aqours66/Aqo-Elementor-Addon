'use strict';

/** Click Effects: ripple on buttons, confetti after a form is sent and on add to cart. */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

for (const src of ['assets/click-fx/click-fx.js', 'assets/click-fx/click-fx.min.js']) {
	const boot = (body) => {
		const dom = new JSDOM(`<body>${body}</body>`, { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
		const win = dom.window;
		win.matchMedia = () => ({ matches: false });
		win.HTMLCanvasElement.prototype.getContext = () => ({ clearRect() {}, save() {}, restore() {}, translate() {}, rotate() {}, fillRect() {} });
		win.eval(read(src));
		return win;
	};
	const count = (win, cls) => win.document.querySelectorAll(cls).length;

	test(`${src}: ripple only on buttons by default, without changing the button`, () => {
		const win = boot('<div class="imagint-cfx-ripple-yes"><p id="p">text</p><button id="b">Go</button></div>');
		win.document.getElementById('p').click();
		assert.equal(count(win, '.imagint-ripple'), 0);
		win.document.getElementById('b').click();
		assert.equal(count(win, '.imagint-ripple'), 1);
		assert.equal(win.document.getElementById('b').innerHTML, 'Go');
	});

	test(`${src}: confetti after a form is sent, only inside a switched-on element`, () => {
		const win = boot('<div class="imagint-cfx-form-yes"><form id="a"></form></div><form id="b"></form>');
		const send = (id) => win.document.getElementById(id).dispatchEvent(new win.CustomEvent('imagint-form:success', { bubbles: true }));
		send('b');
		assert.equal(count(win, '.imagint-confetti'), 0);
		send('a');
		assert.equal(count(win, '.imagint-confetti'), 1);
	});
}
