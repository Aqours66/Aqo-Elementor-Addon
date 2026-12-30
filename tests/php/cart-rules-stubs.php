<?php
/**
 * WordPress / WooCommerce stand-ins for CartRulesTest.
 *
 * Every function is guarded: other test files define a few of the same names, and the
 * tests that use this file run in their own process (see CartRulesTest), so only one
 * set of stand-ins is ever active in a process. State lives in $GLOBALS['eaa_cr'].
 *
 * What it fakes:
 *  - the site clock (current_time / wp_timezone), set with eaa_cr_at( '2026-12-12', '15:30' );
 *  - the order table behind wc_get_orders(), so the usage limits can be counted for real:
 *      eaa_cr_order( array( 'uses' => array( 'abc' ), 'status' => 'processing', 'customer_id' => 5 ) );
 *  - who is logged in (is_user_logged_in / get_current_user_id) and the guest's billing email (WC()).
 */

function eaa_cr_reset() {
	$GLOBALS['eaa_cr'] = array(
		'date'         => '2026-12-12', // A Saturday.
		'time'         => '12:00',
		'user_id'      => 0,
		'billing'      => '',
		'orders'       => array(),
		'order_calls'  => 0,
	);
}

/** Pretend it is this date (Y-m-d) and time (H:i) on the shop's clock. */
function eaa_cr_at( $date, $time ) {
	$GLOBALS['eaa_cr']['date'] = $date;
	$GLOBALS['eaa_cr']['time'] = $time;
}

/** Add an order to the fake order table. 'uses' are the rule ids the order remembers in _imagint_cart_rule_use. */
function eaa_cr_order( array $order ) {
	$GLOBALS['eaa_cr']['orders'][] = array_merge(
		array(
			'uses'          => array(),
			'status'        => 'processing',
			'customer_id'   => 0,
			'billing_email' => '',
		),
		$order
	);
}

if ( ! function_exists( 'current_time' ) ) {
	function current_time( $format ) {
		$when = date_create( $GLOBALS['eaa_cr']['date'] . ' ' . $GLOBALS['eaa_cr']['time'] . ':00', wp_timezone() );
		return $when->format( $format );
	}
}
if ( ! function_exists( 'wp_timezone' ) ) {
	function wp_timezone() {
		return new DateTimeZone( 'Asia/Kuala_Lumpur' );
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value ) {
		return $value;
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}
if ( ! function_exists( 'wc_get_price_decimals' ) ) {
	function wc_get_price_decimals() {
		return 2;
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title ) {
		return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $title ) ), '-' );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( strip_tags( (string) $text ) );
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
if ( ! function_exists( 'wp_generate_password' ) ) {
	function wp_generate_password() {
		return 'GENERATED01';
	}
}
if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}
if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in() {
		return $GLOBALS['eaa_cr']['user_id'] > 0;
	}
}
if ( ! function_exists( 'get_current_user_id' ) ) {
	function get_current_user_id() {
		return $GLOBALS['eaa_cr']['user_id'];
	}
}
if ( ! function_exists( 'WC' ) ) {
	/** Only the guest's billing email is needed (the "per customer" limit for guests). */
	function WC() {
		return new class() {
			public $customer;
			public function __construct() {
				$this->customer = new class() {
					public function get_billing_email() {
						return $GLOBALS['eaa_cr']['billing'];
					}
				};
			}
		};
	}
}
if ( ! function_exists( 'wc_get_orders' ) ) {
	/**
	 * Understands exactly what Imagint_Cart_Rules::usage_count() sends: status, a meta_query on
	 * _imagint_cart_rule_use, customer_id or billing_email, paginate => true.
	 */
	function wc_get_orders( $args ) {
		++$GLOBALS['eaa_cr']['order_calls'];
		$uid   = $args['meta_query'][0]['value'];
		$total = 0;
		foreach ( $GLOBALS['eaa_cr']['orders'] as $order ) {
			if ( ! in_array( $order['status'], (array) $args['status'], true ) ) {
				continue;
			}
			if ( isset( $args['date_created'], $order['created'] ) && $order['created'] <= (int) ltrim( $args['date_created'], '>' ) ) {
				continue;
			}
			if ( ! in_array( $uid, $order['uses'], true ) ) {
				continue;
			}
			if ( isset( $args['customer_id'] ) && (int) $args['customer_id'] !== (int) $order['customer_id'] ) {
				continue;
			}
			if ( isset( $args['billing_email'] ) && $args['billing_email'] !== $order['billing_email'] ) {
				continue;
			}
			++$total;
		}
		return (object) array(
			'total'  => $total,
			'orders' => array(),
		);
	}
}
