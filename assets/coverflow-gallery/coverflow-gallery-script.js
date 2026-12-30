/* Coverflow Gallery — 3D angled slider, works with any number of slides */
(function ($) {
  'use strict';

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function initCoverflow(widget) {
    if (!widget) return;

    const viewport = widget.querySelector('.cf-viewport');
    const track    = widget.querySelector('.cf-track');
    const slides   = Array.from(widget.querySelectorAll('.cf-slide'));
    const dots     = Array.from(widget.querySelectorAll('.cf-dot'));
    const prevBtn  = widget.querySelector('.cf-prev');
    const nextBtn  = widget.querySelector('.cf-next');

    if (!slides.length || !track || !viewport) return;

    const angle          = parseFloat(widget.dataset.angle) || 60;
    const inactiveScale  = parseFloat(widget.dataset.scale) || 0.85;
    const loop           = widget.dataset.loop === 'true';
    const autoplayOn     = !prefersReducedMotion && widget.dataset.autoplay === 'true' && slides.length > 1;
    const autoplaySpeed  = parseInt(widget.dataset.autoplaySpeed, 10) || 3000;
    const pauseOnHover   = widget.dataset.pauseHover === 'true';

    let activeIndex = parseInt(widget.dataset.active, 10) || 0;
    activeIndex = Math.min(slides.length - 1, Math.max(0, activeIndex));

    let autoplayTimer = null;

    function update() {
      const gap        = parseFloat(getComputedStyle(track).gap) || 0;
      const slideWidth = slides[0].getBoundingClientRect().width + gap;
      const viewportWidth = viewport.getBoundingClientRect().width;
      const offset = (viewportWidth / 2) - (activeIndex * slideWidth) - (slideWidth / 2);

      track.style.transform = `translateX(${offset}px)`;

      slides.forEach((slide, i) => {
        const inner = slide.querySelector('.cf-slide-inner');
        if (!inner) return;
        const diff  = activeIndex - i;
        const rotate = diff * angle;
        const scale  = i === activeIndex ? 1 : inactiveScale;

        inner.style.transform = `rotateY(${rotate}deg) scale(${scale})`;

        const title = slide.querySelector('.cf-title');
        if (title) {
          title.style.opacity = i === activeIndex ? '1' : '0';
          title.style.filter  = i === activeIndex ? 'blur(0)' : 'blur(2px)';
        }

        slide.classList.toggle('active', i === activeIndex);
      });

      dots.forEach((dot, i) => {
        dot.classList.toggle('active', i === activeIndex);
        if (i === activeIndex) {
          dot.setAttribute('aria-current', 'true');
        } else {
          dot.removeAttribute('aria-current');
        }
      });

      if (prevBtn) prevBtn.disabled = !loop && activeIndex === 0;
      if (nextBtn) nextBtn.disabled = !loop && activeIndex === slides.length - 1;
    }

    function goTo(index) {
      if (loop) {
        activeIndex = (index + slides.length) % slides.length;
      } else {
        activeIndex = Math.min(slides.length - 1, Math.max(0, index));
      }
      update();
    }

    function next() {
      // Widget was re-rendered / removed (Elementor editor): stop the timer
      if (!widget.isConnected) {
        stopAutoplay();
        return;
      }
      if (!loop && activeIndex === slides.length - 1) {
        stopAutoplay();
        return;
      }
      goTo(activeIndex + 1);
    }

    function prev() {
      goTo(activeIndex - 1);
    }

    function startAutoplay() {
      if (!autoplayOn) return;
      stopAutoplay();
      autoplayTimer = setInterval(next, autoplaySpeed);
    }

    function stopAutoplay() {
      if (autoplayTimer) {
        clearInterval(autoplayTimer);
        autoplayTimer = null;
      }
    }

    function manualNavigate(index) {
      goTo(index);
      if (autoplayOn) startAutoplay(); // reset the timer after a manual interaction
    }

    slides.forEach((slide, i) => {
      const img = slide.querySelector('img');
      if (img) img.addEventListener('click', () => manualNavigate(i));
    });

    dots.forEach((dot, i) => {
      dot.addEventListener('click', () => manualNavigate(i));
      dot.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          manualNavigate(i);
        }
      });
    });

    if (prevBtn) prevBtn.addEventListener('click', () => { prev(); if (autoplayOn) startAutoplay(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { next(); if (autoplayOn) startAutoplay(); });

    if (pauseOnHover && autoplayOn) {
      widget.addEventListener('mouseenter', stopAutoplay);
      widget.addEventListener('mouseleave', startAutoplay);
    }

    let resizeTimer;
    let resizeObserver = null;
    function onResize() {
      if (!widget.isConnected) {
        if (resizeObserver) resizeObserver.disconnect();
        window.removeEventListener('resize', onResize);
        return;
      }
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(update, 100);
    }
    if ('ResizeObserver' in window) {
      let firstCall = true; // the observer fires once on observe(); update() already runs below
      resizeObserver = new ResizeObserver(function () {
        if (firstCall) { firstCall = false; return; }
        onResize();
      });
      resizeObserver.observe(widget);
    } else {
      window.addEventListener('resize', onResize);
    }

    update();
    startAutoplay();
  }

  function boot() {
    elementorFrontend.hooks.addAction('frontend/element_ready/coverflow_gallery.default', function ($scope) {
      initCoverflow($scope[0].querySelector('.coverflow-gallery-widget'));
    });
  }

  if (window.elementorFrontend && elementorFrontend.hooks) {
    boot();
  } else {
    $(window).on('elementor/frontend/init', boot);
  }
})(jQuery);
