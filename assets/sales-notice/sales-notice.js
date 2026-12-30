/*
 * Sales notifications (front end): fetches the recent real sales from the shop and shows them one at
 * a time in a corner: "Someone from Kuala Lumpur bought Linen Shirt - 5 minutes ago".
 *
 * Settings: window.imagintSales = { endpoint, text, position, delay, duration, gap, link, hideMobile,
 * close, justNow }. The text can hold {who} and {product}. Everything is placed with textContent, so
 * nothing the server sends can run as HTML.
 *
 * A visitor who closes a notice gets no more for the rest of the visit (sessionStorage). Visitors who
 * ask for less motion get the notices without the slide.
 */
(function () {
	'use strict';

	var cfg = window.imagintSales;
	if (!cfg || !cfg.endpoint) {
		return;
	}
	if (cfg.hideMobile && window.matchMedia && window.matchMedia('(max-width: 767px)').matches) {
		return;
	}
	try {
		if (window.sessionStorage.getItem('imagint_sn_closed') === '1') {
			return;
		}
	} catch (e) {}

	var list = [];
	var index = 0;
	var box = null;
	var hideTimer = null;
	var nextTimer = null;
	var stopped = false;

	function ago(ts) {
		var s = Math.max(0, Math.round(Date.now() / 1000 - ts));
		if (!ts || s < 60) {
			return cfg.justNow || '';
		}
		var units = [['day', 86400], ['hour', 3600], ['minute', 60]];
		for (var i = 0; i < units.length; i++) {
			if (s >= units[i][1]) {
				var n = Math.floor(s / units[i][1]);
				try {
					return new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, { numeric: 'auto' }).format(-n, units[i][0]);
				} catch (e) {
					return n + ' ' + units[i][0] + (n === 1 ? '' : 's') + ' ago';
				}
			}
		}
		return '';
	}

	function build(item) {
		var el = document.createElement('div');
		el.className = 'imagint-sn imagint-sn--' + (cfg.position || 'bottom-left');
		el.setAttribute('role', 'status');
		el.setAttribute('aria-live', 'polite');

		var main = cfg.link && item.url ? document.createElement('a') : document.createElement('div');
		main.className = 'imagint-sn-main';
		if (main.tagName === 'A') {
			main.href = item.url;
		}

		if (item.image) {
			var img = document.createElement('img');
			img.src = item.image;
			img.alt = '';
			img.width = 56;
			img.height = 56;
			main.appendChild(img);
		}

		var text = document.createElement('div');
		text.className = 'imagint-sn-text';
		var line = document.createElement('div');
		line.className = 'imagint-sn-line';

		// Place {who} and {product} by splitting the template: no HTML is ever built from the data.
		String(cfg.text || '{who} bought {product}').split(/(\{who\}|\{product\})/).forEach(function (part) {
			if (part === '{who}') {
				line.appendChild(document.createTextNode(item.who));
			} else if (part === '{product}') {
				var b = document.createElement('strong');
				b.textContent = item.product;
				line.appendChild(b);
			} else if (part) {
				line.appendChild(document.createTextNode(part));
			}
		});
		text.appendChild(line);

		var when = ago(item.ts);
		if (when) {
			var t = document.createElement('div');
			t.className = 'imagint-sn-time';
			t.textContent = when;
			text.appendChild(t);
		}
		main.appendChild(text);
		el.appendChild(main);

		var close = document.createElement('button');
		close.type = 'button';
		close.className = 'imagint-sn-close';
		close.setAttribute('aria-label', cfg.close || 'Close');
		close.textContent = '\u00d7';
		close.addEventListener('click', function () {
			stopped = true;
			clearTimeout(hideTimer);
			clearTimeout(nextTimer);
			try {
				window.sessionStorage.setItem('imagint_sn_closed', '1');
			} catch (e) {}
			hide();
		});
		el.appendChild(close);
		return el;
	}

	function hide() {
		if (!box) {
			return;
		}
		var el = box;
		box = null;
		el.classList.remove('is-in');
		setTimeout(function () {
			if (el.parentNode) {
				el.parentNode.removeChild(el);
			}
		}, 400);
	}

	function show() {
		if (stopped || !list.length) {
			return;
		}
		var item = list[index % list.length];
		index++;
		box = build(item);
		document.body.appendChild(box);
		// Next frame, so the slide-in has a start.
		window.requestAnimationFrame(function () {
			if (box) {
				box.classList.add('is-in');
			}
		});
		hideTimer = setTimeout(function () {
			hide();
			nextTimer = setTimeout(show, Math.max(1, cfg.gap || 10) * 1000);
		}, Math.max(1, cfg.duration || 6) * 1000);
	}

	window.fetch(cfg.endpoint, { credentials: 'omit' })
		.then(function (r) {
			return r.ok ? r.json() : [];
		})
		.then(function (data) {
			if (!Array.isArray(data) || !data.length) {
				return;
			}
			list = data;
			nextTimer = setTimeout(show, Math.max(0, cfg.delay || 0) * 1000);
		})
		.catch(function () {});
})();
