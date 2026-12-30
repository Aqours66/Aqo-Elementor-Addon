<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Click Effects
 *
 * Adds Advanced > Click Effects to widgets and containers: a ripple where the
 * visitor clicks a button, and confetti on a click, a successful form send or an
 * add to cart.
 *
 * Switches add classes (prefix_class) and colours / sliders set CSS variables;
 * assets/click-fx/click-fx.js reads both. Off for reduced motion.
 */
class Imagint_Extend_Click_Fx {

	const HANDLE = 'imagint-click-fx';

	public function __construct() {
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'maybe_enqueue' ) );
	}

	public function enqueue_assets() {
		wp_enqueue_script( self::HANDLE, Assets_Loader::url( 'assets/click-fx/click-fx.js' ), array( 'jquery' ), Assets_Loader::version( 'assets/click-fx/click-fx.js' ), true );
	}

	public function maybe_enqueue( $element ) {
		foreach ( array( 'ripple', 'on_click', 'on_form', 'on_cart' ) as $key ) {
			if ( 'yes' === $element->get_settings( 'imagint_cfx_' . $key ) ) {
				$this->enqueue_assets();
				return;
			}
		}
	}

	public function register_container_controls( $element, $section_id ) {
		if ( in_array( $element->get_name(), array( 'container', 'section', 'column' ), true ) && in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			$this->register_controls( $element, $section_id );
		}
	}

	public function register_controls( $element, $args ) {
		if ( ! empty( $element->get_controls( 'imagint_cfx_ripple' ) ) ) {
			return;
		}
		$manager  = \Elementor\Controls_Manager::class;
		$switcher = function ( $id, $label, $class, $extra = array() ) use ( $element, $manager ) {
			$element->add_control(
				'imagint_cfx_' . $id,
				array_merge(
					array(
						'label'        => $label,
						'type'         => $manager::SWITCHER,
						'default'      => '',
						'prefix_class' => $class,
					),
					$extra
				)
			);
		};
		$confetti = array(
			'relation' => 'or',
			'terms'    => array(
				array( 'name' => 'imagint_cfx_on_click', 'operator' => '==', 'value' => 'yes' ),
				array( 'name' => 'imagint_cfx_on_form', 'operator' => '==', 'value' => 'yes' ),
				array( 'name' => 'imagint_cfx_on_cart', 'operator' => '==', 'value' => 'yes' ),
			),
		);

		$element->start_controls_section( 'imagint_cfx_section', array( 'label' => __( 'Click Effects', 'elementor-addon' ), 'tab' => $manager::TAB_ADVANCED ) );

		$switcher( 'ripple', __( 'Ripple', 'elementor-addon' ), 'imagint-cfx-ripple-' );
		$element->add_control(
			'imagint_cfx_ripple_area',
			array(
				'label'        => __( 'Ripple On', 'elementor-addon' ),
				'type'         => $manager::SELECT,
				'default'      => 'buttons',
				'options'      => array(
					'buttons' => __( 'Buttons inside', 'elementor-addon' ),
					'all'     => __( 'Anywhere on this element', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-cfx-area-',
				'condition'    => array( 'imagint_cfx_ripple' => 'yes' ),
			)
		);
		$element->add_control(
			'imagint_cfx_ripple_color',
			array(
				'label'     => __( 'Ripple Color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.5)',
				'selectors' => array( '{{WRAPPER}}' => '--imagint-ripple: {{VALUE}};' ),
				'condition' => array( 'imagint_cfx_ripple' => 'yes' ),
			)
		);

		$switcher( 'on_click', __( 'Confetti On Button Click', 'elementor-addon' ), 'imagint-cfx-click-', array( 'separator' => 'before' ) );
		$switcher( 'on_form', __( 'Confetti After Form Sent', 'elementor-addon' ), 'imagint-cfx-form-', array( 'description' => __( 'For a form inside this element. If the form redirects at once, the visitor will not see it.', 'elementor-addon' ) ) );
		$switcher( 'on_cart', __( 'Confetti On Add To Cart', 'elementor-addon' ), 'imagint-cfx-cart-' );

		foreach ( array(
			'c1' => array( __( 'Confetti Colour 1', 'elementor-addon' ), '#F43F5E' ),
			'c2' => array( __( 'Confetti Colour 2', 'elementor-addon' ), '#FBBF24' ),
			'c3' => array( __( 'Confetti Colour 3', 'elementor-addon' ), '#3B82F6' ),
		) as $id => $c ) {
			$element->add_control(
				'imagint_cfx_' . $id,
				array(
					'label'      => $c[0],
					'type'       => $manager::COLOR,
					'default'    => $c[1],
					'selectors'  => array( '{{WRAPPER}}' => '--imagint-confetti-' . $id . ': {{VALUE}};' ),
					'conditions' => $confetti,
				)
			);
		}
		$element->add_control(
			'imagint_cfx_amount',
			array(
				'label'      => __( 'Confetti Amount', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => 20, 'max' => 250, 'step' => 10 ) ),
				'default'    => array( 'size' => 90 ),
				'selectors'  => array( '{{WRAPPER}}' => '--imagint-confetti-amount: {{SIZE}};' ),
				'conditions' => $confetti,
			)
		);
		$element->end_controls_section();
	}
}

new Imagint_Extend_Click_Fx();
