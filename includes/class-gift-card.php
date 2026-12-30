<?php
/**
 * Gift cards (WooCommerce): a sellable card with a stored balance
 *
 * SELLING. Tick "Gift card" on a product (Product data > General). On its page the buyer fills in who
 * the card is for (name, email), who it is from and an optional message, and (when the product lets
 * them choose) the amount. The card is issued when the order reaches Completed (or Processing, see the
 * setting): a code is made, the recipient is emailed, and an order note records it. A cancelled,
 * failed or refunded order disables a card that was not used.
 *
 * SPENDING. The recipient types the code in the normal coupon box of the cart. The code works like a
 * coupon worth the card's balance; what is not spent stays on the card. The balance is reduced when the
 * order is placed and given back if that order is cancelled, fails or is refunded. Gift cards themselves
 * cannot be paid for with a gift card or any other coupon (no discount on gift card products).
 * A gift card discounts the products; it does not pay for shipping or tax.
 *
 * Every change of a balance is one row in the log table, and a given order can use a card once and give
 * it back once (a unique key), so a repeated hook or a page reload can never spend a card twice.
 *
 * Tables:  {prefix}imagint_gift_cards (the cards), {prefix}imagint_gift_card_log (every change).
 * Product meta:  _imagint_gift_card yes, _imagint_gc_custom yes (the buyer types the amount),
 *                _imagint_gc_min, _imagint_gc_max.
 * Order item meta (hidden):  _imagint_gc_data (what the buyer typed), _imagint_gc_card (the card made).
 *
 * Shortcode [imagint_gift_card_balance]: a box where anyone with a code can check its balance.
 *
 * Settings: gc_* in Imagint_Shop_Tools.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Gift_Card {

	const DB_OPTION  = 'imagint_gc_db';
	const DB_VERSION = '1';

	const META_FLAG   = '_imagint_gift_card';
	const META_CUSTOM = '_imagint_gc_custom';
	const META_MIN    = '_imagint_gc_min';
	const META_MAX    = '_imagint_gc_max';

	const ITEM_DATA = '_imagint_gc_data';
	const ITEM_CARD = '_imagint_gc_card';

	/** Id given to the made-up coupon a card becomes (WooCommerce needs one). */
	const VIRTUAL_COUPON_ID = 9999999999;

	const ADMIN_NONCE = 'imagint_gc_admin';
	const AJAX_NONCE  = 'imagint_gc_balance';

	/** Letters and digits for codes, without the ones that look alike (0 O 1 I L). */
	const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_post_imagint_gc_create', array( __CLASS__, 'handle_create' ) );
			add_action( 'admin_post_imagint_gc_toggle', array( __CLASS__, 'handle_toggle' ) );
			add_action( 'admin_post_imagint_gc_adjust', array( __CLASS__, 'handle_adjust' ) );
			add_action( 'admin_post_imagint_gc_resend', array( __CLASS__, 'handle_resend' ) );
		}

		if ( ! Imagint_Shop_Tools::is_on( 'giftcard' ) ) {
			return;
		}

		// Product screen.
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'print_product_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_fields' ) );

		// Selling.
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'print_buyer_fields' ) );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 20, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'add_cart_item_data' ), 20, 2 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'cart_item_data' ), 20, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'set_prices' ), 20 );
		add_filter( 'woocommerce_is_sold_individually', array( __CLASS__, 'sold_individually' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_item_meta' ), 20, 3 );

		// Issuing.
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_completed' ), 20 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'on_processing' ), 20 );
		foreach ( array( 'cancelled', 'failed', 'refunded' ) as $status ) {
			add_action( 'woocommerce_order_status_' . $status, array( __CLASS__, 'on_order_cancelled' ), 20 );
		}

		// Spending.
		// The status hooks catch a payment retried from the "Pay" link, which skips the checkout hooks.
		foreach ( array( 'processing', 'on-hold', 'completed' ) as $status ) {
			add_action( 'woocommerce_order_status_' . $status, array( __CLASS__, 'on_order_placed' ), 10 );
		}
		add_filter( 'woocommerce_get_shop_coupon_data', array( __CLASS__, 'coupon_data' ), 20, 2 );
		add_filter( 'woocommerce_coupon_is_valid_for_product', array( __CLASS__, 'no_discount_on_gift_cards' ), 20, 3 );
		// Before payment: the money is taken here, and the checkout stops if a card can no longer cover it.
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'reserve_for_checkout' ), 20, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'on_order_placed_block' ), 20, 1 );
		add_action( 'woocommerce_before_pay_action', array( __CLASS__, 'reserve_for_pay_page' ), 20, 1 );

		// Balance check.
		add_shortcode( 'imagint_gift_card_balance', array( __CLASS__, 'balance_shortcode' ) );
		add_action( 'wp_ajax_nopriv_imagint_gc_balance', array( __CLASS__, 'ajax_balance' ) );
		add_action( 'wp_ajax_imagint_gc_balance', array( __CLASS__, 'ajax_balance' ) );

		add_action( 'wp_enqueue_scripts', array( 'Imagint_Shop_Assets', 'enqueue' ) );
	}

	/* ---------------------------------------------------------------
	 * The rules (no WordPress needed beyond the sanitize helpers)
	 * ------------------------------------------------------------- */

	/** A code as it is typed: upper case, no spaces. */
	public static function normalize_code( $raw ) {
		return strtoupper( preg_replace( '/\s+/', '', trim( (string) $raw ) ) );
	}

	/**
	 * A new code: PREFIX-XXXX-XXXX-XXXX (twelve random characters from an alphabet without look-alikes).
	 *
	 * @param string        $prefix Letters and digits ('' for none).
	 * @param callable|null $rand   int function( int $max ): a random number from 0 to $max (for tests).
	 */
	public static function generate_code( $prefix, $rand = null ) {
		$rand  = $rand ? $rand : 'random_int';
		$chars = self::ALPHABET;
		$max   = strlen( $chars ) - 1;
		$parts = array();
		for ( $g = 0; $g < 3; $g++ ) {
			$part = '';
			for ( $i = 0; $i < 4; $i++ ) {
				$part .= $chars[ $rand( 0, $max ) ];
			}
			$parts[] = $part;
		}
		$prefix = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $prefix ) );
		return ( '' !== $prefix ? $prefix . '-' : '' ) . implode( '-', $parts );
	}

	/**
	 * Cleans what the buyer typed on the product page.
	 *
	 * @param array $raw  Posted fields: amount, to_name, to_email, from_name, message.
	 * @param array $cfg  min, max, custom (bool), allow_message (bool), price (the product's own price).
	 * @return array { data: array|null, errors: array field => message }
	 */
	public static function clean_buyer( array $raw, array $cfg ) {
		$errors = array();
		$str    = function ( $key, $max ) use ( $raw ) {
			$v = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? trim( sanitize_text_field( (string) $raw[ $key ] ) ) : '';
			return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
		};

		$to_email = isset( $raw['to_email'] ) && is_scalar( $raw['to_email'] ) ? sanitize_email( (string) $raw['to_email'] ) : '';
		if ( ! is_email( $to_email ) ) {
			$errors['to_email'] = __( 'Please enter the email address the gift card should be sent to.', 'elementor-addon' );
		}

		$amount = (float) $cfg['price'];
		if ( ! empty( $cfg['custom'] ) ) {
			$typed = isset( $raw['amount'] ) && is_scalar( $raw['amount'] ) ? str_replace( ',', '.', trim( (string) $raw['amount'] ) ) : '';
			if ( '' === $typed || ! is_numeric( $typed ) ) {
				$errors['amount'] = __( 'Please enter an amount.', 'elementor-addon' );
			} else {
				$amount = round( (float) $typed, 2 );
				$min    = (float) $cfg['min'];
				$max    = (float) $cfg['max'];
				if ( $amount <= 0 || ( $min > 0 && $amount < $min ) ) {
					/* translators: %s: smallest amount */
					$errors['amount'] = sprintf( __( 'The smallest amount is %s.', 'elementor-addon' ), $min > 0 ? $min : 1 );
				} elseif ( $max > 0 && $amount > $max ) {
					/* translators: %s: largest amount */
					$errors['amount'] = sprintf( __( 'The largest amount is %s.', 'elementor-addon' ), $max );
				}
			}
		}

		$message = '';
		if ( ! empty( $cfg['allow_message'] ) ) {
			$message = isset( $raw['message'] ) && is_scalar( $raw['message'] ) ? trim( sanitize_textarea_field( (string) $raw['message'] ) ) : '';
			$message = function_exists( 'mb_substr' ) ? mb_substr( $message, 0, 500 ) : substr( $message, 0, 500 );
		}

		return array(
			'data'   => $errors ? null : array(
				'amount'    => $amount,
				'to_name'   => $str( 'to_name', 100 ),
				'to_email'  => $to_email,
				'from_name' => $str( 'from_name', 100 ),
				'message'   => $message,
			),
			'errors' => $errors,
		);
	}

	/** How much of a card an order uses: what the coupon discounted, never more than the balance. */
	public static function amount_to_use( $balance, $discount ) {
		return round( max( 0.0, min( (float) $balance, (float) $discount ) ), 2 );
	}

	/** Is a card usable now? */
	public static function is_usable( array $card, $now ) {
		if ( 'active' !== $card['status'] || (float) $card['balance'] <= 0 ) {
			return false;
		}
		return empty( $card['expires'] ) || strtotime( $card['expires'] . ' UTC' ) > (int) $now;
	}

	/** Fills {placeholders} of the email. */
	public static function render( $template, array $vars ) {
		return Imagint_Cart_Recovery::render( $template, $vars );
	}

	/* ---------------------------------------------------------------
	 * Database
	 * ------------------------------------------------------------- */

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'imagint_gift_cards';
	}

	public static function log_table() {
		global $wpdb;
		return $wpdb->prefix . 'imagint_gift_card_log';
	}

	public static function ensure_tables() {
		if ( self::DB_VERSION === get_option( self::DB_OPTION ) ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$cards   = self::table();
		$log     = self::log_table();

		dbDelta(
			"CREATE TABLE {$cards} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			code varchar(40) NOT NULL,
			initial decimal(19,4) NOT NULL DEFAULT 0,
			balance decimal(19,4) NOT NULL DEFAULT 0,
			currency varchar(8) NOT NULL DEFAULT '',
			recipient_email varchar(190) NOT NULL DEFAULT '',
			recipient_name varchar(100) NOT NULL DEFAULT '',
			sender_name varchar(100) NOT NULL DEFAULT '',
			message text NOT NULL,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			item_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(10) NOT NULL DEFAULT 'active',
			expires datetime NULL,
			created datetime NOT NULL,
			sent datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY code (code),
			KEY order_item (order_id,item_id)
		) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$log} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			card_id bigint(20) unsigned NOT NULL,
			order_id bigint(20) unsigned NULL,
			type varchar(10) NOT NULL,
			amount decimal(19,4) NOT NULL DEFAULT 0,
			balance_after decimal(19,4) NOT NULL DEFAULT 0,
			note varchar(190) NOT NULL DEFAULT '',
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY once_per_order (card_id,order_id,type),
			KEY card (card_id)
		) {$charset};"
		);

		update_option( self::DB_OPTION, self::DB_VERSION, false );
	}

	public static function find_by_code( $code ) {
		$code = self::normalize_code( $code );
		if ( '' === $code || strlen( $code ) > 40 ) {
			return null;
		}
		self::ensure_tables();
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE code = %s", $code ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? $row : null;
	}

	public static function find( $id ) {
		self::ensure_tables();
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? $row : null;
	}

	/**
	 * Adds a change to a card's balance and writes the log row, once per (card, order, type).
	 *
	 * @param int      $card_id Card.
	 * @param float    $change  Plus adds, minus spends.
	 * @param string   $type    issue | use | restore | adjust.
	 * @param int|null $order_id Order (null for manual changes, which can repeat).
	 * @return bool False when this change was already made (or the card is gone).
	 */
	public static function change_balance( $card_id, $change, $type, $order_id = null, $note = '', $required = null ) {
		self::ensure_tables();
		global $wpdb;
		$cards = self::table();
		$log   = self::log_table();

		$card = self::find( $card_id );
		if ( ! $card ) {
			return false;
		}

		$new = round( max( 0.0, (float) $card['balance'] + (float) $change ), 4 );

		// A manual change has no order: NULL (a unique key lets NULLs repeat, so any number of manual changes can be logged).
		$order_sql = null === $order_id ? 'NULL' : $wpdb->prepare( '%d', (int) $order_id ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		// Charging an order whose money was given back: free its two rows from the unique key (they stay in the log).
		if ( 'use' === $type && null !== $order_id && $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$log} WHERE card_id = %d AND order_id = %d AND type = 'restore'", (int) $card_id, (int) $order_id ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( $wpdb->prepare( "UPDATE {$log} SET order_id = NULL WHERE card_id = %d AND order_id = %d AND type IN ('use','restore')", (int) $card_id, (int) $order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		// INSERT IGNORE on the unique key: a second try for the same order and type adds no row, and so changes nothing.
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$log} (card_id, order_id, type, amount, balance_after, note, created) VALUES (%d, {$order_sql}, %s, %f, %f, %s, %s)", (int) $card_id, $type, (float) $change, $new, substr( (string) $note, 0, 190 ), gmdate( 'Y-m-d H:i:s' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $inserted ) {
			return false;
		}

		if ( null !== $required ) {
			// Check and take in one statement, so two checkouts cannot both spend the same money.
			$taken = $wpdb->query( $wpdb->prepare( "UPDATE {$cards} SET balance = GREATEST(0, balance + %f) WHERE id = %d AND balance >= %f", (float) $change, (int) $card_id, (float) $required ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $taken ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$log} WHERE card_id = %d AND order_id = %d AND type = %s", (int) $card_id, (int) $order_id, $type ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				return null;
			}
			return true;
		}

		$wpdb->query( $wpdb->prepare( "UPDATE {$cards} SET balance = GREATEST(0, balance + %f) WHERE id = %d", (float) $change, (int) $card_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return true;
	}

	/** Makes a card and returns its id (0 on failure). */
	public static function create_card( array $args ) {
		self::ensure_tables();
		global $wpdb;

		$days    = Imagint_Shop_Tools::number( 'gc_expiry_days', 0, 3650 );
		$expires = $days > 0 ? gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS ) : null;
		if ( isset( $args['expires'] ) ) {
			$expires = $args['expires'];
		}
		$prefix = (string) Imagint_Shop_Tools::get( 'gc_prefix' );

		for ( $try = 0; $try < 8; $try++ ) {
			$code = self::generate_code( $prefix );
			if ( self::find_by_code( $code ) ) {
				continue;
			}
			$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'code'            => $code,
					'initial'         => (float) $args['amount'],
					'balance'         => (float) $args['amount'],
					'currency'        => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
					'recipient_email' => isset( $args['to_email'] ) ? $args['to_email'] : '',
					'recipient_name'  => isset( $args['to_name'] ) ? $args['to_name'] : '',
					'sender_name'     => isset( $args['from_name'] ) ? $args['from_name'] : '',
					'message'         => isset( $args['message'] ) ? $args['message'] : '',
					'order_id'        => isset( $args['order_id'] ) ? (int) $args['order_id'] : 0,
					'item_id'         => isset( $args['item_id'] ) ? (int) $args['item_id'] : 0,
					'status'          => 'active',
					'expires'         => $expires,
					'created'         => gmdate( 'Y-m-d H:i:s' ),
				)
			);
			if ( $ok ) {
				$id = (int) $wpdb->insert_id;
				self::change_balance( $id, 0, 'issue', ! empty( $args['order_id'] ) ? (int) $args['order_id'] : null, 'Issued' );
				return $id;
			}
		}
		return 0;
	}

	/* ---------------------------------------------------------------
	 * Product screen
	 * ------------------------------------------------------------- */

	public static function print_product_fields() {
		echo '<div class="options_group">';
		woocommerce_wp_checkbox(
			array(
				'id'          => self::META_FLAG,
				'label'       => __( 'Gift card', 'elementor-addon' ),
				'description' => __( 'Selling this product issues a gift card with a code. Make it a virtual product, and set Tax status the way your shop treats gift cards.', 'elementor-addon' ),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => self::META_CUSTOM,
				'label'       => __( 'Buyer chooses the amount', 'elementor-addon' ),
				'description' => __( 'The buyer types the amount. Set the regular price to the smallest amount, because the product needs a price.', 'elementor-addon' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => self::META_MIN,
				'label'             => __( 'Smallest amount', 'elementor-addon' ),
				'type'              => 'number',
				'custom_attributes' => array( 'min' => '0', 'step' => '0.01' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => self::META_MAX,
				'label'             => __( 'Largest amount', 'elementor-addon' ),
				'type'              => 'number',
				'custom_attributes' => array( 'min' => '0', 'step' => '0.01' ),
			)
		);
		echo '</div>';
	}

	public static function save_product_fields( $post_id ) {
		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		// WooCommerce has already checked the nonce and the capability before this action runs.
		$num = function ( $key ) {
			$v = isset( $_POST[ $key ] ) ? str_replace( ',', '.', sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return is_numeric( $v ) && (float) $v > 0 ? (string) round( (float) $v, 2 ) : '';
		};
		$product->update_meta_data( self::META_FLAG, isset( $_POST[ self::META_FLAG ] ) ? 'yes' : 'no' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$product->update_meta_data( self::META_CUSTOM, isset( $_POST[ self::META_CUSTOM ] ) ? 'yes' : 'no' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$product->update_meta_data( self::META_MIN, $num( self::META_MIN ) );
		$product->update_meta_data( self::META_MAX, $num( self::META_MAX ) );
		$product->save_meta_data();
	}

	public static function is_gift_card( $product ) {
		if ( ! $product ) {
			return false;
		}
		$src = $product->is_type( 'variation' ) && $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		return $src && 'yes' === $src->get_meta( self::META_FLAG );
	}

	private static function product_cfg( $product ) {
		$src = $product->is_type( 'variation' ) && $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		return array(
			'custom'        => 'yes' === $src->get_meta( self::META_CUSTOM ),
			'min'           => (float) $src->get_meta( self::META_MIN ),
			'max'           => (float) $src->get_meta( self::META_MAX ),
			'allow_message' => 'yes' === Imagint_Shop_Tools::get( 'gc_message' ),
			'price'         => (float) $product->get_price(),
		);
	}

	/* ---------------------------------------------------------------
	 * Selling
	 * ------------------------------------------------------------- */

	public static function print_buyer_fields() {
		global $product;
		if ( ! self::is_gift_card( $product ) ) {
			return;
		}
		$cfg  = self::product_cfg( $product );
		$user = wp_get_current_user();
		?>
		<div class="imagint-gc-fields">
			<?php if ( $cfg['custom'] ) : ?>
				<p>
					<label for="imagint-gc-amount"><?php esc_html_e( 'Amount', 'elementor-addon' ); ?></label>
					<input type="number" id="imagint-gc-amount" name="imagint_gc[amount]" min="<?php echo esc_attr( $cfg['min'] > 0 ? $cfg['min'] : 1 ); ?>"<?php echo $cfg['max'] > 0 ? ' max="' . esc_attr( $cfg['max'] ) . '"' : ''; ?> step="0.01" value="<?php echo esc_attr( $cfg['price'] ); ?>" required />
				</p>
			<?php endif; ?>
			<p>
				<label for="imagint-gc-to-name"><?php esc_html_e( 'Recipient name', 'elementor-addon' ); ?></label>
				<input type="text" id="imagint-gc-to-name" name="imagint_gc[to_name]" maxlength="100" />
			</p>
			<p>
				<label for="imagint-gc-to-email"><?php esc_html_e( 'Recipient email', 'elementor-addon' ); ?> *</label>
				<input type="email" id="imagint-gc-to-email" name="imagint_gc[to_email]" maxlength="190" required />
				<small><?php esc_html_e( 'The gift card is emailed here.', 'elementor-addon' ); ?></small>
			</p>
			<p>
				<label for="imagint-gc-from"><?php esc_html_e( 'Your name', 'elementor-addon' ); ?></label>
				<input type="text" id="imagint-gc-from" name="imagint_gc[from_name]" maxlength="100" value="<?php echo esc_attr( trim( $user->first_name . ' ' . $user->last_name ) ); ?>" />
			</p>
			<?php if ( $cfg['allow_message'] ) : ?>
				<p>
					<label for="imagint-gc-message"><?php esc_html_e( 'Message (optional)', 'elementor-addon' ); ?></label>
					<textarea id="imagint-gc-message" name="imagint_gc[message]" rows="3" maxlength="500"></textarea>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/** What the buyer posted, as an array (empty when nothing). */
	private static function posted() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce checks the add-to-cart nonce; clean_buyer() cleans every field.
		return isset( $_POST['imagint_gc'] ) && is_array( $_POST['imagint_gc'] ) ? wp_unslash( $_POST['imagint_gc'] ) : array();
	}

	public static function validate_add_to_cart( $passed, $product_id, $quantity ) {
		$product = wc_get_product( $product_id );
		if ( ! self::is_gift_card( $product ) ) {
			return $passed;
		}
		$result = self::clean_buyer( self::posted(), self::product_cfg( $product ) );
		foreach ( $result['errors'] as $message ) {
			wc_add_notice( $message, 'error' );
			$passed = false;
		}
		return $passed;
	}

	public static function add_cart_item_data( $data, $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! self::is_gift_card( $product ) ) {
			return $data;
		}
		$result = self::clean_buyer( self::posted(), self::product_cfg( $product ) );
		if ( $result['data'] ) {
			$data['imagint_gc'] = $result['data'];
		}
		return $data;
	}

	public static function cart_item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item['imagint_gc'] ) ) {
			return $item_data;
		}
		$gc = $cart_item['imagint_gc'];
		$item_data[] = array( 'key' => __( 'Recipient', 'elementor-addon' ), 'value' => trim( $gc['to_name'] . ' <' . $gc['to_email'] . '>' ) );
		if ( '' !== $gc['from_name'] ) {
			$item_data[] = array( 'key' => __( 'From', 'elementor-addon' ), 'value' => $gc['from_name'] );
		}
		if ( '' !== $gc['message'] ) {
			$item_data[] = array( 'key' => __( 'Message', 'elementor-addon' ), 'value' => $gc['message'] );
		}
		return $item_data;
	}

	/** A typed amount becomes the price. The server decides the price: the amount is re-checked here, not trusted from the cart. */
	public static function set_prices( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['imagint_gc'] ) || empty( $item['data'] ) ) {
				continue;
			}
			$cfg = self::product_cfg( $item['data'] );
			if ( ! $cfg['custom'] ) {
				continue;
			}
			$amount = (float) $item['imagint_gc']['amount'];
			$ok     = $amount > 0 && ( $cfg['min'] <= 0 || $amount >= $cfg['min'] ) && ( $cfg['max'] <= 0 || $amount <= $cfg['max'] );
			if ( $ok ) {
				$item['data']->set_price( $amount );
			}
		}
	}

	public static function sold_individually( $yes, $product ) {
		return self::is_gift_card( $product ) ? true : $yes;
	}

	public static function save_item_meta( $item, $cart_item_key, $values ) {
		if ( empty( $values['imagint_gc'] ) ) {
			return;
		}
		$item->add_meta_data( self::ITEM_DATA, wp_json_encode( $values['imagint_gc'] ), true );
		$gc = $values['imagint_gc'];
		$item->add_meta_data( __( 'Recipient', 'elementor-addon' ), trim( $gc['to_name'] . ' <' . $gc['to_email'] . '>' ), true );
	}

	/* ---------------------------------------------------------------
	 * Issuing
	 * ------------------------------------------------------------- */

	public static function on_completed( $order_id ) {
		self::issue_for_order( $order_id );
	}

	public static function on_processing( $order_id ) {
		if ( 'processing' === Imagint_Shop_Tools::get( 'gc_issue_on' ) ) {
			self::issue_for_order( $order_id );
		}
	}

	/** Makes (once) a card for every gift card item of an order, and emails it. */
	public static function issue_for_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		foreach ( $order->get_items() as $item_id => $item ) {
			$json = (string) $item->get_meta( self::ITEM_DATA );
			if ( '' === $json || (int) $item->get_meta( self::ITEM_CARD ) > 0 ) {
				continue; // Not a gift card item, or its card was already made.
			}
			$gc = json_decode( $json, true );
			if ( ! is_array( $gc ) || empty( $gc['to_email'] ) ) {
				continue;
			}

			$amount = (float) $item->get_subtotal();
			if ( $amount <= 0 ) {
				continue;
			}

			$card_id = self::create_card(
				array(
					'amount'    => $amount,
					'to_email'  => $gc['to_email'],
					'to_name'   => isset( $gc['to_name'] ) ? $gc['to_name'] : '',
					'from_name' => isset( $gc['from_name'] ) ? $gc['from_name'] : '',
					'message'   => isset( $gc['message'] ) ? $gc['message'] : '',
					'order_id'  => $order_id,
					'item_id'   => $item_id,
				)
			);
			if ( ! $card_id ) {
				continue;
			}

			$item->update_meta_data( self::ITEM_CARD, $card_id );
			$item->save();

			$card = self::find( $card_id );
			self::send_email( $card );
			/* translators: 1: code, 2: recipient email */
			$order->add_order_note( sprintf( __( 'Gift card %1$s issued and emailed to %2$s.', 'elementor-addon' ), $card['code'], $card['recipient_email'] ) );
		}
	}

	public static function amount_text( $amount ) {
		return function_exists( 'wc_price' ) ? wp_strip_all_tags( html_entity_decode( wc_price( $amount ) ) ) : number_format( (float) $amount, 2 );
	}

	/** Emails a card to its recipient. */
	public static function send_email( array $card ) {
		global $wpdb;

		$vars = array(
			'recipient' => '' !== $card['recipient_name'] ? $card['recipient_name'] : __( 'there', 'elementor-addon' ),
			'sender'    => '' !== $card['sender_name'] ? $card['sender_name'] : __( 'Someone', 'elementor-addon' ),
			'message'   => '' !== $card['message'] ? '"' . $card['message'] . '"' : '',
			'code'      => $card['code'],
			'amount'    => self::amount_text( $card['initial'] ),
			'expires'   => ! empty( $card['expires'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $card['expires'] . ' UTC' ) ) : '',
			'shop_name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		);

		$subject = wp_strip_all_tags( self::render( Imagint_Shop_Tools::get( 'gc_subject' ), $vars ) );
		$body    = self::render( Imagint_Shop_Tools::get( 'gc_body' ), $vars );
		if ( '' !== $vars['expires'] ) {
			$body .= "\n\n" . sprintf( /* translators: %s: date */ __( 'Valid until %s.', 'elementor-addon' ), $vars['expires'] );
		}
		$body .= "\n\n" . home_url( '/' );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$from    = (string) Imagint_Shop_Tools::get( 'gc_from_email' );
		if ( '' !== $from ) {
			$name      = (string) Imagint_Shop_Tools::get( 'gc_from_name' );
			$headers[] = 'From: ' . ( '' !== $name ? str_replace( array( "\r", "\n", '<', '>' ), '', $name ) . ' ' : '' ) . '<' . $from . '>';
		}

		$sent = wp_mail( $card['recipient_email'], $subject, '<div>' . Imagint_Cart_Recovery::to_html( $body ) . '</div>', $headers );
		if ( $sent ) {
			$wpdb->update( self::table(), array( 'sent' => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => (int) $card['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		return (bool) $sent;
	}

	/** A cancelled, failed or refunded order: the cards it made are switched off, used or not. */
	public static function on_order_cancelled( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		global $wpdb;

		foreach ( $order->get_items() as $item ) {
			$card = self::find( (int) $item->get_meta( self::ITEM_CARD ) );
			if ( $card && 'active' === $card['status'] ) {
				$wpdb->update( self::table(), array( 'status' => 'disabled' ), array( 'id' => (int) $card['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				/* translators: %s: code */
				$order->add_order_note( sprintf( __( 'Gift card %s switched off (the order was cancelled or refunded).', 'elementor-addon' ), $card['code'] ) );
				$spent = (float) $card['initial'] - (float) $card['balance'];
				if ( $spent > 0.0001 ) {
					/* translators: 1: amount, 2: code */
					$order->add_order_note( sprintf( __( '%1$s had already been spent from gift card %2$s.', 'elementor-addon' ), self::amount_text( $spent ), $card['code'] ) );
				}
			}
		}

		self::restore_for_order( $order );
	}

	/* ---------------------------------------------------------------
	 * Spending
	 * ------------------------------------------------------------- */

	/** The made-up coupon for a card code (only when there is no real coupon with that code). */
	public static function coupon_data( $data, $code ) {
		if ( false !== $data && ! empty( $data ) ) {
			return $data; // A real coupon wins.
		}
		$card = self::find_by_code( $code );
		if ( ! $card || ! self::is_usable( $card, time() ) ) {
			return $data;
		}
		return array(
			'id'                         => self::VIRTUAL_COUPON_ID,
			'code'                       => $card['code'],
			'amount'                     => self::cart_amount( (float) $card['balance'] ),
			'discount_type'              => 'fixed_cart',
			'individual_use'             => false,
			'usage_limit'                => 0,
			'free_shipping'              => false,
			'exclude_sale_items'         => false,
			'description'                => __( 'Gift card', 'elementor-addon' ),
		);
	}

	/**
	 * The coupon value for a balance. Where prices exclude tax, the discount also lowers the tax,
	 * so the coupon must be smaller for the total saving to equal the balance.
	 */
	public static function amount_before_tax( $balance, $subtotal, $tax ) {
		if ( $subtotal <= 0 || $tax <= 0 ) {
			return (float) $balance;
		}
		return round( $balance * $subtotal / ( $subtotal + $tax ), 2 );
	}

	private static function cart_amount( $balance ) {
		$cart = function_exists( 'WC' ) && WC() ? WC()->cart : null;
		if ( ! $cart || ! function_exists( 'wc_tax_enabled' ) || ! wc_tax_enabled() || wc_prices_include_tax() ) {
			return $balance;
		}
		return self::amount_before_tax( $balance, (float) $cart->get_subtotal(), (float) $cart->get_subtotal_tax() );
	}

	/** No discount on a gift card product, from any coupon. */
	public static function no_discount_on_gift_cards( $valid, $product, $coupon ) {
		return self::is_gift_card( $product ) ? false : $valid;
	}

	public static function on_order_placed_block( $order ) {
		if ( is_object( $order ) ) {
			self::reserve_for_checkout( $order->get_id() );
		}
	}

	/** Checkout: an exception here is shown to the buyer and no payment is taken. */
	public static function reserve_for_checkout( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		self::restore_for_order( $order ); // An earlier attempt at this order may have had another amount.
		if ( ! self::on_order_placed( $order_id ) ) {
			self::restore_for_order( $order );
			throw new Exception( self::short_message() );
		}
	}

	/** The "Pay" page: an error notice stops the payment. */
	public static function reserve_for_pay_page( $order ) {
		if ( ! self::on_order_placed( $order->get_id() ) ) {
			self::restore_for_order( $order );
			wc_add_notice( self::short_message(), 'error' );
		}
	}

	private static function short_message() {
		return __( 'Your gift card no longer has enough balance for this order. Remove the card, apply it again and retry.', 'elementor-addon' );
	}

	/**
	 * The cards used as coupons lose what they paid. Safe to call again for the same order.
	 *
	 * @return bool False when a card can no longer cover its discount.
	 */
	public static function on_order_placed( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return true;
		}
		$ok        = true;
		$inclusive = function_exists( 'wc_prices_include_tax' ) && wc_prices_include_tax();
		foreach ( $order->get_items( 'coupon' ) as $coupon_item ) {
			$card = self::find_by_code( $coupon_item->get_code() );
			if ( ! $card ) {
				continue;
			}
			$paid = (float) $coupon_item->get_discount() + (float) $coupon_item->get_discount_tax();
			if ( $paid <= 0 ) {
				continue;
			}
			$use = self::amount_to_use( $card['balance'], $paid );
			// Where tax comes on top, the discount before tax is what the balance must cover.
			$required = $inclusive ? $paid : (float) $coupon_item->get_discount();
			$done     = self::change_balance( $card['id'], -$use, 'use', (int) $order_id, 'Order #' . $order_id, max( 0.0, $required - 0.01 ) );
			if ( null === $done ) {
				$ok = false;
				/* translators: %s: code */
				$order->add_order_note( sprintf( __( 'Gift card %s could not cover its discount on this order. Check the payment.', 'elementor-addon' ), $card['code'] ) );
			} elseif ( $done && $use > 0 ) {
				/* translators: 1: amount, 2: code */
				$order->add_order_note( sprintf( __( 'Gift card %2$s paid %1$s.', 'elementor-addon' ), self::amount_text( $use ), $card['code'] ) );
			}
		}
		return $ok;
	}

	/** An order that did not go through gives back what its gift cards paid. */
	public static function restore_for_order( $order ) {
		global $wpdb;
		self::ensure_tables();
		$log = self::log_table();

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT card_id, amount FROM {$log} WHERE order_id = %d AND type = 'use'", (int) $order->get_id() ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( (array) $rows as $row ) {
			if ( self::change_balance( (int) $row['card_id'], abs( (float) $row['amount'] ), 'restore', (int) $order->get_id(), 'Order #' . $order->get_id() . ' did not go through' ) ) {
				$card = self::find( (int) $row['card_id'] );
				/* translators: 1: amount, 2: code */
				$order->add_order_note( sprintf( __( '%1$s was put back on gift card %2$s.', 'elementor-addon' ), self::amount_text( abs( (float) $row['amount'] ) ), $card ? $card['code'] : '' ) );
			}
		}
	}

	/* ---------------------------------------------------------------
	 * Balance check
	 * ------------------------------------------------------------- */

	public static function balance_shortcode() {
		Imagint_Shop_Assets::enqueue();
		wp_enqueue_script( 'imagint-gift-card-script' );
		wp_add_inline_script(
			'imagint-gift-card-script',
			'window.imagintGiftCard=' . wp_json_encode(
				array(
					'url'     => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( self::AJAX_NONCE ),
					'error'   => __( 'Something went wrong. Please try again.', 'elementor-addon' ),
				)
			) . ';',
			'before'
		);

		return '<form class="imagint-gc-balance" data-imagint-gc-balance><label class="screen-reader-text" for="imagint-gc-code">' . esc_html__( 'Gift card code', 'elementor-addon' ) . '</label>'
			. '<input type="text" id="imagint-gc-code" name="code" maxlength="40" autocomplete="off" placeholder="' . esc_attr__( 'Gift card code', 'elementor-addon' ) . '" required />'
			. '<button type="submit" class="button">' . esc_html__( 'Check balance', 'elementor-addon' ) . '</button>'
			. '<p class="imagint-gc-balance-result" role="status" aria-live="polite"></p></form>';
	}

	public static function ajax_balance() {
		check_ajax_referer( self::AJAX_NONCE, 'nonce' );

		// Checking a code is a guessing game for anyone who wants to try: a short limit per address.
		$ip   = Imagint_Client_IP::get();
		$key  = 'imagint_gc_rl_' . md5( $ip );
		$used = (int) get_transient( $key );
		if ( $used >= 10 ) {
			wp_send_json_error( array( 'message' => __( 'Too many tries. Please wait a few minutes.', 'elementor-addon' ) ), 429 );
		}
		set_transient( $key, $used + 1, 10 * MINUTE_IN_SECONDS );

		$code = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
		$card = self::find_by_code( $code );
		if ( ! $card || 'disabled' === $card['status'] ) {
			wp_send_json_error( array( 'message' => __( 'We could not find that gift card.', 'elementor-addon' ) ), 404 );
		}
		$msg = sprintf( /* translators: %s: amount */ __( 'Balance: %s', 'elementor-addon' ), self::amount_text( $card['balance'] ) );
		if ( ! empty( $card['expires'] ) ) {
			$msg .= ' - ' . sprintf( /* translators: %s: date */ __( 'valid until %s', 'elementor-addon' ), date_i18n( get_option( 'date_format' ), strtotime( $card['expires'] . ' UTC' ) ) );
		}
		wp_send_json_success( array( 'message' => $msg ) );
	}

	/* ---------------------------------------------------------------
	 * Admin
	 * ------------------------------------------------------------- */

	public static function recent( $limit = 100 ) {
		self::ensure_tables();
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", max( 1, min( 500, (int) $limit ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return is_array( $rows ) ? $rows : array();
	}

	private static function guard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ADMIN_NONCE );
	}

	private static function back( $notice ) {
		wp_safe_redirect( Imagint_Woo_Settings::page_url( array( 'tab' => 'gift-cards', 'gc_notice' => $notice ) ) );
		exit;
	}

	private static function post_money( $key ) {
		$v = isset( $_POST[ $key ] ) ? str_replace( ',', '.', sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		return is_numeric( $v ) ? round( (float) $v, 2 ) : 0.0;
	}

	public static function handle_create() {
		self::guard();
		$amount = self::post_money( 'amount' );
		if ( $amount <= 0 ) {
			self::back( 'invalid' );
		}
		$email = isset( $_POST['to_email'] ) ? sanitize_email( wp_unslash( $_POST['to_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id    = self::create_card(
			array(
				'amount'    => $amount,
				'to_email'  => is_email( $email ) ? $email : '',
				'to_name'   => isset( $_POST['to_name'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['to_name'] ) ), 0, 100 ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
				'from_name' => get_bloginfo( 'name' ),
			)
		);
		if ( $id && is_email( $email ) && ! empty( $_POST['send_email'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			self::send_email( self::find( $id ) );
		}
		self::back( $id ? 'created' : 'invalid' );
	}

	public static function handle_toggle() {
		self::guard();
		$id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$card = self::find( $id );
		if ( $card ) {
			global $wpdb;
			$wpdb->update( self::table(), array( 'status' => 'active' === $card['status'] ? 'disabled' : 'active' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		self::back( 'saved' );
	}

	public static function handle_adjust() {
		self::guard();
		$id     = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$change = self::post_money( 'change' );
		if ( self::find( $id ) && 0.0 !== $change ) {
			self::change_balance( $id, $change, 'adjust', null, 'Changed by ' . wp_get_current_user()->user_login );
		}
		self::back( 'saved' );
	}

	public static function handle_resend() {
		self::guard();
		$card = self::find( isset( $_POST['id'] ) ? (int) $_POST['id'] : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $card && is_email( $card['recipient_email'] ) ) {
			self::send_email( $card );
			self::back( 'sent' );
		}
		self::back( 'invalid' );
	}
}
