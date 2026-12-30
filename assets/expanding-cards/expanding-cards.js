/**
 * Expanding Cards widget
 *
 * Initialised once per widget instance, so several widgets on one page don't
 * interfere with each other and the widget works inside the Elementor editor.
 *
 * Accessibility: the element a visitor tabs to (the card itself, or the link around it)
 * carries aria-expanded, which follows the open card. Arrow keys, Home and End move between
 * cards. In hover mode, focusing a card by keyboard opens it, the same as hovering does.
 */
(function ($) {
	'use strict';

	function initExpandingCards($scope) {
		var wrapper = $scope[0] ? $scope[0].querySelector('.ecw-expanding-cards') : null;
		if (!wrapper) {
			return;
		}

		var cards = Array.prototype.slice.call(wrapper.querySelectorAll('.ecw-card'));
		var trigger = wrapper.getAttribute('data-trigger') === 'hover' ? 'hover' : 'click';

		// The thing that takes keyboard focus: the link around a card, or the card itself.
		function controlOf(card) {
			var parent = card.parentNode;
			return (parent && parent.classList && parent.classList.contains('ecw-card-link')) ? parent : card;
		}

		var controls = cards.map(controlOf);

		function activate(card) {
			cards.forEach(function (c, i) {
				var on = c === card;
				c.classList.toggle('active', on);
				controls[i].setAttribute('aria-expanded', on ? 'true' : 'false');
			});
		}

		function cardOf(el) {
			var node = el && el.closest ? el.closest('.ecw-card, .ecw-card-link') : null;
			if (!node) {
				return null;
			}
			return node.classList.contains('ecw-card') ? node : node.querySelector('.ecw-card');
		}

		cards.forEach(function (card) {
			if (trigger === 'hover') {
				card.addEventListener('mouseenter', function () { activate(card); });
			} else {
				card.addEventListener('click', function () { activate(card); });
			}
		});

		// Keyboard focus opens the card in hover mode (works for linked cards too, where the link has the focus).
		if (trigger === 'hover') {
			wrapper.addEventListener('focusin', function (e) {
				var card = cardOf(e.target);
				if (card) { activate(card); }
			});
		}

		wrapper.addEventListener('keydown', function (e) {
			var card = cardOf(e.target);
			if (!card || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) {
				return;
			}
			var control = controlOf(card);

			// Enter / Space on a card that is not a link opens it.
			if ((e.key === 'Enter' || e.key === ' ') && control === card && card.getAttribute('role') === 'button') {
				e.preventDefault();
				activate(card);
				return;
			}

			var i = controls.indexOf(control);
			var next = -1;
			switch (e.key) {
				case 'ArrowRight':
				case 'ArrowDown': next = (i + 1) % controls.length; break;
				case 'ArrowLeft':
				case 'ArrowUp': next = (i - 1 + controls.length) % controls.length; break;
				case 'Home': next = 0; break;
				case 'End': next = controls.length - 1; break;
				default: return;
			}
			e.preventDefault();
			controls[next].focus();
		});

		if (wrapper.getAttribute('data-default') === 'first' && cards.length) {
			activate(cards[0]);
		}
	}

	function register() {
		elementorFrontend.hooks.addAction(
			'frontend/element_ready/expanding_cards.default',
			initExpandingCards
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
