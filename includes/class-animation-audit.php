<?php
/**
 * Animation audit (System Status > Features)
 *
 * Finds the pages that use many animated elements (Magic Scroll, Stagger and Animated Gradient),
 * because those are the ones that cost a phone the most, and warns when a page has too many.
 *
 * Kept deliberately light, in the same way as Widget_Usage:
 *  - It runs inside the usage scan (Widget_Usage::rescan()), never when System Status is opened,
 *    and System Status only reads the saved result.
 *  - ONE database query. The database counts how often each setting appears in a page's saved
 *    data, so no page data is sent to PHP.
 *  - The result is saved in a non-autoloaded option, and only the busiest pages are kept.
 *
 * The count is what is saved in the page: an element in a Loop Grid template, a popup or a
 * global template counts for the template, not for the pages that show it.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Animation_Audit {

	const OPTION = 'imagint_animation_audit';

	/** Pages kept in the saved result (the busiest first). */
	const MAX_PAGES = 30;

	/** Control that is "yes" when the effect is on => the effect it belongs to. */
	const NEEDLES = array(
		'magic'    => '"ims_enable":"yes"',
		'stagger'  => '"imagint_isg_enable":"yes"',
		'gradient' => '"imagint_iag_enable":"yes"',
	);

	/**
	 * How many of each a page can have before it gets a warning. Magic Scroll and gradients keep
	 * working while you scroll; Stagger plays once, so it is allowed more.
	 *
	 * @return int[] effect => limit
	 */
	public static function limits() {
		$limits = array(
			'magic'    => 15,
			'stagger'  => 25,
			'gradient' => 6,
		);
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'imagint_animation_audit_limits', $limits );
			if ( is_array( $filtered ) ) {
				foreach ( $limits as $key => $default ) {
					if ( isset( $filtered[ $key ] ) && is_numeric( $filtered[ $key ] ) && (int) $filtered[ $key ] > 0 ) {
						$limits[ $key ] = (int) $filtered[ $key ];
					}
				}
			}
		}
		return $limits;
	}

	/** Names shown to people. */
	public static function labels() {
		return array(
			'magic'    => __( 'Magic Scroll', 'elementor-addon' ),
			'stagger'  => __( 'Stagger', 'elementor-addon' ),
			'gradient' => __( 'Gradient', 'elementor-addon' ),
		);
	}

	/**
	 * How many times a setting appears in a page's saved data. This is the same count the database
	 * makes in scan(), so the two cannot drift apart (the tests compare them).
	 */
	public static function count_in( $data, $needle ) {
		return '' === $needle ? 0 : substr_count( (string) $data, $needle );
	}

	/**
	 * The saved result, or null when no scan has run.
	 *
	 * @return array|null array( 'time' => int, 'pages' => row[] )
	 */
	public static function get() {
		$saved = get_option( self::OPTION, null );
		return is_array( $saved ) && isset( $saved['time'], $saved['pages'] ) && is_array( $saved['pages'] ) ? $saved : null;
	}

	/** Run the count now and save it. Called by Widget_Usage::rescan(). */
	public static function rescan() {
		$result = array(
			'time'  => time(),
			'pages' => self::scan(),
		);
		update_option( self::OPTION, $result, false );
		return $result;
	}

	/**
	 * The query. Public so a test can look at it.
	 *
	 * @param string $posts_table    Posts table name.
	 * @param string $postmeta_table Postmeta table name.
	 * @return array array( 'sql' => string with %s placeholders, 'args' => array )
	 */
	public static function build_query( $posts_table, $postmeta_table ) {
		$columns = array();
		$sums    = array();
		$likes   = array();
		$args    = array();
		foreach ( self::NEEDLES as $key => $needle ) {
			// Occurrences = (length with it - length without it) / its length.
			$columns[] = '(LENGTH(m.meta_value) - LENGTH(REPLACE(m.meta_value, %s, \'\'))) / ' . strlen( $needle ) . ' AS n_' . $key;
			$args[]    = $needle;
			$sums[]    = 'n_' . $key;
		}
		foreach ( self::NEEDLES as $needle ) {
			$likes[] = 'm.meta_value LIKE %s';
			$args[]  = $needle; // The caller turns these into LIKE patterns.
		}

		// The counts are named in the inner query and added up in the outer one, which every MySQL and
		// MariaDB version accepts (an alias inside an ORDER BY sum is not allowed everywhere).
		$sql = 'SELECT t.* FROM ( SELECT p.ID, p.post_title, p.post_type, p.post_status, ' . implode( ', ', $columns ) . "
			 FROM {$postmeta_table} m
			 INNER JOIN {$posts_table} p ON p.ID = m.post_id
			 WHERE m.meta_key = '_elementor_data'
			   AND p.post_type NOT IN ( 'revision', 'nav_menu_item' )
			   AND p.post_status NOT IN ( 'trash', 'auto-draft' )
			   AND ( " . implode( ' OR ', $likes ) . ' )
			 ) t
			 ORDER BY ' . implode( ' + ', array_map( function ( $alias ) { return 't.' . $alias; }, $sums ) ) . ' DESC, t.post_title ASC
			 LIMIT ' . self::MAX_PAGES;

		return array(
			'sql'  => $sql,
			'args' => $args,
		);
	}

	private static function scan() {
		global $wpdb;

		$query = self::build_query( $wpdb->posts, $wpdb->postmeta );
		$args  = $query['args'];
		// The last arguments are for the LIKE tests: they need wildcards and escaping.
		$count = count( self::NEEDLES );
		for ( $i = $count; $i < $count * 2; $i++ ) {
			$args[ $i ] = '%' . $wpdb->esc_like( $args[ $i ] ) . '%';
		}

		$rows = $wpdb->get_results( $wpdb->prepare( $query['sql'], $args ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$page = array(
				'id'     => (int) $row->ID,
				'title'  => (string) $row->post_title,
				'type'   => (string) $row->post_type,
				'status' => (string) $row->post_status,
			);
			foreach ( array_keys( self::NEEDLES ) as $key ) {
				$field        = 'n_' . $key;
				$page[ $key ] = isset( $row->$field ) ? (int) round( (float) $row->$field ) : 0;
			}
			$out[] = $page;
		}
		return self::sorted( $out );
	}

	/** Busiest first (total, then title), so the saved list reads the same every time. */
	public static function sorted( array $pages ) {
		foreach ( $pages as $i => $page ) {
			$pages[ $i ]['total'] = self::total( $page );
		}
		usort(
			$pages,
			function ( $a, $b ) {
				return $b['total'] <=> $a['total'] ?: strcmp( (string) $a['title'], (string) $b['title'] );
			}
		);
		return $pages;
	}

	public static function total( array $page ) {
		$sum = 0;
		foreach ( array_keys( self::NEEDLES ) as $key ) {
			$sum += isset( $page[ $key ] ) ? (int) $page[ $key ] : 0;
		}
		return $sum;
	}

	/**
	 * Which effects a page has too many of.
	 *
	 * @param array $page   A saved page row.
	 * @param array $limits limits().
	 * @return string[] Effect keys over their limit (empty = fine).
	 */
	public static function over( array $page, array $limits ) {
		$out = array();
		foreach ( $limits as $key => $limit ) {
			if ( isset( $page[ $key ] ) && (int) $page[ $key ] > (int) $limit ) {
				$out[] = $key;
			}
		}
		return $out;
	}

	/** "Magic Scroll 22, Stagger 3" (only the effects the page really uses). */
	public static function describe( array $page ) {
		$labels = self::labels();
		$parts  = array();
		foreach ( $labels as $key => $label ) {
			if ( ! empty( $page[ $key ] ) ) {
				$parts[] = $label . ' ' . (int) $page[ $key ];
			}
		}
		return implode( ', ', $parts );
	}

	/**
	 * The pages to warn about, from the saved result.
	 *
	 * @param array|null $saved get().
	 * @param array      $limits limits().
	 * @return array[] Page rows plus 'over' (effect keys), heaviest first.
	 */
	public static function flagged( $saved, array $limits ) {
		$out = array();
		if ( ! is_array( $saved ) || empty( $saved['pages'] ) ) {
			return $out;
		}
		foreach ( self::sorted( $saved['pages'] ) as $page ) {
			$over = self::over( $page, $limits );
			if ( $over ) {
				$page['over'] = $over;
				$out[]        = $page;
			}
		}
		return $out;
	}
}
