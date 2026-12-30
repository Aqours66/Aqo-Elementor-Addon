<?php
/**
 * Off-Canvas Widget
 *
 * A button (or hamburger) that opens a panel sliding in from any side of the
 * screen. The panel shows an Elementor template or its own content. It can
 * also be opened from any other element: give the panel an ID and point a
 * link at "#that-id", or set a CSS selector, or call ImagintOffCanvas.open().
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/includes/trait-own-animation.php';

class Elementor_Off_Canvas_Widget extends Imagint_Base_Widget {

	use Imagint_Own_Animation;

	public function get_name() {
		return 'imagint_off_canvas';
	}

	public function get_title() {
		return __( 'Off-Canvas', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-sidebar';
	}

	public function get_keywords() {
		return array( 'off canvas', 'offcanvas', 'drawer', 'side panel', 'slide', 'menu', 'hamburger', 'sidebar', 'push' );
	}

	public function get_script_depends() {
		return array( 'off-canvas-script' );
	}

	public function get_style_depends() {
		return array( 'off-canvas-style' );
	}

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
		 * CONTENT: Trigger
		 * =================================================== */
		$this->start_controls_section(
			'section_trigger',
			array(
				'label' => __( 'Open Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'trigger_type',
			array(
				'label'   => __( 'Button Type', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'button',
				'options' => array(
					'button'    => __( 'Text button', 'elementor-addon' ),
					'hamburger' => __( 'Hamburger icon', 'elementor-addon' ),
					'none'      => __( 'No button (open from elsewhere)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'trigger_text',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Open Menu', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'trigger_type' => 'button' ),
			)
		);

		$this->add_control(
			'trigger_icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'For the hamburger type, leave empty to use the default three bars.', 'elementor-addon' ),
				'condition'   => array( 'trigger_type!' => 'none' ),
			)
		);

		$this->add_control(
			'trigger_icon_pos',
			array(
				'label'     => __( 'Icon Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'before',
				'options'   => array(
					'before' => __( 'Before text', 'elementor-addon' ),
					'after'  => __( 'After text', 'elementor-addon' ),
				),
				'condition' => array( 'trigger_type' => 'button' ),
			)
		);

		$this->add_control(
			'trigger_label',
			array(
				'label'       => __( 'Accessible Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Open menu', 'elementor-addon' ),
				'description' => __( 'Read by screen readers. Also the label of the panel.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_responsive_control(
			'trigger_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-oc__trigger-wrap' => 'justify-content: {{VALUE}};',
				),
				'condition' => array( 'trigger_type!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Panel content
		 * =================================================== */
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Panel Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'content_source',
			array(
				'label'   => __( 'Content', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'template',
				'options' => array(
					'template' => __( 'Elementor Template', 'elementor-addon' ),
					'editor'   => __( 'Text Editor', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'template_id',
			array(
				'label'       => __( 'Template', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $this->get_template_options(),
				'default'     => '',
				'label_block' => true,
				'description' => __( 'Build the panel in Elementor (Templates > Saved Templates) and pick it here. A menu, a form, a cart, anything.', 'elementor-addon' ),
				'condition'   => array( 'content_source' => 'template' ),
			)
		);

		$this->add_control(
			'editor_content',
			array(
				'label'     => __( 'Content', 'elementor-addon' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => '<p>' . __( 'Panel content goes here.', 'elementor-addon' ) . '</p>',
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'content_source' => 'editor' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Panel behaviour
		 * =================================================== */
		$this->start_controls_section(
			'section_panel',
			array(
				'label' => __( 'Panel Settings', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'position',
			array(
				'label'   => __( 'Slide In From', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'right',
				'options' => array(
					'left'   => __( 'Left', 'elementor-addon' ),
					'right'  => __( 'Right', 'elementor-addon' ),
					'top'    => __( 'Top', 'elementor-addon' ),
					'bottom' => __( 'Bottom', 'elementor-addon' ),
				),
			)
		);

		$this->add_responsive_control(
			'panel_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw', '%' ),
				'range'      => array(
					'px' => array( 'min' => 240, 'max' => 900 ),
					'vw' => array( 'min' => 20, 'max' => 100 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
				),
				'default'    => array( 'size' => 400, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-oc__panel' => '--imagint-oc-w: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'position' => array( 'left', 'right' ) ),
			)
		);

		$this->add_responsive_control(
			'panel_height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 120, 'max' => 900 ),
					'vh' => array( 'min' => 10, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-oc__panel' => '--imagint-oc-h: {{SIZE}}{{UNIT}};',
				),
				'description' => __( 'Leave empty to fit the content.', 'elementor-addon' ),
				'condition'  => array( 'position' => array( 'top', 'bottom' ) ),
			)
		);

		$this->add_control(
			'animation',
			array(
				'label'   => __( 'Animation', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slide',
				'options' => array(
					'slide' => __( 'Slide', 'elementor-addon' ),
					'fade'  => __( 'Fade', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'panel_id',
			array(
				'label'       => __( 'Panel ID', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'main-menu',
				'description' => __( 'Letters, numbers and dashes. Any link or button set to #main-menu (use the ID you type here) opens this panel, so you can use your own header button.', 'elementor-addon' ),
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'open_selector',
			array(
				'label'       => __( 'Also Open From CSS Selector', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '.open-panel, #my-button',
				'description' => __( 'Optional. Clicking any element that matches opens the panel.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'close_selector',
			array(
				'label'       => __( 'Also Close From CSS Selector', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '.close-panel',
				'description' => __( 'Optional. Use your own widget as the close button: give it this CSS class and put it inside the panel template. You can then switch the built-in close button off.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_overlay',
			array(
				'label'        => __( 'Overlay', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'close_overlay',
			array(
				'label'        => __( 'Close When Clicking The Overlay', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_overlay' => 'yes' ),
			)
		);

		$this->add_control(
			'close_esc',
			array(
				'label'        => __( 'Close With The Esc Key', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'swipe_close',
			array(
				'label'        => __( 'Close With A Swipe (Touch Screens)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Swipe the panel back toward the side it came from. Content that can still scroll that way, sliders and carousels keep their own swipe. To protect anything else, add the custom attribute data-imagint-no-swipe to it (Advanced > Attributes).', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'close_on_link',
			array(
				'label'        => __( 'Close After Clicking A Link', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'lock_scroll',
			array(
				'label'        => __( 'Lock Page Scroll While Open', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_close',
			array(
				'label'        => __( 'Close Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'close_pos',
			array(
				'label'     => __( 'Close Button Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'right' => __( 'Top right', 'elementor-addon' ),
					'left'  => __( 'Top left', 'elementor-addon' ),
				),
				'condition' => array( 'show_close' => 'yes' ),
			)
		);

		$this->add_control(
			'close_icon',
			array(
				'label'     => __( 'Close Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'condition' => array( 'show_close' => 'yes' ),
			)
		);

		$this->add_control(
			'close_text',
			array(
				'label'     => __( 'Close Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'show_close' => 'yes' ),
			)
		);

		$this->add_control(
			'editor_open',
			array(
				'label'        => __( 'Keep Open In The Editor', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Only affects this editor, to help you style the panel. Turn it off before you finish: the panel then covers the page while you edit.', 'elementor-addon' ),
				'separator'    => 'before',
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Button
		 * =================================================== */
		$this->start_controls_section(
			'style_trigger',
			array(
				'label'     => __( 'Open Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'trigger_type!' => 'none' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'trigger_typo',
				'selector'  => '{{WRAPPER}} .imagint-oc__trigger',
				'condition' => array( 'trigger_type' => 'button' ),
			)
		);

		$this->add_responsive_control(
			'trigger_icon_size',
			array(
				'label'     => __( 'Icon / Bars Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 10, 'max' => 64 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-oc__trigger' => '--imagint-oc-icon: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'trigger_gap',
			array(
				'label'     => __( 'Space Between Icon And Text', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-oc__trigger' => 'gap: {{SIZE}}{{UNIT}};',
				),
				'condition' => array( 'trigger_type' => 'button' ),
			)
		);

		$this->start_controls_tabs( 'trigger_tabs' );

		$this->start_controls_tab( 'trigger_tab_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'trigger_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-oc__trigger' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'trigger_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-oc__trigger' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'trigger_tab_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'trigger_color_hover',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-oc__trigger:hover, {{WRAPPER}} .imagint-oc__trigger:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'trigger_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-oc__trigger:hover, {{WRAPPER}} .imagint-oc__trigger:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'trigger_border_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-oc__trigger:hover, {{WRAPPER}} .imagint-oc__trigger:focus-visible' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'trigger_border',
				'selector'  => '{{WRAPPER}} .imagint-oc__trigger',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'trigger_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-oc__trigger' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'trigger_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-oc__trigger' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
				'label' => __( 'Panel', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'panel_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .imagint-oc__panel',
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-oc__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'panel_border',
				'selector' => '{{WRAPPER}} .imagint-oc__panel',
			)
		);

		$this->add_responsive_control(
			'panel_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-oc__panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .imagint-oc__panel',
			)
		);

		$this->add_control(
			'panel_text_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-oc__panel' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'overlay_heading',
			array(
				'label'     => __( 'Overlay', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'show_overlay' => 'yes' ),
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Overlay Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(0,0,0,0.5)',
				'selectors' => array( '{{WRAPPER}} .imagint-oc__overlay' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'show_overlay' => 'yes' ),
			)
		);

		$this->add_control(
			'overlay_blur',
			array(
				'label'     => __( 'Overlay Blur (px)', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-oc__overlay' => '-webkit-backdrop-filter: blur({{SIZE}}px); backdrop-filter: blur({{SIZE}}px);',
				),
				'condition' => array( 'show_overlay' => 'yes' ),
			)
		);

		$this->add_control(
			'duration',
			array(
				'label'     => __( 'Animation Speed (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 2000,
				'default'   => 350,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-oc__panel, {{WRAPPER}} .imagint-oc__overlay' => '--imagint-oc-speed: {{VALUE}}ms;',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Close button
		 * =================================================== */
		$this->start_controls_section(
			'style_close',
			array(
				'label'     => __( 'Close Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_close' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'close_size',
			array(
				'label'     => __( 'Icon Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 10, 'max' => 48 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-oc__close' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'close_text_typography',
				'label'    => __( 'Text Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-oc__close-text',
			)
		);

		$this->add_control(
			'close_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-oc__close' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'close_color_hover',
			array(
				'label'     => __( 'Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-oc__close:hover, {{WRAPPER}} .imagint-oc__close:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'close_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-oc__close' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'close_offset',
			array(
				'label'     => __( 'Distance From Corner', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-oc__close' => 'top: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-oc--close-right .imagint-oc__close' => 'right: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-oc--close-left .imagint-oc__close' => 'left: {{SIZE}}{{UNIT}};',
				),
			)
		);

		// Each side on its own. They come after Distance From Corner, so they win over it.
		foreach (
			array(
				'close_top'    => array( __( 'Top', 'elementor-addon' ), 'top: {{SIZE}}{{UNIT}}; bottom: auto;' ),
				'close_bottom' => array( __( 'Bottom', 'elementor-addon' ), 'bottom: {{SIZE}}{{UNIT}}; top: auto;' ),
				'close_left'   => array( __( 'Left', 'elementor-addon' ), 'left: {{SIZE}}{{UNIT}}; right: auto;' ),
				'close_right'  => array( __( 'Right', 'elementor-addon' ), 'right: {{SIZE}}{{UNIT}}; left: auto;' ),
			) as $key => $side
		) {
			$this->add_responsive_control(
				$key,
				array(
					'label'      => $side[0],
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px', '%', 'vh', 'vw' ),
					'range'      => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
					'selectors'  => array( '{{WRAPPER}} .imagint-oc .imagint-oc__close' => $side[1] ),
				)
			);
		}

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

	protected function render() {
		$settings = $this->get_settings_for_display();
		$is_edit  = \Elementor\Plugin::$instance->editor->is_edit_mode();

		$type      = in_array( $settings['trigger_type'], array( 'button', 'hamburger', 'none' ), true ) ? $settings['trigger_type'] : 'button';
		$position  = in_array( $settings['position'], array( 'left', 'right', 'top', 'bottom' ), true ) ? $settings['position'] : 'right';
		$anim      = 'fade' === $settings['animation'] ? 'fade' : 'slide';
		$close_pos = 'left' === $settings['close_pos'] ? 'left' : 'right';
		$overlay   = 'yes' === $settings['show_overlay'];

		$panel_id = isset( $settings['panel_id'] ) ? sanitize_title( ltrim( (string) $settings['panel_id'], '#' ) ) : '';
		if ( '' === $panel_id ) {
			$panel_id = 'imagint-oc-' . $this->get_id();
		}

		$label = isset( $settings['trigger_label'] ) ? trim( (string) $settings['trigger_label'] ) : '';
		if ( '' === $label ) {
			$label = __( 'Open menu', 'elementor-addon' );
		}

		$classes = array(
			'imagint-oc',
			'imagint-oc--pos-' . $position,
			'imagint-oc--anim-' . $anim,
			'imagint-oc--close-' . $close_pos,
		);
		if ( ! $overlay ) {
			$classes[] = 'imagint-oc--no-overlay';
		}

		$selector = isset( $settings['open_selector'] ) ? trim( wp_strip_all_tags( (string) $settings['open_selector'] ) ) : '';

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"'
			. ' data-widget-id="' . esc_attr( $this->get_id() ) . '"'
			. ' data-panel-id="' . esc_attr( $panel_id ) . '"'
			. ' data-selector="' . esc_attr( $selector ) . '"'
			. ' data-close-selector="' . esc_attr( isset( $settings['close_selector'] ) ? trim( wp_strip_all_tags( (string) $settings['close_selector'] ) ) : '' ) . '"'
			. ' data-esc="' . esc_attr( 'yes' === $settings['close_esc'] ? 'yes' : 'no' ) . '"'
			. ' data-overlay-close="' . esc_attr( $overlay && 'yes' === $settings['close_overlay'] ? 'yes' : 'no' ) . '"'
			. ' data-link-close="' . esc_attr( 'yes' === $settings['close_on_link'] ? 'yes' : 'no' ) . '"'
			. ' data-lock="' . esc_attr( 'yes' === $settings['lock_scroll'] ? 'yes' : 'no' ) . '"'
			. ' data-swipe="' . esc_attr( ! isset( $settings['swipe_close'] ) || 'yes' === $settings['swipe_close'] ? 'yes' : 'no' ) . '"'
			. ' data-editor-open="' . esc_attr( $is_edit && 'yes' === $settings['editor_open'] ? 'yes' : 'no' ) . '">';

		if ( 'none' !== $type ) {
			$icon_html = $this->get_icon_html( isset( $settings['trigger_icon'] ) ? $settings['trigger_icon'] : array() );
			$text      = isset( $settings['trigger_text'] ) ? trim( (string) $settings['trigger_text'] ) : '';
			$icon_pos  = 'after' === $settings['trigger_icon_pos'] ? 'after' : 'before';

			echo '<div class="imagint-oc__trigger-wrap">';
			echo '<button type="button" class="imagint-oc__trigger imagint-oc__trigger--' . esc_attr( $type ) . '" aria-haspopup="dialog" aria-expanded="false" aria-controls="' . esc_attr( $panel_id ) . '" aria-label="' . esc_attr( $label ) . '">';

			if ( 'hamburger' === $type ) {
				if ( '' !== $icon_html ) {
					echo '<span class="imagint-oc__icon" aria-hidden="true">' . $icon_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				} else {
					echo '<span class="imagint-oc__bars" aria-hidden="true"><span></span><span></span><span></span></span>';
				}
			} else {
				if ( '' !== $icon_html && 'before' === $icon_pos ) {
					echo '<span class="imagint-oc__icon" aria-hidden="true">' . $icon_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				if ( '' !== $text ) {
					echo '<span class="imagint-oc__text">' . esc_html( $text ) . '</span>';
				}
				if ( '' !== $icon_html && 'after' === $icon_pos ) {
					echo '<span class="imagint-oc__icon" aria-hidden="true">' . $icon_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
			}

			echo '</button>';
			echo '</div>';
		}

		if ( $overlay ) {
			echo '<div class="imagint-oc__overlay" aria-hidden="true"></div>';
		}

		echo '<div class="imagint-oc__panel" id="' . esc_attr( $panel_id ) . '" role="dialog" aria-modal="true" aria-label="' . esc_attr( $label ) . '" tabindex="-1">';

		if ( 'yes' === $settings['show_close'] ) {
			$close_html = $this->get_icon_html( isset( $settings['close_icon'] ) ? $settings['close_icon'] : array() );
			$close_text = isset( $settings['close_text'] ) ? trim( $settings['close_text'] ) : '';
			// The visible text names the button; without it the label "Close" does.
			echo '<button type="button" class="imagint-oc__close' . ( '' !== $close_text ? ' imagint-oc__close--text"' : '" aria-label="' . esc_attr__( 'Close', 'elementor-addon' ) . '"' ) . '>';
			if ( '' !== $close_html ) {
				echo '<span aria-hidden="true">' . $close_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo '<svg viewBox="0 0 14 14" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M2 2l10 10M12 2L2 12"/></svg>';
			}
			if ( '' !== $close_text ) {
				echo '<span class="imagint-oc__close-text">' . esc_html( $close_text ) . '</span>';
			}
			echo '</button>';
		}

		echo '<div class="imagint-oc__content">';
		if ( 'editor' === $settings['content_source'] ) {
			echo $this->parse_text_editor( $settings['editor_content'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor filters this field.
		} elseif ( ! empty( $settings['template_id'] ) ) {
			$this->render_template_content( $settings['template_id'] );
		} elseif ( $is_edit ) {
			echo '<p class="imagint-oc-notice">' . esc_html__( 'Off-Canvas: choose a template or switch to Text Editor in the widget settings.', 'elementor-addon' ) . '</p>';
		}
		echo '</div>';

		echo '</div>'; // panel.
		echo '</div>'; // root.
	}
}
