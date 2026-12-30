<?php
/**
 * Test bootstrap: no WordPress needed.
 *
 * Provides just enough of WordPress for the classes under test, controlled through
 * the global $eaa_stub array (reset it in each test's setUp()).
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'ELEMENTOR_ADDON_VERSION', '1.91.0' );
define( 'ELEMENTOR_ADDON_MIN_ELEMENTOR', '3.5.0' );
define( 'MB_IN_BYTES', 1048576 );

$GLOBALS['wp_version'] = '6.8';

require_once dirname( __DIR__, 2 ) . '/includes/class-client-ip.php';

function eaa_stub_reset() {
	$GLOBALS['eaa_stub'] = array(
		'options'    => array(),
		'widgets'    => array(
			'alpha-widget' => array( 'title' => 'Alpha' ),
			'beta-widget'  => array( 'title' => 'Beta' ),
		),
		'disabled'   => array(),
		'extensions' => array( 'ext-one' => array() ),
		'ext_off'    => array(),
		'settings'   => array( 'google_maps_api_key' => '' ),
		'ssl'        => true,
		'stale'      => false,
	);
}
eaa_stub_reset();

function __( $text ) {
	return $text;
}
function _n( $single, $plural, $n ) {
	return 1 === (int) $n ? $single : $plural;
}
function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['eaa_stub']['options'] ) ? $GLOBALS['eaa_stub']['options'][ $key ] : $default;
}
function wp_convert_hr_to_bytes( $value ) {
	$value = strtolower( trim( (string) $value ) );
	$bytes = (int) $value;
	switch ( substr( $value, -1 ) ) {
		case 'g':
			$bytes *= 1024;
			// no break
		case 'm':
			$bytes *= 1024;
			// no break
		case 'k':
			$bytes *= 1024;
	}
	return $bytes;
}
function size_format( $bytes ) {
	return round( $bytes / MB_IN_BYTES ) . ' MB';
}
function wp_max_upload_size() {
	return 64 * MB_IN_BYTES;
}
function is_multisite() {
	return false;
}
function is_ssl() {
	return $GLOBALS['eaa_stub']['ssl'];
}
function wp_get_theme() {
	return new class() {
		public function get( $key ) {
			return 'Name' === $key ? 'Test Theme' : '1.0';
		}
		public function parent() {
			return false;
		}
	};
}
function human_time_diff( $from, $to = 0 ) {
	return '3 hours';
}
function number_format_i18n( $n ) {
	return (string) $n;
}
function home_url() {
	return 'https://example.test';
}
function wp_count_posts() {
	return (object) array(
		'publish' => 4,
		'draft'   => 1,
	);
}

class WP_Query {
	public $found_posts = 0;
	public function __construct( $args = array() ) {
		$this->found_posts = isset( $GLOBALS['eaa_stub']['failed_submissions'] ) ? $GLOBALS['eaa_stub']['failed_submissions'] : 0;
	}
}

class Widget_Usage {
	const OPTION = 'elementor_addon_widget_usage';
	public static function is_stale() {
		return $GLOBALS['eaa_stub']['stale'];
	}
}

class Admin_Menu {
	const OPTION_DISABLED_WIDGETS    = 'elementor_addon_disabled_widgets';
	const OPTION_DISABLED_EXTENSIONS = 'elementor_addon_disabled_extensions';
	const OPTION_SETTINGS            = 'elementor_addon_settings';
	const MENU_SLUG                  = 'elementor-addon';

	public static function is_widget_enabled( $slug ) {
		return ! in_array( $slug, $GLOBALS['eaa_stub']['disabled'], true );
	}
	public static function is_extension_enabled( $slug ) {
		return ! in_array( $slug, $GLOBALS['eaa_stub']['ext_off'], true );
	}
	public static function preloader_styles() {
		return array( 'spinner' => 'Spinner', 'dots' => 'Dots', 'bar' => 'Bar', 'pulse' => 'Pulse', 'counter' => 'Counter' );
	}
	public static function preloader_exits() {
		return array( 'fade' => 'Fade', 'slide' => 'Slide', 'curtain' => 'Curtain' );
	}
	public static function widgets_meta() {
		return $GLOBALS['eaa_stub']['widgets'];
	}
	public static function get_disabled_widgets() {
		// Like the real one: what was saved with update_option() wins over the test's starting value.
		$o = $GLOBALS['eaa_stub']['options'];
		return array_key_exists( self::OPTION_DISABLED_WIDGETS, $o ) ? $o[ self::OPTION_DISABLED_WIDGETS ] : $GLOBALS['eaa_stub']['disabled'];
	}
	public static function extensions_meta() {
		return $GLOBALS['eaa_stub']['extensions'];
	}
	public static function get_disabled_extensions() {
		$o = $GLOBALS['eaa_stub']['options'];
		return array_key_exists( self::OPTION_DISABLED_EXTENSIONS, $o ) ? $o[ self::OPTION_DISABLED_EXTENSIONS ] : $GLOBALS['eaa_stub']['ext_off'];
	}
	public static function get_settings() {
		$o = $GLOBALS['eaa_stub']['options'];
		return array_key_exists( self::OPTION_SETTINGS, $o ) ? $o[ self::OPTION_SETTINGS ] : $GLOBALS['eaa_stub']['settings'];
	}
}

// A small stand-in for the Form handler, for the System Status checks. It is created only when something asks for
// the class (class_exists() and the constants do), so a test that loads the real class-form-handler.php
// (FormLogicTest) can declare it without a clash.
spl_autoload_register(
	function ( $class ) {
		if ( 'Imagint_Form_Handler' === $class ) {
			class Imagint_Form_Handler {
				const CPT          = 'imagint_submission';
				const META_PROBLEM = '_imagint_form_problem';
			}
		}
	}
);

require_once dirname( __DIR__, 2 ) . '/includes/class-system-status.php';
