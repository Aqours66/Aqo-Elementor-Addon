<?php
/**
 * Stand-ins for the cart, session and order used by GiftOptionsTest.
 */

class EAA_Gift_Session {
	public $data = array();
	public function get( $key ) {
		return isset( $this->data[ $key ] ) ? $this->data[ $key ] : null;
	}
	public function set( $key, $value ) {
		$this->data[ $key ] = $value;
	}
}

class EAA_Gift_Cart {
	public $fees = array();
	private $subtotal;
	private $ships;
	private $empty;
	public function __construct( $subtotal, $ships, $empty = false ) {
		$this->subtotal = $subtotal;
		$this->ships    = $ships;
		$this->empty    = $empty;
	}
	public function is_empty() {
		return $this->empty;
	}
	public function needs_shipping() {
		return $this->ships;
	}
	public function get_subtotal() {
		return $this->subtotal;
	}
	public function add_fee( $name, $amount, $taxable = false, $tax_class = '' ) {
		$this->fees[] = array( $name, $amount, $taxable, $tax_class );
	}
	public function calculate_totals() {}
}

class EAA_Gift_WC {
	public $session;
	public $cart;
	public function __construct( $subtotal, $ships ) {
		$this->session = new EAA_Gift_Session();
		$this->cart    = new EAA_Gift_Cart( $subtotal, $ships );
	}
}

class EAA_Gift_Order {
	public $meta = array();
	public function __construct( array $meta = array() ) {
		$this->meta = $meta;
	}
	public function update_meta_data( $key, $value ) {
		$this->meta[ $key ] = $value;
	}
	public function get_meta( $key ) {
		return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : '';
	}
}
