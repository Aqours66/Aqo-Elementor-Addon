<?php
use PHPUnit\Framework\TestCase;

/**
 * Delivery date and time slot: blackout and slot parsing, which dates are offered (lead time, cut-off,
 * weekdays, blackout days, full days, window), and the check that runs again when the order is placed.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class DeliveryDateTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		require_once dirname( __DIR__, 2 ) . '/includes/class-shop-tools.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-preorder.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-delivery-date.php';
	}

	private function settings( array $over = array() ) {
		return array_merge(
			array(
				'dd_days'     => 7,
				'dd_lead'     => 1,
				'dd_cutoff'   => '',
				'dd_weekdays' => '0,1,2,3,4,5,6',
				'dd_blackout' => '',
			),
			$over
		);
	}

	// 2026-12-21 is a Monday.

	public function test_blackout_dates_and_ranges() {
		$out = Imagint_Delivery_Date::parse_blackout( "2026-12-25\n2026-12-30..2027-01-01\n\nnot a date\n2026-12-25\n2027-01-05..2027-01-03" );
		$this->assertSame( array( '2026-12-25', '2026-12-30', '2026-12-31', '2027-01-01' ), $out, 'duplicates once, bad lines and reversed ranges skipped' );
	}

	public function test_a_huge_blackout_range_cannot_run_away() {
		$out = Imagint_Delivery_Date::parse_blackout( '2000-01-01..2099-12-31' );
		$this->assertLessThanOrEqual( 366, count( $out ), 'a range is at most a year' );
	}

	public function test_time_slots_are_cleaned_deduplicated_and_capped() {
		$this->assertSame( array( '09:00-12:00', '13:00-17:00' ), Imagint_Delivery_Date::parse_slots( "09:00-12:00\n\n13:00-17:00\n09:00-12:00" ) );

		$many = implode( "\n", range( 1, 40 ) );
		$this->assertCount( Imagint_Delivery_Date::MAX_SLOTS, Imagint_Delivery_Date::parse_slots( $many ) );

		$this->assertSame( array( 'Morning' ), Imagint_Delivery_Date::parse_slots( '<b>Morning</b>' ) );
	}

	public function test_the_earliest_date_follows_the_lead_time() {
		$dates = Imagint_Delivery_Date::available_dates( $this->settings( array( 'dd_lead' => 2 ) ), '2026-12-21', 10 );
		$this->assertSame( '2026-12-23', $dates[0] );
		$this->assertCount( 7, $dates );

		$today = Imagint_Delivery_Date::available_dates( $this->settings( array( 'dd_lead' => 0 ) ), '2026-12-21', 10 );
		$this->assertSame( '2026-12-21', $today[0], 'lead 0 allows today' );
	}

	public function test_after_the_cutoff_hour_today_counts_as_one_day_later() {
		$s = $this->settings( array( 'dd_lead' => 0, 'dd_cutoff' => '14' ) );
		$this->assertSame( '2026-12-21', Imagint_Delivery_Date::available_dates( $s, '2026-12-21', 13 )[0] );
		$this->assertSame( '2026-12-22', Imagint_Delivery_Date::available_dates( $s, '2026-12-21', 14 )[0], 'at the cut-off hour' );
		$this->assertSame( '2026-12-22', Imagint_Delivery_Date::available_dates( $s, '2026-12-21', 20 )[0] );
	}

	public function test_only_the_chosen_weekdays_are_offered() {
		$weekdays = Imagint_Delivery_Date::available_dates( $this->settings( array( 'dd_weekdays' => '1,2,3,4,5', 'dd_days' => 14 ) ), '2026-12-21', 0 );
		foreach ( $weekdays as $d ) {
			$this->assertContains( (int) gmdate( 'w', strtotime( $d . ' UTC' ) ), array( 1, 2, 3, 4, 5 ), $d );
		}
		$this->assertNotContains( '2026-12-26', $weekdays, 'a Saturday' );
		$this->assertNotContains( '2026-12-27', $weekdays, 'a Sunday' );
	}

	public function test_blackout_and_full_days_are_left_out_and_the_window_counts_calendar_days() {
		$s     = $this->settings( array( 'dd_blackout' => '2026-12-24..2026-12-25', 'dd_days' => 7 ) );
		$dates = Imagint_Delivery_Date::available_dates( $s, '2026-12-21', 0, array( '2026-12-23' ) );

		// The window is 22 to 28 December: 24, 25 (blackout) and 23 (full) are out.
		$this->assertSame( array( '2026-12-22', '2026-12-26', '2026-12-27', '2026-12-28' ), $dates );
	}

	public function test_a_bad_today_gives_no_dates() {
		$this->assertSame( array(), Imagint_Delivery_Date::available_dates( $this->settings(), 'yesterday', 0 ) );
	}

	public function test_the_check_when_placing_the_order() {
		$dates = array( '2026-12-22', '2026-12-23' );
		$slots = array( '09:00-12:00', '13:00-17:00' );

		$this->assertSame( '', Imagint_Delivery_Date::check( '2026-12-22', '09:00-12:00', $dates, $slots, true ) );
		$this->assertSame( 'date_missing', Imagint_Delivery_Date::check( '', '', $dates, $slots, true ) );
		$this->assertSame( '', Imagint_Delivery_Date::check( '', '', $dates, $slots, false ), 'optional and nothing chosen' );
		$this->assertSame( 'date_invalid', Imagint_Delivery_Date::check( '2026-12-30', '09:00-12:00', $dates, $slots, true ), 'a date that was never offered' );
		$this->assertSame( 'slot_missing', Imagint_Delivery_Date::check( '2026-12-22', '', $dates, $slots, true ) );
		$this->assertSame( '', Imagint_Delivery_Date::check( '2026-12-22', '', $dates, $slots, false ) );
		$this->assertSame( 'slot_invalid', Imagint_Delivery_Date::check( '2026-12-22', '03:00-04:00', $dates, $slots, true ) );
		$this->assertSame( 'slot_invalid', Imagint_Delivery_Date::check( '2026-12-22', 'x', $dates, array(), true ), 'a slot when the shop has none' );
		$this->assertSame( 'date_missing', Imagint_Delivery_Date::check( '', '09:00-12:00', $dates, $slots, false ), 'a slot without a date' );
	}

	public function test_every_message_key_has_text() {
		foreach ( array( 'date_missing', 'date_invalid', 'slot_missing', 'slot_invalid', 'capacity_full' ) as $key ) {
			$this->assertNotSame( '', Imagint_Delivery_Date::message( $key ), $key );
		}
		$this->assertSame( Imagint_Delivery_Date::message( 'date_invalid' ), Imagint_Delivery_Date::message( 'unknown' ) );
	}

	public function test_an_order_is_read_from_either_checkout() {
		$order = new class() {
			public $meta = array();
			public function get_meta( $k ) {
				return isset( $this->meta[ $k ] ) ? $this->meta[ $k ] : '';
			}
		};
		$this->assertSame( '', Imagint_Delivery_Date::order_date( $order ) );

		$order->meta[ Imagint_Delivery_Date::BLOCK_META_DATE ] = '2026-12-23';
		$order->meta[ Imagint_Delivery_Date::BLOCK_META_SLOT ] = '09:00-12:00';
		$this->assertSame( '2026-12-23', Imagint_Delivery_Date::order_date( $order ), 'block checkout' );
		$this->assertSame( '09:00-12:00', Imagint_Delivery_Date::order_slot( $order ) );

		$order->meta[ Imagint_Delivery_Date::META_DATE ] = '2026-12-24';
		$this->assertSame( '2026-12-24', Imagint_Delivery_Date::order_date( $order ), 'classic checkout wins' );

		$order->meta = array( Imagint_Delivery_Date::META_DATE => 'junk' );
		$this->assertSame( '', Imagint_Delivery_Date::order_date( $order ), 'a bad value is ignored' );
	}
}
