'use strict';

/**
 * Mini Cart "You may also like".
 *
 * The widget prints an empty, hidden product-card list next to the cart block. The Mini Cart script
 * asks product-cards.js for the cards the first time the panel opens (so no page view pays for it),
 * and product-cards.js asks again whenever the cart changes. Runs the readable source and the
 * minified build the same way.
 */
const fs = require('fs');
const path = require('path');
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { ROOT, read } = require('./helpers');

const JQUERY = fs.readFileSync(path.join(ROOT, 'node_modules', 'jquery', 'dist', 'jquery.js'), 'utf8');
const HOOK = 'frontend/element_ready/imagint_mini_cart.default';
const BUILDS = [
	['assets/mini-cart/mini-cart.js', 'assets/product-cards/product-cards.js'],
	['assets/mini-cart/mini-cart.min.js', 'assets/product-cards/product-cards.min.js'],
];

const CARD = '<li class="imagint-pc__item"><div class="imagint-pc__card"><h3 class="imagint-pc__title"><a href="/p/1">Mug</a></h3></div></li>';

const widget = (withXs) =>
	'<div id="scope"><div class="imagint-mc imagint-mc--side' + (withXs ? ' imagint-mc--has-xs' : '') + '">' +
	'<button type="button" class="imagint-mc__trigger" aria-expanded="false"></button><div class="imagint-mc__overlay" hidden></div>' +
	'<div class="imagint-mc__panel" hidden><div class="imagint-mc__body"><div class="widget_shopping_cart_content"></div>' +
	(withXs
		? '<section class="imagint-pc imagint-pc--cross imagint-mc__xs" data-imagint-pc="1" data-endpoint="https://example.test/?wc-ajax=imagint_product_cards"' +
		  ' data-source="cross" data-limit="3" data-show="image,title,price,button" data-size="woocommerce_thumbnail" data-exclude="0" data-lazy="0" data-refresh="1" data-hide-empty="1" hidden>' +
		  '<p class="imagint-pc__heading">You may also like</p><ul class="imagint-pc__list" role="list"></ul></section>'
		: '') +
	'</div></div></div></div>';

/** html: what the server answers. Every request is recorded. */
function boot(builds, { withXs = true, html = CARD, editor = false } = {}) {
	const dom = new JSDOM('<!doctype html><body class="' + (editor ? 'elementor-editor-active' : '') + '">' + widget(withXs) + '</body>', {
		url: 'https://example.test/',
		runScripts: 'outside-only',
		pretendToBeVisual: true,
	});
	const win = dom.window;
	const calls = [];
	win.fetch = (url, opts) => {
		calls.push({ url, body: String(opts && opts.body) });
		return Promise.resolve({ text: () => Promise.resolve(JSON.stringify({ success: true, data: { count: html ? 1 : 0, html } })) });
	};
	let handler = null;
	win.elementorFrontend = { hooks: { addAction: (name, cb) => { if (name === HOOK) handler = cb; } } };
	win.eval(JQUERY);
	win.eval(read(builds[1]));
	win.eval(read(builds[0]));
	win.jQuery(win).trigger('elementor/frontend/init');
	handler(win.jQuery('#scope'));
	return { win, calls };
}

const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const section = (win) => win.document.querySelector('.imagint-mc__xs');
const openPanel = (win) => win.jQuery('.imagint-mc__trigger').trigger('click');

