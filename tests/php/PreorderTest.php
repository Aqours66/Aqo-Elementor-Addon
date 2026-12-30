<?php
use PHPUnit\Framework\TestCase;

/**
 * Pre-order and coming soon: the status rules (with release dates), the notes, and what the filters do
 * to purchasability, stock, the button, the availability line and the price.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class PreorderTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		$GLOBALS['eaa_f']['now'] = gmmktime( 12, 0, 0, 12, 21, 2026 ); // 2026-12-21 in the shop.
		require_once dirname( __DIR__, 2 ) . '/includes/class-shop-tools.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-preorder.php';
		update_option( Eaddon_Shop_Tools::OPTION, array( 'po_enabled' => 'yes', 'cs_hide_price' => 'yes' ) );
	}

	private function product( $mode, $date = '', $type = 'simple', $parent = 0 ) {
		return new EaaProduct( 7, array( Eaddon_Preorder::META_MODE => $mode, Eaddon_Preorder::META_DATE => $date ), $type, $parent );
	}

	public function test_dates_must_be_real() {
		$this->assertSame( '2026-12-24', Eaddon_Preorder::clean_date( ' 2026-12-24 ' ) );
		foreach ( array( '', '2026-02-30', '24/12/2026', '2026-13-01', 'tomorrow', '2026-1-1' ) as $bad ) {
			$this->assertSame( '', Eaddon_Preorder::clean_date( $bad ), $bad );
		}
	}

	public function test_modes_must_be_known() {
		$this->assertSame( 'preorder', Eaddon_Preorder::clean_mode( 'preorder' ) );
		$this->assertSame( 'coming_soon', Eaddon_Preorder::clean_mode( 'coming_soon' ) );
		$this->assertSame( '', Eaddon_Preorder::clean_mode( 'sale' ) );
	}

	public function test_status_follows_the_mode_and_the_release_date() {
		$today = '2026-12-21';
		$this->assertSame( 'none', Eaddon_Preorder::status( '', '', $today ) );
		$this->assertSame( 'preorder', Eaddon_Preorder::status( 'preorder', '', $today ), 'no date: until switched off' );
		$this->assertSame( 'coming_soon', Eaddon_Preorder::status( 'coming_soon', '', $today ) );
		$this->assertSame( 'preorder', Eaddon_Preorder::status( 'preorder', '2026-12-22', $today ), 'release tomorrow' );
		$this->assertSame( 'none', Eaddon_Preorder::status( 'preorder', '2026-12-21', $today ), 'the release day itself is released' );
		$this->assertSame( 'none', Eaddon_Preorder::status( 'coming_soon', '2026-01-01', $today ), 'long past' );
		$this->assertSame( 'preorder', Eaddon_Preorder::status( 'preorder', 'junk', $today ), 'a bad date counts as no date' );
	}

	public function test_notes_use_the_date_or_the_no_date_text() {
		$this->assertSame( 'Ships on 5 Jan', Eaddon_Preorder::note( 'Ships on {date}', 'Ships later', '5 Jan' ) );
		$this->assertSame( 'Ships later', Eaddon_Preorder::note( 'Ships on {date}', 'Ships later', '' ) );
	}

	public function test_a_product_is_judged_by_its_meta_and_todays_date() {
		$this->assertSame( 'preorder', Eaddon_Preorder::product_status( $this->product( 'preorder', '2027-01-05' ) ) );
		$this->assertSame( 'none', Eaddon_Preorder::product_status( $this->product( 'preorder', '2026-12-01' ) ) );
		$this->assertSame( 'none', Eaddon_Preorder::product_status( $this->product( '' ) ) );
	}

	public function test_a_variation_uses_its_parents_settings() {
		$GLOBALS['eaa_f']['products'][50] = $this->product( 'coming_soon', '2027-02-01' );
		$variation                        = new EaaProduct( 51, array(), 'variation', 50 );
		$this->assertSame( 'coming_soon', Eaddon_Preorder::product_status( $variation ) );
	}

	public function test_a_filter_can_change_the_status_but_only_to_a_known_one() {
		$GLOBALS['eaa_f']['filters']['eaddon_preorder_status'] = 'coming_soon';
		$this->assertSame( 'coming_soon', Eaddon_Preorder::product_status( $this->product( '' ) ) );

		$GLOBALS['eaa_f']['filters']['eaddon_preorder_status'] = 'nonsense';
		$this->assertSame( 'none', Eaddon_Preorder::product_status( $this->product( 'preorder' ) ) );
	}

	public function test_coming_soon_cannot_be_bought_and_a_preorder_can_even_when_out_of_stock() {
		$soon = $this->product( 'coming_soon' );
		$pre  = $this->product( 'preorder' );
		$norm = $this->product( '' );

		$this->assertFalse( Eaddon_Preorder::is_purchasable( true, $soon ) );
		$this->assertTrue( Eaddon_Preorder::is_purchasable( true, $pre ) );
		$this->assertFalse( Eaddon_Preorder::is_purchasable( false, $norm ), 'an unpurchasable normal product stays so' );

		$this->assertTrue( Eaddon_Preorder::is_in_stock( false, $pre ), 'out of stock, but pre-orderable' );
		$this->assertFalse( Eaddon_Preorder::is_in_stock( false, $norm ) );
		$this->assertFalse( Eaddon_Preorder::is_in_stock( false, $soon ), 'coming soon does not make it in stock' );

		$this->assertTrue( Eaddon_Preorder::backorders_allowed( false, 7, $pre ) );
		$this->assertFalse( Eaddon_Preorder::backorders_allowed( false, 7, $norm ) );
	}

	public function test_the_button_the_availability_line_and_the_price() {
		update_option( 'date_format', 'Y-m-d' );
		$pre  = $this->product( 'preorder', '2027-01-05' );
		$soon = $this->product( 'coming_soon' );
		$norm = $this->product( '' );

		$this->assertSame( 'Pre-order now', Eaddon_Preorder::button_text( 'Add to cart', $pre ) );
		$this->assertSame( 'Coming soon', Eaddon_Preorder::button_text( 'Read more', $soon ) );
		$this->assertSame( 'Add to cart', Eaddon_Preorder::button_text( 'Add to cart', $norm ) );

		$line = Eaddon_Preorder::availability( array( 'availability' => 'Out of stock', 'class' => 'out-of-stock' ), $pre );
		$this->assertSame( 'Ships on 2027-01-05', $line['availability'] );
		$this->assertStringContainsString( 'eaddon-sale-mode--preorder', $line['class'] );

		$this->assertSame( array( 'availability' => 'In stock', 'class' => 'in-stock' ), Eaddon_Preorder::availability( array( 'availability' => 'In stock', 'class' => 'in-stock' ), $norm ) );

		$this->assertSame( '', Eaddon_Preorder::price_html( '<span>10</span>', $soon ), 'price hidden while coming soon' );
		$this->assertSame( '<span>10</span>', Eaddon_Preorder::price_html( '<span>10</span>', $pre ) );

		update_option( Eaddon_Shop_Tools::OPTION, array( 'po_enabled' => 'yes', 'cs_hide_price' => 'no' ) );
		$this->assertSame( '<span>10</span>', Eaddon_Preorder::price_html( '<span>10</span>', $soon ) );
	}

	public function test_the_note_for_a_product_names_the_date_in_the_shop_format() {
		update_option( 'date_format', 'j M Y' );
		$this->assertSame( 'Ships on 5 Jan 2027', Eaddon_Preorder::product_note( $this->product( 'preorder', '2027-01-05' ) ) );
		$this->assertSame( 'Ships as soon as it is in stock', Eaddon_Preorder::product_note( $this->product( 'preorder' ) ) );
		$this->assertSame( 'Available from 5 Jan 2027', Eaddon_Preorder::product_note( $this->product( 'coming_soon', '2027-01-05' ) ) );
		$this->assertSame( '', Eaddon_Preorder::product_note( $this->product( '' ) ) );
	}

	public function test_a_preorder_is_noted_in_the_cart_but_a_normal_item_is_not() {
		update_option( 'date_format', 'j M Y' );
		$rows = Eaddon_Preorder::cart_item_data( array(), array( 'data' => $this->product( 'preorder', '2027-01-05' ) ) );
		$this->assertSame( array( array( 'key' => 'Pre-order', 'value' => 'Ships on 5 Jan 2027' ) ), $rows );
		$this->assertSame( array(), Eaddon_Preorder::cart_item_data( array(), array( 'data' => $this->product( '' ) ) ) );
		$this->assertSame( array(), Eaddon_Preorder::cart_item_data( array(), array() ) );
	}
}
