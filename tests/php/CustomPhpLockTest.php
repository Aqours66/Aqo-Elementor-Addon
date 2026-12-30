<?php
use PHPUnit\Framework\TestCase;

/**
 * DISALLOW_FILE_EDIT stops PHP snippets being written.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CustomPhpLockTest extends TestCase {

	public function test_php_snippets_cannot_be_written_when_file_editing_is_off() {
		define( 'DISALLOW_FILE_EDIT', true );
		eval( '
			function wp_parse_args( $a, $b ) { return array_merge( $b, $a ); }
			function get_post_meta() { return "php"; }
			function wp_is_file_mod_allowed() { return true; }
		' );
		$dir = dirname( __DIR__, 2 ) . '/extensions/custom-js/';
		require_once $dir . 'trait-custom-js-data.php';
		require_once $dir . 'trait-custom-js-php.php';
		eval( 'class Lock_Probe { use ' . $this->trait_in( $dir . 'trait-custom-js-data.php' ) . ', ' . $this->trait_in( $dir . 'trait-custom-js-php.php' ) . '; }' );

		// Both return before any post is written (wp_insert_post does not exist here).
		$this->assertSame( 0, Lock_Probe::save_snippet( 0, array( 'type' => 'php' ) ) );
		$this->assertSame( 0, Lock_Probe::save_snippet( 7, array( 'type' => 'js' ) ), 'A PHP snippet cannot be overwritten as JS.' );
	}

	private function trait_in( $file ) {
		preg_match( '/^\s*trait\s+(\w+)/m', file_get_contents( $file ), $m );
		preg_match( '/^namespace\s+([\w\\\\]+);/m', file_get_contents( $file ), $n );
		return ( $n ? '\\' . $n[1] . '\\' : '' ) . $m[1];
	}
}
