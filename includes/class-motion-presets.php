<?php
/**
 * Animation presets and copy / paste for Stagger, Hover Effects and Animated Gradient.
 *
 * Presets live in one option, so every page on the site sees the same list. Copy / paste
 * uses a small JSON text, which also works from one site to another. The editor side is
 * assets/motion-presets/motion-presets.js.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Motion_Presets {

	const OPTION      = 'imagint_motion_presets';
	const NONCE       = 'imagint_motion_presets';
	const MAX_PRESETS = 100;

	/** Preset type => the control name prefix it is allowed to store. */
	const TYPES = array(
		'stagger'  => 'imagint_isg_',
		'hover'    => 'imagint_hfx_',
		'gradient' => 'imagint_iag_',
	);

	public static function init() {
		add_action( 'wp_ajax_imagint_preset_save', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_imagint_preset_delete', array( __CLASS__, 'ajax_delete' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'enqueue_editor' ) );
	}

	/** Puts the preset box at the top of an extension's section. */
	public static function add_control( $element, $type ) {
		$element->add_control(
			self::TYPES[ $type ] . 'presets',
			array(
				'type'        => \Elementor\Controls_Manager::RAW_HTML,
				'raw'         => '<div class="imagint-presets" data-type="' . esc_attr( $type ) . '"></div>',
				'render_type' => 'none',
			)
		);
	}

	public static function all() {
		$list = get_option( self::OPTION, array() );
		return is_array( $list ) ? array_values( $list ) : array();
	}

	private static function clean_value( $value, $depth = 0 ) {
		if ( is_array( $value ) ) {
			if ( $depth > 1 ) {
				return array();
			}
			$out = array();
			foreach ( $value as $k => $v ) {
				$out[ preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $k ) ] = self::clean_value( $v, $depth + 1 );
			}
			return $out;
		}
		if ( is_int( $value ) || is_float( $value ) || is_bool( $value ) ) {
			return $value;
		}
		return substr( sanitize_text_field( (string) $value ), 0, 300 );
	}

	/** Keeps only the control names that belong to this preset type. */
	public static function clean_settings( $type, $settings ) {
		$out = array();
		if ( ! isset( self::TYPES[ $type ] ) || ! is_array( $settings ) ) {
			return $out;
		}
		foreach ( $settings as $key => $value ) {
			$key = (string) $key;
			if ( 0 === strpos( $key, self::TYPES[ $type ] ) && preg_match( '/^[a-z0-9_]+$/', $key ) ) {
				$out[ $key ] = self::clean_value( $value );
			}
		}
		return $out;
	}

	/**
	 * Adds a preset, or replaces the one with the same type and name.
	 *
	 * @return array|null The new list, or null when the input is not usable.
	 */
	public static function upsert( array $list, $type, $name, $settings, $globals ) {
		$name     = trim( substr( sanitize_text_field( (string) $name ), 0, 60 ) );
		$settings = self::clean_settings( $type, $settings );
		if ( '' === $name || ! $settings ) {
			return null;
		}
		$preset = array(
			'id'       => substr( md5( $type . '|' . strtolower( $name ) ), 0, 12 ),
			'type'     => $type,
			'name'     => $name,
			'settings' => $settings,
			'globals'  => self::clean_settings( $type, $globals ),
		);
		foreach ( $list as $i => $old ) {
			if ( isset( $old['id'] ) && $old['id'] === $preset['id'] ) {
				$list[ $i ] = $preset;
				return $list;
			}
		}
		if ( count( $list ) >= self::MAX_PRESETS ) {
			return null;
		}
		$list[] = $preset;
		return $list;
	}

	private static function check_request() {
		check_ajax_referer( self::NONCE, 'nonce' );
		// Presets are shared by the whole site, so changing them needs Editor rights.
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_send_json_error( __( 'You are not allowed to change presets.', 'elementor-addon' ), 403 );
		}
	}

	private static function posted_json( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in check_request(), cleaned in clean_settings().
		$data = isset( $_POST[ $key ] ) ? json_decode( wp_unslash( $_POST[ $key ] ), true ) : array();
		return is_array( $data ) ? $data : array();
	}

	public static function ajax_save() {
		self::check_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		// phpcs:enable
		$list = self::upsert( self::all(), $type, $name, self::posted_json( 'settings' ), self::posted_json( 'globals' ) );
		if ( null === $list ) {
			wp_send_json_error( __( 'Could not save. Give the preset a name, and keep to 100 presets.', 'elementor-addon' ) );
		}
		update_option( self::OPTION, $list, false );
		wp_send_json_success( $list );
	}

	public static function ajax_delete() {
		self::check_request();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id   = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$list = array_values(
			array_filter(
				self::all(),
				function ( $preset ) use ( $id ) {
					return ! isset( $preset['id'] ) || $preset['id'] !== $id;
				}
			)
		);
		update_option( self::OPTION, $list, false );
		wp_send_json_success( $list );
	}

	public static function enqueue_editor() {
		$js  = 'assets/motion-presets/motion-presets.js';
		$css = 'assets/motion-presets/motion-presets.css';
		wp_enqueue_style( 'imagint-motion-presets', Assets_Loader::url( $css ), array(), Assets_Loader::version( $css ) );
		wp_enqueue_script( 'imagint-motion-presets', Assets_Loader::url( $js ), array( 'jquery' ), Assets_Loader::version( $js ), true );
		wp_localize_script(
			'imagint-motion-presets',
			'imagintPresets',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( self::NONCE ),
				'canManage' => current_user_can( 'edit_pages' ),
				'presets'   => self::all(),
				'i18n'      => array(
					'choose'   => __( 'Choose a preset', 'elementor-addon' ),
					'apply'    => __( 'Apply', 'elementor-addon' ),
					'remove'   => __( 'Delete', 'elementor-addon' ),
					'confirm'  => __( 'Click again to delete', 'elementor-addon' ),
					'name'     => __( 'New preset name', 'elementor-addon' ),
					'save'     => __( 'Save', 'elementor-addon' ),
					'copy'     => __( 'Copy', 'elementor-addon' ),
					'paste'    => __( 'Paste', 'elementor-addon' ),
					'pasteBox' => __( 'Paste the copied text here', 'elementor-addon' ),
					'applied'  => __( 'Applied.', 'elementor-addon' ),
					'copied'   => __( 'Copied.', 'elementor-addon' ),
					'copyHand' => __( 'Press Ctrl+C / Cmd+C to copy the text.', 'elementor-addon' ),
					'saved'    => __( 'Saved.', 'elementor-addon' ),
					'deleted'  => __( 'Deleted.', 'elementor-addon' ),
					'bad'      => __( 'That text is not a setup for this section.', 'elementor-addon' ),
					'failed'   => __( 'Something went wrong. Reload the editor and try again.', 'elementor-addon' ),
				),
			)
		);
	}
}
