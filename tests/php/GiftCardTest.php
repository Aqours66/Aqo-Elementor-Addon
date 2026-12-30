<?php
use PHPUnit\Framework\TestCase;

/**
 * Gift cards: code making, what a buyer's form is cleaned to (amounts, email, message), how much a
 * card pays, when it is usable, the coupon it becomes, and the balance ledger (a stand-in database that
 * enforces the same unique key): one use per order, one restore per order, manual changes repeatable,
 * a balance that never goes below zero.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class GiftCardTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		require_once dirname( __DIR__, 2 ) . '/includes/class-shop-tools.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-cart-recovery.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-gift-card.php';
	}

	/* ---------------- codes ---------------- */

	public function test_codes_look_like_prefix_and_three_groups_without_lookalike_characters() {
		$code = Imagint_Gift_Card::generate_code( 'gc' );
		$this->assertMatchesRegularExpression( '/^GC-[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code );
		$this->assertDoesNotMatchRegularExpression( '/[01OIL]/', substr( $code, 3 ), 'no 0 O 1 I L' );
		$this->assertMatchesRegularExpression( '/^[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', Imagint_Gift_Card::generate_code( '' ) );
		$this->assertStringStartsWith( 'AB12-', Imagint_Gift_Card::generate_code( 'ab-12!' ), 'the prefix keeps letters and digits only' );
	}

	public function test_codes_come_from_the_random_source_and_are_not_repeated() {
		$n    = 0;
		$code = Imagint_Gift_Card::generate_code( '', function ( $min, $max ) use ( &$n ) {
			return $n++ % ( $max + 1 );
		} );
		$this->assertSame( 'ABCD-EFGH-JKMN', $code, 'the characters follow the numbers given' );

		$seen = array();
		for ( $i = 0; $i < 300; $i++ ) {
			$seen[ Imagint_Gift_Card::generate_code( 'GC' ) ] = true;
		}
		$this->assertGreaterThan( 298, count( $seen ), 'no repeats in 300 codes' );
	}

	public function test_a_typed_code_is_normalised() {
		$this->assertSame( 'GC-ABCD-EFGH', Imagint_Gift_Card::normalize_code( '  gc-abcd- efgh ' ) );
		$this->assertSame( '', Imagint_Gift_Card::normalize_code( '   ' ) );
	}

	/* ---------------- the buyer's form ---------------- */

	private function cfg( array $over = array() ) {
		return array_merge( array( 'custom' => false, 'min' => 0.0, 'max' => 0.0, 'allow_message' => true, 'price' => 50.0 ), $over );
	}

	private function buyer( array $over = array() ) {
		return array_merge( array( 'to_email' => 'mia@example.test', 'to_name' => 'Mia', 'from_name' => 'Anna', 'message' => 'Happy birthday' ), $over );
	}

	public function test_a_fixed_gift_card_needs_a_valid_recipient_email() {
		$ok = Imagint_Gift_Card::clean_buyer( $this->buyer(), $this->cfg() );
		$this->assertSame( array(), $ok['errors'] );
		$this->assertSame( array( 'amount' => 50.0, 'to_name' => 'Mia', 'to_email' => 'mia@example.test', 'from_name' => 'Anna', 'message' => 'Happy birthday' ), $ok['data'] );

		$bad = Imagint_Gift_Card::clean_buyer( $this->buyer( array( 'to_email' => 'nope' ) ), $this->cfg() );
		$this->assertNull( $bad['data'] );
		$this->assertArrayHasKey( 'to_email', $bad['errors'] );
	}

	public function test_a_typed_amount_is_checked_against_the_limits() {
		$cfg = $this->cfg( array( 'custom' => true, 'min' => 10.0, 'max' => 200.0 ) );

		$this->assertSame( 75.5, Imagint_Gift_Card::clean_buyer( $this->buyer( array( 'amount' => '75,50' ) ), $cfg )['data']['amount'], 'a comma decimal' );
		$this->assertSame( 10.0, Imagint_Gift_Card::clean_buyer( $this->buyer( array( 'amount' => '10' ) ), $cfg )['data']['amount'], 'exactly the minimum' );
		$this->assertSame( 200.0, Imagint_Gift_Card::clean_buyer( $this->buyer( array( 'amount' => '200' ) ), $cfg )['data']['amount'] );

		foreach ( array( '9.99', '200.01', '0', '-5', 'abc', '' ) as $bad ) {
			$r = Imagint_Gift_Card::clean_buyer( $this->buyer( array( 'amount' => $bad ) ), $cfg );
			$this->assertNull( $r['data'], $bad );
			$this->assertArrayHasKey( 'amount', $r['errors'], $bad );
		}
		$this->assertSame( 12.35, Imagint_Gift_Card::clean_buyer( $this->buyer( array( 'amount' => '12.3456' ) ), $cfg )['data']['amount'], 'two decimals' );
	}

	public function test_a_fixed_card_ignores_a_typed_amount() {
		$r = Imagint_Gift_Card::clean_buyer( $this->buyer( array( 'amount' => '9999' ) ), $this->cfg() );
		$this->assertSame( 50.0, $r['data']['amount'], 'the price of the product decides, not the form' );
	}

	public function test_the_message_is_only_kept_when_allowed_and_is_cleaned_and_cut() {
		$r = Imagint_Gift_Card::clean_buyer( $this->buyer( array( 'message' => '<b>Hi</b> ' . str_repeat( 'x', 900 ) ) ), $this->cfg() );
		$this->assertSame( 500, strlen( $r['data']['message'] ) );
		$this->assertStringNotContainsString( '<b>', $r['data']['message'] );

		$none = Imagint_Gift_Card::clean_buyer( $this->buyer(), $this->cfg( array( 'allow_message' => false ) ) );
		$this->assertSame( '', $none['data']['message'] );
	}

	/* ---------------- paying ---------------- */

	public function test_a_card_pays_what_the_coupon_discounted_never_more_than_its_balance() {
		$this->assertSame( 30.0, Imagint_Gift_Card::amount_to_use( 50, 30 ) );
		$this->assertSame( 50.0, Imagint_Gift_Card::amount_to_use( 50, 80 ), 'capped at the balance' );
		$this->assertSame( 0.0, Imagint_Gift_Card::amount_to_use( 0, 30 ) );
		$this->assertSame( 0.0, Imagint_Gift_Card::amount_to_use( 50, -10 ), 'never negative' );
		$this->assertSame( 12.35, Imagint_Gift_Card::amount_to_use( 50, 12.345 ) );
	}

	private function card( array $over = array() ) {
		return array_merge( array( 'id' => 1, 'code' => 'GC-AAAA-BBBB-CCCC', 'status' => 'active', 'balance' => '25.0000', 'initial' => '50.0000', 'expires' => null ), $over );
	}

	public function test_when_a_card_is_usable() {
		$now = 1_000_000_000;
		$this->assertTrue( Imagint_Gift_Card::is_usable( $this->card(), $now ) );
		$this->assertFalse( Imagint_Gift_Card::is_usable( $this->card( array( 'status' => 'disabled' ) ), $now ) );
		$this->assertFalse( Imagint_Gift_Card::is_usable( $this->card( array( 'balance' => '0.0000' ) ), $now ) );
		$this->assertTrue( Imagint_Gift_Card::is_usable( $this->card( array( 'expires' => gmdate( 'Y-m-d H:i:s', $now + 60 ) ) ), $now ) );
		$this->assertFalse( Imagint_Gift_Card::is_usable( $this->card( array( 'expires' => gmdate( 'Y-m-d H:i:s', $now - 60 ) ) ), $now ), 'expired' );
	}

	public function test_gift_card_products_are_never_discounted() {
		$GLOBALS['eaa_f']['products'] = array();
		$gift   = new EaaProduct( 1, array( Imagint_Gift_Card::META_FLAG => 'yes' ) );
		$normal = new EaaProduct( 2, array() );
		$this->assertFalse( Imagint_Gift_Card::no_discount_on_gift_cards( true, $gift, null ) );
		$this->assertTrue( Imagint_Gift_Card::no_discount_on_gift_cards( true, $normal, null ) );
		$this->assertTrue( Imagint_Gift_Card::sold_individually( false, $gift ), 'one card per line' );
		$this->assertFalse( Imagint_Gift_Card::sold_individually( false, $normal ) );
	}

	public function test_the_email_text_is_filled() {
		$text = Imagint_Gift_Card::render( '{sender} sent {recipient} {code} ({amount})', array( 'sender' => 'Anna', 'recipient' => 'Mia', 'code' => 'GC-1', 'amount' => '$50' ) );
		$this->assertSame( 'Anna sent Mia GC-1 ($50)', $text );
	}

	/* ---------------- the ledger, with a stand-in database ---------------- */

	private function fake_db() {
		$GLOBALS['eaa_stub']['options'][ Imagint_Gift_Card::DB_OPTION ] = Imagint_Gift_Card::DB_VERSION; // The tables "exist".
		$GLOBALS['wpdb'] = new class() {
			public $prefix = 'wp_';
			public $cards  = array();
			public $log    = array();
			public $insert_id = 0;

			public function prepare( $sql, ...$args ) {
				$i = 0;
				return preg_replace_callback( '/%[dsf]/', function ( $m ) use ( &$i, $args ) {
					$v = $args[ $i++ ];
					if ( '%d' === $m[0] ) {
						return (string) (int) $v;
					}
					if ( '%f' === $m[0] ) {
						return rtrim( rtrim( sprintf( '%.6F', (float) $v ), '0' ), '.' );
					}
					return "'" . addslashes( (string) $v ) . "'";
				}, $sql );
			}
			public function get_charset_collate() {
				return '';
			}
			public function insert( $table, array $row ) {
				$this->insert_id = count( $this->cards ) + 1;
				$this->cards[ $this->insert_id ] = array_merge( array( 'id' => $this->insert_id ), $row );
				return 1;
			}
			public function get_row( $sql, $output = null ) {
				if ( preg_match( "/WHERE code = '([^']*)'/", $sql, $m ) ) {
					foreach ( $this->cards as $c ) {
						if ( $c['code'] === $m[1] ) {
							return $c;
						}
					}
					return null;
				}
				if ( preg_match( '/WHERE id = (\d+)/', $sql, $m ) ) {
					return isset( $this->cards[ (int) $m[1] ] ) ? $this->cards[ (int) $m[1] ] : null;
				}
				return null;
			}
			public function update( $table, array $data, array $where ) {
				if ( isset( $where['id'], $this->cards[ $where['id'] ] ) ) {
					$this->cards[ $where['id'] ] = array_merge( $this->cards[ $where['id'] ], $data );
				}
				return 1;
			}
			public $results = array();
			public function get_results() {
				return $this->results;
			}
			public function get_var( $sql ) {
				preg_match( "/card_id = (\d+) AND order_id = (\d+) AND type = 'restore'/", $sql, $m );
				return $m && isset( $this->log[ $m[1] . '|' . $m[2] . '|restore' ] ) ? 1 : 0;
			}
			public function query( $sql ) {
				if ( preg_match( '/SET order_id = NULL WHERE card_id = (\d+) AND order_id = (\d+)/', $sql, $m ) ) {
					unset( $this->log[ $m[1] . '|' . $m[2] . '|use' ], $this->log[ $m[1] . '|' . $m[2] . '|restore' ] );
					return 2;
				}
				if ( 0 === strpos( ltrim( $sql ), 'INSERT IGNORE INTO' ) ) {
					preg_match( '/VALUES \((\d+), (NULL|\d+), \'([^\']*)\'/', $sql, $m );
					$key = $m[1] . '|' . $m[2] . '|' . $m[3];
					// The unique key (card_id, order_id, type): a NULL order never collides.
					if ( 'NULL' !== $m[2] && isset( $this->log[ $key ] ) ) {
						return 0;
					}
					$this->log[ 'NULL' === $m[2] ? $key . '|' . count( $this->log ) : $key ] = true;
					return 1;
				}
				if ( preg_match( "/^DELETE FROM .* card_id = (\d+) AND order_id = (\d+) AND type = '(\w+)'/", $sql, $m ) ) {
					unset( $this->log[ $m[1] . '|' . $m[2] . '|' . $m[3] ] );
					return 1;
				}
				if ( preg_match( '/WHERE id = (\d+) AND balance >= ([\d.]+)/', $sql, $w ) && (float) $this->cards[ (int) $w[1] ]['balance'] < (float) $w[2] ) {
					return 0;
				}
				if ( preg_match( '/SET balance = GREATEST\(0, balance \+ (-?[\d.]+)\) WHERE id = (\d+)/', $sql, $m ) ) {
					$c = &$this->cards[ (int) $m[2] ];
					$c['balance'] = (string) max( 0, (float) $c['balance'] + (float) $m[1] );
					return 1;
				}
				return 0;
			}
		};
	}

	private function make_card( $amount = 50 ) {
		$this->fake_db();
		$id = Imagint_Gift_Card::create_card( array( 'amount' => $amount, 'to_email' => 'mia@example.test' ) );
		$this->assertGreaterThan( 0, $id );
		return $id;
	}

	private function balance( $id ) {
		return (float) $GLOBALS['wpdb']->cards[ $id ]['balance'];
	}

	public function test_a_made_card_starts_with_its_full_value_and_can_be_found_by_code() {
		$id   = $this->make_card( 50 );
		$card = Imagint_Gift_Card::find( $id );
		$this->assertSame( 50.0, (float) $card['balance'] );
		$this->assertSame( 50.0, (float) $card['initial'] );
		$this->assertSame( 'active', $card['status'] );
		$this->assertSame( $id, (int) Imagint_Gift_Card::find_by_code( strtolower( $card['code'] ) )['id'], 'found however it is typed' );
		$this->assertNull( Imagint_Gift_Card::find_by_code( 'GC-NOPE-NOPE-NOPE' ) );
		$this->assertNull( Imagint_Gift_Card::find_by_code( '' ) );
		$this->assertNull( Imagint_Gift_Card::find_by_code( str_repeat( 'A', 80 ) ) );
	}

	public function test_an_order_uses_a_card_only_once() {
		$id = $this->make_card( 50 );

		$this->assertTrue( Imagint_Gift_Card::change_balance( $id, -30, 'use', 1001 ) );
		$this->assertSame( 20.0, $this->balance( $id ) );

		$this->assertFalse( Imagint_Gift_Card::change_balance( $id, -30, 'use', 1001 ), 'the same order again (a repeated hook)' );
		$this->assertSame( 20.0, $this->balance( $id ), 'nothing was taken twice' );

		$this->assertTrue( Imagint_Gift_Card::change_balance( $id, -5, 'use', 1002 ), 'another order is a new use' );
		$this->assertSame( 15.0, $this->balance( $id ) );
	}

	public function test_a_failed_order_gives_back_once() {
		$id = $this->make_card( 50 );
		Imagint_Gift_Card::change_balance( $id, -30, 'use', 1001 );

		$this->assertTrue( Imagint_Gift_Card::change_balance( $id, 30, 'restore', 1001 ) );
		$this->assertSame( 50.0, $this->balance( $id ) );
		$this->assertFalse( Imagint_Gift_Card::change_balance( $id, 30, 'restore', 1001 ), 'cancelled and then refunded: back only once' );
		$this->assertSame( 50.0, $this->balance( $id ) );
	}

	public function test_a_retried_order_is_charged_again() {
		$id = $this->make_card( 50 );
		Imagint_Gift_Card::change_balance( $id, -30, 'use', 1001 );
		Imagint_Gift_Card::change_balance( $id, 30, 'restore', 1001 );

		$this->assertTrue( Imagint_Gift_Card::change_balance( $id, -30, 'use', 1001 ) );
		$this->assertSame( 20.0, $this->balance( $id ) );
		$this->assertFalse( Imagint_Gift_Card::change_balance( $id, -30, 'use', 1001 ), 'still only once per attempt' );
		$this->assertTrue( Imagint_Gift_Card::change_balance( $id, 30, 'restore', 1001 ), 'and can fail again' );
		$this->assertSame( 50.0, $this->balance( $id ) );
	}

	public function test_an_order_takes_the_discount_and_its_tax_from_the_card() {
		$id    = $this->make_card( 200 );
		$code  = Imagint_Gift_Card::find( $id )['code'];
		$item  = new class( $code ) {
			private $code;
			public function __construct( $code ) {
				$this->code = $code;
			}
			public function get_code() {
				return $this->code;
			}
			public function get_discount() {
				return 100;
			}
			public function get_discount_tax() {
				return 6;
			}
		};
		$GLOBALS['eaa_gc_order'] = new class( $item ) {
			private $item;
			public function __construct( $item ) {
				$this->item = $item;
			}
			public function get_items() {
				return array( $this->item );
			}
			public function add_order_note() {}
		};
		function wc_get_order() {
			return $GLOBALS['eaa_gc_order'];
		}

		Imagint_Gift_Card::on_order_placed( 1001 );
		$this->assertSame( 94.0, $this->balance( $id ) );
	}

	public function test_the_coupon_is_smaller_when_tax_comes_on_top() {
		$this->assertSame( 100.0, Imagint_Gift_Card::amount_before_tax( 106, 500, 30 ) );
		$this->assertSame( 106.0, Imagint_Gift_Card::amount_before_tax( 106, 500, 0 ) );
	}

	public function test_a_second_checkout_cannot_spend_the_same_money() {
		$id = $this->make_card( 50 );

		$this->assertTrue( Imagint_Gift_Card::change_balance( $id, -50, 'use', 1001, '', 50 ) );
		$this->assertNull( Imagint_Gift_Card::change_balance( $id, -50, 'use', 1002, '', 50 ), 'the other order read the old balance' );
		$this->assertSame( 0.0, $this->balance( $id ) );

		Imagint_Gift_Card::change_balance( $id, 50, 'restore', 1001 );
		$this->assertTrue( Imagint_Gift_Card::change_balance( $id, -50, 'use', 1002, '', 50 ), 'the refused attempt left no log row behind' );
	}

	public function test_refunding_a_partly_used_gift_card_purchase_switches_it_off() {
		$id = $this->make_card( 50 );
		Imagint_Gift_Card::change_balance( $id, -10, 'use', 1001 );
		$GLOBALS['eaa_gc_order'] = new class( $id ) {
			public $notes = array();
			private $id;
			public function __construct( $id ) {
				$this->id = $id;
			}
			public function get_items() {
				return array( new class( $this->id ) {
					private $id;
					public function __construct( $id ) {
						$this->id = $id;
					}
					public function get_meta() {
						return $this->id;
					}
				} );
			}
			public function get_id() {
				return 2000;
			}
			public function add_order_note( $note ) {
				$this->notes[] = $note;
			}
		};
		function wc_get_order() {
			return $GLOBALS['eaa_gc_order'];
		}
		$GLOBALS['wpdb']->results = array();

		Imagint_Gift_Card::on_order_cancelled( 2000 );

		$this->assertSame( 'disabled', $GLOBALS['wpdb']->cards[ $id ]['status'] );
		$this->assertCount( 2, $GLOBALS['eaa_gc_order']->notes, 'switched off, and what was already spent' );
	}

	public function test_manual_changes_can_repeat_and_the_balance_never_goes_below_zero() {
		$id = $this->make_card( 50 );
		$this->assertTrue( Imagint_Gift_Card::change_balance( $id, 10, 'adjust', null, 'bonus' ) );
		$this->assertTrue( Imagint_Gift_Card::change_balance( $id, 10, 'adjust', null, 'bonus' ), 'the same change again is allowed by hand' );
		$this->assertSame( 70.0, $this->balance( $id ) );

		Imagint_Gift_Card::change_balance( $id, -500, 'adjust', null );
		$this->assertSame( 0.0, $this->balance( $id ) );
	}

	public function test_a_change_to_a_card_that_does_not_exist_does_nothing() {
		$this->fake_db();
		$this->assertFalse( Imagint_Gift_Card::change_balance( 999, -5, 'use', 1 ) );
	}

	public function test_the_coupon_a_card_becomes() {
		$id   = $this->make_card( 50 );
		$card = Imagint_Gift_Card::find( $id );

		$data = Imagint_Gift_Card::coupon_data( false, $card['code'] );
		$this->assertSame( 'fixed_cart', $data['discount_type'] );
		$this->assertSame( 50.0, $data['amount'] );
		$this->assertSame( Imagint_Gift_Card::VIRTUAL_COUPON_ID, $data['id'] );
		$this->assertFalse( $data['individual_use'], 'can be combined with other coupons' );

		$this->assertSame( 50.0, Imagint_Gift_Card::coupon_data( false, strtolower( $card['code'] ) )['amount'], 'typed in lower case' );
	}

	public function test_a_real_coupon_wins_and_a_card_that_cannot_be_used_is_not_a_coupon() {
		$id   = $this->make_card( 50 );
		$card = Imagint_Gift_Card::find( $id );

		$real = array( 'id' => 5, 'amount' => 10 );
		$this->assertSame( $real, Imagint_Gift_Card::coupon_data( $real, $card['code'] ), 'a real coupon with the same code is used as it is' );

		$this->assertFalse( Imagint_Gift_Card::coupon_data( false, 'GC-NOPE-NOPE-NOPE' ) );

		$GLOBALS['wpdb']->update( 'x', array( 'status' => 'disabled' ), array( 'id' => $id ) );
		$this->assertFalse( Imagint_Gift_Card::coupon_data( false, $card['code'] ), 'switched off' );

		$GLOBALS['wpdb']->update( 'x', array( 'status' => 'active', 'expires' => gmdate( 'Y-m-d H:i:s', time() - 3600 ) ), array( 'id' => $id ) );
		$this->assertFalse( Imagint_Gift_Card::coupon_data( false, $card['code'] ), 'expired' );

		$GLOBALS['wpdb']->update( 'x', array( 'expires' => null, 'balance' => '0' ), array( 'id' => $id ) );
		$this->assertFalse( Imagint_Gift_Card::coupon_data( false, $card['code'] ), 'used up' );
	}

	public function test_a_card_can_have_an_expiry_from_the_settings() {
		update_option( Imagint_Shop_Tools::OPTION, array( 'gc_expiry_days' => 30 ) );
		$id   = $this->make_card( 20 );
		$card = Imagint_Gift_Card::find( $id );
		$this->assertEqualsWithDelta( time() + 30 * DAY_IN_SECONDS, strtotime( $card['expires'] . ' UTC' ), 5 );
	}
}
