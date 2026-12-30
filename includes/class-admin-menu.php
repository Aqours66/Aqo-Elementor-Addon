<?php
/**
 * Admin Menu Class
 *
 * Registers the plugin's admin dashboard, widgets manager, and settings
 * pages under a top-level "Imagint Addons" menu in the WP admin sidebar.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Menu {

	const OPTION_DISABLED_WIDGETS = 'elementor_addon_disabled_widgets';
	const OPTION_DISABLED_EXTENSIONS = 'elementor_addon_disabled_extensions';
	const OPTION_SETTINGS         = 'elementor_addon_settings';
	const NONCE_ACTION            = 'elementor_addon_admin_nonce';
	/** Widgets switched off by the last "Disable all unused", for Undo. */
	const OPTION_LAST_CLEANUP     = 'elementor_addon_last_cleanup';
	const MENU_SLUG               = 'elementor-addon';

	/**
	 * Static metadata describing every widget shipped with the plugin.
	 * Keyed by the same slug used in Widgets_Loader::$widgets.
	 *
	 * @var array
	 */
	public static function widgets_meta() {
		return array(
			'before-after-widget'      => array(
				'title'       => __( 'Before/After Slider', 'elementor-addon' ),
				'description' => __( 'Interactive image comparison slider.', 'elementor-addon' ),
				'icon'        => 'dashicons-images-alt2',
			),
			'image-hotspots-widget'   => array(
				'title'       => __( 'Image Hotspots', 'elementor-addon' ),
				'description' => __( 'Clickable points on an image, each with a tooltip.', 'elementor-addon' ),
				'icon'        => 'dashicons-location',
			),
			'bento-gallery-widget'     => array(
				'title'       => __( 'Bento Gallery', 'elementor-addon' ),
				'description' => __( 'Bento-style responsive image gallery.', 'elementor-addon' ),
				'icon'        => 'dashicons-grid-view',
			),
			'bento-grid-widget'       => array(
				'title'       => __( 'Bento Grid', 'elementor-addon' ),
				'description' => __( 'Plain bento-style image grid with mixed tile sizes.', 'elementor-addon' ),
				'icon'        => 'dashicons-grid-view',
			),
			'bento-flip-grid-widget'   => array(
				'title'       => __( 'Bento Flip Grid', 'elementor-addon' ),
				'description' => __( 'Bento grid with a GSAP Flip hover animation.', 'elementor-addon' ),
				'icon'        => 'dashicons-screenoptions',
			),
			'circular-orbit-widget'    => array(
				'title'       => __( 'Circular Orbit', 'elementor-addon' ),
				'description' => __( 'Circular animated orbiting elements.', 'elementor-addon' ),
				'icon'        => 'dashicons-marker',
			),
			'coverflow-gallery-widget' => array(
				'title'       => __( 'Coverflow Gallery', 'elementor-addon' ),
				'description' => __( '3D coverflow-style image gallery.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-gallery',
			),
			'diamond-gallery-widget'  => array(
				'title'       => __( 'Diamond Gallery', 'elementor-addon' ),
				'description' => __( 'Interlocking diamond images that morph into squares on hover.', 'elementor-addon' ),
				'icon'        => 'dashicons-grid-view',
			),
			'expanding-cards-widget'   => array(
				'title'       => __( 'Expanding Cards', 'elementor-addon' ),
				'description' => __( 'Cards that expand on interaction.', 'elementor-addon' ),
				'icon'        => 'dashicons-image-flip-horizontal',
			),
			'flex-hover-cards-widget'  => array(
				'title'       => __( 'Flex Hover Cards', 'elementor-addon' ),
				'description' => __( 'Responsive flex-based hover card layouts.', 'elementor-addon' ),
				'icon'        => 'dashicons-layout',
			),
			'horizontal-scroll-widget' => array(
				'title'       => __( 'Horizontal Scroll', 'elementor-addon' ),
				'description' => __( 'Pinned section that scrolls slides sideways as you scroll down.', 'elementor-addon' ),
				'icon'        => 'dashicons-leftright',
			),
			'scroll-image-widget'      => array(
				'title'       => __( 'Scroll Image', 'elementor-addon' ),
				'description' => __( 'Image effects driven by scroll position.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-image',
			),
			'side-image-slider-widget' => array(
				'title'       => __( 'Side Image Slider', 'elementor-addon' ),
				'description' => __( 'Horizontal sliding image showcase.', 'elementor-addon' ),
				'icon'        => 'dashicons-slides',
			),
			'logo-marquee-widget'      => array(
				'title'       => __( 'Logo Marquee', 'elementor-addon' ),
				'description' => __( 'Infinite scrolling strip of logos with pause on hover.', 'elementor-addon' ),
				'icon'        => 'dashicons-controls-repeat',
			),
			'text-marquee-widget'      => array(
				'title'       => __( 'Text Marquee', 'elementor-addon' ),
				'description' => __( 'Infinite scrolling ticker of text with separators, outline text and pause on hover.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-textcolor',
			),
			'filterable-gallery-widget' => array(
				'title'       => __( 'Filterable Gallery', 'elementor-addon' ),
				'description' => __( 'Image grid with category filter buttons and animated filtering.', 'elementor-addon' ),
				'icon'        => 'dashicons-filter',
			),
			'image-carousel-thumbs-widget' => array(
				'title'       => __( 'Image Carousel with Thumbnails', 'elementor-addon' ),
				'description' => __( 'Large image carousel with a clickable thumbnail strip underneath.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-gallery',
			),
			'read-more-widget'         => array(
				'title'       => __( 'Read More', 'elementor-addon' ),
				'description' => __( 'Collapse long text with a Read More / Read Less toggle.', 'elementor-addon' ),
				'icon'        => 'dashicons-text-page',
			),
			'accordion-widget'        => array(
				'title'       => __( 'Accordion', 'elementor-addon' ),
				'description' => __( 'Collapsible items with text or a saved template, one or several open at a time, anchor links and optional FAQ schema.', 'elementor-addon' ),
				'icon'        => 'dashicons-menu-alt3',
			),
			'animated-headline-widget' => array(
				'title'       => __( 'Animated Headline', 'elementor-addon' ),
				'description' => __( 'Headline with a rotating word: typing, fade, slide or flip animation.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-textcolor',
			),
			'animated-counter-widget'  => array(
				'title'       => __( 'Animated Counter', 'elementor-addon' ),
				'description' => __( 'Numbers that count up when scrolled into view, with optional progress ring or bar.', 'elementor-addon' ),
				'icon'        => 'dashicons-chart-bar',
			),
			'timeline-widget'          => array(
				'title'       => __( 'Timeline', 'elementor-addon' ),
				'description' => __( 'Vertical timeline whose line fills as you scroll.', 'elementor-addon' ),
				'icon'        => 'dashicons-backup',
			),
			'progress-bar-widget'      => array(
				'title'       => __( 'Progress Bar', 'elementor-addon' ),
				'description' => __( 'Skill bars and progress circles that fill up and count up when scrolled into view.', 'elementor-addon' ),
				'icon'        => 'dashicons-minus',
			),
			'process-steps-widget'     => array(
				'title'       => __( 'Process Steps', 'elementor-addon' ),
				'description' => __( 'Numbered steps joined by a line, horizontal or vertical, that appear one by one as you scroll.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-ol',
			),
			'stack-cards-widget'       => array(
				'title'       => __( 'Stack Cards', 'elementor-addon' ),
				'description' => __( 'Cards that pile up as you scroll, each one sliding over the last, with an optional shrink and darken effect.', 'elementor-addon' ),
				'icon'        => 'dashicons-images-alt2',
			),
			'icon-list-widget'         => array(
				'title'       => __( 'Icon List', 'elementor-addon' ),
				'description' => __( 'A list of icons with text, links and an optional connector line joining the icons, vertical or horizontal.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-ul',
			),
			'price-list-widget'        => array(
				'title'       => __( 'Price List / Menu', 'elementor-addon' ),
				'description' => __( 'A menu or price list: name, dotted line and price on each row, with descriptions, badges, section headings and columns.', 'elementor-addon' ),
				'icon'        => 'dashicons-tag',
			),
			'social-icons-widget'      => array(
				'title'       => __( 'Social Icons', 'elementor-addon' ),
				'description' => __( 'A static row of social and contact icons in the network colors or your own, with optional names, WhatsApp, phone and email links.', 'elementor-addon' ),
				'icon'        => 'dashicons-share',
			),
			'text-path-widget'         => array(
				'title'       => __( 'Text Path', 'elementor-addon' ),
				'description' => __( 'Text that follows a curve: a wave, an arch, a smile, a circle (badge or stamp text) or your own SVG path, with an optional slow turn.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-textcolor',
			),
			'plain-tabs-widget'        => array(
				'title'       => __( 'Plain Tabs', 'elementor-addon' ),
				'description' => __( 'A horizontal row of text tabs with a panel underneath, no image: four looks, switch on click or hover, text or a saved template as content, and #anchor links.', 'elementor-addon' ),
				'icon'        => 'dashicons-index-card',
			),
			'pull-quote-widget'        => array(
				'title'       => __( 'Pull Quote', 'elementor-addon' ),
				'description' => __( 'A quotation set apart from the text: a bar at the side, a centered quote with a big mark, a card or a large quote between two lines, with an optional author and photo.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-quote',
			),
			'star-rating-widget'       => array(
				'title'       => __( 'Star Rating', 'elementor-addon' ),
				'description' => __( 'A standalone rating that needs no WooCommerce: stars, hearts, circles or diamonds filled to any fraction (4.3 of 5), with optional rating text and a caption.', 'elementor-addon' ),
				'icon'        => 'dashicons-star-filled',
			),
			'horizontal-timeline-widget' => array(
				'title'       => __( 'Horizontal Timeline', 'elementor-addon' ),
				'description' => __( 'Scrollable horizontal timeline that can switch to vertical per device.', 'elementor-addon' ),
				'icon'        => 'dashicons-leftright',
			),
			'countdown-timer-widget'   => array(
				'title'       => __( 'Countdown Timer', 'elementor-addon' ),
				'description' => __( 'Countdown to a date, to the end of a WooCommerce product\'s sale, or an evergreen per-visitor timer, with a message, hide or redirect when finished.', 'elementor-addon' ),
				'icon'        => 'dashicons-clock',
			),
			'audio-player-widget'     => array(
				'title'       => __( 'Audio Player', 'elementor-addon' ),
				'description' => __( 'One track or a playlist with cover, seek bar, skip, speed, volume and optional download. For podcasts and music.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-audio',
			),
			'author-box-widget'       => array(
				'title'       => __( 'Author Box', 'elementor-addon' ),
				'description' => __( 'Picture, name, job title, bio, links and an all-posts button for the post author, a chosen user or typed details. Optional Person schema for search engines.', 'elementor-addon' ),
				'icon'        => 'dashicons-admin-users',
			),
			'business-hours-widget'   => array(
				'title'       => __( 'Business Hours', 'elementor-addon' ),
				'description' => __( 'Weekly opening hours with a live Open now / Closing soon / Closed badge, special days and holidays, split and overnight hours, and optional Schema.org data.', 'elementor-addon' ),
				'icon'        => 'dashicons-clock',
			),
			'scrollytelling-widget'   => array(
				'title'       => __( 'Scrollytelling / Sticky Split', 'elementor-addon' ),
				'description' => __( 'One side stays pinned while steps scroll past; the pinned image, video or big number changes with each step.', 'elementor-addon' ),
				'icon'        => 'dashicons-align-pull-left',
			),
			'tabs-image-widget'       => array(
				'title'       => __( 'Tabs with Image Swap', 'elementor-addon' ),
				'description' => __( 'Vertical or horizontal tabs that swap a big image and text panel with fade, zoom, slide or wipe animations, with optional autoplay.', 'elementor-addon' ),
				'icon'        => 'dashicons-index-card',
			),
			'image-trail-widget'       => array(
				'title'       => __( 'Image Trail / Cursor Follower', 'elementor-addon' ),
				'description' => __( 'Images pop up along the mouse path, or a hover preview image that glides after the cursor.', 'elementor-addon' ),
				'icon'        => 'dashicons-move',
			),
			'svg-line-draw-widget'     => array(
				'title'       => __( 'SVG Line Draw', 'elementor-addon' ),
				'description' => __( 'Draws an SVG line by line: on scroll, when it enters the viewport, on load, on hover, or in a loop.', 'elementor-addon' ),
				'icon'        => 'dashicons-edit',
			),
			'lottie-player-widget'     => array(
				'title'       => __( 'Lottie Animation', 'elementor-addon' ),
				'description' => __( 'Plays a Lottie (.json) animation that follows the scroll or reacts to hover (play, rewind, restart, loop), or plays when it enters the viewport or on load.', 'elementor-addon' ),
				'icon'        => 'dashicons-controls-play',
			),
			'photo-album-widget'      => array(
				'title'       => __( 'Photo Album Stack', 'elementor-addon' ),
				'description' => __( 'An album shown as a pile of photo prints that tidies into a neat stack on hover, and opens all its images in a lightbox.', 'elementor-addon' ),
				'icon'        => 'dashicons-images-alt',
			),
			'loop-grid-widget'         => array(
				'title'       => __( 'Loop Grid', 'elementor-addon' ),
				'description' => __( 'Posts, archives, related posts, WooCommerce related products / upsells / recently viewed, or ACF relationships as a grid or masonry. Use your own Elementor template or the built-in card, with page numbers, Load More or infinite scroll.', 'elementor-addon' ),
				'icon'        => 'dashicons-grid-view',
			),
			'nested-carousel-widget'   => array(
				'title'       => __( 'Nested Carousel', 'elementor-addon' ),
				'description' => __( 'A carousel where every slide is a container: drag any widget into it. Slides per view and gap for each device, arrows, dots, swipe, loop and autoplay.', 'elementor-addon' ),
				'icon'        => 'dashicons-images-alt2',
			),
			'loop-carousel-widget'     => array(
				'title'       => __( 'Loop Carousel', 'elementor-addon' ),
				'description' => __( 'The same query and item template system as the Loop Grid, as a swipeable carousel with arrows, dots, drag and autoplay.', 'elementor-addon' ),
				'icon'        => 'dashicons-slides',
			),
			'loop-filter-widget'       => array(
				'title'       => __( 'Loop Taxonomy Filter', 'elementor-addon' ),
				'description' => __( 'Category / tag / taxonomy buttons that filter a Loop Grid or Loop Carousel on the same page without reloading it.', 'elementor-addon' ),
				'icon'        => 'dashicons-filter',
			),
			'loop-dropdown-filter-widget' => array(
				'title'       => __( 'Loop Dropdown Filter', 'elementor-addon' ),
				'description' => __( 'Dropdowns to filter a Loop Grid or Loop Carousel by category and sort it (newest, oldest, A to Z ...) without reloading the page.', 'elementor-addon' ),
				'icon'        => 'dashicons-arrow-down-alt2',
			),
			'product-filter-widget'    => array(
				'title'       => __( 'WooCommerce Product Filters', 'elementor-addon' ),
				'description' => __( 'A filter panel for a product Loop Grid or Loop Carousel: price range slider, attribute colour swatches, size buttons or checkboxes, "In stock only" and "On sale", live product counts (Red (12)) and active filter chips with Clear all. Updates the list without reloading the page. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-filter',
			),
			'project-showcase-widget'  => array(
				'title'       => __( 'Project Showcase', 'elementor-addon' ),
				'description' => __( 'Full-width hero slider: big background image, active title and button, and an auto-advancing strip of project cards with a counter and progress bar.', 'elementor-addon' ),
				'icon'        => 'dashicons-slides',
			),
			'map-locator-widget'       => array(
				'title'       => __( 'Map Locator', 'elementor-addon' ),
				'description' => __( 'Google Map or OpenStreetMap (no API key) with a grouped branch list beside it (header, categories, items). Click an item or a pin to open a tooltip with the details; the list can sit on any side of the map. Falls back to OpenStreetMap if Google fails.', 'elementor-addon' ),
				'icon'        => 'dashicons-location-alt',
			),
			'nav-menu-widget'         => array(
				'title'       => __( 'Nav Menu', 'elementor-addon' ),
				'description' => __( 'Shows a WordPress menu as a horizontal or vertical navigation with dropdown sub menus, hover effects and a hamburger mobile menu (dropdown or slide-in panel).', 'elementor-addon' ),
				'icon'        => 'dashicons-menu',
			),
			'order-tracking-widget'    => array(
				'title'       => __( 'Order Tracking', 'elementor-addon' ),
				'description' => __( 'Customers check an order with its number and billing email: status, progress, tracking number and items.', 'elementor-addon' ),
				'icon'        => 'dashicons-location',
			),
			'login-register-widget'    => array(
				'title'       => __( 'Login / Register', 'elementor-addon' ),
				'description' => __( 'Sign in, create an account and reset a password by AJAX, without the WooCommerce account page.', 'elementor-addon' ),
				'icon'        => 'dashicons-admin-users',
			),
			'form-widget'              => array(
				'title'       => __( 'Form', 'elementor-addon' ),
				'description' => __( 'Contact / enquiry form with text, email, phone, dropdown, radio, checkbox, acceptance and date fields. Sends by AJAX with spam protection, emails you, can save submissions in WordPress and post to a webhook.', 'elementor-addon' ),
				'icon'        => 'dashicons-feedback',
			),
			'mega-menu-widget'         => array(
				'title'       => __( 'Mega Menu', 'elementor-addon' ),
				'description' => __( 'Menu bar where every item can open a big panel built with an Elementor template (hover or click, menu width, full width or custom). On small screens it becomes an off-canvas drawer with accordion panels.', 'elementor-addon' ),
				'icon'        => 'dashicons-menu-alt3',
			),
			'off-canvas-widget'        => array(
				'title'       => __( 'Off-Canvas', 'elementor-addon' ),
				'description' => __( 'A button or hamburger that opens a panel sliding in from any side, filled with an Elementor template or text. Can also be opened from any link (#panel-id), CSS selector or JavaScript. On touch screens it closes with a swipe.', 'elementor-addon' ),
				'icon'        => 'dashicons-align-pull-right',
			),
			'add-to-cart-widget'       => array(
				'title'       => __( 'WooCommerce Add to Cart', 'elementor-addon' ),
				'description' => __( 'An Add to cart button for a WooCommerce product, with an optional quantity box. Adds without reloading the page, shows "Added" and a View cart link, handles variable, external and out-of-stock products. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-cart',
			),
			'wishlist-button-widget'   => array(
				'title'       => __( 'Wishlist Button', 'elementor-addon' ),
				'description' => __( 'A heart button that saves the current product (or post) to the visitor\'s wishlist and removes it again. Made for Loop Item templates and product pages. Saved in a cookie, or in the account of logged-in visitors.', 'elementor-addon' ),
				'icon'        => 'dashicons-heart',
			),
			'wishlist-counter-widget'  => array(
				'title'       => __( 'Wishlist Counter', 'elementor-addon' ),
				'description' => __( 'A heart icon with the number of saved items that links to the wishlist page. Updates the moment something is saved. Made for headers.', 'elementor-addon' ),
				'icon'        => 'dashicons-heart',
			),
			'wishlist-share-widget'    => array(
				'title'       => __( 'Wishlist Share', 'elementor-addon' ),
				'description' => __( 'A button that turns the visitor\'s wishlist into a link to send to a friend (phone share menu, or copy on a computer), and a banner for people who open such a link with a button to copy the list into their own wishlist.', 'elementor-addon' ),
				'icon'        => 'dashicons-share',
			),
			'recently-viewed-widget'   => array(
				'title'       => __( 'Recently Viewed Products', 'elementor-addon' ),
				'description' => __( 'Cards of the products the visitor looked at before, with picture, name, price and an add to cart button. No Loop Item template needed. Works on cached pages. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-clock',
			),
			'cross-sells-widget'       => array(
				'title'       => __( 'Cart Cross-sells', 'elementor-addon' ),
				'description' => __( 'Offers the cross-sells (or upsells) of the products in the cart as cards with an add to cart button. Updates by itself when the cart changes. Made for the Cart template. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-plus-alt',
			),
			'woo-page-widget'          => array(
				'title'       => __( 'WooCommerce Page', 'elementor-addon' ),
				'description' => __( 'Prints the real WooCommerce Cart, Checkout, My Account or Thank You content inside a Theme Builder template, so you design everything around it while WooCommerce keeps handling the cart, payments and orders. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-cart',
			),
			'frequently-bought-widget' => array(
				'title'       => __( 'Frequently Bought Together', 'elementor-addon' ),
				'description' => __( 'Offers a few products next to the one being viewed: pictures, a tick box and price for each, the total of the ticked ones and one button that adds them all to the cart. Uses Upsells, Cross-sells, related products or IDs you choose. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-plus-alt',
			),
			'compare-button-widget'    => array(
				'title'       => __( 'Compare Button', 'elementor-addon' ),
				'description' => __( 'A button that adds a product to the visitor\'s comparison and takes it out again. Made for Loop Item templates and product pages. Pairs with the Compare Bar and the Compare Table. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-yes',
			),
			'compare-bar-widget'       => array(
				'title'       => __( 'Compare Bar', 'elementor-addon' ),
				'description' => __( 'A floating bar that shows the products picked for comparison, with remove buttons, a Clear all link and a button to the comparison page. Only appears once something is picked. Made for the Footer template.', 'elementor-addon' ),
				'icon'        => 'dashicons-screenoptions',
			),
			'compare-table-widget'     => array(
				'title'       => __( 'Compare Table', 'elementor-addon' ),
				'description' => __( 'A side-by-side table of the products the visitor picked: price, rating, availability, attributes and Add to cart, with an "Only show differences" option. Put it on a Compare page. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-columns',
			),
			'mini-cart-widget'         => array(
				'title'       => __( 'WooCommerce Mini Cart', 'elementor-addon' ),
				'description' => __( 'A cart button with the item count and total that opens the WooCommerce cart in a side panel or a drop-down, and updates when products are added or removed. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-cart',
			),
			'product-gallery-widget'   => array(
				'title'       => __( 'WooCommerce Product Gallery', 'elementor-addon' ),
				'description' => __( 'The image gallery of a WooCommerce product: large image with thumbnails below or at the side, arrows, swipe, hover zoom, sale badge and lightbox. Shows the image of the chosen option on variable products. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-gallery',
			),
			'product-tabs-widget'      => array(
				'title'       => __( 'WooCommerce Product Tabs', 'elementor-addon' ),
				'description' => __( 'The Description, Additional information and Reviews tabs of a product, plus your own tabs. Tabs on top or on the side, or an accordion that can replace the tabs on small screens. Opens the Reviews tab from "customer reviews" links. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-index-card',
			),
			'product-price-widget'     => array(
				'title'       => __( 'WooCommerce Product Price', 'elementor-addon' ),
				'description' => __( 'The price of a product: a single price, a range for variable products, or the old price struck through next to the sale price. Text before and after, separate styling for each. Works in Loop Item templates. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-money-alt',
			),
			'product-rating-widget'    => array(
				'title'       => __( 'WooCommerce Product Rating', 'elementor-addon' ),
				'description' => __( 'The star rating of a product with the number of reviews that links to the Reviews tab. Exact partial stars, colours and size. Works in Loop Item templates. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-star-filled',
			),
			'product-sale-badge-widget' => array(
				'title'       => __( 'WooCommerce Sale Badge', 'elementor-addon' ),
				'description' => __( 'A "Sale!" or "-20%" badge that only shows while the product is on sale. Put it on top of a product image in a Loop Item template. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-tag',
			),
			'product-stock-widget'     => array(
				'title'       => __( 'WooCommerce Product Stock', 'elementor-addon' ),
				'description' => __( 'In stock, out of stock, on backorder or "Only 3 left", with your own wording and a coloured dot. Can hide the In stock message, and offer a "Notify me when it is back" email signup on out of stock products. Works in Loop Item templates. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-archive',
			),
			'product-stock-progress-widget' => array(
				'title'       => __( 'WooCommerce Stock Progress Bar', 'elementor-addon' ),
				'description' => __( 'A bar that fills as a product sells, with text such as "42 sold, 18 left". Works from the stock quantity or from a total you type. Can switch colour when stock is low and stay hidden until a few have sold. Works in Loop Item templates. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-chart-bar',
			),
			'product-360-widget'       => array(
				'title'       => __( 'WooCommerce Product 360 View', 'elementor-addon' ),
				'description' => __( 'Lets visitors turn a product around by dragging, swiping or with the arrow keys. It plays a series of pictures taken around the product, from the product gallery or from pictures you choose. Loads the pictures when it comes into view and shows its progress. Optional Play button. Needs WooCommerce for gallery pictures.', 'elementor-addon' ),
				'icon'        => 'dashicons-update',
			),
			'whatsapp-order-widget'    => array(
				'title'       => __( 'WooCommerce WhatsApp Order Button', 'elementor-addon' ),
				'description' => __( 'A button that opens WhatsApp with a ready-typed order: product name, chosen options, quantity and link. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-whatsapp',
			),
			'quote-button-widget'      => array(
				'title'       => __( 'WooCommerce Request a Quote Button', 'elementor-addon' ),
				'description' => __( 'A button that opens the Request a quote form, for one product or for the whole cart. Use it in block carts, Single Product templates, Loop Items and landing pages. Needs WooCommerce, and Request a quote switched on in WooCommerce > Sales tools.', 'elementor-addon' ),
				'icon'        => 'dashicons-email-alt',
			),
			'quick-view-widget'        => array(
				'title'       => __( 'WooCommerce Quick View', 'elementor-addon' ),
				'description' => __( 'A button for product cards that opens the product in a popup: pictures, price, options (variations), quantity and Add to cart, without leaving the shop page. Made for Loop Item templates. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-visibility',
			),
			'product-meta-widget'      => array(
				'title'       => __( 'WooCommerce Product Meta', 'elementor-addon' ),
				'description' => __( 'The SKU, categories and tags of a product as "Label: value" rows, stacked or on one line, with links to the category and tag pages. Works in Loop Item templates. Needs WooCommerce.', 'elementor-addon' ),
				'icon'        => 'dashicons-category',
			),
			'site-logo-widget'         => array(
				'title'       => __( 'Site Logo', 'elementor-addon' ),
				'description' => __( 'The site logo (from Site Identity), a custom image or the site title, linked to the home page. Can shrink when a header from Templates is scrolled.', 'elementor-addon' ),
				'icon'        => 'dashicons-admin-site',
			),
			'post-title-widget'        => array(
				'title'       => __( 'Post Title', 'elementor-addon' ),
				'description' => __( 'The title of the current post, or of the post inside a Loop Grid / Loop Carousel item template. Linkable, with a tag, text before and after.', 'elementor-addon' ),
				'icon'        => 'dashicons-heading',
			),
			'post-content-widget'      => array(
				'title'       => __( 'Post Content', 'elementor-addon' ),
				'description' => __( 'The content of the current post, or of the post inside a Loop Grid / Loop Carousel item template. Handles protected, multi-page and Elementor-built posts.', 'elementor-addon' ),
				'icon'        => 'dashicons-media-text',
			),
			'search-form-widget'       => array(
				'title'       => __( 'Search Form', 'elementor-addon' ),
				'description' => __( 'A site search form with a separate or joined button, clear button, post type filter and optional live suggestions. Use it on Search Results and 404 templates.', 'elementor-addon' ),
				'icon'        => 'dashicons-search',
			),
			'post-excerpt-widget'      => array(
				'title'       => __( 'Post Excerpt', 'elementor-addon' ),
				'description' => __( 'The excerpt of the current post or loop post, with a word limit, line limit and fallback text.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-paragraph',
			),
			'post-comments-widget'     => array(
				'title'       => __( 'Post Comments', 'elementor-addon' ),
				'description' => __( 'The comments of the current post with the comment form: avatars, replies, author badge, paging and full styling. Uses WordPress\' own comment system, so moderation and spam plugins keep working. Made for Single Post templates.', 'elementor-addon' ),
				'icon'        => 'dashicons-admin-comments',
			),
			'post-featured-image-widget' => array(
				'title'       => __( 'Post Featured Image', 'elementor-addon' ),
				'description' => __( 'The featured image of the current post or loop post, with size, ratio, link, fallback image and hover zoom.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-image',
			),
			'post-meta-widget'         => array(
				'title'       => __( 'Post Meta', 'elementor-addon' ),
				'description' => __( 'Author, date, last modified, time, comments and categories / tags of the current post or loop post, each with an optional icon.', 'elementor-addon' ),
				'icon'        => 'dashicons-info-outline',
			),
			'share-buttons-widget'     => array(
				'title'       => __( 'Share Buttons', 'elementor-addon' ),
				'description' => __( 'Share the post on Facebook, X, LinkedIn, WhatsApp, Telegram, Pinterest, Reddit or Email, plus Copy link and the device share sheet. No external scripts.', 'elementor-addon' ),
				'icon'        => 'dashicons-share',
			),
			'breadcrumbs-widget'       => array(
				'title'       => __( 'Breadcrumbs', 'elementor-addon' ),
				'description' => __( 'A Home › Category › Post trail for pages, posts, custom post types, products, archives, search and 404. Separator, icons, optional schema.org data. Made for Single Post templates.', 'elementor-addon' ),
				'icon'        => 'dashicons-arrow-right-alt2',
			),
			'post-navigation-widget'   => array(
				'title'       => __( 'Post Navigation', 'elementor-addon' ),
				'description' => __( 'Previous / next post links with label, title, featured image and arrows. Can stay inside the same category, skip terms and loop around. Made for Single Post templates.', 'elementor-addon' ),
				'icon'        => 'dashicons-leftright',
			),
			'table-of-contents-widget' => array(
				'title'       => __( 'Table of Contents', 'elementor-addon' ),
				'description' => __( 'A list of links built from the headings of the post or page: sticky, highlights the section being read, collapsible on mobile, with numbering and full styling. Made for Single Post templates.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-ol',
			),
			'reading-progress-widget'  => array(
				'title'       => __( 'Reading Progress Bar', 'elementor-addon' ),
				'description' => __( 'A bar that fills as the visitor reads the page or the post content: fixed to the top or bottom of the screen, or inline with a percentage.', 'elementor-addon' ),
				'icon'        => 'dashicons-leftright',
			),
			'section-template-widget'  => array(
				'title'       => __( 'Section Template', 'elementor-addon' ),
				'description' => __( 'Shows a reusable Section you built in Imagint Addons > Templates. Pick it from a list; change it once and it updates everywhere. The same section can also be shown with the [imagint_section] shortcode.', 'elementor-addon' ),
				'icon'        => 'dashicons-layout',
			),
			'bottom-nav-widget'        => array(
				'title'       => __( 'Mobile Bottom Nav', 'elementor-addon' ),
				'description' => __( 'App-style navigation bar fixed to the bottom of the screen on phones: icons with labels, active page highlight, WooCommerce cart count, hide on scroll and a full-width or floating style. Items can open an Off-Canvas panel.', 'elementor-addon' ),
				'icon'        => 'dashicons-smartphone',
			),
			'back-to-top-widget'       => array(
				'title'       => __( 'Back to Top', 'elementor-addon' ),
				'description' => __( 'A button that scrolls back to the top of the page. Floats in a corner and appears after scrolling, or sits inline. Icon, text, optional progress ring and full styling.', 'elementor-addon' ),
				'icon'        => 'dashicons-arrow-up-alt',
			),
			'announcement-bar-widget'  => array(
				'title'       => __( 'Announcement Bar', 'elementor-addon' ),
				'description' => __( 'A slim strip for a short notice with an optional link or button: inline or fixed to the top or bottom of the screen, rotating messages, a close button that remembers the choice, and start / end dates.', 'elementor-addon' ),
				'icon'        => 'dashicons-megaphone',
			),
			'social-float-widget'      => array(
				'title'       => __( 'Floating Social Buttons', 'elementor-addon' ),
				'description' => __( 'A round button fixed to the corner of the screen that opens a list of social / contact links (WhatsApp, Facebook, phone ...).', 'elementor-addon' ),
				'icon'        => 'dashicons-share',
			),
			'pricing-table-widget' => array(
				'title'       => __( 'Pricing Table', 'elementor-addon' ),
				'description' => __( 'Pricing plans side by side with a Monthly / Yearly switch, feature ticks and a featured plan.', 'elementor-addon' ),
				'icon'        => 'dashicons-money-alt',
			),
			'testimonial-carousel-widget' => array(
				'title'       => __( 'Testimonial Carousel', 'elementor-addon' ),
				'description' => __( 'Customer quotes with photo, name and star rating in a swipeable carousel.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-quote',
			),
			'team-member-widget' => array(
				'title'       => __( 'Team Member', 'elementor-addon' ),
				'description' => __( 'A card for one person with photo, role, bio and social links. Optional Person schema for search engines.', 'elementor-addon' ),
				'icon'        => 'dashicons-businessperson',
			),
			'flip-box-widget' => array(
				'title'       => __( 'Flip Box', 'elementor-addon' ),
				'description' => __( 'A card that flips (or fades, or slides) to show a back side on hover, focus or tap.', 'elementor-addon' ),
				'icon'        => 'dashicons-image-flip-horizontal',
			),
			'icon-box-widget' => array(
				'title'       => __( 'Icon Box', 'elementor-addon' ),
				'description' => __( 'An icon, image or number with a title and text. Link the title, the box or a button.', 'elementor-addon' ),
				'icon'        => 'dashicons-info-outline',
			),
			'call-to-action-widget' => array(
				'title'       => __( 'Call to Action', 'elementor-addon' ),
				'description' => __( 'A banner with headline, text and one or two buttons on a colour, gradient or photo.', 'elementor-addon' ),
				'icon'        => 'dashicons-megaphone',
			),
			'data-table-widget' => array(
				'title'       => __( 'Data Table', 'elementor-addon' ),
				'description' => __( 'A table from a row-by-row builder, pasted CSV or spreadsheet cells, a CSV file or a Google Sheet, with sorting, search, pages and a fixed first column.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-table',
			),
			'charts-widget' => array(
				'title'       => __( 'Chart', 'elementor-addon' ),
				'description' => __( 'Bar, line, area, pie, doughnut, radar and polar charts from a pasted table or a Google Sheet.', 'elementor-addon' ),
				'icon'        => 'dashicons-chart-area',
			),
			'video-player-widget' => array(
				'title'       => __( 'Video', 'elementor-addon' ),
				'description' => __( 'YouTube, Vimeo or a video file behind a poster and play button, inline or in a lightbox.', 'elementor-addon' ),
				'icon'        => 'dashicons-video-alt3',
			),
			'video-gallery-widget' => array(
				'title'       => __( 'Video Gallery & Popup', 'elementor-addon' ),
				'description' => __( 'A grid of video thumbnails (YouTube, Vimeo or video files) that open in a pop-up player with previous / next, or one button that opens the pop-up. Category filter, automatic thumbnails, and nothing loads from YouTube or Vimeo until the visitor clicks.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-video',
			),
		);
	}

	/**
	 * Static metadata describing every extension (works on all widgets, not a widget itself).
	 * Keyed by the file name in extensions/ without ".php".
	 *
	 * @var array
	 */
	public static function extensions_meta() {
		return array(
			'extend-container'  => array(
				'title'       => __( 'Magic Scroll', 'elementor-addon' ),
				'description' => __( 'Scroll-linked effects (move, fade, blur, rotate, scale and more) in Advanced, for widgets and containers.', 'elementor-addon' ),
				'icon'        => 'dashicons-move',
			),
			'extend-floating'   => array(
				'title'       => __( 'Floating Effect', 'elementor-addon' ),
				'description' => __( 'Gentle floating animation for any widget.', 'elementor-addon' ),
				'icon'        => 'dashicons-cloud',
			),
			'extend-custom-css' => array(
				'title'       => __( 'Custom CSS (per element)', 'elementor-addon' ),
				'description' => __( 'A CSS box in Advanced for widgets and containers.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-code',
			),
			'extend-element-js' => array(
				'title'       => __( 'Custom JS (per element)', 'elementor-addon' ),
				'description' => __( 'A JavaScript box in Advanced for widgets and containers. The code runs on the live site for that element only.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-code',
			),
			'extend-custom-js'  => array(
				'title'       => __( 'Custom JS & PHP Manager', 'elementor-addon' ),
				'description' => __( 'Site-wide JavaScript scripts (with page targeting) and PHP snippets. Turning this off stops all your saved scripts and snippets from running.', 'elementor-addon' ),
				'icon'        => 'dashicons-media-code',
			),
			'extend-glass'      => array(
				'title'       => __( 'Glass & Gradient Border', 'elementor-addon' ),
				'description' => __( 'Glassmorphism (blur, translucent background) and animated gradient borders in Advanced, for widgets and containers.', 'elementor-addon' ),
				'icon'        => 'dashicons-art',
			),
			'extend-split-text' => array(
				'title'       => __( 'Split Text Reveal', 'elementor-addon' ),
				'description' => __( 'Animate headings and paragraphs letter by letter, word by word or line by line when they scroll into view (fade, slide from a mask, blur, zoom, rotate, typewriter), in Advanced.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-textcolor',
			),
			'extend-shape-mask' => array(
				'title'       => __( 'Shape Mask', 'elementor-addon' ),
				'description' => __( 'Cut any widget, image or container into a shape (circle, hexagon, star, arrow, blob, wave, slanted or torn edge), or use your own SVG/PNG mask, with a different shape per device and on hover, in Advanced.', 'elementor-addon' ),
				'icon'        => 'dashicons-star-filled',
			),
			'extend-tooltip'    => array(
				'title'       => __( 'Tooltip', 'elementor-addon' ),
				'description' => __( 'Show a styled tooltip on hover, focus or click for any widget or container, with position, animation and style options in Advanced.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-chat',
			),
			'extend-acf-dynamic' => array(
				'title'       => __( 'ACF & Post Dynamic Tags', 'elementor-addon' ),
				'description' => __( 'Adds ACF / custom field tags and post tags (Post URL, Title, Excerpt, Date, Author, Terms, Featured Image) and WooCommerce product tags (Price, Sale Price, Discount, SKU, Stock, Rating, Add to cart URL) to the Elementor dynamic (database) icon on any widget control. Works without Elementor Pro and in Loop Item templates.', 'elementor-addon' ),
				'icon'        => 'dashicons-database',
			),
			'extend-lazy-render' => array(
				'title'       => __( 'Lazy Render', 'elementor-addon' ),
				'description' => __( 'Skip drawing sections far below the screen until the visitor scrolls near them, so long pages load faster. No JavaScript, no extra files.', 'elementor-addon' ),
				'icon'        => 'dashicons-performance',
			),
			'extend-page-helpers' => array(
				'title'       => __( 'Page Helpers', 'elementor-addon' ),
				'description' => __( 'A reading progress bar for the whole site, turned on in Settings. (The Back to top button is now a widget; an old button from earlier versions keeps working until you switch it off.)', 'elementor-addon' ),
				'icon'        => 'dashicons-arrow-up-alt',
			),
			'extend-custom-cursor' => array(
				'title'       => __( 'Custom Cursor', 'elementor-addon' ),
				'description' => __( 'A custom mouse cursor for any widget or container: a dot with a smooth follower, optional blend mode and hover states (grow, label, image, hide). Everything is set in Advanced > Custom Cursor of the element.', 'elementor-addon' ),
				'icon'        => 'dashicons-marker',
			),
			'extend-conditional-visibility' => array(
				'title'       => __( 'Conditional Visibility', 'elementor-addon' ),
				'description' => __( 'Show or hide any widget or container by login state, user role, date, day, time, URL parameter, cookie, ACF/custom field value, WooCommerce cart, device type, browser or visitor country, in Advanced.', 'elementor-addon' ),
				'icon'        => 'dashicons-visibility',
			),
			'extend-schema' => array(
				'title'       => __( 'Schema Markup', 'elementor-addon' ),
				'description' => __( 'Search engine data for the pages you build in Elementor: adds the Product structured data WooCommerce leaves out when a product page is a custom template, and lets the Testimonial Carousel output Review data. (FAQ, Video, Breadcrumb, Opening hours and Person data are switches in the Accordion, Video, Breadcrumbs, Business Hours, Team Member and Author Box widgets.)', 'elementor-addon' ),
				'icon'        => 'dashicons-search',
			),
			'extend-mouse-parallax' => array(
				'title'       => __( 'Mouse Parallax', 'elementor-addon' ),
				'description' => __( 'The layers inside a container move at different depths as the mouse moves. Set in Advanced > Mouse Parallax.', 'elementor-addon' ),
				'icon'        => 'dashicons-images-alt2',
			),
			'extend-gradient-text' => array(
				'title'       => __( 'Gradient Text', 'elementor-addon' ),
				'description' => __( 'Fill headings and text with a gradient, still or moving, in Advanced > Gradient Text.', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-textcolor',
			),
			'extend-grain' => array(
				'title'       => __( 'Grain Overlay', 'elementor-addon' ),
				'description' => __( 'A fine noise texture for containers and widgets, so gradients look less flat. Set in Advanced > Grain Overlay.', 'elementor-addon' ),
				'icon'        => 'dashicons-grid-view',
			),
			'extend-click-fx' => array(
				'title'       => __( 'Click Effects', 'elementor-addon' ),
				'description' => __( 'Ripple on buttons, and confetti on a click, a sent form or add to cart. Set in Advanced > Click Effects.', 'elementor-addon' ),
				'icon'        => 'dashicons-megaphone',
			),
			'extend-image-reveal' => array(
				'title'       => __( 'Image Reveal', 'elementor-addon' ),
				'description' => __( 'Images open with a mask or a coloured curtain as they scroll into view. Set in Advanced > Image Reveal.', 'elementor-addon' ),
				'icon'        => 'dashicons-format-image',
			),
			'extend-tilt' => array(
				'title'       => __( '3D Tilt Hover', 'elementor-addon' ),
				'description' => __( 'Make any widget or container tip toward the mouse pointer, with optional glare and lifted content. Set in Advanced > 3D Tilt Hover.', 'elementor-addon' ),
				'icon'        => 'dashicons-image-rotate',
			),
			'extend-magnetic' => array(
				'title'       => __( 'Magnetic Hover', 'elementor-addon' ),
				'description' => __( 'Make any widget or container lean toward the mouse pointer as it comes near, then settle back. Strength, reach and smoothness are set in Advanced > Magnetic Hover.', 'elementor-addon' ),
				'icon'        => 'dashicons-admin-links',
			),
			'extend-stagger' => array(
				'title'       => __( 'Stagger Children', 'elementor-addon' ),
				'description' => __( 'Make the widgets inside a container appear one after the other as it scrolls into view (fade, slide, zoom, blur, rotate or reveal), with the order, delay and speed set in Advanced > Stagger Children. Icon List, Price List, Team Member and Logo Marquee can also stagger their own items (Advanced > Stagger Items).', 'elementor-addon' ),
				'icon'        => 'dashicons-editor-ol',
			),
			'extend-hover-fx' => array(
				'title'       => __( 'Hover Effects', 'elementor-addon' ),
				'description' => __( 'Ready-made hover looks for any widget or container, which can be mixed: Lift, Glow, Shine and Spotlight. Set in Advanced > Hover Effects.', 'elementor-addon' ),
				'icon'        => 'dashicons-admin-appearance',
			),
			'extend-animated-gradient' => array(
				'title'       => __( 'Animated Gradient Background', 'elementor-addon' ),
				'description' => __( 'A background of two to four colours that keeps moving (flow or spin) for containers. Set in Advanced > Animated Gradient Background.', 'elementor-addon' ),
				'icon'        => 'dashicons-color-picker',
			),
			'extend-sticky' => array(
				'title'       => __( 'Sticky', 'elementor-addon' ),
				'description' => __( 'Keep any widget or container on screen while the page scrolls: a sidebar next to long content, a table of contents, a header or a bottom bar. Set in Advanced > Sticky, with an offset, a switch per screen size and a hide-on-scroll-down option.', 'elementor-addon' ),
				'icon'        => 'dashicons-admin-post',
			),
			'extend-smooth-scroll' => array(
				'title'       => __( 'Smooth Scroll', 'elementor-addon' ),
				'description' => __( 'Gives the whole site soft, eased mouse-wheel scrolling (the Lenis library). Switched on and tuned in Imagint Addons > Settings > Smooth scroll.', 'elementor-addon' ),
				'icon'        => 'dashicons-sort',
			),
			'extend-page-transitions' => array(
				'title'       => __( 'Page Transitions', 'elementor-addon' ),
				'description' => __( 'A fade, slide or curtain effect when a visitor moves from one page of your site to another. Switched on in Imagint Addons > Settings > Page transitions.', 'elementor-addon' ),
				'icon'        => 'dashicons-controls-forward',
			),
			'extend-preloader' => array(
				'title'       => __( 'Page Preloader', 'elementor-addon' ),
				'description' => __( 'A loading cover (spinner, dots, progress bar, pulse or percentage counter, with your logo) that shows while the first page of a visit loads, then fades, slides or opens like a curtain. Switched on in Imagint Addons > Settings > Page preloader.', 'elementor-addon' ),
				'icon'        => 'dashicons-update',
			),
			'extend-cookie-consent' => array(
				'title'       => __( 'Cookie Consent', 'elementor-addon' ),
				'description' => __( 'A cookie notice for the whole site (GDPR style): Accept all, Reject all and a preferences dialog by category. It holds back the scripts you choose until the visitor agrees and speaks Google Consent Mode. Switched on in Imagint Addons > Settings > Cookie consent.', 'elementor-addon' ),
				'icon'        => 'dashicons-privacy',
			),
		);
	}

	public static function get_disabled_extensions() {
		$disabled = get_option( self::OPTION_DISABLED_EXTENSIONS, array() );
		return is_array( $disabled ) ? $disabled : array();
	}

	public static function is_extension_enabled( $slug ) {
		return ! in_array( $slug, self::get_disabled_extensions(), true );
	}

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		// Runs after every part of the addon has added its submenu item.
		add_action( 'admin_menu', array( $this, 'order_submenu' ), 100 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_elementor_addon_save_widgets', array( $this, 'handle_save_widgets' ) );
		add_action( 'admin_post_elementor_addon_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_elementor_addon_clear_loop_cache', array( $this, 'handle_clear_loop_cache' ) );
		add_action( 'admin_post_elementor_addon_regenerate_css', array( $this, 'handle_regenerate_css' ) );
		add_action( 'admin_post_elementor_addon_disable_unused', array( $this, 'handle_disable_unused' ) );
		add_action( 'admin_post_elementor_addon_undo_cleanup', array( $this, 'handle_undo_cleanup' ) );
		add_action( 'admin_post_elementor_addon_rescan_usage', array( $this, 'handle_rescan_usage' ) );

		// Keeps the "Used on" cache fresh (clears it when pages are saved/deleted).
		Widget_Usage::init();
	}

	public function register_menu() {
		add_menu_page(
			__( 'Imagint Addons', 'elementor-addon' ),
			__( 'Imagint Addons', 'elementor-addon' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_dashboard' ),
			'dashicons-star-filled',
			58
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard', 'elementor-addon' ),
			__( 'Dashboard', 'elementor-addon' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Widgets', 'elementor-addon' ),
			__( 'Widgets', 'elementor-addon' ),
			'manage_options',
			self::MENU_SLUG . '-widgets',
			array( $this, 'render_widgets' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'elementor-addon' ),
			__( 'Settings', 'elementor-addon' ),
			'manage_options',
			self::MENU_SLUG . '-settings',
			array( $this, 'render_settings' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'System Status', 'elementor-addon' ),
			__( 'System Status', 'elementor-addon' ),
			'manage_options',
			self::MENU_SLUG . '-status',
			array( $this, 'render_status' )
		);
	}

	/**
	 * Put the Imagint Addons submenu in a fixed order, whichever part of the
	 * plugin registered its item first. Items not listed (Templates, Form
	 * Submissions...) keep their relative order and go right after Widgets.
	 */
	public function order_submenu() {
		global $submenu;

		if ( empty( $submenu[ self::MENU_SLUG ] ) ) {
			return;
		}

		$order = array(
			self::MENU_SLUG,
			self::MENU_SLUG . '-widgets',
			'*', // Everything not named here.
			self::MENU_SLUG . '-woocommerce',
			'elementor-addon-dark-mode',
			'elementor-addon-custom-js',
			self::MENU_SLUG . '-settings',
			self::MENU_SLUG . '-status',
		);

		$rank = function ( $item ) use ( $order ) {
			$pos = array_search( $item[2], $order, true );
			return false === $pos ? array_search( '*', $order, true ) : $pos;
		};

		$items = array_values( $submenu[ self::MENU_SLUG ] );
		// usort is not stable on PHP < 8, so keep the original position as a tie-break.
		$keyed = array();
		foreach ( $items as $i => $item ) {
			$keyed[] = array( $rank( $item ), $i, $item );
		}
		usort(
			$keyed,
			function ( $a, $b ) {
				return $a[0] <=> $b[0] ?: $a[1] <=> $b[1];
			}
		);

		$submenu[ self::MENU_SLUG ] = array_column( $keyed, 2 ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, self::MENU_SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'elementor-addon-admin',
			Assets_Loader::url( 'assets/admin/admin.css' ),
			array(),
			Assets_Loader::version( 'assets/admin/admin.css' )
		);

		// System Status has a "Copy report" button.
		if ( false !== strpos( (string) $hook, self::MENU_SLUG . '-status' ) ) {
			wp_enqueue_script(
				'elementor-addon-system-status',
				Assets_Loader::url( 'assets/admin/system-status.js' ),
				array(),
				Assets_Loader::version( 'assets/admin/system-status.js' ),
				true
			);
		}

		// The Settings page has a "Choose image" button (Page preloader logo).
		if ( false !== strpos( (string) $hook, self::MENU_SLUG . '-settings' ) ) {
			wp_enqueue_media();
		}

		// Settings and WooCommerce are split into tabs that switch without reloading the page.
		if ( false !== strpos( (string) $hook, self::MENU_SLUG . '-settings' ) || false !== strpos( (string) $hook, self::MENU_SLUG . '-woocommerce' ) ) {
			wp_enqueue_script(
				'elementor-addon-settings',
				Assets_Loader::url( 'assets/admin/settings.js' ),
				array(),
				Assets_Loader::version( 'assets/admin/settings.js' ),
				true
			);
		}

		// The widgets manager has a search box, filters and an unsaved-changes bar.
		if ( false !== strpos( (string) $hook, self::MENU_SLUG . '-widgets' ) ) {
			wp_enqueue_script(
				'elementor-addon-admin',
				Assets_Loader::url( 'assets/admin/admin.js' ),
				array(),
				Assets_Loader::version( 'assets/admin/admin.js' ),
				true
			);
			wp_localize_script(
				'elementor-addon-admin',
				'EAAAdmin',
				array(
					'unsaved'   => __( 'You have unsaved changes.', 'elementor-addon' ),
					/* translators: %d: number of changed switches */
					'changes_n' => __( '%d unsaved changes', 'elementor-addon' ),
					'changes_1' => __( '1 unsaved change', 'elementor-addon' ),
					'none'      => __( 'No changes yet', 'elementor-addon' ),
				)
			);
		}
	}

	/**
	 * Add the plugin admin stylesheet to the Templates screens (they live under
	 * edit.php, so the hook check above does not match them).
	 */
	public static function enqueue_shared_style() {
		wp_enqueue_style(
			'elementor-addon-admin',
			Assets_Loader::url( 'assets/admin/admin.css' ),
			array(),
			Assets_Loader::version( 'assets/admin/admin.css' )
		);
	}

	/* ---------------------------------------------------------------
	 * Data helpers
	 * ------------------------------------------------------------- */

	/**
	 * Widget slugs that were renamed in 1.11.1 (old => new).
	 * Elementor widget names (get_name) are unchanged, so saved pages are not
	 * affected; this only keeps the admin "disabled" list working.
	 */
	private static $legacy_widget_slugs = array(
		'expanding-cards' => 'expanding-cards-widget',
		'scroll-image'    => 'scroll-image-widget',
	);

	public static function get_disabled_widgets() {
		$disabled = get_option( self::OPTION_DISABLED_WIDGETS, array() );
		if ( ! is_array( $disabled ) ) {
			return array();
		}

		$migrated = array_map(
			function ( $slug ) {
				return isset( self::$legacy_widget_slugs[ $slug ] ) ? self::$legacy_widget_slugs[ $slug ] : $slug;
			},
			$disabled
		);
		$migrated = array_values( array_unique( $migrated ) );

		// Persist once so the stored option uses the new slugs.
		if ( $migrated !== array_values( $disabled ) ) {
			update_option( self::OPTION_DISABLED_WIDGETS, $migrated );
		}

		return $migrated;
	}

	public static function is_widget_enabled( $slug ) {
		return ! in_array( $slug, self::get_disabled_widgets(), true );
	}

	/** Loading animations of the Page Preloader (value => label). */
	public static function preloader_styles() {
		return array(
			'spinner' => __( 'Spinner', 'elementor-addon' ),
			'dots'    => __( 'Bouncing dots', 'elementor-addon' ),
			'bar'     => __( 'Progress bar', 'elementor-addon' ),
			'pulse'   => __( 'Pulse', 'elementor-addon' ),
			'counter' => __( 'Percentage counter', 'elementor-addon' ),
		);
	}

	/** Ways the Page Preloader leaves (value => label). */
	public static function preloader_exits() {
		return array(
			'fade'    => __( 'Fade out', 'elementor-addon' ),
			'slide'   => __( 'Slide up', 'elementor-addon' ),
			'curtain' => __( 'Curtain (two panels open)', 'elementor-addon' ),
		);
	}

	/** Blend modes offered for the Custom Cursor (value => label). */
	public static function cursor_blend_modes() {
		return array(
			'normal'     => __( 'None', 'elementor-addon' ),
			'difference' => __( 'Difference (inverts what is underneath)', 'elementor-addon' ),
			'exclusion'  => __( 'Exclusion (softer inversion)', 'elementor-addon' ),
			'overlay'    => __( 'Overlay', 'elementor-addon' ),
			'soft-light' => __( 'Soft light', 'elementor-addon' ),
			'hard-light' => __( 'Hard light', 'elementor-addon' ),
			'screen'     => __( 'Screen (lightens)', 'elementor-addon' ),
			'multiply'   => __( 'Multiply (darkens)', 'elementor-addon' ),
		);
	}

	public static function get_settings() {
		$defaults = array(
			// Translated only from init on: shop features read the settings on plugins_loaded.
			'category_label'      => did_action( 'init' ) ? __( 'Imagint Widgets', 'elementor-addon' ) : 'Imagint Widgets',
			'google_maps_api_key' => '',
			'loop_cache_ttl'      => 300, // Seconds the Loop Grid "Load more" / filter responses are kept. 0 = off.
			// Google reCAPTCHA for the Form widget (v2 = "I'm not a robot" checkbox, v3 = invisible).
			'recaptcha_v2_site'   => '',
			'recaptcha_v2_secret' => '',
			'recaptcha_v3_site'   => '',
			'recaptcha_v3_secret' => '',
			// Cloudflare Turnstile and hCaptcha (alternatives to reCAPTCHA).
			'turnstile_site'      => '',
			'turnstile_secret'    => '',
			'hcaptcha_site'       => '',
			'hcaptcha_secret'     => '',
			// Social login of the Login / Register widget.
			'google_client_id'     => '',
			'google_client_secret' => '',
			'facebook_app_id'      => '',
			'facebook_app_secret'  => '',
			'social_autolink'      => '',
			// Page Helpers extension: back to top button and reading progress bar.
			'btt_enabled'         => '',
			'btt_position'        => 'right', // right | left
			'btt_shape'           => 'circle', // circle | rounded
			'btt_offset'          => 400,     // Scroll distance (px) before the button appears.
			'btt_size'            => 44,
			'btt_edge'            => 24,      // Distance from the screen edge (px).
			'btt_bg'              => '#6a4df0',
			'btt_fg'              => '#ffffff',
			'rp_enabled'          => '',
			'rp_position'         => 'top',   // top | bottom
			'rp_height'           => 4,
			'rp_color'            => '#6a4df0',
			'rp_scope'            => 'posts', // posts | singular | all
			'rp_selector'         => '',      // Optional CSS selector to measure instead of the whole page.
			// Style kit: shared look of the shop widgets. Empty = the widgets keep their own defaults.
			'sk_primary'          => '',
			'sk_on_primary'       => '',
			'sk_text'             => '',
			'sk_surface'          => '',
			'sk_border'           => '',
			'sk_accent'           => '',
			'sk_radius'           => '',      // 0 to 40 (px)
			'sk_shadow'           => '',      // none | soft | medium | strong
			// Smooth Scroll extension (Lenis): eased mouse-wheel scrolling for the whole site.
			'sm_enabled'          => '',
			'sm_duration'         => 1200,    // Milliseconds one scroll step glides for.
			'sm_wheel'            => 100,     // Wheel speed in percent.
			'sm_touch'            => '',      // Also smooth touch screens (off: phones keep their own scrolling).
			'sm_anchors'          => 'yes',   // Glide to #anchor links.
			'sm_offset'           => 0,       // Space (px) left above an anchor, for a sticky header.
			// Page Transitions extension: effect between two pages of the site.
			'pt_enabled'          => '',
			'pt_style'            => 'fade',  // fade | slide | curtain
			'pt_color'            => '#ffffff',
			'pt_duration'         => 500,     // Milliseconds for each half of the effect.
			'pt_exclude'          => '',      // Extra CSS selector of links that must not use the effect.
			'pt_morph'            => '',      // Shared-element morph from a card image to the next page.
			'pt_morph_selector'   => '',      // Extra CSS selector for the main image on that page.
			// Page Preloader extension: a loading cover while the first page of a visit loads.
			'pl_enabled'          => '',
			'pl_style'            => 'spinner', // spinner | dots | bar | pulse | counter
			'pl_exit'             => 'fade',    // fade | slide | curtain
			'pl_bg'               => '#ffffff',
			'pl_color'            => '#6a4df0',
			'pl_logo'             => '',        // Web address of a logo shown above the animation.
			'pl_text'             => '',        // A short line under the animation.
			'pl_size'             => 64,        // Size of the animation / logo (px).
			'pl_min'              => 600,       // Shortest time the cover stays (ms).
			'pl_max'              => 6000,      // Longest time it can stay (ms).
			'pl_once'             => 'yes',     // Only the first page of a browser session.
			'pl_scope'            => 'all',     // all | home
			// Cookie Consent extension: notice and preferences for the whole site.
			'cc_enabled'          => '',
			'cc_layout'           => 'bar-bottom', // bar-bottom | bar-top | box-left | box-right | modal
			'cc_reject'           => 'yes',   // Show Reject all next to Accept all.
			'cc_cat_preferences'  => '',
			'cc_cat_analytics'    => 'yes',
			'cc_cat_marketing'    => 'yes',
			'cc_title'            => '',      // Empty = the translated default text.
			'cc_message'          => '',
			'cc_accept_label'     => '',
			'cc_reject_label'     => '',
			'cc_customize_label'  => '',
			'cc_save_label'       => '',
			'cc_policy_url'       => '',      // Empty = the WordPress privacy policy page.
			'cc_days'             => 180,     // How long a choice is remembered.
			'cc_version'          => '1',     // Change it to ask everyone again.
			'cc_fab'              => 'yes',   // Small button that reopens the preferences.
			'cc_fab_pos'          => 'left',  // left | right
			'cc_gcm'              => 'yes',   // Google Consent Mode v2.
			'cc_bg'               => '#ffffff',
			'cc_text'             => '#1f2937',
			'cc_accent'           => '#111827',
			'cc_on_accent'        => '#ffffff',
			'cc_radius'           => 12,
			'cc_scripts_preferences' => '',   // <script> tags held back until the category is allowed.
			'cc_scripts_analytics'   => '',
			'cc_scripts_marketing'   => '',
			// Variation Swatches (WooCommerce): colour, picture and text buttons instead of the variation dropdowns.
			'sw_enabled'          => '',
			'sw_shape'            => 'circle', // circle | rounded | square
			'sw_size'             => 36,
			'sw_selected'         => '#111827',
			'sw_unavailable'      => 'cross', // cross | blur | hide
			'sw_tooltip'          => 'yes',
			'sw_labels'           => 'yes',
			'sw_show_value'       => 'yes',
			// WooCommerce tab: features switched off (comma list), and the options of Wishlist, Compare and Recently viewed.
			'woo_off'             => '',
			'wl_storage'          => 'auto', // auto | cookie
			'wl_max'              => 100,
			'cmp_max'             => 4,
			'rv_max'              => 20,
			// Duplicate posts, pages and custom post types (row link, bulk action, Publish box link).
			'dup_enabled'         => 'yes',
			'dup_off'             => '', // Comma list of post types that do NOT get the link.
			'dup_status'          => 'draft', // draft | pending | same
			'dup_suffix'          => did_action( 'init' ) ? __( '(Copy)', 'elementor-addon' ) : '(Copy)',
			'dup_after'           => 'list', // list | edit
			// Data & privacy: delete stored Form Submissions and uploaded files when the plugin is deleted.
			'delete_data_on_uninstall' => '',
		);
		$settings = get_option( self::OPTION_SETTINGS, array() );
		return wp_parse_args( is_array( $settings ) ? $settings : array(), $defaults );
	}

	/* ---------------------------------------------------------------
	 * Layout helpers shared by the Dashboard, Widgets, Settings and
	 * Templates screens
	 * ------------------------------------------------------------- */

	/**
	 * Widget categories, in the order they are shown.
	 * Used only to group the list; it does not change how a widget works.
	 *
	 * @return array key => array( label, icon )
	 */
	public static function widget_groups() {
		return array(
			'widgets'   => array( __( 'Widgets', 'elementor-addon' ), 'dashicons-screenoptions' ),
			'post-item' => array( __( 'Post Item Widgets', 'elementor-addon' ), 'dashicons-grid-view' ),
			'store'     => array( __( 'Store Widgets', 'elementor-addon' ), 'dashicons-cart' ),
		);
	}

	/**
	 * Which category each widget belongs to (widget slug => category key).
	 * Only the Post Item widgets (the ones built for Loop Item templates and
	 * single posts) and the Store (WooCommerce) widgets are listed; every other
	 * widget, including a new one, lands in "Widgets", so adding a widget never
	 * breaks the page.
	 */
	private static function widget_group_map() {
		return array(
			'post-title-widget'          => 'post-item',
			'post-content-widget'        => 'post-item',
			'post-excerpt-widget'        => 'post-item',
			'post-featured-image-widget' => 'post-item',
			'post-meta-widget'           => 'post-item',
			'post-comments-widget'       => 'post-item',
			'breadcrumbs-widget'         => 'post-item',
			'share-buttons-widget'       => 'post-item',
			'post-navigation-widget'     => 'post-item',
			'table-of-contents-widget'   => 'post-item',
			// Store (WooCommerce) widgets.
			'add-to-cart-widget'         => 'store',
			'mini-cart-widget'           => 'store',
			'wishlist-button-widget'     => 'store',
			'wishlist-counter-widget'    => 'store',
			'wishlist-share-widget'      => 'store',
			'recently-viewed-widget'     => 'store',
			'cross-sells-widget'         => 'store',
			'compare-button-widget'      => 'store',
			'frequently-bought-widget'   => 'store',
			'woo-page-widget'            => 'store',
			'order-tracking-widget'      => 'store',
			'compare-bar-widget'         => 'store',
			'compare-table-widget'       => 'store',
			'product-gallery-widget'     => 'store',
			'product-tabs-widget'        => 'store',
			'product-price-widget'       => 'store',
			'product-rating-widget'      => 'store',
			'product-sale-badge-widget'  => 'store',
			'product-stock-widget'       => 'store',
			'product-stock-progress-widget' => 'store',
			'product-meta-widget'        => 'store',
			'quick-view-widget'          => 'store',
			'product-filter-widget'      => 'store',
			'product-360-widget'         => 'store',
			'quote-button-widget'        => 'store',
			'whatsapp-order-widget'      => 'store',
		);
	}

	/**
	 * Group key of one widget (falls back to "widgets").
	 *
	 * @param string $slug Widget file slug, e.g. "timeline-widget".
	 * @return string
	 */
	public static function widget_group_key( $slug ) {
		$map    = self::widget_group_map();
		$groups = self::widget_groups();
		return ( isset( $map[ $slug ] ) && isset( $groups[ $map[ $slug ] ] ) ) ? $map[ $slug ] : 'widgets';
	}

	/**
	 * Categories for the filter chips on the Widgets screen.
	 * Only used to filter that screen; it does not change how a widget works
	 * or which category it has in the Elementor editor panel.
	 *
	 * @return array key => array( label, icon )
	 */
	public static function widget_filter_categories() {
		return array(
			'gallery'   => array( __( 'Gallery & Images', 'elementor-addon' ), 'dashicons-format-gallery' ),
			'motion'    => array( __( 'Motion & Scroll', 'elementor-addon' ), 'dashicons-controls-play' ),
			'content'   => array( __( 'Content & Text', 'elementor-addon' ), 'dashicons-text-page' ),
			'marketing' => array( __( 'Cards & Marketing', 'elementor-addon' ), 'dashicons-megaphone' ),
			'data'      => array( __( 'Data & Media', 'elementor-addon' ), 'dashicons-chart-bar' ),
			'loop'      => array( __( 'Loop & Filters', 'elementor-addon' ), 'dashicons-update' ),
			'post-item' => array( __( 'Post Item', 'elementor-addon' ), 'dashicons-admin-post' ),
			'nav'       => array( __( 'Navigation', 'elementor-addon' ), 'dashicons-menu' ),
			'forms'     => array( __( 'Forms & Maps', 'elementor-addon' ), 'dashicons-location-alt' ),
			'store'     => array( __( 'Store', 'elementor-addon' ), 'dashicons-cart' ),
			'other'     => array( __( 'Other', 'elementor-addon' ), 'dashicons-admin-generic' ),
		);
	}

	/**
	 * Filter category of each widget (widget slug => key of widget_filter_categories()).
	 * A widget that is not listed lands in "other", so a new widget never breaks the page.
	 */
	private static function widget_filter_map() {
		$map = array(
			'gallery'   => array( 'before-after-widget', 'image-hotspots-widget', 'bento-gallery-widget', 'bento-grid-widget', 'bento-flip-grid-widget', 'coverflow-gallery-widget', 'diamond-gallery-widget', 'filterable-gallery-widget', 'video-gallery-widget', 'photo-album-widget', 'image-carousel-thumbs-widget', 'side-image-slider-widget', 'scroll-image-widget' ),
			'motion'    => array( 'circular-orbit-widget', 'horizontal-scroll-widget', 'scrollytelling-widget', 'image-trail-widget', 'svg-line-draw-widget', 'lottie-player-widget', 'logo-marquee-widget', 'text-marquee-widget', 'animated-headline-widget', 'animated-counter-widget', 'expanding-cards-widget', 'flex-hover-cards-widget', 'stack-cards-widget' ),
			'content'   => array( 'nested-carousel-widget', 'read-more-widget', 'accordion-widget', 'tabs-image-widget', 'timeline-widget', 'horizontal-timeline-widget', 'process-steps-widget', 'icon-list-widget', 'text-path-widget', 'plain-tabs-widget', 'pull-quote-widget', 'countdown-timer-widget', 'business-hours-widget', 'section-template-widget' ),
			'marketing' => array( 'star-rating-widget', 'announcement-bar-widget', 'pricing-table-widget', 'price-list-widget', 'testimonial-carousel-widget', 'team-member-widget', 'flip-box-widget', 'icon-box-widget', 'call-to-action-widget', 'project-showcase-widget' ),
			'data'      => array( 'data-table-widget', 'charts-widget', 'progress-bar-widget', 'video-player-widget', 'audio-player-widget' ),
			'loop'      => array( 'loop-grid-widget', 'loop-carousel-widget', 'loop-filter-widget', 'loop-dropdown-filter-widget' ),
			'post-item' => array( 'post-title-widget', 'post-content-widget', 'post-excerpt-widget', 'post-featured-image-widget', 'post-meta-widget', 'post-comments-widget', 'breadcrumbs-widget', 'share-buttons-widget', 'post-navigation-widget', 'table-of-contents-widget', 'author-box-widget' ),
			'nav'       => array( 'nav-menu-widget', 'mega-menu-widget', 'off-canvas-widget', 'search-form-widget', 'site-logo-widget', 'bottom-nav-widget', 'back-to-top-widget', 'social-icons-widget', 'social-float-widget', 'reading-progress-widget' ),
			'forms'     => array( 'form-widget', 'login-register-widget', 'map-locator-widget' ),
			'store'     => array( 'order-tracking-widget', 'add-to-cart-widget', 'mini-cart-widget', 'wishlist-button-widget', 'wishlist-counter-widget', 'wishlist-share-widget', 'recently-viewed-widget', 'cross-sells-widget', 'compare-button-widget', 'frequently-bought-widget', 'woo-page-widget', 'compare-bar-widget', 'compare-table-widget', 'product-gallery-widget', 'product-tabs-widget', 'product-price-widget', 'product-rating-widget', 'product-sale-badge-widget', 'product-stock-widget', 'product-stock-progress-widget', 'product-meta-widget', 'quick-view-widget', 'product-filter-widget' ),
		);

		$flat = array();
		foreach ( $map as $key => $slugs ) {
			foreach ( $slugs as $slug ) {
				$flat[ $slug ] = $key;
			}
		}
		return $flat;
	}

	/**
	 * Filter category key of one widget (falls back to "other").
	 *
	 * @param string $slug Widget file slug, e.g. "timeline-widget".
	 * @return string
	 */
	public static function widget_filter_key( $slug ) {
		$map = self::widget_filter_map();
		return isset( $map[ $slug ] ) ? $map[ $slug ] : 'other';
	}

	/**
	 * Widgets grouped by category (empty categories left out).
	 *
	 * @param array $widgets Output of widgets_meta().
	 * @return array key => array( 'label', 'icon', 'items' => slug => meta )
	 */
	public static function grouped_widgets( $widgets ) {
		$groups = self::widget_groups();
		$map    = self::widget_group_map();
		$out    = array();

		foreach ( $groups as $key => $group ) {
			$out[ $key ] = array(
				'label' => $group[0],
				'icon'  => $group[1],
				'items' => array(),
			);
		}

		foreach ( $widgets as $slug => $meta ) {
			$key = isset( $map[ $slug ], $out[ $map[ $slug ] ] ) ? $map[ $slug ] : 'widgets';
			$out[ $key ]['items'][ $slug ] = $meta;
		}

		return array_filter(
			$out,
			function ( $group ) {
				return ! empty( $group['items'] );
			}
		);
	}

	/**
	 * Pages in the top navigation of the plugin screens.
	 *
	 * @return array key => array( label, url, icon )
	 */
	public static function nav_items() {
		$items = array(
			'dashboard' => array( __( 'Dashboard', 'elementor-addon' ), admin_url( 'admin.php?page=' . self::MENU_SLUG ), 'dashicons-dashboard' ),
			'widgets'   => array( __( 'Widgets', 'elementor-addon' ), admin_url( 'admin.php?page=' . self::MENU_SLUG . '-widgets' ), 'dashicons-screenoptions' ),
		);

		if ( class_exists( 'Imagint_Theme_Builder' ) ) {
			$items['templates'] = array( __( 'Templates', 'elementor-addon' ), admin_url( 'edit.php?post_type=' . Imagint_Theme_Builder::CPT ), 'dashicons-layout' );
		}

		if ( class_exists( 'Imagint_Woo_Settings' ) ) {
			$items['woocommerce'] = array( __( 'WooCommerce', 'elementor-addon' ), Imagint_Woo_Settings::page_url(), 'dashicons-cart' );
		}

		if ( class_exists( 'Imagint_Form_Handler' ) ) {
			$items['submissions'] = array( __( 'Form Submissions', 'elementor-addon' ), admin_url( 'edit.php?post_type=' . Imagint_Form_Handler::CPT ), 'dashicons-email-alt' );
		}

		$items['settings'] = array( __( 'Settings', 'elementor-addon' ), admin_url( 'admin.php?page=' . self::MENU_SLUG . '-settings' ), 'dashicons-admin-settings' );
		$items['status']   = array( __( 'System Status', 'elementor-addon' ), admin_url( 'admin.php?page=' . self::MENU_SLUG . '-status' ), 'dashicons-heart' );

		return $items;
	}

	/**
	 * The dark header with the page title and the navigation between the
	 * plugin's own screens.
	 *
	 * @param string $current  Key from nav_items().
	 * @param string $title    Page title.
	 * @param string $subtitle One short line under the title.
	 * @param array  $actions  Buttons: array( array( 'label', 'url', 'primary' => bool ) ).
	 * @param bool   $header_end Print the <hr class="wp-header-end"> marker. Pass false on WordPress list/edit
	 *                           screens that already print their own, so admin notices are not copied twice.
	 */
	public static function render_masthead( $current, $title, $subtitle = '', $actions = array(), $header_end = true ) {
		?>
		<header class="eaa-masthead">
			<div class="eaa-masthead-top">
				<span class="eaa-mark" aria-hidden="true"><span class="dashicons dashicons-star-filled"></span></span>
				<div class="eaa-masthead-text">
					<h1><?php echo esc_html( $title ); ?></h1>
					<?php if ( '' !== $subtitle ) : ?>
						<p class="eaa-subtitle"><?php echo esc_html( $subtitle ); ?></p>
					<?php endif; ?>
				</div>
				<?php if ( ! empty( $actions ) ) : ?>
					<div class="eaa-masthead-actions">
						<?php foreach ( $actions as $action ) : ?>
							<a class="button <?php echo ! empty( $action['primary'] ) ? 'button-primary' : 'button-secondary'; ?>" href="<?php echo esc_url( $action['url'] ); ?>"><?php echo esc_html( $action['label'] ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<nav class="eaa-nav" aria-label="<?php esc_attr_e( 'Imagint Addons', 'elementor-addon' ); ?>">
				<?php foreach ( self::nav_items() as $key => $item ) : ?>
					<a href="<?php echo esc_url( $item[1] ); ?>" class="eaa-nav-link<?php echo $key === $current ? ' is-current' : ''; ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>>
						<span class="dashicons <?php echo esc_attr( $item[2] ); ?>" aria-hidden="true"></span>
						<?php echo esc_html( $item[0] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
		</header>
		<?php if ( $header_end ) : ?>
			<hr class="wp-header-end" />
		<?php endif; ?>
		<?php
	}

	/* ---------------------------------------------------------------
	 * Page renderers
	 * ------------------------------------------------------------- */

	public function render_dashboard() {
		$widgets  = self::widgets_meta();
		$disabled = self::get_disabled_widgets();
		$total    = count( $widgets );
		$active   = $total - count( array_intersect( $disabled, array_keys( $widgets ) ) );

		$extensions          = self::extensions_meta();
		$disabled_extensions = self::get_disabled_extensions();
		$ext_total           = count( $extensions );
		$ext_active          = $ext_total - count( array_intersect( $disabled_extensions, array_keys( $extensions ) ) );

		$groups = self::grouped_widgets( $widgets );

		// Templates (Theme Builder), when it is loaded.
		$tpl_live  = 0;
		$tpl_draft = 0;
		$has_tpl   = class_exists( 'Imagint_Theme_Builder' );
		if ( $has_tpl ) {
			$counts    = wp_count_posts( Imagint_Theme_Builder::CPT );
			$tpl_live  = isset( $counts->publish ) ? (int) $counts->publish : 0;
			$tpl_draft = isset( $counts->draft ) ? (int) $counts->draft : 0;
		}

		// Disabled widgets that pages still use. Read from the saved scan only:
		// the dashboard never starts a scan by itself.
		$still_used = array();
		$saved      = get_option( Widget_Usage::OPTION, null );
		if ( is_array( $saved ) && isset( $saved['data'] ) && is_array( $saved['data'] ) ) {
			foreach ( $disabled as $slug ) {
				if ( isset( $widgets[ $slug ], $saved['data'][ $slug ]['count'] ) && (int) $saved['data'][ $slug ]['count'] > 0 ) {
					$still_used[ $slug ] = $widgets[ $slug ]['title'];
				}
			}
		}

		include ELEMENTOR_ADDON_PATH . 'includes/admin-views/dashboard.php';
	}

	public function render_widgets() {
		$widgets             = self::widgets_meta();
		$disabled            = self::get_disabled_widgets();
		$extensions          = self::extensions_meta();
		$disabled_extensions = self::get_disabled_extensions();
		$usage               = Widget_Usage::get();
		$groups              = self::grouped_widgets( $widgets );

		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'widgets'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = 'extensions' === $tab ? 'extensions' : 'widgets';

		include ELEMENTOR_ADDON_PATH . 'includes/admin-views/widgets.php';
	}

	public function render_status() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		$tab = self::status_tab();

		if ( 'performance' === $tab ) {
			$perf = Performance_Report::collect();

			include ELEMENTOR_ADDON_PATH . 'includes/admin-views/status-performance.php';
			return;
		}

		$groups = System_Status::collect();
		$tally  = System_Status::tally( $groups );
		$report = System_Status::to_text( $groups );

		include ELEMENTOR_ADDON_PATH . 'includes/admin-views/status.php';
	}

	/**
	 * Tabs of the System Status screen, in display order.
	 *
	 * @return string[] Tab keys.
	 */
	public static function status_tabs() {
		return array( 'overview', 'performance' );
	}

	/**
	 * The System Status tab asked for in the URL (?tab=). Anything that is not a
	 * known tab shows the overview.
	 *
	 * @return string
	 */
	public static function status_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification -- only picks which tab is shown, nothing is saved from it.
		$raw = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		return in_array( $raw, self::status_tabs(), true ) ? $raw : 'overview';
	}

	/**
	 * Tabs of the Settings screen, in display order.
	 *
	 * @return string[] Tab keys.
	 */
	public static function settings_tabs() {
		return array( 'general', 'forms', 'advanced', 'backup' );
	}

	/**
	 * The Settings tab asked for in the URL (?tab=) or the submitted form.
	 * Falls back to "general" for anything that is not a known tab.
	 *
	 * @param string $default Tab to use when none (or an unknown one) is sent.
	 * @return string
	 */
	public static function settings_tab( $default = 'general' ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- only picks which tab is shown or returned to, nothing is saved from it.
		$raw = isset( $_REQUEST['tab'] ) ? sanitize_key( wp_unslash( $_REQUEST['tab'] ) ) : '';
		return in_array( $raw, self::settings_tabs(), true ) ? $raw : $default;
	}

	public function render_settings() {
		$settings = self::get_settings();

		include ELEMENTOR_ADDON_PATH . 'includes/admin-views/settings.php';
	}

	/* ---------------------------------------------------------------
	 * Form handlers
	 * ------------------------------------------------------------- */

	public function handle_save_widgets() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		$widgets = self::widgets_meta();
		$enabled = isset( $_POST['enabled_widgets'] ) ? (array) wp_unslash( $_POST['enabled_widgets'] ) : array();
		$enabled = array_map( 'sanitize_key', $enabled );
		$disabled = array_values( array_diff( array_keys( $widgets ), $enabled ) );

		update_option( self::OPTION_DISABLED_WIDGETS, $disabled );
		// A manual save is the new choice, so there is nothing left to undo.
		delete_option( self::OPTION_LAST_CLEANUP );

		// Extensions (only when the form included them).
		if ( isset( $_POST['extensions_submitted'] ) ) {
			$enabled_ext  = isset( $_POST['enabled_extensions'] ) ? (array) wp_unslash( $_POST['enabled_extensions'] ) : array();
			$enabled_ext  = array_map( 'sanitize_key', $enabled_ext );
			$disabled_ext = array_values( array_diff( array_keys( self::extensions_meta() ), $enabled_ext ) );
			update_option( self::OPTION_DISABLED_EXTENSIONS, $disabled_ext );
		}

		// Come back to the tab the person was on.
		$args = array(
			'page'    => self::MENU_SLUG . '-widgets',
			'updated' => '1',
		);
		if ( isset( $_POST['tab'] ) && 'extensions' === sanitize_key( wp_unslash( $_POST['tab'] ) ) ) {
			$args['tab'] = 'extensions';
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Switch off the ticked widgets that a fresh scan still finds on no page. */
	public function handle_disable_unused() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}
		check_admin_referer( self::NONCE_ACTION );

		$ticked   = isset( $_POST['unused'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['unused'] ) ) : array();
		$disabled = self::get_disabled_widgets();
		$scan     = Widget_Usage::rescan();
		$off      = array_values( array_intersect( Widget_Usage::unused( $scan['data'], $disabled ), $ticked ) );

		if ( $off ) {
			update_option( self::OPTION_DISABLED_WIDGETS, array_values( array_unique( array_merge( $disabled, $off ) ) ) );
			update_option( self::OPTION_LAST_CLEANUP, $off, false );
		}

		wp_safe_redirect( add_query_arg( array( 'page' => self::MENU_SLUG . '-widgets', 'cleaned' => count( $off ) ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Switch the widgets of the last cleanup back on. */
	public function handle_undo_cleanup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}
		check_admin_referer( self::NONCE_ACTION );

		$last = (array) get_option( self::OPTION_LAST_CLEANUP, array() );
		update_option( self::OPTION_DISABLED_WIDGETS, array_values( array_diff( self::get_disabled_widgets(), $last ) ) );
		delete_option( self::OPTION_LAST_CLEANUP );

		wp_safe_redirect( add_query_arg( array( 'page' => self::MENU_SLUG . '-widgets', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_rescan_usage() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		Widget_Usage::rescan();

		// The Performance tab of System Status has its own Rescan button and returns there.
		// Only this one known value is honoured, so the redirect can never be steered elsewhere.
		$back = isset( $_GET['return'] ) ? sanitize_key( wp_unslash( $_GET['return'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked above.

		if ( 'status' === $back ) {
			$args = array(
				'page'      => self::MENU_SLUG . '-status',
				'tab'       => 'performance',
				'rescanned' => '1',
			);
		} else {
			$args = array(
				'page'      => self::MENU_SLUG . '-widgets',
				'rescanned' => '1',
			);
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_clear_loop_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		// Changing the version makes every cached response unreachable straight away.
		Imagint_Loop_Ajax::bump_cache_version();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'          => self::MENU_SLUG . '-settings',
					'tab'           => 'advanced',
					'cache_cleared' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Clear Elementor's generated CSS files. Elementor rebuilds each page's CSS the
	 * next time that page is viewed, which is what Elementor > Tools > "Regenerate
	 * CSS & Data" does too.
	 */
	public function handle_regenerate_css() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		$result = '0';
		if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
			$result = '1';
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'            => self::MENU_SLUG . '-settings',
					'tab'             => 'advanced',
					'css_regenerated' => $result,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		$settings = self::get_settings();

		if ( isset( $_POST['category_label'] ) ) {
			$settings['category_label'] = sanitize_text_field( wp_unslash( $_POST['category_label'] ) );
		}

		if ( isset( $_POST['google_maps_api_key'] ) ) {
			// API keys are plain letters, digits, dashes and underscores.
			$settings['google_maps_api_key'] = preg_replace( '/[^A-Za-z0-9_\-]/', '', wp_unslash( $_POST['google_maps_api_key'] ) );
		}

		if ( isset( $_POST['loop_cache_ttl'] ) ) {
			// Whole seconds, 0 (off) to one day.
			$settings['loop_cache_ttl'] = min( DAY_IN_SECONDS, absint( wp_unslash( $_POST['loop_cache_ttl'] ) ) );
		}

		// Captcha keys (reCAPTCHA v2 / v3, Turnstile, hCaptcha). Site keys are plain text; a secret key is only
		// replaced when a new one is typed (the box is always shown empty) or when its "remove" box is ticked.
		foreach ( array( 'recaptcha_v2', 'recaptcha_v3', 'turnstile', 'hcaptcha' ) as $prefix ) {
			$site   = $prefix . '_site';
			$secret = $prefix . '_secret';

			if ( isset( $_POST[ $site ] ) ) {
				$settings[ $site ] = preg_replace( '/[^A-Za-z0-9_\-]/', '', wp_unslash( $_POST[ $site ] ) );
			}
			if ( ! empty( $_POST[ 'clear_' . $secret ] ) ) {
				$settings[ $secret ] = '';
			} elseif ( ! empty( $_POST[ $secret ] ) ) {
				$settings[ $secret ] = preg_replace( '/[^A-Za-z0-9_\-]/', '', wp_unslash( $_POST[ $secret ] ) );
			}
		}

		// Social login keys. Same rule for secrets as above: empty box = keep the saved one.
		if ( isset( $_POST['social_present'] ) ) {
			foreach ( array( 'google_client_id', 'facebook_app_id' ) as $key ) {
				if ( isset( $_POST[ $key ] ) ) {
					$settings[ $key ] = preg_replace( '/[^A-Za-z0-9_.\-]/', '', wp_unslash( $_POST[ $key ] ) );
				}
			}
			foreach ( array( 'google_client_secret', 'facebook_app_secret' ) as $key ) {
				if ( ! empty( $_POST[ 'clear_' . $key ] ) ) {
					$settings[ $key ] = '';
				} elseif ( ! empty( $_POST[ $key ] ) ) {
					$settings[ $key ] = preg_replace( '/[^A-Za-z0-9_.\-]/', '', wp_unslash( $_POST[ $key ] ) );
				}
			}
			$settings['social_autolink'] = ! empty( $_POST['social_autolink'] ) ? 'yes' : '';
		}

		// Small sanitising helpers shared by the Page Helpers and Custom Cursor fields.
		$pick = function ( $key, $allowed, $fallback ) {
			$v = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : '';
			return in_array( $v, $allowed, true ) ? $v : $fallback;
		};
		$num  = function ( $key, $min, $max, $fallback ) {
			if ( ! isset( $_POST[ $key ] ) || '' === $_POST[ $key ] ) {
				return $fallback;
			}
			return max( $min, min( $max, absint( wp_unslash( $_POST[ $key ] ) ) ) );
		};
		$hex  = function ( $key, $fallback ) {
			$c = isset( $_POST[ $key ] ) ? sanitize_hex_color( wp_unslash( $_POST[ $key ] ) ) : '';
			return $c ? $c : $fallback;
		};

		// Page Helpers. The hidden marker tells us the fields were on the form, so an
		// unticked box really means "off" (not just "not sent").
		if ( isset( $_POST['ph_present'] ) ) {
			// The Back to top button is now a widget. Only a button switched on in an earlier
			// version still shows its checkbox here, so only then can it be switched off.
			if ( isset( $_POST['btt_present'] ) ) {
				$settings['btt_enabled'] = ! empty( $_POST['btt_enabled'] ) ? 'yes' : '';
			}

			$settings['rp_enabled']  = ! empty( $_POST['rp_enabled'] ) ? 'yes' : '';
			$settings['rp_position'] = $pick( 'rp_position', array( 'top', 'bottom' ), 'top' );
			$settings['rp_height']   = $num( 'rp_height', 1, 16, 4 );
			$settings['rp_color']    = $hex( 'rp_color', '#6a4df0' );
			$settings['rp_scope']    = $pick( 'rp_scope', array( 'posts', 'singular', 'all' ), 'posts' );
			$settings['rp_selector'] = isset( $_POST['rp_selector'] ) ? sanitize_text_field( wp_unslash( $_POST['rp_selector'] ) ) : '';
		}

		// Style kit. A colour is only kept when its box is ticked; an empty value means "use the widget's own look".
		if ( isset( $_POST['sk_present'] ) ) {
			foreach ( array_keys( Imagint_Style_Kit::color_fields() ) as $sk_key ) {
				$settings[ $sk_key ] = ! empty( $_POST[ 'use_' . $sk_key ] ) ? $hex( $sk_key, '' ) : '';
			}
			$settings['sk_radius'] = ( isset( $_POST['sk_radius'] ) && '' !== $_POST['sk_radius'] ) ? $num( 'sk_radius', 0, 40, 0 ) : '';
			$sk_shadow             = isset( $_POST['sk_shadow'] ) ? sanitize_key( wp_unslash( $_POST['sk_shadow'] ) ) : '';
			$settings['sk_shadow'] = isset( Imagint_Style_Kit::shadows()[ $sk_shadow ] ) ? $sk_shadow : '';
		}

		// Smooth Scroll. The hidden marker tells us the fields were on the form.
		if ( isset( $_POST['sm_present'] ) ) {
			$settings['sm_enabled']  = ! empty( $_POST['sm_enabled'] ) ? 'yes' : '';
			$settings['sm_duration'] = $num( 'sm_duration', 300, 3000, 1200 );
			$settings['sm_wheel']    = $num( 'sm_wheel', 30, 300, 100 );
			$settings['sm_touch']    = ! empty( $_POST['sm_touch'] ) ? 'yes' : '';
			$settings['sm_anchors']  = ! empty( $_POST['sm_anchors'] ) ? 'yes' : '';
			$settings['sm_offset']   = $num( 'sm_offset', 0, 400, 0 );
		}

		// Page Transitions. The hidden marker tells us the fields were on the form.
		if ( isset( $_POST['pt_present'] ) ) {
			$settings['pt_enabled']  = ! empty( $_POST['pt_enabled'] ) ? 'yes' : '';
			$settings['pt_style']    = $pick( 'pt_style', array( 'fade', 'slide', 'curtain' ), 'fade' );
			$settings['pt_color']    = $hex( 'pt_color', '#ffffff' );
			$settings['pt_duration'] = $num( 'pt_duration', 150, 1500, 500 );
			$settings['pt_morph']    = ! empty( $_POST['pt_morph'] ) ? 'yes' : '';
			$settings['pt_morph_selector'] = isset( $_POST['pt_morph_selector'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['pt_morph_selector'] ) ), 0, 200 ) : '';
			$settings['pt_exclude']  = isset( $_POST['pt_exclude'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['pt_exclude'] ) ), 0, 200 ) : '';
		}

		// Page Preloader. The hidden marker tells us the fields were on the form.
		if ( isset( $_POST['pl_present'] ) ) {
			$settings['pl_enabled'] = ! empty( $_POST['pl_enabled'] ) ? 'yes' : '';
			$settings['pl_style']   = $pick( 'pl_style', array_keys( self::preloader_styles() ), 'spinner' );
			$settings['pl_exit']    = $pick( 'pl_exit', array_keys( self::preloader_exits() ), 'fade' );
			$settings['pl_bg']      = $hex( 'pl_bg', '#ffffff' );
			$settings['pl_color']   = $hex( 'pl_color', '#6a4df0' );
			$settings['pl_logo']    = isset( $_POST['pl_logo'] ) ? esc_url_raw( trim( wp_unslash( $_POST['pl_logo'] ) ), array( 'http', 'https' ) ) : '';
			$settings['pl_text']    = isset( $_POST['pl_text'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['pl_text'] ) ), 0, 60 ) : '';
			$settings['pl_size']    = $num( 'pl_size', 24, 300, 64 );
			$settings['pl_min']     = $num( 'pl_min', 0, 5000, 600 );
			$settings['pl_max']     = $num( 'pl_max', 1000, 15000, 6000 );
			$settings['pl_once']    = ! empty( $_POST['pl_once'] ) ? 'yes' : '';
			$settings['pl_scope']   = $pick( 'pl_scope', array( 'all', 'home' ), 'all' );
		}

		// Cookie Consent. The hidden marker tells us the fields were on the form.
		if ( isset( $_POST['cc_present'] ) ) {
			$settings['cc_enabled']        = ! empty( $_POST['cc_enabled'] ) ? 'yes' : '';
			$settings['cc_layout']         = $pick( 'cc_layout', Imagint_Cookie_Consent::layouts(), 'bar-bottom' );
			$settings['cc_reject']         = ! empty( $_POST['cc_reject'] ) ? 'yes' : '';
			$settings['cc_cat_preferences'] = ! empty( $_POST['cc_cat_preferences'] ) ? 'yes' : '';
			$settings['cc_cat_analytics']  = ! empty( $_POST['cc_cat_analytics'] ) ? 'yes' : '';
			$settings['cc_cat_marketing']  = ! empty( $_POST['cc_cat_marketing'] ) ? 'yes' : '';
			foreach ( array( 'cc_title' => 100, 'cc_accept_label' => 40, 'cc_reject_label' => 40, 'cc_customize_label' => 40, 'cc_save_label' => 40 ) as $cc_key => $cc_max ) {
				$settings[ $cc_key ] = isset( $_POST[ $cc_key ] ) ? substr( sanitize_text_field( wp_unslash( $_POST[ $cc_key ] ) ), 0, $cc_max ) : '';
			}
			$settings['cc_message']        = isset( $_POST['cc_message'] ) ? substr( sanitize_textarea_field( wp_unslash( $_POST['cc_message'] ) ), 0, 600 ) : '';
			$settings['cc_policy_url']     = isset( $_POST['cc_policy_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['cc_policy_url'] ) ), array( 'http', 'https' ) ) : '';
			$settings['cc_days']           = $num( 'cc_days', 30, 395, 180 );
			$cc_version                    = isset( $_POST['cc_version'] ) ? preg_replace( '/[^A-Za-z0-9._\-]/', '', wp_unslash( $_POST['cc_version'] ) ) : '';
			$settings['cc_version']        = '' === $cc_version ? '1' : substr( $cc_version, 0, 20 );
			$settings['cc_fab']            = ! empty( $_POST['cc_fab'] ) ? 'yes' : '';
			$settings['cc_fab_pos']        = $pick( 'cc_fab_pos', array( 'left', 'right' ), 'left' );
			$settings['cc_gcm']            = ! empty( $_POST['cc_gcm'] ) ? 'yes' : '';
			$settings['cc_bg']             = $hex( 'cc_bg', '#ffffff' );
			$settings['cc_text']           = $hex( 'cc_text', '#1f2937' );
			$settings['cc_accent']         = $hex( 'cc_accent', '#111827' );
			$settings['cc_on_accent']      = $hex( 'cc_on_accent', '#ffffff' );
			$settings['cc_radius']         = $num( 'cc_radius', 0, 40, 12 );

			// Pasted scripts run on the live site, so only a user who may post unfiltered HTML can change them.
			// Anyone else keeps what is saved. Only <script> tags are kept (see Imagint_Cookie_Consent).
			if ( current_user_can( 'unfiltered_html' ) ) {
				foreach ( array( 'preferences', 'analytics', 'marketing' ) as $cc_cat ) {
					$cc_field = 'cc_scripts_' . $cc_cat;
					$settings[ $cc_field ] = isset( $_POST[ $cc_field ] ) ? Imagint_Cookie_Consent::clean_scripts( wp_unslash( $_POST[ $cc_field ] ) ) : '';
				}
			}
		}

		// Variation Swatches. The hidden marker tells us the fields were on the form.
		if ( isset( $_POST['sw_present'] ) ) {
			$settings['sw_enabled']     = ! empty( $_POST['sw_enabled'] ) ? 'yes' : '';
			$settings['sw_shape']       = $pick( 'sw_shape', array( 'circle', 'rounded', 'square' ), 'circle' );
			$settings['sw_size']        = $num( 'sw_size', 20, 80, 36 );
			$settings['sw_selected']    = $hex( 'sw_selected', '#111827' );
			$settings['sw_unavailable'] = $pick( 'sw_unavailable', array( 'cross', 'blur', 'hide' ), 'cross' );
			$settings['sw_tooltip']     = ! empty( $_POST['sw_tooltip'] ) ? 'yes' : '';
			$settings['sw_labels']      = ! empty( $_POST['sw_labels'] ) ? 'yes' : '';
			$settings['sw_show_value']  = ! empty( $_POST['sw_show_value'] ) ? 'yes' : '';
		}

		// Duplicate posts. The hidden marker tells us the fields were on the form. A post type that is
		// not ticked goes on the "off" list, so a post type added later is on by default.
		if ( isset( $_POST['dup_present'] ) ) {
			$ticked = isset( $_POST['dup_types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['dup_types'] ) ) : array();

			$settings['dup_enabled'] = ! empty( $_POST['dup_enabled'] ) ? 'yes' : '';
			$settings['dup_off']     = implode( ',', array_values( array_diff( array_keys( Imagint_Duplicate_Post::all_types() ), $ticked ) ) );
			$settings['dup_status']  = $pick( 'dup_status', array( 'draft', 'pending', 'same' ), 'draft' );
			$settings['dup_suffix']  = isset( $_POST['dup_suffix'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['dup_suffix'] ) ), 0, 40 ) : '(Copy)';
			$settings['dup_after']   = $pick( 'dup_after', array( 'list', 'edit' ), 'list' );
		}

		// A ticked box is sent; an unticked one is not, so absence means "off".
		$settings['delete_data_on_uninstall'] = ! empty( $_POST['delete_data_on_uninstall'] ) ? 'yes' : '';

		update_option( self::OPTION_SETTINGS, $settings );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::MENU_SLUG . '-settings',
					'tab'     => self::settings_tab(),
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
