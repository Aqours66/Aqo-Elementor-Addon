'use strict';

/**
 * Magnetic Hover (page script): an element leans toward the pointer inside its reach zone, never
 * further than its limit, ignores a far pointer, goes back when the pointer leaves, and the whole
 * thing stays off for touch screens, reduced motion and the editor. Runs the readable source and
 * the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/magnetic/magnetic.js', 'assets/magnetic/magnetic.min.js'];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));


// A 100 x 50 box with its top-left corner at (200, 200): centre (250, 225).
function boot(src, { fine = true, reduce = false, editor = false, attrs = '' } = {}) {
	const dom = new JSDOM(
		`<body class="${editor ? 'elementor-editor-active' : ''}"><div id="m" data-imagint-mag="1" data-imagint-mag-strength="50" data-imagint-mag-max="20" data-imagint-mag-reach="40" data-imagint-mag-smooth="1" ${attrs}></div></body>`,
		{ url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }
	);
	const win = dom.window;
	win.matchMedia = (q) => ({ matches: /hover: hover/.test(q) ? fine : /reduced-motion/.test(q) ? reduce : false });
	win.CSS = { supports: () => true };
	win.Element.prototype.getBoundingClientRect = function () {
		const t = this.style.translate ? this.style.translate.split(' ').map(parseFloat) : [0, 0];
		const x = 200 + (t[0] || 0);
		const y = 200 + (t[1] || 0);
		return { left: x, top: y, width: 100, height: 50, right: x + 100, bottom: y + 50, x, y };
	};
	win.eval(read(src));
	return win;
}

const move = (win, x, y) => win.document.dispatchEvent(new win.MouseEvent('pointermove', { clientX: x, clientY: y, bubbles: true }));
// jsdom writes a zero y value as nothing ("10px" for "10px 0px"), like the CSS serialisation rules do.
const shift = (win) => {
	const v = (win.document.getElementById('m').style.translate || '').split(' ').map(parseFloat);
	return [v[0] || 0, v[1] || 0];
};

for (const src of SOURCES) {
	test(`${src}: leans toward a pointer inside the reach zone, up to the limit`, async () => {
		const win = boot(src);
		move(win, 270, 225); // 20px right of the centre, inside the zone: 50% of 20 = 10px.
		await wait(300);
		const [x, y] = shift(win);
		assert.ok(Math.abs(x - 10) < 0.5, `x was ${x}`);
		assert.ok(Math.abs(y) < 0.5, `y was ${y}`);

		move(win, 330, 225); // 80px right of the centre but still inside 50 + 40: 40px, capped to 20.
		await wait(300);
		assert.ok(Math.abs(shift(win)[0] - 20) < 0.5);
	});

	test(`${src}: a pointer outside the reach zone does nothing, and it settles back`, async () => {
		const win = boot(src);
		move(win, 270, 225);
		await wait(300);
		assert.ok(shift(win)[0] > 5);
		move(win, 700, 700);
		await wait(400);
		assert.equal(win.document.getElementById('m').style.translate, '');
	});

	test(`${src}: it settles back when the mouse leaves the page`, async () => {
		const win = boot(src);
		move(win, 270, 225);
		await wait(300);
		win.document.documentElement.dispatchEvent(new win.MouseEvent('mouseleave'));
		await wait(400);
		assert.equal(win.document.getElementById('m').style.translate, '');
	});

	test(`${src}: the content inside moves 40% further when asked`, async () => {
		// A page with an inner box, built before the script registers the element.
		const win = new JSDOM('<body><div id="m" data-imagint-mag="1" data-imagint-mag-strength="50" data-imagint-mag-max="20" data-imagint-mag-reach="40" data-imagint-mag-smooth="1" data-imagint-mag-inner="yes"><div class="elementor-widget-container" id="i"></div></div></body>', { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }).window;
		win.matchMedia = (q) => ({ matches: /hover: hover/.test(q) });
		win.CSS = { supports: () => true };
		win.Element.prototype.getBoundingClientRect = function () {
			const t = this.id === 'm' && this.style.translate ? this.style.translate.split(' ').map(parseFloat) : [0, 0];
			return { left: 200 + (t[0] || 0), top: 200 + (t[1] || 0), width: 100, height: 50 };
		};
		win.eval(read(src));
		move(win, 270, 225);
		await wait(300);
		const outer = parseFloat(win.document.getElementById('m').style.translate);
		const inner = parseFloat(win.document.getElementById('i').style.translate);
		assert.ok(Math.abs(inner - outer * 0.4) < 0.1, `${inner} vs ${outer}`);
	});

	test(`${src}: stays off for touch screens, reduced motion and the editor`, async () => {
		for (const opts of [{ fine: false }, { reduce: true }, { editor: true }]) {
			const win = boot(src, opts);
			move(win, 270, 225);
			await wait(120);
			assert.equal(win.document.getElementById('m').style.translate || '', '', JSON.stringify(opts));
		}
	});
}
