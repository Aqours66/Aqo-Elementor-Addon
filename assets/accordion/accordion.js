/* Accordion */
(function ($) {
    'use strict';

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initAccordion(acc) {
        if (!acc || acc.dataset.accReady === 'true') return;
        acc.dataset.accReady = 'true';

        const single = acc.dataset.mode !== 'multiple';
        const collapsible = acc.dataset.collapsible !== 'false';

        // Direct children only, so an accordion inside a panel is left alone
        const items = Array.prototype.filter.call(acc.children, function (el) {
            return el.classList.contains('imagint-acc__item');
        });

        function triggerOf(item) {
            const heading = Array.prototype.find.call(item.children, function (el) {
                return el.classList.contains('imagint-acc__heading');
            });
            return heading ? heading.querySelector('.imagint-acc__trigger') : null;
        }

        const triggers = items.map(triggerOf);

        function setOpen(item, open) {
            const trigger = triggerOf(item);
            item.classList.toggle('is-open', open);
            if (trigger) trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function toggle(item) {
            const isOpen = item.classList.contains('is-open');

            if (isOpen) {
                if (single && !collapsible) return;
                setOpen(item, false);
                return;
            }

            if (single) {
                items.forEach(function (other) {
                    if (other !== item && other.classList.contains('is-open')) setOpen(other, false);
                });
            }
            setOpen(item, true);
        }

        items.forEach(function (item, i) {
            const trigger = triggers[i];
            if (!trigger) return;

            trigger.addEventListener('click', function () {
                toggle(item);
            });

            // Arrow keys, Home and End move between the headers
            trigger.addEventListener('keydown', function (e) {
                let target = null;
                const live = triggers.filter(Boolean);
                const pos = live.indexOf(trigger);

                if (e.key === 'ArrowDown') target = live[(pos + 1) % live.length];
                else if (e.key === 'ArrowUp') target = live[(pos - 1 + live.length) % live.length];
                else if (e.key === 'Home') target = live[0];
                else if (e.key === 'End') target = live[live.length - 1];

                if (target) {
                    e.preventDefault();
                    target.focus();
                }
            });
        });

        // A link such as #my-question opens that item
        function openFromHash(scroll) {
            if (!window.location.hash) return;

            let id = window.location.hash.slice(1);
            try {
                id = decodeURIComponent(id);
            } catch (e) { /* keep the raw value */ }

            const item = items.find(function (el) {
                return el.id && el.id === id;
            });
            if (!item) return;

            if (!item.classList.contains('is-open')) toggle(item);

            if (scroll) {
                window.requestAnimationFrame(function () {
                    item.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'start' });
                });
            }
        }

        window.addEventListener('hashchange', function () {
            if (acc.isConnected) openFromHash(false);
        });

        openFromHash(true);
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_accordion.default', function ($scope) {
            initAccordion($scope[0].querySelector('.imagint-acc'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
