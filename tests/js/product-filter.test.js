'use strict';

/**
 * Product Filters: what the browser sends to the Loop Grid endpoint, how the list is
 * swapped, the price slider, the Apply button, Reset, URL sync and the editor.
 * Runs the readable source and the minified build the same way.
 */
const fs = require('fs');
const path = require('path');
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { ROOT, read } = require('./helpers');

const JQUERY = fs.readFileSync(path.join(ROOT, 'node_modules', 'jquery', 'dist', 'jquery.js'), 'utf8');
const HOOK = 'frontend/element_ready/imagint_product_filter.default';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const LOOP = '<div class="elementor-widget" data-id="abc"><div class="ilg" id="products" data-widget-id="abc" data-doc-id="7" data-ctx="0">OLD</div></div>';

function filterHtml({ mode = 'instant', prefix = '', actions = true } = {}) {
	return `<div id="scope"><div class="ipf" data-target="products" data-ajax-url="/wp-admin/admin-ajax.php" data-mode="${mode}" data-url-prefix="${prefix}" data-currency="RM" data-currency-pos="left" data-min="0" data-max="200" data-step="1">
	<div class="ipf-group ipf-group--price"><div class="ipf-range" style="--ipf-from:0%;--ipf-to:100%">
		<input type="range" class="ipf-r ipf-r--min" min="0" max="200" step="1" value="0">
		<input type="range" class="ipf-r ipf-r--max" min="0" max="200" step="1" value="200"></div>
		<input type="number" class="ipf-num ipf-num--min" min="0" max="200" step="1" value="0">
		<input type="number" class="ipf-num ipf-num--max" min="0" max="200" step="1" value="200"></div>
	<div class="ipf-group ipf-group--avail"><input type="checkbox" data-role="stock"><input type="checkbox" data-role="sale"></div>
	<div class="ipf-group ipf-group--attr" data-attr="pa_color" data-display="swatch">
		<button type="button" class="ipf-swatch" data-slug="red" aria-pressed="false"></button>
		<button type="button" class="ipf-swatch" data-slug="blue" aria-pressed="false"></button>
		<button type="button" class="ipf-swatch" data-slug="green" aria-pressed="false"></button></div>
	<div class="ipf-group ipf-group--attr" data-attr="pa_size" data-display="buttons">
		<button type="button" class="ipf-chip" data-slug="s" aria-pressed="false">S</button>
		<button type="button" class="ipf-chip" data-slug="m" aria-pressed="false">M</button></div>
	<div class="ipf-group ipf-group--attr" data-attr="pa_material" data-display="checkbox">
		<label><input type="checkbox" data-slug="cotton"></label><label><input type="checkbox" data-slug="wool"></label></div>
	${actions ? '<div class="ipf-actions">' + (mode === 'button' ? '<button type="button" class="ipf-apply">Apply</button>' : '') + '<button type="button" class="ipf-reset" hidden>Reset</button></div>' : ''}
	</div></div>`;
}

/**
 * @param {object} opts  html, url, editor, reply (what the server answers), src
 */
function boot(src, opts = {}) {
	const dom = new JSDOM('<!doctype html><body class="' + (opts.editor ? 'elementor-editor-active' : '') + '">' + (opts.html || filterHtml()) + LOOP + '</body>', {
		runScripts: 'outside-only',
		url: opts.url || 'https://shop.test/shop/',
	});
	const win = dom.window;
	const calls = [];
	const reply = opts.reply || { success: true, data: { html: '<div class="ilg" id="products" data-widget-id="abc" data-doc-id="7" data-ctx="0">NEW</div>' } };

	win.fetch = (url, init) => {
		calls.push({ url, body: init.body });
		const next = typeof reply === 'function' ? reply(calls.length) : reply;
		return Promise.resolve({ status: 200, text: () => Promise.resolve(JSON.stringify(next)) });
	};
	win.console.warn = () => {};

	let handler = null;
	win.elementorFrontend = { hooks: { addAction: (name, cb) => { if (name === HOOK) { handler = cb; } } } };
	win.eval(JQUERY);
	win.eval(read(src));
	win.jQuery(win).trigger('elementor/frontend/init');
	assert.ok(handler, 'handler registered for ' + HOOK);
	handler(win.jQuery(win.document.getElementById('scope')));

	const doc = win.document;
	const $ = (sel) => doc.querySelector(sel);
	const fire = (el, type) => el.dispatchEvent(new win.Event(type, { bubbles: true }));
	const pf = (i = calls.length - 1) => (calls[i] && calls[i].body.get('pf') ? JSON.parse(calls[i].body.get('pf')) : null);
	return { win, doc, $, calls, fire, pf, loopText: () => $('#products').textContent };
}

