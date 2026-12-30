<?php
/**
 * Image Trail / Cursor Follower Widget
 *
 * Two cursor-driven image effects in one widget:
 *
 *  - Trail:    images pop up along the path of the mouse, one every N pixels,
 *              then fade away. Works on the widget or on its parent container.
 *  - Follow:   a list of rows; hovering a row shows its image, which glides
 *              after the cursor with a little lag and tilt.
 *
 * Both are decorative and mouse-only (touch devices just get a tap spawn in
 * Trail mode, and a plain list in Follow mode). Keyboard focus on a row link
 * shows the image too. prefers-reduced-motion removes tilt, rotation and drift.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Image_Trail_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'image_trail';
	}

	public function get_title() {
		return __( 'Image Trail / Cursor Follower', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-cursor-move';
	}

	public function get_keywords() {
		return array( 'image', 'trail', 'cursor', 'follow', 'follower', 'mouse', 'hover', 'preview', 'portfolio' );
	}

	public function get_script_depends(): array {
		return array( 'image-trail-script' );
	}

	public function get_style_depends(): array {
		return array( 'image-trail-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Mode ---------------- */
		$this->start_controls_section(
			'section_mode',
			array(
				'label' => __( 'Effect', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Mode', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'trail'  => __( 'Image Trail (images follow the mouse path)', 'elementor-addon' ),
					'follow' => __( 'Cursor Follower (hover a row to preview its image)', 'elementor-addon' ),
				),
				'default' => 'trail',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Trail images ---------------- */
		$this->start_controls_section(
			'section_images',
			array(
				'label'     => __( 'Trail Images', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'mode' => 'trail' ),
			)
		);

		$this->add_control(
			'images',
			array(
				'label'   => __( 'Images', 'elementor-addon' ),
				'type'    => Controls_Manager::GALLERY,
				'dynamic' => array( 'active' => true ),
				'default' => array(),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'thumbnail',
				'default'   => 'medium_large',
				'separator' => 'none',
			)
		);

		$this->add_control(
			'order',
			array(
				'label'   => __( 'Order', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'sequential' => __( 'In sequence', 'elementor-addon' ),
					'random'     => __( 'Random', 'elementor-addon' ),
				),
				'default' => 'sequential',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Stage text (trail) ---------------- */
		$this->start_controls_section(
			'section_stage',
			array(
				'label'     => __( 'Text on Top (optional)', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'mode' => 'trail' ),
			)
		);

		$this->add_control(
			'stage_title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'Move your mouse', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'stage_title_tag',
			array(
				'label'   => __( 'HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'p'    => 'p',
					'div'  => 'div',
				),
				'default' => 'h2',
			)
		);

		$this->add_control(
			'stage_desc',
			array(
				'label'   => __( 'Description', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Follow rows ---------------- */
		$this->start_controls_section(
			'section_rows',
			array(
				'label'     => __( 'Rows', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'mode' => 'follow' ),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'Project name', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'subtitle',
			array(
				'label'       => __( 'Small Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'Year, category...', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Preview Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'         => __( 'Link', 'elementor-addon' ),
				'type'          => Controls_Manager::URL,
				'placeholder'   => 'https://your-link.com',
				'show_external' => true,
				'dynamic'       => array( 'active' => true ),
			)
		);

		$this->add_control(
			'rows',
			array(
				'label'       => __( 'Rows', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'title'    => __( 'Northern Lights', 'elementor-addon' ),
						'subtitle' => '2026',
					),
					array(
						'title'    => __( 'Studio Archive', 'elementor-addon' ),
						'subtitle' => '2025',
					),
					array(
						'title'    => __( 'Quiet Streets', 'elementor-addon' ),
						'subtitle' => '2024',
					),
				),
				'title_field' => '{{{ title }}}',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'row_thumbnail',
				'default'   => 'medium_large',
				'separator' => 'none',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Trail settings ---------------- */
		$this->start_controls_section(
			'section_trail',
			array(
				'label'     => __( 'Trail Behaviour', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'mode' => 'trail' ),
			)
		);

		$this->add_control(
			'area',
			array(
				'label'       => __( 'Mouse Area', 'elementor-addon' ),
				'description' => __( '"Parent container" tracks the whole section this widget sits in, so the trail can run behind other widgets.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'widget' => __( 'This widget', 'elementor-addon' ),
					'parent' => __( 'Parent container', 'elementor-addon' ),
				),
				'default'     => 'widget',
			)
		);

		$this->add_control(
			'layer',
			array(
				'label'     => __( 'Images Appear', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'above'  => __( 'Above the text', 'elementor-addon' ),
					'behind' => __( 'Behind the text', 'elementor-addon' ),
				),
				'default'   => 'behind',
				'condition' => array( 'area' => 'widget' ),
			)
		);

		$this->add_control(
			'distance',
			array(
				'label'      => __( 'Distance Between Images (px)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 30,
						'max'  => 500,
						'step' => 5,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 100,
				),
			)
		);

		$this->add_control(
			'lifetime',
			array(
				'label'      => __( 'Visible For (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 400,
						'max'  => 5000,
						'step' => 100,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 1400,
				),
			)
		);

		$this->add_control(
			'max_images',
			array(
				'label'   => __( 'Max Images on Screen', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 2,
				'max'     => 40,
				'default' => 10,
			)
		);

		$this->add_control(
			'animation_in',
			array(
				'label'   => __( 'Entrance', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'scale'  => __( 'Pop (scale up)', 'elementor-addon' ),
					'fade'   => __( 'Fade', 'elementor-addon' ),
					'slide'  => __( 'Slide up', 'elementor-addon' ),
					'reveal' => __( 'Wipe reveal', 'elementor-addon' ),
				),
				'default' => 'scale',
			)
		);

		$this->add_control(
			'exit',
			array(
				'label'   => __( 'Exit', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'fade'   => __( 'Fade out', 'elementor-addon' ),
					'shrink' => __( 'Shrink and fade', 'elementor-addon' ),
				),
				'default' => 'shrink',
			)
		);

		$this->add_control(
			'drift',
			array(
				'label'       => __( 'Drift Along Mouse Direction (px)', 'elementor-addon' ),
				'description' => __( 'Images slowly keep moving the way the mouse was going.', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 250,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 40,
				),
			)
		);

		$this->add_control(
			'rotation',
			array(
				'label'      => __( 'Random Tilt (±deg)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 45,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 8,
				),
			)
		);

		$this->add_control(
			'tap',
			array(
				'label'        => __( 'Show an Image on Tap (touch screens)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Follow settings ---------------- */
		$this->start_controls_section(
			'section_follow',
			array(
				'label'     => __( 'Follower Behaviour', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'mode' => 'follow' ),
			)
		);

		$this->add_control(
			'smooth',
			array(
				'label'       => __( 'Smoothness', 'elementor-addon' ),
				'description' => __( 'Higher = more lag behind the cursor.', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 80,
				),
			)
		);

		$this->add_control(
			'tilt',
			array(
				'label'      => __( 'Tilt While Moving (deg)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 12,
				),
			)
		);

		$this->add_control(
			'offset_x',
			array(
				'label'   => __( 'Offset X (px)', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 0,
			)
		);

		$this->add_control(
			'offset_y',
			array(
				'label'   => __( 'Offset Y (px)', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 0,
			)
		);

		$this->add_control(
			'dim_others',
			array(
				'label'        => __( 'Dim Other Rows on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'dim_opacity',
			array(
				'label'     => __( 'Dimmed Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'default'   => array(
					'unit' => 'px',
					'size' => 0.35,
				),
				'selectors' => array(
					'{{WRAPPER}} .imt-list.imt-dim:hover .imt-row:not(:hover):not(:focus-within)' => 'opacity: {{SIZE}};',
				),
				'condition' => array( 'dim_others' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Stage (trail) ---------------- */
		$this->start_controls_section(
			'section_style_stage',
			array(
				'label'     => __( 'Stage', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'mode' => 'trail' ),
			)
		);

		$this->add_responsive_control(
			'stage_height',
			array(
				'label'      => __( 'Min Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array(
						'min' => 100,
						'max' => 1200,
					),
					'vh' => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 420,
				),
				'selectors'  => array(
					'{{WRAPPER}} .imt-stage' => 'min-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'stage_background',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .imt-root',
			)
		);

		$this->add_control(
			'stage_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imt-root' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .imt-layer' => 'border-radius: inherit;',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Stage text (trail) ---------------- */
		$this->start_controls_section(
			'section_style_stage_text',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'mode' => 'trail' ),
			)
		);

		$this->add_responsive_control(
			'stage_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .imt-stage-content' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'stage_title_typography',
				'label'    => __( 'Title Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imt-stage-title',
			)
		);

		$this->add_control(
			'stage_title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imt-stage-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'stage_desc_typography',
				'label'     => __( 'Description Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .imt-stage-desc',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'stage_desc_color',
			array(
				'label'     => __( 'Description Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imt-stage-desc' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Images ---------------- */
		$this->start_controls_section(
			'section_style_images',
			array(
				'label' => __( 'Images', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'image_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array(
					'px' => array(
						'min' => 40,
						'max' => 700,
					),
					'vw' => array(
						'min' => 5,
						'max' => 60,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 220,
				),
				'selectors'  => array(
					'{{WRAPPER}} .imt-pic' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'image_ratio',
			array(
				'label'     => __( 'Aspect Ratio', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'auto'   => __( 'Original', 'elementor-addon' ),
					'1 / 1'  => '1:1',
					'4 / 5'  => '4:5',
					'3 / 4'  => '3:4',
					'4 / 3'  => '4:3',
					'16 / 9' => '16:9',
				),
				'default'   => '4 / 5',
				'selectors' => array(
					'{{WRAPPER}} .imt-pic' => 'aspect-ratio: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'image_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'    => 12,
					'right'  => 12,
					'bottom' => 12,
					'left'   => 12,
					'unit'   => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .imt-pic' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'image_border',
				'selector' => '{{WRAPPER}} .imt-pic',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'image_shadow',
				'selector' => '{{WRAPPER}} .imt-pic',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Rows (follow) ---------------- */
		$this->start_controls_section(
			'section_style_rows',
			array(
				'label'     => __( 'Rows', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'mode' => 'follow' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'row_title_typography',
				'label'    => __( 'Title Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imt-row-title',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'row_sub_typography',
				'label'    => __( 'Small Text Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imt-row-sub',
			)
		);

		$this->add_responsive_control(
			'row_padding',
			array(
				'label'      => __( 'Row Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
					'em' => array(
						'min'  => 0,
						'max'  => 5,
						'step' => 0.1,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 24,
				),
				'selectors'  => array(
					'{{WRAPPER}} .imt-link' => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'tabs_row_colors' );

		$this->start_controls_tab(
			'tab_row_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'row_title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imt-row-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'row_sub_color',
			array(
				'label'     => __( 'Small Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imt-row-sub' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_row_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'row_title_color_hover',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imt-row:hover .imt-row-title, {{WRAPPER}} .imt-row:focus-within .imt-row-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'row_sub_color_hover',
			array(
				'label'     => __( 'Small Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imt-row:hover .imt-row-sub, {{WRAPPER}} .imt-row:focus-within .imt-row-sub' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'row_line_color',
			array(
				'label'     => __( 'Divider Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imt-row' => 'border-bottom-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$mode     = 'follow' === $settings['mode'] ? 'follow' : 'trail';

		if ( 'follow' === $mode ) {
			$this->render_follow( $settings );
		} else {
			$this->render_trail( $settings );
		}
	}

	/**
	 * Trail markup: a stage with optional text. The images themselves are
	 * created by JavaScript from the URL list in data-config.
	 */
	private function render_trail( $settings ) {
		$urls = array();
		if ( ! empty( $settings['images'] ) && is_array( $settings['images'] ) ) {
			foreach ( $settings['images'] as $image ) {
				if ( empty( $image['id'] ) && empty( $image['url'] ) ) {
					continue;
				}
				$url = '';
				if ( ! empty( $image['id'] ) ) {
					$src = Group_Control_Image_Size::get_attachment_image_src( $image['id'], 'thumbnail', $settings );
					$url = $src ? $src : '';
				}
				if ( '' === $url && ! empty( $image['url'] ) ) {
					$url = $image['url'];
				}
				if ( '' !== $url ) {
					$urls[] = esc_url_raw( $url );
				}
			}
		}

		$config = array(
			'mode'     => 'trail',
			'images'   => $urls,
			'order'    => 'random' === $settings['order'] ? 'random' : 'sequential',
			'area'     => 'parent' === $settings['area'] ? 'parent' : 'widget',
			'distance' => $this->num( $settings['distance'], 100 ),
			'lifetime' => $this->num( $settings['lifetime'], 1400 ),
			'max'      => max( 2, (int) $settings['max_images'] ),
			'in'       => in_array( $settings['animation_in'], array( 'scale', 'fade', 'slide', 'reveal' ), true ) ? $settings['animation_in'] : 'scale',
			'exit'     => 'fade' === $settings['exit'] ? 'fade' : 'shrink',
			'drift'    => $this->num( $settings['drift'], 40 ),
			'rotation' => $this->num( $settings['rotation'], 8 ),
			'tap'      => 'yes' === $settings['tap'],
		);

		$classes = array( 'imt-root', 'imt-mode-trail' );
		if ( 'widget' === $config['area'] && 'above' === $settings['layer'] ) {
			$classes[] = 'imt-layer-above';
		}

		$title_tag = in_array( $settings['stage_title_tag'], array( 'h1', 'h2', 'h3', 'h4', 'p', 'div' ), true ) ? $settings['stage_title_tag'] : 'h2';
		$title     = isset( $settings['stage_title'] ) ? trim( $settings['stage_title'] ) : '';
		$desc      = isset( $settings['stage_desc'] ) ? trim( $settings['stage_desc'] ) : '';
		$editing   = \Elementor\Plugin::$instance->editor->is_edit_mode();

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-config="' . esc_attr( wp_json_encode( $config ) ) . '">';
		echo '<div class="imt-stage"><div class="imt-stage-content">';
		if ( '' !== $title ) {
			echo '<' . esc_attr( $title_tag ) . ' class="imt-stage-title">' . esc_html( $title ) . '</' . esc_attr( $title_tag ) . '>';
		}
		if ( '' !== $desc ) {
			echo '<p class="imt-stage-desc">' . esc_html( $desc ) . '</p>';
		}
		if ( $editing && empty( $urls ) ) {
			echo '<p class="imt-hint">' . esc_html__( 'Add images in the Trail Images section, then move your mouse over this area.', 'elementor-addon' ) . '</p>';
		}
		echo '</div></div></div>';
	}

	/**
	 * Follow markup: a list of rows plus one floating preview that holds a
	 * stacked image per row (JS shows the one for the hovered row).
	 */
	private function render_follow( $settings ) {
		$rows = ! empty( $settings['rows'] ) && is_array( $settings['rows'] ) ? $settings['rows'] : array();

		$config = array(
			'mode'    => 'follow',
			'smooth'  => $this->num( $settings['smooth'], 80 ),
			'tilt'    => $this->num( $settings['tilt'], 12 ),
			'offsetX' => (float) $settings['offset_x'],
			'offsetY' => (float) $settings['offset_y'],
		);

		$list_html = '';
		$pics_html = '';
		$count     = 0;

		foreach ( $rows as $index => $row ) {
			$title = isset( $row['title'] ) ? trim( $row['title'] ) : '';
			if ( '' === $title ) {
				continue;
			}
			$sub = isset( $row['subtitle'] ) ? trim( $row['subtitle'] ) : '';

			$inner = '<span class="imt-row-title">' . esc_html( $title ) . '</span>';
			if ( '' !== $sub ) {
				$inner .= '<span class="imt-row-sub">' . esc_html( $sub ) . '</span>';
			}

			if ( ! empty( $row['link']['url'] ) ) {
				$key = 'imt_link_' . $index;
				$this->add_render_attribute( $key, 'class', 'imt-link' );
				$this->add_link_attributes( $key, $row['link'] );
				$item = '<a ' . $this->get_render_attribute_string( $key ) . '>' . $inner . '</a>';
			} else {
				$item = '<div class="imt-link">' . $inner . '</div>';
			}

			$list_html .= '<li class="imt-row" data-index="' . esc_attr( $count ) . '">' . $item . '</li>';

			$url = '';
			if ( ! empty( $row['image']['id'] ) ) {
				$src = Group_Control_Image_Size::get_attachment_image_src( $row['image']['id'], 'row_thumbnail', $settings );
				$url = $src ? $src : '';
			}
			if ( '' === $url && ! empty( $row['image']['url'] ) ) {
				$url = $row['image']['url'];
			}
			if ( '' !== $url ) {
				$pics_html .= '<img class="imt-pic" data-index="' . esc_attr( $count ) . '" src="' . esc_url( $url ) . '" alt="" decoding="async" draggable="false">';
			} else {
				// Keep indexes aligned: a blank slot for rows without an image.
				$pics_html .= '<span class="imt-pic imt-pic-empty" data-index="' . esc_attr( $count ) . '"></span>';
			}

			++$count;
		}

		if ( 0 === $count ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Add some rows to use the cursor follower.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$list_class = 'imt-list' . ( 'yes' === $settings['dim_others'] ? ' imt-dim' : '' );

		// Every value below is escaped where it is built.
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div class="imt-root imt-mode-follow" data-config="' . esc_attr( wp_json_encode( $config ) ) . '">';
		echo '<ul class="' . esc_attr( $list_class ) . '">' . $list_html . '</ul>';
		echo '<div class="imt-follower" aria-hidden="true"><div class="imt-follower-inner">' . $pics_html . '</div></div>';
		echo '</div>';
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Read a SLIDER control value as a float, with a fallback.
	 */
	private function num( $control, $fallback ) {
		if ( is_array( $control ) && isset( $control['size'] ) && '' !== $control['size'] ) {
			return (float) $control['size'];
		}
		return (float) $fallback;
	}
}
