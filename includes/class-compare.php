<?php
/**
 * Product Compare (WooCommerce)
 *
 * The server side of the Compare Button, Compare Bar and Compare Table
 * widgets.
 *
 * Which products a visitor picked is NOT kept on the server. It lives in a
 * first-party cookie (imagint_compare, product IDs, newest first) that
 * compare.js writes in the browser, on purpose: pages are often served from a
 * page cache, where PHP does not run, so a server-side cookie would silently
 * stop working. The comparison is a short-lived choice, so it is not saved in
 * the account of a logged-in visitor either.
 *
 * Two small WooCommerce AJAX endpoints (they run through ?wc-ajax=..., the
 * same fast route WooCommerce uses for its own cart requests). Both only read
 * public product data, so they need no nonce:
 *
 *   imagint_compare_items   GET  ids=1,2,3
 *                                Small cards (name, link, picture) for the
 *                                floating Compare Bar. Answers with the IDs
 *                                that are still valid.
 *   imagint_compare_table   GET  ids, rows, remove, words
 *                                The side-by-side table, ready to drop into
 *                                the Compare Table widget.
 *
 * Filters:
 *   imagint_compare_max          ( int )   how many products can be compared (default 4, from 2 to 8).
 *   imagint_compare_cookie_days  ( int )   how long the cookie lives (default 30).
 *   imagint_compare_labels       ( array ) the row names of the table, by row key.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Compare {

	/** Cookie with the list (comma separated IDs, newest first). */
	const COOKIE = 'imagint_compare';

	/** Rows a table can show, in the order they are printed. */
	const ROWS = array( 'image', 'price', 'rating', 'stock', 'sku', 'desc', 'weight', 'dims', 'attrs', 'cart' );

	public static function init() {
		// Switched off on the Imagint Addons > WooCommerce screen.
		if ( ! Imagint_Woo_Settings::is_enabled( 'compare' ) ) {
			return;
		}

		add_action( 'wc_ajax_imagint_compare_items', array( __CLASS__, 'ajax_items' ) );
		add_action( 'wc_ajax_imagint_compare_table', array( __CLASS__, 'ajax_table' ) );

		// Safety net: the widgets print the settings themselves, this covers pages where only one of them is present.
		add_action( 'wp_footer', array( __CLASS__, 'print_config' ), 4 );
	}

	/* ------------------------------------------------------------
	 * Settings
	 * ---------------------------------------------------------- */

	/** URL of one of the endpoints. */
	public static function endpoint( $action ) {
		if ( class_exists( 'WC_AJAX' ) ) {
			return WC_AJAX::get_endpoint( $action );
		}
		return add_query_arg( 'wc-ajax', $action, home_url( '/' ) );
	}

	/** How many products can be compared at once. */
	public static function max_items() {
		return max( 2, min( 8, (int) apply_filters( 'imagint_compare_max', Imagint_Woo_Settings::number( 'cmp_max', 4, 2, 8 ) ) ) );
	}

	/** Settings for compare.js. */
	public static function config() {
		return array(
			'items' => self::endpoint( 'imagint_compare_items' ),
			'table' => self::endpoint( 'imagint_compare_table' ),
			'max'   => self::max_items(),
			'days'  => max( 1, min( 365, (int) apply_filters( 'imagint_compare_cookie_days', 30 ) ) ),
		);
	}

	/** Hand the settings to compare.js, once per page. */
	public static function print_config() {
		static $done = false;
		if ( $done || ! wp_script_is( 'compare-script', 'registered' ) || ! wp_script_is( 'compare-script', 'enqueued' ) ) {
			return;
		}
		if ( wp_script_is( 'compare-script', 'done' ) ) {
			return;
		}
		$done = true;
		wp_add_inline_script( 'compare-script', 'window.imagintCompare=' . wp_json_encode( self::config() ) . ';', 'before' );
	}

	/** The names of the table rows. */
	public static function labels() {
		return apply_filters(
			'imagint_compare_labels',
			array(
				'product' => __( 'Product', 'elementor-addon' ),
				'price'   => __( 'Price', 'elementor-addon' ),
				'rating'  => __( 'Rating', 'elementor-addon' ),
				'stock'   => __( 'Availability', 'elementor-addon' ),
				'sku'     => __( 'SKU', 'elementor-addon' ),
				'desc'    => __( 'Description', 'elementor-addon' ),
				'weight'  => __( 'Weight', 'elementor-addon' ),
				'dims'    => __( 'Dimensions', 'elementor-addon' ),
				'cart'    => __( 'Buy', 'elementor-addon' ),
			)
		);
	}

	/**
	 * Turn anything into a clean list of post IDs: positive integers, no
	 * duplicates, original order, at most max_items().
	 *
	 * @param array|string $raw Comma separated string or an array.
	 * @return int[]
	 */
	public static function clean_ids( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = explode( ',', substr( $raw, 0, 400 ) );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$ids = array();
		foreach ( $raw as $value ) {
			$id = is_scalar( $value ) ? absint( $value ) : 0;
			if ( $id ) {
				$ids[ $id ] = $id;
			}
		}
		return array_slice( array_values( $ids ), 0, self::max_items() );
	}

	/**
	 * The products of a list of IDs that visitors may see, in the same order.
	 * A variation is swapped for its parent product and a product that cannot
	 * be shown (deleted, draft, password protected) is left out.
	 *
	 * @param int[] $ids IDs.
	 * @return WC_Product[]
	 */
	public static function products( array $ids ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return array();
		}
		$out = array();
		foreach ( $ids as $id ) {
			$product = Imagint_Quick_View::usable( wc_get_product( (int) $id ) );
			if ( $product && ! isset( $out[ $product->get_id() ] ) ) {
				$out[ $product->get_id() ] = $product;
			}
		}
		return array_values( $out );
	}

	/** Parse the "rows" request value into a list of known row keys, in table order. */
	public static function clean_rows( $raw ) {
		$asked = is_string( $raw ) ? explode( ',', substr( $raw, 0, 200 ) ) : (array) $raw;
		$asked = array_map( 'sanitize_key', $asked );
		return array_values( array_intersect( self::ROWS, $asked ) );
	}

	/* ------------------------------------------------------------
	 * Endpoint: cards for the Compare Bar
	 * ---------------------------------------------------------- */

	public static function ajax_items() {
		if ( ! function_exists( 'wc_get_product' ) ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce is not active.', 'elementor-addon' ) ), 500 );
		}
		if ( function_exists( 'wc_nocache_headers' ) ) {
			wc_nocache_headers();
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only view of public products.
		$ids   = self::clean_ids( isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '' );
		$items = array();
		$valid = array();

		foreach ( self::products( $ids ) as $product ) {
			$image_id = (int) $product->get_image_id();
			$src      = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_gallery_thumbnail' ) : '';
			if ( ! $src ) {
				$src = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' ) : '';
			}
			$valid[]  = $product->get_id();
			$items[]  = array(
				'id'    => $product->get_id(),
				'title' => wp_strip_all_tags( $product->get_name() ),
				'url'   => esc_url_raw( get_permalink( $product->get_id() ) ),
				'img'   => esc_url_raw( (string) $src ),
			);
		}

		wp_send_json_success(
			array(
				'ids'   => $valid,
				'items' => $items,
			)
		);
	}

	/* ------------------------------------------------------------
	 * Endpoint: the comparison table
	 * ---------------------------------------------------------- */

	public static function ajax_table() {
		if ( ! function_exists( 'wc_get_product' ) ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce is not active.', 'elementor-addon' ) ), 500 );
		}
		// Price and stock can differ per visitor, so never serve this from a cache.
		if ( function_exists( 'wc_nocache_headers' ) ) {
			wc_nocache_headers();
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a read-only view of public products.
		$ids  = self::clean_ids( isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '' );
		$rows = self::clean_rows( isset( $_GET['rows'] ) ? sanitize_text_field( wp_unslash( $_GET['rows'] ) ) : '' );
		$opts = array(
			'rows'   => $rows,
			'remove' => ! isset( $_GET['remove'] ) || '1' === $_GET['remove'],
			'words'  => isset( $_GET['words'] ) ? max( 5, min( 80, absint( wp_unslash( $_GET['words'] ) ) ) ) : 20,
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$products = self::products( $ids );
		$valid    = array();
		foreach ( $products as $product ) {
			$valid[] = $product->get_id();
		}

		wp_send_json_success(
			array(
				'ids'  => $valid,
				'html' => $products ? self::render_table( $products, $opts ) : '',
			)
		);
	}

	/* ------------------------------------------------------------
	 * The table
	 * ---------------------------------------------------------- */

	/**
	 * Run $callback with the global $product pointing at $product (the
	 * WooCommerce loop templates expect that). Restored afterwards.
	 *
	 * @param WC_Product $product  Product.
	 * @param callable   $callback Called with no arguments.
	 * @return mixed What the callback returns.
	 */
	private static function with_product( $product, $callback ) {
		$had = array_key_exists( 'product', $GLOBALS );
		$old = $had ? $GLOBALS['product'] : null;

		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
		$result             = call_user_func( $callback );

		if ( $had ) {
			$GLOBALS['product'] = $old; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		} else {
			unset( $GLOBALS['product'] );
		}
		return $result;
	}

	/** Plain text of a cell, used to find out whether all products have the same value. */
	private static function plain( $html ) {
		return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $html ) ) );
	}

	/** The value shown when a product has nothing for a row. */
	private static function dash() {
		return '<span class="imagint-cmp-none" aria-label="' . esc_attr__( 'Not available', 'elementor-addon' ) . '">&ndash;</span>';
	}

	/** The cell of one row for one product: array( html, text used to compare ). */
	private static function cell( $key, $product, array $opts ) {
		switch ( $key ) {
			case 'price':
				$html = $product->get_price_html();
				return array( '' === $html ? self::dash() : wp_kses_post( $html ), self::plain( $html ) );

			case 'rating':
				$count = (int) $product->get_review_count();
				if ( ! $count || ! function_exists( 'wc_get_rating_html' ) ) {
					return array( self::dash(), '' );
				}
				$avg  = (float) $product->get_average_rating();
				$html = wc_get_rating_html( $avg, $count ) . '<span class="imagint-cmp-rating-count">(' . esc_html( $count ) . ')</span>';
				return array( wp_kses_post( $html ), (string) $avg );

			case 'stock':
				$info  = $product->get_availability();
				$text  = isset( $info['availability'] ) ? trim( wp_strip_all_tags( (string) $info['availability'] ) ) : '';
				$in    = $product->is_in_stock();
				if ( '' === $text ) {
					$text = $in ? __( 'In stock', 'elementor-addon' ) : __( 'Out of stock', 'elementor-addon' );
				}
				$html = '<span class="imagint-cmp-stock imagint-cmp-stock--' . ( $in ? 'in' : 'out' ) . '">' . esc_html( $text ) . '</span>';
				return array( $html, $text );

			case 'sku':
				$sku = (string) $product->get_sku();
				return array( '' === $sku ? self::dash() : esc_html( $sku ), $sku );

			case 'desc':
				$text = (string) $product->get_short_description();
				if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
					$text = (string) $product->get_description();
				}
				$text = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ) ), (int) $opts['words'], '&hellip;' );
				return array( '' === $text ? self::dash() : esc_html( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ), $text );

			case 'weight':
				if ( ! $product->has_weight() || ! function_exists( 'wc_format_weight' ) ) {
					return array( self::dash(), '' );
				}
				$text = wc_format_weight( $product->get_weight() );
				return array( esc_html( $text ), $text );

			case 'dims':
				if ( ! $product->has_dimensions() || ! function_exists( 'wc_format_dimensions' ) ) {
					return array( self::dash(), '' );
				}
				$text = wc_format_dimensions( $product->get_dimensions( false ) );
				return array( esc_html( $text ), $text );

			case 'cart':
				if ( ! function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
					return array( '', '' );
				}
				$html = self::with_product(
					$product,
					function () {
						ob_start();
						woocommerce_template_loop_add_to_cart();
						return (string) ob_get_clean();
					}
				);
				return array( wp_kses_post( $html ), '' );
		}
		return array( '', '' );
	}

	/**
	 * The attributes (Colour, Size, Material ...) of all products, as rows.
	 * Only attributes shown on the product page ("Visible on the product page").
	 *
	 * @param WC_Product[] $products Products.
	 * @return array[] Each: label, cells (array of array( html, text )).
	 */
	private static function attribute_rows( array $products ) {
		$names = array();
		foreach ( $products as $product ) {
			foreach ( $product->get_attributes() as $attribute ) {
				if ( $attribute instanceof WC_Product_Attribute && $attribute->get_visible() ) {
					$names[ $attribute->get_name() ] = true;
				}
			}
		}

		$rows = array();
		foreach ( array_keys( $names ) as $name ) {
			$cells = array();
			foreach ( $products as $product ) {
				$attributes = $product->get_attributes();
				$values     = array();
				if ( isset( $attributes[ sanitize_title( $name ) ] ) ) {
					$attribute = $attributes[ sanitize_title( $name ) ];
				} elseif ( isset( $attributes[ $name ] ) ) {
					$attribute = $attributes[ $name ];
				} else {
					$attribute = null;
				}
				if ( $attribute instanceof WC_Product_Attribute && $attribute->get_visible() ) {
					if ( $attribute->is_taxonomy() ) {
						$terms = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
						if ( is_array( $terms ) ) {
							$values = $terms;
						}
					} else {
						$values = array_map( 'strval', (array) $attribute->get_options() );
					}
				}
				$text    = implode( ', ', array_map( 'wp_strip_all_tags', $values ) );
				$cells[] = array( '' === $text ? self::dash() : esc_html( $text ), $text );
			}
			$rows[] = array(
				'label' => function_exists( 'wc_attribute_label' ) ? wc_attribute_label( $name ) : $name,
				'cells' => $cells,
			);
		}
		return $rows;
	}

	/** One finished table row. */
	private static function row_html( $class, $label, array $cells, $state ) {
		// $state: "same" (every product has the same value), "diff", or "" (rows that are not a comparison, like Buy).
		$html = '<tr class="imagint-cmp-row ' . esc_attr( $class ) . ( 'same' === $state ? ' is-same' : ( 'diff' === $state ? ' has-diff' : '' ) ) . '">';
		$html .= '<th scope="row" class="imagint-cmp-label">' . esc_html( $label ) . '</th>';
		foreach ( $cells as $cell ) {
			$html .= '<td class="imagint-cmp-cell">' . $cell[0] . '</td>'; // Escaped when the cell was made.
		}
		return $html . '</tr>';
	}

	/**
	 * The comparison table.
	 *
	 * @param WC_Product[] $products Products, in the order they are shown.
	 * @param array        $opts     rows (row keys), remove (bool, Remove button), words (description length).
	 * @return string HTML.
	 */
	public static function render_table( array $products, array $opts ) {
		$opts = wp_parse_args(
			$opts,
			array(
				'rows'   => array( 'image', 'price', 'rating', 'stock', 'attrs', 'cart' ),
				'remove' => true,
				'words'  => 20,
			)
		);
		$rows   = (array) $opts['rows'];
		$labels = self::labels();
		$count  = count( $products );

		// A named, focusable region, so the keyboard can scroll a table that is wider than the screen.
		$name  = esc_attr__( 'Product comparison', 'elementor-addon' );
		$html  = '<div class="imagint-cmp-scroll" role="region" aria-label="' . $name . '" tabindex="0"><table class="imagint-cmp-table" style="--imagint-cmp-n:' . (int) $count . '">';
		$html .= '<caption class="imagint-cmp-sr">' . esc_html__( 'Product comparison', 'elementor-addon' ) . '</caption>';
		$html .= '<thead><tr><th scope="col" class="imagint-cmp-corner"><span class="imagint-cmp-sr">' . esc_html( $labels['product'] ) . '</span></th>';

		foreach ( $products as $product ) {
			$id   = $product->get_id();
			$name = wp_strip_all_tags( $product->get_name() );
			$link = get_permalink( $id );

			$html .= '<th scope="col" class="imagint-cmp-col" data-id="' . esc_attr( $id ) . '"><div class="imagint-cmp-prod">';
			if ( ! empty( $opts['remove'] ) ) {
				$html .= '<button type="button" class="imagint-cmp-remove" data-cmp-remove="' . esc_attr( $id ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: product name */ __( 'Remove %s from the comparison', 'elementor-addon' ), $name ) ) . '">'
					. '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
			}
			if ( in_array( 'image', $rows, true ) ) {
				$html .= '<a class="imagint-cmp-prod__img" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . $product->get_image( 'woocommerce_thumbnail' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes the image markup.
			}
			$html .= '<a class="imagint-cmp-prod__name" href="' . esc_url( $link ) . '">' . esc_html( $name ) . '</a>';
			$html .= '</div></th>';
		}
		$html .= '</tr></thead><tbody>';

		foreach ( $rows as $key ) {
			if ( 'image' === $key ) {
				continue;
			}

			if ( 'attrs' === $key ) {
				foreach ( self::attribute_rows( $products ) as $attr_row ) {
					$texts = array();
					foreach ( $attr_row['cells'] as $cell ) {
						$texts[] = $cell[1];
					}
					$html .= self::row_html( 'imagint-cmp-row--attr', $attr_row['label'], $attr_row['cells'], ( $count < 2 || 1 === count( array_unique( $texts ) ) ) ? 'same' : 'diff' );
				}
				continue;
			}

			$cells = array();
			$texts = array();
			foreach ( $products as $product ) {
				$cell    = self::cell( $key, $product, $opts );
				$cells[] = $cell;
				$texts[] = $cell[1];
			}

			// The Buy row is never part of "only show differences".
			if ( 'cart' === $key ) {
				$state = '';
			} else {
				$state = ( $count < 2 || 1 === count( array_unique( $texts ) ) ) ? 'same' : 'diff';
			}
			$html .= self::row_html( 'imagint-cmp-row--' . $key, isset( $labels[ $key ] ) ? $labels[ $key ] : $key, $cells, $state );
		}

		return $html . '</tbody></table></div>';
	}
}
