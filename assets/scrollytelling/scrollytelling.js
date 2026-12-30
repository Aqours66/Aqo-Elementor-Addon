/* Scrollytelling / Sticky Split */
(function ($) {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function init(wrap) {
        if (!wrap || wrap.dataset.stReady === 'true') return;

        const layers = Array.from(wrap.querySelectorAll('.st-layer'));
        const steps = Array.from(wrap.querySelectorAll('.st-step'));
        if (!steps.length) return;
        wrap.dataset.stReady = 'true';

        const dots = Array.from(wrap.querySelectorAll('.st-dot'));
        const counter = wrap.querySelector('.st-counter-current');
        const progressType = wrap.dataset.progress || 'none';
        const trigger = Math.min(90, Math.max(10, parseFloat(wrap.dataset.trigger) || 50));

        let current = 0;
        function speedMs() {
            const v = getComputedStyle(wrap).getPropertyValue('--st-speed').trim();
            const n = parseFloat(v);
            if (isNaN(n)) return 600;
            return /ms$/.test(v) ? n : n * 1000;
        }

        function playVideo(layer, play) {
            const video = layer && layer.querySelector('video');
            if (!video) return;
            if (play) {
                video.muted = true;
                const p = video.play();
                if (p && typeof p.catch === 'function') p.catch(function () {});
            } else {
                video.pause();
            }
        }

        function setActive(index) {
            if (index === current || index < 0 || index >= steps.length) return;

            const dir = index > current ? 1 : -1;
            wrap.style.setProperty('--st-d', dir);

            const prevLayer = layers[current];
            const nextLayer = layers[index];

            if (prevLayer) {
                prevLayer.classList.add('is-leaving');
                prevLayer.classList.remove('is-active');
                prevLayer.setAttribute('aria-hidden', 'true');
                playVideo(prevLayer, false);
                setTimeout(function () {
                    prevLayer.classList.remove('is-leaving');
                }, prefersReducedMotion ? 0 : speedMs() + 50);
            }
            if (nextLayer) {
                nextLayer.classList.remove('is-leaving');
                nextLayer.classList.add('is-active');
                nextLayer.removeAttribute('aria-hidden');
                playVideo(nextLayer, true);
            }

            steps[current].classList.remove('is-active');
            steps[index].classList.add('is-active');

            dots.forEach(function (d, i) {
                d.classList.toggle('is-active', i === index);
                if (i === index) d.setAttribute('aria-current', 'step');
                else d.removeAttribute('aria-current');
            });
            if (counter) counter.textContent = pad(index + 1);

            current = index;
        }

        const stage = wrap.querySelector('.st-stage');
        let nearViewport = true;
        let raf = 0;

        /*
         * The "reading line": the screen height where a step becomes active.
         * - Side by side: measured from the top offset (sticky header) down.
         * - Media pinned on top (phones): measured in the space BELOW the stuck media,
         *   so the step you are reading is the one that switches the picture.
         */
        function readingLine() {
            const vh = window.innerHeight || document.documentElement.clientHeight;
            const cs = getComputedStyle(wrap);
            let areaTop = parseFloat(cs.getPropertyValue('--st-offset')) || 0;

            if (stage && cs.flexDirection.indexOf('column') === 0 && getComputedStyle(stage).display !== 'none') {
                const bottom = stage.getBoundingClientRect().bottom;
                areaTop = Math.max(areaTop, Math.min(bottom, vh * 0.7));
            }
            return areaTop + (vh - areaTop) * (trigger / 100);
        }

        function update() {
            raf = 0;
            if (!wrap.isConnected) {
                teardown();
                return;
            }

            const line = readingLine();

            // The last step whose top has passed the line is the active one
            let idx = 0;
            for (let i = 0; i < steps.length; i++) {
                if (steps[i].getBoundingClientRect().top <= line) idx = i;
                else break;
            }
            setActive(idx);

            if (progressType === 'bar') {
                const rect = wrap.getBoundingClientRect();
                const p = Math.min(1, Math.max(0, (line - rect.top) / Math.max(1, rect.height)));
                wrap.style.setProperty('--st-progress', p.toFixed(4));
            }
        }

        function schedule() {
            if (!raf) raf = requestAnimationFrame(update);
        }

        function listen(on) {
            if (on) {
                window.addEventListener('scroll', schedule, { passive: true });
                window.addEventListener('resize', schedule);
                window.addEventListener('orientationchange', schedule);
            } else {
                window.removeEventListener('scroll', schedule);
                window.removeEventListener('resize', schedule);
                window.removeEventListener('orientationchange', schedule);
            }
        }

        let vis = null;
        let ro = null;

        function teardown() {
            listen(false);
            if (vis) vis.disconnect();
            if (ro) ro.disconnect();
        }

        // Only listen to scroll while the section is near the screen
        vis = new IntersectionObserver(function (entries) {
            if (!wrap.isConnected) {
                teardown();
                return;
            }
            nearViewport = entries[0].isIntersecting;
            listen(nearViewport);
            if (nearViewport) schedule();
        }, { rootMargin: '300px 0px 300px 0px' });
        vis.observe(wrap);

        // Re-measure when the layout changes (device switch in the editor, images loading, fonts)
        if (window.ResizeObserver) {
            ro = new ResizeObserver(function () { if (nearViewport) schedule(); });
            ro.observe(wrap);
        }
        window.addEventListener('load', schedule, { once: true });

        /* Dots: scroll so the chosen step sits on the reading line */
        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                const i = parseInt(dot.dataset.index, 10) || 0;
                const rect = steps[i].getBoundingClientRect();
                const y = window.pageYOffset + rect.top + rect.height / 2 - readingLine();
                window.scrollTo({ top: Math.max(0, y), behavior: prefersReducedMotion ? 'auto' : 'smooth' });
            });
        });

        // Video on the first layer
        playVideo(layers[0], true);

        // Turn on transitions only after the first paint so nothing animates on load
        update();
        requestAnimationFrame(function () {
            wrap.classList.add('st-ready');
        });
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_scrollytelling.default', function ($scope) {
            init($scope[0].querySelector('.st-wrap'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
