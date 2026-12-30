<?php
/**
 * Order Tracking widget, server side.
 *
 * A visitor types the order number and the billing email; both must match
 * before anything about the order is returned. Orders are read only through
 * WooCommerce's order API, so HPOS works too.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Order_Tracking {

	const ACTION = 'imagint_track';
	const NONCE  = 'imagint_track_nonce';
	const PREFIX = 'imagint_track_rl_';
	const LIMIT  = 8;

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . self::ACTION, array( __CLASS__, 'handle' ) );
			add_action( $hook . self::NONCE, array( __CLASS__, 'nonce' ) );
		}
	}

	public static function nonce() {
		nocache_headers();
		wp_send_json_success( array( 'nonce' => wp_create_nonce( self::ACTION ) ) );
	}

	public static function handle() {
		nocache_headers();
		if ( ! check_ajax_referer( self::ACTION, 'nonce', false ) ) {
			self::fail( __( 'Your session expired. Reload the page and try again.', 'elementor-addon' ), 403 );
		}
		if ( ! function_exists( 'wc_get_order' ) ) {
			self::fail( __( 'Order tracking is not available right now.', 'elementor-addon' ) );
		}

		$number = ltrim( trim( self::post( 'order' ) ), '#' );
		$email  = strtolower( sanitize_email( self::post( 'email' ) ) );
		if ( '' === $number || ! is_email( $email ) ) {
			self::fail( __( 'Enter your order number and billing email.', 'elementor-addon' ) );
		}

		// Only failed lookups count, so nobody can guess order numbers at speed.
		$ip  = Imagint_Client_IP::get();
		$key = self::PREFIX . md5( (string) apply_filters( 'imagint_track_client_ip', $ip ) );
		if ( (int) get_transient( $key ) >= self::LIMIT ) {
			self::fail( __( 'Too many attempts. Please wait a few minutes and try again.', 'elementor-addon' ), 429 );
		}

		// The same filter WooCommerce's own tracking form uses, so custom order number plugins work.
		$id    = absint( apply_filters( 'woocommerce_shortcode_order_tracking_order_id', $number ) );
		$order = $id ? wc_get_order( $id ) : false;

		// Refunds have no billing email, and unfinished checkouts are not orders yet.
		if ( ! $order || ! is_callable( array( $order, 'get_billing_email' ) )
			|| $order->has_status( array( 'checkout-draft', 'trash' ) )
			|| ! hash_equals( strtolower( $order->get_billing_email() ), $email ) ) {
			set_transient( $key, (int) get_transient( $key ) + 1, 10 * MINUTE_IN_SECONDS );
			self::fail( __( 'No order matches that number and email.', 'elementor-addon' ), 404 );
		}

		wp_send_json_success(
			array(
				'html' => self::render( $order, '1' === self::post( 'items' ), '1' === self::post( 'notes' ) ),
			)
		);
	}

	/** Index of the progress step for a status, or -1 when the order left the normal path. */
	public static function step( $status ) {
		$steps = array(
			'pending'    => 0,
			'on-hold'    => 0,
			'processing' => 1,
			'shipped'    => 2,
			'completed'  => 3,
		);
		$steps = apply_filters( 'imagint_track_status_steps', $steps );
		return isset( $steps[ $status ] ) ? (int) $steps[ $status ] : -1;
	}

	/** Tracking numbers saved by the common shipment tracking plugins. */
	private static function tracking( $order ) {
		$out = array();
		foreach ( (array) $order->get_meta( '_wc_shipment_tracking_items' ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['tracking_number'] ) ) {
				continue;
			}
			$carrier = ! empty( $item['custom_tracking_provider'] ) ? $item['custom_tracking_provider'] : ( isset( $item['tracking_provider'] ) ? $item['tracking_provider'] : '' );
			$out[]   = array(
				'carrier' => (string) $carrier,
				'number'  => (string) $item['tracking_number'],
				'url'     => isset( $item['custom_tracking_link'] ) ? (string) $item['custom_tracking_link'] : '',
			);
		}
		return (array) apply_filters( 'imagint_track_shipments', $out, $order );
	}

	private static function render( $order, $items, $notes ) {
		$status = $order->get_status();
		$step   = self::step( $status );
		$date   = $order->get_date_created();

		$html  = '<h3 class="imagint-track__title">' . esc_html( sprintf( /* translators: %s: order number */ __( 'Order #%s', 'elementor-addon' ), $order->get_order_number() ) ) . '</h3>';
		$html .= '<p class="imagint-track__meta">';
		if ( $date ) {
			$html .= esc_html( sprintf( /* translators: %s: date */ __( 'Placed on %s.', 'elementor-addon' ), wc_format_datetime( $date ) ) ) . ' ';
		}
		$html .= esc_html__( 'Status:', 'elementor-addon' ) . ' <strong>' . esc_html( wc_get_order_status_name( $status ) ) . '</strong></p>';

		if ( $step >= 0 ) {
			$labels = array( __( 'Order placed', 'elementor-addon' ), __( 'Processing', 'elementor-addon' ), __( 'Shipped', 'elementor-addon' ), __( 'Completed', 'elementor-addon' ) );
			$html  .= '<ol class="imagint-track__steps">';
			foreach ( $labels as $i => $label ) {
				$class = $i <= $step ? ' class="is-done"' : '';
				$now   = $i === $step ? ' aria-current="step"' : '';
				$html .= '<li' . $class . $now . '><span>' . esc_html( $label ) . '</span></li>';
			}
			$html .= '</ol>';
		}

		foreach ( self::tracking( $order ) as $t ) {
			$number = esc_html( $t['number'] );
			if ( ! empty( $t['url'] ) ) {
				$number = '<a href="' . esc_url( $t['url'] ) . '" target="_blank" rel="noopener">' . $number . '</a>';
			}
			$html .= '<p class="imagint-track__shipment">' . esc_html( $t['carrier'] ? $t['carrier'] : __( 'Tracking number', 'elementor-addon' ) ) . ': ' . $number . '</p>';
		}

		if ( $items ) {
			$html .= '<table class="imagint-track__items"><tbody>';
			foreach ( $order->get_items() as $item ) {
				$html .= '<tr><td>' . esc_html( $item->get_name() ) . ' &times; ' . (int) $item->get_quantity() . '</td><td>' . wp_kses_post( $order->get_formatted_line_subtotal( $item ) ) . '</td></tr>';
			}
			$html .= '</tbody><tfoot><tr><th scope="row">' . esc_html__( 'Total', 'elementor-addon' ) . '</th><td>' . wp_kses_post( $order->get_formatted_order_total() ) . '</td></tr></tfoot></table>';
		}

		if ( $notes ) {
			// Only notes the shop marked "to customer"; private notes are never returned here.
			foreach ( $order->get_customer_order_notes() as $note ) {
				$html .= '<div class="imagint-track__note">' . wp_kses_post( wpautop( wptexturize( $note->comment_content ) ) ) . '</div>';
			}
		}
		return $html;
	}

	private static function post( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
	}

	private static function fail( $message, $status = 400 ) {
		wp_send_json_error( array( 'message' => $message ), $status );
	}
}
