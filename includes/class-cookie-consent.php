<?php
/**
 * Cookie consent: the data side.
 *
 * Everything the Cookie Consent extension (extensions/extend-cookie-consent.php) needs to know,
 * kept apart from WordPress hooks so it can be tested on its own and used when the Settings page
 * is saved, even if the extension is switched off:
 *
 *  - which cookie categories the visitor is asked about, and their texts
 *  - the settings sent to the front-end script
 *  - the scripts a site owner pastes per category (only <script> tags are kept) and how they are
 *    held back until the visitor agrees
 *  - the colour variables
 *
 * Filters:
 *   imagint_cookie_consent_categories ( array $cats ) change the optional categories (id => label, desc).
 *   imagint_cookie_consent_strings    ( array $t )     change any text shown to the visitor.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Cookie_Consent {

	/** First-party cookie that holds the visitor's choice. Strictly necessary, so it is set without asking. */
	const COOKIE = 'imagint_consent';

	/** Longest block of pasted scripts kept for one category. */
	const MAX_SCRIPTS = 20000;

	/** Notice layouts. */
	public static function layouts() {
		return array( 'bar-bottom', 'bar-top', 'box-left', 'box-right', 'modal' );
	}

	/**
	 * Reads one setting, with a fallback.
	 *
	 * @param array  $o       Settings.
	 * @param string $key     Key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	private static function opt( array $o, $key, $default = '' ) {
		return isset( $o[ $key ] ) && '' !== $o[ $key ] ? $o[ $key ] : $default;
	}

	/**
	 * Reads a yes / empty switch. A switch that is saved empty is off; only a missing one uses the fallback.
	 *
	 * @param array  $o       Settings.
	 * @param string $key     Key.
	 * @param bool   $default Fallback when the setting does not exist yet.
	 * @return bool
	 */
	private static function flag( array $o, $key, $default ) {
		return array_key_exists( $key, $o ) ? 'yes' === $o[ $key ] : (bool) $default;
	}

	/**
	 * The optional categories and the setting key that switches each on.
	 *
	 * @return array id => array( label, desc, setting )
	 */
	public static function category_defs() {
		return array(
			'preferences' => array(
				'label'   => __( 'Preferences', 'elementor-addon' ),
				'desc'    => __( 'Remember choices you make on the site, such as your language or region.', 'elementor-addon' ),
				'setting' => 'cc_cat_preferences',
			),
			'analytics'   => array(
				'label'   => __( 'Statistics', 'elementor-addon' ),
				'desc'    => __( 'Help us understand how visitors use the site, so we can improve it.', 'elementor-addon' ),
				'setting' => 'cc_cat_analytics',
			),
			'marketing'   => array(
				'label'   => __( 'Marketing', 'elementor-addon' ),
				'desc'    => __( 'Used to show you relevant ads and to measure how well they work, on this and other sites.', 'elementor-addon' ),
				'setting' => 'cc_cat_marketing',
			),
		);
	}

	/**
	 * The categories the visitor is asked about (those switched on in Settings).
	 *
	 * @param array $o Settings.
	 * @return array id => array( label, desc )
	 */
	public static function categories( array $o ) {
		$out = array();
		foreach ( self::category_defs() as $id => $def ) {
			if ( 'yes' === ( isset( $o[ $def['setting'] ] ) ? $o[ $def['setting'] ] : '' ) ) {
				$out[ $id ] = array(
					'label' => $def['label'],
					'desc'  => $def['desc'],
				);
			}
		}
		$out = apply_filters( 'imagint_cookie_consent_categories', $out );
		return is_array( $out ) ? $out : array();
	}

	/**
	 * Every text shown to the visitor. A box left empty in Settings uses the translated default.
	 *
	 * @param array $o Settings.
	 * @return array
	 */
	public static function strings( array $o ) {
		$policy = trim( (string) self::opt( $o, 'cc_policy_url', '' ) );
		if ( '' === $policy && function_exists( 'get_privacy_policy_url' ) ) {
			$policy = (string) get_privacy_policy_url();
		}

		$t = array(
			'title'      => self::opt( $o, 'cc_title', __( 'We value your privacy', 'elementor-addon' ) ),
			'message'    => self::opt( $o, 'cc_message', __( 'We use cookies to make this site work and, with your permission, to measure traffic and show relevant content. You can accept all, reject all, or choose what to allow.', 'elementor-addon' ) ),
			'accept'     => self::opt( $o, 'cc_accept_label', __( 'Accept all', 'elementor-addon' ) ),
			'reject'     => self::opt( $o, 'cc_reject_label', __( 'Reject all', 'elementor-addon' ) ),
			'customize'  => self::opt( $o, 'cc_customize_label', __( 'Customize', 'elementor-addon' ) ),
			'save'       => self::opt( $o, 'cc_save_label', __( 'Save choices', 'elementor-addon' ) ),
			'policy'     => __( 'Cookie policy', 'elementor-addon' ),
			'policyUrl'  => $policy,
			'prefsTitle' => __( 'Cookie preferences', 'elementor-addon' ),
			'prefsIntro' => __( 'Choose which cookies you allow. You can change your mind at any time.', 'elementor-addon' ),
			'always'     => __( 'Always active', 'elementor-addon' ),
			'close'      => __( 'Close', 'elementor-addon' ),
			'fab'        => __( 'Cookie settings', 'elementor-addon' ),
			/* translators: %s: cookie category, for example "marketing" */
			'blocked'    => __( 'This content needs %s cookies.', 'elementor-addon' ),
			/* translators: %s: cookie category, for example "marketing" */
			'allow'      => __( 'Allow %s cookies', 'elementor-addon' ),
		);

		$t = apply_filters( 'imagint_cookie_consent_strings', $t );
		return is_array( $t ) ? $t : array();
	}

	/**
	 * Days the choice is remembered (30 to 395).
	 *
	 * @param array $o Settings.
	 * @return int
	 */
	public static function days( array $o ) {
		$d = isset( $o['cc_days'] ) && is_numeric( $o['cc_days'] ) ? (int) $o['cc_days'] : 180;
		return max( 30, min( 395, $d ) );
	}

	/**
	 * Version stored with a choice. Changing the Version setting, or the list of categories,
	 * makes everyone choose again.
	 *
	 * @param array $o Settings.
	 * @return string
	 */
	public static function version( array $o ) {
		$base = preg_replace( '/[^A-Za-z0-9._\-]/', '', (string) self::opt( $o, 'cc_version', '1' ) );
		$base = '' === $base ? '1' : substr( $base, 0, 20 );
		return $base . '.' . substr( md5( implode( ',', array_keys( self::categories( $o ) ) ) ), 0, 4 );
	}

	/**
	 * Settings for the front-end script (window.imagintCookieConsent).
	 *
	 * @param array $o Settings.
	 * @return array
	 */
	public static function config( array $o ) {
		$layout = self::opt( $o, 'cc_layout', 'bar-bottom' );
		$cats   = array();
		foreach ( self::categories( $o ) as $id => $c ) {
			$cats[] = array(
				'id'    => (string) $id,
				'label' => (string) $c['label'],
				'desc'  => (string) $c['desc'],
			);
		}

		return array(
			'name'      => self::COOKIE,
			'version'   => self::version( $o ),
			'days'      => self::days( $o ),
			'layout'    => in_array( $layout, self::layouts(), true ) ? $layout : 'bar-bottom',
			'reject'    => self::flag( $o, 'cc_reject', true ),
			'fab'       => self::flag( $o, 'cc_fab', true ),
			'fabPos'    => 'right' === self::opt( $o, 'cc_fab_pos', 'left' ) ? 'right' : 'left',
			'gcm'       => self::flag( $o, 'cc_gcm', true ),
			'necessary' => array(
				'label' => __( 'Strictly necessary', 'elementor-addon' ),
				'desc'  => __( 'These keep the site working: security, your cart and login, and remembering this choice. They cannot be switched off.', 'elementor-addon' ),
			),
			'cats'      => $cats,
			't'         => self::strings( $o ),
		);
	}

	/**
	 * JSON that is safe to print inside a <script> tag (no way to close the tag from a text).
	 *
	 * @param mixed $data Data.
	 * @return string
	 */
	public static function json( $data ) {
		return wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	}

	/**
	 * Colour and corner variables, as CSS.
	 *
	 * @param array $o Settings.
	 * @return string
	 */
	public static function css_vars( array $o ) {
		$hex = function ( $key, $fallback ) use ( $o ) {
			$c = isset( $o[ $key ] ) ? sanitize_hex_color( $o[ $key ] ) : '';
			return $c ? $c : $fallback;
		};
		$radius = isset( $o['cc_radius'] ) && is_numeric( $o['cc_radius'] ) ? max( 0, min( 40, (int) $o['cc_radius'] ) ) : 12;

		return sprintf(
			':root{--imagint-cc-bg:%1$s;--imagint-cc-text:%2$s;--imagint-cc-accent:%3$s;--imagint-cc-on-accent:%4$s;--imagint-cc-radius:%5$dpx}',
			$hex( 'cc_bg', '#ffffff' ),
			$hex( 'cc_text', '#1f2937' ),
			$hex( 'cc_accent', '#111827' ),
			$hex( 'cc_on_accent', '#ffffff' ),
			$radius
		);
	}

	/**
	 * The <script> tags in a pasted block. Everything else (a <noscript> pixel, loose text, a
	 * <style>) is dropped: it cannot be held back until consent, so it is not kept.
	 *
	 * @param string $raw Pasted code.
	 * @return string[]
	 */
	public static function extract_scripts( $raw ) {
		if ( ! is_string( $raw ) || false === stripos( $raw, '<script' ) ) {
			return array();
		}
		preg_match_all( '#<script\b[^>]*>.*?</script\s*>#is', $raw, $m );
		return $m[0];
	}

	/**
	 * What is stored for one category: the <script> tags only, one per line.
	 *
	 * @param string $raw Pasted code.
	 * @return string
	 */
	public static function clean_scripts( $raw ) {
		$clean = trim( implode( "\n", self::extract_scripts( $raw ) ) );
		return strlen( $clean ) > self::MAX_SCRIPTS ? '' : $clean;
	}

	/**
	 * Turns each stored <script> into an inert one that the front-end script runs once the
	 * visitor allows the category. Any type the pasted tag had is replaced.
	 *
	 * @param string $raw      Stored scripts.
	 * @param string $category Category id.
	 * @return string
	 */
	public static function gate_scripts( $raw, $category ) {
		$category = preg_replace( '/[^a-z_]/', '', strtolower( (string) $category ) );
		$out      = array();

		foreach ( self::extract_scripts( $raw ) as $tag ) {
			$out[] = preg_replace_callback(
				'#^<script\b([^>]*)>#i',
				function ( $m ) use ( $category ) {
					$attrs = preg_replace( '#\s(?:type|data-imagint-consent)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $m[1] );
					return '<script' . $attrs . ' type="text/plain" data-imagint-consent="' . $category . '">';
				},
				$tag,
				1
			);
		}

		return implode( "\n", $out );
	}
}
