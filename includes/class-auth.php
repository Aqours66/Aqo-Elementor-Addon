<?php
/**
 * Login / Register widget, server side.
 *
 * AJAX sign in, sign up and lost password through WordPress' own functions
 * (wp_signon, wp_insert_user / wc_create_new_customer, retrieve_password), so
 * security, spam and loyalty / affiliate plugins hooked there keep working.
 * The WooCommerce My Account page is not used.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Auth {

	const ACTION = 'imagint_auth';
	const NONCE  = 'imagint_auth_nonce';
	const PREFIX = 'imagint_auth_rl_';

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . self::ACTION, array( __CLASS__, 'handle' ) );
			add_action( $hook . self::NONCE, array( __CLASS__, 'nonce' ) );
		}
	}

	/** May visitors create an account? Follows the WordPress and WooCommerce settings. */
	public static function can_register() {
		$can = (bool) get_option( 'users_can_register' )
			|| ( function_exists( 'wc_create_new_customer' ) && 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) );
		return (bool) apply_filters( 'imagint_auth_can_register', $can );
	}

	/** A fresh nonce, asked for on submit so cached pages never send a stale one. */
	public static function nonce() {
		nocache_headers();
		wp_send_json_success( array( 'nonce' => wp_create_nonce( self::ACTION ) ) );
	}

	public static function handle() {
		nocache_headers();
		if ( ! check_ajax_referer( self::ACTION, 'nonce', false ) ) {
			self::fail( __( 'Your session expired. Reload the page and try again.', 'elementor-addon' ), 403 );
		}
		// Hidden field people never see; only bots fill it in.
		if ( '' !== self::post( 'imagint_hp' ) ) {
			self::fail( __( 'Your request could not be sent.', 'elementor-addon' ) );
		}
		$mode = sanitize_key( self::post( 'mode' ) );
		if ( 'lost' === $mode ) {
			self::lost();
		}
		if ( is_user_logged_in() ) {
			wp_send_json_success( array( 'redirect' => self::redirect_url() ) );
		}
		if ( 'register' === $mode ) {
			self::register();
		}
		if ( 'login' === $mode ) {
			self::login();
		}
		self::fail( __( 'Your request could not be sent.', 'elementor-addon' ) );
	}

	private static function login() {
		$login    = trim( self::post( 'log' ) );
		$password = self::post( 'pwd' );
		if ( '' === $login || '' === $password ) {
			self::fail( __( 'Enter your username or email and your password.', 'elementor-addon' ) );
		}
		$key = self::limit_key( 'login' );
		// Counted before the password is checked, so requests sent together cannot all slip through.
		if ( self::count_attempt( $key, 10 * MINUTE_IN_SECONDS ) > 8 ) {
			self::fail( __( 'Too many attempts. Please wait a few minutes and try again.', 'elementor-addon' ), 429 );
		}

		$user = wp_signon(
			array(
				'user_login'    => $login,
				'user_password' => wp_slash( $password ), // WordPress hashes passwords slashed.
				'remember'      => '' !== self::post( 'remember' ),
			),
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			// WordPress' own messages say whether the account exists, so they are replaced.
			// Messages from other plugins (lockouts, approval, 2FA) are passed on.
			$generic = array( 'invalid_username', 'invalid_email', 'incorrect_password', 'invalidcombo', 'authentication_failed' );
			$code    = $user->get_error_code();
			$message = in_array( $code, $generic, true )
				? __( 'The username, email or password is not correct.', 'elementor-addon' )
				: wp_strip_all_tags( $user->get_error_message() );
			self::fail( $message );
		}

		self::clear_attempts( $key, 10 * MINUTE_IN_SECONDS );
		wp_set_current_user( $user->ID );
		wp_send_json_success(
			array(
				'message'  => __( 'Signed in.', 'elementor-addon' ),
				'redirect' => apply_filters( 'login_redirect', self::redirect_url(), self::redirect_url(), $user ),
			)
		);
	}

	private static function register() {
		if ( ! self::can_register() ) {
			self::fail( __( 'Registration is not open on this site.', 'elementor-addon' ), 403 );
		}
		$key = self::limit_key( 'register' );
		if ( (int) get_transient( $key ) >= 5 ) {
			self::fail( __( 'Too many attempts. Please wait a while and try again.', 'elementor-addon' ), 429 );
		}

		$email    = sanitize_email( self::post( 'email' ) );
		$name     = sanitize_text_field( self::post( 'name' ) );
		$password = self::post( 'pwd' );

		if ( ! is_email( $email ) ) {
			self::fail( __( 'Enter a valid email address.', 'elementor-addon' ) );
		}
		if ( email_exists( $email ) ) {
			self::fail( __( 'An account with this email already exists. Sign in instead.', 'elementor-addon' ) );
		}
		if ( '' !== $password && strlen( $password ) < 8 ) {
			self::fail( __( 'Use a password of at least 8 characters.', 'elementor-addon' ) );
		}

		$login = self::unique_login( $email );

		// Spam and approval plugins stop a signup here.
		$errors = apply_filters( 'registration_errors', new WP_Error(), $login, $email );
		if ( is_wp_error( $errors ) && $errors->has_errors() ) {
			self::fail( wp_strip_all_tags( $errors->get_error_message() ) );
		}
		set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );

		$chosen = '' !== $password;
		if ( ! $chosen ) {
			$password = wp_generate_password( 24 );
		}
		$profile = '' !== $name ? array( 'first_name' => $name, 'display_name' => $name ) : array();

		$user_id = self::insert_user( $email, $login, $password, $profile, $chosen ? 'admin' : 'both' );

		if ( is_wp_error( $user_id ) ) {
			self::fail( wp_strip_all_tags( $user_id->get_error_message() ) );
		}

		if ( ! $chosen ) {
			// The WordPress email above already has the link; the shop email does not.
			if ( function_exists( 'wc_create_new_customer' ) ) {
				retrieve_password( $login );
			}
			wp_send_json_success( array( 'message' => __( 'Account created. Check your email for the link to set your password.', 'elementor-addon' ) ) );
		}

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
		$user = get_userdata( $user_id );
		do_action( 'wp_login', $user->user_login, $user );
		wp_send_json_success(
			array(
				'message'  => __( 'Account created.', 'elementor-addon' ),
				'redirect' => self::redirect_url(),
			)
		);
	}

	/**
	 * Create an account for an email that was checked by someone else (social login).
	 * Runs the same spam / approval filter as the form.
	 *
	 * @return int|WP_Error User ID.
	 */
	public static function create_account( $email, $password, array $profile, $notify ) {
		$login  = self::unique_login( $email );
		$errors = apply_filters( 'registration_errors', new WP_Error(), $login, $email );
		if ( is_wp_error( $errors ) && $errors->has_errors() ) {
			return $errors;
		}
		return self::insert_user( $email, $login, $password, $profile, $notify );
	}

	private static function unique_login( $email ) {
		$base  = sanitize_user( current( explode( '@', $email ) ), true );
		$base  = '' !== $base ? $base : 'user';
		$login = $base;
		for ( $i = 2; username_exists( $login ); $i++ ) {
			$login = $base . $i;
		}
		return $login;
	}

	/** $notify: who WordPress emails (without WooCommerce): "admin" or "both". */
	private static function insert_user( $email, $login, $password, array $profile, $notify ) {
		if ( function_exists( 'wc_create_new_customer' ) ) {
			// Sends the shop's "new account" email and runs the customer hooks.
			return wc_create_new_customer( $email, $login, wp_slash( $password ), $profile );
		}
		$role = (string) get_option( 'default_role', 'subscriber' );
		$obj  = get_role( $role );
		// Never hand out an account that can manage the site.
		if ( ! $obj || $obj->has_cap( 'manage_options' ) || $obj->has_cap( 'edit_others_posts' ) ) {
			$role = 'subscriber';
		}
		$user_id = wp_insert_user(
			array_merge(
				$profile,
				array(
					'user_login' => $login,
					'user_email' => $email,
					'user_pass'  => wp_slash( $password ),
					'role'       => $role,
				)
			)
		);
		if ( ! is_wp_error( $user_id ) ) {
			wp_new_user_notification( $user_id, null, $notify );
		}
		return $user_id;
	}

	private static function lost() {
		$login = trim( self::post( 'log' ) );
		if ( '' === $login ) {
			self::fail( __( 'Enter your username or email.', 'elementor-addon' ) );
		}
		$key = self::limit_key( 'lost' );
		if ( (int) get_transient( $key ) >= 5 ) {
			self::fail( __( 'Too many attempts. Please wait a few minutes and try again.', 'elementor-addon' ), 429 );
		}
		set_transient( $key, (int) get_transient( $key ) + 1, 15 * MINUTE_IN_SECONDS );

		retrieve_password( $login );
		// Same answer either way, so nobody can test which accounts exist.
		wp_send_json_success( array( 'message' => __( 'If that account exists, an email with a reset link is on its way.', 'elementor-addon' ) ) );
	}

	/** Where to go afterwards. Only addresses on this site are accepted. */
	private static function redirect_url() {
		return wp_validate_redirect( esc_url_raw( self::post( 'redirect' ) ), '' );
	}

	/**
	 * Adds one to a counter in a single step and returns the total for the current time window.
	 * A transient read followed by a write is not safe when requests arrive together.
	 */
	public static function count_attempt( $key, $window ) {
		$name = $key . '_' . (int) floor( time() / $window );
		if ( wp_using_ext_object_cache() ) {
			wp_cache_add( $name, 0, 'imagint_auth', $window );
			return (int) wp_cache_incr( $name, 1, 'imagint_auth' );
		}
		global $wpdb;
		// Stored in transient form, so WordPress' own clean-up removes old windows.
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", '_transient_timeout_' . $name, time() + $window ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'no') ON DUPLICATE KEY UPDATE option_value = option_value + 1", '_transient_' . $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", '_transient_' . $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private static function clear_attempts( $key, $window ) {
		$name = $key . '_' . (int) floor( time() / $window );
		if ( wp_using_ext_object_cache() ) {
			wp_cache_delete( $name, 'imagint_auth' );
			return;
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name IN (%s, %s)", '_transient_' . $name, '_transient_timeout_' . $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private static function limit_key( $what ) {
		$ip = Imagint_Client_IP::get();
		// Behind Cloudflare / a load balancer, map the real visitor address here.
		$ip = (string) apply_filters( 'imagint_auth_client_ip', $ip );
		return self::PREFIX . md5( $what . '|' . $ip );
	}

	/** One posted value, unslashed. Passwords are used exactly as typed. */
	private static function post( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
	}

	private static function fail( $message, $status = 400 ) {
		wp_send_json_error( array( 'message' => $message ), $status );
	}
}
