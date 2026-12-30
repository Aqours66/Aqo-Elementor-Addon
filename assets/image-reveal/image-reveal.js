/**
 * Imagint Image Reveal: opens the images inside .imagint-irv-yes as they scroll
 * into view. The image's parent is watched, not the image: a fully clipped image
 * never counts as "on screen".
 */
(function () {
	'use strict';

	if (!window.IntersectionObserver || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
		// No reveal: show everything.
		var style = document.createElement('style');
		style.textContent = '.imagint-irv-yes img{clip-path:none!important;opacity:1!important;animation:none!important}';
		document.head.appendChild(style);
		return;
	}

	var io = new IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			(entry.target.__irv || []).forEach(function (img) {
				if (entry.isIntersecting && entry.intersectionRatio >= 0.15) {
					play(img);
				} else if (!entry.isIntersecting && img.closest('.imagint-irv-replay-yes')) {
					reset(img);
				}
			});
		});
	}, { threshold: [0, 0.15] });

	function reset(img) {
		img.classList.remove('irv-in', 'irv-done');
		if (img.__irvCover) {
			img.__irvCover.remove();
			img.__irvCover = null;
		}
	}

	function cover(img, scope) {
		if (!scope.classList.contains('imagint-irv-style-curtain') && !scope.classList.contains('imagint-irv-style-sweep')) {
			return null;
		}
		var el = document.createElement('span');
		el.className = 'irv-cover';
		el.setAttribute('aria-hidden', 'true');
		el.style.cssText = 'left:' + img.offsetLeft + 'px;top:' + img.offsetTop + 'px;width:' + img.offsetWidth + 'px;height:' + img.offsetHeight + 'px;border-radius:' + window.getComputedStyle(img).borderRadius + ';';
		img.parentNode.appendChild(el);
		return el;
	}

	function play(img) {
		if (img.classList.contains('irv-in') || img.classList.contains('irv-done')) {
			return;
		}
		if (!img.complete) {
			img.addEventListener('load', function () {
				play(img);
			}, { once: true });
			return;
		}
		var scope = img.closest('.imagint-irv-yes');
		if (!scope) {
			return;
		}
		var el = cover(img, scope);
		img.__irvCover = el;
		img.classList.add('irv-in');
		if (el) {
			el.classList.add('irv-in');
		}
		img.addEventListener('animationend', function done(e) {
			if (e.target !== img || !img.classList.contains('irv-in')) {
				return;
			}
			img.removeEventListener('animationend', done);
			// Drop the mask so shadows and hover effects work as usual.
			img.classList.add('irv-done');
			img.classList.remove('irv-in');
			if (el) {
				window.setTimeout(function () {
					el.remove();
				}, 100);
			}
		});
	}

	function prepare(img, index) {
		if (img.classList.contains('irv-ready')) {
			return;
		}
		var frame = img.parentElement;
		if (frame.tagName === 'PICTURE') {
			frame = frame.parentElement;
		}
		img.classList.add('irv-ready');
		// A lazy image that is fully clipped may never start loading.
		img.loading = 'eager';
		// Images in the same element open one after another.
		img.style.setProperty('--irv-step', Math.min(index, 8) * 0.12 + 's');
		var computed = window.getComputedStyle(img.parentElement);
		if (computed.position === 'static') {
			img.parentElement.style.position = 'relative';
		}
		if (computed.display === 'inline') {
			img.parentElement.style.display = 'inline-block';
		}
		if (img.closest('.imagint-irv-zoom-yes')) {
			img.parentElement.classList.add('irv-frame');
		}
		(frame.__irv = frame.__irv || []).push(img);
		// Watching again makes the observer report an element it already knows.
		io.unobserve(frame);
		io.observe(frame);
	}

	function scan() {
		Array.prototype.forEach.call(document.querySelectorAll('.imagint-irv-yes'), function (scope) {
			Array.prototype.forEach.call(scope.querySelectorAll('img'), prepare);
		});
	}

	function start() {
		scan();
		// Popups, Load More and the editor add images later.
		var queued = false;
		new MutationObserver(function () {
			if (!queued) {
				queued = true;
				window.requestAnimationFrame(function () {
					queued = false;
					scan();
				});
			}
		}).observe(document.body, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
