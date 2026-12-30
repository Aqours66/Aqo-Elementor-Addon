'use strict';

/**
 * Icon List and Price List / Menu.
 *
 * Both are pure CSS (no script), so there is no DOM behaviour to run here. These checks guard
 * the wiring that is easy to break: the widget names, the stylesheet registration, the minified
 * builds, and the CSS rules the layouts depend on (a horizontal Icon List that can turn
 * vertical on tablet / phone, and the baseline-aligned line in the Price List).
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { ROOT, read } = require('./helpers');

const both = (dir, name) => [`assets/${dir}/${name}.css`, `assets/${dir}/${name}.min.css`];

// Same text for the readable file and the minified one: no comments, one space between
// selectors (a descendant combinator stays), none around { } : ; , and ::after = :after.
const norm = (css) => css
	.replace(/\/\*[\s\S]*?\*\//g, '')
	.replace(/\s+/g, ' ')
	.replace(/\s*([{};:,])\s*/g, '$1')
	.replace(/::after/g, ':after')
	.trim();

test('Icon List and Price List are registered with their own name, stylesheet and no script', () => {
	const loader = read('includes/class-assets-loader.php');
	const cases = [
		{ file: 'icon-list', cls: 'Elementor_Icon_List_Widget', name: 'imagint_icon_list', handle: 'icon-list-style', css: 'assets/icon-list/icon-list.css' },
		{ file: 'price-list', cls: 'Elementor_Price_List_Widget', name: 'imagint_price_list', handle: 'price-list-style', css: 'assets/price-list/price-list.css' },
	];
	for (const c of cases) {
		const php = read(`widgets/${c.file}-widget.php`);
		assert.match(php, new RegExp(`class ${c.cls} extends Imagint_Base_Widget`), c.cls);
		assert.match(php, new RegExp(`return '${c.name}';`), `${c.file} widget name`);
		assert.match(php, new RegExp(`return array\\( '${c.handle}' \\);`), `${c.file} style dependency`);
		assert.doesNotMatch(php, /get_script_depends/, `${c.file} should not load a script`);
		assert.match(loader, new RegExp(`'${c.handle}'\\s*=>\\s*array\\(\\s*'src'\\s*=>\\s*'${c.css.replace(/[/.]/g, '\\$&')}'`), `${c.handle} in the assets loader`);
		assert.ok(fs.existsSync(path.join(ROOT, c.css.replace(/\.css$/, '.min.css'))), `${c.file} minified build`);
	}
});

test('Icon List: the connector line is drawn between items and a horizontal list can turn vertical', () => {
	for (const file of both('icon-list', 'icon-list')) {
		const css = norm(read(file));
		assert.match(css, /\.iil--line \.iil-item:not\(:last-child\):after/, `${file}: connector line`);
		// Horizontal rules exist for each "Turn Vertical On" choice, behind the right width.
		assert.match(css, /@media ?\(min-width:0(px)?\)\{\.iil--horizontal\.iil--stack-never /, `${file}: never`);
		assert.match(css, /@media ?\(min-width:768px\)\{\.iil--horizontal\.iil--stack-mobile /, `${file}: phone only`);
		assert.match(css, /@media ?\(min-width:1025px\)\{\.iil--horizontal\.iil--stack-tablet /, `${file}: tablet and phone`);
	}
	const php = read('widgets/icon-list-widget.php');
	for (const key of ['direction', 'stack_on', 'icon_position', 'icon_shape', 'show_line', 'line_color', 'line_style', 'line_width']) {
		assert.match(php, new RegExp(`'${key}'`), `control ${key}`);
	}
	// Icon on the right only applies to a vertical list (the line would hit the text otherwise).
	assert.match(php, /elseif \( isset\( \$settings\['icon_position'\] \) && 'right' === \$settings\['icon_position'\] \)/);
});

test('Icon List: every item gets its repeater class so per-item icon colors apply', () => {
	const php = read('widgets/icon-list-widget.php');
	assert.match(php, /elementor-repeater-item-/);
	assert.match(php, /\{\{WRAPPER\}\} \{\{CURRENT_ITEM\}\} \.iil-icon/);
});

test('Price List: name, flexible line, price on one baseline-aligned row; headings span the columns', () => {
	for (const file of both('price-list', 'price-list')) {
		const css = norm(read(file));
		assert.match(css, /\.ipl-row\{[^}]*align-items:baseline/, `${file}: row aligned on the baseline`);
		assert.match(css, /\.ipl-leader\{[^}]*flex:1 1 auto/, `${file}: line stretches`);
		assert.match(css, /border-bottom:var\(--ipl-leader-w\) var\(--ipl-leader-style\) var\(--ipl-leader-color\)/, `${file}: line style comes from the controls`);
		assert.match(css, /\.ipl-item--heading\{[^}]*grid-column:1 ?\/ ?-1/, `${file}: heading spans every column`);
		assert.match(css, /\.ipl-price\{[^}]*white-space:nowrap/, `${file}: price never wraps`);
	}
});

test('Price List: a row without a price shows no line, and a heading is its own row type', () => {
	const php = read('widgets/price-list-widget.php');
	assert.match(php, /\$has_price = \( '' !== \$price \|\| '' !== \$old_price \);/);
	assert.match(php, /if \( \$has_price \) :\s*\?>\s*<span class="ipl-leader" aria-hidden="true">/);
	assert.match(php, /'heading'\s*=>\s*__\( 'Section heading'/);
	assert.match(php, /'columns'/);
	assert.match(php, /'leader_style'/);
});

test('Icon List and Price List are listed on the Widgets page and in the right filter group', () => {
	const admin = read('includes/class-admin-menu.php');
	assert.match(admin, /'icon-list-widget'\s*=>\s*array\(/);
	assert.match(admin, /'price-list-widget'\s*=>\s*array\(/);
	assert.match(admin, /'content'\s*=>\s*array\([^)]*'icon-list-widget'/);
	assert.match(admin, /'marketing'\s*=>\s*array\([^)]*'price-list-widget'/);
});
