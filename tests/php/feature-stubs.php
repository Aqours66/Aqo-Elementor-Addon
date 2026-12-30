<?php
/**
 * WordPress and Elementor stand-ins for the Page Preloader, REST API, WP-CLI and
 * Admin API tests. Every function is declared only when it does not exist yet, so the file can be
 * loaded by any of those tests (each runs in its own process).
 *
 * State lives in $GLOBALS['eaa_f'] (reset with eaa_f_reset()).
 */

if ( ! defined( 'ELEMENTOR_ADDON_PATH' ) ) {
	define( 'ELEMENTOR_ADDON_PATH', dirname( __DIR__, 2 ) . '/' );
}
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

function eaa_f_reset() {
	eaa_stub_reset();
	$GLOBALS['eaa_f'] = array(
		'filters'    => array(),
		'actions'    => array(),
		'scripts'    => array(),
		'styles'     => array(),
		'inline'     => array(),
		'enqueued'   => array(),
		'routes'     => array(),
		'caps'       => array( 'manage_options' => true ),
		'logged_in'  => true,
		'is_admin'   => false,
		'front_page' => true,
		'transients' => array(),
	);
}
eaa_f_reset();

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}
		public function get_error_code() {
			return $this->code;
		}
		public function get_error_message() {
			return $this->message;
		}
		public function get_error_data() {
			return $this->data;
		}
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( $key, $value ) {
		$GLOBALS['eaa_stub']['options'][ $key ] = $value;
		return true;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value ) {
		return array_key_exists( $hook, $GLOBALS['eaa_f']['filters'] ) ? $GLOBALS['eaa_f']['filters'][ $hook ] : $value;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
		$GLOBALS['eaa_f']['actions'][] = array( $hook, $callback, $priority );
	}
}
if ( ! function_exists( 'add_shortcode' ) ) {
	function add_shortcode( $tag, $callback ) {
		$GLOBALS['eaa_f']['actions'][] = array( 'shortcode:' . $tag, $callback, 10 );
	}
}
if ( ! function_exists( 'shortcode_atts' ) ) {
	function shortcode_atts( $pairs, $atts ) {
		return array_merge( $pairs, is_array( $atts ) ? array_intersect_key( $atts, $pairs ) : array() );
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $v ) {
		return is_string( $v ) ? stripslashes( $v ) : $v;
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $s ) {
		return trim( strip_tags( (string) $s ) );
	}
}
if ( ! function_exists( 'sanitize_hex_color' ) ) {
	function sanitize_hex_color( $color ) {
		return preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', (string) $color ) ? $color : '';
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url, $protocols = null ) {
		return preg_match( '#^https?://[^\s"<>]+$#i', (string) $url ) ? (string) $url : '';
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return esc_url_raw( $url );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES );
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES );
	}
}
if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $s ) {
		return esc_html( $s );
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $flags = 0 ) {
		return json_encode( $data, $flags );
	}
}
if ( ! function_exists( 'wp_hash' ) ) {
	function wp_hash( $s ) {
		return md5( 'salt' . $s );
	}
}
if ( ! function_exists( 'rest_url' ) ) {
	function rest_url( $path = '' ) {
		return 'https://example.test/wp-json/' . ltrim( $path, '/' );
	}
}
if ( ! function_exists( 'is_admin' ) ) {
	function is_admin() {
		return $GLOBALS['eaa_f']['is_admin'];
	}
}
foreach ( array( 'is_customize_preview', 'is_embed', 'is_feed' ) as $eaa_fn ) {
	if ( ! function_exists( $eaa_fn ) ) {
		eval( "function {$eaa_fn}() { return false; }" ); // phpcs:ignore Squiz.PHP.Eval
	}
}
if ( ! function_exists( 'is_front_page' ) ) {
	function is_front_page() {
		return $GLOBALS['eaa_f']['front_page'];
	}
}
if ( ! function_exists( 'is_home' ) ) {
	function is_home() {
		return false;
	}
}
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $cap ) {
		return ! empty( $GLOBALS['eaa_f']['caps'][ $cap ] );
	}
}
if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in() {
		return $GLOBALS['eaa_f']['logged_in'];
	}
}
if ( ! function_exists( 'rest_ensure_response' ) ) {
	function rest_ensure_response( $data ) {
		return $data;
	}
}
if ( ! function_exists( 'register_rest_route' ) ) {
	function register_rest_route( $ns, $route, $args ) {
		$GLOBALS['eaa_f']['routes'][] = array( $ns, $route, $args );
	}
}
if ( ! function_exists( 'wp_list_pluck' ) ) {
	function wp_list_pluck( $list, $field ) {
		return array_column( $list, $field );
	}
}
if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $key ) {
		return isset( $GLOBALS['eaa_f']['transients'][ $key ] ) ? $GLOBALS['eaa_f']['transients'][ $key ] : false;
	}
	function set_transient( $key, $value ) {
		$GLOBALS['eaa_f']['transients'][ $key ] = $value;
		return true;
	}
}

