'use strict';

/**
 * Plain Tabs and Pull Quote.
 *
 * Plain Tabs has a script, so its behaviour (open tab, click, hover, keyboard, #anchor) runs in
 * jsdom for the readable source and the minified build. Pull Quote is pure CSS, so its checks
 * guard the wiring and the markup rules the layouts depend on.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const { ROOT, read } = require('./helpers');

const both = (dir, name, ext) => [`assets/${dir}/${name}.${ext}`, `assets/${dir}/${name}.min.${ext}`];

const norm = (css) => css
	.replace(/\/\*[\s\S]*?\*\//g, '')
	.replace(/\s+/g, ' ')
	.replace(/\s*([{};:,])\s*/g, '$1')
	.replace(/;\}/g, '}')
	.replace(/::(before|after)/g, ':$1')
	.trim();

/* ------------------------------------------------------------------ */
/* Wiring                                                              */
/* ------------------------------------------------------------------ */

test('Plain Tabs and Pull Quote are registered with their own name, stylesheet and minified build', () => {
	const loader = read('includes/class-assets-loader.php');
	const cases = [
		{ file: 'plain-tabs', cls: 'Elementor_Plain_Tabs_Widget', name: 'imagint_plain_tabs', handle: 'plain-tabs-style', css: 'assets/plain-tabs/plain-tabs.css' },
		{ file: 'pull-quote', cls: 'Elementor_Pull_Quote_Widget', name: 'imagint_pull_quote', handle: 'pull-quote-style', css: 'assets/pull-quote/pull-quote.css' },
	];
	for (const c of cases) {
		const php = read(`widgets/${c.file}-widget.php`);
		assert.match(php, new RegExp(`class ${c.cls} extends Imagint_Base_Widget`), c.cls);
		assert.match(php, new RegExp(`return '${c.name}';`), `${c.file} widget name`);
		assert.match(php, new RegExp(`return array\\( '${c.handle}' \\);`), `${c.file} style dependency`);
		assert.match(loader, new RegExp(`'${c.handle}'\\s*=>\\s*array\\(\\s*'src'\\s*=>\\s*'${c.css.replace(/[/.]/g, '\\$&')}'`), `${c.handle} in the assets loader`);
		assert.ok(fs.existsSync(path.join(ROOT, c.css)), `${c.file} stylesheet`);
		assert.ok(fs.existsSync(path.join(ROOT, c.css.replace(/\.css$/, '.min.css'))), `${c.file} minified build`);
	}
	// Plain Tabs has a script, Pull Quote does not.
	assert.match(read('widgets/plain-tabs-widget.php'), /return array\( 'plain-tabs-script' \);/);
	assert.match(loader, /'plain-tabs-script'\s*=>\s*array\(\s*'src'\s*=>\s*'assets\/plain-tabs\/plain-tabs\.js'/);
	assert.doesNotMatch(read('widgets/pull-quote-widget.php'), /get_script_depends/);
	for (const f of both('plain-tabs', 'plain-tabs', 'js')) assert.ok(fs.existsSync(path.join(ROOT, f)), f);
});

test('Plain Tabs and Pull Quote are listed on the Widgets page, in the Content filter and in the help', () => {
	const admin = read('includes/class-admin-menu.php');
	const help = read('includes/class-widget-help.php');
	for (const slug of ['plain-tabs-widget', 'pull-quote-widget']) {
		assert.match(admin, new RegExp(`'${slug}'\\s*=>\\s*array\\(`), `${slug} in the admin list`);
		assert.match(admin, new RegExp(`'content'\\s*=>\\s*array\\([^)]*'${slug}'`), `${slug} in the Content filter`);
		assert.match(help, new RegExp(`'${slug}'\\s*=>\\s*array\\(`), `${slug} in the help`);
	}
});

/* ------------------------------------------------------------------ */
/* Plain Tabs: markup and styles                                       */
/* ------------------------------------------------------------------ */

test('Plain Tabs: tab buttons, tablist, tabpanel roles, an unused panel is hidden and keys are wired', () => {
	const php = read('widgets/plain-tabs-widget.php');
	assert.match(php, /role="tablist"/);
	assert.match(php, /<button type="button" class="imagint-ptabs__tab/);
	assert.match(php, /role="tab"/);
	assert.match(php, /role="tabpanel"/);
	assert.match(php, /aria-selected=/);
	assert.match(php, /aria-controls=/);
	assert.match(php, /aria-labelledby=/);
	assert.match(php, /\? '0' : '-1'/, 'only the open tab is in the tab order');
	assert.match(php, /\? '' : ' hidden'/, 'panels that are not open start hidden');
	for (const key of ['items', 'title', 'title_icon', 'source', 'content', 'template_id', 'open_default', 'item_id', 'look', 'align', 'fill', 'layout', 'trigger', 'animation', 'icon_position', 'use_hash']) {
		assert.match(php, new RegExp(`'${key}'`), `control ${key}`);
	}
	for (const look of ['underline', 'pill', 'outline', 'text']) {
		assert.match(php, new RegExp(`'${look}'\\s*=>\\s*__\\(`), `look ${look}`);
	}
	assert.match(php, /static \$rendering/, 'a template that holds this widget cannot loop');
});

test('Plain Tabs: every tab colour is a variable, so a colour you choose beats the look and the theme', () => {
	const php = read('widgets/plain-tabs-widget.php');
	for (const v of ['color', 'bg', 'border', 'color-h', 'bg-h', 'border-h', 'color-a', 'bg-a', 'border-a']) {
		assert.match(php, new RegExp(`--imagint-ptabs-${v}: \\{\\{VALUE\\}\\};`), `variable ${v} is set by a control`);
	}
	for (const file of both('plain-tabs', 'plain-tabs', 'css')) {
		const css = norm(read(file));
		assert.match(css, /\.imagint-ptabs \.imagint-ptabs__tab\{[^}]*background:var\(--imagint-ptabs-bg\)/, `${file}: normal`);
		assert.match(css, /\.imagint-ptabs \.imagint-ptabs__tab\[aria-selected="?true"?\]\{[^}]*color:var\(--imagint-ptabs-color-a\)/, `${file}: active`);
		assert.match(css, /\.imagint-ptabs--underline \.imagint-ptabs__tab\[aria-selected="?true"?\]:after\{transform:scaleX\(1\)\}/, `${file}: underline grows`);
		assert.match(css, /\.imagint-ptabs__panel\[hidden\]\{display:none\}/, `${file}: hidden panel`);
		assert.match(css, /\.imagint-ptabs\.is-ready\.imagint-ptabs--anim-fade \.imagint-ptabs__panel\.is-active\{animation:/, `${file}: fade waits for the script`);
		assert.match(css, /@media ?\(prefers-reduced-motion:reduce\)/, `${file}: reduced motion`);
	}
	// The hover rule must come before the active rule, so the open tab keeps its colours under the pointer.
	const css = norm(read('assets/plain-tabs/plain-tabs.css'));
	assert.ok(css.indexOf('.imagint-ptabs .imagint-ptabs__tab:hover') < css.indexOf('.imagint-ptabs .imagint-ptabs__tab[aria-selected="true"]{'), 'hover before active');
});

/* ------------------------------------------------------------------ */
/* Plain Tabs: behaviour                                               */
/* ------------------------------------------------------------------ */

const TABS = (opts = {}) => `
<div class="elementor-widget" id="w">
<div class="imagint-ptabs imagint-ptabs--underline" data-trigger="${opts.trigger || 'click'}" data-hash="${opts.hash || 'no'}">
  <div class="imagint-ptabs__nav" role="tablist">
    <button type="button" class="imagint-ptabs__tab is-active" role="tab" id="t1" aria-selected="true" aria-controls="p1" tabindex="0" data-anchor="one">One</button>
    <button type="button" class="imagint-ptabs__tab" role="tab" id="t2" aria-selected="false" aria-controls="p2" tabindex="-1" data-anchor="two">Two</button>
    <button type="button" class="imagint-ptabs__tab" role="tab" id="t3" aria-selected="false" aria-controls="p3" tabindex="-1">Three</button>
  </div>
  <div class="imagint-ptabs__panels">
    <div class="imagint-ptabs__panel is-active" role="tabpanel" id="p1" aria-labelledby="t1" tabindex="0"><div class="imagint-ptabs__body">A</div></div>
    <div class="imagint-ptabs__panel" role="tabpanel" id="p2" aria-labelledby="t2" tabindex="0" hidden><div class="imagint-ptabs__body">B</div></div>
    <div class="imagint-ptabs__panel" role="tabpanel" id="p3" aria-labelledby="t3" tabindex="0" hidden><div class="imagint-ptabs__body">C</div></div>
  </div>
</div>
</div>`;

function boot(src, html, hash) {
	const url = 'https://example.test/' + (hash ? '#' + hash : '');
	const dom = new JSDOM(`<body>${html}</body>`, { url, runScripts: 'outside-only', pretendToBeVisual: true });
	const win = dom.window;
	win.eval(read('node_modules/jquery/dist/jquery.js'));
	const actions = {};
	win.elementorFrontend = { hooks: { addAction: (name, cb) => { actions[name] = cb; } } };
	win.eval(read(src));
	const run = () => actions['frontend/element_ready/imagint_plain_tabs.default'](win.jQuery(win.document.getElementById('w')));
	run();
	return new Promise((resolve) => setTimeout(() => resolve({ win, run }), 30));
}

const click = (win, el) => el.dispatchEvent(new win.MouseEvent('click', { bubbles: true, cancelable: true }));
const key = (win, el, k) => el.dispatchEvent(new win.KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true }));
const state = (win) => [...win.document.querySelectorAll('.imagint-ptabs__tab')].map((t) => t.getAttribute('aria-selected') + ':' + t.getAttribute('tabindex'));
const hiddenFlags = (win) => [...win.document.querySelectorAll('.imagint-ptabs__panel')].map((p) => p.hasAttribute('hidden'));

for (const src of both('plain-tabs', 'plain-tabs', 'js')) {
	const label = src.endsWith('.min.js') ? 'min' : 'source';

	test(`plain tabs: the first tab is open, a click opens another and hides the rest (${label})`, async () => {
		const { win } = await boot(src, TABS());
		assert.deepEqual(state(win), ['true:0', 'false:-1', 'false:-1']);
		assert.deepEqual(hiddenFlags(win), [false, true, true]);
		assert.ok(win.document.querySelector('.imagint-ptabs').classList.contains('is-ready'), 'ready class lets the animation run');

		const tabs = win.document.querySelectorAll('.imagint-ptabs__tab');
		click(win, tabs[2]);
		assert.deepEqual(state(win), ['false:-1', 'false:-1', 'true:0']);
		assert.deepEqual(hiddenFlags(win), [true, true, false]);
		assert.ok(tabs[2].classList.contains('is-active'));
		assert.ok(!tabs[0].classList.contains('is-active'));
		assert.ok(win.document.getElementById('p3').classList.contains('is-active'));
	});

	test(`plain tabs: arrow keys wrap round, Home and End jump, and focus follows (${label})`, async () => {
		const { win } = await boot(src, TABS());
		const tabs = win.document.querySelectorAll('.imagint-ptabs__tab');

		key(win, tabs[0], 'ArrowRight');
		assert.deepEqual(state(win), ['false:-1', 'true:0', 'false:-1']);
		assert.equal(win.document.activeElement, tabs[1]);

		key(win, tabs[1], 'End');
		assert.equal(tabs[2].getAttribute('aria-selected'), 'true');

		key(win, tabs[2], 'ArrowRight');
		assert.equal(tabs[0].getAttribute('aria-selected'), 'true', 'wraps to the first tab');

		key(win, tabs[0], 'ArrowLeft');
		assert.equal(tabs[2].getAttribute('aria-selected'), 'true', 'wraps to the last tab');

		key(win, tabs[2], 'Home');
		assert.equal(tabs[0].getAttribute('aria-selected'), 'true');
	});

	test(`plain tabs: a #anchor in the address opens that tab (${label})`, async () => {
		const { win } = await boot(src, TABS(), 'two');
		assert.deepEqual(state(win), ['false:-1', 'true:0', 'false:-1']);
		assert.deepEqual(hiddenFlags(win), [true, false, true]);
	});

	test(`plain tabs: the address changes only when "Update The Address" is on (${label})`, async () => {
		let r = await boot(src, TABS({ hash: 'no' }));
		click(r.win, r.win.document.getElementById('t2'));
		assert.equal(r.win.location.hash, '');

		r = await boot(src, TABS({ hash: 'yes' }));
		click(r.win, r.win.document.getElementById('t2'));
		assert.equal(r.win.location.hash, '#two');
		click(r.win, r.win.document.getElementById('t3'));
		assert.equal(r.win.location.hash, '#two', 'a tab with no anchor leaves the address alone');
	});

	test(`plain tabs: on hover the tab opens, and it is only started once (${label})`, async () => {
		const { win, run } = await boot(src, TABS({ trigger: 'hover' }));
		const tabs = win.document.querySelectorAll('.imagint-ptabs__tab');
		tabs[1].dispatchEvent(new win.MouseEvent('mouseenter', { bubbles: false }));
		assert.equal(tabs[1].getAttribute('aria-selected'), 'true');

		// Starting the same widget again must not add a second set of listeners.
		run();
		let shown = 0;
		win.jQuery(win.document.getElementById('p3')).on('imagint:tab-shown', () => { shown += 1; });
		click(win, tabs[2]);
		assert.equal(shown, 1);
	});

	test(`plain tabs: a click does not open anything on a click-only widget when hovering (${label})`, async () => {
		const { win } = await boot(src, TABS({ trigger: 'click' }));
		const tabs = win.document.querySelectorAll('.imagint-ptabs__tab');
		tabs[1].dispatchEvent(new win.MouseEvent('mouseenter', { bubbles: false }));
		assert.equal(tabs[0].getAttribute('aria-selected'), 'true');
	});
}

/* ------------------------------------------------------------------ */
/* Pull Quote                                                          */
/* ------------------------------------------------------------------ */

test('Pull Quote: a real figure, blockquote and figcaption, the name is a <cite> and the source goes in cite=', () => {
	const php = read('widgets/pull-quote-widget.php');
	assert.match(php, /<figure class="/);
	assert.match(php, /<blockquote class="imagint-pquote__quote"/);
	assert.match(php, /<figcaption class="imagint-pquote__author">/);
	assert.match(php, /<cite class="imagint-pquote__name/);
	assert.match(php, /' cite="' \. esc_url\( \$settings\['source_url'\]\['url'\] \)/);
	assert.match(php, /aria-hidden="true">&ldquo;<\/div>/, 'the typographic mark is hidden from screen readers');
	for (const key of ['quote', 'source_url', 'show_author', 'author_name', 'author_role', 'author_link', 'author_image', 'author_position', 'dash', 'look', 'bar_side', 'align', 'max_width', 'mark_type', 'mark_icon', 'mark_position', 'quote_tag', 'accent_color', 'box_bg', 'box_padding']) {
		assert.match(php, new RegExp(`'${key}'`), `control ${key}`);
	}
	for (const look of ['bar', 'centered', 'card', 'display']) {
		assert.match(php, new RegExp(`'${look}'\\s*=>\\s*__\\(`), `style ${look}`);
	}
});

test('Pull Quote: the quote text is cleaned, and an empty quote prints nothing', () => {
	const php = read('widgets/pull-quote-widget.php');
	assert.match(php, /nl2br\( wp_kses\( \$quote, self::allowed_inline_html\(\) \) \)/);
	assert.match(php, /if \( '' === \$quote \) \{\s*return;\s*\}/);
	assert.doesNotMatch(php, /<script/);
	// Only a few inline tags are allowed.
	assert.doesNotMatch(php.slice(php.indexOf('allowed_inline_html()'), php.indexOf('link_attributes')), /'(script|iframe|style|img)'/);
});

test('Pull Quote: the styles and their rules are in the source and the minified build', () => {
	for (const file of both('pull-quote', 'pull-quote', 'css')) {
		const css = norm(read(file));
		assert.match(css, /\.imagint-pquote--bar\{[^}]*border-left:var\(--imagint-pquote-rule\) solid var\(--imagint-pquote-accent\)/, `${file}: bar`);
		assert.match(css, /\.imagint-pquote--bar\.imagint-pquote--bar-right\{[^}]*border-right:/, `${file}: bar on the right`);
		assert.match(css, /\.imagint-pquote--display\{[^}]*border-top:[^}]*border-bottom:/, `${file}: two lines`);
		assert.match(css, /\.imagint-pquote--author-above \.imagint-pquote__author\{order:-1/, `${file}: author above`);
		assert.match(css, /\.imagint-pquote--mark-behind \.imagint-pquote__mark\{[^}]*height:0/, `${file}: faint mark takes no room`);
		assert.match(css, /\.imagint-pquote__quote\{[^}]*quotes:none/, `${file}: the theme's own quote marks are switched off`);
		assert.match(css, /\.imagint-pquote__name--dash:before\{content:"(\\+2014|\u2014)/, `${file}: dash`);
	}
});
