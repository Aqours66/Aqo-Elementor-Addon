/* Nav Menu */
(function ($) {
    'use strict';

    function initNavMenu(nav) {
        if (!nav || nav.dataset.imagintNavReady === 'true') return;
        nav.dataset.imagintNavReady = 'true';

        const toggle = nav.querySelector(':scope > .imagint-nav__toggle');
        const overlay = nav.querySelector(':scope > .imagint-nav__overlay');
        const panel = nav.querySelector(':scope > .imagint-nav__panel');
        const closeBtn = nav.querySelector('.imagint-nav__close');
        const root = document.documentElement;

        const bpSetting = nav.dataset.breakpoint || 'none';
        const clickMode = nav.dataset.trigger === 'click';
        const slideStyle = nav.dataset.mobileStyle === 'slide';

        let mq = null;
        if (bpSetting !== 'always' && bpSetting !== 'none') {
            const px = parseInt(bpSetting, 10);
            mq = window.matchMedia('(max-width: ' + (isNaN(px) ? 767 : px) + 'px)');
        }

        function isMobile() {
            if (bpSetting === 'always') return true;
            if (bpSetting === 'none') return false;
            return mq ? mq.matches : false;
        }

        /* ---------- sub menus ---------- */
        function subMenuOf(li) {
            for (let i = 0; i < li.children.length; i++) {
                if (li.children[i].classList && li.children[i].classList.contains('sub-menu')) {
                    return li.children[i];
                }
            }
            return null;
        }

        function toggleBtnOf(li) {
            for (let i = 0; i < li.children.length; i++) {
                if (li.children[i].classList && li.children[i].classList.contains('imagint-nav__sub-toggle')) {
                    return li.children[i];
                }
            }
            return null;
        }

        function setOpen(li, open) {
            const sub = subMenuOf(li);
            if (!sub) return;
            li.classList.toggle('is-open', open);
            const btn = toggleBtnOf(li);
            if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (!open) {
                // close everything nested inside too
                sub.querySelectorAll('li.is-open').forEach(function (child) {
                    child.classList.remove('is-open');
                    const b = toggleBtnOf(child);
                    if (b) b.setAttribute('aria-expanded', 'false');
                });
            }
        }

        function closeAllSubs(except) {
            nav.querySelectorAll('li.is-open').forEach(function (li) {
                if (except && li.contains(except)) return;
                setOpen(li, false);
            });
        }

        function toggleSub(li) {
            const open = !li.classList.contains('is-open');
            // only one branch open per level
            const parent = li.parentNode;
            if (open && parent) {
                for (let i = 0; i < parent.children.length; i++) {
                    const sib = parent.children[i];
                    if (sib !== li && sib.classList.contains('is-open')) setOpen(sib, false);
                }
            }
            setOpen(li, open);
        }

        /* ---------- mobile panel ---------- */
        function openPanel() {
            if (!toggle) return;
            nav.classList.add('is-open');
            toggle.setAttribute('aria-expanded', 'true');
            if (overlay) overlay.setAttribute('aria-hidden', 'false');
            if (slideStyle) root.classList.add('imagint-nav-lock');
        }

        function closePanel(silent) {
            if (!toggle) return;
            const wasOpen = nav.classList.contains('is-open');
            nav.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
            if (overlay) overlay.setAttribute('aria-hidden', 'true');
            root.classList.remove('imagint-nav-lock');
            if (wasOpen && !silent) closeAllSubs();
        }

        /* ---------- desktop / mobile mode ---------- */
        function applyMode() {
            const mobile = isMobile();
            const changed = nav.classList.contains('imagint-nav--mobile') !== mobile;
            nav.classList.toggle('imagint-nav--mobile', mobile);
            if (changed) {
                closePanel(true);
                closeAllSubs();
            }
            nav.classList.add('is-ready');
        }

        applyMode();

        if (mq) {
            const onChange = function () {
                if (!nav.isConnected) {
                    if (mq.removeEventListener) mq.removeEventListener('change', onChange);
                    else if (mq.removeListener) mq.removeListener(onChange);
                    return;
                }
                applyMode();
            };
            if (mq.addEventListener) mq.addEventListener('change', onChange);
            else if (mq.addListener) mq.addListener(onChange);
        }

        /* ---------- events ---------- */
        if (toggle) {
            toggle.addEventListener('click', function () {
                if (nav.classList.contains('is-open')) closePanel();
                else openPanel();
            });
        }
        if (overlay) overlay.addEventListener('click', function () { closePanel(); });
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                closePanel();
                if (toggle) toggle.focus();
            });
        }

        nav.addEventListener('click', function (e) {
            const subBtn = e.target.closest('.imagint-nav__sub-toggle');
            if (subBtn && nav.contains(subBtn)) {
                e.preventDefault();
                toggleSub(subBtn.parentNode);
                return;
            }

            const link = e.target.closest('.imagint-nav__list a');
            if (!link || !nav.contains(link)) return;

            const li = link.parentNode;
            const hasSub = li && subMenuOf(li);
            const href = link.getAttribute('href');
            const placeholder = !href || href === '#' || href.indexOf('javascript:') === 0;

            // "#" links on parent items only open / close their sub menu
            if (hasSub && placeholder) {
                e.preventDefault();
                toggleSub(li);
                return;
            }

            // click mode on desktop: first click on a parent link opens it
            if (hasSub && clickMode && !isMobile() && !li.classList.contains('is-open')) {
                e.preventDefault();
                toggleSub(li);
                return;
            }

            // same-page anchor or leaf link inside the mobile panel: close it
            if (isMobile() && !hasSub) closePanel();
            else if (!isMobile() && placeholder) closeAllSubs();
        });

        // Keep sub menus inside the screen (hover / focus on desktop)
        function keepInViewport(li) {
            if (isMobile() || nav.classList.contains('imagint-nav--vertical')) return;
            const sub = subMenuOf(li);
            if (!sub) return;
            li.classList.remove('imagint-nav__flip');
            const rect = sub.getBoundingClientRect();
            const vw = document.documentElement.clientWidth;
            if (rect.right > vw || rect.left < 0) {
                li.classList.add('imagint-nav__flip');
            }
        }

        nav.addEventListener('mouseover', function (e) {
            const li = e.target.closest ? e.target.closest('li.menu-item-has-children') : null;
            if (li && nav.contains(li)) keepInViewport(li);
        });
        nav.addEventListener('focusin', function (e) {
            const li = e.target.closest ? e.target.closest('li.menu-item-has-children') : null;
            if (li && nav.contains(li)) keepInViewport(li);
        });

        // Close on outside click / Escape (document level listeners clean up after themselves)
        function onDocClick(e) {
            if (!nav.isConnected) {
                root.classList.remove('imagint-nav-lock');
                document.removeEventListener('click', onDocClick);
                document.removeEventListener('keydown', onKey);
                return;
            }
            if (nav.contains(e.target)) return;
            closeAllSubs();
            if (isMobile() && !slideStyle) closePanel(true);
        }

        function onKey(e) {
            if (e.key !== 'Escape' || !nav.isConnected) return;

            const openLis = nav.querySelectorAll('li.is-open');
            if (openLis.length) {
                const last = openLis[openLis.length - 1];
                const btn = toggleBtnOf(last);
                setOpen(last, false);
                if (btn && nav.contains(document.activeElement)) btn.focus();
                return;
            }
            if (nav.classList.contains('is-open')) {
                closePanel();
                if (toggle) toggle.focus();
            }
        }

        document.addEventListener('click', onDocClick);
        document.addEventListener('keydown', onKey);
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_nav_menu.default', function ($scope) {
            initNavMenu($scope[0].querySelector('.imagint-nav'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
