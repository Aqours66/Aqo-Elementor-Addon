/* Flip Box: click / tap / keyboard flipping (hover is pure CSS) */
(function (root) {
    'use strict';

    function init(box) {
        if (!box || box.dataset.ifbReady === 'true') return;
        box.dataset.ifbReady = 'true';

        var clickMode = box.dataset.trigger === 'click';
        var touchOnly = root.matchMedia && root.matchMedia('(hover: none)').matches;
        var tapFlips = clickMode || touchOnly;

        function isInteractive(el) {
            return !!(el && el.closest && el.closest('a, button, input, select, textarea, label'));
        }

        function toggle() {
            box.classList.toggle('is-flipped');
        }

        box.addEventListener('click', function (e) {
            if (!tapFlips || isInteractive(e.target)) return;
            toggle();
        });

        box.addEventListener('keydown', function (e) {
            if (e.target === box && (e.key === 'Enter' || e.key === ' ') && tapFlips) {
                e.preventDefault();
                toggle();
            } else if (e.key === 'Escape') {
                box.classList.remove('is-flipped', 'is-focus');
            }
        });

        // Keyboard users: focusing the card (or a link on the back) shows the back.
        box.addEventListener('focusin', function (e) {
            var visible = false;
            try { visible = e.target.matches(':focus-visible'); } catch (err) { visible = false; }
            if (visible) box.classList.add('is-focus');
        });
        box.addEventListener('focusout', function (e) {
            if (!e.relatedTarget || !box.contains(e.relatedTarget)) {
                box.classList.remove('is-focus');
            }
        });
    }

    function boot() {
        Array.prototype.forEach.call(document.querySelectorAll('.ifb-box'), init);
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
                root.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_flip_box.default', function ($scope) {
                    var el = $scope && $scope[0] ? $scope[0].querySelector('.ifb-box') : null;
                    if (el) {
                        el.removeAttribute('data-ifb-ready');
                        init(el);
                    }
                });
            }
        });
    }
})(typeof window !== 'undefined' ? window : globalThis);
