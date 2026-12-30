<?php
/**
 * Cart Rules: Order bump, a "tick to add" offer above the Place order button.
 *
 * A rule with the action "order_bump" uses the same conditions as every other rule. Ticking the box
 * adds the product as its own cart line, priced by the rule. The price is always read from the saved
 * rule on the server, never from the browser. Like a free gift, a bump line does not count towards
 * the conditions of any rule.
 *
 * Classic checkout: printed by PHP inside the payment box. Block checkout: placed by script above the
 * Place order button, and the cart is changed through the Store API.
 *
 * Part of Imagint_Cart_Rules (includes/class-cart-rules.php), which uses this trait.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Cart_Rules_Bump {

	/** Most offers shown at once. */
	private static $max_bumps = 3;

	private static function bump_init() {
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'sync_bumps' ), 6 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'price_bumps' ), 100 );
		add_filter( 'woocommerce_cart_item_quantity', array( __CLASS__, 'bump_quantity' ), 11, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_editable', array( __CLASS__, 'bump_editable' ), 11, 3 );
		add_filter( 'woocommerce_cart_item_name', array( __CLASS__, 'bump_name' ), 11, 3 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'bump_order_meta' ), 10, 3 );

		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'print_bumps' ) );
		add_action( 'wc_ajax_imagint_bump', array( __CLASS__, 'ajax_bump' ) );
		add_action( 'wc_ajax_imagint_bump_state', array( __CLASS__, 'ajax_bump_state' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'bump_assets' ) );
		add_action( 'init', array( __CLASS__, 'register_bump_store_api' ), 20 );
	}

	/** The product of a bump rule when it can be bought now, or null. */
	private static function bump_product_for( array $rule ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $rule['bump_product'] ) : null;
		if ( ! $product || $product->is_type( 'variable' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return null;
		}
		return $product->has_enough_stock( 1 ) ? $product : null;
	}

	/**
	 * The offers for the current cart, keyed by rule id.
	 *
	 * @return array uid => array( rule, product, ticked )
	 */
	private static function bump_offers() {
		$rules = self::rules_of_kind( 'bump' );
		if ( ! $rules ) {
			return array();
		}
		$ctx = self::context();
		if ( ! $ctx || $ctx['qty'] <= 0 ) {
			return array();
		}
		$ticked = array();
		$normal = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['imagint_bump'] ) ) {
				$ticked[ (string) $item['imagint_bump'] ] = true;
			} elseif ( empty( $item['imagint_gift'] ) ) {
				$normal[ (int) ( ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'] ) ] = true;
			}
		}
		$offers = array();
		$taken  = array();
		foreach ( $rules as $rule ) {
			$uid = (string) $rule['uid'];
			if ( '' === $uid || ! self::matches( $rule, $ctx ) ) {
				continue;
			}
			$product = self::bump_product_for( $rule );
			// Already bought the ordinary way, or offered by a rule higher in the list: nothing to offer.
			if ( ! $product || isset( $normal[ (int) $product->get_id() ] ) || isset( $taken[ (int) $product->get_id() ] ) ) {
				continue;
			}
			$taken[ (int) $product->get_id() ] = true;
			$offers[ $uid ]                    = array(
				'rule'    => $rule,
				'product' => $product,
				'ticked'  => isset( $ticked[ $uid ] ),
			);
			if ( count( $offers ) >= self::$max_bumps ) {
				break;
			}
		}
		return $offers;
	}

	/** Remove bump lines whose offer no longer stands, and keep the quantity at 1. */
	public static function sync_bumps( $cart ) {
		if ( self::$busy || ( is_admin() && ! defined( 'DOING_AJAX' ) ) || ! is_object( $cart ) || ! method_exists( $cart, 'get_cart' ) ) {
			return;
		}
		$lines = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( ! empty( $item['imagint_bump'] ) ) {
				$lines[ $key ] = $item;
			}
		}
		if ( ! $lines ) {
			return;
		}
		self::$busy = true;
		$offers     = self::bump_offers();
		foreach ( $lines as $key => $item ) {
			$uid = (string) $item['imagint_bump'];
			$id  = (int) ( ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'] );
			if ( ! isset( $offers[ $uid ] ) || (int) $offers[ $uid ]['product']->get_id() !== $id ) {
				$cart->remove_cart_item( $key );
			} elseif ( 1 !== (int) $item['quantity'] ) {
				$cart->set_quantity( $key, 1, false );
			}
		}
		self::$busy = false;
	}

	/** Give each bump line the price of its rule. A blank price keeps the product's own price. */
	public static function price_bumps( $cart ) {
		if ( ( is_admin() && ! defined( 'DOING_AJAX' ) ) || ! is_object( $cart ) || ! method_exists( $cart, 'get_cart' ) ) {
			return;
		}
		$prices = array();
		foreach ( self::rules_of_kind( 'bump' ) as $rule ) {
			$prices[ (string) $rule['uid'] ] = $rule['bump_price'];
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['imagint_bump'] ) || empty( $item['data'] ) || ! is_object( $item['data'] ) ) {
				continue;
			}
			$uid = (string) $item['imagint_bump'];
			if ( isset( $prices[ $uid ] ) && '' !== $prices[ $uid ] ) {
				$item['data']->set_price( (float) $prices[ $uid ] );
			}
		}
	}

	public static function bump_quantity( $html, $cart_item_key, $cart_item = array() ) {
		return ! empty( $cart_item['imagint_bump'] ) ? '<span class="eaa-bump-qty">1</span>' : $html;
	}

	public static function bump_editable( $editable, $product = null, $cart_item = array() ) {
		return ! empty( $cart_item['imagint_bump'] ) ? false : $editable;
	}

	public static function bump_name( $name, $cart_item = array(), $cart_item_key = '' ) {
		if ( ! empty( $cart_item['imagint_bump'] ) ) {
			$name .= ' <small class="eaa-bump-badge">(' . esc_html__( 'Special offer', 'elementor-addon' ) . ')</small>';
		}
		return $name;
	}

	public static function bump_order_meta( $item, $cart_item_key, $values ) {
		if ( ! empty( $values['imagint_bump'] ) ) {
			$item->add_meta_data( '_imagint_order_bump', (string) $values['imagint_bump'] );
		}
	}

	/** Is the offer of this rule ticked in the cart? Only then does it count as a use of the rule. */
	private static function bump_in_cart( $uid ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['imagint_bump'] ) && (string) $item['imagint_bump'] === (string) $uid ) {
				return true;
			}
		}
		return false;
	}

	/** Tick or untick an offer. */
	private static function set_bump( $uid, $on ) {
		$uid  = sanitize_key( $uid );
		$cart = function_exists( 'WC' ) ? WC()->cart : null;
		if ( ! $cart || '' === $uid ) {
			return false;
		}
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( ! empty( $item['imagint_bump'] ) && (string) $item['imagint_bump'] === $uid ) {
				if ( ! $on ) {
					$cart->remove_cart_item( $key );
				}
				return true;
			}
		}
		if ( ! $on ) {
			return true;
		}
		$offers = self::bump_offers();
		if ( ! isset( $offers[ $uid ] ) ) {
			return false;
		}
		$product   = $offers[ $uid ]['product'];
		$variation = $product->is_type( 'variation' );
		return (bool) $cart->add_to_cart(
			$variation ? (int) $product->get_parent_id() : (int) $product->get_id(),
			1,
			$variation ? (int) $product->get_id() : 0,
			$variation ? (array) $product->get_variation_attributes() : array(),
			array( 'imagint_bump' => $uid )
		);
	}

	/** The HTML of the offers; empty when there are none. */
	private static function bumps_html() {
		$out = '';
		foreach ( self::bump_offers() as $uid => $offer ) {
			$product = $offer['product'];
			$rule    = $offer['rule'];
			$regular = (float) wc_get_price_to_display( $product );
			$price   = '' === $rule['bump_price'] ? $regular : (float) wc_get_price_to_display( $product, array( 'price' => (float) $rule['bump_price'] ) );
			$text    = '' !== $rule['bump_text']
				? $rule['bump_text']
				/* translators: %s: product name */
				: sprintf( __( 'Add %s to my order', 'elementor-addon' ), wp_strip_all_tags( $product->get_name() ) );
			$text  = str_replace( array( '{product}', '{price}' ), array( wp_strip_all_tags( $product->get_name() ), wp_strip_all_tags( wc_price( $price ) ) ), $text );
			$cost  = $price < $regular ? '<del>' . wc_price( $regular ) . '</del> <ins>' . wc_price( $price ) . '</ins>' : wc_price( $price );
			$out  .= '<label class="imagint-bump' . ( $offer['ticked'] ? ' is-ticked' : '' ) . '">'
				. '<input type="checkbox" class="imagint-bump__box" value="' . esc_attr( $uid ) . '"' . ( $offer['ticked'] ? ' checked' : '' ) . ' />'
				. $product->get_image( 'thumbnail', array( 'class' => 'imagint-bump__img' ) )
				. '<span class="imagint-bump__text">' . esc_html( $text ) . '</span>'
				. '<span class="imagint-bump__price">' . wp_kses_post( $cost ) . '</span>'
				. '</label>';
		}
		return $out;
	}

	/** Classic checkout: inside the payment box, so it refreshes with the order review. */
	public static function print_bumps() {
		$html = self::bumps_html();
		if ( '' !== $html ) {
			echo '<div class="imagint-bumps">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bumps_html().
		}
	}

	public static function ajax_bump() {
		check_ajax_referer( 'imagint_bump', 'nonce' );
		$uid = isset( $_POST['rule'] ) ? sanitize_key( wp_unslash( $_POST['rule'] ) ) : '';
		$on  = ! empty( $_POST['on'] );
		if ( ! self::set_bump( $uid, $on ) ) {
			wp_send_json_error( array( 'message' => __( 'This offer is no longer available.', 'elementor-addon' ) ) );
		}
		wp_send_json_success();
	}

	public static function ajax_bump_state() {
		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->calculate_totals();
		}
		wp_send_json_success( array( 'html' => self::bumps_html() ) );
	}

	/** Block checkout: let the Store API change the offer, so the order summary updates itself. */
	public static function register_bump_store_api() {
		if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			woocommerce_store_api_register_update_callback(
				array(
					'namespace' => 'imagint-order-bump',
					'callback'  => array( __CLASS__, 'store_api_bump' ),
				)
			);
		}
	}

	public static function store_api_bump( $data ) {
		if ( is_array( $data ) && isset( $data['rule'] ) && is_scalar( $data['rule'] ) ) {
			self::set_bump( (string) $data['rule'], ! empty( $data['on'] ) );
		}
	}

	public static function bump_assets() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) || ! self::rules_of_kind( 'bump' ) ) {
			return;
		}
		$block = function_exists( 'has_block' ) && has_block( 'woocommerce/checkout', wc_get_page_id( 'checkout' ) );
		wp_enqueue_style( 'imagint-order-bump', Assets_Loader::url( 'assets/order-bump/order-bump.css' ), array(), Assets_Loader::version( 'assets/order-bump/order-bump.css' ) );
		wp_enqueue_script( 'imagint-order-bump', Assets_Loader::url( 'assets/order-bump/order-bump.js' ), $block ? array( 'jquery', 'wc-blocks-checkout', 'wp-data' ) : array( 'jquery' ), Assets_Loader::version( 'assets/order-bump/order-bump.js' ), true );
		wp_localize_script(
			'imagint-order-bump',
			'imagintBump',
			array(
				'url'   => WC_AJAX::get_endpoint( '%%endpoint%%' ),
				'nonce' => wp_create_nonce( 'imagint_bump' ),
				'error' => __( 'This offer could not be updated. Please try again.', 'elementor-addon' ),
			)
		);
	}
}
