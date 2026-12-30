<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/theme-builder-stubs.php';

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id = null ) {
		$tpl = eaa_tb_find( $id );
		return $tpl ? (object) array(
			'ID'          => $tpl['id'],
			'post_type'   => 'imagint_template',
			'post_status' => $tpl['status'],
		) : null;
	}
}
if ( ! function_exists( 'get_the_title' ) ) {
	function get_the_title( $post = 0 ) {
		return 'Template ' . ( is_object( $post ) ? $post->ID : (int) $post );
	}
}

require_once ELEMENTOR_ADDON_PATH . 'includes/class-woo-settings.php';

/**
 * The WooCommerce tab: the template chosen for a shop page, and the shop feature switches.
 *
 * What matters most is safety: a site that never opens the tab behaves exactly as before, and a
 * chosen template that can not be used (deleted, draft, wrong type, no WooCommerce Page widget)
 * must never leave the real cart or checkout hidden.
 */
class WooSettingsTest extends TestCase {

	protected function setUp(): void {
		eaa_stub_reset();
		eaa_tb_reset();

		$matched = new ReflectionProperty( 'Imagint_Theme_Builder', 'matched' );
		$matched->setAccessible( true );
		$matched->setValue( null, array() );

		if ( ! class_exists( 'WooCommerce' ) ) {
			eval( 'class WooCommerce {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- test stand-in.
		}
	}

	private function choose( array $pins ) {
		$GLOBALS['eaa_stub']['options'][ Imagint_Woo_Settings::OPT_TEMPLATES ] = $pins;
	}

	private function templates( array $list ) {
		$GLOBALS['eaa_tb']['templates'] = $list;
	}

	private function cart_page() {
		$GLOBALS['eaa_tb']['page'] = array( 'singular' => true, 'cart' => true );
	}

	private function shop_page() {
		$GLOBALS['eaa_tb']['page'] = array( 'archive' => true, 'shop' => true );
	}

	private function settings( array $values ) {
		$GLOBALS['eaa_stub']['settings'] = $values;
	}

	/* ---- nothing chosen: the old behaviour ---- */

	public function test_nothing_chosen_keeps_the_automatic_choice() {
		$this->templates( array( eaa_tb_template( 11, 'cart' ), eaa_tb_template( 12, 'cart' ) ) );
		$this->cart_page();

		$this->assertSame( array(), Imagint_Woo_Settings::pins() );
		$this->assertSame( 0, Imagint_Woo_Settings::pinned( 'cart' ) );
		$this->assertSame( 12, Imagint_Theme_Builder::get_active_id( 'cart' ), 'the newest template, as before' );
	}

	/* ---- a chosen template ---- */

	public function test_a_chosen_template_wins_over_a_newer_one() {
		$this->templates( array( eaa_tb_template( 11, 'cart' ), eaa_tb_template( 12, 'cart' ) ) );
		$this->choose( array( 'cart' => 11 ) );
		$this->cart_page();

		$this->assertSame( 11, Imagint_Theme_Builder::get_active_id( 'cart' ) );
		$this->assertSame( 'cart', Imagint_Theme_Builder::page_type() );
	}

	public function test_the_woocommerce_default_turns_the_template_off() {
		$this->templates( array( eaa_tb_template( 11, 'cart' ) ) );
		$this->choose( array( 'cart' => -1 ) );
		$this->cart_page();

		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'cart' ) );
		$this->assertSame( '', Imagint_Theme_Builder::page_type(), 'the normal Cart page is shown' );
	}

	public function test_the_woocommerce_default_also_works_for_the_shop_page() {
		$this->templates( array( eaa_tb_template( 40, 'product-archive', array( array( 'mode' => 'include', 'loc' => 'shop_all', 'ids' => array() ) ) ) ) );
		$this->shop_page();
		$this->assertSame( 'product-archive', Imagint_Theme_Builder::page_type(), 'before the choice' );

		$this->setUp();
		$this->templates( array( eaa_tb_template( 40, 'product-archive', array( array( 'mode' => 'include', 'loc' => 'shop_all', 'ids' => array() ) ) ) ) );
		$this->choose( array( 'product-archive' => -1 ) );
		$this->shop_page();
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	/* ---- safety: a chosen template that can not be used ---- */

	public function test_a_chosen_template_without_the_woocommerce_widget_is_never_used() {
		$this->templates(
			array(
				eaa_tb_template( 11, 'cart' ),
				eaa_tb_template( 12, 'cart', array(), array( 'woo_widget' => false ) ),
			)
		);
		$this->choose( array( 'cart' => 12 ) );
		$this->cart_page();

		$this->assertSame( 11, Imagint_Theme_Builder::get_active_id( 'cart' ), 'falls back to the automatic choice' );
	}

	public function test_a_chosen_draft_is_never_used() {
		$this->templates(
			array(
				eaa_tb_template( 11, 'cart' ),
				eaa_tb_template( 12, 'cart', array(), array( 'status' => 'draft' ) ),
			)
		);
		$this->choose( array( 'cart' => 12 ) );
		$this->cart_page();

		$this->assertSame( 11, Imagint_Theme_Builder::get_active_id( 'cart' ) );
	}

	public function test_a_chosen_template_of_another_type_is_never_used() {
		$this->templates( array( eaa_tb_template( 11, 'cart' ), eaa_tb_template( 13, 'checkout' ) ) );
		$this->choose( array( 'cart' => 13 ) );
		$this->cart_page();

		$this->assertSame( 11, Imagint_Theme_Builder::get_active_id( 'cart' ) );
	}

	public function test_a_deleted_template_goes_back_to_automatic_and_nothing_breaks() {
		$this->templates( array() );
		$this->choose( array( 'cart' => 99 ) );
		$this->cart_page();

		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'cart' ) );
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	public function test_a_choice_is_only_used_on_its_own_page() {
		$this->templates( array( eaa_tb_template( 11, 'cart' ) ) );
		$this->choose( array( 'cart' => 11 ) );
		$GLOBALS['eaa_tb']['page'] = array( 'singular' => true ); // An ordinary page.

		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'cart' ) );
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	/* ---- reading the saved choices ---- */

	public function test_the_saved_choices_are_cleaned() {
		$this->choose(
			array(
				'cart'      => '11',
				'checkout'  => -1,
				'my-account' => 0,
				'bogus'     => 5,
				'order-received' => 'abc',
				'product-archive' => -7,
			)
		);

		$this->assertSame( array( 'cart' => 11, 'checkout' => -1 ), Imagint_Woo_Settings::pins() );
	}

	public function test_garbage_in_the_option_is_ignored() {
		$GLOBALS['eaa_stub']['options'][ Imagint_Woo_Settings::OPT_TEMPLATES ] = 'nonsense';
		$this->assertSame( array(), Imagint_Woo_Settings::pins() );
	}

	/* ---- the table of the screen ---- */

	public function test_the_rows_describe_each_page() {
		$this->templates(
			array(
				eaa_tb_template( 11, 'cart' ),
				eaa_tb_template( 12, 'cart', array(), array( 'woo_widget' => false ) ),
				eaa_tb_template( 13, 'cart', array(), array( 'status' => 'draft' ) ),
			)
		);
		$this->choose( array( 'cart' => 11, 'checkout' => -1 ) );

		$rows = Imagint_Woo_Settings::rows();

		$this->assertSame( Imagint_Woo_Settings::pinnable_types(), array_keys( $rows ) );
		$this->assertSame( 'pinned', $rows['cart']['state'] );
		$this->assertSame( 11, $rows['cart']['current'] );
		$this->assertSame( 1, $rows['cart']['drafts'] );
		$this->assertCount( 2, $rows['cart']['templates'], 'the draft is not offered' );
		$this->assertSame( 'widget', $rows['cart']['templates'][0]['problem'], 'newest first; the one without the widget is flagged' );
		$this->assertSame( 'off', $rows['checkout']['state'] );
		$this->assertSame( 'none', $rows['my-account']['state'] );
	}

	public function test_the_automatic_row_names_the_template_the_site_would_use() {
		$this->templates( array( eaa_tb_template( 11, 'cart' ), eaa_tb_template( 12, 'cart', array(), array( 'priority' => 20 ) ) ) );
		$rows = Imagint_Woo_Settings::rows();

		$this->assertSame( 'auto', $rows['cart']['state'] );
		$this->assertSame( 12, $rows['cart']['current'], 'a higher priority wins' );
	}

	public function test_a_chosen_template_that_cannot_be_used_is_reported() {
		$this->templates( array( eaa_tb_template( 11, 'cart' ), eaa_tb_template( 12, 'cart', array(), array( 'woo_widget' => false ) ) ) );
		$this->choose( array( 'cart' => 12 ) );
		$rows = Imagint_Woo_Settings::rows();

		$this->assertSame( 'pinned-bad', $rows['cart']['state'] );
		$this->assertSame( 11, $rows['cart']['current'], 'what the site really uses instead' );
	}

	/* ---- the feature switches ---- */

	public function test_every_feature_is_on_by_default_except_swatches() {
		foreach ( array_keys( Imagint_Woo_Settings::features() ) as $key ) {
			$this->assertSame( 'swatches' !== $key, Imagint_Woo_Settings::is_enabled( $key ), $key );
		}
	}

	public function test_a_feature_in_the_off_list_is_off() {
		$this->settings( array( 'woo_off' => 'wishlist,compare,nonsense' ) );

		$this->assertSame( array( 'wishlist', 'compare' ), Imagint_Woo_Settings::off_list(), 'unknown names are dropped' );
		$this->assertFalse( Imagint_Woo_Settings::is_enabled( 'wishlist' ) );
		$this->assertFalse( Imagint_Woo_Settings::is_enabled( 'compare' ) );
		$this->assertTrue( Imagint_Woo_Settings::is_enabled( 'quick-view' ) );
	}

	public function test_swatches_follow_their_own_setting() {
		$this->settings( array( 'sw_enabled' => 'yes' ) );
		$this->assertTrue( Imagint_Woo_Settings::is_enabled( 'swatches' ) );

		$this->settings( array( 'sw_enabled' => '' ) );
		$this->assertFalse( Imagint_Woo_Settings::is_enabled( 'swatches' ) );
	}

	public function test_an_unknown_feature_counts_as_on() {
		$this->assertTrue( Imagint_Woo_Settings::is_enabled( 'does-not-exist' ) );
	}

	public function test_widgets_of_a_switched_off_feature_are_blocked() {
		$this->settings( array( 'woo_off' => 'compare' ) );

		$this->assertTrue( Imagint_Woo_Settings::widget_blocked( 'compare-bar-widget' ) );
		$this->assertTrue( Imagint_Woo_Settings::widget_blocked( 'compare-table-widget' ) );
		$this->assertTrue( Imagint_Woo_Settings::widget_blocked( 'compare-button-widget' ) );
		$this->assertFalse( Imagint_Woo_Settings::widget_blocked( 'wishlist-button-widget' ) );
		$this->assertFalse( Imagint_Woo_Settings::widget_blocked( 'timeline-widget' ), 'a widget that belongs to no feature is never blocked' );
	}

	public function test_every_feature_widget_exists_as_a_file() {
		foreach ( Imagint_Woo_Settings::features() as $key => $feature ) {
			foreach ( $feature['widgets'] as $slug ) {
				$this->assertFileExists( ELEMENTOR_ADDON_PATH . 'widgets/' . $slug . '.php', "$key: $slug" );
			}
		}
	}

	public function test_numbers_are_kept_inside_their_limits() {
		$this->settings( array( 'cmp_max' => 99, 'wl_max' => 0, 'rv_max' => '12' ) );

		$this->assertSame( 8, Imagint_Woo_Settings::number( 'cmp_max', 4, 2, 8 ) );
		$this->assertSame( 1, Imagint_Woo_Settings::number( 'wl_max', 100, 1, 200 ), 'an empty or zero value is clamped' );
		$this->assertSame( 12, Imagint_Woo_Settings::number( 'rv_max', 20, 4, 40 ) );
		$this->assertSame( 20, Imagint_Woo_Settings::number( 'missing', 20, 4, 40 ), 'the fallback when nothing is saved' );
	}
}
