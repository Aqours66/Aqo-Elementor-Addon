/**
 * System Status: "Copy report" button.
 */
(function () {
	'use strict';

	var button = document.getElementById('eaa-status-copy');
	var field = document.getElementById('eaa-status-report');
	var live = document.getElementById('eaa-status-copy-live');
	if (!button || !field) {
		return;
	}

	var label = button.textContent;

	function done() {
		var text = button.getAttribute('data-done') || '';
		button.textContent = text;
		if (live) {
			live.textContent = text;
		}
		setTimeout(function () {
			button.textContent = label;
			if (live) {
				live.textContent = '';
			}
		}, 2000);
	}

	button.addEventListener('click', function () {
		// A closed <details> cannot be selected, which the old copy method needs.
		var box = field.closest('details');
		if (box) { box.open = true; }
		field.focus();
		field.select();
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(field.value).then(done, function () {
				if (document.execCommand('copy')) { done(); }
			});
		} else if (document.execCommand('copy')) {
			done();
		}
	});
})();
