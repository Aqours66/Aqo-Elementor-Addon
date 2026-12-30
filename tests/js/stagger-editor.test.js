'use strict';

/**
 * Stagger's Play button in the Elementor editor: the panel values become the settings stagger.js
 * needs, a widget animates its own items, and the preview frame does the playing.
 * Runs the readable source and the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/stagger/stagger-editor.js', 'assets/stagger/stagger-editor.min.js'];

function boot(src, { api = true, host = true, items = { icon_list: '.iil-item' } } = {}) {
	const dom = new JSDOM('<body></body>', { runScripts: 'outside-only' });
	const win = dom.window;
	const calls = [];
	const handlers = {};
	win.imagintStaggerEditor = { items, i18n: { nothing: 'Nothing inside.' } };
	win.elementor = {
		channels: { editor: { on(name, fn) { handlers[name] = fn; } } },
		$preview: [{ contentWindow: api ? { ImagintStagger: { preview(el, cfg) { calls.push({ el, cfg }); return calls.length === 1 ? 3 : 0; } } } : {} }],
		notifications: { showToast(o) { calls.push({ toast: o.message }); } }
	};
	win.eval(read(src));
	const el = { id: 'host-el' };
	const container = (values, widgetType) => ({
		settings: { get: (k) => values[k] },
		model: { get: (k) => (k === 'widgetType' ? widgetType : undefined) },
		view: host ? { el } : null
	});
	return { win, calls, handlers, el, container };
}

for (const src of SOURCES) {
	test(`stagger editor: ${src} listens for the Play button`, () => {
		const { handlers } = boot(src);
		assert.equal(typeof handlers['imagint:stagger:play'], 'function');
	});

	test(`stagger editor: ${src} turns the panel values into the effect settings`, () => {
		const { win, container } = boot(src);
		const cfg = win.ImagintStaggerEditor.configFor(container({
			imagint_isg_effect: 'blur_in', imagint_isg_order: 'edges', imagint_isg_easing: 'bounce',
			imagint_isg_step: { size: 60, unit: 'px' }, imagint_isg_duration: { size: 900 }, imagint_isg_delay: { size: 100 }, imagint_isg_distance: { size: 25 },
			imagint_isg_selector: '  .card  '
		}, ''));
		assert.deepEqual(JSON.parse(JSON.stringify(cfg)), { effect: 'blur_in', order: 'edges', ease: 'bounce', step: 60, dur: 900, delay: 100, dist: 25, selector: '.card' });
	});

	test(`stagger editor: ${src} empty values use the same defaults as the live page`, () => {
		const { win, container } = boot(src);
		const cfg = win.ImagintStaggerEditor.configFor(container({ imagint_isg_step: { size: '' } }, ''));
		assert.deepEqual(JSON.parse(JSON.stringify(cfg)), { effect: 'fade_up', order: 'forward', ease: 'smooth', step: 100, dur: 700, delay: 0, dist: 40, selector: '' });
	});

	test(`stagger editor: ${src} a step of 0 is kept (everything together)`, () => {
		const { win, container } = boot(src);
		assert.equal(win.ImagintStaggerEditor.configFor(container({ imagint_isg_step: { size: 0 } }, '')).step, 0);
	});

	test(`stagger editor: ${src} a widget animates its own items and ignores a typed selector`, () => {
		const { win, container } = boot(src);
		assert.equal(win.ImagintStaggerEditor.configFor(container({ imagint_isg_selector: '.evil' }, 'icon_list')).selector, '.iil-item');
	});

	test(`stagger editor: ${src} Play runs the preview inside the preview frame on the edited element`, () => {
		const { handlers, calls, el, container } = boot(src);
		const count = handlers['imagint:stagger:play']({ container: container({ imagint_isg_effect: 'zoom_in' }, '') });
		assert.equal(count, 3);
		assert.equal(calls[0].el, el);
		assert.equal(calls[0].cfg.effect, 'zoom_in');
	});

	test(`stagger editor: ${src} says so when there is nothing inside to animate`, () => {
		const { handlers, calls, container } = boot(src);
		const control = { container: container({}, '') };
		handlers['imagint:stagger:play'](control);
		handlers['imagint:stagger:play'](control);
		assert.deepEqual(calls.filter((c) => c.toast).map((c) => c.toast), ['Nothing inside.']);
	});

	test(`stagger editor: ${src} does nothing, and does not throw, when the preview or the element is missing`, () => {
		assert.equal(boot(src, { api: false }).handlers['imagint:stagger:play']({ container: boot(src).container({}, '') }), 0);
		const noHost = boot(src, { host: false });
		assert.equal(noHost.handlers['imagint:stagger:play']({ container: noHost.container({}, '') }), 0);
		assert.equal(noHost.handlers['imagint:stagger:play']({}), 0);
		assert.equal(noHost.handlers['imagint:stagger:play'](undefined), 0);
	});
}

test('stagger editor: the Play button, the script and the preview code are wired up in PHP', () => {
	const php = read('extensions/extend-stagger.php');
	assert.match(php, /'event'\s*=> 'imagint:stagger:play'/);
	assert.match(php, /elementor\/editor\/after_enqueue_scripts/);
	assert.match(php, /elementor\/preview\/enqueue_scripts/);
	assert.match(php, /imagintStaggerEditor/);
});
