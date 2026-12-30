<?php
/**
 * Product cards
 *
 * The small card list behind the Recently Viewed Products and Cart Cross-sells
 * widgets: picture, name, rating, price and the shop's own add to cart button.
 * No Loop Item template is needed.
 *
 *  - Recently viewed: the visitor's own list, read from the cookie of the
 *    request (see Imagint_Recent_Products). The page prints an empty list and
 *    product-cards.js asks this class for the cards, so the widget also works
 *    on cached pages.
 *  - Cross-sells: what WooCommerce says goes with the products in the cart
 *    (Product data > Linked products > Cross-sells), or the Upsells of those
 *    products. The page prints the cards, and product-cards.js asks for fresh
 *    ones whenever the cart changes (update, remove, add).
 *
 * The request only changes how cards look (how many, which parts, picture size).
 * Which products appear is always decided here, on the server, and only
 * products a visitor may see are ever returned.
 *
 * Filters:
 *   imagint_product_cards_ids ( int[], string $source, array $args ) change the products before they are shown.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Product_Cards {

	/** wc-ajax action. */
	const ACTION = 'imagint_product_cards';

	/** Parts of a card that can be switched on or off. */
	public static function parts() {
		return array( 'image', 'title', 'rating', 'price', 'button' );
	}

	/** Sources: recent, cross (cart cross-sells), upsell (upsells of the cart items), crossup (both). */
	public static function sources() {
		return array( 'recent', 'cross', 'upsell', 'crossup' );
	}

	public static function init() {
		add_action( 'wc_ajax_' . self::ACTION, array( __CLASS__, 'ajax' ) );
	}

	/** URL of the cards request. */
	public static function endpoint() {
		if ( class_exists( 'WC_AJAX' ) ) {
			return WC_AJAX::get_endpoint( self::ACTION );
		}
		return add_query_arg( 'wc-ajax', self::ACTION, home_url( '/' ) );
	}

	/**
	 * Turn anything (a request, widget settings) into safe options.
	 *
	 * @param array $raw source, limit, show (array or comma list), size, exclude.
	 * @return array
	 */
	public static function clean_args( array $raw ) {
		$source = isset( $raw['source'] ) ? sanitize_key( (string) $raw['source'] ) : 'recent';
		if ( ! in_array( $source, self::sources(), true ) ) {
			$source = 'recent';
		}

		$show = isset( $raw['show'] ) ? $raw['show'] : array();
		if ( is_string( $show ) ) {
			$show = explode( ',', $show );
		}
		$show = array_values( array_intersect( self::parts(), array_map( 'sanitize_key', (array) $show ) ) );

		$sizes = array( 'woocommerce_thumbnail', 'woocommerce_single', 'thumbnail', 'medium', 'medium_large', 'large' );
		$size  = isset( $raw['size'] ) ? sanitize_key( (string) $raw['size'] ) : 'woocommerce_thumbnail';
		if ( ! in_array( $size, $sizes, true ) ) {
			$size = 'woocommerce_thumbnail';
		}

		return array(
			'source'  => $source,
			'limit'   => max( 1, min( 12, isset( $raw['limit'] ) ? (int) $raw['limit'] : 4 ) ),
			'show'    => $show,
			'size'    => $size,
			'exclude' => isset( $raw['exclude'] ) ? absint( $raw['exclude'] ) : 0,
		);
	}

	/** IDs of the products in the cart (the product, not the variation). */
	private static function cart_product_ids() {
		if ( ! function_exists( 'WC' ) || ! WC() || empty( WC()->cart ) ) {
			return array();
		}
		$ids = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['product_id'] ) ) {
				$ids[ (int) $item['product_id'] ] = (int) $item['product_id'];
			}
		}
		return array_values( $ids );
	}

	/**
	 * Which products to show, in order.
	 *
	 * @param array $args Clean options (see clean_args()).
	 * @return int[]
	 */
	public static function ids( array $args ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return array();
		}

		$source = $args['source'];
		$ids    = array();

		if ( 'recent' === $source ) {
			if ( class_exists( 'Imagint_Recent_Products' ) ) {
				$ids = Imagint_Recent_Products::ids( 40 );
			}
		} else {
			$in_cart = self::cart_product_ids();

			if ( in_array( $source, array( 'cross', 'crossup' ), true ) && ! empty( WC()->cart ) ) {
				// WooCommerce already leaves out what is in the cart.
				$ids = array_merge( $ids, array_map( 'intval', (array) WC()->cart->get_cross_sells() ) );
			}
			if ( in_array( $source, array( 'upsell', 'crossup' ), true ) ) {
				foreach ( $in_cart as $pid ) {
					$p = wc_get_product( $pid );
					if ( $p ) {
						$ids = array_merge( $ids, array_map( 'intval', (array) $p->get_upsell_ids() ) );
					}
				}
			}
			$ids = array_values( array_diff( array_unique( array_filter( $ids ) ), $in_cart ) );
		}

		if ( $args['exclude'] ) {
			$ids = array_values( array_diff( $ids, array( (int) $args['exclude'] ) ) );
		}

		$ids = (array) apply_filters( 'imagint_product_cards_ids', $ids, $source, $args );

		// Only what a visitor may see (published, catalogue visibility, "hide out of stock").
		$out = array();
		foreach ( $ids as $id ) {
			$p = wc_get_product( absint( $id ) );
			if ( $p && $p->is_visible() ) {
				$out[] = (int) $p->get_id();
			}
			if ( count( $out ) >= $args['limit'] ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * The editor has no history and no cart: show the newest products so the cards can be styled.
	 *
	 * @param int $limit How many.
	 * @return int[]
	 */
	public static function sample_ids( $limit ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return array();
		}
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, (int) $limit ),
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		return array_map( 'intval', $ids );
	}

	/**
	 * The add to cart button of WooCommerce for one product. It is a normal link that also works
	 * without JavaScript; WooCommerce's own script turns it into an AJAX button where it is loaded.
	 *
	 * @param WC_Product $item The product.
	 * @return string HTML.
	 */
	private static function button_html( $item ) {
		if ( ! function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
			return '<a class="button imagint-pc__btn" href="' . esc_url( $item->get_permalink() ) . '">' . esc_html( $item->add_to_cart_text() ) . '</a>';
		}
		// WooCommerce's loop button reads the global product: set it for this card and put the old one back.
		$saved = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		$GLOBALS['product'] = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
		ob_start();
		woocommerce_template_loop_add_to_cart();
		$html = (string) ob_get_clean();
		$GLOBALS['product'] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		return $html;
	}

	/**
	 * The <li> cards for a list of products.
	 *
	 * @param int[] $ids  Products.
	 * @param array $args Clean options.
	 * @return string HTML.
	 */
	public static function cards_html( array $ids, array $args ) {
		$show = $args['show'];
		$html = '';

		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$link  = $product->get_permalink();
			$title = $product->get_name();

			$html .= '<li class="imagint-pc__item"><div class="imagint-pc__card">';

			if ( in_array( 'image', $show, true ) ) {
				// Decorative link: the title link below is the one for keyboards and screen readers.
				$html .= '<a class="imagint-pc__media" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . $product->get_image( $args['size'], array( 'alt' => '' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes its image markup.
			}

			$html .= '<div class="imagint-pc__body">';
			if ( in_array( 'title', $show, true ) ) {
				$html .= '<h3 class="imagint-pc__title"><a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a></h3>';
			}
			if ( in_array( 'rating', $show, true ) && wc_review_ratings_enabled() && $product->get_average_rating() > 0 ) {
				$html .= '<div class="imagint-pc__rating">' . wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes it.
			}
			if ( in_array( 'price', $show, true ) ) {
				$price = $product->get_price_html();
				if ( '' !== $price ) {
					$html .= '<div class="imagint-pc__price">' . $price . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes its price markup.
				}
			}
			if ( in_array( 'button', $show, true ) ) {
				$html .= '<div class="imagint-pc__action">' . self::button_html( $product ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes its button.
			}
			$html .= '</div></div></li>';
		}

		return $html;
	}

	/** Cards for a request: the list the widget asks for (recent products or the cart's cross-sells). */
	public static function ajax() {
		nocache_headers();

		if ( ! function_exists( 'wc_get_product' ) ) {
			wp_send_json_error( array( 'message' => 'no_woocommerce' ), 400 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- a public, read-only list of products a visitor may see anyway.
		$args = self::clean_args(
			array(
				'source'  => isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '',
				'limit'   => isset( $_POST['limit'] ) ? absint( $_POST['limit'] ) : 4,
				'show'    => isset( $_POST['show'] ) ? sanitize_text_field( wp_unslash( $_POST['show'] ) ) : '',
				'size'    => isset( $_POST['size'] ) ? sanitize_key( wp_unslash( $_POST['size'] ) ) : '',
				'exclude' => isset( $_POST['exclude'] ) ? absint( $_POST['exclude'] ) : 0,
			)
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$ids = self::ids( $args );
		wp_send_json_success(
			array(
				'count' => count( $ids ),
				'html'  => self::cards_html( $ids, $args ),
			)
		);
	}
}
