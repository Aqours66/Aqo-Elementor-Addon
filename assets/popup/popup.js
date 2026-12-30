/* Popup builder front end: triggers, show-again rules, open / close, focus handling.
   Also: ?imagint-popup=ID or #imagint-popup-ID in the address opens that popup.
   Public API: ImagintPopup.open(id), ImagintPopup.close(id), ImagintPopup.closeAll().
   Events on document: "imagint-popup:open" and "imagint-popup:close" (detail.id). */
(function () {
	'use strict';

	var popups = {};
	var stack = [];     // open popups, the last one is on top
	var pending = [];   // popups that wanted to open while another one was showing
	var locks = 0;
	var memory = {};    // used only when the browser blocks storage
	var html = document.documentElement;
	var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

	/* ---------- storage ---------- */

	function read(kind, key) {
		try {
			return (kind === 'session' ? window.sessionStorage : window.localStorage).getItem(key);
		} catch (e) {
			return memory[kind + key] || null;
		}
	}

	function write(kind, key, value) {
		try {
			(kind === 'session' ? window.sessionStorage : window.localStorage).setItem(key, value);
		} catch (e) {
			memory[kind + key] = value;
		}
	}

	function storageKey(c) {
		return 'imagintPopup:' + c.id + ':' + c.v;
	}

	/* ---------- rules ---------- */

	function deviceOk(c) {
		var w = window.innerWidth;
		var d = w <= 767 ? 'mobile' : (w <= 1024 ? 'tablet' : 'desktop');
		return c.devices.indexOf(d) !== -1;
	}

	function scheduleOk(c) {
		var t = Math.floor(Date.now() / 1000);
		if (c.start && t < c.start) return false;
		if (c.end && t > c.end) return false;
		return true;
	}

	function frequencyOk(c) {
		if (c.freq === 'always') return true;
		if (c.freq === 'session') return !read('session', storageKey(c));
		var last = parseInt(read('local', storageKey(c)), 10);
		if (!last) return true;
		if (c.freq === 'once') return false;
		return Date.now() - last >= c.days * 86400000;
	}

	function markSeen(c) {
		// "Until the visitor confirms": remembered only by confirm(), so reloading the page never skips the popup.
		if (c.freq === 'always' || c.freq === 'confirm') return;
		if (c.freq === 'session') write('session', storageKey(c), '1');
		else write('local', storageKey(c), String(Date.now()));
	}

	function remember(c) {
		write('local', storageKey(c), String(Date.now()));
	}

	function paramOk(c) {
		if (!c.param) return true;
		var parts = c.param.split('=');
		var key = parts[0];
		var val = parts.length > 1 ? parts.slice(1).join('=') : '';
		var qs;
		try {
			qs = new URLSearchParams(window.location.search);
		} catch (e) {
			return false;
		}
		if (!qs.has(key)) return false;
		return val === '' || qs.get(key) === val;
	}

	function referrerOk(c) {
		if (!c.referrer) return true;
		var ref = read('session', 'imagintPopupRef') || '';
		return ref.indexOf(c.referrer) !== -1;
	}

	function viewsOk(c) {
		return !c.minViews || visitViews >= c.minViews;
	}

	function canAutoOpen(p) {
		var c = p.cfg;
		return !p.fired && deviceOk(c) && scheduleOk(c) && viewsOk(c) && paramOk(c) && referrerOk(c) && frequencyOk(c);
	}

	/* Pages seen in this visit, and the outside site the visit came from. */
	var visitViews = 0;

	function startVisit() {
		visitViews = (parseInt(read('session', 'imagintPopupViews'), 10) || 0) + 1;
		write('session', 'imagintPopupViews', String(visitViews));

		if (read('session', 'imagintPopupRef') === null) {
			var host = '';
			try {
				var u = new URL(document.referrer);
				if (u.hostname && u.hostname !== window.location.hostname) host = u.hostname.toLowerCase();
			} catch (e) { /* no referrer */ }
			write('session', 'imagintPopupRef', host);
		}
	}

	/* ---------- statistics (once per popup and page view) ---------- */

	function track(p, ev) {
		var c = p.cfg;
		if (!c.stats || p.counted[ev]) return;
		p.counted[ev] = true;

		var body = 'action=imagint_popup_stat&id=' + encodeURIComponent(c.id) + '&e=' + ev;
		try {
			if (navigator.sendBeacon && navigator.sendBeacon(c.stats, new Blob([body], { type: 'application/x-www-form-urlencoded' }))) return;
		} catch (e) { /* fall back to fetch */ }
		try {
			fetch(c.stats, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body,
				keepalive: true,
				credentials: 'same-origin'
			});
		} catch (e) { /* counting is best effort */ }
	}

	/* ---------- scroll lock ---------- */

	function lock() {
		locks++;
		if (locks === 1) {
			html.style.setProperty('--ip-sbw', Math.max(0, window.innerWidth - html.clientWidth) + 'px');
			html.classList.add('imagint-popup-lock');
		}
	}

	function unlock() {
		locks = Math.max(0, locks - 1);
		if (locks === 0) {
			html.classList.remove('imagint-popup-lock');
			html.style.removeProperty('--ip-sbw');
		}
	}

	/* ---------- open / close ---------- */

	function emit(name, id) {
		try {
			document.dispatchEvent(new CustomEvent('imagint-popup:' + name, { detail: { id: id } }));
		} catch (e) { /* very old browser: no event */ }
	}

	function open(p, auto) {
		if (!p || p.el.classList.contains('is-open')) return;

		if (auto) {
			p.fired = true;
			markSeen(p.cfg);
		}

		p.prevFocus = document.activeElement;
		p.el.classList.add('is-open');
		track(p, 'open');
		stack.push(p);

		if (p.cfg.lock) {
			lock();
			p.locked = true;
		}

		if (p.cfg.autoclose > 0) {
			p.autoTimer = setTimeout(function () { close(p); }, p.cfg.autoclose * 1000);
		}

		// Widgets that measure themselves (sliders, tabs) need one more look now that it is visible.
		requestAnimationFrame(function () {
			try { window.dispatchEvent(new Event('resize')); } catch (e) { /* ignore */ }
			if (p.cfg.modal && p.box) {
				try { p.box.focus({ preventScroll: true }); } catch (e) { p.box.focus(); }
			}
		});

		emit('open', p.cfg.id);
	}

	function close(p) {
		if (!p || !p.el.classList.contains('is-open')) return;

		p.el.classList.remove('is-open');
		clearTimeout(p.autoTimer);

		var i = stack.indexOf(p);
		if (i !== -1) stack.splice(i, 1);

		if (p.locked) {
			unlock();
			p.locked = false;
		}

		// Opened from the address: take it out so a reload does not open it again.
		var own = '#imagint-popup-' + p.cfg.id;
		if (window.location.hash === own && window.history && history.replaceState) {
			try { history.replaceState(null, '', window.location.pathname + window.location.search); } catch (e) { /* ignore */ }
		}

		var back = p.prevFocus;
		if (back && back.focus && document.body.contains(back) && p.cfg.modal) {
			try { back.focus({ preventScroll: true }); } catch (e) { back.focus(); }
		}
		p.prevFocus = null;

		emit('close', p.cfg.id);

		// Another popup was waiting for this one to finish.
		if (!stack.length) {
			while (pending.length) {
				var next = pending.shift();
				if (canAutoOpen(next)) {
					open(next, true);
					break;
				}
			}
		}
	}

	function autoOpen(p) {
		if (!canAutoOpen(p)) return;
		if (stack.length) {
			if (pending.indexOf(p) === -1) pending.push(p);
			return;
		}
		open(p, true);
	}

	/* ---------- triggers ---------- */

	function arm(p) {
		var c = p.cfg;
		var fire = function () { autoOpen(p); };

		if (c.trigger === 'click' || !canAutoOpen(p)) return;

		if (c.trigger === 'load') {
			setTimeout(fire, Math.max(0, c.delay) * 1000);
			return;
		}

		if (c.trigger === 'scroll') {
			var onScroll = function () {
				var max = html.scrollHeight - window.innerHeight;
				if (max <= 0) return;
				if ((window.pageYOffset / max) * 100 >= c.scroll) {
					window.removeEventListener('scroll', onScroll);
					fire();
				}
			};
			window.addEventListener('scroll', onScroll, { passive: true });
			onScroll();
			return;
		}

		if (c.trigger === 'exit') {
			// Needs a mouse: there is no exit intent on a touch screen.
			if (!window.matchMedia || !window.matchMedia('(hover: hover)').matches) return;
			var onOut = function (e) {
				if (!e.relatedTarget && e.clientY <= 0) {
					document.removeEventListener('mouseout', onOut);
					fire();
				}
			};
			document.addEventListener('mouseout', onOut);
			return;
		}

		if (c.trigger === 'visible') {
			var target = null;
			try {
				target = c.viewSel ? document.querySelector(c.viewSel) : null;
			} catch (e) { /* invalid selector */ }
			if (!target || !('IntersectionObserver' in window)) return;
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (en) {
					if (en.isIntersecting) {
						io.disconnect();
						fire();
					}
				});
			}, { threshold: 0.25 });
			io.observe(target);
			return;
		}

		if (c.trigger === 'inactive') {
			var timer = null;
			var events = ['mousemove', 'keydown', 'scroll', 'touchstart', 'click'];
			var done = function () {
				events.forEach(function (n) { window.removeEventListener(n, reset); });
				fire();
			};
			var reset = function () {
				clearTimeout(timer);
				timer = setTimeout(done, Math.max(1, c.inactive) * 1000);
			};
			events.forEach(function (n) { window.addEventListener(n, reset, { passive: true }); });
			reset();
		}
	}

	/* ---------- events ---------- */

	function visible(el) {
		return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
	}

	function topPopup() {
		return stack.length ? stack[stack.length - 1] : null;
	}

	function onKeydown(e) {
		var p = topPopup();
		if (!p) return;

		if (e.key === 'Escape' || e.key === 'Esc') {
			if (p.cfg.closeEsc) {
				e.preventDefault();
				close(p);
			}
			return;
		}

		// Keep Tab inside a popup that has an overlay.
		if (e.key === 'Tab' && p.cfg.modal) {
			var items = Array.prototype.filter.call(p.box.querySelectorAll(FOCUSABLE), visible);
			if (!items.length) {
				e.preventDefault();
				p.box.focus();
				return;
			}
			var first = items[0];
			var last = items[items.length - 1];
			var active = document.activeElement;
			if (e.shiftKey && (active === first || active === p.box || !p.box.contains(active))) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && (active === last || !p.box.contains(active))) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	function idFromTarget(t) {
		var m;
		var a = t.closest('a[href^="#imagint-popup-"]');
		if (a) {
			m = /^#imagint-popup-(\d+)$/.exec(a.getAttribute('href'));
			if (m) return { id: parseInt(m[1], 10), el: a };
		}
		var c = t.closest('[class*="imagint-popup-open-"]');
		if (c) {
			m = /(?:^|\s)imagint-popup-open-(\d+)(?:\s|$)/.exec(c.getAttribute('class') || '');
			if (m) return { id: parseInt(m[1], 10), el: c };
		}
		return null;
	}

	function onClick(e) {
		var t = e.target;
		if (!t || !t.closest) return;

		// A click on a link or button inside a popup counts as a click (close controls do not).
		var inside = t.closest('.imagint-popup');
		var isCloser = t.closest('.imagint-popup__close, .imagint-popup-close, a[href="#imagint-popup-close"]');
		if (inside && !isCloser && t.closest('a[href], button, input[type="submit"]') && popups[inside.getAttribute('data-imagint-popup')]) {
			track(popups[inside.getAttribute('data-imagint-popup')], 'click');
		}

		// Confirm links / buttons (age gate): remember the visitor, then close.
		var confirmer = t.closest('.imagint-popup-confirm, a[href="#imagint-popup-confirm"]');
		if (confirmer) {
			var chost = confirmer.closest('.imagint-popup');
			var cp = chost ? popups[chost.getAttribute('data-imagint-popup')] : null;
			if (cp) {
				remember(cp.cfg);
				var href = confirmer.getAttribute('href');
				// A real link keeps working; "#..." and buttons just close the popup.
				if (!href || href.charAt(0) === '#') {
					e.preventDefault();
					e.stopPropagation();
				}
				close(cp);
				return;
			}
		}

		// Close links / buttons inside a popup.
		var closer = t.closest('.imagint-popup-close, a[href="#imagint-popup-close"]');
		if (closer) {
			var host = closer.closest('.imagint-popup');
			if (host) {
				e.preventDefault();
				e.stopPropagation();
				close(popups[host.getAttribute('data-imagint-popup')]);
				return;
			}
		}

		// Open by link or CSS class.
		var hit = idFromTarget(t);
		if (hit && popups[hit.id]) {
			e.preventDefault();
			// Runs first (capture), so Elementor's own "#anchor" scrolling never sees this click.
			e.stopPropagation();
			open(popups[hit.id], false);
			return;
		}

		// Open by the CSS selector chosen in the popup settings.
		for (var key in popups) {
			if (!Object.prototype.hasOwnProperty.call(popups, key)) continue;
			var sel = popups[key].cfg.selector;
			if (!sel) continue;
			try {
				var m = t.closest(sel);
				if (m && !popups[key].el.contains(m)) {
					e.preventDefault();
					open(popups[key], false);
					return;
				}
			} catch (err) { /* invalid selector: ignored */ }
		}
	}

	/* ---------- start ---------- */

	function init() {
		var nodes = document.querySelectorAll('.imagint-popup[data-imagint-popup]');

		Array.prototype.forEach.call(nodes, function (el) {
			var cfg;
			try {
				cfg = JSON.parse(el.getAttribute('data-config'));
			} catch (e) {
				return;
			}
			if (!cfg || !cfg.id || !cfg.devices) return;

			// A theme wrapper with a transform would break position:fixed.
			if (el.parentNode !== document.body) document.body.appendChild(el);

			var p = {
				el: el,
				cfg: cfg,
				box: el.querySelector('.imagint-popup__box'),
				fired: false,
				locked: false,
				counted: { open: false, click: false }
			};
			popups[cfg.id] = p;

			var closeBtn = el.querySelector('.imagint-popup__close');
			if (closeBtn) closeBtn.addEventListener('click', function () { close(p); });

			var overlay = el.querySelector('.imagint-popup__overlay');
			if (overlay && cfg.closeOverlay) overlay.addEventListener('click', function () { close(p); });
		});

		document.addEventListener('click', onClick, true);
		document.addEventListener('keydown', onKeydown);

		startVisit();
		Object.keys(popups).forEach(function (k) { arm(popups[k]); });
		openFromAddress();
		window.addEventListener('hashchange', openFromAddress);
	}

	/* ?imagint-popup=ID or #imagint-popup-ID opens that popup (it ignores the show-again rules). */
	function openFromAddress() {
		var id = 0;
		var m = /^#imagint-popup-(\d+)$/.exec(window.location.hash);
		if (m) {
			id = parseInt(m[1], 10);
		} else {
			try {
				id = parseInt(new URLSearchParams(window.location.search).get('imagint-popup'), 10) || 0;
			} catch (e) { /* ignore */ }
		}
		if (id && popups[id]) open(popups[id], false);
	}

	window.ImagintPopup = {
		open: function (id) { open(popups[id], false); },
		close: function (id) { close(popups[id]); },
		closeAll: function () { stack.slice().forEach(close); }
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
