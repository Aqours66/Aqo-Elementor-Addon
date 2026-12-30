<?php
use PHPUnit\Framework\TestCase;

if ( ! defined( 'ELEMENTOR_ADDON_PATH' ) ) {
	define( 'ELEMENTOR_ADDON_PATH', dirname( __DIR__, 2 ) . '/' );
}

require_once ELEMENTOR_ADDON_PATH . 'includes/class-assets-loader.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/class-performance-report.php';

/**
 * System Status > Performance.
 *
 * Performance_Report::build() takes Elementor and the file system as callables, so the
 * rules (what counts, what is "later", how rows are ordered) run here without either.
 */
class PerformanceReportTest extends TestCase {

	protected function setUp(): void {
		eaa_stub_reset();
	}

	/** A small registry shaped like Assets_Loader::registry(). */
	private function registry() {
		return array(
			'scripts'   => array(
				'gsap'           => array( 'src' => 'assets/vendor/gsap.js', 'deps' => array() ),
				'scrolltrigger'  => array( 'src' => 'assets/vendor/st.js', 'deps' => array( 'gsap', 'jquery' ) ),
				'scroll-js'      => array( 'src' => 'assets/scroll.js', 'deps' => array( 'scrolltrigger', 'elementor-frontend' ) ),
				'charts-script'  => array( 'src' => 'assets/charts.js', 'deps' => array( 'jquery' ) ),
				'chartjs-vendor' => array( 'src' => 'assets/vendor/chart.js', 'deps' => array( 'chart-helper' ) ),
				'chart-helper'   => array( 'src' => 'assets/vendor/helper.js', 'deps' => array() ),
				'plain-js'       => array( 'src' => 'assets/plain.js', 'deps' => array() ),
			),
			'styles'    => array(
				'scroll-css' => array( 'src' => 'assets/scroll.css' ),
				'plain-css'  => array( 'src' => 'assets/plain.css' ),
			),
			'on_demand' => array(
				'charts-script' => array( 'chart' => 'chartjs-vendor' ),
			),
		);
	}

	/** Pretend every file is 1000 bytes long, 'assets/plain.*' 100, and nothing is minified. */
	private function locate() {
		return function ( $src ) {
			return array(
				'file'  => $src,
				'bytes' => 0 === strpos( $src, 'assets/plain' ) ? 100 : 1000,
			);
		};
	}

	/**
	 * @param array $handles Slug => array( scripts, styles ) | null.
	 */
	private function build( array $handles, $usage = null, array $disabled = array(), array $widgets = null ) {
		if ( null === $widgets ) {
			$widgets = array();
			foreach ( array_keys( $handles ) as $slug ) {
				$widgets[ $slug ] = array( 'title' => ucfirst( $slug ) );
			}
		}

		return Performance_Report::build(
			$widgets,
			$disabled,
			$usage,
			$this->registry(),
			function ( $slug ) use ( $handles ) {
				return isset( $handles[ $slug ] ) ? $handles[ $slug ] : null;
			},
			$this->locate()
		);
	}

	private function row( array $report, $slug ) {
		foreach ( $report['rows'] as $row ) {
			if ( $slug === $row['slug'] ) {
				return $row;
			}
		}
		$this->fail( 'No row for ' . $slug );
	}

	private function handles( array $asset_list ) {
		return array_column( $asset_list, 'via', 'handle' );
	}

	/* ------------------------------------------------------------------ */
	/* Which files a widget loads                                          */
	/* ------------------------------------------------------------------ */

	public function test_files_a_widget_lists_are_found_with_their_sizes() {
		$report = $this->build(
			array(
				'plain' => array(
					'scripts' => array( 'plain-js' ),
					'styles'  => array( 'plain-css' ),
				),
			)
		);
		$row = $this->row( $report, 'plain' );

		$this->assertSame( array( 'plain-js' => 'own' ), $this->handles( $row['scripts'] ) );
		$this->assertSame( array( 'plain-css' => 'own' ), $this->handles( $row['styles'] ) );
		$this->assertSame( 200, $row['bytes'] );
		$this->assertSame( 'assets/plain.js', $row['scripts'][0]['file'] );
	}

