/**
 * Flex Hover Cards widget
 *
 * Runs once per widget instance so hovering a card only affects the cards in
 * the same widget, and it also works inside the Elementor editor.
 */
(function ($) {
	'use strict';

	function initFlexHoverCards($scope) {
		var container = $scope[0] ? $scope[0].querySelector('.flex-hover-container') : null;
		if (!container) {
			return;
		}

		var cards = Array.prototype.slice.call(container.querySelectorAll('.card'));
		if (!cards.length) {
			return;
		}

		var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

		function setAll() {
			cards.forEach(function (c) { c.classList.add('is-active'); });
		}

		function setOnly(card) {
			cards.forEach(function (c) { c.classList.toggle('is-active', c === card); });
		}

		// All cards start fully visible
		setAll();

		if (reduceMotion) {
			container.classList.add('motion-disabled');
			return;
		}

		// Touch: a tap opens that card; tapping anywhere outside the cards resets them
		// (touch browsers do not send mouseleave for taps on empty space).
		function onDocPointerDown(e) {
			if (!container.isConnected) {
				document.removeEventListener('pointerdown', onDocPointerDown);
				return;
			}
			if (e.pointerType === 'touch' && !container.contains(e.target)) {
				setAll();
			}
		}
		document.addEventListener('pointerdown', onDocPointerDown);

		cards.forEach(function (card) {
			card.addEventListener('pointerdown', function (e) {
				if (e.pointerType === 'touch') { setOnly(card); }
			});
			card.addEventListener('mouseenter', function () { setOnly(card); });
			card.addEventListener('mouseleave', setAll);
			card.addEventListener('focusin', function () { setOnly(card); });
			card.addEventListener('focusout', setAll);
		});
	}

	function register() {
		elementorFrontend.hooks.addAction(
			'frontend/element_ready/flex_hover_cards.default',
			initFlexHoverCards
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
