/*
 * Gift cards (front end): the balance check box of the shortcode [imagint_gift_card_balance].
 * Sends the code to the shop and shows the balance, or a message. Settings come from
 * window.imagintGiftCard = { url, nonce, error }. The answer is placed with textContent.
 */
(function () {
	'use strict';

	var cfg = window.imagintGiftCard;
	if (!cfg) {
		return;
	}

	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form || !form.hasAttribute || !form.hasAttribute('data-imagint-gc-balance')) {
			return;
		}
		e.preventDefault();

		var out = form.querySelector('.imagint-gc-balance-result');
		var code = form.elements.code.value.trim();
		if (!code) {
			return;
		}
		out.textContent = '...';

		var body = new URLSearchParams();
		body.append('action', 'imagint_gc_balance');
		body.append('nonce', cfg.nonce);
		body.append('code', code);

		window.fetch(cfg.url, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (r) {
				return r.json();
			})
			.then(function (res) {
				out.textContent = res && res.data && res.data.message ? res.data.message : cfg.error;
			})
			.catch(function () {
				out.textContent = cfg.error;
			});
	});
})();
