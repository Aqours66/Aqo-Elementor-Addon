<?php
use PHPUnit\Framework\TestCase;

/**
 * Hover Effects and Animated Gradient: the CSS that PHP writes per screen size, so that
 * "Turn Off On Tablet / Mobile" can leave the effect out where it is off.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class HoverGradientCssTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/animation-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-device-switch.php';
		require_once dirname( __DIR__, 2 ) . '/extensions/extend-hover-fx.php';
		require_once dirname( __DIR__, 2 ) . '/extensions/extend-animated-gradient.php';
	}

	private function assertBalanced( $css ) {
		$this->assertSame( substr_count( $css, '{' ), substr_count( $css, '}' ), 'every { has a }' );
		$this->assertSame( substr_count( $css, '(' ), substr_count( $css, ')' ), 'every ( has a )' );
	}

	/** The part of the CSS inside the media block with this condition. */
	private function block( $css, $condition ) {
		$start = strpos( $css, '@media ' . $condition . '{' );
		$this->assertNotFalse( $start, 'no block for ' . $condition );
		$start += strlen( '@media ' . $condition . '{' );
		$depth  = 1;
		for ( $i = $start; $i < strlen( $css ); $i++ ) {
			$depth += '{' === $css[ $i ] ? 1 : ( '}' === $css[ $i ] ? -1 : 0 );
			if ( 0 === $depth ) {
				return substr( $css, $start, $i - $start );
			}
		}
		$this->fail( 'unbalanced block' );
	}

	// ------------------------------------------------------------ Hover Effects

	public function test_hover_css_is_well_formed_and_added_to_the_stylesheet() {
		$css = Imagint_Extend_Hover_Fx::device_css();
		$this->assertBalanced( $css );
		( new Imagint_Extend_Hover_Fx() )->register_assets();
		$this->assertSame( $css, $GLOBALS['eaa_anim']['inline']['imagint-hover-fx'] );
	}

	public function test_lift_is_the_separate_translate_property_and_never_for_reduced_motion() {
		$css   = Imagint_Extend_Hover_Fx::device_css();
		$block = $this->block( $css, '(hover: hover) and (prefers-reduced-motion: no-preference) and (min-width:1025px)' );
		$this->assertStringContainsString( '.imagint-hfx-lift-yes:hover{translate:0 calc(var(--ihfx-lift,8px) * -1)}', $block );
		$this->assertStringContainsString( '.imagint-hfx-shine-yes:hover::after{animation:imagint-hfx-shine var(--ihfx-shine-dur,750ms) ease-in-out 1}', $block );
	}

	public function test_glow_stays_for_reduced_motion_and_beats_the_elements_own_shadow() {
		$css   = Imagint_Extend_Hover_Fx::device_css();
		$block = $this->block( $css, '(hover: hover) and (min-width:1025px)' );
		$this->assertStringContainsString( '.imagint-hfx-glow-yes:hover{box-shadow:0 0 var(--ihfx-glow-size,28px) calc(var(--ihfx-glow-size,28px) / 6) var(--ihfx-glow,rgba(99,102,241,.55)) !important}', $block );
		$this->assertStringNotContainsString( 'reduced-motion', substr( $css, strpos( $css, '.imagint-hfx-glow-yes' ) - 80, 80 ) );
	}

	public function test_hover_effects_only_apply_where_a_mouse_hovers_and_in_every_screen_size() {
		$css    = Imagint_Extend_Hover_Fx::device_css();
		$ranges = Imagint_Device_Switch::ranges();
		$cases  = array(
			'lift'  => '(hover: hover) and (prefers-reduced-motion: no-preference)',
			'shine' => '(hover: hover) and (prefers-reduced-motion: no-preference)',
			'glow'  => '(hover: hover)',
		);
		foreach ( $cases as $effect => $condition ) {
			foreach ( $ranges as $device => $range ) {
				$this->assertStringContainsString( '.imagint-hfx-' . $effect . '-yes', $this->block( $css, $condition . ' and ' . $range ), $effect . ' on ' . $device );
			}
		}
	}

	public function test_a_switched_off_size_guards_every_effect_and_desktop_is_never_guarded() {
		$css = Imagint_Extend_Hover_Fx::device_css();
		foreach ( array( 'tablet', 'mobile' ) as $device ) {
			$guard = ':where(:not(.imagint-hfx-off-' . $device . '-yes))';
			foreach ( array( 'lift', 'glow', 'shine' ) as $effect ) {
				$this->assertStringContainsString( '.imagint-hfx-' . $effect . '-yes' . $guard, $css, $device . ' ' . $effect );
			}
		}
		$desktop = $this->block( $css, '(hover: hover) and (min-width:1025px)' );
		$this->assertStringNotContainsString( ':not(', $desktop );
	}

	public function test_a_guard_for_one_size_never_appears_in_the_block_of_another() {
		$css    = Imagint_Extend_Hover_Fx::device_css();
		$tablet = $this->block( $css, '(hover: hover) and (min-width:768px) and (max-width:1024.98px)' );
		$mobile = $this->block( $css, '(hover: hover) and (max-width:767.98px)' );
		$this->assertStringNotContainsString( 'off-mobile', $tablet );
		$this->assertStringNotContainsString( 'off-tablet', $mobile );
	}

	public function test_shine_crops_what_sticks_out_only_where_it_is_on() {
		$css = Imagint_Extend_Hover_Fx::device_css();
		$this->assertStringContainsString( '@media (min-width:1025px){.imagint-hfx-shine-yes{overflow:hidden}}', $css );
		$this->assertStringContainsString( '.imagint-hfx-shine-yes:where(:not(.imagint-hfx-off-tablet-yes)){overflow:hidden}', $css );
	}

	public function test_the_spotlight_layer_is_hidden_where_the_effect_is_off() {
		$css = Imagint_Extend_Hover_Fx::device_css();
		$this->assertStringContainsString( '@media (min-width:768px) and (max-width:1024.98px){.imagint-hfx-spot-yes.imagint-hfx-off-tablet-yes > .imagint-spot{display:none}}', $css );
		$this->assertStringContainsString( '@media (max-width:767.98px){.imagint-hfx-spot-yes.imagint-hfx-off-mobile-yes > .imagint-spot{display:none}}', $css );
	}

	public function test_hover_css_follows_custom_breakpoints() {
		$css = Imagint_Extend_Hover_Fx::device_css( 600, 900 );
		$this->assertStringContainsString( '(max-width:600.98px)', $css );
		$this->assertStringContainsString( '(min-width:901px)', $css );
		$this->assertStringNotContainsString( '1025px', $css );
	}

	// ------------------------------------------------------------ Animated Gradient

	public function test_gradient_css_is_well_formed_and_added_to_the_stylesheet() {
		$css = Imagint_Extend_Animated_Gradient::device_css();
		$this->assertBalanced( $css );
		( new Imagint_Extend_Animated_Gradient() )->register_assets();
		$this->assertSame( $css, $GLOBALS['eaa_anim']['inline']['imagint-animated-gradient'] );
	}

	public function test_the_gradient_beats_the_containers_own_background() {
		$desktop = $this->block( Imagint_Extend_Animated_Gradient::device_css(), '(min-width:1025px)' );
		$this->assertStringContainsString( 'background-image:linear-gradient(var(--iag-angle-start,135deg),var(--iag-stops)) !important', $desktop );
		$this->assertStringContainsString( 'background-size:300% 300% !important', $desktop );
		$this->assertStringContainsString( 'background-repeat:no-repeat !important', $desktop );
	}

	public function test_optional_colours_fall_back_to_the_colour_before_them() {
		$css = Imagint_Extend_Animated_Gradient::device_css();
		$this->assertStringContainsString( 'var(--iag-c3,var(--iag-c2,#e73c7e)),var(--iag-c4,var(--iag-c3,var(--iag-c2,#e73c7e)))', $css );
	}

	public function test_spin_turns_the_angle_and_closes_the_loop_with_colour_one() {
		$desktop = $this->block( Imagint_Extend_Animated_Gradient::device_css(), '(min-width:1025px)' );
		$this->assertStringContainsString( '.imagint-iag-yes.imagint-iag-style-spin{background-image:linear-gradient(calc(var(--iag-angle-start,135deg) + var(--iag-turn)),var(--iag-stops),var(--iag-c1,#ee7752)) !important;background-size:100% 100% !important}', $desktop );
	}

	public function test_the_movement_is_left_out_for_reduced_motion() {
		$css  = Imagint_Extend_Animated_Gradient::device_css();
		$move = $this->block( $css, '(prefers-reduced-motion: no-preference) and (min-width:1025px)' );
		$this->assertStringContainsString( 'animation:imagint-iag-flow var(--iag-speed,12s) ease-in-out infinite', $move );
		$this->assertStringContainsString( 'animation:imagint-iag-spin var(--iag-speed,12s) linear infinite', $move );
		// The painting itself (the still gradient) is not tied to reduced motion.
		$paint = $this->block( $css, '(min-width:1025px)' );
		$this->assertStringNotContainsString( 'animation', $paint );
	}

	public function test_an_off_size_gets_no_gradient_and_no_movement() {
		$css = Imagint_Extend_Animated_Gradient::device_css();
		foreach ( array( 'tablet', 'mobile' ) as $device ) {
			$guard = ':where(:not(.imagint-iag-off-' . $device . '-yes))';
			$this->assertStringContainsString( '.imagint-iag-yes' . $guard . '{--iag-stops', $css, $device . ' paint' );
			$this->assertStringContainsString( '.imagint-iag-yes' . $guard . '{animation:imagint-iag-flow', $css, $device . ' move' );
			$this->assertStringContainsString( '.imagint-iag-yes.imagint-iag-style-spin' . $guard . '{animation:imagint-iag-spin', $css, $device . ' spin' );
		}
	}

	public function test_keep_still_on_phones_comes_last_and_follows_the_mobile_breakpoint() {
		$css  = Imagint_Extend_Animated_Gradient::device_css();
		$tail = '@media (max-width:767.98px){.imagint-iag-yes.imagint-iag-still-mobile-yes{animation:none}}';
		$this->assertStringEndsWith( $tail, $css );
		$this->assertStringEndsWith(
			'@media (max-width:480.98px){.imagint-iag-yes.imagint-iag-still-mobile-yes{animation:none}}',
			Imagint_Extend_Animated_Gradient::device_css( 480, 820 )
		);
	}
}
