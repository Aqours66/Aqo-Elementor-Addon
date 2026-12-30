/*
 * Product 360 View (front end): turns a series of pictures into a rotation the visitor drives by
 * dragging, swiping, or with the arrow keys.
 *
 * Markup (from the widget): .imagint-360 with data-frames (JSON list of picture addresses),
 * data-autoplay, data-speed (pictures per second), data-reverse, data-preload (visible | click).
 * Inside: the first picture (.imagint-360__img), .imagint-360__progress, .imagint-360__hint and an
 * optional .imagint-360__play button.
 *
 * - Pictures are loaded when the box comes into view (or on first touch with preload=click); the bar
 *   shows how far loading is. Dragging before everything has loaded uses the pictures that are there.
 * - One full drag across the box is one full turn. A sideways drag turns it; an up-down swipe on a
 *   touch screen still scrolls the page (touch-action: pan-y).
 * - Left and right arrow keys turn it one picture at a time while it has focus.
 * - Autoplay stops for good when the visitor touches it, and never starts for visitors who ask for
 *   less motion.
 */
(function () {
	'use strict';

	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function init(box) {
		if (!box || box.__i360) {
			return;
		}
		var frames;
		try {
			frames = JSON.parse(box.getAttribute('data-frames') || '[]');
		} catch (e) {
			frames = [];
		}
		if (!Array.isArray(frames) || frames.length < 3) {
			return;
		}
		box.__i360 = true;

		var img = box.querySelector('.imagint-360__img');
		var bar = box.querySelector('.imagint-360__progress i');
		var hint = box.querySelector('.imagint-360__hint');
		var play = box.querySelector('.imagint-360__play');
		var reverse = box.getAttribute('data-reverse') === '1';
		var speed = Math.max(1, Math.min(30, parseInt(box.getAttribute('data-speed'), 10) || 8));
		var preload = box.getAttribute('data-preload') === 'click' ? 'click' : 'visible';
		var wantAutoplay = box.getAttribute('data-autoplay') === '1' && !reduce;

		var n = frames.length;
		var loaded = new Array(n);
		var done = 0;
		var started = false;
		var index = 0;
		var timer = null;
		var dragging = false;
		var startX = 0;
		var startIndex = 0;
		var interacted = false;

		/** The picture at or nearest to i that has loaded, or -1. */
		function nearest(i) {
			for (var d = 0; d <= n / 2; d++) {
				var a = (i + d) % n;
				var b = (((i - d) % n) + n) % n;
				if (loaded[a]) {
					return a;
				}
				if (loaded[b]) {
					return b;
				}
			}
			return -1;
		}

		function show(i) {
			index = ((i % n) + n) % n;
			// A half-loaded spin still turns smoothly: it shows the nearest picture that is there.
			var k = nearest(index);
			if (k >= 0 && img && img.getAttribute('src') !== frames[k]) {
				img.removeAttribute('srcset');
				img.removeAttribute('sizes');
				img.src = frames[k];
			}
		}

		function progress() {
			if (bar) {
				bar.style.transform = 'scaleX(' + done / n + ')';
			}
			if (done >= n) {
				box.classList.add('is-ready');
			}
		}

		function load() {
			if (started) {
				return;
			}
			started = true;
			box.classList.add('is-loading');
			frames.forEach(function (src, i) {
				var im = new Image();
				im.onload = im.onerror = function () {
					loaded[i] = im.complete && im.naturalWidth > 0;
					done++;
					progress();
					if (done >= n) {
						box.classList.remove('is-loading');
						if (wantAutoplay && !interacted) {
							autoplay(true);
						}
					}
				};
				im.src = src;
			});
		}

		function autoplay(on) {
			clearInterval(timer);
			timer = null;
			if (play) {
				play.setAttribute('aria-pressed', on ? 'true' : 'false');
				play.setAttribute('aria-label', play.getAttribute(on ? 'data-label-pause' : 'data-label-play') || '');
				play.classList.toggle('is-playing', !!on);
			}
			if (on) {
				timer = setInterval(function () {
					show(index + 1);
				}, 1000 / speed);
			}
		}

		function touched() {
			if (!interacted) {
				interacted = true;
				box.classList.add('is-touched');
				if (hint && hint.parentNode) {
					hint.parentNode.removeChild(hint);
				}
			}
			load();
		}

		// Dragging.
		box.addEventListener('pointerdown', function (e) {
			if (e.button !== undefined && e.button !== 0) {
				return;
			}
			if (e.target && e.target.closest && e.target.closest('.imagint-360__play')) {
				return;
			}
			dragging = true;
			startX = e.clientX;
			startIndex = index;
			touched();
			autoplay(false);
			box.classList.add('is-dragging');
			try {
				box.setPointerCapture(e.pointerId);
			} catch (err) {}
		});

		box.addEventListener('pointermove', function (e) {
			if (!dragging) {
				return;
			}
			var w = box.clientWidth || 1;
			var steps = Math.round(((e.clientX - startX) / w) * n * (reverse ? -1 : 1));
			show(startIndex - steps);
		});

		function end(e) {
			if (!dragging) {
				return;
			}
			dragging = false;
			box.classList.remove('is-dragging');
			try {
				box.releasePointerCapture(e.pointerId);
			} catch (err) {}
		}
		box.addEventListener('pointerup', end);
		box.addEventListener('pointercancel', end);

		// Keyboard.
		box.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
				e.preventDefault();
				touched();
				autoplay(false);
				var dir = e.key === 'ArrowRight' ? 1 : -1;
				show(index + (reverse ? -dir : dir));
			}
		});

		// Play / pause.
		if (play) {
			play.addEventListener('click', function (e) {
				e.stopPropagation();
				load();
				var on = !timer;
				if (on) {
					interacted = true;
				}
				autoplay(on);
			});
		}

		// Loading.
		if (preload === 'visible') {
			if ('IntersectionObserver' in window) {
				var io = new IntersectionObserver(function (entries) {
					if (entries.some(function (en) { return en.isIntersecting; })) {
						io.disconnect();
						load();
					}
				}, { rootMargin: '200px' });
				io.observe(box);
			} else {
				load();
			}
		}
	}

	function scan(root) {
		Array.prototype.forEach.call((root || document).querySelectorAll('.imagint-360'), init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			scan();
		});
	} else {
		scan();
	}

	// Inside the Elementor editor the widget is drawn again after each change.
	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_product_360.default', function ($el) {
				scan($el[0]);
			});
		}
	});
})();
