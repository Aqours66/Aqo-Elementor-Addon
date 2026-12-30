<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Animated Gradient Background
 *
 * Adds Advanced > Animated Gradient Background to containers (and legacy sections):
 * a background of two to four colours that keeps moving. Two styles: "Flow" (the
 * colours drift across the area) and "Spin" (the gradient angle turns round).
 *
 * Pure CSS. The switch adds a class (prefix_class) and every colour / slider sets a
 * CSS variable, so it also animates live in the Elementor editor.
 * assets/animated-gradient/animated-gradient.css does the rest.
 */
class Imagint_Extend_Animated_Gradient {

	const STYLE_HANDLE = 'imagint-animated-gradient';

	public function __construct() {
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_style' ) );
		add_action( 'elementor/frontend/before_render', array( $this, 'maybe_enqueue_style' ) );
	}

	public function register_assets() {
		if ( wp_style_is( self::STYLE_HANDLE, 'registered' ) ) {
			return;
		}
		wp_register_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/animated-gradient/animated-gradient.css' ), array(), Assets_Loader::version( 'assets/animated-gradient/animated-gradient.css' ) );
		wp_add_inline_style( self::STYLE_HANDLE, self::device_css() );
	}

	/**
	 * The rules that paint and move the gradient, written per screen size (from the site's Elementor
	 * breakpoints) so "Turn Off On Tablet / Mobile" can leave them out: where it is off the container
	 * simply shows its own Style > Background. The colours, keyframes and reduced-motion rule are in
	 * animated-gradient.css.
	 *
	 * @param int|null $mobile_max Largest mobile width; null reads Elementor.
	 * @param int|null $tablet_max Largest tablet width; null reads Elementor.
	 * @return string CSS
	 */
	public static function device_css( $mobile_max = null, $tablet_max = null ) {
		$p = 'imagint-iag';

		// !important: this has to beat the container's own Style > Background.
		$css = Imagint_Device_Switch::gate_css(
			$p,
			array(
				'.imagint-iag-yes%g'                            => '--iag-stops:var(--iag-c1,#ee7752),var(--iag-c2,#e73c7e),var(--iag-c3,var(--iag-c2,#e73c7e)),var(--iag-c4,var(--iag-c3,var(--iag-c2,#e73c7e)));background-image:linear-gradient(var(--iag-angle-start,135deg),var(--iag-stops)) !important;background-size:300% 300% !important;background-repeat:no-repeat !important',
				// Spin: the whole gradient turns round, so the same colours sweep past every corner.
				'.imagint-iag-yes.imagint-iag-style-spin%g' => 'background-image:linear-gradient(calc(var(--iag-angle-start,135deg) + var(--iag-turn)),var(--iag-stops),var(--iag-c1,#ee7752)) !important;background-size:100% 100% !important',
			),
			'',
			$mobile_max,
			$tablet_max
		);
		// The movement is left out for visitors who ask for less motion (they get the still gradient).
		$css .= Imagint_Device_Switch::gate_css(
			$p,
			array(
				'.imagint-iag-yes%g'                            => 'animation:imagint-iag-flow var(--iag-speed,12s) ease-in-out infinite',
				'.imagint-iag-yes.imagint-iag-style-spin%g' => 'animation:imagint-iag-spin var(--iag-speed,12s) linear infinite',
			),
			'(prefers-reduced-motion: no-preference)',
			$mobile_max,
			$tablet_max
		);
		// "Keep Still On Phones" comes last so it wins over the movement above.
		$ranges = Imagint_Device_Switch::ranges( $mobile_max, $tablet_max );
		$css   .= '@media ' . $ranges['mobile'] . '{.imagint-iag-yes.imagint-iag-still-mobile-yes{animation:none}}';

		return $css;
	}

	public function enqueue_style() {
		$this->register_assets();
		wp_enqueue_style( self::STYLE_HANDLE );
	}

	public function maybe_enqueue_style( $element ) {
		if ( 'yes' === $element->get_settings( 'imagint_iag_enable' ) ) {
			$this->enqueue_style();
		}
	}

	public function register_container_controls( $element, $section_id ) {
		if ( ! in_array( $element->get_name(), array( 'container', 'section' ), true ) ) {
			return;
		}
		if ( ! in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			return;
		}
		$this->register_controls( $element );
	}

	public function register_controls( $element ) {
		if ( ! empty( $element->get_controls( 'imagint_iag_enable' ) ) ) {
			return;
		}
		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_iag_enable' => 'yes' );

		$element->start_controls_section(
			'imagint_iag_section',
			array(
				'label' => __( 'Animated Gradient Background', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		Imagint_Motion_Presets::add_control( $element, 'gradient' );

		$element->add_control(
			'imagint_iag_enable',
			array(
				'label'        => __( 'Enable Animated Gradient', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-iag-',
				'description'  => __( 'Replaces this container\'s background (Style > Background) with a moving gradient. Content on top stays as it is.', 'elementor-addon' ),
			)
		);

		$element->add_control(
			'imagint_iag_style',
			array(
				'label'        => __( 'Motion', 'elementor-addon' ),
				'type'         => $manager::SELECT,
				'options'      => array(
					'flow' => __( 'Flow (colours drift across)', 'elementor-addon' ),
					'spin' => __( 'Spin (the angle turns round)', 'elementor-addon' ),
				),
				'default'      => 'flow',
				'prefix_class' => 'imagint-iag-style-',
				'condition'    => $on,
			)
		);

		foreach ( array(
			'1' => array( __( 'Color 1', 'elementor-addon' ), '#ee7752' ),
			'2' => array( __( 'Color 2', 'elementor-addon' ), '#e73c7e' ),
			'3' => array( __( 'Color 3', 'elementor-addon' ), '#23a6d5' ),
			'4' => array( __( 'Color 4 (optional)', 'elementor-addon' ), '#23d5ab' ),
		) as $n => $c ) {
			$args = array(
				'label'     => $c[0],
				'type'      => $manager::COLOR,
				'default'   => $c[1],
				'selectors' => array( '{{WRAPPER}}' => '--iag-c' . $n . ': {{VALUE}};' ),
				'condition' => $on,
			);
			if ( '1' === $n ) {
				$args['separator'] = 'before';
			}
			if ( '3' === $n ) {
				$args['label'] = __( 'Color 3 (optional)', 'elementor-addon' );
			}
			$element->add_control( 'imagint_iag_c' . $n, $args );
		}

		$element->add_control(
			'imagint_iag_angle',
			array(
				'label'       => __( 'Angle (degrees)', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 360, 'step' => 5 ) ),
				'default'     => array( 'size' => 135 ),
				'description' => __( 'Direction of the colours. For Spin this is where the turning starts.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}}' => '--iag-angle-start: {{SIZE}}deg;' ),
				'separator'   => 'before',
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_iag_speed',
			array(
				'label'       => __( 'One Loop Takes (seconds)', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 2, 'max' => 60, 'step' => 1 ) ),
				'default'     => array( 'size' => 12 ),
				'description' => __( 'Higher = slower and calmer.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}}' => '--iag-speed: {{SIZE}}s;' ),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_iag_stop_mobile',
			array(
				'label'        => __( 'Keep Still On Phones', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-iag-still-mobile-',
				'description'  => __( 'Shows the colours without moving them on small screens (saves battery).', 'elementor-addon' ),
				'condition'    => $on,
			)
		);

		Imagint_Device_Switch::add_controls( $element, 'imagint_iag_', 'imagint-iag', $on );

		$element->end_controls_section();
	}
}

new Imagint_Extend_Animated_Gradient();
