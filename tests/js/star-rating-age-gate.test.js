'use strict';

/**
 * Star Rating widget and the Age verification popup preset.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const { ROOT, read } = require('./helpers');

test('Star Rating is registered with its own name, stylesheet and minified build', () => {
	const php = read('widgets/star-rating-widget.php');
	const loader = read('includes/class-assets-loader.php');
	assert.match(php, /class Elementor_Star_Rating_Widget extends Imagint_Base_Widget/);
	assert.match(php, /return 'imagint_star_rating';/);
	assert.match(php, /return array\( 'star-rating-style' \);/);
	assert.match(loader, /'star-rating-style'\s*=>\s*array\(\s*'src'\s*=>\s*'assets\/star-rating\/star-rating\.css'/);
	assert.doesNotMatch(php, /get_script_depends/);
	for (const f of ['star-rating.css', 'star-rating.min.css']) {
		assert.ok(fs.existsSync(path.join(ROOT, 'assets/star-rating', f)), f);
	}
	const admin = read('includes/class-admin-menu.php');
	assert.match(admin, /'star-rating-widget'\s*=>\s*array\(/);
	assert.match(admin, /'marketing'\s*=>\s*array\(\s*'star-rating-widget'/);
	assert.match(read('includes/class-widget-help.php'), /'star-rating-widget'\s*=>\s*array\(/);
});

test('Star Rating keeps the rating in range and describes it for screen readers', () => {
	const php = read('widgets/star-rating-widget.php');
	assert.match(php, /role="img"/);
	assert.match(php, /aria-label=/);
	assert.match(php, /max\( 3, min\( 10,/);
	assert.match(php, /max\( 0\.0, min\( \(float\) \$max, \$raw \) \)/);
	assert.match(php, /'dynamic'\s*=>\s*array\( 'active' => true \)/);
});

test('Star Rating CSS fills a fraction exactly, whatever the gap', () => {
	const css = read('assets/star-rating/star-rating.css');
	assert.match(css, /--sr-full, 0\) \* \(var\(--sr-size\) \+ var\(--sr-gap\)\) \+ var\(--sr-frac, 0\) \* var\(--sr-size\)/);
	for (const shape of ['heart', 'circle', 'diamond']) assert.match(css, new RegExp(`\\.imagint-sr--${shape}\\s*\\{`), shape);
	assert.match(css, /\[dir="rtl"\] \.imagint-sr__stars/);
});

test('the Age verification preset cannot be closed and waits for a confirmation', () => {
	const php = read('includes/theme-builder/trait-tb-popups.php');
	const m = /'agegate'\s*=>\s*array\([\s\S]*?'settings'\s*=>\s*array\(([^)]*)\)/.exec(php);
	assert.ok(m, 'agegate preset');
	const s = m[1];
	assert.match(s, /'freq' => 'confirm'/);
	assert.match(s, /'close_btn' => 'none'/);
	assert.match(s, /'close_overlay' => 0/);
	assert.match(s, /'close_esc' => 0/);
	assert.match(s, /'lock_scroll' => 1/);
	assert.match(s, /'overlay' => 1/);
	assert.match(php, /array\( 'always', 'session', 'days', 'once', 'confirm' \)/);
	assert.match(read('includes/theme-builder/trait-tb-popup-form.php'), /'confirm' => __\( 'Until the visitor confirms/);
	assert.match(read('assets/theme-builder/admin.js'), /split\(','\)\.indexOf\(select\.value\)/);
});

/* The popup script, run for real: reload before confirming, confirm, reload after. */
function boot(file, storage) {
	const cfg = { id: 7, trigger: 'load', delay: 0, scroll: 50, inactive: 30, selector: '', viewSel: '', minViews: 0, param: '', referrer: '', stats: '', freq: 'confirm', days: 30, devices: ['desktop', 'tablet', 'mobile'], start: 0, end: 0, closeOverlay: false, closeEsc: false, lock: true, modal: true, autoclose: 0, v: 1 };
	const html = `<!doctype html><body><p>page</p>
		<div class="imagint-popup" data-imagint-popup="7" data-config='${JSON.stringify(cfg)}'>
			<div class="imagint-popup__overlay"></div>
			<div class="imagint-popup__box" tabindex="-1"><div class="imagint-popup__content">
				<a id="yes" href="#imagint-popup-confirm">I am 18 or older</a>
				<a id="no" href="https://example.com/">Leave</a>
			</div></div></div></body>`;
	const dom = new JSDOM(html, { runScripts: 'outside-only', url: 'https://site.test/', pretendToBeVisual: true });
	const w = dom.window;
	const store = storage || {};
	Object.defineProperty(w, 'localStorage', { value: { getItem: (k) => (k in store ? store[k] : null), setItem: (k, v) => { store[k] = String(v); } } });
	w.eval(read(file));
	return { w, store, popup: () => w.document.querySelector('.imagint-popup') };
}

for (const file of ['assets/popup/popup.js', 'assets/popup/popup.min.js']) {
	test(`age gate (${file}): a reload does not skip it, confirming remembers the visitor`, async () => {
		const tick = (w) => new Promise((r) => w.setTimeout(r, 30));

		const first = boot(file);
		await tick(first.w);
		assert.ok(first.popup().classList.contains('is-open'), 'opens');
		assert.deepEqual(Object.keys(first.store), [], 'nothing is remembered just because it opened');

		// Reload without confirming: still shown.
		const again = boot(file, first.store);
		await tick(again.w);
		assert.ok(again.popup().classList.contains('is-open'), 'still opens after a reload');

		// Esc does not close it.
		again.w.document.dispatchEvent(new again.w.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
		assert.ok(again.popup().classList.contains('is-open'), 'Esc is ignored');

		// Confirm.
		again.w.document.getElementById('yes').dispatchEvent(new again.w.MouseEvent('click', { bubbles: true, cancelable: true }));
		assert.ok(!again.popup().classList.contains('is-open'), 'closed after confirming');
		assert.equal(Object.keys(again.store).length, 1, 'remembered');

		// Next page view: not shown.
		const later = boot(file, again.store);
		await tick(later.w);
		assert.ok(!later.popup().classList.contains('is-open'), 'does not return');
	});
}
