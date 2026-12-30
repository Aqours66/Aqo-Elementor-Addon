<?php
use PHPUnit\Framework\TestCase;

/**
 * Product Filters, server side: what the browser may ask for (normalize), how it narrows
 * the product query (apply_to_args, price_clauses), the shop price range and swatch colours.
 *
 * Every test runs in its own process because the WordPress stand-ins in
 * tests/php/product-filter-stubs.php share function names with other test files.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ProductFilterTest extends TestCase {

	protected function setUp(): void {
		// Loaded here, not at the top of the file: PHPUnit loads every test file in one process
		// before running anything, and these stand-ins must not collide with the other files' ones.
		require_once __DIR__ . '/product-filter-stubs.php';
		eaa_stub_reset();
		eaa_pf_reset();
	}

	/* ---------------- normalize() ---------------- */

	public function test_nothing_chosen_gives_an_empty_filter() {
		$this->assertSame( array(), Imagint_Product_Filter::normalize( '' ) );
		$this->assertSame( array(), Imagint_Product_Filter::normalize( '{}' ) );
		$this->assertSame( array(), Imagint_Product_Filter::normalize( 'not json' ) );
		$this->assertSame( array(), Imagint_Product_Filter::normalize( '[1,2,3]' ) );
		$this->assertSame( array(), Imagint_Product_Filter::normalize( '{"stock":0,"sale":0,"attrs":{}}' ) );
	}

	public function test_prices_are_cleaned_and_put_in_order() {
		$pf = Imagint_Product_Filter::normalize( '{"min":"150.456","max":20}' );
		$this->assertSame( 20.0, $pf['min'] );
		$this->assertSame( 150.46, $pf['max'] );

		$pf = Imagint_Product_Filter::normalize( '{"min":-5,"max":"abc","stock":1}' );
		$this->assertNull( $pf['min'] );
		$this->assertNull( $pf['max'] );
		$this->assertTrue( $pf['stock'] );

		$pf = Imagint_Product_Filter::normalize( '{"max":99999999999,"sale":1}' );
		$this->assertNull( $pf['max'], 'absurdly large prices are refused' );
	}

	public function test_only_real_attributes_and_existing_terms_survive() {
		$pf = Imagint_Product_Filter::normalize(
			'{"attrs":{"pa_color":["red","BLUE","nope","red"],"pa_size":["xxl"],"post_tag":["x"],"pa_missing":["a"]}}'
		);
		$this->assertSame( array( 'pa_color' => array( 'blue', 'red' ) ), $pf['attrs'] );
	}

	public function test_the_same_choice_always_gives_the_same_result() {
		$a = Imagint_Product_Filter::normalize( '{"attrs":{"pa_size":["m","s"],"pa_color":["red"]},"stock":1}' );
		$b = Imagint_Product_Filter::normalize( '{"stock":1,"attrs":{"pa_color":["red"],"pa_size":["s","m"]}}' );
		$this->assertSame( $a, $b );
		$this->assertSame( array( 'pa_color', 'pa_size' ), array_keys( $a['attrs'] ) );
	}

	public function test_oversized_requests_are_refused() {
		$this->assertSame( array(), Imagint_Product_Filter::normalize( '{"stock":1,"x":"' . str_repeat( 'a', 5000 ) . '"}' ) );
	}

	public function test_normalizing_twice_changes_nothing() {
		$once = Imagint_Product_Filter::normalize( '{"min":10,"max":50,"sale":1,"attrs":{"pa_color":["red"]}}' );
		$this->assertSame( $once, Imagint_Product_Filter::normalize( $once ) );
	}

	/* ---------------- is_cacheable() ---------------- */

	public function test_a_price_range_is_never_cached_but_terms_are() {
		$this->assertTrue( Imagint_Product_Filter::is_cacheable( Imagint_Product_Filter::normalize( '{"stock":1,"attrs":{"pa_color":["red","blue"]}}' ) ) );
		$this->assertFalse( Imagint_Product_Filter::is_cacheable( Imagint_Product_Filter::normalize( '{"min":10}' ) ) );
		$this->assertFalse( Imagint_Product_Filter::is_cacheable( Imagint_Product_Filter::normalize( '{"max":10}' ) ) );
	}

	/* ---------------- apply_to_args() ---------------- */

	public function test_a_loop_that_is_not_about_products_is_left_alone() {
		$pf   = Imagint_Product_Filter::normalize( '{"stock":1,"sale":1,"min":5}' );
		$args = array( 'post_type' => array( 'post' ) );
		$this->assertSame( $args, Imagint_Product_Filter::apply_to_args( $args, $pf ) );
		$args = array( 'post_type' => 'any' );
		$this->assertSame( $args, Imagint_Product_Filter::apply_to_args( $args, $pf ) );
	}

	public function test_attributes_are_ored_within_one_and_anded_across() {
		$pf  = Imagint_Product_Filter::normalize( '{"attrs":{"pa_color":["red","blue"],"pa_size":["m"]}}' );
		$out = Imagint_Product_Filter::apply_to_args( array( 'post_type' => array( 'product' ) ), $pf );

		$this->assertSame( 'AND', $out['tax_query']['relation'] );
		$this->assertSame( 'pa_color', $out['tax_query'][0]['taxonomy'] );
		$this->assertSame( array( 'blue', 'red' ), $out['tax_query'][0]['terms'] );
		$this->assertSame( 'IN', $out['tax_query'][0]['operator'] );
		$this->assertSame( 'pa_size', $out['tax_query'][1]['taxonomy'] );
	}

	public function test_in_stock_hides_products_marked_out_of_stock() {
		$pf  = Imagint_Product_Filter::normalize( '{"stock":1}' );
		$out = Imagint_Product_Filter::apply_to_args( array( 'post_type' => array( 'product' ) ), $pf );
		$this->assertSame( 'product_visibility', $out['tax_query'][0]['taxonomy'] );
		$this->assertSame( array( 'outofstock' ), $out['tax_query'][0]['terms'] );
		$this->assertSame( 'NOT IN', $out['tax_query'][0]['operator'] );
	}

	public function test_the_widgets_own_tax_query_is_kept_and_anded() {
		$existing = array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( 'shoes' ) ) );
		$pf       = Imagint_Product_Filter::normalize( '{"stock":1}' );
		$out      = Imagint_Product_Filter::apply_to_args( array( 'post_type' => array( 'product' ), 'tax_query' => $existing ), $pf );

		$this->assertSame( 'AND', $out['tax_query']['relation'] );
		$this->assertSame( $existing, $out['tax_query'][0] );
		$this->assertSame( 'product_visibility', $out['tax_query'][1][0]['taxonomy'] );
	}

	public function test_on_sale_uses_the_sale_ids_and_respects_a_fixed_list() {
		$pf  = Imagint_Product_Filter::normalize( '{"sale":1}' );
		$out = Imagint_Product_Filter::apply_to_args( array( 'post_type' => array( 'product' ) ), $pf );
		$this->assertSame( array( 11, 12, 13 ), $out['post__in'] );

		$out = Imagint_Product_Filter::apply_to_args( array( 'post_type' => array( 'product' ), 'post__in' => array( 12, 99 ) ), $pf );
		$this->assertSame( array( 12 ), $out['post__in'], 'only products that are in the widget list AND on sale' );

		$out = Imagint_Product_Filter::apply_to_args( array( 'post_type' => array( 'product' ), 'post__in' => array( 99 ) ), $pf );
		$this->assertSame( array( 0 ), $out['post__in'], 'nothing left must give no products, not all of them' );

		$GLOBALS['eaa_pf']['sale_ids'] = array();
		$out = Imagint_Product_Filter::apply_to_args( array( 'post_type' => array( 'product' ) ), $pf );
		$this->assertSame( array( 0 ), $out['post__in'] );
	}

	public function test_a_price_range_is_handed_to_the_sql_hook() {
		$pf  = Imagint_Product_Filter::normalize( '{"min":10,"max":99.5}' );
		$out = Imagint_Product_Filter::apply_to_args( array( 'post_type' => array( 'product' ) ), $pf );
		$this->assertSame( array( 10.0, 99.5 ), $out['imagint_pf_price'] );

		$pf  = Imagint_Product_Filter::normalize( '{"stock":1}' );
		$out = Imagint_Product_Filter::apply_to_args( array( 'post_type' => array( 'product' ) ), $pf );
		$this->assertArrayNotHasKey( 'imagint_pf_price', $out );
	}

	/* ---------------- price_clauses() ---------------- */

	private function query_with( $range ) {
		return new class( $range ) extends WP_Query {
			private $range;
			public function __construct( $range ) {
				$this->range = $range;
			}
			public function get( $key ) {
				return 'imagint_pf_price' === $key ? $this->range : null;
			}
		};
	}

	public function test_price_sql_keeps_products_whose_price_range_overlaps() {
		$base = array( 'join' => '', 'where' => ' AND 1=1' );
		$out  = Imagint_Product_Filter::price_clauses( $base, $this->query_with( array( 10.0, 99.5 ) ) );

		$this->assertStringContainsString( 'INNER JOIN wp_wc_product_meta_lookup imagint_pf_lookup ON wp_posts.ID = imagint_pf_lookup.product_id', $out['join'] );
		// NOT ( max < lookup.min  OR  min > lookup.max ): the order of the two numbers matters.
		$this->assertStringContainsString( 'NOT ( 99.5000 < imagint_pf_lookup.min_price OR 10.0000 > imagint_pf_lookup.max_price )', $out['where'] );
		$this->assertStringStartsWith( ' AND 1=1', $out['where'] );
	}

	public function test_an_open_ended_range_uses_zero_and_the_largest_price() {
		$out = Imagint_Product_Filter::price_clauses( array( 'join' => '', 'where' => '' ), $this->query_with( array( 25.0, null ) ) );
		$this->assertStringContainsString( '999999999.0000 < imagint_pf_lookup.min_price OR 25.0000 >', $out['where'] );

		$out = Imagint_Product_Filter::price_clauses( array( 'join' => '', 'where' => '' ), $this->query_with( array( null, 40.0 ) ) );
		$this->assertStringContainsString( 'NOT ( 40.0000 < imagint_pf_lookup.min_price OR 0.0000 >', $out['where'] );
	}

	public function test_other_queries_are_not_touched() {
		$base = array( 'join' => 'J', 'where' => 'W' );
		$this->assertSame( $base, Imagint_Product_Filter::price_clauses( $base, $this->query_with( null ) ) );
		$this->assertSame( $base, Imagint_Product_Filter::price_clauses( $base, new stdClass() ) );
	}

	/* ---------------- price_bounds() ---------------- */

	public function test_the_shop_price_range_is_rounded_out_and_remembered() {
		$GLOBALS['eaa_pf']['bounds_row'] = (object) array( 'lo' => '9.90', 'hi' => '249.10' );
		$this->assertSame( array( 9, 250 ), Imagint_Product_Filter::price_bounds() );
		$this->assertSame( array( 9, 250 ), Imagint_Product_Filter::price_bounds() );
		$this->assertSame( 1, $GLOBALS['eaa_pf']['queries'], 'the second call comes from the transient' );
	}

	public function test_a_shop_without_a_price_range_has_no_slider() {
		$GLOBALS['eaa_pf']['bounds_row'] = (object) array( 'lo' => '20.00', 'hi' => '20.00' );
		$this->assertNull( Imagint_Product_Filter::price_bounds() );
		$this->assertNull( Imagint_Product_Filter::price_bounds(), 'the remembered "nothing" is still nothing' );
		$this->assertSame( 1, $GLOBALS['eaa_pf']['queries'] );

		eaa_pf_reset();
		$GLOBALS['eaa_pf']['bounds_row'] = (object) array( 'lo' => null, 'hi' => null );
		$this->assertNull( Imagint_Product_Filter::price_bounds() );
	}

	/* ---------------- swatches ---------------- */

	private function term( $id, $slug ) {
		return (object) array( 'term_id' => $id, 'slug' => $slug );
	}

	public function test_a_colour_set_on_the_term_wins_over_the_name() {
		update_term_meta( 5, Imagint_Product_Filter::SWATCH_META, '#123456' );
		$this->assertSame( '#123456', Imagint_Product_Filter::swatch_color( $this->term( 5, 'red' ) ) );
	}

	public function test_a_plain_colour_name_works_without_setup_and_other_names_do_not() {
		$this->assertSame( '#dc2626', Imagint_Product_Filter::swatch_color( $this->term( 6, 'red' ) ) );
		$this->assertSame( '', Imagint_Product_Filter::swatch_color( $this->term( 7, 'extra-large' ) ) );
		$this->assertSame( '', Imagint_Product_Filter::swatch_color( null ) );
	}

	public function test_a_broken_stored_colour_is_ignored() {
		update_term_meta( 8, Imagint_Product_Filter::SWATCH_META, 'url(javascript:1)' );
		$this->assertSame( '', Imagint_Product_Filter::swatch_color( $this->term( 8, 'plaid' ) ) );
	}

	public function test_saving_the_term_field_accepts_hex_with_or_without_hash() {
		$_POST['imagint_swatch_color'] = 'C0392B';
		Imagint_Product_Filter::term_field_save( 9 );
		$this->assertSame( '#C0392B', get_term_meta( 9, Imagint_Product_Filter::SWATCH_META, true ) );

		$_POST['imagint_swatch_color'] = '#abc';
		Imagint_Product_Filter::term_field_save( 9 );
		$this->assertSame( '#abc', get_term_meta( 9, Imagint_Product_Filter::SWATCH_META, true ) );
	}

	public function test_saving_junk_or_empty_clears_the_colour() {
		update_term_meta( 10, Imagint_Product_Filter::SWATCH_META, '#111111' );
		$_POST['imagint_swatch_color'] = 'not a colour';
		Imagint_Product_Filter::term_field_save( 10 );
		$this->assertSame( '', get_term_meta( 10, Imagint_Product_Filter::SWATCH_META, true ) );

		update_term_meta( 10, Imagint_Product_Filter::SWATCH_META, '#111111' );
		$_POST['imagint_swatch_color'] = '';
		Imagint_Product_Filter::term_field_save( 10 );
		$this->assertSame( '', get_term_meta( 10, Imagint_Product_Filter::SWATCH_META, true ) );
	}

	public function test_a_user_who_may_not_edit_the_term_cannot_set_a_colour() {
		$GLOBALS['eaa_pf']['cap']      = false;
		$_POST['imagint_swatch_color'] = '#ffffff';
		Imagint_Product_Filter::term_field_save( 11 );
		$this->assertSame( '', get_term_meta( 11, Imagint_Product_Filter::SWATCH_META, true ) );
	}

	/* ---------------- option counts ("Red (12)") ---------------- */

	public function test_facets_keep_only_real_attributes_without_duplicates_in_a_stable_order() {
		$this->assertSame( array( 'pa_color', 'pa_size' ), Imagint_Product_Filter::normalize_facets( '["pa_size","pa_color","pa_size"]' ) );
		$this->assertSame( array( 'pa_color' ), Imagint_Product_Filter::normalize_facets( '["pa_color","pa_made_up","category","<script>"]' ) );
		$this->assertSame( array( 'pa_color' ), Imagint_Product_Filter::normalize_facets( array( 'PA_COLOR' ) ) );
	}

	public function test_junk_facets_give_an_empty_list() {
		$this->assertSame( array(), Imagint_Product_Filter::normalize_facets( '' ) );
		$this->assertSame( array(), Imagint_Product_Filter::normalize_facets( 'not json' ) );
		$this->assertSame( array(), Imagint_Product_Filter::normalize_facets( '{"a":1}' ) );
		$this->assertSame( array(), Imagint_Product_Filter::normalize_facets( '[1,null,["pa_color"]]' ) );
		$this->assertSame( array(), Imagint_Product_Filter::normalize_facets( str_repeat( '[', 1001 ) ) );
	}

	public function test_the_number_of_attributes_asked_about_is_capped() {
		$names = array();
		for ( $i = 1; $i <= 10; $i++ ) {
			$names[] = 'pa_x' . $i;
		}
		$GLOBALS['eaa_pf']['attributes'] = $names;
		foreach ( $names as $name ) {
			$GLOBALS['eaa_pf']['terms'][ $name ] = array( 'a' );
		}
		$this->assertCount( Imagint_Product_Filter::MAX_ATTRS, Imagint_Product_Filter::normalize_facets( wp_json_encode_stub( $names ) ) );
	}

	public function test_term_counts_come_back_as_slug_to_number() {
		$GLOBALS['eaa_pf']['facet_rows'] = array(
			array(
				(object) array( 'slug' => 'red', 'n' => '12' ),
				(object) array( 'slug' => 'blue', 'n' => '3' ),
			),
		);
		$this->assertSame( array( 'red' => 12, 'blue' => 3 ), Imagint_Product_Filter::count_terms( array( 5, 6, 7 ), 'pa_color' ) );

		$sql = $GLOBALS['eaa_pf']['facet_sql'][0];
		$this->assertStringContainsString( "tt.taxonomy = 'pa_color'", $sql );
		$this->assertStringContainsString( 'tr.object_id IN ( 5,6,7 )', $sql );
		$this->assertStringContainsString( 'COUNT( DISTINCT tr.object_id )', $sql );
	}

	public function test_a_long_list_is_counted_in_chunks_and_added_up() {
		$ids = range( 1, 2500 );
		$GLOBALS['eaa_pf']['facet_rows'] = array(
			array( (object) array( 'slug' => 'red', 'n' => '400' ) ),
			array( (object) array( 'slug' => 'red', 'n' => '300' ), (object) array( 'slug' => 'green', 'n' => '5' ) ),
			array( (object) array( 'slug' => 'red', 'n' => '1' ) ),
		);
		$this->assertSame( array( 'red' => 701, 'green' => 5 ), Imagint_Product_Filter::count_terms( $ids, 'pa_color' ) );
		$this->assertCount( 3, $GLOBALS['eaa_pf']['facet_sql'], '2500 products = 1000 + 1000 + 500' );
	}

	public function test_counting_nothing_or_an_unknown_taxonomy_runs_no_query() {
		$this->assertSame( array(), Imagint_Product_Filter::count_terms( array(), 'pa_color' ) );
		$this->assertSame( array(), Imagint_Product_Filter::count_terms( array( 0, '', 'x' ), 'pa_color' ) );
		$this->assertSame( array(), Imagint_Product_Filter::count_terms( array( 1, 2 ), 'pa_nope' ) );
		$this->assertSame( array(), $GLOBALS['eaa_pf']['facet_sql'] );
	}

	public function test_ids_are_made_into_whole_numbers_and_repeats_are_dropped() {
		$GLOBALS['eaa_pf']['facet_rows'] = array( array() );
		Imagint_Product_Filter::count_terms( array( '4', 4, '9; DROP TABLE x', -3 ), 'pa_color' );
		$sql = $GLOBALS['eaa_pf']['facet_sql'][0];
		$this->assertStringContainsString( 'IN ( 4,9,3 )', $sql );
		$this->assertStringNotContainsString( 'DROP', $sql );
	}
}
