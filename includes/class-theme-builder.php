<?php
/**
 * Theme Builder (free replacement for the Elementor Pro Theme Builder)
 *
 * Step 1: Header and Footer templates.
 *
 *  - A private "Templates" post type, designed with the normal (free) Elementor editor.
 *  - Display conditions (where each template is used) and a "most specific wins" rule
 *    when more than one template matches the same page.
 *  - Replaces the theme's header / footer:
 *      * classic themes: through the get_header / get_footer actions,
 *      * block themes:   through the render_block filter on the header / footer template parts.
 *
 * Later steps (single post, product archive, loop item) reuse the same post type,
 * type list (self::types()) and condition engine.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ELEMENTOR_ADDON_PATH . 'includes/theme-builder/trait-tb-conditions.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/theme-builder/trait-tb-render.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/theme-builder/trait-tb-popups.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/theme-builder/trait-tb-metabox.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/theme-builder/trait-tb-popup-form.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/theme-builder/trait-tb-admin-list.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/theme-builder/trait-tb-transfer.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/theme-builder/trait-tb-starters.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/theme-builder/trait-tb-debug.php';

class Imagint_Theme_Builder {
	use Imagint_TB_Conditions,
	    Imagint_TB_Render,
	    Imagint_TB_Popups,
	    Imagint_TB_Metabox,
	    Imagint_TB_Popup_Form,
	    Imagint_TB_Admin_List,
	    Imagint_TB_Transfer,
	    Imagint_TB_Starters,
	    Imagint_TB_Debug;

	const CPT             = 'imagint_template';
	const META_TYPE       = '_imagint_tb_type';
	const META_CONDITIONS = '_imagint_tb_conditions';
	const META_PRIORITY   = '_imagint_tb_priority';
	const META_STICKY     = '_imagint_tb_sticky';
	const META_SCROLL     = '_imagint_tb_scroll';
	const META_SCROLL_AT  = '_imagint_tb_scroll_at';
	const META_SCROLL_BG  = '_imagint_tb_scroll_bg';
	const META_SCROLL_SH  = '_imagint_tb_scroll_shadow';
	const META_PREVIEW_W  = '_imagint_tb_preview_w';
	const META_PREVIEW_PT = '_imagint_tb_preview_pt';
	const META_PREVIEW_ID = '_imagint_tb_preview_post';
	const META_POPUP      = '_imagint_tb_popup';
	const META_OPENS      = '_imagint_tb_popup_opens';
	const META_CLICKS     = '_imagint_tb_popup_clicks';
	const NONCE_ACTION    = 'imagint_tb_save';

	/** Template export file: format version (bump when the layout changes) and the largest file an import accepts. */
	const EXPORT_FORMAT    = 1;
	const IMPORT_MAX_BYTES = 10485760; // 10 MB.

	/** @var array type => matched template id (0 = none), filled once per request. */
	private static $matched = array();

	/** @var array type => true once the theme's part was replaced on this request. */
	private static $done = array();

	/** Option holding how many published templates exist per type (type => count). Tiny and autoloaded. */
	const OPT_TYPES = 'imagint_tb_types';

	/** Shortcode that shows a Section template: [imagint_section id="123"]. */
	const SECTION_SHORTCODE = 'imagint_section';

	/** @var array|null The saved type => count map, read once per request. */
	private static $types_present = null;

	public function init() {
		add_action( 'init', array( $this, 'register_cpt' ) );

		// Keep the "which template types exist" list up to date (see has_type()).
		add_action( 'transition_post_status', array( __CLASS__, 'types_on_status' ), 10, 3 );
		add_action( 'before_delete_post', array( __CLASS__, 'types_on_delete' ), 10, 1 );
		add_action( 'added_post_meta', array( __CLASS__, 'types_on_meta' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'types_on_meta' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'types_on_meta' ), 10, 3 );
		add_action( 'admin_menu', array( $this, 'register_menu' ), 20 );
		add_filter( 'parent_file', array( $this, 'menu_parent' ) );
		add_filter( 'submenu_file', array( $this, 'menu_submenu' ) );

		add_action( 'add_meta_boxes_' . self::CPT, array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::CPT, array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'in_admin_header', array( $this, 'screen_header' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_list_by_type' ) );
		add_action( 'wp_ajax_imagint_tb_search', array( $this, 'ajax_search' ) );

		// Let Elementor edit this post type.
		add_filter( 'elementor/utils/is_post_support', array( $this, 'elementor_support' ), 10, 3 );

		// The template itself (editor preview) and keeping it away from visitors / search engines.
		add_filter( 'template_include', array( $this, 'single_template' ), 98 );
		add_shortcode( 'imagint_search_form', array( __CLASS__, 'search_form_shortcode' ) );
		add_shortcode( self::SECTION_SHORTCODE, array( __CLASS__, 'section_shortcode' ) );
		add_filter( 'template_include', array( $this, 'canvas' ), 99 );
		add_action( 'template_redirect', array( $this, 'block_public_view' ) );
		add_filter( 'wp_robots', array( $this, 'noindex' ) );

		// Front end.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_popups' ), 21 );
		// Priority 5: the markup is in the page before Elementor's footer scripts run.
		add_action( 'wp_footer', array( $this, 'render_popups' ), 5 );
		add_action( 'wp_ajax_imagint_popup_stat', array( $this, 'ajax_popup_stat' ) );
		add_action( 'wp_ajax_nopriv_imagint_popup_stat', array( $this, 'ajax_popup_stat' ) );
		add_action( 'get_header', array( $this, 'replace_header' ), 5 );
		add_action( 'get_footer', array( $this, 'replace_footer' ), 5 );
		add_filter( 'render_block', array( $this, 'replace_block' ), 10, 2 );

		// Import / export / duplicate (admin) and the "which template is active" admin-bar badge (front end).
		$this->init_transfer();
		$this->init_starters();
		$this->init_debug();
	}

	/* ---------------------------------------------------------------
	 * Types
	 * ------------------------------------------------------------- */

	/**
	 * Template types. Header and footer replace the theme's parts (they use
	 * "Display on" conditions). A loop item is the design of ONE post card: it
	 * has no conditions and is chosen in the Loop Grid / Loop Carousel widget.
	 * A single post template replaces the page body of the posts it is shown on.
	 * A product archive template replaces the page body of the WooCommerce shop
	 * page and the product category / tag / attribute pages; a product category
	 * template does the same for product category pages only and wins over it there.
	 * Author and date archive templates replace the page body of those archives (hidden from the lists while the site has none).
	 *
	 * @return array slug => label
	 */
	public static function types() {
		$types = array(
				'header'    => __( 'Header', 'elementor-addon' ),
				'footer'    => __( 'Footer', 'elementor-addon' ),
				'loop-item' => __( 'Loop Item', 'elementor-addon' ),
				'section'   => __( 'Section', 'elementor-addon' ),
				'single'    => __( 'Single Post', 'elementor-addon' ),
				'single-product' => __( 'Single Product (WooCommerce)', 'elementor-addon' ),
				'product-archive' => __( 'Product Archive / Shop (WooCommerce)', 'elementor-addon' ),
				'product-category' => __( 'Product Category (WooCommerce)', 'elementor-addon' ),
				'author-archive' => __( 'Author Archive', 'elementor-addon' ),
				'date-archive' => __( 'Date Archive', 'elementor-addon' ),
				'cart'      => __( 'Cart Page (WooCommerce)', 'elementor-addon' ),
				'checkout'  => __( 'Checkout Page (WooCommerce)', 'elementor-addon' ),
				'my-account' => __( 'My Account Page (WooCommerce)', 'elementor-addon' ),
				'order-received' => __( 'Thank You Page (WooCommerce)', 'elementor-addon' ),
				'search'    => __( 'Search Results', 'elementor-addon' ),
				'not-found' => __( '404 Page', 'elementor-addon' ),
				'popup'     => __( 'Popup', 'elementor-addon' ),
		);

		// Author and Date Archive are rarely used, so they only show in the admin lists and the type
		// select while a template of that type still exists (nothing is orphaned). The front end is
		// untouched: such a template keeps working.
		if ( is_admin() ) {
			$in_use = self::retired_types_in_use();
			foreach ( array( 'author-archive', 'date-archive' ) as $retired ) {
				if ( empty( $in_use[ $retired ] ) ) {
					unset( $types[ $retired ] );
				}
			}
		}

		return apply_filters( 'imagint_theme_builder_types', $types );
	}

	/** @var array|null Cache for retired_types_in_use(). */
	private static $retired_in_use = null;

	/**
	 * Which of the rarely used types (author-archive, date-archive) still have a template, of any
	 * status except the trash. One small query per admin request.
	 *
	 * @return array type => true
	 */
	public static function retired_types_in_use() {
		if ( null !== self::$retired_in_use ) {
			return self::$retired_in_use;
		}
		global $wpdb;
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND m.meta_value IN ('author-archive','date-archive') AND p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names only.
				self::META_TYPE,
				self::CPT
			)
		);
		self::$retired_in_use = is_array( $rows ) ? array_fill_keys( $rows, true ) : array();
		return self::$retired_in_use;
	}

	/**
	 * One plain sentence per template type, shown under the type select.
	 *
	 * @return array slug => text
	 */
	public static function type_hints() {
		return array(
			'header'    => __( 'The top of your website (usually the logo and menu). It replaces the theme\'s header on the pages you choose.', 'elementor-addon' ),
			'footer'    => __( 'The bottom of your website (links, contact details, copyright). It replaces the theme\'s footer on the pages you choose.', 'elementor-addon' ),
			'loop-item' => __( 'The design of ONE card in a list, for example one blog post in a list of posts. Loop Grid and Loop Carousel repeat it for every item.', 'elementor-addon' ),
			'section'   => __( 'A reusable block you design once (for example a call-to-action, a contact strip or a team row) and show wherever you like. Add it to any page with the Section Template widget or the [imagint_section] shortcode. Change it here and it changes everywhere.', 'elementor-addon' ),
			'single'    => __( 'The layout of the full page of a post, for example every blog post, built with the Post Title, Post Content and other Post widgets.', 'elementor-addon' ),
			'single-product' => __( 'The layout of a WooCommerce product page. It replaces the page body of the products you choose under "Where to show it" (all products, one category, or specific products). Needs WooCommerce.', 'elementor-addon' ),
			'product-archive' => __( 'The layout of your WooCommerce Shop page and of the product category, tag and attribute pages. It replaces the page body. Add a Loop Grid, set its Source to \"Current query\" and pick a product Loop Item: it lists the products of the page being shown, with the normal page numbers. Use Post Title / Post Excerpt set to \"Archive heading\" for the shop or category name and description. Under \"Where to show it\" choose the whole shop, one category or specific categories. Needs WooCommerce.', 'elementor-addon' ),
			'product-category' => __( 'The layout of a WooCommerce product category page (for example "Shoes"). It replaces the page body and wins over the Product Archive / Shop template on the category pages you choose under "Where to show it" (all product categories or specific ones). Category pages it does not cover keep using the Product Archive / Shop template. Add a Loop Grid, set its Source to "Current query" and pick a product Loop Item. Needs WooCommerce.', 'elementor-addon' ),
			'author-archive' => __( 'The page that lists the posts of one author. It is used automatically on every author page. Use Post Title set to "Archive heading" for the author\'s name, Post Excerpt set to "Archive description" for their biography, and a Loop Grid with Source "Current query".', 'elementor-addon' ),
			'date-archive' => __( 'The page that lists the posts of one year, month or day. It is used automatically on every date page. Use Post Title set to "Archive heading" for the date (for example "December 2026") and a Loop Grid with Source "Current query".', 'elementor-addon' ),
			'cart'      => __( 'The layout of your WooCommerce Cart page. It is used automatically on the Cart page. Add the WooCommerce Page widget where the cart should appear: it prints the real cart, so adding, removing and coupons work exactly as before. Without that widget the template is ignored and your normal Cart page is shown. Needs WooCommerce.', 'elementor-addon' ),
			'checkout'  => __( 'The layout of your WooCommerce Checkout page. It is used automatically on the Checkout page. Add the WooCommerce Page widget where the checkout form should appear: it prints the real checkout, so fields, shipping, payment methods and placing the order work exactly as before. Without that widget the template is ignored and your normal Checkout page is shown. Needs WooCommerce.', 'elementor-addon' ),
			'my-account' => __( 'The layout of your WooCommerce My Account page (orders, addresses, details, login). It is used automatically on every My Account page. Add the WooCommerce Page widget where the account area should appear: it prints the real account pages, so login and every tab work exactly as before. Without that widget the template is ignored and your normal My Account page is shown. Needs WooCommerce.', 'elementor-addon' ),
			'order-received' => __( 'The page customers see right after they place an order (\"Thank you, your order has been received\"). It is used automatically after checkout. Add the WooCommerce Page widget where the order details should appear: it prints the real order summary. Without that widget the template is ignored and your normal Thank You page is shown. Needs WooCommerce.', 'elementor-addon' ),
			'search'    => __( 'The page visitors see after they use your search box. It is used automatically on every search.', 'elementor-addon' ),
			'not-found' => __( 'The page visitors see when they open a link that does not exist (an "error 404"). It is used automatically.', 'elementor-addon' ),
			'popup'     => __( 'A box that appears over the page (a pop-up, a banner or a slide-in), for example an offer or a newsletter sign-up. You choose what opens it and on which pages.', 'elementor-addon' ),
		);
	}

	/**
	 * How many published templates exist for each type, from one small saved
	 * option. The front end uses it to skip the template lookup for every type
	 * the site does not use (most sites have no popups, search or 404 template),
	 * so those pages run no extra database query for them.
	 *
	 * Rebuilt with one query when the option is missing, and dropped whenever a
	 * template is published, unpublished, deleted or changes type.
	 * To turn this shortcut off: add_filter( 'imagint_tb_use_type_index', '__return_false' );
	 *
	 * @return array type => count
	 */
	public static function types_present() {
		if ( null !== self::$types_present ) {
			return self::$types_present;
		}

		$saved = get_option( self::OPT_TYPES, null );
		if ( is_array( $saved ) ) {
			self::$types_present = $saved;
			return $saved;
		}

		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.meta_value AS tpl_type, COUNT(*) AS n FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND p.post_type = %s AND p.post_status = 'publish' GROUP BY m.meta_value", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names only.
				self::META_TYPE,
				self::CPT
			)
		);

		$out = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$out[ (string) $row->tpl_type ] = (int) $row->n;
			}
		} else {
			// The query failed: do not save anything, and treat every type as present for this request.
			self::$types_present = null;
			return array();
		}

		update_option( self::OPT_TYPES, $out, true );
		self::$types_present = $out;
		return $out;
	}

	/** True when at least one published template of this type exists (or the shortcut is turned off). */
	public static function has_type( $type ) {
		if ( ! apply_filters( 'imagint_tb_use_type_index', true ) ) {
			return true;
		}
		$present = self::types_present();
		if ( ! $present && false === get_option( self::OPT_TYPES, false ) ) {
			return true; // The index could not be built: look the template up the normal way.
		}
		return ! empty( $present[ $type ] );
	}

	/** Forget the saved list; it is rebuilt on the next request that needs it. */
	public static function reset_types() {
		delete_option( self::OPT_TYPES );
		self::$types_present = null;
	}

	/** A template was published, unpublished, trashed or restored. */
	public static function types_on_status( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status && $post && self::CPT === $post->post_type && ( 'publish' === $new_status || 'publish' === $old_status ) ) {
			self::reset_types();
		}
	}

	/** A template is about to be deleted for good. */
	public static function types_on_delete( $post_id ) {
		if ( self::CPT === get_post_type( $post_id ) ) {
			self::reset_types();
		}
	}

	/** A template's type was set, changed or removed. */
	public static function types_on_meta( $meta_id, $post_id, $meta_key ) {
		if ( self::META_TYPE === $meta_key ) {
			self::reset_types();
		}
	}

	/**
	 * Published loop item templates (built with Elementor), for the Item Template
	 * select of the Loop Grid / Loop Carousel widgets.
	 *
	 * @return array id => title
	 */
	public static function get_loop_items() {
		$out   = array();
		$posts = get_posts(
			array(
				'post_type'           => self::CPT,
				'post_status'         => 'publish',
				'posts_per_page'      => 200,
				'orderby'             => 'title',
				'order'               => 'ASC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'meta_key'            => self::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'          => 'loop-item', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		foreach ( $posts as $post ) {
			$out[ (int) $post->ID ] = $post->post_title ? $post->post_title : __( '(no title)', 'elementor-addon' );
		}
		return $out;
	}

	/**
	 * Published popups built with Elementor, for the "Popup" dynamic tag.
	 *
	 * @return array id => title
	 */
	public static function get_popups() {
		$out   = array();
		$posts = get_posts(
			array(
				'post_type'           => self::CPT,
				'post_status'         => 'publish',
				'posts_per_page'      => 200,
				'orderby'             => 'title',
				'order'               => 'ASC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'meta_key'            => self::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'          => 'popup', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		foreach ( $posts as $post ) {
			$out[ (int) $post->ID ] = $post->post_title ? $post->post_title : __( '(no title)', 'elementor-addon' );
		}
		return $out;
	}

	/**
	 * Published Section templates (reusable blocks), for the Section Template widget.
	 *
	 * @return array id => title
	 */
	public static function get_sections() {
		$out   = array();
		$posts = get_posts(
			array(
				'post_type'           => self::CPT,
				'post_status'         => 'publish',
				'posts_per_page'      => 200,
				'orderby'             => 'title',
				'order'               => 'ASC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'meta_key'            => self::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'          => 'section', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		foreach ( $posts as $post ) {
			$out[ (int) $post->ID ] = $post->post_title ? $post->post_title : __( '(no title)', 'elementor-addon' );
		}
		return $out;
	}

	/** True when $id is a published Section template made in Templates. */
	public static function is_section( $id ) {
		$id = (int) $id;
		return $id > 0
			&& self::CPT === get_post_type( $id )
			&& 'publish' === get_post_status( $id )
			&& 'section' === get_post_meta( $id, self::META_TYPE, true );
	}

	/**
	 * The HTML of one Section template, used by the Section Template widget and the
	 * [imagint_section] shortcode. Only published Section templates are shown (the
	 * shortcode can never print any other post), and a section that contains itself
	 * is shown once instead of looping forever.
	 *
	 * @param int $id Section template ID.
	 * @return string Empty when the section is missing, unpublished or empty.
	 */
	public static function render_section( $id ) {
		static $stack = array();

		$id = absint( $id );
		if ( ! $id || ! class_exists( '\\Elementor\\Plugin' ) || ! self::is_section( $id ) || in_array( $id, $stack, true ) ) {
			return '';
		}
		if ( is_singular( self::CPT ) && get_queried_object_id() === $id ) {
			return '';
		}

		$stack[] = $id;
		$html    = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, true );
		array_pop( $stack );

		if ( '' === trim( (string) $html ) ) {
			return '';
		}

		return '<div class="imagint-section" data-imagint-template="' . (int) $id . '">' . $html . '</div>'; // Elementor output, already escaped by the widgets.
	}

	/** [imagint_section id="123"] shows the Section template with that ID. */
	public static function section_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, self::SECTION_SHORTCODE );
		return self::render_section( $atts['id'] );
	}

	/** True when $id is a published loop item template made in Templates. */
	public static function is_loop_item( $id ) {
		$id = (int) $id;
		return $id > 0
			&& self::CPT === get_post_type( $id )
			&& 'publish' === get_post_status( $id )
			&& 'loop-item' === get_post_meta( $id, self::META_TYPE, true );
	}

	/* ---------------------------------------------------------------
	 * Post type + admin menu
	 * ------------------------------------------------------------- */

	public function register_cpt() {
		$cap = 'manage_options';

		register_post_type(
			self::CPT,
			array(
				'labels'              => array(
					'name'               => __( 'Templates', 'elementor-addon' ),
					'singular_name'      => __( 'Template', 'elementor-addon' ),
					'add_new'            => __( 'Add New', 'elementor-addon' ),
					'add_new_item'       => __( 'Add New Template', 'elementor-addon' ),
					'edit_item'          => __( 'Edit Template', 'elementor-addon' ),
					'new_item'           => __( 'New Template', 'elementor-addon' ),
					'view_item'          => __( 'View Template', 'elementor-addon' ),
					'search_items'       => __( 'Search Templates', 'elementor-addon' ),
					'not_found'          => __( 'No templates yet. Click "Add New" to build a header, footer or loop item.', 'elementor-addon' ),
					'not_found_in_trash' => __( 'No templates found in Trash.', 'elementor-addon' ),
					'all_items'          => __( 'Templates', 'elementor-addon' ),
				),
				'public'              => false,
				'publicly_queryable'  => true,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false, // Added under "Imagint Addons" by register_menu().
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => true,
				'map_meta_cap'        => true,
				'capabilities'        => array(
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'edit_private_posts'     => $cap,
					'edit_published_posts'   => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_posts'           => $cap,
					'delete_private_posts'   => $cap,
					'delete_published_posts' => $cap,
					'delete_others_posts'    => $cap,
					'create_posts'           => $cap,
				),
				'supports'            => array( 'title', 'elementor' ),
			)
		);
	}

	public function register_menu() {
		if ( ! class_exists( 'Admin_Menu' ) ) {
			return;
		}

		add_submenu_page(
			Admin_Menu::MENU_SLUG,
			__( 'Templates', 'elementor-addon' ),
			__( 'Templates', 'elementor-addon' ),
			'manage_options',
			'edit.php?post_type=' . self::CPT
		);
	}

	private function is_template_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::CPT === $screen->post_type;
	}

	public function menu_parent( $parent ) {
		if ( class_exists( 'Admin_Menu' ) && $this->is_template_screen() ) {
			return Admin_Menu::MENU_SLUG;
		}
		return $parent;
	}

	public function menu_submenu( $submenu ) {
		if ( $this->is_template_screen() ) {
			return 'edit.php?post_type=' . self::CPT;
		}
		return $submenu;
	}

	public function elementor_support( $is_supported, $post_id, $post_type ) {
		return self::CPT === $post_type ? true : $is_supported;
	}

	/* ---------------------------------------------------------------
	 * The template post itself (editor preview), hidden from visitors
	 * ------------------------------------------------------------- */

	/**
	 * A Single Post, Single Product, Product Archive, Product Category, Author Archive,
	 * Date Archive, Search Results or 404 template replaces the theme's own template
	 * for the page it matches.
	 */
	public function single_template( $template ) {
		if ( '' === self::page_type() ) {
			return $template;
		}
		$file = ELEMENTOR_ADDON_PATH . 'includes/templates/theme-builder-single.php';
		return file_exists( $file ) ? $file : $template;
	}

	/**
	 * Which body template type applies to this request and has a published match.
	 *
	 * @return string 'single', 'single-product', 'product-archive', 'product-category', 'cart', 'checkout', 'my-account', 'order-received', 'author-archive', 'date-archive', 'search', 'not-found' or '' (keep the theme's template).
	 */
	public static function page_type() {
		if ( ! self::context_ok() ) {
			return '';
		}
		// Checked first: a Shop page that is also the front page counts as a page for WordPress, but it is an archive.
		if ( self::product_archive_context_ok() ) {
			// A Product Category template wins on category pages; every other shop page (and a category without one) uses the Product Archive template.
			if ( self::product_category_context_ok() && self::get_active_id( 'product-category' ) ) {
				return 'product-category';
			}
			return self::get_active_id( 'product-archive' ) ? 'product-archive' : '';
		}
		// The WooCommerce pages (Cart, Checkout, Thank you, My account) are normal pages for WordPress, so they are
		// checked before the Single Post template. Without a usable template of their own nothing changes: the page
		// falls through to whatever it used before.
		$woo_page = self::woo_page_type();
		if ( '' !== $woo_page ) {
			return $woo_page;
		}
		if ( self::single_context_ok() ) {
			// A Single Product template wins on product pages; otherwise the Single Post template is used.
			if ( self::product_context_ok() && self::get_active_id( 'single-product' ) ) {
				return 'single-product';
			}
			return self::get_active_id( 'single' ) ? 'single' : '';
		}
		if ( is_404() ) {
			return self::get_active_id( 'not-found' ) ? 'not-found' : '';
		}
		// A search wins over an author or date filter added to it (?s=word&author=2).
		if ( is_search() ) {
			return self::get_active_id( 'search' ) ? 'search' : '';
		}
		if ( self::author_archive_context_ok() ) {
			return self::get_active_id( 'author-archive' ) ? 'author-archive' : '';
		}
		if ( self::date_archive_context_ok() ) {
			return self::get_active_id( 'date-archive' ) ? 'date-archive' : '';
		}
		return '';
	}

	/** Search form for the Search Results / 404 templates: [imagint_search_form placeholder="Search…" button="Search"]. */
	public static function search_form_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'placeholder' => __( 'Search…', 'elementor-addon' ),
				'button'      => __( 'Search', 'elementor-addon' ),
			),
			$atts,
			'imagint_search_form'
		);

		static $n = 0;
		++$n;
		$id = 'imagint-sf-' . $n;

		return '<form role="search" method="get" class="imagint-search-form" action="' . esc_url( home_url( '/' ) ) . '">'
			. '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html( $atts['placeholder'] ) . '</label>'
			. '<input type="search" id="' . esc_attr( $id ) . '" class="imagint-search-form__input" name="s" value="' . esc_attr( get_search_query( false ) ) . '" placeholder="' . esc_attr( $atts['placeholder'] ) . '">'
			. '<button type="submit" class="imagint-search-form__btn">' . esc_html( $atts['button'] ) . '</button>'
			. '</form>';
	}

	public function canvas( $template ) {
		if ( is_singular( self::CPT ) ) {
			$file = ELEMENTOR_ADDON_PATH . 'includes/templates/theme-builder-canvas.php';
			if ( file_exists( $file ) ) {
				return $file;
			}
		}
		return $template;
	}

	public function block_public_view() {
		if ( is_singular( self::CPT ) && ! current_user_can( 'manage_options' ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
	}

	public function noindex( $robots ) {
		if ( is_singular( self::CPT ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
}
