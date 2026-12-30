<?php
use PHPUnit\Framework\TestCase;

/**
 * Turn Off On Tablet / Mobile (Stagger, Hover Effects, Animated Gradient): the screen sizes, which
 * devices an element is on for, and the CSS written per screen size.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class DeviceSwitchTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/animation-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-device-switch.php';
	}

	public function test_default_screen_sizes_follow_each_other_without_a_gap() {
		$this->assertSame(
			array(
				'desktop' => '(min-width:1025px)',
				'tablet'  => '(min-width:768px) and (max-width:1024.98px)',
				'mobile'  => '(max-width:767.98px)',
			),
			Imagint_Device_Switch::ranges()
		);
	}

	public function test_custom_breakpoints_are_used() {
		$ranges = Imagint_Device_Switch::ranges( 600, 900 );
		$this->assertSame( '(max-width:600.98px)', $ranges['mobile'] );
		$this->assertSame( '(min-width:601px) and (max-width:900.98px)', $ranges['tablet'] );
		$this->assertSame( '(min-width:901px)', $ranges['desktop'] );
	}

	public function test_a_tablet_breakpoint_not_wider_than_mobile_is_repaired() {
		$ranges = Imagint_Device_Switch::ranges( 800, 500 );
		$this->assertSame( '(min-width:801px) and (max-width:801.98px)', $ranges['tablet'] );
		$this->assertSame( '(min-width:802px)', $ranges['desktop'] );
	}

	public function test_elementor_breakpoints_are_read_when_it_is_there() {
		eval(
			'namespace Elementor; class Plugin { public static $instance; }
			 class Fake_Breakpoints { public function get_breakpoints_config() { return array( "mobile" => array( "value" => 480 ), "tablet" => array( "value" => 820 ) ); } }'
		);
		\Elementor\Plugin::$instance              = new \stdClass();
		\Elementor\Plugin::$instance->breakpoints = new \Elementor\Fake_Breakpoints();
		$this->assertSame(
			array(
				'mobile' => 480,
				'tablet' => 820,
			),
			Imagint_Device_Switch::breakpoints()
		);
		$this->assertSame( '(max-width:480.98px)', Imagint_Device_Switch::ranges()['mobile'] );
	}

	public function test_without_elementor_the_usual_sizes_are_used() {
		$this->assertSame(
			array(
				'mobile' => 767,
				'tablet' => 1024,
			),
			Imagint_Device_Switch::breakpoints()
		);
	}

	public function test_names_match_the_class_the_switch_adds() {
		$this->assertSame( 'imagint_hfx_off_tablet', Imagint_Device_Switch::control_name( 'imagint_hfx_', 'tablet' ) );
		$this->assertSame( 'imagint-hfx-off-mobile-yes', Imagint_Device_Switch::off_class( 'imagint-hfx', 'mobile' ) );
		$this->assertSame( 'imagint-iag-off-tablet-yes', Imagint_Device_Switch::off_class( 'imagint-iag-', 'tablet' ) );
	}

	public function test_desktop_is_always_on_and_a_switch_takes_a_device_out() {
		$this->assertSame( array( 'desktop', 'tablet', 'mobile' ), Imagint_Device_Switch::allowed( array(), 'imagint_isg_' ) );
		$this->assertSame( array( 'desktop', 'mobile' ), Imagint_Device_Switch::allowed( array( 'imagint_isg_off_tablet' => 'yes' ), 'imagint_isg_' ) );
		$this->assertSame( array( 'desktop', 'tablet' ), Imagint_Device_Switch::allowed( array( 'imagint_isg_off_mobile' => 'yes' ), 'imagint_isg_' ) );
		$this->assertSame(
			array( 'desktop' ),
			Imagint_Device_Switch::allowed(
				array(
					'imagint_isg_off_tablet' => 'yes',
					'imagint_isg_off_mobile' => 'yes',
				),
				'imagint_isg_'
			)
		);
	}

	public function test_only_the_word_yes_turns_a_device_off() {
		$settings = array(
			'imagint_isg_off_tablet' => 'no',
			'imagint_isg_off_mobile' => '',
		);
		$this->assertSame( array( 'desktop', 'tablet', 'mobile' ), Imagint_Device_Switch::allowed( $settings, 'imagint_isg_' ) );
	}

	public function test_everywhere_is_told_apart_from_a_limited_list() {
		$this->assertTrue( Imagint_Device_Switch::is_everywhere( array( 'desktop', 'tablet', 'mobile' ) ) );
		$this->assertFalse( Imagint_Device_Switch::is_everywhere( array( 'desktop', 'mobile' ) ) );
	}

	public function test_media_lists_the_devices_that_are_on_in_a_fixed_order() {
		$this->assertSame(
			'(min-width:1025px), (max-width:767.98px)',
			Imagint_Device_Switch::media( array( 'mobile', 'desktop' ) )
		);
		$this->assertSame( '(min-width:1025px)', Imagint_Device_Switch::media( array( 'desktop' ) ) );
	}

	public function test_gate_css_writes_one_block_per_screen_size_and_guards_the_small_ones() {
		$css = Imagint_Device_Switch::gate_css( 'imagint-hfx', array( '.a%g:hover' => 'color:red' ), '(hover: hover)' );
		$this->assertSame(
			'@media (hover: hover) and (min-width:1025px){.a:hover{color:red}}'
			. '@media (hover: hover) and (min-width:768px) and (max-width:1024.98px){.a:where(:not(.imagint-hfx-off-tablet-yes)):hover{color:red}}'
			. '@media (hover: hover) and (max-width:767.98px){.a:where(:not(.imagint-hfx-off-mobile-yes)):hover{color:red}}',
			$css
		);
	}

	public function test_gate_css_without_an_extra_condition_and_with_several_rules() {
		$css = Imagint_Device_Switch::gate_css( 'imagint-iag', array( '.a%g' => 'x:1', '.b.c%g' => 'y:2' ) );
		$this->assertStringStartsWith( '@media (min-width:1025px){.a{x:1}.b.c{y:2}}', $css );
		$this->assertStringContainsString( '.b.c:where(:not(.imagint-iag-off-mobile-yes)){y:2}', $css );
	}

	public function test_the_guard_adds_no_specificity() {
		$this->assertStringContainsString( ':where(:not(', Imagint_Device_Switch::gate_css( 'imagint-hfx', array( '.a%g' => 'x:1' ) ) );
	}

	public function test_off_css_is_only_for_tablet_and_mobile() {
		$css = Imagint_Device_Switch::off_css( 'imagint-hfx', array( '.s%c > .l' => 'display:none' ) );
		$this->assertSame(
			'@media (min-width:768px) and (max-width:1024.98px){.s.imagint-hfx-off-tablet-yes > .l{display:none}}'
			. '@media (max-width:767.98px){.s.imagint-hfx-off-mobile-yes > .l{display:none}}',
			$css
		);
	}

	public function test_custom_breakpoints_reach_the_generated_css() {
		$css = Imagint_Device_Switch::gate_css( 'imagint-hfx', array( '.a%g' => 'x:1' ), '', 600, 900 );
		$this->assertStringContainsString( '@media (max-width:600.98px){', $css );
		$this->assertStringContainsString( '@media (min-width:901px){', $css );
	}
}
