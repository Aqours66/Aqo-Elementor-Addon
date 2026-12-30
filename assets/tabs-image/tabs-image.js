/* Tabs with Image Swap */
(function ($) {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initTabs(wrap) {
        if (!wrap || wrap.dataset.tiReady === 'true') return;

        const nav = wrap.querySelector('.ti-nav');
        const tabs = Array.from(wrap.querySelectorAll('.ti-tab'));
        const imgs = Array.from(wrap.querySelectorAll('.ti-img'));
        const panels = Array.from(wrap.querySelectorAll('.ti-panel'));
        if (!nav || tabs.length < 1) return;
        wrap.dataset.tiReady = 'true';

        const count = tabs.length;
        const hoverMode = wrap.dataset.trigger === 'hover';
        const pauseHover = wrap.dataset.pauseHover === 'true';
        const stopOnClick = wrap.dataset.stopClick === 'true';
        const useHash = wrap.dataset.hash === 'yes';
        const isEdit = !!(window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode());

        let current = Math.min(count - 1, Math.max(0, parseInt(wrap.dataset.active, 10) || 0));
        let autoplay = wrap.dataset.autoplay === 'true' && count > 1 && !isEdit && !prefersReducedMotion;
        // A link such as #pricing opens that tab on load (no animation) and while the page is open
        function indexFromHash() {
            if (!window.location.hash) return -1;
            let id = window.location.hash.slice(1);
            try {
                id = decodeURIComponent(id);
            } catch (e) { /* keep the raw value */ }
            for (let i = 0; i < tabs.length; i++) {
                if (tabs[i].dataset.anchor && tabs[i].dataset.anchor === id) return i;
            }
            return -1;
        }

        function writeHash(index) {
            if (!useHash) return;
            const anchor = tabs[index] && tabs[index].dataset.anchor;
            if (anchor && window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#' + anchor);
            }
        }

        // Show a tab straight away, without the swap animation
        function setInitial(index) {
            wrap.classList.add('ti-no-anim');
            imgs.forEach(function (el, i) { el.classList.toggle('is-active', i === index); el.classList.remove('is-leaving'); });
            panels.forEach(function (el, i) { el.classList.toggle('is-active', i === index); });
            tabs.forEach(function (t, i) {
                const on = i === index;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.setAttribute('tabindex', on ? '0' : '-1');
            });
            current = index;
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () { wrap.classList.remove('ti-no-anim'); });
            });
        }

        const hashStart = indexFromHash();
        if (hashStart > -1 && hashStart !== current) setInitial(hashStart);

        let hovered = false;
        let focused = false;
        let offscreen = false;
        let leaveTimer = null;
        let io = null;

        function speedMs() {
            const v = getComputedStyle(wrap).getPropertyValue('--ti-speed').trim();
            const n = parseFloat(v);
            if (isNaN(n)) return 600;
            return /ms$/.test(v) ? n : n * 1000;
        }

        function updatePaused() {
            const paused = (pauseHover && (hovered || focused)) || offscreen || document.hidden;
            wrap.classList.toggle('ti-paused', paused);
        }

        function centerTab(tab, smooth) {
            if (nav.scrollWidth <= nav.clientWidth + 1) return;
            const left = tab.offsetLeft - (nav.clientWidth - tab.offsetWidth) / 2;
            nav.scrollTo({ left: left, behavior: smooth && !prefersReducedMotion ? 'smooth' : 'auto' });
        }

        function activate(index, opts) {
            opts = opts || {};
            if (index === current || index < 0 || index >= count) return;

            const dir = opts.dir || (index > current ? 1 : -1);
            const prevImg = imgs[current];
            const nextImg = imgs[index];

            // Set the travel direction without animating the incoming image from its old resting place
            if (nextImg) nextImg.style.transition = 'none';
            wrap.style.setProperty('--ti-d', dir);
            if (nextImg) {
                void nextImg.offsetWidth;
                nextImg.style.transition = '';
            }

            imgs.forEach(function (el) { el.classList.remove('is-leaving'); });
            if (prevImg) {
                prevImg.classList.remove('is-active');
                prevImg.classList.add('is-leaving');
                clearTimeout(leaveTimer);
                leaveTimer = setTimeout(function () {
                    imgs.forEach(function (el) { el.classList.remove('is-leaving'); });
                }, speedMs() + 80);
            }
            if (nextImg) nextImg.classList.add('is-active');

            panels.forEach(function (p, i) { p.classList.toggle('is-active', i === index); });

            tabs.forEach(function (t, i) {
                const on = i === index;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.setAttribute('tabindex', on ? '0' : '-1');
            });

            current = index;
            centerTab(tabs[index], true);
            if (opts.focus) tabs[index].focus();
        }

        function userActivate(index, focus) {
            if (stopOnClick && autoplay) stopAutoplay();
            activate(index, { focus: !!focus });
            writeHash(index);
        }

        function stopAutoplay() {
            autoplay = false;
            wrap.classList.remove('ti-playing', 'ti-paused');
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { userActivate(i, false); });

            if (hoverMode) {
                tab.addEventListener('mouseenter', function () {
                    if (window.matchMedia('(hover: hover)').matches) userActivate(i, false);
                });
            }

            tab.addEventListener('keydown', function (e) {
                let target = null;
                switch (e.key) {
                    case 'ArrowDown':
                    case 'ArrowRight':
                        target = (i + 1) % count;
                        break;
                    case 'ArrowUp':
                    case 'ArrowLeft':
                        target = (i - 1 + count) % count;
                        break;
                    case 'Home':
                        target = 0;
                        break;
                    case 'End':
                        target = count - 1;
                        break;
                    default:
                        return;
                }
                e.preventDefault();
                userActivate(target, true);
            });
        });

        // Autoplay: the CSS progress animation is the timer, its end moves to the next tab
        if (autoplay) {
            wrap.classList.add('ti-playing');

            wrap.addEventListener('animationend', function (e) {
                if (!autoplay) return;
                if (!e.target.classList || !e.target.classList.contains('ti-progress')) return;
                if (String(e.animationName).indexOf('ti-fill') !== 0) return;
                activate((current + 1) % count, { dir: 1 });
            });

            if (pauseHover) {
                wrap.addEventListener('mouseenter', function () { hovered = true; updatePaused(); });
                wrap.addEventListener('mouseleave', function () { hovered = false; updatePaused(); });
                wrap.addEventListener('focusin', function () { focused = true; updatePaused(); });
                wrap.addEventListener('focusout', function (e) {
                    if (!wrap.contains(e.relatedTarget)) { focused = false; updatePaused(); }
                });
            }

            // Only run while the widget is on screen
            if ('IntersectionObserver' in window) {
                offscreen = true;
                io = new IntersectionObserver(function (entries) {
                    if (!wrap.isConnected) { io.disconnect(); return; }
                    offscreen = !entries[0].isIntersecting;
                    updatePaused();
                }, { threshold: 0.25 });
                io.observe(wrap);
            }

            const onVisibility = function () {
                if (!wrap.isConnected) {
                    document.removeEventListener('visibilitychange', onVisibility);
                    return;
                }
                updatePaused();
            };
            document.addEventListener('visibilitychange', onVisibility);
            updatePaused();
        }

        // A link to #anchor while the page is open switches to that tab
        window.addEventListener('hashchange', function () {
            if (!wrap.isConnected) return;
            const i = indexFromHash();
            if (i > -1) {
                if (stopOnClick && autoplay) stopAutoplay();
                activate(i, {});
            }
        });

        // Make sure the initial state matches the chosen tab (also centres it in a scroll strip)
        window.addEventListener('load', function () {
            if (wrap.isConnected) centerTab(tabs[current], false);
        });
        centerTab(tabs[current], false);
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_tabs_image.default', function ($scope) {
            initTabs($scope[0].querySelector('.ti-wrap'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
