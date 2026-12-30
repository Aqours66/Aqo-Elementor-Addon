'use strict';

/**
 * Housekeeping checks that catch drift: version numbers that disagree, minified
 * files older than their source, and the reduced-motion rule going missing.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { spawnSync } = require('child_process');
const { ROOT, read } = require('./helpers');

test('plugin header, constant, package.json, composer.json and .pot share one version', () => {
	const php = read('elementor-addon.php');
	const header = /^\s*\*\s*Version:\s*(\S+)/m.exec(php);
	const constant = /define\(\s*'ELEMENTOR_ADDON_VERSION',\s*'([^']+)'/.exec(php);
	const pot = /Project-Id-Version: Elementor Addon (\S+?)\\n/.exec(read('languages/elementor-addon.pot'));

	assert.ok(header && constant && pot, 'could not find all version strings');
	const expected = header[1];
	assert.equal(constant[1], expected, 'ELEMENTOR_ADDON_VERSION');
	assert.equal(JSON.parse(read('package.json')).version, expected, 'package.json');
	assert.equal(JSON.parse(read('composer.json')).version, expected, 'composer.json');
	assert.equal(pot[1], expected, 'languages/elementor-addon.pot (run npm run i18n)');
});

test('minified assets are up to date (npm run check)', (t) => {
	try {
		require.resolve('esbuild', { paths: [ROOT] });
	} catch (e) {
		return t.skip('esbuild is not installed (run npm install)');
	}
	const r = spawnSync(process.execPath, ['scripts/build-assets.js', 'check'], { cwd: ROOT, encoding: 'utf8' });
	assert.equal(r.status, 0, r.stderr || r.stdout);
});

test('search form turns its transitions off for reduced motion', () => {
	for (const file of ['assets/search-form/search-form.css', 'assets/search-form/search-form.min.css']) {
		const css = read(file);
		assert.match(css, /prefers-reduced-motion:\s*reduce/, file);
		assert.match(css, /transition:\s*none/, file);
	}
});

test('the three marquee/orbit widgets keep a per-device Direction control', () => {
	for (const file of ['logo-marquee', 'text-marquee', 'circular-orbit']) {
		const php = read(`widgets/${file}-widget.php`);
		assert.match(php, /add_responsive_control\(\s*'direction'/, file);
	}
});

test('every widget file is listed in the admin, and has a help box', () => {
	const fs = require('fs');
	const path = require('path');
	const admin = read('includes/class-admin-menu.php');
	const help = read('includes/class-widget-help.php');
	const files = fs.readdirSync(path.join(ROOT, 'widgets')).filter((f) => /-widget\.php$/.test(f));
	for (const f of files) {
		const slug = f.replace(/\.php$/, '');
		assert.ok(admin.includes(`'${slug}'`), `${slug} missing from Admin_Menu::widgets_meta()`);
		assert.ok(help.includes(`'${slug}'`), `${slug} missing from Widget_Help`);
	}
});

test('the product data widgets share one stylesheet and its minified build', () => {
	const fs = require('fs');
	const path = require('path');
	for (const slug of ['price', 'rating', 'sale-badge', 'stock', 'meta']) {
		const php = read(`widgets/product-${slug}-widget.php`);
		assert.match(php, /'product-data-style'/, `${slug} widget needs product-data-style`);
		assert.match(php, /use Imagint_Product_Context;/, `${slug} widget needs the product context`);
	}
	assert.match(read('includes/class-assets-loader.php'), /'product-data-style'\s*=>\s*array\(\s*'src'\s*=>\s*'assets\/product-data\/product-data\.css'/);
	assert.ok(fs.existsSync(path.join(ROOT, 'assets/product-data/product-data.min.css')));
	// Loop Grid and Loop Carousel print product lines in their built-in card, so they load it too.
	for (const w of ['loop-grid', 'loop-carousel']) {
		assert.match(read(`widgets/${w}-widget.php`), /'product-data-style'/, w);
	}
});

test('countdown timer can count to a product sale end, and ships the editor preview styles', () => {
	const php = read('widgets/countdown-timer-widget.php');
	assert.match(php, /use Imagint_Product_Context;/, 'needs the product context');
	assert.match(php, /'sale'\s*=>\s*__\(/, 'needs the Sale end date type');
	assert.match(php, /register_product_source_controls\(\s*array\(\s*'mode'\s*=>\s*'sale'\s*\)\s*\)/, 'product section only for the sale type');
	assert.match(php, /Imagint_Product_Data::sale_end_timestamp\(/);
	assert.match(read('includes/class-product-data.php'), /public static function sale_end_timestamp\(/);
	for (const file of ['countdown-timer.css', 'countdown-timer.min.css']) {
		const css = read(`assets/countdown-timer/${file}`);
		assert.match(css, /\.cdt-notice/, `${file} needs the editor notice`);
		assert.match(css, /\.cdt-wrapper--preview/, `${file} needs the faded preview`);
	}
});

test('the current version has release notes for the Dashboard', () => {
	const version = /^\s*\*\s*Version:\s*(\S+)/m.exec(read('elementor-addon.php'))[1];
	assert.ok(read('includes/changelog.php').includes(`'${version}' => array(`), `add ${version} to includes/changelog.php`);
});
