<?php
/**
 * Loop Query: WP_Query builder
 *
 * Builds the WP_Query from the widget settings (current query, related posts, manual IDs, ACF relationship, taxonomy filters).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Loop_Query_Builder {

	/* ------------------------------------------------------------
	 * Query
	 * ---------------------------------------------------------- */

	/** Offset only applies to the plain "Posts" source. */
	protected function loop_base_offset( array $s ) {
		$source = isset( $s['loop_source'] ) ? $s['loop_source'] : 'posts';
		if ( 'posts' !== $source ) {
			return 0;
		}
		return max( 0, (int) ( isset( $s['loop_offset'] ) ? $s['loop_offset'] : 0 ) );
	}

	/**
	 * @param array $s      Widget settings (get_settings_for_display()).
	 * @param int   $page   1-based page number.
	 * @param int   $ctx    ID of the post / page the widget is shown on.
	 * @param bool  $count  true when the total count is needed (pagination).
	 * @return WP_Query
	 */
	protected function get_loop_query( array $s, $page = 1, $ctx = 0, $count = true ) {
		$source   = isset( $s['loop_source'] ) ? $s['loop_source'] : 'posts';
		$per_page = max( 1, min( 100, (int) ( ! empty( $s['loop_per_page'] ) ? $s['loop_per_page'] : 6 ) ) );
		$page     = max( 1, (int) $page );
		$ctx      = (int) $ctx;

		// The page's own query (blog, archive, search).
		if ( 'current' === $source && ! wp_doing_ajax() && ( is_home() || is_archive() || is_search() ) ) {
			global $wp_query;
			$args                  = $wp_query->query_vars;
			$args['no_found_rows'] = ! $count;

			// A shop query already has the sorting and the price / attribute filters applied, which a copy would lose.
			if ( ! $this->loop_ids_only && 'product_query' === $wp_query->get( 'wc_query' ) ) {
				$shop = clone $wp_query;
				$shop->rewind_posts();
				return $shop;
			}

			// WooCommerce sorts price / popularity / rating with temporary SQL clauses that are gone once the page's own query ran, so a copy of it has to ask for them again.
			$wc_order = null;
			if ( 'product_query' === $wp_query->get( 'wc_query' ) && isset( $args['orderby'] ) && is_string( $args['orderby'] ) && in_array( $args['orderby'], Imagint_Loop_Ajax::wc_order_keys(), true ) ) {
				$wc_order        = array( $args['orderby'], ( isset( $args['order'] ) && 'DESC' === strtoupper( (string) $args['order'] ) ) ? 'DESC' : 'ASC' );
				$args['orderby'] = 'date';
			}
			return $this->loop_run_query( $args, $wc_order );
		}

		$args = array(
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page,
			'paged'               => $page,
			'ignore_sticky_posts' => true,
			'has_password'        => false,
			'no_found_rows'       => ! $count,
		);

		$wc_keys = Imagint_Loop_Ajax::wc_order_keys();
		$orderby = isset( $s['loop_orderby'] ) ? $s['loop_orderby'] : 'date';
		if ( ! in_array( $orderby, array_merge( array( 'date', 'modified', 'title', 'menu_order', 'comment_count', 'ID', 'rand' ), $wc_keys ), true ) ) {
			$orderby = 'date';
		}
		$order = ( isset( $s['loop_order'] ) && 'ASC' === $s['loop_order'] ) ? 'ASC' : 'DESC';

		switch ( $source ) {
			case 'manual':
				$ids = array_values( array_filter( array_map( 'absint', explode( ',', isset( $s['loop_manual_ids'] ) ? (string) $s['loop_manual_ids'] : '' ) ) ) );
				$args['post_type']   = 'any';
				$args['post__in']    = $ids ? $ids : array( 0 );
				$args['orderby']     = 'post__in';
				break;

			case 'acf':
				$ids   = array();
				$field = isset( $s['loop_acf_field'] ) ? trim( (string) $s['loop_acf_field'] ) : '';
				if ( $field && function_exists( 'get_field' ) ) {
					$from = isset( $s['loop_acf_post_id'] ) ? trim( (string) $s['loop_acf_post_id'] ) : '';
					if ( '' === $from ) {
						$from = $ctx ? $ctx : false;
					} elseif ( ctype_digit( $from ) ) {
						$from = (int) $from;
					}
					$value = get_field( $field, $from );
					$value = is_array( $value ) ? $value : ( $value ? array( $value ) : array() );
					foreach ( $value as $item ) {
						if ( $item instanceof WP_Post ) {
							$ids[] = (int) $item->ID;
						} elseif ( is_numeric( $item ) ) {
							$ids[] = (int) $item;
						}
					}
				}
				$ids = array_values( array_unique( array_filter( $ids ) ) );
				$args['post_type'] = 'any';
				$args['post__in']  = $ids ? $ids : array( 0 );
				$args['orderby']   = 'post__in';
				break;

			case 'wc_related':
			case 'wc_upsells':
			case 'wc_recent':
				// Which products: WooCommerce's related list, the upsells of the product, or the visitor's history.
				$ids = $this->loop_wc_source_ids( $source, $s, $ctx, $per_page );
				$args['post_type'] = 'product';
				$args['post__in']  = $ids ? $ids : array( 0 );
				$args['paged']     = 1;
				if ( 'wc_related' === $source ) {
					// WooCommerce picks the products; Order By only sorts them.
					$args['orderby'] = $orderby;
					$args['order']   = $order;
				} else {
					// Upsells keep the order set on the product, recently viewed the newest view first.
					$args['orderby'] = 'post__in';
				}
				break;

			case 'wc_wishlist':
				// The visitor's saved items, newest first. The list is capped by the wishlist itself, so every saved item shows.
				$ids = $this->loop_wc_source_ids( $source, $s, $ctx, $per_page );
				$args['post_type']      = 'any';
				$args['post__in']       = $ids ? $ids : array( 0 );
				$args['paged']          = 1;
				$args['posts_per_page'] = max( 1, min( 200, count( $ids ) ) );
				$args['orderby']        = 'post__in';
				break;

			case 'related':
				$type      = $ctx ? get_post_type( $ctx ) : '';
				$term_sets = array();
				if ( $type ) {
					foreach ( get_object_taxonomies( $type, 'objects' ) as $name => $obj ) {
						if ( ! $obj->public ) {
							continue;
						}
						$ids = wp_get_object_terms( $ctx, $name, array( 'fields' => 'ids' ) );
						if ( $ids && ! is_wp_error( $ids ) ) {
							$term_sets[] = array(
								'taxonomy' => $name,
								'field'    => 'term_id',
								'terms'    => array_map( 'intval', $ids ),
							);
						}
					}
				}
				if ( $type && $term_sets ) {
					$args['post_type']    = $type;
					$args['tax_query']    = array_merge( array( 'relation' => 'OR' ), $term_sets ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					$args['post__not_in'] = array( $ctx );
				} else {
					$args['post_type'] = 'post';
					$args['post__in']  = array( 0 ); // Nothing to relate to.
				}
				$args['orderby'] = $orderby;
				$args['order']   = $order;
				break;

			default: // 'posts' (and the 'current' fallback).
				$types = isset( $s['loop_post_types'] ) ? (array) $s['loop_post_types'] : array( 'post' );
				$types = array_values( array_intersect( array_map( 'sanitize_key', $types ), array_keys( $this->loop_post_type_options() ) ) );
				if ( ! $types ) {
					$types = array( 'post' );
				}
				// Designing a Product Archive / Product Category template: "Current query" has no shop page to read yet, so preview with products.
				if ( 'current' === $source && $ctx && class_exists( 'Imagint_Theme_Builder' ) && post_type_exists( 'product' )
					&& Imagint_Theme_Builder::CPT === get_post_type( $ctx )
					&& in_array( get_post_meta( $ctx, Imagint_Theme_Builder::META_TYPE, true ), array( 'product-archive', 'product-category' ), true ) ) {
					$types = array( 'product' );
				}
				$args['post_type'] = $types;
				$args['orderby']   = $orderby;
				$args['order']     = $order;

				$tax_query = $this->loop_tax_query(
					$types,
					isset( $s['loop_include_terms'] ) ? $s['loop_include_terms'] : '',
					isset( $s['loop_exclude_terms'] ) ? $s['loop_exclude_terms'] : ''
				);
				if ( $tax_query ) {
					$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				}

				$offset = $this->loop_base_offset( $s );
				if ( $offset > 0 ) {
					// "offset" replaces "paged", so shift it by hand.
					$args['offset'] = $offset + ( $page - 1 ) * $per_page;
					unset( $args['paged'] );
				}
				break;
		}

		if ( $ctx && 'yes' === ( isset( $s['loop_exclude_current'] ) ? $s['loop_exclude_current'] : '' ) && in_array( $source, array( 'posts', 'current', 'acf' ), true ) ) {
			$args['post__not_in'] = array( $ctx );
		}

		if ( 'yes' === ( isset( $s['loop_only_thumb'] ) ? $s['loop_only_thumb'] : '' ) ) {
			$args['meta_query'] = array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		// Price / popularity / rating (WooCommerce) from the widget's Order By. They are not WordPress sort fields, so WooCommerce adds them just before the query runs.
		$wc_order = null;
		if ( in_array( $orderby, $wc_keys, true ) && ! in_array( $source, array( 'manual', 'acf', 'wc_upsells', 'wc_recent', 'wc_wishlist' ), true ) ) {
			$wc_order        = array( $orderby, $order );
			$args['orderby'] = 'date';
			$args['order']   = $order;
		}

		// The Loop Dropdown Filter's sort. ID is a tie-breaker so Load More never repeats or skips posts.
		if ( '' !== $this->loop_sort ) {
			$sorts = Imagint_Loop_Ajax::sort_options();
			if ( isset( $sorts[ $this->loop_sort ] ) ) {
				if ( in_array( $sorts[ $this->loop_sort ][1], $wc_keys, true ) ) {
					$wc_order        = array( $sorts[ $this->loop_sort ][1], $sorts[ $this->loop_sort ][2] );
					$args['orderby'] = 'date';
					$args['order']   = $sorts[ $this->loop_sort ][2];
				} else {
					$wc_order        = null;
					$args['orderby'] = array(
						$sorts[ $this->loop_sort ][1] => $sorts[ $this->loop_sort ][2],
						'ID'                          => $sorts[ $this->loop_sort ][2],
					);
					unset( $args['order'] );
				}
			}
		}

		// A price / sales / rating sort only means something for products.
		if ( $wc_order && ! in_array( 'product', (array) ( isset( $args['post_type'] ) ? $args['post_type'] : array() ), true ) ) {
			$wc_order = null;
		}

		// The Loop Taxonomy Filter: AND one more term clause onto whatever the widget already queries.
		if ( $this->loop_filter ) {
			$existing          = isset( $args['tax_query'] ) ? $args['tax_query'] : array();
			$args['tax_query'] = $existing // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				? array( 'relation' => 'AND', $existing, $this->loop_filter )
				: array( $this->loop_filter );
		}

		// The Loop Taxonomy Filter in field mode: AND one more meta clause onto whatever the widget already queries.
		if ( $this->loop_mf ) {
			$existing_meta      = isset( $args['meta_query'] ) ? $args['meta_query'] : array();
			$args['meta_query'] = $existing_meta // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				? array( 'relation' => 'AND', $existing_meta, $this->loop_mf )
				: array( $this->loop_mf );
		}

		// The Product Filters widget: attributes, stock, sale and price on top of whatever the widget already queries.
		if ( $this->loop_pf ) {
			$args = Imagint_Product_Filter::apply_to_args( $args, $this->loop_pf );
		}

		return $this->loop_run_query( $args, $wc_order );
	}

	/**
	 * Run the query. With a WooCommerce sort (price, popularity, rating) the sort clauses are added for this one query only.
	 *
	 * @param array      $args     WP_Query arguments.
	 * @param array|null $wc_order array( 'price' | 'popularity' | 'rating', 'ASC' | 'DESC' ) or null.
	 * @return WP_Query
	 */
	protected function loop_run_query( array $args, $wc_order = null ) {
		$wc_query = null;

		// Counting for the Product Filters widget needs the matching IDs only, so skip the sort (and its extra SQL).
		if ( $this->loop_ids_only ) {
			$wc_order = null;
			unset( $args['order'], $args['meta_key'] );
			$args['orderby'] = 'none';
		}

		if ( $wc_order && function_exists( 'WC' ) && WC() && is_object( WC()->query ) && method_exists( WC()->query, 'get_catalog_ordering_args' ) ) {
			$wc_query = WC()->query;
			$ordering = $wc_query->get_catalog_ordering_args( $wc_order[0], $wc_order[1] );
			if ( ! empty( $ordering['meta_key'] ) ) {
				// Older WooCommerce sorts on a meta key instead of the product lookup table.
				$args['meta_key'] = $ordering['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = $ordering['orderby'];
			}
			if ( ! empty( $ordering['order'] ) ) {
				$args['order'] = $ordering['order'];
			}
		}

		// Counting for the Product Filters widget: every matching product ID, no paging, no totals, no sticky handling.
		if ( $this->loop_ids_only ) {
			$args['fields']         = 'ids';
			$args['posts_per_page'] = Imagint_Product_Filter::FACET_MAX_IDS + 1;
			$args['no_found_rows']  = true;
			$args['paged']          = 1;
			unset( $args['offset'] );
		}

		// A price range is added to the SQL for this one query only.
		$priced = ! empty( $args['imagint_pf_price'] ) && class_exists( 'Imagint_Product_Filter' );
		if ( $priced ) {
			add_filter( 'posts_clauses', array( 'Imagint_Product_Filter', 'price_clauses' ), 10, 2 );
		}
		try {
			$query = new WP_Query( $args );
		} finally {
			if ( $priced ) {
				remove_filter( 'posts_clauses', array( 'Imagint_Product_Filter', 'price_clauses' ), 10 );
			}
		}

		if ( $wc_query && method_exists( $wc_query, 'remove_ordering_args' ) ) {
			$wc_query->remove_ordering_args();
		}

		return $query;
	}

	private function loop_tax_query( array $types, $include_csv, $exclude_csv ) {
		$include = array_filter( array_map( 'sanitize_title', explode( ',', (string) $include_csv ) ) );
		$exclude = array_filter( array_map( 'sanitize_title', explode( ',', (string) $exclude_csv ) ) );
		if ( ! $include && ! $exclude ) {
			return array();
		}

		$taxes = array();
		foreach ( $types as $type ) {
			foreach ( get_object_taxonomies( $type, 'objects' ) as $name => $obj ) {
				if ( $obj->public ) {
					$taxes[ $name ] = true;
				}
			}
		}
		$taxes = array_keys( $taxes );

		$clauses = array();
		if ( $include ) {
			$group = array( 'relation' => 'OR' );
			foreach ( $taxes as $tax ) {
				$group[] = array(
					'taxonomy' => $tax,
					'field'    => 'slug',
					'terms'    => $include,
				);
			}
			if ( count( $group ) > 1 ) {
				$clauses[] = $group;
			}
		}
		if ( $exclude ) {
			foreach ( $taxes as $tax ) {
				$clauses[] = array(
					'taxonomy' => $tax,
					'field'    => 'slug',
					'terms'    => $exclude,
					'operator' => 'NOT IN',
				);
			}
		}

		if ( count( $clauses ) > 1 ) {
			return array_merge( array( 'relation' => 'AND' ), $clauses );
		}
		return $clauses;
	}

	/** Total number of pages, taking the offset into account. */
	protected function loop_max_pages( WP_Query $q, array $s ) {
		$per = max( 1, (int) $q->get( 'posts_per_page' ) );
		return (int) ceil( max( 0, (int) $q->found_posts - $this->loop_base_offset( $s ) ) / $per );
	}
}
