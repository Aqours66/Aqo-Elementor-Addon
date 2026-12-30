<?php
use PHPUnit\Framework\TestCase;

/**
 * Mini Cart free-shipping bar, the numbers it is built from (includes/class-mini-cart-fragments.php).
 *
 * The bar itself is drawn from these numbers: the cart total before and after coupons, the minimum
 * order of the shop's Free Shipping method, whether the cart needs shipping at all, and whether a
 * coupon already gives free shipping. If one of them is wrong the bar tells a customer they are RM20
 * away when they are not. The bar's own arithmetic (percent, amount left) is tested in
 * tests/js/mini-cart-bar.test.js, because the script redraws it after every cart change.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class MiniCartFreeShippingTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/shop-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-mini-cart-fragments.php';
		eaa_stub_reset();
		eaa_s_reset();
	}

	private static function free( $requires, $min ) {
		return new Eaa_S_Method( 'free_shipping', array( 'requires' => $requires, 'min_amount' => $min ) );
	}

	/* ================================================================
	 * fs_values(): the cart numbers
	 * ============================================================== */

	public function test_without_a_cart_the_numbers_are_empty_and_nothing_is_unlocked() {
		eaa_s_cart( null );
		$this->assertSame(
			array( 'subtotal' => 0.0, 'net' => 0.0, 'auto' => 0.0, 'count' => 0, 'needs' => true, 'coupon' => false ),
			Mini_Cart_Fragments::fs_values()
		);
	}

	public function test_the_total_after_coupons_is_the_subtotal_minus_the_discount() {
		eaa_s_cart( array( 'displayed_subtotal' => 120.5, 'discount' => 20, 'discount_tax' => 3, 'count' => 4 ) );

		// Prices shown without tax: the tax part of the discount is not part of what is compared.
		$GLOBALS['eaa_stub']['options']['woocommerce_tax_display_cart'] = 'excl';
		$v = Mini_Cart_Fragments::fs_values();
		$this->assertEqualsWithDelta( 120.5, $v['subtotal'], 0.0001 );
		$this->assertEqualsWithDelta( 100.5, $v['net'], 0.0001 );
		$this->assertSame( 4, $v['count'] );

		// Prices shown with tax: the discount includes its tax, so the numbers stay on the same footing.
		$GLOBALS['eaa_stub']['options']['woocommerce_tax_display_cart'] = 'incl';
		$v = Mini_Cart_Fragments::fs_values();
		$this->assertEqualsWithDelta( 97.5, $v['net'], 0.0001 );
	}

	public function test_the_numbers_never_go_below_zero() {
		eaa_s_cart( array( 'displayed_subtotal' => 10, 'discount' => 50 ) );
		$v = Mini_Cart_Fragments::fs_values();
		$this->assertEqualsWithDelta( 10, $v['subtotal'], 0.0001 );
		$this->assertEqualsWithDelta( 0, $v['net'], 0.0001, 'a coupon bigger than the cart' );

		eaa_s_cart( array( 'displayed_subtotal' => -5 ) );
		$this->assertEqualsWithDelta( 0, Mini_Cart_Fragments::fs_values()['subtotal'], 0.0001 );
	}

	public function test_a_cart_of_virtual_items_does_not_need_shipping() {
		eaa_s_cart( array( 'displayed_subtotal' => 80, 'needs_shipping' => false ) );
		$this->assertFalse( Mini_Cart_Fragments::fs_values()['needs'] );

		eaa_s_cart( array( 'displayed_subtotal' => 80, 'needs_shipping' => true ) );
		$this->assertTrue( Mini_Cart_Fragments::fs_values()['needs'] );
	}

	public function test_a_free_shipping_coupon_is_noticed() {
		eaa_s_cart( array( 'coupons' => array( 'a' => new Eaa_S_Coupon( false ), 'b' => 'not an object' ) ) );
		$this->assertFalse( Mini_Cart_Fragments::fs_values()['coupon'] );

		eaa_s_cart( array( 'coupons' => array( 'a' => new Eaa_S_Coupon( false ), 'b' => new Eaa_S_Coupon( true ) ) ) );
		$this->assertTrue( Mini_Cart_Fragments::fs_values()['coupon'] );
	}

	public function test_the_automatic_amount_comes_from_the_shipping_zone() {
		eaa_s_cart( array( 'displayed_subtotal' => 50 ) );
		eaa_s_zone( array( self::free( 'min_amount', '100' ) ) );
		$this->assertSame( 100.0, Mini_Cart_Fragments::fs_values()['auto'] );
	}

	/* ================================================================
	 * auto_threshold(): the minimum order of the Free Shipping method
	 * ============================================================== */

	public function test_the_threshold_is_the_minimum_amount_of_the_free_shipping_method() {
		eaa_s_cart( array() );
		eaa_s_zone( array( self::free( 'min_amount', '100' ) ) );
		$this->assertSame( 100.0, Mini_Cart_Fragments::auto_threshold() );
	}

	public function test_the_lowest_minimum_wins_when_there_are_several() {
		eaa_s_cart( array() );
		eaa_s_zone( array( self::free( 'min_amount', '150' ), self::free( 'min_amount', '80.5' ), self::free( 'min_amount', '120' ) ) );
		$this->assertSame( 80.5, Mini_Cart_Fragments::auto_threshold() );
	}

	public function test_free_shipping_that_needs_a_minimum_alongside_a_coupon_still_counts() {
		eaa_s_cart( array() );
		foreach ( array( 'min_amount', 'either', 'both' ) as $requires ) {
			eaa_s_zone( array( self::free( $requires, '90' ) ) );
			$this->assertSame( 90.0, Mini_Cart_Fragments::auto_threshold(), $requires );
		}
	}

	public function test_a_method_with_no_real_minimum_gives_no_threshold() {
		eaa_s_cart( array() );

		// Free for everyone, free with a coupon only, or a minimum of 0: there is no amount to reach.
		foreach ( array( array( '', '100' ), array( 'coupon', '100' ), array( 'min_amount', '0' ), array( 'min_amount', '' ), array( 'min_amount', 'abc' ) ) as $case ) {
			eaa_s_zone( array( self::free( $case[0], $case[1] ) ) );
			$this->assertSame( 0.0, Mini_Cart_Fragments::auto_threshold(), implode( ' / ', $case ) );
		}
	}

	public function test_other_shipping_methods_are_ignored() {
		eaa_s_cart( array() );
		eaa_s_zone( array( new Eaa_S_Method( 'flat_rate', array( 'requires' => 'min_amount', 'min_amount' => '50' ) ), self::free( 'min_amount', '200' ) ) );
		$this->assertSame( 200.0, Mini_Cart_Fragments::auto_threshold() );
	}

	public function test_no_threshold_without_a_zone_a_package_or_a_cart() {
		eaa_s_cart( array() );
		$GLOBALS['eaa_s']['zone'] = null;
		$this->assertSame( 0.0, Mini_Cart_Fragments::auto_threshold(), 'no shipping zone matches' );

		eaa_s_cart( array( 'packages' => array() ) );
		eaa_s_zone( array( self::free( 'min_amount', '100' ) ) );
		$this->assertSame( 0.0, Mini_Cart_Fragments::auto_threshold(), 'nothing to ship' );

		eaa_s_cart( null );
		$this->assertSame( 0.0, Mini_Cart_Fragments::auto_threshold() );
	}

	/* ================================================================
	 * What the page and the cart fragment carry
	 * ============================================================== */

	public function test_the_hidden_element_carries_the_numbers_for_the_script() {
		eaa_s_cart( array( 'displayed_subtotal' => 120.5, 'discount' => 20, 'count' => 3, 'needs_shipping' => true, 'coupons' => array( new Eaa_S_Coupon( true ) ) ) );
		eaa_s_zone( array( self::free( 'min_amount', '150' ) ) );
		$GLOBALS['eaa_stub']['options']['woocommerce_tax_display_cart'] = 'excl';

		$html = Mini_Cart_Fragments::fs_data_html();
		foreach ( array( 'data-subtotal="120.5"', 'data-net="100.5"', 'data-auto="150"', 'data-count="3"', 'data-needs="1"', 'data-coupon="1"' ) as $part ) {
			$this->assertStringContainsString( $part, $html );
		}
		$this->assertStringContainsString( 'class="imagint-mc__fs-data"', $html, 'the script and the fragment find it by this class' );
	}

	public function test_the_hidden_element_says_zero_when_a_flag_is_off() {
		eaa_s_cart( array( 'needs_shipping' => false ) );
		$html = Mini_Cart_Fragments::fs_data_html();
		$this->assertStringContainsString( 'data-needs="0"', $html );
		$this->assertStringContainsString( 'data-coupon="0"', $html );
		$this->assertStringContainsString( 'data-count="0"', $html );
	}

	public function test_the_cart_fragment_replaces_the_count_the_total_and_the_numbers() {
		eaa_s_cart( array( 'displayed_subtotal' => 30, 'count' => 2 ) );
		$out = Mini_Cart_Fragments::fragments( array( 'div.keep-me' => '<div>x</div>' ) );

		$this->assertSame( '<div>x</div>', $out['div.keep-me'], 'other plugins\' fragments stay' );
		$this->assertStringContainsString( 'data-count="2"', $out['span.imagint-mc__count'] );
		$this->assertStringNotContainsString( 'is-empty', $out['span.imagint-mc__count'] );
		$this->assertStringContainsString( 'RM 30', $out['span.imagint-mc__total'] );
		$this->assertStringContainsString( 'data-subtotal="30"', $out['span.imagint-mc__fs-data'] );
	}

	public function test_an_empty_cart_marks_the_count_as_empty() {
		eaa_s_cart( array( 'count' => 0 ) );
		$this->assertStringContainsString( 'is-empty', Mini_Cart_Fragments::count_html() );
	}
}
