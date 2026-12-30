#!/usr/bin/env node
/**
 * Build minified assets.
 *
 * For every assets/**\/*.css and *.js (except assets/vendor/ and anything already
 * named *.min.*) this writes a sibling *.min.css / *.min.js next to it.
 *
 * The PHP side (Assets_Loader::src()) serves the .min file unless SCRIPT_DEBUG
 * is on or the .min file does not exist, so the readable sources stay the
 * single source of truth and nothing else needs to change.
 *
 *   npm run build   minify everything that changed
 *   npm run watch   rebuild a file whenever it is saved
 *   npm run clean   delete all generated .min files
 *   npm run check   exit 1 if any .min file is missing or stale (for CI)
 */
'use strict';

const fs   = require('fs');
const path = require('path');
const esbuild = require('esbuild');

const ROOT   = path.resolve(__dirname, '..');
const ASSETS = path.join(ROOT, 'assets');
const SKIP_DIRS = new Set(['vendor', 'node_modules']);

// Conservative target: no syntax newer than what Elementor itself supports.
const TARGET = 'es2017';

function walk(dir, out = []) {
	for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
		const full = path.join(dir, entry.name);
		if (entry.isDirectory()) {
			if (!SKIP_DIRS.has(entry.name)) walk(full, out);
		} else if (/\.(css|js)$/.test(entry.name) && !/\.min\.(css|js)$/.test(entry.name)) {
			out.push(full);
		}
	}
	return out;
}

const minPath = (src) => src.replace(/\.(css|js)$/, '.min.$1');
const rel = (p) => path.relative(ROOT, p).split(path.sep).join('/');

function isStale(src) {
	const min = minPath(src);
	return !fs.existsSync(min) || fs.statSync(min).mtimeMs < fs.statSync(src).mtimeMs;
}

function buildFile(src) {
	const ext = path.extname(src).slice(1);
	const code = fs.readFileSync(src, 'utf8');
	const result = esbuild.transformSync(code, {
		loader: ext,
		minify: true,
		target: TARGET,
		// Keep licence / @preserve banners, drop everything else.
		legalComments: 'inline',
		charset: 'utf8',
		sourcefile: rel(src),
	});
	fs.writeFileSync(minPath(src), result.code);
	return { before: Buffer.byteLength(code), after: Buffer.byteLength(result.code) };
}

const kb = (n) => (n / 1024).toFixed(1) + ' KB';

function build({ force = true } = {}) {
	let before = 0, after = 0, built = 0, failed = 0;
	for (const src of walk(ASSETS)) {
		if (!force && !isStale(src)) continue;
		try {
			const r = buildFile(src);
			before += r.before; after += r.after; built++;
		} catch (e) {
			failed++;
			console.error('\u2717 ' + rel(src) + '\n' + (e.errors ? e.errors.map((x) => '  ' + x.text + ' (line ' + (x.location && x.location.line) + ')').join('\n') : e.message));
		}
	}
	const saved = before ? Math.round((1 - after / before) * 100) : 0;
	console.log('Minified ' + built + ' file(s): ' + kb(before) + ' \u2192 ' + kb(after) + ' (' + saved + '% smaller)' + (failed ? ', ' + failed + ' FAILED' : ''));
	return failed === 0;
}

function clean() {
	let n = 0;
	(function rm(dir) {
		for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
			const full = path.join(dir, entry.name);
			if (entry.isDirectory()) { if (!SKIP_DIRS.has(entry.name)) rm(full); }
			else if (/\.min\.(css|js)$/.test(entry.name)) { fs.unlinkSync(full); n++; }
		}
	})(ASSETS);
	console.log('Removed ' + n + ' generated .min file(s).');
}

function check() {
	const stale = walk(ASSETS).filter(isStale);
	if (stale.length) {
		console.error('Missing or stale minified assets (run `npm run build`):\n' + stale.map((s) => '  ' + rel(s)).join('\n'));
		return false;
	}
	console.log('All minified assets are up to date.');
	return true;
}

function watch() {
	build({ force: false });
	console.log('Watching assets/ for changes\u2026');
	const timers = new Map();
	fs.watch(ASSETS, { recursive: true }, (_evt, name) => {
		if (!name || !/\.(css|js)$/.test(name) || /\.min\.(css|js)$/.test(name) || /^vendor[\\/]/.test(name)) return;
		const src = path.join(ASSETS, name);
		clearTimeout(timers.get(src));
		timers.set(src, setTimeout(() => {
			if (!fs.existsSync(src)) return;
			try {
				const r = buildFile(src);
				console.log('\u2713 ' + rel(src) + ' ' + kb(r.before) + ' \u2192 ' + kb(r.after));
			} catch (e) {
				console.error('\u2717 ' + rel(src) + ': ' + e.message);
			}
		}, 80));
	});
}

const cmd = process.argv[2] || 'build';
if (cmd === 'build') process.exit(build() ? 0 : 1);
else if (cmd === 'watch') watch();
else if (cmd === 'clean') clean();
else if (cmd === 'check') process.exit(check() ? 0 : 1);
else { console.error('Unknown command: ' + cmd); process.exit(2); }
