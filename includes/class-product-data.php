<?php
/**
 * Product data helper
 *
 * One place that turns a WooCommerce product into small pieces of HTML:
 * price, rating, sale badge, stock message, SKU and categories / tags.
 *
 * It is used by the Product Price, Rating, Sale Badge, Stock and Meta widgets
 * AND by the built-in card of the Loop Grid / Loop Carousel, so a price looks
 * the same everywhere and a fix is made once. Nothing in here needs Elementor,
 * so it can be loaded at any time (for example during an AJAX "load more").
 *
 * Every method returns an already escaped string ('' when there is nothing to
 * show), so callers can echo the result directly.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Product_Data {

	/** Is WooCommerce loaded? */
	public static function has_woocommerce() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
	}

	/**
	 * The product of a post, or null when the post is not a product.
	 *
	 * @param int $post_id Post ID.
	 * @return WC_Product|null
	 */
	public static function product_for_post( $post_id ) {
		if ( ! self::has_woocommerce() || ! $post_id || 'product' !== get_post_type( $post_id ) ) {
			return null;
		}
		$product = wc_get_product( $post_id );
		return $product instanceof WC_Product ? $product : null;
	}

	/** True while the page is open in the Elementor editor or its preview frame. */
	public static function editing() {
		if ( ! class_exists( '\\Elementor\\Plugin' ) || ! isset( \Elementor\Plugin::$instance->editor ) ) {
			return false;
		}
		$plugin = \Elementor\Plugin::$instance;
		return $plugin->editor->is_edit_mode() || ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() );
	}

	/**
	 * A hint for editors when a widget has no product to show. Visitors never see it.
	 *
	 * @param string $message Text.
	 * @return string
	 */
	public static function editor_notice( $message ) {
		if ( ! current_user_can( 'edit_posts' ) || ! self::editing() ) {
			return '';
		}
		return '<div class="imagint-pd-notice">' . esc_html( $message ) . '</div>';
	}

	/**
	 * Run $callback with the global $post and $product pointing at $product.
	 * Plugins that filter prices read these globals. Everything is restored.
	 *
	 * @param WC_Product $product  Product.
	 * @param callable   $callback Called with no arguments.
	 * @return mixed
	 */
	public static function with_globals( $product, $callback ) {
		global $post;

		$old_post = $post;
		$old_prod = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;

		$target = get_post( $product->get_id() );
		if ( $target ) {
			$post = $target; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $post );
		}
		$GLOBALS['product'] = $product;

		try {
			$result = call_user_func( $callback );
		} finally {
			$post               = $old_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$GLOBALS['product'] = $old_prod;
			if ( $old_post instanceof WP_Post ) {
				setup_postdata( $old_post );
			}
		}

		return $result;
	}

	/* ------------------------------------------------------------
	 * Price
	 * ---------------------------------------------------------- */

	/**
	 * The price as WooCommerce prints it: a single price, a range for variable
	 * products, or a struck-through regular price next to the sale price.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function price_html( $product ) {
		$html = self::with_globals(
			$product,
			function () use ( $product ) {
				return (string) $product->get_price_html();
			}
		);
		if ( '' === trim( $html ) ) {
			return '';
		}
		return '<span class="imagint-pd-price">' . wp_kses_post( $html ) . '</span>';
	}

	/* ------------------------------------------------------------
	 * Sale badge
	 * ---------------------------------------------------------- */

	/**
	 * Biggest discount in percent (0 when there is no sale).
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public static function sale_percentage( $product ) {
		if ( $product->is_type( 'grouped' ) ) {
			return 0;
		}

		if ( $product->is_type( 'variable' ) ) {
			$best = 0;
			// A shop can have hundreds of variations: the first ones are enough for a badge.
			foreach ( array_slice( $product->get_children(), 0, 40 ) as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( $child && $child->is_on_sale() ) {
					$best = max( $best, self::percent_off( $child ) );
				}
			}
			return $best;
		}

		return self::percent_off( $product );
	}

	private static function percent_off( $product ) {
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
		if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
			return 0;
		}
		return (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
	}

	/**
	 * The sale badge, or '' when the product is not on sale.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $args    type (text|percent), text, percent_format ({percent} is replaced), preview (show it even when not on sale).
	 * @return string
	 */
	public static function badge_html( $product, array $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'type'           => 'text',
				'text'           => '',
				'percent_format' => '-{percent}%',
				'preview'        => false,
			)
		);

		$on_sale = $product->is_on_sale();
		if ( ! $on_sale && ! $args['preview'] ) {
			return '';
		}

		$label = trim( (string) $args['text'] );
		if ( 'percent' === $args['type'] ) {
			$percent = self::sale_percentage( $product );
			if ( $percent > 0 ) {
				$format = '' !== trim( (string) $args['percent_format'] ) ? (string) $args['percent_format'] : '-{percent}%';
				$label  = str_replace( '{percent}', (string) $percent, $format );
			}
		}
		if ( '' === $label ) {
			$label = __( 'Sale!', 'elementor-addon' );
		}

		$class = 'imagint-pd-badge' . ( $on_sale ? '' : ' imagint-pd-badge--preview' );
		return '<span class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</span>';
	}

	/* ------------------------------------------------------------
	 * Sale end date
	 * ---------------------------------------------------------- */

	/**
	 * When the sale of a product ends, as a unix timestamp (the exact moment
	 * WooCommerce stores for "Sale price dates > To").
	 *
	 * Returns 0 when there is nothing to count down to: the product is not on
	 * sale right now, its sale has no end date, or that date has already passed.
	 *
	 * A variable product has no sale dates of its own, the variations do. The
	 * soonest end date among the variations that are on sale is used, so the
	 * countdown never promises a longer sale than any variation really has.
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public static function sale_end_timestamp( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return 0;
		}

		$now = time();

		if ( $product->is_type( 'variable' ) ) {
			$soonest = 0;
			// Same limit as sale_percentage(): the first variations are enough.
			foreach ( array_slice( $product->get_children(), 0, 40 ) as $child_id ) {
				$child = wc_get_product( $child_id );
				$end   = $child ? self::own_sale_end( $child, $now ) : 0;
				if ( $end > 0 && ( 0 === $soonest || $end < $soonest ) ) {
					$soonest = $end;
				}
			}
			return $soonest;
		}

		return self::own_sale_end( $product, $now );
	}

	/**
	 * Sale end of ONE product or variation (0 when none, or already over).
	 *
	 * @param WC_Product $product Product or variation.
	 * @param int        $now     Current unix time.
	 * @return int
	 */
	private static function own_sale_end( $product, $now ) {
		if ( ! $product->is_on_sale() ) {
			return 0;
		}
		$date = $product->get_date_on_sale_to();
		if ( ! $date ) {
			return 0;
		}
		$end = (int) $date->getTimestamp();
		return $end > $now ? $end : 0;
	}

	/* ------------------------------------------------------------
	 * Rating
	 * ---------------------------------------------------------- */

	/**
	 * Where a "3 reviews" link goes: the Reviews tab of the product page.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function reviews_url( $product ) {
		if ( is_singular( 'product' ) && (int) get_queried_object_id() === (int) $product->get_id() ) {
			return '#reviews';
		}
		return get_permalink( $product->get_id() ) . '#reviews';
	}

	/**
	 * Stars (and the review count).
	 *
	 * @param WC_Product $product Product.
	 * @param array      $args    show_count, count_format ({count}), link, show_empty.
	 * @return string
	 */
	public static function rating_html( $product, array $args = array() ) {
		if ( function_exists( 'wc_review_ratings_enabled' ) && ! wc_review_ratings_enabled() ) {
			return '';
		}

		$args = wp_parse_args(
			$args,
			array(
				'show_count'   => true,
				'count_format' => '({count})',
				'link'         => true,
				'show_empty'   => true,
			)
		);

		$average = (float) $product->get_average_rating();
		$count   = (int) $product->get_review_count();

		if ( $count < 1 && ! $args['show_empty'] ) {
			return '';
		}

		if ( $count > 0 ) {
			/* translators: %s: average rating, e.g. 4.5 */
			$label = sprintf( __( 'Rated %s out of 5', 'elementor-addon' ), number_format_i18n( $average, 2 ) );
		} else {
			$label = __( 'Not rated yet', 'elementor-addon' );
		}

		$out  = '<span class="imagint-pd-rating">';
		$out .= '<span class="imagint-pd-stars" role="img" aria-label="' . esc_attr( $label ) . '" style="--pd-rating:' . esc_attr( number_format( min( 5, max( 0, $average ) ), 2, '.', '' ) ) . '"></span>';

		if ( $args['show_count'] && $count > 0 ) {
			$format = '' !== trim( (string) $args['count_format'] ) ? (string) $args['count_format'] : '({count})';
			$text   = esc_html( str_replace( '{count}', number_format_i18n( $count ), $format ) );
			// A bare number such as "(12)" needs a hint for screen readers; "12 reviews" already says it.
			$hint = preg_match( '/\p{L}/u', $text ) ? '' : '<span class="elementor-screen-only"> ' . esc_html( _n( 'customer review', 'customer reviews', $count, 'elementor-addon' ) ) . '</span>';

			if ( $args['link'] ) {
				$out .= '<a class="imagint-pd-rating__count" href="' . esc_url( self::reviews_url( $product ) ) . '">' . $text . $hint . '</a>';
			} else {
				$out .= '<span class="imagint-pd-rating__count">' . $text . $hint . '</span>';
			}
		}

		return $out . '</span>';
	}

	/* ------------------------------------------------------------
	 * Stock
	 * ---------------------------------------------------------- */

	/**
	 * The stock message.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $args    in_text, out_text, backorder_text, low_text ({qty}), low_threshold (0 = off), hide_in_stock, dot.
	 * @return string
	 */
	public static function stock_html( $product, array $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'in_text'        => __( 'In stock', 'elementor-addon' ),
				'out_text'       => __( 'Out of stock', 'elementor-addon' ),
				'backorder_text' => __( 'On backorder', 'elementor-addon' ),
				'low_text'       => __( 'Only {qty} left', 'elementor-addon' ),
				'low_threshold'  => 0,
				'hide_in_stock'  => false,
				'dot'            => true,
			)
		);

		$status = $product->get_stock_status();

		if ( 'outofstock' === $status ) {
			$state = 'outofstock';
			$text  = $args['out_text'];
		} elseif ( 'onbackorder' === $status ) {
			$state = 'onbackorder';
			$text  = $args['backorder_text'];
		} else {
			$state = 'instock';
			$text  = $args['in_text'];

			$threshold = (int) $args['low_threshold'];
			if ( $threshold > 0 && $product->managing_stock() ) {
				$qty = $product->get_stock_quantity();
				if ( null !== $qty && (int) $qty > 0 && (int) $qty <= $threshold ) {
					$state = 'lowstock';
					$text  = str_replace( '{qty}', (string) (int) $qty, (string) $args['low_text'] );
				}
			}

			if ( 'instock' === $state && $args['hide_in_stock'] ) {
				return '';
			}
		}

		if ( '' === trim( (string) $text ) ) {
			return '';
		}

		$out = '<span class="imagint-pd-stock imagint-pd-stock--' . esc_attr( $state ) . '">';
		if ( $args['dot'] ) {
			$out .= '<span class="imagint-pd-stock__dot" aria-hidden="true"></span>';
		}
		return $out . esc_html( $text ) . '</span>';
	}

	/* ------------------------------------------------------------
	 * SKU, categories, tags
	 * ---------------------------------------------------------- */

	/**
	 * One "Label: value" row. $value_html must already be escaped.
	 *
	 * @param string $key        sku | cat | tag (used in a CSS class).
	 * @param string $label      Label text ('' for none).
	 * @param string $value_html Escaped value.
	 * @return string
	 */
	public static function meta_row( $key, $label, $value_html ) {
		$out = '<span class="imagint-pd-meta__row imagint-pd-meta__row--' . esc_attr( sanitize_html_class( $key ) ) . '">';
		if ( '' !== trim( (string) $label ) ) {
			$out .= '<span class="imagint-pd-meta__label">' . esc_html( $label ) . '</span> ';
		}
		return $out . '<span class="imagint-pd-meta__value">' . $value_html . '</span></span>';
	}

	/**
	 * The SKU row. A product without a SKU shows $fallback, or nothing when that is empty.
	 *
	 * @param WC_Product $product  Product.
	 * @param string     $label    Label.
	 * @param string     $fallback Text for a product without SKU.
	 * @return string
	 */
	public static function sku_html( $product, $label = '', $fallback = '' ) {
		$sku = trim( (string) $product->get_sku() );
		if ( '' === $sku ) {
			$sku = trim( (string) $fallback );
		}
		if ( '' === $sku ) {
			return '';
		}
		return self::meta_row( 'sku', $label, esc_html( $sku ) );
	}

	/**
	 * The terms of the product in a taxonomy as a list of escaped (linked) names.
	 *
	 * @param WC_Product $product  Product.
	 * @param string     $taxonomy product_cat | product_tag.
	 * @param bool       $link     Link every term to its archive.
	 * @return string[]
	 */
	public static function term_items( $product, $taxonomy, $link = true ) {
		$terms = get_the_terms( $product->get_id(), $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}

		$items = array();
		foreach ( $terms as $term ) {
			$name = esc_html( $term->name );
			$url  = $link ? get_term_link( $term ) : '';
			if ( $link && $url && ! is_wp_error( $url ) ) {
				$items[] = '<a href="' . esc_url( $url ) . '" rel="tag">' . $name . '</a>';
			} else {
				$items[] = $name;
			}
		}
		return $items;
	}

	/**
	 * The categories (or tags) row.
	 *
	 * @param WC_Product $product   Product.
	 * @param string     $taxonomy  product_cat | product_tag.
	 * @param string     $label     Label.
	 * @param string     $separator Text between terms.
	 * @param bool       $link      Link terms.
	 * @return string
	 */
	public static function terms_html( $product, $taxonomy, $label = '', $separator = ', ', $link = true ) {
		$items = self::term_items( $product, $taxonomy, $link );
		if ( ! $items ) {
			return '';
		}
		$key = 'product_tag' === $taxonomy ? 'tag' : 'cat';
		return self::meta_row( $key, $label, implode( esc_html( $separator ), $items ) );
	}
}
