/* Pricing Table: the Monthly / Yearly switch */
(function (root) {
    'use strict';

    function init(wrap) {
        if (!wrap || wrap.dataset.iptReady === 'true') return;
        wrap.dataset.iptReady = 'true';

        var buttons = wrap.querySelectorAll('.ipt-switch-btn');
        if (!buttons.length) return;

        function setPeriod(period) {
            wrap.classList.toggle('is-yearly', period === 'yearly');
            Array.prototype.forEach.call(buttons, function (btn) {
                var on = btn.getAttribute('data-period') === period;
                btn.classList.toggle('is-active', on);
                btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        }

        Array.prototype.forEach.call(buttons, function (btn) {
            btn.addEventListener('click', function () {
                setPeriod(btn.getAttribute('data-period') === 'yearly' ? 'yearly' : 'monthly');
            });
        });
    }

    function boot() {
        Array.prototype.forEach.call(document.querySelectorAll('.ipt-wrap'), init);
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { init: init };
    }

    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
        root.addEventListener('elementor/frontend/init', function () {
            if (root.elementorFrontend && root.elementorFrontend.hooks) {
                root.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_pricing_table.default', function ($scope) {
                    var el = $scope && $scope[0] ? $scope[0].querySelector('.ipt-wrap') : null;
                    if (el) {
                        el.removeAttribute('data-ipt-ready');
                        init(el);
                    }
                });
            }
        });
    }
})(typeof window !== 'undefined' ? window : globalThis);
