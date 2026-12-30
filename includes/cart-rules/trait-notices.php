<?php
/**
 * Cart Rules: Storefront: "spend X more" reminder and the payment method refresh on the classic checkout.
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

trait Imagint_Cart_Rules_Notices {

	/** Classic checkout: refresh the totals when the customer picks another payment method, so a rule that depends on it shows at once. */
	public static function print_payment_refresh() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) || ! self::uses_payment() ) {
			return;
		}
		echo '<script>jQuery(function($){$(document.body).on("change","input[name=payment_method]",function(){$(document.body).trigger("update_checkout");});});</script>';
	}

	/** A line above the cart: "Add RM120.00 more to unlock: 10% off over RM500". Shows the closest rule (or the next cart total level) only. */
	public static function print_reminder() {
		if ( 'yes' !== self::get()['nudge'] ) {
			return;
		}
		$rules = self::active_rules();
		if ( ! $rules ) {
			return;
		}
		$ctx = self::context();
		if ( ! $ctx || $ctx['subtotal'] <= 0 ) {
			return;
		}

		$best  = null;
		$level = null;
		$gap   = 0.0;
		// No "spend more" promise for an offer that a "stop" rule is skipping right now.
		foreach ( self::without_stopped( $rules, $ctx ) as $rule ) {
			// An order bump is its own offer, not something to "spend more" for.
			if ( 'order_bump' === $rule['action'] ) {
				continue;
			}
			$rctx = self::scoped( $rule, $ctx );

			if ( 'cart_tiers' === $rule['action'] ) {
				// Cart total levels: aim for the next level above the cart.
				$total = self::total_for( $rule, $rctx );
				$next  = null;
				foreach ( self::parse_levels( $rule['levels'], 'percent' === $rule['level_type'] ) as $candidate ) {
					if ( $candidate[0] > $total + 0.00001 ) {
						$next = $candidate;
						break;
					}
				}
				if ( $next && self::matches( $rule, $rctx, true ) ) {
					$missing = $next[0] - $total;
					if ( null === $best || $missing < $gap ) {
						$best  = $rule;
						$level = $next;
						$gap   = $missing;
					}
				}
				continue;
			}

			if ( '' === $rule['min_subtotal'] || (float) $rule['min_subtotal'] <= 0 ) {
				continue;
			}
			$missing = (float) $rule['min_subtotal'] - self::total_for( $rule, $rctx );
			if ( $missing <= 0 || ! self::matches( $rule, $rctx, true ) ) {
				continue;
			}
			if ( null === $best || $missing < $gap ) {
				$best  = $rule;
				$level = null;
				$gap   = $missing;
			}
		}
		if ( ! $best ) {
			return;
		}

		$amount = wc_price( $gap );
		$worth  = $level ? self::level_worth( $best, $level ) : '';
		if ( '' !== $best['reminder'] ) {
			$text = str_replace( array( '{amount}', '{discount}' ), array( $amount, esc_html( $worth ) ), esc_html( $best['reminder'] ) );
		} elseif ( $level ) {
			/* translators: 1: amount still missing, 2: what the next level gives, like "10% off" */
			$text = sprintf( esc_html__( 'Add %1$s more to your cart to get %2$s', 'elementor-addon' ), $amount, esc_html( $worth ) );
		} else {
			/* translators: 1: amount still missing, 2: name of the rule */
			$text = sprintf( esc_html__( 'Add %1$s more to your cart to unlock: %2$s', 'elementor-addon' ), $amount, esc_html( self::label( $best ) ) );
		}
		wc_print_notice( wp_kses_post( $text ), 'notice' );
	}
}
