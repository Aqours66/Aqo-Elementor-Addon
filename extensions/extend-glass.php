<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Glass & Gradient Border
 *
 * Adds an Advanced > Glass & Gradient Border section to widgets and containers:
 *  - Glassmorphism: translucent background, backdrop blur, soft border and shadow.
 *  - Gradient border: a gradient ring around the element that follows the
 *    border radius, with optional flowing animation and "hover only" mode.
 *
 * Tip: leave Elementor's own Background empty on the same element when using
 * the glass background, and set the glass border to none when using the
 * gradient border (otherwise you get two borders).
 */
class Imagint_Extend_Glass {

	const HANDLE = 'imagint-glass';

	public function __construct() {
		// Widgets.
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );

		// Containers.
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );

		// Stylesheet (glass variables + gradient border).
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_style' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'maybe_enqueue_style' ) );
	}

	public function register_assets() {
		if ( wp_style_is( self::HANDLE, 'registered' ) ) {
			return;
		}

		wp_register_style( self::HANDLE, Assets_Loader::url( 'assets/glass/glass.css' ), array(), Assets_Loader::version( 'assets/glass/glass.css' ) );
	}

	public function enqueue_style() {
		$this->register_assets();
		wp_enqueue_style( self::HANDLE );
	}

	public function maybe_enqueue_style( $element ) {
		if ( 'yes' === $element->get_settings( 'imagint_glass_enable' ) || 'yes' === $element->get_settings( 'imagint_gborder_enable' ) ) {
			$this->enqueue_style();
		}
	}

	public function register_container_controls( $element, $section_id ) {
		if ( 'container' !== $element->get_name() ) {
			return;
		}
		if ( ! in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			return;
		}

		$this->register_controls( $element, $section_id );
	}

	public function register_controls( $element, $args ) {
		// Register only once per element.
		if ( ! empty( $element->get_controls( 'imagint_glass_enable' ) ) ) {
			return;
		}

		$manager = \Elementor\Controls_Manager::class;

		$glass_on   = array( 'imagint_glass_enable' => 'yes' );
		$gborder_on = array( 'imagint_gborder_enable' => 'yes' );
		$g          = '{{WRAPPER}}.imagint-glass-yes';
		$ring       = '{{WRAPPER}}.imagint-gborder-yes::after';

		$either = array(
			'relation' => 'or',
			'terms'    => array(
				array( 'name' => 'imagint_glass_enable', 'operator' => '==', 'value' => 'yes' ),
				array( 'name' => 'imagint_gborder_enable', 'operator' => '==', 'value' => 'yes' ),
			),
		);

		$element->start_controls_section(
			'imagint_glass_section',
			array(
				'label' => __( 'Glass & Gradient Border', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		/* ---------------------------------------------------------------
		 * Glassmorphism
		 * ------------------------------------------------------------- */
		$element->add_control(
			'imagint_glass_enable',
			array(
				'label'        => __( 'Glass Effect', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-glass-',
			)
		);

		$element->add_control(
			'imagint_glass_bg',
			array(
				'label'       => __( 'Glass Color', 'elementor-addon' ),
				'type'        => $manager::COLOR,
				'default'     => 'rgba(255,255,255,0.15)',
				'description' => __( 'Use a transparent color. Leave the Background section above empty on this element.', 'elementor-addon' ),
				'condition'   => $glass_on,
				'selectors'   => array(
					$g => 'background-color: {{VALUE}};',
				),
			)
		);

		$element->add_responsive_control(
			'imagint_glass_blur',
			array(
				'label'       => __( 'Blur', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'     => array( 'unit' => 'px', 'size' => 12 ),
				'description' => __( 'Set a lower blur on mobile for better performance.', 'elementor-addon' ),
				'condition'   => $glass_on,
				'selectors'   => array(
					$g => '--imagint-blur: {{SIZE}}px;',
				),
			)
		);

		$element->add_control(
			'imagint_glass_saturate',
			array(
				'label'      => __( 'Saturation (%)', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 50, 'max' => 250 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 130 ),
				'condition'  => $glass_on,
				'selectors'  => array(
					$g => '--imagint-sat: {{SIZE}}%;',
				),
			)
		);

		$element->add_control(
			'imagint_glass_bg_hover',
			array(
				'label'       => __( 'Hover Glass Color', 'elementor-addon' ),
				'type'        => $manager::COLOR,
				'description' => __( 'Optional. Changes the glass color smoothly on hover.', 'elementor-addon' ),
				'condition'   => $glass_on,
				'selectors'   => array(
					$g . ':hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$element->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'           => 'imagint_glass_border',
				'selector'       => $g,
				'condition'      => $glass_on,
				'fields_options' => array(
					'border' => array( 'default' => 'solid' ),
					'width'  => array(
						'default' => array(
							'top'      => '1',
							'right'    => '1',
							'bottom'   => '1',
							'left'     => '1',
							'isLinked' => true,
						),
					),
					'color'  => array( 'default' => 'rgba(255,255,255,0.35)' ),
				),
			)
		);

		$element->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'           => 'imagint_glass_shadow',
				'selector'       => $g,
				'condition'      => $glass_on,
				'fields_options' => array(
					'box_shadow_type' => array( 'default' => 'yes' ),
					'box_shadow'      => array(
						'default' => array(
							'horizontal' => 0,
							'vertical'   => 8,
							'blur'       => 32,
							'spread'     => 0,
							'color'      => 'rgba(0,0,0,0.12)',
						),
					),
				),
			)
		);

		/* ---------------------------------------------------------------
		 * Gradient border
		 * ------------------------------------------------------------- */
		$element->add_control(
			'imagint_gborder_hr',
			array(
				'type' => $manager::DIVIDER,
			)
		);

		$element->add_control(
			'imagint_gborder_enable',
			array(
				'label'        => __( 'Gradient Border', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-gborder-',
			)
		);

		$element->add_group_control(
			\Elementor\Group_Control_Background::get_type(),
			array(
				'name'           => 'imagint_gborder_bg',
				'label'          => __( 'Border Gradient', 'elementor-addon' ),
				'types'          => array( 'gradient' ),
				'selector'       => $ring,
				'condition'      => $gborder_on,
				'fields_options' => array(
					'background'     => array( 'default' => 'gradient' ),
					'color'          => array( 'default' => '#7c3aed' ),
					'color_b'        => array( 'default' => '#06b6d4' ),
					'gradient_angle' => array(
						'default' => array( 'unit' => 'deg', 'size' => 135 ),
					),
				),
			)
		);

		$element->add_control(
			'imagint_gborder_width',
			array(
				'label'      => __( 'Border Width', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 20 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 2 ),
				'condition'  => $gborder_on,
				'selectors'  => array(
					$ring => 'padding: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$element->add_control(
			'imagint_gborder_anim',
			array(
				'label'        => __( 'Animate Gradient', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-gborder-anim-',
				'condition'    => $gborder_on,
			)
		);

		$element->add_control(
			'imagint_gborder_speed',
			array(
				'label'      => __( 'Animation Duration (s)', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 20, 'step' => 0.5 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 6 ),
				'condition'  => array(
					'imagint_gborder_enable' => 'yes',
					'imagint_gborder_anim'   => 'yes',
				),
				'selectors'  => array(
					'{{WRAPPER}}.imagint-gborder-anim-yes::after' => 'animation-duration: {{SIZE}}s;',
				),
			)
		);

		$element->add_control(
			'imagint_gborder_hover',
			array(
				'label'        => __( 'Show on Hover Only', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-gborder-hover-',
				'condition'    => $gborder_on,
			)
		);

		/* ---------------------------------------------------------------
		 * Shared shape
		 * ------------------------------------------------------------- */
		$element->add_control(
			'imagint_glass_shape_hr',
			array(
				'type'       => $manager::DIVIDER,
				'conditions' => $either,
			)
		);

		$element->add_responsive_control(
			'imagint_glass_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => $manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem' ),
				'default'    => array(
					'top'      => '16',
					'right'    => '16',
					'bottom'   => '16',
					'left'     => '16',
					'unit'     => 'px',
					'isLinked' => true,
				),
				'conditions' => $either,
				'selectors'  => array(
					'{{WRAPPER}}' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$element->add_control(
			'imagint_glass_clip',
			array(
				'label'        => __( 'Clip Content to Radius', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'hidden',
				'default'      => '',
				'conditions'   => $either,
				'selectors'    => array(
					'{{WRAPPER}}' => 'overflow: {{VALUE}};',
				),
			)
		);

		$element->end_controls_section();
	}
}

new Imagint_Extend_Glass();
