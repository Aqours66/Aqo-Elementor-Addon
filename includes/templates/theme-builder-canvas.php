<?php
/**
 * Blank page used to design (and preview) a Theme Builder template in Elementor.
 * It has no theme header, footer or sidebar, so only the template itself is shown.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<?php
$imagint_type = is_singular() ? get_post_meta( get_the_ID(), Imagint_Theme_Builder::META_TYPE, true ) : '';
$imagint_w    = 'loop-item' === $imagint_type ? Imagint_Theme_Builder::preview_width( get_the_ID() ) : 0;
?>
<body <?php body_class( array( 'imagint-tb-canvas', $imagint_type ? 'imagint-tb-type-' . sanitize_html_class( $imagint_type ) : '' ) ); ?>>
<?php
wp_body_open();

// The Elementor editor looks for the_content() on this page, so it must be called here.
// A loop item is shown at card width so it can be designed realistically.
if ( $imagint_w > 0 ) {
	echo '<div class="imagint-tb-canvas-wrap" style="max-width:' . (int) $imagint_w . 'px;margin:40px auto;">';
}
if ( 'popup' === $imagint_type ) {
	// A popup is shown as its box (same width, background and radius as on the site).
	$imagint_attrs = Imagint_Theme_Builder::popup_preview_attrs( get_the_ID() );
	echo '<div class="' . esc_attr( $imagint_attrs['class'] ) . '" style="' . esc_attr( $imagint_attrs['style'] ) . '"><div class="imagint-popup-preview__box">';
}
while ( have_posts() ) {
	the_post();
	the_content();
}
if ( 'popup' === $imagint_type ) {
	echo '</div></div>';
}
if ( $imagint_w > 0 ) {
	echo '</div>';
}

wp_footer();
?>
</body>
</html>
