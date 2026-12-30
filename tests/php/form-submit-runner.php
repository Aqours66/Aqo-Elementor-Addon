<?php
/**
 * Runs one whole form submission with WordPress stand-ins and prints everything it did as JSON.
 * A separate script because handle() ends with exit. Used by FormSubmitTest.
 */
namespace Elementor {
	class Widget_Base {
		private $d;
		public function __construct( $d = array(), $a = null ) { $this->d = $d; }
		public function get_settings_for_display() { return $this->d['settings']; }
	}
	class Plugin {
		public static $instance;
		public $documents;
	}
}

namespace {
	define( 'ABSPATH', __DIR__ . '/' );
	define( 'ELEMENTOR_ADDON_PATH', dirname( __DIR__, 2 ) . '/' );
	$case  = $argv[1];
	$trace = array();
	function t( $what, $data = null ) { $GLOBALS['trace'][] = array( $what, $data ); }
	register_shutdown_function( function () {
		ob_get_level() && ob_get_clean();
		echo "\n@@" . json_encode( $GLOBALS['trace'] );
	} );

	function __( $s ) { return $s; }
	function absint( $v ) { return abs( (int) $v ); }
	function wp_unslash( $v ) { return $v; }
	function wp_slash( $v ) { return $v; }
	function sanitize_key( $v ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $v ) ); }
	function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
	function sanitize_textarea_field( $v ) { return trim( strip_tags( (string) $v ) ); }
	function sanitize_email( $v ) { return trim( (string) $v ); }
	function sanitize_file_name( $v ) { return $v; }
	function is_email( $v ) { return (bool) filter_var( $v, FILTER_VALIDATE_EMAIL ); }
	function esc_html( $v ) { return htmlspecialchars( (string) $v ); }
	function esc_attr( $v ) { return htmlspecialchars( (string) $v ); }
	function esc_url( $v ) { return $v; }
	function esc_url_raw( $v ) { return $v; }
	function sanitize_title( $v ) { return strtolower( $v ); }
	function wp_strip_all_tags( $v ) { return strip_tags( (string) $v ); }
	function wp_specialchars_decode( $v ) { return htmlspecialchars_decode( (string) $v ); }
	function wp_parse_url( $v, $c = -1 ) { return parse_url( $v, $c ); }
	function wp_parse_args( $a, $b ) { return array_merge( $b, (array) $a ); }
	function wp_list_pluck( $l, $k ) { return array_column( $l, $k ); }
	function wp_json_encode( $v ) { return json_encode( $v ); }
	function wpautop( $v ) { return '<p>' . $v . '</p>'; }
	function nl2br_stub( $v ) { return nl2br( $v ); }
	function apply_filters( $h, $v ) { return $v; }
	function do_action( $h ) { t( 'action', $h ); }
	function add_action() {}
	function add_filter() {}
	function remove_action() {}
	function remove_filter() {}
	function get_option( $k, $d = false ) { $o = array( 'admin_email' => 'admin@site.test', 'blogname' => 'Site', 'blog_charset' => 'UTF-8' ); return $o[ $k ] ?? $d; }
	function get_bloginfo() { return 'Site'; }
	function home_url( $p = '' ) { return 'https://site.test' . $p; }
	function get_permalink() { return 'https://site.test/contact/'; }
	function get_post( $id ) { return (object) array( 'ID' => $id, 'post_status' => 'publish', 'post_title' => 'Contact' ); }
	function get_the_title() { return 'Contact'; }
	function post_password_required() { return false; }
	function current_user_can() { return false; }
	function wp_date( $f ) { return 'DATE'; }
	function wp_mail( $to, $subject, $body, $headers = array(), $files = array() ) { t( 'mail', array( $to, $subject, preg_replace( '/\d{4}-\d\d-\d\d[ \d:]*|\d\d:\d\d/', 'T', $body ) ) ); return 'mailfail' !== $GLOBALS['case']; }
	function get_transient() { return 'limited' === $GLOBALS['case'] ? 99 : 0; }
	function set_transient( $k, $v ) { t( 'rate', $v ); }
	function wp_insert_post( $p ) { t( 'insert', $p['post_type'] ); return 'mailfail' === $GLOBALS['case'] ? 0 : 55; }
	function is_wp_error() { return false; }
	function update_post_meta( $id, $k, $v ) { t( 'meta', $k ); }
	function get_post_meta() { return ''; }
	function delete_post_meta() {}
	function status_header() {}
	function nocache_headers() {}
	function wp_send_json_error( $d, $s = 200 ) { t( 'error', array( $s, $d ) ); exit; }
	function wp_send_json_success( $d ) { t( 'success', $d ); exit; }

	$fields = array(
		array( 'field_type' => 'text', '_id' => 'name', 'label' => 'Name', 'field_key' => 'name', 'required' => 'yes' ),
		array( 'field_type' => 'email', '_id' => 'email', 'label' => 'Email', 'field_key' => 'email', 'required' => 'yes' ),
		array( 'field_type' => 'number', '_id' => 'qty', 'label' => 'Qty', 'field_key' => 'qty', 'min' => 1, 'max' => 9 ),
		array( 'field_type' => 'checkbox', '_id' => 'likes', 'label' => 'Likes', 'field_key' => 'likes', 'options' => "A\nB" ),
		array( 'field_type' => 'textarea', '_id' => 'msg', 'label' => 'Message', 'field_key' => 'msg' ),
		array( '_id' => 'secret', 'label' => 'secret', 'field_key' => 'secret', 'field_type' => 'hidden', 'default_value' => 'server' ),
		array( '_id' => 'terms', 'label' => 'terms', 'field_key' => 'terms', 'field_type' => 'acceptance', 'required' => 'yes' ),
		array( '_id' => 'stars', 'label' => 'stars', 'field_key' => 'stars', 'field_type' => 'rating' ),
		array( '_id' => 'level', 'label' => 'level', 'field_key' => 'level', 'field_type' => 'range' ),
		array( '_id' => 'when', 'label' => 'when', 'field_key' => 'when', 'field_type' => 'time' ),
		array( '_id' => 'pass', 'label' => 'pass', 'field_key' => 'pass', 'field_type' => 'password' ),
		array( '_id' => 'pick', 'label' => 'pick', 'field_key' => 'pick', 'field_type' => 'select', 'options' => "X\nY" ),
		array( '_id' => 'site', 'label' => 'site', 'field_key' => 'site', 'field_type' => 'url' ),
		array( '_id' => 'day', 'label' => 'day', 'field_key' => 'day', 'field_type' => 'date' ),
		array( '_id' => 'phone', 'label' => 'phone', 'field_key' => 'phone', 'field_type' => 'tel' ),
	);
	$settings = array( 'fields' => $fields, 'autoreply_enable' => 'yes', 'autoreply_subject' => 'Thanks', 'autoreply_message' => 'Hi [name]' );

	\Elementor\Plugin::$instance            = new \Elementor\Plugin();
	\Elementor\Plugin::$instance->documents = new class( $settings ) {
		private $s;
		public function __construct( $s ) { $this->s = $s; }
		public function get( $id ) { return $this; }
		public function get_elements_data() { return array( array( 'id' => 'abc', 'elType' => 'widget', 'widgetType' => 'imagint_form', 'settings' => $this->s ) ); }
	};

	require ELEMENTOR_ADDON_PATH . 'includes/class-client-ip.php';
	require ELEMENTOR_ADDON_PATH . 'includes/class-form-handler.php';

	$_POST = array( 'post_id' => '7', 'widget_id' => 'abc', 'ts' => (string) ( time() - 60 ) );
	$n     = array();
	foreach ( Imagint_Form_Handler::normalize_fields( $fields ) as $f ) {
		$n[ $f['key'] ] = $f['name'];
	}
	$_POST[ $n['name'] ]  = 'Ali';
	$_POST[ $n['email'] ] = 'invalid' === $case ? 'nope' : 'ali@example.com';
	$_POST[ $n['qty'] ]   = 'invalid' === $case ? '99' : '3';
	$_POST[ $n['likes'] ] = array( 'A', 'Hacked' );
	$_POST[ $n['msg'] ]   = '<b>Hello</b>';
	$bad = 'invalid' === $case;
	foreach ( array( 'secret' => 'forged', 'terms' => $bad ? '' : '1', 'stars' => $bad ? '77' : '4', 'level' => $bad ? '999' : '40', 'when' => $bad ? '99:99' : '09:30',
		'pass' => 'p<a>ss word', 'pick' => $bad ? 'Z' : 'Y', 'site' => $bad ? 'ftp://x' : 'https://x.test', 'day' => $bad ? '2026-02-30' : '2026-02-20', 'phone' => $bad ? 'abc' : '012-345 6789' ) as $k => $v ) {
		$_POST[ $n[ $k ] ] = $v;
	}
	if ( 'honeypot' === $case ) {
		$_POST['imagint_hp'] = 'bot';
	}
	( new Imagint_Form_Handler() )->handle();
}
