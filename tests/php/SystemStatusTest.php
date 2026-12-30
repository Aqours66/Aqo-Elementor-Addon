<?php
use PHPUnit\Framework\TestCase;

/**
 * System Status checks.
 *
 * Elementor's version is a constant, which PHP cannot redefine, so the tests that
 * depend on it run in their own process and define it themselves.
 */
class SystemStatusTest extends TestCase {

	protected function setUp(): void {
		eaa_stub_reset();
	}

	/** Find one row of the report by its label. */
	private function row( $label ) {
		foreach ( System_Status::collect() as $group ) {
			foreach ( $group['rows'] as $row ) {
				if ( $label === $row['label'] ) {
					return $row;
				}
			}
		}
		$this->fail( 'No row labelled "' . $label . '"' );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_elementor_that_is_not_active_is_an_error() {
		$row = $this->row( 'Elementor' );
		$this->assertSame( System_Status::STATUS_ERROR, $row['status'] );
		$this->assertSame( 'Not active', $row['value'] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_elementor_older_than_the_minimum_is_an_error() {
		define( 'ELEMENTOR_VERSION', '3.4.9' );
		$row = $this->row( 'Elementor' );
		$this->assertSame( System_Status::STATUS_ERROR, $row['status'] );
		$this->assertStringContainsString( '3.5.0', $row['note'] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_elementor_at_the_minimum_is_ok() {
		define( 'ELEMENTOR_VERSION', '3.5.0' );
		$this->assertSame( System_Status::STATUS_OK, $this->row( 'Elementor' )['status'] );
	}

	public function test_low_php_memory_is_a_warning_and_enough_is_ok() {
		$original = ini_get( 'memory_limit' );

		ini_set( 'memory_limit', '64M' );
		$this->assertSame( System_Status::STATUS_WARN, $this->row( 'PHP memory limit' )['status'] );

		ini_set( 'memory_limit', '256M' );
		$this->assertSame( System_Status::STATUS_OK, $this->row( 'PHP memory limit' )['status'] );

		ini_set( 'memory_limit', '-1' );
		$this->assertSame( 'Unlimited', $this->row( 'PHP memory limit' )['value'] );

		ini_set( 'memory_limit', $original );
	}

	public function test_no_https_is_a_warning() {
		$GLOBALS['eaa_stub']['ssl'] = false;
		$this->assertSame( System_Status::STATUS_WARN, $this->row( 'HTTPS' )['status'] );

		$GLOBALS['eaa_stub']['ssl'] = true;
		$this->assertSame( System_Status::STATUS_OK, $this->row( 'HTTPS' )['status'] );
	}

	public function test_counts_of_enabled_widgets_and_extensions() {
		$GLOBALS['eaa_stub']['disabled'] = array( 'beta-widget', 'not-a-real-widget' );

		$this->assertSame( '1 / 2', $this->row( 'Widgets enabled' )['value'], 'unknown slugs must not be counted' );
		$this->assertSame( '1 / 1', $this->row( 'Extensions enabled' )['value'] );
	}

	public function test_disabled_widget_that_pages_still_use_is_a_warning() {
		$GLOBALS['eaa_stub']['disabled']                     = array( 'beta-widget' );
		$GLOBALS['eaa_stub']['options'][ Widget_Usage::OPTION ] = array(
			'time' => time() - 600,
			'data' => array( 'beta-widget' => array( 'count' => 3 ) ),
		);

		$row = $this->row( 'Disabled widgets still in use' );
		$this->assertSame( System_Status::STATUS_WARN, $row['status'] );
		$this->assertSame( 'Beta', $row['value'] );
	}

	public function test_disabled_widget_with_no_pages_using_it_is_ok() {
		$GLOBALS['eaa_stub']['disabled']                     = array( 'beta-widget' );
		$GLOBALS['eaa_stub']['options'][ Widget_Usage::OPTION ] = array(
			'time' => time(),
			'data' => array( 'beta-widget' => array( 'count' => 0 ) ),
		);

		$this->assertSame( System_Status::STATUS_OK, $this->row( 'Disabled widgets still in use' )['status'] );
	}

	public function test_usage_scan_that_never_ran_is_neutral_and_does_not_start_one() {
		$row = $this->row( 'Widget usage scan' );
		$this->assertSame( System_Status::STATUS_INFO, $row['status'] );
		$this->assertSame( 'Not run yet', $row['value'] );
	}

	public function test_stale_usage_scan_is_a_warning() {
		$GLOBALS['eaa_stub']['stale']                        = true;
		$GLOBALS['eaa_stub']['options'][ Widget_Usage::OPTION ] = array(
			'time' => time() - 86400,
			'data' => array(),
		);

		$this->assertSame( System_Status::STATUS_WARN, $this->row( 'Widget usage scan' )['status'] );
	}

	public function test_failed_form_deliveries_are_a_warning() {
		$GLOBALS['eaa_stub']['failed_submissions'] = 2;
		$row = $this->row( 'Submissions with a failed email or webhook' );
		$this->assertSame( System_Status::STATUS_WARN, $row['status'] );
		$this->assertSame( '2', $row['value'] );
	}

	public function test_tally_adds_up_to_the_number_of_rows() {
		$groups = System_Status::collect();
		$rows   = 0;
		foreach ( $groups as $group ) {
			$rows += count( $group['rows'] );
		}
		$this->assertSame( $rows, array_sum( System_Status::tally( $groups ) ) );
	}

	public function test_text_report_names_the_site_and_flags_only_problems() {
		$GLOBALS['eaa_stub']['ssl'] = false;
		$text = System_Status::to_text( System_Status::collect() );

		$this->assertStringContainsString( 'Site: https://example.test', $text );
		$this->assertStringContainsString( 'Elementor Addon version: ' . ELEMENTOR_ADDON_VERSION, $text );
		$this->assertMatchesRegularExpression( '/^HTTPS: No \[WARNING: /m', $text );
		$this->assertDoesNotMatchRegularExpression( '/^Multisite: .*\[/m', $text, 'neutral rows carry no flag' );
	}

	public function test_text_report_leaves_out_secrets() {
		$GLOBALS['eaa_stub']['settings']['google_maps_api_key'] = 'AIza-SECRET-KEY';
		$text = System_Status::to_text( System_Status::collect() );

		$this->assertStringNotContainsString( 'AIza-SECRET-KEY', $text );
		$this->assertStringContainsString( 'Google Maps API key: Set', $text );
	}
}
