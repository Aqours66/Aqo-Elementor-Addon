<?php
/**
 * Loop Field Filter
 *
 * The server side of the Loop Taxonomy Filter's "ACF / custom field" mode: it works out which
 * choices a filter offers and turns the choices a visitor made into a meta_query clause.
 *
 * Safety rules (the browser is never trusted):
 * - The meta key and the list of allowed values come from the filter widget's SAVED settings,
 *   read on the server. The browser only sends the widget ID and short keys of the choices it clicked.
 * - A choice key that is not in the allowed list is dropped.
 * - Protected meta keys (starting with "_") are refused, so a filter can't be pointed at internal data.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Loop_Field_Filter {

	/** Most choices one filter offers. */
	const MAX_OPTIONS = 60;

	/** Most choices a visitor can combine (also keeps the AJAX cache small). */
	const MAX_SELECTED = 10;

	/** Longest value that is offered as a choice. */
	const MAX_VALUE_LENGTH = 120;

	/** Seconds the list of values found in the database is kept. */
	const VALUES_TTL = 600;

	/**
	 * Short, stable key for one value. This is what the browser sends instead of the value itself,
	 * so values with commas or odd characters need no escaping and nothing unexpected can be injected.
	 */
	public static function key_for( $value ) {
		return substr( md5( (string) $value ), 0, 8 );
	}

	/** True for what looks like a clean meta key. */
	public static function is_valid_key( $key ) {
		$key = (string) $key;
		if ( '' === $key || strlen( $key ) > 100 || ! preg_match( '/^[A-Za-z0-9_\-.]+$/', $key ) ) {
			return false;
		}
		// Internal data such as _edit_lock or _wp_page_template is never offered.
		$allowed = ! is_protected_meta( $key, 'post' );

		/**
		 * Filter: imagint_loop_field_filter_allow_key( bool $allowed, string $key ).
		 * Lets a developer allow (or refuse) a particular meta key.
		 */
		return (bool) apply_filters( 'imagint_loop_field_filter_allow_key', $allowed, $key );
	}

	/**
	 * ACF fields that make sense as a filter, for the editor drop-down: name => "Group › Label (name)".
	 * Choice fields, yes/no fields and simple text / number fields. Repeater sub-fields are left out
	 * because their values are not stored as plain post meta.
	 */
	public static function acf_field_choices() {
		static $list = null;
		if ( null !== $list ) {
			return $list;
		}
		$list = array();

		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			return $list;
		}

		$types = array( 'select', 'radio', 'checkbox', 'button_group', 'true_false', 'text', 'number', 'range', 'email', 'url' );

		foreach ( (array) acf_get_field_groups() as $group ) {
			$fields = acf_get_fields( $group );
			if ( ! is_array( $fields ) ) {
				continue;
			}
			$title = isset( $group['title'] ) ? (string) $group['title'] : '';
			foreach ( $fields as $field ) {
				if ( empty( $field['name'] ) || empty( $field['type'] ) || ! in_array( $field['type'], $types, true ) ) {
					continue;
				}
				$label                    = isset( $field['label'] ) ? (string) $field['label'] : (string) $field['name'];
				$list[ $field['name'] ] = ( '' !== $title ? $title . ' › ' : '' ) . $label . ' (' . $field['name'] . ')';
			}
		}

		return $list;
	}

	/**
	 * Work out what a filter offers from its saved settings.
	 *
	 * Works on raw saved settings, which only hold what differs from the defaults, so every
	 * default is spelled out here.
	 *
	 * @param array $s Widget settings.
	 * @return array|null array( meta_key, match ('exact'|'contains'), options => list of array( key, value, label ) ), or null.
	 */
	public static function definition( array $s ) {
		$typed = isset( $s['ff_key'] ) ? trim( (string) $s['ff_key'] ) : '';
		$pick  = isset( $s['ff_acf'] ) ? trim( (string) $s['ff_acf'] ) : '';
		$key   = '' !== $typed ? $typed : $pick;

		if ( ! self::is_valid_key( $key ) ) {
			return null;
		}

		$mode      = ( isset( $s['ff_values'] ) && 'manual' === $s['ff_values'] ) ? 'manual' : 'auto';
		$match_set = isset( $s['ff_match'] ) ? (string) $s['ff_match'] : 'auto';

		$acf = ( function_exists( 'acf_get_field' ) ) ? acf_get_field( $key ) : false;
		$acf = is_array( $acf ) ? $acf : array();
		$type = isset( $acf['type'] ) ? (string) $acf['type'] : '';

		// Checkbox and multi-select fields store a list, so "equals" would never match.
		$contains = ( 'checkbox' === $type ) || ( 'select' === $type && ! empty( $acf['multiple'] ) );
		if ( 'contains' === $match_set ) {
			$contains = true;
		} elseif ( 'exact' === $match_set ) {
			$contains = false;
		}

		$pairs = array(); // value => label

		if ( 'manual' === $mode ) {
			$pairs = self::parse_manual( isset( $s['ff_manual'] ) ? (string) $s['ff_manual'] : '' );
		} elseif ( 'true_false' === $type ) {
			$pairs = array(
				'1' => __( 'Yes', 'elementor-addon' ),
				'0' => __( 'No', 'elementor-addon' ),
			);
		} elseif ( ! empty( $acf['choices'] ) && is_array( $acf['choices'] ) ) {
			foreach ( $acf['choices'] as $value => $label ) {
				if ( is_scalar( $label ) ) {
					$pairs[ (string) $value ] = wp_strip_all_tags( (string) $label );
				}
			}
		} else {
			$post_type = isset( $s['ff_post_type'] ) ? sanitize_key( $s['ff_post_type'] ) : '';
			foreach ( self::distinct_values( $key, $post_type ) as $value ) {
				$pairs[ $value ] = $value;
			}
		}

		$options = array();
		foreach ( $pairs as $value => $label ) {
			$value = (string) $value;
			if ( '' === $value || strlen( $value ) > self::MAX_VALUE_LENGTH ) {
				continue;
			}
			$options[] = array(
				'key'   => self::key_for( $value ),
				'value' => $value,
				'label' => '' !== trim( (string) $label ) ? (string) $label : $value,
			);
			if ( count( $options ) >= self::MAX_OPTIONS ) {
				break;
			}
		}

		return array(
			'meta_key' => $key,
			'match'    => $contains ? 'contains' : 'exact',
			'options'  => $options,
		);
	}

	/** Lines of "value|Label" (or just "value") to value => label. */
	public static function parse_manual( $text ) {
		$pairs = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = explode( '|', $line, 2 );
			$value = trim( $parts[0] );
			if ( '' === $value ) {
				continue;
			}
			$pairs[ $value ] = isset( $parts[1] ) && '' !== trim( $parts[1] ) ? trim( $parts[1] ) : $value;
		}
		return $pairs;
	}

	/**
	 * The different values a meta key has on published posts (plain text only, no stored lists).
	 * Kept for a few minutes, and dropped together with the loop cache when content changes.
	 *
	 * @return string[]
	 */
	public static function distinct_values( $meta_key, $post_type = '' ) {
		global $wpdb;

		if ( ! self::is_valid_key( $meta_key ) ) {
			return array();
		}

		if ( '' !== $post_type && post_type_exists( $post_type ) ) {
			$types = array( $post_type );
		} else {
			$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
		}
		if ( ! $types ) {
			return array();
		}

		$version   = get_option( 'imagint_loop_cache_ver', '0' );
		$cache_key = 'imagint_ff_' . md5( wp_json_encode( array( $meta_key, $types, $version ) ) );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$holders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$args    = array_merge( array( $meta_key ), $types, array( self::MAX_OPTIONS * 3 ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- placeholders are built above; the result is cached below.
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s AND pm.meta_value <> ''
				AND p.post_status = 'publish' AND p.post_password = ''
				AND p.post_type IN ($holders)
				ORDER BY pm.meta_value ASC LIMIT %d",
				$args
			)
		);
		// phpcs:enable

		$values = array();
		foreach ( (array) $rows as $value ) {
			$value = (string) $value;
			if ( is_serialized( $value ) || strlen( $value ) > self::MAX_VALUE_LENGTH ) {
				continue;
			}
			$values[ $value ] = $value;
		}
		$values = array_values( $values );

		set_transient( $cache_key, $values, self::VALUES_TTL );
		return $values;
	}

	/**
	 * Turn the choice keys a visitor sent into a meta_query clause.
	 *
	 * @param array    $definition Result of definition().
	 * @param string[] $keys       Choice keys from the browser.
	 * @param string   $relation   'OR' (any of them) or 'AND' (all of them).
	 * @return array|null null when none of the keys is an allowed choice.
	 */
	public static function clause( array $definition, array $keys, $relation = 'OR' ) {
		$by_key = array();
		foreach ( $definition['options'] as $option ) {
			$by_key[ $option['key'] ] = $option['value'];
		}

		$clauses = array();
		foreach ( array_slice( array_unique( $keys ), 0, self::MAX_SELECTED ) as $key ) {
			if ( ! isset( $by_key[ $key ] ) ) {
				continue;
			}
			$value = $by_key[ $key ];
			if ( 'contains' === $definition['match'] ) {
				// ACF stores a list as text with each value in quotes, so look for the quoted value.
				$clauses[] = array(
					'key'     => $definition['meta_key'],
					'value'   => '"' . $value . '"',
					'compare' => 'LIKE',
				);
			} else {
				$clauses[] = array(
					'key'     => $definition['meta_key'],
					'value'   => $value,
					'compare' => '=',
				);
			}
		}

		if ( ! $clauses ) {
			return null;
		}
		if ( 1 === count( $clauses ) ) {
			return $clauses[0];
		}

		return array_merge( array( 'relation' => ( 'AND' === strtoupper( (string) $relation ) ) ? 'AND' : 'OR' ), $clauses );
	}
}
