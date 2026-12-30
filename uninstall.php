<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Always removed: the plugin's options, caches and scheduled tasks.
 *
 * Removed only when "Delete all data when the plugin is deleted" is ticked in
 * Settings > Data & privacy: the stored Form Submissions and the files visitors
 * uploaded through forms. They are personal data, so they are never deleted
 * unless the site owner asked for it (deleting and re-installing the plugin to
 * update it must not wipe the inbox).
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Read this BEFORE the settings option is deleted below.
$eaddon_settings = get_option( 'elementor_addon_settings', array() );
$eaddon_wipe     = is_array( $eaddon_settings ) && isset( $eaddon_settings['delete_data_on_uninstall'] ) && 'yes' === $eaddon_settings['delete_data_on_uninstall'];

/**
 * IDs of every post of a type, whatever its status.
 *
 * Uses SQL on purpose: the plugin's post types are not registered while it is
 * being uninstalled, and get_posts( 'post_status' => 'any' ) can skip the
 * private posts of a post type WordPress does not know about.
 *
 * @param string $post_type Post type.
 * @return int[]
 */
function eaddon_uninstall_post_ids( $post_type ) {
	global $wpdb;
	return array_map(
		'intval',
		(array) $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 500", $post_type )
		)
	);
}

/**
 * Delete every post of a type (and its meta), in batches.
 *
 * @param string $post_type Post type.
 */
function eaddon_uninstall_delete_posts( $post_type ) {
	$last_first = 0;
	for ( $i = 0; $i < 2000; $i++ ) { // Hard stop: never loop forever.
		$ids = eaddon_uninstall_post_ids( $post_type );
		if ( empty( $ids ) || $ids[0] === $last_first ) {
			break;
		}
		$last_first = $ids[0];
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
	}
}

/**
 * Remove a folder and everything in it, but only if it really sits inside the uploads folder.
 *
 * @param string $dir Absolute path.
 */
function eaddon_uninstall_remove_dir( $dir ) {
	$up = wp_upload_dir( null, false );
	if ( ! empty( $up['error'] ) || empty( $up['basedir'] ) ) {
		return;
	}
	$base = realpath( $up['basedir'] );
	$real = realpath( $dir );
	if ( ! $base || ! $real || 0 !== strpos( $real, $base . DIRECTORY_SEPARATOR ) || ! is_dir( $real ) ) {
		return;
	}

	$items = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $real, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $items as $item ) {
		$path = $item->getPathname();
		if ( $item->isLink() || $item->isFile() ) {
			@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		} elseif ( $item->isDir() ) {
			@rmdir( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		}
	}
	@rmdir( $real ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
}

delete_option( 'elementor_addon_disabled_widgets' );
delete_option( 'elementor_addon_disabled_extensions' );
delete_option( 'elementor_addon_last_cleanup' );
delete_option( 'elementor_addon_settings' );
delete_option( 'elementor_addon_custom_js' );
delete_option( 'eaddon_cv_track' );
delete_option( 'eaddon_tb_types' );
delete_option( 'eaddon_woo_templates' );
delete_option( 'eaddon_account_menu' );
delete_option( 'eaddon_cart_rules' );
delete_option( 'eaddon_gift_options' );
delete_option( 'eaddon_shop_tools' );
wp_clear_scheduled_hook( 'eaddon_ac_cron' );
delete_option( 'eaddon_motion_presets' );
eaddon_uninstall_delete_posts( 'eaddon_sizechart' );
delete_metadata( 'user', 0, 'eaddon_seen_version', '', true );
delete_option( 'eaddon_account_menu_flush' );
delete_option( 'elementor_addon_custom_js_migrated' );
delete_option( 'elementor_addon_custom_js_active' );
delete_option( 'elementor_addon_widget_usage' );
delete_option( 'elementor_addon_widget_usage_stale' );
delete_option( 'eaddon_loop_cache_ver' );
delete_option( 'eaddon_form_webhook_secret' );
delete_metadata( 'user', 0, 'eaddon_social_google', '', true );
delete_metadata( 'user', 0, 'eaddon_social_facebook', '', true );
delete_option( 'eaddon_bis_settings' );
delete_option( 'eaddon_bis_keep_days' );
delete_option( 'eaddon_retention' );
wp_clear_scheduled_hook( 'eaddon_retention_cron' );
delete_option( 'eaddon_ab_db' );

// A/B testing was part of an earlier version: clear what it may have left behind (only counters, no personal data).
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'eaddon_ab' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared

// Remove cached Loop AJAX responses, popup stat throttles and form rate-limit counters (transients).
foreach ( array( 'eaddon_loop_', 'eaddon_ps_', 'eaddon_form_rl_', 'eaddon_auth_rl_', 'eaddon_track_rl_', 'eaddon_gr_', 'eaddon_bis_rl_', 'eaddon_ab_rl_', 'eaddon_ac_rl_', 'eaddon_qt_rl_', 'eaddon_gc_rl_', 'eaddon_sn_cache', 'eaddon_cr_stats' ) as $eaddon_prefix ) {
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_' . $eaddon_prefix ) . '%',
			$wpdb->esc_like( '_transient_timeout_' . $eaddon_prefix ) . '%'
		)
	);
}

// Pending webhook retries.
if ( function_exists( 'wp_unschedule_hook' ) ) {
	wp_unschedule_hook( 'eaddon_form_webhook_retry' );
	wp_unschedule_hook( 'eaddon_bis_send' );
	wp_unschedule_hook( 'eaddon_bis_cleanup' );
}

// Remove all Custom JS scripts (private post type) and their meta.
eaddon_uninstall_delete_posts( 'eaddon_js' );

// Remove all Theme Builder templates (header / footer) and their meta.
eaddon_uninstall_delete_posts( 'eaddon_template' );

// Personal data: only when the site owner asked for it.
if ( $eaddon_wipe ) {
	// Sales tools: quote requests, saved carts and gift cards hold personal data and balances, so they only go when the wipe option is on.
	eaddon_uninstall_delete_posts( 'eaddon_quote' );
	foreach ( array( 'eaddon_carts', 'eaddon_gift_cards', 'eaddon_gift_card_log' ) as $eaddon_table ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . $eaddon_table ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	}
	delete_option( 'eaddon_ac_db' );
	delete_option( 'eaddon_gc_db' );
	eaddon_uninstall_delete_posts( 'eaddon_submission' );

	// Visitors' saved wishlists (user meta).
	delete_metadata( 'user', 0, '_eaddon_wishlist', '', true );

	// Emails waiting for a product to be back in stock (post meta on products and variations).
	delete_post_meta_by_key( '_eaddon_bis' );

	$eaddon_up = wp_upload_dir( null, false );
	if ( empty( $eaddon_up['error'] ) && ! empty( $eaddon_up['basedir'] ) ) {
		// Same folder name as Eaddon_Form_Uploads::DIR.
		eaddon_uninstall_remove_dir( trailingslashit( $eaddon_up['basedir'] ) . 'eaddon-forms' );
	}
}
