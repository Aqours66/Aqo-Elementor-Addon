<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Smooth Scroll
 *
 * Soft, eased mouse-wheel and keyboard scrolling for the whole site, using the
 * Lenis library (MIT, bundled in assets/vendor/lenis/). Switched on and tuned in
 * Imagint Addons > Settings > Smooth scroll.
 *
 * It only runs on the live site: never inside the Elementor editor or preview,
 * the Customizer or the admin. The script also stays off for visitors whose
 * device asks for reduced motion, and it pauses itself while the page cannot
 * scroll (a popup, off-canvas menu or lightbox that locks the page).
 *
 * Filters:
 *   imagint_smooth_scroll_enabled ( bool ) return false to switch it off on a given page.
 */
class Imagint_Extend_Smooth_Scroll {

	const LIB_HANDLE    = 'imagint-lenis';
	const STYLE_HANDLE  = 'imagint-smooth-scroll-style';
	const SCRIPT_HANDLE = 'imagint-smooth-scroll';

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 20 );
	}

	/** Never inside the Elementor editor or its preview. */
	private function in_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	private function should_run() {
		$o = Admin_Menu::get_settings();
		if ( 'yes' !== $o['sm_enabled'] || is_admin() || is_customize_preview() || $this->in_editor() ) {
			return false;
		}
		return (bool) apply_filters( 'imagint_smooth_scroll_enabled', true );
	}

	public function enqueue_assets() {
		if ( ! $this->should_run() ) {
			return;
		}

		$o = Admin_Menu::get_settings();

		wp_enqueue_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/smooth-scroll/smooth-scroll.css' ), array(), Assets_Loader::version( 'assets/smooth-scroll/smooth-scroll.css' ) );

		// The library is a vendor file (always served as is), version 1.3.11.
		wp_enqueue_script( self::LIB_HANDLE, Assets_Loader::url( 'assets/vendor/lenis/lenis.min.js' ), array(), '1.3.11', true );
		wp_enqueue_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/smooth-scroll/smooth-scroll.js' ), array( self::LIB_HANDLE ), Assets_Loader::version( 'assets/smooth-scroll/smooth-scroll.js' ), true );

		$config = array(
			'duration' => max( 300, min( 3000, (int) $o['sm_duration'] ) ),
			'wheel'    => max( 30, min( 300, (int) $o['sm_wheel'] ) ),
			'touch'    => 'yes' === $o['sm_touch'],
			'anchors'  => 'yes' === $o['sm_anchors'],
			'offset'   => max( 0, min( 400, (int) $o['sm_offset'] ) ),
		);
		wp_add_inline_script( self::SCRIPT_HANDLE, 'window.imagintSmoothScroll=' . wp_json_encode( $config ) . ';', 'before' );
	}
}

new Imagint_Extend_Smooth_Scroll();
