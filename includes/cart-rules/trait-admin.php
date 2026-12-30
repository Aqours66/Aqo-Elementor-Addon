<?php
/**
 * Cart Rules: Admin: saving the form, admin assets, choices for the pickers, ready-made templates and the "Test a cart" tool.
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

trait Imagint_Cart_Rules_Admin {

	/**
	 * The product picker in a rule is WooCommerce's own searchable box (selectWoo), so it is loaded
	 * on this screen. If WooCommerce has not registered it, the picker simply stays a plain list.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function admin_assets( $hook ) {
		$slug = class_exists( 'Imagint_Woo_Settings' ) ? Imagint_Woo_Settings::slug() : '';
		if ( '' === $slug || false === strpos( (string) $hook, $slug ) ) {
			return;
		}
		if ( wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
			wp_enqueue_script( 'wc-enhanced-select' );
		}
		if ( wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}

	/**
	 * The shipping methods a shop owner can pick in a rule.
	 *
	 * 'types'  method type => title (all places of that type), e.g. local_pickup => Local pickup
	 * 'places' type:instance => "Zone - title", e.g. flat_rate:5 => Malaysia - Self Pickup
	 *
	 * @return array
	 */
	public static function shipping_method_choices() {
		$out = array(
			'types'  => array(),
			'places' => array(),
		);
		if ( ! function_exists( 'WC' ) || ! WC()->shipping() ) {
			return $out;
		}
		foreach ( (array) WC()->shipping()->get_shipping_methods() as $id => $method ) {
			$title                  = is_object( $method ) && method_exists( $method, 'get_method_title' ) ? (string) $method->get_method_title() : '';
			$out['types'][ (string) $id ] = '' !== $title ? $title : (string) $id;
		}
		if ( class_exists( 'WC_Shipping_Zones' ) && class_exists( 'WC_Shipping_Zone' ) ) {
			$zone_ids   = array_map( 'intval', array_keys( (array) WC_Shipping_Zones::get_zones() ) );
			$zone_ids[] = 0;
			foreach ( $zone_ids as $zone_id ) {
				$zone = new WC_Shipping_Zone( $zone_id );
				foreach ( (array) $zone->get_shipping_methods( true ) as $method ) {
					if ( ! is_object( $method ) || ! method_exists( $method, 'get_instance_id' ) ) {
						continue;
					}
					$key                   = $method->id . ':' . (int) $method->get_instance_id();
					$out['places'][ $key ] = $zone->get_zone_name() . ' - ' . $method->get_title();
				}
			}
		}
		return $out;
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}
		check_admin_referer( self::NONCE );

		$target = Imagint_Woo_Settings::page_url( array( 'tab' => 'cart-rules' ) );

		$rules = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is cleaned in clean_rule().
		$posted = isset( $_POST['rules'] ) && is_array( $_POST['rules'] ) ? $_POST['rules'] : array();
		foreach ( $posted as $raw ) {
			$rule = self::clean_rule( $raw );
			if ( $rule ) {
				$rules[] = $rule;
			}
			if ( count( $rules ) >= self::MAX_RULES ) {
				break;
			}
		}

		$stack = isset( $_POST['stack'] ) ? sanitize_key( wp_unslash( $_POST['stack'] ) ) : 'best';

		update_option(
			self::OPTION,
			array(
				'stack' => 'all' === $stack ? 'all' : 'best',
				'nudge' => empty( $_POST['nudge'] ) ? 'no' : 'yes',
				// Changes the key of the cached shipping rates, so a saved rule shows at once.
				'ver'   => time(),
				'rules' => $rules,
			),
			false
		);

		wp_safe_redirect( add_query_arg( 'cart_rules', 'saved', $target ) . '#eaa-cart-rules' );
		exit;
	}

	/**
	 * The payment gateways a shop owner can pick in a rule: id => title (with "(off)" for a gateway that is switched off).
	 *
	 * @return array
	 */
	public static function payment_gateway_choices() {
		$out = array();
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return $out;
		}
		foreach ( (array) WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
			if ( ! is_object( $gateway ) ) {
				continue;
			}
			$title        = wp_strip_all_tags( (string) ( method_exists( $gateway, 'get_method_title' ) ? $gateway->get_method_title() : $gateway->get_title() ) );
			$out[ (string) $id ] = ( '' !== $title ? $title : (string) $id ) . ( 'yes' === $gateway->enabled ? '' : ' ' . __( '(off)', 'elementor-addon' ) );
		}
		return $out;
	}

	/**
	 * Ready-made rules the shop owner can start from. Each: title, desc, focus (the field to look at first)
	 * and rule (values for the rule fields, using the same keys as blank_rule()). They come in switched off,
	 * so a template never changes the shop until its amounts have been checked.
	 *
	 * @return array
	 */
	public static function templates() {
		$sym        = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '';
		$peninsular = 'JHR, KDH, KTN, MLK, NSN, PHG, PRK, PLS, PNG, SGR, TRG, KUL, PJY';
		$more_free  = __( 'Add {amount} more to get free shipping!', 'elementor-addon' );

		return array(
			'first_order_discount'   => array(
				'title' => __( 'First order discount', 'elementor-addon' ),
				'desc'  => __( 'A percent off for customers with no previous order. A guest counts as new, so it also shows for visitors who are not logged in.', 'elementor-addon' ),
				'focus' => 'amount',
				'rule'  => array(
					'enabled'         => false,
					'action'          => 'discount_percent',
					'name'            => __( 'Welcome: 10% off your first order', 'elementor-addon' ),
					'amount'          => '10',
					'hist_max_orders' => '0',
				),
			),
			'welcome_back'           => array(
				'title' => __( 'Welcome back discount', 'elementor-addon' ),
				'desc'  => __( 'A percent off for logged-in customers who have ordered before.', 'elementor-addon' ),
				'focus' => 'amount',
				'rule'  => array(
					'enabled'         => false,
					'action'          => 'discount_percent',
					'name'            => __( 'Welcome back: 5% off', 'elementor-addon' ),
					'amount'          => '5',
					'hist_min_orders' => '1',
				),
			),
			'loyal_spender'          => array(
				'title' => __( 'Loyalty reward by lifetime spend', 'elementor-addon' ),
				'desc'  => __( 'Free shipping for customers whose paid orders add up to the amount or more.', 'elementor-addon' ),
				'focus' => 'hist_min_spent',
				'rule'  => array(
					'enabled'        => false,
					'action'         => 'free_shipping',
					/* translators: %s: currency symbol */
					'name'           => sprintf( __( 'Free shipping for customers who spent %s1000', 'elementor-addon' ), $sym ),
					'hist_min_spent' => '1000',
				),
			),
			'minimum_order_amount'   => array(
				'title' => __( 'Minimum order value', 'elementor-addon' ),
				'desc'  => __( 'Customers cannot check out until the cart reaches the amount, and are told how much is missing.', 'elementor-addon' ),
				'focus' => 'block_min',
				'rule'  => array(
					'enabled'       => false,
					'action'        => 'block_minimum',
					/* translators: %s: currency symbol */
					'name'          => sprintf( __( 'Minimum order %s100', 'elementor-addon' ), $sym ),
					'block_by'      => 'amount',
					'block_min'     => '100',
					'block_message' => __( 'The minimum order is {minimum}. Add {missing} more to check out.', 'elementor-addon' ),
				),
			),
			'minimum_pieces'         => array(
				'title' => __( 'Minimum number of pieces', 'elementor-addon' ),
				'desc'  => __( 'Customers cannot check out with fewer pieces than the minimum, whatever the cart is worth.', 'elementor-addon' ),
				'focus' => 'block_min',
				'rule'  => array(
					'enabled'       => false,
					'action'        => 'block_minimum',
					'name'          => __( 'Minimum 6 pieces', 'elementor-addon' ),
					'block_by'      => 'qty',
					'block_min'     => '6',
					'block_message' => __( 'Please order at least {minimum}. Add {missing} more to check out.', 'elementor-addon' ),
				),
			),
			'wholesale_minimum'      => array(
				'title' => __( 'Wholesale minimum order', 'elementor-addon' ),
				'desc'  => __( 'A bigger minimum for one customer group only. It starts with the user meta customer_group = wholesale: change the key and value to match how your customer groups are stored. Customers outside the group are not affected.', 'elementor-addon' ),
				'focus' => 'block_min',
				'rule'  => array(
					'enabled'       => false,
					'action'        => 'block_minimum',
					/* translators: %s: currency symbol */
					'name'          => sprintf( __( 'Wholesale minimum order %s500', 'elementor-addon' ), $sym ),
					'block_by'      => 'amount',
					'block_min'     => '500',
					'meta_key'      => 'customer_group',
					'meta_op'       => 'is',
					'meta_value'    => 'wholesale',
					'block_message' => __( 'Wholesale orders have a minimum of {minimum}. Add {missing} more to check out.', 'elementor-addon' ),
				),
			),
			'free_shipping_over'     => array(
				'title' => __( 'Free shipping over an amount', 'elementor-addon' ),
				'desc'  => __( 'Every shipping method costs 0 once the cart reaches the amount, with a "spend more" reminder.', 'elementor-addon' ),
				'focus' => 'min_subtotal',
				'rule'  => array(
					'enabled'      => false,
					'action'       => 'free_shipping',
					/* translators: %s: currency symbol */
					'name'         => sprintf( __( 'Free shipping over %s200', 'elementor-addon' ), $sym ),
					'min_subtotal' => '200',
					'reminder'     => $more_free,
				),
			),
			'free_shipping_peninsular' => array(
				'title' => __( 'Free shipping over an amount (Peninsular Malaysia)', 'elementor-addon' ),
				'desc'  => __( 'Free shipping only for the Peninsular states. Sabah, Sarawak and Labuan keep their normal rates.', 'elementor-addon' ),
				'focus' => 'min_subtotal',
				'rule'  => array(
					'enabled'      => false,
					'action'       => 'free_shipping',
					/* translators: %s: currency symbol */
					'name'         => sprintf( __( 'Free shipping over %s200 (Peninsular Malaysia)', 'elementor-addon' ), $sym ),
					'min_subtotal' => '200',
					'countries'    => array( 'MY' ),
					'states'       => $peninsular,
					'reminder'     => $more_free,
				),
			),
			'east_malaysia_surcharge' => array(
				'title' => __( 'Sabah, Sarawak and Labuan surcharge', 'elementor-addon' ),
				'desc'  => __( 'Adds a fixed amount to every shipping method when the order goes to East Malaysia.', 'elementor-addon' ),
				'focus' => 'amount',
				'rule'  => array(
					'enabled'   => false,
					'action'    => 'shipping_add',
					'name'      => __( 'East Malaysia delivery surcharge', 'elementor-addon' ),
					'amount'    => '8',
					'countries' => array( 'MY' ),
					'states'    => 'SBH, SWK, LBN',
				),
			),
			'buy_2_get_1'            => array(
				'title' => __( 'Buy 2 get 1 free', 'elementor-addon' ),
				'desc'  => __( 'In every group of 3 items the cheapest one is free. Narrow it to a category with an "Items in the cart" condition.', 'elementor-addon' ),
				'focus' => 'bogo_buy',
				'rule'  => array(
					'enabled'      => false,
					'action'       => 'bogo',
					'name'         => __( 'Buy 2 get 1 free', 'elementor-addon' ),
					'bogo_buy'     => '2',
					'bogo_get'     => '1',
					'bogo_percent' => '100',
					'bogo_repeat'  => true,
				),
			),
			'percent_over'           => array(
				'title' => __( 'Percent off orders over an amount', 'elementor-addon' ),
				'desc'  => __( 'A percent off the whole cart once it reaches the amount, with a "spend more" reminder.', 'elementor-addon' ),
				'focus' => 'min_subtotal',
				'rule'  => array(
					'enabled'      => false,
					'action'       => 'discount_percent',
					/* translators: %s: currency symbol */
					'name'         => sprintf( __( '10%% off orders over %s500', 'elementor-addon' ), $sym ),
					'amount'       => '10',
					'min_subtotal' => '500',
					'reminder'     => __( 'Add {amount} more to get 10% off!', 'elementor-addon' ),
				),
			),
			'weekend_discount'       => array(
				'title' => __( 'Weekend discount', 'elementor-addon' ),
				'desc'  => __( 'A percent off the cart on Saturdays and Sundays only. The days and time are under When > Day and time (site time).', 'elementor-addon' ),
				'focus' => 'amount',
				'rule'  => array(
					'enabled' => false,
					'action'  => 'discount_percent',
					'name'    => __( 'Weekend special: 10% off', 'elementor-addon' ),
					'amount'  => '10',
					'days'    => array( 6, 7 ),
				),
			),
			'happy_hour'             => array(
				'title' => __( 'Happy hour (2pm to 5pm)', 'elementor-addon' ),
				'desc'  => __( 'A percent off the cart from 14:00 until 17:00 every day (site time). Pick days under When > Day and time to limit it further.', 'elementor-addon' ),
				'focus' => 'amount',
				'rule'  => array(
					'enabled'   => false,
					'action'    => 'discount_percent',
					'name'      => __( 'Happy hour: 10% off', 'elementor-addon' ),
					'amount'    => '10',
					'time_from' => '14:00',
					'time_to'   => '17:00',
				),
			),
			'limited_offer'          => array(
				'title' => __( 'Limited offer (first 100 orders, once per customer)', 'elementor-addon' ),
				'desc'  => __( 'A percent off that stops after the rule has been used 100 times, and can be used once by each customer.', 'elementor-addon' ),
				'focus' => 'limit_total',
				'rule'  => array(
					'enabled'        => false,
					'action'         => 'discount_percent',
					'name'           => __( 'Launch offer: 10% off', 'elementor-addon' ),
					'amount'         => '10',
					'limit_total'    => '100',
					'limit_customer' => '1',
				),
			),
			'cart_levels'            => array(
				'title' => __( 'Spend more, save more (cart total levels)', 'elementor-addon' ),
				'desc'  => __( 'One rule with several levels: 5% off from a cart of 200 and 10% off from 500. The highest level the cart reaches is used.', 'elementor-addon' ),
				'focus' => 'levels',
				'rule'  => array(
					'enabled'    => false,
					'action'     => 'cart_tiers',
					/* translators: %s: currency symbol */
					'name'       => sprintf( __( 'Spend %1$s200 get 5%%, spend %1$s500 get 10%%', 'elementor-addon' ), $sym ),
					'levels'     => "200 = 5\n500 = 10",
					'level_type' => 'percent',
					'reminder'   => __( 'Add {amount} more to get {discount}!', 'elementor-addon' ),
				),
			),
			'small_order_fee'        => array(
				'title' => __( 'Small order fee', 'elementor-addon' ),
				'desc'  => __( 'Adds a fixed cost when the cart total is under the amount.', 'elementor-addon' ),
				'focus' => 'amount',
				'rule'  => array(
					'enabled'      => false,
					'action'       => 'fee_fixed',
					/* translators: %s: currency symbol */
					'name'         => sprintf( __( 'Small order fee (orders under %s100)', 'elementor-addon' ), $sym ),
					'amount'       => '5',
					'max_subtotal' => '99.99',
				),
			),
			'buy_more_save_more'     => array(
				'title' => __( 'Buy more, save more (quantity levels)', 'elementor-addon' ),
				'desc'  => __( '5% off a product from 3 pieces and 10% off from 10 pieces. Each product is counted on its own.', 'elementor-addon' ),
				'focus' => 'tiers',
				'rule'  => array(
					'enabled'   => false,
					'action'    => 'qty_tiers',
					'name'      => __( 'Buy more, save more', 'elementor-addon' ),
					'tiers'     => "3 = 5\n10 = 10",
					'tier_type' => 'percent',
				),
			),
			'coupon_next_order'      => array(
				'title' => __( 'Coupon for the next order', 'elementor-addon' ),
				'desc'  => __( 'When the order is paid, the customer gets a one-time coupon for their next order.', 'elementor-addon' ),
				'focus' => 'min_subtotal',
				'rule'  => array(
					'enabled'       => false,
					'action'        => 'coupon',
					/* translators: %s: currency symbol */
					'name'          => sprintf( __( 'Spend %1$s300, get a %1$s20 coupon', 'elementor-addon' ), $sym ),
					'min_subtotal'  => '300',
					'coupon_type'   => 'fixed',
					'coupon_amount' => '20',
					'coupon_days'   => '30',
					'coupon_prefix' => 'THANKS',
					'coupon_when'   => 'paid',
					'coupon_email'  => true,
					'coupon_once'   => false,
				),
			),
			'free_gift_over'         => array(
				'title' => __( 'Free gift over an amount', 'elementor-addon' ),
				'desc'  => __( 'A product is added to the cart at 0 once it reaches the amount. Pick the gift product after adding the template.', 'elementor-addon' ),
				'focus' => 'gift_product',
				'rule'  => array(
					'enabled'      => false,
					'action'       => 'free_gift',
					/* translators: %s: currency symbol */
					'name'         => sprintf( __( 'Free gift over %s300', 'elementor-addon' ), $sym ),
					'gift_qty'     => '1',
					'min_subtotal' => '300',
				),
			),
			'hide_cod_over'          => array(
				'title' => __( 'No Cash on delivery for big orders', 'elementor-addon' ),
				'desc'  => __( 'Cash on delivery is hidden once the cart reaches the amount.', 'elementor-addon' ),
				'focus' => 'min_subtotal',
				'rule'  => array(
					'enabled'          => false,
					'action'           => 'hide_payment',
					/* translators: %s: currency symbol */
					'name'             => sprintf( __( 'No Cash on delivery from %s500', 'elementor-addon' ), $sym ),
					'hide_pay_mode'    => 'hide',
					'hide_pay_methods' => array( 'cod' ),
					'min_subtotal'     => '500',
				),
			),
			'payment_discount'       => array(
				'title' => __( 'Discount for a payment method', 'elementor-addon' ),
				'desc'  => __( '2% off for the payment method picked. It starts with Direct bank transfer: change it to your FPX method under the Payment method condition.', 'elementor-addon' ),
				'focus' => 'amount',
				'rule'  => array(
					'enabled'         => false,
					'action'          => 'discount_percent',
					'name'            => __( '2% off for online banking', 'elementor-addon' ),
					'amount'          => '2',
					'payment_methods' => array( 'bacs' ),
				),
			),
			'only_free_shipping'     => array(
				'title' => __( 'Show only free shipping when it is available', 'elementor-addon' ),
				'desc'  => __( 'While a free method is there, the paid ones are hidden. When there is none, the normal choices stay.', 'elementor-addon' ),
				'focus' => 'name',
				'rule'  => array(
					'enabled'      => false,
					'action'       => 'hide_shipping',
					'name'         => __( 'Show only free shipping when it is available', 'elementor-addon' ),
					'hide_mode'    => 'only',
					'hide_methods' => array( '__free' ),
				),
			),
		);
	}

	/** Shipping method key => title, for the sentences about hidden methods. */
	private static function method_titles() {
		$choices = self::shipping_method_choices();
		$out     = array( '__free' => __( 'any free method', 'elementor-addon' ) );
		foreach ( array( 'types', 'places' ) as $group ) {
			foreach ( (array) $choices[ $group ] as $key => $title ) {
				$out[ (string) $key ] = (string) $title;
			}
		}
		return $out;
	}

	/**
	 * Made-up cart items from the lines of the test form: array( array( id => product or variation id, qty => n ), ... ).
	 *
	 * @param array $lines Lines from the form.
	 * @param array $notes Gets a sentence for every line that could not be used.
	 * @return array Items in the shape build_context() reads.
	 */
	private static function sim_items( array $lines, array &$notes ) {
		$items = array();
		foreach ( array_slice( $lines, 0, 30 ) as $line ) {
			if ( ! is_array( $line ) ) {
				continue;
			}
			$id      = isset( $line['id'] ) && is_scalar( $line['id'] ) ? absint( $line['id'] ) : 0;
			$qty     = isset( $line['qty'] ) && is_scalar( $line['qty'] ) ? min( 999, max( 1, absint( $line['qty'] ) ) ) : 1;
			$product = $id ? wc_get_product( $id ) : null;
			if ( ! $product ) {
				continue;
			}
			if ( $product->is_type( 'variable' ) ) {
				/* translators: %s: product name */
				$notes[] = sprintf( __( '"%s" is a variable product. Pick one of its variations instead.', 'elementor-addon' ), wp_strip_all_tags( $product->get_name() ) );
				continue;
			}
			$is_variation = $product->is_type( 'variation' );
			$items[]      = array(
				'data'         => $product,
				'quantity'     => $qty,
				'product_id'   => $is_variation ? (int) $product->get_parent_id() : (int) $product->get_id(),
				'variation_id' => $is_variation ? (int) $product->get_id() : 0,
				'variation'    => $is_variation ? (array) $product->get_variation_attributes() : array(),
			);
		}
		return $items;
	}

	/** AJAX: which saved rules would apply to a made-up cart. Nothing is added to a real cart. */
	public static function ajax_test() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( self::TEST_NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elementor-addon' ) ), 403 );
		}
		if ( ! function_exists( 'WC' ) || ! function_exists( 'wc_get_product' ) ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce is not active.', 'elementor-addon' ) ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above.
		$lines = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read field by field in sim_items().
		$who   = isset( $_POST['who'] ) && is_scalar( $_POST['who'] ) ? sanitize_text_field( wp_unslash( $_POST['who'] ) ) : 'guest';

		$country = isset( $_POST['country'] ) && is_scalar( $_POST['country'] ) ? strtoupper( sanitize_key( wp_unslash( $_POST['country'] ) ) ) : '';
		$country = preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '';
		$state   = isset( $_POST['state'] ) && is_scalar( $_POST['state'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) wp_unslash( $_POST['state'] ) ) ) : '';
		$post    = isset( $_POST['postcode'] ) && is_scalar( $_POST['postcode'] ) ? strtoupper( preg_replace( '/[\s\-]+/', '', sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) ) ) : '';
		$method  = isset( $_POST['method'] ) && is_scalar( $_POST['method'] ) ? strtolower( trim( (string) wp_unslash( $_POST['method'] ) ) ) : '';
		$method  = preg_match( '/^[a-z0-9_\-]+(:\d+)?$/', $method ) ? $method : '';
		$date    = self::date( isset( $_POST['date'] ) ? wp_unslash( $_POST['date'] ) : '' );
		$time    = self::clock( isset( $_POST['time'] ) ? wp_unslash( $_POST['time'] ) : '' );
		$typed   = isset( $_POST['coupons'] ) && is_scalar( $_POST['coupons'] ) ? sanitize_text_field( wp_unslash( $_POST['coupons'] ) ) : '';
		$pay        = isset( $_POST['payment'] ) && is_scalar( $_POST['payment'] ) ? sanitize_key( wp_unslash( (string) $_POST['payment'] ) ) : '';
		$typed_meta = isset( $_POST['usermeta'] ) && is_scalar( $_POST['usermeta'] ) ? sanitize_text_field( wp_unslash( $_POST['usermeta'] ) ) : '';
		$sim_orders = isset( $_POST['orders'] ) ? self::whole( wp_unslash( $_POST['orders'] ) ) : '';
		$sim_spent  = isset( $_POST['spent'] ) ? self::number( wp_unslash( $_POST['spent'] ) ) : '';
		$sim_meta   = array();
		foreach ( preg_split( '/[;\r\n]+/', $typed_meta, -1, PREG_SPLIT_NO_EMPTY ) as $pair ) {
			$bits = explode( '=', $pair, 2 );
			$k    = preg_replace( '/[^A-Za-z0-9_\-:.]/', '', (string) $bits[0] );
			if ( '' !== $k && isset( $bits[1] ) ) {
				$sim_meta[ $k ] = trim( $bits[1] );
			}
		}
		$used    = array();
		foreach ( preg_split( '/[\s,;]+/', $typed, -1, PREG_SPLIT_NO_EMPTY ) as $code ) {
			$used[] = function_exists( 'wc_format_coupon_code' ) ? wc_format_coupon_code( $code ) : strtolower( $code );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$logged = false;
		$roles  = array();
		if ( 0 === strpos( $who, 'role:' ) ) {
			$role = sanitize_key( substr( $who, 5 ) );
			if ( $role && in_array( $role, array_keys( wp_roles()->get_names() ), true ) ) {
				$logged = true;
				$roles  = array( $role );
			}
		}

		$notes = array();
		$items = self::sim_items( is_array( $lines ) ? $lines : array(), $notes );
		if ( ! $items ) {
			wp_send_json_error( array( 'message' => __( 'Add at least one product to the test cart.', 'elementor-addon' ), 'notes' => $notes ) );
		}

		// Prices with tax need a customer: use a temporary one that is never saved, then take it away again.
		$made = false;
		if ( ! WC()->customer && class_exists( 'WC_Customer' ) ) {
			$customer = new WC_Customer( 0 );
			if ( '' !== $country ) {
				$customer->set_shipping_country( $country );
				$customer->set_shipping_state( $state );
				$customer->set_shipping_postcode( $post );
			}
			WC()->customer = $customer;
			$made          = true;
		}

		self::$sim = array(
			'logged_in' => $logged,
			'roles'     => $roles,
			'meta'      => $sim_meta,
			'orders'    => '' === $sim_orders ? 0 : (int) $sim_orders,
			'spent'     => '' === $sim_spent ? 0.0 : (float) $sim_spent,
			'today'     => $date,
			'time'      => $time,
		);
		$chosen = '' !== $method ? array( $method ) : array();
		try {
			$ctx    = self::build_context(
				$items,
				array(
					'country'  => $country,
					'state'    => $state,
					'postcode' => $post,
				),
				$chosen,
				array_slice( $used, 0, 30 ),
				$pay
			);
			$result = self::evaluate( $ctx, $chosen );
			$qty    = (int) $ctx['qty'];
		} finally {
			self::$sim = null;
			if ( $made ) {
				WC()->customer = null;
			}
		}

		$after = max( 0, $result['subtotal'] - $result['discount'] + $result['cost'] );
		wp_send_json_success(
			array(
				'qty'      => $qty,
				'subtotal' => self::plain_price( $result['subtotal'] ),
				'discount' => $result['discount'] > 0 ? '-' . self::plain_price( $result['discount'] ) : '',
				'cost'     => $result['cost'] > 0 ? '+' . self::plain_price( $result['cost'] ) : '',
				'after'    => self::plain_price( $after ),
				'rows'     => $result['rows'],
				'notes'    => $notes,
			)
		);
	}
}
