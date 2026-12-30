<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/theme-builder-stubs.php';

/**
 * Theme Builder: which body template applies to a page, with the Product Category,
 * Author Archive and Date Archive types.
 *
 * WordPress is replaced by tests/php/theme-builder-stubs.php. The page being shown
 * is set with page( array( 'author' => true, ... ) ); templates with templates( ... ).
 */
class ThemeBuilderPageTypeTest extends TestCase {

	protected function setUp(): void {
		eaa_stub_reset();
		eaa_tb_reset();

		// The class remembers the template it picked for the request: forget it between tests.
		$matched = new ReflectionProperty( 'Imagint_Theme_Builder', 'matched' );
		$matched->setAccessible( true );
		$matched->setValue( null, array() );
	}

	/* ---- helpers ---- */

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

	private function author_page() {
		$this->page( array( 'author' => true, 'archive' => true ) );
	}

	private function date_page() {
		$this->page( array( 'date' => true, 'archive' => true ) );
	}

	/** A category page: product category 5 of the shop. */
	private function category_page( $term_id = 5 ) {
		$this->page(
			array(
				'archive'     => true,
				'tax'         => 'product_cat',
				'term_id'     => $term_id,
				'product_tax' => true,
				'product_cat' => true,
			)
		);
	}

	/* ---- the type list ---- */

	public function test_the_new_types_are_registered() {
		$types = Imagint_Theme_Builder::types();
		foreach ( array( 'product-category', 'author-archive', 'date-archive' ) as $slug ) {
			$this->assertArrayHasKey( $slug, $types );
			$this->assertNotSame( '', $types[ $slug ] );
		}
		// Nothing that existed before went missing.
		foreach ( array( 'header', 'footer', 'loop-item', 'section', 'single', 'single-product', 'product-archive', 'search', 'not-found', 'popup' ) as $slug ) {
			$this->assertArrayHasKey( $slug, $types );
		}
	}

	public function test_every_type_has_a_hint() {
		$hints = Imagint_Theme_Builder::type_hints();
		foreach ( array_keys( Imagint_Theme_Builder::types() ) as $slug ) {
			$this->assertArrayHasKey( $slug, $hints, $slug );
			$this->assertNotSame( '', $hints[ $slug ], $slug );
		}
	}

	public function test_fixed_locations_belong_to_real_types_and_real_locations() {
		$this->with_woocommerce(); // The shop pages are only offered as locations when WooCommerce is active.
		$fixed = Imagint_Theme_Builder::fixed_locations();
		$this->assertSame( array( 'search', 'not-found', 'author-archive', 'date-archive', 'cart', 'checkout', 'my-account', 'order-received' ), array_keys( $fixed ) );
		$this->assertArrayHasKey( 'author', Imagint_Theme_Builder::flat_locations() );
		$this->assertArrayHasKey( 'date', Imagint_Theme_Builder::flat_locations() );
		foreach ( $fixed as $type => $loc ) {
			$this->assertArrayHasKey( $type, Imagint_Theme_Builder::types() );
			$this->assertArrayHasKey( $loc, Imagint_Theme_Builder::flat_locations(), $type );
		}
	}

	/* ---- Author Archive ---- */

