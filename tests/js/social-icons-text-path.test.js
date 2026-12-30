'use strict';

/**
 * Social Icons and Text Path.
 *
 * Both are pure CSS / SVG (no script), so there is no DOM behaviour to run here. These checks
 * guard the wiring that is easy to break: widget names, stylesheet registration, the minified
 * builds, the admin listing, and the rules the layouts depend on.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { ROOT, read } = require('./helpers');

const both = (dir, name) => [`assets/${dir}/${name}.css`, `assets/${dir}/${name}.min.css`];

const norm = (css) => css
	.replace(/\/\*[\s\S]*?\*\//g, '')
	.replace(/\s+/g, ' ')
	.replace(/\s*([{};:,])\s*/g, '$1')
	.replace(/;\}/g, '}')
	.replace(/::after/g, ':after')
	.replace(/(\W)0\.(\d)/g, '$1.$2')
	.trim();

test('Social Icons and Text Path are registered with their own name, stylesheet and no script', () => {
	const loader = read('includes/class-assets-loader.php');
	const cases = [
		{ file: 'social-icons', cls: 'Elementor_Social_Icons_Widget', name: 'imagint_social_icons', handle: 'social-icons-style', css: 'assets/social-icons/social-icons.css' },
		{ file: 'text-path', cls: 'Elementor_Text_Path_Widget', name: 'imagint_text_path', handle: 'text-path-style', css: 'assets/text-path/text-path.css' },
	];
	for (const c of cases) {
		const php = read(`widgets/${c.file}-widget.php`);
		assert.match(php, new RegExp(`class ${c.cls} extends Imagint_Base_Widget`), c.cls);
		assert.match(php, new RegExp(`return '${c.name}';`), `${c.file} widget name`);
		assert.match(php, new RegExp(`return array\\( '${c.handle}' \\);`), `${c.file} style dependency`);
		assert.doesNotMatch(php, /get_script_depends/, `${c.file} should not load a script`);
		assert.match(loader, new RegExp(`'${c.handle}'\\s*=>\\s*array\\(\\s*'src'\\s*=>\\s*'${c.css.replace(/[/.]/g, '\\$&')}'`), `${c.handle} in the assets loader`);
		assert.ok(fs.existsSync(path.join(ROOT, c.css)), `${c.file} stylesheet`);
		assert.ok(fs.existsSync(path.join(ROOT, c.css.replace(/\.css$/, '.min.css'))), `${c.file} minified build`);
	}
});

