<?php
/**
 * WordPress / WooCommerce stand-ins for the Form, Captcha, Wishlist, Mini Cart and Back In Stock tests.
 *
 * Every function is guarded: other test files define a few of the same names, and the tests that use
 * this file run in their own process (@runTestsInSeparateProcesses), so only one set of stand-ins is
 * ever active in a process. State lives in $GLOBALS['eaa_s'] (reset with eaa_s_reset() in setUp()).
 *
 * What it fakes, in plain words:
 *  - post meta, posts and WooCommerce products (eaa_s_post(), eaa_s_product())
 *  - transients, WP-Cron events and the mail that was "sent"
 *  - the answers of wp_send_json_*() and wp_die(), which stop the request: here they throw, so a
 *    test can read the answer with eaa_s_reply( function () { ... } )
 *  - the HTTP call to a captcha provider (wp_remote_post), with the last request kept for checking
 *  - a logged-in user, user meta, cookies and the page the AJAX request came from (wishlist)
 *  - a WooCommerce cart, shipping zone and coupons (mini cart free shipping bar)
 */

if ( ! defined( 'ELEMENTOR_ADDON_PATH' ) ) {
	define( 'ELEMENTOR_ADDON_PATH', dirname( __DIR__, 2 ) . '/' );
}
foreach ( array(
	'MINUTE_IN_SECONDS' => 60,
	'HOUR_IN_SECONDS'   => 3600,
	'DAY_IN_SECONDS'    => 86400,
) as $eaa_s_const => $eaa_s_value ) {
	if ( ! defined( $eaa_s_const ) ) {
		define( $eaa_s_const, $eaa_s_value );
	}
}

function eaa_s_reset() {
	$GLOBALS['eaa_s'] = array(
		'meta'       => array(), // post id => key => list of values.
		'posts'      => array(), // post id => array( status, type ).
		'products'   => array(), // post id => Eaa_S_Product.
		'transients' => array(),
		'events'     => array(), // list of array( time, hook, args, recurrence ).
		'mails'      => array(), // list of array( to, subject, body, headers ).
		'mail_ok'    => true,
		'filters'    => array(), // hook => value, to override apply_filters().
		'http'       => array(
			'response' => array(),
			'calls'    => array(),
		),
		'user_id'    => 0,
		'usermeta'   => array(), // user id => key => value.
		'ajax'       => false,
		'referer'    => '',
		'wc'         => null,
		'zone'       => null,
		'mids'       => array(), // fake meta ids handed out by the fake $wpdb.
	);
	$_GET    = array();
	$_POST   = array();
	$_COOKIE = array();
	$GLOBALS['wpdb'] = new Eaa_S_Wpdb();
}

/** Add a post. */
function eaa_s_post( $id, $status = 'publish', $type = 'product' ) {
	$GLOBALS['eaa_s']['posts'][ $id ] = array(
		'status' => $status,
		'type'   => $type,
	);
}

/** Add a WooCommerce product (also adds its post). */
function eaa_s_product( $id, array $props = array() ) {
	$product = new Eaa_S_Product( $id, $props );
	$GLOBALS['eaa_s']['products'][ $id ] = $product;
	if ( ! isset( $GLOBALS['eaa_s']['posts'][ $id ] ) ) {
		eaa_s_post( $id, 'publish', $product->is_type( 'variation' ) ? 'product_variation' : 'product' );
	}
	return $product;
}

/**
 * Run something that ends the request with wp_send_json_*() or wp_die() and return what it answered:
 * array( 'ok' => bool, 'code' => string, 'data' => array ) or array( 'die' => message, 'args' => array ).
 * Returns null when the code finished without answering.
 */
function eaa_s_reply( callable $fn ) {
	try {
		$fn();
	} catch ( Eaa_S_Reply $r ) {
		return array(
			'ok'   => $r->ok,
			'code' => isset( $r->data['code'] ) ? $r->data['code'] : '',
			'data' => $r->data,
		);
	} catch ( Eaa_S_Die $d ) {
		return array(
			'die'  => $d->getMessage(),
			'args' => $d->args,
		);
	}
	return null;
}

/* ---------------- classes ---------------- */

