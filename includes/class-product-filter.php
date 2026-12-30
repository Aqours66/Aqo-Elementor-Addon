<?php
/**
 * Product Filter
 *
 * Everything the Product Filters widget needs on the server:
 *
 *  - normalize()      turns what the browser sent (JSON) into a small, safe array,
 *  - apply_to_args()  adds attribute, stock and sale conditions to a WP_Query,
 *  - price_clauses()  adds the price range (WooCommerce's product lookup table),
 *  - price_bounds()   the lowest and highest price in the shop (for the slider),
 *  - normalize_facets() / count_terms()  the live "Red (12)" numbers next to each option,
 *  - swatch_color()   the colour of an attribute term (term field, or a colour name),
 *  - the "Swatch colour" field on the Add / Edit screen of every product attribute term.
 *
 * Like the other loop filters, the browser only sends WHICH values were chosen.
 * The widget that is filtered always comes from the saved Elementor data, so a
 * visitor can narrow a list but never change what the loop queries.
 *
 * Filters:
 *   imagint_swatch_color_map ( array ) colour name (slug) => hex colour.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Product_Filter {

	/** Term meta that holds the swatch colour of an attribute term. */
	const SWATCH_META = 'imagint_swatch_color';

	/** Attributes one request may filter by. */
	const MAX_ATTRS = 6;

	/** Terms one attribute may combine. */
	const MAX_TERMS = 20;

	/** Most terms in total a cached response may combine (keeps visitors from filling the cache). */
	const CACHE_MAX_TERMS = 6;

	/** Largest price accepted from the browser. */
	const MAX_PRICE = 999999999;

	/** Most matching products the option counts are worked out for (a longer list keeps the counts it already shows). */
	const FACET_MAX_IDS = 10000;

	public static function init() {
		// Attribute taxonomies are registered by WooCommerce on `init`, so wait for the admin screens.
		add_action( 'admin_init', array( __CLASS__, 'register_term_fields' ) );
	}

	/** True when WooCommerce is there (the lookup table, attribute taxonomies and product helpers). */
	public static function is_available() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_attribute_taxonomy_names' );
	}

	/* ------------------------------------------------------------
	 * Request -> safe array
	 * ---------------------------------------------------------- */

	/**
	 * Clean up a product filter sent by the browser.
	 *
	 * @param string|array $raw JSON string (from the request) or an array.
	 * @return array Empty when nothing is chosen. Otherwise:
	 *               array( 'min' => float|null, 'max' => float|null, 'stock' => bool, 'sale' => bool,
	 *                      'attrs' => array( 'pa_color' => array( 'red', 'blue' ) ) )
	 *               Keys are always in the same order so the result can be used in a cache key.
	 */
	public static function normalize( $raw ) {
		if ( ! self::is_available() ) {
			return array();
		}

		if ( is_string( $raw ) ) {
			if ( '' === $raw || strlen( $raw ) > 4000 ) {
				return array();
			}
			$raw = json_decode( $raw, true );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$min = self::clean_price( isset( $raw['min'] ) ? $raw['min'] : null );
		$max = self::clean_price( isset( $raw['max'] ) ? $raw['max'] : null );
		if ( null !== $min && null !== $max && $min > $max ) {
			$swap = $min;
			$min  = $max;
			$max  = $swap;
		}

		$out = array(
			'min'   => $min,
			'max'   => $max,
			'stock' => ! empty( $raw['stock'] ),
			'sale'  => ! empty( $raw['sale'] ),
			'attrs' => array(),
		);

		if ( ! empty( $raw['attrs'] ) && is_array( $raw['attrs'] ) ) {
			$allowed = wc_get_attribute_taxonomy_names();
			foreach ( $raw['attrs'] as $taxonomy => $slugs ) {
				if ( count( $out['attrs'] ) >= self::MAX_ATTRS ) {
					break;
				}
				$taxonomy = sanitize_key( (string) $taxonomy );
				if ( ! in_array( $taxonomy, $allowed, true ) || ! taxonomy_exists( $taxonomy ) ) {
					continue;
				}
				$slugs = array_slice( array_values( array_unique( array_filter( array_map( 'sanitize_title', array_map( 'strval', (array) $slugs ) ) ) ) ), 0, self::MAX_TERMS );
				if ( ! $slugs ) {
					continue;
				}
				// Keep only terms that exist, so made-up values never reach the query or the cache.
				$found = get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'slug'       => $slugs,
						'hide_empty' => false,
						'fields'     => 'slugs',
					)
				);
				if ( is_wp_error( $found ) || ! $found ) {
					continue;
				}
				$found = array_map( 'strval', $found );
				sort( $found );
				$out['attrs'][ $taxonomy ] = $found;
			}
			ksort( $out['attrs'] );
		}

		if ( null === $out['min'] && null === $out['max'] && ! $out['stock'] && ! $out['sale'] && ! $out['attrs'] ) {
			return array();
		}
		return $out;
	}

	/**
	 * Clean up the list of attributes the browser wants option counts for.
	 *
	 * @param string|array $raw JSON string (from the request) or an array of taxonomy names.
	 * @return string[] Attribute taxonomies that exist, no duplicates, in a stable order (usable in a cache key).
	 */
	public static function normalize_facets( $raw ) {
		if ( ! self::is_available() ) {
			return array();
		}
		if ( is_string( $raw ) ) {
			if ( '' === $raw || strlen( $raw ) > 1000 ) {
				return array();
			}
			$raw = json_decode( $raw, true );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$allowed = wc_get_attribute_taxonomy_names();
		$out     = array();
		foreach ( $raw as $taxonomy ) {
			if ( ! is_string( $taxonomy ) ) {
				continue;
			}
			$taxonomy = sanitize_key( $taxonomy );
			if ( in_array( $taxonomy, $allowed, true ) && taxonomy_exists( $taxonomy ) ) {
				$out[ $taxonomy ] = true;
			}
			if ( count( $out ) >= self::MAX_ATTRS ) {
				break;
			}
		}
		$out = array_keys( $out );
		sort( $out );
		return $out;
	}

	/**
	 * How many of the given products carry each term of an attribute.
	 *
	 * @param int[]  $ids      Product IDs.
	 * @param string $taxonomy Attribute taxonomy (pa_color).
	 * @return array term slug => number of products. Terms without a product are not listed.
	 */
	public static function count_terms( array $ids, $taxonomy ) {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		if ( ! $ids || ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}

		$out = array();
		// A product is in exactly one chunk, so the chunks can simply be added up.
		foreach ( array_chunk( $ids, 1000 ) as $chunk ) {
			$marks = implode( ',', array_fill( 0, count( $chunk ), '%d' ) );
			$sql   = "SELECT t.slug AS slug, COUNT( DISTINCT tr.object_id ) AS n
				FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
				WHERE tt.taxonomy = %s AND tr.object_id IN ( {$marks} )
				GROUP BY t.slug";
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the placeholders are built from a count, every value goes through prepare().
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( array( $taxonomy ), $chunk ) ) );
			foreach ( (array) $rows as $row ) {
				$slug         = (string) $row->slug;
				$out[ $slug ] = ( isset( $out[ $slug ] ) ? $out[ $slug ] : 0 ) + (int) $row->n;
			}
		}
		return $out;
	}

	/** A price from the browser: null when empty or not a sensible number. */
	private static function clean_price( $value ) {
		if ( null === $value || '' === $value || ! is_numeric( $value ) ) {
			return null;
		}
		$value = (float) $value;
		if ( ! is_finite( $value ) || $value < 0 || $value > self::MAX_PRICE ) {
			return null;
		}
		return round( $value, 2 );
	}

	/** Number of attribute terms in a normalized filter. */
	private static function term_count( array $pf ) {
		$n = 0;
		foreach ( $pf['attrs'] as $slugs ) {
			$n += count( $slugs );
		}
		return $n;
	}

	/**
	 * Whether a response for this filter may be stored in the loop cache.
	 * A price range can take any value, so it would fill the cache with endless combinations.
	 */
	public static function is_cacheable( array $pf ) {
		return null === $pf['min'] && null === $pf['max'] && self::term_count( $pf ) <= self::CACHE_MAX_TERMS;
	}

	/* ------------------------------------------------------------
	 * Filter -> WP_Query
	 * ---------------------------------------------------------- */

	/**
	 * Add the filter to WP_Query arguments. Only touches queries that list products.
	 *
	 * @param array $args WP_Query arguments of the loop widget.
	 * @param array $pf   Result of normalize().
	 * @return array
	 */
	public static function apply_to_args( array $args, array $pf ) {
		$types = isset( $args['post_type'] ) ? (array) $args['post_type'] : array();
		if ( ! $pf || ! in_array( 'product', $types, true ) ) {
			return $args;
		}

		$clauses = array();

		foreach ( $pf['attrs'] as $taxonomy => $slugs ) {
			// Several values of ONE attribute: any of them. Different attributes: all of them.
			$clauses[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $slugs,
				'operator' => 'IN',
			);
		}

		if ( $pf['stock'] ) {
			// WooCommerce marks a product that is out of stock with this term.
			$clauses[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'outofstock' ),
				'operator' => 'NOT IN',
			);
		}

		if ( $clauses ) {
			$group             = array_merge( array( 'relation' => 'AND' ), $clauses );
			$existing          = isset( $args['tax_query'] ) ? $args['tax_query'] : array();
			$args['tax_query'] = $existing // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				? array( 'relation' => 'AND', $existing, $group )
				: $group;
		}

		if ( $pf['sale'] && function_exists( 'wc_get_product_ids_on_sale' ) ) {
			$ids = array_map( 'intval', (array) wc_get_product_ids_on_sale() );
			if ( ! empty( $args['post__in'] ) ) {
				$ids = array_values( array_intersect( $ids, array_map( 'intval', (array) $args['post__in'] ) ) );
			}
			$args['post__in'] = $ids ? $ids : array( 0 );
		}

		if ( null !== $pf['min'] || null !== $pf['max'] ) {
			// Read by price_clauses(), which loop_run_query() hooks around this one query.
			$args['imagint_pf_price'] = array( $pf['min'], $pf['max'] );
		}

		return $args;
	}

	/**
	 * `posts_clauses` callback: keep products whose price range overlaps the chosen range.
	 * Same lookup table and same test WooCommerce's own price filter uses, so variable products work.
	 *
	 * @param array    $clauses SQL parts.
	 * @param WP_Query $query   The query being run.
	 * @return array
	 */
	public static function price_clauses( $clauses, $query ) {
		global $wpdb;

		$range = ( $query instanceof WP_Query ) ? $query->get( 'imagint_pf_price' ) : null;
		if ( ! is_array( $range ) || ! isset( $wpdb->wc_product_meta_lookup ) ) {
			return $clauses;
		}

		$min = ( isset( $range[0] ) && null !== $range[0] ) ? (float) $range[0] : 0.0;
		$max = ( isset( $range[1] ) && null !== $range[1] ) ? (float) $range[1] : (float) self::MAX_PRICE;

		// The slider shows the prices visitors see. When the shop shows prices with tax on top of stored prices, take it off again.
		if ( self::shows_tax_on_top() ) {
			$rates = WC_Tax::get_rates( apply_filters( 'woocommerce_price_filter_widget_tax_class', '' ) );
			if ( $rates ) {
				$min -= WC_Tax::get_tax_total( WC_Tax::calc_inclusive_tax( $min, $rates ) );
				$max -= WC_Tax::get_tax_total( WC_Tax::calc_inclusive_tax( $max, $rates ) );
			}
		}

		$clauses['join']  .= " INNER JOIN {$wpdb->wc_product_meta_lookup} imagint_pf_lookup ON {$wpdb->posts}.ID = imagint_pf_lookup.product_id ";
		$clauses['where'] .= $wpdb->prepare( ' AND NOT ( %f < imagint_pf_lookup.min_price OR %f > imagint_pf_lookup.max_price ) ', $max, $min ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder
		return $clauses;
	}

	/** True when the shop displays prices including tax although the stored prices do not include it. */
	private static function shows_tax_on_top() {
		return function_exists( 'wc_tax_enabled' ) && wc_tax_enabled()
			&& 'incl' === get_option( 'woocommerce_tax_display_shop' )
			&& ! wc_prices_include_tax();
	}

	/**
	 * Lowest and highest price of the published products, as the visitor sees them.
	 * Kept for an hour, and dropped whenever the loop cache is (a product or a term changed).
	 *
	 * @return array|null array( min, max ) as whole numbers, or null when there is nothing to show.
	 */
	public static function price_bounds() {
		global $wpdb;

		if ( ! self::is_available() || ! isset( $wpdb->wc_product_meta_lookup ) ) {
			return null;
		}

		$key    = 'imagint_pf_bounds_' . md5( (string) get_option( Imagint_Loop_Ajax::CACHE_VERSION_OPTION, '0' ) . get_option( 'woocommerce_tax_display_shop', '' ) );
		$cached = get_transient( $key );
		if ( is_array( $cached ) && 2 === count( $cached ) ) {
			// array( 0, 0 ) is the remembered answer "nothing to show".
			return ( $cached[1] > $cached[0] ) ? $cached : null;
		}

		// No visitor input in this query.
		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"SELECT MIN( l.min_price ) AS lo, MAX( l.max_price ) AS hi
			FROM {$wpdb->wc_product_meta_lookup} l
			INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id
			WHERE p.post_type = 'product' AND p.post_status = 'publish' AND l.min_price IS NOT NULL" // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);

		$bounds = null;
		if ( $row && null !== $row->lo && null !== $row->hi ) {
			$lo = (float) $row->lo;
			$hi = (float) $row->hi;
			if ( self::shows_tax_on_top() ) {
				$rates = WC_Tax::get_rates( apply_filters( 'woocommerce_price_filter_widget_tax_class', '' ) );
				if ( $rates ) {
					$lo += WC_Tax::get_tax_total( WC_Tax::calc_exclusive_tax( $lo, $rates ) );
					$hi += WC_Tax::get_tax_total( WC_Tax::calc_exclusive_tax( $hi, $rates ) );
				}
			}
			$lo = (int) floor( $lo );
			$hi = (int) ceil( $hi );
			if ( $hi > $lo ) {
				$bounds = array( $lo, $hi );
			}
		}

		set_transient( $key, $bounds ? $bounds : array( 0, 0 ), HOUR_IN_SECONDS );
		return $bounds;
	}

	/* ------------------------------------------------------------
	 * Attribute swatches
	 * ---------------------------------------------------------- */

	/** Colour names a term may be called without a swatch colour having been set. */
	private static function color_map() {
		$map = array(
			'black'  => '#111111',
			'white'  => '#ffffff',
			'grey'   => '#9ca3af',
			'gray'   => '#9ca3af',
			'silver' => '#c0c0c0',
			'red'    => '#dc2626',
			'maroon' => '#7f1d1d',
			'orange' => '#f97316',
			'yellow' => '#facc15',
			'gold'   => '#d4a017',
			'beige'  => '#e7d8b8',
			'cream'  => '#fff4d6',
			'brown'  => '#7c4a21',
			'tan'    => '#c8a37a',
			'khaki'  => '#b7a96b',
			'olive'  => '#6b7a2c',
			'green'  => '#16a34a',
			'teal'   => '#0d9488',
			'blue'   => '#2563eb',
			'navy'   => '#1e3a8a',
			'purple' => '#7c3aed',
			'pink'   => '#ec4899',
		);
		return (array) apply_filters( 'imagint_swatch_color_map', $map );
	}

	/**
	 * Hex colour of an attribute term, or '' when it has none (the widget then shows a text button).
	 *
	 * @param WP_Term $term Attribute term.
	 * @return string
	 */
	public static function swatch_color( $term ) {
		if ( ! $term || empty( $term->term_id ) ) {
			return '';
		}
		$color = sanitize_hex_color( (string) get_term_meta( $term->term_id, self::SWATCH_META, true ) );
		if ( $color ) {
			return $color;
		}
		$map  = self::color_map();
		$slug = isset( $term->slug ) ? (string) $term->slug : '';
		if ( isset( $map[ $slug ] ) ) {
			$mapped = sanitize_hex_color( (string) $map[ $slug ] );
			return $mapped ? $mapped : '';
		}
		return '';
	}

	/** Add the "Swatch colour" field to every product attribute term screen. */
	public static function register_term_fields() {
		if ( ! self::is_available() ) {
			return;
		}
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( __CLASS__, 'term_field_add' ) );
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'term_field_edit' ), 10, 1 );
			add_action( 'created_' . $taxonomy, array( __CLASS__, 'term_field_save' ), 10, 1 );
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'term_field_save' ), 10, 1 );
		}
	}

	public static function term_field_add() {
		?>
		<div class="form-field">
			<label for="imagint-swatch-color"><?php esc_html_e( 'Swatch colour', 'elementor-addon' ); ?></label>
			<input type="text" name="imagint_swatch_color" id="imagint-swatch-color" value="" placeholder="#c0392b" maxlength="7" style="width:120px">
			<p><?php esc_html_e( 'Used by the Product Filters widget. Type a hex colour such as #c0392b. Leave empty to use the name (red, blue ...) or show a text button.', 'elementor-addon' ); ?></p>
		</div>
		<?php
	}

	public static function term_field_edit( $term ) {
		$value = ( $term && ! empty( $term->term_id ) ) ? (string) get_term_meta( $term->term_id, self::SWATCH_META, true ) : '';
		?>
		<tr class="form-field">
			<th scope="row"><label for="imagint-swatch-color"><?php esc_html_e( 'Swatch colour', 'elementor-addon' ); ?></label></th>
			<td>
				<input type="text" name="imagint_swatch_color" id="imagint-swatch-color" value="<?php echo esc_attr( $value ); ?>" placeholder="#c0392b" maxlength="7" style="width:120px">
				<p class="description"><?php esc_html_e( 'Used by the Product Filters widget. Type a hex colour such as #c0392b. Leave empty to use the name (red, blue ...) or show a text button.', 'elementor-addon' ); ?></p>
			</td>
		</tr>
		<?php
	}

	public static function term_field_save( $term_id ) {
		// WordPress has already checked the nonce of the term screen before these hooks run.
		if ( ! isset( $_POST['imagint_swatch_color'] ) || ! current_user_can( 'edit_term', $term_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		$typed = trim( sanitize_text_field( wp_unslash( $_POST['imagint_swatch_color'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		// "c0392b" works as well as "#c0392b".
		if ( '' !== $typed && '#' !== $typed[0] ) {
			$typed = '#' . $typed;
		}
		$color = sanitize_hex_color( $typed );
		if ( $color ) {
			update_term_meta( $term_id, self::SWATCH_META, $color );
		} else {
			delete_term_meta( $term_id, self::SWATCH_META );
		}
	}
}
