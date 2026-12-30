'use strict';

/**
 * Video: chapters (clickable timestamps) and the corner mini player.
 *
 * jsdom has no IntersectionObserver, so each test installs a small stand-in and calls its
 * callback by hand. Everything runs on the readable source and on the minified build.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/video-player/video-player.js', 'assets/video-player/video-player.min.js'];
const click = (win, el) => el.dispatchEvent(new win.MouseEvent('click', { bubbles: true, cancelable: true }));

const CHAPTERS = `
<ul class="ivd-chapters" aria-label="Chapters">
  <li><button type="button" class="ivd-chapter" data-time="83"><span class="ivd-chapter-time">1:23</span><span class="ivd-chapter-title">Pricing</span></button></li>
  <li><button type="button" class="ivd-chapter" data-time="200"><span class="ivd-chapter-time">3:20</span><span class="ivd-chapter-title">Setup</span></button></li>
</ul>`;

const EMBED = (url, attrs = '', mode = 'inline') => `
<div class="ivd-wrap" data-mode="${mode}" data-kind="embed" data-title="Demo" data-controls="true" data-embed="${url}" ${attrs}>
  <div class="ivd-frame"><img class="ivd-poster" alt=""><span class="ivd-shade"></span><button type="button" class="ivd-play">Play</button></div>
</div>${CHAPTERS}`;

const FILE = (attrs = '') => `
<div class="ivd-wrap" data-mode="inline" data-kind="file" data-title="Clip" data-controls="true" ${attrs}>
  <div class="ivd-frame"><video class="ivd-video" playsinline preload="none" poster="p.jpg"><source src="https://example.test/v.mp4" type="video/mp4"></video><span class="ivd-shade"></span><button type="button" class="ivd-play">Play</button></div>
</div>${CHAPTERS}`;

function boot(src, html, opts = {}) {
	const dom = new JSDOM(`<body>${html}</body>`, { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	win.HTMLMediaElement.prototype.play = function () { this.__played = true; return Promise.resolve(); };
	win.HTMLMediaElement.prototype.pause = function () { this.__paused = true; };
	const io = { made: 0, cb: null, observed: [] };
	if (opts.io !== false) {
		win.IntersectionObserver = function (cb) {
			io.made += 1;
			io.cb = cb;
			this.observe = (el) => io.observed.push(el);
			this.disconnect = () => {};
		};
	}
	win.matchMedia = () => ({ matches: !!opts.phone });
	win.eval(read(src));
	return { win, io, doc: win.document };
}

const scrolledPast = (io) => io.cb([{ isIntersecting: false, boundingClientRect: { top: -400 } }]);
const backInView = (io) => io.cb([{ isIntersecting: true, boundingClientRect: { top: 80 } }]);

test('Video: chapter and mini player markup, controls and parsing live in the widget', () => {
	const php = read('widgets/video-player-widget.php');
	for (const key of ['chapters', 'chapter_time', 'chapter_title', 'mini_player', 'mini_position', 'mini_width', 'mini_offset', 'mini_phones']) {
		assert.match(php, new RegExp(`'${key}'`), `control ${key}`);
	}
	assert.match(php, /class="ivd-chapters"/);
	assert.match(php, /data-time="/);
	assert.match(php, /'data-mini'\s+=> 'yes'/);
	// the mini player is only offered for the in-page player
	assert.match(php, /'section_mini'[\s\S]*?'condition' => array\( 'play_mode' => 'inline' \)/);
});

for (const src of SOURCES) {
	const tag = src.endsWith('.min.js') ? 'min' : 'source';

	test(`chapters (${tag}): a click starts YouTube at that second and marks the chapter`, () => {
		const { win, doc } = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1&end=500'));
		const [a, b] = doc.querySelectorAll('.ivd-chapter');
		click(win, a);
		let frames = doc.querySelectorAll('.ivd-frame iframe');
		assert.equal(frames.length, 1);
		assert.match(frames[0].src, /start=83/);
		assert.match(frames[0].src, /end=500/);
		assert.ok(doc.querySelector('.ivd-wrap').classList.contains('is-playing'));
		assert.ok(a.classList.contains('is-active'));
		assert.equal(a.getAttribute('aria-current'), 'true');

		click(win, b); // another chapter replaces the player, never stacks a second one
		frames = doc.querySelectorAll('.ivd-frame iframe');
		assert.equal(frames.length, 1);
		assert.match(frames[0].src, /start=200/);
		assert.ok(b.classList.contains('is-active') && !a.classList.contains('is-active'));
		assert.equal(a.hasAttribute('aria-current'), false);
		// the keyboard focus stays on the chapter list
		assert.notEqual(doc.activeElement, frames[0]);
	});

	test(`chapters (${tag}): a chapter after the stop time drops the stop time`, () => {
		const { win, doc } = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1&end=100'));
		click(win, doc.querySelectorAll('.ivd-chapter')[1]);
		const f = doc.querySelector('.ivd-frame iframe');
		assert.match(f.src, /start=200/);
		assert.doesNotMatch(f.src, /end=/);
	});

	test(`chapters (${tag}): Vimeo starts through #t=`, () => {
		const { win, doc } = boot(src, EMBED('https://player.vimeo.com/video/123456789?autoplay=1&dnt=1'));
		click(win, doc.querySelector('.ivd-chapter'));
		assert.match(doc.querySelector('.ivd-frame iframe').src, /^https:\/\/player\.vimeo\.com\/video\/123456789\?.*#t=83s$/);
	});

	test(`chapters (${tag}): the play button still starts from the beginning`, () => {
		const { win, doc } = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1'));
		click(win, doc.querySelector('.ivd-play'));
		const f = doc.querySelector('.ivd-frame iframe');
		assert.doesNotMatch(f.src, /start=/);
		assert.equal(doc.activeElement, f);
	});

	test(`chapters (${tag}): a video file jumps to the second once it has loaded and follows the time`, () => {
		const { win, doc } = boot(src, FILE());
		const video = doc.querySelector('.ivd-video');
		const [a, b] = doc.querySelectorAll('.ivd-chapter');
		click(win, a);
		assert.ok(video.__played, 'play() called');
		assert.ok(doc.querySelector('.ivd-wrap').classList.contains('is-playing'));
		video.dispatchEvent(new win.Event('loadedmetadata'));
		assert.equal(video.currentTime, 83);

		video.currentTime = 210;
		video.dispatchEvent(new win.Event('timeupdate'));
		assert.ok(b.classList.contains('is-active') && !a.classList.contains('is-active'));
	});

	test(`chapters (${tag}): in a lightbox a chapter opens the pop-up at that second`, () => {
		const { win, doc } = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1', '', 'lightbox'));
		const chapter = doc.querySelectorAll('.ivd-chapter')[1];
		click(win, chapter);
		const f = doc.querySelector('.ivd-modal iframe');
		assert.ok(f);
		assert.match(f.src, /start=200/);
		win.document.dispatchEvent(new win.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
		assert.equal(doc.activeElement, chapter);
	});

	test(`mini player (${tag}): nothing is watched until the video has started`, () => {
		const { io, win, doc } = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1', 'data-mini="yes" data-mini-pos="right" data-mini-phones="no" data-mini-close="Close mini player"'));
		assert.equal(io.made, 0);
		click(win, doc.querySelector('.ivd-play'));
		assert.equal(io.made, 1);
		assert.equal(io.observed[0], doc.querySelector('.ivd-wrap'));
	});

	test(`mini player (${tag}): scrolling past moves it to the corner, scrolling back returns it`, () => {
		const { io, win, doc } = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1', 'data-mini="yes" data-mini-pos="left" data-mini-phones="no" data-mini-close="Sluit"'));
		const wrap = doc.querySelector('.ivd-wrap');
		click(win, doc.querySelector('.ivd-play'));

		scrolledPast(io);
		assert.ok(wrap.classList.contains('is-mini'));
		const close = doc.querySelector('.ivd-mini-close');
		assert.ok(close);
		assert.equal(close.getAttribute('aria-label'), 'Sluit');

		backInView(io);
		assert.ok(!wrap.classList.contains('is-mini'));
		assert.equal(wrap.style.aspectRatio, '');

		// scrolled up above the player (it is below the screen): no corner player
		io.cb([{ isIntersecting: false, boundingClientRect: { top: 900 } }]);
		assert.ok(!wrap.classList.contains('is-mini'));
	});

	test(`mini player (${tag}): the X stops the video, brings the poster back and stays closed until the next play`, () => {
		const { io, win, doc } = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1', 'data-mini="yes" data-mini-pos="right" data-mini-phones="no"'));
		const wrap = doc.querySelector('.ivd-wrap');
		click(win, doc.querySelector('.ivd-play'));
		scrolledPast(io);
		click(win, doc.querySelector('.ivd-mini-close'));
		assert.ok(!wrap.classList.contains('is-mini'));
		assert.ok(!wrap.classList.contains('is-playing'));
		assert.equal(doc.querySelectorAll('iframe').length, 0);

		scrolledPast(io); // still closed
		assert.ok(!wrap.classList.contains('is-mini'));

		click(win, doc.querySelector('.ivd-play')); // played again: allowed again
		scrolledPast(io);
		assert.ok(wrap.classList.contains('is-mini'));
		assert.equal(io.made, 1, 'one observer for the widget');
	});

	test(`mini player (${tag}): a video file is stopped by the X too`, () => {
		const { io, win, doc } = boot(src, FILE('data-mini="yes" data-mini-pos="right" data-mini-phones="no"'));
		const video = doc.querySelector('.ivd-video');
		click(win, doc.querySelector('.ivd-play'));
		scrolledPast(io);
		click(win, doc.querySelector('.ivd-mini-close'));
		assert.ok(video.__paused);
		assert.ok(!doc.querySelector('.ivd-wrap').classList.contains('is-playing'));
	});

	test(`mini player (${tag}): phones are skipped unless the widget says otherwise`, () => {
		const off = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1', 'data-mini="yes" data-mini-pos="right" data-mini-phones="no"'), { phone: true });
		click(off.win, off.doc.querySelector('.ivd-play'));
		scrolledPast(off.io);
		assert.ok(!off.doc.querySelector('.ivd-wrap').classList.contains('is-mini'));

		const on = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1', 'data-mini="yes" data-mini-pos="right" data-mini-phones="yes"'), { phone: true });
		click(on.win, on.doc.querySelector('.ivd-play'));
		scrolledPast(on.io);
		assert.ok(on.doc.querySelector('.ivd-wrap').classList.contains('is-mini'));
	});

	test(`mini player (${tag}): off by default, off for the lightbox, and safe without IntersectionObserver`, () => {
		const plain = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1'));
		click(plain.win, plain.doc.querySelector('.ivd-play'));
		assert.equal(plain.io.made, 0);

		const lb = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1', 'data-mini="yes"', 'lightbox'));
		click(lb.win, lb.doc.querySelector('.ivd-play'));
		assert.equal(lb.io.made, 0);

		const old = boot(src, EMBED('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1', 'data-mini="yes"'), { io: false });
		click(old.win, old.doc.querySelector('.ivd-play'));
		assert.equal(old.doc.querySelectorAll('.ivd-frame iframe').length, 1);
	});
}
