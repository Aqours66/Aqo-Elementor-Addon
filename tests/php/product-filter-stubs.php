<?php
/**
 * WordPress / WooCommerce stand-ins for ProductFilterTest.
 *
 * Every function is guarded: other test files define a few of the same names, and the
 * tests that use this file run in their own process (see ProductFilterTest), so only one
 * set of stand-ins is ever active in a process. State lives in $GLOBALS['eaa_pf'].
 */

if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

function eaa_pf_reset() {
	$GLOBALS['eaa_pf'] = array(
		'wc'         => true,
		'attributes' => array( 'pa_color', 'pa_size' ),
		// taxonomy => slugs that exist
		'terms'      => array(
			'pa_color' => array( 'red', 'blue', 'green' ),
			'pa_size'  => array( 's', 'm', 'l' ),
		),
		'sale_ids'   => array( 11, 12, 13 ),
		'term_meta'  => array(),
		'cap'        => true,
		'transients' => array(),
		'bounds_row' => null,
		'queries'    => 0,
		// Option counts: rows the next term-count queries answer with (one list per query), and the SQL that was sent.
		'facet_rows' => array(),
		'facet_sql'  => array(),
	);
	$GLOBALS['wpdb'] = new class() {
		public $posts                  = 'wp_posts';
		public $wc_product_meta_lookup = 'wp_wc_product_meta_lookup';
		public $term_relationships     = 'wp_term_relationships';
		public $term_taxonomy          = 'wp_term_taxonomy';
		public $terms                  = 'wp_terms';
		public function prepare( $sql, ...$args ) {
			// WordPress accepts the values as separate arguments or as one array.
			if ( 1 === count( $args ) && is_array( $args[0] ) ) {
				$args = $args[0];
			}
			$i = 0;
			return preg_replace_callback(
				'/%[fds]/',
				function ( $m ) use ( &$i, $args ) {
					$v = $args[ $i++ ];
					if ( '%f' === $m[0] ) {
						return number_format( (float) $v, 4, '.', '' );
					}
					return '%d' === $m[0] ? (string) (int) $v : "'" . $v . "'";
				},
				$sql
			);
		}
		public function get_results( $sql ) {
			$GLOBALS['eaa_pf']['facet_sql'][] = $sql;
			return array_shift( $GLOBALS['eaa_pf']['facet_rows'] ) ?: array();
		}
		public function get_row( $sql ) {
			$GLOBALS['eaa_pf']['queries']++;
			return $GLOBALS['eaa_pf']['bounds_row'];
		}
	};
}
eaa_pf_reset();

if ( ! class_exists( 'WooCommerce' ) ) {
	class WooCommerce {}
}
if ( ! class_exists( 'Imagint_Loop_Ajax' ) ) {
	class Imagint_Loop_Ajax {
		const CACHE_VERSION_OPTION = 'imagint_loop_cache_ver';
	}
}

if ( ! function_exists( 'wc_get_attribute_taxonomy_names' ) ) {
	function wc_get_attribute_taxonomy_names() {
		return $GLOBALS['eaa_pf']['attributes'];
	}
}
if ( ! function_exists( 'wc_get_product_ids_on_sale' ) ) {
	function wc_get_product_ids_on_sale() {
		return $GLOBALS['eaa_pf']['sale_ids'];
	}
}
if ( ! function_exists( 'wc_tax_enabled' ) ) {
	function wc_tax_enabled() {
		return false;
	}
}
if ( ! function_exists( 'taxonomy_exists' ) ) {
	function taxonomy_exists( $taxonomy ) {
		return isset( $GLOBALS['eaa_pf']['terms'][ $taxonomy ] );
	}
}
if ( ! function_exists( 'get_terms' ) ) {
	function get_terms( $args ) {
		$all = isset( $GLOBALS['eaa_pf']['terms'][ $args['taxonomy'] ] ) ? $GLOBALS['eaa_pf']['terms'][ $args['taxonomy'] ] : array();
		return array_values( array_intersect( (array) $args['slug'], $all ) );
	}
}
if ( ! function_exists( 'absint' ) ) {
	function absint( $value ) {
		return abs( (int) $value );
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return false;
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title ) {
		return trim( preg_replace( '/[^a-z0-9_\-]+/', '-', strtolower( (string) $title ) ), '-' );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}
if ( ! function_exists( 'sanitize_hex_color' ) ) {
	function sanitize_hex_color( $color ) {
		return preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', (string) $color ) ? $color : null;
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return $value;
	}
}
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $cap ) {
		return $GLOBALS['eaa_pf']['cap'];
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $value ) {
		return $value;
	}
}
if ( ! function_exists( 'get_term_meta' ) ) {
	function get_term_meta( $term_id, $key, $single = false ) {
		return isset( $GLOBALS['eaa_pf']['term_meta'][ $term_id ][ $key ] ) ? $GLOBALS['eaa_pf']['term_meta'][ $term_id ][ $key ] : '';
	}
}
if ( ! function_exists( 'update_term_meta' ) ) {
	function update_term_meta( $term_id, $key, $value ) {
		$GLOBALS['eaa_pf']['term_meta'][ $term_id ][ $key ] = $value;
	}
}
if ( ! function_exists( 'delete_term_meta' ) ) {
	function delete_term_meta( $term_id, $key ) {
		unset( $GLOBALS['eaa_pf']['term_meta'][ $term_id ][ $key ] );
	}
}
if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $key ) {
		return isset( $GLOBALS['eaa_pf']['transients'][ $key ] ) ? $GLOBALS['eaa_pf']['transients'][ $key ] : false;
	}
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $key, $value, $ttl = 0 ) {
		$GLOBALS['eaa_pf']['transients'][ $key ] = $value;
		return true;
	}
}

require_once dirname( __DIR__, 2 ) . '/includes/class-product-filter.php';

if ( ! function_exists( 'wp_json_encode_stub' ) ) {
	function wp_json_encode_stub( $value ) {
		return json_encode( $value );
	}
}
