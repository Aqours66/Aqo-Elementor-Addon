<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Page Helpers
 *
 * Two small site-wide helpers, both switched on in Imagint Addons > Settings:
 *  - a Back to top button (appears after the visitor scrolls down)
 *  - a reading progress bar (fixed to the top or bottom of the screen)
 *
 * The extension prints one tiny block of markup in the footer and loads one
 * small CSS file and one small script, only on pages where a helper is shown.
 * Colors and sizes are passed as CSS custom properties.
 */
class Imagint_Extend_Page_Helpers {

	const STYLE_HANDLE  = 'imagint-page-helpers-style';
	const SCRIPT_HANDLE = 'imagint-page-helpers-script';

	/** @var array|null Settings of this request. */
	private $opts = null;

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 20 );
		add_action( 'wp_footer', array( $this, 'render' ), 5 );
	}

	private function options() {
		if ( null === $this->opts ) {
			$this->opts = Admin_Menu::get_settings();
		}
		return $this->opts;
	}

	/** Never inside the Elementor editor or its preview. */
	private function in_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	private function show_button() {
		$o = $this->options();
		return 'yes' === $o['btt_enabled'] && ! $this->in_editor();
	}

	private function show_progress() {
		$o = $this->options();
		if ( 'yes' !== $o['rp_enabled'] || $this->in_editor() ) {
			return false;
		}
		switch ( $o['rp_scope'] ) {
			case 'all':
				return true;
			case 'singular':
				return is_singular();
			default:
				return is_singular( 'post' );
		}
	}

	public function enqueue_assets() {
		if ( ! $this->show_button() && ! $this->show_progress() ) {
			return;
		}
		wp_enqueue_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/page-helpers/page-helpers.css' ), array(), Assets_Loader::version( 'assets/page-helpers/page-helpers.css' ) );
		wp_enqueue_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/page-helpers/page-helpers.js' ), array(), Assets_Loader::version( 'assets/page-helpers/page-helpers.js' ), true );
	}

	public function render() {
		$o = $this->options();

		if ( $this->show_progress() ) {
			$style = sprintf(
				'--imagint-rp-h:%dpx;--imagint-rp-color:%s;',
				(int) $o['rp_height'],
				sanitize_hex_color( $o['rp_color'] ) ? $o['rp_color'] : '#6a4df0'
			);
			printf(
				'<div class="imagint-progress imagint-progress--%1$s" style="%2$s" data-selector="%3$s" aria-hidden="true"><span></span></div>',
				'bottom' === $o['rp_position'] ? 'bottom' : 'top',
				esc_attr( $style ),
				esc_attr( $o['rp_selector'] )
			);
		}

		if ( $this->show_button() ) {
			$style = sprintf(
				'--imagint-btt-size:%dpx;--imagint-btt-edge:%dpx;--imagint-btt-bg:%s;--imagint-btt-fg:%s;',
				(int) $o['btt_size'],
				(int) $o['btt_edge'],
				sanitize_hex_color( $o['btt_bg'] ) ? $o['btt_bg'] : '#6a4df0',
				sanitize_hex_color( $o['btt_fg'] ) ? $o['btt_fg'] : '#ffffff'
			);
			printf(
				'<button type="button" class="imagint-btt imagint-btt--%1$s imagint-btt--%2$s" style="%3$s" data-offset="%4$d" aria-label="%5$s" tabindex="-1" aria-hidden="true"><svg viewBox="0 0 24 24" width="50%%" height="50%%" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>',
				'left' === $o['btt_position'] ? 'left' : 'right',
				'rounded' === $o['btt_shape'] ? 'rounded' : 'circle',
				esc_attr( $style ),
				(int) $o['btt_offset'],
				esc_attr__( 'Back to top', 'elementor-addon' )
			);
		}
	}
}

new Imagint_Extend_Page_Helpers();
