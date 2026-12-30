<?php
/**
 * Order Tracking Widget
 *
 * Order number + billing email, answered by AJAX. Server side:
 * includes/class-order-tracking.php.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Order_Tracking_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_order_tracking';
	}

	public function get_title() {
		return __( 'Order Tracking', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-info';
	}

	public function get_keywords() {
		return array( 'order', 'tracking', 'track', 'status', 'shipping', 'parcel', 'woocommerce' );
	}

	public function get_style_depends(): array {
		return array( 'order-tracking-style' );
	}

	public function get_script_depends(): array {
		return array( 'order-tracking-script' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_track', array( 'label' => __( 'Order Tracking', 'elementor-addon' ) ) );
		$this->add_control( 'button', array( 'label' => __( 'Button Text', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Track order', 'elementor-addon' ) ) );
		$this->add_control( 'show_items', array( 'label' => __( 'Show Items And Total', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_notes', array( 'label' => __( 'Show Notes To Customer', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style', array( 'label' => __( 'Style', 'elementor-addon' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		foreach ( array(
			'accent'      => array( __( 'Accent Colour', 'elementor-addon' ), '--it-accent' ),
			'button_text' => array( __( 'Button Text Colour', 'elementor-addon' ), '--it-button-text' ),
			'text_colour' => array( __( 'Text Colour', 'elementor-addon' ), '--it-text' ),
			'border'      => array( __( 'Line Colour', 'elementor-addon' ), '--it-border' ),
		) as $id => $c ) {
			$this->add_control( $id, array( 'label' => $c[0], 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .imagint-track' => $c[1] . ': {{VALUE}};' ) ) );
		}
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-track' => '--it-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'typography', 'selector' => '{{WRAPPER}} .imagint-track, {{WRAPPER}} .imagint-track input, {{WRAPPER}} .imagint-track button' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s       = $this->get_settings_for_display();
		$editing = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( ! function_exists( 'wc_get_order' ) ) {
			if ( $editing ) {
				echo '<p>' . esc_html__( 'Order Tracking needs WooCommerce to be active.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$id = 'imagint-track-' . $this->get_id();
		printf( '<div class="imagint-track" data-ajax="%s"%s>', esc_url( admin_url( 'admin-ajax.php', 'relative' ) ), $editing ? ' data-preview="1"' : '' );
		echo '<form class="imagint-track__form" method="post">';
		printf( '<input type="hidden" name="items" value="%s">', 'yes' === $s['show_items'] ? '1' : '0' );
		printf( '<input type="hidden" name="notes" value="%s">', 'yes' === $s['show_notes'] ? '1' : '0' );
		printf( '<p class="imagint-track__field"><label for="%1$s-order">%2$s</label><input type="text" id="%1$s-order" name="order" required></p>', esc_attr( $id ), esc_html__( 'Order number', 'elementor-addon' ) );
		printf( '<p class="imagint-track__field"><label for="%1$s-email">%2$s</label><input type="email" id="%1$s-email" name="email" autocomplete="email" required></p>', esc_attr( $id ), esc_html__( 'Billing email', 'elementor-addon' ) );
		printf( '<button type="submit" class="imagint-track__submit">%s</button></form>', esc_html( $s['button'] ) );
		echo '<p class="imagint-track__message" role="alert"></p><div class="imagint-track__result" aria-live="polite"></div></div>';
	}
}
