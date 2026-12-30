/* Mobile Bottom Nav widget */
(function ($) {
    'use strict';

    var BASE_PADDING = 'imagintBnPad';

    function initBottomNav(bar) {
        if (!bar || bar.dataset.bnReady === 'true') return;
        bar.dataset.bnReady = 'true';

        var isEdit = !!(window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode());
        if (isEdit) return;

        var hide = bar.dataset.hide === 'yes';
        var pad = bar.dataset.pad === 'yes';
        var lastY = window.pageYOffset || 0;
        var ticking = false;
        var originalPadding = null;

        function shown() {
            return window.getComputedStyle(bar).display !== 'none';
        }

        function applyPadding() {
            if (!pad) return;
            var body = document.body;
            if (originalPadding === null) {
                originalPadding = body.style.paddingBottom || '';
            }
            if (shown()) {
                var float = bar.classList.contains('imagint-bn--float');
                var h = bar.offsetHeight + (float ? 14 : 0);
                body.style.paddingBottom = 'calc(' + h + 'px + ' + (originalPadding || '0px') + ')';
                body.dataset[BASE_PADDING] = 'on';
            } else if (body.dataset[BASE_PADDING] === 'on') {
                body.style.paddingBottom = originalPadding;
                delete body.dataset[BASE_PADDING];
            }
        }

        function update() {
            ticking = false;
            var y = window.pageYOffset || document.documentElement.scrollTop || 0;
            if (hide) {
                var delta = y - lastY;
                if (Math.abs(delta) > 8) {
                    bar.classList.toggle('is-hidden', delta > 0 && y > 80);
                    lastY = y;
                }
                // Always show the bar at the very bottom of the page.
                var vh = window.innerHeight || document.documentElement.clientHeight;
                if (y + vh >= document.documentElement.scrollHeight - 4) {
                    bar.classList.remove('is-hidden');
                }
            }
        }

        function onScroll() {
            // The widget is re-created every time it is edited, so old listeners remove themselves.
            if (!bar.isConnected) {
                window.removeEventListener('scroll', onScroll);
                window.removeEventListener('resize', applyPadding);
                return;
            }
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }

        // Keep the bar visible while an Off-Canvas panel is open from one of its items.
        document.addEventListener('imagint-oc:open', function () { bar.classList.remove('is-hidden'); });

        if (hide) window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', applyPadding);
        window.addEventListener('load', applyPadding);
        applyPadding();
        update();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_bottom_nav.default', function ($scope) {
            initBottomNav($scope[0].querySelector('.imagint-bn'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
