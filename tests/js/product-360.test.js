'use strict';

/**
 * Product 360 View (page script): loading the pictures, turning by drag and by keys, the drag
 * direction, a half-loaded spin, autoplay and the Play button, reduced motion, and the "load on touch"
 * option. Runs the source and the minified build with a fake clock and a fake Image.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');
const { clock } = require('./fake-clock');

const SOURCES = ['assets/product-360/product-360.js', 'assets/product-360/product-360.min.js'];

const urls = (n) => Array.from({ length: n }, (_, i) => `https://shop.test/f${i}.jpg`);

/**
 * @param {object} o frames, attrs (data attributes), reduce (prefers-reduced-motion), failing (picture
 *                   numbers that fail to load), hint, play (include the button)
 */
function boot(src, { frames = urls(12), attrs = {}, reduce = false, failing = [], hint = true, play = true } = {}) {
	const attr = Object.assign({ 'data-autoplay': '0', 'data-speed': '10', 'data-reverse': '0', 'data-preload': 'visible' }, attrs);
	const attrText = Object.entries(attr).map(([k, v]) => `${k}="${v}"`).join(' ');
	const html = `<div class="imagint-360" data-frames='${JSON.stringify(frames)}' ${attrText} tabindex="0">
		<img class="imagint-360__img" src="${frames[0] || ''}" srcset="x 1x" sizes="100vw">
		<span class="imagint-360__progress"><i></i></span>
		${hint ? '<span class="imagint-360__hint">Drag to turn</span>' : ''}
		${play ? '<button type="button" class="imagint-360__play" aria-pressed="false" aria-label="Play" data-label-play="Play" data-label-pause="Pause"></button>' : ''}</div>`;
	const dom = new JSDOM('<html><body>' + html + '</body></html>', { url: 'https://shop.test/', runScripts: 'outside-only' });
	const win = dom.window;
	const ck = clock(win);
	win.matchMedia = () => ({ matches: reduce });

	const requested = [];
	win.Image = class {
		set src(v) {
			this._src = v;
			requested.push(v);
			win.setTimeout(() => {
				const n = parseInt(/f(\d+)\.jpg/.exec(v)[1], 10);
				this.complete = true;
				this.naturalWidth = failing.includes(n) ? 0 : 10;
				this.onload();
			}, 0);
		}
		get src() {
			return this._src;
		}
	};
	win.eval(read(src));

	const box = win.document.querySelector('.imagint-360');
	Object.defineProperty(box, 'clientWidth', { value: 360 });
	const img = box.querySelector('.imagint-360__img');
	const ev = (type, x, extra = {}) => box.dispatchEvent(new win.MouseEvent(type, Object.assign({ clientX: x, bubbles: true }, extra)));
	return {
		win, box, img, ck, requested,
		current: () => parseInt(/f(\d+)\.jpg/.exec(img.getAttribute('src'))[1], 10),
		down: (x) => ev('pointerdown', x),
		move: (x) => ev('pointermove', x),
		up: (x) => ev('pointerup', x),
		key: (k) => box.dispatchEvent(new win.KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true })),
		play: box.querySelector('.imagint-360__play'),
	};
}