class Eaa_S_Reply extends Exception {
	public $ok;
	public $data;
	public function __construct( $ok, $data ) {
		parent::__construct( 'reply' );
		$this->ok   = $ok;
		$this->data = (array) $data;
	}
}

class Eaa_S_Die extends Exception {
	public $args;
	public function __construct( $message, $args ) {
		parent::__construct( (string) $message );
		$this->args = (array) $args;
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $message;
		public function __construct( $code = '', $message = '' ) {
			$this->message = $message;
		}
		public function get_error_message() {
			return $this->message;
		}
	}
}

if ( ! class_exists( 'WP_User' ) ) {
	class WP_User {
		public $ID;
		public function __construct( $id = 0 ) {
			$this->ID = $id;
		}
	}
}

if ( ! class_exists( 'WC_Product' ) ) {
	class WC_Product {}
}

class Eaa_S_Product extends WC_Product {
	public $p;
	public function __construct( $id, array $props = array() ) {
		$this->p = array_merge(
			array(
				'id'         => $id,
				'type'       => 'simple',
				'parent'     => 0,
				'stock'      => 'outofstock',
				'visible'    => true,
				'catalog'    => 'visible',
				'name'       => 'Test product',
				'permalink'  => 'https://example.test/product/' . $id,
			),
			$props
		);
	}
	public function get_id() {
		return $this->p['id'];
	}
	public function is_type( $type ) {
		return $type === $this->p['type'];
	}
	public function get_parent_id() {
		return $this->p['parent'];
	}
	public function get_stock_status() {
		return $this->p['stock'];
	}
	public function is_in_stock() {
		return 'outofstock' !== $this->p['stock'];
	}
	public function is_visible() {
		return $this->p['visible'];
	}
	public function get_catalog_visibility() {
		return $this->p['catalog'];
	}
	public function get_name() {
		return $this->p['name'];
	}
	public function get_permalink() {
		return $this->p['permalink'];
	}
}

/* ---------------- cart, shipping zone, coupons (mini cart) ---------------- */

class Eaa_S_Cart {
	public $c;
	public function __construct( array $c ) {
		$this->c = array_merge(
			array(
				'displayed_subtotal' => 0,
				'discount'           => 0,
				'discount_tax'       => 0,
				'count'              => 0,
				'needs_shipping'     => true,
				'coupons'            => array(),
				'packages'           => array( array( 'destination' => array( 'country' => 'MY' ) ) ),
			),
			$c
		);
	}
	public function get_displayed_subtotal() {
		return $this->c['displayed_subtotal'];
	}
	public function get_discount_total() {
		return $this->c['discount'];
	}
	public function get_discount_tax() {
		return $this->c['discount_tax'];
	}
	public function get_cart_contents_count() {
		return $this->c['count'];
	}
	public function get_cart_subtotal() {
		return 'RM ' . $this->c['displayed_subtotal'];
	}
	public function needs_shipping() {
		return $this->c['needs_shipping'];
	}
	public function get_coupons() {
		return $this->c['coupons'];
	}
	public function get_shipping_packages() {
		return $this->c['packages'];
	}
}

class Eaa_S_Coupon {
	private $free;
	public function __construct( $free ) {
		$this->free = $free;
	}
	public function get_free_shipping() {
		return $this->free;
	}
}

class Eaa_S_Method {
	public $id;
	private $opts;
	public function __construct( $id, array $opts = array() ) {
		$this->id   = $id;
		$this->opts = $opts;
	}
	public function get_option( $key ) {
		return isset( $this->opts[ $key ] ) ? $this->opts[ $key ] : '';
	}
}

class Eaa_S_Zone {
	private $methods;
	public function __construct( array $methods ) {
		$this->methods = $methods;
	}
	public function get_shipping_methods( $enabled_only ) {
		return $this->methods;
	}
}

class WC_Shipping_Zones {
	public static function get_zone_matching_package( $package ) {
		return $GLOBALS['eaa_s']['zone'];
	}
}

/** Put a cart in WooCommerce (null = no cart, like a page where WooCommerce did not load one). */
function eaa_s_cart( $props = null ) {
	$GLOBALS['eaa_s']['wc'] = null === $props ? null : new Eaa_S_Cart( $props );
}

/** Put a shipping zone with these methods (Eaa_S_Method list) in front of the cart. */
function eaa_s_zone( array $methods ) {
	$GLOBALS['eaa_s']['zone'] = new Eaa_S_Zone( $methods );
}

