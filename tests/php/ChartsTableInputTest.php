<?php
use PHPUnit\Framework\TestCase;

/**
 * Charts widget: a pasted table (or Google Sheet) becomes labels and series.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ChartsTableInputTest extends TestCase {

	protected function setUp(): void {
		if ( ! class_exists( 'Imagint_Base_Widget' ) ) {
			eval( 'class Imagint_Base_Widget {}' ); // phpcs:ignore Squiz.PHP.Eval
		}
		require_once dirname( __DIR__, 2 ) . '/widgets/charts-widget.php';
	}

	private function table( $text, $flip = false ) {
		return Elementor_Charts_Widget::parse_table( Elementor_Data_Table_Widget::parse_csv( $text, 'auto' ), $flip );
	}

	public function test_first_row_names_the_series_and_first_column_the_labels() {
		$t = $this->table( "Month,This year,Last year\nJan,12,8\nFeb,19,13" );
		$this->assertSame( array( 'Jan', 'Feb' ), $t['labels'] );
		$this->assertSame( 'This year', $t['series'][0]['label'] );
		$this->assertSame( array( 12.0, 19.0 ), $t['series'][0]['data'] );
		$this->assertSame( array( 8.0, 13.0 ), $t['series'][1]['data'] );
	}

	public function test_a_spreadsheet_paste_with_tabs_works() {
		$t = $this->table( "Month\tSales\nJan\t12\nFeb\t19" );
		$this->assertSame( array( 'Jan', 'Feb' ), $t['labels'] );
		$this->assertSame( array( 12.0, 19.0 ), $t['series'][0]['data'] );
	}

	public function test_money_percent_and_thousands_are_understood() {
		$this->assertSame( 1200.0, Elementor_Charts_Widget::parse_number( 'RM 1,200' ) );
		$this->assertSame( 45.0, Elementor_Charts_Widget::parse_number( '45%' ) );
		$this->assertSame( 49.9, Elementor_Charts_Widget::parse_number( '49,90' ) );
		$this->assertSame( -3.5, Elementor_Charts_Widget::parse_number( '-3.5' ) );
		$this->assertSame( 1234567.5, Elementor_Charts_Widget::parse_number( '$1,234,567.50' ) );
	}

	public function test_empty_and_text_cells_leave_a_gap() {
		$this->assertNull( Elementor_Charts_Widget::parse_number( '' ) );
		$this->assertNull( Elementor_Charts_Widget::parse_number( 'n/a' ) );
		$t = $this->table( "Month,Sales\nJan,12\nFeb,\nMar,9" );
		$this->assertSame( array( 12.0, null, 9.0 ), $t['series'][0]['data'] );
	}

	public function test_series_in_rows_can_be_turned_on_their_side() {
		$t = $this->table( "Year,Jan,Feb,Mar\nThis year,12,19,14\nLast year,8,13,11", true );
		$this->assertSame( array( 'Jan', 'Feb', 'Mar' ), $t['labels'] );
		$this->assertSame( 'This year', $t['series'][0]['label'] );
		$this->assertSame( array( 8.0, 13.0, 11.0 ), $t['series'][1]['data'] );
	}

	public function test_a_table_without_a_header_row_gets_numbered_series() {
		$t = $this->table( "Jan,12,8\nFeb,19,13" );
		$this->assertSame( array( 'Jan', 'Feb' ), $t['labels'] );
		$this->assertSame( 'Series 1', $t['series'][0]['label'] );
		$this->assertSame( array( 8.0, 13.0 ), $t['series'][1]['data'] );
	}

	public function test_blank_rows_and_a_single_column_give_nothing_to_draw() {
		$this->assertSame( array(), $this->table( '' )['labels'] );
		$this->assertSame( array(), $this->table( "Jan\nFeb" )['series'] );
		$t = $this->table( "Month,Sales\nJan,12\n,\nFeb,19" );
		$this->assertSame( array( 'Jan', 'Feb' ), $t['labels'] );
	}

	public function test_a_quoted_label_with_a_comma_stays_whole() {
		$t = $this->table( "Item,Sales\n\"Tea, green\",12\nCoffee,19" );
		$this->assertSame( array( 'Tea, green', 'Coffee' ), $t['labels'] );
	}
}
