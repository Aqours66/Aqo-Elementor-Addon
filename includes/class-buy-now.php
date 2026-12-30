<?php
/**
 * Buy Now
 *
 * The "Buy now" button of the WooCommerce Add to Cart widget adds the product to the cart in the
 * normal WooCommerce way and then sends the visitor straight to the checkout (or the cart).
 *
 * The button only adds `imagint_buy_now=1` (checkout) or `imagint_buy_now=2` (cart) to the
 * add-to-cart request. The address to go to is always worked out here, from WooCommerce's own
 * pages, so the request can never send a visitor to another site.
 *
 * WooCommerce only asks for a redirect after a normal (non-AJAX) add-to-cart request that worked.
 * When the add fails (out of stock, missing options) the visitor stays on the page and sees
 * WooCommerce's message.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Buy_Now {

	const PARAM = 'imagint_buy_now';

	/** Where the button sends the visitor. 1 = checkout, 2 = cart. */
	const GO_CHECKOUT = '1';
	const GO_CART     = '2';

	public static function init() {
		add_filter( 'woocommerce_add_to_cart_redirect', array( __CLASS__, 'redirect' ), 99 );
	}

	/** What a request asks for: '' (not a Buy now request), '1' or '2'. */
	public static function requested() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- WooCommerce's own add-to-cart request carries no nonce either; this only picks between two fixed pages.
		if ( ! isset( $_REQUEST[ self::PARAM ] ) ) {
			return '';
		}
		$value = sanitize_key( wp_unslash( $_REQUEST[ self::PARAM ] ) );
		// phpcs:enable
		return in_array( $value, array( self::GO_CHECKOUT, self::GO_CART ), true ) ? $value : '';
	}

	/** Address for a choice (never taken from the request). */
	public static function url_for( $go ) {
		if ( ! function_exists( 'wc_get_checkout_url' ) || ! function_exists( 'wc_get_cart_url' ) ) {
			return '';
		}
		return self::GO_CART === (string) $go ? wc_get_cart_url() : wc_get_checkout_url();
	}

	/** woocommerce_add_to_cart_redirect: send a Buy now request to the checkout or the cart. */
	public static function redirect( $url ) {
		$go = self::requested();
		if ( '' === $go ) {
			return $url;
		}
		$target = self::url_for( $go );
		return '' !== $target ? $target : $url;
	}
}
