<?php
/**
 * WooCommerce Product Sale Badge Widget
 *
 * A "Sale!" or "-20%" badge that only appears while the product is on sale.
 * Place it on top of a product image in a Loop Item template (use the
 * Advanced tab > Position > Absolute), or next to the price.
 *
 * In the Elementor editor the badge is also shown, faded, for a product that
 * is not on sale, so it can be designed. Visitors never see it then.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Product_Sale_Badge_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;
	use Imagint_Product_Data_Widget;

	public function get_name() {
		return 'imagint_product_sale_badge';
	}

	public function get_title() {
		return __( 'WooCommerce Sale Badge', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-flag';
	}

	public function get_keywords() {
		return array( 'product', 'sale', 'badge', 'discount', 'percent', 'offer', 'woocommerce', 'shop' );
	}

	public function get_style_depends() {
		return array( 'product-data-style' );
	}

	protected function register_controls() {

		$this->register_product_source_controls();

		$this->start_controls_section(
			'section_badge',
			array(
				'label' => __( 'Badge', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'badge_type',
			array(
				'label'   => __( 'Show', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text'    => __( 'My own text', 'elementor-addon' ),
					'percent' => __( 'The discount in percent', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'badge_text',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Sale!', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Also used when the discount cannot be worked out (for example a group of products).', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'percent_format',
			array(
				'label'       => __( 'Percent Format', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '-{percent}%',
				'description' => __( '{percent} is replaced by the number, for example "Save {percent}%".', 'elementor-addon' ),
				'condition'   => array( 'badge_type' => 'percent' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_badge',
			array(
				'label' => __( 'Badge', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->register_pd_align();

		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-badge' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-badge' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'badge_typo',
				'selector' => '{{WRAPPER}} .imagint-pd-badge',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'badge_border',
				'selector' => '{{WRAPPER}} .imagint-pd-badge',
			)
		);

		$this->add_responsive_control(
			'badge_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pd-badge' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'badge_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pd-badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s       = $this->get_settings_for_display();
		$product = $this->pd_product( $s );
		if ( ! $product ) {
			return;
		}

		$html = Imagint_Product_Data::badge_html(
			$product,
			array(
				'type'           => isset( $s['badge_type'] ) ? $s['badge_type'] : 'text',
				'text'           => isset( $s['badge_text'] ) ? $s['badge_text'] : '',
				'percent_format' => isset( $s['percent_format'] ) ? $s['percent_format'] : '-{percent}%',
				'preview'        => $this->product_ctx_editing(),
			)
		);

		$this->pd_print( 'badge', $html );
	}
}
