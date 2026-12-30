'use strict';

/**
 * Style kit: an empty kit prints nothing, filled values become :root variables
 * (hover and text-on-button worked out), bad values are dropped, and every
 * shop widget stylesheet reads the variables with its old value as fallback.
 * The PHP part runs through the php command line and is skipped without it.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { spawnSync } = require('child_process');
const path = require('path');
const { ROOT, read } = require('./helpers');

function phpCss(settings) {
	const code = `
define('ABSPATH', '/');
function sanitize_hex_color($c){ return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', (string)$c) ? $c : ''; }
require ${JSON.stringify(path.join(ROOT, 'includes/class-style-kit.php'))};
echo Imagint_Style_Kit::css(json_decode(${JSON.stringify(JSON.stringify(settings))}, true));`;
	return spawnSync('php', ['-r', code], { encoding: 'utf8' });
}

test('style kit: empty kit prints nothing', (t) => {
	const r = phpCss({});
	if (r.error) return t.skip('php is not installed');
	assert.equal(r.stdout, '');
});

test('style kit: values become variables, hover and button text are worked out', (t) => {
	const r = phpCss({ sk_primary: '#0000ff', sk_radius: '12', sk_shadow: 'soft', sk_accent: '#e11d48' });
	if (r.error) return t.skip('php is not installed');
	assert.match(r.stdout, /--imagint-primary:#0000ff;/);
	assert.match(r.stdout, /--imagint-primary-hover:#0000(e0|df);/);
	assert.match(r.stdout, /--imagint-on-primary:#ffffff;/);
	assert.match(r.stdout, /--imagint-radius:12px;/);
	assert.match(r.stdout, /--imagint-shadow:0 2px 8px/);
	assert.match(r.stdout, /--imagint-accent:#e11d48;/);
});

test('style kit: a light main colour gets dark button text, and a chosen text colour is kept', (t) => {
	let r = phpCss({ sk_primary: '#ffee00' });
	if (r.error) return t.skip('php is not installed');
	assert.match(r.stdout, /--imagint-on-primary:#111827;/);
	r = phpCss({ sk_primary: '#ffee00', sk_on_primary: '#000000' });
	assert.match(r.stdout, /--imagint-on-primary:#000000;/);
});

test('style kit: bad colours, huge radius and unknown shadows are dropped or clamped', (t) => {
	const r = phpCss({ sk_primary: 'red; } body { display:none', sk_radius: '999', sk_shadow: 'x' });
	if (r.error) return t.skip('php is not installed');
	assert.doesNotMatch(r.stdout, /primary/);
	assert.doesNotMatch(r.stdout, /display/);
	assert.match(r.stdout, /--imagint-radius:40px;/);
	assert.doesNotMatch(r.stdout, /shadow/);
});

test('style kit: the shop widget stylesheets read the variables', () => {
	const files = {
		'assets/add-to-cart/add-to-cart.css': ['--imagint-primary', '--imagint-radius'],
		'assets/bought-together/fbt.css': ['--imagint-primary', '--imagint-surface', '--imagint-border', '--imagint-shadow'],
		'assets/compare/compare.css': ['--imagint-primary', '--imagint-surface', '--imagint-shadow'],
		'assets/quick-view/quick-view.css': ['--imagint-primary', '--imagint-surface', '--imagint-radius'],
		'assets/product-cards/product-cards.css': ['--imagint-primary', '--imagint-surface', '--imagint-radius'],
		'assets/wishlist/wishlist.css': ['--imagint-accent', '--imagint-primary', '--imagint-text'],
		'assets/mini-cart/mini-cart.css': ['--imagint-accent', '--imagint-primary'],
		'assets/product-data/product-data.css': ['--imagint-accent'],
	};
	for (const [file, vars] of Object.entries(files)) {
		const css = read(file);
		for (const v of vars) {
			assert.ok(css.includes(`var(${v},`), `${file} should read ${v} with a fallback`);
		}
	}
});

test('style kit: saved and printed by the plugin', () => {
	assert.match(read('includes/class-elementor-addon.php'), /Imagint_Style_Kit::init\(\)/);
	assert.match(read('includes/class-admin-menu.php'), /sk_present/);
	assert.match(read('includes/class-settings-transfer.php'), /case 'sk_primary'/);
});
