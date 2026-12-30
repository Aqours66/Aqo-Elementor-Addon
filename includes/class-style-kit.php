<?php
/**
 * Style Kit
 *
 * One place (Imagint Addons > Settings > Style kit) for the colours, the corner
 * radius and the shadow of the Imagint shop widgets. Whatever is filled in is
 * printed once as CSS variables on :root:
 *
 *   --imagint-primary        buttons and the main accent
 *   --imagint-primary-hover  the same, a little darker (worked out here)
 *   --imagint-on-primary     text on a primary button (worked out here unless chosen)
 *   --imagint-text           text colour
 *   --imagint-surface        card and panel background
 *   --imagint-border         lines around cards
 *   --imagint-accent         badges, the saved heart, the cart count
 *   --imagint-radius         corner radius of cards and buttons
 *   --imagint-shadow         shadow of cards and panels
 *
 * A widget's own CSS reads each variable with its old value as the fallback, for
 * example var(--imagint-primary, #6a4df0). So an empty kit changes nothing, and a
 * choice made in a widget's Style tab still wins over the kit.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Style_Kit {

	/** Setting key => CSS variable, for the colours. */
	public static function color_fields() {
		return array(
			'sk_primary'    => '--imagint-primary',
			'sk_on_primary' => '--imagint-on-primary',
			'sk_text'       => '--imagint-text',
			'sk_surface'    => '--imagint-surface',
			'sk_border'     => '--imagint-border',
			'sk_accent'     => '--imagint-accent',
		);
	}

	/** Shadow presets: key => CSS. */
	public static function shadows() {
		return array(
			'none'   => 'none',
			'soft'   => '0 2px 8px rgba(15, 23, 42, 0.08)',
			'medium' => '0 8px 24px rgba(15, 23, 42, 0.12)',
			'strong' => '0 16px 40px rgba(15, 23, 42, 0.2)',
		);
	}

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'print_css' ), 5 );
	}

	/** Darken a #rrggbb colour. $amount is 0 to 1. */
	public static function darken( $hex, $amount = 0.12 ) {
		$rgb = self::rgb( $hex );
		if ( ! $rgb ) {
			return $hex;
		}
		$out = '#';
		foreach ( $rgb as $c ) {
			$out .= str_pad( dechex( (int) round( $c * ( 1 - $amount ) ) ), 2, '0', STR_PAD_LEFT );
		}
		return $out;
	}

	/** White or near-black, whichever reads better on this background. */
	public static function contrast( $hex ) {
		$rgb = self::rgb( $hex );
		if ( ! $rgb ) {
			return '#ffffff';
		}
		$lum = ( 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2] ) / 255;
		return $lum > 0.6 ? '#111827' : '#ffffff';
	}

	/** @return int[]|null red, green, blue */
	private static function rgb( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
			return null;
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	/**
	 * The variables to print: only what was filled in.
	 *
	 * @param array|null $settings Saved settings (defaults to the plugin's).
	 * @return array variable => value
	 */
	public static function vars( $settings = null ) {
		if ( null === $settings ) {
			$settings = class_exists( 'Admin_Menu' ) ? Admin_Menu::get_settings() : array();
		}
		$vars = array();

		foreach ( self::color_fields() as $key => $var ) {
			$c = isset( $settings[ $key ] ) ? sanitize_hex_color( (string) $settings[ $key ] ) : '';
			if ( $c ) {
				$vars[ $var ] = $c;
			}
		}

		if ( isset( $vars['--imagint-primary'] ) ) {
			$vars['--imagint-primary-hover'] = self::darken( $vars['--imagint-primary'] );
			if ( ! isset( $vars['--imagint-on-primary'] ) ) {
				$vars['--imagint-on-primary'] = self::contrast( $vars['--imagint-primary'] );
			}
		}

		if ( isset( $settings['sk_radius'] ) && '' !== (string) $settings['sk_radius'] && is_numeric( $settings['sk_radius'] ) ) {
			$vars['--imagint-radius'] = max( 0, min( 40, (int) $settings['sk_radius'] ) ) . 'px';
		}

		$shadows = self::shadows();
		if ( isset( $settings['sk_shadow'] ) && isset( $shadows[ $settings['sk_shadow'] ] ) ) {
			$vars['--imagint-shadow'] = $shadows[ $settings['sk_shadow'] ];
		}

		return $vars;
	}

	/** The :root rule, or '' when the kit is empty. */
	public static function css( $settings = null ) {
		$vars = self::vars( $settings );
		if ( ! $vars ) {
			return '';
		}
		$decl = '';
		foreach ( $vars as $name => $value ) {
			$decl .= $name . ':' . $value . ';';
		}
		return ':root{' . $decl . '}';
	}

	public static function print_css() {
		$css = self::css();
		if ( '' !== $css ) {
			echo '<style id="imagint-style-kit">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colours are validated hex, the rest are fixed values.
		}
	}
}
