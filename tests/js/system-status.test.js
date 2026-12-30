'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/admin/system-status.js', 'assets/admin/system-status.min.js'];

function boot(src, { clipboard = true } = {}) {
	const dom = new JSDOM(
		'<textarea id="eaa-status-report">REPORT TEXT</textarea>' +
			'<button id="eaa-status-copy" data-done="Copied">Copy report</button>' +
			'<span id="eaa-status-copy-live"></span>',
		{ runScripts: 'outside-only' }
	);
	const win = dom.window;
	const calls = { copied: [], timers: [] };

	win.setTimeout = (fn) => { calls.timers.push(fn); return 1; };
	if (clipboard) {
		Object.defineProperty(win.navigator, 'clipboard', {
			value: { writeText: (t) => { calls.copied.push(t); return Promise.resolve(); } },
			configurable: true,
		});
	}
	win.document.execCommand = () => { calls.copied.push('execCommand'); return true; };

	win.eval(read(src));
	return { win, calls, button: win.document.getElementById('eaa-status-copy'), live: win.document.getElementById('eaa-status-copy-live') };
}

for (const src of SOURCES) {
	const label = src.endsWith('.min.js') ? 'minified' : 'source';

	test(`status copy (${label}): copies the report and confirms`, async () => {
		const t = boot(src);
		t.button.click();
		await new Promise((r) => setImmediate(r));

		assert.deepEqual(t.calls.copied, ['REPORT TEXT']);
		assert.equal(t.button.textContent, 'Copied');
		assert.equal(t.live.textContent, 'Copied');

		t.calls.timers[0](); // the 2 second reset
		assert.equal(t.button.textContent, 'Copy report');
		assert.equal(t.live.textContent, '');
	});

	test(`status copy (${label}): falls back to execCommand without the Clipboard API`, () => {
		const t = boot(src, { clipboard: false });
		t.button.click();
		assert.deepEqual(t.calls.copied, ['execCommand']);
		assert.equal(t.button.textContent, 'Copied');
	});

	test(`status copy (${label}): does nothing on pages without the button`, () => {
		const dom = new JSDOM('<p>other page</p>', { runScripts: 'outside-only' });
		assert.doesNotThrow(() => dom.window.eval(read(src)));
	});
}
