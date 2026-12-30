/**
 * Before/After Slider - range input version
 * The range input only sets the --position CSS variable; CSS does the rest.
 */
(function () {
	'use strict';

	function update(slider) {
		var container = slider.closest('.ba-container');
		if (container) {
			container.style.setProperty('--position', slider.value + '%');
		}
	}

	// Delegated listener: works for every slider, including ones re-rendered in the Elementor editor
	document.addEventListener('input', function (e) {
		if (e.target && e.target.classList && e.target.classList.contains('ba-slider')) {
			update(e.target);
		}
	});

	// Current Elementor device mode; falls back to the default breakpoints
	// if elementorFrontend is not ready yet.
	function deviceMode() {
		try {
			var m = window.elementorFrontend.getCurrentDeviceMode();
			if (m) { return m; }
		} catch (err) { /* not initialised yet */ }
		var w = window.innerWidth;
		return w <= 767 ? 'mobile' : (w <= 1024 ? 'tablet' : 'desktop');
	}

	// Pick the direction for the current device. A device without its own value
	// inherits from the next larger one (mobile -> tablet -> desktop).
	function applyDirection(container, mode) {
		var d = container.dataset;
		if (!d.dirDesktop) { return; }
		var dir;
		if (mode === 'mobile') {
			dir = d.dirMobile || d.dirTablet || d.dirDesktop;
		} else if (mode === 'tablet' || mode === 'mobile_extra') {
			dir = d.dirTablet || d.dirDesktop;
		} else {
			dir = d.dirDesktop;
		}
		container.classList.toggle('ba-vertical', dir === 'vertical');
		container.classList.toggle('ba-horizontal', dir !== 'vertical');
	}

	// Sync on load (browsers like Firefox restore old input values after a refresh)
	function syncAll(root) {
		var scope = root || document;
		scope.querySelectorAll('.ba-slider').forEach(update);
		var mode = deviceMode();
		scope.querySelectorAll('.ba-container[data-dir-desktop]').forEach(function (c) {
			applyDirection(c, mode);
		});
	}

	// Re-apply when the window (or the editor's responsive preview) changes size
	var resizeTimer;
	window.addEventListener('resize', function () {
		clearTimeout(resizeTimer);
		resizeTimer = setTimeout(function () { syncAll(); }, 100);
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { syncAll(); });
	} else {
		syncAll();
	}

	// Elementor editor / live preview. Elementor fires 'elementor/frontend/init'
	// through jQuery (a native addEventListener never sees it), and the event may
	// already have fired if this script loads late, so check for the hooks first.
	function register() {
		elementorFrontend.hooks.addAction(
			'frontend/element_ready/before_after_widget.default',
			function ($scope) {
				syncAll($scope[0]);
			}
		);
	}

	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		register();
	} else if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', register);
	}
})();
