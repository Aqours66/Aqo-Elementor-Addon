<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Magnetic Hover
 *
 * Adds an Advanced > Magnetic Hover section to widgets and containers. The element
 * leans toward the mouse pointer while it is near, then settles back when the pointer
 * moves away. Good for buttons, icons, logos and cards.
 *
 * How it works: this class only prints a class and a few data-* attributes on the
 * element wrapper. One small script (assets/magnetic/magnetic.js) follows the pointer
 * for every marked element and moves it with the CSS "translate" property, so it never
 * overwrites a transform set by another effect (Magic Scroll, Floating, hover scale).
 *
 * The effect only runs for visitors with a mouse (not touch screens), never for visitors
 * who ask for reduced motion, and never inside the Elementor editor.
 */
class Imagint_Extend_Magnetic {

	const SCRIPT_HANDLE = 'imagint-magnetic-script';

	public function __construct() {
		// Widgets.
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );

		// Containers.
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );

		// Assets: registered always, enqueued only where the effect is used.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Frontend output (also runs when the editor renders an element).
		add_action( 'elementor/frontend/before_render', array( $this, 'before_render' ) );
	}

	public function register_assets() {
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			wp_register_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/magnetic/magnetic.js' ), array(), Assets_Loader::version( 'assets/magnetic/magnetic.js' ), true );
		}
	}

	public function enqueue_assets() {
		$this->register_assets();
		wp_enqueue_script( self::SCRIPT_HANDLE );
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
		if ( ! empty( $element->get_controls( 'imagint_mag_enable' ) ) ) {
			return;
		}

		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_mag_enable' => 'yes' );

		$element->start_controls_section(
			'imagint_mag_section',
			array(
				'label' => __( 'Magnetic Hover', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		$element->add_control(
			'imagint_mag_enable',
			array(
				'label'        => __( 'Enable Magnetic Hover', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-mag-',
				'description'  => __( 'The element leans toward the mouse pointer when it comes near. Only for visitors with a mouse; it does nothing in the editor, so check it on the live page.', 'elementor-addon' ),
			)
		);

		$element->add_control(
			'imagint_mag_strength',
			array(
				'label'      => __( 'Pull Strength', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 5, 'max' => 100, 'step' => 5 ) ),
				'default'    => array( 'unit' => '%', 'size' => 35 ),
				'description' => __( 'How much of the distance to the pointer the element follows. 35 is a gentle pull; 80 sticks to the pointer.', 'elementor-addon' ),
				'condition'  => $on,
			)
		);

		$element->add_control(
			'imagint_mag_max',
			array(
				'label'      => __( 'Furthest It Can Move', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 5, 'max' => 150, 'step' => 5 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 40 ),
				'condition'  => $on,
			)
		);

		$element->add_control(
			'imagint_mag_reach',
			array(
				'label'      => __( 'Reach Around the Element', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 300, 'step' => 10 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 80 ),
				'description' => __( 'How far outside its edges the pointer is felt. 0 reacts only when the pointer is over the element.', 'elementor-addon' ),
				'condition'  => $on,
			)
		);

		$element->add_control(
			'imagint_mag_smooth',
			array(
				'label'      => __( 'Smoothness', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 10, 'step' => 1 ) ),
				'default'    => array( 'size' => 5 ),
				'description' => __( '1 is quick and snappy, 10 is slow and floaty.', 'elementor-addon' ),
				'condition'  => $on,
			)
		);

		$element->add_control(
			'imagint_mag_inner',
			array(
				'label'        => __( 'Move The Content A Little More', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'The content inside shifts a bit further than the box, which gives a layered, 3D feel. Nice on buttons with a background.', 'elementor-addon' ),
				'condition'    => $on,
			)
		);

		$element->end_controls_section();
	}

	public function before_render( $element ) {
		if ( 'yes' !== $element->get_settings( 'imagint_mag_enable' ) ) {
			return;
		}

		$settings = $element->get_settings_for_display();

		$this->enqueue_assets();

		$strength = isset( $settings['imagint_mag_strength']['size'] ) ? (int) $settings['imagint_mag_strength']['size'] : 35;
		$max      = isset( $settings['imagint_mag_max']['size'] ) ? (int) $settings['imagint_mag_max']['size'] : 40;
		$reach    = isset( $settings['imagint_mag_reach']['size'] ) ? (int) $settings['imagint_mag_reach']['size'] : 80;
		$smooth   = isset( $settings['imagint_mag_smooth']['size'] ) ? (int) $settings['imagint_mag_smooth']['size'] : 5;
		$inner    = ( isset( $settings['imagint_mag_inner'] ) && 'yes' === $settings['imagint_mag_inner'] ) ? 'yes' : 'no';

		$element->add_render_attribute(
			'_wrapper',
			array(
				'data-imagint-mag'          => '1',
				'data-imagint-mag-strength' => (string) max( 5, min( 100, $strength ) ),
				'data-imagint-mag-max'      => (string) max( 5, min( 150, $max ) ),
				'data-imagint-mag-reach'    => (string) max( 0, min( 300, $reach ) ),
				'data-imagint-mag-smooth'   => (string) max( 1, min( 10, $smooth ) ),
				'data-imagint-mag-inner'    => $inner,
			)
		);
	}
}

new Imagint_Extend_Magnetic();
