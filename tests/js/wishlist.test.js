'use strict';

/**
 * Wishlist: buttons and counters are painted from the cookie, a click saves and
 * removes, the counter follows, and the Wishlist loop drops a removed item.
 * Runs the readable source and the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/wishlist/wishlist.js', 'assets/wishlist/wishlist.min.js'];

const btn = (id) =>
	`<button type="button" class="imagint-wl-btn" data-wl-id="${id}" aria-pressed="false" ` +
	`data-text-add="Add" data-text-added="Saved"><span class="imagint-wl-btn__text">Add</span></button>`;

function boot(src, { cookie = '', html = '', cfg = {} } = {}) {
	const dom = new JSDOM(
		`<body>${html}</body>`,
		{ url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }
	);
	const win = dom.window;
	if (cookie) {
		win.document.cookie = cookie;
	}
	win.imagintWishlist = Object.assign({ days: 30, max: 100 }, cfg);
	win.eval(read(src));
	// The script starts on DOMContentLoaded; give it (and the first paint) a moment.
	return new Promise((resolve) => setTimeout(() => resolve(win), 20));
}

// Arrays from the jsdom window are not the same realm as this file's arrays.
const ids = (win) => JSON.stringify(win.ImagintWishlist.ids());

for (const src of SOURCES) {
	test(`wishlist (${src}): buttons and counter are painted from the cookie`, async () => {
		const win = await boot(src, {
			cookie: 'imagint_wishlist=7%2C9',
			html: btn(7) + btn(8) + '<a class="imagint-wl-counter is-empty"><span class="imagint-wl-counter__count">0</span></a>',
		});
		const [a, b] = win.document.querySelectorAll('.imagint-wl-btn');
		assert.equal(a.classList.contains('is-active'), true);
		assert.equal(a.getAttribute('aria-pressed'), 'true');
		assert.equal(a.querySelector('.imagint-wl-btn__text').textContent, 'Saved');
		assert.equal(b.classList.contains('is-active'), false);
		assert.equal(win.document.querySelector('.imagint-wl-counter__count').textContent, '2');
		assert.equal(win.document.querySelector('.imagint-wl-counter').classList.contains('is-empty'), false);
	});

	test(`wishlist (${src}): a click saves, writes the cookie, and a second click removes`, async () => {
		const win = await boot(src, {
			html: btn(5) + '<a class="imagint-wl-counter is-empty"><span class="imagint-wl-counter__count">0</span></a>',
		});
		const button = win.document.querySelector('.imagint-wl-btn');
		button.click();
		assert.equal(button.classList.contains('is-active'), true);
		assert.match(win.document.cookie, /imagint_wishlist=5/);
		assert.equal(win.document.querySelector('.imagint-wl-counter__count').textContent, '1');
		assert.equal(ids(win), '[5]');

		button.click();
		assert.equal(button.classList.contains('is-active'), false);
		assert.doesNotMatch(win.document.cookie, /imagint_wishlist=5/);
		assert.equal(win.document.querySelector('.imagint-wl-counter__count').textContent, '0');
	});

	test(`wishlist (${src}): newest first, and the list is capped`, async () => {
		const win = await boot(src, { cookie: 'imagint_wishlist=1%2C2', html: btn(3), cfg: { max: 2 } });
		win.document.querySelector('.imagint-wl-btn').click();
		assert.equal(ids(win), '[3,1]');
	});

	test(`wishlist (${src}): a cookie that belongs to a logged-out account is forgotten`, async () => {
		// The cookie carries an account mark, but this visitor is a guest now (cfg.sync is off).
		const win = await boot(src, { cookie: 'imagint_wishlist=4', html: btn(4) });
		assert.equal(ids(win), '[4]', 'a plain guest cookie is kept');

		const win2 = await boot(src, { html: btn(4), cookie: 'imagint_wishlist=4' });
		win2.document.cookie = 'imagint_wishlist_u=12';
		const win3 = new JSDOM('<body>' + btn(4) + '</body>', { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }).window;
		win3.document.cookie = 'imagint_wishlist=4';
		win3.document.cookie = 'imagint_wishlist_u=12';
		win3.imagintWishlist = { days: 30, max: 100 };
		win3.eval(read(src));
		await new Promise((resolve) => setTimeout(resolve, 20));
		assert.equal(ids(win3), '[]');
		assert.equal(win3.document.querySelector('.imagint-wl-btn').classList.contains('is-active'), false);
	});

	test(`wishlist (${src}): removing in the wishlist loop takes the item out and shows the empty text`, async () => {
		const html =
			'<div class="ilg" data-wl-list="1" data-wl-empty="Nothing saved yet.">' +
			'<div class="ilg-grid"><div class="ilg-item" data-post-id="6">' + btn(6) + '</div></div></div>';
		const win = await boot(src, { cookie: 'imagint_wishlist=6', html });
		win.document.querySelector('.imagint-wl-btn').click();
		// jsdom has no prefers-reduced-motion, so the item fades for a moment first.
		return new Promise((resolve) => setTimeout(resolve, 400)).then(() => {
			assert.equal(win.document.querySelector('.ilg-item'), null);
			assert.equal(win.document.querySelector('.imagint-wl-empty').textContent, 'Nothing saved yet.');
		});
	});

	test(`wishlist (${src}): in the Elementor editor a click only previews and saves nothing`, async () => {
		const win = await boot(src, { html: btn(5) });
		win.document.body.classList.add('elementor-editor-active');
		const button = win.document.querySelector('.imagint-wl-btn');
		button.click();
		assert.equal(button.classList.contains('is-active'), true);
		assert.doesNotMatch(win.document.cookie, /imagint_wishlist=/);
	});
}
