<?php
/**
 * Cart Rules: Storefront: discounts and extra costs added to the cart totals.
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

trait Imagint_Cart_Rules_Discounts {

	/**
	 * The discount the "before discounts" rules give a cart, in the amount the customer sees. Rules that count
	 * the total after discounts are left out, so this never depends on itself.
	 *
	 * @param array $ctx From build_context(), before 'after_cut' is filled in.
	 * @return float
	 */
	private static function rule_discount_total( array $ctx ) {
		$rules = array();
		foreach ( self::active_rules() as $i => $rule ) {
			if ( 'after' !== $rule['total_basis'] ) {
				$rules[ $i ] = $rule;
			}
		}
		$sum = 0.0;
		foreach ( self::fee_lines( $ctx, $rules ) as $line ) {
			if ( 'discount' === $line['type'] ) {
				$sum += (float) $line['shown'];
			}
		}
		return $sum;
	}

	/**
	 * How much a Buy X get Y rule takes off, in the amount the customer sees (with or without tax).
	 *
	 * The items that count are the cart lines matching the item boxes (all items when none is filled in).
	 * In every group of X+Y of them the cheapest Y get the discount (100% = free). With "repeat" off
	 * there is one group at most. The cheapest units of the whole set are used, so mixed prices work.
	 *
	 * @param array $rule The rule.
	 * @param array $ctx  From context().
	 * @return float
	 */
	private static function bogo_discount( array $rule, array $ctx ) {
		$buy   = max( 1, (int) $rule['bogo_buy'] );
		$get   = max( 1, (int) $rule['bogo_get'] );
		$pct   = min( 100, max( 0, (float) $rule['bogo_percent'] ) );
		$lines = array();
		$units = 0;
		foreach ( (array) $ctx['lines'] as $line ) {
			if ( self::line_matches( $rule, $line ) ) {
				$lines[] = $line;
				$units  += (int) $line['qty'];
			}
		}

		$group  = $buy + $get;
		$groups = ! empty( $rule['bogo_repeat'] ) ? (int) floor( $units / $group ) : ( $units >= $group ? 1 : 0 );
		$free   = $groups * $get;
		if ( $free <= 0 ) {
			return 0.0;
		}

		usort( $lines, function ( $a, $b ) {
			return $a['unit'] <=> $b['unit'];
		} );
		$total = 0.0;
		foreach ( $lines as $line ) {
			if ( $free <= 0 ) {
				break;
			}
			$take   = min( $free, (int) $line['qty'] );
			$total += $take * (float) $line['unit'];
			$free  -= $take;
		}
		return round( $total * $pct / 100, 4 );
	}

	/**
	 * How much a quantity-levels rule takes off, in the amount the customer sees.
	 *
	 * The matching items are grouped by product (the variations of a product count together). For each
	 * product the highest level it reaches is used: "3 = 5, 10 = 10" gives 5% off from 3 pieces and 10% off
	 * from 10 pieces. The value is a percent of that product's lines, or an amount off each piece.
	 *
	 * @param array $rule The rule.
	 * @param array $ctx  From context().
	 * @return float
	 */
	private static function tier_discount( array $rule, array $ctx ) {
		$tiers = self::parse_tiers( $rule['tiers'], 'percent' === $rule['tier_type'] );
		if ( ! $tiers ) {
			return 0.0;
		}
		$groups = array();
		foreach ( (array) $ctx['lines'] as $line ) {
			if ( ! self::line_matches( $rule, $line ) ) {
				continue;
			}
			$pid = (int) $line['pid'];
			if ( ! isset( $groups[ $pid ] ) ) {
				$groups[ $pid ] = array(
					'qty'   => 0,
					'total' => 0.0,
				);
			}
			$groups[ $pid ]['qty']   += (int) $line['qty'];
			$groups[ $pid ]['total'] += (float) $line['total'];
		}
		$sum = 0.0;
		foreach ( $groups as $group ) {
			$value = null;
			foreach ( $tiers as $tier ) {
				if ( $group['qty'] >= $tier[0] ) {
					$value = (float) $tier[1];
				}
			}
			if ( null === $value ) {
				continue;
			}
			$sum += 'fixed' === $rule['tier_type'] ? min( $group['total'], $value * $group['qty'] ) : $group['total'] * $value / 100;
		}
		return round( $sum, 4 );
	}

	/**
	 * What one discount rule takes off a cart whose conditions it already matches, in the amount the
	 * customer sees. 0 when there is nothing to take off.
	 *
	 * @param array $rule A discount rule.
	 * @param array $ctx  From context().
	 * @param array $rctx The context scoped to the rule's items.
	 * @return float
	 */
	private static function discount_amount( array $rule, array $ctx, array $rctx ) {
		if ( 'bogo' === $rule['action'] ) {
			return self::bogo_discount( $rule, $ctx );
		}
		if ( 'qty_tiers' === $rule['action'] ) {
			return self::tier_discount( $rule, $ctx );
		}
		$amount = (float) $rule['amount'];
		// What the percent or amount is worked out on: the whole cart or the matching items (without sale items when asked).
		$base = $rctx['subtotal'];
		if ( ! empty( $rule['exclude_sale'] ) && 'matching' !== $rule['scope'] ) {
			$base = 0.0;
			foreach ( (array) $ctx['lines'] as $line ) {
				if ( empty( $line['sale'] ) ) {
					$base += (float) $line['total'];
				}
			}
		}
		if ( ( 'matching' === $rule['scope'] || ! empty( $rule['exclude_sale'] ) ) && $base <= 0 ) {
			return 0.0;
		}
		if ( 'cart_tiers' === $rule['action'] ) {
			// One rule, several levels: the highest level the cart total reaches gives the discount.
			$value = self::level_value( $rule, self::total_for( $rule, $rctx ) );
			if ( null === $value ) {
				return 0.0;
			}
			$shown = 'fixed' === $rule['level_type'] ? min( $value, $base ) : $base * $value / 100;
		} else {
			$shown = 'discount_percent' === $rule['action'] ? $base * $amount / 100 : min( $amount, $base );
		}
		$is_percent = 'discount_percent' === $rule['action'] || ( 'cart_tiers' === $rule['action'] && 'percent' === $rule['level_type'] );
		if ( $is_percent && '' !== $rule['max_discount'] && (float) $rule['max_discount'] > 0 ) {
			$shown = min( $shown, (float) $rule['max_discount'] );
		}
		return (float) $shown;
	}

	/**
	 * Add the matching discounts (negative lines) and costs (positive lines) to the cart totals.
	 *
	 * @param WC_Cart $cart The cart.
	 */
	public static function apply_fees( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		$rules = self::active_rules();
		if ( ! $rules ) {
			return;
		}
		$ctx = self::context();
		if ( ! $ctx || $ctx['subtotal_ex'] <= 0 ) {
			return;
		}
		foreach ( self::fee_lines( $ctx, $rules ) as $line ) {
			$cart->add_fee( $line['label'], $line['fee'], $line['taxable'] );
		}
	}

	/**
	 * The discount and cost lines the rules give a cart. This is what apply_fees() adds to the cart, and what the
	 * admin test and the order log read, so all three always agree.
	 *
	 * Each line: idx (position of the rule), rule, type (discount or fee), label (unique), shown (the amount the
	 * customer sees, positive), fee (the signed value given to add_fee), taxable.
	 *
	 * @param array      $ctx   From context().
	 * @param array|null $rules Active rules; null = look them up.
	 * @return array
	 */
	private static function fee_lines( array $ctx, $rules = null ) {
		$rules = null === $rules ? self::active_rules() : $rules;
		$out   = array();
		if ( ! $rules || $ctx['subtotal_ex'] <= 0 ) {
			return $out;
		}

		$actions   = self::actions();
		$tax_on    = function_exists( 'wc_tax_enabled' ) && wc_tax_enabled();
		// How much bigger the number the customer sees is than the one without tax (1 when tax is not shown).
		$ratio     = $ctx['subtotal_ex'] > 0 ? $ctx['subtotal'] / $ctx['subtotal_ex'] : 1;
		$discounts = array();
		$costs     = array();
		$stop      = self::stop_index( $ctx, $rules );

		foreach ( $rules as $idx => $rule ) {
			$kind = $actions[ $rule['action'] ][1];
			if ( ! in_array( $kind, array( 'discount', 'fee' ), true ) || self::is_stopped( $rule, $idx, $stop ) ) {
				continue;
			}
			// A discount limited to the matching items looks at those items only.
			$rctx = self::scoped( $rule, $ctx );
			if ( ! self::matches( $rule, $rctx ) ) {
				continue;
			}
			if ( 'discount' === $kind ) {
				$shown = self::discount_amount( $rule, $ctx, $rctx );
				if ( $shown > 0 ) {
					$discounts[] = array( $idx, $rule, $shown );
				}
			} else {
				$amount  = (float) $rule['amount'];
				$value   = 'fee_percent' === $rule['action'] ? $ctx['subtotal_ex'] * $amount / 100 : $amount;
				$costs[] = array( $idx, $rule, $value );
			}
		}

		// Several discounts match: the biggest one only, or all of them.
		if ( count( $discounts ) > 1 && 'all' !== self::get()['stack'] ) {
			usort( $discounts, function ( $a, $b ) {
				// On a tie the higher rule wins.
				return $b[2] <=> $a[2] ?: $a[0] <=> $b[0];
			} );
			$discounts = array( $discounts[0] );
		}

		$used      = array();
		$remaining = $ctx['subtotal'];
		foreach ( $discounts as $triple ) {
			list( $idx, $rule, $shown ) = $triple;
			$shown = min( $shown, $remaining );
			if ( $shown <= 0 ) {
				continue;
			}
			$remaining -= $shown;
			// A taxable negative line lowers the tax too, so the customer gets the amount shown off.
			$value = $tax_on && $ratio > 0 ? $shown / $ratio : $shown;
			$out[] = array(
				'idx'     => $idx,
				'rule'    => $rule,
				'type'    => 'discount',
				'label'   => self::unique_label( self::label( $rule ), $used ),
				'shown'   => $shown,
				'fee'     => -1 * round( $value, wc_get_price_decimals() + 2 ),
				'taxable' => $tax_on,
			);
		}

		foreach ( $costs as $triple ) {
			list( $idx, $rule, $value ) = $triple;
			if ( $value <= 0 ) {
				continue;
			}
			$out[] = array(
				'idx'     => $idx,
				'rule'    => $rule,
				'type'    => 'fee',
				'label'   => self::unique_label( self::label( $rule ), $used ),
				'shown'   => $value,
				'fee'     => round( $value, wc_get_price_decimals() + 2 ),
				'taxable' => ! empty( $rule['taxable'] ),
			);
		}
		return $out;
	}

	/** WooCommerce refuses two lines with the same name, so repeat names get a number. */
	private static function unique_label( $label, array &$used ) {
		$base = $label;
		$n    = 1;
		while ( isset( $used[ sanitize_title( $label ) ] ) ) {
			++$n;
			$label = $base . ' (' . $n . ')';
		}
		$used[ sanitize_title( $label ) ] = true;
		return $label;
	}
}
