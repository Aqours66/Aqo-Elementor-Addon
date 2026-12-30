<?php
/**
 * Product data widget trait
 *
 * Small helpers shared by the single-value product widgets (Price, Rating,
 * Sale Badge, Stock, Meta). Used together with Imagint_Product_Context, which
 * decides WHICH product a widget shows.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Product_Data_Widget {

	/**
	 * Responsive alignment control (text-align on the widget's own box).
	 *
	 * @param string $id Control id.
	 */
	protected function register_pd_align( $id = 'align' ) {
		$this->add_responsive_control(
			$id,
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				// --pd-self lets flex layouts (the Meta widget) follow the same alignment.
				'selectors_dictionary' => array(
					'left'   => 'left; --pd-self: flex-start',
					'center' => 'center; --pd-self: center',
					'right'  => 'right; --pd-self: flex-end',
				),
				'selectors' => array( '{{WRAPPER}} .imagint-pd' => 'text-align: {{VALUE}};' ),
			)
		);
	}

	/**
	 * The product for this widget, or null (after printing the editor hint).
	 *
	 * @param array $settings Widget settings.
	 * @return WC_Product|null
	 */
	protected function pd_product( array $settings ) {
		if ( ! $this->product_ctx_has_woocommerce() ) {
			echo Imagint_Product_Data::editor_notice( __( 'WooCommerce is not active, so there is no product to show.', 'elementor-addon' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
			return null;
		}

		$product = $this->resolve_product_for_widget( $settings );
		if ( ! $product ) {
			echo Imagint_Product_Data::editor_notice( __( 'No product found. Place this widget on a product, in a Loop Item or Single Product template, or choose "A specific product".', 'elementor-addon' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
			return null;
		}
		return $product;
	}

	/**
	 * Print the widget box around already escaped HTML.
	 *
	 * @param string $modifier price | rating | badge | stock | meta.
	 * @param string $html     Escaped HTML.
	 * @param string $tag      div | p | span.
	 */
	protected function pd_print( $modifier, $html, $tag = 'div' ) {
		if ( '' === $html ) {
			return;
		}
		if ( ! in_array( $tag, array( 'div', 'p', 'span' ), true ) ) {
			$tag = 'div';
		}
		printf(
			'<%1$s class="imagint-pd imagint-pd--%2$s">%3$s</%1$s>',
			esc_attr( $tag ),
			esc_attr( $modifier ),
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts by Imagint_Product_Data.
		);
	}
}
