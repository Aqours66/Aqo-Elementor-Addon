<?php
/**
 * Horizontal Timeline Widget
 *
 * A timeline that runs sideways (scrollable track with prev/next arrows) and
 * can switch to a vertical timeline. Orientation is a responsive control, so
 * e.g. "Horizontal on desktop, Vertical on mobile" is a single setting.
 *
 * Horizontal: content below / above / alternating around the line.
 * Vertical:   line on the left, or alternating sides.
 * The line fills as the visitor scrolls (the page when vertical, the track
 * when horizontal). Without JavaScript everything renders as "reached".
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Horizontal_Timeline_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'items',
			'fields'     => array(
				'date' => array( 'label' => __( 'Date / Label', 'elementor-addon' ), 'type' => 'text', 'post' => 'date' ),
				'title' => array( 'label' => __( 'Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'description' => array( 'label' => __( 'Description', 'elementor-addon' ), 'type' => 'html', 'post' => 'excerpt' ),
				'image' => array( 'label' => __( 'Image', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'link' => array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
				'link_text' => array( 'label' => __( 'Link Text', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
			),
			'defaults'   => array(
				'link_text'   => __( 'Read more', 'elementor-addon' ),
				'marker_icon' => array( 'value' => '', 'library' => '' ),
			),
		);
	}


	public function get_name() {
		return 'imagint_horizontal_timeline';
	}

	public function get_title() {
		return __( 'Horizontal Timeline', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-navigation-horizontal';
	}

	public function get_keywords() {
		return array( 'timeline', 'horizontal', 'vertical', 'history', 'milestones', 'steps', 'process', 'roadmap', 'progress' );
	}

	public function get_script_depends(): array {
		return array( 'horizontal-timeline-script' );
	}

	public function get_style_depends(): array {
		return array( 'horizontal-timeline-style' );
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
					array(
						'date'        => '2025',
						'title'       => __( 'Going global', 'elementor-addon' ),
						'description' => __( 'Opened a second office and started serving clients abroad.', 'elementor-addon' ),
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

		$this->add_responsive_control(
			'orientation',
			array(
				'label'        => __( 'Orientation', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'horizontal',
				'tablet_default' => '',
				'mobile_default' => 'vertical',
				'options'      => array(
					''           => __( 'Inherit', 'elementor-addon' ),
					'horizontal' => __( 'Horizontal', 'elementor-addon' ),
					'vertical'   => __( 'Vertical', 'elementor-addon' ),
				),
				'description'  => __( 'Set a different orientation per device with the responsive icon. By default the timeline turns vertical on mobile.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'horizontal_content',
			array(
				'label'     => __( 'Horizontal: Content Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'below',
				'options'   => array(
					'below'     => __( 'Below the line', 'elementor-addon' ),
					'above'     => __( 'Above the line', 'elementor-addon' ),
					'alternate' => __( 'Alternating', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'marker_align',
			array(
				'label'        => __( 'Horizontal: Marker Alignment', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'start',
				'options'      => array(
					'start'  => __( 'Left, in line with the text', 'elementor-addon' ),
					'center' => __( 'Centered over each item', 'elementor-addon' ),
				),
				'prefix_class' => 'imht-mpos-',
			)
		);

		$this->add_control(
			'vertical_layout',
			array(
				'label'   => __( 'Vertical: Layout', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'left',
				'options' => array(
					'left'      => __( 'Line on left', 'elementor-addon' ),
					'alternate' => __( 'Alternating', 'elementor-addon' ),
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
				'description' => __( 'When vertical on screens 767px and narrower the date always sits above the title.', 'elementor-addon' ),
				'separator'   => 'before',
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
			'show_arrows',
			array(
				'label'        => __( 'Arrows (horizontal)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'elementor-addon' ),
				'label_off'    => __( 'Hide', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Previous / next buttons. They only appear when the items do not all fit.', 'elementor-addon' ),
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
				'label'       => __( 'Progress Trigger Point', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array( '%' => array( 'min' => 10, 'max' => 90 ) ),
				'default'     => array( 'unit' => '%', 'size' => 50 ),
				'description' => __( 'How far across the track (horizontal) or down the screen (vertical) the line fills to. 50% is the middle.', 'elementor-addon' ),
				'condition'   => array( 'progress_enabled' => 'yes' ),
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
				'selectors'  => array( '{{WRAPPER}} .imht' => '--imht-line-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#d9d9d9',
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-line: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'progress_color',
			array(
				'label'     => __( 'Progress Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1a1a1a',
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-fill: {{VALUE}};' ),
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
				'selectors'  => array( '{{WRAPPER}} .imht' => '--imht-marker: {{SIZE}}{{UNIT}};' ),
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
				'selectors'  => array( '{{WRAPPER}} .imht' => '--imht-marker-bw: {{SIZE}}{{UNIT}};' ),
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
				'selectors'  => array( '{{WRAPPER}} .imht' => '--imht-icon: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'marker_offset',
			array(
				'label'       => __( 'Marker Offset (vertical only)', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => -20, 'max' => 40 ) ),
				'default'     => array( 'unit' => 'px', 'size' => 0 ),
				'description' => __( 'Nudge the markers down to line up with the first line of text.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .imht' => '--imht-marker-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'marker_gap',
			array(
				'label'      => __( 'Space Between Marker and Content', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 100 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 24 ),
				'selectors'  => array( '{{WRAPPER}} .imht' => '--imht-gap: {{SIZE}}{{UNIT}};' ),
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
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-marker-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_border',
			array(
				'label'     => __( 'Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#d9d9d9',
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-marker-bc: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_fg',
			array(
				'label'     => __( 'Icon / Dot', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#9a9a9a',
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-marker-fg: {{VALUE}};' ),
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
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-marker-bg-on: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_border_active',
			array(
				'label'     => __( 'Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1a1a1a',
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-marker-bc-on: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'marker_fg_active',
			array(
				'label'     => __( 'Icon / Dot', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-marker-fg-on: {{VALUE}};' ),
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
			'item_width',
			array(
				'label'          => __( 'Item Width (horizontal)', 'elementor-addon' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px' ),
				'range'          => array( 'px' => array( 'min' => 160, 'max' => 600 ) ),
				'default'        => array( 'unit' => 'px', 'size' => 300 ),
				'tablet_default' => array( 'unit' => 'px', 'size' => 260 ),
				'mobile_default' => array( 'unit' => 'px', 'size' => 240 ),
				'selectors'      => array( '{{WRAPPER}} .imht' => '--imht-item-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'item_spacing',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 160 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 32 ),
				'selectors'  => array( '{{WRAPPER}} .imht' => '--imht-space: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'track_padding',
			array(
				'label'       => __( 'Track Padding (horizontal)', 'elementor-addon' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'size_units'  => array( 'px' ),
				'description' => __( 'Room around the scrolling track so shadows are not clipped.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .imht--horizontal .imht-items' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'date_width',
			array(
				'label'       => __( 'Date Column Width (vertical)', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 60, 'max' => 320 ) ),
				'default'     => array( 'unit' => 'px', 'size' => 140 ),
				'description' => __( 'Used by the vertical "Line on left" layout when dates sit opposite the content.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .imht' => '--imht-date-w: {{SIZE}}{{UNIT}};' ),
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
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-talign: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Card Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .imht-content' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .imht-content',
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imht-content' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imht-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .imht-content',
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
				'selectors' => array( '{{WRAPPER}} .imht-date' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'date_typography',
				'selector' => '{{WRAPPER}} .imht-date',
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
				'selectors' => array( '{{WRAPPER}} .imht-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .imht-title',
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
				'selectors' => array( '{{WRAPPER}} .imht-desc' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'desc_typography',
				'selector' => '{{WRAPPER}} .imht-desc',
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
				'selectors' => array( '{{WRAPPER}} .imht-link' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'link_typography',
				'selector' => '{{WRAPPER}} .imht-link',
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
				'selectors'  => array( '{{WRAPPER}} .imht-content' => '--imht-text-gap: {{SIZE}}{{UNIT}};' ),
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
				'selectors'  => array( '{{WRAPPER}} .imht-image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Arrows ---------------- */
		$this->start_controls_section(
			'section_style_arrows',
			array(
				'label'     => __( 'Arrows', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'arrow_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'flex-end',
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .imht' => '--imht-nav-justify: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 28, 'max' => 72 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 40 ),
				'selectors'  => array( '{{WRAPPER}} .imht' => '--imht-arrow: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'tabs_arrow_colors' );

		$this->start_controls_tab( 'tab_arrow_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Icon / Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imht-arrow' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'arrow_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imht-arrow' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_arrow_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'arrow_color_hover',
			array(
				'label'     => __( 'Icon / Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imht-arrow:hover:not(:disabled), {{WRAPPER}} .imht-arrow:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'arrow_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imht-arrow:hover:not(:disabled), {{WRAPPER}} .imht-arrow:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic  = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['items'] = $dynamic;
		}
		$items    = ! empty( $settings['items'] ) ? $settings['items'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$valid_orient = array( 'horizontal', 'vertical' );

		$orient_desktop = ( isset( $settings['orientation'] ) && in_array( $settings['orientation'], $valid_orient, true ) ) ? $settings['orientation'] : 'horizontal';
		$orient_tablet  = ( isset( $settings['orientation_tablet'] ) && in_array( $settings['orientation_tablet'], $valid_orient, true ) ) ? $settings['orientation_tablet'] : '';
		$orient_mobile  = ( isset( $settings['orientation_mobile'] ) && in_array( $settings['orientation_mobile'], $valid_orient, true ) ) ? $settings['orientation_mobile'] : '';

		$h_content = in_array( $settings['horizontal_content'], array( 'below', 'above', 'alternate' ), true ) ? $settings['horizontal_content'] : 'below';
		$v_layout  = in_array( $settings['vertical_layout'], array( 'left', 'alternate' ), true ) ? $settings['vertical_layout'] : 'left';
		$date_pos  = 'above' === $settings['date_position'] ? 'above' : 'opposite';
		$arrows    = 'yes' === $settings['show_arrows'];
		$progress  = 'yes' === $settings['progress_enabled'];
		$offset    = ! empty( $settings['progress_offset']['size'] ) ? (float) $settings['progress_offset']['size'] : 50;
		$tag       = in_array( $settings['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $settings['title_tag'] : 'h3';
		$count     = count( $items );

		$classes = array(
			'imht',
			'imht--' . $orient_desktop,
			'imht--hc-' . $h_content,
			'imht--vl-' . $v_layout,
			'imht--date-' . $date_pos,
		);
		if ( ! $progress ) {
			$classes[] = 'imht--static';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			style="--imht-count:<?php echo (int) $count; ?>;"
			data-orient-desktop="<?php echo esc_attr( $orient_desktop ); ?>"
			data-orient-tablet="<?php echo esc_attr( $orient_tablet ); ?>"
			data-orient-mobile="<?php echo esc_attr( $orient_mobile ); ?>"
			data-progress="<?php echo $progress ? 'true' : 'false'; ?>"
			data-offset="<?php echo esc_attr( $offset ); ?>">

			<div class="imht-track">
				<ol class="imht-items">
					<?php
					foreach ( $items as $index => $item ) :
						// Horizontal: content above or below the line.
						if ( 'alternate' === $h_content ) {
							$h_side = ( 0 === $index % 2 ) ? 'bottom' : 'top';
						} else {
							$h_side = ( 'above' === $h_content ) ? 'top' : 'bottom';
						}

						// Vertical: which side of the line the content sits on.
						if ( 'alternate' === $v_layout ) {
							$v_side = ( 0 === $index % 2 ) ? 'left' : 'right';
						} else {
							$v_side = 'right';
						}

						$has_date  = '' !== trim( (string) $item['date'] );
						$has_icon  = ! empty( $item['marker_icon']['value'] );
						$has_link  = ! empty( $item['link']['url'] );
						$has_image = ! empty( $item['image']['url'] );

						$link_key = 'link_' . $index;
						if ( $has_link ) {
							$this->add_link_attributes( $link_key, $item['link'] );
							$this->add_render_attribute( $link_key, 'class', 'imht-link' );
						}
						?>
						<li class="imht-item imht-item--h-<?php echo esc_attr( $h_side ); ?> imht-item--v-<?php echo esc_attr( $v_side ); ?>"
							role="listitem"
							style="--imht-col:<?php echo (int) ( $index + 1 ); ?>;">

							<?php if ( $has_date && 'opposite' === $date_pos ) : ?>
								<div class="imht-date imht-date--opposite"><?php echo esc_html( $item['date'] ); ?></div>
							<?php endif; ?>

							<span class="imht-marker<?php echo $has_icon ? '' : ' imht-marker--dot'; ?>" aria-hidden="true"><?php
								if ( $has_icon ) {
									Icons_Manager::render_icon( $item['marker_icon'], array( 'aria-hidden' => 'true' ) );
								}
							?></span>

							<div class="imht-content">
								<?php if ( $has_date && 'above' === $date_pos ) : ?>
									<div class="imht-date imht-date--inline"><?php echo esc_html( $item['date'] ); ?></div>
								<?php endif; ?>

								<?php if ( '' !== trim( (string) $item['title'] ) ) : ?>
									<<?php echo esc_html( $tag ); ?> class="imht-title"><?php echo esc_html( $item['title'] ); ?></<?php echo esc_html( $tag ); ?>>
								<?php endif; ?>

								<?php if ( $has_image ) : ?>
									<div class="imht-image">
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
									<div class="imht-desc"><?php echo wp_kses_post( $item['description'] ); ?></div>
								<?php endif; ?>

								<?php if ( $has_link ) : ?>
									<a <?php $this->print_render_attribute_string( $link_key ); ?>><?php echo esc_html( '' !== $item['link_text'] ? $item['link_text'] : __( 'Read more', 'elementor-addon' ) ); ?></a>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>

			<?php if ( $arrows ) : ?>
				<div class="imht-nav" hidden>
					<button type="button" class="imht-arrow imht-arrow--prev" aria-label="<?php echo esc_attr__( 'Previous', 'elementor-addon' ); ?>">
						<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="15 18 9 12 15 6"></polyline></svg>
					</button>
					<button type="button" class="imht-arrow imht-arrow--next" aria-label="<?php echo esc_attr__( 'Next', 'elementor-addon' ); ?>">
						<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="9 18 15 12 9 6"></polyline></svg>
					</button>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