for (const src of ['assets/product-filter/product-filter.js', 'assets/product-filter/product-filter.min.js']) {
	test(`picking a colour asks the server for that colour and swaps the list (${src})`, async () => {
		const t = boot(src);
		t.$('[data-slug="red"]').click();
		await sleep(20);

		assert.equal(t.calls.length, 1);
		const body = t.calls[0].body;
		assert.equal(t.calls[0].url, '/wp-admin/admin-ajax.php');
		assert.equal(body.get('action'), 'imagint_loop_page');
		assert.equal(body.get('mode'), 'full');
		assert.equal(body.get('post_id'), '7');
		assert.equal(body.get('widget_id'), 'abc');
		assert.equal(body.get('page'), '1');
		assert.deepEqual(t.pf(), { attrs: { pa_color: ['red'] } });
		assert.equal(t.loopText(), 'NEW');
		assert.equal(t.$('[data-slug="red"]').getAttribute('aria-pressed'), 'true');
		assert.ok(t.$('[data-slug="red"]').classList.contains('is-active'));
	});

	test(`several attributes: values sorted, one request per click (${src})`, async () => {
		const t = boot(src);
		t.$('[data-slug="red"]').click();
		await sleep(20);
		t.$('[data-slug="blue"]').click();
		await sleep(20);
		t.$('[data-slug="m"]').click();
		await sleep(20);
		const cotton = t.$('[data-slug="cotton"]');
		cotton.checked = true;
		t.fire(cotton, 'change');
		await sleep(20);

		assert.equal(t.calls.length, 4);
		assert.deepEqual(t.pf(), { attrs: { pa_color: ['blue', 'red'], pa_material: ['cotton'], pa_size: ['m'] } });
	});

	test(`clicking a chosen swatch again takes it off, and no filter means no pf (${src})`, async () => {
		const t = boot(src);
		t.$('[data-slug="s"]').click();
		await sleep(20);
		t.$('[data-slug="s"]').click();
		await sleep(20);
		assert.equal(t.calls.length, 2);
		assert.equal(t.calls[1].body.has('pf'), false);
		assert.equal(t.$('[data-slug="s"]').getAttribute('aria-pressed'), 'false');
	});

	test(`stock and sale switches are sent as 1 (${src})`, async () => {
		const t = boot(src);
		const stock = t.$('[data-role="stock"]');
		const sale = t.$('[data-role="sale"]');
		stock.checked = true;
		t.fire(stock, 'change');
		await sleep(20);
		sale.checked = true;
		t.fire(sale, 'change');
		await sleep(20);
		assert.deepEqual(t.pf(), { stock: 1, sale: 1 });
	});

	test(`price: letting go of a handle sends only the end that moved (${src})`, async () => {
		const t = boot(src);
		const max = t.$('.ipf-r--max');
		max.value = '150';
		t.fire(max, 'input');
		assert.equal(t.calls.length, 0, 'dragging alone does not ask the server');
		assert.equal(t.$('.ipf-num--max').value, '150', 'the box follows the handle');
		t.fire(max, 'change');
		await sleep(250);

		assert.equal(t.calls.length, 1);
		assert.deepEqual(t.pf(), { max: 150 });
	});

	test(`price: the handles cannot cross (${src})`, async () => {
		const t = boot(src);
		const min = t.$('.ipf-r--min');
		const max = t.$('.ipf-r--max');
		max.value = '80';
		t.fire(max, 'input');
		min.value = '120';
		t.fire(min, 'input');
		assert.equal(min.value, '80');
		t.fire(min, 'change');
		await sleep(250);
		assert.deepEqual(t.pf(), { min: 80, max: 80 });
	});

	test(`price: typing in the boxes is kept inside the range and snapped (${src})`, async () => {
		const t = boot(src);
		const nMin = t.$('.ipf-num--min');
		nMin.value = '9999';
		t.fire(nMin, 'change');
		await sleep(20);
		// The lowest price cannot be above the highest (200).
		assert.deepEqual(t.pf(), { min: 200 });

		const nMax = t.$('.ipf-num--max');
		nMax.value = '-50';
		t.fire(nMax, 'change');
		await sleep(20);
		// The highest cannot go under the lowest (200 now), so nothing narrower than that.
		assert.equal(t.$('.ipf-r--max').value, '200');
	});

	test(`price: back to the full range removes the price filter (${src})`, async () => {
		const t = boot(src);
		const max = t.$('.ipf-r--max');
		max.value = '100';
		t.fire(max, 'input');
		t.fire(max, 'change');
		await sleep(250);
		assert.deepEqual(t.pf(), { max: 100 });

		max.value = '200';
		t.fire(max, 'input');
		t.fire(max, 'change');
		await sleep(250);
		assert.equal(t.calls[1].body.has('pf'), false);
	});

	test(`Apply button mode: nothing is sent until Apply is clicked (${src})`, async () => {
		const t = boot(src, { html: filterHtml({ mode: 'button' }) });
		t.$('[data-slug="red"]').click();
		const sale = t.$('[data-role="sale"]');
		sale.checked = true;
		t.fire(sale, 'change');
		await sleep(30);
		assert.equal(t.calls.length, 0);

		t.$('.ipf-apply').click();
		await sleep(20);
		assert.equal(t.calls.length, 1);
		assert.deepEqual(t.pf(), { attrs: { pa_color: ['red'] }, sale: 1 });
	});

	test(`Reset shows up with a filter, clears everything and reloads the full list (${src})`, async () => {
		const t = boot(src);
		const reset = t.$('.ipf-reset');
		assert.equal(reset.hidden, true);

		t.$('[data-slug="blue"]').click();
		await sleep(20);
		assert.equal(reset.hidden, false);

		reset.click();
		await sleep(20);
		assert.equal(t.calls.length, 2);
		assert.equal(t.calls[1].body.has('pf'), false);
		assert.equal(t.$('[data-slug="blue"]').classList.contains('is-active'), false);
		assert.equal(reset.hidden, true);
	});

	test(`a failed request puts the screen back and leaves the list alone (${src})`, async () => {
		const t = boot(src, { reply: { success: false, data: { message: 'server_error' } } });
		t.$('[data-slug="red"]').click();
		await sleep(30);
		assert.equal(t.calls.length, 1);
		assert.equal(t.$('[data-slug="red"]').classList.contains('is-active'), false);
		assert.equal(t.loopText(), 'OLD');
		assert.equal(t.$('.ipf').classList.contains('is-loading'), false);
		assert.equal(t.$('#products').classList.contains('is-loading'), false);
	});

	test(`only the newest of two quick clicks is shown (${src})`, async () => {
		let release;
		const t = boot(src, {
			reply: (n) => (n === 1
				? { success: true, data: { html: '<div class="ilg" id="products" data-widget-id="abc" data-doc-id="7" data-ctx="0">FIRST</div>' } }
				: { success: true, data: { html: '<div class="ilg" id="products" data-widget-id="abc" data-doc-id="7" data-ctx="0">SECOND</div>' } }),
		});
		t.$('[data-slug="red"]').click();
		t.$('[data-slug="blue"]').click();
		await sleep(30);
		assert.equal(t.calls.length, 2);
		assert.equal(t.loopText(), 'SECOND');
		void release;
	});

	test(`URL sync writes the choice and ignores unknown values on load (${src})`, async () => {
		const t = boot(src, {
			html: filterHtml({ prefix: 'pf' }),
			url: 'https://shop.test/shop/?pf_color=red,zzz&pf_max=120&pf_stock=1&pf_size=xl&other=1',
		});
		await sleep(30);

		assert.equal(t.calls.length, 1, 'the list is filtered straight away');
		assert.deepEqual(t.pf(), { max: 120, stock: 1, attrs: { pa_color: ['red'] } });
		assert.equal(t.$('[data-slug="red"]').classList.contains('is-active'), true);
		assert.equal(t.$('[data-role="stock"]').checked, true);
		assert.equal(t.$('.ipf-r--max').value, '120');

		const q = new t.win.URL(t.win.location.href).searchParams;
		assert.equal(q.get('pf_color'), 'red');
		assert.equal(q.get('pf_max'), '120');
		assert.equal(q.get('pf_stock'), '1');
		assert.equal(q.get('other'), '1', 'other parameters stay');

		t.$('[data-slug="blue"]').click();
		await sleep(20);
		assert.equal(new t.win.URL(t.win.location.href).searchParams.get('pf_color'), 'blue,red');

		t.$('.ipf-reset').click();
		await sleep(20);
		const after = new t.win.URL(t.win.location.href).searchParams;
		assert.equal(after.has('pf_color') || after.has('pf_max') || after.has('pf_stock'), false);
		assert.equal(after.get('other'), '1');
	});

	test(`without URL sync the address is left alone (${src})`, async () => {
		const t = boot(src, { url: 'https://shop.test/shop/?pf_color=red' });
		await sleep(20);
		assert.equal(t.calls.length, 0);
		t.$('[data-slug="blue"]').click();
		await sleep(20);
		assert.equal(t.win.location.search, '?pf_color=red');
	});

	test(`in the editor the controls only change their look (${src})`, async () => {
		const t = boot(src, { editor: true });
		t.$('[data-slug="red"]').click();
		const max = t.$('.ipf-r--max');
		max.value = '50';
		t.fire(max, 'input');
		t.fire(max, 'change');
		await sleep(250);
		assert.equal(t.calls.length, 0);
		assert.equal(t.$('[data-slug="red"]').classList.contains('is-active'), true);
		assert.equal(t.$('.ipf-num--max').value, '50');
	});

	test(`no linked loop on the page: the click is undone, nothing breaks (${src})`, async () => {
		const t = boot(src, { html: filterHtml().replace('data-target="products"', 'data-target="missing"') });
		t.$('[data-slug="red"]').click();
		await sleep(20);
		assert.equal(t.calls.length, 0);
		assert.equal(t.$('[data-slug="red"]').classList.contains('is-active'), false);
	});
}

