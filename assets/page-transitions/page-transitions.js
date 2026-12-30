/**
 * Addon Page Transitions (page script).
 *
 * Settings come from window.eaddonPageTransitions: { duration (ms), exclude (CSS selector), flagTtl (ms) }.
 * The head script (extend-page-transitions.php) has already added .eaddon-pt and, when the
 * visitor arrived by clicking a link, .eaddon-pt-in (the page starts covered).
 *
 *  1. Lift the cover (if it is there) as soon as this script runs.
 *  2. On a click on a link to another page of this site: close the cover, remember it in
 *     sessionStorage, then go to the link.
 *  3. When the browser restores the page from its back/forward cache, clear everything.
 *
 * Links that are left alone: other sites, new tabs, downloads, files, #anchors on this page,
 * wp-admin / login / REST, WooCommerce actions (add-to-cart, remove item, nonces), the admin bar,
 * Elementor lightbox links, links with the class "no-transition" or the attribute
 * data-no-transition, anything matching the "Skip these links" selector, and clicks with
 * Ctrl / Cmd / Shift / Alt or a non-left button.
 */
(function () {
	'use strict';

	var cfg = window.eaddonPageTransitions || {};
	var root = document.documentElement;

	if (!root.classList.contains('eaddon-pt')) {
		return; // The head script did not switch it on (reduced motion, or it failed).
	}

	var dur = Math.max(150, parseInt(cfg.duration, 10) || 500);
	var leaving = false;

	/* ---- 1. Lift the cover ---- */
	function lift() {
		if (!root.classList.contains('eaddon-pt-in')) {
			return;
		}
		// Two frames so the covered state has really been painted before it moves.
		window.requestAnimationFrame(function () {
			window.requestAnimationFrame(function () {
				root.classList.remove('eaddon-pt-in');
				root.classList.add('eaddon-pt-out');
				window.setTimeout(function () {
					root.classList.remove('eaddon-pt-out');
				}, dur + 60);
			});
		});
	}
	lift();

	/* ---- 3. Back / forward cache ---- */
	window.addEventListener('pageshow', function (e) {
		if (e.persisted) {
			leaving = false;
			root.classList.remove('eaddon-pt-leave', 'eaddon-pt-in', 'eaddon-pt-out');
		}
	});

	/* ---- 2. Which links get the effect ---- */
	var FILE = /\.(pdf|zip|rar|7z|gz|docx?|xlsx?|pptx?|csv|txt|mp3|mp4|mov|avi|wav|jpe?g|png|gif|webp|avif|svg)$/i;
	var SKIP_PATH = /\/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php)(\/|$)/i;
	var SKIP_QUERY = /(^|&)(add-to-cart|remove_item|undo_item|removed_item|wc-ajax|_wpnonce|action|wishlist|compare)=/i;

	function eligible(a, e) {
		if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
			return false;
		}
		if (!a || !a.href || (a.target && a.target !== '_self') || a.hasAttribute('download')) {
			return false;
		}
		if (a.classList.contains('no-transition') || a.hasAttribute('data-no-transition') || a.closest('[data-no-transition]')) {
			return false;
		}
		if (a.closest('#wpadminbar') || (a.hasAttribute('data-elementor-open-lightbox') && a.getAttribute('data-elementor-open-lightbox') !== 'no')) {
			return false;
		}
		var raw = a.getAttribute('href') || '';
		if (raw.charAt(0) === '#') {
			return false;
		}

		var url;
		try {
			url = new URL(a.href, window.location.href);
		} catch (err) {
			return false;
		}
		if ((url.protocol !== 'http:' && url.protocol !== 'https:') || url.origin !== window.location.origin) {
			return false;
		}
		// Same page, different #anchor (or the very same address).
		if (url.pathname === window.location.pathname && url.search === window.location.search) {
			return false;
		}
		if (SKIP_PATH.test(url.pathname) || FILE.test(url.pathname) || SKIP_QUERY.test(url.search.replace(/^\?/, ''))) {
			return false;
		}
		if (cfg.exclude) {
			try {
				if (a.matches(cfg.exclude)) {
					return false;
				}
			} catch (err2) { /* a bad selector in Settings is ignored */ }
		}
		return true;
	}

	document.addEventListener('click', function (e) {
		if (leaving || !e.target || !e.target.closest) {
			return;
		}
		if (e.eaddonMorph) {
			return; // page-morph.js: this link morphs its image instead of using the cover.
		}
		var a = e.target.closest('a');
		if (!eligible(a, e)) {
			return;
		}

		leaving = true;
		e.preventDefault();

		try {
			window.sessionStorage.setItem('eaddon_pt', String(Date.now()));
		} catch (err) { /* private mode: the page just loads without the reveal */ }

		root.classList.remove('eaddon-pt-in', 'eaddon-pt-out');
		root.classList.add('eaddon-pt-leave');

		var href = a.href;
		window.setTimeout(function () {
			window.location.assign(href);
		}, dur);
	});
	// Bubble phase on purpose: a script that handles the click itself (an AJAX filter, a menu
	// toggle) calls preventDefault first, and then this check sees defaultPrevented and steps aside.
})();
