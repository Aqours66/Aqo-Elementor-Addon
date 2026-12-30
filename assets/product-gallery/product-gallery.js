/**
 * Imagint WooCommerce Product Gallery.
 *
 *  - Thumbnails, arrows, keyboard (arrow keys on the thumbnails) and swipe.
 *  - Fade or slide change of the large image.
 *  - Hover zoom for mouse users.
 *  - Variable products: WooCommerce triggers "found_variation" / "reset_image" on
 *    the options form; the gallery shows the image of the chosen option and
 *    restores the normal one afterwards.
 *
 * The big image opens in the shared lightbox: that is done by assets/lightbox
 * (the widget wrapper carries data-imagint-lb), not here. The only thing this
 * script does for it is keeping the lightbox list in step when a variation image
 * replaces the first image.
 */
(function ($) {
	'use strict';

	var REDUCED = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
	var CAN_HOVER = window.matchMedia ? window.matchMedia('(hover: hover) and (pointer: fine)') : { matches: false };

	function init($scope) {
		var $root = $scope.find('.imagint-pg').first();
		if (!$root.length || $root.data('imagintPg')) {
			return;
		}
		$root.data('imagintPg', true);

		var root = $root[0];
		var track = root.querySelector('.imagint-pg__track');
		var stage = root.querySelector('.imagint-pg__stage');
		var thumbsBox = root.querySelector('.imagint-pg__thumbs');
		var slides = Array.prototype.slice.call(root.querySelectorAll('.imagint-pg__slide'));
		var thumbs = Array.prototype.slice.call(root.querySelectorAll('.imagint-pg__thumb'));
		var prevBtn = root.querySelector('.imagint-pg__arrow--prev');
		var nextBtn = root.querySelector('.imagint-pg__arrow--next');

		var total = slides.length;
		var slideMode = root.getAttribute('data-transition') === 'slide';
		var loop = root.getAttribute('data-loop') === '1';
		var zoomOn = root.getAttribute('data-zoom') === '1';
		var syncVariations = root.getAttribute('data-variations') === '1';
		var productId = parseInt(root.getAttribute('data-product-id'), 10) || 0;
		var isRtl = window.getComputedStyle(root).direction === 'rtl';
		var ns = '.imagintPg' + Math.floor(Math.random() * 1e9);
		var current = 0;

		if (!total) {
			return;
		}

		/* ---------------- Show one image ---------------- */

		function centerThumb(i, instant) {
			var t = thumbs[i];
			if (!t || !thumbsBox) {
				return;
			}
			var c = thumbsBox;
			var behavior = instant || REDUCED.matches ? 'auto' : 'smooth';
			var opts = { behavior: behavior };
			var move = false;
			if (c.scrollWidth > c.clientWidth + 1) {
				opts.left = t.offsetLeft - (c.clientWidth - t.offsetWidth) / 2;
				move = true;
			}
			if (c.scrollHeight > c.clientHeight + 1) {
				opts.top = t.offsetTop - (c.clientHeight - t.offsetHeight) / 2;
				move = true;
			}
			if (move && c.scrollTo) {
				c.scrollTo(opts);
			}
		}

		function stopZoom() {
			slides.forEach(function (s) {
				s.classList.remove('is-zoomed');
			});
		}

		function go(index, instant) {
			if (index < 0) {
				index = loop ? total - 1 : 0;
			}
			if (index > total - 1) {
				index = loop ? 0 : total - 1;
			}
			current = index;
			stopZoom();

			slides.forEach(function (s, i) {
				var active = i === index;
				s.classList.toggle('is-active', active);
				s.setAttribute('aria-hidden', active ? 'false' : 'true');
				// Keep hidden slides out of the tab order.
				if ('inert' in s) {
					s.inert = !active;
				}
			});

			if (slideMode && track) {
				if (instant) {
					var prev = track.style.transition;
					track.style.transition = 'none';
					track.style.transform = 'translate3d(' + (isRtl ? '' : '-') + index * 100 + '%,0,0)';
					// Force a reflow so the "no transition" move is applied first.
					void track.offsetWidth;
					track.style.transition = prev;
				} else {
					track.style.transform = 'translate3d(' + (isRtl ? '' : '-') + index * 100 + '%,0,0)';
				}
			}

			thumbs.forEach(function (t, i) {
				var active = i === index;
				t.classList.toggle('is-active', active);
				if (active) {
					t.setAttribute('aria-current', 'true');
				} else {
					t.removeAttribute('aria-current');
				}
			});
			centerThumb(index, instant);

			if (!loop) {
				if (prevBtn) {
					prevBtn.disabled = index === 0;
				}
				if (nextBtn) {
					nextBtn.disabled = index === total - 1;
				}
			}
		}

		// Initial state (also sets aria-hidden / inert on the hidden slides).
		go(0, true);

		/* ---------------- Controls ---------------- */

		if (prevBtn) {
			prevBtn.addEventListener('click', function () {
				go(current - 1);
			});
		}
		if (nextBtn) {
			nextBtn.addEventListener('click', function () {
				go(current + 1);
			});
		}

		thumbs.forEach(function (t, i) {
			t.addEventListener('click', function () {
				go(i);
			});
			t.addEventListener('keydown', function (e) {
				var dir = 0;
				if (e.key === 'ArrowRight') {
					dir = isRtl ? -1 : 1;
				} else if (e.key === 'ArrowLeft') {
					dir = isRtl ? 1 : -1;
				} else if (e.key === 'ArrowDown') {
					dir = 1;
				} else if (e.key === 'ArrowUp') {
					dir = -1;
				} else if (e.key === 'Home') {
					dir = -total;
				} else if (e.key === 'End') {
					dir = total;
				}
				if (!dir) {
					return;
				}
				e.preventDefault();
				var next = Math.max(0, Math.min(total - 1, i + dir));
				go(next);
				thumbs[next].focus();
			});
		});

		/* ---------------- Swipe ---------------- */

		if (stage && total > 1) {
			var sx = 0;
			var sy = 0;
			var tracking = false;

			stage.addEventListener('pointerdown', function (e) {
				if (e.pointerType === 'mouse' && e.button !== 0) {
					return;
				}
				tracking = true;
				sx = e.clientX;
				sy = e.clientY;
			});

			var endSwipe = function (e) {
				if (!tracking) {
					return;
				}
				tracking = false;
				var dx = e.clientX - sx;
				var dy = e.clientY - sy;
				if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.2) {
					var forward = isRtl ? dx > 0 : dx < 0;
					go(current + (forward ? 1 : -1));
				}
			};
			stage.addEventListener('pointerup', endSwipe);
			stage.addEventListener('pointercancel', function () {
				tracking = false;
			});
		}

		/* ---------------- Hover zoom ---------------- */

		if (zoomOn && stage) {
			stage.addEventListener('pointermove', function (e) {
				if (e.pointerType !== 'mouse' || !CAN_HOVER.matches || REDUCED.matches) {
					return;
				}
				var slide = slides[current];
				if (!slide) {
					return;
				}
				var r = slide.getBoundingClientRect();
				if (!r.width || !r.height) {
					return;
				}
				slide.style.setProperty('--pg-zx', Math.max(0, Math.min(100, ((e.clientX - r.left) / r.width) * 100)) + '%');
				slide.style.setProperty('--pg-zy', Math.max(0, Math.min(100, ((e.clientY - r.top) / r.height) * 100)) + '%');
				slide.classList.add('is-zoomed');
			});
			stage.addEventListener('pointerleave', stopZoom);
			// A drag or a swipe must not leave the image enlarged.
			stage.addEventListener('pointerdown', function (e) {
				if (e.pointerType !== 'mouse') {
					stopZoom();
				}
			});
		}

		/* ---------------- Variable products ---------------- */

		if (!syncVariations) {
			return;
		}

		var firstImg = slides[0].querySelector('img');
		var firstThumbImg = thumbs[0] ? thumbs[0].querySelector('img') : null;
		var holder = root.hasAttribute('data-pg-items') ? root : null;
		var original = null;
		var swapped = false;
		var shownByVariation = false;

		function readItems() {
			if (!holder) {
				return null;
			}
			try {
				return JSON.parse(holder.getAttribute('data-pg-items'));
			} catch (err) {
				return null;
			}
		}

		function saveOriginal() {
			if (original || !firstImg) {
				return;
			}
			original = {
				src: firstImg.getAttribute('src') || '',
				srcset: firstImg.getAttribute('srcset') || '',
				sizes: firstImg.getAttribute('sizes') || '',
				alt: firstImg.getAttribute('alt') || '',
				thumb: firstThumbImg ? firstThumbImg.getAttribute('src') || '' : '',
				thumbSrcset: firstThumbImg ? firstThumbImg.getAttribute('srcset') || '' : '',
				items: holder ? holder.getAttribute('data-pg-items') : null,
				imageId: slides[0].getAttribute('data-image-id')
			};
		}

		function setAttr(el, name, value) {
			if (!el) {
				return;
			}
			if (value) {
				el.setAttribute(name, value);
			} else {
				el.removeAttribute(name);
			}
		}

		function restore() {
			if (!swapped || !original) {
				return;
			}
			setAttr(firstImg, 'src', original.src);
			setAttr(firstImg, 'srcset', original.srcset);
			setAttr(firstImg, 'sizes', original.sizes);
			setAttr(firstImg, 'alt', original.alt);
			setAttr(firstThumbImg, 'src', original.thumb);
			setAttr(firstThumbImg, 'srcset', original.thumbSrcset);
			if (holder && original.items !== null) {
				holder.setAttribute('data-pg-items', original.items);
			}
			slides[0].setAttribute('data-image-id', original.imageId || '');
			if (thumbs[0]) {
				thumbs[0].setAttribute('data-image-id', original.imageId || '');
			}
			swapped = false;
		}

		function showVariation(variation) {
			var img = variation && variation.image;
			if (!img || !(img.src || img.full_src)) {
				resetVariation();
				return;
			}

			// The variation image is already one of the gallery images: just show it.
			var wanted = String(variation.image_id || '');
			if (wanted && wanted !== '0') {
				for (var i = 0; i < slides.length; i++) {
					if (slides[i].getAttribute('data-image-id') === wanted) {
						restore();
						shownByVariation = true;
						go(i);
						return;
					}
				}
			}

			// Otherwise it takes the place of the first image until the option is cleared.
			saveOriginal();
			if (firstImg) {
				setAttr(firstImg, 'src', img.src || img.full_src);
				setAttr(firstImg, 'srcset', img.srcset || '');
				setAttr(firstImg, 'sizes', img.sizes || '');
				setAttr(firstImg, 'alt', img.alt || original.alt);
			}
			if (firstThumbImg) {
				setAttr(firstThumbImg, 'src', img.gallery_thumbnail_src || img.thumb_src || img.src);
				setAttr(firstThumbImg, 'srcset', '');
			}
			if (holder) {
				var items = readItems();
				if (items && items[0]) {
					items[0].src = img.full_src || img.src;
					items[0].thumb = img.gallery_thumbnail_src || img.thumb_src || img.src;
					items[0].alt = img.alt || items[0].alt;
					items[0].caption = img.caption || '';
					holder.setAttribute('data-pg-items', JSON.stringify(items));
				}
			}
			slides[0].setAttribute('data-image-id', wanted);
			swapped = true;
			shownByVariation = true;
			go(0);
		}

		// Back to the normal gallery, but only if a chosen option had changed it:
		// WooCommerce also fires the reset events while the visitor is still choosing.
		function resetVariation() {
			if (!swapped && !shownByVariation) {
				return;
			}
			restore();
			shownByVariation = false;
			go(0);
		}

		function mine(form) {
			var id = parseInt($(form).attr('data-product_id'), 10) || 0;
			// A form for another product (a related-products card, for example) is not ours.
			return !id || !productId || id === productId;
		}

		function alive() {
			if (document.body.contains(root)) {
				return true;
			}
			$(document.body).off(ns);
			return false;
		}

		$(document.body)
			.on('found_variation' + ns, 'form.variations_form', function (e, variation) {
				if (alive() && mine(e.currentTarget)) {
					showVariation(variation);
				}
			})
			.on('reset_image' + ns + ' reset_data' + ns, 'form.variations_form', function (e) {
				if (alive() && mine(e.currentTarget)) {
					resetVariation();
				}
			});
	}

	$(window).on('elementor/frontend/init', function () {
		window.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_product_gallery.default', init);
	});
})(jQuery);
