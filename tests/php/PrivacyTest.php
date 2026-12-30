<?php
use PHPUnit\Framework\TestCase;

/**
 * Shared visitor IP, and erase / auto-delete of personal data.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class PrivacyTest extends TestCase {

	protected function setUp(): void {
		eaa_stub_reset();
		eval( '
			function apply_filters( $h, $v ) { return $v; }
			function sanitize_text_field( $v ) { return trim( (string) $v ); }
			function wp_unslash( $v ) { return $v; }
			function absint( $v ) { return abs( (int) $v ); }
			function get_posts( $a ) { $GLOBALS["queries"][] = $a; return array_shift( $GLOBALS["results"] ) ?: array(); }
			function wp_delete_post( $id, $force ) { $GLOBALS["deleted"][] = array( $id, $force ); return true; }
			function get_user_by() { return false; }
			function get_post_meta( $id, $key ) { return $GLOBALS["meta"][ $id ][ $key ] ?? ""; }
			function update_post_meta( $id, $key, $v ) { $GLOBALS["meta"][ $id ][ $key ] = $v; }
			function wp_slash( $v ) { return $v; }
			function wp_schedule_single_event() { $GLOBALS["again"] = true; }
		' );
		defined( 'DAY_IN_SECONDS' ) || define( 'DAY_IN_SECONDS', 86400 );
		require_once dirname( __DIR__, 2 ) . '/includes/class-privacy.php';
		$GLOBALS['queries'] = $GLOBALS['results'] = $GLOBALS['deleted'] = $GLOBALS['meta'] = array();
	}

	public function test_cloudflare_header_only_trusted_from_cloudflare() {
		$_SERVER = array( 'REMOTE_ADDR' => '172.64.1.1', 'HTTP_CF_CONNECTING_IP' => '203.0.113.5' );
		$this->assertSame( '203.0.113.5', Imagint_Client_IP::get() );
		$_SERVER['REMOTE_ADDR'] = '2606:4700::1';
		$this->assertSame( '203.0.113.5', Imagint_Client_IP::get() );
		$_SERVER['REMOTE_ADDR'] = '198.51.100.9'; // Faked header.
		$this->assertSame( '198.51.100.9', Imagint_Client_IP::get() );
		$this->assertFalse( Imagint_Client_IP::is_cloudflare( '172.72.0.1' ) ); // Just past 172.64.0.0/13.
	}

	public function test_erase_deletes_entries_and_quotes_for_good() {
		$GLOBALS['results'] = array( array( 1, 2 ), array( 3 ), array() );
		$out = Imagint_Privacy::erase( 'a@example.com' );
		$this->assertSame( array( array( 1, true ), array( 2, true ), array( 3, true ) ), $GLOBALS['deleted'] );
		$this->assertTrue( $out['items_removed'] && $out['done'] );
		$this->assertSame( 'a@example.com', $GLOBALS['queries'][0]['meta_value'] );
	}

	public function test_email_in_someone_elses_entry_is_blanked_not_deleted() {
		$GLOBALS['meta'][9] = array(
			'_imagint_form_email' => 'sender@example.com',
			'_imagint_form_data'  => array(
				array( 'Email', 'sender@example.com', 'email', 'email' ),
				array( 'Friend', 'A@example.com', 'friend', 'email' ),
			),
		);
		$GLOBALS['results'] = array( array(), array(), array( 9 ) );
		$out = Imagint_Privacy::erase( 'a@example.com' );
		$this->assertSame( array(), $GLOBALS['deleted'] );
		$this->assertSame( '', $GLOBALS['meta'][9]['_imagint_form_data'][1][1] );
		$this->assertSame( 'sender@example.com', $GLOBALS['meta'][9]['_imagint_form_data'][0][1] );
		$this->assertTrue( $out['items_retained'] );
	}

	public function test_buyer_erasure_keeps_the_recipient_on_the_order() {
		eval( '
			class Imagint_Gift_Card { const ITEM_DATA = "d"; const ITEM_CARD = "c"; const DB_OPTION = "none"; static function table() { return "cards"; } }
			function wp_json_encode( $v ) { return json_encode( $v ); }
			function wc_get_orders() { return array( $GLOBALS["order"] ); }
		' );
		$item = new class() {
			public $meta = array( 'd' => '{"to_email":"friend@example.com","from_name":"Ali","message":"Hi"}', 'c' => 4 );
			public function get_meta( $k ) { return $this->meta[ $k ]; }
			public function update_meta_data( $k, $v ) { $this->meta[ $k ] = $v; }
			public function save() {}
		};
		$GLOBALS['order'] = new class( $item ) {
			private $i;
			public function __construct( $i ) { $this->i = $i; }
			public function get_items() { return array( $this->i ); }
		};
		$GLOBALS['wpdb']  = new class() {
			public $updates = array();
			public function update( $t, $data, $where ) { $this->updates[] = array( $data, $where ); }
		};
		Imagint_Privacy::erase( 'ali@example.com' );
		$this->assertSame( '{"to_email":"friend@example.com","from_name":"","message":""}', $item->meta['d'] );
		$this->assertSame( array( 'id' => 4 ), $GLOBALS['wpdb']->updates[0][1] );
	}

	public function test_auto_delete_is_off_until_days_are_set() {
		Imagint_Privacy::purge();
		$this->assertSame( array(), $GLOBALS['queries'] );
		$GLOBALS['eaa_stub']['options']['imagint_retention'] = array( 'imagint_submission' => 30 );
		$GLOBALS['results'] = array( range( 1, 50 ) );
		Imagint_Privacy::purge();
		$this->assertCount( 1, $GLOBALS['queries'] );
		$this->assertCount( 50, $GLOBALS['deleted'] );
		$this->assertTrue( $GLOBALS['again'] );
	}
}