test('Mini Cart suggestions: markup, layout and enqueue live in the widget and the stylesheet', () => {
	const php = read('widgets/mini-cart-widget.php');
	for (const key of ['xs_enable', 'xs_source', 'xs_heading', 'xs_limit', 'xs_show', 'xs_image_width']) {
		assert.match(php, new RegExp(`'${key}'`), `control ${key}`);
	}
	assert.match(php, /imagint-mc--has-xs/);
	assert.match(php, /imagint-mc__xs/);
	assert.match(php, /data-refresh="1" data-hide-empty="1"/);
	// printed next to the cart block, never inside the part WooCommerce replaces
	assert.match(php, /echo '<\/div>';\s*\/\/ Next to the cart content[\s\S]*?render_suggestions\( \$settings, \$is_edit \)/);
	assert.match(php, /wp_enqueue_script\( 'product-cards-script' \)/);
	assert.match(php, /in_array\( \$source, array\( 'cross', 'upsell', 'crossup' \), true \)/);

	const css = read('assets/mini-cart/mini-cart.css');
	assert.match(css, /\.imagint-mc--has-xs \.imagint-mc__body \.widget_shopping_cart_content \{ display: contents; \}/);
	assert.match(css, /\.imagint-mc__xs \{ order: 2; \}/);
	assert.match(css, /\.woocommerce-mini-cart__total \{ order: 3; \}/);
});

for (const builds of BUILDS) {
	const tag = builds[0].endsWith('.min.js') ? 'min' : 'source';

	test(`suggestions (${tag}): nothing is requested while the panel stays closed`, async () => {
		const { win, calls } = boot(builds);
		await wait(40);
		assert.equal(calls.length, 0);
		assert.ok(section(win).hidden);
	});

	test(`suggestions (${tag}): the first open asks once, fills the list and shows the section`, async () => {
		const { win, calls } = boot(builds);
		openPanel(win);
		await wait(40);
		assert.equal(calls.length, 1);
		assert.equal(calls[0].url, 'https://example.test/?wc-ajax=imagint_product_cards');
		const sent = new win.URLSearchParams(calls[0].body);
		assert.equal(sent.get('source'), 'cross');
		assert.equal(sent.get('limit'), '3');
		assert.equal(sent.get('show'), 'image,title,price,button');
		assert.equal(sent.get('size'), 'woocommerce_thumbnail');
		assert.equal(win.document.querySelectorAll('.imagint-mc__xs .imagint-pc__item').length, 1);
		assert.equal(section(win).hidden, false);

		// closing and opening again does not ask again
		win.jQuery('.imagint-mc__close, .imagint-mc__trigger').first().trigger('click');
		openPanel(win);
		await wait(40);
		assert.equal(calls.length, 1);
	});

	test(`suggestions (${tag}): nothing to offer keeps the section hidden`, async () => {
		const { win, calls } = boot(builds, { html: '' });
		openPanel(win);
		await wait(40);
		assert.equal(calls.length, 1);
		assert.ok(section(win).hidden);
	});

	test(`suggestions (${tag}): a cart change asks again, and then opening does not ask a second time`, async () => {
		const { win, calls } = boot(builds);
		win.jQuery(win.document.body).trigger('removed_from_cart');
		await wait(300); // product-cards.js waits 200 ms before it asks
		assert.equal(calls.length, 1);
		openPanel(win);
		await wait(40);
		assert.equal(calls.length, 1);

		win.jQuery(win.document.body).trigger('added_to_cart');
		await wait(300);
		assert.equal(calls.length, 2);
	});

	test(`suggestions (${tag}): the cart block can be replaced by WooCommerce without losing the cards`, async () => {
		const { win } = boot(builds);
		openPanel(win);
		await wait(40);
		const $content = win.jQuery('.widget_shopping_cart_content');
		$content.replaceWith('<div class="widget_shopping_cart_content"><ul class="woocommerce-mini-cart"></ul></div>');
		assert.equal(win.document.querySelectorAll('.imagint-mc__xs .imagint-pc__item').length, 1);
	});

	test(`suggestions (${tag}): a Mini Cart without the section opens as before`, async () => {
		const { win, calls } = boot(builds, { withXs: false });
		openPanel(win);
		await wait(40);
		assert.equal(calls.length, 0);
		assert.ok(win.document.querySelector('.imagint-mc').classList.contains('is-open'));
	});

	test(`suggestions (${tag}): the Elementor editor makes no request`, async () => {
		const { win, calls } = boot(builds, { editor: true });
		openPanel(win);
		await wait(40);
		assert.equal(calls.length, 0);
	});
}
