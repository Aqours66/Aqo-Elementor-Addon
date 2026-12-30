/**
 * Imagint Click Effects: ripple and confetti. Both are drawn in their own layer
 * on top of the page, so the buttons themselves are never changed.
 */
(function () {
	'use strict';

	if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		return;
	}

	var BUTTONS = 'button, input[type="submit"], input[type="button"], .elementor-button, .button, .wp-element-button';
	var FLAG = 'imagint-confetti-cart';
	var last = 0;

	function css(el, name, fallback) {
		var v = window.getComputedStyle(el).getPropertyValue(name).trim();
		return v || fallback;
	}

	function layer(style) {
		var el = document.createElement(style.tag || 'div');
		el.setAttribute('aria-hidden', 'true');
		el.style.cssText = 'position:fixed;pointer-events:none;z-index:2147483000;margin:0;padding:0;' + style.css;
		document.body.appendChild(el);
		return el;
	}

	function ripple(box, scope, x, y) {
		var r = box.getBoundingClientRect();
		var clip = layer({ css: 'overflow:hidden;left:' + r.left + 'px;top:' + r.top + 'px;width:' + r.width + 'px;height:' + r.height + 'px;border-radius:' + window.getComputedStyle(box).borderRadius + ';' });
		clip.className = 'imagint-ripple';
		// Keyboard clicks have no position: start from the middle.
		var px = x || y ? x - r.left : r.width / 2;
		var py = x || y ? y - r.top : r.height / 2;
		var size = 2 * Math.sqrt(Math.pow(Math.max(px, r.width - px), 2) + Math.pow(Math.max(py, r.height - py), 2));
		var dot = document.createElement('span');
		dot.style.cssText = 'position:absolute;border-radius:50%;left:' + (px - size / 2) + 'px;top:' + (py - size / 2) + 'px;width:' + size + 'px;height:' + size + 'px;background:' + css(scope, '--imagint-ripple', 'rgba(255,255,255,.5)') + ';';
		clip.appendChild(dot);
		if (dot.animate) {
			dot.animate([{ transform: 'scale(0)', opacity: 1 }, { transform: 'scale(1)', opacity: 0 }], { duration: 600, easing: 'ease-out', fill: 'forwards' });
		}
		window.setTimeout(function () {
			clip.remove();
		}, 620);
	}

	function confetti(scope, origin) {
		var now = Date.now();
		if (now - last < 600) {
			return;
		}
		last = now;

		var w = window.innerWidth;
		var h = window.innerHeight;
		var r = (origin || scope).getBoundingClientRect();
		var x = Math.max(0, Math.min(w, r.left + r.width / 2));
		var y = Math.max(0, Math.min(h, r.top + r.height / 2));
		var colors = [css(scope, '--imagint-confetti-c1', '#f43f5e'), css(scope, '--imagint-confetti-c2', '#fbbf24'), css(scope, '--imagint-confetti-c3', '#3b82f6')];
		var amount = Math.max(20, Math.min(250, parseInt(css(scope, '--imagint-confetti-amount', '90'), 10) || 90));

		var canvas = layer({ tag: 'canvas', css: 'left:0;top:0;width:100%;height:100%;' });
		canvas.className = 'imagint-confetti';
		canvas.width = w;
		canvas.height = h;
		var ctx = canvas.getContext && canvas.getContext('2d');
		if (!ctx) {
			canvas.remove();
			return;
		}

		var bits = [];
		for (var i = 0; i < amount; i++) {
			var angle = -Math.PI / 2 + (Math.random() - 0.5) * 2.2;
			var speed = 6 + Math.random() * 9;
			bits.push({ x: x, y: y, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed, spin: Math.random() * 6, size: 6 + Math.random() * 6, color: colors[i % 3] });
		}

		var start = null;
		var prev = null;
		function frame(t) {
			start = start === null ? t : start;
			// Same speed on 60 Hz and 120 Hz screens.
			var step = prev === null ? 1 : Math.min(3, (t - prev) / 16.7);
			prev = t;
			var age = t - start;
			if (age > 2200) {
				canvas.remove();
				return;
			}
			ctx.clearRect(0, 0, w, h);
			ctx.globalAlpha = age > 1500 ? 1 - (age - 1500) / 700 : 1;
			bits.forEach(function (b) {
				b.vx *= Math.pow(0.98, step);
				b.vy = b.vy * Math.pow(0.98, step) + 0.32 * step;
				b.x += b.vx * step;
				b.y += b.vy * step;
				b.spin += 0.15 * step;
				ctx.save();
				ctx.translate(b.x, b.y);
				ctx.rotate(b.spin);
				ctx.fillStyle = b.color;
				ctx.fillRect(-b.size / 2, -b.size / 4, b.size, b.size / 2 * Math.abs(Math.cos(b.spin)) + 1);
				ctx.restore();
			});
			window.requestAnimationFrame(frame);
		}
		window.requestAnimationFrame(frame);
	}

	function closest(el, selector) {
		return el && el.closest ? el.closest(selector) : null;
	}

	// Capture phase: still runs when another script stops the click.
	document.addEventListener('click', function (e) {
		var button = closest(e.target, BUTTONS);
		if (button && (button.disabled || button.classList.contains('disabled'))) {
			return;
		}

		var scope = closest(e.target, '.imagint-cfx-ripple-yes');
		if (scope) {
			var box = scope.classList.contains('imagint-cfx-area-all') ? button || scope : button;
			// The button must be inside the switched-on element, not around it.
			if (box && scope.contains(box)) {
				ripple(box, scope, e.clientX, e.clientY);
			}
		}

		var party = closest(e.target, '.imagint-cfx-click-yes');
		if (party && (button || !party.querySelector(BUTTONS))) {
			confetti(party, button || party);
		}
	}, true);

	// Imagint Form (bubbles from the form), Contact Form 7.
	['imagint-form:success', 'wpcf7mailsent'].forEach(function (name) {
		document.addEventListener(name, function (e) {
			var scope = closest(e.target, '.imagint-cfx-form-yes');
			if (scope) {
				confetti(scope, e.target);
			}
		});
	});

	// Add to cart that reloads the page: remember it, celebrate after the reload.
	window.addEventListener('submit', function (e) {
		var scope = closest(e.target, '.imagint-cfx-cart-yes');
		if (scope && !e.defaultPrevented && e.target.matches('form.cart')) {
			try {
				window.sessionStorage.setItem(FLAG, scope.getAttribute('data-id') || '');
			} catch (err) {}
		}
	});

	function ready() {
		var id = null;
		try {
			id = window.sessionStorage.getItem(FLAG);
			window.sessionStorage.removeItem(FLAG);
		} catch (err) {}
		if (id && document.querySelector('.woocommerce-message, .wc-block-components-notice-banner.is-success')) {
			var scope = document.querySelector('.imagint-cfx-cart-yes[data-id="' + id.replace(/[^\w-]/g, '') + '"]');
			if (scope) {
				confetti(scope, scope.querySelector('form.cart button') || scope);
			}
		}

		var $ = window.jQuery;
		if (!$) {
			return;
		}
		// WooCommerce AJAX add to cart.
		$(document.body).on('added_to_cart', function (e, fragments, hash, $button) {
			var button = $button && $button[0];
			var scope = closest(button, '.imagint-cfx-cart-yes');
			if (scope) {
				confetti(scope, button);
			}
		});
		// Elementor Pro Form.
		$(document).on('submit_success', function (e) {
			var scope = closest(e.target, '.imagint-cfx-form-yes');
			if (scope) {
				confetti(scope, e.target);
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', ready);
	} else {
		ready();
	}
})();
