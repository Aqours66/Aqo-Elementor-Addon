/*
 * Page Preloader (front end).
 *
 * The cover is shown by the class imagint-pl on <html>, which the small script printed in <head>
 * adds before the first paint (and only when the visitor should see the preloader). This file
 *   - moves a progress value (0 to 1) forward while the page loads, for the bar and the counter,
 *   - waits for the window "load" event AND the minimum time,
 *   - gives up after the maximum time, so a slow or broken file never keeps the page covered,
 *   - starts the exit (class imagint-pl-out), then removes the cover and remembers (for this
 *     browser session) that it was shown, when the setting says "once per session".
 *
 * Settings come from window.imagintPreloader = { min, max, once, exitMs }.
 * Other scripts can end it early with: document.dispatchEvent(new Event('imagint-preloader:hide')).
 * When it is gone, document gets the event "imagint-preloader:done".
 */
(function () {
	'use strict';

	var cfg = window.imagintPreloader || {};
	var root = document.documentElement;
	var box = document.getElementById('imagint-preloader');

	if (!box) {
		root.classList.remove('imagint-pl');
		return;
	}

	// The head script did not start it (already seen this session, reduced motion, arrived by a page
	// transition): take the unused markup out of the page.
	if (!root.classList.contains('imagint-pl')) {
		if (box.parentNode) {
			box.parentNode.removeChild(box);
		}
		return;
	}

	function num(v, fallback, lo, hi) {
		var n = parseInt(v, 10);
		if (isNaN(n)) {
			return fallback;
		}
		return Math.max(lo, Math.min(hi, n));
	}

	var minMs = num(cfg.min, 600, 0, 5000);
	var maxMs = num(cfg.max, 6000, 1000, 15000);
	var exitMs = num(cfg.exitMs, 650, 0, 2000);
	var once = !!cfg.once;
	var counter = box.querySelector('[data-imagint-pl-count]');

	var start = Date.now();
	var loaded = document.readyState === 'complete';
	var done = false;
	var progress = 0;
	var timer = null;

	function paint() {
		var shown = Math.round(progress * 100);
		box.style.setProperty('--imagint-pl-p', String(progress));
		if (counter) {
			counter.textContent = String(shown);
		}
	}

	function remove() {
		root.classList.remove('imagint-pl');
		root.classList.remove('imagint-pl-out');
		if (box.parentNode) {
			box.parentNode.removeChild(box);
		}
		if (once) {
			try {
				window.sessionStorage.setItem('imagint_pl', '1');
			} catch (e) {}
		}
		try {
			document.dispatchEvent(new CustomEvent('imagint-preloader:done'));
		} catch (e) {}
	}

	function finish() {
		if (done) {
			return;
		}
		done = true;
		clearInterval(timer);
		progress = 1;
		paint();
		// A short beat so the visitor sees 100% before the exit starts.
		setTimeout(function () {
			root.classList.add('imagint-pl-out');
			setTimeout(remove, exitMs);
		}, 120);
	}

	function ready() {
		return !done && loaded && Date.now() - start >= minMs;
	}

	function tick() {
		if (done) {
			return;
		}
		var elapsed = Date.now() - start;
		// Eases toward 90% while waiting; the last 10% is the real "load" event.
		var sim = Math.min(0.9, 1 - Math.exp(-elapsed / 1200));
		if (sim > progress) {
			progress = sim;
		}
		paint();
		if (ready()) {
			finish();
		}
	}

	if (!loaded) {
		window.addEventListener('load', function () {
			loaded = true;
			if (ready()) {
				finish();
			}
		});
	}

	document.addEventListener('imagint-preloader:hide', function () {
		finish();
	});

	timer = setInterval(tick, 50);
	tick();

	// Longest wait: never keep the page covered.
	setTimeout(finish, maxMs);
})();
