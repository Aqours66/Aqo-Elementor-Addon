<?php
/**
 * Performance report (System Status > Performance)
 *
 * For every widget: how many pages use it (from the saved Widget_Usage scan) and
 * which script and style files it loads, with their sizes.
 *
 * A view on top of existing data, kept deliberately light:
 *  - Read-only. It never starts a usage scan and writes nothing; the page offers
 *    a Rescan button for that, same as the Widgets screen.
 *  - It reads the saved scan, so the "pages" numbers are as old as that scan.
 *  - File sizes are what is stored on disk (the .min file when one is served),
 *    before the server compresses them.
 *
 * What a widget "loads" is whatever its get_script_depends() and
 * get_style_depends() return, plus the files those depend on. Files a widget
 * enqueues by hand while rendering (a few WooCommerce ones) are not known in
 * advance and are not listed.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Performance_Report {

	/** Listed by the widget itself. */
	const VIA_OWN = 'own';

	/** Pulled in because another file needs it (for example GSAP under ScrollTrigger). */
	const VIA_DEPENDENCY = 'dependency';

	/** Fetched later by the widget's script, only when the widget is near the screen. */
	const VIA_ON_DEMAND = 'on_demand';

	/** Row states. */
	const STATE_ON  = 'on';
	const STATE_OFF = 'off';

	/**
	 * The report for this site.
	 *
	 * @return array See build(); plus 'stale' (bool): pages changed since the scan.
	 */
	public static function collect() {
		$report = self::build(
			Admin_Menu::widgets_meta(),
			Admin_Menu::get_disabled_widgets(),
			get_option( Widget_Usage::OPTION, null ),
			Assets_Loader::registry(),
			array( __CLASS__, 'declared_handles' ),
			array( __CLASS__, 'locate' )
		);

		$report['stale'] = $report['scanned'] && Widget_Usage::is_stale();

		return $report;
	}

	/**
	 * Build the report from its inputs. Public so tests can feed it fakes.
	 *
	 * @param array         $widgets  Slug => array( 'title' => ... ) (Admin_Menu::widgets_meta()).
	 * @param array         $disabled Slugs switched off.
	 * @param mixed         $usage    The saved Widget_Usage option, or anything else when never scanned.
	 * @param array         $registry Assets_Loader::registry().
	 * @param callable      $declared Slug => array( 'scripts' => handles, 'styles' => handles ),
	 *                                or null when the widget is not registered with Elementor.
	 * @param callable      $locate   Plugin-relative src => array( 'file' => served path, 'bytes' => int|null ).
	 * @return array {
	 *     @type bool  $scanned Whether a saved usage scan exists.
	 *     @type int   $time    Unix time of that scan (0 when none).
	 *     @type array $rows    One row per widget, heaviest-used first. Each row:
	 *                          slug, title, state (STATE_*), pages (int, null when never scanned),
	 *                          scripts[], styles[] (assets: handle, file, bytes, via),
	 *                          external[] (handles the widget names that are not this plugin's),
	 *                          bytes (files loaded with the widget), on_demand_bytes (loaded later).
	 * }
	 */
	public static function build( array $widgets, array $disabled, $usage, array $registry, $declared, $locate ) {
		$scanned = is_array( $usage ) && isset( $usage['data'] ) && is_array( $usage['data'] );
		$rows    = array();

		foreach ( $widgets as $slug => $meta ) {
			$handles = in_array( $slug, $disabled, true ) ? null : call_user_func( $declared, $slug );

			$row = array(
				'slug'            => $slug,
				'title'           => isset( $meta['title'] ) ? (string) $meta['title'] : (string) $slug,
				'state'           => is_array( $handles ) ? self::STATE_ON : self::STATE_OFF,
				'pages'           => null,
				'scripts'         => array(),
				'styles'          => array(),
				'external'        => array(),
				'bytes'           => 0,
				'on_demand_bytes' => 0,
			);

			if ( $scanned ) {
				$row['pages'] = isset( $usage['data'][ $slug ]['count'] ) ? (int) $usage['data'][ $slug ]['count'] : 0;
			}

			// A widget that is switched off (or not registered) loads nothing.
			if ( is_array( $handles ) ) {
				$scripts = self::resolve( 'scripts', isset( $handles['scripts'] ) ? (array) $handles['scripts'] : array(), $registry, $locate );
				$styles  = self::resolve( 'styles', isset( $handles['styles'] ) ? (array) $handles['styles'] : array(), $registry, $locate );

				$row['scripts']  = $scripts['assets'];
				$row['styles']   = $styles['assets'];
				$row['external'] = array_values( array_unique( array_merge( $scripts['external'], $styles['external'] ) ) );

				foreach ( array_merge( $row['scripts'], $row['styles'] ) as $asset ) {
					if ( self::VIA_ON_DEMAND === $asset['via'] ) {
						$row['on_demand_bytes'] += (int) $asset['bytes'];
					} else {
						$row['bytes'] += (int) $asset['bytes'];
					}
				}
			}

			$rows[] = $row;
		}

		usort(
			$rows,
			function ( $a, $b ) use ( $scanned ) {
				if ( $scanned && $a['pages'] !== $b['pages'] ) {
					return $b['pages'] <=> $a['pages'];
				}
				if ( $a['bytes'] !== $b['bytes'] ) {
					return $b['bytes'] <=> $a['bytes'];
				}
				return strcasecmp( $a['title'], $b['title'] ) ?: strcmp( $a['slug'], $b['slug'] );
			}
		);

		return array(
			'scanned' => $scanned,
			'time'    => ( $scanned && isset( $usage['time'] ) ) ? (int) $usage['time'] : 0,
			'rows'    => $rows,
		);
	}

	/**
	 * Follow a widget's declared handles to the files they mean.
	 *
	 * Walks the dependency chain inside this plugin's own registry (a file listed
	 * once, however many routes lead to it) and adds the libraries a script fetches
	 * on demand. Handles that are not this plugin's (jQuery, Elementor, WooCommerce)
	 * have no size here; only the ones the widget names itself are reported.
	 *
	 * @param string   $kind     'scripts' or 'styles'.
	 * @param string[] $declared Handles the widget lists.
	 * @param array    $registry Assets_Loader::registry().
	 * @param callable $locate   See build().
	 * @return array array( 'assets' => asset[], 'external' => string[] )
	 */
	private static function resolve( $kind, array $declared, array $registry, $locate ) {
		$known    = isset( $registry[ $kind ] ) ? $registry[ $kind ] : array();
		$assets   = array();
		$external = array();
		$seen     = array();
		$queue    = array();

		foreach ( $declared as $handle ) {
			$queue[] = array( (string) $handle, self::VIA_OWN );
		}

		// Breadth first, so a handle the widget lists itself is never relabelled as a dependency.
		while ( $queue ) {
			list( $handle, $via ) = array_shift( $queue );

			if ( '' === $handle || isset( $seen[ $handle ] ) ) {
				continue;
			}
			$seen[ $handle ] = true;

			if ( ! isset( $known[ $handle ] ) ) {
				if ( self::VIA_OWN === $via ) {
					$external[] = $handle;
				}
				continue;
			}

			$config = $known[ $handle ];
			$file   = call_user_func( $locate, isset( $config['src'] ) ? (string) $config['src'] : '' );

			$assets[] = array(
				'handle' => $handle,
				'file'   => $file['file'],
				'bytes'  => $file['bytes'],
				'via'    => $via,
			);

			// What this file needs inherits "later" from it: a library fetched on demand
			// brings its own needs on demand too.
			$child_via = ( self::VIA_ON_DEMAND === $via ) ? self::VIA_ON_DEMAND : self::VIA_DEPENDENCY;

			foreach ( isset( $config['deps'] ) ? (array) $config['deps'] : array() as $dep ) {
				$queue[] = array( (string) $dep, $child_via );
			}

			if ( 'scripts' === $kind && ! empty( $registry['on_demand'][ $handle ] ) ) {
				foreach ( (array) $registry['on_demand'][ $handle ] as $vendor ) {
					$queue[] = array( (string) $vendor, self::VIA_ON_DEMAND );
				}
			}
		}

		return array(
			'assets'   => $assets,
			'external' => $external,
		);
	}

	/**
	 * The script and style handles a widget asks for, read from the live widget.
	 *
	 * Asked of the widget itself (not read from its file) because some lists are
	 * built at run time, for example the Add to Cart widget adds the swatch files
	 * only when swatches are switched on.
	 *
	 * @param string $slug Widget slug, e.g. "timeline-widget".
	 * @return array|null array( 'scripts' => string[], 'styles' => string[] ), or null when
	 *                    Elementor does not have the widget (it is off, or its shop feature is).
	 */
	public static function declared_handles( $slug ) {
		if ( ! class_exists( '\\Elementor\\Plugin' ) || empty( \Elementor\Plugin::$instance->widgets_manager ) ) {
			return null;
		}

		$type = Widget_Usage::widget_type( $slug );
		if ( '' === $type ) {
			return null;
		}

		$widget = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $type );
		if ( ! $widget ) {
			return null;
		}

		return array(
			'scripts' => self::strings( $widget->get_script_depends() ),
			'styles'  => self::strings( $widget->get_style_depends() ),
		);
	}

	/**
	 * The file that is served for a plugin-relative path, and its size on disk.
	 *
	 * @param string $src Path from the registry, e.g. "assets/timeline/timeline.css".
	 * @return array array( 'file' => string, 'bytes' => int|null ). bytes is null for a
	 *               remote file or one that cannot be read.
	 */
	public static function locate( $src ) {
		if ( '' === $src || 0 === strpos( $src, 'http' ) ) {
			return array(
				'file'  => $src,
				'bytes' => null,
			);
		}

		$file = Assets_Loader::src( $src );
		$path = ELEMENTOR_ADDON_PATH . $file;

		return array(
			'file'  => $file,
			'bytes' => is_readable( $path ) ? (int) filesize( $path ) : null,
		);
	}

	/**
	 * Split the rows of a scanned report into what the page shows.
	 *
	 * @param array $report Result of collect() / build().
	 * @return array {
	 *     @type array $used  Rows on at least one page (a switched-off widget that pages still use is here too).
	 *     @type array $idle  Rows that are on but used nowhere. They load nothing.
	 *     @type int   $off   Switched-off widgets that no page uses (not listed).
	 * }
	 */
	public static function groups( array $report ) {
		$groups = array(
			'used' => array(),
			'idle' => array(),
			'off'  => 0,
		);

		foreach ( $report['rows'] as $row ) {
			if ( null !== $row['pages'] && $row['pages'] > 0 ) {
				$groups['used'][] = $row;
			} elseif ( self::STATE_ON === $row['state'] ) {
				$groups['idle'][] = $row;
			} else {
				++$groups['off'];
			}
		}

		return $groups;
	}

	/**
	 * The row that loads the most with it (files fetched later do not count).
	 *
	 * @param array $rows Rows from groups()['used'].
	 * @return array|null The first row with the highest size, or null when none loads anything.
	 */
	public static function heaviest( array $rows ) {
		$best = null;

		foreach ( $rows as $row ) {
			if ( $row['bytes'] > 0 && ( null === $best || $row['bytes'] > $best['bytes'] ) ) {
				$best = $row;
			}
		}

		return $best;
	}

	/**
	 * Cast to a clean list of non-empty strings.
	 *
	 * @param mixed $list Whatever a widget returned.
	 * @return string[]
	 */
	private static function strings( $list ) {
		$out = array();
		foreach ( (array) $list as $item ) {
			if ( is_scalar( $item ) && '' !== (string) $item ) {
				$out[] = (string) $item;
			}
		}
		return $out;
	}
}
