<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Schema Markup
 *
 * Search engine data (schema.org JSON-LD) for pages built in Elementor.
 *
 *  - Product data on WooCommerce product pages. WooCommerce prints it while its own single
 *    product template runs (the "woocommerce_single_product_summary" hook). A product page that is
 *    a custom Theme Builder template never runs that hook, so no Product data was printed at all.
 *    This extension notices that and asks WooCommerce to generate it, so the markup is
 *    WooCommerce's own (name, image, price, currency, stock, SKU, rating, reviews) and the
 *    usual WooCommerce filters still apply.
 *  - Review data for the Testimonial Carousel is a switch inside that widget; FAQ data is a switch
 *    in the Accordion widget; Breadcrumb, Video and Opening hours data are switches in their widgets;
 *    Person data is a switch in the Team Member and Author Box widgets (see class-person-schema.php).
 *
 * It does nothing when a product page already has Product data, and it steps aside when an SEO
 * plugin that prints its own Product data is active (Yoast WooCommerce SEO, Rank Math, SEOPress,
 * All in One SEO), so a page never carries the same product twice.
 *
 * Filters:
 *   imagint_schema_product_fallback ( bool ) return false to switch the Product fallback off.
 */
class Imagint_Extend_Schema {

	public function __construct() {
		// WooCommerce prints its collected data on wp_footer at priority 10; this runs just before.
		add_action( 'wp_footer', array( $this, 'maybe_add_product_data' ), 5 );
	}

	/** An SEO plugin that prints its own Product markup. */
	private function seo_plugin_handles_products() {
		return defined( 'RANK_MATH_VERSION' )
			|| defined( 'WPSEO_WOO_PLUGIN_FILE' ) || class_exists( 'Yoast_WooCommerce_SEO' )
			|| defined( 'SEOPRESS_VERSION' )
			|| defined( 'AIOSEO_VERSION' );
	}

	public function maybe_add_product_data() {
		if ( ! function_exists( 'is_product' ) || ! function_exists( 'WC' ) || ! is_product() ) {
			return;
		}
		if ( ! apply_filters( 'imagint_schema_product_fallback', ! $this->seo_plugin_handles_products() ) ) {
			return;
		}

		$wc = WC();
		if ( ! is_object( $wc ) || empty( $wc->structured_data ) || ! is_object( $wc->structured_data ) ) {
			return;
		}
		if ( ! method_exists( $wc->structured_data, 'generate_product_data' ) || ! method_exists( $wc->structured_data, 'get_data' ) ) {
			return;
		}

		// WooCommerce (or another plugin) has already collected Product data for this page.
		foreach ( (array) $wc->structured_data->get_data() as $entry ) {
			if ( is_array( $entry ) && isset( $entry['@type'] ) && 'Product' === $entry['@type'] ) {
				return;
			}
		}

		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		try {
			$wc->structured_data->generate_product_data( $product );
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
				error_log( 'Elementor Addon: Product schema fallback failed - ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		}
	}
}

new Imagint_Extend_Schema();
