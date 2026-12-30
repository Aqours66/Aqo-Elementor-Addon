'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

for (const file of ['whatsapp-order.js', 'whatsapp-order.min.js']) {
	test(`${file}: message carries options and quantity, and waits for options`, () => {
		const values = JSON.stringify({ product: 'Tee & Co', options: '', quantity: '1', sku: '', link: 'https://x.test/tee' });
		const dom = new JSDOM(`
			<form class="cart" data-product_id="7">
				<label for="size">Size</label>
				<select id="size" name="attribute_pa_size"><option value="">Choose</option><option value="l">Large</option></select>
				<input name="quantity" value="3">
			</form>
			<div><a class="imagint-wao__btn" href="https://wa.me/6012?text=old" data-product-id="7" data-choose="Choose first"></a><p class="imagint-wao__msg" hidden></p></div>
		`, { runScripts: 'outside-only' });
		const { window } = dom;
		const btn = window.document.querySelector('a');
		btn.setAttribute('data-values', values);
		btn.setAttribute('data-template', '{product}\n{options}\nQty: {quantity}\nSKU: {sku}\n{link}');
		window.eval(read(`assets/whatsapp-order/${file}`));
		const click = () => {
			const e = new window.MouseEvent('click', { bubbles: true, cancelable: true });
			let blocked;
			window.addEventListener('click', (ev) => { blocked = ev.defaultPrevented; ev.preventDefault(); }, { once: true });
			btn.dispatchEvent(e);
			return blocked;
		};

		assert.equal(click(), true);
		assert.equal(window.document.querySelector('p').textContent, 'Choose first');

		window.document.querySelector('select').value = 'l';
		assert.equal(click(), false);
		assert.equal(decodeURIComponent(btn.href.split('?text=')[1]), 'Tee & Co\nSize: Large\nQty: 3\nhttps://x.test/tee');
	});
}