if ( ! function_exists( 'WC' ) ) {
	function WC() {
		return new class() {
			public $cart;
			public $customer;
			public function __construct() {
				$this->cart     = $GLOBALS['eaa_s']['wc'];
				$this->customer = null;
			}
		};
	}
}

/* ---------------- sanitizing and escaping (simple, predictable versions) ---------------- */

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title ) {
		return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $title ) ), '-' );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) ) );
	}
}
if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $email ) {
		return preg_replace( '/[^a-zA-Z0-9@._+\-]/', '', (string) $email );
	}
}
if ( ! function_exists( 'sanitize_hex_color' ) ) {
	function sanitize_hex_color( $color ) {
		return preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', (string) $color ) ? $color : '';
	}
}
if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return $value;
	}
}
if ( ! function_exists( 'absint' ) ) {
	function absint( $n ) {
		return abs( (int) $n );
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}
if ( ! function_exists( 'wp_kses' ) ) {
	function wp_kses( $text ) {
		return (string) $text;
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $text ) {
		return (string) $text;
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text ) {
		return esc_html( $text );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return (string) $url;
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return (string) $url;
	}
}
if ( ! function_exists( 'wpautop' ) ) {
	function wpautop( $text ) {
		return '<p>' . $text . '</p>';
	}
}
if ( ! function_exists( 'wp_specialchars_decode' ) ) {
	function wp_specialchars_decode( $text ) {
		return htmlspecialchars_decode( (string) $text, ENT_QUOTES );
	}
}
if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo() {
		return 'Test Shop';
	}
}
if ( ! function_exists( 'wp_salt' ) ) {
	function wp_salt() {
		return 'test-salt';
	}
}
if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( array $args, $url ) {
		return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component );
	}
}
if ( ! function_exists( 'wp_parse_str' ) ) {
	function wp_parse_str( $string, &$result ) {
		parse_str( $string, $result );
	}
}
if ( ! function_exists( 'wp_doing_ajax' ) ) {
	function wp_doing_ajax() {
		return $GLOBALS['eaa_s']['ajax'];
	}
}
if ( ! function_exists( 'wp_get_raw_referer' ) ) {
	function wp_get_raw_referer() {
		return $GLOBALS['eaa_s']['referer'];
	}
}
if ( ! function_exists( 'nocache_headers' ) ) {
	function nocache_headers() {}
}

/* ---------------- options and filters ---------------- */

