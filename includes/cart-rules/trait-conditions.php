<?php
/**
 * Cart Rules: Conditions: the cart facts a rule looks at and whether all conditions of a rule match.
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

trait Imagint_Cart_Rules_Conditions {

	/** Which cart facts the switched-on rules ask for, so nothing else is looked up. */
	private static function needs() {
		$need = array(
			'cats'     => false,
			'products' => false,
			'tags'     => false,
			'brands'   => false,
			'classes'  => false,
			'bogo'     => false,
			'lines'    => false,
			'ship'     => false,
			'after'    => false,
			'coupons'  => false,
			'payment'  => false,
			'sale'     => false,
			'attrs'    => array(),
		);
		foreach ( self::active_rules() as $rule ) {
			$need['coupons']  = $need['coupons'] || ! empty( $rule['cart_coupons'] );
			$need['payment']  = $need['payment'] || ! empty( $rule['payment_methods'] );
			$need['sale']     = $need['sale'] || ! empty( $rule['exclude_sale'] );
			// Only a rule that has a total to check can use the total after discounts.
			$need['after']    = $need['after'] || ( 'after' === $rule['total_basis'] && ( '' !== $rule['min_subtotal'] || '' !== $rule['max_subtotal'] ) );
			$need['after']    = $need['after'] || ( 'cart_tiers' === $rule['action'] && 'after' === $rule['total_basis'] );
			$need['after']    = $need['after'] || ( 'block_minimum' === $rule['action'] && 'amount' === $rule['block_by'] && 'after' === $rule['block_basis'] );
			$need['bogo']     = $need['bogo'] || 'bogo' === $rule['action'];
			// Rules that look at each cart line (item prices and quantities) and not only at the whole cart.
			$need['lines']    = $need['lines'] || in_array( $rule['action'], array( 'bogo', 'qty_tiers' ), true ) || 'matching' === $rule['scope'] || ! empty( $rule['exclude_sale'] );
			$need['ship']     = $need['ship'] || ! empty( $rule['ship_methods'] );
			$need['cats']     = $need['cats'] || ! empty( $rule['cats'] );
			$need['products'] = $need['products'] || ! empty( $rule['products'] );
			$need['tags']     = $need['tags'] || ! empty( $rule['tags'] );
			$need['brands']   = $need['brands'] || ! empty( $rule['brands'] );
			$need['classes']  = $need['classes'] || ! empty( $rule['ship_classes'] );
			foreach ( (array) $rule['attrs'] as $value ) {
				$pos = strpos( (string) $value, ':' );
				if ( false !== $pos ) {
					$need['attrs'][ substr( (string) $value, 0, $pos ) ] = true;
				}
			}
		}
		return $need;
	}

	/** The terms of a product in one taxonomy, plus the parents of those terms (a child category counts for its parent). */
	private static function term_ids_with_parents( $product_id, $taxonomy ) {
		$out = array();
		foreach ( (array) wc_get_product_term_ids( $product_id, $taxonomy ) as $term_id ) {
			$out[] = (int) $term_id;
			foreach ( get_ancestors( $term_id, $taxonomy, 'taxonomy' ) as $parent ) {
				$out[] = (int) $parent;
			}
		}
		return $out;
	}

	/**
	 * The facts the conditions look at.
	 *
	 * 'subtotal'    what the customer sees (with or without tax, as the cart is set to show it)
	 * 'subtotal_ex' without tax
	 *
	 * @param array|null $package A shipping package, to use its destination instead of the customer's.
	 * @return array|null Null when there is no cart.
	 */
	private static function context( $package = null ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}

		if ( is_array( $package ) && ! empty( $package['destination'] ) ) {
			$country  = isset( $package['destination']['country'] ) ? (string) $package['destination']['country'] : '';
			$state    = isset( $package['destination']['state'] ) ? (string) $package['destination']['state'] : '';
			$postcode = isset( $package['destination']['postcode'] ) ? (string) $package['destination']['postcode'] : '';
		} else {
			$customer = WC()->customer;
			$country  = $customer ? (string) $customer->get_shipping_country() : '';
			$state    = $customer ? (string) $customer->get_shipping_state() : '';
			$postcode = $customer ? (string) $customer->get_shipping_postcode() : '';
		}

		return self::build_context(
			WC()->cart->get_cart(),
			array(
				'country'  => $country,
				'state'    => $state,
				'postcode' => $postcode,
			),
			null
		);
	}

	/**
	 * The facts the conditions look at, worked out from a list of cart items. The real cart uses it through
	 * context(); the admin "Test a cart" tool uses it with made-up items.
	 *
	 * @param array      $items  Cart items: array( data (a product), quantity, product_id, variation_id, variation ).
	 * @param array      $dest   array( country, state, postcode ) of the shipping destination.
	 * @param array|null $chosen Shipping rates the customer picked. Null = read them from the session.
	 * @param array|null $coupons Coupon codes used in the cart. Null = read them from the cart.
	 * @param string|null $payment Payment method id picked at checkout. Null = read it from the checkout.
	 * @return array
	 */
	private static function build_context( array $items, array $dest, $chosen, $coupons = null, $payment = null ) {
		$show_incl = 'incl' === get_option( 'woocommerce_tax_display_cart' );
		$ex        = 0.0;
		$shown     = 0.0;
		$need      = self::needs();
		$found     = array(
			'cats'     => array(),
			'products' => array(),
			'tags'     => array(),
			'brands'   => array(),
			'attrs'    => array(),
			'classes'  => array(),
		);

		$lines   = array();
		$qty_all = 0;
		$coupon  = 0.0; // WooCommerce coupon discounts, in the amount the customer sees.

		foreach ( $items as $item ) {
			if ( empty( $item['data'] ) || ! is_object( $item['data'] ) ) {
				continue;
			}
			// A free gift or an order bump never counts: it must not help a rule that gives it, or any other rule, to match.
			if ( ! empty( $item['imagint_gift'] ) || ! empty( $item['imagint_bump'] ) ) {
				continue;
			}
			$qty        = max( 1, (int) $item['quantity'] );
			$qty_all   += $qty;
			$args       = array( 'qty' => $qty );
			$line_x     = (float) wc_get_price_excluding_tax( $item['data'], $args );
			$line_shown = $show_incl ? (float) wc_get_price_including_tax( $item['data'], $args ) : $line_x;
			$ex        += $line_x;
			$shown     += $line_shown;

			// Coupon discount of this line (the real cart has it after the item totals are worked out; made-up test items do not).
			if ( $need['after'] && isset( $item['line_subtotal'], $item['line_total'] ) ) {
				$off = (float) $item['line_subtotal'] - (float) $item['line_total'];
				if ( $show_incl ) {
					$off += (float) ( isset( $item['line_subtotal_tax'] ) ? $item['line_subtotal_tax'] : 0 ) - (float) ( isset( $item['line_tax'] ) ? $item['line_tax'] : 0 );
				}
				$coupon += max( 0.0, $off );
			}

			$product_id   = ! empty( $item['product_id'] ) ? (int) $item['product_id'] : 0;
			$variation_id = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : 0;

			// What this one line is: its products, terms and shipping class.
			$set = array(
				'products' => array(),
				'cats'     => array(),
				'tags'     => array(),
				'brands'   => array(),
				'attrs'    => array(),
				'class'    => '',
				'sale'     => $need['sale'] && method_exists( $item['data'], 'is_on_sale' ) && $item['data']->is_on_sale(),
			);

			// Specific products: a variation counts as itself and as its parent product.
			if ( $need['products'] ) {
				if ( $product_id ) {
					$set['products'][] = $product_id;
				}
				if ( $variation_id ) {
					$set['products'][] = $variation_id;
				}
			}

			if ( $need['cats'] && $product_id ) {
				$set['cats'] = self::term_ids_with_parents( $product_id, 'product_cat' );
			}
			if ( $need['tags'] && $product_id ) {
				$set['tags'] = self::term_ids_with_parents( $product_id, 'product_tag' );
			}
			if ( $need['brands'] && $product_id && taxonomy_exists( 'product_brand' ) ) {
				$set['brands'] = self::term_ids_with_parents( $product_id, 'product_brand' );
			}

			// Attribute values. A chosen variation counts only for the value picked, not for every
			// value the parent product offers. "Any" or a product-level attribute uses the product's terms.
			foreach ( array_keys( $need['attrs'] ) as $taxonomy ) {
				if ( ! $product_id || ! taxonomy_exists( $taxonomy ) ) {
					continue;
				}
				$slug = $variation_id && isset( $item['variation'][ 'attribute_' . $taxonomy ] ) ? (string) $item['variation'][ 'attribute_' . $taxonomy ] : '';
				if ( '' !== $slug ) {
					$term = get_term_by( 'slug', $slug, $taxonomy );
					if ( $term && ! is_wp_error( $term ) ) {
						$set['attrs'][] = $taxonomy . ':' . (int) $term->term_id;
					}
					continue;
				}
				foreach ( wc_get_product_term_ids( $product_id, $taxonomy ) as $term_id ) {
					$set['attrs'][] = $taxonomy . ':' . (int) $term_id;
				}
			}

			// Shipping class (a variation uses its own, or its parent's).
			if ( $need['classes'] && method_exists( $item['data'], 'get_shipping_class_id' ) ) {
				$class_id     = (int) $item['data']->get_shipping_class_id();
				$set['class'] = $class_id > 0 ? (string) $class_id : 'none';
			}

			foreach ( array( 'cats', 'products', 'tags', 'brands', 'attrs' ) as $key ) {
				$found[ $key ] = array_merge( $found[ $key ], $set[ $key ] );
			}
			if ( '' !== $set['class'] ) {
				$found['classes'][] = $set['class'];
			}

			// Buy X get Y, quantity levels and "matching items only" need every line with its prices.
			if ( $need['lines'] ) {
				$lines[] = array_merge(
					array(
						'unit'     => $line_shown / $qty,
						'qty'      => $qty,
						'pid'      => $product_id,
						'total'    => $line_shown,
						'total_ex' => $line_x,
					),
					$set
				);
			}
		}

		$country  = isset( $dest['country'] ) ? (string) $dest['country'] : '';
		$state    = isset( $dest['state'] ) ? (string) $dest['state'] : '';
		$postcode = isset( $dest['postcode'] ) ? (string) $dest['postcode'] : '';

		$result = array(
			'subtotal'    => round( $shown, 4 ),
			'subtotal_ex' => round( $ex, 4 ),
			'after_cut'   => 0.0,
			'payment'     => $need['payment'] ? ( null === $payment ? self::chosen_payment() : sanitize_key( (string) $payment ) ) : '',
			'coupons'     => $need['coupons'] ? ( null === $coupons ? self::cart_coupon_codes() : array_values( array_map( 'strtolower', (array) $coupons ) ) ) : array(),
			'qty'         => $qty_all,
			'chosen'      => $need['ship'] ? ( null === $chosen ? self::chosen_rate_ids() : array_values( (array) $chosen ) ) : array(),
			'cats'        => array_values( array_unique( array_map( 'intval', $found['cats'] ) ) ),
			'products'    => array_values( array_unique( array_map( 'intval', $found['products'] ) ) ),
			'tags'        => array_values( array_unique( array_map( 'intval', $found['tags'] ) ) ),
			'brands'      => array_values( array_unique( array_map( 'intval', $found['brands'] ) ) ),
			'attrs'       => array_values( array_unique( $found['attrs'] ) ),
			'classes'     => array_values( array_unique( $found['classes'] ) ),
			'lines'       => $lines,
			'country'     => strtoupper( $country ),
			'state'       => strtoupper( $state ),
			'postcode'    => strtoupper( preg_replace( '/[\s\-]+/', '', $postcode ) ),
		);

		// What a rule that counts the total AFTER discounts takes off the total: coupons, and the discounts
		// of the rules that count before discounts (worked out from the context above, which has no cut yet).
		if ( $need['after'] ) {
			$result['after_cut'] = round( $coupon + self::rule_discount_total( $result ), 4 );
		}
		// A method the rules hide for this cart cannot earn a discount or a cost.
		if ( '' !== (string) $result['payment'] ) {
			$result['payment'] = self::usable_payment( (string) $result['payment'], $result );
		}
		return $result;
	}

	/**
	 * The cart total a rule checks its "Cart total" condition against: the total the customer sees, or, when
	 * the rule counts after discounts, that total minus coupons and discounts (never below 0).
	 *
	 * @param array $rule The rule.
	 * @param array $ctx  From context().
	 * @return float
	 */
	private static function total_for( array $rule, array $ctx ) {
		$total = (float) $ctx['subtotal'];
		if ( 'after' === $rule['total_basis'] && ! empty( $ctx['after_cut'] ) ) {
			$total = max( 0.0, $total - (float) $ctx['after_cut'] );
		}
		return $total;
	}

	/**
	 * The payment method picked at checkout (gateway id), or '' when none is picked yet (for example on the cart page).
	 * While the order is being placed or the checkout refreshes, the posted value is the newest one.
	 */
	private static function chosen_payment() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- only compared with the rule's list, never stored or printed.
		if ( isset( $_POST['payment_method'] ) && is_scalar( $_POST['payment_method'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			return sanitize_key( wp_unslash( (string) $_POST['payment_method'] ) );
		}
		if ( function_exists( 'WC' ) && WC()->session ) {
			$id = WC()->session->get( 'chosen_payment_method' );
			return is_scalar( $id ) ? sanitize_key( (string) $id ) : '';
		}
		return '';
	}

	/** True when a switched-on rule looks at the payment method. */
	private static function uses_payment() {
		foreach ( self::active_rules() as $rule ) {
			if ( ! empty( $rule['payment_methods'] ) ) {
				return true;
			}
		}
		return false;
	}

	/** Codes (lower case) of the coupons used in the real cart. */
	private static function cart_coupon_codes() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! method_exists( WC()->cart, 'get_applied_coupons' ) ) {
			return array();
		}
		return array_values( array_map( 'strtolower', (array) WC()->cart->get_applied_coupons() ) );
	}

	/**
	 * The shipping rates the customer has picked, one per package, like "flat_rate:5" or "local_pickup:3".
	 * When nothing was picked yet, the rate WooCommerce selects by itself is used, so a rule already
	 * matches on the first visit to the cart.
	 *
	 * @return string[]
	 */
	private static function chosen_rate_ids() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return array();
		}
		$chosen   = (array) WC()->session->get( 'chosen_shipping_methods' );
		$packages = WC()->shipping() ? (array) WC()->shipping()->get_packages() : array();
		$out      = array();
		foreach ( $packages as $key => $package ) {
			$rates = isset( $package['rates'] ) ? (array) $package['rates'] : array();
			$id    = isset( $chosen[ $key ] ) && is_scalar( $chosen[ $key ] ) ? (string) $chosen[ $key ] : '';
			if ( ( '' === $id || ! isset( $rates[ $id ] ) ) && $rates && function_exists( 'wc_get_chosen_shipping_method_for_package' ) ) {
				$id = (string) wc_get_chosen_shipping_method_for_package( $key, $package );
			}
			if ( '' !== $id ) {
				$out[] = $id;
			}
		}
		if ( ! $out ) {
			foreach ( $chosen as $id ) {
				if ( is_scalar( $id ) && '' !== (string) $id ) {
					$out[] = (string) $id;
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Is one of the rates in the list? A list entry is a method type ("flat_rate": every flat rate)
	 * or one method of a zone ("flat_rate:5").
	 *
	 * @param string[] $entries  Saved entries.
	 * @param string[] $rate_ids Rate ids, like "flat_rate:5".
	 */
	private static function method_matches( array $entries, array $rate_ids ) {
		foreach ( $rate_ids as $rate_id ) {
			$rate_id = (string) $rate_id;
			$pos     = strpos( $rate_id, ':' );
			$type    = false === $pos ? $rate_id : substr( $rate_id, 0, $pos );
			foreach ( $entries as $entry ) {
				$entry = (string) $entry;
				if ( false !== strpos( $entry, ':' ) ? $entry === $rate_id : $entry === $type ) {
					return true;
				}
			}
		}
		return false;
	}

	/** Is this shipping rate in a hide-shipping list? "__free" means any rate that costs nothing (pickup excluded). */
	private static function rate_in_list( $rate, array $entries ) {
		$rate_id = (string) $rate->get_id();
		$type    = (string) $rate->get_method_id();
		foreach ( $entries as $entry ) {
			if ( '__free' === $entry ) {
				if ( 'local_pickup' !== $type && (float) $rate->get_cost() <= 0 ) {
					return true;
				}
				continue;
			}
			if ( false !== strpos( (string) $entry, ':' ) ? (string) $entry === $rate_id : (string) $entry === $type ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * For a discount that is limited to the matching items: the cart facts seen from those items only,
	 * so "total at least" and "items at least" count them and the percent is taken from them.
	 * Any other rule gets the whole cart back.
	 *
	 * @param array $rule The rule.
	 * @param array $ctx  From context().
	 * @return array
	 */
	private static function scoped( array $rule, array $ctx ) {
		if ( 'matching' !== $rule['scope'] ) {
			return $ctx;
		}
		$sub = 0.0;
		$ex  = 0.0;
		$qty = 0;
		foreach ( (array) $ctx['lines'] as $line ) {
			if ( self::line_matches( $rule, $line ) ) {
				$sub += (float) $line['total'];
				$ex  += (float) $line['total_ex'];
				$qty += (int) $line['qty'];
			}
		}
		$ctx['subtotal']    = round( $sub, 4 );
		$ctx['subtotal_ex'] = round( $ex, 4 );
		$ctx['qty']         = $qty;
		// The cut was worked out for the whole cart, so it does not apply to the total of some items.
		$ctx['after_cut']   = 0.0;
		return $ctx;
	}

	/** Today's date for the date conditions (the admin test tool can pretend it is another day). */
	private static function today() {
		return self::$sim && '' !== self::$sim['today'] ? self::$sim['today'] : current_time( 'Y-m-d' );
	}

	/** Is the visitor logged in? (The admin test tool can pretend.) */
	private static function viewer_logged_in() {
		return self::$sim ? (bool) self::$sim['logged_in'] : is_user_logged_in();
	}

	/** The roles of the visitor; empty for a guest. (The admin test tool can pretend.) */
	private static function viewer_roles() {
		if ( self::$sim ) {
			return (array) self::$sim['roles'];
		}
		$user = wp_get_current_user();
		return $user && $user->exists() ? (array) $user->roles : array();
	}

	/**
	 * The user meta values of the visitor for a key, lower case, as a list (a membership plugin may keep an array).
	 * Empty for a guest. Other plugins can change or supply the value with the imagint_cart_rules_user_meta filter
	 * (value, meta key, user id). The admin test tool uses the values typed in its form.
	 *
	 * @param string $key User meta key.
	 * @return string[]
	 */
	private static function viewer_meta_values( $key ) {
		$raw = '';
		if ( self::viewer_logged_in() ) {
			if ( self::$sim ) {
				$raw = isset( self::$sim['meta'][ $key ] ) ? self::$sim['meta'][ $key ] : '';
			} else {
				$uid = get_current_user_id();
				$raw = get_user_meta( $uid, $key, true );
				$raw = apply_filters( 'imagint_cart_rules_user_meta', $raw, $key, $uid );
			}
		}
		$list = array();
		foreach ( (array) $raw as $value ) {
			if ( is_scalar( $value ) ) {
				$value = strtolower( trim( (string) $value ) );
				if ( '' !== $value ) {
					$list[] = $value;
				}
			}
		}
		return $list;
	}

	/** Does the visitor's user meta fit the rule's "User meta / customer group" condition? */
	private static function meta_matches( array $rule ) {
		$have = self::viewer_meta_values( $rule['meta_key'] );
		$want = array();
		foreach ( preg_split( '/[,;\r\n]+/', (string) $rule['meta_value'], -1, PREG_SPLIT_NO_EMPTY ) as $value ) {
			$value = strtolower( trim( $value ) );
			if ( '' !== $value ) {
				$want[] = $value;
			}
		}
		switch ( $rule['meta_op'] ) {
			case 'empty':
				return ! $have;
			case 'not_empty':
				return (bool) $have;
			case 'is_not':
				return ! array_intersect( $have, $want );
			default:
				return (bool) array_intersect( $have, $want );
		}
	}

	/** Changes when the user meta the rules look at changes, so shipping prices worked out for another customer group are not reused. */
	private static function meta_signature() {
		$keys = array();
		foreach ( self::active_rules() as $rule ) {
			if ( '' !== $rule['meta_key'] ) {
				$keys[ $rule['meta_key'] ] = true;
			}
		}
		if ( ! $keys || ! self::viewer_logged_in() ) {
			return '';
		}
		$parts = array();
		foreach ( array_keys( $keys ) as $key ) {
			$parts[] = $key . '=' . implode( '|', self::viewer_meta_values( $key ) );
		}
		return md5( implode( ';', $parts ) );
	}

	/** A price as plain text, like "RM12.00". */
	private static function plain_price( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Do all conditions of a rule match?
	 *
	 * @param array      $rule     The rule.
	 * @param array      $ctx      From context().
	 * @param bool       $skip_min Leave the minimum subtotal out (used by the "spend X more" reminder).
	 * @param array|null $why      Pass an array to get the reasons why the rule does not match (one sentence each,
	 *                             every failing condition is listed). Leave out in the shop: it stops at the first failure.
	 */
	private static function matches( array $rule, array $ctx, $skip_min = false, &$why = null ) {
		$explain = is_array( $why );
		$today   = self::today();

		if ( '' !== $rule['date_from'] && $today < $rule['date_from'] ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: %s: date */
			$why[] = sprintf( __( 'It starts on %s.', 'elementor-addon' ), $rule['date_from'] );
		}
		if ( '' !== $rule['date_to'] && $today > $rule['date_to'] ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: %s: date */
			$why[] = sprintf( __( 'It ended on %s.', 'elementor-addon' ), $rule['date_to'] );
		}
		if ( self::has_schedule( $rule ) && ! self::schedule_matches( $rule ) ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: %s: days and times, like "on Sat, Sun between 14:00 and 17:00" */
			$why[] = sprintf( __( 'It only applies %s.', 'elementor-addon' ), self::schedule_text( $rule ) );
		}

		$total = self::total_for( $rule, $ctx );

		if ( ! $skip_min && '' !== $rule['min_subtotal'] && $total + 0.00001 < (float) $rule['min_subtotal'] ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: 1: cart total, 2: lowest total allowed */
			$why[] = sprintf( 'after' === $rule['total_basis'] ? __( 'The cart total after discounts (%1$s) is below the minimum %2$s.', 'elementor-addon' ) : __( 'The cart total (%1$s) is below the minimum %2$s.', 'elementor-addon' ), self::plain_price( $total ), self::plain_price( $rule['min_subtotal'] ) );
		}
		if ( '' !== $rule['max_subtotal'] && $total - 0.00001 > (float) $rule['max_subtotal'] ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: 1: cart total, 2: highest total allowed */
			$why[] = sprintf( 'after' === $rule['total_basis'] ? __( 'The cart total after discounts (%1$s) is above the maximum %2$s.', 'elementor-addon' ) : __( 'The cart total (%1$s) is above the maximum %2$s.', 'elementor-addon' ), self::plain_price( $total ), self::plain_price( $rule['max_subtotal'] ) );
		}
		if ( '' !== $rule['min_qty'] && $ctx['qty'] < (int) $rule['min_qty'] ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: 1: items in the cart, 2: lowest number allowed */
			$why[] = sprintf( __( 'The cart has %1$d items, the minimum is %2$d.', 'elementor-addon' ), (int) $ctx['qty'], (int) $rule['min_qty'] );
		}
		if ( '' !== $rule['max_qty'] && $ctx['qty'] > (int) $rule['max_qty'] ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: 1: items in the cart, 2: highest number allowed */
			$why[] = sprintf( __( 'The cart has %1$d items, the maximum is %2$d.', 'elementor-addon' ), (int) $ctx['qty'], (int) $rule['max_qty'] );
		}

		switch ( $rule['who'] ) {
			case 'guest':
				if ( self::viewer_logged_in() ) {
					if ( ! $explain ) {
						return false;
					}
					$why[] = __( 'It is only for guests (not logged in).', 'elementor-addon' );
				}
				break;
			case 'logged_in':
				if ( ! self::viewer_logged_in() ) {
					if ( ! $explain ) {
						return false;
					}
					$why[] = __( 'It is only for logged-in customers.', 'elementor-addon' );
				}
				break;
			case 'roles':
				if ( ! array_intersect( (array) $rule['roles'], self::viewer_roles() ) ) {
					if ( ! $explain ) {
						return false;
					}
					/* translators: %s: role names */
					$why[] = sprintf( __( 'It is only for these user roles: %s.', 'elementor-addon' ), implode( ', ', (array) $rule['roles'] ) );
				}
				break;
		}

		if ( '' !== $rule['meta_key'] && ! self::meta_matches( $rule ) ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: %s: user meta key */
			$why[] = sprintf( __( 'The customer does not fit the user meta condition (%s).', 'elementor-addon' ), $rule['meta_key'] );
		}

		$history = self::history_failures( $rule );
		if ( $history ) {
			if ( ! $explain ) {
				return false;
			}
			$why = array_merge( $why, $history );
		}

		if ( $rule['cart_coupons'] ) {
			$used = (array) $ctx['coupons'];
			$hit  = in_array( '*', $rule['cart_coupons'], true ) ? (bool) $used : (bool) array_intersect( $rule['cart_coupons'], $used );
			if ( 'without' === $rule['cart_coupon_mode'] ? $hit : ! $hit ) {
				if ( ! $explain ) {
					return false;
				}
				$why[] = 'without' === $rule['cart_coupon_mode'] ? __( 'It does not apply while one of the chosen coupons is used in the cart.', 'elementor-addon' ) : __( 'It needs one of the chosen coupons to be used in the cart.', 'elementor-addon' );
			}
		}

		if ( $rule['payment_methods'] && ! in_array( (string) $ctx['payment'], $rule['payment_methods'], true ) ) {
			if ( ! $explain ) {
				return false;
			}
			$why[] = '' === (string) $ctx['payment'] ? __( 'No payment method is picked yet (it is known at checkout).', 'elementor-addon' ) : __( 'The payment method picked is not one of the chosen methods.', 'elementor-addon' );
		}

		if ( $rule['cats'] && ! array_intersect( array_map( 'intval', $rule['cats'] ), $ctx['cats'] ) ) {
			if ( ! $explain ) {
				return false;
			}
			$why[] = __( 'No product in the cart is in the chosen categories.', 'elementor-addon' );
		}
		// What is in the cart: each box you filled in needs at least one match.
		if ( $rule['products'] && ! array_intersect( array_map( 'intval', $rule['products'] ), $ctx['products'] ) ) {
			if ( ! $explain ) {
				return false;
			}
			$why[] = __( 'None of the chosen products is in the cart.', 'elementor-addon' );
		}
		if ( $rule['tags'] && ! array_intersect( array_map( 'intval', $rule['tags'] ), $ctx['tags'] ) ) {
			if ( ! $explain ) {
				return false;
			}
			$why[] = __( 'No product in the cart has the chosen tags.', 'elementor-addon' );
		}
		if ( $rule['brands'] && ! array_intersect( array_map( 'intval', $rule['brands'] ), $ctx['brands'] ) ) {
			if ( ! $explain ) {
				return false;
			}
			$why[] = __( 'No product in the cart is from the chosen brands.', 'elementor-addon' );
		}
		if ( $rule['attrs'] && ! array_intersect( array_map( 'strval', $rule['attrs'] ), $ctx['attrs'] ) ) {
			if ( ! $explain ) {
				return false;
			}
			$why[] = __( 'No product in the cart has the chosen attributes.', 'elementor-addon' );
		}
		if ( $rule['ship_classes'] && ! array_intersect( array_map( 'strval', $rule['ship_classes'] ), $ctx['classes'] ) ) {
			if ( ! $explain ) {
				return false;
			}
			$why[] = __( 'No product in the cart has the chosen shipping classes.', 'elementor-addon' );
		}
		if ( $rule['ship_methods'] && ! self::method_matches( (array) $rule['ship_methods'], (array) $ctx['chosen'] ) ) {
			if ( ! $explain ) {
				return false;
			}
			$why[] = __( 'The shipping method picked is not one of the chosen methods.', 'elementor-addon' );
		}
		if ( $rule['countries'] && ! in_array( $ctx['country'], $rule['countries'], true ) ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: %s: country code */
			$why[] = sprintf( __( 'The shipping country (%s) is not in the list.', 'elementor-addon' ), '' !== $ctx['country'] ? $ctx['country'] : '-' );
		}
		if ( '' !== $rule['states'] ) {
			$states = preg_split( '/[\s,;]+/', strtoupper( $rule['states'] ), -1, PREG_SPLIT_NO_EMPTY );
			if ( ! in_array( $ctx['state'], $states, true ) ) {
				if ( ! $explain ) {
					return false;
				}
				/* translators: %s: state code */
				$why[] = sprintf( __( 'The shipping state (%s) is not in the list.', 'elementor-addon' ), '' !== $ctx['state'] ? $ctx['state'] : '-' );
			}
		}
		if ( '' !== $rule['postcodes'] && ! self::postcode_matches( $rule['postcodes'], $ctx['postcode'] ) ) {
			if ( ! $explain ) {
				return false;
			}
			/* translators: %s: postcode */
			$why[] = sprintf( __( 'The shipping postcode (%s) is not in the list.', 'elementor-addon' ), '' !== $ctx['postcode'] ? $ctx['postcode'] : '-' );
		}

		// The usage limits come last: they ask the orders, so they are only looked at when everything else matches.
		$used = self::usage_failures( $rule );
		if ( $used ) {
			if ( ! $explain ) {
				return false;
			}
			$why = array_merge( $why, $used );
		}
		return ! $explain || ! $why;
	}

	/**
	 * Is the postcode in the list? The list holds single codes, ranges (88000-91999) and prefixes (88*).
	 * Ranges compare as numbers, so they only work for all-digit postcodes (like Malaysia's).
	 *
	 * @param string $list     Saved list, separated by commas.
	 * @param string $postcode Customer postcode, spaces and dashes removed, upper case.
	 */
	private static function postcode_matches( $list, $postcode ) {
		if ( '' === $postcode ) {
			return false;
		}
		foreach ( preg_split( '/[\s,;]+/', (string) $list, -1, PREG_SPLIT_NO_EMPTY ) as $entry ) {
			if ( preg_match( '/^(\d+)-(\d+)$/', $entry, $m ) ) {
				if ( ctype_digit( $postcode ) ) {
					$from = min( (int) $m[1], (int) $m[2] );
					$to   = max( (int) $m[1], (int) $m[2] );
					if ( (int) $postcode >= $from && (int) $postcode <= $to ) {
						return true;
					}
				}
			} elseif ( '*' === substr( $entry, -1 ) ) {
				if ( 0 === strpos( $postcode, substr( $entry, 0, -1 ) ) ) {
					return true;
				}
			} elseif ( $entry === $postcode ) {
				return true;
			}
		}
		return false;
	}

	private static function label( array $rule ) {
		if ( '' !== $rule['name'] ) {
			return $rule['name'];
		}
		if ( 'bogo' === $rule['action'] ) {
			/* translators: 1: items to buy, 2: items to get */
			return sprintf( __( 'Buy %1$s get %2$s', 'elementor-addon' ), $rule['bogo_buy'], $rule['bogo_get'] );
		}
		if ( 'qty_tiers' === $rule['action'] ) {
			return __( 'Quantity discount', 'elementor-addon' );
		}
		if ( 'cart_tiers' === $rule['action'] ) {
			return __( 'Spend more, save more', 'elementor-addon' );
		}
		if ( 'order_bump' === $rule['action'] ) {
			return __( 'Special offer', 'elementor-addon' );
		}
		if ( 'free_gift' === $rule['action'] ) {
			return __( 'Free gift', 'elementor-addon' );
		}
		if ( 'coupon' === $rule['action'] ) {
			return __( 'A coupon for your next order', 'elementor-addon' );
		}
		if ( 'block_minimum' === $rule['action'] ) {
			return __( 'Minimum order', 'elementor-addon' );
		}
		$kind = self::actions()[ $rule['action'] ][1];
		return 'discount' === $kind ? __( 'Discount', 'elementor-addon' ) : __( 'Extra cost', 'elementor-addon' );
	}

	/** Does one cart line count for a Buy X get Y rule? Every item box that is filled in must match this line. */
	private static function line_matches( array $rule, array $line ) {
		// "Do not discount items on sale".
		if ( ! empty( $rule['exclude_sale'] ) && ! empty( $line['sale'] ) ) {
			return false;
		}
		if ( $rule['products'] && ! array_intersect( array_map( 'intval', $rule['products'] ), $line['products'] ) ) {
			return false;
		}
		if ( $rule['cats'] && ! array_intersect( array_map( 'intval', $rule['cats'] ), $line['cats'] ) ) {
			return false;
		}
		if ( $rule['tags'] && ! array_intersect( array_map( 'intval', $rule['tags'] ), $line['tags'] ) ) {
			return false;
		}
		if ( $rule['brands'] && ! array_intersect( array_map( 'intval', $rule['brands'] ), $line['brands'] ) ) {
			return false;
		}
		if ( $rule['attrs'] && ! array_intersect( array_map( 'strval', $rule['attrs'] ), $line['attrs'] ) ) {
			return false;
		}
		if ( $rule['ship_classes'] && ! in_array( $line['class'], array_map( 'strval', $rule['ship_classes'] ), true ) ) {
			return false;
		}
		return true;
	}
}
