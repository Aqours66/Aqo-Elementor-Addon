'use strict';

/**
 * Heavy vendor libraries (Chart.js, lottie-web) are not script dependencies.
 * The widget script fetches them the first time a widget is close to the screen,
 * using the URL the plugin prints in window.imagintVendors.
 *
 * Runs the readable source and the minified build the same way.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const both = (dir, name) => [`assets/${dir}/${name}.js`, `assets/${dir}/${name}.min.js`];
const label = (src) => (src.endsWith('.min.js') ? 'min' : 'source');

/** An IntersectionObserver whose callbacks the test fires by hand. */
function ioStub(w) {
	w.__io = [];
	w.IntersectionObserver = function (cb, opts) {
		this.cb = cb;
		this.opts = opts || {};
		this.disconnected = false;
		this.observe = () => {};
		this.disconnect = () => { this.disconnected = true; };
		w.__io.push(this);
	};
	// Fire every live observer whose rootMargin starts with the given text.
	w.__fire = (margin) => w.__io
		.filter((o) => !o.disconnected && String(o.opts.rootMargin || '').startsWith(margin))
		.forEach((o) => o.cb([{ isIntersecting: true }]));
}

function boot(src, html, setup) {
	const dom = new JSDOM(`<body>${html}</body>`, { url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	if (setup) setup(win);
	win.eval(read(src));
	return new Promise((resolve) => setTimeout(() => resolve(win), 20));
}

const settle = (ms = 10) => new Promise((resolve) => setTimeout(resolve, ms));
const vendorScripts = (win, needle) => Array.from(win.document.head.querySelectorAll('script')).filter((s) => s.src.includes(needle));

/* ------------------------------------------------------------------ */
/* Chart.js                                                            */
/* ------------------------------------------------------------------ */

const CHART_URL = 'https://example.test/assets/vendor/chartjs/chart.umd.min.js?ver=4.6.3';
const chartHtml = () => {
	const cfg = JSON.stringify({ type: 'bar', labels: ['A', 'B'], datasets: [{ label: 'S', data: [1, 2] }], options: {} }).replace(/"/g, '&quot;');
	return `<div class="ich-wrap" data-config="${cfg}"><canvas></canvas></div><div class="ich-wrap" data-config="${cfg}"><canvas></canvas></div>`;
};

for (const src of both('charts', 'charts')) {
	test(`chart: Chart.js is not requested until a chart is near the screen (${label(src)})`, async () => {
		const win = await boot(src, chartHtml(), (w) => {
			ioStub(w);
			w.imagintVendors = { chart: CHART_URL };
			w.HTMLCanvasElement.prototype.getContext = () => ({});
		});
		assert.equal(vendorScripts(win, 'chart.umd').length, 0, 'nothing is fetched while the charts are far away');
	});

	test(`chart: one shared request, and every chart is drawn once the library arrives (${label(src)})`, async () => {
		const made = [];
		const win = await boot(src, chartHtml(), (w) => {
			ioStub(w);
			w.imagintVendors = { chart: CHART_URL };
			w.HTMLCanvasElement.prototype.getContext = () => ({});
		});

		win.__fire('400px');
		await settle();
		const tags = vendorScripts(win, 'chart.umd');
		assert.equal(tags.length, 1, 'two charts share a single request');
		assert.equal(tags[0].src, CHART_URL);

		// The chart is revealed before the library arrived: it waits, it does not crash.
		win.__fire('0px');
		await settle();
		assert.equal(made.length, 0);

		win.Chart = function (ctx, built) { made.push(built); this.destroy = () => {}; };
		tags[0].dispatchEvent(new win.Event('load'));
		await settle();
		assert.equal(made.length, 2);
		assert.equal(vendorScripts(win, 'chart.umd').length, 1, 'still a single request');
	});

	test(`chart: a failed download leaves the chart retryable and does not throw (${label(src)})`, async () => {
		const win = await boot(src, chartHtml(), (w) => {
			ioStub(w);
			w.imagintVendors = { chart: CHART_URL };
			w.HTMLCanvasElement.prototype.getContext = () => ({});
		});
		win.__fire('400px');
		win.__fire('0px');
		await settle();
		vendorScripts(win, 'chart.umd')[0].dispatchEvent(new win.Event('error'));
		await settle();
		assert.equal(vendorScripts(win, 'chart.umd').length, 0, 'the failed tag is removed');
		assert.equal(win.document.querySelector('.ich-wrap').dataset.ichReady, undefined);
	});

	test(`chart: no download when Chart.js is already on the page (${label(src)})`, async () => {
		const made = [];
		const win = await boot(src, chartHtml(), (w) => {
			ioStub(w);
			w.imagintVendors = { chart: CHART_URL };
			w.HTMLCanvasElement.prototype.getContext = () => ({});
			w.Chart = function (ctx, built) { made.push(built); this.destroy = () => {}; };
		});
		win.__fire('400px');
		win.__fire('0px');
		await settle();
		assert.equal(vendorScripts(win, 'chart.umd').length, 0);
		assert.equal(made.length, 2);
	});
}

/* ------------------------------------------------------------------ */
/* lottie-web                                                          */
/* ------------------------------------------------------------------ */

const LOTTIE_URL = 'https://example.test/assets/vendor/lottie/lottie_light.min.js?ver=5.13.0';
const lottieHtml = () => {
	const cfg = JSON.stringify({ src: 'https://example.test/a.json', trigger: 'load' }).replace(/"/g, '&quot;');
	// One wrapper per widget, like Elementor's widget scope.
	const widget = `<div class="widget"><div class="lotp-root lotp-pending" data-config="${cfg}"><div class="lotp-anim"></div></div></div>`;
	return widget + widget;
};

/** Runs lottie-player.js and returns the window plus a function that "renders" every widget. */
function bootLottie(src, setup) {
	const hooks = [];
	return boot(src, lottieHtml(), (w) => {
		ioStub(w);
		w.jQuery = () => ({ on() {} });
		w.elementorFrontend = {
			isEditMode: () => false,
			hooks: { addAction: (name, cb) => hooks.push(cb) },
		};
		w.imagintVendors = { lottie: LOTTIE_URL };
		if (setup) setup(w);
	}).then((win) => {
		win.__render = () => win.document.querySelectorAll('.lotp-root').forEach((el) => hooks.forEach((cb) => cb([el.parentNode])));
		return win;
	});
}

const fakeLottie = (calls) => ({
	loadAnimation: (opts) => {
		calls.push(opts);
		return new Proxy({}, { get: (t, k) => (k === 'totalFrames' ? 0 : k === 'frameRate' ? 30 : () => {}) });
	},
});

for (const src of both('lottie-player', 'lottie-player')) {
	test(`lottie: lottie-web is not requested until the animation is near the screen (${label(src)})`, async () => {
		const win = await bootLottie(src);
		win.__render();
		await settle();
		assert.equal(vendorScripts(win, 'lottie_light').length, 0);
	});

	test(`lottie: one shared request, every animation starts once the library arrives (${label(src)})`, async () => {
		const calls = [];
		const win = await bootLottie(src);
		win.__render();

		win.__fire('400px');
		await settle();
		const tags = vendorScripts(win, 'lottie_light');
		assert.equal(tags.length, 1, 'two animations share a single request');
		assert.equal(tags[0].src, LOTTIE_URL);
		assert.equal(calls.length, 0, 'nothing starts before the library is there');

		win.lottie = fakeLottie(calls);
		tags[0].dispatchEvent(new win.Event('load'));
		await settle();
		win.__fire('300px'); // the player's own "fetch the animation file when near" observer
		await settle();
		assert.equal(calls.length, 2);
	});

	test(`lottie: inside the Elementor editor the library is fetched straight away (${label(src)})`, async () => {
		const win = await bootLottie(src, (w) => { w.elementorFrontend.isEditMode = () => true; });
		win.__render();
		await settle();
		assert.equal(vendorScripts(win, 'lottie_light').length, 1);
	});

	test(`lottie: a re-render before the animation was near cancels the pending load (${label(src)})`, async () => {
		const calls = [];
		const win = await bootLottie(src);
		win.__render();
		win.__render(); // editor re-render of the same widgets
		win.__fire('400px');
		await settle();
		const tags = vendorScripts(win, 'lottie_light');
		assert.equal(tags.length, 1);
		win.lottie = fakeLottie(calls);
		tags[0].dispatchEvent(new win.Event('load'));
		await settle();
		win.__fire('300px');
		await settle();
		assert.equal(calls.length, 2, 'each widget starts once, not once per render');
	});

	test(`lottie: a failed download reveals the box and does not throw (${label(src)})`, async () => {
		const win = await bootLottie(src);
		win.__render();
		win.__fire('400px');
		await settle();
		vendorScripts(win, 'lottie_light')[0].dispatchEvent(new win.Event('error'));
		await settle();
		const root = win.document.querySelector('.lotp-root');
		assert.ok(!root.classList.contains('lotp-pending'));
	});

	test(`lottie: no download when lottie-web is already on the page (${label(src)})`, async () => {
		const calls = [];
		const win = await bootLottie(src, (w) => { w.lottie = fakeLottie(calls); });
		win.__render();
		await settle();
		win.__fire('300px');
		await settle();
		assert.equal(vendorScripts(win, 'lottie_light').length, 0);
		assert.equal(calls.length, 2);
	});
}
