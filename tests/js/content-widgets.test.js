'use strict';

/**
 * Pricing Table, Testimonial Carousel, Flip Box, Data Table, Charts and Video.
 * (Team Member, Icon Box and Call to Action are pure CSS and have no script.)
 *
 * The DOM tests run the readable source and the minified build the same way.
 * The pure helpers (slide maths, number parsing, chart settings) are tested directly.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const asset = (dir, file) => `assets/${dir}/${file}`;
const both = (dir, name) => [asset(dir, `${name}.js`), asset(dir, `${name}.min.js`)];

function boot(src, html, setup) {
	const dom = new JSDOM(`<body>${html}</body>`, { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	if (setup) setup(win);
	win.eval(read(src));
	return new Promise((resolve) => setTimeout(() => resolve(win), 20));
}

const click = (win, el) => el.dispatchEvent(new win.MouseEvent('click', { bubbles: true, cancelable: true }));

/* ------------------------------------------------------------------ */
/* Pricing Table                                                       */
/* ------------------------------------------------------------------ */

const PRICING = `
<div class="ipt-wrap" data-switch="true">
  <div class="ipt-switch">
    <button type="button" class="ipt-switch-btn is-active" data-period="monthly" aria-pressed="true">Monthly</button>
    <button type="button" class="ipt-switch-btn" data-period="yearly" aria-pressed="false">Yearly</button>
  </div>
  <div class="ipt-grid"></div>
</div>`;

for (const src of both('pricing-table', 'pricing-table')) {
	test(`pricing table switch toggles the period and aria-pressed (${src.endsWith('.min.js') ? 'min' : 'source'})`, async () => {
		const win = await boot(src, PRICING);
		const wrap = win.document.querySelector('.ipt-wrap');
		const [monthly, yearly] = wrap.querySelectorAll('.ipt-switch-btn');

		click(win, yearly);
		assert.ok(wrap.classList.contains('is-yearly'));
		assert.equal(yearly.getAttribute('aria-pressed'), 'true');
		assert.equal(monthly.getAttribute('aria-pressed'), 'false');
		assert.ok(yearly.classList.contains('is-active'));
		assert.ok(!monthly.classList.contains('is-active'));

		click(win, monthly);
		assert.ok(!wrap.classList.contains('is-yearly'));
		assert.equal(monthly.getAttribute('aria-pressed'), 'true');
	});
}

/* ------------------------------------------------------------------ */
/* Testimonial Carousel                                                */
/* ------------------------------------------------------------------ */

const tc = require(path.join('..', '..', 'assets', 'testimonial-carousel', 'testimonial-carousel.js'));

test('carousel pages: the last page is pulled back so it stays full', () => {
	assert.deepEqual(tc.pageStarts(5, 2), [0, 2, 3]);
	assert.deepEqual(tc.pageStarts(7, 3), [0, 3, 4]);
	assert.deepEqual(tc.pageStarts(6, 3), [0, 3]);
});

test('carousel pages: nothing to page when everything fits', () => {
	assert.deepEqual(tc.pageStarts(3, 3), [0]);
	assert.deepEqual(tc.pageStarts(2, 4), [0]);
	assert.deepEqual(tc.pageStarts(0, 1), [0]);
});

test('carousel arrows: move one page, wrap when looping, stop when not', () => {
	assert.equal(tc.nextStart(0, 5, 2, 1, true), 2);
	assert.equal(tc.nextStart(2, 5, 2, 1, true), 3);
	assert.equal(tc.nextStart(3, 5, 2, 1, true), 0);
	assert.equal(tc.nextStart(3, 5, 2, 1, false), 3);
	assert.equal(tc.nextStart(0, 5, 2, -1, true), 3);
	assert.equal(tc.nextStart(0, 5, 2, -1, false), 0);
	assert.equal(tc.nextStart(3, 5, 2, -1, false), 1);
});

test('carousel active dot is the page closest to the visible slide', () => {
	const starts = tc.pageStarts(5, 2);
	assert.equal(tc.activePage(starts, 0), 0);
	assert.equal(tc.activePage(starts, 1), 0);
	assert.equal(tc.activePage(starts, 2), 1);
	assert.equal(tc.activePage(starts, 4), 2);
});

