<?php
/**
 * Sales notifications (WooCommerce)
 *
 * Small pop-ups in a corner of the shop: "Someone from Johor Bahru bought Linen Shirt, 5 minutes ago",
 * with the product picture and a link to the product.
 *
 * Only real orders are shown. Nothing is made up, because invented "social proof" misleads shoppers
 * and is against consumer-protection rules in many countries, so there is no "fake notices" option.
 *
 * What is shown about a buyer is chosen in the settings and is deliberately little:
 *   city        "Someone from Johor Bahru"
 *   first_name  "Anna from Johor Bahru"
 *   someone     "Someone"
 * Never an email address, a surname, an order number or a street. Orders from the last N days are
 * used, one notice per product (the newest), at most the set number, and nothing is shown until there
 * are at least the set minimum, so a quiet shop does not announce "1 sale this week".
 *
 * How it works: the list is built from the orders at most every five minutes (a transient) and served
 * by the public route GET /wp-json/imagint/v1/sales-notices, so cached pages still show fresh sales.
 * assets/sales-notice/sales-notice.js fetches it and shows one notice at a time; a visitor can close
 * them for the rest of the visit. The text is placed with textContent, never as HTML.
 *
 * Settings: sn_* in Imagint_Shop_Tools.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Sales_Notice {

	const CACHE_KEY = 'imagint_sn_cache';
	const CACHE_TTL = 300;

	public static function init() {
		if ( ! Imagint_Shop_Tools::is_on( 'social' ) ) {
			return;
		}
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		// An order that is placed or changes status makes the list stale.
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'forget' ) );
	}

	/* ---------------------------------------------------------------
	 * The rules (no WordPress needed beyond sanitizing)
	 * ------------------------------------------------------------- */

	/** The buyer as text. */
	public static function who( $mode, $first_name, $city ) {
		$first = trim( sanitize_text_field( (string) $first_name ) );
		$city  = trim( sanitize_text_field( (string) $city ) );
		$first = function_exists( 'mb_substr' ) ? mb_substr( $first, 0, 30 ) : substr( $first, 0, 30 );
		$city  = function_exists( 'mb_substr' ) ? mb_substr( $city, 0, 60 ) : substr( $city, 0, 60 );

		$someone = __( 'Someone', 'elementor-addon' );

		if ( 'someone' === $mode ) {
			return $someone;
		}
		if ( 'first_name' === $mode && '' !== $first ) {
			/* translators: 1: first name, 2: city */
			return '' !== $city ? sprintf( __( '%1$s from %2$s', 'elementor-addon' ), $first, $city ) : $first;
		}
		/* translators: %s: city */
		return '' !== $city ? sprintf( __( 'Someone from %s', 'elementor-addon' ), $city ) : $someone;
	}

	/**
	 * Turns orders into notices: the newest per product, at most $max, and none at all when there are
	 * fewer than $min.
	 *
	 * @param array[] $rows Newest first. Each: product_id, name, url, image, ts, first_name, city.
	 * @return array[] who, product, url, image, ts.
	 */
	public static function select( array $rows, $mode, $max, $min ) {
		$seen = array();
		$out  = array();
		foreach ( $rows as $row ) {
			$pid = isset( $row['product_id'] ) ? (int) $row['product_id'] : 0;
			if ( $pid <= 0 || isset( $seen[ $pid ] ) || empty( $row['name'] ) ) {
				continue;
			}
			$seen[ $pid ] = true;
			$out[]        = array(
				'who'     => self::who( $mode, isset( $row['first_name'] ) ? $row['first_name'] : '', isset( $row['city'] ) ? $row['city'] : '' ),
				'product' => wp_strip_all_tags( (string) $row['name'] ),
				'url'     => isset( $row['url'] ) ? (string) $row['url'] : '',
				'image'   => isset( $row['image'] ) ? (string) $row['image'] : '',
				'ts'      => isset( $row['ts'] ) ? (int) $row['ts'] : 0,
			);
			if ( count( $out ) >= (int) $max ) {
				break;
			}
		}
		return count( $out ) >= (int) $min ? $out : array();
	}

	/* ---------------------------------------------------------------
	 * The list
	 * ------------------------------------------------------------- */

	/** The notices, from the cache when it is fresh. */
	public static function notices() {
		$cached = get_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$rows = array();
		if ( function_exists( 'wc_get_orders' ) ) {
			$days   = Imagint_Shop_Tools::number( 'sn_days', 1, 30 );
			$orders = wc_get_orders(
				array(
					'limit'        => 100,
					'status'       => array( 'processing', 'completed', 'on-hold' ),
					'date_created' => '>' . ( time() - $days * DAY_IN_SECONDS ),
					'orderby'      => 'date',
					'order'        => 'DESC',
					'return'       => 'objects',
				)
			);
			foreach ( $orders as $order ) {
				foreach ( $order->get_items() as $item ) {
					$product = $item->get_product();
					$parent  = $product && $product->is_type( 'variation' ) ? wc_get_product( $product->get_parent_id() ) : $product;
					if ( ! $parent || 'publish' !== $parent->get_status() || 'hidden' === $parent->get_catalog_visibility() ) {
						continue;
					}
					$image = wp_get_attachment_image_url( $parent->get_image_id(), 'thumbnail' );
					$rows[] = array(
						'product_id' => $parent->get_id(),
						'name'       => $parent->get_name(),
						'url'        => get_permalink( $parent->get_id() ),
						'image'      => $image ? $image : '',
						'ts'         => $order->get_date_created() ? $order->get_date_created()->getTimestamp() : 0,
						'first_name' => $order->get_billing_first_name(),
						'city'       => $order->get_billing_city(),
					);
					break; // One notice per order: its first product.
				}
			}
		}

		$notices = self::select( $rows, (string) Imagint_Shop_Tools::get( 'sn_who' ), Imagint_Shop_Tools::number( 'sn_max', 1, 20 ), Imagint_Shop_Tools::number( 'sn_min', 1, 10 ) );
		set_transient( self::CACHE_KEY, $notices, self::CACHE_TTL );
		return $notices;
	}

	public static function forget() {
		delete_transient( self::CACHE_KEY );
	}

	/* ---------------------------------------------------------------
	 * Route and script
	 * ------------------------------------------------------------- */

	public static function register_routes() {
		register_rest_route(
			'imagint/v1',
			'/sales-notices',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_notices' ),
				'permission_callback' => '__return_true', // Public on purpose: it holds only what a notice shows (see the top of this file).
			)
		);
	}

	public static function rest_notices() {
		$response = rest_ensure_response( self::notices() );
		if ( is_object( $response ) && method_exists( $response, 'header' ) ) {
			$response->header( 'Cache-Control', 'public, max-age=' . self::CACHE_TTL );
		}
		return $response;
	}

	private static function in_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	public static function enqueue() {
		if ( is_admin() || self::in_editor() ) {
			return;
		}
		if ( 'yes' === Imagint_Shop_Tools::get( 'sn_hide_checkout' ) && ( ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_cart' ) && is_cart() ) ) ) {
			return;
		}

		wp_enqueue_style( 'imagint-sales-notice-style' );
		wp_enqueue_script( 'imagint-sales-notice-script' );
		wp_add_inline_script(
			'imagint-sales-notice-script',
			'window.imagintSales=' . wp_json_encode(
				array(
					'endpoint'   => rest_url( 'imagint/v1/sales-notices' ),
					'text'       => (string) Imagint_Shop_Tools::get( 'sn_text' ),
					'position'   => (string) Imagint_Shop_Tools::get( 'sn_position' ),
					'delay'      => Imagint_Shop_Tools::number( 'sn_delay', 0, 60 ),
					'duration'   => Imagint_Shop_Tools::number( 'sn_duration', 2, 30 ),
					'gap'        => Imagint_Shop_Tools::number( 'sn_gap', 2, 120 ),
					'link'       => 'yes' === Imagint_Shop_Tools::get( 'sn_link' ),
					'hideMobile' => 'yes' === Imagint_Shop_Tools::get( 'sn_hide_mobile' ),
					'close'      => __( 'Close', 'elementor-addon' ),
					'justNow'    => __( 'just now', 'elementor-addon' ),
				)
			) . ';',
			'before'
		);
	}
}
