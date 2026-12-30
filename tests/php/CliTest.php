<?php
use PHPUnit\Framework\TestCase;

/**
 * WP-CLI commands: they are registered (parent first), they call the same service as the REST API,
 * and a refused value or an unknown slug stops with the message.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CliTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		require_once __DIR__ . '/cli-stubs.php';
		eaa_f_reset();
		$GLOBALS['eaa_cli']                = array( 'out' => array(), 'success' => array(), 'confirm' => array(), 'table' => null );
		$GLOBALS['eaa_stub']['extensions'] = array( 'extend-preloader' => array( 'title' => 'Page Preloader' ) );
		require_once dirname( __DIR__, 2 ) . '/includes/class-settings-transfer.php';
				require_once dirname( __DIR__, 2 ) . '/includes/class-admin-api.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-cli.php';
	}

	public function test_every_command_is_registered_and_the_parent_comes_first() {
		imagint_register_cli_commands();
		$names = array_keys( WP_CLI::$commands );

		$this->assertSame( 'imagint', $names[0] );
		foreach ( array( 'widget', 'extension', 'settings', 'cache', 'usage' ) as $sub ) {
			$this->assertContains( 'imagint ' . $sub, $names, $sub );
		}
		foreach ( WP_CLI::$commands as $class ) {
			$this->assertTrue( class_exists( $class ), $class );
		}
	}

	public function test_status_lists_the_counts() {
		( new Imagint_CLI_Root() )->status( array(), array() );
		list( $format, $rows ) = $GLOBALS['eaa_cli']['table'];
		$by                    = array_column( $rows, 'value', 'item' );

		$this->assertSame( 'table', $format );
		$this->assertSame( ELEMENTOR_ADDON_VERSION, $by['version'] );
		$this->assertSame( '2 of 2 on', $by['widgets'] );
	}

	public function test_status_can_be_printed_as_json() {
		( new Imagint_CLI_Root() )->status( array(), array( 'format' => 'json' ) );
		$this->assertSame( ELEMENTOR_ADDON_VERSION, json_decode( $GLOBALS['eaa_cli']['out'][0], true )['version'] );
	}

	public function test_widgets_can_be_listed_filtered_and_switched() {
		$GLOBALS['eaa_stub']['disabled'] = array( 'beta-widget' );
		$cmd                             = new Imagint_CLI_Widget();

		$cmd->list_( array(), array( 'disabled' => true ) );
		$this->assertSame( array( 'beta-widget' ), array_column( $GLOBALS['eaa_cli']['table'][1], 'slug' ) );

		$cmd->disable( array( 'alpha-widget' ), array() );
		$this->assertSame( array( 'beta-widget', 'alpha-widget' ), array_values( $GLOBALS['eaa_stub']['options'][ Admin_Menu::OPTION_DISABLED_WIDGETS ] ) );
		$this->assertSame( array( '1 changed.' ), $GLOBALS['eaa_cli']['success'] );
	}

	public function test_all_switches_everything_and_no_slug_is_an_error() {
		$cmd = new Imagint_CLI_Widget();
		$cmd->disable( array(), array( 'all' => true ) );
		$this->assertSame( array( 'alpha-widget', 'beta-widget' ), $GLOBALS['eaa_stub']['options'][ Admin_Menu::OPTION_DISABLED_WIDGETS ] );

		$this->expectException( EaaCliError::class );
		$this->expectExceptionMessage( 'Give at least one slug' );
		$cmd->enable( array(), array() );
	}

	public function test_an_unknown_slug_stops_with_the_message() {
		$this->expectException( EaaCliError::class );
		$this->expectExceptionMessage( 'There is no such widget.' );
		( new Imagint_CLI_Widget() )->enable( array( 'nope-widget' ), array() );
	}

	public function test_extensions_use_their_own_list() {
		( new Imagint_CLI_Extension() )->disable( array( 'extend-preloader' ), array() );
		$this->assertSame( array( 'extend-preloader' ), $GLOBALS['eaa_stub']['options'][ Admin_Menu::OPTION_DISABLED_EXTENSIONS ] );
	}

	public function test_a_setting_is_changed_and_a_wrong_value_stops_with_an_error() {
		$GLOBALS['eaa_stub']['settings'] = array();
		$cmd                             = new Imagint_CLI_Settings();

		$cmd->set( array( 'pl_enabled', 'yes' ) );
		$this->assertSame( 'yes', $GLOBALS['eaa_stub']['options'][ Admin_Menu::OPTION_SETTINGS ]['pl_enabled'] );
		$this->assertSame( array( 'pl_enabled is now yes.' ), $GLOBALS['eaa_cli']['success'] );

		$this->expectException( EaaCliError::class );
		$this->expectExceptionMessage( 'pl_color was not changed' );
		$cmd->set( array( 'pl_color', 'red' ) );
	}

	public function test_reading_a_secret_needs_the_flag() {
		$GLOBALS['eaa_stub']['settings'] = array( 'turnstile_secret' => 'S3', 'pt_enabled' => 'yes' );
		$cmd                             = new Imagint_CLI_Settings();

		$cmd->get( array( 'pt_enabled' ), array() );
		$this->assertSame( 'yes', $GLOBALS['eaa_cli']['out'][0] );

		$cmd->get( array( 'turnstile_secret' ), array( 'include-secrets' => true ) );
		$this->assertSame( 'S3', $GLOBALS['eaa_cli']['out'][1] );

		$this->expectException( EaaCliError::class );
		$this->expectExceptionMessage( 'include-secrets' );
		$cmd->get( array( 'turnstile_secret' ), array() );
	}

	public function test_export_writes_a_file_that_import_reads_back() {
		$GLOBALS['eaa_stub']['settings'] = array( 'pt_enabled' => 'yes' );
		$file                            = sys_get_temp_dir() . '/imagint-cli-' . getmypid() . '.json';
		$cmd                             = new Imagint_CLI_Settings();

		$cmd->export( array( $file ), array() );
		$doc = json_decode( file_get_contents( $file ), true );
		$this->assertSame( 'imagint-addons', $doc['plugin'] );
		$this->assertSame( 'yes', $doc['data']['settings']['pt_enabled'] );

		$GLOBALS['eaa_stub']['options'] = array();
		$cmd->import( array( $file ), array( 'parts' => 'settings' ) );
		$this->assertSame( 'yes', $GLOBALS['eaa_stub']['options'][ Admin_Menu::OPTION_SETTINGS ]['pt_enabled'] );
		unlink( $file );
	}

	public function test_importing_a_missing_or_wrong_file_stops_with_an_error() {
		$cmd = new Imagint_CLI_Settings();
		try {
			$cmd->import( array( '/no/such/file.json' ), array() );
			$this->fail( 'no error' );
		} catch ( EaaCliError $e ) {
			$this->assertStringContainsString( 'Cannot read', $e->getMessage() );
		}

		$file = sys_get_temp_dir() . '/imagint-cli-bad-' . getmypid() . '.json';
		file_put_contents( $file, '{"hello":1}' );
		$this->expectException( EaaCliError::class );
		$this->expectExceptionMessage( 'not a valid Imagint Addons settings export' );
		try {
			$cmd->import( array( $file ), array() );
		} finally {
			unlink( $file );
		}
	}
}
