<?php
/**
 * Admin service layer
 *
 * The things an administrator can do to the plugin without opening wp-admin: read the status, switch
 * widgets and extensions on and off, read and change settings, export and import a setup, clear caches,
 * and see which widgets pages use.
 *
 * The REST API (class-rest-api.php) and WP-CLI (class-cli.php) are thin wrappers around this class, so
 * both do exactly the same thing and the rules (which keys exist, how a value is cleaned) live in one place.
 * Every method returns plain arrays, or a WP_Error when something is refused.
 *
 * Callers are responsible for the permission check (REST: manage_options; WP-CLI: the shell).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Admin_Api {

	/** Settings keys that hold secrets or pasted code: never listed unless asked, never exported with the rest. */
	private static function hidden_keys() {
		return array( 'recaptcha_v2_secret', 'recaptcha_v3_secret', 'turnstile_secret', 'hcaptcha_secret', 'google_client_secret', 'facebook_app_secret', 'cc_scripts_preferences', 'cc_scripts_analytics', 'cc_scripts_marketing', 'delete_data_on_uninstall' );
	}

	/** Settings_Transfer is only loaded in wp-admin; REST and WP-CLI load it when they need it. */
	private static function transfer() {
		if ( ! class_exists( 'Settings_Transfer' ) ) {
			require_once ELEMENTOR_ADDON_PATH . 'includes/class-settings-transfer.php';
		}
	}

	/* ---------------------------------------------------------------
	 * Status
	 * ------------------------------------------------------------- */

	public static function status() {
		$widgets    = array_keys( Admin_Menu::widgets_meta() );
		$extensions = array_keys( Admin_Menu::extensions_meta() );

		$widgets_off    = count( array_intersect( Admin_Menu::get_disabled_widgets(), $widgets ) );
		$extensions_off = count( array_intersect( Admin_Menu::get_disabled_extensions(), $extensions ) );

		return array(
			'version'     => ELEMENTOR_ADDON_VERSION,
			'widgets'     => array(
				'total'    => count( $widgets ),
				'enabled'  => count( $widgets ) - $widgets_off,
				'disabled' => $widgets_off,
			),
			'extensions'  => array(
				'total'    => count( $extensions ),
				'enabled'  => count( $extensions ) - $extensions_off,
				'disabled' => $extensions_off,
			),
			'wordpress'   => isset( $GLOBALS['wp_version'] ) ? (string) $GLOBALS['wp_version'] : '',
			'php'         => PHP_VERSION,
			'elementor'   => defined( 'ELEMENTOR_VERSION' ) ? (string) ELEMENTOR_VERSION : '',
			'woocommerce' => defined( 'WC_VERSION' ) ? (string) WC_VERSION : '',
		);
	}

	/* ---------------------------------------------------------------
	 * Widgets and extensions
	 * ------------------------------------------------------------- */

	/**
	 * @param string $kind widget | extension.
	 * @return array[] slug, title, enabled.
	 */
	public static function switches( $kind ) {
		$meta     = 'extension' === $kind ? Admin_Menu::extensions_meta() : Admin_Menu::widgets_meta();
		$disabled = 'extension' === $kind ? Admin_Menu::get_disabled_extensions() : Admin_Menu::get_disabled_widgets();

		$out = array();
		foreach ( $meta as $slug => $info ) {
			$out[] = array(
				'slug'    => $slug,
				'title'   => isset( $info['title'] ) ? (string) $info['title'] : $slug,
				'enabled' => ! in_array( $slug, $disabled, true ),
			);
		}
		return $out;
	}

	/**
	 * Switches one widget or extension on or off.
	 *
	 * @param string $kind    widget | extension.
	 * @param string $slug    Slug as listed by switches().
	 * @param bool   $enabled Wanted state.
	 * @return array|WP_Error slug, enabled, changed.
	 */
	public static function set_switch( $kind, $slug, $enabled ) {
		$is_ext = 'extension' === $kind;
		$slug   = sanitize_key( $slug );
		$meta   = $is_ext ? Admin_Menu::extensions_meta() : Admin_Menu::widgets_meta();

		if ( ! isset( $meta[ $slug ] ) ) {
			return new WP_Error( 'imagint_unknown_slug', sprintf( /* translators: %s: slug */ __( 'There is no such %s.', 'elementor-addon' ), $is_ext ? 'extension' : 'widget' ), array( 'status' => 404 ) );
		}

		$disabled = $is_ext ? Admin_Menu::get_disabled_extensions() : Admin_Menu::get_disabled_widgets();
		$was_on   = ! in_array( $slug, $disabled, true );
		$enabled  = (bool) $enabled;

		if ( $was_on !== $enabled ) {
			if ( $enabled ) {
				$disabled = array_values( array_diff( $disabled, array( $slug ) ) );
			} else {
				$disabled[] = $slug;
			}
			update_option( $is_ext ? Admin_Menu::OPTION_DISABLED_EXTENSIONS : Admin_Menu::OPTION_DISABLED_WIDGETS, array_values( array_unique( $disabled ) ) );
		}

		return array(
			'slug'    => $slug,
			'enabled' => $enabled,
			'changed' => $was_on !== $enabled,
		);
	}

	/* ---------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------- */

	/**
	 * The Settings page values.
	 *
	 * @param bool $include_secrets Also return captcha / social secrets.
	 * @return array key => value.
	 */
	public static function settings( $include_secrets = false ) {
		$settings = Admin_Menu::get_settings();
		$hidden   = self::hidden_keys();
		if ( $include_secrets ) {
			// Secrets only. Pasted scripts and the uninstall switch are never listed.
			$hidden = array( 'cc_scripts_preferences', 'cc_scripts_analytics', 'cc_scripts_marketing', 'delete_data_on_uninstall' );
		}
		foreach ( $hidden as $key ) {
			unset( $settings[ $key ] );
		}
		ksort( $settings );
		return $settings;
	}

	/**
	 * Changes settings. Every value goes through the same cleaning as an imported file: unknown keys and
	 * values that do not fit (a colour that is not a colour, a number outside its range) are refused, not guessed.
	 *
	 * @param array $values key => value.
	 * @return array updated (key => stored value) and rejected (keys).
	 */
	public static function update_settings( array $values ) {
		self::transfer();

		$settings = Admin_Menu::get_settings();
		$updated  = array();
		$rejected = array();

		foreach ( $values as $key => $value ) {
			$clean = is_string( $key ) ? Settings_Transfer::clean_setting( $key, $value ) : null;
			if ( null === $clean ) {
				$rejected[] = (string) $key;
				continue;
			}
			$settings[ $key ] = $clean;
			$updated[ $key ]  = $clean;
		}

		if ( $updated ) {
			update_option( Admin_Menu::OPTION_SETTINGS, $settings );
		}

		return array(
			'updated'  => $updated,
			'rejected' => $rejected,
		);
	}

	/* ---------------------------------------------------------------
	 * Export and import
	 * ------------------------------------------------------------- */

	public static function export_settings( $include_secrets = false ) {
		self::transfer();
		return Settings_Transfer::build_export( (bool) $include_secrets );
	}

	/**
	 * @param mixed    $doc   Decoded export document.
	 * @param string[] $parts widgets and / or settings. Empty means both.
	 * @return array|WP_Error done, skipped.
	 */
	public static function import_settings( $doc, array $parts = array() ) {
		self::transfer();

		$parts = array_values( array_intersect( array_map( 'sanitize_key', $parts ), array( 'widgets', 'settings' ) ) );
		if ( ! $parts ) {
			$parts = array( 'widgets', 'settings' );
		}

		$result = Settings_Transfer::apply_document( $doc, $parts );
		if ( '' !== $result['error'] ) {
			$messages = Settings_Transfer::error_messages();
			return new WP_Error( 'imagint_import_' . $result['error'], isset( $messages[ $result['error'] ] ) ? $messages[ $result['error'] ] : $messages['invalid'], array( 'status' => 400 ) );
		}

		return array(
			'done'    => $result['done'],
			'skipped' => $result['skipped'],
		);
	}

	/* ---------------------------------------------------------------
	 * Caches
	 * ------------------------------------------------------------- */

	/** Makes every cached Loop Grid response unreachable straight away. */
	public static function clear_loop_cache() {
		Imagint_Loop_Ajax::bump_cache_version();
		return array( 'cleared' => 'loop' );
	}

	/** Clears Elementor's generated CSS; each page rebuilds its own the next time it is opened. */
	public static function regenerate_css() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->files_manager ) ) {
			return new WP_Error( 'imagint_no_elementor', __( 'Elementor is not available, so its CSS could not be cleared.', 'elementor-addon' ), array( 'status' => 409 ) );
		}
		\Elementor\Plugin::$instance->files_manager->clear_cache();
		return array( 'cleared' => 'css' );
	}

	/* ---------------------------------------------------------------
	 * Usage
	 * ------------------------------------------------------------- */

	/**
	 * Which widgets the pages use.
	 *
	 * @param bool $rescan Read every page again first.
	 * @return array|WP_Error scanned (unix time), widgets (slug => count), unused (slugs).
	 */
	public static function usage( $rescan = false ) {
		$scan = $rescan ? Widget_Usage::rescan() : Widget_Usage::get();
		if ( null === $scan ) {
			return new WP_Error( 'imagint_usage_not_scanned', __( 'This site has too many pages to scan by itself. Run it again with rescan.', 'elementor-addon' ), array( 'status' => 409 ) );
		}

		$counts = array();
		foreach ( $scan['data'] as $slug => $row ) {
			$counts[ $slug ] = isset( $row['count'] ) ? (int) $row['count'] : 0;
		}
		ksort( $counts );

		return array(
			'scanned' => (int) $scan['time'],
			'widgets' => $counts,
			'unused'  => Widget_Usage::unused( $scan['data'], Admin_Menu::get_disabled_widgets() ),
		);
	}
}
