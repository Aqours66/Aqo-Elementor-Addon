'use strict';

/**
 * Product Tabs and Product Gallery: tab / accordion state, links into hidden
 * tabs, thumbnails, arrows, and the variation image swap. Runs the readable
 * source and the minified build the same way.
 */
const fs = require('fs');
const path = require('path');
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { ROOT, read } = require('./helpers');

const JQUERY = fs.readFileSync(path.join(ROOT, 'node_modules', 'jquery', 'dist', 'jquery.js'), 'utf8');

function boot(html, src, hook, { narrow = false } = {}) {
	const dom = new JSDOM('<!doctype html><body>' + html + '</body>', {
		runScripts: 'outside-only',
		url: 'https://shop.test/product/shirt/',
	});
	const win = dom.window;
	win.matchMedia = (q) => ({ matches: /max-width/.test(q) ? narrow : false, media: q });
	win.requestAnimationFrame = (fn) => { fn(); return 1; };
	win.Element.prototype.scrollIntoView = function () { win.__scrolled = this.id || true; };

	let handler = null;
	win.elementorFrontend = {
		config: { responsive: { activeBreakpoints: { mobile: { value: 767 }, tablet: { value: 1024 } } } },
		hooks: { addAction: (name, cb) => { if (name === hook) { handler = cb; } } },
		isEditMode: () => false,
	};
	win.eval(JQUERY);
	win.eval(read(src));
	win.jQuery(win).trigger('elementor/frontend/init');
	assert.ok(handler, 'handler registered for ' + hook);
	const scope = win.jQuery(win.document.getElementById('scope'));
	handler(scope);
	return { win, doc: win.document, $: win.jQuery };
}

/* ---------------------------------------------------------------- Tabs */

for (const src of ['assets/product-tabs/product-tabs.js', 'assets/product-tabs/product-tabs.min.js']) {
	test(`product tabs (${src}): short links and read more`, () => {
		const item = (k, slug, body, on) => `<div class="imagint-pt__item" data-tab="${k}" data-slug="${slug}"><div class="imagint-pt__panel"${on ? '' : ' hidden'}>${body}</div></div>`;
		const html = '<div id="scope"><a id="go" href="#shipping">Shipping</a><div class="imagint-pt" data-layout="tabs-top" data-mode="tabs"><div class="imagint-pt__panels">' +
			item('description', 'description', '<div class="imagint-pt__clamp">long</div><button class="imagint-pt__more" data-more="More" data-less="Less" hidden></button>', true) +
			item('custom-a', 'shipping', 'ship') + '</div></div></div>';
		const { win, doc } = boot(html, src, 'frontend/element_ready/imagint_product_tabs.default');
		const clamp = doc.querySelector('.imagint-pt__clamp');
		const more = doc.querySelector('.imagint-pt__more');

		// jsdom has no layout: give the text a height, then let a late image trigger the measuring.
		Object.defineProperty(clamp, 'scrollHeight', { value: 900 });
		clamp.dispatchEvent(new win.Event('load'));
		assert.equal(more.hidden, false);
		assert.ok(clamp.classList.contains('is-clamped'));
		more.click();
		assert.ok(!clamp.classList.contains('is-clamped'));
		assert.equal(more.textContent, 'Less');

		doc.getElementById('go').click();
		assert.deepEqual(Array.from(doc.querySelectorAll('.imagint-pt__panel'), (p) => p.hidden), [true, false]);
		assert.equal(win.location.hash, '#shipping');
	});
}


function tabsHtml(attrs = '') {
	const keys = ['description', 'reviews', 'custom-a1'];
	const nav = keys.map((k, i) =>
		`<button type="button" role="tab" class="imagint-pt__tab" id="t-tab-${k}" aria-controls="t-panel-${k}" aria-selected="${i === 0}" tabindex="${i === 0 ? 0 : -1}" data-tab="${k}">${k}</button>`).join('');
	const panels = keys.map((k, i) =>
		`<div class="imagint-pt__item" data-tab="${k}">` +
		`<button type="button" class="imagint-pt__acc" id="t-acc-${k}" aria-controls="t-panel-${k}" aria-expanded="${i === 0}" data-tab="${k}">${k}</button>` +
		`<div class="imagint-pt__panel" id="t-panel-${k}" role="tabpanel"${i === 0 ? '' : ' hidden'}>` +
		(k === 'reviews' ? '<div id="reviews">reviews here</div>' : k) + '</div></div>').join('');
	return `<div id="scope"><a id="rv" href="#reviews">3 customer reviews</a>` +
		`<div class="imagint-pt imagint-pt--tabs-top" data-layout="tabs-top" data-mode="tabs" data-accordion-below="mobile" data-multiple="0" data-first-open="1" ${attrs}>` +
		`<div class="imagint-pt__nav" role="tablist">${nav}</div><div class="imagint-pt__panels">${panels}</div></div></div>`;
}

