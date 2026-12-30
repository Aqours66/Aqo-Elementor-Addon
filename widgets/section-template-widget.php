<?php
/**
 * Section Template Widget
 *
 * Shows a reusable Section: a block you design once in Imagint Addons >
 * Templates (type "Section") and then place wherever you like. Edit the section
 * and every place that shows it changes. The same section can be shown with the
 * [imagint_section id="123"] shortcode.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Section_Template_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_section_template';
	}

	public function get_title() {
		return __( 'Section Template', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-section';
	}

	public function get_keywords() {
		return array( 'section', 'template', 'reusable', 'global', 'block', 'saved', 'shortcode' );
	}

	/** Published Section templates, id => title. */
	private function section_options() {
		$options = array( '' => __( '— Select a section —', 'elementor-addon' ) );
		if ( class_exists( 'Imagint_Theme_Builder' ) ) {
			foreach ( Imagint_Theme_Builder::get_sections() as $id => $title ) {
				$options[ (string) $id ] = $title;
			}
		}
		return $options;
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Section', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'section_id',
			array(
				'label'       => __( 'Choose a section', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => $this->section_options(),
				'description' => __( 'Only published sections are listed. A new section appears after you reload the editor.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'section_hint',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: 1: opening link tag, 2: closing link tag */
					esc_html__( 'No sections yet? %1$sCreate one%2$s: choose the type "Section" and design it with Elementor.', 'elementor-addon' ),
					'<a href="' . esc_url( admin_url( 'post-new.php?post_type=imagint_template&imagint_type=section' ) ) . '" target="_blank" rel="noopener">',
					'</a>'
				),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'style_section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'box_width',
			array(
				'label' => __( 'Max Width', 'elementor-addon' ),
				'type'  => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', '%' ),
				'range' => array( 'px' => array( 'min' => 0, 'max' => 600 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-section' => 'max-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'box_align',
			array(
				'label' => __( 'Position', 'elementor-addon' ),
				'type'  => Controls_Manager::CHOOSE,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section' => '{{VALUE}}',
				),
				'options' => array(
					'left' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right' => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array( 'left' => 'margin-left: 0; margin-right: auto;', 'center' => 'margin-left: auto; margin-right: auto;', 'right' => 'margin-left: auto; margin-right: 0;' ),
			)
		);

		$this->add_responsive_control(
			'box_min_height',
			array(
				'label' => __( 'Min Height', 'elementor-addon' ),
				'type'  => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', '%' ),
				'range' => array( 'px' => array( 'min' => 0, 'max' => 600 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-section' => 'min-height: {{SIZE}}{{UNIT}}; display: flex; flex-direction: column;',
					'{{WRAPPER}} .imagint-section > .elementor' => 'width: 100%;',
				),
			)
		);

		$this->add_responsive_control(
			'box_valign',
			array(
				'label' => __( 'Vertical Position', 'elementor-addon' ),
				'type'  => Controls_Manager::CHOOSE,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section' => '{{VALUE}}',
				),
				'options' => array(
					'top' => array( 'title' => __( 'Top', 'elementor-addon' ), 'icon' => 'eicon-v-align-top' ),
					'middle' => array( 'title' => __( 'Middle', 'elementor-addon' ), 'icon' => 'eicon-v-align-middle' ),
					'bottom' => array( 'title' => __( 'Bottom', 'elementor-addon' ), 'icon' => 'eicon-v-align-bottom' ),
				),
				'selectors_dictionary' => array( 'top' => 'justify-content: flex-start;', 'middle' => 'justify-content: center;', 'bottom' => 'justify-content: flex-end;' ),
			)
		);

		$this->add_responsive_control(
			'row_gap',
			array(
				'label' => __( 'Space Between Rows', 'elementor-addon' ),
				'type'  => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', '%' ),
				'range' => array( 'px' => array( 'min' => 0, 'max' => 600 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-section > .elementor' => 'display: flex; flex-direction: column; gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'style_section_box',
			array(
				'label' => __( 'Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Background::get_type(),
			array(
				'name'     => 'box_background',
				'selector' => '{{WRAPPER}} .imagint-section',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .imagint-section',
			)
		);

		$this->add_responsive_control(
			'box_radius',
			array(
				'label' => __( 'Corner Radius', 'elementor-addon' ),
				'type'  => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-section' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .imagint-section',
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label' => __( 'Padding', 'elementor-addon' ),
				'type'  => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-section' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'box_margin',
			array(
				'label' => __( 'Margin', 'elementor-addon' ),
				'type'  => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-section' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'style_section_text',
			array(
				'label' => __( 'Text (This Placement Only)', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'text_hint',
			array(
				'type' => Controls_Manager::RAW_HTML,
				'raw'  => esc_html__( 'These replace the section’s own styles here only. Leave empty to keep its design.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_responsive_control(
			'text_align',
			array(
				'label' => __( 'Alignment', 'elementor-addon' ),
				'type'  => Controls_Manager::CHOOSE,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section, {{WRAPPER}} .imagint-section .elementor-widget' => 'text-align: {{VALUE}};',
				),
				'options' => array(
					'left' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right' => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'sec_heading_typography',
				'selector' => '{{WRAPPER}} .imagint-section .elementor-widget .elementor-heading-title, {{WRAPPER}} .imagint-section .elementor-widget h1, {{WRAPPER}} .imagint-section .elementor-widget h2, {{WRAPPER}} .imagint-section .elementor-widget h3, {{WRAPPER}} .imagint-section .elementor-widget h4, {{WRAPPER}} .imagint-section .elementor-widget h5, {{WRAPPER}} .imagint-section .elementor-widget h6',
				'label'    => __( 'Heading Typography', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'sec_heading_color',
			array(
				'label' => __( 'Heading Color', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section .elementor-widget .elementor-heading-title, {{WRAPPER}} .imagint-section .elementor-widget h1, {{WRAPPER}} .imagint-section .elementor-widget h2, {{WRAPPER}} .imagint-section .elementor-widget h3, {{WRAPPER}} .imagint-section .elementor-widget h4, {{WRAPPER}} .imagint-section .elementor-widget h5, {{WRAPPER}} .imagint-section .elementor-widget h6' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'sec_text_typography',
				'selector' => '{{WRAPPER}} .imagint-section .elementor-widget-text-editor, {{WRAPPER}} .imagint-section .elementor-widget p, {{WRAPPER}} .imagint-section .elementor-widget li',
				'label'    => __( 'Body Typography', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'sec_text_color',
			array(
				'label' => __( 'Body Color', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section .elementor-widget-text-editor, {{WRAPPER}} .imagint-section .elementor-widget p, {{WRAPPER}} .imagint-section .elementor-widget li' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sec_link_color',
			array(
				'label' => __( 'Link Color', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section .elementor-widget a:not(.elementor-button)' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sec_link_hover',
			array(
				'label' => __( 'Link Color (Hover)', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section .elementor-widget a:not(.elementor-button):hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'style_section_button',
			array(
				'label' => __( 'Buttons (This Placement Only)', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'sec_btn_typography',
				'selector' => '{{WRAPPER}} .imagint-section .elementor-widget .elementor-button',
			)
		);

		$this->add_control(
			'sec_btn_color',
			array(
				'label' => __( 'Text Color', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section .elementor-widget .elementor-button, {{WRAPPER}} .imagint-section .elementor-widget .elementor-button svg' => 'color: {{VALUE}}; fill: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sec_btn_bg',
			array(
				'label' => __( 'Background', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section .elementor-widget .elementor-button' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sec_btn_color_hover',
			array(
				'label' => __( 'Text Color (Hover)', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section .elementor-widget .elementor-button:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sec_btn_bg_hover',
			array(
				'label' => __( 'Background (Hover)', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-section .elementor-widget .elementor-button:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'sec_btn_radius',
			array(
				'label' => __( 'Corner Radius', 'elementor-addon' ),
				'type'  => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-section .elementor-widget .elementor-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	private function is_editing() {
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	/** A dashed note, only for people who can edit (never for visitors). */
	private function note( $text ) {
		if ( ! $this->is_editing() && ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		echo '<div class="imagint-section-note" style="padding:12px 14px;border:1px dashed #9ca3af;border-radius:8px;font-size:13px;color:#6b7280;">'
			. esc_html( $text )
			. '</div>';
	}

	protected function render() {
		$s  = $this->get_settings_for_display();
		$id = isset( $s['section_id'] ) ? absint( $s['section_id'] ) : 0;

		if ( ! class_exists( 'Imagint_Theme_Builder' ) ) {
			return;
		}

		if ( ! $id ) {
			$this->note( __( 'Section Template: choose a section in the widget settings.', 'elementor-addon' ) );
			return;
		}

		$html = Imagint_Theme_Builder::render_section( $id );
		if ( '' === $html ) {
			$this->note( __( 'Section Template: this section is not published, is empty, or contains itself, so nothing is shown.', 'elementor-addon' ) );
			return;
		}

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output, already escaped by the widgets.

		if ( $this->is_editing() ) {
			printf(
				'<p class="imagint-section-edit" style="margin:6px 0 0;font-size:12px;"><a href="%1$s" target="_blank" rel="noopener">%2$s</a></p>',
				esc_url( admin_url( 'post.php?post=' . $id . '&action=elementor' ) ),
				esc_html__( 'Edit this section', 'elementor-addon' )
			);
		}
	}
}
