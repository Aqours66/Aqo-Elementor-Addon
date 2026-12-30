<?php
/**
 * Image Hotspots Widget
 *
 * Pins clickable / hoverable points on an image. Every point opens a tooltip
 * with a title, text, optional picture and an optional link.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Repeater;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;

class Elementor_Image_Hotspots_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'spots',
			'fields'     => array(
				'spot_label' => array( 'label' => __( 'Name', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'spot_x' => array( 'label' => __( 'Horizontal (%)', 'elementor-addon' ), 'type' => 'percent', 'post' => '' ),
				'spot_y' => array( 'label' => __( 'Vertical (%)', 'elementor-addon' ), 'type' => 'percent', 'post' => '' ),
				'spot_title' => array( 'label' => __( 'Tooltip Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'spot_content' => array( 'label' => __( 'Tooltip Text', 'elementor-addon' ), 'type' => 'html', 'post' => 'excerpt' ),
				'spot_image' => array( 'label' => __( 'Picture', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'spot_link' => array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
				'spot_link_text' => array( 'label' => __( 'Link Text', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
			),
			'defaults'   => array(
				'spot_link_text' => __( 'Learn more', 'elementor-addon' ),
				'spot_side' => 'default',
				'spot_icon' => array( 'value' => '', 'library' => '' ),
			),
		);
	}


	public function get_name() {
		return 'imagint_image_hotspots';
	}

	public function get_title() {
		return __( 'Image Hotspots', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-image-hotspot';
	}

	public function get_keywords() {
		return array( 'hotspot', 'hotspots', 'image', 'tooltip', 'pin', 'marker', 'annotation', 'point', 'interactive' );
	}

	public function get_style_depends(): array {
		return array( 'image-hotspots-style' );
	}

	public function get_script_depends(): array {
		return array( 'image-hotspots-script' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Content: Image ---------------- */
		$this->start_controls_section(
			'image_section',
			array(
				'label' => __( 'Image', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'image',
			array(
				'label'   => __( 'Choose Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'image',
				'default'   => 'large',
				'separator' => 'none',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Hotspots ---------------- */
		$this->start_controls_section(
			'spots_section',
			array(
				'label' => __( 'Hotspots', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'spot_label',
			array(
				'label'       => __( 'Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Hotspot', 'elementor-addon' ),
				'description' => __( 'Shown in this list and read out by screen readers.', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'spot_pos_heading',
			array(
				'label'     => __( 'Position on the image', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$repeater->add_control(
			'spot_x',
			array(
				'label'      => __( 'Horizontal (%)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100, 'step' => 0.1 ) ),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} {{CURRENT_ITEM}}' => 'left: {{SIZE}}%;',
				),
			)
		);

		$repeater->add_control(
			'spot_y',
			array(
				'label'      => __( 'Vertical (%)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100, 'step' => 0.1 ) ),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} {{CURRENT_ITEM}}' => 'top: {{SIZE}}%;',
				),
			)
		);

		$repeater->add_control(
			'spot_tip_heading',
			array(
				'label'     => __( 'Tooltip', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$repeater->add_control(
			'spot_title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'default'     => __( 'Tooltip title', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'spot_content',
			array(
				'label'   => __( 'Text', 'elementor-addon' ),
				'type'    => Controls_Manager::WYSIWYG,
				'dynamic' => array( 'active' => true ),
				'default' => __( 'Describe this part of the image.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'spot_image',
			array(
				'label'   => __( 'Picture (optional)', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'spot_link',
			array(
				'label'       => __( 'Link (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://your-link.com',
			)
		);

		$repeater->add_control(
			'spot_link_text',
			array(
				'label'     => __( 'Link Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Learn more', 'elementor-addon' ),
				'condition' => array( 'spot_link[url]!' => '' ),
			)
		);

		$repeater->add_control(
			'spot_adv_heading',
			array(
				'label'     => __( 'This hotspot only', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$repeater->add_control(
			'spot_side',
			array(
				'label'   => __( 'Tooltip Side', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array(
					'default' => __( 'Same as widget', 'elementor-addon' ),
					'top'     => __( 'Top', 'elementor-addon' ),
					'bottom'  => __( 'Bottom', 'elementor-addon' ),
					'left'    => __( 'Left', 'elementor-addon' ),
					'right'   => __( 'Right', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'spot_icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'Leave empty to use the icon (or number / dot) chosen in the Behavior section.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'spot_color',
			array(
				'label'       => __( 'Marker Color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Leave empty to use the color from the Style tab.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} {{CURRENT_ITEM}}' => '--ih-marker-bg: {{VALUE}}; --ih-marker-hover-bg: {{VALUE}}; --ih-pulse: {{VALUE}};',
				),
			)
		);

		$repeater->add_control(
			'spot_hide',
			array(
				'label'   => __( 'Hide On', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''       => __( 'Nothing (show everywhere)', 'elementor-addon' ),
					'mobile' => __( 'Mobile', 'elementor-addon' ),
					'tablet' => __( 'Tablet and mobile', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'spots',
			array(
				'label'       => __( 'Hotspots', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'title_field' => '{{{ spot_label }}}',
				'default'     => array(
					array(
						'spot_label'   => __( 'Hotspot 1', 'elementor-addon' ),
						'spot_title'   => __( 'First point', 'elementor-addon' ),
						'spot_content' => __( 'Describe this part of the image.', 'elementor-addon' ),
						'spot_x'       => array( 'size' => 30, 'unit' => '%' ),
						'spot_y'       => array( 'size' => 40, 'unit' => '%' ),
					),
					array(
						'spot_label'   => __( 'Hotspot 2', 'elementor-addon' ),
						'spot_title'   => __( 'Second point', 'elementor-addon' ),
						'spot_content' => __( 'Describe this part of the image.', 'elementor-addon' ),
						'spot_x'       => array( 'size' => 68, 'unit' => '%' ),
						'spot_y'       => array( 'size' => 60, 'unit' => '%' ),
					),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Behavior ---------------- */
		$this->start_controls_section(
			'behavior_section',
			array(
				'label' => __( 'Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'trigger',
			array(
				'label'       => __( 'Show Tooltip On', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'hover',
				'options'     => array(
					'hover'  => __( 'Hover (tap on touch screens)', 'elementor-addon' ),
					'click'  => __( 'Click', 'elementor-addon' ),
					'always' => __( 'Always visible', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'close_others',
			array(
				'label'     => __( 'Close Other Tooltips', 'elementor-addon' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'trigger!' => 'always' ),
			)
		);

		$this->add_control(
			'tooltip_side',
			array(
				'label'       => __( 'Tooltip Side', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'top',
				'options'     => array(
					'top'    => __( 'Top', 'elementor-addon' ),
					'bottom' => __( 'Bottom', 'elementor-addon' ),
					'left'   => __( 'Left', 'elementor-addon' ),
					'right'  => __( 'Right', 'elementor-addon' ),
				),
				'description' => __( 'If there is no room on that side, the tooltip moves to the opposite side by itself.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_arrow',
			array(
				'label'   => __( 'Show Arrow', 'elementor-addon' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'marker_type',
			array(
				'label'   => __( 'Marker', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'icon',
				'options' => array(
					'icon'   => __( 'Icon', 'elementor-addon' ),
					'number' => __( 'Number', 'elementor-addon' ),
					'dot'    => __( 'Plain dot', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'marker_icon',
			array(
				'label'     => __( 'Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array( 'value' => 'fas fa-plus', 'library' => 'fa-solid' ),
				'condition' => array( 'marker_type' => 'icon' ),
			)
		);

		$this->add_control(
			'pulse',
			array(
				'label'   => __( 'Pulse Animation', 'elementor-addon' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'editor_show_all',
			array(
				'label'        => __( 'Show All Tooltips in the Editor', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'description'  => __( 'Only affects this editor preview, to help you place the points. Visitors never see it.', 'elementor-addon' ),
				'separator'    => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Image ---------------- */
		$this->start_controls_section(
			'style_image',
			array(
				'label' => __( 'Image', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'image_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .ih-stage > img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Marker ---------------- */
		$this->start_controls_section(
			'style_marker',
			array(
				'label' => __( 'Marker', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'marker_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 90 ) ),
				'default'    => array( 'size' => 28, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ih-widget' => '--ih-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'marker_shape',
			array(
				'label'     => __( 'Shape', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '50%',
				'options'   => array(
					'50%' => __( 'Circle', 'elementor-addon' ),
					'30%' => __( 'Rounded', 'elementor-addon' ),
					'0'   => __( 'Square', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .ih-marker, {{WRAPPER}} .ih-pulse' => 'border-radius: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'marker_typography',
				'label'     => __( 'Number Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ih-marker',
				'condition' => array( 'marker_type' => 'number' ),
			)
		);

		$this->start_controls_tabs( 'marker_tabs' );

		$this->start_controls_tab( 'marker_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'marker_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6a4df0',
				'selectors' => array(
					'{{WRAPPER}} .ih-widget' => '--ih-marker-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'marker_color',
			array(
				'label'     => __( 'Icon / Number Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ih-widget' => '--ih-marker-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'marker_hover', array( 'label' => __( 'Hover / Open', 'elementor-addon' ) ) );

		$this->add_control(
			'marker_hover_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4f36c8',
				'selectors' => array(
					'{{WRAPPER}} .ih-widget' => '--ih-marker-hover-bg: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'marker_border',
				'selector'  => '{{WRAPPER}} .ih-marker',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'pulse_color',
			array(
				'label'     => __( 'Pulse Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6a4df0',
				'selectors' => array(
					'{{WRAPPER}} .ih-widget' => '--ih-pulse: {{VALUE}};',
				),
				'condition' => array( 'pulse' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Tooltip ---------------- */
		$this->start_controls_section(
			'style_tooltip',
			array(
				'label' => __( 'Tooltip', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'tip_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 120, 'max' => 600 ) ),
				'default'    => array( 'size' => 260, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ih-widget' => '--ih-tip-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'tip_gap',
			array(
				'label'      => __( 'Distance From Marker', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'default'    => array( 'size' => 14, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ih-widget' => '--ih-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'tip_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ih-widget' => '--ih-tip-bg: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'tip_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .ih-tooltip' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'tip_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ih-tooltip' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'tip_border',
				'selector' => '{{WRAPPER}} .ih-tooltip',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'tip_shadow',
				'selector' => '{{WRAPPER}} .ih-tooltip',
			)
		);

		$this->add_responsive_control(
			'tip_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .ih-tooltip' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tip_title_heading',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'tip_title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ih-tip-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tip_title_typography',
				'selector' => '{{WRAPPER}} .ih-tip-title',
			)
		);

		$this->add_control(
			'tip_body_heading',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'tip_body_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ih-tooltip' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tip_body_typography',
				'selector' => '{{WRAPPER}} .ih-tip-body',
			)
		);

		$this->add_control(
			'tip_link_heading',
			array(
				'label'     => __( 'Link', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'tip_link_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ih-tip-link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'tip_link_hover_color',
			array(
				'label'     => __( 'Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ih-tip-link:hover, {{WRAPPER}} .ih-tip-link:focus' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tip_link_typography',
				'selector' => '{{WRAPPER}} .ih-tip-link',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render the marker's inner content (icon, number or nothing).
	 *
	 * A hotspot's own icon wins over the widget-wide Marker setting.
	 */
	private function render_marker_inner( $settings, $index, $spot = array() ) {
		if ( ! empty( $spot['spot_icon']['value'] ) ) {
			echo '<span class="ih-marker-inner" aria-hidden="true">';
			Icons_Manager::render_icon( $spot['spot_icon'], array( 'aria-hidden' => 'true' ) );
			echo '</span>';
			return;
		}
		if ( 'number' === $settings['marker_type'] ) {
			echo '<span class="ih-marker-inner" aria-hidden="true">' . (int) ( $index + 1 ) . '</span>';
			return;
		}
		if ( 'icon' === $settings['marker_type'] && ! empty( $settings['marker_icon']['value'] ) ) {
			echo '<span class="ih-marker-inner" aria-hidden="true">';
			Icons_Manager::render_icon( $settings['marker_icon'], array( 'aria-hidden' => 'true' ) );
			echo '</span>';
		}
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		if ( empty( $settings['image']['url'] ) ) {
			return;
		}

		$dynamic = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['spots'] = $dynamic;
		}
		$spots   = ! empty( $settings['spots'] ) && is_array( $settings['spots'] ) ? $settings['spots'] : array();
		$trigger = in_array( $settings['trigger'], array( 'hover', 'click', 'always' ), true ) ? $settings['trigger'] : 'hover';
		$side    = in_array( $settings['tooltip_side'], array( 'top', 'bottom', 'left', 'right' ), true ) ? $settings['tooltip_side'] : 'top';

		$is_edit = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();

		$classes = array( 'ih-widget', 'ih-trigger-' . $trigger );
		if ( 'yes' === $settings['show_arrow'] ) {
			$classes[] = 'ih-arrows';
		}
		if ( $is_edit && 'yes' === $settings['editor_show_all'] ) {
			$classes[] = 'ih-editor-all';
		}

		$this->add_render_attribute(
			'wrap',
			array(
				'class'        => $classes,
				'data-trigger' => $trigger,
				'data-close'   => ( 'yes' === $settings['close_others'] && 'always' !== $trigger ) ? 'yes' : 'no',
			)
		);
		?>
		<div <?php echo $this->get_render_attribute_string( 'wrap' ); ?>>
			<div class="ih-stage">
				<?php echo Group_Control_Image_Size::get_attachment_image_html( $settings, 'image' ); ?>

				<?php
				foreach ( $spots as $index => $spot ) {
					$uid       = 'ih-' . $this->get_id() . '-' . $index;
					$title     = isset( $spot['spot_title'] ) ? $spot['spot_title'] : '';
					$content   = isset( $spot['spot_content'] ) ? $spot['spot_content'] : '';
					$has_img   = ! empty( $spot['spot_image']['url'] );
					$has_link  = ! empty( $spot['spot_link']['url'] );
					$has_tip   = ( '' !== $title || '' !== trim( wp_strip_all_tags( $content ) ) || $has_img || $has_link );
					$name      = ! empty( $spot['spot_label'] ) ? $spot['spot_label'] : ( '' !== $title ? $title : sprintf( /* translators: %d: hotspot number */ __( 'Hotspot %d', 'elementor-addon' ), $index + 1 ) );
					$spot_side = ( ! empty( $spot['spot_side'] ) && 'default' !== $spot['spot_side'] ) ? $spot['spot_side'] : $side;

					$spot_classes = array( 'ih-spot', 'ih-side-' . $spot_side, 'elementor-repeater-item-' . ( isset( $spot['_id'] ) ? $spot['_id'] : 'dyn' . $index ) );
					$hide = isset( $spot['spot_hide'] ) ? $spot['spot_hide'] : '';
					if ( 'mobile' === $hide ) {
						$spot_classes[] = 'elementor-hidden-mobile';
					} elseif ( 'tablet' === $hide ) {
						$spot_classes[] = 'elementor-hidden-tablet';
						$spot_classes[] = 'elementor-hidden-mobile';
					}

					$spot_key = 'spot_' . $index;
					$this->add_render_attribute(
						$spot_key,
						array(
							'class'    => $spot_classes,
							'data-pos' => $spot_side,
						)
					);

					$marker_key = 'marker_' . $index;
					$this->add_render_attribute(
						$marker_key,
						array(
							'class'      => 'ih-marker',
							'type'       => 'button',
							'aria-label' => $name,
						)
					);
					if ( $has_tip ) {
						$this->add_render_attribute(
							$marker_key,
							array(
								'aria-expanded' => 'false',
								'aria-controls' => $uid,
							)
						);
					}
					?>
					<div <?php echo $this->get_render_attribute_string( $spot_key ); ?>>
						<?php if ( 'yes' === $settings['pulse'] ) : ?>
							<span class="ih-pulse" aria-hidden="true"></span>
						<?php endif; ?>

						<button <?php echo $this->get_render_attribute_string( $marker_key ); ?>>
							<?php $this->render_marker_inner( $settings, $index, $spot ); ?>
						</button>

						<?php if ( $has_tip ) : ?>
							<div class="ih-tooltip" id="<?php echo esc_attr( $uid ); ?>" role="group" aria-label="<?php echo esc_attr( $name ); ?>">
								<span class="ih-arrow" aria-hidden="true"></span>

								<?php if ( $has_img ) : ?>
									<div class="ih-tip-img">
										<?php
										if ( ! empty( $spot['spot_image']['id'] ) ) {
											echo wp_get_attachment_image( (int) $spot['spot_image']['id'], 'medium_large' );
										} else {
											echo '<img src="' . esc_url( $spot['spot_image']['url'] ) . '" alt="" loading="lazy">';
										}
										?>
									</div>
								<?php endif; ?>

								<?php if ( '' !== $title ) : ?>
									<div class="ih-tip-title"><?php echo esc_html( $title ); ?></div>
								<?php endif; ?>

								<?php if ( '' !== trim( wp_strip_all_tags( $content ) ) ) : ?>
									<div class="ih-tip-body"><?php echo $this->parse_text_editor( $content ); ?></div>
								<?php endif; ?>

								<?php
								if ( $has_link ) {
									$link_key = 'link_' . $index;
									$this->add_link_attributes( $link_key, $spot['spot_link'] );
									$this->add_render_attribute( $link_key, 'class', 'ih-tip-link' );
									$link_text = ! empty( $spot['spot_link_text'] ) ? $spot['spot_link_text'] : __( 'Learn more', 'elementor-addon' );
									?>
									<a <?php echo $this->get_render_attribute_string( $link_key ); ?>><?php echo esc_html( $link_text ); ?></a>
								<?php } ?>
							</div>
						<?php endif; ?>
					</div>
					<?php
				}
				?>
			</div>
		</div>
		<?php
	}
}
