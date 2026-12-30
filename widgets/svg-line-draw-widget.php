<?php
/**
 * SVG Line Draw Widget
 *
 * Draws an SVG as if it were being drawn by hand (stroke-dashoffset). The
 * drawing can be triggered in five ways:
 *
 *  - Scroll:           the line follows the scroll position (scrubbed, both ways).
 *  - When in viewport: draws by itself once the SVG enters the screen
 *                      (optionally every time it enters).
 *  - On page load:     draws straight away.
 *  - On hover:         draws on mouse enter, optionally erases on leave.
 *  - Loop:             draws, holds, erases, repeats (while visible).
 *
 * The SVG comes from a built-in preset, the media library, or pasted code.
 * It is always sanitised with wp_kses before it is printed inline.
 * With prefers-reduced-motion the finished drawing is shown, with no animation.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Svg_Line_Draw_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'svg_line_draw';
	}

	public function get_title() {
		return __( 'SVG Line Draw', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-draw-polygon';
	}

	public function get_keywords() {
		return array( 'svg', 'line', 'draw', 'stroke', 'path', 'animation', 'scroll', 'underline', 'icon', 'logo' );
	}

	public function get_script_depends(): array {
		return array( 'svg-line-draw-script' );
	}

	public function get_style_depends(): array {
		return array( 'svg-line-draw-style' );
	}

	/**
	 * Built-in SVGs so the widget shows something straight away.
	 *
	 * @return array slug => array( label, markup )
	 */
	private static function presets() {
		return array(
			'wave'   => array(
				__( 'Wavy underline', 'elementor-addon' ),
				'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 60"><path d="M10 30 Q 35 5 60 30 T 110 30 T 160 30 T 210 30 T 260 30 T 310 30 T 360 30 T 390 30" fill="none" stroke="#6c5ce7" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			),
			'circle' => array(
				__( 'Hand-drawn circle', 'elementor-addon' ),
				'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 160"><path d="M262 60 C 270 100 220 140 150 142 C 80 144 24 112 28 72 C 32 32 96 12 160 16 C 214 19 266 38 270 70 C 272 86 258 98 244 106" fill="none" stroke="#e17055" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			),
			'arrow'  => array(
				__( 'Curved arrow (2 lines)', 'elementor-addon' ),
				'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 160"><path d="M20 130 C 60 20, 200 10, 270 70" fill="none" stroke="#00b894" stroke-width="5" stroke-linecap="round"/><path d="M236 62 L272 70 L250 102" fill="none" stroke="#00b894" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			),
			'star'   => array(
				__( 'Star (with fill)', 'elementor-addon' ),
				'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 195"><polygon points="100,10 123,76 192,76 136,118 157,184 100,144 43,184 64,118 8,76 77,76" fill="#ffd166" stroke="#2d3436" stroke-width="4" stroke-linejoin="round"/></svg>',
			),
			'heart'  => array(
				__( 'Heart (with fill)', 'elementor-addon' ),
				'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 180"><path d="M100 175 C 20 120 0 80 0 55 C 0 25 25 5 55 5 C 75 5 92 17 100 32 C 108 17 125 5 145 5 C 175 5 200 25 200 55 C 200 80 180 120 100 175 Z" fill="#ff7675" stroke="#2d3436" stroke-width="4" stroke-linejoin="round"/></svg>',
			),
		);
	}

	protected function register_controls() {

		/* ---------------- Content: SVG ---------------- */
		$this->start_controls_section(
			'section_svg',
			array(
				'label' => __( 'SVG', 'elementor-addon' ),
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
					'upload' => __( 'Upload / media library', 'elementor-addon' ),
					'code'   => __( 'Paste SVG code', 'elementor-addon' ),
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
				'default'   => 'wave',
				'condition' => array( 'source' => 'preset' ),
			)
		);

		$this->add_control(
			'svg_file',
			array(
				'label'       => __( 'SVG File', 'elementor-addon' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'svg' ),
				'description' => __( 'Needs SVG uploads to be allowed on the site. Works best with line art that has stroke colours (not only filled shapes).', 'elementor-addon' ),
				'condition'   => array( 'source' => 'upload' ),
			)
		);

		$this->add_control(
			'svg_code',
			array(
				'label'       => __( 'SVG Code', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 10,
				'description' => __( 'Paste the full <svg>…</svg> markup. Export with "presentation attributes" (stroke="…") rather than internal CSS, because <style> blocks are removed for safety.', 'elementor-addon' ),
				'condition'   => array( 'source' => 'code' ),
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'       => __( 'Accessible Label (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => __( 'Leave empty if the drawing is only decoration. It is then hidden from screen readers.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Animation ---------------- */
		$this->start_controls_section(
			'section_animation',
			array(
				'label' => __( 'Animation', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Draw When', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'scroll'   => __( 'Scrolling (follows the scroll)', 'elementor-addon' ),
					'viewport' => __( 'It enters the viewport (automatic)', 'elementor-addon' ),
					'load'     => __( 'Page loads', 'elementor-addon' ),
					'hover'    => __( 'Mouse hovers it', 'elementor-addon' ),
					'loop'     => __( 'Loop (draw and erase, repeat)', 'elementor-addon' ),
				),
				'default' => 'scroll',
			)
		);

		/* Scroll */
		$this->add_control(
			'scroll_start',
			array(
				'label'       => __( 'Start Drawing At (% of screen height)', 'elementor-addon' ),
				'description' => __( 'Drawing starts when the top of the SVG reaches this line, measured from the top of the screen.', 'elementor-addon' ),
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
					'size' => 85,
				),
				'condition'   => array( 'trigger' => 'scroll' ),
			)
		);

		$this->add_control(
			'scroll_end',
			array(
				'label'       => __( 'Finish Drawing At (% of screen height)', 'elementor-addon' ),
				'description' => __( 'Drawing is complete when the bottom of the SVG reaches this line.', 'elementor-addon' ),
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
					'size' => 35,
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

		$this->add_control(
			'scroll_keep',
			array(
				'label'        => __( 'Keep Drawn When Scrolling Back Up', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'trigger' => 'scroll' ),
			)
		);

		/* Viewport */
		$this->add_control(
			'threshold',
			array(
				'label'       => __( 'Start When This Much Is Visible', 'elementor-addon' ),
				'description' => __( 'Percentage of the SVG that must be on screen. Use a low value for very tall SVGs.', 'elementor-addon' ),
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
			'repeat',
			array(
				'label'        => __( 'Draw Again Every Time It Enters', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'trigger' => 'viewport' ),
			)
		);

		/* Timed */
		$this->add_control(
			'duration',
			array(
				'label'      => __( 'Duration (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 200,
						'max'  => 8000,
						'step' => 100,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 1800,
				),
				'condition'  => array( 'trigger!' => 'scroll' ),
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

		$this->add_control(
			'easing',
			array(
				'label'     => __( 'Easing', 'elementor-addon' ),
				'description' => __( 'The speed pattern of the movement. "Ease in out" starts and ends gently and looks the most natural; "Linear" keeps one steady speed.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'easeInOut' => __( 'Ease in-out', 'elementor-addon' ),
					'easeOut'   => __( 'Ease out', 'elementor-addon' ),
					'easeIn'    => __( 'Ease in', 'elementor-addon' ),
					'linear'    => __( 'Linear', 'elementor-addon' ),
				),
				'default'   => 'easeInOut',
				'condition' => array( 'trigger!' => 'scroll' ),
			)
		);

		$this->add_control(
			'reverse_leave',
			array(
				'label'        => __( 'Erase When the Mouse Leaves', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'trigger' => 'hover' ),
			)
		);

		$this->add_control(
			'hold',
			array(
				'label'      => __( 'Pause Between Draw and Erase (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 0,
						'max'  => 5000,
						'step' => 100,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 900,
				),
				'condition'  => array( 'trigger' => 'loop' ),
			)
		);

		/* Shared drawing options */
		$this->add_control(
			'stagger',
			array(
				'label'       => __( 'Line Order (SVGs with several lines)', 'elementor-addon' ),
				'description' => __( '0 = all lines draw together, 1 = one after another, in between = overlapping.', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min'  => 0,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 0.5,
				),
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'reverse',
			array(
				'label'        => __( 'Draw From the End', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'fill_mode',
			array(
				'label'   => __( 'Filled Shapes', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'fade'   => __( 'Fade the fill in after drawing', 'elementor-addon' ),
					'always' => __( 'Show the fill the whole time', 'elementor-addon' ),
					'none'   => __( 'Remove the fill (outline only)', 'elementor-addon' ),
				),
				'default' => 'fade',
			)
		);

		$this->add_control(
			'force_stroke',
			array(
				'label'        => __( 'Add an Outline to Shapes Without One', 'elementor-addon' ),
				'description'  => __( 'For SVGs made only of filled shapes (no stroke): gives them a line so there is something to draw.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'render_type'  => 'template',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: SVG ---------------- */
		$this->start_controls_section(
			'section_style_svg',
			array(
				'label' => __( 'SVG', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'svg_width',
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
					'{{WRAPPER}} .svgld-svg' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'svg_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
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
				'default'   => 'center',
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors' => array(
					'{{WRAPPER}} .svgld-root' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'stroke_color',
			array(
				'label'       => __( 'Line Colour', 'elementor-addon' ),
				'description' => __( 'Leave empty to keep the colours from the SVG.', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => array(
					'{{WRAPPER}} .svgld-svg [data-svgld]' => 'stroke: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'stroke_width',
			array(
				'label'       => __( 'Line Thickness (SVG units)', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min'  => 0.5,
						'max'  => 40,
						'step' => 0.5,
					),
				),
				'render_type' => 'template',
				'selectors'   => array(
					'{{WRAPPER}} .svgld-svg [data-svgld]' => 'stroke-width: {{SIZE}};',
				),
			)
		);

		$this->add_control(
			'stroke_cap',
			array(
				'label'       => __( 'Line Ends', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					''       => __( 'As in the SVG', 'elementor-addon' ),
					'butt'   => __( 'Flat', 'elementor-addon' ),
					'round'  => __( 'Round', 'elementor-addon' ),
					'square' => __( 'Square', 'elementor-addon' ),
				),
				'default'     => '',
				'render_type' => 'template',
				'selectors'   => array(
					'{{WRAPPER}} .svgld-svg [data-svgld]' => 'stroke-linecap: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'stroke_join',
			array(
				'label'     => __( 'Line Corners', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					''      => __( 'As in the SVG', 'elementor-addon' ),
					'miter' => __( 'Sharp', 'elementor-addon' ),
					'round' => __( 'Round', 'elementor-addon' ),
					'bevel' => __( 'Bevel', 'elementor-addon' ),
				),
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .svgld-svg [data-svgld]' => 'stroke-linejoin: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'fill_color',
			array(
				'label'       => __( 'Fill Colour', 'elementor-addon' ),
				'description' => __( 'Leave empty to keep the fill from the SVG.', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => array(
					'{{WRAPPER}} .svgld-svg [data-svgld]' => 'fill: {{VALUE}};',
				),
				'condition'   => array( 'fill_mode!' => 'none' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$svg      = $this->get_svg_markup( $settings );

		if ( '' === $svg ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Choose an SVG (built-in example, upload, or pasted code) to start.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$trigger = in_array( $settings['trigger'], array( 'scroll', 'viewport', 'load', 'hover', 'loop' ), true ) ? $settings['trigger'] : 'scroll';

		$config = array(
			'trigger'     => $trigger,
			'scrollStart' => $this->num( $settings['scroll_start'], 85 ),
			'scrollEnd'   => $this->num( $settings['scroll_end'], 35 ),
			'smooth'      => 'yes' === $settings['scroll_smooth'],
			'keep'        => 'yes' === $settings['scroll_keep'],
			'threshold'   => max( 0.01, min( 1, $this->num( $settings['threshold'], 30 ) / 100 ) ),
			'repeat'      => 'yes' === $settings['repeat'],
			'duration'    => max( 100, $this->num( $settings['duration'], 1800 ) ),
			'delay'       => max( 0, $this->num( $settings['delay'], 0 ) ),
			'easing'      => in_array( $settings['easing'], array( 'easeInOut', 'easeOut', 'easeIn', 'linear' ), true ) ? $settings['easing'] : 'easeInOut',
			'reverseLeave' => 'yes' === $settings['reverse_leave'],
			'hold'        => max( 0, $this->num( $settings['hold'], 900 ) ),
			'stagger'     => max( 0, min( 1, $this->num( $settings['stagger'], 0.5 ) ) ),
			'reverse'     => 'yes' === $settings['reverse'],
			'forceStroke' => 'yes' === $settings['force_stroke'],
		);

		$fill_mode = in_array( $settings['fill_mode'], array( 'fade', 'always', 'none' ), true ) ? $settings['fill_mode'] : 'fade';

		$classes = array( 'svgld-root', 'svgld-fill-' . $fill_mode, 'svgld-pending' );

		// $svg is sanitised in get_svg_markup().
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-config="' . esc_attr( wp_json_encode( $config ) ) . '">';
		echo $svg;
		echo '</div>';
		// Without JavaScript the finished drawing is simply shown.
		echo '<noscript><style>.svgld-pending .svgld-svg{visibility:visible}</style></noscript>';
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Get the chosen SVG, cleaned and ready to print inline.
	 *
	 * @param array $settings Widget settings.
	 * @return string Safe SVG markup, or an empty string.
	 */
	private function get_svg_markup( $settings ) {
		$raw    = '';
		$source = isset( $settings['source'] ) ? $settings['source'] : 'preset';

		if ( 'code' === $source ) {
			$raw = isset( $settings['svg_code'] ) ? (string) $settings['svg_code'] : '';
		} elseif ( 'upload' === $source ) {
			if ( ! empty( $settings['svg_file']['id'] ) ) {
				$path = get_attached_file( $settings['svg_file']['id'] );
				if ( $path && is_readable( $path ) && 'svg' === strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) && filesize( $path ) <= 1048576 ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
					$raw = (string) file_get_contents( $path );
				}
			}
		} else {
			$presets = self::presets();
			$key     = isset( $settings['preset'] ) && isset( $presets[ $settings['preset'] ] ) ? $settings['preset'] : 'wave';
			$raw     = $presets[ $key ][1];
		}

		if ( '' === trim( $raw ) || ! preg_match( '/<svg\b[\s\S]*<\/svg>/i', $raw, $match ) ) {
			return '';
		}

		$svg = $match[0];

		// These can carry code or leave stray text behind once their tags are removed.
		$svg = preg_replace( '#<(style|script|foreignObject)\b[\s\S]*?</\1>#i', '', $svg );
		$svg = wp_kses( $svg, self::allowed_svg_html() );

		if ( ! preg_match( '/<svg\b[^>]*>/i', $svg, $tag_match ) ) {
			return '';
		}

		$tag     = $tag_match[0];
		$new_tag = $tag;

		// No viewBox: build one from width/height so the SVG can scale.
		if ( ! preg_match( '/\sviewbox\s*=/i', $new_tag ) ) {
			if ( preg_match( '/\swidth\s*=\s*["\']?([\d.]+)/i', $new_tag, $w ) && preg_match( '/\sheight\s*=\s*["\']?([\d.]+)/i', $new_tag, $h ) ) {
				$new_tag = preg_replace( '/<svg\b/i', '<svg viewBox="0 0 ' . $w[1] . ' ' . $h[1] . '"', $new_tag, 1 );
			}
		}

		// Size comes from the Width control, not from fixed attributes.
		$new_tag = preg_replace( '/\s(width|height)\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $new_tag );

		$attrs = ' class="svgld-svg" focusable="false"';
		if ( ! empty( $settings['aria_label'] ) ) {
			$attrs .= ' role="img" aria-label="' . esc_attr( $settings['aria_label'] ) . '"';
		} else {
			$attrs .= ' aria-hidden="true"';
		}
		$new_tag = preg_replace_callback(
			'/<svg\b/i',
			function () use ( $attrs ) {
				return '<svg' . $attrs;
			},
			$new_tag,
			1
		);

		$new_tag_final = $new_tag;
		return preg_replace_callback(
			'/<svg\b[^>]*>/i',
			function () use ( $new_tag_final ) {
				return $new_tag_final;
			},
			$svg,
			1
		);
	}

	/**
	 * Tags and attributes allowed in the SVG. Keys are lower case because
	 * wp_kses compares in lower case (so "viewBox" is "viewbox" here).
	 *
	 * @return array
	 */
	private static function allowed_svg_html() {
		$paint = array(
			'id'                => true,
			'fill'              => true,
			'fill-opacity'      => true,
			'fill-rule'         => true,
			'stroke'            => true,
			'stroke-width'      => true,
			'stroke-linecap'    => true,
			'stroke-linejoin'   => true,
			'stroke-miterlimit' => true,
			'stroke-opacity'    => true,
			'stroke-dasharray'  => true,
			'stroke-dashoffset' => true,
			'opacity'           => true,
			'transform'         => true,
			'clip-path'         => true,
			'clip-rule'         => true,
			'mask'              => true,
		);

		return array(
			'svg'            => array_merge(
				$paint,
				array(
					'xmlns'               => true,
					'viewbox'             => true,
					'width'               => true,
					'height'              => true,
					'preserveaspectratio' => true,
				)
			),
			'g'              => $paint,
			'path'           => array_merge( $paint, array( 'd' => true ) ),
			'circle'         => array_merge( $paint, array( 'cx' => true, 'cy' => true, 'r' => true ) ),
			'ellipse'        => array_merge( $paint, array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ) ),
			'line'           => array_merge( $paint, array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ) ),
			'polyline'       => array_merge( $paint, array( 'points' => true ) ),
			'polygon'        => array_merge( $paint, array( 'points' => true ) ),
			'rect'           => array_merge( $paint, array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ) ),
			'defs'           => array(),
			'lineargradient' => array(
				'id'                => true,
				'x1'                => true,
				'y1'                => true,
				'x2'                => true,
				'y2'                => true,
				'gradientunits'     => true,
				'gradienttransform' => true,
				'spreadmethod'      => true,
			),
			'radialgradient' => array(
				'id'                => true,
				'cx'                => true,
				'cy'                => true,
				'r'                 => true,
				'fx'                => true,
				'fy'                => true,
				'gradientunits'     => true,
				'gradienttransform' => true,
				'spreadmethod'      => true,
			),
			'stop'           => array(
				'offset'       => true,
				'stop-color'   => true,
				'stop-opacity' => true,
			),
			'clippath'       => array(
				'id'            => true,
				'clippathunits' => true,
			),
			'mask'           => array(
				'id'        => true,
				'x'         => true,
				'y'         => true,
				'width'     => true,
				'height'    => true,
				'maskunits' => true,
			),
		);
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
