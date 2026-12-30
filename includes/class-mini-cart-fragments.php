<?php
/**
 * Mini Cart fragments
 *
 * Keeps the item count and total of the WooCommerce Mini Cart widget fresh
 * when the cart changes (product added or removed) without a page reload.
 * It lives outside the widget class because WooCommerce asks for fragments in
 * a background request, where Elementor's widget classes may not be loaded.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Mini_Cart_Fragments {

	public static function init() {
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );
	}

	/**
	 * Count badge markup. Used by the widget and the fragment so both match.
	 */
	public static function count_html() {
		$count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
		return '<span class="imagint-mc__count' . ( 0 === $count ? ' is-empty' : '' ) . '" data-count="' . esc_attr( $count ) . '">' . esc_html( $count ) . '</span>';
	}

	/**
	 * Cart total markup. Used by the widget and the fragment.
	 */
	public static function total_html() {
		$total = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_subtotal() : '';
		return '<span class="imagint-mc__total">' . wp_kses_post( $total ) . '</span>';
	}

	/**
	 * Cart numbers the free-shipping progress bar needs, as plain numbers.
	 *
	 * @return array {subtotal, net, auto, count, needs, coupon}
	 */
	public static function fs_values() {
		$out = array(
			'subtotal' => 0.0,
			'net'      => 0.0,
			'auto'     => 0.0,
			'count'    => 0,
			'needs'    => true,
			'coupon'   => false,
		);
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $out;
		}
		$cart = WC()->cart;

		$subtotal = (float) $cart->get_displayed_subtotal();
		$discount = (float) $cart->get_discount_total();
		if ( 'incl' === get_option( 'woocommerce_tax_display_cart' ) ) {
			$discount += (float) $cart->get_discount_tax();
		}

		$out['subtotal'] = max( 0, $subtotal );
		$out['net']      = max( 0, $subtotal - $discount );
		$out['count']    = (int) $cart->get_cart_contents_count();
		$out['needs']    = (bool) $cart->needs_shipping();
		$out['auto']     = self::auto_threshold();

		// A coupon that gives free shipping unlocks it whatever the cart total is.
		foreach ( $cart->get_coupons() as $coupon ) {
			if ( is_object( $coupon ) && method_exists( $coupon, 'get_free_shipping' ) && $coupon->get_free_shipping() ) {
				$out['coupon'] = true;
				break;
			}
		}
		return $out;
	}

	/**
	 * Minimum order amount of the Free Shipping method that applies to this
	 * customer's shipping zone. 0 when there is none (or it has no minimum).
	 */
	public static function auto_threshold() {
		if ( ! class_exists( 'WC_Shipping_Zones' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return 0.0;
		}
		$packages = WC()->cart->get_shipping_packages();
		$package  = is_array( $packages ) ? reset( $packages ) : false;
		if ( ! $package ) {
			return 0.0;
		}
		$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
		if ( ! $zone ) {
			return 0.0;
		}
		$best = 0.0;
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( 'free_shipping' !== $method->id ) {
				continue;
			}
			if ( ! in_array( $method->get_option( 'requires' ), array( 'min_amount', 'either', 'both' ), true ) ) {
				continue;
			}
			$min = (float) $method->get_option( 'min_amount' );
			if ( $min > 0 && ( 0.0 === $best || $min < $best ) ) {
				$best = $min;
			}
		}
		return $best;
	}

	/**
	 * Hidden element that carries the cart numbers for the progress bar.
	 * The fragment replaces it, and the widget script redraws the bar from it.
	 */
	public static function fs_data_html() {
		$v = self::fs_values();
		return '<span class="imagint-mc__fs-data" hidden'
			. ' data-subtotal="' . esc_attr( $v['subtotal'] ) . '"'
			. ' data-net="' . esc_attr( $v['net'] ) . '"'
			. ' data-auto="' . esc_attr( $v['auto'] ) . '"'
			. ' data-count="' . esc_attr( $v['count'] ) . '"'
			. ' data-needs="' . ( $v['needs'] ? '1' : '0' ) . '"'
			. ' data-coupon="' . ( $v['coupon'] ? '1' : '0' ) . '"></span>';
	}

	/**
	 * @param array $fragments Selector => HTML.
	 * @return array
	 */
	public static function fragments( $fragments ) {
		$fragments['span.imagint-mc__count']   = self::count_html();
		$fragments['span.imagint-mc__total']   = self::total_html();
		$fragments['span.imagint-mc__fs-data'] = self::fs_data_html();
		return $fragments;
	}
}
