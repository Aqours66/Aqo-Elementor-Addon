<?php
use PHPUnit\Framework\TestCase;

/**
 * Cart Rules (includes/class-cart-rules.php + includes/cart-rules/*): the money logic.
 *
 * Covers what costs the most when it is wrong:
 *  - quantity tiers (qty_tiers) and cart total tiers (cart_tiers)
 *  - Buy X get Y (bogo)
 *  - usage limits (whole rule and per customer), counted from a fake order table
 *  - day of the week, time of day (including windows over midnight) and date range
 *  - how several discounts combine: best one, all of them, "stop processing"
 *
 * The rule engine is private static, so the tests reach it through reflection. The numbers come
 * straight out of fee_lines(), the same method that feeds the cart, the admin "Test a cart" tool
 * and the order log, so a passing test means the customer sees that amount.
 *
 * Every test runs in its own process because the WordPress stand-ins in tests/php/cart-rules-stubs.php
 * share function names with other test files.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CartRulesTest extends TestCase {

	protected function setUp(): void {
		// Loaded here, not at the top of the file: PHPUnit loads every test file in one process
		// before running anything, and these stand-ins must not collide with the other files' ones.
		require_once __DIR__ . '/cart-rules-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-cart-rules.php';
		eaa_stub_reset();
		eaa_cr_reset();
	}

	/* ---------------- helpers ---------------- */

	private static function call( $method, ...$args ) {
		$m = new ReflectionMethod( 'Imagint_Cart_Rules', $method );
		$m->setAccessible( true );
		return $m->invokeArgs( null, $args );
	}

	private static function set_static( $name, $value ) {
		$p = new ReflectionProperty( 'Imagint_Cart_Rules', $name );
		$p->setAccessible( true );
		$p->setValue( null, $value );
	}

	/** A complete rule: everything blank (as in the shop) plus what the test cares about. */
	private static function rule( array $over = array() ) {
		return array_merge(
			Imagint_Cart_Rules::blank_rule(),
			array( 'uid' => 'r' . substr( md5( serialize( $over ) ), 0, 6 ) ),
			$over
		);
	}

	/** Save the rules the way the shop keeps them (one option). */
	private static function save( array $rules, $stack = 'best' ) {
		$GLOBALS['eaa_stub']['options'][ Imagint_Cart_Rules::OPTION ] = array(
			'stack' => $stack,
			'rules' => $rules,
		);
	}

	/** One cart line as build_context() produces it. */
	private static function line( $unit, $qty, array $extra = array() ) {
		$total = $unit * $qty;
		return array_merge(
			array(
				'unit'     => (float) $unit,
				'qty'      => $qty,
				'pid'      => 1,
				'total'    => (float) $total,
				'total_ex' => (float) $total,
				'products' => array(),
				'cats'     => array(),
				'tags'     => array(),
				'brands'   => array(),
				'attrs'    => array(),
				'class'    => '',
				'sale'     => false,
			),
			$extra
		);
	}

	/** The facts about a cart the conditions look at, worked out from its lines. */
	private static function ctx( array $lines, array $over = array() ) {
		$sub = 0.0;
		$qty = 0;
		$all = array(
			'products' => array(),
			'cats'     => array(),
			'tags'     => array(),
		);
		foreach ( $lines as $l ) {
			$sub += $l['total'];
			$qty += $l['qty'];
			foreach ( array_keys( $all ) as $k ) {
				$all[ $k ] = array_merge( $all[ $k ], $l[ $k ] );
			}
		}
		return array_merge(
			array(
				'subtotal'    => round( $sub, 4 ),
				'subtotal_ex' => round( $sub, 4 ),
				'after_cut'   => 0.0,
				'payment'     => '',
				'coupons'     => array(),
				'qty'         => $qty,
				'chosen'      => array(),
				'cats'        => array_values( array_unique( $all['cats'] ) ),
				'products'    => array_values( array_unique( $all['products'] ) ),
				'tags'        => array_values( array_unique( $all['tags'] ) ),
				'brands'      => array(),
				'attrs'       => array(),
				'classes'     => array(),
				'lines'       => $lines,
				'country'     => 'MY',
				'state'       => 'KDH',
				'postcode'    => '05000',
			),
			$over
		);
	}

	/** The lines the rules give this cart (what the customer sees in the cart totals). */
	private static function lines_for( array $cart_lines, array $ctx_over = array() ) {
		return self::call( 'fee_lines', self::ctx( $cart_lines, $ctx_over ) );
	}

	/** Total of the discount lines (a positive number: what comes off). */
	private static function off( array $cart_lines, array $ctx_over = array() ) {
		$sum = 0.0;
		foreach ( self::lines_for( $cart_lines, $ctx_over ) as $l ) {
			if ( 'discount' === $l['type'] ) {
				$sum += $l['shown'];
			}
		}
		return $sum;
	}

	private function assertOff( $expected, array $cart_lines, $message = '', array $ctx_over = array() ) {
		$this->assertEqualsWithDelta( $expected, self::off( $cart_lines, $ctx_over ), 0.0001, $message );
	}

	private static function forget_usage_cache() {
		self::set_static( 'usage_cache', array() );
	}

	/* ================================================================
	 * Quantity tiers (qty_tiers)
	 * ============================================================== */

	public function test_quantity_tiers_use_the_highest_level_reached() {
		self::save(
			array(
				self::rule(
					array(
						'action' => 'qty_tiers',
						'tiers'  => "3 = 5\n10 = 10",
					)
				),
			)
		);
		$this->assertOff( 0, array( self::line( 20, 2 ) ), 'below the first level: nothing' );
		$this->assertOff( 3, array( self::line( 20, 3 ) ), '3 pieces: 5% of 60' );
		$this->assertOff( 9, array( self::line( 20, 9 ) ), '9 pieces is still the 5% level' );
		$this->assertOff( 20, array( self::line( 20, 10 ) ), '10 pieces: 10% of 200, not 5% plus 10%' );
		$this->assertOff( 40, array( self::line( 20, 20 ) ), 'more than the top level stays on the top level' );
	}

	public function test_variations_of_one_product_count_together_but_other_products_do_not() {
		self::save( array( self::rule( array( 'action' => 'qty_tiers', 'tiers' => '4 = 5' ) ) ) );

		// Two variations of product 1 (2 + 2 pieces) reach the level of 4.
		$this->assertOff( 4, array( self::line( 20, 2, array( 'pid' => 1 ) ), self::line( 20, 2, array( 'pid' => 1 ) ) ), '5% of 80' );

		// Two different products with 2 pieces each do not.
		$this->assertOff( 0, array( self::line( 20, 2, array( 'pid' => 1 ) ), self::line( 20, 2, array( 'pid' => 2 ) ) ) );
	}

	public function test_each_product_gets_its_own_level() {
		self::save( array( self::rule( array( 'action' => 'qty_tiers', 'tiers' => "3 = 5\n10 = 10" ) ) ) );
		$this->assertOff(
			11.5,
			array(
				self::line( 10, 10, array( 'pid' => 1 ) ), // 10% of 100 = 10.
				self::line( 10, 3, array( 'pid' => 2 ) ),  // 5% of 30 = 1.5.
				self::line( 10, 1, array( 'pid' => 3 ) ),  // Nothing.
			)
		);
	}

	public function test_fixed_quantity_tiers_take_an_amount_off_each_piece_and_never_more_than_the_line() {
		self::save( array( self::rule( array( 'action' => 'qty_tiers', 'tier_type' => 'fixed', 'tiers' => '5 = 2' ) ) ) );
		$this->assertOff( 10, array( self::line( 10, 5 ) ), 'RM2 off each of 5 pieces' );
		$this->assertOff( 7.5, array( self::line( 1.5, 5 ) ), 'a RM2 cut on RM1.50 pieces stops at the price' );
	}

	public function test_a_percent_tier_above_100_is_held_at_100() {
		self::save( array( self::rule( array( 'action' => 'qty_tiers', 'tiers' => '2 = 150' ) ) ) );
		$this->assertOff( 20, array( self::line( 10, 2 ) ) );
	}

	public function test_quantity_tiers_only_look_at_the_matching_products() {
		self::save( array( self::rule( array( 'action' => 'qty_tiers', 'tiers' => '3 = 10', 'products' => array( 7 ) ) ) ) );
		$this->assertOff(
			6,
			array(
				self::line( 20, 3, array( 'pid' => 7, 'products' => array( 7 ) ) ),
				self::line( 20, 3, array( 'pid' => 8, 'products' => array( 8 ) ) ),
			),
			'only product 7 gets 10% (of 60)'
		);
	}

	public function test_a_quantity_rule_with_unreadable_levels_does_nothing() {
		self::save( array( self::rule( array( 'action' => 'qty_tiers', 'tiers' => 'lots = many' ) ) ) );
		$this->assertSame( array(), self::call( 'active_rules' ), 'the rule is switched off, not half working' );
		$this->assertOff( 0, array( self::line( 20, 50 ) ) );
	}

	public function test_parse_tiers_reads_the_ways_people_type_levels() {
		$this->assertSame(
			array( array( 3, 5.0 ), array( 10, 10.0 ), array( 20, 15.0 ) ),
			Imagint_Cart_Rules::parse_tiers( "10: 10\n3 = 5\n20+ 15%" ),
			'"=", ":", "20+ 15%" all work and the result is sorted by quantity'
		);
		$this->assertSame( array( array( 3, 8.0 ) ), Imagint_Cart_Rules::parse_tiers( "3 = 5\n3 = 8" ), 'a repeated quantity keeps the last value' );
		$this->assertSame( array( array( 2, 2.5 ) ), Imagint_Cart_Rules::parse_tiers( '2 = 2,5' ), 'a decimal comma' );
		$this->assertSame( array( array( 2, 100.0 ) ), Imagint_Cart_Rules::parse_tiers( '2 = 150', true ), 'capped for a percent discount' );
		$this->assertSame( array(), Imagint_Cart_Rules::parse_tiers( "0 = 5\n3 = 0\nabc\n" ), 'zero quantity, zero value and junk are dropped' );
	}

	/* ================================================================
	 * Cart total tiers (cart_tiers): "spend more, save more"
	 * ============================================================== */

	public function test_cart_tiers_switch_on_exactly_at_the_level() {
		self::save( array( self::rule( array( 'action' => 'cart_tiers', 'levels' => "500 = 10\n200 = 5" ) ) ) );
		$this->assertOff( 0, array( self::line( 199.99, 1 ) ), 'RM199.99 is under the first level' );
		$this->assertOff( 10, array( self::line( 200, 1 ) ), 'exactly RM200: 5%' );
		$this->assertOff( 24.9995, array( self::line( 499.99, 1 ) ), 'RM499.99 is still the 5% level' );
		$this->assertOff( 50, array( self::line( 500, 1 ) ), 'exactly RM500: 10%' );
	}

	public function test_fixed_cart_tiers_never_take_more_than_the_cart() {
		self::save( array( self::rule( array( 'action' => 'cart_tiers', 'level_type' => 'fixed', 'levels' => "100 = 15\n5 = 50" ) ) ) );
		$this->assertOff( 15, array( self::line( 120, 1 ) ) );
		$this->assertOff( 20, array( self::line( 20, 1 ) ), 'RM50 off a RM20 cart stops at RM20' );
	}

	public function test_cart_tiers_on_matching_items_count_only_those_items() {
		self::save(
			array(
				self::rule(
					array(
						'action'   => 'cart_tiers',
						'scope'    => 'matching',
						'products' => array( 7 ),
						'levels'   => '100 = 10',
					)
				),
			)
		);
		$matching = self::line( 50, 2, array( 'pid' => 7, 'products' => array( 7 ) ) );
		$other    = self::line( 200, 1, array( 'pid' => 8, 'products' => array( 8 ) ) );
		$this->assertOff( 10, array( $matching, $other ), '10% of the RM100 of matching items, not of the RM300 cart' );

		$small = self::line( 40, 2, array( 'pid' => 7, 'products' => array( 7 ) ) );
		$this->assertOff( 0, array( $small, $other ), 'the big other item does not help the matching items reach RM100' );
	}

	public function test_cart_tiers_counted_after_discounts_use_the_total_after_the_cut() {
		self::save( array( self::rule( array( 'action' => 'cart_tiers', 'total_basis' => 'after', 'levels' => "500 = 10\n200 = 5" ) ) ) );
		// RM520 cart with RM30 already taken off: the total is RM490, so the 5% level applies (of the RM520 cart).
		$this->assertOff( 26, array( self::line( 520, 1 ) ), '', array( 'after_cut' => 30.0 ) );
		$this->assertOff( 52, array( self::line( 520, 1 ) ), 'without the cut the 10% level', array( 'after_cut' => 0.0 ) );
	}

	/* ================================================================
	 * Percent / fixed discounts, caps and the sale-item switch
	 * ============================================================== */

	public function test_percent_discount_is_held_by_the_max_discount_cap() {
		self::save( array( self::rule( array( 'action' => 'discount_percent', 'amount' => '20', 'max_discount' => '30' ) ) ) );
		$this->assertOff( 20, array( self::line( 100, 1 ) ), 'under the cap' );
		$this->assertOff( 30, array( self::line( 500, 1 ) ), '20% of 500 is 100, held at 30' );
	}

	public function test_a_fixed_discount_never_takes_more_than_the_cart() {
		self::save( array( self::rule( array( 'action' => 'discount_fixed', 'amount' => '500' ) ) ) );
		$this->assertOff( 100, array( self::line( 100, 1 ) ) );
	}

	public function test_min_and_max_cart_total_are_inclusive() {
		self::save( array( self::rule( array( 'action' => 'discount_percent', 'amount' => '10', 'min_subtotal' => '100', 'max_subtotal' => '500' ) ) ) );
		$this->assertOff( 0, array( self::line( 99.99, 1 ) ) );
		$this->assertOff( 10, array( self::line( 100, 1 ) ) );
		$this->assertOff( 50, array( self::line( 500, 1 ) ) );
		$this->assertOff( 0, array( self::line( 500.01, 1 ) ) );
	}

	public function test_minimum_counted_after_discounts_uses_the_total_after_the_cut() {
		self::save( array( self::rule( array( 'action' => 'discount_percent', 'amount' => '10', 'min_subtotal' => '500', 'total_basis' => 'after' ) ) ) );
		$this->assertOff( 0, array( self::line( 520, 1 ) ), 'RM520 minus RM30 of coupons is RM490', array( 'after_cut' => 30.0 ) );
		$this->assertOff( 52, array( self::line( 520, 1 ) ), '', array( 'after_cut' => 0.0 ) );
	}

	public function test_a_discount_can_leave_out_items_on_sale() {
		self::save( array( self::rule( array( 'action' => 'discount_percent', 'amount' => '10', 'exclude_sale' => true ) ) ) );
		$this->assertOff( 10, array( self::line( 100, 1, array( 'sale' => true ) ), self::line( 100, 1 ) ), '10% of the full-price RM100 only' );
		$this->assertOff( 0, array( self::line( 100, 1, array( 'sale' => true ) ) ), 'everything on sale: nothing to discount' );
	}

	/* ================================================================
	 * Buy X get Y (bogo)
	 * ============================================================== */

	private static function bogo( array $over = array() ) {
		return self::rule( array_merge( array( 'action' => 'bogo', 'bogo_buy' => '2', 'bogo_get' => '1', 'bogo_percent' => '100', 'bogo_repeat' => true ), $over ) );
	}

	public function test_buy_2_get_1_free_repeats_for_every_full_group() {
		self::save( array( self::bogo() ) );
		$this->assertOff( 0, array( self::line( 10, 2 ) ), 'not a full group yet' );
		$this->assertOff( 10, array( self::line( 10, 3 ) ), 'one group' );
		$this->assertOff( 10, array( self::line( 10, 5 ) ), 'five pieces is still one full group' );
		$this->assertOff( 20, array( self::line( 10, 6 ) ), 'two groups' );
	}

	public function test_without_repeat_there_is_one_group_at_most() {
		self::save( array( self::bogo( array( 'bogo_repeat' => false ) ) ) );
		$this->assertOff( 10, array( self::line( 10, 6 ) ) );
	}

	public function test_the_cheapest_items_are_the_free_ones_across_different_lines() {
		self::save( array( self::bogo() ) );
		$this->assertOff( 10, array( self::line( 30, 1, array( 'pid' => 1 ) ), self::line( 10, 1, array( 'pid' => 2 ) ), self::line( 20, 1, array( 'pid' => 3 ) ) ), 'the RM10 item is the free one' );

		self::save( array( self::bogo( array( 'bogo_buy' => '1', 'bogo_get' => '2' ) ) ) );
		$this->assertOff( 13, array( self::line( 100, 1, array( 'pid' => 1 ) ), self::line( 5, 1, array( 'pid' => 2 ) ), self::line( 8, 1, array( 'pid' => 3 ) ) ), 'buy 1 get 2: the RM5 and RM8 items' );
	}

	public function test_bogo_can_give_a_percent_off_instead_of_free() {
		self::save( array( self::bogo( array( 'bogo_buy' => '1', 'bogo_get' => '1', 'bogo_percent' => '50' ) ) ) );
		$this->assertOff( 10, array( self::line( 10, 4 ) ), '2 groups, 2 items at half price' );
	}

	public function test_bogo_percent_above_100_is_held_at_free() {
		self::save( array( self::bogo( array( 'bogo_percent' => '150' ) ) ) );
		$this->assertOff( 10, array( self::line( 10, 3 ) ) );
	}

	public function test_bogo_only_counts_the_matching_products() {
		self::save( array( self::bogo( array( 'products' => array( 7 ) ) ) ) );
		$match = self::line( 10, 2, array( 'pid' => 7, 'products' => array( 7 ) ) );
		$cheap = self::line( 1, 5, array( 'pid' => 8, 'products' => array( 8 ) ) );
		$this->assertOff( 0, array( $match, $cheap ), '2 matching pieces are not a full group of 3, the cheap other items do not fill it' );

		$match3 = self::line( 10, 3, array( 'pid' => 7, 'products' => array( 7 ) ) );
		$this->assertOff( 10, array( $match3, $cheap ), 'the free one is a matching item, never the RM1 item' );
	}

	public function test_bogo_skips_items_on_sale_when_asked() {
		self::save( array( self::bogo( array( 'exclude_sale' => true ) ) ) );
		$this->assertOff( 0, array( self::line( 10, 3, array( 'sale' => true ) ) ) );
		$this->assertOff(
			10,
			array( self::line( 5, 2, array( 'pid' => 1, 'sale' => true ) ), self::line( 10, 3, array( 'pid' => 2 ) ) ),
			'the free item comes from the full-price items, not the cheaper sale ones'
		);
	}

	/* ================================================================
	 * Several rules at once
	 * ============================================================== */

	public function test_best_mode_gives_only_the_biggest_discount() {
		self::save(
			array(
				self::rule( array( 'action' => 'discount_fixed', 'amount' => '15' ) ),
				self::rule( array( 'action' => 'discount_percent', 'amount' => '10' ) ),
			),
			'best'
		);
		$lines = self::lines_for( array( self::line( 200, 1 ) ) );
		$this->assertCount( 1, $lines );
		$this->assertEqualsWithDelta( 20, $lines[0]['shown'], 0.0001 );
		$this->assertSame( 1, $lines[0]['idx'], 'RM20 (10%) beats RM15' );
	}

	public function test_on_a_tie_the_rule_higher_in_the_list_wins() {
		self::save(
			array(
				self::rule( array( 'action' => 'discount_percent', 'amount' => '10' ) ),
				self::rule( array( 'action' => 'discount_fixed', 'amount' => '20' ) ),
			),
			'best'
		);
		$lines = self::lines_for( array( self::line( 200, 1 ) ) );
		$this->assertCount( 1, $lines );
		$this->assertSame( 0, $lines[0]['idx'] );
	}

	public function test_all_mode_adds_the_discounts_but_never_goes_below_zero() {
		self::save(
			array(
				self::rule( array( 'action' => 'discount_fixed', 'amount' => '80' ) ),
				self::rule( array( 'action' => 'discount_fixed', 'amount' => '80' ) ),
			),
			'all'
		);
		$lines = self::lines_for( array( self::line( 100, 1 ) ) );
		$this->assertCount( 2, $lines );
		$this->assertEqualsWithDelta( 80, $lines[0]['shown'], 0.0001 );
		$this->assertEqualsWithDelta( 20, $lines[1]['shown'], 0.0001, 'the second one only takes what is left' );
		$this->assertNotSame( $lines[0]['label'], $lines[1]['label'], 'WooCommerce refuses two fees with the same name' );
	}

	public function test_a_stop_rule_skips_the_offers_below_it_only_when_it_really_fires() {
		$stop  = self::rule( array( 'action' => 'discount_percent', 'amount' => '10', 'stop' => true, 'min_subtotal' => '500' ) );
		$below = self::rule( array( 'action' => 'discount_fixed', 'amount' => '5' ) );
		self::save( array( $stop, $below ), 'all' );

		$big = self::lines_for( array( self::line( 600, 1 ) ) );
		$this->assertCount( 1, $big );
		$this->assertSame( 0, $big[0]['idx'], 'the stop rule fires, the rule below is skipped' );

		$small = self::lines_for( array( self::line( 200, 1 ) ) );
		$this->assertCount( 1, $small );
		$this->assertSame( 1, $small[0]['idx'], 'the stop rule does not match this cart, so it stops nothing' );
	}

	public function test_a_switched_off_rule_does_nothing() {
		self::save( array( self::rule( array( 'action' => 'discount_percent', 'amount' => '10', 'enabled' => false ) ) ) );
		$this->assertOff( 0, array( self::line( 100, 1 ) ) );
	}

	public function test_an_empty_cart_gets_nothing() {
		self::save( array( self::rule( array( 'action' => 'discount_fixed', 'amount' => '10' ) ) ) );
		$this->assertSame( array(), self::lines_for( array() ) );
	}

	/* ================================================================
	 * Usage limits
	 * ============================================================== */

	private static function limited( array $over = array() ) {
		return self::rule( array_merge( array( 'uid' => 'abc', 'action' => 'discount_percent', 'amount' => '10' ), $over ) );
	}

	private function assertRuleGives( $expected, $message = '' ) {
		self::forget_usage_cache();
		$this->assertOff( $expected, array( self::line( 100, 1 ) ), $message );
	}

	public function test_a_rule_stops_when_its_total_limit_is_used_up() {
		self::save( array( self::limited( array( 'limit_total' => '2' ) ) ) );

		$this->assertRuleGives( 10, 'never used' );
		eaa_cr_order( array( 'uses' => array( 'abc' ) ) );
		$this->assertRuleGives( 10, 'used once of 2' );
		eaa_cr_order( array( 'uses' => array( 'abc' ) ) );
		$this->assertRuleGives( 0, 'used twice of 2' );
	}

	public function test_only_paid_or_waiting_orders_use_up_the_limit() {
		self::save( array( self::limited( array( 'limit_total' => '1' ) ) ) );

		// One order in each status that must give the use back. With a limit of 1, any of them
		// wrongly counted would switch the rule off.
		foreach ( array( 'cancelled', 'failed', 'refunded', 'trash' ) as $status ) {
			$GLOBALS['eaa_cr']['orders'] = array();
			eaa_cr_order( array( 'uses' => array( 'abc' ), 'status' => $status ) );
			$this->assertRuleGives( 10, "a $status order gives the use back" );
		}

		// An unpaid order holds the use for an hour, then lets it go.
		foreach ( array( array( 5, 0 ), array( 90, 10 ) ) as list( $age, $gives ) ) {
			$GLOBALS['eaa_cr']['orders'] = array();
			eaa_cr_order( array( 'uses' => array( 'abc' ), 'status' => 'pending' ) );
			$GLOBALS['eaa_cr']['orders'][0]['created'] = time() - $age * 60;
			$this->assertRuleGives( $gives, "a pending order made $age minutes ago" );
		}

		// And one in each status that must count.
		foreach ( array( 'processing', 'on-hold', 'completed' ) as $status ) {
			$GLOBALS['eaa_cr']['orders'] = array();
			eaa_cr_order( array( 'uses' => array( 'abc' ), 'status' => $status ) );
			$this->assertRuleGives( 0, "a $status order uses the rule up" );
		}
	}

	public function test_uses_of_another_rule_do_not_count() {
		self::save( array( self::limited( array( 'limit_total' => '1' ) ) ) );
		eaa_cr_order( array( 'uses' => array( 'someone-else' ) ) );
		$this->assertRuleGives( 10 );
	}

	public function test_the_per_customer_limit_counts_a_logged_in_customer_by_account() {
		self::save( array( self::limited( array( 'limit_customer' => '1' ) ) ) );
		eaa_cr_order( array( 'uses' => array( 'abc' ), 'customer_id' => 5 ) );

		$GLOBALS['eaa_cr']['user_id'] = 5;
		$this->assertRuleGives( 0, 'customer 5 already used it' );

		$GLOBALS['eaa_cr']['user_id'] = 6;
		$this->assertRuleGives( 10, 'customer 6 did not, and customer 5 using it does not block everyone' );
	}

	public function test_the_per_customer_limit_counts_a_guest_by_billing_email() {
		self::save( array( self::limited( array( 'limit_customer' => '1' ) ) ) );
		eaa_cr_order( array( 'uses' => array( 'abc' ), 'billing_email' => 'a@b.com' ) );

		$GLOBALS['eaa_cr']['billing'] = 'a@b.com';
		$this->assertRuleGives( 0, 'same email' );

		$GLOBALS['eaa_cr']['billing'] = 'other@b.com';
		$this->assertRuleGives( 10, 'another email' );

		$GLOBALS['eaa_cr']['billing'] = '';
		$this->assertRuleGives( 10, 'a guest who has not typed an email yet is not blocked (it is checked once the email is known)' );
	}

	public function test_the_total_limit_still_applies_when_the_customer_is_fresh() {
		self::save( array( self::limited( array( 'limit_total' => '2', 'limit_customer' => '1' ) ) ) );
		eaa_cr_order( array( 'uses' => array( 'abc' ), 'customer_id' => 1 ) );
		eaa_cr_order( array( 'uses' => array( 'abc' ), 'customer_id' => 2 ) );
		$GLOBALS['eaa_cr']['user_id'] = 9;
		$this->assertRuleGives( 0, 'the rule is used up for everybody, even for someone who never used it' );
	}

	public function test_a_rule_without_limits_never_asks_the_orders() {
		self::save( array( self::limited() ) );
		$this->assertRuleGives( 10 );
		$this->assertSame( 0, $GLOBALS['eaa_cr']['order_calls'], 'no order query for a rule with no limit' );
	}

	/* ================================================================
	 * Day of the week, time of day, dates
	 * ============================================================== */

	public function schedule_cases() {
		// 2026-12-11 is a Friday, so 12-12 is a Saturday, 12-13 a Sunday, 12-14 a Monday.
		$fri = '2026-12-11';
		$sat = '2026-12-12';
		$sun = '2026-12-13';
		$mon = '2026-12-14';
		return array(
			'weekend, Saturday morning'             => array( array( 6, 7 ), '', '', $sat, '10:00', true ),
			'weekend, Sunday last minute'           => array( array( 6, 7 ), '', '', $sun, '23:59', true ),
			'weekend, Friday last minute'           => array( array( 6, 7 ), '', '', $fri, '23:59', false ),
			'weekend, Monday midnight'              => array( array( 6, 7 ), '', '', $mon, '00:00', false ),
			'Mon-Fri, Monday'                       => array( array( 1, 2, 3, 4, 5 ), '', '', $mon, '09:00', true ),
			'Mon-Fri, Saturday'                     => array( array( 1, 2, 3, 4, 5 ), '', '', $sat, '09:00', false ),
			'Sunday is 7'                           => array( array( 7 ), '', '', $sun, '12:00', true ),
			'Sunday rule does not run on Monday'    => array( array( 7 ), '', '', $mon, '12:00', false ),

			'happy hour, a minute before'           => array( array(), '14:00', '17:00', $sat, '13:59', false ),
			'happy hour, the start minute'          => array( array(), '14:00', '17:00', $sat, '14:00', true ),
			'happy hour, last minute'               => array( array(), '14:00', '17:00', $sat, '16:59', true ),
			'happy hour, the end is not included'   => array( array(), '14:00', '17:00', $sat, '17:00', false ),

			'from 18:00 only, before'               => array( array(), '18:00', '', $sat, '17:59', false ),
			'from 18:00 only, start'                => array( array(), '18:00', '', $sat, '18:00', true ),
			'from 18:00 only, late night'           => array( array(), '18:00', '', $sat, '23:59', true ),
			'until 12:00 only, midnight'            => array( array(), '', '12:00', $sat, '00:00', true ),
			'until 12:00 only, 11:59'               => array( array(), '', '12:00', $sat, '11:59', true ),
			'until 12:00 only, noon'                => array( array(), '', '12:00', $sat, '12:00', false ),

			'over midnight, before the window'      => array( array(), '22:00', '02:00', $sat, '21:59', false ),
			'over midnight, window opens'           => array( array(), '22:00', '02:00', $sat, '22:00', true ),
			'over midnight, late evening'           => array( array(), '22:00', '02:00', $sat, '23:30', true ),
			'over midnight, after midnight'         => array( array(), '22:00', '02:00', $sat, '01:59', true ),
			'over midnight, window closes'          => array( array(), '22:00', '02:00', $sat, '02:00', false ),

			// Friday-only window 22:00 to 02:00: the day belongs to the day the window starts.
			'Friday night window, Friday 23:00'     => array( array( 5 ), '22:00', '02:00', $fri, '23:00', true ),
			'Friday night window, Saturday 01:00'   => array( array( 5 ), '22:00', '02:00', $sat, '01:00', true ),
			'Friday night window, Saturday 23:00'   => array( array( 5 ), '22:00', '02:00', $sat, '23:00', false ),
			'Friday night window, Friday 01:00'     => array( array( 5 ), '22:00', '02:00', $fri, '01:00', false ),
		);
	}

	/**
	 * @dataProvider schedule_cases
	 */
	public function test_day_and_time_window( array $days, $from, $to, $date, $time, $expected ) {
		eaa_cr_at( $date, $time );
		$rule = self::rule( array( 'days' => $days, 'time_from' => $from, 'time_to' => $to ) );
		$this->assertSame( $expected, self::call( 'schedule_matches', $rule ) );
	}

	public function test_a_happy_hour_rule_changes_the_cart_total_only_inside_its_window() {
		self::save( array( self::rule( array( 'action' => 'discount_percent', 'amount' => '10', 'days' => array( 6, 7 ), 'time_from' => '14:00', 'time_to' => '17:00' ) ) ) );
		$cart = array( self::line( 100, 1 ) );

		eaa_cr_at( '2026-12-12', '15:00' );
		$this->assertOff( 10, $cart, 'Saturday 15:00' );
		eaa_cr_at( '2026-12-12', '17:00' );
		$this->assertOff( 0, $cart, 'Saturday 17:00, the window just closed' );
		eaa_cr_at( '2026-12-14', '15:00' );
		$this->assertOff( 0, $cart, 'Monday 15:00, right time but wrong day' );
	}

	public function test_start_and_end_dates_are_both_inclusive() {
		self::save( array( self::rule( array( 'action' => 'discount_percent', 'amount' => '10', 'date_from' => '2026-12-10', 'date_to' => '2026-12-12' ) ) ) );
		$cart = array( self::line( 100, 1 ) );
		foreach ( array( '2026-12-09' => 0, '2026-12-10' => 10, '2026-12-11' => 10, '2026-12-12' => 10, '2026-12-13' => 0 ) as $date => $expected ) {
			eaa_cr_at( $date, '12:00' );
			$this->assertOff( $expected, $cart, $date );
		}
	}

	public function test_the_admin_test_tool_can_pretend_another_day_and_time() {
		self::save( array( self::rule( array( 'action' => 'discount_percent', 'amount' => '10', 'days' => array( 7 ), 'time_from' => '09:00', 'time_to' => '10:00' ) ) ) );
		$cart = array( self::line( 100, 1 ) );

		eaa_cr_at( '2026-12-12', '12:00' ); // The shop clock says Saturday noon.
		$this->assertOff( 0, $cart );

		self::set_static(
			'sim',
			array(
				'logged_in' => false,
				'roles'     => array(),
				'meta'      => array(),
				'orders'    => 0,
				'spent'     => 0.0,
				'today'     => '2026-12-13',
				'time'      => '09:30',
			)
		);
		$this->assertOff( 10, $cart, 'the test tool says Sunday 09:30' );
	}

	public function test_clock_accepts_only_real_times() {
		$this->assertSame( '09:05', Imagint_Cart_Rules::clock( '9:05' ) );
		$this->assertSame( '14:30', Imagint_Cart_Rules::clock( '14:30:15' ) );
		$this->assertSame( '23:59', Imagint_Cart_Rules::clock( ' 23:59 ' ) );
		$this->assertSame( '', Imagint_Cart_Rules::clock( '24:00' ) );
		$this->assertSame( '', Imagint_Cart_Rules::clock( '12:60' ) );
		$this->assertSame( '', Imagint_Cart_Rules::clock( 'noon' ) );
		$this->assertSame( '', Imagint_Cart_Rules::clock( array( '12:00' ) ) );
	}

	/* ================================================================
	 * Saving a rule (clean_rule): what the form can send versus what is kept
	 * ============================================================== */

	public function test_saving_cleans_days_times_and_limits() {
		$rule = Imagint_Cart_Rules::clean_rule(
			array(
				'name'           => 'Weekend',
				'action'         => 'discount_percent',
				'amount'         => '10',
				'days'           => array( '7', '6', 'x', '9', '0', '6' ),
				'time_from'      => '9:00',
				'time_to'        => '17:00',
				'limit_total'    => '0',
				'limit_customer' => 'abc',
			)
		);
		$this->assertSame( array( 6, 7 ), $rule['days'], 'only 1-7, sorted, no repeats' );
		$this->assertSame( '09:00', $rule['time_from'] );
		$this->assertSame( '17:00', $rule['time_to'] );
		$this->assertSame( '', $rule['limit_total'], '0 means no limit' );
		$this->assertSame( '', $rule['limit_customer'], 'junk means no limit' );
	}

	public function test_all_seven_days_means_every_day_and_one_time_twice_means_no_window() {
		$rule = Imagint_Cart_Rules::clean_rule(
			array(
				'name'      => 'Always',
				'action'    => 'discount_percent',
				'amount'    => '5',
				'days'      => array( 1, 2, 3, 4, 5, 6, 7 ),
				'time_from' => '10:00',
				'time_to'   => '10:00',
			)
		);
		$this->assertSame( array(), $rule['days'] );
		$this->assertSame( '', $rule['time_from'] );
		$this->assertSame( '', $rule['time_to'] );
	}

	public function test_saving_keeps_a_rule_id_and_makes_one_when_missing() {
		$kept = Imagint_Cart_Rules::clean_rule( array( 'name' => 'A', 'amount' => '5', 'uid' => 'AbC-12_3' ) );
		$this->assertSame( 'abc123', $kept['uid'], 'the id the usage limits count on survives a save' );

		$new = Imagint_Cart_Rules::clean_rule( array( 'name' => 'B', 'amount' => '5' ) );
		$this->assertNotSame( '', $new['uid'], 'a new rule gets an id, so a limit on it can be counted' );
	}

	public function test_saving_fixes_buy_x_get_y_and_percent_values() {
		$bogo = Imagint_Cart_Rules::clean_rule( array( 'name' => 'B', 'action' => 'bogo', 'bogo_buy' => '0', 'bogo_get' => '', 'bogo_percent' => '250' ) );
		$this->assertSame( '2', $bogo['bogo_buy'], 'a blank or zero falls back to buy 2' );
		$this->assertSame( '1', $bogo['bogo_get'], '... get 1' );
		$this->assertSame( '100', $bogo['bogo_percent'], 'held at free' );

		$pct = Imagint_Cart_Rules::clean_rule( array( 'name' => 'P', 'action' => 'discount_percent', 'amount' => '250' ) );
		$this->assertSame( '100', $pct['amount'], 'a discount of more than 100% is held at 100%' );
	}

	public function test_saving_tidies_the_tier_text_and_drops_empty_rows() {
		$rule = Imagint_Cart_Rules::clean_rule( array( 'name' => 'Q', 'action' => 'qty_tiers', 'tiers' => "10: 10\n3 = 5\njunk" ) );
		$this->assertSame( array( array( 3, 5.0 ), array( 10, 10.0 ) ), Imagint_Cart_Rules::parse_tiers( $rule['tiers'] ), 'what is stored reads back the same, sorted' );

		$this->assertNull( Imagint_Cart_Rules::clean_rule( array( 'action' => 'qty_tiers', 'tiers' => 'junk' ) ), 'a nameless row with no readable levels is an empty row' );
		$this->assertNull( Imagint_Cart_Rules::clean_rule( 'not an array' ) );
	}
}
