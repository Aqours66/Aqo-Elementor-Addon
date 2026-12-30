'use strict';

/** 3D Tilt: gyroscope on phones and the iOS permission button. */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { JSDOM } = require('jsdom');
const { read } = require('./helpers');

const wait = (ms) => new Promise((r) => setTimeout(r, ms));

function boot(src, { ios = false, answer = 'granted', gyro = true } = {}) {
	const dom = new JSDOM(
		`<body><div id="t" data-imagint-tilt="1" data-imagint-tilt-max="12" data-imagint-tilt-scale="110" data-imagint-tilt-perspective="900" data-imagint-tilt-speed="4" ${gyro ? 'data-imagint-tilt-gyro="yes" data-imagint-tilt-gyro-label="Move me"' : ''}></div></body>`,
		{ url: 'https://example.test/', runScripts: 'outside-only', pretendToBeVisual: true }
	);
	const win = dom.window;
	win.matchMedia = (q) => ({ matches: q === '(pointer: coarse)' });
	win.DeviceOrientationEvent = function () {};
	if (ios) {
		win.DeviceOrientationEvent.requestPermission = () => Promise.resolve(answer);
	}
	win.Element.prototype.getBoundingClientRect = () => ({ left: 0, top: 10, width: 200, height: 100, right: 200, bottom: 110 });
	win.eval(read(src));
	return win;
}

async function move(win, beta, gamma) {
	const e = new win.Event('deviceorientation');
	Object.assign(e, { beta, gamma });
	win.dispatchEvent(e);
	await wait(120);
}

const el = (win) => win.document.getElementById('t');

for (const src of ['assets/tilt/tilt.js', 'assets/tilt/tilt.min.js']) {
	test(`${src}: the phone's movement tilts the element, without zoom`, async () => {
		const win = boot(src);
		await wait(30);
		await move(win, 40, 0);
		await move(win, 40, 15);
		assert.match(el(win).style.transform, /rotateY\(-\d/);
		assert.match(el(win).style.transform, /scale\(1\)/);
		assert.equal(win.document.querySelector('.imagint-tilt-prompt'), null);
	});

	test(`${src}: nothing happens without the gyroscope switch`, async () => {
		const win = boot(src, { gyro: false, ios: true });
		await wait(30);
		await move(win, 40, 0);
		await move(win, 40, 15);
		assert.equal(el(win).style.transform, '');
		assert.equal(win.document.querySelector('.imagint-tilt-prompt'), null);
	});

	test(`${src}: iOS waits for the button, then tilts`, async () => {
		const win = boot(src, { ios: true });
		await wait(30);
		await move(win, 40, 15);
		assert.equal(el(win).style.transform, '');
		const button = win.document.querySelector('.imagint-tilt-prompt button');
		assert.equal(button.textContent, 'Move me');
		button.click();
		await wait(30);
		await move(win, 40, 0);
		await move(win, 40, 15);
		assert.match(el(win).style.transform, /rotateY/);
		assert.equal(win.sessionStorage.getItem('imagint-tilt-motion'), 'granted');
	});

	test(`${src}: iOS "Don't Allow" leaves the element flat`, async () => {
		const win = boot(src, { ios: true, answer: 'denied' });
		await wait(30);
		win.document.querySelector('.imagint-tilt-prompt button').click();
		await wait(30);
		await move(win, 40, 15);
		assert.equal(el(win).style.transform, '');
	});
}