	public function test_files_that_other_files_need_are_added_once_and_labelled() {
		$report = $this->build(
			array(
				'scroll' => array(
					'scripts' => array( 'scroll-js', 'gsap' ), // gsap is also needed by scrolltrigger.
					'styles'  => array( 'scroll-css' ),
				),
			)
		);
		$row = $this->row( $report, 'scroll' );

		$this->assertSame(
			array(
				'scroll-js'     => 'own',
				'gsap'          => 'own', // The widget named it itself, so it is not relabelled.
				'scrolltrigger' => 'dependency',
			),
			$this->handles( $row['scripts'] )
		);
		$this->assertCount( 3, $row['scripts'], 'gsap must not be counted twice' );
		$this->assertSame( 4000, $row['bytes'] );
	}

	public function test_handles_from_other_plugins_have_no_size_and_are_only_named_when_the_widget_lists_them() {
		$report = $this->build(
			array(
				'scroll' => array(
					'scripts' => array( 'scroll-js', 'wc-single-product' ),
					'styles'  => array(),
				),
			)
		);
		$row = $this->row( $report, 'scroll' );

		// jquery and elementor-frontend are needed by our files but are not worth listing.
		$this->assertSame( array( 'wc-single-product' ), $row['external'] );
		$this->assertCount( 3, $row['scripts'] );
	}

	public function test_a_library_fetched_later_is_kept_out_of_the_size_and_reported_separately() {
		$report = $this->build(
			array(
				'charts' => array(
					'scripts' => array( 'charts-script' ),
					'styles'  => array(),
				),
			)
		);
		$row = $this->row( $report, 'charts' );

		$this->assertSame(
			array(
				'charts-script'  => 'own',
				'chartjs-vendor' => 'on_demand',
				'chart-helper'   => 'on_demand', // What the library needs is fetched with it.
			),
			$this->handles( $row['scripts'] )
		);
		$this->assertSame( 1000, $row['bytes'], 'only charts.js comes with the page' );
		$this->assertSame( 2000, $row['on_demand_bytes'] );
	}

	public function test_a_widget_with_no_files_of_its_own_is_on_and_loads_nothing() {
		$report = $this->build( array( 'empty' => array( 'scripts' => array(), 'styles' => array() ) ) );
		$row    = $this->row( $report, 'empty' );

		$this->assertSame( Performance_Report::STATE_ON, $row['state'] );
		$this->assertSame( 0, $row['bytes'] );
		$this->assertSame( array(), $row['scripts'] );
	}

	public function test_a_widget_switched_off_loads_nothing_even_if_it_declares_files() {
		$report = $this->build(
			array( 'plain' => array( 'scripts' => array( 'plain-js' ), 'styles' => array() ) ),
			null,
			array( 'plain' )
		);
		$row = $this->row( $report, 'plain' );

		$this->assertSame( Performance_Report::STATE_OFF, $row['state'] );
		$this->assertSame( array(), $row['scripts'] );
		$this->assertSame( 0, $row['bytes'] );
	}

	public function test_a_widget_elementor_does_not_have_is_off() {
		// The declared-handles callable returns null: not registered (its shop feature is off, say).
		$report = $this->build( array(), null, array(), array( 'ghost' => array( 'title' => 'Ghost' ) ) );

		$this->assertSame( Performance_Report::STATE_OFF, $this->row( $report, 'ghost' )['state'] );
	}

	public function test_a_file_whose_size_is_unknown_is_kept_and_does_not_break_the_total() {
		$report = Performance_Report::build(
			array( 'plain' => array( 'title' => 'Plain' ) ),
			array(),
			null,
			$this->registry(),
			function () {
				return array( 'scripts' => array( 'plain-js' ), 'styles' => array( 'plain-css' ) );
			},
			function ( $src ) {
				return array(
					'file'  => $src,
					'bytes' => 'assets/plain.css' === $src ? null : 100,
				);
			}
		);
		$row = $this->row( $report, 'plain' );

		$this->assertNull( $row['styles'][0]['bytes'] );
		$this->assertSame( 100, $row['bytes'] );
	}

	/* ------------------------------------------------------------------ */
	/* Pages, scan state and order                                         */
	/* ------------------------------------------------------------------ */

	private function two_widgets() {
		return array(
			'plain'  => array( 'scripts' => array( 'plain-js' ), 'styles' => array() ),   // 100 bytes.
			'scroll' => array( 'scripts' => array( 'scroll-js' ), 'styles' => array() ),  // 3000 bytes.
		);
	}

