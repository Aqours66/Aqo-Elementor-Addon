<?php
/**
 * REST API
 *
 * Admin routes under /wp-json/imagint/v1/ for scripts, deployment tools and dashboards. Everything here
 * needs the manage_options capability (log in with an Application Password, or a cookie plus the
 * X-WP-NONCE header).
 *
 *   GET    /status                       version and counts
 *   GET    /widgets                      every widget and whether it is on
 *   POST   /widgets/{slug}               { "enabled": true | false }
 *   GET    /extensions                   same for extensions
 *   POST   /extensions/{slug}            { "enabled": true | false }
 *   GET    /settings                     the Settings page values (?include_secrets=1 adds captcha / social secrets)
 *   POST   /settings                     { "settings": { "pt_enabled": "yes", ... } }
 *   GET    /export                       the same document as Export & import (?include_secrets=1)
 *   POST   /import                       { "document": { ... }, "parts": [ "widgets", "settings" ] }
 *   POST   /cache/loop                   clear cached Loop Grid responses
 *   POST   /cache/css                    clear Elementor's generated CSS
 *   GET    /usage                        widgets used by pages (?rescan=1 reads every page again)
 *
 * Filters:
 *   imagint_rest_enabled    ( bool )   return false to switch every admin route off.
 *   imagint_rest_capability ( string ) the capability the routes need (default manage_options).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_REST_API {

	const NAMESPACE_ID = 'imagint/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/** Permission check shared by every admin route. */
	public static function can_manage() {
		if ( ! apply_filters( 'imagint_rest_enabled', true ) ) {
			return new WP_Error( 'imagint_rest_disabled', __( 'The Imagint REST API is switched off on this site.', 'elementor-addon' ), array( 'status' => 403 ) );
		}

		$cap = (string) apply_filters( 'imagint_rest_capability', 'manage_options' );
		if ( ! current_user_can( $cap ) ) {
			return new WP_Error( 'imagint_rest_forbidden', __( 'You are not allowed to do this.', 'elementor-addon' ), array( 'status' => is_user_logged_in() ? 403 : 401 ) );
		}

		return true;
	}

	private static function route( $path, $methods, $callback, array $args = array() ) {
		register_rest_route(
			self::NAMESPACE_ID,
			$path,
			array(
				'methods'             => $methods,
				'callback'            => $callback,
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'args'                => $args,
			)
		);
	}

	public static function register_routes() {
		$slug = '(?P<slug>[a-z0-9_\-]+)';

		$enabled = array(
			'enabled' => array(
				'type'     => 'boolean',
				'required' => true,
			),
		);
		$secrets = array(
			'include_secrets' => array(
				'type'    => 'boolean',
				'default' => false,
			),
		);

		self::route( '/status', 'GET', array( __CLASS__, 'get_status' ) );

		self::route( '/widgets', 'GET', array( __CLASS__, 'get_widgets' ) );
		self::route( '/widgets/' . $slug, 'POST', array( __CLASS__, 'set_widget' ), $enabled );
		self::route( '/extensions', 'GET', array( __CLASS__, 'get_extensions' ) );
		self::route( '/extensions/' . $slug, 'POST', array( __CLASS__, 'set_extension' ), $enabled );

		self::route( '/settings', 'GET', array( __CLASS__, 'get_settings' ), $secrets );
		self::route(
			'/settings',
			'POST',
			array( __CLASS__, 'update_settings' ),
			array(
				'settings' => array(
					'type'     => 'object',
					'required' => true,
				),
			)
		);

		self::route( '/export', 'GET', array( __CLASS__, 'get_export' ), $secrets );
		self::route(
			'/import',
			'POST',
			array( __CLASS__, 'post_import' ),
			array(
				'document' => array(
					'type'     => 'object',
					'required' => true,
				),
				'parts'    => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			)
		);

		self::route( '/cache/loop', 'POST', array( __CLASS__, 'clear_loop' ) );
		self::route( '/cache/css', 'POST', array( __CLASS__, 'clear_css' ) );

		self::route(
			'/usage',
			'GET',
			array( __CLASS__, 'get_usage' ),
			array(
				'rescan' => array(
					'type'    => 'boolean',
					'default' => false,
				),
			)
		);
	}

	/** Wraps a service result: arrays become a 200 response, a WP_Error is returned as it is. */
	private static function respond( $result ) {
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/* ---------------------------------------------------------------
	 * Callbacks
	 * ------------------------------------------------------------- */

	public static function get_status() {
		return self::respond( Imagint_Admin_Api::status() );
	}

	public static function get_widgets() {
		return self::respond( Imagint_Admin_Api::switches( 'widget' ) );
	}

	public static function get_extensions() {
		return self::respond( Imagint_Admin_Api::switches( 'extension' ) );
	}

	public static function set_widget( $request ) {
		return self::respond( Imagint_Admin_Api::set_switch( 'widget', (string) $request['slug'], (bool) $request['enabled'] ) );
	}

	public static function set_extension( $request ) {
		return self::respond( Imagint_Admin_Api::set_switch( 'extension', (string) $request['slug'], (bool) $request['enabled'] ) );
	}

	public static function get_settings( $request ) {
		return self::respond( Imagint_Admin_Api::settings( (bool) $request['include_secrets'] ) );
	}

	public static function update_settings( $request ) {
		$values = $request['settings'];
		if ( ! is_array( $values ) ) {
			return new WP_Error( 'imagint_bad_settings', __( 'settings must be an object of key and value pairs.', 'elementor-addon' ), array( 'status' => 400 ) );
		}
		return self::respond( Imagint_Admin_Api::update_settings( $values ) );
	}

	public static function get_export( $request ) {
		return self::respond( Imagint_Admin_Api::export_settings( (bool) $request['include_secrets'] ) );
	}

	public static function post_import( $request ) {
		$parts = is_array( $request['parts'] ) ? $request['parts'] : array();
		return self::respond( Imagint_Admin_Api::import_settings( $request['document'], $parts ) );
	}

	public static function clear_loop() {
		return self::respond( Imagint_Admin_Api::clear_loop_cache() );
	}

	public static function clear_css() {
		return self::respond( Imagint_Admin_Api::regenerate_css() );
	}

	public static function get_usage( $request ) {
		return self::respond( Imagint_Admin_Api::usage( (bool) $request['rescan'] ) );
	}
}
