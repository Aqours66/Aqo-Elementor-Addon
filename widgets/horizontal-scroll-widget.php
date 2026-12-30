<?php
/**
 * Horizontal Scroll Widget
 *
 * Pins the section while the visitor scrolls vertically and moves a row of
 * slides sideways. Slides can be simple image/text cards or any saved
 * Elementor template. On small screens (or with reduced motion) the row
 * falls back to a native swipe/scroll-snap row.
 *
 * @package Elementor_Addon
 */

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Horizontal_Scroll_Widget extends \Imagint_Base_Widget {

	public function get_name() {
		return 'horizontal_scroll_widget';
	}

	public function get_title() {
		return __( 'Horizontal Scroll', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-slider-push';
	}

	public function get_keywords() {
		return array( 'horizontal', 'scroll', 'pin', 'sticky', 'slider', 'sections', 'gsap' );
	}

	public function get_script_depends() {
		return array( 'gsap', 'scrolltrigger', 'horizontal-scroll-js' );
	}

	public function get_style_depends() {
		return array( 'horizontal-scroll-css' );
	}

	/**
	 * Saved Elementor templates for the "Template" slide type.
	 */
	private function get_template_options() {
		$options = array( '' => __( '— Select a template —', 'elementor-addon' ) );

		$templates = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		foreach ( $templates as $template ) {
			$options[ $template->ID ] = $template->post_title;
		}

		return $options;
	}

	protected function register_controls() {

		/* ------------------------------------------------------------
		 * CONTENT: Slides
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'slides_section',
			array(
				'label' => __( 'Slides', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'content_type',
			array(
				'label'   => __( 'Content Type', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'custom',
				'options' => array(
					'custom'   => __( 'Image & Text', 'elementor-addon' ),
					'template' => __( 'Elementor Template', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'template_id',
			array(
				'label'       => __( 'Template', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'options'     => $this->get_template_options(),
				'default'     => '',
				'condition'   => array( 'content_type' => 'template' ),
			)
		);

		$repeater->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'condition' => array( 'content_type' => 'custom' ),
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default'     => __( 'Slide Title', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'content_type' => 'custom' ),
			)
		);

		$repeater->add_control(
			'description',
			array(
				'label'     => __( 'Description', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXTAREA,
				'dynamic' => array( 'active' => true ),
				'default'   => __( 'Short description for this slide.', 'elementor-addon' ),
				'condition' => array( 'content_type' => 'custom' ),
			)
		);

		$repeater->add_control(
			'button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default'   => '',
				'condition' => array( 'content_type' => 'custom' ),
			)
		);

		$repeater->add_control(
			'button_link',
			array(
				'label'     => __( 'Button Link', 'elementor-addon' ),
				'type'      => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
				'default'   => array( 'url' => '' ),
				'condition' => array(
					'content_type' => 'custom',
					'button_text!' => '',
				),
			)
		);

		$repeater->add_control(
			'slide_bg_color',
			array(
				'label'     => __( 'Slide Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .hsw-slide{{CURRENT_ITEM}}' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'slides',
			array(
				'label'       => __( 'Slides', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array( 'title' => __( 'Slide One', 'elementor-addon' ) ),
					array( 'title' => __( 'Slide Two', 'elementor-addon' ) ),
					array( 'title' => __( 'Slide Three', 'elementor-addon' ) ),
					array( 'title' => __( 'Slide Four', 'elementor-addon' ) ),
				),
				'title_field' => '{{{ content_type === "template" ? "' . esc_js( __( 'Template', 'elementor-addon' ) ) . '" : title }}}',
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
				'default' => 'h3',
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
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * CONTENT: Scroll Behavior
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'behavior_section',
			array(
				'label' => __( 'Scroll Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'enable_on',
			array(
				'label'       => __( 'Pinned Scroll On', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'tablet',
				'options'     => array(
					'all'     => __( 'All devices', 'elementor-addon' ),
					'tablet'  => __( 'Desktop & Tablet', 'elementor-addon' ),
					'desktop' => __( 'Desktop only', 'elementor-addon' ),
				),
				'description' => __( 'On other devices the slides become a native swipe row. Also used when the visitor prefers reduced motion.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'scroll_length',
			array(
				'label'       => __( 'Scroll Length', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min'  => 0.5,
						'max'  => 5,
						'step' => 0.1,
					),
				),
				'default'     => array( 'size' => 1 ),
				'description' => __( '1 = vertical scroll distance equals the sideways distance. Higher values scroll slower.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'scrub',
			array(
				'label'       => __( 'Smoothness (seconds)', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min'  => 0,
						'max'  => 3,
						'step' => 0.1,
					),
				),
				'default'     => array( 'size' => 0.6 ),
				'description' => __( '0 = the row follows the scrollbar exactly.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'snap',
			array(
				'label'        => __( 'Snap to Slides', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'top_offset',
			array(
				'label'       => __( 'Top Offset (px)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 500,
				'default'     => 0,
				'description' => __( 'Leave room for a sticky header.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_progress',
			array(
				'label'        => __( 'Progress Bar', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'show_dots',
			array(
				'label'        => __( 'Dots Navigation', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * STYLE: Layout & Slides
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'slide_style_section',
			array(
				'label' => __( 'Slides', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'section_height',
			array(
				'label'           => __( 'Section Height', 'elementor-addon' ),
				'type'            => Controls_Manager::SLIDER,
				'size_units'      => array( 'vh', 'px' ),
				'range'           => array(
					'vh' => array( 'min' => 30, 'max' => 100 ),
					'px' => array( 'min' => 200, 'max' => 1400 ),
				),
				'devices'         => array( 'desktop', 'tablet', 'mobile' ),
				'desktop_default' => array( 'unit' => 'vh', 'size' => 100 ),
				'tablet_default'  => array( 'unit' => 'vh', 'size' => 80 ),
				'mobile_default'  => array( 'unit' => 'vh', 'size' => 70 ),
				'selectors'       => array(
					'{{WRAPPER}} .hsw-wrapper' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'slides_per_view',
			array(
				'label'          => __( 'Slides Per View', 'elementor-addon' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'step'           => 0.1,
				'default'        => 1.5,
				'tablet_default' => 1.3,
				'mobile_default' => 1.1,
				'description'    => __( '1 = one full slide. 1.5 = one slide and half of the next. 2.5 = two slides and half of the third.', 'elementor-addon' ),
				'selectors'      => array(
					'{{WRAPPER}} .hsw-track' => '--hsw-n: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'slide_gap',
			array(
				'label'           => __( 'Gap', 'elementor-addon' ),
				'type'            => Controls_Manager::SLIDER,
				'size_units'      => array( 'px', 'vw' ),
				'range'           => array(
					'px' => array( 'min' => 0, 'max' => 200 ),
					'vw' => array( 'min' => 0, 'max' => 20 ),
				),
				'devices'         => array( 'desktop', 'tablet', 'mobile' ),
				'desktop_default' => array( 'unit' => 'px', 'size' => 30 ),
				'selectors'       => array(
					'{{WRAPPER}} .hsw-track' => 'gap: {{SIZE}}{{UNIT}}; --hsw-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'side_spacing',
			array(
				'label'           => __( 'Side Spacing', 'elementor-addon' ),
				'type'            => Controls_Manager::SLIDER,
				'size_units'      => array( 'vw', 'px' ),
				'range'           => array(
					'vw' => array( 'min' => 0, 'max' => 30 ),
					'px' => array( 'min' => 0, 'max' => 400 ),
				),
				'devices'         => array( 'desktop', 'tablet', 'mobile' ),
				'desktop_default' => array( 'unit' => 'vw', 'size' => 5 ),
				'selectors'       => array(
					'{{WRAPPER}} .hsw-track' => 'padding-left: {{SIZE}}{{UNIT}}; padding-right: {{SIZE}}{{UNIT}}; --hsw-side: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'vertical_spacing',
			array(
				'label'      => __( 'Vertical Spacing', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 300 ),
					'vh' => array( 'min' => 0, 'max' => 30 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .hsw-track' => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'slide_bg_color_all',
			array(
				'label'     => __( 'Slide Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array(
					'{{WRAPPER}} .hsw-slide' => 'background-color: {{VALUE}};',
				),
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'slide_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .hsw-slide' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'slide_border',
				'selector' => '{{WRAPPER}} .hsw-slide',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'slide_shadow',
				'selector' => '{{WRAPPER}} .hsw-slide',
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * STYLE: Content
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'content_style_section',
			array(
				'label' => __( 'Slide Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'content_align_h',
			array(
				'label'     => __( 'Horizontal Position', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
				'default'   => 'flex-start',
				'selectors' => array(
					'{{WRAPPER}} .hsw-content' => 'align-items: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'content_align_v',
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
					'{{WRAPPER}} .hsw-content' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .hsw-content' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'content_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .hsw-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Image Overlay', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(0,0,0,0.35)',
				'selectors' => array(
					'{{WRAPPER}} .hsw-overlay' => 'background-color: {{VALUE}};',
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'title_heading',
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
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .hsw-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .hsw-title',
			)
		);

		$this->add_control(
			'text_heading',
			array(
				'label'     => __( 'Description', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .hsw-text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .hsw-text',
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * STYLE: Button
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'button_style_section',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .hsw-button',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab(
			'button_tab_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111111',
				'selectors' => array(
					'{{WRAPPER}} .hsw-button' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .hsw-button' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_tab_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .hsw-button:hover, {{WRAPPER}} .hsw-button:focus' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .hsw-button:hover, {{WRAPPER}} .hsw-button:focus' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .hsw-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'separator'  => 'before',
			)
		);

		$this->add_control(
			'button_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .hsw-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ------------------------------------------------------------
		 * STYLE: Progress & Dots
		 * ---------------------------------------------------------- */
		$this->start_controls_section(
			'nav_style_section',
			array(
				'label' => __( 'Progress & Dots', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'progress_heading',
			array(
				'label' => __( 'Progress Bar', 'elementor-addon' ),
				'type'  => Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'progress_position',
			array(
				'label'              => __( 'Position', 'elementor-addon' ),
				'type'               => Controls_Manager::CHOOSE,
				'options'            => array(
					'top'    => array( 'title' => __( 'Top', 'elementor-addon' ), 'icon' => 'eicon-v-align-top' ),
					'bottom' => array( 'title' => __( 'Bottom', 'elementor-addon' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'default'            => 'bottom',
				'selectors_dictionary' => array(
					'top'    => 'top: 0; bottom: auto;',
					'bottom' => 'bottom: 0; top: auto;',
				),
				'selectors'          => array(
					'{{WRAPPER}} .hsw-progress' => '{{VALUE}}',
				),
			)
		);

		$this->add_control(
			'progress_height',
			array(
				'label'     => __( 'Height', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 20 ) ),
				'default'   => array( 'size' => 4, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .hsw-progress' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'progress_color',
			array(
				'label'     => __( 'Bar Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .hsw-progress-bar' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'progress_track_color',
			array(
				'label'     => __( 'Track Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255,255,255,0.2)',
				'selectors' => array(
					'{{WRAPPER}} .hsw-progress' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dots_heading',
			array(
				'label'     => __( 'Dots', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'dot_size',
			array(
				'label'     => __( 'Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 4, 'max' => 40 ) ),
				'default'   => array( 'size' => 10, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .hsw-dot' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'dot_gap',
			array(
				'label'     => __( 'Gap', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'   => array( 'size' => 10, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .hsw-dots' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'dot_offset',
			array(
				'label'     => __( 'Bottom Offset', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
				'default'   => array( 'size' => 24, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .hsw-dots' => 'bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'dot_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255,255,255,0.4)',
				'selectors' => array(
					'{{WRAPPER}} .hsw-dot' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dot_color_active',
			array(
				'label'     => __( 'Active Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .hsw-dot.is-active' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Minimum viewport width (px) for the pinned mode, based on the site's
	 * Elementor breakpoints.
	 */
	private function get_min_width( $enable_on ) {
		if ( 'all' === $enable_on ) {
			return 0;
		}

		$mobile_max = 767;
		$tablet_max = 1024;

		$plugin = \Elementor\Plugin::$instance;
		if ( isset( $plugin->breakpoints ) && method_exists( $plugin->breakpoints, 'get_breakpoints_config' ) ) {
			$config = $plugin->breakpoints->get_breakpoints_config();
			if ( ! empty( $config['mobile']['value'] ) ) {
				$mobile_max = (int) $config['mobile']['value'];
			}
			if ( ! empty( $config['tablet']['value'] ) ) {
				$tablet_max = (int) $config['tablet']['value'];
			}
		}

		return 'desktop' === $enable_on ? $tablet_max + 1 : $mobile_max + 1;
	}

	/**
	 * Render a saved Elementor template, guarding against a template that
	 * contains this very widget (infinite recursion).
	 */
	private function render_template_content( $template_id ) {
		static $rendering = array();

		$template_id = absint( $template_id );

		if ( ! $template_id || in_array( $template_id, $rendering, true ) || get_the_ID() === $template_id ) {
			return;
		}

		$rendering[] = $template_id;

		$is_edit = \Elementor\Plugin::$instance->editor->is_edit_mode();
		echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id, $is_edit ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		array_pop( $rendering );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$slides   = ! empty( $settings['slides'] ) ? $settings['slides'] : array();

		if ( empty( $slides ) ) {
			return;
		}

		$title_tag = Utils::validate_html_tag( $settings['title_tag'] );

		$scroll_length = isset( $settings['scroll_length']['size'] ) ? (float) $settings['scroll_length']['size'] : 1;
		$scrub         = isset( $settings['scrub']['size'] ) ? (float) $settings['scrub']['size'] : 0.6;
		$offset        = isset( $settings['top_offset'] ) ? absint( $settings['top_offset'] ) : 0;

		$this->add_render_attribute(
			'wrapper',
			array(
				'class'              => 'hsw-widget',
				'data-min-width'     => $this->get_min_width( $settings['enable_on'] ),
				'data-scroll-length' => max( 0.1, $scroll_length ),
				'data-scrub'         => max( 0, $scrub ),
				'data-snap'          => 'yes' === $settings['snap'] ? 'yes' : 'no',
				'data-offset'        => $offset,
			)
		);

		$image_size_settings = array(
			'image_size_size'             => isset( $settings['image_size_size'] ) ? $settings['image_size_size'] : 'large',
			'image_size_custom_dimension' => isset( $settings['image_size_custom_dimension'] ) ? $settings['image_size_custom_dimension'] : '',
		);
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<div class="hsw-wrapper">
				<div class="hsw-viewport">
					<div class="hsw-track">
						<?php
						foreach ( $slides as $index => $item ) :
							$is_template = isset( $item['content_type'] ) && 'template' === $item['content_type'];
							$slide_class = 'hsw-slide elementor-repeater-item-' . $item['_id'] . ( $is_template ? ' hsw-slide--template' : '' );
							?>
							<div class="<?php echo esc_attr( $slide_class ); ?>" data-index="<?php echo esc_attr( $index ); ?>">
								<div class="hsw-slide-inner">
									<?php if ( $is_template ) : ?>
										<?php $this->render_template_content( $item['template_id'] ); ?>
									<?php else : ?>
										<?php if ( ! empty( $item['image']['url'] ) ) : ?>
											<div class="hsw-media">
												<?php echo Group_Control_Image_Size::get_attachment_image_html( array_merge( $item, $image_size_settings ), 'image_size', 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</div>
											<div class="hsw-overlay"></div>
										<?php endif; ?>

										<div class="hsw-content">
											<?php if ( ! empty( $item['title'] ) ) : ?>
												<<?php echo esc_html( $title_tag ); ?> class="hsw-title"><?php echo esc_html( $item['title'] ); ?></<?php echo esc_html( $title_tag ); ?>>
											<?php endif; ?>

											<?php if ( ! empty( $item['description'] ) ) : ?>
												<div class="hsw-text"><?php echo wp_kses_post( wpautop( $item['description'] ) ); ?></div>
											<?php endif; ?>

											<?php
											if ( ! empty( $item['button_text'] ) ) :
												$button_key = 'button_' . $index;
												$this->add_render_attribute( $button_key, 'class', 'hsw-button' );
												if ( ! empty( $item['button_link']['url'] ) ) {
													$this->add_link_attributes( $button_key, $item['button_link'] );
												}
												?>
												<a <?php $this->print_render_attribute_string( $button_key ); ?>><?php echo esc_html( $item['button_text'] ); ?></a>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<?php if ( 'yes' === $settings['show_progress'] ) : ?>
					<div class="hsw-progress" aria-hidden="true"><div class="hsw-progress-bar"></div></div>
				<?php endif; ?>

				<?php if ( 'yes' === $settings['show_dots'] ) : ?>
					<div class="hsw-dots">
						<?php foreach ( $slides as $index => $item ) : ?>
							<button type="button" class="hsw-dot<?php echo 0 === $index ? ' is-active' : ''; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: slide number */ __( 'Go to slide %d', 'elementor-addon' ), $index + 1 ) ); ?>"></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
