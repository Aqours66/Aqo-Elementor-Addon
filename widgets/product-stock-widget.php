<?php
/**
 * WooCommerce Product Stock Widget
 *
 * "In stock", "Out of stock", "On backorder" and, optionally, "Only 3 left".
 * Every message can be reworded, the coloured dot can be switched off, and
 * the "In stock" message can be hidden so only problems are shown.
 *
 * Optional "Back In Stock" email signup: a small form for visitors to leave
 * their email on a product that is out of stock (or on an out of stock
 * variation). The emails are sent by Imagint_Back_In_Stock when the product is
 * available again.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Product_Stock_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;
	use Imagint_Product_Data_Widget;

	public function get_name() {
		return 'imagint_product_stock';
	}

	public function get_title() {
		return __( 'WooCommerce Product Stock', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-stock';
	}

	public function get_keywords() {
		return array( 'product', 'stock', 'availability', 'inventory', 'backorder', 'sold out', 'woocommerce', 'shop' );
	}

	public function get_style_depends() {
		return array( 'product-data-style' );
	}

	public function get_script_depends() {
		return array( 'back-in-stock-script' );
	}

	protected function register_controls() {

		$this->register_product_source_controls();

		$this->start_controls_section(
			'section_stock',
			array(
				'label' => __( 'Stock Messages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'in_text',
			array(
				'label'   => __( 'In Stock', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'In stock', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'hide_in_stock',
			array(
				'label'        => __( 'Hide The In Stock Message', 'elementor-addon' ),
				'description'  => __( 'Only show a message when something is wrong (out of stock, backorder, running low).', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'out_text',
			array(
				'label'   => __( 'Out Of Stock', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Out of stock', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'backorder_text',
			array(
				'label'   => __( 'On Backorder', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'On backorder', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'low_threshold',
			array(
				'label'       => __( 'Show "Low Stock" At Or Below', 'elementor-addon' ),
				'description' => __( 'Needs stock management on the product. 0 switches the low stock message off.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
			)
		);

		$this->add_control(
			'low_text',
			array(
				'label'       => __( 'Low Stock Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Only {qty} left', 'elementor-addon' ),
				'description' => __( '{qty} is replaced by the number in stock.', 'elementor-addon' ),
				'condition'   => array( 'low_threshold!' => array( '', '0', 0 ) ),
			)
		);

		$this->add_control(
			'show_dot',
			array(
				'label'        => __( 'Coloured Dot', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Back in stock signup ---------------- */

		$this->start_controls_section(
			'section_bis',
			array(
				'label' => __( 'Back In Stock Signup', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'bis_enable',
			array(
				'label'        => __( 'Show Email Signup', 'elementor-addon' ),
				'description'  => __( 'A form for visitors to be emailed once when the product is back in stock. It shows for products that are out of stock, and for variations that are out of stock. To see who is waiting, download the list, or change the email text, open Imagint Addons > Back In Stock.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$bis = array( 'bis_enable' => 'yes' );

		$this->add_control(
			'bis_heading',
			array(
				'label'     => __( 'Heading', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Notify me when it is back', 'elementor-addon' ),
				'condition' => $bis,
			)
		);

		$this->add_control(
			'bis_placeholder',
			array(
				'label'     => __( 'Email Placeholder', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Your email address', 'elementor-addon' ),
				'condition' => $bis,
			)
		);

		$this->add_control(
			'bis_button',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Notify me', 'elementor-addon' ),
				'condition' => $bis,
			)
		);

		$this->add_control(
			'bis_layout',
			array(
				'label'     => __( 'Layout', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'inline',
				'options'   => array(
					'inline'  => __( 'Field and button side by side', 'elementor-addon' ),
					'stacked' => __( 'Field above the button', 'elementor-addon' ),
				),
				'condition' => $bis,
			)
		);

		$this->add_control(
			'bis_consent',
			array(
				'label'        => __( 'Ask For Consent', 'elementor-addon' ),
				'description'  => __( 'Adds a required tick box. Useful where the law asks for a clear agreement before emailing.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => $bis,
			)
		);

		$this->add_control(
			'bis_consent_text',
			array(
				'label'     => __( 'Consent Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => __( 'I agree to receive one email when this product is back in stock.', 'elementor-addon' ),
				'condition' => array( 'bis_enable' => 'yes', 'bis_consent' => 'yes' ),
			)
		);

		$this->add_control(
			'bis_messages_heading',
			array(
				'label'     => __( 'Messages', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $bis,
			)
		);

		$messages = array(
			'bis_text_success' => array( __( 'Signed Up', 'elementor-addon' ), __( 'Thanks! We will email you as soon as it is back in stock.', 'elementor-addon' ) ),
			'bis_text_exists'  => array( __( 'Already On The List', 'elementor-addon' ), __( 'You are already on the list for this product.', 'elementor-addon' ) ),
			'bis_text_invalid' => array( __( 'Invalid Email', 'elementor-addon' ), __( 'Please enter a valid email address.', 'elementor-addon' ) ),
			'bis_text_instock' => array( __( 'Already In Stock', 'elementor-addon' ), __( 'Good news, this product is already in stock.', 'elementor-addon' ) ),
			'bis_text_error'   => array( __( 'Something Went Wrong', 'elementor-addon' ), __( 'Something went wrong. Please try again in a moment.', 'elementor-addon' ) ),
		);
		foreach ( $messages as $id => $m ) {
			$this->add_control(
				$id,
				array(
					'label'     => $m[0],
					'type'      => Controls_Manager::TEXT,
					'default'   => $m[1],
					'condition' => $bis,
				)
			);
		}

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_stock',
			array(
				'label' => __( 'Stock', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->register_pd_align();

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'stock_typo',
				'selector' => '{{WRAPPER}} .imagint-pd-stock',
			)
		);

		$states = array(
			'instock'     => __( 'In Stock Color', 'elementor-addon' ),
			'lowstock'    => __( 'Low Stock Color', 'elementor-addon' ),
			'onbackorder' => __( 'Backorder Color', 'elementor-addon' ),
			'outofstock'  => __( 'Out Of Stock Color', 'elementor-addon' ),
		);
		foreach ( $states as $state => $label ) {
			$this->add_control(
				'color_' . $state,
				array(
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-pd-stock--' . $state => 'color: {{VALUE}};' ),
				)
			);
		}

		$this->add_responsive_control(
			'dot_size',
			array(
				'label'      => __( 'Dot Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 24 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pd-stock__dot' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'show_dot' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Back in stock signup: style ---------------- */

		$this->start_controls_section(
			'section_style_bis',
			array(
				'label'     => __( 'Back In Stock Signup', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'bis_enable' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'bis_gap',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-bis__form'  => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-bis__row'   => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-bis__heading' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'bis_heading_title',
			array(
				'label'     => __( 'Heading', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bis_heading_typo',
				'selector' => '{{WRAPPER}} .imagint-bis__heading',
			)
		);

		$this->add_control(
			'bis_heading_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bis__heading' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bis_input_title',
			array(
				'label'     => __( 'Email Field', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bis_input_typo',
				'selector' => '{{WRAPPER}} .imagint-bis__input',
			)
		);

		$this->add_control(
			'bis_input_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bis__input' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bis_input_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bis__input' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'bis_input_border',
				'selector' => '{{WRAPPER}} .imagint-bis__input',
			)
		);

		$this->add_responsive_control(
			'bis_input_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-bis__input' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'bis_input_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-bis__input' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'bis_button_title',
			array(
				'label'     => __( 'Button', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bis_button_typo',
				'selector' => '{{WRAPPER}} .imagint-bis__btn',
			)
		);

		$this->start_controls_tabs( 'bis_button_tabs' );

		foreach ( array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), ':hover' ),
		) as $key => $state ) {
			$this->start_controls_tab( 'bis_button_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'bis_button_color_' . $key,
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-bis__btn' . $state[1] => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'bis_button_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-bis__btn' . $state[1] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'bis_button_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .imagint-bis__btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'bis_button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-bis__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'bis_msg_title',
			array(
				'label'     => __( 'Message', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bis_msg_typo',
				'selector' => '{{WRAPPER}} .imagint-bis__msg, {{WRAPPER}} .imagint-bis__consent',
			)
		);

		$this->add_control(
			'bis_msg_ok',
			array(
				'label'     => __( 'Success Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bis__msg--ok' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bis_msg_err',
			array(
				'label'     => __( 'Error Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bis__msg--err' => 'color: {{VALUE}};' ),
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

		$html = Imagint_Product_Data::stock_html(
			$product,
			array(
				'in_text'        => isset( $s['in_text'] ) ? $s['in_text'] : __( 'In stock', 'elementor-addon' ),
				'out_text'       => isset( $s['out_text'] ) ? $s['out_text'] : __( 'Out of stock', 'elementor-addon' ),
				'backorder_text' => isset( $s['backorder_text'] ) ? $s['backorder_text'] : __( 'On backorder', 'elementor-addon' ),
				'low_text'       => isset( $s['low_text'] ) ? $s['low_text'] : __( 'Only {qty} left', 'elementor-addon' ),
				'low_threshold'  => isset( $s['low_threshold'] ) ? (int) $s['low_threshold'] : 0,
				'hide_in_stock'  => 'yes' === ( isset( $s['hide_in_stock'] ) ? $s['hide_in_stock'] : '' ),
				'dot'            => 'yes' === ( isset( $s['show_dot'] ) ? $s['show_dot'] : 'yes' ),
			)
		);

		if ( 'yes' === ( isset( $s['bis_enable'] ) ? $s['bis_enable'] : '' ) ) {
			$html .= Imagint_Back_In_Stock::form_html(
				$product,
				array(
					'heading'      => isset( $s['bis_heading'] ) ? $s['bis_heading'] : '',
					'placeholder'  => isset( $s['bis_placeholder'] ) ? $s['bis_placeholder'] : __( 'Your email address', 'elementor-addon' ),
					'button'       => isset( $s['bis_button'] ) ? $s['bis_button'] : __( 'Notify me', 'elementor-addon' ),
					'layout'       => isset( $s['bis_layout'] ) ? $s['bis_layout'] : 'inline',
					'consent'      => 'yes' === ( isset( $s['bis_consent'] ) ? $s['bis_consent'] : '' ),
					'consent_text' => isset( $s['bis_consent_text'] ) ? $s['bis_consent_text'] : '',
					'text_success' => isset( $s['bis_text_success'] ) ? $s['bis_text_success'] : __( 'Thanks! We will email you as soon as it is back in stock.', 'elementor-addon' ),
					'text_exists'  => isset( $s['bis_text_exists'] ) ? $s['bis_text_exists'] : __( 'You are already on the list for this product.', 'elementor-addon' ),
					'text_invalid' => isset( $s['bis_text_invalid'] ) ? $s['bis_text_invalid'] : __( 'Please enter a valid email address.', 'elementor-addon' ),
					'text_instock' => isset( $s['bis_text_instock'] ) ? $s['bis_text_instock'] : __( 'Good news, this product is already in stock.', 'elementor-addon' ),
					'text_error'   => isset( $s['bis_text_error'] ) ? $s['bis_text_error'] : __( 'Something went wrong. Please try again in a moment.', 'elementor-addon' ),
					// In the editor the form always shows (so it can be styled) and never sends anything.
					'preview'      => Imagint_Product_Data::editing(),
				)
			);
		}

		$this->pd_print( 'stock', $html );
	}
}
