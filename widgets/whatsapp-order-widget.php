<?php
/**
 * WooCommerce WhatsApp Order Button Widget
 *
 * A link to wa.me whose message names the product. The script adds the chosen options and
 * quantity from the product's add to cart form at the moment of the click. No order is created.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Whatsapp_Order_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;

	public function get_name() {
		return 'imagint_whatsapp_order';
	}

	public function get_title() {
		return __( 'WooCommerce WhatsApp Order Button', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-button';
	}

	public function get_keywords() {
		return array( 'whatsapp', 'order', 'buy', 'chat', 'enquiry', 'button', 'woocommerce', 'product' );
	}

	public function get_script_depends() {
		return array( 'imagint-whatsapp-order-script' );
	}

	public function get_style_depends() {
		return array( 'imagint-whatsapp-order-style' );
	}

	private function default_template() {
		return __( "Hi, I would like to order:\n{product}\n{options}\nQuantity: {quantity}\n{link}", 'elementor-addon' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_button', array( 'label' => __( 'Button', 'elementor-addon' ) ) );

		$this->add_control(
			'number',
			array(
				'label'       => __( 'WhatsApp Number', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '012-345 6789',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'country_code',
			array(
				'label'       => __( 'Default Country Code', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '60',
				'description' => __( 'Added to numbers that start with 0 (60 = Malaysia).', 'elementor-addon' ),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Button Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Order on WhatsApp', 'elementor-addon' ),
			)
		);
		$this->add_control(
			'template',
			array(
				'label'       => __( 'Message', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 7,
				'default'     => $this->default_template(),
				'description' => __( 'You can use {product}, {options}, {quantity}, {sku} and {link}. A line is left out when its value is empty.', 'elementor-addon' ),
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
				'selectors' => array( '{{WRAPPER}} .imagint-wao' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->register_product_source_controls();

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
				'selector' => '{{WRAPPER}} .imagint-wao__btn',
			)
		);
		foreach ( array(
			'color'       => array( __( 'Text Color', 'elementor-addon' ), '', 'color' ),
			'bg'          => array( __( 'Background', 'elementor-addon' ), '', 'background-color' ),
			'color_hover' => array( __( 'Text Color On Hover', 'elementor-addon' ), ':hover', 'color' ),
			'bg_hover'    => array( __( 'Background On Hover', 'elementor-addon' ), ':hover', 'background-color' ),
		) as $key => $c ) {
			$this->add_control(
				$key,
				array(
					'label'     => $c[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-wao__btn' . $c[1] => $c[2] . ': {{VALUE}};' ),
				)
			);
		}
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner Roundness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wao__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wao__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s       = $this->get_settings_for_display();
		$product = $this->resolve_product_for_widget( $s );
		$number  = preg_replace( '/\D+/', '', (string) $s['number'] );
		$code    = preg_replace( '/\D+/', '', (string) $s['country_code'] );
		if ( '' !== $number && '0' === $number[0] && '' !== $code ) {
			$number = $code . ltrim( $number, '0' );
		}

		if ( ! $product || '' === $number ) {
			if ( $this->product_ctx_editing() ) {
				echo '<div class="imagint-wao__notice">' . esc_html__( 'WhatsApp Order Button: type a WhatsApp number, and use it on a product page or template (or choose "A specific product"). Visitors see nothing until then.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$template = trim( (string) $s['template'] ) ? (string) $s['template'] : $this->default_template();
		$values   = array(
			'product'  => html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' ),
			'options'  => '',
			'quantity' => '1',
			'sku'      => (string) $product->get_sku(),
			'link'     => (string) $product->get_permalink(),
		);

		// The same rule as buildMessage() in whatsapp-order.js, for visitors without the script.
		$lines = array();
		foreach ( preg_split( '/\R/', $template ) as $line ) {
			preg_match_all( '/\{(product|options|quantity|sku|link)\}/', $line, $found );
			foreach ( $found[1] as $key ) {
				if ( '' === $values[ $key ] ) {
					continue 2;
				}
			}
			$lines[] = preg_replace_callback(
				'/\{(product|options|quantity|sku|link)\}/',
				function ( $m ) use ( $values ) {
					return $values[ $m[1] ];
				},
				$line
			);
		}

		printf(
			'<div class="imagint-wao"><a class="elementor-button imagint-wao__btn" href="%1$s" target="_blank" rel="noopener nofollow" data-product-id="%2$d" data-template="%3$s" data-values="%4$s" data-choose="%5$s">%6$s</a><p class="imagint-wao__msg" role="alert" hidden></p></div>',
			esc_url( 'https://wa.me/' . $number . '?text=' . rawurlencode( implode( "\n", $lines ) ) ),
			(int) $product->get_id(),
			esc_attr( $template ),
			esc_attr( wp_json_encode( $values ) ),
			esc_attr__( 'Please choose the product options first.', 'elementor-addon' ),
			esc_html( $s['text'] ? $s['text'] : __( 'Order on WhatsApp', 'elementor-addon' ) )
		);
	}
}
