<?php
/**
 * Stand-ins for the minimum order, coupon, free gift, tax exempt, shipping and who / where tests: a real-looking cart (so context() runs as in the
 * shop), orders that only keep what was save()d, coupons, notices and hooks. State lives in $GLOBALS['eaa_shop'].
 * Load BEFORE cart-rules-stubs.php: its stand-ins are guarded, so the WC() and wp_generate_password() here win.
 */

$GLOBALS['eaa_shop'] = array(
	'cart'    => array(),
	'applied' => array(),
	'roles'   => array(),
	'orders'  => array(),
	'coupons' => array(),
	'notices' => array(),
	'hooks'   => array(),
	'priority' => array(),
	'removed' => array(),
	'codes'   => 0,
	'gift_stock' => 10,
	'meta'    => array(),
);

define( 'DAY_IN_SECONDS', 86400 );

class EAA_Product {
	public $price;
	public $tax_rate;
	public function set_price( $price ) {
		$this->price = $price;
	}
	public function __construct( $price, $tax_rate = 0.0 ) {
		$this->price    = $price;
		$this->tax_rate = $tax_rate;
	}
}

/** One shop object for the whole test, so what is written to the cart, customer and session stays. */
class EAA_WC {
	public $cart;
	public $customer;
	public $session;
	public function __construct() {
		$this->cart     = new EAA_Cart();
		$this->customer = new EAA_Customer();
		$this->session  = new EAA_Session();
	}
	/** No shipping packages are kept: a rule sees only the rate it is looking at. */
	public function shipping() {
		return null;
	}
	/** Three enabled gateways, enough for the hide payment rules. */
	public function payment_gateways() {
		return new class() {
			public function payment_gateways() {
				$on = (object) array( 'enabled' => 'yes' );
				return array( 'bacs' => $on, 'cod' => $on, 'fpx' => $on );
			}
		};
	}
}

function WC() {
	static $wc = null;
	if ( null === $wc ) {
		$wc = new EAA_WC();
	}
	return $wc;
}

class EAA_Cart {
	private $added = 0;
	public function get_cart() {
		return $GLOBALS['eaa_shop']['cart'];
	}
	public function get_cart_item( $key ) {
		return isset( $GLOBALS['eaa_shop']['cart'][ $key ] ) ? $GLOBALS['eaa_shop']['cart'][ $key ] : array();
	}
	public function get_applied_coupons() {
		return $GLOBALS['eaa_shop']['applied'];
	}
	public function remove_cart_item( $key ) {
		unset( $GLOBALS['eaa_shop']['cart'][ $key ] );
	}
	public function set_quantity( $key, $qty, $refresh = true ) {
		$GLOBALS['eaa_shop']['cart'][ $key ]['quantity'] = $qty;
	}
	public function add_to_cart( $product_id, $qty, $variation_id, $variation, $data ) {
		$GLOBALS['eaa_shop']['cart'][ 'gift' . ( ++$this->added ) ] = $data + array(
			'data'         => new EAA_Product( 50 ),
			'quantity'     => $qty,
			'product_id'   => $product_id,
			'variation_id' => $variation_id,
		);
		// WooCommerce works the totals out again inside add_to_cart(), which runs the hook a second time.
		Imagint_Cart_Rules::sync_gifts( $this );
		return 'gift' . $this->added;
	}
}

class EAA_Customer {
	public $vat_exempt = false;
	public function get_is_vat_exempt() {
		return $this->vat_exempt;
	}
	public function set_is_vat_exempt( $on ) {
		$this->vat_exempt = (bool) $on;
	}
	public function get_shipping_country() {
		return 'MY';
	}
	public function get_shipping_state() {
		return 'JHR';
	}
	public function get_shipping_postcode() {
		return '80000';
	}
	public function get_billing_email() {
		return '';
	}
}

class EAA_Session {
	private $data = array();
	public function get( $key ) {
		return isset( $this->data[ $key ] ) ? $this->data[ $key ] : null;
	}
	public function set( $key, $value ) {
		$this->data[ $key ] = $value;
	}
}

/** The product a gift rule points at. Tests change the flags to make it unavailable. */
class EAA_Gift_Product {
	public function get_id() {
		return 99;
	}
	public function is_type( $type ) {
		return false;
	}
	public function is_purchasable() {
		return true;
	}
	public function is_in_stock() {
		return $GLOBALS['eaa_shop']['gift_stock'] > 0;
	}
	public function has_enough_stock( $qty ) {
		return $GLOBALS['eaa_shop']['gift_stock'] >= $qty;
	}
}

function wc_get_product( $id ) {
	return 99 === $id ? new EAA_Gift_Product() : null;
}
function is_admin() {
	return false;
}
function get_user_meta( $user_id, $key, $single = false ) {
	return isset( $GLOBALS['eaa_shop']['meta'][ $key ] ) ? $GLOBALS['eaa_shop']['meta'][ $key ] : '';
}

