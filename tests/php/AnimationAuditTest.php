<?php
use PHPUnit\Framework\TestCase;

/**
 * Animation audit: pages with many Magic Scroll, Stagger or Animated Gradient elements, and the
 * System Status rows that report them.
 *
 * The counting runs in the database, so one test runs the real query against an in-memory SQLite
 * database (skipped when PHP has no pdo_sqlite) and checks that it counts the same as count_in().
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class AnimationAuditTest extends TestCase {

	protected function setUp(): void {
		require_once dirname( __DIR__, 2 ) . '/includes/class-animation-audit.php';
		unset( $GLOBALS['eaa_audit_filter'] );
		if ( ! function_exists( 'update_option' ) ) {
			function update_option( $key, $value ) {
				$GLOBALS['eaa_stub']['options'][ $key ] = $value;
				return true;
			}
		}
		if ( ! function_exists( 'apply_filters' ) ) {
			function apply_filters( $hook, $value ) {
				return isset( $GLOBALS['eaa_audit_filter'] ) ? call_user_func( $GLOBALS['eaa_audit_filter'], $value ) : $value;
			}
		}
		eaa_stub_reset();
	}

	/** What Elementor saves for a few elements with these settings, nested like a real page. */
	private function page_data( $magic, $stagger, $gradient, $off = 0 ) {
		$elements = array();
		$add      = function ( $settings ) use ( &$elements ) {
			$elements[] = array(
				'id'       => substr( md5( (string) count( $elements ) ), 0, 7 ),
				'elType'   => 'container',
				'settings' => $settings,
				'elements' => array(
					array(
						'id'         => 'w' . count( $elements ),
						'elType'     => 'widget',
						'widgetType' => 'heading',
						'settings'   => array( 'title' => 'Hello "yes"' ),
					),
				),
			);
		};
		for ( $i = 0; $i < $magic; $i++ ) {
			$add( array( 'ims_enable' => 'yes' ) );
		}
		for ( $i = 0; $i < $stagger; $i++ ) {
			$add( array( 'imagint_isg_enable' => 'yes' ) );
		}
		for ( $i = 0; $i < $gradient; $i++ ) {
			$add( array( 'imagint_iag_enable' => 'yes' ) );
		}
		for ( $i = 0; $i < $off; $i++ ) {
			$add(
				array(
					'ims_enable'         => '',
					'imagint_isg_enable' => '',
					'imagint_iag_enable' => 'no',
				)
			);
		}
		return json_encode( $elements );
	}

	// ------------------------------------------------------------ counting

	public function test_the_count_matches_how_elementor_saves_the_settings() {
		$data = $this->page_data( 3, 2, 1, 4 );
		$this->assertSame( 3, Imagint_Animation_Audit::count_in( $data, Imagint_Animation_Audit::NEEDLES['magic'] ) );
		$this->assertSame( 2, Imagint_Animation_Audit::count_in( $data, Imagint_Animation_Audit::NEEDLES['stagger'] ) );
		$this->assertSame( 1, Imagint_Animation_Audit::count_in( $data, Imagint_Animation_Audit::NEEDLES['gradient'] ) );
	}

	public function test_switched_off_elements_and_other_text_are_not_counted() {
		$data = $this->page_data( 0, 0, 0, 5 );
		foreach ( Imagint_Animation_Audit::NEEDLES as $needle ) {
			$this->assertSame( 0, Imagint_Animation_Audit::count_in( $data, $needle ) );
		}
		$this->assertSame( 0, Imagint_Animation_Audit::count_in( '', 'x' ) );
		$this->assertSame( 0, Imagint_Animation_Audit::count_in( 'abc', '' ) );
	}

	// ------------------------------------------------------------ limits and judging

	public function test_the_default_limits_and_the_filter() {
		$this->assertSame(
			array(
				'magic'    => 15,
				'stagger'  => 25,
				'gradient' => 6,
			),
			Imagint_Animation_Audit::limits()
		);
		$GLOBALS['eaa_audit_filter'] = function ( $limits ) {
			$limits['magic']    = 3;
			$limits['gradient'] = 'many';
			$limits['stagger']  = 0;
			$limits['other']    = 99;
			return $limits;
		};
		$limits = Imagint_Animation_Audit::limits();
		$this->assertSame( 3, $limits['magic'] );
		$this->assertSame( 6, $limits['gradient'], 'not a number: the default stays' );
		$this->assertSame( 25, $limits['stagger'], 'zero or less: the default stays' );
		$this->assertArrayNotHasKey( 'other', $limits );
	}

	public function test_a_page_is_over_only_for_what_it_has_too_many_of() {
		$limits = Imagint_Animation_Audit::limits();
		$this->assertSame( array(), Imagint_Animation_Audit::over( array( 'magic' => 15, 'stagger' => 25, 'gradient' => 6 ), $limits ), 'exactly at the limit is fine' );
		$this->assertSame( array( 'magic' ), Imagint_Animation_Audit::over( array( 'magic' => 16, 'stagger' => 2, 'gradient' => 0 ), $limits ) );
		$this->assertSame( array( 'magic', 'stagger', 'gradient' ), Imagint_Animation_Audit::over( array( 'magic' => 99, 'stagger' => 99, 'gradient' => 99 ), $limits ) );
	}

	public function test_pages_are_listed_busiest_first_then_by_title() {
		$pages  = array(
			array( 'title' => 'B', 'magic' => 1, 'stagger' => 1, 'gradient' => 0 ),
			array( 'title' => 'Z', 'magic' => 9, 'stagger' => 0, 'gradient' => 0 ),
			array( 'title' => 'A', 'magic' => 1, 'stagger' => 1, 'gradient' => 0 ),
		);
		$sorted = Imagint_Animation_Audit::sorted( $pages );
		$this->assertSame( array( 'Z', 'A', 'B' ), array_column( $sorted, 'title' ) );
		$this->assertSame( 9, $sorted[0]['total'] );
	}

	public function test_describe_names_only_the_effects_a_page_uses() {
		$this->assertSame( 'Magic Scroll 22, Gradient 1', Imagint_Animation_Audit::describe( array( 'magic' => 22, 'stagger' => 0, 'gradient' => 1 ) ) );
		$this->assertSame( '', Imagint_Animation_Audit::describe( array() ) );
	}

	public function test_flagged_keeps_only_pages_over_a_limit_heaviest_first() {
		$saved   = array(
			'time'  => 1,
			'pages' => array(
				array( 'id' => 1, 'title' => 'Fine', 'magic' => 2, 'stagger' => 2, 'gradient' => 1 ),
				array( 'id' => 2, 'title' => 'Heavy', 'magic' => 40, 'stagger' => 0, 'gradient' => 0 ),
				array( 'id' => 3, 'title' => 'Glow', 'magic' => 0, 'stagger' => 0, 'gradient' => 9 ),
			),
		);
		$flagged = Imagint_Animation_Audit::flagged( $saved, Imagint_Animation_Audit::limits() );
		$this->assertSame( array( 'Heavy', 'Glow' ), array_column( $flagged, 'title' ) );
		$this->assertSame( array( 'magic' ), $flagged[0]['over'] );
		$this->assertSame( array( 'gradient' ), $flagged[1]['over'] );
		$this->assertSame( array(), Imagint_Animation_Audit::flagged( null, Imagint_Animation_Audit::limits() ) );
		$this->assertSame( array(), Imagint_Animation_Audit::flagged( array( 'time' => 1, 'pages' => array() ), Imagint_Animation_Audit::limits() ) );
	}

	// ------------------------------------------------------------ the query

	public function test_the_query_has_a_placeholder_for_every_argument() {
		$query = Imagint_Animation_Audit::build_query( 'wp_posts', 'wp_postmeta' );
		$this->assertSame( 6, substr_count( $query['sql'], '%s' ) );
		$this->assertCount( 6, $query['args'] );
		$needles = array_values( Imagint_Animation_Audit::NEEDLES );
		$this->assertSame( array_merge( $needles, $needles ), $query['args'] );
		$this->assertStringContainsString( "m.meta_key = '_elementor_data'", $query['sql'] );
		$this->assertStringContainsString( "NOT IN ( 'trash', 'auto-draft' )", $query['sql'] );
		$this->assertStringContainsString( "NOT IN ( 'revision', 'nav_menu_item' )", $query['sql'] );
		$this->assertStringContainsString( 'LIMIT ' . Imagint_Animation_Audit::MAX_PAGES, $query['sql'] );
		$this->assertStringContainsString( 'FROM wp_postmeta m', $query['sql'] );
		$this->assertStringContainsString( 'INNER JOIN wp_posts p', $query['sql'] );
	}

	public function test_the_query_divides_by_the_length_of_each_needle() {
		$sql = Imagint_Animation_Audit::build_query( 'p', 'm' )['sql'];
		foreach ( Imagint_Animation_Audit::NEEDLES as $needle ) {
			$this->assertStringContainsString( ') / ' . strlen( $needle ) . ' AS ', $sql );
		}
	}

	// ------------------------------------------------------------ the real query, on SQLite

	private function sqlite_wpdb() {
		if ( ! extension_loaded( 'pdo_sqlite' ) ) {
			$this->markTestSkipped( 'pdo_sqlite is not installed.' );
		}
		$GLOBALS['wpdb'] = new class() {
			public $posts    = 'posts';
			public $postmeta = 'postmeta';
			public $pdo;

			public function __construct() {
				$this->pdo = new PDO( 'sqlite::memory:' );
				$this->pdo->exec( 'CREATE TABLE posts (ID INTEGER PRIMARY KEY, post_title TEXT, post_type TEXT, post_status TEXT)' );
				$this->pdo->exec( 'CREATE TABLE postmeta (meta_id INTEGER PRIMARY KEY, post_id INTEGER, meta_key TEXT, meta_value TEXT)' );
			}
			public function add( $id, $title, $type, $status, $data, $key = '_elementor_data' ) {
				$this->pdo->prepare( 'INSERT INTO posts VALUES (?,?,?,?)' )->execute( array( $id, $title, $type, $status ) );
				$this->pdo->prepare( 'INSERT INTO postmeta (post_id, meta_key, meta_value) VALUES (?,?,?)' )->execute( array( $id, $key, $data ) );
			}
			// MySQL treats _ as a wildcard too; the escaping itself is WordPress's job.
			public function esc_like( $text ) {
				return $text;
			}
			public function prepare( $sql, $args ) {
				$i = 0;
				return preg_replace_callback(
					'/%s/',
					function () use ( &$i, $args ) {
						return $this->pdo->quote( $args[ $i++ ] );
					},
					$sql
				);
			}
			public function get_results( $sql ) {
				return $this->pdo->query( $sql )->fetchAll( PDO::FETCH_OBJ );
			}
		};
		return $GLOBALS['wpdb'];
	}

	public function test_the_database_counts_what_count_in_counts() {
		$db = $this->sqlite_wpdb();
		$db->add( 1, 'Home', 'page', 'publish', $this->page_data( 20, 3, 0, 5 ) );
		$db->add( 2, 'About', 'page', 'publish', $this->page_data( 0, 4, 7 ) );
		$db->add( 3, 'Quiet', 'page', 'publish', $this->page_data( 0, 0, 0, 6 ) );
		$db->add( 4, 'Old', 'page', 'trash', $this->page_data( 50, 0, 0 ) );
		$db->add( 5, 'Draft copy', 'page', 'auto-draft', $this->page_data( 50, 0, 0 ) );
		$db->add( 6, 'Revision', 'revision', 'inherit', $this->page_data( 50, 0, 0 ) );
		$db->add( 7, 'Not Elementor', 'page', 'publish', $this->page_data( 50, 0, 0 ), '_other_meta' );
		$db->add( 8, 'Footer', 'elementor_library', 'publish', $this->page_data( 1, 0, 0 ) );

		$result = Imagint_Animation_Audit::rescan();
		$by_id  = array();
		foreach ( $result['pages'] as $page ) {
			$by_id[ $page['id'] ] = $page;
		}

		$this->assertEqualsCanonicalizing( array( 1, 2, 8 ), array_keys( $by_id ), 'only live pages that use an animation' );
		$this->assertSame( 20, $by_id[1]['magic'] );
		$this->assertSame( 3, $by_id[1]['stagger'] );
		$this->assertSame( 0, $by_id[1]['gradient'] );
		$this->assertSame( 4, $by_id[2]['stagger'] );
		$this->assertSame( 7, $by_id[2]['gradient'] );
		$this->assertSame( 'elementor_library', $by_id[8]['type'] );
		$this->assertSame( 'Home', $by_id[1]['title'] );
		$this->assertSame( 'publish', $by_id[1]['status'] );
	}

	public function test_the_database_and_php_agree_on_every_page() {
		$db   = $this->sqlite_wpdb();
		$data = array(
			1 => $this->page_data( 2, 9, 3, 1 ),
			2 => $this->page_data( 11, 0, 1 ),
			3 => $this->page_data( 0, 1, 0 ),
		);
		foreach ( $data as $id => $json ) {
			$db->add( $id, 'Page ' . $id, 'page', 'publish', $json );
		}
		foreach ( Imagint_Animation_Audit::rescan()['pages'] as $page ) {
			foreach ( Imagint_Animation_Audit::NEEDLES as $key => $needle ) {
				$this->assertSame( Imagint_Animation_Audit::count_in( $data[ $page['id'] ], $needle ), $page[ $key ], 'page ' . $page['id'] . ' ' . $key );
			}
		}
	}

	public function test_the_result_is_saved_busiest_first_and_read_back() {
		$db = $this->sqlite_wpdb();
		$db->add( 1, 'Small', 'page', 'publish', $this->page_data( 1, 0, 0 ) );
		$db->add( 2, 'Big', 'page', 'publish', $this->page_data( 30, 0, 0 ) );
		$db->add( 3, 'Medium', 'page', 'publish', $this->page_data( 0, 10, 0 ) );

		$this->assertNull( Imagint_Animation_Audit::get(), 'nothing before a scan' );
		$result = Imagint_Animation_Audit::rescan();
		$this->assertSame( array( 'Big', 'Medium', 'Small' ), array_column( $result['pages'], 'title' ) );
		$this->assertSame( 30, $result['pages'][0]['total'] );
		$this->assertSame( $result, Imagint_Animation_Audit::get() );
		$this->assertGreaterThan( 0, $result['time'] );
	}

	public function test_only_the_busiest_pages_are_kept() {
		$db = $this->sqlite_wpdb();
		for ( $i = 1; $i <= Imagint_Animation_Audit::MAX_PAGES + 10; $i++ ) {
			$db->add( $i, 'Page ' . $i, 'page', 'publish', $this->page_data( $i, 0, 0 ) );
		}
		$pages = Imagint_Animation_Audit::rescan()['pages'];
		$this->assertCount( Imagint_Animation_Audit::MAX_PAGES, $pages );
		$this->assertSame( Imagint_Animation_Audit::MAX_PAGES + 10, $pages[0]['magic'], 'the busiest page is first' );
		$this->assertSame( 11, end( $pages )['magic'], 'the quietest ones were dropped' );
	}

	public function test_a_site_with_no_animations_saves_an_empty_list() {
		$db = $this->sqlite_wpdb();
		$db->add( 1, 'Plain', 'page', 'publish', $this->page_data( 0, 0, 0, 3 ) );
		$result = Imagint_Animation_Audit::rescan();
		$this->assertSame( array(), $result['pages'] );
		$this->assertSame( $result, Imagint_Animation_Audit::get(), 'an empty result is still a saved result' );
	}

	// ------------------------------------------------------------ System Status rows

	private function rows() {
		foreach ( System_Status::collect() as $group ) {
			if ( 'Features' === $group['title'] ) {
				return array_values(
					array_filter(
						$group['rows'],
						function ( $row ) {
							return false !== strpos( $row['label'], 'Animated' ) || false !== strpos( $row['label'], '(#' ) || 'More pages over the limit' === $row['label'];
						}
					)
				);
			}
		}
		return array();
	}

	private function save( array $pages ) {
		$GLOBALS['eaa_stub']['options'][ Imagint_Animation_Audit::OPTION ] = array(
			'time'  => 1,
			'pages' => $pages,
		);
	}

	private function page( $id, $title, $magic, $stagger = 0, $gradient = 0 ) {
		return array(
			'id'       => $id,
			'title'    => $title,
			'type'     => 'page',
			'status'   => 'publish',
			'magic'    => $magic,
			'stagger'  => $stagger,
			'gradient' => $gradient,
		);
	}

	public function test_before_a_scan_the_row_says_so_and_is_not_a_warning() {
		$rows = $this->rows();
		$this->assertCount( 1, $rows );
		$this->assertSame( 'Not scanned yet', $rows[0]['value'] );
		$this->assertSame( System_Status::STATUS_INFO, $rows[0]['status'] );
	}

	public function test_when_no_page_is_over_a_limit_the_busiest_page_is_named() {
		$this->save( array( $this->page( 1, 'Home', 4, 2 ), $this->page( 2, 'About', 1 ) ) );
		$rows = $this->rows();
		$this->assertCount( 1, $rows );
		$this->assertSame( System_Status::STATUS_OK, $rows[0]['status'] );
		$this->assertSame( 'No page has too many. Busiest: Home (Magic Scroll 4, Stagger 2)', $rows[0]['value'] );
	}

	public function test_a_site_that_uses_none_is_fine() {
		$this->save( array() );
		$rows = $this->rows();
		$this->assertSame( System_Status::STATUS_OK, $rows[0]['status'] );
		$this->assertSame( 'No page uses them yet', $rows[0]['value'] );
	}

	public function test_pages_over_a_limit_are_warned_about_with_what_there_is_too_many_of() {
		$this->save( array( $this->page( 7, 'Home', 22, 3 ), $this->page( 9, 'Shop', 2, 0, 8 ), $this->page( 3, 'Fine', 1 ) ) );
		$rows = $this->rows();
		$this->assertSame( System_Status::STATUS_WARN, $rows[0]['status'] );
		$this->assertSame( '2 pages have too many', $rows[0]['value'] );
		$this->assertStringContainsString( 'Magic Scroll 15, Stagger 25, Gradient 6', $rows[0]['note'] );
		$this->assertSame( 'Home (#7)', $rows[1]['label'] );
		$this->assertSame( 'Magic Scroll 22, Stagger 3', $rows[1]['value'] );
		$this->assertSame( 'Too many: Magic Scroll.', $rows[1]['note'] );
		$this->assertSame( 'Shop (#9)', $rows[2]['label'] );
		$this->assertSame( 'Too many: Gradient.', $rows[2]['note'] );
		$this->assertCount( 3, $rows, 'the page that is fine is not listed' );
	}

	public function test_a_single_page_over_the_limit_reads_in_the_singular() {
		$this->save( array( $this->page( 7, 'Home', 22 ) ) );
		$this->assertSame( '1 page has too many', $this->rows()[0]['value'] );
	}

	public function test_only_the_five_heaviest_pages_are_listed_and_the_rest_counted() {
		$pages = array();
		for ( $i = 1; $i <= 8; $i++ ) {
			$pages[] = $this->page( $i, 'Page ' . $i, 20 + $i );
		}
		$rows = $this->rows();
		$this->assertCount( 1, $rows );
		$this->save( $pages );
		$rows = $this->rows();
		$this->assertSame( '8 pages have too many', $rows[0]['value'] );
		$this->assertCount( 7, $rows, 'the summary, five pages and the "more" row' );
		$this->assertSame( 'Page 8 (#8)', $rows[1]['label'] );
		$this->assertSame( 'More pages over the limit', $rows[6]['label'] );
		$this->assertSame( '3', $rows[6]['value'] );
	}

	public function test_the_warning_reaches_the_copy_for_support_and_the_tally() {
		$this->save( array( $this->page( 7, 'Home', 22 ) ) );
		$groups = System_Status::collect();
		$text   = System_Status::to_text( $groups );
		$this->assertStringContainsString( 'Animated elements per page: 1 page has too many [WARNING:', $text );
		$this->assertStringContainsString( 'Home (#7): Magic Scroll 22 [WARNING: Too many: Magic Scroll.]', $text );
		$this->assertSame( 2, System_Status::tally( $groups )[ System_Status::STATUS_WARN ] );
	}

	public function test_system_status_only_asks_for_the_audit_when_the_class_is_there() {
		$this->assertStringContainsString( "class_exists( 'Imagint_Animation_Audit' )", file_get_contents( dirname( __DIR__, 2 ) . '/includes/class-system-status.php' ) );
	}

	public function test_the_usage_scan_runs_the_audit_too() {
		$source = file_get_contents( dirname( __DIR__, 2 ) . '/includes/class-widget-usage.php' );
		$this->assertMatchesRegularExpression( '/function rescan\(\).*?Imagint_Animation_Audit::rescan\(\);.*?return \$result;/s', $source );
	}
}
