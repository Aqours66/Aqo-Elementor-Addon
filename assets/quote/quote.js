/*
 * Request a quote (front end): opens the form from any [data-imagint-quote] button, sends it to the
 * shop and shows the answer.
 *
 * The button says where it was clicked: data-imagint-quote="product" (with data-product and the
 * quantity found next to it) or "cart" (the server reads the cart itself). Settings come from
 * window.imagintQuote = { url, nonce, sending, error }.
 *
 * Keyboard: Escape closes the form, Tab stays inside it while it is open, and focus returns to the
 * button that opened it. If the page was cached for so long that the security token expired, a fresh
 * token is fetched and the request is sent once more.
 */
(function () {
	'use strict';

	var cfg = window.imagintQuote || {};
	var modal = null;
	var form = null;
	var opener = null;

	function find() {
		modal = document.getElementById('imagint-quote-modal');
		form = modal ? modal.querySelector('.imagint-quote-form') : null;
		return !!form;
	}

	function status(text, bad) {
		var el = form.querySelector('.imagint-quote-status');
		el.textContent = text || '';
		el.classList.toggle('is-error', !!bad);
	}

	function quantityNear(btn) {
		var scope = btn.closest('form.cart') || btn.closest('.product') || document;
		var q = scope.querySelector('input.qty, input[name="quantity"]');
		var n = q ? parseInt(q.value, 10) : 1;
		return isNaN(n) || n < 1 ? 1 : Math.min(n, 999);
	}

	/** The variation chosen on a variable product, when there is one. */
	function variationNear(btn) {
		var scope = btn.closest('form.cart');
		var v = scope ? scope.querySelector('input[name="variation_id"]') : null;
		var n = v ? parseInt(v.value, 10) : 0;
		return n > 0 ? n : 0;
	}

	function open(btn) {
		if (!find()) {
			return;
		}
		opener = btn;
		var source = btn.getAttribute('data-imagint-quote') === 'cart' ? 'cart' : 'product';
		form.elements.source.value = source;
		var variation = source === 'product' ? variationNear(btn) : 0;
		form.elements.product_id.value = variation || btn.getAttribute('data-product') || '0';
		form.elements.qty.value = source === 'product' ? quantityNear(btn) : 1;
		status('');
		form.classList.remove('is-done');
		modal.hidden = false;
		document.documentElement.classList.add('imagint-quote-open');
		var first = form.querySelector('input[name="name"]');
		if (first) {
			first.focus();
		}
	}

	function close() {
		if (!modal) {
			return;
		}
		modal.hidden = true;
		document.documentElement.classList.remove('imagint-quote-open');
		if (opener && opener.focus) {
			opener.focus();
		}
	}

	function post(nonce) {
		var body = new URLSearchParams(new FormData(form));
		body.set('action', 'imagint_quote_submit');
		body.set('nonce', nonce);
		return window.fetch(cfg.url, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) {
			return r.json().catch(function () {
				return { success: false, data: {} };
			});
		});
	}

	function send(retry) {
		status(cfg.sending || '...');
		form.querySelector('.imagint-quote-send').disabled = true;

		post(cfg.nonce).then(function (res) {
			var data = res && res.data ? res.data : {};
			// An old page: the token has expired. Get a fresh one and try once more.
			if (!res.success && data.nonce && !retry) {
				var fresh = new URLSearchParams();
				fresh.set('action', 'imagint_quote_nonce');
				return window.fetch(cfg.url, { method: 'POST', body: fresh, credentials: 'same-origin' })
					.then(function (r) {
						return r.json();
					})
					.then(function (n) {
						if (n && n.success && n.data && n.data.nonce) {
							cfg.nonce = n.data.nonce;
							return send(true);
						}
						throw new Error('nonce');
					});
			}
			form.querySelector('.imagint-quote-send').disabled = false;
			if (res.success) {
				status(data.message || '', false);
				form.classList.add('is-done');
				form.reset();
			} else {
				status(data.message || cfg.error, true);
			}
		}).catch(function () {
			form.querySelector('.imagint-quote-send').disabled = false;
			status(cfg.error || '', true);
		});
	}

	document.addEventListener('click', function (e) {
		var t = e.target;
		if (!t || !t.closest) {
			return;
		}
		var btn = t.closest('[data-imagint-quote]');
		if (btn) {
			e.preventDefault();
			open(btn);
			return;
		}
		if (t.closest('[data-imagint-quote-close]') || (modal && t === modal)) {
			close();
		}
	});

	document.addEventListener('keydown', function (e) {
		if (!modal || modal.hidden) {
			return;
		}
		if (e.key === 'Escape') {
			close();
			return;
		}
		if (e.key === 'Tab') {
			var f = modal.querySelectorAll('button, input:not([tabindex="-1"]), textarea, select, a[href]');
			if (!f.length) {
				return;
			}
			var first = f[0];
			var last = f[f.length - 1];
			if (e.shiftKey && document.activeElement === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && document.activeElement === last) {
				e.preventDefault();
				first.focus();
			}
		}
	});

	document.addEventListener('submit', function (e) {
		if (!e.target || !e.target.classList || !e.target.classList.contains('imagint-quote-form')) {
			return;
		}
		e.preventDefault();
		form = e.target;
		var email = form.elements.email.value.trim();
		if (!form.elements.name.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
			status(form.elements.name.value.trim() ? (form.elements.email.getAttribute('data-error') || 'Please enter a valid email address.') : 'Please enter your name.', true);
			return;
		}
		send(false);
	});
})();