for (const src of SOURCES) {
	test(`${src}: pictures load when the box is in view and the bar shows the progress`, () => {
		const t = boot(src);
		assert.ok(t.box.classList.contains('is-loading'));
		assert.equal(t.requested.length, 12);
		t.ck.tick(1);
		assert.ok(t.box.classList.contains('is-ready'));
		assert.equal(t.box.classList.contains('is-loading'), false);
		assert.equal(t.box.querySelector('.imagint-360__progress i').style.transform, 'scaleX(1)');
	});

	test(`${src}: dragging sideways turns it, a full width drag is a full turn`, () => {
		const t = boot(src);
		t.ck.tick(1);
		assert.equal(t.current(), 0);
		t.down(100);
		t.move(130); // 30 px of 360 across 12 pictures is one picture.
		assert.equal(t.current(), 11, 'dragging right shows the previous picture');
		t.move(40);
		assert.equal(t.current(), 2, 'back across to the left side');
		t.move(100 + 360);
		assert.equal(t.current(), 0, 'one full width is a full turn');
		t.up(460);
	});

	test(`${src}: moving the pointer without pressing does nothing`, () => {
		const t = boot(src);
		t.ck.tick(1);
		t.move(300);
		assert.equal(t.current(), 0);
	});

	test(`${src}: the drag direction can be reversed`, () => {
		const t = boot(src, { attrs: { 'data-reverse': '1' } });
		t.ck.tick(1);
		t.down(100);
		t.move(130);
		assert.equal(t.current(), 1);
	});

	test(`${src}: the arrow keys turn it one picture at a time`, () => {
		const t = boot(src);
		t.ck.tick(1);
		t.key('ArrowRight');
		t.key('ArrowRight');
		assert.equal(t.current(), 2);
		t.key('ArrowLeft');
		assert.equal(t.current(), 1);
		t.key('ArrowLeft');
		t.key('ArrowLeft');
		assert.equal(t.current(), 11, 'it goes round');
		t.key('Enter');
		assert.equal(t.current(), 11, 'other keys do nothing');
	});

	test(`${src}: a half-loaded spin still turns, using the nearest picture that is there`, () => {
		const t = boot(src, { failing: [1, 2, 3] });
		t.ck.tick(1);
		t.key('ArrowRight'); // picture 1 failed: show the nearest loaded one.
		assert.ok([0, 4].includes(t.current()), 'a loaded picture is shown, not a broken one: ' + t.current());
		t.key('ArrowRight');
		t.key('ArrowRight');
		t.key('ArrowRight'); // picture 4 loaded.
		assert.equal(t.current(), 4);
	});

	test(`${src}: the first touch removes the hint and the picture's srcset`, () => {
		const t = boot(src);
		t.ck.tick(1);
		assert.ok(t.box.querySelector('.imagint-360__hint'));
		t.down(10);
		assert.equal(t.box.querySelector('.imagint-360__hint'), null);
		assert.ok(t.box.classList.contains('is-touched'));
		t.move(40);
		assert.equal(t.img.hasAttribute('srcset'), false, 'a stale srcset must not override the frame');
		assert.equal(t.img.hasAttribute('sizes'), false);
	});

	test(`${src}: autoplay turns it by itself once loaded, at the set speed`, () => {
		const t = boot(src, { attrs: { 'data-autoplay': '1', 'data-speed': '10' } });
		t.ck.tick(1);
		assert.equal(t.current(), 0);
		t.ck.tick(100);
		assert.equal(t.current(), 1);
		t.ck.tick(1000);
		assert.equal(t.current(), 11, '10 more pictures in a second');
		assert.equal(t.play.getAttribute('aria-pressed'), 'true');
		assert.equal(t.play.getAttribute('aria-label'), 'Pause');
	});

	test(`${src}: touching it stops autoplay for good`, () => {
		const t = boot(src, { attrs: { 'data-autoplay': '1' } });
		t.ck.tick(150);
		t.down(100);
		const at = t.current();
		t.ck.tick(2000);
		assert.equal(t.current(), at);
		assert.equal(t.play.getAttribute('aria-pressed'), 'false');
	});

	test(`${src}: visitors who ask for less motion get no autoplay`, () => {
		const t = boot(src, { attrs: { 'data-autoplay': '1' }, reduce: true });
		t.ck.tick(2000);
		assert.equal(t.current(), 0);
	});

	test(`${src}: the Play button starts and pauses`, () => {
		const t = boot(src);
		t.ck.tick(1);
		t.play.click();
		t.ck.tick(300);
		assert.equal(t.current(), 3);
		assert.equal(t.play.getAttribute('aria-label'), 'Pause');

		t.play.click();
		t.ck.tick(1000);
		assert.equal(t.current(), 3, 'paused');
		assert.equal(t.play.getAttribute('aria-label'), 'Play');
		assert.equal(t.play.getAttribute('aria-pressed'), 'false');
	});

	test(`${src}: pressing Play does not start a drag`, () => {
		const t = boot(src);
		t.ck.tick(1);
		t.play.dispatchEvent(new t.win.MouseEvent('pointerdown', { clientX: 10, bubbles: true }));
		assert.equal(t.box.classList.contains('is-dragging'), false);
	});

	test(`${src}: "load on touch" waits for the first touch`, () => {
		const t = boot(src, { attrs: { 'data-preload': 'click' } });
		t.ck.tick(50);
		assert.equal(t.requested.length, 0, 'nothing loaded yet');
		t.down(100);
		assert.equal(t.requested.length, 12);
	});

	test(`${src}: fewer than 3 pictures, or broken data, does nothing`, () => {
		const few = boot(src, { frames: urls(2) });
		assert.equal(few.requested.length, 0);

		const dom = new JSDOM('<html><body><div class="imagint-360" data-frames="{not json"></div></body></html>', { runScripts: 'outside-only' });
		dom.window.matchMedia = () => ({ matches: false });
		assert.doesNotThrow(() => dom.window.eval(read(src)));
	});

	test(`${src}: a box is set up only once`, () => {
		const t = boot(src);
		t.win.eval(read(src));
		assert.equal(t.requested.length, 12, 'the second run did not start another load');
	});
}
