<?php
/**
 * Abandoned cart recovery (WooCommerce)
 *
 * Remembers carts of shoppers whose email is known, and emails them up to three reminders with a link
 * that puts the cart back. A cart is "abandoned" when nothing has changed for the wait time (an hour
 * by default) and no order came of it.
 *
 * Whose email is known:
 *  - logged-in shoppers: their account email, always.
 *  - guests: the email they type in the checkout (assets/cart-recovery/capture.js sends it once the
 *    field holds a valid address). Switch this off with "Remember guests too" to track accounts only,
 *    or return false from the imagint_ac_capture_allowed filter (for a consent banner).
 *
 * Reminders: sent by WP-Cron (every 15 minutes). The first goes out when the cart turns abandoned,
 * the second and third that many hours after the one before. Each email has a recovery link
 * (?imagint_recover=TOKEN) and an unsubscribe link (?imagint_unsub=TOKEN); someone who unsubscribes
 * is never emailed again. A reminder is not sent when the shopper has ordered since. Optionally an
 * email carries a single-use coupon, limited to that email address.
 *
 * Data: one row per cart in {prefix}imagint_carts (token, email, name, items as product ids and
 * quantities, status, reminders sent). Old rows are deleted after the keep time. It is registered with
 * WordPress's personal data export and erase tools, and suggests text for the privacy policy.
 *
 * Status: active (in use) > abandoned (waiting for reminders) > recovered (an order followed)
 *         or optout (asked not to be emailed).
 *
 * Settings: ac_* in Imagint_Shop_Tools.
 *
 * Filters:
 *   imagint_ac_capture_allowed ( bool )  return false to stop remembering guests (for example without consent).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Cart_Recovery {

	const DB_OPTION  = 'imagint_ac_db';
	const DB_VERSION = '1';
	const CRON_HOOK  = 'imagint_ac_cron';
	const SCHEDULE   = 'imagint_15min';

	const SESSION_TOKEN = 'imagint_ac_token';
	const SESSION_EMAIL = 'imagint_ac_email';
	const SESSION_NAME  = 'imagint_ac_name';
	const SESSION_HASH  = 'imagint_ac_hash';

	const NONCE        = 'imagint_ac';
	const ADMIN_NONCE  = 'imagint_ac_admin';
	const MAX_ITEMS    = 50;
	const BATCH        = 30;
	const CAPTURE_RATE = 30; // Captures per address in ten minutes.

	public static function init() {
		// The tools in the WordPress privacy screens and the admin actions work even with the feature off.
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy_text' ) );
		if ( is_admin() ) {
			add_action( 'admin_post_imagint_ac_delete', array( __CLASS__, 'handle_delete' ) );
			add_action( 'admin_post_imagint_ac_clear', array( __CLASS__, 'handle_clear' ) );
		}

		add_filter( 'cron_schedules', array( __CLASS__, 'cron_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval

		if ( ! Imagint_Shop_Tools::is_on( 'recovery' ) ) {
			// Stop the cron job when the feature is off.
			if ( wp_next_scheduled( self::CRON_HOOK ) ) {
				wp_clear_scheduled_hook( self::CRON_HOOK );
			}
			return;
		}

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 300, self::SCHEDULE, self::CRON_HOOK );
		}
		add_action( self::CRON_HOOK, array( __CLASS__, 'run' ) );

		// Remember carts.
		add_action( 'woocommerce_cart_updated', array( __CLASS__, 'snapshot' ), 99 );
		add_action( 'woocommerce_cart_emptied', array( __CLASS__, 'cart_emptied' ), 5 );
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'order_placed' ), 10, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'order_placed_block' ), 10, 1 );

		// The shopper's email while they type it in the checkout.
		add_action( 'wp_ajax_nopriv_imagint_ac_capture', array( __CLASS__, 'ajax_capture' ) );
		add_action( 'wp_ajax_imagint_ac_capture', array( __CLASS__, 'ajax_capture' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_capture' ) );

		// The links in the emails.
		add_action( 'template_redirect', array( __CLASS__, 'handle_links' ), 5 );
	}

	/* ---------------------------------------------------------------
	 * The rules (no WordPress needed)
	 * ------------------------------------------------------------- */

	public static function new_token() {
		return bin2hex( random_bytes( 16 ) );
	}

	public static function is_token( $raw ) {
		return is_string( $raw ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $raw );
	}

	/**
	 * What is kept of a cart: product, variation, quantity and the chosen variation attributes. Nothing
	 * else from the cart item is trusted or stored.
	 *
	 * @param array $contents WC cart contents.
	 * @return array[] product_id, variation_id, qty, variation (attribute => value).
	 */
	public static function clean_items( array $contents ) {
		$out = array();
		foreach ( $contents as $item ) {
			if ( ! is_array( $item ) || empty( $item['product_id'] ) || isset( $item['imagint_gc'] ) ) {
				continue; // Gift cards with a typed amount cannot be put back by id.
			}
			$variation = array();
			if ( ! empty( $item['variation'] ) && is_array( $item['variation'] ) ) {
				foreach ( $item['variation'] as $name => $value ) {
					if ( is_scalar( $value ) ) {
						$variation[ substr( sanitize_text_field( (string) $name ), 0, 100 ) ] = substr( sanitize_text_field( (string) $value ), 0, 100 );
					}
				}
			}
			$out[] = array(
				'product_id'   => (int) $item['product_id'],
				'variation_id' => isset( $item['variation_id'] ) ? (int) $item['variation_id'] : 0,
				'qty'          => max( 1, min( 999, isset( $item['quantity'] ) ? (int) $item['quantity'] : 1 ) ),
				'variation'    => $variation,
			);
			if ( count( $out ) >= self::MAX_ITEMS ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Which reminder is due, if any.
	 *
	 * @param int   $sent       Reminders already sent.
	 * @param int   $max        Reminders to send in all (1 to 3).
	 * @param int   $last_ts    Time of the last reminder (0 when none).
	 * @param int   $now        Now.
	 * @param int[] $delay_hours Hours to wait after the previous reminder: index 2 and 3 are used.
	 * @return int 0 when nothing is due, else the number of the reminder to send (1 to 3).
	 */
	public static function due_step( $sent, $max, $last_ts, $now, array $delay_hours ) {
		$sent = (int) $sent;
		$max  = max( 1, min( 3, (int) $max ) );
		if ( $sent >= $max ) {
			return 0;
		}
		$step = $sent + 1;
		if ( 1 === $step ) {
			return 1; // The cart is already abandoned: send at once.
		}
		$hours = isset( $delay_hours[ $step ] ) ? (int) $delay_hours[ $step ] : 24;
		return ( (int) $now - (int) $last_ts ) >= $hours * HOUR_IN_SECONDS ? $step : 0;
	}

	/** Has a cart been left alone long enough to count as abandoned? */
	public static function is_abandoned( $updated_ts, $now, $wait_minutes ) {
		return ( (int) $now - (int) $updated_ts ) >= (int) $wait_minutes * MINUTE_IN_SECONDS;
	}

	/**
	 * Fills {placeholders} in one pass. A value that itself contains a placeholder (a customer who typed
	 * "{recover_link}" as their name) is NOT filled again. Unknown placeholders are left as they are.
	 */
	public static function render( $template, array $vars ) {
		$map = array();
		foreach ( $vars as $key => $value ) {
			$map[ '{' . $key . '}' ] = (string) $value;
		}
		return strtr( (string) $template, $map );
	}

	/** Plain text to safe HTML for the email: escaped, links clickable, line breaks kept. */
	public static function to_html( $text ) {
		return nl2br( make_clickable( esc_html( $text ) ) );
	}

	/** First name from a full name, or "there". */
	public static function first_name( $name ) {
		$name = trim( (string) $name );
		if ( '' === $name ) {
			return __( 'there', 'elementor-addon' );
		}
		$parts = preg_split( '/\s+/', $name );
		return $parts[0];
	}

	/* ---------------------------------------------------------------
	 * Database
	 * ------------------------------------------------------------- */

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'imagint_carts';
	}

	public static function ensure_table() {
		if ( self::DB_VERSION === get_option( self::DB_OPTION ) ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			token char(32) NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			email varchar(190) NOT NULL DEFAULT '',
			name varchar(100) NOT NULL DEFAULT '',
			items longtext NOT NULL,
			total varchar(32) NOT NULL DEFAULT '0',
			currency varchar(8) NOT NULL DEFAULT '',
			status varchar(12) NOT NULL DEFAULT 'active',
			emails_sent tinyint(3) unsigned NOT NULL DEFAULT 0,
			last_email datetime NULL,
			coupon varchar(60) NOT NULL DEFAULT '',
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created datetime NOT NULL,
			updated datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
			KEY status_updated (status,updated),
			KEY email (email)
		) {$charset};"
		);

		update_option( self::DB_OPTION, self::DB_VERSION, false );
	}

	private static function now_sql() {
		return gmdate( 'Y-m-d H:i:s' );
	}

	/** A row by token, or null. */
	public static function find( $token ) {
		if ( ! self::is_token( $token ) ) {
			return null;
		}
		self::ensure_table();
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE token = %s", $token ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	private static function set_status( $token, $status, array $more = array() ) {
		global $wpdb;
		$wpdb->update( self::table(), array_merge( array( 'status' => $status, 'updated' => self::now_sql() ), $more ), array( 'token' => $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/* ---------------------------------------------------------------
	 * Remembering carts
	 * ------------------------------------------------------------- */

	private static function session() {
		return function_exists( 'WC' ) && WC() && WC()->session ? WC()->session : null;
	}

	/** The email known for the current shopper, or ''. */
	public static function known_email() {
		if ( is_user_logged_in() ) {
			$u = wp_get_current_user();
			return is_email( $u->user_email ) ? $u->user_email : '';
		}
		if ( 'yes' !== Imagint_Shop_Tools::get( 'ac_guests' ) || ! apply_filters( 'imagint_ac_capture_allowed', true ) ) {
			return '';
		}
		$session = self::session();
		$email   = $session ? (string) $session->get( self::SESSION_EMAIL ) : '';
		return is_email( $email ) ? $email : '';
	}

	private static function known_name() {
		if ( is_user_logged_in() ) {
			$u = wp_get_current_user();
			return trim( $u->first_name . ' ' . $u->last_name );
		}
		$session = self::session();
		return $session ? (string) $session->get( self::SESSION_NAME ) : '';
	}

	/** Saves the current cart when it, or the email, has changed. */
	public static function snapshot() {
		$session = self::session();
		if ( ! $session || ! WC()->cart || is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		$email = self::known_email();
		if ( '' === $email ) {
			return;
		}

		$items = self::clean_items( WC()->cart->get_cart() );
		if ( ! $items ) {
			return;
		}

		$hash = md5( wp_json_encode( $items ) . '|' . $email );
		if ( (string) $session->get( self::SESSION_HASH ) === $hash ) {
			return; // Nothing new to save.
		}

		self::ensure_table();
		global $wpdb;

		$token = (string) $session->get( self::SESSION_TOKEN );
		$row   = self::is_token( $token ) ? self::find( $token ) : null;
		$total = (string) WC()->cart->get_cart_contents_total();
		$name  = substr( self::known_name(), 0, 100 );
		$now   = self::now_sql();

		if ( $row && in_array( $row['status'], array( 'recovered', 'optout' ), true ) ) {
			$row = null; // A finished cart: this is a new one.
		}

		if ( $row ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'email'    => $email,
					'name'     => $name,
					'user_id'  => get_current_user_id(),
					'items'    => wp_json_encode( $items ),
					'total'    => $total,
					'status'   => 'active',
					'updated'  => $now,
				),
				array( 'token' => $token )
			);
		} else {
			// A person who unsubscribed stays unsubscribed, whatever cart they build next.
			$optout = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE email = %s AND status = 'optout'", $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$token  = self::new_token();
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'token'    => $token,
					'user_id'  => get_current_user_id(),
					'email'    => $email,
					'name'     => $name,
					'items'    => wp_json_encode( $items ),
					'total'    => $total,
					'currency' => get_woocommerce_currency(),
					'status'   => $optout ? 'optout' : 'active',
					'created'  => $now,
					'updated'  => $now,
				)
			);
			$session->set( self::SESSION_TOKEN, $token );
		}

		$session->set( self::SESSION_HASH, $hash );
	}

	/** The cart was emptied: keep the row (the order, if any, marks it recovered) but with no items to remind about. */
	public static function cart_emptied() {
		$session = self::session();
		if ( ! $session ) {
			return;
		}
		$token = (string) $session->get( self::SESSION_TOKEN );
		if ( ! self::is_token( $token ) ) {
			return;
		}
		global $wpdb;
		$table = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET items = '[]', updated = %s WHERE token = %s AND status IN ('active','abandoned')", self::now_sql(), $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$session->set( self::SESSION_HASH, '' );
	}

	public static function order_placed( $order_id ) {
		$session = self::session();
		$token   = $session ? (string) $session->get( self::SESSION_TOKEN ) : '';
		if ( self::is_token( $token ) && self::find( $token ) ) {
			global $wpdb;
			$table = self::table();
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 'recovered', order_id = %d, updated = %s WHERE token = %s AND status IN ('active','abandoned')", (int) $order_id, self::now_sql(), $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		if ( $session ) {
			$session->set( self::SESSION_TOKEN, '' );
			$session->set( self::SESSION_HASH, '' );
		}
	}

	public static function order_placed_block( $order ) {
		self::order_placed( is_object( $order ) ? $order->get_id() : 0 );
	}

	/* ---------------------------------------------------------------
	 * The email field in the checkout
	 * ------------------------------------------------------------- */

	public static function enqueue_capture() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_user_logged_in() || 'yes' !== Imagint_Shop_Tools::get( 'ac_guests' ) || ! apply_filters( 'imagint_ac_capture_allowed', true ) ) {
			return;
		}
		wp_enqueue_script( 'imagint-cart-capture', Assets_Loader::url( 'assets/cart-recovery/capture.js' ), array(), Assets_Loader::version( 'assets/cart-recovery/capture.js' ), true );
		wp_add_inline_script(
			'imagint-cart-capture',
			'window.imagintCartCapture=' . wp_json_encode(
				array(
					'url'   => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( self::NONCE ),
				)
			) . ';',
			'before'
		);
	}

	public static function ajax_capture() {
		check_ajax_referer( self::NONCE, 'nonce' );

		$session = self::session();
		if ( ! $session || ! apply_filters( 'imagint_ac_capture_allowed', true ) || 'yes' !== Imagint_Shop_Tools::get( 'ac_guests' ) ) {
			wp_send_json_success();
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_send_json_error( null, 400 );
		}

		// A limit per address, so the route cannot be used to flood the table.
		$ip   = Imagint_Client_IP::get();
		$key  = 'imagint_ac_rl_' . md5( $ip );
		$used = (int) get_transient( $key );
		if ( $used >= self::CAPTURE_RATE ) {
			wp_send_json_error( null, 429 );
		}
		set_transient( $key, $used + 1, 10 * MINUTE_IN_SECONDS );

		$session->set( self::SESSION_EMAIL, $email );
		$name = isset( $_POST['name'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['name'] ) ), 0, 100 ) : '';
		if ( '' !== $name ) {
			$session->set( self::SESSION_NAME, $name );
		}

		if ( method_exists( $session, 'set_customer_session_cookie' ) ) {
			$session->set_customer_session_cookie( true );
		}
		self::snapshot();
		wp_send_json_success();
	}

	/* ---------------------------------------------------------------
	 * Reminders (cron)
	 * ------------------------------------------------------------- */

	public static function cron_schedule( $schedules ) {
		$schedules[ self::SCHEDULE ] = array(
			'interval' => 900,
			'display'  => __( 'Every 15 minutes', 'elementor-addon' ),
		);
		return $schedules;
	}

	public static function delays() {
		return array(
			2 => Imagint_Shop_Tools::number( 'ac_delay2', 1, 720 ),
			3 => Imagint_Shop_Tools::number( 'ac_delay3', 1, 720 ),
		);
	}

	/** One cron run: mark abandoned carts, send what is due, remove old rows. */
	public static function run() {
		if ( ! Imagint_Shop_Tools::is_on( 'recovery' ) ) {
			return;
		}
		self::ensure_table();

		global $wpdb;
		$table = self::table();
		$wait  = Imagint_Shop_Tools::number( 'ac_wait', 15, 1440 );
		$now   = time();

		// 1. Active carts left alone for the wait time become abandoned.
		$cut = gmdate( 'Y-m-d H:i:s', $now - $wait * MINUTE_IN_SECONDS );
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 'abandoned' WHERE status = 'active' AND updated < %s AND items <> '[]'", $cut ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// 2. Reminders.
		$max  = Imagint_Shop_Tools::number( 'ac_emails', 1, 3 );
		// Only carts that are due now: ones still waiting must not take up places in the batch.
		$delays = self::delays();
		$due2   = gmdate( 'Y-m-d H:i:s', $now - $delays[2] * HOUR_IN_SECONDS );
		$due3   = gmdate( 'Y-m-d H:i:s', $now - $delays[3] * HOUR_IN_SECONDS );
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'abandoned' AND emails_sent < %d AND email <> '' AND (emails_sent = 0 OR (emails_sent = 1 AND last_email <= %s) OR (emails_sent = 2 AND last_email <= %s)) ORDER BY updated ASC LIMIT %d", $max, $due2, $due3, self::BATCH ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		foreach ( (array) $rows as $row ) {
			$last = $row['last_email'] ? strtotime( $row['last_email'] . ' UTC' ) : 0;
			$step = self::due_step( (int) $row['emails_sent'], $max, $last, $now, $delays );
			if ( 0 === $step ) {
				continue;
			}
			self::send_reminder( $row, $step );
		}

		// 3. Old rows go.
		$keep = Imagint_Shop_Tools::number( 'ac_keep_days', 7, 730 );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE updated < %s", gmdate( 'Y-m-d H:i:s', $now - $keep * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/** Has this email ordered since the cart was last touched? Then it is recovered, and no reminder is sent. */
	private static function ordered_since( $row ) {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return 0;
		}
		$ids = wc_get_orders(
			array(
				'billing_email' => $row['email'],
				'date_created'  => '>' . strtotime( $row['updated'] . ' UTC' ),
				'status'        => array_map( function ( $s ) {
					return 'wc-' . $s;
				}, array_merge( wc_get_is_paid_statuses(), array( 'on-hold' ) ) ),
				'limit'         => 1,
				'return'        => 'ids',
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/** The cart as lines of text: "Product x 2". */
	public static function items_text( array $items ) {
		$lines = array();
		foreach ( $items as $item ) {
			$id      = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
			if ( ! $product ) {
				continue;
			}
			$lines[] = '- ' . wp_strip_all_tags( $product->get_name() ) . ' x ' . (int) $item['qty'];
		}
		return implode( "\n", $lines );
	}

	public static function recover_url( $token ) {
		return add_query_arg( 'imagint_recover', $token, home_url( '/' ) );
	}

	public static function unsubscribe_url( $token ) {
		return add_query_arg( 'imagint_unsub', $token, home_url( '/' ) );
	}

	private static function send_reminder( array $row, $step ) {
		global $wpdb;

		$order_id = self::ordered_since( $row );
		if ( $order_id ) {
			self::set_status( $row['token'], 'recovered', array( 'order_id' => $order_id ) );
			return;
		}

		$items = json_decode( (string) $row['items'], true );
		$text  = is_array( $items ) ? self::items_text( $items ) : '';
		if ( '' === $text ) {
			// Products that are gone: nothing to remind about. Close it, or it holds a place in every batch.
			$table = self::table();
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET emails_sent = 3 WHERE token = %s", $row['token'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			return;
		}

		$coupon = (string) $row['coupon'];
		if ( 'yes' === Imagint_Shop_Tools::get( 'ac_coupon' ) && '' === $coupon && $step >= Imagint_Shop_Tools::number( 'ac_coupon_from', 1, 3 ) ) {
			$coupon = self::make_coupon( $row['email'] );
		}

		$link = self::recover_url( $row['token'] );
		$vars = array(
			'name'             => self::first_name( $row['name'] ),
			'shop_name'        => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'cart_items'       => $text,
			'recover_link'     => $link,
			'unsubscribe_link' => self::unsubscribe_url( $row['token'] ),
			'coupon'           => $coupon,
			'coupon_percent'   => Imagint_Shop_Tools::number( 'ac_coupon_percent', 1, 90 ) . '%',
		);

		$subject = self::render( Imagint_Shop_Tools::get( 'ac_subject' . $step ), $vars );
		$body    = self::render( Imagint_Shop_Tools::get( 'ac_body' . $step ), $vars );
		if ( '' !== $coupon ) {
			$body .= "\n\n" . sprintf( /* translators: 1: coupon percent, 2: coupon code */ __( 'Here is %1$s off: use the code %2$s at the checkout.', 'elementor-addon' ), $vars['coupon_percent'], $coupon );
		}
		$body .= "\n\n" . sprintf( /* translators: %s: unsubscribe link */ __( 'Do not want these emails? Unsubscribe: %s', 'elementor-addon' ), $vars['unsubscribe_link'] );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$from    = (string) Imagint_Shop_Tools::get( 'ac_from_email' );
		if ( '' !== $from ) {
			$name      = (string) Imagint_Shop_Tools::get( 'ac_from_name' );
			$headers[] = 'From: ' . ( '' !== $name ? str_replace( array( "\r", "\n", '<', '>' ), '', $name ) . ' ' : '' ) . '<' . $from . '>';
		}

		$sent = wp_mail( $row['email'], wp_strip_all_tags( $subject ), '<div>' . self::to_html( $body ) . '</div>', $headers );

		// Count it even when the send failed, so one bad address cannot be retried every 15 minutes forever.
		$table = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET emails_sent = emails_sent + 1, last_email = %s, coupon = %s WHERE token = %s", self::now_sql(), $coupon, $row['token'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		unset( $sent );
	}

	/** A single-use coupon for one email address. Returns its code, or '' when it could not be made. */
	private static function make_coupon( $email ) {
		if ( ! class_exists( 'WC_Coupon' ) ) {
			return '';
		}
		$code   = 'AC-' . strtoupper( substr( bin2hex( random_bytes( 5 ) ), 0, 8 ) );
		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_discount_type( 'percent' );
		$coupon->set_amount( Imagint_Shop_Tools::number( 'ac_coupon_percent', 1, 90 ) );
		$coupon->set_usage_limit( 1 );
		$coupon->set_individual_use( true );
		$coupon->set_email_restrictions( array( $email ) );
		$coupon->set_date_expires( time() + Imagint_Shop_Tools::number( 'ac_coupon_days', 1, 90 ) * DAY_IN_SECONDS );
		$coupon->save();
		return $coupon->get_id() ? $code : '';
	}

	/* ---------------------------------------------------------------
	 * The links in the emails
	 * ------------------------------------------------------------- */

	public static function handle_links() {
		// phpcs:disable WordPress.Security.NonceVerification -- a link from an email: the secret token in it is the proof.
		if ( isset( $_GET['imagint_unsub'] ) ) {
			$token = sanitize_text_field( wp_unslash( $_GET['imagint_unsub'] ) );
			$row   = self::find( $token );
			if ( $row ) {
				self::set_status( $token, 'optout' );
			}
			wp_die( esc_html__( 'You will not get any more reminders about your cart.', 'elementor-addon' ), esc_html__( 'Unsubscribed', 'elementor-addon' ), array( 'response' => 200 ) );
		}

		if ( isset( $_GET['imagint_recover'] ) && function_exists( 'WC' ) && WC()->cart ) {
			$token = sanitize_text_field( wp_unslash( $_GET['imagint_recover'] ) );
			$row   = self::find( $token );
			if ( $row && in_array( $row['status'], array( 'active', 'abandoned' ), true ) ) {
				self::restore( $row );
			}
			wp_safe_redirect( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ) );
			exit;
		}
		// phpcs:enable
	}

	/** Whether this saved item is already a line of the cart. */
	public static function in_cart( array $lines, array $item ) {
		foreach ( $lines as $line ) {
			if ( (int) $line['product_id'] === (int) $item['product_id']
				&& (int) $line['variation_id'] === (int) $item['variation_id']
				&& (array) $line['variation'] == (array) $item['variation'] ) { // phpcs:ignore Universal.Operators.StrictComparisons -- key order does not matter.
				return true;
			}
		}
		return false;
	}

	/** Puts the saved items back in the visitor's cart (without removing what is there) and applies the coupon. */
	private static function restore( array $row ) {
		$items = json_decode( (string) $row['items'], true );
		if ( ! is_array( $items ) ) {
			return;
		}

		if ( WC()->session && method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
			WC()->session->set_customer_session_cookie( true );
		}

		foreach ( self::clean_items( array_map( function ( $i ) {
			return array(
				'product_id'   => isset( $i['product_id'] ) ? $i['product_id'] : 0,
				'variation_id' => isset( $i['variation_id'] ) ? $i['variation_id'] : 0,
				'quantity'     => isset( $i['qty'] ) ? $i['qty'] : 1,
				'variation'    => isset( $i['variation'] ) ? $i['variation'] : array(),
			);
		}, $items ) ) as $item ) {
			if ( self::in_cart( WC()->cart->get_cart(), $item ) ) {
				continue; // The link was opened before.
			}
			try {
				WC()->cart->add_to_cart( $item['product_id'], $item['qty'], $item['variation_id'], $item['variation'] );
			} catch ( Exception $e ) {
				continue; // A product that is gone or out of stock: restore the rest.
			}
		}

		if ( '' !== (string) $row['coupon'] && ! WC()->cart->has_discount( $row['coupon'] ) ) {
			WC()->cart->apply_coupon( $row['coupon'] );
		}

		if ( WC()->session ) {
			WC()->session->set( self::SESSION_TOKEN, $row['token'] );
			WC()->session->set( self::SESSION_EMAIL, $row['email'] );
		}
		self::set_status( $row['token'], 'active' );
	}

	/* ---------------------------------------------------------------
	 * Statistics and the admin list
	 * ------------------------------------------------------------- */

	/** Counts by status for the last $days days. */
	public static function stats( $days = 30 ) {
		self::ensure_table();
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS n, SUM(emails_sent) AS sent FROM {$table} WHERE created >= %s GROUP BY status", gmdate( 'Y-m-d H:i:s', time() - (int) $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$out = array( 'active' => 0, 'abandoned' => 0, 'recovered' => 0, 'optout' => 0, 'reminders' => 0 );
		foreach ( (array) $rows as $r ) {
			if ( isset( $out[ $r['status'] ] ) ) {
				$out[ $r['status'] ] = (int) $r['n'];
			}
			$out['reminders'] += (int) $r['sent'];
		}
		return $out;
	}

	/** The newest rows for the admin list. */
	public static function recent( $limit = 50 ) {
		self::ensure_table();
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY updated DESC LIMIT %d", max( 1, min( 200, (int) $limit ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return is_array( $rows ) ? $rows : array();
	}

	/** Money recovered: the order totals of recovered carts in the last $days days. */
	public static function recovered_total( $days = 30 ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return 0.0;
		}
		global $wpdb;
		$table = self::table();
		$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT order_id FROM {$table} WHERE status = 'recovered' AND order_id > 0 AND updated >= %s LIMIT 500", gmdate( 'Y-m-d H:i:s', time() - (int) $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sum   = 0.0;
		foreach ( (array) $ids as $id ) {
			$order = wc_get_order( (int) $id );
			if ( $order ) {
				$sum += (float) $order->get_total();
			}
		}
		return $sum;
	}

	private static function guard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ADMIN_NONCE );
	}

	private static function back( $notice ) {
		wp_safe_redirect( Imagint_Woo_Settings::page_url( array( 'tab' => 'abandoned-carts', 'ac_notice' => $notice ) ) );
		exit;
	}

	public static function handle_delete() {
		self::guard();
		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		if ( self::is_token( $token ) ) {
			global $wpdb;
			$wpdb->delete( self::table(), array( 'token' => $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		self::back( 'deleted' );
	}

	public static function handle_clear() {
		self::guard();
		self::ensure_table();
		global $wpdb;
		$wpdb->query( 'TRUNCATE TABLE ' . self::table() ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		self::back( 'cleared' );
	}

	/* ---------------------------------------------------------------
	 * Privacy
	 * ------------------------------------------------------------- */

	public static function privacy_policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'Imagint Elementor Addon: abandoned carts', 'elementor-addon' ),
			wp_kses_post( '<p>' . __( 'When abandoned cart recovery is on, the shop saves the contents of a cart together with the email address (and first name) of the shopper, from the moment the address is known: an account email for logged-in shoppers, or the address typed in the checkout for guests. It is used only to send up to three reminder emails about that cart, each with a link to stop them. The data is deleted automatically after the time set by the shop, and on request through the personal data tools.', 'elementor-addon' ) . '</p>' )
		);
	}

	public static function register_exporter( $exporters ) {
		$exporters['imagint-carts'] = array(
			'exporter_friendly_name' => __( 'Saved carts', 'elementor-addon' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['imagint-carts'] = array(
			'eraser_friendly_name' => __( 'Saved carts', 'elementor-addon' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	public static function export_personal_data( $email ) {
		self::ensure_table();
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", $email ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$data = array();
		foreach ( (array) $rows as $row ) {
			$data[] = array(
				'group_id'    => 'imagint-carts',
				'group_label' => __( 'Saved carts', 'elementor-addon' ),
				'item_id'     => 'imagint-cart-' . $row['id'],
				'data'        => array(
					array( 'name' => __( 'Email', 'elementor-addon' ), 'value' => $row['email'] ),
					array( 'name' => __( 'Status', 'elementor-addon' ), 'value' => $row['status'] ),
					array( 'name' => __( 'Items', 'elementor-addon' ), 'value' => $row['items'] ),
					array( 'name' => __( 'Last change', 'elementor-addon' ), 'value' => $row['updated'] ),
				),
			);
		}
		return array( 'data' => $data, 'done' => true );
	}

	public static function erase_personal_data( $email ) {
		self::ensure_table();
		global $wpdb;
		$removed = (int) $wpdb->delete( self::table(), array( 'email' => $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array(
			'items_removed'  => $removed > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
