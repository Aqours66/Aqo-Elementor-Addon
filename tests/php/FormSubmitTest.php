<?php
use PHPUnit\Framework\TestCase;

/**
 * A whole form submission through handle(), run by form-submit-runner.php.
 */
class FormSubmitTest extends TestCase {

	private function run_case( $case ) {
		$out   = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/form-submit-runner.php' ) . ' ' . $case . ' 2>&1' );
		$trace = json_decode( (string) substr( (string) strrchr( (string) $out, "\n" ), 3 ), true );
		$this->assertIsArray( $trace, (string) $out );
		return $trace;
	}

	private function names( array $trace ) {
		return array_column( $trace, 0 );
	}

	public function test_valid_submission_is_mailed_answered_and_saved() {
		$trace = $this->run_case( 'ok' );
		$this->assertSame( array( 'rate', 'mail', 'mail', 'insert' ), array_slice( $this->names( $trace ), 0, 4 ) );
		$this->assertStringNotContainsString( 'forged', $trace[1][1][2] );
		$this->assertStringNotContainsString( 'Hacked', $trace[1][1][2] );
	}

	public function test_invalid_fields_stop_everything() {
		$trace = $this->run_case( 'invalid' );
		$this->assertSame( array( 'error' ), $this->names( $trace ) );
		$this->assertSame( 422, $trace[0][1][0] );
		$this->assertCount( 9, $trace[0][1][1]['errors'] );
	}

	public function test_honeypot_and_rate_limit_send_nothing() {
		$this->assertSame( array( 'success' ), $this->names( $this->run_case( 'honeypot' ) ) );
		$this->assertSame( array( 'error' ), $this->names( $this->run_case( 'limited' ) ) );
	}

	public function test_nothing_mailed_or_saved_is_an_error() {
		$trace = $this->run_case( 'mailfail' );
		$this->assertSame( 500, end( $trace )[1][0] );
	}
}
