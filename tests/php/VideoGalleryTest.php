<?php
use PHPUnit\Framework\TestCase;

/**
 * Video Gallery & Popup, server side: what a repeater row becomes (player address, thumbnail,
 * rows that cannot play are dropped), colours and category keys that cannot carry markup.
 * Elementor is not loaded: its base class is a stand-in.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class VideoGalleryTest extends TestCase {

	protected function setUp(): void {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', __DIR__ . '/' );
		}
		define( 'ELEMENTOR_ADDON_PATH', dirname( __DIR__, 2 ) . '/' );

		eval( 'namespace Elementor { abstract class Widget_Base {} }' ); // phpcs:ignore
		eval( 'abstract class Imagint_Base_Widget extends \Elementor\Widget_Base {}' ); // phpcs:ignore

		if ( ! function_exists( '__' ) ) {
			function __( $text ) {
				return $text;
			}
		}
		if ( ! function_exists( 'wp_parse_url' ) ) {
			function wp_parse_url( $url ) {
				return parse_url( $url );
			}
		}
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
		if ( ! function_exists( 'sanitize_title' ) ) {
			function sanitize_title( $title ) {
				return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $title ) ), '-' );
			}
		}
		if ( ! function_exists( 'get_transient' ) ) {
			function get_transient( $key ) {
				return 'https://i.vimeocdn.test/thumb.jpg';
			}
		}
		if ( ! function_exists( 'wp_get_attachment_image_url' ) ) {
			function wp_get_attachment_image_url( $id ) {
				return 7 === (int) $id ? 'https://example.test/uploads/own.jpg' : false;
			}
		}
		require_once dirname( __DIR__, 2 ) . '/widgets/video-gallery-widget.php';
	}

	private function widget() {
		return new Elementor_Video_Gallery_Widget();
	}

	private $opts = array(
		'mute'     => false,
		'controls' => true,
		'privacy'  => true,
		'related'  => false,
		'loop'     => false,
	);

	public function test_a_youtube_row_gets_the_privacy_player_and_automatic_pictures() {
		$i = $this->widget()->build_item(
			array(
				'source'      => 'youtube',
				'youtube_url' => 'https://youtu.be/aqz-KE-bpKQ?t=5',
				'title'       => '<b>Big</b> Buck',
				'duration'    => ' 10:34 ',
				'category'    => 'Films',
			),
			$this->opts
		);
		$this->assertSame( 'iframe', $i['type'] );
		$this->assertStringStartsWith( 'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?', $i['src'] );
		$this->assertStringContainsString( 'autoplay=1', $i['src'] );
		$this->assertSame( 'https://i.ytimg.com/vi/aqz-KE-bpKQ/maxresdefault.jpg', $i['thumb'] );
		$this->assertSame( 'https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg', $i['fallback'] );
		$this->assertSame( 'Big Buck', $i['title'], 'tags removed' );
		$this->assertSame( '10:34', $i['duration'] );
	}

	public function test_privacy_mode_off_uses_the_normal_player() {
		$o            = $this->opts;
		$o['privacy'] = false;
		$i            = $this->widget()->build_item( array( 'source' => 'youtube', 'youtube_url' => 'aqz-KE-bpKQ' ), $o );
		$this->assertStringStartsWith( 'https://www.youtube.com/embed/aqz-KE-bpKQ?', $i['src'] );
	}

	public function test_a_start_time_and_the_player_options_reach_the_address() {
		$o         = $this->opts;
		$o['mute'] = true;
		$i         = $this->widget()->build_item( array( 'source' => 'youtube', 'youtube_url' => 'aqz-KE-bpKQ', 'start_time' => '1:05' ), $o );
		$this->assertStringContainsString( 'start=65', $i['src'] );
		$this->assertStringContainsString( 'mute=1', $i['src'] );
	}

	public function test_a_vimeo_row_uses_the_vimeo_player_and_its_cached_picture() {
		$i = $this->widget()->build_item( array( 'source' => 'vimeo', 'vimeo_url' => 'https://vimeo.com/123456789/abcdef1234' ), $this->opts );
		$this->assertStringStartsWith( 'https://player.vimeo.com/video/123456789?', $i['src'] );
		$this->assertStringContainsString( 'h=abcdef1234', $i['src'] );
		$this->assertSame( 'https://i.vimeocdn.test/thumb.jpg', $i['thumb'] );
		$this->assertSame( '', $i['fallback'] );
	}

	public function test_a_video_file_keeps_only_a_web_address() {
		$w = $this->widget();
		$i = $w->build_item( array( 'source' => 'hosted', 'hosted_file' => array( 'url' => 'https://example.test/v.mp4' ), 'thumb' => array( 'id' => 7 ) ), $this->opts );
		$this->assertSame( 'file', $i['type'] );
		$this->assertSame( 'https://example.test/v.mp4', $i['src'] );
		$this->assertSame( 'https://example.test/uploads/own.jpg', $i['thumb'], 'a chosen thumbnail is used' );

		$this->assertSame( array(), $w->build_item( array( 'source' => 'hosted', 'hosted_file' => array( 'url' => 'javascript:alert(1)' ) ), $this->opts ) );
		$this->assertSame( array(), $w->build_item( array( 'source' => 'hosted', 'hosted_file' => array( 'url' => '' ) ), $this->opts ) );
	}

	public function test_a_chosen_thumbnail_replaces_the_automatic_one_and_the_empty_placeholder_does_not() {
		$w   = $this->widget();
		$own = $w->build_item( array( 'source' => 'youtube', 'youtube_url' => 'aqz-KE-bpKQ', 'thumb' => array( 'id' => 7 ) ), $this->opts );
		$this->assertSame( 'https://example.test/uploads/own.jpg', $own['thumb'] );
		$this->assertSame( '', $own['fallback'] );

		$ph = $w->build_item( array( 'source' => 'youtube', 'youtube_url' => 'aqz-KE-bpKQ', 'thumb' => array( 'id' => '', 'url' => 'https://example.test/elementor/assets/images/placeholder.png' ) ), $this->opts );
		$this->assertStringContainsString( 'maxresdefault', $ph['thumb'] );
	}

	public function test_rows_that_cannot_play_are_dropped() {
		$w = $this->widget();
		$this->assertSame( array(), $w->build_item( array( 'source' => 'youtube', 'youtube_url' => 'https://example.com/not-youtube' ), $this->opts ) );
		$this->assertSame( array(), $w->build_item( array( 'source' => 'youtube', 'youtube_url' => '' ), $this->opts ) );
		$this->assertSame( array(), $w->build_item( array( 'source' => 'vimeo', 'vimeo_url' => 'https://vimeo.com/about' ), $this->opts ) );
	}

	public function test_colours_cannot_break_out_of_the_data_attribute_or_style() {
		$this->assertSame( 'rgba(1, 2, 3, 0.5)', Elementor_Video_Gallery_Widget::safe_color( 'rgba(1, 2, 3, 0.5)', 'x' ) );
		$this->assertSame( '#abc', Elementor_Video_Gallery_Widget::safe_color( '#abc', 'x' ) );
		$this->assertSame( 'fallback', Elementor_Video_Gallery_Widget::safe_color( 'red;}body{display:none', 'fallback' ) );
		$this->assertSame( 'fallback', Elementor_Video_Gallery_Widget::safe_color( 'url("x")', 'fallback' ) );
		$this->assertSame( 'fallback', Elementor_Video_Gallery_Widget::safe_color( '', 'fallback' ) );
	}

	public function test_category_keys_work_for_names_a_slug_cannot_hold() {
		$this->assertSame( '', Elementor_Video_Gallery_Widget::category_key( '  ' ) );
		$this->assertSame( 'how-to', Elementor_Video_Gallery_Widget::category_key( 'How To' ) );
		$zh = Elementor_Video_Gallery_Widget::category_key( '教程' );
		$this->assertMatchesRegularExpression( '/^c[a-f0-9]{8}$/', $zh );
		$this->assertNotSame( $zh, Elementor_Video_Gallery_Widget::category_key( '产品' ), 'different names, different keys' );
		$this->assertSame( $zh, Elementor_Video_Gallery_Widget::category_key( '教程' ), 'stable' );
	}
}
