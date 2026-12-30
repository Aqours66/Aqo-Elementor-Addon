/* Imagint Custom CSS - live preview inside the Elementor editor (fail-safe) */
(function () {
	'use strict';

	var registered = false;

	/* Same check as the PHP side: unbalanced { } would break the whole preview stylesheet */
	function balanced(css) {
		var depth = 0, quote = '', i, c;
		for (i = 0; i < css.length; i++) {
			c = css.charAt(i);
			if (quote) {
				if (c === '\\') { i++; } else if (c === quote) { quote = ''; }
				continue;
			}
			if (c === '/' && css.charAt(i + 1) === '*') {
				var end = css.indexOf('*/', i + 2);
				if (end === -1) { return false; }
				i = end + 1;
				continue;
			}
			if (c === '"' || c === "'") { quote = c; }
			else if (c === '{') { depth++; }
			else if (c === '}') { depth--; if (depth < 0) { return false; } }
		}
		return depth === 0 && !quote;
	}

	function register() {
		if (registered) {
			return;
		}
		if (typeof window.elementor === 'undefined' || !window.elementor.hooks || typeof window.elementor.hooks.addFilter !== 'function') {
			return;
		}
		registered = true;

		window.elementor.hooks.addFilter('editor/style/styleText', function (css, view) {
			try {
				if (!view || typeof view.getEditModel !== 'function') {
					return css;
				}
				var model = view.getEditModel();
				var settings = model && model.get && model.get('settings');
				var custom = settings && settings.get && settings.get('imagint_custom_css');

				if (custom && typeof custom === 'string' && balanced(custom)) {
					css += custom.replace(/selector/g, '.elementor-element.elementor-element-' + view.model.id);
				}
			} catch (e) {
				/* never break the editor because of live preview */
			}
			return css;
		});
	}

	register();

	if (!registered && window.jQuery) {
		window.jQuery(window).on('elementor:init', register);
	}
})();
