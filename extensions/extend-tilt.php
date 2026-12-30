<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint 3D Tilt Hover
 *
 * Adds Advanced > 3D Tilt Hover to widgets and containers: the element tips
 * toward the mouse pointer while it is over it. (The "Tilt" in Magic Scroll is
 * a scroll animation; this one follows the pointer.)
 *
 * This class only prints data-* attributes; assets/tilt/tilt.js does the rest.
 * Mouse, plus optionally the motion sensor on phones. Off for reduced motion and
 * inside the editor.
 */
class Imagint_Extend_Tilt {

	const SCRIPT_HANDLE = 'imagint-tilt-script';

	public function __construct() {
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'before_render' ) );
	}

	public function register_assets() {
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			wp_register_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/tilt/tilt.js' ), array(), Assets_Loader::version( 'assets/tilt/tilt.js' ), true );
		}
	}

	public function enqueue_assets() {
		$this->register_assets();
		wp_enqueue_script( self::SCRIPT_HANDLE );
	}

	public function register_container_controls( $element, $section_id ) {
		if ( 'container' === $element->get_name() && in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			$this->register_controls( $element, $section_id );
		}
	}

	public function register_controls( $element, $args ) {
		if ( ! empty( $element->get_controls( 'imagint_tilt_enable' ) ) ) {
			return;
		}
		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_tilt_enable' => 'yes' );

		$element->start_controls_section( 'imagint_tilt_section', array( 'label' => __( '3D Tilt Hover', 'elementor-addon' ), 'tab' => $manager::TAB_ADVANCED ) );
		$element->add_control(
			'imagint_tilt_enable',
			array(
				'label'       => __( 'Enable 3D Tilt', 'elementor-addon' ),
				'type'        => $manager::SWITCHER,
				'default'     => '',
				'description' => __( 'Tips toward the mouse pointer. Check it on the live page, not in the editor.', 'elementor-addon' ),
			)
		);
		foreach ( array(
			// id => label, min, max, step, default.
			'max'         => array( __( 'Max Tilt (degrees)', 'elementor-addon' ), 1, 35, 1, 12 ),
			'perspective' => array( __( 'Perspective (lower = stronger)', 'elementor-addon' ), 300, 2000, 50, 900 ),
			'scale'       => array( __( 'Zoom On Hover (%)', 'elementor-addon' ), 100, 120, 1, 103 ),
			'speed'       => array( __( 'Smoothness', 'elementor-addon' ), 1, 10, 1, 4 ),
			'depth'       => array( __( 'Lift Content (px)', 'elementor-addon' ), 0, 80, 5, 0 ),
		) as $id => $c ) {
			$element->add_control(
				'imagint_tilt_' . $id,
				array(
					'label'     => $c[0],
					'type'      => $manager::SLIDER,
					'range'     => array( 'px' => array( 'min' => $c[1], 'max' => $c[2], 'step' => $c[3] ) ),
					'default'   => array( 'size' => $c[4] ),
					'condition' => $on,
				)
			);
		}
		$element->add_control( 'imagint_tilt_reverse', array( 'label' => __( 'Tilt Away From Pointer', 'elementor-addon' ), 'type' => $manager::SWITCHER, 'default' => '', 'condition' => $on ) );
		$element->add_control( 'imagint_tilt_glare', array( 'label' => __( 'Glare', 'elementor-addon' ), 'type' => $manager::SWITCHER, 'default' => '', 'condition' => $on ) );
		$element->add_control(
			'imagint_tilt_glare_opacity',
			array(
				'label'     => __( 'Glare Strength (%)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 5, 'max' => 80 ) ),
				'default'   => array( 'size' => 25 ),
				'condition' => array( 'imagint_tilt_enable' => 'yes', 'imagint_tilt_glare' => 'yes' ),
			)
		);
		$element->add_control(
			'imagint_tilt_gyro',
			array(
				'label'       => __( 'Gyroscope Tilt On Phones', 'elementor-addon' ),
				'type'        => $manager::SWITCHER,
				'default'     => '',
				'separator'   => 'before',
				'description' => __( 'The element follows how the phone is held. Needs HTTPS. iPhones and iPads first show a button, because Apple asks the visitor for permission.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);
		$element->add_control(
			'imagint_tilt_gyro_label',
			array(
				'label'       => __( 'iPhone Button Text', 'elementor-addon' ),
				'type'        => $manager::TEXT,
				'default'     => __( 'Enable motion effect', 'elementor-addon' ),
				'description' => __( 'One button per page: the first tilt element with the gyroscope on sets the text.', 'elementor-addon' ),
				'condition'   => array( 'imagint_tilt_enable' => 'yes', 'imagint_tilt_gyro' => 'yes' ),
			)
		);
		$element->end_controls_section();
	}

	public function before_render( $element ) {
		if ( 'yes' !== $element->get_settings( 'imagint_tilt_enable' ) ) {
			return;
		}
		$s = $element->get_settings_for_display();
		$this->enqueue_assets();

		$attrs = array( 'data-imagint-tilt' => '1' );
		foreach ( array(
			'max'           => array( 1, 35, 12 ),
			'perspective'   => array( 300, 2000, 900 ),
			'scale'         => array( 100, 120, 103 ),
			'speed'         => array( 1, 10, 4 ),
			'depth'         => array( 0, 80, 0 ),
			'glare_opacity' => array( 5, 80, 25 ),
		) as $id => $r ) {
			$value = isset( $s[ 'imagint_tilt_' . $id ]['size'] ) && is_numeric( $s[ 'imagint_tilt_' . $id ]['size'] ) ? (int) $s[ 'imagint_tilt_' . $id ]['size'] : $r[2];
			$attrs[ 'data-imagint-tilt-' . str_replace( '_', '-', $id ) ] = (string) max( $r[0], min( $r[1], $value ) );
		}
		foreach ( array( 'reverse', 'glare' ) as $id ) {
			$attrs[ 'data-imagint-tilt-' . $id ] = ! empty( $s[ 'imagint_tilt_' . $id ] ) ? 'yes' : 'no';
		}
		if ( ! empty( $s['imagint_tilt_gyro'] ) ) {
			$label                                 = isset( $s['imagint_tilt_gyro_label'] ) ? trim( (string) $s['imagint_tilt_gyro_label'] ) : '';
			$attrs['data-imagint-tilt-gyro']       = 'yes';
			$attrs['data-imagint-tilt-gyro-label'] = '' !== $label ? $label : __( 'Enable motion effect', 'elementor-addon' );
		}
		$element->add_render_attribute( '_wrapper', $attrs );
	}
}

new Imagint_Extend_Tilt();
