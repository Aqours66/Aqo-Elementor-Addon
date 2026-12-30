/* Video Gallery & Popup widget */
(function ($) {
    'use strict';

    const EMBED_OK = /^https:\/\/(www\.youtube(-nocookie)?\.com\/embed\/|player\.vimeo\.com\/video\/)/;
    const FRAME_ALLOW = 'autoplay; fullscreen; picture-in-picture; encrypted-media; clipboard-write';

    // One pop-up for the whole page, built the first time a video is opened.
    let pop = null;
    let state = null; // { list, index, opts, opener }

    function el(tag, cls, attrs) {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        Object.keys(attrs || {}).forEach(function (k) { n.setAttribute(k, attrs[k]); });
        return n;
    }

    function readOpts(wrap) {
        try {
            return JSON.parse(wrap.getAttribute('data-vg') || '{}') || {};
        } catch (e) {
            return {};
        }
    }

    function icon(path) {
        return '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="' + path + '"/></svg>';
    }

    function build() {
        if (pop) return pop;

        const root = el('div', 'imagint-vgp');
        root.hidden = true;
        const back = el('div', 'imagint-vgp__backdrop');
        const dialog = el('div', 'imagint-vgp__dialog', { role: 'dialog', 'aria-modal': 'true', tabindex: '-1', 'data-lenis-prevent': '' });
        const close = el('button', 'imagint-vgp__btn imagint-vgp__close', { type: 'button' });
        close.innerHTML = icon('M6 6l12 12M18 6L6 18');
        const stage = el('div', 'imagint-vgp__stage');
        const bar = el('div', 'imagint-vgp__bar');
        const prev = el('button', 'imagint-vgp__btn imagint-vgp__prev', { type: 'button' });
        prev.innerHTML = icon('M15 5l-7 7 7 7');
        const next = el('button', 'imagint-vgp__btn imagint-vgp__next', { type: 'button' });
        next.innerHTML = icon('M9 5l7 7-7 7');
        const cap = el('p', 'imagint-vgp__caption', { 'aria-live': 'polite' });
        const count = el('span', 'imagint-vgp__count');
        const mid = el('div', 'imagint-vgp__mid');
        mid.appendChild(cap);
        mid.appendChild(count);
        bar.appendChild(prev);
        bar.appendChild(mid);
        bar.appendChild(next);

        dialog.appendChild(close);
        dialog.appendChild(stage);
        dialog.appendChild(bar);
        root.appendChild(back);
        root.appendChild(dialog);
        document.body.appendChild(root);

        back.addEventListener('click', function () {
            if (state && state.opts.backdropClose !== false) closePop();
        });
        // A click on the empty space around the player (inside the dialog area) counts as the backdrop.
        root.addEventListener('click', function (e) {
            if (e.target === root && state && state.opts.backdropClose !== false) closePop();
        });
        close.addEventListener('click', closePop);
        prev.addEventListener('click', function () { go(-1); });
        next.addEventListener('click', function () { go(1); });
        document.addEventListener('keydown', onKey);

        pop = { root: root, dialog: dialog, stage: stage, bar: bar, prev: prev, next: next, cap: cap, count: count, close: close };
        return pop;
    }

    function focusables() {
        return Array.prototype.slice.call(pop.dialog.querySelectorAll('button:not([disabled]):not([hidden]), a[href], iframe, video[controls]'));
    }

    function onKey(e) {
        if (!pop || pop.root.hidden) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closePop();
        } else if (e.key === 'ArrowLeft' && state.list.length > 1 && state.opts.nav !== false) {
            // Leave the arrow keys to a focused player (they seek in it).
            if (document.activeElement && /^(IFRAME|VIDEO)$/.test(document.activeElement.tagName)) return;
            e.preventDefault();
            go(-1);
        } else if (e.key === 'ArrowRight' && state.list.length > 1 && state.opts.nav !== false) {
            if (document.activeElement && /^(IFRAME|VIDEO)$/.test(document.activeElement.tagName)) return;
            e.preventDefault();
            go(1);
        } else if (e.key === 'Tab') {
            const f = focusables();
            if (!f.length) {
                e.preventDefault();
                pop.dialog.focus();
                return;
            }
            const first = f[0];
            const last = f[f.length - 1];
            const active = document.activeElement;
            if (e.shiftKey && (active === first || active === pop.dialog)) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && active === last) {
                e.preventDefault();
                first.focus();
            }
        }
    }

    function clearStage() {
        // Removing the player stops the sound and the download.
        while (pop.stage.firstChild) {
            const n = pop.stage.firstChild;
            if (n.tagName === 'VIDEO') {
                try { n.pause(); n.removeAttribute('src'); n.load(); } catch (err) { /* nothing to stop */ }
            }
            pop.stage.removeChild(n);
        }
    }

    function show(index) {
        const item = state.list[index];
        const o = state.opts;
        state.index = index;
        clearStage();

        let media = null;
        if (item.type === 'iframe' && EMBED_OK.test(item.src)) {
            media = el('iframe', 'imagint-vgp__media', {
                src: item.src,
                title: item.title || 'Video',
                allow: FRAME_ALLOW,
                allowfullscreen: '',
                referrerpolicy: 'strict-origin-when-cross-origin',
            });
        } else if (item.type === 'file' && /^(https?:)?\/\//i.test(item.src)) {
            media = el('video', 'imagint-vgp__media', { src: item.src, playsinline: '', controls: '' });
            if (o.autoplay !== false) media.setAttribute('autoplay', '');
            if (o.muted) media.muted = true;
            if (o.controls === false) media.removeAttribute('controls');
        }
        if (media) pop.stage.appendChild(media);

        const many = state.list.length > 1 && o.nav !== false;
        pop.prev.hidden = !many;
        pop.next.hidden = !many;
        pop.count.hidden = !many;
        pop.count.textContent = (index + 1) + ' / ' + state.list.length;
        pop.cap.textContent = item.title || '';
        pop.cap.hidden = o.caption === false || !item.title;
        pop.bar.hidden = pop.cap.hidden && !many;
        pop.dialog.setAttribute('aria-label', item.title || 'Video');
    }

    function go(step) {
        if (!state || state.list.length < 2) return;
        show((state.index + step + state.list.length) % state.list.length);
    }

    function open(list, index, opts, opener) {
        if (!list.length) return;
        build();
        state = { list: list, index: index, opts: opts, opener: opener };

        const r = pop.root;
        r.style.setProperty('--vgp-backdrop', opts.backdrop || 'rgba(8,10,16,.88)');
        r.style.setProperty('--vgp-accent', opts.accent || '#ffffff');
        const ratio = String(opts.ratio || '16 / 9');
        const parts = ratio.split('/');
        const num = (parseFloat(parts[0]) || 16) / (parseFloat(parts[1]) || 9);
        r.style.setProperty('--vgp-ratio', ratio);
        r.style.setProperty('--vgp-num', String(num));
        r.style.setProperty('--vgp-width', (parseInt(opts.width, 10) || 1000) + 'px');
        pop.close.setAttribute('aria-label', (opts.labels && opts.labels.close) || 'Close');
        pop.prev.setAttribute('aria-label', (opts.labels && opts.labels.prev) || 'Previous');
        pop.next.setAttribute('aria-label', (opts.labels && opts.labels.next) || 'Next');

        show(index);
        r.hidden = false;
        document.documentElement.classList.add('imagint-vgp-lock');
        // Next frame so the fade-in can run.
        requestAnimationFrame(function () { r.classList.add('is-open'); });
        pop.dialog.focus();
    }

    function closePop() {
        if (!pop || pop.root.hidden) return;
        clearStage();
        pop.root.classList.remove('is-open');
        pop.root.hidden = true;
        document.documentElement.classList.remove('imagint-vgp-lock');
        const opener = state && state.opener;
        state = null;
        if (opener && document.contains(opener) && opener.focus) {
            try { opener.focus(); } catch (e) { /* the opener cannot take focus any more */ }
        }
    }

    function itemData(n) {
        return {
            type: n.getAttribute('data-vg-type'),
            src: n.getAttribute('data-vg-src') || '',
            title: n.getAttribute('data-vg-title') || '',
        };
    }

    // Videos the pop-up can step through: the ones on show (a filtered-out card is skipped).
    function visibleItems(wrap) {
        return Array.prototype.filter.call(wrap.querySelectorAll('[data-vg-src]'), function (n) {
            const cell = n.closest('.imagint-vg__cell');
            return !cell || !cell.hidden;
        });
    }

    function initGallery(wrap) {
        if (!wrap || wrap.__imagintVg) return;
        wrap.__imagintVg = true;

        // Thumbnails: YouTube has no big picture for every video, so fall back to the smaller one.
        wrap.querySelectorAll('img[data-fallback]').forEach(function (img) {
            const swap = function () {
                const f = img.getAttribute('data-fallback');
                if (f) {
                    img.removeAttribute('data-fallback');
                    img.src = f;
                }
            };
            img.addEventListener('error', swap);
            // A missing large picture sometimes comes back as a tiny grey placeholder instead of an error.
            img.addEventListener('load', function () { if (img.naturalWidth && img.naturalWidth <= 120) swap(); });
        });

        wrap.addEventListener('click', function (e) {
            const chip = e.target.closest ? e.target.closest('.imagint-vg__chip') : null;
            if (chip && wrap.contains(chip)) {
                const key = chip.getAttribute('data-filter');
                wrap.querySelectorAll('.imagint-vg__chip').forEach(function (c) {
                    c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
                });
                wrap.querySelectorAll('.imagint-vg__cell').forEach(function (cell) {
                    cell.hidden = !(key === '*' || cell.getAttribute('data-cat') === key);
                });
                return;
            }

            const trigger = e.target.closest ? e.target.closest('.imagint-vg__item, [data-vg-open]') : null;
            if (!trigger || !wrap.contains(trigger)) return;
            e.preventDefault();
            const list = visibleItems(wrap);
            const index = trigger.hasAttribute('data-vg-open') ? 0 : Math.max(0, list.indexOf(trigger));
            open(list.map(itemData), index, readOpts(wrap), trigger);
        });
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_video_gallery.default', function ($scope) {
            initGallery($scope[0].querySelector('.imagint-vg'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
