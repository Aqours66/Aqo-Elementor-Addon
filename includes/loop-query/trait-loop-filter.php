<?php
/**
 * Loop Query: filter and sort state
 *
 * What the Loop Taxonomy Filter and Loop Dropdown Filter set on a widget, and the AJAX re-render entry point.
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

trait Imagint_Loop_Query_Filter {

	/** True when a visitor narrowed or re-sorted the list with a filter widget. */
	protected function loop_is_filtered() {
		return ( $this->loop_filter || $this->loop_mf || '' !== $this->loop_sort || $this->loop_pf );
	}

	/**
	 * Override the saved order (used by the Loop Dropdown Filter).
	 *
	 * @return bool false when the key is not one of the allowed sort options.
	 */
	public function set_loop_sort( $key ) {
		$this->loop_sort = '';
		$key             = sanitize_key( $key );
		$map             = Imagint_Loop_Ajax::sort_options();
		if ( ! isset( $map[ $key ] ) ) {
			return false;
		}
		$this->loop_sort = $key;
		return true;
	}

	/**
	 * Narrow the query by price, attributes, stock and sale (used by the Product Filters widget).
	 * Does nothing to a loop that does not list products.
	 *
	 * @param array $pf Result of Imagint_Product_Filter::normalize() (already cleaned; empty = no filter).
	 * @return bool
	 */
	public function set_loop_product_filter( array $pf ) {
		$this->loop_pf = $pf;
		return true;
	}

	/**
	 * Narrow the query by an ACF / custom field (used by the Loop Taxonomy Filter's field mode).
	 *
	 * @param array|null $clause A meta_query clause from Imagint_Loop_Field_Filter::clause(), or null to clear it.
	 * @param array      $ref    array( 'doc' => int, 'id' => string, 'keys' => string ): where the filter lives and what was chosen.
	 */
	public function set_loop_field_filter( $clause, array $ref = array() ) {
		$this->loop_mf     = ( is_array( $clause ) && $clause ) ? $clause : null;
		$this->loop_mf_ref = $this->loop_mf ? $ref : array();
		return true;
	}

	/** ID of the document (page / template) this widget is saved in. */
	protected function loop_doc_id() {
		if ( isset( $this->loop_ajax['doc'] ) ) {
			return (int) $this->loop_ajax['doc'];
		}
		$doc = Plugin::$instance->documents->get_current();
		return $doc ? (int) $doc->get_main_id() : (int) get_the_ID();
	}

	/** ID of the post / page the widget is shown on. */
	protected function loop_ctx_id() {
		if ( isset( $this->loop_ajax['ctx'] ) ) {
			return (int) $this->loop_ajax['ctx'];
		}
		return (int) get_queried_object_id();
	}

	/**
	 * Narrow the query to one or more terms (used by the Loop Taxonomy Filter).
	 *
	 * @param string    $taxonomy Taxonomy slug.
	 * @param int|int[] $term_ids One term id, or several.
	 * @param string    $relation 'OR' (any of the terms) or 'AND' (all of them).
	 * @return bool false when the taxonomy is not public or a term does not exist.
	 */
	public function set_loop_filter( $taxonomy, $term_ids, $relation = 'OR' ) {
		$this->loop_filter      = null;
		$this->loop_filter_tax  = '';
		$this->loop_filter_term = '';
		$this->loop_filter_rel  = 'or';

		$taxonomy = sanitize_key( $taxonomy );
		$term_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $term_ids ) ) ) );
		if ( ! $taxonomy || ! $term_ids ) {
			return false;
		}

		$tax = get_taxonomy( $taxonomy );
		if ( ! $tax || empty( $tax->public ) ) {
			return false;
		}
		foreach ( $term_ids as $term_id ) {
			$term = get_term( $term_id, $taxonomy );
			if ( ! $term || is_wp_error( $term ) ) {
				return false;
			}
		}

		$all = ( 'AND' === strtoupper( (string) $relation ) && count( $term_ids ) > 1 );

		if ( $all ) {
			// One clause per term, so "include children" still works for each of them.
			$clause = array( 'relation' => 'AND' );
			foreach ( $term_ids as $term_id ) {
				$clause[] = array(
					'taxonomy'         => $taxonomy,
					'field'            => 'term_id',
					'terms'            => array( $term_id ),
					'include_children' => true,
				);
			}
		} else {
			$clause = array(
				'taxonomy'         => $taxonomy,
				'field'            => 'term_id',
				'terms'            => $term_ids,
				'include_children' => true,
			);
		}

		$this->loop_filter      = $clause;
		$this->loop_filter_tax  = $taxonomy;
		$this->loop_filter_term = implode( ',', $term_ids );
		$this->loop_filter_rel  = $all ? 'and' : 'or';
		return true;
	}

	/**
	 * Render the whole widget (page 1) for the Loop Taxonomy Filter.
	 *
	 * @param int      $doc_id      ID of the document the widget is saved in.
	 * @param int      $ctx         ID of the post / page the widget is shown on.
	 * @param string[] $facets      Attribute taxonomies the Product Filters widget wants a product count for.
	 * @param bool     $counts_only true to skip the markup and only work out the counts.
	 * @return array { html, counts }
	 */
	public function render_filtered_for_ajax( $doc_id, $ctx, array $facets = array(), $counts_only = false ) {
		$this->loop_ajax = array(
			'doc' => (int) $doc_id,
			'ctx' => (int) $ctx,
		);

		$html = '';
		if ( ! $counts_only ) {
			ob_start();
			$this->render();
			$html = ob_get_clean();
		}

		$result = array( 'html' => $html );
		if ( $facets ) {
			$result['counts'] = $this->loop_facet_counts( $facets, (int) $ctx );
		}
		return $result;
	}

	/**
	 * How many products each term of the given attributes would give, with every OTHER filter applied.
	 *
	 * Same idea as WooCommerce's layered navigation: the choice made inside one attribute is left out
	 * of that attribute's own counts, so "Red (12)" is what a visitor gets by adding Red, while the
	 * other attributes, price, stock and sale still narrow it. Needs no markup, so it is cheap.
	 *
	 * @param string[] $taxonomies Attribute taxonomies (already checked by Imagint_Product_Filter::normalize_facets()).
	 * @param int      $ctx        ID of the post / page the widget is shown on.
	 * @return array taxonomy => array( term slug => count ). A taxonomy is left out when the list is too large to count.
	 */
	protected function loop_facet_counts( array $taxonomies, $ctx ) {
		if ( ! class_exists( 'Imagint_Product_Filter' ) ) {
			return array();
		}

		$s      = $this->get_settings_for_display();
		$saved  = $this->loop_pf;
		$sets   = array(); // Matching IDs per "which attribute was left out" (the same list serves every attribute that has no choice).
		$counts = array();

		$this->loop_ids_only = true;
		try {
			foreach ( $taxonomies as $taxonomy ) {
				$left_out = ( $saved && ! empty( $saved['attrs'][ $taxonomy ] ) ) ? $taxonomy : '';

				if ( ! array_key_exists( $left_out, $sets ) ) {
					$pf = $saved;
					if ( $left_out ) {
						unset( $pf['attrs'][ $left_out ] );
					}
					$this->loop_pf = $pf;
					$query         = $this->get_loop_query( $s, 1, $ctx, false );
					$ids           = array_map( 'intval', (array) $query->posts );
					$sets[ $left_out ] = ( count( $ids ) > Imagint_Product_Filter::FACET_MAX_IDS ) ? null : $ids;
				}

				if ( null === $sets[ $left_out ] ) {
					continue;
				}
				$counts[ $taxonomy ] = Imagint_Product_Filter::count_terms( $sets[ $left_out ], $taxonomy );
			}
		} finally {
			$this->loop_ids_only = false;
			$this->loop_pf       = $saved;
			wp_reset_postdata();
		}

		return $counts;
	}
}
