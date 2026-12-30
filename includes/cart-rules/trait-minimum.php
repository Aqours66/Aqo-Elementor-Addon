<?php
/**
 * Cart Rules: Storefront: minimum order (block checkout).
 *
 * Part of Imagint_Cart_Rules (includes/class-cart-rules.php), which uses this trait.
 * The methods are the same ones the class always had, only moved here to keep the
 * big class easy to read. Constants and the $sim property stay in the class.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Cart_Rules_Minimum {

	/** The number of pieces as a sentence part, like "6 pieces". */
	private static function pieces_text( $count ) {
		/* translators: %d: number of pieces */
		return sprintf( _n( '%d piece', '%d pieces', (int) $count, 'elementor-addon' ), (int) $count );
	}

	/**
	 * Is the cart under the minimum of a "block checkout" rule? Only the minimum is looked at here: whether
	 * the rule is for this customer is decided by matches().
	 *
	 * The order value is what the customer sees as the cart subtotal (items only: no shipping, no fees, no free
	 * gifts), or, when the rule counts after discounts, that subtotal minus coupons and rule discounts.
	 *
	 * @param array $rule A block_minimum rule.
	 * @param array $ctx  From context().
	 * @return array fail (bool), by (amount|qty), min (float), message, current_text, min_text, missing_text.
	 */
	private static function block_status( array $rule, array $ctx ) {
		$by  = 'qty' === $rule['block_by'] ? 'qty' : 'amount';
		$min = (float) $rule['block_min'];

		if ( 'qty' === $by ) {
			$current      = (int) $ctx['qty'];
			$fail         = $current < (int) $min;
			$missing      = max( 0, (int) $min - $current );
			$current_text = self::pieces_text( $current );
			$min_text     = self::pieces_text( (int) $min );
			$missing_text = self::pieces_text( $missing );
		} else {
			$basis                = $rule;
			$basis['total_basis'] = 'after' === $rule['block_basis'] ? 'after' : 'before';
			$current              = self::total_for( $basis, $ctx );
			$fail                 = $current + 0.00001 < $min;
			$current_text         = self::plain_price( $current );
			$min_text             = self::plain_price( $min );
			$missing_text         = self::plain_price( max( 0.0, $min - $current ) );
		}

		$template = '' !== trim( (string) $rule['block_message'] ) ? (string) $rule['block_message'] : __( 'The minimum order is {minimum}. Add {missing} more to check out.', 'elementor-addon' );
		$message  = str_replace( array( '{minimum}', '{current}', '{missing}' ), array( $min_text, $current_text, $missing_text ), $template );

		return array(
			'fail'         => $fail,
			'by'           => $by,
			'min'          => $min,
			'message'      => $message,
			'current_text' => $current_text,
			'min_text'     => $min_text,
			'missing_text' => $missing_text,
		);
	}

	/**
	 * The minimums the current cart does not reach, for the customer in front of the shop. When several rules of
	 * the same kind (order value, or pieces) are not reached, only the biggest minimum is returned: a wholesale
	 * customer under RM500 is told about RM500 and not also about the general RM100.
	 *
	 * @param array|null $ctx From context(); null = read the cart.
	 * @return array[] Each: the block_status() fields plus 'rule'.
	 */
	private static function minimum_failures( $ctx = null ) {
		$rules = self::rules_of_kind( 'block' );
		if ( ! $rules ) {
			return array();
		}
		$ctx = null === $ctx ? self::context() : $ctx;
		if ( ! $ctx || (int) $ctx['qty'] <= 0 ) {
			return array();
		}
		$worst = array();
		foreach ( $rules as $rule ) {
			if ( ! self::matches( $rule, $ctx ) ) {
				continue;
			}
			$status = self::block_status( $rule, $ctx );
			if ( ! $status['fail'] ) {
				continue;
			}
			if ( ! isset( $worst[ $status['by'] ] ) || $status['min'] > $worst[ $status['by'] ]['min'] ) {
				$status['rule']          = $rule;
				$worst[ $status['by'] ] = $status;
			}
		}
		return array_values( $worst );
	}

	/** Is this request one of the Store API (block cart and checkout)? Those read their errors from woocommerce_store_api_cart_errors. */
	private static function is_store_api_request() {
		if ( function_exists( 'WC' ) && is_object( WC() ) && method_exists( WC(), 'is_store_api_request' ) ) {
			return (bool) WC()->is_store_api_request();
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only searched for a path part, never stored or printed.
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		return false !== strpos( $uri, 'wc/store' );
	}

	/**
	 * Classic cart and checkout: tell the customer why they cannot check out. WooCommerce runs this when the
	 * cart page, the checkout page and the order placing are loaded.
	 */
	public static function check_minimum_notice() {
		if ( self::is_store_api_request() || ! function_exists( 'wc_add_notice' ) ) {
			return;
		}
		foreach ( self::minimum_failures() as $fail ) {
			if ( function_exists( 'wc_has_notice' ) && wc_has_notice( $fail['message'], 'error' ) ) {
				continue;
			}
			wc_add_notice( $fail['message'], 'error' );
		}
	}

	/**
	 * Block cart and checkout: an error on the cart stops the order from being placed (also for the express
	 * payment buttons) and is shown to the customer.
	 *
	 * @param WP_Error $errors Cart errors collected by the Store API.
	 */
	public static function minimum_store_api_errors( $errors ) {
		if ( ! ( $errors instanceof WP_Error ) ) {
			return;
		}
		foreach ( self::minimum_failures() as $fail ) {
			$errors->add( 'imagint_cart_rules_minimum_' . $fail['by'], wp_strip_all_tags( $fail['message'] ) );
		}
	}

	/**
	 * Classic checkout: the order is not placed while a minimum is not reached.
	 *
	 * @param array    $data   Posted checkout data.
	 * @param WP_Error $errors Validation errors.
	 */
	public static function minimum_checkout_validation( $data, $errors ) {
		if ( ! ( $errors instanceof WP_Error ) ) {
			return;
		}
		foreach ( self::minimum_failures() as $fail ) {
			// The same sentence may already be a notice from check_minimum_notice().
			if ( in_array( $fail['message'], $errors->get_error_messages(), true ) || ( function_exists( 'wc_has_notice' ) && wc_has_notice( $fail['message'], 'error' ) ) ) {
				continue;
			}
			$errors->add( 'imagint_cart_rules_minimum_' . $fail['by'], $fail['message'] );
		}
	}

	/** Classic cart page: no "Proceed to checkout" button while a minimum is not reached. */
	public static function maybe_remove_checkout_button() {
		if ( self::minimum_failures() ) {
			remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
		}
	}

	/**
	 * Somebody who opens the checkout page directly (a bookmark, the back button) is sent back to the cart,
	 * where the message is shown. Turn it off with the imagint_cart_rules_minimum_redirect filter.
	 */
	public static function minimum_redirect() {
		if ( is_admin() || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		// Paying for an existing order and the thank you page do not use the cart.
		if ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'order-received' ) ) ) {
			return;
		}
		if ( ! apply_filters( 'imagint_cart_rules_minimum_redirect', true ) || ! self::minimum_failures() ) {
			return;
		}
		$cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '';
		if ( '' === $cart_url ) {
			return;
		}
		wp_safe_redirect( $cart_url );
		exit;
	}
}
