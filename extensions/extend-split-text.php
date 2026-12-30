<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Split Text Reveal
 *
 * Adds an Advanced > Split Text Reveal section to widgets and containers.
 * The text inside is split into letters, words or lines and animates in when it
 * scrolls into view: fade, fade up or down, slide up or down (masked), blur,
 * zoom, rotate or typewriter.
 *
 * The splitting is done in the browser (assets/split-text/split-text.js), so the
 * page HTML stays normal and search engines and screen readers read the real text.
 * Assets load only on pages that use it.
 */
class Imagint_Extend_Split_Text {

	const SCRIPT = 'imagint-split-text-js';
	const STYLE  = 'imagint-split-text-css';

	public function __construct() {
		// Widgets.
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );

		// Containers.
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );

		// Assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/frontend/widget/before_render', array( $this, 'maybe_enqueue' ) );
		add_action( 'elementor/frontend/container/before_render', array( $this, 'maybe_enqueue' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_assets' ) );
	}

	public function register_assets() {
		if ( ! wp_script_is( self::SCRIPT, 'registered' ) ) {
			wp_register_script(
				self::SCRIPT,
				Assets_Loader::url( 'assets/split-text/split-text.js' ),
				array( 'jquery', 'elementor-frontend' ),
				Assets_Loader::version( 'assets/split-text/split-text.js' ),
				true
			);
		}
		if ( ! wp_style_is( self::STYLE, 'registered' ) ) {
			wp_register_style(
				self::STYLE,
				Assets_Loader::url( 'assets/split-text/split-text.css' ),
				array(),
				Assets_Loader::version( 'assets/split-text/split-text.css' )
			);
		}
	}

	public function enqueue_assets() {
		$this->register_assets();
		wp_enqueue_script( self::SCRIPT );
		wp_enqueue_style( self::STYLE );
	}

	public function maybe_enqueue( $element ) {
		if ( 'yes' === $element->get_settings( 'ist_enable' ) ) {
			$this->enqueue_assets();
		}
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

	/**
	 * A control whose value the browser script can read.
	 */
	private function add( $element, $id, $args ) {
		$args['frontend_available'] = true;
		$element->add_control( $id, $args );
	}

	public function register_controls( $element, $args ) {
		// Register only once per element.
		if ( ! empty( $element->get_controls( 'ist_enable' ) ) ) {
			return;
		}

		$manager = \Elementor\Controls_Manager::class;
		$on      = array( 'ist_enable' => 'yes' );

		$element->start_controls_section(
			'imagint_split_text_section',
			array(
				'label' => __( 'Split Text Reveal', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		$this->add(
			$element,
			'ist_enable',
			array(
				'label'        => __( 'Enable Split Text Reveal', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'imagint-st-',
				'description'  => __( 'Animates the text inside this element, letter by letter, word by word or line by line, when it scrolls into view. On a container it animates every heading and paragraph inside.', 'elementor-addon' ),
			)
		);

		$this->add(
			$element,
			'ist_by',
			array(
				'label'     => __( 'Split Into', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'words',
				'options'   => array(
					'chars' => __( 'Letters', 'elementor-addon' ),
					'words' => __( 'Words', 'elementor-addon' ),
					'lines' => __( 'Lines (words on the same line move together)', 'elementor-addon' ),
				),
				'condition' => $on,
			)
		);

		$this->add(
			$element,
			'ist_effect',
			array(
				'label'     => __( 'Effect', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'fade-up',
				'options'   => array(
					'fade'       => __( 'Fade', 'elementor-addon' ),
					'fade-up'    => __( 'Fade up', 'elementor-addon' ),
					'fade-down'  => __( 'Fade down', 'elementor-addon' ),
					'slide-up'   => __( 'Slide up (from behind a mask)', 'elementor-addon' ),
					'slide-down' => __( 'Slide down (from behind a mask)', 'elementor-addon' ),
					'blur'       => __( 'Blur in', 'elementor-addon' ),
					'zoom'       => __( 'Zoom in', 'elementor-addon' ),
					'rotate'     => __( 'Rotate up', 'elementor-addon' ),
					'typewriter' => __( 'Typewriter (best with Letters)', 'elementor-addon' ),
				),
				'condition' => $on,
			)
		);

		$this->add(
			$element,
			'ist_duration',
			array(
				'label'      => __( 'Duration of Each Piece (s)', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 3,
						'step' => 0.05,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 0.7,
				),
				'condition'  => $on,
			)
		);

		$this->add(
			$element,
			'ist_stagger',
			array(
				'label'       => __( 'Delay Between Pieces (ms)', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 0,
				'max'         => 1000,
				'step'        => 5,
				'placeholder' => '30 letters / 70 words / 120 lines',
				'description' => __( 'Leave empty for a good default for the split you chose.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		$this->add(
			$element,
			'ist_max_total',
			array(
				'label'       => __( 'Longest Total Wait (s)', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 0,
				'max'         => 10,
				'step'        => 0.1,
				'default'     => 1.6,
				'description' => __( 'A long paragraph speeds up so the last piece never starts later than this. 0 = no limit.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		$this->add(
			$element,
			'ist_order',
			array(
				'label'     => __( 'Order', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'forward',
				'options'   => array(
					'forward'  => __( 'Start to end', 'elementor-addon' ),
					'backward' => __( 'End to start', 'elementor-addon' ),
					'center'   => __( 'Middle outwards', 'elementor-addon' ),
					'edges'    => __( 'Edges inwards', 'elementor-addon' ),
					'random'   => __( 'Random', 'elementor-addon' ),
				),
				'condition' => $on,
			)
		);

		$this->add(
			$element,
			'ist_ease',
			array(
				'label'     => __( 'Easing', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'smooth',
				'options'   => array(
					'smooth'      => __( 'Smooth', 'elementor-addon' ),
					'expo-out'    => __( 'Fast start, long glide', 'elementor-addon' ),
					'ease-out'    => __( 'Ease out', 'elementor-addon' ),
					'ease-in-out' => __( 'Ease in and out', 'elementor-addon' ),
					'back-out'    => __( 'Small overshoot', 'elementor-addon' ),
					'linear'      => __( 'Linear', 'elementor-addon' ),
				),
				'condition' => $on,
			)
		);

		$this->add(
			$element,
			'ist_distance',
			array(
				'label'      => __( 'Travel Distance (em)', 'elementor-addon' ),
				'type'       => $manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 3,
						'step' => 0.05,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 0.6,
				),
				'description' => __( 'For Fade up, Fade down and Rotate up. 1 = the height of one letter.', 'elementor-addon' ),
				'condition'  => array(
					'ist_enable' => 'yes',
					'ist_effect' => array( 'fade-up', 'fade-down', 'rotate' ),
				),
			)
		);

		$this->add(
			$element,
			'ist_delay',
			array(
				'label'       => __( 'Start Delay (s)', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 0,
				'max'         => 10,
				'step'        => 0.1,
				'default'     => 0,
				'condition'   => $on,
			)
		);

		$this->add(
			$element,
			'ist_start',
			array(
				'label'       => __( 'Start When It Reaches (% of the screen height)', 'elementor-addon' ),
				'type'        => $manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array(
					'%' => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'default'     => array(
					'unit' => '%',
					'size' => 85,
				),
				'description' => __( '85% means it starts when the top of the element is 15% up from the bottom of the screen. 100% starts as soon as one pixel shows.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		$this->add(
			$element,
			'ist_repeat',
			array(
				'label'        => __( 'Play Again Each Time It Scrolls Into View', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => $on,
			)
		);

		$this->add(
			$element,
			'ist_respect_motion',
			array(
				'label'        => __( 'Respect "Reduce Motion"', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Visitors who asked their device for less motion just see the text, with no animation.', 'elementor-addon' ),
				'condition'    => $on,
			)
		);

		$this->add(
			$element,
			'ist_selector',
			array(
				'label'       => __( 'Only Animate These (CSS selector)', 'elementor-addon' ),
				'type'        => $manager::TEXT,
				'placeholder' => 'h1, h2, h3, h4, h5, h6, p, li, blockquote',
				'description' => __( 'Optional. Leave empty to animate headings, paragraphs, list items, quotes and button text inside this element. For example ".intro" animates only elements with the class "intro".', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'ist_note',
			array(
				'type'            => $manager::RAW_HTML,
				'raw'             => esc_html__( 'Tip: Letters on long paragraphs can look busy. Words or Lines read better there; use Letters for short headings. Inline links and bold text are kept.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => $on,
			)
		);

		$element->end_controls_section();
	}
}

new Imagint_Extend_Split_Text();
