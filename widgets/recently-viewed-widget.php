<?php
/**
 * Recently Viewed Products Widget
 *
 * A row or grid of the products the visitor looked at before: picture, name,
 * price and an add to cart button. No Loop Item template is needed.
 *
 *  - The products are remembered in the visitor's browser (a cookie written on
 *    every product page), so it works without an account and on cached pages.
 *  - The list is filled in after the page loads, so each visitor sees their own.
 *  - On a product page the product itself is left out.
 *
 * Need a fully custom card instead? A Loop Grid or Loop Carousel with the
 * source "Recently viewed products" shows the same list with your own template.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Recently_Viewed_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Cards_Widget;

	public function get_name() {
		return 'imagint_recently_viewed';
	}

	public function get_title() {
		return __( 'Recently Viewed Products', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-products';
	}

	public function get_keywords() {
		return array( 'recently', 'viewed', 'history', 'products', 'woocommerce', 'shop', 'browsing', 'last seen' );
	}

	protected function register_cards_source_controls() {
		$this->add_control(
			'exclude_current',
			array(
				'label'        => __( 'Leave Out The Product Of The Page', 'elementor-addon' ),
				'description'  => __( 'On a product page, do not list the product the visitor is looking at.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
	}

	protected function register_controls() {
		$this->register_cards_controls(
			array(
				'heading' => __( 'Recently viewed', 'elementor-addon' ),
				'limit'   => 4,
			)
		);
	}

	protected function render() {
		$s       = $this->get_settings_for_display();
		$exclude = 0;
		if ( 'yes' === ( isset( $s['exclude_current'] ) ? $s['exclude_current'] : '' ) && function_exists( 'is_product' ) && is_product() ) {
			$exclude = (int) get_queried_object_id();
		}
		$this->render_cards_widget( 'recent', array( 'lazy' => true, 'exclude' => $exclude ) );
	}
}