if ( ! function_exists( 'update_option' ) ) {
	function update_option( $key, $value ) {
		$GLOBALS['eaa_stub']['options'][ $key ] = $value;
		return true;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	/** A filter returns the value a test set in $GLOBALS['eaa_s']['filters'][ $hook ], or the default. */
	function apply_filters( $hook, $value ) {
		return array_key_exists( $hook, $GLOBALS['eaa_s']['filters'] ) ? $GLOBALS['eaa_s']['filters'][ $hook ] : $value;
	}
}

/* ---------------- posts and post meta ---------------- */

if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id ) {
		$id = (int) $id;
		if ( ! isset( $GLOBALS['eaa_s']['posts'][ $id ] ) ) {
			return null;
		}
		return (object) array(
			'ID'          => $id,
			'post_status' => $GLOBALS['eaa_s']['posts'][ $id ]['status'],
			'post_type'   => $GLOBALS['eaa_s']['posts'][ $id ]['type'],
		);
	}
}
if ( ! function_exists( 'get_post_status' ) ) {
	function get_post_status( $id ) {
		$id = (int) $id;
		return isset( $GLOBALS['eaa_s']['posts'][ $id ] ) ? $GLOBALS['eaa_s']['posts'][ $id ]['status'] : false;
	}
}
if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $id ) {
		$id = (int) $id;
		return isset( $GLOBALS['eaa_s']['posts'][ $id ] ) ? $GLOBALS['eaa_s']['posts'][ $id ]['type'] : false;
	}
}
if ( ! function_exists( 'is_post_type_viewable' ) ) {
	function is_post_type_viewable( $type ) {
		return ! in_array( $type, array( 'nav_menu_item', 'revision', 'wp_template' ), true );
	}
}
if ( ! function_exists( 'wc_get_product' ) ) {
	function wc_get_product( $id ) {
		$id = (int) $id;
		return isset( $GLOBALS['eaa_s']['products'][ $id ] ) ? $GLOBALS['eaa_s']['products'][ $id ] : false;
	}
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $id, $key, $single = false ) {
		$list = isset( $GLOBALS['eaa_s']['meta'][ $id ][ $key ] ) ? $GLOBALS['eaa_s']['meta'][ $id ][ $key ] : array();
		return $single ? ( $list ? $list[0] : '' ) : $list;
	}
}
if ( ! function_exists( 'add_post_meta' ) ) {
	function add_post_meta( $id, $key, $value ) {
		$GLOBALS['eaa_s']['meta'][ $id ][ $key ][] = $value;
		return true;
	}
}
if ( ! function_exists( 'delete_post_meta' ) ) {
	function delete_post_meta( $id, $key, $value = null ) {
		if ( ! isset( $GLOBALS['eaa_s']['meta'][ $id ][ $key ] ) ) {
			return false;
		}
		if ( null === $value ) {
			unset( $GLOBALS['eaa_s']['meta'][ $id ][ $key ] );
			return true;
		}
		$GLOBALS['eaa_s']['meta'][ $id ][ $key ] = array_values( array_diff( $GLOBALS['eaa_s']['meta'][ $id ][ $key ], array( $value ) ) );
		if ( ! $GLOBALS['eaa_s']['meta'][ $id ][ $key ] ) {
			unset( $GLOBALS['eaa_s']['meta'][ $id ][ $key ] );
		}
		return true;
	}
}
if ( ! function_exists( 'metadata_exists' ) ) {
	function metadata_exists( $type, $id, $key ) {
		return ! empty( $GLOBALS['eaa_s']['meta'][ $id ][ $key ] );
	}
}

/* ---------------- users and user meta ---------------- */

if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in() {
		return $GLOBALS['eaa_s']['user_id'] > 0;
	}
}
if ( ! function_exists( 'get_current_user_id' ) ) {
	function get_current_user_id() {
		return $GLOBALS['eaa_s']['user_id'];
	}
}
if ( ! function_exists( 'get_user_meta' ) ) {
	function get_user_meta( $user_id, $key ) {
		return isset( $GLOBALS['eaa_s']['usermeta'][ $user_id ][ $key ] ) ? $GLOBALS['eaa_s']['usermeta'][ $user_id ][ $key ] : '';
	}
}
if ( ! function_exists( 'update_user_meta' ) ) {
	function update_user_meta( $user_id, $key, $value ) {
		$GLOBALS['eaa_s']['usermeta'][ $user_id ][ $key ] = $value;
		return true;
	}
}

/* ---------------- a very small $wpdb (only what the Back In Stock clean-up asks) ---------------- */

/**
 * Understands the one query Imagint_Back_In_Stock::cleanup() sends: "meta ids of this key whose
 * timestamp (the part before the |) is between 1 and the cut-off, at most 500". The cut-off the code
 * worked out is what is tested; the SQL text itself is not.
 */
class Eaa_S_Wpdb {
	public $postmeta = 'wp_postmeta';
	public $posts    = 'wp_posts';
	private $last;
	public function prepare( $sql, ...$args ) {
		$this->last = $args;
		return $sql;
	}
	public function esc_like( $text ) {
		return addcslashes( (string) $text, '_%\\' );
	}
	public function get_col( $sql ) {
		list( $key, $cutoff ) = $this->last;
		$ids = array();
		foreach ( $GLOBALS['eaa_s']['meta'] as $post_id => $keys ) {
			if ( empty( $keys[ $key ] ) ) {
				continue;
			}
			foreach ( $keys[ $key ] as $value ) {
				$time = (int) explode( '|', $value, 2 )[0];
				if ( $time >= 1 && $time <= $cutoff ) {
					// The code casts the id to a whole number, so hand out real numbers and remember what they stand for.
					$mid                               = count( $GLOBALS['eaa_s']['mids'] ) + 1;
					$GLOBALS['eaa_s']['mids'][ $mid ] = array( $post_id, $value );
					$ids[]                             = $mid;
				}
			}
		}
		return array_slice( $ids, 0, 500 );
	}
}
if ( ! function_exists( 'delete_metadata_by_mid' ) ) {
	function delete_metadata_by_mid( $type, $meta_id ) {
		if ( ! isset( $GLOBALS['eaa_s']['mids'][ $meta_id ] ) ) {
			return false;
		}
		list( $post_id, $value ) = $GLOBALS['eaa_s']['mids'][ $meta_id ];
		return delete_post_meta( (int) $post_id, Imagint_Back_In_Stock::META, $value );
	}
}

