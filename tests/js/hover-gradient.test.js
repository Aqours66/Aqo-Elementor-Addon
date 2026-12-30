'use strict';

/**
 * Hover Effects and Animated Gradient Background: both are registered in the admin, have a help
 * box and their stylesheet (plus its minified build), and the CSS covers what the controls promise.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('fs');
const path = require('path');
const { ROOT, read } = require('./helpers');

const EXTS = {
	'extend-stagger': { section: 'imagint_isg_section', css: 'assets/stagger/stagger.css', js: 'assets/stagger/stagger.js' },
	'extend-hover-fx': { section: 'imagint_hfx_section', css: 'assets/hover-fx/hover-fx.css' },
	'extend-animated-gradient': { section: 'imagint_iag_section', css: 'assets/animated-gradient/animated-gradient.css' },
};

test('the three animation extensions are listed, have a help box and ship their built assets', () => {
	const admin = read('includes/class-admin-menu.php');
	const help = read('includes/class-widget-help.php');
	for (const [slug, e] of Object.entries(EXTS)) {
		assert.ok(fs.existsSync(path.join(ROOT, 'extensions', slug + '.php')), slug + ' file');
		assert.ok(admin.includes("'" + slug + "'"), slug + ' in the admin list');
		assert.ok(help.includes("'" + slug + "'"), slug + ' help');
		assert.ok(help.includes("'" + e.section + "' "), slug + ' section id in the help map');
		assert.ok(read('extensions/' + slug + '.php').includes("'" + e.section + "'"), slug + ' section id in its file');
		for (const f of [e.css, e.js].filter(Boolean)) {
			assert.ok(fs.existsSync(path.join(ROOT, f.replace(/\.(css|js)$/, '.min.$1'))), f + ' has a minified build');
		}
	}
});

test('hover effects: lift, glow and shine each have a switch, a class and a rule (rules are written by PHP per screen size)', () => {
	const php = read('extensions/extend-hover-fx.php');
	const css = read('assets/hover-fx/hover-fx.css');
	for (const fx of ['lift', 'glow', 'shine']) {
		assert.match(php, new RegExp("'prefix_class' => 'imagint-hfx-" + fx + "-'"));
		assert.match(php, new RegExp('\\.imagint-hfx-' + fx + '-yes%g'));
	}
	assert.match(php, /\(hover: hover\)/, 'mouse only');
	assert.match(php, /prefers-reduced-motion: no-preference/);
	assert.match(css, /@keyframes imagint-hfx-shine/);
	assert.match(css, /prefers-reduced-motion/);
	assert.doesNotMatch(css, /:hover\s*\{/, 'the hover rules are not in the static file any more');
});

test('animated gradient: flow and spin, optional colours, still on phones and for reduced motion', () => {
	const php = read('extensions/extend-animated-gradient.php');
	const css = read('assets/animated-gradient/animated-gradient.css');
	assert.match(php, /'prefix_class'\s*=> 'imagint-iag-style-'/);
	assert.match(php, /'container', 'section'/);
	assert.match(php, /var\(--iag-c4,var\(--iag-c3/, 'colour 4 falls back to colour 3');
	assert.match(php, /imagint-iag-still-mobile-yes/);
	assert.match(php, /prefers-reduced-motion: no-preference/);
	assert.match(css, /@keyframes imagint-iag-flow/);
	assert.match(css, /@keyframes imagint-iag-spin/);
	assert.match(css, /@property --iag-turn/);
});

test('the three extensions each have the Turn Off On Tablet / Mobile switches', () => {
	for (const [file, control, cls] of [['extend-stagger', 'imagint_isg_', 'imagint-isg'], ['extend-hover-fx', 'imagint_hfx_', 'imagint-hfx'], ['extend-animated-gradient', 'imagint_iag_', 'imagint-iag']]) {
		assert.match(read('extensions/' + file + '.php'), new RegExp("Imagint_Device_Switch::add_controls\\(\\s*\\$element,\\s*'" + control + "',\\s*'" + cls + "'"), file);
	}
	assert.match(read('includes/class-elementor-addon.php'), /class-device-switch\.php/);
});
