<?php
/**
 * Reading Progress Bar Widget
 *
 * A bar that fills as the visitor scrolls through the page or through one
 * element (the post content by default). It can be fixed to the top or bottom of
 * the screen, or sit inline where the widget is placed, with an optional
 * percentage. Put it in a header, a single post template or any page.
 *
 * (The site-wide bar in Imagint Addons > Settings does the same without a
 * widget; use this widget for per-template control.)
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Reading_Progress_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_reading_progress';
	}

	public function get_title() {
		return __( 'Reading Progress Bar', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-progress-tracker';
	}

	public function get_keywords() {
		return array( 'reading', 'progress', 'bar', 'scroll', 'indicator', 'read', 'article', 'post' );
	}

	public function get_script_depends(): array {
		return array( 'reading-progress-script' );
	}

	public function get_style_depends(): array {
		return array( 'reading-progress-style' );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Progress Bar', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Position', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'    => __( 'Fixed to the top of the screen', 'elementor-addon' ),
					'bottom' => __( 'Fixed to the bottom of the screen', 'elementor-addon' ),
					'inline' => __( 'Inline (where the widget is placed)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'top_offset',
			array(
				'label'       => __( 'Distance from top (px)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'max'         => 400,
				'description' => __( 'Push the bar down to sit under a sticky header. The WordPress admin bar is handled for you.', 'elementor-addon' ),
				'condition'   => array( 'layout' => 'top' ),
			)
		);

		$this->add_control(
			'measure',
			array(
				'label'   => __( 'Measure', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'content',
				'options' => array(
					'content'  => __( 'Post content (whole page if none)', 'elementor-addon' ),
					'page'     => __( 'Whole page', 'elementor-addon' ),
					'selector' => __( 'A CSS selector', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'selector',
			array(
				'label'       => __( 'CSS selector', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '.entry-content',
				'description' => __( 'The first matching element is measured. A wrong selector falls back to the whole page.', 'elementor-addon' ),
				'condition'   => array( 'measure' => 'selector' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'reveal',
			array(
				'label'       => __( 'Hide until the visitor scrolls', 'elementor-addon' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'condition'   => array( 'layout' => array( 'top', 'bottom' ) ),
			)
		);

		$this->add_control(
			'show_percentage',
			array(
				'label'     => __( 'Show percentage', 'elementor-addon' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'condition' => array( 'layout' => 'inline' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: bar ---------------- */
		$this->start_controls_section(
			'section_style_bar',
			array(
				'label' => __( 'Bar', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 40 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 4 ),
			)
		);

		$this->add_control(
			'bar_color',
			array(
				'label'   => __( 'Bar color', 'elementor-addon' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#6a4df0',
			)
		);

		$this->add_control(
			'gradient',
			array(
				'label'   => __( 'Gradient', 'elementor-addon' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);

		$this->add_control(
			'bar_color_end',
			array(
				'label'     => __( 'Gradient end color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#f04d9a',
				'condition' => array( 'gradient' => 'yes' ),
			)
		);

		$this->add_control(
			'track_color',
			array(
				'label'       => __( 'Track color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'The unfilled part. Empty: transparent when fixed, light grey when inline.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Corner radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
			)
		);

		$this->add_control(
			'z_index',
			array(
				'label'       => __( 'Z-index', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 99990,
				'description' => __( 'Only used when the bar is fixed to the screen.', 'elementor-addon' ),
				'condition'   => array( 'layout' => array( 'top', 'bottom' ) ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: percentage ---------------- */
		$this->start_controls_section(
			'section_style_label',
			array(
				'label'     => __( 'Percentage', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout' => 'inline', 'show_percentage' => 'yes' ),
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-rpw__label' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .imagint-rpw__label',
			)
		);

		$this->end_controls_section();
	}

	/** A CSS color from a control: hex, rgb(a), hsl(a) or a global color variable; anything else is dropped. */
	private function safe_color( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value ) {
			return '';
		}
		return preg_replace( '/[^#a-zA-Z0-9(),.%\s_-]/', '', $value );
	}

	private function is_editing() {
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$layout = isset( $s['layout'] ) && in_array( $s['layout'], array( 'top', 'bottom', 'inline' ), true ) ? $s['layout'] : 'top';
		$fixed  = 'inline' !== $layout;

		$measure  = isset( $s['measure'] ) && in_array( $s['measure'], array( 'content', 'page', 'selector' ), true ) ? $s['measure'] : 'content';
		$selector = 'selector' === $measure && isset( $s['selector'] ) ? sanitize_text_field( $s['selector'] ) : '';

		$vars = array();

		$height = isset( $s['height']['size'] ) && '' !== $s['height']['size'] ? (float) $s['height']['size'] : 4;
		$vars[] = '--rpw-h:' . max( 1, min( 40, $height ) ) . 'px';

		if ( isset( $s['radius']['size'] ) && '' !== $s['radius']['size'] ) {
			$vars[] = '--rpw-radius:' . max( 0, min( 20, (float) $s['radius']['size'] ) ) . 'px';
		}

		$bar = $this->safe_color( isset( $s['bar_color'] ) ? $s['bar_color'] : '' );
		$bar = '' !== $bar ? $bar : '#6a4df0';
		$end = isset( $s['gradient'] ) && 'yes' === $s['gradient'] ? $this->safe_color( isset( $s['bar_color_end'] ) ? $s['bar_color_end'] : '' ) : '';
		$vars[] = '--rpw-bar:' . ( '' !== $end ? 'linear-gradient(90deg,' . $bar . ',' . $end . ')' : $bar );

		$track = $this->safe_color( isset( $s['track_color'] ) ? $s['track_color'] : '' );
		if ( '' !== $track ) {
			$vars[] = '--rpw-track:' . $track;
		}

		if ( $fixed ) {
			$vars[] = '--rpw-z:' . ( isset( $s['z_index'] ) && '' !== $s['z_index'] ? (int) $s['z_index'] : 99990 );
			if ( 'top' === $layout ) {
				$vars[] = '--rpw-offset:' . ( isset( $s['top_offset'] ) && '' !== $s['top_offset'] ? max( 0, (int) $s['top_offset'] ) : 0 ) . 'px';
			}
		}

		$classes = array( 'imagint-rpw', 'imagint-rpw--' . $layout );
		if ( $fixed && isset( $s['reveal'] ) && 'yes' === $s['reveal'] ) {
			$classes[] = 'imagint-rpw--reveal';
		}
		if ( $this->is_editing() ) {
			$classes[] = 'is-editor';
		}

		$show_label = ! $fixed && isset( $s['show_percentage'] ) && 'yes' === $s['show_percentage'];

		printf(
			'<div class="%1$s" style="%2$s" data-measure="%3$s" data-selector="%4$s">',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( implode( ';', $vars ) ),
			esc_attr( $measure ),
			esc_attr( $selector )
		);
		printf(
			'<div class="imagint-rpw__track" role="progressbar" aria-label="%s" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="imagint-rpw__bar"></div></div>',
			esc_attr__( 'Reading progress', 'elementor-addon' )
		);
		if ( $show_label ) {
			echo '<span class="imagint-rpw__label" aria-hidden="true">0%</span>';
		}
		echo '</div>';
	}
}
