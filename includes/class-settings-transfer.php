<?php
/**
 * Settings Transfer
 *
 * Export and import of the plugin's admin settings as a JSON file, so a setup
 * can be moved between sites or kept as a backup: which widgets and extensions
 * are on and the Settings page values.
 *
 * Never exported: the scripts pasted into Cookie consent, Form Submissions, templates / popups (export them from Templates > Export, or use the
 * WordPress exporter), the webhook signing key and the "delete data on uninstall" switch.
 * Secret keys (captcha) are only exported when the box for it is ticked.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings_Transfer {

	const FORMAT    = 1;
	const PLUGIN_ID = 'imagint-addons';
	const MAX_BYTES = 524288; // 512 KB is far more than these settings ever need.

	public function init() {
		add_action( 'admin_post_elementor_addon_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_elementor_addon_import', array( $this, 'handle_import' ) );
	}

	/** Settings keys that hold a secret (left out of an export unless asked for). */
	private static function secret_keys() {
		return array( 'recaptcha_v2_secret', 'recaptcha_v3_secret', 'turnstile_secret', 'hcaptcha_secret', 'google_client_secret', 'facebook_app_secret' );
	}

	/**
	 * Cleans one value of the Settings page, by key. Unknown keys are dropped (returns null).
	 *
	 * @param string $key   Settings key.
	 * @param mixed  $value Raw value from the file.
	 * @return mixed|null
	 */
	public static function clean_setting( $key, $value ) {
		if ( ! is_scalar( $value ) ) {
			return null;
		}
		$value = (string) $value;

		$int = function ( $min, $max ) use ( $value ) {
			return is_numeric( $value ) ? max( $min, min( $max, (int) $value ) ) : null;
		};
		$pick = function ( array $allowed ) use ( $value ) {
			return in_array( $value, $allowed, true ) ? $value : null;
		};
		$hex = function () use ( $value ) {
			$c = sanitize_hex_color( $value );
			return $c ? $c : null;
		};

		switch ( $key ) {
			case 'category_label':
				return substr( sanitize_text_field( $value ), 0, 100 );
			case 'rp_selector':
			case 'pt_exclude':
			case 'pt_morph_selector':
				return substr( sanitize_text_field( $value ), 0, 200 );
			case 'google_maps_api_key':
			case 'recaptcha_v2_site':
			case 'recaptcha_v2_secret':
			case 'recaptcha_v3_site':
			case 'recaptcha_v3_secret':
			case 'turnstile_site':
			case 'turnstile_secret':
			case 'hcaptcha_site':
			case 'hcaptcha_secret':
				return substr( preg_replace( '/[^A-Za-z0-9_\-]/', '', $value ), 0, 200 );
			case 'google_client_id':
			case 'google_client_secret':
			case 'facebook_app_id':
			case 'facebook_app_secret':
				return substr( preg_replace( '/[^A-Za-z0-9_.\-]/', '', $value ), 0, 200 );
			case 'loop_cache_ttl':
				return $int( 0, DAY_IN_SECONDS );
			// WooCommerce tab: the features that are off (known names only) and the Wishlist / Compare / Recently viewed options.
			case 'woo_off':
				return implode( ',', array_values( array_intersect( array_keys( Imagint_Woo_Settings::features() ), array_filter( array_map( 'sanitize_key', explode( ',', $value ) ) ) ) ) );
			case 'wl_storage':
				return $pick( array( 'auto', 'cookie' ) );
			case 'wl_max':
				return $int( 1, 200 );
			case 'cmp_max':
				return $int( 2, 8 );
			case 'rv_max':
				return $int( 4, 40 );
			// Duplicate posts.
			case 'dup_off':
				return implode( ',', array_values( array_filter( array_map( 'sanitize_key', explode( ',', $value ) ) ) ) );
			case 'dup_suffix':
				return substr( sanitize_text_field( $value ), 0, 40 );
			case 'dup_status':
				return $pick( array( 'draft', 'pending', 'same' ) );
			case 'dup_after':
				return $pick( array( 'list', 'edit' ) );
			case 'dup_enabled':
			case 'cc_enabled':
			case 'cc_reject':
			case 'cc_cat_preferences':
			case 'cc_cat_analytics':
			case 'cc_cat_marketing':
			case 'cc_fab':
			case 'cc_gcm':
			case 'sm_enabled':
			case 'sm_touch':
			case 'sm_anchors':
			case 'pt_enabled':
			case 'pt_morph':
			case 'pl_enabled':
			case 'pl_once':
			case 'btt_enabled':
			case 'rp_enabled':
			case 'sw_enabled':
			case 'sw_tooltip':
			case 'sw_labels':
			case 'sw_show_value':
			case 'social_autolink':
				return 'yes' === $value ? 'yes' : '';
			case 'sk_primary':
			case 'sk_on_primary':
			case 'sk_text':
			case 'sk_surface':
			case 'sk_border':
			case 'sk_accent':
				return '' === $value ? '' : $hex();
			case 'sk_radius':
				return '' === $value ? '' : $int( 0, 40 );
			case 'sk_shadow':
				return '' === $value ? '' : $pick( array_keys( Imagint_Style_Kit::shadows() ) );
			case 'btt_position':
				return $pick( array( 'right', 'left' ) );
			case 'btt_shape':
				return $pick( array( 'circle', 'rounded' ) );
			case 'btt_offset':
				return $int( 50, 5000 );
			case 'btt_size':
				return $int( 32, 80 );
			case 'btt_edge':
				return $int( 0, 120 );
			case 'btt_bg':
			case 'btt_fg':
			case 'rp_color':
			case 'pt_color':
			case 'sw_selected':
				return $hex();
			case 'rp_position':
				return $pick( array( 'top', 'bottom' ) );
			case 'rp_height':
				return $int( 1, 16 );
			case 'rp_scope':
				return $pick( array( 'posts', 'singular', 'all' ) );
			case 'sm_duration':
				return $int( 300, 3000 );
			case 'sm_wheel':
				return $int( 30, 300 );
			case 'sm_offset':
				return $int( 0, 400 );
			case 'pt_style':
				return $pick( array( 'fade', 'slide', 'curtain' ) );
			case 'pt_duration':
				return $int( 150, 1500 );
			// Page preloader.
			case 'pl_style':
				return $pick( array_keys( Admin_Menu::preloader_styles() ) );
			case 'pl_exit':
				return $pick( array_keys( Admin_Menu::preloader_exits() ) );
			case 'pl_scope':
				return $pick( array( 'all', 'home' ) );
			case 'pl_bg':
			case 'pl_color':
				return $hex();
			case 'pl_logo':
				return esc_url_raw( trim( $value ), array( 'http', 'https' ) );
			case 'pl_text':
				return substr( sanitize_text_field( $value ), 0, 60 );
			case 'pl_size':
				return $int( 24, 300 );
			case 'pl_min':
				return $int( 0, 5000 );
			case 'pl_max':
				return $int( 1000, 15000 );
			case 'sw_shape':
				return $pick( array( 'circle', 'rounded', 'square' ) );
			case 'sw_unavailable':
				return $pick( array( 'cross', 'blur', 'hide' ) );
			case 'sw_size':
				return $int( 20, 80 );
			// Cookie consent. The pasted scripts are never imported: code from a file is not code a person typed.
			case 'cc_layout':
				return $pick( Imagint_Cookie_Consent::layouts() );
			case 'cc_fab_pos':
				return $pick( array( 'left', 'right' ) );
			case 'cc_title':
				return substr( sanitize_text_field( $value ), 0, 100 );
			case 'cc_accept_label':
			case 'cc_reject_label':
			case 'cc_customize_label':
			case 'cc_save_label':
				return substr( sanitize_text_field( $value ), 0, 40 );
			case 'cc_message':
				return substr( sanitize_textarea_field( $value ), 0, 600 );
			case 'cc_policy_url':
				return esc_url_raw( trim( $value ), array( 'http', 'https' ) );
			case 'cc_version':
				$v = preg_replace( '/[^A-Za-z0-9._\-]/', '', $value );
				return '' === $v ? '1' : substr( $v, 0, 20 );
			case 'cc_days':
				return $int( 30, 395 );
			case 'cc_radius':
				return $int( 0, 40 );
			case 'cc_bg':
			case 'cc_text':
			case 'cc_accent':
			case 'cc_on_accent':
				return $hex();
		}

		return null;
	}

	/* ---------------------------------------------------------------
	 * Export
	 * ------------------------------------------------------------- */

	/** The export document (array), ready for json_encode(). */
	public static function build_export( $include_secrets = false ) {
		$widgets = array();
		foreach ( array_keys( Admin_Menu::widgets_meta() ) as $slug ) {
			$widgets[ $slug ] = Admin_Menu::is_widget_enabled( $slug );
		}

		$extensions = array();
		foreach ( array_keys( Admin_Menu::extensions_meta() ) as $slug ) {
			$extensions[ $slug ] = Admin_Menu::is_extension_enabled( $slug );
		}

		$settings = Admin_Menu::get_settings();
		unset( $settings['delete_data_on_uninstall'] );
		// Pasted cookie-consent scripts stay on the site they were written on (they are never imported).
		unset( $settings['cc_scripts_preferences'], $settings['cc_scripts_analytics'], $settings['cc_scripts_marketing'] );
		if ( ! $include_secrets ) {
			foreach ( self::secret_keys() as $key ) {
				unset( $settings[ $key ] );
			}
		}

		return array(
			'plugin'         => self::PLUGIN_ID,
			'format'         => self::FORMAT,
			'plugin_version' => ELEMENTOR_ADDON_VERSION,
			'exported'       => gmdate( 'c' ),
			'secrets'        => (bool) $include_secrets,
			'data'           => array(
				'widgets'    => $widgets,
				'extensions' => $extensions,
				'settings'   => $settings,
			),
		);
	}

	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		check_admin_referer( Admin_Menu::NONCE_ACTION );

		$doc  = self::build_export( ! empty( $_POST['include_secrets'] ) );
		$name = 'imagint-addons-settings-' . wp_date( 'Y-m-d' ) . '.json';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		echo wp_json_encode( $doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a JSON download, not HTML.
		exit;
	}

	/* ---------------------------------------------------------------
	 * Import
	 * ------------------------------------------------------------- */

	private static function back( array $args ) {
		wp_safe_redirect(
			add_query_arg(
				array_merge( array( 'page' => Admin_Menu::MENU_SLUG . '-settings', 'tab' => 'backup' ), $args ),
				admin_url( 'admin.php' )
			) . '#eaa-backup'
		);
		exit;
	}

	/** Messages for the ?eaa_import_error=code notice. */
	public static function error_messages() {
		return array(
			'nofile'   => __( 'Choose a settings file (.json) first.', 'elementor-addon' ),
			'upload'   => __( 'The file could not be uploaded. Try again.', 'elementor-addon' ),
			'toolarge' => __( 'That file is too large to be a settings export.', 'elementor-addon' ),
			'invalid'  => __( 'That file is not a valid Imagint Addons settings export.', 'elementor-addon' ),
			'newer'    => __( 'That file was made by a newer version of the plugin. Update this site first.', 'elementor-addon' ),
			'nothing'  => __( 'Nothing was imported. Tick at least one part to import.', 'elementor-addon' ),
		);
	}

	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		check_admin_referer( Admin_Menu::NONCE_ACTION );

		$file = isset( $_FILES['eaa_import_file'] ) && is_array( $_FILES['eaa_import_file'] ) ? $_FILES['eaa_import_file'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below.
		if ( ! $file || empty( $file['tmp_name'] ) || ! empty( $file['error'] ) && UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
			self::back( array( 'eaa_import_error' => 'nofile' ) );
		}
		if ( ! empty( $file['error'] ) || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::back( array( 'eaa_import_error' => 'upload' ) );
		}
		if ( (int) $file['size'] > self::MAX_BYTES ) {
			self::back( array( 'eaa_import_error' => 'toolarge' ) );
		}

		$raw = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP_SSRF -- a local upload, not a URL.
		$doc = is_string( $raw ) ? json_decode( $raw, true ) : null;

		$want   = isset( $_POST['import_parts'] ) && is_array( $_POST['import_parts'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['import_parts'] ) ) : array();
		$result = self::apply_document( $doc, $want );

		if ( '' !== $result['error'] ) {
			self::back( array( 'eaa_import_error' => $result['error'] ) );
		}

		self::back(
			array(
				'eaa_imported' => implode( ',', $result['done'] ),
				'eaa_skipped'  => (string) $result['skipped'],
			)
		);
	}

	/**
	 * Checks an export document and applies the parts asked for. Used by the Export & import screen, the REST API and WP-CLI.
	 *
	 * @param mixed    $doc  The decoded JSON document.
	 * @param string[] $want Parts to import: widgets (widgets and extensions on / off) and / or settings.
	 * @return array {
	 *     @type string   $error   '' when it worked, else invalid | newer | nothing.
	 *     @type string[] $done    Parts that were applied (widgets, extensions, settings).
	 *     @type int      $skipped Entries in the file this version does not know.
	 * }
	 */
	public static function apply_document( $doc, array $want ) {
		$fail = function ( $code ) {
			return array( 'error' => $code, 'done' => array(), 'skipped' => 0 );
		};

		if ( ! is_array( $doc ) || ! isset( $doc['plugin'], $doc['data'] ) || self::PLUGIN_ID !== $doc['plugin'] || ! is_array( $doc['data'] ) ) {
			return $fail( 'invalid' );
		}
		if ( isset( $doc['format'] ) && (int) $doc['format'] > self::FORMAT ) {
			return $fail( 'newer' );
		}

		$data    = $doc['data'];
		$done    = array();
		$skipped = 0;

		// Widgets and extensions on / off. A slug missing from the file keeps its current state here.
		if ( in_array( 'widgets', $want, true ) ) {
			if ( isset( $data['widgets'] ) && is_array( $data['widgets'] ) ) {
				$skipped += self::apply_switches( $data['widgets'], array_keys( Admin_Menu::widgets_meta() ), Admin_Menu::get_disabled_widgets(), Admin_Menu::OPTION_DISABLED_WIDGETS );
				$done[]   = 'widgets';
			}
			if ( isset( $data['extensions'] ) && is_array( $data['extensions'] ) ) {
				$skipped += self::apply_switches( $data['extensions'], array_keys( Admin_Menu::extensions_meta() ), Admin_Menu::get_disabled_extensions(), Admin_Menu::OPTION_DISABLED_EXTENSIONS );
				$done[]   = 'extensions';
			}
		}

		// Settings page values. A key missing from the file keeps its current value (so secrets stay put).
		if ( in_array( 'settings', $want, true ) && isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$settings = Admin_Menu::get_settings();
			foreach ( $data['settings'] as $key => $value ) {
				$clean = is_string( $key ) ? self::clean_setting( $key, $value ) : null;
				if ( null === $clean ) {
					++$skipped;
					continue;
				}
				$settings[ $key ] = $clean;
			}
			update_option( Admin_Menu::OPTION_SETTINGS, $settings );
			$done[] = 'settings';
		}

		if ( ! $done ) {
			return $fail( 'nothing' );
		}

		return array(
			'error'   => '',
			'done'    => $done,
			'skipped' => $skipped,
		);
	}

	/**
	 * Applies a slug => on/off map to a "disabled list" option.
	 *
	 * @param array  $map      slug => bool from the file.
	 * @param array  $known    Slugs this version has.
	 * @param array  $disabled Currently disabled slugs.
	 * @param string $option   Option name of the disabled list.
	 * @return int Number of slugs in the file that this version does not have.
	 */
	private static function apply_switches( array $map, array $known, array $disabled, $option ) {
		$off     = array_flip( array_intersect( $disabled, $known ) );
		$unknown = 0;

		foreach ( $map as $slug => $on ) {
			$slug = is_string( $slug ) ? sanitize_key( $slug ) : '';
			if ( ! in_array( $slug, $known, true ) ) {
				++$unknown;
				continue;
			}
			if ( $on ) {
				unset( $off[ $slug ] );
			} else {
				$off[ $slug ] = true;
			}
		}

		update_option( $option, array_values( array_keys( $off ) ) );
		return $unknown;
	}
}
