<?php
/**
 * Social login: who is allowed into which account.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */

use PHPUnit\Framework\TestCase;

class SocialLoginTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/social-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-social-login.php';
		$GLOBALS['social'] = array( 'by_meta' => array(), 'by_email' => null, 'staff' => false, 'linked' => array() );
		eaa_stub_reset();
		$GLOBALS['eaa_stub']['settings']['social_autolink'] = '';
	}

	private function google( array $extra = array() ) {
		return Imagint_Social_Login::profile( 'google', array_merge( array( 'sub' => '42', 'email' => 'a@gmail.com', 'email_verified' => true ), $extra ) );
	}

	public function test_unverified_google_email_is_ignored() {
		$this->assertSame( '', $this->google( array( 'email_verified' => false ) )['email'] );
	}

	public function test_only_gmail_and_workspace_are_trusted() {
		$this->assertTrue( $this->google()['trusted'] );
		$this->assertTrue( $this->google( array( 'email' => 'a@firm.com', 'hd' => 'firm.com' ) )['trusted'] );
		$this->assertFalse( $this->google( array( 'email' => 'a@firm.com' ) )['trusted'] );
		$this->assertFalse( Imagint_Social_Login::profile( 'facebook', array( 'id' => '1', 'email' => 'a@gmail.com' ) )['trusted'] );
	}

	public function test_existing_email_is_not_taken_over() {
		$GLOBALS['social']['by_email'] = (object) array( 'ID' => 5 );
		$this->assertSame( 'exists', Imagint_Social_Login::resolve_user( 'google', $this->google() ) );
		$this->assertSame( array(), $GLOBALS['social']['linked'] );
	}

	public function test_autolink_connects_trusted_email_when_switched_on() {
		$GLOBALS['social']['by_email'] = (object) array( 'ID' => 5 );
		$GLOBALS['eaa_stub']['settings']['social_autolink'] = 'yes';
		$this->assertSame( 5, Imagint_Social_Login::resolve_user( 'google', $this->google() )->ID );
		$this->assertSame( array( 5 ), $GLOBALS['social']['linked'] );
	}

	public function test_staff_are_refused_even_when_connected() {
		$GLOBALS['social']['staff']   = true;
		$GLOBALS['social']['by_meta'] = array( (object) array( 'ID' => 1 ) );
		$this->assertSame( 'staff', Imagint_Social_Login::resolve_user( 'google', $this->google() ) );
	}

	public function test_signed_cookie_rejects_changes_and_expiry() {
		$value = Imagint_Social_Login::sign( array( 'a' => 1 ), 60 );
		$this->assertSame( 1, Imagint_Social_Login::unsign( $value )['a'] );
		$this->assertNull( Imagint_Social_Login::unsign( 'x' . $value ) );
		$this->assertNull( Imagint_Social_Login::unsign( Imagint_Social_Login::sign( array(), -1 ) ) );
	}
}
