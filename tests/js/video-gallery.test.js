'use strict';

/**
 * Video Gallery & Popup: registration, safety of what the widget prints, and the browser script
 * (opens a pop-up player on click, only builds known player addresses, steps through the videos
 * that are on show, filters, closes and stops the video, keyboard and focus). Source and minified build.
 */
const { test, after } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const { ROOT, read } = require('./helpers');

const SOURCES = ['assets/video-gallery/video-gallery.js', 'assets/video-gallery/video-gallery.min.js'];
const YT = 'https://www.youtube-nocookie.com/embed/aaaaaaaaaaa?autoplay=1';
const VM = 'https://player.vimeo.com/video/123456789?autoplay=1';

test('Video Gallery is registered with its own name, assets, help box and minified builds', () => {
	const php = read('widgets/video-gallery-widget.php');
	const loader = read('includes/class-assets-loader.php');
	assert.match(php, /class Elementor_Video_Gallery_Widget extends Imagint_Base_Widget/);
	assert.match(php, /return 'imagint_video_gallery';/);
	assert.match(php, /return array\( 'video-gallery-script' \);/);
	assert.match(php, /return array\( 'video-gallery-style' \);/);
	assert.match(loader, /'video-gallery-script'\s*=>\s*array\(\s*'src'\s*=>\s*'assets\/video-gallery\/video-gallery\.js'/);
	assert.match(loader, /'video-gallery-style'\s*=>\s*array\(\s*'src'\s*=>\s*'assets\/video-gallery\/video-gallery\.css'/);
	for (const f of ['video-gallery.js', 'video-gallery.min.js', 'video-gallery.css', 'video-gallery.min.css']) {
		assert.ok(fs.existsSync(path.join(ROOT, 'assets/video-gallery', f)), f);
	}
	assert.match(read('includes/class-admin-menu.php'), /'video-gallery-widget'\s*=>\s*array\(/);
	assert.match(read('includes/class-widget-help.php'), /'video-gallery-widget'\s*=>\s*array\(/);
});

test('Video Gallery prints only safe, escaped things and loads nothing from YouTube or Vimeo until a click', () => {
	const php = read('widgets/video-gallery-widget.php');
	// Player addresses come from the Video Player's own link parsing, never from raw text.
	assert.match(php, /Elementor_Video_Player_Widget::youtube_id\(/);
	assert.match(php, /Elementor_Video_Player_Widget::vimeo_parts\(/);
	assert.match(php, /Elementor_Video_Player_Widget::embed_url\(/);
	assert.match(php, /esc_url_raw\( \$item\['hosted_file'\]\['url'\], array\( 'http', 'https' \) \)/);
	assert.match(php, /esc_attr\( wp_json_encode\( \$data \) \)/);
	assert.match(php, /esc_html\( \$item\['title'\] \)/);
	assert.match(php, /safe_color\(/);
	// The page holds no iframe or video: the player is made in the pop-up.
	assert.doesNotMatch(php, /<iframe|<video/);
	// Buttons, with an accessible name.
	assert.match(php, /<button type="button" class="imagint-vg__item"/);
	assert.match(php, /Play video: %s/);
	const css = read('assets/video-gallery/video-gallery.css');
	assert.match(css, /prefers-reduced-motion: reduce/);
	assert.match(css, /:focus-visible/);
});

const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const windows = [];
after(() => windows.forEach((w) => w.close()));

function card(src, title, type = 'iframe', cat = '') {
	return `<div class="imagint-vg__cell"${cat ? ` data-cat="${cat}"` : ''}><button type="button" class="imagint-vg__item" data-vg-type="${type}" data-vg-src="${src}" data-vg-title="${title}"><span class="imagint-vg__thumb"><img alt="" src="data:," data-fallback="data:,2"></span></button></div>`;
}

function boot(src, { items, opts = {}, mode = 'gallery', filter = '' } = {}) {
	const o = JSON.stringify({ autoplay: true, ratio: '16 / 9', width: 1000, nav: true, caption: true, backdropClose: true, backdrop: 'rgba(0,0,0,.9)', accent: '#fff', ...opts }).replace(/"/g, '&quot;');
	const body = mode === 'button'
		? `<button type="button" class="imagint-vg__btn" data-vg-open>Watch</button><span hidden>${items.map((i) => `<span class="imagint-vg__item" data-vg-type="${i.type || 'iframe'}" data-vg-src="${i.src}" data-vg-title="${i.title}"></span>`).join('')}</span>`
		: `${filter}<div class="imagint-vg__grid">${items.map((i) => card(i.src, i.title, i.type || 'iframe', i.cat || '')).join('')}</div>`;
	const dom = new JSDOM(`<!doctype html><html><body><div id="w"><div class="imagint-vg" data-vg="${o}">${body}</div></div></body></html>`, {
		url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true,
	});
	const win = dom.window;
	windows.push(win);
	let ready = null;
	win.elementorFrontend = { hooks: { addAction: (name, cb) => { if (/imagint_video_gallery/.test(name)) ready = cb; } } };
	win.jQuery = () => ({ on() {} });
	win.eval(read(src));
	ready([win.document.getElementById('w')]);
	return win;
}

const q = (win, s) => win.document.querySelector(s);
const click = (el) => el.dispatchEvent(new el.ownerDocument.defaultView.MouseEvent('click', { bubbles: true, cancelable: true }));
const key = (win, k, extra = {}) => win.document.dispatchEvent(new win.KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true, ...extra }));

const THREE = [
	{ src: YT, title: 'One', cat: 'a' },
	{ src: VM, title: 'Two', cat: 'b' },
	{ src: 'https://cdn.example.test/three.mp4', title: 'Three', type: 'file', cat: 'a' },
];

for (const src of SOURCES) {
	test(`${src}: nothing is built until a click, then the pop-up opens with the right player and title`, () => {
		const win = boot(src, { items: THREE });
		assert.equal(q(win, '.imagint-vgp'), null, 'no pop-up and no iframe before a click');
		assert.equal(q(win, 'iframe'), null);
		click(q(win, '.imagint-vg__cell:nth-child(2) .imagint-vg__item'));
		const pop = q(win, '.imagint-vgp');
		assert.ok(pop && !pop.hidden);
		const frame = q(win, '.imagint-vgp iframe');
		assert.equal(frame.getAttribute('src'), VM);
		assert.equal(frame.getAttribute('referrerpolicy'), 'strict-origin-when-cross-origin');
		assert.match(frame.getAttribute('allow'), /autoplay/);
		assert.equal(q(win, '.imagint-vgp__caption').textContent, 'Two');
		assert.equal(q(win, '.imagint-vgp__count').textContent, '2 / 3');
		assert.equal(q(win, '.imagint-vgp__dialog').getAttribute('role'), 'dialog');
		assert.equal(q(win, '.imagint-vgp__dialog').getAttribute('aria-modal'), 'true');
		assert.ok(win.document.documentElement.classList.contains('imagint-vgp-lock'));
		assert.equal(win.document.activeElement, q(win, '.imagint-vgp__dialog'), 'focus moves into the dialog');
	});

	test(`${src}: only YouTube and Vimeo player addresses become an iframe`, () => {
		const win = boot(src, { items: [{ src: 'https://evil.example/embed/x', title: 'Bad' }, { src: 'javascript:alert(1)', title: 'Worse', type: 'file' }] });
		click(q(win, '.imagint-vg__cell:nth-child(1) .imagint-vg__item'));
		assert.equal(q(win, '.imagint-vgp iframe'), null);
		assert.equal(q(win, '.imagint-vgp video'), null);
		click(q(win, '.imagint-vgp__close'));
		click(q(win, '.imagint-vg__cell:nth-child(2) .imagint-vg__item'));
		assert.equal(q(win, '.imagint-vgp video'), null, 'a javascript: address is not played');
	});

	test(`${src}: a video file plays in a <video> with the chosen autoplay and sound`, () => {
		const win = boot(src, { items: [THREE[2]], opts: { autoplay: false, muted: true } });
		click(q(win, '.imagint-vg__item'));
		const v = q(win, '.imagint-vgp video');
		assert.equal(v.getAttribute('src'), 'https://cdn.example.test/three.mp4');
		assert.equal(v.hasAttribute('autoplay'), false);
		assert.equal(v.muted, true);
		assert.equal(v.hasAttribute('controls'), true);
	});

	test(`${src}: previous and next wrap around, by button and by arrow key`, () => {
		const win = boot(src, { items: THREE });
		click(q(win, '.imagint-vg__item'));
		click(q(win, '.imagint-vgp__prev'));
		assert.equal(q(win, '.imagint-vgp__caption').textContent, 'Three');
		click(q(win, '.imagint-vgp__next'));
		assert.equal(q(win, '.imagint-vgp__caption').textContent, 'One');
		key(win, 'ArrowRight');
		assert.equal(q(win, '.imagint-vgp__caption').textContent, 'Two');
		key(win, 'ArrowLeft');
		assert.equal(q(win, '.imagint-vgp__caption').textContent, 'One');
		assert.equal(q(win, '.imagint-vgp iframe').getAttribute('src'), YT, 'only one player at a time');
		assert.equal(win.document.querySelectorAll('.imagint-vgp iframe, .imagint-vgp video').length, 1);
	});

	test(`${src}: one video has no previous / next, and the nav can be switched off`, () => {
		const one = boot(src, { items: [THREE[0]] });
		click(q(one, '.imagint-vg__item'));
		assert.equal(q(one, '.imagint-vgp__prev').hidden, true);
		assert.equal(q(one, '.imagint-vgp__next').hidden, true);
		const off = boot(src, { items: THREE, opts: { nav: false } });
		click(q(off, '.imagint-vg__item'));
		assert.equal(q(off, '.imagint-vgp__next').hidden, true);
		key(off, 'ArrowRight');
		assert.equal(q(off, '.imagint-vgp__caption').textContent, 'One');
	});

	test(`${src}: closing (button, Escape, backdrop) removes the player and gives focus back`, () => {
		for (const how of ['button', 'escape', 'backdrop']) {
			const win = boot(src, { items: THREE });
			const opener = q(win, '.imagint-vg__item');
			opener.focus();
			click(opener);
			assert.ok(q(win, '.imagint-vgp iframe'));
			if (how === 'button') click(q(win, '.imagint-vgp__close'));
			if (how === 'escape') key(win, 'Escape');
			if (how === 'backdrop') click(q(win, '.imagint-vgp__backdrop'));
			assert.equal(q(win, '.imagint-vgp').hidden, true, how);
			assert.equal(q(win, '.imagint-vgp iframe'), null, `${how}: the player is gone, so the sound stops`);
			assert.ok(!win.document.documentElement.classList.contains('imagint-vgp-lock'), how);
			assert.equal(win.document.activeElement, opener, `${how}: focus returns`);
		}
	});

	test(`${src}: the backdrop can be set not to close it`, () => {
		const win = boot(src, { items: THREE, opts: { backdropClose: false } });
		click(q(win, '.imagint-vg__item'));
		click(q(win, '.imagint-vgp__backdrop'));
		assert.equal(q(win, '.imagint-vgp').hidden, false);
		key(win, 'Escape');
		assert.equal(q(win, '.imagint-vgp').hidden, true, 'Escape always works');
	});

	test(`${src}: Tab stays inside the dialog`, () => {
		const win = boot(src, { items: THREE });
		click(q(win, '.imagint-vg__item'));
		const f = Array.from(win.document.querySelectorAll('.imagint-vgp__dialog button, .imagint-vgp__dialog iframe')).filter((n) => !n.hidden);
		const last = f[f.length - 1];
		last.focus();
		const ev = new win.KeyboardEvent('keydown', { key: 'Tab', bubbles: true, cancelable: true });
		win.document.dispatchEvent(ev);
		assert.equal(ev.defaultPrevented, true);
		assert.equal(win.document.activeElement, f[0]);
	});

	test(`${src}: the filter hides cards, and the pop-up only steps through the cards on show`, () => {
		const chips = '<div class="imagint-vg__filter"><button type="button" class="imagint-vg__chip" data-filter="*" aria-pressed="true">All</button><button type="button" class="imagint-vg__chip" data-filter="a" aria-pressed="false">A</button></div>';
		const win = boot(src, { items: THREE, filter: chips });
		click(q(win, '[data-filter="a"]'));
		assert.equal(q(win, '[data-filter="a"]').getAttribute('aria-pressed'), 'true');
		assert.equal(q(win, '[data-filter="*"]').getAttribute('aria-pressed'), 'false');
		const cells = win.document.querySelectorAll('.imagint-vg__cell');
		assert.deepEqual(Array.from(cells).map((c) => c.hidden), [false, true, false]);
		click(q(win, '.imagint-vg__cell:nth-child(3) .imagint-vg__item'));
		assert.equal(q(win, '.imagint-vgp__count').textContent, '2 / 2', 'two on show');
		click(q(win, '.imagint-vgp__next'));
		assert.equal(q(win, '.imagint-vgp__caption').textContent, 'One', 'skips the hidden one');
		click(q(win, '.imagint-vgp__close'));
		click(q(win, '[data-filter="*"]'));
		assert.deepEqual(Array.from(win.document.querySelectorAll('.imagint-vg__cell')).map((c) => c.hidden), [false, false, false]);
	});

	test(`${src}: button mode opens the first video and steps through all of them`, () => {
		const win = boot(src, { items: THREE, mode: 'button' });
		click(q(win, '[data-vg-open]'));
		assert.equal(q(win, '.imagint-vgp__caption').textContent, 'One');
		assert.equal(q(win, '.imagint-vgp__count').textContent, '1 / 3');
	});

	test(`${src}: a missing big YouTube picture falls back to the smaller one, once`, () => {
		const win = boot(src, { items: [THREE[0]] });
		const img = q(win, '.imagint-vg__item img');
		img.dispatchEvent(new win.Event('error'));
		assert.equal(img.getAttribute('src'), 'data:,2');
		assert.equal(img.hasAttribute('data-fallback'), false);
	});

	test(`${src}: titles are shown as text, never as HTML`, () => {
		const win = boot(src, { items: [{ src: YT, title: '<img src=x onerror=window.pwned=1>' }] });
		click(q(win, '.imagint-vg__item'));
		assert.equal(q(win, '.imagint-vgp__caption').textContent, '<img src=x onerror=window.pwned=1>');
		assert.equal(q(win, '.imagint-vgp img'), null);
	});

	test(`${src}: pop-up size, shape and colours come from the widget settings`, () => {
		const win = boot(src, { items: THREE, opts: { ratio: '9 / 16', width: 600, backdrop: 'rgba(1,2,3,.5)', accent: '#ff0' } });
		click(q(win, '.imagint-vg__item'));
		const r = q(win, '.imagint-vgp');
		assert.equal(r.style.getPropertyValue('--vgp-ratio'), '9 / 16');
		assert.equal(r.style.getPropertyValue('--vgp-width'), '600px');
		assert.equal(r.style.getPropertyValue('--vgp-backdrop'), 'rgba(1,2,3,.5)');
		assert.equal(r.style.getPropertyValue('--vgp-accent'), '#ff0');
		assert.ok(Math.abs(parseFloat(r.style.getPropertyValue('--vgp-num')) - 0.5625) < 0.001);
	});
}
