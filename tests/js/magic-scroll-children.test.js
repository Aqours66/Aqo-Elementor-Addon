'use strict';

/**
 * Magic Scroll "Apply To: Its children, one by one": every child of the container gets the effect,
 * each one starting a little after the previous one, and all of them finish together at 100%.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/magic-scroll/magic-scroll.js', 'assets/magic-scroll/magic-scroll.min.js'];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

function boot(src, settings, { top = 400 } = {}) {
	const dom = new JSDOM(
		'<body><div id="host"><div class="elementor-element">a</div><div class="elementor-element">b</div><div class="elementor-element">c</div><div class="elementor-element">d</div></div></body>',
		{ url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }
	);
	const win = dom.window;
	win.eval(read('node_modules/jquery/dist/jquery.js'));
	win.innerHeight = 800;
	win.innerWidth = 1200;
	win.matchMedia = () => ({ matches: false });
	const hooks = {};
	win.elementorFrontend = {
		hooks: { addAction: (name, fn) => { hooks[name] = fn; } },
		isEditMode: () => false,
		getCurrentDeviceMode: () => 'desktop'
	};
	// The container sits at `top`, 200 high; its children never move it.
	win.Element.prototype.getBoundingClientRect = function () {
		const t = this.id === 'host' ? top : 0;
		return { top: t, left: 0, width: 600, height: 200, right: 600, bottom: t + 200, x: 0, y: t };
	};
	const host = win.document.getElementById('host');
	host.setAttribute('data-settings', JSON.stringify(settings));
	win.eval(read(src));
	win.jQuery(win).trigger('elementor/frontend/init');
	hooks['frontend/element_ready/global'](win.jQuery(host));
	return win;
}

const CHILDREN = { ims_enable: 'yes', ims_target: 'children', ims_preset: 'fade_up', ims_easing: 'linear', ims_smoothness: { size: 0 }, ims_child_lag: { size: 10 } };

for (const src of SOURCES) {
	test(`magic scroll children: ${src} later children start later`, async () => {
		const win = boot(src, CHILDREN);
		await wait(120);
		const kids = Array.from(win.document.querySelectorAll('#host > .elementor-element'));
		kids.forEach((k) => assert.ok(k.classList.contains('ims-child')));
		const opacity = kids.map((k) => parseFloat(k.style.opacity));
		kids.forEach((_, i) => assert.ok(!isNaN(opacity[i]), 'child ' + i + ' has an opacity'));
		for (let i = 1; i < kids.length; i++) {
			assert.ok(opacity[i] <= opacity[i - 1], 'child ' + i + ' is not ahead of child ' + (i - 1));
		}
		assert.ok(opacity[3] < opacity[0], 'the last child is behind the first');
		// The container itself is not animated.
		assert.equal(win.document.getElementById('host').style.opacity, '');
	});

	test(`magic scroll children: ${src} no delay means all children together`, async () => {
		const win = boot(src, Object.assign({}, CHILDREN, { ims_child_lag: { size: 0 } }));
		await wait(120);
		const opacity = Array.from(win.document.querySelectorAll('#host > .elementor-element')).map((k) => k.style.opacity);
		assert.equal(new Set(opacity).size, 1);
	});

	test(`magic scroll children: ${src} the container still animates itself by default`, async () => {
		const win = boot(src, { ims_enable: 'yes', ims_preset: 'fade_up', ims_easing: 'linear', ims_smoothness: { size: 0 } }, { top: 700 });
		await wait(120);
		assert.notEqual(win.document.getElementById('host').style.opacity, '');
		assert.equal(win.document.querySelectorAll('.ims-child').length, 0);
	});
}

test('magic scroll children: the controls exist for containers only', () => {
	const php = read('extensions/extend-container.php');
	assert.match(php, /'ims_target'/);
	assert.match(php, /'ims_child_lag'/);
	assert.match(php, /'ims_child_selector'/);
	assert.match(php, /\$is_container/);
});
