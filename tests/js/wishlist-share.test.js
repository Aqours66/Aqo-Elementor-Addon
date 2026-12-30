'use strict';

/**
 * Wishlist share link, the shared-list banner and the Back In Stock form under
 * a Wishlist Button. Runs the readable source and the minified build.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/wishlist/wishlist.js', 'assets/wishlist/wishlist.min.js'];

function boot(src, { url = 'https://example.test/wishlist/', cookie = '', html = '' } = {}) {
	const dom = new JSDOM(`<body>${html}</body>`, { url, runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	if (cookie) {
		win.document.cookie = cookie;
	}
	win.imagintWishlist = { days: 30, max: 100 };
	win.eval(read(src));
	return new Promise((resolve) => setTimeout(() => resolve(win), 20));
}

const SHARE =
	'<div class="imagint-wl imagint-wl-share" data-url="" data-native="0" data-msg-copied="Copied" data-msg-empty="Empty" data-msg-saved="Saved all">' +
	'<button type="button" class="imagint-wl-share__btn">Share</button><span class="imagint-wl-share__msg"></span>' +
	'<div class="imagint-wl-share__banner" hidden><button type="button" class="imagint-wl-share__saveall">Add all</button></div></div>';

for (const src of SOURCES) {
	test(`share (${src}): the link holds the saved IDs and drops an old share argument`, async () => {
		const win = await boot(src, { url: 'https://example.test/wishlist/?imagint_wl=1&x=2#top', cookie: 'imagint_wishlist=7%2C9', html: SHARE });
		assert.equal(win.ImagintWishlist.shareUrl(''), 'https://example.test/wishlist/?x=2&imagint_wl=7,9');
		assert.equal(win.ImagintWishlist.shareUrl('https://example.test/mine/'), 'https://example.test/mine/?imagint_wl=7,9');
	});

	test(`share (${src}): a shared link shows the banner and copies the list into the visitor's own`, async () => {
		const win = await boot(src, { url: 'https://example.test/wishlist/?imagint_wl=5%2C6', cookie: 'imagint_wishlist=6', html: SHARE });
		assert.equal(win.document.querySelector('.imagint-wl-share__banner').hidden, false);
		win.document.querySelector('.imagint-wl-share__saveall').click();
		assert.equal(JSON.stringify(win.ImagintWishlist.ids().sort()), '[5,6]');
	});

	test(`share (${src}): no banner without a shared link, and junk in the link is ignored`, async () => {
		const win = await boot(src, { url: 'https://example.test/wishlist/?imagint_wl=abc', html: SHARE });
		assert.equal(win.document.querySelector('.imagint-wl-share__banner').hidden, true);
		assert.equal(win.ImagintWishlist.sharedIds().length, 0);
	});

	test(`share (${src}): an empty list says so instead of making a link`, async () => {
		const win = await boot(src, { html: SHARE });
		win.document.querySelector('.imagint-wl-share__btn').click();
		await new Promise((r) => setTimeout(r, 80));
		assert.equal(win.document.querySelector('.imagint-wl-share__msg').textContent, 'Empty');
	});

	test(`back in stock (${src}): the form shows while the product is saved and hides when removed`, async () => {
		const html =
			'<div class="imagint-wl imagint-wl--button"><button type="button" class="imagint-wl-btn" data-wl-id="7" aria-pressed="false" data-aria-add="Add" data-aria-added="Remove"></button>' +
			'<div class="imagint-wl-bis" hidden><input class="imagint-bis__input"></div></div>';
		const win = await boot(src, { html });
		const bis = win.document.querySelector('.imagint-wl-bis');
		const btn = win.document.querySelector('.imagint-wl-btn');
		assert.equal(bis.hidden, true);
		btn.click();
		await new Promise((r) => setTimeout(r, 40));
		assert.equal(bis.hidden, false);
		btn.click();
		await new Promise((r) => setTimeout(r, 40));
		assert.equal(bis.hidden, true);
	});
}

test('every new widget, loader entry and asset is wired up', () => {
	const admin = read('includes/class-admin-menu.php');
	for (const slug of ['wishlist-share-widget', 'recently-viewed-widget', 'cross-sells-widget']) {
		assert.ok(admin.includes(`'${slug}'`), slug);
	}
	assert.match(read('includes/class-elementor-addon.php'), /Imagint_Product_Cards::init\(\)/);
	assert.match(read('includes/class-widgets-loader.php'), /trait-product-cards-widget\.php/);
	const assets = read('includes/class-assets-loader.php');
	assert.match(assets, /'product-cards-script'/);
	assert.match(assets, /'product-cards-style'/);
});
