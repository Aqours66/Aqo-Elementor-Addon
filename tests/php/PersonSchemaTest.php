<?php
use PHPUnit\Framework\TestCase;

/**
 * Person schema: what the Team Member and Author Box widgets print for search engines.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class PersonSchemaTest extends TestCase {

	protected function setUp(): void {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', __DIR__ . '/' );
		}
		// Small stand-ins for the WordPress helpers the class uses.
		if ( ! function_exists( 'wp_strip_all_tags' ) ) {
			function wp_strip_all_tags( $text ) {
				return trim( strip_tags( (string) $text ) );
			}
		}
		if ( ! function_exists( 'esc_url_raw' ) ) {
			function esc_url_raw( $url, $protocols = null ) {
				$scheme = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
				return in_array( $scheme, (array) $protocols, true ) ? $url : '';
			}
		}
		if ( ! function_exists( 'is_email' ) ) {
			function is_email( $email ) {
				return false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : false;
			}
		}
		if ( ! function_exists( 'wp_json_encode' ) ) {
			function wp_json_encode( $data, $flags = 0 ) {
				return json_encode( $data, $flags );
			}
		}
		if ( ! function_exists( 'apply_filters' ) ) {
			function apply_filters( $hook, $value ) {
				return isset( $GLOBALS['eaa_person_filter'] ) ? call_user_func( $GLOBALS['eaa_person_filter'], $value ) : $value;
			}
		}
		if ( ! function_exists( 'home_url' ) ) {
			function home_url() {
				return 'https://example.test';
			}
		}
		unset( $GLOBALS['eaa_person_filter'] );
		require_once dirname( __DIR__, 2 ) . '/includes/class-person-schema.php';
		Imagint_Person_Schema::reset();
	}

	public function test_a_full_person() {
		$data = Imagint_Person_Schema::build(
			array(
				'name'        => 'Alex Morgan',
				'job_title'   => 'Creative Director',
				'description' => "Alex leads our design team.\n  Ten years of work.",
				'image'       => 'https://example.test/wp-content/uploads/alex.jpg',
				'url'         => 'https://example.test/team/alex/',
				'links'       => array( 'https://www.linkedin.com/in/alex', 'https://x.com/alex' ),
				'works_for'   => 'Example Ltd',
			)
		);
		$this->assertSame(
			array(
				'@context'    => 'https://schema.org',
				'@type'       => 'Person',
				'name'        => 'Alex Morgan',
				'jobTitle'    => 'Creative Director',
				'description' => 'Alex leads our design team. Ten years of work.',
				'image'       => 'https://example.test/wp-content/uploads/alex.jpg',
				'url'         => 'https://example.test/team/alex/',
				'sameAs'      => array( 'https://www.linkedin.com/in/alex', 'https://x.com/alex' ),
				'worksFor'    => array(
					'@type' => 'Organization',
					'name'  => 'Example Ltd',
				),
			),
			$data
		);
	}

	public function test_nothing_is_printed_without_a_name() {
		$this->assertSame( array(), Imagint_Person_Schema::build( array( 'name' => '   ', 'job_title' => 'Boss' ) ) );
		$this->assertSame( array(), Imagint_Person_Schema::build( array() ) );
		ob_start();
		$printed = Imagint_Person_Schema::render( array( 'name' => '' ) );
		$this->assertSame( '', ob_get_clean() );
		$this->assertFalse( $printed );
	}

	public function test_empty_parts_are_left_out_not_printed_empty() {
		$data = Imagint_Person_Schema::build(
			array(
				'name'        => 'Sam',
				'job_title'   => '',
				'description' => '  ',
				'image'       => '',
				'url'         => '',
				'links'       => array(),
				'works_for'   => '',
			)
		);
		$this->assertSame( array( '@context', '@type', 'name' ), array_keys( $data ) );
	}

	public function test_links_are_sorted_out() {
		$data = Imagint_Person_Schema::build(
			array(
				'name'  => 'Sam',
				'url'   => 'https://example.test/sam/',
				'links' => array(
					'#',                                           // the placeholder links of a new card
					'',
					'tel:+60123456789',
					'javascript:alert(1)',
					'mailto:sam@example.test?subject=Hi',
					'mailto:other@example.test',                   // only the first address is kept
					'https://www.linkedin.com/in/sam',
					'https://www.linkedin.com/in/sam',             // twice: once
					'https://example.test/sam/',                   // the person's own page is not "same as"
					'/about/sam',                                  // on this site
				),
			)
		);
		$this->assertSame( 'sam@example.test', $data['email'] );
		$this->assertSame( array( 'https://www.linkedin.com/in/sam', 'https://example.test/about/sam' ), $data['sameAs'] );
	}

	public function test_a_bad_email_and_a_non_web_picture_are_dropped() {
		$data = Imagint_Person_Schema::build(
			array(
				'name'  => 'Sam',
				'image' => 'data:image/png;base64,AAAA',
				'links' => array( 'mailto:not-an-address' ),
			)
		);
		$this->assertArrayNotHasKey( 'email', $data );
		$this->assertArrayNotHasKey( 'image', $data );
		$this->assertArrayNotHasKey( 'sameAs', $data );
	}

	public function test_html_in_text_is_removed() {
		$data = Imagint_Person_Schema::build( array( 'name' => '<b>Sam</b>', 'description' => '<p>Hello <em>there</em></p>' ) );
		$this->assertSame( 'Sam', $data['name'] );
		$this->assertSame( 'Hello there', $data['description'] );
	}

	public function test_render_prints_one_safe_script_per_person() {
		ob_start();
		$first = Imagint_Person_Schema::render( array( 'name' => 'Sam </script><b>', 'description' => 'Fish & Chips' ) );
		$out   = ob_get_clean();

		$this->assertTrue( $first );
		$this->assertSame( 1, substr_count( $out, '<script' ), 'one script' );
		$this->assertStringStartsWith( '<script type="application/ld+json">', $out );
		$this->assertStringEndsWith( '</script>', $out );
		$this->assertSame( 1, substr_count( $out, '</script>' ), 'the name cannot close the script early' );
		$json = json_decode( substr( $out, strlen( '<script type="application/ld+json">' ), -strlen( '</script>' ) ), true );
		$this->assertSame( 'Person', $json['@type'] );
		$this->assertSame( 'Fish & Chips', $json['description'] );
	}

	public function test_the_same_person_is_printed_once_per_page() {
		$args = array( 'name' => 'Sam', 'url' => 'https://example.test/author/sam/' );
		ob_start();
		$a = Imagint_Person_Schema::render( $args );
		$b = Imagint_Person_Schema::render( $args );
		$c = Imagint_Person_Schema::render( array( 'name' => 'Jo' ) );
		$out = ob_get_clean();

		$this->assertTrue( $a );
		$this->assertFalse( $b, 'a second box for the same author prints nothing' );
		$this->assertTrue( $c, 'a different person still prints' );
		$this->assertSame( 2, substr_count( $out, '<script' ) );

		Imagint_Person_Schema::reset();
		ob_start();
		$this->assertTrue( Imagint_Person_Schema::render( $args ) );
		ob_end_clean();
	}

	public function test_the_filter_can_change_or_cancel_the_data() {
		$GLOBALS['eaa_person_filter'] = function ( $data ) {
			$data['@type'] = 'Person';
			$data['knowsAbout'] = 'Design';
			return $data;
		};
		$this->assertSame( 'Design', Imagint_Person_Schema::build( array( 'name' => 'Sam' ) )['knowsAbout'] );

		$GLOBALS['eaa_person_filter'] = function () {
			return array();
		};
		ob_start();
		$printed = Imagint_Person_Schema::render( array( 'name' => 'Sam' ) );
		$this->assertSame( '', ob_get_clean() );
		$this->assertFalse( $printed );
	}

	public function test_widgets_use_it_only_when_switched_on_and_never_in_the_editor() {
		foreach ( array( 'team-member-widget.php', 'author-box-widget.php' ) as $file ) {
			$php = file_get_contents( dirname( __DIR__, 2 ) . '/widgets/' . $file );
			$this->assertStringContainsString( "'schema'", $php, $file . ' has the switch' );
			$this->assertMatchesRegularExpression( "/'schema',\s*array\(.{0,300}SWITCHER/s", $php, $file . ' switch is a switcher' );
			$this->assertSame( 1, preg_match( "/'schema',\s*array\((.*?)\n\t\t\t\)\n\t\t\);/s", $php, $block ), $file . ' switch block found' );
			$this->assertStringNotContainsString( "'default'", $block[1], $file . ' is off by default' );
			$this->assertMatchesRegularExpression( "/'yes' === \\\$s\['schema'\] && ! \\\\Elementor\\\\Plugin::\\\$instance->editor->is_edit_mode\(\)/", $php, $file . ' prints on the live page only' );
			$this->assertStringContainsString( 'Imagint_Person_Schema::render(', $php, $file );
		}
	}
}
