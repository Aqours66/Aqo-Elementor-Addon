'use strict';

/**
 * Tabs with Image Swap: #anchor links.
 *
 * The widget markup (Anchor ID control, data-anchor, shared tab id) is checked in the PHP source;
 * the behaviour (open from the address on load, hashchange, writing the address) runs in jsdom for
 * the readable source and the minified build.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

test('Tabs with Image Swap: Anchor ID control, address switch and anchor markup', () => {
	const php = read('widgets/tabs-image-widget.php');
	for (const key of ['item_id', 'use_hash']) {
		assert.match(php, new RegExp(`'${key}'`), `control ${key}`);
	}
	assert.match(php, /data-hash="/, 'wrapper flag');
	assert.match(php, /data-anchor="/, 'tab anchor');
	assert.match(php, /sanitize_title\( \$tab\['item_id'\] \)/, 'anchor is cleaned');
	// the tab keeps its anchor as id and the panel points at the same id
	assert.equal((php.match(/'' !== \$anchor \? \$anchor : \$uid \. '-tab-' \. \$i/g) || []).length, 2, 'tab and panel use the same id');
});

const HTML = (hash) => `
<div class="elementor-widget"><div class="ti-wrap ti-anim-fade" data-trigger="click" data-active="0" data-autoplay="false" data-interval="5000" data-pause-hover="false" data-stop-click="false" data-hash="${hash}">
  <div class="ti-nav" role="tablist">
    <button type="button" class="ti-tab is-active" role="tab" id="intro" data-anchor="intro" aria-selected="true" tabindex="0">One</button>
    <button type="button" class="ti-tab" role="tab" id="pricing" data-anchor="pricing" aria-selected="false" tabindex="-1">Two</button>
    <button type="button" class="ti-tab" role="tab" id="x-tab-2" aria-selected="false" tabindex="-1">Three</button>
  </div>
  <div class="ti-stage">
    <div class="ti-media"><div class="ti-img is-active"></div><div class="ti-img"></div><div class="ti-img"></div></div>
    <div class="ti-body"><div class="ti-panel is-active" role="tabpanel"></div><div class="ti-panel" role="tabpanel"></div><div class="ti-panel" role="tabpanel"></div></div>
  </div>
</div></div>`;

function boot(src, hashFlag, urlHash) {
	const dom = new JSDOM(`<body>${HTML(hashFlag)}</body>`, { url: 'https://example.test/' + (urlHash ? '#' + urlHash : ''), runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	win.eval(read('node_modules/jquery/dist/jquery.js'));
	const actions = {};
	win.elementorFrontend = { hooks: { addAction: (name, cb) => { actions[name] = cb; } } };
	win.eval(read(src));
	actions['frontend/element_ready/imagint_tabs_image.default'](win.jQuery(win.document.querySelector('.elementor-widget')));
	const tabs = Array.from(win.document.querySelectorAll('.ti-tab'));
	const active = () => tabs.findIndex((t) => t.classList.contains('is-active'));
	return { win, tabs, active };
}

for (const src of ['assets/tabs-image/tabs-image.js', 'assets/tabs-image/tabs-image.min.js']) {
	test(`Tabs with Image Swap (${src}): a #anchor in the address opens that tab on load`, () => {
		const { win, active } = boot(src, 'no', 'pricing');
		assert.equal(active(), 1);
		const panels = Array.from(win.document.querySelectorAll('.ti-panel'));
		assert.ok(panels[1].classList.contains('is-active') && !panels[0].classList.contains('is-active'));
		const imgs = Array.from(win.document.querySelectorAll('.ti-img'));
		assert.ok(imgs[1].classList.contains('is-active') && !imgs[0].classList.contains('is-active'));
		assert.equal(win.document.querySelector('.ti-tab.is-active').getAttribute('aria-selected'), 'true');
		assert.equal(win.document.querySelector('.ti-tab[data-anchor="intro"]').getAttribute('aria-selected'), 'false');
	});

	test(`Tabs with Image Swap (${src}): an unknown #anchor leaves the chosen tab open`, () => {
		assert.equal(boot(src, 'no', 'nothing-here').active(), 0);
	});

	test(`Tabs with Image Swap (${src}): the address changes only when "Update The Address" is on`, () => {
		const on = boot(src, 'yes', '');
		on.tabs[1].click();
		assert.equal(on.win.location.hash, '#pricing');
		on.tabs[2].click(); // no anchor: the address stays
		assert.equal(on.win.location.hash, '#pricing');

		const off = boot(src, 'no', '');
		off.tabs[1].click();
		assert.equal(off.win.location.hash, '');
	});

	test(`Tabs with Image Swap (${src}): a link to #anchor while the page is open switches the tab`, () => {
		const t = boot(src, 'no', '');
		assert.equal(t.active(), 0);
		t.win.location.hash = '#pricing';
		t.win.dispatchEvent(new t.win.HashChangeEvent('hashchange'));
		assert.equal(t.active(), 1);
	});
}
