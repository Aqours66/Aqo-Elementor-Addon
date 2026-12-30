/* Off-Canvas: side panel opened by a button, a #panel-id link, a CSS selector or the JS API.
   Touch screens: swipe the panel back toward the side it came from to close it (optional, on by default).
   Public API: ImagintOffCanvas.open(id), .close(id), .toggle(id), .closeAll().
   Events on document: "imagint-oc:open" and "imagint-oc:close" (detail.id). */
(function ($) {
    'use strict';

    var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';
    var instances = {};   // panel id -> instance
    var stack = [];       // open panels, the last one is on top
    var locks = 0;
    var globalReady = false;

    // Swipe to close.
    var SWIPE_SLOP = 8;          // px the finger must move before we decide which way it is going
    var SWIPE_DISTANCE = 0.3;    // share of the panel the finger must drag it to close on release
    var SWIPE_FLICK = 0.45;      // px per ms: a quick flick closes from a short drag
    var SWIPE_FLICK_MIN = 40;    // px: the shortest drag a flick may close from
    var SWIPE_NO = '[data-imagint-no-swipe],input[type="range"]';
    var SWIPE_CAROUSELS = '.swiper,.swiper-container,.slick-slider,.owl-carousel,.splide,.flickity-enabled';

    function isTouchDevice() {
        return 'ontouchstart' in window || (window.navigator && window.navigator.maxTouchPoints > 0);
    }

    function lockScroll(on) {
        locks = Math.max(0, locks + (on ? 1 : -1));
        document.documentElement.classList.toggle('imagint-oc-lock', locks > 0);
    }

    function fire(name, id) {
        try {
            document.dispatchEvent(new CustomEvent(name, { detail: { id: id } }));
        } catch (e) { /* old browsers */ }
    }

    // Links in the panel that lead to the page being viewed get .is-current, for styling.
    function markCurrent(panel) {
        var clean = function (path) { return path.replace(/\/+$/, '') || '/'; };
        Array.prototype.forEach.call(panel.querySelectorAll('a[href]'), function (a) {
            var href = a.getAttribute('href') || '';
            if (href === '' || href.charAt(0) === '#') return;
            if (a.protocol !== window.location.protocol || a.host !== window.location.host) return;
            if (clean(a.pathname) !== clean(window.location.pathname) || a.search !== window.location.search) return;
            a.classList.add('is-current');
            a.setAttribute('aria-current', 'page');
        });
    }

    /* ---------- one panel ---------- */
    function createInstance(root) {
        var id = root.getAttribute('data-panel-id');
        var widgetId = root.getAttribute('data-widget-id') || '';
        var trigger = root.querySelector('.imagint-oc__trigger');
        var overlay = root.querySelector('.imagint-oc__overlay');
        var panel = root.querySelector('.imagint-oc__panel');
        var closeBtn = root.querySelector('.imagint-oc__close');
        if (!id || !panel) return null;

        var inst = {
            id: id,
            root: root,
            selector: (root.getAttribute('data-selector') || '').trim(),
            closeSelector: (root.getAttribute('data-close-selector') || '').trim(),
            escClose: root.getAttribute('data-esc') === 'yes',
            overlayClose: root.getAttribute('data-overlay-close') === 'yes',
            linkClose: root.getAttribute('data-link-close') === 'yes',
            lock: root.getAttribute('data-lock') === 'yes',
            swipe: root.getAttribute('data-swipe') === 'yes',
            isOpen: false,
            host: null,
            box: null,
            lastFocus: null,
            opener: null
        };

        // A copy left behind when the editor re-rendered this widget.
        Array.prototype.slice.call(document.querySelectorAll('[data-imagint-oc-portal="' + widgetId + '"]')).forEach(function (old) {
            if (old.parentNode) old.parentNode.removeChild(old);
        });

        /* The panel moves to <body>: position:fixed breaks inside any parent that has a
           transform / filter / backdrop-filter (sticky headers, floating widgets...).
           The wrappers copy the classes Elementor styles hang on, so the style controls still apply. */
        var doc = root.closest('.elementor[data-elementor-id]');
        var docId = doc ? doc.getAttribute('data-elementor-id') : '';
        var wrap = root.closest('.elementor-element');
        var wid = wrap ? wrap.getAttribute('data-id') : widgetId;

        inst.host = document.createElement('div');
        inst.host.className = 'elementor' + (docId ? ' elementor-' + docId : '');
        inst.host.setAttribute('data-imagint-oc-portal', widgetId);

        var el = document.createElement('div');
        el.className = 'elementor-element' + (wid ? ' elementor-element-' + wid : '');
        inst.host.appendChild(el);

        inst.box = document.createElement('div');
        inst.box.className = root.className + ' is-portal';
        el.appendChild(inst.box);

        if (overlay) inst.box.appendChild(overlay);
        inst.box.appendChild(panel);
        document.body.appendChild(inst.host);

        function setState(open) {
            inst.isOpen = open;
            root.classList.toggle('is-open', open);
            inst.box.classList.toggle('is-open', open);
            if (trigger) trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        inst.open = function (opener, silent) {
            if (inst.isOpen) return;
            inst.opener = opener || trigger || null;
            inst.lastFocus = document.activeElement;
            if (inst.resetSwipe) inst.resetSwipe();
            setState(true);
            if (inst.lock && !silent) {
                lockScroll(true);
                inst.locked = true;
            }
            stack.push(inst);
            if (!silent) {
                setTimeout(function () {
                    // Focus the panel itself so a screen reader starts reading at the top.
                    panel.focus({ preventScroll: true });
                }, 40);
            }
            fire('imagint-oc:open', id);
        };

        inst.close = function (restoreFocus) {
            if (!inst.isOpen) return;
            setState(false);
            if (inst.locked) {
                lockScroll(false);
                inst.locked = false;
            }
            var i = stack.indexOf(inst);
            if (i > -1) stack.splice(i, 1);
            if (restoreFocus !== false) {
                var back = inst.opener && document.contains(inst.opener) ? inst.opener : inst.lastFocus;
                if (back && back.focus) back.focus({ preventScroll: true });
            }
            fire('imagint-oc:close', id);
        };

        inst.toggle = function (opener) {
            if (inst.isOpen) { inst.close(); } else { inst.open(opener); }
        };

        inst.destroy = function () {
            if (inst.locked) {
                lockScroll(false);
                inst.locked = false;
            }
            var i = stack.indexOf(inst);
            if (i > -1) stack.splice(i, 1);
            if (inst.host && inst.host.parentNode) inst.host.parentNode.removeChild(inst.host);
            if (instances[id] === inst) delete instances[id];
        };

        inst.panel = panel;
        markCurrent(panel);

        if (trigger) {
            trigger.addEventListener('click', function () { inst.toggle(trigger); });
        }
        if (closeBtn) closeBtn.addEventListener('click', function () { inst.close(); });
        if (overlay) {
            overlay.addEventListener('click', function () {
                if (inst.overlayClose) inst.close();
            });
        }

        // Optional: the person's own widget inside the panel acts as a close button.
        panel.addEventListener('click', function (e) {
            if (!e.target.closest) return;
            var hit = e.target.closest('a[href="#imagint-oc-close"]');   // the Close Off-Canvas dynamic tag
            if (!hit && inst.closeSelector) {
                try { hit = e.target.closest(inst.closeSelector); } catch (err) { hit = null; }
            }
            if (hit && panel.contains(hit)) {
                e.preventDefault();
                inst.close();
            }
        });

        // Links inside the panel (menu links, links in the template) close it.
        panel.addEventListener('click', function (e) {
            if (!inst.linkClose || e.defaultPrevented) return;
            var a = e.target.closest ? e.target.closest('a[href]') : null;
            if (!a) return;
            var href = a.getAttribute('href') || '';
            if (href === '' || href === '#' || href.indexOf('javascript:') === 0) return;
            inst.close(false);
        });

        if (inst.swipe && isTouchDevice()) setupSwipe(inst, root, panel, overlay);

        if (instances[id] && instances[id] !== inst) instances[id].destroy();
        instances[id] = inst;

        return inst;
    }

    /* ---------- swipe to close ----------
       The panel follows the finger toward the side it slid in from; letting go far enough (or with a
       quick flick) closes it, otherwise it springs back. Anything that should keep its own swipe is left
       alone: content that can still scroll that way, carousels, range sliders, [data-imagint-no-swipe]. */
    function setupSwipe(inst, root, panel, overlay) {
        var pos = (/imagint-oc--pos-(left|right|top|bottom)/.exec(root.className) || [])[1] || 'right';
        var horizontal = pos === 'left' || pos === 'right';
        var sign = (pos === 'left' || pos === 'top') ? -1 : 1;   // direction of the closing swipe
        var skip = horizontal ? SWIPE_NO + ',' + SWIPE_CAROUSELS : SWIPE_NO;
        var g = null;            // the swipe being followed
        var fadeTimer = 0;

        function along(t) { return horizontal ? t.clientX : t.clientY; }
        function across(t) { return horizontal ? t.clientY : t.clientX; }

        // True when something under the finger can still scroll the way the finger is going.
        function contentCanScroll(el) {
            for (var n = el; n && n !== panel.parentNode; n = n.parentNode) {
                if (n.nodeType !== 1) continue;
                var cs = window.getComputedStyle(n);
                var overflow = horizontal ? cs.overflowX : cs.overflowY;
                if (overflow !== 'auto' && overflow !== 'scroll') continue;
                var size = horizontal ? n.clientWidth : n.clientHeight;
                var total = horizontal ? n.scrollWidth : n.scrollHeight;
                if (total <= size + 1) continue;
                var at = horizontal ? n.scrollLeft : n.scrollTop;
                var from = horizontal && cs.direction === 'rtl' ? total - size + at : at;   // distance from the start edge
                // The finger moving left / up pulls content from the far side; right / down from the start side.
                if (sign < 0 ? from < total - size - 1 : from > 0) return true;
            }
            return false;
        }

        function speedMs() {
            var d = (window.getComputedStyle(panel).transitionDuration || '').split(',')[0].trim();
            var ms = /ms$/.test(d) ? parseFloat(d) : parseFloat(d) * 1000;
            return isFinite(ms) ? ms : 350;
        }

        function clearInline() {
            clearTimeout(fadeTimer);
            panel.style.removeProperty('transition');
            panel.style.removeProperty('transform');
            if (overlay) {
                overlay.style.removeProperty('transition');
                overlay.style.removeProperty('opacity');
            }
        }

        function release(close) {
            var fade = root.classList.contains('imagint-oc--anim-fade');
            panel.style.removeProperty('transition');
            if (overlay) {
                overlay.style.removeProperty('transition');
                overlay.style.removeProperty('opacity');
            }
            if (close && fade) {
                // A fading panel has no way out to slide to: leave it where the finger put it while it fades.
                fadeTimer = setTimeout(function () { panel.style.removeProperty('transform'); }, speedMs() + 60);
            } else {
                panel.style.removeProperty('transform');
            }
            if (close) inst.close();
        }

        function finish(cancelled) {
            var s = g;
            g = null;
            if (!s || !s.drag) return;
            var size = (horizontal ? panel.offsetWidth : panel.offsetHeight) || 1;
            var a = s.samples[0];
            var b = s.samples[s.samples.length - 1];
            var speed = b.t > a.t ? ((b.p - a.p) * sign) / (b.t - a.t) : 0;
            var close = !cancelled && inst.isOpen && (s.travel >= size * SWIPE_DISTANCE || (speed >= SWIPE_FLICK && s.travel >= SWIPE_FLICK_MIN));
            release(close);
        }

        panel.addEventListener('touchstart', function (e) {
            g = null;
            if (!inst.isOpen || e.touches.length !== 1) return;
            var t = e.touches[0];
            if (e.target && e.target.closest && e.target.closest(skip)) return;
            g = { x: t.clientX, y: t.clientY, target: e.target, drag: false, origin: 0, travel: 0, samples: [] };
        }, { passive: true });

        panel.addEventListener('touchmove', function (e) {
            if (!g) return;
            if (e.touches.length !== 1) {
                finish(true);
                return;
            }
            var t = e.touches[0];

            if (!g.drag) {
                var moved = along(t) - (horizontal ? g.x : g.y);
                var sideways = across(t) - (horizontal ? g.y : g.x);
                if (Math.abs(moved) < SWIPE_SLOP && Math.abs(sideways) < SWIPE_SLOP) return;   // still deciding
                // Wrong way, mostly sideways, or the page already took the gesture: leave it to the page.
                if (moved * sign <= 0 || Math.abs(sideways) > Math.abs(moved) || !e.cancelable || contentCanScroll(g.target)) {
                    g = null;
                    return;
                }
                g.drag = true;
                g.origin = along(t);
                clearTimeout(fadeTimer);
                panel.style.setProperty('transition', 'none');
                if (overlay) overlay.style.setProperty('transition', 'none');
            }

            e.preventDefault();

            var d = along(t) - g.origin;
            var size = (horizontal ? panel.offsetWidth : panel.offsetHeight) || 1;
            var now = Date.now();
            g.travel = d * sign > 0 ? Math.abs(d) : 0;   // it never gets pulled out further than it already is
            g.samples.push({ p: d, t: now });
            while (g.samples.length > 2 && now - g.samples[0].t > 100) g.samples.shift();

            panel.style.setProperty('transform', (horizontal ? 'translateX(' : 'translateY(') + (g.travel * sign) + 'px)', 'important');
            if (overlay) overlay.style.setProperty('opacity', String(1 - Math.min(1, g.travel / size)));
        }, { passive: false });

        panel.addEventListener('touchend', function () { finish(false); }, { passive: true });
        panel.addEventListener('touchcancel', function () { finish(true); }, { passive: true });

        inst.resetSwipe = function () {
            g = null;
            clearInline();
        };
    }

    /* ---------- document-level: #id links, selectors, Esc, focus trap ---------- */
    function setupGlobal() {
        if (globalReady) return;
        globalReady = true;

        document.addEventListener('click', function (e) {
            var target = e.target;
            if (!target || !target.closest) return;

            // A link such as <a href="#main-menu"> opens the panel with that ID.
            var a = target.closest('a[href^="#"]');
            if (a) {
                var hash = (a.getAttribute('href') || '').slice(1);
                if (hash && instances[hash]) {
                    e.preventDefault();
                    instances[hash].toggle(a);
                    return;
                }
            }

            // Optional CSS selector set in the widget.
            for (var key in instances) {
                if (!Object.prototype.hasOwnProperty.call(instances, key)) continue;
                var inst = instances[key];
                if (!inst.selector) continue;
                var hit = null;
                try { hit = target.closest(inst.selector); } catch (err) { hit = null; }
                if (hit && !inst.host.contains(hit)) {
                    e.preventDefault();
                    inst.toggle(hit);
                    return;
                }
            }
        });

        document.addEventListener('keydown', function (e) {
            var top = stack.length ? stack[stack.length - 1] : null;
            if (!top) return;

            if (e.key === 'Escape') {
                if (top.escClose) {
                    e.preventDefault();
                    top.close();
                }
                return;
            }

            if (e.key === 'Tab') {
                var items = Array.prototype.slice.call(top.panel.querySelectorAll(FOCUSABLE)).filter(function (n) {
                    return n.offsetParent !== null;
                });
                if (!items.length) {
                    e.preventDefault();
                    top.panel.focus();
                    return;
                }
                var first = items[0];
                var last = items[items.length - 1];
                var active = document.activeElement;
                if (e.shiftKey && (active === first || active === top.panel)) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && active === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });
    }

    function initOffCanvas(root) {
        if (!root || root.dataset.imagintOcReady === 'true') return;
        root.dataset.imagintOcReady = 'true';

        var inst = createInstance(root);
        if (!inst) return;

        setupGlobal();

        // Editor helper: show the panel while styling it (no scroll lock, no focus jump).
        if (root.getAttribute('data-editor-open') === 'yes') {
            inst.open(null, true);
        }
    }

    /* ---------- public API ---------- */
    window.ImagintOffCanvas = {
        open: function (id) { if (instances[id]) instances[id].open(); },
        close: function (id) { if (instances[id]) instances[id].close(); },
        toggle: function (id) { if (instances[id]) instances[id].toggle(); },
        closeAll: function () {
            stack.slice().forEach(function (inst) { inst.close(false); });
        }
    };

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_off_canvas.default', function ($scope) {
            initOffCanvas($scope[0].querySelector('.imagint-oc'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
