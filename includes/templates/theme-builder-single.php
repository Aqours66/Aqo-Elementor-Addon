<?php
/**
 * Page used for a Single Post, Single Product, Product Archive, Product Category, Author Archive, Date Archive,
 * Search Results or 404 template on the site. It keeps
 * the theme's header and footer (or the Header / Footer templates from Templates)
 * and replaces the page body with the matching template.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Sets up the global post so the post widgets and dynamic tags read the real post.
// Search, 404, archive and shop pages have no single post: their loop is left untouched for the Loop Grid.
if ( is_singular() && have_posts() && ! in_array( Imagint_Theme_Builder::page_type(), array( 'product-archive', 'product-category' ), true ) ) {
	the_post();
}

$imagint_single = Imagint_Theme_Builder::page_markup();

if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php
	wp_body_open();
	echo do_blocks( '<!-- wp:template-part {"slug":"header","area":"header","tagName":"header"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo $imagint_single; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
	echo do_blocks( '<!-- wp:template-part {"slug":"footer","area":"footer","tagName":"footer"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	wp_footer();
	?>
</body>
</html>
	<?php
	return;
}

get_header();
echo $imagint_single; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
get_footer();
