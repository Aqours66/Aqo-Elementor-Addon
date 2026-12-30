<?php
use PHPUnit\Framework\TestCase;

/**
 * Cart Rules: who is buying and where to. Each test asks matches() with the context the shop would build.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CartRulesWhoWhereTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/cart-rules-order-stubs.php';
		require_once __DIR__ . '/cart-rules-history-stubs.php';
		require_once __DIR__ . '/cart-rules-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-cart-rules.php';
		eaa_stub_reset();
		eaa_cr_reset();
		$GLOBALS['eaa_shop']['cart'] = array( array( 'data' => new EAA_Product( 100 ), 'quantity' => 1, 'product_id' => 1 ) );
	}

	private static function call( $method, ...$args ) {
		$m = new ReflectionMethod( 'Imagint_Cart_Rules', $method );
		$m->setAccessible( true );
		return $m->invokeArgs( null, $args );
	}

	private static function rule( array $over ) {
		return array_merge( Imagint_Cart_Rules::blank_rule(), array( 'uid' => 'r1', 'amount' => '10' ), $over );
	}

	private static function save( array ...$rules ) {
		$GLOBALS['eaa_stub']['options'][ Imagint_Cart_Rules::OPTION ] = array( 'stack' => 'best', 'rules' => $rules );
	}

	/** Does a rule with these conditions match right now? */
	private static function fits( array $over ) {
		$rule = self::rule( $over );
		self::save( $rule );
		$p = new ReflectionProperty( 'Imagint_Cart_Rules', 'history_cache' );
		$p->setAccessible( true );
		$p->setValue( null, array() );
		return self::call( 'matches', $rule, self::call( 'context' ) );
	}

	private static function login( $role = 'customer' ) {
		$GLOBALS['eaa_cr']['user_id'] = 5;
		$GLOBALS['eaa_shop']['roles'] = array( $role );
	}

	/* ---------------- roles ---------------- */

	public function test_who_is_buying() {
		$wholesale = array( 'who' => 'roles', 'roles' => array( 'wholesale_customer' ) );
		$this->assertTrue( self::fits( array( 'who' => 'guest' ) ) );
		$this->assertFalse( self::fits( array( 'who' => 'logged_in' ) ) );
		$this->assertFalse( self::fits( $wholesale ) );

		self::login();
		$this->assertFalse( self::fits( array( 'who' => 'guest' ) ) );
		$this->assertTrue( self::fits( array( 'who' => 'logged_in' ) ) );
		$this->assertFalse( self::fits( $wholesale ) );

		$GLOBALS['eaa_shop']['roles'] = array( 'customer', 'wholesale_customer' );
		$this->assertTrue( self::fits( $wholesale ), 'one of several roles is enough' );
	}

	/* ---------------- user meta ---------------- */

	private static function meta( $op, $value = '' ) {
		return array( 'meta_key' => 'membership', 'meta_op' => $op, 'meta_value' => $value );
	}

	public function test_user_meta_values() {
		self::login();
		$GLOBALS['eaa_shop']['meta']['membership'] = ' Gold ';
		$this->assertTrue( self::fits( self::meta( 'is', 'silver, GOLD' ) ), 'case and spaces do not matter' );
		$this->assertFalse( self::fits( self::meta( 'is', 'gol' ) ), 'whole values only' );
		$this->assertFalse( self::fits( self::meta( 'is_not', 'gold' ) ) );
		$this->assertTrue( self::fits( self::meta( 'not_empty' ) ) );
		$this->assertFalse( self::fits( self::meta( 'empty' ) ) );

		$GLOBALS['eaa_shop']['meta']['membership'] = array( 'bronze', 'gold' );
		$this->assertTrue( self::fits( self::meta( 'is', 'gold' ) ), 'a list kept by a membership plugin' );
	}

	/** A guest has no meta, so "is not" and "empty" include every guest. */
	public function test_guests_and_user_meta() {
		$GLOBALS['eaa_shop']['meta']['membership'] = 'gold';
		$this->assertFalse( self::fits( self::meta( 'is', 'gold' ) ) );
		$this->assertFalse( self::fits( self::meta( 'not_empty' ) ) );
		$this->assertTrue( self::fits( self::meta( 'is_not', 'gold' ) ) );
		$this->assertTrue( self::fits( self::meta( 'empty' ) ) );
	}

	/* ---------------- order history ---------------- */

	public function test_first_order_only() {
		$first = array( 'hist_max_orders' => '0' );
		self::login();
		$GLOBALS['eaa_history']['statuses'] = array( 'pending', 'failed', 'cancelled', 'refunded' );
		$this->assertTrue( self::fits( $first ), 'none of these is a previous order' );
		foreach ( array( 'processing', 'on-hold', 'completed' ) as $status ) {
			$GLOBALS['eaa_history']['statuses'] = array( $status );
			$this->assertFalse( self::fits( $first ), $status );
		}
	}

	/** Pins CURRENT behaviour: a returning customer who is logged out counts as new. */
	public function test_a_guest_always_counts_as_a_first_order() {
		$GLOBALS['eaa_history']['statuses'] = array( 'completed' );
		$this->assertTrue( self::fits( array( 'hist_max_orders' => '0' ) ) );
		$this->assertFalse( self::fits( array( 'hist_min_orders' => '1' ) ) );
	}

	public function test_previous_orders_and_lifetime_spend_boundaries() {
		self::login();
		$GLOBALS['eaa_history']['statuses'] = array( 'completed', 'completed' );
		$this->assertTrue( self::fits( array( 'hist_min_orders' => '2' ) ) );
		$this->assertFalse( self::fits( array( 'hist_min_orders' => '3' ) ) );

		$GLOBALS['eaa_history']['spent'] = 999.99;
		$this->assertFalse( self::fits( array( 'hist_min_spent' => '1000' ) ) );
		$this->assertTrue( self::fits( array( 'hist_max_spent' => '999.99' ) ) );
		$GLOBALS['eaa_history']['spent'] = 1000;
		$this->assertTrue( self::fits( array( 'hist_min_spent' => '1000' ) ) );
		$this->assertFalse( self::fits( array( 'hist_max_spent' => '999.99' ) ) );
	}

	/* ---------------- coupons in the cart ---------------- */

	public function test_coupons_in_the_cart() {
		$with    = array( 'cart_coupons' => array( 'raya10' ) );
		$without = $with + array( 'cart_coupon_mode' => 'without' );
		$any     = array( 'cart_coupons' => array( '*' ) );
		$this->assertFalse( self::fits( $with ) );
		$this->assertTrue( self::fits( $without ) );
		$this->assertFalse( self::fits( $any ) );

		$GLOBALS['eaa_shop']['applied'] = array( 'RAYA10' );
		$this->assertTrue( self::fits( $with ) );
		$this->assertFalse( self::fits( $without ) );
		$this->assertTrue( self::fits( $any ) );

		$GLOBALS['eaa_shop']['applied'] = array( 'other' );
		$this->assertFalse( self::fits( $with ) );
		$this->assertTrue( self::fits( $without ) );
		$this->assertTrue( self::fits( $any ) );
	}

	/* ---------------- payment method ---------------- */

	public function test_payment_method() {
		$fpx = array( 'payment_methods' => array( 'fpx' ) );
		$this->assertFalse( self::fits( $fpx ), 'nothing picked yet' );
		WC()->session->set( 'chosen_payment_method', 'cod' );
		$this->assertFalse( self::fits( $fpx ) );
		WC()->session->set( 'chosen_payment_method', 'fpx' );
		$this->assertTrue( self::fits( $fpx ) );

		$_POST['payment_method'] = 'cod';
		$this->assertFalse( self::fits( $fpx ), 'the posted method is newer than the session' );
	}

	public function test_a_hidden_payment_method_earns_nothing() {
		$cod  = self::rule( array( 'payment_methods' => array( 'cod' ) ) );
		$hide = self::rule( array( 'uid' => 'r2', 'action' => 'hide_payment', 'hide_pay_methods' => array( 'cod' ), 'min_subtotal' => '500' ) );
		self::save( $cod, $hide );
		WC()->session->set( 'chosen_payment_method', 'cod' );
		$this->assertTrue( self::call( 'matches', $cod, self::call( 'context' ) ) );

		$GLOBALS['eaa_shop']['cart'][0]['data'] = new EAA_Product( 500 );
		$this->assertFalse( self::call( 'matches', $cod, self::call( 'context' ) ), 'COD is hidden from RM500' );
	}

	/* ---------------- postcodes ---------------- */

	public function postcode_cases() {
		return array(
			array( '88000', '88000', true ),
			array( '88000', '88001', false ),
			array( '88000-91999', '87999', false ),
			array( '88000-91999', '88000', true ),
			array( '88000-91999', '91999', true ),
			array( '88000-91999', '92000', false ),
			array( '91999-88000', '90000', true ),
			array( '05000-09999', '05000', true ),
			array( '88000-91999', 'AB123', false ),
			array( '88*', '88000', true ),
			array( '88*', '87999', false ),
			array( '88*', '18800', false ),
			array( '50000, 88*', '88450', true ),
			array( '88000-91999', '', false ),
		);
	}

	/**
	 * @dataProvider postcode_cases
	 */
	public function test_postcode_matches( $list, $postcode, $expected ) {
		$this->assertSame( $expected, self::call( 'postcode_matches', $list, $postcode ) );
	}

	/* ---------------- saving ---------------- */

	private static function saved( array $raw ) {
		return Imagint_Cart_Rules::clean_rule( $raw + array( 'name' => 'A', 'amount' => '10' ) );
	}

	public function test_saving_reads_typed_postcodes_and_coupon_codes() {
		$this->assertSame( '88000-91999, 87*', self::saved( array( 'postcodes' => "88000 \u{2013} 91999\n87*" ) )['postcodes'] );
		$this->assertSame( array( 'raya10', '*' ), self::saved( array( 'cart_coupons' => 'RAYA10, *' ) )['cart_coupons'] );
	}

	/** Pins CURRENT behaviour, and it is risky: an entry that cannot be read leaves the rule open to everyone. */
	public function test_unreadable_postcodes_leave_no_postcode_condition() {
		$this->assertSame( '', self::saved( array( 'postcodes' => '88**' ) )['postcodes'] );
	}

	/** Pins CURRENT behaviour, and it is risky: if the chosen role is gone, the rule becomes "anyone". */
	public function test_a_role_that_no_longer_exists_opens_the_rule_to_everyone() {
		$rule = self::saved( array( 'who' => 'roles', 'roles' => array( 'removed_role' ) ) );
		$this->assertSame( 'all', $rule['who'] );
		$this->assertSame( array(), $rule['roles'] );
	}
}