function wc_get_price_excluding_tax( $product, $args ) {
	return $product->price * $args['qty'];
}
function wc_get_price_including_tax( $product, $args ) {
	return round( $product->price * $args['qty'] * ( 1 + $product->tax_rate ), 2 );
}
function wc_price( $amount ) {
	return '<span>RM' . number_format( (float) $amount, 2, '.', '' ) . '</span>';
}
function wp_strip_all_tags( $text ) {
	return strip_tags( (string) $text );
}
function wp_get_current_user() {
	return new class() {
		public $roles;
		public function __construct() {
			$this->roles = $GLOBALS['eaa_shop']['roles'];
		}
		public function exists() {
			return $GLOBALS['eaa_cr']['user_id'] > 0;
		}
	};
}

function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['eaa_shop']['hooks'][ $hook ][]                  = $callback;
	$GLOBALS['eaa_shop']['priority'][ $hook ][ $callback[1] ] = $priority;
}
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	add_action( $hook, $callback, $priority );
}
function remove_action( $hook, $callback, $priority = 10 ) {
	$GLOBALS['eaa_shop']['removed'][] = $callback;
}

function wc_add_notice( $message, $type = 'success' ) {
	$GLOBALS['eaa_shop']['notices'][] = $message;
}
function wc_has_notice( $message, $type = 'success' ) {
	return in_array( $message, $GLOBALS['eaa_shop']['notices'], true );
}

class WP_Error {
	public $errors = array();
	public function add( $code, $message ) {
		$this->errors[ $code ][] = $message;
	}
	public function get_error_messages() {
		return $this->errors ? array_merge( ...array_values( $this->errors ) ) : array();
	}
}

class EAA_Order {
	public $id;
	public $status  = 'pending';
	public $email   = 'buyer@example.com';
	public $payment = 'fpx';
	public $meta    = array();
	public $notes   = array();
	/** Runs when a note is added, to imitate another plugin firing the hook again mid-way. */
	public $on_note = null;

	public function __construct( $id ) {
		$this->id = $id;
	}
	public function get_id() {
		return $this->id;
	}
	public function get_order_number() {
		return (string) $this->id;
	}
	public function get_status() {
		return $this->status;
	}
	public function get_billing_email() {
		return $this->email;
	}
	public function get_payment_method() {
		return $this->payment;
	}
	public function get_meta( $key ) {
		return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : '';
	}
	public function update_meta_data( $key, $value ) {
		$this->meta[ $key ] = $value;
	}
	public function add_meta_data( $key, $value ) {
		$this->meta[ $key ][] = $value;
	}
	public function delete_meta_data( $key ) {
		unset( $this->meta[ $key ] );
	}
	public function add_order_note( $note ) {
		$this->notes[] = $note;
		if ( $this->on_note ) {
			call_user_func( $this->on_note );
		}
	}
	public function save() {
		$GLOBALS['eaa_shop']['orders'][ $this->id ] = clone $this;
	}
}

/** A fresh copy each time, like a new request: what was not save()d is gone. */
function wc_get_order( $id ) {
	return isset( $GLOBALS['eaa_shop']['orders'][ $id ] ) ? clone $GLOBALS['eaa_shop']['orders'][ $id ] : false;
}

class WC_Coupon {
	public $data = array();
	public $meta = array();
	private $id  = 0;

	public function __call( $name, $args ) {
		if ( 0 === strpos( $name, 'set_' ) ) {
			$this->data[ substr( $name, 4 ) ] = $args[0];
		}
	}
	public function update_meta_data( $key, $value ) {
		$this->meta[ $key ] = $value;
	}
	public function save() {
		$GLOBALS['eaa_shop']['coupons'][] = $this;
		$this->id                         = count( $GLOBALS['eaa_shop']['coupons'] );
	}
	public function get_id() {
		return $this->id;
	}
}

function wp_generate_password() {
	return 'CODE' . ( ++$GLOBALS['eaa_shop']['codes'] );
}
function wc_get_coupon_id_by_code( $code ) {
	foreach ( $GLOBALS['eaa_shop']['coupons'] as $coupon ) {
		if ( $coupon->data['code'] === $code ) {
			return $coupon->get_id();
		}
	}
	return 0;
}
/** Only the "once per customer" lookup: coupons that match every meta_query row. */
function get_posts( $args ) {
	$found = array();
	foreach ( $GLOBALS['eaa_shop']['coupons'] as $coupon ) {
		foreach ( $args['meta_query'] as $key => $row ) {
			if ( 'relation' !== $key && ( ! isset( $coupon->meta[ $row['key'] ] ) || (string) $coupon->meta[ $row['key'] ] !== (string) $row['value'] ) ) {
				continue 2;
			}
		}
		$found[] = $coupon->get_id();
	}
	return $found;
}
