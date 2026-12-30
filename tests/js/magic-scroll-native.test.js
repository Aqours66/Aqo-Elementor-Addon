'use strict';
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const wait = (ms) => new Promise((r) => setTimeout(r, ms));

function boot(src, extra, { supported = true, parentStyle = '' } = {}) {
	const win = new JSDOM(`<body><div style="${parentStyle}"><div id="el"></div></div></body>`, {
		url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true,
	}).window;
	win.eval(read('node_modules/jquery/dist/jquery.js'));
	win.matchMedia = () => ({ matches: false });
	const calls = [];
	if (supported) {
		win.ViewTimeline = class {};
		win.ScrollTimeline = class {};
		win.Element.prototype.animate = (frames, options) => {
			calls.push({ frames, options });
			return { cancel() {} };
		};
	}
	const hooks = {};
	win.elementorFrontend = {
		hooks: { addAction: (n, fn) => { hooks[n] = fn; } },
		isEditMode: () => false,
		getCurrentDeviceMode: () => 'desktop',
	};
	const el = win.document.getElementById('el');
	el.setAttribute('data-settings', JSON.stringify({ ims_enable: 'yes', ims_preset: 'fade_up', ...extra }));
	win.eval(read(src));
	win.jQuery(win).trigger('elementor/frontend/init');
	hooks['frontend/element_ready/global'](win.jQuery(el));
	return { win, el, calls };
}

for (const src of ['assets/magic-scroll/magic-scroll.js', 'assets/magic-scroll/magic-scroll.min.js']) {
	test(`magic scroll light: ${src} hands the effect to a view timeline`, async () => {
		const { win, el, calls } = boot(src, {});
		await wait(100);
		assert.equal(calls.length, 1);
		assert.equal(calls[0].options.rangeStart, 'cover 0%');
		assert.equal(Number(calls[0].frames[0].opacity), 0);
		assert.equal(Number(calls[0].frames[100].opacity), 1);
		assert.equal(el.style.opacity, '', 'no per-frame inline styles');
		win.close();
	});

	test(`magic scroll light: ${src} falls back to the script engine`, async () => {
		for (const [extra, opts] of [[{ ims_engine: 'js' }, {}], [{}, { supported: false }], [{}, { parentStyle: 'overflow: hidden' }]]) {
			const { win, el, calls } = boot(src, extra, opts);
			await wait(100);
			assert.equal(calls.length, 0);
			assert.notEqual(el.style.opacity, '');
			win.close();
		}
	});
}