const slidesHtml = (n, loop = 'true') => `
<div class="itc-wrap" data-autoplay="false" data-speed="5000" data-pause="true" data-loop="${loop}">
  <div class="itc-viewport"><div class="itc-track" tabindex="0">
    ${Array.from({ length: n }, (_, i) => `<figure class="itc-slide"><div class="itc-card">Slide ${i + 1}</div></figure>`).join('')}
  </div></div>
  <div class="itc-arrows"><button type="button" class="itc-arrow itc-prev">p</button><button type="button" class="itc-arrow itc-next">n</button></div>
  <div class="itc-dots"></div>
</div>`;

for (const src of both('testimonial-carousel', 'testimonial-carousel')) {
	test(`carousel builds one dot per page and marks the first (${src.endsWith('.min.js') ? 'min' : 'source'})`, async () => {
		const win = await boot(src, slidesHtml(4));
		const dots = win.document.querySelectorAll('.itc-dot');
		assert.equal(dots.length, 4); // no layout in jsdom, so 1 slide per view
		assert.equal(dots[0].getAttribute('aria-current'), 'true');
		assert.equal(dots[1].getAttribute('aria-current'), null);
		assert.ok(!win.document.querySelector('.itc-wrap').classList.contains('is-static'));
	});

	test(`carousel with one slide hides its controls (${src.endsWith('.min.js') ? 'min' : 'source'})`, async () => {
		const win = await boot(src, slidesHtml(1));
		assert.ok(win.document.querySelector('.itc-wrap').classList.contains('is-static'));
		assert.equal(win.document.querySelectorAll('.itc-dot').length, 0);
	});

	test(`carousel without looping disables Previous at the start (${src.endsWith('.min.js') ? 'min' : 'source'})`, async () => {
		const win = await boot(src, slidesHtml(3, 'false'));
		assert.equal(win.document.querySelector('.itc-prev').disabled, true);
		assert.equal(win.document.querySelector('.itc-next').disabled, false);
	});

	test(`carousel arrows ask the track to scroll (${src.endsWith('.min.js') ? 'min' : 'source'})`, async () => {
		const calls = [];
		const win = await boot(src, slidesHtml(4), (w) => {
			w.HTMLElement.prototype.scrollTo = function (o) { calls.push(o); };
		});
		click(win, win.document.querySelector('.itc-next'));
		click(win, win.document.querySelector('.itc-dots .itc-dot:nth-child(3)'));
		assert.equal(calls.length, 2);
		assert.ok(calls.every((c) => typeof c.left === 'number'));
	});
}

/* ------------------------------------------------------------------ */
/* Flip Box                                                            */
/* ------------------------------------------------------------------ */

const FLIP = (trigger) => `
<div class="ifb-box ifb-fx-flip-right ifb-trigger-${trigger}" data-trigger="${trigger}" tabindex="0">
  <div class="ifb-inner">
    <div class="ifb-face ifb-front"><h3>Front</h3></div>
    <div class="ifb-face ifb-back"><a class="ifb-btn" href="#x">More</a></div>
  </div>
</div>`;

for (const src of both('flip-box', 'flip-box')) {
	const tag = src.endsWith('.min.js') ? 'min' : 'source';

	test(`flip box (click mode) flips on click, not on its own link (${tag})`, async () => {
		const win = await boot(src, FLIP('click'));
		const box = win.document.querySelector('.ifb-box');
		click(win, box.querySelector('.ifb-front'));
		assert.ok(box.classList.contains('is-flipped'));
		click(win, box.querySelector('.ifb-btn'));
		assert.ok(box.classList.contains('is-flipped'), 'a click on the link must not flip it back');
		click(win, box.querySelector('.ifb-front'));
		assert.ok(!box.classList.contains('is-flipped'));
	});

	test(`flip box (click mode) flips with Enter and Space and closes with Escape (${tag})`, async () => {
		const win = await boot(src, FLIP('click'));
		const box = win.document.querySelector('.ifb-box');
		const key = (k) => box.dispatchEvent(new win.KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true }));
		key('Enter');
		assert.ok(box.classList.contains('is-flipped'));
		key('Escape');
		assert.ok(!box.classList.contains('is-flipped'));
		key(' ');
		assert.ok(box.classList.contains('is-flipped'));
	});

	test(`flip box (hover mode) is left to CSS on a mouse device (${tag})`, async () => {
		const win = await boot(src, FLIP('hover'));
		const box = win.document.querySelector('.ifb-box');
		click(win, box.querySelector('.ifb-front'));
		assert.ok(!box.classList.contains('is-flipped'));
	});

	test(`flip box (hover mode) flips on tap when the device cannot hover (${tag})`, async () => {
		const win = await boot(src, FLIP('hover'), (w) => {
			w.matchMedia = (q) => ({ matches: q.includes('hover: none'), addEventListener() {}, removeEventListener() {} });
		});
		const box = win.document.querySelector('.ifb-box');
		click(win, box.querySelector('.ifb-front'));
		assert.ok(box.classList.contains('is-flipped'));
	});
}

