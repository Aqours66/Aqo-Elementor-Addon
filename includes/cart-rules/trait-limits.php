<?php
/**
 * Cart Rules: Day and time, usage limits and customer order history conditions.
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

trait Imagint_Cart_Rules_Limits {

	/** Request cache of usage_count(). */
	private static $usage_cache = array();

	/** Request cache of viewer_history(), by user id. */
	private static $history_cache = array();

	/** "14:30" from a typed time (a time input sends HH:MM), or '' when it is not a time. */
	public static function clock( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)(?::\d{2})?$/', $value, $m ) ) {
			return sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] );
		}
		return '';
	}

	/** Short name of a weekday (1 = Monday ... 7 = Sunday) in the site language. */
	public static function day_name( $iso ) {
		global $wp_locale;
		$index = (int) $iso % 7; // WordPress counts Sunday as 0.
		return $wp_locale ? $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $index ) ) : (string) $iso;
	}

	/** The site's date and time now (the admin test tool can pretend): date Y-m-d, time H:i, dow 1 = Monday ... 7 = Sunday. */
	private static function now_parts() {
		$date = self::today();
		$time = self::$sim && ! empty( self::$sim['time'] ) ? (string) self::$sim['time'] : current_time( 'H:i' );
		$day  = date_create( $date . ' 12:00:00', wp_timezone() );
		$dow  = $day ? (int) $day->format( 'N' ) : (int) current_time( 'N' );
		return array(
			'date' => $date,
			'time' => $time,
			'dow'  => $dow,
		);
	}

	/** Does a rule look at the day of the week or the time of day? */
	private static function has_schedule( array $rule ) {
		return ! empty( $rule['days'] ) || '' !== $rule['time_from'] || '' !== $rule['time_to'];
	}

	/**
	 * Is it a day and time the rule is for? The end time is not included (14:00 to 17:00 stops at 17:00). An end
	 * earlier than the start crosses midnight (22:00 to 02:00); the days then belong to the day the window starts.
	 *
	 * @param array $rule The rule.
	 * @return bool
	 */
	private static function schedule_matches( array $rule ) {
		$now  = self::now_parts();
		$days = array_map( 'intval', (array) $rule['days'] );
		$from = (string) $rule['time_from'];
		$to   = (string) $rule['time_to'];
		$t    = $now['time'];
		$dow  = $now['dow'];
		$prev = $dow > 1 ? $dow - 1 : 7;
		$ok   = function ( $day ) use ( $days ) {
			return ! $days || in_array( (int) $day, $days, true );
		};

		if ( '' !== $from && '' !== $to && $from > $to ) {
			return ( $t >= $from && $ok( $dow ) ) || ( $t < $to && $ok( $prev ) );
		}
		if ( ! $ok( $dow ) ) {
			return false;
		}
		if ( '' !== $from && $t < $from ) {
			return false;
		}
		if ( '' !== $to && $t >= $to ) {
			return false;
		}
		return true;
	}

	/** The day and time of a rule as words, like "on Sat, Sun between 14:00 and 17:00". */
	private static function schedule_text( array $rule ) {
		$parts = array();
		if ( ! empty( $rule['days'] ) ) {
			$names = array();
			foreach ( (array) $rule['days'] as $day ) {
				$names[] = self::day_name( $day );
			}
			/* translators: %s: day names, like Sat, Sun */
			$parts[] = sprintf( __( 'on %s', 'elementor-addon' ), implode( ', ', $names ) );
		}
		if ( '' !== $rule['time_from'] && '' !== $rule['time_to'] ) {
			/* translators: 1: start time, 2: end time */
			$parts[] = sprintf( __( 'between %1$s and %2$s', 'elementor-addon' ), $rule['time_from'], $rule['time_to'] );
		} elseif ( '' !== $rule['time_from'] ) {
			/* translators: %s: start time */
			$parts[] = sprintf( __( 'from %s', 'elementor-addon' ), $rule['time_from'] );
		} elseif ( '' !== $rule['time_to'] ) {
			/* translators: %s: end time */
			$parts[] = sprintf( __( 'until %s', 'elementor-addon' ), $rule['time_to'] );
		}
		return implode( ' ', $parts );
	}

	/** Changes when a rule's day and time window opens or closes, so shipping prices worked out outside it are not reused. */
	private static function schedule_signature() {
		$bits = '';
		foreach ( self::active_rules() as $i => $rule ) {
			if ( self::has_schedule( $rule ) ) {
				$bits .= $i . ( self::schedule_matches( $rule ) ? '1' : '0' ) . ',';
			}
		}
		return $bits;
	}

	/** Does a rule have a limit on how often it can be used? */
	private static function has_usage_limit( array $rule ) {
		return (int) $rule['limit_total'] > 0 || (int) $rule['limit_customer'] > 0;
	}

	/**
	 * How many times a rule has been used: orders that had it applied and are paid or waiting for payment by bank
	 * transfer (Processing, On hold, Completed). A cancelled, failed or refunded order gives the use back. Change the
	 * statuses with the imagint_cart_rules_usage_statuses filter.
	 *
	 * @param string $uid      Id of the rule.
	 * @param array  $customer Only this customer: array( 'customer_id' => 5 ) or array( 'billing_email' => 'a@b.com' ). Empty = everybody.
	 * @return int
	 */
	public static function usage_count( $uid, array $customer = array() ) {
		$uid = (string) $uid;
		if ( '' === $uid || ! function_exists( 'wc_get_orders' ) ) {
			return 0;
		}
		$key = $uid . '|' . wp_json_encode( $customer );
		if ( isset( self::$usage_cache[ $key ] ) ) {
			return self::$usage_cache[ $key ];
		}
		$args  = array_merge(
			array(
				'status'     => (array) apply_filters( 'imagint_cart_rules_usage_statuses', array( 'processing', 'on-hold', 'completed' ) ),
				'limit'      => 1,
				'paginate'   => true,
				'return'     => 'ids',
				'meta_query' => array(
					array(
						'key'   => self::META_USE,
						'value' => $uid,
					),
				),
			),
			$customer
		);
		$found = wc_get_orders( $args );
		$count = is_object( $found ) && isset( $found->total ) ? (int) $found->total : 0;

		// Recent unpaid orders hold a use for a while. The buyer's own order being paid for is left out.
		$minutes = (int) apply_filters( 'imagint_cart_rules_pending_minutes', 60 );
		if ( $minutes > 0 ) {
			$shop    = function_exists( 'WC' ) ? WC() : null;
			$session = isset( $shop->session ) ? $shop->session : null;
			$own     = $session ? array_filter( array( (int) $session->get( 'order_awaiting_payment' ), (int) $session->get( 'store_api_draft_order' ) ) ) : array();
			$pending = wc_get_orders(
				array_merge(
					$args,
					array(
						'status'       => array( 'pending' ),
						'date_created' => '>' . ( time() - $minutes * 60 ),
						'exclude'      => array_values( $own ),
					)
				)
			);
			$count  += is_object( $pending ) && isset( $pending->total ) ? (int) $pending->total : 0;
		}
		self::$usage_cache[ $key ] = $count;
		return $count;
	}

	/**
	 * Who is buying, for the "per customer" limit: a logged-in customer by account, a guest by billing email
	 * (known once it is typed at checkout). Empty when not known yet, and in the admin test tool.
	 *
	 * @return array Arguments for wc_get_orders().
	 */
	private static function usage_customer() {
		if ( self::$sim ) {
			return array();
		}
		if ( self::viewer_logged_in() ) {
			$id = (int) get_current_user_id();
			return $id > 0 ? array( 'customer_id' => $id ) : array();
		}
		$email = function_exists( 'WC' ) && WC()->customer ? strtolower( trim( (string) WC()->customer->get_billing_email() ) ) : '';
		return is_email( $email ) ? array( 'billing_email' => $email ) : array();
	}

	/**
	 * Which usage limits of a rule are used up, as sentences. Empty = still free (or the rule has no limit).
	 *
	 * @param array $rule The rule.
	 * @return string[]
	 */
	private static function usage_failures( array $rule ) {
		$out = array();
		$uid = (string) $rule['uid'];
		if ( '' === $uid || ! self::has_usage_limit( $rule ) ) {
			return $out;
		}
		$total = (int) $rule['limit_total'];
		if ( $total > 0 && self::usage_count( $uid ) >= $total ) {
			/* translators: %d: most number of uses */
			$out[] = sprintf( __( 'The limit of %d uses has been reached.', 'elementor-addon' ), $total );
		}
		$each = (int) $rule['limit_customer'];
		if ( $each > 0 ) {
			$customer = self::usage_customer();
			if ( $customer && self::usage_count( $uid, $customer ) >= $each ) {
				/* translators: %d: most number of uses per customer */
				$out[] = sprintf( __( 'This customer has already used it the most times allowed (%d).', 'elementor-addon' ), $each );
			}
		}
		return $out;
	}

	/** Changes when a limit is used up, so shipping prices worked out before it ran out are not reused. */
	private static function usage_signature() {
		$bits = '';
		foreach ( self::active_rules() as $i => $rule ) {
			if ( self::has_usage_limit( $rule ) ) {
				$bits .= $i . ( self::usage_failures( $rule ) ? '1' : '0' ) . ',';
			}
		}
		return $bits;
	}

	/** Does a rule look at the customer's order history? */
	private static function has_history_condition( array $rule ) {
		return '' !== $rule['hist_min_orders'] || '' !== $rule['hist_max_orders'] || '' !== $rule['hist_min_spent'] || '' !== $rule['hist_max_spent'];
	}

	/**
	 * What the visitor has bought before: array( 'orders' => int, 'spent' => float ).
	 *
	 * Orders are the customer's orders that are paid or waiting for payment by bank transfer (Processing, On hold,
	 * Completed); an unpaid, cancelled, failed or refunded order is not a "previous order", and neither is the order
	 * being placed now. Spent is WooCommerce's lifetime total of the customer's paid orders (with tax and shipping,
	 * as the customer paid it). Only a logged-in customer has a history: a guest counts as new (0 and 0), unless
	 * another plugin supplies a history with the imagint_cart_rules_customer_history filter (history, user id).
	 * The admin test tool uses the numbers typed in its form.
	 *
	 * @return array
	 */
	private static function viewer_history() {
		$none = array(
			'orders' => 0,
			'spent'  => 0.0,
		);
		if ( self::$sim ) {
			return self::viewer_logged_in() ? array(
				'orders' => (int) self::$sim['orders'],
				'spent'  => (float) self::$sim['spent'],
			) : $none;
		}
		$uid = self::viewer_logged_in() ? (int) get_current_user_id() : 0;
		if ( isset( self::$history_cache[ $uid ] ) ) {
			return self::$history_cache[ $uid ];
		}
		$have = $none;
		if ( $uid > 0 ) {
			if ( function_exists( 'wc_get_orders' ) ) {
				$statuses = (array) apply_filters( 'imagint_cart_rules_history_statuses', array( 'processing', 'on-hold', 'completed' ) );
				$found    = wc_get_orders(
					array(
						'customer_id' => $uid,
						'status'      => $statuses,
						'limit'       => 1,
						'paginate'    => true,
						'return'      => 'ids',
					)
				);
				$have['orders'] = is_object( $found ) && isset( $found->total ) ? (int) $found->total : 0;
			}
			if ( function_exists( 'wc_get_customer_total_spent' ) ) {
				$have['spent'] = (float) wc_get_customer_total_spent( $uid );
			}
		}
		$filtered = apply_filters( 'imagint_cart_rules_customer_history', $have, $uid );
		if ( is_array( $filtered ) && isset( $filtered['orders'], $filtered['spent'] ) ) {
			$have = array(
				'orders' => max( 0, (int) $filtered['orders'] ),
				'spent'  => max( 0.0, (float) $filtered['spent'] ),
			);
		}
		self::$history_cache[ $uid ] = $have;
		return $have;
	}

	/**
	 * Which history limits of a rule the visitor does not fit, as sentences. Empty = fits (or the rule has none).
	 *
	 * @param array $rule The rule.
	 * @return string[]
	 */
	private static function history_failures( array $rule ) {
		if ( ! self::has_history_condition( $rule ) ) {
			return array();
		}
		$have = self::viewer_history();
		$out  = array();
		if ( '' !== $rule['hist_min_orders'] && $have['orders'] < (int) $rule['hist_min_orders'] ) {
			/* translators: 1: previous orders of the customer, 2: lowest number allowed */
			$out[] = sprintf( __( 'The customer has %1$d previous orders, the minimum is %2$d.', 'elementor-addon' ), (int) $have['orders'], (int) $rule['hist_min_orders'] );
		}
		if ( '' !== $rule['hist_max_orders'] && $have['orders'] > (int) $rule['hist_max_orders'] ) {
			/* translators: 1: previous orders of the customer, 2: highest number allowed */
			$out[] = 0 === (int) $rule['hist_max_orders'] ? sprintf( __( 'It is for a first order only, but the customer has %d previous orders.', 'elementor-addon' ), (int) $have['orders'] ) : sprintf( __( 'The customer has %1$d previous orders, the maximum is %2$d.', 'elementor-addon' ), (int) $have['orders'], (int) $rule['hist_max_orders'] );
		}
		if ( '' !== $rule['hist_min_spent'] && $have['spent'] + 0.00001 < (float) $rule['hist_min_spent'] ) {
			/* translators: 1: lifetime spend of the customer, 2: lowest amount allowed */
			$out[] = sprintf( __( 'The customer has spent %1$s so far, the minimum is %2$s.', 'elementor-addon' ), self::plain_price( $have['spent'] ), self::plain_price( $rule['hist_min_spent'] ) );
		}
		if ( '' !== $rule['hist_max_spent'] && $have['spent'] - 0.00001 > (float) $rule['hist_max_spent'] ) {
			/* translators: 1: lifetime spend of the customer, 2: highest amount allowed */
			$out[] = sprintf( __( 'The customer has spent %1$s so far, the maximum is %2$s.', 'elementor-addon' ), self::plain_price( $have['spent'] ), self::plain_price( $rule['hist_max_spent'] ) );
		}
		return $out;
	}

	/** Changes when the customer's history changes, so shipping prices worked out for another history are not reused. */
	private static function history_signature() {
		foreach ( self::active_rules() as $rule ) {
			if ( self::has_history_condition( $rule ) ) {
				$have = self::viewer_history();
				return $have['orders'] . '/' . $have['spent'];
			}
		}
		return '';
	}
}
