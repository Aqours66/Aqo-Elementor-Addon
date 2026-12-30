<?php
/**
 * Tabs with Image Swap Widget
 *
 * A tab list (left, right, top or bottom) where each tab swaps both a text
 * panel and a big image. Images change with fade, zoom, slide or wipe
 * animations. Supports click or hover, autoplay with a progress line on the
 * active tab, keyboard navigation and a horizontal scroll strip on small
 * screens. Without JavaScript the first tab is shown.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Repeater;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Tabs_Image_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_tabs_image';
	}

	public function get_title() {
		return __( 'Tabs with Image Swap', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-tabs';
	}

	public function get_keywords() {
		return array( 'tabs', 'image', 'swap', 'switch', 'vertical tabs', 'features', 'showcase', 'accordion' );
	}

	public function get_script_depends(): array {
		return array( 'tabs-image-script' );
	}

	public function get_style_depends(): array {
		return array( 'tabs-image-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Tabs ---------------- */
		$this->start_controls_section(
			'section_tabs',
			array(
				'label' => __( 'Tabs', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'tab_title',
			array(
				'label'       => __( 'Tab Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Tab Title', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'tab_desc',
			array(
				'label'       => __( 'Short Description (in tab)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'default'     => '',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'tab_icon',
			array(
				'label'       => __( 'Tab Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);

		$repeater->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);

		$repeater->add_control(
			'content_title',
			array(
				'label'       => __( 'Panel Heading', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Panel Heading', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'content',
			array(
				'label'   => __( 'Panel Text', 'elementor-addon' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '<p>' . __( 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.', 'elementor-addon' ) . '</p>',
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);

		$repeater->add_control(
			'button_link',
			array(
				'label'       => __( 'Button Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-link.com',
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'item_id',
			array(
				'label'       => __( 'Anchor ID', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional. Letters, numbers and dashes. A link to #this-id opens the tab.', 'elementor-addon' ),
				'label_block' => true,
				'separator'   => 'before',
			)
		);

		$defaults = array();
		foreach ( array( 'One', 'Two', 'Three', 'Four' ) as $n ) {
			$defaults[] = array(
				'tab_title'     => sprintf( /* translators: %s: number word */ __( 'Feature %s', 'elementor-addon' ), $n ),
				'content_title' => sprintf( /* translators: %s: number word */ __( 'Feature %s heading', 'elementor-addon' ), $n ),
			);
		}

		$this->add_control(
			'tabs',
			array(
				'label'       => __( 'Tab Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => $defaults,
				'title_field' => '{{{ tab_title }}}',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'image_size',
				'default' => 'large',
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'   => __( 'Panel Heading Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'div' => 'div',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Settings ---------------- */
		$this->start_controls_section(
			'section_settings',
			array(
				'label' => __( 'Layout & Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'tabs_position',
			array(
				'label'          => __( 'Tabs Position', 'elementor-addon' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => 'left',
				'tablet_default' => 'top',
				'mobile_default' => 'top',
				'options'        => array(
					'left'   => __( 'Left', 'elementor-addon' ),
					'right'  => __( 'Right', 'elementor-addon' ),
					'top'    => __( 'Top (scrolls sideways)', 'elementor-addon' ),
					'bottom' => __( 'Bottom (scrolls sideways)', 'elementor-addon' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'row; --ti-nav-dir: column; --ti-nav-w: var(--ti-nav-user-w, 30%); --ti-nav-ox: visible; --ti-stage-basis: 0%',
					'right'  => 'row-reverse; --ti-nav-dir: column; --ti-nav-w: var(--ti-nav-user-w, 30%); --ti-nav-ox: visible; --ti-stage-basis: 0%',
					'top'    => 'column; --ti-nav-dir: row; --ti-nav-w: 100%; --ti-nav-ox: auto; --ti-stage-basis: auto',
					'bottom' => 'column-reverse; --ti-nav-dir: row; --ti-nav-w: 100%; --ti-nav-ox: auto; --ti-stage-basis: auto',
				),
				'selectors'      => array(
					'{{WRAPPER}} .ti-wrap' => '--ti-wrap-dir: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'nav_width',
			array(
				'label'      => __( 'Tabs Width (left / right)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array( 'min' => 15, 'max' => 60 ),
					'px' => array( 'min' => 150, 'max' => 600 ),
				),
				'default'    => array( 'size' => 30, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ti-wrap' => '--ti-nav-user-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_position',
			array(
				'label'   => __( 'Image Position', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'    => __( 'Above text', 'elementor-addon' ),
					'bottom' => __( 'Below text', 'elementor-addon' ),
					'left'   => __( 'Left of text', 'elementor-addon' ),
					'right'  => __( 'Right of text', 'elementor-addon' ),
				),
				'selectors_dictionary' => array(
					'top'    => 'column; --ti-media-w: 100%',
					'bottom' => 'column-reverse; --ti-media-w: 100%',
					'left'   => 'row; --ti-media-w: var(--ti-media-user-w, 50%)',
					'right'  => 'row-reverse; --ti-media-w: var(--ti-media-user-w, 50%)',
				),
				'selectors'  => array(
					'{{WRAPPER}} .ti-wrap' => '--ti-stage-dir: {{VALUE}};',
				),
				'condition'  => array( 'text_overlay!' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'media_width',
			array(
				'label'      => __( 'Image Width (left / right)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 20, 'max' => 80 ) ),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ti-wrap' => '--ti-media-user-w: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'text_overlay!' => 'yes' ),
			)
		);

		$this->add_control(
			'text_overlay',
			array(
				'label'        => __( 'Text Over Image', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Places the heading, text and button on top of the image with a gradient.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'trigger',
			array(
				'label'     => __( 'Switch On', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'click',
				'options'   => array(
					'click' => __( 'Click', 'elementor-addon' ),
					'hover' => __( 'Hover (click on touch devices)', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'default_tab',
			array(
				'label'   => __( 'Open Tab Number', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 20,
				'default' => 1,
			)
		);

		$this->add_control(
			'use_hash',
			array(
				'label'        => __( 'Update The Address (#anchor)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Only tabs with an Anchor ID. Lets a visitor share a link to the tab they are on. A link to #anchor opens that tab even when this is off.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'image_anim',
			array(
				'label'     => __( 'Image Animation', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'fade',
				'options'   => array(
					'fade'       => __( 'Crossfade', 'elementor-addon' ),
					'zoom'       => __( 'Zoom + Fade', 'elementor-addon' ),
					'slide-up'   => __( 'Slide Up / Down', 'elementor-addon' ),
					'slide-side' => __( 'Slide Left / Right', 'elementor-addon' ),
					'wipe'       => __( 'Wipe Reveal', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'     => __( 'Animation Speed (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 2000,
				'step'      => 50,
				'default'   => 600,
				'selectors' => array(
					'{{WRAPPER}} .ti-wrap' => '--ti-speed: {{VALUE}}ms;',
				),
			)
		);

		$this->add_control(
			'show_numbers',
			array(
				'label'        => __( 'Show Numbers (01, 02 ...)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'desc_visibility',
			array(
				'label'   => __( 'Tab Description', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'active',
				'options' => array(
					'active' => __( 'Only on active tab', 'elementor-addon' ),
					'always' => __( 'Always visible', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'indicator',
			array(
				'label'   => __( 'Active Indicator Line', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bottom',
				'options' => array(
					'none'   => __( 'None', 'elementor-addon' ),
					'bottom' => __( 'Bottom edge', 'elementor-addon' ),
					'left'   => __( 'Left edge', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
				'description'  => __( 'The indicator line fills up as the countdown to the next tab. Autoplay does not run inside the editor.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'autoplay_interval',
			array(
				'label'     => __( 'Time per Tab (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1000,
				'max'       => 30000,
				'step'      => 500,
				'default'   => 5000,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'pause_hover',
			array(
				'label'        => __( 'Pause on Hover / Focus', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'stop_on_click',
			array(
				'label'        => __( 'Stop After Visitor Clicks a Tab', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Tabs ---------------- */
		$this->start_controls_section(
			'section_style_tabs',
			array(
				'label' => __( 'Tabs', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'wrap_gap',
			array(
				'label'      => __( 'Gap Between Tabs and Content', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'default'    => array( 'size' => 30, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ti-wrap' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'tab_gap',
			array(
				'label'      => __( 'Space Between Tabs', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ti-nav' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'tab_padding',
			array(
				'label'      => __( 'Tab Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array( 'top' => 16, 'right' => 20, 'bottom' => 16, 'left' => 20, 'unit' => 'px', 'isLinked' => false ),
				'selectors'  => array(
					'{{WRAPPER}} .ti-tab' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tab_title_typography',
				'label'    => __( 'Title Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .ti-tab-title',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tab_desc_typography',
				'label'    => __( 'Description Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .ti-tab-desc',
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 80 ), 'em' => array( 'min' => 0.5, 'max' => 5 ) ),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ti-icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ti-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'tab_inner_gap',
			array(
				'label'      => __( 'Gap Icon / Number and Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 14, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ti-tab' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'tab_state_tabs' );

		foreach ( array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '.ti-tab' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), '.ti-tab:hover' ),
			'active' => array( __( 'Active', 'elementor-addon' ), '.ti-tab.is-active' ),
		) as $state => $info ) {

			$this->start_controls_tab( 'tab_state_' . $state, array( 'label' => $info[0] ) );

			$this->add_control(
				'tab_title_color_' . $state,
				array(
					'label'     => __( 'Title Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $info[1] . ' .ti-tab-title' => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'tab_desc_color_' . $state,
				array(
					'label'     => __( 'Description Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $info[1] . ' .ti-tab-desc' => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'tab_icon_color_' . $state,
				array(
					'label'     => __( 'Icon / Number Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array(
						'{{WRAPPER}} ' . $info[1] . ' .ti-icon'    => 'color: {{VALUE}}; fill: {{VALUE}};',
						'{{WRAPPER}} ' . $info[1] . ' .ti-icon svg' => 'fill: {{VALUE}};',
						'{{WRAPPER}} ' . $info[1] . ' .ti-num'     => 'color: {{VALUE}};',
					),
				)
			);

			$this->add_control(
				'tab_bg_' . $state,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $info[1] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'tab_border_color_' . $state,
				array(
					'label'     => __( 'Border Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} ' . $info[1] => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'tab_border',
				'selector'  => '{{WRAPPER}} .ti-tab',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'tab_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ti-tab' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'indicator_color',
			array(
				'label'     => __( 'Indicator Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => array( '{{WRAPPER}} .ti-progress' => 'background-color: {{VALUE}};' ),
				'separator' => 'before',
				'condition' => array( 'indicator!' => 'none' ),
			)
		);

		$this->add_control(
			'indicator_size',
			array(
				'label'      => __( 'Indicator Line Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 12 ) ),
				'default'    => array( 'size' => 3, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ti-wrap' => '--ti-ind-size: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'indicator!' => 'none' ),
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
			'media_ratio',
			array(
				'label'     => __( 'Aspect Ratio', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '4 / 3',
				'options'   => array(
					'1 / 1'  => '1 : 1',
					'4 / 3'  => '4 : 3',
					'3 / 2'  => '3 : 2',
					'16 / 9' => '16 : 9',
					'21 / 9' => '21 : 9',
					'3 / 4'  => '3 : 4',
				),
				'selectors' => array( '{{WRAPPER}} .ti-media' => 'aspect-ratio: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'media_height',
			array(
				'label'       => __( 'Fixed Height (overrides ratio)', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', 'vh' ),
				'range'       => array( 'px' => array( 'min' => 150, 'max' => 900 ), 'vh' => array( 'min' => 20, 'max' => 100 ) ),
				'selectors'   => array( '{{WRAPPER}} .ti-media' => 'height: {{SIZE}}{{UNIT}}; aspect-ratio: auto;' ),
			)
		);

		$this->add_control(
			'object_fit',
			array(
				'label'     => __( 'Image Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'Cover', 'elementor-addon' ),
					'contain' => __( 'Contain', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .ti-img img' => 'object-fit: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'media_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array( 'top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array(
					'{{WRAPPER}} .ti-media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'media_shadow',
				'selector' => '{{WRAPPER}} .ti-media',
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Text-Over-Image Gradient Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(0,0,0,0.7)',
				'selectors' => array( '{{WRAPPER}} .ti-wrap' => '--ti-overlay-color: {{VALUE}};' ),
				'condition' => array( 'text_overlay' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Content ---------------- */
		$this->start_controls_section(
			'section_style_content',
			array(
				'label' => __( 'Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'content_gap',
			array(
				'label'      => __( 'Gap Between Image and Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ti-stage' => 'gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'text_overlay!' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'content_padding',
			array(
				'label'      => __( 'Text Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .ti-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
				'selectors' => array( '{{WRAPPER}} .ti-panel' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Heading Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ti-heading' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'selector' => '{{WRAPPER}} .ti-heading',
			)
		);

		$this->add_responsive_control(
			'heading_spacing',
			array(
				'label'      => __( 'Space Below Heading', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ti-heading' => 'margin: 0 0 {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ti-text' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .ti-text',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Button ---------------- */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'button_spacing',
			array(
				'label'      => __( 'Space Above Button', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 18, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ti-btn-wrap' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .ti-btn',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ti-btn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ti-btn' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ti-btn:hover, {{WRAPPER}} .ti-btn:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ti-btn:hover, {{WRAPPER}} .ti-btn:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_border_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ti-btn:hover, {{WRAPPER}} .ti-btn:focus-visible' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} .ti-btn',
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
					'{{WRAPPER}} .ti-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
					'{{WRAPPER}} .ti-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Box ---------------- */
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Content Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'stage_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .ti-stage',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'stage_border',
				'selector' => '{{WRAPPER}} .ti-stage',
			)
		);

		$this->add_responsive_control(
			'stage_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ti-stage' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'stage_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .ti-stage' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'stage_shadow',
				'selector' => '{{WRAPPER}} .ti-stage',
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
		return $html ? '<span class="ti-icon">' . $html . '</span>' : '';
	}

	/**
	 * Resolve an image URL for a tab (empty string when there is none).
	 */
	private function get_item_url( $image, $settings ) {
		if ( ! empty( $image['id'] ) ) {
			$url = Group_Control_Image_Size::get_attachment_image_src( $image['id'], 'image_size', $settings );
			if ( $url ) {
				return $url;
			}
		}
		return ! empty( $image['url'] ) ? $image['url'] : '';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$tabs     = ! empty( $settings['tabs'] ) ? $settings['tabs'] : array();

		if ( empty( $tabs ) ) {
			return;
		}

		$count  = count( $tabs );
		$active = max( 1, min( $count, (int) $settings['default_tab'] ) ) - 1;
		$uid    = 'ti-' . $this->get_id();

		$anim = in_array( $settings['image_anim'], array( 'fade', 'zoom', 'slide-up', 'slide-side', 'wipe' ), true ) ? $settings['image_anim'] : 'fade';
		$ind  = in_array( $settings['indicator'], array( 'none', 'bottom', 'left' ), true ) ? $settings['indicator'] : 'bottom';

		$tag = in_array( $settings['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'div' ), true ) ? $settings['heading_tag'] : 'h3';

		$classes  = 'ti-wrap ti-anim-' . $anim . ' ti-ind-' . $ind;
		$classes .= 'always' === $settings['desc_visibility'] ? ' ti-desc-always' : ' ti-desc-active';
		if ( 'yes' === $settings['text_overlay'] ) {
			$classes .= ' ti-overlay';
		}

		$interval = max( 1000, (int) $settings['autoplay_interval'] );

		echo '<div class="' . esc_attr( $classes ) . '"'
			. ' data-trigger="' . esc_attr( 'hover' === $settings['trigger'] ? 'hover' : 'click' ) . '"'
			. ' data-active="' . esc_attr( $active ) . '"'
			. ' data-autoplay="' . esc_attr( 'yes' === $settings['autoplay'] ? 'true' : 'false' ) . '"'
			. ' data-interval="' . esc_attr( $interval ) . '"'
			. ' data-pause-hover="' . esc_attr( 'yes' === $settings['pause_hover'] ? 'true' : 'false' ) . '"'
			. ' data-stop-click="' . esc_attr( 'yes' === $settings['stop_on_click'] ? 'true' : 'false' ) . '"'
			. ' data-hash="' . esc_attr( ! empty( $settings['use_hash'] ) && 'yes' === $settings['use_hash'] ? 'yes' : 'no' ) . '"'
			. ' style="--ti-interval:' . esc_attr( $interval ) . 'ms">';

		/* ---- Tab list ---- */
		echo '<div class="ti-nav" role="tablist">';
		foreach ( $tabs as $i => $tab ) {
			$is_active = ( $i === $active );
			$anchor   = ! empty( $tab['item_id'] ) ? sanitize_title( $tab['item_id'] ) : '';
			$tab_id    = '' !== $anchor ? $anchor : $uid . '-tab-' . $i;
			$panel_id  = $uid . '-panel-' . $i;

			echo '<button type="button" class="ti-tab' . ( $is_active ? ' is-active' : '' ) . '" role="tab"'
				. ' id="' . esc_attr( $tab_id ) . '"'
				. ( '' !== $anchor ? ' data-anchor="' . esc_attr( $anchor ) . '"' : '' )
				. ' aria-controls="' . esc_attr( $panel_id ) . '"'
				. ' aria-selected="' . ( $is_active ? 'true' : 'false' ) . '"'
				. ' tabindex="' . ( $is_active ? '0' : '-1' ) . '">';

			if ( 'yes' === $settings['show_numbers'] ) {
				echo '<span class="ti-num" aria-hidden="true">' . esc_html( sprintf( '%02d', $i + 1 ) ) . '</span>';
			}

			echo $this->get_icon_markup( isset( $tab['tab_icon'] ) ? $tab['tab_icon'] : array() ); // phpcs:ignore WordPress.Security.EscapeOutput

			echo '<span class="ti-tab-text">';
			echo '<span class="ti-tab-title">' . esc_html( $tab['tab_title'] ) . '</span>';
			if ( '' !== trim( (string) $tab['tab_desc'] ) ) {
				echo '<span class="ti-tab-desc-wrap"><span class="ti-tab-desc">' . esc_html( $tab['tab_desc'] ) . '</span></span>';
			}
			echo '</span>';

			echo '<span class="ti-progress" aria-hidden="true"></span>';
			echo '</button>';
		}
		echo '</div>';

		/* ---- Stage: images + text panels ---- */
		echo '<div class="ti-stage">';

		echo '<div class="ti-media" aria-hidden="true">';
		foreach ( $tabs as $i => $tab ) {
			$url = $this->get_item_url( isset( $tab['image'] ) ? $tab['image'] : array(), $settings );
			echo '<div class="ti-img' . ( $i === $active ? ' is-active' : '' ) . '">';
			if ( $url ) {
				$alt = $this->get_image_alt( isset( $tab['image'] ) ? $tab['image'] : array() );
				echo '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="' . ( $i === $active ? 'eager' : 'lazy' ) . '" decoding="async">';
			}
			echo '</div>';
		}
		echo '</div>';

		echo '<div class="ti-body">';
		foreach ( $tabs as $i => $tab ) {
			$is_active = ( $i === $active );
			$anchor    = ! empty( $tab['item_id'] ) ? sanitize_title( $tab['item_id'] ) : '';
			$tab_id    = '' !== $anchor ? $anchor : $uid . '-tab-' . $i;
			$panel_id  = $uid . '-panel-' . $i;

			echo '<div class="ti-panel' . ( $is_active ? ' is-active' : '' ) . '" role="tabpanel"'
				. ' id="' . esc_attr( $panel_id ) . '"'
				. ' aria-labelledby="' . esc_attr( $tab_id ) . '"'
				. ' tabindex="0">';

			if ( '' !== trim( (string) $tab['content_title'] ) ) {
				echo '<' . $tag . ' class="ti-heading">' . esc_html( $tab['content_title'] ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			if ( '' !== trim( (string) $tab['content'] ) ) {
				echo '<div class="ti-text">' . $this->parse_text_editor( $tab['content'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			if ( '' !== trim( (string) $tab['button_text'] ) ) {
				$key = 'ti_btn_' . $i;
				$this->add_render_attribute( $key, 'class', 'ti-btn' );
				if ( ! empty( $tab['button_link']['url'] ) ) {
					$this->add_link_attributes( $key, $tab['button_link'] );
				}
				echo '<div class="ti-btn-wrap"><a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $tab['button_text'] ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			echo '</div>';
		}
		echo '</div>';

		echo '</div>'; // .ti-stage
		echo '</div>'; // .ti-wrap
	}
}