/* ------------------------------------------------------------------ */
/* Data Table                                                          */
/* ------------------------------------------------------------------ */

const dt = require(path.join('..', '..', 'assets', 'data-table', 'data-table.js'));

test('table numbers: money, thousands, percentages and negatives are read as numbers', () => {
	assert.equal(dt.parseNumber('1,234.50'), 1234.5);
	assert.equal(dt.parseNumber('RM 99'), 99);
	assert.equal(dt.parseNumber('45%'), 45);
	assert.equal(dt.parseNumber('-12'), -12);
	assert.equal(dt.parseNumber('$-5'), -5);
	assert.ok(Number.isNaN(dt.parseNumber('Unlimited')));
	assert.ok(Number.isNaN(dt.parseNumber('')));
	assert.ok(Number.isNaN(dt.parseNumber('10 GB')));
});

test('table sort order: numbers by value and first, then text, empty cells last', () => {
	const sorted = ['10 GB', 'Unlimited', '100', '9', '', '2 GB', 'Contact us'].sort(dt.compareValues);
	assert.deepEqual(sorted, ['9', '100', '2 GB', '10 GB', 'Contact us', 'Unlimited', '']);
});

test('table pages: clamped, with the 1-based first and last row', () => {
	assert.deepEqual(dt.paginate(25, 10, 1), { page: 1, pages: 3, from: 1, to: 10 });
	assert.deepEqual(dt.paginate(25, 10, 3), { page: 3, pages: 3, from: 21, to: 25 });
	assert.deepEqual(dt.paginate(25, 10, 9), { page: 3, pages: 3, from: 21, to: 25 });
	assert.deepEqual(dt.paginate(25, 10, -4), { page: 1, pages: 3, from: 1, to: 10 });
	assert.deepEqual(dt.paginate(0, 10, 1), { page: 1, pages: 1, from: 0, to: 0 });
	assert.deepEqual(dt.paginate(5, 0, 1), { page: 1, pages: 1, from: 1, to: 5 });
});

