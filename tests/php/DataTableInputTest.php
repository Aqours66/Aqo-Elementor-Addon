<?php
use PHPUnit\Framework\TestCase;

/**
 * Data Table input helpers: delimiter auto-detect (paste from Excel / Google Sheets)
 * and the row-by-row Table builder.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class DataTableInputTest extends TestCase {

	protected function setUp(): void {
		if ( ! class_exists( 'Imagint_Base_Widget' ) ) {
			eval( 'class Imagint_Base_Widget {}' ); // phpcs:ignore Squiz.PHP.Eval
		}
		require_once dirname( __DIR__, 2 ) . '/widgets/data-table-widget.php';
	}

	public function test_a_tab_means_it_was_pasted_from_a_spreadsheet() {
		$this->assertSame( 'tab', Elementor_Data_Table_Widget::detect_delimiter( "Plan\tPrice\nPro\t49,90" ) );
	}

	public function test_semicolons_pipes_and_commas_are_detected() {
		$this->assertSame( ';', Elementor_Data_Table_Widget::detect_delimiter( "Plan;Price\nPro;49,90" ) );
		$this->assertSame( '|', Elementor_Data_Table_Widget::detect_delimiter( "Plan|Price\nPro|49" ) );
		$this->assertSame( ',', Elementor_Data_Table_Widget::detect_delimiter( "Plan,Price\nPro,49" ) );
	}

	public function test_commas_inside_quotes_do_not_count() {
		$this->assertSame( ';', Elementor_Data_Table_Widget::detect_delimiter( "\"Pro, plus\";49\n\"Max, plus\";99" ) );
	}

	public function test_plain_text_falls_back_to_comma() {
		$this->assertSame( ',', Elementor_Data_Table_Widget::detect_delimiter( 'Just one cell' ) );
		$this->assertSame( ',', Elementor_Data_Table_Widget::detect_delimiter( '' ) );
	}

	public function test_auto_detect_parses_a_spreadsheet_paste_into_cells() {
		$rows = Elementor_Data_Table_Widget::parse_csv( "Plan\tPrice (RM)\nPro\t49,90", 'auto' );
		$this->assertSame( array( array( 'Plan', 'Price (RM)' ), array( 'Pro', '49,90' ) ), $rows );
	}

	public function test_builder_rows_split_on_lines_and_are_padded_to_the_same_width() {
		$rows = Elementor_Data_Table_Widget::rows_from_builder(
			array(
				array( 'row_cells' => "Plan\nStorage\nPrice" ),
				array( 'row_cells' => "Starter\r\n10 GB" ),
			)
		);
		$this->assertSame(
			array(
				array( 'Plan', 'Storage', 'Price' ),
				array( 'Starter', '10 GB', '' ),
			),
			$rows
		);
	}

	public function test_builder_keeps_blank_middle_lines_as_empty_cells_and_skips_empty_rows() {
		$rows = Elementor_Data_Table_Widget::rows_from_builder(
			array(
				array( 'row_cells' => "A\n\nC\n\n" ),
				array( 'row_cells' => "  \n " ),
				array(),
			)
		);
		$this->assertSame( array( array( 'A', '', 'C' ) ), $rows );
	}

	public function test_builder_caps_the_number_of_columns() {
		$cells = implode( "\n", range( 1, Elementor_Data_Table_Widget::MAX_COLS + 10 ) );
		$rows  = Elementor_Data_Table_Widget::rows_from_builder( array( array( 'row_cells' => $cells ) ) );
		$this->assertCount( Elementor_Data_Table_Widget::MAX_COLS, $rows[0] );
	}
}
