/**
 * Imagint Lightbox — one shared image viewer for every gallery widget.
 *
 * Vanilla JS (no jQuery, no Elementor dependency), so it also works in the
 * editor preview and on pages that load nothing else from the addon.
 *
 * HOW WIDGETS USE IT
 *   PHP adds data-imagint-lb='{"item":"img", ...}' to the widget wrapper.
 *   One delegated click handler below finds the clicked item, collects every
 *   sibling image in that wrapper and opens the viewer on the right one.
 *
 * PUBLIC API
 *   ImagintLightbox.open(items, index, options, triggerElement)
 *       items: [{ src, thumb?, caption?, alt?, srcs? }]
 *   ImagintLightbox.close()
 *   Events on document: imagint-lightbox:open | :change | :close
 */
(function () {
	'use strict';

	if (window.ImagintLightbox) {
		return;
	}

	var doc = document;
	var win = window;
	var reduced = !!(win.matchMedia && win.matchMedia('(prefers-reduced-motion: reduce)').matches);

	var I18N = {
		dialog: 'Image viewer',
		close: 'Close',
		prev: 'Previous image',
		next: 'Next image',
		zoomIn: 'Zoom in',
		zoomOut: 'Zoom out',
		fullscreen: 'Fullscreen',
		exitFullscreen: 'Exit fullscreen',
		download: 'Download image',
		play: 'Start slideshow',
		pause: 'Pause slideshow',
		counter: '%1 / %2',
		thumb: 'Show image %d',
		open: 'Open image',
		error: 'This image could not be loaded.'
	};
	if (win.imagintLightboxI18n) {
		for (var k in win.imagintLightboxI18n) {
			if (Object.prototype.hasOwnProperty.call(win.imagintLightboxI18n, k)) {
				I18N[k] = win.imagintLightboxI18n[k];
			}
		}
	}

	var DEFAULTS = {
		caption: true,
		counter: true,
		thumbs: true,
		zoom: true,
		loop: true,
		fullscreen: true,
		download: false,
		slideshow: false,
		interval: 4,
		effect: 'slide', // slide | fade | zoom
		backdropClose: true,
		bg: '',
		ui: '',
		accent: '',
		blur: null
	};

	var ICONS = {
		close: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>',
		prev: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>',
		next: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>',
		zoomIn: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2M11 8.5v5M8.5 11h5"/></svg>',
		zoomOut: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2M8.5 11h5"/></svg>',
		fullscreen: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>',
		exitFullscreen: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg>',
		download: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>',
		play: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5l11 7-11 7z" class="imglb-fill"/></svg>',
		pause: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14M16 5v14"/></svg>'
	};

	/* ------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------- */

	function el(tag, cls, html) {
		var n = doc.createElement(tag);
		if (cls) { n.className = cls; }
		if (html) { n.innerHTML = html; }
		return n;
	}

	function fmt(str) {
		var args = Array.prototype.slice.call(arguments, 1);
		return String(str).replace(/%(\d)|%d/g, function (m, i) {
			return i ? args[i - 1] : args[0];
		});
	}

	function clamp(v, min, max) {
		return Math.min(max, Math.max(min, v));
	}

	function isRtl() {
		return (doc.documentElement.getAttribute('dir') || doc.body.getAttribute('dir') || '').toLowerCase() === 'rtl';
	}

	/* ------------------------------------------------------------
	 * Viewer state + DOM (built once, on first open)
	 * ---------------------------------------------------------- */

	var root, bar, counterEl, btnPlay, btnZoom, btnFs, btnDl, btnClose;
	var stage, slidesEl, btnPrev, btnNext, captionEl, thumbsEl;
	var built = false;

	var items = [];
	var index = -1;
	var opts = DEFAULTS;
	var current = null; // current slide <figure>
	var lastTrigger = null;
	var isOpen = false;
	var playTimer = null;
	var playing = false;
	var closeTimer = null;
	var scrollLock = null;

	// zoom / pan
	var Z = { s: 1, x: 0, y: 0 };
	var pointers = {};
	var gesture = null;

	function build() {
		if (built) { return; }
		built = true;

		root = el('div', 'imglb');
		root.setAttribute('role', 'dialog');
		root.setAttribute('aria-modal', 'true');
		root.setAttribute('aria-label', I18N.dialog);
		root.setAttribute('tabindex', '-1');
		root.hidden = true;

		root.appendChild(el('div', 'imglb__backdrop'));

		bar = el('div', 'imglb__bar');
		counterEl = el('span', 'imglb__counter');
		counterEl.setAttribute('aria-live', 'polite');
		var tools = el('span', 'imglb__tools');

		btnPlay = button('imglb__btn imglb__play', I18N.play, ICONS.play);
		btnZoom = button('imglb__btn imglb__zoom', I18N.zoomIn, ICONS.zoomIn);
		btnFs = button('imglb__btn imglb__fs', I18N.fullscreen, ICONS.fullscreen);
		btnDl = el('a', 'imglb__btn imglb__dl', ICONS.download);
		btnDl.setAttribute('aria-label', I18N.download);
		btnDl.setAttribute('title', I18N.download);
		btnDl.setAttribute('download', '');
		btnDl.setAttribute('target', '_blank');
		btnDl.setAttribute('rel', 'noopener');
		btnClose = button('imglb__btn imglb__close', I18N.close, ICONS.close);

		[btnPlay, btnZoom, btnFs, btnDl, btnClose].forEach(function (b) { tools.appendChild(b); });
		bar.appendChild(counterEl);
		bar.appendChild(tools);
		root.appendChild(bar);

		stage = el('div', 'imglb__stage');
		slidesEl = el('div', 'imglb__slides');
		btnPrev = button('imglb__nav imglb__prev', I18N.prev, ICONS.prev);
		btnNext = button('imglb__nav imglb__next', I18N.next, ICONS.next);
		stage.appendChild(slidesEl);
		stage.appendChild(btnPrev);
		stage.appendChild(btnNext);
		root.appendChild(stage);

		captionEl = el('div', 'imglb__caption');
		root.appendChild(captionEl);

		thumbsEl = el('div', 'imglb__thumbs');
		root.appendChild(thumbsEl);

		doc.body.appendChild(root);

		if (!(root.requestFullscreen || root.webkitRequestFullscreen)) {
			btnFs.hidden = true;
		}

		btnClose.addEventListener('click', close);
		btnPrev.addEventListener('click', function () { userNav(-1); });
		btnNext.addEventListener('click', function () { userNav(1); });
		btnZoom.addEventListener('click', function () { toggleZoom(); });
		btnFs.addEventListener('click', toggleFullscreen);
		btnPlay.addEventListener('click', function () { setPlaying(!playing); });
		thumbsEl.addEventListener('click', function (e) {
			var t = e.target.closest('.imglb__thumb');
			if (t) { userGo(parseInt(t.getAttribute('data-i'), 10)); }
		});

		stage.addEventListener('pointerdown', onPointerDown);
		stage.addEventListener('pointermove', onPointerMove);
		stage.addEventListener('pointerup', onPointerUp);
		stage.addEventListener('pointercancel', onPointerUp);
		stage.addEventListener('wheel', onWheel, { passive: false });
		stage.addEventListener('click', onStageClick);

		doc.addEventListener('keydown', onKey, true);
		doc.addEventListener('fullscreenchange', syncFullscreen);
		doc.addEventListener('webkitfullscreenchange', syncFullscreen);
		doc.addEventListener('visibilitychange', function () {
			if (doc.hidden && playing) { setPlaying(false); }
		});
	}

	function button(cls, label, icon) {
		var b = el('button', cls, icon);
		b.type = 'button';
		b.setAttribute('aria-label', label);
		b.setAttribute('title', label);
		return b;
	}

	/* ------------------------------------------------------------
	 * Open / close
	 * ---------------------------------------------------------- */

	/* Only real image/web addresses may reach img.src or the download link. */
	function safeUrl(u) {
		try {
			var a = new URL(String(u), doc.baseURI);
			return (a.protocol === 'http:' || a.protocol === 'https:' || a.protocol === 'blob:') ? a.href : '';
		} catch (e) {
			return '';
		}
	}

	function normalize(list) {
		var out = [];
		(list || []).forEach(function (it) {
			if (!it) { return; }
			if (typeof it === 'string') { it = { src: it }; }
			var srcs = (it.srcs && it.srcs.length ? it.srcs.slice() : (it.src ? [it.src] : [])).map(safeUrl).filter(Boolean);
			if (!srcs.length) { return; }
			out.push({
				srcs: srcs,
				thumb: safeUrl(it.thumb) || srcs[srcs.length - 1],
				caption: it.caption || '',
				alt: it.alt || it.caption || ''
			});
		});
		return out;
	}

	function open(list, startIndex, options, trigger) {
		var normalized = normalize(list);
		if (!normalized.length) { return; }

		build();
		clearTimeout(closeTimer);

		items = normalized;
		opts = {};
		var key;
		for (key in DEFAULTS) { opts[key] = DEFAULTS[key]; }
		if (options) {
			for (key in options) {
				if (options[key] !== undefined && options[key] !== null && options[key] !== '') { opts[key] = options[key]; }
			}
		}
		if (reduced) { opts.effect = 'fade'; }

		lastTrigger = trigger || doc.activeElement;

		// Theme via CSS variables (set from the widget's Style tab)
		root.style.setProperty('--imglb-bg', opts.bg || '');
		root.style.setProperty('--imglb-ui', opts.ui || '');
		root.style.setProperty('--imglb-accent', opts.accent || '');
		root.style.setProperty('--imglb-blur', (opts.blur !== null && opts.blur !== '' ? opts.blur : 8) + 'px');
		['--imglb-bg', '--imglb-ui', '--imglb-accent'].forEach(function (p) {
			if (!root.style.getPropertyValue(p)) { root.style.removeProperty(p); }
		});
		root.setAttribute('data-effect', opts.effect);
		root.setAttribute('dir', isRtl() ? 'rtl' : 'ltr');

		var multi = items.length > 1;
		counterEl.hidden = !(opts.counter && multi);
		btnPrev.hidden = btnNext.hidden = !multi;
		btnPlay.hidden = !(opts.slideshow && multi);
		btnZoom.hidden = !opts.zoom;
		btnDl.hidden = !opts.download;
		btnFs.hidden = !(opts.fullscreen && (root.requestFullscreen || root.webkitRequestFullscreen));
		captionEl.hidden = !opts.caption;

		buildThumbs(opts.thumbs && multi);
		setPlaying(false);

		slidesEl.innerHTML = '';
		current = null;
		index = -1;
		resetZoom(true);

		lockScroll();
		root.hidden = false;
		void root.offsetWidth;
		root.classList.add('is-open');
		isOpen = true;

		go(clamp(parseInt(startIndex, 10) || 0, 0, items.length - 1), 0);
		btnClose.focus({ preventScroll: true });

		doc.dispatchEvent(new CustomEvent('imagint-lightbox:open', { detail: { index: index, total: items.length } }));
	}

	function close() {
		if (!isOpen) { return; }
		isOpen = false;
		setPlaying(false);
		if (doc.fullscreenElement === root || doc.webkitFullscreenElement === root) {
			(doc.exitFullscreen || doc.webkitExitFullscreen).call(doc);
		}
		root.classList.remove('is-open');
		root.style.opacity = '';
		unlockScroll();

		closeTimer = setTimeout(function () {
			root.hidden = true;
			slidesEl.innerHTML = '';
			thumbsEl.innerHTML = '';
			current = null;
		}, reduced ? 0 : 280);

		var t = lastTrigger;
		lastTrigger = null;
		if (t && t.isConnected && typeof t.focus === 'function') {
			try { t.focus({ preventScroll: true }); } catch (e) { /* ignore */ }
		}
		doc.dispatchEvent(new CustomEvent('imagint-lightbox:close'));
	}

	function lockScroll() {
		if (scrollLock) { return; }
		var html = doc.documentElement;
		var gap = win.innerWidth - html.clientWidth;
		scrollLock = { overflow: html.style.overflow, padding: html.style.paddingRight };
		html.style.overflow = 'hidden';
		if (gap > 0) { html.style.paddingRight = gap + 'px'; }
		html.classList.add('imglb-open');
	}

	function unlockScroll() {
		if (!scrollLock) { return; }
		var html = doc.documentElement;
		html.style.overflow = scrollLock.overflow;
		html.style.paddingRight = scrollLock.padding;
		html.classList.remove('imglb-open');
		scrollLock = null;
	}

	/* ------------------------------------------------------------
	 * Slides
	 * ---------------------------------------------------------- */

	function makeSlide(i) {
		var data = items[i];
		var fig = el('figure', 'imglb__slide');
		var spin = el('span', 'imglb__spinner');
		var img = el('img', 'imglb__img imagint-no-dim');
		img.alt = data.alt || '';
		img.draggable = false;
		fig.appendChild(spin);
		fig.appendChild(img);

		var n = 0;
		function load() {
			if (n >= data.srcs.length) {
				fig.classList.add('is-error');
				spin.className = 'imglb__error';
				spin.textContent = I18N.error;
				return;
			}
			img.src = data.srcs[n++];
		}
		img.addEventListener('load', function () {
			fig.classList.add('is-loaded');
			data.loaded = img.currentSrc || img.src;
			if (index === i) { btnDl.href = data.loaded; }
		});
		img.addEventListener('error', load);
		load();
		return fig;
	}

	function go(i, dir) {
		var n = items.length;
		if (!n) { return false; }
		if (i < 0 || i >= n) {
			if (!opts.loop) { return false; }
			i = (i + n) % n;
		}
		if (i === index && current) { return false; }

		if (dir === undefined || dir === null) { dir = i > index ? 1 : -1; }
		resetZoom(true);

		var incoming = makeSlide(i);
		var outgoing = current;
		var animate = dir !== 0 && outgoing && !reduced;

		if (animate) {
			incoming.classList.add('is-enter', dir > 0 ? 'from-next' : 'from-prev');
		}
		slidesEl.appendChild(incoming);

		if (outgoing) {
			outgoing.style.transition = '';
			outgoing.style.transform = '';
			outgoing.style.opacity = '';
			if (animate) {
				outgoing.classList.add('is-leave', dir > 0 ? 'to-prev' : 'to-next');
				setTimeout(function () { if (outgoing.parentNode) { outgoing.parentNode.removeChild(outgoing); } }, 420);
			} else if (outgoing.parentNode) {
				outgoing.parentNode.removeChild(outgoing);
			}
		}
		if (animate) {
			void incoming.offsetWidth;
			incoming.classList.remove('is-enter', 'from-next', 'from-prev');
		}

		current = incoming;
		index = i;
		updateUi();
		preload(i + 1);
		preload(i - 1);

		doc.dispatchEvent(new CustomEvent('imagint-lightbox:change', { detail: { index: index, total: n } }));
		return true;
	}

	function preload(i) {
		var n = items.length;
		if (n < 2) { return; }
		i = (i + n) % n;
		var data = items[i];
		if (!data || data.preloaded) { return; }
		data.preloaded = true;
		var im = new Image();
		im.src = data.srcs[0];
	}

	function updateUi() {
		var data = items[index];
		counterEl.textContent = fmt(I18N.counter, index + 1, items.length);
		captionEl.textContent = data.caption || '';
		captionEl.classList.toggle('is-empty', !data.caption);
		btnDl.href = data.loaded || data.srcs[0];

		var atStart = index === 0, atEnd = index === items.length - 1;
		btnPrev.disabled = !opts.loop && atStart;
		btnNext.disabled = !opts.loop && atEnd;

		var ths = thumbsEl.children;
		for (var i = 0; i < ths.length; i++) {
			var active = i === index;
			ths[i].classList.toggle('is-active', active);
			if (active) {
				ths[i].setAttribute('aria-current', 'true');
				var left = ths[i].offsetLeft - (thumbsEl.clientWidth - ths[i].offsetWidth) / 2;
				if (thumbsEl.scrollTo) {
					thumbsEl.scrollTo({ left: left, behavior: reduced ? 'auto' : 'smooth' });
				} else {
					thumbsEl.scrollLeft = left;
				}
			} else {
				ths[i].removeAttribute('aria-current');
			}
		}
	}

	function buildThumbs(show) {
		thumbsEl.innerHTML = '';
		thumbsEl.hidden = !show;
		if (!show) { return; }
		items.forEach(function (data, i) {
			var b = el('button', 'imglb__thumb');
			b.type = 'button';
			b.setAttribute('data-i', i);
			b.setAttribute('aria-label', fmt(I18N.thumb, i + 1));
			var im = el('img', 'imagint-no-dim');
			im.src = data.thumb;
			im.alt = '';
			im.loading = 'lazy';
			im.draggable = false;
			b.appendChild(im);
			thumbsEl.appendChild(b);
		});
	}

	function userNav(step) {
		setPlayTimer();
		go(index + step, step);
	}

	function userGo(i) {
		if (isNaN(i) || i === index) { return; }
		setPlayTimer();
		go(i, i > index ? 1 : -1);
	}

	/* ------------------------------------------------------------
	 * Slideshow
	 * ---------------------------------------------------------- */

	function setPlaying(on) {
		playing = !!on;
		if (btnPlay) {
			btnPlay.innerHTML = playing ? ICONS.pause : ICONS.play;
			btnPlay.setAttribute('aria-label', playing ? I18N.pause : I18N.play);
			btnPlay.setAttribute('title', playing ? I18N.pause : I18N.play);
			btnPlay.classList.toggle('is-on', playing);
		}
		setPlayTimer();
	}

	function setPlayTimer() {
		clearInterval(playTimer);
		playTimer = null;
		if (!playing || !isOpen) { return; }
		playTimer = setInterval(function () {
			if (Z.s > 1) { return; }
			if (!go(index + 1, 1)) { setPlaying(false); }
		}, Math.max(1, Number(opts.interval) || 4) * 1000);
	}

	/* ------------------------------------------------------------
	 * Fullscreen
	 * ---------------------------------------------------------- */

	function toggleFullscreen() {
		var isFs = doc.fullscreenElement || doc.webkitFullscreenElement;
		if (isFs) {
			(doc.exitFullscreen || doc.webkitExitFullscreen).call(doc);
		} else {
			var req = root.requestFullscreen || root.webkitRequestFullscreen;
			if (req) { try { req.call(root); } catch (e) { /* ignore */ } }
		}
	}

	function syncFullscreen() {
		var on = (doc.fullscreenElement || doc.webkitFullscreenElement) === root;
		btnFs.innerHTML = on ? ICONS.exitFullscreen : ICONS.fullscreen;
		var label = on ? I18N.exitFullscreen : I18N.fullscreen;
		btnFs.setAttribute('aria-label', label);
		btnFs.setAttribute('title', label);
	}

	/* ------------------------------------------------------------
	 * Zoom & pan
	 * ---------------------------------------------------------- */

	function curImg() {
		return current ? current.querySelector('.imglb__img') : null;
	}

	function applyZoom(animate) {
		var im = curImg();
		if (!im) { return; }
		im.classList.toggle('is-animating', !!animate && !reduced);
		im.style.transform = Z.s === 1 && Z.x === 0 && Z.y === 0 ? '' : 'translate(' + Z.x + 'px,' + Z.y + 'px) scale(' + Z.s + ')';
		root.classList.toggle('is-zoomed', Z.s > 1);
		var out = Z.s > 1;
		btnZoom.innerHTML = out ? ICONS.zoomOut : ICONS.zoomIn;
		btnZoom.setAttribute('aria-label', out ? I18N.zoomOut : I18N.zoomIn);
		btnZoom.setAttribute('title', out ? I18N.zoomOut : I18N.zoomIn);
	}

	function resetZoom(silent) {
		Z.s = 1; Z.x = 0; Z.y = 0;
		pointers = {};
		gesture = null;
		if (!silent) { applyZoom(true); }
		else if (root) { root.classList.remove('is-zoomed'); }
		if (btnZoom) {
			btnZoom.innerHTML = ICONS.zoomIn;
			btnZoom.setAttribute('aria-label', I18N.zoomIn);
			btnZoom.setAttribute('title', I18N.zoomIn);
		}
	}

	function bounds(scale) {
		var im = curImg();
		if (!im) { return { x: 0, y: 0 }; }
		var sr = stage.getBoundingClientRect();
		return {
			x: Math.max(0, (im.offsetWidth * scale - sr.width) / 2),
			y: Math.max(0, (im.offsetHeight * scale - sr.height) / 2)
		};
	}

	// Zoom to newScale keeping the point (clientX, clientY) fixed under the cursor.
	function zoomAt(newScale, clientX, clientY, animate) {
		newScale = clamp(newScale, 1, 4);
		var sr = stage.getBoundingClientRect();
		var px = clientX - (sr.left + sr.width / 2);
		var py = clientY - (sr.top + sr.height / 2);
		var ratio = newScale / Z.s;
		var nx = px - (px - Z.x) * ratio;
		var ny = py - (py - Z.y) * ratio;
		var b = bounds(newScale);
		Z.s = newScale;
		Z.x = newScale === 1 ? 0 : clamp(nx, -b.x, b.x);
		Z.y = newScale === 1 ? 0 : clamp(ny, -b.y, b.y);
		applyZoom(animate);
	}

	function toggleZoom(clientX, clientY) {
		if (!opts.zoom || !current) { return; }
		var sr = stage.getBoundingClientRect();
		if (clientX === undefined) {
			clientX = sr.left + sr.width / 2;
			clientY = sr.top + sr.height / 2;
		}
		zoomAt(Z.s > 1 ? 1 : 2.5, clientX, clientY, true);
	}

	function onWheel(e) {
		if (!isOpen || !opts.zoom) { return; }
		e.preventDefault();
		zoomAt(Z.s * Math.exp(-e.deltaY * 0.002), e.clientX, e.clientY, false);
	}

	/* ------------------------------------------------------------
	 * Pointer gestures: swipe (prev/next), swipe-down (close),
	 * drag-to-pan while zoomed, pinch-to-zoom, double-tap
	 * ---------------------------------------------------------- */

	var lastTap = { t: 0, x: 0, y: 0 };
	var suppressClick = false;

	function onPointerDown(e) {
		if (!isOpen || e.target.closest('.imglb__nav, .imglb__btn, .imglb__thumbs')) { return; }
		if (e.pointerType === 'mouse' && e.button !== 0) { return; }
		pointers[e.pointerId] = { x: e.clientX, y: e.clientY };
		try { stage.setPointerCapture(e.pointerId); } catch (err) { /* ignore */ }

		var ids = Object.keys(pointers);
		if (ids.length === 2) {
			var a = pointers[ids[0]], b = pointers[ids[1]];
			gesture = { type: 'pinch', d: Math.hypot(a.x - b.x, a.y - b.y), s: Z.s };
			return;
		}
		gesture = {
			type: 'pending',
			sx: e.clientX, sy: e.clientY,
			ox: Z.x, oy: Z.y,
			t: Date.now(),
			dx: 0, dy: 0
		};
	}

	function onPointerMove(e) {
		if (!gesture || !pointers[e.pointerId]) { return; }
		pointers[e.pointerId] = { x: e.clientX, y: e.clientY };

		if (gesture.type === 'pinch') {
			var ids = Object.keys(pointers);
			if (ids.length < 2) { return; }
			var a = pointers[ids[0]], b = pointers[ids[1]];
			var dist = Math.hypot(a.x - b.x, a.y - b.y);
			if (gesture.d > 0) {
				zoomAt(gesture.s * (dist / gesture.d), (a.x + b.x) / 2, (a.y + b.y) / 2, false);
			}
			suppressClick = true;
			return;
		}

		var dx = e.clientX - gesture.sx;
		var dy = e.clientY - gesture.sy;
		gesture.dx = dx; gesture.dy = dy;

		if (gesture.type === 'pending') {
			if (Math.abs(dx) < 8 && Math.abs(dy) < 8) { return; }
			if (Z.s > 1) {
				gesture.type = 'pan';
				root.classList.add('is-panning');
			} else if (Math.abs(dx) > Math.abs(dy)) {
				gesture.type = 'swipe-x';
			} else if (dy > 0) {
				gesture.type = 'swipe-y';
			} else {
				return;
			}
			if (current) { current.style.transition = 'none'; }
			root.classList.add('is-dragging');
		}

		suppressClick = true;

		if (gesture.type === 'pan') {
			var bd = bounds(Z.s);
			Z.x = clamp(gesture.ox + dx, -bd.x, bd.x);
			Z.y = clamp(gesture.oy + dy, -bd.y, bd.y);
			applyZoom(false);
		} else if (gesture.type === 'swipe-x' && current) {
			current.style.transform = 'translateX(' + dx + 'px)';
		} else if (gesture.type === 'swipe-y' && current) {
			var p = clamp(dy / 320, 0, 1);
			current.style.transform = 'translateY(' + dy + 'px) scale(' + (1 - p * 0.15) + ')';
			root.style.opacity = String(1 - p * 0.7);
		}
	}

	function onPointerUp(e) {
		if (!pointers[e.pointerId]) { return; }
		delete pointers[e.pointerId];
		try { stage.releasePointerCapture(e.pointerId); } catch (err) { /* ignore */ }

		if (gesture && gesture.type === 'pinch') {
			if (Object.keys(pointers).length < 2) { gesture = null; }
			if (Z.s < 1.05) { resetZoom(); }
			return;
		}
		if (!gesture) { return; }

		var g = gesture;
		gesture = null;
		root.classList.remove('is-dragging', 'is-panning');

		if (g.type === 'pending') {
			// A tap. Touch: double-tap zooms. Mouse: handled by the click event.
			if (e.pointerType !== 'mouse' && e.target.closest('.imglb__img') && opts.zoom) {
				var now = Date.now();
				if (now - lastTap.t < 320 && Math.hypot(e.clientX - lastTap.x, e.clientY - lastTap.y) < 30) {
					toggleZoom(e.clientX, e.clientY);
					lastTap.t = 0;
					suppressClick = true;
				} else {
					lastTap = { t: now, x: e.clientX, y: e.clientY };
				}
			}
			return;
		}

		var cur = current;
		var fast = Date.now() - g.t < 280;

		if (g.type === 'swipe-x' && cur) {
			var commit = Math.abs(g.dx) > 70 || (fast && Math.abs(g.dx) > 28);
			var rtl = isRtl();
			var step = g.dx < 0 ? 1 : -1;
			if (rtl) { step = -step; }
			var canMove = opts.loop || (step > 0 ? index < items.length - 1 : index > 0);
			if (commit && canMove && items.length > 1) {
				cur.style.transition = '';
				cur.style.transform = '';
				setPlayTimer();
				go(index + step, g.dx < 0 ? 1 : -1);
			} else {
				cur.style.transition = 'transform .25s ease';
				cur.style.transform = '';
			}
		} else if (g.type === 'swipe-y' && cur) {
			if (g.dy > 110 || (fast && g.dy > 50)) {
				cur.style.transition = '';
				close();
			} else {
				cur.style.transition = 'transform .25s ease';
				cur.style.transform = '';
				root.style.opacity = '';
			}
		}
	}

	function onStageClick(e) {
		if (suppressClick) { suppressClick = false; return; }
		if (e.target.closest('.imglb__nav, .imglb__btn')) { return; }

		var onImage = e.target.closest('.imglb__img');
		if (onImage) {
			if (opts.zoom && e.pointerType !== 'touch' && (e.detail || 0) >= 0) {
				// Mouse/pen: single click toggles zoom. Touch uses double-tap.
				if (!('ontouchstart' in win) || e.pointerType === 'mouse') {
					toggleZoom(e.clientX, e.clientY);
				}
			}
			return;
		}
		if (opts.backdropClose && Z.s === 1) { close(); }
	}

	/* ------------------------------------------------------------
	 * Keyboard
	 * ---------------------------------------------------------- */

	function onKey(e) {
		if (!isOpen) { return; }
		var rtl = isRtl();
		var handled = true;

		switch (e.key) {
			case 'Escape':
				close();
				break;
			case 'ArrowRight':
				if (Z.s > 1) { panBy(-80, 0); } else { userNav(rtl ? -1 : 1); }
				break;
			case 'ArrowLeft':
				if (Z.s > 1) { panBy(80, 0); } else { userNav(rtl ? 1 : -1); }
				break;
			case 'ArrowUp':
				if (Z.s > 1) { panBy(0, 80); } else { handled = false; }
				break;
			case 'ArrowDown':
				if (Z.s > 1) { panBy(0, -80); } else { handled = false; }
				break;
			case 'Home':
				userGo(0);
				break;
			case 'End':
				userGo(items.length - 1);
				break;
			case '+':
			case '=':
				stepZoom(1.4);
				break;
			case '-':
			case '_':
				stepZoom(1 / 1.4);
				break;
			case '0':
				if (opts.zoom) { zoomAt(1, 0, 0, true); }
				break;
			case 'f':
			case 'F':
				if (!btnFs.hidden) { toggleFullscreen(); } else { handled = false; }
				break;
			case 'Tab':
				trapFocus(e);
				handled = false;
				break;
			default:
				handled = false;
		}
		if (handled) {
			e.preventDefault();
			e.stopPropagation();
		}
	}

	function stepZoom(factor) {
		if (!opts.zoom) { return; }
		var sr = stage.getBoundingClientRect();
		zoomAt(Z.s * factor, sr.left + sr.width / 2, sr.top + sr.height / 2, true);
	}

	function panBy(dx, dy) {
		var b = bounds(Z.s);
		Z.x = clamp(Z.x + dx, -b.x, b.x);
		Z.y = clamp(Z.y + dy, -b.y, b.y);
		applyZoom(true);
	}

	function trapFocus(e) {
		var nodes = Array.prototype.filter.call(
			root.querySelectorAll('button, a[href]'),
			function (n) { return !n.hidden && !n.disabled && n.offsetParent !== null; }
		);
		if (!nodes.length) { e.preventDefault(); return; }
		var first = nodes[0], last = nodes[nodes.length - 1];
		var active = doc.activeElement;
		if (!root.contains(active)) {
			e.preventDefault();
			first.focus();
		} else if (e.shiftKey && active === first) {
			e.preventDefault();
			last.focus();
		} else if (!e.shiftKey && active === last) {
			e.preventDefault();
			first.focus();
		}
	}

	/* ------------------------------------------------------------
	 * Auto-binding for widgets (data-imagint-lb on the widget wrapper)
	 * ---------------------------------------------------------- */

	var IMG_EXT = /\.(jpe?g|png|gif|webp|avif|svg|bmp)(\?.*)?(#.*)?$/i;
	var SIZE_SUFFIX = /-\d{2,4}x\d{2,4}(\.[a-z0-9]+)(\?.*)?$/i;
	var down = { x: 0, y: 0 };
	var cfgCache = typeof WeakMap === 'function' ? new WeakMap() : null;

	function isImageHref(href) {
		return !!href && IMG_EXT.test(href);
	}

	function readConfig(wrap) {
		var raw = wrap.getAttribute('data-imagint-lb');
		if (!raw) { return null; }
		var hit = cfgCache && cfgCache.get(wrap);
		if (hit && hit.raw === raw) { return hit.cfg; }
		var cfg = null;
		try { cfg = JSON.parse(raw); } catch (e) { cfg = null; }
		if (cfg && cfgCache) { cfgCache.set(wrap, { raw: raw, cfg: cfg }); }
		return cfg;
	}

	function bgUrl(node) {
		var target = node;
		if (!(node.style && node.style.backgroundImage)) {
			target = node.querySelector ? node.querySelector('[style*="background-image"]') || node : node;
		}
		var bg = target && win.getComputedStyle ? win.getComputedStyle(target).backgroundImage : '';
		var m = bg && bg.match(/url\((['"]?)(.*?)\1\)/);
		return m ? m[2] : '';
	}

	function resolveItem(node, cfg) {
		var img = node.tagName === 'IMG' ? node : (node.querySelector ? node.querySelector('img') : null);
		var thumb = img ? (img.currentSrc || img.src || '') : '';

		var full = node.getAttribute('data-lb-full') || (img && img.getAttribute('data-lb-full')) || '';
		if (!full) {
			var link = node.closest('a[href]');
			if (!link && node.querySelector) { link = node.querySelector('a[href]'); }
			if (link && isImageHref(link.getAttribute('href'))) { full = link.href; }
		}

		var srcs = [];
		if (full) {
			srcs.push(full);
			if (thumb && thumb !== full) { srcs.push(thumb); }
		} else {
			var base = thumb || bgUrl(node);
			if (!base) { return null; }
			var derived = base.replace(SIZE_SUFFIX, '$1$2');
			if (derived !== base) { srcs.push(derived); }
			srcs.push(base);
		}

		var caption = '';
		if (cfg.caption !== false) {
			var fig = node.closest('figure');
			var fc = node.querySelector ? node.querySelector('figcaption') : null;
			if (!fc && fig) { fc = fig.querySelector('figcaption'); }
			caption = node.getAttribute('data-lb-caption') ||
				(img && img.getAttribute('data-lb-caption')) ||
				(fc && fc.textContent.trim()) ||
				node.getAttribute('title') ||
				(img && (img.getAttribute('title') || img.getAttribute('alt'))) ||
				node.getAttribute('aria-label') || '';
			caption = String(caption).trim();
		}

		return {
			srcs: srcs,
			thumb: thumb || srcs[srcs.length - 1],
			caption: caption,
			alt: (img && img.getAttribute('alt')) || caption
		};
	}

	function matchesSel(node, sel) {
		if (!sel) { return false; }
		try {
			return node.matches(sel) || !!node.closest(sel);
		} catch (e) {
			return false;
		}
	}

	function isExcluded(node, cfg) {
		if (matchesSel(node, cfg.exclude)) { return true; }
		if (cfg.visibleOnly !== false && node.getClientRects && !node.getClientRects().length) { return true; }
		return false;
	}

	function collect(wrap, cfg) {
		var out = [];

		// Widgets with images that are not in the DOM (e.g. hidden behind a "+12" tile)
		// hand over the full list as JSON.
		if (cfg.itemsAttr) {
			var holder = wrap.hasAttribute(cfg.itemsAttr) ? wrap : wrap.querySelector('[' + cfg.itemsAttr + ']');
			if (holder) {
				try {
					var list = JSON.parse(holder.getAttribute(cfg.itemsAttr));
					list.forEach(function (it) {
						out.push({
							srcs: [it.src],
							thumb: it.thumb || it.src,
							caption: cfg.caption === false ? '' : (it.caption || ''),
							alt: it.alt || it.caption || '',
							els: []
						});
					});
				} catch (e) { out = []; }
				if (out.length) {
					Array.prototype.forEach.call(wrap.querySelectorAll('[data-lb-index]'), function (n) {
						var i = parseInt(n.getAttribute('data-lb-index'), 10);
						if (out[i]) { out[i].els.push(n); }
					});
					return out;
				}
			}
		}

		var seen = {};
		Array.prototype.forEach.call(wrap.querySelectorAll(cfg.item || 'img'), function (node) {
			if (isExcluded(node, cfg)) { return; }
			var data = resolveItem(node, cfg);
			if (!data) { return; }
			var key = data.srcs[0];
			if (seen[key] !== undefined) {
				out[seen[key]].els.push(node);
				return;
			}
			seen[key] = out.length;
			data.els = [node];
			out.push(data);
		});
		return out;
	}

	function findIndex(list, node) {
		for (var i = 0; i < list.length; i++) {
			for (var j = 0; j < list[i].els.length; j++) {
				var n = list[i].els[j];
				if (n === node || n.contains(node) || node.contains(n)) { return i; }
			}
		}
		return -1;
	}

	function activate(target, e) {
		if (doc.body.classList.contains('elementor-editor-active')) { return false; }
		var wrap = target.closest('[data-imagint-lb]');
		if (!wrap) { return false; }
		var cfg = readConfig(wrap);
		if (!cfg) { return false; }

		var trigSel = cfg.trigger || cfg.item || 'img';
		var trig = null;
		try { trig = target.closest(trigSel); } catch (err) { trig = null; }
		if (!trig || !wrap.contains(trig)) { return false; }

		// A custom link on the item wins over the lightbox
		var a = target.closest('a[href]');
		if (a && wrap.contains(a)) {
			var href = a.getAttribute('href') || '';
			if (!isImageHref(href) && !a.hasAttribute('data-lb-full') && href.charAt(0) !== '#' && href.indexOf('javascript:') !== 0) {
				return false;
			}
		}
		if (matchesSel(trig, cfg.exclude)) { return false; }

		var list = collect(wrap, cfg);
		if (!list.length) { return false; }

		var idx = findIndex(list, trig);
		if (idx < 0) {
			// Trigger isn't part of the list (e.g. list is JSON): fall back to data-lb-index.
			var holderNode = trig.closest('[data-lb-index]');
			idx = holderNode ? parseInt(holderNode.getAttribute('data-lb-index'), 10) : 0;
		}

		if (e) { e.preventDefault(); }
		open(list, idx, cfg, trig);
		return true;
	}

	doc.addEventListener('pointerdown', function (e) {
		down.x = e.clientX;
		down.y = e.clientY;
	}, true);

	doc.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button > 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
		if (!e.target || !e.target.closest) { return; }
		// A drag (carousel swipe, marquee scrub) ends in a click: ignore it.
		if (e.clientX || e.clientY) {
			if (Math.abs(e.clientX - down.x) > 8 || Math.abs(e.clientY - down.y) > 8) { return; }
		}
		if (root && root.contains(e.target)) { return; }
		activate(e.target, e);
	}, true);

	doc.addEventListener('keydown', function (e) {
		if (isOpen || (e.key !== 'Enter' && e.key !== ' ')) { return; }
		var t = e.target;
		if (t && t.classList && t.classList.contains('imglb-trigger')) {
			activate(t, e);
		}
	}, true);

	/* Make items reachable by keyboard / screen readers */
	function enhance(wrap) {
		var cfg = readConfig(wrap);
		if (!cfg) { return; }
		Array.prototype.forEach.call(wrap.querySelectorAll(cfg.trigger || cfg.item || 'img'), function (node) {
			if (node.classList.contains('imglb-trigger')) { return; }
			if (node.closest('a[href], button, input, select, textarea')) { return; }
			if (matchesSel(node, cfg.exclude)) { return; }
			node.classList.add('imglb-trigger');
			// Already focusable (e.g. role="img" tiles with tabindex): keep their markup, just allow Enter/Space.
			if (node.hasAttribute('tabindex')) { return; }
			node.setAttribute('tabindex', '0');
			node.setAttribute('role', 'button');
			var inner = node.tagName === 'IMG' ? node : node.querySelector('img');
			var named = node.getAttribute('aria-label') ||
				(node.getAttribute('alt') || '').trim() ||
				(inner && (inner.getAttribute('alt') || '').trim()) ||
				(node.textContent || '').trim();
			if (!named) { node.setAttribute('aria-label', I18N.open); }
		});
	}

	function scan() {
		Array.prototype.forEach.call(doc.querySelectorAll('[data-imagint-lb]'), enhance);
	}

	var scanTimer = null;
	function scheduleScan() {
		clearTimeout(scanTimer);
		scanTimer = setTimeout(scan, 200);
	}

	function boot() {
		scan();
		if (win.MutationObserver) {
			new MutationObserver(scheduleScan).observe(doc.body, { childList: true, subtree: true });
		}
	}
	if (doc.readyState === 'loading') {
		doc.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}

	win.ImagintLightbox = {
		open: open,
		close: close,
		isOpen: function () { return isOpen; },
		scan: scan
	};
})();
