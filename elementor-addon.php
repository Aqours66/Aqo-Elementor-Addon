<?php
/**
 * Plugin Name: Elementor Addon
 * Description: Collection of custom Elementor widgets for enhanced design capabilities
 * Version: 1.200.0
 * Author: Imagint
 * Author URI: https://imagint.my
 * Text Domain: elementor-addon
 * Domain Path: /languages
 *
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 * Elementor tested up to: 4.2.4
 * Elementor Pro tested up to: 4.2.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'ELEMENTOR_ADDON_VERSION', '1.200.0' );
define( 'ELEMENTOR_ADDON_MIN_ELEMENTOR', '3.5.0' ); // elementor/widgets/register hook
define( 'ELEMENTOR_ADDON_PATH', plugin_dir_path( __FILE__ ) );
define( 'ELEMENTOR_ADDON_URL', plugin_dir_url( __FILE__ ) );

// Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
// Order data is only read and written through WooCommerce's own order API
// (never shop_order posts or order tables directly), so it works the same with
// HPOS on or off. Must run on
// before_woocommerce_init, which fires before plugins_loaded finishes, so it
// cannot live inside the plugins_loaded callback below.
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

// Initialize the plugin only after all plugins are loaded and Elementor is active.
// Priority 20 so Elementor (which fires elementor/loaded on plugins_loaded)
// has always run first, regardless of plugin load order.
add_action( 'plugins_loaded', function () {
	load_plugin_textdomain( 'elementor-addon', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	if ( ! did_action( 'elementor/loaded' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Elementor Addon requires Elementor to be installed and active.', 'elementor-addon' ) . '</p></div>';
		} );
		return;
	}
	if ( defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, ELEMENTOR_ADDON_MIN_ELEMENTOR, '<' ) ) {
		add_action( 'admin_notices', function () {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html( sprintf(
					/* translators: %s: minimum Elementor version */
					__( 'Elementor Addon requires Elementor %s or newer.', 'elementor-addon' ),
					ELEMENTOR_ADDON_MIN_ELEMENTOR
				) )
			);
		} );
		return;
	}
	require_once ELEMENTOR_ADDON_PATH . 'includes/class-elementor-addon.php';
	Elementor_Addon::get_instance();
}, 20 );
