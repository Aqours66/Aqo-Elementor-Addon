<?php
use PHPUnit\Framework\TestCase;

/**
 * Countdown Timer, "Sale end date" type: which moment the timer counts to.
 *
 * Every test runs in its own process because the WooCommerce stand-ins in
 * tests/php/sale-end-stubs.php must not leak into the other test files.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class SaleEndTimestampTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/sale-end-stubs.php';
		eaa_se_reset();
	}

	public function test_a_product_on_sale_counts_to_its_end_date() {
		$end = time() + 3600;
		$p   = eaa_se_product( 1, true, $end );
		$this->assertSame( $end, Imagint_Product_Data::sale_end_timestamp( $p ) );
	}

	public function test_nothing_to_count_to_when_the_product_is_not_on_sale() {
		// For example the sale is scheduled to start next week.
		$p = eaa_se_product( 1, false, time() + 3600 );
		$this->assertSame( 0, Imagint_Product_Data::sale_end_timestamp( $p ) );
	}

	public function test_a_sale_without_an_end_date_gives_nothing() {
		$p = eaa_se_product( 1, true, null );
		$this->assertSame( 0, Imagint_Product_Data::sale_end_timestamp( $p ) );
	}

	public function test_an_end_date_in_the_past_gives_nothing() {
		$p = eaa_se_product( 1, true, time() - 60 );
		$this->assertSame( 0, Imagint_Product_Data::sale_end_timestamp( $p ) );
	}

	public function test_anything_that_is_not_a_product_gives_nothing() {
		$this->assertSame( 0, Imagint_Product_Data::sale_end_timestamp( null ) );
		$this->assertSame( 0, Imagint_Product_Data::sale_end_timestamp( false ) );
		$this->assertSame( 0, Imagint_Product_Data::sale_end_timestamp( new stdClass() ) );
	}

	public function test_a_variable_product_uses_the_soonest_end_among_variations_on_sale() {
		$soon  = time() + 3600;
		$later = time() + 86400;

		eaa_se_product( 11, true, $later );
		eaa_se_product( 12, true, $soon );
		eaa_se_product( 13, false, time() + 60 ); // Not on sale: ignored even though it ends first.
		eaa_se_product( 14, true, time() - 60 );  // Already over: ignored.
		eaa_se_product( 15, true, null );         // No end date: ignored.
		$parent = eaa_se_product( 10, true, null, 'variable', array( 11, 12, 13, 14, 15 ) );

		$this->assertSame( $soon, Imagint_Product_Data::sale_end_timestamp( $parent ) );
	}

	public function test_a_variable_product_without_a_dated_sale_gives_nothing() {
		eaa_se_product( 21, true, null );
		eaa_se_product( 22, false, null );
		$parent = eaa_se_product( 20, true, null, 'variable', array( 21, 22, 999 ) ); // 999 does not exist.

		$this->assertSame( 0, Imagint_Product_Data::sale_end_timestamp( $parent ) );
	}
}
