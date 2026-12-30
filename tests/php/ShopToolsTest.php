<?php
use PHPUnit\Framework\TestCase;

/**
 * Shop tools settings: the defaults, how each kind of value is cleaned, form versus import behaviour,
 * and that a feature is only "on" with WooCommerce present.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ShopToolsTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		require_once dirname( __DIR__, 2 ) . '/includes/class-shop-tools.php';
	}

	public function test_every_feature_starts_off() {
		foreach ( Eaddon_Shop_Tools::features() as $feature => $prefix ) {
			$this->assertSame( 'no', Eaddon_Shop_Tools::get( $prefix . 'enabled' ), $feature );
			$this->assertFalse( Eaddon_Shop_Tools::is_on( $feature ), $feature );
		}
	}

	public function test_a_feature_is_on_only_when_switched_on() {
		update_option( Eaddon_Shop_Tools::OPTION, array( 'qt_enabled' => 'yes' ) );
		$this->assertTrue( Eaddon_Shop_Tools::is_on( 'quote' ) );
		$this->assertFalse( Eaddon_Shop_Tools::is_on( 'giftcard' ) );
		$this->assertFalse( Eaddon_Shop_Tools::is_on( 'no-such-feature' ) );
	}

	public function test_saved_values_win_over_defaults_and_unknown_keys_are_dropped() {
		update_option( Eaddon_Shop_Tools::OPTION, array( 'dd_days' => 30, 'bogus' => 'x' ) );
		$all = Eaddon_Shop_Tools::all();
		$this->assertSame( 30, $all['dd_days'] );
		$this->assertArrayNotHasKey( 'bogus', $all );
		$this->assertSame( Eaddon_Shop_Tools::defaults()['dd_lead'], $all['dd_lead'] );
	}

	public function test_a_broken_saved_option_falls_back_to_the_defaults() {
		update_option( Eaddon_Shop_Tools::OPTION, 'garbage' );
		$this->assertSame( Eaddon_Shop_Tools::defaults(), Eaddon_Shop_Tools::all() );
	}

	public function test_switches() {
		foreach ( array( 'yes', 'YES', '1', 'true', 'on', true ) as $on ) {
			$this->assertSame( 'yes', Eaddon_Shop_Tools::clean_value( 'switch', $on, 'no' ), var_export( $on, true ) );
		}
		foreach ( array( 'no', '', '0', 'maybe', false, 'off' ) as $off ) {
			$this->assertSame( 'no', Eaddon_Shop_Tools::clean_value( 'switch', $off, 'yes' ), var_export( $off, true ) );
		}
	}

	public function test_numbers_are_kept_inside_their_range_and_junk_falls_back() {
		$this->assertSame( 60, Eaddon_Shop_Tools::clean_value( 'int:1:60', '999', 14 ) );
		$this->assertSame( 1, Eaddon_Shop_Tools::clean_value( 'int:1:60', '-5', 14 ) );
		$this->assertSame( 20, Eaddon_Shop_Tools::clean_value( 'int:1:60', '20', 14 ) );
		$this->assertSame( 14, Eaddon_Shop_Tools::clean_value( 'int:1:60', 'abc', 14 ) );
		$this->assertSame( 14, Eaddon_Shop_Tools::clean_value( 'int:1:60', array( 5 ), 14 ), 'an array is never a number' );
	}

	public function test_choices_text_codes_and_emails() {
		$this->assertSame( 'city', Eaddon_Shop_Tools::clean_value( 'pick:city,first_name,someone', 'city', 'someone' ) );
		$this->assertSame( 'someone', Eaddon_Shop_Tools::clean_value( 'pick:city,first_name,someone', 'surname', 'someone' ) );

		$this->assertSame( 'Hello', Eaddon_Shop_Tools::clean_value( 'text:5', '<b>Hello world</b>', '' ), 'tags removed, cut to length' );
		$this->assertSame( "a\nb", Eaddon_Shop_Tools::clean_value( 'lines:100', "a\r\nb", '' ) );

		$this->assertSame( 'GC12', Eaddon_Shop_Tools::clean_value( 'code:6', 'gc-12!', '' ) );
		$this->assertSame( 'ABCDEF', Eaddon_Shop_Tools::clean_value( 'code:6', 'abcdefghij', '' ) );

		$this->assertSame( 'a@b.co', Eaddon_Shop_Tools::clean_value( 'email', 'a@b.co', 'x@y.zz' ) );
		$this->assertSame( 'x@y.zz', Eaddon_Shop_Tools::clean_value( 'email', 'not an email', 'x@y.zz' ) );
		$this->assertSame( '', Eaddon_Shop_Tools::clean_value( 'email', '', 'x@y.zz' ), 'empty is allowed (use the default sender)' );
	}

	public function test_hours_and_weekdays() {
		$this->assertSame( '', Eaddon_Shop_Tools::clean_value( 'hour', '', '' ) );
		$this->assertSame( '14', Eaddon_Shop_Tools::clean_value( 'hour', '14', '' ) );
		$this->assertSame( '23', Eaddon_Shop_Tools::clean_value( 'hour', '99', '' ) );
		$this->assertSame( '', Eaddon_Shop_Tools::clean_value( 'hour', 'noon', '' ) );

		$this->assertSame( '0,1,5', Eaddon_Shop_Tools::clean_value( 'weekdays', '5,1,0,1', '1,2' ), 'sorted, no duplicates' );
		$this->assertSame( '1,2', Eaddon_Shop_Tools::clean_value( 'weekdays', '9,x', '1,2' ), 'nothing valid keeps the old value' );
	}

	public function test_a_form_with_an_unticked_box_switches_it_off_but_keeps_other_missing_values() {
		$current = array_merge( Eaddon_Shop_Tools::defaults(), array( 'qt_enabled' => 'yes', 'qt_label' => 'Ask us', 'dd_days' => 30 ) );
		$out     = Eaddon_Shop_Tools::clean( array( 'dd_days' => '10' ), $current, true );

		$this->assertSame( 'no', $out['qt_enabled'], 'an unticked box sends nothing, so it means no' );
		$this->assertSame( 'Ask us', $out['qt_label'], 'a text field that was not posted keeps its value' );
		$this->assertSame( 10, $out['dd_days'] );
	}

	public function test_an_import_never_switches_things_off_by_leaving_them_out() {
		$current = array_merge( Eaddon_Shop_Tools::defaults(), array( 'qt_enabled' => 'yes' ) );
		$out     = Eaddon_Shop_Tools::clean( array(), $current, false );
		$this->assertSame( 'yes', $out['qt_enabled'] );
	}

	public function test_unknown_form_fields_are_ignored() {
		$out = Eaddon_Shop_Tools::clean( array( 'evil' => '<script>', 'qt_label' => 'Hi' ), array(), true );
		$this->assertArrayNotHasKey( 'evil', $out );
		$this->assertSame( 'Hi', $out['qt_label'] );
	}

	public function test_every_default_passes_its_own_cleaning_unchanged() {
		$defaults = Eaddon_Shop_Tools::defaults();
		$cleaned  = Eaddon_Shop_Tools::clean( $defaults, array(), true );
		foreach ( $defaults as $key => $value ) {
			$this->assertSame( $value, $cleaned[ $key ], $key );
		}
	}

	public function test_number_helper_clamps() {
		update_option( Eaddon_Shop_Tools::OPTION, array( 'ac_wait' => 5000 ) );
		$this->assertSame( 1440, Eaddon_Shop_Tools::number( 'ac_wait', 15, 1440 ) );
	}
}
