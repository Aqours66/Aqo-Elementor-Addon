<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Addon ACF Dynamic Tags
 *
 * Also adds built-in Post / Site tags (Post URL, Post Title, Featured Image...)
 * in the "Addon Post" group.
 *
 * Adds ACF (and plain custom field) dynamic tags to Elementor's own dynamic
 * icon (the little database icon next to a control), so any widget control that
 * supports dynamic content can be linked to a field: text, URL, image,
 * gallery, number and color.
 *
 * The tags need no Elementor Pro. ACF is optional: without it the tags read
 * plain post meta by the field name.
 *
 * In a Loop Item template the editor shows the "Preview post" chosen in the
 * template settings; on the site each loop post supplies its own value.
 */
class Eaddon_Extend_ACF_Dynamic {

	const GROUP = 'eaddon-acf';

	public function __construct() {
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register' ) );
	}

	public function register( $manager ) {
		require_once __DIR__ . '/acf-dynamic/tags.php';
		require_once __DIR__ . '/acf-dynamic/post-tags.php';
		require_once __DIR__ . '/acf-dynamic/reading-time-tag.php';
		require_once __DIR__ . '/acf-dynamic/popup-tag.php';
		require_once __DIR__ . '/acf-dynamic/page-tag.php';
		require_once __DIR__ . '/acf-dynamic/off-canvas-tag.php';

		$manager->register_group(
			'eaddon-post',
			array( 'title' => __( 'Addon Post', 'elementor-addon' ) )
		);
		$manager->register_group(
			self::GROUP,
			array( 'title' => __( 'Addon ACF', 'elementor-addon' ) )
		);

		$manager->register_group(
			'eaddon-popup',
			array( 'title' => __( 'Addon Popup', 'elementor-addon' ) )
		);
		$manager->register( new Eaddon_Popup_Tag() );

		foreach ( eaddon_post_tag_classes() as $class ) {
			$manager->register( new $class() );
		}
		$manager->register( new Eaddon_Reading_Time_Tag() );
		$manager->register( new Eaddon_Page_URL_Tag() );
		$manager->register( new Eaddon_Off_Canvas_Close_Tag() );

		foreach ( eaddon_acf_tag_classes() as $class ) {
			$manager->register( new $class() );
		}

		// WooCommerce product tags (price, SKU, stock ...), only when WooCommerce is active.
		if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' ) ) {
			require_once ELEMENTOR_ADDON_PATH . 'includes/class-product-data.php';
			require_once __DIR__ . '/acf-dynamic/product-tags.php';

			$manager->register_group(
				'eaddon-product',
				array( 'title' => __( 'Addon Product', 'elementor-addon' ) )
			);
			foreach ( eaddon_product_tag_classes() as $class ) {
				$manager->register( new $class() );
			}
		}
	}
}

new Eaddon_Extend_ACF_Dynamic();
