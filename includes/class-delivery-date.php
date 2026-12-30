<?php
/**
 * Delivery date and time slot (WooCommerce)
 *
 * A "Delivery date" list (and, when slots are set, a "Time slot" list) at checkout. The dates
 * offered follow the rules set in Imagint Addons > WooCommerce > Sales tools: how many days ahead,
 * the earliest day (lead time and a daily cut-off hour), which weekdays, blackout dates, and an
 * optional limit of orders per day.
 *
 * Both lists are real choices (never free text) and the server checks the chosen value again against
 * the same rules when the order is placed, so a date that is not offered cannot be sent.
 *
 *  - Classic checkout: two select fields added to the order notes section.
 *  - Block checkout: two additional checkout fields (WooCommerce 8.9 or newer). They are saved with
 *    the order by WooCommerce. On a block checkout the fields show for every order; they are only
 *    enforced when the order has something to ship (and the "required" setting is on).
 *
 * Order meta (read with Imagint_Delivery_Date::order_date() / order_slot(), which know both sources):
 *   _imagint_delivery_date    YYYY-MM-DD  (classic checkout)
 *   _imagint_delivery_slot    text        (classic checkout)
 *   _wc_other/imagint/delivery-date and /delivery-slot  (block checkout, written by WooCommerce)
 *
 * The date is shown on the order screen, in the order emails and on the customer's order page.
 *
 * Filters:
 *   imagint_delivery_dates ( string[] $dates, array $settings )  the dates offered, before they are shown.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Delivery_Date {

	const FIELD_DATE = 'imagint_delivery_date';
	const FIELD_SLOT = 'imagint_delivery_slot';

	const META_DATE = '_imagint_delivery_date';
	const META_SLOT = '_imagint_delivery_slot';

	/** Block checkout field ids and the meta keys WooCommerce saves them under. */
	const BLOCK_DATE      = 'imagint/delivery-date';
	const BLOCK_SLOT      = 'imagint/delivery-slot';
	const BLOCK_META_DATE = '_wc_other/imagint/delivery-date';
	const BLOCK_META_SLOT = '_wc_other/imagint/delivery-slot';

	const MAX_SLOTS     = 12;
	const MAX_BLACKOUT  = 1000;

	public static function init() {
		// Shown on orders even if the feature is switched off later.
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( __CLASS__, 'print_admin_order' ), 15 );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'print_order_details' ), 15 );
		add_filter( 'woocommerce_email_order_meta_fields', array( __CLASS__, 'email_fields' ), 15, 3 );

		if ( ! Imagint_Shop_Tools::is_on( 'delivery' ) ) {
			return;
		}

		// Classic checkout.
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'classic_fields' ), 30 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'classic_validate' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'classic_save' ), 20, 2 );

		// Block checkout.
		add_action( 'woocommerce_init', array( __CLASS__, 'register_block_fields' ) );
		add_action( 'woocommerce_validate_additional_field', array( __CLASS__, 'block_validate' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'block_require' ), 30, 2 );
	}

	/* ---------------------------------------------------------------
	 * The rules (no WordPress needed)
	 * ------------------------------------------------------------- */

	/** A real YYYY-MM-DD date, or ''. */
	public static function clean_date( $raw ) {
		return Imagint_Preorder::clean_date( $raw );
	}

	/**
	 * Blackout dates from the settings text: one date or one range (2026-12-24..2026-12-26) per line.
	 *
	 * @return string[] Dates as keys' values, no duplicates.
	 */
	public static function parse_blackout( $text ) {
		$out = array();
		foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = array_map( 'trim', explode( '..', $line ) );
			$from  = self::clean_date( $parts[0] );
			$to    = isset( $parts[1] ) ? self::clean_date( $parts[1] ) : $from;
			if ( '' === $from || '' === $to || $to < $from ) {
				continue;
			}
			$d = new DateTimeImmutable( $from . ' 00:00:00', new DateTimeZone( 'UTC' ) );
			// A range is at most a year, and the list is capped, so a mistake cannot fill memory.
			for ( $i = 0; $i < 366; $i++ ) {
				$day = $d->modify( "+{$i} day" )->format( 'Y-m-d' );
				if ( $day > $to ) {
					break;
				}
				$out[ $day ] = true;
				if ( count( $out ) >= self::MAX_BLACKOUT ) {
					break 2;
				}
			}
		}
		return array_keys( $out );
	}

	/** Time slots from the settings text, one per line. */
	public static function parse_slots( $text ) {
		$out = array();
		foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( '' !== $line && ! in_array( $line, $out, true ) ) {
				$out[] = function_exists( 'mb_substr' ) ? mb_substr( $line, 0, 40 ) : substr( $line, 0, 40 );
			}
			if ( count( $out ) >= self::MAX_SLOTS ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * The dates a customer can pick.
	 *
	 * @param array    $s     Settings (dd_*).
	 * @param string   $today Today in the shop's time zone, YYYY-MM-DD.
	 * @param int      $hour  The hour now in the shop's time zone (0 to 23).
	 * @param string[] $full  Dates that already have the most orders.
	 * @return string[] Dates, earliest first.
	 */
	public static function available_dates( array $s, $today, $hour, array $full = array() ) {
		$today = self::clean_date( $today );
		if ( '' === $today ) {
			return array();
		}

		$lead    = max( 0, (int) $s['dd_lead'] );
		$days    = max( 1, (int) $s['dd_days'] );
		$cutoff  = isset( $s['dd_cutoff'] ) && '' !== (string) $s['dd_cutoff'] ? (int) $s['dd_cutoff'] : null;
		$allowed = array_map( 'intval', array_filter( explode( ',', (string) $s['dd_weekdays'] ), 'is_numeric' ) );
		$black   = array_flip( self::parse_blackout( $s['dd_blackout'] ) );
		$full    = array_flip( $full );

		// After the cut-off hour today counts as one day later.
		if ( null !== $cutoff && (int) $hour >= $cutoff ) {
			++$lead;
		}

		$start = new DateTimeImmutable( $today . ' 00:00:00', new DateTimeZone( 'UTC' ) );
		$out   = array();
		for ( $i = 0; $i < $days; $i++ ) {
			$d    = $start->modify( '+' . ( $lead + $i ) . ' day' );
			$date = $d->format( 'Y-m-d' );
			if ( ! in_array( (int) $d->format( 'w' ), $allowed, true ) || isset( $black[ $date ] ) || isset( $full[ $date ] ) ) {
				continue;
			}
			$out[] = $date;
		}
		return $out;
	}

	/**
	 * Checks a submitted date and slot against what is offered.
	 *
	 * @param string   $date      Submitted date ('' when none).
	 * @param string   $slot      Submitted slot ('' when none).
	 * @param string[] $dates     Dates offered.
	 * @param string[] $slots     Slots offered (empty when the shop uses none).
	 * @param bool     $required  Must a date (and a slot, when slots exist) be chosen?
	 * @return string '' when it is fine, else a message key: date_missing | date_invalid | slot_missing | slot_invalid.
	 */
	public static function check( $date, $slot, array $dates, array $slots, $required ) {
		if ( '' === $date ) {
			if ( $required ) {
				return 'date_missing';
			}
			return '' !== $slot ? 'date_missing' : '';
		}
		if ( ! in_array( $date, $dates, true ) ) {
			return 'date_invalid';
		}
		if ( $slots ) {
			if ( '' === $slot ) {
				return $required ? 'slot_missing' : '';
			}
			if ( ! in_array( $slot, $slots, true ) ) {
				return 'slot_invalid';
			}
		} elseif ( '' !== $slot ) {
			return 'slot_invalid';
		}
		return '';
	}

	/** The message for a check() key. */
	public static function message( $key ) {
		$messages = array(
			'date_missing'  => __( 'Please choose a delivery date.', 'elementor-addon' ),
			'date_invalid'  => __( 'That delivery date is not available. Please choose another one.', 'elementor-addon' ),
			'slot_missing'  => __( 'Please choose a delivery time slot.', 'elementor-addon' ),
			'slot_invalid'  => __( 'That time slot is not available. Please choose another one.', 'elementor-addon' ),
			'capacity_full' => __( 'Sorry, that delivery date has just been taken. Please choose another one.', 'elementor-addon' ),
		);
		return isset( $messages[ $key ] ) ? $messages[ $key ] : $messages['date_invalid'];
	}

	/* ---------------------------------------------------------------
	 * Settings and the shop's clock
	 * ------------------------------------------------------------- */

	public static function settings() {
		return Imagint_Shop_Tools::all();
	}

	public static function slots() {
		return self::parse_slots( Imagint_Shop_Tools::get( 'dd_slots' ) );
	}

	private static function now() {
		$ts = time();
		return array(
			function_exists( 'wp_date' ) ? wp_date( 'Y-m-d', $ts ) : gmdate( 'Y-m-d', $ts ),
			(int) ( function_exists( 'wp_date' ) ? wp_date( 'G', $ts ) : gmdate( 'G', $ts ) ),
		);
	}

	/** Dates at the order limit. Only worked out when a limit is set. */
	public static function full_dates( array $dates ) {
		$cap = (int) Imagint_Shop_Tools::get( 'dd_capacity' );
		if ( $cap <= 0 || ! $dates || ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}

		$orders = wc_get_orders(
			array(
				'limit'      => 1000,
				'status'     => array( 'pending', 'processing', 'on-hold', 'completed' ),
				'return'     => 'objects',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => self::META_DATE,
						'value'   => min( $dates ),
						'compare' => '>=',
					),
					array(
						'key'     => self::BLOCK_META_DATE,
						'value'   => min( $dates ),
						'compare' => '>=',
					),
				),
			)
		);

		$count = array();
		foreach ( $orders as $order ) {
			$d = self::order_date( $order );
			if ( '' !== $d ) {
				$count[ $d ] = ( isset( $count[ $d ] ) ? $count[ $d ] : 0 ) + 1;
			}
		}

		$full = array();
		foreach ( $count as $d => $n ) {
			if ( $n >= $cap ) {
				$full[] = $d;
			}
		}
		return $full;
	}

	/** The dates offered right now. */
	public static function offered_dates() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}

		list( $today, $hour ) = self::now();
		$s                    = self::settings();
		$all                  = self::available_dates( $s, $today, $hour );
		$dates                = array_values( array_diff( $all, self::full_dates( $all ) ) );

		$dates = apply_filters( 'imagint_delivery_dates', $dates, $s );
		$cache = is_array( $dates ) ? array_values( array_filter( array_map( array( __CLASS__, 'clean_date' ), $dates ) ) ) : array();
		return $cache;
	}

	/** Shop-format label of a date: "Monday, 22 December 2026". */
	public static function date_label( $date ) {
		return date_i18n( 'l, ' . get_option( 'date_format' ), strtotime( $date . ' 12:00:00' ) );
	}

	/** Date => label, for a select. */
	private static function date_options() {
		$opts = array();
		foreach ( self::offered_dates() as $d ) {
			$opts[ $d ] = self::date_label( $d );
		}
		return $opts;
	}

	/** Does the order (the cart) have something to ship? */
	private static function needs_shipping() {
		if ( 'yes' !== Imagint_Shop_Tools::get( 'dd_physical' ) ) {
			return true;
		}
		if ( function_exists( 'WC' ) && WC()->cart ) {
			return (bool) WC()->cart->needs_shipping();
		}
		return true;
	}

	/* ---------------------------------------------------------------
	 * Classic checkout
	 * ------------------------------------------------------------- */

	public static function classic_fields( $fields ) {
		if ( ! self::needs_shipping() ) {
			return $fields;
		}

		Imagint_Shop_Assets::enqueue();

		$required = 'yes' === Imagint_Shop_Tools::get( 'dd_required' );
		$dates    = self::date_options();

		$fields['order'][ self::FIELD_DATE ] = array(
			'type'     => 'select',
			'label'    => (string) Imagint_Shop_Tools::get( 'dd_label' ),
			'required' => $required,
			'class'    => array( 'form-row-wide', 'imagint-delivery-field' ),
			'priority' => 5,
			'options'  => array( '' => __( 'Choose a date', 'elementor-addon' ) ) + $dates,
		);

		$slots = self::slots();
		if ( $slots ) {
			$fields['order'][ self::FIELD_SLOT ] = array(
				'type'     => 'select',
				'label'    => (string) Imagint_Shop_Tools::get( 'dd_time_label' ),
				'required' => $required,
				'class'    => array( 'form-row-wide', 'imagint-delivery-field' ),
				'priority' => 6,
				'options'  => array( '' => __( 'Choose a time', 'elementor-addon' ) ) + array_combine( $slots, $slots ),
			);
		}

		return $fields;
	}

	public static function classic_validate( $data, $errors ) {
		if ( ! self::needs_shipping() ) {
			return;
		}
		$date = isset( $data[ self::FIELD_DATE ] ) ? self::clean_date( $data[ self::FIELD_DATE ] ) : '';
		$slot = isset( $data[ self::FIELD_SLOT ] ) ? sanitize_text_field( $data[ self::FIELD_SLOT ] ) : '';

		$key = self::check( $date, $slot, self::offered_dates(), self::slots(), 'yes' === Imagint_Shop_Tools::get( 'dd_required' ) );
		if ( '' !== $key && ! ( 'date_missing' === $key || 'slot_missing' === $key ) ) {
			$errors->add( 'imagint_delivery', self::message( $key ) );
		}
		// A missing date or slot is reported by WooCommerce itself (the field is "required"), once.
	}

	public static function classic_save( $order, $data ) {
		$date = isset( $data[ self::FIELD_DATE ] ) ? self::clean_date( $data[ self::FIELD_DATE ] ) : '';
		if ( '' === $date ) {
			return;
		}
		$order->update_meta_data( self::META_DATE, $date );
		$slot = isset( $data[ self::FIELD_SLOT ] ) ? sanitize_text_field( $data[ self::FIELD_SLOT ] ) : '';
		if ( '' !== $slot && in_array( $slot, self::slots(), true ) ) {
			$order->update_meta_data( self::META_SLOT, $slot );
		}
	}

	/* ---------------------------------------------------------------
	 * Block checkout
	 * ------------------------------------------------------------- */

	public static function register_block_fields() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		$options = array();
		foreach ( self::date_options() as $value => $label ) {
			$options[] = array(
				'value' => $value,
				'label' => $label,
			);
		}
		if ( ! $options ) {
			return;
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'       => self::BLOCK_DATE,
				'label'    => (string) Imagint_Shop_Tools::get( 'dd_label' ),
				'location' => 'order',
				'type'     => 'select',
				'required' => false, // Enforced in block_validate(), so an order with nothing to ship is never blocked.
				'options'  => $options,
			)
		);

		$slots = self::slots();
		if ( $slots ) {
			$slot_options = array();
			foreach ( $slots as $slot ) {
				$slot_options[] = array(
					'value' => $slot,
					'label' => $slot,
				);
			}
			woocommerce_register_additional_checkout_field(
				array(
					'id'       => self::BLOCK_SLOT,
					'label'    => (string) Imagint_Shop_Tools::get( 'dd_time_label' ),
					'location' => 'order',
					'type'     => 'select',
					'required' => false,
					'options'  => $slot_options,
				)
			);
		}
	}

	public static function block_validate( $errors, $field_key, $field_value ) {
		if ( self::BLOCK_DATE !== $field_key && self::BLOCK_SLOT !== $field_key ) {
			return;
		}
		$value = is_scalar( $field_value ) ? (string) $field_value : '';

		if ( self::BLOCK_DATE === $field_key ) {
			if ( '' !== $value && ! in_array( self::clean_date( $value ), self::offered_dates(), true ) ) {
				$errors->add( 'imagint_delivery_date_invalid', self::message( 'date_invalid' ) );
			}
		} elseif ( '' !== $value && ! in_array( $value, self::slots(), true ) ) {
			$errors->add( 'imagint_delivery_slot_invalid', self::message( 'slot_invalid' ) );
		}
	}

	/**
	 * A block checkout cannot mark a field "required" only for orders with something to ship, so the
	 * choice is enforced here, when the order is placed, with the same rules as the classic checkout.
	 *
	 * @param WC_Order        $order   The order being placed.
	 * @param WP_REST_Request $request The Store API request.
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When a required choice is missing.
	 */
	public static function block_require( $order, $request ) {
		if ( ! self::needs_shipping() || ! class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
			return;
		}

		$extra = isset( $request['additional_fields'] ) && is_array( $request['additional_fields'] ) ? $request['additional_fields'] : array();
		$date  = isset( $extra[ self::BLOCK_DATE ] ) && is_scalar( $extra[ self::BLOCK_DATE ] ) ? self::clean_date( (string) $extra[ self::BLOCK_DATE ] ) : self::order_date( $order );
		$slot  = isset( $extra[ self::BLOCK_SLOT ] ) && is_scalar( $extra[ self::BLOCK_SLOT ] ) ? sanitize_text_field( (string) $extra[ self::BLOCK_SLOT ] ) : self::order_slot( $order );

		$key = self::check( $date, $slot, self::offered_dates(), self::slots(), 'yes' === Imagint_Shop_Tools::get( 'dd_required' ) );
		if ( '' !== $key ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'imagint_delivery_' . $key, esc_html( self::message( $key ) ), 400 );
		}
	}

	/* ---------------------------------------------------------------
	 * Reading an order
	 * ------------------------------------------------------------- */

	public static function order_date( $order ) {
		$d = self::clean_date( (string) $order->get_meta( self::META_DATE ) );
		return '' !== $d ? $d : self::clean_date( (string) $order->get_meta( self::BLOCK_META_DATE ) );
	}

	public static function order_slot( $order ) {
		$s = (string) $order->get_meta( self::META_SLOT );
		return '' !== $s ? $s : (string) $order->get_meta( self::BLOCK_META_SLOT );
	}

	/** "Monday, 22 December 2026, 09:00-12:00" or ''. */
	public static function order_text( $order ) {
		$date = self::order_date( $order );
		if ( '' === $date ) {
			return '';
		}
		$slot = self::order_slot( $order );
		return self::date_label( $date ) . ( '' !== $slot ? ', ' . $slot : '' );
	}

	public static function print_admin_order( $order ) {
		$text = self::order_text( $order );
		if ( '' === $text ) {
			return;
		}
		echo '<p class="form-field form-field-wide"><strong>' . esc_html( Imagint_Shop_Tools::get( 'dd_label' ) ) . ':</strong><br />' . esc_html( $text ) . '</p>';
	}

	public static function print_order_details( $order ) {
		$text = self::order_text( $order );
		if ( '' === $text ) {
			return;
		}
		echo '<p class="imagint-delivery-details"><strong>' . esc_html( Imagint_Shop_Tools::get( 'dd_label' ) ) . ':</strong> ' . esc_html( $text ) . '</p>';
	}

	public static function email_fields( $fields, $sent_to_admin, $order ) {
		$text = self::order_text( $order );
		if ( '' !== $text ) {
			$fields['imagint_delivery'] = array(
				'label' => (string) Imagint_Shop_Tools::get( 'dd_label' ),
				'value' => $text,
			);
		}
		return $fields;
	}
}
