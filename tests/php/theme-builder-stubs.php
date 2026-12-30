<?php
/**
 * Stand-ins for the parts of WordPress that the Theme Builder's template matching
 * calls, so ThemeBuilderPageTypeTest can run without WordPress.
 *
 * Everything is driven by the global $eaa_tb array (call eaa_tb_reset() in setUp()):
 *
 *   page      => the conditional tags that are true for the page being "shown",
 *                for example array( 'author' => true, 'archive' => true ).
 *                Also: 'tax' (taxonomy being shown) and 'term_id'.
 *   templates => the Theme Builder templates that exist (use eaa_tb_template()).
 *
 * The WooCommerce class is NOT defined here: tests that need it define it
 * themselves, so a test can also run without it (in a separate process).
 */

if ( ! defined( 'ELEMENTOR_ADDON_PATH' ) ) {
	define( 'ELEMENTOR_ADDON_PATH', dirname( __DIR__, 2 ) . '/' );
}

function eaa_tb_reset() {
	$GLOBALS['eaa_tb'] = array(
		'page'      => array(),
		'templates' => array(),
	);
}
eaa_tb_reset();

/**
 * Describe one template.
 *
 * @param int    $id         Post ID (a higher ID is a newer template).
 * @param string $type       Template type slug.
 * @param array  $conditions Saved display conditions (rows of mode / loc / ids).
 * @param array  $extra      Optional: priority, edit_mode, status.
 * @return array
 */
function eaa_tb_template( $id, $type, array $conditions = array(), array $extra = array() ) {
	return array_merge(
		array(
			'id'         => $id,
			'type'       => $type,
			'conditions' => $conditions,
			'priority'   => 10,
			'edit_mode'  => 'builder',
			'status'     => 'publish',
			// Whether the saved design holds the WooCommerce Page widget (the Cart, Checkout, My Account and Thank You templates need it).
			'woo_widget' => true,
		),
		$extra
	);
}

function eaa_tb_flag( $name ) {
	return ! empty( $GLOBALS['eaa_tb']['page'][ $name ] );
}

/* ---- WordPress conditional tags ---- */

function is_admin() {
	return false;
}
function did_action( $hook ) {
	return 1;
}
function is_feed() {
	return false;
}
function is_embed() {
	return false;
}
function is_robots() {
	return false;
}
function wp_doing_ajax() {
	return false;
}
function is_singular( $post_type = '' ) {
	return eaa_tb_flag( 'singular' ) && ( '' === $post_type || ( isset( $GLOBALS['eaa_tb']['page']['post_type'] ) && $GLOBALS['eaa_tb']['page']['post_type'] === $post_type ) );
}
function is_404() {
	return eaa_tb_flag( '404' );
}
function is_search() {
	return eaa_tb_flag( 'search' );
}
function is_author() {
	return eaa_tb_flag( 'author' );
}
function is_date() {
	return eaa_tb_flag( 'date' );
}
function is_archive() {
	return eaa_tb_flag( 'archive' );
}
function is_front_page() {
	return eaa_tb_flag( 'front' );
}
function is_home() {
	return eaa_tb_flag( 'home' );
}
function is_post_type_archive( $post_type = '' ) {
	return false;
}
function is_category( $term = '' ) {
	return false;
}
function is_tag( $term = '' ) {
	return false;
}
function is_tax( $taxonomy = '', $term = '' ) {
	$page = $GLOBALS['eaa_tb']['page'];
	if ( empty( $page['tax'] ) || ( '' !== $taxonomy && $page['tax'] !== $taxonomy ) ) {
		return false;
	}
	if ( '' === $term || array() === $term ) {
		return true;
	}
	return in_array( isset( $page['term_id'] ) ? $page['term_id'] : 0, (array) $term, true );
}
function get_queried_object_id() {
	return isset( $GLOBALS['eaa_tb']['page']['object_id'] ) ? $GLOBALS['eaa_tb']['page']['object_id'] : 0;
}
function get_post_type( $post = null ) {
	return 'post';
}
function has_term( $term = '', $taxonomy = '', $post = null ) {
	return false;
}

/* ---- WooCommerce conditional tags (the WooCommerce class itself is defined by the tests) ---- */

