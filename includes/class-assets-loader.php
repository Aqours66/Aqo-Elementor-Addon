<?php

/**
 * Assets Loader Class
 *
 * Handles all script and style registration/enqueueing
 *
 * @package Elementor_Addon
 */

if (! defined('ABSPATH')) {
	exit;
}

class Assets_Loader
{

	/**
	 * Asset configuration
	 *
	 * Note: every script/style here is only REGISTERED. Nothing loads on a page
	 * until a widget lists its handle in get_script_depends()/get_style_depends()
	 * or an extension enqueues it, so GSAP is never loaded site-wide.
	 *
	 * @var array
	 */
	private $assets = array(
		'scripts' => array(
			'gsap'                   => array(
				'src'    => 'assets/vendor/gsap/gsap.min.js',
				'deps'   => array(),
				'version' => '3.12.5',
			),
			'scrolltrigger'          => array(
				'src'    => 'assets/vendor/gsap/ScrollTrigger.min.js',
				'deps'   => array('gsap'),
				'version' => '3.12.5',
			),
			'gsap-flip'              => array(
				'src'    => 'assets/vendor/gsap/Flip.min.js',
				'deps'   => array('gsap'),
				'version' => '3.12.5',
			),
			'bento-flip-grid-script' => array(
				'src'     => 'assets/bento-flip-grid/bento-flip-grid-script.js',
				'deps'    => array('jquery', 'elementor-frontend', 'gsap', 'gsap-flip'),
				'version' => '1.0.0',
			),
			'before-after-script'    => array(
				'src'    => 'assets/before-after/before-after.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.2.1',
			),
			'quick-view-script'      => array(
				'src'     => 'assets/quick-view/quick-view.js',
				'deps'    => array('jquery'),
				'version' => '1.0.0',
			),
			'image-hotspots-script'  => array(
				'src'     => 'assets/image-hotspots/image-hotspots.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'circular-orbit-script'  => array(
				'src'    => 'assets/circular-orbit/circular-orbit-script.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.1.0',
			),
			'coverflow-gallery-script' => array(
				'src'    => 'assets/coverflow-gallery/coverflow-gallery-script.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'side-image-slider-script' => array(
				'src'    => 'assets/side-image-slider/side-image-slider.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'flex-hover-cards-script' => array(
				'src'    => 'assets/flex-hover-cards/flex-hover-cards-script.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.1.0',
			),
			'expanding-cards-js'     => array(
				'src'    => 'assets/expanding-cards/expanding-cards.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.1.0',
			),
			'scroll-image-js'        => array(
				'src'    => 'assets/scroll-image/scroll-image.js',
				'deps'   => array('jquery', 'gsap', 'scrolltrigger', 'elementor-frontend'),
				'version' => '1.1.0',
			),
			'horizontal-scroll-js'   => array(
				'src'    => 'assets/horizontal-scroll/horizontal-scroll.js',
				'deps'   => array('jquery', 'gsap', 'scrolltrigger', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'magic-scroll-js'        => array(
				'src'    => 'assets/magic-scroll/magic-scroll.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '2.3.0',
			),
			'logo-marquee-script'    => array(
				'src'    => 'assets/logo-marquee/logo-marquee.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.0.1',
			),
			'marquee-pause-script'   => array(
				'src'    => 'assets/marquee-pause/marquee-pause.js',
				'deps'   => array(),
				'version' => '1.0.0',
			),
			'text-marquee-script'    => array(
				'src'    => 'assets/text-marquee/text-marquee.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'image-trail-script'     => array(
				'src'    => 'assets/image-trail/image-trail.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'lottie-web'             => array(
				'src'     => 'assets/vendor/lottie/lottie_light.min.js',
				'deps'    => array(),
				'version' => '5.13.0',
			),
			'lottie-player-script'   => array(
				'src'     => 'assets/lottie-player/lottie-player.js',
				// lottie-web is NOT a dependency: lottie-player.js fetches it on demand (see $on_demand_vendors).
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'svg-line-draw-script'  => array(
				'src'    => 'assets/svg-line-draw/svg-line-draw.js',
				'deps'   => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'timeline-script'        => array(
				'src'     => 'assets/timeline/timeline.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'progress-bar-script'        => array(
				'src'     => 'assets/progress-bar/progress-bar.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'process-steps-script'        => array(
				'src'     => 'assets/process-steps/process-steps.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'stack-cards-script'        => array(
				'src'     => 'assets/stack-cards/stack-cards.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'horizontal-timeline-script' => array(
				'src'     => 'assets/horizontal-timeline/horizontal-timeline.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'image-carousel-thumbs-script' => array(
				'src'     => 'assets/image-carousel-thumbs/image-carousel-thumbs.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'order-tracking-script' => array(
				'src'     => 'assets/order-tracking/order-tracking.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'login-register-script' => array(
				'src'     => 'assets/login-register/login-register.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'search-form-script' => array(
				'src'     => 'assets/search-form/search-form.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'chartjs-vendor' => array(
				'src'     => 'assets/vendor/chartjs/chart.umd.min.js',
				'deps'    => array(),
				'version' => '4.6.3',
			),
			'pricing-table-script' => array(
				'src'     => 'assets/pricing-table/pricing-table.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'testimonial-carousel-script' => array(
				'src'     => 'assets/testimonial-carousel/testimonial-carousel.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'flip-box-script' => array(
				'src'     => 'assets/flip-box/flip-box.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'data-table-script' => array(
				'src'     => 'assets/data-table/data-table.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'video-gallery-script' => array(
				'src'     => 'assets/video-gallery/video-gallery.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'video-player-script' => array(
				'src'     => 'assets/video-player/video-player.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'charts-script' => array(
				'src'     => 'assets/charts/charts.js',
				// Chart.js is NOT a dependency: charts.js fetches it on demand (see $on_demand_vendors).
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'read-more-script' => array(
				'src'     => 'assets/read-more/read-more.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'share-buttons-script' => array(
				'src'     => 'assets/share-buttons/share-buttons.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'reading-progress-script' => array(
				'src'     => 'assets/reading-progress/reading-progress.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'bottom-nav-script' => array(
				'src'     => 'assets/bottom-nav/bottom-nav.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'back-to-top-script' => array(
				'src'     => 'assets/back-to-top/back-to-top.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'announcement-bar-script' => array(
				'src'     => 'assets/announcement-bar/announcement-bar.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'toc-script' => array(
				'src'     => 'assets/toc/toc.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'accordion-script' => array(
				'src'     => 'assets/accordion/accordion.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'plain-tabs-script' => array(
				'src'     => 'assets/plain-tabs/plain-tabs.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'animated-headline-script' => array(
				'src'     => 'assets/animated-headline/animated-headline.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.1.0',
			),
			'animated-counter-script' => array(
				'src'     => 'assets/animated-counter/animated-counter.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'tabs-image-script' => array(
				'src'     => 'assets/tabs-image/tabs-image.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'diamond-gallery-script' => array(
				'src'     => 'assets/diamond-gallery/diamond-gallery.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'photo-album-script' => array(
				'src'     => 'assets/photo-album/photo-album.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'scrollytelling-script' => array(
				'src'     => 'assets/scrollytelling/scrollytelling.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'countdown-timer-script' => array(
				'src'     => 'assets/countdown-timer/countdown-timer.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => ELEMENTOR_ADDON_VERSION,
			),
			'audio-player-script' => array(
				'src'     => 'assets/audio-player/audio-player.js',
				'deps'    => array('elementor-frontend'),
				'version' => ELEMENTOR_ADDON_VERSION,
			),
			'business-hours-script' => array(
				'src'     => 'assets/business-hours/business-hours.js',
				'deps'    => array('elementor-frontend'),
				'version' => '1.0.0',
			),
			'project-showcase-script' => array(
				'src'     => 'assets/project-showcase/project-showcase.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'imagint-lightbox-script' => array(
				'src'     => 'assets/lightbox/lightbox.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'filterable-gallery-script' => array(
				'src'    => 'assets/filterable-gallery/filterable-gallery.js',
				'deps'   => array('jquery', 'elementor-frontend', 'gsap', 'gsap-flip'),
				'version' => '1.1.0',
			),
			'map-locator-script' => array(
				'src'     => 'assets/map-locator/map-locator.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.4.0',
			),
			'social-float-script' => array(
				'src'     => 'assets/social-float/social-float.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'nav-menu-script' => array(
				'src'     => 'assets/nav-menu/nav-menu.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.4',
			),
			'form-script' => array(
				'src'     => 'assets/form/form.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.1.0',
			),
			'mega-menu-script' => array(
				'src'     => 'assets/mega-menu/mega-menu.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'add-to-cart-script' => array(
				'src'     => 'assets/add-to-cart/add-to-cart.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'add-to-cart-sticky-script' => array(
				'src'     => 'assets/add-to-cart/add-to-cart-sticky.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'wishlist-script' => array(
				'src'     => 'assets/wishlist/wishlist.js',
				'deps'    => array(),
				'version' => '1.1.0',
			),
			'fbt-script' => array(
				'src'     => 'assets/bought-together/fbt.js',
				'deps'    => array( 'jquery' ),
				'version' => '1.0.0',
			),
			'back-in-stock-script' => array(
				'src'     => 'assets/back-in-stock/back-in-stock.js',
				'deps'    => array( 'jquery' ),
				'version' => '1.0.0',
			),
			'product-cards-script' => array(
				'src'     => 'assets/product-cards/product-cards.js',
				'deps'    => array( 'jquery' ),
				'version' => '1.0.0',
			),
			'swatches-script' => array(
				'src'     => 'assets/swatches/swatches.js',
				'deps'    => array( 'jquery' ),
				'version' => '1.0.0',
			),
			'compare-script' => array(
				'src'     => 'assets/compare/compare.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'mini-cart-script' => array(
				'src'     => 'assets/mini-cart/mini-cart.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'product-gallery-script' => array(
				'src'     => 'assets/product-gallery/product-gallery.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'product-tabs-script' => array(
				'src'     => 'assets/product-tabs/product-tabs.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'nested-carousel-script' => array(
				'src'     => 'assets/nested-carousel/nested-carousel.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'off-canvas-script' => array(
				'src'     => 'assets/off-canvas/off-canvas.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'loop-grid-script' => array(
				'src'     => 'assets/loop-grid/loop-grid.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.3.0',
			),
			'loop-carousel-script' => array(
				'src'     => 'assets/loop-carousel/loop-carousel.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'loop-recent-script' => array(
				'src'     => 'assets/loop-recent/loop-recent.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
			'loop-filter-script' => array(
				'src'     => 'assets/loop-filter/loop-filter.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.1.0',
			),
			'loop-dropdown-filter-script' => array(
				'src'     => 'assets/loop-dropdown-filter/loop-dropdown-filter.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.1.0',
			),
			'product-360-script' => array(
				'src'     => 'assets/product-360/product-360.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'imagint-whatsapp-order-script' => array(
				'src'     => 'assets/whatsapp-order/whatsapp-order.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'imagint-quote-script' => array(
				'src'     => 'assets/quote/quote.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'imagint-sales-notice-script' => array(
				'src'     => 'assets/sales-notice/sales-notice.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'imagint-gift-card-script' => array(
				'src'     => 'assets/gift-card/gift-card.js',
				'deps'    => array(),
				'version' => '1.0.0',
			),
			'product-filter-script' => array(
				'src'     => 'assets/product-filter/product-filter.js',
				'deps'    => array('jquery', 'elementor-frontend'),
				'version' => '1.0.0',
			),
		),
		'styles'  => array(
			'bento-flip-grid-style' => array(
				'src'     => 'assets/bento-flip-grid/bento-flip-grid-style.css',
				'version' => '1.0.0',
			),
			'before-after-style'     => array(
				'src'    => 'assets/before-after/before-after.css',
				'version' => '1.2.0',
			),
			'quick-view-style'       => array(
				'src'     => 'assets/quick-view/quick-view.css',
				'version' => '1.0.0',
			),
			'image-hotspots-style'   => array(
				'src'     => 'assets/image-hotspots/image-hotspots.css',
				'version' => '1.0.0',
			),
			'bento-gallery-style'    => array(
				'src'    => 'assets/bento-gallery/bento-gallery-style.css',
				'version' => '1.0.0',
			),
			'bento-grid-style'       => array(
				'src'    => 'assets/bento-grid/bento-grid.css',
				'version' => '1.0.0',
			),
			'circular-orbit-style'   => array(
				'src'    => 'assets/circular-orbit/circular-orbit-style.css',
				'version' => '1.1.0',
			),
			'coverflow-gallery-style' => array(
				'src'    => 'assets/coverflow-gallery/coverflow-gallery-style.css',
				'version' => '1.0.0',
			),
			'side-image-slider-style' => array(
				'src'    => 'assets/side-image-slider/side-image-slider.css',
				'version' => '1.0.0',
			),
			'diamond-gallery-style'  => array(
				'src'    => 'assets/diamond-gallery/diamond-gallery.css',
				'version' => '1.0.0',
			),
			'flex-hover-cards-style' => array(
				'src'    => 'assets/flex-hover-cards/flex-hover-cards-style.css',
				'version' => '1.1.0',
			),
			'expanding-cards-css'    => array(
				'src'    => 'assets/expanding-cards/expanding-cards.css',
				'version' => '1.1.0',
			),
			'scroll-image-css'       => array(
				'src'    => 'assets/scroll-image/scroll-image.css',
				'version' => '1.1.0',
			),
			'horizontal-scroll-css'  => array(
				'src'     => 'assets/horizontal-scroll/horizontal-scroll.css',
				'version' => '1.0.4',
			),
			'floating-css'           => array(
				'src'    => 'assets/floating/floating.css',
				'version' => '1.0.0',
			),
			'magic-scroll-css'       => array(
				'src'    => 'assets/magic-scroll/magic-scroll.css',
				'version' => '2.3.0',
			),
			'logo-marquee-style'     => array(
				'src'    => 'assets/logo-marquee/logo-marquee.css',
				'version' => '1.0.0',
			),
			'marquee-pause-style'    => array(
				'src'    => 'assets/marquee-pause/marquee-pause.css',
				'version' => '1.0.0',
			),
			'text-marquee-style'     => array(
				'src'    => 'assets/text-marquee/text-marquee.css',
				'version' => '1.0.0',
			),
			'image-trail-style'      => array(
				'src'    => 'assets/image-trail/image-trail.css',
				'version' => '1.0.0',
			),
			'lottie-player-style'    => array(
				'src'     => 'assets/lottie-player/lottie-player.css',
				'version' => '1.0.0',
			),
			'svg-line-draw-style'   => array(
				'src'    => 'assets/svg-line-draw/svg-line-draw.css',
				'version' => '1.0.0',
			),
			'timeline-style'         => array(
				'src'     => 'assets/timeline/timeline.css',
				'version' => '1.0.0',
			),
			'progress-bar-style'         => array(
				'src'     => 'assets/progress-bar/progress-bar.css',
				'version' => '1.0.0',
			),
			'process-steps-style'         => array(
				'src'     => 'assets/process-steps/process-steps.css',
				'version' => '1.0.0',
			),
			'stack-cards-style'         => array(
				'src'     => 'assets/stack-cards/stack-cards.css',
				'version' => '1.0.0',
			),
			'icon-list-style'         => array(
				'src'     => 'assets/icon-list/icon-list.css',
				'version' => '1.0.0',
			),
			'price-list-style'         => array(
				'src'     => 'assets/price-list/price-list.css',
				'version' => '1.0.0',
			),
			'social-icons-style'         => array(
				'src'     => 'assets/social-icons/social-icons.css',
				'version' => '1.0.0',
			),
			'text-path-style'         => array(
				'src'     => 'assets/text-path/text-path.css',
				'version' => '1.0.0',
			),
			'plain-tabs-style'        => array(
				'src'     => 'assets/plain-tabs/plain-tabs.css',
				'version' => '1.0.0',
			),
			'pull-quote-style'        => array(
				'src'     => 'assets/pull-quote/pull-quote.css',
				'version' => '1.0.0',
			),
			'star-rating-style'       => array(
				'src'     => 'assets/star-rating/star-rating.css',
				'version' => '1.0.0',
			),
			'horizontal-timeline-style' => array(
				'src'     => 'assets/horizontal-timeline/horizontal-timeline.css',
				'version' => '1.0.0',
			),
			'image-carousel-thumbs-style' => array(
				'src'     => 'assets/image-carousel-thumbs/image-carousel-thumbs.css',
				'version' => '1.0.1',
			),
			'order-tracking-style' => array(
				'src'     => 'assets/order-tracking/order-tracking.css',
				'version' => '1.0.0',
			),
			'login-register-style' => array(
				'src'     => 'assets/login-register/login-register.css',
				'version' => '1.0.0',
			),
			'search-form-style' => array(
				'src'     => 'assets/search-form/search-form.css',
				'version' => '1.0.0',
			),
			'pricing-table-style' => array(
				'src'     => 'assets/pricing-table/pricing-table.css',
				'version' => '1.0.0',
			),
			'testimonial-carousel-style' => array(
				'src'     => 'assets/testimonial-carousel/testimonial-carousel.css',
				'version' => '1.0.0',
			),
			'team-member-style' => array(
				'src'     => 'assets/team-member/team-member.css',
				'version' => '1.0.0',
			),
			'flip-box-style' => array(
				'src'     => 'assets/flip-box/flip-box.css',
				'version' => '1.0.0',
			),
			'icon-box-style' => array(
				'src'     => 'assets/icon-box/icon-box.css',
				'version' => '1.0.0',
			),
			'call-to-action-style' => array(
				'src'     => 'assets/call-to-action/call-to-action.css',
				'version' => '1.0.0',
			),
			'data-table-style' => array(
				'src'     => 'assets/data-table/data-table.css',
				'version' => '1.0.0',
			),
			'charts-style' => array(
				'src'     => 'assets/charts/charts.css',
				'version' => '1.0.0',
			),
			'video-gallery-style' => array(
				'src'     => 'assets/video-gallery/video-gallery.css',
				'version' => '1.0.0',
			),
			'video-player-style' => array(
				'src'     => 'assets/video-player/video-player.css',
				'version' => '1.0.0',
			),
			'read-more-style' => array(
				'src'     => 'assets/read-more/read-more.css',
				'version' => '1.0.2',
			),
			'reading-progress-style' => array(
				'src'     => 'assets/reading-progress/reading-progress.css',
				'version' => '1.0.0',
			),
			'bottom-nav-style' => array(
				'src'     => 'assets/bottom-nav/bottom-nav.css',
				'version' => '1.0.0',
			),
			'back-to-top-style' => array(
				'src'     => 'assets/back-to-top/back-to-top.css',
				'version' => '1.0.0',
			),
			'announcement-bar-style' => array(
				'src'     => 'assets/announcement-bar/announcement-bar.css',
				'version' => '1.0.0',
			),
			'toc-style' => array(
				'src'     => 'assets/toc/toc.css',
				'version' => '1.0.0',
			),
			'accordion-style' => array(
				'src'     => 'assets/accordion/accordion.css',
				'version' => '1.0.0',
			),
			'animated-headline-style' => array(
				'src'     => 'assets/animated-headline/animated-headline.css',
				'version' => '1.1.0',
			),
			'animated-counter-style' => array(
				'src'     => 'assets/animated-counter/animated-counter.css',
				'version' => '1.0.0',
			),
			'tabs-image-style' => array(
				'src'     => 'assets/tabs-image/tabs-image.css',
				'version' => '1.0.0',
			),
			'scrollytelling-style' => array(
				'src'     => 'assets/scrollytelling/scrollytelling.css',
				'version' => '1.0.0',
			),
			'countdown-timer-style' => array(
				'src'     => 'assets/countdown-timer/countdown-timer.css',
				'version' => '1.0.0',
			),
			'audio-player-style' => array(
				'src'     => 'assets/audio-player/audio-player.css',
				'version' => ELEMENTOR_ADDON_VERSION,
			),
			'author-box-style' => array(
				'src'     => 'assets/author-box/author-box.css',
				'version' => '1.0.0',
			),
			'business-hours-style' => array(
				'src'     => 'assets/business-hours/business-hours.css',
				'version' => '1.0.0',
			),
			'project-showcase-style' => array(
				'src'     => 'assets/project-showcase/project-showcase.css',
				'version' => '1.0.0',
			),
			'imagint-lightbox-style' => array(
				'src'     => 'assets/lightbox/lightbox.css',
				'version' => '1.0.0',
			),
			'filterable-gallery-style' => array(
				'src'    => 'assets/filterable-gallery/filterable-gallery.css',
				'version' => '1.1.0',
			),
			'photo-album-style' => array(
				'src'     => 'assets/photo-album/photo-album.css',
				'version' => '1.0.0',
			),
			'map-locator-style' => array(
				'src'     => 'assets/map-locator/map-locator.css',
				'version' => '1.5.0',
			),
			'social-float-style' => array(
				'src'     => 'assets/social-float/social-float.css',
				'version' => '1.0.0',
			),
			'nav-menu-style' => array(
				'src'     => 'assets/nav-menu/nav-menu.css',
				'version' => '1.0.2',
			),
			'form-style' => array(
				'src'     => 'assets/form/form.css',
				'version' => '1.1.0',
			),
			'mega-menu-style' => array(
				'src'     => 'assets/mega-menu/mega-menu.css',
				'version' => '1.0.0',
			),
			'add-to-cart-style' => array(
				'src'     => 'assets/add-to-cart/add-to-cart.css',
				'version' => '1.0.0',
			),
			'wishlist-style' => array(
				'src'     => 'assets/wishlist/wishlist.css',
				'version' => '1.1.0',
			),
			'product-cards-style' => array(
				'src'     => 'assets/product-cards/product-cards.css',
				'version' => ELEMENTOR_ADDON_VERSION,
			),
			'woo-page-style' => array(
				'src'     => 'assets/woo-page/woo-page.css',
				'version' => ELEMENTOR_ADDON_VERSION,
			),
			'woo-page-classic-style' => array(
				'src'     => 'assets/woo-page/woo-page-classic.css',
				'version' => ELEMENTOR_ADDON_VERSION,
				'deps'    => array( 'woo-page-style' ),
			),
			'woo-page-blocks-style' => array(
				'src'     => 'assets/woo-page/woo-page-blocks.css',
				'version' => ELEMENTOR_ADDON_VERSION,
				'deps'    => array( 'woo-page-style' ),
			),
			'fbt-style' => array(
				'src'     => 'assets/bought-together/fbt.css',
				'version' => '1.0.0',
			),
			'swatches-style' => array(
				'src'     => 'assets/swatches/swatches.css',
				'version' => '1.0.0',
			),
			'compare-style' => array(
				'src'     => 'assets/compare/compare.css',
				'version' => ELEMENTOR_ADDON_VERSION,
			),
			'mini-cart-style' => array(
				'src'     => 'assets/mini-cart/mini-cart.css',
				'version' => '1.0.0',
			),
			'product-gallery-style' => array(
				'src'     => 'assets/product-gallery/product-gallery.css',
				'version' => '1.0.0',
			),
			'product-tabs-style' => array(
				'src'     => 'assets/product-tabs/product-tabs.css',
				'version' => '1.0.0',
			),
			'product-data-style' => array(
				'src'     => 'assets/product-data/product-data.css',
				'version' => '1.0.0',
			),
			'nested-carousel-style' => array(
				'src'     => 'assets/nested-carousel/nested-carousel.css',
				'version' => '1.0.0',
			),
			'off-canvas-style' => array(
				'src'     => 'assets/off-canvas/off-canvas.css',
				'version' => '1.0.0',
			),
			'post-dynamic-style' => array(
				'src'     => 'assets/post-dynamic/post-dynamic.css',
				'version' => '1.0.0',
			),
			'post-comments-style' => array(
				'src'     => 'assets/post-comments/post-comments.css',
				'version' => '1.0.0',
			),
			'share-buttons-style' => array(
				'src'     => 'assets/share-buttons/share-buttons.css',
				'version' => '1.0.0',
			),
			'post-nav-style' => array(
				'src'     => 'assets/post-nav/post-nav.css',
				'version' => '1.0.0',
			),
			'site-logo-style' => array(
				'src'     => 'assets/site-logo/site-logo.css',
				'version' => '1.0.0',
			),
			'loop-card-style' => array(
				'src'     => 'assets/loop-card/loop-card.css',
				'version' => '1.0.0',
			),
			'loop-grid-style' => array(
				'src'     => 'assets/loop-grid/loop-grid.css',
				'version' => '1.1.0',
			),
			'loop-carousel-style' => array(
				'src'     => 'assets/loop-carousel/loop-carousel.css',
				'version' => '1.0.0',
			),
			'loop-filter-style' => array(
				'src'     => 'assets/loop-filter/loop-filter.css',
				'version' => '1.0.0',
			),
			'loop-dropdown-filter-style' => array(
				'src'     => 'assets/loop-dropdown-filter/loop-dropdown-filter.css',
				'version' => '1.0.0',
			),
			'product-360-style' => array(
				'src'     => 'assets/product-360/product-360.css',
				'version' => '1.0.0',
			),
			'imagint-whatsapp-order-style' => array(
				'src'     => 'assets/whatsapp-order/whatsapp-order.css',
				'version' => '1.0.0',
			),
			'imagint-quote-style' => array(
				'src'     => 'assets/quote/quote.css',
				'version' => '1.0.0',
			),
			'imagint-sales-notice-style' => array(
				'src'     => 'assets/sales-notice/sales-notice.css',
				'version' => '1.0.0',
			),
			'product-filter-style' => array(
				'src'     => 'assets/product-filter/product-filter.css',
				'version' => '1.0.0',
			),
		),
	);

	/**
	 * Heavy vendor libraries that are registered but never printed as <script> tags.
	 *
	 * The widget script that needs one fetches it itself, the first time the widget is
	 * about to be used (close to the viewport), so a page that only has the widget far
	 * below the fold does not pay for the download. Each widget script receives the URL
	 * through window.imagintVendors.<key>.
	 *
	 * @var array widget script handle => array( JS key => vendor script handle )
	 */
	private $on_demand_vendors = array(
		'lottie-player-script' => array( 'lottie' => 'lottie-web' ),
		'charts-script'        => array( 'chart' => 'chartjs-vendor' ),
	);

	/**
	 * Whether minified (.min.css / .min.js) assets should be served.
	 *
	 * Off when SCRIPT_DEBUG is on, so developers get the readable sources.
	 * Filterable: add_filter( 'elementor_addon_use_minified_assets', '__return_false' );
	 *
	 * @return bool
	 */
	public static function use_minified()
	{
		return (bool) apply_filters(
			'elementor_addon_use_minified_assets',
			! ( defined('SCRIPT_DEBUG') && SCRIPT_DEBUG )
		);
	}

	/**
	 * Resolve a plugin-relative asset path to the file that should be served.
	 *
	 * Returns the sibling .min file when minified assets are wanted AND it
	 * exists on disk (so a checkout that has not run `npm run build` still
	 * works, it just serves the readable source). Vendor files are untouched.
	 *
	 * @param string $relative e.g. 'assets/popup/popup.js'
	 * @return string e.g. 'assets/popup/popup.min.js'
	 */
	public static function src($relative)
	{
		if (! self::use_minified() || 0 === strpos($relative, 'assets/vendor/')) {
			return $relative;
		}
		$min = preg_replace('/(?<!\.min)\.(css|js)$/', '.min.$1', $relative);
		if (null !== $min && $min !== $relative && file_exists(ELEMENTOR_ADDON_PATH . $min)) {
			return $min;
		}
		return $relative;
	}

	/**
	 * Full URL of the asset that should be served (see src()).
	 *
	 * @param string $relative Plugin-relative path to the readable source.
	 * @return string
	 */
	public static function url($relative)
	{
		return ELEMENTOR_ADDON_URL . self::src($relative);
	}

	/**
	 * Cache-busting version of the asset that is actually served: its mtime,
	 * or $fallback if the file cannot be read.
	 *
	 * @param string $relative Plugin-relative path to the readable source.
	 * @param string $fallback Version to use when the file is missing.
	 * @return string
	 */
	public static function version($relative, $fallback = ELEMENTOR_ADDON_VERSION)
	{
		$file = ELEMENTOR_ADDON_PATH . self::src($relative);
		return file_exists($file) ? (string) filemtime($file) : (string) $fallback;
	}

	/**
	 * What this plugin registers, for read-only reporting (System Status > Performance).
	 *
	 * The handles are only registered with WordPress on the front end (and in the
	 * editor), so an admin screen cannot ask wp_scripts() what a handle points to.
	 * This hands out the same configuration instead. Nothing is registered or changed.
	 *
	 * @return array {
	 *     @type array $scripts   Handle => array( 'src', 'deps', 'version' ).
	 *     @type array $styles    Handle => array( 'src', 'deps'?, 'version' ).
	 *     @type array $on_demand Script handle => array( JS key => vendor script handle ),
	 *                            libraries that script fetches itself later.
	 * }
	 */
	public static function registry()
	{
		$loader = new self();

		return array(
			'scripts'   => $loader->assets['scripts'],
			'styles'    => $loader->assets['styles'],
			'on_demand' => $loader->on_demand_vendors,
		);
	}

	public function register()
	{
		$this->register_scripts();
		$this->register_styles();
		// After the theme has enqueued (10), before the header and footer templates do (20).
		add_action( 'wp_enqueue_scripts', array( $this, 'load_after_theme' ), 19 );
		$this->load_after_theme();
	}

	/**
	 * Enqueue extension assets
	 *
	 * Called by extensions (like Floating Effect) when they need to load assets.
	 * This prevents loading extension assets on pages where they're not used.
	 *
	 * @param string $type Extension type ('floating', 'container', etc.)
	 */
	public static function enqueue_extension_assets( $type = 'floating' )
	{
		switch ( $type ) {
			case 'floating':
				wp_enqueue_style( 'floating-css' );
				break;
			case 'magic-scroll':
				if ( ! wp_script_is( 'magic-scroll-js', 'enqueued' ) ) {
					wp_enqueue_script( 'magic-scroll-js' );
					wp_enqueue_style( 'magic-scroll-css' );
				}
				break;
		}
	}

	/**
	 * Cache-busting version: the file's modified time, so edited assets are
	 * never served stale. Falls back to the configured version.
	 * Vendor files keep their fixed library version.
	 */
	private function get_file_version($relative_src, $fallback)
	{
		if (0 === strpos($relative_src, 'assets/vendor/')) {
			return $fallback;
		}
		return self::version($relative_src, $fallback);
	}

	private function register_scripts()
	{
		foreach ($this->assets['scripts'] as $handle => $config) {
			$src    = $config['src'];
			$deps   = isset($config['deps']) ? $config['deps'] : array();
			$ver    = isset($config['version']) ? $config['version'] : ELEMENTOR_ADDON_VERSION;
			// Always load in the footer so vendor libraries never block rendering.
			$in_footer = true;

			// If not a CDN URL, prepend plugin URL and version by file mtime
			if (0 !== strpos($src, 'http')) {
				$ver = $this->get_file_version($src, $ver);
				$src = self::url($src);
			}

			wp_register_script($handle, $src, $deps, $ver, $in_footer);
		}

		$this->add_on_demand_vendor_urls();
	}

	/**
	 * Hand the URL of each on-demand vendor library to the widget script that loads it.
	 * The inline snippet is printed only together with that widget script, so it never
	 * appears on pages without the widget.
	 */
	private function add_on_demand_vendor_urls()
	{
		foreach ($this->on_demand_vendors as $handle => $vendors) {
			$js = 'window.imagintVendors=window.imagintVendors||{};';
			foreach ($vendors as $key => $vendor_handle) {
				if (! isset($this->assets['scripts'][$vendor_handle])) {
					continue;
				}
				$config = $this->assets['scripts'][$vendor_handle];
				$url    = add_query_arg('ver', isset($config['version']) ? $config['version'] : ELEMENTOR_ADDON_VERSION, self::url($config['src']));
				$js    .= 'window.imagintVendors.' . $key . '=' . wp_json_encode($url) . ';';
			}
			wp_add_inline_script($handle, $js, 'before');
		}
	}

	/** Style handles of Hello Elementor, whose button rules must load before the widgets' own. */
	const THEME_STYLES = array( 'hello-elementor', 'hello-elementor-theme-style' );

	/**
	 * Makes every widget stylesheet depend on the theme's, so WordPress always prints the theme
	 * first. Printed the other way round, the theme's plain button rules win over the widgets'.
	 */
	public function load_after_theme() {
		$styles = wp_styles();
		$theme  = array_values( array_filter( self::THEME_STYLES, function ( $handle ) use ( $styles ) {
			return isset( $styles->registered[ $handle ] );
		} ) );
		foreach ( array_keys( $this->assets['styles'] ) as $handle ) {
			if ( $theme && isset( $styles->registered[ $handle ] ) ) {
				$styles->registered[ $handle ]->deps = array_values( array_unique( array_merge( $styles->registered[ $handle ]->deps, $theme ) ) );
			}
		}
	}

	private function register_styles()
	{
		foreach ($this->assets['styles'] as $handle => $config) {
			$ver = $this->get_file_version($config['src'], isset($config['version']) ? $config['version'] : ELEMENTOR_ADDON_VERSION);
			$src = self::url($config['src']);

			wp_register_style($handle, $src, isset($config['deps']) ? $config['deps'] : array(), $ver);
		}
	}
}
