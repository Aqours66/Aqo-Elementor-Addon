/* Animated Headline */
(function ($) {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------------- Highlighted Text ---------------- */
    function initHighlight(el) {
        if (!el || el.dataset.ahReady === 'true') return;
        const svg = el.querySelector('.ah-hl-svg');
        const paths = svg ? Array.from(svg.querySelectorAll('.ah-hl-path')) : [];
        if (!svg || !paths.length) return;
        el.dataset.ahReady = 'true';

        // Reduced motion: leave the finished shape on screen
        if (prefersReducedMotion) return;

        const loop = el.dataset.loop !== 'false';
        const hover = el.dataset.hover === 'true';
        const alive = function () { return el.isConnected; };
        const later = function (fn, ms) { return setTimeout(fn, ms); };
        const cssMs = function (name, fallback) {
            const v = parseInt(getComputedStyle(el).getPropertyValue(name), 10);
            return isNaN(v) ? fallback : v;
        };

        // Real on-screen length of each path (the stroke is non-scaling, so
        // dashes are counted in screen pixels, not in viewBox units)
        function measure() {
            const box = svg.getBoundingClientRect();
            const vb = svg.viewBox.baseVal;
            if (!box.width || !box.height || !vb.width || !vb.height) return false;
            const sx = box.width / vb.width;
            const sy = box.height / vb.height;
            paths.forEach(function (p) {
                const total = p.getTotalLength();
                const n = Math.max(24, Math.ceil(total / 8));
                let len = 0;
                let prev = p.getPointAtLength(0);
                for (let i = 1; i <= n; i++) {
                    const pt = p.getPointAtLength(total * i / n);
                    len += Math.hypot((pt.x - prev.x) * sx, (pt.y - prev.y) * sy);
                    prev = pt;
                }
                p.style.setProperty('--len', Math.ceil(len) + 4);
            });
            return true;
        }

        let started = false;
        let timer = null;

        // Fade the shape out, reset it without transitions, then continue
        function erase(next) {
            if (!alive()) return;
            clearTimeout(timer);
            el.classList.add('is-out');
            timer = later(function () {
                if (!alive()) return;
                el.classList.add('ah-hl-reset');
                el.classList.remove('is-drawn', 'is-out');
                void el.offsetWidth;
                el.classList.remove('ah-hl-reset');
                if (next) timer = later(next, 150);
            }, 450);
        }

        function play() {
            if (!alive()) return;
            clearTimeout(timer);
            el.classList.add('is-text-in', 'is-drawn');
            if (!loop) return;
            const dur = cssMs('--ah-hl-dur', 1200);
            const delay = cssMs('--ah-hl-delay', 2000);
            timer = later(function () { erase(play); }, dur + delay);
        }

        function start() {
            if (started) return;
            if (!measure()) return;
            started = true;
            // Hide the shape instantly (no transition), then start drawing
            el.classList.add('ah-hl-ready', 'ah-hl-reset');
            void el.offsetWidth;
            el.classList.remove('ah-hl-reset');
            timer = later(play, cssMs('--ah-hl-start', 100));
        }

        // Start when the headline is on screen
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) {
                    start();
                    if (started) io.disconnect();
                }
            }, { threshold: 0.2 });
            io.observe(el);
        } else {
            start();
        }

        // Replay when the mouse enters the headline
        if (hover) {
            el.addEventListener('mouseenter', function () {
                if (!started) return;
                if (el.classList.contains('is-drawn')) {
                    erase(play);
                } else {
                    play();
                }
            });
        }

        // Keep the measurements right when the size changes (fonts, resize)
        if ('ResizeObserver' in window) {
            let t = null;
            new ResizeObserver(function () {
                if (!alive()) return;
                clearTimeout(t);
                t = setTimeout(measure, 120);
            }).observe(el.querySelector('.ah-hl') || el);
        }
    }

    function initHeadline(el) {
        if (el && el.dataset.type === 'highlight') return initHighlight(el);
        if (!el || el.dataset.ahReady === 'true') return;
        const rotating = el.querySelector('.ah-rotating');
        const wordsBox = el.querySelector('.ah-words');
        if (!rotating || !wordsBox) return;
        el.dataset.ahReady = 'true';

        const type = el.dataset.type;
        const pause = Math.max(300, parseInt(el.dataset.pause, 10) || 2000);
        const loop = el.dataset.loop !== 'false';

        // Only animate while on screen
        let visible = true;
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                visible = entries[0].isIntersecting;
            }).observe(el);
        }

        let timer = null;
        const later = function (fn, ms) { timer = setTimeout(fn, ms); };
        const alive = function () { return el.isConnected; };

        /* ---------------- Typing ---------------- */
        if (type === 'typing') {
            let list = [];
            try { list = JSON.parse(el.dataset.words || '[]'); } catch (e) { list = []; }
            const typed = el.querySelector('.ah-typed');
            if (!typed || list.length < 1 || prefersReducedMotion) return;

            const words = list.map(function (w) { return Array.from(w); }); // emoji-safe
            const typeSpeed = parseInt(el.dataset.typeSpeed, 10) || 80;
            const deleteSpeed = parseInt(el.dataset.deleteSpeed, 10) || 40;
            const last = words.length - 1;
            let wi = 0;
            let ci = 0;
            let phase = 'typing';

            // A single word is typed once and then left alone
            function step() {
                if (!alive()) return;
                if (!visible) return later(step, 300);

                const w = words[wi];
                if (phase === 'typing') {
                    ci++;
                    typed.textContent = w.slice(0, ci).join('');
                    if (ci >= w.length) {
                        if (words.length === 1 || (!loop && wi === last)) return;
                        phase = 'deleting';
                        return later(step, pause);
                    }
                    return later(step, typeSpeed);
                }

                ci--;
                typed.textContent = w.slice(0, ci).join('');
                if (ci <= 0) {
                    wi = (wi + 1) % words.length;
                    phase = 'typing';
                    return later(step, 350);
                }
                later(step, deleteSpeed);
            }

            typed.textContent = '';
            later(step, 400);
            return;
        }

        /* ---------------- Fade / Slide / Flip ---------------- */
        const els = Array.from(wordsBox.querySelectorAll('.ah-word'));
        if (els.length < 2 || prefersReducedMotion) return;

        const speed = parseInt(el.dataset.speed, 10) || 500;
        const isLetters = type === 'letters' || type.indexOf('letters-') === 0;
        const isScramble = type === 'scramble';
        const stagger = isLetters ? (parseInt(el.dataset.stagger, 10) || 30) : 0;
        const last = els.length - 1;
        let longest = 0;

        // Letters / Scramble: split every word into characters (each gets its own delay via --i)
        if (isLetters || isScramble) {
            els.forEach(function (word) {
                const text = word.textContent;
                const chars = Array.from(text);
                longest = Math.max(longest, chars.length);
                word.dataset.len = chars.length;
                word.textContent = '';
                const sr = document.createElement('span');
                sr.className = 'ah-sr';
                sr.textContent = text;
                word.appendChild(sr);
                chars.forEach(function (ch, i) {
                    const span = document.createElement('span');
                    span.className = 'ah-ch';
                    span.setAttribute('aria-hidden', 'true');
                    span.style.setProperty('--i', i);
                    span.dataset.c = ch;
                    span.textContent = ch;
                    word.appendChild(span);
                });
            });
        }
        const extra = stagger * longest;
        let cur = 0;

        // Scramble: random characters settle on the real ones, left to right
        const POOL = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ#%&@$*+?';
        function scramble(word) {
            const chars = Array.from(word.querySelectorAll('.ah-ch'));
            if (!chars.length) return;
            const total = Math.max(speed, 500);
            const startAt = performance.now();
            let lastSwap = 0;
            function frame(now) {
                if (!alive()) return;
                const p = Math.min(1, (now - startAt) / total);
                const swap = now - lastSwap > 45;
                if (swap) lastSwap = now;
                chars.forEach(function (c, i) {
                    const real = c.dataset.c;
                    if (real === ' ' || p >= (i + 1) / chars.length) {
                        if (c.textContent !== real) c.textContent = real;
                    } else if (swap) {
                        c.textContent = POOL.charAt(Math.floor(Math.random() * POOL.length));
                    }
                });
                if (p < 1) requestAnimationFrame(frame);
            }
            requestAnimationFrame(frame);
        }

        function fitWidth(animate) {
            if (!animate) wordsBox.style.transition = 'none';
            wordsBox.style.width = els[cur].offsetWidth + 'px';
            if (!animate) {
                void wordsBox.offsetWidth;
                wordsBox.style.transition = '';
            }
        }

        function show(next) {
            const old = els[cur];
            const incoming = els[next];
            const oldWidth = wordsBox.offsetWidth;
            const newWidth = incoming.offsetWidth; // absolutely positioned: its own width

            wordsBox.style.width = oldWidth + 'px';
            void wordsBox.offsetWidth;

            old.classList.remove('is-active');
            old.classList.add('is-leaving');
            old.setAttribute('aria-hidden', 'true');
            incoming.classList.add('is-active');
            incoming.removeAttribute('aria-hidden');
            wordsBox.style.width = newWidth + 'px';
            if (isScramble) scramble(incoming);

            setTimeout(function () { old.classList.remove('is-leaving'); }, speed + extra + 50);
            cur = next;
        }

        function step() {
            if (!alive()) return;
            if (!visible) return later(step, 300);
            const next = (cur + 1) % els.length;
            show(next);
            if (loop || next < last) later(step, Math.max(pause, speed + extra + 100));
        }

        fitWidth(false);
        later(step, pause);

        // Fonts / layout changes after first paint
        let resizeTimer = null;
        function refit() {
            if (!alive()) return;
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () { fitWidth(false); }, 150);
        }
        window.addEventListener('resize', refit);
        window.addEventListener('load', refit);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(refit);
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_animated_headline.default', function ($scope) {
            initHeadline($scope[0].querySelector('.ah-headline'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
