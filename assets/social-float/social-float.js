/* Floating Social Buttons */
(function ($) {
    'use strict';

    function initSocialFloat(wrap) {
        if (!wrap || wrap.dataset.sfReady === 'true') return;

        const toggle = wrap.querySelector('.sf-toggle');
        const list = wrap.querySelector('.sf-list');
        if (!toggle || !list) return;
        wrap.dataset.sfReady = 'true';

        const isEdit = !!(window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode());
        // In the editor the widget stays open (if chosen) so the links can be styled
        const keepOpen = isEdit && wrap.dataset.editorOpen === 'yes';
        const hoverMode = wrap.dataset.trigger === 'hover' && window.matchMedia('(hover: hover)').matches;
        const closeOutside = wrap.dataset.closeOutside !== 'no' && !keepOpen;
        const closeOnItem = wrap.dataset.closeOnItem === 'yes' && !keepOpen;
        const isPanel = wrap.dataset.design === 'panel';
        const closeBtn = wrap.querySelector('.sf-panel-close');
        const showAfter = parseInt(wrap.dataset.showAfter, 10) || 0;

        let open = false;
        let hoverTimer = 0;

        function setOpen(state) {
            open = !!state;
            wrap.classList.toggle('sf-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        // The widget is re-created every time it is edited in Elementor, so listeners
        // placed on document must remove themselves once their widget is gone.
        function onDocument(type, handler) {
            function wrapper(e) {
                if (!wrap.isConnected) {
                    document.removeEventListener(type, wrapper, true);
                    return;
                }
                handler(e);
            }
            document.addEventListener(type, wrapper, true);
        }

        // Panel design hides the toggle while open, so move keyboard focus into the panel
        function focusPanel() {
            window.requestAnimationFrame(function () {
                const first = list.querySelector('.sf-panel-close, .sf-item');
                if (first && open) first.focus({ preventScroll: true });
            });
        }

        toggle.addEventListener('click', function (e) {
            e.preventDefault();
            // Hover mode with a mouse: hovering already opened it, so a mouse click must not close it again.
            // Keyboard activation (detail 0) still toggles.
            if (hoverMode && e.detail > 0) return;
            setOpen(!open);
            if (isPanel && open) focusPanel();
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                setOpen(false);
                toggle.focus({ preventScroll: true });
            });
        }

        if (hoverMode && !keepOpen) {
            wrap.addEventListener('mouseenter', function () {
                clearTimeout(hoverTimer);
                setOpen(true);
            });
            wrap.addEventListener('mouseleave', function () {
                clearTimeout(hoverTimer);
                hoverTimer = setTimeout(function () { setOpen(false); }, 250);
            });
        }

        if (closeOutside) {
            onDocument('pointerdown', function (e) {
                if (open && !wrap.contains(e.target)) setOpen(false);
            });
        }

        if (!keepOpen) {
            onDocument('keydown', function (e) {
                if (e.key === 'Escape' && open) {
                    setOpen(false);
                    if (wrap.contains(document.activeElement)) toggle.focus();
                }
            });
        }

        if (closeOnItem) {
            list.addEventListener('click', function (e) {
                if (e.target.closest('.sf-item')) setOpen(false);
            });
        }

        // Show only after the visitor has scrolled far enough
        if (showAfter > 0 && !isEdit) {
            let ticking = false;

            function check() {
                ticking = false;
                const away = (window.pageYOffset || document.documentElement.scrollTop || 0) < showAfter;
                wrap.classList.toggle('sf-away', away);
                if (away && open) setOpen(false);
            }

            function onScroll() {
                if (!wrap.isConnected) {
                    window.removeEventListener('scroll', onScroll);
                    return;
                }
                if (!ticking) {
                    ticking = true;
                    window.requestAnimationFrame(check);
                }
            }

            window.addEventListener('scroll', onScroll, { passive: true });
            check();
        }

        if (keepOpen) setOpen(true);
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_social_float.default', function ($scope) {
            initSocialFloat($scope[0].querySelector('.sf-wrap'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
