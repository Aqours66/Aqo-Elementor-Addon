<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Mouse Parallax
 *
 * Adds Advanced > Mouse Parallax. On a container, the elements directly inside
 * it move by different amounts as the mouse moves. Each widget or container can
 * set its own depth.
 *
 * This class only prints data-* attributes; assets/mouse-parallax does the rest.
 * Mouse only. Off for reduced motion and inside the editor.
 */
class Imagint_Extend_Mouse_Parallax {

	const SCRIPT = 'imagint-mouse-parallax-script';

	public function __construct() {
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/frontend/before_render', array( $this, 'before_render' ) );
	}

	public function register_assets() {
		if ( ! wp_script_is( self::SCRIPT, 'registered' ) ) {
			wp_register_script( self::SCRIPT, Assets_Loader::url( 'assets/mouse-parallax/mouse-parallax.js' ), array(), Assets_Loader::version( 'assets/mouse-parallax/mouse-parallax.js' ), true );
		}
	}

	public function register_container_controls( $element, $section_id ) {
		if ( 'container' === $element->get_name() && in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			$this->register_controls( $element, $section_id );
		}
	}

	public function register_controls( $element, $args ) {
		if ( ! empty( $element->get_controls( 'imagint_mp_depth' ) ) ) {
			return;
		}
		$manager = \Elementor\Controls_Manager::class;

		$element->start_controls_section( 'imagint_mp_section', array( 'label' => __( 'Mouse Parallax', 'elementor-addon' ), 'tab' => $manager::TAB_ADVANCED ) );

		if ( 'container' === $element->get_name() ) {
			$on = array( 'imagint_mp_enable' => 'yes' );
			$element->add_control(
				'imagint_mp_enable',
				array(
					'label'       => __( 'Move The Layers Inside', 'elementor-addon' ),
					'type'        => $manager::SWITCHER,
					'default'     => '',
					'description' => __( 'Everything directly inside this container moves with the mouse, each by its own depth. Check it on the live page, not in the editor.', 'elementor-addon' ),
				)
			);
			foreach ( array(
				// id => label, min, max, default.
				'strength' => array( __( 'Furthest Movement (px)', 'elementor-addon' ), 5, 150, 30 ),
				'speed'    => array( __( 'Smoothness', 'elementor-addon' ), 1, 10, 5 ),
			) as $id => $c ) {
				$element->add_control(
					'imagint_mp_' . $id,
					array(
						'label'     => $c[0],
						'type'      => $manager::SLIDER,
						'range'     => array( 'px' => array( 'min' => $c[1], 'max' => $c[2] ) ),
						'default'   => array( 'size' => $c[3] ),
						'condition' => $on,
					)
				);
			}
			$element->add_control(
				'imagint_mp_axis',
				array(
					'label'     => __( 'Direction', 'elementor-addon' ),
					'type'      => $manager::SELECT,
					'default'   => 'both',
					'options'   => array(
						'both' => __( 'Sideways and up/down', 'elementor-addon' ),
						'x'    => __( 'Sideways only', 'elementor-addon' ),
						'y'    => __( 'Up/down only', 'elementor-addon' ),
					),
					'condition' => $on,
				)
			);
			$element->add_control(
				'imagint_mp_area',
				array(
					'label'     => __( 'Follow The Mouse', 'elementor-addon' ),
					'type'      => $manager::SELECT,
					'default'   => 'container',
					'options'   => array(
						'container' => __( 'Only over this container', 'elementor-addon' ),
						'window'    => __( 'Anywhere on the page', 'elementor-addon' ),
					),
					'condition' => $on,
				)
			);
		}

		$element->add_control(
			'imagint_mp_depth',
			array(
				'label'       => __( 'Depth As A Layer', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => -10,
				'max'         => 10,
				'step'        => 1,
				'separator'   => 'before',
				'description' => __( 'Used when the parent container has Mouse Parallax on. 10 moves the most with the mouse, -10 the most against it, 0 stays still. Empty: set from its position (later layers move more).', 'elementor-addon' ),
			)
		);
		$element->end_controls_section();
	}

	public function before_render( $element ) {
		$s     = $element->get_settings_for_display();
		$attrs = array();

		if ( isset( $s['imagint_mp_depth'] ) && is_numeric( $s['imagint_mp_depth'] ) ) {
			$attrs['data-imagint-mp-depth'] = (string) max( -10, min( 10, (float) $s['imagint_mp_depth'] ) );
		}

		if ( 'container' === $element->get_name() && ! empty( $s['imagint_mp_enable'] ) ) {
			$this->register_assets();
			wp_enqueue_script( self::SCRIPT );

			$strength = isset( $s['imagint_mp_strength']['size'] ) && is_numeric( $s['imagint_mp_strength']['size'] ) ? (int) $s['imagint_mp_strength']['size'] : 30;
			$speed    = isset( $s['imagint_mp_speed']['size'] ) && is_numeric( $s['imagint_mp_speed']['size'] ) ? (int) $s['imagint_mp_speed']['size'] : 5;
			$axis     = isset( $s['imagint_mp_axis'] ) && in_array( $s['imagint_mp_axis'], array( 'x', 'y' ), true ) ? $s['imagint_mp_axis'] : 'both';

			$attrs['data-imagint-mp']          = (string) max( 5, min( 150, $strength ) );
			$attrs['data-imagint-mp-speed']    = (string) max( 1, min( 10, $speed ) );
			$attrs['data-imagint-mp-axis']     = $axis;
			$attrs['data-imagint-mp-area']     = isset( $s['imagint_mp_area'] ) && 'window' === $s['imagint_mp_area'] ? 'window' : 'container';
		}

		if ( $attrs ) {
			$element->add_render_attribute( '_wrapper', $attrs );
		}
	}
}

new Imagint_Extend_Mouse_Parallax();
