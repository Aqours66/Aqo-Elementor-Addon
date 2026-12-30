/* Testimonial Carousel: arrows, dots, autoplay and mouse dragging on top of CSS scroll-snap */
(function (root) {
    'use strict';

    /**
     * Slide index where each "page" of the carousel starts.
     * 5 slides, 2 per view  ->  [0, 2, 3]  (the last page is pulled back so it stays full).
     */
    function pageStarts(total, perView) {
        total = Math.max(0, total | 0);
        perView = Math.max(1, perView | 0);
        if (total <= perView) return [0];
        var maxStart = total - perView;
        var starts = [];
        for (var i = 0; i < total; i += perView) {
            starts.push(Math.min(i, maxStart));
        }
        return starts.filter(function (v, idx) { return starts.indexOf(v) === idx; });
    }

    /**
     * Where an arrow takes the carousel.
     * dir is +1 (next) or -1 (previous). Returns the new first-visible slide index.
     */
    function nextStart(current, total, perView, dir, loop) {
        var maxStart = Math.max(0, total - Math.max(1, perView));
        if (dir > 0) {
            if (current >= maxStart) return loop ? 0 : maxStart;
            return Math.min(current + perView, maxStart);
        }
        if (current <= 0) return loop ? maxStart : 0;
        return Math.max(current - perView, 0);
    }

    /** Index in `starts` that is closest to the slide index `current`. */
    function activePage(starts, current) {
        var best = 0;
        var bestDist = Infinity;
        for (var i = 0; i < starts.length; i++) {
            var d = Math.abs(starts[i] - current);
            if (d < bestDist) { bestDist = d; best = i; }
        }
        return best;
    }

    function init(wrap) {
        if (!wrap || wrap.dataset.itcReady === 'true') return;
        var track = wrap.querySelector('.itc-track');
        var slides = wrap.querySelectorAll('.itc-slide');
        if (!track || !slides.length) return;
        wrap.dataset.itcReady = 'true';

        var prev = wrap.querySelector('.itc-prev');
        var next = wrap.querySelector('.itc-next');
        var dotsBox = wrap.querySelector('.itc-dots');
        var total = slides.length;
        var loop = wrap.dataset.loop !== 'false';
        var autoplay = wrap.dataset.autoplay === 'true';
        var delay = parseInt(wrap.dataset.speed, 10) || 5000;
        var pauseHover = wrap.dataset.pause !== 'false';
        var reduce = root.matchMedia && root.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce) autoplay = false;

        var timer = null;
        var stopped = false;
        var starts = [0];
        var dots = [];
        var raf = 0;

        function perView() {
            var v = parseInt(root.getComputedStyle(wrap).getPropertyValue('--itc-spv'), 10);
            return v > 0 ? v : 1;
        }

        function stride() {
            return slides.length > 1 ? Math.abs(slides[1].offsetLeft - slides[0].offsetLeft) : slides[0].offsetWidth;
        }

        function sign() {
            return root.getComputedStyle(track).direction === 'rtl' ? -1 : 1;
        }

        function currentIndex() {
            var s = stride();
            return s ? Math.round(Math.abs(track.scrollLeft) / s) : 0;
        }

        function goTo(index, instant) {
            var s = stride();
            track.scrollTo({ left: sign() * index * s, behavior: (instant || reduce) ? 'auto' : 'smooth' });
        }

        function buildDots() {
            if (!dotsBox) return;
            dotsBox.innerHTML = '';
            dots = [];
            if (starts.length < 2) return;
            starts.forEach(function (start, i) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'itc-dot';
                b.setAttribute('aria-label', (i + 1) + ' / ' + starts.length);
                b.addEventListener('click', function () {
                    userStop();
                    goTo(start);
                });
                dotsBox.appendChild(b);
                dots.push(b);
            });
        }

        function update() {
            raf = 0;
            var cur = currentIndex();
            var pv = perView();
            var maxStart = Math.max(0, total - pv);
            var page = activePage(starts, cur);
            dots.forEach(function (d, i) {
                var on = i === page;
                d.classList.toggle('is-active', on);
                if (on) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current');
            });
            if (!loop) {
                if (prev) prev.disabled = cur <= 0;
                if (next) next.disabled = cur >= maxStart;
            }
        }

        function schedule() {
            if (!raf) raf = root.requestAnimationFrame(update);
        }

        function layout() {
            starts = pageStarts(total, perView());
            wrap.classList.toggle('is-static', starts.length < 2);
            buildDots();
            update();
        }

        function step(dir) {
            goTo(nextStart(currentIndex(), total, perView(), dir, loop));
        }

        function userStop() {
            stopped = true;
            clearTimer();
        }

        function clearTimer() {
            if (timer) { root.clearInterval(timer); timer = null; }
        }

        function startTimer() {
            if (!autoplay || stopped || timer || starts.length < 2) return;
            timer = root.setInterval(function () {
                var pv = perView();
                var cur = currentIndex();
                // Without looping, autoplay ends on the last page.
                if (!loop && cur >= Math.max(0, total - pv)) { clearTimer(); return; }
                goTo(nextStart(cur, total, pv, 1, true));
            }, delay);
        }

        if (prev) prev.addEventListener('click', function () { userStop(); step(-1); });
        if (next) next.addEventListener('click', function () { userStop(); step(1); });

        track.addEventListener('scroll', schedule, { passive: true });
        track.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') { userStop(); step(sign()); e.preventDefault(); }
            else if (e.key === 'ArrowLeft') { userStop(); step(-sign()); e.preventDefault(); }
        });

        // Mouse dragging (touch already scrolls natively).
        var drag = null;
        track.addEventListener('pointerdown', function (e) {
            if (e.pointerType !== 'mouse' || e.button !== 0) return;
            drag = { x: e.clientX, left: track.scrollLeft, moved: false };
        });
        track.addEventListener('pointermove', function (e) {
            if (!drag) return;
            var dx = e.clientX - drag.x;
            if (!drag.moved && Math.abs(dx) < 5) return;
            if (!drag.moved) {
                drag.moved = true;
                userStop();
                track.classList.add('is-dragging');
                try { track.setPointerCapture(e.pointerId); } catch (err) { /* ignore */ }
            }
            track.scrollLeft = drag.left - dx;
        });
        function endDrag() {
            if (!drag) return;
            var moved = drag.moved;
            drag = null;
            if (moved) {
                track.classList.remove('is-dragging');
                goTo(currentIndex());
            }
        }
        track.addEventListener('pointerup', endDrag);
        track.addEventListener('pointercancel', endDrag);

        if (pauseHover) {
            wrap.addEventListener('mouseenter', clearTimer);
            wrap.addEventListener('mouseleave', startTimer);
        }
        wrap.addEventListener('focusin', clearTimer);
        wrap.addEventListener('focusout', startTimer);
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) clearTimer(); else startTimer();
        });

        if (root.ResizeObserver) {
            new root.ResizeObserver(layout).observe(wrap);
        } else {
            root.addEventListener('resize', layout);
        }

        layout();
        startTimer();
    }

    function boot() {
        Array.prototype.forEach.call(document.querySelectorAll('.itc-wrap'), init);
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { pageStarts: pageStarts, nextStart: nextStart, activePage: activePage };
    }

    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
        root.addEventListener('elementor/frontend/init', function () {
            if (root.elementorFrontend && root.elementorFrontend.hooks) {
                root.elementorFrontend.hooks.addAction('frontend/element_ready/imagint_testimonial_carousel.default', function ($scope) {
                    var el = $scope && $scope[0] ? $scope[0].querySelector('.itc-wrap') : null;
                    if (el) {
                        el.removeAttribute('data-itc-ready');
                        init(el);
                    }
                });
            }
        });
    }
})(typeof window !== 'undefined' ? window : globalThis);
