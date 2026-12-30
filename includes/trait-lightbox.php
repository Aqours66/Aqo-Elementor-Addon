<?php
/**
 * Lightbox trait
 *
 * Lets a gallery-style widget open its images in the shared Imagint Lightbox
 * (assets/lightbox/). A widget needs three things:
 *
 *   1. `use \Imagint_Lightbox_Support;`
 *   2. `$this->register_lightbox_controls();` at the end of register_controls()
 *   3. (optional) override imagint_lightbox_selectors() to say which elements
 *      are the gallery items — by default every <img> inside the widget.
 *
 * The widget's render() does not change: Imagint_Lightbox (class-lightbox.php)
 * adds the settings to the widget wrapper as data-imagint-lb, and
 * lightbox.js does the rest.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Lightbox_Support {

	/**
	 * Which elements are gallery items. Override in the widget.
	 *
	 * Keys (all optional):
	 *   item        CSS selector of the images/tiles that make up the gallery.
	 *   trigger     CSS selector of what opens the viewer when clicked
	 *               (defaults to item). Use it when only some items should
	 *               respond, e.g. the active slide of a coverflow.
	 *   exclude     CSS selector of items to leave out (clones, hidden items).
	 *   visibleOnly false = include items that are not currently displayed
	 *               (sliders that hide inactive slides).
	 *   itemsAttr   Name of an attribute holding the full image list as JSON,
	 *               for images that are not in the DOM.
	 *
	 * @return array
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item' => 'img',
		);
	}

	/**
	 * Is the lightbox turned on for this widget instance?
	 * Widgets that already had their own on/off switch override this.
	 *
	 * @param array $settings Widget settings.
	 * @return bool
	 */
	protected function imagint_lightbox_enabled( $settings ) {
		return isset( $settings['imagint_lb'] ) && 'yes' === $settings['imagint_lb'];
	}

	/**
	 * Settings handed to lightbox.js (null = lightbox is off).
	 * Called by Imagint_Lightbox before the widget wrapper is printed.
	 *
	 * @return array|null
	 */
	public function get_imagint_lightbox_config() {
		$s = $this->get_settings_for_display();

		if ( ! $this->imagint_lightbox_enabled( $s ) ) {
			return null;
		}

		// A switcher that is turned off is saved as '' (not 'no'), so only a key that
		// is missing altogether (widget saved before this feature) falls back to the default.
		$yes = function ( $key, $default = 'yes' ) use ( $s ) {
			if ( array_key_exists( $key, $s ) ) {
				return 'yes' === $s[ $key ];
			}
			return 'yes' === $default;
		};

		$effect = isset( $s['imagint_lb_effect'] ) ? $s['imagint_lb_effect'] : 'slide';
		if ( ! in_array( $effect, array( 'slide', 'fade', 'zoom' ), true ) ) {
			$effect = 'slide';
		}

		$interval = isset( $s['imagint_lb_interval'] ) && '' !== $s['imagint_lb_interval'] ? (float) $s['imagint_lb_interval'] : 4;

		$config = array(
			'caption'       => $yes( 'imagint_lb_caption' ),
			'counter'       => $yes( 'imagint_lb_counter' ),
			'thumbs'        => $yes( 'imagint_lb_thumbs' ),
			'zoom'          => $yes( 'imagint_lb_zoom' ),
			'loop'          => $yes( 'imagint_lb_loop' ),
			'fullscreen'    => $yes( 'imagint_lb_fullscreen' ),
			'download'      => $yes( 'imagint_lb_download', 'no' ),
			'slideshow'     => $yes( 'imagint_lb_slideshow', 'no' ),
			'interval'      => max( 1, $interval ),
			'effect'        => $effect,
			'backdropClose' => $yes( 'imagint_lb_backdrop_close' ),
			'bg'            => isset( $s['imagint_lb_bg'] ) ? (string) $s['imagint_lb_bg'] : '',
			'ui'            => isset( $s['imagint_lb_ui'] ) ? (string) $s['imagint_lb_ui'] : '',
			'accent'        => isset( $s['imagint_lb_accent'] ) ? (string) $s['imagint_lb_accent'] : '',
			'blur'          => isset( $s['imagint_lb_blur']['size'] ) && '' !== $s['imagint_lb_blur']['size'] ? (float) $s['imagint_lb_blur']['size'] : null,
		);

		return array_merge( $config, $this->imagint_lightbox_selectors() );
	}

	/**
	 * Controls: a "Lightbox" section in the Content tab and one in the Style tab.
	 *
	 * @param array $args {
	 *     @type bool   $toggle    Add an on/off switch (default true). Pass false when
	 *                             the widget already has its own switch.
	 *     @type string $default   Default of the switch: 'yes' or 'no' (default 'no',
	 *                             so existing pages keep behaving as before).
	 *     @type array  $condition  Condition for both sections (use with $toggle = false).
	 *     @type array  $conditions Elementor 'conditions' (AND/OR terms) for both sections,
	 *                              when a plain $condition array is not enough.
	 * }
	 */
	protected function register_lightbox_controls( array $args = array() ) {
		$args = array_merge(
			array(
				'toggle'     => true,
				'default'    => 'no',
				'condition'  => array(),
				'conditions' => array(),
			),
			$args
		);

		$on = $args['toggle'] ? array( 'imagint_lb' => 'yes' ) : $args['condition'];

		/* ---------------- Content tab ---------------- */
		$this->start_controls_section(
			'imagint_lb_section',
			array(
				'label'     => __( 'Lightbox', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => $args['toggle'] ? array() : $args['condition'],
			) + $this->imagint_lightbox_section_conditions( $args )
		);

		if ( $args['toggle'] ) {
			$this->add_control(
				'imagint_lb',
				array(
					'label'        => __( 'Open images in lightbox', 'elementor-addon' ),
					'type'         => Controls_Manager::SWITCHER,
					'label_on'     => __( 'Yes', 'elementor-addon' ),
					'label_off'    => __( 'No', 'elementor-addon' ),
					'return_value' => 'yes',
					'default'      => $args['default'],
				)
			);
		}

		$this->add_control(
			'imagint_lb_effect',
			array(
				'label'     => __( 'Transition', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'slide',
				'options'   => array(
					'slide' => __( 'Slide', 'elementor-addon' ),
					'fade'  => __( 'Fade', 'elementor-addon' ),
					'zoom'  => __( 'Zoom', 'elementor-addon' ),
				),
				'condition' => $args['toggle'] ? $on : array(),
			)
		);

		$switches = array(
			'imagint_lb_caption'        => array( __( 'Show caption', 'elementor-addon' ), 'yes' ),
			'imagint_lb_counter'        => array( __( 'Show counter (3 / 12)', 'elementor-addon' ), 'yes' ),
			'imagint_lb_thumbs'         => array( __( 'Show thumbnail strip', 'elementor-addon' ), 'yes' ),
			'imagint_lb_zoom'           => array( __( 'Zoom & pan', 'elementor-addon' ), 'yes' ),
			'imagint_lb_loop'           => array( __( 'Loop around', 'elementor-addon' ), 'yes' ),
			'imagint_lb_fullscreen'     => array( __( 'Fullscreen button', 'elementor-addon' ), 'yes' ),
			'imagint_lb_download'       => array( __( 'Download button', 'elementor-addon' ), 'no' ),
			'imagint_lb_slideshow'      => array( __( 'Slideshow button', 'elementor-addon' ), 'no' ),
			'imagint_lb_backdrop_close' => array( __( 'Close on backdrop click', 'elementor-addon' ), 'yes' ),
		);

		foreach ( $switches as $id => $info ) {
			$this->add_control(
				$id,
				array(
					'label'        => $info[0],
					'type'         => Controls_Manager::SWITCHER,
					'label_on'     => __( 'Yes', 'elementor-addon' ),
					'label_off'    => __( 'No', 'elementor-addon' ),
					'return_value' => 'yes',
					'default'      => $info[1],
					'condition'    => $args['toggle'] ? $on : array(),
				)
			);

			if ( 'imagint_lb_slideshow' === $id ) {
				$this->add_control(
					'imagint_lb_interval',
					array(
						'label'     => __( 'Slideshow speed (seconds)', 'elementor-addon' ),
						'type'      => Controls_Manager::NUMBER,
						'default'   => 4,
						'min'       => 1,
						'max'       => 30,
						'step'      => 0.5,
						'condition' => array_merge( $args['toggle'] ? $on : array(), array( 'imagint_lb_slideshow' => 'yes' ) ),
					)
				);
			}
		}

		$this->end_controls_section();

		/* ---------------- Style tab ---------------- */
		// The viewer lives in <body>, outside the widget, so these values are
		// passed to it as settings instead of {{WRAPPER}} selectors.
		$this->start_controls_section(
			'imagint_lb_style_section',
			array(
				'label'     => __( 'Lightbox', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $args['toggle'] ? array() : $args['condition'],
			) + $this->imagint_lightbox_section_conditions( $args )
		);

		$this->add_control(
			'imagint_lb_bg',
			array(
				'label'     => __( 'Overlay color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(8,9,13,0.94)',
				'condition' => $args['toggle'] ? $on : array(),
			)
		);

		$this->add_control(
			'imagint_lb_ui',
			array(
				'label'     => __( 'Buttons & text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'condition' => $args['toggle'] ? $on : array(),
			)
		);

		$this->add_control(
			'imagint_lb_accent',
			array(
				'label'     => __( 'Accent color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6c8cff',
				'condition' => $args['toggle'] ? $on : array(),
			)
		);

		$this->add_control(
			'imagint_lb_blur',
			array(
				'label'      => __( 'Background blur', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'condition'  => $args['toggle'] ? $on : array(),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Section-level 'conditions' key (empty array when not used).
	 */
	private function imagint_lightbox_section_conditions( array $args ) {
		return ! empty( $args['conditions'] ) ? array( 'conditions' => $args['conditions'] ) : array();
	}
}
