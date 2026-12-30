<?php
/**
 * WooCommerce Mini Cart Widget
 *
 * A cart button (icon, item count, optional total) that opens the shopping
 * cart in a side panel or a dropdown. The cart is WooCommerce's own mini cart,
 * so products can be removed there and it updates itself when something is
 * added, without reloading the page.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Mini_Cart_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_mini_cart';
	}

	public function get_title() {
		return __( 'WooCommerce Mini Cart', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-cart';
	}

	public function get_keywords() {
		return array( 'cart', 'mini cart', 'basket', 'woocommerce', 'shop', 'checkout', 'bag', 'store' );
	}

	public function get_script_depends() {
		return array( 'mini-cart-script' );
	}

	public function get_style_depends() {
		return array( 'mini-cart-style' );
	}

	private function get_icon_html( $icon ) {
		ob_start();
		if ( ! empty( $icon ) && ! empty( $icon['value'] ) ) {
			Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		} else {
			// Built-in cart icon, so the button is never empty.
			echo '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.4 12.2a1.6 1.6 0 0 0 1.6 1.3h8.7a1.6 1.6 0 0 0 1.6-1.2L21 8H6"/></svg>';
		}
		return trim( ob_get_clean() );
	}

	protected function register_controls() {

		/* =====================================================
		 * CONTENT: Cart button
		 * =================================================== */
		$this->start_controls_section(
			'section_button',
			array(
				'label' => __( 'Cart Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'Leave empty to use the built-in cart icon.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'e.g. Cart', 'elementor-addon' ),
				'description' => __( 'Optional word shown next to the icon. Leave empty to show only the icon.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show Item Count', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'A small badge with the number of items in the cart.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'hide_empty_count',
			array(
				'label'        => __( 'Hide Badge When Empty', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'show_total',
			array(
				'label'        => __( 'Show Cart Total', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Shows the price of everything in the cart next to the icon.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Cart panel
		 * =================================================== */
		$this->start_controls_section(
			'section_panel',
			array(
				'label' => __( 'Cart Panel', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'panel_type',
			array(
				'label'       => __( 'When Clicked', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'side',
				'options'     => array(
					'side'     => __( 'Open a side panel', 'elementor-addon' ),
					'dropdown' => __( 'Open a small drop-down', 'elementor-addon' ),
					'link'     => __( 'Go to the Cart page', 'elementor-addon' ),
				),
				'description' => __( 'The side panel slides in from the edge of the screen. The drop-down opens right under the button. "Go to the Cart page" does not show a mini cart at all.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'side_position',
			array(
				'label'     => __( 'Slide In From', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'right' => __( 'Right', 'elementor-addon' ),
					'left'  => __( 'Left', 'elementor-addon' ),
				),
				'condition' => array( 'panel_type' => 'side' ),
			)
		);

		$this->add_control(
			'dropdown_align',
			array(
				'label'     => __( 'Drop-down Aligns To', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'right' => __( 'Right edge of the button', 'elementor-addon' ),
					'left'  => __( 'Left edge of the button', 'elementor-addon' ),
				),
				'condition' => array( 'panel_type' => 'dropdown' ),
			)
		);

		$this->add_control(
			'panel_title',
			array(
				'label'       => __( 'Panel Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Your cart', 'elementor-addon' ),
				'description' => __( 'Heading at the top of the panel. Leave empty to hide it.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'panel_type!' => 'link' ),
			)
		);

		$this->add_control(
			'open_on_add',
			array(
				'label'        => __( 'Open When A Product Is Added', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Opens the panel by itself when a visitor adds a product with an "Add to cart" button that does not reload the page (for example in shop lists).', 'elementor-addon' ),
				'condition'    => array( 'panel_type!' => 'link' ),
			)
		);

		$this->add_control(
			'show_overlay',
			array(
				'label'        => __( 'Dim The Page Behind', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Clicking the dimmed area closes the panel.', 'elementor-addon' ),
				'condition'    => array( 'panel_type' => 'side' ),
			)
		);

		$this->add_control(
			'lock_scroll',
			array(
				'label'        => __( 'Stop Page Scrolling While Open', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'panel_type' => 'side' ),
			)
		);

		$this->add_control(
			'editor_open',
			array(
				'label'        => __( 'Keep Open In The Editor', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Only for the editor, so you can style the panel. Visitors never see this.', 'elementor-addon' ),
				'condition'    => array( 'panel_type!' => 'link' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Panel buttons (View cart / Checkout)
		 * =================================================== */
		$this->start_controls_section(
			'section_panel_buttons',
			array(
				'label'     => __( 'Panel Buttons', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'panel_type!' => 'link' ),
			)
		);

		$this->add_control(
			'show_view_cart_btn',
			array(
				'label'        => __( 'Show "View Cart" Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'The button that goes to the Cart page.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_checkout_btn',
			array(
				'label'        => __( 'Show "Checkout" Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'The button that goes to the Checkout page.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'buttons_bottom',
			array(
				'label'        => __( 'Pin Buttons To The Bottom', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Keeps the total and the buttons at the very bottom of the side panel. Only the product list scrolls when the cart is long.', 'elementor-addon' ),
				'condition'    => array( 'panel_type' => 'side' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Free shipping progress bar
		 * =================================================== */
		$this->start_controls_section(
			'section_free_shipping',
			array(
				'label'     => __( 'Free Shipping Bar', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'panel_type!' => 'link' ),
			)
		);

		$this->add_control(
			'fs_enable',
			array(
				'label'        => __( 'Show Free Shipping Bar', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'A progress bar at the top of the cart panel that shows how much more the visitor must spend to get free shipping. It updates by itself when the cart changes.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'fs_mode',
			array(
				'label'       => __( 'Free Shipping Amount', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'custom',
				'options'     => array(
					'custom' => __( 'Type my own amount', 'elementor-addon' ),
					'auto'   => __( 'Use the WooCommerce Free Shipping setting', 'elementor-addon' ),
				),
				'description' => __( 'The second choice reads the minimum order amount of the Free Shipping method in WooCommerce > Settings > Shipping, for the visitor\'s shipping zone. If none is found, the amount below is used.', 'elementor-addon' ),
				'condition'   => array( 'fs_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'fs_threshold',
			array(
				'label'       => __( 'Free Shipping From', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 100,
				'min'         => 0,
				'step'        => 1,
				'description' => __( 'Order amount, in your shop currency, from which shipping is free.', 'elementor-addon' ),
				'condition'   => array( 'fs_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'fs_use_discounts',
			array(
				'label'        => __( 'Subtract Coupon Discounts', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'On: the amount after coupons is compared with the free shipping amount. Off: the amount before coupons is used.', 'elementor-addon' ),
				'condition'    => array( 'fs_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'fs_show_empty',
			array(
				'label'        => __( 'Show When The Cart Is Empty', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Shows the bar at 0% in an empty cart, as an invitation to start shopping. In the editor the bar always shows so you can style it.', 'elementor-addon' ),
				'condition'    => array( 'fs_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'fs_msg_progress',
			array(
				'label'       => __( 'Message While Shopping', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Add {amount} more to get free shipping!', 'elementor-addon' ),
				'description' => __( '{amount} is replaced by what is still missing, for example RM25.00.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'fs_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'fs_msg_success',
			array(
				'label'       => __( 'Message When Unlocked', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'You have free shipping!', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'fs_enable' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: You may also like
		 * =================================================== */
		$this->start_controls_section(
			'section_xs',
			array(
				'label'     => __( 'You May Also Like', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'panel_type!' => 'link' ),
			)
		);

		$this->add_control(
			'xs_enable',
			array(
				'label'        => __( 'Show Suggestions', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'A few products that go with what is in the cart, between the product list and the total. They follow the cart: an added product leaves the list. They are loaded the first time the visitor opens the cart, so no page gets slower.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'xs_source',
			array(
				'label'       => __( 'Products To Offer', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'cross',
				'options'     => array(
					'cross'   => __( 'Cross-sells of the products in the cart', 'elementor-addon' ),
					'upsell'  => __( 'Upsells of the products in the cart', 'elementor-addon' ),
					'crossup' => __( 'Both', 'elementor-addon' ),
				),
				'description' => __( 'Set them on each product under Product data > Linked products. Products that are already in the cart are never offered, and nothing is shown when there is nothing to offer.', 'elementor-addon' ),
				'condition'   => array( 'xs_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'xs_heading',
			array(
				'label'     => __( 'Heading', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'You may also like', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'xs_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'xs_limit',
			array(
				'label'     => __( 'How Many Products', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 6,
				'default'   => 3,
				'condition' => array( 'xs_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'xs_show',
			array(
				'label'       => __( 'Show On Each Product', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'image', 'title', 'price', 'button' ),
				'options'     => array(
					'image'  => __( 'Picture', 'elementor-addon' ),
					'title'  => __( 'Name', 'elementor-addon' ),
					'rating' => __( 'Star rating', 'elementor-addon' ),
					'price'  => __( 'Price', 'elementor-addon' ),
					'button' => __( 'Add to cart button', 'elementor-addon' ),
				),
				'condition'   => array( 'xs_enable' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Button
		 * =================================================== */
		$this->start_controls_section(
			'style_button',
			array(
				'label' => __( 'Cart Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'button_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .imagint-mc__trigger-wrap' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 80 ) ),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-mc__icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-mc__icon svg' => 'width: 1em; height: 1em;',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'label'    => __( 'Text / Total Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-mc__text, {{WRAPPER}} .imagint-mc__total',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__trigger' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__trigger' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mc__trigger:hover, {{WRAPPER}} .imagint-mc__trigger:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mc__trigger:hover, {{WRAPPER}} .imagint-mc__trigger:focus-visible' => 'background-color: {{VALUE}};',
				),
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
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__trigger' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'button_gap',
			array(
				'label'     => __( 'Space Between Icon And Text', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'   => array( 'size' => 8, 'unit' => 'px' ),
				'selectors' => array( '{{WRAPPER}} .imagint-mc__trigger' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .imagint-mc__trigger',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__trigger' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Count badge
		 * =================================================== */
		$this->start_controls_section(
			'style_badge',
			array(
				'label'     => __( 'Count Badge', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .imagint-mc__count' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5383b',
				'selectors' => array( '{{WRAPPER}} .imagint-mc__count' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'badge_size',
			array(
				'label'     => __( 'Badge Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 12, 'max' => 40 ) ),
				'default'   => array( 'size' => 18, 'unit' => 'px' ),
				'selectors' => array( '{{WRAPPER}} .imagint-mc__count' => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'badge_typography',
				'selector' => '{{WRAPPER}} .imagint-mc__count',
			)
		);

		$this->add_control(
			'badge_inline',
			array(
				'label'        => __( 'Place Badge Beside The Icon', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'By default the badge sits on the top corner of the icon. Switch on to place it next to the icon instead.', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'badge_x',
			array(
				'label'      => __( 'Move Badge Sideways', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => -30, 'max' => 30 ) ),
				'default'    => array( 'size' => 0, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__icon-wrap .imagint-mc__count' => 'right: calc(-0.4em - {{SIZE}}{{UNIT}});' ),
				'condition'  => array( 'badge_inline!' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'badge_y',
			array(
				'label'      => __( 'Move Badge Up Or Down', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => -30, 'max' => 30 ) ),
				'default'    => array( 'size' => 0, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__icon-wrap .imagint-mc__count' => 'top: calc(-0.5em + {{SIZE}}{{UNIT}});' ),
				'condition'  => array( 'badge_inline!' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Panel
		 * =================================================== */
		$this->start_controls_section(
			'style_panel',
			array(
				'label'     => __( 'Cart Panel', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'panel_type!' => 'link' ),
			)
		);

		$this->add_responsive_control(
			'panel_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 240, 'max' => 800 ),
					'vw' => array( 'min' => 30, 'max' => 100 ),
				),
				'default'    => array( 'size' => 400, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__panel' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'panel_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .imagint-mc__panel' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'panel_text',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__panel' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'panel_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .imagint-mc__panel',
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Dim Color (behind the panel)', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(0,0,0,0.45)',
				'selectors' => array( '{{WRAPPER}} .imagint-mc__overlay' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'panel_type' => 'side' ),
			)
		);

		$this->add_control(
			'heading_title',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .imagint-mc__title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'close_color',
			array(
				'label'     => __( 'Close Button Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__close' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Free shipping bar
		 * =================================================== */
		$this->start_controls_section(
			'style_fs',
			array(
				'label'     => __( 'Free Shipping Bar', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'panel_type!' => 'link',
					'fs_enable'   => 'yes',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'fs_typography',
				'label'    => __( 'Message Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-mc__fs-text',
			)
		);

		$this->add_control(
			'fs_text_color',
			array(
				'label'     => __( 'Message Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__fs-text' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'fs_text_color_done',
			array(
				'label'     => __( 'Message Color When Unlocked', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__fs.is-unlocked .imagint-mc__fs-text' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'fs_track_color',
			array(
				'label'     => __( 'Bar Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__fs-track' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'fs_fill_color',
			array(
				'label'     => __( 'Bar Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2b8a3e',
				'selectors' => array( '{{WRAPPER}} .imagint-mc__fs-fill' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'fs_fill_color_done',
			array(
				'label'     => __( 'Bar Color When Unlocked', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__fs.is-unlocked .imagint-mc__fs-fill' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'fs_height',
			array(
				'label'     => __( 'Bar Thickness', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 2, 'max' => 24 ) ),
				'default'   => array( 'size' => 8, 'unit' => 'px' ),
				'selectors' => array( '{{WRAPPER}} .imagint-mc__fs-track' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'fs_radius',
			array(
				'label'     => __( 'Bar Corner Radius', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 24 ) ),
				'default'   => array( 'size' => 999, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-mc__fs-track, {{WRAPPER}} .imagint-mc__fs-fill' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'fs_bg',
			array(
				'label'     => __( 'Box Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .imagint-mc__fs' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'fs_padding',
			array(
				'label'      => __( 'Box Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__fs' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'fs_margin',
			array(
				'label'      => __( 'Box Margin', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__fs' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'fs_box_border',
				'selector' => '{{WRAPPER}} .imagint-mc__fs',
			)
		);

		$this->add_responsive_control(
			'fs_box_radius',
			array(
				'label'      => __( 'Box Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__fs' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Products in the cart
		 * =================================================== */
		$this->start_controls_section(
			'style_items',
			array(
				'label'     => __( 'Products In The Cart', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'panel_type!' => 'link' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'item_typography',
				'label'    => __( 'Product Name Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .woocommerce-mini-cart-item > a:not(.remove)',
			)
		);

		$this->add_control(
			'item_color',
			array(
				'label'     => __( 'Product Name Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .woocommerce-mini-cart-item > a:not(.remove)' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price And Quantity Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .woocommerce-mini-cart-item .quantity, {{WRAPPER}} .woocommerce-mini-cart__total' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'thumb_size',
			array(
				'label'     => __( 'Product Picture Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 30, 'max' => 140 ) ),
				'default'   => array( 'size' => 64, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}}' => '--imc-img: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .woocommerce-mini-cart-item img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; object-fit: cover;',
				),
			)
		);

		$this->add_control(
			'remove_color',
			array(
				'label'     => __( 'Remove (×) Button Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .woocommerce-mini-cart-item a.remove' => 'color: {{VALUE}} !important;' ),
			)
		);

		$this->add_control(
			'divider_color',
			array(
				'label'     => __( 'Line Between Products', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .woocommerce-mini-cart-item' => 'border-bottom-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Cart buttons (View cart / Checkout)
		 * =================================================== */
		$this->start_controls_section(
			'style_cart_buttons',
			array(
				'label'     => __( 'View Cart And Checkout Buttons', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'panel_type!' => 'link' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'cb_typography',
				'selector' => '{{WRAPPER}} .woocommerce-mini-cart__buttons a.button',
			)
		);

		$this->add_control(
			'cb_heading_view',
			array(
				'label' => __( 'View Cart Button', 'elementor-addon' ),
				'type'  => Controls_Manager::HEADING,
			)
		);
		$this->add_control(
			'cb_view_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .woocommerce-mini-cart__buttons a.button:not(.checkout)' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'cb_view_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .woocommerce-mini-cart__buttons a.button:not(.checkout)' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cb_heading_checkout',
			array(
				'label'     => __( 'Checkout Button', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'cb_checkout_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .woocommerce-mini-cart__buttons a.checkout' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'cb_checkout_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .woocommerce-mini-cart__buttons a.checkout' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cb_hover_note',
			array(
				'label'     => __( 'Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'cb_hover_opacity',
			array(
				'label'       => __( 'Fade On Hover', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0.4, 'max' => 1, 'step' => 0.05 ) ),
				'default'     => array( 'size' => 0.85, 'unit' => 'px' ),
				'description' => __( 'How see-through the buttons get when the mouse is over them. 1 means no change.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .woocommerce-mini-cart__buttons a.button:hover' => 'opacity: {{SIZE}};' ),
			)
		);

		$this->add_responsive_control(
			'cb_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .woocommerce-mini-cart__buttons a.button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: You may also like
		 * =================================================== */
		$this->start_controls_section(
			'style_xs',
			array(
				'label'     => __( 'You May Also Like', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'panel_type!' => 'link',
					'xs_enable'   => 'yes',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'xs_heading_typography',
				'label'    => __( 'Heading Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-mc__xs .imagint-pc__heading',
			)
		);
		$this->add_control(
			'xs_heading_color',
			array(
				'label'     => __( 'Heading Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__xs .imagint-pc__heading' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'xs_title_typography',
				'label'     => __( 'Name Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .imagint-mc__xs .imagint-pc__title',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'xs_title_color',
			array(
				'label'     => __( 'Name Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__xs .imagint-pc__title a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'xs_price_color',
			array(
				'label'     => __( 'Price Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-mc__xs .imagint-pc__price' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'xs_image_width',
			array(
				'label'      => __( 'Picture Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 32, 'max' => 140 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc__xs' => '--imc-xs-img: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->add_responsive_control(
			'xs_gap',
			array(
				'label'      => __( 'Space Between Products', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-mc .imagint-mc__xs .imagint-pc__list' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'xs_btn_bg',
			array(
				'label'     => __( 'Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-mc__xs .imagint-pc__action .button, {{WRAPPER}} .imagint-mc__xs .imagint-pc__action .button:hover' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'xs_btn_color',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mc__xs .imagint-pc__action .button, {{WRAPPER}} .imagint-mc__xs .imagint-pc__action .button:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Free shipping progress bar, drawn once here and then redrawn by
	 * mini-cart.js from the numbers in the .imagint-mc__fs-data fragment.
	 *
	 * @param array $settings Widget settings.
	 * @param bool  $is_edit  True in the Elementor editor.
	 */
	private function render_free_shipping_bar( $settings, $is_edit ) {
		$mode      = 'auto' === $settings['fs_mode'] ? 'auto' : 'custom';
		$custom    = max( 0, (float) $settings['fs_threshold'] );
		$discounts = 'yes' === $settings['fs_use_discounts'] ? 'yes' : 'no';
		$show_empty = ( $is_edit || 'yes' === $settings['fs_show_empty'] ) ? 'yes' : 'no';
		$msg_go    = trim( (string) $settings['fs_msg_progress'] );
		$msg_done  = trim( (string) $settings['fs_msg_success'] );

		$currency = array(
			'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'decimals' => (int) wc_get_price_decimals(),
			'decimal'  => wc_get_price_decimal_separator(),
			'thousand' => wc_get_price_thousand_separator(),
			'format'   => get_woocommerce_price_format(),
		);

		// First paint on the server; the script takes over right away.
		$v         = Mini_Cart_Fragments::fs_values();
		$threshold = ( 'auto' === $mode && $v['auto'] > 0 ) ? $v['auto'] : $custom;
		$value     = 'yes' === $discounts ? $v['net'] : $v['subtotal'];
		$unlocked  = $v['count'] > 0 && ( $v['coupon'] || ( $threshold > 0 && $value >= $threshold ) );
		$percent   = $unlocked ? 100 : ( $threshold > 0 ? min( 100, max( 0, $value / $threshold * 100 ) ) : 0 );
		$hide      = $threshold <= 0 || ! $v['needs'] || ( 0 === $v['count'] && 'yes' !== $show_empty );
		$remaining = max( 0, $threshold - $value );
		$amount    = html_entity_decode( wp_strip_all_tags( wc_price( $remaining ) ), ENT_QUOTES, 'UTF-8' );
		$text      = $unlocked ? $msg_done : str_replace( '{amount}', $amount, $msg_go );

		echo '<div class="imagint-mc__fs' . ( $unlocked ? ' is-unlocked' : '' ) . '"'
			. ( $hide ? ' hidden' : '' )
			. ' data-mode="' . esc_attr( $mode ) . '"'
			. ' data-threshold="' . esc_attr( $custom ) . '"'
			. ' data-discounts="' . esc_attr( $discounts ) . '"'
			. ' data-show-empty="' . esc_attr( $show_empty ) . '"'
			. ' data-msg-progress="' . esc_attr( $msg_go ) . '"'
			. ' data-msg-success="' . esc_attr( $msg_done ) . '"'
			. ' data-currency="' . esc_attr( wp_json_encode( $currency ) ) . '">';
		echo Mini_Cart_Fragments::fs_data_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		echo '<div class="imagint-mc__fs-text" aria-live="polite">' . esc_html( $text ) . '</div>';
		echo '<div class="imagint-mc__fs-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( round( $percent ) ) . '" aria-label="' . esc_attr__( 'Progress to free shipping', 'elementor-addon' ) . '">';
		echo '<span class="imagint-mc__fs-fill" style="width:' . esc_attr( round( $percent, 1 ) ) . '%"></span>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * "You may also like" under the products of the cart. It is the same card list as the Cart
	 * Cross-sells widget (Imagint_Product_Cards). The page prints it empty and hidden: the script
	 * asks for the cards the first time the panel opens, and again whenever the cart changes, so
	 * a cached page never shows another visitor's suggestions and no page view pays for it.
	 *
	 * @param array $settings Widget settings.
	 * @param bool  $is_edit  True in the Elementor editor.
	 */
	private function render_suggestions( $settings, $is_edit ) {
		if ( ! class_exists( 'Imagint_Product_Cards' ) ) {
			return;
		}

		$source = isset( $settings['xs_source'] ) ? (string) $settings['xs_source'] : 'cross';
		$source = in_array( $source, array( 'cross', 'upsell', 'crossup' ), true ) ? $source : 'cross';
		$args   = Imagint_Product_Cards::clean_args(
			array(
				'source' => $source,
				'limit'  => max( 1, min( 6, isset( $settings['xs_limit'] ) ? (int) $settings['xs_limit'] : 3 ) ),
				'show'   => isset( $settings['xs_show'] ) && is_array( $settings['xs_show'] ) ? $settings['xs_show'] : array(),
				'size'   => 'woocommerce_thumbnail',
			)
		);

		// The editor has no cart: sample products let the cards be styled.
		$html = $is_edit ? Imagint_Product_Cards::cards_html( Imagint_Product_Cards::sample_ids( $args['limit'] ), $args ) : '';

		$heading = isset( $settings['xs_heading'] ) ? trim( (string) $settings['xs_heading'] ) : '';

		wp_enqueue_script( 'product-cards-script' );
		wp_enqueue_style( 'product-cards-style' );

		echo '<section class="imagint-pc imagint-pc--' . esc_attr( $source ) . ' imagint-mc__xs"'
			. ' data-imagint-pc="1"'
			. ' data-endpoint="' . esc_url( Imagint_Product_Cards::endpoint() ) . '"'
			. ' data-source="' . esc_attr( $args['source'] ) . '"'
			. ' data-limit="' . esc_attr( $args['limit'] ) . '"'
			. ' data-show="' . esc_attr( implode( ',', $args['show'] ) ) . '"'
			. ' data-size="' . esc_attr( $args['size'] ) . '"'
			. ' data-exclude="0" data-lazy="0" data-refresh="1" data-hide-empty="1"'
			. ( ! $is_edit && '' === $html ? ' hidden' : '' )
			. '>';
		if ( '' !== $heading ) {
			echo '<p class="imagint-pc__heading">' . esc_html( $heading ) . '</p>';
		}
		echo '<ul class="imagint-pc__list" role="list" aria-live="polite">' . $html . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when the cards are built.
		echo '</section>';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$is_edit  = \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();

		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
			if ( $is_edit ) {
				echo '<div class="imagint-mc-notice">' . esc_html__( 'WooCommerce Mini Cart: WooCommerce is not active. Install and activate the WooCommerce plugin to use this widget.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		// In the editor the cart is not loaded yet.
		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		// Lets WooCommerce refresh the cart without reloading the page.
		wp_enqueue_script( 'wc-cart-fragments' );
		wp_enqueue_script( 'wc-add-to-cart' ); // Handles the remove (×) links in the mini cart.

		$type     = in_array( $settings['panel_type'], array( 'side', 'dropdown', 'link' ), true ) ? $settings['panel_type'] : 'side';
		$position = 'left' === $settings['side_position'] ? 'left' : 'right';
		$align    = 'left' === $settings['dropdown_align'] ? 'left' : 'right';
		$overlay  = 'yes' === $settings['show_overlay'];
		$text     = isset( $settings['button_text'] ) ? trim( (string) $settings['button_text'] ) : '';
		$title    = isset( $settings['panel_title'] ) ? trim( (string) $settings['panel_title'] ) : '';
		$cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '';
		$label    = __( 'Shopping cart', 'elementor-addon' );

		$classes = array(
			'imagint-mc',
			'imagint-mc--' . $type,
			'imagint-mc--pos-' . $position,
			'imagint-mc--align-' . $align,
		);
		if ( 'yes' === $settings['hide_empty_count'] ) {
			$classes[] = 'imagint-mc--hide-empty';
		}
		if ( ! $overlay ) {
			$classes[] = 'imagint-mc--no-overlay';
		}
		if ( 'yes' === $settings['badge_inline'] ) {
			$classes[] = 'imagint-mc--badge-inline';
		}
		if ( isset( $settings['show_view_cart_btn'] ) && 'yes' !== $settings['show_view_cart_btn'] ) {
			$classes[] = 'imagint-mc--no-view-btn';
		}
		if ( isset( $settings['show_checkout_btn'] ) && 'yes' !== $settings['show_checkout_btn'] ) {
			$classes[] = 'imagint-mc--no-checkout-btn';
		}
		if ( 'side' === $type && isset( $settings['buttons_bottom'] ) && 'yes' === $settings['buttons_bottom'] ) {
			$classes[] = 'imagint-mc--btn-bottom';
		}
		$show_xs = 'link' !== $type && isset( $settings['xs_enable'] ) && 'yes' === $settings['xs_enable'];
		if ( $show_xs ) {
			$classes[] = 'imagint-mc--has-xs';
		}

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"'
			. ' data-open-on-add="' . esc_attr( 'yes' === $settings['open_on_add'] ? 'yes' : 'no' ) . '"'
			. ' data-lock="' . esc_attr( 'yes' === $settings['lock_scroll'] ? 'yes' : 'no' ) . '"'
			. ' data-editor-open="' . esc_attr( $is_edit && 'yes' === $settings['editor_open'] ? 'yes' : 'no' ) . '">';

		echo '<div class="imagint-mc__trigger-wrap">';

		$tag_open = 'link' === $type
			? '<a class="imagint-mc__trigger" href="' . esc_url( $cart_url ) . '" aria-label="' . esc_attr( $label ) . '">'
			: '<button type="button" class="imagint-mc__trigger" aria-haspopup="dialog" aria-expanded="false" aria-label="' . esc_attr( $label ) . '">';
		echo $tag_open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.

		echo '<span class="imagint-mc__icon-wrap"><span class="imagint-mc__icon">' . $this->get_icon_html( $settings['icon'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( 'yes' === $settings['show_count'] ) {
			echo Mini_Cart_Fragments::count_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}
		echo '</span>';

		if ( '' !== $text ) {
			echo '<span class="imagint-mc__text">' . esc_html( $text ) . '</span>';
		}
		if ( 'yes' === $settings['show_total'] ) {
			echo Mini_Cart_Fragments::total_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}

		echo 'link' === $type ? '</a>' : '</button>';
		echo '</div>';

		if ( 'link' !== $type ) {
			if ( 'side' === $type ) {
				echo '<div class="imagint-mc__overlay" hidden></div>';
			}
			echo '<div class="imagint-mc__panel" role="dialog" aria-label="' . esc_attr( $label ) . '" hidden>';
			echo '<div class="imagint-mc__head">';
			if ( '' !== $title ) {
				echo '<span class="imagint-mc__title">' . esc_html( $title ) . '</span>';
			}
			echo '<button type="button" class="imagint-mc__close" aria-label="' . esc_attr__( 'Close cart', 'elementor-addon' ) . '"><span aria-hidden="true">&times;</span></button>';
			echo '</div>';
			if ( isset( $settings['fs_enable'] ) && 'yes' === $settings['fs_enable'] ) {
				$this->render_free_shipping_bar( $settings, $is_edit );
			}
			echo '<div class="imagint-mc__body"><div class="widget_shopping_cart_content">';
			if ( function_exists( 'woocommerce_mini_cart' ) ) {
				woocommerce_mini_cart();
			}
			echo '</div>';
			// Next to the cart content, not inside it: WooCommerce replaces that block whenever the cart changes.
			if ( $show_xs ) {
				$this->render_suggestions( $settings, $is_edit );
			}
			echo '</div>';
			echo '</div>';
		}

		echo '</div>';
	}
}
