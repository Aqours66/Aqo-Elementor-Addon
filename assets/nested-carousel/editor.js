/**
 * Tells the Elementor editor that Nested Carousel holds child containers.
 */
(function () {
    'use strict';

    var done = false;

    function register() {
        var types = window.elementor && elementor.modules && elementor.modules.elements && elementor.modules.elements.types;
        if (done || !types || !types.NestedElementBase) return;
        done = true;
        class NestedCarousel extends types.NestedElementBase {
            getType() {
                return 'imagint-nested-carousel';
            }
        }
        elementor.elementsManager.registerElementType(new NestedCarousel());
    }

    elementorCommon.elements.$window.on('elementor/nested-element-type-loaded', register);
    register();
})();
