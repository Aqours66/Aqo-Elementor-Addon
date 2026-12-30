<?php
use PHPUnit\Framework\TestCase;

/**
 * Cart Rules: order bump. Added only when the rule matches, priced by the rule, removed when it stops matching.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class OrderBumpTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/cart-rules-order-stubs.php';
		require_once __DIR__ . '/cart-rules-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-cart-rules.php';
		eaa_stub_reset();
		eaa_cr_reset();
		$rule = array_merge(
			Imagint_Cart_Rules::blank_rule(),
			array( 'uid' => 'bump1', 'action' => 'order_bump', 'bump_product' => '99', 'bump_price' => '9', 'min_subtotal' => '100' )
		);
		$GLOBALS['eaa_stub']['options'][ Imagint_Cart_Rules::OPTION ] = array( 'stack' => 'best', 'rules' => array( $rule ) );
	}

	private static function cart( $value ) {
		$GLOBALS['eaa_shop']['cart'] = array(
			'main' => array( 'data' => new EAA_Product( $value ), 'quantity' => 1, 'product_id' => 1 ),
		);
	}

	private static function tick( $uid, $on = true ) {
		$method = new ReflectionMethod( Imagint_Cart_Rules::class, 'set_bump' );
		$method->setAccessible( true );
		return $method->invoke( null, $uid, $on );
	}

	private static function bump_lines() {
		return array_values( array_filter( WC()->cart->get_cart(), function ( $item ) {
			return ! empty( $item['imagint_bump'] );
		} ) );
	}

	public function test_ticking_adds_one_line_at_the_rule_price() {
		self::cart( 150 );
		$this->assertTrue( self::tick( 'bump1' ) );
		self::tick( 'bump1' );
		Imagint_Cart_Rules::price_bumps( WC()->cart );

		$lines = self::bump_lines();
		$this->assertCount( 1, $lines );
		$this->assertSame( 9.0, $lines[0]['data']->price );
	}

	public function test_cannot_be_added_when_the_rule_does_not_match() {
		self::cart( 50 );
		$this->assertFalse( self::tick( 'bump1' ) );
		$this->assertCount( 0, self::bump_lines() );
	}

	public function test_removed_when_the_cart_stops_matching_and_it_does_not_count_itself() {
		self::cart( 150 );
		self::tick( 'bump1' );
		// The bump line is worth 50 here: 60 + 50 must still be under the 100 the rule asks for.
		$GLOBALS['eaa_shop']['cart']['main']['data'] = new EAA_Product( 60 );
		Imagint_Cart_Rules::sync_bumps( WC()->cart );
		$this->assertCount( 0, self::bump_lines() );
	}

	public function test_unticking_removes_it() {
		self::cart( 150 );
		self::tick( 'bump1' );
		self::tick( 'bump1', false );
		$this->assertCount( 0, self::bump_lines() );
	}
}
