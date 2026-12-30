<?php
/**
 * Hello Elementor colours every <button> pink (#c36), and fills it pink on hover
 * and focus. That rule is stronger than a widget's own single-class style, so it
 * shows through on widget and feature buttons. This serves the theme's own
 * stylesheet with only the pink button colours taken out. The theme files are
 * not edited, so theme updates keep working.
 *
 * Turn off with: add_filter( 'imagint_remove_hello_button_colors', '__return_false' );
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Hello_Compat {

	const HANDLE = 'hello-elementor';

	public static function init() {
		// Late, so the theme has already enqueued its stylesheet.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'replace_theme_css' ), 100 );
	}

	/**
	 * Swap the theme's linked stylesheet for the cleaned copy, printed inline
	 * in the same place. Anything unexpected leaves the theme as it was.
	 */
	public static function replace_theme_css() {
		if ( ! apply_filters( 'imagint_remove_hello_button_colors', true ) || ! wp_style_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}

		$style = wp_styles()->registered[ self::HANDLE ];
		$base  = get_template_directory_uri() . '/';
		if ( ! is_string( $style->src ) || 0 !== strpos( $style->src, $base ) ) {
			return;
		}

		$file = get_template_directory() . '/' . strtok( substr( $style->src, strlen( $base ) ), '?' );
		if ( ! is_readable( $file ) ) {
			return;
		}

		$css   = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$clean = self::strip_button_pink( $css );

		// Nothing to remove, or relative url()s that would break inline: keep the file.
		if ( $clean === $css || false !== stripos( $clean, 'url(' ) ) {
			return;
		}

		$style->src = false;
		wp_add_inline_style( self::HANDLE, $clean );
	}

	/**
	 * Remove the pink from rules that target buttons. Links and everything else
	 * in the stylesheet are left alone.
	 *
	 * @param string $css Theme stylesheet.
	 * @return string
	 */
	public static function strip_button_pink( $css ) {
		$pink = '#(?:c36|cc3366)(?![0-9a-f])';

		$out = preg_replace_callback(
			'/([^{}]+)\{([^{}]*)\}/',
			static function ( $rule ) use ( $pink ) {
				list( $all, $selector, $body ) = $rule;
				if ( ! preg_match( '/(^|[\s,>}])button\b|\[type=["\']?(button|submit|reset)/i', $selector ) || ! preg_match( "/$pink/i", $body ) ) {
					return $all;
				}
				// The hover / focus fill goes, together with the white text made for it.
				if ( preg_match( "/background(-color)?\s*:\s*$pink/i", $body ) ) {
					$body = preg_replace( "/(?<![-\w])(background(-color)?\s*:\s*$pink|color\s*:\s*#f{3}(f{3})?)\s*(!important)?\s*(;|$)/i", '', $body );
				}
				// Resting pink text and border follow the surrounding text colour.
				$body = preg_replace( "/(?<![-\w])color\s*:\s*$pink/i", 'color:inherit', $body );
				$body = preg_replace( "/$pink/i", 'currentColor', $body );
				return $selector . '{' . $body . '}';
			},
			$css
		);

		return null === $out ? $css : $out;
	}
}
