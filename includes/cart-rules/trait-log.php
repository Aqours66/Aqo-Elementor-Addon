<?php
/**
 * Cart Rules: What the rules do to a cart (used by the admin test), and the log of rules applied to an order.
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

trait Imagint_Cart_Rules_Log {

	/**
	 * Go through every saved rule and say what it does to this cart, or why it does nothing.
	 *
	 * Each row: name, what (the action), state, text and amount. States:
	 *   applied     the rule is working on this cart
	 *   matched     the conditions match but it has no effect (for example a bigger discount is used instead)
	 *   stopped     the conditions match but a higher rule has "stop processing other rules"
	 *   no          a condition does not match (text lists them)
	 *   off         switched off
	 *   incomplete  something it needs is missing
	 * Discounts and costs come from fee_lines(), so they are exactly what the cart shows.
	 *
	 * @param array $ctx    From context() or build_context().
	 * @param array $chosen Shipping rates picked, like "flat_rate:5" (used by the shipping rules).
	 * @return array array( rows, discount, cost, subtotal )
	 */
	public static function evaluate( array $ctx, array $chosen = array() ) {
		$actions  = self::actions();
		$data     = self::get();
		$lines    = self::fee_lines( $ctx, self::active_rules() );
		$by_idx   = array();
		$biggest  = 0.0;
		$discount = 0.0;
		$cost     = 0.0;
		foreach ( $lines as $line ) {
			$by_idx[ $line['idx'] ] = $line;
			if ( 'discount' === $line['type'] ) {
				$discount += $line['shown'];
				$biggest   = max( $biggest, $line['shown'] );
			} else {
				$cost += $line['shown'];
			}
		}
		$titles = null;
		$rows   = array();
		$check  = $ctx;
		if ( $chosen ) {
			$check['chosen'] = $chosen;
		}
		$stop = self::stop_index( $check );

		foreach ( $data['rules'] as $i => $rule ) {
			$action = isset( $actions[ $rule['action'] ] ) ? $actions[ $rule['action'] ] : null;
			$row    = array(
				'name'   => '' !== $rule['name'] ? $rule['name'] : ( $action ? self::label( $rule ) : __( 'Rule', 'elementor-addon' ) ),
				'what'   => $action ? $action[0] : '',
				'state'  => 'no',
				'text'   => '',
				'amount' => '',
				'uid'    => (string) $rule['uid'],
				'type'   => '',
				'value'  => 0.0,
			);

			$code = self::inactive_reason( $rule );
			if ( '' !== $code ) {
				$row['state'] = 'off' === $code ? 'off' : 'incomplete';
				$row['text']  = self::reason_text( $code );
				$rows[]       = $row;
				continue;
			}

			$kind = $action[1];
			$why  = array();

			if ( self::is_stopped( $rule, $i, $stop ) && self::matches( $rule, 'discount' === $kind ? self::scoped( $rule, $check ) : $check ) ) {
				$by            = $data['rules'][ $stop ];
				$row['state']  = 'stopped';
				/* translators: 1: rule number, 2: rule name */
				$row['text']   = sprintf( __( 'Skipped: rule #%1$d "%2$s" applies and stops the rules below it.', 'elementor-addon' ), $stop + 1, self::label( $by ) );
				$rows[]        = $row;
				continue;
			}

			if ( 'discount' === $kind || 'fee' === $kind ) {
				if ( isset( $by_idx[ $i ] ) ) {
					$line         = $by_idx[ $i ];
					$row['state'] = 'applied';
					$row['type']  = 'discount' === $line['type'] ? 'discount' : 'fee';
					$row['value'] = (float) $line['shown'];
					if ( 'discount' === $line['type'] ) {
						/* translators: %s: amount */
						$row['text']   = sprintf( __( 'Takes %s off the cart.', 'elementor-addon' ), self::plain_price( $line['shown'] ) );
						$row['amount'] = '-' . self::plain_price( $line['shown'] );
					} else {
						/* translators: %s: amount */
						$row['text']   = sprintf( __( 'Adds %s to the cart.', 'elementor-addon' ), self::plain_price( $line['shown'] ) );
						$row['amount'] = '+' . self::plain_price( $line['shown'] );
					}
				} else {
					self::matches( $rule, self::scoped( $rule, $ctx ), false, $why );
					if ( $why ) {
						$row['text'] = implode( ' ', $why );
					} else {
						$row['state'] = 'matched';
						if ( 'discount' === $kind && $biggest > 0 && 'all' !== $data['stack'] ) {
							$row['text'] = __( 'The conditions match, but another discount is bigger and the setting is to give only the biggest one.', 'elementor-addon' );
						} else {
							$row['text'] = __( 'The conditions match, but there is nothing to take off or add yet (for example not enough items).', 'elementor-addon' );
						}
					}
				}
				$rows[] = $row;
				continue;
			}

			// Block checkout under a minimum: the conditions say who it is for, the minimum says whether it blocks now.
			if ( 'block' === $kind ) {
				if ( ! self::matches( $rule, $ctx, false, $why ) ) {
					$row['text'] = implode( ' ', $why );
					$rows[]      = $row;
					continue;
				}
				$status = self::block_status( $rule, $ctx );
				if ( $status['fail'] ) {
					$row['state'] = 'applied';
					/* translators: %s: the message the customer sees */
					$row['text'] = sprintf( __( 'Blocks checkout. The customer sees: %s', 'elementor-addon' ), wp_strip_all_tags( $status['message'] ) );
				} else {
					$row['state'] = 'matched';
					/* translators: 1: what the cart has, 2: the minimum */
					$row['text'] = sprintf( __( 'The conditions match and the minimum is reached (%1$s, minimum %2$s), so checkout is open.', 'elementor-addon' ), $status['current_text'], $status['min_text'] );
				}
				$rows[] = $row;
				continue;
			}

			// The other kinds only need their conditions.
			$check = $ctx;
			if ( 'shipping' === $kind ) {
				$check['chosen'] = $chosen;
			}
			if ( ! self::matches( $rule, $check, false, $why ) ) {
				$row['text'] = implode( ' ', $why );
				$rows[]      = $row;
				continue;
			}
			$row['state'] = 'applied';

			switch ( $rule['action'] ) {
				case 'free_shipping':
					$row['text'] = __( 'Shipping is free (pickup stays as it is).', 'elementor-addon' );
					break;
				case 'shipping_add':
					/* translators: %s: amount */
					$row['text']   = sprintf( __( 'Adds %s to shipping.', 'elementor-addon' ), self::plain_price( $rule['amount'] ) );
					$row['amount'] = '+' . self::plain_price( $rule['amount'] );
					$row['type']   = 'fee';
					$row['value']  = (float) $rule['amount'];
					break;
				case 'hide_shipping':
					$titles = null === $titles ? self::method_titles() : $titles;
					$names  = array();
					foreach ( (array) $rule['hide_methods'] as $key ) {
						$names[] = isset( $titles[ $key ] ) ? $titles[ $key ] : $key;
					}
					if ( 'only' === $rule['hide_mode'] ) {
						/* translators: %s: shipping method names */
						$row['text'] = sprintf( __( 'Shows only: %s (when one of them is available).', 'elementor-addon' ), implode( ', ', $names ) );
					} else {
						/* translators: %s: shipping method names */
						$row['text'] = sprintf( __( 'Hides: %s (as long as another method is left).', 'elementor-addon' ), implode( ', ', $names ) );
					}
					break;
				case 'hide_payment':
					$gateways = self::payment_gateway_choices();
					$names    = array();
					foreach ( (array) $rule['hide_pay_methods'] as $key ) {
						$names[] = isset( $gateways[ $key ] ) ? $gateways[ $key ] : $key;
					}
					if ( 'only' === $rule['hide_pay_mode'] ) {
						/* translators: %s: payment method names */
						$row['text'] = sprintf( __( 'Shows only: %s (when one of them is available).', 'elementor-addon' ), implode( ', ', $names ) );
					} else {
						/* translators: %s: payment method names */
						$row['text'] = sprintf( __( 'Hides: %s (as long as another method is left).', 'elementor-addon' ), implode( ', ', $names ) );
					}
					break;
				case 'order_bump':
					$product = self::bump_product_for( $rule );
					if ( ! $product ) {
						$row['state'] = 'matched';
						$row['text']  = __( 'The conditions match, but the offered product cannot be bought right now.', 'elementor-addon' );
					} else {
						/* translators: %s: product name */
						$row['text'] = sprintf( __( 'Offers "%s" above the Place order button.', 'elementor-addon' ), wp_strip_all_tags( $product->get_name() ) );
					}
					break;
				case 'free_gift':
					$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $rule['gift_product'] ) : null;
					$qty     = max( 1, (int) $rule['gift_qty'] );
					if ( ! $product ) {
						$row['state'] = 'matched';
						$row['text']  = __( 'The conditions match, but the gift product no longer exists.', 'elementor-addon' );
					} elseif ( $product->is_type( 'variable' ) || ! $product->is_purchasable() || ! $product->is_in_stock() || ! $product->has_enough_stock( $qty ) ) {
						$row['state'] = 'matched';
						$row['text']  = __( 'The conditions match, but the gift is not added: it is out of stock, cannot be bought, or is a variable product.', 'elementor-addon' );
					} else {
						/* translators: 1: gift name, 2: quantity */
						$row['text'] = sprintf( __( 'Adds the gift "%1$s" x %2$d at 0.', 'elementor-addon' ), wp_strip_all_tags( $product->get_name() ), $qty );
					}
					break;
				case 'tax_exempt':
					$row['text'] = __( 'No tax for this customer.', 'elementor-addon' );
					break;
				case 'coupon':
					/* translators: 1: what the coupon is worth, like "10% off", 2: when it is given */
					$row['text'] = sprintf( __( 'Earns a coupon for %1$s on the next order (%2$s).', 'elementor-addon' ), html_entity_decode( self::coupon_worth( $rule ), ENT_QUOTES, 'UTF-8' ), 'completed' === $rule['coupon_when'] ? __( 'once the order is completed', 'elementor-addon' ) : __( 'once the order is paid', 'elementor-addon' ) );
					break;
			}
			$rows[] = $row;
		}

		return array(
			'rows'     => $rows,
			'discount' => $discount,
			'cost'     => $cost,
			'subtotal' => (float) $ctx['subtotal'],
		);
	}

	/**
	 * At checkout: remember which rules were applied to the order, for the shop owner. Uses the same working
	 * out as the cart, so the list is what the customer saw.
	 *
	 * @param WC_Order $order Order being created.
	 * @param array    $data  Checkout data (empty for the block checkout).
	 */
	public static function record_applied_rules( $order, $data = array() ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'update_meta_data' ) ) {
			return;
		}
		// The block checkout can run this more than once for the same draft order: start from a clean list of used rules.
		$order->delete_meta_data( self::META_USE );
		if ( ! self::active_rules() ) {
			return;
		}
		$ctx = self::context();
		if ( ! $ctx || $ctx['qty'] <= 0 ) {
			return;
		}
		if ( method_exists( $order, 'get_payment_method' ) && '' !== (string) $order->get_payment_method() ) {
			$ctx['payment'] = sanitize_key( (string) $order->get_payment_method() );
		}
		$chosen = array();
		if ( method_exists( $order, 'get_shipping_methods' ) ) {
			foreach ( $order->get_shipping_methods() as $ship ) {
				$instance = (int) $ship->get_instance_id();
				$chosen[] = $instance ? $ship->get_method_id() . ':' . $instance : (string) $ship->get_method_id();
			}
		}
		$log = array();
		foreach ( self::evaluate( $ctx, $chosen )['rows'] as $row ) {
			if ( 'applied' === $row['state'] && ( 'order_bump' !== self::rule_action_by_uid( $row['uid'] ) || self::bump_in_cart( $row['uid'] ) ) ) {
				$log[] = array(
					'name'   => $row['name'],
					'what'   => $row['what'],
					'text'   => $row['text'],
					'amount' => $row['amount'],
					'uid'    => $row['uid'],
					'type'   => $row['type'],
					'value'  => (float) $row['value'],
				);
				// One use of the rule: the usage limits count these.
				if ( '' !== $row['uid'] ) {
					$order->add_meta_data( self::META_USE, $row['uid'] );
				}
			}
		}
		if ( $log ) {
			$order->update_meta_data(
				self::META_APPLIED,
				array(
					'time'  => time(),
					'rules' => $log,
				)
			);
		}
	}

	/**
	 * Block checkout: save what the classic checkout saves while the order is created (coupon rules earned,
	 * rules applied and usage counts). Runs just before payment, while the cart is still there.
	 *
	 * @param WC_Order $order Order being placed.
	 */
	public static function block_checkout_order( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'save' ) ) {
			return;
		}
		// The same draft order is reused after a failed payment, and the cart may have changed since.
		$order->delete_meta_data( self::META_RULES );
		$order->delete_meta_data( self::META_APPLIED );
		self::remember_coupon_rules( $order );
		self::record_applied_rules( $order );
		$order->save();
	}

	/** The action of the saved rule with this id. */
	private static function rule_action_by_uid( $uid ) {
		foreach ( self::get()['rules'] as $rule ) {
			if ( '' !== $uid && (string) $rule['uid'] === (string) $uid ) {
				return $rule['action'];
			}
		}
		return '';
	}

	/** The order screen in the admin: list the rules that were applied. */
	public static function show_order_rules( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return;
		}
		$log = $order->get_meta( self::META_APPLIED );
		if ( ! is_array( $log ) || empty( $log['rules'] ) ) {
			return;
		}
		echo '<div class="form-field form-field-wide imagint-order-rules"><strong>' . esc_html__( 'Cart rules applied', 'elementor-addon' ) . '</strong><ul style="margin:4px 0 0 18px;list-style:disc">';
		foreach ( (array) $log['rules'] as $row ) {
			if ( ! is_array( $row ) || empty( $row['name'] ) ) {
				continue;
			}
			$text = isset( $row['text'] ) ? (string) $row['text'] : '';
			echo '<li>' . esc_html( $row['name'] ) . ( '' !== $text ? ' &ndash; ' . esc_html( $text ) : '' ) . '</li>';
		}
		echo '</ul></div>';
	}
}
