<?php
/**
 * Shop tools: the settings of the WooCommerce sales features
 *
 * One option (imagint_shop_tools) holds the settings of six features, each with its own prefix:
 *
 *   po_  Pre-order and coming soon   (class-preorder.php)
 *   dd_  Delivery date and time slot (class-delivery-date.php)
 *   ac_  Abandoned cart recovery     (class-cart-recovery.php)
 *   qt_  Request a quote             (class-quote.php)
 *   sn_  Sales notifications         (class-sales-notice.php)
 *   gc_  Gift cards                  (class-gift-card.php)
 *
 * Every feature is off until it is switched on in Imagint Addons > WooCommerce > Sales tools, and a
 * site that never opens that tab changes nothing. This class only knows the keys, what they start
 * as and how a value is cleaned; the features read them with Imagint_Shop_Tools::get().
 *
 * Settings are cleaned on the way in, so a feature can trust what it reads: switches are 'yes' or
 * 'no', numbers are inside their range, choices are one of the known values and text is cut to its
 * length.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Shop_Tools {

	/** Option holding every setting. */
	const OPTION = 'imagint_shop_tools';

	/** Admin form: nonce action and admin-post action. */
	const NONCE  = 'imagint_shop_tools_save';
	const ACTION = 'imagint_shop_tools_save';

	/** The features, for the admin screen and for is_on(): key => prefix. */
	public static function features() {
		return array(
			'preorder' => 'po_',
			'delivery' => 'dd_',
			'recovery' => 'ac_',
			'quote'    => 'qt_',
			'social'   => 'sn_',
			'giftcard' => 'gc_',
		);
	}

	/** Every setting and what it starts as. */
	public static function defaults() {
		return array(
			// Pre-order and coming soon.
			'po_enabled'         => 'no',
			'po_button'          => 'Pre-order now',
			'po_badge'           => 'Pre-order',
			'po_note'            => 'Ships on {date}',
			'po_note_nodate'     => 'Ships as soon as it is in stock',
			'cs_badge'           => 'Coming soon',
			'cs_note'            => 'Available from {date}',
			'cs_note_nodate'     => 'Coming soon',
			'cs_hide_price'      => 'no',

			// Delivery date and time slot.
			'dd_enabled'         => 'no',
			'dd_required'        => 'yes',
			'dd_label'           => 'Delivery date',
			'dd_time_label'      => 'Time slot',
			'dd_days'            => 14,
			'dd_lead'            => 1,
			'dd_cutoff'          => '',
			'dd_weekdays'        => '1,2,3,4,5,6',
			'dd_blackout'        => '',
			'dd_slots'           => '',
			'dd_capacity'        => 0,
			'dd_physical'        => 'yes',

			// Abandoned cart recovery.
			'ac_enabled'         => 'no',
			'ac_guests'          => 'yes',
			'ac_wait'            => 60,
			'ac_emails'          => 2,
			'ac_delay2'          => 24,
			'ac_delay3'          => 72,
			'ac_from_name'       => '',
			'ac_from_email'      => '',
			'ac_subject1'        => 'You left something in your cart',
			'ac_subject2'        => 'Still thinking it over?',
			'ac_subject3'        => 'Last chance for your cart',
			'ac_body1'           => "Hi {name},\n\nYou left these in your cart at {shop_name}:\n\n{cart_items}\n\nYour cart is saved. Pick up where you left off:\n{recover_link}",
			'ac_body2'           => "Hi {name},\n\nYour cart at {shop_name} is still waiting:\n\n{cart_items}\n\n{recover_link}",
			'ac_body3'           => "Hi {name},\n\nThis is the last reminder about your cart at {shop_name}:\n\n{cart_items}\n\n{recover_link}",
			'ac_coupon'          => 'no',
			'ac_coupon_percent'  => 10,
			'ac_coupon_days'     => 7,
			'ac_coupon_from'     => 2,
			'ac_keep_days'       => 60,

			// Request a quote.
			'qt_enabled'         => 'no',
			'qt_product_button'  => 'yes',
			'qt_cart_button'     => 'yes',
			'qt_label'           => 'Request a quote',
			'qt_phone'           => 'yes',
			'qt_company'         => 'no',
			'qt_notify'          => '',
			'qt_copy'            => 'yes',
			'qt_success'         => 'Thank you! We have your request and will get back to you soon.',
			'qt_hide_price'      => 'yes',

			// Sales notifications.
			'sn_enabled'         => 'no',
			'sn_days'            => 7,
			'sn_max'             => 8,
			'sn_min'             => 1,
			'sn_who'             => 'city',
			'sn_text'            => '{who} bought {product}',
			'sn_position'        => 'bottom-left',
			'sn_delay'           => 5,
			'sn_duration'        => 6,
			'sn_gap'             => 10,
			'sn_hide_checkout'   => 'yes',
			'sn_hide_mobile'     => 'no',
			'sn_link'            => 'yes',

			// Gift cards.
			'gc_enabled'         => 'no',
			'gc_prefix'          => 'GC',
			'gc_expiry_days'     => 0,
			'gc_issue_on'        => 'completed',
			'gc_message'         => 'yes',
			'gc_from_name'       => '',
			'gc_from_email'      => '',
			'gc_subject'         => 'Your {shop_name} gift card',
			'gc_body'            => "Hi {recipient},\n\n{sender} sent you a gift card for {shop_name}.\n\n{message}\n\nCode: {code}\nValue: {amount}\n\nUse the code at the cart. It works like a coupon, and what you do not spend stays on the card.",
		);
	}

	/** Every setting, saved values over the defaults. */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? array_intersect_key( $saved, self::defaults() ) : array() );
	}

	/** One setting. */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : '';
	}

	/** One number setting, kept between $min and $max. */
	public static function number( $key, $min, $max ) {
		return max( $min, min( $max, (int) self::get( $key ) ) );
	}

	/** Is a feature switched on? WooCommerce must be there too. */
	public static function is_on( $feature ) {
		$features = self::features();
		if ( ! isset( $features[ $feature ] ) || ! class_exists( 'WooCommerce' ) ) {
			return false;
		}
		return 'yes' === self::get( $features[ $feature ] . 'enabled' );
	}

	/* ---------------------------------------------------------------
	 * Cleaning
	 * ------------------------------------------------------------- */

	/** Setting => how it is cleaned: switch | int:min:max | text:max | lines:max | pick:a,b | html:max | email | weekdays | hour. */
	private static function rules() {
		return array(
			'po_enabled'        => 'switch',
			'po_button'         => 'text:40',
			'po_badge'          => 'text:30',
			'po_note'           => 'text:120',
			'po_note_nodate'    => 'text:120',
			'cs_badge'          => 'text:30',
			'cs_note'           => 'text:120',
			'cs_note_nodate'    => 'text:120',
			'cs_hide_price'     => 'switch',

			'dd_enabled'        => 'switch',
			'dd_required'       => 'switch',
			'dd_label'          => 'text:60',
			'dd_time_label'     => 'text:60',
			'dd_days'           => 'int:1:60',
			'dd_lead'           => 'int:0:30',
			'dd_cutoff'         => 'hour',
			'dd_weekdays'       => 'weekdays',
			'dd_blackout'       => 'lines:2000',
			'dd_slots'          => 'lines:1000',
			'dd_capacity'       => 'int:0:10000',
			'dd_physical'       => 'switch',

			'ac_enabled'        => 'switch',
			'ac_guests'         => 'switch',
			'ac_wait'           => 'int:15:1440',
			'ac_emails'         => 'int:1:3',
			'ac_delay2'         => 'int:1:720',
			'ac_delay3'         => 'int:1:720',
			'ac_from_name'      => 'text:80',
			'ac_from_email'     => 'email',
			'ac_subject1'       => 'text:150',
			'ac_subject2'       => 'text:150',
			'ac_subject3'       => 'text:150',
			'ac_body1'          => 'lines:3000',
			'ac_body2'          => 'lines:3000',
			'ac_body3'          => 'lines:3000',
			'ac_coupon'         => 'switch',
			'ac_coupon_percent' => 'int:1:90',
			'ac_coupon_days'    => 'int:1:90',
			'ac_coupon_from'    => 'int:1:3',
			'ac_keep_days'      => 'int:7:730',

			'qt_enabled'        => 'switch',
			'qt_product_button' => 'switch',
			'qt_cart_button'    => 'switch',
			'qt_label'          => 'text:40',
			'qt_phone'          => 'switch',
			'qt_company'        => 'switch',
			'qt_notify'         => 'email',
			'qt_copy'           => 'switch',
			'qt_success'        => 'text:300',
			'qt_hide_price'     => 'switch',

			'sn_enabled'        => 'switch',
			'sn_days'           => 'int:1:30',
			'sn_max'            => 'int:1:20',
			'sn_min'            => 'int:1:10',
			'sn_who'            => 'pick:city,first_name,someone',
			'sn_text'           => 'text:120',
			'sn_position'       => 'pick:bottom-left,bottom-right,top-left,top-right',
			'sn_delay'          => 'int:0:60',
			'sn_duration'       => 'int:2:30',
			'sn_gap'            => 'int:2:120',
			'sn_hide_checkout'  => 'switch',
			'sn_hide_mobile'    => 'switch',
			'sn_link'           => 'switch',

			'gc_enabled'        => 'switch',
			'gc_prefix'         => 'code:6',
			'gc_expiry_days'    => 'int:0:3650',
			'gc_issue_on'       => 'pick:completed,processing',
			'gc_message'        => 'switch',
			'gc_from_name'      => 'text:80',
			'gc_from_email'     => 'email',
			'gc_subject'        => 'text:150',
			'gc_body'           => 'lines:3000',
		);
	}

	/**
	 * Cleans one value by its rule.
	 *
	 * @param string $rule  Rule from rules().
	 * @param mixed  $value Raw value (a form field, or whatever an import held).
	 * @param mixed  $fallback What the setting starts as; used when the value does not fit.
	 * @return mixed
	 */
	public static function clean_value( $rule, $value, $fallback ) {
		$parts = explode( ':', $rule );
		$kind  = $parts[0];

		if ( is_array( $value ) || is_object( $value ) ) {
			return $fallback;
		}
		$value = is_bool( $value ) ? ( $value ? 'yes' : 'no' ) : (string) $value;

		switch ( $kind ) {
			case 'switch':
				return in_array( strtolower( trim( $value ) ), array( 'yes', '1', 'true', 'on' ), true ) ? 'yes' : 'no';

			case 'int':
				if ( ! is_numeric( $value ) ) {
					return $fallback;
				}
				return max( (int) $parts[1], min( (int) $parts[2], (int) $value ) );

			case 'hour':
				if ( '' === trim( $value ) ) {
					return '';
				}
				return is_numeric( $value ) ? (string) max( 0, min( 23, (int) $value ) ) : '';

			case 'text':
				return self::cut( sanitize_text_field( $value ), (int) $parts[1] );

			case 'lines':
				return self::cut( trim( str_replace( "\r", '', sanitize_textarea_field( $value ) ) ), (int) $parts[1] );

			case 'pick':
				return in_array( $value, explode( ',', $parts[1] ), true ) ? $value : $fallback;

			case 'email':
				$value = trim( $value );
				return '' === $value ? '' : ( is_email( $value ) ? sanitize_email( $value ) : $fallback );

			case 'code':
				// Letters and digits only (a gift card code prefix), upper case.
				return substr( strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $value ) ), 0, (int) $parts[1] );

			case 'weekdays':
				$days = array_unique( array_filter( array_map( 'trim', explode( ',', $value ) ), 'is_numeric' ) );
				$days = array_values( array_filter( array_map( 'intval', $days ), function ( $d ) {
					return $d >= 0 && $d <= 6;
				} ) );
				sort( $days );
				return $days ? implode( ',', $days ) : $fallback;
		}

		return $fallback;
	}

	private static function cut( $text, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/**
	 * Cleans a whole form (or an import). A switch that is missing from a form is "no" (an unticked box
	 * sends nothing); every other missing setting keeps what it is now.
	 *
	 * @param array $raw      Posted values.
	 * @param array $current  Settings to keep for anything not posted.
	 * @param bool  $is_form  True for the admin form (a missing switch means unticked).
	 */
	public static function clean( array $raw, array $current = array(), $is_form = true ) {
		$defaults = self::defaults();
		$out      = array_merge( $defaults, array_intersect_key( $current, $defaults ) );

		foreach ( self::rules() as $key => $rule ) {
			if ( ! array_key_exists( $key, $raw ) ) {
				if ( $is_form && 0 === strpos( $rule, 'switch' ) ) {
					$out[ $key ] = 'no';
				}
				continue;
			}
			$out[ $key ] = self::clean_value( $rule, $raw[ $key ], $defaults[ $key ] );
		}

		return $out;
	}

	/* ---------------------------------------------------------------
	 * Admin form
	 * ------------------------------------------------------------- */

	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_save' ) );
		}
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE );

		$raw = isset( $_POST['st'] ) && is_array( $_POST['st'] ) ? wp_unslash( $_POST['st'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean() cleans every value.
		update_option( self::OPTION, self::clean( $raw, self::all(), true ) );

		wp_safe_redirect( Imagint_Woo_Settings::page_url( array( 'tab' => 'sales-tools', 'st_saved' => '1' ) ) );
		exit;
	}
}

/**
 * The small stylesheet shared by the shop tools (badges, the delivery and gift card fields, the
 * notice box). Enqueued by a feature that is switched on, so a site that uses none loads nothing.
 */
class Imagint_Shop_Assets {

	const STYLE = 'imagint-shop-tools';

	public static function enqueue() {
		if ( is_admin() ) {
			return;
		}
		wp_enqueue_style( self::STYLE, Assets_Loader::url( 'assets/shop-tools/shop-tools.css' ), array(), Assets_Loader::version( 'assets/shop-tools/shop-tools.css' ) );
	}
}
