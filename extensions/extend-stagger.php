<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Stagger Children
 *
 * Adds Advanced > Stagger Children to containers (and legacy sections / columns):
 * the widgets or containers inside appear one after the other when the container
 * scrolls into view (fade, slide, zoom, blur, rotate or reveal).
 *
 * The widgets in WIDGET_ITEMS get the same section as "Stagger Items", which animates
 * their own items, so no wrapper container is needed.
 *
 * This class prints data-* attributes plus a tiny inline style that keeps the
 * children hidden until the script is ready (no flash). assets/stagger/stagger.js
 * does the animation; it is off on the live page of visitors who ask for reduced
 * motion (they just see the content). In the Elementor editor it stays still until
 * you press Play in the section (assets/stagger/stagger-editor.js).
 *
 * "Turn Off On Tablet / Mobile": the hidden style is only printed for the screen sizes
 * that are on, and data-isg-media tells the script which sizes those are.
 */
class Imagint_Extend_Stagger {

	const SCRIPT_HANDLE = 'imagint-stagger-script';
	const STYLE_HANDLE  = 'imagint-stagger-style';

	/** Direct children, relative to the container's own class (no :scope needed in CSS). */
	const DEFAULT_CHILDREN = array(
		'> .elementor-element',
		'> .e-con-inner > .elementor-element',
		'> .elementor-container > .elementor-column',
		'> .elementor-widget-wrap > .elementor-element',
	);

	/** Widgets that can stagger their own items: widget name => item selector inside the widget. */
	const WIDGET_ITEMS = array(
		'icon_list'    => '.iil-item',
		'price_list'   => '.ipl-item',
		'team_member'  => '.itm-media, .itm-body > *',
		'logo_marquee' => '.lmq-item',
	);

	const EDITOR_HANDLE = 'imagint-stagger-editor';

	public function __construct() {
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/frontend/before_render', array( $this, 'before_render' ) );
		// The Play button: the animation code goes into the preview, the button's code into the editor.
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor' ) );
	}

	/** The editor side of the Play button. */
	public function enqueue_editor() {
		$js = 'assets/stagger/stagger-editor.js';
		wp_enqueue_script( self::EDITOR_HANDLE, Assets_Loader::url( $js ), array( 'jquery' ), Assets_Loader::version( $js ), true );
		wp_localize_script(
			self::EDITOR_HANDLE,
			'imagintStaggerEditor',
			array(
				'items' => self::WIDGET_ITEMS,
				'i18n'  => array(
					'nothing' => __( 'There is nothing inside to animate yet.', 'elementor-addon' ),
				),
			)
		);
	}

