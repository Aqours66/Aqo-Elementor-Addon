/**
 * Horizontal Scroll widget
 *
 * Pins the widget and moves the slide track sideways while the page scrolls.
 * Each instance is initialised on its own via Elementor's "element_ready"
 * hook. Pinning is skipped in the Elementor editor (native scroll row is
 * used there), below the configured breakpoint, and for reduced motion.
 */
(function ($) {
	'use strict';

	var instances = {};

	// Keeps --hsw-cw (the pixel width of the slide area) up to date.
	function keepWidthVar(root) {
		var viewport = root.querySelector('.hsw-viewport');
		var refreshTimer;

		if (!viewport) {
			return;
		}

		if (root._hswObserver) {
			root._hswObserver.disconnect();
		}

		function apply() {
			var w = viewport.clientWidth;
			if (!w) {
				return false;
			}
			var current = parseFloat(root.style.getPropertyValue('--hsw-cw'));
			if (isNaN(current) || Math.abs(current - w) > 0.5) {
				root.style.setProperty('--hsw-cw', w + 'px');
				return true;
			}
			return false;
		}

		apply();

		if (typeof ResizeObserver === 'undefined') {
			window.addEventListener('resize', function () {
				if (root.isConnected) {
					apply();
				}
			});
			return;
		}

		root._hswObserver = new ResizeObserver(function () {
			if (!root.isConnected) {
				root._hswObserver.disconnect();
				return;
			}
			if (apply() && window.ScrollTrigger) {
				clearTimeout(refreshTimer);
				refreshTimer = setTimeout(function () {
					ScrollTrigger.refresh();
				}, 100);
			}
		});
		root._hswObserver.observe(viewport);
	}

	function initHorizontalScroll($scope) {
		var root = $scope[0] ? $scope[0].querySelector('.hsw-widget') : null;

		if (!root) {
			return;
		}

		// Measured width of the slide area: the slide widths in CSS are based on it.
		// Runs in the editor too, so the slides always get a real size.
		keepWidthVar(root);

		if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') {
			return;
		}

		if (window.elementorFrontend && elementorFrontend.isEditMode()) {
			return;
		}

		gsap.registerPlugin(ScrollTrigger);

		var widgetId = 'hsw-' + ($scope.data('id') || Math.random().toString(36).slice(2));

		if (instances[widgetId]) {
			instances[widgetId].revert();
		}

		var wrapper = root.querySelector('.hsw-wrapper');
		var viewport = root.querySelector('.hsw-viewport');
		var track = root.querySelector('.hsw-track');
		var slides = track ? track.querySelectorAll('.hsw-slide') : [];
		var dots = root.querySelectorAll('.hsw-dot');
		var bar = root.querySelector('.hsw-progress-bar');

		if (!wrapper || !viewport || !track || !slides.length) {
			return;
		}

		var minWidth = parseInt(root.getAttribute('data-min-width'), 10) || 0;
		var lengthMul = parseFloat(root.getAttribute('data-scroll-length')) || 1;
		var scrub = parseFloat(root.getAttribute('data-scrub'));
		var snap = root.getAttribute('data-snap') === 'yes';
		var offset = parseInt(root.getAttribute('data-offset'), 10) || 0;

		if (isNaN(scrub)) {
			scrub = 0.6;
		}

		var query = '(prefers-reduced-motion: no-preference)';
		if (minWidth > 0) {
			query = '(min-width: ' + minWidth + 'px) and ' + query;
		}

		var mm = gsap.matchMedia();
		instances[widgetId] = mm;

		mm.add(query, function () {
			var tween;
			var activeIndex = -1;
			var refreshTimer;
			var listeners = [];

			function distance() {
				return Math.max(0, track.scrollWidth - viewport.clientWidth);
			}

			// Scroll progress (0-1) at which each slide sits at the start position
			function positions() {
				var d = distance();
				var first = slides[0].offsetLeft;

				return Array.prototype.map.call(slides, function (slide) {
					return d > 0 ? Math.min(Math.max(slide.offsetLeft - first, 0), d) / d : 0;
				});
			}

			function update(progress) {
				if (bar) {
					bar.style.transform = 'scaleX(' + progress + ')';
				}

				if (!dots.length) {
					return;
				}

				var pos = positions();
				var active = 0;

				for (var i = 0; i < pos.length; i++) {
					if (progress >= pos[i] - 0.001) {
						active = i;
					}
				}

				if (active !== activeIndex) {
					activeIndex = active;
					dots.forEach(function (dot, i) {
						dot.classList.toggle('is-active', i === active);
					});
				}
			}

			function refreshSoon() {
				clearTimeout(refreshTimer);
				refreshTimer = setTimeout(function () {
					ScrollTrigger.refresh();
				}, 100);
			}

			root.classList.add('is-pinned');

			tween = gsap.to(track, {
				x: function () {
					return -distance();
				},
				ease: 'none',
				scrollTrigger: {
					id: widgetId,
					trigger: wrapper,
					start: function () {
						return 'top top+=' + offset;
					},
					end: function () {
						return '+=' + Math.max(1, Math.round(distance() * lengthMul));
					},
					pin: true,
					scrub: scrub > 0 ? scrub : true,
					anticipatePin: 1,
					invalidateOnRefresh: true,
					snap: snap ? {
						snapTo: function (value) {
							return gsap.utils.snap(positions(), value);
						},
						duration: { min: 0.2, max: 0.6 },
						delay: 0.05,
						ease: 'power1.inOut'
					} : false,
					onUpdate: function (self) {
						update(self.progress);
					}
				}
			});

			dots.forEach(function (dot, i) {
				function onClick() {
					var st = tween.scrollTrigger;
					var y = st.start + positions()[i] * (st.end - st.start);
					window.scrollTo({ top: y, behavior: 'smooth' });
				}
				dot.addEventListener('click', onClick);
				listeners.push([dot, onClick]);
			});

			// Images that finish loading later change the track width
			track.querySelectorAll('img').forEach(function (img) {
				if (!img.complete) {
					img.addEventListener('load', refreshSoon, { once: true });
				}
			});

			if (document.readyState !== 'complete') {
				window.addEventListener('load', refreshSoon, { once: true });
			}

			update(0);

			return function () {
				clearTimeout(refreshTimer);
				listeners.forEach(function (pair) {
					pair[0].removeEventListener('click', pair[1]);
				});
				root.classList.remove('is-pinned');
				if (bar) {
					bar.style.transform = '';
				}
			};
		});
	}

	function register() {
		elementorFrontend.hooks.addAction(
			'frontend/element_ready/horizontal_scroll_widget.default',
			initHorizontalScroll
		);
	}

	// elementorFrontend.hooks only exists once Elementor's frontend has initialised;
	// if this script loads late (deferred / delayed JS) the init event already fired.
	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		register();
	} else {
		$(window).on('elementor/frontend/init', register);
	}
})(jQuery);
