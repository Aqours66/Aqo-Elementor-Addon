<?php
use PHPUnit\Framework\TestCase;

/**
 * Wishlist (includes/class-wishlist.php): the saved list, the shared link, and what a visitor may see.
 *
 * What goes wrong here is quiet: a draft product shown on someone's shared list, a guest's list lost
 * at login, or one account's list landing in another account on a shared computer. These tests
 * cover the list cleaning, the ?imagint_wl= share link (also when it is read from the page that sent an
 * AJAX request), the visibility rules, and the merge when a visitor logs in.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class WishlistTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/shop-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-woo-settings.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-wishlist.php';
		eaa_stub_reset();
		eaa_s_reset();
	}

	/** Change a plugin setting (Imagint Addons > WooCommerce). */
	private static function setting( $key, $value ) {
		$GLOBALS['eaa_stub']['settings'][ $key ] = $value;
	}

	private static function login( $id ) {
		$GLOBALS['eaa_s']['user_id'] = $id;
	}

	/* ================================================================
	 * Cleaning a list
	 * ============================================================== */

	public function test_a_list_is_whole_numbers_without_repeats_in_the_order_given() {
		$this->assertSame( array( 5, 3, 7 ), Imagint_Wishlist::clean_ids( '5, 3,5,abc,0,7,' ) );
		$this->assertSame( array( 9, 4 ), Imagint_Wishlist::clean_ids( array( '9', 4, '9', 0, '', null, array( 1 ), 'x' ) ) );
		$this->assertSame( array( 4 ), Imagint_Wishlist::clean_ids( array( '4.7' ) ), 'a decimal is cut to its whole part' );
	}

	public function test_anything_that_is_not_a_list_gives_an_empty_one() {
		$this->assertSame( array(), Imagint_Wishlist::clean_ids( '' ) );
		$this->assertSame( array(), Imagint_Wishlist::clean_ids( null ) );
		$this->assertSame( array(), Imagint_Wishlist::clean_ids( 42 ) );
		$this->assertSame( array(), Imagint_Wishlist::clean_ids( false ) );
	}

	public function test_a_list_never_grows_past_the_limit() {
		$this->assertSame( 100, Imagint_Wishlist::max_items(), 'default' );

		self::setting( 'wl_max', '3' );
		$this->assertSame( array( 1, 2, 3 ), Imagint_Wishlist::clean_ids( '1,2,3,4,5' ), 'the first ones stay' );

		self::setting( 'wl_max', '999' );
		$this->assertSame( 200, Imagint_Wishlist::max_items(), 'a cookie is small: never more than 200' );
		self::setting( 'wl_max', '0' );
		$this->assertSame( 1, Imagint_Wishlist::max_items() );

		$GLOBALS['eaa_s']['filters']['imagint_wishlist_max'] = 5;
		$this->assertSame( 5, Imagint_Wishlist::max_items(), 'a site can set its own limit with the filter' );
	}

	/* ================================================================
	 * Where the list lives
	 * ============================================================== */

	public function test_a_guest_uses_the_cookie() {
		$_COOKIE[ Imagint_Wishlist::COOKIE ] = '4,8,15,8';
		$this->assertSame( array( 4, 8, 15 ), Imagint_Wishlist::cookie_ids() );
		$this->assertSame( array( 4, 8, 15 ), Imagint_Wishlist::ids() );

		unset( $_COOKIE[ Imagint_Wishlist::COOKIE ] );
		$this->assertSame( array(), Imagint_Wishlist::ids() );
	}

	public function test_a_logged_in_visitor_uses_the_account_unless_the_site_says_cookie_only() {
		self::login( 3 );
		$GLOBALS['eaa_s']['usermeta'][3][ Imagint_Wishlist::META ] = array( 20, 20, 21, 'junk' );
		$_COOKIE[ Imagint_Wishlist::COOKIE ]                       = '99';

		$this->assertTrue( Imagint_Wishlist::uses_user_meta() );
		$this->assertSame( array( 20, 21 ), Imagint_Wishlist::ids(), 'the account list, cleaned' );

		self::setting( 'wl_storage', 'cookie' );
		$this->assertSame( 'cookie', Imagint_Wishlist::storage() );
		$this->assertFalse( Imagint_Wishlist::uses_user_meta() );
		$this->assertSame( array( 99 ), Imagint_Wishlist::ids() );
	}

	public function test_an_account_with_nothing_saved_has_an_empty_list() {
		$this->assertSame( array(), Imagint_Wishlist::user_ids( 77 ) );
	}

	/* ================================================================
	 * The shared link
	 * ============================================================== */

	public function test_a_shared_link_carries_post_ids_in_the_address() {
		$_GET[ Imagint_Wishlist::SHARE_PARAM ] = '12,34,56';
		$this->assertSame( array( 12, 34, 56 ), Imagint_Wishlist::shared_ids() );
		$this->assertTrue( Imagint_Wishlist::is_shared_view() );
	}

	public function bad_share_values() {
		return array(
			'nothing'              => array( '' ),
			'letters'              => array( '12,abc' ),
			'a space'              => array( '12, 34' ),
			'negative'             => array( '-5' ),
			'decimal'              => array( '1.5' ),
			'script'               => array( '<script>alert(1)</script>' ),
			'sql'                  => array( '1;DROP TABLE x' ),
			'only commas'          => array( ',,,' ),
		);
	}

	/**
	 * @dataProvider bad_share_values
	 */
	public function test_a_share_value_that_is_not_plain_ids_is_not_a_shared_view( $value ) {
		$_GET[ Imagint_Wishlist::SHARE_PARAM ] = $value;
		$this->assertSame( array(), Imagint_Wishlist::shared_ids() );
		$this->assertFalse( Imagint_Wishlist::is_shared_view() );
	}

	public function test_a_shared_link_is_cut_to_the_list_limit() {
		self::setting( 'wl_max', '2' );
		$_GET[ Imagint_Wishlist::SHARE_PARAM ] = '1,2,3,4';
		$this->assertSame( array( 1, 2 ), Imagint_Wishlist::shared_ids() );
	}

	public function test_the_list_loaded_by_ajax_reads_the_link_of_the_page_that_asked() {
		$GLOBALS['eaa_s']['ajax']    = true;
		$GLOBALS['eaa_s']['referer'] = 'https://example.test/wishlist/?foo=1&imagint_wl=7,8';
		$this->assertSame( array( 7, 8 ), Imagint_Wishlist::shared_ids() );
		$this->assertTrue( Imagint_Wishlist::is_shared_view() );
	}

	public function test_the_address_of_the_request_wins_over_the_referer() {
		$GLOBALS['eaa_s']['ajax']              = true;
		$GLOBALS['eaa_s']['referer']           = 'https://example.test/wishlist/?imagint_wl=7,8';
		$_GET[ Imagint_Wishlist::SHARE_PARAM ] = '1,2';
		$this->assertSame( array( 1, 2 ), Imagint_Wishlist::shared_ids() );
	}

	public function test_the_referer_is_only_read_during_ajax_and_only_for_plain_ids() {
		$GLOBALS['eaa_s']['referer'] = 'https://example.test/wishlist/?imagint_wl=7,8';
		$this->assertSame( array(), Imagint_Wishlist::shared_ids(), 'an ordinary page view does not read the referer' );

		$GLOBALS['eaa_s']['ajax'] = true;
		foreach ( array(
			'https://example.test/?imagint_wl[]=7',      // A list, not text.
			'https://example.test/?imagint_wl=7;8',
			'https://example.test/?other=1',
			'https://example.test/',
			'',
		) as $referer ) {
			$GLOBALS['eaa_s']['referer'] = $referer;
			$this->assertSame( array(), Imagint_Wishlist::shared_ids(), $referer );
		}
	}

	/* ================================================================
	 * What a visitor may see
	 * ============================================================== */

	public function test_only_published_public_content_can_be_saved() {
		eaa_s_post( 1, 'publish', 'product' );
		eaa_s_post( 2, 'publish', 'page' );
		eaa_s_post( 3, 'draft', 'product' );
		eaa_s_post( 4, 'private', 'product' );
		eaa_s_post( 5, 'publish', 'nav_menu_item' );
		eaa_s_post( 6, 'publish', 'elementor_library' );
		eaa_s_post( 7, 'publish', 'imagint_template' );

		$this->assertTrue( Imagint_Wishlist::is_saveable( 1 ) );
		$this->assertTrue( Imagint_Wishlist::is_saveable( '2' ) );
		foreach ( array( 3, 4, 5, 6, 7, 999 ) as $id ) {
			$this->assertFalse( Imagint_Wishlist::is_saveable( $id ), "post $id" );
		}
	}

	public function test_a_shared_list_shows_only_what_the_visitor_may_see() {
		eaa_s_product( 1, array( 'stock' => 'instock', 'visible' => true ) );
		eaa_s_post( 2, 'draft', 'product' );
		eaa_s_product( 3, array( 'stock' => 'instock', 'visible' => false, 'catalog' => 'hidden' ) );
		eaa_s_post( 4, 'publish', 'page' );

		$this->assertSame( array( 1, 4 ), Imagint_Wishlist::visible_ids( array( 1, 2, 3, 4, 999 ) ) );
	}

	public function test_a_saved_product_that_sold_out_stays_on_the_list_while_back_in_stock_is_on() {
		// WooCommerce hides it from the shop, but the person saved it to hear when it is back.
		eaa_s_product( 1, array( 'stock' => 'outofstock', 'visible' => false, 'catalog' => 'visible' ) );
		$this->assertSame( array( 1 ), Imagint_Wishlist::visible_ids( array( 1 ) ) );
	}

	public function test_a_sold_out_product_goes_when_back_in_stock_is_off_or_the_site_says_so() {
		eaa_s_product( 1, array( 'stock' => 'outofstock', 'visible' => false ) );

		$GLOBALS['eaa_s']['filters']['imagint_wishlist_keep_out_of_stock'] = false;
		$this->assertSame( array(), Imagint_Wishlist::visible_ids( array( 1 ) ), 'the filter turns it off' );

		unset( $GLOBALS['eaa_s']['filters']['imagint_wishlist_keep_out_of_stock'] );
		self::setting( 'woo_off', 'back-in-stock' );
		$this->assertSame( array(), Imagint_Wishlist::visible_ids( array( 1 ) ), 'Back In Stock is switched off' );
	}

	public function test_a_sold_out_product_that_is_hidden_from_the_catalogue_is_never_listed() {
		eaa_s_product( 1, array( 'stock' => 'outofstock', 'visible' => false, 'catalog' => 'hidden' ) );
		$this->assertSame( array(), Imagint_Wishlist::visible_ids( array( 1 ) ) );
	}

	public function test_an_unpublished_product_is_never_listed_even_when_it_is_sold_out() {
		eaa_s_product( 1, array( 'stock' => 'outofstock', 'visible' => false ) );
		$GLOBALS['eaa_s']['posts'][1]['status'] = 'draft';
		$this->assertSame( array(), Imagint_Wishlist::visible_ids( array( 1 ) ) );
	}

	public function test_an_invisible_product_that_is_in_stock_is_not_listed() {
		// Hidden for some other reason than stock (for example a password or a visibility setting).
		eaa_s_product( 1, array( 'stock' => 'instock', 'visible' => false ) );
		$this->assertSame( array(), Imagint_Wishlist::visible_ids( array( 1 ) ) );
	}

	/* ================================================================
	 * Logging in: the guest's list joins the account
	 * ============================================================== */

	private static function login_as( $id ) {
		Imagint_Wishlist::merge_on_login( 'someone', new WP_User( $id ) );
	}

	public function test_the_guest_list_joins_the_account_list_on_login() {
		foreach ( array( 5, 7, 9 ) as $id ) {
			eaa_s_post( $id, 'publish', 'product' );
		}
		eaa_s_post( 6, 'draft', 'product' );
		$GLOBALS['eaa_s']['usermeta'][3][ Imagint_Wishlist::META ] = array( 7, 9 );
		$_COOKIE[ Imagint_Wishlist::COOKIE ]                       = '5,6,7';

		self::login_as( 3 );

		$this->assertSame( array( 7, 9, 5 ), $GLOBALS['eaa_s']['usermeta'][3][ Imagint_Wishlist::META ], 'the account list first, then the new ones; the draft is left out' );
	}

	public function test_a_list_from_another_account_on_a_shared_computer_is_not_merged() {
		eaa_s_post( 5, 'publish', 'product' );
		$_COOKIE[ Imagint_Wishlist::COOKIE ]      = '5';
		$_COOKIE[ Imagint_Wishlist::USER_COOKIE ] = '2'; // The cookie list belongs to account 2.

		self::login_as( 3 );
		$this->assertArrayNotHasKey( 3, $GLOBALS['eaa_s']['usermeta'] );

		self::login_as( 2 );
		$this->assertSame( array( 5 ), $GLOBALS['eaa_s']['usermeta'][2][ Imagint_Wishlist::META ], 'its own owner gets it' );
	}

	public function test_nothing_is_written_when_there_is_nothing_to_merge() {
		eaa_s_post( 5, 'publish', 'product' );

		self::login_as( 3 ); // No cookie list at all.
		$this->assertArrayNotHasKey( 3, $GLOBALS['eaa_s']['usermeta'] );

		$_COOKIE[ Imagint_Wishlist::COOKIE ] = '5';
		$GLOBALS['eaa_s']['usermeta'][3][ Imagint_Wishlist::META ] = array( 5 );
		self::login_as( 3 );
		$this->assertSame( array( 5 ), $GLOBALS['eaa_s']['usermeta'][3][ Imagint_Wishlist::META ], 'already there: unchanged' );
	}

	public function test_the_merge_never_goes_past_the_limit() {
		foreach ( array( 1, 2, 3, 4 ) as $id ) {
			eaa_s_post( $id, 'publish', 'product' );
		}
		self::setting( 'wl_max', '3' );
		$GLOBALS['eaa_s']['usermeta'][3][ Imagint_Wishlist::META ] = array( 1, 2, 3 );
		$_COOKIE[ Imagint_Wishlist::COOKIE ]                       = '4';

		self::login_as( 3 );
		$this->assertSame( array( 1, 2, 3 ), $GLOBALS['eaa_s']['usermeta'][3][ Imagint_Wishlist::META ] );
	}

	public function test_no_merge_in_cookie_only_mode_or_for_something_that_is_not_a_user() {
		eaa_s_post( 5, 'publish', 'product' );
		$_COOKIE[ Imagint_Wishlist::COOKIE ] = '5';

		self::setting( 'wl_storage', 'cookie' );
		self::login_as( 3 );
		$this->assertArrayNotHasKey( 3, $GLOBALS['eaa_s']['usermeta'] );

		unset( $GLOBALS['eaa_stub']['settings']['wl_storage'] );
		Imagint_Wishlist::merge_on_login( 'x', 'not a user' );
		$this->assertSame( array(), $GLOBALS['eaa_s']['usermeta'] );
	}
}