/* ---------------- scripts and styles ---------------- */

if ( ! function_exists( 'wp_register_script' ) ) {
	function wp_register_script( $handle, $src ) {
		$GLOBALS['eaa_f']['scripts'][ $handle ] = $src;
	}
	function wp_enqueue_script( $handle, $src = '' ) {
		if ( '' !== $src ) {
			$GLOBALS['eaa_f']['scripts'][ $handle ] = $src;
		}
		$GLOBALS['eaa_f']['enqueued'][ $handle ] = true;
	}
	function wp_enqueue_style( $handle, $src = '' ) {
		$GLOBALS['eaa_f']['styles'][ $handle ]   = $src;
		$GLOBALS['eaa_f']['enqueued'][ $handle ] = true;
	}
	function wp_script_is( $handle, $list = 'enqueued' ) {
		return 'registered' === $list ? isset( $GLOBALS['eaa_f']['scripts'][ $handle ] ) : ! empty( $GLOBALS['eaa_f']['enqueued'][ $handle ] );
	}
	function wp_add_inline_script( $handle, $code, $position = 'after' ) {
		$GLOBALS['eaa_f']['inline'][ $handle ][] = array( $code, $position );
	}
}
if ( ! class_exists( 'Assets_Loader' ) ) {
	class Assets_Loader {
		public static function url( $path ) {
			return 'https://example.test/plugin/' . $path;
		}
		public static function version( $path ) {
			return '1';
		}
	}
}

/* ---------------- text, dates and time constants ---------------- */

foreach ( array( 'MINUTE_IN_SECONDS' => 60, 'HOUR_IN_SECONDS' => 3600, 'DAY_IN_SECONDS' => 86400 ) as $eaa_const => $eaa_val ) {
	if ( ! defined( $eaa_const ) ) {
		define( $eaa_const, $eaa_val );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $s ) {
		return trim( strip_tags( str_replace( "\r", '', (string) $s ) ) );
	}
}
if ( ! function_exists( 'is_email' ) ) {
	function is_email( $e ) {
		return false !== filter_var( (string) $e, FILTER_VALIDATE_EMAIL ) ? (string) $e : false;
	}
}
if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $e ) {
		return preg_replace( '/[^A-Za-z0-9@._+\-]/', '', (string) $e );
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $s ) {
		return trim( strip_tags( (string) $s ) );
	}
}
if ( ! function_exists( 'make_clickable' ) ) {
	function make_clickable( $s ) {
		return preg_replace( '#(https?://[^\s<]+)#', '<a href="$1">$1</a>', (string) $s );
	}
}
if ( ! function_exists( 'wp_date' ) ) {
	/** The test sets $GLOBALS['eaa_f']['now'] (a timestamp) to control "now" in the shop's time zone (UTC here). */
	function wp_date( $format, $ts = null ) {
		$ts = null === $ts ? ( isset( $GLOBALS['eaa_f']['now'] ) ? $GLOBALS['eaa_f']['now'] : time() ) : $ts;
		return gmdate( $format, $ts );
	}
}
if ( ! function_exists( 'date_i18n' ) ) {
	function date_i18n( $format, $ts ) {
		return gmdate( $format, $ts );
	}
}
if ( ! class_exists( 'WooCommerce' ) ) {
	class WooCommerce {}
}

/** A product with meta, enough for the rules that only read meta. */
if ( ! class_exists( 'EaaProduct' ) ) {
	class EaaProduct {
		public $id;
		public $meta;
		public $type;
		public $parent;
		public $price;
		public function __construct( $id = 1, array $meta = array(), $type = 'simple', $parent = 0, $price = 10 ) {
			$this->id     = $id;
			$this->meta   = $meta;
			$this->type   = $type;
			$this->parent = $parent;
			$this->price  = $price;
		}
		public function get_id() {
			return $this->id;
		}
		public function get_meta( $key ) {
			return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : '';
		}
		public function is_type( $t ) {
			return $this->type === $t;
		}
		public function get_parent_id() {
			return $this->parent;
		}
		public function get_price() {
			return $this->price;
		}
	}
}
if ( ! function_exists( 'wc_get_product' ) ) {
	function wc_get_product( $id ) {
		return isset( $GLOBALS['eaa_f']['products'][ $id ] ) ? $GLOBALS['eaa_f']['products'][ $id ] : false;
	}
}

if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $key, $value, $url = '' ) {
		return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . rawurlencode( (string) $value );
	}
}
