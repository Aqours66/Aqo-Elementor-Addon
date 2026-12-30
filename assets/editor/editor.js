/* Imagint widgets, Elementor editor only.
   Marks the settings panel of every Imagint widget with the class
   "imagint-panel" so editor.css can tidy it. Other widgets are not touched. */
(function () {
	'use strict';

	var names = (window.ImagintEditorPanel && window.ImagintEditorPanel.widgets) || [];

	function mark(panel, model) {
		try {
			if (names.indexOf(model.get('widgetType')) < 0) return;
			var view = panel.getCurrentPageView();
			if (view && view.$el) view.$el.addClass('imagint-panel');
		} catch (e) { /* panel not ready: leave it as Elementor draws it */ }
	}

	function init() {
		if (window.elementor && elementor.hooks) {
			elementor.hooks.addAction('panel/open_editor/widget', mark);
		}
	}

	if (window.elementor && elementor.hooks) {
		init();
	} else if (window.jQuery) {
		jQuery(window).on('elementor:init', init);
	}
})();
