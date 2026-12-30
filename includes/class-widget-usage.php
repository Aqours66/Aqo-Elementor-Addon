<?php
/**
 * Widget Usage Class
 *
 * Finds which pages / posts / templates use each Imagint widget by searching
 * Elementor's saved page data (_elementor_data post meta) for the widget's
 * name.
 *
 * Kept deliberately light:
 *  - Admin only. Nothing here runs for site visitors.
 *  - ONE database query reads each page's data once and checks every widget
 *    in it (instead of one full pass per widget).
 *  - The result is saved in a non-autoloaded option, so it is never loaded on
 *    normal requests and never expires on its own.
 *  - Saving/deleting pages only marks the result "stale" (a tiny autoloaded
 *    flag, no rescan). Fresh numbers come from the Rescan button.
 *  - On sites with many Elementor pages the first scan is not run
 *    automatically; the Widgets page shows a "Scan now" button instead.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widget_Usage {

	const OPTION       = 'elementor_addon_widget_usage';
	const STALE_OPTION = 'elementor_addon_widget_usage_stale';

	/** Max pages remembered per widget (the real count is still stored). */
	const MAX_PER_WIDGET = 200;

	/** Sites with more Elementor pages than this are scanned only on request. */
	const AUTO_SCAN_LIMIT = 400;

	/**
	 * Hook the "something changed" events. Admin requests only (Elementor
	 * saves go through admin-ajax, which counts as admin).
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'elementor/editor/after_save', array( __CLASS__, 'mark_stale' ) );
		add_action( 'trashed_post', array( __CLASS__, 'mark_stale' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'mark_stale' ) );
		add_action( 'deleted_post', array( __CLASS__, 'mark_stale' ) );
	}

	/**
	 * Flag the saved result as out of date. update_option() skips the database
	 * when the value is unchanged, so repeated saves cost nothing.
	 */
	public static function mark_stale() {
		update_option( self::STALE_OPTION, 1, true );
	}

	public static function is_stale() {
		return (bool) get_option( self::STALE_OPTION, 0 );
	}

	/**
	 * The saved usage result, or null when it has not been scanned yet and the
	 * site is too big to scan automatically.
	 *
	 * @return array|null {
	 *     @type int   $time  Unix time of the scan.
	 *     @type array $data  Widget slug => array( 'count' => int, 'posts' => array of post rows ).
	 * }
	 */
	public static function get() {
		$saved = get_option( self::OPTION, null );

		if ( is_array( $saved ) && isset( $saved['time'], $saved['data'] ) ) {
			return $saved;
		}

		if ( self::count_elementor_pages() > self::AUTO_SCAN_LIMIT ) {
			return null;
		}

		return self::rescan();
	}

	/**
	 * Run a scan now and save the result.
	 */
	public static function rescan() {
		$result = array(
			'time' => time(),
			'data' => self::scan(),
		);

		update_option( self::OPTION, $result, false );
		delete_option( self::STALE_OPTION );

		// The animation audit (System Status) is counted in the same run, so it is as old as the usage scan.
		if ( class_exists( 'Imagint_Animation_Audit' ) ) {
			Imagint_Animation_Audit::rescan();
		}

		return $result;
	}

	/**
	 * Cheap count (meta_key is indexed, no page data is read).
	 */
	private static function count_elementor_pages() {
		global $wpdb;

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_data'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Widgets that are on but that the scan did not find on any page. A widget the scan could not check
	 * (no name found, or missing from the result) is never reported as unused.
	 *
	 * @param array $data     The 'data' part of a scan.
	 * @param array $disabled Slugs that are already off.
	 * @return string[] Slugs.
	 */
	public static function unused( array $data, array $disabled ) {
		$out = array();
		foreach ( array_keys( Admin_Menu::widgets_meta() ) as $slug ) {
			if ( in_array( $slug, $disabled, true ) || ! isset( $data[ $slug ]['count'] ) || '' === self::widget_type( $slug ) ) {
				continue;
			}
			if ( 0 === (int) $data[ $slug ]['count'] ) {
				$out[] = $slug;
			}
		}
		return $out;
	}

	/**
	 * Elementor widget name (what get_name() returns) for a widget slug.
	 * Read from the widget file so it works for disabled widgets too, and so
	 * the list can never drift out of sync with the widgets themselves.
	 *
	 * @param string $slug e.g. "bento-gallery-widget".
	 * @return string Empty when it can't be determined.
	 */
	public static function widget_type( $slug ) {
		static $map = array();

		if ( isset( $map[ $slug ] ) ) {
			return $map[ $slug ];
		}

		$map[ $slug ] = '';
		$file         = ELEMENTOR_ADDON_PATH . 'widgets/' . sanitize_file_name( $slug ) . '.php';

		if ( file_exists( $file ) ) {
			$code = file_get_contents( $file ); // phpcs:ignore WordPress.WP_FileSystem.FileGetContents
			if ( $code && preg_match( '/function\s+get_name\s*\(\s*\)\s*\{\s*return\s*[\'"]([A-Za-z0-9_\-]+)[\'"]\s*;/', $code, $m ) ) {
				$map[ $slug ] = $m[1];
			}
		}

		return $map[ $slug ];
	}

	private static function scan() {
		global $wpdb;

		$out    = array();
		$checks = array(); // column alias => widget slug
		$sql    = array();
		$args   = array();

		foreach ( array_keys( Admin_Menu::widgets_meta() ) as $slug ) {
			$out[ $slug ] = array(
				'count' => 0,
				'posts' => array(),
			);

			$type = self::widget_type( $slug );
			if ( '' === $type ) {
				continue;
			}

			// Exact match including the closing quote, so a widget name that is
			// the start of another name never matches the wrong widget.
			$alias            = 'w' . count( $checks );
			$checks[ $alias ] = $slug;
			$sql[]            = "(m.meta_value LIKE %s) AS {$alias}";
			$args[]           = '%' . $wpdb->esc_like( '"widgetType":"' . $type . '"' ) . '%';
		}

		if ( empty( $checks ) ) {
			return $out;
		}

		// One pass: each page's data is read once and tested against every widget.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT p.ID, p.post_title, p.post_type, p.post_status, ' . implode( ', ', $sql ) . "
				 FROM {$wpdb->postmeta} m
				 INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
				 WHERE m.meta_key = '_elementor_data'
				   AND p.post_type NOT IN ( 'revision', 'nav_menu_item' )
				   AND p.post_status NOT IN ( 'trash', 'auto-draft' )
				 ORDER BY p.post_title ASC",
				$args
			)
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( empty( $rows ) ) {
			return $out;
		}

		foreach ( $rows as $row ) {
			foreach ( $checks as $alias => $slug ) {
				if ( empty( $row->$alias ) ) {
					continue;
				}

				$out[ $slug ]['count']++;

				if ( count( $out[ $slug ]['posts'] ) < self::MAX_PER_WIDGET ) {
					$out[ $slug ]['posts'][] = array(
						'id'     => (int) $row->ID,
						'title'  => $row->post_title,
						'type'   => $row->post_type,
						'status' => $row->post_status,
					);
				}
			}
		}

		return $out;
	}

	/**
	 * Human label for a post row: "Page", "Post", or the template kind for
	 * Theme Builder / library items ("Header", "Popup", ...).
	 */
	public static function kind_label( $row ) {
		if ( 'elementor_library' === $row['type'] ) {
			$template = get_post_meta( $row['id'], '_elementor_template_type', true );
			return $template ? ucfirst( str_replace( array( '-', '_' ), ' ', $template ) ) : __( 'Template', 'elementor-addon' );
		}

		if ( 'imagint_template' === $row['type'] && class_exists( 'Imagint_Theme_Builder' ) ) {
			$types = Imagint_Theme_Builder::types();
			$kind  = get_post_meta( $row['id'], Imagint_Theme_Builder::META_TYPE, true );
			return isset( $types[ $kind ] ) ? $types[ $kind ] : __( 'Template', 'elementor-addon' );
		}

		$object = get_post_type_object( $row['type'] );

		return $object && isset( $object->labels->singular_name ) ? $object->labels->singular_name : $row['type'];
	}

	public static function edit_url( $row ) {
		return add_query_arg(
			array(
				'post'   => $row['id'],
				'action' => 'elementor',
			),
			admin_url( 'post.php' )
		);
	}

	/**
	 * Frontend URL, only for published public content.
	 */
	public static function view_url( $row ) {
		if ( 'publish' !== $row['status'] || 'elementor_library' === $row['type'] ) {
			return '';
		}

		$object = get_post_type_object( $row['type'] );
		if ( ! $object || ! $object->public ) {
			return '';
		}

		$url = get_permalink( $row['id'] );

		return $url ? $url : '';
	}
}
