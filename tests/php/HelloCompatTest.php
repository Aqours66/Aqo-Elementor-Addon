<?php
use PHPUnit\Framework\TestCase;

/**
 * Hello Elementor pink button colours (Hello_Compat), and the checks that would have caught the
 * 1.172.0 "Class Hello_Compat not found" critical error: every file the plugin requires exists,
 * and a class is required before it is used.
 */
class HelloCompatTest extends TestCase {

	private static function root() {
		return dirname( __DIR__, 2 );
	}

	protected function setUp(): void {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', sys_get_temp_dir() . '/' );
		}
		require_once self::root() . '/includes/class-hello-compat.php';
	}

	public function test_class_is_declared_in_its_file() {
		$this->assertTrue( class_exists( 'Hello_Compat' ) );
		$this->assertTrue( is_callable( array( 'Hello_Compat', 'init' ) ) );
		$this->assertTrue( is_callable( array( 'Hello_Compat', 'strip_button_pink' ) ) );
	}

	public function test_every_required_file_exists() {
		$main = file_get_contents( self::root() . '/includes/class-elementor-addon.php' );
		preg_match_all( "/require(?:_once)?\\s+ELEMENTOR_ADDON_PATH\\s*\\.\\s*'([^']+)'/", $main, $m );
		$this->assertNotEmpty( $m[1] );
		foreach ( $m[1] as $path ) {
			$this->assertFileExists( self::root() . '/' . $path, "required but missing: $path" );
		}
	}

	public function test_hello_compat_is_required_before_it_is_started() {
		$main = file_get_contents( self::root() . '/includes/class-elementor-addon.php' );
		$req  = strpos( $main, 'class-hello-compat.php' );
		$init = strpos( $main, 'Hello_Compat::init' );
		$this->assertNotFalse( $req, 'class-hello-compat.php is not required' );
		$this->assertNotFalse( $init );
		$this->assertLessThan( $init, $req );
	}

	public function test_every_registered_asset_file_exists() {
		$loader = file_get_contents( self::root() . '/includes/class-assets-loader.php' );
		preg_match_all( "/'src'\\s*=>\\s*'(assets\\/[^']+)'/", $loader, $m );
		$this->assertGreaterThan( 50, count( $m[1] ) );
		foreach ( array_unique( $m[1] ) as $src ) {
			$this->assertFileExists( self::root() . '/' . $src, "registered but missing: $src" );
		}
	}

	public function test_woo_page_styles_are_registered_after_their_parent() {
		$loader = file_get_contents( self::root() . '/includes/class-assets-loader.php' );
		foreach ( array( 'woo-page-classic-style', 'woo-page-blocks-style' ) as $handle ) {
			$this->assertMatchesRegularExpression( "/'$handle'\\s*=>\\s*array\\([^)]*'deps'\\s*=>\\s*array\\(\\s*'woo-page-style'/s", $loader );
		}
	}

	public function test_hello_pink_is_removed_from_button_rules() {
		$css   = 'button{color:#c36;border:1px solid #c36}'
			. 'button:hover,button:focus{background-color:#c36;color:#fff;text-decoration:none}'
			. '[type=submit]:hover{background-color:#c36;color:#fff}';
		$clean = Hello_Compat::strip_button_pink( $css );

		$this->assertStringNotContainsString( '#c36', $clean );
		$this->assertStringContainsString( 'button{color:inherit;border:1px solid currentColor}', $clean );
		$this->assertStringNotContainsString( 'background-color', $clean );
		$this->assertStringContainsString( 'text-decoration:none', $clean );
	}

	public function test_links_and_other_rules_keep_their_pink() {
		$css = 'a{color:#c36}a:hover{color:#c36}.card{background:#c36}';
		$this->assertSame( $css, Hello_Compat::strip_button_pink( $css ) );
	}

	public function test_css_without_pink_is_unchanged() {
		$css = 'button{color:#111}body{margin:0}';
		$this->assertSame( $css, Hello_Compat::strip_button_pink( $css ) );
	}

	public function test_long_hex_pink_and_prefix_colours_are_handled() {
		$clean = Hello_Compat::strip_button_pink( 'button{color:#cc3366}input[type=button]{color:#c36}button{color:#c366ff}' );
		$this->assertStringContainsString( 'button{color:inherit}', $clean );
		$this->assertStringContainsString( 'input[type=button]{color:inherit}', $clean );
		$this->assertStringContainsString( '#c366ff', $clean, 'a different colour that starts with c36 is left alone' );
	}
}
