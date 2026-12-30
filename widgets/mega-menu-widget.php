<?php
/**
 * Mega Menu Widget
 *
 * A horizontal menu where every item can open a big panel built with an
 * Elementor template (columns, images, buttons, anything). Panels can be as
 * wide as the menu, the whole screen, or a custom width. Below the chosen
 * breakpoint the menu turns into an off-canvas drawer with accordion panels.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Mega_Menu_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_mega_menu';
	}

	public function get_title() {
		return __( 'Mega Menu', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-mega-menu';
	}

	public function get_keywords() {
		return array( 'mega', 'menu', 'nav', 'navigation', 'dropdown', 'header', 'off canvas', 'drawer', 'template' );
	}

	public function get_script_depends() {
		return array( 'mega-menu-script' );
	}

	public function get_style_depends() {
		return array( 'mega-menu-style' );
	}

	/**
	 * Saved Elementor templates for the panels.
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

	/**
	 * Max-width (px) of the screens that get the drawer, from the site's real
	 * Elementor breakpoints.
	 */
	private function get_breakpoint_px( $key ) {
		$fallback = 'tablet' === $key ? 1024 : 767;

		try {
			$breakpoints = \Elementor\Plugin::$instance->breakpoints;
			if ( $breakpoints && method_exists( $breakpoints, 'get_active_breakpoints' ) ) {
				$bp = $breakpoints->get_active_breakpoints( 'tablet' === $key ? 'tablet' : 'mobile' );
				if ( $bp && method_exists( $bp, 'get_value' ) ) {
					$value = (int) $bp->get_value();
					if ( $value > 0 ) {
						return $value;
					}
				}
			}
		} catch ( \Throwable $e ) {
			return $fallback;
		}

		return $fallback;
	}

	private function get_icon_html( $icon ) {
		if ( empty( $icon ) || empty( $icon['value'] ) ) {
			return '';
		}
		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		return trim( ob_get_clean() );
	}

	protected function register_controls() {

		/* =====================================================
		 * CONTENT: Items
		 * =================================================== */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Menu Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Menu Item', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-link.com',
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'icon',
			array(
				'label' => __( 'Icon', 'elementor-addon' ),
				'type'  => Controls_Manager::ICONS,
			)
		);

		$repeater->add_control(
			'content_type',
			array(
				'label'     => __( 'Dropdown Panel', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'options'   => array(
					'none'     => __( 'None (plain link)', 'elementor-addon' ),
					'template' => __( 'Elementor Template', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$repeater->add_control(
			'template_id',
			array(
				'label'       => __( 'Template', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $this->get_template_options(),
				'default'     => '',
				'label_block' => true,
				'description' => __( 'Build the panel in Elementor (Templates > Saved Templates, a Container works best) and pick it here.', 'elementor-addon' ),
				'condition'   => array( 'content_type' => 'template' ),
			)
		);

		$repeater->add_control(
			'panel_width',
			array(
				'label'     => __( 'Panel Width', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''       => __( 'Use widget default', 'elementor-addon' ),
					'nav'    => __( 'Same as menu', 'elementor-addon' ),
					'full'   => __( 'Full screen width', 'elementor-addon' ),
					'custom' => __( 'Custom width', 'elementor-addon' ),
				),
				'condition' => array( 'content_type' => 'template' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'title'        => __( 'Products', 'elementor-addon' ),
						'content_type' => 'template',
					),
					array(
						'title'        => __( 'Company', 'elementor-addon' ),
						'content_type' => 'template',
					),
					array(
						'title'        => __( 'Contact', 'elementor-addon' ),
						'content_type' => 'none',
					),
				),
				'title_field' => '{{{ title }}}',
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Panels
		 * =================================================== */
		$this->start_controls_section(
			'section_panels',
			array(
				'label' => __( 'Mega Panels', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Open Panel', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover' => __( 'On hover', 'elementor-addon' ),
					'click' => __( 'On click', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'hover_delay',
			array(
				'label'     => __( 'Hover Delay (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 1000,
				'default'   => 80,
				'condition' => array( 'trigger' => 'hover' ),
			)
		);

		$this->add_control(
			'panel_width_default',
			array(
				'label'       => __( 'Panel Width', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'nav',
				'options'     => array(
					'nav'    => __( 'Same as menu', 'elementor-addon' ),
					'full'   => __( 'Full screen width', 'elementor-addon' ),
					'custom' => __( 'Custom width', 'elementor-addon' ),
				),
				'description' => __( 'Items can override this. If a panel is cut off, check that no parent container has Overflow: Hidden.', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'panel_custom_width',
			array(
				'label'      => __( 'Custom Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw', '%' ),
				'range'      => array(
					'px' => array( 'min' => 200, 'max' => 1600 ),
					'vw' => array( 'min' => 20, 'max' => 100 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
				),
				'default'    => array( 'size' => 640, 'unit' => 'px' ),
				'description' => __( 'Used by panels set to Custom width.', 'elementor-addon' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-mega__item[data-panel-width="custom"] > .imagint-mega__panel' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'panel_animation',
			array(
				'label'   => __( 'Animation', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slide',
				'options' => array(
					'fade'  => __( 'Fade', 'elementor-addon' ),
					'slide' => __( 'Fade + slide up', 'elementor-addon' ),
					'none'  => __( 'None', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'show_indicator',
			array(
				'label'        => __( 'Show Arrow On Items With A Panel', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Mobile
		 * =================================================== */
		$this->start_controls_section(
			'section_mobile',
			array(
				'label' => __( 'Off-canvas (Mobile)', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'breakpoint',
			array(
				'label'   => __( 'Switch To Off-canvas On', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tablet',
				'options' => array(
					'tablet' => __( 'Tablet and mobile', 'elementor-addon' ),
					'mobile' => __( 'Mobile only', 'elementor-addon' ),
					'always' => __( 'Always (all screens)', 'elementor-addon' ),
					'none'   => __( 'Never', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'drawer_side',
			array(
				'label'     => __( 'Slide In From', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'left',
				'options'   => array(
					'left'  => __( 'Left', 'elementor-addon' ),
					'right' => __( 'Right', 'elementor-addon' ),
				),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'drawer_width',
			array(
				'label'      => __( 'Drawer Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 240, 'max' => 700 ),
					'vw' => array( 'min' => 40, 'max' => 100 ),
				),
				'default'    => array( 'size' => 340, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-mega__drawer' => '--imagint-mega-drawer-w: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'toggle_text',
			array(
				'label'     => __( 'Menu Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'toggle_icon',
			array(
				'label'     => __( 'Menu Button Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'description' => __( 'Leave empty for the default hamburger.', 'elementor-addon' ),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'close_icon',
			array(
				'label'     => __( 'Close Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'close_on_link',
			array(
				'label'        => __( 'Close After Clicking A Link', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'close_on_overlay',
			array(
				'label'        => __( 'Close When Clicking The Overlay', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Items
		 * =================================================== */
		$this->start_controls_section(
			'style_items',
			array(
				'label' => __( 'Menu Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'item_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'flex-start',
				'options'   => array(
					'flex-start'    => __( 'Start', 'elementor-addon' ),
					'center'        => __( 'Center', 'elementor-addon' ),
					'flex-end'      => __( 'End', 'elementor-addon' ),
					'space-between' => __( 'Space between', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega:not(.is-mobile) .imagint-mega__list' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'item_typo',
				'selector' => '{{WRAPPER}} .imagint-mega__link',
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'     => __( 'Space Between Items', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega:not(.is-mobile) .imagint-mega__list' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-mega__link' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'item_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-mega__link' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'item_tabs' );

		$this->start_controls_tab( 'item_tab_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'item_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__link, {{WRAPPER}} .imagint-mega__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'item_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__link' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'item_tab_hover', array( 'label' => __( 'Hover / Open', 'elementor-addon' ) ) );
		$this->add_control(
			'item_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__item:hover > .imagint-mega__row .imagint-mega__link, {{WRAPPER}} .imagint-mega__item.is-open > .imagint-mega__row .imagint-mega__link, {{WRAPPER}} .imagint-mega__link:focus-visible, {{WRAPPER}} .imagint-mega__item:hover > .imagint-mega__row .imagint-mega__sub-toggle, {{WRAPPER}} .imagint-mega__item.is-open > .imagint-mega__row .imagint-mega__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'item_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__item:hover > .imagint-mega__row .imagint-mega__link, {{WRAPPER}} .imagint-mega__item.is-open > .imagint-mega__row .imagint-mega__link, {{WRAPPER}} .imagint-mega__link:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'item_tab_active', array( 'label' => __( 'Current Page', 'elementor-addon' ) ) );
		$this->add_control(
			'item_color_active',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__item.is-current > .imagint-mega__row .imagint-mega__link' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'item_bg_active',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__item.is-current > .imagint-mega__row .imagint-mega__link' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'item_icon_size',
			array(
				'label'     => __( 'Icon Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 8, 'max' => 48 ) ),
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__item-icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-mega__item-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Panel
		 * =================================================== */
		$this->start_controls_section(
			'style_panel',
			array(
				'label' => __( 'Mega Panel', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'panel_offset',
			array(
				'label'       => __( 'Distance From Menu', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'description' => __( 'The gap is hover-safe: the panel stays open while the mouse crosses it.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .imagint-mega:not(.is-mobile) .imagint-mega__panel' => 'padding-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'panel_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .imagint-mega__panel-inner',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'panel_border',
				'selector' => '{{WRAPPER}} .imagint-mega__panel-inner',
			)
		);

		$this->add_responsive_control(
			'panel_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-mega__panel-inner' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .imagint-mega__panel-inner',
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-mega__panel-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Mobile drawer
		 * =================================================== */
		$this->start_controls_section(
			'style_drawer',
			array(
				'label'     => __( 'Off-canvas Drawer', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'toggle_color',
			array(
				'label'     => __( 'Menu Button Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'toggle_size',
			array(
				'label'     => __( 'Menu Button Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 14, 'max' => 60 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__toggle' => '--imagint-mega-toggle-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'      => 'drawer_bg',
				'types'     => array( 'classic', 'gradient' ),
				'selector'  => '{{WRAPPER}} .imagint-mega__drawer',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'drawer_padding',
			array(
				'label'      => __( 'Drawer Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-mega.is-mobile .imagint-mega__drawer' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'drawer_divider',
			array(
				'label'     => __( 'Divider Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega.is-mobile .imagint-mega__item' => 'border-bottom-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'close_color',
			array(
				'label'     => __( 'Close Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__close' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Overlay Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(0,0,0,0.5)',
				'selectors' => array(
					'{{WRAPPER}} .imagint-mega__overlay' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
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

	/** True when $url points at the page being shown. */
	private function is_current_url( $url ) {
		global $wp;

		if ( '' === $url || '#' === $url[0] ) {
			return false;
		}

		$current = isset( $wp->request ) ? home_url( '/' . $wp->request ) : home_url( '/' );

		return untrailingslashit( strtok( $url, '?#' ) ) === untrailingslashit( $current );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = ! empty( $settings['items'] ) ? $settings['items'] : array();
		$is_edit  = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( empty( $items ) ) {
			if ( $is_edit ) {
				echo '<div class="imagint-mega-notice">' . esc_html__( 'Mega Menu: add at least one item in the widget settings.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$trigger   = 'click' === $settings['trigger'] ? 'click' : 'hover';
		$delay     = isset( $settings['hover_delay'] ) && '' !== $settings['hover_delay'] ? absint( $settings['hover_delay'] ) : 80;
		$def_width = in_array( $settings['panel_width_default'], array( 'nav', 'full', 'custom' ), true ) ? $settings['panel_width_default'] : 'nav';
		$anim      = in_array( $settings['panel_animation'], array( 'fade', 'slide', 'none' ), true ) ? $settings['panel_animation'] : 'slide';
		$side      = 'right' === $settings['drawer_side'] ? 'right' : 'left';
		$indicator = 'yes' === $settings['show_indicator'];
		$bp_set    = $settings['breakpoint'];

		if ( 'always' === $bp_set ) {
			$bp = 'always';
		} elseif ( 'none' === $bp_set ) {
			$bp = 'none';
		} else {
			$bp = (string) $this->get_breakpoint_px( 'mobile' === $bp_set ? 'mobile' : 'tablet' );
		}

		$uid      = 'imagint-mega-' . $this->get_id();
		$drawer   = $uid . '-drawer';
		$toggle_t = isset( $settings['toggle_text'] ) ? trim( (string) $settings['toggle_text'] ) : '';

		$classes = array(
			'imagint-mega',
			'imagint-mega--anim-' . $anim,
			'imagint-mega--side-' . $side,
		);

		echo '<nav class="' . esc_attr( implode( ' ', $classes ) ) . '"'
			. ' aria-label="' . esc_attr__( 'Main menu', 'elementor-addon' ) . '"'
			. ' data-widget-id="' . esc_attr( $this->get_id() ) . '"'
			. ' data-trigger="' . esc_attr( $trigger ) . '"'
			. ' data-delay="' . esc_attr( $delay ) . '"'
			. ' data-breakpoint="' . esc_attr( $bp ) . '"'
			. ' data-close-on-link="' . esc_attr( 'yes' === $settings['close_on_link'] ? 'yes' : 'no' ) . '"'
			. ' data-close-on-overlay="' . esc_attr( 'yes' === $settings['close_on_overlay'] ? 'yes' : 'no' ) . '">';

		if ( 'none' !== $bp ) {
			$tg_icon = $this->get_icon_html( isset( $settings['toggle_icon'] ) ? $settings['toggle_icon'] : array() );

			echo '<button type="button" class="imagint-mega__toggle" aria-expanded="false" aria-controls="' . esc_attr( $drawer ) . '" aria-label="' . esc_attr( '' !== $toggle_t ? $toggle_t : __( 'Menu', 'elementor-addon' ) ) . '">';
			if ( '' !== $tg_icon ) {
				echo '<span class="imagint-mega__toggle-icon" aria-hidden="true">' . $tg_icon . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo '<span class="imagint-mega__bars" aria-hidden="true"><span></span><span></span><span></span></span>';
			}
			if ( '' !== $toggle_t ) {
				echo '<span class="imagint-mega__toggle-text">' . esc_html( $toggle_t ) . '</span>';
			}
			echo '</button>';
			echo '<div class="imagint-mega__overlay" aria-hidden="true"></div>';
		}

		echo '<div class="imagint-mega__drawer" id="' . esc_attr( $drawer ) . '">';

		if ( 'none' !== $bp ) {
			$close_html = $this->get_icon_html( isset( $settings['close_icon'] ) ? $settings['close_icon'] : array() );
			echo '<div class="imagint-mega__drawer-head"><button type="button" class="imagint-mega__close" aria-label="' . esc_attr__( 'Close menu', 'elementor-addon' ) . '">';
			if ( '' !== $close_html ) {
				echo '<span aria-hidden="true">' . $close_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo '<svg viewBox="0 0 14 14" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M2 2l10 10M12 2L2 12"/></svg>';
			}
			echo '</button></div>';
		}

		echo '<ul class="imagint-mega__list">';

		foreach ( $items as $index => $item ) {
			$title    = isset( $item['title'] ) ? $item['title'] : '';
			$url      = ! empty( $item['link']['url'] ) ? $item['link']['url'] : '';
			$has_tpl  = isset( $item['content_type'] ) && 'template' === $item['content_type'] && ! empty( $item['template_id'] );
			$width    = ( ! empty( $item['panel_width'] ) && in_array( $item['panel_width'], array( 'nav', 'full', 'custom' ), true ) ) ? $item['panel_width'] : $def_width;
			$li_class = 'imagint-mega__item elementor-repeater-item-' . $item['_id'];
			$panel_id = $uid . '-panel-' . $index;

			if ( $has_tpl ) {
				$li_class .= ' has-panel';
			}
			if ( $this->is_current_url( (string) $url ) ) {
				$li_class .= ' is-current';
			}

			$link_key = 'link_' . $index;
			$this->add_render_attribute( $link_key, 'class', 'imagint-mega__link' );
			if ( ! empty( $item['link']['url'] ) ) {
				$this->add_link_attributes( $link_key, $item['link'] );
			} else {
				$this->add_render_attribute( $link_key, 'href', '#' );
			}

			echo '<li class="' . esc_attr( $li_class ) . '" data-panel-width="' . esc_attr( $width ) . '">';
			echo '<div class="imagint-mega__row">';
			echo '<a ' . $this->get_render_attribute_string( $link_key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

			$icon_html = $this->get_icon_html( isset( $item['icon'] ) ? $item['icon'] : array() );
			if ( '' !== $icon_html ) {
				echo '<span class="imagint-mega__item-icon">' . $icon_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '<span class="imagint-mega__item-text">' . esc_html( $title ) . '</span>';
			echo '</a>';

			if ( $has_tpl ) {
				echo '<button type="button" class="imagint-mega__sub-toggle' . ( $indicator ? '' : ' is-hidden-indicator' ) . '" aria-expanded="false" aria-controls="' . esc_attr( $panel_id ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: menu item title */ __( 'Toggle panel: %s', 'elementor-addon' ), wp_strip_all_tags( (string) $title ) ) ) . '">';
				echo '<svg class="imagint-mega__chevron" viewBox="0 0 12 12" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 4.2l4 4 4-4"/></svg>';
				echo '</button>';
			}

			echo '</div>';

			if ( $has_tpl ) {
				echo '<div class="imagint-mega__panel" id="' . esc_attr( $panel_id ) . '" role="region" aria-label="' . esc_attr( wp_strip_all_tags( (string) $title ) ) . '">';
				echo '<div class="imagint-mega__panel-inner">';
				$this->render_template_content( $item['template_id'] );
				echo '</div></div>';
			}

			echo '</li>';
		}

		echo '</ul>';
		echo '</div>'; // drawer.
		echo '</nav>';

		// Without JavaScript keep the menu visible instead of the hidden state.
		echo '<noscript><style>.elementor-element-' . esc_attr( $this->get_id() ) . ' .imagint-mega{visibility:visible!important}</style></noscript>';
	}
}
