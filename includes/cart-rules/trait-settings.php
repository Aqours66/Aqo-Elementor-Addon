<?php
/**
 * Cart Rules: Rule data: defaults, reading the saved rules, cleaning a submitted rule, quantity and cart total levels.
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

trait Imagint_Cart_Rules_Settings {

	/** What a rule can do: key => array( label, kind, unit ). kind: discount, fee or shipping. unit: percent, money or none. */
	public static function actions() {
		return array(
			'discount_percent' => array( __( 'Give a discount (% off the cart)', 'elementor-addon' ), 'discount', 'percent' ),
			'discount_fixed'   => array( __( 'Give a discount (fixed amount off the cart)', 'elementor-addon' ), 'discount', 'money' ),
			'fee_fixed'        => array( __( 'Add a cost (fixed amount)', 'elementor-addon' ), 'fee', 'money' ),
			'bogo'             => array( __( 'Buy X get Y (cheapest items free or % off)', 'elementor-addon' ), 'discount', 'none' ),
			'fee_percent'      => array( __( 'Add a cost (% of the cart)', 'elementor-addon' ), 'fee', 'percent' ),
			'free_shipping'    => array( __( 'Make shipping free', 'elementor-addon' ), 'shipping', 'none' ),
			'shipping_add'     => array( __( 'Add a cost to shipping (fixed amount)', 'elementor-addon' ), 'shipping', 'money' ),
			'qty_tiers'        => array( __( 'Quantity discount per product (levels)', 'elementor-addon' ), 'discount', 'none' ),
			'cart_tiers'       => array( __( 'Cart total discount (levels: spend more, save more)', 'elementor-addon' ), 'discount', 'none' ),
			'free_gift'        => array( __( 'Free gift (a product added at 0)', 'elementor-addon' ), 'gift', 'none' ),
			'order_bump'       => array( __( 'Order bump (tick to add an offer at checkout)', 'elementor-addon' ), 'bump', 'none' ),
			'hide_shipping'    => array( __( 'Hide shipping methods', 'elementor-addon' ), 'hide', 'none' ),
			'hide_payment'     => array( __( 'Hide payment methods', 'elementor-addon' ), 'pay', 'none' ),
			'tax_exempt'       => array( __( 'Tax exempt (for certain user roles)', 'elementor-addon' ), 'tax', 'none' ),
			'coupon'           => array( __( 'Give a coupon for the next order', 'elementor-addon' ), 'coupon', 'none' ),
			'block_minimum'    => array( __( 'Block checkout under a minimum (order value or pieces)', 'elementor-addon' ), 'block', 'none' ),
		);
	}

	public static function defaults() {
		return array(
			'stack' => 'best',
			'nudge' => 'yes',
			'ver'   => 0,
			'rules' => array(),
		);
	}

	/** A blank rule (also used to fill in anything missing from a saved one). */
	public static function blank_rule() {
		return array(
			'enabled'      => true,
			'stop'         => false,
			'name'         => '',
			'action'       => 'discount_percent',
			'amount'       => '',
			'max_discount' => '',
			'taxable'      => false,
			'exclude_sale' => false,
			'bogo_buy'     => '2',
			'bogo_get'     => '1',
			'bogo_percent' => '100',
			'bogo_repeat'  => true,
			'scope'        => 'cart',
			'tiers'        => '',
			'tier_type'    => 'percent',
			'levels'       => '',
			'level_type'   => 'percent',
			'gift_product' => '',
			'gift_qty'     => '1',
			'bump_product' => '',
			'bump_price'   => '',
			'bump_text'    => '',
			'coupon_type'   => 'percent',
			'coupon_amount' => '',
			'coupon_days'   => '30',
			'coupon_min'    => '',
			'coupon_prefix' => 'THANKS',
			'coupon_when'   => 'paid',
			'coupon_email'  => true,
			'coupon_once'   => false,
			'uid'           => '',
			'block_by'      => 'amount',
			'block_min'     => '',
			'block_basis'   => 'before',
			'block_message' => '',
			'hide_mode'    => 'hide',
			'hide_methods' => array(),
			'ship_methods' => array(),
			'hide_pay_mode'    => 'hide',
			'hide_pay_methods' => array(),
			'min_subtotal' => '',
			'max_subtotal' => '',
			'total_basis'  => 'before',
			'meta_key'         => '',
			'meta_op'          => 'is',
			'meta_value'       => '',
			'hist_min_orders' => '',
			'hist_max_orders' => '',
			'hist_min_spent'  => '',
			'hist_max_spent'  => '',
			'cart_coupons'     => array(),
			'cart_coupon_mode' => 'with',
			'payment_methods'  => array(),
			'min_qty'      => '',
			'max_qty'      => '',
			'who'          => 'all',
			'roles'        => array(),
			'cats'         => array(),
			'products'     => array(),
			'tags'         => array(),
			'brands'       => array(),
			'attrs'        => array(),
			'ship_classes' => array(),
			'countries'    => array(),
			'states'       => '',
			'postcodes'    => '',
			'date_from'    => '',
			'date_to'      => '',
			'days'         => array(),
			'time_from'    => '',
			'time_to'      => '',
			'limit_total'    => '',
			'limit_customer' => '',
			'reminder'     => '',
		);
	}

	public static function get() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$data  = array_merge( self::defaults(), $saved );
		$rules = array();
		foreach ( (array) $data['rules'] as $rule ) {
			if ( is_array( $rule ) ) {
				$rules[] = array_merge( self::blank_rule(), $rule );
			}
		}
		$data['rules'] = $rules;
		return $data;
	}

	/**
	 * Why a rule does nothing. An empty string means it is switched on and complete enough to work.
	 * The codes: off, unknown, amount, tiers, gift, hide, coupon, tax. reason_text() turns a code into a sentence.
	 *
	 * @param array $rule The rule.
	 * @return string
	 */
	private static function inactive_reason( array $rule ) {
		if ( empty( $rule['enabled'] ) ) {
			return 'off';
		}
		$actions = self::actions();
		if ( ! isset( $actions[ $rule['action'] ] ) ) {
			return 'unknown';
		}
		if ( 'none' !== $actions[ $rule['action'] ][2] && (float) $rule['amount'] <= 0 ) {
			return 'amount';
		}
		// These need their own setting filled in, or they would do nothing (or too much).
		if ( 'qty_tiers' === $rule['action'] && ! self::parse_tiers( $rule['tiers'] ) ) {
			return 'tiers';
		}
		if ( 'cart_tiers' === $rule['action'] && ! self::parse_levels( $rule['levels'] ) ) {
			return 'levels';
		}
		if ( 'free_gift' === $rule['action'] && (int) $rule['gift_product'] <= 0 ) {
			return 'gift';
		}
		if ( 'order_bump' === $rule['action'] && (int) $rule['bump_product'] <= 0 ) {
			return 'bump';
		}
		if ( 'hide_shipping' === $rule['action'] && empty( $rule['hide_methods'] ) ) {
			return 'hide';
		}
		if ( 'hide_payment' === $rule['action'] && empty( $rule['hide_pay_methods'] ) ) {
			return 'hidepay';
		}
		if ( 'coupon' === $rule['action'] && (float) $rule['coupon_amount'] <= 0 ) {
			return 'coupon';
		}
		// A minimum of 0 would never block anything.
		if ( 'block_minimum' === $rule['action'] && (float) $rule['block_min'] <= 0 ) {
			return 'block';
		}
		// Never exempt everybody from tax by accident: roles are required.
		if ( 'tax_exempt' === $rule['action'] && ! self::has_customer_filter( $rule ) ) {
			return 'tax';
		}
		return '';
	}

	/** Does a rule name its customers (certain roles, or a user meta value)? A tax exempt rule needs this so nobody is exempted by mistake. */
	private static function has_customer_filter( array $rule ) {
		if ( 'roles' === $rule['who'] && ! empty( $rule['roles'] ) ) {
			return true;
		}
		if ( '' === $rule['meta_key'] ) {
			return false;
		}
		return 'not_empty' === $rule['meta_op'] || ( 'is' === $rule['meta_op'] && '' !== trim( $rule['meta_value'] ) );
	}

	/** A sentence for a code from inactive_reason(). */
	private static function reason_text( $code ) {
		switch ( $code ) {
			case 'off':
				return __( 'This rule is switched off.', 'elementor-addon' );
			case 'unknown':
				return __( 'This rule has an action that no longer exists.', 'elementor-addon' );
			case 'amount':
				return __( 'Not complete: it needs an amount above 0.', 'elementor-addon' );
			case 'tiers':
				return __( 'Not complete: it needs quantity levels, for example 3 = 5.', 'elementor-addon' );
			case 'levels':
				return __( 'Not complete: it needs cart total levels, for example 200 = 5.', 'elementor-addon' );
			case 'gift':
				return __( 'Not complete: it needs a gift product.', 'elementor-addon' );
			case 'bump':
				return __( 'Not complete: it needs a product to offer.', 'elementor-addon' );
			case 'hide':
				return __( 'Not complete: pick the shipping methods to hide or to show.', 'elementor-addon' );
			case 'hidepay':
				return __( 'Not complete: pick the payment methods to hide or to show.', 'elementor-addon' );
			case 'coupon':
				return __( 'Not complete: the coupon needs a value above 0.', 'elementor-addon' );
			case 'block':
				return __( 'Not complete: it needs a minimum above 0 (an order value or a number of pieces).', 'elementor-addon' );
			case 'tax':
				return __( 'Not complete: set "Who is buying" to certain user roles and pick the roles, or add a "User meta / customer group" condition with a value.', 'elementor-addon' );
		}
		return '';
	}

	/** Rules that are switched on and complete enough to do something. */
	private static function active_rules() {
		$out = array();
		foreach ( self::get()['rules'] as $i => $rule ) {
			if ( '' === self::inactive_reason( $rule ) ) {
				$out[ $i ] = $rule;
			}
		}
		return $out;
	}

	/** Active rules of one kind (discount, fee, shipping, gift, hide, tax). Keys are the rule positions. */
	private static function rules_of_kind( $kind ) {
		$actions = self::actions();
		$out     = array();
		foreach ( self::active_rules() as $i => $rule ) {
			if ( $kind === $actions[ $rule['action'] ][1] ) {
				$out[ $i ] = $rule;
			}
		}
		return $out;
	}

	private static function number( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $value ) {
			return '';
		}
		$value = str_replace( ',', '.', $value );
		if ( ! is_numeric( $value ) ) {
			return '';
		}
		return (string) max( 0, round( (float) $value, 4 ) );
	}

	private static function whole( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		return '' === $value || ! is_numeric( $value ) ? '' : (string) max( 0, (int) $value );
	}

	private static function date( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
	}

	/** A list of positive whole numbers (term or post IDs) from a submitted field. */
	private static function ids( array $raw, $key ) {
		$out = array();
		if ( isset( $raw[ $key ] ) ) {
			foreach ( (array) $raw[ $key ] as $value ) {
				$id = is_scalar( $value ) ? absint( $value ) : 0;
				if ( $id > 0 ) {
					$out[] = $id;
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Quantity levels from text: one level per line, "3 = 5" (3 or more pieces, value 5), also "3: 5" or "3+ 5%".
	 * Returns array( array( min_qty, value ), ... ) sorted by quantity; a repeated quantity keeps the last value.
	 *
	 * @param string $text        Text typed in the rule.
	 * @param bool   $cap_percent Keep each value at 100 or less (for a percent discount).
	 * @return array
	 */
	public static function parse_tiers( $text, $cap_percent = false ) {
		$out = array();
		foreach ( preg_split( '/[\r\n;]+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
			if ( ! preg_match( '/^\s*(\d+)\s*\+?\s*[=:>\s]\s*([0-9]+(?:[.,][0-9]+)?)\s*%?\s*$/', $line, $m ) ) {
				continue;
			}
			$qty   = (int) $m[1];
			$value = (float) str_replace( ',', '.', $m[2] );
			if ( $qty < 1 || $value <= 0 ) {
				continue;
			}
			if ( $cap_percent ) {
				$value = min( 100, $value );
			}
			$out[ $qty ] = round( $value, 4 );
		}
		ksort( $out );
		$tiers = array();
		foreach ( $out as $qty => $value ) {
			$tiers[] = array( (int) $qty, $value );
		}
		return $tiers;
	}

	/** A list of shipping method keys from a submitted field: "flat_rate" (a type), "flat_rate:5" (one method) or "__free". */
	private static function method_keys( array $raw, $key, $allow_free ) {
		$out = array();
		if ( isset( $raw[ $key ] ) ) {
			foreach ( (array) $raw[ $key ] as $value ) {
				$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
				if ( '__free' === $value ) {
					if ( $allow_free ) {
						$out[] = $value;
					}
				} elseif ( preg_match( '/^[a-z0-9_\-]+(:\d+)?$/', $value ) ) {
					$out[] = $value;
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/** Clean one submitted rule. Returns null for a row nobody filled in. */
	public static function clean_rule( $raw ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}
		$raw     = wp_unslash( $raw );
		$actions = self::actions();
		$rule    = self::blank_rule();

		$rule['enabled'] = ! empty( $raw['enabled'] );
		$rule['name']    = isset( $raw['name'] ) ? sanitize_text_field( $raw['name'] ) : '';
		$rule['action']  = isset( $raw['action'] ) && isset( $actions[ $raw['action'] ] ) ? $raw['action'] : 'discount_percent';

		$unit           = $actions[ $rule['action'] ][2];
		$rule['amount'] = 'none' === $unit ? '' : self::number( isset( $raw['amount'] ) ? $raw['amount'] : '' );
		if ( 'percent' === $unit && '' !== $rule['amount'] && (float) $rule['amount'] > 100 && 'discount' === $actions[ $rule['action'] ][1] ) {
			$rule['amount'] = '100';
		}
		$rule['max_discount'] = in_array( $rule['action'], array( 'discount_percent', 'cart_tiers' ), true ) ? self::number( isset( $raw['max_discount'] ) ? $raw['max_discount'] : '' ) : '';
		$rule['taxable']      = 'fee' === $actions[ $rule['action'] ][1] && ! empty( $raw['taxable'] );
		$rule['exclude_sale'] = 'discount' === $actions[ $rule['action'] ][1] && ! empty( $raw['exclude_sale'] );

		// Buy X get Y: at least 1 and 1; a blank or zero falls back to "buy 2 get 1"; 100% off = free.
		$buy                  = (int) self::whole( isset( $raw['bogo_buy'] ) ? $raw['bogo_buy'] : '' );
		$get                  = (int) self::whole( isset( $raw['bogo_get'] ) ? $raw['bogo_get'] : '' );
		$pct                  = self::number( isset( $raw['bogo_percent'] ) ? $raw['bogo_percent'] : '' );
		$rule['bogo_buy']     = (string) ( $buy > 0 ? $buy : 2 );
		$rule['bogo_get']     = (string) ( $get > 0 ? $get : 1 );
		$rule['bogo_percent'] = (string) ( '' === $pct || (float) $pct <= 0 ? 100 : min( 100, (float) $pct ) );
		$rule['bogo_repeat']  = ! empty( $raw['bogo_repeat'] );

		// Discount on the matching items only (percent and fixed discounts).
		$rule['scope'] = isset( $raw['scope'] ) && 'matching' === $raw['scope'] && in_array( $rule['action'], array( 'discount_percent', 'discount_fixed', 'cart_tiers' ), true ) ? 'matching' : 'cart';

		// Quantity levels.
		$rule['tier_type'] = isset( $raw['tier_type'] ) && 'fixed' === $raw['tier_type'] ? 'fixed' : 'percent';
		$rule['tiers']     = '';
		if ( 'qty_tiers' === $rule['action'] ) {
			$tiers = self::parse_tiers( isset( $raw['tiers'] ) && is_scalar( $raw['tiers'] ) ? (string) $raw['tiers'] : '', 'percent' === $rule['tier_type'] );
			$lines = array();
			foreach ( $tiers as $tier ) {
				$lines[] = $tier[0] . ' = ' . $tier[1];
			}
			$rule['tiers'] = implode( "\n", $lines );
		}

		// Cart total levels: one rule, several levels ("200 = 5", "500 = 10").
		$rule['level_type'] = isset( $raw['level_type'] ) && 'fixed' === $raw['level_type'] ? 'fixed' : 'percent';
		$rule['levels']     = '';
		if ( 'cart_tiers' === $rule['action'] ) {
			$lines = array();
			foreach ( self::parse_levels( isset( $raw['levels'] ) && is_scalar( $raw['levels'] ) ? (string) $raw['levels'] : '', 'percent' === $rule['level_type'] ) as $level ) {
				$lines[] = $level[0] . ' = ' . $level[1];
			}
			$rule['levels'] = implode( "\n", $lines );
		}

		// Free gift.
		$rule['gift_product'] = '';
		$rule['gift_qty']     = '1';
		if ( 'free_gift' === $rule['action'] ) {
			$gift                 = isset( $raw['gift_product'] ) && is_scalar( $raw['gift_product'] ) ? absint( $raw['gift_product'] ) : 0;
			$rule['gift_product'] = $gift > 0 ? (string) $gift : '';
			$gift_qty             = (int) self::whole( isset( $raw['gift_qty'] ) ? $raw['gift_qty'] : '' );
			$rule['gift_qty']     = (string) min( 20, max( 1, $gift_qty ) );
		}

		// Order bump. A blank price sells the product at its own price.
		$rule['bump_product'] = '';
		$rule['bump_price']   = '';
		$rule['bump_text']    = '';
		if ( 'order_bump' === $rule['action'] ) {
			$bump                 = isset( $raw['bump_product'] ) && is_scalar( $raw['bump_product'] ) ? absint( $raw['bump_product'] ) : 0;
			$rule['bump_product'] = $bump > 0 ? (string) $bump : '';
			$rule['bump_price']   = self::number( isset( $raw['bump_price'] ) ? $raw['bump_price'] : '' );
			$rule['bump_text']    = isset( $raw['bump_text'] ) ? sanitize_text_field( $raw['bump_text'] ) : '';
		}

		// Coupon for the next order.
		$rule['coupon_type']   = isset( $raw['coupon_type'] ) && 'fixed' === $raw['coupon_type'] ? 'fixed' : 'percent';
		$rule['coupon_amount'] = '';
		$rule['coupon_days']   = '30';
		$rule['coupon_min']    = '';
		$rule['coupon_prefix'] = 'THANKS';
		$rule['coupon_when']   = 'paid';
		$rule['coupon_email']  = true;
		$rule['coupon_once']   = false;
		if ( 'coupon' === $rule['action'] ) {
			$coupon_amount = self::number( isset( $raw['coupon_amount'] ) ? $raw['coupon_amount'] : '' );
			if ( 'percent' === $rule['coupon_type'] && '' !== $coupon_amount && (float) $coupon_amount > 100 ) {
				$coupon_amount = '100';
			}
			$rule['coupon_amount'] = $coupon_amount;
			$days                  = self::whole( isset( $raw['coupon_days'] ) ? $raw['coupon_days'] : '' );
			$rule['coupon_days']   = '' === $days ? '30' : (string) min( 3650, (int) $days );
			$rule['coupon_min']    = self::number( isset( $raw['coupon_min'] ) ? $raw['coupon_min'] : '' );
			$prefix                = isset( $raw['coupon_prefix'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $raw['coupon_prefix'] ) ) : '';
			$rule['coupon_prefix'] = '' === $prefix ? 'THANKS' : substr( $prefix, 0, 12 );
			$rule['coupon_when']   = isset( $raw['coupon_when'] ) && 'completed' === $raw['coupon_when'] ? 'completed' : 'paid';
			$rule['coupon_email']  = ! empty( $raw['coupon_email'] );
			$rule['coupon_once']   = ! empty( $raw['coupon_once'] );
		}

		// Skip the offers below this rule once it applies. A minimum order rule only blocks, so it has no switch.
		$rule['stop'] = ! in_array( $rule['action'], array( 'block_minimum', 'order_bump' ), true ) && ! empty( $raw['stop'] );

		// A stable id, so "only once per customer" keeps working after rules are moved or edited.
		$uid         = isset( $raw['uid'] ) && is_scalar( $raw['uid'] ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $raw['uid'] ) ) : '';
		$rule['uid'] = '' !== $uid ? substr( $uid, 0, 16 ) : strtolower( wp_generate_password( 10, false, false ) );

		// Hide shipping methods, or show only some.
		$rule['hide_mode']    = isset( $raw['hide_mode'] ) && 'only' === $raw['hide_mode'] ? 'only' : 'hide';
		$rule['hide_methods'] = 'hide_shipping' === $rule['action'] ? self::method_keys( $raw, 'hide_methods', true ) : array();

		// The shipping method the customer picked (not used by the hide rule, which has its own list).
		$rule['ship_methods'] = 'hide_shipping' === $rule['action'] ? array() : self::method_keys( $raw, 'ship_methods', false );

		$rule['min_subtotal'] = self::number( isset( $raw['min_subtotal'] ) ? $raw['min_subtotal'] : '' );
		$rule['max_subtotal'] = self::number( isset( $raw['max_subtotal'] ) ? $raw['max_subtotal'] : '' );
		// "after" = the cart total counts after coupons and other rules' discounts. The admin select sends "all" for the default.
		$rule['total_basis']  = isset( $raw['total_basis'] ) && 'after' === $raw['total_basis'] ? 'after' : 'before';
		// Minimum order (block checkout): counted in order value or in pieces, with the customer's own message.
		$is_block              = 'block_minimum' === $rule['action'];
		$rule['block_by']      = $is_block && isset( $raw['block_by'] ) && 'qty' === $raw['block_by'] ? 'qty' : 'amount';
		$block_raw             = isset( $raw['block_min'] ) ? $raw['block_min'] : '';
		$rule['block_min']     = $is_block ? ( 'qty' === $rule['block_by'] ? self::whole( $block_raw ) : self::number( $block_raw ) ) : '';
		$rule['block_basis']   = $is_block && 'amount' === $rule['block_by'] && isset( $raw['block_basis'] ) && 'after' === $raw['block_basis'] ? 'after' : 'before';
		$rule['block_message'] = $is_block && isset( $raw['block_message'] ) ? sanitize_text_field( (string) $raw['block_message'] ) : '';
		// Payment methods (gateway ids, like "bacs" or "cod").
		$gateways = array();
		if ( isset( $raw['payment_methods'] ) ) {
			foreach ( (array) $raw['payment_methods'] as $value ) {
				$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
				if ( '' !== $value && preg_match( '/^[a-z0-9_\-]+$/', $value ) ) {
					$gateways[] = $value;
				}
			}
		}
		$rule['payment_methods'] = array_slice( array_values( array_unique( $gateways ) ), 0, 30 );
		$rule['hide_pay_mode']    = isset( $raw['hide_pay_mode'] ) && 'only' === $raw['hide_pay_mode'] ? 'only' : 'hide';
		$rule['hide_pay_methods'] = array();
		if ( 'hide_payment' === $rule['action'] ) {
			$rule['hide_pay_methods'] = self::method_keys( $raw, 'hide_pay_methods', false );
			// The rule decides which methods can be picked, so it cannot also depend on the picked one.
			$rule['payment_methods'] = array();
		}

		// User meta / customer group: the user meta key, how to compare, and the value(s) (a comma separated list).
		$meta_key           = isset( $raw['meta_key'] ) && is_scalar( $raw['meta_key'] ) ? substr( preg_replace( '/[^A-Za-z0-9_\-:.]/', '', (string) $raw['meta_key'] ), 0, 100 ) : '';
		$meta_op            = isset( $raw['meta_op'] ) ? (string) $raw['meta_op'] : 'is';
		$rule['meta_key']   = $meta_key;
		$rule['meta_op']    = in_array( $meta_op, array( 'is', 'is_not', 'empty', 'not_empty' ), true ) ? $meta_op : 'is';
		$rule['meta_value'] = '' !== $meta_key && in_array( $rule['meta_op'], array( 'is', 'is_not' ), true ) && isset( $raw['meta_value'] ) && is_scalar( $raw['meta_value'] ) ? sanitize_text_field( (string) $raw['meta_value'] ) : '';

		// Customer history: previous orders (0 as the most = first order only) and lifetime spend. Blank = not checked.
		$rule['hist_min_orders'] = self::whole( isset( $raw['hist_min_orders'] ) ? $raw['hist_min_orders'] : '' );
		$rule['hist_max_orders'] = self::whole( isset( $raw['hist_max_orders'] ) ? $raw['hist_max_orders'] : '' );
		$rule['hist_min_spent']  = self::number( isset( $raw['hist_min_spent'] ) ? $raw['hist_min_spent'] : '' );
		$rule['hist_max_spent']  = self::number( isset( $raw['hist_max_spent'] ) ? $raw['hist_max_spent'] : '' );

		// Coupons used in the cart: codes (or "*" for any coupon), one rule applies only with them or never with them.
		$codes = array();
		$typed = isset( $raw['cart_coupons'] ) && is_scalar( $raw['cart_coupons'] ) ? (string) $raw['cart_coupons'] : '';
		foreach ( preg_split( '/[\s,;]+/', $typed, -1, PREG_SPLIT_NO_EMPTY ) as $code ) {
			$code = '*' === $code ? '*' : ( function_exists( 'wc_format_coupon_code' ) ? wc_format_coupon_code( $code ) : strtolower( sanitize_text_field( $code ) ) );
			if ( '' !== $code ) {
				$codes[] = $code;
			}
		}
		$rule['cart_coupons']     = array_slice( array_values( array_unique( $codes ) ), 0, 30 );
		$rule['cart_coupon_mode'] = isset( $raw['cart_coupon_mode'] ) && 'without' === $raw['cart_coupon_mode'] ? 'without' : 'with';

		$rule['min_qty']      = self::whole( isset( $raw['min_qty'] ) ? $raw['min_qty'] : '' );
		$rule['max_qty']      = self::whole( isset( $raw['max_qty'] ) ? $raw['max_qty'] : '' );

		$who          = isset( $raw['who'] ) ? $raw['who'] : 'all';
		$rule['who']  = in_array( $who, array( 'all', 'guest', 'logged_in', 'roles' ), true ) ? $who : 'all';
		$known_roles  = function_exists( 'wp_roles' ) ? array_keys( wp_roles()->get_names() ) : array();
		$rule['roles'] = 'roles' === $rule['who'] && isset( $raw['roles'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $raw['roles'] ), $known_roles ) ) : array();
		if ( 'roles' === $rule['who'] && ! $rule['roles'] ) {
			$rule['who'] = 'all';
		}

		$rule['cats']     = self::ids( $raw, 'cats' );
		$rule['products'] = self::ids( $raw, 'products' );
		$rule['tags']     = self::ids( $raw, 'tags' );
		$rule['brands']   = self::ids( $raw, 'brands' );

		// Attribute values are saved as "pa_color:12" (attribute taxonomy : term ID).
		$attrs = array();
		if ( isset( $raw['attrs'] ) ) {
			foreach ( (array) $raw['attrs'] as $value ) {
				if ( is_scalar( $value ) && preg_match( '/^(pa_[a-z0-9_\-]+):(\d+)$/', (string) $value, $m ) && (int) $m[2] > 0 ) {
					$attrs[] = $m[1] . ':' . (int) $m[2];
				}
			}
		}
		$rule['attrs'] = array_values( array_unique( $attrs ) );

		// Shipping classes are saved as term IDs, or "none" for products without a class.
		$classes = array();
		if ( isset( $raw['ship_classes'] ) ) {
			foreach ( (array) $raw['ship_classes'] as $value ) {
				if ( ! is_scalar( $value ) ) {
					continue;
				}
				if ( 'none' === (string) $value ) {
					$classes[] = 'none';
				} elseif ( absint( $value ) > 0 ) {
					$classes[] = (string) absint( $value );
				}
			}
		}
		$rule['ship_classes'] = array_values( array_unique( $classes ) );

		$countries = isset( $raw['countries'] ) ? array_map( 'strtoupper', array_map( 'sanitize_key', (array) $raw['countries'] ) ) : array();
		$rule['countries'] = array_values( array_filter( $countries, function ( $c ) {
			return (bool) preg_match( '/^[A-Z]{2}$/', $c );
		} ) );

		$states = isset( $raw['states'] ) && is_scalar( $raw['states'] ) ? strtoupper( (string) $raw['states'] ) : '';
		$states = preg_split( '/[\s,;]+/', $states, -1, PREG_SPLIT_NO_EMPTY );
		$states = array_map( function ( $s ) {
			return preg_replace( '/[^A-Z0-9\-]/', '', $s );
		}, $states );
		$rule['states'] = implode( ', ', array_unique( array_filter( $states ) ) );

		// Postcodes: single (88000), range (88000-91999) or prefix (88*). Anything else is dropped.
		$codes = isset( $raw['postcodes'] ) && is_scalar( $raw['postcodes'] ) ? strtoupper( (string) $raw['postcodes'] ) : '';
		$codes = preg_replace( '/\s*[\x{2010}-\x{2015}-]\s*/u', '-', $codes );
		$codes = preg_split( '/[\s,;]+/', (string) $codes, -1, PREG_SPLIT_NO_EMPTY );
		$keep  = array();
		foreach ( (array) $codes as $code ) {
			if ( preg_match( '/^[A-Z0-9]+\*?$/', $code ) || preg_match( '/^\d+-\d+$/', $code ) ) {
				$keep[] = $code;
			}
		}
		$rule['postcodes'] = implode( ', ', array_unique( $keep ) );

		$rule['date_from'] = self::date( isset( $raw['date_from'] ) ? $raw['date_from'] : '' );
		$rule['date_to']   = self::date( isset( $raw['date_to'] ) ? $raw['date_to'] : '' );

		// Day of the week (1 = Monday ... 7 = Sunday; none or all seven = every day) and time of day (site time).
		$days = array();
		if ( isset( $raw['days'] ) ) {
			foreach ( (array) $raw['days'] as $day ) {
				$day = is_scalar( $day ) ? (int) $day : 0;
				if ( $day >= 1 && $day <= 7 ) {
					$days[] = $day;
				}
			}
		}
		$days = array_values( array_unique( $days ) );
		sort( $days );
		$rule['days']      = count( $days ) >= 7 ? array() : $days;
		$rule['time_from'] = self::clock( isset( $raw['time_from'] ) ? $raw['time_from'] : '' );
		$rule['time_to']   = self::clock( isset( $raw['time_to'] ) ? $raw['time_to'] : '' );
		if ( $rule['time_from'] === $rule['time_to'] ) {
			// The same time twice means nothing (no window), so it is left out.
			$rule['time_from'] = '';
			$rule['time_to']   = '';
		}

		// Usage limits: blank or 0 = no limit.
		$limit_total             = (int) self::whole( isset( $raw['limit_total'] ) ? $raw['limit_total'] : '' );
		$limit_customer          = (int) self::whole( isset( $raw['limit_customer'] ) ? $raw['limit_customer'] : '' );
		$rule['limit_total']    = $limit_total > 0 ? (string) $limit_total : '';
		$rule['limit_customer'] = $limit_customer > 0 ? (string) $limit_customer : '';
		$rule['reminder']  = isset( $raw['reminder'] ) ? sanitize_text_field( $raw['reminder'] ) : '';

		// A row with no name and nothing set for its action is an empty row that was never filled in.
		if ( '' === $rule['name'] && '' === $rule['amount'] ) {
			switch ( $rule['action'] ) {
				case 'free_shipping':
				case 'bogo':
					break;
				case 'qty_tiers':
					if ( '' === $rule['tiers'] ) {
						return null;
					}
					break;
				case 'cart_tiers':
					if ( '' === $rule['levels'] ) {
						return null;
					}
					break;
				case 'free_gift':
					if ( '' === $rule['gift_product'] ) {
						return null;
					}
					break;
				case 'order_bump':
					if ( '' === $rule['bump_product'] ) {
						return null;
					}
					break;
				case 'hide_shipping':
					if ( ! $rule['hide_methods'] ) {
						return null;
					}
					break;
				case 'hide_payment':
					if ( ! $rule['hide_pay_methods'] ) {
						return null;
					}
					break;
				case 'coupon':
					if ( '' === $rule['coupon_amount'] ) {
						return null;
					}
					break;
				case 'block_minimum':
					if ( '' === $rule['block_min'] || (float) $rule['block_min'] <= 0 ) {
						return null;
					}
					break;
				case 'tax_exempt':
					if ( ! $rule['roles'] && '' === $rule['meta_key'] ) {
						return null;
					}
					break;
				default:
					return null;
			}
		}
		return $rule;
	}

	/**
	 * Cart total levels from text: one level per line, "200 = 5" (a cart of 200 or more, value 5), also "200: 5",
	 * "RM200 5%" or "1,000 = 10". Returns array( array( cart total, value ), ... ) sorted by cart total; a repeated
	 * cart total keeps the last value.
	 *
	 * @param string $text        Text typed in the rule.
	 * @param bool   $cap_percent Keep each value at 100 or less (for a percent discount).
	 * @return array
	 */
	public static function parse_levels( $text, $cap_percent = false ) {
		$found = array();
		foreach ( preg_split( '/[\r\n;]+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
			$line = preg_replace( '/^[^\d]+/', '', trim( $line ) );
			$line = preg_replace( '/(?<=\d),(?=\d{3}(?!\d))/', '', (string) $line );
			if ( ! preg_match( '/^(\d+(?:\.\d+)?)\s*\+?\s*[=:>\s]\s*(\d+(?:[.,]\d+)?)\s*%?\s*$/', $line, $m ) ) {
				continue;
			}
			$from  = (float) $m[1];
			$value = (float) str_replace( ',', '.', $m[2] );
			if ( $from <= 0 || $value <= 0 ) {
				continue;
			}
			if ( $cap_percent ) {
				$value = min( 100, $value );
			}
			$found[ sprintf( '%.4f', $from ) ] = array( round( $from, 4 ), round( $value, 4 ) );
		}
		$levels = array_values( $found );
		usort( $levels, function ( $a, $b ) {
			return $a[0] <=> $b[0];
		} );
		return $levels;
	}

	/** The value of the highest level a cart total reaches, or null when it reaches none. */
	private static function level_value( array $rule, $total ) {
		$value = null;
		foreach ( self::parse_levels( $rule['levels'], 'percent' === $rule['level_type'] ) as $level ) {
			if ( (float) $total + 0.00001 >= $level[0] ) {
				$value = (float) $level[1];
			}
		}
		return $value;
	}

	/** What a level gives, as words: "10% off" or "RM20.00 off". */
	private static function level_worth( array $rule, array $level ) {
		if ( 'fixed' === $rule['level_type'] ) {
			/* translators: %s: formatted amount */
			return sprintf( __( '%s off', 'elementor-addon' ), self::plain_price( $level[1] ) );
		}
		/* translators: %s: percent */
		return sprintf( __( '%s%% off', 'elementor-addon' ), wc_format_localized_decimal( $level[1] ) );
	}
}
