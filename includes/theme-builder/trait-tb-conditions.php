<?php
/**
 * Theme Builder: display conditions
 *
 * Where each template is used: the location list, rule scoring ("most specific wins"), context checks, and the admin helpers/search that describe a rule.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_TB_Conditions {

	/* ---------------------------------------------------------------
	 * Conditions: the catalogue of locations
	 * ------------------------------------------------------------- */

	/**
	 * All places a template can be shown, grouped for the select box.
	 *
	 * @return array group label => array( location key => array( label, ids ) )
	 */
	public static function location_groups() {
		$general = array(
			'all'   => array(
				'label' => __( 'Entire site', 'elementor-addon' ),
				'ids'   => false,
			),
			'front' => array(
				'label' => __( 'Front page', 'elementor-addon' ),
				'ids'   => false,
			),
			'blog'  => array(
				'label' => __( 'Posts page (blog)', 'elementor-addon' ),
				'ids'   => false,
			),
		);

		$singular = array(
			'singular'    => array(
				'label' => __( 'All singular (every page, post and custom post)', 'elementor-addon' ),
				'ids'   => false,
			),
		);

		$archives = array(
			'archive' => array(
				'label' => __( 'All archives', 'elementor-addon' ),
				'ids'   => false,
			),
		);

		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'], $post_types[ self::CPT ] );

		foreach ( $post_types as $slug => $obj ) {
			$singular[ 'singular_pt:' . $slug ] = array(
				/* translators: %s: post type plural name, e.g. Pages */
				'label' => sprintf( __( 'All %s', 'elementor-addon' ), $obj->labels->name ),
				'ids'   => false,
			);
		}

		$singular['singular_id'] = array(
			'label' => __( 'Specific pages / posts (by ID)', 'elementor-addon' ),
			'ids'   => true,
		);

		foreach ( $post_types as $slug => $obj ) {
			if ( ! empty( $obj->has_archive ) ) {
				$archives[ 'archive_pt:' . $slug ] = array(
					/* translators: %s: post type plural name */
					'label' => sprintf( __( '%s archive', 'elementor-addon' ), $obj->labels->name ),
					'ids'   => false,
				);
			}
		}

		$archives['author'] = array(
			'label' => __( 'Author archives', 'elementor-addon' ),
			'ids'   => false,
		);
		$archives['date']   = array(
			'label' => __( 'Date archives (year, month, day)', 'elementor-addon' ),
			'ids'   => false,
		);

		$taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
		unset( $taxonomies['post_format'] );

		foreach ( $taxonomies as $slug => $obj ) {
			$singular[ 'in_term:' . $slug ] = array(
				/* translators: %s: taxonomy plural name, e.g. Categories */
				'label' => sprintf( __( 'Posts in specific %s (by ID)', 'elementor-addon' ), $obj->labels->name ),
				'ids'   => true,
			);
			$archives[ 'tax:' . $slug ]     = array(
				/* translators: %s: taxonomy plural name */
				'label' => sprintf( __( 'All %s archives', 'elementor-addon' ), $obj->labels->name ),
				'ids'   => false,
			);
			$archives[ 'term:' . $slug ]    = array(
				/* translators: %s: taxonomy plural name */
				'label' => sprintf( __( 'Specific %s archives (by ID)', 'elementor-addon' ), $obj->labels->name ),
				'ids'   => true,
			);
		}

		$other = array(
			'search' => array(
				'label' => __( 'Search results', 'elementor-addon' ),
				'ids'   => false,
			),
			'404'    => array(
				'label' => __( 'Page not found (404)', 'elementor-addon' ),
				'ids'   => false,
			),
		);

		$groups = array(
			__( 'General', 'elementor-addon' )  => $general,
			__( 'Singular', 'elementor-addon' ) => $singular,
			__( 'Archives', 'elementor-addon' ) => $archives,
			__( 'Other', 'elementor-addon' )    => $other,
		);

		// Shop pages. Only offered when WooCommerce is active; a specific category is "Specific Product categories archives (by ID)" under Archives.
		if ( class_exists( 'WooCommerce' ) ) {
			$groups[ __( 'WooCommerce', 'elementor-addon' ) ] = array(
				'shop_all' => array(
					'label' => __( 'All product pages (shop, categories, tags, attributes)', 'elementor-addon' ),
					'ids'   => false,
				),
				'shop'     => array(
					'label' => __( 'Shop page only', 'elementor-addon' ),
					'ids'   => false,
				),
				// Lets a Header, Footer or Popup be shown or hidden on these pages (for example a simple header on Checkout).
				'wc_cart'     => array(
					'label' => __( 'Cart page', 'elementor-addon' ),
					'ids'   => false,
				),
				'wc_checkout' => array(
					'label' => __( 'Checkout page', 'elementor-addon' ),
					'ids'   => false,
				),
				'wc_account'  => array(
					'label' => __( 'My Account pages', 'elementor-addon' ),
					'ids'   => false,
				),
				'wc_thankyou' => array(
					'label' => __( 'Thank You page (after an order)', 'elementor-addon' ),
					'ids'   => false,
				),
			);
		}

		return $groups;
	}

	/** @return array location key => array( label, ids ) */
	public static function flat_locations() {
		$flat = array();
		foreach ( self::location_groups() as $items ) {
			foreach ( $items as $key => $item ) {
				$flat[ $key ] = $item;
			}
		}
		return $flat;
	}

	/**
	 * Template types that are matched by the page itself, not by "Where to show it":
	 * the one location each of them is fixed to.
	 *
	 * @return array type => location key
	 */
	public static function fixed_locations() {
		return array(
			'search'         => 'search',
			'not-found'      => '404',
			'author-archive' => 'author',
			'date-archive'   => 'date',
			'cart'           => 'wc_cart',
			'checkout'       => 'wc_checkout',
			'my-account'     => 'wc_account',
			'order-received' => 'wc_thankyou',
		);
	}

	/* ---------------------------------------------------------------
	 * Conditions: matching
	 * ------------------------------------------------------------- */

	/**
	 * How specific a location is. When several templates match one page, the
	 * highest score wins (a specific page beats "Entire site").
	 */
	private static function score( $loc ) {
		if ( 'all' === $loc ) {
			return 10;
		}
		if ( 'singular_id' === $loc ) {
			return 100;
		}
		if ( 0 === strpos( $loc, 'term:' ) ) {
			return 90;
		}
		if ( 0 === strpos( $loc, 'in_term:' ) ) {
			return 70;
		}
		if ( 'front' === $loc || 'blog' === $loc ) {
			return 50;
		}
		if ( 'shop' === $loc ) {
			return 48;
		}
		if ( 0 === strpos( $loc, 'archive_pt:' ) ) {
			return 45;
		}
		if ( 0 === strpos( $loc, 'singular_pt:' ) || 0 === strpos( $loc, 'tax:' ) || 'search' === $loc || '404' === $loc || 'author' === $loc || 'date' === $loc || 'shop_all' === $loc || 0 === strpos( $loc, 'wc_' ) ) {
			return 40;
		}
		return 20; // singular, archive.
	}

	/** True when one location rule matches the page being displayed. */
	private static function rule_matches( $loc, array $ids ) {
		switch ( true ) {
			case 'all' === $loc:
				return true;
			case 'front' === $loc:
				return is_front_page();
			case 'blog' === $loc:
				return is_home() && ! is_front_page();
			case 'singular' === $loc:
				return is_singular() && ! is_singular( self::CPT );
			case 'singular_id' === $loc:
				return ! empty( $ids ) && ( is_singular() || is_home() ) && in_array( (int) get_queried_object_id(), $ids, true );
			case 0 === strpos( $loc, 'singular_pt:' ):
				return is_singular( substr( $loc, 12 ) );
			case 0 === strpos( $loc, 'in_term:' ):
				return ! empty( $ids ) && is_singular() && has_term( $ids, substr( $loc, 8 ), get_queried_object_id() );
			case 'archive' === $loc:
				return is_archive();
			case 0 === strpos( $loc, 'archive_pt:' ):
				return is_post_type_archive( substr( $loc, 11 ) );
			case 0 === strpos( $loc, 'tax:' ):
				return self::is_taxonomy_archive( substr( $loc, 4 ), array() );
			case 0 === strpos( $loc, 'term:' ):
				return ! empty( $ids ) && self::is_taxonomy_archive( substr( $loc, 5 ), $ids );
			case 'shop_all' === $loc:
				return self::product_archive_context_ok();
			case 'shop' === $loc:
				return self::product_archive_context_ok() && function_exists( 'is_shop' ) && is_shop();
			case 'search' === $loc:
				return is_search();
			case '404' === $loc:
				return is_404();
			case 'author' === $loc:
				return is_author();
			case 'date' === $loc:
				return is_date();
			case 'wc_cart' === $loc:
				return self::cart_context_ok();
			case 'wc_checkout' === $loc:
				return self::checkout_context_ok();
			case 'wc_account' === $loc:
				return self::account_context_ok();
			case 'wc_thankyou' === $loc:
				return self::order_received_context_ok();
		}
		return false;
	}

	private static function is_taxonomy_archive( $taxonomy, array $ids ) {
		$terms = empty( $ids ) ? '' : $ids;

		if ( 'category' === $taxonomy ) {
			return is_category( $terms );
		}
		if ( 'post_tag' === $taxonomy ) {
			return is_tag( $terms );
		}
		return is_tax( $taxonomy, $terms );
	}

	/**
	 * Score of a template's conditions for this page.
	 *
	 * @return int -1 when it does not apply, otherwise the best matching score.
	 */
	private static function evaluate( $rows ) {
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return -1;
		}

		$best = -1;

		// Exclusions win over everything.
		foreach ( $rows as $row ) {
			if ( isset( $row['mode'], $row['loc'] ) && 'exclude' === $row['mode'] ) {
				$ids = isset( $row['ids'] ) && is_array( $row['ids'] ) ? $row['ids'] : array();
				if ( self::rule_matches( $row['loc'], $ids ) ) {
					return -1;
				}
			}
		}

		foreach ( $rows as $row ) {
			if ( ! isset( $row['loc'] ) || ( isset( $row['mode'] ) && 'include' !== $row['mode'] ) ) {
				continue;
			}
			$ids = isset( $row['ids'] ) && is_array( $row['ids'] ) ? $row['ids'] : array();
			if ( self::rule_matches( $row['loc'], $ids ) ) {
				$best = max( $best, self::score( $row['loc'] ) );
			}
		}

		return $best;
	}

	private static function is_block_theme() {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	/** True while a normal front-end page is being built (not admin, feed, REST, ...). */
	private static function context_ok() {
		if ( is_admin() || ! did_action( 'wp' ) || is_feed() || is_embed() || is_robots() ) {
			return false;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() ) {
			return false;
		}
		// The template's own editor preview has no theme header / footer.
		if ( is_singular( self::CPT ) ) {
			return false;
		}
		return true;
	}

	/** True on a real post / page / custom post type page (not a template, not the Elementor editor). */
	private static function single_context_ok() {
		if ( ! is_singular() || in_array( get_post_type( get_queried_object_id() ), array( 'elementor_library', self::CPT ), true ) ) {
			return false;
		}

		// Never take over a post while it is being edited with Elementor.
		if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance ) ) {
			$el = \Elementor\Plugin::$instance;
			if ( ( isset( $el->preview ) && $el->preview->is_preview_mode() ) || ( isset( $el->editor ) && $el->editor->is_edit_mode() ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * True on the WooCommerce Shop page and on the product category / tag / attribute pages.
	 * A search for products is a search, so it keeps the Search Results template.
	 */
	private static function product_archive_context_ok() {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'is_shop' ) || is_search() ) {
			return false;
		}
		if ( ! is_shop() && ! ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ) {
			return false;
		}

		// Never take over the Shop page while it is being edited with Elementor.
		if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance ) ) {
			$el = \Elementor\Plugin::$instance;
			if ( ( isset( $el->preview ) && $el->preview->is_preview_mode() ) || ( isset( $el->editor ) && $el->editor->is_edit_mode() ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * True on a WooCommerce product category page (a Product Archive page that is a category).
	 * Product tag and attribute pages are not categories, so they keep the Product Archive template.
	 */
	private static function product_category_context_ok() {
		return self::product_archive_context_ok() && function_exists( 'is_product_category' ) && is_product_category();
	}

	/**
	 * True on an author page. A search that is filtered by author is still a search.
	 * (An author that does not exist is a 404, and WordPress then clears the author flag.)
	 */
	private static function author_archive_context_ok() {
		return is_author() && ! is_search() && ! is_404();
	}

	/** True on a year, month or day page. A search that is filtered by date is still a search. */
	private static function date_archive_context_ok() {
		return is_date() && ! is_search() && ! is_404();
	}

	/** True while a visitor (not the Elementor editor or preview) looks at the page. */
	private static function not_editing_elementor() {
		if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance ) ) {
			$el = \Elementor\Plugin::$instance;
			if ( ( isset( $el->preview ) && $el->preview->is_preview_mode() ) || ( isset( $el->editor ) && $el->editor->is_edit_mode() ) ) {
				return false;
			}
		}
		return true;
	}

	/** WooCommerce is active, the page is a real front-end page and Elementor is not editing it. */
	private static function woo_context_ok() {
		return class_exists( 'WooCommerce' ) && ! is_search() && ! is_404() && self::not_editing_elementor();
	}

	/** True on the WooCommerce Cart page. */
	private static function cart_context_ok() {
		return self::woo_context_ok() && function_exists( 'is_cart' ) && is_cart();
	}

	/** True on the WooCommerce Checkout page. The Thank You page is a part of checkout for WooCommerce, but it has its own template. */
	private static function checkout_context_ok() {
		return self::woo_context_ok() && function_exists( 'is_checkout' ) && is_checkout() && ! self::order_received_flag();
	}

	/** True on the My Account page and its tabs (orders, addresses, account details, lost password). */
	private static function account_context_ok() {
		return self::woo_context_ok() && function_exists( 'is_account_page' ) && is_account_page();
	}

	/** True on the page shown right after an order is placed. */
	private static function order_received_context_ok() {
		return self::woo_context_ok() && self::order_received_flag();
	}

	private static function order_received_flag() {
		return function_exists( 'is_order_received_page' ) && is_order_received_page();
	}

	/**
	 * True when a Cart, Checkout, My Account or Thank You template holds the WooCommerce Page widget.
	 * Without it the template would hide the real cart / checkout, so it is never used.
	 */
	private static function has_woo_widget( $template_id ) {
		$raw = get_post_meta( $template_id, '_elementor_data', true );
		if ( is_array( $raw ) ) {
			$raw = wp_json_encode( $raw );
		}
		return is_string( $raw ) && 1 === preg_match( '/"widgetType"\s*:\s*"imagint_woo_page"/', $raw );
	}

	/** The four WooCommerce page types. */
	private static function woo_page_types() {
		return array( 'order-received', 'checkout', 'cart', 'my-account' );
	}

	/**
	 * The WooCommerce page template that applies here, or '' (the page keeps what it used before).
	 * Thank You is tested before Checkout, because it is a part of the checkout page for WordPress.
	 */
	private static function woo_page_type() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return '';
		}
		foreach ( self::woo_page_types() as $type ) {
			if ( self::get_active_id( $type ) ) {
				return $type;
			}
		}
		return '';
	}

	/** True on a WooCommerce product page (WooCommerce active and a single product is shown). */
	private static function product_context_ok() {
		return class_exists( 'WooCommerce' ) && post_type_exists( 'product' ) && is_singular( 'product' );
	}

	/* ---------------------------------------------------------------
	 * Admin: search for the "specific pages / terms" conditions
	 * ------------------------------------------------------------- */

	/** Taxonomy slug of an "in_term:x" / "term:x" location, or '' for anything else. */
	private static function loc_taxonomy( $loc ) {
		if ( 0 === strpos( $loc, 'in_term:' ) || 0 === strpos( $loc, 'term:' ) ) {
			$tax = substr( $loc, strpos( $loc, ':' ) + 1 );
			if ( $tax && taxonomy_exists( $tax ) ) {
				return $tax;
			}
		}
		return '';
	}

	/** Display names for saved IDs of a location (id => label). */
	private static function id_labels( $loc, $ids ) {
		$out = array();
		$tax = self::loc_taxonomy( $loc );
		foreach ( $ids as $id ) {
			if ( $tax ) {
				$term = get_term( (int) $id, $tax );
				if ( $term && ! is_wp_error( $term ) ) {
					$out[ $id ] = $term->name;
				}
			} elseif ( 'singular_id' === $loc ) {
				$title = get_the_title( (int) $id );
				if ( '' !== $title ) {
					$out[ $id ] = $title;
				}
			}
		}
		return $out;
	}

	public function ajax_search() {
		check_ajax_referer( 'imagint_tb_search', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}

		$loc   = isset( $_GET['loc'] ) ? sanitize_text_field( wp_unslash( $_GET['loc'] ) ) : '';
		$q     = isset( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : '';
		$items = array();
		$tax   = self::loc_taxonomy( $loc );

		if ( $tax ) {
			$args = array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'number'     => 20,
				'orderby'    => 'name',
			);
			if ( '' !== $q ) {
				$args['name__like'] = $q;
			}
			$terms = get_terms( $args );
			$terms = is_wp_error( $terms ) ? array() : $terms;
			if ( ctype_digit( $q ) ) {
				$by_id = get_term( (int) $q, $tax );
				if ( $by_id && ! is_wp_error( $by_id ) ) {
					array_unshift( $terms, $by_id );
				}
			}
			foreach ( $terms as $term ) {
				$items[ $term->term_id ] = array(
					'id'    => (int) $term->term_id,
					'title' => $term->name,
					'meta'  => '#' . $term->term_id . ' · ' . $term->slug,
				);
			}
		} elseif ( 'singular_id' === $loc ) {
			$types = get_post_types( array( 'public' => true ), 'objects' );
			unset( $types['attachment'], $types[ self::CPT ] );

			$pt    = isset( $_GET['pt'] ) ? sanitize_key( wp_unslash( $_GET['pt'] ) ) : '';
			$limit = ( $pt && isset( $types[ $pt ] ) ) ? array( $pt ) : array_keys( $types );

			$query = new WP_Query(
				array(
					'post_type'           => $limit,
					'post_status'         => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					's'                   => $q,
					'posts_per_page'      => 20,
					'no_found_rows'       => true,
					'ignore_sticky_posts' => true,
				)
			);
			$posts = $query->posts;
			if ( ctype_digit( $q ) ) {
				$by_id = get_post( (int) $q );
				if ( $by_id && in_array( $by_id->post_type, $limit, true ) ) {
					array_unshift( $posts, $by_id );
				}
			}
			foreach ( $posts as $post ) {
				$title = get_the_title( $post );
				$items[ $post->ID ] = array(
					'id'    => (int) $post->ID,
					'title' => '' !== $title ? $title : __( '(no title)', 'elementor-addon' ),
					'meta'  => $types[ $post->post_type ]->labels->singular_name . ' · #' . $post->ID . ( 'publish' === $post->post_status ? '' : ' · ' . $post->post_status ),
				);
			}
		}

		wp_send_json_success( array_values( $items ) );
	}
}
