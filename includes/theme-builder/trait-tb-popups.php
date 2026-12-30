<?php
/**
 * Theme Builder: popups (front end)
 *
 * Popup defaults, sanitizing, settings, display rules, markup, view/click counters and the popup scripts/styles.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_TB_Popups {

	/* ---------------------------------------------------------------
	 * Popups
	 * ------------------------------------------------------------- */

	/** Triggers a popup can open on. */
	public static function popup_triggers() {
		return array(
			'load'     => __( 'After the page loads', 'elementor-addon' ),
			'scroll'   => __( 'After scrolling down', 'elementor-addon' ),
			'exit'     => __( 'Exit intent (desktop only)', 'elementor-addon' ),
			'inactive' => __( 'After the visitor is inactive', 'elementor-addon' ),
			'visible'  => __( 'When an element scrolls into view', 'elementor-addon' ),
			'click'    => __( 'Only when a link or button opens it', 'elementor-addon' ),
		);
	}

	/** Default settings of a popup. */
	public static function popup_defaults() {
		return array(
			'trigger'         => 'load',
			'delay'           => 3,
			'scroll'          => 50,
			'inactive'        => 30,
			'selector'        => '',
			'view_selector'   => '',
			'min_views'       => 0,
			'url_param'       => '',
			'referrer'        => '',
			'stats'           => 1,
			'freq'            => 'days',
			'days'            => 7,
			'devices'         => array( 'desktop', 'tablet', 'mobile' ),
			'users'           => 'all',
			'start'           => '',
			'end'             => '',
			'position'        => 'center',
			'width'           => 600,
			'width_unit'      => 'px',
			'anim'            => 'zoom',
			'anim_ms'         => 300,
			'bg'              => '#ffffff',
			'radius'          => 8,
			'padding'         => 0,
			'shadow'          => 1,
			'overlay'         => 1,
			'overlay_color'   => '#000000',
			'overlay_opacity' => 60,
			'close_btn'       => 'inside',
			'close_color'     => '#111111',
			'close_bg'        => '#ffffff',
			'close_overlay'   => 1,
			'close_esc'       => 1,
			'lock_scroll'     => 1,
			'autoclose'       => 0,
		);
	}

	/**
	 * Settings a preset may change. Everything else (selectors, URL / referrer rules, pages viewed,
	 * devices, visitors, schedule, statistics) belongs to the page and the campaign, so a preset leaves it alone.
	 */
	public static function popup_preset_keys() {
		return array(
			'trigger', 'delay', 'scroll', 'inactive', 'freq', 'days',
			'position', 'width', 'width_unit', 'anim', 'anim_ms', 'bg', 'radius', 'padding', 'shadow',
			'overlay', 'overlay_color', 'overlay_opacity', 'close_btn', 'close_color', 'close_bg',
			'close_overlay', 'close_esc', 'lock_scroll', 'autoclose',
		);
	}

	/**
	 * The preset library: ready-made "when / how often / look / closing" combinations.
	 * Each entry only lists what differs from the defaults.
	 *
	 * @return array<string,array{label:string,desc:string,settings:array}>
	 */
	public static function popup_presets() {
		$presets = array(
			'welcome'   => array(
				'label'    => __( 'Welcome modal', 'elementor-addon' ),
				'desc'     => __( 'Centered box with a dark overlay, 3 seconds after the page loads. Once a week.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'load', 'delay' => 3, 'freq' => 'days', 'days' => 7, 'position' => 'center', 'width' => 600, 'anim' => 'zoom' ),
			),
			'exit'      => array(
				'label'    => __( 'Exit-intent offer', 'elementor-addon' ),
				'desc'     => __( 'Opens when the mouse leaves through the top of the window (desktop). Once per visit.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'exit', 'freq' => 'session', 'position' => 'center', 'width' => 640, 'anim' => 'fade', 'overlay_opacity' => 70 ),
			),
			'scroll'    => array(
				'label'    => __( 'Scroll-depth slide-in', 'elementor-addon' ),
				'desc'     => __( 'Small card in the bottom right corner once 50% of the page is read. No overlay, every 14 days.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'scroll', 'scroll' => 50, 'freq' => 'days', 'days' => 14, 'position' => 'bottom-right', 'width' => 380, 'anim' => 'slide-up', 'overlay' => 0, 'lock_scroll' => 0, 'radius' => 12 ),
			),
			'reader'    => array(
				'label'    => __( 'Reader signup (70% scrolled)', 'elementor-addon' ),
				'desc'     => __( 'Centered box for people who read most of a post, then asks once a month.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'scroll', 'scroll' => 70, 'freq' => 'days', 'days' => 30, 'position' => 'center', 'width' => 560, 'anim' => 'fade', 'overlay_opacity' => 55 ),
			),
			'topbar'    => array(
				'label'    => __( 'Top announcement bar', 'elementor-addon' ),
				'desc'     => __( 'Full-width dark bar sliding down from the top. The page stays usable. Every 3 days.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'load', 'delay' => 1, 'freq' => 'days', 'days' => 3, 'position' => 'top', 'width' => 100, 'width_unit' => '%', 'anim' => 'slide-down', 'overlay' => 0, 'lock_scroll' => 0, 'radius' => 0, 'shadow' => 0, 'padding' => 12, 'bg' => '#111827', 'close_color' => '#ffffff', 'close_bg' => '#374151', 'close_overlay' => 0 ),
			),
			'cookie'    => array(
				'label'    => __( 'Bottom notice bar', 'elementor-addon' ),
				'desc'     => __( 'Full-width bar at the bottom for cookie or policy notices. Shown until it is closed, then never again.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'load', 'delay' => 1, 'freq' => 'once', 'position' => 'bottom', 'width' => 100, 'width_unit' => '%', 'anim' => 'slide-up', 'overlay' => 0, 'lock_scroll' => 0, 'radius' => 0, 'padding' => 16, 'close_overlay' => 0 ),
			),
			'nudge'     => array(
				'label'    => __( 'Inactivity nudge', 'elementor-addon' ),
				'desc'     => __( 'Corner card after 45 seconds without activity. Closes by itself after 20 seconds.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'inactive', 'inactive' => 45, 'freq' => 'session', 'position' => 'bottom-left', 'width' => 360, 'anim' => 'zoom', 'overlay' => 0, 'lock_scroll' => 0, 'radius' => 12, 'autoclose' => 20 ),
			),
			'panel'     => array(
				'label'    => __( 'Side panel (opened by a button)', 'elementor-addon' ),
				'desc'     => __( 'Full-height panel sliding in from the right. For a contact form, cart or filters. Only opens from a link or button.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'click', 'freq' => 'always', 'position' => 'right', 'width' => 420, 'anim' => 'slide-left', 'radius' => 0, 'padding' => 24 ),
			),
			'agegate'   => array(
				'label'    => __( 'Age verification gate', 'elementor-addon' ),
				'desc'     => __( 'Opens at once over a nearly solid overlay with no close button. It cannot be closed with Esc or by clicking outside. It stays until the visitor clicks a button with the class imagint-popup-confirm, then does not return for 30 days.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'load', 'delay' => 0, 'freq' => 'confirm', 'days' => 30, 'position' => 'center', 'width' => 480, 'anim' => 'fade', 'radius' => 12, 'padding' => 32, 'overlay' => 1, 'overlay_color' => '#000000', 'overlay_opacity' => 95, 'close_btn' => 'none', 'close_overlay' => 0, 'close_esc' => 0, 'lock_scroll' => 1 ),
			),
			'lightbox'  => array(
				'label'    => __( 'Video / image lightbox', 'elementor-addon' ),
				'desc'     => __( 'Large black box with a heavy overlay and the close button outside. Only opens from a link or button.', 'elementor-addon' ),
				'settings' => array( 'trigger' => 'click', 'freq' => 'always', 'position' => 'center', 'width' => 900, 'anim' => 'zoom', 'bg' => '#000000', 'radius' => 4, 'overlay_opacity' => 85, 'close_btn' => 'outside' ),
			),
		);

		/**
		 * Filter the popup preset library. Each preset is array( 'label', 'desc', 'settings' => array( key => value ) );
		 * only keys from Imagint_Theme_Builder::popup_preset_keys() are used.
		 */
		return (array) apply_filters( 'imagint_popup_presets', $presets );
	}

	/**
	 * A preset as a complete, cleaned set of the settings it controls (defaults fill the gaps),
	 * ready to be applied to the form.
	 */
	public static function popup_preset_values( array $preset ) {
		$raw = array_merge( self::popup_defaults(), isset( $preset['settings'] ) && is_array( $preset['settings'] ) ? $preset['settings'] : array() );
		$all = self::sanitize_popup( $raw );
		return array_intersect_key( $all, array_flip( self::popup_preset_keys() ) );
	}

	private static function clamp_int( $value, $min, $max, $fallback ) {
		if ( ! is_numeric( $value ) ) {
			return $fallback;
		}
		return max( $min, min( $max, (int) $value ) );
	}

	private static function pick( $value, array $allowed, $fallback ) {
		return is_string( $value ) && in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	private static function clean_datetime( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) ? $value : '';
	}

	/**
	 * Cleans popup settings (from the form or from the database).
	 * Checkbox keys count as ON when present and not empty / 0.
	 */
	private static function sanitize_popup( array $in ) {
		$d = self::popup_defaults();
		$o = array();

		$o['trigger']  = self::pick( isset( $in['trigger'] ) ? $in['trigger'] : '', array_keys( self::popup_triggers() ), $d['trigger'] );
		$o['delay']    = self::clamp_int( isset( $in['delay'] ) ? $in['delay'] : null, 0, 300, $d['delay'] );
		$o['scroll']   = self::clamp_int( isset( $in['scroll'] ) ? $in['scroll'] : null, 1, 100, $d['scroll'] );
		$o['inactive'] = self::clamp_int( isset( $in['inactive'] ) ? $in['inactive'] : null, 1, 3600, $d['inactive'] );
		$o['selector'] = isset( $in['selector'] ) && is_string( $in['selector'] ) ? substr( sanitize_text_field( $in['selector'] ), 0, 200 ) : '';

		$o['view_selector'] = isset( $in['view_selector'] ) && is_string( $in['view_selector'] ) ? substr( sanitize_text_field( $in['view_selector'] ), 0, 200 ) : '';
		$o['min_views']     = self::clamp_int( isset( $in['min_views'] ) ? $in['min_views'] : null, 0, 100, 0 );
		$param              = isset( $in['url_param'] ) && is_string( $in['url_param'] ) ? sanitize_text_field( $in['url_param'] ) : '';
		$o['url_param']     = substr( ltrim( $param, '?& ' ), 0, 100 );
		$ref                = isset( $in['referrer'] ) && is_string( $in['referrer'] ) ? sanitize_text_field( $in['referrer'] ) : '';
		$o['referrer']      = substr( strtolower( preg_replace( '#^https?://#i', '', trim( $ref ) ) ), 0, 100 );
		$o['stats']         = ! empty( $in['stats'] ) ? 1 : 0;

		$o['freq'] = self::pick( isset( $in['freq'] ) ? $in['freq'] : '', array( 'always', 'session', 'days', 'once', 'confirm' ), $d['freq'] );
		$o['days'] = self::clamp_int( isset( $in['days'] ) ? $in['days'] : null, 1, 365, $d['days'] );

		$devices = array();
		if ( isset( $in['devices'] ) && is_array( $in['devices'] ) ) {
			foreach ( $in['devices'] as $dev ) {
				if ( is_string( $dev ) && in_array( $dev, array( 'desktop', 'tablet', 'mobile' ), true ) ) {
					$devices[] = $dev;
				}
			}
		}
		$o['devices'] = $devices ? array_values( array_unique( $devices ) ) : $d['devices'];

		$o['users'] = self::pick( isset( $in['users'] ) ? $in['users'] : '', array( 'all', 'out', 'in' ), $d['users'] );
		$o['start'] = self::clean_datetime( isset( $in['start'] ) ? $in['start'] : '' );
		$o['end']   = self::clean_datetime( isset( $in['end'] ) ? $in['end'] : '' );

		$o['position']   = self::pick( isset( $in['position'] ) ? $in['position'] : '', array( 'center', 'top', 'bottom', 'left', 'right', 'bottom-left', 'bottom-right' ), $d['position'] );
		$o['width_unit'] = self::pick( isset( $in['width_unit'] ) ? $in['width_unit'] : '', array( 'px', '%' ), $d['width_unit'] );
		$o['width']      = self::clamp_int( isset( $in['width'] ) ? $in['width'] : null, 1, '%' === $o['width_unit'] ? 100 : 2400, $d['width'] );
		$o['anim']       = self::pick( isset( $in['anim'] ) ? $in['anim'] : '', array( 'none', 'fade', 'zoom', 'slide-up', 'slide-down', 'slide-left', 'slide-right' ), $d['anim'] );
		$o['anim_ms']    = self::clamp_int( isset( $in['anim_ms'] ) ? $in['anim_ms'] : null, 0, 2000, $d['anim_ms'] );

		$bg         = sanitize_hex_color( isset( $in['bg'] ) && is_string( $in['bg'] ) ? $in['bg'] : '' );
		$o['bg']    = $bg ? $bg : $d['bg'];
		$o['radius']  = self::clamp_int( isset( $in['radius'] ) ? $in['radius'] : null, 0, 100, $d['radius'] );
		$o['padding'] = self::clamp_int( isset( $in['padding'] ) ? $in['padding'] : null, 0, 200, $d['padding'] );
		$o['shadow']  = ! empty( $in['shadow'] ) ? 1 : 0;

		$o['overlay'] = ! empty( $in['overlay'] ) ? 1 : 0;
		$oc           = sanitize_hex_color( isset( $in['overlay_color'] ) && is_string( $in['overlay_color'] ) ? $in['overlay_color'] : '' );
		$o['overlay_color']   = $oc ? $oc : $d['overlay_color'];
		$o['overlay_opacity'] = self::clamp_int( isset( $in['overlay_opacity'] ) ? $in['overlay_opacity'] : null, 0, 100, $d['overlay_opacity'] );

		$o['close_btn'] = self::pick( isset( $in['close_btn'] ) ? $in['close_btn'] : '', array( 'inside', 'outside', 'none' ), $d['close_btn'] );
		$cc             = sanitize_hex_color( isset( $in['close_color'] ) && is_string( $in['close_color'] ) ? $in['close_color'] : '' );
		$cb             = sanitize_hex_color( isset( $in['close_bg'] ) && is_string( $in['close_bg'] ) ? $in['close_bg'] : '' );
		$o['close_color'] = $cc ? $cc : $d['close_color'];
		$o['close_bg']    = $cb ? $cb : $d['close_bg'];

		$o['close_overlay'] = ! empty( $in['close_overlay'] ) ? 1 : 0;
		$o['close_esc']     = ! empty( $in['close_esc'] ) ? 1 : 0;
		$o['lock_scroll']   = ! empty( $in['lock_scroll'] ) ? 1 : 0;
		$o['autoclose']     = self::clamp_int( isset( $in['autoclose'] ) ? $in['autoclose'] : null, 0, 600, $d['autoclose'] );

		return $o;
	}

	/** Settings of one popup (defaults until it has been saved once). */
	public static function popup_settings( $id ) {
		$saved = get_post_meta( (int) $id, self::META_POPUP, true );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return self::popup_defaults();
		}
		// Keys added by a later version fall back to their default (checkboxes are always saved as 0 / 1).
		return self::sanitize_popup( array_merge( self::popup_defaults(), $saved ) );
	}

	/** CSS custom properties of a popup (used by the live popup and by the editor preview). */
	private static function popup_vars( array $s ) {
		$hex = ltrim( $s['overlay_color'], '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		return sprintf(
			'--ip-w:%1$d%2$s;--ip-ms:%3$dms;--ip-overlay:rgba(%4$d,%5$d,%6$d,%7$s);--ip-bg:%8$s;--ip-radius:%9$dpx;--ip-pad:%10$dpx;--ip-close-color:%11$s;--ip-close-bg:%12$s;',
			(int) $s['width'],
			'%' === $s['width_unit'] ? '%' : 'px',
			(int) $s['anim_ms'],
			$r,
			$g,
			$b,
			rtrim( rtrim( number_format( $s['overlay_opacity'] / 100, 2, '.', '' ), '0' ), '.' ) ?: '0',
			$s['bg'],
			(int) $s['radius'],
			(int) $s['padding'],
			$s['close_color'],
			$s['close_bg']
		);
	}

	/** Unix time of a "datetime-local" value in the site's time zone (0 = not set). */
	private static function popup_timestamp( $value ) {
		if ( '' === $value ) {
			return 0;
		}
		try {
			$dt = new DateTime( str_replace( 'T', ' ', $value ), wp_timezone() );
			return (int) $dt->getTimestamp();
		} catch ( \Exception $e ) {
			unset( $e );
			return 0;
		}
	}

	/** True on a page where popups may be printed (a normal front-end page, not an editor). */
	private static function popup_context_ok() {
		if ( ! self::context_ok() || is_customize_preview() ) {
			return false;
		}
		if ( is_singular() && 'elementor_library' === get_post_type( get_queried_object_id() ) ) {
			return false;
		}
		if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance ) ) {
			$el = \Elementor\Plugin::$instance;
			if ( ( isset( $el->preview ) && $el->preview->is_preview_mode() ) || ( isset( $el->editor ) && $el->editor->is_edit_mode() ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Every published popup that applies to the current page (a page can have several).
	 *
	 * @return int[] Post IDs, higher priority first.
	 */
	public static function get_popup_ids() {
		static $cache = null;

		if ( ! self::popup_context_ok() ) {
			return array();
		}
		if ( null !== $cache ) {
			return $cache;
		}

		// No published popup: nothing to look up.
		if ( ! self::has_type( 'popup' ) ) {
			$cache = array();
			return $cache;
		}

		$found = array();
		$posts = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				'meta_key'       => self::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => 'popup', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		foreach ( $posts as $tpl ) {
			if ( 'builder' !== get_post_meta( $tpl->ID, '_elementor_edit_mode', true ) ) {
				continue;
			}
			if ( self::evaluate( get_post_meta( $tpl->ID, self::META_CONDITIONS, true ) ) < 0 ) {
				continue;
			}

			$s = self::popup_settings( $tpl->ID );
			if ( ( 'out' === $s['users'] && is_user_logged_in() ) || ( 'in' === $s['users'] && ! is_user_logged_in() ) ) {
				continue;
			}

			$prio = get_post_meta( $tpl->ID, self::META_PRIORITY, true );
			$found[ (int) $tpl->ID ] = '' === $prio ? 10 : (int) $prio;
		}

		arsort( $found, SORT_NUMERIC ); // Same priority keeps the oldest first (stable for equal values on PHP 8).
		$cache = array_keys( $found );

		return $cache;
	}

	/** The HTML of one popup, ready for the footer ('' when it has no content). */
	private static function popup_markup( $id ) {
		if ( ! class_exists( '\\Elementor\\Plugin' ) ) {
			return '';
		}

		$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id );
		if ( '' === trim( (string) $html ) ) {
			return '';
		}

		$s     = self::popup_settings( $id );
		$title = get_the_title( $id );
		$title = '' !== $title ? $title : __( 'Popup', 'elementor-addon' );

		$config = array(
			'id'           => (int) $id,
			'trigger'      => $s['trigger'],
			'delay'        => (int) $s['delay'],
			'scroll'       => (int) $s['scroll'],
			'inactive'     => (int) $s['inactive'],
			'selector'     => $s['selector'],
			'viewSel'      => $s['view_selector'],
			'minViews'     => (int) $s['min_views'],
			'param'        => $s['url_param'],
			'referrer'     => $s['referrer'],
			'stats'        => $s['stats'] ? esc_url_raw( admin_url( 'admin-ajax.php' ) ) : '',
			'freq'         => $s['freq'],
			'days'         => (int) $s['days'],
			'devices'      => $s['devices'],
			'start'        => self::popup_timestamp( $s['start'] ),
			'end'          => self::popup_timestamp( $s['end'] ),
			'closeOverlay' => (bool) $s['close_overlay'],
			'closeEsc'     => (bool) $s['close_esc'],
			'lock'         => (bool) ( $s['lock_scroll'] && $s['overlay'] ),
			'modal'        => (bool) $s['overlay'],
			'autoclose'    => (int) $s['autoclose'],
			// Saving the popup again starts "show once" / "every N days" over for everyone.
			'v'            => (int) get_post_modified_time( 'U', true, $id ),
		);

		$classes = array(
			'imagint-popup',
			'imagint-popup--pos-' . $s['position'],
			'imagint-popup--anim-' . $s['anim'],
			'imagint-popup--close-' . $s['close_btn'],
		);
		if ( $s['overlay'] ) {
			$classes[] = 'has-overlay';
		}
		if ( $s['shadow'] ) {
			$classes[] = 'has-shadow';
		}

		$close = '<button type="button" class="imagint-popup__close" aria-label="' . esc_attr__( 'Close', 'elementor-addon' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5L5 19" stroke-width="2.6" stroke-linecap="round"/></svg></button>';

		return sprintf(
			'<div class="%1$s" id="imagint-popup-%2$d" role="dialog" aria-modal="%3$s" aria-label="%4$s" data-imagint-popup="%2$d" data-config="%5$s" style="%6$s">%7$s<div class="imagint-popup__box" tabindex="-1">%8$s<div class="imagint-popup__content">%9$s</div></div></div>',
			esc_attr( implode( ' ', $classes ) ),
			(int) $id,
			$s['overlay'] ? 'true' : 'false',
			esc_attr( $title ),
			esc_attr( wp_json_encode( $config ) ),
			esc_attr( self::popup_vars( $s ) ),
			$s['overlay'] ? '<div class="imagint-popup__overlay"></div>' : '',
			'none' === $s['close_btn'] ? '' : $close, // Static markup built above.
			$html // Elementor output, already escaped by the widgets.
		);
	}

	/** Opens and clicks of one popup. */
	public static function popup_stats( $id ) {
		$opens  = (int) get_post_meta( (int) $id, self::META_OPENS, true );
		$clicks = (int) get_post_meta( (int) $id, self::META_CLICKS, true );
		return array(
			'opens'  => $opens,
			'clicks' => $clicks,
			'rate'   => $opens > 0 ? round( $clicks / $opens * 100, 1 ) : 0,
		);
	}

	/**
	 * Is this visitor sending too many stat hits?
	 *
	 * Two fixed-window counters per IP: one across all popups, one for this
	 * popup + event. Over the limit, the hit is dropped (a real visitor sends one
	 * hit per popup per page view, so they never notice). The IP is only used as
	 * a salted hash and only for the length of the window.
	 *
	 * Filters:
	 *  - imagint_popup_stat_ip( string $ip )      the address to throttle on. Behind a proxy / CDN, return the real
	 *                                             client IP here (REMOTE_ADDR is used by default because
	 *                                             X-Forwarded-For can be forged).
	 *  - imagint_popup_stat_limits( array $l )    array( 'window' => 60, 'ip' => 30, 'popup' => 5 ). A limit of 0 turns
	 *                                             that counter off.
	 */
	private static function popup_stat_throttled( $id, $event ) {
		$ip = Imagint_Client_IP::get();
		$ip = (string) apply_filters( 'imagint_popup_stat_ip', $ip );
		if ( '' === $ip ) {
			return false;
		}

		$limits = wp_parse_args(
			(array) apply_filters( 'imagint_popup_stat_limits', array() ),
			array(
				'window' => MINUTE_IN_SECONDS,
				'ip'     => 30,
				'popup'  => 5,
			)
		);
		$window = max( 1, (int) $limits['window'] );
		$hash   = md5( wp_salt() . $ip );
		$now    = time();

		$counters = array(
			'imagint_ps_a_' . $hash                                => (int) $limits['ip'],
			'imagint_ps_p_' . md5( $hash . '|' . $id . '|' . $event ) => (int) $limits['popup'],
		);

		// Check both before counting either, so a dropped hit doesn't use up the other budget.
		$state = array();
		foreach ( $counters as $key => $max ) {
			if ( $max < 1 ) {
				continue;
			}
			$cur = get_transient( $key );
			if ( ! is_array( $cur ) || ! isset( $cur[0], $cur[1] ) || $now - (int) $cur[1] >= $window ) {
				$cur = array( 0, $now );
			}
			if ( (int) $cur[0] >= $max ) {
				return true;
			}
			$state[ $key ] = $cur;
		}

		foreach ( $state as $key => $cur ) {
			// Keep the original window start, so the window is fixed and doesn't stretch with every hit.
			set_transient( $key, array( (int) $cur[0] + 1, (int) $cur[1] ), max( 1, $window - ( $now - (int) $cur[1] ) ) );
		}
		return false;
	}

	/**
	 * Add 1 to a popup counter in a single SQL statement.
	 *
	 * get_post_meta() + update_post_meta() reads the number, adds 1 in PHP and
	 * writes it back, so two visitors at the same moment both write the same
	 * value and one count is lost. `meta_value = meta_value + 1` is done by the
	 * database, so it can't be.
	 */
	private static function popup_stat_increment( $id, $meta_key ) {
		global $wpdb;

		$id = (int) $id;
		for ( $try = 0; $try < 2; $try++ ) {
			$rows = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = %s",
					$id,
					$meta_key
				)
			);
			if ( $rows ) {
				wp_cache_delete( $id, 'post_meta' );
				return;
			}
			// No counter yet: create it. If another request created it first, add_post_meta() refuses and we loop to UPDATE.
			if ( add_post_meta( $id, $meta_key, 1, true ) ) {
				return;
			}
		}
	}

	/** Counts one open or one click inside a popup (sent by popup.js, once per page view). */
	public function ajax_popup_stat() {
		$id    = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public counter, no user data.
		$event = isset( $_POST['e'] ) ? sanitize_key( wp_unslash( $_POST['e'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( ! $id || ! in_array( $event, array( 'open', 'click' ), true ) ) {
			wp_send_json_error( null, 400 );
		}

		// Don't count the people building the popup (previews, testing). The beacon sends the login cookie,
		// so this works for the visitor's own browser. Filter imagint_popup_stat_skip_editors to false to count everyone.
		if ( is_user_logged_in() && current_user_can( 'edit_post', $id ) && apply_filters( 'imagint_popup_stat_skip_editors', true, $id ) ) {
			wp_send_json_success( array( 'skipped' => true ) );
		}

		// Throttle before any database lookups, so floods are cheap to turn away.
		if ( self::popup_stat_throttled( $id, $event ) ) {
			wp_send_json_error( null, 429 );
		}

		if ( self::CPT !== get_post_type( $id )
			|| 'publish' !== get_post_status( $id )
			|| 'popup' !== get_post_meta( $id, self::META_TYPE, true ) ) {
			wp_send_json_error( null, 400 );
		}

		$s = self::popup_settings( $id );
		if ( empty( $s['stats'] ) ) {
			wp_send_json_error( null, 400 );
		}

		self::popup_stat_increment( $id, 'open' === $event ? self::META_OPENS : self::META_CLICKS );
		wp_send_json_success();
	}

	/** Styles and scripts: the popup's own CSS / JS, Elementor's CSS of each popup, Elementor's frontend. */
	public function enqueue_popups() {
		// Designing a popup in the editor: only the preview box needs its styles.
		if ( is_singular( self::CPT ) ) {
			if ( 'popup' === get_post_meta( get_queried_object_id(), self::META_TYPE, true ) ) {
				$this->enqueue_popup_style();
			}
			return;
		}

		$ids = self::get_popup_ids();
		if ( ! $ids ) {
			return;
		}

		foreach ( $ids as $id ) {
			if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
				try {
					\Elementor\Core\Files\CSS\Post::create( $id )->enqueue();
				} catch ( \Throwable $e ) {
					unset( $e );
				}
			}
		}

		// Pages that are not built with Elementor may not load Elementor's own CSS / JS.
		try {
			$frontend = \Elementor\Plugin::$instance->frontend;
			if ( method_exists( $frontend, 'enqueue_styles' ) ) {
				$frontend->enqueue_styles();
			}
			if ( method_exists( $frontend, 'enqueue_scripts' ) ) {
				$frontend->enqueue_scripts();
			}
		} catch ( \Throwable $e ) {
			unset( $e );
		}

		$this->enqueue_popup_style();
		wp_enqueue_script(
			'imagint-popup',
			Assets_Loader::url( 'assets/popup/popup.js' ),
			array(),
			Assets_Loader::version( 'assets/popup/popup.js' ),
			true
		);
	}

	private function enqueue_popup_style() {
		wp_enqueue_style(
			'imagint-popup',
			Assets_Loader::url( 'assets/popup/popup.css' ),
			array(),
			Assets_Loader::version( 'assets/popup/popup.css' )
		);
	}

	public function render_popups() {
		foreach ( self::get_popup_ids() as $id ) {
			echo self::popup_markup( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in popup_markup().
		}
	}

	/** Wrapper attributes for the editor canvas of a popup (same box as on the site). */
	public static function popup_preview_attrs( $id ) {
		$s = self::popup_settings( $id );
		return array(
			'class' => 'imagint-popup-preview' . ( $s['shadow'] ? ' has-shadow' : '' ),
			'style' => self::popup_vars( $s ),
		);
	}
}
