<?php
/**
 * Accordion Widget
 *
 * A stack of collapsible items. Each item has a title and either text or a
 * saved Elementor template as its content. Open one item at a time or let
 * several stay open, optionally start with chosen items open, and link
 * straight to an item with #anchor. Optional FAQ schema for SEO. The panels
 * animate with CSS only (no measuring in JavaScript), the headers are real
 * buttons, and the arrow keys, Home and End move between them.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Accordion_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'items',
			'fields'     => array(
				'title' => array( 'label' => __( 'Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'content' => array( 'label' => __( 'Content', 'elementor-addon' ), 'type' => 'html', 'post' => 'content' ),
				'item_id' => array( 'label' => __( 'Anchor ID', 'elementor-addon' ), 'type' => 'text', 'post' => 'slug' ),
			),
			'defaults'   => array(
				'source' => 'editor',
				'title_icon' => array( 'value' => '', 'library' => '' ),
				'template_id' => '',
				'open_default' => '',
			),
		);
	}


	public function get_name() {
		return 'imagint_accordion';
	}

	public function get_title() {
		return __( 'Accordion', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-accordion';
	}

	public function get_keywords() {
		return array( 'accordion', 'faq', 'toggle', 'collapse', 'expand', 'questions', 'answers', 'tabs' );
	}

	public function get_script_depends(): array {
		return array( 'accordion-script' );
	}

	public function get_style_depends(): array {
		return array( 'accordion-style' );
	}

	/**
	 * Saved Elementor templates for the "Template" content source.
	 */
	private function get_template_options() {
		$options = array( '' => __( '— Select a template —', 'elementor-addon' ) );

		if ( ! post_type_exists( 'elementor_library' ) ) {
			return $options;
		}

		$templates = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		foreach ( $templates as $template ) {
			$options[ $template->ID ] = $template->post_title ? $template->post_title : __( '(no title)', 'elementor-addon' );
		}

		return $options;
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );


		/* ---------------- Items ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Accordion Title', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'title_icon',
			array(
				'label'       => __( 'Title Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);

		$repeater->add_control(
			'source',
			array(
				'label'   => __( 'Content Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'editor',
				'options' => array(
					'editor'   => __( 'Text Editor', 'elementor-addon' ),
					'template' => __( 'Saved Template', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'content',
			array(
				'label'     => __( 'Content', 'elementor-addon' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => __( 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'source' => 'editor' ),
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
				'condition'   => array( 'source' => 'template' ),
			)
		);

		$repeater->add_control(
			'open_default',
			array(
				'label'        => __( 'Open by Default', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$repeater->add_control(
			'item_id',
			array(
				'label'       => __( 'Anchor ID', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional. Letters, numbers and dashes. A link to #this-id opens the item.', 'elementor-addon' ),
				'label_block' => true,
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Accordion Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array(
						'title'        => __( 'Accordion Item #1', 'elementor-addon' ),
						'open_default' => 'yes',
					),
					array(
						'title' => __( 'Accordion Item #2', 'elementor-addon' ),
					),
					array(
						'title' => __( 'Accordion Item #3', 'elementor-addon' ),
					),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Settings ---------------- */
		$this->start_controls_section(
			'section_settings',
			array(
				'label' => __( 'Accordion Settings', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'behavior',
			array(
				'label'   => __( 'Behavior', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'single',
				'options' => array(
					'single'   => __( 'One open at a time', 'elementor-addon' ),
					'multiple' => __( 'Several can stay open', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'collapsible',
			array(
				'label'        => __( 'Allow Closing the Open Item', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'behavior' => 'single' ),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'div',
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

		$this->add_control(
			'icon_closed',
			array(
				'label'     => __( 'Icon (Closed)', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-plus',
					'library' => 'fa-solid',
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'icon_open',
			array(
				'label'       => __( 'Icon (Open)', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'default'     => array(
					'value'   => 'fas fa-minus',
					'library' => 'fa-solid',
				),
				'description' => __( 'Leave empty to rotate the closed icon instead.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'   => __( 'Icon Position', 'elementor-addon' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'right',
				'options' => array(
					'left'  => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'toggle'  => false,
			)
		);

		$this->add_control(
			'anim_duration',
			array(
				'label'      => __( 'Animation Speed (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 1000, 'step' => 50 ) ),
				'default'    => array( 'size' => 300, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-acc' => '--imagint-acc-dur: {{SIZE}}ms;',
				),
			)
		);

		$this->add_control(
			'faq_schema',
			array(
				'label'        => __( 'FAQ Schema (SEO)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'On', 'elementor-addon' ),
				'label_off'    => __( 'Off', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
				'description'  => __( 'Adds FAQ structured data for items that use the Text Editor. Use it on one accordion per page, and only for real questions and answers.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Items ---------------- */
		$this->start_controls_section(
			'style_items',
			array(
				'label' => __( 'Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 60 ),
					'em' => array( 'min' => 0, 'max' => 4, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-acc' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'item_tabs' );

		$this->start_controls_tab( 'item_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'item_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__item' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'item_open', array( 'label' => __( 'Open', 'elementor-addon' ) ) );
		$this->add_control(
			'item_bg_open',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__item.is-open' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'item_border_color_open',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__item.is-open' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'item_border',
				'selector'  => '{{WRAPPER}} .imagint-acc__item',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'item_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-acc__item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'item_shadow',
				'selector' => '{{WRAPPER}} .imagint-acc__item',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Title ---------------- */
		$this->start_controls_section(
			'style_title',
			array(
				'label' => __( 'Title', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .imagint-acc__title',
			)
		);

		$this->start_controls_tabs( 'title_tabs' );

		$this->start_controls_tab( 'title_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__trigger' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'title_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__trigger' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'title_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'title_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__trigger:hover, {{WRAPPER}} .imagint-acc__trigger:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'title_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__trigger:hover, {{WRAPPER}} .imagint-acc__trigger:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'title_border_color_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__trigger:hover, {{WRAPPER}} .imagint-acc__trigger:focus-visible' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'title_active', array( 'label' => __( 'Open', 'elementor-addon' ) ) );
		$this->add_control(
			'title_color_active',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__item.is-open > .imagint-acc__heading .imagint-acc__trigger' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'title_bg_active',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__item.is-open > .imagint-acc__heading .imagint-acc__trigger' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'title_border_color_active',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__item.is-open > .imagint-acc__heading .imagint-acc__trigger' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'title_border',
				'label'     => __( 'Title Border', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .imagint-acc__trigger',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'title_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .imagint-acc__trigger' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'title_icon_size',
			array(
				'label'      => __( 'Title Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 8, 'max' => 80 ),
					'em' => array( 'min' => 0.5, 'max' => 5, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-acc__title-icon' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'title_icon_color',
			array(
				'label'     => __( 'Title Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__title-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Toggle icon ---------------- */
		$this->start_controls_section(
			'style_icon',
			array(
				'label' => __( 'Toggle Icon', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 8, 'max' => 60 ),
					'em' => array( 'min' => 0.5, 'max' => 4, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-acc__icon' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Space Between Icon and Title', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-acc__trigger' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'icon_tabs' );

		$this->start_controls_tab( 'icon_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__icon' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'icon_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'icon_color_hover',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__trigger:hover .imagint-acc__icon, {{WRAPPER}} .imagint-acc__trigger:focus-visible .imagint-acc__icon' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'icon_active', array( 'label' => __( 'Open', 'elementor-addon' ) ) );
		$this->add_control(
			'icon_color_active',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__item.is-open > .imagint-acc__heading .imagint-acc__icon' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---------------- Style: Content ---------------- */
		$this->start_controls_section(
			'style_content',
			array(
				'label' => __( 'Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'content_typography',
				'selector' => '{{WRAPPER}} .imagint-acc__body',
			)
		);

		$this->add_control(
			'content_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__body' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'content_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-acc__body' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'content_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-acc__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'content_border',
				'selector'  => '{{WRAPPER}} .imagint-acc__body',
				'separator' => 'before',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Icon markup (empty string when no icon is chosen).
	 */
	private function get_icon_html( $icon ) {
		if ( empty( $icon ) || empty( $icon['value'] ) ) {
			return '';
		}
		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		return trim( ob_get_clean() );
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

		if ( 'publish' !== get_post_status( $template_id ) ) {
			return;
		}

		$rendering[] = $template_id;

		$is_edit = \Elementor\Plugin::$instance->editor->is_edit_mode();
		echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id, $is_edit ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		array_pop( $rendering );
	}

	/**
	 * FAQPage structured data for the items that use the text editor.
	 *
	 * @param array $faq List of array( 'q' => string, 'a' => html ).
	 */
	private function render_faq_schema( $faq ) {
		if ( empty( $faq ) ) {
			return;
		}

		$entities = array();
		foreach ( $faq as $row ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $row['q'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $row['a'],
				),
			);
		}

		$data = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);

		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['items'] = $dynamic;
		}
		$items    = ! empty( $settings['items'] ) && is_array( $settings['items'] ) ? $settings['items'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$wid         = $this->get_id();
		$single      = 'multiple' !== $settings['behavior'];
		$collapsible = ! $single || 'yes' === $settings['collapsible'];
		$tag         = in_array( $settings['title_tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ), true ) ? $settings['title_tag'] : 'div';
		$icon_left   = 'left' === $settings['icon_position'];
		$icon_closed = $this->get_icon_html( isset( $settings['icon_closed'] ) ? $settings['icon_closed'] : array() );
		$icon_open   = $this->get_icon_html( isset( $settings['icon_open'] ) ? $settings['icon_open'] : array() );
		$swap        = '' !== $icon_closed && '' !== $icon_open;
		$is_edit     = \Elementor\Plugin::$instance->editor->is_edit_mode();

		// Decide which items start open (one only in "single" mode).
		$open = array();
		foreach ( $items as $i => $item ) {
			if ( isset( $item['open_default'] ) && 'yes' === $item['open_default'] ) {
				$open[ $i ] = true;
				if ( $single ) {
					break;
				}
			}
		}
		if ( $single && ! $collapsible && empty( $open ) ) {
			$open[0] = true;
		}

		$classes = 'imagint-acc';
		if ( $swap ) {
			$classes .= ' imagint-acc--swap';
		}
		if ( '' === $icon_closed ) {
			$classes .= ' imagint-acc--no-icon';
		}

		$toggle_icon = '';
		if ( '' !== $icon_closed ) {
			$toggle_icon  = '<span class="imagint-acc__icon" aria-hidden="true">';
			$toggle_icon .= '<span class="imagint-acc__icon-closed">' . $icon_closed . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $swap ) {
				$toggle_icon .= '<span class="imagint-acc__icon-open">' . $icon_open . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			$toggle_icon .= '</span>';
		}

		$faq = array();

		echo '<div class="' . esc_attr( $classes ) . '"'
			. ' data-mode="' . esc_attr( $single ? 'single' : 'multiple' ) . '"'
			. ' data-collapsible="' . esc_attr( $collapsible ? 'true' : 'false' ) . '">';

		foreach ( $items as $i => $item ) {
			$n          = $i + 1;
			$is_open    = ! empty( $open[ $i ] );
			$trigger_id = 'imagint-acc-' . $wid . '-t' . $n;
			$panel_id   = 'imagint-acc-' . $wid . '-p' . $n;
			$anchor     = ! empty( $item['item_id'] ) ? sanitize_title( $item['item_id'] ) : '';
			$title      = isset( $item['title'] ) ? $item['title'] : '';
			$source     = isset( $item['source'] ) && 'template' === $item['source'] ? 'template' : 'editor';

			echo '<div class="imagint-acc__item' . ( $is_open ? ' is-open' : '' ) . '"' . ( '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . '>';

			echo '<' . $tag . ' class="imagint-acc__heading">'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<button type="button" class="imagint-acc__trigger" id="' . esc_attr( $trigger_id ) . '"'
				. ' aria-expanded="' . ( $is_open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $panel_id ) . '">';

			if ( $icon_left ) {
				echo $toggle_icon; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			$title_icon = $this->get_icon_html( isset( $item['title_icon'] ) ? $item['title_icon'] : array() );
			if ( '' !== $title_icon ) {
				echo '<span class="imagint-acc__title-icon" aria-hidden="true">' . $title_icon . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			echo '<span class="imagint-acc__title">' . wp_kses_post( $title ) . '</span>';

			if ( ! $icon_left ) {
				echo $toggle_icon; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			echo '</button>';
			echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

			// Up to 6 panels get role="region"; more would flood a screen reader's landmark list.
			$region_attrs = count( $items ) <= 6 ? ' role="region" aria-labelledby="' . esc_attr( $trigger_id ) . '"' : '';
			echo '<div class="imagint-acc__panel" id="' . esc_attr( $panel_id ) . '"' . $region_attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<div class="imagint-acc__panel-inner"><div class="imagint-acc__body">';

			if ( 'template' === $source ) {
				$this->render_template_content( isset( $item['template_id'] ) ? $item['template_id'] : 0 );
			} else {
				$content = isset( $item['content'] ) ? $item['content'] : '';
				echo $this->parse_text_editor( $content ); // phpcs:ignore WordPress.Security.EscapeOutput

				if ( '' !== trim( wp_strip_all_tags( $title ) ) && '' !== trim( wp_strip_all_tags( $content ) ) ) {
					$faq[] = array(
						'q' => trim( wp_strip_all_tags( $title ) ),
						'a' => wp_kses(
							$this->parse_text_editor( $content ),
							array(
								'a'      => array( 'href' => true ),
								'p'      => array(),
								'br'     => array(),
								'ul'     => array(),
								'ol'     => array(),
								'li'     => array(),
								'strong' => array(),
								'b'      => array(),
								'em'     => array(),
								'i'      => array(),
							)
						),
					);
				}
			}

			echo '</div></div></div>';
			echo '</div>';
		}

		echo '</div>';

		if ( 'yes' === $settings['faq_schema'] && ! $is_edit ) {
			$this->render_faq_schema( $faq );
		}
	}
}
