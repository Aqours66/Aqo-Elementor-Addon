<?php
/**
 * Loop Query: built-in card Style controls
 *
 * Style controls for the built-in card (card, image, text, badges and button).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Loop_Query_Card_Style {

	/* ------------------------------------------------------------
	 * Controls: built-in card styling
	 * ---------------------------------------------------------- */

	protected function register_loop_card_style_sections() {
		$card = array( 'loop_template' => '0' );

		/* ---- Card ---- */
		$this->start_controls_section(
			'section_style_card',
			array(
				'label'     => __( 'Card', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $card,
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .ilc-card',
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ilc-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .ilc-card',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow_hover',
				'label'    => __( 'Hover Box Shadow', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .ilc-card:hover, {{WRAPPER}} .ilc-card:focus-within',
			)
		);

		$this->add_control(
			'card_lift',
			array(
				'label'        => __( 'Lift On Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'prefix_class' => 'ilc-lift-',
			)
		);

		$this->add_responsive_control(
			'card_body_padding',
			array(
				'label'      => __( 'Content Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( '{{WRAPPER}} .ilc-card__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'card_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'left; --ilc-self: flex-start',
					'center' => 'center; --ilc-self: center',
					'right'  => 'right; --ilc-self: flex-end',
				),
				'selectors' => array( '{{WRAPPER}} .ilc-card__body' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---- Image ---- */
		$this->start_controls_section(
			'section_style_card_image',
			array(
				'label'     => __( 'Card Image', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $card + array( 'card_show_image' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'card_ratio',
			array(
				'label'     => __( 'Aspect Ratio', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '3 / 2',
				'options'   => array(
					'auto'   => __( 'Original', 'elementor-addon' ),
					'1 / 1'  => '1:1',
					'4 / 3'  => '4:3',
					'3 / 2'  => '3:2',
					'16 / 9' => '16:9',
					'3 / 4'  => '3:4',
					'2 / 3'  => '2:3',
				),
				'selectors' => array( '{{WRAPPER}} .ilc-card__media' => 'aspect-ratio: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_img_zoom',
			array(
				'label'        => __( 'Zoom On Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'prefix_class' => 'ilc-zoom-',
			)
		);

		$this->end_controls_section();

		/* ---- Text ---- */
		$this->start_controls_section(
			'section_style_card_text',
			array(
				'label'     => __( 'Card Text', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $card,
			)
		);

		$this->add_control(
			'card_title_heading',
			array(
				'label' => __( 'Title', 'elementor-addon' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'card_title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__title, {{WRAPPER}} .ilc-card__title a' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_title_hover',
			array(
				'label'     => __( 'Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__title a:hover, {{WRAPPER}} .ilc-card__title a:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_title_typo',
				'selector' => '{{WRAPPER}} .ilc-card__title',
			)
		);

		$this->add_control(
			'card_meta_heading',
			array(
				'label'     => __( 'Meta', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'card_meta_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__meta' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_meta_typo',
				'selector' => '{{WRAPPER}} .ilc-card__meta',
			)
		);

		$this->add_control(
			'card_excerpt_heading',
			array(
				'label'     => __( 'Excerpt', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'card_excerpt_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__excerpt' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_excerpt_typo',
				'selector' => '{{WRAPPER}} .ilc-card__excerpt',
			)
		);

		$this->add_responsive_control(
			'card_text_gap',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilc-card__body' => 'gap: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);

		$this->end_controls_section();

		/* ---- Badges + button ---- */
		$this->start_controls_section(
			'section_style_card_extras',
			array(
				'label'     => __( 'Card Badges & Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $card,
			)
		);

		$this->add_control(
			'card_term_color',
			array(
				'label'     => __( 'Badge Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__term' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_term_bg',
			array(
				'label'     => __( 'Badge Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__term' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_term_typo',
				'selector' => '{{WRAPPER}} .ilc-card__term',
			)
		);

		$this->add_control(
			'card_btn_heading',
			array(
				'label'     => __( 'Button', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'card_btn_color',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__more' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_btn_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__more' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_btn_hover_color',
			array(
				'label'     => __( 'Hover Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__more:hover, {{WRAPPER}} .ilc-card__more:focus-visible, {{WRAPPER}} .ilc-card:hover .ilc-card__more' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_btn_hover_bg',
			array(
				'label'     => __( 'Hover Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__more:hover, {{WRAPPER}} .ilc-card__more:focus-visible, {{WRAPPER}} .ilc-card:hover .ilc-card__more' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_btn_typo',
				'selector' => '{{WRAPPER}} .ilc-card__more',
			)
		);

		$this->add_responsive_control(
			'card_btn_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilc-card__more' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'card_btn_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ilc-card__more' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---- Product data (price, rating, badge, stock, SKU) ---- */
		$this->start_controls_section(
			'section_style_card_product',
			array(
				'label'     => __( 'Card Product Data', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $card,
			)
		);

		$this->add_control(
			'card_price_color',
			array(
				'label'     => __( 'Price Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__pd--price' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_price_typo',
				'label'    => __( 'Price Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .ilc-card__pd--price',
			)
		);

		$this->add_control(
			'card_sale_price_color',
			array(
				'label'     => __( 'Sale Price Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__pd--price ins, {{WRAPPER}} .ilc-card__pd--price ins .amount' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_old_price_color',
			array(
				'label'     => __( 'Old Price Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__pd--price del, {{WRAPPER}} .ilc-card__pd--price del .amount' => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);

		$this->add_control(
			'card_star_on',
			array(
				'label'     => __( 'Filled Star Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .ilc-card .imagint-pd-stars' => '--pd-star-on: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_star_off',
			array(
				'label'     => __( 'Empty Star Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card .imagint-pd-stars' => '--pd-star-off: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_badge_color',
			array(
				'label'     => __( 'Badge Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .ilc-card__badge .imagint-pd-badge' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_badge_bg',
			array(
				'label'     => __( 'Badge Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilc-card__badge .imagint-pd-badge' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_badge_typo',
				'label'    => __( 'Badge Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .ilc-card__badge .imagint-pd-badge',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'card_stock_typo',
				'label'     => __( 'Stock And SKU Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ilc-card__pd--stock, {{WRAPPER}} .ilc-card__pd--sku',
				'separator' => 'before',
			)
		);

		$this->end_controls_section();
	}
}
