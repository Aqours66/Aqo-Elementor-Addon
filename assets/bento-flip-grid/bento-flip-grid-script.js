/* Bento Flip Grid — GSAP Flip hover animation (gsap + Flip loaded as dependencies) */
(function ($) {
    'use strict';

    var BFG_GSAP = (typeof gsap !== 'undefined') ? gsap : null;
    var BFG_FLIP = (typeof Flip !== 'undefined') ? Flip : null;

    if (BFG_GSAP && BFG_FLIP) {
        BFG_GSAP.registerPlugin(BFG_FLIP);
    }

    // Respect user's motion preferences
    var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initBentoFlipGrid(widget) {
        if (!widget || !BFG_GSAP || !BFG_FLIP) {
            return;
        }

        var container = widget.querySelector('.bfg-container');
        if (!container) return;

        var items = container.querySelectorAll('.bfg-item');
        if (!items.length) return;

        var expandRatio = parseFloat(widget.dataset.expandRatio) || 1.5;
        var duration = parseFloat(widget.dataset.duration) || 0.4;

        var columns, rows, middleCol, middleRow, middleIndex;
        var activeItemIndex = -1;
        var currentTween = null;

        // Fallback only: the Hover Expand Ratio control (per device) sets
        // --bfg-expand on the container, which wins over this inherited value.
        widget.style.setProperty('--bfg-expand', expandRatio + 'fr');

        // Animation can be switched off per device (Style > Performance).
        // Breakpoints match Elementor's defaults: phone <= 767px, tablet 768-1024px.
        var offMobile = widget.dataset.offMobile === '1';
        var offTablet = widget.dataset.offTablet === '1';
        var equalOff = widget.dataset.equalOff === '1';

        function animationsOff() {
            var w = window.innerWidth;
            if (w <= 767) return offMobile;
            if (w <= 1024) return offTablet;
            return false;
        }

        // Read the *real* responsive values (Columns / Item Height / Gap controls)
        // instead of hard-coded numbers, so tablet/mobile settings are respected.
        function measure() {
            var cs = getComputedStyle(container);
            var cols = parseInt(cs.getPropertyValue('--bfg-columns'), 10);
            columns = cols > 0 ? cols : 3;
            rows = Math.ceil(items.length / columns);

            var itemHeight = parseFloat(cs.gridAutoRows) || 250;
            var gap = parseFloat(cs.rowGap) || 0;

            // Fixed container height so the expand/collapse animation never
            // shifts content below it (rows are fr-based within this height).
            container.style.height = ((rows * itemHeight) + ((rows - 1) * gap)) + 'px';

            // The middle row/column start pre-expanded: the resting state IS the
            // "hovered" look for the center tile.
            middleCol = Math.floor((columns - 1) / 2);
            middleRow = Math.floor((rows - 1) / 2);
            middleIndex = middleRow * columns + middleCol;
        }

        function setTemplate(activeCol, activeRow) {
            var colTemplate = [];
            for (var i = 0; i < columns; i++) {
                colTemplate.push(i === activeCol ? 'var(--bfg-expand, 1.5fr)' : '1fr');
            }
            var rowTemplate = [];
            for (var j = 0; j < rows; j++) {
                rowTemplate.push(j === activeRow ? 'var(--bfg-expand, 1.5fr)' : '1fr');
            }
            container.style.gridTemplateColumns = colTemplate.join(' ');
            container.style.gridTemplateRows = rowTemplate.join(' ');
        }

        function layout() {
            if (currentTween) {
                currentTween.kill();
                currentTween = null;
            }
            measure();
            if (animationsOff() && equalOff) {
                // Every tile the same size, nothing enlarged.
                setTemplate(-1, -1);
                activeItemIndex = -1;
                return;
            }
            setTemplate(middleCol, middleRow);
            activeItemIndex = (middleIndex < items.length) ? middleIndex : -1;
        }

        function goTo(index) {
            if (animationsOff()) return;
            var state = BFG_FLIP.getState(items);

            // index === -1 means "mouse left the grid" — return to the
            // pre-expanded middle tile, not to a neutral all-equal grid.
            var col = index === -1 ? middleCol : index % columns;
            var row = index === -1 ? middleRow : Math.floor(index / columns);
            setTemplate(col, row);

            if (currentTween) {
                currentTween.kill();
            }

            currentTween = BFG_FLIP.from(state, {
                duration: prefersReducedMotion ? 0 : duration,
                ease: 'power2.out',
                absolute: true, // move items with position:absolute during the tween
                                // instead of fighting the live CSS grid reflow
                onComplete: function () { currentTween = null; }
            });
        }

        layout();

        items.forEach(function (item, index) {
            item.addEventListener('mouseenter', function () {
                if (animationsOff() || activeItemIndex === index) return;
                activeItemIndex = index;
                goTo(index);
            });
        });

        container.addEventListener('mouseleave', function () {
            if (animationsOff() || activeItemIndex === middleIndex) return;
            activeItemIndex = middleIndex;
            goTo(-1);
        });

        // Keyboard: focusing a tile expands it like hover does; leaving the grid resets it
        items.forEach(function (item, index) {
            item.addEventListener('focus', function () {
                if (animationsOff() || activeItemIndex === index) return;
                activeItemIndex = index;
                goTo(index);
            });
        });
        container.addEventListener('focusout', function (e) {
            if (animationsOff()) return;
            if (e.relatedTarget && container.contains(e.relatedTarget)) return;
            if (activeItemIndex === middleIndex) return;
            activeItemIndex = middleIndex;
            goTo(-1);
        });

        // Breakpoint / width changes can change columns and item height
        var resizeTimer;
        var resizeObserver = null;
        function onResize() {
            if (!widget.isConnected) {
                if (resizeObserver) resizeObserver.disconnect();
                window.removeEventListener('resize', onResize);
                return;
            }
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(layout, 150);
        }
        if ('ResizeObserver' in window) {
            var firstCall = true; // fires once on observe(); layout() already ran above
            resizeObserver = new ResizeObserver(function () {
                if (firstCall) { firstCall = false; return; }
                onResize();
            });
            resizeObserver.observe(widget);
        } else {
            window.addEventListener('resize', onResize);
        }
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/bento_flip_grid.default', function ($scope) {
            initBentoFlipGrid($scope[0].querySelector('.bento-flip-grid-widget'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
