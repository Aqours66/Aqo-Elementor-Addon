<?php
/**
 * System Status
 *
 * Collects the facts support usually asks for (versions, limits, what the plugin
 * has switched on, anything that looks wrong) and prints them on one admin screen,
 * with a plain-text copy for pasting into a support message.
 *
 * Read-only: it makes no network calls and writes nothing.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class System_Status {

	const STATUS_OK    = 'ok';
	const STATUS_WARN  = 'warn';
	const STATUS_ERROR = 'error';
	const STATUS_INFO  = 'info';

	/**
	 * One row of the report.
	 *
	 * @param string $label  Left column.
	 * @param string $value  Right column (plain text).
	 * @param string $status One of the STATUS_* constants.
	 * @param string $note   Optional short explanation, shown for warnings and errors.
	 * @return array
	 */
	private static function row( $label, $value, $status = self::STATUS_INFO, $note = '' ) {
		return array(
			'label'  => $label,
			'value'  => (string) $value,
			'status' => $status,
			'note'   => $note,
		);
	}

	/**
	 * Memory string ("256M", "-1") to bytes. -1 means unlimited.
	 */
	private static function bytes( $value ) {
		$value = trim( (string) $value );
		if ( '-1' === $value ) {
			return -1;
		}
		return (int) wp_convert_hr_to_bytes( $value );
	}

	/**
	 * The full report: an array of groups, each array( 'title' => string, 'rows' => row[] ).
	 *
	 * @return array
	 */
	public static function collect() {
		return array(
			array(
				'title' => __( 'Plugin', 'elementor-addon' ),
				'rows'  => self::plugin_rows(),
			),
			array(
				'title' => __( 'WordPress and server', 'elementor-addon' ),
				'rows'  => self::server_rows(),
			),
			array(
				'title' => __( 'Features', 'elementor-addon' ),
				'rows'  => self::feature_rows(),
			),
		);
	}

	private static function plugin_rows() {
		$rows = array();

		$rows[] = self::row( __( 'Imagint Addons version', 'elementor-addon' ), ELEMENTOR_ADDON_VERSION );

		// Elementor.
		$min = defined( 'ELEMENTOR_ADDON_MIN_ELEMENTOR' ) ? ELEMENTOR_ADDON_MIN_ELEMENTOR : '3.5.0';
		if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
			$rows[] = self::row( __( 'Elementor', 'elementor-addon' ), __( 'Not active', 'elementor-addon' ), self::STATUS_ERROR, __( 'The widgets need Elementor to be installed and active.', 'elementor-addon' ) );
		} elseif ( version_compare( ELEMENTOR_VERSION, $min, '<' ) ) {
			/* translators: %s: minimum Elementor version */
			$rows[] = self::row( __( 'Elementor', 'elementor-addon' ), ELEMENTOR_VERSION, self::STATUS_ERROR, sprintf( __( 'Version %s or newer is required.', 'elementor-addon' ), $min ) );
		} else {
			$rows[] = self::row( __( 'Elementor', 'elementor-addon' ), ELEMENTOR_VERSION, self::STATUS_OK );
		}

		$rows[] = self::row(
			__( 'Elementor Pro', 'elementor-addon' ),
			defined( 'ELEMENTOR_PRO_VERSION' ) ? ELEMENTOR_PRO_VERSION : __( 'Not active', 'elementor-addon' )
		);

		// Widgets and extensions switched on.
		$widgets  = Admin_Menu::widgets_meta();
		$disabled = array_intersect( Admin_Menu::get_disabled_widgets(), array_keys( $widgets ) );
		$rows[]   = self::row(
			__( 'Widgets enabled', 'elementor-addon' ),
			sprintf( '%d / %d', count( $widgets ) - count( $disabled ), count( $widgets ) )
		);

		$extensions          = Admin_Menu::extensions_meta();
		$disabled_extensions = array_intersect( Admin_Menu::get_disabled_extensions(), array_keys( $extensions ) );
		$rows[]              = self::row(
			__( 'Extensions enabled', 'elementor-addon' ),
			sprintf( '%d / %d', count( $extensions ) - count( $disabled_extensions ), count( $extensions ) )
		);

		// Disabled widgets that pages still use (from the saved scan only; never starts one).
		$saved = get_option( Widget_Usage::OPTION, null );
		if ( is_array( $saved ) && isset( $saved['data'] ) && is_array( $saved['data'] ) ) {
			$still_used = array();
			foreach ( $disabled as $slug ) {
				if ( isset( $saved['data'][ $slug ]['count'] ) && (int) $saved['data'][ $slug ]['count'] > 0 ) {
					$still_used[] = $widgets[ $slug ]['title'];
				}
			}
			if ( $still_used ) {
				$rows[] = self::row(
					__( 'Disabled widgets still in use', 'elementor-addon' ),
					implode( ', ', $still_used ),
					self::STATUS_WARN,
					__( 'These widgets are switched off but some pages still contain them, so they will not display.', 'elementor-addon' )
				);
			} else {
				$rows[] = self::row( __( 'Disabled widgets still in use', 'elementor-addon' ), __( 'None', 'elementor-addon' ), self::STATUS_OK );
			}

			$when = isset( $saved['time'] ) ? (int) $saved['time'] : 0;
			if ( $when ) {
				$scan = sprintf(
					/* translators: %s: how long ago, e.g. "3 hours" */
					__( '%s ago', 'elementor-addon' ),
					human_time_diff( $when, time() )
				);
				if ( Widget_Usage::is_stale() ) {
					$rows[] = self::row( __( 'Widget usage scan', 'elementor-addon' ), $scan, self::STATUS_WARN, __( 'Pages changed since this scan. Rescan from the Widgets screen for current numbers.', 'elementor-addon' ) );
				} else {
					$rows[] = self::row( __( 'Widget usage scan', 'elementor-addon' ), $scan, self::STATUS_OK );
				}
			}
		} else {
			$rows[] = self::row( __( 'Widget usage scan', 'elementor-addon' ), __( 'Not run yet', 'elementor-addon' ) );
		}

		return $rows;
	}

	private static function server_rows() {
		global $wp_version;

		$rows = array();

		$rows[] = self::row( __( 'WordPress version', 'elementor-addon' ), $wp_version, version_compare( $wp_version, '5.0', '<' ) ? self::STATUS_ERROR : self::STATUS_OK, version_compare( $wp_version, '5.0', '<' ) ? __( 'WordPress 5.0 or newer is required.', 'elementor-addon' ) : '' );

		$rows[] = self::row( __( 'Multisite', 'elementor-addon' ), is_multisite() ? __( 'Yes', 'elementor-addon' ) : __( 'No', 'elementor-addon' ) );

		// PHP.
		if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
			$php_status = self::STATUS_ERROR;
			$php_note   = __( 'PHP 7.4 or newer is required.', 'elementor-addon' );
		} elseif ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
			$php_status = self::STATUS_WARN;
			$php_note   = __( 'This PHP version no longer receives security fixes. Ask your host for PHP 8.1 or newer.', 'elementor-addon' );
		} else {
			$php_status = self::STATUS_OK;
			$php_note   = '';
		}
		$rows[] = self::row( __( 'PHP version', 'elementor-addon' ), PHP_VERSION, $php_status, $php_note );

		// Memory. Elementor itself asks for at least 128 MB.
		$memory = (string) ini_get( 'memory_limit' );
		$bytes  = self::bytes( $memory );
		if ( -1 === $bytes ) {
			$rows[] = self::row( __( 'PHP memory limit', 'elementor-addon' ), __( 'Unlimited', 'elementor-addon' ), self::STATUS_OK );
		} elseif ( $bytes > 0 && $bytes < 128 * MB_IN_BYTES ) {
			$rows[] = self::row( __( 'PHP memory limit', 'elementor-addon' ), $memory, self::STATUS_WARN, __( 'Elementor needs at least 128 MB. Raise the limit with your host or WP_MEMORY_LIMIT in wp-config.php.', 'elementor-addon' ) );
		} else {
			$rows[] = self::row( __( 'PHP memory limit', 'elementor-addon' ), $memory, self::STATUS_OK );
		}

		$rows[] = self::row( __( 'Maximum upload size', 'elementor-addon' ), size_format( wp_max_upload_size() ) );

		$mb = function_exists( 'mb_strlen' );
		$rows[] = self::row(
			__( 'PHP mbstring extension', 'elementor-addon' ),
			$mb ? __( 'Installed', 'elementor-addon' ) : __( 'Missing', 'elementor-addon' ),
			$mb ? self::STATUS_OK : self::STATUS_WARN,
			$mb ? '' : __( 'Some widgets cut text with it. Ask your host to enable the mbstring extension.', 'elementor-addon' )
		);

		$rows[] = self::row(
			__( 'HTTPS', 'elementor-addon' ),
			is_ssl() ? __( 'Yes', 'elementor-addon' ) : __( 'No', 'elementor-addon' ),
			is_ssl() ? self::STATUS_OK : self::STATUS_WARN,
			is_ssl() ? '' : __( 'This admin page is not loaded over HTTPS. Forms and logins should be.', 'elementor-addon' )
		);

		$rows[] = self::row( __( 'Debug mode (WP_DEBUG)', 'elementor-addon' ), ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? __( 'On', 'elementor-addon' ) : __( 'Off', 'elementor-addon' ) );

		$theme  = wp_get_theme();
		$rows[] = self::row( __( 'Active theme', 'elementor-addon' ), trim( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ) );
		if ( $theme->parent() ) {
			$rows[] = self::row( __( 'Parent theme', 'elementor-addon' ), trim( $theme->parent()->get( 'Name' ) . ' ' . $theme->parent()->get( 'Version' ) ) );
		}

		return $rows;
	}

	private static function feature_rows() {
		$rows = array();

		if ( class_exists( 'Imagint_Form_Handler' ) ) {
			$counts = wp_count_posts( Imagint_Form_Handler::CPT );
			$total  = isset( $counts->publish ) ? (int) $counts->publish : 0;

			$problems = new WP_Query(
				array(
					'post_type'              => Imagint_Form_Handler::CPT,
					'post_status'            => 'publish',
					'posts_per_page'         => 1,
					'fields'                 => 'ids',
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'meta_key'               => Imagint_Form_Handler::META_PROBLEM, // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'             => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			$failed = (int) $problems->found_posts;

			$rows[] = self::row( __( 'Form submissions saved', 'elementor-addon' ), number_format_i18n( $total ) );
			if ( $failed > 0 ) {
				$rows[] = self::row(
					__( 'Submissions with a failed email or webhook', 'elementor-addon' ),
					number_format_i18n( $failed ),
					self::STATUS_WARN,
					__( 'Open Form Submissions and use the problem filter to see which ones and retry them.', 'elementor-addon' )
				);
			} else {
				$rows[] = self::row( __( 'Submissions with a failed email or webhook', 'elementor-addon' ), '0', self::STATUS_OK );
			}
		}

		if ( class_exists( 'Imagint_Theme_Builder' ) ) {
			$counts = wp_count_posts( Imagint_Theme_Builder::CPT );
			$rows[] = self::row(
				__( 'Theme Builder templates', 'elementor-addon' ),
				sprintf(
					/* translators: 1: published templates, 2: draft templates */
					__( '%1$d published, %2$d draft', 'elementor-addon' ),
					isset( $counts->publish ) ? (int) $counts->publish : 0,
					isset( $counts->draft ) ? (int) $counts->draft : 0
				)
			);
		}

		foreach ( self::animation_rows() as $row ) {
			$rows[] = $row;
		}

		$settings = Admin_Menu::get_settings();
		$rows[]   = self::row(
			__( 'Google Maps API key', 'elementor-addon' ),
			! empty( $settings['google_maps_api_key'] ) ? __( 'Set', 'elementor-addon' ) : __( 'Not set (OpenStreetMap is used)', 'elementor-addon' )
		);

		return $rows;
	}

	/**
	 * Pages with many animated elements (Magic Scroll, Stagger, Animated Gradient), from the saved
	 * animation audit. Never starts a scan.
	 *
	 * @return array[] Rows.
	 */
	private static function animation_rows() {
		if ( ! class_exists( 'Imagint_Animation_Audit' ) ) {
			return array();
		}

		$title = __( 'Animated elements per page', 'elementor-addon' );
		$saved = Imagint_Animation_Audit::get();
		if ( null === $saved ) {
			return array( self::row( $title, __( 'Not scanned yet', 'elementor-addon' ), self::STATUS_INFO, __( 'Run a scan from the Widgets screen to count them.', 'elementor-addon' ) ) );
		}

		$limits  = Imagint_Animation_Audit::limits();
		$flagged = Imagint_Animation_Audit::flagged( $saved, $limits );
		$labels  = Imagint_Animation_Audit::labels();

		if ( ! $flagged ) {
			$busiest = $saved['pages'] ? Imagint_Animation_Audit::sorted( $saved['pages'] )[0] : null;
			$value   = $busiest
				? sprintf(
					/* translators: 1: page title, 2: the counts, e.g. "Magic Scroll 4, Stagger 2" */
					__( 'No page has too many. Busiest: %1$s (%2$s)', 'elementor-addon' ),
					$busiest['title'],
					Imagint_Animation_Audit::describe( $busiest )
				)
				: __( 'No page uses them yet', 'elementor-addon' );
			return array( self::row( $title, $value, self::STATUS_OK ) );
		}

		$limit_text = array();
		foreach ( $limits as $key => $limit ) {
			$limit_text[] = $labels[ $key ] . ' ' . $limit;
		}
		$rows   = array();
		$rows[] = self::row(
			$title,
			sprintf(
				/* translators: %d: number of pages */
				_n( '%d page has too many', '%d pages have too many', count( $flagged ) ),
				count( $flagged )
			),
			self::STATUS_WARN,
			sprintf(
				/* translators: %s: the limits, e.g. "Magic Scroll 15, Stagger 25, Gradient 6" */
				__( 'Many animated elements make a page slower, most of all on phones. Aim for fewer than: %s. Open the pages below and switch some off, or turn them off on tablet and mobile.', 'elementor-addon' ),
				implode( ', ', $limit_text )
			)
		);
		foreach ( array_slice( $flagged, 0, 5 ) as $page ) {
			$over   = array();
			foreach ( $page['over'] as $key ) {
				$over[] = $labels[ $key ];
			}
			$rows[] = self::row(
				sprintf( '%s (#%d)', $page['title'], $page['id'] ),
				Imagint_Animation_Audit::describe( $page ),
				self::STATUS_WARN,
				/* translators: %s: effect names, e.g. "Magic Scroll, Gradient" */
				sprintf( __( 'Too many: %s.', 'elementor-addon' ), implode( ', ', $over ) )
			);
		}
		if ( count( $flagged ) > 5 ) {
			$rows[] = self::row( __( 'More pages over the limit', 'elementor-addon' ), (string) ( count( $flagged ) - 5 ), self::STATUS_INFO );
		}
		return $rows;
	}

	/**
	 * Count of rows per status across the whole report.
	 *
	 * @param array $groups Result of collect().
	 * @return array status => int
	 */
	public static function tally( $groups ) {
		$tally = array(
			self::STATUS_OK    => 0,
			self::STATUS_WARN  => 0,
			self::STATUS_ERROR => 0,
			self::STATUS_INFO  => 0,
		);
		foreach ( $groups as $group ) {
			foreach ( $group['rows'] as $row ) {
				++$tally[ $row['status'] ];
			}
		}
		return $tally;
	}

	/**
	 * The same report as plain text, for pasting into a support message.
	 *
	 * @param array $groups Result of collect().
	 * @return string
	 */
	public static function to_text( $groups ) {
		$labels = array(
			self::STATUS_WARN  => 'WARNING',
			self::STATUS_ERROR => 'ERROR',
		);

		$out = '### Imagint Addons system status ###' . "\n";
		$out .= 'Site: ' . home_url() . "\n";
		$out .= 'Generated: ' . gmdate( 'Y-m-d H:i' ) . " UTC\n";

		foreach ( $groups as $group ) {
			$out .= "\n== " . $group['title'] . " ==\n";
			foreach ( $group['rows'] as $row ) {
				$out .= $row['label'] . ': ' . $row['value'];
				if ( isset( $labels[ $row['status'] ] ) ) {
					$out .= ' [' . $labels[ $row['status'] ] . ( '' !== $row['note'] ? ': ' . $row['note'] : '' ) . ']';
				}
				$out .= "\n";
			}
		}

		return $out;
	}
}
