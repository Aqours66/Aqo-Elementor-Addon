<?php
/**
 * Release notes shown on the Dashboard ("What's new"). Newest version first.
 *
 * ADD AN ENTRY HERE WITH EVERY RELEASE (tests/js/project.test.js fails without one).
 * Write for the client, not the developer: what they can now do, in one short sentence.
 * Types: new, improved, fixed. The date is optional (Y-m-d).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'1.200.0' => array(
		'date'  => '2026-12-29',
		'notes' => array(
			array( 'improved', __( 'Nested Carousel: custom arrow icons, arrow position and size, dot size and spacing.', 'elementor-addon' ) ),
		),
	),
	'1.199.1' => array(
		'date'  => '2026-12-29',
		'notes' => array(
			array( 'fixed', __( 'Nested Carousel now creates its slides in the editor.', 'elementor-addon' ) ),
		),
	),
	'1.199.0' => array(
		'date'  => '2026-12-28',
		'notes' => array(
			array( 'new', __( 'Nested Carousel widget: put any widget inside each slide.', 'elementor-addon' ) ),
		),
	),
	'1.198.0' => array(
		'date'  => '2026-12-28',
		'notes' => array(
			array( 'new', __( 'Masonry option in the Filterable Gallery.', 'elementor-addon' ) ),
		),
	),
	'1.197.0' => array(
		'date'  => '2026-12-27',
		'notes' => array(
			array( 'new', __( 'Off-Canvas marks the link to the current page with the is-current class.', 'elementor-addon' ) ),
		),
	),
	'1.196.0' => array(
		'date'  => '2026-12-27',
		'notes' => array(
			array( 'new', __( 'Close Off-Canvas dynamic tag for any link inside a panel.', 'elementor-addon' ) ),
		),
	),
	'1.195.0' => array(
		'date'  => '2026-12-27',
		'notes' => array(
			array( 'new', __( 'Page Link dynamic tag: pick a page instead of pasting its address.', 'elementor-addon' ) ),
		),
	),
	'1.194.0' => array(
		'date'  => '2026-12-27',
		'notes' => array(
			array( 'new', __( 'Off-Canvas can be closed by your own widget, picked with a CSS selector.', 'elementor-addon' ) ),
		),
	),
	'1.193.0' => array(
		'date'  => '2026-12-27',
		'notes' => array(
			array( 'fixed', __( 'Theme button styles no longer override widget buttons.', 'elementor-addon' ) ),
		),
	),
	'1.192.1' => array(
		'date'  => '2026-12-27',
		'notes' => array(
			array( 'fixed', __( 'Theme button styles no longer break the Off-Canvas buttons on the live page.', 'elementor-addon' ) ),
		),
	),
	'1.192.0' => array(
		'date'  => '2026-12-27',
		'notes' => array(
			array( 'new', __( 'Off-Canvas close button has its own Top, Bottom, Left and Right settings.', 'elementor-addon' ) ),
		),
	),
	'1.191.0' => array(
		'date'  => '2026-12-27',
		'notes' => array(
			array( 'new', __( 'Off-Canvas close button can show text beside the icon.', 'elementor-addon' ) ),
		),
	),
	'1.190.2' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'improved', __( 'Roomier cards on the Widgets tab.', 'elementor-addon' ) ),
		),
	),
	'1.190.1' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'fix', __( 'Spacing on the Size charts and Quotes tabs.', 'elementor-addon' ) ),
		),
	),
	'1.190.0' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'improved', __( 'The WooCommerce page is grouped into Shop, Offers & gifts, Sales and Customers.', 'elementor-addon' ) ),
		),
	),
	'1.189.0' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'improved', __( 'Size charts and Quotes are now tabs on the WooCommerce page.', 'elementor-addon' ) ),
		),
	),
	'1.188.1' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'improved', __( 'Section descriptions now use the full width.', 'elementor-addon' ) ),
		),
	),
	'1.188.0' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'new', __( 'Shop features show On, Off or Needs setup, with Set it up and View it links.', 'elementor-addon' ) ),
			array( 'new', __( 'Price and attribute filters on the Shop starter.', 'elementor-addon' ) ),
			array( 'improved', __( 'Examples for Cart rules and Sales tools settings.', 'elementor-addon' ) ),
		),
	),
	'1.187.0' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'improved', __( 'Every WooCommerce tab and shop feature now says what it is and where you see it.', 'elementor-addon' ) ),
		),
	),
	'1.186.0' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'improved', __( 'Each section on the Settings screen now says what it is and where you see it.', 'elementor-addon' ) ),
		),
	),
	'1.185.1' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'improved', __( 'The Shop and Single product starters now have sorting, a sale badge, a mobile Add to cart bar and cleaner related products.', 'elementor-addon' ) ),
		),
	),
	'1.185.0' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'new', __( 'Starter templates for the Shop page and the Single product page.', 'elementor-addon' ) ),
		),
	),
	'1.184.2' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'fix', __( 'Animated Headline, Plain Tabs, Off-Canvas, Social Float and Loop Grid (with an animation) are no longer hidden on the live page.', 'elementor-addon' ) ),
			array( 'fix', __( 'The Quick View button icon now uses the button text colour.', 'elementor-addon' ) ),
		),
	),
	'1.184.1' => array(
		'date'  => '2026-12-25',
		'notes' => array(
			array( 'fix', __( 'Smooth Scroll no longer freezes the page when the preloader, a popup or a slide-out menu locks scrolling.', 'elementor-addon' ) ),
			array( 'fix', __( 'The Chart widget no longer throws an error on the page, and some PHP notices are gone.', 'elementor-addon' ) ),
		),
	),
	'1.184.0' => array(
		'date'  => '2026-12-24',
		'notes' => array(
			array( 'fix', __( 'Two checkouts can no longer spend the same gift card money, unpaid orders count toward cart rule limits, and the login limit holds under parallel requests.', 'elementor-addon' ) ),
			array( 'fix', __( 'A recovery link opened twice no longer doubles the cart, and failed back-in-stock emails no longer block the queue.', 'elementor-addon' ) ),
		),
	),
	'1.183.0' => array(
		'date'  => '2026-12-24',
		'notes' => array(
			array( 'fix', __( 'Gift cards: a retried payment and tax on a discount are now charged to the card, and a refunded gift card purchase switches its card off.', 'elementor-addon' ) ),
			array( 'fix', __( 'Cart recovery: carts waiting for a later reminder no longer hold up carts that are due.', 'elementor-addon' ) ),
		),
	),
	'1.182.0' => array(
		'date'  => '2026-12-24',
		'notes' => array(
			array( 'new', __( 'WooCommerce Product Tabs: show a custom tab on chosen categories or products, add tab icons, Read more for long descriptions, a sticky tab bar and short tab links like #shipping.', 'elementor-addon' ) ),
		),
	),
	'1.181.0' => array(
		'date'  => '2026-12-24',
		'notes' => array(
			array( 'new', __( 'WooCommerce Product Tabs has a Tab Style option (Underline, Pills, Boxed) and style settings for the attribute table, reviews and review form.', 'elementor-addon' ) ),
		),
	),
	'1.180.0' => array(
		'date'  => '2026-12-23',
		'notes' => array(
			array( 'improved', __( 'The Widgets screen has a category side menu, compact tiles, a detail panel and an Unused filter.', 'elementor-addon' ) ),
		),
	),
	'1.179.0' => array(
		'date'  => '2026-12-23',
		'notes' => array(
			array( 'improved', __( 'The Settings screen has one searchable side menu for every section, and tidier rows.', 'elementor-addon' ) ),
		),
	),
	'1.178.0' => array(
		'date'  => '2026-12-23',
		'notes' => array(
			array( 'improved', __( 'Erase Personal Data now also covers your address in any email field of a form, and gift card details saved on WooCommerce orders.', 'elementor-addon' ) ),
		),
	),
	'1.177.0' => array(
		'date'  => '2026-12-23',
		'notes' => array(
			array( 'improved', __( 'When a site disables file editing in wp-admin, PHP snippets can no longer be added or changed.', 'elementor-addon' ) ),
			array( 'improved', __( 'The Form widget code is split into smaller files. It works the same as before.', 'elementor-addon' ) ),
		),
	),
	'1.176.0' => array(
		'date'  => '2026-12-23',
		'notes' => array(
			array( 'fixed', __( 'On sites behind Cloudflare, visitors no longer share one "too many tries" limit.', 'elementor-addon' ) ),
			array( 'new', __( 'WordPress Export and Erase Personal Data now include form entries, quote requests, gift cards and wishlists.', 'elementor-addon' ) ),
			array( 'new', __( 'Form Submissions > Auto-delete: remove form entries and quote requests after a number of days (off by default).', 'elementor-addon' ) ),
		),
	),
	'1.175.0' => array(
		'date'  => '2026-12-22',
		'notes' => array(
			array( 'new', __( 'New WooCommerce WhatsApp Order Button widget: opens WhatsApp with the product name, chosen options, quantity and link already typed.', 'elementor-addon' ) ),
		),
	),
	'1.174.1' => array(
		'date'  => '2026-12-21',
		'notes' => array(
			array( 'improved', __( 'A/B Testing is removed: the extension, its Advanced > A/B Test controls, the A/B Tests screen, its settings, and its REST and WP-CLI commands. Pages that used it simply show every version again, so delete the extra versions you no longer want. The experiment numbers it saved are removed when you delete the plugin.', 'elementor-addon' ) ),
		),
	),
	'1.174.0' => array(
		'date'  => '2026-12-21',
		'notes' => array(
			array( 'new', __( 'New WooCommerce Sales tools tab with six tools, each off until you switch it on: pre-order and coming soon (with a release date that ends the mode by itself), a delivery date and time slot picker at checkout, abandoned cart recovery with up to three reminder emails, request a quote, sales notifications from real orders, and sellable gift cards with a stored balance.', 'elementor-addon' ) ),
			array( 'new', __( 'New Request a Quote Button widget for block carts, templates and landing pages, and new Product 360 View widget that turns a product around by dragging, swiping or the arrow keys.', 'elementor-addon' ) ),
			array( 'new', __( 'Product Filters: a Mobile Drawer option. On small screens the filters hide behind a Filters button (with the number of active filters) and slide in from the side, the bottom or the right.', 'elementor-addon' ) ),
			array( 'new', __( 'Quote requests are saved under Imagint Addons > Quotes. Saved carts and gift cards have their own tabs under WooCommerce, and they are removed when the plugin is uninstalled only if "delete data on uninstall" is on.', 'elementor-addon' ) ),
		),
	),
	'1.173.0' => array(
		'date'  => '2026-12-20',
		'notes' => array(
			array( 'new', __( 'New Page Preloader: a loading cover (spinner, dots, progress bar, pulse or percentage counter, with your logo and text) that shows while the first page of a visit loads, then fades, slides up or opens like a curtain. Set it in Settings > Page preloader. It never shows in the editor or to visitors who ask for less motion, and it can never keep a page covered longer than the time you set.', 'elementor-addon' ) ),
			array( 'new', __( 'New A/B Testing: in Advanced > A/B Test, mark any section or widget as a version of an experiment. Each visitor sees one version and keeps seeing it. Imagint Addons > A/B Tests shows visitors, conversions, the difference from the original and how sure the result is, and works with page caching.', 'elementor-addon' ) ),
			array( 'new', __( 'New REST API and WP-CLI commands for administrators: check the status, turn widgets and extensions on and off, read and change settings, export and import a setup, clear the caches, list unused widgets and read A/B results from a script (wp imagint ...).', 'elementor-addon' ) ),
		),
	),
	'1.172.3' => array(
		'date'  => '2026-12-19',
		'notes' => array(
			array( 'fixed', __( 'Loop Grid and Loop Carousel: a loop can no longer be pointed at a draft, private or password-protected page to read what it is tagged with. Visitors always loop from a page they can see.', 'elementor-addon' ) ),
		),
	),
	'1.172.2' => array(
		'date'  => '2026-12-19',
		'notes' => array(
			array( 'improved', __( 'WooCommerce Page now loads only the styles the page needs: the block Cart / Checkout rules are skipped on classic pages, the classic ones on block pages, and My Account loads neither. Checkout and Cart pages download less CSS.', 'elementor-addon' ) ),
			array( 'improved', __( 'Translation template refreshed, so every current text can be translated.', 'elementor-addon' ) ),
		),
	),
	'1.172.1' => array(
		'date'  => '2026-12-17',
		'notes' => array(
			array( 'fixed', __( 'Fixed a critical error (Class "Hello_Compat" not found) after updating.', 'elementor-addon' ) ),
		),
	),
	'1.172.0' => array(
		'date'  => '2026-12-17',
		'notes' => array(
			array( 'new', __( 'New Video Gallery & Popup widget: a grid of video thumbnails (YouTube, Vimeo or your own video files) that open in a pop-up player with previous / next, or a single button that opens the pop-up. Add categories for a filter, set the player shape, and nothing loads from YouTube or Vimeo until a visitor clicks.', 'elementor-addon' ) ),
		),
	),
	'1.171.0' => array(
		'date'  => '2026-12-17',
		'notes' => array(
			array( 'new', __( 'New extension: Cookie Consent. A cookie notice for the whole site with Accept all, Reject all and a preferences dialog (Statistics, Marketing, Preferences). Paste your tracking scripts per category and they only run after the visitor agrees. Switch it on in Settings > Cookie consent.', 'elementor-addon' ) ),
			array( 'new', __( 'Cookie Consent speaks Google Consent Mode v2, can hold back YouTube / map embeds until the visitor allows them, and adds the shortcode [imagint_cookie_settings] for a footer link that reopens the choices.', 'elementor-addon' ) ),
		),
	),
	'1.170.0' => array(
		'date'  => '2026-12-17',
		'notes' => array(
			array( 'new', __( 'New Announcement Bar widget: a slim notice strip with an optional link or button. Place it inline or fix it to the top or bottom of the screen, rotate several messages, let visitors close it (it stays hidden for the days you choose) and set start and end dates.', 'elementor-addon' ) ),
		),
	),
	'1.169.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'Stagger, Hover Effects and Animated Gradient can now be turned off on tablet and mobile. Find "Turn Off On Tablet / Mobile" at the bottom of each section; it follows your Elementor breakpoints.', 'elementor-addon' ) ),
			array( 'new', __( 'Stagger has a Play button in the editor, so you can try the effect without leaving it.', 'elementor-addon' ) ),
			array( 'new', __( 'System Status lists the pages with many Magic Scroll, Stagger or Gradient elements and warns when a page has too many.', 'elementor-addon' ) ),
			array( 'improved', __( 'Animated Gradient\'s "Keep Still On Phones" now follows your Elementor mobile breakpoint.', 'elementor-addon' ) ),
		),
	),
	'1.168.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'Page Transitions: card images can now morph into the main image of the product or post page. Switch it on in Settings > Page transitions.', 'elementor-addon' ) ),
		),
	),
	'1.167.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'improved', __( 'Magic Scroll: a lighter scroll-driven engine where the browser supports it. Choose the JavaScript engine to keep Smoothness.', 'elementor-addon' ) ),
		),
	),
	'1.166.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'Animation presets: save a Stagger, Hover Effects or Animated Gradient setup and apply it on any page, or copy and paste it to another site.', 'elementor-addon' ) ),
		),
	),
	'1.165.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'Stagger Items: Icon List, Price List, Team Member and Logo Marquee can animate their own items one after the other, with no wrapper container. Find it in the widget\'s Advanced tab.', 'elementor-addon' ) ),
		),
	),
	'1.164.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'New extension: Image Reveal. Images open with a mask or curtain as they scroll into view.', 'elementor-addon' ) ),
		),
	),
	'1.163.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'New extension: Click Effects. Ripple on buttons, and confetti on a click, after a form is sent or on add to cart.', 'elementor-addon' ) ),
		),
	),
	'1.162.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'New extension: Grain Overlay, a fine noise texture for gradients and containers.', 'elementor-addon' ) ),
		),
	),
	'1.161.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'Hover Effects: new Spotlight, a soft light that follows the mouse inside a card or section.', 'elementor-addon' ) ),
		),
	),
	'1.160.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'New extension: Mouse Parallax. The layers inside a container move at different depths as the mouse moves.', 'elementor-addon' ) ),
			array( 'new', __( 'New extension: Gradient Text. Fill headings and text with a gradient, still or moving.', 'elementor-addon' ) ),
		),
	),
	'1.159.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'New extension: Stagger Children. In Advanced > Stagger Children on any container, the widgets inside appear one after the other when it scrolls into view (fade, slide, zoom, blur, rotate, reveal), with delay, order and speed.', 'elementor-addon' ) ),
			array( 'new', __( 'Magic Scroll: new Apply To option on containers. Choose "Its children, one by one" to give every widget inside the same scroll effect, each starting a little after the previous one.', 'elementor-addon' ) ),
			array( 'new', __( 'New extension: Hover Effects. Lift, Glow and Shine for any widget or container, in Advanced > Hover Effects. Mix them, and try them live in the editor.', 'elementor-addon' ) ),
			array( 'new', __( 'New extension: Animated Gradient Background. Containers can have a moving background of two to four colours (flow or spin), in Advanced > Animated Gradient Background.', 'elementor-addon' ) ),
		),
	),
	'1.158.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'Add to Cart: a "Buy now" button that adds the product and goes straight to the checkout (or the cart). Works with the quantity box and with variable and grouped products.', 'elementor-addon' ) ),
			array( 'new', __( 'New widget: WooCommerce Stock Progress Bar. A bar that fills as a product sells, with text like "42 sold, 18 left", a low stock colour, and an option to stay hidden until a few have sold.', 'elementor-addon' ) ),
			array( 'new', __( 'Eight new product dynamic tags: Short Description, Categories, Tags, Brand, Attribute, Sale End Date, Units Sold and Gallery.', 'elementor-addon' ) ),
		),
	),
	'1.157.0' => array(
		'date'  => '2026-12-13',
		'notes' => array(
			array( 'new', __( 'Accordion, Plain Tabs, Testimonial Carousel, Pricing Table, Process Steps, Icon List, Price List, Stack Cards and Image Hotspots can now take their items from WordPress posts or an ACF repeater field (new Content Source section).', 'elementor-addon' ) ),
			array( 'new', __( 'Loop Taxonomy Filter can filter by an ACF or custom field (Brand, Color, City ...), not only by categories and tags. Load More keeps the filter.', 'elementor-addon' ) ),
			array( 'improved', __( 'Content Source: pick the ACF repeater, gallery and sub-fields from a list instead of typing their names. ACF select and checkbox values now show their label.', 'elementor-addon' ) ),
		),
	),
	'1.156.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'improved', __( 'Accessibility: better screen reader and keyboard support in Countdown, Compare Table, Stack Cards and Circular Orbit.', 'elementor-addon' ) ),
		),
	),
	'1.155.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Conditional Visibility: two new rules, First visit / returning visitor and Traffic source (utm_source).', 'elementor-addon' ) ),
		),
	),
	'1.154.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Audio Player: waveform view. Choose it under Player > Progress Style.', 'elementor-addon' ) ),
		),
	),
	'1.153.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'improved', __( 'Cart Cross-sells and Recently Viewed Products: new layouts, picture, hover, spacing and button styles. Section Template: layout, box, text and button styles.', 'elementor-addon' ) ),
		),
	),
	'1.152.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( '3D Tilt Hover: gyroscope tilt on phones. Elements follow how the phone is held; iPhones ask for permission with a button first.', 'elementor-addon' ) ),
		),
	),
	'1.151.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Sticky: shrink on scroll. While stuck you can now set a smaller padding, minimum height and logo height, choose how far to scroll first and set the transition speed.', 'elementor-addon' ) ),
		),
	),
	'1.150.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Login / Register: sign in with Google or Facebook. Add the keys under Settings > Forms > Social login.', 'elementor-addon' ) ),
		),
	),
	'1.149.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Off-Canvas: swipe to close on touch screens. The panel follows the finger toward the side it came from and closes when dragged far enough or flicked; otherwise it springs back. Sliders, carousels and content that can still scroll keep their own swipe. Switch it off with Close With A Swipe.', 'elementor-addon' ) ),
			array( 'new', __( 'Team Member and Author Box: optional Person structured data for search engines (name, job title, photo, bio, profile link and social profiles). Switch it on under Search Engines (Person Schema).', 'elementor-addon' ) ),
		),
	),
	'1.148.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Mini Cart: "You May Also Like". Products that go with what is in the cart (cross-sells or upsells) between the product list and the total. They are loaded when the cart is first opened and follow the cart as it changes.', 'elementor-addon' ) ),
		),
	),
	'1.147.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Video: add chapters. A list of times and titles under the video; clicking one plays the video from that time (YouTube, Vimeo and video files).', 'elementor-addon' ) ),
			array( 'new', __( 'Video: a mini player. After the video has started, scrolling past it keeps it playing in a corner of the screen, with a button to close it.', 'elementor-addon' ) ),
		),
	),
	'1.146.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Tabs with Image Swap: give a tab an Anchor ID and a link to #that-id opens the tab. Turn on "Update The Address" to let visitors share a link to the tab they are on.', 'elementor-addon' ) ),
		),
	),
	'1.145.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( '3D Tilt Hover: widgets and containers tip toward the mouse, with optional glare.', 'elementor-addon' ) ),
		),
	),
	'1.144.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Order Tracking: customers check their order status with the order number and billing email.', 'elementor-addon' ) ),
		),
	),
	'1.143.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Login / Register: visitors sign in, create an account or reset their password without leaving the page.', 'elementor-addon' ) ),
		),
	),
	'1.142.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Audio Player: one track or a playlist with cover, seek bar, skip, playback speed, volume and an optional download link.', 'elementor-addon' ) ),
			array( 'new', __( 'Author Box: introduce the writer with picture, name, bio, links and a button to all their posts.', 'elementor-addon' ) ),
		),
	),
	'1.141.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Gift options at checkout: shoppers can tick gift wrap and add a "To" name and a gift message. Gift wrap is added to the order as a fee, with one price or several wrap styles, free above an amount you choose, and taxable or not.', 'elementor-addon' ) ),
			array( 'new', __( 'The gift wrap choice, the name and the message appear on the order screen, in the order emails and on the order page of the customer. It works with the classic and the block checkout and is switched on in WooCommerce > Gift options.', 'elementor-addon' ) ),
		),
	),
	'1.140.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Star Rating: a standalone rating that needs no WooCommerce, with stars, hearts, circles or diamonds filled to any fraction, optional rating text and a caption. The number can come from a custom field.', 'elementor-addon' ) ),
			array( 'new', __( 'Popups: an Age verification preset. A full-screen gate with no close button that asks the visitor to confirm, and only remembers them after they click the confirm button.', 'elementor-addon' ) ),
			array( 'new', __( 'Popups: a new "After the visitor confirms" show-again choice. The popup comes back on every page until a button inside it with the class imagint-popup-confirm (or the link #imagint-popup-confirm) is clicked.', 'elementor-addon' ) ),
		),
	),
	'1.139.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Plain Tabs: a horizontal row of text tabs with the content underneath and no image, with four looks, switch on click or hover, text or a saved template as content, and #anchor links.', 'elementor-addon' ) ),
			array( 'new', __( 'Pull Quote: a quotation set apart from the text, as a bar at the side, a centered quote, a card or a large quote between two lines, with an optional quote mark, author name, role and photo.', 'elementor-addon' ) ),
		),
	),
	'1.138.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Social Icons: a static row of social and contact icons in the network colors or your own, with optional names, WhatsApp, phone and email links.', 'elementor-addon' ) ),
			array( 'new', __( 'Text Path: text that follows a wave, arch, smile, circle or your own SVG path, with repeat, link and an optional slow turn.', 'elementor-addon' ) ),
		),
	),
	'1.137.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Icon List: icons with text, links and a small second line, joined by an optional connector line, vertical or horizontal.', 'elementor-addon' ) ),
			array( 'new', __( 'Price List / Menu: name, dotted line and price on each row, with descriptions, badges, old prices, pictures, section headings and up to three columns.', 'elementor-addon' ) ),
		),
	),
	'1.136.0' => array(
		'date'  => '2026-12-12',
		'notes' => array(
			array( 'new', __( 'Stack Cards: cards that pile up as you scroll, each sliding over the last, with optional shrink and darken for covered cards.', 'elementor-addon' ) ),
			array( 'new', __( 'Progress Bar: skill bars and progress circles that fill up and count up when scrolled into view.', 'elementor-addon' ) ),
			array( 'new', __( 'Process Steps: numbered steps joined by a line, horizontal or vertical, that appear one by one as you scroll.', 'elementor-addon' ) ),
		),
	),
	'1.135.0' => array(
		'date'  => '2026-12-11',
		'notes' => array(
			array( 'new', __( 'Sticky: keep any widget or container on screen while scrolling (sidebar, header, bottom bar) from Advanced > Sticky, with an offset, a switch per screen size and hide-on-scroll-down.', 'elementor-addon' ) ),
		),
	),
	'1.134.0' => array(
		'date'  => '2026-12-11',
		'notes' => array(
			array( 'new', __( 'Order bump: a Cart rules action that offers a product with a tick box above the Place order button.', 'elementor-addon' ) ),
			array( 'new', __( 'Size charts: write a chart once, give it to categories or products, and it opens from a button on the product page.', 'elementor-addon' ) ),
		),
	),
	'1.133.1' => array(
		'date'  => '2026-12-11',
		'notes' => array(
			array( 'fixed', __( 'On the block checkout, Cart rules now count usage limits, list the rules on the order and create the next-order coupon.', 'elementor-addon' ) ),
		),
	),
	'1.133.0' => array(
		'date'  => '2026-12-11',
		'notes' => array(
			array( 'new', __( 'Style kit (Settings): one place for the button colour, card colours, corner roundness and shadow of the shop widgets.', 'elementor-addon' ) ),
		),
	),
	'1.132.0' => array(
		'date'  => '2026-12-11',
		'notes' => array(
			array( 'new', __( 'Wishlist Share: a button that makes a link to the wishlist, and a banner for people who open it.', 'elementor-addon' ) ),
			array( 'new', __( 'The Wishlist Button can offer a "Notify me when it is back" form for out of stock products.', 'elementor-addon' ) ),
			array( 'new', __( 'New Recently Viewed Products and Cart Cross-sells widgets, no template needed.', 'elementor-addon' ) ),
			array( 'improved', __( 'Quick View and the Mini Cart side panel keep keyboard focus inside while open.', 'elementor-addon' ) ),
		),
	),
	'1.131.0' => array(
		'date'  => '2026-12-10',
		'notes' => array(
			array( 'new', __( 'The Widgets page lists widgets that are on but not used on any page, and can switch them all off, with Undo.', 'elementor-addon' ) ),
		),
	),
	'1.130.0' => array(
		'date'  => '2026-12-10',
		'notes' => array(
			array( 'new', __( 'A "What\'s new" box on the Dashboard shows what changed in each update.', 'elementor-addon' ) ),
		),
	),
	'1.129.0' => array(
		'date'  => '2026-12-10',
		'notes' => array(
			array( 'new', __( 'Cart rules can hide payment methods at checkout, for example no Cash on delivery for big orders.', 'elementor-addon' ) ),
			array( 'new', __( 'Ready-made Cart rules for hiding Cash on delivery and for a payment method discount.', 'elementor-addon' ) ),
		),
	),
	'1.128.0' => array(
		'date'  => '2026-12-10',
		'notes' => array(
			array( 'new', __( 'Cart rules have a "Stop processing other rules" switch.', 'elementor-addon' ) ),
			array( 'new', __( 'A "Priority and conflicts" table shows which Cart rules overlap and which one wins.', 'elementor-addon' ) ),
		),
	),
);