function is_shop() {
	return eaa_tb_flag( 'shop' );
}
function is_product_taxonomy() {
	return eaa_tb_flag( 'product_tax' );
}
function is_product_category( $term = '' ) {
	return eaa_tb_flag( 'product_cat' );
}

/* WooCommerce page tags: the Cart, Checkout, My Account and Thank You pages. */
function is_cart() {
	return eaa_tb_flag( 'cart' );
}
function is_checkout() {
	// Like WooCommerce: the Thank You page is a part of the checkout page.
	return eaa_tb_flag( 'checkout' ) || eaa_tb_flag( 'order_received' );
}
function is_order_received_page() {
	return eaa_tb_flag( 'order_received' );
}
function is_account_page() {
	return eaa_tb_flag( 'account' );
}

/* ---- Content registry the condition list reads ---- */

function post_type_exists( $post_type ) {
	return in_array( $post_type, array( 'post', 'page', 'product' ), true );
}
function get_post_types( $args = array(), $output = 'names' ) {
	$types = array();
	foreach ( array( 'post', 'page', 'product' ) as $slug ) {
		$types[ $slug ] = (object) array(
			'name'        => $slug,
			'has_archive' => 'product' === $slug,
			'labels'      => (object) array( 'name' => ucfirst( $slug ) . 's' ),
		);
	}
	return 'objects' === $output ? $types : array_combine( array_keys( $types ), array_keys( $types ) );
}
function get_taxonomies( $args = array(), $output = 'names' ) {
	$out = array();
	foreach ( array( 'category' => 'Categories', 'post_tag' => 'Tags', 'product_cat' => 'Product categories', 'post_format' => 'Formats' ) as $slug => $label ) {
		$out[ $slug ] = (object) array(
			'name'   => $slug,
			'labels' => (object) array( 'name' => $label ),
		);
	}
	return $out;
}
function taxonomy_exists( $taxonomy ) {
	return in_array( $taxonomy, array( 'category', 'post_tag', 'product_cat' ), true );
}

/* ---- Templates ---- */

function apply_filters( $tag, $value ) {
	// The type index (a saved count per type) needs a database; look templates up directly.
	if ( 'imagint_tb_use_type_index' === $tag ) {
		return false;
	}
	return $value;
}

function eaa_tb_find( $id ) {
	foreach ( $GLOBALS['eaa_tb']['templates'] as $tpl ) {
		if ( (int) $tpl['id'] === (int) $id ) {
			return $tpl;
		}
	}
	return null;
}

function get_posts( $args = array() ) {
	$out = array();
	foreach ( $GLOBALS['eaa_tb']['templates'] as $tpl ) {
		if ( isset( $args['meta_value'] ) && $tpl['type'] !== $args['meta_value'] ) {
			continue;
		}
		if ( 'publish' === ( isset( $args['post_status'] ) ? $args['post_status'] : 'publish' ) && 'publish' !== $tpl['status'] ) {
			continue;
		}
		$out[] = (object) array(
			'ID'          => $tpl['id'],
			'post_title'  => 'Template ' . $tpl['id'],
			'post_status' => $tpl['status'],
		);
	}
	// Newest first, like the real query.
	usort(
		$out,
		function ( $a, $b ) {
			return $b->ID - $a->ID;
		}
	);
	return $out;
}

function get_post_meta( $post_id, $key = '', $single = false ) {
	$tpl = eaa_tb_find( $post_id );
	if ( ! $tpl ) {
		return '';
	}
	switch ( $key ) {
		case '_imagint_tb_type':
			return $tpl['type'];
		case '_imagint_tb_conditions':
			return $tpl['conditions'];
		case '_imagint_tb_priority':
			return $tpl['priority'];
		case '_elementor_edit_mode':
			return $tpl['edit_mode'];
		case '_elementor_data':
			return $tpl['woo_widget']
				? '[{"id":"a1b2c3d","elType":"widget","widgetType":"imagint_woo_page","settings":[],"elements":[]}]'
				: '[{"id":"a1b2c3d","elType":"widget","widgetType":"heading","settings":[],"elements":[]}]';
	}
	return '';
}

require_once ELEMENTOR_ADDON_PATH . 'includes/class-theme-builder.php';
