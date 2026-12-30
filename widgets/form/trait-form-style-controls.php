<?php
/**
 * Form widget controls: Style tab.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

trait Imagint_Form_Style_Controls {

	private function register_style_controls() {
		/* =====================================================
		 * STYLE: Layout
		 * =================================================== */
		$this->start_controls_section(
			'style_layout',
			array(
				'label' => __( 'Form', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'col_gap',
			array(
				'label'     => __( 'Column Gap', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'   => array( 'size' => 16, 'unit' => 'px' ),
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-form-col-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'row_gap',
			array(
				'label'     => __( 'Row Gap', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'   => array( 'size' => 18, 'unit' => 'px' ),
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-form-row-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Labels
		 * =================================================== */
		$this->start_controls_section(
			'style_labels',
			array(
				'label'     => __( 'Labels', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_labels' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typo',
				'selector' => '{{WRAPPER}} .imagint-form__label, {{WRAPPER}} .imagint-form__legend',
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__label, {{WRAPPER}} .imagint-form__legend' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'required_color',
			array(
				'label'     => __( 'Required Mark Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__req' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'label_gap',
			array(
				'label'     => __( 'Space Below Label', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__label, {{WRAPPER}} .imagint-form__legend' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Inputs
		 * =================================================== */
		$this->start_controls_section(
			'style_inputs',
			array(
				'label' => __( 'Fields', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'input_typo',
				'selector' => '{{WRAPPER}} .imagint-form__input, {{WRAPPER}} .imagint-form__option, {{WRAPPER}} .imagint-form__cc-btn',
			)
		);

		$this->add_control(
			'input_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__input, {{WRAPPER}} .imagint-form__option, {{WRAPPER}} .imagint-form__cc-btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'placeholder_color',
			array(
				'label'     => __( 'Placeholder Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__input::placeholder' => 'color: {{VALUE}}; opacity: 1;',
				),
			)
		);

		$this->add_control(
			'input_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__input, {{WRAPPER}} .imagint-form__cc-btn' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'input_border',
				'selector' => '{{WRAPPER}} .imagint-form__input, {{WRAPPER}} .imagint-form__cc-btn',
			)
		);

		$this->add_responsive_control(
			'input_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-form__input, {{WRAPPER}} .imagint-form__cc-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'input_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-form__input, {{WRAPPER}} .imagint-form__cc-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'input_shadow',
				'selector' => '{{WRAPPER}} .imagint-form__input, {{WRAPPER}} .imagint-form__cc-btn',
			)
		);

		$this->add_control(
			'hover_border_color',
			array(
				'label'     => __( 'Hover Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__input:hover, {{WRAPPER}} .imagint-form__cc-btn:hover' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'textarea_height',
			array(
				'label'      => __( 'Textarea Min Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 60, 'max' => 500 ),
					'em' => array( 'min' => 4, 'max' => 30 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} textarea.imagint-form__input' => 'min-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'options_gap',
			array(
				'label'     => __( 'Space Between Options', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__options' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'focus_heading',
			array(
				'label'     => __( 'Focus', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'focus_border_color',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__input:focus, {{WRAPPER}} .imagint-form__cc-btn:focus' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'focus_shadow',
				'selector' => '{{WRAPPER}} .imagint-form__input:focus, {{WRAPPER}} .imagint-form__cc-btn:focus',
			)
		);

		$this->add_control(
			'check_color',
			array(
				'label'     => __( 'Checkbox / Radio Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__option input' => 'accent-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Special fields (rating, range, signature, image choice, country / phone)
		 * =================================================== */
		$this->start_controls_section(
			'style_special',
			array(
				'label' => __( 'Special Fields', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'special_accent',
			array(
				'label'       => __( 'Accent Color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Filled stars, slider handle, chosen picture and highlighted country.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .imagint-form' => '--imagint-form-accent: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'rating_off',
			array(
				'label'     => __( 'Empty Star Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-rating-off: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'rating_size',
			array(
				'label'     => __( 'Star Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 14, 'max' => 64 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-form__star svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'sign_ink',
			array(
				'label'       => __( 'Signature Ink', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Also the ink of the picture that is sent. It is drawn on white.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .imagint-form' => '--imagint-sign-ink: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'sign_border',
				'selector' => '{{WRAPPER}} .imagint-form__sign',
			)
		);

		$this->add_responsive_control(
			'choice_radius',
			array(
				'label'     => __( 'Picture Corner Radius', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-form__image-card' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: File upload
		 * =================================================== */
		$this->start_controls_section(
			'style_dropzone',
			array(
				'label' => __( 'File Upload', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'dz_border',
				'selector' => '{{WRAPPER}} .imagint-form__dropzone',
			)
		);

		$this->add_control(
			'dz_border_hover',
			array(
				'label'     => __( 'Hover / Drag Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__dropzone:hover, {{WRAPPER}} .imagint-form__dropzone:focus-within, {{WRAPPER}} .imagint-form__dropzone.is-dragover' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dz_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__dropzone' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'dz_bg_hover',
			array(
				'label'     => __( 'Hover / Drag Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__dropzone:hover, {{WRAPPER}} .imagint-form__dropzone.is-dragover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'dz_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-form__dropzone' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'dz_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-form__dropzone' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'dz_icon_size',
			array(
				'label'     => __( 'Icon Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 16, 'max' => 120 ) ),
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__dropzone-icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'dz_icon_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__dropzone-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'dz_title_typo',
				'label'     => __( 'Title Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .imagint-form__dropzone-title',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'dz_title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__dropzone-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'dz_hint_typo',
				'label'    => __( 'File Types Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-form__dropzone-hint',
			)
		);

		$this->add_control(
			'dz_hint_color',
			array(
				'label'     => __( 'File Types Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__dropzone-hint' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'dz_list_color',
			array(
				'label'     => __( 'Chosen Files Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__filelist' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Help text
		 * =================================================== */
		$this->start_controls_section(
			'style_help',
			array(
				'label' => __( 'Help Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'help_typo',
				'selector' => '{{WRAPPER}} .imagint-form__help',
			)
		);

		$this->add_control(
			'help_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__help' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'help_gap',
			array(
				'label'     => __( 'Space Above', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-form__help' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Multi-step progress and step heading
		 * =================================================== */
		$this->start_controls_section(
			'style_multistep',
			array(
				'label'     => __( 'Multi-Step Progress', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'ms_enable' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'ms_gap',
			array(
				'label'     => __( 'Space Below Progress', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ms_accent',
			array(
				'label'     => __( 'Active / Fill Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-accent: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ms_on_accent',
			array(
				'label'     => __( 'Text On Active Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-on-accent: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ms_done',
			array(
				'label'     => __( 'Completed Step Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-done: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ms_track',
			array(
				'label'     => __( 'Track / Inactive Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-track: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ms_idle_text',
			array(
				'label'     => __( 'Inactive Number Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-idle-text: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ms_bar_heading',
			array(
				'label'     => __( 'Progress Bar', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'ms_bar_h',
			array(
				'label'     => __( 'Bar Height', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 2, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-bar-h: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ms_radius',
			array(
				'label'     => __( 'Bar Corner Radius', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ms_stepper_heading',
			array(
				'label'     => __( 'Numbered Steps', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'ms_dot',
			array(
				'label'     => __( 'Circle Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 20, 'max' => 80 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-dot: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'ms_label_active',
			array(
				'label'     => __( 'Active Label Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form' => '--imagint-ms-label-active: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ms_label_typo',
				'selector' => '{{WRAPPER}} .imagint-form__stepper-label',
			)
		);

		$this->add_control(
			'ms_label_color',
			array(
				'label'     => __( 'Inactive Label Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__stepper-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ms_count_heading',
			array(
				'label'     => __( 'Counter / Percentage', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ms_count_typo',
				'selector' => '{{WRAPPER}} .imagint-form__progress-meta',
			)
		);

		$this->add_control(
			'ms_count_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__progress-meta' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'ms_head_heading',
			array(
				'label'     => __( 'Step Title', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ms_title_typo',
				'selector' => '{{WRAPPER}} .imagint-form__step-title',
			)
		);

		$this->add_control(
			'ms_title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__step-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ms_desc_typo',
				'selector' => '{{WRAPPER}} .imagint-form__step-desc',
			)
		);

		$this->add_control(
			'ms_desc_color',
			array(
				'label'     => __( 'Description Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__step-desc' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Back button
		 * =================================================== */
		$this->start_controls_section(
			'style_back',
			array(
				'label'     => __( 'Back Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'ms_enable'    => 'yes',
					'ms_prev_show' => 'yes',
				),
			)
		);

		$this->start_controls_tabs( 'back_tabs' );

		$this->start_controls_tab( 'back_tab_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'back_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form .imagint-form__actions button.imagint-form__prev' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'back_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form .imagint-form__actions button.imagint-form__prev' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'back_border',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form .imagint-form__actions button.imagint-form__prev' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'back_tab_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'back_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form .imagint-form__actions button.imagint-form__prev:hover, {{WRAPPER}} .imagint-form .imagint-form__actions button.imagint-form__prev:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'back_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form .imagint-form__actions button.imagint-form__prev:hover, {{WRAPPER}} .imagint-form .imagint-form__actions button.imagint-form__prev:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'back_border_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form .imagint-form__actions button.imagint-form__prev:hover, {{WRAPPER}} .imagint-form .imagint-form__actions button.imagint-form__prev:focus-visible' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Button
		 * =================================================== */
		$this->start_controls_section(
			'style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typo',
				'selector' => '{{WRAPPER}} .imagint-form__submit',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_tab_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__submit' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__submit' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow',
				'selector' => '{{WRAPPER}} .imagint-form__submit',
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_tab_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__submit:hover, {{WRAPPER}} .imagint-form__submit:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__submit:hover, {{WRAPPER}} .imagint-form__submit:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_border_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__submit:hover, {{WRAPPER}} .imagint-form__submit:focus-visible' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow_hover',
				'selector' => '{{WRAPPER}} .imagint-form__submit:hover, {{WRAPPER}} .imagint-form__submit:focus-visible',
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'button_icon_size',
			array(
				'label'     => __( 'Icon Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 8, 'max' => 48 ) ),
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .imagint-form__submit-icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'button_icon[value]!' => '' ),
			)
		);

		$this->add_responsive_control(
			'button_icon_gap',
			array(
				'label'     => __( 'Icon Gap', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-form__submit' => 'gap: {{SIZE}}{{UNIT}};' ),
				'condition' => array( 'button_icon[value]!' => '' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} .imagint-form__submit',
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
					'{{WRAPPER}} .imagint-form__submit' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
					'{{WRAPPER}} .imagint-form__submit' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Messages
		 * =================================================== */
		$this->start_controls_section(
			'style_messages',
			array(
				'label' => __( 'Messages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'message_typo',
				'selector' => '{{WRAPPER}} .imagint-form__message, {{WRAPPER}} .imagint-form__error',
			)
		);

		$this->add_control(
			'success_color',
			array(
				'label'     => __( 'Success Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__message.is-success' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'success_bg',
			array(
				'label'     => __( 'Success Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__message.is-success' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'error_color',
			array(
				'label'     => __( 'Error Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__message.is-error, {{WRAPPER}} .imagint-form__error' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'error_bg',
			array(
				'label'     => __( 'Error Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-form__message.is-error' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'error_border',
			array(
				'label'     => __( 'Invalid Field Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__field.has-error .imagint-form__input' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'message_padding',
			array(
				'label'      => __( 'Message Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .imagint-form__message' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'message_radius',
			array(
				'label'     => __( 'Message Border Radius', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-form__message' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}
}
