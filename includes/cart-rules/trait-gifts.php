<?php
/**
 * Cart Rules: Storefront: free gift lines in the cart.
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

trait Imagint_Cart_Rules_Gifts {

	/** True while the gifts are being added or removed, so the cart is not worked out again inside itself. */
	private static $busy = false;

	/** The gift product of a rule when it can be added now, or null. */
	private static function gift_product_for( array $rule ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $rule['gift_product'] ) : null;
		if ( ! $product || $product->is_type( 'variable' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return null;
		}
		return $product->has_enough_stock( max( 1, (int) $rule['gift_qty'] ) ) ? $product : null;
	}

	/**
	 * Keep the gift lines in line with the rules, before the cart totals are worked out.
	 *
	 * A gift is added when its rule matches (conditions are checked on the cart without the gifts),
	 * removed when it stops matching, and always has the quantity set in the rule. A customer who
	 * removes a gift gets it back as long as the rule still matches.
	 *
	 * @param WC_Cart $cart The cart.
	 */
	public static function sync_gifts( $cart ) {
		if ( self::$busy || ( is_admin() && ! defined( 'DOING_AJAX' ) ) ) {
			return;
		}
		if ( ! is_object( $cart ) || ! method_exists( $cart, 'get_cart' ) ) {
			return;
		}
		$rules    = self::rules_of_kind( 'gift' );
		$existing = array();
		foreach ( $cart->get_cart() as $cart_key => $item ) {
			if ( ! empty( $item['imagint_gift'] ) ) {
				$existing[ $cart_key ] = $item;
			}
		}
		if ( ! $rules && ! $existing ) {
			return;
		}

		self::$busy = true;

		// What the cart should hold: gift key => array( product id, variation id, variation attributes, quantity ).
		$want = array();
		$ctx  = $rules ? self::context() : null;
		if ( $ctx && $ctx['qty'] > 0 ) {
			$stop = self::stop_index( $ctx );
			foreach ( $rules as $i => $rule ) {
				if ( self::is_stopped( $rule, $i, $stop ) || ! self::matches( $rule, $ctx ) ) {
					continue;
				}
				$product = self::gift_product_for( $rule );
				if ( ! $product ) {
					continue;
				}
				$qty          = max( 1, (int) $rule['gift_qty'] );
				$is_variation = $product->is_type( 'variation' );
				$want[ 'g' . $i . '-' . $product->get_id() ] = array(
					$is_variation ? (int) $product->get_parent_id() : (int) $product->get_id(),
					$is_variation ? (int) $product->get_id() : 0,
					$is_variation ? (array) $product->get_variation_attributes() : array(),
					$qty,
				);
			}
		}

		foreach ( $existing as $cart_key => $item ) {
			$gift_key = (string) $item['imagint_gift'];
			if ( ! isset( $want[ $gift_key ] ) ) {
				$cart->remove_cart_item( $cart_key );
				continue;
			}
			if ( (int) $item['quantity'] !== (int) $want[ $gift_key ][3] ) {
				$cart->set_quantity( $cart_key, (int) $want[ $gift_key ][3], false );
			}
			unset( $want[ $gift_key ] );
		}
		foreach ( $want as $gift_key => $gift ) {
			$cart->add_to_cart( $gift[0], $gift[3], $gift[1], $gift[2], array( 'imagint_gift' => $gift_key ) );
		}

		self::$busy = false;
	}

	/**
	 * Price every gift line at 0. Runs late, so nothing else puts a price back.
	 *
	 * @param WC_Cart $cart The cart.
	 */
	public static function price_gifts( $cart ) {
		if ( ( is_admin() && ! defined( 'DOING_AJAX' ) ) || ! is_object( $cart ) || ! method_exists( $cart, 'get_cart' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( ! empty( $item['imagint_gift'] ) && ! empty( $item['data'] ) && is_object( $item['data'] ) ) {
				$item['data']->set_price( 0 );
			}
		}
	}

	/** A gift has no remove link in the cart or the mini cart. */
	public static function gift_remove_link( $link, $cart_item_key ) {
		if ( function_exists( 'WC' ) && WC()->cart ) {
			$item = WC()->cart->get_cart_item( $cart_item_key );
			if ( ! empty( $item['imagint_gift'] ) ) {
				return '';
			}
		}
		return $link;
	}

	/** A gift shows its quantity as plain text, not as a box to change. */
	public static function gift_quantity( $html, $cart_item_key, $cart_item = array() ) {
		if ( ! empty( $cart_item['imagint_gift'] ) ) {
			return '<span class="eaa-gift-qty">' . (int) $cart_item['quantity'] . '</span>';
		}
		return $html;
	}

	/** Cart and checkout blocks: the quantity of a gift cannot be changed. */
	public static function gift_editable( $editable, $product = null, $cart_item = array() ) {
		return ! empty( $cart_item['imagint_gift'] ) ? false : $editable;
	}

	/** A small "Free gift" label after the product name. */
	public static function gift_name( $name, $cart_item = array(), $cart_item_key = '' ) {
		if ( ! empty( $cart_item['imagint_gift'] ) ) {
			$name .= ' <span class="eaa-gift-badge" style="display:inline-block;margin-left:6px;padding:1px 8px;border-radius:99px;background:#e8f5e9;color:#1b5e20;font-size:.75em;font-weight:600;white-space:nowrap;">' . esc_html__( 'Free gift', 'elementor-addon' ) . '</span>';
		}
		return $name;
	}

	/** The order line of a gift is marked (hidden field), so it can be told apart in the order. */
	public static function gift_order_meta( $item, $cart_item_key, $values ) {
		if ( ! empty( $values['imagint_gift'] ) ) {
			$item->add_meta_data( '_imagint_free_gift', 'yes' );
		}
	}
}