	public function test_author_page_uses_the_author_template() {
		$this->author_page();
		$this->templates( array( eaa_tb_template( 10, 'author-archive' ) ) );

		$this->assertSame( 'author-archive', Imagint_Theme_Builder::page_type() );
		$this->assertSame( 10, Imagint_Theme_Builder::get_active_id( 'author-archive' ) );
		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'date-archive' ) );
	}

	public function test_author_page_without_a_template_keeps_the_theme() {
		$this->author_page();
		$this->templates( array( eaa_tb_template( 10, 'date-archive' ) ) );

		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	public function test_author_template_is_not_used_on_other_pages() {
		$this->templates( array( eaa_tb_template( 10, 'author-archive' ) ) );

		$this->page( array() ); // a plain page of the site.
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'author-archive' ) );

		$this->date_page();
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	public function test_author_template_ignores_whatever_conditions_were_saved() {
		// Like Search Results, the page decides, so even an empty or odd saved condition still matches.
		$this->author_page();
		$this->templates( array( eaa_tb_template( 10, 'author-archive', array() ) ) );
		$this->assertSame( 10, Imagint_Theme_Builder::get_active_id( 'author-archive' ) );
	}

	public function test_newest_author_template_wins_then_priority() {
		$this->author_page();
		$this->templates( array( eaa_tb_template( 5, 'author-archive' ), eaa_tb_template( 9, 'author-archive' ) ) );
		$this->assertSame( 9, Imagint_Theme_Builder::get_active_id( 'author-archive' ) );

		$this->setUp();
		$this->author_page();
		$this->templates( array( eaa_tb_template( 5, 'author-archive', array(), array( 'priority' => 20 ) ), eaa_tb_template( 9, 'author-archive' ) ) );
		$this->assertSame( 5, Imagint_Theme_Builder::get_active_id( 'author-archive' ) );
	}

	public function test_unbuilt_and_unpublished_author_templates_are_skipped() {
		$this->author_page();
		$this->templates(
			array(
				eaa_tb_template( 4, 'author-archive' ),
				eaa_tb_template( 8, 'author-archive', array(), array( 'edit_mode' => '' ) ),
				eaa_tb_template( 9, 'author-archive', array(), array( 'status' => 'draft' ) ),
			)
		);
		$this->assertSame( 4, Imagint_Theme_Builder::get_active_id( 'author-archive' ) );
	}

	/* ---- Date Archive ---- */

	public function test_year_month_and_day_pages_use_the_date_template() {
		$this->date_page(); // WordPress sets is_date() for all three.
		$this->templates( array( eaa_tb_template( 11, 'date-archive' ) ) );

		$this->assertSame( 'date-archive', Imagint_Theme_Builder::page_type() );
		$this->assertSame( 11, Imagint_Theme_Builder::get_active_id( 'date-archive' ) );
		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'author-archive' ) );
	}

	public function test_date_page_without_a_template_keeps_the_theme() {
		$this->date_page();
		$this->templates( array( eaa_tb_template( 10, 'author-archive' ) ) );
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	/* ---- Search, 404 and the other types still win where they should ---- */

	public function test_a_search_filtered_by_author_is_still_a_search() {
		$this->page( array( 'search' => true, 'author' => true, 'archive' => true ) );
		$this->templates( array( eaa_tb_template( 1, 'search' ), eaa_tb_template( 2, 'author-archive' ) ) );

		$this->assertSame( 'search', Imagint_Theme_Builder::page_type() );
		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'author-archive' ) );
	}

	public function test_a_search_filtered_by_date_does_not_borrow_the_date_template() {
		$this->page( array( 'search' => true, 'date' => true, 'archive' => true ) );
		$this->templates( array( eaa_tb_template( 2, 'date-archive' ) ) );

		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'date-archive' ) );
	}

	public function test_search_and_404_templates_still_work() {
		$this->templates( array( eaa_tb_template( 1, 'search' ), eaa_tb_template( 2, 'not-found' ) ) );

		$this->page( array( 'search' => true ) );
		$this->assertSame( 'search', Imagint_Theme_Builder::page_type() );

		$this->setUp();
		$this->templates( array( eaa_tb_template( 1, 'search' ), eaa_tb_template( 2, 'not-found' ) ) );
		$this->page( array( '404' => true ) );
		$this->assertSame( 'not-found', Imagint_Theme_Builder::page_type() );
	}

	public function test_single_post_template_still_works() {
		$this->page( array( 'singular' => true ) );
		$this->templates( array( eaa_tb_template( 3, 'single', array( array( 'mode' => 'include', 'loc' => 'all', 'ids' => array() ) ) ) ) );
		$this->assertSame( 'single', Imagint_Theme_Builder::page_type() );
	}

	/* ---- Header / footer conditions for the two new locations ---- */

	public function test_a_header_can_be_shown_on_author_pages_only() {
		$this->templates( array( eaa_tb_template( 20, 'header', array( array( 'mode' => 'include', 'loc' => 'author', 'ids' => array() ) ) ) ) );

		$this->author_page();
		$this->assertSame( 20, Imagint_Theme_Builder::get_active_id( 'header' ) );

		$this->setUp();
		$this->templates( array( eaa_tb_template( 20, 'header', array( array( 'mode' => 'include', 'loc' => 'author', 'ids' => array() ) ) ) ) );
		$this->date_page();
		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'header' ) );
	}

	public function test_a_header_for_date_pages_beats_one_for_all_archives() {
		$this->date_page();
		$this->templates(
			array(
				eaa_tb_template( 30, 'header', array( array( 'mode' => 'include', 'loc' => 'date', 'ids' => array() ) ) ),
				eaa_tb_template( 31, 'header', array( array( 'mode' => 'include', 'loc' => 'archive', 'ids' => array() ) ) ),
			)
		);
		// 31 is newer, but "Date archives" is more specific than "All archives".
		$this->assertSame( 30, Imagint_Theme_Builder::get_active_id( 'header' ) );
	}

	/* ---- Product Category ---- */

	public function test_a_category_page_prefers_the_product_category_template() {
		$this->with_woocommerce();
		$this->category_page();
		$this->templates(
			array(
				eaa_tb_template( 40, 'product-archive', array( array( 'mode' => 'include', 'loc' => 'shop_all', 'ids' => array() ) ) ),
				eaa_tb_template( 41, 'product-category', array( array( 'mode' => 'include', 'loc' => 'tax:product_cat', 'ids' => array() ) ) ),
			)
		);

		$this->assertSame( 'product-category', Imagint_Theme_Builder::page_type() );
		$this->assertSame( 41, Imagint_Theme_Builder::get_active_id( 'product-category' ) );
	}

	public function test_a_category_without_its_own_template_falls_back_to_the_shop_template() {
		$this->with_woocommerce();
		$this->category_page( 5 );
		$this->templates(
			array(
				eaa_tb_template( 40, 'product-archive', array( array( 'mode' => 'include', 'loc' => 'shop_all', 'ids' => array() ) ) ),
				// Only for category 7.
				eaa_tb_template( 41, 'product-category', array( array( 'mode' => 'include', 'loc' => 'term:product_cat', 'ids' => array( 7 ) ) ) ),
			)
		);

		$this->assertSame( 'product-archive', Imagint_Theme_Builder::page_type() );
		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'product-category' ) );
	}

	public function test_a_specific_category_template_matches_that_category() {
		$this->with_woocommerce();
		$this->category_page( 7 );
		$this->templates(
			array(
				eaa_tb_template( 40, 'product-category', array( array( 'mode' => 'include', 'loc' => 'tax:product_cat', 'ids' => array() ) ) ),
				eaa_tb_template( 41, 'product-category', array( array( 'mode' => 'include', 'loc' => 'term:product_cat', 'ids' => array( 7 ) ) ) ),
			)
		);
		// "Specific categories" is more specific than "All product categories".
		$this->assertSame( 41, Imagint_Theme_Builder::get_active_id( 'product-category' ) );
	}

	public function test_the_shop_page_and_product_tags_keep_the_shop_template() {
		$this->with_woocommerce();
		$tpls = array(
			eaa_tb_template( 40, 'product-archive', array( array( 'mode' => 'include', 'loc' => 'shop_all', 'ids' => array() ) ) ),
			eaa_tb_template( 41, 'product-category', array( array( 'mode' => 'include', 'loc' => 'tax:product_cat', 'ids' => array() ) ) ),
		);

		$this->templates( $tpls );
		$this->page( array( 'shop' => true, 'archive' => true ) );
		$this->assertSame( 'product-archive', Imagint_Theme_Builder::page_type() );

		$this->setUp();
		$this->templates( $tpls );
		$this->page( array( 'archive' => true, 'tax' => 'product_tag', 'term_id' => 3, 'product_tax' => true ) );
		$this->assertSame( 'product-archive', Imagint_Theme_Builder::page_type() );
		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'product-category' ) );
	}

	public function test_a_product_search_is_still_a_search() {
		$this->with_woocommerce();
		$this->page( array( 'search' => true, 'archive' => true, 'product_tax' => true, 'product_cat' => true, 'tax' => 'product_cat', 'term_id' => 5 ) );
		$this->templates(
			array(
				eaa_tb_template( 1, 'search' ),
				eaa_tb_template( 41, 'product-category', array( array( 'mode' => 'include', 'loc' => 'tax:product_cat', 'ids' => array() ) ) ),
			)
		);
		$this->assertSame( 'search', Imagint_Theme_Builder::page_type() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_product_category_does_nothing_without_woocommerce() {
		$this->assertFalse( class_exists( 'WooCommerce' ) );
		$this->category_page();
		$this->templates( array( eaa_tb_template( 41, 'product-category', array( array( 'mode' => 'include', 'loc' => 'all', 'ids' => array() ) ) ) ) );

		$this->assertSame( 0, Imagint_Theme_Builder::get_active_id( 'product-category' ) );
		$this->assertSame( '', Imagint_Theme_Builder::page_type() );
	}

	/* ---- Import and the admin-bar report ---- */

	public function test_imported_author_and_date_templates_get_their_fixed_condition() {
		$changed = 0;
		$author  = $this->call_private( 'clean_imported_conditions', array( 'author-archive', array( array( 'loc' => 'all' ) ), &$changed ) );
		$date    = $this->call_private( 'clean_imported_conditions', array( 'date-archive', array(), &$changed ) );

		$this->assertSame( array( array( 'mode' => 'include', 'loc' => 'author', 'ids' => array() ) ), $author );
		$this->assertSame( array( array( 'mode' => 'include', 'loc' => 'date', 'ids' => array() ) ), $date );
	}

	public function test_imported_search_and_404_conditions_are_unchanged() {
		$changed = 0;
		$search  = $this->call_private( 'clean_imported_conditions', array( 'search', array(), &$changed ) );
		$nf      = $this->call_private( 'clean_imported_conditions', array( 'not-found', array(), &$changed ) );

		$this->assertSame( array( array( 'mode' => 'include', 'loc' => 'search', 'ids' => array() ) ), $search );
		$this->assertSame( array( array( 'mode' => 'include', 'loc' => '404', 'ids' => array() ) ), $nf );
	}

	public function test_imported_product_category_keeps_its_conditions() {
		$this->with_woocommerce();
		$changed = 0;
		$rows    = array( array( 'mode' => 'include', 'loc' => 'tax:product_cat', 'ids' => array() ) );
		$this->assertSame( $rows, $this->call_private( 'clean_imported_conditions', array( 'product-category', $rows, &$changed ) ) );
		$this->assertSame( 0, $changed );
	}

	public function test_admin_bar_report_names_the_body_type_of_author_and_date_pages() {
		$this->author_page();
		$this->assertSame( 'author-archive', $this->call_private( 'debug_body_type' ) );

		$this->date_page();
		$this->assertSame( 'date-archive', $this->call_private( 'debug_body_type' ) );

		$this->with_woocommerce();
		$this->category_page();
		$this->templates( array( eaa_tb_template( 41, 'product-category', array( array( 'mode' => 'include', 'loc' => 'tax:product_cat', 'ids' => array() ) ) ) ) );
		$this->assertSame( 'product-category', $this->call_private( 'debug_body_type' ) );
	}
}
