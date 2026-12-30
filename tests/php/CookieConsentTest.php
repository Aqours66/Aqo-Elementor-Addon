<?php
use PHPUnit\Framework\TestCase;

/**
 * Cookie consent: the data side. Which categories are asked, the settings sent to the script,
 * how pasted scripts are cleaned and held back, and that nothing from a setting can break out
 * of the page.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CookieConsentTest extends TestCase {

	protected function setUp(): void {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', __DIR__ . '/' );
		}
		if ( ! function_exists( '__' ) ) {
			function __( $text ) {
				return $text;
			}
		}
		if ( ! function_exists( 'apply_filters' ) ) {
			function apply_filters( $hook, $value ) {
				return isset( $GLOBALS['eaa_cc_filter'][ $hook ] ) ? call_user_func( $GLOBALS['eaa_cc_filter'][ $hook ], $value ) : $value;
			}
		}
		if ( ! function_exists( 'wp_json_encode' ) ) {
			function wp_json_encode( $data, $flags = 0 ) {
				return json_encode( $data, $flags );
			}
		}
		if ( ! function_exists( 'sanitize_hex_color' ) ) {
			function sanitize_hex_color( $color ) {
				return preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', (string) $color ) ? $color : '';
			}
		}
		unset( $GLOBALS['eaa_cc_filter'] );
		require_once dirname( __DIR__, 2 ) . '/includes/class-cookie-consent.php';
	}

	private function on( $extra = array() ) {
		return array_merge(
			array(
				'cc_cat_preferences' => '',
				'cc_cat_analytics'   => 'yes',
				'cc_cat_marketing'   => 'yes',
			),
			$extra
		);
	}

	public function test_only_the_categories_that_are_switched_on_are_asked() {
		$this->assertSame( array( 'analytics', 'marketing' ), array_keys( Imagint_Cookie_Consent::categories( $this->on() ) ) );
		$this->assertSame( array( 'preferences' ), array_keys( Imagint_Cookie_Consent::categories( $this->on( array( 'cc_cat_preferences' => 'yes', 'cc_cat_analytics' => '', 'cc_cat_marketing' => '' ) ) ) ) );
		$this->assertSame( array(), Imagint_Cookie_Consent::categories( array() ) );
	}

	public function test_a_filter_can_change_the_categories() {
		$GLOBALS['eaa_cc_filter']['imagint_cookie_consent_categories'] = function ( $cats ) {
			unset( $cats['marketing'] );
			return $cats;
		};
		$this->assertSame( array( 'analytics' ), array_keys( Imagint_Cookie_Consent::categories( $this->on() ) ) );
	}

	public function test_empty_texts_use_the_defaults_and_filled_ones_win() {
		$t = Imagint_Cookie_Consent::strings( array() );
		$this->assertSame( 'We value your privacy', $t['title'] );
		$this->assertSame( 'Accept all', $t['accept'] );
		$this->assertSame( 'Reject all', $t['reject'] );

		$t = Imagint_Cookie_Consent::strings( array( 'cc_title' => 'Privasi', 'cc_accept_label' => 'Terima semua', 'cc_policy_url' => 'https://example.test/privacy/' ) );
		$this->assertSame( 'Privasi', $t['title'] );
		$this->assertSame( 'Terima semua', $t['accept'] );
		$this->assertSame( 'Reject all', $t['reject'] );
		$this->assertSame( 'https://example.test/privacy/', $t['policyUrl'] );
	}

	public function test_the_privacy_page_is_the_policy_link_when_none_is_set() {
		if ( ! function_exists( 'get_privacy_policy_url' ) ) {
			function get_privacy_policy_url() {
				return 'https://example.test/privacy-policy/';
			}
		}
		$this->assertSame( 'https://example.test/privacy-policy/', Imagint_Cookie_Consent::strings( array() )['policyUrl'] );
		$this->assertSame( 'https://example.test/own/', Imagint_Cookie_Consent::strings( array( 'cc_policy_url' => 'https://example.test/own/' ) )['policyUrl'] );
	}

	public function test_days_stay_between_a_month_and_just_over_a_year() {
		$this->assertSame( 180, Imagint_Cookie_Consent::days( array() ) );
		$this->assertSame( 30, Imagint_Cookie_Consent::days( array( 'cc_days' => 1 ) ) );
		$this->assertSame( 395, Imagint_Cookie_Consent::days( array( 'cc_days' => 9999 ) ) );
		$this->assertSame( 180, Imagint_Cookie_Consent::days( array( 'cc_days' => 'abc' ) ) );
	}

	public function test_the_version_changes_with_the_setting_and_with_the_categories() {
		$a = Imagint_Cookie_Consent::version( $this->on( array( 'cc_version' => '1' ) ) );
		$b = Imagint_Cookie_Consent::version( $this->on( array( 'cc_version' => '2' ) ) );
		$c = Imagint_Cookie_Consent::version( $this->on( array( 'cc_version' => '1', 'cc_cat_marketing' => '' ) ) );
		$this->assertNotSame( $a, $b, 'a new version asks everyone again' );
		$this->assertNotSame( $a, $c, 'a new category asks everyone again' );
		$this->assertSame( $a, Imagint_Cookie_Consent::version( $this->on( array( 'cc_version' => '1' ) ) ), 'stable otherwise' );
		$this->assertMatchesRegularExpression( '/^[A-Za-z0-9._\-]+$/', Imagint_Cookie_Consent::version( $this->on( array( 'cc_version' => '<b>"x"' ) ) ) );
	}

	public function test_the_config_for_the_script() {
		$cfg = Imagint_Cookie_Consent::config( $this->on( array( 'cc_layout' => 'modal', 'cc_fab_pos' => 'right' ) ) );
		$this->assertSame( 'imagint_consent', $cfg['name'] );
		$this->assertSame( 'modal', $cfg['layout'] );
		$this->assertSame( 'right', $cfg['fabPos'] );
		$this->assertTrue( $cfg['reject'], 'Reject all is on unless switched off' );
		$this->assertTrue( $cfg['gcm'] );
		$this->assertSame( array( 'analytics', 'marketing' ), array_column( $cfg['cats'], 'id' ) );

		$off = Imagint_Cookie_Consent::config( $this->on( array( 'cc_reject' => '', 'cc_gcm' => '', 'cc_fab' => '', 'cc_layout' => 'sideways' ) ) );
		$this->assertFalse( $off['reject'] );
		$this->assertFalse( $off['gcm'] );
		$this->assertFalse( $off['fab'] );
		$this->assertSame( 'bar-bottom', $off['layout'], 'an unknown layout falls back' );
	}

	public function test_json_cannot_close_the_script_tag() {
		$json = Imagint_Cookie_Consent::json( array( 'title' => '</script><script>alert(1)</script>', 'q' => '"\'&' ) );
		$this->assertStringNotContainsString( '</script>', $json );
		$this->assertStringNotContainsString( '<', $json );
		$this->assertSame( '</script><script>alert(1)</script>', json_decode( $json, true )['title'], 'and it still reads back the same' );
	}

	public function test_css_variables_keep_only_valid_colours_and_a_bounded_radius() {
		$css = Imagint_Cookie_Consent::css_vars( array( 'cc_bg' => '#fafafa', 'cc_text' => 'red;}body{display:none', 'cc_radius' => 999 ) );
		$this->assertStringContainsString( '--imagint-cc-bg:#fafafa', $css );
		$this->assertStringContainsString( '--imagint-cc-text:#1f2937', $css, 'a bad colour falls back' );
		$this->assertStringContainsString( '--imagint-cc-radius:40px', $css );
		$this->assertStringNotContainsString( 'display:none', $css );
		$this->assertStringContainsString( '--imagint-cc-accent:#111827', Imagint_Cookie_Consent::css_vars( array() ) );
	}

	public function test_only_script_tags_are_kept_from_pasted_code() {
		$raw = "<!-- GA -->\n<script async src=\"https://www.googletagmanager.com/gtag/js?id=G-1\"></script>\n"
			. "<script>window.dataLayer=1;</script>\n<noscript><img src=\"https://x.test/p.gif\"></noscript><style>body{}</style>";
		$clean = Imagint_Cookie_Consent::clean_scripts( $raw );
		$this->assertSame( 2, substr_count( $clean, '<script' ) );
		$this->assertStringNotContainsString( 'noscript', $clean );
		$this->assertStringNotContainsString( '<style', $clean );
		$this->assertStringNotContainsString( 'GA', $clean );
		$this->assertSame( '', Imagint_Cookie_Consent::clean_scripts( 'just text' ) );
		$this->assertSame( '', Imagint_Cookie_Consent::clean_scripts( array( 'x' ) ) );
		$this->assertSame( '', Imagint_Cookie_Consent::clean_scripts( '<script>' . str_repeat( 'a', 21000 ) . '</script>' ), 'too long to be a tracking snippet' );
	}

	public function test_a_held_back_script_is_inert_and_tagged_with_its_category() {
		$out = Imagint_Cookie_Consent::gate_scripts( '<script async src="https://t.test/a.js"></script><script type="module" data-imagint-consent="marketing">var a=1;</script>', 'analytics' );
		$this->assertSame( 2, substr_count( $out, 'type="text/plain"' ) );
		$this->assertSame( 2, substr_count( $out, 'data-imagint-consent="analytics"' ) );
		$this->assertStringNotContainsString( 'type="module"', $out, 'the old type is replaced' );
		$this->assertStringNotContainsString( 'data-imagint-consent="marketing"', $out );
		$this->assertStringContainsString( 'async src="https://t.test/a.js"', $out );
		$this->assertStringContainsString( 'var a=1;', $out );
	}

	public function test_the_category_name_cannot_carry_markup() {
		$out = Imagint_Cookie_Consent::gate_scripts( '<script>1</script>', 'x"><img src=x>' );
		$this->assertStringNotContainsString( '<img', $out );
		$this->assertMatchesRegularExpression( '/data-imagint-consent="[a-z_]*"/', $out );
	}
}
