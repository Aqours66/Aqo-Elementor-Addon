'use strict';

/**
 * Mini Cart free-shipping bar: the arithmetic the script does every time the cart changes.
 *
 * The server draws the first paint (widgets/mini-cart-widget.php, render_free_shipping_bar) and the
 * script redraws it from the numbers in .imagint-mc__fs-data (includes/class-mini-cart-fragments.php,
 * tested in tests/php/MiniCartFreeShippingTest.php). The two repeat the same rules, so the cases here
 * are written as "cart numbers in, bar out": if the PHP side changes a rule, change it here too.
 * Runs the readable source and the minified build the same way.
 */
const fs = require('fs');
const path = require('path');
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { ROOT, read } = require('./helpers');

const JQUERY = fs.readFileSync(path.join(ROOT, 'node_modules', 'jquery', 'dist', 'jquery.js'), 'utf8');
const HOOK = 'frontend/element_ready/imagint_mini_cart.default';
const SOURCES = ['assets/mini-cart/mini-cart.js', 'assets/mini-cart/mini-cart.min.js'];

const CURRENCY = { symbol: 'RM', decimals: 2, decimal: '.', thousand: ',', format: '%1$s%2$s' };

/** The widget as the server prints it, with the cart numbers and settings of one case. */
function widget({ mode = 'custom', threshold = 100, discounts = 'no', showEmpty = 'no', currency = CURRENCY, cart = {} } = {}) {
	const c = Object.assign({ subtotal: 0, net: 0, auto: 0, count: 0, needs: 1, coupon: 0 }, cart);
	return (
		'<div id="scope"><div class="imagint-mc imagint-mc--side">' +
		'<button type="button" class="imagint-mc__trigger"></button><div class="imagint-mc__overlay" hidden></div>' +
		'<div class="imagint-mc__panel" hidden>' +
		`<div class="imagint-mc__fs" data-mode="${mode}" data-threshold="${threshold}" data-discounts="${discounts}" data-show-empty="${showEmpty}"` +
		' data-msg-progress="Add {amount} more to get free shipping!" data-msg-success="You have free shipping!"' +
		` data-currency='${JSON.stringify(currency)}'>` +
		`<span class="imagint-mc__fs-data" hidden data-subtotal="${c.subtotal}" data-net="${c.net}" data-auto="${c.auto}" data-count="${c.count}" data-needs="${c.needs}" data-coupon="${c.coupon}"></span>` +
		'<div class="imagint-mc__fs-text">server text</div>' +
		'<div class="imagint-mc__fs-track" role="progressbar" aria-valuenow="0"><span class="imagint-mc__fs-fill"></span></div>' +
		'</div></div></div></div>'
	);
}

