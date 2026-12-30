<?php
use PHPUnit\Framework\TestCase;

/**
 * Back In Stock (includes/class-back-in-stock.php): the "notify me" signup, the email when the product is
 * back, the unsubscribe link and the clean-up of old signups.
 *
 * The signup is a public request with no nonce (pages are cached), so its checks are the only protection:
 * honeypot, address check, strict product checks, a limit per visitor and a cap per product. The email
 * must go out once, to the right people, and the unsubscribe link must only work for the address and
 * product it was made for.
 *
 * The request-ending functions (wp_send_json_*, wp_die) are faked to throw, and eaa_s_reply() returns
 * what they answered.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class BackInStockTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/shop-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-woo-settings.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-back-in-stock.php';
		eaa_stub_reset();
		eaa_s_reset();
		$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
	}

	/* ---------------- helpers ---------------- */

	private static function meta( $id ) {
		return get_post_meta( $id, Imagint_Back_In_Stock::META );
	}

	private static function emails( $id ) {
		return array_map(
			function ( $row ) {
				return explode( '|', $row, 2 )[1];
			},
			self::meta( $id )
		);
	}

	/** Post a signup and return the answer. */
	private static function subscribe( array $post ) {
		$_POST = $post;
		return eaa_s_reply( array( 'Imagint_Back_In_Stock', 'ajax_subscribe' ) );
	}

	/** A sold-out simple product 10. */
	private static function sold_out( $id = 10 ) {
		return eaa_s_product( $id, array( 'stock' => 'outofstock' ) );
	}

	private static function rate_key() {
		return Imagint_Back_In_Stock::RATE_PREFIX . md5( '203.0.113.9' );
	}

	/* ================================================================
	 * Signup
	 * ============================================================== */

	public function test_a_signup_is_stored_with_the_time_and_a_lower_case_address() {
		self::sold_out();
		$reply = self::subscribe( array( 'email' => 'Sam@Example.com', 'product_id' => '10' ) );

		$this->assertTrue( $reply['ok'] );
		$this->assertSame( 'subscribed', $reply['code'] );
		$this->assertSame( array( 'sam@example.com' ), self::emails( 10 ) );
		$this->assertMatchesRegularExpression( '/^\d{10}\|sam@example\.com$/', self::meta( 10 )[0] );
	}

	public function test_the_hidden_trap_field_answers_yes_and_stores_nothing() {
		self::sold_out();
		$reply = self::subscribe( array( 'email' => 'bot@example.com', 'product_id' => '10', 'imagint_hp' => 'http://spam' ) );

		$this->assertTrue( $reply['ok'], 'a bot must learn nothing' );
		$this->assertSame( 'subscribed', $reply['code'] );
		$this->assertSame( array(), self::meta( 10 ) );
		$this->assertArrayNotHasKey( self::rate_key(), $GLOBALS['eaa_s']['transients'] );
	}

	public function bad_emails() {
		return array(
			'missing'          => array( null ),
			'empty'            => array( '' ),
			'no at sign'       => array( 'sam.example.com' ),
			'no domain'        => array( 'sam@' ),
			'two at signs'     => array( 'a@b@c.com' ),
			'too long'         => array( str_repeat( 'a', 185 ) . '@b.com' ),
		);
	}

	/**
	 * @dataProvider bad_emails
	 */
	public function test_a_bad_address_is_refused( $email ) {
		self::sold_out();
		$post = array( 'product_id' => '10' );
		if ( null !== $email ) {
			$post['email'] = $email;
		}
		$reply = self::subscribe( $post );

		$this->assertFalse( $reply['ok'] );
		$this->assertSame( 'invalid_email', $reply['code'] );
		$this->assertSame( array(), self::meta( 10 ) );
	}

	public function test_only_a_real_published_main_product_can_be_signed_up_for() {
		eaa_s_post( 11, 'draft', 'product' );
		eaa_s_product( 11, array( 'stock' => 'outofstock' ) );
		$GLOBALS['eaa_s']['posts'][11]['status'] = 'draft';
		eaa_s_product( 12, array( 'type' => 'variation', 'parent' => 10, 'stock' => 'outofstock' ) );
		eaa_s_post( 20, 'publish', 'page' ); // A post that is not a product.

		foreach ( array( '999' => 'no such product', '11' => 'a draft', '12' => 'a variation sent as the product', '20' => 'not a product', '0' => 'no product', '' => 'empty' ) as $id => $why ) {
			$reply = self::subscribe( array( 'email' => 'a@b.com', 'product_id' => (string) $id ) );
			$this->assertFalse( $reply['ok'], $why );
			$this->assertSame( 'error', $reply['code'], $why );
		}
		$this->assertSame( array(), $GLOBALS['eaa_s']['meta'] );
	}

	public function test_an_in_stock_or_backorder_product_is_not_waited_for() {
		eaa_s_product( 10, array( 'stock' => 'instock' ) );
		eaa_s_product( 13, array( 'stock' => 'onbackorder' ) );

		foreach ( array( 10, 13 ) as $id ) {
			$reply = self::subscribe( array( 'email' => 'a@b.com', 'product_id' => (string) $id ) );
			$this->assertFalse( $reply['ok'] );
			$this->assertSame( 'in_stock', $reply['code'], 'it can be bought now' );
			$this->assertSame( array(), self::meta( $id ) );
		}
	}

	public function test_a_variation_signup_is_kept_on_the_variation_even_when_the_product_is_in_stock() {
		eaa_s_product( 10, array( 'type' => 'variable', 'stock' => 'instock' ) );
		eaa_s_product( 14, array( 'type' => 'variation', 'parent' => 10, 'stock' => 'outofstock' ) );

		$reply = self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '10', 'variation_id' => '14' ) );
		$this->assertTrue( $reply['ok'] );
		$this->assertSame( array( 'a@b.com' ), self::emails( 14 ) );
		$this->assertSame( array(), self::meta( 10 ) );
	}

	public function test_a_variation_must_belong_to_that_product_and_be_sold_out() {
		eaa_s_product( 10, array( 'type' => 'variable', 'stock' => 'instock' ) );
		eaa_s_product( 15, array( 'type' => 'variable', 'stock' => 'instock' ) );
		eaa_s_product( 14, array( 'type' => 'variation', 'parent' => 15, 'stock' => 'outofstock' ) ); // Child of 15.
		eaa_s_product( 16, array( 'type' => 'variation', 'parent' => 10, 'stock' => 'instock' ) );

		$other = self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '10', 'variation_id' => '14' ) );
		$this->assertSame( array( false, 'error' ), array( $other['ok'], $other['code'] ), 'someone else\'s variation' );

		$plain = self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '10', 'variation_id' => '15' ) );
		$this->assertSame( 'error', $plain['code'], 'a product that is not a variation' );

		$stocked = self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '10', 'variation_id' => '16' ) );
		$this->assertSame( 'in_stock', $stocked['code'] );

		$this->assertSame( array(), $GLOBALS['eaa_s']['meta'] );
	}

	public function test_the_same_address_twice_is_one_signup_and_costs_no_attempt() {
		self::sold_out();
		self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '10' ) );
		$this->assertSame( 1, $GLOBALS['eaa_s']['transients'][ self::rate_key() ] );

		$again = self::subscribe( array( 'email' => 'A@B.COM', 'product_id' => '10' ) );
		$this->assertTrue( $again['ok'] );
		$this->assertSame( 'exists', $again['code'] );
		$this->assertCount( 1, self::meta( 10 ) );
		$this->assertSame( 1, $GLOBALS['eaa_s']['transients'][ self::rate_key() ] );
	}

	public function test_one_visitor_can_sign_up_ten_times_an_hour() {
		self::sold_out();

		$GLOBALS['eaa_s']['transients'][ self::rate_key() ] = 9;
		$tenth = self::subscribe( array( 'email' => 'ten@b.com', 'product_id' => '10' ) );
		$this->assertTrue( $tenth['ok'] );
		$this->assertSame( 10, $GLOBALS['eaa_s']['transients'][ self::rate_key() ] );

		$eleventh = self::subscribe( array( 'email' => 'eleven@b.com', 'product_id' => '10' ) );
		$this->assertFalse( $eleventh['ok'] );
		$this->assertSame( 'rate', $eleventh['code'] );
		$this->assertSame( array( 'ten@b.com' ), self::emails( 10 ) );
	}

	public function test_the_rate_limit_is_per_visitor_and_can_be_changed() {
		self::sold_out();
		$GLOBALS['eaa_s']['filters']['imagint_bis_rate_limit'] = 2;

		$GLOBALS['eaa_s']['transients'][ self::rate_key() ] = 2;
		$this->assertSame( 'rate', self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '10' ) )['code'] );

		$_SERVER['REMOTE_ADDR'] = '198.51.100.7'; // Someone else.
		$this->assertSame( 'subscribed', self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '10' ) )['code'] );
	}

	public function test_a_refused_signup_does_not_use_up_an_attempt() {
		self::sold_out();
		self::subscribe( array( 'email' => 'not-an-email', 'product_id' => '10' ) );
		self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '999' ) );
		$this->assertArrayNotHasKey( self::rate_key(), $GLOBALS['eaa_s']['transients'] );
	}

	public function test_a_product_keeps_a_limited_number_of_signups() {
		self::sold_out();
		$GLOBALS['eaa_s']['filters']['imagint_bis_max_per_product'] = 2;

		$this->assertTrue( self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '10' ) )['ok'] );
		$this->assertTrue( self::subscribe( array( 'email' => 'b@b.com', 'product_id' => '10' ) )['ok'] );
		$full = self::subscribe( array( 'email' => 'c@b.com', 'product_id' => '10' ) );
		$this->assertFalse( $full['ok'] );
		$this->assertSame( 'error', $full['code'] );
		$this->assertCount( 2, self::meta( 10 ) );

		$this->assertSame( 'exists', self::subscribe( array( 'email' => 'a@b.com', 'product_id' => '10' ) )['code'], 'someone already on a full list is told so' );
	}

	/* ================================================================
	 * The product is back: schedule, then send
	 * ============================================================== */

	public function test_a_restock_schedules_one_send_only_when_somebody_is_waiting() {
		add_post_meta( 10, Imagint_Back_In_Stock::META, '100|a@b.com' );

		Imagint_Back_In_Stock::on_stock_status( 10, 'outofstock' );
		Imagint_Back_In_Stock::on_stock_status( 10, 'onbackorder' );
		Imagint_Back_In_Stock::on_stock_status( 0, 'instock' );
		Imagint_Back_In_Stock::on_stock_status( 77, 'instock' ); // Nobody waits for 77.
		$this->assertSame( array(), $GLOBALS['eaa_s']['events'] );

		Imagint_Back_In_Stock::on_stock_status( 10, 'instock' );
		Imagint_Back_In_Stock::on_stock_status( 10, 'instock' ); // A bulk edit can fire it twice.
		$this->assertCount( 1, $GLOBALS['eaa_s']['events'] );
		$this->assertSame( Imagint_Back_In_Stock::CRON, $GLOBALS['eaa_s']['events'][0][1] );
		$this->assertSame( array( 10 ), $GLOBALS['eaa_s']['events'][0][2] );
	}

	public function test_everyone_waiting_gets_one_email_and_leaves_the_list() {
		eaa_s_product( 10, array( 'stock' => 'instock', 'name' => 'Blue Mug' ) );
		add_post_meta( 10, Imagint_Back_In_Stock::META, '100|a@b.com' );
		add_post_meta( 10, Imagint_Back_In_Stock::META, '200|c@d.com' );

		Imagint_Back_In_Stock::send_batch( 10 );

		$this->assertSame( array( 'a@b.com', 'c@d.com' ), array_column( $GLOBALS['eaa_s']['mails'], 'to' ) );
		$this->assertSame( array(), self::meta( 10 ) );
		$this->assertSame( array(), $GLOBALS['eaa_s']['events'], 'nothing more to send, nothing more scheduled' );

		$mail = $GLOBALS['eaa_s']['mails'][0];
		$this->assertSame( 'Blue Mug is back in stock', $mail['subject'] );
		$this->assertStringContainsString( 'https://example.test/product/10', $mail['body'], 'a link to the product' );
		$this->assertStringContainsString( 'imagint_bis_unsub=1', $mail['body'], 'and a way out' );
		$this->assertStringContainsString( 'List-Unsubscribe:', implode( "\n", $mail['headers'] ) );

		Imagint_Back_In_Stock::send_batch( 10 );
		$this->assertCount( 2, $GLOBALS['eaa_s']['mails'], 'running it again sends nothing new' );
	}

	public function test_nobody_is_emailed_when_the_product_is_not_for_sale_again() {
		add_post_meta( 10, Imagint_Back_In_Stock::META, '100|a@b.com' );

		eaa_s_product( 10, array( 'stock' => 'outofstock' ) );
		Imagint_Back_In_Stock::send_batch( 10 );
		$this->assertSame( array(), $GLOBALS['eaa_s']['mails'], 'sold out again before the email went out' );
		$this->assertCount( 1, self::meta( 10 ), 'they keep waiting for the next restock' );

		eaa_s_product( 10, array( 'stock' => 'instock' ) );
		$GLOBALS['eaa_s']['posts'][10]['status'] = 'draft';
		Imagint_Back_In_Stock::send_batch( 10 );
		$this->assertSame( array(), $GLOBALS['eaa_s']['mails'], 'taken off the shop' );

		Imagint_Back_In_Stock::send_batch( 12345 ); // A product that is gone.
		$this->assertSame( array(), $GLOBALS['eaa_s']['mails'] );
	}

	public function test_a_variation_is_judged_by_the_status_of_its_product_page() {
		eaa_s_product( 10, array( 'type' => 'variable', 'stock' => 'instock' ) );
		eaa_s_product( 14, array( 'type' => 'variation', 'parent' => 10, 'stock' => 'instock' ) );
		add_post_meta( 14, Imagint_Back_In_Stock::META, '100|a@b.com' );

		$GLOBALS['eaa_s']['posts'][10]['status'] = 'private';
		Imagint_Back_In_Stock::send_batch( 14 );
		$this->assertSame( array(), $GLOBALS['eaa_s']['mails'] );

		$GLOBALS['eaa_s']['posts'][10]['status'] = 'publish';
		Imagint_Back_In_Stock::send_batch( 14 );
		$this->assertSame( array( 'a@b.com' ), array_column( $GLOBALS['eaa_s']['mails'], 'to' ) );
	}

	public function test_a_big_list_goes_out_in_batches_with_the_next_one_scheduled() {
		eaa_s_product( 10, array( 'stock' => 'instock' ) );
		for ( $i = 1; $i <= 5; $i++ ) {
			add_post_meta( 10, Imagint_Back_In_Stock::META, ( 100 + $i ) . "|p$i@b.com" );
		}
		$GLOBALS['eaa_s']['filters']['imagint_bis_batch_size'] = 2;

		Imagint_Back_In_Stock::send_batch( 10 );
		$this->assertSame( array( 'p1@b.com', 'p2@b.com' ), array_column( $GLOBALS['eaa_s']['mails'], 'to' ) );
		$this->assertSame( array( 'p3@b.com', 'p4@b.com', 'p5@b.com' ), self::emails( 10 ) );
		$this->assertCount( 1, $GLOBALS['eaa_s']['events'] );
		$this->assertSame( array( 10 ), $GLOBALS['eaa_s']['events'][0][2] );

		Imagint_Back_In_Stock::send_batch( 10 ); // The scheduled run does not add a second event while one is waiting.
		$this->assertCount( 1, $GLOBALS['eaa_s']['events'] );
		$this->assertCount( 4, $GLOBALS['eaa_s']['mails'] );
		$this->assertSame( array( 'p5@b.com' ), self::emails( 10 ) );
	}

	public function test_when_the_mail_fails_the_people_stay_on_the_list_and_no_loop_starts() {
		eaa_s_product( 10, array( 'stock' => 'instock' ) );
		for ( $i = 1; $i <= 3; $i++ ) {
			add_post_meta( 10, Imagint_Back_In_Stock::META, ( 100 + $i ) . "|p$i@b.com" );
		}
		$GLOBALS['eaa_s']['filters']['imagint_bis_batch_size'] = 2;
		$GLOBALS['eaa_s']['mail_ok']                           = false;

		Imagint_Back_In_Stock::send_batch( 10 );

		$this->assertCount( 3, self::meta( 10 ), 'nobody was told, so nobody is removed' );
		$this->assertGreaterThanOrEqual( time() + HOUR_IN_SECONDS - 5, $GLOBALS['eaa_s']['events'][0][0], 'a broken mail server is not retried every minute' );
		$this->assertStringContainsString( 'p3@b.com', self::meta( 10 )[0], 'the failed ones went to the back of the line' );
	}

	public function test_a_broken_row_is_dropped_without_an_email() {
		eaa_s_product( 10, array( 'stock' => 'instock' ) );
		add_post_meta( 10, Imagint_Back_In_Stock::META, 'garbage' );
		add_post_meta( 10, Imagint_Back_In_Stock::META, '100|not-an-email' );
		add_post_meta( 10, Imagint_Back_In_Stock::META, '100|ok@b.com' );

		Imagint_Back_In_Stock::send_batch( 10 );

		$this->assertSame( array( 'ok@b.com' ), array_column( $GLOBALS['eaa_s']['mails'], 'to' ) );
		$this->assertSame( array(), self::meta( 10 ) );
	}

	public function test_the_email_texts_come_from_the_settings_with_the_defaults_filling_gaps() {
		eaa_s_product( 10, array( 'stock' => 'instock', 'name' => 'Blue Mug' ) );
		$GLOBALS['eaa_stub']['options'][ Imagint_Back_In_Stock::OPTION ] = array(
			'subject'      => 'Hooray: {product} @ {site}',
			'heading'      => '',
			'button_color' => 'red',            // Not a colour: the default is used.
			'message'      => 'Grab {product} now',
		);

		$cfg = Imagint_Back_In_Stock::email_settings();
		$this->assertSame( 'Good news!', $cfg['heading'], 'an empty field uses the default' );
		$this->assertSame( '#111111', $cfg['button_color'] );

		$mail = Imagint_Back_In_Stock::render_email( eaa_s_product( 10, array( 'stock' => 'instock', 'name' => 'Blue Mug' ) ), 'a@b.com' );
		$this->assertSame( 'Hooray: Blue Mug @ Test Shop', $mail['subject'] );
		$this->assertStringContainsString( '<strong>Blue Mug</strong>', $mail['body'] );
	}

	public function test_a_product_name_cannot_inject_html_into_the_email() {
		$product = eaa_s_product( 10, array( 'stock' => 'instock', 'name' => 'Mug <img src=x onerror=alert(1)> & Co' ) );
		$mail    = Imagint_Back_In_Stock::render_email( $product, 'a@b.com' );
		$this->assertStringNotContainsString( '<img', $mail['body'] );
		$this->assertStringContainsString( '&amp; Co', $mail['body'] );
		$this->assertStringNotContainsString( '<', $mail['subject'] );
	}

	/* ================================================================
	 * The unsubscribe link
	 * ============================================================== */

	/** Open the link the email would carry, as the visitor's browser does. */
	private static function click( $url ) {
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
		$_GET = $query;
		return eaa_s_reply( array( 'Imagint_Back_In_Stock', 'maybe_unsubscribe' ) );
	}

	public function test_the_link_removes_only_that_address_from_that_product() {
		add_post_meta( 7, Imagint_Back_In_Stock::META, '100|sam@example.com' );
		add_post_meta( 7, Imagint_Back_In_Stock::META, '200|other@example.com' );
		add_post_meta( 8, Imagint_Back_In_Stock::META, '300|sam@example.com' );

		$reply = self::click( Imagint_Back_In_Stock::unsubscribe_url( 7, 'Sam@Example.com' ) );

		$this->assertSame( 200, $reply['args']['response'] );
		$this->assertSame( array( 'other@example.com' ), self::emails( 7 ) );
		$this->assertSame( array( 'sam@example.com' ), self::emails( 8 ), 'other products are untouched' );
	}

	public function test_a_link_that_was_changed_does_nothing() {
		add_post_meta( 7, Imagint_Back_In_Stock::META, '100|sam@example.com' );
		add_post_meta( 8, Imagint_Back_In_Stock::META, '100|sam@example.com' );
		add_post_meta( 7, Imagint_Back_In_Stock::META, '100|other@example.com' );
		$url = Imagint_Back_In_Stock::unsubscribe_url( 7, 'sam@example.com' );

		$tampered = array(
			'another product'  => str_replace( 'p=7', 'p=8', $url ),
			'another address'  => preg_replace( '/e=[^&]+/', 'e=' . rtrim( strtr( base64_encode( 'other@example.com' ), '+/', '-_' ), '=' ), $url ),
			'wrong token'      => preg_replace( '/t=[^&]+/', 't=' . str_repeat( '0', 64 ), $url ),
			'empty token'      => preg_replace( '/t=[^&]+/', 't=x', $url ),
			'not an address'   => preg_replace( '/e=[^&]+/', 'e=%21%21%21', $url ),
		);
		foreach ( $tampered as $why => $link ) {
			$reply = self::click( $link );
			$this->assertSame( 400, $reply['args']['response'], $why );
		}

		$this->assertCount( 2, self::meta( 7 ) );
		$this->assertCount( 1, self::meta( 8 ) );
	}

	public function test_a_page_view_without_the_link_parameters_is_left_alone() {
		$_GET = array( 'imagint_bis_unsub' => '1', 'p' => '7' ); // Missing the address and the token.
		$this->assertNull( eaa_s_reply( array( 'Imagint_Back_In_Stock', 'maybe_unsubscribe' ) ) );
		$_GET = array();
		$this->assertNull( eaa_s_reply( array( 'Imagint_Back_In_Stock', 'maybe_unsubscribe' ) ) );
	}

	/* ================================================================
	 * Keeping old signups
	 * ============================================================== */

	public function test_the_number_of_days_is_kept_between_zero_and_ten_years() {
		$this->assertSame( 0, Imagint_Back_In_Stock::keep_days(), 'default: keep until the email is sent' );
		foreach ( array( array( 30, 30 ), array( 99999, 3650 ), array( -5, 0 ), array( '45', 45 ) ) as $case ) {
			Imagint_Back_In_Stock::set_keep_days( $case[0] );
			$this->assertSame( $case[1], Imagint_Back_In_Stock::keep_days() );
		}
	}

	public function test_the_daily_cleanup_exists_exactly_when_days_are_set() {
		Imagint_Back_In_Stock::set_keep_days( 30 );
		Imagint_Back_In_Stock::set_keep_days( 60 );
		$this->assertCount( 1, $GLOBALS['eaa_s']['events'], 'changing the number does not add a second event' );
		$this->assertSame( Imagint_Back_In_Stock::CLEANUP_CRON, $GLOBALS['eaa_s']['events'][0][1] );
		$this->assertSame( 'daily', $GLOBALS['eaa_s']['events'][0][3] );

		Imagint_Back_In_Stock::set_keep_days( 0 );
		$this->assertSame( array(), $GLOBALS['eaa_s']['events'] );
	}

	public function test_cleanup_removes_only_signups_older_than_the_chosen_days() {
		$now = time();
		add_post_meta( 7, Imagint_Back_In_Stock::META, ( $now - 40 * DAY_IN_SECONDS ) . '|old@b.com' );
		add_post_meta( 7, Imagint_Back_In_Stock::META, ( $now - 29 * DAY_IN_SECONDS ) . '|recent@b.com' );
		add_post_meta( 8, Imagint_Back_In_Stock::META, ( $now - 400 * DAY_IN_SECONDS ) . '|ancient@b.com' );
		add_post_meta( 8, Imagint_Back_In_Stock::META, '0|unknown-time@b.com' ); // No known time: never removed by age.
		Imagint_Back_In_Stock::set_keep_days( 30 );

		$this->assertSame( 2, Imagint_Back_In_Stock::cleanup() );
		$this->assertSame( array( 'recent@b.com' ), self::emails( 7 ) );
		$this->assertSame( array( 'unknown-time@b.com' ), self::emails( 8 ) );
	}

	public function test_cleanup_does_nothing_while_every_signup_is_kept() {
		add_post_meta( 7, Imagint_Back_In_Stock::META, '1000|ancient@b.com' );
		$this->assertSame( 0, Imagint_Back_In_Stock::cleanup() );
		$this->assertCount( 1, self::meta( 7 ) );
	}
}
