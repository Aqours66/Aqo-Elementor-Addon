<?php
/**
 * Animated Counter Widget
 *
 * Counts a number up (or down) when it scrolls into view. Optional prefix and
 * suffix, K/M/B abbreviation, thousands separators, an icon, a title and
 * description, and a progress ring or bar that fills in sync with the count.
 *
 * Without JavaScript (or with "reduce motion" enabled) the final value is
 * shown straight away, and screen readers always read the final value.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Animated_Counter_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_animated_counter';
	}

	public function get_title() {
		return __( 'Animated Counter', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-counter';
	}

	public function get_keywords() {
		return array( 'counter', 'number', 'count up', 'stats', 'statistics', 'progress', 'ring', 'animated', 'milestone' );
	}

	public function get_script_depends(): array {
		return array( 'animated-counter-script' );
	}

	public function get_style_depends(): array {
		return array( 'animated-counter-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Counter ---------------- */
		$this->start_controls_section(
			'section_counter',
			array(
				'label' => __( 'Counter', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'start_number',
			array(
				'label'   => __( 'Starting Number', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 0,
			)
		);

		$this->add_control(
			'end_number',
			array(
				'label'   => __( 'Ending Number', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 1250,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'decimals',
			array(
				'label'   => __( 'Decimal Places', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 6,
				'default' => 0,
			)
		);

		$this->add_control(
			'separator',
			array(
				'label'   => __( 'Number Separator', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'comma',
				'options' => array(
					'none'       => __( 'None (1234.5)', 'elementor-addon' ),
					'comma'      => __( 'Comma (1,234.5)', 'elementor-addon' ),
					'dot'        => __( 'Dot (1.234,5)', 'elementor-addon' ),
					'space'      => __( 'Space (1 234.5)', 'elementor-addon' ),
					'apostrophe' => __( "Apostrophe (1'234.5)", 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'abbreviate',
			array(
				'label'        => __( 'Abbreviate (K, M, B)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Shows 1,500,000 as 1.5M. Use Decimal Places to control the precision.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'prefix',
			array(
				'label'     => __( 'Prefix', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'placeholder' => '$',
				'separator' => 'before',
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_control(
			'suffix',
			array(
				'label'       => __( 'Suffix', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '+',
				'placeholder' => '%',
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Happy Clients', 'elementor-addon' ),
				'label_block' => true,
				'separator'   => 'before',
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h4',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
				),
			)
		);

		$this->add_control(
			'description',
			array(
				'label'       => __( 'Description', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 3,
				'default'     => '',
				'placeholder' => __( 'Optional short text under the title', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Icon & Layout ---------------- */
		$this->start_controls_section(
			'section_icon_layout',
			array(
				'label' => __( 'Icon & Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'     => __( 'Icon Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'top',
				'options'   => array(
					'top'   => __( 'Top', 'elementor-addon' ),
					'left'  => __( 'Left', 'elementor-addon' ),
					'right' => __( 'Right', 'elementor-addon' ),
				),
				'condition' => array( 'icon[value]!' => '' ),
			)
		);

		$this->add_control(
			'progress_type',
			array(
				'label'     => __( 'Progress Indicator', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'options'   => array(
					'none' => __( 'None', 'elementor-addon' ),
					'ring' => __( 'Circle (number inside)', 'elementor-addon' ),
					'bar'  => __( 'Bar', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'progress_max',
			array(
				'label'       => __( 'Progress Maximum', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 100,
				'min'         => 1,
				'description' => __( 'The indicator fills to Ending Number ÷ this value. Example: 85 with a maximum of 100 fills 85%.', 'elementor-addon' ),
				'condition'   => array( 'progress_type!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Animation ---------------- */
		$this->start_controls_section(
			'section_animation',
			array(
				'label' => __( 'Animation', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'duration',
			array(
				'label'   => __( 'Duration (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 20000,
				'step'    => 100,
				'default' => 2000,
			)
		);

		$this->add_control(
			'delay',
			array(
				'label'   => __( 'Delay (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 10000,
				'step'    => 100,
				'default' => 0,
			)
		);

		$this->add_control(
			'easing',
			array(
				'label'   => __( 'Easing', 'elementor-addon' ),
				'description' => __( 'The speed pattern of the movement. "Ease in out" starts and ends gently and looks the most natural; "Linear" keeps one steady speed.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'easeOutExpo',
				'options' => array(
					'linear'       => __( 'Linear', 'elementor-addon' ),
					'easeOutQuad'  => __( 'Ease Out (soft)', 'elementor-addon' ),
					'easeOutCubic' => __( 'Ease Out (medium)', 'elementor-addon' ),
					'easeOutExpo'  => __( 'Ease Out (strong)', 'elementor-addon' ),
					'easeInOut'    => __( 'Ease In Out', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'trigger_offset',
			array(
				'label'       => __( 'Start When Visible (%)', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'     => array( 'size' => 40, 'unit' => '%' ),
				'description' => __( 'How much of the counter must be on screen before it starts.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'once',
			array(
				'label'        => __( 'Animate Only Once', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Turn off to replay every time it scrolls back into view.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Box ---------------- */
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'center',
				'selectors' => array( '{{WRAPPER}} .ac-wrapper' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'box_background',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .ac-wrapper',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .ac-wrapper',
			)
		);

		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ac-wrapper' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .ac-wrapper',
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ac-wrapper' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Number ---------------- */
		$this->start_controls_section(
			'section_style_number',
			array(
				'label' => __( 'Number', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'number_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ac-number' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'number_typography',
				'selector' => '{{WRAPPER}} .ac-number',
				'fields_options' => array(
					'typography' => array( 'default' => 'yes' ),
					'font_size'  => array( 'default' => array( 'size' => 48, 'unit' => 'px' ) ),
					'font_weight' => array( 'default' => '700' ),
				),
			)
		);

		$this->add_control(
			'affix_heading',
			array(
				'label'     => __( 'Prefix & Suffix', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'affix_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ac-prefix, {{WRAPPER}} .ac-suffix' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'affix_typography',
				'selector' => '{{WRAPPER}} .ac-prefix, {{WRAPPER}} .ac-suffix',
			)
		);

		$this->add_responsive_control(
			'affix_gap',
			array(
				'label'      => __( 'Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'default'    => array( 'size' => 2, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ac-prefix' => 'margin-inline-end: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ac-suffix' => 'margin-inline-start: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Title ---------------- */
		$this->start_controls_section(
			'section_style_title',
			array(
				'label' => __( 'Title', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ac-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .ac-title',
			)
		);

		$this->add_responsive_control(
			'title_spacing',
			array(
				'label'      => __( 'Space Above', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ac-title' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Description ---------------- */
		$this->start_controls_section(
			'section_style_desc',
			array(
				'label'     => __( 'Description', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'description!' => '' ),
			)
		);

		$this->add_control(
			'desc_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ac-desc' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'desc_typography',
				'selector' => '{{WRAPPER}} .ac-desc',
			)
		);

		$this->add_responsive_control(
			'desc_spacing',
			array(
				'label'      => __( 'Space Above', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 6, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ac-desc' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Icon ---------------- */
		$this->start_controls_section(
			'section_style_icon',
			array(
				'label'     => __( 'Icon', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'icon[value]!' => '' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 10, 'max' => 150 ),
					'em' => array( 'min' => 1, 'max' => 10 ),
				),
				'default'    => array( 'size' => 40, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ac-icon-inner' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ac-icon-inner' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ac-icon-inner' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .ac-icon-inner' => 'padding: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 100 ),
					'%'  => array( 'min' => 0, 'max' => 50 ),
				),
				'selectors'  => array( '{{WRAPPER}} .ac-icon-inner' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_spacing',
			array(
				'label'      => __( 'Spacing', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'size' => 14, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ac-wrapper' => '--ac-icon-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Progress ---------------- */
		$this->start_controls_section(
			'section_style_progress',
			array(
				'label'     => __( 'Progress', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'progress_type!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'ring_size',
			array(
				'label'      => __( 'Circle Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 80, 'max' => 400 ) ),
				'default'    => array( 'size' => 180, 'unit' => 'px' ),
				'condition'  => array( 'progress_type' => 'ring' ),
				'selectors'  => array( '{{WRAPPER}} .ac-ring' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ring_thickness',
			array(
				'label'      => __( 'Circle Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 18 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'condition'  => array( 'progress_type' => 'ring' ),
				'selectors'  => array(
					'{{WRAPPER}} .ac-ring-track, {{WRAPPER}} .ac-ring-fill' => 'stroke-width: {{SIZE}};',
				),
			)
		);

		$this->add_control(
			'ring_linecap',
			array(
				'label'     => __( 'Circle Ends', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'round',
				'options'   => array(
					'round' => __( 'Rounded', 'elementor-addon' ),
					'butt'  => __( 'Flat', 'elementor-addon' ),
				),
				'condition' => array( 'progress_type' => 'ring' ),
				'selectors' => array( '{{WRAPPER}} .ac-ring-fill' => 'stroke-linecap: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_height',
			array(
				'label'      => __( 'Bar Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 2, 'max' => 40 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'condition'  => array( 'progress_type' => 'bar' ),
				'selectors'  => array( '{{WRAPPER}} .ac-bar' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_radius',
			array(
				'label'      => __( 'Bar Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 20, 'unit' => 'px' ),
				'condition'  => array( 'progress_type' => 'bar' ),
				'selectors'  => array( '{{WRAPPER}} .ac-bar, {{WRAPPER}} .ac-bar-fill' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_spacing',
			array(
				'label'      => __( 'Bar Spacing', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 14, 'unit' => 'px' ),
				'condition'  => array( 'progress_type' => 'bar' ),
				'selectors'  => array( '{{WRAPPER}} .ac-bar' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'track_color',
			array(
				'label'     => __( 'Track Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => array(
					'{{WRAPPER}} .ac-ring-track' => 'stroke: {{VALUE}};',
					'{{WRAPPER}} .ac-bar'        => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'fill_color',
			array(
				'label'     => __( 'Fill Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6366f1',
				'selectors' => array(
					'{{WRAPPER}} .ac-ring-fill' => 'stroke: {{VALUE}};',
					'{{WRAPPER}} .ac-bar-fill'  => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Icon markup (empty string when no icon is chosen).
	 */
	private function get_icon_markup( $icon ) {
		if ( empty( $icon['value'] ) ) {
			return '';
		}
		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		$html = ob_get_clean();
		return $html ? '<div class="ac-icon"><span class="ac-icon-inner">' . $html . '</span></div>' : '';
	}

	/**
	 * Turn a setting (possibly a dynamic-tag string such as "1,250") into a float.
	 */
	private function to_number( $value ) {
		$clean = preg_replace( '/[^0-9.\-]/', '', (string) $value );
		return is_numeric( $clean ) ? (float) $clean : 0.0;
	}

	/**
	 * Pick the K / M / B divisor for a value range.
	 *
	 * @return array [ divisor, unit letter ]
	 */
	private function get_abbreviation( $start, $end ) {
		$max = max( abs( $start ), abs( $end ) );
		if ( $max >= 1000000000 ) {
			return array( 1000000000, 'B' );
		}
		if ( $max >= 1000000 ) {
			return array( 1000000, 'M' );
		}
		if ( $max >= 1000 ) {
			return array( 1000, 'K' );
		}
		return array( 1, '' );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$start    = $this->to_number( isset( $settings['start_number'] ) ? $settings['start_number'] : 0 );
		$end      = $this->to_number( isset( $settings['end_number'] ) ? $settings['end_number'] : 0 );
		$decimals = isset( $settings['decimals'] ) ? max( 0, min( 6, (int) $settings['decimals'] ) ) : 0;

		$separators = array(
			'none'       => array( '', '.' ),
			'comma'      => array( ',', '.' ),
			'dot'        => array( '.', ',' ),
			'space'      => array( ' ', '.' ),
			'apostrophe' => array( "'", '.' ),
		);
		$sep_key = isset( $settings['separator'] ) && isset( $separators[ $settings['separator'] ] ) ? $settings['separator'] : 'comma';
		list( $thousands, $decimal_point ) = $separators[ $sep_key ];

		$abbr    = 'yes' === ( isset( $settings['abbreviate'] ) ? $settings['abbreviate'] : '' );
		$divisor = 1;
		$unit    = '';
		if ( $abbr ) {
			list( $divisor, $unit ) = $this->get_abbreviation( $start, $end );
		}

		$final_text = number_format( $end / $divisor, $decimals, $decimal_point, $thousands ) . $unit;

		$prefix = isset( $settings['prefix'] ) ? (string) $settings['prefix'] : '';
		$suffix = isset( $settings['suffix'] ) ? (string) $settings['suffix'] : '';
		$title  = isset( $settings['title'] ) ? (string) $settings['title'] : '';
		$desc   = isset( $settings['description'] ) ? (string) $settings['description'] : '';

		$progress_type = isset( $settings['progress_type'] ) ? $settings['progress_type'] : 'none';
		$progress_max  = isset( $settings['progress_max'] ) ? (float) $settings['progress_max'] : 100;
		if ( $progress_max <= 0 ) {
			$progress_max = 100;
		}
		$progress = 'none' === $progress_type ? 0 : max( 0, min( 1, $end / $progress_max ) );

		$icon_html = $this->get_icon_markup( isset( $settings['icon'] ) ? $settings['icon'] : array() );
		$layout    = isset( $settings['layout'] ) && in_array( $settings['layout'], array( 'top', 'left', 'right' ), true ) ? $settings['layout'] : 'top';
		if ( ! $icon_html ) {
			$layout = 'top';
		}

		$allowed_tags = array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' );
		$title_tag    = isset( $settings['title_tag'] ) && in_array( $settings['title_tag'], $allowed_tags, true ) ? $settings['title_tag'] : 'h4';

		$easings = array( 'linear', 'easeOutQuad', 'easeOutCubic', 'easeOutExpo', 'easeInOut' );
		$easing  = isset( $settings['easing'] ) && in_array( $settings['easing'], $easings, true ) ? $settings['easing'] : 'easeOutExpo';

		$threshold = isset( $settings['trigger_offset']['size'] ) ? max( 0, min( 100, (float) $settings['trigger_offset']['size'] ) ) : 40;

		$classes = 'ac-wrapper ac-layout-' . $layout . ' ac-progress-' . $progress_type;

		$data = array(
			'start'     => $start,
			'end'       => $end,
			'decimals'  => $decimals,
			'sep'       => $thousands,
			'dec'       => $decimal_point,
			'divisor'   => $divisor,
			'unit'      => $unit,
			'duration'  => isset( $settings['duration'] ) ? max( 0, (int) $settings['duration'] ) : 2000,
			'delay'     => isset( $settings['delay'] ) ? max( 0, (int) $settings['delay'] ) : 0,
			'easing'    => $easing,
			'threshold' => $threshold / 100,
			'once'      => 'yes' === ( isset( $settings['once'] ) ? $settings['once'] : 'yes' ) ? 'true' : 'false',
			'progress'  => $progress,
		);

		$attrs = '';
		foreach ( $data as $key => $value ) {
			$attrs .= ' data-' . $key . '="' . esc_attr( $value ) . '"';
		}

		// Screen readers get the final value in one piece, not the running count.
		$sr_text = trim( $prefix . $final_text . $suffix );

		echo '<div class="' . esc_attr( $classes ) . '" style="--ac-p:' . esc_attr( $progress ) . ';"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

		if ( $icon_html && 'right' !== $layout ) {
			echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput
		}

		echo '<div class="ac-body">';

		$number_html  = '<div class="ac-number" aria-hidden="true">';
		$number_html .= '' !== $prefix ? '<span class="ac-prefix">' . esc_html( $prefix ) . '</span>' : '';
		$number_html .= '<span class="ac-value">' . esc_html( $final_text ) . '</span>';
		$number_html .= '' !== $suffix ? '<span class="ac-suffix">' . esc_html( $suffix ) . '</span>' : '';
		$number_html .= '</div>';

		if ( 'ring' === $progress_type ) {
			echo '<div class="ac-ring">';
			echo '<svg class="ac-ring-svg" viewBox="0 0 100 100" aria-hidden="true" focusable="false">';
			echo '<circle class="ac-ring-track" cx="50" cy="50" r="40" fill="none" />';
			echo '<circle class="ac-ring-fill" cx="50" cy="50" r="40" fill="none" pathLength="1" />';
			echo '</svg>';
			echo '<div class="ac-ring-center">' . $number_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</div>';
		} else {
			echo $number_html; // phpcs:ignore WordPress.Security.EscapeOutput
		}

		echo '<span class="ac-sr">' . esc_html( $sr_text ) . '</span>';

		if ( 'bar' === $progress_type ) {
			echo '<div class="ac-bar" aria-hidden="true"><div class="ac-bar-fill"></div></div>';
		}

		if ( '' !== $title ) {
			echo '<' . tag_escape( $title_tag ) . ' class="ac-title">' . esc_html( $title ) . '</' . tag_escape( $title_tag ) . '>';
		}

		if ( '' !== $desc ) {
			echo '<p class="ac-desc">' . esc_html( $desc ) . '</p>';
		}

		echo '</div>'; // .ac-body

		if ( $icon_html && 'right' === $layout ) {
			echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput
		}

		echo '</div>';
	}
}
