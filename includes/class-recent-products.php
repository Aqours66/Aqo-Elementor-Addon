<?php
/**
 * Recently viewed products
 *
 * Remembers which products a visitor opened, in a small first-party cookie
 * written by JavaScript (assets/loop-recent/loop-recent.js). It is written in
 * the browser on purpose: product pages are often served from a page cache,
 * where PHP never runs, so a server-side cookie would silently stop working.
 *
 * The Loop Grid / Loop Carousel "Recently viewed" source reads the cookie on
 * the server (the AJAX request sends it), so the list is always the current
 * visitor's own.
 *
 * WooCommerce's own cookie (woocommerce_recently_viewed) is used as a
 * fallback. WooCommerce only fills it while its "Recently Viewed Products"
 * widget is active, so it is not enough on its own.
 *
 * Filters:
 *   imagint_track_recently_viewed ( bool ) return false to stop tracking.
 *   imagint_recent_products_max   ( int )  how many IDs the cookie keeps (default 20).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Recent_Products {

	const COOKIE = 'imagint_recent';

	const WC_COOKIE = 'woocommerce_recently_viewed';

	public static function init() {
		// Switched off on the Imagint Addons > WooCommerce screen.
		if ( ! Imagint_Woo_Settings::is_enabled( 'recent' ) ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_tracker' ), 20 );
	}

	/** Product IDs, newest first. Always plain integers. */
	public static function ids( $limit = 20 ) {
		$raw = '';
		if ( ! empty( $_COOKIE[ self::COOKIE ] ) ) {
			$raw = (string) wp_unslash( $_COOKIE[ self::COOKIE ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- split and cast to int below.
			$sep = ',';
		} elseif ( ! empty( $_COOKIE[ self::WC_COOKIE ] ) ) {
			$raw = (string) wp_unslash( $_COOKIE[ self::WC_COOKIE ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$sep = '|';
		}
		if ( '' === $raw ) {
			return array();
		}

		// The WooCommerce cookie lists the oldest first.
		$ids = array_map( 'absint', explode( $sep, substr( $raw, 0, 400 ) ) );
		if ( '|' === $sep ) {
			$ids = array_reverse( $ids );
		}
		$ids = array_values( array_unique( array_filter( $ids ) ) );

		return array_slice( $ids, 0, max( 1, (int) $limit ) );
	}

	/** Load the (tiny) script on product pages so every product view is remembered. */
	public static function enqueue_tracker() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! apply_filters( 'imagint_track_recently_viewed', true ) ) {
			return;
		}
		// Registered by Assets_Loader when Elementor registers its frontend scripts (priority 5).
		if ( ! wp_script_is( 'loop-recent-script', 'registered' ) ) {
			return;
		}
		wp_enqueue_script( 'loop-recent-script' );
		wp_add_inline_script(
			'loop-recent-script',
			'window.imagintRecent=' . wp_json_encode(
				array(
					'id'  => (int) get_queried_object_id(),
					'max' => (int) apply_filters( 'imagint_recent_products_max', Imagint_Woo_Settings::number( 'rv_max', 20, 4, 40 ) ),
				)
			) . ';',
			'before'
		);
	}
}
