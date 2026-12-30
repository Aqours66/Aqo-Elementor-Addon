<?php
/**
 * Stand-ins for the few WooCommerce things Imagint_Product_Data::sale_end_timestamp() touches.
 * Loaded from SaleEndTimestampTest::setUp(), in its own process.
 */

if ( ! class_exists( 'WC_Product' ) ) {
	class WC_Product {
		public $type     = 'simple';
		public $on_sale  = false;
		public $sale_end = null; // Unix timestamp or null.
		public $children = array();

		public function is_type( $type ) {
			return $this->type === $type;
		}

		public function is_on_sale() {
			return $this->on_sale;
		}

		public function get_date_on_sale_to() {
			return null === $this->sale_end ? null : new Eaa_Stub_Date( $this->sale_end );
		}

		public function get_children() {
			return $this->children;
		}
	}

	class Eaa_Stub_Date {
		private $ts;

		public function __construct( $ts ) {
			$this->ts = $ts;
		}

		public function getTimestamp() {
			return $this->ts;
		}
	}
}

function eaa_se_reset() {
	$GLOBALS['eaa_se_products'] = array();
}

/** Build a product (or variation) and register it under $id. */
function eaa_se_product( $id, $on_sale, $sale_end, $type = 'simple', $children = array() ) {
	$p           = new WC_Product();
	$p->type     = $type;
	$p->on_sale  = $on_sale;
	$p->sale_end = $sale_end;
	$p->children = $children;

	$GLOBALS['eaa_se_products'][ $id ] = $p;
	return $p;
}

if ( ! function_exists( 'wc_get_product' ) ) {
	function wc_get_product( $id ) {
		return isset( $GLOBALS['eaa_se_products'][ $id ] ) ? $GLOBALS['eaa_se_products'][ $id ] : false;
	}
}

require_once dirname( __DIR__, 2 ) . '/includes/class-product-data.php';
