<?php
/**
 * Wishlist
 *
 * Remembers the products (or any posts) a visitor saved with the Wishlist
 * Button widget.
 *
 *  - Visitors who are not logged in: a first-party cookie (imagint_wishlist,
 *    product IDs, newest first). It is written by JavaScript, never by PHP,
 *    on purpose: pages are often served from a page cache, where PHP does not
 *    run, so a server-side cookie would silently stop working.
 *  - Logged-in visitors: the list is saved in their user meta, so it follows
 *    them to another phone or computer. The cookie holds a copy, and the list
 *    they built before logging in is merged into the account once.
 *
 * The Loop Grid / Loop Carousel "Wishlist" source reads the list on the server
 * (the AJAX request carries the cookie / the login), which is what makes the
 * wishlist page. Buttons and counters are filled in by JavaScript after the
 * page loads, so they also work on cached pages.
 *
 * Filters:
 *   imagint_wishlist_storage      ( string ) "auto" (cookie, plus user meta for
 *                                  logged-in visitors) or "cookie" (cookie only).
 *   imagint_wishlist_max          ( int )    how many items a list keeps (default 100, at most 200).
 *   imagint_wishlist_cookie_days  ( int )    how long the cookie lives (default 180).
 *   imagint_wishlist_keep_out_of_stock ( bool ) keep out of stock products on the list while Back In Stock is on (default true).
 *
 * Shared link: the page address plus ?imagint_wl=12,34 shows that list read-only (see shared_ids()).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Wishlist {

	/** Cookie with the list (comma separated IDs, newest first). */
	const COOKIE = 'imagint_wishlist';

	/** Cookie that says which account the cookie list was synced with. Written by JavaScript. */
	const USER_COOKIE = 'imagint_wishlist_u';

	/** User meta key of the saved list. */
	const META = '_imagint_wishlist';

	/** Nonce action for saving. The nonce is handed out by the "sync" request, never printed in the page (cached pages would serve it stale). */
	const NONCE = 'imagint_wishlist';

	/** Query argument of a shared link: ?imagint_wl=12,34,56 (post IDs, comma separated). */
	const SHARE_PARAM = 'imagint_wl';

	public static function init() {
		// Switched off on the Imagint Addons > WooCommerce screen.
		if ( ! Imagint_Woo_Settings::is_enabled( 'wishlist' ) ) {
			return;
		}

		// Only logged-in visitors talk to the server. Guests use the cookie alone.
		add_action( 'wp_ajax_imagint_wishlist_sync', array( __CLASS__, 'ajax_sync' ) );
		add_action( 'wp_ajax_imagint_wishlist_save', array( __CLASS__, 'ajax_save' ) );

		// The list built before logging in joins the account's list (the login request carries the cookie).
		add_action( 'wp_login', array( __CLASS__, 'merge_on_login' ), 10, 2 );

		// Safety net: the widgets print the settings themselves, this covers pages where only a Loop Grid is present.
		add_action( 'wp_footer', array( __CLASS__, 'print_config' ), 4 );
	}

	/* ------------------------------------------------------------
	 * Settings
	 * ---------------------------------------------------------- */

	/** "auto" or "cookie". */
	public static function storage() {
		return 'cookie' === apply_filters( 'imagint_wishlist_storage', Imagint_Woo_Settings::value( 'wl_storage', 'auto' ) ) ? 'cookie' : 'auto';
	}

	/** True when the list of the logged-in visitor lives in user meta. */
	public static function uses_user_meta() {
		return is_user_logged_in() && 'auto' === self::storage();
	}

	/** How many items a list keeps. A cookie is small, so never more than 200. */
	public static function max_items() {
		return max( 1, min( 200, (int) apply_filters( 'imagint_wishlist_max', Imagint_Woo_Settings::number( 'wl_max', 100, 1, 200 ) ) ) );
	}

	/** Settings for wishlist.js. */
	public static function config() {
		return array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'sync'    => self::uses_user_meta(),
			'userId'  => self::uses_user_meta() ? get_current_user_id() : 0,
			'days'    => max( 1, min( 730, (int) apply_filters( 'imagint_wishlist_cookie_days', 180 ) ) ),
			'max'     => self::max_items(),
		);
	}

	/** Hand the settings to wishlist.js, once per page. */
	public static function print_config() {
		static $done = false;
		if ( $done || ! wp_script_is( 'wishlist-script', 'registered' ) || ! wp_script_is( 'wishlist-script', 'enqueued' ) ) {
			return;
		}
		if ( wp_script_is( 'wishlist-script', 'done' ) ) {
			return;
		}
		$done = true;
		wp_add_inline_script( 'wishlist-script', 'window.imagintWishlist=' . wp_json_encode( self::config() ) . ';', 'before' );
	}

	/* ------------------------------------------------------------
	 * The list
	 * ---------------------------------------------------------- */

	/**
	 * Turn anything into a clean list of post IDs: positive integers, no
	 * duplicates, original order, at most max_items().
	 *
	 * @param array|string $raw Comma separated string or an array.
	 * @return int[]
	 */
	public static function clean_ids( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = explode( ',', substr( $raw, 0, 1600 ) );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$ids = array();
		foreach ( $raw as $value ) {
			$id = is_scalar( $value ) ? absint( $value ) : 0;
			if ( $id ) {
				$ids[ $id ] = $id;
			}
		}
		return array_slice( array_values( $ids ), 0, self::max_items() );
	}

	/** The list in the cookie of this request. */
	public static function cookie_ids() {
		if ( empty( $_COOKIE[ self::COOKIE ] ) ) {
			return array();
		}
		return self::clean_ids( (string) wp_unslash( $_COOKIE[ self::COOKIE ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- split and cast to int in clean_ids().
	}

	/** The saved list of one account. */
	public static function user_ids( $user_id ) {
		return self::clean_ids( get_user_meta( (int) $user_id, self::META, true ) );
	}

	/**
	 * The list of the current visitor, newest first.
	 *
	 * @return int[]
	 */
	public static function ids() {
		if ( self::uses_user_meta() ) {
			return self::user_ids( get_current_user_id() );
		}
		return self::cookie_ids();
	}

	/** Can this post be saved? Published, public content only: never a draft, a template or a menu item. */
	public static function is_saveable( $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return false;
		}
		if ( ! is_post_type_viewable( $post->post_type ) ) {
			return false;
		}
		return ! in_array( $post->post_type, array( 'elementor_library', 'imagint_template' ), true );
	}

	/* ------------------------------------------------------------
	 * AJAX (logged-in visitors)
	 * ---------------------------------------------------------- */

	/**
	 * Merge the cookie list into the account that just logged in.
	 *
	 * Skipped when the cookie says it belongs to another account (a shared
	 * computer): that person's list must never end up in this account.
	 *
	 * @param string  $user_login Login name.
	 * @param WP_User $user       The user.
	 */
	public static function merge_on_login( $user_login, $user ) {
		if ( 'auto' !== self::storage() || ! $user instanceof WP_User ) {
			return;
		}
		$mark = isset( $_COOKIE[ self::USER_COOKIE ] ) ? absint( wp_unslash( $_COOKIE[ self::USER_COOKIE ] ) ) : 0;
		if ( $mark && (int) $user->ID !== $mark ) {
			return;
		}
		$guest = array_values( array_filter( self::cookie_ids(), array( __CLASS__, 'is_saveable' ) ) );
		if ( ! $guest ) {
			return;
		}
		$ids    = self::user_ids( $user->ID );
		$merged = self::clean_ids( array_merge( $ids, array_diff( $guest, $ids ) ) );
		if ( $merged !== $ids ) {
			update_user_meta( $user->ID, self::META, $merged );
		}
	}

	/**
	 * Read: the saved list of this account and a fresh nonce for saving.
	 * Nothing is written here, so it needs no nonce of its own.
	 */
	public static function ajax_sync() {
		if ( ! self::uses_user_meta() ) {
			wp_send_json_error( array( 'message' => 'not_logged_in' ), 403 );
		}
		wp_send_json_success(
			array(
				'ids'   => self::user_ids( get_current_user_id() ),
				'nonce' => wp_create_nonce( self::NONCE ),
			)
		);
	}

	/**
	 * Write: add one item, remove one, merge the guest list, or clear.
	 * Always answers with the resulting list.
	 */
	public static function ajax_save() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! self::uses_user_meta() ) {
			wp_send_json_error( array( 'message' => 'not_logged_in' ), 403 );
		}

		$uid = get_current_user_id();
		$op  = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$id  = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$ids = self::user_ids( $uid );

		switch ( $op ) {
			case 'add':
				if ( ! $id || ! self::is_saveable( $id ) ) {
					wp_send_json_error( array( 'message' => 'bad_item' ), 400 );
				}
				$ids = self::clean_ids( array_merge( array( $id ), $ids ) ); // Newest first.
				break;

			case 'remove':
				$ids = array_values( array_diff( $ids, array( $id ) ) );
				break;

			case 'merge':
				// The list the visitor built before logging in joins the account list, once.
				$guest = isset( $_POST['ids'] ) ? self::clean_ids( sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) : array();
				$guest = array_values( array_filter( $guest, array( __CLASS__, 'is_saveable' ) ) );
				$ids   = self::clean_ids( array_merge( $ids, array_diff( $guest, $ids ) ) );
				break;

			case 'clear':
				$ids = array();
				break;

			default:
				wp_send_json_error( array( 'message' => 'bad_request' ), 400 );
		}

		if ( $ids ) {
			update_user_meta( $uid, self::META, $ids );
		} else {
			delete_user_meta( $uid, self::META );
		}

		wp_send_json_success( array( 'ids' => $ids ) );
	}

	/* ------------------------------------------------------------
	 * For the Loop Grid / Loop Carousel "Wishlist" source
	 * ---------------------------------------------------------- */

	/**
	 * The list in a shared link, when the page was opened from one.
	 *
	 * A shared link carries plain post IDs in the address (?imagint_wl=12,34). It is read-only: it is never
	 * saved into the visitor's own list. The Wishlist loop asks for its items with an AJAX request, which
	 * does not carry the page address, so the address of the page that sent the request (the referer) is
	 * read as well.
	 *
	 * @return int[] Empty when this is not a shared view.
	 */
	public static function shared_ids() {
		$raw = '';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a public, read-only link: nothing is changed.
		if ( isset( $_GET[ self::SHARE_PARAM ] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_GET[ self::SHARE_PARAM ] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( '' === $raw && wp_doing_ajax() ) {
			$ref   = function_exists( 'wp_get_raw_referer' ) ? wp_get_raw_referer() : '';
			$query = $ref ? (string) wp_parse_url( $ref, PHP_URL_QUERY ) : '';
			if ( '' !== $query ) {
				wp_parse_str( $query, $args );
				if ( isset( $args[ self::SHARE_PARAM ] ) && is_string( $args[ self::SHARE_PARAM ] ) ) {
					$raw = sanitize_text_field( $args[ self::SHARE_PARAM ] );
				}
			}
		}
		if ( '' === $raw || ! preg_match( '/^[0-9,]+$/', $raw ) ) {
			return array();
		}
		return self::clean_ids( $raw );
	}

	/** Is this request a shared view? */
	public static function is_shared_view() {
		return (bool) self::shared_ids();
	}

	/**
	 * Keep only items a visitor may see: published posts, and for products also
	 * the catalogue visibility / "hide out of stock" rules of WooCommerce.
	 *
	 * @param int[] $ids Saved IDs.
	 * @return int[]
	 */
	public static function visible_ids( array $ids ) {
		$out = array();
		foreach ( $ids as $id ) {
			if ( ! self::is_saveable( $id ) ) {
				continue;
			}
			if ( 'product' === get_post_type( $id ) && function_exists( 'wc_get_product' ) ) {
				$product = wc_get_product( $id );
				if ( ! $product || ! self::product_listable( $product ) ) {
					continue;
				}
			}
			$out[] = (int) $id;
		}
		return $out;
	}

	/**
	 * May this product be shown on the wishlist page?
	 *
	 * WooCommerce's own check (is_visible) drops out of stock products when the shop hides them. For a
	 * wishlist that would make a saved item silently disappear, exactly when a visitor wants to hear it is
	 * back. So while Back In Stock is on, an out of stock product stays listed (its catalogue visibility
	 * and published state still count).
	 *
	 * Filter imagint_wishlist_keep_out_of_stock ( bool ) returns false to use WooCommerce's rule as it is.
	 *
	 * @param WC_Product $product The product.
	 * @return bool
	 */
	public static function product_listable( $product ) {
		if ( $product->is_visible() ) {
			return true;
		}
		$keep = class_exists( 'Imagint_Woo_Settings' )
			&& Imagint_Woo_Settings::is_enabled( 'back-in-stock' )
			&& apply_filters( 'imagint_wishlist_keep_out_of_stock', true, $product );
		if ( ! $keep || $product->is_in_stock() ) {
			return false;
		}
		// Out of stock only: a hidden product or one the visitor may not read is still left out.
		return 'publish' === get_post_status( $product->get_id() ) && ! in_array( $product->get_catalog_visibility(), array( 'hidden' ), true );
	}
}
