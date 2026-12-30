<?php
/**
 * Quick View (WooCommerce)
 *
 * The server side of the Quick View widget. Two small WooCommerce AJAX
 * endpoints (they run through ?wc-ajax=..., the same fast route WooCommerce
 * uses for its own cart requests):
 *
 *   imagint_quick_view   GET   The product, ready to drop into the popup:
 *                              gallery, title, rating, price, short text,
 *                              WooCommerce's own add to cart form, meta.
 *   imagint_qv_add       POST  Adds the product to the cart from that form
 *                              without leaving the page.
 *
 * The add to cart form is WooCommerce's own (the one a product page shows),
 * so variations, quantities, grouped products, stock limits and every
 * "woocommerce_add_to_cart_validation" rule of other plugins keep working.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Quick_View {

	/** Product types whose WooCommerce form works inside a popup. */
	const FORM_TYPES = array( 'simple', 'variable', 'grouped', 'external' );

	public static function init() {
		// Switched off on the Imagint Addons > WooCommerce screen.
		if ( ! Imagint_Woo_Settings::is_enabled( 'quick-view' ) ) {
			return;
		}

		add_action( 'wc_ajax_imagint_quick_view', array( __CLASS__, 'ajax_view' ) );
		add_action( 'wc_ajax_imagint_qv_add', array( __CLASS__, 'ajax_add' ) );
	}

	/** URL of one of the endpoints. */
	public static function endpoint( $action ) {
		if ( class_exists( 'WC_AJAX' ) ) {
			return WC_AJAX::get_endpoint( $action );
		}
		return add_query_arg( 'wc-ajax', $action, home_url( '/' ) );
	}

	/** Used as a filter callback to switch WooCommerce's "redirect to cart after adding" off. */
	public static function option_no() {
		return 'no';
	}

	/**
	 * A product visitors may open: published (drafts and private products only
	 * for people who can edit them) and not password protected. A variation is
	 * swapped for its parent.
	 *
	 * @param WC_Product|false|null $product Product.
	 * @return WC_Product|null
	 */
	public static function usable( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return null;
		}
		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
			if ( ! $product instanceof WC_Product ) {
				return null;
			}
		}
		$can_edit = current_user_can( 'edit_post', $product->get_id() );
		if ( 'publish' !== $product->get_status() && ! $can_edit ) {
			return null;
		}
		if ( post_password_required( $product->get_id() ) && ! $can_edit ) {
			return null;
		}
		return $product;
	}

	/* ------------------------------------------------------------
	 * Endpoint: the popup content
	 * ---------------------------------------------------------- */

	public static function ajax_view() {
		if ( ! function_exists( 'wc_get_product' ) ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce is not active.', 'elementor-addon' ) ), 500 );
		}

		// Price and stock can differ per visitor, so never serve this from a cache.
		if ( function_exists( 'wc_nocache_headers' ) ) {
			wc_nocache_headers();
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a read-only view of a public product.
		$id      = isset( $_GET['product_id'] ) ? absint( wp_unslash( $_GET['product_id'] ) ) : 0;
		$product = $id ? self::usable( wc_get_product( $id ) ) : null;

		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'This product could not be found.', 'elementor-addon' ) ), 404 );
		}

		$flag = function ( $key ) {
			return ! isset( $_GET[ $key ] ) || '1' === $_GET[ $key ];
		};

		$opts = array(
			'thumbs'       => $flag( 'thumbs' ),
			'rating'       => $flag( 'rating' ),
			'excerpt'      => $flag( 'excerpt' ),
			'meta'         => $flag( 'meta' ),
			'details'      => $flag( 'details' ),
			'details_text' => isset( $_GET['details_text'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['details_text'] ) ), 0, 60 ) : '',
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		wp_send_json_success(
			array(
				'html'  => self::render( $product, $opts ),
				'title' => $product->get_name(),
			)
		);
	}

	/**
	 * The popup content, with the global $post and $product pointing at the
	 * product (WooCommerce templates and the plugins that hook into them expect that).
	 *
	 * @param WC_Product $product Product.
	 * @param array      $opts    thumbs, rating, excerpt, meta, details, details_text.
	 * @return string HTML.
	 */
	public static function render( $product, array $opts ) {
		$old_post    = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$old_product = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;

		$target_post = get_post( $product->get_id() );
		if ( $target_post ) {
			$GLOBALS['post'] = $target_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $target_post );
		}
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$html = '';
		ob_start();
		try {
			self::output( $product, $opts );
			$html = ob_get_clean();
		} catch ( \Throwable $e ) {
			ob_end_clean();
			$html = '';
		} finally {
			if ( $old_post instanceof WP_Post ) {
				$GLOBALS['post'] = $old_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				setup_postdata( $old_post );
			} else {
				unset( $GLOBALS['post'] );
			}
			if ( $old_product ) {
				$GLOBALS['product'] = $old_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			} else {
				unset( $GLOBALS['product'] );
			}
		}

		return $html;
	}

	private static function output( $product, array $opts ) {
		$id   = $product->get_id();
		$size = apply_filters( 'imagint_quick_view_image_size', 'woocommerce_single', $product );
		$type = $product->get_type();

		/* ---------------- Pictures ---------------- */
		$main_id     = (int) $product->get_image_id();
		$gallery_ids = array_map( 'absint', (array) $product->get_gallery_image_ids() );
		$all_ids     = array_values( array_unique( array_filter( array_merge( $main_id ? array( $main_id ) : array(), $gallery_ids ) ) ) );

		echo '<div class="iqv-content" data-product-id="' . esc_attr( $id ) . '">';

		echo '<div class="iqv-gallery"><div class="iqv-main">';
		if ( $product->is_on_sale() ) {
			echo '<span class="iqv-badge">' . esc_html__( 'Sale!', 'elementor-addon' ) . '</span>';
		}
		if ( $main_id ) {
			echo wp_get_attachment_image( $main_id, $size, false, array( 'class' => 'iqv-main-img' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapes it.
		} else {
			echo '<img class="iqv-main-img" src="' . esc_url( wc_placeholder_img_src( $size ) ) . '" alt="">';
		}
		echo '</div>';

		if ( ! empty( $opts['thumbs'] ) && count( $all_ids ) > 1 ) {
			echo '<div class="iqv-thumbs">';
			foreach ( $all_ids as $i => $img_id ) {
				$src = wp_get_attachment_image_url( $img_id, $size );
				if ( ! $src ) {
					continue;
				}
				$srcset = wp_get_attachment_image_srcset( $img_id, $size );
				$sizes  = wp_get_attachment_image_sizes( $img_id, $size );
				$alt    = (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true );
				printf(
					'<button type="button" class="iqv-thumb%1$s" data-src="%2$s" data-srcset="%3$s" data-sizes="%4$s" data-alt="%5$s" aria-label="%6$s">%7$s</button>',
					0 === $i ? ' is-active' : '',
					esc_url( $src ),
					esc_attr( (string) $srcset ),
					esc_attr( (string) $sizes ),
					esc_attr( $alt ),
					/* translators: %d: picture number */
					esc_attr( sprintf( __( 'Show picture %d', 'elementor-addon' ), $i + 1 ) ),
					wp_get_attachment_image( $img_id, 'woocommerce_gallery_thumbnail' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapes it.
				);
			}
			echo '</div>';
		}
		echo '</div>'; // .iqv-gallery

		/* ---------------- Summary ---------------- */
		echo '<div class="iqv-summary">';
		echo '<h2 class="iqv-title" id="iqv-title">' . esc_html( $product->get_name() ) . '</h2>';

		if ( ! empty( $opts['rating'] ) && ( ! function_exists( 'wc_review_ratings_enabled' ) || wc_review_ratings_enabled() ) ) {
			$count = (int) $product->get_review_count();
			if ( $count > 0 ) {
				echo '<div class="iqv-rating">' . wc_get_rating_html( (float) $product->get_average_rating(), $count ) . '<span class="iqv-rating-count">(' . esc_html( $count ) . ')</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce markup.
			}
		}

		echo '<div class="iqv-price price">' . wp_kses_post( $product->get_price_html() ) . '</div>';

		if ( ! empty( $opts['excerpt'] ) ) {
			$short = $product->get_short_description();
			if ( '' !== trim( wp_strip_all_tags( (string) $short ) ) ) {
				echo '<div class="iqv-excerpt">' . wp_kses_post( apply_filters( 'woocommerce_short_description', $short ) ) . '</div>';
			}
		}

		/* ---------------- Add to cart (WooCommerce's own form) ---------------- */
		$has_form = in_array( $type, self::FORM_TYPES, true ) && has_action( 'woocommerce_' . $type . '_add_to_cart' );
		if ( $has_form ) {
			echo '<div class="iqv-cart">';
			if ( 'simple' === $type && ! $product->is_in_stock() ) {
				if ( function_exists( 'wc_get_stock_html' ) ) {
					echo wc_get_stock_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce markup.
				}
			} else {
				do_action( 'woocommerce_' . $type . '_add_to_cart' );
			}
			echo '</div>';
		}

		/* ---------------- Meta ---------------- */
		if ( ! empty( $opts['meta'] ) ) {
			$rows = '';
			$sku  = $product->get_sku();
			if ( $sku && function_exists( 'wc_product_sku_enabled' ) && wc_product_sku_enabled() ) {
				$rows .= '<div class="iqv-meta-row"><span class="iqv-meta-label">' . esc_html__( 'SKU:', 'elementor-addon' ) . '</span> ' . esc_html( $sku ) . '</div>';
			}
			$cats = wc_get_product_category_list( $id, ', ' );
			if ( $cats ) {
				$label = _n( 'Category:', 'Categories:', count( $product->get_category_ids() ), 'elementor-addon' );
				$rows .= '<div class="iqv-meta-row"><span class="iqv-meta-label">' . esc_html( $label ) . '</span> ' . wp_kses_post( $cats ) . '</div>';
			}
			if ( '' !== $rows ) {
				echo '<div class="iqv-meta">' . $rows . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			}
		}

		/* ---------------- Link to the full page ---------------- */
		// Product types the popup cannot sell (bundles, bookings ...) always get the link.
		if ( ! empty( $opts['details'] ) || ! $has_form ) {
			$text = ! empty( $opts['details_text'] ) ? $opts['details_text'] : __( 'View full details', 'elementor-addon' );
			echo '<a class="iqv-details" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $text ) . '</a>';
		}

		echo '</div>'; // .iqv-summary
		echo '</div>'; // .iqv-content
	}

	/* ------------------------------------------------------------
	 * Endpoint: add to cart
	 * ---------------------------------------------------------- */

	public static function ajax_add() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		if ( 'POST' !== $method ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'elementor-addon' ) ), 405 );
		}
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'The cart is not available.', 'elementor-addon' ) ), 500 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce's own add to cart has no nonce either: the cart belongs to the visitor's session.
		$id      = isset( $_POST['add-to-cart'] ) ? absint( wp_unslash( $_POST['add-to-cart'] ) ) : 0;
		$product = $id ? self::usable( wc_get_product( $id ) ) : null;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'This product could not be found.', 'elementor-addon' ) ), 404 );
		}

		if ( ! class_exists( 'WC_Form_Handler' ) && defined( 'WC_ABSPATH' ) ) {
			include_once WC_ABSPATH . 'includes/class-wc-form-handler.php';
		}
		if ( ! class_exists( 'WC_Form_Handler' ) ) {
			wp_send_json_error( array( 'message' => __( 'The cart is not available.', 'elementor-addon' ) ), 500 );
		}

		wc_clear_notices();

		$hash_before = method_exists( WC()->cart, 'get_cart_hash' ) ? WC()->cart->get_cart_hash() : '';

		// The very same code a product page runs: it checks the chosen options,
		// quantities and stock, and fires every WooCommerce add to cart hook.
		$_REQUEST['add-to-cart'] = $id;
		add_filter( 'pre_option_woocommerce_cart_redirect_after_add', array( __CLASS__, 'option_no' ) );
		add_filter( 'woocommerce_add_to_cart_redirect', '__return_false', 9999 );
		try {
			WC_Form_Handler::add_to_cart_action( false );
		} finally {
			remove_filter( 'pre_option_woocommerce_cart_redirect_after_add', array( __CLASS__, 'option_no' ) );
			remove_filter( 'woocommerce_add_to_cart_redirect', '__return_false', 9999 );
		}

		$errors   = wc_get_notices( 'error' );
		$success  = wc_get_notices( 'success' );
		$hash_now = method_exists( WC()->cart, 'get_cart_hash' ) ? WC()->cart->get_cart_hash() : '';
		wc_clear_notices();

		$problems = array();
		foreach ( (array) $errors as $notice ) {
			$text = is_array( $notice ) && isset( $notice['notice'] ) ? $notice['notice'] : ( is_string( $notice ) ? $notice : '' );
			$text = trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $text ) {
				$problems[] = $text;
			}
		}

		if ( ! empty( $errors ) || ( $hash_now === $hash_before && empty( $success ) ) ) {
			wp_send_json_error(
				array(
					'message' => ! empty( $problems ) ? implode( ' ', $problems ) : __( 'The product could not be added to your cart.', 'elementor-addon' ),
				)
			);
		}

		ob_start();
		if ( function_exists( 'woocommerce_mini_cart' ) ) {
			woocommerce_mini_cart();
		}
		$mini = ob_get_clean();

		$fragments = apply_filters(
			'woocommerce_add_to_cart_fragments',
			array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' )
		);

		wp_send_json_success(
			array(
				'fragments' => $fragments,
				'cart_hash' => $hash_now,
				/* translators: %s: product name */
				'message'   => sprintf( __( '“%s” has been added to your cart.', 'elementor-addon' ), $product->get_name() ),
				'cart_url'  => wc_get_cart_url(),
				'count'     => (int) WC()->cart->get_cart_contents_count(),
			)
		);
	}
}
