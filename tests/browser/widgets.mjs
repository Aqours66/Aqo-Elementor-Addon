// Loads every widget on a real site. Fails on: hidden widget, JavaScript error, PHP error, broken plugin file.
// WP_PATH=/path/to/wordpress CHROME_PATH=/path/to/chrome npm run test:browser
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import puppeteer from 'puppeteer-core';

const { WP_PATH, CHROME_PATH, WP_CLI = 'wp', ONLY } = process.env;
if (!WP_PATH || !CHROME_PATH) throw new Error('Set WP_PATH and CHROME_PATH.');
const here = fileURLToPath(new URL('.', import.meta.url));
const emptyOk = JSON.parse(readFileSync(here + 'empty-ok.json', 'utf8'));
const seed = (mode) => execFileSync(WP_CLI, [`--path=${WP_PATH}`, 'eval-file', here + 'seed.php'], {
	env: { ...process.env, IMAGINT_BT: mode }, encoding: 'utf8', maxBuffer: 1 << 26,
});

const failures = [];
let browser;
try {
	const line = seed('create').split('\n').find((l) => l.startsWith('WIDGETS:'));
	const widgets = JSON.parse(line.slice(8)).filter((w) => !ONLY || ONLY.split(',').includes(w.name));
	if (!widgets.length) throw new Error('No widgets found. Is the plugin active?');
	browser = await puppeteer.launch({ executablePath: CHROME_PATH, headless: true, args: ['--no-sandbox'] });

	for (const { name, url } of widgets) {
		for (const [size, width] of [['desktop', 1280], ['phone', 390]]) {
			const page = await browser.newPage();
			const bad = [];
			page.on('pageerror', (e) => bad.push('JS error: ' + e.message));
			page.on('dialog', (d) => d.dismiss());
			page.on('response', (r) => {
				if (r.status() >= 400 && r.url().includes('/elementor-addon/')) bad.push(`${r.status()} ${r.url()}`);
			});
			try {
				await page.setViewport({ width, height: 800 });
				const res = await page.goto(url, { waitUntil: 'load', timeout: 30000 });
				if (res.status() >= 400) bad.push('page returned ' + res.status());
				await page.evaluate(() => scrollTo(0, document.body.scrollHeight));
				await new Promise((r) => setTimeout(r, 1200));
				const state = await page.evaluate((n) => {
					if (/Fatal error|critical error on this website/i.test(document.body.innerText)) return 'php';
					const el = document.querySelector('.elementor-widget-' + n);
					if (!el) return 'empty';
					const s = getComputedStyle(el);
					if (el.classList.contains('elementor-invisible') || s.visibility === 'hidden' || s.opacity === '0') return 'hidden';
					const seen = [el, ...el.querySelectorAll('*')].some((c) => {
						const r = c.getBoundingClientRect();
						return r.width > 0 && r.height > 0 && c.checkVisibility({ opacityProperty: true, visibilityProperty: true });
					});
					return seen ? 'ok' : 'empty';
				}, name);
				if (state === 'php') bad.push('PHP error on the page');
				if (state === 'hidden') bad.push('widget is hidden');
				if (state === 'empty' && !emptyOk[name]) bad.push('widget shows nothing (if expected, add it to empty-ok.json with the reason)');
			} catch (e) {
				bad.push(e.message);
			}
			await page.close();
			bad.forEach((b) => failures.push(`${name} [${size}]: ${b}`));
		}
		process.stdout.write('.');
	}
	console.log(`\n${widgets.length} widgets, ${failures.length} failure(s)`);
	failures.forEach((f) => console.log('FAIL ' + f));
} finally {
	if (browser) await browser.close();
	seed('clean');
}
process.exitCode = failures.length ? 1 : 0;
