'use strict';

/**
 * Circular Orbit: the direction can differ per device, and the script reads it
 * on every step. Runs the readable source and the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = [
	'assets/circular-orbit/circular-orbit-script.js',
	'assets/circular-orbit/circular-orbit-script.min.js',
];

// Three images sit 120 degrees apart, starting at the top (-90 degrees).
// One step clockwise moves image 0 to slot 1 (30 degrees); one step
// counter-clockwise moves it to slot 2 (150 degrees).
const CX_CLOCKWISE = Math.cos((120 - 90) * Math.PI / 180);
const CX_COUNTER = Math.cos((240 - 90) * Math.PI / 180);

function boot(src, { attrs = {}, frontend = {} } = {}) {
	const dom = new JSDOM(
		'<div id="scope"><div class="orbit-spotlight-container">' +
			'<div class="orbit-spotlight-ring">' +
			'<div class="orbit-spotlight-image"></div>' +
			'<div class="orbit-spotlight-image"></div>' +
			'<div class="orbit-spotlight-image"></div>' +
			'</div></div></div>',
		{ runScripts: 'outside-only' }
	);
	const win = dom.window;
	const container = win.document.querySelector('.orbit-spotlight-container');
	Object.entries(attrs).forEach(([k, v]) => container.setAttribute(k, v));

	const state = { device: 'desktop', tick: null, handler: null };

	win.matchMedia = () => ({ matches: false });
	win.setInterval = (fn) => { state.tick = fn; return 1; };
	win.clearInterval = () => {};
	win.jQuery = () => ({ on() {} });
	win.elementorFrontend = {
		hooks: { addAction: (_name, cb) => { state.handler = cb; } },
	};
	// Same cascade as Elementor: current device, then each larger one, then desktop.
	if (frontend.deviceSetting !== false) {
		win.elementorFrontend.getCurrentDeviceSetting = (settings, key) => {
			const order = ['mobile', 'tablet'];
			const from = order.indexOf(state.device);
			if (from !== -1) {
				for (let i = from; i < order.length; i++) {
					const v = settings[key + '_' + order[i]];
					if (v) return v;
				}
			}
			return settings[key];
		};
	}

	win.eval(read(src));
	// Elementor hands the handler the widget wrapper; the script finds the container inside it.
	state.handler([win.document.getElementById('scope')]);

	const firstImageCx = () =>
		parseFloat(container.querySelectorAll('.orbit-spotlight-image')[0].style.getPropertyValue('--cx'));

	return { state, firstImageCx, container };
}

for (const src of SOURCES) {
	const label = src.endsWith('.min.js') ? 'minified' : 'source';

	test(`orbit (${label}): defaults to clockwise`, () => {
		const o = boot(src, { attrs: { 'data-directions': '{"direction":"clockwise"}', 'data-speed': '1000' } });
		o.state.tick();
		assert.ok(Math.abs(o.firstImageCx() - CX_CLOCKWISE) < 1e-4);
	});

	test(`orbit (${label}): desktop counter-clockwise`, () => {
		const o = boot(src, { attrs: { 'data-directions': '{"direction":"counterclockwise"}' } });
		o.state.tick();
		assert.ok(Math.abs(o.firstImageCx() - CX_COUNTER) < 1e-4);
	});

	test(`orbit (${label}): a mobile override wins on mobile only`, () => {
		const directions = '{"direction":"clockwise","direction_mobile":"counterclockwise"}';

		const desktop = boot(src, { attrs: { 'data-directions': directions } });
		desktop.state.tick();
		assert.ok(Math.abs(desktop.firstImageCx() - CX_CLOCKWISE) < 1e-4, 'desktop stays clockwise');

		const mobile = boot(src, { attrs: { 'data-directions': directions } });
		mobile.state.device = 'mobile';
		mobile.state.tick();
		assert.ok(Math.abs(mobile.firstImageCx() - CX_COUNTER) < 1e-4, 'mobile reverses');
	});

	test(`orbit (${label}): tablet value is inherited by mobile`, () => {
		const o = boot(src, { attrs: { 'data-directions': '{"direction":"clockwise","direction_tablet":"counterclockwise"}' } });
		o.state.device = 'mobile';
		o.state.tick();
		assert.ok(Math.abs(o.firstImageCx() - CX_COUNTER) < 1e-4);
	});

	test(`orbit (${label}): follows a device change between steps`, () => {
		const o = boot(src, { attrs: { 'data-directions': '{"direction":"clockwise","direction_mobile":"counterclockwise"}' } });
		o.state.tick(); // desktop: image 0 moves to slot 1
		assert.ok(Math.abs(o.firstImageCx() - CX_CLOCKWISE) < 1e-4);
		o.state.device = 'mobile';
		o.state.tick(); // mobile: image 0 moves back to slot 0 (top, cos(-90deg) = 0)
		assert.ok(Math.abs(o.firstImageCx()) < 1e-4);
	});

	test(`orbit (${label}): widgets saved before per-device direction still work`, () => {
		const o = boot(src, { attrs: { 'data-direction': 'counterclockwise' } });
		o.state.tick();
		assert.ok(Math.abs(o.firstImageCx() - CX_COUNTER) < 1e-4);
	});

	test(`orbit (${label}): bad JSON falls back instead of throwing`, () => {
		const o = boot(src, { attrs: { 'data-directions': '{not json', 'data-direction': 'counterclockwise' } });
		o.state.tick();
		assert.ok(Math.abs(o.firstImageCx() - CX_COUNTER) < 1e-4);
	});

	test(`orbit (${label}): works if Elementor has no getCurrentDeviceSetting`, () => {
		const o = boot(src, {
			attrs: { 'data-directions': '{"direction":"counterclockwise","direction_mobile":"clockwise"}' },
			frontend: { deviceSetting: false },
		});
		o.state.tick();
		assert.ok(Math.abs(o.firstImageCx() - CX_COUNTER) < 1e-4, 'uses the desktop value');
	});
}
