/* Theme Builder header: adds .is-scrolled once the page has scrolled past data-scroll-at px. */
(function () {
	'use strict';

	var header = document.getElementById('imagint-tb-header');
	if (!header || !header.hasAttribute('data-scroll-at')) return;

	var limit = parseInt(header.getAttribute('data-scroll-at'), 10);
	if (!limit || limit < 1) limit = 50;

	var waiting = false;

	function update() {
		waiting = false;
		var y = window.pageYOffset || document.documentElement.scrollTop || 0;
		header.classList.toggle('is-scrolled', y > limit);
	}

	window.addEventListener('scroll', function () {
		if (!waiting) {
			waiting = true;
			window.requestAnimationFrame(update);
		}
	}, { passive: true });

	update(); // The page may already be scrolled (reload, anchor link).
})();
