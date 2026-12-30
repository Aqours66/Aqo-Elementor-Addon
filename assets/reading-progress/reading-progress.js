/* Reading Progress Bar */
(function ($) {
    'use strict';

    // Used when "Post content" is chosen; the first match in the page wins.
    const CONTENT_SELECTOR = '.imagint-post-content, .elementor-widget-theme-post-content, .entry-content';

    function clamp(n) {
        return n < 0 ? 0 : n > 1 ? 1 : n;
    }

    function findTarget(root) {
        const mode = root.dataset.measure;
        let selector = '';
        if (mode === 'content') {
            selector = CONTENT_SELECTOR;
        } else if (mode === 'selector') {
            selector = root.dataset.selector || '';
        }
        if (!selector) return null;
        try {
            return document.querySelector(selector); // An invalid selector falls back to the whole page.
        } catch (e) {
            return null;
        }
    }

    function initProgress(root) {
        if (!root || root.dataset.rpwReady === 'true') return;
        root.dataset.rpwReady = 'true';

        const bar = root.querySelector('.imagint-rpw__bar');
        const track = root.querySelector('.imagint-rpw__track');
        const label = root.querySelector('.imagint-rpw__label');
        if (!bar) return;

        function paint(p) {
            const pct = Math.round(p * 100);
            bar.style.transform = 'scaleX(' + p.toFixed(4) + ')';
            if (track) track.setAttribute('aria-valuenow', String(pct));
            if (label) label.textContent = pct + '%';
            root.classList.toggle('is-visible', p > 0.001);
        }

        // In the editor: no scroll tracking, just a half-full demo bar.
        if (root.classList.contains('is-editor')) {
            paint(0.4);
            return;
        }

        // A fixed bar inside an animated or transformed container would be positioned
        // against that container instead of the screen, so it lives directly in <body>.
        if (!root.classList.contains('imagint-rpw--inline') && root.parentNode !== document.body) {
            document.body.appendChild(root);
        }

        let target = findTarget(root);
        let ticking = false;

        function progress(y, vh) {
            if (target && target.isConnected) {
                const top = target.getBoundingClientRect().top + y;
                const h = target.offsetHeight;
                return clamp(h > vh ? (y - top) / (h - vh) : (y + vh - top) / Math.max(h, 1));
            }
            const max = document.documentElement.scrollHeight - vh;
            return max > 0 ? clamp(y / max) : 0;
        }

        function update() {
            ticking = false;
            const y = window.pageYOffset || document.documentElement.scrollTop || 0;
            const vh = window.innerHeight || document.documentElement.clientHeight;
            paint(progress(y, vh));
        }

        function onScroll() {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
        // Images and fonts change the height of the page after first paint.
        window.addEventListener('load', function () {
            target = findTarget(root);
            onScroll();
        });
        update();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_reading_progress.default', function ($scope) {
            initProgress($scope[0].querySelector('.imagint-rpw'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
