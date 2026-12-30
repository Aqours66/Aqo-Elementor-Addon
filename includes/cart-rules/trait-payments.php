<?php
/**
 * Cart Rules: Storefront: hide payment methods (for example no Cash on delivery for a big order).
 *
 * Part of Imagint_Cart_Rules (includes/class-cart-rules.php), which uses this trait.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Cart_Rules_Payments {

	/** True while the payment rules are worked out, so another plugin asking for the gateways cannot loop back. */
	private static $paying = false;

	/**
	 * The gateway ids left after the "hide payment methods" rules that match the cart.
	 *
	 * "Hide": the listed methods are removed. "Only": everything else is removed, as long as at least one
	 * listed method is there. The customer is never left without a method.
	 *
	 * @param array $ids Gateway ids on offer.
	 * @param array $ctx From context().
	 * @return array
	 */
	private static function visible_payment_ids( array $ids, array $ctx ) {
		foreach ( self::rules_of_kind( 'pay' ) as $rule ) {
			if ( count( $ids ) < 2 || ! self::matches( $rule, $ctx ) ) {
				continue;
			}
			$listed = array_values( array_intersect( $ids, (array) $rule['hide_pay_methods'] ) );
			$others = array_values( array_diff( $ids, (array) $rule['hide_pay_methods'] ) );
			if ( 'only' === $rule['hide_pay_mode'] ) {
				$ids = $listed ? $listed : $ids;
			} else {
				$ids = $others ? $others : $ids;
			}
		}
		return $ids;
	}

	/**
	 * Take hidden payment methods away at checkout (classic and block checkout).
	 *
	 * @param array $gateways Available gateways keyed by id.
	 * @return array
	 */
	public static function hide_payment_methods( $gateways ) {
		if ( self::$paying || ! is_array( $gateways ) || count( $gateways ) < 2 || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $gateways;
		}
		// Paying for an existing order does not use the cart.
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
			return $gateways;
		}
		if ( ! self::rules_of_kind( 'pay' ) ) {
			return $gateways;
		}
		self::$paying = true;
		$ctx          = self::context();
		if ( $ctx && $ctx['qty'] > 0 ) {
			$keep     = self::visible_payment_ids( array_map( 'strval', array_keys( $gateways ) ), $ctx );
			$gateways = array_intersect_key( $gateways, array_flip( $keep ) );
		}
		self::$paying = false;
		return $gateways;
	}

	/**
	 * The picked method, or '' when the rules hide it for this cart, so a discount or cost for a method
	 * the customer can no longer use is not applied (it can still be remembered from before the cart grew).
	 */
	private static function usable_payment( $picked, array $ctx ) {
		if ( '' === $picked || ! self::rules_of_kind( 'pay' ) || ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return $picked;
		}
		$ids = array();
		foreach ( (array) WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
			if ( is_object( $gateway ) && 'yes' === $gateway->enabled ) {
				$ids[] = (string) $id;
			}
		}
		if ( ! in_array( $picked, $ids, true ) ) {
			return $picked;
		}
		return in_array( $picked, self::visible_payment_ids( $ids, $ctx ), true ) ? $picked : '';
	}
}
