<?php
use PHPUnit\Framework\TestCase;

/**
 * Sales notifications: what is said about a buyer for each privacy choice, one notice per product, the
 * limits, nothing shown below the minimum, and that no personal data can leak into the list.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class SalesNoticeTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		require_once dirname( __DIR__, 2 ) . '/includes/class-shop-tools.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-sales-notice.php';
	}

	private function row( $pid, $name = 'Linen Shirt', $first = 'Anna', $city = 'Johor Bahru', $ts = 1000 ) {
		return array( 'product_id' => $pid, 'name' => $name, 'url' => 'https://shop.test/p/' . $pid, 'image' => 'https://shop.test/i.jpg', 'ts' => $ts, 'first_name' => $first, 'city' => $city );
	}

	public function test_the_buyer_text_follows_the_privacy_choice() {
		$this->assertSame( 'Someone from Johor Bahru', Imagint_Sales_Notice::who( 'city', 'Anna', 'Johor Bahru' ) );
		$this->assertSame( 'Anna from Johor Bahru', Imagint_Sales_Notice::who( 'first_name', 'Anna', 'Johor Bahru' ) );
		$this->assertSame( 'Someone', Imagint_Sales_Notice::who( 'someone', 'Anna', 'Johor Bahru' ) );
	}

	public function test_missing_details_fall_back_to_less() {
		$this->assertSame( 'Someone', Imagint_Sales_Notice::who( 'city', 'Anna', '' ) );
		$this->assertSame( 'Anna', Imagint_Sales_Notice::who( 'first_name', 'Anna', '' ) );
		$this->assertSame( 'Someone from Ipoh', Imagint_Sales_Notice::who( 'first_name', '', 'Ipoh' ) );
		$this->assertSame( 'Someone', Imagint_Sales_Notice::who( 'first_name', '', '' ) );
		$this->assertSame( 'Someone', Imagint_Sales_Notice::who( 'weird', '', '' ), 'an unknown mode shows the least' );
	}

	public function test_names_are_stripped_of_markup_and_cut() {
		$this->assertSame( 'Someone from Alert1', Imagint_Sales_Notice::who( 'city', '', '<script>Alert</script>1' ) );
		$this->assertStringNotContainsString( '<', Imagint_Sales_Notice::who( 'city', '', '<b>Ipoh</b>' ) );
		$this->assertLessThanOrEqual( 30 + strlen( ' from ' ) + 60, strlen( Imagint_Sales_Notice::who( 'first_name', str_repeat( 'a', 90 ), str_repeat( 'b', 90 ) ) ) );
	}

	public function test_only_the_newest_notice_per_product_is_kept() {
		$out = Imagint_Sales_Notice::select( array( $this->row( 1, 'Shirt', 'Anna', 'Ipoh', 300 ), $this->row( 2, 'Hat', 'Ben', 'Penang', 200 ), $this->row( 1, 'Shirt', 'Cara', 'Melaka', 100 ) ), 'city', 10, 1 );
		$this->assertCount( 2, $out );
		$this->assertSame( 'Someone from Ipoh', $out[0]['who'], 'the first (newest) row of a product wins' );
		$this->assertSame( array( 'Shirt', 'Hat' ), array_column( $out, 'product' ) );
	}

	public function test_the_list_is_capped() {
		$rows = array();
		for ( $i = 1; $i <= 12; $i++ ) {
			$rows[] = $this->row( $i, 'P' . $i );
		}
		$this->assertCount( 5, Imagint_Sales_Notice::select( $rows, 'city', 5, 1 ) );
	}

	public function test_nothing_is_shown_below_the_minimum() {
		$rows = array( $this->row( 1 ), $this->row( 2, 'Hat' ) );
		$this->assertCount( 2, Imagint_Sales_Notice::select( $rows, 'city', 10, 2 ) );
		$this->assertSame( array(), Imagint_Sales_Notice::select( $rows, 'city', 10, 3 ), 'a quiet shop shows nothing' );
		$this->assertSame( array(), Imagint_Sales_Notice::select( array(), 'city', 10, 1 ) );
	}

	public function test_rows_without_a_product_or_a_name_are_skipped() {
		$out = Imagint_Sales_Notice::select( array( $this->row( 0 ), $this->row( 3, '' ), $this->row( 4, 'Good' ) ), 'city', 10, 1 );
		$this->assertSame( array( 'Good' ), array_column( $out, 'product' ) );
	}

	public function test_a_notice_holds_only_what_it_shows() {
		$row           = $this->row( 1 );
		$row['email']  = 'anna@example.test';
		$row['street'] = '1 Secret Road';
		$row['order']  = 4711;
		$out           = Imagint_Sales_Notice::select( array( $row ), 'first_name', 10, 1 );

		$this->assertSame( array( 'who', 'product', 'url', 'image', 'ts' ), array_keys( $out[0] ) );
		$json = json_encode( $out );
		foreach ( array( 'anna@example.test', 'Secret Road', '4711' ) as $leak ) {
			$this->assertStringNotContainsString( $leak, $json, $leak );
		}
	}

	public function test_a_product_name_with_markup_is_stripped() {
		$out = Imagint_Sales_Notice::select( array( $this->row( 1, '<img src=x onerror=alert(1)>Shirt' ) ), 'city', 10, 1 );
		$this->assertStringNotContainsString( '<', $out[0]['product'] );
	}
}
