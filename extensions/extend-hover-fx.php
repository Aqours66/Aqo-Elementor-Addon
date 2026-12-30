<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Hover Effects
 *
 * Adds Advanced > Hover Effects to every widget and container: four ready-made
 * hover looks that can be mixed - Lift (moves up), Glow (soft coloured light around
 * the element) and Shine (a bright streak sweeps across it) and Spotlight (a soft light follows the mouse).
 *
 * CSS, except Spotlight, which needs spotlight.js to follow the mouse. Each switch adds a class (prefix_class) and each slider / colour sets a
 * CSS variable, so the effect also works live inside the Elementor editor.
 * assets/hover-fx/hover-fx.css does the rest.
 */
class Imagint_Extend_Hover_Fx {

	const STYLE_HANDLE = 'imagint-hover-fx';
	const SPOT_HANDLE  = 'imagint-spotlight';

	public function __construct() {
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_style' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_spotlight' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'maybe_enqueue_style' ) );
	}

	public function register_assets() {
		if ( wp_style_is( self::STYLE_HANDLE, 'registered' ) ) {
			return;
		}
		wp_register_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/hover-fx/hover-fx.css' ), array(), Assets_Loader::version( 'assets/hover-fx/hover-fx.css' ) );
		wp_add_inline_style( self::STYLE_HANDLE, self::device_css() );
	}

	/**
	 * The hover rules themselves. They are written per screen size (from the site's Elementor
	 * breakpoints) so the "Turn Off On Tablet / Mobile" switches can leave them out where they
	 * are off. Everything else (transitions, the shine streak, the spotlight layer) is in hover-fx.css.
	 *
	 * @param int|null $mobile_max Largest mobile width; null reads Elementor.
	 * @param int|null $tablet_max Largest tablet width; null reads Elementor.
	 * @return string CSS
	 */
	public static function device_css( $mobile_max = null, $tablet_max = null ) {
		$p = 'imagint-hfx';

		// Lift and Shine move things, so they are left out for visitors who ask for less motion.
		$css  = Imagint_Device_Switch::gate_css(
			$p,
			array(
				// The separate "translate" property, so it never replaces Elementor's own transform.
				'.imagint-hfx-lift-yes%g:hover'          => 'translate:0 calc(var(--ihfx-lift,8px) * -1)',
				// A slanted streak that starts left of the element and runs across it once per hover.
				'.imagint-hfx-shine-yes%g:hover::after' => 'animation:imagint-hfx-shine var(--ihfx-shine-dur,750ms) ease-in-out 1',
			),
			'(hover: hover) and (prefers-reduced-motion: no-preference)',
			$mobile_max,
			$tablet_max
		);
		// Glow is a colour change, so it stays for reduced motion. An even halo, no offset.
		$css .= Imagint_Device_Switch::gate_css(
			$p,
			array(
				'.imagint-hfx-glow-yes%g:hover' => 'box-shadow:0 0 var(--ihfx-glow-size,28px) calc(var(--ihfx-glow-size,28px) / 6) var(--ihfx-glow,rgba(99,102,241,.55)) !important',
			),
			'(hover: hover)',
			$mobile_max,
			$tablet_max
		);
		// The shine layer crops what sticks out of the element, so only where Shine is on.
		$css .= Imagint_Device_Switch::gate_css(
			$p,
			array( '.imagint-hfx-shine-yes%g' => 'overflow:hidden' ),
			'',
			$mobile_max,
			$tablet_max
		);
		// Where the effect is off the spotlight layer is hidden (spotlight.js still adds it, harmlessly).
		$css .= Imagint_Device_Switch::off_css(
			$p,
			array( '.imagint-hfx-spot-yes%c > .imagint-spot' => 'display:none' ),
			$mobile_max,
			$tablet_max
		);

		return $css;
	}

	public function enqueue_spotlight() {
		wp_enqueue_script( self::SPOT_HANDLE, Assets_Loader::url( 'assets/hover-fx/spotlight.js' ), array(), Assets_Loader::version( 'assets/hover-fx/spotlight.js' ), true );
	}

	public function enqueue_style() {
		$this->register_assets();
		wp_enqueue_style( self::STYLE_HANDLE );
	}

	public function maybe_enqueue_style( $element ) {
		if ( 'yes' === $element->get_settings( 'imagint_hfx_spot' ) ) {
			$this->enqueue_style();
			$this->enqueue_spotlight();
			return;
		}
		foreach ( array( 'lift', 'glow', 'shine' ) as $effect ) {
			if ( 'yes' === $element->get_settings( 'imagint_hfx_' . $effect ) ) {
				$this->enqueue_style();
				return;
			}
		}
	}

	public function register_container_controls( $element, $section_id ) {
		if ( ! in_array( $element->get_name(), array( 'container', 'section', 'column' ), true ) ) {
			return;
		}
		if ( ! in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			return;
		}
		$this->register_controls( $element, $section_id );
	}

	public function register_controls( $element, $args ) {
		if ( ! empty( $element->get_controls( 'imagint_hfx_lift' ) ) ) {
			return;
		}
		$manager = \Elementor\Controls_Manager::class;

		$element->start_controls_section(
			'imagint_hfx_section',
			array(
				'label' => __( 'Hover Effects', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		Imagint_Motion_Presets::add_control( $element, 'hover' );

		// ---- Lift ----
		$element->add_control(
			'imagint_hfx_lift',
			array(
				'label'        => __( 'Lift', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-hfx-lift-',
				'separator'    => 'before',
				'description'  => __( 'The element moves up a little on hover.', 'elementor-addon' ),
			)
		);
		$element->add_control(
			'imagint_hfx_lift_distance',
			array(
				'label'     => __( 'Lift Distance (px)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 40, 'step' => 1 ) ),
				'default'   => array( 'size' => 8 ),
				'selectors' => array( '{{WRAPPER}}' => '--ihfx-lift: {{SIZE}}px;' ),
				'condition' => array( 'imagint_hfx_lift' => 'yes' ),
			)
		);

		// ---- Glow ----
		$element->add_control(
			'imagint_hfx_glow',
			array(
				'label'        => __( 'Glow', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-hfx-glow-',
				'separator'    => 'before',
				'description'  => __( 'A soft coloured light appears around the element on hover. It replaces the element\'s own shadow while hovered.', 'elementor-addon' ),
			)
		);
		$element->add_control(
			'imagint_hfx_glow_color',
			array(
				'label'     => __( 'Glow Color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'default'   => 'rgba(99, 102, 241, 0.55)',
				'selectors' => array( '{{WRAPPER}}' => '--ihfx-glow: {{VALUE}};' ),
				'condition' => array( 'imagint_hfx_glow' => 'yes' ),
			)
		);
		$element->add_control(
			'imagint_hfx_glow_size',
			array(
				'label'     => __( 'Glow Size (px)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 4, 'max' => 100, 'step' => 1 ) ),
				'default'   => array( 'size' => 28 ),
				'selectors' => array( '{{WRAPPER}}' => '--ihfx-glow-size: {{SIZE}}px;' ),
				'condition' => array( 'imagint_hfx_glow' => 'yes' ),
			)
		);

		// ---- Shine ----
		$element->add_control(
			'imagint_hfx_shine',
			array(
				'label'        => __( 'Shine', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-hfx-shine-',
				'separator'    => 'before',
				'description'  => __( 'A bright streak sweeps across the element on hover. The element crops anything that sticks out of it, so do not use it on a container with a drop-down menu or a popup inside.', 'elementor-addon' ),
			)
		);
		$element->add_control(
			'imagint_hfx_shine_color',
			array(
				'label'     => __( 'Shine Color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.45)',
				'selectors' => array( '{{WRAPPER}}' => '--ihfx-shine: {{VALUE}};' ),
				'condition' => array( 'imagint_hfx_shine' => 'yes' ),
			)
		);
		$element->add_control(
			'imagint_hfx_shine_speed',
			array(
				'label'     => __( 'Shine Speed (ms)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 300, 'max' => 2000, 'step' => 50 ) ),
				'default'   => array( 'size' => 750 ),
				'selectors' => array( '{{WRAPPER}}' => '--ihfx-shine-dur: {{SIZE}}ms;' ),
				'condition' => array( 'imagint_hfx_shine' => 'yes' ),
			)
		);
		$element->add_control(
			'imagint_hfx_shine_tilt',
			array(
				'label'     => __( 'Streak Slant (degrees)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 45, 'step' => 1 ) ),
				'default'   => array( 'size' => 20 ),
				'selectors' => array( '{{WRAPPER}}' => '--ihfx-shine-tilt: {{SIZE}}deg;' ),
				'condition' => array( 'imagint_hfx_shine' => 'yes' ),
			)
		);

		// ---- Spotlight ----
		$element->add_control(
			'imagint_hfx_spot',
			array(
				'label'        => __( 'Spotlight', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-hfx-spot-',
				'separator'    => 'before',
				'description'  => __( 'A soft light follows the mouse inside the element.', 'elementor-addon' ),
			)
		);
		$on = array( 'imagint_hfx_spot' => 'yes' );
		$element->add_control(
			'imagint_hfx_spot_color',
			array(
				'label'     => __( 'Light Color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'default'   => 'rgba(99, 102, 241, 0.25)',
				'selectors' => array( '{{WRAPPER}}' => '--ihfx-spot: {{VALUE}};' ),
				'condition' => $on,
			)
		);
		$element->add_control(
			'imagint_hfx_spot_size',
			array(
				'label'     => __( 'Light Size (px)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 50, 'max' => 800, 'step' => 10 ) ),
				'default'   => array( 'size' => 220 ),
				'selectors' => array( '{{WRAPPER}}' => '--ihfx-spot-size: {{SIZE}}px;' ),
				'condition' => $on,
			)
		);
		$element->add_control(
			'imagint_hfx_spot_layer',
			array(
				'label'        => __( 'Light Position', 'elementor-addon' ),
				'type'         => $manager::SELECT,
				'default'      => 'over',
				'options'      => array(
					'over'  => __( 'Over the content', 'elementor-addon' ),
					'under' => __( 'Behind the content', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-hfx-spot-',
				'description'  => __( 'Behind the content suits a container with its own background colour.', 'elementor-addon' ),
				'condition'    => $on,
			)
		);
		$element->add_control(
			'imagint_hfx_spot_radius',
			array(
				'label'       => __( 'Light Corner Radius (px)', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'   => array( '{{WRAPPER}}' => '--ihfx-spot-radius: {{SIZE}}px;' ),
				'description' => __( 'Only needed if the light shows outside rounded corners.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_hfx_speed',
			array(
				'label'       => __( 'Speed (ms)', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 100, 'max' => 1500, 'step' => 50 ) ),
				'default'     => array( 'size' => 300 ),
				'description' => __( 'How long the hover takes. You can try the effects right here in the editor: just move the mouse over the element.', 'elementor-addon' ),
				'separator'   => 'before',
				'selectors'   => array( '{{WRAPPER}}' => '--ihfx-dur: {{SIZE}}ms;' ),
				// Only shown (and only printed as CSS) once at least one effect is on.
				'conditions'  => array(
					'relation' => 'or',
					'terms'    => array(
						array( 'name' => 'imagint_hfx_lift', 'operator' => '==', 'value' => 'yes' ),
						array( 'name' => 'imagint_hfx_glow', 'operator' => '==', 'value' => 'yes' ),
						array( 'name' => 'imagint_hfx_shine', 'operator' => '==', 'value' => 'yes' ),
						array( 'name' => 'imagint_hfx_spot', 'operator' => '==', 'value' => 'yes' ),
					),
				),
			)
		);

		// Same "or" rule as Speed: only shown once an effect is on.
		Imagint_Device_Switch::add_controls(
			$element,
			'imagint_hfx_',
			'imagint-hfx',
			array(),
			array(
				'conditions' => array(
					'relation' => 'or',
					'terms'    => array(
						array( 'name' => 'imagint_hfx_lift', 'operator' => '==', 'value' => 'yes' ),
						array( 'name' => 'imagint_hfx_glow', 'operator' => '==', 'value' => 'yes' ),
						array( 'name' => 'imagint_hfx_shine', 'operator' => '==', 'value' => 'yes' ),
						array( 'name' => 'imagint_hfx_spot', 'operator' => '==', 'value' => 'yes' ),
					),
				),
			)
		);

		$element->end_controls_section();
	}
}

new Imagint_Extend_Hover_Fx();
