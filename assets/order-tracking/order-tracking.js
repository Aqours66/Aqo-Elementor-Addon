/** Order Tracking widget. Delegated, so it also works inside popups. */
(function () {
	'use strict';

	function send(url, data) {
		return fetch(url, { method: 'POST', credentials: 'same-origin', body: data }).then(function (response) {
			return response.json();
		});
	}

	document.addEventListener('submit', function (event) {
		var form = event.target.closest('.imagint-track__form');
		if (!form) {
			return;
		}
		event.preventDefault();

		var box = form.closest('.imagint-track');
		var submit = form.querySelector('[type="submit"]');
		var message = box.querySelector('.imagint-track__message');
		var result = box.querySelector('.imagint-track__result');
		if (box.dataset.preview || submit.disabled) {
			return;
		}
		submit.disabled = true;
		message.textContent = '';
		result.innerHTML = '';

		var nonceData = new FormData();
		nonceData.append('action', 'imagint_track_nonce');

		send(box.dataset.ajax, nonceData).then(function (fresh) {
			var data = new FormData(form);
			data.append('action', 'imagint_track');
			data.append('nonce', fresh.data.nonce);
			return send(box.dataset.ajax, data);
		}).then(function (response) {
			if (response.success) {
				result.innerHTML = response.data.html; // Escaped on the server.
			} else {
				message.textContent = response.data.message;
			}
		}).catch(function () {
			message.textContent = 'Something went wrong. Please try again.';
		}).then(function () {
			submit.disabled = false;
		});
	});
})();
