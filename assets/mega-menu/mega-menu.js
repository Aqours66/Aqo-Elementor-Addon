/* Mega Menu: hover / click panels on desktop, off-canvas drawer with accordions on small screens. */
(function ($) {
    'use strict';

    var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';
    var locks = 0;
    var keyboard = false;

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Tab') keyboard = true;
    }, true);
    document.addEventListener('pointerdown', function () {
        keyboard = false;
    }, true);

    function lockScroll(on) {
        locks = Math.max(0, locks + (on ? 1 : -1));
        document.documentElement.classList.toggle('imagint-mega-lock', locks > 0);
    }

    function initMega(nav) {
        if (!nav || nav.dataset.imagintMegaReady === 'true') return;
        nav.dataset.imagintMegaReady = 'true';

        var widgetId = nav.getAttribute('data-widget-id') || '';

        // A copy of the drawer left behind when the editor re-rendered this widget.
        Array.prototype.slice.call(document.querySelectorAll('[data-imagint-mega-portal="' + widgetId + '"]')).forEach(function (old) {
            if (old.parentNode) old.parentNode.removeChild(old);
        });
        var toggle = nav.querySelector(':scope > .imagint-mega__toggle');
        var overlay = nav.querySelector(':scope > .imagint-mega__overlay');
        var drawer = nav.querySelector(':scope > .imagint-mega__drawer');
        var closeBtn = nav.querySelector('.imagint-mega__close');
        if (!drawer) return;

        var items = Array.prototype.slice.call(drawer.querySelectorAll('.imagint-mega__item.has-panel'));
        var clickMode = nav.dataset.trigger === 'click';
        var delay = parseInt(nav.dataset.delay, 10);
        if (isNaN(delay)) delay = 80;
        var bpSetting = nav.dataset.breakpoint || 'none';
        var closeOnLink = nav.dataset.closeOnLink === 'yes';
        var closeOnOverlay = nav.dataset.closeOnOverlay === 'yes';

        var mq = null;
        if (bpSetting !== 'always' && bpSetting !== 'none') {
            var px = parseInt(bpSetting, 10);
            mq = window.matchMedia('(max-width: ' + (isNaN(px) ? 1024 : px) + 'px)');
        }

        var mobile = false;
        var drawerOpen = false;
        var openLi = null;
        var openTimer = null;
        var closeTimer = null;
        var lastFocus = null;
        var portal = null;
        var portalHost = null;
        var lastPointer = 'mouse';

        function isMobileNow() {
            if (bpSetting === 'always') return true;
            if (bpSetting === 'none') return false;
            return mq ? mq.matches : false;
        }

        function parts(li) {
            return {
                btn: li.querySelector(':scope > .imagint-mega__row > .imagint-mega__sub-toggle'),
                link: li.querySelector(':scope > .imagint-mega__row > .imagint-mega__link'),
                panel: li.querySelector(':scope > .imagint-mega__panel')
            };
        }

        /* ---------- panel placement (desktop) ---------- */
        function place(li) {
            var p = parts(li);
            if (!p.panel) return;
            var mode = li.dataset.panelWidth;
            var vw = document.documentElement.clientWidth;

            if (mode === 'full') {
                var r = nav.getBoundingClientRect();
                p.panel.style.setProperty('--imagint-mega-left', (-r.left) + 'px');
                p.panel.style.setProperty('--imagint-mega-vw', vw + 'px');
            } else if (mode === 'custom') {
                p.panel.style.setProperty('--imagint-mega-shift', '0px');
                var pr = p.panel.getBoundingClientRect();
                var shift = 0;
                if (pr.right > vw - 8) shift = vw - 8 - pr.right;
                if (pr.left + shift < 8) shift = 8 - pr.left;
                p.panel.style.setProperty('--imagint-mega-shift', shift + 'px');
            }
        }

        /* ---------- open / close one panel ---------- */
        function setItem(li, open) {
            var p = parts(li);
            li.classList.toggle('is-open', open);
            if (p.btn) p.btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        function openItem(li) {
            clearTimeout(openTimer);
            clearTimeout(closeTimer);
            if (openLi === li) return;
            // Desktop shows one panel at a time; so does the drawer.
            if (openLi) setItem(openLi, false);
            if (!mobile) place(li);
            setItem(li, true);
            openLi = li;
        }

        function closeItem(li) {
            if (!li) return;
            setItem(li, false);
            if (openLi === li) openLi = null;
        }

        function closeAllItems() {
            clearTimeout(openTimer);
            clearTimeout(closeTimer);
            items.forEach(function (li) { setItem(li, false); });
            openLi = null;
        }

        /* ---------- desktop: hover ---------- */
        items.forEach(function (li) {
            li.addEventListener('pointerenter', function (e) {
                lastPointer = e.pointerType || 'mouse';
                if (mobile || clickMode || e.pointerType === 'touch') return;
                clearTimeout(closeTimer);
                clearTimeout(openTimer);
                openTimer = setTimeout(function () { openItem(li); }, delay);
            });

            li.addEventListener('pointerleave', function (e) {
                if (mobile || clickMode || e.pointerType === 'touch') return;
                clearTimeout(openTimer);
                closeTimer = setTimeout(function () { closeItem(li); }, 160);
            });

            // Keyboard: tabbing into an item opens its panel in hover mode too.
            li.addEventListener('focusin', function () {
                if (mobile || clickMode || !keyboard) return;
                openItem(li);
            });

            var p = parts(li);

            if (p.btn) {
                p.btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    // With the mouse in hover mode the panel is already open: keep it open.
                    if (!mobile && !clickMode && e.detail > 0 && lastPointer !== 'touch' && li.classList.contains('is-open')) return;
                    if (li.classList.contains('is-open')) {
                        closeItem(li);
                    } else {
                        openItem(li);
                    }
                });
            }

            if (p.link) {
                p.link.addEventListener('click', function (e) {
                    var href = p.link.getAttribute('href') || '';
                    var empty = href === '' || href === '#';
                    var isOpen = li.classList.contains('is-open');

                    // A link that goes nowhere opens / closes the panel.
                    if (empty) {
                        e.preventDefault();
                        if (!mobile && !clickMode && e.detail > 0 && lastPointer !== 'touch' && isOpen) return;
                        if (isOpen) { closeItem(li); } else { openItem(li); }
                        return;
                    }

                    // Touch screens have no hover: first tap opens, second tap follows the link.
                    if (!mobile && lastPointer === 'touch' && !isOpen) {
                        e.preventDefault();
                        openItem(li);
                    }
                });

                p.link.addEventListener('pointerdown', function (e) {
                    lastPointer = e.pointerType || 'mouse';
                });
            }
        });

        /* ---------- drawer ---------- */
        function getPortal() {
            if (portal) return portal;

            var doc = nav.closest('.elementor[data-elementor-id]');
            var docId = doc ? doc.getAttribute('data-elementor-id') : '';
            var wrap = nav.closest('.elementor-element');
            var wid = wrap ? wrap.getAttribute('data-id') : widgetId;

            // Wrappers copy the classes Elementor styles hang on, so widget style controls still apply.
            portalHost = document.createElement('div');
            portalHost.className = 'elementor' + (docId ? ' elementor-' + docId : '');
            portalHost.setAttribute('data-imagint-mega-portal', widgetId);

            var el = document.createElement('div');
            el.className = 'elementor-element' + (wid ? ' elementor-element-' + wid : '');
            portalHost.appendChild(el);

            portal = document.createElement('div');
            el.appendChild(portal);
            document.body.appendChild(portalHost);
            return portal;
        }

        function syncPortalClasses() {
            if (!portal) return;
            portal.className = nav.className + ' is-portal';
        }

        function mount() {
            var root = getPortal();
            if (overlay) root.appendChild(overlay);
            root.appendChild(drawer);
            syncPortalClasses();
        }

        function unmount() {
            if (!portal) return;
            // Back to the original order: button, overlay, drawer.
            if (overlay) nav.appendChild(overlay);
            nav.appendChild(drawer);
            if (portalHost && portalHost.parentNode) portalHost.parentNode.removeChild(portalHost);
            portal = null;
            portalHost = null;
        }

        function setOpenClass(open) {
            nav.classList.toggle('is-open', open);
            if (portal) portal.classList.toggle('is-open', open);
            if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (mobile) drawer.setAttribute('aria-modal', open ? 'true' : 'false');
        }

        // On small screens the drawer is a modal dialog; on desktop it is just the menu list.
        function setDialogSemantics(on) {
            if (on) {
                drawer.setAttribute('role', 'dialog');
                drawer.setAttribute('aria-modal', 'false');
                drawer.setAttribute('aria-label', (toggle && toggle.getAttribute('aria-label')) || 'Menu');
            } else {
                drawer.removeAttribute('role');
                drawer.removeAttribute('aria-modal');
                drawer.removeAttribute('aria-label');
            }
        }

        function openDrawer() {
            if (!mobile || drawerOpen) return;
            drawerOpen = true;
            lastFocus = document.activeElement;
            setOpenClass(true);
            lockScroll(true);
            if (closeBtn) {
                setTimeout(function () { closeBtn.focus({ preventScroll: true }); }, 50);
            }
        }

        function closeDrawer(restoreFocus) {
            if (!drawerOpen) return;
            drawerOpen = false;
            setOpenClass(false);
            lockScroll(false);
            closeAllItems();
            if (restoreFocus !== false && toggle) toggle.focus({ preventScroll: true });
        }

        if (toggle) {
            toggle.addEventListener('click', function () {
                if (drawerOpen) { closeDrawer(); } else { openDrawer(); }
            });
        }
        if (closeBtn) closeBtn.addEventListener('click', function () { closeDrawer(); });
        if (overlay) {
            overlay.addEventListener('click', function () {
                if (closeOnOverlay) closeDrawer();
            });
        }

        // Links in the drawer (menu links and links inside the panels) close it.
        drawer.addEventListener('click', function (e) {
            if (!mobile || !closeOnLink) return;
            var a = e.target.closest ? e.target.closest('a[href]') : null;
            if (!a || e.defaultPrevented) return;
            var href = a.getAttribute('href') || '';
            if (href === '' || href === '#') return;
            closeDrawer(false);
        });

        /* ---------- desktop / mobile switch ---------- */
        function applyMode() {
            var now = isMobileNow();
            if (now === mobile && nav.classList.contains('is-ready')) return;
            mobile = now;

            closeAllItems();
            if (drawerOpen) {
                drawerOpen = false;
                lockScroll(false);
            }
            nav.classList.remove('is-open');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
            nav.classList.toggle('is-mobile', mobile);

            if (mobile) { mount(); } else { unmount(); }
            setDialogSemantics(mobile);
            nav.classList.add('is-ready');
            syncPortalClasses();
        }

        if (mq) {
            if (mq.addEventListener) { mq.addEventListener('change', applyMode); } else { mq.addListener(applyMode); }
        }

        /* ---------- global: outside click, Esc, focus trap, cleanup ---------- */
        function alive() {
            if (nav.isConnected) return true;
            document.removeEventListener('click', onDocClick, true);
            document.removeEventListener('keydown', onKey);
            window.removeEventListener('resize', onResize);
            if (drawerOpen) { drawerOpen = false; lockScroll(false); }
            if (portalHost && portalHost.parentNode) portalHost.parentNode.removeChild(portalHost);
            return false;
        }

        function onDocClick(e) {
            if (!alive()) return;
            if (mobile) return;
            if (openLi && !nav.contains(e.target)) closeItem(openLi);
        }

        function onKey(e) {
            if (!alive()) return;

            if (e.key === 'Escape') {
                if (mobile && drawerOpen) {
                    closeDrawer();
                } else if (openLi) {
                    var li = openLi;
                    var p = parts(li);
                    closeItem(li);
                    if (p.btn && nav.contains(document.activeElement)) p.btn.focus({ preventScroll: true });
                }
                return;
            }

            // Keep Tab inside the open drawer.
            if (e.key === 'Tab' && mobile && drawerOpen) {
                var focusables = Array.prototype.slice.call(drawer.querySelectorAll(FOCUSABLE)).filter(function (el) {
                    return el.offsetParent !== null;
                });
                if (!focusables.length) return;
                var first = focusables[0];
                var last = focusables[focusables.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        }

        function onResize() {
            if (!alive()) return;
            if (!mobile && openLi) place(openLi);
        }

        // Keyboard users tabbing out of the menu close the open panel.
        nav.addEventListener('focusout', function (e) {
            if (mobile || !keyboard || !openLi) return;
            var next = e.relatedTarget;
            if (next && !nav.contains(next)) closeItem(openLi);
        });

        document.addEventListener('click', onDocClick, true);
        document.addEventListener('keydown', onKey);
        window.addEventListener('resize', onResize);

        applyMode();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_mega_menu.default', function ($scope) {
            initMega($scope[0].querySelector('.imagint-mega'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
