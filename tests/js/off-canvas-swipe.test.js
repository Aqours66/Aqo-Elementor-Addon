'use strict';

/**
 * Off-Canvas: swipe to close on touch screens. The panel follows the finger toward the side it came
 * from, closes when dragged far enough or flicked, springs back otherwise, and leaves alone anything that
 * should keep its own swipe (content that can still scroll that way, carousels, the opt-out attribute,
 * a gesture that goes the wrong way or mostly sideways). Runs the readable source and the minified build.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/off-canvas/off-canvas.js', 'assets/off-canvas/off-canvas.min.js'];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

test('Off-Canvas widget: swipe switch (on by default) and data-swipe flag', () => {
	const php = read('widgets/off-canvas-widget.php');
	assert.match(php, /'swipe_close'/, 'control');
	assert.match(php, /'swipe_close',[\s\S]{0,400}'default'\s*=>\s*'yes'/, 'on by default');
	assert.match(php, /data-swipe="/, 'wrapper flag');
});

// A 400 x 600 panel. `content` goes inside the scrolling content area.
function boot(src, { pos = 'left', anim = 'slide', swipe = 'yes', touch = true, content = '<p id="txt">Hello</p>' } = {}) {
	const dom = new JSDOM(
		`<body><div class="elementor-element" data-id="abc"><div class="imagint-oc imagint-oc--pos-${pos} imagint-oc--anim-${anim}" data-widget-id="abc" data-panel-id="p1" data-selector="" data-esc="yes" data-overlay-close="yes" data-link-close="yes" data-lock="yes" data-swipe="${swipe}" data-editor-open="no">
			<div class="imagint-oc__trigger-wrap"><button type="button" class="imagint-oc__trigger">Open</button></div>
			<div class="imagint-oc__overlay"></div>
			<div class="imagint-oc__panel" tabindex="-1" role="dialog"><button type="button" class="imagint-oc__close">x</button><div class="imagint-oc__content" style="overflow-y:auto">${content}</div></div>
		</div></div></body>`,
		{ url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }
	);
	const win = dom.window;
	if (touch) {
		win.ontouchstart = null;
	} else {
		delete win.ontouchstart;
	}
	win.eval(read('node_modules/jquery/dist/jquery.js'));
	const actions = {};
	win.elementorFrontend = { hooks: { addAction: (name, cb) => { actions[name] = cb; } } };
	const clock = { t: 1000 };
	win.Date.now = () => clock.t;
	win.eval(read(src));
	actions['frontend/element_ready/imagint_off_canvas.default'](win.jQuery(win.document.querySelector('.elementor-element')));

	const doc = win.document;
	const panel = doc.querySelector('.imagint-oc__panel');
	const overlay = doc.querySelector('.imagint-oc__overlay');
	const box = doc.querySelector('.is-portal');
	Object.defineProperty(panel, 'offsetWidth', { value: 400 });
	Object.defineProperty(panel, 'offsetHeight', { value: 600 });

	let closed = 0;
	doc.addEventListener('imagint-oc:close', () => { closed++; });

	const send = (type, el, pts) => {
		const e = new win.Event(type, { bubbles: true, cancelable: true });
		Object.defineProperty(e, 'touches', { value: pts.map(([x, y]) => ({ clientX: x, clientY: y })) });
		el.dispatchEvent(e);
		return e;
	};
	return {
		win, doc, panel, overlay, clock,
		isOpen: () => box.classList.contains('is-open'),
		closedCount: () => closed,
		open: () => win.ImagintOffCanvas.open('p1'),
		start: (x, y, el) => send('touchstart', el || panel, [[x, y]]),
		move: (x, y, el) => send('touchmove', el || panel, [[x, y]]),
		end: (el) => send('touchend', el || panel, []),
		cancel: (el) => send('touchcancel', el || panel, []),
		two: (el) => send('touchmove', el || panel, [[10, 10], [200, 200]]),
	};
}

for (const src of SOURCES) {
	test(`${src}: dragging far enough closes the panel, and it follows the finger on the way`, () => {
		const t = boot(src);
		t.open();
		assert.ok(t.isOpen());
		t.start(300, 300);
		t.move(290, 300);            // decides: it is a swipe toward the left
		const e = t.move(150, 300);  // 140px past the point it was picked up
		assert.equal(e.defaultPrevented, true, 'the page does not scroll while dragging');
		assert.equal(t.panel.style.getPropertyValue('transform'), 'translateX(-140px)');
		assert.equal(t.panel.style.getPropertyPriority('transform'), 'important', 'beats the open-state rule');
		assert.equal(t.panel.style.getPropertyValue('transition'), 'none');
		assert.ok(Number(t.overlay.style.opacity) < 1 && Number(t.overlay.style.opacity) > 0, 'overlay fades with the drag');
		t.end();
		assert.equal(t.isOpen(), false, 'closed');
		assert.equal(t.closedCount(), 1);
		assert.equal(t.panel.style.getPropertyValue('transform'), '', 'inline position handed back to the stylesheet');
		assert.equal(t.panel.style.getPropertyValue('transition'), '');
		assert.equal(t.overlay.style.opacity, '');
	});

	test(`${src}: a short, slow drag springs back and the panel stays open`, () => {
		const t = boot(src);
		t.open();
		t.start(300, 300);
		t.move(290, 300);
		t.clock.t += 600;
		t.move(250, 300);            // 40px of 400: under 30%
		t.end();
		assert.equal(t.isOpen(), true);
		assert.equal(t.closedCount(), 0);
		assert.equal(t.panel.style.getPropertyValue('transform'), '');
		assert.equal(t.overlay.style.opacity, '');
	});

	test(`${src}: a quick flick closes from a short drag`, () => {
		const t = boot(src);
		t.open();
		t.start(300, 300);
		t.move(290, 300);
		t.clock.t += 50;
		t.move(240, 300);            // 50px in 50ms
		t.end();
		assert.equal(t.isOpen(), false);
	});

	test(`${src}: a gesture that is cancelled (system gesture) springs back`, () => {
		const t = boot(src);
		t.open();
		t.start(300, 300);
		t.move(290, 300);
		t.move(100, 300);
		t.cancel();
		assert.equal(t.isOpen(), true);
		assert.equal(t.panel.style.getPropertyValue('transform'), '');
	});

	test(`${src}: the wrong way, or mostly sideways, is left to the page`, () => {
		const t = boot(src);
		t.open();
		t.start(100, 300);
		let e = t.move(130, 300);    // toward the inside of a left panel
		assert.equal(e.defaultPrevented, false);
		t.move(10, 300);             // too late: this gesture was already given up
		t.end();
		assert.equal(t.isOpen(), true);
		assert.equal(t.panel.style.getPropertyValue('transform'), '');

		t.start(300, 300);
		e = t.move(290, 340);        // 10px left but 40px down: scrolling
		assert.equal(e.defaultPrevented, false);
		t.move(100, 340);
		t.end();
		assert.equal(t.isOpen(), true);
	});

	test(`${src}: two fingers (pinch) never close it`, () => {
		const t = boot(src);
		t.open();
		t.start(300, 300);
		t.move(290, 300);
		t.move(100, 300);
		t.two();
		t.end();
		assert.equal(t.isOpen(), true);
	});

	for (const [pos, from, to, size] of [
		['left', [300, 300], (d) => [300 - d, 300], 'x'],
		['right', [100, 300], (d) => [100 + d, 300], 'x'],
		['top', [200, 400], (d) => [200, 400 - d], 'y'],
		['bottom', [200, 100], (d) => [200, 100 + d], 'y'],
	]) {
		test(`${src}: a ${pos} panel closes when swiped back toward ${pos}`, () => {
			const t = boot(src, { pos });
			t.open();
			t.start(...from);
			t.move(...to(10));
			t.move(...to(300));
			t.end();
			assert.equal(t.isOpen(), false, size);
			const t2 = boot(src, { pos });
			t2.open();
			t2.start(...from);
			t2.move(...to(-10));     // the opposite way
			t2.move(...to(-300));
			t2.end();
			assert.equal(t2.isOpen(), true, 'opposite direction does nothing');
		});
	}

	test(`${src}: content that can still scroll that way keeps the gesture`, () => {
		const t = boot(src, { pos: 'bottom', content: '<div id="inner">long</div>' });
		const area = t.doc.querySelector('.imagint-oc__content');
		Object.defineProperty(area, 'clientHeight', { value: 200 });
		Object.defineProperty(area, 'scrollHeight', { value: 800 });
		let top = 120;
		Object.defineProperty(area, 'scrollTop', { get: () => top });
		t.open();
		const inner = t.doc.getElementById('inner');
		t.start(200, 100, inner);
		let e = t.move(200, 110, inner);  // swiping down while the list is scrolled down: it scrolls back up
		assert.equal(e.defaultPrevented, false);
		t.move(200, 400, inner);
		t.end(inner);
		assert.equal(t.isOpen(), true);

		top = 0;                          // at the top now: nothing left to scroll, so it closes the panel
		t.start(200, 100, inner);
		t.move(200, 110, inner);
		t.move(200, 400, inner);
		t.end(inner);
		assert.equal(t.isOpen(), false);
	});

	test(`${src}: a top panel scrolled to its end closes, mid-list it scrolls`, () => {
		const t = boot(src, { pos: 'top', content: '<div id="inner">long</div>' });
		const area = t.doc.querySelector('.imagint-oc__content');
		Object.defineProperty(area, 'clientHeight', { value: 200 });
		Object.defineProperty(area, 'scrollHeight', { value: 800 });
		let top = 100;                    // more below: swiping up scrolls the list
		Object.defineProperty(area, 'scrollTop', { get: () => top });
		t.open();
		const inner = t.doc.getElementById('inner');
		t.start(200, 400, inner);
		assert.equal(t.move(200, 390, inner).defaultPrevented, false);
		t.end(inner);
		assert.equal(t.isOpen(), true);
		top = 600;                        // at the bottom: swiping up has nothing left to scroll
		t.start(200, 400, inner);
		t.move(200, 390, inner);
		t.move(200, 100, inner);
		t.end(inner);
		assert.equal(t.isOpen(), false);
	});

	test(`${src}: carousels, range sliders and data-imagint-no-swipe keep their own swipe`, () => {
		const html = '<div class="swiper"><span id="slide">s</span></div><input id="r" type="range"><div data-imagint-no-swipe><span id="opt">o</span></div><span id="plain">p</span>';
		for (const id of ['slide', 'r', 'opt']) {
			const t = boot(src, { content: html });
			t.open();
			const el = t.doc.getElementById(id);
			t.start(300, 300, el);
			const e = t.move(290, 300, el);
			t.move(100, 300, el);
			t.end(el);
			assert.equal(e.defaultPrevented, false, id);
			assert.equal(t.isOpen(), true, id);
		}
		const ok = boot(src, { content: html });
		ok.open();
		const plain = ok.doc.getElementById('plain');
		ok.start(300, 300, plain);
		ok.move(290, 300, plain);
		ok.move(100, 300, plain);
		ok.end(plain);
		assert.equal(ok.isOpen(), false, 'ordinary content still closes it');
	});

	test(`${src}: a carousel only matters for side panels (a vertical swipe on it still closes a bottom panel)`, () => {
		const t = boot(src, { pos: 'bottom', content: '<div class="swiper"><span id="slide">s</span></div>' });
		t.open();
		const el = t.doc.getElementById('slide');
		t.start(200, 100, el);
		t.move(200, 110, el);
		t.move(200, 400, el);
		t.end(el);
		assert.equal(t.isOpen(), false);
	});

	test(`${src}: switched off in the widget, or not a touch screen: nothing happens`, () => {
		for (const opts of [{ swipe: 'no' }, { touch: false }]) {
			const t = boot(src, opts);
			t.open();
			t.start(300, 300);
			const e = t.move(290, 300);
			t.move(100, 300);
			t.end();
			assert.equal(e.defaultPrevented, false);
			assert.equal(t.isOpen(), true);
			assert.equal(t.panel.style.getPropertyValue('transform'), '');
		}
	});

	test(`${src}: a fading panel stays where the finger left it while it fades, and opens clean again`, async () => {
		const t = boot(src, { anim: 'fade' });
		t.open();
		t.start(300, 300);
		t.move(290, 300);
		t.move(100, 300);
		t.end();
		assert.equal(t.isOpen(), false);
		assert.match(t.panel.style.getPropertyValue('transform'), /translateX\(-190px\)/, 'kept while fading out');
		await wait(450);
		assert.equal(t.panel.style.getPropertyValue('transform'), '', 'put back once hidden');

		// Closed again the same way, but opened before the clean-up ran: it must not open offset.
		t.start(300, 300);
		t.open();
		t.start(300, 300);
		t.move(290, 300);
		t.move(100, 300);
		t.end();
		t.open();
		assert.equal(t.panel.style.getPropertyValue('transform'), '');
		assert.equal(t.isOpen(), true);
	});

	test(`${src}: swiping closes it the same way as the close button (focus goes back to the button that opened it)`, async () => {
		const t = boot(src);
		const trigger = t.doc.querySelector('.imagint-oc__trigger');
		trigger.focus();
		trigger.click();
		await wait(80);
		t.start(300, 300);
		t.move(290, 300);
		t.move(100, 300);
		t.end();
		assert.equal(t.isOpen(), false);
		assert.equal(t.doc.activeElement, trigger);
		assert.equal(trigger.getAttribute('aria-expanded'), 'false');
		assert.equal(t.doc.documentElement.classList.contains('imagint-oc-lock'), false, 'page scroll unlocked');
	});
}
