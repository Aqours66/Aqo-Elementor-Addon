/**
 * Imagint Smooth Scroll.
 *
 * Starts one Lenis instance for the page, with the settings printed by
 * extend-smooth-scroll.php in window.imagintSmoothScroll:
 *   { duration (ms), wheel (percent), touch (bool), anchors (bool), offset (px) }
 *
 *  - Off for visitors who prefer reduced motion.
 *  - Paused while the page cannot scroll (a popup, off-canvas menu or lightbox sets
 *    overflow:hidden on <html> or <body>), and started again when it can.
 *  - #anchor links on the same page glide to their target, minus the offset.
 *  - Any box that must scroll on its own gets the attribute data-lenis-prevent.
 *
 * The instance is available as window.imagintLenis, and the event
 * "imagint-smooth-scroll:ready" is fired on document once it exists.
 */
(function () {
	'use strict';

	var cfg = window.imagintSmoothScroll;
	if (!cfg || typeof window.Lenis !== 'function') {
		return;
	}

	var reduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
	if (reduce && reduce.matches) {
		return;
	}

	var lenis;
	try {
		lenis = new window.Lenis({
			duration: Math.max(0.3, (cfg.duration || 1200) / 1000),
			easing: function (t) {
				// Ease out expo: fast start, long soft landing.
				return t >= 1 ? 1 : 1 - Math.pow(2, -10 * t);
			},
			wheelMultiplier: Math.max(0.3, (cfg.wheel || 100) / 100),
			syncTouch: !!cfg.touch,
			smoothWheel: true,
			autoRaf: true
		});
	} catch (e) {
		return;
	}

	window.imagintLenis = lenis;

	/* ---- Pause while the page is locked ---- */
	var locked = false;
	var mo = null;

	function pageIsLocked() {
		var html = document.documentElement;
		var body = document.body;
		if (!html || !body) {
			return false;
		}
		// Read the page without Lenis' own class: its "overflow: clip" hides a lock that is set by a
		// class on <html> (the preloader), so stop() and start() would call each other forever.
		var stopped = html.classList.contains('lenis-stopped');
		if (stopped) {
			html.classList.remove('lenis-stopped');
		}
		var h = window.getComputedStyle(html).overflowY;
		var b = window.getComputedStyle(body).overflowY;
		if (stopped) {
			html.classList.add('lenis-stopped');
			if (mo) {
				mo.takeRecords(); // Our own two class changes must not call this again.
			}
		}
		return h === 'hidden' || b === 'hidden';
	}

	function syncLock() {
		var now = pageIsLocked();
		if (now === locked) {
			return;
		}
		locked = now;
		if (locked) {
			lenis.stop();
		} else {
			lenis.start();
		}
	}

	if (window.MutationObserver) {
		mo = new MutationObserver(syncLock);
		var opts = { attributes: true, attributeFilter: ['class', 'style'] };
		mo.observe(document.documentElement, opts);
		if (document.body) {
			mo.observe(document.body, opts);
		} else {
			document.addEventListener('DOMContentLoaded', function () {
				mo.observe(document.body, opts);
				syncLock();
			});
		}
	}
	syncLock();

	/* ---- #anchor links ---- */
	if (cfg.anchors) {
		document.addEventListener('click', function (e) {
			if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
				return;
			}
			var link = e.target && e.target.closest ? e.target.closest('a[href*="#"]') : null;
			if (!link || link.hasAttribute('data-lenis-prevent') || (link.target && link.target !== '_self')) {
				return;
			}

			var url;
			try {
				url = new URL(link.href, window.location.href);
			} catch (err) {
				return;
			}
			// Only a link to another spot on this same page.
			if (url.origin !== window.location.origin || url.pathname !== window.location.pathname || url.search !== window.location.search) {
				return;
			}

			var id = url.hash.replace(/^#/, '');
			if (!id) {
				return;
			}
			try {
				id = decodeURIComponent(id);
			} catch (err2) {
				return;
			}
			var target = document.getElementById(id);
			if (!target) {
				return;
			}

			e.preventDefault();
			lenis.scrollTo(target, { offset: -(cfg.offset || 0) });
			if (window.history && window.history.pushState && window.location.hash !== url.hash) {
				window.history.pushState(null, '', url.hash);
			}
		});
	}

	/* ---- Reduced motion switched on while the page is open ---- */
	if (reduce && reduce.addEventListener) {
		reduce.addEventListener('change', function (ev) {
			if (ev.matches) {
				lenis.destroy();
				window.imagintLenis = null;
			}
		});
	}

	document.dispatchEvent(new CustomEvent('imagint-smooth-scroll:ready', { detail: { lenis: lenis } }));
})();
