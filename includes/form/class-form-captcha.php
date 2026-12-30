<?php
/**
 * Form captcha (Google reCAPTCHA v2 / v3, Cloudflare Turnstile, hCaptcha)
 *
 * Keys live in Imagint Addons > Settings (or in wp-config.php, which wins over the saved ones):
 *
 *   reCAPTCHA v2   IMAGINT_RECAPTCHA_V2_SITE_KEY / IMAGINT_RECAPTCHA_V2_SECRET_KEY
 *   reCAPTCHA v3   IMAGINT_RECAPTCHA_V3_SITE_KEY / IMAGINT_RECAPTCHA_V3_SECRET_KEY
 *   Turnstile      IMAGINT_TURNSTILE_SITE_KEY    / IMAGINT_TURNSTILE_SECRET_KEY
 *   hCaptcha       IMAGINT_HCAPTCHA_SITE_KEY     / IMAGINT_HCAPTCHA_SECRET_KEY
 *
 * The secret key is only ever used on the server; the browser gets the site key.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Form_Captcha {

	const VERIFY_URL           = 'https://www.google.com/recaptcha/api/siteverify';
	const VERIFY_URL_TURNSTILE = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
	const VERIFY_URL_HCAPTCHA  = 'https://api.hcaptcha.com/siteverify';

	/** Every provider the Form widget can use. */
	public static function providers() {
		return array( 'v2', 'v3', 'turnstile', 'hcaptcha' );
	}

	public static function is_provider( $provider ) {
		return in_array( $provider, self::providers(), true );
	}

	/** Short name for notices in the editor. */
	public static function label( $provider ) {
		switch ( $provider ) {
			case 'turnstile':
				return __( 'Cloudflare Turnstile', 'elementor-addon' );
			case 'hcaptcha':
				return __( 'hCaptcha', 'elementor-addon' );
			default:
				return __( 'reCAPTCHA', 'elementor-addon' );
		}
	}

	/** True when the provider draws a box the visitor sees (reCAPTCHA v3 is invisible). */
	public static function has_box( $provider ) {
		return in_array( $provider, array( 'v2', 'turnstile', 'hcaptcha' ), true );
	}

	/**
	 * Names used for one provider: the wp-config constant prefix and the saved-setting prefix.
	 *
	 * @param string $provider v2, v3, turnstile or hcaptcha.
	 * @return array|null array( constant prefix, setting prefix ).
	 */
	public static function names( $provider ) {
		switch ( $provider ) {
			case 'v2':
			case 'v3':
				return array( 'IMAGINT_RECAPTCHA_' . strtoupper( $provider ), 'recaptcha_' . $provider );
			case 'turnstile':
				return array( 'IMAGINT_TURNSTILE', 'turnstile' );
			case 'hcaptcha':
				return array( 'IMAGINT_HCAPTCHA', 'hcaptcha' );
		}
		return null;
	}

	/**
	 * @param string $provider v2, v3, turnstile or hcaptcha.
	 * @param string $kind     site or secret.
	 */
	public static function key( $provider, $kind ) {
		$names = self::names( $provider );
		if ( null === $names || ! in_array( $kind, array( 'site', 'secret' ), true ) ) {
			return '';
		}

		$const = $names[0] . '_' . strtoupper( $kind ) . '_KEY';
		if ( defined( $const ) && '' !== (string) constant( $const ) ) {
			return trim( (string) constant( $const ) );
		}

		$settings = Admin_Menu::get_settings();
		$name     = $names[1] . '_' . $kind;
		return isset( $settings[ $name ] ) ? trim( (string) $settings[ $name ] ) : '';
	}

	public static function is_configured( $provider ) {
		return self::is_provider( $provider )
			&& '' !== self::key( $provider, 'site' )
			&& '' !== self::key( $provider, 'secret' );
	}

	/** True only when the provider confirms the token (and, for reCAPTCHA v3, a good enough score for our action). */
	public static function verify( $provider, $token, $min_score = 0.5, $action = 'imagint_form' ) {
		if ( ! self::is_provider( $provider ) ) {
			return false;
		}

		$secret = self::key( $provider, 'secret' );
		$token  = is_string( $token ) ? trim( $token ) : '';
		// Turnstile tokens can be a little longer than Google's, but never close to 4 KB.
		if ( '' === $secret || '' === $token || strlen( $token ) > 4096 ) {
			return false;
		}

		$body = array(
			'secret'   => $secret,
			'response' => $token,
		);

		if ( 'turnstile' === $provider ) {
			$url = self::VERIFY_URL_TURNSTILE;
		} elseif ( 'hcaptcha' === $provider ) {
			$url = self::VERIFY_URL_HCAPTCHA;
			// hCaptcha rejects a token that was issued for another site key.
			$body['sitekey'] = self::key( 'hcaptcha', 'site' );
		} else {
			$url = self::VERIFY_URL;
		}

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 8,
				'body'    => $body,
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$result = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $result ) || empty( $result['success'] ) ) {
			return false;
		}

		if ( 'v3' === $provider ) {
			if ( ! isset( $result['score'] ) || (float) $result['score'] < (float) $min_score ) {
				return false;
			}
			if ( isset( $result['action'] ) && $action !== $result['action'] ) {
				return false;
			}
		}

		return true;
	}
}