/* ---------------- transients, cron, mail ---------------- */

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $key ) {
		return array_key_exists( $key, $GLOBALS['eaa_s']['transients'] ) ? $GLOBALS['eaa_s']['transients'][ $key ] : false;
	}
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $key, $value ) {
		$GLOBALS['eaa_s']['transients'][ $key ] = $value;
		return true;
	}
}
if ( ! function_exists( 'wp_next_scheduled' ) ) {
	function wp_next_scheduled( $hook, $args = array() ) {
		foreach ( $GLOBALS['eaa_s']['events'] as $event ) {
			if ( $event[1] === $hook && $event[2] === $args ) {
				return $event[0];
			}
		}
		return false;
	}
}
if ( ! function_exists( 'wp_schedule_single_event' ) ) {
	function wp_schedule_single_event( $time, $hook, $args = array() ) {
		$GLOBALS['eaa_s']['events'][] = array( $time, $hook, $args, '' );
		return true;
	}
}
if ( ! function_exists( 'wp_schedule_event' ) ) {
	function wp_schedule_event( $time, $recurrence, $hook, $args = array() ) {
		$GLOBALS['eaa_s']['events'][] = array( $time, $hook, $args, $recurrence );
		return true;
	}
}
if ( ! function_exists( 'wp_clear_scheduled_hook' ) ) {
	function wp_clear_scheduled_hook( $hook ) {
		$GLOBALS['eaa_s']['events'] = array_values(
			array_filter(
				$GLOBALS['eaa_s']['events'],
				function ( $e ) use ( $hook ) {
					return $e[1] !== $hook;
				}
			)
		);
	}
}
if ( ! function_exists( 'wp_mail' ) ) {
	function wp_mail( $to, $subject, $body, $headers = array() ) {
		if ( ! $GLOBALS['eaa_s']['mail_ok'] ) {
			return false;
		}
		$GLOBALS['eaa_s']['mails'][] = array(
			'to'      => $to,
			'subject' => $subject,
			'body'    => $body,
			'headers' => $headers,
		);
		return true;
	}
}

/* ---------------- ending the request ---------------- */

if ( ! function_exists( 'wp_send_json_success' ) ) {
	function wp_send_json_success( $data = null ) {
		throw new Eaa_S_Reply( true, $data );
	}
}
if ( ! function_exists( 'wp_send_json_error' ) ) {
	function wp_send_json_error( $data = null ) {
		throw new Eaa_S_Reply( false, $data );
	}
}
if ( ! function_exists( 'wp_die' ) ) {
	function wp_die( $message = '', $title = '', $args = array() ) {
		throw new Eaa_S_Die( $message, $args );
	}
}

/* ---------------- HTTP (captcha providers) ---------------- */

if ( ! function_exists( 'wp_remote_post' ) ) {
	/** Keeps the request; answers what the test put in $GLOBALS['eaa_s']['http']['response'] (an array or a WP_Error). */
	function wp_remote_post( $url, $args = array() ) {
		$GLOBALS['eaa_s']['http']['calls'][] = array(
			'url'  => $url,
			'args' => $args,
		);
		return $GLOBALS['eaa_s']['http']['response'];
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}
if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
	function wp_remote_retrieve_response_code( $response ) {
		return isset( $response['code'] ) ? $response['code'] : 0;
	}
}
if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
	function wp_remote_retrieve_body( $response ) {
		return isset( $response['body'] ) ? $response['body'] : '';
	}
}
/** What the provider answers: eaa_s_http( 200, array( 'success' => true ) ). */
function eaa_s_http( $code, $body ) {
	$GLOBALS['eaa_s']['http']['response'] = array(
		'code' => $code,
		'body' => is_string( $body ) ? $body : json_encode( $body ),
	);
}
