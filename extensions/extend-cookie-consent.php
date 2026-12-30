<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Cookie Consent
 *
 * A cookie notice with a preferences dialog (GDPR / ePrivacy style) for the whole site. Switched on
 * and set up in Imagint Addons > Settings > Cookie consent.
 *
 * What it does
 *  - Shows a bar, box or centred dialog until the visitor chooses. "Reject all" is as easy to reach
 *    as "Accept all", and nothing optional is ticked in advance.
 *  - Remembers the choice in one first-party cookie (default 180 days). Changing the Version
 *    setting asks everyone again.
 *  - Holds back the scripts pasted in Settings (per category) and any
 *    <script type="text/plain" data-imagint-consent="analytics"> or
 *    <iframe data-imagint-consent="marketing" data-src="..."> on the page, until the visitor allows
 *    that category.
 *  - Sends Google Consent Mode v2 (all denied by default, updated on a choice).
 *  - Reopens from the small floating button, the [imagint_cookie_settings] shortcode, or any
 *    element with the class imagint-cookie-settings or a link to #cookie-settings.
 *
 * The notice is drawn by the script from a small settings object, so full-page caching is safe.
 * It never runs in the admin, the Elementor editor or preview, the Customizer or embeds.
 *
 * Filters:
 *   imagint_cookie_consent_enabled ( bool ) return false to switch it off on a given page.
 *   plus the two filters of Imagint_Cookie_Consent (categories and strings).
 *
 * Limits worth knowing: this tool does the asking and the holding back. It cannot find which cookies
 * a site sets, and it cannot delete cookies a script already set (a withdrawn category reloads the
 * page, so its scripts do not run again).
 */
class Imagint_Extend_Cookie_Consent {

	const STYLE_HANDLE  = 'imagint-cookie-consent-style';
	const SCRIPT_HANDLE = 'imagint-cookie-consent';

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 20 );
		add_action( 'wp_head', array( $this, 'print_consent_mode' ), 1 );
		add_action( 'wp_footer', array( $this, 'print_gated_scripts' ), 5 );
		add_shortcode( 'imagint_cookie_settings', array( $this, 'shortcode' ) );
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
		if ( 'yes' !== $o['cc_enabled'] || is_admin() || is_customize_preview() || is_embed() || is_feed() || $this->in_editor() ) {
			return false;
		}
		return (bool) apply_filters( 'imagint_cookie_consent_enabled', true );
	}

	public function enqueue_assets() {
		if ( ! $this->should_run() ) {
			return;
		}

		$o = Admin_Menu::get_settings();

		$style = 'assets/cookie-consent/cookie-consent.css';
		$js    = 'assets/cookie-consent/cookie-consent.js';

		wp_enqueue_style( self::STYLE_HANDLE, Assets_Loader::url( $style ), array(), Assets_Loader::version( $style ) );
		wp_add_inline_style( self::STYLE_HANDLE, Imagint_Cookie_Consent::css_vars( $o ) );

		wp_enqueue_script( self::SCRIPT_HANDLE, Assets_Loader::url( $js ), array(), Assets_Loader::version( $js ), true );
		wp_add_inline_script( self::SCRIPT_HANDLE, 'window.imagintCookieConsent=' . Imagint_Cookie_Consent::json( Imagint_Cookie_Consent::config( $o ) ) . ';', 'before' );
	}

	/**
	 * Google Consent Mode v2 defaults, before any Google tag. The code is a file of this plugin;
	 * the only values added are a cookie name, a version made of safe characters and a number.
	 */
	public function print_consent_mode() {
		if ( ! $this->should_run() ) {
			return;
		}
		$o = Admin_Menu::get_settings();
		if ( 'yes' !== $o['cc_gcm'] ) {
			return;
		}

		$file = ELEMENTOR_ADDON_PATH . Assets_Loader::src( 'assets/cookie-consent/consent-mode.js' );
		$code = is_readable( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( '' === $code ) {
			return;
		}

		$head = array(
			'name'    => Imagint_Cookie_Consent::COOKIE,
			'version' => Imagint_Cookie_Consent::version( $o ),
			'days'    => Imagint_Cookie_Consent::days( $o ),
		);

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<script>window.imagintConsentHead=' . Imagint_Cookie_Consent::json( $head ) . ';' . $code . "</script>\n";
		// phpcs:enable
	}

	/** The scripts pasted in Settings, inert until their category is allowed. */
	public function print_gated_scripts() {
		if ( ! $this->should_run() ) {
			return;
		}
		$o = Admin_Menu::get_settings();

		foreach ( array_keys( Imagint_Cookie_Consent::categories( $o ) ) as $cat ) {
			$key = 'cc_scripts_' . $cat;
			if ( empty( $o[ $key ] ) ) {
				continue;
			}
			// The site owner's own code, edited only by users who may post unfiltered HTML.
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo Imagint_Cookie_Consent::gate_scripts( $o[ $key ], $cat ) . "\n";
		}
	}

	/**
	 * [imagint_cookie_settings label="Cookie settings" style="link|button"]
	 * A link or button that opens the preferences, for a footer or the privacy page.
	 */
	public function shortcode( $atts ) {
		if ( ! $this->should_run() && ! $this->in_editor() ) {
			return '';
		}

		$atts  = shortcode_atts(
			array(
				'label' => __( 'Cookie settings', 'elementor-addon' ),
				'style' => 'link',
			),
			$atts,
			'imagint_cookie_settings'
		);
		$class = 'imagint-cookie-settings' . ( 'button' === $atts['style'] ? ' imagint-cc__btn imagint-cc__btn--solid' : '' );

		return '<button type="button" class="' . esc_attr( $class ) . '"'
			. ( 'button' === $atts['style'] ? '' : ' style="background:none;border:0;padding:0;font:inherit;color:inherit;text-decoration:underline;cursor:pointer"' )
			. '>' . esc_html( $atts['label'] ) . '</button>';
	}
}

new Imagint_Extend_Cookie_Consent();
