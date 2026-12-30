'use strict';
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

for (const src of ['assets/motion-presets/motion-presets.js', 'assets/motion-presets/motion-presets.min.js']) {
	test(`presets: ${src} applies a saved setup and rejects another section's text`, () => {
		const win = new JSDOM('<body><div class="imagint-presets" data-type="hover"></div></body>', { runScripts: 'outside-only', url: 'https://example.test' }).window;
		const runs = [];
		const container = {
			settings: {
				controls: { imagint_hfx_presets: {}, imagint_hfx_lift: { default: '' }, imagint_hfx_glow: { default: '' } },
				get: () => undefined,
				toJSON: () => ({}),
			},
		};
		win.elementor = { selection: { getElements: () => [container] } };
		win.$e = { run: (cmd, args) => runs.push([cmd, args.settings]) };
		win.imagintPresets = { i18n: { bad: 'bad' }, canManage: true, presets: [{ id: 'a', type: 'hover', name: 'Card', settings: { imagint_hfx_glow: 'yes' } }] };
		win.eval(read(src));
		const q = (s) => win.document.querySelector(s);
		q('.ip-list').value = 'a';
		q('.ip-apply').click();
		assert.equal(runs.length, 1);
		assert.deepEqual({ ...runs[0][1] }, { imagint_hfx_lift: '', imagint_hfx_glow: 'yes' });
		q('.ip-paste').click();
		q('.ip-text').value = '{"imagintPreset":1,"type":"stagger","settings":{}}';
		q('.ip-apply-text').click();
		assert.equal(runs.length, 1);
		assert.equal(q('.ip-msg').textContent, 'bad');
		win.close();
	});
}
