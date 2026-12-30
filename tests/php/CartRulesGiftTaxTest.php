<?php
use PHPUnit\Framework\TestCase;

/**
 * Cart Rules: free gift and tax exempt. Both change what the customer pays without them asking.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CartRulesGiftTaxTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/cart-rules-order-stubs.php';
		require_once __DIR__ . '/cart-rules-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-cart-rules.php';
		eaa_stub_reset();
		eaa_cr_reset();
	}

	private static function save( array ...$rules ) {
		$out = array();
		foreach ( $rules as $i => $rule ) {
			$out[] = array_merge( Imagint_Cart_Rules::blank_rule(), array( 'uid' => "r$i" ), $rule );
		}
		$GLOBALS['eaa_stub']['options'][ Imagint_Cart_Rules::OPTION ] = array( 'stack' => 'best', 'rules' => $out );
	}

	private static function gift( array $over = array() ) {
		return array_merge( array( 'action' => 'free_gift', 'gift_product' => '99', 'gift_qty' => '1', 'min_subtotal' => '100' ), $over );
	}

	/** Replace what the customer buys; gift lines already in the cart stay. */
	private static function buy( $price, $qty = 1 ) {
		$gifts = array_filter(
			$GLOBALS['eaa_shop']['cart'],
			function ( $item ) {
				return ! empty( $item['imagint_gift'] );
			}
		);
		$GLOBALS['eaa_shop']['cart'] = $gifts;
		if ( $qty > 0 ) {
			$GLOBALS['eaa_shop']['cart']['paid'] = array( 'data' => new EAA_Product( $price ), 'quantity' => $qty, 'product_id' => 1 );
		}
	}

	/** Run the hook, then return the gift lines. */
	private static function sync() {
		Imagint_Cart_Rules::sync_gifts( WC()->cart );
		return array_values(
			array_filter(
				WC()->cart->get_cart(),
				function ( $item ) {
					return ! empty( $item['imagint_gift'] );
				}
			)
		);
	}

	/* ---------------- free gift ---------------- */

	public function test_the_gift_is_added_once_at_the_boundary() {
		self::save( self::gift() );
		self::buy( 99.99 );
		$this->assertCount( 0, self::sync() );
		self::buy( 100 );
		$this->assertCount( 1, self::sync() );
		$this->assertCount( 1, self::sync(), 'no second gift on the next recalculation' );
	}

	public function test_the_gift_does_not_help_its_own_total_and_is_removed() {
		self::save( self::gift() );
		self::buy( 100 );
		self::sync();
		self::buy( 99.99 ); // The gift is worth RM50 before it is priced at 0.
		$this->assertCount( 0, self::sync() );
	}

	public function test_the_gift_does_not_count_as_a_piece() {
		self::save( self::gift( array( 'min_subtotal' => '', 'min_qty' => '2' ) ) );
		self::buy( 10, 2 );
		$this->assertCount( 1, self::sync() );
		self::buy( 10, 1 );
		$this->assertCount( 0, self::sync() );
	}

	public function test_the_gift_does_not_satisfy_a_product_condition() {
		self::save( self::gift( array( 'min_subtotal' => '', 'products' => array( 99 ) ) ) );
		self::buy( 500 );
		$GLOBALS['eaa_shop']['cart']['old'] = array( 'data' => new EAA_Product( 50 ), 'quantity' => 1, 'product_id' => 99, 'imagint_gift' => 'g0-99' );
		$this->assertCount( 0, self::sync() );
	}

	public function test_the_gift_goes_when_it_is_all_that_is_left() {
		self::save( self::gift( array( 'min_subtotal' => '' ) ) );
		self::buy( 10 );
		$this->assertCount( 1, self::sync() );
		self::buy( 0, 0 );
		$this->assertCount( 0, self::sync() );
	}

	public function test_the_gift_goes_when_the_rule_is_switched_off_deleted_or_over() {
		foreach ( array( array( self::gift( array( 'enabled' => false ) ) ), array(), array( self::gift( array( 'date_to' => '2026-12-11' ) ) ) ) as $after ) {
			self::save( self::gift() );
			self::buy( 100 );
			$this->assertCount( 1, self::sync() );
			self::save( ...$after ); // The test clock says 2026-12-12.
			$this->assertCount( 0, self::sync() );
		}
	}

	public function test_the_gift_goes_when_out_of_stock() {
		self::save( self::gift() );
		self::buy( 100 );
		self::sync();
		$GLOBALS['eaa_shop']['gift_stock'] = 0;
		$this->assertCount( 0, self::sync() );
	}

	public function test_the_gift_is_free_and_its_quantity_cannot_be_changed() {
		self::save( self::gift( array( 'gift_qty' => '2' ) ) );
		self::buy( 100 );
		self::sync();
		$key                                              = 'gift1';
		$GLOBALS['eaa_shop']['cart'][ $key ]['quantity'] = 5;
		$this->assertSame( 2, self::sync()[0]['quantity'] );

		Imagint_Cart_Rules::price_gifts( WC()->cart );
		$this->assertSame( 0, WC()->cart->get_cart_item( $key )['data']->price );
		$this->assertSame( 100, WC()->cart->get_cart_item( 'paid' )['data']->price, 'paid items keep their price' );
		$this->assertSame( '', Imagint_Cart_Rules::gift_remove_link( 'x', $key ) );
		$this->assertFalse( Imagint_Cart_Rules::gift_editable( true, null, WC()->cart->get_cart_item( $key ) ) );
	}

	/* ---------------- tax exempt ---------------- */

	private static function exempt_rule( array $over = array() ) {
		return array_merge( array( 'action' => 'tax_exempt', 'who' => 'roles', 'roles' => array( 'b2b' ) ), $over );
	}

	private static function login( $role ) {
		$GLOBALS['eaa_cr']['user_id'] = $role ? 5 : 0;
		$GLOBALS['eaa_shop']['roles'] = $role ? array( $role ) : array();
	}

	private static function exempt() {
		Imagint_Cart_Rules::sync_tax_exempt();
		return WC()->customer->get_is_vat_exempt();
	}

	public function test_a_rule_without_a_customer_condition_exempts_nobody() {
		$loose = array(
			'everyone'                 => array( 'who' => 'all', 'roles' => array() ),
			'any logged in customer'   => array( 'who' => 'logged_in', 'roles' => array() ),
			'no role picked'           => array( 'roles' => array() ),
			'meta "is not"'            => array( 'who' => 'all', 'meta_key' => 'group', 'meta_op' => 'is_not', 'meta_value' => 'retail' ),
			'meta "empty"'             => array( 'who' => 'all', 'meta_key' => 'group', 'meta_op' => 'empty' ),
			'meta "is" with no value'  => array( 'who' => 'all', 'meta_key' => 'group', 'meta_op' => 'is', 'meta_value' => ' ' ),
		);
		self::buy( 100 );
		self::login( 'customer' );
		foreach ( $loose as $label => $over ) {
			self::save( self::exempt_rule( $over ) );
			$this->assertFalse( self::exempt(), $label );
		}
	}

	public function test_only_the_chosen_role_is_exempt_and_it_is_switched_off_again() {
		self::save( self::exempt_rule() );
		self::buy( 100 );
		$this->assertFalse( self::exempt(), 'guest' );
		self::login( 'customer' );
		$this->assertFalse( self::exempt() );
		self::login( 'b2b' );
		$this->assertTrue( self::exempt() );
		self::login( 'customer' );
		$this->assertFalse( self::exempt() );
	}

	public function test_the_exemption_ends_when_the_condition_or_the_rule_does() {
		self::login( 'b2b' );
		self::save( self::exempt_rule( array( 'min_subtotal' => '100' ) ) );
		self::buy( 100 );
		$this->assertTrue( self::exempt() );
		self::buy( 99.99 );
		$this->assertFalse( self::exempt() );
		self::buy( 100 );
		$this->assertTrue( self::exempt() );
		self::save();
		$this->assertFalse( self::exempt() );
	}

	public function test_a_user_meta_group_can_be_exempt() {
		self::save( self::exempt_rule( array( 'who' => 'all', 'roles' => array(), 'meta_key' => 'group', 'meta_op' => 'is', 'meta_value' => 'b2b' ) ) );
		self::buy( 100 );
		self::login( 'customer' );
		$this->assertFalse( self::exempt() );
		$GLOBALS['eaa_shop']['meta']['group'] = 'B2B';
		$this->assertTrue( self::exempt() );
	}

	public function test_an_exemption_from_another_plugin_is_left_alone() {
		self::save( self::exempt_rule() );
		self::buy( 100 );
		WC()->customer->set_is_vat_exempt( true );
		self::login( 'customer' );
		$this->assertTrue( self::exempt(), 'the rule does not match, but it did not switch this on' );
		self::login( 'b2b' );
		self::exempt();
		self::login( 'customer' );
		$this->assertTrue( self::exempt() );
	}
}
