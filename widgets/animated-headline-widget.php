<?php
/**
 * Animated Headline Widget
 *
 * A headline with a rotating word/phrase in the middle:
 * "We build [Websites / Brands / Stores] for you".
 * Animations: Typing, Letters, Fade, Slide (up/down/left), Zoom, Blur,
 * Flip (vertical/horizontal), Bounce, Wipe.
 *
 * Also has a "Highlighted Text" style: one text with an animated hand-drawn
 * shape around it (circle, curly, underline, double, zigzag, diagonal,
 * strikethrough, X).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/includes/trait-own-animation.php';

class Elementor_Animated_Headline_Widget extends Imagint_Base_Widget {

	use Imagint_Own_Animation;

	private static function get_shapes() {
		return array(
			'circle' => array(
				'label' => __( 'Circle', 'elementor-addon' ),
				'paths' => array(
					'M262 14C170 6 62 20 28 52C-2 82 22 124 120 138C226 152 400 140 462 100C512 66 456 22 330 12C290 9 240 10 196 16',
				),
			),
			'curly' => array(
				'label' => __( 'Curly', 'elementor-addon' ),
				'paths' => array(
					'M6 130Q31 100 56 130T106 130T156 130T206 130T256 130T306 130T356 130T406 130T456 130T494 130',
				),
			),
			'underline' => array(
				'label' => __( 'Underline', 'elementor-addon' ),
				'paths' => array(
					'M6 132C130 124 300 142 494 128',
				),
			),
			'double' => array(
				'label' => __( 'Double', 'elementor-addon' ),
				'paths' => array(
					'M262 14C170 6 62 20 28 52C-2 82 22 124 120 138C226 152 400 140 462 100C512 66 456 22 330 12',
					'M240 4C140 -2 40 30 10 66C-14 100 40 146 150 146C270 148 440 134 488 90C514 56 440 8 300 6',
				),
			),
			'double_underline' => array(
				'label' => __( 'Double Underline', 'elementor-addon' ),
				'paths' => array(
					'M6 116C130 108 300 126 494 112',
					'M6 140C150 132 320 148 494 134',
				),
			),
			'zigzag' => array(
				'label' => __( 'Underline Zigzag', 'elementor-addon' ),
				'paths' => array(
					'M6 130 L28 118 L50 140 L72 118 L94 140 L116 118 L138 140 L160 118 L182 140 L204 118 L226 140 L248 118 L270 140 L292 118 L314 140 L336 118 L358 140 L380 118 L402 140 L424 118 L446 140 L468 118 L490 140 L494 118',
				),
			),
			'diagonal' => array(
				'label' => __( 'Diagonal', 'elementor-addon' ),
				'paths' => array(
					'M10 138C150 100 330 52 490 12',
				),
			),
			'strikethrough' => array(
				'label' => __( 'Strikethrough', 'elementor-addon' ),
				'paths' => array(
					'M4 80C140 70 320 90 496 74',
				),
			),
			'x' => array(
				'label' => __( 'X', 'elementor-addon' ),
				'paths' => array(
					'M14 12C150 50 330 100 486 138',
					'M486 12C340 50 160 100 14 138',
				),
			),
			'marker' => array(
				'label' => __( 'Marker (highlight)', 'elementor-addon' ),
				'fill'  => true,
				'paths' => array(
					'M8 22C120 10 360 18 492 14L488 134C350 142 130 130 12 138Z',
				),
			),
			'marker_underline' => array(
				'label' => __( 'Marker Underline', 'elementor-addon' ),
				'fill'  => true,
				'paths' => array(
					'M6 84C140 74 360 82 494 76L490 140C340 148 150 138 10 146Z',
				),
			),
		);
	}

	private static function get_animations() {
		return array(
			'typing'       => __( 'Typing', 'elementor-addon' ),
			'scramble'     => __( 'Scramble (decode)', 'elementor-addon' ),
			'letters'      => __( 'Letters (staggered)', 'elementor-addon' ),
			'letters-flip' => __( 'Letters Flip', 'elementor-addon' ),
			'letters-zoom' => __( 'Letters Zoom', 'elementor-addon' ),
			'letters-blur' => __( 'Letters Blur', 'elementor-addon' ),
			'letters-spin' => __( 'Letters Spin', 'elementor-addon' ),
			'fade'         => __( 'Fade', 'elementor-addon' ),
			'slide'        => __( 'Slide Up', 'elementor-addon' ),
			'slide-down'   => __( 'Slide Down', 'elementor-addon' ),
			'slide-left'   => __( 'Slide Left', 'elementor-addon' ),
			'slide-right'  => __( 'Slide Right', 'elementor-addon' ),
			'rotate'       => __( 'Rotate', 'elementor-addon' ),
			'swing'        => __( 'Swing (hinge)', 'elementor-addon' ),
			'skew'         => __( 'Skew', 'elementor-addon' ),
			'pop'          => __( 'Pop (elastic)', 'elementor-addon' ),
			'tracking'     => __( 'Tracking (letter spacing)', 'elementor-addon' ),
			'zoom'         => __( 'Zoom', 'elementor-addon' ),
			'blur'         => __( 'Blur', 'elementor-addon' ),
			'flip'         => __( 'Flip (vertical)', 'elementor-addon' ),
			'flip-x'       => __( 'Flip (horizontal)', 'elementor-addon' ),
			'bounce'       => __( 'Bounce', 'elementor-addon' ),
			'wipe'         => __( 'Wipe (left to right)', 'elementor-addon' ),
			'wipe-up'      => __( 'Wipe (bottom to top)', 'elementor-addon' ),
		);
	}

	public function get_name() {
		return 'imagint_animated_headline';
	}

	public function get_title() {
		return __( 'Animated Headline', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-animated-headline';
	}

	public function get_keywords() {
		return array( 'headline', 'heading', 'animated', 'typing', 'typewriter', 'rotating', 'text', 'flip', 'title', 'highlight', 'circle', 'underline' );
	}

	public function get_script_depends(): array {
		return array( 'animated-headline-script' );
	}

	public function get_style_depends(): array {
		return array( 'animated-headline-style' );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_headline',
			array(
				'label' => __( 'Headline', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'headline_style',
			array(
				'label'   => __( 'Headline Style', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'rotating',
				'options' => array(
					'rotating'  => __( 'Rotating Text', 'elementor-addon' ),
					'highlight' => __( 'Highlighted Text', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'before_text',
			array(
				'label'       => __( 'Text Before', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'We build', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'highlighted_text',
			array(
				'label'       => __( 'Highlighted Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Amazing', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'headline_style' => 'highlight' ),
			)
		);

		$shape_options = array();
		foreach ( self::get_shapes() as $key => $shape ) {
			$shape_options[ $key ] = $shape['label'];
		}

		$this->add_control(
			'highlight_shape',
			array(
				'label'     => __( 'Shape', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'circle',
				'options'   => $shape_options,
				'condition' => array( 'headline_style' => 'highlight' ),
			)
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'word',
			array(
				'label'       => __( 'Word / Phrase', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Websites', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'words',
			array(
				'label'       => __( 'Animated Text', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array( 'word' => __( 'Websites', 'elementor-addon' ) ),
					array( 'word' => __( 'Brands', 'elementor-addon' ) ),
					array( 'word' => __( 'Online Stores', 'elementor-addon' ) ),
				),
				'title_field' => '{{{ word }}}',
				'condition'   => array( 'headline_style' => 'rotating' ),
			)
		);

		$this->add_control(
			'after_text',
			array(
				'label'       => __( 'Text After', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'that grow your business.', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'html_tag',
			array(
				'label'   => __( 'HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'p'    => 'p',
					'span' => 'span',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Animation ---------------- */
		$this->start_controls_section(
			'section_animation',
			array(
				'label'     => __( 'Animation', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'headline_style' => 'rotating' ),
			)
		);

		$this->add_control(
			'animation',
			array(
				'label'   => __( 'Animation', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'typing',
				'options' => self::get_animations(),
			)
		);

		$this->add_control(
			'type_speed',
			array(
				'label'     => __( 'Typing Speed (ms per letter)', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 10,
				'max'       => 500,
				'step'      => 10,
				'default'   => 80,
				'condition' => array( 'animation' => 'typing' ),
			)
		);

		$this->add_control(
			'delete_speed',
			array(
				'label'     => __( 'Deleting Speed (ms per letter)', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 10,
				'max'       => 500,
				'step'      => 10,
				'default'   => 40,
				'condition' => array( 'animation' => 'typing' ),
			)
		);

		$this->add_control(
			'show_cursor',
			array(
				'label'        => __( 'Show Cursor', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'animation' => 'typing' ),
			)
		);

		$this->add_control(
			'cursor_char',
			array(
				'label'     => __( 'Cursor Character', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '|',
				'condition' => array( 'animation' => 'typing', 'show_cursor' => 'yes' ),
			)
		);

		$this->add_control(
			'anim_speed',
			array(
				'label'     => __( 'Animation Speed (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 100,
				'max'       => 3000,
				'step'      => 50,
				'default'   => 500,
				'condition' => array( 'animation!' => 'typing' ),
				'selectors' => array(
					'{{WRAPPER}} .ah-headline' => '--ah-speed: {{VALUE}}ms;',
				),
			)
		);

		$this->add_control(
			'stagger',
			array(
				'label'     => __( 'Letter Delay (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 5,
				'max'       => 200,
				'step'      => 5,
				'default'   => 30,
				'condition' => array( 'animation' => array( 'letters', 'letters-flip', 'letters-zoom', 'letters-blur', 'letters-spin' ) ),
				'selectors' => array(
					'{{WRAPPER}} .ah-headline' => '--ah-stagger: {{VALUE}}ms;',
				),
			)
		);

		$this->add_control(
			'pause',
			array(
				'label'       => __( 'Pause Between Words (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 300,
				'max'         => 10000,
				'step'        => 100,
				'default'     => 2000,
			)
		);

		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'When off, the animation stops on the last word.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Highlight animation ---------------- */
		$this->start_controls_section(
			'section_highlight_animation',
			array(
				'label'     => __( 'Highlight Animation', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'headline_style' => 'highlight' ),
			)
		);

		$this->add_control(
			'highlight_reveal',
			array(
				'label'       => __( 'Shape Animation', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'draw',
				'options'     => array(
					'draw'   => __( 'Draw (line is drawn)', 'elementor-addon' ),
					'wipe'   => __( 'Wipe (left to right)', 'elementor-addon' ),
					'fade'   => __( 'Fade', 'elementor-addon' ),
					'pop'    => __( 'Pop (scale up)', 'elementor-addon' ),
					'bounce' => __( 'Bounce (elastic)', 'elementor-addon' ),
				),
				'description' => __( 'Marker shapes use Wipe when Draw is selected.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'highlight_text_fx',
			array(
				'label'   => __( 'Text Animation', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none' => __( 'None', 'elementor-addon' ),
					'rise' => __( 'Rise', 'elementor-addon' ),
					'pop'  => __( 'Pop', 'elementor-addon' ),
					'blur' => __( 'Blur In', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'highlight_duration',
			array(
				'label'     => __( 'Animation Duration (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 200,
				'max'       => 5000,
				'step'      => 100,
				'default'   => 1200,
				'selectors' => array(
					'{{WRAPPER}} .ah-headline' => '--ah-hl-dur: {{VALUE}}ms;',
				),
			)
		);

		$this->add_control(
			'highlight_start_delay',
			array(
				'label'     => __( 'Start Delay (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 10000,
				'step'      => 100,
				'default'   => 100,
				'selectors' => array(
					'{{WRAPPER}} .ah-headline' => '--ah-hl-start: {{VALUE}}ms;',
				),
			)
		);

		$this->add_control(
			'highlight_loop',
			array(
				'label'        => __( 'Loop', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'When off, the shape is drawn once and stays.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'highlight_delay',
			array(
				'label'     => __( 'Delay Before Redraw (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 10000,
				'step'      => 100,
				'default'   => 2000,
				'condition' => array( 'highlight_loop' => 'yes' ),
				'selectors' => array(
					'{{WRAPPER}} .ah-headline' => '--ah-hl-delay: {{VALUE}}ms;',
				),
			)
		);

		$this->add_control(
			'highlight_hover',
			array(
				'label'        => __( 'Replay on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'highlight_glow',
			array(
				'label'        => __( 'Glow Pulse', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'A soft glow around the shape while it is drawn.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Headline ---------------- */
		$this->start_controls_section(
			'section_style_headline',
			array(
				'label' => __( 'Headline', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .ah-headline' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ah-headline' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'headline_typography',
				'selector' => '{{WRAPPER}} .ah-headline',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Animated Text ---------------- */
		$this->start_controls_section(
			'section_style_rotating',
			array(
				'label'     => __( 'Animated Text', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'headline_style' => 'rotating' ),
			)
		);

		$this->add_control(
			'rotating_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ah-rotating' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'rotating_typography',
				'selector' => '{{WRAPPER}} .ah-rotating',
			)
		);

		$this->add_control(
			'rotating_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ah-rotating' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'rotating_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .ah-rotating' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'rotating_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ah-rotating' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'cursor_color',
			array(
				'label'     => __( 'Cursor Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'animation' => 'typing', 'show_cursor' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .ah-cursor' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Highlighted Text ---------------- */
		$this->start_controls_section(
			'section_style_highlight',
			array(
				'label'     => __( 'Highlighted Text', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'headline_style' => 'highlight' ),
			)
		);

		$this->add_control(
			'highlight_text_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ah-hl-text' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'highlight_text_active_color',
			array(
				'label'       => __( 'Text Color When Drawn', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'The text changes to this color while the shape is shown (for example white text on a marker).', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .ah-headline.is-drawn .ah-hl-text' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'highlight_typography',
				'selector' => '{{WRAPPER}} .ah-hl-text',
			)
		);

		$this->add_control(
			'highlight_shape_heading',
			array(
				'label'     => __( 'Shape', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'highlight_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#f43f5e',
				'selectors' => array( '{{WRAPPER}} .ah-headline' => '--ah-hl-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'highlight_width',
			array(
				'label'      => __( 'Line Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 20 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 6 ),
				'selectors'  => array( '{{WRAPPER}} .ah-headline' => '--ah-hl-width: {{SIZE}}px;' ),
			)
		);

		$this->add_control(
			'highlight_spread',
			array(
				'label'       => __( 'Shape Spread', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'     => array( 'unit' => 'px', 'size' => 24 ),
				'description' => __( 'How far the shape extends beyond the text.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .ah-headline' => '--ah-hl-spread: {{SIZE}}px;',
				),
			)
		);

		$this->add_control(
			'highlight_gap',
			array(
				'label'       => __( 'Space Beside Text', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'     => array( 'unit' => 'px', 'size' => 14 ),
				'description' => __( 'Keeps the shape from touching the words before and after it.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .ah-hl' => 'margin-left: {{SIZE}}px; margin-right: {{SIZE}}px;',
				),
			)
		);

		$this->add_control(
			'highlight_gap_v',
			array(
				'label'       => __( 'Space Above / Below Text', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'     => array( 'unit' => 'px', 'size' => 0 ),
				'description' => __( 'Increase if the shape overlaps the line above or below when the headline wraps.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .ah-hl' => 'padding-top: {{SIZE}}px; padding-bottom: {{SIZE}}px;',
				),
			)
		);

		$this->add_control(
			'highlight_front',
			array(
				'label'        => __( 'Bring Shape to Front', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Draw the shape over the text. Strikethrough, Diagonal and X are always in front.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$words = array();
		if ( ! empty( $settings['words'] ) ) {
			foreach ( $settings['words'] as $item ) {
				if ( isset( $item['word'] ) && '' !== trim( $item['word'] ) ) {
					$words[] = $item['word'];
				}
			}
		}

		if ( isset( $settings['headline_style'] ) && 'highlight' === $settings['headline_style'] ) {
			$this->render_highlight( $settings );
			return;
		}

		$tag    = Utils::validate_html_tag( $settings['html_tag'] );
		$type   = isset( self::get_animations()[ $settings['animation'] ] ) ? $settings['animation'] : 'typing';
		$before = isset( $settings['before_text'] ) ? trim( $settings['before_text'] ) : '';
		$after  = isset( $settings['after_text'] ) ? trim( $settings['after_text'] ) : '';

		$attrs = ' class="ah-headline ah-' . esc_attr( $type ) . ( 0 === strpos( $type, 'letters-' ) ? ' ah-letters' : '' ) . '"'
			. ' data-type="' . esc_attr( $type ) . '"'
			. ' data-pause="' . esc_attr( (int) $settings['pause'] ) . '"'
			. ' data-speed="' . esc_attr( (int) ( $settings['anim_speed'] ?? 0 ) ) . '"'
			. ' data-stagger="' . esc_attr( (int) ( $settings['stagger'] ?? 0 ) ) . '"'
			. ' data-type-speed="' . esc_attr( (int) $settings['type_speed'] ) . '"'
			. ' data-delete-speed="' . esc_attr( (int) $settings['delete_speed'] ) . '"'
			. ' data-loop="' . esc_attr( 'yes' === $settings['loop'] ? 'true' : 'false' ) . '"';

		if ( 'typing' === $type && $words ) {
			$attrs .= ' data-words="' . esc_attr( wp_json_encode( $words ) ) . '"';
		}

		echo '<' . $tag . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

		if ( '' !== $before ) {
			echo '<span class="ah-before">' . esc_html( $before ) . '</span> ';
		}

		if ( $words ) {
			if ( 'typing' === $type ) {
				// Screen readers get the full list; the visual typing is hidden from them.
				echo '<span class="ah-sr">' . esc_html( implode( ', ', $words ) ) . '</span>';
				echo '<span class="ah-rotating" aria-hidden="true"><span class="ah-words"><span class="ah-typed">' . esc_html( $words[0] ) . '</span></span>';
				if ( 'yes' === $settings['show_cursor'] ) {
					$cursor = '' !== (string) $settings['cursor_char'] ? $settings['cursor_char'] : '|';
					echo '<span class="ah-cursor">' . esc_html( $cursor ) . '</span>';
				}
				echo '</span>';
			} else {
				echo '<span class="ah-rotating"><span class="ah-words">';
				foreach ( $words as $i => $word ) {
					echo '<span class="ah-word' . ( 0 === $i ? ' is-active' : '' ) . '"' . ( 0 === $i ? '' : ' aria-hidden="true"' ) . '>' . esc_html( $word ) . '</span>';
				}
				echo '</span></span>';
			}
		}

		if ( '' !== $after ) {
			echo ' <span class="ah-after">' . esc_html( $after ) . '</span>';
		}

		echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Highlighted Text style: one text with an animated shape around it.
	 */
	private function render_highlight( $settings ) {
		$shapes = self::get_shapes();
		$key    = isset( $settings['highlight_shape'] ) && isset( $shapes[ $settings['highlight_shape'] ] ) ? $settings['highlight_shape'] : 'circle';
		$shape  = $shapes[ $key ];
		$paths  = $shape['paths'];
		$is_fill = ! empty( $shape['fill'] );
		$tag    = Utils::validate_html_tag( $settings['html_tag'] );
		$before = isset( $settings['before_text'] ) ? trim( $settings['before_text'] ) : '';
		$after  = isset( $settings['after_text'] ) ? trim( $settings['after_text'] ) : '';
		$text   = isset( $settings['highlighted_text'] ) ? trim( $settings['highlighted_text'] ) : '';

		$reveal = isset( $settings['highlight_reveal'] ) ? $settings['highlight_reveal'] : 'draw';
		if ( ! in_array( $reveal, array( 'draw', 'wipe', 'fade', 'pop', 'bounce' ), true ) ) {
			$reveal = 'draw';
		}
		// Filled marker shapes cannot be "drawn" as a line: use a wipe instead.
		if ( $is_fill && 'draw' === $reveal ) {
			$reveal = 'wipe';
		}

		$text_fx = isset( $settings['highlight_text_fx'] ) ? $settings['highlight_text_fx'] : 'none';
		if ( ! in_array( $text_fx, array( 'rise', 'pop', 'blur' ), true ) ) {
			$text_fx = '';
		}

		$class = 'ah-headline ah-highlight ah-shape-' . $key . ' ah-hl-anim-' . $reveal;
		if ( 'draw' !== $reveal ) {
			$class .= ' ah-hl-nodash';
		}
		if ( $is_fill ) {
			$class .= ' ah-hl-fill';
		}
		if ( '' !== $text_fx ) {
			$class .= ' ah-htx-' . $text_fx;
		}
		if ( isset( $settings['highlight_glow'] ) && 'yes' === $settings['highlight_glow'] ) {
			$class .= ' ah-hl-glow';
		}
		if ( isset( $settings['highlight_front'] ) && 'yes' === $settings['highlight_front'] ) {
			$class .= ' ah-hl-front';
		}

		$attrs = ' class="' . esc_attr( $class ) . '"'
			. ' data-type="highlight"'
			. ' data-loop="' . esc_attr( isset( $settings['highlight_loop'] ) && 'yes' === $settings['highlight_loop'] ? 'true' : 'false' ) . '"'
			. ' data-hover="' . esc_attr( isset( $settings['highlight_hover'] ) && 'yes' === $settings['highlight_hover'] ? 'true' : 'false' ) . '"';

		echo '<' . $tag . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

		if ( '' !== $before ) {
			echo '<span class="ah-before">' . esc_html( $before ) . '</span> ';
		}

		if ( '' !== $text ) {
			echo '<span class="ah-hl">';
			echo '<span class="ah-hl-text">' . esc_html( $text ) . '</span>';
			echo '<svg class="ah-hl-svg" viewBox="0 0 500 150" preserveAspectRatio="none" aria-hidden="true" focusable="false" style="--n:' . (int) count( $paths ) . ';">';
			foreach ( $paths as $i => $d ) {
				echo '<path class="ah-hl-path" style="--i:' . (int) $i . ';" d="' . esc_attr( $d ) . '"/>';
			}
			echo '</svg>';
			echo '</span>';
		}

		if ( '' !== $after ) {
			echo ' <span class="ah-after">' . esc_html( $after ) . '</span>';
		}

		echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
