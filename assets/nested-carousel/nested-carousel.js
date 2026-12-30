/**
 * Nested Carousel: arrows, dots and autoplay on top of native scroll snapping.
 */
(function ($) {
    'use strict';

    function init(root) {
        if (!root || root.imagintCarousel) return;
        root.imagintCarousel = true;

        var track = root.querySelector('.imagint-nc__track');
        var prev = root.querySelector('.imagint-nc__arrow--prev');
        var next = root.querySelector('.imagint-nc__arrow--next');
        var dots = root.querySelector('.imagint-nc__dots');
        var loop = root.getAttribute('data-loop') === '1';
        var interval = parseInt(root.getAttribute('data-autoplay'), 10) || 0;
        var paused = false;

        function slides() {
            return Array.prototype.slice.call(track.children).filter(function (el) {
                return el.classList.contains('e-con') || el.classList.contains('elementor-element');
            });
        }

        // Scroll position that puts slide i at the start.
        function offset(i) {
            var list = slides();
            return list[i] ? list[i].offsetLeft - list[0].offsetLeft : 0;
        }

        // The furthest the track can scroll decides how many stops there are.
        function last() {
            var max = track.scrollWidth - track.clientWidth;
            var list = slides();
            for (var i = 0; i < list.length; i++) {
                if (offset(i) >= max - 2) return i;
            }
            return Math.max(0, list.length - 1);
        }

        function current() {
            var best = 0;
            for (var i = 0; i <= last(); i++) {
                if (Math.abs(offset(i) - track.scrollLeft) < Math.abs(offset(best) - track.scrollLeft)) best = i;
            }
            // With a part slide showing, the last stop stops short of its slide.
            if (track.scrollLeft >= track.scrollWidth - track.clientWidth - 2) best = last();
            return best;
        }

        function go(i) {
            var end = last();
            if (i > end) i = loop ? 0 : end;
            if (i < 0) i = loop ? end : 0;
            track.scrollTo({ left: offset(i), behavior: 'smooth' });
        }

        function paint() {
            var i = current();
            var end = last();
            if (prev) prev.disabled = !loop && i <= 0;
            if (next) next.disabled = !loop && i >= end;
            if (!dots) return;
            var count = end > 0 ? end + 1 : 0;
            while (dots.children.length > count) dots.removeChild(dots.lastChild);
            while (dots.children.length < count) {
                var dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'imagint-nc__dot';
                dot.setAttribute('aria-label', String(dots.children.length + 1));
                dots.appendChild(dot);
            }
            Array.prototype.forEach.call(dots.children, function (d, n) {
                d.classList.toggle('is-active', n === i);
            });
        }

        if (prev) prev.addEventListener('click', function () { go(current() - 1); });
        if (next) next.addEventListener('click', function () { go(current() + 1); });
        if (dots) {
            dots.addEventListener('click', function (e) {
                var n = Array.prototype.indexOf.call(dots.children, e.target);
                if (n > -1) go(n);
            });
        }
        track.addEventListener('scroll', function () {
            window.clearTimeout(track.imagintTimer);
            track.imagintTimer = window.setTimeout(paint, 80);
        });

        // The editor adds slide containers after this runs, and widths change with the screen.
        if (window.MutationObserver) new MutationObserver(paint).observe(track, { childList: true });
        if (window.ResizeObserver) new ResizeObserver(paint).observe(track);
        else window.addEventListener('resize', paint);

        var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (interval && !still) {
            root.addEventListener('mouseenter', function () { paused = true; });
            root.addEventListener('mouseleave', function () { paused = false; });
            root.addEventListener('focusin', function () { paused = true; });
            root.addEventListener('focusout', function () { paused = false; });
            window.setInterval(function () {
                if (paused || document.hidden) return;
                go(current() >= last() ? 0 : current() + 1);
            }, interval);
        }
        paint();
    }

    $(window).on('elementor/frontend/init', function () {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint-nested-carousel.default', function ($scope) {
            init($scope[0].querySelector('.imagint-nc'));
        });
    });
})(jQuery);
