<?php
use PHPUnit\Framework\TestCase;

/**
 * Video chapters: the times people type ("83", "1:23", "1:02:03") and how they are shown.
 *
 * The widget class only needs its parent class to be declared, so a bare stand-in is enough.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class VideoChaptersTimeTest extends TestCase {

	protected function setUp(): void {
		if ( ! class_exists( 'Imagint_Base_Widget' ) ) {
			eval( 'abstract class Imagint_Base_Widget {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged
		}
		require_once dirname( __DIR__, 2 ) . '/widgets/video-player-widget.php';
	}

	public function test_plain_seconds() {
		$this->assertSame( 83, Elementor_Video_Player_Widget::parse_time( '83' ) );
		$this->assertSame( 0, Elementor_Video_Player_Widget::parse_time( '0' ) );
		$this->assertSame( 83, Elementor_Video_Player_Widget::parse_time( ' 83 ' ) );
	}

	public function test_minutes_and_seconds() {
		$this->assertSame( 83, Elementor_Video_Player_Widget::parse_time( '1:23' ) );
		$this->assertSame( 83, Elementor_Video_Player_Widget::parse_time( '01:23' ) );
		$this->assertSame( 600, Elementor_Video_Player_Widget::parse_time( '10:00' ) );
	}

	public function test_hours() {
		$this->assertSame( 3723, Elementor_Video_Player_Widget::parse_time( '1:02:03' ) );
		$this->assertSame( 7200, Elementor_Video_Player_Widget::parse_time( '2:00:00' ) );
	}

	public function test_text_that_is_not_a_time_is_rejected() {
		foreach ( array( '', 'abc', '1:2', '1:60', '1:61:00', '-5', '1.5', '1:23:45:67' ) as $bad ) {
			$this->assertSame( -1, Elementor_Video_Player_Widget::parse_time( $bad ), "'{$bad}'" );
		}
	}

	public function test_times_are_shown_as_m_ss_or_h_mm_ss() {
		$this->assertSame( '0:00', Elementor_Video_Player_Widget::format_time( 0 ) );
		$this->assertSame( '1:23', Elementor_Video_Player_Widget::format_time( 83 ) );
		$this->assertSame( '1:05:00', Elementor_Video_Player_Widget::format_time( 3900 ) );
		$this->assertSame( '1:02:03', Elementor_Video_Player_Widget::format_time( 3723 ) );
		$this->assertSame( '0:00', Elementor_Video_Player_Widget::format_time( -5 ) );
	}
}