for (const src of ['assets/product-tabs/product-tabs.js', 'assets/product-tabs/product-tabs.min.js']) {
	const hook = 'frontend/element_ready/imagint_product_tabs.default';
	const state = (doc) => Array.from(doc.querySelectorAll('.imagint-pt__panel')).map((p) => !p.hidden);

	test(`tabs: clicking a tab shows only its panel (${src})`, () => {
		const { doc } = boot(tabsHtml(), src, hook);
		assert.deepEqual(state(doc), [true, false, false]);
		doc.querySelector('#t-tab-reviews').click();
		assert.deepEqual(state(doc), [false, true, false]);
		assert.equal(doc.querySelector('#t-tab-reviews').getAttribute('aria-selected'), 'true');
		assert.equal(doc.querySelector('#t-tab-description').getAttribute('aria-selected'), 'false');
		assert.equal(doc.querySelector('#t-tab-reviews').getAttribute('tabindex'), '0');
		assert.equal(doc.querySelector('#t-panel-reviews').getAttribute('role'), 'tabpanel');
	});

	test(`tabs: arrow keys move through the tabs and wrap (${src})`, () => {
		const { doc, win } = boot(tabsHtml(), src, hook);
		const press = (el, key) => el.dispatchEvent(new win.KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }));
		press(doc.querySelector('#t-tab-description'), 'ArrowRight');
		assert.deepEqual(state(doc), [false, true, false]);
		press(doc.querySelector('#t-tab-reviews'), 'End');
		assert.deepEqual(state(doc), [false, false, true]);
		press(doc.querySelector('#t-tab-custom-a1'), 'ArrowRight');
		assert.deepEqual(state(doc), [true, false, false]);
	});

	test(`tabs: becomes an accordion on a narrow screen (${src})`, () => {
		const { doc } = boot(tabsHtml(), src, hook, { narrow: true });
		assert.equal(doc.querySelector('.imagint-pt').getAttribute('data-mode'), 'accordion');
		assert.deepEqual(state(doc), [true, false, false]);
		assert.equal(doc.querySelector('#t-panel-reviews').getAttribute('role'), 'region');
		assert.equal(doc.querySelector('#t-panel-reviews').getAttribute('aria-labelledby'), 't-acc-reviews');
		// One open at a time: opening reviews closes description.
		doc.querySelector('#t-acc-reviews').click();
		assert.deepEqual(state(doc), [false, true, false]);
		assert.equal(doc.querySelector('#t-acc-reviews').getAttribute('aria-expanded'), 'true');
		assert.equal(doc.querySelector('#t-acc-description').getAttribute('aria-expanded'), 'false');
		// Clicking the open one closes it.
		doc.querySelector('#t-acc-reviews').click();
		assert.deepEqual(state(doc), [false, false, false]);
	});

	test(`tabs: accordion with "several open" keeps the others open (${src})`, () => {
		const { doc } = boot(tabsHtml('').replace('data-multiple="0"', 'data-multiple="1"'), src, hook, { narrow: true });
		doc.querySelector('#t-acc-reviews').click();
		assert.deepEqual(state(doc), [true, true, false]);
	});

	test(`tabs: a #reviews link opens the hidden Reviews tab (${src})`, () => {
		const { doc, win } = boot(tabsHtml(), src, hook);
		assert.equal(doc.querySelector('#t-panel-reviews').hidden, true);
		doc.querySelector('#rv').click();
		assert.equal(doc.querySelector('#t-panel-reviews').hidden, false);
		assert.equal(doc.querySelector('#t-tab-reviews').getAttribute('aria-selected'), 'true');
		assert.equal(win.__scrolled, 'reviews');
	});
}

/* ------------------------------------------------------------- Gallery */

function galleryHtml(transition = 'fade') {
	const slides = [11, 12, 13].map((id, i) =>
		`<div class="imagint-pg__slide${i === 0 ? ' is-active' : ''}" data-index="${i}" data-image-id="${id}" data-lb-index="${i}">` +
		`<img class="imagint-pg__img" src="/img/${id}-600.jpg" srcset="/img/${id}-600.jpg 600w" alt="shirt"></div>`).join('');
	const thumbs = [11, 12, 13].map((id, i) =>
		`<button type="button" class="imagint-pg__thumb${i === 0 ? ' is-active' : ''}" data-index="${i}" data-image-id="${id}"><img src="/img/${id}-80.jpg" alt=""></button>`).join('');
	const items = JSON.stringify([11, 12, 13].map((id) => ({ src: `/img/${id}-full.jpg`, thumb: `/img/${id}-80.jpg`, caption: '', alt: 'shirt' })));
	return `<div id="scope"><div class="imagint-pg imagint-pg--${transition} imagint-pg--multi" data-product-id="7" data-transition="${transition}" data-loop="1" data-zoom="0" data-variations="1" data-pg-items='${items}'>` +
		`<div class="imagint-pg__stage"><div class="imagint-pg__track">${slides}</div>` +
		`<button type="button" class="imagint-pg__arrow imagint-pg__arrow--prev"></button><button type="button" class="imagint-pg__arrow imagint-pg__arrow--next"></button></div>` +
		`<div class="imagint-pg__thumbs"><div class="imagint-pg__thumbs-list">${thumbs}</div></div></div>` +
		`<form class="variations_form" data-product_id="7"></form><form class="variations_form" id="other" data-product_id="99"></form></div>`;
}