test('Social Icons: brand colour comes from --sic-brand, and the three colour modes and shapes exist', () => {
	for (const file of both('social-icons', 'social-icons')) {
		const css = norm(read(file));
		assert.match(css, /\.sic--mode-brand_fill \.sic-icon\{[^}]*background-color:var\(--sic-brand/, `${file}: filled brand colour`);
		assert.match(css, /\.sic--mode-brand_icon \.sic-icon\{[^}]*color:var\(--sic-brand/, `${file}: icon-only brand colour`);
		assert.match(css, /\.sic--shape-circle \.sic-icon\{[^}]*border-radius:50%/, `${file}: circle`);
		assert.match(css, /\.sic--names-bottom \.sic-item\{[^}]*flex-direction:column/, `${file}: names under the icon`);
		assert.match(css, /prefers-reduced-motion:reduce/, `${file}: reduced motion`);
	}
	const php = read('widgets/social-icons-widget.php');
	for (const key of ['items', 'network', 'wa_number', 'wa_message', 'link', 'label', 'custom_icon', 'align', 'icon_shape', 'show_label', 'label_position', 'hover_effect', 'color_mode', 'icon_size', 'box_size', 'gap']) {
		assert.match(php, new RegExp(`'${key}'`), `control ${key}`);
	}
	assert.match(php, /'--sic-brand:'/, 'brand colour is set per icon');
	assert.match(php, /elementor-repeater-item-/, 'per-item colours need the repeater class');
});

test('Social Icons: a link with no URL is skipped on the live site and an icon opens the right link type', () => {
	const php = read('widgets/social-icons-widget.php');
	assert.match(php, /if \( ! \$is_edit \) \{\s*continue;\s*\}/);
	assert.match(php, /'https:\/\/wa\.me\/'/);
	assert.match(php, /'tel:'/);
	assert.match(php, /'mailto:'/);
	assert.match(php, /'noopener'/);
});

test('Text Path: one SVG, the curve in <defs>, text on a <textPath> that references it', () => {
	const php = read('widgets/text-path-widget.php');
	assert.match(php, /<defs>/);
	assert.match(php, /<textPath href="#<\?php echo esc_attr\( \$path_id \); \?>" startOffset=/);
	assert.match(php, /\+\+self::\$printed;/, 'every printed widget gets a unique path id');
	for (const key of ['text', 'link', 'repeat', 'separator', 'shape', 'custom_path', 'custom_box', 'align', 'offset', 'show_guide', 'spin', 'spin_duration', 'spin_pause', 'font_size']) {
		assert.match(php, new RegExp(`'${key}'`), `control ${key}`);
	}
	for (const shape of ['wave', 'arch', 'smile', 'circle', 'circle_inside', 'custom']) {
		assert.match(php, new RegExp(`'${shape}'\\s*=>\\s*array\\(`), `shape ${shape}`);
	}
});

test('Text Path: custom path data and viewBox are cleaned, and a circle wraps its offset', () => {
	const php = read('widgets/text-path-widget.php');
	assert.match(php, /preg_replace\( '\/\[\^MmLlHhVvCcSsQqTtAaZz0-9eE\.,\+\\-\\s\]\/'/, 'path data keeps command letters and numbers only');
	assert.match(php, /4 !== count\( \$parts \)/, 'a viewBox has four numbers');
	assert.match(php, /fmod\( fmod\( \$at, 100 \) \+ 100, 100 \)/, 'a closed path wraps round');
});

test('Text Path: the circle can turn, can pause on hover, and stays still for reduced motion', () => {
	for (const file of both('text-path', 'text-path')) {
		const css = norm(read(file));
		assert.match(css, /\.itp--spin-cw \.itp-svg\{animation:itp-spin var\(--itp-dur\) linear infinite\}/, `${file}: clockwise`);
		assert.match(css, /\.itp--spin-ccw \.itp-svg\{animation:itp-spin var\(--itp-dur\) linear infinite reverse\}/, `${file}: counter-clockwise`);
		assert.match(css, /\.itp--pause:hover \.itp-svg\{animation-play-state:paused\}/, `${file}: pause`);
		assert.match(css, /@keyframes itp-spin\{/, `${file}: keyframes`);
		assert.match(css, /@media ?\(prefers-reduced-motion:reduce\)\{\.itp \.itp-svg\{animation:none\}/, `${file}: reduced motion`);
		assert.match(css, /\.itp-text\{[^}]*white-space:pre/, `${file}: spaces between repeats are kept`);
		assert.match(css, /\.itp-svg\{[^}]*overflow:visible/, `${file}: glyphs may leave the drawing`);
	}
});

test('Social Icons and Text Path are listed on the Widgets page, in the right filter group and in the help', () => {
	const admin = read('includes/class-admin-menu.php');
	const help = read('includes/class-widget-help.php');
	assert.match(admin, /'social-icons-widget'\s*=>\s*array\(/);
	assert.match(admin, /'text-path-widget'\s*=>\s*array\(/);
	assert.match(admin, /'nav'\s*=>\s*array\([^)]*'social-icons-widget'/);
	assert.match(admin, /'content'\s*=>\s*array\([^)]*'text-path-widget'/);
	assert.match(help, /'social-icons-widget'\s*=>\s*array\(/);
	assert.match(help, /'text-path-widget'\s*=>\s*array\(/);
});
