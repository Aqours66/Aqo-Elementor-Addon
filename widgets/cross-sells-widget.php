<?php
/**
 * Cart Cross-sells Widget
 *
 * "You might also like": products that go with what is in the cart. Made for
 * the Cart template, and it also works in a cart drawer or on any page.
 *
 *  - Cross-sells are the products you set on each product under Product data >
 *    Linked products. Choose Upsells to use those of the cart items instead.
 *  - Products already in the cart are never offered.
 *  - The cards change by themselves when the cart changes (an item removed,
 *    the quantity updated, something added), without reloading the page.
 *
 * For the product page, the Frequently Bought Together widget does the same
 * job with tick boxes and one button.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Cross_Sells_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Cards_Widget;

	public function get_name() {
		return 'imagint_cross_sells';
	}

	public function get_title() {
		return __( 'Cart Cross-sells', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-upsell';
	}

	public function get_keywords() {
		return array( 'cross', 'sells', 'cross-sell', 'upsell', 'cart', 'also like', 'recommended', 'woocommerce', 'shop' );
	}

	protected function register_cards_source_controls() {
		$this->add_control(
			'source',
			array(
				'label'       => __( 'Products To Offer', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'cross',
				'options'     => array(
					'cross'   => __( 'Cross-sells of the products in the cart', 'elementor-addon' ),
					'upsell'  => __( 'Upsells of the products in the cart', 'elementor-addon' ),
					'crossup' => __( 'Both', 'elementor-addon' ),
				),
				'description' => __( 'Set them on each product under Product data > Linked products. Products that are already in the cart are never offered.', 'elementor-addon' ),
			)
		);
	}

	protected function register_controls() {
		$this->register_cards_controls(
			array(
				'heading' => __( 'You may also like', 'elementor-addon' ),
				'limit'   => 4,
			)
		);
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$source = isset( $s['source'] ) && in_array( $s['source'], array( 'cross', 'upsell', 'crossup' ), true ) ? $s['source'] : 'cross';
		$this->render_cards_widget( $source, array( 'refresh' => true ) );
	}
}
