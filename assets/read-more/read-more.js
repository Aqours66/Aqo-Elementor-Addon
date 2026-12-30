/* Read More */
(function ($) {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initReadMore(wrapper) {
        if (!wrapper || wrapper.dataset.rmReady === 'true') return;

        const content = wrapper.querySelector('.rm-content');
        const inner = wrapper.querySelector('.rm-inner');
        const toggle = wrapper.querySelector('.rm-toggle');
        const label = wrapper.querySelector('.rm-label');
        if (!content || !inner || !toggle || !label) return;
        wrapper.dataset.rmReady = 'true';

        const byLines = wrapper.dataset.mode === 'lines';
        const scrollBack = wrapper.dataset.scrollBack === 'true';
        const ellipsis = wrapper.classList.contains('rm-has-ellipsis');
        let expanded = false;
        let animating = false;
        let animId = 0;

        // Run a measurement with the CSS transition off so we read final values, not mid-animation ones
        function instant(fn) {
            content.style.transition = 'none';
            const result = fn();
            void content.offsetHeight;
            content.style.transition = '';
            return result;
        }

        function clearInline() {
            content.style.maxHeight = '';
        }

        // Lines mode: turn "N lines" into a pixel height using the real line-height
        function applyLines() {
            if (!byLines) return;
            const cs = getComputedStyle(inner.firstElementChild || inner);
            const lines = parseFloat(getComputedStyle(wrapper).getPropertyValue('--rm-lines')) || 4;
            let lh = parseFloat(cs.lineHeight);
            if (isNaN(lh)) lh = (parseFloat(cs.fontSize) || 16) * 1.4;
            content.style.setProperty('--rm-height', (lh * lines) + 'px');
        }

        function setLabel() {
            label.textContent = expanded ? label.dataset.less : label.dataset.more;
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        }

        // Number of lines to show in ellipsis mode (from "Visible Lines", or derived from the height)
        function ellipsisLines() {
            const cs = getComputedStyle(inner.firstElementChild || inner);
            let lh = parseFloat(cs.lineHeight);
            if (isNaN(lh)) lh = (parseFloat(cs.fontSize) || 16) * 1.4;
            if (byLines) {
                return Math.max(1, Math.round(parseFloat(getComputedStyle(wrapper).getPropertyValue('--rm-lines')) || 4));
            }
            wrapper.classList.remove('rm-clamped');
            wrapper.classList.add('rm-ready', 'rm-collapsed');
            const cap = parseFloat(getComputedStyle(content).maxHeight);
            return Math.max(1, Math.floor((isNaN(cap) ? lh * 4 : cap) / lh));
        }

        // Height of the content when fully collapsed (clamped in ellipsis mode)
        function collapsedHeight() {
            return instant(collapsedHeightNow);
        }

        function collapsedHeightNow() {
            const prev = content.style.maxHeight;
            content.style.maxHeight = '';
            wrapper.classList.add('rm-collapsed');
            if (ellipsis) wrapper.classList.add('rm-clamped');
            const h = content.clientHeight;
            if (ellipsis) wrapper.classList.remove('rm-clamped');
            content.style.maxHeight = prev;
            return h;
        }

        // Decide whether the text is long enough to need a toggle
        function measure() {
            if (expanded) return;
            instant(measureNow);
        }

        function measureNow() {
            clearInline();
            wrapper.classList.remove('rm-clamped');
            if (ellipsis) {
                content.style.setProperty('--rm-clamp', ellipsisLines());
            } else {
                applyLines();
            }
            wrapper.classList.add('rm-ready', 'rm-collapsed');
            if (ellipsis) wrapper.classList.add('rm-clamped');
            const needs = ellipsis
                ? content.scrollHeight > content.clientHeight + 1
                : inner.offsetHeight > content.clientHeight + 1;
            wrapper.classList.toggle('rm-no-toggle', !needs);
            if (!needs) {
                wrapper.classList.remove('rm-collapsed', 'rm-clamped');
            }
        }

        function finish(isExpanded) {
            animating = false;
            if (isExpanded) {
                content.style.maxHeight = 'none';
            } else {
                clearInline();
                if (ellipsis) wrapper.classList.add('rm-clamped');
            }
        }

        function expand() {
            animId++;
            animating = true;
            expanded = true;
            setLabel();
            const from = content.clientHeight;
            content.style.maxHeight = from + 'px';
            wrapper.classList.remove('rm-collapsed', 'rm-clamped');
            // Re-assert the pixel cap (the class removal dropped the CSS cap)
            content.style.maxHeight = from + 'px';
            void content.offsetHeight; // force reflow
            content.style.maxHeight = inner.offsetHeight + 'px';
            if (prefersReducedMotion) return finish(true);
            const id = ++animId;
            const done = function (e) {
                if (e && e.target !== content) return;
                content.removeEventListener('transitionend', done);
                if (id !== animId) return; // a newer animation took over
                finish(true);
            };
            content.addEventListener('transitionend', done);
            setTimeout(done, 1500);
        }

        function collapse() {
            animId++;
            animating = true;
            expanded = false;
            setLabel();
            content.style.maxHeight = inner.offsetHeight + 'px';
            void content.offsetHeight; // force reflow
            const target = collapsedHeight();
            wrapper.classList.add('rm-collapsed');
            void content.offsetHeight;
            content.style.maxHeight = target + 'px';

            if (scrollBack) {
                const rect = wrapper.getBoundingClientRect();
                if (rect.top < 0) {
                    wrapper.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'start' });
                }
            }

            if (prefersReducedMotion) return finish(false);
            const id = ++animId;
            const done = function (e) {
                if (e && e.target !== content) return;
                content.removeEventListener('transitionend', done);
                if (id !== animId) return; // a newer animation took over
                finish(false);
            };
            content.addEventListener('transitionend', done);
            setTimeout(done, 1500);
        }

        toggle.addEventListener('click', function () {
            if (animating) return;
            if (expanded) collapse();
            else expand();
        });

        let resizeTimer = null;
        window.addEventListener('resize', function () {
            if (!wrapper.isConnected) return;
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                if (!animating) measure();
            }, 150);
        });

        // Fonts / images can change the text height after first paint
        window.addEventListener('load', function () {
            if (wrapper.isConnected && !animating) measure();
        });

        setLabel();
        measure();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_read_more.default', function ($scope) {
            initReadMore($scope[0].querySelector('.rm-wrapper'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
