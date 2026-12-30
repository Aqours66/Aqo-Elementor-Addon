<?php
/**
 * Cart Rules: Priority: the "Stop processing other rules" switch, and the report of which rules overlap
 * and which one wins.
 *
 * Priority is the order of the list: the top rule is #1.
 *
 * A rule with "stop" switched on, once it applies, skips the OFFERS below it (discounts, free shipping,
 * free gifts, next-order coupons). Costs, minimum order, hidden shipping methods and tax exemption are
 * restrictions or charges, so they are never skipped.
 *
 * Part of Imagint_Cart_Rules (includes/class-cart-rules.php), which uses this trait.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Cart_Rules_Priority {

	/** Can a higher "stop" rule skip this one? Only offers can be skipped. */
	private static function is_stoppable( array $rule ) {
		$kind = self::actions()[ $rule['action'] ][1];
		return in_array( $kind, array( 'discount', 'gift', 'coupon' ), true ) || 'free_shipping' === $rule['action'];
	}

	/** Does the rule really do something for this cart? A "stop" switch only counts when it does. */
	private static function rule_fires( array $rule, array $ctx ) {
		$kind = self::actions()[ $rule['action'] ][1];
		$rctx = 'discount' === $kind || 'fee' === $kind ? self::scoped( $rule, $ctx ) : $ctx;
		if ( ! self::matches( $rule, $rctx ) ) {
			return false;
		}
		if ( 'discount' === $kind ) {
			return self::discount_amount( $rule, $ctx, $rctx ) > 0;
		}
		if ( 'gift' === $kind ) {
			return (bool) self::gift_product_for( $rule );
		}
		return true;
	}

	/**
	 * The position of the first rule that stops the others on this cart, or null when none does.
	 *
	 * @param array      $ctx   From context().
	 * @param array|null $rules Active rules keyed by position; null = look them up.
	 * @return int|null
	 */
	private static function stop_index( array $ctx, $rules = null ) {
		$rules = null === $rules ? self::active_rules() : $rules;
		foreach ( $rules as $i => $rule ) {
			if ( ! empty( $rule['stop'] ) && self::rule_fires( $rule, $ctx ) ) {
				return $i;
			}
		}
		return null;
	}

	/** Is the rule at position $i skipped because of the "stop" rule at position $stop? */
	private static function is_stopped( array $rule, $i, $stop ) {
		return null !== $stop && $i > $stop && self::is_stoppable( $rule );
	}

	/** The active rules without the ones a higher "stop" rule skips on this cart. */
	private static function without_stopped( array $rules, array $ctx ) {
		$stop = self::stop_index( $ctx );
		foreach ( $rules as $i => $rule ) {
			if ( self::is_stopped( $rule, $i, $stop ) ) {
				unset( $rules[ $i ] );
			}
		}
		return $rules;
	}

	/* ------------------------------------------------------------
	 * Overlap report (admin)
	 * ---------------------------------------------------------- */

	/** Rules only compete with rules of the same group. An empty string means nothing competes. */
	private static function conflict_group( array $rule ) {
		$kind = self::actions()[ $rule['action'] ][1];
		if ( 'block' === $kind ) {
			return 'block-' . $rule['block_by'];
		}
		return 'tax' === $kind ? '' : $kind;
	}

	/** Two number ranges, '' = open end. True when no number is inside both. */
	private static function ranges_apart( $min_a, $max_a, $min_b, $max_b ) {
		return ( '' !== $max_a && '' !== $min_b && (float) $max_a < (float) $min_b )
			|| ( '' !== $max_b && '' !== $min_a && (float) $max_b < (float) $min_a );
	}

	/** The time of day of a rule as minute ranges (the end is not included); a window over midnight is two. */
	private static function time_windows( array $rule ) {
		$minutes = function ( $clock, $empty ) {
			return '' === $clock ? $empty : (int) substr( $clock, 0, 2 ) * 60 + (int) substr( $clock, 3, 2 );
		};
		$from = $minutes( (string) $rule['time_from'], 0 );
		$to   = $minutes( (string) $rule['time_to'], 1440 );
		if ( $from > $to ) {
			return array( array( $from, 1440 ), array( 0, $to ) );
		}
		return array( array( $from, $to ) );
	}

	private static function meta_list( $text ) {
		return array_filter( array_map( 'trim', preg_split( '/[,;\r\n]+/', strtolower( (string) $text ) ) ), 'strlen' );
	}

	/**
	 * Can the conditions of two rules NEVER be true together? Only sure cases return true; anything else
	 * is reported as a possible overlap (a cart can hold products of two categories at once, for example).
	 */
	private static function never_together( array $a, array $b ) {
		if ( ( '' !== $a['date_to'] && '' !== $b['date_from'] && $a['date_to'] < $b['date_from'] )
			|| ( '' !== $b['date_to'] && '' !== $a['date_from'] && $b['date_to'] < $a['date_from'] ) ) {
			return true;
		}

		// Days and times. A window over midnight belongs to two days, so days are only compared without one.
		$over_midnight = count( self::time_windows( $a ) ) > 1 || count( self::time_windows( $b ) ) > 1;
		if ( ! $over_midnight && $a['days'] && $b['days'] && ! array_intersect( $a['days'], $b['days'] ) ) {
			return true;
		}
		$meet = false;
		foreach ( self::time_windows( $a ) as $x ) {
			foreach ( self::time_windows( $b ) as $y ) {
				$meet = $meet || ( $x[0] < $y[1] && $y[0] < $x[1] );
			}
		}
		if ( ! $meet ) {
			return true;
		}

		// Cart total and pieces count the matching items only for a "matching items" rule, so those are not compared.
		if ( 'matching' !== $a['scope'] && 'matching' !== $b['scope'] ) {
			if ( $a['total_basis'] === $b['total_basis'] && self::ranges_apart( $a['min_subtotal'], $a['max_subtotal'], $b['min_subtotal'], $b['max_subtotal'] ) ) {
				return true;
			}
			if ( self::ranges_apart( $a['min_qty'], $a['max_qty'], $b['min_qty'], $b['max_qty'] ) ) {
				return true;
			}
		}
		if ( self::ranges_apart( $a['hist_min_orders'], $a['hist_max_orders'], $b['hist_min_orders'], $b['hist_max_orders'] )
			|| self::ranges_apart( $a['hist_min_spent'], $a['hist_max_spent'], $b['hist_min_spent'], $b['hist_max_spent'] ) ) {
			return true;
		}

		if ( ( 'guest' === $a['who'] && in_array( $b['who'], array( 'logged_in', 'roles' ), true ) )
			|| ( 'guest' === $b['who'] && in_array( $a['who'], array( 'logged_in', 'roles' ), true ) ) ) {
			return true;
		}

		if ( '' !== $a['meta_key'] && $a['meta_key'] === $b['meta_key'] ) {
			$ops = array( $a['meta_op'], $b['meta_op'] );
			if ( in_array( 'empty', $ops, true ) && array_intersect( $ops, array( 'is', 'not_empty' ) ) ) {
				return true;
			}
		}

		if ( $a['countries'] && $b['countries'] && ! array_intersect( $a['countries'], $b['countries'] ) ) {
			return true;
		}
		if ( '' !== $a['states'] && '' !== $b['states'] && ! array_intersect( preg_split( '/[\s,;]+/', $a['states'] ), preg_split( '/[\s,;]+/', $b['states'] ) ) ) {
			return true;
		}
		if ( $a['payment_methods'] && $b['payment_methods'] && ! array_intersect( $a['payment_methods'], $b['payment_methods'] ) ) {
			return true;
		}

		// "flat_rate" covers every "flat_rate:5".
		if ( $a['ship_methods'] && $b['ship_methods'] ) {
			$shared = false;
			foreach ( $a['ship_methods'] as $x ) {
				foreach ( $b['ship_methods'] as $y ) {
					$shared = $shared || $x === $y || 0 === strpos( $x, $y . ':' ) || 0 === strpos( $y, $x . ':' );
				}
			}
			if ( ! $shared ) {
				return true;
			}
		}

		// One rule needs a coupon that the other one refuses.
		foreach ( array( array( $a, $b ), array( $b, $a ) ) as $pair ) {
			list( $with, $without ) = $pair;
			if ( $with['cart_coupons'] && 'with' === $with['cart_coupon_mode'] && $without['cart_coupons'] && 'without' === $without['cart_coupon_mode']
				&& ( in_array( '*', $without['cart_coupons'], true ) || ! array_diff( $with['cart_coupons'], $without['cart_coupons'] ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** Does the rule apply to every cart (no condition at all)? */
	private static function is_unconditional( array $rule ) {
		$blank = self::blank_rule();
		$keys  = array( 'min_subtotal', 'max_subtotal', 'min_qty', 'max_qty', 'who', 'meta_key', 'hist_min_orders', 'hist_max_orders', 'hist_min_spent', 'hist_max_spent', 'cart_coupons', 'payment_methods', 'cats', 'products', 'tags', 'brands', 'attrs', 'ship_classes', 'ship_methods', 'countries', 'states', 'postcodes', 'date_from', 'date_to', 'days', 'time_from', 'time_to', 'limit_total', 'limit_customer' );
		foreach ( $keys as $key ) {
			if ( $rule[ $key ] !== $blank[ $key ] ) {
				return false;
			}
		}
		return true;
	}

	/** Which of two overlapping rules wins. $a is the higher one. Returns array( tone, sentence ). */
	private static function pair_verdict( array $a, $na, array $b, $nb, $stack ) {
		if ( ! empty( $a['stop'] ) && self::is_stoppable( $b ) ) {
			/* translators: 1: winning rule number, 2: skipped rule number */
			return array( 'win', sprintf( __( '#%1$d wins: it stops #%2$d.', 'elementor-addon' ), $na, $nb ) );
		}

		$verdict = null;
		$group   = self::conflict_group( $a );
		if ( $group !== self::conflict_group( $b ) ) {
			$group = '';
		}

		if ( 'discount' === $group ) {
			if ( 'all' === $stack ) {
				$verdict = array( 'both', __( 'Both apply: the two discounts are added together.', 'elementor-addon' ) );
			} elseif ( $a['action'] === $b['action'] && in_array( $a['action'], array( 'discount_percent', 'discount_fixed' ), true )
				&& $a['scope'] === $b['scope'] && 'cart' === $a['scope'] && $a['exclude_sale'] === $b['exclude_sale'] && '' === $a['max_discount'] && '' === $b['max_discount'] ) {
				$winner  = (float) $b['amount'] > (float) $a['amount'] ? $nb : $na;
				/* translators: %d: winning rule number */
				$verdict = array( 'win', sprintf( __( '#%d wins: it gives the bigger discount (on a tie the higher rule wins).', 'elementor-addon' ), $winner ) );
			} else {
				$verdict = array( 'depends', __( 'Depends on the cart: only the bigger discount is given (on a tie the higher rule wins).', 'elementor-addon' ) );
			}
		} elseif ( 'shipping' === $group && $a['action'] !== $b['action'] ) {
			/* translators: %d: winning rule number */
			$verdict = array( 'win', sprintf( __( '#%d wins: free shipping beats the extra shipping cost.', 'elementor-addon' ), 'free_shipping' === $a['action'] ? $na : $nb ) );
		} elseif ( 'hide' === $group || 'pay' === $group ) {
			/* translators: 1: first rule number, 2: second rule number */
			$verdict = array( 'both', sprintf( __( 'Both apply, #%1$d first and then #%2$d on what is left. A method is never removed if none would remain.', 'elementor-addon' ), $na, $nb ) );
		} elseif ( 'block-amount' === $group || 'block-qty' === $group ) {
			/* translators: %d: winning rule number */
			$verdict = array( 'win', sprintf( __( '#%d wins: when both are not reached, only the bigger minimum is shown.', 'elementor-addon' ), (float) $b['block_min'] > (float) $a['block_min'] ? $nb : $na ) );
		} elseif ( '' !== $group ) {
			$verdict = array( 'both', __( 'Both apply.', 'elementor-addon' ) );
		}

		// A stop switch lower down does not reach upwards.
		if ( ! empty( $b['stop'] ) && self::is_stoppable( $a ) ) {
			/* translators: 1: lower rule number, 2: higher rule number */
			$note    = sprintf( __( '#%1$d has "Stop" but cannot stop #%2$d above it. Move #%1$d higher if it should.', 'elementor-addon' ), $nb, $na );
			$verdict = $verdict ? array( $verdict[0], $verdict[1] . ' ' . $note ) : array( 'both', __( 'Both apply.', 'elementor-addon' ) . ' ' . $note );
		}
		return $verdict;
	}

	/**
	 * The saved rules that can apply to the same cart, and who wins. Rules that are switched off, not
	 * complete or past their end date are left out.
	 *
	 * @return array array( 'pairs' => list of array( a, b, name_a, name_b, tone, text ), 'warnings' => string[] )
	 */
	public static function overlap_report() {
		$data  = self::get();
		$today = self::today();
		$rules = array();
		foreach ( self::active_rules() as $i => $rule ) {
			if ( '' === $rule['date_to'] || $rule['date_to'] >= $today ) {
				$rules[ $i ] = $rule;
			}
		}

		$pairs    = array();
		$warnings = array();
		foreach ( $rules as $i => $a ) {
			foreach ( $rules as $j => $b ) {
				if ( $j <= $i ) {
					continue;
				}
				if ( self::never_together( $a, $b ) ) {
					continue;
				}
				$verdict = self::pair_verdict( $a, $i + 1, $b, $j + 1, $data['stack'] );
				if ( ! $verdict ) {
					continue;
				}
				$pairs[] = array(
					'a'      => $i + 1,
					'b'      => $j + 1,
					'name_a' => self::label( $a ),
					'name_b' => self::label( $b ),
					'tone'   => $verdict[0],
					'text'   => $verdict[1],
				);
			}

			if ( ! empty( $a['stop'] ) && self::is_unconditional( $a ) ) {
				$dead = array();
				foreach ( $rules as $j => $b ) {
					if ( $j > $i && self::is_stoppable( $b ) ) {
						$dead[] = '#' . ( $j + 1 );
					}
				}
				if ( $dead ) {
					/* translators: 1: rule number, 2: list of rule numbers */
					$warnings[] = sprintf( __( '#%1$d has "Stop" and no conditions, so whenever it has something to give, these never run: %2$s.', 'elementor-addon' ), $i + 1, implode( ', ', $dead ) );
				}
			}
			if ( ! empty( $a['stop'] ) && 'after' === $a['total_basis'] ) {
				/* translators: %d: rule number */
				$warnings[] = sprintf( __( '#%d has "Stop" and counts the cart total after discounts. Rules it skips are still taken off that total, so count it before discounts instead.', 'elementor-addon' ), $i + 1 );
			}
		}
		return array(
			'pairs'    => $pairs,
			'warnings' => $warnings,
		);
	}
}
