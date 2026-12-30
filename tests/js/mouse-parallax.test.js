'use strict';

/** Mouse Parallax: layers move by depth and go back to rest. */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const wait = (ms) => new Promise((r) => setTimeout(r, ms));

for (const src of ['assets/mouse-parallax/mouse-parallax.js', 'assets/mouse-parallax/mouse-parallax.min.js']) {
	test(`${src}: depth sets distance and direction, then rests`, async () => {
		const dom = new JSDOM(
			'<body><div id="r" data-imagint-mp="100" data-imagint-mp-speed="1" data-imagint-mp-axis="both" data-imagint-mp-area="container"><div class="e-con-inner">' +
			'<div id="a" class="elementor-element" data-imagint-mp-depth="10"></div><div id="b" class="elementor-element" data-imagint-mp-depth="-5"></div>' +
			'</div></div></body>',
			{ runScripts: 'outside-only', pretendToBeVisual: true }
		);
		const win = dom.window;
		win.matchMedia = (q) => ({ matches: !q.includes('reduced') });
		win.Element.prototype.getBoundingClientRect = () => ({ left: 0, top: 0, width: 200, height: 100 });
		win.eval(read(src));
		const move = (x, y) => win.document.dispatchEvent(new win.MouseEvent('pointermove', { clientX: x, clientY: y, bubbles: true }));
		const at = (id) => win.document.getElementById(id).style.translate;

		move(200, 50);
		await wait(900);
		assert.match(at('a') || '', /^100(\.00)?px/);
		assert.match(at('b') || '', /^-50(\.00)?px/);

		move(500, 500);
		await wait(900);
		assert.equal(at('a') || '', '');
	});
}
