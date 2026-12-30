<?php
use PHPUnit\Framework\TestCase;

/**
 * Size charts: reading the typed table and choosing the chart of a product.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class SizeChartTest extends TestCase {

	protected function setUp(): void {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', __DIR__ . '/' );
		}
		require_once dirname( __DIR__, 2 ) . '/includes/class-size-chart.php';
	}

	public function test_table_accepts_pipes_commas_and_excel_tabs() {
		$expected = array( array( 'Size', 'Chest' ), array( 'S', '96' ) );
		$this->assertSame( $expected, Imagint_Size_Chart::parse_table( "Size | Chest\n\nS | 96" ) );
		$this->assertSame( $expected, Imagint_Size_Chart::parse_table( "Size,Chest\r\nS,96" ) );
		$this->assertSame( $expected, Imagint_Size_Chart::parse_table( "Size\tChest\nS\t96" ) );
		$this->assertSame( array(), Imagint_Size_Chart::parse_table( "  \n " ) );
	}

	public function test_a_product_chart_wins_over_a_category_chart() {
		$charts = array(
			array( 'id' => 1, 'products' => array(), 'cats' => array( 5 ) ),
			array( 'id' => 2, 'products' => array( 40 ), 'cats' => array() ),
		);
		$this->assertSame( 2, Imagint_Size_Chart::pick( $charts, 40, array( 5 ) ) );
		$this->assertSame( 1, Imagint_Size_Chart::pick( $charts, 41, array( 5 ) ) );
		$this->assertSame( 0, Imagint_Size_Chart::pick( $charts, 41, array( 6 ) ) );
	}
}
