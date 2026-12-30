<?php
/** Run by widgets.mjs through WP-CLI. Creates one temporary page per widget, or removes them. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IMAGINT_BT_KEY = '_imagint_browser_test';

foreach ( get_posts( array( 'post_type' => array( 'page', 'post', 'product' ), 'post_status' => 'any', 'meta_key' => IMAGINT_BT_KEY, 'numberposts' => -1, 'fields' => 'ids' ) ) as $old ) {
	wp_delete_post( $old, true );
}
if ( 'clean' === getenv( 'IMAGINT_BT' ) ) {
	return;
}
if ( 'production' === wp_get_environment_type() && ! getenv( 'ALLOW_PRODUCTION' ) ) {
	WP_CLI::error( 'This site says it is production. Use a local or staging copy, set WP_ENVIRONMENT_TYPE, or set ALLOW_PRODUCTION=1.' );
}

$dir = wp_normalize_path( dirname( __DIR__, 2 ) . '/' );
$out = array();
foreach ( \Elementor\Plugin::$instance->widgets_manager->get_widget_types() as $name => $widget ) {
	if ( 0 !== strpos( wp_normalize_path( ( new ReflectionClass( $widget ) )->getFileName() ), $dir ) ) {
		continue;
	}
	// Shop widgets need a real product around them.
	$type = class_exists( 'WooCommerce' ) && preg_match( '/product|add_to_cart|frequently|compare_button|whatsapp|quote_|quick_view|cross_sells/', $name ) ? 'product' : 'post';
	$id   = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => "Browser test $name", 'post_excerpt' => 'Test excerpt.', 'meta_input' => array( IMAGINT_BT_KEY => 1 ) ) );
	if ( 'product' === $type ) {
		$product = wc_get_product( $id );
		$product->set_regular_price( '20' );
		$product->set_sale_price( '10' );
		$product->save();
	}
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $id, '_wp_page_template', 'elementor_canvas' );
	// Default settings on purpose: it is what a client sees right after dropping the widget in.
	update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( array( array( 'id' => 'bt00001', 'elType' => 'container', 'settings' => new stdClass(), 'elements' => array( array( 'id' => 'bt00002', 'elType' => 'widget', 'widgetType' => $name, 'settings' => new stdClass(), 'elements' => array() ) ) ) ) ) ) );
	$out[] = array( 'name' => $name, 'url' => add_query_arg( 'product' === $type ? array( 'post_type' => 'product', 'p' => $id ) : array( 'p' => $id ), home_url( '/' ) ) );
}
echo 'WIDGETS:' . wp_json_encode( $out ) . "\n";
