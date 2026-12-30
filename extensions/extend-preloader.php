<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Page Preloader
 *
 * A loading cover (spinner, dots, progress bar, pulse or percentage counter, with an optional logo
 * and text) that stays on screen while the first page of a visit loads, then leaves with a fade, a
 * slide up or a curtain. Switched on and tuned in Imagint Addons > Settings > Page preloader.
 *
 * How it works
 *  - The markup is printed once, right after <body> opens (wp_body_open), and is hidden by CSS.
 *  - A tiny script in <head> adds the class imagint-pl on <html> before the first paint, which is
 *    what shows the cover. It does that only when the visitor should see it: not with reduced
 *    motion, not when the visitor arrived by a Page Transitions click, and (when the setting says
 *    "once per session") not when it was already shown in this browser session. The same head
 *    script removes the class after the longest wait, so a script error can never leave a visitor
 *    looking at a cover.
 *  - assets/preloader/preloader.js moves the progress, waits for the window load event and the
 *    minimum time, then starts the exit and removes the cover.
 *
 * Needs a theme that calls wp_body_open() (Hello Elementor and the Elementor Canvas templates do).
 * Without it nothing is printed and the page loads as usual.
 *
 * Never runs in the admin, the Elementor editor or preview, the Customizer, embeds or feeds.
 *
 * Filters:
 *   imagint_preloader_enabled ( bool ) return false to switch it off on a given page.
 */
class Imagint_Extend_Preloader {

	const STYLE_HANDLE  = 'imagint-preloader-style';
	const SCRIPT_HANDLE = 'imagint-preloader';

	/** Longest the exit animation takes (milliseconds), matching the CSS. */
	const EXIT_MS = 650;

