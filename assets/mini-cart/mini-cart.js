/**
 * Imagint WooCommerce Mini Cart: opens and closes the cart panel.
 * The cart contents, count and total are refreshed by WooCommerce itself.
 * The free-shipping progress bar is redrawn here from the numbers WooCommerce
 * sends in the .imagint-mc__fs-data fragment.
 * The "You may also like" cards (product-cards.js) are requested the first time
 * the panel opens.
 */
(function ($) {
	'use strict';

	function init($scope) {
		var $root = $scope.find('.imagint-mc').first();
		if (!$root.length || $root.data('imagintMc')) {
			return;
		}
		$root.data('imagintMc', true);

		var $trigger = $root.find('.imagint-mc__trigger').first();
		var $panel = $root.find('.imagint-mc__panel').first();
		var $overlay = $root.find('.imagint-mc__overlay').first();
		var isSide = $root.hasClass('imagint-mc--side');
		var isDrop = $root.hasClass('imagint-mc--dropdown');
		var lock = $root.attr('data-lock') === 'yes';
		var ns = '.imagintMc' + Math.floor(Math.random() * 1e9);

		if (!$panel.length) {
			return; // "Go to the Cart page" mode: a plain link.
		}

		/* ---- Free shipping progress bar ---- */
		function money($fs, n) {
			var f = {};
			try {
				f = JSON.parse($fs.attr('data-currency') || '{}');
			} catch (err) {
				f = {};
			}
			var dec = typeof f.decimals === 'number' ? f.decimals : 2;
			var parts = Math.max(0, n).toFixed(dec).split('.');
			parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, f.thousand || ',');
			var num = dec > 0 ? parts[0] + (f.decimal || '.') + parts[1] : parts[0];
			return (f.format || '%1$s%2$s').replace('%1$s', f.symbol || '').replace('%2$s', num);
		}

		function renderFs() {
			var $fs = $root.find('.imagint-mc__fs').first();
			var $d = $fs.find('.imagint-mc__fs-data').first();
			if (!$fs.length || !$d.length) {
				return;
			}
			var custom = parseFloat($fs.attr('data-threshold')) || 0;
			var auto = parseFloat($d.attr('data-auto')) || 0;
			var threshold = $fs.attr('data-mode') === 'auto' && auto > 0 ? auto : custom;
			var value = parseFloat($d.attr($fs.attr('data-discounts') === 'yes' ? 'data-net' : 'data-subtotal')) || 0;
			var count = parseInt($d.attr('data-count'), 10) || 0;
			var needsShipping = $d.attr('data-needs') !== '0';
			var coupon = $d.attr('data-coupon') === '1';
			var showEmpty = $fs.attr('data-show-empty') === 'yes';

			var hide = threshold <= 0 || !needsShipping || (count === 0 && !showEmpty);
			var unlocked = count > 0 && (coupon || (threshold > 0 && value >= threshold));
			var percent = unlocked ? 100 : threshold > 0 ? Math.min(100, Math.max(0, (value / threshold) * 100)) : 0;
			var text = unlocked
				? $fs.attr('data-msg-success') || ''
				: ($fs.attr('data-msg-progress') || '').replace('{amount}', money($fs, threshold - value));

			$fs.prop('hidden', hide).toggleClass('is-unlocked', unlocked);
			$fs.find('.imagint-mc__fs-text').text(text);
			$fs.find('.imagint-mc__fs-track').attr('aria-valuenow', Math.round(percent));
			$fs.find('.imagint-mc__fs-fill').css('width', percent + '%');
		}

		// WooCommerce swaps in fresh numbers after every cart change.
		$(document.body).on('wc_fragments_refreshed' + ns + ' wc_fragments_loaded' + ns + ' updated_wc_div' + ns, renderFs);
		renderFs();

		/* ---- "You may also like": the cards are asked for when the panel first opens ---- */
		var xs = $root.find('.imagint-mc__xs').get(0);
		var xsAsked = false;

		function askSuggestions() {
			if (!xs || xsAsked) {
				return;
			}
			xsAsked = true;
			xs.dispatchEvent(new window.CustomEvent('imagint_pc_request'));
		}

		if (xs) {
			// The cards may also arrive because the cart changed before the panel was ever opened.
			$(document.body).on('imagint_product_cards_loaded' + ns, function (e, el) {
				if (el === xs) {
					xsAsked = true;
				}
			});
		}

		function open() {
			$panel.prop('hidden', false);
			askSuggestions();
			$overlay.prop('hidden', false);
			// Next frame, so the slide-in transition runs.
			window.requestAnimationFrame(function () {
				$root.addClass('is-open');
			});
			$trigger.attr('aria-expanded', 'true');
			if (isSide && lock) {
				$('body').addClass('imagint-mc-locked');
			}
			// The side panel covers the page like a popup: keyboard users start inside it.
			if (isSide) {
				$panel.attr('aria-modal', 'true');
				window.requestAnimationFrame(function () {
					var $first = $root.find('.imagint-mc__close').first();
					if ($first.length) {
						$first[0].focus({ preventScroll: true });
					}
				});
			}
		}

		function close() {
			// Remember if the keyboard was inside the panel, to hand it back to the cart button.
			var hadFocus = isSide && $panel.length && $panel[0].contains(document.activeElement);
			$root.removeClass('is-open');
			$trigger.attr('aria-expanded', 'false');
			$('body').removeClass('imagint-mc-locked');
			window.setTimeout(function () {
				if (!$root.hasClass('is-open')) {
					$panel.prop('hidden', true);
					$overlay.prop('hidden', true);
				}
			}, isSide ? 300 : 0);
			if (hadFocus && $trigger.length) {
				$trigger[0].focus({ preventScroll: true });
			}
		}

		function toggle() {
			$root.hasClass('is-open') ? close() : open();
		}

		$trigger.on('click', function (e) {
			e.preventDefault();
			toggle();
		});
		$root.find('.imagint-mc__close').on('click', close);
		$overlay.on('click', close);

		$(document).on('keydown' + ns, function (e) {
			if (e.key === 'Escape' && $root.hasClass('is-open')) {
				close();
				$trigger.trigger('focus');
				return;
			}
			// Side panel: Tab and Shift+Tab stay inside it while it is open.
			if (e.key === 'Tab' && isSide && $root.hasClass('is-open') && $panel.length) {
				var items = $panel.find('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])').filter(function () {
					return this.getClientRects().length > 0 && window.getComputedStyle(this).visibility !== 'hidden';
				});
				if (!items.length) {
					e.preventDefault();
					return;
				}
				var first = items[0];
				var last = items[items.length - 1];
				var active = document.activeElement;
				var inside = $panel[0].contains(active);
				if (!inside) {
					e.preventDefault();
					(e.shiftKey ? last : first).focus();
				} else if (e.shiftKey && active === first) {
					e.preventDefault();
					last.focus();
				} else if (!e.shiftKey && active === last) {
					e.preventDefault();
					first.focus();
				}
			}
		});

		if (isDrop) {
			$(document).on('click' + ns, function (e) {
				if ($root.hasClass('is-open') && !$(e.target).closest($root).length) {
					close();
				}
			});
		}

		// Product added without a page reload (shop lists, quick add).
		if ($root.attr('data-open-on-add') === 'yes') {
			$(document.body).on('added_to_cart' + ns, function () {
				if (!$root.hasClass('is-open')) {
					open();
				}
			});
		}

		// Remove the document handlers when Elementor removes the widget.
		$root.on('remove', function () {
			$(document).off(ns);
			$(document.body).off(ns);
			$('body').removeClass('imagint-mc-locked');
		});

		if ($root.attr('data-editor-open') === 'yes') {
			open();
		}
	}

	$(window).on('elementor/frontend/init', function () {
		window.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_mini_cart.default', init);
	});
})(jQuery);
