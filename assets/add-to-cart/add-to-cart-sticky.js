/**
 * Imagint WooCommerce Add to Cart: sticky bar.
 *
 * The bar is printed next to the real button (inside a holder). Here it is
 * moved to the end of <body> (a fixed bar breaks inside parents with a
 * transform), shown once the real button has scrolled out of view, and hidden
 * when it is back. Its button presses the real one, so the quantity and every
 * WooCommerce / theme handler still apply. Products that need a choice scroll
 * the visitor up to the options instead.
 *
 * In the Elementor editor the bar stays in place and visible, to be styled.
 */
(function () {
	'use strict';

	function isEdit() {
		return !!(window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode());
	}

	function setup(scope) {
		var root = scope && scope[0] ? scope[0] : scope;
		if (!root || !root.querySelector) {
			return;
		}
		var holder = root.querySelector('.imagint-atc-sticky-holder');
		var main = root.querySelector('.imagint-atc');
		if (!holder || !main) {
			return;
		}
		var id = holder.getAttribute('data-sticky-for');
		var bar = holder.querySelector('.imagint-atc-sticky');
		var btn = holder.querySelector('.imagint-atc-sticky__btn');

		// A re-render in the editor leaves the old moved copy behind: drop it.
		Array.prototype.forEach.call(document.body.querySelectorAll('.imagint-atc-sticky-holder[data-sticky-for="' + id + '"]'), function (old) {
			if (old !== holder && old.parentNode === document.body) {
				old.parentNode.removeChild(old);
			}
		});

		if (isEdit()) {
			return;
		}

		document.body.appendChild(holder);
		var target = main.querySelector('.imagint-atc__row') || main;

		function press() {
			var real = main.querySelector('.imagint-atc__btn');
			if (btn.getAttribute('data-mode') === 'press' && real) {
				real.click();
				return;
			}
			target.scrollIntoView({ behavior: 'smooth', block: 'center' });
			var focusable = main.querySelector('select, input, button, a');
			if (focusable) {
				window.setTimeout(function () { focusable.focus({ preventScroll: true }); }, 400);
			}
		}
		btn.addEventListener('click', press);

		function show(on) {
			bar.classList.toggle('is-visible', on);
			bar.setAttribute('aria-hidden', on ? 'false' : 'true');
		}
		bar.setAttribute('aria-hidden', 'true');

		if (!('IntersectionObserver' in window)) {
			return;
		}
		new IntersectionObserver(function (entries) {
			var e = entries[entries.length - 1];
			// Only once the button has been scrolled past (it is above the screen), not while it is still below.
			show(!e.isIntersecting && e.boundingClientRect.top < 0);
		}).observe(target);
	}

	// Elementor announces itself with a jQuery event (same as the other widgets here).
	jQuery(window).on('elementor/frontend/init', function () {
		window.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_add_to_cart.default', setup);
	});
})();
