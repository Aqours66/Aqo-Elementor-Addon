/* Diamond Gallery: touch screens have no hover, so diamonds near the middle of the screen
   morph into squares while you scroll (the same effect hover gives on desktop). */
(function ($) {
	'use strict';

	function init($scope) {
		var gallery = $scope[0] ? $scope[0].querySelector('.dg-gallery') : null;
		if (!gallery || gallery.dataset.dgTouch === '1') {
			return;
		}
		gallery.dataset.dgTouch = '1';

		if (!window.matchMedia || !window.matchMedia('(hover: none)').matches) {
			return;
		}
		if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
			return;
		}

		var io = new IntersectionObserver(function (entries) {
			if (!gallery.isConnected) {
				io.disconnect();
				return;
			}
			entries.forEach(function (entry) {
				entry.target.classList.toggle('is-inview', entry.isIntersecting);
			});
		}, { rootMargin: '-30% 0px -30% 0px', threshold: 0 });

		Array.prototype.forEach.call(gallery.querySelectorAll('.dg-item'), function (item) {
			io.observe(item);
		});
	}

	function register() {
		elementorFrontend.hooks.addAction('frontend/element_ready/diamond_gallery.default', init);
	}

	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		register();
	} else {
		$(window).on('elementor/frontend/init', register);
	}
})(jQuery);
