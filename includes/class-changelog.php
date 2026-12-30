<?php
/**
 * "What's new": the release notes on the Dashboard.
 *
 * The notes live in includes/changelog.php. The box opens by itself after an update, until the
 * user clicks "Got it" (remembered per user).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Changelog {

	/** User meta: the newest version this user has marked as read. */
	const META = 'imagint_seen_version';

	const ACTION = 'imagint_changelog_seen';

	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_seen' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
	}

	/** Version => array( date, notes ), newest first. */
	public static function entries() {
		$entries = require ELEMENTOR_ADDON_PATH . 'includes/changelog.php';
		uksort( $entries, function ( $a, $b ) {
			return version_compare( $b, $a );
		} );
		return $entries;
	}

	/** Has the current user not yet read the notes of this version? */
	public static function is_unread() {
		$seen = (string) get_user_meta( get_current_user_id(), self::META, true );
		return '' === $seen || version_compare( $seen, ELEMENTOR_ADDON_VERSION, '<' );
	}

	public static function handle_seen() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}
		check_admin_referer( self::ACTION );
		update_user_meta( get_current_user_id(), self::META, ELEMENTOR_ADDON_VERSION );
		wp_safe_redirect( admin_url( 'admin.php?page=' . Admin_Menu::MENU_SLUG ) );
		exit;
	}

	/** A "What's new" link under the plugin on the Plugins screen. */
	public static function row_meta( $links, $file ) {
		if ( dirname( $file ) === basename( untrailingslashit( ELEMENTOR_ADDON_PATH ) ) && current_user_can( 'manage_options' ) ) {
			$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=' . Admin_Menu::MENU_SLUG . '#eaa-whats-new' ) ) . '">' . esc_html__( 'What\'s new', 'elementor-addon' ) . '</a>';
		}
		return $links;
	}
}
