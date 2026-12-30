<?php
/**
 * On / Off / Needs setup for each shop feature, with links to set it up and to view it.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Woo_Status {

	/**
	 * @param string $key A key of Imagint_Woo_Settings::features() or tabs().
	 * @return string 'on', 'off', 'setup' or '' when a status makes no sense.
	 */
	public static function state( $key ) {
		$tools = class_exists( 'Imagint_Shop_Tools' ) ? Imagint_Shop_Tools::all() : array();
		$yes   = function ( $k ) use ( $tools ) {
			return isset( $tools[ $k ] ) && 'yes' === $tools[ $k ];
		};

		if ( array_key_exists( $key, Imagint_Woo_Settings::features() ) ) {
			if ( ! Imagint_Woo_Settings::is_enabled( $key ) ) {
				return 'off';
			}
			return ( 'size-chart' === $key && ! self::has_size_chart() ) ? 'setup' : 'on';
		}

		switch ( $key ) {
			case 'size-charts':
				return self::state( 'size-chart' );
			case 'quotes':
				return $yes( 'qt_enabled' ) ? 'on' : 'off';
			case 'cart-rules':
				$saved = get_option( 'imagint_cart_rules', array() );
				return empty( $saved['rules'] ) ? 'setup' : 'on';
			case 'gift':
				return class_exists( 'Imagint_Gift_Options' ) && Imagint_Gift_Options::is_enabled() ? 'on' : 'off';
			case 'abandoned-carts':
				return $yes( 'ac_enabled' ) ? 'on' : 'off';
			case 'gift-cards':
				if ( ! $yes( 'gc_enabled' ) ) {
					return 'off';
				}
				return self::has_gift_card() ? 'on' : 'setup';
			case 'sales-tools':
				foreach ( array( 'po_enabled', 'dd_enabled', 'ac_enabled', 'qt_enabled', 'sn_enabled', 'gc_enabled' ) as $k ) {
					if ( $yes( $k ) ) {
						return 'on';
					}
				}
				return 'off';
		}
		return '';
	}

	private static function has_size_chart() {
		return (bool) get_posts( array( 'post_type' => 'imagint_sizechart', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids' ) );
	}

	private static function has_gift_card() {
		global $wpdb;
		if ( ! class_exists( 'Imagint_Gift_Card' ) ) {
			return false;
		}
		return (bool) $wpdb->get_var( 'SELECT id FROM ' . Imagint_Gift_Card::table() . ' LIMIT 1' ); // phpcs:ignore WordPress.DB -- table name of this plugin, no user input.
	}

	/** The coloured label ('' when there is no status). */
	public static function badge( $key ) {
		$map = array(
			'on'    => array( __( 'On', 'elementor-addon' ), '#d1fae5', '#065f46' ),
			'off'   => array( __( 'Off', 'elementor-addon' ), '#e5e7eb', '#374151' ),
			'setup' => array( __( 'Needs setup', 'elementor-addon' ), '#fef3c7', '#92400e' ),
		);
		$state = self::state( $key );
		if ( ! isset( $map[ $state ] ) ) {
			return '';
		}
		list( $label, $bg, $fg ) = $map[ $state ];
		return '<span style="display:inline-block;margin:0 8px;padding:1px 8px;border-radius:99px;font-size:11px;font-weight:600;background:' . $bg . ';color:' . $fg . '">' . esc_html( $label ) . '</span>';
	}

	/** "Set it up" and "View it" links ('' when there is nowhere to go). */
	public static function links( $key ) {
		$tab    = function ( $t ) {
			return Imagint_Woo_Settings::page_url( array( 'tab' => $t ) );
		};
		$widget = function ( $name ) {
			return add_query_arg( 'q', rawurlencode( $name ), admin_url( 'admin.php?page=' . Admin_Menu::MENU_SLUG . '-widgets' ) );
		};
		$setup = array(
			'wishlist'        => $widget( 'Wishlist' ),
			'compare'         => $widget( 'Compare' ),
			'quick-view'      => $widget( 'Quick View' ),
			'bought-together' => $widget( 'Frequently Bought' ),
			'back-in-stock'   => $tab( 'back-in-stock' ),
			'recent'          => $widget( 'Recently Viewed' ),
			'size-chart'      => $tab( 'size-charts' ),
			'quotes'          => 'off' === self::state( 'quotes' ) ? $tab( 'sales-tools' ) : '',
			'swatches'        => admin_url( 'edit.php?post_type=product&page=product_attributes' ),
			'abandoned-carts' => $tab( 'sales-tools' ),
			'gift-cards'      => 'off' === self::state( 'gift-cards' ) ? $tab( 'sales-tools' ) : '',
		);
		// Which live page shows it.
		$view = array(
			'templates'     => 'shop',
			'features'      => 'shop',
			'wishlist'      => 'shop',
			'compare'       => 'shop',
			'quick-view'    => 'shop',
			'cart-rules'    => 'cart',
			'account'       => 'myaccount',
			'gift'          => 'checkout',
			'size-chart'    => 'product',
			'size-charts'   => 'product',
			'swatches'      => 'product',
			'back-in-stock' => 'product',
			'recent'        => 'product',
			'bought-together' => 'product',
		);

		$url = '';
		if ( isset( $view[ $key ] ) && 'product' === $view[ $key ] ) {
			$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids' ) );
			$url = $ids ? (string) get_permalink( $ids[0] ) : '';
		} elseif ( isset( $view[ $key ] ) && function_exists( 'wc_get_page_permalink' ) ) {
			$url = (string) wc_get_page_permalink( $view[ $key ] );
		}

		$out = array();
		if ( ! empty( $setup[ $key ] ) ) {
			$out[] = '<a href="' . esc_url( $setup[ $key ] ) . '">' . esc_html__( 'Set it up', 'elementor-addon' ) . '</a>';
		}
		if ( $url ) {
			$out[] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'View it', 'elementor-addon' ) . '</a>';
		}
		return implode( ' &middot; ', $out );
	}
}
