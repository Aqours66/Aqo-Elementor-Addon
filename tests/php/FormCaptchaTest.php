<?php
use PHPUnit\Framework\TestCase;

/**
 * Form captcha (reCAPTCHA v2 / v3, Cloudflare Turnstile, hCaptcha): the server check that decides
 * whether a submission is accepted.
 *
 * The call to the provider is faked (tests/php/shop-stubs.php keeps the request so it can be checked),
 * so no network is used. What matters most here is that every failure answers "no": a broken answer,
 * a timeout, a low score or a token for another action must never let a bot through.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class FormCaptchaTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/shop-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/form/class-form-captcha.php';
		eaa_stub_reset();
		eaa_s_reset();
	}

	/** Saved keys (Imagint Addons > Settings). */
	private static function keys( array $settings ) {
		$GLOBALS['eaa_stub']['settings'] = $settings;
	}

	private static function call_count() {
		return count( $GLOBALS['eaa_s']['http']['calls'] );
	}

	private static function last_call() {
		return end( $GLOBALS['eaa_s']['http']['calls'] );
	}

	/* ================================================================
	 * Providers and keys
	 * ============================================================== */

	public function test_the_four_providers() {
		$this->assertSame( array( 'v2', 'v3', 'turnstile', 'hcaptcha' ), Imagint_Form_Captcha::providers() );
		$this->assertTrue( Imagint_Form_Captcha::is_provider( 'turnstile' ) );
		$this->assertFalse( Imagint_Form_Captcha::is_provider( '' ), 'no captcha chosen' );
		$this->assertFalse( Imagint_Form_Captcha::is_provider( 'recaptcha' ) );
		$this->assertFalse( Imagint_Form_Captcha::is_provider( 'V2' ), 'names are exact' );
	}

	public function test_only_the_providers_that_draw_a_box_have_one() {
		$this->assertTrue( Imagint_Form_Captcha::has_box( 'v2' ) );
		$this->assertTrue( Imagint_Form_Captcha::has_box( 'turnstile' ) );
		$this->assertTrue( Imagint_Form_Captcha::has_box( 'hcaptcha' ) );
		$this->assertFalse( Imagint_Form_Captcha::has_box( 'v3' ), 'reCAPTCHA v3 is invisible' );
	}

	public function test_saved_keys_are_read_per_provider_and_trimmed() {
		self::keys(
			array(
				'recaptcha_v2_site'   => '  v2-site ',
				'recaptcha_v2_secret' => 'v2-secret',
				'recaptcha_v3_site'   => 'v3-site',
				'turnstile_secret'    => 'ts-secret',
				'hcaptcha_site'       => 'hc-site',
			)
		);
		$this->assertSame( 'v2-site', Imagint_Form_Captcha::key( 'v2', 'site' ) );
		$this->assertSame( 'v2-secret', Imagint_Form_Captcha::key( 'v2', 'secret' ) );
		$this->assertSame( 'v3-site', Imagint_Form_Captcha::key( 'v3', 'site' ) );
		$this->assertSame( '', Imagint_Form_Captcha::key( 'v3', 'secret' ), 'the v2 key is never used for v3' );
		$this->assertSame( 'ts-secret', Imagint_Form_Captcha::key( 'turnstile', 'secret' ) );
		$this->assertSame( 'hc-site', Imagint_Form_Captcha::key( 'hcaptcha', 'site' ) );
	}

	public function test_a_key_in_wp_config_wins_over_the_saved_one() {
		define( 'IMAGINT_TURNSTILE_SECRET_KEY', ' from-config ' );
		self::keys( array( 'turnstile_secret' => 'saved' ) );
		$this->assertSame( 'from-config', Imagint_Form_Captcha::key( 'turnstile', 'secret' ) );
	}

	public function test_an_empty_wp_config_constant_does_not_hide_the_saved_key() {
		define( 'IMAGINT_HCAPTCHA_SECRET_KEY', '' );
		self::keys( array( 'hcaptcha_secret' => 'saved' ) );
		$this->assertSame( 'saved', Imagint_Form_Captcha::key( 'hcaptcha', 'secret' ) );
	}

	public function test_unknown_provider_or_kind_has_no_key() {
		self::keys( array( 'recaptcha_v2_secret' => 'x' ) );
		$this->assertSame( '', Imagint_Form_Captcha::key( 'nope', 'secret' ) );
		$this->assertSame( '', Imagint_Form_Captcha::key( 'v2', 'public' ) );
		$this->assertNull( Imagint_Form_Captcha::names( 'nope' ) );
	}

	public function test_a_provider_is_configured_only_with_both_keys() {
		self::keys(
			array(
				'recaptcha_v2_site'   => 'a',
				'recaptcha_v2_secret' => 'b',
				'recaptcha_v3_site'   => 'a',
				'turnstile_secret'    => 'b',
			)
		);
		$this->assertTrue( Imagint_Form_Captcha::is_configured( 'v2' ) );
		$this->assertFalse( Imagint_Form_Captcha::is_configured( 'v3' ), 'site key only' );
		$this->assertFalse( Imagint_Form_Captcha::is_configured( 'turnstile' ), 'secret key only' );
		$this->assertFalse( Imagint_Form_Captcha::is_configured( 'hcaptcha' ), 'nothing' );
		$this->assertFalse( Imagint_Form_Captcha::is_configured( 'bogus' ) );
	}

	/* ================================================================
	 * verify(): what is sent
	 * ============================================================== */

	public function test_recaptcha_v2_sends_the_secret_and_the_trimmed_token_to_google() {
		self::keys( array( 'recaptcha_v2_secret' => 'sec' ) );
		eaa_s_http( 200, array( 'success' => true ) );

		$this->assertTrue( Imagint_Form_Captcha::verify( 'v2', '  tok123  ' ) );

		$call = self::last_call();
		$this->assertSame( Imagint_Form_Captcha::VERIFY_URL, $call['url'] );
		$this->assertSame( array( 'secret' => 'sec', 'response' => 'tok123' ), $call['args']['body'] );
		$this->assertSame( 8, $call['args']['timeout'], 'a slow provider must not hang the form for long' );
	}

	public function test_turnstile_goes_to_cloudflare_and_hcaptcha_to_hcaptcha_with_its_site_key() {
		self::keys( array( 'turnstile_secret' => 'ts', 'hcaptcha_secret' => 'hc', 'hcaptcha_site' => 'hc-site' ) );
		eaa_s_http( 200, array( 'success' => true ) );

		$this->assertTrue( Imagint_Form_Captcha::verify( 'turnstile', 'tok' ) );
		$this->assertSame( Imagint_Form_Captcha::VERIFY_URL_TURNSTILE, self::last_call()['url'] );
		$this->assertArrayNotHasKey( 'sitekey', self::last_call()['args']['body'] );

		$this->assertTrue( Imagint_Form_Captcha::verify( 'hcaptcha', 'tok' ) );
		$this->assertSame( Imagint_Form_Captcha::VERIFY_URL_HCAPTCHA, self::last_call()['url'] );
		$this->assertSame( 'hc-site', self::last_call()['args']['body']['sitekey'], 'hCaptcha rejects a token made for another site key' );
	}

	/* ================================================================
	 * verify(): refused before asking the provider
	 * ============================================================== */

	public function test_nothing_is_sent_for_an_unknown_provider_a_missing_secret_or_a_bad_token() {
		self::keys( array( 'recaptcha_v2_secret' => 'sec' ) );
		eaa_s_http( 200, array( 'success' => true ) );

		$this->assertFalse( Imagint_Form_Captcha::verify( 'nope', 'tok' ) );
		$this->assertFalse( Imagint_Form_Captcha::verify( 'v3', 'tok' ), 'no secret saved for v3' );
		$this->assertFalse( Imagint_Form_Captcha::verify( 'v2', '' ) );
		$this->assertFalse( Imagint_Form_Captcha::verify( 'v2', "  \n " ) );
		$this->assertFalse( Imagint_Form_Captcha::verify( 'v2', array( 'tok' ) ), 'a token sent as a list' );
		$this->assertFalse( Imagint_Form_Captcha::verify( 'v2', null ) );
		$this->assertFalse( Imagint_Form_Captcha::verify( 'v2', str_repeat( 'a', 4097 ) ), 'far longer than any real token' );
		$this->assertSame( 0, self::call_count() );

		$this->assertTrue( Imagint_Form_Captcha::verify( 'v2', str_repeat( 'a', 4096 ) ), 'the longest allowed' );
		$this->assertSame( 1, self::call_count() );
	}

	/* ================================================================
	 * verify(): the provider's answer
	 * ============================================================== */

	public function bad_answers() {
		return array(
			'could not connect'        => array( 'error' ),
			'server error'             => array( 500, '{"success":true}' ),
			'not found'                => array( 404, '{"success":true}' ),
			'not json'                 => array( 200, '<html>oops</html>' ),
			'json but not an object'   => array( 200, '"success"' ),
			'empty list'               => array( 200, '[]' ),
			'success is false'         => array( 200, '{"success":false,"error-codes":["invalid-input-response"]}' ),
			'success is missing'       => array( 200, '{"score":0.9}' ),
			'success is 0'             => array( 200, '{"success":0}' ),
		);
	}

	/**
	 * @dataProvider bad_answers
	 */
	public function test_any_answer_that_is_not_a_clear_yes_is_a_no( $code, $body = '' ) {
		self::keys( array( 'recaptcha_v2_secret' => 'sec' ) );
		if ( 'error' === $code ) {
			$GLOBALS['eaa_s']['http']['response'] = new WP_Error( 'http_request_failed', 'timeout' );
		} else {
			eaa_s_http( $code, $body );
		}
		$this->assertFalse( Imagint_Form_Captcha::verify( 'v2', 'tok' ) );
	}

	public function test_a_score_does_not_matter_for_the_box_providers() {
		self::keys( array( 'recaptcha_v2_secret' => 'sec' ) );
		eaa_s_http( 200, array( 'success' => true, 'score' => 0.1 ) );
		$this->assertTrue( Imagint_Form_Captcha::verify( 'v2', 'tok' ) );
	}

	/* ================================================================
	 * reCAPTCHA v3: score and action
	 * ============================================================== */

	public function v3_cases() {
		return array(
			'good score'                    => array( array( 'success' => true, 'score' => 0.9, 'action' => 'imagint_form' ), 0.5, true ),
			'exactly the minimum'           => array( array( 'success' => true, 'score' => 0.5, 'action' => 'imagint_form' ), 0.5, true ),
			'just below the minimum'        => array( array( 'success' => true, 'score' => 0.49, 'action' => 'imagint_form' ), 0.5, false ),
			'bot score'                     => array( array( 'success' => true, 'score' => 0.1, 'action' => 'imagint_form' ), 0.5, false ),
			'stricter minimum, not met'     => array( array( 'success' => true, 'score' => 0.6, 'action' => 'imagint_form' ), 0.7, false ),
			'stricter minimum, met'         => array( array( 'success' => true, 'score' => 0.8, 'action' => 'imagint_form' ), 0.7, true ),
			'no score in the answer'        => array( array( 'success' => true, 'action' => 'imagint_form' ), 0.5, false ),
			'token made for another action' => array( array( 'success' => true, 'score' => 0.9, 'action' => 'login' ), 0.5, false ),
			'success is false'              => array( array( 'success' => false, 'score' => 0.9, 'action' => 'imagint_form' ), 0.5, false ),
		);
	}

	/**
	 * @dataProvider v3_cases
	 */
	public function test_v3_checks_the_score_and_the_action( array $answer, $min, $expected ) {
		self::keys( array( 'recaptcha_v3_secret' => 'sec' ) );
		eaa_s_http( 200, $answer );
		$this->assertSame( $expected, Imagint_Form_Captcha::verify( 'v3', 'tok', $min ) );
	}

	public function test_v3_asks_for_a_score_of_half_and_the_form_action_unless_told_otherwise() {
		self::keys( array( 'recaptcha_v3_secret' => 'sec' ) );

		eaa_s_http( 200, array( 'success' => true, 'score' => 0.5, 'action' => 'imagint_form' ) );
		$this->assertTrue( Imagint_Form_Captcha::verify( 'v3', 'tok' ), 'defaults: 0.5 and imagint_form (what form.js asks Google for)' );

		eaa_s_http( 200, array( 'success' => true, 'score' => 0.9, 'action' => 'contact' ) );
		$this->assertFalse( Imagint_Form_Captcha::verify( 'v3', 'tok' ) );
		$this->assertTrue( Imagint_Form_Captcha::verify( 'v3', 'tok', 0.5, 'contact' ) );
	}

	public function test_the_score_is_not_checked_for_turnstile_or_hcaptcha() {
		self::keys( array( 'turnstile_secret' => 'ts', 'hcaptcha_secret' => 'hc', 'hcaptcha_site' => 's' ) );
		eaa_s_http( 200, array( 'success' => true, 'score' => 0.0, 'action' => 'whatever' ) );
		$this->assertTrue( Imagint_Form_Captcha::verify( 'turnstile', 'tok' ) );
		$this->assertTrue( Imagint_Form_Captcha::verify( 'hcaptcha', 'tok' ) );
	}
}
