<?php
/**
 * Back In Stock Notifications (WooCommerce)
 *
 * The "Notify me when it is back" email signup of the Product Stock widget, and
 * the emails that go out when the product is available again.
 *
 *  - A visitor leaves an email address for a product that is out of stock. For a
 *    variable product that is in stock overall, the form appears when the chosen
 *    variation is out of stock, and the signup is for that variation.
 *  - When WooCommerce changes the stock status of that product (or variation) to
 *    "In stock", every email waiting for it gets ONE message with a link to the
 *    product and a link to unsubscribe, and is then removed from the list.
 *  - Emails are sent in small batches from WP-Cron, never during the request
 *    that changed the stock, so a bulk edit or a big restock never slows down.
 *
 * Where the emails are kept: one row of post meta per signup on the product (or
 * variation) it is waiting for, value "timestamp|email" (key _imagint_bis). No
 * custom table. The rows are covered by WordPress' personal data export and
 * erase tools, and are deleted with the plugin when "Delete all data when the
 * plugin is deleted" is ticked (Settings > Data & privacy).
 *
 * The signup is a public WooCommerce AJAX request (?wc-ajax=imagint_bis_subscribe).
 * It carries no nonce on purpose: pages are served from page caches, where a
 * printed nonce would go stale. It is protected by a hidden honeypot field, a
 * per-visitor rate limit, a cap per product and strict checks on the product.
 *
 * Old signups can be removed automatically after a number of days (option
 * imagint_bis_keep_days, daily WP-Cron event imagint_bis_cleanup). The form fills in the
 * visitor's own email through a small uncached request (imagint_bis_me), never in the page.
 *
 * The email text (subject, heading, message, button, note, button colour) is edited
 * in Imagint Addons > Back In Stock > Email settings and kept in the option
 * imagint_bis_settings. The subscribers list and the CSV export live on the same
 * screen (see class-back-in-stock-admin.php).
 *
 * Filters:
 *   imagint_bis_max_per_product ( int )   signups one product (or variation) keeps (default 1000).
 *   imagint_bis_rate_limit      ( int )   signups one visitor can make per hour (default 10).
 *   imagint_bis_batch_size      ( int )   emails sent per cron run (default 20, 1 to 100).
 *   imagint_bis_email_subject   ( string, WC_Product, string $email )
 *   imagint_bis_email_message   ( string $html, WC_Product, string $email, string $unsubscribe_url )
 *   imagint_bis_email_headers   ( string[], WC_Product, string $email )
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Back_In_Stock {

	/** Post meta key: one row per signup, value "timestamp|email". */
	const META = '_imagint_bis';

	/** Cron hook that sends one batch for a product ID. */
	const CRON = 'imagint_bis_send';

	/** Option that holds the email settings (see email_settings()). */
	const OPTION = 'imagint_bis_settings';

	/** Option: days a signup is kept before it is removed (0 = keep until the email is sent). */
	const OPTION_KEEP_DAYS = 'imagint_bis_keep_days';

	/** Cron hook of the daily clean-up of old signups. */
	const CLEANUP_CRON = 'imagint_bis_cleanup';

	/** Transient prefix of the per-visitor rate limit. */
	const RATE_PREFIX = 'imagint_bis_rl_';

	public static function init() {
		// The sign-up form and its requests are the visitor side: they stop when Back In Stock is switched off on the
		// Imagint Addons > WooCommerce screen. Everything below keeps running so people already on a list are still emailed.
		if ( Imagint_Woo_Settings::is_enabled( 'back-in-stock' ) ) {
			add_action( 'wc_ajax_imagint_bis_subscribe', array( __CLASS__, 'ajax_subscribe' ) );
			add_action( 'wc_ajax_imagint_bis_me', array( __CLASS__, 'ajax_me' ) );

			// Safety net: the widget enqueues the script, this prints its settings once per page.
			add_action( 'wp_footer', array( __CLASS__, 'print_config' ), 4 );
		}

		// Old signups are removed once a day when a number of days is set.
		add_action( self::CLEANUP_CRON, array( __CLASS__, 'cleanup' ) );
		add_action( 'init', array( __CLASS__, 'sync_cleanup_schedule' ) );

		// A product (or variation) changed its stock status: wake up whoever is waiting.
		add_action( 'woocommerce_product_set_stock_status', array( __CLASS__, 'on_stock_status' ), 10, 3 );
		add_action( 'woocommerce_variation_set_stock_status', array( __CLASS__, 'on_stock_status' ), 10, 3 );

		add_action( self::CRON, array( __CLASS__, 'send_batch' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_unsubscribe' ) );

		// Personal data tools (Tools > Export / Erase Personal Data).
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );

		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
			add_filter( 'manage_edit-product_columns', array( __CLASS__, 'add_column' ) );
			add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'print_column' ), 10, 2 );
		}
	}

	/* ------------------------------------------------------------
	 * Settings for the script
	 * ---------------------------------------------------------- */

	/**
	 * URL of one of the plugin's public WooCommerce AJAX endpoints.
	 *
	 * @param string $action imagint_bis_subscribe (the signup) or imagint_bis_me (the visitor's own email, for the form).
	 */
	public static function endpoint( $action = 'imagint_bis_subscribe' ) {
		if ( class_exists( 'WC_AJAX' ) ) {
			return WC_AJAX::get_endpoint( $action );
		}
		return add_query_arg( 'wc-ajax', $action, home_url( '/' ) );
	}

	/** Hand the endpoint to back-in-stock.js, once per page. */
	public static function print_config() {
		static $done = false;
		if ( $done || ! wp_script_is( 'back-in-stock-script', 'registered' ) || ! wp_script_is( 'back-in-stock-script', 'enqueued' ) ) {
			return;
		}
		if ( wp_script_is( 'back-in-stock-script', 'done' ) ) {
			return;
		}
		$done = true;
		wp_add_inline_script( 'back-in-stock-script', 'window.imagintBis=' . wp_json_encode( array( 'url' => self::endpoint(), 'me' => self::endpoint( 'imagint_bis_me' ) ) ) . ';', 'before' );
	}

	/* ------------------------------------------------------------
	 * The form (printed by the Product Stock widget)
	 * ---------------------------------------------------------- */

	/**
	 * The signup form for a product, or '' when none should be shown.
	 *
	 * @param WC_Product $product Product of the widget.
	 * @param array      $args    heading, placeholder, button, layout (inline|stacked), consent (bool), consent_text,
	 *                            text_success, text_exists, text_invalid, text_instock, text_consent, text_error, preview (bool).
	 * @return string Escaped HTML.
	 */
	public static function form_html( $product, array $args = array() ) {
		if ( ! $product instanceof WC_Product || $product->is_type( 'variation' ) ) {
			return '';
		}

		// Switched off on the WooCommerce screen: no form (but the Elementor editor can still preview it).
		if ( ! Imagint_Woo_Settings::is_enabled( 'back-in-stock' ) && empty( $args['preview'] ) ) {
			return '';
		}

		$args = wp_parse_args(
			$args,
			array(
				'heading'      => __( 'Notify me when it is back', 'elementor-addon' ),
				'placeholder'  => __( 'Your email address', 'elementor-addon' ),
				'button'       => __( 'Notify me', 'elementor-addon' ),
				'layout'       => 'inline',
				'consent'      => false,
				'consent_text' => __( 'I agree to receive one email when this product is back in stock.', 'elementor-addon' ),
				'text_success' => __( 'Thanks! We will email you as soon as it is back in stock.', 'elementor-addon' ),
				'text_exists'  => __( 'You are already on the list for this product.', 'elementor-addon' ),
				'text_invalid' => __( 'Please enter a valid email address.', 'elementor-addon' ),
				'text_instock' => __( 'Good news, this product is already in stock.', 'elementor-addon' ),
				'text_consent' => __( 'Please tick the box to continue.', 'elementor-addon' ),
				'text_error'   => __( 'Something went wrong. Please try again in a moment.', 'elementor-addon' ),
				'preview'      => false,
			)
		);

		$variable = $product->is_type( 'variable' );
		$out      = ! $product->is_in_stock();

		// In stock: a simple product never needs the form. A variable product needs it for out of stock variations.
		if ( ! $args['preview'] && ! $out && ! $variable ) {
			return '';
		}

		// Out of stock overall: the form is for the product. In stock overall but variable: hidden until a variation is out of stock.
		$hidden      = ! $args['preview'] && ! $out;
		$for_variant = $variable && ! $out;
		$layout      = 'stacked' === $args['layout'] ? 'stacked' : 'inline';
		$uid         = 'imagint-bis-' . $product->get_id() . '-' . wp_unique_id();

		$attrs = array(
			'data-imagint-bis'    => '',
			'data-product'        => (string) $product->get_id(),
			'data-variable'       => $for_variant ? '1' : '0',
			'data-text-success'   => $args['text_success'],
			'data-text-exists'    => $args['text_exists'],
			'data-text-invalid'   => $args['text_invalid'],
			'data-text-instock'   => $args['text_instock'],
			'data-text-consent'   => $args['text_consent'],
			'data-text-error'     => $args['text_error'],
		);
		$attr_html = '';
		foreach ( $attrs as $k => $v ) {
			$attr_html .= ' ' . $k . ( '' === $v ? '' : '="' . esc_attr( $v ) . '"' );
		}

		$o  = '<div class="imagint-bis imagint-bis--' . esc_attr( $layout ) . '"' . $attr_html . ( $hidden ? ' hidden' : '' ) . '>';
		if ( '' !== trim( (string) $args['heading'] ) ) {
			$o .= '<p class="imagint-bis__heading">' . esc_html( $args['heading'] ) . '</p>';
		}
		$o .= '<form class="imagint-bis__form" method="post" novalidate>';
		$o .= '<input type="hidden" name="product_id" value="' . esc_attr( (string) $product->get_id() ) . '">';
		$o .= '<input type="hidden" name="variation_id" value="0">';
		// Honeypot: invisible to people, filled in by simple bots.
		$o .= '<input type="text" name="imagint_hp" value="" class="imagint-bis__hp" tabindex="-1" autocomplete="off" aria-hidden="true">';
		$o .= '<div class="imagint-bis__row">';
		$o .= '<label class="imagint-bis__label" for="' . esc_attr( $uid ) . '">' . esc_html( $args['placeholder'] ) . '</label>';
		$o .= '<input type="email" name="email" id="' . esc_attr( $uid ) . '" class="imagint-bis__input" required autocomplete="email" placeholder="' . esc_attr( $args['placeholder'] ) . '">';
		$o .= '<button type="submit" class="imagint-bis__btn">' . esc_html( $args['button'] ) . '</button>';
		$o .= '</div>';
		if ( $args['consent'] ) {
			$o .= '<label class="imagint-bis__consent"><input type="checkbox" name="consent" value="1" required> <span>' . esc_html( $args['consent_text'] ) . '</span></label>';
		}
		$o .= '</form>';
		$o .= '<div class="imagint-bis__msg" role="status" aria-live="polite"></div>';
		$o .= '</div>';

		return $o;
	}

	/* ------------------------------------------------------------
	 * Endpoint: sign up
	 * ---------------------------------------------------------- */

	/** The visitor's IP address, for the rate limit only (never stored). */
	private static function visitor_ip() {
		return Imagint_Client_IP::get();
	}

	/** Answer the request. */
	private static function reply( $ok, $code ) {
		nocache_headers();
		if ( $ok ) {
			wp_send_json_success( array( 'code' => $code ) );
		}
		wp_send_json_error( array( 'code' => $code ) );
	}

	/**
	 * The email address of the person looking at the page, so the form can fill it in.
	 *
	 * It is a separate request (never printed in the page) because pages are served from page
	 * caches, where a printed address would be shown to the next visitor. It answers only with
	 * what the visitor's own cookies identify: the logged-in account, or the billing email of
	 * their WooCommerce session. A stranger gets an empty answer.
	 */
	public static function ajax_me() {
		nocache_headers();
		$email = '';
		$user  = wp_get_current_user();
		if ( $user instanceof WP_User && $user->exists() ) {
			$email = (string) $user->user_email;
		} elseif ( function_exists( 'WC' ) && WC() && isset( WC()->customer ) && WC()->customer instanceof WC_Customer ) {
			$email = (string) WC()->customer->get_billing_email();
		}
		$email = sanitize_email( $email );
		wp_send_json_success( array( 'email' => '' !== $email && is_email( $email ) ? strtolower( $email ) : '' ) );
	}

	public static function ajax_subscribe() {
		if ( ! function_exists( 'wc_get_product' ) ) {
			self::reply( false, 'error' );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public request on cached pages, see the file header.
		// Honeypot: pretend it worked so a bot learns nothing.
		if ( ! empty( $_POST['imagint_hp'] ) ) {
			self::reply( true, 'subscribed' );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( '' === $email || ! is_email( $email ) || strlen( $email ) > 190 ) {
			self::reply( false, 'invalid_email' );
		}
		$email = strtolower( $email );

		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$parent = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $parent instanceof WC_Product || $parent->is_type( 'variation' ) || 'publish' !== get_post_status( $product_id ) ) {
			self::reply( false, 'error' );
		}

		$target = $parent;
		if ( $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation instanceof WC_Product || ! $variation->is_type( 'variation' ) || (int) $variation->get_parent_id() !== $product_id ) {
				self::reply( false, 'error' );
			}
			$target = $variation;
		}

		// Only for what is really out of stock (backorders can be bought, so they are not "waiting").
		if ( 'outofstock' !== $target->get_stock_status() ) {
			self::reply( false, 'in_stock' );
		}

		// Rate limit per visitor (counted only for signups that pass the checks above).
		$limit = max( 1, (int) apply_filters( 'imagint_bis_rate_limit', 10 ) );
		$key   = self::RATE_PREFIX . md5( self::visitor_ip() );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			self::reply( false, 'rate' );
		}

		$target_id = $target->get_id();
		$rows      = get_post_meta( $target_id, self::META );

		foreach ( $rows as $row ) {
			if ( self::row_email( $row ) === $email ) {
				self::reply( true, 'exists' );
			}
		}

		$max = max( 1, (int) apply_filters( 'imagint_bis_max_per_product', 1000 ) );
		if ( count( $rows ) >= $max ) {
			self::reply( false, 'error' );
		}

		add_post_meta( $target_id, self::META, time() . '|' . $email );
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		self::reply( true, 'subscribed' );
	}

	/* ------------------------------------------------------------
	 * Rows
	 * ---------------------------------------------------------- */

	/** The email of a stored row. */
	private static function row_email( $row ) {
		$parts = explode( '|', (string) $row, 2 );
		return isset( $parts[1] ) ? strtolower( $parts[1] ) : '';
	}

	/** The time of a stored row (Unix time, 0 if unknown). */
	private static function row_time( $row ) {
		$parts = explode( '|', (string) $row, 2 );
		return isset( $parts[0] ) ? (int) $parts[0] : 0;
	}

	/**
	 * Every stored signup of one email address, on any product.
	 *
	 * @param string $email Email address.
	 * @return object[] meta_id, post_id, meta_value.
	 */
	private static function rows_for_email( $email ) {
		global $wpdb;
		$email = strtolower( (string) $email );
		if ( '' === $email ) {
			return array();
		}
		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
				self::META,
				'%|' . $wpdb->esc_like( $email )
			)
		);
	}

	/* ------------------------------------------------------------
	 * Stock changed: send the emails
	 * ---------------------------------------------------------- */

	/**
	 * WooCommerce says a stock status changed.
	 *
	 * @param int        $product_id Product or variation ID.
	 * @param string     $status     New stock status.
	 * @param WC_Product $product    The product (not always given).
	 */
	public static function on_stock_status( $product_id, $status, $product = null ) {
		if ( 'instock' !== $status ) {
			return;
		}
		$product_id = absint( $product_id );
		if ( ! $product_id || ! metadata_exists( 'post', $product_id, self::META ) ) {
			return;
		}
		if ( ! wp_next_scheduled( self::CRON, array( $product_id ) ) ) {
			wp_schedule_single_event( time() + 15, self::CRON, array( $product_id ) );
		}
	}

	/**
	 * Send the next batch for a product, and schedule the following one when more are waiting.
	 *
	 * @param int $product_id Product or variation ID.
	 */
	public static function send_batch( $product_id ) {
		$product_id = absint( $product_id );
		$product    = $product_id && function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		// It went out of stock again, or is not for sale: keep everyone waiting for the next restock.
		$page_id = $product->is_type( 'variation' ) ? (int) $product->get_parent_id() : $product_id;
		if ( 'instock' !== $product->get_stock_status() || 'publish' !== get_post_status( $page_id ) ) {
			return;
		}

		$rows = get_post_meta( $product_id, self::META );
		if ( empty( $rows ) ) {
			return;
		}

		$size = max( 1, min( 100, (int) apply_filters( 'imagint_bis_batch_size', 20 ) ) );
		$sent   = 0;
		$failed = array();

		foreach ( array_slice( $rows, 0, $size ) as $row ) {
			$email = self::row_email( $row );
			if ( '' === $email || ! is_email( $email ) ) {
				delete_post_meta( $product_id, self::META, $row ); // A broken row can never be sent: drop it.
				continue;
			}
			if ( self::send_email( $product, $email ) ) {
				delete_post_meta( $product_id, self::META, $row );
				delete_post_meta( $product_id, self::META . '_fail_' . md5( $row ) );
				++$sent;
			} else {
				$failed[] = $row;
				if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
					error_log( 'Elementor Addon: back in stock email could not be sent for product ' . $product_id ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}
			}
		}

		// Failed addresses go to the back of the line. A try only counts against an address when other mail
		// in the batch went out, so a mail server that is down does not remove anyone.
		foreach ( $failed as $row ) {
			$key   = self::META . '_fail_' . md5( $row );
			$tries = (int) get_post_meta( $product_id, $key, true ) + ( $sent > 0 ? 1 : 0 );
			delete_post_meta( $product_id, self::META, $row );
			if ( $tries >= 5 ) {
				delete_post_meta( $product_id, $key );
				continue;
			}
			add_post_meta( $product_id, self::META, $row );
			if ( $tries ) {
				update_post_meta( $product_id, $key, $tries );
			}
		}

		// More are waiting and this batch made progress: continue in a minute.
		// Runs in a row that sent nothing. After a day of hourly tries, wait for the next restock.
		$dry_key = self::META . '_dry_' . $product_id;
		$dry     = $sent > 0 ? 0 : (int) get_transient( $dry_key ) + 1;
		set_transient( $dry_key, $dry, 2 * DAY_IN_SECONDS );

		if ( count( $rows ) > $size && $dry <= 24 && ! wp_next_scheduled( self::CRON, array( $product_id ) ) ) {
			// Nothing went out: wait longer before trying the next ones.
			wp_schedule_single_event( time() + ( $sent > 0 ? MINUTE_IN_SECONDS : HOUR_IN_SECONDS ), self::CRON, array( $product_id ) );
		}
	}

	/* ------------------------------------------------------------
	 * Clean-up of old signups
	 * ---------------------------------------------------------- */

	/** Days a signup is kept. 0 means until the email is sent. */
	public static function keep_days() {
		return max( 0, min( 3650, (int) get_option( self::OPTION_KEEP_DAYS, 0 ) ) );
	}

	/**
	 * Save the number of days and start or stop the daily clean-up.
	 *
	 * @param int $days 0 to keep every signup, or 1 to 3650.
	 */
	public static function set_keep_days( $days ) {
		update_option( self::OPTION_KEEP_DAYS, max( 0, min( 3650, (int) $days ) ), false );
		self::sync_cleanup_schedule();
	}

	/** Make the daily event exist exactly when a number of days is set. */
	public static function sync_cleanup_schedule() {
		$next = wp_next_scheduled( self::CLEANUP_CRON );
		if ( self::keep_days() > 0 ) {
			if ( ! $next ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CLEANUP_CRON );
			}
		} elseif ( $next ) {
			wp_clear_scheduled_hook( self::CLEANUP_CRON );
		}
	}

	/**
	 * Remove the signups older than the chosen number of days.
	 *
	 * Works in small steps (at most 5000 per run) so a big list never slows the site; the daily
	 * event simply continues the next day.
	 *
	 * @return int How many signups were removed.
	 */
	public static function cleanup() {
		global $wpdb;
		$days = self::keep_days();
		if ( $days < 1 ) {
			return 0;
		}

		$limit   = time() - $days * DAY_IN_SECONDS;
		$removed = 0;
		for ( $i = 0; $i < 10; $i++ ) {
			$ids = (array) $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND CAST( SUBSTRING_INDEX( meta_value, '|', 1 ) AS UNSIGNED ) BETWEEN 1 AND %d LIMIT 500",
					self::META,
					$limit
				)
			);
			if ( empty( $ids ) ) {
				break;
			}
			foreach ( $ids as $meta_id ) {
				if ( delete_metadata_by_mid( 'post', (int) $meta_id ) ) {
					++$removed;
				}
			}
		}
		return $removed;
	}

	/** Link that removes one email from one product's list. */
	public static function unsubscribe_url( $product_id, $email ) {
		return add_query_arg(
			array(
				'imagint_bis_unsub' => '1',
				'p'                 => (int) $product_id,
				'e'                 => rtrim( strtr( base64_encode( $email ), '+/', '-_' ), '=' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
				't'                 => self::token( $product_id, $email ),
			),
			home_url( '/' )
		);
	}

	private static function token( $product_id, $email ) {
		return hash_hmac( 'sha256', (int) $product_id . '|' . strtolower( $email ), wp_salt( 'auth' ) );
	}

	/* ------------------------------------------------------------
	 * The email
	 * ---------------------------------------------------------- */

	/**
	 * The texts the email uses when nothing was saved (or a field was left empty).
	 *
	 * Placeholders: {product} (the product name; a bold link in the message), {site} (the site name),
	 * {link} (the product address, for a link you write yourself).
	 *
	 * @return array
	 */
	public static function email_defaults() {
		return array(
			'subject'      => __( '{product} is back in stock', 'elementor-addon' ),
			'heading'      => __( 'Good news!', 'elementor-addon' ),
			'message'      => __( '{product} is back in stock.', 'elementor-addon' ),
			'button'       => __( 'View the product', 'elementor-addon' ),
			'note'         => __( 'Popular items can sell out quickly.', 'elementor-addon' ),
			'button_color' => '#111111',
		);
	}

	/**
	 * The saved email settings, with the defaults filled in.
	 *
	 * @return array subject, heading, message, button, note, button_color.
	 */
	public static function email_settings() {
		$defaults = self::email_defaults();
		$saved    = get_option( self::OPTION, array() );
		$saved    = is_array( $saved ) ? $saved : array();
		$out      = array();
		foreach ( $defaults as $key => $default ) {
			$value       = isset( $saved[ $key ] ) && is_string( $saved[ $key ] ) ? trim( $saved[ $key ] ) : '';
			$out[ $key ] = '' === $value ? $default : $value;
		}
		if ( ! sanitize_hex_color( $out['button_color'] ) ) {
			$out['button_color'] = $defaults['button_color'];
		}
		return $out;
	}

	/**
	 * Build the subject, the HTML message and the headers for one person.
	 *
	 * @param WC_Product $product Product (or variation) that is back.
	 * @param string     $email   Address.
	 * @return array subject (plain text), body (HTML), headers.
	 */
	public static function render_email( $product, $email ) {
		$cfg = self::email_settings();

		// Plain text (titles can hold entities such as &amp;): it is escaped once, where it is printed.
		$name        = html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' );
		$site        = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$link        = $product->get_permalink();
		$unsubscribe = self::unsubscribe_url( $product->get_id(), $email );

		$subject = str_replace( array( '{product}', '{site}' ), array( $name, $site ), $cfg['subject'] );
		$subject = apply_filters( 'imagint_bis_email_subject', $subject, $product, $email );

		$product_link = '<a href="' . esc_url( $link ) . '"><strong>' . esc_html( $name ) . '</strong></a>';
		$message      = wp_kses_post( $cfg['message'] );
		$message      = str_replace(
			array( '{product}', '{site}', '{link}' ),
			array( $product_link, esc_html( $site ), esc_url( $link ) ),
			$message
		);

		$body  = '<p>' . esc_html( $cfg['heading'] ) . '</p>';
		$body .= wpautop( $message );
		$body .= '<p><a href="' . esc_url( $link ) . '" style="display:inline-block;padding:10px 18px;background:' . esc_attr( $cfg['button_color'] ) . ';color:#fff;text-decoration:none;border-radius:4px;">' . esc_html( $cfg['button'] ) . '</a></p>';
		$body .= '<p style="color:#666;font-size:12px;">' . esc_html( $cfg['note'] ) . '<br>';
		/* translators: %s: site name */
		$body .= esc_html( sprintf( __( 'You received this one-time email because you asked to be told when this product is back in stock at %s.', 'elementor-addon' ), $site ) ) . ' ';
		$body .= '<a href="' . esc_url( $unsubscribe ) . '">' . esc_html__( 'Unsubscribe', 'elementor-addon' ) . '</a></p>';

		$body = (string) apply_filters( 'imagint_bis_email_message', $body, $product, $email, $unsubscribe );

		$headers = (array) apply_filters(
			'imagint_bis_email_headers',
			array(
				'Content-Type: text/html; charset=UTF-8',
				'List-Unsubscribe: <' . esc_url_raw( $unsubscribe ) . '>',
			),
			$product,
			$email
		);

		return array(
			'subject' => wp_strip_all_tags( (string) $subject ),
			'body'    => $body,
			'headers' => $headers,
		);
	}

	/**
	 * Email one person.
	 *
	 * @param WC_Product $product Product (or variation) that is back.
	 * @param string     $email   Address.
	 * @return bool
	 */
	private static function send_email( $product, $email ) {
		$mail = self::render_email( $product, $email );
		return (bool) wp_mail( $email, $mail['subject'], $mail['body'], $mail['headers'] );
	}

	/* ------------------------------------------------------------
	 * Unsubscribe link
	 * ---------------------------------------------------------- */

	public static function maybe_unsubscribe() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- signed link, checked with a token below.
		if ( empty( $_GET['imagint_bis_unsub'] ) || empty( $_GET['p'] ) || empty( $_GET['e'] ) || empty( $_GET['t'] ) ) {
			return;
		}
		$product_id = absint( $_GET['p'] );
		$token      = sanitize_text_field( wp_unslash( $_GET['t'] ) );
		$raw        = sanitize_text_field( wp_unslash( $_GET['e'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$email = base64_decode( strtr( $raw, '-_', '+/' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		$email = is_string( $email ) ? strtolower( sanitize_email( $email ) ) : '';

		$title = __( 'Unsubscribe', 'elementor-addon' );
		if ( '' === $email || ! $product_id || ! hash_equals( self::token( $product_id, $email ), $token ) ) {
			wp_die( esc_html__( 'This unsubscribe link is not valid.', 'elementor-addon' ), esc_html( $title ), array( 'response' => 400 ) );
		}

		foreach ( get_post_meta( $product_id, self::META ) as $row ) {
			if ( self::row_email( $row ) === $email ) {
				delete_post_meta( $product_id, self::META, $row );
			}
		}

		wp_die(
			esc_html__( 'You will not receive an email about this product again.', 'elementor-addon' ),
			esc_html( $title ),
			array(
				'response'  => 200,
				'link_url'  => home_url( '/' ),
				'link_text' => __( 'Back to the shop', 'elementor-addon' ),
			)
		);
	}

	/* ------------------------------------------------------------
	 * Admin: product list column and a box on the product screen
	 * ---------------------------------------------------------- */

	/** Number of people waiting for a product, counting its variations. */
	private static function waiting_count( $product_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND ( p.ID = %d OR p.post_parent = %d )",
				self::META,
				$product_id,
				$product_id
			)
		);
	}

	public static function add_column( $columns ) {
		$columns['imagint_bis'] = esc_html__( 'Waiting', 'elementor-addon' );
		return $columns;
	}

	public static function print_column( $column, $post_id ) {
		if ( 'imagint_bis' !== $column ) {
			return;
		}
		$n = self::waiting_count( (int) $post_id );
		echo $n > 0 ? esc_html( number_format_i18n( $n ) ) : '&ndash;';
	}

	public static function add_meta_box() {
		add_meta_box(
			'imagint-bis',
			__( 'Back in stock: waiting list', 'elementor-addon' ),
			array( __CLASS__, 'render_meta_box' ),
			'product',
			'side',
			'low'
		);
	}

	public static function render_meta_box( $post ) {
		$ids = array( (int) $post->ID );
		foreach ( (array) get_children( array( 'post_parent' => $post->ID, 'post_type' => 'product_variation', 'fields' => 'ids', 'numberposts' => 200 ) ) as $child ) {
			$ids[] = (int) $child;
		}

		$lines = array();
		foreach ( $ids as $id ) {
			foreach ( get_post_meta( $id, self::META ) as $row ) {
				$lines[] = array( 'id' => $id, 'email' => self::row_email( $row ), 'time' => self::row_time( $row ) );
			}
		}

		if ( empty( $lines ) ) {
			echo '<p>' . esc_html__( 'Nobody is waiting for this product.', 'elementor-addon' ) . '</p>';
			return;
		}

		/* translators: %s: number of people */
		echo '<p><strong>' . esc_html( sprintf( _n( '%s person is waiting', '%s people are waiting', count( $lines ), 'elementor-addon' ), number_format_i18n( count( $lines ) ) ) ) . '</strong></p>';
		echo '<p class="description">' . esc_html__( 'Each one gets one email when this product is back in stock.', 'elementor-addon' ) . '</p>';
		echo '<ul style="max-height:180px;overflow:auto;margin:0;">';
		foreach ( array_slice( $lines, 0, 200 ) as $line ) {
			$label = $line['id'] === (int) $post->ID ? '' : ' <span class="description">(#' . esc_html( (string) $line['id'] ) . ')</span>';
			echo '<li>' . esc_html( $line['email'] ) . $label . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		echo '</ul>';
	}

	/* ------------------------------------------------------------
	 * Privacy: WordPress export / erase personal data
	 * ---------------------------------------------------------- */

	public static function register_exporter( $exporters ) {
		$exporters['imagint-back-in-stock'] = array(
			'exporter_friendly_name' => __( 'Back in stock signups', 'elementor-addon' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['imagint-back-in-stock'] = array(
			'eraser_friendly_name' => __( 'Back in stock signups', 'elementor-addon' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	public static function export_personal_data( $email ) {
		$items = array();
		foreach ( self::rows_for_email( $email ) as $row ) {
			$items[] = array(
				'group_id'    => 'imagint-back-in-stock',
				'group_label' => __( 'Back in stock signups', 'elementor-addon' ),
				'item_id'     => 'imagint-bis-' . $row->meta_id,
				'data'        => array(
					array(
						'name'  => __( 'Product', 'elementor-addon' ),
						'value' => wp_strip_all_tags( get_the_title( (int) $row->post_id ) ),
					),
					array(
						'name'  => __( 'Signed up', 'elementor-addon' ),
						'value' => self::row_time( $row->meta_value ) ? wp_date( 'Y-m-d H:i', self::row_time( $row->meta_value ) ) : '',
					),
				),
			);
		}
		return array( 'data' => $items, 'done' => true );
	}

	public static function erase_personal_data( $email ) {
		$removed = false;
		foreach ( self::rows_for_email( $email ) as $row ) {
			if ( delete_metadata_by_mid( 'post', (int) $row->meta_id ) ) {
				$removed = true;
			}
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
