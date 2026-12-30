<?php
/**
 * Social login (Google, Facebook) for the Login / Register widget.
 *
 * Plain OAuth 2.0 authorization code flow done on the server: no SDK and no
 * third-party script on the page. Keys are set in Imagint Addons > Settings >
 * Forms, or in wp-config.php (which wins):
 *
 *   IMAGINT_GOOGLE_CLIENT_ID   / IMAGINT_GOOGLE_CLIENT_SECRET
 *   IMAGINT_FACEBOOK_APP_ID    / IMAGINT_FACEBOOK_APP_SECRET
 *
 * Account rules:
 *  - A provider account that was connected before signs that user in.
 *  - A new email creates an account (only if registration is open).
 *  - An email that already has an account is NOT taken over: the visitor signs
 *    in with the password once and the two are then connected. A setting can
 *    skip that step for Gmail / Google Workspace addresses.
 *  - Staff accounts (anyone who can edit content) never use social login, so it
 *    cannot be used to get around their password or two-factor rules.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Social_Login {

	const START        = 'imagint_social_start';
	const CALLBACK     = 'imagint_social_';
	const STATE_COOKIE = 'imagint_social_state';
	const LINK_COOKIE  = 'imagint_social_link';
	const META         = 'imagint_social_';
	const QUERY        = 'imagint_social';

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . self::START, array( __CLASS__, 'start' ) );
			foreach ( array_keys( self::providers() ) as $provider ) {
				add_action( $hook . self::CALLBACK . $provider, function () use ( $provider ) {
					self::callback( $provider );
				} );
			}
		}
		add_action( 'wp_login', array( __CLASS__, 'link_after_login' ), 10, 2 );
	}

	public static function providers() {
		return array( 'google' => 'Google', 'facebook' => 'Facebook' );
	}

	/** Settings key (and wp-config constant) of each provider's two keys. */
	public static function key_names( $provider ) {
		return 'google' === $provider
			? array( 'id' => 'google_client_id', 'secret' => 'google_client_secret' )
			: array( 'id' => 'facebook_app_id', 'secret' => 'facebook_app_secret' );
	}

	public static function key( $provider, $kind ) {
		$name     = self::key_names( $provider )[ $kind ];
		$constant = 'IMAGINT_' . strtoupper( $name );
		if ( defined( $constant ) ) {
			return trim( (string) constant( $constant ) );
		}
		$settings = Admin_Menu::get_settings();
		return isset( $settings[ $name ] ) ? trim( (string) $settings[ $name ] ) : '';
	}

	/** Providers with both keys filled in: provider => name. */
	public static function available() {
		$out = array();
		foreach ( self::providers() as $provider => $label ) {
			if ( '' !== self::key( $provider, 'id' ) && '' !== self::key( $provider, 'secret' ) ) {
				$out[ $provider ] = $label;
			}
		}
		return $out;
	}

	/** The address to register at Google / Facebook. It must match exactly. */
	public static function callback_url( $provider ) {
		return admin_url( 'admin-ajax.php?action=' . self::CALLBACK . $provider );
	}

	/** Button address. The page script adds "back" (the page the visitor is on). */
	public static function start_url( $provider, $to = '' ) {
		$args = array( 'action' => self::START, 'provider' => $provider );
		if ( '' !== $to ) {
			$args['to'] = rawurlencode( $to );
		}
		return add_query_arg( $args, admin_url( 'admin-ajax.php' ) );
	}

	/** Message for the ?imagint_social= code a failed sign-in comes back with. */
	public static function message( $code, $provider ) {
		$names = self::providers();
		$name  = isset( $names[ $provider ] ) ? $names[ $provider ] : __( 'social', 'elementor-addon' );
		$list  = array(
			/* translators: %s: Google or Facebook */
			'cancelled'  => __( '%s sign-in was cancelled.', 'elementor-addon' ),
			/* translators: %s: Google or Facebook */
			'failed'     => __( '%s sign-in did not work. Please try again.', 'elementor-addon' ),
			/* translators: %s: Google or Facebook */
			'expired'    => __( 'The %s sign-in took too long or cookies are blocked. Please try again.', 'elementor-addon' ),
			/* translators: %s: Google or Facebook */
			'no_email'   => __( '%s did not share a confirmed email address. Please use the form instead.', 'elementor-addon' ),
			/* translators: %s: Google or Facebook */
			'exists'     => __( 'An account with this email already exists. Sign in with your password once (or use "Forgot password") and your %s account is connected.', 'elementor-addon' ),
			/* translators: %s: Google or Facebook */
			'closed'     => __( 'No account is connected to this %s sign-in, and registration is closed.', 'elementor-addon' ),
			/* translators: %s: Google or Facebook */
			'staff'      => __( 'This account cannot use %s sign-in. Please use your password.', 'elementor-addon' ),
			/* translators: %s: Google or Facebook */
			'blocked'    => __( '%s sign-in was not allowed for this account.', 'elementor-addon' ),
		);
		return isset( $list[ $code ] ) ? sprintf( $list[ $code ], $name ) : '';
	}

	/* ---------------------------------------------------------------
	 * The two requests
	 * ------------------------------------------------------------- */

	/** Step 1: remember where we came from and send the visitor to the provider. */
	public static function start() {
		nocache_headers();
		$provider = sanitize_key( self::get( 'provider' ) );
		$back     = wp_validate_redirect( esc_url_raw( self::get( 'back' ) ), '' );
		if ( '' === $back ) {
			$back = wp_validate_redirect( (string) wp_get_raw_referer(), home_url( '/' ) );
		}
		$back = remove_query_arg( array( self::QUERY, 'imagint_provider' ), $back );
		$to   = wp_validate_redirect( esc_url_raw( self::get( 'to' ) ), '' );

		if ( is_user_logged_in() ) {
			self::leave( '' !== $to ? $to : $back );
		}
		if ( ! isset( self::available()[ $provider ] ) ) {
			self::leave( $back );
		}

		$state = array(
			'state'    => wp_generate_password( 32, false ),
			'provider' => $provider,
			'back'     => $back,
			'to'       => $to,
			'verifier' => wp_generate_password( 64, false ),
		);
		self::set_cookie( self::STATE_COOKIE, self::sign( $state, 10 * MINUTE_IN_SECONDS ), 10 * MINUTE_IN_SECONDS );

		// phpcs:ignore WordPress.Security.SafeRedirect -- fixed Google / Facebook address.
		wp_redirect( self::authorize_url( $provider, $state ) );
		exit;
	}

	/** Step 2: the provider sends the visitor back here. */
	public static function callback( $provider ) {
		nocache_headers();
		$state = self::unsign( isset( $_COOKIE[ self::STATE_COOKIE ] ) ? wp_unslash( $_COOKIE[ self::STATE_COOKIE ] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		self::set_cookie( self::STATE_COOKIE, '', -DAY_IN_SECONDS ); // One use only.

		if ( ! $state || $provider !== $state['provider'] || ! hash_equals( $state['state'], self::get( 'state' ) ) ) {
			self::back_with( home_url( '/' ), 'expired', $provider );
		}
		$back = $state['back'];
		$code = self::get( 'code' );
		if ( '' === $code ) {
			self::back_with( $back, 'access_denied' === self::get( 'error' ) ? 'cancelled' : 'failed', $provider );
		}
		if ( ! isset( self::available()[ $provider ] ) ) {
			self::back_with( $back, 'failed', $provider );
		}

		$profile = self::fetch_profile( $provider, $code, $state['verifier'] );
		if ( ! $profile ) {
			self::back_with( $back, 'failed', $provider );
		}

		$user = self::resolve_user( $provider, $profile );
		if ( is_string( $user ) ) {
			if ( 'exists' === $user ) {
				$pending = array( 'provider' => $provider, 'id' => $profile['id'], 'email' => $profile['email'] );
				self::set_cookie( self::LINK_COOKIE, self::sign( $pending, HOUR_IN_SECONDS ), HOUR_IN_SECONDS );
			}
			self::back_with( $back, $user, $provider );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user );

		$to = '' !== $state['to'] ? $state['to'] : $back;
		self::leave( apply_filters( 'login_redirect', $to, $to, $user ) );
	}

	/**
	 * Which WordPress user a provider profile belongs to.
	 *
	 * @param string $provider google or facebook.
	 * @param array  $profile  id, email, trusted, first_name, last_name, name.
	 * @return WP_User|string The user, or a message code.
	 */
	public static function resolve_user( $provider, array $profile ) {
		$found = get_users( array( 'meta_key' => self::META . $provider, 'meta_value' => $profile['id'], 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $found ) {
			return self::check_user( $found[0] );
		}
		if ( '' === $profile['email'] ) {
			return 'no_email';
		}

		$user = get_user_by( 'email', $profile['email'] );
		if ( $user ) {
			if ( self::is_staff( $user ) ) {
				return 'staff';
			}
			$settings = Admin_Menu::get_settings();
			if ( 'yes' !== $settings['social_autolink'] || empty( $profile['trusted'] ) ) {
				return 'exists';
			}
			$user = self::check_user( $user );
			if ( ! is_string( $user ) ) {
				update_user_meta( $user->ID, self::META . $provider, $profile['id'] );
			}
			return $user;
		}

		if ( ! Imagint_Auth::can_register() ) {
			return 'closed';
		}
		$names = array_filter(
			array(
				'first_name'   => $profile['first_name'],
				'last_name'    => $profile['last_name'],
				'display_name' => $profile['name'],
			)
		);
		// A random password: "Forgot password" sets a real one if they ever want it.
		$user_id = Imagint_Auth::create_account( $profile['email'], wp_generate_password( 32 ), $names, 'admin' );
		if ( is_wp_error( $user_id ) ) {
			return 'blocked';
		}
		update_user_meta( $user_id, self::META . $provider, $profile['id'] );
		$user = get_userdata( $user_id );
		return self::check_user( $user );
	}

	/** Staff, spam and "awaiting approval" accounts are stopped here. */
	private static function check_user( $user ) {
		if ( self::is_staff( $user ) ) {
			return 'staff';
		}
		if ( is_multisite() && ( ! is_user_member_of_blog( $user->ID ) || is_user_spammy( $user ) ) ) {
			return 'blocked';
		}
		// Approval and ban plugins hook this core filter.
		$checked = apply_filters( 'wp_authenticate_user', $user, '' );
		return is_wp_error( $checked ) ? 'blocked' : $checked;
	}

	private static function is_staff( $user ) {
		$staff = user_can( $user, 'edit_posts' ) || user_can( $user, 'manage_options' ) || user_can( $user, 'manage_woocommerce' );
		return (bool) apply_filters( 'imagint_social_is_staff', $staff, $user );
	}

	/** After the one-off password sign-in, connect the provider account. */
	public static function link_after_login( $user_login, $user = null ) {
		if ( ! $user || empty( $_COOKIE[ self::LINK_COOKIE ] ) ) {
			return;
		}
		$pending = self::unsign( wp_unslash( $_COOKIE[ self::LINK_COOKIE ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $pending || 0 !== strcasecmp( $pending['email'], $user->user_email ) ) {
			return;
		}
		if ( ! self::is_staff( $user ) ) {
			update_user_meta( $user->ID, self::META . $pending['provider'], $pending['id'] );
		}
		self::set_cookie( self::LINK_COOKIE, '', -DAY_IN_SECONDS );
	}

	/* ---------------------------------------------------------------
	 * Talking to the provider
	 * ------------------------------------------------------------- */

	private static function graph( $path ) {
		return 'https://graph.facebook.com/' . apply_filters( 'imagint_social_facebook_version', 'v25.0' ) . '/' . $path;
	}

	private static function authorize_url( $provider, array $state ) {
		$args = array(
			'client_id'     => self::key( $provider, 'id' ),
			'redirect_uri'  => self::callback_url( $provider ),
			'response_type' => 'code',
			'state'         => $state['state'],
		);
		if ( 'google' === $provider ) {
			$args['scope']                 = 'openid email profile';
			$args['prompt']                = 'select_account';
			$args['code_challenge']        = rtrim( strtr( base64_encode( hash( 'sha256', $state['verifier'], true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			$args['code_challenge_method'] = 'S256';
			$base                          = 'https://accounts.google.com/o/oauth2/v2/auth';
		} else {
			$args['scope'] = 'email,public_profile';
			$base          = 'https://www.facebook.com/' . apply_filters( 'imagint_social_facebook_version', 'v25.0' ) . '/dialog/oauth';
		}
		return $base . '?' . http_build_query( $args, '', '&' );
	}

	/** Code -> access token -> profile. Null when anything goes wrong. */
	private static function fetch_profile( $provider, $code, $verifier ) {
		$body = array(
			'client_id'     => self::key( $provider, 'id' ),
			'client_secret' => self::key( $provider, 'secret' ),
			'redirect_uri'  => self::callback_url( $provider ),
			'code'          => $code,
		);
		if ( 'google' === $provider ) {
			$body['grant_type']    = 'authorization_code';
			$body['code_verifier'] = $verifier;
			$token_url             = 'https://oauth2.googleapis.com/token';
		} else {
			$token_url = self::graph( 'oauth/access_token' );
		}

		$token = self::json( wp_remote_post( $token_url, array( 'body' => $body, 'timeout' => 15 ) ) );
		if ( empty( $token['access_token'] ) ) {
			return null;
		}
		$access = (string) $token['access_token'];

		if ( 'google' === $provider ) {
			$url = 'https://openidconnect.googleapis.com/v1/userinfo';
		} else {
			$url = add_query_arg(
				array(
					'fields'          => 'id,name,first_name,last_name,email',
					'appsecret_proof' => hash_hmac( 'sha256', $access, self::key( $provider, 'secret' ) ),
				),
				self::graph( 'me' )
			);
		}
		$data = self::json( wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'Authorization' => 'Bearer ' . $access ) ) ) );
		return self::profile( $provider, $data );
	}

	/** One shape for both providers. */
	public static function profile( $provider, array $data ) {
		$id = (string) ( 'google' === $provider ? ( isset( $data['sub'] ) ? $data['sub'] : '' ) : ( isset( $data['id'] ) ? $data['id'] : '' ) );
		if ( '' === $id ) {
			return null;
		}
		$email   = isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '';
		$trusted = false;
		if ( 'google' === $provider ) {
			if ( empty( $data['email_verified'] ) || 'false' === $data['email_verified'] ) {
				$email = '';
			}
			// Google is the authority only for its own mailboxes (Gmail, Workspace).
			$trusted = '' !== $email && ( ! empty( $data['hd'] ) || '@gmail.com' === strtolower( substr( $email, -10 ) ) );
		}
		$text = function ( $key ) use ( $data ) {
			return isset( $data[ $key ] ) ? sanitize_text_field( $data[ $key ] ) : '';
		};
		return array(
			'id'         => sanitize_text_field( $id ),
			'email'      => is_email( $email ) ? $email : '',
			'trusted'    => $trusted,
			'first_name' => $text( 'google' === $provider ? 'given_name' : 'first_name' ),
			'last_name'  => $text( 'google' === $provider ? 'family_name' : 'last_name' ),
			'name'       => $text( 'name' ),
		);
	}

	private static function json( $response ) {
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return array();
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		return is_array( $data ) ? $data : array();
	}

	/* ---------------------------------------------------------------
	 * Small helpers
	 * ------------------------------------------------------------- */

	/** Data plus expiry, signed so the browser cannot change it. */
	public static function sign( array $data, $lifetime ) {
		$data['exp'] = time() + $lifetime;
		$body        = base64_encode( wp_json_encode( $data ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		return $body . '.' . hash_hmac( 'sha256', $body, wp_salt( 'auth' ) );
	}

	public static function unsign( $value ) {
		$parts = explode( '.', (string) $value );
		if ( 2 !== count( $parts ) || ! hash_equals( hash_hmac( 'sha256', $parts[0], wp_salt( 'auth' ) ), $parts[1] ) ) {
			return null;
		}
		$data = json_decode( (string) base64_decode( $parts[0] ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		return is_array( $data ) && isset( $data['exp'] ) && $data['exp'] >= time() ? $data : null;
	}

	private static function set_cookie( $name, $value, $lifetime ) {
		setcookie(
			$name,
			$value,
			array(
				'expires'  => time() + $lifetime,
				'path'     => SITECOOKIEPATH ? SITECOOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax', // Sent on the provider's redirect back.
			)
		);
	}

	private static function get( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : '';
	}

	private static function back_with( $url, $code, $provider ) {
		self::leave( add_query_arg( array( self::QUERY => $code, 'imagint_provider' => $provider ), $url ) );
	}

	private static function leave( $url ) {
		wp_safe_redirect( $url ? $url : home_url( '/' ) );
		exit;
	}
}
