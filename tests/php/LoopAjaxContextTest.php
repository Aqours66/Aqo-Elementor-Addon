<?php
use PHPUnit\Framework\TestCase;

/**
 * Loop AJAX: the page a loop sits on (ctx) must be readable by the visitor, so a draft, private or
 * password-protected post cannot be used to read what it is tagged with.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class LoopAjaxContextTest extends TestCase {

	protected function setUp(): void {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', sys_get_temp_dir() . '/' );
		}
		$GLOBALS['lac_posts']    = array();
		$GLOBALS['lac_can_read'] = false;
		if ( ! function_exists( 'get_post' ) ) {
			function get_post( $id ) {
				return isset( $GLOBALS['lac_posts'][ $id ] ) ? (object) $GLOBALS['lac_posts'][ $id ] : null;
			}
			function post_password_required( $post ) {
				return ! empty( $post->protected );
			}
			function current_user_can( $cap, $id = 0 ) {
				return $GLOBALS['lac_can_read'];
			}
		}
		require_once dirname( __DIR__, 2 ) . '/includes/class-loop-ajax.php';
	}

	private function class_name() {
		return class_exists( 'Imagint_Loop_Ajax' ) ? 'Imagint_Loop_Ajax' : 'Loop_Ajax';
	}

	public function test_published_post_is_readable() {
		$GLOBALS['lac_posts'][5] = array( 'post_status' => 'publish' );
		$c = $this->class_name();
		$this->assertTrue( $c::ctx_is_readable( 5 ) );
	}

	public function test_missing_post_is_not_readable() {
		$c = $this->class_name();
		$this->assertFalse( $c::ctx_is_readable( 99 ) );
	}

	public function test_password_protected_post_is_not_readable() {
		$GLOBALS['lac_posts'][6] = array( 'post_status' => 'publish', 'protected' => true );
		$c = $this->class_name();
		$this->assertFalse( $c::ctx_is_readable( 6 ) );
	}

	public function test_draft_is_hidden_from_visitors_but_open_to_those_who_can_read_it() {
		$GLOBALS['lac_posts'][7] = array( 'post_status' => 'draft' );
		$c = $this->class_name();
		$this->assertFalse( $c::ctx_is_readable( 7 ) );
		$GLOBALS['lac_can_read'] = true;
		$this->assertTrue( $c::ctx_is_readable( 7 ) );
	}
}
