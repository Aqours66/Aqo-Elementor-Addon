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
$imagint_settings = get_option( 'elementor_addon_settings', array() );
$imagint_wipe     = is_array( $imagint_settings ) && isset( $imagint_settings['delete_data_on_uninstall'] ) && 'yes' === $imagint_settings['delete_data_on_uninstall'];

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
function imagint_uninstall_post_ids( $post_type ) {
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
function imagint_uninstall_delete_posts( $post_type ) {
	$last_first = 0;
	for ( $i = 0; $i < 2000; $i++ ) { // Hard stop: never loop forever.
		$ids = imagint_uninstall_post_ids( $post_type );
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
function imagint_uninstall_remove_dir( $dir ) {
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
delete_option( 'imagint_cv_track' );
delete_option( 'imagint_tb_types' );
delete_option( 'imagint_woo_templates' );
delete_option( 'imagint_account_menu' );
delete_option( 'imagint_cart_rules' );
delete_option( 'imagint_gift_options' );
delete_option( 'imagint_shop_tools' );
wp_clear_scheduled_hook( 'imagint_ac_cron' );
delete_option( 'imagint_motion_presets' );
imagint_uninstall_delete_posts( 'imagint_sizechart' );
delete_metadata( 'user', 0, 'imagint_seen_version', '', true );
delete_option( 'imagint_account_menu_flush' );
delete_option( 'elementor_addon_custom_js_migrated' );
delete_option( 'elementor_addon_custom_js_active' );
delete_option( 'elementor_addon_widget_usage' );
delete_option( 'elementor_addon_widget_usage_stale' );
delete_option( 'imagint_loop_cache_ver' );
delete_option( 'imagint_form_webhook_secret' );
delete_metadata( 'user', 0, 'imagint_social_google', '', true );
delete_metadata( 'user', 0, 'imagint_social_facebook', '', true );
delete_option( 'imagint_bis_settings' );
delete_option( 'imagint_bis_keep_days' );
delete_option( 'imagint_retention' );
wp_clear_scheduled_hook( 'imagint_retention_cron' );
delete_option( 'imagint_ab_db' );

// A/B testing was part of an earlier version: clear what it may have left behind (only counters, no personal data).
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'imagint_ab' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared

// Remove cached Loop AJAX responses, popup stat throttles and form rate-limit counters (transients).
foreach ( array( 'imagint_loop_', 'imagint_ps_', 'imagint_form_rl_', 'imagint_auth_rl_', 'imagint_track_rl_', 'imagint_gr_', 'imagint_bis_rl_', 'imagint_ab_rl_', 'imagint_ac_rl_', 'imagint_qt_rl_', 'imagint_gc_rl_', 'imagint_sn_cache', 'imagint_cr_stats' ) as $imagint_prefix ) {
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_' . $imagint_prefix ) . '%',
			$wpdb->esc_like( '_transient_timeout_' . $imagint_prefix ) . '%'
		)
	);
}

// Pending webhook retries.
if ( function_exists( 'wp_unschedule_hook' ) ) {
	wp_unschedule_hook( 'imagint_form_webhook_retry' );
	wp_unschedule_hook( 'imagint_bis_send' );
	wp_unschedule_hook( 'imagint_bis_cleanup' );
}

// Remove all Custom JS scripts (private post type) and their meta.
imagint_uninstall_delete_posts( 'imagint_js' );

// Remove all Theme Builder templates (header / footer) and their meta.
imagint_uninstall_delete_posts( 'imagint_template' );

// Personal data: only when the site owner asked for it.
if ( $imagint_wipe ) {
	// Sales tools: quote requests, saved carts and gift cards hold personal data and balances, so they only go when the wipe option is on.
	imagint_uninstall_delete_posts( 'imagint_quote' );
	foreach ( array( 'imagint_carts', 'imagint_gift_cards', 'imagint_gift_card_log' ) as $imagint_table ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . $imagint_table ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	}
	delete_option( 'imagint_ac_db' );
	delete_option( 'imagint_gc_db' );
	imagint_uninstall_delete_posts( 'imagint_submission' );

	// Visitors' saved wishlists (user meta).
	delete_metadata( 'user', 0, '_imagint_wishlist', '', true );

	// Emails waiting for a product to be back in stock (post meta on products and variations).
	delete_post_meta_by_key( '_imagint_bis' );

	$imagint_up = wp_upload_dir( null, false );
	if ( empty( $imagint_up['error'] ) && ! empty( $imagint_up['basedir'] ) ) {
		// Same folder name as Imagint_Form_Uploads::DIR.
		imagint_uninstall_remove_dir( trailingslashit( $imagint_up['basedir'] ) . 'imagint-forms' );
	}
}
