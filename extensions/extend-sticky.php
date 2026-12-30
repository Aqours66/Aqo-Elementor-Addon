<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Sticky
 *
 * Adds an Advanced > Sticky section to widgets and containers (and to old sections and columns).
 * The element stays on screen while the visitor scrolls, like a sidebar, a table of contents,
 * a sticky header or a "Buy now" bar. This is the Elementor Pro "Sticky" feature, for sites that
 * do not have Elementor Pro.
 *
 * Two modes:
 *  - Inside its parent (default): plain CSS position: sticky. The element travels with the page
 *    until the end of its parent container, then leaves with it. Best for sidebars.
 *  - Whole page: the element is fixed to the screen once the visitor scrolls past it, and stays
 *    for the rest of the page. Best for headers and bars. Optional "hide on scroll down".
 *
 * How it works: this class only prints classes (through the controls' prefix_class) and a few CSS
 * variables, and loads one small stylesheet and one small script. The script repairs parents that
 * stop sticky from working (overflow: hidden, a flex row that stretches the element) and adds the
 * class "imagint-is-stuck" while the element is stuck, which the "When Stuck" controls style.
 * Nothing is read from PHP at render time except whether the effect is on, so the effect also shows
 * in the Elementor editor preview ("Whole page" mode is live-page only).
 */
class Imagint_Extend_Sticky {

	const SCRIPT_HANDLE = 'imagint-sticky-script';
	const STYLE_HANDLE  = 'imagint-sticky-style';

	public function __construct() {
		// Widgets.
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );

		// Containers, and old sections and columns.
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );

		// Assets: registered always, enqueued only where the effect is used.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_assets' ) );

		// Frontend: load the assets when a page uses Sticky.
		add_action( 'elementor/frontend/before_render', array( $this, 'before_render' ) );
	}

	public function register_assets() {
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			wp_register_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/sticky/sticky.js' ), array(), Assets_Loader::version( 'assets/sticky/sticky.js' ), true );
		}
		if ( ! wp_style_is( self::STYLE_HANDLE, 'registered' ) ) {
			wp_register_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/sticky/sticky.css' ), array(), Assets_Loader::version( 'assets/sticky/sticky.css' ) );
		}
	}

	public function enqueue_assets() {
		$this->register_assets();
		wp_enqueue_style( self::STYLE_HANDLE );
		wp_enqueue_script( self::SCRIPT_HANDLE );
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
		// Register only once per element.
		if ( ! empty( $element->get_controls( 'imagint_sticky_enable' ) ) ) {
			return;
		}

		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_sticky_enable' => 'yes' );
		$page    = array(
			'imagint_sticky_enable' => 'yes',
			'imagint_sticky_mode'   => 'page',
		);
		$parent  = array(
			'imagint_sticky_enable' => 'yes',
			'imagint_sticky_mode'   => 'parent',
		);
		$top     = array(
			'imagint_sticky_enable' => 'yes',
			'imagint_sticky_edge'   => 'top',
		);

		// While stuck, a widget is styled on its inner box and a container on itself.
		$stuck_selector = '{{WRAPPER}}.imagint-is-stuck:not(.elementor-widget), {{WRAPPER}}.imagint-is-stuck.elementor-widget > .elementor-widget-container';

		$element->start_controls_section(
			'imagint_sticky_section',
			array(
				'label' => __( 'Sticky', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		$element->add_control(
			'imagint_sticky_enable',
			array(
				'label'        => __( 'Enable Sticky', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-sticky-',
				'description'  => __( 'Keeps this element on screen while the visitor scrolls, like a sidebar or a header. Do not combine it with the Position setting under Advanced > Positioning.', 'elementor-addon' ),
			)
		);

		$element->add_control(
			'imagint_sticky_mode',
			array(
				'label'        => __( 'Stick', 'elementor-addon' ),
				'type'         => $manager::SELECT,
				'options'      => array(
					'parent' => __( 'Inside its parent (stops at the end of the parent)', 'elementor-addon' ),
					'page'   => __( 'Whole page (stays for the rest of the page)', 'elementor-addon' ),
				),
				'default'      => 'parent',
				'prefix_class' => 'imagint-sticky-mode-',
				'description'  => __( 'Inside its parent suits a sidebar next to long content: put the sticky element in a container that is as tall as the content. Whole page suits a header or a bar that should stay until the end of the page.', 'elementor-addon' ),
				'condition'    => $on,
			)
		);

		$element->add_control(
			'imagint_sticky_page_note',
			array(
				'type'            => $manager::RAW_HTML,
				'raw'             => esc_html__( 'Whole page mode works on the live page only. In the editor the element stays where it is, so open the page to check it.', 'elementor-addon' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				'condition'       => $page,
			)
		);

		$element->add_control(
			'imagint_sticky_edge',
			array(
				'label'        => __( 'Stick To', 'elementor-addon' ),
				'type'         => $manager::SELECT,
				'options'      => array(
					'top'    => __( 'Top of the screen', 'elementor-addon' ),
					'bottom' => __( 'Bottom of the screen', 'elementor-addon' ),
				),
				'default'      => 'top',
				'prefix_class' => 'imagint-sticky-edge-',
				'condition'    => $on,
			)
		);

		$element->add_responsive_control(
			'imagint_sticky_offset',
			array(
				'label'       => __( 'Offset', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min'  => 0,
						'max'  => 300,
						'step' => 1,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 0,
				),
				'description' => __( 'Space to keep between the element and the edge of the screen. Use the height of your fixed header if the element should stop just below it.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}}' => '--imagint-sticky-offset: {{SIZE}}{{UNIT}};',
				),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_sticky_admin',
			array(
				'label'        => __( 'Leave Room For The Admin Bar', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'prefix_class' => 'imagint-sticky-admin-',
				'description'  => __( 'Adds the height of the black WordPress bar when you are logged in, so the element is not hidden behind it. Visitors do not see this bar.', 'elementor-addon' ),
				'condition'    => $top,
			)
		);

		$element->add_responsive_control(
			'imagint_sticky_device',
			array(
				'label'       => __( 'On This Screen Size', 'elementor-addon' ),
				'type'        => $manager::SELECT,
				'options'     => array(
					'sticky' => __( 'Sticky', 'elementor-addon' ),
					'static' => __( 'Not sticky', 'elementor-addon' ),
				),
				'default'     => 'sticky',
				'description' => __( 'Switch the effect off on tablets or phones, where a sticky element can take too much of a small screen. Use the device icons to set each size.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}}.imagint-sticky-yes.imagint-sticky-mode-parent' => 'position: {{VALUE}};',
					'{{WRAPPER}}.imagint-sticky-yes' => '--imagint-sticky-on: {{VALUE}};',
				),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_sticky_zindex',
			array(
				'label'       => __( 'Layer (Z-Index)', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 0,
				'max'         => 9999,
				'default'     => 99,
				'description' => __( 'Higher numbers sit on top of other elements while it slides over them. 99 suits most pages; raise it if something covers it.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}}.imagint-sticky-yes' => 'z-index: {{VALUE}};',
				),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_sticky_fix',
			array(
				'label'        => __( 'Repair Parents That Block Sticky', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'prefix_class' => 'imagint-sticky-fix-',
				'description'  => __( 'Sticky does not work inside a container set to Overflow: Hidden, or in a row that stretches its children to the same height. This fixes both automatically. Switch it off only if it changes your layout.', 'elementor-addon' ),
				'condition'    => $parent,
			)
		);

		$element->add_control(
			'imagint_sticky_smart',
			array(
				'label'        => __( 'Hide When Scrolling Down', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'imagint-sticky-smart-',
				'description'  => __( 'A smart header: it slides away while the visitor scrolls down and comes back as soon as they scroll up.', 'elementor-addon' ),
				'condition'    => array(
					'imagint_sticky_enable' => 'yes',
					'imagint_sticky_mode'   => 'page',
					'imagint_sticky_edge'   => 'top',
				),
			)
		);

		$element->add_control(
			'imagint_sticky_stuck_heading',
			array(
				'label'       => __( 'When Stuck', 'elementor-addon' ),
				'type'        => $manager::HEADING,
				'separator'   => 'before',
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_sticky_stuck_note',
			array(
				'type'            => $manager::RAW_HTML,
				'raw'             => esc_html__( 'Optional. These apply only while the element is stuck, for example a header that gets thinner, with a white background and a shadow, after the visitor scrolls. For anything else, style the class imagint-is-stuck in Custom CSS.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => $on,
			)
		);

		$element->add_control(
			'imagint_sticky_after',
			array(
				'label'       => __( 'Start After Scrolling (px)', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 0,
				'max'         => 3000,
				'description' => __( 'Empty: as soon as the element sticks. 80 waits until the visitor has scrolled 80px.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}}.imagint-sticky-yes' => '--imagint-sticky-after: {{VALUE}};' ),
				'condition'   => $on,
			)
		);

		$element->add_responsive_control(
			'imagint_sticky_stuck_padding',
			array(
				'label'       => __( 'Padding', 'elementor-addon' ),
				'type'        => $manager::DIMENSIONS,
				'size_units'  => array( 'px', 'em', 'rem' ),
				'description' => __( 'Set it smaller than the normal padding to shrink a header.', 'elementor-addon' ),
				// The variables are what containers read; "padding" covers widgets and old sections.
				'selectors'   => array(
					$stuck_selector => '--padding-top: {{TOP}}{{UNIT}}; --padding-right: {{RIGHT}}{{UNIT}}; --padding-bottom: {{BOTTOM}}{{UNIT}}; --padding-left: {{LEFT}}{{UNIT}}; padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'   => $on,
			)
		);

		$element->add_responsive_control(
			'imagint_sticky_stuck_height',
			array(
				'label'       => __( 'Min Height', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'size_units'  => array( 'px', 'vh' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 300 ) ),
				'description' => __( 'Only needed if the element has a Min Height set.', 'elementor-addon' ),
				'selectors'   => array( $stuck_selector => '--min-height: {{SIZE}}{{UNIT}}; min-height: {{SIZE}}{{UNIT}};' ),
				'condition'   => $on,
			)
		);

		$logo = array();
		foreach ( array( '.elementor-widget-image', '.elementor-widget-theme-site-logo', '.elementor-widget-imagint_site_logo' ) as $widget ) {
			$logo[] = '{{WRAPPER}}.imagint-is-stuck ' . $widget . ' img';
		}
		$logo[] = '{{WRAPPER}}.imagint-is-stuck.elementor-widget-image img';
		$element->add_responsive_control(
			'imagint_sticky_stuck_logo',
			array(
				'label'       => __( 'Logo / Image Height', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 10, 'max' => 200 ) ),
				'description' => __( 'Shrinks Image and Site Logo widgets inside this element. A logo usually sets the height of a header, so shrink it together with the padding.', 'elementor-addon' ),
				'selectors'   => array( implode( ', ', $logo ) => 'height: {{SIZE}}{{UNIT}}; width: auto;' ),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_sticky_speed',
			array(
				'label'     => __( 'Transition (ms)', 'elementor-addon' ),
				'type'      => $manager::NUMBER,
				'min'       => 0,
				'max'       => 2000,
				'step'      => 50,
				'default'   => 300,
				'selectors' => array( '{{WRAPPER}}.imagint-sticky-yes' => '--imagint-sticky-speed: {{VALUE}}ms;' ),
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_sticky_stuck_bg',
			array(
				'label'     => __( 'Background Color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'selectors' => array(
					$stuck_selector => 'background-color: {{VALUE}};',
				),
				'condition' => $on,
			)
		);

		$element->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'imagint_sticky_stuck_shadow',
				'selector'  => $stuck_selector,
				'condition' => $on,
			)
		);

		$element->end_controls_section();
	}

	public function before_render( $element ) {
		if ( 'yes' !== $element->get_settings( 'imagint_sticky_enable' ) ) {
			return;
		}

		$this->enqueue_assets();
	}
}

new Imagint_Extend_Sticky();
