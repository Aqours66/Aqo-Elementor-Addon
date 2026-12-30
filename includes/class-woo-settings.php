<?php
/**
 * WooCommerce tab
 *
 * Imagint Addons > WooCommerce, with two parts:
 *
 *  1. Page templates: for every WooCommerce page (Cart, Checkout, Thank You, My Account, Shop,
 *     Product Category, Single Product) choose which template replaces the WooCommerce page,
 *     or keep the WooCommerce one. The templates themselves are still built in Templates
 *     (Theme Builder); this screen only chooses between them.
 *  2. Features: one switch for every shop feature of the plugin (Wishlist, Compare, Quick View,
 *     Variation Swatches, Frequently Bought Together, Back In Stock, Recently Viewed) and its
 *     main options, in one place.
 *
 * Storage:
 *  - the chosen templates: option imagint_woo_templates, type => template ID or -1 ("keep the
 *    WooCommerce page"). A type that is not in the list is "Automatic" (the old behaviour: the
 *    template that matches its conditions is used).
 *  - everything else: the normal settings option (Admin_Menu::OPTION_SETTINGS), so the Settings
 *    export / import and the uninstall clean-up already cover it.
 *
 * Nothing changes on a site that never opens this screen.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Woo_Settings {

	/** Option holding the chosen templates (type => template ID, or -1 for the WooCommerce page). */
	const OPT_TEMPLATES = 'imagint_woo_templates';

	/** Nonce action of the form. */
	const NONCE = 'imagint_woo_save';

	/* ------------------------------------------------------------
	 * Registration
	 * ---------------------------------------------------------- */

	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 19 );
		add_action( 'admin_post_imagint_woo_save', array( __CLASS__, 'handle_save' ) );
		add_filter( 'parent_file', array( __CLASS__, 'menu_parent' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'menu_current' ) );
		add_action( 'admin_post_imagint_woo_starter', array( __CLASS__, 'handle_starter' ) );
	}

	/** The screen only makes sense with WooCommerce. */
	public static function is_available() {
		return class_exists( 'WooCommerce' );
	}

	/** Page slug (it must contain the main menu slug so the plugin stylesheet loads). */
	public static function slug() {
		return ( class_exists( 'Admin_Menu' ) ? Admin_Menu::MENU_SLUG : 'elementor-addon' ) . '-woocommerce';
	}

	public static function page_url( array $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::slug() ) );
	}

	/**
	 * Tabs of the WooCommerce screen: key => array( label, saved with the main Save button ).
	 *
	 * @return array
	 */
	public static function tabs() {
		return array(
			'templates'     => array( __( 'Page templates', 'elementor-addon' ), true ),
			'features'      => array( __( 'Shop features', 'elementor-addon' ), true ),
			'options'       => array( __( 'Options', 'elementor-addon' ), true ),
			'cart-rules'    => array( __( 'Cart rules', 'elementor-addon' ), false ),
			'account'       => array( __( 'My Account menu', 'elementor-addon' ), false ),
			'back-in-stock' => array( __( 'Back In Stock', 'elementor-addon' ), false ),
			'gift'          => array( __( 'Gift options', 'elementor-addon' ), false ),
			'sales-tools'   => array( __( 'Sales tools', 'elementor-addon' ), false ),
			'abandoned-carts' => array( __( 'Abandoned carts', 'elementor-addon' ), false ),
			'gift-cards'    => array( __( 'Gift cards', 'elementor-addon' ), false ),
			'size-charts'   => array( __( 'Size charts', 'elementor-addon' ), false ),
			'quotes'        => array( __( 'Quotes', 'elementor-addon' ), false ),
		);
	}

	/** The top row: a few groups, each showing only its own tabs. */
	public static function tab_groups() {
		return array(
			'shop'      => array( __( 'Shop', 'elementor-addon' ), array( 'templates', 'features', 'options', 'size-charts' ) ),
			'offers'    => array( __( 'Offers & gifts', 'elementor-addon' ), array( 'cart-rules', 'gift', 'gift-cards' ) ),
			'sales'     => array( __( 'Sales', 'elementor-addon' ), array( 'sales-tools', 'abandoned-carts', 'quotes' ) ),
			'customers' => array( __( 'Customers', 'elementor-addon' ), array( 'account', 'back-in-stock' ) ),
		);
	}

	/** Tabs that stand in for a post list: tab => post type. Their own menu items are hidden. */
	public static function post_tabs() {
		return array(
			'size-charts' => 'imagint_sizechart',
			'quotes'      => 'imagint_quote', // Imagint_Quote::POST_TYPE, which is only loaded with WooCommerce.
		);
	}

	/** Keeps Imagint Addons open in the sidebar on the size chart and quote screens. */
	public static function menu_parent( $parent ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->post_type, self::post_tabs(), true ) ? Admin_Menu::MENU_SLUG : $parent;
	}

	/** Highlights WooCommerce under Imagint Addons on those screens. */
	public static function menu_current( $file ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->post_type, self::post_tabs(), true ) ? self::slug() : $file;
	}

	/** The tab asked for in the URL (?tab=) or the submitted form; "templates" when unknown. */
	public static function current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification -- only picks which tab is shown or returned to.
		$raw = isset( $_REQUEST['tab'] ) ? sanitize_key( wp_unslash( $_REQUEST['tab'] ) ) : '';
		return array_key_exists( $raw, self::tabs() ) ? $raw : 'templates';
	}

	public static function register_menu() {
		// Always listed, even without WooCommerce, so the item never silently disappears.
		// The page itself explains that WooCommerce is not active (see render_page()).
		if ( ! class_exists( 'Admin_Menu' ) ) {
			return;
		}

		add_submenu_page(
			Admin_Menu::MENU_SLUG,
			__( 'WooCommerce', 'elementor-addon' ),
			__( 'WooCommerce', 'elementor-addon' ),
			'manage_options',
			self::slug(),
			array( __CLASS__, 'render_page' )
		);
	}

	/* ------------------------------------------------------------
	 * Features
	 * ---------------------------------------------------------- */

	/**
	 * The shop features that can be switched on or off.
	 *
	 * 'widgets' are the widget slugs that go away with the feature. 'switch' is how the state is
	 * stored: 'off' (a name in the "woo_off" list, so a new feature is on until someone turns it
	 * off) or 'sw' (Variation Swatches keeps its own "sw_enabled" setting, off by default).
	 *
	 * @return array slug => array( title, text, icon, widgets, switch )
	 */
	public static function features() {
		return array(
			'wishlist'        => array(
				'title'   => __( 'Wishlist', 'elementor-addon' ),
				'text'    => __( 'Heart buttons and a counter, and a list that is kept for each visitor. Switching it off removes the Wishlist Button, Wishlist Counter and Wishlist Share widgets.', 'elementor-addon' ),
				'where'   => __( 'Heart button on products, and your wishlist page.', 'elementor-addon' ),
				'icon'    => 'dashicons-heart',
				'widgets' => array( 'wishlist-button-widget', 'wishlist-counter-widget', 'wishlist-share-widget' ),
				'switch'  => 'off',
			),
			'compare'         => array(
				'title'   => __( 'Compare products', 'elementor-addon' ),
				'text'    => __( 'A compare button, a floating compare bar and a side-by-side table. Switching it off removes the Compare Button, Compare Bar and Compare Table widgets.', 'elementor-addon' ),
				'where'   => __( 'Compare button on products, and a bar at the bottom of the screen.', 'elementor-addon' ),
				'icon'    => 'dashicons-columns',
				'widgets' => array( 'compare-button-widget', 'compare-bar-widget', 'compare-table-widget' ),
				'switch'  => 'off',
			),
			'quick-view'      => array(
				'title'   => __( 'Quick View', 'elementor-addon' ),
				'text'    => __( 'Open a product in a popup from the shop grid. Switching it off removes the Quick View widget.', 'elementor-addon' ),
				'where'   => __( 'A button on product cards in the shop.', 'elementor-addon' ),
				'icon'    => 'dashicons-visibility',
				'widgets' => array( 'quick-view-widget' ),
				'switch'  => 'off',
			),
			'bought-together' => array(
				'title'   => __( 'Frequently Bought Together', 'elementor-addon' ),
				'text'    => __( 'Tick-box offers with a combined price and one "Add all to cart" button. The Cart Cross-sells widget belongs here too. Switching it off removes both widgets.', 'elementor-addon' ),
				'where'   => __( 'On the product page and cart, where you place the widget.', 'elementor-addon' ),
				'icon'    => 'dashicons-products',
				'widgets' => array( 'frequently-bought-widget', 'cross-sells-widget' ),
				'switch'  => 'off',
			),
			'back-in-stock'   => array(
				'title'   => __( 'Back In Stock', 'elementor-addon' ),
				'text'    => __( 'The "Notify me when it is back" form of the Product Stock widget. Switching it off hides the form and stops new sign-ups. People who already signed up are still emailed when their product is back.', 'elementor-addon' ),
				'where'   => __( 'On sold-out product pages.', 'elementor-addon' ),
				'icon'    => 'dashicons-email',
				'widgets' => array(),
				'switch'  => 'off',
			),
			'recent'          => array(
				'title'   => __( 'Recently viewed products', 'elementor-addon' ),
				'text'    => __( 'Remembers the products a visitor opened, in a cookie, for the Recently Viewed Products widget and the "Recently viewed" source of Loop Grid and Loop Carousel. Switching it off stops the cookie and removes the widget.', 'elementor-addon' ),
				'where'   => __( 'Wherever you place the widget, often under a product.', 'elementor-addon' ),
				'icon'    => 'dashicons-clock',
				'widgets' => array( 'recently-viewed-widget' ),
				'switch'  => 'off',
			),
			'size-chart'      => array(
				'title'   => __( 'Size charts', 'elementor-addon' ),
				'text'    => __( 'Write a chart under Imagint Addons > WooCommerce > Size charts and give it to categories or products. A "Size chart" button then shows above the product options.', 'elementor-addon' ),
				'where'   => __( 'A “Size chart” button on the product page.', 'elementor-addon' ),
				'icon'    => 'dashicons-editor-table',
				'widgets' => array(),
				'switch'  => 'off',
			),
			'swatches'        => array(
				'title'   => __( 'Variation swatches', 'elementor-addon' ),
				'text'    => __( 'Turns the dropdowns of variable products (Colour, Size ...) into colour dots, pictures and text buttons. It works on the product page, in the Add to Cart widget and in the Quick View popup. Set a colour or a picture on each attribute term under Products > Attributes > Configure terms.', 'elementor-addon' ),
				'where'   => __( 'On variable products, in place of the dropdowns.', 'elementor-addon' ),
				'icon'    => 'dashicons-art',
				'widgets' => array(),
				'switch'  => 'sw',
			),
		);
	}

	/** The saved settings (see Admin_Menu::get_settings()). */
	private static function settings() {
		return class_exists( 'Admin_Menu' ) ? Admin_Menu::get_settings() : array();
	}

	/** One saved setting, or the fallback when it is not there. */
	public static function value( $key, $fallback ) {
		$s = self::settings();
		return isset( $s[ $key ] ) && '' !== $s[ $key ] ? $s[ $key ] : $fallback;
	}

	/** A whole number from the settings, kept between $min and $max. */
	public static function number( $key, $fallback, $min, $max ) {
		$v = self::value( $key, $fallback );
		return max( $min, min( $max, (int) $v ) );
	}

	/** Names of the features that were switched off (only known ones). */
	public static function off_list() {
		return array_values( array_intersect( array_keys( self::features() ), self::saved_off_names() ) );
	}

	/**
	 * Is a feature switched on? An unknown name counts as on, so a typo never switches something off.
	 *
	 * @param string $feature Key of features().
	 * @return bool
	 */
	public static function is_enabled( $feature ) {
		// Runs on plugins_loaded, so it must not call features(): its labels are translated.
		if ( 'swatches' === $feature ) {
			return 'yes' === self::value( 'sw_enabled', '' );
		}
		return ! in_array( $feature, self::saved_off_names(), true );
	}

	/** Feature names saved as switched off, not yet checked against features(). */
	private static function saved_off_names() {
		$raw = self::value( 'woo_off', '' );
		return is_string( $raw ) ? array_filter( array_map( 'sanitize_key', explode( ',', $raw ) ) ) : array();
	}

	/** The feature a widget belongs to ('' when it belongs to none). */
	public static function feature_of_widget( $slug ) {
		foreach ( self::features() as $key => $feature ) {
			if ( in_array( $slug, $feature['widgets'], true ) ) {
				return $key;
			}
		}
		return '';
	}

	/** True when a widget is hidden because its feature is switched off here. */
	public static function widget_blocked( $slug ) {
		$feature = self::feature_of_widget( $slug );
		return '' !== $feature && ! self::is_enabled( $feature );
	}

	/* ------------------------------------------------------------
	 * Page templates
	 * ---------------------------------------------------------- */

	/**
	 * The WooCommerce pages that can use a template, in the order they are shown.
	 *
	 * @return array type => array( title, text, woo ) ; "woo" is true for the four pages that hold the real WooCommerce process.
	 */
	public static function page_types() {
		return array(
			'cart'            => array(
				'title' => __( 'Cart page', 'elementor-addon' ),
				'text'  => __( 'Where shoppers review their basket.', 'elementor-addon' ),
				'woo'   => true,
			),
			'checkout'        => array(
				'title' => __( 'Checkout page', 'elementor-addon' ),
				'text'  => __( 'Billing, shipping and payment.', 'elementor-addon' ),
				'woo'   => true,
			),
			'order-received'  => array(
				'title' => __( 'Thank You page', 'elementor-addon' ),
				'text'  => __( 'Shown right after an order is placed.', 'elementor-addon' ),
				'woo'   => true,
			),
			'my-account'      => array(
				'title' => __( 'My Account page', 'elementor-addon' ),
				'text'  => __( 'Orders, addresses, account details and login.', 'elementor-addon' ),
				'woo'   => true,
			),
			'product-archive' => array(
				'title' => __( 'Shop page', 'elementor-addon' ),
				'text'  => __( 'The shop and the product tag and attribute pages.', 'elementor-addon' ),
				'woo'   => false,
			),
			'product-category' => array(
				'title' => __( 'Product category pages', 'elementor-addon' ),
				'text'  => __( 'Category pages without a template of their own use the Shop page template.', 'elementor-addon' ),
				'woo'   => false,
			),
			'single-product'  => array(
				'title' => __( 'Single product page', 'elementor-addon' ),
				'text'  => __( 'The page of one product.', 'elementor-addon' ),
				'woo'   => false,
			),
		);
	}

	/** The page types that can be chosen here. */
	public static function pinnable_types() {
		return array_keys( self::page_types() );
	}

	/**
	 * The chosen templates.
	 *
	 * @return array type => template ID (above 0) or -1. A type that is missing is "Automatic".
	 */
	public static function pins() {
		$raw = get_option( self::OPT_TEMPLATES, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( self::pinnable_types() as $type ) {
			if ( isset( $raw[ $type ] ) && is_numeric( $raw[ $type ] ) ) {
				$id = (int) $raw[ $type ];
				if ( -1 === $id || $id > 0 ) {
					$out[ $type ] = $id;
				}
			}
		}
		return $out;
	}

	/**
	 * What was chosen for one page type.
	 *
	 * @param string $type Page type.
	 * @return int 0 = Automatic, -1 = keep the WooCommerce page, above 0 = that template.
	 */
	public static function pinned( $type ) {
		$pins = self::pins();
		return isset( $pins[ $type ] ) ? $pins[ $type ] : 0;
	}

	/** The page types that have a link to view them (the others depend on an order or a product). */
	private static function view_url( $type ) {
		if ( ! function_exists( 'wc_get_page_permalink' ) ) {
			return '';
		}
		$pages = array(
			'cart'            => 'cart',
			'checkout'        => 'checkout',
			'my-account'      => 'myaccount',
			'product-archive' => 'shop',
		);
		return isset( $pages[ $type ] ) ? (string) wc_get_page_permalink( $pages[ $type ] ) : '';
	}

	/**
	 * Everything the template table needs, one entry per page type.
	 *
	 * @return array type => array( title, text, woo, pin, templates, drafts, current, state, view )
	 *   templates: list of array( id, title, problem ) ; problem is '' (usable), 'builder' or 'widget'.
	 *   current:   the template that is used now (0 when the WooCommerce page is used).
	 *   state:     'pinned', 'pinned-bad', 'off', 'auto' or 'none'.
	 */
	public static function rows() {
		$rows = array();
		$pins = self::pins();

		foreach ( self::page_types() as $type => $info ) {
			$templates = array();
			$drafts    = 0;

			if ( class_exists( 'Imagint_Theme_Builder' ) ) {
				$posts = get_posts(
					array(
						'post_type'      => Imagint_Theme_Builder::CPT,
						'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
						'posts_per_page' => 100,
						'orderby'        => 'ID',
						'order'          => 'DESC',
						'no_found_rows'  => true,
						'meta_key'       => Imagint_Theme_Builder::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'meta_value'     => $type, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					)
				);
				foreach ( $posts as $post ) {
					if ( 'publish' !== $post->post_status ) {
						++$drafts;
						continue;
					}
					$title       = get_the_title( $post );
					$templates[] = array(
						'id'      => (int) $post->ID,
						'title'   => '' !== $title ? $title : sprintf( /* translators: %d: template ID */ __( 'Template #%d', 'elementor-addon' ), (int) $post->ID ),
						'problem' => Imagint_Theme_Builder::template_problem( $post->ID, $type ),
						'prio'    => (int) ( '' === get_post_meta( $post->ID, Imagint_Theme_Builder::META_PRIORITY, true ) ? 10 : get_post_meta( $post->ID, Imagint_Theme_Builder::META_PRIORITY, true ) ),
					);
				}
			}

			$pin   = isset( $pins[ $type ] ) ? $pins[ $type ] : 0;
			$state = 'none';
			$cur   = 0;

			if ( -1 === $pin ) {
				$state = 'off';
			} elseif ( $pin > 0 ) {
				$state = 'pinned-bad';
				foreach ( $templates as $tpl ) {
					if ( $tpl['id'] === $pin && '' === $tpl['problem'] ) {
						$state = 'pinned';
						$cur   = $pin;
					}
				}
			}

			// Automatic (or a chosen template that cannot be used any more): the same rule the site uses.
			if ( 0 === $cur && 'off' !== $state ) {
				$best = 0;
				$prio = -1;
				foreach ( $templates as $tpl ) { // Newest first, so an equal priority keeps the newest.
					if ( '' === $tpl['problem'] && $tpl['prio'] > $prio ) {
						$best = $tpl['id'];
						$prio = $tpl['prio'];
					}
				}
				if ( $best ) {
					$cur = $best;
					if ( 'pinned-bad' !== $state ) {
						$state = 'auto';
					}
				} elseif ( 'pinned-bad' !== $state ) {
					$state = 'none';
				}
			}

			$rows[ $type ] = array_merge(
				$info,
				array(
					'pin'       => $pin,
					'templates' => $templates,
					'drafts'    => $drafts,
					'current'   => $cur,
					'state'     => $state,
					'view'      => self::view_url( $type ),
				)
			);
		}

		return $rows;
	}

	/** True when $id is a published template of this type (so a forged form value is ignored). */
	private static function is_template_of_type( $id, $type ) {
		if ( ! class_exists( 'Imagint_Theme_Builder' ) ) {
			return false;
		}
		$post = get_post( $id );
		return $post
			&& Imagint_Theme_Builder::CPT === $post->post_type
			&& 'publish' === $post->post_status
			&& $type === get_post_meta( $id, Imagint_Theme_Builder::META_TYPE, true );
	}

	/* ------------------------------------------------------------
	 * Saving
	 * ---------------------------------------------------------- */

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}
		check_admin_referer( self::NONCE );

		// Page templates. "auto" saves nothing, "default" keeps the WooCommerce page, a number is a template.
		if ( isset( $_POST['woo_tpl_present'] ) ) {
			$posted = isset( $_POST['tpl'] ) && is_array( $_POST['tpl'] ) ? wp_unslash( $_POST['tpl'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cleaned below.
			$pins   = array();
			foreach ( self::pinnable_types() as $type ) {
				$v = isset( $posted[ $type ] ) && is_scalar( $posted[ $type ] ) ? sanitize_text_field( (string) $posted[ $type ] ) : 'auto';
				if ( 'default' === $v ) {
					$pins[ $type ] = -1;
				} elseif ( ctype_digit( $v ) && (int) $v > 0 && self::is_template_of_type( (int) $v, $type ) ) {
					$pins[ $type ] = (int) $v;
				}
			}
			update_option( self::OPT_TEMPLATES, $pins );
		}

		// Features and their options. The marker says the fields were on the form, so an unticked box means "off".
		if ( isset( $_POST['woo_feat_present'] ) ) {
			$settings = class_exists( 'Admin_Menu' ) ? Admin_Menu::get_settings() : array();
			$ticked   = isset( $_POST['feature'] ) && is_array( $_POST['feature'] ) ? array_map( 'sanitize_key', array_keys( wp_unslash( $_POST['feature'] ) ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only the keys are used, and they are cleaned.

			$off = array();
			foreach ( self::features() as $key => $feature ) {
				if ( 'sw' === $feature['switch'] ) {
					$settings['sw_enabled'] = in_array( $key, $ticked, true ) ? 'yes' : '';
				} elseif ( ! in_array( $key, $ticked, true ) ) {
					$off[] = $key;
				}
			}
			$settings['woo_off'] = implode( ',', $off );

			$pick = function ( $key, $allowed, $fallback ) {
				$v = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce was checked above.
				return in_array( $v, $allowed, true ) ? $v : $fallback;
			};
			$num  = function ( $key, $min, $max, $fallback ) {
				if ( ! isset( $_POST[ $key ] ) || '' === $_POST[ $key ] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					return $fallback;
				}
				return max( $min, min( $max, absint( wp_unslash( $_POST[ $key ] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			};
			$hex  = function ( $key, $fallback ) {
				$c = isset( $_POST[ $key ] ) ? sanitize_hex_color( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
				return $c ? $c : $fallback;
			};
			$box  = function ( $key ) {
				return ! empty( $_POST[ $key ] ) ? 'yes' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			};

			$settings['wl_storage']     = $pick( 'wl_storage', array( 'auto', 'cookie' ), 'auto' );
			$settings['wl_max']         = $num( 'wl_max', 1, 200, 100 );
			$settings['cmp_max']        = $num( 'cmp_max', 2, 8, 4 );
			$settings['rv_max']         = $num( 'rv_max', 4, 40, 20 );
			$settings['sw_shape']       = $pick( 'sw_shape', array( 'circle', 'rounded', 'square' ), 'circle' );
			$settings['sw_size']        = $num( 'sw_size', 20, 80, 36 );
			$settings['sw_selected']    = $hex( 'sw_selected', '#111827' );
			$settings['sw_unavailable'] = $pick( 'sw_unavailable', array( 'cross', 'blur', 'hide' ), 'cross' );
			$settings['sw_labels']      = $box( 'sw_labels' );
			$settings['sw_tooltip']     = $box( 'sw_tooltip' );
			$settings['sw_show_value']  = $box( 'sw_show_value' );

			update_option( Admin_Menu::OPTION_SETTINGS, $settings );
		}

		wp_safe_redirect( self::page_url( array( 'tab' => self::current_tab(), 'updated' => '1' ) ) );
		exit;
	}

	/** The "Create from starter" button of a page: adds the starter as a draft and comes back here. */
	public static function handle_starter() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}
		check_admin_referer( 'imagint_woo_starter' );

		$slug = isset( $_POST['starter'] ) ? sanitize_key( wp_unslash( $_POST['starter'] ) ) : '';
		$id   = class_exists( 'Imagint_Theme_Builder' ) ? (int) Imagint_Theme_Builder::install_starter( $slug ) : 0;

		wp_safe_redirect( self::page_url( $id ? array( 'tab' => 'templates', 'created' => $id ) : array( 'tab' => 'templates', 'starterfail' => '1' ) ) );
		exit;
	}

	/** The starter slug that fits a page type ('' when there is none). */
	public static function starter_for( $type ) {
		if ( ! class_exists( 'Imagint_Theme_Builder' ) ) {
			return '';
		}
		foreach ( Imagint_Theme_Builder::starters() as $slug => $starter ) {
			if ( $starter['type'] === $type ) {
				return $slug;
			}
		}
		return '';
	}

	/* ------------------------------------------------------------
	 * The screen
	 * ---------------------------------------------------------- */

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		if ( ! self::is_available() ) {
			?>
			<div class="wrap eaa-wrap eaa-woo">
				<?php
				Admin_Menu::render_masthead(
					'woocommerce',
					__( 'WooCommerce', 'elementor-addon' ),
					__( 'Choose the template of each shop page and switch the shop features of the plugin on or off.', 'elementor-addon' )
				);
				?>
				<div class="notice notice-warning inline">
					<p>
						<strong><?php esc_html_e( 'WooCommerce is not active.', 'elementor-addon' ); ?></strong>
						<?php esc_html_e( 'Install and activate the WooCommerce plugin to use these settings.', 'elementor-addon' ); ?>
						<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Go to Plugins', 'elementor-addon' ); ?></a>
					</p>
				</div>
			</div>
			<?php
			return;
		}

		$features = self::features();
		$rows     = self::rows();
		$settings = self::settings();

		include ELEMENTOR_ADDON_PATH . 'includes/admin-views/woocommerce.php';
	}
}
