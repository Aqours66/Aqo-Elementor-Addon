<?php
// Stand-alone check, no WordPress needed. Run: php tests/php/manual/product-tags-check.php
// Covers the new WooCommerce dynamic tags: short description, categories, tags, brand, attribute,
// sale end date, units sold and gallery.
namespace Elementor { class Controls_Manager { const NUMBER='n'; const SWITCHER='s'; const TEXT='t'; const SELECT='sel'; } }
namespace Elementor\Core\DynamicTags {
	abstract class Tag { public $settings = array(); function get_settings( $k = null ) { return $k ? ( $this->settings[ $k ] ?? '' ) : $this->settings; } function add_control( $id, $a ) { $this->controls[ $id ] = $a; } public $controls = array(); function build() { $this->register_controls(); } }
	abstract class Data_Tag extends Tag { function value() { return $this->get_value(); } }
}
namespace Elementor\Modules\DynamicTags { class Module { const TEXT_CATEGORY='text'; const NUMBER_CATEGORY='number'; const URL_CATEGORY='url'; const GALLERY_CATEGORY='gallery'; const IMAGE_CATEGORY='image'; const COLOR_CATEGORY='color'; } }
namespace {
define( 'ABSPATH', '/' );
function __( $t, $d = '' ) { return $t; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return $s; }
function sanitize_key( $s ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', $s ) ); }
function taxonomy_exists( $t ) { return in_array( $t, $GLOBALS['TAXES'], true ); }
function apply_filters( $n, $v ) { return $v; }
function wp_kses_post( $s ) { return $s; }
function wpautop( $s ) { return '<p>' . $s . '</p>'; }
function do_shortcode( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function wp_date( $f, $ts ) { return gmdate( $f, $ts ); }
function get_option( $n ) { return 'Y-m-d'; }
function get_the_terms( $id, $tax ) { return $GLOBALS['TERMS'][ $tax ] ?? false; }
function get_term_link( $t ) { return 'https://shop.test/' . $t->slug . '/'; }
function is_wp_error( $x ) { return false; }
function absint( $v ) { return abs( (int) $v ); }
function get_post() { return (object) array( 'ID' => 5, 'post_type' => 'product' ); }
class WC_Product {
	public $d;
	function __construct( $d ) { $this->d = $d; }
	function get_id() { return 5; }
	function get_short_description() { return $this->d['short']; }
	function get_attribute( $n ) { return $this->d['attrs'][ $n ] ?? ''; }
	function get_total_sales() { return $this->d['sales']; }
	function get_image_id() { return $this->d['image']; }
	function get_gallery_image_ids() { return $this->d['gallery']; }
	function is_type( $t ) { return false; }
}
class Imagint_Product_Data {
	static function has_woocommerce() { return true; }
	static function product_for_post( $id ) { return $GLOBALS['PRODUCT']; }
	static function editing() { return false; }
	static function sale_end_timestamp( $p ) { return $p->d['sale_end'] ?? 0; }
	static function term_items( $p, $tax, $link ) {
		$out = array();
		foreach ( get_the_terms( 5, $tax ) ?: array() as $t ) { $out[] = $link ? '<a href="' . get_term_link( $t ) . '">' . esc_html( $t->name ) . '</a>' : esc_html( $t->name ); }
		return $out;
	}
}
$GLOBALS['TAXES'] = array( 'product_cat', 'product_tag', 'product_brand', 'pa_color' );
$GLOBALS['TERMS'] = array(
	'product_cat'   => array( (object) array( 'name' => 'Shoes', 'slug' => 'shoes' ), (object) array( 'name' => 'Sale & More', 'slug' => 'sale' ) ),
	'product_brand' => array( (object) array( 'name' => 'Acme', 'slug' => 'acme' ) ),
);
$GLOBALS['PRODUCT'] = new WC_Product( array(
	'short' => 'Soft <b>leather</b>', 'sales' => 42, 'image' => 10, 'gallery' => array( 11, 12, 10, 0 ),
	'sale_end' => gmmktime( 0, 0, 0, 12, 31, 2026 ),
	'attrs' => array( 'pa_color' => 'Red, Blue', 'Material' => 'Leather' ),
) );

require dirname( __DIR__, 3 ) . '/extensions/acf-dynamic/product-tags.php';

$ok = 0; $bad = 0;
function t( $n, $c ) { global $ok, $bad; if ( $c ) { $ok++; echo "PASS $n\n"; } else { $bad++; echo "FAIL $n\n"; } }
function out( $tag, array $settings = array() ) { $tag->settings = $settings; ob_start(); $tag->render(); return ob_get_clean(); }

t( 'all 19 tag classes are listed', 19 === count( imagint_product_tag_classes() ) );
foreach ( imagint_product_tag_classes() as $c ) { if ( ! class_exists( $c ) ) { t( "$c exists", false ); } }

t( 'short description keeps formatting', '<p>Soft <b>leather</b></p>' === out( new Imagint_Product_Tag_Short_Description ) );
t( 'short description plain text', 'Soft leather' === out( new Imagint_Product_Tag_Short_Description, array( 'plain' => 'yes' ) ) );
t( 'categories joined and escaped', 'Shoes | Sale &amp; More' === out( new Imagint_Product_Tag_Categories, array( 'separator' => ' | ' ) ) );
t( 'categories can link', false !== strpos( out( new Imagint_Product_Tag_Categories, array( 'separator' => ', ', 'link' => 'yes' ) ), 'href="https://shop.test/shoes/"' ) );
t( 'no tags -> empty', '' === out( new Imagint_Product_Tag_Tags, array( 'separator' => ', ' ) ) );
t( 'brand found automatically', 'Acme' === out( new Imagint_Product_Tag_Brand, array( 'separator' => ', ' ) ) );
t( 'brand with a taxonomy that does not exist -> empty', '' === out( new Imagint_Product_Tag_Brand, array( 'taxonomy' => 'nope', 'separator' => ', ' ) ) );
t( 'attribute: global, own separator', 'Red / Blue' === out( new Imagint_Product_Tag_Attribute, array( 'attribute' => 'pa_color', 'separator' => ' / ' ) ) );
t( 'attribute: custom name wins', 'Leather' === out( new Imagint_Product_Tag_Attribute, array( 'attribute' => 'pa_color', 'custom_name' => 'Material', 'separator' => ', ' ) ) );
t( 'attribute: nothing chosen -> empty', '' === out( new Imagint_Product_Tag_Attribute, array( 'separator' => ', ' ) ) );
t( 'attribute: missing value -> empty', '' === out( new Imagint_Product_Tag_Attribute, array( 'custom_name' => 'Size', 'separator' => ', ' ) ) );
t( 'sale end default format', '2026-12-31' === out( new Imagint_Product_Tag_Sale_End ) );
t( 'sale end own format', '31/12/2026' === out( new Imagint_Product_Tag_Sale_End, array( 'format' => 'd/m/Y' ) ) );
$GLOBALS['PRODUCT']->d['sale_end'] = 0;
t( 'no sale -> empty', '' === out( new Imagint_Product_Tag_Sale_End ) );

$sold = new Imagint_Product_Tag_Units_Sold; t( 'units sold is a number', 42 === $sold->value() );
$g = new Imagint_Product_Tag_Gallery; $g->settings = array( 'with_main' => 'yes' );
t( 'gallery: main first, no duplicates or zeros', array( array( 'id' => 10 ), array( 'id' => 11 ), array( 'id' => 12 ) ) === $g->value() );
$g->settings = array( 'with_main' => '' );
t( 'gallery: without main (it is in the gallery list here)', array( array( 'id' => 11 ), array( 'id' => 12 ), array( 'id' => 10 ) ) === $g->value() );

echo "\n$ok passed, $bad failed\n";
}
