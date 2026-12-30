/* Side Image Slider */
(function ($) {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initSideSlider(wrapper) {
        if (!wrapper) return;

        const slider = wrapper.querySelector('.side-slider');
        const slides = wrapper.querySelectorAll('.side-slide');
        const thumbs = wrapper.querySelectorAll('.thumb');
        const prevBtn = wrapper.querySelector('.nav-prev');
        const nextBtn = wrapper.querySelector('.nav-next');

        if (!slider || !slides.length) return;

        const autoplayOn = !prefersReducedMotion && wrapper.dataset.autoplay !== 'false' && slides.length > 1;
        const autoplaySpeed = parseInt(wrapper.dataset.autoplaySpeed, 10) || 5000;
        const pauseOnHover = wrapper.dataset.pauseHover !== 'false';

        let current = 0;
        let autoplayInterval = null;

        function goToSlide(index) {
            slider.style.transform = `translateX(${-index * 100}%)`;
            current = index;

            thumbs.forEach(t => {
                t.classList.remove('active');
                t.removeAttribute('aria-current');
            });
            if (thumbs[index]) {
                thumbs[index].classList.add('active');
                thumbs[index].setAttribute('aria-current', 'true');
            }

            // Slides that are slid out of view must not be reachable by screen readers or Tab
            slides.forEach((slide, i) => {
                const hidden = i !== index;
                slide.setAttribute('aria-hidden', hidden ? 'true' : 'false');
                if ('inert' in slide) slide.inert = hidden;
            });
        }

        function next() {
            // Widget was re-rendered / removed (Elementor editor): stop the timer
            if (!wrapper.isConnected) {
                stopAutoplay();
                return;
            }
            goToSlide((current + 1) % slides.length);
        }

        function startAutoplay() {
            if (!autoplayOn) return;
            stopAutoplay();
            autoplayInterval = setInterval(next, autoplaySpeed);
        }

        function stopAutoplay() {
            if (autoplayInterval) {
                clearInterval(autoplayInterval);
                autoplayInterval = null;
            }
        }

        function manual(index) {
            goToSlide(index);
            startAutoplay(); // restart the timer after a manual interaction
        }

        thumbs.forEach((thumb, i) => {
            thumb.addEventListener('click', () => manual(i));
            thumb.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    manual(i);
                }
            });
        });

        if (prevBtn) {
            prevBtn.addEventListener('click', () => manual((current - 1 + slides.length) % slides.length));
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => manual((current + 1) % slides.length));
        }

        if (pauseOnHover && autoplayOn) {
            wrapper.addEventListener('mouseenter', stopAutoplay);
            wrapper.addEventListener('mouseleave', startAutoplay);
            wrapper.addEventListener('focusin', stopAutoplay);
            wrapper.addEventListener('focusout', startAutoplay);
        }

        goToSlide(0);
        startAutoplay();
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/side-image-slider.default', function ($scope) {
            initSideSlider($scope[0].querySelector('.side-slider-wrapper'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
