<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Tooltip
 *
 * Adds an Advanced > Tooltip section to widgets and containers. Any element can
 * show a styled tooltip on hover/focus (or on click/tap), with position,
 * animation, delay, arrow and style controls.
 *
 * How it works: the extension only prints a class and a few data-* attributes
 * on the element's wrapper. A single small script (assets/tooltip/tooltip.js)
 * listens at document level and draws ONE shared tooltip element appended to
 * <body>, so tooltips are never clipped by overflow:hidden parents and
 * re-rendering inside the Elementor editor needs no re-initialisation.
 *
 * Style controls are written as CSS custom properties on the element wrapper;
 * the script copies them to the tooltip when it opens (responsive values work).
 */
class Imagint_Extend_Tooltip {

	const STYLE_HANDLE  = 'imagint-tooltip-style';
	const SCRIPT_HANDLE = 'imagint-tooltip-script';

	public function __construct() {
		// Widgets.
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );

		// Containers.
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );

		// Assets: registered always, enqueued only where a tooltip is used.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Frontend output (also runs when the editor renders an element).
		add_action( 'elementor/frontend/before_render', array( $this, 'before_render' ) );
	}

	/* ------------------------------------------------------------------
	 * Assets
	 * ---------------------------------------------------------------- */

	public function register_assets() {
		if ( ! wp_style_is( self::STYLE_HANDLE, 'registered' ) ) {
			wp_register_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/tooltip/tooltip.css' ), array(), Assets_Loader::version( 'assets/tooltip/tooltip.css' ) );
		}
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			wp_register_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/tooltip/tooltip.js' ), array(), Assets_Loader::version( 'assets/tooltip/tooltip.js' ), true );
		}
	}

	public function enqueue_assets() {
		$this->register_assets();
		wp_enqueue_style( self::STYLE_HANDLE );
		wp_enqueue_script( self::SCRIPT_HANDLE );
	}

	/* ------------------------------------------------------------------
	 * Controls
	 * ---------------------------------------------------------------- */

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
		if ( ! empty( $element->get_controls( 'imagint_tt_enable' ) ) ) {
			return;
		}

		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_tt_enable' => 'yes' );
		$wrap    = '{{WRAPPER}}.imagint-tooltip-yes';

		$element->start_controls_section(
			'imagint_tt_section',
			array(
				'label' => __( 'Tooltip', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		$element->add_control(
			'imagint_tt_enable',
			array(
				'label'        => __( 'Enable Tooltip', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-tooltip-',
			)
		);

		$element->add_control(
			'imagint_tt_content',
			array(
				'label'       => __( 'Tooltip Text', 'elementor-addon' ),
				'type'        => $manager::TEXTAREA,
				'rows'        => 3,
				'default'     => __( 'This is a tooltip', 'elementor-addon' ),
				'placeholder' => __( 'Type your tooltip text', 'elementor-addon' ),
				'description' => __( 'Basic formatting allowed: <strong>, <em>, <u>, <code>, <small>. Line breaks are kept.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_tt_position',
			array(
				'label'     => __( 'Position', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'top',
				'options'   => array(
					'top'    => __( 'Top', 'elementor-addon' ),
					'bottom' => __( 'Bottom', 'elementor-addon' ),
					'left'   => __( 'Left', 'elementor-addon' ),
					'right'  => __( 'Right', 'elementor-addon' ),
				),
				'description' => __( 'Flips automatically when there is not enough room.', 'elementor-addon' ),
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_tt_trigger',
			array(
				'label'     => __( 'Trigger', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'hover',
				'options'   => array(
					'hover' => __( 'Hover / Focus (tap on touch)', 'elementor-addon' ),
					'click' => __( 'Click / Tap', 'elementor-addon' ),
				),
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_tt_animation',
			array(
				'label'     => __( 'Animation', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'fade',
				'options'   => array(
					'fade'  => __( 'Fade', 'elementor-addon' ),
					'scale' => __( 'Scale', 'elementor-addon' ),
					'slide' => __( 'Slide', 'elementor-addon' ),
				),
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_tt_delay',
			array(
				'label'      => __( 'Show Delay (ms)', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 2000, 'step' => 50 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 0 ),
				'condition'  => $on,
			)
		);

		$element->add_control(
			'imagint_tt_arrow',
			array(
				'label'        => __( 'Show Arrow', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $on,
			)
		);

		/* ---------------------------------------------------------------
		 * Style
		 * ------------------------------------------------------------- */
		$element->add_control(
			'imagint_tt_style_heading',
			array(
				'label'     => __( 'Tooltip Style', 'elementor-addon' ),
				'type'      => $manager::HEADING,
				'separator' => 'before',
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_tt_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'default'   => '#ffffff',
				'condition' => $on,
				'selectors' => array( $wrap => '--imagint-tt-color: {{VALUE}};' ),
			)
		);

		$element->add_control(
			'imagint_tt_bg',
			array(
				'label'     => __( 'Background Color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'default'   => '#1f2937',
				'condition' => $on,
				'selectors' => array( $wrap => '--imagint-tt-bg: {{VALUE}};' ),
			)
		);

		$element->add_responsive_control(
			'imagint_tt_size',
			array(
				'label'      => __( 'Font Size', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 32 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 14 ),
				'condition'  => $on,
				'selectors'  => array( $wrap => '--imagint-tt-size: {{SIZE}}px;' ),
			)
		);

		$element->add_responsive_control(
			'imagint_tt_width',
			array(
				'label'      => __( 'Max Width', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 80, 'max' => 600 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 260 ),
				'condition'  => $on,
				'selectors'  => array( $wrap => '--imagint-tt-width: {{SIZE}}px;' ),
			)
		);

		$element->add_responsive_control(
			'imagint_tt_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => $manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array(
					'top'      => 8,
					'right'    => 12,
					'bottom'   => 8,
					'left'     => 12,
					'unit'     => 'px',
					'isLinked' => false,
				),
				'condition'  => $on,
				'selectors'  => array(
					$wrap => '--imagint-tt-pad: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$element->add_control(
			'imagint_tt_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
				'condition'  => $on,
				'selectors'  => array( $wrap => '--imagint-tt-radius: {{SIZE}}px;' ),
			)
		);

		$element->add_control(
			'imagint_tt_gap',
			array(
				'label'      => __( 'Distance from Element', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 10 ),
				'condition'  => $on,
				'selectors'  => array( $wrap => '--imagint-tt-gap: {{SIZE}}px;' ),
			)
		);

		$element->end_controls_section();
	}

	/* ------------------------------------------------------------------
	 * Frontend
	 * ---------------------------------------------------------------- */

	public function before_render( $element ) {
		if ( 'yes' !== $element->get_settings( 'imagint_tt_enable' ) ) {
			return;
		}

		$settings = $element->get_settings_for_display();
		$content  = isset( $settings['imagint_tt_content'] ) ? trim( (string) $settings['imagint_tt_content'] ) : '';

		if ( '' === $content ) {
			return;
		}

		$this->enqueue_assets();

		$allowed = array(
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'u'      => array(),
			'code'   => array(),
			'small'  => array(),
			'br'     => array(),
		);
		$content = nl2br( wp_kses( $content, $allowed ), false );

		$position = isset( $settings['imagint_tt_position'] ) ? $settings['imagint_tt_position'] : 'top';
		if ( ! in_array( $position, array( 'top', 'bottom', 'left', 'right' ), true ) ) {
			$position = 'top';
		}

		$trigger = ( isset( $settings['imagint_tt_trigger'] ) && 'click' === $settings['imagint_tt_trigger'] ) ? 'click' : 'hover';

		$animation = isset( $settings['imagint_tt_animation'] ) ? $settings['imagint_tt_animation'] : 'fade';
		if ( ! in_array( $animation, array( 'fade', 'scale', 'slide' ), true ) ) {
			$animation = 'fade';
		}

		$delay = 0;
		if ( isset( $settings['imagint_tt_delay']['size'] ) ) {
			$delay = max( 0, min( 2000, (int) $settings['imagint_tt_delay']['size'] ) );
		}

		$arrow = ( isset( $settings['imagint_tt_arrow'] ) && 'yes' === $settings['imagint_tt_arrow'] ) ? 'yes' : 'no';

		$element->add_render_attribute(
			'_wrapper',
			array(
				'data-imagint-tt'           => $content,
				'data-imagint-tt-position'  => $position,
				'data-imagint-tt-trigger'   => $trigger,
				'data-imagint-tt-animation' => $animation,
				'data-imagint-tt-delay'     => (string) $delay,
				'data-imagint-tt-arrow'     => $arrow,
			)
		);
	}
}

new Imagint_Extend_Tooltip();
