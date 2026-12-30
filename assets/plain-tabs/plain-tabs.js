/* Plain Tabs */
(function ($) {
    'use strict';

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initTabs(root) {
        if (!root || root.dataset.ptabsReady === 'true') return;
        root.dataset.ptabsReady = 'true';

        const hover = root.dataset.trigger === 'hover';
        const useHash = root.dataset.hash === 'yes';

        // Direct children only, so tabs placed inside a panel are left alone
        const nav = Array.prototype.find.call(root.children, function (el) {
            return el.classList.contains('imagint-ptabs__nav');
        });
        const holder = Array.prototype.find.call(root.children, function (el) {
            return el.classList.contains('imagint-ptabs__panels');
        });
        if (!nav || !holder) return;

        const tabs = Array.prototype.filter.call(nav.children, function (el) {
            return el.classList.contains('imagint-ptabs__tab');
        });
        const panels = Array.prototype.filter.call(holder.children, function (el) {
            return el.classList.contains('imagint-ptabs__panel');
        });
        if (!tabs.length || tabs.length !== panels.length) return;

        // A touch screen has no hover, so a tap always works as a click
        let touched = false;
        root.addEventListener('touchstart', function () { touched = true; }, { passive: true });

        function indexOfActive() {
            for (let i = 0; i < tabs.length; i++) {
                if (tabs[i].getAttribute('aria-selected') === 'true') return i;
            }
            return 0;
        }

        // Keep the chosen tab visible when the row scrolls sideways (without moving the page)
        function revealTab(tab) {
            if (nav.scrollWidth <= nav.clientWidth + 1) return;
            const left = tab.offsetLeft - (nav.clientWidth - tab.offsetWidth) / 2;
            if (typeof nav.scrollTo === 'function') {
                nav.scrollTo({ left: Math.max(0, left), behavior: prefersReducedMotion ? 'auto' : 'smooth' });
            } else {
                nav.scrollLeft = Math.max(0, left);
            }
        }

        function activate(index, opts) {
            opts = opts || {};
            if (index < 0 || index >= tabs.length) return;

            const wasActive = indexOfActive();

            tabs.forEach(function (tab, i) {
                const on = i === index;
                tab.classList.toggle('is-active', on);
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
                tab.setAttribute('tabindex', on ? '0' : '-1');
            });

            panels.forEach(function (panel, i) {
                const on = i === index;
                panel.classList.toggle('is-active', on);
                if (on) {
                    panel.removeAttribute('hidden');
                } else {
                    panel.setAttribute('hidden', '');
                }
            });

            if (opts.focus) tabs[index].focus();
            if (opts.reveal !== false) revealTab(tabs[index]);

            if (index !== wasActive || opts.force) {
                // Sliders, maps and charts inside a tab that was hidden need to measure themselves again
                window.dispatchEvent(new Event('resize'));
                $(panels[index]).trigger('imagint:tab-shown');
            }

            if (useHash && opts.updateHash && tabs[index].dataset.anchor && window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#' + tabs[index].dataset.anchor);
            }
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () {
                activate(i, { updateHash: true });
            });

            if (hover) {
                tab.addEventListener('mouseenter', function () {
                    if (touched) return;
                    activate(i, { updateHash: true, reveal: false });
                });
            }

            // Arrow keys, Home and End move between the tabs
            tab.addEventListener('keydown', function (e) {
                let target = -1;
                const last = tabs.length - 1;
                const stacked = window.getComputedStyle(nav).flexDirection === 'column';

                if (e.key === 'ArrowRight' || (stacked && e.key === 'ArrowDown')) target = i === last ? 0 : i + 1;
                else if (e.key === 'ArrowLeft' || (stacked && e.key === 'ArrowUp')) target = i === 0 ? last : i - 1;
                else if (e.key === 'Home') target = 0;
                else if (e.key === 'End') target = last;

                if (target > -1) {
                    e.preventDefault();
                    activate(target, { focus: true, updateHash: true });
                }
            });
        });

        // A link such as #pricing opens that tab
        function openFromHash() {
            if (!window.location.hash) return false;

            let id = window.location.hash.slice(1);
            try {
                id = decodeURIComponent(id);
            } catch (e) { /* keep the raw value */ }

            for (let i = 0; i < tabs.length; i++) {
                if (tabs[i].dataset.anchor && tabs[i].dataset.anchor === id) {
                    activate(i, { force: true });
                    return true;
                }
            }
            return false;
        }

        window.addEventListener('hashchange', function () {
            if (root.isConnected) openFromHash();
        });

        openFromHash();

        // From now on a change of tab may animate
        window.requestAnimationFrame(function () {
            root.classList.add('is-ready');
        });
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_plain_tabs.default', function ($scope) {
            initTabs($scope[0].querySelector('.imagint-ptabs'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
