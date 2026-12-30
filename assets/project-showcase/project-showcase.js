/* Project Showcase */
(function ($) {
	'use strict';

	function inEditor() {
		return !!(document.body && document.body.classList.contains('elementor-editor-active'));
	}

	function pad(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function initShowcase(root) {
		if (!root || root.dataset.psReady === 'true') return;
		root.dataset.psReady = 'true';

		var track = root.querySelector('.ps-track');
		var viewport = root.querySelector('.ps-viewport');
		var bg = root.querySelector('.ps-bg');
		var top = root.querySelector('.ps-top');
		var title = root.querySelector('.ps-title');
		var button = root.querySelector('.ps-button');
		var idxEl = root.querySelector('.ps-index');
		var bar = root.querySelector('.ps-progress');
		if (!track || !viewport) return;

		var originals = Array.prototype.slice.call(track.querySelectorAll('.ps-item'));
		var total = originals.length;
		if (!total) return;

		var interval = (parseFloat(root.dataset.interval) || 10) * 1000;
		var autoplay = root.dataset.autoplay === 'yes' && total > 1 && !inEditor();
		var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

		var index = 0;
		var itemWidth = 0;
		var timer = null;
		var swapTimer = null;

		function calcWidth() {
			var gap = parseFloat(window.getComputedStyle(track).columnGap || window.getComputedStyle(track).gap) || 0;
			itemWidth = originals[0].getBoundingClientRect().width + gap;
		}

		/* Clone the set until the track is long enough to loop without gaps. */
		function ensureClones() {
			if (total < 2 || !itemWidth) return;
			var visible = Math.ceil(viewport.clientWidth / itemWidth) + 1;
			var needed = total + visible;
			var current = track.querySelectorAll('.ps-item').length;
			while (current < needed) {
				originals.forEach(function (item) {
					var clone = item.cloneNode(true);
					clone.classList.remove('is-active');
					clone.setAttribute('aria-hidden', 'true');
					clone.setAttribute('tabindex', '-1');
					clone.dataset.psClone = 'true';
					track.appendChild(clone);
				});
				current += total;
			}
		}

		function setProgress() {
			if (!bar) return;
			bar.style.transition = 'none';
			bar.style.width = '0%';
			if (!autoplay) return;
			void bar.offsetWidth;
			bar.style.transition = 'width ' + interval + 'ms linear';
			bar.style.width = '100%';
		}

		function setActive(i, initial) {
			var item = originals[i];
			var img = item.dataset.img;

			/* Background crossfade */
			if (!initial && bg) {
				bg.style.transition = 'none';
				bg.style.opacity = 0;
				bg.style.transform = 'scale(1.15)';
				void bg.offsetHeight;

				setTimeout(function () {
					bg.style.backgroundImage = 'url("' + img + '")';
					bg.style.transition = 'opacity 0.6s ease, transform 1.2s ease';
					requestAnimationFrame(function () {
						bg.style.opacity = 1;
						bg.style.transform = 'scale(1)';
					});
				}, 100);
			}

			/* Title + button */
			if (!initial && top) {
				top.classList.add('is-changing');
				clearTimeout(swapTimer);
				swapTimer = setTimeout(function () {
					title.textContent = item.dataset.title;
					button.href = item.getAttribute('href');
					if (item.dataset.target) {
						button.target = item.dataset.target;
						button.rel = 'noopener';
					} else {
						button.removeAttribute('target');
						button.removeAttribute('rel');
					}
					requestAnimationFrame(function () {
						top.classList.remove('is-changing');
					});
				}, 250);
			}

			if (idxEl) idxEl.textContent = pad(i + 1);

			track.querySelectorAll('.ps-item').forEach(function (el) {
				el.classList.toggle('is-active', parseInt(el.dataset.index, 10) === i);
			});

			setProgress();
		}

		function schedule() {
			clearTimeout(timer);
			if (!autoplay) return;
			timer = setTimeout(next, interval);
		}

		function next() {
			if (!root.isConnected) return; /* widget was re-rendered in the editor */

			index++;
			track.style.transition = reduce ? 'none' : 'transform 0.6s ease';
			track.style.transform = 'translateX(' + (-(index * itemWidth)) + 'px)';

			if (index >= total) {
				setTimeout(function () {
					track.style.transition = 'none';
					index = 0;
					track.style.transform = 'translateX(0px)';
				}, reduce ? 0 : 620);
			}

			setActive(index % total, false);
			schedule();
		}

		calcWidth();
		ensureClones();
		track.style.transform = 'translateX(0px)';
		setActive(0, true);
		schedule();

		setTimeout(function () {
			root.classList.add('is-revealed');
		}, 300);

		var resizeTimer;
		window.addEventListener('resize', function () {
			clearTimeout(resizeTimer);
			resizeTimer = setTimeout(function () {
				if (!root.isConnected) return;
				var keep = track.style.transition;
				track.style.transition = 'none';
				calcWidth();
				ensureClones();
				track.style.transform = 'translateX(' + (-(index * itemWidth)) + 'px)';
				void track.offsetWidth;
				track.style.transition = keep;
			}, 150);
		});
	}

	function boot() {
		elementorFrontend.hooks.addAction('frontend/element_ready/imagint_project_showcase.default', function ($scope) {
			initShowcase($scope[0].querySelector('.ps-showcase'));
		});
	}

	if (window.elementorFrontend && elementorFrontend.hooks) {
		boot();
	} else {
		$(window).on('elementor/frontend/init', boot);
	}
})(jQuery);
