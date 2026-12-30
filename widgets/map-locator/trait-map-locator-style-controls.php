<?php
/**
 * Map Locator: style tab controls.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

trait Imagint_Map_Locator_Style_Controls {

	private function register_style_controls() {

		/* =====================================================
		 * STYLE: Layout & map
		 * =================================================== */
		$this->start_controls_section(
			'style_map',
			array(
				'label' => __( 'Map', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'map_height',
			array(
				'label'          => __( 'Map Height', 'elementor-addon' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', 'vh' ),
				'range'          => array(
					'px' => array( 'min' => 200, 'max' => 1000 ),
					'vh' => array( 'min' => 20, 'max' => 100 ),
				),
				'default'        => array( 'size' => 460, 'unit' => 'px' ),
				'tablet_default' => array( 'size' => 420, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 320, 'unit' => 'px' ),
				'selectors'      => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-h: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'     => __( 'Gap Between Map And List', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'   => array( 'size' => 16 ),
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'map_radius',
			array(
				'label'      => __( 'Map Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ml-map, {{WRAPPER}} .ml-overlay-clip' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'map_shadow',
				'selector' => '{{WRAPPER}} .ml-map',
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Pins
		 * =================================================== */
		$this->start_controls_section(
			'style_pins',
			array(
				'label' => __( 'Map Pins', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'pin_color',
			array(
				'label'     => __( 'Pin Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e53935',
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-pin: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'pin_color_active',
			array(
				'label'     => __( 'Selected Pin Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0b4fb3',
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-pin-active: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'pin_size',
			array(
				'label'     => __( 'Pin Width', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 14, 'max' => 80 ) ),
				'default'   => array( 'size' => 26 ),
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-pin-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'label_typo',
				'label'     => __( 'Pin Label Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ml-marker-label',
				'condition' => array( 'show_labels' => 'yes' ),
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Pin Label Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#c62828',
				'selectors' => array(
					'{{WRAPPER}} .ml-marker-label' => 'color: {{VALUE}};',
				),
				'condition' => array( 'show_labels' => 'yes' ),
			)
		);

		$this->add_control(
			'label_halo',
			array(
				'label'     => __( 'Pin Label Outline', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ml-marker-label' => '--ml-halo: {{VALUE}};',
				),
				'condition' => array( 'show_labels' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: List panel
		 * =================================================== */
		$this->start_controls_section(
			'style_panel',
			array(
				'label'     => __( 'List Panel', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_panel' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'panel_width',
			array(
				'label'          => __( 'Width (when beside the map)', 'elementor-addon' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', '%' ),
				'range'          => array(
					'px' => array( 'min' => 200, 'max' => 700 ),
					'%'  => array( 'min' => 15, 'max' => 60 ),
				),
				'default'        => array( 'size' => 340, 'unit' => 'px' ),
				'tablet_default' => array( 'size' => 300, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 280, 'unit' => 'px' ),
				'selectors'      => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-panel-w-set: {{SIZE}}{{UNIT}};',
				),
				'condition'      => array( 'list_layout' => array( 'side', 'overlay' ) ),
			)
		);

		$this->add_responsive_control(
			'panel_max_height',
			array(
				'label'       => __( 'Max Height', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', 'vh' ),
				'range'       => array(
					'px' => array( 'min' => 150, 'max' => 1000 ),
					'vh' => array( 'min' => 20, 'max' => 100 ),
				),
				'description' => __( 'Empty = same height as the map. The list scrolls when it is longer.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .ml-panel' => 'max-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'panel_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ml-panel' => 'background-color: {{VALUE}}; --ml-panel-bg: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'default'    => array(
					'top'      => 24,
					'right'    => 16,
					'bottom'   => 24,
					'left'     => 24,
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ml-panel-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'panel_border',
				'selector' => '{{WRAPPER}} .ml-panel',
			)
		);

		$this->add_responsive_control(
			'panel_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ml-panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .ml-panel',
			)
		);

		$this->add_control(
			'heading_scrollbar',
			array(
				'label'     => __( 'Scrollbar', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'scroll_thumb',
			array(
				'label'     => __( 'Thumb Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1e3a8a',
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-sb-thumb: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'scroll_track',
			array(
				'label'     => __( 'Track Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#d1d5db',
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-sb-track: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'scroll_width',
			array(
				'label'     => __( 'Width', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 2, 'max' => 14 ) ),
				'default'   => array( 'size' => 4 ),
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-sb-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Overlay button, grid cards and table
		 * =================================================== */
		$this->start_controls_section(
			'style_layouts',
			array(
				'label'     => __( 'Overlay Button, Cards & Table', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'show_panel'  => 'yes',
					'list_layout' => array( 'overlay', 'grid', 'table' ),
				),
			)
		);

		$this->add_control(
			'toggle_bg',
			array(
				'label'     => __( 'Hamburger Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-toggle-bg: {{VALUE}};' ),
				'condition' => array( 'list_layout' => 'overlay' ),
			)
		);

		$this->add_control(
			'toggle_hover_bg',
			array(
				'label'     => __( 'Hamburger Button Hover Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-toggle-hover-bg: {{VALUE}};' ),
				'condition' => array( 'list_layout' => 'overlay' ),
			)
		);

		$this->add_control(
			'toggle_color',
			array(
				'label'     => __( 'Hamburger Icon Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-toggle-color: {{VALUE}};' ),
				'condition' => array( 'list_layout' => 'overlay' ),
			)
		);

		$this->add_responsive_control(
			'toggle_top',
			array(
				'label'       => __( 'Hamburger Button Top Offset', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'description' => __( 'Raise this if it overlaps the map\'s own buttons.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .ml-wrap' => '--ml-toggle-top: {{SIZE}}{{UNIT}};' ),
				'condition'   => array( 'list_layout' => 'overlay' ),
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Card / Row Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-card-bg: {{VALUE}};' ),
				'condition' => array( 'list_layout' => array( 'grid', 'table' ) ),
			)
		);

		$this->add_control(
			'card_border',
			array(
				'label'     => __( 'Card / Row Border Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-card-border: {{VALUE}};' ),
				'condition' => array( 'list_layout' => array( 'grid', 'table' ) ),
			)
		);

		$this->add_control(
			'card_hover_border',
			array(
				'label'     => __( 'Card / Row Active Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-card-active: {{VALUE}};' ),
				'condition' => array( 'list_layout' => array( 'grid', 'table' ) ),
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'     => __( 'Card Radius', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-card-radius: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'list_layout' => 'grid' ),
			)
		);

		$this->add_responsive_control(
			'card_gap',
			array(
				'label'     => __( 'Gap Between Cards', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors' => array( '{{WRAPPER}} .ml-layout-grid .ml-items' => 'gap: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'list_layout' => 'grid' ),
			)
		);

		$this->add_control(
			'th_bg',
			array(
				'label'     => __( 'Table Header Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-th-bg: {{VALUE}};' ),
				'condition' => array( 'list_layout' => 'table' ),
			)
		);

		$this->add_control(
			'th_color',
			array(
				'label'     => __( 'Table Header Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-th-color: {{VALUE}};' ),
				'condition' => array( 'list_layout' => 'table' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Chips & search highlight
		 * =================================================== */
		$this->start_controls_section(
			'style_chips',
			array(
				'label'     => __( 'Filter Chips & Highlight', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_panel' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'chip_typo',
				'selector'  => '{{WRAPPER}} .ml-chip',
				'condition' => array( 'show_chips' => 'yes' ),
			)
		);

		$this->add_control(
			'chip_color',
			array(
				'label'     => __( 'Chip Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-chip-color: {{VALUE}};' ),
				'condition' => array( 'show_chips' => 'yes' ),
			)
		);

		$this->add_control(
			'chip_bg',
			array(
				'label'     => __( 'Chip Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-chip-bg: {{VALUE}};' ),
				'condition' => array( 'show_chips' => 'yes' ),
			)
		);

		$this->add_control(
			'chip_hover_bg',
			array(
				'label'     => __( 'Chip Hover Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-chip-hover-bg: {{VALUE}};' ),
				'condition' => array( 'show_chips' => 'yes' ),
			)
		);

		$this->add_control(
			'chip_active_color',
			array(
				'label'     => __( 'Active Chip Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-chip-active-color: {{VALUE}};' ),
				'condition' => array( 'show_chips' => 'yes' ),
			)
		);

		$this->add_control(
			'chip_active_bg',
			array(
				'label'     => __( 'Active Chip Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-chip-active-bg: {{VALUE}};' ),
				'condition' => array( 'show_chips' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'chip_radius',
			array(
				'label'      => __( 'Chip Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ml-wrap' => '--ml-chip-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'show_chips' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'chip_gap',
			array(
				'label'     => __( 'Gap Between Chips', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array( '{{WRAPPER}} .ml-chips' => 'gap: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'show_chips' => 'yes' ),
			)
		);

		$this->add_control(
			'mark_bg',
			array(
				'label'     => __( 'Search Highlight Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-mark-bg: {{VALUE}};' ),
				'separator' => 'before',
				'condition' => array( 'show_search' => 'yes' ),
			)
		);

		$this->add_control(
			'mark_color',
			array(
				'label'     => __( 'Search Highlight Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ml-wrap' => '--ml-mark-color: {{VALUE}};' ),
				'condition' => array( 'show_search' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Header, category, items
		 * =================================================== */
		$this->start_controls_section(
			'style_text',
			array(
				'label'     => __( 'List Text', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_panel' => 'yes' ),
			)
		);

		$this->add_control(
			'heading_header',
			array(
				'label' => __( 'Header', 'elementor-addon' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'selector' => '{{WRAPPER}} .ml-title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2b2b2b',
				'selectors' => array(
					'{{WRAPPER}} .ml-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'title_space',
			array(
				'label'     => __( 'Space Below', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'   => array( 'size' => 24 ),
				'selectors' => array(
					'{{WRAPPER}} .ml-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'heading_category',
			array(
				'label'     => __( 'Category', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'cat_typo',
				'selector' => '{{WRAPPER}} .ml-cat-title',
			)
		);

		$this->add_control(
			'cat_color',
			array(
				'label'     => __( 'Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0b4fb3',
				'selectors' => array(
					'{{WRAPPER}} .ml-cat-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'cat_space',
			array(
				'label'     => __( 'Space Below', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'   => array( 'size' => 12 ),
				'selectors' => array(
					'{{WRAPPER}} .ml-cat-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'heading_item',
			array(
				'label'     => __( 'Location Name', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'item_typo',
				'selector' => '{{WRAPPER}} .ml-item-name',
			)
		);

		$this->add_control(
			'item_color',
			array(
				'label'     => __( 'Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2b2b2b',
				'selectors' => array(
					'{{WRAPPER}} .ml-item-name' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'item_color_active',
			array(
				'label'     => __( 'Colour When Selected / Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0b4fb3',
				'selectors' => array(
					'{{WRAPPER}} .ml-item:hover .ml-item-name, {{WRAPPER}} .ml-item.ml-active .ml-item-name' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'heading_addr',
			array(
				'label'     => __( 'Address', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'addr_typo',
				'selector' => '{{WRAPPER}} .ml-item-addr',
			)
		);

		$this->add_control(
			'addr_color',
			array(
				'label'     => __( 'Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#5f6368',
				'selectors' => array(
					'{{WRAPPER}} .ml-item-addr' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'heading_icon',
			array(
				'label'     => __( 'List Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0b4fb3',
				'selectors' => array(
					'{{WRAPPER}} .ml-item-icon' => 'color: {{VALUE}}; fill: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'     => __( 'Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 8, 'max' => 40 ) ),
				'default'   => array( 'size' => 14 ),
				'selectors' => array(
					'{{WRAPPER}} .ml-item-icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ml-item-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'heading_item_box',
			array(
				'label'     => __( 'List Item Box', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'item_space',
			array(
				'label'     => __( 'Space Between Items', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'   => array( 'size' => 18 ),
				'selectors' => array(
					'{{WRAPPER}} .ml-items' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'item_bg_active',
			array(
				'label'     => __( 'Background When Selected / Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ml-item:hover, {{WRAPPER}} .ml-item.ml-active' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_padding',
			array(
				'label'      => __( 'Item Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .ml-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_radius',
			array(
				'label'      => __( 'Item Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ml-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Tooltip
		 * =================================================== */
		$this->start_controls_section(
			'style_popup',
			array(
				'label' => __( 'Tooltip', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'popup_width',
			array(
				'label'     => __( 'Width', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 180, 'max' => 480 ) ),
				'default'   => array( 'size' => 270 ),
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-popup-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'popup_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-popup-bg: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'popup_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .ml-popup-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'popup_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'      => 10,
					'right'    => 10,
					'bottom'   => 10,
					'left'     => 10,
					'unit'     => 'px',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ml-popup' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'popup_shadow',
				'selector' => '{{WRAPPER}} .ml-popup',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'popup_title_typo',
				'label'     => __( 'Title Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ml-popup-title',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'popup_title_color',
			array(
				'label'     => __( 'Title Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2b2b2b',
				'selectors' => array(
					'{{WRAPPER}} .ml-popup-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'popup_text_typo',
				'label'    => __( 'Text Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .ml-popup-addr, {{WRAPPER}} .ml-popup-meta',
			)
		);

		$this->add_control(
			'popup_text_color',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#5f6368',
				'selectors' => array(
					'{{WRAPPER}} .ml-popup-addr, {{WRAPPER}} .ml-popup-meta, {{WRAPPER}} .ml-popup-meta a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#0b4fb3',
				'selectors' => array(
					'{{WRAPPER}} .ml-popup-btn' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'btn_color',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ml-popup-btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_bg_hover',
			array(
				'label'     => __( 'Button Background (hover)', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ml-popup-btn:hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'btn_radius',
			array(
				'label'      => __( 'Button Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ml-popup-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Clusters & Near Me
		 * =================================================== */
		$this->start_controls_section(
			'style_locate',
			array(
				'label' => __( 'Clusters & Near Me', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'cluster_bg',
			array(
				'label'     => __( 'Cluster Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-cluster-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'cluster_color',
			array(
				'label'     => __( 'Cluster Number', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-cluster-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'near_bg',
			array(
				'label'     => __( 'Near Me Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-near-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'near_color',
			array(
				'label'     => __( 'Near Me Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-near-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'near_bg_on',
			array(
				'label'     => __( 'Near Me Button Background (location on)', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-near-bg-on: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'user_dot_color',
			array(
				'label'     => __( '"You Are Here" Dot', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-user: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}
}