const TABLE = (perPage = 2, wrapClass = '') => {
	const cfg = JSON.stringify({
		perPage, sortable: true,
		i18n: { info: 'Showing {from} to {to} of {total}', infoAll: '{total} rows', none: 'No matching rows', prev: 'Previous', next: 'Next' },
	}).replace(/"/g, '&quot;');
	const rows = [['Starter', '19'], ['Pro', '49'], ['Business', '99'], ['Free', '0']];
	return `
<div class="idt-wrap${wrapClass}" data-config="${cfg}">
  <div class="idt-tools"><label class="idt-search"><input type="search"></label></div>
  <div class="idt-scroll"><table class="idt-table">
    <thead><tr>
      <th scope="col" aria-sort="none"><button type="button" class="idt-sort" data-col="0">Plan</button></th>
      <th scope="col" aria-sort="none" class="idt-num"><button type="button" class="idt-sort" data-col="1">Price</button></th>
    </tr></thead>
    <tbody>${rows.map((r) => `<tr><td>${r[0]}</td><td class="idt-num">${r[1]}</td></tr>`).join('')}</tbody>
  </table></div>
  <div class="idt-foot"><span class="idt-info"></span>
    <div class="idt-pager" hidden><button type="button" class="idt-page-btn idt-prev">Previous</button><button type="button" class="idt-page-btn idt-next">Next</button></div>
  </div>
</div>`;
};

const names = (win) => Array.from(win.document.querySelectorAll('tbody tr')).filter((tr) => !tr.hidden).map((tr) => tr.cells[0].textContent);
const allNames = (win) => Array.from(win.document.querySelectorAll('tbody tr')).map((tr) => tr.cells[0].textContent);

for (const src of both('data-table', 'data-table')) {
	const tag = src.endsWith('.min.js') ? 'min' : 'source';

	test(`table shows the first page, the info line and the pager (${tag})`, async () => {
		const win = await boot(src, TABLE(2));
		assert.deepEqual(names(win), ['Starter', 'Pro']);
		assert.equal(win.document.querySelector('.idt-info').textContent, 'Showing 1 to 2 of 4');
		assert.equal(win.document.querySelector('.idt-pager').hidden, false);
		assert.equal(win.document.querySelector('.idt-prev').disabled, true);
		assert.equal(win.document.querySelector('.idt-next').disabled, false);
	});

	test(`table next and previous move between pages (${tag})`, async () => {
		const win = await boot(src, TABLE(3));
		click(win, win.document.querySelector('.idt-next'));
		assert.deepEqual(names(win), ['Free']);
		assert.equal(win.document.querySelector('.idt-next').disabled, true);
		assert.equal(win.document.querySelector('.idt-info').textContent, 'Showing 4 to 4 of 4');
		click(win, win.document.querySelector('.idt-prev'));
		assert.deepEqual(names(win), ['Starter', 'Pro', 'Business']);
	});

	test(`table sorts a number column ascending, descending, then back to the original order (${tag})`, async () => {
		const win = await boot(src, TABLE(0));
		const btn = win.document.querySelector('.idt-sort[data-col="1"]');
		const th = btn.closest('th');

		click(win, btn);
		assert.deepEqual(allNames(win), ['Free', 'Starter', 'Pro', 'Business']);
		assert.equal(th.getAttribute('aria-sort'), 'ascending');

		click(win, btn);
		assert.deepEqual(allNames(win), ['Business', 'Pro', 'Starter', 'Free']);
		assert.equal(th.getAttribute('aria-sort'), 'descending');

		click(win, btn);
		assert.deepEqual(allNames(win), ['Starter', 'Pro', 'Business', 'Free']);
		assert.equal(th.getAttribute('aria-sort'), 'none');
	});

	test(`table sorting a different column resets the first one (${tag})`, async () => {
		const win = await boot(src, TABLE(0));
		const [b0, b1] = win.document.querySelectorAll('.idt-sort');
		click(win, b1);
		click(win, b0);
		assert.equal(b1.closest('th').getAttribute('aria-sort'), 'none');
		assert.equal(b0.closest('th').getAttribute('aria-sort'), 'ascending');
		assert.deepEqual(allNames(win), ['Business', 'Free', 'Pro', 'Starter']);
	});

	test(`sticky first column: the soft edge shows only after scrolling sideways (${tag})`, async () => {
		const win = await boot(src, TABLE(0, ' idt-sc idt-sc-mobile'));
		const wrap = win.document.querySelector('.idt-wrap');
		const scroller = win.document.querySelector('.idt-scroll');
		assert.equal(wrap.classList.contains('is-scrolled-x'), false);

		scroller.scrollLeft = 40;
		scroller.dispatchEvent(new win.Event('scroll'));
		assert.equal(wrap.classList.contains('is-scrolled-x'), true);

		scroller.scrollLeft = 0;
		scroller.dispatchEvent(new win.Event('scroll'));
		assert.equal(wrap.classList.contains('is-scrolled-x'), false);
	});

	test(`a table without the sticky column ignores sideways scrolling (${tag})`, async () => {
		const win = await boot(src, TABLE(0));
		const scroller = win.document.querySelector('.idt-scroll');
		scroller.scrollLeft = 40;
		scroller.dispatchEvent(new win.Event('scroll'));
		assert.equal(win.document.querySelector('.idt-wrap').classList.contains('is-scrolled-x'), false);
	});

	test(`table search filters rows, returns to page one and reports no matches (${tag})`, async () => {
		const win = await boot(src, TABLE(2));
		const input = win.document.querySelector('.idt-search input');
		const type = (v) => new Promise((resolve) => {
			input.value = v;
			input.dispatchEvent(new win.Event('input', { bubbles: true }));
			setTimeout(resolve, 200);
		});

		await type('PRO');
		assert.deepEqual(names(win), ['Pro']);
		assert.equal(win.document.querySelector('.idt-info').textContent, '1 rows');
		assert.equal(win.document.querySelector('.idt-pager').hidden, true);

		await type('zzz');
		assert.deepEqual(names(win), []);
		assert.equal(win.document.querySelector('.idt-info').textContent, 'No matching rows');

		await type('');
		assert.deepEqual(names(win), ['Starter', 'Pro']);
	});
}

/* ------------------------------------------------------------------ */
/* Charts                                                              */
/* ------------------------------------------------------------------ */

const ch = require(path.join('..', '..', 'assets', 'charts', 'charts.js'));

const chartCfg = (over = {}, opts = {}) => Object.assign({
	type: 'bar',
	labels: ['Jan', 'Feb', 'Mar'],
	datasets: [{ label: 'A', data: [1, 2, 3], color: '' }, { label: 'B', data: [3, 2, 1], color: '#336699' }],
	palette: ['#111111', '#222222'],
	opts: Object.assign({ legend: true, legendPos: 'bottom', grid: true, zero: true, radius: 6, animate: true, fontSize: 13, prefix: 'RM ', suffix: '', smooth: true, points: true, fillOpacity: 0.25, cutout: 62 }, opts),
}, over);

test('chart bars: palette fills series without a colour, rounded corners, scales on x and y', () => {
	const c = ch.buildConfig(chartCfg());
	assert.equal(c.type, 'bar');
	assert.equal(c.data.datasets[0].backgroundColor, '#111111');
	assert.equal(c.data.datasets[1].backgroundColor, '#336699');
	assert.equal(c.data.datasets[0].borderRadius, 6);
	assert.ok(c.options.scales.x && c.options.scales.y);
	assert.equal(c.options.indexAxis, undefined);
});

test('chart horizontal bars: index axis y and the value axis along the bottom', () => {
	const c = ch.buildConfig(chartCfg({ type: 'hbar' }, { xTitle: 'Sales', yTitle: 'Month' }));
	assert.equal(c.type, 'bar');
	assert.equal(c.options.indexAxis, 'y');
	assert.equal(c.options.scales.x.title.text, 'Sales');
	assert.equal(c.options.scales.y.title.text, 'Month');
	assert.equal(c.options.scales.x.beginAtZero, true);
});

test('chart axis numbers and tooltips use the prefix and suffix with separators', () => {
	const c = ch.buildConfig(chartCfg({}, { suffix: ' k' }));
	assert.equal(c.options.scales.y.ticks.callback(1200), 'RM 1,200 k');
	const tip = c.options.plugins.tooltip.callbacks.label({ dataset: { label: 'A' }, parsed: { y: 2500 }, label: 'Jan' });
	assert.equal(tip, 'A: RM 2,500 k');
});

test('chart area: filled with a see-through version of the colour', () => {
	const c = ch.buildConfig(chartCfg({ type: 'area' }, { fillOpacity: 0.4 }));
	assert.equal(c.type, 'line');
	assert.equal(c.data.datasets[1].fill, true);
	assert.equal(c.data.datasets[1].backgroundColor, 'rgba(51,102,153,0.4)');
});

test('chart line: not filled, curves and points follow the options', () => {
	const smooth = ch.buildConfig(chartCfg({ type: 'line' }, { smooth: true, points: true }));
	assert.equal(smooth.data.datasets[0].fill, false);
	assert.equal(smooth.data.datasets[0].tension, 0.4);
	assert.equal(smooth.data.datasets[0].pointRadius, 4);
	const sharp = ch.buildConfig(chartCfg({ type: 'line' }, { smooth: false, points: false }));
	assert.equal(sharp.data.datasets[0].tension, 0);
	assert.equal(sharp.data.datasets[0].pointRadius, 0);
});

test('chart doughnut and pie: one colour per label from the palette, no axes', () => {
	const d = ch.buildConfig(chartCfg({ type: 'doughnut', datasets: [{ label: 'A', data: [1, 2, 3], color: '' }] }, { cutout: 70 }));
	assert.equal(d.type, 'doughnut');
	assert.deepEqual(d.data.datasets[0].backgroundColor, ['#111111', '#222222', '#111111']);
	assert.equal(d.options.cutout, '70%');
	assert.equal(d.options.scales, undefined);
	const p = ch.buildConfig(chartCfg({ type: 'pie' }));
	assert.equal(p.type, 'pie');
	assert.equal(p.options.cutout, undefined);
});

test('chart radar and polar use the radial scale', () => {
	assert.ok(ch.buildConfig(chartCfg({ type: 'radar' })).options.scales.r);
	const polar = ch.buildConfig(chartCfg({ type: 'polar' }));
	assert.equal(polar.type, 'polarArea');
	assert.ok(polar.options.scales.r);
});

test('chart animation is off for reduced motion or when switched off', () => {
	assert.equal(ch.buildConfig(chartCfg(), { reduceMotion: true }).options.animation, false);
	assert.equal(ch.buildConfig(chartCfg({}, { animate: false })).options.animation, false);
	assert.deepEqual(ch.buildConfig(chartCfg()).options.animation, { duration: 900 });
});

test('chart colours: CSS variables are resolved through the page, stacked axes follow the option', () => {
	const c = ch.buildConfig(chartCfg({ datasets: [{ label: 'A', data: [1], color: 'var(--brand)' }] }, { stacked: true }),
		{ resolve: (v) => (v === 'var(--brand)' ? '#abcdef' : v) });
	assert.equal(c.data.datasets[0].backgroundColor, '#abcdef');
	assert.equal(c.options.scales.x.stacked, true);
	assert.equal(c.options.scales.y.stacked, true);
});

test('chart alpha helper handles short hex, rgb and leaves names alone', () => {
	assert.equal(ch.withAlpha('#abc', 0.3), 'rgba(170,187,204,0.3)');
	assert.equal(ch.withAlpha('rgb(1, 2, 3)', 0.5), 'rgba(1,2,3,0.5)');
	assert.equal(ch.withAlpha('tomato', 0.5), 'tomato');
});

for (const src of both('charts', 'charts')) {
	test(`chart is drawn once visible, with the settings from the page (${src.endsWith('.min.js') ? 'min' : 'source'})`, async () => {
		const made = [];
		const cfg = JSON.stringify(chartCfg()).replace(/"/g, '&quot;');
		const win = await boot(src, `<div class="ich-wrap" data-config="${cfg}"><canvas></canvas></div>`, (w) => {
			w.Chart = function (ctx, built) { made.push(built); this.destroy = () => {}; };
			w.HTMLCanvasElement.prototype.getContext = () => ({});
			w.IntersectionObserver = function (cb) {
				this.observe = () => cb([{ isIntersecting: true }]);
				this.disconnect = () => {};
			};
		});
		assert.equal(made.length, 1);
		assert.equal(made[0].type, 'bar');
		assert.equal(made[0].data.labels.length, 3);
		assert.equal(win.document.querySelector('.ich-wrap').dataset.ichReady, 'true');
	});

	test(`chart does nothing (and does not crash) when Chart.js is missing (${src.endsWith('.min.js') ? 'min' : 'source'})`, async () => {
		const cfg = JSON.stringify(chartCfg()).replace(/"/g, '&quot;');
		const win = await boot(src, `<div class="ich-wrap" data-config="${cfg}"><canvas></canvas></div>`);
		assert.equal(win.document.querySelector('.ich-wrap').dataset.ichReady, undefined);
	});
}

/* ------------------------------------------------------------------ */
/* Video                                                               */
/* ------------------------------------------------------------------ */

const VIDEO_EMBED = (mode, extra = '') => `
<div class="ivd-wrap" data-mode="${mode}" data-kind="embed" data-title="Our story" data-controls="true"
     data-embed="https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1">
  <div class="ivd-frame">
    <img class="ivd-poster" src="https://i.ytimg.com/vi/aqz-KE-bpKQ/maxresdefault.jpg" alt="" ${extra}>
    <span class="ivd-shade"></span>
    <button type="button" class="ivd-play" aria-label="Play video: Our story">▶</button>
  </div>
</div>`;

const VIDEO_FILE = (mode) => `
<div class="ivd-wrap" data-mode="${mode}" data-kind="file" data-title="Clip" data-controls="true">
  <div class="ivd-frame">
    <video class="ivd-video" playsinline preload="none" poster="p.jpg" muted loop><source src="https://example.test/v.mp4" type="video/mp4"></video>
    <span class="ivd-shade"></span>
    <button type="button" class="ivd-play">▶</button>
  </div>
</div>`;

for (const src of both('video-player', 'video-player')) {
	const tag = src.endsWith('.min.js') ? 'min' : 'source';

	test(`video loads nothing until play is clicked (${tag})`, async () => {
		const win = await boot(src, VIDEO_EMBED('inline'));
		assert.equal(win.document.querySelectorAll('iframe').length, 0);
	});

	test(`video plays inline: one iframe with the title and the right address (${tag})`, async () => {
		const win = await boot(src, VIDEO_EMBED('inline'));
		click(win, win.document.querySelector('.ivd-play'));
		const frames = win.document.querySelectorAll('.ivd-frame iframe');
		assert.equal(frames.length, 1);
		assert.equal(frames[0].title, 'Our story');
		assert.match(frames[0].src, /^https:\/\/www\.youtube-nocookie\.com\/embed\/aqz-KE-bpKQ\?autoplay=1/);
		assert.ok(win.document.querySelector('.ivd-wrap').classList.contains('is-playing'));
	});

	test(`video lightbox opens a labelled dialog and Escape removes the player and returns focus (${tag})`, async () => {
		const win = await boot(src, VIDEO_EMBED('lightbox'));
		const btn = win.document.querySelector('.ivd-play');
		btn.focus();
		click(win, btn);

		const dlg = win.document.querySelector('.ivd-modal');
		assert.ok(dlg);
		assert.equal(dlg.getAttribute('role'), 'dialog');
		assert.equal(dlg.getAttribute('aria-modal'), 'true');
		assert.equal(dlg.getAttribute('aria-label'), 'Our story');
		assert.equal(dlg.querySelectorAll('iframe').length, 1);
		assert.ok(win.document.documentElement.classList.contains('ivd-lock'));
		assert.equal(win.document.activeElement.className, 'ivd-modal-close');

		win.document.dispatchEvent(new win.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
		assert.equal(win.document.querySelector('.ivd-modal'), null);
		assert.equal(win.document.querySelectorAll('iframe').length, 0);
		assert.ok(!win.document.documentElement.classList.contains('ivd-lock'));
		assert.equal(win.document.activeElement, btn);
	});

	test(`video lightbox closes from the close button and by clicking the backdrop (${tag})`, async () => {
		const win = await boot(src, VIDEO_EMBED('lightbox'));
		click(win, win.document.querySelector('.ivd-play'));
		click(win, win.document.querySelector('.ivd-modal-close'));
		assert.equal(win.document.querySelector('.ivd-modal'), null);

		click(win, win.document.querySelector('.ivd-play'));
		win.document.querySelector('.ivd-modal').dispatchEvent(new win.MouseEvent('mousedown', { bubbles: true }));
		assert.equal(win.document.querySelector('.ivd-modal'), null);
	});

	test(`video lightbox never stacks two dialogs (${tag})`, async () => {
		const win = await boot(src, VIDEO_EMBED('lightbox'));
		click(win, win.document.querySelector('.ivd-play'));
		click(win, win.document.querySelector('.ivd-play'));
		assert.equal(win.document.querySelectorAll('.ivd-modal').length, 1);
	});

	test(`video file plays inline with the controls the author chose (${tag})`, async () => {
		let played = 0;
		const win = await boot(src, VIDEO_FILE('inline'), (w) => {
			w.HTMLMediaElement.prototype.play = function () { played++; return Promise.resolve(); };
		});
		click(win, win.document.querySelector('.ivd-play'));
		const v = win.document.querySelector('.ivd-video');
		assert.equal(played, 1);
		assert.equal(v.controls, true);
		assert.equal(v.hasAttribute('poster'), false);
		assert.ok(win.document.querySelector('.ivd-wrap').classList.contains('is-playing'));
	});

	test(`video file in a lightbox gets its own muted/looping player copy (${tag})`, async () => {
		const win = await boot(src, VIDEO_FILE('lightbox'));
		click(win, win.document.querySelector('.ivd-play'));
		const v = win.document.querySelector('.ivd-modal video');
		assert.ok(v);
		assert.equal(v.querySelector('source').getAttribute('src'), 'https://example.test/v.mp4');
		assert.equal(v.loop, true);
		assert.equal(v.autoplay, true);
	});

	test(`video falls back to the smaller YouTube thumbnail when the big one is missing (${tag})`, async () => {
		const win = await boot(src, VIDEO_EMBED('inline', 'data-fallback="https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg"'));
		const img = win.document.querySelector('.ivd-poster');
		img.dispatchEvent(new win.Event('error'));
		assert.equal(img.getAttribute('src'), 'https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg');
	});
}
