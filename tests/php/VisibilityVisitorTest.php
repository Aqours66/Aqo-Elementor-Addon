<?php
/**
 * Conditional Visibility: the first visit / returning and traffic source rules.
 */

use PHPUnit\Framework\TestCase;

class VisibilityVisitorTest extends TestCase {

	public static function setUpBeforeClass(): void {
		foreach ( array( 'add_action', 'add_filter' ) as $fn ) {
			if ( ! function_exists( $fn ) ) {
				eval( "function $fn() {}" ); // phpcs:ignore Squiz.PHP.Eval
			}
		}
		if ( ! function_exists( 'current_user_can' ) ) {
			eval( 'function current_user_can() { return false; }' ); // phpcs:ignore Squiz.PHP.Eval
		}
		if ( ! function_exists( 'wp_unslash' ) ) {
			eval( 'function wp_unslash( $v ) { return $v; }' ); // phpcs:ignore Squiz.PHP.Eval
		}
		require_once dirname( __DIR__, 2 ) . '/extensions/extend-conditional-visibility.php';
	}

	protected function setUp(): void {
		$_GET    = array();
		$_COOKIE = array();
	}

	private function check( $method, array $rule ) {
		$m = new ReflectionMethod( 'Imagint_Extend_Conditional_Visibility', $method );
		$m->setAccessible( true );
		return $m->invoke( new Imagint_Extend_Conditional_Visibility(), $rule );
	}

	public function test_first_visit_and_returning() {
		$returning = array( 'visit_state' => 'returning' );
		$this->assertFalse( $this->check( 'rule_visit', $returning ), 'no cookies yet' );

		$_COOKIE = array( 'imagint_seen' => '1', 'imagint_new' => '1' );
		$this->assertFalse( $this->check( 'rule_visit', $returning ), 'still the first visit' );

		unset( $_COOKIE['imagint_new'] );
		$this->assertTrue( $this->check( 'rule_visit', $returning ) );
		$this->assertFalse( $this->check( 'rule_visit', array( 'visit_state' => 'first' ) ) );
	}

	public function test_traffic_source_from_link_and_cookie() {
		$rule = array( 'param_operator' => 'equals', 'param_value' => 'facebook, news letter' );
		$this->assertFalse( $this->check( 'rule_utm_source', $rule ) );

		$_COOKIE['imagint_utm'] = 'news%20letter';
		$this->assertTrue( $this->check( 'rule_utm_source', $rule ) );
		$this->assertFalse( $this->check( 'rule_utm_source', $rule + array( 'utm_memory' => 'page' ) ) );

		$_GET['utm_source'] = 'google';
		$this->assertFalse( $this->check( 'rule_utm_source', $rule ), 'the link wins over the cookie' );
	}
}