for (const src of ['assets/product-gallery/product-gallery.js', 'assets/product-gallery/product-gallery.min.js']) {
	const hook = 'frontend/element_ready/imagint_product_gallery.default';
	const active = (doc) => Array.from(doc.querySelectorAll('.imagint-pg__slide')).findIndex((s) => s.classList.contains('is-active'));

	test(`gallery: thumbnails and arrows change the image, and loop (${src})`, () => {
		const { doc } = boot(galleryHtml(), src, hook);
		assert.equal(active(doc), 0);
		doc.querySelectorAll('.imagint-pg__thumb')[2].click();
		assert.equal(active(doc), 2);
		assert.equal(doc.querySelectorAll('.imagint-pg__thumb')[2].getAttribute('aria-current'), 'true');
		assert.equal(doc.querySelectorAll('.imagint-pg__thumb')[0].hasAttribute('aria-current'), false);
		doc.querySelector('.imagint-pg__arrow--next').click();
		assert.equal(active(doc), 0, 'wraps to the first image');
		doc.querySelector('.imagint-pg__arrow--prev').click();
		assert.equal(active(doc), 2, 'wraps back to the last image');
		assert.equal(doc.querySelectorAll('.imagint-pg__slide')[0].getAttribute('aria-hidden'), 'true');
	});

	test(`gallery: slide mode moves the track (${src})`, () => {
		const { doc } = boot(galleryHtml('slide'), src, hook);
		doc.querySelectorAll('.imagint-pg__thumb')[1].click();
		assert.match(doc.querySelector('.imagint-pg__track').style.transform, /-100%/);
	});

	test(`gallery: an option's own image replaces the first image, and resets (${src})`, () => {
		const { doc, $ } = boot(galleryHtml(), src, hook);
		const firstImg = () => doc.querySelector('.imagint-pg__slide img');
		const lb = () => JSON.parse(doc.querySelector('.imagint-pg').getAttribute('data-pg-items'));

		doc.querySelectorAll('.imagint-pg__thumb')[2].click();
		$(doc.querySelector('form.variations_form')).trigger('found_variation', [{
			image_id: 555,
			image: { src: '/img/555-600.jpg', srcset: '/img/555-600.jpg 600w', full_src: '/img/555-full.jpg', gallery_thumbnail_src: '/img/555-80.jpg', alt: 'red shirt' },
		}]);
		assert.equal(firstImg().getAttribute('src'), '/img/555-600.jpg');
		assert.equal(active(doc), 0);
		assert.equal(lb()[0].src, '/img/555-full.jpg');
		assert.equal(doc.querySelector('.imagint-pg__thumb img').getAttribute('src'), '/img/555-80.jpg');

		$(doc.querySelector('form.variations_form')).trigger('reset_image');
		assert.equal(firstImg().getAttribute('src'), '/img/11-600.jpg');
		assert.equal(lb()[0].src, '/img/11-full.jpg');
		assert.equal(doc.querySelector('.imagint-pg__thumb img').getAttribute('src'), '/img/11-80.jpg');
	});

	test(`gallery: a variation image that is already in the gallery is just shown (${src})`, () => {
		const { doc, $ } = boot(galleryHtml(), src, hook);
		$(doc.querySelector('form.variations_form')).trigger('found_variation', [{ image_id: 13, image: { src: '/x.jpg', full_src: '/x-full.jpg' } }]);
		assert.equal(active(doc), 2);
		assert.equal(doc.querySelector('.imagint-pg__slide img').getAttribute('src'), '/img/11-600.jpg', 'first image untouched');
	});

	test(`gallery: ignores the options form of another product (${src})`, () => {
		const { doc, $ } = boot(galleryHtml(), src, hook);
		$(doc.getElementById('other')).trigger('found_variation', [{ image_id: 13, image: { src: '/x.jpg', full_src: '/x-full.jpg' } }]);
		assert.equal(active(doc), 0);
	});

	test(`gallery: resetting before any option was chosen keeps the image you are viewing (${src})`, () => {
		const { doc, $ } = boot(galleryHtml(), src, hook);
		doc.querySelectorAll('.imagint-pg__thumb')[1].click();
		$(doc.querySelector('form.variations_form')).trigger('reset_data');
		assert.equal(active(doc), 1);
	});
}
