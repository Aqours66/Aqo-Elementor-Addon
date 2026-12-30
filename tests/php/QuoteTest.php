<?php
use PHPUnit\Framework\TestCase;

/**
 * Request a quote, the rules: what a visitor's form is cleaned to, the trap field, the items, the
 * email text, and quote-only products.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class QuoteTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		require_once dirname( __DIR__, 2 ) . '/includes/class-shop-tools.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-quote.php';
	}

	private function form( array $over = array() ) {
		return array_merge( array( 'name' => 'Anna Lee', 'email' => 'anna@example.test', 'phone' => '+60 12-345 6789', 'company' => 'Acme', 'message' => "Hello\nI need 50." ), $over );
	}

	private function on( array $over = array() ) {
		return array_merge( array( 'qt_phone' => 'yes', 'qt_company' => 'yes' ), $over );
	}

	public function test_a_good_form_is_cleaned_and_accepted() {
		$r = Imagint_Quote::clean_request( $this->form(), $this->on() );
		$this->assertSame( array(), $r['errors'] );
		$this->assertSame(
			array( 'name' => 'Anna Lee', 'email' => 'anna@example.test', 'phone' => '+60 12-345 6789', 'company' => 'Acme', 'message' => "Hello\nI need 50." ),
			$r['data']
		);
	}

	public function test_a_name_and_a_valid_email_are_needed() {
		$r = Imagint_Quote::clean_request( $this->form( array( 'name' => 'A', 'email' => 'nope' ) ), $this->on() );
		$this->assertNull( $r['data'] );
		$this->assertSame( array( 'name', 'email' ), array_keys( $r['errors'] ) );

		$this->assertArrayHasKey( 'email', Imagint_Quote::clean_request( $this->form( array( 'email' => '' ) ), $this->on() )['errors'] );
		$this->assertArrayHasKey( 'name', Imagint_Quote::clean_request( array( 'email' => 'a@b.co' ), $this->on() )['errors'] );
	}

	public function test_the_hidden_trap_field_marks_a_bot() {
		$r = Imagint_Quote::clean_request( $this->form( array( 'website' => 'http://spam.test' ) ), $this->on() );
		$this->assertNull( $r['data'] );
		$this->assertArrayHasKey( 'spam', $r['errors'] );
	}

	public function test_phone_and_company_are_only_kept_when_the_form_asks_for_them() {
		$r = Imagint_Quote::clean_request( $this->form(), array( 'qt_phone' => 'no', 'qt_company' => 'no' ) );
		$this->assertSame( '', $r['data']['phone'] );
		$this->assertSame( '', $r['data']['company'] );
	}

	public function test_text_is_stripped_of_markup_and_cut_to_length() {
		$r = Imagint_Quote::clean_request( $this->form( array( 'name' => '<b>Anna</b><script>x()</script>', 'message' => str_repeat( 'x', 5000 ), 'phone' => 'call 555-1234 <now>' ) ), $this->on() );
		$this->assertSame( 'Annax()', $r['data']['name'] );
		$this->assertSame( 2000, strlen( $r['data']['message'] ) );
		$this->assertSame( '555-1234', trim( preg_replace( '/\s+/', ' ', $r['data']['phone'] ) ), 'only phone characters survive' );
	}

	public function test_values_that_are_not_text_are_ignored() {
		$r = Imagint_Quote::clean_request( array( 'name' => array( 'a' ), 'email' => array( 'a@b.co' ), 'message' => new stdClass() ), $this->on() );
		$this->assertNull( $r['data'] );
	}

	public function test_items_are_cleaned_merged_and_capped() {
		$items = Imagint_Quote::clean_items(
			array(
				array( 'product_id' => 5, 'qty' => 2 ),
				array( 'product_id' => 5, 'qty' => 3 ),
				array( 'product_id' => 5, 'variation_id' => 9, 'qty' => 1 ),
				array( 'product_id' => 6, 'qty' => 99999 ),
				array( 'product_id' => 0 ),
				'junk',
			)
		);
		$this->assertSame(
			array(
				array( 'product_id' => 5, 'variation_id' => 0, 'qty' => 5 ),
				array( 'product_id' => 5, 'variation_id' => 9, 'qty' => 1 ),
				array( 'product_id' => 6, 'variation_id' => 0, 'qty' => 999 ),
			),
			$items
		);

		$many = array();
		for ( $i = 1; $i <= 60; $i++ ) {
			$many[] = array( 'product_id' => $i, 'qty' => 1 );
		}
		$this->assertCount( Imagint_Quote::MAX_ITEMS, Imagint_Quote::clean_items( $many ) );
	}

	public function test_the_email_to_the_shop_has_everything_and_the_edit_link() {
		$text = Imagint_Quote::email_text(
			array( 'name' => 'Anna', 'email' => 'a@b.co', 'phone' => '123', 'company' => 'Acme', 'message' => 'Need 50' ),
			array( 'Widget x 2', 'Gadget x 1' ),
			'cart',
			'https://shop.test/wp-admin/post.php?post=9'
		);
		foreach ( array( 'Anna', 'a@b.co', '123', 'Acme', 'the cart', '- Widget x 2', '- Gadget x 1', 'Need 50', 'post=9' ) as $needle ) {
			$this->assertStringContainsString( $needle, $text, $needle );
		}

		$bare = Imagint_Quote::email_text( array( 'name' => 'Anna', 'email' => 'a@b.co', 'phone' => '', 'company' => '', 'message' => '' ), array( 'X x 1' ), 'product', '' );
		$this->assertStringNotContainsString( 'Phone', $bare );
		$this->assertStringNotContainsString( 'Company', $bare );
		$this->assertStringNotContainsString( 'Message', $bare );
		$this->assertStringContainsString( 'a product page', $bare );
	}

	public function test_every_error_key_has_text() {
		foreach ( array( 'name', 'email', 'items', 'rate', 'spam' ) as $key ) {
			$this->assertNotSame( '', Imagint_Quote::error_text( $key ), $key );
		}
		$this->assertSame( Imagint_Quote::error_text( 'spam' ), Imagint_Quote::error_text( 'unknown' ) );
	}

	public function test_a_quote_only_product_cannot_be_bought_and_has_no_price() {
		update_option( Imagint_Shop_Tools::OPTION, array( 'qt_hide_price' => 'yes' ) );
		$only   = new EaaProduct( 3, array( Imagint_Quote::META_ONLY => 'yes' ) );
		$normal = new EaaProduct( 4, array( Imagint_Quote::META_ONLY => 'no' ) );

		$this->assertTrue( Imagint_Quote::is_quote_only( $only ) );
		$this->assertFalse( Imagint_Quote::is_quote_only( $normal ) );
		$this->assertFalse( Imagint_Quote::is_quote_only( null ) );

		$this->assertFalse( Imagint_Quote::is_purchasable( true, $only ) );
		$this->assertTrue( Imagint_Quote::is_purchasable( true, $normal ) );
		$this->assertSame( '', Imagint_Quote::price_html( '<b>10</b>', $only ) );
		$this->assertSame( '<b>10</b>', Imagint_Quote::price_html( '<b>10</b>', $normal ) );

		update_option( Imagint_Shop_Tools::OPTION, array( 'qt_hide_price' => 'no' ) );
		$this->assertSame( '<b>10</b>', Imagint_Quote::price_html( '<b>10</b>', $only ), 'the price can be kept' );
	}

	public function test_a_variation_follows_its_parent() {
		$GLOBALS['eaa_f']['products'][30] = new EaaProduct( 30, array( Imagint_Quote::META_ONLY => 'yes' ) );
		$this->assertTrue( Imagint_Quote::is_quote_only( new EaaProduct( 31, array(), 'variation', 30 ) ) );
	}
}
