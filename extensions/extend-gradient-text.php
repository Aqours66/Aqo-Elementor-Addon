<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Gradient Text
 *
 * Adds Advanced > Gradient Text to widgets and containers: the text is filled
 * with a two or three colour gradient, which can also move. CSS only, so it
 * previews live in the editor.
 */
class Imagint_Extend_Gradient_Text {

	const STYLE = 'imagint-gradient-text-style';

	public function __construct() {
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'maybe_enqueue' ) );
	}

	public function register_assets() {
		if ( ! wp_style_is( self::STYLE, 'registered' ) ) {
			wp_register_style( self::STYLE, Assets_Loader::url( 'assets/gradient-text/gradient-text.css' ), array(), Assets_Loader::version( 'assets/gradient-text/gradient-text.css' ) );
		}
	}

	public function enqueue_assets() {
		$this->register_assets();
		wp_enqueue_style( self::STYLE );
	}

	public function maybe_enqueue( $element ) {
		if ( 'yes' === $element->get_settings( 'imagint_gt_enable' ) ) {
			$this->enqueue_assets();
		}
	}

	public function register_container_controls( $element, $section_id ) {
		if ( 'container' === $element->get_name() && in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			$this->register_controls( $element, $section_id );
		}
	}

	public function register_controls( $element, $args ) {
		if ( ! empty( $element->get_controls( 'imagint_gt_enable' ) ) ) {
			return;
		}
		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_gt_enable' => 'yes' );
		$moving  = array( 'imagint_gt_enable' => 'yes', 'imagint_gt_animate' => 'yes' );

		$element->start_controls_section( 'imagint_gt_section', array( 'label' => __( 'Gradient Text', 'elementor-addon' ), 'tab' => $manager::TAB_ADVANCED ) );
		$element->add_control(
			'imagint_gt_enable',
			array(
				'label'        => __( 'Enable Gradient Text', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'default'      => '',
				'prefix_class' => 'imagint-gt-',
			)
		);
		$element->add_control(
			'imagint_gt_target',
			array(
				'label'        => __( 'Apply To', 'elementor-addon' ),
				'type'         => $manager::SELECT,
				'default'      => 'all',
				'options'      => array(
					'all'      => __( 'Headings, titles and text', 'elementor-addon' ),
					'headings' => __( 'Headings and titles only', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-gt-on-',
				'condition'    => $on,
			)
		);
		foreach ( array(
			// id => label, default, CSS value.
			'c1' => array( __( 'First Colour', 'elementor-addon' ), '#7C3AED', '--imagint-gt-c1: {{VALUE}};' ),
			// The trailing comma lets the gradient skip this colour when it is empty.
			'c2' => array( __( 'Middle Colour (optional)', 'elementor-addon' ), '', '--imagint-gt-mid: {{VALUE}},;' ),
			'c3' => array( __( 'Last Colour', 'elementor-addon' ), '#06B6D4', '--imagint-gt-c2: {{VALUE}};' ),
		) as $id => $c ) {
			$element->add_control(
				'imagint_gt_' . $id,
				array(
					'label'     => $c[0],
					'type'      => $manager::COLOR,
					'default'   => $c[1],
					'selectors' => array( '{{WRAPPER}}' => $c[2] ),
					'condition' => $on,
				)
			);
		}
		$element->add_control(
			'imagint_gt_angle',
			array(
				'label'     => __( 'Angle (degrees)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 360 ) ),
				'default'   => array( 'size' => 90 ),
				'selectors' => array( '{{WRAPPER}}' => '--imagint-gt-angle: {{SIZE}}deg;' ),
				'condition' => array( 'imagint_gt_enable' => 'yes', 'imagint_gt_animate!' => 'yes' ),
			)
		);
		$element->add_control(
			'imagint_gt_animate',
			array(
				'label'        => __( 'Animate', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'default'      => '',
				'prefix_class' => 'imagint-gt-move-',
				'condition'    => $on,
			)
		);
		$element->add_control(
			'imagint_gt_duration',
			array(
				'label'     => __( 'One Loop (seconds)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 20, 'step' => 0.5 ) ),
				'default'   => array( 'size' => 5 ),
				'selectors' => array( '{{WRAPPER}}' => '--imagint-gt-time: {{SIZE}}s;' ),
				'condition' => $moving,
			)
		);
		$element->add_control(
			'imagint_gt_direction',
			array(
				'label'     => __( 'Direction', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'normal',
				'options'   => array(
					'normal'  => __( 'Right', 'elementor-addon' ),
					'reverse' => __( 'Left', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}}' => '--imagint-gt-dir: {{VALUE}};' ),
				'condition' => $moving,
			)
		);
		$element->end_controls_section();
	}
}

new Imagint_Extend_Gradient_Text();
