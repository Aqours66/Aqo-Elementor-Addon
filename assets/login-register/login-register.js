/**
 * Login / Register widget. Events are delegated from the document, so the form
 * also works inside popups and off-canvas panels loaded later.
 */
(function () {
	'use strict';

	function message(box, text, isError) {
		var el = box.querySelector('.imagint-auth__message');
		el.textContent = text;
		el.classList.toggle('is-error', !!isError);
	}

	function show(box, mode) {
		box.querySelectorAll('.imagint-auth__form').forEach(function (form) {
			form.hidden = form.dataset.mode !== mode;
		});
		box.querySelectorAll('.imagint-auth__tab').forEach(function (tab) {
			tab.setAttribute('aria-pressed', tab.dataset.show === mode ? 'true' : 'false');
		});
		var social = box.querySelector('.imagint-auth__social');
		if (social) {
			social.hidden = mode === 'lost';
		}
		message(box, '');
	}

	function send(url, data) {
		return fetch(url, { method: 'POST', credentials: 'same-origin', body: data }).then(function (response) {
			return response.json();
		});
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest('.imagint-auth [data-show]');
		if (button) {
			show(button.closest('.imagint-auth'), button.dataset.show);
		}
	});

	// Tell the server which page to come back to (popups and templates have no address of their own).
	document.addEventListener('click', function (event) {
		var link = event.target.closest('.imagint-auth__provider');
		if (!link) {
			return;
		}
		if (link.closest('.imagint-auth').dataset.preview) {
			event.preventDefault();
			return;
		}
		var url = new URL(link.href, window.location.href);
		url.searchParams.set('back', window.location.href);
		link.href = url.toString();
	});

	document.addEventListener('submit', function (event) {
		var form = event.target.closest('.imagint-auth__form');
		if (!form) {
			return;
		}
		event.preventDefault();

		var box = form.closest('.imagint-auth');
		var submit = form.querySelector('[type="submit"]');
		if (box.dataset.preview || submit.disabled) {
			return;
		}
		submit.disabled = true;
		form.setAttribute('aria-busy', 'true');
		message(box, '');

		var url = box.dataset.ajax;
		var nonceData = new FormData();
		nonceData.append('action', 'imagint_auth_nonce');

		function done() {
			submit.disabled = false;
			form.removeAttribute('aria-busy');
		}

		send(url, nonceData).then(function (fresh) {
			var data = new FormData(form);
			data.append('action', 'imagint_auth');
			data.append('nonce', fresh.data.nonce);
			return send(url, data);
		}).then(function (result) {
			var info = result.data || {};
			message(box, info.message || '', !result.success);
			if (result.success && info.redirect !== undefined) {
				if (info.redirect) {
					window.location.assign(info.redirect);
				} else {
					window.location.reload();
				}
				return;
			}
			if (result.success) {
				form.reset();
			}
			done();
		}).catch(function () {
			// Usually a security plugin that needs its own login screen.
			done();
			message(box, 'Something went wrong. ', true);
			var link = document.createElement('a');
			link.href = box.dataset.fallback;
			link.textContent = 'Use the standard sign-in page';
			box.querySelector('.imagint-auth__message').appendChild(link);
		});
	});
})();
