/* Back to Top widget */
(function ($) {
    'use strict';

    function initBackToTop(btn) {
        if (!btn || btn.dataset.bttwReady === 'true') return;
        btn.dataset.bttwReady = 'true';

        const isEdit = !!(window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode());
        const fixed = btn.classList.contains('imagint-bttw--fixed');
        const offset = parseInt(btn.dataset.offset, 10) || 0;
        const ringBar = btn.querySelector('.imagint-bttw__ring-bar');
        const reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
        let ticking = false;

        function destination() {
            if (btn.dataset.scrollTo === 'selector' && btn.dataset.selector) {
                try {
                    const el = document.querySelector(btn.dataset.selector);
                    if (el) return Math.max(0, el.getBoundingClientRect().top + (window.pageYOffset || 0));
                } catch (e) {
                    // An invalid selector falls back to the top of the page.
                }
            }
            return 0;
        }

        btn.addEventListener('click', function () {
            if (isEdit) return;
            window.scrollTo({ top: destination(), behavior: reduce || btn.dataset.smooth !== 'yes' ? 'auto' : 'smooth' });
            btn.blur();
        });

        // In the editor the floating button always shows, so it can be styled.
        if (fixed && isEdit) {
            btn.classList.add('is-visible');
        }
        if (isEdit) {
            if (ringBar) ringBar.style.strokeDashoffset = '60';
            return;
        }

        function update() {
            ticking = false;
            const y = window.pageYOffset || document.documentElement.scrollTop || 0;

            if (fixed) {
                btn.classList.toggle('is-visible', y > offset);
            }

            if (ringBar) {
                const vh = window.innerHeight || document.documentElement.clientHeight;
                const max = document.documentElement.scrollHeight - vh;
                const p = max > 0 ? Math.min(1, Math.max(0, y / max)) : 0;
                ringBar.style.strokeDashoffset = (100 - p * 100).toFixed(2);
            }
        }

        function onScroll() {
            // The widget is re-created every time it is edited, so old listeners remove themselves.
            if (!btn.isConnected) {
                window.removeEventListener('scroll', onScroll);
                window.removeEventListener('resize', onScroll);
                return;
            }
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
        window.addEventListener('load', onScroll);
        update();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_back_to_top.default', function ($scope) {
            initBackToTop($scope[0].querySelector('.imagint-bttw'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
