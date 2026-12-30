<?php
/**
 * Frequently Bought Together (WooCommerce)
 *
 * The server side of the Frequently Bought Together widget: which products are
 * offered with the one on the page, and the request that puts the ticked ones
 * in the cart in one go.
 *
 * Which products are offered (the widget's "Products" setting):
 *   upsells      the Upsells of the product (Product data > Linked products),
 *   cross_sells  its Cross-sells,
 *   related      WooCommerce's related products (same category or tags),
 *   manual       the product IDs typed in the widget.
 * Only simple products that can be bought right now are offered. A variable
 * product can be offered as "this item" (the one on the page): the visitor
 * chooses its options in the normal form of the page and the widget uses that
 * choice.
 *
 * One WooCommerce AJAX endpoint (it runs through ?wc-ajax=..., the same fast
 * route WooCommerce uses for its own cart requests):
 *
 *   imagint_fbt_add  POST  ids, main_id, main_variation_id, attr[...]
 *                          Adds each product to the cart through WooCommerce's
 *                          own add_to_cart(), so stock limits, "sold
 *                          individually", minimum quantities and every other
 *                          plugin's checks all apply. Answers with the cart
 *                          fragments (the Mini Cart refreshes itself).
 *
 * Filters:
 *   imagint_fbt_max_items ( int )   most products offered with the main one, 1 to 5 (default 3, the widget's own setting wins).
 *   imagint_fbt_item_ids  ( int[], WC_Product $main, array $settings )  the companion IDs before they are checked.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Bought_Together {

	/** Most products one request may add (the main one and its companions). */
	const MAX_ADD = 8;

	public static function init() {
		// Switched off on the Imagint Addons > WooCommerce screen.
		if ( ! Imagint_Woo_Settings::is_enabled( 'bought-together' ) ) {
			return;
		}

		add_action( 'wc_ajax_imagint_fbt_add', array( __CLASS__, 'ajax_add' ) );

		// Safety net: the widget prints the settings itself, this covers pages where it could not.
		add_action( 'wp_footer', array( __CLASS__, 'print_config' ), 4 );
	}

	/* ------------------------------------------------------------
	 * Settings for the script
	 * ---------------------------------------------------------- */

	/** URL of the endpoint. */
	public static function endpoint() {
		if ( class_exists( 'WC_AJAX' ) ) {
			return WC_AJAX::get_endpoint( 'imagint_fbt_add' );
		}
		return add_query_arg( 'wc-ajax', 'imagint_fbt_add', home_url( '/' ) );
	}

	/** How prices are written in this shop, so the script can total them the same way. */
	public static function price_format() {
		$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '';
		return array(
			'symbol' => wp_strip_all_tags( html_entity_decode( (string) $symbol, ENT_QUOTES, 'UTF-8' ) ),
			'pos'    => (string) get_option( 'woocommerce_currency_pos', 'left' ),
			'dec'    => function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2,
			'dsep'   => function_exists( 'wc_get_price_decimal_separator' ) ? (string) wc_get_price_decimal_separator() : '.',
			'tsep'   => function_exists( 'wc_get_price_thousand_separator' ) ? (string) wc_get_price_thousand_separator() : ',',
		);
	}

	/** Settings for fbt.js. */
	public static function config() {
		return array(
			'add'   => self::endpoint(),
			'price' => self::price_format(),
		);
	}

	/** Hand the settings to fbt.js, once per page. */
	public static function print_config() {
		static $done = false;
		if ( $done || ! wp_script_is( 'fbt-script', 'registered' ) || ! wp_script_is( 'fbt-script', 'enqueued' ) ) {
			return;
		}
		if ( wp_script_is( 'fbt-script', 'done' ) ) {
			return;
		}
		$done = true;
		wp_add_inline_script( 'fbt-script', 'window.imagintFbt=' . wp_json_encode( self::config() ) . ';', 'before' );
	}

	/* ------------------------------------------------------------
	 * Which products are offered
	 * ---------------------------------------------------------- */

	/** Can this product be offered next to another one: simple, visible, in stock, can be bought. */
	public static function offerable( $product ) {
		return $product instanceof WC_Product
			&& $product->is_type( 'simple' )
			&& $product->is_purchasable()
			&& $product->is_in_stock()
			&& $product->is_visible()
			&& '' !== (string) $product->get_price();
	}

	/**
	 * The products offered with the main one.
	 *
	 * @param WC_Product $main     The product of the page.
	 * @param array      $settings source (upsells | cross_sells | related | manual), manual_ids, fallback (bool), limit (int).
	 * @return WC_Product[]
	 */
	public static function companions( $main, array $settings ) {
		if ( ! $main instanceof WC_Product || ! function_exists( 'wc_get_product' ) ) {
			return array();
		}

		$settings = wp_parse_args(
			$settings,
			array(
				'source'     => 'upsells',
				'manual_ids' => '',
				'fallback'   => true,
				'limit'      => 3,
			)
		);
		$limit    = max( 1, min( 5, (int) $settings['limit'] ) );
		$main_id  = $main->get_id();

		$ids = array();
		switch ( $settings['source'] ) {
			case 'manual':
				$ids = array_map( 'absint', preg_split( '/[\s,]+/', (string) $settings['manual_ids'], -1, PREG_SPLIT_NO_EMPTY ) );
				break;
			case 'cross_sells':
				$ids = array_map( 'absint', (array) $main->get_cross_sell_ids() );
				break;
			case 'related':
				$ids = array_map( 'absint', (array) wc_get_related_products( $main_id, 20 ) );
				break;
			default:
				$ids = array_map( 'absint', (array) $main->get_upsell_ids() );
		}

		$ids = (array) apply_filters( 'imagint_fbt_item_ids', $ids, $main, $settings );

		// Nothing set yet on a new shop: fall back to related products, so the widget is never empty.
		$use_fallback = ! empty( $settings['fallback'] ) && in_array( $settings['source'], array( 'upsells', 'cross_sells' ), true );

		$out  = array();
		$seen = array( $main_id => true );
		$take = function ( array $list ) use ( &$out, &$seen, $limit ) {
			foreach ( $list as $id ) {
				if ( count( $out ) >= $limit ) {
					return;
				}
				$id = absint( $id );
				if ( ! $id || isset( $seen[ $id ] ) ) {
					continue;
				}
				$seen[ $id ] = true;
				$product     = wc_get_product( $id );
				if ( $product && $product->is_type( 'variation' ) ) {
					$product = wc_get_product( $product->get_parent_id() );
				}
				if ( $product && ! isset( $seen[ 'p' . $product->get_id() ] ) && self::offerable( $product ) ) {
					$seen[ 'p' . $product->get_id() ] = true;
					$out[]                            = $product;
				}
			}
		};

		$take( $ids );
		if ( $use_fallback && count( $out ) < $limit ) {
			$take( (array) wc_get_related_products( $main_id, 20 ) );
		}
		return $out;
	}

	/** The price a visitor sees for a product (with or without tax, like the shop pages), as a number. */
	public static function display_price( $product ) {
		return (float) wc_get_price_to_display( $product );
	}

	/* ------------------------------------------------------------
	 * Endpoint: add the ticked products to the cart
	 * ---------------------------------------------------------- */

	/** Cart fragments and hash, the way WooCommerce answers after an add to cart. */
	private static function fragments() {
		ob_start();
		woocommerce_mini_cart();
		$mini = (string) ob_get_clean();

		$fragments = apply_filters(
			'woocommerce_add_to_cart_fragments',
			array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' )
		);

		return array(
			'fragments' => $fragments,
			'cart_hash' => WC()->cart->get_cart_hash(),
		);
	}

	/** Messages WooCommerce collected while a product was refused, as plain text. */
	private static function take_errors() {
		$messages = array();
		foreach ( (array) wc_get_notices( 'error' ) as $notice ) {
			$text = is_array( $notice ) && isset( $notice['notice'] ) ? $notice['notice'] : $notice;
			$text = trim( wp_strip_all_tags( (string) $text ) );
			if ( '' !== $text ) {
				$messages[] = $text;
			}
		}
		wc_clear_notices();
		return $messages;
	}

	public static function ajax_add() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'The cart is not available.', 'elementor-addon' ) ), 500 );
		}
		if ( function_exists( 'wc_nocache_headers' ) ) {
			wc_nocache_headers();
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- like WooCommerce's own add to cart request: it only adds public products to the visitor's own cart.
		$ids = array();
		if ( isset( $_POST['ids'] ) ) {
			foreach ( explode( ',', substr( sanitize_text_field( wp_unslash( $_POST['ids'] ) ), 0, 200 ) ) as $id ) {
				$id = absint( $id );
				if ( $id ) {
					$ids[ $id ] = $id;
				}
			}
		}
		$ids          = array_slice( array_values( $ids ), 0, self::MAX_ADD );
		$main_id      = isset( $_POST['main_id'] ) ? absint( wp_unslash( $_POST['main_id'] ) ) : 0;
		$variation_id = isset( $_POST['main_variation_id'] ) ? absint( wp_unslash( $_POST['main_variation_id'] ) ) : 0;
		$attributes   = array();
		if ( isset( $_POST['attr'] ) && is_array( $_POST['attr'] ) ) {
			foreach ( wp_unslash( $_POST['attr'] ) as $key => $value ) {
				if ( is_scalar( $value ) ) {
					$attributes[ sanitize_title( (string) $key ) ] = sanitize_text_field( (string) $value );
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$added  = 0;
		$errors = array();

		// The product of the page when it is a variable product: the variation the visitor chose.
		if ( $main_id && $variation_id ) {
			$variation = wc_get_product( $variation_id );
			$parent    = wc_get_product( $main_id );

			if ( $variation && $parent && $variation->is_type( 'variation' ) && (int) $variation->get_parent_id() === $main_id && Imagint_Quick_View::usable( $parent ) ) {
				// "Any ..." options of the variation take what the visitor picked in the form.
				$chosen = array();
				foreach ( wc_get_product_variation_attributes( $variation_id ) as $name => $value ) {
					$key            = sanitize_title( $name );
					$chosen[ $name ] = '' !== (string) $value ? $value : ( isset( $attributes[ $key ] ) ? $attributes[ $key ] : '' );
				}
				if ( false !== WC()->cart->add_to_cart( $main_id, 1, $variation_id, $chosen ) ) {
					++$added;
					do_action( 'woocommerce_ajax_added_to_cart', $main_id );
				}
				$errors = array_merge( $errors, self::take_errors() );
			} else {
				$errors[] = __( 'Please choose the product options first.', 'elementor-addon' );
			}
		}

		foreach ( $ids as $id ) {
			$product = Imagint_Quick_View::usable( wc_get_product( $id ) );
			if ( ! $product || ! $product->is_type( 'simple' ) ) {
				continue;
			}
			if ( false !== WC()->cart->add_to_cart( $product->get_id(), 1 ) ) {
				++$added;
				do_action( 'woocommerce_ajax_added_to_cart', $product->get_id() );
			}
			$errors = array_merge( $errors, self::take_errors() );
		}

		if ( ! $added ) {
			wp_send_json_error(
				array(
					'message' => $errors ? implode( ' ', array_unique( $errors ) ) : __( 'Nothing could be added to the cart.', 'elementor-addon' ),
				),
				422
			);
		}

		wp_send_json_success(
			array_merge(
				self::fragments(),
				array(
					'added'    => $added,
					'cart_url' => esc_url_raw( wc_get_cart_url() ),
					'errors'   => array_values( array_unique( $errors ) ),
				)
			)
		);
	}
}
