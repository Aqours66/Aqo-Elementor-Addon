<?php
use PHPUnit\Framework\TestCase;

/** A shipping rate as WooCommerce hands it to the woocommerce_package_rates filter. */
class EAA_Rate {
	private $id;
	private $cost;
	public $taxes;
	public function __construct( $id, $cost, $tax = 0.0 ) {
		$this->id    = $id;
		$this->cost  = $cost;
		$this->taxes = $tax > 0 ? array( 1 => $tax ) : array();
	}
	public function get_id() {
		return $this->id;
	}
	public function get_method_id() {
		return explode( ':', $this->id )[0];
	}
	public function get_cost() {
		return $this->cost;
	}
	public function set_cost( $cost ) {
		$this->cost = $cost;
	}
	public function get_shipping_tax() {
		return array_sum( $this->taxes );
	}
	public function set_taxes( $taxes ) {
		$this->taxes = $taxes;
	}
}

/**
 * Cart Rules: shipping. Rates go through the filters init() registers, in priority order.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CartRulesShippingTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/cart-rules-order-stubs.php';
		require_once __DIR__ . '/cart-rules-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-cart-rules.php';
		if ( ! class_exists( 'WC_Tax', false ) ) {
			// 6% on shipping.
			eval( 'class WC_Tax { public static function get_shipping_tax_rates() { return array(); } public static function calc_shipping_tax( $cost, $rates ) { return array( 1 => round( $cost * 0.06, 2 ) ); } }' );
		}
		eaa_stub_reset();
		eaa_cr_reset();
		Imagint_Cart_Rules::init();
		$GLOBALS['eaa_shop']['cart'] = array( array( 'data' => new EAA_Product( 100 ), 'quantity' => 1, 'product_id' => 1 ) );
	}

	private static function save( array ...$rules ) {
		$out = array();
		foreach ( $rules as $i => $rule ) {
			$out[] = array_merge( Imagint_Cart_Rules::blank_rule(), array( 'uid' => "r$i" ), $rule );
		}
		$GLOBALS['eaa_stub']['options'][ Imagint_Cart_Rules::OPTION ] = array( 'stack' => 'best', 'rules' => $out );
	}

	private static function free( array $over = array() ) {
		return array_merge( array( 'action' => 'free_shipping' ), $over );
	}

	private static function add( $amount ) {
		return array( 'action' => 'shipping_add', 'amount' => (string) $amount );
	}

	private static function hide( $mode, array $methods ) {
		return array( 'action' => 'hide_shipping', 'hide_mode' => $mode, 'hide_methods' => $methods );
	}

	private static function usual_rates() {
		return array( 'flat_rate:1' => 10.0, 'flat_rate:2' => 25.0, 'local_pickup:3' => 0.0 );
	}

	/** @return array rate id => EAA_Rate, after every woocommerce_package_rates filter. */
	private static function filtered( array $costs, $tax = 0.0 ) {
		$rates = array();
		foreach ( $costs as $id => $cost ) {
			$rates[ $id ] = new EAA_Rate( $id, $cost, $cost > 0 ? $tax : 0.0 );
		}
		$priority = $GLOBALS['eaa_shop']['priority']['woocommerce_package_rates'];
		$hooks    = $GLOBALS['eaa_shop']['hooks']['woocommerce_package_rates'];
		usort(
			$hooks,
			function ( $a, $b ) use ( $priority ) {
				return $priority[ $a[1] ] - $priority[ $b[1] ];
			}
		);
		foreach ( $hooks as $hook ) {
			$rates = call_user_func( $hook, $rates, array( 'destination' => array( 'country' => 'MY', 'state' => 'JHR', 'postcode' => '80000' ) ) );
		}
		return $rates;
	}

	private static function costs( array $rates ) {
		return array_map(
			function ( $rate ) {
				return $rate->get_cost();
			},
			$rates
		);
	}

	public function test_free_shipping_and_its_boundary() {
		self::save( self::free( array( 'min_subtotal' => '100' ) ) );
		$this->assertSame( array( 'flat_rate:1' => 0.0, 'flat_rate:2' => 0.0, 'local_pickup:3' => 0.0 ), self::costs( self::filtered( self::usual_rates(), 0.6 ) ) );
		$this->assertSame( array(), self::filtered( self::usual_rates(), 0.6 )['flat_rate:1']->taxes, 'no tax left on a free rate' );

		$GLOBALS['eaa_shop']['cart'][0]['data'] = new EAA_Product( 99.99 );
		$this->assertSame( self::usual_rates(), self::costs( self::filtered( self::usual_rates() ) ) );
	}

	public function test_free_shipping_for_one_method_leaves_the_others() {
		self::save( self::free( array( 'ship_methods' => array( 'flat_rate:1' ) ) ) );
		$this->assertSame( array( 'flat_rate:1' => 0.0, 'flat_rate:2' => 25.0, 'local_pickup:3' => 0.0 ), self::costs( self::filtered( self::usual_rates() ) ) );
	}

	public function test_extra_cost_skips_pickup_and_is_taxed_again() {
		self::save( self::add( 5 ), self::add( 2 ) );
		$rates = self::filtered( self::usual_rates(), 0.6 );
		$this->assertSame( array( 'flat_rate:1' => 17.0, 'flat_rate:2' => 32.0, 'local_pickup:3' => 0.0 ), self::costs( $rates ), 'two surcharges add up' );
		$this->assertSame( array( 1 => 1.02 ), $rates['flat_rate:1']->taxes );
	}

	public function test_free_beats_an_extra_cost() {
		self::save( self::add( 5 ), self::free() );
		$this->assertSame( 0.0, self::filtered( self::usual_rates() )['flat_rate:1']->get_cost() );
	}

	/** Pins CURRENT behaviour: a surcharge also lands on a Free Shipping method, and without tax. */
	public function test_an_extra_cost_also_charges_a_free_shipping_method() {
		self::save( self::add( 5 ) );
		$rate = self::filtered( array( 'free_shipping:4' => 0.0, 'flat_rate:1' => 10.0 ), 0.6 )['free_shipping:4'];
		$this->assertSame( 5.0, $rate->get_cost() );
		$this->assertSame( array(), $rate->taxes );
	}

	public function test_hide_removes_the_listed_method_or_type() {
		self::save( self::hide( 'hide', array( 'flat_rate:2' ) ) );
		$this->assertSame( array( 'flat_rate:1', 'local_pickup:3' ), array_keys( self::filtered( self::usual_rates() ) ) );
		self::save( self::hide( 'hide', array( 'flat_rate' ) ) );
		$this->assertSame( array( 'local_pickup:3' ), array_keys( self::filtered( self::usual_rates() ) ) );
	}

	public function test_only_keeps_the_listed_methods() {
		self::save( self::hide( 'only', array( 'local_pickup' ) ) );
		$this->assertSame( array( 'local_pickup:3' ), array_keys( self::filtered( self::usual_rates() ) ) );
	}

	public function test_the_customer_is_never_left_without_a_method() {
		self::save( self::hide( 'hide', array( 'flat_rate', 'local_pickup' ) ) );
		$this->assertCount( 3, self::filtered( self::usual_rates() ), 'hiding everything does nothing' );
		self::save( self::hide( 'only', array( 'free_shipping' ) ) );
		$this->assertCount( 3, self::filtered( self::usual_rates() ), 'the listed method is not offered' );
		self::save( self::hide( 'hide', array( 'flat_rate' ) ), self::hide( 'hide', array( 'local_pickup' ) ) );
		$this->assertSame( array( 'local_pickup:3' ), array_keys( self::filtered( self::usual_rates() ) ), 'two rules cannot empty the list together' );
	}

	/** "Show only free" finds the rate a free shipping rule made free, so hiding must run second. */
	public function test_hiding_runs_after_the_cost_changes() {
		$priority = $GLOBALS['eaa_shop']['priority']['woocommerce_package_rates'];
		$this->assertGreaterThan( $priority['apply_shipping'], $priority['hide_shipping'] );

		self::save( self::hide( 'only', array( '__free' ) ), self::free( array( 'ship_methods' => array( 'flat_rate:1' ) ) ) );
		$this->assertSame( array( 'flat_rate:1' ), array_keys( self::filtered( self::usual_rates() ) ), 'pickup does not count as free shipping' );

		self::save( self::hide( 'only', array( '__free' ) ), self::add( 5 ) );
		$this->assertCount( 2, self::filtered( array( 'free_shipping:4' => 0.0, 'flat_rate:1' => 10.0 ) ), 'once surcharged it is not free any more' );
	}
}
