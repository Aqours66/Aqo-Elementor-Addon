<?php
/**
 * Extensions Loader Class
 *
 * Loads Elementor extensions. The list of extensions comes from
 * Admin_Menu::extensions_meta() (single source of truth, same as widgets),
 * so adding an extension only needs one new entry there plus its file in
 * extensions/<slug>.php.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Extensions_Loader {

	public function load() {
		$disabled = Admin_Menu::get_disabled_extensions();

		foreach ( array_keys( Admin_Menu::extensions_meta() ) as $slug ) {
			if ( in_array( $slug, $disabled, true ) ) {
				continue;
			}

			$file = ELEMENTOR_ADDON_PATH . 'extensions/' . $slug . '.php';

			if ( file_exists( $file ) ) {
				require_once $file;
			} elseif ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
				error_log( "Elementor Addon: Extension file not found - $file" );
			}
		}
	}
}
