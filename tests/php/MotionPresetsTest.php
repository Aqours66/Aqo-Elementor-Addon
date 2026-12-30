<?php
use PHPUnit\Framework\TestCase;

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $value ) {
		return trim( strip_tags( (string) $value ) );
	}
}
require_once dirname( __DIR__, 2 ) . '/includes/class-motion-presets.php';

class MotionPresetsTest extends TestCase {
	public function test_only_keys_of_the_type_are_kept() {
		$out = Imagint_Motion_Presets::clean_settings( 'hover', array( 'imagint_hfx_lift' => 'yes', '_css_classes' => 'x', 'imagint_iag_c1' => '#000' ) );
		$this->assertSame( array( 'imagint_hfx_lift' => 'yes' ), $out );
	}

	public function test_same_name_replaces_and_empty_name_is_refused() {
		$list = Imagint_Motion_Presets::upsert( array(), 'stagger', 'Cards', array( 'imagint_isg_effect' => 'fade' ), array() );
		$list = Imagint_Motion_Presets::upsert( $list, 'stagger', 'cards', array( 'imagint_isg_effect' => 'zoom_in' ), array() );
		$this->assertCount( 1, $list );
		$this->assertSame( 'zoom_in', $list[0]['settings']['imagint_isg_effect'] );
		$this->assertNull( Imagint_Motion_Presets::upsert( $list, 'stagger', ' ', array( 'imagint_isg_effect' => 'fade' ), array() ) );
	}
}
