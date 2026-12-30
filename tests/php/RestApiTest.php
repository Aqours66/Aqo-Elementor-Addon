<?php
use PHPUnit\Framework\TestCase;

/**
 * REST API: every admin route needs the capability, the filters can switch it off, the routes exist
 * with the right methods, and the callbacks hand back what the service returns (and pass errors on).
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class RestApiTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		$GLOBALS['eaa_stub']['extensions'] = array( 'extend-sticky' => array( 'title' => 'Sticky' ) );
		require_once dirname( __DIR__, 2 ) . '/includes/class-settings-transfer.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-admin-api.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-rest-api.php';

		if ( ! class_exists( 'WP_REST_Response' ) ) {
			eval( 'class WP_REST_Response { public $data; public $status; public function __construct( $d = null, $s = 200 ) { $this->data = $d; $this->status = $s; } }' ); // phpcs:ignore Squiz.PHP.Eval
		}
		if ( ! class_exists( 'EaaRequest' ) ) {
			eval( 'class EaaRequest implements ArrayAccess { public $p; public $json; public function __construct( $p = array(), $json = null ) { $this->p = $p; $this->json = $json; }
				public function offsetExists( $o ): bool { return isset( $this->p[ $o ] ); } public function offsetGet( $o ): mixed { return $this->p[ $o ] ?? null; }
				public function offsetSet( $o, $v ): void { $this->p[ $o ] = $v; } public function offsetUnset( $o ): void { unset( $this->p[ $o ] ); }
				public function get_json_params() { return $this->json; } public function get_params() { return $this->p; } }' ); // phpcs:ignore Squiz.PHP.Eval
		}
	}

	private function routes() {
		Imagint_REST_API::register_routes();
		$out = array();
		foreach ( $GLOBALS['eaa_f']['routes'] as $r ) {
			$out[ $r[1] ][] = $r[2];
		}
		return $out;
	}

	public function test_every_expected_route_is_registered_in_the_imagint_namespace() {
		Imagint_REST_API::register_routes();
		foreach ( $GLOBALS['eaa_f']['routes'] as $r ) {
			$this->assertSame( 'imagint/v1', $r[0] );
		}

		$paths = array_keys( $this->routes() );
		foreach ( array( '/status', '/widgets', '/extensions', '/settings', '/export', '/import', '/cache/loop', '/cache/css', '/usage' ) as $path ) {
			$this->assertContains( $path, $paths, $path );
		}
	}

	public function test_every_admin_route_is_guarded_by_the_capability_check() {
		$GLOBALS['eaa_f']['routes'] = array();
		Imagint_REST_API::register_routes();
		$this->assertNotEmpty( $GLOBALS['eaa_f']['routes'] );
		foreach ( $GLOBALS['eaa_f']['routes'] as $r ) {
			$this->assertSame( array( 'Imagint_REST_API', 'can_manage' ), $r[2]['permission_callback'], $r[1] . ' ' . $r[2]['methods'] );
		}
	}

	public function test_changing_things_never_uses_get() {
		$GLOBALS['eaa_f']['routes'] = array();
		Imagint_REST_API::register_routes();
		foreach ( $GLOBALS['eaa_f']['routes'] as $r ) {
			if ( preg_match( '#^/(widgets|extensions)/\(#', $r[1] ) || preg_match( '#/(reset)$#', $r[1] ) || in_array( $r[1], array( '/import', '/cache/loop', '/cache/css' ), true ) ) {
				$this->assertSame( 'POST', $r[2]['methods'], $r[1] );
			}
		}
	}

	public function test_an_administrator_is_let_in() {
		$this->assertTrue( Imagint_REST_API::can_manage() );
	}

	public function test_a_logged_in_user_without_the_capability_gets_403_and_a_visitor_401() {
		$GLOBALS['eaa_f']['caps'] = array();

		$GLOBALS['eaa_f']['logged_in'] = true;
		$e                             = Imagint_REST_API::can_manage();
		$this->assertInstanceOf( WP_Error::class, $e );
		$this->assertSame( 403, $e->get_error_data()['status'] );

		$GLOBALS['eaa_f']['logged_in'] = false;
		$this->assertSame( 401, Imagint_REST_API::can_manage()->get_error_data()['status'] );
	}

	public function test_the_capability_can_be_changed_with_a_filter() {
		$GLOBALS['eaa_f']['caps']                          = array( 'manage_options' => false, 'edit_pages' => true );
		$GLOBALS['eaa_f']['filters']['imagint_rest_capability'] = 'edit_pages';
		$this->assertTrue( Imagint_REST_API::can_manage() );
	}

	public function test_the_whole_api_can_be_switched_off_even_for_an_administrator() {
		$GLOBALS['eaa_f']['filters']['imagint_rest_enabled'] = false;
		$e                                                   = Imagint_REST_API::can_manage();
		$this->assertInstanceOf( WP_Error::class, $e );
		$this->assertSame( 'imagint_rest_disabled', $e->get_error_code() );
	}

	public function test_callbacks_return_the_service_result_and_pass_errors_on() {
		$status = Imagint_REST_API::get_status();
		$this->assertSame( ELEMENTOR_ADDON_VERSION, $status['version'] );

		$ok = Imagint_REST_API::set_widget( new EaaRequest( array( 'slug' => 'alpha-widget', 'enabled' => false ) ) );
		$this->assertTrue( $ok['changed'] );

		$err = Imagint_REST_API::set_widget( new EaaRequest( array( 'slug' => 'nope', 'enabled' => false ) ) );
		$this->assertInstanceOf( WP_Error::class, $err );
	}

	public function test_settings_must_be_an_object() {
		$e = Imagint_REST_API::update_settings( new EaaRequest( array( 'settings' => 'pt_enabled=yes' ) ) );
		$this->assertInstanceOf( WP_Error::class, $e );
		$this->assertSame( 400, $e->get_error_data()['status'] );

		$r = Imagint_REST_API::update_settings( new EaaRequest( array( 'settings' => array( 'pl_enabled' => 'yes' ) ) ) );
		$this->assertSame( array( 'pl_enabled' => 'yes' ), $r['updated'] );
	}
}
