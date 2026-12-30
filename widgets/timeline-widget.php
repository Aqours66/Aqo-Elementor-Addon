<?php
/**
 * Timeline Widget
 *
 * Vertical timeline with a progress line that fills as the visitor scrolls.
 * Layouts: alternating sides, or all content on the right / left of the line.
 * Dates can sit opposite the content or above the title. Without JavaScript
 * the timeline renders fully "reached"; on small screens it collapses to a
 * single column with the line on the left.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Timeline_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'items',
			'fields'     => array(
				'date'        => array( 'label' => __( 'Date / Label', 'elementor-addon' ), 'type' => 'text', 'post' => 'date' ),
				'title'       => array( 'label' => __( 'Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'description' => array( 'label' => __( 'Description', 'elementor-addon' ), 'type' => 'html', 'post' => 'excerpt' ),
				'image'       => array( 'label' => __( 'Image', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'link'        => array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
				'link_text'   => array( 'label' => __( 'Link Text', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
			),
			'defaults'   => array(
				'link_text'   => __( 'Read more', 'elementor-addon' ),
				'marker_icon' => array( 'value' => '', 'library' => '' ),
			),
		);
	}



	public function get_name() {
		return 'imagint_timeline';
	}

	public function get_title() {
		return __( 'Timeline', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-time-line';
	}

	public function get_keywords() {
		return array( 'timeline', 'history', 'milestones', 'steps', 'process', 'roadmap', 'progress' );
	}

	public function get_script_depends(): array {
		return array( 'timeline-script' );
	}

	public function get_style_depends(): array {
		return array( 'timeline-style' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Content: Items ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'date',
			array(
				'label'       => __( 'Date / Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => '2024',
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'Milestone title', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'description',
			array(
				'label'   => __( 'Description', 'elementor-addon' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => __( 'Describe what happened at this point in the timeline.', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'marker_icon',
			array(
				'label'       => __( 'Marker Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty to show a dot.', 'elementor-addon' ),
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

		$repeater->add_control(
			'link_text',
			array(
				'label'     => __( 'Link Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default'   => __( 'Read more', 'elementor-addon' ),
				'condition' => array( 'link[url]!' => '' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Timeline Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'default'     => array(
					array(
						'date'        => '2021',
						'title'       => __( 'Company founded', 'elementor-addon' ),
						'description' => __( 'We opened our first studio with a team of three.', 'elementor-addon' ),
					),
					array(
						'date'        => '2022',
						'title'       => __( 'First major project', 'elementor-addon' ),
						'description' => __( 'Delivered our first large client website, start to finish.', 'elementor-addon' ),
					),
					array(
						'date'        => '2023',
						'title'       => __( 'Team expansion', 'elementor-addon' ),
						'description' => __( 'Grew to a full design and development team.', 'elementor-addon' ),
					),
					array(
						'date'        => '2024',
						'title'       => __( 'Launched our own product', 'elementor-addon' ),
						'description' => __( 'Released our first product built in-house.', 'elementor-addon' ),
					),
				),
				'title_field' => '{{{ date }}} — {{{ title }}}',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'image',
				'default'   => 'medium_large',
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'alternate',
				'options' => array(
					'alternate' => __( 'Alternating', 'elementor-addon' ),
					'left'      => __( 'Line on left', 'elementor-addon' ),
					'right'     => __( 'Line on right', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'date_position',
			array(
				'label'       => __( 'Date Position', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'opposite',
				'options'     => array(
					'opposite' => __( 'Opposite the content', 'elementor-addon' ),
					'above'    => __( 'Above the title', 'elementor-addon' ),
				),
				'description' => __( 'On screens 767px and narrower the date always sits above the title.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
			)
		);

		$this->add_control(
			'progress_enabled',
			array(
				'label'        => __( 'Scroll Progress', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'On', 'elementor-addon' ),
				'label_off'    => __( 'Off', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Fill the line and highlight markers as the visitor scrolls. Turn off for a static timeline.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'progress_offset',
			array(
				'label'      => __( 'Progress Trigger Point', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 10, 'max' => 90 ) ),
				'default'    => array( 'unit' => '%', 'size' => 50 ),
				'description' => __( 'Height in the viewport that the line fills up to. 50% is the middle of the screen.', 'elementor-addon' ),
				'condition'  => array( 'progress_enabled' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Line & Markers ---------------- */
		$this->start_controls_section(
			'section_style_line',
			array(
				'label' => __( 'Line & Markers', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'line_width',
			array(
				'label'      => __( 'Line Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 12 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 2 ),
				'selectors'  => array( '{{WRAPPER}} .imt' => '--imt-line-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#d9d9d9',
				'selectors' => array( '{{WRAPPER}} .imt' => '--imt-line: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'progress_color',
			array(
				'label'     => __( 'Progress Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1a1a1a',
				'selectors' => array( '{{WRAPPER}} .imt' => '--imt-fill: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'marker_size',
			array(
				'label'      => __( 'Marker Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 80 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 28 ),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .imt' => '--imt-marker: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'marker_border_width',
			array(
				'label'      => __( 'Marker Border Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 2 ),
				'selectors'  => array( '{{WRAPPER}} .imt' => '--imt-marker-bw: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'marker_icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 48 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 14 ),
				'selectors'  => array( '{{WRAPPER}} .imt' => '--imt-icon: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'marker_offset',
			array(
				'label'       => __( 'Marker Vertical Offset', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => -20, 'max' => 40 ) ),
				'default'     => array( 'unit' => 'px', 'size' => 0 ),
				'description' => __( 'Nudge the markers down to line up with the first line of text.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .imt' => '--imt-marker-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'marker_gap',
			array(
				'label'      => __( 'Space Between Line and Content', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 28 ),
				'selectors'  => array( '{{WRAPPER}} .imt' => '--imt-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'heading_marker_colors',
			array(
				'label'     => __( 'Marker Colors', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->start_controls_tabs( 'tabs_marker_colors' );

		$this->start_controls_tab( 'tab_marker_default', array( 'label' => __( 'Not reached', 'elementor-addon' ) ) );

		$this->add_control(
			'marker_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .imt' => '--imt-marker-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_border',
			array(
				'label'     => __( 'Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#d9d9d9',
				'selectors' => array( '{{WRAPPER}} .imt' => '--imt-marker-bc: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_fg',
			array(
				'label'     => __( 'Icon / Dot', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#9a9a9a',
				'selectors' => array( '{{WRAPPER}} .imt' => '--imt-marker-fg: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_marker_active', array( 'label' => __( 'Reached', 'elementor-addon' ) ) );

		$this->add_control(
			'marker_bg_active',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1a1a1a',
				'selectors' => array( '{{WRAPPER}} .imt' => '--imt-marker-bg-on: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_border_active',
			array(
				'label'     => __( 'Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1a1a1a',
				'selectors' => array( '{{WRAPPER}} .imt' => '--imt-marker-bc-on: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_fg_active',
			array(
				'label'     => __( 'Icon / Dot', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .imt' => '--imt-marker-fg-on: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---------------- Style: Items & Card ---------------- */
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => __( 'Items & Card', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'item_spacing',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 160 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 48 ),
				'selectors'  => array( '{{WRAPPER}} .imt-items' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'date_width',
			array(
				'label'       => __( 'Date Column Width', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 60, 'max' => 320 ) ),
				'default'     => array( 'unit' => 'px', 'size' => 140 ),
				'description' => __( 'Used when the line is on one side and dates sit opposite the content.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .imt' => '--imt-date-w: {{SIZE}}{{UNIT}};' ),
				'condition'   => array(
					'layout'        => array( 'left', 'right' ),
					'date_position' => 'opposite',
				),
			)
		);

		$this->add_responsive_control(
			'content_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .imt-content' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Card Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .imt-content' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .imt-content',
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imt-content' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imt-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .imt-content',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Text ---------------- */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'heading_date',
			array(
				'label' => __( 'Date', 'elementor-addon' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'date_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imt-date' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'date_typography',
				'selector' => '{{WRAPPER}} .imt-date',
			)
		);

		$this->add_control(
			'heading_title',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imt-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .imt-title',
			)
		);

		$this->add_control(
			'heading_desc',
			array(
				'label'     => __( 'Description', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'desc_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imt-desc' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'desc_typography',
				'selector' => '{{WRAPPER}} .imt-desc',
			)
		);

		$this->add_control(
			'heading_link',
			array(
				'label'     => __( 'Link', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imt-link' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'link_typography',
				'selector' => '{{WRAPPER}} .imt-link',
			)
		);

		$this->add_responsive_control(
			'text_gap',
			array(
				'label'      => __( 'Space Between Text Elements', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .imt-content' => '--imt-text-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Image ---------------- */
		$this->start_controls_section(
			'section_style_image',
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
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imt-image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic  = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings[ 'items' ] = $dynamic;
		}
		$items    = ! empty( $settings['items'] ) ? $settings['items'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$layout   = in_array( $settings['layout'], array( 'alternate', 'left', 'right' ), true ) ? $settings['layout'] : 'alternate';
		$date_pos = 'above' === $settings['date_position'] ? 'above' : 'opposite';
		$progress = 'yes' === $settings['progress_enabled'];
		$offset   = ! empty( $settings['progress_offset']['size'] ) ? (float) $settings['progress_offset']['size'] : 50;
		$tag      = in_array( $settings['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $settings['title_tag'] : 'h3';

		$classes = array(
			'imt',
			'imt--layout-' . $layout,
			'imt--date-' . $date_pos,
		);
		if ( ! $progress ) {
			$classes[] = 'imt--static';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			data-progress="<?php echo $progress ? 'true' : 'false'; ?>"
			data-offset="<?php echo esc_attr( $offset ); ?>">

			<div class="imt-line" aria-hidden="true"><span class="imt-line-fill"></span></div>

			<ol class="imt-items">
				<?php
				foreach ( $items as $index => $item ) :
					// Alternating: first item's content on the left, then right, and so on.
					if ( 'alternate' === $layout ) {
						$side = ( 0 === $index % 2 ) ? 'left' : 'right';
					} else {
						// "Line on left" puts content to the right of the line and vice versa.
						$side = ( 'left' === $layout ) ? 'right' : 'left';
					}

					$has_date  = '' !== trim( (string) $item['date'] );
					$has_icon  = ! empty( $item['marker_icon']['value'] );
					$has_link  = ! empty( $item['link']['url'] );
					$has_image = ! empty( $item['image']['url'] );

					$link_key = 'link_' . $index;
					if ( $has_link ) {
						$this->add_link_attributes( $link_key, $item['link'] );
						$this->add_render_attribute( $link_key, 'class', 'imt-link' );
					}
					?>
					<li class="imt-item imt-item--<?php echo esc_attr( $side ); ?>">

						<?php if ( $has_date && 'opposite' === $date_pos ) : ?>
							<div class="imt-date imt-date--opposite"><?php echo esc_html( $item['date'] ); ?></div>
						<?php endif; ?>

						<span class="imt-marker<?php echo $has_icon ? '' : ' imt-marker--dot'; ?>" aria-hidden="true"><?php
							if ( $has_icon ) {
								Icons_Manager::render_icon( $item['marker_icon'], array( 'aria-hidden' => 'true' ) );
							}
						?></span>

						<div class="imt-content">
							<?php if ( $has_date && 'above' === $date_pos ) : ?>
								<div class="imt-date imt-date--inline"><?php echo esc_html( $item['date'] ); ?></div>
							<?php endif; ?>

							<?php if ( '' !== trim( (string) $item['title'] ) ) : ?>
								<<?php echo esc_html( $tag ); ?> class="imt-title"><?php echo esc_html( $item['title'] ); ?></<?php echo esc_html( $tag ); ?>>
							<?php endif; ?>

							<?php if ( $has_image ) : ?>
								<div class="imt-image">
									<?php
									$image_settings = array(
										'image'      => $item['image'],
										'image_size' => $settings['image_size'],
									);
									if ( 'custom' === $settings['image_size'] && isset( $settings['image_custom_dimension'] ) ) {
										$image_settings['image_custom_dimension'] = $settings['image_custom_dimension'];
									}
									echo Group_Control_Image_Size::get_attachment_image_html( $image_settings, 'image', 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									?>
								</div>
							<?php endif; ?>

							<?php if ( '' !== trim( wp_strip_all_tags( (string) $item['description'] ) ) ) : ?>
								<div class="imt-desc"><?php echo wp_kses_post( $item['description'] ); ?></div>
							<?php endif; ?>

							<?php if ( $has_link ) : ?>
								<a <?php $this->print_render_attribute_string( $link_key ); ?>><?php echo esc_html( '' !== $item['link_text'] ? $item['link_text'] : __( 'Read more', 'elementor-addon' ) ); ?></a>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<?php
	}
}
