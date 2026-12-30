/* Image Carousel with Thumbnails */
(function ($) {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initCarousel(wrapper) {
        if (!wrapper || wrapper.dataset.ictReady === 'true') return;

        const main = wrapper.querySelector('.ict-main');
        const track = wrapper.querySelector('.ict-track');
        const slides = wrapper.querySelectorAll('.ict-slide');
        const thumbsBox = wrapper.querySelector('.ict-thumbs');
        const thumbs = wrapper.querySelectorAll('.ict-thumb');
        const prevBtn = wrapper.querySelector('.ict-prev');
        const nextBtn = wrapper.querySelector('.ict-next');

        if (!main || !track || !slides.length) return;
        wrapper.dataset.ictReady = 'true';

        const total = slides.length;
        const isFade = wrapper.dataset.transition === 'fade';
        const loop = wrapper.dataset.loop !== 'false';
        const autoplayOn = !prefersReducedMotion && wrapper.dataset.autoplay === 'true' && total > 1;
        const autoplayDelay = parseInt(wrapper.dataset.autoplaySpeed, 10) || 5000;
        const pauseOnHover = wrapper.dataset.pauseHover !== 'false';

        let current = 0;
        let timer = null;

        function centerThumb(index) {
            const thumb = thumbs[index];
            if (!thumbsBox || !thumb) return;
            const left = thumb.offsetLeft - (thumbsBox.clientWidth - thumb.offsetWidth) / 2;
            thumbsBox.scrollTo({ left: Math.max(0, left), behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        }

        function goTo(index) {
            if (index < 0) index = loop ? total - 1 : 0;
            if (index > total - 1) index = loop ? 0 : total - 1;
            current = index;

            if (!isFade) {
                track.style.transform = 'translateX(' + (-index * 100) + '%)';
            }

            slides.forEach(function (slide, i) {
                const active = i === index;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', active ? 'false' : 'true');
                if ('inert' in slide) slide.inert = !active;
            });

            thumbs.forEach(function (thumb, i) {
                const active = i === index;
                thumb.classList.toggle('is-active', active);
                if (active) thumb.setAttribute('aria-current', 'true');
                else thumb.removeAttribute('aria-current');
            });
            centerThumb(index);

            if (!loop) {
                if (prevBtn) prevBtn.disabled = index === 0;
                if (nextBtn) nextBtn.disabled = index === total - 1;
            }
        }

        function stop() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        }

        function start() {
            if (!autoplayOn) return;
            stop();
            timer = setInterval(function () {
                // Widget re-rendered / removed (Elementor editor): stop the timer
                if (!wrapper.isConnected) {
                    stop();
                    return;
                }
                goTo(current + 1);
            }, autoplayDelay);
        }

        function manual(index) {
            goTo(index);
            start();
        }

        if (prevBtn) prevBtn.addEventListener('click', function () { manual(current - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function () { manual(current + 1); });
        thumbs.forEach(function (thumb, i) {
            thumb.addEventListener('click', function () { manual(i); });
        });

        wrapper.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') manual(current - 1);
            else if (e.key === 'ArrowRight') manual(current + 1);
        });

        /* Swipe / drag on the main image */
        let startX = 0;
        let deltaX = 0;
        let dragging = false;

        main.addEventListener('pointerdown', function (e) {
            if (e.target.closest('.ict-arrow') || (e.pointerType === 'mouse' && e.button !== 0)) return;
            dragging = true;
            startX = e.clientX;
            deltaX = 0;
            if (!isFade) track.classList.add('is-dragging');
        });

        main.addEventListener('pointermove', function (e) {
            if (!dragging) return;
            deltaX = e.clientX - startX;
            if (!isFade) {
                const pct = (deltaX / main.clientWidth) * 100;
                track.style.transform = 'translateX(' + (-current * 100 + pct) + '%)';
            }
        });

        function endDrag() {
            if (!dragging) return;
            dragging = false;
            track.classList.remove('is-dragging');
            const threshold = Math.min(80, main.clientWidth * 0.15);
            if (deltaX <= -threshold) manual(current + 1);
            else if (deltaX >= threshold) manual(current - 1);
            else goTo(current);
        }

        main.addEventListener('pointerup', endDrag);
        main.addEventListener('pointercancel', endDrag);
        main.addEventListener('pointerleave', endDrag);

        if (pauseOnHover && autoplayOn) {
            wrapper.addEventListener('mouseenter', stop);
            wrapper.addEventListener('mouseleave', start);
            wrapper.addEventListener('focusin', stop);
            wrapper.addEventListener('focusout', start);
        }

        goTo(0);
        start();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_image_carousel_thumbs.default', function ($scope) {
            initCarousel($scope[0].querySelector('.ict-wrapper'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
