<?php
use PHPUnit\Framework\TestCase;

/**
 * Form widget, server side: conditional logic (which fields are shown, which are hidden) and the
 * cleaning of the editor rows that feeds it.
 *
 * The server repeats what the browser does (form.js). If the two ever disagree, a visitor can fill in a
 * field the server then ignores, or be refused for a field they never saw. These tests pin the server's
 * rules down so a change to either side shows up as a failing test.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class FormLogicTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/shop-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-form-handler.php';
		eaa_stub_reset();
		eaa_s_reset();
	}

	/* ---------------- helpers ---------------- */

	/** A field the way normalize_fields() returns it, with optional logic. */
	private static function field( $name, $logic = null ) {
		return array(
			'name'  => $name,
			'logic' => $logic,
		);
	}

	private static function logic( $action, $match, array $rules ) {
		return array(
			'action' => $action,
			'match'  => $match,
			'rules'  => $rules,
		);
	}

	private static function rule( $field, $op, $value = '' ) {
		return array(
			'field' => $field,
			'op'    => $op,
			'value' => $value,
		);
	}

	/** An editor row (what Elementor's repeater sends). */
	private static function row( $id, array $over = array() ) {
		return array_merge(
			array(
				'_id'        => $id,
				'field_type' => 'text',
				'label'      => 'Field ' . $id,
				'field_key'  => 'key_' . $id,
			),
			$over
		);
	}

	/* ================================================================
	 * One rule: condition_test()
	 * ============================================================== */

	public function condition_cases() {
		return array(
			// is equal to / is not equal to: not case sensitive, spaces around the typed value are ignored.
			'eq same'                       => array( 'eq', array( 'yes' ), 'yes', true ),
			'eq other case'                 => array( 'eq', array( 'Yes' ), 'YES', true ),
			'eq typed value has spaces'     => array( 'eq', array( 'yes' ), '  yes ', true ),
			'eq different'                  => array( 'eq', array( 'no' ), 'yes', false ),
			'eq no value'                   => array( 'eq', array(), 'yes', false ),
			'eq checkbox, one of them'      => array( 'eq', array( 'a', 'b', 'c' ), 'b', true ),
			'eq checkbox, none of them'     => array( 'eq', array( 'a', 'b' ), 'c', false ),
			'eq is exact, not "contains"'   => array( 'eq', array( 'yes please' ), 'yes', false ),
			'neq different'                 => array( 'neq', array( 'no' ), 'yes', true ),
			'neq same'                      => array( 'neq', array( 'yes' ), 'yes', false ),
			'neq no value'                  => array( 'neq', array(), 'yes', true ),
			'neq checkbox holding it'       => array( 'neq', array( 'a', 'yes' ), 'yes', false ),

			// contains / does not contain.
			'contains'                      => array( 'contains', array( 'Hello World' ), 'world', true ),
			'contains no'                   => array( 'contains', array( 'Hello' ), 'world', false ),
			'contains in one of several'    => array( 'contains', array( 'red', 'dark blue' ), 'blue', true ),
			'contains empty text never hits' => array( 'contains', array( 'anything' ), '', false ),
			'ncontains hit'                 => array( 'ncontains', array( 'Hello World' ), 'world', false ),
			'ncontains miss'                => array( 'ncontains', array( 'Hello' ), 'world', true ),
			'ncontains no value'            => array( 'ncontains', array(), 'world', true ),
			'ncontains empty text'          => array( 'ncontains', array( 'x' ), '', true ),

			// is empty / is not empty.
			'empty'                         => array( 'empty', array(), '', true ),
			'empty but has value'           => array( 'empty', array( 'x' ), '', false ),
			'nempty'                        => array( 'nempty', array( 'x' ), '', true ),
			'nempty but empty'              => array( 'nempty', array(), '', false ),

			// greater / less than: numbers are compared as numbers, never as text.
			'gt as numbers not text'        => array( 'gt', array( '10' ), '9', true ),
			'lt as numbers not text'        => array( 'lt', array( '9' ), '10', true ),
			'gt equal is not greater'       => array( 'gt', array( '5' ), '5', false ),
			'lt equal is not less'          => array( 'lt', array( '5' ), '5', false ),
			'gt decimals'                   => array( 'gt', array( '2.5' ), '2.49', true ),
			'gt negative'                   => array( 'gt', array( '-1' ), '-2', true ),
			'gt typed value not a number'   => array( 'gt', array( '10' ), 'abc', false ),
			'gt field value not a number'   => array( 'gt', array( 'abc' ), '1', false ),
			'gt no value'                   => array( 'gt', array(), '1', false ),
			'gt any of several'             => array( 'gt', array( '1', '50' ), '10', true ),
			'lt any of several'             => array( 'lt', array( '50', '1' ), '10', true ),

			// Something that is not an operator never shows anything.
			'unknown operator'              => array( 'banana', array( 'x' ), 'x', false ),
		);
	}

	/**
	 * @dataProvider condition_cases
	 */
	public function test_one_rule( $op, array $vals, $target, $expected ) {
		$this->assertSame( $expected, Imagint_Form_Handler::condition_test( $op, $vals, $target ) );
	}

	public function test_text_comparison_works_for_non_english_letters() {
		if ( ! function_exists( 'mb_strtolower' ) ) {
			$this->markTestSkipped( 'mbstring is not installed.' );
		}
		$this->assertTrue( Imagint_Form_Handler::condition_test( 'eq', array( 'ÉCOLE' ), 'école' ) );
		$this->assertTrue( Imagint_Form_Handler::condition_test( 'contains', array( '马来西亚 Johor' ), 'JOHOR' ) );
	}

	public function test_the_operators_are_the_ones_the_browser_script_knows() {
		// form.js has the same eight; adding one here without teaching the script (or the other way round) must be a decision.
		$this->assertSame(
			array( 'eq', 'neq', 'contains', 'ncontains', 'gt', 'lt', 'empty', 'nempty' ),
			array_keys( Imagint_Form_Handler::condition_operators() )
		);
	}

	/* ================================================================
	 * Several rules and several fields: field_visibility()
	 * ============================================================== */

	public function test_without_any_logic_every_field_is_visible() {
		$vis = Imagint_Form_Handler::field_visibility( array( self::field( 'f_a' ), self::field( 'f_b' ) ), array() );
		$this->assertSame( array( 'f_a' => true, 'f_b' => true ), $vis );
	}

	public function test_show_when_another_field_matches() {
		$fields = array(
			self::field( 'f_a' ),
			self::field( 'f_b', self::logic( 'show', 'all', array( self::rule( 'f_a', 'eq', 'yes' ) ) ) ),
		);
		$this->assertTrue( Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( 'yes' ) ) )['f_b'] );
		$this->assertFalse( Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( 'no' ) ) )['f_b'] );
		$this->assertFalse( Imagint_Form_Handler::field_visibility( $fields, array() )['f_b'], 'the other field was never sent' );
	}

	public function test_hide_when_another_field_matches() {
		$fields = array(
			self::field( 'f_a' ),
			self::field( 'f_b', self::logic( 'hide', 'all', array( self::rule( 'f_a', 'eq', 'yes' ) ) ) ),
		);
		$this->assertFalse( Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( 'yes' ) ) )['f_b'] );
		$this->assertTrue( Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( 'no' ) ) )['f_b'] );
		$this->assertTrue( Imagint_Form_Handler::field_visibility( $fields, array() )['f_b'], 'nothing sent, so the hide rule does not match' );
	}

	public function test_all_versus_any() {
		$rules = array( self::rule( 'f_a', 'eq', 'x' ), self::rule( 'f_b', 'eq', 'y' ) );
		$all   = array( self::field( 'f_a' ), self::field( 'f_b' ), self::field( 'f_c', self::logic( 'show', 'all', $rules ) ) );
		$any   = array( self::field( 'f_a' ), self::field( 'f_b' ), self::field( 'f_c', self::logic( 'show', 'any', $rules ) ) );

		$both = array( 'f_a' => array( 'x' ), 'f_b' => array( 'y' ) );
		$one  = array( 'f_a' => array( 'x' ), 'f_b' => array( 'nope' ) );
		$none = array( 'f_a' => array( 'no' ), 'f_b' => array( 'nope' ) );

		$this->assertTrue( Imagint_Form_Handler::field_visibility( $all, $both )['f_c'] );
		$this->assertFalse( Imagint_Form_Handler::field_visibility( $all, $one )['f_c'], 'all: one of two is not enough' );
		$this->assertTrue( Imagint_Form_Handler::field_visibility( $any, $one )['f_c'], 'any: one of two is enough' );
		$this->assertFalse( Imagint_Form_Handler::field_visibility( $any, $none )['f_c'] );
	}

	public function test_a_hidden_field_counts_as_empty_for_the_fields_that_depend_on_it() {
		// A (always there) -> B (only when A = x) -> C (only when B = z).
		$fields = array(
			self::field( 'f_a' ),
			self::field( 'f_b', self::logic( 'show', 'all', array( self::rule( 'f_a', 'eq', 'x' ) ) ) ),
			self::field( 'f_c', self::logic( 'show', 'all', array( self::rule( 'f_b', 'eq', 'z' ) ) ) ),
		);

		// The visitor typed z in B, then changed A so B is hidden: the old z must not keep C open.
		$vis = Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( 'y' ), 'f_b' => array( 'z' ) ) );
		$this->assertFalse( $vis['f_b'] );
		$this->assertFalse( $vis['f_c'], 'B is hidden, so its leftover value is ignored' );

		$vis = Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( 'x' ), 'f_b' => array( 'z' ) ) );
		$this->assertTrue( $vis['f_b'] );
		$this->assertTrue( $vis['f_c'] );
	}

	public function test_a_rule_that_wants_an_empty_field_is_satisfied_by_a_hidden_one() {
		$fields = array(
			self::field( 'f_a' ),
			self::field( 'f_b', self::logic( 'show', 'all', array( self::rule( 'f_a', 'eq', 'x' ) ) ) ),
			self::field( 'f_c', self::logic( 'show', 'all', array( self::rule( 'f_b', 'empty' ) ) ) ),
		);
		$vis = Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( 'y' ), 'f_b' => array( 'left over' ) ) );
		$this->assertFalse( $vis['f_b'] );
		$this->assertTrue( $vis['f_c'] );
	}

	public function test_the_order_of_the_fields_does_not_change_the_result() {
		$a = self::field( 'f_a' );
		$b = self::field( 'f_b', self::logic( 'show', 'all', array( self::rule( 'f_a', 'eq', 'x' ) ) ) );
		$c = self::field( 'f_c', self::logic( 'show', 'all', array( self::rule( 'f_b', 'nempty' ) ) ) );
		$d = self::field( 'f_d', self::logic( 'show', 'all', array( self::rule( 'f_c', 'nempty' ) ) ) );

		$values = array( 'f_a' => array( 'x' ), 'f_b' => array( '1' ), 'f_c' => array( '2' ), 'f_d' => array( '3' ) );
		$normal = Imagint_Form_Handler::field_visibility( array( $a, $b, $c, $d ), $values );
		$flip   = Imagint_Form_Handler::field_visibility( array( $d, $c, $b, $a ), $values );

		$this->assertSame( array( 'f_a' => true, 'f_b' => true, 'f_c' => true, 'f_d' => true ), $normal );
		$this->assertEquals( $normal, $flip, 'a field listed before the one it depends on still ends up right' );
	}

	public function test_a_field_listed_before_the_one_it_depends_on_still_gets_the_final_answer() {
		// C (listed first) shows when B is empty. B shows only when A = x. A = y hides B, and a hidden B counts as empty,
		// so C must show. A single pass in list order would still see B as shown with its old text and wrongly hide C.
		$c = self::field( 'f_c', self::logic( 'show', 'all', array( self::rule( 'f_b', 'empty' ) ) ) );
		$b = self::field( 'f_b', self::logic( 'show', 'all', array( self::rule( 'f_a', 'eq', 'x' ) ) ) );
		$a = self::field( 'f_a' );

		$vis = Imagint_Form_Handler::field_visibility( array( $c, $b, $a ), array( 'f_a' => array( 'y' ), 'f_b' => array( 'left over' ) ) );
		$this->assertSame( array( 'f_c' => true, 'f_b' => false, 'f_a' => true ), $vis );
	}

	public function test_fields_that_depend_on_each_other_settle_instead_of_looping_forever() {
		$fields = array(
			self::field( 'f_a', self::logic( 'show', 'all', array( self::rule( 'f_b', 'nempty' ) ) ) ),
			self::field( 'f_b', self::logic( 'show', 'all', array( self::rule( 'f_a', 'nempty' ) ) ) ),
		);

		// Nothing typed: both stay shut (each waits for the other), and the answer comes back.
		$this->assertSame( array( 'f_a' => false, 'f_b' => false ), Imagint_Form_Handler::field_visibility( $fields, array() ) );

		// Both filled in: both stay open. Either way it ends.
		$vis = Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( '1' ), 'f_b' => array( '1' ) ) );
		$this->assertSame( array( 'f_a' => true, 'f_b' => true ), $vis );
	}

	public function test_checkbox_values_are_all_considered() {
		$fields = array(
			self::field( 'f_a' ),
			self::field( 'f_b', self::logic( 'show', 'all', array( self::rule( 'f_a', 'contains', 'beta' ) ) ) ),
		);
		$this->assertTrue( Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( 'alpha', 'beta-plan' ) ) )['f_b'] );
		$this->assertFalse( Imagint_Form_Handler::field_visibility( $fields, array( 'f_a' => array( 'alpha' ) ) )['f_b'] );
	}

	/* ================================================================
	 * What the editor saves becomes rules: normalize_fields()
	 * ============================================================== */

	public function test_a_rule_is_pointed_at_the_other_field_by_its_field_key() {
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1', array( 'field_key' => 'country' ) ),
				self::row(
					'b2',
					array(
						'cond_enable'  => 'yes',
						'cond_field_1' => 'country',
						'cond_op_1'    => 'neq',
						'cond_value_1' => '  Malaysia ',
					)
				),
			)
		);
		$this->assertNull( $fields[0]['logic'] );
		$this->assertSame(
			array(
				'action' => 'show',
				'match'  => 'all',
				'rules'  => array( array( 'field' => 'f_a1', 'op' => 'neq', 'value' => 'Malaysia' ) ),
			),
			$fields[1]['logic']
		);
	}

	public function test_action_and_match_are_read_and_default_to_show_and_all() {
		$base   = array(
			'cond_enable'  => 'yes',
			'cond_field_1' => 'key_a1',
			'cond_op_1'    => 'eq',
			'cond_value_1' => 'x',
		);
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1' ),
				self::row( 'b2', array_merge( $base, array( 'cond_action' => 'hide', 'cond_match' => 'any' ) ) ),
				self::row( 'c3', array_merge( $base, array( 'cond_action' => 'weird', 'cond_match' => 'weird' ) ) ),
			)
		);
		$this->assertSame( 'hide', $fields[1]['logic']['action'] );
		$this->assertSame( 'any', $fields[1]['logic']['match'] );
		$this->assertSame( 'show', $fields[2]['logic']['action'] );
		$this->assertSame( 'all', $fields[2]['logic']['match'] );
	}

	public function test_a_rule_that_names_the_field_itself_or_a_missing_field_is_dropped() {
		$cond = function ( $key ) {
			return array(
				'cond_enable'  => 'yes',
				'cond_field_1' => $key,
				'cond_op_1'    => 'eq',
				'cond_value_1' => 'x',
			);
		};
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1' ),
				self::row( 'b2', $cond( 'key_b2' ) ),     // Itself.
				self::row( 'c3', $cond( 'no_such_key' ) ), // A field that does not exist.
			)
		);
		$this->assertNull( $fields[1]['logic'], 'a field cannot depend on itself' );
		$this->assertNull( $fields[2]['logic'], 'a rule for a missing field would hide the field forever, so it is dropped' );
	}

	public function test_valid_rules_survive_when_a_bad_one_is_dropped() {
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1' ),
				self::row(
					'b2',
					array(
						'cond_enable'  => 'yes',
						'cond_field_1' => 'ghost',
						'cond_op_1'    => 'eq',
						'cond_value_1' => '1',
						'cond_field_2' => 'key_a1',
						'cond_op_2'    => 'nempty',
					)
				),
			)
		);
		$this->assertCount( 1, $fields[1]['logic']['rules'] );
		$this->assertSame( 'f_a1', $fields[1]['logic']['rules'][0]['field'] );
	}

	public function test_an_unknown_operator_falls_back_to_equals() {
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1' ),
				self::row( 'b2', array( 'cond_enable' => 'yes', 'cond_field_1' => 'key_a1', 'cond_op_1' => 'drop table', 'cond_value_1' => 'x' ) ),
			)
		);
		$this->assertSame( 'eq', $fields[1]['logic']['rules'][0]['op'] );
	}

	public function test_a_field_key_with_dashes_matches_its_underscore_form() {
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1', array( 'field_key' => 'my-field' ) ),
				self::row( 'b2', array( 'cond_enable' => 'yes', 'cond_field_1' => 'my-field', 'cond_op_1' => 'nempty' ) ),
			)
		);
		$this->assertSame( 'my_field', $fields[0]['key'] );
		$this->assertSame( 'f_a1', $fields[1]['logic']['rules'][0]['field'] );
	}

	public function test_at_most_five_rules_and_an_empty_one_ends_the_list() {
		$many = array( 'cond_enable' => 'yes' );
		for ( $n = 1; $n <= 7; $n++ ) {
			$many[ 'cond_field_' . $n ] = 'key_a1';
			$many[ 'cond_op_' . $n ]    = 'nempty';
		}
		$fields = Imagint_Form_Handler::normalize_fields( array( self::row( 'a1' ), self::row( 'b2', $many ) ) );
		$this->assertCount( Imagint_Form_Handler::MAX_RULES, $fields[1]['logic']['rules'] );

		$gap = array(
			'cond_enable'  => 'yes',
			'cond_field_1' => 'key_a1',
			'cond_op_1'    => 'nempty',
			'cond_field_2' => '',
			'cond_field_3' => 'key_a1',
			'cond_op_3'    => 'nempty',
		);
		$fields = Imagint_Form_Handler::normalize_fields( array( self::row( 'a1' ), self::row( 'b2', $gap ) ) );
		$this->assertCount( 1, $fields[1]['logic']['rules'], 'rules after an empty one are not read (the editor fills them in order)' );
	}

	public function test_logic_needs_the_switch_and_never_applies_to_hidden_fields() {
		$rule   = array( 'cond_field_1' => 'key_a1', 'cond_op_1' => 'nempty' );
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1' ),
				self::row( 'b2', $rule ),                                                                        // Switch not on.
				self::row( 'c3', array_merge( $rule, array( 'cond_enable' => 'no' ) ) ),                          // Switch off.
				self::row( 'd4', array_merge( $rule, array( 'cond_enable' => 'yes', 'field_type' => 'hidden' ) ) ), // A hidden field has nothing to show.
			)
		);
		$this->assertNull( $fields[1]['logic'] );
		$this->assertNull( $fields[2]['logic'] );
		$this->assertNull( $fields[3]['logic'] );
	}

	public function test_the_rules_the_editor_saves_give_the_visibility_the_visitor_sees() {
		// A "Business" account asks for a company name; a "Personal" one asks nothing more.
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1', array( 'field_key' => 'account', 'field_type' => 'select', 'options' => "Personal\nBusiness" ) ),
				self::row( 'b2', array( 'field_key' => 'company', 'cond_enable' => 'yes', 'cond_field_1' => 'account', 'cond_op_1' => 'eq', 'cond_value_1' => 'business' ) ),
			)
		);
		$this->assertTrue( Imagint_Form_Handler::field_visibility( $fields, array( 'f_a1' => array( 'Business' ) ) )['f_b2'] );
		$this->assertFalse( Imagint_Form_Handler::field_visibility( $fields, array( 'f_a1' => array( 'Personal' ) ) )['f_b2'] );
	}

	/* ================================================================
	 * Cleaning the rows
	 * ============================================================== */

	public function test_field_keys_are_made_unique_and_made_up_when_missing() {
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1', array( 'field_key' => '', 'label' => 'Full Name' ) ),
				self::row( 'b2', array( 'field_key' => '', 'label' => 'Full Name' ) ),
				self::row( 'c3', array( 'field_key' => '', 'label' => '' ) ),
			)
		);
		$this->assertSame( 'full_name', $fields[0]['key'] );
		$this->assertSame( 'full_name_2', $fields[1]['key'] );
		$this->assertSame( 'field_3', $fields[2]['key'] );
	}

	public function test_rows_without_an_id_and_step_breaks_hold_no_field() {
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1' ),
				array( 'field_type' => 'text', 'label' => 'No id' ),
				self::row( 's1', array( 'field_type' => 'step' ) ),
				self::row( 'b2' ),
			)
		);
		$this->assertSame( array( 'f_a1', 'f_b2' ), array_column( $fields, 'name' ) );
	}

	public function test_unknown_type_and_width_fall_back_and_required_is_read() {
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1', array( 'field_type' => 'not-a-type', 'field_width' => '77', 'required' => 'yes' ) ),
				self::row( 'b2', array( 'field_width' => '50' ) ),
			)
		);
		$this->assertSame( 'text', $fields[0]['type'] );
		$this->assertSame( '100', $fields[0]['width'] );
		$this->assertTrue( $fields[0]['required'] );
		$this->assertSame( '50', $fields[1]['width'] );
		$this->assertFalse( $fields[1]['required'] );
	}

	public function test_a_range_slider_always_has_sane_bounds_and_a_start_inside_them() {
		$fields = Imagint_Form_Handler::normalize_fields(
			array(
				self::row( 'a1', array( 'field_type' => 'range', 'num_min' => '10', 'num_max' => '5' ) ),
				self::row( 'b2', array( 'field_type' => 'range', 'num_min' => '0', 'num_max' => '10', 'default_value' => '99', 'range_step' => '0' ) ),
				self::row( 'c3', array( 'field_type' => 'range' ) ),
			)
		);
		$this->assertSame( '10', $fields[0]['min'] );
		$this->assertSame( '110', $fields[0]['max'], 'a maximum below the minimum is pushed up by 100' );
		$this->assertSame( '60', $fields[0]['default'], 'starts in the middle' );
		$this->assertSame( '10', $fields[1]['default'], 'a start above the maximum is pulled back' );
		$this->assertSame( '1', $fields[1]['step'], 'a step of 0 becomes 1' );
		$this->assertSame( array( '0', '100', '50' ), array( $fields[2]['min'], $fields[2]['max'], $fields[2]['default'] ) );
	}

	public function test_option_lines_split_into_label_and_value() {
		$this->assertSame(
			array( array( 'Red', 'Red' ), array( 'Blue', 'b' ), array( 'Green', 'g|x' ) ),
			Imagint_Form_Handler::parse_options( "Red\r\n\n  Blue | b \n<b>Green</b>|g|x" )
		);
		$this->assertSame( array(), Imagint_Form_Handler::parse_options( " \n\n" ) );
	}

	public function test_times_and_numbers_are_tidied() {
		$this->assertSame( '09:05', Imagint_Form_Handler::clean_time( '9:5' ) );
		$this->assertSame( '09:05', Imagint_Form_Handler::clean_time( ' 09:05:30 ' ) );
		$this->assertSame( '', Imagint_Form_Handler::clean_time( '24:00' ) );
		$this->assertSame( '', Imagint_Form_Handler::clean_time( 'late' ) );

		$this->assertSame( '12.5', Imagint_Form_Handler::trim_number( 12.50 ) );
		$this->assertSame( '3', Imagint_Form_Handler::trim_number( 3.0 ) );
		$this->assertSame( '0', Imagint_Form_Handler::trim_number( 0 ) );
		$this->assertSame( '-2.25', Imagint_Form_Handler::trim_number( '-2.25' ) );
	}

	/* ================================================================
	 * Multi-step forms: step_layout()
	 * ============================================================== */

	public function test_fields_belong_to_the_step_break_above_them() {
		$layout = Imagint_Form_Handler::step_layout(
			array(
				self::row( 'a1' ),
				self::row( 's1', array( 'field_type' => 'step', 'step_title' => 'Your details' ) ),
				self::row( 'b2' ),
				self::row( 'c3' ),
				self::row( 's2', array( 'field_type' => 'step', 'step_title' => 'Payment' ) ),
				self::row( 'd4' ),
			)
		);
		$this->assertSame( array( 'a1' => 0, 'b2' => 1, 'c3' => 1, 'd4' => 2 ), $layout['of'] );
		$this->assertSame( array( '', 'Your details', 'Payment' ), array_column( $layout['steps'], 'title' ) );
	}

	public function test_empty_steps_are_dropped_and_the_rest_renumbered() {
		$layout = Imagint_Form_Handler::step_layout(
			array(
				self::row( 's1', array( 'field_type' => 'step', 'step_title' => 'One' ) ),
				self::row( 's2', array( 'field_type' => 'step', 'step_title' => 'Two' ) ),   // Two breaks in a row: this one names the step.
				self::row( 'a1' ),
				self::row( 'h1', array( 'field_type' => 'hidden' ) ),                        // A hidden field fills no step.
				self::row( 's3', array( 'field_type' => 'step', 'step_title' => 'Empty' ) ), // Nothing after it.
			)
		);
		$this->assertSame( array( 'a1' => 0 ), $layout['of'] );
		$this->assertCount( 1, $layout['steps'] );
		$this->assertSame( 'Two', $layout['steps'][0]['title'] );
	}
}
