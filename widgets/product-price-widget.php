<?php
/**
 * WooCommerce Product Price Widget
 *
 * The price of a product, printed by WooCommerce itself: a single price, a
 * "from - to" range for variable products, or the old price struck through
 * next to the sale price. Text before and after (for example "From" or
 * "incl. VAT"), and separate styling for the old and the sale price.
 *
 * Which product? The current one (product page, Single Product template, Loop
 * Grid item) or one picked by ID. See Imagint_Product_Context.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Product_Price_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;
	use Imagint_Product_Data_Widget;

	public function get_name() {
		return 'imagint_product_price';
	}

	public function get_title() {
		return __( 'WooCommerce Product Price', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-price';
	}

	public function get_keywords() {
		return array( 'product', 'price', 'sale', 'cost', 'woocommerce', 'shop', 'amount' );
	}

	public function get_style_depends() {
		return array( 'product-data-style' );
	}

	protected function register_controls() {

		$this->register_product_source_controls();

		$this->start_controls_section(
			'section_price',
			array(
				'label' => __( 'Price', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'text_before',
			array(
				'label'       => __( 'Text Before', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => __( 'From', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text_after',
			array(
				'label'       => __( 'Text After', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => __( 'incl. VAT', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'stack_old',
			array(
				'label'        => __( 'Old Price On Its Own Line', 'elementor-addon' ),
				'description'  => __( 'Puts the struck-through price above the sale price.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'imagint-pd-stack-',
			)
		);

		$this->add_control(
			'html_tag',
			array(
				'label'   => __( 'HTML Tag', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'div',
				'options' => array(
					'div'  => 'div',
					'p'    => 'p',
					'span' => 'span',
				),
			)
		);

		$this->end_controls_section();

		/* ---- Style: price ---- */
		$this->start_controls_section(
			'section_style_price',
			array(
				'label' => __( 'Price', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->register_pd_align();

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'price_typo',
				'selector' => '{{WRAPPER}} .imagint-pd',
			)
		);

		$this->end_controls_section();

		/* ---- Style: sale price ---- */
		$this->start_controls_section(
			'section_style_sale',
			array(
				'label' => __( 'Sale Price', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'sale_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-price ins, {{WRAPPER}} .imagint-pd-price ins .amount' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sale_typo',
				'selector' => '{{WRAPPER}} .imagint-pd-price ins',
			)
		);

		$this->end_controls_section();

		/* ---- Style: old price ---- */
		$this->start_controls_section(
			'section_style_old',
			array(
				'label' => __( 'Old Price', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'old_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-price del, {{WRAPPER}} .imagint-pd-price del .amount' => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'old_typo',
				'selector' => '{{WRAPPER}} .imagint-pd-price del',
			)
		);

		$this->add_responsive_control(
			'old_gap',
			array(
				'label'      => __( 'Space To Sale Price', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 40 ),
					'em' => array( 'min' => 0, 'max' => 3, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pd-price del' => 'margin-inline-end: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}}.imagint-pd-stack-yes .imagint-pd-price del' => 'margin-inline-end: 0; margin-block-end: {{SIZE}}{{UNIT}};',
				),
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

		$price = Imagint_Product_Data::price_html( $product );
		if ( '' === $price ) {
			return;
		}

		$before = isset( $s['text_before'] ) ? trim( (string) $s['text_before'] ) : '';
		$after  = isset( $s['text_after'] ) ? trim( (string) $s['text_after'] ) : '';

		$html = '';
		if ( '' !== $before ) {
			$html .= '<span class="imagint-pd-price__before">' . esc_html( $before ) . '</span> ';
		}
		$html .= $price;
		if ( '' !== $after ) {
			$html .= ' <span class="imagint-pd-price__after">' . esc_html( $after ) . '</span>';
		}

		$this->pd_print( 'price', $html, isset( $s['html_tag'] ) ? $s['html_tag'] : 'div' );
	}
}
