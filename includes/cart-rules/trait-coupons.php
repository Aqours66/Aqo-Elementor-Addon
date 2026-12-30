<?php
/**
 * Cart Rules: Coupon for the next order.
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

trait Imagint_Cart_Rules_Coupons {

	/** Guards against creating the same coupon twice inside one request. */
	private static $issuing = array();

	/** The rule id used in order meta and on the coupon. */
	private static function coupon_key( array $rule ) {
		return '' !== $rule['uid'] ? $rule['uid'] : substr( md5( $rule['name'] . '|' . $rule['coupon_type'] . '|' . $rule['coupon_amount'] . '|' . $rule['min_subtotal'] ), 0, 10 );
	}

	/** The coupon rules whose conditions match the cart right now. */
	private static function matching_coupon_rules( $order = null ) {
		$rules = self::rules_of_kind( 'coupon' );
		if ( ! $rules ) {
			return array();
		}
		$ctx = self::context();
		if ( ! $ctx || $ctx['qty'] <= 0 ) {
			return array();
		}
		// At checkout the order knows the payment method for certain.
		if ( $order && method_exists( $order, 'get_payment_method' ) && '' !== (string) $order->get_payment_method() ) {
			$ctx['payment'] = sanitize_key( (string) $order->get_payment_method() );
		}
		$out = array();
		foreach ( self::without_stopped( $rules, $ctx ) as $rule ) {
			if ( self::matches( $rule, $ctx ) ) {
				$out[] = $rule;
			}
		}
		return $out;
	}

	/** Short text of what the coupon is worth, like "10% off" or "RM20.00 off". */
	private static function coupon_worth( array $rule ) {
		$amount = (float) $rule['coupon_amount'];
		if ( 'percent' === $rule['coupon_type'] ) {
			/* translators: %s: percent */
			return sprintf( __( '%s%% off', 'elementor-addon' ), wc_format_localized_decimal( $amount ) );
		}
		/* translators: %s: formatted amount */
		return sprintf( __( '%s off', 'elementor-addon' ), wp_strip_all_tags( wc_price( $amount ) ) );
	}

	/**
	 * At checkout: save which coupon rules this order qualified for. The cart is still known here,
	 * so the same conditions as in the cart apply (total, products, place, who is buying...).
	 *
	 * @param WC_Order $order Order being created.
	 * @param array    $data  Checkout data (empty for the block checkout).
	 */
	public static function remember_coupon_rules( $order, $data = array() ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'update_meta_data' ) ) {
			return;
		}
		$hit = self::matching_coupon_rules( $order );
		if ( ! $hit ) {
			return;
		}
		$keep = array();
		foreach ( $hit as $rule ) {
			$keep[] = array(
				'key'    => self::coupon_key( $rule ),
				'name'   => self::label( $rule ),
				'type'   => $rule['coupon_type'],
				'amount' => $rule['coupon_amount'],
				'days'   => $rule['coupon_days'],
				'min'    => $rule['coupon_min'],
				'prefix' => $rule['coupon_prefix'],
				'when'   => $rule['coupon_when'],
				'email'  => ! empty( $rule['coupon_email'] ),
				'once'   => ! empty( $rule['coupon_once'] ),
			);
		}
		$order->update_meta_data( self::META_RULES, $keep );
	}

	/**
	 * When the order is paid (processing) or completed: create the coupons it earned. Runs once per
	 * rule and order, even if the status changes again.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function issue_coupons( $order_id ) {
		$order_id = (int) $order_id;
		if ( $order_id <= 0 || isset( self::$issuing[ $order_id ] ) || ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$earned = $order->get_meta( self::META_RULES );
		if ( ! is_array( $earned ) || ! $earned ) {
			return;
		}
		self::$issuing[ $order_id ] = true;

		$issued  = $order->get_meta( self::META_ISSUED );
		$issued  = is_array( $issued ) ? $issued : array();
		$status  = $order->get_status();
		$changed = false;

		foreach ( $earned as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['key'] ) || isset( $issued[ $rule['key'] ] ) ) {
				continue;
			}
			if ( 'completed' === $rule['when'] && 'completed' !== $status ) {
				continue;
			}
			$code = self::create_coupon( $rule, $order );
			// '-' marks a rule that was skipped on purpose (already given once to this customer), so it is not tried again.
			$issued[ $rule['key'] ] = '' !== $code ? $code : '-';
			$changed                = true;
			if ( '' !== $code ) {
				/* translators: 1: coupon code, 2: rule name */
				$order->add_order_note( sprintf( __( 'Coupon %1$s created for the customer (cart rule: %2$s).', 'elementor-addon' ), strtoupper( $code ), $rule['name'] ) );
			}
		}

		if ( $changed ) {
			$order->update_meta_data( self::META_ISSUED, $issued );
			$order->save();
		}
		unset( self::$issuing[ $order_id ] );
	}

	/**
	 * Create one WooCommerce coupon for an order.
	 *
	 * @param array    $rule  Saved copy of the rule (from the order).
	 * @param WC_Order $order The order.
	 * @return string The coupon code, or '' when none was created.
	 */
	private static function create_coupon( array $rule, $order ) {
		if ( ! class_exists( 'WC_Coupon' ) ) {
			return '';
		}
		$email = strtolower( trim( (string) $order->get_billing_email() ) );

		// "Only once per customer": skip when this customer already got a coupon from this rule.
		if ( ! empty( $rule['once'] ) && '' !== $email ) {
			$found = get_posts(
				array(
					'post_type'      => 'shop_coupon',
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_query'     => array(
						'relation' => 'AND',
						array( 'key' => '_imagint_rule_key', 'value' => (string) $rule['key'] ),
						array( 'key' => '_imagint_for_email', 'value' => $email ),
					),
				)
			);
			if ( $found ) {
				return '';
			}
		}

		$prefix = '' !== (string) $rule['prefix'] ? (string) $rule['prefix'] : 'THANKS';
		$code   = '';
		for ( $try = 0; $try < 10; $try++ ) {
			$candidate = strtolower( $prefix . '-' . wp_generate_password( 6, false, false ) );
			if ( ! wc_get_coupon_id_by_code( $candidate ) ) {
				$code = $candidate;
				break;
			}
		}
		if ( '' === $code ) {
			return '';
		}

		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_discount_type( 'fixed' === $rule['type'] ? 'fixed_cart' : 'percent' );
		$coupon->set_amount( (float) $rule['amount'] );
		$coupon->set_usage_limit( 1 );
		$coupon->set_usage_limit_per_user( 1 );
		if ( '' !== (string) $rule['min'] && (float) $rule['min'] > 0 ) {
			$coupon->set_minimum_amount( (float) $rule['min'] );
		}
		if ( (int) $rule['days'] > 0 ) {
			$coupon->set_date_expires( time() + (int) $rule['days'] * DAY_IN_SECONDS );
		}
		if ( ! empty( $rule['email'] ) && '' !== $email && is_email( $email ) ) {
			$coupon->set_email_restrictions( array( $email ) );
		}
		/* translators: 1: order number, 2: rule name */
		$coupon->set_description( sprintf( __( 'Created for order #%1$s by the cart rule: %2$s', 'elementor-addon' ), $order->get_order_number(), $rule['name'] ) );
		$coupon->update_meta_data( '_imagint_rule_key', (string) $rule['key'] );
		$coupon->update_meta_data( '_imagint_for_email', $email );
		$coupon->update_meta_data( '_imagint_for_order', (int) $order->get_id() );
		$coupon->save();

		return $coupon->get_id() ? $code : '';
	}

	/** The coupons an order has earned: list of array( code, text ). */
	private static function order_coupons( $order ) {
		$issued = $order->get_meta( self::META_ISSUED );
		$earned = $order->get_meta( self::META_RULES );
		$out    = array();
		if ( ! is_array( $issued ) || ! is_array( $earned ) ) {
			return $out;
		}
		foreach ( $earned as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['key'] ) || empty( $issued[ $rule['key'] ] ) || '-' === $issued[ $rule['key'] ] ) {
				continue;
			}
			$coupon = new WC_Coupon( $issued[ $rule['key'] ] );
			$line   = self::coupon_worth( array_merge( self::blank_rule(), array( 'coupon_type' => $rule['type'], 'coupon_amount' => $rule['amount'] ) ) );
			if ( '' !== (string) $rule['min'] && (float) $rule['min'] > 0 ) {
				/* translators: %s: minimum spend */
				$line .= ' ' . sprintf( __( '(minimum spend %s)', 'elementor-addon' ), wp_strip_all_tags( wc_price( (float) $rule['min'] ) ) );
			}
			if ( $coupon->get_id() && $coupon->get_date_expires() ) {
				/* translators: %s: date */
				$line .= ' ' . sprintf( __( 'Valid until %s.', 'elementor-addon' ), wc_format_datetime( $coupon->get_date_expires() ) );
			}
			$out[] = array( strtoupper( $issued[ $rule['key'] ] ), $line );
		}
		return $out;
	}

	/** Cart and checkout: tell the customer a coupon is coming. Follows the "spend X more" switch. */
	public static function print_coupon_promise() {
		if ( 'yes' !== self::get()['nudge'] ) {
			return;
		}
		foreach ( self::matching_coupon_rules() as $rule ) {
			$when = 'completed' === $rule['coupon_when'] ? __( 'once your order is completed', 'elementor-addon' ) : __( 'once your order is paid', 'elementor-addon' );
			/* translators: 1: coupon worth like "10% off", 2: when */
			wc_print_notice( esc_html( sprintf( __( 'You will get a coupon for %1$s on your next order %2$s.', 'elementor-addon' ), self::coupon_worth( $rule ), $when ) ), 'notice' );
		}
	}

	/** Thank you page: show the coupon, or say it is coming. */
	public static function print_order_coupons( $order_id ) {
		$order = $order_id && function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
		if ( ! $order ) {
			return;
		}
		$earned = $order->get_meta( self::META_RULES );
		if ( ! is_array( $earned ) || ! $earned ) {
			return;
		}
		$coupons = self::order_coupons( $order );
		if ( $coupons ) {
			echo '<div class="imagint-order-coupons" style="margin:1.5em 0;padding:1em 1.25em;border:2px dashed currentColor;border-radius:8px">';
			echo '<p style="margin:0 0 .5em"><strong>' . esc_html__( 'Your coupon for the next order', 'elementor-addon' ) . '</strong></p>';
			foreach ( $coupons as $c ) {
				echo '<p style="margin:.25em 0"><strong style="font-size:1.25em;letter-spacing:.05em">' . esc_html( $c[0] ) . '</strong><br>' . esc_html( $c[1] ) . '</p>';
			}
			echo '</div>';
			return;
		}
		// Nothing left to wait for (for example a once-per-customer coupon that was skipped): say nothing.
		$issued  = $order->get_meta( self::META_ISSUED );
		$issued  = is_array( $issued ) ? $issued : array();
		$waiting = false;
		foreach ( $earned as $rule ) {
			if ( is_array( $rule ) && ! empty( $rule['key'] ) && ! isset( $issued[ $rule['key'] ] ) ) {
				$waiting = true;
			}
		}
		if ( ! $waiting ) {
			return;
		}
		echo '<p class="imagint-order-coupons">' . esc_html__( 'You have earned a coupon for your next order. It will be sent to you once your order is paid or completed.', 'elementor-addon' ) . '</p>';
	}

	/** Customer emails: add the coupon under the order table. */
	public static function email_order_coupons( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		if ( $sent_to_admin || ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return;
		}
		$coupons = self::order_coupons( $order );
		if ( ! $coupons ) {
			return;
		}
		if ( $plain_text ) {
			echo "\n" . esc_html__( 'Your coupon for the next order', 'elementor-addon' ) . "\n";
			foreach ( $coupons as $c ) {
				echo esc_html( $c[0] . ' - ' . $c[1] ) . "\n";
			}
			return;
		}
		echo '<div style="margin:0 0 24px;padding:14px 18px;border:2px dashed #999"><p style="margin:0 0 6px"><strong>' . esc_html__( 'Your coupon for the next order', 'elementor-addon' ) . '</strong></p>';
		foreach ( $coupons as $c ) {
			echo '<p style="margin:4px 0"><strong style="font-size:18px;letter-spacing:1px">' . esc_html( $c[0] ) . '</strong><br>' . esc_html( $c[1] ) . '</p>';
		}
		echo '</div>';
	}
}
