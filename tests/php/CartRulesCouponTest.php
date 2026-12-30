<?php
use PHPUnit\Framework\TestCase;

/**
 * Cart Rules: coupon for the next order. One coupon per rule per order, created at the right status.
 *
 * Orders are fired through the hooks init() registers, and wc_get_order() returns only what was save()d.
 * Two requests running at the very same moment are NOT covered: that needs a real database.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CartRulesCouponTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/cart-rules-order-stubs.php';
		require_once __DIR__ . '/cart-rules-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-cart-rules.php';
		eaa_stub_reset();
		eaa_cr_reset();
		Imagint_Cart_Rules::init();
	}

	private static function rule( array $over = array() ) {
		return array_merge(
			Imagint_Cart_Rules::blank_rule(),
			array( 'uid' => 'thanks', 'name' => 'Thanks', 'action' => 'coupon', 'coupon_type' => 'fixed', 'coupon_amount' => '20', 'min_subtotal' => '300' ),
			$over
		);
	}

	private static function save( array ...$rules ) {
		$GLOBALS['eaa_stub']['options'][ Imagint_Cart_Rules::OPTION ] = array( 'stack' => 'best', 'rules' => $rules );
	}

	/** Check out a cart of this value: the order remembers the coupon rules it qualified for. */
	private static function checkout( $total = 300, $id = 10 ) {
		$GLOBALS['eaa_shop']['cart'] = array(
			array( 'data' => new EAA_Product( $total ), 'quantity' => 1, 'product_id' => 1 ),
		);
		$order = new EAA_Order( $id );
		Imagint_Cart_Rules::remember_coupon_rules( $order, array() );
		$order->save();
		return $order;
	}

	/** WooCommerce changes the status: save it, then run whatever is hooked to that status. */
	private static function move_to( $status, $id = 10 ) {
		$order         = wc_get_order( $id );
		$order->status = $status;
		$order->save();
		$hook = "woocommerce_order_status_$status";
		foreach ( isset( $GLOBALS['eaa_shop']['hooks'][ $hook ] ) ? $GLOBALS['eaa_shop']['hooks'][ $hook ] : array() as $callback ) {
			call_user_func( $callback, $id );
		}
	}

	/** Run the block checkout's hook the way the Store API does: with the order only. */
	private static function block_checkout( EAA_Order $order, $total ) {
		$GLOBALS['eaa_shop']['cart'] = array(
			array( 'data' => new EAA_Product( $total ), 'quantity' => 1, 'product_id' => 1 ),
		);
		foreach ( $GLOBALS['eaa_shop']['hooks']['woocommerce_store_api_checkout_order_processed'] as $callback ) {
			call_user_func( $callback, $order );
		}
	}

	public function test_block_checkout_saves_the_coupon_and_the_usage_count() {
		self::save( self::rule() );
		self::block_checkout( new EAA_Order( 10 ), 300 );

		$this->assertSame( array( 'thanks' ), wc_get_order( 10 )->get_meta( Imagint_Cart_Rules::META_USE ) );
		self::move_to( 'processing' );
		$this->assertSame( 1, self::coupons() );
	}

	public function test_block_checkout_retry_with_a_smaller_cart_earns_nothing() {
		self::save( self::rule() );
		$order = new EAA_Order( 10 );
		self::block_checkout( $order, 300 );
		self::block_checkout( $order, 100 );

		self::move_to( 'processing' );
		$this->assertSame( 0, self::coupons() );
	}

	private static function coupons() {
		return count( $GLOBALS['eaa_shop']['coupons'] );
	}

	public function test_processing_then_completed_creates_exactly_one() {
		self::save( self::rule() );
		self::checkout();
		$this->assertSame( 0, self::coupons(), 'nothing before payment' );
		self::move_to( 'processing' );
		$this->assertSame( 1, self::coupons() );
		self::move_to( 'completed' );
		self::move_to( 'processing' );
		self::move_to( 'completed' );
		$this->assertSame( 1, self::coupons() );
		$this->assertCount( 1, wc_get_order( 10 )->notes );
	}

	public function test_the_hook_firing_again_mid_way_creates_no_second_coupon() {
		self::save( self::rule() );
		$order          = self::checkout();
		$order->on_note = function () {
			Imagint_Cart_Rules::issue_coupons( 10 );
		};
		$order->save();
		self::move_to( 'processing' );
		$this->assertSame( 1, self::coupons() );
	}

	public function test_when_paid_also_works_for_an_order_that_goes_straight_to_completed() {
		self::save( self::rule() );
		self::checkout();
		self::move_to( 'completed' );
		$this->assertSame( 1, self::coupons() );
	}

	public function test_when_completed_waits_for_completed() {
		self::save( self::rule( array( 'coupon_when' => 'completed' ) ) );
		self::checkout();
		self::move_to( 'processing' );
		$this->assertSame( 0, self::coupons() );
		self::move_to( 'completed' );
		self::move_to( 'completed' );
		$this->assertSame( 1, self::coupons() );
	}

	public function test_unpaid_statuses_create_nothing() {
		self::save( self::rule() );
		self::checkout();
		foreach ( array( 'on-hold', 'failed', 'cancelled' ) as $status ) {
			self::move_to( $status );
		}
		$this->assertSame( 0, self::coupons() );
	}

	/** "One per order" is per RULE: two coupon rules that both match give two coupons, each once. */
	public function test_two_rules_give_one_coupon_each_at_their_own_time() {
		self::save( self::rule(), self::rule( array( 'uid' => 'later', 'coupon_when' => 'completed' ) ) );
		self::checkout();
		self::move_to( 'processing' );
		$this->assertSame( 1, self::coupons() );
		self::move_to( 'completed' );
		self::move_to( 'completed' );
		$this->assertSame( 2, self::coupons() );
	}

	public function test_the_cart_has_to_qualify_at_checkout() {
		self::save( self::rule() );
		self::checkout( 299.99 );
		self::move_to( 'processing' );
		$this->assertSame( 0, self::coupons() );
		self::checkout( 300, 11 );
		self::move_to( 'processing', 11 );
		$this->assertSame( 1, self::coupons() );
	}

	public function test_editing_the_rule_after_checkout_does_not_change_the_order() {
		self::save( self::rule() );
		self::checkout();
		self::save( self::rule( array( 'coupon_amount' => '1', 'coupon_when' => 'completed' ) ) );
		self::move_to( 'processing' );
		$this->assertSame( 1, self::coupons() );
		$this->assertSame( 20.0, $GLOBALS['eaa_shop']['coupons'][0]->data['amount'] );
	}

	public function test_the_coupon_is_single_use_and_tied_to_the_buyer() {
		self::save( self::rule() );
		self::checkout();
		self::move_to( 'processing' );
		$data = $GLOBALS['eaa_shop']['coupons'][0]->data;
		$this->assertSame( 'fixed_cart', $data['discount_type'] );
		$this->assertSame( 1, $data['usage_limit'] );
		$this->assertSame( array( 'buyer@example.com' ), $data['email_restrictions'] );
	}

	public function test_once_per_customer_holds_across_orders() {
		self::save( self::rule( array( 'coupon_once' => true ) ) );
		self::checkout( 300, 10 );
		self::move_to( 'processing', 10 );
		self::checkout( 300, 11 );
		self::move_to( 'processing', 11 );
		self::move_to( 'completed', 11 );
		$this->assertSame( 1, self::coupons() );
	}

	public function test_saving_the_when_setting() {
		$base = array( 'name' => 'C', 'action' => 'coupon', 'coupon_amount' => '5' );
		$this->assertSame( 'completed', Imagint_Cart_Rules::clean_rule( $base + array( 'coupon_when' => 'completed' ) )['coupon_when'] );
		$this->assertSame( 'paid', Imagint_Cart_Rules::clean_rule( $base + array( 'coupon_when' => 'junk' ) )['coupon_when'] );
		$this->assertSame( 'paid', Imagint_Cart_Rules::clean_rule( $base )['coupon_when'] );
	}
}