	public function __construct() {
		// Priority 0: runs before the Page Transitions head script, which removes its flag.
		add_action( 'wp_head', array( $this, 'print_head_script' ), 0 );
		add_action( 'wp_body_open', array( $this, 'print_markup' ), 1 );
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

	/** The settings, cleaned to values the output can trust. */
	public static function options( $o = null ) {
		if ( null === $o ) {
			$o = Admin_Menu::get_settings();
		}

		$style = isset( $o['pl_style'] ) ? (string) $o['pl_style'] : 'spinner';
		$exit  = isset( $o['pl_exit'] ) ? (string) $o['pl_exit'] : 'fade';
		$bg    = isset( $o['pl_bg'] ) ? sanitize_hex_color( $o['pl_bg'] ) : '';
		$fg    = isset( $o['pl_color'] ) ? sanitize_hex_color( $o['pl_color'] ) : '';
		$logo  = isset( $o['pl_logo'] ) ? esc_url_raw( (string) $o['pl_logo'], array( 'http', 'https' ) ) : '';
		$min   = isset( $o['pl_min'] ) ? (int) $o['pl_min'] : 600;
		$max   = isset( $o['pl_max'] ) ? (int) $o['pl_max'] : 6000;
		$size  = isset( $o['pl_size'] ) ? (int) $o['pl_size'] : 64;
		$scope = isset( $o['pl_scope'] ) ? (string) $o['pl_scope'] : 'all';

		return array(
			'enabled' => isset( $o['pl_enabled'] ) && 'yes' === $o['pl_enabled'],
			'style'   => isset( Admin_Menu::preloader_styles()[ $style ] ) ? $style : 'spinner',
			'exit'    => isset( Admin_Menu::preloader_exits()[ $exit ] ) ? $exit : 'fade',
			'bg'      => $bg ? $bg : '#ffffff',
			'fg'      => $fg ? $fg : '#6a4df0',
			'logo'    => $logo ? $logo : '',
			'text'    => isset( $o['pl_text'] ) ? substr( sanitize_text_field( (string) $o['pl_text'] ), 0, 60 ) : '',
			'size'    => max( 24, min( 300, $size ) ),
			'min'     => max( 0, min( 5000, $min ) ),
			'max'     => max( 1000, min( 15000, $max ) ),
			'once'    => ! isset( $o['pl_once'] ) || 'yes' === $o['pl_once'],
			'scope'   => 'home' === $scope ? 'home' : 'all',
		);
	}

	private function should_run() {
		$o = self::options();
		if ( ! $o['enabled'] || is_admin() || is_customize_preview() || is_embed() || is_feed() || $this->in_editor() ) {
			return false;
		}
		if ( 'home' === $o['scope'] && ! ( is_front_page() || is_home() ) ) {
			return false;
		}
		return (bool) apply_filters( 'imagint_preloader_enabled', true );
	}

	public function enqueue_assets() {
		if ( ! $this->should_run() ) {
			return;
		}

		$o = self::options();

		wp_enqueue_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/preloader/preloader.css' ), array(), Assets_Loader::version( 'assets/preloader/preloader.css' ) );

		wp_enqueue_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/preloader/preloader.js' ), array(), Assets_Loader::version( 'assets/preloader/preloader.js' ), true );
		wp_add_inline_script(
			self::SCRIPT_HANDLE,
			'window.imagintPreloader=' . wp_json_encode(
				array(
					'min'    => $o['min'],
					'max'    => $o['max'],
					'once'   => $o['once'],
					'exitMs' => self::EXIT_MS,
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Adds the class on <html> before the first paint. Everything it prints is a whole number or a
	 * true / false chosen by this class, never text a visitor or an administrator typed.
	 */
	public function print_head_script() {
		if ( ! $this->should_run() ) {
			return;
		}

		$o    = self::options();
		$once = $o['once'] ? 'true' : 'false';
		$fail = (int) $o['max'] + 1500;

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<script>(function(){var d=document.documentElement;'
			. 'try{if(window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches){return;}}catch(e){}'
			. 'try{if(' . $once . '&&sessionStorage.getItem("imagint_pl")){return;}'
			. 'if(sessionStorage.getItem("imagint_pt")){return;}}catch(e){if(' . $once . '){return;}}'
			. 'd.classList.add("imagint-pl");'
			. 'setTimeout(function(){d.classList.remove("imagint-pl");},' . $fail . ');'
			. '})();</script>' . "\n";
		// phpcs:enable
	}

	/** The cover itself. Hidden by CSS until the head script adds the class on <html>. */
	public function print_markup() {
		if ( ! $this->should_run() ) {
			return;
		}

		$o = self::options();

		$vars = sprintf(
			'--imagint-pl-bg:%1$s;--imagint-pl-fg:%2$s;--imagint-pl-size:%3$dpx;--imagint-pl-p:0',
			$o['bg'],
			$o['fg'],
			$o['size']
		);

		$html  = '<div id="imagint-preloader" class="imagint-pl-box imagint-pl--' . esc_attr( $o['style'] ) . ' imagint-pl-exit--' . esc_attr( $o['exit'] ) . '" style="' . esc_attr( $vars ) . '" role="status" aria-live="polite">';
		$html .= '<div class="imagint-pl-inner">';

		if ( '' !== $o['logo'] ) {
			$html .= '<img class="imagint-pl-logo" src="' . esc_url( $o['logo'] ) . '" alt="" decoding="async" />';
		}

		switch ( $o['style'] ) {
			case 'dots':
				$html .= '<span class="imagint-pl-dots" aria-hidden="true"><i></i><i></i><i></i></span>';
				break;
			case 'bar':
				$html .= '<span class="imagint-pl-bar" aria-hidden="true"><i></i></span>';
				break;
			case 'pulse':
				$html .= '<span class="imagint-pl-pulse" aria-hidden="true"></span>';
				break;
			case 'counter':
				$html .= '<span class="imagint-pl-count" aria-hidden="true"><span data-imagint-pl-count>0</span>%</span>';
				break;
			default:
				$html .= '<span class="imagint-pl-ring" aria-hidden="true"></span>';
		}

		if ( '' !== $o['text'] ) {
			$html .= '<span class="imagint-pl-text">' . esc_html( $o['text'] ) . '</span>';
		}

		$html .= '<span class="imagint-pl-sr">' . esc_html__( 'Loading', 'elementor-addon' ) . '</span>';
		$html .= '</div>';

		if ( 'curtain' === $o['exit'] ) {
			$html .= '<span class="imagint-pl-panel imagint-pl-panel--a" aria-hidden="true"></span><span class="imagint-pl-panel imagint-pl-panel--b" aria-hidden="true"></span>';
		}

		$html .= '</div>' . "\n";

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts.
	}
}

new Imagint_Extend_Preloader();
