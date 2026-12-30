/**
 * Imagint Page Transitions: shared-element morph (cross-document View Transitions).
 *
 * The image of a clicked card (product, post, loop item) grows into the main image of the
 * page it opens; Back shrinks it into the card again. Loaded in <head>, because
 * "pagereveal" fires before the first paint.
 *
 * Settings come from window.imagintPageMorph: { main (extra selector), exclude (selector) }.
 * Browsers without cross-document view transitions never get past the first check, so
 * the normal cover effect keeps working there.
 */
(function () {
	'use strict';

	if (typeof window.PageSwapEvent !== 'function') return;
	if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

	var cfg = window.imagintPageMorph || {};
	var NAME = 'imagint-morph';
	var CLICK = 'imagint_morph_click';
	var GO = 'imagint_morph_go';
	var TTL = 6000;
	var CARDS = '[data-morph-card], li.product, .ilg-item, .ilc-card, .imagint-pc__card, .e-loop-item, article';
	var MAIN = [
		'.imagint-morph-target img',
		'img.imagint-morph-target',
		'body.single-product .woocommerce-product-gallery__image img',
		'body.single-product .elementor-widget-theme-post-featured-image img',
		'body.single .imagint-post-image img',
		'body.single .elementor-widget-theme-post-featured-image img',
		'body.single .post-thumbnail img'
	];
	var SKIP_QUERY = /[?&](add-to-cart|remove_item|undo_item|wc-ajax|_wpnonce|action)=/i;

	function norm(url) {
		try {
			var u = new URL(url, window.location.href);
			return u.origin + u.pathname.replace(/\/+$/, '') + u.search;
		} catch (e) {
			return '';
		}
	}

	function query(selector, root) {
		try {
			return (root || document).querySelector(selector);
		} catch (e) {
			return null; // A bad selector in Settings is ignored.
		}
	}

	function matches(el, selector) {
		try {
			return !!selector && el.matches(selector);
		} catch (e) {
			return false;
		}
	}

	function inCard(el) {
		return !!el.closest(CARDS.replace(', article', ''));
	}

	/** The main image of a product / post page. Images inside listing cards do not count. */
	function mainImage() {
		var list = cfg.main ? [cfg.main].concat(MAIN) : MAIN;
		for (var i = 0; i < list.length; i++) {
			var img = query(list[i]);
			if (img && !inCard(img)) return img;
		}
		return null;
	}

	/** The image that goes with a link: only links that are part of a card. */
	function imageFor(a) {
		var card = a.closest(CARDS);
		if (a.matches('.imagint-morph, [data-morph]')) return a.querySelector('img');
		// An <article> that holds the page's main image is the page itself, not a card.
		var main = mainImage();
		if (!card || (main && card.contains(main))) return null;
		return a.querySelector('img') || card.querySelector('img');
	}

	function cardImage(url) {
		var want = norm(url);
		var links = document.querySelectorAll('a[href]');
		for (var i = 0; i < links.length; i++) {
			if (norm(links[i].href) !== want) continue;
			var img = imageFor(links[i]);
			if (img) return img;
		}
		return null;
	}

	function store(key, value) {
		try {
			window.sessionStorage.setItem(key, JSON.stringify(value));
		} catch (e) { /* private mode: no morph */ }
	}

	function take(key) {
		try {
			var data = JSON.parse(window.sessionStorage.getItem(key));
			window.sessionStorage.removeItem(key);
			return data && Date.now() - data.t < TTL ? data : null;
		} catch (e) {
			return null;
		}
	}

	function name(img, transition) {
		img.style.viewTransitionName = NAME;
		var clear = function () { img.style.viewTransitionName = ''; };
		transition.finished.then(clear, clear);
	}

	var clicked = null;

	// Capture phase: runs before the cover effect, which leaves these clicks alone.
	document.addEventListener('click', function (e) {
		clicked = null;
		if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || !e.target.closest) return;
		var a = e.target.closest('a[href]');
		if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download')) return;
		if (a.closest('[data-no-transition], .no-transition') || matches(a, cfg.exclude)) return;
		if (a.matches('.add_to_cart_button, [data-elementor-open-lightbox="yes"]') || SKIP_QUERY.test(a.href)) return;
		var url = new URL(a.href, window.location.href);
		if (url.origin !== window.location.origin || norm(a.href) === norm(window.location.href)) return;
		var img = imageFor(a);
		if (!img) return;
		clicked = { to: norm(a.href), img: img };
		e.imagintMorph = true;
		store(CLICK, { to: clicked.to, t: Date.now() });
	}, true);

	// Old page: choose the element that leaves.
	window.addEventListener('pageswap', function (e) {
		var transition = e.viewTransition;
		if (!transition) return;
		var entry = e.activation && e.activation.entry;
		var to = entry ? norm(entry.url) : '';
		var img = null;
		var kind = 'card';
		var stored = take(CLICK);

		if (stored && clicked && stored.to === to && clicked.to === to) {
			img = clicked.img;
		} else if (e.activation && e.activation.navigationType === 'traverse') {
			img = mainImage();
			kind = img ? 'main' : 'card';
			img = img || cardImage(to);
		}

		if (!img) {
			transition.skipTransition();
			return;
		}
		name(img, transition);
		store(GO, { to: to, kind: kind, t: Date.now() });
	});

	// New page: choose the element that arrives.
	window.addEventListener('pagereveal', function (e) {
		var transition = e.viewTransition;
		var go = take(GO);
		if (!transition) return;
		var activation = window.navigation && window.navigation.activation;
		var from = activation && activation.from ? activation.from.url : '';
		var img = null;
		if (go && go.to === norm(window.location.href)) {
			img = go.kind === 'main' ? cardImage(from) : mainImage();
		}
		if (!img) {
			transition.skipTransition();
			return;
		}
		name(img, transition);
	});
})();
