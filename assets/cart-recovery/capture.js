/*
 * Abandoned cart recovery: sends the guest's email address to the shop once the checkout field holds a
 * valid address, so a cart left behind can be followed up. Works with the classic and the block checkout.
 *
 * Settings: window.imagintCartCapture = { url, nonce }. Sends nothing for an invalid address, nothing
 * twice for the same address, and waits for the shopper to stop typing (or leave the field).
 */
(function () {
	'use strict';

	var cfg = window.imagintCartCapture;
	if (!cfg || !cfg.url) {
		return;
	}

	var last = '';
	var timer = null;
	var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

	function field(target) {
		return target && target.matches && target.matches('input[type="email"], #billing_email, #email') ? target : null;
	}

	function send(email, name) {
		if (!EMAIL.test(email) || email === last) {
			return;
		}
		last = email;
		var body = new URLSearchParams();
		body.append('action', 'imagint_ac_capture');
		body.append('nonce', cfg.nonce);
		body.append('email', email);
		if (name) {
			body.append('name', name);
		}
		try {
			window.fetch(cfg.url, { method: 'POST', body: body, credentials: 'same-origin', keepalive: true }).catch(function () {});
		} catch (e) {}
	}

	function firstName() {
		var el = document.querySelector('#billing_first_name, #billing-first_name, input[autocomplete="given-name"]');
		return el && el.value ? el.value.trim() : '';
	}

	function handle(e) {
		var el = field(e.target);
		if (!el) {
			return;
		}
		clearTimeout(timer);
		var wait = e.type === 'input' ? 900 : 0;
		timer = setTimeout(function () {
			send(el.value.trim(), firstName());
		}, wait);
	}

	document.addEventListener('input', handle, true);
	document.addEventListener('change', handle, true);
	document.addEventListener('blur', handle, true);
})();