function boot(src, opts = {}) {
	const dom = new JSDOM('<!doctype html><body>' + widget(opts) + '</body>', { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	let handler = null;
	win.elementorFrontend = { hooks: { addAction: (name, cb) => { if (name === HOOK) { handler = cb; } } } };
	win.eval(JQUERY);
	win.eval(read(src));
	win.jQuery(win).trigger('elementor/frontend/init');
	handler(win.jQuery('#scope'));
	return win;
}

/** What the visitor sees. */
function bar(win) {
	const $ = win.jQuery;
	const $fs = $('.imagint-mc__fs');
	return {
		hidden: $fs.prop('hidden'),
		unlocked: $fs.hasClass('is-unlocked'),
		text: $fs.find('.imagint-mc__fs-text').text(),
		now: $fs.find('.imagint-mc__fs-track').attr('aria-valuenow'),
		width: $fs.find('.imagint-mc__fs-fill')[0].style.width,
	};
}

/** The cart changed: WooCommerce swaps in new numbers and says so. */
function cartChanged(win, cart) {
	const $d = win.jQuery('.imagint-mc__fs-data');
	for (const [k, v] of Object.entries(cart)) {
		$d.attr('data-' + k, v);
	}
	win.jQuery(win.document.body).trigger('wc_fragments_refreshed');
}

const MORE = (amount) => `Add ${amount} more to get free shipping!`;
const DONE = 'You have free shipping!';

for (const src of SOURCES) {
	test(`bar (${src}): part of the way there shows what is left and how far along`, () => {
		const b = bar(boot(src, { threshold: 100, cart: { subtotal: 60, count: 2 } }));
		assert.deepEqual(b, { hidden: false, unlocked: false, text: MORE('RM40.00'), now: '60', width: '60%' });
	});

	test(`bar (${src}): exactly the amount unlocks it, and more stays at 100%`, () => {
		for (const subtotal of [100, 100.01, 250]) {
			const b = bar(boot(src, { threshold: 100, cart: { subtotal, count: 1 } }));
			assert.deepEqual(b, { hidden: false, unlocked: true, text: DONE, now: '100', width: '100%' }, String(subtotal));
		}
	});

	test(`bar (${src}): one cent short is still short`, () => {
		const b = bar(boot(src, { threshold: 100, cart: { subtotal: 99.99, count: 1 } }));
		assert.equal(b.unlocked, false);
		assert.equal(b.text, MORE('RM0.01'));
		assert.equal(b.now, '100', 'the bar rounds to a whole percent, the sentence is exact');
	});

	test(`bar (${src}): the percent is rounded for the screen reader`, () => {
		const b = bar(boot(src, { threshold: 90, cart: { subtotal: 30, count: 1 } }));
		assert.equal(b.now, '33');
		assert.match(b.width, /^33\.33\d*%$/, 'the fill keeps the exact share');
	});

	test(`bar (${src}): it compares the total after coupons or before them, as chosen`, () => {
		const cart = { subtotal: 120, net: 90, count: 2 };
		const after = bar(boot(src, { threshold: 100, discounts: 'yes', cart }));
		assert.equal(after.unlocked, false, 'RM90 after the coupon');
		assert.equal(after.text, MORE('RM10.00'));

		const before = bar(boot(src, { threshold: 100, discounts: 'no', cart }));
		assert.equal(before.unlocked, true, 'RM120 before the coupon');
	});

	test(`bar (${src}): a free-shipping coupon unlocks it at any total, but not for an empty cart`, () => {
		const some = bar(boot(src, { threshold: 100, cart: { subtotal: 5, count: 1, coupon: 1 } }));
		assert.deepEqual([some.unlocked, some.text, some.now], [true, DONE, '100']);

		const none = bar(boot(src, { threshold: 100, showEmpty: 'yes', cart: { coupon: 1, count: 0 } }));
		assert.deepEqual([none.unlocked, none.now], [false, '0']);
	});

	test(`bar (${src}): hidden for an empty cart unless the widget says to show it`, () => {
		assert.equal(bar(boot(src, { threshold: 100, showEmpty: 'no', cart: { count: 0 } })).hidden, true);
		const shown = bar(boot(src, { threshold: 100, showEmpty: 'yes', cart: { count: 0 } }));
		assert.deepEqual([shown.hidden, shown.now, shown.text], [false, '0', MORE('RM100.00')]);
	});

	test(`bar (${src}): hidden when the cart does not need shipping or there is no amount to reach`, () => {
		assert.equal(bar(boot(src, { threshold: 100, cart: { subtotal: 50, count: 1, needs: 0 } })).hidden, true, 'virtual items');
		const none = bar(boot(src, { threshold: 0, cart: { subtotal: 50, count: 1 } }));
		assert.deepEqual([none.hidden, none.unlocked, none.now], [true, false, '0'], 'no amount set');
	});

	test(`bar (${src}): automatic mode uses the shipping zone's amount and falls back to the typed one`, () => {
		const auto = bar(boot(src, { mode: 'auto', threshold: 100, cart: { subtotal: 50, count: 1, auto: 80 } }));
		assert.equal(auto.text, MORE('RM30.00'), 'RM80 from the shipping zone, not the typed RM100');

		const none = bar(boot(src, { mode: 'auto', threshold: 100, cart: { subtotal: 50, count: 1, auto: 0 } }));
		assert.equal(none.text, MORE('RM50.00'), 'no free shipping method in the zone: the typed amount');

		const custom = bar(boot(src, { mode: 'custom', threshold: 100, cart: { subtotal: 50, count: 1, auto: 80 } }));
		assert.equal(custom.text, MORE('RM50.00'), 'custom mode ignores the zone');
	});

	test(`bar (${src}): amounts follow the shop's currency settings`, () => {
		const big = bar(boot(src, { threshold: 5000, cart: { subtotal: 3765.5, count: 1 } }));
		assert.equal(big.text, MORE('RM1,234.50'), 'thousands separator');

		const eu = bar(boot(src, { threshold: 100, currency: { symbol: '€', decimals: 2, decimal: ',', thousand: '.', format: '%2$s%1$s' }, cart: { subtotal: 50.5, count: 1 } }));
		assert.equal(eu.text, MORE('49,50€'), 'decimal comma, symbol after');

		const whole = bar(boot(src, { threshold: 100, currency: { symbol: '¥', decimals: 0, decimal: '.', thousand: ',', format: '%1$s %2$s' }, cart: { subtotal: 40, count: 1 } }));
		assert.equal(whole.text, MORE('¥ 60'), 'no decimals');
	});

	test(`bar (${src}): a broken currency setting does not break the bar`, () => {
		const win = boot(src, { threshold: 100, cart: { subtotal: 60, count: 1 } });
		win.jQuery('.imagint-mc__fs').attr('data-currency', '{not json');
		cartChanged(win, { subtotal: 70 });
		assert.equal(bar(win).text, MORE('30.00'), 'plain number, two decimals');
	});

	test(`bar (${src}): it redraws when the cart changes, up to unlocked and back`, () => {
		const win = boot(src, { threshold: 100, cart: { subtotal: 60, count: 1 } });
		assert.equal(bar(win).text, MORE('RM40.00'));

		cartChanged(win, { subtotal: 130, count: 2 });
		assert.deepEqual([bar(win).unlocked, bar(win).text], [true, DONE]);

		cartChanged(win, { subtotal: 45, count: 1 });
		assert.deepEqual([bar(win).unlocked, bar(win).text, bar(win).now], [false, MORE('RM55.00'), '45']);

		cartChanged(win, { subtotal: 0, count: 0 });
		assert.equal(bar(win).hidden, true, 'the cart was emptied');
	});

	test(`bar (${src}): the other fragment events redraw it too`, () => {
		for (const event of ['wc_fragments_loaded', 'updated_wc_div']) {
			const win = boot(src, { threshold: 100, cart: { subtotal: 10, count: 1 } });
			win.jQuery('.imagint-mc__fs-data').attr('data-subtotal', '90');
			win.jQuery(win.document.body).trigger(event);
			assert.equal(bar(win).text, MORE('RM10.00'), event);
		}
	});
}
