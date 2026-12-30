/**
 * Imagint Stagger Children: the children of a container with data-imagint-stagger appear one
 * after the other when the container scrolls into view.
 *
 * Steps for one container:
 *   1. find its children (direct children, or the optional CSS selector),
 *   2. work out each child's delay from its place in the chosen order,
 *   3. tag each child (.isg-c) and mark the container ready (this lifts the "hidden" style
 *      that PHP printed, and shows the children in their start look instead),
 *   4. when the container comes into view, add .isg-in to every child; the CSS transition
 *      plays with that child's own delay,
 *   5. clean up: the tags are removed once the child has settled, so the child's own
 *      hover effects and transitions work as usual.
 *
 * Visitors who ask for reduced motion, browsers without IntersectionObserver, screen sizes that
 * are switched off (data-isg-media lists the sizes that are on) and the editor just see the content.
 * In the editor the Play button calls window.ImagintStagger.preview() instead (stagger-editor.js).
 */
(function () {
	'use strict';

	var DEFAULT_CHILDREN = ':scope > .elementor-element, :scope > .e-con-inner > .elementor-element, :scope > .elementor-container > .elementor-column, :scope > .elementor-widget-wrap > .elementor-element';
	var EASING = {
		smooth: 'cubic-bezier(0.22, 1, 0.36, 1)',
		ease: 'cubic-bezier(0.65, 0, 0.35, 1)',
		bounce: 'cubic-bezier(0.34, 1.56, 0.64, 1)',
		linear: 'linear'
	};

	function num(host, name, fallback) {
		var v = parseFloat(host.getAttribute('data-isg-' + name));
		return isNaN(v) ? fallback : v;
	}

	function children(host, custom) {
		var selector = custom === undefined ? host.getAttribute('data-isg-selector') : custom;
		var found = [];
		try {
			found = host.querySelectorAll(selector || DEFAULT_CHILDREN);
		} catch (err) {
			found = [];
		}
		return Array.prototype.slice.call(found);
	}

	/**
	 * The place (0, 1, 2 ...) each child takes in the sequence. Children that share a place
	 * appear together (for "from the middle", the two on either side of the middle).
	 */
	function places(count, mode) {
		var out = [], i, mid = (count - 1) / 2, pool;
		if (mode === 'random') {
			pool = [];
			for (i = 0; i < count; i++) pool.push(i);
			for (i = count - 1; i > 0; i--) {
				var j = Math.floor(Math.random() * (i + 1));
				var t = pool[i]; pool[i] = pool[j]; pool[j] = t;
			}
			return pool;
		}
		for (i = 0; i < count; i++) {
			if (mode === 'reverse') out.push(count - 1 - i);
			else if (mode === 'center') out.push(Math.floor(Math.abs(i - mid)));
			else if (mode === 'edges') out.push(Math.floor(mid - Math.abs(i - mid)));
			else out.push(i);
		}
		return out;
	}

	/** Places are counted separately inside each logo marquee group, so its copy does not add delay. */
	function placesFor(list, mode) {
		var groups = [], members = [], out = [];
		list.forEach(function (el, i) {
			var group = el.closest('.lmq-group');
			var g = groups.indexOf(group);
			if (g < 0) {
				g = groups.push(group) - 1;
				members.push([]);
			}
			members[g].push(i);
		});
		members.forEach(function (indexes) {
			places(indexes.length, mode).forEach(function (place, n) {
				out[indexes[n]] = place;
			});
		});
		return out;
	}

	/**
	 * The logo marquee copies its logos after the page loads, so wait for that before tagging
	 * them. Returns true while waiting. Gives up after 3 seconds.
	 */
	function waitForMarquee(host, list) {
		var marquee = list.length && list[0].closest('.lmq-marquee');
		if (!marquee || marquee.hasAttribute('data-lmq-built')) return false;
		if (!host.__imagintStaggerWaiting) {
			host.__imagintStaggerWaiting = true;
			var timer;
			var go = function () {
				window.clearTimeout(timer);
				marquee.removeEventListener('imagint:lmq-built', go);
				marquee.setAttribute('data-lmq-built', '');
				setup(host);
			};
			marquee.addEventListener('imagint:lmq-built', go);
			timer = window.setTimeout(go, 3000);
		}
		return true;
	}

	function reveal(host) {
		host.classList.add('imagint-isg-ready');
	}

	function setup(host) {
		if (host.__imagintStagger) return;
		var list = children(host);

		// "Turn Off On Tablet / Mobile": this screen size is off, so just show the content.
		var media = host.getAttribute('data-isg-media');
		if (media && window.matchMedia && !window.matchMedia(media).matches) {
			reveal(host);
			return;
		}

		var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		if (!list.length || reduced || !('IntersectionObserver' in window)) {
			reveal(host);
			return;
		}
		if (waitForMarquee(host, list)) return;

		var effect = host.getAttribute('data-isg-effect') || 'fade_up';
		var step = num(host, 'step', 100);
		var dur = num(host, 'dur', 700);
		var delay = num(host, 'delay', 0);
		var dist = num(host, 'dist', 40);
		var offset = num(host, 'offset', 10);
		var repeat = host.getAttribute('data-isg-repeat') === 'yes';
		var ease = EASING[host.getAttribute('data-isg-ease')] || EASING.smooth;
		var order = placesFor(list, host.getAttribute('data-isg-order') || 'forward');
		var timers = [];
		var played = false;

		function arm() {
			list.forEach(function (el, i) {
				el.setAttribute('data-isg-fx', effect);
				el.style.setProperty('--isg-dur', dur + 'ms');
				el.style.setProperty('--isg-ease', ease);
				el.style.setProperty('--isg-dist', dist + 'px');
				el.style.setProperty('--isg-t', (delay + order[i] * step) + 'ms');
				el.classList.add('isg-c', 'isg-reset');
				el.classList.remove('isg-in');
			});
			// Let the browser take the start look (without playing), then switch the transitions on.
			void host.offsetWidth;
			list.forEach(function (el) {
				el.classList.remove('isg-reset');
			});
		}

		function clean(el) {
			el.classList.remove('isg-c', 'isg-in', 'isg-reset');
			el.removeAttribute('data-isg-fx');
			['--isg-dur', '--isg-ease', '--isg-dist', '--isg-t'].forEach(function (name) {
				el.style.removeProperty(name);
			});
		}

		function play() {
			if (played) return;
			played = true;
			list.forEach(function (el, i) {
				el.classList.add('isg-in');
				// After this child has settled, give it back to the page untouched (not in "play again" mode).
				if (!repeat) {
					timers.push(window.setTimeout(function () { clean(el); }, delay + order[i] * step + dur + 80));
				}
			});
		}

		function rearm() {
			if (!played) return;
			played = false;
			timers.forEach(window.clearTimeout);
			timers = [];
			arm();
		}

		arm();
		reveal(host);
		host.__imagintStagger = true;

		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					play();
					if (!repeat) io.disconnect();
				} else if (repeat) {
					rearm();
				}
			});
		}, { rootMargin: '0px 0px -' + offset + '% 0px', threshold: 0 });
		io.observe(host);
	}

	/**
	 * The Elementor editor's Play button: run the effect once on a container that is on screen.
	 * cfg: effect, order, ease, step, dur, delay, dist (numbers in ms / px) and selector (optional).
	 * The children are put in their start look, then settle one after the other, then the page
	 * styles are removed again so nothing is left behind in the editor. Returns how many children
	 * were animated (0 = nothing found). A second press while it plays starts it over.
	 */
	function preview(host, cfg) {
		cfg = cfg || {};
		var list = children(host, cfg.selector || '');
		if (!list.length) return 0;

		var step = cfg.step === undefined ? 100 : Number(cfg.step);
		var dur = cfg.dur === undefined ? 700 : Number(cfg.dur);
		var delay = cfg.delay === undefined ? 0 : Number(cfg.delay);
		var ease = EASING[cfg.ease] || EASING.smooth;
		var order = placesFor(list, cfg.order || 'forward');

		if (host.__imagintStaggerPreview) {
			host.__imagintStaggerPreview.forEach(window.clearTimeout);
		}
		var timers = [];
		host.__imagintStaggerPreview = timers;

		function clean(el) {
			el.classList.remove('isg-c', 'isg-in', 'isg-reset');
			el.removeAttribute('data-isg-fx');
			['--isg-dur', '--isg-ease', '--isg-dist', '--isg-t'].forEach(function (name) {
				el.style.removeProperty(name);
			});
		}

		list.forEach(function (el, i) {
			el.setAttribute('data-isg-fx', cfg.effect || 'fade_up');
			el.style.setProperty('--isg-dur', dur + 'ms');
			el.style.setProperty('--isg-ease', ease);
			el.style.setProperty('--isg-dist', (cfg.dist === undefined ? 40 : Number(cfg.dist)) + 'px');
			el.style.setProperty('--isg-t', (delay + order[i] * step) + 'ms');
			el.classList.add('isg-c', 'isg-reset');
			el.classList.remove('isg-in');
		});
		void host.offsetWidth;
		list.forEach(function (el) {
			el.classList.remove('isg-reset');
		});
		// One frame later so the browser has taken the start look.
		var go = function () {
			list.forEach(function (el, i) {
				el.classList.add('isg-in');
				timers.push(window.setTimeout(function () { clean(el); }, delay + order[i] * step + dur + 80));
			});
		};
		if (window.requestAnimationFrame) {
			window.requestAnimationFrame(function () { window.requestAnimationFrame(go); });
		} else {
			timers.push(window.setTimeout(go, 20));
		}
		return list.length;
	}

	window.ImagintStagger = { preview: preview };

	function init() {
		if (document.body.classList.contains('elementor-editor-active')) return;
		Array.prototype.forEach.call(document.querySelectorAll('[data-imagint-stagger]'), setup);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
