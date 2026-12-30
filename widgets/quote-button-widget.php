<?php
/**
 * WooCommerce Request a Quote Button Widget
 *
 * A button that opens the "Request a quote" form of the shop. Use it where the automatic buttons do
 * not reach: a block cart, a Single Product template with its own layout, a landing page, or a Loop
 * Item.
 *
 *  - For a product: the quote is for that product and the quantity next to the button.
 *  - For the cart: the quote is for everything in the visitor's cart.
 *
 * The form, the saved requests (Imagint Addons > Quotes) and the emails belong to the Request a quote
 * feature, switched on in Imagint Addons > WooCommerce > Sales tools. With the feature off, visitors
 * see nothing.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Quote_Button_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;

	public function get_name() {
		return 'imagint_quote_button';
	}

	public function get_title() {
		return __( 'WooCommerce Request a Quote Button', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-button';
	}

	public function get_keywords() {
		return array( 'quote', 'request', 'rfq', 'enquiry', 'inquiry', 'price', 'button', 'woocommerce', 'shop', 'cart' );
	}

	public function get_script_depends() {
		return array( 'imagint-quote-script' );
	}

	public function get_style_depends() {
		return array( 'imagint-quote-style' );
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'context',
			array(
				'label'   => __( 'Ask A Quote For', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'product',
				'options' => array(
					'product' => __( 'One product', 'elementor-addon' ),
					'cart'    => __( 'Everything in the cart', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'text',
			array(
				'label'       => __( 'Button Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Request a quote', 'elementor-addon' ),
				'description' => __( 'Leave empty to use the text set in Imagint Addons > WooCommerce > Sales tools.', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .imagint-quote-widget' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		$this->register_product_source_controls( array( 'context' => 'product' ) );

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .imagint-quote-btn',
			)
		);

		$this->add_control(
			'color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-quote-btn' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-quote-btn' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'color_hover',
			array(
				'label'     => __( 'Text Color On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-quote-btn:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bg_hover',
			array(
				'label'     => __( 'Background On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-quote-btn:hover' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner Roundness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-quote-btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-quote-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$is_edit  = $this->product_ctx_editing();

		if ( ! class_exists( 'Imagint_Quote' ) || ! Imagint_Shop_Tools::is_on( 'quote' ) ) {
			if ( $is_edit ) {
				echo '<div class="imagint-quote-notice">' . esc_html__( 'Request a Quote Button: switch on "Request a quote" in Imagint Addons > WooCommerce > Sales tools (and make sure WooCommerce is active). Visitors see nothing until then.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$context = 'cart' === $settings['context'] ? 'cart' : 'product';
		$id      = 0;

		if ( 'product' === $context ) {
			$product = $this->resolve_product_for_widget( $settings );
			if ( ! $product ) {
				if ( $is_edit ) {
					echo '<div class="imagint-quote-notice">' . esc_html__( 'Request a Quote Button: no product found. Use it on a product page or in a Single Product template, or choose "A specific product".', 'elementor-addon' ) . '</div>';
				}
				return;
			}
			$id = $product->get_id();
		}

		echo '<div class="imagint-quote-widget">' . Imagint_Quote::button_html( $context, $id, (string) $settings['text'], 'elementor-button' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by button_html() from escaped parts.
	}
}
