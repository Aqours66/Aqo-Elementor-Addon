'use strict';

/**
 * Page Transitions (page script): which links get the effect, what a click does, and that a
 * covered page is lifted again. Runs the readable source and the minified build the same way.
 * jsdom cannot navigate, so an attempted navigation shows up as a "not implemented: navigation"
 * error, which is what these tests count.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM, VirtualConsole } = require('jsdom');
const { read } = require('./helpers');

const SOURCES = ['assets/page-transitions/page-transitions.js', 'assets/page-transitions/page-transitions.min.js'];

function boot(src, { cls = 'imagint-pt imagint-pt--fade', cfg = { duration: 150, exclude: '' }, html = '' } = {}) {
	const state = { navigations: 0 };
	const vc = new VirtualConsole();
	vc.on('jsdomError', (e) => {
		if (/navigation/i.test(String(e.message))) {
			state.navigations += 1;
		}
	});
	const dom = new JSDOM(`<html class="${cls}"><body>${html}</body></html>`, {
		url: 'https://example.test/about/',
		runScripts: 'outside-only',
		pretendToBeVisual: true,
		virtualConsole: vc,
	});
	const win = dom.window;
	win.imagintPageTransitions = cfg;
	win.eval(read(src));
	return { win, state };
}

function click(win, el, init = {}) {
	const ev = new win.MouseEvent('click', { bubbles: true, cancelable: true, button: 0, ...init });
	el.dispatchEvent(ev);
	return ev;
}

const wait = (ms) => new Promise((r) => setTimeout(r, ms));

for (const src of SOURCES) {
	test(`${src}: a link to another page closes the cover, stores a flag, then navigates`, async () => {
		const { win, state } = boot(src, { html: '<a id="a" href="/contact/">Contact</a>' });
		const ev = click(win, win.document.getElementById('a'));
		assert.equal(ev.defaultPrevented, true);
		assert.ok(win.document.documentElement.classList.contains('imagint-pt-leave'));
		assert.match(win.sessionStorage.getItem('imagint_pt'), /^\d+$/);
		assert.equal(state.navigations, 0, 'it waits for the cover to close');
		await wait(260);
		assert.equal(state.navigations, 1);
	});

	test(`${src}: links that must load normally are left alone`, () => {
		const html = [
			'<a id="ext" href="https://other.test/page/">x</a>',
			'<a id="blank" href="/x/" target="_blank">x</a>',
			'<a id="hash" href="#team">x</a>',
			'<a id="samehash" href="/about/#team">x</a>',
			'<a id="opt" class="no-transition" href="/x/">x</a>',
			'<a id="attr" data-no-transition href="/x/">x</a>',
			'<a id="admin" href="/wp-admin/edit.php">x</a>',
			'<a id="login" href="/wp-login.php">x</a>',
			'<a id="pdf" href="/files/menu.pdf">x</a>',
			'<a id="img" href="/uploads/photo.JPG">x</a>',
			'<a id="atc" href="/shop/?add-to-cart=12">x</a>',
			'<a id="nonce" href="/cart/?remove_item=abc&_wpnonce=1">x</a>',
			'<a id="dl" href="/x/" download>x</a>',
			'<a id="mail" href="mailto:a@b.test">x</a>',
			'<a id="js" href="javascript:void(0)">x</a>',
			'<a id="lb" href="/p/" data-elementor-open-lightbox="yes">x</a>',
			'<div id="wpadminbar"><a id="bar" href="/wp-admin/">x</a></div>',
			'<a id="skip" class="skipme" href="/x/">x</a>',
		].join('');
		const { win } = boot(src, { html, cfg: { duration: 150, exclude: '.skipme' } });
		for (const id of ['ext', 'blank', 'hash', 'samehash', 'opt', 'attr', 'admin', 'login', 'pdf', 'img', 'atc', 'nonce', 'dl', 'mail', 'js', 'lb', 'bar', 'skip']) {
			const ev = click(win, win.document.getElementById(id));
			assert.equal(ev.defaultPrevented, false, `${id} should not use the effect`);
		}
		assert.equal(win.document.documentElement.classList.contains('imagint-pt-leave'), false);
		assert.equal(win.sessionStorage.getItem('imagint_pt'), null);
	});

	test(`${src}: Ctrl, Cmd, Shift, Alt and a right click are left alone`, () => {
		const { win } = boot(src, { html: '<a id="a" href="/contact/">x</a>' });
		const a = win.document.getElementById('a');
		for (const init of [{ ctrlKey: true }, { metaKey: true }, { shiftKey: true }, { altKey: true }, { button: 2 }]) {
			assert.equal(click(win, a, init).defaultPrevented, false);
		}
	});

	test(`${src}: a click another script already handled is left alone`, () => {
		const { win } = boot(src, { html: '<a id="a" href="/contact/">x</a>' });
		const a = win.document.getElementById('a');
		a.addEventListener('click', (e) => e.preventDefault());
		click(win, a);
		assert.equal(win.document.documentElement.classList.contains('imagint-pt-leave'), false);
	});

	test(`${src}: a page that starts covered is lifted again`, async () => {
		const { win } = boot(src, { cls: 'imagint-pt imagint-pt--slide imagint-pt-in' });
		await wait(120);
		const cl = win.document.documentElement.classList;
		assert.equal(cl.contains('imagint-pt-in'), false);
		assert.ok(cl.contains('imagint-pt-out'));
		await wait(400);
		assert.equal(cl.contains('imagint-pt-out'), false);
	});

	test(`${src}: nothing happens when the head script did not switch the effect on`, () => {
		const { win } = boot(src, { cls: '', html: '<a id="a" href="/contact/">x</a>' });
		assert.equal(click(win, win.document.getElementById('a')).defaultPrevented, false);
	});

	test(`${src}: coming back from the back/forward cache clears the cover`, () => {
		const { win } = boot(src, { html: '<a id="a" href="/contact/">x</a>' });
		click(win, win.document.getElementById('a'));
		assert.ok(win.document.documentElement.classList.contains('imagint-pt-leave'));
		const ev = new win.Event('pageshow');
		ev.persisted = true;
		win.dispatchEvent(ev);
		assert.equal(win.document.documentElement.classList.contains('imagint-pt-leave'), false);
		// ...and a second click works again.
		assert.equal(click(win, win.document.getElementById('a')).defaultPrevented, true);
	});
}
