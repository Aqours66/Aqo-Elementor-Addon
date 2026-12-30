<?php
/**
 * Pre-order and Coming soon (WooCommerce)
 *
 * Two modes, chosen on each product (Product data > General):
 *
 *  - Pre-order: the product can be bought even when it is out of stock. The button says "Pre-order
 *    now", a badge and a line ("Ships on 12 January") show on the product and in the shop, and the
 *    line is kept with the cart item and the order item, so the customer and the shop both see it.
 *  - Coming soon: the product cannot be bought yet. The button and (when the setting says so) the
 *    price are replaced by "Coming soon" and the date.
 *
 * Both can have a release date. From the start of that day, in the shop's time zone, the product is
 * an ordinary product again and WooCommerce's own stock settings apply, so nothing has to be
 * switched off by hand. Without a date the mode lasts until it is changed.
 *
 * Product meta:
 *   _imagint_sale_mode     '' | preorder | coming_soon
 *   _imagint_release_date  YYYY-MM-DD (empty for none)
 * Order meta:
 *   _imagint_preorder      yes when the order has a pre-order item
 *
 * Settings (Imagint Addons > WooCommerce > Sales tools): po_* and cs_* in Imagint_Shop_Tools.
 *
 * Filters:
 *   imagint_preorder_status ( string $status, WC_Product $product )  none | preorder | coming_soon
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Preorder {

	const META_MODE  = '_imagint_sale_mode';
	const META_DATE  = '_imagint_release_date';
	const META_ORDER = '_imagint_preorder';

	const MODE_PREORDER    = 'preorder';
	const MODE_COMING_SOON = 'coming_soon';

	public static function init() {
		if ( ! Imagint_Shop_Tools::is_on( 'preorder' ) ) {
			return;
		}

		// Product screen.
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'print_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_fields' ) );

		// Buying rules.
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'is_purchasable' ), 20, 2 );
		add_filter( 'woocommerce_product_is_in_stock', array( __CLASS__, 'is_in_stock' ), 20, 2 );
		add_filter( 'woocommerce_product_backorders_allowed', array( __CLASS__, 'backorders_allowed' ), 20, 3 );

		// What the shopper sees.
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( __CLASS__, 'button_text' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( __CLASS__, 'button_text' ), 20, 2 );
		add_filter( 'woocommerce_get_availability', array( __CLASS__, 'availability' ), 20, 2 );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 20, 2 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'print_badge' ), 12 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'print_badge' ), 4 );

		// Cart and order.
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'cart_item_data' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_item_meta' ), 20, 3 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_order_meta' ), 20 );

		add_action( 'wp_enqueue_scripts', array( 'Imagint_Shop_Assets', 'enqueue' ) );
	}

	/* ---------------------------------------------------------------
	 * The rules (no WordPress needed)
	 * ------------------------------------------------------------- */

	/** A real YYYY-MM-DD date, or an empty string. */
	public static function clean_date( $raw ) {
		$raw = trim( (string) $raw );
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return '';
		}
		return $raw;
	}

	public static function clean_mode( $raw ) {
		return in_array( $raw, array( self::MODE_PREORDER, self::MODE_COMING_SOON ), true ) ? $raw : '';
	}

	/**
	 * What a product is right now.
	 *
	 * @param string $mode  Saved mode.
	 * @param string $date  Saved release date (YYYY-MM-DD) or ''.
	 * @param string $today Today's date in the shop's time zone (YYYY-MM-DD).
	 * @return string none | preorder | coming_soon
	 */
	public static function status( $mode, $date, $today ) {
		$mode = self::clean_mode( $mode );
		$date = self::clean_date( $date );
		if ( '' === $mode ) {
			return 'none';
		}
		// The release day itself is already "released".
		if ( '' !== $date && $date <= $today ) {
			return 'none';
		}
		return $mode;
	}

	/** Fills {date} in a note. With no date the "no date" text is used. */
	public static function note( $template, $template_nodate, $date_text ) {
		if ( '' === $date_text ) {
			return $template_nodate;
		}
		return str_replace( '{date}', $date_text, $template );
	}

	/* ---------------------------------------------------------------
	 * A product
	 * ------------------------------------------------------------- */

	private static function today() {
		return function_exists( 'wp_date' ) ? wp_date( 'Y-m-d' ) : gmdate( 'Y-m-d' );
	}

	/** The product the meta lives on: a variation uses its parent. */
	private static function source( $product ) {
		if ( $product && $product->is_type( 'variation' ) && $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );
			return $parent ? $parent : $product;
		}
		return $product;
	}

	/** none | preorder | coming_soon for a WC_Product. */
	public static function product_status( $product ) {
		if ( ! $product ) {
			return 'none';
		}
		$src    = self::source( $product );
		$status = self::status( (string) $src->get_meta( self::META_MODE ), (string) $src->get_meta( self::META_DATE ), self::today() );

		$status = apply_filters( 'imagint_preorder_status', $status, $product );
		return in_array( $status, array( 'none', 'preorder', 'coming_soon' ), true ) ? $status : 'none';
	}

	/** The release date of a product as text in the shop's date format, or ''. */
	public static function product_date_text( $product ) {
		$src  = self::source( $product );
		$date = self::clean_date( (string) $src->get_meta( self::META_DATE ) );
		if ( '' === $date ) {
			return '';
		}
		return date_i18n( get_option( 'date_format' ), strtotime( $date . ' 12:00:00' ) );
	}

	/** The line shown for a product ("Ships on 12 January"). */
	public static function product_note( $product ) {
		$status = self::product_status( $product );
		$date   = self::product_date_text( $product );
		if ( 'preorder' === $status ) {
			return self::note( (string) Imagint_Shop_Tools::get( 'po_note' ), (string) Imagint_Shop_Tools::get( 'po_note_nodate' ), $date );
		}
		if ( 'coming_soon' === $status ) {
			return self::note( (string) Imagint_Shop_Tools::get( 'cs_note' ), (string) Imagint_Shop_Tools::get( 'cs_note_nodate' ), $date );
		}
		return '';
	}

	/** Does an order hold a pre-order item? */
	public static function order_has_preorder( $order ) {
		return 'yes' === $order->get_meta( self::META_ORDER );
	}

	/* ---------------------------------------------------------------
	 * Product screen
	 * ------------------------------------------------------------- */

	public static function print_fields() {
		echo '<div class="options_group show_if_simple show_if_variable show_if_external">';

		woocommerce_wp_select(
			array(
				'id'          => self::META_MODE,
				'label'       => __( 'Sale mode', 'elementor-addon' ),
				'description' => __( 'Pre-order: can be bought even when out of stock. Coming soon: cannot be bought yet.', 'elementor-addon' ),
				'desc_tip'    => true,
				'options'     => array(
					''                       => __( 'Normal', 'elementor-addon' ),
					self::MODE_PREORDER      => __( 'Pre-order', 'elementor-addon' ),
					self::MODE_COMING_SOON   => __( 'Coming soon', 'elementor-addon' ),
				),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_DATE,
				'label'       => __( 'Release date', 'elementor-addon' ),
				'type'        => 'date',
				'description' => __( 'From this day the product is a normal product again. Leave empty to keep the mode until you change it.', 'elementor-addon' ),
				'desc_tip'    => true,
			)
		);

		echo '</div>';
	}

	public static function save_fields( $post_id ) {
		// WooCommerce has already checked the nonce and the capability before this action runs.
		$mode = isset( $_POST[ self::META_MODE ] ) ? self::clean_mode( sanitize_text_field( wp_unslash( $_POST[ self::META_MODE ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$date = isset( $_POST[ self::META_DATE ] ) ? self::clean_date( sanitize_text_field( wp_unslash( $_POST[ self::META_DATE ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		$product->update_meta_data( self::META_MODE, $mode );
		$product->update_meta_data( self::META_DATE, $date );
		$product->save_meta_data();
	}

	/* ---------------------------------------------------------------
	 * Buying rules
	 * ------------------------------------------------------------- */

	public static function is_purchasable( $purchasable, $product ) {
		return 'coming_soon' === self::product_status( $product ) ? false : $purchasable;
	}

	public static function is_in_stock( $in_stock, $product ) {
		return 'preorder' === self::product_status( $product ) ? true : $in_stock;
	}

	public static function backorders_allowed( $allowed, $product_id, $product ) {
		return 'preorder' === self::product_status( $product ) ? true : $allowed;
	}

	/* ---------------------------------------------------------------
	 * What the shopper sees
	 * ------------------------------------------------------------- */

	public static function button_text( $text, $product ) {
		$status = self::product_status( $product );
		if ( 'preorder' === $status ) {
			return (string) Imagint_Shop_Tools::get( 'po_button' );
		}
		if ( 'coming_soon' === $status ) {
			return (string) Imagint_Shop_Tools::get( 'cs_badge' );
		}
		return $text;
	}

	public static function availability( $availability, $product ) {
		$status = self::product_status( $product );
		if ( 'none' === $status ) {
			return $availability;
		}
		return array(
			'availability' => self::product_note( $product ),
			'class'        => 'imagint-sale-mode imagint-sale-mode--' . str_replace( '_', '-', $status ),
		);
	}

	public static function price_html( $html, $product ) {
		if ( 'coming_soon' === self::product_status( $product ) && 'yes' === Imagint_Shop_Tools::get( 'cs_hide_price' ) ) {
			return '';
		}
		return $html;
	}

	public static function print_badge() {
		global $product;
		if ( ! $product ) {
			return;
		}
		$status = self::product_status( $product );
		if ( 'none' === $status ) {
			return;
		}
		$text = 'preorder' === $status ? (string) Imagint_Shop_Tools::get( 'po_badge' ) : (string) Imagint_Shop_Tools::get( 'cs_badge' );
		if ( '' === $text ) {
			return;
		}
		echo '<span class="imagint-st-badge imagint-st-badge--' . esc_attr( str_replace( '_', '-', $status ) ) . '">' . esc_html( $text ) . '</span>';
	}

	/* ---------------------------------------------------------------
	 * Cart and order
	 * ------------------------------------------------------------- */

	public static function cart_item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item['data'] ) || 'preorder' !== self::product_status( $cart_item['data'] ) ) {
			return $item_data;
		}
		$item_data[] = array(
			'key'   => (string) Imagint_Shop_Tools::get( 'po_badge' ),
			'value' => self::product_note( $cart_item['data'] ),
		);
		return $item_data;
	}

	public static function save_item_meta( $item, $cart_item_key, $values ) {
		if ( empty( $values['data'] ) || 'preorder' !== self::product_status( $values['data'] ) ) {
			return;
		}
		$item->add_meta_data( (string) Imagint_Shop_Tools::get( 'po_badge' ), self::product_note( $values['data'] ), true );
	}

	public static function save_order_meta( $order ) {
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product && 'preorder' === self::product_status( $product ) ) {
				$order->update_meta_data( self::META_ORDER, 'yes' );
				return;
			}
		}
	}
}