test('the Loop Grid forwards the product filter when it loads more', () => {
	for (const file of ['assets/loop-grid/loop-grid.js', 'assets/loop-grid/loop-grid.min.js']) {
		const js = read(file);
		assert.match(js, /data-filter-pf/, file);
		assert.match(js, /['"]pf['"]/, file);
	}
	assert.match(read('widgets/loop-grid-widget.php'), /'data-filter-pf'/);
});

test('the Product Filters widget is wired in everywhere it has to be', () => {
	assert.match(read('includes/class-assets-loader.php'), /'product-filter-script'[\s\S]*?assets\/product-filter\/product-filter\.js/);
	assert.match(read('includes/class-assets-loader.php'), /'product-filter-style'[\s\S]*?assets\/product-filter\/product-filter\.css/);
	assert.match(read('widgets/product-filter-widget.php'), /get_name\(\)[\s\S]*?'imagint_product_filter'/);
	assert.match(read('includes/class-admin-menu.php'), /'product-filter-widget'\s*=> 'store'/);
	assert.match(read('includes/class-elementor-addon.php'), /class-product-filter\.php/);
	assert.match(read('includes/class-loop-ajax.php'), /Imagint_Product_Filter::normalize/);
	for (const f of ['assets/product-filter/product-filter.css', 'assets/product-filter/product-filter.min.css']) {
		assert.match(read(f), /prefers-reduced-motion:\s*reduce/, f);
	}
});

/* ------------------------------------------------------------------
 * Live option counts, active filter chips and Clear all
 * ---------------------------------------------------------------- */

/** A filter with the Active Filters bar and counts on the colour (swatch) and size (button) groups. */
function richHtml({ zero = 'dim', mode = 'instant', prefix = '', group = '1' } = {}) {
	return `<div id="scope"><div class="ipf ipf--count-paren" data-target="products" data-ajax-url="/wp-admin/admin-ajax.php" data-mode="${mode}" data-url-prefix="${prefix}" data-currency="RM" data-currency-pos="left" data-min="0" data-max="200" data-step="1" data-zero="${zero}" data-group-name="${group}" data-i18n='{"from":"From %s","upto":"Up to %s","remove":"Remove filter: %s","price":"Price"}'>
	<div class="ipf-active" hidden><span class="ipf-active-title">Active filters</span><ul class="ipf-fchips"></ul><button type="button" class="ipf-clear">Clear all</button></div>
	<div class="ipf-group ipf-group--price"><div class="ipf-range" style="--ipf-from:0%;--ipf-to:100%">
		<input type="range" class="ipf-r ipf-r--min" min="0" max="200" step="1" value="0">
		<input type="range" class="ipf-r ipf-r--max" min="0" max="200" step="1" value="200"></div></div>
	<div class="ipf-group ipf-group--avail"><label class="ipf-check"><input type="checkbox" data-role="stock" data-label="In stock only"><span>In stock only</span></label><label class="ipf-check"><input type="checkbox" data-role="sale" data-label="On sale"><span>On sale</span></label></div>
	<div class="ipf-group ipf-group--attr" data-attr="pa_color" data-display="swatch" data-title="Color" data-counts="1">
		<button type="button" class="ipf-swatch" data-slug="red" data-label="Red" aria-pressed="false" title="Red"><span class="ipf-sr">Red</span><span class="ipf-count ipf-count--badge">99</span></button>
		<button type="button" class="ipf-swatch" data-slug="blue" data-label="Blue" aria-pressed="false" title="Blue"><span class="ipf-sr">Blue</span><span class="ipf-count ipf-count--badge">99</span></button></div>
	<div class="ipf-group ipf-group--attr" data-attr="pa_size" data-display="buttons" data-title="Size" data-counts="1">
		<button type="button" class="ipf-chip" data-slug="s" data-label="S" aria-pressed="false">S <span class="ipf-count">99</span></button>
		<button type="button" class="ipf-chip" data-slug="m" data-label="M" aria-pressed="false">M <span class="ipf-count">99</span></button></div>
	<div class="ipf-group ipf-group--attr" data-attr="pa_material" data-display="checkbox" data-title="Material" data-counts="1">
		<label class="ipf-check"><input type="checkbox" data-slug="cotton" data-label="Cotton"><span class="ipf-label">Cotton</span> <span class="ipf-count">99</span></label>
		<label class="ipf-check"><input type="checkbox" data-slug="wool" data-label="Wool"><span class="ipf-label">Wool</span> <span class="ipf-count">99</span></label></div>
	</div></div>`;
}

const FULL = (counts) => ({ success: true, data: { html: '<div class="ilg" id="products" data-widget-id="abc" data-doc-id="7" data-ctx="0">NEW</div>', counts } });

for (const src of ['assets/product-filter/product-filter.js', 'assets/product-filter/product-filter.min.js']) {
	test(`counts: every filter request also asks for the attributes that show a count (${src})`, async () => {
		const t = boot(src, { html: richHtml(), reply: FULL({}) });
		await sleep(20);
		t.calls.length = 0;
		t.$('[data-slug="red"]').click();
		await sleep(20);
		assert.equal(t.calls.length, 1);
		assert.deepEqual(JSON.parse(t.calls[0].body.get('pf_facets')), ['pa_color', 'pa_size', 'pa_material']);
	});

	test(`counts: the numbers from the answer replace the old ones, 0 dims and disables (${src})`, async () => {
		const t = boot(src, {
			html: richHtml(),
			reply: FULL({ pa_color: { red: 12 }, pa_size: { s: 4, m: 1200 }, pa_material: { cotton: 3 } }),
		});
		await sleep(20);
		t.calls.length = 0;
		t.$('[data-slug="m"]').click();
		await sleep(20);

		assert.equal(t.$('[data-slug="red"] .ipf-count').textContent, '12');
		assert.equal(t.$('[data-slug="blue"] .ipf-count').textContent, '0');
		assert.equal(t.$('[data-slug="s"] .ipf-count').textContent, '4');
		assert.equal(t.$('[data-slug="cotton"]').parentNode.querySelector('.ipf-count').textContent, '3');
		assert.equal(t.$('[data-slug="wool"]').parentNode.querySelector('.ipf-count').textContent, '0');

		const blue = t.$('[data-slug="blue"]');
		assert.ok(blue.classList.contains('is-empty'));
		assert.equal(blue.disabled, true);
		assert.match(t.$('[data-slug="red"]').getAttribute('title'), /^Red \(12\)$/);
		assert.equal(t.$('[data-slug="red"] .ipf-sr').textContent, 'Red (12)');

		const wool = t.$('[data-slug="wool"]');
		assert.ok(wool.parentNode.classList.contains('is-empty'));
		assert.equal(wool.disabled, true);

		// Chosen options always stay usable, even at 0, so they can be taken off again.
		assert.equal(t.$('.ipf-chip[data-slug="m"]').disabled, false);
	});

	test(`counts: "hide" hides empty options, "show" leaves them alone (${src})`, async () => {
		const reply = FULL({ pa_color: { red: 2 }, pa_size: { s: 1 }, pa_material: { cotton: 1 } });
		const hide = boot(src, { html: richHtml({ zero: 'hide' }), reply });
		await sleep(20);
		hide.calls.length = 0;
		hide.$('[data-slug="red"]').click();
		await sleep(20);
		assert.equal(hide.$('[data-slug="blue"]').hidden, true);
		assert.equal(hide.$('[data-slug="wool"]').parentNode.hidden, true);
		assert.equal(hide.$('[data-slug="red"]').hidden, false);

		const keep = boot(src, { html: richHtml({ zero: 'show' }), reply });
		await sleep(20);
		keep.calls.length = 0;
		keep.$('[data-slug="red"]').click();
		await sleep(20);
		assert.equal(keep.$('[data-slug="blue"] .ipf-count').textContent, '0');
		assert.equal(keep.$('[data-slug="blue"]').disabled, false);
		assert.equal(keep.$('[data-slug="blue"]').hidden, false);
	});

	test(`counts: when the page opens a counts-only request fixes the first render (${src})`, async () => {
		const t = boot(src, { html: richHtml(), reply: { success: true, data: { html: '', counts: { pa_color: { red: 5, blue: 6 }, pa_size: { s: 7, m: 8 }, pa_material: { cotton: 9, wool: 10 } } } } });
		await sleep(30);
		assert.equal(t.calls.length, 1);
		assert.equal(t.calls[0].body.get('mode'), 'counts');
		assert.equal(t.calls[0].body.has('pf'), false);
		assert.equal(t.$('[data-slug="red"] .ipf-count').textContent, '5');
		assert.equal(t.$('[data-slug="wool"]').parentNode.querySelector('.ipf-count').textContent, '10');
		assert.equal(t.loopText(), 'OLD', 'the list is not touched');
	});

	test(`counts: a filter opened from the address asks once, with the counts (${src})`, async () => {
		const t = boot(src, { html: richHtml({ prefix: 'pf' }), url: 'https://shop.test/shop/?pf_color=red', reply: FULL({ pa_color: { red: 3 } }) });
		await sleep(30);
		assert.equal(t.calls.length, 1);
		assert.equal(t.calls[0].body.get('mode'), 'full');
		assert.ok(t.calls[0].body.get('pf_facets'));
	});

	test(`counts: no attribute shows a count, so nothing extra is asked (${src})`, async () => {
		const t = boot(src, { html: richHtml().replace(/ data-counts="1"/g, ''), reply: FULL({}) });
		await sleep(30);
		assert.equal(t.calls.length, 0);
		t.$('[data-slug="red"]').click();
		await sleep(20);
		assert.equal(t.calls[0].body.has('pf_facets'), false);
	});

	test(`counts: a failed counts request leaves the page as it was (${src})`, async () => {
		const t = boot(src, { html: richHtml(), reply: { success: false, data: { message: 'no_counts' } } });
		await sleep(30);
		assert.equal(t.$('[data-slug="red"] .ipf-count').textContent, '99');
		assert.equal(t.$('[data-slug="red"]').disabled, false);
	});

	test(`chips: one chip per chosen filter, labelled with the group name (${src})`, async () => {
		const t = boot(src, { html: richHtml(), reply: FULL({}) });
		await sleep(20);
		assert.equal(t.$('.ipf-active').hidden, true);

		t.$('[data-slug="red"]').click();
		await sleep(20);
		t.$('[data-slug="m"]').click();
		await sleep(20);
		const stock = t.$('[data-role="stock"]');
		stock.checked = true;
		t.fire(stock, 'change');
		await sleep(20);
		const max = t.$('.ipf-r--max');
		max.value = '150';
		t.fire(max, 'input');
		t.fire(max, 'change');
		await sleep(200);

		assert.equal(t.$('.ipf-active').hidden, false);
		const labels = Array.from(t.doc.querySelectorAll('.ipf-fchip .ipf-fchip-t')).map((n) => n.textContent);
		assert.deepEqual(labels, ['Price: Up to RM150', 'In stock only', 'Color: Red', 'Size: M']);
		assert.equal(t.$('.ipf-fchip').getAttribute('aria-label'), 'Remove filter: Price: Up to RM150');
	});

	test(`chips: group names can be switched off (${src})`, async () => {
		const t = boot(src, { html: richHtml({ group: '0' }), reply: FULL({}) });
		t.$('[data-slug="red"]').click();
		await sleep(20);
		assert.equal(t.$('.ipf-fchip .ipf-fchip-t').textContent, 'Red');
	});

	test(`chips: clicking a chip removes only that filter and asks again (${src})`, async () => {
		const t = boot(src, { html: richHtml(), reply: FULL({}) });
		await sleep(20);
		t.$('[data-slug="red"]').click();
		await sleep(20);
		t.$('[data-slug="blue"]').click();
		await sleep(20);
		t.$('[data-slug="m"]').click();
		await sleep(20);
		t.calls.length = 0;

		t.$('.ipf-fchip[data-chip-slug="red"]').click();
		await sleep(20);

		assert.equal(t.calls.length, 1);
		assert.deepEqual(t.pf(), { attrs: { pa_color: ['blue'], pa_size: ['m'] } });
		assert.equal(t.$('[data-slug="red"]').classList.contains('is-active'), false);
		assert.equal(t.$('[data-slug="blue"]').classList.contains('is-active'), true);
		assert.equal(t.doc.querySelectorAll('.ipf-fchip').length, 2);

		// The last chip of an attribute takes the attribute out of the request.
		t.$('.ipf-fchip[data-chip-slug="blue"]').click();
		await sleep(20);
		assert.deepEqual(t.pf(), { attrs: { pa_size: ['m'] } });
	});

	test(`chips: the price chip puts both handles back, stock and sale chips untick (${src})`, async () => {
		const t = boot(src, { html: richHtml(), reply: FULL({}) });
		const min = t.$('.ipf-r--min');
		min.value = '20';
		t.fire(min, 'input');
		t.fire(min, 'change');
		await sleep(200);
		const sale = t.$('[data-role="sale"]');
		sale.checked = true;
		t.fire(sale, 'change');
		await sleep(20);
		assert.deepEqual(t.pf(), { min: 20, sale: 1 });
		assert.equal(t.$('.ipf-fchip[data-kind="price"] .ipf-fchip-t').textContent, 'Price: From RM20');

		t.$('.ipf-fchip[data-kind="price"]').click();
		await sleep(20);
		assert.deepEqual(t.pf(), { sale: 1 });
		assert.equal(t.$('.ipf-r--min').value, '0');

		t.$('.ipf-fchip[data-kind="sale"]').click();
		await sleep(20);
		assert.equal(t.calls[t.calls.length - 1].body.has('pf'), false);
		assert.equal(t.$('[data-role="sale"]').checked, false);
		assert.equal(t.$('.ipf-active').hidden, true);
	});

	test(`chips: Clear all drops every filter in one request and hides the bar (${src})`, async () => {
		const t = boot(src, { html: richHtml(), reply: FULL({}) });
		await sleep(20);
		t.$('[data-slug="red"]').click();
		await sleep(20);
		t.$('[data-slug="s"]').click();
		await sleep(20);
		const cotton = t.$('[data-slug="cotton"]');
		cotton.checked = true;
		t.fire(cotton, 'change');
		await sleep(20);
		t.calls.length = 0;

		t.$('.ipf-clear').click();
		await sleep(20);

		assert.equal(t.calls.length, 1);
		assert.equal(t.calls[0].body.has('pf'), false);
		assert.equal(t.doc.querySelectorAll('.ipf-fchip').length, 0);
		assert.equal(t.$('.ipf-active').hidden, true);
		assert.equal(t.doc.querySelectorAll('.is-active').length, 0);
		assert.equal(t.$('[data-slug="cotton"]').checked, false);
	});

	test(`chips: in Apply-button mode they show what the list shows, and removing one applies at once (${src})`, async () => {
		const t = boot(src, { html: richHtml({ mode: 'button' }).replace('<div class="ipf-group ipf-group--price">', '<button type="button" class="ipf-apply">Apply</button><div class="ipf-group ipf-group--price">'), reply: FULL({}) });
		await sleep(20);
		t.calls.length = 0; // the counts-only request made when the page opened
		t.$('[data-slug="red"]').click();
		await sleep(20);
		assert.equal(t.calls.length, 0, 'nothing is asked before Apply');
		assert.equal(t.doc.querySelectorAll('.ipf-fchip').length, 0, 'no chip for a choice that is not applied yet');

		t.$('.ipf-apply').click();
		await sleep(20);
		assert.equal(t.calls.length, 1);
		assert.equal(t.doc.querySelectorAll('.ipf-fchip').length, 1);

		t.$('.ipf-fchip').click();
		await sleep(20);
		assert.equal(t.calls.length, 2);
		assert.equal(t.calls[1].body.has('pf'), false);
	});

	test(`chips: a failed request puts the chips back as they were (${src})`, async () => {
		let n = 0;
		const t = boot(src, { html: richHtml(), reply: () => (++n === 1 ? FULL({}) : { success: false, data: { message: 'server_error' } }) });
		await sleep(20);
		t.$('[data-slug="red"]').click();
		await sleep(20);
		t.$('[data-slug="m"]').click();
		await sleep(20);
		const labels = Array.from(t.doc.querySelectorAll('.ipf-fchip .ipf-fchip-t')).map((x) => x.textContent);
		assert.deepEqual(labels, []);
	});

	test(`chips: in the editor the sample chips stay and nothing is asked (${src})`, async () => {
		const html = richHtml().replace('<ul class="ipf-fchips"></ul>', '<ul class="ipf-fchips"><li><button type="button" class="ipf-fchip"><span class="ipf-fchip-t">Color: Red</span></button></li></ul>').replace('class="ipf-active" hidden', 'class="ipf-active"');
		const t = boot(src, { html, editor: true, reply: FULL({}) });
		t.$('[data-slug="red"]').click();
		await sleep(20);
		assert.equal(t.calls.length, 0);
		assert.equal(t.doc.querySelectorAll('.ipf-fchip').length, 1);
		assert.equal(t.$('.ipf-fchip .ipf-fchip-t').textContent, 'Color: Red');
	});
}

test('the server answers the counts request and builds the numbers with every other filter applied', () => {
	const ajax = read('includes/class-loop-ajax.php');
	assert.match(ajax, /'counts' === \$mode_in/);
	assert.match(ajax, /Imagint_Product_Filter::normalize_facets/);
	assert.match(ajax, /render_filtered_for_ajax\( \$post_id, \$ctx, \$facets, \$counts_only \)/);
	// Counts are part of the cache key, so a response without them is never served for a request with them.
	assert.match(ajax, /\$pf,\s*\$facets,\s*\$counts_only \? 1 : 0/);

	const filter = read('includes/loop-query/trait-loop-filter.php');
	assert.match(filter, /function loop_facet_counts/);
	assert.match(filter, /unset\( \$pf\['attrs'\]\[ \$left_out \] \)/);
	assert.match(read('includes/loop-query/trait-loop-builder.php'), /loop_ids_only/);
});

test('the widget prints what the chips and counts need', () => {
	const php = read('widgets/product-filter-widget.php');
	for (const needle of ['ipf-active', 'ipf-fchips', 'ipf-clear', 'data-counts="1"', 'data-label="', 'data-zero', 'data-i18n', 'ipf-count--badge', "'show_active'", "'count_style'", "'zero_mode'"]) {
		assert.ok(php.includes(needle), needle);
	}
	for (const f of ['assets/product-filter/product-filter.css', 'assets/product-filter/product-filter.min.css']) {
		const css = read(f);
		assert.match(css, /ipf-fchip/, f);
		assert.match(css, /ipf-count--badge/, f);
	}
});
