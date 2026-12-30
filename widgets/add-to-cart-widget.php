<?php
/**
 * WooCommerce Add to Cart Widget
 *
 * An "Add to cart" button for one WooCommerce product, with an optional
 * quantity box. It adds the product without reloading the page (and the
 * Mini Cart widget updates by itself), then shows a short "Added" message and
 * WooCommerce's "View cart" link.
 *
 *  - Simple products: button (+ optional quantity), added through AJAX.
 *  - Variable / grouped products: on the product page itself, WooCommerce's own
 *    options form is shown; everywhere else (shop lists, Loop Grid items) the
 *    button links to the product page ("Select options").
 *  - External products: link to the external shop.
 *  - Out of stock: a disabled button.
 *
 * Which product? The current one (product page, Loop Grid item) or one picked
 * by ID.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Plugin;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Add_To_Cart_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_add_to_cart';
	}

	public function get_title() {
		return __( 'WooCommerce Add to Cart', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-add-to-cart';
	}

	public function get_keywords() {
		return array( 'add to cart', 'cart', 'buy', 'woocommerce', 'shop', 'product', 'purchase', 'quantity', 'store', 'button' );
	}

	public function get_script_depends() {
		return array_merge( array( 'add-to-cart-script' ), Imagint_Swatches::scripts() );
	}

	public function get_style_depends() {
		return array_merge( array( 'add-to-cart-style' ), Imagint_Swatches::styles() );
	}

	/**
	 * Selector for the button, including the WooCommerce form button that shows
	 * when the full options form is used.
	 *
	 * @param string $suffix Optional state, e.g. ":hover".
	 * @return string
	 */
	private function btn( $suffix = '' ) {
		return '{{WRAPPER}} .imagint-atc__btn' . $suffix . ', {{WRAPPER}} .imagint-atc .single_add_to_cart_button' . $suffix;
	}

	protected function register_controls() {

		/* =====================================================
		 * CONTENT: Product
		 * =================================================== */
		$this->start_controls_section(
			'section_product',
			array(
				'label' => __( 'Product', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'product_source',
			array(
				'label'       => __( 'Which Product', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'current',
				'options'     => array(
					'current'  => __( 'The current product', 'elementor-addon' ),
					'specific' => __( 'A specific product', 'elementor-addon' ),
				),
				'description' => __( '"The current product" works on a product page and inside a Loop Grid / Loop Carousel item that shows products. Choose "A specific product" to sell one product anywhere, for example on a landing page.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product ID', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'The number of the product. In Products, hover over a product: its ID shows under the name.', 'elementor-addon' ),
				'condition'   => array( 'product_source' => 'specific' ),
			)
		);

		$this->add_control(
			'preview_product_id',
			array(
				'label'       => __( 'Preview Product ID', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( 'Only used while you design a template in the editor. Leave empty to preview your newest product. Visitors always see the real product.', 'elementor-addon' ),
				'condition'   => array( 'product_source' => 'current' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Button
		 * =================================================== */
		$this->start_controls_section(
			'section_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Add to cart', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Used for simple products. Other product types keep WooCommerce\'s own wording, such as "Select options".', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'icon',
			array(
				'label' => __( 'Icon', 'elementor-addon' ),
				'type'  => Controls_Manager::ICONS,
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Icon Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'before',
				'options'   => array(
					'before' => __( 'Before the text', 'elementor-addon' ),
					'after'  => __( 'After the text', 'elementor-addon' ),
				),
				'condition' => array( 'icon[value]!' => '' ),
			)
		);

		$this->add_control(
			'ajax',
			array(
				'label'        => __( 'Add Without Reloading The Page', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'The product is added in the background and the Mini Cart updates at once. Turn off to open the cart page flow of WooCommerce instead (the page reloads).', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'added_text',
			array(
				'label'       => __( 'Text After Adding', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Added', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Shown on the button for a moment after the product is added. Leave empty to keep the normal text.', 'elementor-addon' ),
				'condition'   => array( 'ajax' => 'yes' ),
			)
		);

		$this->add_control(
			'added_reset',
			array(
				'label'        => __( 'Go Back To The Normal Text Afterwards', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'ajax'        => 'yes',
					'added_text!' => '',
				),
			)
		);

		$this->add_control(
			'show_view_cart',
			array(
				'label'        => __( 'Show "View cart" Link After Adding', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'WooCommerce adds this link under the button once the product is in the cart.', 'elementor-addon' ),
				'condition'    => array( 'ajax' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Buy Now button
		 * =================================================== */
		$this->start_controls_section(
			'section_buy_now',
			array(
				'label' => __( 'Buy Now Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'buy_now',
			array(
				'label'        => __( 'Show Buy Now Button', 'elementor-addon' ),
				'description'  => __( 'A second button that adds the product and goes straight to the checkout. It follows the quantity box. For variable and grouped products it sits in the options form and waits until an option is chosen. It is not shown for external products or when the product is out of stock.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'buy_now_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Buy now', 'elementor-addon' ),
				'condition' => array( 'buy_now' => 'yes' ),
			)
		);

		$this->add_control(
			'buy_now_go',
			array(
				'label'     => __( 'After Adding, Go To', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'checkout',
				'options'   => array(
					'checkout' => __( 'Checkout', 'elementor-addon' ),
					'cart'     => __( 'Cart', 'elementor-addon' ),
				),
				'condition' => array( 'buy_now' => 'yes' ),
			)
		);

		$this->add_control(
			'buy_now_layout',
			array(
				'label'     => __( 'Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'beside',
				'options'   => array(
					'beside' => __( 'Next to Add to cart', 'elementor-addon' ),
					'below'  => __( 'Under Add to cart', 'elementor-addon' ),
				),
				'condition' => array( 'buy_now' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Quantity
		 * =================================================== */
		$this->start_controls_section(
			'section_quantity',
			array(
				'label' => __( 'Quantity', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_quantity',
			array(
				'label'        => __( 'Show Quantity Box', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Lets the visitor choose how many to add. Hidden automatically for products that can only be bought one at a time.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'qty_buttons',
			array(
				'label'        => __( 'Show + and − Buttons', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_quantity' => 'yes' ),
			)
		);

		$this->add_control(
			'default_qty',
			array(
				'label'       => __( 'Starting Quantity', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'default'     => 1,
				'description' => __( 'Also used when the quantity box is hidden.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'qty_layout',
			array(
				'label'     => __( 'Quantity Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'row',
				'options'   => array(
					'row'    => __( 'Beside the button', 'elementor-addon' ),
					'column' => __( 'Above the button', 'elementor-addon' ),
				),
				'condition' => array( 'show_quantity' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Other product types
		 * =================================================== */
		$this->start_controls_section(
			'section_other',
			array(
				'label' => __( 'Other Product Types', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'complex_mode',
			array(
				'label'       => __( 'Variable And Grouped Products', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array(
					'auto' => __( 'Automatic', 'elementor-addon' ),
					'form' => __( 'Show the options here', 'elementor-addon' ),
					'link' => __( 'Link to the product page', 'elementor-addon' ),
				),
				'description' => __( 'These products need a choice (size, colour ...) before they can be added. Automatic shows the options on the product page itself and a "Select options" link everywhere else, such as shop lists. In the editor, choose "Show the options here" to see the form.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'out_of_stock_text',
			array(
				'label'   => __( 'Out Of Stock Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Out of stock', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'hide_unavailable',
			array(
				'label'        => __( 'Hide When Out Of Stock', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Shows nothing instead of a disabled button.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Button
		 * =================================================== */
		$this->start_controls_section(
			'style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'              => __( 'Alignment', 'elementor-addon' ),
				'type'               => Controls_Manager::CHOOSE,
				'options'            => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'          => array( '{{WRAPPER}} .imagint-atc' => '--imagint-atc-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'stretch',
			array(
				'label'        => __( 'Full Width', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-atc-stretch-',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => $this->btn(),
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->btn() => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->btn() => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->btn( ':hover' ) . ', ' . $this->btn( ':focus-visible' ) => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->btn( ':hover' ) . ', ' . $this->btn( ':focus-visible' ) => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_border_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->btn( ':hover' ) . ', ' . $this->btn( ':focus-visible' ) => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_added', array( 'label' => __( 'Added', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color_added',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-atc__btn.is-added' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg_added',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-atc__btn.is-added' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'separator'  => 'before',
				'selectors'  => array( $this->btn() => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'selector' => $this->btn(),
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $this->btn() => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow',
				'selector' => $this->btn(),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 60 ) ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .imagint-atc__icon'     => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-atc__icon svg' => 'width: 1em; height: 1em;',
				),
				'condition'  => array( 'icon[value]!' => '' ),
			)
		);

		$this->add_responsive_control(
			'button_gap',
			array(
				'label'     => __( 'Space Between Icon And Text', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-atc__btn' => 'gap: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'icon[value]!' => '' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Quantity
		 * =================================================== */
		$this->start_controls_section(
			'style_quantity',
			array(
				'label'     => __( 'Quantity Box', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_quantity' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'qty_gap',
			array(
				'label'     => __( 'Space Between Quantity And Button', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-atc__row' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'qty_width',
			array(
				'label'      => __( 'Number Field Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 30, 'max' => 140 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-atc__qty-input' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'qty_height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 90 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-atc__qty' => 'min-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'qty_typography',
				'selector' => '{{WRAPPER}} .imagint-atc__qty-input, {{WRAPPER}} .imagint-atc .quantity .qty',
			)
		);

		$this->add_control(
			'qty_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-atc__qty'  => 'color: {{VALUE}};',
					'{{WRAPPER}} .imagint-atc__qty-input, {{WRAPPER}} .imagint-atc .quantity .qty' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'qty_btn_color',
			array(
				'label'     => __( '+ / − Button Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-atc .imagint-atc__qty-btn' => 'color: {{VALUE}};' ),
				'condition' => array( 'qty_buttons' => 'yes' ),
			)
		);

		$this->add_control(
			'qty_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-atc__qty, {{WRAPPER}} .imagint-atc .quantity .qty' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'qty_border',
				'selector' => '{{WRAPPER}} .imagint-atc__qty, {{WRAPPER}} .imagint-atc .quantity .qty',
			)
		);

		$this->add_responsive_control(
			'qty_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-atc__qty, {{WRAPPER}} .imagint-atc .quantity .qty' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: View cart link
		 * =================================================== */
		$this->start_controls_section(
			'style_view_cart',
			array(
				'label'     => __( '"View cart" Link', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'ajax'           => 'yes',
					'show_view_cart' => 'yes',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'vc_typography',
				'selector' => '{{WRAPPER}} .imagint-atc .added_to_cart',
			)
		);

		$this->add_control(
			'vc_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-atc .added_to_cart' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'vc_color_hover',
			array(
				'label'     => __( 'Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-atc .added_to_cart:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'vc_gap',
			array(
				'label'     => __( 'Space Above The Link', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-atc' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Buy Now button
		 * =================================================== */
		$this->start_controls_section(
			'style_buy_now',
			array(
				'label'     => __( 'Buy Now Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'buy_now' => 'yes' ),
			)
		);

		// Size, font and shape follow the Add to cart button. Only the colours differ.
		// a. / button. in front keeps these above the stylesheet's own look for the button.
		$buy = function ( $suffix = '' ) {
			return '{{WRAPPER}} .imagint-atc a.imagint-atc__btn--buy' . $suffix . ', {{WRAPPER}} .imagint-atc button.imagint-atc__btn--buy' . $suffix;
		};

		$this->start_controls_tabs( 'buy_now_tabs' );

		$this->start_controls_tab( 'buy_now_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'buy_now_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $buy() => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'buy_now_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $buy() => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'buy_now_border',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $buy() => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'buy_now_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'buy_now_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $buy( ':hover' ) . ', ' . $buy( ':focus-visible' ) => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'buy_now_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $buy( ':hover' ) . ', ' . $buy( ':focus-visible' ) => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'buy_now_border_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $buy( ':hover' ) . ', ' . $buy( ':focus-visible' ) => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		$this->register_sticky_controls();
	}

	/** Content + Style sections of the sticky bar. */
	private function register_sticky_controls() {
		$bar = '{{WRAPPER}} .imagint-atc-sticky';

		$this->start_controls_section(
			'section_sticky',
			array(
				'label' => __( 'Sticky Bar', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'sticky',
			array(
				'label'        => __( 'Sticky Bar When The Button Scrolls Away', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'A slim bar with the product, its price and an Add to cart button that slides in once the real button has scrolled out of view, and goes away when it is back. Its button presses the real one, so the quantity and the options chosen above still count. In the editor the bar is shown in place so you can style it.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'sticky_position',
			array(
				'label'     => __( 'Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'bottom',
				'options'   => array(
					'bottom' => __( 'Bottom of the screen', 'elementor-addon' ),
					'top'    => __( 'Top of the screen', 'elementor-addon' ),
				),
				'condition' => array( 'sticky' => 'yes' ),
			)
		);

		$this->add_control(
			'sticky_devices',
			array(
				'label'     => __( 'Show On', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'all',
				'options'   => array(
					'all'    => __( 'All screens', 'elementor-addon' ),
					'mobile' => __( 'Phones and tablets only', 'elementor-addon' ),
				),
				'condition' => array( 'sticky' => 'yes' ),
			)
		);

		$this->add_control(
			'sticky_image',
			array(
				'label'        => __( 'Show The Product Image', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'sticky' => 'yes' ),
			)
		);

		$this->add_control(
			'sticky_title',
			array(
				'label'        => __( 'Show The Product Name', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'sticky' => 'yes' ),
			)
		);

		$this->add_control(
			'sticky_price',
			array(
				'label'        => __( 'Show The Price', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'sticky' => 'yes' ),
			)
		);

		$this->add_control(
			'sticky_text',
			array(
				'label'       => __( 'Button Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Add to cart', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Products with choices (size, colour ...) show \"Select options\" instead, and the button takes the visitor up to the options.', 'elementor-addon' ),
				'condition'   => array( 'sticky' => 'yes' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'style_sticky',
			array(
				'label'     => __( 'Sticky Bar', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'sticky' => 'yes' ),
			)
		);

		$this->add_control(
			'sticky_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $bar => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sticky_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $bar => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sticky_typography',
				'selector' => $bar . ' .imagint-atc-sticky__title',
			)
		);

		$this->add_control(
			'sticky_btn_bg',
			array(
				'label'     => __( 'Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $bar . ' .imagint-atc-sticky__btn' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'sticky_btn_color',
			array(
				'label'     => __( 'Button Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $bar . ' .imagint-atc-sticky__btn' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'sticky_btn_radius',
			array(
				'label'      => __( 'Button Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( $bar . ' .imagint-atc-sticky__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'sticky_padding',
			array(
				'label'      => __( 'Bar Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( $bar . ' .imagint-atc-sticky__inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'sticky_max_width',
			array(
				'label'      => __( 'Content Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 300, 'max' => 1920 ),
					'%'  => array( 'min' => 30, 'max' => 100 ),
				),
				'selectors'  => array( $bar . ' .imagint-atc-sticky__inner' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'sticky_shadow',
				'selector' => $bar,
			)
		);

		$this->add_control(
			'sticky_z',
			array(
				'label'       => __( 'Z-Index', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 999999,
				'default'     => 9990,
				'description' => __( 'Raise it if a sticky header or chat button covers the bar.', 'elementor-addon' ),
				'selectors'   => array( $bar => 'z-index: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------- */

	private function is_editing() {
		return Plugin::$instance->editor->is_edit_mode() || Plugin::$instance->preview->is_preview_mode();
	}

	/** Post types that are templates, never real content. */
	private function template_types() {
		return array(
			'elementor_library',
			class_exists( 'Imagint_Theme_Builder' ) ? Imagint_Theme_Builder::CPT : 'imagint_template',
		);
	}

	/**
	 * Escaped HTML attributes from an array. Built by hand (not with
	 * add_render_attribute) because the same widget can be rendered many times
	 * in a Loop Grid, and Elementor keeps render attributes between renders.
	 *
	 * @param array $attrs name => value (a list of classes is joined with spaces).
	 * @return string
	 */
	private function attrs( array $attrs ) {
		$out = '';
		foreach ( $attrs as $name => $value ) {
			if ( is_array( $value ) ) {
				$value = implode( ' ', $value );
			}
			$out .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		return $out;
	}

	private function icon_html( $icon ) {
		if ( empty( $icon ) || empty( $icon['value'] ) ) {
			return '';
		}
		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		return '<span class="imagint-atc__icon">' . trim( ob_get_clean() ) . '</span>';
	}

	/**
	 * Inside of the button: icon + text.
	 *
	 * @param array  $settings Widget settings.
	 * @param string $text     Button text.
	 * @return string Safe HTML.
	 */
	private function button_inner( $settings, $text ) {
		$icon  = $this->icon_html( isset( $settings['icon'] ) ? $settings['icon'] : array() );
		$label = '<span class="imagint-atc__label">' . esc_html( $text ) . '</span>';

		if ( '' === $icon ) {
			return $label;
		}
		return 'after' === $settings['icon_position'] ? $label . $icon : $icon . $label;
	}

	/**
	 * The product to sell, or null.
	 *
	 * @param array $settings Widget settings.
	 * @return WC_Product|null
	 */
	private function resolve_product( array $settings ) {
		$editing = $this->is_editing();

		if ( 'specific' === $settings['product_source'] ) {
			$id = absint( $settings['product_id'] );
			if ( ! $id ) {
				return null;
			}
			return $this->usable_product( wc_get_product( $id ), $editing );
		}

		$post = get_post();

		if ( $post && 'product' === $post->post_type ) {
			return $this->usable_product( wc_get_product( $post->ID ), true );
		}

		// A template (or any page while editing): designers get a preview product.
		$is_template = $post && in_array( $post->post_type, $this->template_types(), true );
		if ( $editing || ( $is_template && current_user_can( 'edit_posts' ) ) ) {
			return $this->get_preview_product( $settings );
		}

		return null;
	}

	/**
	 * Only products visitors may buy: published ones (drafts and private products
	 * only for people who can edit them). Variations are swapped for their parent.
	 *
	 * @param WC_Product|false|null $product Product.
	 * @param bool                  $lenient Skip the status check (current product of the page).
	 * @return WC_Product|null
	 */
	private function usable_product( $product, $lenient ) {
		if ( ! $product instanceof WC_Product ) {
			return null;
		}
		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
			if ( ! $product instanceof WC_Product ) {
				return null;
			}
		}
		if ( ! $lenient && 'publish' !== $product->get_status() && ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return null;
		}
		return $product;
	}

	private function get_preview_product( array $settings ) {
		$id = isset( $settings['preview_product_id'] ) ? absint( $settings['preview_product_id'] ) : 0;
		if ( $id ) {
			$chosen = $this->usable_product( wc_get_product( $id ), false );
			if ( $chosen ) {
				return $chosen;
			}
		}

		static $latest = null;
		if ( null === $latest ) {
			$latest = false;
			$found  = wc_get_products(
				array(
					'limit'   => 1,
					'status'  => 'publish',
					'orderby' => 'date',
					'order'   => 'DESC',
					'return'  => 'objects',
				)
			);
			if ( ! empty( $found ) ) {
				$latest = $found[0];
			}
		}
		return $latest ? $latest : null;
	}

	/** Quantity box markup. */
	private function qty_html( $settings, $min, $max, $step, $value ) {
		$buttons = 'yes' === $settings['qty_buttons'];

		$html  = '<div class="imagint-atc__qty">';
		$html .= $buttons ? '<button type="button" class="imagint-atc__qty-btn" data-dir="-1" aria-label="' . esc_attr__( 'Decrease quantity', 'elementor-addon' ) . '">&minus;</button>' : '';
		$html .= '<input type="number" class="imagint-atc__qty-input" inputmode="numeric"'
			. ' value="' . esc_attr( $value ) . '"'
			. ' min="' . esc_attr( $min ) . '"'
			. ( $max > 0 ? ' max="' . esc_attr( $max ) . '"' : '' )
			. ' step="' . esc_attr( $step ) . '"'
			. ' aria-label="' . esc_attr__( 'Product quantity', 'elementor-addon' ) . '">';
		$html .= $buttons ? '<button type="button" class="imagint-atc__qty-btn" data-dir="1" aria-label="' . esc_attr__( 'Increase quantity', 'elementor-addon' ) . '">&plus;</button>' : '';
		$html .= '</div>';

		return $html;
	}

	/* ------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------- */

	protected function render() {
		$this->render_main();
		$this->render_sticky();
	}

	/**
	 * The sticky bar. It is printed next to the real button and moved to the end
	 * of <body> by add-to-cart-sticky.js (a fixed bar breaks inside parents that
	 * have a transform). It sits in copies of Elementor's wrapper classes so the
	 * Style tab still reaches it after the move.
	 */
	private function render_sticky() {
		$settings = $this->get_settings_for_display();
		if ( 'yes' !== $settings['sticky'] || ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$product = $this->resolve_product( $settings );
		if ( ! $product ) {
			return;
		}

		$is_edit = $this->is_editing();
		$type    = $product->get_type();
		if ( ! $product->is_in_stock() && 'external' !== $type ) {
			return;
		}

		// Simple products are added by pressing the real button. Everything else needs a choice first.
		$simple = 'simple' === $type && $product->is_purchasable();
		$text   = $simple
			? ( '' !== trim( (string) $settings['sticky_text'] ) ? $settings['sticky_text'] : __( 'Add to cart', 'elementor-addon' ) )
			: ( 'external' === $type ? $product->add_to_cart_text() : __( 'Select options', 'elementor-addon' ) );

		wp_enqueue_script( 'add-to-cart-sticky-script' );

		$classes = array( 'imagint-atc-sticky', 'imagint-atc-sticky--' . ( 'top' === $settings['sticky_position'] ? 'top' : 'bottom' ) );
		if ( 'mobile' === $settings['sticky_devices'] ) {
			$classes[] = 'imagint-atc-sticky--mobile';
		}
		if ( $is_edit ) {
			$classes[] = 'is-static';
		}

		$doc    = Plugin::$instance->documents->get_current();
		$doc_id = $doc ? (int) $doc->get_main_id() : (int) get_the_ID();

		echo '<div class="elementor elementor-' . $doc_id . ' imagint-atc-sticky-holder" data-sticky-for="' . esc_attr( $this->get_id() ) . '">';
		echo '<div class="elementor-element elementor-element-' . esc_attr( $this->get_id() ) . '">';
		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" role="region" aria-label="' . esc_attr__( 'Add to cart', 'elementor-addon' ) . '">';
		echo '<div class="imagint-atc-sticky__inner">';

		if ( 'yes' === $settings['sticky_image'] ) {
			echo '<span class="imagint-atc-sticky__img">' . wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) ) . '</span>';
		}

		echo '<span class="imagint-atc-sticky__info">';
		if ( 'yes' === $settings['sticky_title'] ) {
			echo '<span class="imagint-atc-sticky__title">' . esc_html( $product->get_name() ) . '</span>';
		}
		if ( 'yes' === $settings['sticky_price'] ) {
			echo '<span class="imagint-atc-sticky__price">' . wp_kses_post( $product->get_price_html() ) . '</span>';
		}
		echo '</span>';

		$mode = ( $simple || 'external' === $type ) ? 'press' : 'scroll';
		echo '<button type="button" class="imagint-atc-sticky__btn" data-mode="' . esc_attr( $mode ) . '">' . esc_html( $text ) . '</button>';

		echo '</div></div></div></div>';
	}

	protected function render_main() {
		$settings = $this->get_settings_for_display();
		$is_edit  = $this->is_editing();

		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
			if ( $is_edit ) {
				echo '<div class="imagint-atc-notice">' . esc_html__( 'WooCommerce Add to Cart: WooCommerce is not active. Install and activate the WooCommerce plugin to use this widget.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$product = $this->resolve_product( $settings );

		if ( ! $product ) {
			if ( $is_edit ) {
				$this->render_placeholder( $settings );
			}
			return;
		}

		$type     = $product->get_type();
		$in_stock = $product->is_in_stock();

		/* ---- Out of stock ---- */
		if ( ! $in_stock && 'external' !== $type ) {
			if ( 'yes' === $settings['hide_unavailable'] ) {
				if ( $is_edit ) {
					echo '<div class="imagint-atc-notice">' . esc_html__( 'This product is out of stock, so the button is hidden for visitors.', 'elementor-addon' ) . '</div>';
				}
				return;
			}
			$text = '' !== trim( (string) $settings['out_of_stock_text'] ) ? $settings['out_of_stock_text'] : __( 'Out of stock', 'elementor-addon' );
			echo '<div class="imagint-atc imagint-atc--unavailable">';
			echo '<div class="imagint-atc__row"><div class="imagint-atc__action">';
			echo '<button type="button" class="imagint-atc__btn is-disabled" disabled>' . $this->button_inner( $settings, $text ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
			echo '</div></div></div>';
			return;
		}

		/* ---- Variable / grouped / other types: full form or link ---- */
		$is_simple   = 'simple' === $type && $product->is_purchasable();
		$is_external = 'external' === $type;

		if ( ! $is_simple && ! $is_external ) {
			$mode = $settings['complex_mode'];
			if ( 'auto' === $mode ) {
				$mode = ( is_singular( 'product' ) && (int) get_queried_object_id() === (int) $product->get_id() ) ? 'form' : 'link';
			}
			$hook = 'woocommerce_' . $type . '_add_to_cart';

			if ( 'simple' !== $type && 'form' === $mode && has_action( $hook ) ) {
				$this->render_form( $product, $hook, $settings );
				return;
			}
		}

		/* ---- Link buttons: variable / grouped / external / not purchasable ---- */
		if ( ! $is_simple ) {
			$text = $product->add_to_cart_text();
			$url  = $product->add_to_cart_url();
			$rel  = ( $is_external && ! $is_edit ) ? 'nofollow noopener' : 'nofollow';
			$link = $this->attrs(
				array(
					'class' => 'imagint-atc__btn product_type_' . $type,
					'href'  => $is_edit ? '#' : $url,
					'rel'   => $rel,
				)
			);
			echo '<div class="imagint-atc imagint-atc--link"><div class="imagint-atc__row"><div class="imagint-atc__action">';
			echo '<a' . $link . '>' . $this->button_inner( $settings, $text ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
			echo '</div></div></div>';
			return;
		}

		/* ---- Simple product: real add-to-cart button ---- */
		$min  = max( 1, (float) $product->get_min_purchase_quantity() );
		$max  = (float) $product->get_max_purchase_quantity(); // -1 = no limit.
		$step = max( 1, (float) apply_filters( 'woocommerce_quantity_input_step', 1, $product ) );
		$qty  = max( $min, absint( $settings['default_qty'] ) );
		if ( $max > 0 ) {
			$qty = min( $qty, $max );
		}
		$show_qty = 'yes' === $settings['show_quantity'] && ( $max < 0 || $max > $min );

		$ajax = 'yes' === $settings['ajax'] && ! $is_edit && $product->supports( 'ajax_add_to_cart' );
		$text = '' !== trim( (string) $settings['button_text'] ) ? $settings['button_text'] : $product->add_to_cart_text();

		$url = $product->add_to_cart_url();
		if ( $qty > 1 ) {
			$url = add_query_arg( 'quantity', $qty, $url );
		}

		$btn_classes = array( 'imagint-atc__btn', 'add_to_cart_button', 'product_type_simple' );
		if ( $ajax ) {
			$btn_classes[] = 'ajax_add_to_cart';
		}

		$button_attrs = $this->attrs(
			array(
				'class'            => $btn_classes,
				'href'             => $is_edit ? '#' : $url,
				'data-quantity'    => $qty,
				'data-product_id'  => $product->get_id(),
				'data-product_sku' => $product->get_sku(),
				'aria-label'       => wp_strip_all_tags( $product->add_to_cart_description() ),
				'rel'              => 'nofollow',
			)
		);

		// Lets WooCommerce add the product in the background and fire "added_to_cart".
		if ( $ajax ) {
			wp_enqueue_script( 'wc-add-to-cart' );
		}

		$classes = array( 'imagint-atc', 'imagint-atc--simple' );
		if ( $show_qty && 'column' === $settings['qty_layout'] ) {
			$classes[] = 'imagint-atc--qty-col';
		}
		if ( 'yes' !== $settings['show_view_cart'] ) {
			$classes[] = 'imagint-atc--no-viewcart';
		}

		// Buy now: same add-to-cart link plus a flag that sends the visitor on to the checkout (or cart).
		$buy_html = '';
		if ( 'yes' === $settings['buy_now'] ) {
			$classes[] = 'imagint-atc--has-buy';
			if ( 'below' === $settings['buy_now_layout'] ) {
				$classes[] = 'imagint-atc--buy-below';
			}
			$buy_url  = add_query_arg( Imagint_Buy_Now::PARAM, $this->buy_now_value( $settings ), $url );
			$buy_text = '' !== trim( (string) $settings['buy_now_text'] ) ? $settings['buy_now_text'] : __( 'Buy now', 'elementor-addon' );
			$buy_html = '<a' . $this->attrs(
				array(
					'class' => 'imagint-atc__btn imagint-atc__btn--buy',
					'href'  => $is_edit ? '#' : $buy_url,
					'rel'   => 'nofollow',
				)
			) . '>' . $this->button_inner_plain( $buy_text ) . '</a>';
		}

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"'
			. ' data-added-text="' . esc_attr( 'yes' === $settings['ajax'] ? (string) $settings['added_text'] : '' ) . '"'
			. ' data-added-reset="' . esc_attr( 'yes' === $settings['added_reset'] ? 'yes' : 'no' ) . '">';
		echo '<div class="imagint-atc__row">';

		if ( $show_qty ) {
			echo $this->qty_html( $settings, $min, $max, $step, $qty ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}

		echo '<div class="imagint-atc__action">';
		echo '<a' . $button_attrs . '>' . $this->button_inner( $settings, $text ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		echo $buy_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
		echo '</div></div></div>';
	}

	/** The value the Buy now button adds to the request: 1 = checkout, 2 = cart. */
	private function buy_now_value( array $settings ) {
		return ( isset( $settings['buy_now_go'] ) && 'cart' === $settings['buy_now_go'] ) ? Imagint_Buy_Now::GO_CART : Imagint_Buy_Now::GO_CHECKOUT;
	}

	/** Text only (the Buy now button has no icon). */
	private function button_inner_plain( $text ) {
		return '<span class="imagint-atc__label">' . esc_html( $text ) . '</span>';
	}

	/**
	 * WooCommerce's own options form (variable and grouped products, and the
	 * types added by other plugins).
	 *
	 * @param WC_Product $product Product.
	 * @param string     $hook    Action that prints the form.
	 */
	private function render_form( $product, $hook, array $settings = array() ) {
		$prev = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;

		// Buy now inside the options form: a second submit button. It has the WooCommerce button class, so
		// WooCommerce's own script keeps it switched off until a variation is chosen. It sends the same
		// add-to-cart value, and the flag in the form address tells Imagint_Buy_Now where to go afterwards.
		$buy_cb = null;
		if ( isset( $settings['buy_now'] ) && 'yes' === $settings['buy_now'] && ! $this->is_editing() ) {
			$buy_text = ! empty( $settings['buy_now_text'] ) ? $settings['buy_now_text'] : __( 'Buy now', 'elementor-addon' );
			$buy_val  = $this->buy_now_value( $settings );
			$buy_id   = (int) $product->get_id();
			$buy_cb   = function () use ( $buy_text, $buy_val, $buy_id ) {
				printf(
					'<button type="submit" name="add-to-cart" value="%1$d" formaction="%2$s" class="single_add_to_cart_button button imagint-atc__btn imagint-atc__btn--buy">%3$s</button>',
					$buy_id,
					esc_attr( '?' . Imagint_Buy_Now::PARAM . '=' . $buy_val ),
					'<span class="imagint-atc__label">' . esc_html( $buy_text ) . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here.
				);
			};
			add_action( 'woocommerce_after_add_to_cart_button', $buy_cb, 20 );
		}

		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		echo '<div class="imagint-atc imagint-atc--form">';
		try {
			do_action( $hook );
		} finally {
			if ( $buy_cb ) {
				remove_action( 'woocommerce_after_add_to_cart_button', $buy_cb, 20 );
			}
			if ( $prev ) {
				$GLOBALS['product'] = $prev; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			} else {
				unset( $GLOBALS['product'] );
			}
		}
		echo '</div>';
	}

	/**
	 * Editor only: a sample button when there is no product to show yet, so the
	 * Style tab can still be previewed.
	 *
	 * @param array $settings Widget settings.
	 */
	private function render_placeholder( array $settings ) {
		$text = '' !== trim( (string) $settings['button_text'] ) ? $settings['button_text'] : __( 'Add to cart', 'elementor-addon' );

		$classes = array( 'imagint-atc', 'imagint-atc--simple' );
		if ( 'yes' === $settings['show_quantity'] && 'column' === $settings['qty_layout'] ) {
			$classes[] = 'imagint-atc--qty-col';
		}

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"><div class="imagint-atc__row">';
		if ( 'yes' === $settings['show_quantity'] ) {
			echo $this->qty_html( $settings, 1, -1, 1, max( 1, absint( $settings['default_qty'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}
		echo '<div class="imagint-atc__action"><a href="#" class="imagint-atc__btn">' . $this->button_inner( $settings, $text ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		echo '</div></div>';

		$msg = 'specific' === $settings['product_source']
			? __( 'Sample button. Type a Product ID to sell a real product.', 'elementor-addon' )
			: __( 'Sample button. No product was found to preview: add a product in WooCommerce, or place this widget on a product page or in a Loop Grid item that shows products.', 'elementor-addon' );
		echo '<div class="imagint-atc-notice">' . esc_html( $msg ) . '</div>';
	}
}
