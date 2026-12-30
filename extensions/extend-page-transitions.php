<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Page Transitions
 *
 * A short effect (fade, slide up or curtain) when a visitor clicks a link to another
 * page of the site. Switched on and tuned in Imagint Addons > Settings > Page transitions.
 *
 * How it works
 *  - The cover is drawn by the <html> element's own ::before / ::after, so no markup is
 *    added to the page.
 *  - A tiny script in <head> adds the classes on <html>. When the visitor arrived by
 *    clicking a link of this site (a flag in sessionStorage, valid for six seconds), the
 *    page starts covered, so the new page never flashes before the effect; the footer script
 *    lifts the cover. The same head script also lifts it after four seconds no matter what,
 *    so a script error can never leave a visitor looking at a blank cover.
 *  - The first visit and every visit that does not come from a link click show no effect.
 *
 * Shared-element morph (optional): assets/page-transitions/page-morph.js uses cross-document
 * View Transitions so a clicked card image grows into the next page's main image. Other
 * links keep the cover effect.
 *
 * Never runs in the admin, the Elementor editor or preview, the Customizer or embeds, and
 * not for visitors who ask their device for reduced motion.
 *
 * Filters:
 *   imagint_page_transitions_enabled ( bool ) return false to switch it off on a given page.
 */
class Imagint_Extend_Page_Transitions {

	const STYLE_HANDLE  = 'imagint-page-transitions-style';
	const SCRIPT_HANDLE = 'imagint-page-transitions';

	/** Seconds a click flag stays valid, and the longest a cover may stay (head script). */
	const FLAG_SECONDS = 6;
	const FAILSAFE_MS  = 4000;

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 20 );
		add_action( 'wp_head', array( $this, 'print_head_script' ), 1 );
		add_action( 'wp_footer', array( $this, 'print_morph_marker' ), 1 );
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
		if ( 'yes' !== $o['pt_enabled'] || is_admin() || is_customize_preview() || is_embed() || is_feed() || $this->in_editor() ) {
			return false;
		}
		return (bool) apply_filters( 'imagint_page_transitions_enabled', true );
	}

	private function style() {
		$o = Admin_Menu::get_settings();
		return in_array( $o['pt_style'], array( 'fade', 'slide', 'curtain' ), true ) ? $o['pt_style'] : 'fade';
	}

	public function enqueue_assets() {
		if ( ! $this->should_run() ) {
			return;
		}

		$o     = Admin_Menu::get_settings();
		$color = sanitize_hex_color( $o['pt_color'] ) ? $o['pt_color'] : '#ffffff';
		$dur   = max( 150, min( 1500, (int) $o['pt_duration'] ) );

		wp_enqueue_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/page-transitions/page-transitions.css' ), array(), Assets_Loader::version( 'assets/page-transitions/page-transitions.css' ) );
		wp_add_inline_style( self::STYLE_HANDLE, sprintf( 'html{--imagint-pt-color:%1$s;--imagint-pt-dur:%2$dms}', $color, $dur ) );

		wp_enqueue_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/page-transitions/page-transitions.js' ), array(), Assets_Loader::version( 'assets/page-transitions/page-transitions.js' ), true );
		wp_add_inline_script(
			self::SCRIPT_HANDLE,
			'window.imagintPageTransitions=' . wp_json_encode(
				array(
					'duration' => $dur,
					'exclude'  => (string) $o['pt_exclude'],
					'flagTtl'  => self::FLAG_SECONDS * 1000,
				)
			) . ';',
			'before'
		);

		if ( $this->morph_on() ) {
			$this->enqueue_morph( $o, $dur );
		}
	}

	private function morph_on() {
		$o = Admin_Menu::get_settings();
		return isset( $o['pt_morph'] ) && 'yes' === $o['pt_morph'];
	}

	/** Loads the morph script in <head> and switches cross-document view transitions on. */
	private function enqueue_morph( $o, $dur ) {
		$src = 'assets/page-transitions/page-morph.js';
		wp_enqueue_script( 'imagint-page-morph', Assets_Loader::url( $src ), array(), Assets_Loader::version( $src ), false );
		wp_add_inline_script(
			'imagint-page-morph',
			'window.imagintPageMorph=' . wp_json_encode(
				array(
					'main'    => isset( $o['pt_morph_selector'] ) ? (string) $o['pt_morph_selector'] : '',
					'exclude' => (string) $o['pt_exclude'],
				)
			) . ';',
			'before'
		);
		wp_add_inline_style( self::STYLE_HANDLE, self::morph_css( $dur ) );
	}

	public static function morph_css( $dur ) {
		$dur = (int) $dur;
		return '@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}}'
			. '::view-transition-group(*){animation-duration:' . $dur . 'ms}'
			. '::view-transition-old(imagint-morph),::view-transition-new(imagint-morph){height:100%;object-fit:cover}';
	}

	/** Holds the first paint until the page body is read, so the main image can be found. */
	public function print_morph_marker() {
		if ( $this->should_run() && $this->morph_on() ) {
			echo '<span id="imagint-vt-ready" hidden></span>';
		}
	}

	/**
	 * Adds the classes on <html> before the first paint. Everything it prints comes from this
	 * class (a style name from a fixed list and two numbers), never from visitor input.
	 */
	public function print_head_script() {
		if ( ! $this->should_run() ) {
			return;
		}

		$style = $this->style();

		if ( $this->morph_on() ) {
			echo '<link rel="expect" blocking="render" href="#imagint-vt-ready">' . "\n";
		}

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<script>(function(){try{var d=document.documentElement;'
			. 'if(window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches){return;}'
			. 'd.classList.add("imagint-pt","imagint-pt--' . $style . '");'
			. 'var t=sessionStorage.getItem("imagint_pt");sessionStorage.removeItem("imagint_pt");'
			. 'if(t&&Date.now()-parseInt(t,10)<' . (int) ( self::FLAG_SECONDS * 1000 ) . '){d.classList.add("imagint-pt-in");'
			. 'setTimeout(function(){d.classList.remove("imagint-pt-in");},' . (int) self::FAILSAFE_MS . ');}'
			. '}catch(e){}})();</script>' . "\n";
		// phpcs:enable
	}
}

new Imagint_Extend_Page_Transitions();
