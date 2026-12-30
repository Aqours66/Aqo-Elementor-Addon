/* Announcement Bar widget */
(function ($) {
    'use strict';

    const reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    function isEditMode() {
        return !!(window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode());
    }

    // True when the bar must stay hidden: out of its dates, or closed earlier.
    // (The same check runs inline right after the markup, so a closed bar never flashes.)
    function mustHide(bar) {
        const now = Date.now();
        const from = (parseInt(bar.dataset.from, 10) || 0) * 1000;
        const until = (parseInt(bar.dataset.until, 10) || 0) * 1000;
        if ((from && now < from) || (until && now > until)) return true;

        try {
            const mode = bar.dataset.remember;
            const key = bar.dataset.key;
            let saved = null;
            if (mode === 'session') {
                saved = window.sessionStorage.getItem(key);
            } else if (mode === 'days') {
                saved = window.localStorage.getItem(key);
                if (saved && parseInt(saved, 10) < now) {
                    window.localStorage.removeItem(key);
                    saved = null;
                }
            }
            return !!saved;
        } catch (e) {
            // Storage can be blocked (private mode); then the bar simply shows every time.
            return false;
        }
    }

    function remember(bar) {
        try {
            const mode = bar.dataset.remember;
            const key = bar.dataset.key;
            if (mode === 'session') {
                window.sessionStorage.setItem(key, '1');
            } else if (mode === 'days') {
                const days = parseInt(bar.dataset.days, 10) || 7;
                window.localStorage.setItem(key, String(Date.now() + days * 86400000));
            }
        } catch (e) {
            // Nothing to do: the bar comes back next time.
        }
    }

    function initBar(bar) {
        if (!bar || bar.dataset.abReady === 'true') return;
        bar.dataset.abReady = 'true';

        const edit = isEditMode();
        const placement = bar.dataset.placement;
        const push = placement === 'top' && bar.dataset.push === 'yes' && !edit;
        const items = Array.prototype.slice.call(bar.querySelectorAll('.imagint-ab__item'));
        const closeBtn = bar.querySelector('.imagint-ab__close');
        let timer = null;
        let current = 0;
        let paused = false;
        let observer = null;

        /* ---------- space for a bar fixed to the top ---------- */
        function setSpace() {
            document.documentElement.style.setProperty('--imagint-ab-top', bar.offsetHeight + 'px');
        }

        function startPush() {
            if (!push) return;
            document.body.classList.add('imagint-ab-has-top');
            setSpace();
            if (window.ResizeObserver) {
                observer = new ResizeObserver(setSpace);
                observer.observe(bar);
            } else {
                window.addEventListener('resize', setSpace);
            }
        }

        function stopPush() {
            if (!push) return;
            if (observer) observer.disconnect();
            window.removeEventListener('resize', setSpace);
            document.body.classList.remove('imagint-ab-has-top');
            document.documentElement.style.removeProperty('--imagint-ab-top');
        }

        /* ---------- rotating messages ---------- */
        function show(next) {
            if (next === current) return;
            const old = items[current];
            old.classList.add('is-leaving');
            old.classList.remove('is-active');
            window.setTimeout(function () {
                old.classList.remove('is-leaving');
            }, 480);
            items[next].classList.add('is-active');
            current = next;
        }

        function schedule() {
            window.clearTimeout(timer);
            if (items.length < 2 || edit) return;
            const seconds = Math.max(2, parseInt(bar.dataset.interval, 10) || 5);
            timer = window.setTimeout(function () {
                if (!bar.isConnected) return;
                if (!paused && !document.hidden) show((current + 1) % items.length);
                schedule();
            }, seconds * 1000);
        }

        if (items.length > 1 && !edit) {
            bar.addEventListener('mouseenter', function () { paused = true; });
            bar.addEventListener('mouseleave', function () { paused = false; });
            bar.addEventListener('focusin', function () { paused = true; });
            bar.addEventListener('focusout', function () { paused = false; });
        }

        /* ---------- closing ---------- */
        function finish() {
            bar.hidden = true;
            bar.classList.remove('is-closing');
            bar.style.height = '';
            window.clearTimeout(timer);
            stopPush();
            bar.dispatchEvent(new CustomEvent('imagint:announcement-closed', { bubbles: true }));
        }

        function close() {
            remember(bar);
            if (reduce) {
                finish();
                return;
            }
            bar.style.height = bar.offsetHeight + 'px';
            void bar.offsetHeight; // lets the browser see the start height before it shrinks
            bar.classList.add('is-closing');
            bar.style.height = '0px';
            window.setTimeout(finish, 320);
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                // In the editor the button does nothing, so the bar cannot be lost while styling.
                if (edit) return;
                close();
            });
        }

        /* ---------- start ---------- */
        if (!edit && mustHide(bar)) {
            bar.hidden = true;
            return;
        }
        bar.hidden = false;
        startPush();
        schedule();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_announcement_bar.default', function ($scope) {
            initBar($scope[0].querySelector('.imagint-ab'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
