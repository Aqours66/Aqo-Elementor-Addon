<?php
/**
 * Main Elementor Addon Class
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Addon {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	private function load_dependencies() {
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-client-ip.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-privacy.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-widgets-loader.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-extensions-loader.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-assets-loader.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-admin-menu.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-widget-usage.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-animation-audit.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-mini-cart-fragments.php';

		// Only needed in wp-admin (settings export/import, the editor help boxes and the
		// admin pages). Skipping them keeps about 120 KB of PHP off every front-end page view.
		// admin-ajax.php and admin-post.php count as admin, so those requests still get them.
		if ( is_admin() ) {
			require_once ELEMENTOR_ADDON_PATH . 'includes/class-widget-help.php';
			require_once ELEMENTOR_ADDON_PATH . 'includes/class-system-status.php';
			require_once ELEMENTOR_ADDON_PATH . 'includes/class-performance-report.php';
			require_once ELEMENTOR_ADDON_PATH . 'includes/class-settings-transfer.php';
			require_once ELEMENTOR_ADDON_PATH . 'includes/class-duplicate-post.php';
		}
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-device-switch.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-motion-presets.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-lightbox.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-loop-ajax.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-style-kit.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-cookie-consent.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-recent-products.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-product-cards.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-wishlist.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-quick-view.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-compare.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-swatches.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-bought-together.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-size-chart.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-auth.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-social-login.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-order-tracking.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-back-in-stock.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-back-in-stock-admin.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-gift-options.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-product-filter.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-loop-field-filter.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-buy-now.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-form-handler.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-theme-builder.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-woo-settings.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-account-menu.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-cart-rules.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-changelog.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-hello-compat.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-admin-api.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-rest-api.php';

		// WooCommerce sales tools (each is off until switched on in WooCommerce > Sales tools).
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-shop-tools.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-preorder.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-delivery-date.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-cart-recovery.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-quote.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-sales-notice.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-gift-card.php';

		// WP-CLI commands (wp imagint ...). The file does nothing outside WP-CLI.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once ELEMENTOR_ADDON_PATH . 'includes/class-cli.php';
		}
	}

	private function init_hooks() {
		// Admin dashboard menu
		( new Admin_Menu() )->init();

		// WooCommerce tab: page templates and shop feature switches (WooCommerce only).
		Imagint_Woo_Settings::init();

		// My Account menu: reorder, rename, hide tabs and add your own (set in the WooCommerce tab).
		Imagint_Account_Menu::init();

		// Cart rules: discounts, extra costs and shipping changes that depend on the cart (set in the WooCommerce tab).
		Imagint_Cart_Rules::init();

		// Hello Elementor theme: no pink hover / focus on buttons.
		Hello_Compat::init();

		// REST API (/wp-json/imagint/v1/) and WP-CLI (wp imagint ...) for administrators.
		Imagint_REST_API::init();
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			imagint_register_cli_commands();
		}

		// "What's new" box on the Dashboard.
		Imagint_Changelog::init();

		if ( is_admin() ) {
			( new Settings_Transfer() )->init();

			// Duplicate link for posts, pages and custom post types (list row, bulk action, Publish box).
			Imagint_Duplicate_Post::init();

			// Plain-language help box at the top of each extension's section in the editor.
			Widget_Help::init();
		}

		// Mini Cart widget: refresh its count and total when the cart changes.
		Mini_Cart_Fragments::init();

		// Shared lightbox for the gallery widgets
		( new Imagint_Lightbox() )->init();

		// Next page of a Loop Grid (Load More / Infinite Scroll)
		( new Imagint_Loop_Ajax() )->init();
		// Style kit: shared colours, radius and shadow for the shop widgets (CSS variables).
		Imagint_Style_Kit::init();

		Imagint_Recent_Products::init();

		// Recently Viewed and Cart Cross-sells widgets: the card list request (WooCommerce AJAX).
		Imagint_Product_Cards::init();

		// Wishlist: saved in a cookie, and in the user meta of logged-in visitors.
		Imagint_Wishlist::init();

		// Quick View widget: the product popup and its add to cart request (WooCommerce AJAX).
		Imagint_Quick_View::init();

		// Compare widgets: the cards for the bar and the comparison table (WooCommerce AJAX).
		Imagint_Compare::init();

		// Variation swatches: colour / picture / text buttons instead of the variation dropdowns.
		Imagint_Swatches::init();

		// Frequently Bought Together: the AJAX request that adds the ticked products to the cart.
		Imagint_Bought_Together::init();

		// Size charts: a popup table on product pages.
		Imagint_Size_Chart::init();

		// Back in stock: the email signup of the Product Stock widget, and the emails sent on restock.
		Imagint_Back_In_Stock::init();
		Imagint_Back_In_Stock_Admin::init();

		// Gift options: gift wrap fee and gift message at checkout (off until switched on in WooCommerce > Gift options).
		Imagint_Gift_Options::init();

		// Sales tools: pre-order, delivery date, abandoned carts, quotes, sales notices and gift cards.
		Imagint_Shop_Tools::init();
		Imagint_Preorder::init();
		Imagint_Delivery_Date::init();
		Imagint_Cart_Recovery::init();
		Imagint_Quote::init();
		Imagint_Sales_Notice::init();
		Imagint_Gift_Card::init();

		// Buy now button of the Add to Cart widget: after adding, go to the checkout (or cart).
		Imagint_Buy_Now::init();

		// Product Filters widget: swatch colour field on product attribute terms.
		Imagint_Product_Filter::init();

		// Login / Register widget: AJAX sign in, sign up and lost password.
		Imagint_Auth::init();

		// Login / Register widget: sign in with Google / Facebook (off until keys are saved in Settings).
		Imagint_Social_Login::init();

		// Order Tracking widget: order number + billing email lookup.
		Imagint_Order_Tracking::init();

		// Form widget submissions + stored "Form Submissions"
		( new Imagint_Form_Handler() )->init();
		Imagint_Privacy::init();

		// Header / Footer templates (free replacement for the Elementor Pro Theme Builder)
		( new Imagint_Theme_Builder() )->init();

		// Register widgets
		add_action( 'elementor/widgets/register', array( new Widgets_Loader(), 'register' ) );

		// Load extensions
		add_action( 'elementor/init', array( new Extensions_Loader(), 'load' ) );

		// Animation presets and copy / paste (Stagger, Hover, Gradient).
		Imagint_Motion_Presets::init();

		// Editor panel polish
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_editor_assets' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );

		// Register category
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );

		// Register assets (enqueued on demand by widgets / extensions)
		add_action( 'elementor/frontend/after_register_scripts', array( new Assets_Loader(), 'register' ) );

		// Lottie widget: let administrators upload Lottie .json files to the media library.
		add_filter( 'upload_mimes', array( $this, 'allow_lottie_json_mime' ) );
		add_filter( 'wp_check_filetype_and_ext', array( $this, 'check_lottie_json_file' ), 10, 4 );
	}

	/**
	 * WordPress does not accept .json uploads by default. Allow it for
	 * administrators only (they already may upload anything dangerous-looking
	 * like SVG via plugins), and only for files that really are Lottie
	 * animations (see check_lottie_json_file()).
	 *
	 * Turn off with: add_filter( 'imagint_allow_lottie_json_upload', '__return_false' );
	 *
	 * @param array $mimes Allowed mime types.
	 * @return array
	 */
	public function allow_lottie_json_mime( $mimes ) {
		if ( apply_filters( 'imagint_allow_lottie_json_upload', true ) && current_user_can( 'manage_options' ) ) {
			$mimes['json'] = 'application/json';
		}
		return $mimes;
	}

	/**
	 * PHP often reports a .json file as text/plain, which WordPress then
	 * rejects. Accept it when the content is a valid Lottie animation.
	 *
	 * @param array  $data     Values for ext, type and proper_filename.
	 * @param string $file     Full path of the temporary file.
	 * @param string $filename Original file name.
	 * @param array  $mimes    Allowed mime types.
	 * @return array
	 */
	public function check_lottie_json_file( $data, $file, $filename, $mimes ) {
		if ( ! empty( $data['type'] ) || 'json' !== strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) ) {
			return $data;
		}
		if ( ! apply_filters( 'imagint_allow_lottie_json_upload', true ) || ! current_user_can( 'manage_options' ) ) {
			return $data;
		}
		if ( ! $file || ! is_readable( $file ) || filesize( $file ) > 10485760 ) {
			return $data;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$decoded = json_decode( (string) file_get_contents( $file ), true );
		if ( is_array( $decoded ) && isset( $decoded['layers'], $decoded['w'], $decoded['h'], $decoded['fr'] ) && is_array( $decoded['layers'] ) ) {
			$data['ext']             = 'json';
			$data['type']            = 'application/json';
			$data['proper_filename'] = $filename;
		}
		return $data;
	}

	public function register_category( $elements_manager ) {
		$settings = Admin_Menu::get_settings();
		$label    = $settings['category_label'];

		// Kept so widgets of older setups (and the filter below) still have a home.
		$elements_manager->add_category(
			'imagint-widgets',
			array(
				'title' => $label,
				'icon'  => 'eicon-star',
			)
		);

		if ( ! apply_filters( 'imagint_split_widget_categories', true ) ) {
			return;
		}

		$first = true;
		foreach ( Admin_Menu::widget_groups() as $key => $group ) {
			$elements_manager->add_category(
				'imagint-' . $key,
				array(
					'title'  => $label . ' · ' . $group[0],
					'icon'   => 'eicon-star',
					'active' => $first, // only the first group starts open; the rest fold away.
				)
			);
			$first = false;
		}
	}

	/**
	 * Elementor editor: widget library tiles and a tidier settings panel for every
	 * Imagint widget (spacing, group headings, field cards).
	 */
	public function enqueue_editor_assets() {
		wp_enqueue_style(
			'imagint-editor',
			Assets_Loader::url( 'assets/editor/editor.css' ),
			array(),
			Assets_Loader::version( 'assets/editor/editor.css' )
		);
	}

	public function enqueue_editor_script() {
		$names = array();
		$types = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();
		foreach ( $types as $name => $widget ) {
			foreach ( (array) $widget->get_categories() as $cat ) {
				if ( 0 === strpos( $cat, 'imagint-' ) ) {
					$names[] = $name;
					break;
				}
			}
		}

		wp_enqueue_script(
			'imagint-editor',
			Assets_Loader::url( 'assets/editor/editor.js' ),
			array( 'elementor-editor' ),
			Assets_Loader::version( 'assets/editor/editor.js' ),
			true
		);
		wp_localize_script( 'imagint-editor', 'ImagintEditorPanel', array( 'widgets' => $names ) );

		// Without this the editor never creates the slide containers. Enqueued here because
		// widget files may load only after before_enqueue_scripts has already fired.
		if ( isset( $types['imagint-nested-carousel'] ) ) {
			wp_enqueue_script( 'imagint-nested-carousel-editor', Assets_Loader::url( 'assets/nested-carousel/editor.js' ), array( 'elementor-common' ), ELEMENTOR_ADDON_VERSION, true );
		}
	}
}