	public function register_assets() {
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			wp_register_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/stagger/stagger.js' ), array(), Assets_Loader::version( 'assets/stagger/stagger.js' ), true );
		}
		if ( ! wp_style_is( self::STYLE_HANDLE, 'registered' ) ) {
			wp_register_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/stagger/stagger.css' ), array(), Assets_Loader::version( 'assets/stagger/stagger.css' ) );
		}
	}

	public function enqueue_assets() {
		$this->register_assets();
		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_enqueue_style( self::STYLE_HANDLE );
	}

	public function register_container_controls( $element, $section_id ) {
		if ( ! self::supports( $element->get_name() ) ) {
			return;
		}
		if ( ! isset( self::WIDGET_ITEMS[ $element->get_name() ] ) && ! in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			return;
		}
		$this->register_controls( $element );
	}

	public static function supports( $name ) {
		return in_array( $name, array( 'container', 'section', 'column' ), true ) || isset( self::WIDGET_ITEMS[ $name ] );
	}

	public static function effects() {
		return array(
			'fade_up'    => __( 'Fade Up', 'elementor-addon' ),
			'fade_down'  => __( 'Fade Down', 'elementor-addon' ),
			'fade_left'  => __( 'Fade In From Left', 'elementor-addon' ),
			'fade_right' => __( 'Fade In From Right', 'elementor-addon' ),
			'fade'       => __( 'Fade', 'elementor-addon' ),
			'zoom_in'    => __( 'Zoom In', 'elementor-addon' ),
			'zoom_out'   => __( 'Zoom Out', 'elementor-addon' ),
			'blur_in'    => __( 'Blur In', 'elementor-addon' ),
			'rotate_in'  => __( 'Rotate In', 'elementor-addon' ),
			'reveal_up'  => __( 'Reveal From Bottom', 'elementor-addon' ),
			'reveal_left' => __( 'Reveal From Left', 'elementor-addon' ),
		);
	}

	public function register_controls( $element ) {
		if ( ! empty( $element->get_controls( 'imagint_isg_enable' ) ) ) {
			return;
		}
		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'imagint_isg_enable' => 'yes' );
		$widget  = isset( self::WIDGET_ITEMS[ $element->get_name() ] );

		$element->start_controls_section(
			'imagint_isg_section',
			array(
				'label' => $widget ? __( 'Stagger Items', 'elementor-addon' ) : __( 'Stagger Children', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		Imagint_Motion_Presets::add_control( $element, 'stagger' );

		$element->add_control(
			'imagint_isg_enable',
			array(
				'label'       => __( 'Enable Stagger', 'elementor-addon' ),
				'type'        => $manager::SWITCHER,
				'default'     => '',
				'description' => $widget
					? __( 'The items of this widget appear one after the other when it scrolls into view. Press Play to try it here in the editor.', 'elementor-addon' )
					: __( 'The widgets or containers inside appear one after the other when this container scrolls into view. Press Play to try it here in the editor.', 'elementor-addon' ),
			)
		);

		// The editor keeps the page still, so this runs the effect once on request (stagger-editor.js).
		$element->add_control(
			'imagint_isg_play',
			array(
				'type'        => $manager::BUTTON,
				'text'        => __( 'Play', 'elementor-addon' ),
				'button_type' => 'default',
				'event'       => 'imagint:stagger:play',
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_isg_effect',
			array(
				'label'     => __( 'Effect', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'options'   => self::effects(),
				'default'   => 'fade_up',
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_isg_step',
			array(
				'label'       => $widget ? __( 'Delay Between Items (ms)', 'elementor-addon' ) : __( 'Delay Between Children (ms)', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 1000, 'step' => 10 ) ),
				'default'     => array( 'size' => 100 ),
				'description' => __( '0 = everything appears together.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_isg_duration',
			array(
				'label'     => __( 'Duration (ms)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 100, 'max' => 3000, 'step' => 50 ) ),
				'default'   => array( 'size' => 700 ),
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_isg_delay',
			array(
				'label'     => __( 'Start Delay (ms)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 3000, 'step' => 50 ) ),
				'default'   => array( 'size' => 0 ),
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_isg_distance',
			array(
				'label'     => __( 'Move Distance (px)', 'elementor-addon' ),
				'type'      => $manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 10, 'max' => 200, 'step' => 5 ) ),
				'default'   => array( 'size' => 40 ),
				'condition' => array(
					'imagint_isg_enable' => 'yes',
					'imagint_isg_effect' => array( 'fade_up', 'fade_down', 'fade_left', 'fade_right' ),
				),
			)
		);

		$element->add_control(
			'imagint_isg_order',
			array(
				'label'     => __( 'Order', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'options'   => array(
					'forward' => __( 'First to last', 'elementor-addon' ),
					'reverse' => __( 'Last to first', 'elementor-addon' ),
					'center'  => __( 'From the middle outwards', 'elementor-addon' ),
					'edges'   => __( 'From the edges inwards', 'elementor-addon' ),
					'random'  => __( 'Random', 'elementor-addon' ),
				),
				'default'   => 'forward',
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_isg_easing',
			array(
				'label'     => __( 'Easing', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'options'   => array(
					'smooth' => __( 'Smooth (soft landing)', 'elementor-addon' ),
					'ease'   => __( 'Ease in-out', 'elementor-addon' ),
					'bounce' => __( 'Slight bounce', 'elementor-addon' ),
					'linear' => __( 'Linear', 'elementor-addon' ),
				),
				'default'   => 'smooth',
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_isg_offset',
			array(
				'label'       => __( 'Start When Visible (%)', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 50, 'step' => 5 ) ),
				'default'     => array( 'size' => 10 ),
				'description' => __( 'How far into the screen it must come before it starts. 0 = as soon as its top edge shows.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_isg_repeat',
			array(
				'label'       => __( 'Play Again Each Time', 'elementor-addon' ),
				'type'        => $manager::SWITCHER,
				'default'     => '',
				'description' => __( 'Off: it plays once. On: it plays again every time it scrolls back into view.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		if ( ! $widget ) {
			$element->add_control(
				'imagint_isg_selector',
				array(
					'label'       => __( 'Children Selector (optional)', 'elementor-addon' ),
					'type'        => $manager::TEXT,
					'placeholder' => '.my-card',
					'label_block' => true,
					'description' => __( 'Leave empty to use the direct children. Or type a CSS selector, for example .my-card, to animate those elements inside this container (the cards of a Loop Grid, for example).', 'elementor-addon' ),
					'separator'   => 'before',
					'condition'   => $on,
				)
			);
		}

		Imagint_Device_Switch::add_controls( $element, 'imagint_isg_', 'imagint-isg', $on );

		$element->end_controls_section();
	}

	/**
	 * Keep only characters a CSS selector needs, so nothing can break out of the style tag.
	 */
	public static function clean_selector( $selector ) {
		$selector = preg_replace( '/[^A-Za-z0-9_\-\.\#\s>\+~,\*:\(\)\[\]=\"\'\^\$\|]/', '', (string) $selector );
		$selector = trim( preg_replace( '/\s+/', ' ', $selector ) );
		return substr( $selector, 0, 200 );
	}

	/**
	 * CSS selector list for the children, each part starting with the container's own class.
	 */
	public static function children_css( $host_class, $custom ) {
		$parts = array();
		if ( '' !== $custom ) {
			foreach ( explode( ',', $custom ) as $part ) {
				$part = trim( $part );
				if ( '' !== $part ) {
					$parts[] = $host_class . ' ' . $part;
				}
			}
		}
		if ( ! $parts ) {
			foreach ( self::DEFAULT_CHILDREN as $part ) {
				$parts[] = $host_class . ' ' . $part;
			}
		}
		return $parts;
	}

	private static function size( $settings, $key, $min, $max, $default ) {
		$value = isset( $settings[ $key ]['size'] ) && is_numeric( $settings[ $key ]['size'] ) ? (int) $settings[ $key ]['size'] : $default;
		return max( $min, min( $max, $value ) );
	}

	/**
	 * The <style> tag that hides the children until the script is ready.
	 *
	 * @param string   $selector Children selector list (already safe).
	 * @param string[] $devices  Empty = every screen size. Otherwise only these sizes hide the children.
	 * @return string
	 */
	public static function hide_css( $selector, array $devices = array() ) {
		$rule = $selector . '{opacity:0;animation:imagint-isg-failsafe 0s linear 4s forwards}';
		if ( ! $devices ) {
			return '<style>@media (scripting:enabled){' . $rule . '}@keyframes imagint-isg-failsafe{to{opacity:1}}</style>';
		}
		$ranges = Imagint_Device_Switch::ranges();
		$css    = '';
		foreach ( Imagint_Device_Switch::DEVICES as $device ) {
			if ( in_array( $device, $devices, true ) ) {
				$css .= '@media (scripting:enabled) and ' . $ranges[ $device ] . '{' . $rule . '}';
			}
		}
		return '<style>' . $css . '@keyframes imagint-isg-failsafe{to{opacity:1}}</style>';
	}

	public function before_render( $element ) {
		$name = $element->get_name();
		if ( ! self::supports( $name ) ) {
			return;
		}
		if ( 'yes' !== $element->get_settings( 'imagint_isg_enable' ) ) {
			return;
		}
		// The editor and the preview show the content as it is.
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$plugin = \Elementor\Plugin::$instance;
			if ( ( isset( $plugin->editor ) && $plugin->editor->is_edit_mode() ) || ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() ) ) {
				return;
			}
		}

		$s = $element->get_settings_for_display();
		$this->enqueue_assets();

		$effects = self::effects();
		$effect  = isset( $s['imagint_isg_effect'], $effects[ $s['imagint_isg_effect'] ] ) ? $s['imagint_isg_effect'] : 'fade_up';
		$orders  = array( 'forward', 'reverse', 'center', 'edges', 'random' );
		$order   = isset( $s['imagint_isg_order'] ) && in_array( $s['imagint_isg_order'], $orders, true ) ? $s['imagint_isg_order'] : 'forward';
		$easings = array( 'smooth', 'ease', 'bounce', 'linear' );
		$easing  = isset( $s['imagint_isg_easing'] ) && in_array( $s['imagint_isg_easing'], $easings, true ) ? $s['imagint_isg_easing'] : 'smooth';
		$custom  = isset( self::WIDGET_ITEMS[ $name ] )
			? self::WIDGET_ITEMS[ $name ]
			: self::clean_selector( isset( $s['imagint_isg_selector'] ) ? $s['imagint_isg_selector'] : '' );

		$element->add_render_attribute(
			'_wrapper',
			array(
				'data-imagint-stagger' => '1',
				'data-isg-effect'      => $effect,
				'data-isg-order'       => $order,
				'data-isg-ease'        => $easing,
				'data-isg-step'        => (string) self::size( $s, 'imagint_isg_step', 0, 1000, 100 ),
				'data-isg-dur'         => (string) self::size( $s, 'imagint_isg_duration', 100, 3000, 700 ),
				'data-isg-delay'       => (string) self::size( $s, 'imagint_isg_delay', 0, 3000, 0 ),
				'data-isg-dist'        => (string) self::size( $s, 'imagint_isg_distance', 10, 200, 40 ),
				'data-isg-offset'      => (string) self::size( $s, 'imagint_isg_offset', 0, 50, 10 ),
				'data-isg-repeat'      => ! empty( $s['imagint_isg_repeat'] ) ? 'yes' : 'no',
				'data-isg-selector'    => $custom,
			)
		);

		// Screen sizes the effect is on for. Everywhere (the usual case) needs no limit at all.
		$devices    = Imagint_Device_Switch::allowed( $s, 'imagint_isg_' );
		$everywhere = Imagint_Device_Switch::is_everywhere( $devices );
		if ( ! $everywhere ) {
			$element->add_render_attribute( '_wrapper', 'data-isg-media', Imagint_Device_Switch::media( $devices ) );
		}

		// Hide the children right away (before the script runs) so they never flash.
		// Only where scripting works; and a 4 second safety net shows them if the script fails.
		$host     = '.elementor-element-' . preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $element->get_id() );
		$selector = implode( ',', self::children_css( $host . ':not(.imagint-isg-ready)', $custom ) );
		echo self::hide_css( $selector, $everywhere ? array() : $devices ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selector is whitelisted by clean_selector() and the element id is stripped to safe characters.
	}
}

new Imagint_Extend_Stagger();
