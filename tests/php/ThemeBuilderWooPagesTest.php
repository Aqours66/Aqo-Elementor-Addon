<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/theme-builder-stubs.php';

/**
 * Theme Builder: the Cart, Checkout, My Account and Thank You templates.
 *
 * What matters most here is safety: these pages hold the real WooCommerce
 * process, so a template must never take over a page without the WooCommerce
 * Page widget, and a site without such templates must behave exactly as before.
 */
class ThemeBuilderWooPagesTest extends TestCase {

	protected function setUp(): void {
		eaa_stub_reset();
		eaa_tb_reset();

		$matched = new ReflectionProperty( 'Imagint_Theme_Builder', 'matched' );
		$matched->setAccessible( true );
		$matched->setValue( null, array() );
	}

	private function page( array $flags ) {
		$GLOBALS['eaa_tb']['page'] = $flags;
	}

	private function templates( array $list ) {
		$GLOBALS['eaa_tb']['templates'] = $list;
	}

	private function with_woocommerce() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			eval( 'class WooCommerce {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- test stand-in.
		}
	}

	private function call_private( $method, array $args = array() ) {
		$ref = new ReflectionMethod( 'Imagint_Theme_Builder', $method );
		$ref->setAccessible( true );
		return $ref->invokeArgs( null, $args );
	}

	/** A shop page is a normal page for WordPress, so the singular flag is set too. */
	private function shop_page( $which ) {
		$this->page( array_merge( array( 'singular' => true ), is_array( $which ) ? $which : array( $which => true ) ) );
	}

	private function single_for_all_pages() {
		return eaa_tb_template( 90, 'single', array( array( 'mode' => 'include', 'loc' => 'all', 'ids' => array() ) ) );
	}

	/* ---- the types ---- */

	public function test_the_four_types_exist_with_a_hint_and_a_fixed_location() {
		$types = Imagint_Theme_Builder::types();
		$hints = Imagint_Theme_Builder::type_hints();
		$fixed = Imagint_Theme_Builder::fixed_locations();

		foreach ( array( 'cart', 'checkout', 'my-account', 'order-received' ) as $slug ) {
			$this->assertArrayHasKey( $slug, $types );
			$this->assertNotSame( '', $hints[ $slug ] );
			$this->assertArrayHasKey( $slug, $fixed, "$slug is matched by the page itself" );
			// The hint tells the reader about the widget that keeps WooCommerce working.
			$this->assertStringContainsString( 'WooCommerce Page widget', $hints[ $slug ] );
		}
	}

	public function test_imported_conditions_of_these_types_are_the_fixed_one() {
		$changed = 0;
		$rows    = $this->call_private( 'clean_imported_conditions', array( 'checkout', array( array( 'mode' => 'include', 'loc' => 'all', 'ids' => array() ) ), &$changed ) );
		$this->assertSame( array( array( 'mode' => 'include', 'loc' => 'wc_checkout', 'ids' => array() ) ), $rows );
	}

	/* ---- each page gets its own template ---- */

	public function test_each_page_uses_its_own_template() {
		$this->with_woocommerce();
		$this->templates(
			array(
				eaa_tb_template( 11, 'cart' ),
				eaa_tb_template( 12, 'checkout' ),
				eaa_tb_template( 13, 'my-account' ),
				eaa_tb_template( 14, 'order-received' ),
			)
		);

		$cases = array(
			array( array( 'cart' => true ), 'cart', 11 ),
			array( array( 'checkout' => true ), 'checkout', 12 ),
			array( array( 'account' => true ), 'my-account', 13 ),
			array( array( 'checkout' => true, 'order_received' => true ), 'order-received', 14 ),
		);
		foreach ( $cases as $case ) {
			$this->setUp();
			$this->with_woocommerce();
			$this->templates(
				array(
					eaa_tb_template( 11, 'cart' ),
					eaa_tb_template( 12, 'checkout' ),
					eaa_tb_template( 13, 'my-account' ),
					eaa_tb_template( 14, 'order-received' ),
				)
			);
			$this->shop_page( $case[0] );
			$this->assertSame( $case[1], Imagint_Theme_Builder::page_type(), $case[1] );
			$this->assertSame( $case[2], Imagint_Theme_Builder::get_active_id( $case[1] ), $case[1] );
		}
	}

	public function test_the_thank_you_page_does_not_use_the_checkout_template() {
		$this->with_woocommerce();
		$this->templates( array( eaa_tb_template( 12, 'checkout' ) ) );
		$this->shop_page( array( 'checkout' => true, 'order_received' => true ) );

		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'checkout' ) );
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	public function test_a_template_is_not_used_on_other_pages() {
		$this->with_woocommerce();
		$this->templates( array( eaa_tb_template( 11, 'cart' ), eaa_tb_template( 12, 'checkout' ) ) );

		$this->shop_page( 'account' );
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );

		$this->setUp();
		$this->with_woocommerce();
		$this->templates( array( eaa_tb_template( 11, 'cart' ) ) );
		$this->page( array( 'singular' => true ) ); // An ordinary page.
		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'cart' ) );
	}

	/* ---- safety ---- */

	public function test_a_template_without_the_woocommerce_widget_is_ignored() {
		$this->with_woocommerce();
		$this->templates( array( eaa_tb_template( 11, 'checkout', array(), array( 'woo_widget' => false ) ) ) );
		$this->shop_page( 'checkout' );

		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'checkout' ) );
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	public function test_an_ignored_template_leaves_the_page_to_what_it_used_before() {
		$this->with_woocommerce();
		// A Single Post template for all pages already existed: the broken Cart template must not change that.
		$this->templates( array( eaa_tb_template( 11, 'cart', array(), array( 'woo_widget' => false ) ), $this->single_for_all_pages() ) );
		$this->shop_page( 'cart' );

		$this->assertSame( 'single', Imagint_Theme_Builder::page_type() );
	}

	public function test_a_working_template_wins_over_the_single_post_template() {
		$this->with_woocommerce();
		$this->templates( array( eaa_tb_template( 11, 'cart' ), $this->single_for_all_pages() ) );
		$this->shop_page( 'cart' );

		$this->assertSame( 'cart', Imagint_Theme_Builder::page_type() );
	}

	public function test_the_newest_working_template_is_used_and_a_broken_newer_one_is_skipped() {
		$this->with_woocommerce();
		$this->templates(
			array(
				eaa_tb_template( 11, 'cart' ),
				eaa_tb_template( 15, 'cart', array(), array( 'woo_widget' => false ) ),
			)
		);
		$this->shop_page( 'cart' );

		$this->assertSame( 11, Imagint_Theme_Builder::get_active_id( 'cart' ) );
	}

	public function test_a_draft_template_is_never_used() {
		$this->with_woocommerce();
		$this->templates( array( eaa_tb_template( 11, 'cart', array(), array( 'status' => 'draft' ) ) ) );
		$this->shop_page( 'cart' );

		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'cart' ) );
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	public function test_a_site_without_these_templates_behaves_as_before() {
		$this->with_woocommerce();
		$this->templates( array( $this->single_for_all_pages() ) );
		$this->shop_page( 'checkout' );

		$this->assertSame( 'single', Imagint_Theme_Builder::page_type() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_nothing_happens_without_woocommerce() {
		$this->assertFalse( class_exists( 'WooCommerce' ) );
		$this->templates( array( eaa_tb_template( 11, 'cart' ) ) );
		$this->shop_page( 'cart' );

		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'cart' ) );
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	/* ---- the admin-bar report ---- */

	public function test_the_admin_bar_report_names_these_pages() {
		$this->with_woocommerce();
		$this->templates( array( eaa_tb_template( 14, 'order-received' ) ) );
		$this->shop_page( array( 'checkout' => true, 'order_received' => true ) );

		$this->assertSame( 'order-received', $this->call_private( 'debug_body_type' ) );
	}
}
