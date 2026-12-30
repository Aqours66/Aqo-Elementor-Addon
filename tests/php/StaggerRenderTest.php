<?php
use PHPUnit\Framework\TestCase;

/**
 * Stagger, server side: what before_render() prints and the selector cleaning behind it. The page
 * script is tested in tests/js/stagger.test.js; this is the part that decides what the page
 * contains: the data attributes, the inline style that hides the children, and what is allowed
 * into that style.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class StaggerRenderTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/animation-stubs.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-device-switch.php';
		require_once dirname( __DIR__, 2 ) . '/extensions/extend-stagger.php';
	}

	/** Render and return array( printed HTML, the element ). */
	private function render( $name, array $settings, $id = 'a1b2c3d' ) {
		$settings  += array( 'imagint_isg_enable' => 'yes' );
		$element    = new Eaa_Fake_Element( $name, $id, $settings );
		$extension  = new Imagint_Extend_Stagger();
		ob_start();
		$extension->before_render( $element );
		return array( ob_get_clean(), $element );
	}

	private function attrs( $element ) {
		return isset( $element->attributes['_wrapper'] ) ? $element->attributes['_wrapper'] : array();
	}

	// ------------------------------------------------------------ what gets rendered

	public function test_a_container_gets_its_settings_as_data_attributes() {
		list( $html, $el ) = $this->render(
			'container',
			array(
				'imagint_isg_effect'   => 'zoom_in',
				'imagint_isg_order'    => 'center',
				'imagint_isg_easing'   => 'bounce',
				'imagint_isg_step'     => array( 'size' => 150 ),
				'imagint_isg_duration' => array( 'size' => 900 ),
				'imagint_isg_delay'    => array( 'size' => 200 ),
				'imagint_isg_distance' => array( 'size' => 60 ),
				'imagint_isg_offset'   => array( 'size' => 20 ),
				'imagint_isg_repeat'   => 'yes',
				'imagint_isg_selector' => '.my-card',
			)
		);
		$this->assertSame(
			array(
				'data-imagint-stagger' => '1',
				'data-isg-effect'      => 'zoom_in',
				'data-isg-order'       => 'center',
				'data-isg-ease'        => 'bounce',
				'data-isg-step'        => '150',
				'data-isg-dur'         => '900',
				'data-isg-delay'       => '200',
				'data-isg-dist'        => '60',
				'data-isg-offset'      => '20',
				'data-isg-repeat'      => 'yes',
				'data-isg-selector'    => '.my-card',
			),
			$this->attrs( $el )
		);
	}

	public function test_missing_settings_use_the_defaults() {
		list( , $el ) = $this->render( 'container', array() );
		$a = $this->attrs( $el );
		$this->assertSame( 'fade_up', $a['data-isg-effect'] );
		$this->assertSame( 'forward', $a['data-isg-order'] );
		$this->assertSame( 'smooth', $a['data-isg-ease'] );
		$this->assertSame( '100', $a['data-isg-step'] );
		$this->assertSame( '700', $a['data-isg-dur'] );
		$this->assertSame( '0', $a['data-isg-delay'] );
		$this->assertSame( '40', $a['data-isg-dist'] );
		$this->assertSame( '10', $a['data-isg-offset'] );
		$this->assertSame( 'no', $a['data-isg-repeat'] );
		$this->assertSame( '', $a['data-isg-selector'] );
	}

	public function test_numbers_are_kept_inside_their_limits() {
		list( , $el ) = $this->render(
			'container',
			array(
				'imagint_isg_step'     => array( 'size' => 99999 ),
				'imagint_isg_duration' => array( 'size' => 1 ),
				'imagint_isg_delay'    => array( 'size' => -50 ),
				'imagint_isg_distance' => array( 'size' => 3 ),
				'imagint_isg_offset'   => array( 'size' => 400 ),
			)
		);
		$a = $this->attrs( $el );
		$this->assertSame( '1000', $a['data-isg-step'] );
		$this->assertSame( '100', $a['data-isg-dur'] );
		$this->assertSame( '0', $a['data-isg-delay'] );
		$this->assertSame( '10', $a['data-isg-dist'] );
		$this->assertSame( '50', $a['data-isg-offset'] );
	}

	public function test_a_value_that_is_not_a_number_falls_back_to_the_default() {
		list( , $el ) = $this->render( 'container', array( 'imagint_isg_step' => array( 'size' => 'abc' ) ) );
		$this->assertSame( '100', $this->attrs( $el )['data-isg-step'] );
	}

	public function test_unknown_effect_order_and_easing_fall_back() {
		list( , $el ) = $this->render(
			'container',
			array(
				'imagint_isg_effect' => 'explode',
				'imagint_isg_order'  => 'sideways',
				'imagint_isg_easing' => 'wobble',
			)
		);
		$a = $this->attrs( $el );
		$this->assertSame( 'fade_up', $a['data-isg-effect'] );
		$this->assertSame( 'forward', $a['data-isg-order'] );
		$this->assertSame( 'smooth', $a['data-isg-ease'] );
	}

	public function test_every_listed_effect_is_accepted() {
		foreach ( array_keys( Imagint_Extend_Stagger::effects() ) as $effect ) {
			list( , $el ) = $this->render( 'container', array( 'imagint_isg_effect' => $effect ) );
			$this->assertSame( $effect, $this->attrs( $el )['data-isg-effect'] );
		}
	}

	public function test_nothing_is_printed_when_it_is_off_or_for_another_element() {
		list( $html, $el ) = $this->render( 'container', array( 'imagint_isg_enable' => '' ) );
		$this->assertSame( '', $html );
		$this->assertSame( array(), $this->attrs( $el ) );

		list( $html, $el ) = $this->render( 'heading', array() );
		$this->assertSame( '', $html );
		$this->assertSame( array(), $this->attrs( $el ) );
	}

	public function test_legacy_sections_and_columns_are_supported() {
		foreach ( array( 'section', 'column' ) as $name ) {
			list( $html ) = $this->render( $name, array() );
			$this->assertStringContainsString( '<style>', $html, $name );
		}
	}

	public function test_the_editor_and_the_preview_print_nothing() {
		foreach ( array( 'edit', 'preview' ) as $mode ) {
			eval(
				'namespace Elementor; if ( ! class_exists( "Elementor\\\\Plugin" ) ) { class Plugin { public static $instance; } }'
			);
			\Elementor\Plugin::$instance = (object) array(
				'editor'  => new class( 'edit' === $mode ) {
					private $on;
					public function __construct( $on ) {
						$this->on = $on;
					}
					public function is_edit_mode() {
						return $this->on;
					}
				},
				'preview' => new class( 'preview' === $mode ) {
					private $on;
					public function __construct( $on ) {
						$this->on = $on;
					}
					public function is_preview_mode() {
						return $this->on;
					}
				},
			);
			list( $html, $el ) = $this->render( 'container', array() );
			$this->assertSame( '', $html, $mode );
			$this->assertSame( array(), $this->attrs( $el ), $mode );
		}
	}

	public function test_the_live_page_enqueues_the_script_and_style() {
		$this->render( 'container', array() );
		$this->assertContains( Imagint_Extend_Stagger::SCRIPT_HANDLE, $GLOBALS['eaa_anim']['enqueued'] );
		$this->assertContains( Imagint_Extend_Stagger::STYLE_HANDLE, $GLOBALS['eaa_anim']['enqueued'] );
	}

	// ------------------------------------------------------------ the inline hide style

	public function test_the_hide_style_covers_the_default_children_of_the_container() {
		list( $html ) = $this->render( 'container', array(), 'a1b2c3d' );
		$host = '.elementor-element-a1b2c3d:not(.imagint-isg-ready)';
		$this->assertSame(
			'<style>@media (scripting:enabled){'
			. $host . ' > .elementor-element,'
			. $host . ' > .e-con-inner > .elementor-element,'
			. $host . ' > .elementor-container > .elementor-column,'
			. $host . ' > .elementor-widget-wrap > .elementor-element'
			. '{opacity:0;animation:imagint-isg-failsafe 0s linear 4s forwards}}'
			. '@keyframes imagint-isg-failsafe{to{opacity:1}}</style>',
			$html
		);
	}

	public function test_the_hide_style_only_hides_where_scripting_works_and_has_a_safety_net() {
		list( $html ) = $this->render( 'container', array() );
		$this->assertStringContainsString( '@media (scripting:enabled)', $html );
		$this->assertStringContainsString( 'animation:imagint-isg-failsafe 0s linear 4s forwards', $html );
		$this->assertStringContainsString( '@keyframes imagint-isg-failsafe{to{opacity:1}}', $html );
	}

	public function test_a_custom_selector_replaces_the_default_children_one_rule_per_part() {
		list( $html ) = $this->render( 'container', array( 'imagint_isg_selector' => '.card, .tile' ), 'xyz9' );
		$host = '.elementor-element-xyz9:not(.imagint-isg-ready)';
		$this->assertStringContainsString( $host . ' .card,' . $host . ' .tile{opacity:0', $html );
		$this->assertStringNotContainsString( '.e-con-inner', $html );
	}

	public function test_a_widget_animates_its_own_items_and_ignores_a_typed_selector() {
		list( $html, $el ) = $this->render( 'icon_list', array( 'imagint_isg_selector' => '.evil' ), 'w1' );
		$this->assertSame( '.iil-item', $this->attrs( $el )['data-isg-selector'] );
		$this->assertStringContainsString( '.elementor-element-w1:not(.imagint-isg-ready) .iil-item{opacity:0', $html );
		$this->assertStringNotContainsString( 'evil', $html );
	}

	public function test_a_widget_with_several_item_selectors_gets_a_rule_for_each() {
		list( $html ) = $this->render( 'team_member', array(), 'tm' );
		$host = '.elementor-element-tm:not(.imagint-isg-ready)';
		$this->assertStringContainsString( $host . ' .itm-media,' . $host . ' .itm-body > *{opacity:0', $html );
	}

	public function test_the_element_id_cannot_break_out_of_the_selector() {
		list( $html ) = $this->render( 'container', array(), 'ab"c<d>{e}' );
		$this->assertStringContainsString( '.elementor-element-abcde:not(', $html );
		$this->assertStringNotContainsString( 'ab"c', $html );
	}

	public function test_the_style_tag_cannot_be_closed_by_a_selector() {
		list( $html ) = $this->render(
			'container',
			array( 'imagint_isg_selector' => '.a</style><script>alert(1)</script>' )
		);
		$this->assertSame( 1, substr_count( $html, '</style>' ) );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( '<', substr( $html, 7, -8 ), 'no tag opening inside the style' );
	}

	// ------------------------------------------------------------ cleaning a selector

	public function test_clean_selector_keeps_what_a_selector_needs() {
		foreach ( array( '.card', '#hero .item', '.a > .b', '.a + .b', '.a ~ .b', '.a, .b', 'li:nth-child(2)', '[data-x="1"]', "[data-x='1']", 'a[href^="http"]', 'a[href$=".pdf"]', '*', '.a:not(.b)', '[lang|="en"]' ) as $selector ) {
			$this->assertSame( $selector, Imagint_Extend_Stagger::clean_selector( $selector ), $selector );
		}
	}

	public function test_clean_selector_drops_everything_else() {
		// The braces go, so a rule cannot be opened or closed; what is left is only text.
		$this->assertSame( '.acolor: red', Imagint_Extend_Stagger::clean_selector( '.a{color: red}' ) );
		$this->assertStringNotContainsString( '<', Imagint_Extend_Stagger::clean_selector( '.a</style>' ) );
		foreach ( array( '{', '}', ';', '<', '\\', '/', '@', '`', '!', '%', '&', '?' ) as $char ) {
			$this->assertStringNotContainsString( $char, Imagint_Extend_Stagger::clean_selector( '.a' . $char . '.b' ), $char );
		}
	}

	public function test_clean_selector_tidies_spaces_and_limits_the_length() {
		$this->assertSame( '.a .b', Imagint_Extend_Stagger::clean_selector( "  .a \n\t .b  " ) );
		$this->assertSame( '', Imagint_Extend_Stagger::clean_selector( '   ' ) );
		$this->assertSame( '', Imagint_Extend_Stagger::clean_selector( null ) );
		$this->assertSame( 200, strlen( Imagint_Extend_Stagger::clean_selector( str_repeat( '.a', 300 ) ) ) );
	}

	public function test_children_css_puts_the_container_class_in_front_of_every_part() {
		$this->assertSame(
			array( '.h .a', '.h .b > .c' ),
			Imagint_Extend_Stagger::children_css( '.h', '.a, .b > .c' )
		);
		$this->assertSame(
			array( '.h .a' ),
			Imagint_Extend_Stagger::children_css( '.h', ' ,.a, , ' )
		);
		$defaults = Imagint_Extend_Stagger::children_css( '.h', '' );
		$this->assertCount( 4, $defaults );
		$this->assertSame( '.h > .elementor-element', $defaults[0] );
	}

	public function test_a_custom_selector_that_cleans_to_nothing_uses_the_default_children() {
		list( $html, $el ) = $this->render( 'container', array( 'imagint_isg_selector' => '{};<' ), 'q' );
		$this->assertSame( '', $this->attrs( $el )['data-isg-selector'] );
		$this->assertStringContainsString( '.elementor-element-q:not(.imagint-isg-ready) > .e-con-inner > .elementor-element', $html );
	}

	// ------------------------------------------------------------ Turn Off On Tablet / Mobile

	public function test_on_everywhere_prints_one_plain_block_and_no_media_attribute() {
		list( $html, $el ) = $this->render( 'container', array() );
		$this->assertArrayNotHasKey( 'data-isg-media', $this->attrs( $el ) );
		$this->assertSame( 1, substr_count( $html, '@media' ) );
		$this->assertStringContainsString( '@media (scripting:enabled){', $html );
	}

	public function test_off_on_tablet_hides_the_children_on_desktop_and_mobile_only() {
		list( $html, $el ) = $this->render( 'container', array( 'imagint_isg_off_tablet' => 'yes' ) );
		$this->assertSame( '(min-width:1025px), (max-width:767.98px)', $this->attrs( $el )['data-isg-media'] );
		$this->assertStringContainsString( '@media (scripting:enabled) and (min-width:1025px){', $html );
		$this->assertStringContainsString( '@media (scripting:enabled) and (max-width:767.98px){', $html );
		$this->assertStringNotContainsString( '1024.98px', $html );
		$this->assertSame( 1, substr_count( $html, '@keyframes imagint-isg-failsafe' ) );
	}

	public function test_off_on_mobile_hides_the_children_on_desktop_and_tablet_only() {
		list( $html, $el ) = $this->render( 'container', array( 'imagint_isg_off_mobile' => 'yes' ) );
		$this->assertSame( '(min-width:1025px), (min-width:768px) and (max-width:1024.98px)', $this->attrs( $el )['data-isg-media'] );
		$this->assertStringNotContainsString( '(max-width:767.98px)', $html );
	}

	public function test_off_on_both_leaves_the_effect_on_desktop_only() {
		list( $html, $el ) = $this->render(
			'container',
			array(
				'imagint_isg_off_tablet' => 'yes',
				'imagint_isg_off_mobile' => 'yes',
			)
		);
		$this->assertSame( '(min-width:1025px)', $this->attrs( $el )['data-isg-media'] );
		$this->assertSame( 1, substr_count( $html, '@media' ) );
		$this->assertStringContainsString( '@media (scripting:enabled) and (min-width:1025px){', $html );
	}

	public function test_every_limited_block_has_the_same_rule_and_the_same_safe_selector() {
		list( $html ) = $this->render( 'container', array( 'imagint_isg_off_tablet' => 'yes' ), 'abc' );
		$this->assertSame( 2, substr_count( $html, 'opacity:0;animation:imagint-isg-failsafe 0s linear 4s forwards}' ) );
		$this->assertSame( 8, substr_count( $html, '.elementor-element-abc:not(.imagint-isg-ready)' ) );
	}
}
