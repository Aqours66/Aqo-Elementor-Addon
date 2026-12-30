<?php
/**
 * WooCommerce Product Meta Widget
 *
 * The SKU, the categories and the tags of a product, each as a
 * "Label: value" row. Rows can be stacked or put on one line, labels can be
 * reworded or removed, and categories and tags can link to their archives.
 * A row with nothing to show (a product without tags) is left out.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Product_Meta_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;
	use Imagint_Product_Data_Widget;

	public function get_name() {
		return 'imagint_product_meta';
	}

	public function get_title() {
		return __( 'WooCommerce Product Meta', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-meta';
	}

	public function get_keywords() {
		return array( 'product', 'sku', 'category', 'categories', 'tag', 'tags', 'meta', 'woocommerce', 'shop' );
	}

	public function get_style_depends() {
		return array( 'product-data-style' );
	}

	protected function register_controls() {

		$this->register_product_source_controls();

		/* ---- Rows ---- */
		$this->start_controls_section(
			'section_rows',
			array(
				'label' => __( 'Rows', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'        => __( 'Layout', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'stacked',
				'options'      => array(
					'stacked' => __( 'One row under the other', 'elementor-addon' ),
					'inline'  => __( 'All on one line', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-pd-meta-',
			)
		);

		$this->add_control(
			'show_sku',
			array(
				'label'        => __( 'SKU', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'label_sku',
			array(
				'label'     => __( 'SKU Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'SKU:', 'elementor-addon' ),
				'condition' => array( 'show_sku' => 'yes' ),
			)
		);

		$this->add_control(
			'sku_fallback',
			array(
				'label'       => __( 'Text When There Is No SKU', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'N/A', 'elementor-addon' ),
				'description' => __( 'Leave empty to hide the row for products without a SKU.', 'elementor-addon' ),
				'condition'   => array( 'show_sku' => 'yes' ),
			)
		);

		$this->add_control(
			'show_cats',
			array(
				'label'        => __( 'Categories', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'label_cats',
			array(
				'label'     => __( 'Categories Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Category:', 'elementor-addon' ),
				'condition' => array( 'show_cats' => 'yes' ),
			)
		);

		$this->add_control(
			'show_tags',
			array(
				'label'        => __( 'Tags', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'label_tags',
			array(
				'label'     => __( 'Tags Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Tags:', 'elementor-addon' ),
				'condition' => array( 'show_tags' => 'yes' ),
			)
		);

		$this->add_control(
			'link_terms',
			array(
				'label'        => __( 'Link Categories And Tags', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'separator_text',
			array(
				'label'   => __( 'Between Several Terms', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => ', ',
			)
		);

		$this->end_controls_section();

		/* ---- Style ---- */
		$this->start_controls_section(
			'section_style_meta',
			array(
				'label' => __( 'Rows', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->register_pd_align();

		$this->add_responsive_control(
			'row_gap',
			array(
				'label'      => __( 'Space Between Rows', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 60 ),
					'em' => array( 'min' => 0, 'max' => 4, 'step' => 0.1 ),
				),
				'selectors'  => array( '{{WRAPPER}} .imagint-pd--meta' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_label',
			array(
				'label' => __( 'Label', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-meta__label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typo',
				'selector' => '{{WRAPPER}} .imagint-pd-meta__label',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_value',
			array(
				'label' => __( 'Value', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'value_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-meta__value' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-meta__value a' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'link_hover_color',
			array(
				'label'     => __( 'Link Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pd-meta__value a:hover, {{WRAPPER}} .imagint-pd-meta__value a:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'value_typo',
				'selector' => '{{WRAPPER}} .imagint-pd-meta__value',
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

		$yes  = function ( $key, $default = '' ) use ( $s ) {
			return 'yes' === ( isset( $s[ $key ] ) ? $s[ $key ] : $default );
		};
		$text = function ( $key, $default = '' ) use ( $s ) {
			return isset( $s[ $key ] ) ? (string) $s[ $key ] : $default;
		};

		$link = $yes( 'link_terms', 'yes' );
		$sep  = $text( 'separator_text', ', ' );
		$html = '';

		if ( $yes( 'show_sku', 'yes' ) ) {
			$html .= Imagint_Product_Data::sku_html( $product, $text( 'label_sku', __( 'SKU:', 'elementor-addon' ) ), $text( 'sku_fallback' ) );
		}
		if ( $yes( 'show_cats', 'yes' ) ) {
			$html .= Imagint_Product_Data::terms_html( $product, 'product_cat', $text( 'label_cats', __( 'Category:', 'elementor-addon' ) ), $sep, $link );
		}
		if ( $yes( 'show_tags' ) ) {
			$html .= Imagint_Product_Data::terms_html( $product, 'product_tag', $text( 'label_tags', __( 'Tags:', 'elementor-addon' ) ), $sep, $link );
		}

		$this->pd_print( 'meta', $html );
	}
}
