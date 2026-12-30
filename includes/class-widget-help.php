<?php
/**
 * Widget Help
 *
 * One place that explains every widget and extension in plain words, for people
 * who have never used it (or never built a website). The same text is used in:
 *
 *  - Imagint Addons > Widgets (the description, "Good for" line and "How to use").
 *  - The Elementor editor: a short "What is this?" box at the top of each widget,
 *    and at the top of each extension's section in the Advanced tab.
 *
 * Adding a widget: add one entry to widgets() with the same slug as in
 * Admin_Menu::widgets_meta(). A widget without an entry still works; it just
 * shows no help box.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widget_Help {

	/**
	 * Advanced-tab section id => extension slug. Used to put the help box at the
	 * top of each extension's section in the editor.
	 *
	 * @return array
	 */
	private static function section_map() {
		return array(
			'imagint_magic_scroll_section' => 'extend-container',
			'imagint_floating_section'     => 'extend-floating',
			'imagint_custom_css_section'   => 'extend-custom-css',
			'imagint_element_js_section'   => 'extend-element-js',
			'imagint_glass_section'        => 'extend-glass',
			'imagint_shape_section'        => 'extend-shape-mask',
			'imagint_split_text_section'   => 'extend-split-text',
			'imagint_tt_section'           => 'extend-tooltip',
			'imagint_lazy_section'         => 'extend-lazy-render',
			'imagint_cursor_section'       => 'extend-custom-cursor',
			'imagint_cv_section'           => 'extend-conditional-visibility',
			'imagint_isg_section'          => 'extend-stagger',
			'imagint_hfx_section'          => 'extend-hover-fx',
			'imagint_iag_section'          => 'extend-animated-gradient',
			'imagint_grain_section'        => 'extend-grain',
			'imagint_cfx_section'          => 'extend-click-fx',
			'imagint_irv_section'          => 'extend-image-reveal',
			'imagint_gt_section'           => 'extend-gradient-text',
			'imagint_mp_section'           => 'extend-mouse-parallax',
		);
	}

	/**
	 * Hook the extension help boxes into the editor.
	 */
	public static function init() {
		add_action( 'elementor/element/after_section_start', array( __CLASS__, 'extension_section_help' ), 10, 3 );
	}

	/**
	 * Add the help box at the top of an extension's Advanced section.
	 *
	 * @param object $element    Elementor element (widget, container ...).
	 * @param string $section_id Section id that just started.
	 * @param array  $args       Section args (unused).
	 */
	public static function extension_section_help( $element, $section_id, $args = array() ) {
		$map = self::section_map();
		if ( ! isset( $map[ $section_id ] ) || ! class_exists( '\\Elementor\\Controls_Manager' ) ) {
			return;
		}
		$html = self::box( 'extension', $map[ $section_id ] );
		if ( '' === $html ) {
			return;
		}
		$element->add_control(
			'imagint_help_' . $section_id,
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => $html,
				'content_classes' => 'imagint-help elementor-panel-alert elementor-panel-alert-info',
			)
		);
	}

	/**
	 * The help entry for one widget or extension.
	 *
	 * @param string $kind 'widget' or 'extension'.
	 * @param string $slug Slug as in Admin_Menu::widgets_meta() / extensions_meta().
	 * @return array|null { summary, good_for, steps[], tip }
	 */
	public static function get( $kind, $slug ) {
		$all = 'extension' === $kind ? self::extensions() : self::widgets();
		return isset( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/**
	 * Plain one-sentence description (falls back to the old short text).
	 */
	public static function summary( $kind, $slug, $fallback = '' ) {
		$h = self::get( $kind, $slug );
		return ( $h && ! empty( $h['summary'] ) ) ? $h['summary'] : $fallback;
	}

	/**
	 * Small HTML block for the Widgets / Extensions admin rows: "Good for" line and
	 * a "How to use" fold-out. Returns an empty string when there is no entry.
	 */
	public static function admin_more( $kind, $slug ) {
		$h = self::get( $kind, $slug );
		if ( ! $h ) {
			return '';
		}
		ob_start();
		if ( ! empty( $h['good_for'] ) ) {
			echo '<p class="eaa-row-good"><strong>' . esc_html__( 'Good for:', 'elementor-addon' ) . '</strong> ' . esc_html( $h['good_for'] ) . '</p>';
		}
		if ( ! empty( $h['steps'] ) ) {
			echo '<details class="eaa-howto"><summary>' . esc_html__( 'How to use it', 'elementor-addon' ) . '</summary><ol>';
			foreach ( $h['steps'] as $step ) {
				echo '<li>' . esc_html( $step ) . '</li>';
			}
			echo '</ol>';
			if ( ! empty( $h['tip'] ) ) {
				echo '<p class="eaa-howto-tip"><strong>' . esc_html__( 'Tip:', 'elementor-addon' ) . '</strong> ' . esc_html( $h['tip'] ) . '</p>';
			}
			echo '</details>';
		}
		return ob_get_clean();
	}

	/**
	 * The "What is this?" box shown in the Elementor panel.
	 *
	 * @param string $kind 'widget' or 'extension'.
	 * @param string $slug Slug.
	 * @return string HTML (empty when there is no entry).
	 */
	public static function box( $kind, $slug ) {
		$h = self::get( $kind, $slug );
		if ( ! $h ) {
			return '';
		}
		$out  = '<strong>' . esc_html__( 'What is this?', 'elementor-addon' ) . '</strong><br />' . esc_html( $h['summary'] );
		if ( ! empty( $h['good_for'] ) ) {
			$out .= '<br /><em>' . esc_html__( 'Good for:', 'elementor-addon' ) . '</em> ' . esc_html( $h['good_for'] );
		}
		if ( ! empty( $h['steps'] ) ) {
			$out .= '<details style="margin-top:8px"><summary style="cursor:pointer;font-weight:600">' . esc_html__( 'How to use it', 'elementor-addon' ) . '</summary>';
			$out .= '<ol style="margin:6px 0 0 16px;padding:0;list-style:decimal">';
			foreach ( $h['steps'] as $step ) {
				$out .= '<li style="margin-bottom:4px">' . esc_html( $step ) . '</li>';
			}
			$out .= '</ol>';
			if ( ! empty( $h['tip'] ) ) {
				$out .= '<p style="margin:6px 0 0"><strong>' . esc_html__( 'Tip:', 'elementor-addon' ) . '</strong> ' . esc_html( $h['tip'] ) . '</p>';
			}
			$out .= '</details>';
		}
		return $out;
	}

	/**
	 * Every widget, in plain words.
	 *
	 * @return array slug => { summary, good_for, steps[], tip }
	 */
	public static function widgets() {
		$post_item_note = __( 'Place it inside a Single Post template or a Loop Item template (Imagint Addons > Templates). It then shows the details of the post it is on.', 'elementor-addon' );

		return array(

			/* ---------- Images and galleries ---------- */
			'before-after-widget'        => array(
				'summary'  => __( 'Shows two versions of the same picture on top of each other with a handle in the middle. Visitors drag the handle to reveal one or the other.', 'elementor-addon' ),
				'good_for' => __( 'Before and after photos, renovations, photo editing, old and new designs.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose the Before image and the After image. Use two pictures of the same size so they line up.', 'elementor-addon' ),
					__( 'Pick the direction (side to side or up and down) and where the handle starts.', 'elementor-addon' ),
					__( 'Open Labels to change or hide the small "Before" and "After" tags.', 'elementor-addon' ),
				),
			),
			'quick-view-widget'         => array(
				'summary'  => __( 'A button that opens a product in a popup, right on the shop page. Shoppers see the pictures, price and short description, choose options such as size or color, pick a quantity and add to cart, without leaving the page.', 'elementor-addon' ),
				'good_for' => __( 'Product cards in a shop or category page, "You may also like" lists, and any page that shows several products.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Edit your product card (the Loop Item template used by a Loop Grid that shows products) and add this widget, for example on top of the product picture.', 'elementor-addon' ),
					__( 'Choose whether the button shows an icon, text or both, and what the popup contains (thumbnails, rating, short description, SKU and categories).', 'elementor-addon' ),
					__( 'Open the shop page as a visitor and click the button to test it. Try a product with options to check that the picture and price follow the choice.', 'elementor-addon' ),
				),
				'tip'      => __( 'The popup uses the same Add to cart form as the product page, so options, stock limits and rules from other plugins still apply. Products from plugins that change that form (bundles, bookings) show a link to the full page instead.', 'elementor-addon' ),
			),
			'image-hotspots-widget'     => array(
				'summary'  => __( 'Puts small clickable points on top of a picture. When a visitor hovers over or taps a point, a little box opens with a title, text, a picture and a link of your choice.', 'elementor-addon' ),
				'good_for' => __( 'Product photos with callouts, floor plans, maps, machine or anatomy diagrams, room or fashion photos with shop-the-look links.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose the image, then open Hotspots and click Add Item for each point.', 'elementor-addon' ),
					__( 'Use the Horizontal and Vertical sliders to place the point on the image. Switch on Show All Tooltips in the Editor (Behavior) to see every box while you place them.', 'elementor-addon' ),
					__( 'Fill in the title, text, optional picture and link. In Behavior, choose whether the box opens on hover, on click, or is always visible.', 'elementor-addon' ),
				),
				'tip'      => __( 'If a box would run off the screen, it moves to the other side or slides sideways by itself. On touch screens, hover works as a tap.', 'elementor-addon' ),
			),
			'bento-gallery-widget'       => array(
				'summary'  => __( 'A photo gallery arranged as a neat mosaic of tiles in different sizes. Clicking a photo opens it large.', 'elementor-addon' ),
				'good_for' => __( 'Portfolios, team or event photos, a modern-looking gallery section.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Images and pick your photos. The layout is filled in for you.', 'elementor-addon' ),
					__( 'Switch Lightbox on if you want a photo to open in a large pop-up when clicked.', 'elementor-addon' ),
					__( 'Use Image Count Overlay to show a number on the bottom-right photo, for example how many photos there are in total.', 'elementor-addon' ),
				),
			),
			'bento-grid-widget'          => array(
				'summary'  => __( 'A photo mosaic where you decide the size of every tile (small, wide, tall or large).', 'elementor-addon' ),
				'good_for' => __( 'Portfolios and showcases where some photos should stand out more than others.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item for each photo and choose the image.', 'elementor-addon' ),
					__( 'Pick the Tile Size of each item. Bigger tiles draw more attention.', 'elementor-addon' ),
					__( 'Optionally add a link so a photo opens a page, or leave Open in Lightbox on to enlarge it.', 'elementor-addon' ),
				),
			),
			'bento-flip-grid-widget'     => array(
				'summary'  => __( 'A photo grid where the photo under the mouse smoothly grows bigger and the other photos make room for it.', 'elementor-addon' ),
				'good_for' => __( 'Creative portfolios and landing pages that need a bit of motion.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item for each photo and choose the image.', 'elementor-addon' ),
					__( 'In the Style tab, open Layout to set the number of columns, the height and gap, and "Hover Expand Ratio" (how much bigger the hovered photo becomes).', 'elementor-addon' ),
					__( 'Open Performance to switch the animation off on tablets and phones if you want a plain grid there.', 'elementor-addon' ),
				),
				'tip'      => __( 'The effect needs a mouse. Visitors on touch screens do not see the hover animation.', 'elementor-addon' ),
			),
			'circular-orbit-widget'      => array(
				'summary'  => __( 'Pictures placed around a circle that move one step at a time, like planets in an orbit.', 'elementor-addon' ),
				'good_for' => __( 'Showing partners, team members or features in an eye-catching way.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item and choose a picture for each place on the circle (add a link if you like).', 'elementor-addon' ),
					__( 'Open Animation. "Time Between Steps" is how long the pictures rest; "Movement Duration" is how long each move takes.', 'elementor-addon' ),
					__( 'Choose clockwise or anticlockwise, and switch on Pause on Hover if visitors should be able to stop it.', 'elementor-addon' ),
				),
			),
			'coverflow-gallery-widget'   => array(
				'summary'  => __( 'A 3D picture carousel. The middle picture faces you, the others are tilted to the sides. Visitors click, swipe or use the arrows to browse.', 'elementor-addon' ),
				'good_for' => __( 'Album covers, product photos, featured work, testimonials with photos.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item in Slides, then choose an image and an optional title for each.', 'elementor-addon' ),
					__( 'Use "Initial Active Slide" to choose which picture starts in the middle (0 is the first).', 'elementor-addon' ),
					__( 'Open Playback to make it loop or move by itself (Autoplay).', 'elementor-addon' ),
				),
			),
			'diamond-gallery-widget'     => array(
				'summary'  => __( 'Photos cut into diamond shapes that fit together like a puzzle. A diamond turns into a square when the mouse is over it.', 'elementor-addon' ),
				'good_for' => __( 'A bold, decorative gallery for creative or lifestyle websites.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item and choose an image for each diamond (add a link if you like).', 'elementor-addon' ),
					__( 'In the Style tab, open Layout to set the diamond size, how many fit in a row and the gap.', 'elementor-addon' ),
					__( 'Open Hover Effect to set the morph speed and to dim the other photos while one is hovered.', 'elementor-addon' ),
				),
			),
			'filterable-gallery-widget'  => array(
				'summary'  => __( 'A grid of pictures with buttons above it (such as All, Weddings, Portraits). Clicking a button shows only the pictures in that group.', 'elementor-addon' ),
				'good_for' => __( 'Portfolios, project lists and galleries with several categories.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Source, choose "Manual" to add pictures yourself, or pick a post type to build the gallery from your posts or projects.', 'elementor-addon' ),
					__( 'For manual pictures, type the group names in Categories, separated by commas (for example: Weddings, Portraits). The buttons are made from these names.', 'elementor-addon' ),
					__( 'Use Options to rename the "All" button, choose what a click does (open the large photo or a link) and turn the animation on or off.', 'elementor-addon' ),
				),
			),
			'image-carousel-thumbs-widget' => array(
				'summary'  => __( 'A big picture with small clickable thumbnails underneath. Click a thumbnail or an arrow to change the big picture.', 'elementor-addon' ),
				'good_for' => __( 'Product photos, property photos, travel galleries.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Images and select all the photos.', 'elementor-addon' ),
					__( 'In Settings choose how many thumbnails show at once and how the big picture changes (slide, fade ...).', 'elementor-addon' ),
					__( 'Switch on Autoplay if the pictures should change by themselves.', 'elementor-addon' ),
				),
			),
			'photo-album-widget'         => array(
				'summary'  => __( 'Shows an album as a pile of loose photo prints. When the mouse is over it, the pile tidies into a neat stack. A click opens all the photos.', 'elementor-addon' ),
				'good_for' => __( 'Photo albums, event galleries and "view all photos" links.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose the album photos in Images. The first one becomes the cover.', 'elementor-addon' ),
					__( 'Type an Album Title and choose whether to show the photo count.', 'elementor-addon' ),
					__( 'Leave "Open Images In Lightbox" on so a click opens all the photos in a large viewer.', 'elementor-addon' ),
				),
			),

			/* ---------- Cards and sliders ---------- */
			'expanding-cards-widget'     => array(
				'summary'  => __( 'A row of picture cards. The card a visitor clicks (or hovers) opens wide to show its text while the others shrink.', 'elementor-addon' ),
				'good_for' => __( 'Services, destinations, features or team members.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item for each card, then add a title, text and a background image.', 'elementor-addon' ),
					__( 'In Behavior choose whether cards open on click or on hover, and which card is open at the start.', 'elementor-addon' ),
					__( 'Use "Expanded Card Size" to decide how much wider the open card is.', 'elementor-addon' ),
				),
			),
			'flex-hover-cards-widget'    => array(
				'summary'  => __( 'Picture cards placed side by side that react when the mouse moves over one, showing its title and subtitle.', 'elementor-addon' ),
				'good_for' => __( 'Categories, services or portfolio pieces with a short caption.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item and choose an image. The title, subtitle and link are optional.', 'elementor-addon' ),
					__( 'Choose the Title HTML Tag. Pick H3 if you are not sure.', 'elementor-addon' ),
					__( 'Use Layout, Card and Caption in the Style tab to set sizes, colours and text.', 'elementor-addon' ),
				),
			),
			'side-image-slider-widget'   => array(
				'summary'  => __( 'A slider where each slide is an image with a line of text. The slides glide sideways, and can change by themselves.', 'elementor-addon' ),
				'good_for' => __( 'Highlighting projects, news or product features in one row.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item in Slides, then choose a Slide Image and type the Slide Text.', 'elementor-addon' ),
					__( 'Open Autoplay and switch it on if the slides should move on their own. Set the seconds per slide.', 'elementor-addon' ),
					__( 'Keep "Pause on Hover / Focus" on so visitors can read a slide without it moving.', 'elementor-addon' ),
				),
			),
			'project-showcase-widget'    => array(
				'summary'  => __( 'A full-width banner: a big background picture with the project title and a button, and a strip of small project cards below that changes automatically.', 'elementor-addon' ),
				'good_for' => __( 'The top of a homepage that features your best projects.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Query, choose where the projects come from: your posts of a certain type (for example "Projects") or items you type in by hand.', 'elementor-addon' ),
					__( 'For hand-made items, click Add Item and add an image, title, short text and link.', 'elementor-addon' ),
					__( 'In Slider, set the seconds per slide and the button text, and turn the counter and progress bar on or off.', 'elementor-addon' ),
				),
			),

			/* ---------- Scrolling and motion ---------- */
			'horizontal-scroll-widget'   => array(
				'summary'  => __( 'A section that stays in place while the visitor scrolls down, and its slides move sideways instead. When the last slide is reached, the page continues downward.', 'elementor-addon' ),
				'good_for' => __( 'Step-by-step stories, process explanations and project showcases.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item in Slides. For each slide, add an image, title, text and button, or choose a saved template to design it freely.', 'elementor-addon' ),
					__( 'Open Scroll Behavior. "Scroll Length" is how far the visitor scrolls to see all slides. "Pinned Scroll On" lets you turn the effect off on phones.', 'elementor-addon' ),
					__( 'Switch on Snap to Slides if each slide should stop in the middle of the screen.', 'elementor-addon' ),
				),
				'tip'      => __( 'If you use a sticky header, set "Top Offset" to the header height so the slides are not hidden behind it.', 'elementor-addon' ),
			),
			'scroll-image-widget'        => array(
				'summary'  => __( 'Text sections scroll past while a picture beside them stays in place and changes for each section.', 'elementor-addon' ),
				'good_for' => __( 'Feature tours, product stories and "how it works" sections.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item in Scroll Sections. Add an image, title, text and optional button for each section.', 'elementor-addon' ),
					__( 'Open Layout & Behavior to choose which side the image is on and when the layout stacks for small screens.', 'elementor-addon' ),
					__( 'Choose how the picture changes (fade or other) and how long the change takes.', 'elementor-addon' ),
				),
			),
			'scrollytelling-widget'      => array(
				'summary'  => __( 'A split section: one side stays pinned on screen while the steps on the other side scroll past. The pinned side (a picture, video or big number) changes with every step.', 'elementor-addon' ),
				'good_for' => __( 'Telling a story, showing statistics one by one, explaining a process.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item in Steps. Write a title and text, then choose what the pinned side shows: an image, a video or a big text (such as "98%").', 'elementor-addon' ),
					__( 'Open Layout to choose which side is pinned and how wide it is.', 'elementor-addon' ),
					__( 'Open Animation & Progress to choose how the pinned side changes and to show a progress indicator.', 'elementor-addon' ),
				),
			),
			'logo-marquee-widget'        => array(
				'summary'  => __( 'A strip of logos that slides endlessly in one direction, like a news ticker, and pauses when the mouse is over it.', 'elementor-addon' ),
				'good_for' => __( '"Trusted by" or "Our partners" sections.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item in Logos and choose an image for each logo. Add a link if the logo should open a page.', 'elementor-addon' ),
					__( 'In Marquee choose the direction and speed.', 'elementor-addon' ),
					__( 'Keep Fade Edges on for soft edges, and Pause on Hover so visitors can look closely.', 'elementor-addon' ),
				),
			),
			'text-marquee-widget'        => array(
				'summary'  => __( 'A line of text that slides endlessly across the screen like a news ticker. Words can be solid or outlined, with a symbol between them.', 'elementor-addon' ),
				'good_for' => __( 'Big bold statements, announcements and decorative banners.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item in Text and type each phrase (add a link if you like).', 'elementor-addon' ),
					__( 'In Separator choose a symbol or icon to place between the phrases.', 'elementor-addon' ),
					__( 'In Marquee choose the direction and speed, and whether it pauses on hover.', 'elementor-addon' ),
				),
			),
			'image-trail-widget'         => array(
				'summary'  => __( 'Pictures appear one after another along the path of the mouse. A second mode shows a preview picture that follows the mouse when a text row is hovered.', 'elementor-addon' ),
				'good_for' => __( 'Creative landing pages, portfolios and menus with previews.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Effect, choose "Image Trail" or the hover preview mode.', 'elementor-addon' ),
					__( 'For the trail, choose your pictures in Trail Images. For the preview mode, add Rows with a title and a preview picture.', 'elementor-addon' ),
					__( 'Use the Behaviour section to set how far apart and how long the pictures show.', 'elementor-addon' ),
				),
				'tip'      => __( 'This effect needs a mouse. On touch screens a tap shows a picture instead.', 'elementor-addon' ),
			),
			'svg-line-draw-widget'       => array(
				'summary'  => __( 'Draws an SVG line illustration stroke by stroke, as if someone is drawing it. It can draw while scrolling, when it comes into view, on page load or on hover.', 'elementor-addon' ),
				'good_for' => __( 'Hand-drawn lines, signatures, icons and decorative illustrations.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In SVG, pick a built-in example, upload an SVG file, or paste SVG code.', 'elementor-addon' ),
					__( 'In Animation, choose when it draws (on scroll, when visible, on load, on hover or in a loop).', 'elementor-addon' ),
					__( 'Set the duration and delay, then change the line colour and thickness in the Style tab.', 'elementor-addon' ),
				),
				'tip'      => __( 'Use an SVG made of lines (strokes). A filled-in shape has nothing to draw.', 'elementor-addon' ),
			),
			'lottie-player-widget'       => array(
				'summary'  => __( 'Plays a Lottie animation: a small, sharp animated graphic (a .json file) from sites such as LottieFiles. It can follow the scroll, react to hover or play when it appears.', 'elementor-addon' ),
				'good_for' => __( 'Animated icons, illustrations and loading or success animations.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Animation, pick an example, upload a Lottie .json file, link to one, or paste its code.', 'elementor-addon' ),
					__( 'In Playback choose when it plays: while scrolling, on hover, when it comes into view, or on page load.', 'elementor-addon' ),
					__( 'Switch on Loop to repeat it, and change the Speed if needed.', 'elementor-addon' ),
				),
			),
			'animated-headline-widget'   => array(
				'summary'  => __( 'A heading where one word changes by itself (for example "We build websites / apps / brands") or where a word is highlighted with a drawn shape.', 'elementor-addon' ),
				'good_for' => __( 'The main heading of a homepage or landing page.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose the Headline Style: rotating text, or a highlighted word.', 'elementor-addon' ),
					__( 'Type the Text Before and Text After. In Animated Text click Add Item for each word or phrase that should take turns (Word / Phrase).', 'elementor-addon' ),
					__( 'In Animation choose how the words change (typing, fade, slide, flip) and how long each word stays.', 'elementor-addon' ),
				),
			),
			'animated-counter-widget'    => array(
				'summary'  => __( 'A number that counts up (for example from 0 to 1,500) when the visitor scrolls to it. It can also show a progress ring or bar.', 'elementor-addon' ),
				'good_for' => __( 'Statistics such as years in business, happy customers or projects finished.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Set the Starting Number and Ending Number, then add a Prefix or Suffix such as $ or + .', 'elementor-addon' ),
					__( 'Type a Title and Description to explain what the number means.', 'elementor-addon' ),
					__( 'In Animation choose how long it counts and whether it counts again each time it is seen.', 'elementor-addon' ),
				),
			),
			'timeline-widget'            => array(
				'summary'  => __( 'A vertical list of events (dates with titles and text) along a line that fills in as the visitor scrolls down.', 'elementor-addon' ),
				'good_for' => __( 'Company history, process steps, career or project milestones.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item. For each event, type a Date / Label (such as 2024), a Title and a Description. A picture and link are optional.', 'elementor-addon' ),
					__( 'In Layout choose whether items alternate left and right, or all sit on one side.', 'elementor-addon' ),
					__( 'Keep Scroll Progress on to fill the line while scrolling.', 'elementor-addon' ),
				),
			),
			'progress-bar-widget'        => array(
				'summary'  => __( 'Skill bars or progress circles that fill up, and count up to their percentage, when the visitor scrolls to them.', 'elementor-addon' ),
				'good_for' => __( 'Skills, language levels, service quality figures, fundraising goals or any "how much" number.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item. For each one type a Title and a Percentage from 0 to 100. Use "Text Instead Of Percentage" for words such as Expert.', 'elementor-addon' ),
					__( 'In Layout choose Bars or Circles, and whether to show the number on the title line or inside the bar.', 'elementor-addon' ),
					__( 'In Style set the fill color (add a second color for a gradient), the empty part color, the bar height or the circle size.', 'elementor-addon' ),
				),
				'tip'      => __( 'Visitors who ask their device for reduced motion, and pages without JavaScript, show the final values straight away.', 'elementor-addon' ),
			),
			'process-steps-widget'       => array(
				'summary'  => __( 'Numbered steps joined by a line. They sit side by side or one under another, and appear one by one as the visitor scrolls while the line draws itself.', 'elementor-addon' ),
				'good_for' => __( '"How it works" sections, onboarding, service or ordering processes, project phases.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item. For each step type a Title and a Description. An icon or your own label can replace the number.', 'elementor-addon' ),
					__( 'In Layout choose Horizontal or Vertical. A horizontal layout can turn vertical on tablets or phones, so long steps stay readable.', 'elementor-addon' ),
					__( 'In Style set the marker size and colors and the look of the connecting line.', 'elementor-addon' ),
				),
				'tip'      => __( 'Horizontal steps need room: with five or more steps, keep "Turn Vertical On" set to tablet and phone.', 'elementor-addon' ),
			),
			'icon-list-widget'           => array(
				'summary'  => __( 'A list where every item has an icon and a line of text. The icons can be joined by a line, so the list reads like a path from the first item to the last.', 'elementor-addon' ),
				'good_for' => __( 'Delivery or order stages, feature lists, checklists, opening steps, contact details (phone, email, address).', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item. For each one pick an icon and type the text. A link, a small second line and a different icon color are optional.', 'elementor-addon' ),
					__( 'In Layout choose Vertical or Horizontal, where the icon goes, its shape, and whether to show the connector line.', 'elementor-addon' ),
					__( 'In Style set the icon size and colors, the look of the line (color, dashed, dotted, thickness) and the spacing.', 'elementor-addon' ),
				),
				'tip'      => __( 'In a horizontal list the line fills the space between items, so "Space Between Items" in Spacing is also its length. Keep "Turn Vertical On" set to tablet and phone when there are more than three items.', 'elementor-addon' ),
			),
			'price-list-widget'          => array(
				'summary'  => __( 'A menu or price list. Each row shows the name on the left, a dotted line, and the price on the right, with an optional description under it.', 'elementor-addon' ),
				'good_for' => __( 'Restaurant and cafe menus, salon and spa price lists, service rates, ticket prices.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item. For each row type the Name and the Price exactly as it should show, with the currency. Add a description, a badge such as New or Vegan, an old price or a picture if you need them.', 'elementor-addon' ),
					__( 'Change Row Type to "Section heading" to start a new group such as Starters or Drinks.', 'elementor-addon' ),
					__( 'In Layout pick 1, 2 or 3 columns for each screen size, and the style of the line between name and price.', 'elementor-addon' ),
				),
				'tip'      => __( 'On a phone, set Columns to 1. Long names wrap onto two lines and the price stays on the right.', 'elementor-addon' ),
			),
			'social-icons-widget'       => array(
				'summary'  => __( 'A plain row of social and contact icons that sits in the page like any other widget. The floating, pop-out version is the separate Floating Social Buttons widget.', 'elementor-addon' ),
				'good_for' => __( 'Footers, headers, contact pages, team cards and the end of a blog post.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item, pick the Network and paste the link. For WhatsApp type the number, for Phone the number, for Email the address: the right link type is added for you.', 'elementor-addon' ),
					__( 'In Layout choose the alignment, the icon shape, and whether the names show next to or under the icons.', 'elementor-addon' ),
					__( 'In Style choose network colors or your own, and set the icon size, box size and spacing.', 'elementor-addon' ),
				),
				'tip'      => __( 'An icon without a link is hidden on the live site, so you can leave a network empty and fill it in later.', 'elementor-addon' ),
			),
			'text-path-widget'           => array(
				'summary'  => __( 'Text that runs along a curve: a wave, an arch, a smile or a circle. It stays real text, so it can be selected, read by search engines and screen readers, and used as a link.', 'elementor-addon' ),
				'good_for' => __( 'Badges and stamps, logo rings, playful headings, section dividers and decorative captions.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Type your Text and pick a Shape in Curve. Choose "My own SVG path" to paste a path drawn in Figma, Illustrator or Inkscape.', 'elementor-addon' ),
					__( 'Use Text Sits At and Move Along The Curve to place the text. On a circle, Repeat The Text fills the ring.', 'elementor-addon' ),
					__( 'In Style set the font, color and size. The size is measured inside the drawing, so the text grows and shrinks with the widget.', 'elementor-addon' ),
				),
			'plain-tabs-widget'          => array(
				'summary'  => __( 'A horizontal row of text tabs with the content of the chosen tab underneath. There are no images and no side layout: just the tab titles (with an optional small icon) and a panel.', 'elementor-addon' ),
				'good_for' => __( 'Services, features, pricing options, product details, FAQs split into groups, and any content that would be too long to show all at once.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item. For each tab type the Title, then write the content or pick a saved template. Turn on Open by Default for the tab that should start open.', 'elementor-addon' ),
					__( 'In Layout & Behavior choose the Tab Look (underline, pill, outline or text only), the alignment, and what the tabs do when they do not fit: scroll sideways, wrap or stack.', 'elementor-addon' ),
					__( 'In Style set the font, the colors for normal, hover and active tabs, and the look of the content panel.', 'elementor-addon' ),
				),
				'tip'      => __( 'Give a tab an Anchor ID such as pricing and a link to #pricing opens that tab. The arrow keys, Home and End also move between the tabs.', 'elementor-addon' ),
			),
			'pull-quote-widget'          => array(
				'summary'  => __( 'A quotation set apart from the text around it, with an optional quote mark and an author line with a name, a role or source and a photo. It is built as a real quotation, so search engines and screen readers understand it.', 'elementor-addon' ),
				'good_for' => __( 'Blog posts and articles, testimonials, press quotes, About pages and anywhere a sentence deserves to stand out.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Type the Quote without quotation marks, then fill in the author Name, Role Or Source and an optional Photo. Turn the author off for an unsigned quote.', 'elementor-addon' ),
					__( 'In Look pick the Style: a bar at the side, centered with a big mark, a card, or large between two lines. Choose the alignment and the quote mark.', 'elementor-addon' ),
					__( 'In Style set the quote font and color, the accent color of the bar, lines and mark, and the Box (background, border, shadow, padding).', 'elementor-addon' ),
				),
				'tip'      => __( 'Set a Maximum Width of about 700 px and center it so the quote does not stretch across a wide page. Use Behind the quote, faint for a large watermark-style mark.', 'elementor-addon' ),
			),
			'star-rating-widget'         => array(
				'summary'  => __( 'A rating shown as stars (or hearts, circles or diamonds) filled to any fraction, such as 4.3 out of 5. It works anywhere, with no WooCommerce needed, and can show the number and a short caption next to the shapes.', 'elementor-addon' ),
				'good_for' => __( 'Testimonials, reviews, team and service pages, directory listings, and any card that shows a score. Fill the rating from a custom field with a dynamic tag.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Type the Rating (decimals are fine) and what it is Out Of. Pick the Shape and whether the shapes are filled exactly, to the nearest half or to the nearest whole shape.', 'elementor-addon' ),
					__( 'In Text turn the rating text on or off, change its wording (for example "Rated {rating} out of {max}"), move it before, after, above or below the shapes and add a caption such as "Based on 128 reviews".', 'elementor-addon' ),
					__( 'In Style set the alignment, size, spacing and the filled and empty colors, then the fonts of the text and the caption.', 'elementor-addon' ),
				),
				'tip'      => __( 'Click the small dynamic icon next to Rating to read the number from a custom field, so every item in a Loop Grid shows its own score.', 'elementor-addon' ),
			),
				'tip'      => __( 'If letters are cut off at the edge, make the Font Size smaller or the text shorter. Long text on a short curve does not fit.', 'elementor-addon' ),
			),
			'stack-cards-widget'         => array(
				'summary'  => __( 'Cards that pile up while the visitor scrolls: each card stops near the top of the screen and the next one slides over it. Covered cards can shrink and darken a little.', 'elementor-addon' ),
				'good_for' => __( 'Services, features, portfolio highlights, steps in a story or any short list you want to reveal one card at a time.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item. For each card add a title, text, and optionally a small label, an image and a button.', 'elementor-addon' ),
					__( 'In Card Layout choose where the image goes. In Stacking set how far from the top the cards stop and how much of each card underneath stays visible.', 'elementor-addon' ),
					__( 'Use the device icon next to "On This Screen Size" to turn stacking off on phones if the cards are tall.', 'elementor-addon' ),
				),
				'tip'      => __( 'If the cards do not stick, a container around the widget is probably set to Overflow: Hidden. Keep "Repair Parents That Block Sticky" on, or change that container to Overflow: Default.', 'elementor-addon' ),
			),
			'horizontal-timeline-widget' => array(
				'summary'  => __( 'A timeline that runs sideways and can be scrolled with arrows or by dragging. On small screens it can switch to a vertical timeline.', 'elementor-addon' ),
				'good_for' => __( 'Company history, roadmaps and event schedules.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item and fill in the Date / Label, Title and Description for each event.', 'elementor-addon' ),
					__( 'In Layout, set the Orientation. By default it turns vertical on phones. Use the small device icon next to Orientation to choose differently for each screen size.', 'elementor-addon' ),
					__( 'Choose whether to show arrows and a progress line.', 'elementor-addon' ),
				),
			),
			'countdown-timer-widget'     => array(
				'summary'  => __( 'A countdown clock. It counts down to a date you pick, to the end of a product\'s scheduled sale, or gives each visitor their own timer that starts when they first arrive.', 'elementor-addon' ),
				'good_for' => __( 'Sales, launches, events and limited-time offers.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Countdown, choose the Type. "Due date" counts to a fixed date and time. "Sale end date of a product" counts to the end of the sale schedule set on a WooCommerce product. The other type gives every visitor a fresh timer (for example 24 hours).', 'elementor-addon' ),
					__( 'Choose the date, or set the days, hours and minutes of the timer. For a product sale, set the sale dates on the product (Product data > General > Schedule), then pick the product, or use "The current product" on a product page or in a Loop Item. Nothing shows for products that are not on sale or have no end date.', 'elementor-addon' ),
					__( 'In When Finished, choose what happens at zero: stay at zero, show a message, hide the timer, or send the visitor to another page.', 'elementor-addon' ),
				),
			),
			'audio-player-widget'      => array(
				'summary'  => __( 'A sound player with its own buttons, for one track or a playlist.', 'elementor-addon' ),
				'good_for' => __( 'Podcasts, music samples, voice messages and audio guides.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Tracks, choose a file from the Media Library or paste a link, then add the title and cover.', 'elementor-addon' ),
					__( 'Add more tracks to get a playlist.', 'elementor-addon' ),
					__( 'In Player, choose the layout and which buttons to show.', 'elementor-addon' ),
				),
			),
			'author-box-widget'      => array(
				'summary'  => __( 'A box that introduces the writer: picture, name, bio and a button to all their posts.', 'elementor-addon' ),
				'good_for' => __( 'Blog posts, news articles and Single Post templates.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep "Author of the current post" in a Single template, or choose a user or type the details.', 'elementor-addon' ),
					__( 'The bio comes from Users > Profile > Biographical Info.', 'elementor-addon' ),
					__( 'In Display, choose the picture position and what to show.', 'elementor-addon' ),
					__( 'In Search Engines (Person Schema), switch on the structured data so Google knows who wrote the article.', 'elementor-addon' ),
				),
				'tip'      => __( 'Leave Person Schema off if an SEO plugin such as Yoast or Rank Math already prints the author. Several boxes for the same author on one page print it once.', 'elementor-addon' ),
			),
			'business-hours-widget'      => array(
				'summary'  => __( 'A list of your opening hours with a live badge that says Open now, Closing soon or Closed, and a line such as "Closes at 6:00 PM" or "Opens tomorrow at 9:00 AM".', 'elementor-addon' ),
				'good_for' => __( 'Shops, clinics, restaurants, offices and branch pages.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Weekly Hours, edit each row: pick the days (one row can cover Monday to Friday), then Open, Closed or Open 24 hours and the times. Turn on Second Shift for a lunch break.', 'elementor-addon' ),
					__( 'Check the Timezone. The badge always uses the business timezone, wherever the visitor is, and it stays correct on cached pages.', 'elementor-addon' ),
					__( 'In Special Days, add holidays or events with a date. They replace the weekly hours on that day and drop out of the list once the date has passed.', 'elementor-addon' ),
				),
				'tip'      => __( 'A closing time earlier than the opening time means the shop is open past midnight (22:00 to 02:00). Turn on Search Engine Data only if no SEO plugin already prints LocalBusiness data for the page.', 'elementor-addon' ),
			),

			/* ---------- Content blocks ---------- */
			'accordion-widget'           => array(
				'summary'  => __( 'A list of questions or headings. Clicking one opens its answer, and clicking again closes it.', 'elementor-addon' ),
				'good_for' => __( 'FAQs, product details and any long content that should be tidy.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item. Type the Title (the question) and the Content (the answer), or choose a saved template to design the answer freely.', 'elementor-addon' ),
					__( 'In Accordion Settings choose whether only one item can be open at a time, and which item is open at the start.', 'elementor-addon' ),
					__( 'Turn on FAQ Schema (SEO) if the items are real questions and answers. Google may then show them in search results.', 'elementor-addon' ),
				),
			),
			'tabs-image-widget'          => array(
				'summary'  => __( 'Tabs on one side and a large picture with text on the other. Clicking a tab swaps the picture and text.', 'elementor-addon' ),
				'good_for' => __( 'Features, services, product versions and "how it works" sections.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item in Tabs. Type the Tab Title, then add the Image, Panel Heading and Panel Text for that tab.', 'elementor-addon' ),
					__( 'In Layout & Behavior choose where the tabs sit (left, right, top) and whether tabs change on click or on hover.', 'elementor-addon' ),
					__( 'Switch on Autoplay to move to the next tab automatically.', 'elementor-addon' ),
				),
			),
			'read-more-widget'           => array(
				'summary'  => __( 'Shows only the first part of a long text, with a Read More button that reveals the rest (and Read Less to hide it again).', 'elementor-addon' ),
				'good_for' => __( 'Long descriptions, biographies and product details.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Type or paste your long text in Content.', 'elementor-addon' ),
					__( 'In Read More Settings choose to cut the text by height or by number of lines, and set how much stays visible.', 'elementor-addon' ),
					__( 'Change the button words (Read More / Read Less) and choose a fade at the end of the cut text.', 'elementor-addon' ),
				),
			),
			'pricing-table-widget' => array(
				'summary'  => __( 'Pricing plans side by side. Each plan has a price, a feature list and a button, and a switch lets visitors flip between monthly and yearly prices.', 'elementor-addon' ),
				'good_for' => __( 'Pricing pages, subscriptions, service packages and course levels.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Open Plans and click Add Item for each plan. Type the name, the monthly price and (if you use the switch) the yearly price.', 'elementor-addon' ),
					__( 'Write the features one per line. Start a line with a minus sign (-) to show it with a cross, as not included.', 'elementor-addon' ),
					__( 'Turn on Featured Plan for the one you want to highlight, and set its badge text.', 'elementor-addon' ),
					__( 'In Billing Switch choose which period shows first, and in Prices & Layout set the currency symbol and the number of columns.', 'elementor-addon' ),
				),
			),
			'testimonial-carousel-widget' => array(
				'summary'  => __( 'Customer quotes with a photo, name, role and star rating, in a carousel that visitors can swipe, drag or move with arrows and dots.', 'elementor-addon' ),
				'good_for' => __( 'Reviews, case-study quotes and social proof near a buy button.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Open Testimonials and click Add Item. Type the quote, the name and the role, and choose a photo.', 'elementor-addon' ),
					__( 'Set the number of stars for each item (0 hides the stars).', 'elementor-addon' ),
					__( 'In Carousel choose how many slides show at once on each device, and switch on Autoplay if you want it to move by itself.', 'elementor-addon' ),
				),
				'tip'      => __( 'Autoplay stops by itself as soon as a visitor uses an arrow, a dot or drags the slides.', 'elementor-addon' ),
			),
			'team-member-widget' => array(
				'summary'  => __( 'A card for one person with a photo, name, role, short bio and social links.', 'elementor-addon' ),
				'good_for' => __( 'Team pages, doctor or staff listings and speaker lists. Place several cards in columns.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose the Photo and type the Name, Role and Short Bio.', 'elementor-addon' ),
					__( 'In Social Links add one item per network and type the name of the site, for example LinkedIn, so screen readers can read it.', 'elementor-addon' ),
					__( 'In Layout pick the photo on top, text over the photo or photo on the side, and choose to show the social icons under the text or over the photo on hover.', 'elementor-addon' ),
					__( 'In Search Engines (Person Schema) switch on the structured data to tell Google who this person is.', 'elementor-addon' ),
				),
				'tip'      => __( 'Person Schema uses only what the card shows. Add a link to the profile page and real social links for the best result.', 'elementor-addon' ),
			),
			'flip-box-widget' => array(
				'summary'  => __( 'A card with a front and a back. The back shows when a visitor hovers, tabs to the card, or clicks or taps it.', 'elementor-addon' ),
				'good_for' => __( 'Services, features and short offers where the details can wait until the visitor is interested.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Fill in the Front (icon or image, title, text) and the Back (the same, plus an optional button and link).', 'elementor-addon' ),
					__( 'In Flip Settings pick the effect (four flip directions, fade or slide up) and whether the back shows on hover or on click.', 'elementor-addon' ),
					__( 'Set the Height so both sides fit their text.', 'elementor-addon' ),
				),
				'tip'      => __( 'On touch screens a tap always flips the card, because there is no hover.', 'elementor-addon' ),
			),
			'icon-box-widget' => array(
				'summary'  => __( 'An icon, picture or number with a title and a short text. The link can be on the title, on the whole box, or on a button.', 'elementor-addon' ),
				'good_for' => __( 'Feature lists, services, steps in a process and benefit grids.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose what to show (icon, image or number), then type the title and description.', 'elementor-addon' ),
					__( 'Add a Link and choose where to put it: the title, the whole box or a button.', 'elementor-addon' ),
					__( 'In Layout place the icon on top, left or right. The Style tab changes the icon shape, colours and hover lift.', 'elementor-addon' ),
				),
			),
			'call-to-action-widget' => array(
				'summary'  => __( 'A banner with a headline, a short text and one or two buttons, on a colour, gradient or photo background.', 'elementor-addon' ),
				'good_for' => __( 'Sign-up prompts, offers, contact banners and the end of a page.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Type the Title and Description and add the Main Button text and link. A Second Button is optional.', 'elementor-addon' ),
					__( 'Pick a Layout: centred, left aligned, or split with a picture on one side.', 'elementor-addon' ),
					__( 'In Style > Box & Background choose a colour, gradient or photo. Add an Overlay Color if the text is hard to read on a photo.', 'elementor-addon' ),
				),
			),
			'data-table-widget' => array(
				'summary'  => __( 'A table built from CSV text, a CSV file or a Google Sheet, with sorting, search and Previous / Next pages.', 'elementor-addon' ),
				'good_for' => __( 'Price lists, schedules, comparison tables and any data that changes often.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose Data From. Use the Table builder to add rows one by one (one cell per line), paste your CSV, or paste the link of a CSV file or Google Sheet.', 'elementor-addon' ),
					__( 'Copying cells from Excel or Google Sheets? Paste them into the CSV box and set the Delimiter to Auto-detect.', 'elementor-addon' ),
					__( 'For a Google Sheet, share it as "anyone with the link can view" or publish it to the web, then paste its link.', 'elementor-addon' ),
					__( 'Switch sorting, search and Rows Per Page on or off in Features. On phones the table can scroll sideways, with the first column fixed in place, or turn each row into a card.', 'elementor-addon' ),
				),
				'tip'      => __( 'A Google Sheet is saved on your server and refreshed every hour by default, so the page loads fast. Change the time in Data.', 'elementor-addon' ),
			),
			'charts-widget' => array(
				'summary'  => __( 'Bar, line, area, pie, doughnut, radar and polar charts from a table you paste or a Google Sheet. The chart draws itself when it scrolls into view.', 'elementor-addon' ),
				'good_for' => __( 'Statistics, survey results, sales or progress, without an image or an outside service.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Pick the Chart Type, then copy your cells from Excel or Google Sheets and paste them into Table: series names in the first row, labels in the first column.', 'elementor-addon' ),
					__( 'Or choose A Google Sheet or CSV link in Add Data By, and the chart follows the sheet. Turn on Series Are in Rows if your table is laid out the other way.', 'elementor-addon' ),
					__( 'Use Chart Options for the legend, grid lines, axis titles and a symbol before or after each number, such as RM or %.', 'elementor-addon' ),
				),
				'tip'      => __( 'Typing labels and series one by one is still there under Add Data By. Pie, doughnut and polar charts show the first series only, with one colour per label taken from the Colors list.', 'elementor-addon' ),
			),
			'video-player-widget' => array(
				'summary'  => __( 'A video behind a poster picture and play button. YouTube or Vimeo only loads when the visitor clicks play, and the video plays in the page or in a lightbox.', 'elementor-addon' ),
				'good_for' => __( 'Fast pages with video, privacy-friendly YouTube embeds and video pop-ups.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose the Source and paste the YouTube or Vimeo link, or choose a video file.', 'elementor-addon' ),
					__( 'Type a Video Title. It names the play button for screen readers.', 'elementor-addon' ),
					__( 'Choose to play in the page or in a pop-up, and change the poster image, shape and play button style in Poster & Play Button.', 'elementor-addon' ),
				),
				'tip'      => __( 'Leave the poster empty to use the thumbnail from YouTube or Vimeo.', 'elementor-addon' ),
			),
			'video-gallery-widget'       => array(
				'summary'  => __( 'A grid of video thumbnails that open in a pop-up player, or one button that opens the pop-up. YouTube, Vimeo and video files, with previous / next buttons and an optional category filter.', 'elementor-addon' ),
				'good_for' => __( 'Video portfolios, testimonials, tutorials, course previews and a "Watch the video" button in a hero section.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Videos, add one row per video: choose the Source, paste the link (or pick a file) and type a Title.', 'elementor-addon' ),
					__( 'In Layout choose Thumbnail gallery or One button, then the columns, thumbnail shape and where the title goes.', 'elementor-addon' ),
					__( 'To sort the videos, type a Category in each row and switch on Show category filter.', 'elementor-addon' ),
					__( 'In Pop-up player choose autoplay, sound, player shape and the buttons. Use the Style tab for the look of the thumbnails, play button and filter.', 'elementor-addon' ),
				),
				'tip'      => __( 'YouTube and Vimeo thumbnails are found automatically; a video file needs a Thumbnail. Nothing loads from YouTube or Vimeo until a visitor clicks. For a vertical Short, set both the thumbnail and the player shape to Tall (9:16).', 'elementor-addon' ),
			),
			'social-float-widget'        => array(
				'summary'  => __( 'A round button fixed to a corner of the screen. When clicked it opens a list of contact links such as WhatsApp, Facebook or phone.', 'elementor-addon' ),
				'good_for' => __( 'Letting visitors contact you from any page with one tap.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Social Links click Add Item and pick the network. For WhatsApp, type the number with the country code and an optional pre-filled message.', 'elementor-addon' ),
					__( 'In Position choose the side and the distance from the edge and bottom.', 'elementor-addon' ),
					__( 'In Behavior choose whether it opens on click or hover, and when it first appears while scrolling.', 'elementor-addon' ),
				),
				'tip'      => __( 'Place this widget once, in your footer or a global template, so it shows on every page.', 'elementor-addon' ),
			),
			'section-template-widget'    => array(
				'summary'  => __( 'Shows a reusable block (a Section) that you designed once, anywhere on your site. Edit the section and every page that shows it changes.', 'elementor-addon' ),
				'good_for' => __( 'Call-to-action strips, contact blocks, newsletter sign-ups, team rows, banners and anything you repeat on many pages.', 'elementor-addon' ),
				'steps'    => array(
					__( 'First create the section: Imagint Addons > Templates > Add New > type "Section". Design it with Elementor and publish it.', 'elementor-addon' ),
					__( 'Back here, pick the section in the list. (If it is not listed, reload the editor.)', 'elementor-addon' ),
					__( 'No Elementor on the page? Paste the shortcode from the section\'s edit screen, for example [imagint_section id="123"].', 'elementor-addon' ),
				),
				'tip'      => __( 'A section cannot contain itself. Do not place a Section Template widget that points to its own section inside that section.', 'elementor-addon' ),
			),
			'bottom-nav-widget'          => array(
				'summary'  => __( 'A navigation bar fixed to the bottom of the screen on phones, like a mobile app. Each item has an icon and a label, the current page is highlighted, and one item can show the WooCommerce cart count.', 'elementor-addon' ),
				'good_for' => __( 'Online shops and any site where visitors browse on their phone and need the main pages one tap away.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Menu Items add 3 to 5 items: pick an icon, type a label and set the link. Switch on "Show cart count" for the Cart item.', 'elementor-addon' ),
					__( 'To open a panel from an item (for example a full menu), build it with the Off-Canvas widget and use #its-panel-id as the item link.', 'elementor-addon' ),
					__( 'In Layout & Behavior choose where it shows (mobile only by default), full width or floating pill, the active indicator, and whether it hides while scrolling down.', 'elementor-addon' ),
					__( 'Use the Style tab for colours, height, icon size, labels and the cart badge.', 'elementor-addon' ),
				),
				'tip'      => __( 'Place it once in a global footer template so it shows on every page. If it does not stay fixed to the screen, remove any entrance animation or transform from the section it sits in. In the editor it shows as a normal bar so you can style it.', 'elementor-addon' ),
			),
			'back-to-top-widget'         => array(
				'summary'  => __( 'A button that takes the visitor back to the top of the page with one click. It can float in a corner and appear only after scrolling, or sit inline, for example in a footer.', 'elementor-addon' ),
				'good_for' => __( 'Long pages, blog posts and any site with a long footer.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Button choose the icon, add optional text, and switch on the progress ring if you want one.', 'elementor-addon' ),
					__( 'In Position & Behavior choose floating or inline, the side, and how far the visitor scrolls before it appears.', 'elementor-addon' ),
					__( 'In the Style tab set the size, colours, hover colours, border, corners and shadow.', 'elementor-addon' ),
				),
				'tip'      => __( 'Place this widget once, in your footer or a global template, so it shows on every page. If it does not stay fixed to the screen, remove any entrance animation from the section it sits in.', 'elementor-addon' ),
			),
			'announcement-bar-widget'    => array(
				'summary'  => __( 'A slim strip for a short notice, such as free shipping, a sale or a holiday closing, with an optional link or button. Visitors can close it, and it stays closed for as long as you choose.', 'elementor-addon' ),
				'good_for' => __( 'Sales and promotions, shop notices, opening hours changes and site news.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Messages type your notice. Add link text and a link if you want a button or link. Add more messages to rotate them.', 'elementor-addon' ),
					__( 'In Position choose inline (where you place it), or fixed to the top or bottom of the screen.', 'elementor-addon' ),
					__( 'In Close Button choose whether visitors can close it and for how long it stays hidden. Change the Version when you write a new announcement, so everyone sees it again.', 'elementor-addon' ),
					__( 'In Schedule pick a start and end date if the notice should switch itself on and off.', 'elementor-addon' ),
					__( 'Use the Style tab for colours, text, spacing, the link or button, and the close button.', 'elementor-addon' ),
				),
				'tip'      => __( 'For a site-wide bar, place it once at the very top of your header template. In the editor a fixed bar is shown inline so you can style it, and the close button does nothing there.', 'elementor-addon' ),
			),
			'reading-progress-widget'    => array(
				'summary'  => __( 'A thin bar that fills as the visitor scrolls down the page or reads the article.', 'elementor-addon' ),
				'good_for' => __( 'Blog posts and long articles.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose Position: fixed to the top or bottom of the screen, or placed inline where you put the widget.', 'elementor-addon' ),
					__( 'Choose what to measure: the whole page, the post content, or one area you name.', 'elementor-addon' ),
					__( 'Set the bar colour and thickness in the Style tab.', 'elementor-addon' ),
				),
				'tip'      => __( 'To show a bar on every page without adding a widget each time, use the Page Helpers extension instead.', 'elementor-addon' ),
			),

			/* ---------- Dynamic lists (Loop) ---------- */
			'loop-grid-widget'           => array(
				'summary'  => __( 'Shows a list of your posts (or products, projects or any content type) as a grid of cards. You design the card once and it repeats for every item.', 'elementor-addon' ),
				'good_for' => __( 'Blog lists, project lists, product lists, related posts, team directories.', 'elementor-addon' ),
				'steps'    => array(
					__( 'First create a card design: Imagint Addons > Templates > Add New > type "Loop Item". Design one card with the Post widgets (Title, Featured Image ...).', 'elementor-addon' ),
					__( 'Back in this widget, choose that template as the Item Template and choose what to list in the Query section (post type, how many, order).', 'elementor-addon' ),
					__( 'In Layout set the number of columns and gaps. Use Pagination to choose page numbers, a Load More button or endless scrolling.', 'elementor-addon' ),
				),
				'tip'      => __( 'No template yet? The built-in card works straight away, so you can see results first and design your own later.', 'elementor-addon' ),
			),
			'nested-carousel-widget'     => array(
				'summary'  => __( 'Slides you design yourself. Each slide is a container, so you can put any widget in it.', 'elementor-addon' ),
				'good_for' => __( 'Dishes, services, team cards and any slider with your own layout.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Add the widget, then add or duplicate slides under Slides.', 'elementor-addon' ),
					__( 'Click inside a slide on the page and drag widgets into it.', 'elementor-addon' ),
					__( 'Set Slides Per View and Gap for desktop, tablet and phone.', 'elementor-addon' ),
				),
				'tip'      => __( 'Use a value such as 1.2 on phones so part of the next slide shows.', 'elementor-addon' ),
			),
			'loop-carousel-widget'       => array(
				'summary'  => __( 'The same list of posts as the Loop Grid, but shown as a swipeable slider with arrows and dots.', 'elementor-addon' ),
				'good_for' => __( 'Latest posts, featured products, testimonials and related items in a small space.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose the Item Template and what to list, the same way as in the Loop Grid.', 'elementor-addon' ),
					__( 'In Carousel set how many slides show at once (1.5 shows one and a half) and the gap.', 'elementor-addon' ),
					__( 'In Navigation choose arrows, dots and autoplay.', 'elementor-addon' ),
				),
			),
			'loop-filter-widget'         => array(
				'summary'  => __( 'A row of buttons (for example All, News, Offers) that filters a Loop Grid or Loop Carousel on the same page, without reloading the page.', 'elementor-addon' ),
				'good_for' => __( 'Letting visitors narrow a list of posts or products by category or tag.', 'elementor-addon' ),
				'steps'    => array(
					__( 'On the Loop Grid or Loop Carousel, open Advanced and type a name in CSS ID, for example "projects".', 'elementor-addon' ),
					__( 'In this widget, type exactly the same name in "Loop Widget CSS ID".', 'elementor-addon' ),
					__( 'Choose the Taxonomy (the group type, such as Categories) the buttons should be made from.', 'elementor-addon' ),
					__( 'To filter by an ACF or custom field instead (Brand, Color, City ...), set "Filter By" to ACF / custom field and pick the field. The buttons are its choices, or the values your posts already have.', 'elementor-addon' ),
				),
				'tip'      => __( 'If clicking a button does nothing, the two names do not match. If you leave the box empty, the first Loop Grid on the page is used.', 'elementor-addon' ),
			),
			'product-filter-widget'      => array(
				'summary'  => __( 'A filter panel for your online shop: a price slider, colour swatches or size buttons, and switches for "In stock only" and "On sale". The product list on the page updates by itself when a visitor picks something, without reloading the page.', 'elementor-addon' ),
				'good_for' => __( 'Shop and category pages, next to a Loop Grid or Loop Carousel that lists products. A free replacement for the filters of Elementor Pro.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'On the Loop Grid, open Query and set the source to Posts with the post type Product. Then open Advanced and type a name in CSS ID, for example "products".', 'elementor-addon' ),
					__( 'In this widget, type exactly the same name in "Loop Widget CSS ID".', 'elementor-addon' ),
					__( 'In Attributes, click Add Item for each attribute (for example Color and Size) and choose how to show it. Switch the price slider, stock and sale on or off in their own sections.', 'elementor-addon' ),
					__( 'Turn on "Show Product Count" for an attribute to show "Red (12)". The numbers follow the other filters the visitor has chosen. The Active Filters section adds a chip for every chosen filter and a Clear all button.', 'elementor-addon' ),
					__( 'For colour swatches, give each term a colour: Products > Attributes > Configure terms > Swatch colour. A term called "red" or "blue" works without it.', 'elementor-addon' ),
				),
				'tip'      => __( 'If nothing happens when you pick a filter, the two names do not match, or the Loop Grid is not set to list Products. The Loop Grid must use the Posts source: "Current query" cannot be filtered.', 'elementor-addon' ),
			),
			'loop-dropdown-filter-widget' => array(
				'summary'  => __( 'Drop-down menus that filter and sort a Loop Grid or Loop Carousel on the same page: pick a category, or sort by newest, oldest or A to Z.', 'elementor-addon' ),
				'good_for' => __( 'Long lists where buttons would take too much room.', 'elementor-addon' ),
				'steps'    => array(
					__( 'On the Loop Grid or Loop Carousel, open Advanced and type a name in CSS ID, for example "projects".', 'elementor-addon' ),
					__( 'In this widget, type the same name in "Loop Widget CSS ID".', 'elementor-addon' ),
					__( 'Turn on the Category Dropdown, the Sort Dropdown, or both, and choose the options to offer.', 'elementor-addon' ),
				),
			),

			/* ---------- Maps, menus, forms ---------- */
			'map-locator-widget'         => array(
				'summary'  => __( 'A map with a list of your branches or places beside it. Clicking a place in the list, or a pin on the map, opens a small card with the details.', 'elementor-addon' ),
				'good_for' => __( 'Store locators, branch lists, dealers, clinics and event venues.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Locations click Add Item. Type the Name, the Address, and the Coordinates (latitude, longitude). You can also add a phone number, opening hours and a photo.', 'elementor-addon' ),
					__( 'In Map choose the Map Provider. OpenStreetMap needs no setup. Google Maps needs an API key (Imagint Addons > Settings).', 'elementor-addon' ),
					__( 'In List Panel choose where the list sits, and turn on the search box and category chips if you have many places.', 'elementor-addon' ),
					__( 'In Clusters, Near Me & Directions you can group nearby pins into numbered circles, show a "Near me" button that lists distances, and choose which app the Get Directions button opens.', 'elementor-addon' ),
				),
				'tip'      => __( 'To get coordinates, right-click the place on Google Maps and click the numbers at the top of the menu to copy them.', 'elementor-addon' ),
			),
			'nav-menu-widget'            => array(
				'summary'  => __( 'Shows one of your WordPress menus as a navigation bar, with drop-down sub menus. On phones it turns into a hamburger button.', 'elementor-addon' ),
				'good_for' => __( 'The main menu in a header, or a menu list in a footer or sidebar.', 'elementor-addon' ),
				'steps'    => array(
					__( 'First build your menu in Appearance > Menus. Then, in this widget, choose it in Menu.', 'elementor-addon' ),
					__( 'Choose a horizontal or vertical Layout and a Hover Effect.', 'elementor-addon' ),
					__( 'In Mobile Menu choose when the hamburger button appears and whether the menu opens as a drop-down or slides in from a side.', 'elementor-addon' ),
				),
			),
			'mega-menu-widget'           => array(
				'summary'  => __( 'A menu bar where an item can open a large panel with anything in it (pictures, columns, buttons). On phones it turns into a slide-in menu.', 'elementor-addon' ),
				'good_for' => __( 'Shops and websites with many pages, where a simple drop-down is not enough.', 'elementor-addon' ),
				'steps'    => array(
					__( 'First design each panel in Elementor and save it (Templates > Saved Templates). A Container works best.', 'elementor-addon' ),
					__( 'In Menu Items click Add Item. Type the Title and Link. In "Dropdown Panel" choose the template to open (or None for a plain link).', 'elementor-addon' ),
					__( 'In Mega Panels choose whether panels open on hover or click and how wide they are.', 'elementor-addon' ),
				),
			),
			'off-canvas-widget'          => array(
				'summary'  => __( 'A button that slides a panel in from the side of the screen (a menu, a form, extra information). It closes again with a click outside, the Esc key or a close button.', 'elementor-addon' ),
				'good_for' => __( 'Mobile menus, side carts, contact panels and filters.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Open Button, choose a text button or a hamburger icon.', 'elementor-addon' ),
					__( 'In Panel Content, choose a saved Elementor template to show inside, or type simple text.', 'elementor-addon' ),
					__( 'In Panel Settings choose which side it slides from, its width, and whether the page behind is dimmed.', 'elementor-addon' ),
					__( 'On phones and tablets a visitor can also swipe the panel back toward its side to close it (Close With A Swipe).', 'elementor-addon' ),
				),
				'tip'      => __( 'To open the panel from any other link or button, give this widget a Panel ID (for example "menu") and use #menu as that link\'s address.', 'elementor-addon' ),
			),
			'order-tracking-widget'      => array(
				'summary'  => __( 'Customers type their order number and billing email and see where the order is.', 'elementor-addon' ),
				'good_for' => __( 'A "Track my order" page, also for guests without an account.', 'elementor-addon' ),
				'steps'    => array(
					__( 'WooCommerce must be active.', 'elementor-addon' ),
					__( 'Choose whether to show the items and the notes you send to customers.', 'elementor-addon' ),
				),
				'tip'      => __( 'Tracking numbers appear when a shipment tracking plugin saves them on the order.', 'elementor-addon' ),
			),
			'login-register-widget'      => array(
				'summary'  => __( 'Sign in, register and lost password forms that work without reloading the page.', 'elementor-addon' ),
				'good_for' => __( 'Popups, headers, membership pages and landing pages.', 'elementor-addon' ),
				'steps'    => array(
					__( 'To let visitors register, tick "Anyone can register" in Settings > General, or allow account creation in WooCommerce.', 'elementor-addon' ),
					__( 'Choose which forms and fields to show, and where visitors go afterwards.', 'elementor-addon' ),
				),
				'tip'      => __( 'Test it in a private window: signed-in visitors do not see the forms.', 'elementor-addon' ),
			),
			'form-widget'                => array(
				'summary'  => __( 'A contact or enquiry form. Visitors fill it in, and you get the answers by email. It can also keep every submission inside WordPress.', 'elementor-addon' ),
				'good_for' => __( 'Contact forms, quote requests, bookings, job applications and sign-ups.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Fields click Add Item for each question. Choose the Type (text, email, phone, drop-down, file upload ...), type the Label, and switch on Required if it must be filled in.', 'elementor-addon' ),
					__( 'In Email type the address that should receive the messages in "Send To". Leave it empty to use the site admin email.', 'elementor-addon' ),
					__( 'In Spam Protection choose a captcha if you receive spam. Saved submissions are listed under Form Submissions in the admin menu.', 'elementor-addon' ),
				),
				'tip'      => __( 'After publishing, fill the form in yourself once to check that the email arrives. If it does not, check the spam folder.', 'elementor-addon' ),
			),
			'add-to-cart-widget'         => array(
				'summary'  => __( 'An "Add to cart" button for one product in your online shop. Visitors click it and the product goes into their cart without the page reloading. It can show a quantity box and a "View cart" link afterwards.', 'elementor-addon' ),
				'good_for' => __( 'Product pages, landing pages that sell one product, and product cards inside a Loop Grid.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" for a product page or a Loop Grid item. To sell one product anywhere else, choose "A specific product" and type its Product ID.', 'elementor-addon' ),
					__( 'In Button, change the text and icon. In Quantity, switch on the quantity box if visitors may buy more than one.', 'elementor-addon' ),
					__( 'Use the Style tab to change colours, size and shape of the button and quantity box.', 'elementor-addon' ),
					__( 'For a "Buy now" button next to it, open Buy Now Button and switch it on. It adds the product and goes straight to the checkout (or the cart).', 'elementor-addon' ),
				),
				'tip'      => __( 'Products with choices (size, colour ...) show their options on the product page, and a "Select options" button in shop lists. Pair this widget with the Mini Cart widget: the cart count updates the moment something is added.', 'elementor-addon' ),
			),
			'product-gallery-widget'     => array(
				'summary'  => __( 'The pictures of one product in your online shop: a large image with small thumbnails to click, arrows, swiping on phones, zoom when the mouse moves over the image, and a "Sale!" badge. Clicking the large image can open all pictures full screen.', 'elementor-addon' ),
				'good_for' => __( 'Product pages and Single Product templates. Also landing pages that sell one product.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" on a product page or a Single Product template. To show one product anywhere else, choose "A specific product" and type its Product ID.', 'elementor-addon' ),
					__( 'In Thumbnails, choose where the small pictures go: below, left, right or hidden. You can pick a different place for tablet and mobile.', 'elementor-addon' ),
					__( 'In Zoom & Sale Badge, switch the hover zoom and the sale badge on or off.', 'elementor-addon' ),
					__( 'Use the Style tab for the shape of the large image, rounded corners, thumbnail borders and the arrows.', 'elementor-addon' ),
				),
				'tip'      => __( 'The images come from the product: the Product image and the Product gallery boxes on the product edit screen. For products with choices (colour, size ...), give each choice its own image in the product, and the gallery switches to it when the visitor picks that choice.', 'elementor-addon' ),
			),
			'product-tabs-widget'        => array(
				'summary'  => __( 'The tabs of a product page: Description, Additional information (size, weight, attributes) and Reviews, with the review form. You can add tabs of your own, for example Shipping or Size guide. It can also be an accordion, and it can turn into one on small screens.', 'elementor-addon' ),
				'good_for' => __( 'Product pages and Single Product templates.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" on a product page or a Single Product template.', 'elementor-addon' ),
					__( 'In Layout, choose tabs on top, tabs on the side or an accordion, and whether the tabs become an accordion on mobile.', 'elementor-addon' ),
					__( 'In Standard Tabs, switch tabs on or off and rename them. A tab only shows when the product has content for it.', 'elementor-addon' ),
					__( 'In Custom Tabs, add your own tabs with a text or a saved Elementor template.', 'elementor-addon' ),
				),
				'tip'      => __( 'The description is the text of the product itself (the big editor on the product edit screen). If a tab is missing, check that the product has that content. A link to "#reviews" anywhere on the page opens the Reviews tab.', 'elementor-addon' ),
			),
			'product-price-widget' => array(
				'summary'  => __( 'The price of one product in your online shop. It shows a normal price, a "from - to" range for products with choices, or the old price crossed out next to the new sale price.', 'elementor-addon' ),
				'good_for' => __( 'Product pages, Single Product templates, and product cards inside a Loop Item template.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" on a product page, in a Single Product template or inside a Loop Item. To show one product anywhere else, choose "A specific product" and type its Product ID.', 'elementor-addon' ),
					__( 'In Price, add text before ("From") or after ("incl. VAT"), and choose whether the old price sits on its own line.', 'elementor-addon' ),
					__( 'Use the Style tab to colour and size the whole price, the sale price and the old price separately.', 'elementor-addon' ),
				),
				'tip'      => __( 'The numbers come from the product itself (Regular price and Sale price on the product edit screen). Currency and decimals follow the WooCommerce settings.', 'elementor-addon' ),
			),
			'product-rating-widget' => array(
				'summary'  => __( 'The star rating of one product with the number of reviews. Clicking the number goes to the Reviews tab. The stars are exact: a 4.3 rating fills 86 percent of the five stars.', 'elementor-addon' ),
				'good_for' => __( 'Product pages, Single Product templates, and product cards inside a Loop Item template.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" on a product page, in a Single Product template or inside a Loop Item. To show one product anywhere else, choose "A specific product" and type its Product ID.', 'elementor-addon' ),
					__( 'In Rating, choose whether products without reviews show empty stars or nothing, and how the review count is written.', 'elementor-addon' ),
					__( 'Use the Style tab for star size, spacing and the filled and empty colours.', 'elementor-addon' ),
				),
				'tip'      => __( 'Reviews must be switched on in WooCommerce > Settings > Products. Put the Product Tabs widget on the same page so the review count opens the Reviews tab.', 'elementor-addon' ),
			),
			'product-sale-badge-widget' => array(
				'summary'  => __( 'A small badge such as "Sale!" or "-20%" that only appears while the product is on sale. When the sale ends, the badge disappears by itself.', 'elementor-addon' ),
				'good_for' => __( 'On top of a product image in a Loop Item template, or next to the price on a product page.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" on a product page, in a Single Product template or inside a Loop Item. To show one product anywhere else, choose "A specific product" and type its Product ID.', 'elementor-addon' ),
					__( 'In Badge, write your own text or choose to show the discount in percent.', 'elementor-addon' ),
					__( 'To put the badge on the image corner, open the Advanced tab, set Position to Absolute and choose Top and Start. Give the container around the image a Relative position.', 'elementor-addon' ),
				),
				'tip'      => __( 'In the Elementor editor the badge also shows, faded, for products that are not on sale, so you can design it. Visitors only see it when a product is really on sale.', 'elementor-addon' ),
			),
			'product-360-widget' => array(
				'summary'  => __( 'Lets visitors turn a product around by dragging it, swiping it or using the arrow keys. It plays a series of pictures taken around the product, one after another.', 'elementor-addon' ),
				'good_for' => __( 'Product pages and Single Product templates for products people want to see from every side: shoes, bags, furniture, gadgets, jewellery.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Photograph the product from many angles around it (24 to 36 pictures turn smoothly), always from the same distance and height.', 'elementor-addon' ),
					__( 'Add the pictures to the product gallery in the order you took them. Or choose "Pictures I choose" in the widget and pick them there.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" on a product page, or choose "A specific product" and type its Product ID.', 'elementor-addon' ),
					__( 'Optional: switch on Turn By Itself, change the speed, or reverse the drag direction.', 'elementor-addon' ),
				),
				'tip'      => __( 'It needs at least 3 pictures. All pictures load when the widget comes into view, so keep each one light (about 100 to 150 KB). Choose "Only when the visitor touches it" to save data on mobile.', 'elementor-addon' ),
			),
			'whatsapp-order-widget' => array(
				'summary'  => __( 'A button that opens WhatsApp with a ready-typed order for a product. The customer still has to press Send, and no WooCommerce order is created.', 'elementor-addon' ),
				'good_for' => __( 'Single Product templates, product pages, landing pages and product cards.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Add the widget next to the Add to Cart button.', 'elementor-addon' ),
					__( 'Type your WhatsApp number.', 'elementor-addon' ),
					__( 'Optional: change the message. You can use {product}, {options}, {quantity}, {sku} and {link}.', 'elementor-addon' ),
				),
				'tip'      => __( 'Options and quantity are read from the add to cart form of the same product on the page.', 'elementor-addon' ),
			),
			'quote-button-widget' => array(
				'summary'  => __( 'A button that opens the Request a quote form, for one product or for everything in the cart. Requests are saved in Imagint Addons > WooCommerce > Quotes and emailed to the shop.', 'elementor-addon' ),
				'good_for' => __( 'Shops that sell by quote (wholesale, custom orders, B2B). Use it where the automatic buttons do not reach: block carts, Single Product templates with their own layout, Loop Items and landing pages.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Open Imagint Addons > WooCommerce > Sales tools and switch on Request a quote.', 'elementor-addon' ),
					__( 'Add this widget where you want the button. Choose Ask A Quote For: one product, or everything in the cart.', 'elementor-addon' ),
					__( 'Optional: tick "Quote only" on a product (Product data > General) to remove its Add to cart button and price.', 'elementor-addon' ),
				),
				'tip'      => __( 'The form asks for a name and an email, and optionally a phone number, a company and a message. A hidden field and a limit per hour keep bots out.', 'elementor-addon' ),
			),
			'product-stock-progress-widget' => array(
				'summary'  => __( 'A bar that fills as a product sells, with text such as "42 sold, 18 left". It shows visitors that a product is popular and that stock is running out.', 'elementor-addon' ),
				'good_for' => __( 'Product pages, Single Product templates, sale and flash-sale blocks, and product cards inside a Loop Item template.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" on a product page, in a Single Product template or inside a Loop Item. To show one product anywhere else, choose "A specific product" and type its Product ID.', 'elementor-addon' ),
					__( 'In Progress Bar, choose what the bar shows. "Sold out of (sold + stock left)" needs "Manage stock" switched on in the product. "Sold out of a number I type" works for any product.', 'elementor-addon' ),
					__( 'Type your own Text. You can use {sold}, {left}, {total} and {percent}.', 'elementor-addon' ),
					__( 'Optional: hide the bar until a few have sold, and set a "low stock" number so the bar changes colour.', 'elementor-addon' ),
				),
				'tip'      => __( 'Units sold is the number WooCommerce counts when orders are paid (shown on the product as "Total sales"). A product that was sold before WooCommerce counted it starts at 0.', 'elementor-addon' ),
			),
			'product-stock-widget' => array(
				'summary'  => __( 'Tells visitors if one product is in stock, out of stock or on backorder, and optionally "Only 3 left" when the stock runs low. It can also offer an email signup so visitors are told when an out of stock product is back.', 'elementor-addon' ),
				'good_for' => __( 'Product pages, Single Product templates, and product cards inside a Loop Item template.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" on a product page, in a Single Product template or inside a Loop Item. To show one product anywhere else, choose "A specific product" and type its Product ID.', 'elementor-addon' ),
					__( 'In Stock Messages, reword each message. Switch on "Hide The In Stock Message" to only show problems.', 'elementor-addon' ),
					__( 'To use the low stock message, type a number in "Show Low Stock At Or Below". The product needs stock management switched on.', 'elementor-addon' ),
					__( 'Use the Style tab to choose a colour for each state.', 'elementor-addon' ),
					__( 'To collect emails for out of stock products, open Back In Stock Signup and switch on Show Email Signup. On a variable product the form appears when the chosen variation is out of stock, so place this widget near the variation options. Visitors get one email when WooCommerce marks the product In stock again.', 'elementor-addon' ),
				),
				'tip'      => __( 'Stock status and quantity are set on the product edit screen, in the Inventory tab. Who is waiting is shown in the "Waiting" column of the Products list and in a box on the product screen. Emails are sent by WordPress cron a few at a time.', 'elementor-addon' ),
			),
			'product-meta-widget' => array(
				'summary'  => __( 'The SKU, the categories and the tags of one product, as short "Label: value" rows. Categories and tags link to their pages.', 'elementor-addon' ),
				'good_for' => __( 'Product pages, Single Product templates, and product cards inside a Loop Item template.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Product, leave "The current product" on a product page, in a Single Product template or inside a Loop Item. To show one product anywhere else, choose "A specific product" and type its Product ID.', 'elementor-addon' ),
					__( 'In Rows, switch the SKU, Categories and Tags rows on or off and reword their labels.', 'elementor-addon' ),
					__( 'Choose to stack the rows or put them on one line.', 'elementor-addon' ),
					__( 'Use the Style tab for label and value colours and fonts.', 'elementor-addon' ),
				),
				'tip'      => __( 'A row is left out when the product has nothing for it, for example a product without tags. Add a text under "Text When There Is No SKU" if you prefer to show "N/A".', 'elementor-addon' ),
			),
			'wishlist-button-widget'     => array(
				'summary'  => __( 'A heart button for one product (or post). Visitors click it to save the product to their wishlist, and click again to take it out. The heart fills in when it is saved.', 'elementor-addon' ),
				'good_for' => __( 'Product cards inside a Loop Item template, product pages and Single Product templates.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Add the widget to your Loop Item template (Templates > Loop Item) or to a product page. Leave \"The current post or product\" so it saves the product of each card.', 'elementor-addon' ),
					__( 'In Button, choose an icon (or keep the built-in heart), and switch on Show Text if you want words next to it.', 'elementor-addon' ),
					__( 'In the Style tab use the Normal, Hover and Saved tabs to colour the heart in each state. Tip: put the button on top of the product image with the widget\'s Advanced > Position setting.', 'elementor-addon' ),
					__( 'Show the saved products on a page: add a Loop Grid, set its Source to \"Wishlist\" and pick your Loop Item template. Add the Wishlist Counter widget to your header and link it to that page.', 'elementor-addon' ),
				),
				'tip'      => __( 'Visitors who are not logged in are remembered by a cookie in their browser. Logged-in visitors keep the list in their account, so it follows them to other devices, and the list they built before logging in is merged into it. In the editor the heart only previews its look.', 'elementor-addon' ),
			),
			'wishlist-counter-widget'    => array(
				'summary'  => __( 'A heart icon with a small number on it: how many items the visitor saved. Clicking it opens the wishlist page. The number changes at once when something is saved or removed.', 'elementor-addon' ),
				'good_for' => __( 'The header of an online shop, next to the Mini Cart.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Add the widget to your Header template, next to the Mini Cart.', 'elementor-addon' ),
					__( 'In Counter, choose the Wishlist Page the heart should open, and whether the number shows as a badge or next to the icon.', 'elementor-addon' ),
					__( 'Switch on \"Hide The Number When It Is 0\" if you only want to see the badge when something is saved.', 'elementor-addon' ),
					__( 'Use the Style tab for colours, sizes and the badge position.', 'elementor-addon' ),
				),
				'tip'      => __( 'It starts at 0 in the editor and on the live site until the page has loaded, then shows the visitor\'s own number. This is what keeps it correct on cached pages.', 'elementor-addon' ),
			),
			'wishlist-share-widget'      => array(
				'summary'  => __( 'A button that makes a link to the visitor\'s wishlist, to send to a friend. The friend opens it and sees the list; a banner lets them copy it into their own wishlist.', 'elementor-addon' ),
				'good_for' => __( 'The wishlist page, next to the Loop Grid that shows the saved items.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Put the widget on your wishlist page, above or below the Loop Grid whose Source is "Wishlist".', 'elementor-addon' ),
					__( 'In Share Button, choose the Wishlist Page the link should open (or leave it empty to use this page) and change the texts.', 'elementor-addon' ),
					__( 'In Shared List Banner, write what people see when they open a shared link.', 'elementor-addon' ),
				),
				'tip'      => __( 'The link holds the product numbers, nothing is stored on your server, and it never expires. A shared list is read-only: it is never saved into the visitor\'s own list unless they press the copy button. In the editor the buttons only preview their look.', 'elementor-addon' ),
			),
			'recently-viewed-widget'     => array(
				'summary'  => __( 'Cards of the products the visitor looked at before: picture, name, price and an add to cart button. Each visitor sees their own list.', 'elementor-addon' ),
				'good_for' => __( 'The bottom of a product page, the cart page or the home page of a shop.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Add the widget where the cards should appear.', 'elementor-addon' ),
					__( 'In Products, choose the heading, how many products and which parts each card shows.', 'elementor-addon' ),
					__( 'Use the Style tab for columns, spacing, colours and the button.', 'elementor-addon' ),
				),
				'tip'      => __( 'Products are remembered in a cookie when a visitor opens a product page, so a new visitor sees nothing yet and the widget hides itself. Needs "Recently viewed products" to be on in Imagint Addons > WooCommerce. For your own card design use a Loop Grid with the source "Recently viewed products".', 'elementor-addon' ),
			),
			'cross-sells-widget'         => array(
				'summary'  => __( 'Offers products that go with what is in the cart, as cards with an add to cart button. It changes by itself when the cart changes.', 'elementor-addon' ),
				'good_for' => __( 'The Cart template, under the cart table.', 'elementor-addon' ),
				'steps'    => array(
					__( 'On each product, open Product data > Linked products and fill in Cross-sells.', 'elementor-addon' ),
					__( 'Add this widget to your Cart template and choose Cross-sells, Upsells or both.', 'elementor-addon' ),
					__( 'Style the cards in the Style tab.', 'elementor-addon' ),
				),
				'tip'      => __( 'Products already in the cart are never offered, and the widget hides itself when there is nothing to offer. In the editor it shows sample products.', 'elementor-addon' ),
			),
			'woo-page-widget'            => array(
				'summary'  => __( 'Prints the real WooCommerce cart, checkout form, account area or order summary inside a Theme Builder template. You design everything around it; WooCommerce keeps doing the work.', 'elementor-addon' ),
				'good_for' => __( 'The Cart, Checkout, My Account and Thank You templates of the Theme Builder.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Go to Templates > Add New and choose the type Cart, Checkout, My Account or Thank You (or start from a starter template).', 'elementor-addon' ),
					__( 'Design the page around it: a heading, columns, trust badges, a banner. Put this widget once, where the WooCommerce content should appear.', 'elementor-addon' ),
					__( 'Publish the template. It is used automatically on that page.', 'elementor-addon' ),
				),
				'tip'      => __( 'A template without this widget is ignored, so your normal page keeps working. In the editor you see a sample, not the live form. Test a real order on a staging copy before going live.', 'elementor-addon' ),
			),
			'frequently-bought-widget'   => array(
				'summary'  => __( 'Offers a few extra products next to the one the visitor is looking at. Each has a tick box and a price, the total follows the ticked ones, and one button adds them all to the cart.', 'elementor-addon' ),
				'good_for' => __( 'A Single Product template or a product page, under the Add to Cart widget.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Add the widget to your Single Product template, below the Add to Cart widget.', 'elementor-addon' ),
					__( 'In Offered Products, choose where the extra products come from: the Upsells or Cross-sells you set on each product (Product data > Linked products), related products, or IDs you type.', 'elementor-addon' ),
					__( 'Choose how many to offer and whether they start ticked.', 'elementor-addon' ),
					__( 'Style the box, pictures, list, total and button in the Style tab.', 'elementor-addon' ),
				),
				'tip'      => __( 'Only simple products that are in stock are offered. If the product of the page is a variable product (Colour, Size ...), the visitor chooses its options in the normal form first, and the widget uses that choice and price. Products are added through WooCommerce itself, so stock limits and the Mini Cart work as usual.', 'elementor-addon' ),
			),
			'compare-button-widget'      => array(
				'summary'  => __( 'A button for one product. Visitors click it to add the product to their comparison, and click again to take it out. Up to 4 products can be compared at once.', 'elementor-addon' ),
				'good_for' => __( 'Product cards inside a Loop Item template, product pages and Single Product templates.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Add the widget to your Loop Item template (Templates > Loop Item) or to a product page. Leave "The current product" so it picks the product of each card.', 'elementor-addon' ),
					__( 'In Button, change the texts and the icon, or switch Show Text off for an icon-only button.', 'elementor-addon' ),
					__( 'Add a Compare Bar to your Footer template, so visitors see what they picked and can open the comparison.', 'elementor-addon' ),
					__( 'Make a page called Compare and add the Compare Table widget to it.', 'elementor-addon' ),
				),
				'tip'      => __( 'The picked products are remembered in the visitor\'s browser (a cookie), so it works on cached pages and needs no account. Change how many products can be compared with the imagint_compare_max filter. In the editor the button only previews its look.', 'elementor-addon' ),
			),
			'compare-bar-widget'         => array(
				'summary'  => __( 'A bar stuck to the bottom of the screen that shows the products the visitor picked, with a small picture of each, a remove button, a Clear all link and a Compare now button.', 'elementor-addon' ),
				'good_for' => __( 'The Footer template of an online shop, so it shows on every page.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Add the widget to your Footer template.', 'elementor-addon' ),
					__( 'In Bar, choose the Compare Page: the page that has the Compare Table widget.', 'elementor-addon' ),
					__( 'Choose when it shows: from 1 or from 2 picked products, at the bottom or the top of the screen.', 'elementor-addon' ),
					__( 'Use the Style tab for colours, width, picture size and buttons.', 'elementor-addon' ),
				),
				'tip'      => __( 'The bar stays hidden until the visitor picks a product, and hides itself on the compare page. In the editor it shows two sample products so you can style it.', 'elementor-addon' ),
			),
			'compare-table-widget'       => array(
				'summary'  => __( 'A table with one column for each product the visitor picked and one row for each detail: price, rating, availability, attributes and an Add to cart button.', 'elementor-addon' ),
				'good_for' => __( 'A Compare page, opened from the Compare Bar.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make a normal page (for example Compare) and add the widget to it.', 'elementor-addon' ),
					__( 'In What To Show, switch on the rows you want. Attributes adds one row for each attribute (Colour, Size ...) of the products.', 'elementor-addon' ),
					__( 'In Behaviour, choose if visitors get an "Only show differences" tick box and if differing rows are highlighted.', 'elementor-addon' ),
					__( 'In the Compare Bar widget choose this page as the Compare Page.', 'elementor-addon' ),
				),
				'tip'      => __( 'Prices and stock are loaded fresh each time, so the table is right even on a cached page. On a small screen the table scrolls sideways and keeps the row names in view. In the editor it shows your 3 newest products.', 'elementor-addon' ),
			),
			'mini-cart-widget'           => array(
				'summary'  => __( 'A shopping cart button for your online shop. It shows how many items are in the cart (and optionally the total). Clicking it opens the cart in a side panel or a small drop-down, where visitors can remove products and go to checkout.', 'elementor-addon' ),
				'good_for' => __( 'Headers of WooCommerce shops, so visitors can see and open their cart from any page.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Make sure the WooCommerce plugin is active. Without it this widget shows nothing to visitors.', 'elementor-addon' ),
					__( 'In Cart Button, choose the icon, an optional word such as "Cart", and whether to show the item count and the total.', 'elementor-addon' ),
					__( 'In Cart Panel, choose what happens on click: a side panel, a small drop-down, or a jump to the Cart page. Tick "Keep Open In The Editor" if you want to style the panel while editing.', 'elementor-addon' ),
					__( 'In Panel Buttons, switch the View Cart and Checkout buttons on or off, and (for the side panel) pin them to the bottom so they are always in view.', 'elementor-addon' ),
					__( 'In Free Shipping Bar, switch it on and type the order amount that gets free shipping (or let it read your WooCommerce Free Shipping setting). The bar fills up as the cart grows and shows how much is still missing.', 'elementor-addon' ),
					__( 'Use the Style tab to change colours, sizes, the free shipping bar and the View cart / Checkout buttons.', 'elementor-addon' ),
				),
				'tip'      => __( 'Put it in your Header template so it shows on every page. The cart is empty until you add a product on the live site.', 'elementor-addon' ),
			),
			'search-form-widget'         => array(
				'summary'  => __( 'A search box for your website. Visitors type a word and see matching pages and posts. It can suggest results while they type.', 'elementor-addon' ),
				'good_for' => __( 'Headers, blogs, shops, and the Search Results and 404 templates.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose the Layout (button next to the box or inside it), the Placeholder text and what the button shows.', 'elementor-addon' ),
					__( 'In What To Search choose which content types to search (leave empty for everything).', 'elementor-addon' ),
					__( 'Turn on Live Suggestions to show matching results while the visitor types.', 'elementor-addon' ),
				),
			),

			/* ---------- Site pieces (Header and Single Post) ---------- */
			'site-logo-widget'           => array(
				'summary'  => __( 'Shows your website logo, linked to the home page. It uses the logo from Appearance > Customize > Site Identity unless you choose another image.', 'elementor-addon' ),
				'good_for' => __( 'Headers and footers built in Templates.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In Logo Source choose the site logo, your own image, or the site title as text.', 'elementor-addon' ),
					__( 'Choose where the logo links to (the home page by default).', 'elementor-addon' ),
					__( 'In the Style tab set the size, and optionally a smaller size for when the header shrinks on scroll.', 'elementor-addon' ),
				),
			),
			'post-title-widget'          => array(
				'summary'  => __( 'Shows the title of the post or page it is on. Inside a Loop Item card it shows the title of each post in the list.', 'elementor-addon' ),
				'good_for' => __( 'Single Post templates and Loop Item cards.', 'elementor-addon' ),
				'steps'    => array(
					$post_item_note,
					__( 'Choose the HTML Tag. Use H1 for the main page title, and H2 or H3 for titles in a list.', 'elementor-addon' ),
					__( 'Choose whether the title links to the post, and add text before or after it if you like.', 'elementor-addon' ),
					__( 'In a Product Archive / Shop, Product Category, Author Archive or Date Archive template, set \"Show\" to \"Archive heading\" to print the name of the shop, category, author or date being viewed.', 'elementor-addon' ),
				),
			),
			'post-content-widget'        => array(
				'summary'  => __( 'Shows the main text and pictures of the post or page it is on.', 'elementor-addon' ),
				'good_for' => __( 'Single Post templates, so every blog post uses the same layout.', 'elementor-addon' ),
				'steps'    => array(
					$post_item_note,
					__( 'Choose to show the full content or only a number of words.', 'elementor-addon' ),
					__( 'Style the text (font, colour) in the Style tab. It applies to all posts at once.', 'elementor-addon' ),
				),
			),
			'post-excerpt-widget'        => array(
				'summary'  => __( 'Shows the short summary of a post. If the post has no summary, the first words of the text are used.', 'elementor-addon' ),
				'good_for' => __( 'Loop Item cards, so each card shows a short teaser.', 'elementor-addon' ),
				'steps'    => array(
					$post_item_note,
					__( 'Set "Limit To Words" to decide how long the teaser is.', 'elementor-addon' ),
					__( 'Add text at the end (such as ...) and text to show when a post has no excerpt.', 'elementor-addon' ),
					__( 'In a Product Archive / Shop, Product Category or Author Archive template, set \"Show\" to \"Archive description\" to print the description of the category being viewed, or the author\'s biography.', 'elementor-addon' ),
				),
			),
			'post-featured-image-widget' => array(
				'summary'  => __( 'Shows the main picture of the post (its Featured Image).', 'elementor-addon' ),
				'good_for' => __( 'Single Post templates and Loop Item cards.', 'elementor-addon' ),
				'steps'    => array(
					$post_item_note,
					__( 'Choose a fallback image to show when a post has no featured image.', 'elementor-addon' ),
					__( 'Choose whether the picture links to the post, and set the size, ratio and hover zoom in the Style tab.', 'elementor-addon' ),
				),
			),
			'post-meta-widget'           => array(
				'summary'  => __( 'Shows small details about a post: author, date, last updated, reading time, number of comments, categories or tags.', 'elementor-addon' ),
				'good_for' => __( 'Under a post title or inside a Loop Item card.', 'elementor-addon' ),
				'steps'    => array(
					$post_item_note,
					__( 'Click Add Item for each detail and choose what to show (author, date, comments ...). Add an icon if you like.', 'elementor-addon' ),
					__( 'Choose whether the details sit in a row or in a list.', 'elementor-addon' ),
				),
			),
			'share-buttons-widget'       => array(
				'summary'  => __( 'Buttons that let visitors share the page on social networks (Facebook, X, LinkedIn, WhatsApp and more), copy its link, or open their phone\'s share menu.', 'elementor-addon' ),
				'good_for' => __( 'Blog posts, news and product pages.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click Add Item and choose a network for each button. Choose whether buttons show icons, text or both.', 'elementor-addon' ),
					__( 'In What To Share choose the current page (the default) or a link of your own.', 'elementor-addon' ),
					__( 'Add the "Copy link" button if you want visitors to copy the address in one click.', 'elementor-addon' ),
				),
			),
			'breadcrumbs-widget'         => array(
				'summary'  => __( 'A small trail that shows where the visitor is on the site, for example Home > Blog > Post name. Each part is a link back.', 'elementor-addon' ),
				'good_for' => __( 'Blog posts, shop products and any site with many levels. It also helps search engines understand your site.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose the separator between the parts (an arrow, a slash or your own).', 'elementor-addon' ),
					__( 'Choose whether to show Home, the category trail and the current page.', 'elementor-addon' ),
					__( 'Turn on Structured Data so search engines can read the trail.', 'elementor-addon' ),
				),
			),
			'post-comments-widget'       => array(
				'summary'  => __( 'Shows the comments people left on a post, and the form to leave a new one, in the same style as the rest of your page.', 'elementor-addon' ),
				'good_for' => __( 'The bottom of Single Post templates, under the post content.', 'elementor-addon' ),
				'steps'    => array(
					$post_item_note,
					__( 'Turn the comments and the form on or off, and choose the heading and button texts.', 'elementor-addon' ),
					__( 'Replies and paging follow Settings > Discussion in WordPress. Comments must also be allowed on the post itself.', 'elementor-addon' ),
					__( 'A post with no comments shows three sample comments here in the editor so you can style them. Visitors never see the samples.', 'elementor-addon' ),
				),
			),
			'post-navigation-widget'     => array(
				'summary'  => __( 'Previous post and Next post links shown at the end of a post, so visitors can keep reading.', 'elementor-addon' ),
				'good_for' => __( 'The bottom of Single Post templates.', 'elementor-addon' ),
				'steps'    => array(
					$post_item_note,
					__( 'Choose what each link shows: a label, the post title, the featured image and arrows.', 'elementor-addon' ),
					__( 'Turn on "Only Posts In The Same Term" so the links stay inside the same category.', 'elementor-addon' ),
				),
			),
			'table-of-contents-widget'   => array(
				'summary'  => __( 'A list of links made automatically from the headings of the page. Clicking one scrolls to that part, and the part being read is highlighted.', 'elementor-addon' ),
				'good_for' => __( 'Long articles, guides and documentation.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Choose where to find headings (the post content by default) and which heading levels to include (for example H2 and H3).', 'elementor-addon' ),
					__( 'In Sticky & Collapse choose whether the list stays visible while scrolling and collapses on mobile.', 'elementor-addon' ),
					__( 'In Behavior set the Scroll offset to the height of your sticky header so headings are not hidden behind it.', 'elementor-addon' ),
				),
			),
		);
	}

	/**
	 * Every extension, in plain words.
	 *
	 * @return array slug => { summary, good_for, steps[], tip }
	 */
	public static function extensions() {
		return array(
			'extend-container'              => array(
				'summary'  => __( 'Makes any widget or container move, fade, blur, rotate or change size as the visitor scrolls past it.', 'elementor-addon' ),
				'good_for' => __( 'Headings that slide in, images that grow, sections that fade away.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click any widget or container in the editor and open Advanced.', 'elementor-addon' ),
					__( 'Open "Imagint Magic Scroll" and switch on Enable Magic Scroll.', 'elementor-addon' ),
					__( 'Pick a preset effect, or set each effect yourself. Preview it by scrolling in the editor.', 'elementor-addon' ),
					__( 'On a container, set Apply To > Its children, one by one to give every widget inside the same effect, each starting a little after the previous one.', 'elementor-addon' ),
				),
				'tip'      => __( 'Use only a few effects per page. Too much movement is tiring to look at.', 'elementor-addon' ),
			),
			'extend-floating'               => array(
				'summary'  => __( 'Makes a widget gently float up and down (or sideways), like it is hovering.', 'elementor-addon' ),
				'good_for' => __( 'Decorative pictures, badges, icons and shapes.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget and open Advanced > Floating Effect.', 'elementor-addon' ),
					__( 'Switch on Enable Floating.', 'elementor-addon' ),
					__( 'Turn on Horizontal Floating and/or Vertical Floating, set how far it moves in pixels, and set the Speed in seconds.', 'elementor-addon' ),
				),
			),
			'extend-custom-css'             => array(
				'summary'  => __( 'A box where you can write your own CSS (styling code) for one widget or container only.', 'elementor-addon' ),
				'good_for' => __( 'Small design changes that the normal style options cannot do. It needs some CSS knowledge.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget and open Advanced > Imagint Custom CSS.', 'elementor-addon' ),
					__( 'Write your CSS in the box. Use the word "selector" to mean this element, for example: selector { border-radius: 20px; }', 'elementor-addon' ),
					__( 'The change shows straight away in the editor.', 'elementor-addon' ),
				),
			),
			'extend-element-js'             => array(
				'summary'  => __( 'A box where you can write your own JavaScript (small scripts that add behaviour) for one widget or container only.', 'elementor-addon' ),
				'good_for' => __( 'Small interactions the normal options cannot do, such as a click action or a tracking event on one button. It needs some JavaScript knowledge, and only users who may post unfiltered HTML (administrators) can see the box.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget and open Advanced > Imagint Custom JS.', 'elementor-addon' ),
					__( 'Write your JavaScript in the box. Two variables are ready: element (this element) and $element (the same, with jQuery).', 'elementor-addon' ),
					__( 'Click Preview to test it. It runs on the live site, not inside the editor.', 'elementor-addon' ),
				),
				'tip'      => __( 'Switch Run this script off if something breaks, no need to delete the code. For a script that runs on a whole page, use Imagint Addons > Custom JS & PHP.', 'elementor-addon' ),
			),
			'extend-custom-js'              => array(
				'summary'  => __( 'A manager for your own JavaScript (small scripts that add behaviour to your site) and PHP snippets (small code pieces that run on the server). Each can be switched on or off and limited to certain pages.', 'elementor-addon' ),
				'good_for' => __( 'Adding tracking codes, small tweaks or custom features without another plugin. It needs coding knowledge.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Open Imagint Addons > Custom JS & PHP.', 'elementor-addon' ),
					__( 'Add a new script or snippet, paste the code, and choose the pages it should run on.', 'elementor-addon' ),
					__( 'Switch it on. Switch it off if something on the site breaks.', 'elementor-addon' ),
				),
				'tip'      => __( 'Wrong PHP code can break your website. Test it on a staging copy first, and only paste code from sources you trust.', 'elementor-addon' ),
			),
			'extend-glass'                  => array(
				'summary'  => __( 'Gives a widget or container a frosted-glass look (blurred, see-through background) and/or a border with moving colours.', 'elementor-addon' ),
				'good_for' => __( 'Cards and boxes placed over a picture or colourful background.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget and open Advanced > Glass & Gradient Border.', 'elementor-addon' ),
					__( 'Switch on Glass Effect and choose the colour and blur amount.', 'elementor-addon' ),
					__( 'Switch on Gradient Border to add a coloured edge, and Animate Gradient to make the colours move.', 'elementor-addon' ),
				),
				'tip'      => __( 'The glass effect only shows when something (a picture or colour) is behind the box.', 'elementor-addon' ),
			),
			'extend-split-text'             => array(
				'summary'  => __( 'Animates the text inside a widget or container piece by piece when it scrolls into view: letter by letter, word by word, or line by line.', 'elementor-addon' ),
				'good_for' => __( 'Big hero headings, intro paragraphs, quotes and section titles.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click a Heading or Text Editor widget (or a container) and open Advanced > Split Text Reveal.', 'elementor-addon' ),
					__( 'Turn it on, then choose Split Into (Letters for short headings, Words or Lines for longer text) and an Effect.', 'elementor-addon' ),
					__( 'Adjust the duration, the delay between pieces, the order and when it starts. Scroll the page in the editor to see it play.', 'elementor-addon' ),
				),
				'tip'      => __( 'Links, bold text and line breaks inside the text are kept, and screen readers still read the normal text. Visitors who set "reduce motion" on their device just see the text.', 'elementor-addon' ),
			),
			'extend-shape-mask'             => array(
				'summary'  => __( 'Cuts a widget, picture or container into a shape such as a circle, hexagon, star, arrow, blob, wave or slanted edge. You can also use your own SVG or PNG as the shape.', 'elementor-addon' ),
				'good_for' => __( 'Round or hexagon profile photos, slanted section edges, wavy dividers, and pictures that change shape on hover.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget or container and open Advanced > Shape Mask.', 'elementor-addon' ),
					__( 'For an Image widget set Apply To = The picture inside only, then pick a Shape.', 'elementor-addon' ),
					__( 'Use the device icon next to Shape for a different shape (or None) on tablet and mobile, and Shape on Hover for a change when the mouse is over it.', 'elementor-addon' ),
				),
				'tip'      => __( 'A shape also cuts off shadows and borders. For a shadow, put the element inside a container and add a drop-shadow to that container. In the editor the blue selection handles may look cut off; use the Navigator if needed.', 'elementor-addon' ),
			),
			'extend-tooltip'                => array(
				'summary'  => __( 'Shows a small speech bubble with text when a visitor hovers over, taps or clicks a widget.', 'elementor-addon' ),
				'good_for' => __( 'Explaining an icon, a button or a price in a few words.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget and open Advanced > Tooltip.', 'elementor-addon' ),
					__( 'Switch on Enable Tooltip and type the Tooltip Text.', 'elementor-addon' ),
					__( 'Choose the position, when it shows (hover, focus or click) and its style.', 'elementor-addon' ),
				),
			),
			'extend-acf-dynamic'            => array(
				'summary'  => __( 'Lets any setting that has the small database icon pull its value from your content automatically: a custom field (ACF), the post link, title, date, author, categories or featured image, or a WooCommerce product detail such as the price, SKU or stock.', 'elementor-addon' ),
				'good_for' => __( 'Templates that must change for each post, such as a card whose button links to that post.', 'elementor-addon' ),
				'steps'    => array(
					__( 'In the editor, find a setting with a small stack (database) icon, such as a Link, Text or Image.', 'elementor-addon' ),
					__( 'Click the icon and pick a tag, for example "Post URL" from the Imagint Post group, or an ACF field.', 'elementor-addon' ),
					__( 'The value now changes automatically for each post. Product tags (Imagint Product group: price, sale price, discount, SKU, stock, rating) use the product of the page or Loop Grid card, or the Product ID you type in the tag settings.', 'elementor-addon' ),
				),
			),
			'extend-lazy-render'            => array(
				'summary'  => __( 'Lets the browser skip drawing a section until the visitor scrolls close to it. Long pages open faster.', 'elementor-addon' ),
				'good_for' => __( 'Long landing pages with many sections.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click a section or container far down the page and open Advanced > Lazy Render.', 'elementor-addon' ),
					__( 'Switch it on and type an estimated height, so the scrollbar does not jump.', 'elementor-addon' ),
					__( 'Do not use it on the first section the visitor sees.', 'elementor-addon' ),
				),
			),
			'extend-page-helpers'           => array(
				'summary'  => __( 'Adds two small helpers to your whole site: a Back to top button and a reading progress bar.', 'elementor-addon' ),
				'good_for' => __( 'Long pages and blog posts.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep this extension on.', 'elementor-addon' ),
					__( 'Open Imagint Addons > Settings > Page helpers.', 'elementor-addon' ),
					__( 'Switch on the Back to top button and/or the reading progress bar, then choose colours and position.', 'elementor-addon' ),
				),
			),
			'extend-custom-cursor'          => array(
				'summary'  => __( 'Replaces the mouse pointer with a custom one while it is over an element you choose: a small dot with a ring that follows it smoothly. It can grow or show a word, image or icon when over links.', 'elementor-addon' ),
				'good_for' => __( 'Creative portfolios and agency websites. It only works for visitors with a mouse.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep this extension on, click the widget or container you want it on, and open Advanced > Custom Cursor.', 'elementor-addon' ),
					__( 'Switch on \"Use a custom cursor here\" and choose the dot and ring size, colour and blend mode. To cover a whole page, switch it on for the top container.', 'elementor-addon' ),
					__( 'For one element inside, open its Advanced > Custom Cursor and pick \"Cursor over this element\" (for example show the word \"View\").', 'elementor-addon' ),
				),
			),
			'extend-conditional-visibility' => array(
				'summary'  => __( 'Shows or hides a widget or container depending on who is looking: logged in or not, user role, date or time, device, country and more.', 'elementor-addon' ),
				'good_for' => __( 'Members-only content, time-limited offers, or a different message for mobile visitors.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget and open Advanced > Conditional Visibility.', 'elementor-addon' ),
					__( 'Switch it on, choose Show or Hide, and click Add Item to add a rule (for example "Logged in" or "Mobile").', 'elementor-addon' ),
					__( 'Choose whether all rules or any one rule must match.', 'elementor-addon' ),
				),
				'tip'      => __( 'Hidden items still exist on the page for the editor. Test by opening the page in a private window.', 'elementor-addon' ),
			),
			'extend-schema'                 => array(
				'summary'  => __( 'Helps Google understand your pages. On WooCommerce product pages built with a custom template it adds the Product data (price, stock, rating) that WooCommerce would otherwise leave out. It also powers the Review data switch in the Testimonial Carousel. FAQ, Video, Breadcrumb, Opening hours and Person data (Team Member, Author Box) are switches inside those widgets.', 'elementor-addon' ),
				'good_for' => __( 'Online shops with a custom product page, and pages with real customer reviews.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep this extension on. Product data is added by itself on product pages that do not have it.', 'elementor-addon' ),
					__( 'For reviews, open the Testimonial Carousel, switch on Review Schema (SEO), and type the name of the product or service being reviewed.', 'elementor-addon' ),
					__( 'Check a page with Google\'s Rich Results Test (search.google.com/test/rich-results).', 'elementor-addon' ),
				),
				'tip'      => __( 'If an SEO plugin such as Rank Math or Yoast WooCommerce SEO is active, it already prints product data and this extension stays out of the way.', 'elementor-addon' ),
			),
			'extend-mouse-parallax'         => array(
				'summary'  => __( 'Moves the layers inside a container by different amounts as the mouse moves.', 'elementor-addon' ),
				'good_for' => __( 'Hero sections with cut-out images, shapes and headings.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the container and open Advanced > Mouse Parallax, then switch on Move The Layers Inside.', 'elementor-addon' ),
					__( 'Optional: click a widget inside it and set Depth As A Layer (negative moves against the mouse, 0 stays still).', 'elementor-addon' ),
					__( 'Open the live page with a mouse to see it. It is off in the editor.', 'elementor-addon' ),
				),
			),
			'extend-gradient-text'          => array(
				'summary'  => __( 'Fills text with a gradient, still or moving.', 'elementor-addon' ),
				'good_for' => __( 'Hero headings and short highlights.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click a widget or container and open Advanced > Gradient Text.', 'elementor-addon' ),
					__( 'Switch it on and pick the colours. Switch on Animate to make it move.', 'elementor-addon' ),
				),
			),
			'extend-grain'                  => array(
				'summary'  => __( 'Adds a fine grain texture to a container or widget.', 'elementor-addon' ),
				'good_for' => __( 'Gradient backgrounds, hero sections and flat colour blocks.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the container or widget and open Advanced > Grain Overlay.', 'elementor-addon' ),
					__( 'Switch it on, then adjust Strength, Grain Size and Blend. You can see it in the editor.', 'elementor-addon' ),
				),
			),
			'extend-click-fx'               => array(
				'summary'  => __( 'Ripple on buttons, and confetti on a click, a sent form or add to cart.', 'elementor-addon' ),
				'good_for' => __( 'Call-to-action buttons, sign-up forms and product pages.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget, or the container around it, and open Advanced > Click Effects.', 'elementor-addon' ),
					__( 'Switch on Ripple and / or the confetti moments you want.', 'elementor-addon' ),
					__( 'Test on the live page, including a real form send and add to cart.', 'elementor-addon' ),
				),
			),
			'extend-image-reveal'           => array(
				'summary'  => __( 'Opens images with a mask or curtain as they scroll into view.', 'elementor-addon' ),
				'good_for' => __( 'Portfolios, about sections and large feature images.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the image widget, or a container with images, and open Advanced > Image Reveal.', 'elementor-addon' ),
					__( 'Switch on Reveal Images On Scroll and pick a Style.', 'elementor-addon' ),
				),
			),
			'extend-tilt'                   => array(
				'summary'  => __( 'Tips a widget or container toward the mouse pointer.', 'elementor-addon' ),
				'good_for' => __( 'Cards, images and product tiles.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget or container and open Advanced > 3D Tilt Hover.', 'elementor-addon' ),
					__( 'Switch it on, then adjust the tilt, zoom and glare, and check on the live page.', 'elementor-addon' ),
					__( 'For phones, also switch on Gyroscope Tilt On Phones. Test on a real phone over HTTPS; iPhones show a button to allow motion.', 'elementor-addon' ),
				),
			),
			'extend-magnetic'               => array(
				'summary'  => __( 'Makes a widget or container lean toward the mouse pointer when it comes close, then settle back when it leaves.', 'elementor-addon' ),
				'good_for' => __( 'Call-to-action buttons, social icons, logos and cards on creative or agency pages. Works only for visitors with a mouse.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep this extension on, click the widget or container, and open Advanced > Magnetic Hover.', 'elementor-addon' ),
					__( 'Switch on Enable Magnetic Hover, then adjust Pull Strength, Furthest It Can Move and Reach.', 'elementor-addon' ),
					__( 'Open the live page to see it: the effect is switched off inside the editor.', 'elementor-addon' ),
				),
				'tip'      => __( 'Use it on small elements. A big section that follows the mouse is more distracting than helpful.', 'elementor-addon' ),
			),
			'extend-stagger'                => array(
				'summary'  => __( 'Makes the widgets inside a container appear one after the other when the container scrolls into view.', 'elementor-addon' ),
				'good_for' => __( 'Rows of cards, feature lists, pricing columns, logo grids, team members, menus of icons.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the container that holds the items and open Advanced > Stagger Children.', 'elementor-addon' ),
					__( 'Switch on Enable Stagger and pick an Effect.', 'elementor-addon' ),
					__( 'For an Icon List, Price List, Team Member or Logo Marquee, click the widget itself and open Advanced > Stagger Items.', 'elementor-addon' ),
					__( 'Set Delay Between Children (how long each item waits for the one before) and the Order.', 'elementor-addon' ),
					__( 'Open the live page to see it. The editor shows the content as it is.', 'elementor-addon' ),
				),
				'tip'      => __( 'It animates the direct children. If the items sit deeper (the cards of a Loop Grid, for example), type their CSS class, such as .my-card, into Children Selector. Do not also put an Elementor entrance animation or Magic Scroll on the same items. The effect is skipped for visitors who ask their device for reduced motion.', 'elementor-addon' ),
			),
			'extend-hover-fx'               => array(
				'summary'  => __( 'Adds a hover look to any widget or container: Lift (moves up), Glow (soft coloured light) Shine (a bright streak sweeps across) and Spotlight (a soft light follows the mouse). Mix them as you like.', 'elementor-addon' ),
				'good_for' => __( 'Cards, buttons, images, pricing boxes, icon boxes and product tiles.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the widget or container and open Advanced > Hover Effects.', 'elementor-addon' ),
					__( 'Switch on Lift, Glow, Shine and / or Spotlight, then set the colours and sizes that appear under each one.', 'elementor-addon' ),
					__( 'Move the mouse over the element to try it, right in the editor.', 'elementor-addon' ),
				),
				'tip'      => __( 'Lift does not work on an element that also has Magic Scroll, because Magic Scroll moves the element itself. Glow replaces the element\'s own shadow while it is hovered. Phones and tablets do not show hover effects.', 'elementor-addon' ),
			),
			'extend-animated-gradient'      => array(
				'summary'  => __( 'Gives a container a background of two to four colours that keeps moving.', 'elementor-addon' ),
				'good_for' => __( 'Hero sections, banners, call-to-action strips and footers.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Click the container and open Advanced > Animated Gradient Background.', 'elementor-addon' ),
					__( 'Switch it on, choose Flow or Spin, and pick your colours. Leave Color 3 and 4 empty for a two-colour gradient.', 'elementor-addon' ),
					__( 'Set how long one loop takes. Higher is calmer.', 'elementor-addon' ),
				),
				'tip'      => __( 'It replaces the container\'s own background picture or colour. Keep text colours readable on every colour you pick. It stays still for visitors who ask their device for reduced motion, and you can also keep it still on phones.', 'elementor-addon' ),
			),
			'extend-sticky'                 => array(
				'summary'  => __( 'Keeps a widget or container on screen while the visitor scrolls: a sidebar, a table of contents, a header or a bar at the bottom of the screen.', 'elementor-addon' ),
				'good_for' => __( 'A sticky sidebar next to a long article or product page, a sticky header, a "Buy now" or "Book now" bar, a sticky table of contents.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep this extension on, click the widget or container, and open Advanced > Sticky.', 'elementor-addon' ),
					__( 'Switch on Enable Sticky. For a sidebar, keep Inside its parent and put the sticky element in a container next to the long content. For a header or a bar, choose Whole page.', 'elementor-addon' ),
					__( 'Set the Offset (the space kept from the screen edge), and use the device icons next to On This Screen Size to turn it off on phones if it takes too much room.', 'elementor-addon' ),
					__( 'For a header that shrinks on scroll, go to When Stuck and set a smaller Padding and Logo / Image Height. Background, shadow and Start After Scrolling are there too.', 'elementor-addon' ),
					__( 'Open the live page to check it. Whole page mode does not move in the editor.', 'elementor-addon' ),
				),
				'tip'      => __( 'Inside its parent, the element can only travel as far as its parent is tall, so the parent must be as tall as the long content beside it. If a header does not stick, choose Whole page. Avoid putting a Floating or Magic Scroll effect on the same element.', 'elementor-addon' ),
			),
			'extend-smooth-scroll'          => array(
				'summary'  => __( 'Replaces the browser\'s jumpy wheel scrolling with a soft, eased glide across the whole site.', 'elementor-addon' ),
				'good_for' => __( 'Portfolio, agency and landing pages with scroll animations (it pairs well with Magic Scroll and Scrollytelling).', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep this extension on and open Imagint Addons > Settings > Smooth scroll.', 'elementor-addon' ),
					__( 'Tick Turn on smooth scrolling, then adjust the glide time and wheel speed.', 'elementor-addon' ),
					__( 'If you have a sticky header, type its height under Space above an anchor.', 'elementor-addon' ),
				),
				'tip'      => __( 'A box that has its own scrollbar (such as a list inside a popup) can be kept normal by adding the attribute data-lenis-prevent to it.', 'elementor-addon' ),
			),
			'extend-page-transitions'       => array(
				'summary'  => __( 'Plays a short fade, slide or curtain effect when a visitor goes from one page of your site to another.', 'elementor-addon' ),
				'good_for' => __( 'Portfolio, brochure and agency sites. For shops, test the checkout and cart pages before keeping it on.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep this extension on and open Imagint Addons > Settings > Page transitions.', 'elementor-addon' ),
					__( 'Tick Turn on page transitions, then choose the effect, the cover color and the speed.', 'elementor-addon' ),
					__( 'Click a link on the live site (not in the editor) to see it. The first page you open shows no effect.', 'elementor-addon' ),
				),
				'tip'      => __( 'To skip one link, give it the CSS class no-transition. Links that open in a new tab, downloads and #anchors never use the effect.', 'elementor-addon' ),
			),
			'extend-preloader'              => array(
				'summary'  => __( 'A loading cover (spinner, dots, progress bar, pulse or percentage counter, with your logo) that shows while the first page of a visit loads, then fades, slides or opens like a curtain.', 'elementor-addon' ),
				'good_for' => __( 'Brand sites, portfolios and landing pages with big images or videos. Skip it on fast, text-heavy sites: a cover that is not needed only adds waiting.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep this extension on and open Imagint Addons > Settings > Page preloader.', 'elementor-addon' ),
					__( 'Tick Show a preloader, pick the animation and how it leaves, and add your logo and colors.', 'elementor-addon' ),
					__( 'Open the live site in a private window to see it. It shows once per visit, and never in the Elementor editor.', 'elementor-addon' ),
				),
				'tip'      => __( 'Keep Shortest time on screen low (about 600 milliseconds). The cover leaves as soon as the page has loaded and that time has passed, and never stays longer than the Longest time.', 'elementor-addon' ),
			),
			'extend-cookie-consent'         => array(
				'summary'  => __( 'A cookie notice for the whole site: Accept all, Reject all and a preferences dialog by category. It holds back the tracking scripts you choose until the visitor agrees.', 'elementor-addon' ),
				'good_for' => __( 'Any site with visitors from the EU, the UK or other places with cookie rules, or that runs Google Analytics, Meta Pixel or Google Ads.', 'elementor-addon' ),
				'steps'    => array(
					__( 'Keep this extension on and open Imagint Addons > Settings > Cookie consent.', 'elementor-addon' ),
					__( 'Tick Show the cookie notice, choose the layout and the categories your site really uses, and set your policy page.', 'elementor-addon' ),
					__( 'Paste each tracking snippet into its category box. They only run after the visitor agrees. Remove the same snippet from anywhere else (Site Kit, WPCode, the theme).', 'elementor-addon' ),
					__( 'Add the shortcode [imagint_cookie_settings] to the footer so visitors can change their mind. Then open the live site in a private window to try Accept, Reject and Customize.', 'elementor-addon' ),
				),
				'tip'      => __( 'For a YouTube or Google Maps embed, write the iframe with data-src instead of src and add data-imagint-consent="marketing": it shows an Allow button until the visitor agrees. After adding a new tracker, raise the Version so everyone is asked again.', 'elementor-addon' ),
			),
		);
	}
}
