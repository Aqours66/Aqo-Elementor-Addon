<?php
/**
 * Stand-ins for the parts of WordPress and Elementor that the animation extensions (Stagger,
 * Hover Effects, Animated Gradient) touch while rendering. Load it with require_once from a
 * test that runs in its own process.
 *
 * - $GLOBALS['eaa_anim']['hooks']   add_action() calls: [ hook, callback ]
 * - $GLOBALS['eaa_anim']['enqueued'] handles that were enqueued
 * - $GLOBALS['eaa_anim']['inline']   wp_add_inline_style(): handle => css
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$GLOBALS['eaa_anim'] = array(
	'hooks'    => array(),
	'enqueued' => array(),
	'inline'   => array(),
);

if ( ! function_exists( '__' ) ) {
	function __( $text ) {
		return $text;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback ) {
		$GLOBALS['eaa_anim']['hooks'][] = array( $hook, $callback );
	}
}
if ( ! function_exists( 'wp_script_is' ) ) {
	function wp_script_is() {
		return false;
	}
	function wp_style_is() {
		return false;
	}
	function wp_register_script() {}
	function wp_register_style() {}
	function wp_enqueue_script( $handle ) {
		$GLOBALS['eaa_anim']['enqueued'][] = $handle;
	}
	function wp_enqueue_style( $handle ) {
		$GLOBALS['eaa_anim']['enqueued'][] = $handle;
	}
	function wp_add_inline_style( $handle, $css ) {
		$GLOBALS['eaa_anim']['inline'][ $handle ] = $css;
	}
}

if ( ! class_exists( 'Assets_Loader' ) ) {
	class Assets_Loader {
		public static function url( $path ) {
			return 'https://example.test/' . $path;
		}
		public static function version( $path ) {
			return '1';
		}
	}
}

/** Just enough of an Elementor element for before_render(). */
class Eaa_Fake_Element {
	public $attributes = array();
	private $name;
	private $id;
	private $settings;

	public function __construct( $name, $id, array $settings ) {
		$this->name     = $name;
		$this->id       = $id;
		$this->settings = $settings;
	}
	public function get_name() {
		return $this->name;
	}
	public function get_id() {
		return $this->id;
	}
	public function get_settings( $key = null ) {
		return null === $key ? $this->settings : ( isset( $this->settings[ $key ] ) ? $this->settings[ $key ] : null );
	}
	public function get_settings_for_display() {
		return $this->settings;
	}
	public function add_render_attribute( $element, $key, $value = null ) {
		$pairs = is_array( $key ) ? $key : array( $key => $value );
		foreach ( $pairs as $k => $v ) {
			$this->attributes[ $element ][ $k ] = $v;
		}
	}
}
