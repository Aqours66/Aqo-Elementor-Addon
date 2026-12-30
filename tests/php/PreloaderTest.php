<?php
use PHPUnit\Framework\TestCase;

/**
 * Page Preloader, server side: when it runs, what the settings become, the head script and the markup
 * (every style and exit), and that nothing an administrator typed can break out of the page.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class PreloaderTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		require_once dirname( __DIR__, 2 ) . '/extensions/extend-preloader.php';
	}

	private function settings( array $s ) {
		$GLOBALS['eaa_stub']['settings'] = array_merge( array( 'pl_enabled' => 'yes' ), $s );
	}

	private function pl() {
		return new Imagint_Extend_Preloader();
	}

	private function head() {
		ob_start();
		$this->pl()->print_head_script();
		return ob_get_clean();
	}

	private function markup() {
		ob_start();
		$this->pl()->print_markup();
		return ob_get_clean();
	}

	public function test_it_hooks_into_the_head_the_body_and_the_assets() {
		$this->pl();
		$hooks = array();
		foreach ( $GLOBALS['eaa_f']['actions'] as $a ) {
			$hooks[ $a[0] ] = $a[2];
		}
		$this->assertSame( 0, $hooks['wp_head'], 'before the page transition script, which clears its flag' );
		$this->assertArrayHasKey( 'wp_body_open', $hooks );
		$this->assertArrayHasKey( 'wp_enqueue_scripts', $hooks );
	}

	public function test_nothing_is_printed_when_it_is_off() {
		$this->settings( array( 'pl_enabled' => '' ) );
		$this->assertSame( '', $this->head() );
		$this->assertSame( '', $this->markup() );
		$this->pl()->enqueue_assets();
		$this->assertSame( array(), $GLOBALS['eaa_f']['enqueued'] );
	}

	public function test_nothing_runs_in_the_admin_or_when_a_filter_says_no() {
		$this->settings( array() );
		$GLOBALS['eaa_f']['is_admin'] = true;
		$this->assertSame( '', $this->markup() );

		$GLOBALS['eaa_f']['is_admin']                           = false;
		$GLOBALS['eaa_f']['filters']['imagint_preloader_enabled'] = false;
		$this->assertSame( '', $this->markup() );
		$this->assertSame( '', $this->head() );
	}

	public function test_home_only_skips_inner_pages() {
		$this->settings( array( 'pl_scope' => 'home' ) );

		$GLOBALS['eaa_f']['front_page'] = true;
		$this->assertNotSame( '', $this->markup() );

		$GLOBALS['eaa_f']['front_page'] = false;
		$this->assertSame( '', $this->markup() );
		$this->assertSame( '', $this->head() );
	}

	public function test_the_head_script_adds_the_class_with_the_guards() {
		$this->settings( array() );
		$js = $this->head();

		$this->assertStringStartsWith( '<script>', $js );
		$this->assertStringContainsString( 'prefers-reduced-motion: reduce', $js, 'less motion: no cover' );
		$this->assertStringContainsString( 'sessionStorage.getItem("imagint_pt")', $js, 'arrived by a page transition: no cover' );
		$this->assertStringContainsString( 'd.classList.add("imagint-pl")', $js );
		$this->assertStringContainsString( 'true&&sessionStorage.getItem("imagint_pl")', $js, 'once per session is the default' );
		$this->assertStringContainsString( '7500', $js, 'the failsafe is the longest wait (6000) plus 1500' );
	}

	public function test_every_page_load_can_be_chosen() {
		$this->settings( array( 'pl_once' => '' ) );
		$this->assertStringContainsString( 'false&&sessionStorage.getItem("imagint_pl")', $this->head() );
	}

	public function test_the_failsafe_follows_the_longest_wait() {
		$this->settings( array( 'pl_max' => '3000' ) );
		$this->assertStringContainsString( '4500', $this->head() );
	}

	public function test_numbers_and_choices_stay_inside_their_limits() {
		$o = Imagint_Extend_Preloader::options( array( 'pl_enabled' => 'yes', 'pl_min' => 99999, 'pl_max' => 5, 'pl_size' => 1, 'pl_style' => 'confetti', 'pl_exit' => 'explode', 'pl_scope' => 'nowhere', 'pl_bg' => 'red', 'pl_color' => '#abc' ) );

		$this->assertSame( 5000, $o['min'] );
		$this->assertSame( 1000, $o['max'] );
		$this->assertSame( 24, $o['size'] );
		$this->assertSame( 'spinner', $o['style'] );
		$this->assertSame( 'fade', $o['exit'] );
		$this->assertSame( 'all', $o['scope'] );
		$this->assertSame( '#ffffff', $o['bg'], 'a colour that is not a colour falls back' );
		$this->assertSame( '#abc', $o['fg'] );
	}

	public function test_each_style_prints_its_own_animation() {
		$expect = array(
			'spinner' => 'imagint-pl-ring',
			'dots'    => 'imagint-pl-dots',
			'bar'     => 'imagint-pl-bar',
			'pulse'   => 'imagint-pl-pulse',
			'counter' => 'data-imagint-pl-count',
		);
		foreach ( $expect as $style => $needle ) {
			$this->settings( array( 'pl_style' => $style ) );
			$html = $this->markup();
			$this->assertStringContainsString( $needle, $html, $style );
			$this->assertStringContainsString( 'imagint-pl--' . $style, $html );
			$this->assertStringContainsString( 'id="imagint-preloader"', $html );
		}
	}

	public function test_the_curtain_exit_adds_two_panels_and_the_others_do_not() {
		$this->settings( array( 'pl_exit' => 'curtain' ) );
		$this->assertSame( 2, substr_count( $this->markup(), 'imagint-pl-panel ' ) );

		foreach ( array( 'fade', 'slide' ) as $exit ) {
			$this->settings( array( 'pl_exit' => $exit ) );
			$html = $this->markup();
			$this->assertStringNotContainsString( 'imagint-pl-panel', $html, $exit );
			$this->assertStringContainsString( 'imagint-pl-exit--' . $exit, $html );
		}
	}

	public function test_the_cover_can_be_read_by_a_screen_reader_and_the_animation_cannot() {
		$this->settings( array() );
		$html = $this->markup();
		$this->assertStringContainsString( 'role="status"', $html );
		$this->assertStringContainsString( 'imagint-pl-sr">Loading<', $html );
		$this->assertStringContainsString( 'imagint-pl-ring" aria-hidden="true"', $html );
	}

	public function test_colours_and_size_are_passed_as_css_variables() {
		$this->settings( array( 'pl_bg' => '#101010', 'pl_color' => '#ff0066', 'pl_size' => '96' ) );
		$html = $this->markup();
		$this->assertStringContainsString( '--imagint-pl-bg:#101010;--imagint-pl-fg:#ff0066;--imagint-pl-size:96px', $html );
	}

	public function test_a_logo_and_a_text_are_shown_and_cannot_break_the_page() {
		$this->settings( array( 'pl_logo' => 'https://example.test/logo.png', 'pl_text' => 'Loading <b>now</b> "&"' ) );
		$html = $this->markup();
		$this->assertStringContainsString( '<img class="imagint-pl-logo" src="https://example.test/logo.png" alt=""', $html );
		$this->assertStringNotContainsString( '<b>', $html, 'tags are removed from the text' );
		$this->assertStringContainsString( 'Loading now &quot;&amp;&quot;', $html );
	}

	public function test_a_logo_that_is_not_a_web_address_is_dropped() {
		foreach ( array( 'javascript:alert(1)', 'data:text/html,<script>x</script>', '" onerror="x', '//evil.test/x.png' ) as $bad ) {
			$this->settings( array( 'pl_logo' => $bad ) );
			$this->assertStringNotContainsString( '<img', $this->markup(), $bad );
		}
	}

	public function test_a_long_text_is_cut() {
		$this->settings( array( 'pl_text' => str_repeat( 'x', 200 ) ) );
		$this->assertSame( 60, strlen( Imagint_Extend_Preloader::options( $GLOBALS['eaa_stub']['settings'] )['text'] ) );
	}

	public function test_assets_and_script_settings_are_enqueued_when_it_runs() {
		$this->settings( array( 'pl_min' => '900', 'pl_max' => '4000', 'pl_once' => '' ) );
		$this->pl()->enqueue_assets();

		$this->assertTrue( wp_script_is( 'imagint-preloader' ) );
		$this->assertArrayHasKey( 'imagint-preloader-style', $GLOBALS['eaa_f']['styles'] );

		$code = $GLOBALS['eaa_f']['inline']['imagint-preloader'][0];
		$this->assertSame( 'before', $code[1] );
		$this->assertSame( 'window.imagintPreloader={"min":900,"max":4000,"once":false,"exitMs":650};', $code[0] );
	}
}
