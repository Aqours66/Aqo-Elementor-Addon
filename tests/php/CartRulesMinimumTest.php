<?php
use PHPUnit\Framework\TestCase;

/**
 * Cart Rules: minimum order (block_minimum). A wrong boundary here stops real sales, so these go through
 * context() with a cart as WooCommerce holds it, not through a hand-made context.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CartRulesMinimumTest extends TestCase {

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

	private static function min_amount( $min, array $over = array() ) {
		return array_merge( array( 'action' => 'block_minimum', 'block_by' => 'amount', 'block_min' => (string) $min ), $over );
	}

	private static function min_qty( $min, array $over = array() ) {
		return array_merge( array( 'action' => 'block_minimum', 'block_by' => 'qty', 'block_min' => (string) $min ), $over );
	}

	/** One cart item. $coupon_off is what WooCommerce coupons take off this line. */
	private static function item( $price, $qty = 1, $coupon_off = 0.0, $tax_rate = 0.0 ) {
		$sub = $price * $qty;
		return array(
			'data'              => new EAA_Product( $price, $tax_rate ),
			'quantity'          => $qty,
			'product_id'        => 1,
			'line_subtotal'     => $sub,
			'line_total'        => $sub - $coupon_off,
			'line_subtotal_tax' => $sub * $tax_rate,
			'line_tax'          => ( $sub - $coupon_off ) * $tax_rate,
		);
	}

	private static function failures( array ...$items ) {
		$GLOBALS['eaa_shop']['cart'] = $items;
		$m = new ReflectionMethod( 'Imagint_Cart_Rules', 'minimum_failures' );
		$m->setAccessible( true );
		return $m->invoke( null );
	}

	private static function login( $role ) {
		$GLOBALS['eaa_cr']['user_id'] = 5;
		$GLOBALS['eaa_shop']['roles'] = array( $role );
	}

	/* ---------------- amount ---------------- */

	public function test_amount_boundary() {
		self::save( self::min_amount( 100 ) );
		$this->assertCount( 1, self::failures( self::item( 99.99 ) ), 'one sen short' );
		$this->assertSame( array(), self::failures( self::item( 100 ) ), 'exactly the minimum passes' );
		$this->assertSame( array(), self::failures( self::item( 100.01 ) ) );
	}

	public function test_amounts_that_add_up_with_float_error_still_pass() {
		self::save( self::min_amount( 0.3 ) );
		$this->assertSame( array(), self::failures( self::item( 0.1 ), self::item( 0.2 ) ) );
	}

	public function test_the_message_says_what_is_missing() {
		self::save( self::min_amount( 100 ) );
		$this->assertSame( 'The minimum order is RM100.00. Add RM0.01 more to check out.', self::failures( self::item( 99.99 ) )[0]['message'] );

		self::save( self::min_amount( 100, array( 'block_message' => '{current} of {minimum}, {missing} to go' ) ) );
		$this->assertSame( 'RM60.00 of RM100.00, RM40.00 to go', self::failures( self::item( 60 ) )[0]['message'] );
	}

	public function test_tax_follows_what_the_cart_shows() {
		self::save( self::min_amount( 100 ) );
		$item = self::item( 95, 1, 0, 0.06 ); // RM95.00 without tax, RM100.70 with.

		$this->assertCount( 1, self::failures( $item ), 'cart shows prices without tax' );
		$GLOBALS['eaa_stub']['options']['woocommerce_tax_display_cart'] = 'incl';
		$this->assertSame( array(), self::failures( $item ), 'cart shows prices with tax' );
	}

	public function test_an_empty_cart_and_a_zero_minimum_block_nothing() {
		self::save( self::min_amount( 100 ) );
		$this->assertSame( array(), self::failures() );
		self::save( self::min_amount( 0 ) );
		$this->assertSame( array(), self::failures( self::item( 1 ) ) );
	}

	public function test_a_free_gift_counts_for_neither_amount_nor_pieces() {
		self::save( self::min_amount( 100 ), self::min_qty( 2 ) );
		$gift = array_merge( self::item( 50 ), array( 'imagint_gift' => 'r9' ) );
		$this->assertCount( 2, self::failures( self::item( 60 ), $gift ) );
	}

	/* ---------------- pieces ---------------- */

	public function test_pieces_boundary_counts_all_lines_together() {
		self::save( self::min_qty( 6 ) );
		$short = self::failures( self::item( 500, 3 ), self::item( 500, 2 ) );
		$this->assertCount( 1, $short, 'a high value does not help a pieces minimum' );
		$this->assertSame( '1 piece', $short[0]['missing_text'] );
		$this->assertSame( array(), self::failures( self::item( 1, 3 ), self::item( 1, 3 ) ) );
	}

	public function test_amount_and_pieces_minimums_are_both_reported() {
		self::save( self::min_amount( 100 ), self::min_qty( 6 ) );
		$this->assertSame( array( 'amount', 'qty' ), array_column( self::failures( self::item( 10, 2 ) ), 'by' ) );
	}

	/* ---------------- before / after discounts ---------------- */

	public function test_before_basis_ignores_coupons() {
		self::save( self::min_amount( 100 ) );
		$this->assertSame( array(), self::failures( self::item( 120, 1, 30 ) ) );
	}

	public function test_after_basis_takes_coupons_off() {
		self::save( self::min_amount( 100, array( 'block_basis' => 'after' ) ) );
		$this->assertSame( 'RM90.00', self::failures( self::item( 120, 1, 30 ) )[0]['current_text'] );
		$this->assertSame( array(), self::failures( self::item( 130, 1, 30 ) ), 'exactly RM100 after the coupon' );
		$this->assertCount( 1, self::failures( self::item( 129.99, 1, 30 ) ) );
	}

	public function test_after_basis_takes_rule_discounts_off_too() {
		self::save(
			self::min_amount( 180, array( 'block_basis' => 'after' ) ),
			array( 'action' => 'discount_percent', 'amount' => '10' )
		);
		$this->assertSame( array(), self::failures( self::item( 200 ) ), '200 - 20 = 180' );
		$this->assertCount( 1, self::failures( self::item( 199 ) ), '199 - 19.90 = 179.10' );
	}

	/**
	 * Pins CURRENT behaviour, which may not be what a shop owner expects: a discount that itself counts its
	 * total after discounts is NOT taken off for the minimum. The customer pays RM94.50 and still passes RM100.
	 */
	public function test_after_basis_does_not_see_discounts_that_count_after_discounts() {
		self::save(
			self::min_amount( 100, array( 'block_basis' => 'after' ) ),
			array( 'action' => 'discount_percent', 'amount' => '10', 'min_subtotal' => '50', 'total_basis' => 'after' )
		);
		$this->assertSame( array(), self::failures( self::item( 105 ) ) );
	}

	/* ---------------- wholesale role ---------------- */

	private static function two_minimums( $general, $wholesale ) {
		self::save(
			self::min_amount( $general ),
			self::min_amount( $wholesale, array( 'who' => 'roles', 'roles' => array( 'wholesale_customer' ) ) )
		);
	}

	public function test_the_wholesale_minimum_is_only_for_wholesale() {
		self::two_minimums( 100, 500 );
		$this->assertSame( array(), self::failures( self::item( 300 ) ), 'guest' );
		self::login( 'customer' );
		$this->assertSame( array(), self::failures( self::item( 300 ) ), 'retail account' );
		self::login( 'wholesale_customer' );
		$this->assertSame( 500.0, self::failures( self::item( 300 ) )[0]['min'] );
		$this->assertSame( array(), self::failures( self::item( 500 ) ) );
	}

	public function test_only_the_biggest_minimum_is_reported() {
		self::two_minimums( 100, 500 );
		self::login( 'wholesale_customer' );
		$fails = self::failures( self::item( 50 ) );
		$this->assertCount( 1, $fails );
		$this->assertSame( 500.0, $fails[0]['min'] );
	}

	/** A role rule cannot LOWER the minimum: the general rule still applies to wholesale accounts. */
	public function test_a_lower_wholesale_minimum_does_not_override_the_general_one() {
		self::two_minimums( 500, 100 );
		self::login( 'wholesale_customer' );
		$this->assertSame( 500.0, self::failures( self::item( 200 ) )[0]['min'] );
	}

	/* ---------------- the places that actually stop checkout ---------------- */

	public function test_every_checkout_path_is_hooked() {
		Imagint_Cart_Rules::init();
		$hooks = $GLOBALS['eaa_shop']['hooks'];
		foreach ( array(
			'woocommerce_check_cart_items'            => 'check_minimum_notice',
			'woocommerce_store_api_cart_errors'       => 'minimum_store_api_errors',
			'woocommerce_after_checkout_validation'   => 'minimum_checkout_validation',
			'woocommerce_proceed_to_checkout'         => 'maybe_remove_checkout_button',
		) as $hook => $method ) {
			$this->assertContains( array( 'Imagint_Cart_Rules', $method ), $hooks[ $hook ], $hook );
		}
	}

	public function test_classic_and_block_checkout_get_the_error_only_under_the_minimum() {
		self::save( self::min_amount( 100 ) );
		foreach ( array( '99.99' => 1, '100' => 0 ) as $price => $count ) {
			$GLOBALS['eaa_shop']['cart']    = array( self::item( (float) $price ) );
			$GLOBALS['eaa_shop']['notices'] = array();

			$block = new WP_Error();
			Imagint_Cart_Rules::minimum_store_api_errors( $block );
			$this->assertCount( $count, $block->get_error_messages(), "block checkout, RM$price" );

			$classic = new WP_Error();
			Imagint_Cart_Rules::minimum_checkout_validation( array(), $classic );
			$this->assertCount( $count, $classic->get_error_messages(), "classic checkout, RM$price" );

			Imagint_Cart_Rules::check_minimum_notice();
			Imagint_Cart_Rules::check_minimum_notice();
			$this->assertCount( $count, $GLOBALS['eaa_shop']['notices'], 'never shown twice' );
		}
	}

	public function test_the_checkout_button_is_removed_only_under_the_minimum() {
		self::save( self::min_amount( 100 ) );
		$GLOBALS['eaa_shop']['cart'] = array( self::item( 100 ) );
		Imagint_Cart_Rules::maybe_remove_checkout_button();
		$this->assertSame( array(), $GLOBALS['eaa_shop']['removed'] );

		$GLOBALS['eaa_shop']['cart'] = array( self::item( 99.99 ) );
		Imagint_Cart_Rules::maybe_remove_checkout_button();
		$this->assertSame( array( 'woocommerce_button_proceed_to_checkout' ), $GLOBALS['eaa_shop']['removed'] );
	}
}
