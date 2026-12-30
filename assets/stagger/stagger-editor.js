/**
 * Imagint Stagger: the "Play" button in the Elementor editor.
 *
 * The editor keeps every page still (stagger.js does nothing there), so the button in
 * Advanced > Stagger Children / Stagger Items runs the effect once on the element you are
 * editing, with the values currently set in the panel. Nothing is saved or left behind.
 * The animation itself is window.ImagintStagger.preview() inside the preview frame
 * (assets/stagger/stagger.js).
 */
(function () {
	'use strict';

	var config = window.imagintStaggerEditor || {};
	var ITEMS = config.items || {};
	var t = config.i18n || {};

	/** A slider value ({ size: 40 }) or a plain number; the fallback when it is empty. */
	function size(settings, key, fallback) {
		var raw = settings.get(key);
		var value = raw && typeof raw === 'object' ? raw.size : raw;
		value = parseFloat(value);
		return isNaN(value) ? fallback : value;
	}

	/** What stagger.js needs, from the panel values of one element. */
	function configFor(container) {
		var settings = container.settings;
		var type = container.model && container.model.get ? container.model.get('widgetType') : '';
		return {
			effect: settings.get('imagint_isg_effect') || 'fade_up',
			order: settings.get('imagint_isg_order') || 'forward',
			ease: settings.get('imagint_isg_easing') || 'smooth',
			step: size(settings, 'imagint_isg_step', 100),
			dur: size(settings, 'imagint_isg_duration', 700),
			delay: size(settings, 'imagint_isg_delay', 0),
			dist: size(settings, 'imagint_isg_distance', 40),
			// A widget animates its own items; a container may have a selector of its own.
			selector: ITEMS[type] || String(settings.get('imagint_isg_selector') || '').trim()
		};
	}

	function say(message) {
		var el = window.elementor;
		if (el && el.notifications && typeof el.notifications.showToast === 'function') {
			el.notifications.showToast({ message: message });
		}
	}

	/** The button was pressed: controlView is the button's control; its container is the element being edited. */
	function play(controlView) {
		var container = controlView && controlView.container;
		var view = container && container.view;
		var host = view && view.el;
		var frame = window.elementor && window.elementor.$preview && window.elementor.$preview[0];
		var api = frame && frame.contentWindow && frame.contentWindow.ImagintStagger;
		if (!host || !api) return 0;

		var count = api.preview(host, configFor(container));
		if (!count && t.nothing) say(t.nothing);
		return count;
	}

	function init() {
		var el = window.elementor;
		if (el && el.channels && el.channels.editor) {
			el.channels.editor.on('imagint:stagger:play', play);
		}
	}

	window.ImagintStaggerEditor = { configFor: configFor, play: play };

	if (window.elementor && window.elementor.channels) {
		init();
	} else if (window.jQuery) {
		window.jQuery(window).on('elementor:init', init);
	}
})();
