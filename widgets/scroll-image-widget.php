<?php
/**
 * Scroll Image Widget
 *
 * Sticky image on one side, scrolling content blocks on the other.
 * The active image changes as each content block passes the trigger point.
 *
 * @package Elementor_Addon
 */

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Scroll_Image_Widget extends \Imagint_Base_Widget {

	public function get_name() {
		return 'scroll_image_widget';
	}

	public function get_title() {
		return __( 'Scroll Image Widget', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-parallax';
	}

	public function get_keywords() {
		return array( 'scroll', 'image', 'sticky', 'sections', 'storytelling' );
	}

	public function get_script_depends() {
		return array( 'gsap', 'scrolltrigger', 'scroll-image-js' );
	}

	public function get_style_depends() {
		return array( 'scroll-image-css' );
	}

	protected function register_controls() {

		/* ------------------------------------------------------------
		 * CONTENT: Items
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'Scroll Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array(
					'url' => Utils::get_placeholder_image_src(),
				),
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default'     => __( 'Section Title', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'content',
			array(
				'label'   => __( 'Content', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'dynamic' => array( 'active' => true ),
				'default' => __( 'This is the content block.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'button_text',
			array(
				'label'       => __( 'Button Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default'     => '',
				'placeholder' => __( 'Leave empty for no button', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'button_link',
			array(
				'label'       => __( 'Button Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
				'placeholder' => 'https://your-link.com',
				'condition'   => array( 'button_text!' => '' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Scroll Sections', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'title'   => __( 'Section One', 'elementor-addon' ),
						'content' => __( 'This is the content block.', 'elementor-addon' ),
					),
					array(
						'title'   => __( 'Section Two', 'elementor-addon' ),
						'content' => __( 'This is the content block.', 'elementor-addon' ),
					),
					array(
						'title'   => __( 'Section Three', 'elementor-addon' ),
						'content' => __( 'This is the content block.', 'elementor-addon' ),
					),
				),
				'title_field' => '{{{ title }}}',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'image_size',
				'default'   => 'large',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
				),
				'default' => 'h2',
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * CONTENT: Layout & behaviour
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'layout_section',
			array(
				'label' => __( 'Layout & Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'image_position',
			array(
				'label'        => __( 'Image Position', 'elementor-addon' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'left'  => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'default'      => 'left',
				'toggle'       => false,
				'prefix_class' => 'sig-image-',
			)
		);

		$this->add_control(
			'stack_mobile',
			array(
				'label'        => __( 'Stack Layout On', 'elementor-addon' ),
				'description'  => __( 'Image sticks to the top and content scrolls beneath it on smaller screens.', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'options'      => array(
					''       => __( 'Never (keep side by side)', 'elementor-addon' ),
					'mobile' => __( 'Mobile (up to 767px)', 'elementor-addon' ),
					'tablet' => __( 'Tablet & Mobile (up to 1024px)', 'elementor-addon' ),
				),
				'default'      => 'mobile',
				'prefix_class' => 'sig-stack-',
			)
		);

		$this->add_responsive_control(
			'stack_image_height',
			array(
				'label'           => __( 'Stacked Image Height', 'elementor-addon' ),
				'description'     => __( 'Height of the sticky image when the layout is stacked.', 'elementor-addon' ),
				'type'            => Controls_Manager::SLIDER,
				'size_units'      => array( 'vh', 'px' ),
				'range'           => array(
					'vh' => array( 'min' => 15, 'max' => 80 ),
					'px' => array( 'min' => 120, 'max' => 800 ),
				),
				'default'         => array( 'size' => 40, 'unit' => 'vh' ),
				'tablet_default'  => array( 'size' => 40, 'unit' => 'vh' ),
				'mobile_default'  => array( 'size' => 35, 'unit' => 'vh' ),
				'selectors'       => array(
					'{{WRAPPER}}' => '--sig-stack-img-h: {{SIZE}}{{UNIT}};',
				),
				'condition'       => array( 'stack_mobile!' => '' ),
			)
		);

		$this->add_control(
			'stack_image_bg',
			array(
				'label'       => __( 'Stacked Image Background', 'elementor-addon' ),
				'description' => __( 'Solid colour behind the sticky image so text does not show through while scrolling.', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => array(
					'{{WRAPPER}}' => '--sig-stack-img-bg: {{VALUE}};',
				),
				'condition'   => array( 'stack_mobile!' => '' ),
			)
		);

		$this->add_responsive_control(
			'images_column_width',
			array(
				'label'      => __( 'Image Column Width (side by side)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array( 'min' => 20, 'max' => 80 ),
					'px' => array( 'min' => 200, 'max' => 1200 ),
				),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}}' => '--sig-img-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'columns_gap',
			array(
				'label'      => __( 'Gap Between Columns', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
				'default'    => array( 'size' => 0, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .scroll-image-widget' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'images_column_height',
			array(
				'label'      => __( 'Image Area Height (side by side)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh', 'px' ),
				'range'      => array(
					'vh' => array( 'min' => 20, 'max' => 100 ),
					'px' => array( 'min' => 200, 'max' => 1200 ),
				),
				'default'    => array( 'size' => 100, 'unit' => 'vh' ),
				'selectors'  => array(
					'{{WRAPPER}}' => '--sig-img-h: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'sticky_offset',
			array(
				'label'      => __( 'Sticky Top Offset', 'elementor-addon' ),
				'description' => __( 'Increase this if you have a fixed/sticky header.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 300 ) ),
				'default'    => array( 'size' => 0, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .sig-images-column' => 'top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'block_height',
			array(
				'label'      => __( 'Section Min Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh', 'px' ),
				'range'      => array(
					'vh' => array( 'min' => 20, 'max' => 150 ),
					'px' => array( 'min' => 200, 'max' => 1500 ),
				),
				'default'    => array( 'size' => 100, 'unit' => 'vh' ),
				'selectors'  => array(
					'{{WRAPPER}}' => '--sig-block-h: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'trigger_point',
			array(
				'label'       => __( 'Switch Point (viewport height)', 'elementor-addon' ),
				'description' => __( 'Where in the viewport a section becomes active. 50% = middle of the screen.', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array( '%' => array( 'min' => 10, 'max' => 90 ) ),
				'default'     => array( 'size' => 50, 'unit' => '%' ),
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'image_effect',
			array(
				'label'        => __( 'Image Transition', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'options'      => array(
					'fade'     => __( 'Fade', 'elementor-addon' ),
					'slide-up' => __( 'Fade + Slide Up', 'elementor-addon' ),
					'zoom'     => __( 'Fade + Zoom', 'elementor-addon' ),
					'none'     => __( 'None', 'elementor-addon' ),
				),
				'default'      => 'fade',
				'prefix_class' => 'sig-effect-',
			)
		);

		$this->add_control(
			'transition_duration',
			array(
				'label'      => __( 'Transition Duration (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 2000, 'step' => 50 ) ),
				'default'    => array( 'size' => 300, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .sig-image'         => 'transition-duration: {{SIZE}}ms;',
					'{{WRAPPER}} .sig-content-block' => 'transition-duration: {{SIZE}}ms;',
				),
				'condition'  => array( 'image_effect!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * STYLE: Image
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'style_image_section',
			array(
				'label' => __( 'Image', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'image_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array( 'min' => 10, 'max' => 100 ),
					'px' => array( 'min' => 50, 'max' => 1200 ),
				),
				'default'    => array( 'size' => 100, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .sig-image img' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px', 'vh' ),
				'range'      => array(
					'%'  => array( 'min' => 10, 'max' => 100 ),
					'px' => array( 'min' => 50, 'max' => 1200 ),
					'vh' => array( 'min' => 10, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .sig-image img' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'image_fit',
			array(
				'label'     => __( 'Object Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					''        => __( 'Default', 'elementor-addon' ),
					'cover'   => __( 'Cover', 'elementor-addon' ),
					'contain' => __( 'Contain', 'elementor-addon' ),
					'fill'    => __( 'Fill', 'elementor-addon' ),
				),
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .sig-image img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_h_align',
			array(
				'label'     => __( 'Horizontal Align', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Start', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'   => array( 'title' => __( 'End', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .sig-image' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_v_align',
			array(
				'label'     => __( 'Vertical Align', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Top', 'elementor-addon' ), 'icon' => 'eicon-v-align-top' ),
					'center'     => array( 'title' => __( 'Middle', 'elementor-addon' ), 'icon' => 'eicon-v-align-middle' ),
					'flex-end'   => array( 'title' => __( 'Bottom', 'elementor-addon' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .sig-image' => 'align-items: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'image_border',
				'selector'  => '{{WRAPPER}} .sig-image img',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'image_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .sig-image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'image_shadow',
				'selector' => '{{WRAPPER}} .sig-image img',
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * STYLE: Content block
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'style_block_section',
			array(
				'label' => __( 'Content Block', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'block_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .sig-content-block' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'block_v_align',
			array(
				'label'     => __( 'Vertical Position', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Top', 'elementor-addon' ), 'icon' => 'eicon-v-align-top' ),
					'center'     => array( 'title' => __( 'Middle', 'elementor-addon' ), 'icon' => 'eicon-v-align-middle' ),
					'flex-end'   => array( 'title' => __( 'Bottom', 'elementor-addon' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .sig-content-block' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'block_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'default'    => array(
					'top'      => '0',
					'right'    => '50',
					'bottom'   => '0',
					'left'     => '50',
					'unit'     => 'px',
					'isLinked' => false,
				),
				'tablet_default' => array(
					'top'      => '30',
					'right'    => '30',
					'bottom'   => '30',
					'left'     => '30',
					'unit'     => 'px',
					'isLinked' => false,
				),
				'mobile_default' => array(
					'top'      => '20',
					'right'    => '20',
					'bottom'   => '20',
					'left'     => '20',
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .sig-content-block' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'inactive_opacity',
			array(
				'label'      => __( 'Inactive Section Opacity', 'elementor-addon' ),
				'description' => __( 'Dim sections that are not currently active. 1 = no dimming.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => 0.1, 'max' => 1, 'step' => 0.05 ) ),
				'default'    => array( 'size' => 1 ),
				'selectors'  => array(
					'{{WRAPPER}} .sig-content-block:not(.is-active)' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->start_controls_tabs( 'block_bg_tabs' );

		$this->start_controls_tab( 'block_bg_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'block_background',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .sig-content-block',
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'block_bg_active', array( 'label' => __( 'Active', 'elementor-addon' ) ) );
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'block_background_active',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .sig-content-block.is-active',
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * STYLE: Title
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'style_title_section',
			array(
				'label' => __( 'Title', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .sig-title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .sig-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_color_active',
			array(
				'label'     => __( 'Active Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .sig-content-block.is-active .sig-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'title_spacing',
			array(
				'label'      => __( 'Spacing Below', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .sig-title' => 'margin: 0 0 {{SIZE}}{{UNIT}} 0;',
				),
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * STYLE: Text
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'style_text_section',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .sig-text, {{WRAPPER}} .sig-text p',
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .sig-text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'text_color_active',
			array(
				'label'     => __( 'Active Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .sig-content-block.is-active .sig-text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * STYLE: Button
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'style_button_section',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .sig-button',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sig-button' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sig-button' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sig-button:hover, {{WRAPPER}} .sig-button:focus' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sig-button:hover, {{WRAPPER}} .sig-button:focus' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} .sig-button',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .sig-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .sig-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_margin_top',
			array(
				'label'      => __( 'Space Above', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .sig-button' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = isset( $settings['items'] ) ? $settings['items'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$title_tag = Utils::validate_html_tag( $settings['title_tag'] );
		$trigger   = isset( $settings['trigger_point']['size'] ) ? (float) $settings['trigger_point']['size'] : 50;
		$trigger   = max( 10, min( 90, $trigger ) );

		$image_size_settings = array(
			'image_size_size'             => isset( $settings['image_size_size'] ) ? $settings['image_size_size'] : 'large',
			'image_size_custom_dimension' => isset( $settings['image_size_custom_dimension'] ) ? $settings['image_size_custom_dimension'] : '',
		);

		$this->add_render_attribute(
			'wrapper',
			array(
				'class'         => 'scroll-image-widget',
				'data-trigger'  => $trigger,
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<div class="sig-images-column">
				<?php foreach ( $items as $index => $item ) : ?>
					<div class="sig-image<?php echo 0 === $index ? ' is-active' : ''; ?>" data-index="<?php echo esc_attr( $index ); ?>" aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>">
						<?php
						if ( ! empty( $item['image']['url'] ) ) {
							$image_html = Group_Control_Image_Size::get_attachment_image_html( array_merge( $item, $image_size_settings ), 'image_size', 'image' );
							// No alt text in the media library: fall back to the section title so the image has a name.
							if ( ! empty( $item['title'] ) && false !== strpos( $image_html, 'alt=""' ) ) {
								$image_html = str_replace( 'alt=""', 'alt="' . esc_attr( $item['title'] ) . '"', $image_html );
							}
							echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}
						?>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="sig-content-column">
				<?php
				foreach ( $items as $index => $item ) :
					$button_key = 'button_' . $index;
					$has_button = ! empty( $item['button_text'] );

					if ( $has_button ) {
						$this->add_render_attribute( $button_key, 'class', 'sig-button' );
						if ( ! empty( $item['button_link']['url'] ) ) {
							$this->add_link_attributes( $button_key, $item['button_link'] );
						}
					}
					?>
					<div class="sig-content-block<?php echo 0 === $index ? ' is-active' : ''; ?>" data-index="<?php echo esc_attr( $index ); ?>" aria-current="<?php echo 0 === $index ? 'true' : 'false'; ?>">
						<?php if ( ! empty( $item['title'] ) ) : ?>
							<<?php echo esc_html( $title_tag ); ?> class="sig-title"><?php echo esc_html( $item['title'] ); ?></<?php echo esc_html( $title_tag ); ?>>
						<?php endif; ?>

						<?php if ( ! empty( $item['content'] ) ) : ?>
							<div class="sig-text"><?php echo wp_kses_post( wpautop( $item['content'] ) ); ?></div>
						<?php endif; ?>

						<?php if ( $has_button ) : ?>
							<div class="sig-button-wrap">
								<a <?php $this->print_render_attribute_string( $button_key ); ?>><?php echo esc_html( $item['button_text'] ); ?></a>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
