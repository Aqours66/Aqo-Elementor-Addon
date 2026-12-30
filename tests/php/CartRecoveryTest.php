<?php
use PHPUnit\Framework\TestCase;

/**
 * Abandoned cart recovery, the rules: tokens, what is kept of a cart, which reminder is due and when,
 * when a cart counts as abandoned, filling the email text and making it safe HTML.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CartRecoveryTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		require_once dirname( __DIR__, 2 ) . '/includes/class-shop-tools.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-cart-recovery.php';
	}

	public function test_tokens_are_32_hex_characters_and_never_repeat() {
		$a = Imagint_Cart_Recovery::new_token();
		$b = Imagint_Cart_Recovery::new_token();
		$this->assertTrue( Imagint_Cart_Recovery::is_token( $a ) );
		$this->assertNotSame( $a, $b );

		foreach ( array( '', 'short', str_repeat( 'g', 32 ), strtoupper( $a ), $a . 'x', "../../etc/passwd", array( $a ), null ) as $bad ) {
			$this->assertFalse( Imagint_Cart_Recovery::is_token( $bad ), is_array( $bad ) ? 'array' : (string) $bad );
		}
	}

	public function test_only_product_variation_quantity_and_attributes_are_kept_from_a_cart() {
		$items = Imagint_Cart_Recovery::clean_items(
			array(
				'k1' => array(
					'product_id'   => '12',
					'variation_id' => '34',
					'quantity'     => '3',
					'variation'    => array( 'attribute_pa_color' => 'Red', 'attribute_size' => '<b>M</b>', 'nested' => array( 'x' ) ),
					'data'         => 'a whole product object',
					'line_total'   => 999,
				),
			)
		);

		$this->assertSame(
			array(
				array(
					'product_id'   => 12,
					'variation_id' => 34,
					'qty'          => 3,
					'variation'    => array( 'attribute_pa_color' => 'Red', 'attribute_size' => 'M' ),
				),
			),
			$items
		);
	}

	public function test_quantities_are_kept_sensible_and_broken_items_skipped() {
		$items = Imagint_Cart_Recovery::clean_items(
			array(
				array( 'product_id' => 1, 'quantity' => 0 ),
				array( 'product_id' => 2, 'quantity' => 100000 ),
				array( 'product_id' => 0, 'quantity' => 1 ),
				'not an item',
				array( 'quantity' => 1 ),
			)
		);
		$this->assertCount( 2, $items );
		$this->assertSame( 1, $items[0]['qty'] );
		$this->assertSame( 999, $items[1]['qty'] );
	}

	public function test_gift_cards_with_a_typed_amount_are_left_out_and_the_list_is_capped() {
		$items = Imagint_Cart_Recovery::clean_items( array( array( 'product_id' => 5, 'quantity' => 1, 'imagint_gc' => array( 'amount' => 50 ) ), array( 'product_id' => 6, 'quantity' => 1 ) ) );
		$this->assertSame( array( 6 ), array_column( $items, 'product_id' ) );

		$many = array();
		for ( $i = 1; $i <= 80; $i++ ) {
			$many[] = array( 'product_id' => $i, 'quantity' => 1 );
		}
		$this->assertCount( Imagint_Cart_Recovery::MAX_ITEMS, Imagint_Cart_Recovery::clean_items( $many ) );
	}

	public function test_the_first_reminder_is_due_at_once_the_others_after_their_delay() {
		$now    = 1_000_000_000;
		$delays = array( 2 => 24, 3 => 72 );

		$this->assertSame( 1, Imagint_Cart_Recovery::due_step( 0, 3, 0, $now, $delays ) );

		$this->assertSame( 0, Imagint_Cart_Recovery::due_step( 1, 3, $now - 23 * HOUR_IN_SECONDS, $now, $delays ), '23 hours: too early' );
		$this->assertSame( 2, Imagint_Cart_Recovery::due_step( 1, 3, $now - 24 * HOUR_IN_SECONDS, $now, $delays ), 'exactly 24 hours' );

		$this->assertSame( 0, Imagint_Cart_Recovery::due_step( 2, 3, $now - 71 * HOUR_IN_SECONDS, $now, $delays ) );
		$this->assertSame( 3, Imagint_Cart_Recovery::due_step( 2, 3, $now - 72 * HOUR_IN_SECONDS, $now, $delays ) );
	}

	public function test_no_reminder_after_the_last_one() {
		$now = 1_000_000_000;
		$this->assertSame( 0, Imagint_Cart_Recovery::due_step( 2, 2, 0, $now, array( 2 => 1, 3 => 1 ) ), 'only two reminders wanted' );
		$this->assertSame( 0, Imagint_Cart_Recovery::due_step( 3, 3, 0, $now, array() ) );
		$this->assertSame( 1, Imagint_Cart_Recovery::due_step( 0, 99, 0, $now, array() ), 'the maximum is kept to 3, not trusted' );
		$this->assertSame( 0, Imagint_Cart_Recovery::due_step( 3, 99, 0, $now, array() ) );
	}

	public function test_a_missing_delay_falls_back_to_a_day() {
		$now = 1_000_000_000;
		$this->assertSame( 0, Imagint_Cart_Recovery::due_step( 1, 3, $now - 23 * HOUR_IN_SECONDS, $now, array() ) );
		$this->assertSame( 2, Imagint_Cart_Recovery::due_step( 1, 3, $now - 25 * HOUR_IN_SECONDS, $now, array() ) );
	}

	public function test_a_cart_is_abandoned_after_the_wait() {
		$now = 1_000_000_000;
		$this->assertFalse( Imagint_Cart_Recovery::is_abandoned( $now - 59 * MINUTE_IN_SECONDS, $now, 60 ) );
		$this->assertTrue( Imagint_Cart_Recovery::is_abandoned( $now - 60 * MINUTE_IN_SECONDS, $now, 60 ) );
		$this->assertTrue( Imagint_Cart_Recovery::is_abandoned( $now - DAY_IN_SECONDS, $now, 60 ) );
	}

	public function test_placeholders_are_filled_and_unknown_ones_left_alone() {
		$text = Imagint_Cart_Recovery::render( 'Hi {name}, see {recover_link} {unknown}', array( 'name' => 'Anna', 'recover_link' => 'https://x.test/?a=1' ) );
		$this->assertSame( 'Hi Anna, see https://x.test/?a=1 {unknown}', $text );
	}

	public function test_a_value_with_a_placeholder_in_it_is_not_filled_again() {
		$text = Imagint_Cart_Recovery::render( '{name} / {cart_items}', array( 'name' => '{cart_items}', 'cart_items' => 'SECRET' ) );
		$this->assertSame( '{cart_items} / SECRET', $text, 'a typed name cannot pull other values into the email' );
	}

	public function test_the_email_html_is_escaped_clickable_and_keeps_line_breaks() {
		$html = Imagint_Cart_Recovery::to_html( "Hi <script>alert(1)</script>\nopen https://shop.test/?imagint_recover=abc" );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
		$this->assertStringContainsString( '<br />', $html );
		$this->assertStringContainsString( '<a href="https://shop.test/?imagint_recover=abc">', $html );
	}

	public function test_first_name() {
		$this->assertSame( 'Anna', Imagint_Cart_Recovery::first_name( 'Anna Lee' ) );
		$this->assertSame( 'Anna', Imagint_Cart_Recovery::first_name( '  Anna  ' ) );
		$this->assertSame( 'there', Imagint_Cart_Recovery::first_name( '' ) );
	}

	public function test_an_item_already_in_the_cart_is_recognised() {
		$lines = array( array( 'product_id' => 5, 'variation_id' => 7, 'variation' => array( 'a' => 'red' ) ) );
		$item  = array( 'product_id' => 5, 'variation_id' => 7, 'variation' => array( 'a' => 'red' ) );
		$this->assertTrue( Imagint_Cart_Recovery::in_cart( $lines, $item ) );
		$this->assertFalse( Imagint_Cart_Recovery::in_cart( $lines, array_merge( $item, array( 'variation_id' => 8 ) ) ) );
	}

	public function test_the_links_carry_the_token() {
		$this->assertStringContainsString( 'imagint_recover=abc', Imagint_Cart_Recovery::recover_url( 'abc' ) );
		$this->assertStringContainsString( 'imagint_unsub=abc', Imagint_Cart_Recovery::unsubscribe_url( 'abc' ) );
		$this->assertNotSame( Imagint_Cart_Recovery::recover_url( 'abc' ), Imagint_Cart_Recovery::unsubscribe_url( 'abc' ) );
	}

	public function test_the_second_and_third_delays_come_from_the_settings() {
		update_option( Imagint_Shop_Tools::OPTION, array( 'ac_delay2' => 6, 'ac_delay3' => 9999 ) );
		$this->assertSame( array( 2 => 6, 3 => 720 ), Imagint_Cart_Recovery::delays() );
	}

	public function test_carts_still_waiting_do_not_take_places_in_the_batch() {
		class_exists( 'WooCommerce' ) || eval( 'class WooCommerce {}' );
		update_option( Imagint_Shop_Tools::OPTION, array( 'ac_enabled' => 'yes', 'ac_delay2' => 24, 'ac_delay3' => 72 ) );
		$GLOBALS['wpdb'] = new class() {
			public $prefix = 'wp_';
			public $select = array();
			public function __call( $name, $args ) {
				return '';
			}
			public function prepare( $sql, ...$args ) {
				$this->select = false !== strpos( $sql, 'SELECT *' ) ? array( $sql, $args ) : $this->select;
				return $sql;
			}
			public function get_results() {
				return array();
			}
		};
		update_option( Imagint_Cart_Recovery::DB_OPTION, Imagint_Cart_Recovery::DB_VERSION );

		Imagint_Cart_Recovery::run();

		list( $sql, $args ) = $GLOBALS['wpdb']->select;
		$this->assertStringContainsString( 'emails_sent = 1 AND last_email <= %s', $sql );
		$this->assertLessThan( strpos( $sql, 'LIMIT' ), strpos( $sql, 'last_email <=' ), 'filtered before the limit' );
		$this->assertEqualsWithDelta( time() - 24 * HOUR_IN_SECONDS, strtotime( $args[1] . ' UTC' ), 5 );
		$this->assertEqualsWithDelta( time() - 72 * HOUR_IN_SECONDS, strtotime( $args[2] . ' UTC' ), 5 );
	}
}
