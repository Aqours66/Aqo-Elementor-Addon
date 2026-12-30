/**
 * Imagint WooCommerce Add to Cart.
 *
 * WooCommerce itself adds the product (its "wc-add-to-cart" script handles the
 * .ajax_add_to_cart button, refreshes the cart and fires "added_to_cart").
 * This script only adds the extras around it:
 *  - the quantity box (+ / - buttons, limits), passed on to the button,
 *  - the "Added" text on the button for a moment,
 *  - moving WooCommerce's "View cart" link below the row,
 *  - keeping the button from navigating away while editing in Elementor.
 */
(function ($) {
	'use strict';

	function setParam(url, key, val) {
		var re = new RegExp('([?&])' + key + '=[^&#]*');
		if (re.test(url)) {
			return url.replace(re, '$1' + key + '=' + val);
		}
		return url + (url.indexOf('?') > -1 ? '&' : '?') + key + '=' + val;
	}

	function init($scope) {
		var $root = $scope.find('.imagint-atc').first();
		if (!$root.length || $root.data('imagintAtc')) {
			return;
		}
		$root.data('imagintAtc', true);

		var isEdit = !!(window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode());
		var $btn = $root.find('.imagint-atc__btn').first();
		var $label = $btn.find('.imagint-atc__label').first();
		var $input = $root.find('.imagint-atc__qty-input').first();
		var $buy = $root.find('a.imagint-atc__btn--buy').first();
		var ns = '.imagintAtc' + Math.floor(Math.random() * 1e9);
		var timer = null;

		// In the editor a click must never add a product or leave the page.
		if (isEdit) {
			$root.on('click', '.imagint-atc__btn', function (e) {
				e.preventDefault();
				e.stopPropagation();
			});
		}

		/* ---------------- Quantity ---------------- */
		if ($input.length && $btn.length) {
			var attr = function (name, fallback) {
				var v = parseFloat($input.attr(name));
				return isNaN(v) ? fallback : v;
			};
			var min = attr('min', 1);
			var max = attr('max', Infinity);
			var step = attr('step', 1) || 1;

			var clamp = function (v) {
				if (isNaN(v)) {
					v = min;
				}
				v = Math.max(min, v);
				if (isFinite(max)) {
					v = Math.min(max, v);
				}
				v = min + Math.round((v - min) / step) * step;
				if (isFinite(max) && v > max) {
					v -= step;
				}
				return parseFloat(v.toFixed(4));
			};

			// WooCommerce reads the amount from the button's data, so update both
			// the attribute and jQuery's cached copy, and the link for no-AJAX mode.
			var sync = function (v) {
				v = clamp(v);
				$input.val(v);
				$btn.attr('data-quantity', v).data('quantity', v);
				var href = $btn.attr('href');
				if (href && href.indexOf('add-to-cart=') > -1) {
					$btn.attr('href', setParam(href, 'quantity', v));
				}
				// The Buy now link carries the same amount.
				var buyHref = $buy.attr('href');
				if (buyHref && buyHref.indexOf('add-to-cart=') > -1) {
					$buy.attr('href', setParam(buyHref, 'quantity', v));
				}
			};

			$root.on('click', '.imagint-atc__qty-btn', function () {
				var dir = parseInt($(this).attr('data-dir'), 10) || 0;
				sync((parseFloat($input.val()) || min) + dir * step);
			});
			$input.on('change blur', function () {
				sync(parseFloat($input.val()));
			});
			$input.on('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					sync(parseFloat($input.val()));
					if ($btn[0]) {
						$btn[0].click();
					}
				}
			});
		}

		/* ---------------- After adding ---------------- */
		$(document.body).on('added_to_cart' + ns, function (e, fragments, hash, $button) {
			// The widget was removed (editor re-render, AJAX page change): clean up.
			if (!document.body.contains($root[0])) {
				$(document.body).off(ns);
				return;
			}
			if (!$button || !$button.length || !$.contains($root[0], $button[0])) {
				return;
			}

			var added = $root.attr('data-added-text');
			$btn.addClass('is-added');
			if (added && $label.length) {
				if (typeof $label.data('orig') === 'undefined') {
					$label.data('orig', $label.text());
				}
				$label.text(added);
			}

			clearTimeout(timer);
			if ($root.attr('data-added-reset') === 'yes') {
				timer = window.setTimeout(function () {
					$btn.removeClass('is-added');
					if ($label.length && typeof $label.data('orig') !== 'undefined') {
						$label.text($label.data('orig'));
					}
				}, 2500);
			}

			// WooCommerce puts "View cart" right after the button, inside the row.
			// Move it under the whole row so the row layout stays tidy.
			// WooCommerce only checks beside the button, so a second add would
			// create a second link: keep one and drop the rest.
			window.setTimeout(function () {
				var $links = $root.find('.added_to_cart');
				if (!$links.length) {
					return;
				}
				var $keep = $links.last();
				$links.not($keep).remove();
				if (!$keep.parent().is($root)) {
					$root.append($keep);
				}
			}, 0);
		});
	}

	$(window).on('elementor/frontend/init', function () {
		window.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_add_to_cart.default', init);
	});
})(jQuery);
