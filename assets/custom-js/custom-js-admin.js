/* Imagint Custom JS manager: toggle + priority (AJAX), import panel, JS / PHP type switch */
(function ($) {
	'use strict';

	var cfg = window.ImagintCustomJS || {};

	function fail($el, revert, message) {
		if (typeof revert === 'function') {
			revert();
		}
		window.alert(message || cfg.error || 'Error');
	}

	$(document).on('change', '.imagint-js-toggle', function () {
		var $el = $(this);
		var state = $el.is(':checked') ? 1 : 0;

		$el.prop('disabled', true);

		$.post(cfg.ajaxurl, {
			action: 'imagint_js_toggle',
			nonce: cfg.nonce,
			id: $el.data('id'),
			state: state
		}).done(function (res) {
			if (res && res.success) {
				$el.closest('tr')
					.toggleClass('imagint-row-active', !!state)
					.toggleClass('imagint-row-inactive', !state);
			} else {
				var phpError = res && res.data && res.data.message === 'php_syntax';
				fail($el, function () { $el.prop('checked', !state); }, phpError ? cfg.phpFail : '');
			}
		}).fail(function () {
			fail($el, function () { $el.prop('checked', !state); });
		}).always(function () {
			$el.prop('disabled', false);
		});
	});

	$(document).on('change', '.imagint-js-priority', function () {
		var $el = $(this);

		$.post(cfg.ajaxurl, {
			action: 'imagint_js_priority',
			nonce: cfg.nonce,
			id: $el.data('id'),
			priority: parseInt($el.val(), 10) || 0
		}).fail(function () {
			fail($el);
		});
	});

	/* ---- Type switch (JavaScript / PHP) on the edit screen ---- */
	function currentType() {
		var sel = document.getElementById('imagint-js-type');
		return sel ? sel.value : 'js';
	}

	function applyEditorMode() {
		var ed = window.ImagintCodeEditor;
		if (!ed || !ed.codemirror) { return; }
		var cm = ed.codemirror;
		if (typeof cm.imagintMode === 'undefined') {
			cm.imagintMode = cm.getOption('mode');
			cm.imagintLint = cm.getOption('lint');
		}
		var php = currentType() === 'php';
		cm.setOption('mode', php ? 'text/x-php' : cm.imagintMode);
		cm.setOption('lint', php ? false : cm.imagintLint); /* the JS linter must not judge PHP */
	}

	function applyType() {
		var php = currentType() === 'php';
		$('.imagint-js-only').toggle(!php);
		$('.imagint-php-only').toggle(php);
		applyEditorMode();
		if (typeof showSyntax === 'function') { showSyntax(); }
	}

	$(document).on('change', '#imagint-js-type', applyType);
	$(document).on('imagint-editor-ready', applyEditorMode);

	/* ---- Syntax check on the edit screen (parse only, the code is never run) ---- */
	function currentCode() {
		var ta = document.getElementById('imagint-js-code');
		if (!ta) { return null; }
		var cm = ta.parentNode && ta.parentNode.querySelector('.CodeMirror');
		return cm && cm.CodeMirror ? cm.CodeMirror.getValue() : ta.value;
	}

	function syntaxError() {
		var code = currentCode();
		if (code === null || !code.trim()) { return ''; }
		if (currentType() === 'php') { return ''; } /* PHP is checked on the server when you save */
		try {
			/* new Function() only compiles the text, it does not execute it */
			new Function(code);
		} catch (e) {
			if (e instanceof SyntaxError) { return e.message; }
		}
		return '';
	}

	function showSyntax() {
		var ta = document.getElementById('imagint-js-code');
		if (!ta) { return ''; }
		var msg = syntaxError();
		var $box = $('#imagint-js-syntax');
		if (!$box.length) {
			$box = $('<div id="imagint-js-syntax" class="notice notice-warning inline" style="display:none;margin:8px 0 0"><p></p></div>');
			$(ta).closest('td').append($box);
		}
		if (msg) {
			$box.find('p').text((cfg.syntax || 'Syntax error: %s').replace('%s', msg));
			$box.show();
		} else {
			$box.hide();
		}
		return msg;
	}

	var syntaxTimer;
	$(document).on('keyup input change', '#imagint-js-code, #imagint-js-code ~ .CodeMirror', function () {
		clearTimeout(syntaxTimer);
		syntaxTimer = setTimeout(showSyntax, 500);
	});

	$(document).on('submit', 'form', function (e) {
		if (!document.getElementById('imagint-js-code') || !$.contains(this, document.getElementById('imagint-js-code'))) { return; }
		if (showSyntax() && !window.confirm(cfg.confirm || 'This script has a syntax error. Save anyway?')) {
			e.preventDefault();
		}
	});

	$(function () { setTimeout(applyType, 800); });

	$(document).on('click', '#imagint-js-import-toggle', function () {
		$('#imagint-js-import-form').slideToggle(150);
	});
})(jQuery);
