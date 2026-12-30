/* Animated Counter */
(function ($) {
    'use strict';

    const easings = {
        linear: function (t) { return t; },
        easeOutQuad: function (t) { return 1 - (1 - t) * (1 - t); },
        easeOutCubic: function (t) { return 1 - Math.pow(1 - t, 3); },
        easeOutExpo: function (t) { return t >= 1 ? 1 : 1 - Math.pow(2, -10 * t); },
        easeInOut: function (t) { return t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2; }
    };

    function reducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function formatNumber(value, decimals, sep, dec) {
        const negative = value < 0;
        const parts = Math.abs(value).toFixed(decimals).split('.');
        let whole = parts[0];
        if (sep) {
            whole = whole.replace(/\B(?=(\d{3})+(?!\d))/g, sep);
        }
        const out = parts.length > 1 ? whole + dec + parts[1] : whole;
        return negative && Number(Math.abs(value).toFixed(decimals)) !== 0 ? '-' + out : out;
    }

    function initCounter(wrapper) {
        if (!wrapper || wrapper.dataset.acReady === 'true') return;

        const valueEl = wrapper.querySelector('.ac-value');
        if (!valueEl) return;
        wrapper.dataset.acReady = 'true';

        const d = wrapper.dataset;
        const start = parseFloat(d.start) || 0;
        const end = parseFloat(d.end) || 0;
        const decimals = parseInt(d.decimals, 10) || 0;
        const sep = d.sep || '';
        const dec = d.dec || '.';
        const divisor = parseFloat(d.divisor) || 1;
        const unit = d.unit || '';
        const duration = parseInt(d.duration, 10) || 0;
        const delay = parseInt(d.delay, 10) || 0;
        const ease = easings[d.easing] || easings.easeOutExpo;
        const threshold = Math.max(0, Math.min(1, parseFloat(d.threshold)));
        const once = d.once !== 'false';
        const progressTarget = parseFloat(d.progress) || 0;

        let rafId = 0;
        let delayTimer = 0;
        let observer = null;

        function render(value) {
            valueEl.textContent = formatNumber(value / divisor, decimals, sep, dec) + unit;
        }

        function setProgress(p) {
            wrapper.style.setProperty('--ac-p', p);
            wrapper.classList.toggle('ac-p-zero', p < 0.002);
        }

        function showFinal() {
            render(end);
            setProgress(progressTarget);
        }

        function showStart() {
            render(start);
            setProgress(0);
        }

        function stop() {
            cancelAnimationFrame(rafId);
            clearTimeout(delayTimer);
        }

        function play() {
            stop();

            if (reducedMotion() || duration === 0) {
                showFinal();
                return;
            }

            showStart();

            delayTimer = setTimeout(function () {
                const t0 = performance.now();

                function frame(now) {
                    if (!wrapper.isConnected) return;
                    const t = Math.min((now - t0) / duration, 1);
                    const e = ease(t);
                    render(start + (end - start) * e);
                    setProgress(progressTarget * e);
                    if (t < 1) {
                        rafId = requestAnimationFrame(frame);
                    } else {
                        showFinal();
                    }
                }

                rafId = requestAnimationFrame(frame);
            }, delay);
        }

        // Respect "reduce motion": no counting, just the final value.
        if (reducedMotion()) {
            showFinal();
            return;
        }

        // Start from the beginning state until the counter is on screen.
        showStart();

        if (!('IntersectionObserver' in window)) {
            play();
            return;
        }

        observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!wrapper.isConnected) {
                    observer.disconnect();
                    stop();
                    return;
                }
                if (entry.isIntersecting) {
                    play();
                    if (once) observer.disconnect();
                } else if (!once) {
                    stop();
                    showStart();
                }
            });
        }, { threshold: threshold });

        observer.observe(wrapper);
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_animated_counter.default', function ($scope) {
            initCounter($scope[0].querySelector('.ac-wrapper'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
