'use strict';

/**
 * Sales notifications (page script): fetching the list, showing one notice at a time after the delay,
 * the text placed without HTML, the link and the time, hiding after the duration and showing the next
 * after the pause, closing for the visit, and the cases where nothing must show. Runs the source and
 * the minified build with a fake clock.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');
const { clock, settle } = require('./fake-clock');

const SOURCES = ['assets/sales-notice/sales-notice.js', 'assets/sales-notice/sales-notice.min.js'];

const ITEMS = [
	{ who: 'Someone from Ipoh', product: 'Linen Shirt', url: 'https://shop.test/p/1', image: 'https://shop.test/a.jpg', ts: 0 },
	{ who: 'Anna from Penang', product: 'Straw Hat', url: 'https://shop.test/p/2', image: '', ts: 0 },
];

async function boot(src, { cfg = {}, reply = ITEMS, mobile = false, closed = false, failFetch = false } = {}) {
	const dom = new JSDOM('<html lang="en"><body></body></html>', { url: 'https://shop.test/', runScripts: 'outside-only' });
	const win = dom.window;
	const ck = clock(win);
	let fetches = 0;
	win.imagintSales = Object.assign({ endpoint: '/wp-json/imagint/v1/sales-notices', text: '{who} bought {product}', position: 'bottom-left', delay: 2, duration: 5, gap: 10, link: true, hideMobile: false, close: 'Close', justNow: 'just now' }, cfg);
	win.matchMedia = () => ({ matches: mobile });
	win.fetch = () => {
		fetches++;
		return failFetch ? Promise.reject(new Error('x')) : Promise.resolve({ ok: true, json: () => Promise.resolve(reply) });
	};
	if (closed) {
		win.sessionStorage.setItem('imagint_sn_closed', '1');
	}
	win.eval(read(src));
	await settle();
	const doc = win.document;
	return { win, doc, ck, fetches: () => fetches, card: () => doc.querySelector('.imagint-sn') };
}

for (const src of SOURCES) {
	test(`${src}: the first notice shows after the delay, not before`, async () => {
		const t = await boot(src);
		t.ck.tick(1900);
		assert.equal(t.card(), null);
		t.ck.tick(200);
		assert.ok(t.card());
		assert.match(t.card().textContent, /Someone from Ipoh bought Linen Shirt/);
	});

	test(`${src}: the card has the position class, the picture, the link and is a polite live region`, async () => {
		const t = await boot(src, { cfg: { position: 'top-right' } });
		t.ck.tick(2100);
		const card = t.card();
		assert.ok(card.classList.contains('imagint-sn--top-right'));
		assert.equal(card.getAttribute('role'), 'status');
		assert.equal(card.getAttribute('aria-live'), 'polite');
		assert.equal(card.querySelector('a.imagint-sn-main').getAttribute('href'), 'https://shop.test/p/1');
		assert.equal(card.querySelector('img').getAttribute('src'), 'https://shop.test/a.jpg');
		assert.equal(card.querySelector('strong').textContent, 'Linen Shirt', 'the product is in bold');
	});

	test(`${src}: without the link setting it is not a link, and an item with no picture has no img`, async () => {
		const t = await boot(src, { cfg: { link: false } });
		t.ck.tick(2100);
		assert.equal(t.card().querySelector('a'), null);
		t.ck.tick(5000 + 400 + 10000 + 10);
		assert.equal(t.card().querySelector('img'), null, 'the second item has no picture');
	});

	test(`${src}: nothing from the server can run as HTML`, async () => {
		const evil = [{ who: '<img src=x onerror="window.pwned=1">', product: '<script>window.pwned=1</script>Shirt', url: 'https://shop.test/p/1', image: '', ts: 0 }];
		const t = await boot(src, { reply: evil });
		t.ck.tick(2100);
		const card = t.card();
		assert.equal(card.querySelector('script'), null);
		assert.equal(card.querySelector('.imagint-sn-line img'), null, 'no element was made from the text');
		assert.ok(card.textContent.includes('<img src=x'), 'it is shown as plain text');
		assert.equal(t.win.pwned, undefined);
	});

	test(`${src}: a notice leaves after its time, and the next comes after the pause`, async () => {
		const t = await boot(src);
		t.ck.tick(2100);
		assert.match(t.card().textContent, /Linen Shirt/);

		t.ck.tick(5000);
		assert.equal(t.doc.querySelector('.imagint-sn.is-in'), null, 'leaving');
		t.ck.tick(400);
		assert.equal(t.card(), null, 'gone from the page');

		t.ck.tick(9000);
		assert.equal(t.card(), null, 'still in the pause');
		t.ck.tick(1100);
		assert.match(t.card().textContent, /Anna from Penang bought Straw Hat/);
	});

	test(`${src}: the list goes round and starts again`, async () => {
		const t = await boot(src, { cfg: { delay: 0, duration: 2, gap: 2 } });
		const seen = [];
		for (let i = 0; i < 5; i++) {
			t.ck.tick(1);
			seen.push(t.card().querySelector('strong').textContent);
			t.ck.tick(2000 + 400 + 2000);
		}
		assert.deepEqual(seen, ['Linen Shirt', 'Straw Hat', 'Linen Shirt', 'Straw Hat', 'Linen Shirt']);
	});

	test(`${src}: the time is "just now" for a fresh sale and a relative time for an older one`, async () => {
		const now = Math.round(Date.now() / 1000);
		const t = await boot(src, { reply: [{ who: 'A', product: 'P1', url: '', image: '', ts: now - 10 }, { who: 'B', product: 'P2', url: '', image: '', ts: now - 3 * 3600 }] });
		t.ck.tick(2100);
		assert.equal(t.card().querySelector('.imagint-sn-time').textContent, 'just now');
		t.ck.tick(5000 + 400 + 10000 + 10);
		assert.match(t.card().querySelector('.imagint-sn-time').textContent, /3 hours ago/);
	});

	test(`${src}: a template without {who} or with extra words is placed as written`, async () => {
		const t = await boot(src, { cfg: { text: 'Just sold: {product}!' } });
		t.ck.tick(2100);
		assert.equal(t.card().querySelector('.imagint-sn-line').textContent, 'Just sold: Linen Shirt!');
	});

	test(`${src}: closing a notice stops them for the rest of the visit`, async () => {
		const t = await boot(src);
		t.ck.tick(2100);
		t.card().querySelector('.imagint-sn-close').click();
		t.ck.tick(60000);
		assert.equal(t.card(), null, 'no more notices');
		assert.equal(t.win.sessionStorage.getItem('imagint_sn_closed'), '1');

		const next = await boot(src, { closed: true });
		assert.equal(next.fetches(), 0, 'not even fetched on the next page of the visit');
	});

	test(`${src}: the close button can be read by a screen reader`, async () => {
		const t = await boot(src);
		t.ck.tick(2100);
		assert.equal(t.card().querySelector('.imagint-sn-close').getAttribute('aria-label'), 'Close');
	});

	test(`${src}: nothing shows on phones when that is chosen`, async () => {
		const hidden = await boot(src, { cfg: { hideMobile: true }, mobile: true });
		assert.equal(hidden.fetches(), 0);
		hidden.ck.tick(60000);
		assert.equal(hidden.card(), null);

		const shown = await boot(src, { cfg: { hideMobile: false }, mobile: true });
		shown.ck.tick(2100);
		assert.ok(shown.card());
	});

	test(`${src}: an empty list, a wrong answer or a failed request shows nothing and does not fail`, async () => {
		for (const opts of [{ reply: [] }, { reply: { error: 'x' } }, { reply: null }, { failFetch: true }]) {
			const t = await boot(src, opts);
			t.ck.tick(60000);
			assert.equal(t.card(), null, JSON.stringify(opts));
		}
	});

	test(`${src}: it does nothing without an endpoint`, async () => {
		const t = await boot(src, { cfg: { endpoint: '' } });
		assert.equal(t.fetches(), 0);
	});
}
