<?php
/**
 * WooCommerce Product Rating Widget
 *
 * The star rating of a product with the number of reviews. The count links
 * to the Reviews tab (the Product Tabs widget opens it when the link is
 * "#reviews"). Draws the stars with CSS, so it needs no icon font and half
 * stars are exact (4.3 fills 86% of the stars).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Product_Rating_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;
	use Imagint_Product_Data_Widget;

	public function get_name() {
		return 'imagint_product_rating';
	}

	public function get_title() {
		return __( 'WooCommerce Product Rating', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-rating';
	}

	public function get_keywords() {
		return array( 'product', 'rating', 'stars', 'reviews', 'review', 'woocommerce', 'shop' );
	}

	public function get_style_depends() {
		return array( 'product-data-style' );
	}

	protected function register_controls() {

		$this->register_product_source_controls();

		$this->start_controls_section(
			'section_rating',
			array(
				'label' => __( 'Rating', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_empty',
			array(
				'label'        => __( 'Show Empty Stars When There Are No Reviews', 'elementor-addon' ),
				'description'  => __( 'Keeps all cards in a grid the same height. Switch off to hide the rating of products nobody reviewed yet.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Review Count', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'count_format',
			array(
				'label'       => __( 'Count Format', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '({count})',
				'description' => __( '{count} is replaced by the number, for example "{count} reviews".', 'elementor-addon' ),
				'condition'   => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'link_reviews',
			array(
				'label'        => __( 'Link To The Reviews', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_count' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---- Style: stars ---- */
		$this->start_controls_section(
			'section_style_stars',
			array(
				'label' => __( 'Stars', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->register_pd_align();

		$this->add_responsive_control(
			'star_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 8, 'max' => 60 ),
					'em' => array( 'min' => 0.5, 'max' => 4, 'step' => 0.1 ),
				),
				'selectors'  => array( '{{WRAPPER}} .imagint-pd-stars' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'star_gap',
			array(
				'label'      => __( 'Space Between Stars', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pd-stars' => 'letter-spacing: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'star_on',
			array(
				'label'     => __( 'Filled Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-stars' => '--pd-star-on: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'star_off',
			array(
				'label'     => __( 'Empty Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-stars' => '--pd-star-off: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---- Style: count ---- */
		$this->start_controls_section(
			'section_style_count',
			array(
				'label'     => __( 'Review Count', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'count_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-rating__count' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'count_hover_color',
			array(
				'label'     => __( 'Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} a.imagint-pd-rating__count:hover, {{WRAPPER}} a.imagint-pd-rating__count:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'count_typo',
				'selector' => '{{WRAPPER}} .imagint-pd-rating__count',
			)
		);

		$this->add_responsive_control(
			'count_gap',
			array(
				'label'      => __( 'Space To Stars', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pd-rating' => 'gap: {{SIZE}}{{UNIT}};' ),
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

		$html = Imagint_Product_Data::rating_html(
			$product,
			array(
				'show_count'   => 'yes' === ( isset( $s['show_count'] ) ? $s['show_count'] : 'yes' ),
				'count_format' => isset( $s['count_format'] ) ? $s['count_format'] : '({count})',
				'link'         => 'yes' === ( isset( $s['link_reviews'] ) ? $s['link_reviews'] : 'yes' ),
				'show_empty'   => 'yes' === ( isset( $s['show_empty'] ) ? $s['show_empty'] : 'yes' ),
			)
		);

		$this->pd_print( 'rating', $html );
	}
}