	public function test_without_a_saved_scan_pages_are_unknown_and_the_heaviest_widget_comes_first() {
		$report = $this->build( $this->two_widgets() );

		$this->assertFalse( $report['scanned'] );
		$this->assertSame( 0, $report['time'] );
		$this->assertNull( $this->row( $report, 'plain' )['pages'] );
		$this->assertSame( array( 'scroll', 'plain' ), array_column( $report['rows'], 'slug' ) );
	}

	public function test_a_saved_scan_gives_page_counts_and_the_most_used_widget_comes_first() {
		$report = $this->build(
			$this->two_widgets(),
			array(
				'time' => 1700000000,
				'data' => array(
					'plain'  => array( 'count' => '7', 'posts' => array() ),
					'scroll' => array( 'count' => 2, 'posts' => array() ),
				),
			)
		);

		$this->assertTrue( $report['scanned'] );
		$this->assertSame( 1700000000, $report['time'] );
		$this->assertSame( 7, $this->row( $report, 'plain' )['pages'], 'counts are whole numbers' );
		$this->assertSame( array( 'plain', 'scroll' ), array_column( $report['rows'], 'slug' ) );
	}

	public function test_a_widget_missing_from_the_scan_counts_as_used_on_no_pages() {
		$report = $this->build( $this->two_widgets(), array( 'time' => 1, 'data' => array( 'plain' => array( 'count' => 1 ) ) ) );

		$this->assertSame( 0, $this->row( $report, 'scroll' )['pages'] );
	}

	public function test_equal_rows_are_ordered_by_name_so_the_page_never_shuffles() {
		$report = $this->build(
			array(
				'b' => array( 'scripts' => array(), 'styles' => array() ),
				'a' => array( 'scripts' => array(), 'styles' => array() ),
			),
			array( 'time' => 1, 'data' => array() ),
			array(),
			array( 'b' => array( 'title' => 'Zebra' ), 'a' => array( 'title' => 'apple' ) )
		);

		$this->assertSame( array( 'a', 'b' ), array_column( $report['rows'], 'slug' ) );
	}

