/* Photo Album Stack: touch screens have no hover, so the pile changes pose when the album
   is near the middle of the screen (the same change hover gives on desktop). */
(function ($) {
	'use strict';

	function init($scope) {
		var wrap = $scope[0] ? $scope[0].querySelector('.pa-wrap') : null;
		if (!wrap || wrap.dataset.paTouch === '1') {
			return;
		}
		wrap.dataset.paTouch = '1';

		if (!window.matchMedia || !window.matchMedia('(hover: none)').matches) {
			return;
		}
		if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
			return;
		}

		var io = new IntersectionObserver(function (entries) {
			if (!wrap.isConnected) {
				io.disconnect();
				return;
			}
			entries.forEach(function (entry) {
				entry.target.classList.toggle('is-inview', entry.isIntersecting);
			});
		}, { rootMargin: '-25% 0px -25% 0px', threshold: 0 });

		Array.prototype.forEach.call(wrap.querySelectorAll('.pa-album'), function (album) {
			io.observe(album);
		});
	}

	function register() {
		elementorFrontend.hooks.addAction('frontend/element_ready/imagint_photo_album.default', init);
	}

	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		register();
	} else {
		$(window).on('elementor/frontend/init', register);
	}
})(jQuery);
