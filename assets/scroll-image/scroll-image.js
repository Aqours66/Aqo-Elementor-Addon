/**
 * Scroll Image widget
 *
 * Each widget instance is initialised on its own via Elementor's
 * "element_ready" hook, so multiple widgets on one page (and live editing
 * inside the Elementor editor) work independently.
 */
(function ($) {
	'use strict';

	function initScrollImage($scope) {
		var root = $scope[0] ? $scope[0].querySelector('.scroll-image-widget') : null;

		if (!root || typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') {
			return;
		}

		gsap.registerPlugin(ScrollTrigger);

		var widgetId = 'sig-' + ($scope.data('id') || Math.random().toString(36).slice(2));

		// Clean up triggers from a previous render of this same widget (editor live-preview)
		ScrollTrigger.getAll().forEach(function (t) {
			if (t.vars && typeof t.vars.id === 'string' && t.vars.id.indexOf(widgetId) === 0) {
				t.kill();
			}
		});

		var images = root.querySelectorAll('.sig-image');
		var blocks = root.querySelectorAll('.sig-content-block');
		var trigger = parseFloat(root.getAttribute('data-trigger'));
		if (isNaN(trigger)) {
			trigger = 50;
		}

		function activate(index) {
			images.forEach(function (el) {
				var on = el.getAttribute('data-index') === String(index);
				el.classList.toggle('is-active', on);
				el.setAttribute('aria-hidden', on ? 'false' : 'true');
			});
			blocks.forEach(function (el) {
				var on = el.getAttribute('data-index') === String(index);
				el.classList.toggle('is-active', on);
				el.setAttribute('aria-current', on ? 'true' : 'false');
			});
		}

		var imagesColumn = root.querySelector('.sig-images-column');

		// When the layout is stacked (flex-direction: column) the sticky image covers the
		// top of the viewport, so the switch point is measured in the space left below it.
		function getTriggerPx() {
			var vh = window.innerHeight;
			var stacked = window.getComputedStyle(root).flexDirection.indexOf('column') === 0;

			if (stacked && imagesColumn) {
				var stickyTop = parseFloat(window.getComputedStyle(imagesColumn).top) || 0;
				var imageBottom = stickyTop + imagesColumn.offsetHeight;
				return imageBottom + (vh - imageBottom) * (trigger / 100);
			}

			return vh * (trigger / 100);
		}

		blocks.forEach(function (block, i) {
			var index = block.getAttribute('data-index');

			ScrollTrigger.create({
				id: widgetId + '-' + i,
				trigger: block,
				start: function () { return 'top ' + getTriggerPx() + 'px'; },
				end: function () { return 'bottom ' + getTriggerPx() + 'px'; },
				invalidateOnRefresh: true,
				onEnter: function () { activate(index); },
				onEnterBack: function () { activate(index); }
			});
		});

		ScrollTrigger.refresh();
	}

	function register() {
		elementorFrontend.hooks.addAction(
			'frontend/element_ready/scroll_image_widget.default',
			initScrollImage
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
