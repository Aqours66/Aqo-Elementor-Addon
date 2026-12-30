<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Grain Overlay
 *
 * Adds Advanced > Grain Overlay to widgets and containers: a fine noise texture
 * over the background (or over everything), so gradients look less flat.
 *
 * The switch adds a class (prefix_class) and the sliders set CSS variables, so it
 * previews live in the editor. assets/grain/grain.js only adds the texture layer.
 */
class Imagint_Extend_Grain {

	const HANDLE = 'imagint-grain';

	public function __construct() {
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'maybe_enqueue' ) );
	}

	public function enqueue_assets() {
		wp_enqueue_style( self::HANDLE, Assets_Loader::url( 'assets/grain/grain.css' ), array(), Assets_Loader::version( 'assets/grain/grain.css' ) );
		wp_enqueue_script( self::HANDLE, Assets_Loader::url( 'assets/grain/grain.js' ), array(), Assets_Loader::version( 'assets/grain/grain.js' ), true );
	}

	public function maybe_enqueue( $element ) {
		if ( 'yes' === $element->get_settings( 'imagint_grain_enable' ) ) {
			$this->enqueue_assets();
		}
	}

	public function register_container_controls( $element, $section_id ) {
		if ( in_array( $element->get_name(), array( 'container', 'section', 'column' ), true ) && in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			$this->register_controls( $element, $section_id );
		}
	}

	public function register_controls( $element, $args ) {
		if ( ! empty( $element->get_controls( 'imagint_grain_enable' ) ) ) {
			return;
		}
		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_grain_enable' => 'yes' );

		$element->start_controls_section( 'imagint_grain_section', array( 'label' => __( 'Grain Overlay', 'elementor-addon' ), 'tab' => $manager::TAB_ADVANCED ) );
		$element->add_control(
			'imagint_grain_enable',
			array(
				'label'        => __( 'Enable Grain', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'default'      => '',
				'prefix_class' => 'imagint-grain-',
			)
		);
		foreach ( array(
			// id => label, min, max, step, default, CSS.
			'strength' => array( __( 'Strength (%)', 'elementor-addon' ), 5, 100, 1, 35, '--imagint-grain-strength: calc({{SIZE}} / 100);' ),
			'size'     => array( __( 'Grain Size (tile, px)', 'elementor-addon' ), 80, 500, 10, 180, '--imagint-grain-size: {{SIZE}}px;' ),
		) as $id => $c ) {
			$element->add_control(
				'imagint_grain_' . $id,
				array(
					'label'     => $c[0],
					'type'      => $manager::SLIDER,
					'range'     => array( 'px' => array( 'min' => $c[1], 'max' => $c[2], 'step' => $c[3] ) ),
					'default'   => array( 'size' => $c[4] ),
					'selectors' => array( '{{WRAPPER}}' => $c[5] ),
					'condition' => $on,
				)
			);
		}
		$element->add_control(
			'imagint_grain_blend',
			array(
				'label'     => __( 'Blend', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'overlay',
				'options'   => array(
					'overlay'    => __( 'Overlay (best on colours)', 'elementor-addon' ),
					'soft-light' => __( 'Soft light (subtle)', 'elementor-addon' ),
					'multiply'   => __( 'Multiply (for light backgrounds)', 'elementor-addon' ),
					'screen'     => __( 'Screen (for dark backgrounds)', 'elementor-addon' ),
					'normal'     => __( 'Normal', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}}' => '--imagint-grain-blend: {{VALUE}};' ),
				'condition' => $on,
			)
		);
		$element->add_control(
			'imagint_grain_layer',
			array(
				'label'        => __( 'Grain Position', 'elementor-addon' ),
				'type'         => $manager::SELECT,
				'default'      => 'under',
				'options'      => array(
					'under' => __( 'Behind the content (background only)', 'elementor-addon' ),
					'over'  => __( 'Over everything, including text and images', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-grain-',
				'description'  => __( 'If a drop-down menu inside gets hidden behind the next section, choose Over everything.', 'elementor-addon' ),
				'condition'    => $on,
			)
		);
		$element->end_controls_section();
	}
}

new Imagint_Extend_Grain();
