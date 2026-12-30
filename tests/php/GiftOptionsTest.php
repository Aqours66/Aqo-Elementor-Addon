<?php
use PHPUnit\Framework\TestCase;

/**
 * Gift options: prices typed by people, wrap styles, what a visitor may choose, the fee (free above an
 * amount, left out when nothing ships) and what is written to the order and shown in the emails.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class GiftOptionsTest extends TestCase {

	protected function setUp(): void {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', __DIR__ . '/' );
		}
		require_once __DIR__ . '/bootstrap.php';
		eaa_stub_reset();

		if ( ! function_exists( 'sanitize_text_field' ) ) {
			function sanitize_text_field( $v ) {
				return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $v ) ) );
			}
			function sanitize_textarea_field( $v ) {
				return trim( strip_tags( (string) $v ) );
			}
			function sanitize_title( $v ) {
				return trim( strtolower( preg_replace( '/[^a-z0-9]+/i', '-', (string) $v ) ), '-' );
			}
			function sanitize_key( $v ) {
				return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $v ) );
			}
			function absint( $v ) {
				return abs( (int) $v );
			}
			function apply_filters( $hook, $value ) {
				return $value;
			}
			function wp_strip_all_tags( $v ) {
				return strip_tags( (string) $v );
			}
			function wc_price( $amount ) {
				return '<span>RM&nbsp;' . number_format( (float) $amount, 2 ) . '</span>';
			}
			function WC() {
				return $GLOBALS['eaa_gift_wc'];
			}
		}
		require_once __DIR__ . '/gift-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-gift-options.php';
		$GLOBALS['eaa_gift_wc'] = new EAA_Gift_WC( 100.0, true );
	}

	private static function opts( array $extra = array() ) {
		$GLOBALS['eaa_stub']['options'][ Imagint_Gift_Options::OPTION ] = array_merge( array( 'enabled' => 'yes' ), $extra );
	}

	/* ---- typed values ---- */

	public function test_prices_are_read_the_way_people_type_them() {
		$this->assertSame( 5.0, Imagint_Gift_Options::to_number( '5' ) );
		$this->assertSame( 5.5, Imagint_Gift_Options::to_number( '5,50' ) );
		$this->assertSame( 5.2, Imagint_Gift_Options::to_number( 'RM 5.20' ) );
		$this->assertSame( 1000.5, Imagint_Gift_Options::to_number( '1,000.50' ) );
		$this->assertSame( 0.0, Imagint_Gift_Options::to_number( 'abc' ) );
		$this->assertSame( 3.0, Imagint_Gift_Options::to_number( '-3' ) );
	}

	public function test_no_style_lines_means_one_style_named_after_the_label() {
		$s = array_merge( Imagint_Gift_Options::defaults(), array( 'wrap_label' => 'Gift wrap', 'wrap_price' => '4' ) );
		$this->assertSame( array( array( 'name' => 'Gift wrap', 'price' => 4.0 ) ), Imagint_Gift_Options::styles( $s ) );
	}

	public function test_style_lines_with_and_without_a_price_and_a_blank_name() {
		$s = array_merge( Imagint_Gift_Options::defaults(), array( 'wrap_price' => '3', 'wrap_styles' => "Kraft | 4\n\n | 9\nRibbon" ) );
		$this->assertSame(
			array(
				array( 'name' => 'Kraft', 'price' => 4.0 ),
				array( 'name' => 'Ribbon', 'price' => 3.0 ),
			),
			Imagint_Gift_Options::styles( $s )
		);
	}

	public function test_at_most_six_styles() {
		$lines = array();
		for ( $i = 1; $i <= 9; $i++ ) {
			$lines[] = "Style $i | $i";
		}
		$s = array_merge( Imagint_Gift_Options::defaults(), array( 'wrap_styles' => implode( "\n", $lines ) ) );
		$this->assertCount( 6, Imagint_Gift_Options::styles( $s ) );
	}

	/* ---- saving the settings ---- */

	public function test_an_unticked_box_is_off_and_numbers_stay_in_range() {
		$clean = Imagint_Gift_Options::clean_settings( array( 'max_length' => '9999', 'free_over' => '0', 'tax_class' => 'Reduced Rate' ) );
		$this->assertSame( 'no', $clean['enabled'] );
		$this->assertSame( 'no', $clean['wrap'] );
		$this->assertSame( 500, $clean['max_length'] );
		$this->assertSame( '', $clean['free_over'] );
		$this->assertSame( 'reduced-rate', $clean['tax_class'] );

		$clean = Imagint_Gift_Options::clean_settings( array( 'enabled' => '1', 'max_length' => '3', 'free_over' => '150' ) );
		$this->assertSame( 'yes', $clean['enabled'] );
		$this->assertSame( 50, $clean['max_length'] );
		$this->assertSame( '150', $clean['free_over'] );
	}

	public function test_empty_labels_fall_back_to_the_defaults() {
		$clean = Imagint_Gift_Options::clean_settings( array( 'wrap_label' => '   ', 'title' => '<b></b>' ) );
		$this->assertSame( 'Gift wrap', $clean['wrap_label'] );
		$this->assertSame( 'Gift options', $clean['title'] );
	}

	public function test_the_feature_is_off_until_switched_on() {
		$this->assertFalse( Imagint_Gift_Options::is_enabled() );
		self::opts();
		$this->assertTrue( Imagint_Gift_Options::is_enabled() );
	}

	/* ---- what the visitor may choose ---- */

	public function test_a_choice_is_cleaned() {
		$s     = array_merge( Imagint_Gift_Options::defaults(), array( 'wrap_styles' => "A | 1\nB | 2", 'max_length' => 50 ) );
		$state = Imagint_Gift_Options::clean_state(
			array(
				'wrap'    => '1',
				'style'   => '7',
				'to'      => '<b>Mum</b>',
				'message' => str_repeat( 'x', 80 ),
			),
			$s
		);
		$this->assertTrue( $state['wrap'] );
		$this->assertSame( 0, $state['style'] );
		$this->assertSame( 'Mum', $state['to'] );
		$this->assertSame( 50, strlen( $state['message'] ) );
	}

	public function test_a_choice_for_a_switched_off_part_is_dropped() {
		$s     = array_merge( Imagint_Gift_Options::defaults(), array( 'wrap' => 'no', 'message' => 'no' ) );
		$state = Imagint_Gift_Options::clean_state( array( 'wrap' => 1, 'to' => 'Mum', 'message' => 'Hi' ), $s );
		$this->assertFalse( $state['wrap'] );
		$this->assertSame( '', $state['to'] );
		$this->assertSame( '', $state['message'] );
	}

	public function test_the_name_needs_the_message_to_be_on() {
		$s     = array_merge( Imagint_Gift_Options::defaults(), array( 'message' => 'no', 'to_field' => 'yes' ) );
		$state = Imagint_Gift_Options::clean_state( array( 'to' => 'Mum' ), $s );
		$this->assertSame( '', $state['to'] );
	}

	public function test_classic_checkout_fields_become_a_choice() {
		self::opts();
		$state = Imagint_Gift_Options::state_from_fields( array( 'imagint_gift_wrap' => '1', 'imagint_gift_message' => 'Happy birthday' ) );
		$this->assertTrue( $state['wrap'] );
		$this->assertSame( 'Happy birthday', $state['message'] );
		$state = Imagint_Gift_Options::state_from_fields( array( 'imagint_gift_message' => 'Hi' ) );
		$this->assertFalse( $state['wrap'], 'an unticked box is not posted' );
	}

	/* ---- the fee ---- */

	private static function ticked( $style = 0 ) {
		return array( 'wrap' => true, 'style' => $style, 'to' => '', 'message' => '' );
	}

	public function test_no_fee_unless_the_wrap_is_ticked() {
		$s = Imagint_Gift_Options::defaults();
		$this->assertNull( Imagint_Gift_Options::fee_for( array_merge( self::ticked(), array( 'wrap' => false ) ), $s, 10 ) );
		$this->assertSame( array( 'label' => 'Gift wrap', 'amount' => 5.0 ), Imagint_Gift_Options::fee_for( self::ticked(), $s, 10 ) );
	}

	public function test_a_chosen_style_sets_the_price_and_the_name() {
		$s   = array_merge( Imagint_Gift_Options::defaults(), array( 'wrap_styles' => "Kraft | 4\nRibbon | 6" ) );
		$fee = Imagint_Gift_Options::fee_for( self::ticked( 1 ), $s, 10 );
		$this->assertSame( 'Gift wrap (Ribbon)', $fee['label'] );
		$this->assertSame( 6.0, $fee['amount'] );
	}

	public function test_free_exactly_at_the_amount_and_not_below() {
		$s = array_merge( Imagint_Gift_Options::defaults(), array( 'free_over' => '100' ) );
		$this->assertSame( 5.0, Imagint_Gift_Options::fee_for( self::ticked(), $s, 99.99 )['amount'] );
		$this->assertSame( 0.0, Imagint_Gift_Options::fee_for( self::ticked(), $s, 100 )['amount'] );
	}

	public function test_a_free_wrap_shows_as_free() {
		$this->assertSame( 'Free', Imagint_Gift_Options::price_text( 5, true ) );
		$this->assertSame( 'Free', Imagint_Gift_Options::price_text( 0, false ) );
		$this->assertSame( "RM\xC2\xA05.00", Imagint_Gift_Options::price_text( 5, false ) );
	}

	/* ---- the cart ---- */

	public function test_an_empty_cart_and_a_virtual_cart_cannot_be_wrapped() {
		$s = Imagint_Gift_Options::defaults();
		$this->assertFalse( Imagint_Gift_Options::cart_qualifies( new EAA_Gift_Cart( 0.0, true, true ), $s ) );
		$this->assertFalse( Imagint_Gift_Options::cart_qualifies( new EAA_Gift_Cart( 50.0, false ), $s ) );
		$this->assertTrue( Imagint_Gift_Options::cart_qualifies( new EAA_Gift_Cart( 50.0, true ), $s ) );
		$s['physical_only'] = 'no';
		$this->assertTrue( Imagint_Gift_Options::cart_qualifies( new EAA_Gift_Cart( 50.0, false ), $s ) );
	}

	public function test_the_fee_is_added_to_the_cart_with_the_tax_setting() {
		self::opts( array( 'wrap' => 'yes', 'taxable' => 'yes', 'tax_class' => 'reduced-rate' ) );
		$GLOBALS['eaa_gift_wc']->session->set( Imagint_Gift_Options::SESSION, array( 'wrap' => 1 ) );
		Imagint_Gift_Options::add_fee( $GLOBALS['eaa_gift_wc']->cart );
		$this->assertSame( array( array( 'Gift wrap', 5.0, true, 'reduced-rate' ) ), $GLOBALS['eaa_gift_wc']->cart->fees );
	}

	public function test_no_fee_line_when_not_ticked_when_free_or_when_nothing_ships() {
		self::opts( array( 'free_over' => '50' ) );
		$cart = $GLOBALS['eaa_gift_wc']->cart;
		$GLOBALS['eaa_gift_wc']->session->set( Imagint_Gift_Options::SESSION, array( 'wrap' => 1 ) );
		Imagint_Gift_Options::add_fee( $cart );
		$this->assertSame( array(), $cart->fees, 'subtotal 100 reaches the free amount' );

		self::opts();
		$GLOBALS['eaa_gift_wc']->session->set( Imagint_Gift_Options::SESSION, array( 'wrap' => 0 ) );
		Imagint_Gift_Options::add_fee( $cart );
		$this->assertSame( array(), $cart->fees, 'not ticked' );

		$GLOBALS['eaa_gift_wc']->session->set( Imagint_Gift_Options::SESSION, array( 'wrap' => 1 ) );
		$virtual = new EAA_Gift_Cart( 100.0, false );
		Imagint_Gift_Options::add_fee( $virtual );
		$this->assertSame( array(), $virtual->fees, 'nothing to ship' );
	}

	public function test_forgetting_clears_the_choice() {
		self::opts();
		$GLOBALS['eaa_gift_wc']->session->set( Imagint_Gift_Options::SESSION, array( 'wrap' => 1, 'message' => 'Hi' ) );
		Imagint_Gift_Options::forget();
		$state = Imagint_Gift_Options::state();
		$this->assertFalse( $state['wrap'] );
		$this->assertSame( '', $state['message'] );
	}

	/* ---- the order ---- */

	public function test_the_order_keeps_what_was_chosen_and_nothing_else() {
		self::opts( array( 'wrap_styles' => "Kraft | 4\nRibbon | 6" ) );
		$order = new EAA_Gift_Order();
		Imagint_Gift_Options::save_to_order( $order, array( 'wrap' => true, 'style' => 1, 'to' => 'Mum', 'message' => '' ) );
		$this->assertSame(
			array(
				Imagint_Gift_Options::META_WRAP => 'Ribbon',
				Imagint_Gift_Options::META_TO   => 'Mum',
			),
			$order->meta
		);
	}

	public function test_a_message_without_a_wrap_is_still_kept() {
		self::opts();
		$order = new EAA_Gift_Order();
		Imagint_Gift_Options::save_to_order( $order, array( 'wrap' => false, 'style' => 0, 'to' => '', 'message' => 'Hi' ) );
		$this->assertSame( array( Imagint_Gift_Options::META_MESSAGE => 'Hi' ), $order->meta );
	}

	public function test_nothing_is_saved_when_there_is_nothing_to_ship() {
		self::opts();
		$GLOBALS['eaa_gift_wc']->cart = new EAA_Gift_Cart( 100.0, false );
		$order                        = new EAA_Gift_Order();
		Imagint_Gift_Options::save_to_order( $order, array( 'wrap' => true, 'style' => 0, 'to' => 'Mum', 'message' => 'Hi' ) );
		$this->assertSame( array(), $order->meta );
	}

	public function test_emails_and_order_pages_list_the_gift_details() {
		$order = new EAA_Gift_Order(
			array(
				Imagint_Gift_Options::META_WRAP    => 'Kraft',
				Imagint_Gift_Options::META_MESSAGE => 'Hi',
			)
		);
		$this->assertSame( array( 'Gift wrap' => 'Kraft', 'Gift message' => 'Hi' ), Imagint_Gift_Options::order_details( $order ) );
		$fields = Imagint_Gift_Options::email_fields( array( 'other' => array( 'label' => 'x', 'value' => 'y' ) ), true, $order );
		$this->assertSame( 3, count( $fields ) );
		$this->assertSame( array(), Imagint_Gift_Options::order_details( new EAA_Gift_Order() ) );
	}
}
