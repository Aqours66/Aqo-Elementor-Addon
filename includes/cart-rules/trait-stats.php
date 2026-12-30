<?php
/**
 * Cart Rules: per-rule stats (times used, discount given, revenue influenced).
 *
 * Part of Imagint_Cart_Rules (includes/class-cart-rules.php), which uses this trait.
 * Built on the order log: every order remembers which rules were applied to it
 * (META_USE holds the rule ids, META_APPLIED holds the amount each rule took off).
 * The numbers are added up from those orders, so a cancelled, failed or refunded
 * order drops out by itself, the same way the usage limits count.
 *
 * The result is cached for an hour and cleared when an order changes status or is refunded.
 * Constants (STATS_CACHE, STATS_MAX_ORDERS) stay in the class.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Cart_Rules_Stats {

	/**
	 * Per-request copy of the stats.
	 *
	 * @var array|null
	 */
	private static $stats_memo = null;

	/** Forget the saved stats (an order changed, so they are worked out again next time they are needed). */
	public static function flush_stats() {
		self::$stats_memo = null;
		delete_transient( self::STATS_CACHE );
	}

	/**
	 * Stats of every rule that has been used.
	 *
	 * @return array array(
	 *     'rules'  => uid => array( 'uses', 'discount', 'fees', 'revenue', 'known', 'last' ),
	 *     'time'   => when it was worked out,
	 *     'orders' => how many orders were read,
	 *     'capped' => true when there were more orders than STATS_MAX_ORDERS (the newest ones are counted),
	 * )
	 */
	public static function rule_stats() {
		if ( null !== self::$stats_memo ) {
			return self::$stats_memo;
		}
		$empty = array(
			'rules'  => array(),
			'time'   => 0,
			'orders' => 0,
			'capped' => false,
		);
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return $empty;
		}
		$cached = get_transient( self::STATS_CACHE );
		if ( is_array( $cached ) && isset( $cached['rules'] ) ) {
			self::$stats_memo = $cached;
			return $cached;
		}
		$stats = self::collect_stats( $empty );
		set_transient( self::STATS_CACHE, $stats, HOUR_IN_SECONDS );
		self::$stats_memo = $stats;
		return $stats;
	}

	/**
	 * Read the orders that had a rule applied and add the numbers up.
	 *
	 * Uses counts every order with the rule. Discount and costs only come from orders placed since the
	 * amounts were recorded (known = how many of the uses have them). Revenue is the order total minus
	 * what was refunded.
	 *
	 * @param array $stats Empty result to fill.
	 * @return array
	 */
	private static function collect_stats( array $stats ) {
		$statuses = (array) apply_filters( 'imagint_cart_rules_usage_statuses', array( 'processing', 'on-hold', 'completed' ) );
		$per_page = 200;
		$max      = (int) self::STATS_MAX_ORDERS;
		$paged    = 1;

		while ( true ) {
			$orders = wc_get_orders(
				array(
					'status'     => $statuses,
					'limit'      => $per_page,
					'paged'      => $paged,
					'orderby'    => 'date',
					'order'      => 'DESC',
					'meta_query' => array(
						array(
							'key'     => self::META_USE,
							'compare' => 'EXISTS',
						),
					),
				)
			);
			if ( ! $orders ) {
				break;
			}

			foreach ( $orders as $order ) {
				if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
					continue;
				}
				if ( $stats['orders'] >= $max ) {
					$stats['capped'] = true;
					break 2;
				}
				++$stats['orders'];

				$uids = array();
				foreach ( (array) $order->get_meta( self::META_USE, false ) as $meta ) {
					$data = is_object( $meta ) && method_exists( $meta, 'get_data' ) ? $meta->get_data() : array();
					if ( isset( $data['value'] ) && '' !== (string) $data['value'] ) {
						$uids[ (string) $data['value'] ] = true;
					}
				}
				if ( ! $uids ) {
					continue;
				}

				// What each rule did to this order (only orders placed since the amounts were recorded have it).
				$by_uid = array();
				$log    = $order->get_meta( self::META_APPLIED );
				if ( is_array( $log ) && ! empty( $log['rules'] ) ) {
					foreach ( (array) $log['rules'] as $row ) {
						if ( is_array( $row ) && ! empty( $row['uid'] ) && isset( $row['value'] ) ) {
							$by_uid[ (string) $row['uid'] ] = $row;
						}
					}
				}

				$net  = max( 0.0, (float) $order->get_total() - (float) $order->get_total_refunded() );
				$date = $order->get_date_created();
				$time = $date ? (int) $date->getTimestamp() : 0;

				foreach ( array_keys( $uids ) as $uid ) {
					if ( ! isset( $stats['rules'][ $uid ] ) ) {
						$stats['rules'][ $uid ] = array(
							'uses'     => 0,
							'discount' => 0.0,
							'fees'     => 0.0,
							'revenue'  => 0.0,
							'known'    => 0,
							'last'     => 0,
						);
					}
					$r             = &$stats['rules'][ $uid ];
					$r['uses']    += 1;
					$r['revenue'] += $net;
					$r['last']     = max( $r['last'], $time );
					if ( isset( $by_uid[ $uid ] ) ) {
						$r['known'] += 1;
						$value       = (float) $by_uid[ $uid ]['value'];
						if ( isset( $by_uid[ $uid ]['type'] ) && 'discount' === $by_uid[ $uid ]['type'] ) {
							$r['discount'] += $value;
						} elseif ( isset( $by_uid[ $uid ]['type'] ) && 'fee' === $by_uid[ $uid ]['type'] ) {
							$r['fees'] += $value;
						}
					}
					unset( $r );
				}
			}

			if ( count( $orders ) < $per_page ) {
				break;
			}
			++$paged;
		}

		$stats['time'] = time();
		return $stats;
	}

	/**
	 * The one-line stats text for a rule, for the rule list in the admin.
	 *
	 * @param string $uid Id of the rule.
	 * @return array array( 'text' => short line, 'title' => longer hover text )
	 */
	public static function stats_line( $uid ) {
		$uid   = (string) $uid;
		$stats = self::rule_stats();
		if ( '' === $uid || empty( $stats['rules'][ $uid ] ) ) {
			return array(
				'text'  => __( 'Not used yet', 'elementor-addon' ),
				'title' => '',
			);
		}
		$r = $stats['rules'][ $uid ];

		/* translators: %d: number of orders that used the rule */
		$parts = array( sprintf( _n( 'Used %d time', 'Used %d times', (int) $r['uses'], 'elementor-addon' ), (int) $r['uses'] ) );
		if ( $r['known'] > 0 ) {
			if ( $r['discount'] > 0 ) {
				/* translators: %s: total discount given */
				$parts[] = sprintf( __( 'Discount given %s', 'elementor-addon' ), self::plain_price( $r['discount'] ) );
			}
			if ( $r['fees'] > 0 ) {
				/* translators: %s: total costs added */
				$parts[] = sprintf( __( 'Costs added %s', 'elementor-addon' ), self::plain_price( $r['fees'] ) );
			}
		}
		/* translators: %s: total of the orders that used the rule */
		$parts[] = sprintf( __( 'Revenue influenced %s', 'elementor-addon' ), self::plain_price( $r['revenue'] ) );

		$title = array();
		if ( $r['known'] < $r['uses'] ) {
			/* translators: 1: orders with the amount recorded, 2: orders that used the rule */
			$title[] = sprintf( __( 'The amount taken off is known for %1$d of %2$d orders. Older orders only count as uses and revenue.', 'elementor-addon' ), (int) $r['known'], (int) $r['uses'] );
		}
		if ( $r['last'] > 0 ) {
			/* translators: %s: how long ago */
			$title[] = sprintf( __( 'Last used %s ago.', 'elementor-addon' ), human_time_diff( $r['last'], time() ) );
		}

		return array(
			'text'  => implode( ' · ', $parts ),
			'title' => implode( ' ', $title ),
		);
	}
}
