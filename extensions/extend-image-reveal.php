<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Image Reveal
 *
 * Adds Advanced > Image Reveal to widgets and containers: the images inside open
 * with a mask or a coloured curtain when they scroll into view.
 *
 * Switches add classes (prefix_class) and controls set CSS variables;
 * assets/image-reveal does the rest.
 */
class Imagint_Extend_Image_Reveal {

	const HANDLE = 'imagint-image-reveal';

	public function __construct() {
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'maybe_enqueue' ) );
	}

	public function enqueue_assets() {
		wp_enqueue_style( self::HANDLE, Assets_Loader::url( 'assets/image-reveal/image-reveal.css' ), array(), Assets_Loader::version( 'assets/image-reveal/image-reveal.css' ) );
		wp_enqueue_script( self::HANDLE, Assets_Loader::url( 'assets/image-reveal/image-reveal.js' ), array(), Assets_Loader::version( 'assets/image-reveal/image-reveal.js' ), true );
	}

	public function maybe_enqueue( $element ) {
		if ( 'yes' === $element->get_settings( 'imagint_irv_enable' ) ) {
			$this->enqueue_assets();
		}
	}

	public function register_container_controls( $element, $section_id ) {
		if ( in_array( $element->get_name(), array( 'container', 'section', 'column' ), true ) && in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			$this->register_controls( $element, $section_id );
		}
	}

	public function register_controls( $element, $args ) {
		if ( ! empty( $element->get_controls( 'imagint_irv_enable' ) ) ) {
			return;
		}
		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_irv_enable' => 'yes' );

		$element->start_controls_section( 'imagint_irv_section', array( 'label' => __( 'Image Reveal', 'elementor-addon' ), 'tab' => $manager::TAB_ADVANCED ) );
		$element->add_control(
			'imagint_irv_enable',
			array(
				'label'        => __( 'Reveal Images On Scroll', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'default'      => '',
				'prefix_class' => 'imagint-irv-',
				'description'  => __( 'Works on the images inside this element (not background images).', 'elementor-addon' ),
			)
		);
		$element->add_control(
			'imagint_irv_style',
			array(
				'label'        => __( 'Style', 'elementor-addon' ),
				'type'         => $manager::SELECT,
				'default'      => 'right',
				'options'      => array(
					'right'   => __( 'Wipe to the right', 'elementor-addon' ),
					'left'    => __( 'Wipe to the left', 'elementor-addon' ),
					'up'      => __( 'Wipe up', 'elementor-addon' ),
					'down'    => __( 'Wipe down', 'elementor-addon' ),
					'open-x'  => __( 'Open from the middle (sideways)', 'elementor-addon' ),
					'open-y'  => __( 'Open from the middle (up and down)', 'elementor-addon' ),
					'circle'  => __( 'Circle', 'elementor-addon' ),
					'curtain' => __( 'Colour curtain that opens', 'elementor-addon' ),
					'sweep'   => __( 'Colour block sweeps across', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-irv-style-',
				'condition'    => $on,
			)
		);
		$element->add_control(
			'imagint_irv_color',
			array(
				'label'     => __( 'Curtain Color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}}' => '--irv-color: {{VALUE}};' ),
				'condition' => array( 'imagint_irv_enable' => 'yes', 'imagint_irv_style' => array( 'curtain', 'sweep' ) ),
			)
		);
		foreach ( array(
			// id => label, min, max, step, default, CSS.
			'duration' => array( __( 'Duration (s)', 'elementor-addon' ), 0.3, 3, 0.1, 1.1, '--irv-dur: {{SIZE}}s;' ),
			'delay'    => array( __( 'Delay (s)', 'elementor-addon' ), 0, 3, 0.1, 0, '--irv-delay: {{SIZE}}s;' ),
		) as $id => $c ) {
			$element->add_control(
				'imagint_irv_' . $id,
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
		$element->add_control( 'imagint_irv_zoom', array( 'label' => __( 'Zoom Out While Opening', 'elementor-addon' ), 'type' => $manager::SWITCHER, 'default' => 'yes', 'prefix_class' => 'imagint-irv-zoom-', 'condition' => $on ) );
		$element->add_control( 'imagint_irv_replay', array( 'label' => __( 'Play Again Each Time', 'elementor-addon' ), 'type' => $manager::SWITCHER, 'default' => '', 'prefix_class' => 'imagint-irv-replay-', 'condition' => $on ) );
		$element->end_controls_section();
	}
}

new Imagint_Extend_Image_Reveal();
