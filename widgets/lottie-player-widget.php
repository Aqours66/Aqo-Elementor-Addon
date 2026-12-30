<?php
/**
 * Lottie Animation Widget (scroll-controlled or on hover)
 *
 * Plays a Lottie (.json) animation and lets the visitor drive it:
 *
 *  - Scroll:           the animation is scrubbed by the scroll position, both ways.
 *  - Hover:            plays when the mouse enters (play/pause, play/rewind,
 *                      restart, or loop while hovered). The hover area can be
 *                      the animation itself or its whole container, so a card
 *                      can animate its icon.
 *  - When in viewport: plays by itself when it scrolls into view.
 *  - On page load:     plays straight away.
 *
 * The animation comes from a built-in example, a URL, the media library or
 * pasted JSON. Pasted / built-in JSON is validated and printed inline; a URL or
 * media file is fetched by the browser. With prefers-reduced-motion a still
 * frame is shown and nothing plays.
 *
 * The widget name is "lottie_player" (not "lottie") so it never clashes with
 * Elementor Pro's own Lottie widget when both are installed.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Lottie_Player_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'lottie_player';
	}

	public function get_title() {
		return __( 'Lottie Animation', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-lottie';
	}

	public function get_keywords() {
		return array( 'lottie', 'animation', 'json', 'bodymovin', 'scroll', 'hover', 'motion', 'icon', 'after effects' );
	}

	public function get_script_depends(): array {
		return array( 'lottie-player-script' );
	}

	public function get_style_depends(): array {
		return array( 'lottie-player-style' );
	}

	/**
	 * Built-in animations so the widget shows something straight away.
	 *
	 * @return array slug => array( label, lottie data as array )
	 */
	private static function presets() {
		$ease_in  = array(
			'x' => array( 0.4 ),
			'y' => array( 1 ),
		);
		$ease_out = array(
			'x' => array( 0.6 ),
			'y' => array( 0 ),
		);
		$ease_in3  = array(
			'x' => array( 0.5, 0.5, 0.5 ),
			'y' => array( 1, 1, 1 ),
		);
		$ease_out3 = array(
			'x' => array( 0.5, 0.5, 0.5 ),
			'y' => array( 0, 0, 0 ),
		);

		$transform = function ( $nm = 'Transform' ) {
			return array(
				'ty' => 'tr',
				'p'  => array( 'a' => 0, 'k' => array( 0, 0 ) ),
				'a'  => array( 'a' => 0, 'k' => array( 0, 0 ) ),
				's'  => array( 'a' => 0, 'k' => array( 100, 100 ) ),
				'r'  => array( 'a' => 0, 'k' => 0 ),
				'o'  => array( 'a' => 0, 'k' => 100 ),
				'sk' => array( 'a' => 0, 'k' => 0 ),
				'sa' => array( 'a' => 0, 'k' => 0 ),
				'nm' => $nm,
			);
		};

		$layer_ks = function ( $scale ) {
			return array(
				'o' => array( 'a' => 0, 'k' => 100 ),
				'r' => array( 'a' => 0, 'k' => 0 ),
				'p' => array( 'a' => 0, 'k' => array( 100, 100, 0 ) ),
				'a' => array( 'a' => 0, 'k' => array( 0, 0, 0 ) ),
				's' => $scale,
			);
		};

		$stroke = function ( $width ) {
			return array(
				'ty' => 'st',
				'c'  => array( 'a' => 0, 'k' => array( 0.4235, 0.3608, 0.9059, 1 ) ), // #6c5ce7
				'o'  => array( 'a' => 0, 'k' => 100 ),
				'w'  => array( 'a' => 0, 'k' => $width ),
				'lc' => 2,
				'lj' => 2,
				'nm' => 'Stroke',
			);
		};

		$trim = function ( $from, $to ) use ( $ease_in, $ease_out ) {
			return array(
				'ty' => 'tm',
				's'  => array( 'a' => 0, 'k' => 0 ),
				'e'  => array(
					'a' => 1,
					'k' => array(
						array(
							'i' => $ease_in,
							'o' => $ease_out,
							't' => 0,
							's' => array( 0 ),
						),
						array(
							'i' => $ease_in,
							'o' => $ease_out,
							't' => $from,
							's' => array( 0 ),
						),
						array(
							't' => $to,
							's' => array( 100 ),
						),
					),
				),
				'o'  => array( 'a' => 0, 'k' => 0 ),
				'm'  => 1,
				'nm' => 'Trim',
			);
		};

		$check = array(
			'v'      => '5.7.0',
			'fr'     => 30,
			'ip'     => 0,
			'op'     => 60,
			'w'      => 200,
			'h'      => 200,
			'nm'     => 'Check',
			'ddd'    => 0,
			'assets' => array(),
			'layers' => array(
				array(
					'ddd'    => 0,
					'ind'    => 1,
					'ty'     => 4,
					'nm'     => 'check',
					'sr'     => 1,
					'ks'     => $layer_ks( array( 'a' => 0, 'k' => array( 100, 100, 100 ) ) ),
					'ao'     => 0,
					'shapes' => array(
						array(
							'ty' => 'gr',
							'nm' => 'Tick',
							'it' => array(
								array(
									'ty' => 'sh',
									'ks' => array(
										'a' => 0,
										'k' => array(
											'i' => array( array( 0, 0 ), array( 0, 0 ), array( 0, 0 ) ),
											'o' => array( array( 0, 0 ), array( 0, 0 ), array( 0, 0 ) ),
											'v' => array( array( -38, 2 ), array( -12, 28 ), array( 40, -30 ) ),
											'c' => false,
										),
									),
									'nm' => 'Path',
								),
								$trim( 22, 48 ),
								$stroke( 12 ),
								$transform(),
							),
						),
						array(
							'ty' => 'gr',
							'nm' => 'Ring',
							'it' => array(
								array(
									'ty' => 'el',
									'p'  => array( 'a' => 0, 'k' => array( 0, 0 ) ),
									's'  => array( 'a' => 0, 'k' => array( 170, 170 ) ),
									'd'  => 1,
									'nm' => 'Ellipse',
								),
								$trim( 0, 30 ),
								$stroke( 10 ),
								$transform(),
							),
						),
					),
					'ip'     => 0,
					'op'     => 60,
					'st'     => 0,
					'bm'     => 0,
				),
			),
		);

		$pulse = array(
			'v'      => '5.7.0',
			'fr'     => 30,
			'ip'     => 0,
			'op'     => 60,
			'w'      => 200,
			'h'      => 200,
			'nm'     => 'Pulse',
			'ddd'    => 0,
			'assets' => array(),
			'layers' => array(
				array(
					'ddd'    => 0,
					'ind'    => 1,
					'ty'     => 4,
					'nm'     => 'dot',
					'sr'     => 1,
					'ks'     => $layer_ks(
						array(
							'a' => 1,
							'k' => array(
								array(
									'i' => $ease_in3,
									'o' => $ease_out3,
									't' => 0,
									's' => array( 55, 55, 100 ),
								),
								array(
									'i' => $ease_in3,
									'o' => $ease_out3,
									't' => 30,
									's' => array( 100, 100, 100 ),
								),
								array(
									't' => 60,
									's' => array( 55, 55, 100 ),
								),
							),
						)
					),
					'ao'     => 0,
					'shapes' => array(
						array(
							'ty' => 'gr',
							'nm' => 'Dot',
							'it' => array(
								array(
									'ty' => 'el',
									'p'  => array( 'a' => 0, 'k' => array( 0, 0 ) ),
									's'  => array( 'a' => 0, 'k' => array( 140, 140 ) ),
									'd'  => 1,
									'nm' => 'Ellipse',
								),
								array(
									'ty' => 'fl',
									'c'  => array( 'a' => 0, 'k' => array( 0.4235, 0.3608, 0.9059, 1 ) ),
									'o'  => array( 'a' => 0, 'k' => 100 ),
									'r'  => 1,
									'nm' => 'Fill',
								),
								$transform(),
							),
						),
					),
					'ip'     => 0,
					'op'     => 60,
					'st'     => 0,
					'bm'     => 0,
				),
			),
		);

		return array(
			'check' => array( __( 'Check mark (draws itself)', 'elementor-addon' ), $check ),
			'pulse' => array( __( 'Pulsing dot (loops)', 'elementor-addon' ), $pulse ),
		);
	}

	protected function register_controls() {

		/* ---------------- Content: Animation ---------------- */
		$this->start_controls_section(
			'section_lottie',
			array(
				'label' => __( 'Animation', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'preset' => __( 'Built-in example', 'elementor-addon' ),
					'upload' => __( 'Upload / media library (.json)', 'elementor-addon' ),
					'url'    => __( 'External URL (.json)', 'elementor-addon' ),
					'code'   => __( 'Paste JSON', 'elementor-addon' ),
				),
				'default' => 'preset',
			)
		);

		$preset_options = array();
		foreach ( self::presets() as $slug => $preset ) {
			$preset_options[ $slug ] = $preset[0];
		}

		$this->add_control(
			'preset',
			array(
				'label'     => __( 'Example', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => $preset_options,
				'default'   => 'check',
				'condition' => array( 'source' => 'preset' ),
			)
		);

		$this->add_control(
			'lottie_file',
			array(
				'label'       => __( 'Lottie JSON File', 'elementor-addon' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'application/json' ),
				'description' => __( 'Only Lottie .json files work (not the compressed .lottie format). Administrators can upload them to the media library; other users should use an URL.', 'elementor-addon' ),
				'condition'   => array( 'source' => 'upload' ),
			)
		);

		$this->add_control(
			'lottie_url',
			array(
				'label'         => __( 'JSON URL', 'elementor-addon' ),
				'type'          => Controls_Manager::URL,
				'options'       => false,
				'label_block'   => true,
				'placeholder'   => 'https://example.com/animation.json',
				'description'   => __( 'The server must allow the file to be loaded from this site (CORS), or host it on your own domain.', 'elementor-addon' ),
				'dynamic'       => array( 'active' => true ),
				'condition'     => array( 'source' => 'url' ),
			)
		);

		$this->add_control(
			'lottie_code',
			array(
				'label'       => __( 'Lottie JSON', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 10,
				'description' => __( 'Paste the whole animation JSON (from LottieFiles or After Effects / Bodymovin). Keep it small: it is stored in the page.', 'elementor-addon' ),
				'condition'   => array( 'source' => 'code' ),
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'       => __( 'Accessible Label (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => __( 'Leave empty if the animation is only decoration. It is then hidden from screen readers.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Playback ---------------- */
		$this->start_controls_section(
			'section_playback',
			array(
				'label' => __( 'Playback', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Play When', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'scroll'   => __( 'Scrolling (follows the scroll)', 'elementor-addon' ),
					'hover'    => __( 'Mouse hovers it', 'elementor-addon' ),
					'viewport' => __( 'It enters the viewport (automatic)', 'elementor-addon' ),
					'load'     => __( 'Page loads', 'elementor-addon' ),
				),
				'default' => 'scroll',
			)
		);

		/* Scroll */
		$this->add_control(
			'scroll_start',
			array(
				'label'       => __( 'Start At (% of screen height)', 'elementor-addon' ),
				'description' => __( 'The animation starts when the top of it reaches this line, measured from the top of the screen.', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array(
					'%' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'     => array(
					'unit' => '%',
					'size' => 90,
				),
				'condition'   => array( 'trigger' => 'scroll' ),
			)
		);

		$this->add_control(
			'scroll_end',
			array(
				'label'       => __( 'Finish At (% of screen height)', 'elementor-addon' ),
				'description' => __( 'The animation is complete when the bottom of it reaches this line.', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array(
					'%' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'     => array(
					'unit' => '%',
					'size' => 30,
				),
				'condition'   => array( 'trigger' => 'scroll' ),
			)
		);

		$this->add_control(
			'scroll_smooth',
			array(
				'label'        => __( 'Smooth Following', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'trigger' => 'scroll' ),
			)
		);

		/* Hover */
		$this->add_control(
			'hover_mode',
			array(
				'label'     => __( 'On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'play_pause'   => __( 'Play, pause when the mouse leaves', 'elementor-addon' ),
					'play_reverse' => __( 'Play, rewind when the mouse leaves', 'elementor-addon' ),
					'restart'      => __( 'Restart from the beginning every time', 'elementor-addon' ),
					'loop'         => __( 'Loop while hovered, pause on leave', 'elementor-addon' ),
				),
				'default'   => 'play_reverse',
				'condition' => array( 'trigger' => 'hover' ),
			)
		);

		$this->add_control(
			'hover_area',
			array(
				'label'       => __( 'Hover Area', 'elementor-addon' ),
				'description' => __( '"Parent container" lets a whole card or column trigger the animation.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'self'      => __( 'The animation itself', 'elementor-addon' ),
					'container' => __( 'Parent container', 'elementor-addon' ),
				),
				'default'     => 'self',
				'condition'   => array( 'trigger' => 'hover' ),
			)
		);

		/* Automatic */
		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'trigger' => array( 'viewport', 'load' ) ),
			)
		);

		$this->add_control(
			'repeat',
			array(
				'label'        => __( 'Play Again Every Time It Enters', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'trigger' => 'viewport' ),
			)
		);

		$this->add_control(
			'threshold',
			array(
				'label'       => __( 'Start When This Much Is Visible', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array(
					'%' => array(
						'min' => 5,
						'max' => 100,
					),
				),
				'default'     => array(
					'unit' => '%',
					'size' => 30,
				),
				'condition'   => array( 'trigger' => 'viewport' ),
			)
		);

		$this->add_control(
			'delay',
			array(
				'label'      => __( 'Delay (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 0,
						'max'  => 3000,
						'step' => 50,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 0,
				),
				'condition'  => array( 'trigger' => array( 'viewport', 'load' ) ),
			)
		);

		/* Shared */
		$this->add_control(
			'speed',
			array(
				'label'      => __( 'Speed', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 4,
						'step' => 0.1,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 1,
				),
				'condition'  => array( 'trigger!' => 'scroll' ),
				'separator'  => 'before',
			)
		);

		$this->add_control(
			'range_from',
			array(
				'label'       => __( 'Play From (% of the animation)', 'elementor-addon' ),
				'description' => __( 'Use these two to play or scrub only part of the animation.', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array(
					'%' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'     => array(
					'unit' => '%',
					'size' => 0,
				),
			)
		);

		$this->add_control(
			'range_to',
			array(
				'label'      => __( 'Play To (% of the animation)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 100,
				),
			)
		);

		$this->add_control(
			'reverse',
			array(
				'label'        => __( 'Play Backwards', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'still_frame',
			array(
				'label'       => __( 'Still Frame (% of the animation)', 'elementor-addon' ),
				'description' => __( 'Shown to visitors who prefer reduced motion, and while the animation file is loading.', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array(
					'%' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'     => array(
					'unit' => '%',
					'size' => 100,
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style_lottie',
			array(
				'label' => __( 'Animation', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'lottie_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px', 'vw' ),
				'range'      => array(
					'%'  => array(
						'min' => 5,
						'max' => 100,
					),
					'px' => array(
						'min' => 20,
						'max' => 1600,
					),
					'vw' => array(
						'min' => 5,
						'max' => 100,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 100,
				),
				'selectors'  => array(
					'{{WRAPPER}} .lotp-anim' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'lottie_align',
			array(
				'label'                => __( 'Alignment', 'elementor-addon' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'              => 'center',
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array(
					'{{WRAPPER}} .lotp-root' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'lottie_opacity',
			array(
				'label'     => __( 'Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .lotp-anim' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->add_control(
			'lottie_fit',
			array(
				'label'       => __( 'Fit Inside the Box', 'elementor-addon' ),
				'description' => __( 'Only matters if the box is not the same shape as the animation.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'xMidYMid meet'  => __( 'Contain', 'elementor-addon' ),
					'xMidYMid slice' => __( 'Cover (crop)', 'elementor-addon' ),
					'none'           => __( 'Stretch', 'elementor-addon' ),
				),
				'default'     => 'xMidYMid meet',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$source   = isset( $settings['source'] ) ? $settings['source'] : 'preset';

		$data = null; // Decoded animation (preset / pasted JSON).
		$url  = '';   // Remote file (media library / URL).

		if ( 'preset' === $source ) {
			$presets = self::presets();
			$key     = isset( $settings['preset'] ) && isset( $presets[ $settings['preset'] ] ) ? $settings['preset'] : 'check';
			$data    = $presets[ $key ][1];
		} elseif ( 'code' === $source ) {
			$data = self::parse_lottie( isset( $settings['lottie_code'] ) ? (string) $settings['lottie_code'] : '' );
		} elseif ( 'upload' === $source ) {
			if ( ! empty( $settings['lottie_file']['url'] ) ) {
				$url = esc_url_raw( $settings['lottie_file']['url'], array( 'http', 'https' ) );
			}
		} else {
			if ( ! empty( $settings['lottie_url']['url'] ) ) {
				$url = esc_url_raw( $settings['lottie_url']['url'], array( 'http', 'https' ) );
			}
		}

		if ( null === $data && '' === $url ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Choose a Lottie animation (built-in example, media file, URL or pasted JSON) to start.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$trigger = in_array( $settings['trigger'], array( 'scroll', 'hover', 'viewport', 'load' ), true ) ? $settings['trigger'] : 'scroll';

		$modes      = array( 'play_pause', 'play_reverse', 'restart', 'loop' );
		$hover_mode = in_array( $settings['hover_mode'], $modes, true ) ? $settings['hover_mode'] : 'play_reverse';
		$fit        = in_array( $settings['lottie_fit'], array( 'xMidYMid meet', 'xMidYMid slice', 'none' ), true ) ? $settings['lottie_fit'] : 'xMidYMid meet';

		$from = max( 0, min( 100, $this->num( $settings['range_from'], 0 ) ) );
		$to   = max( 0, min( 100, $this->num( $settings['range_to'], 100 ) ) );

		$config = array(
			'trigger'     => $trigger,
			'src'         => $url,
			'scrollStart' => $this->num( $settings['scroll_start'], 90 ),
			'scrollEnd'   => $this->num( $settings['scroll_end'], 30 ),
			'smooth'      => 'yes' === $settings['scroll_smooth'],
			'hoverMode'   => $hover_mode,
			'hoverArea'   => 'container' === $settings['hover_area'] ? 'container' : 'self',
			'loop'        => 'yes' === $settings['loop'],
			'repeat'      => 'yes' === $settings['repeat'],
			'threshold'   => max( 0.01, min( 1, $this->num( $settings['threshold'], 30 ) / 100 ) ),
			'delay'       => max( 0, $this->num( $settings['delay'], 0 ) ),
			'speed'       => max( 0.1, min( 4, $this->num( $settings['speed'], 1 ) ) ),
			'from'        => $from / 100,
			'to'          => $to / 100,
			'reverse'     => 'yes' === $settings['reverse'],
			'still'       => max( 0, min( 100, $this->num( $settings['still_frame'], 100 ) ) ) / 100,
			'fit'         => $fit,
		);

		$anim_attrs = ' class="lotp-anim"';
		if ( ! empty( $settings['aria_label'] ) ) {
			$anim_attrs .= ' role="img" aria-label="' . esc_attr( $settings['aria_label'] ) . '"';
		} else {
			$anim_attrs .= ' aria-hidden="true"';
		}

		// Reserve the right amount of space before the file loads, so the page does not jump.
		if ( is_array( $data ) && ! empty( $data['w'] ) && ! empty( $data['h'] ) ) {
			$anim_attrs .= ' style="aspect-ratio:' . esc_attr( (float) $data['w'] . ' / ' . (float) $data['h'] ) . '"';
		}

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div class="lotp-root lotp-pending" data-config="' . esc_attr( wp_json_encode( $config ) ) . '">';
		echo '<div' . $anim_attrs . '></div>';
		if ( is_array( $data ) ) {
			// JSON_HEX_* keeps "</script>" and "&" from ever ending the tag early.
			echo '<script type="application/json" class="lotp-data">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
		}
		echo '</div>';
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Turn pasted text into a Lottie array, or null if it is not a Lottie file.
	 *
	 * @param string $raw Pasted JSON.
	 * @return array|null
	 */
	public static function parse_lottie( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw || strlen( $raw ) > 2097152 ) {
			return null;
		}
		$data = json_decode( $raw, true );
		return self::is_lottie( $data ) ? $data : null;
	}

	/**
	 * A Lottie animation always has a "layers" list and a size.
	 *
	 * @param mixed $data Decoded JSON.
	 * @return bool
	 */
	public static function is_lottie( $data ) {
		return is_array( $data )
			&& isset( $data['layers'] ) && is_array( $data['layers'] )
			&& isset( $data['w'], $data['h'] )
			&& isset( $data['fr'] );
	}

	/**
	 * Read a SLIDER control value as a float, with a fallback.
	 */
	private function num( $control, $fallback ) {
		if ( is_array( $control ) && isset( $control['size'] ) && '' !== $control['size'] ) {
			return (float) $control['size'];
		}
		return (float) $fallback;
	}
}
