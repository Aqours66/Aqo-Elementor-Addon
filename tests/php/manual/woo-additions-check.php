<?php
// Stand-alone check, no WordPress needed. Run: php tests/php/manual/woo-additions-check.php
// Covers: Buy now redirect (which request goes where, nothing can be redirected to another site)
// and the Stock Progress Bar numbers and text.
namespace {
define( 'ABSPATH', '/' );
function __( $t, $d = '' ) { return $t; }
function sanitize_key( $s ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', $s ) ); }
function wp_unslash( $v ) { return $v; }
function number_format_i18n( $n ) { return number_format( $n ); }
$GLOBALS['filters'] = array();
function add_filter( $n, $cb, $p = 10 ) { $GLOBALS['filters'][ $n ][] = array( $cb, $p ); }
function wc_get_checkout_url() { return 'https://shop.test/checkout/'; }
function wc_get_cart_url() { return 'https://shop.test/cart/'; }
abstract class Imagint_Base_Widget {}
trait Imagint_Product_Context {}
trait Imagint_Product_Data_Widget {}

require dirname( __DIR__, 3 ) . '/includes/class-buy-now.php';
require dirname( __DIR__, 3 ) . '/widgets/product-stock-progress-widget.php';

$ok = 0; $bad = 0;
function t( $n, $c ) { global $ok, $bad; if ( $c ) { $ok++; echo "PASS $n\n"; } else { $bad++; echo "FAIL $n\n"; } }

// ---- Buy now
Imagint_Buy_Now::init();
t( 'registers the redirect filter late', isset( $GLOBALS['filters']['woocommerce_add_to_cart_redirect'] ) && 99 === $GLOBALS['filters']['woocommerce_add_to_cart_redirect'][0][1] );
$_REQUEST = array();
t( 'normal add-to-cart is left alone', 'https://x/y' === Imagint_Buy_Now::redirect( 'https://x/y' ) );
$_REQUEST = array( 'imagint_buy_now' => '1' );
t( '1 goes to the checkout', 'https://shop.test/checkout/' === Imagint_Buy_Now::redirect( 'https://x/y' ) );
$_REQUEST = array( 'imagint_buy_now' => '2' );
t( '2 goes to the cart', 'https://shop.test/cart/' === Imagint_Buy_Now::redirect( 'https://x/y' ) );
foreach ( array( 'https://evil.test', '//evil.test', 'checkout', '3', '', '1 ', '0' ) as $bad_value ) {
	$_REQUEST = array( 'imagint_buy_now' => $bad_value );
	$res      = Imagint_Buy_Now::redirect( 'https://x/y' );
	t( 'cannot be steered by value "' . $bad_value . '"', 'https://x/y' === $res || 'https://shop.test/checkout/' === $res || 'https://shop.test/cart/' === $res );
}
$_REQUEST = array( 'imagint_buy_now' => 'https://evil.test' );
t( 'a web address in the flag is ignored', 'https://x/y' === Imagint_Buy_Now::redirect( 'https://x/y' ) );

// ---- Stock progress numbers
$W = 'Elementor_Product_Stock_Progress_Widget';
$f = $W::figures( 42, 18, 'stock', 0 );
t( 'sold + left = total, 70%', 42 === $f['sold'] && 18 === $f['left'] && 60 === $f['total'] && 70 === $f['percent'] );
t( 'no stock count -> null in stock mode', null === $W::figures( 5, null, 'stock', 0 ) );
$f = $W::figures( 25, null, 'target', 100 );
t( 'target mode: left = target - sold', 75 === $f['left'] && 100 === $f['total'] && 25 === $f['percent'] );
$f = $W::figures( 130, null, 'target', 100 );
t( 'sold past the target: 0 left, 100%', 0 === $f['left'] && 100 === $f['percent'] );
t( 'target must be 1 or more', null === $W::figures( 5, null, 'target', 0 ) && null === $W::figures( 5, null, 'target', -3 ) );
$f = $W::figures( 0, 0, 'stock', 0 );
t( 'nothing sold, nothing left: full bar, no divide by zero', 100 === $f['percent'] );
$f = $W::figures( -4, 10, 'stock', 0 );
t( 'negative sales are treated as 0', 0 === $f['sold'] && 0 === $f['percent'] );
$f = $W::figures( 1, 2, 'stock', 0 );
t( 'rounds to a whole percent', 33 === $f['percent'] );
t( 'tokens are filled', '42 sold, 18 left (70%) of 60' === $W::fill_text( '{sold} sold, {left} left ({percent}%) of {total}', $W::figures( 42, 18, 'stock', 0 ) ) );
t( 'big numbers get separators', '1,200 sold' === $W::fill_text( '{sold} sold', $W::figures( 1200, 10, 'stock', 0 ) ) );
t( 'unknown tokens stay as typed', '{nope}' === $W::fill_text( '{nope}', $W::figures( 1, 1, 'stock', 0 ) ) );

echo "\n$ok passed, $bad failed\n";
}