	public function test_junk_in_the_saved_option_is_treated_as_never_scanned() {
		foreach ( array( false, 'x', array(), array( 'time' => 5 ), array( 'data' => 'nope' ) ) as $junk ) {
			$this->assertFalse( $this->build( $this->two_widgets(), $junk )['scanned'], var_export( $junk, true ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* What the page shows                                                 */
	/* ------------------------------------------------------------------ */

	public function test_groups_split_used_idle_and_off_and_keep_a_switched_off_widget_that_pages_still_use() {
		$report = $this->build(
			array(
				'plain'  => array( 'scripts' => array( 'plain-js' ), 'styles' => array() ),
				'scroll' => array( 'scripts' => array( 'scroll-js' ), 'styles' => array() ),
				'charts' => array( 'scripts' => array( 'charts-script' ), 'styles' => array() ),
				'gone'   => array( 'scripts' => array(), 'styles' => array() ),
				'gone2'  => array( 'scripts' => array(), 'styles' => array() ),
			),
			array(
				'time' => 1,
				'data' => array(
					'plain'  => array( 'count' => 3 ),
					'gone'   => array( 'count' => 5 ),  // Off, but pages use it: must be visible.
					'gone2'  => array( 'count' => 0 ),  // Off and unused: not worth a row.
					'scroll' => array( 'count' => 0 ),
					'charts' => array( 'count' => 0 ),
				),
			),
			array( 'gone', 'gone2' )
		);

		$groups = Performance_Report::groups( $report );

		$this->assertSame( array( 'gone', 'plain' ), array_column( $groups['used'], 'slug' ) );
		$this->assertEqualsCanonicalizing( array( 'scroll', 'charts' ), array_column( $groups['idle'], 'slug' ) );
		$this->assertSame( 1, $groups['off'] );
	}

	public function test_heaviest_ignores_what_loads_later_and_widgets_that_load_nothing() {
		$report = $this->build(
			array(
				'plain'  => array( 'scripts' => array( 'plain-js' ), 'styles' => array() ),    // 100.
				'scroll' => array( 'scripts' => array( 'scroll-js' ), 'styles' => array() ),   // 3000.
				'charts' => array( 'scripts' => array( 'charts-script' ), 'styles' => array() ), // 1000 now, 2000 later.
				'empty'  => array( 'scripts' => array(), 'styles' => array() ),
			),
			array( 'time' => 1, 'data' => array() )
		);

		$this->assertSame( 'scroll', Performance_Report::heaviest( $report['rows'] )['slug'] );
		$this->assertNull( Performance_Report::heaviest( array( $this->row( $report, 'empty' ) ) ) );
		$this->assertNull( Performance_Report::heaviest( array() ) );
	}

	/* ------------------------------------------------------------------ */
	/* The real thing, without Elementor                                   */
	/* ------------------------------------------------------------------ */

	public function test_collect_without_elementor_lists_every_widget_as_off_and_does_not_fail() {
		$report = Performance_Report::collect();

		$this->assertFalse( $report['scanned'] );
		$this->assertFalse( $report['stale'] );
		$this->assertCount( 2, $report['rows'], 'the two stub widgets' );
		foreach ( $report['rows'] as $row ) {
			$this->assertSame( Performance_Report::STATE_OFF, $row['state'] );
		}
	}

	public function test_collect_reports_a_stale_scan() {
		$GLOBALS['eaa_stub']['stale']                        = true;
		$GLOBALS['eaa_stub']['options'][ Widget_Usage::OPTION ] = array(
			'time' => time(),
			'data' => array( 'alpha-widget' => array( 'count' => 2 ) ),
		);

		$report = Performance_Report::collect();

		$this->assertTrue( $report['stale'] );
		$this->assertSame( 2, $this->row( $report, 'alpha-widget' )['pages'] );
	}

	public function test_locate_reports_the_size_of_the_file_that_is_really_served() {
		$real = 'assets/admin/system-status.js';
		$this->assertFileExists( ELEMENTOR_ADDON_PATH . $real );

		$found = Performance_Report::locate( $real );

		$this->assertSame( filesize( ELEMENTOR_ADDON_PATH . $found['file'] ), $found['bytes'] );
	}

	public function test_locate_has_no_size_for_a_remote_or_missing_file() {
		$this->assertNull( Performance_Report::locate( 'https://cdn.example.test/lib.js' )['bytes'] );
		$this->assertNull( Performance_Report::locate( 'assets/does-not-exist.js' )['bytes'] );
		$this->assertNull( Performance_Report::locate( '' )['bytes'] );
	}

	/* ------------------------------------------------------------------ */
	/* Guards on the real registry                                         */
	/* ------------------------------------------------------------------ */

	public function test_every_file_in_the_real_registry_exists() {
		$registry = Assets_Loader::registry();

		$this->assertNotEmpty( $registry['scripts'] );
		$this->assertNotEmpty( $registry['styles'] );

		foreach ( array( 'scripts', 'styles' ) as $kind ) {
			foreach ( $registry[ $kind ] as $handle => $config ) {
				if ( 0 === strpos( $config['src'], 'http' ) ) {
					continue;
				}
				$this->assertFileExists( ELEMENTOR_ADDON_PATH . $config['src'], "$kind: $handle" );
			}
		}
	}

	public function test_every_library_fetched_on_demand_is_a_registered_script() {
		$registry = Assets_Loader::registry();

		$this->assertNotEmpty( $registry['on_demand'] );
		foreach ( $registry['on_demand'] as $handle => $vendors ) {
			$this->assertArrayHasKey( $handle, $registry['scripts'], "widget script $handle" );
			foreach ( $vendors as $vendor ) {
				$this->assertArrayHasKey( $vendor, $registry['scripts'], "library $vendor of $handle" );
			}
		}
	}

	public function test_a_real_on_demand_library_shows_up_as_later_not_as_part_of_the_page_weight() {
		$report = Performance_Report::build(
			array( 'charts-widget' => array( 'title' => 'Charts' ) ),
			array(),
			null,
			Assets_Loader::registry(),
			function () {
				return array( 'scripts' => array( 'charts-script' ), 'styles' => array() );
			},
			array( 'Performance_Report', 'locate' )
		);
		$row = $this->row( $report, 'charts-widget' );

		$this->assertSame( 'on_demand', $this->handles( $row['scripts'] )['chartjs-vendor'] );
		$this->assertGreaterThan( 0, $row['on_demand_bytes'] );
		$this->assertGreaterThan( 0, $row['bytes'] );
	}
}
