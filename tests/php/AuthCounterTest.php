<?php
use PHPUnit\Framework\TestCase;

/**
 * The login attempt counter adds one per request in a single step.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class AuthCounterTest extends TestCase {

	public function test_each_attempt_is_counted_in_one_step() {
		require_once __DIR__ . '/feature-stubs.php';
		function wp_using_ext_object_cache() {
			return true;
		}
		function wp_cache_add( $k, $v ) {
			$GLOBALS['c'] = isset( $GLOBALS['c'][ $k ] ) ? $GLOBALS['c'] : array( $k => $v );
		}
		function wp_cache_incr( $k ) {
			return ++$GLOBALS['c'][ $k ];
		}
		require_once dirname( __DIR__, 2 ) . '/includes/class-auth.php';

		$seen = array();
		for ( $i = 0; $i < 9; $i++ ) {
			$seen[] = Imagint_Auth::count_attempt( 'k', 600 );
		}
		$this->assertSame( range( 1, 9 ), $seen );
	}
}
