/**
 * WooCommerce Quick View.
 *
 * One popup for the whole page. A click on any .iqv-btn (it also works for
 * buttons that arrive later, for example from a Loop Grid "Load more")
 * fetches the product from the server, shows it, and lets the visitor pick
 * options and add it to the cart without leaving the page.
 *
 * The popup lives in the page body, so the colours chosen in the widget
 * (CSS variables on the widget) are copied onto the popup when it opens.
 */
(function ($) {
	'use strict';

	var VARS = [
		'--iqv-overlay', '--iqv-bg', '--iqv-text', '--iqv-title', '--iqv-price',
		'--iqv-accent', '--iqv-accent-text', '--iqv-radius', '--iqv-width',
		'--iqv-title-size', '--iqv-price-size'
	];
	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), summary, [contenteditable="true"], [tabindex]:not([tabindex="-1"])';
	var CLOSE_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>';

	var modal, dialog, body, closeBtn;
	var lastFocus = null;
	var current = null;
	var token = 0;
	var cache = {};
	var savedPadding = '';
var inertEls = [];

	function isEditMode() {
		return !!(window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode());
	}

	/* ---------------- Popup shell ---------------- */
	function build() {
		if (modal) { return; }

		modal = document.createElement('div');
		modal.className = 'iqv-modal';
		modal.innerHTML =
			'<div class="iqv-overlay" data-iqv-close></div>' +
			'<div class="iqv-dialog" role="dialog" aria-modal="true" tabindex="-1">' +
				'<button type="button" class="iqv-close" data-iqv-close>' + CLOSE_ICON + '</button>' +
				'<div class="iqv-body"></div>' +
			'</div>';
		document.body.appendChild(modal);

		dialog = modal.querySelector('.iqv-dialog');
		body = modal.querySelector('.iqv-body');
		closeBtn = modal.querySelector('.iqv-close');

		modal.addEventListener('click', function (e) {
			if (e.target.closest && e.target.closest('[data-iqv-close]')) { close(); }
		});

		document.addEventListener('keydown', function (e) {
			if (!modal.classList.contains('is-open')) { return; }
			if (e.key === 'Escape' || e.key === 'Esc') {
				e.preventDefault();
				close();
				return;
			}
			if (e.key === 'Tab') { trapFocus(e); }
		});

		// Something else moved focus out of the popup (a script, a click on the page): bring it back.
		document.addEventListener('focusin', function (e) {
			if (!modal.classList.contains('is-open') || dialog.contains(e.target)) { return; }
			dialog.focus();
		});

		bindContentEvents();
	}

	function focusables() {
		// getClientRects() is empty for hidden elements, and (unlike offsetParent) also right for position:fixed ones.
		return Array.prototype.filter.call(dialog.querySelectorAll(FOCUSABLE), function (el) {
			return el.getClientRects().length > 0 && window.getComputedStyle(el).visibility !== 'hidden';
		});
	}

	function trapFocus(e) {
		var items = focusables();
		if (!items.length) {
			e.preventDefault();
			dialog.focus();
			return;
		}
		var first = items[0];
		var last = items[items.length - 1];
		var active = document.activeElement;
		// Focus that ended up outside the popup (for example after the content was replaced) comes back in.
		if (!dialog.contains(active)) {
			e.preventDefault();
			(e.shiftKey ? last : first).focus();
			return;
		}
		if (e.shiftKey && (active === first || active === dialog)) {
			e.preventDefault();
			last.focus();
		} else if (!e.shiftKey && active === last) {
			e.preventDefault();
			first.focus();
		}
	}

	// While the popup is open the page behind it can not be reached with the keyboard or a screen reader.
	function setBackgroundInert(on) {
		if (on) {
			Array.prototype.forEach.call(document.body.children, function (el) {
				if (el === modal || el.hasAttribute('inert') || /^(SCRIPT|STYLE|LINK|NOSCRIPT)$/.test(el.tagName)) { return; }
				el.setAttribute('inert', '');
				inertEls.push(el);
			});
			return;
		}
		inertEls.forEach(function (el) { el.removeAttribute('inert'); });
		inertEls = [];
	}

	function lockScroll() {
		var bar = window.innerWidth - document.documentElement.clientWidth;
		savedPadding = document.body.style.paddingRight;
		document.documentElement.classList.add('iqv-lock');
		if (bar > 0) {
			document.body.style.paddingRight = bar + 'px';
		}
	}

	function unlockScroll() {
		document.documentElement.classList.remove('iqv-lock');
		document.body.style.paddingRight = savedPadding;
	}

	/* ---------------- Open / close ---------------- */
	function open(btn) {
		build();

		var d = btn.dataset;
		current = {
			addUrl: d.addUrl || '',
			afterAdd: d.afterAdd === 'close' ? 'close' : 'message',
			txtViewCart: d.txtViewCart || 'View cart',
			txtError: d.txtError || 'Sorry, this product could not be loaded.',
			txtLoading: d.txtLoading || 'Loading…'
		};

		// Copy the look chosen in the widget onto the popup.
		var wrap = btn.closest('.iqv-wrap') || btn;
		var cs = window.getComputedStyle(wrap);
		VARS.forEach(function (name) {
			var val = cs.getPropertyValue(name).trim();
			if (val) { modal.style.setProperty(name, val); } else { modal.style.removeProperty(name); }
		});

		closeBtn.setAttribute('aria-label', d.txtClose || 'Close');
		lastFocus = btn;

		if (!modal.classList.contains('is-open')) {
			modal.classList.add('is-open');
			lockScroll();
			setBackgroundInert(true);
		}

		showLoading();
		dialog.focus();
		load(d);
	}

	function close() {
		if (!modal || !modal.classList.contains('is-open')) { return; }
		token++;
		modal.classList.remove('is-open');
		unlockScroll();
		setBackgroundInert(false);
		body.innerHTML = '';
		if (lastFocus && document.body.contains(lastFocus)) {
			lastFocus.focus();
		}
		lastFocus = null;
		current = null;
	}

	function showLoading() {
		dialog.setAttribute('aria-busy', 'true');
		dialog.removeAttribute('aria-labelledby');
		dialog.setAttribute('aria-label', current.txtLoading);
		body.innerHTML = '<div class="iqv-loading" role="status"><span class="iqv-spinner" aria-hidden="true"></span><span></span></div>';
		body.querySelector('.iqv-loading span:last-child').textContent = current.txtLoading;
	}

	function showError() {
		dialog.removeAttribute('aria-busy');
		body.innerHTML = '<div class="iqv-error" role="alert"></div>';
		body.firstChild.textContent = current ? current.txtError : '';
	}

	/* ---------------- Fetch the product ---------------- */
	function load(d) {
		var params = new URLSearchParams({
			product_id: d.productId,
			thumbs: d.thumbs || '1',
			rating: d.rating || '1',
			excerpt: d.excerpt || '1',
			meta: d.meta || '1',
			details: d.details || '1',
			details_text: d.detailsText || ''
		});
		var base = d.viewUrl || '';
		var url = base + (base.indexOf('?') > -1 ? '&' : '?') + params.toString();
		var mine = ++token;

		if (cache[url]) {
			show(cache[url]);
			return;
		}

		fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (mine !== token || !current) { return; }
				if (res && res.success && res.data && res.data.html) {
					cache[url] = res.data.html;
					show(res.data.html);
				} else {
					showError();
				}
			})
			.catch(function () {
				if (mine === token && current) { showError(); }
			});
	}

	function show(html) {
		body.innerHTML = html;
		dialog.removeAttribute('aria-busy');
		dialog.removeAttribute('aria-label');
		dialog.setAttribute('aria-labelledby', 'iqv-title');

		var $content = $(body);
		var $form = $content.find('form.variations_form');
		if ($form.length) {
			if ($.fn.wc_variation_form) {
				$form.wc_variation_form();
			}
			// The picture follows the chosen option.
			$form.on('found_variation', function (e, variation) {
				if (variation && variation.image && variation.image.src) {
					swapMain({
						src: variation.image.src,
						srcset: variation.image.srcset || '',
						sizes: variation.image.sizes || '',
						alt: variation.image.alt || ''
					}, false);
				}
			});
			$form.on('reset_image', function () {
				restoreMain();
			});
		}

		dialog.focus();
		$(document.body).trigger('imagint_quick_view_loaded', [$content]);
	}

	/* ---------------- Pictures ---------------- */
	function mainImg() {
		return body.querySelector('.iqv-main-img');
	}

	// remember = true keeps the picture as the one to return to when options are reset.
	function swapMain(a, remember) {
		var img = mainImg();
		if (!img) { return; }
		if (!img._iqvOrig) {
			img._iqvOrig = {
				src: img.getAttribute('src') || '',
				srcset: img.getAttribute('srcset') || '',
				sizes: img.getAttribute('sizes') || '',
				alt: img.getAttribute('alt') || ''
			};
		}
		setImg(img, a);
		if (remember) { img._iqvOrig = a; }
	}

	function restoreMain() {
		var img = mainImg();
		if (img && img._iqvOrig) { setImg(img, img._iqvOrig); }
	}

	function setImg(img, a) {
		// Drop srcset first, so the browser does not keep choosing the old picture.
		img.removeAttribute('srcset');
		img.removeAttribute('sizes');
		img.setAttribute('src', a.src);
		if (a.srcset) { img.setAttribute('srcset', a.srcset); }
		if (a.sizes) { img.setAttribute('sizes', a.sizes); }
		img.setAttribute('alt', a.alt || '');
	}

	/* ---------------- Popup events ---------------- */
	function bindContentEvents() {
		var $modal = $(modal);

		$modal.on('click', '.iqv-thumb', function () {
			var t = this;
			swapMain({
				src: t.getAttribute('data-src'),
				srcset: t.getAttribute('data-srcset') || '',
				sizes: t.getAttribute('data-sizes') || '',
				alt: t.getAttribute('data-alt') || ''
			}, true);
			$modal.find('.iqv-thumb').removeClass('is-active');
			$(t).addClass('is-active');
		});

		// Add to cart without leaving the page.
		$modal.on('submit', 'form.cart', function (e) {
			var form = this;

			// An external product is a plain link to another site.
			if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') { return; }

			e.preventDefault();
			if (!current || form.getAttribute('data-iqv-busy') === '1') { return; }

			var $btn = $(form).find('.single_add_to_cart_button').first();
			if ($btn.is('.disabled, :disabled')) { return; }

			var data = new FormData(form);
			var sub = e.originalEvent && e.originalEvent.submitter;
			if (sub && sub.name && !data.has(sub.name)) {
				data.append(sub.name, sub.value);
			}
			if (!data.get('add-to-cart')) {
				var holder = body.querySelector('.iqv-content');
				data.set('add-to-cart', holder ? holder.getAttribute('data-product-id') : '');
			}

			var mine = token;
			var opts = current;
			form.setAttribute('data-iqv-busy', '1');
			$btn.addClass('is-loading').attr('aria-busy', 'true');
			clearMsg();

			fetch(opts.addUrl, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (mine !== token || !modal.classList.contains('is-open')) { return; }
					if (res && res.success && res.data) {
						added(res.data, $btn, opts);
					} else {
						message('error', (res && res.data && res.data.message) || opts.txtError);
					}
				})
				.catch(function () {
					if (mine === token && modal.classList.contains('is-open')) { message('error', opts.txtError); }
				})
				.then(function () {
					form.removeAttribute('data-iqv-busy');
					$btn.removeClass('is-loading').removeAttr('aria-busy');
				});
		});
	}

	function added(data, $btn, opts) {
		// Refresh the mini cart and every other cart fragment on the page.
		if (data.fragments) {
			$.each(data.fragments, function (selector, html) {
				$(selector).replaceWith(html);
			});
			$(document.body).trigger('wc_fragments_loaded');
		}
		$(document.body).trigger('added_to_cart', [data.fragments, data.cart_hash, $btn]);

		// WooCommerce's own script may add a "View cart" link beside the button: ours is enough.
		$(body).find('.added_to_cart').remove();

		if (opts.afterAdd === 'close') {
			close();
			return;
		}
		message('success', data.message, data.cart_url, opts.txtViewCart);
	}

	/* ---------------- Messages ---------------- */
	function clearMsg() {
		$(body).find('.iqv-msg').remove();
	}

	function message(kind, text, cartUrl, cartText) {
		clearMsg();
		var box = document.createElement('div');
		box.className = 'iqv-msg' + (kind === 'error' ? ' iqv-msg--error' : '');
		box.setAttribute('role', kind === 'error' ? 'alert' : 'status');

		var span = document.createElement('span');
		span.textContent = text || '';
		box.appendChild(span);

		if (cartUrl) {
			var a = document.createElement('a');
			a.href = cartUrl;
			a.textContent = cartText || 'View cart';
			box.appendChild(a);
		}

		var host = body.querySelector('.iqv-cart') || body.querySelector('.iqv-summary') || body;
		host.appendChild(box);
	}

	/* ---------------- Open from a button ---------------- */
	// Capture phase: a button inside a clickable card must not also open the card's link.
	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('.iqv-btn') : null;
		if (!btn) { return; }

		if (isEditMode()) {
			e.preventDefault();
			return;
		}

		e.preventDefault();
		e.stopPropagation();

		if (!btn.dataset.productId || btn.dataset.productId === '0') { return; }
		open(btn);
	}, true);
})(jQuery);
