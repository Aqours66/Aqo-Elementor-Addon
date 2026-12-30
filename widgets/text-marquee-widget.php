<?php
/**
 * Text Marquee Widget
 *
 * Seamless, infinite horizontal ticker for text. Works like the Logo
 * Marquee: the markup is rendered twice (second copy is aria-hidden) so
 * the loop works even without JavaScript; the script then tops the strip
 * up with extra copies on wide screens and sets an exact duration so the
 * speed stays constant no matter how much text there is.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Stroke;
use Elementor\Group_Control_Text_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Text_Marquee_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'text_marquee';
	}

	public function get_title() {
		return __( 'Text Marquee', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-animation-text';
	}

	public function get_keywords() {
		return array( 'text', 'marquee', 'ticker', 'scroll', 'infinite', 'news', 'banner', 'announcement' );
	}

	public function get_script_depends(): array {
		return array( 'text-marquee-script', 'marquee-pause-script' );
	}

	public function get_style_depends(): array {
		return array( 'text-marquee-style', 'marquee-pause-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Text ---------------- */
		$this->start_controls_section(
			'section_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => __( 'Your text here', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'         => __( 'Link', 'elementor-addon' ),
				'type'          => Controls_Manager::URL,
				'placeholder'   => 'https://your-link.com',
				'show_external' => true,
				'dynamic'       => array( 'active' => true ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array( 'text' => __( 'Design that moves', 'elementor-addon' ) ),
					array( 'text' => __( 'Built with Elementor', 'elementor-addon' ) ),
					array( 'text' => __( 'Say it loud', 'elementor-addon' ) ),
				),
				'title_field' => '{{{ text }}}',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Separator ---------------- */
		$this->start_controls_section(
			'section_separator',
			array(
				'label' => __( 'Separator', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'separator_type',
			array(
				'label'   => __( 'Separator Between Items', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'none' => __( 'None', 'elementor-addon' ),
					'text' => __( 'Symbol / Text', 'elementor-addon' ),
					'icon' => __( 'Icon', 'elementor-addon' ),
				),
				'default' => 'text',
			)
		);

		$this->add_control(
			'separator_text',
			array(
				'label'     => __( 'Symbol', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '✦',
				'condition' => array( 'separator_type' => 'text' ),
			)
		);

		$this->add_control(
			'separator_icon',
			array(
				'label'     => __( 'Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-star',
					'library' => 'fa-solid',
				),
				'condition' => array( 'separator_type' => 'icon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Marquee ---------------- */
		$this->start_controls_section(
			'section_marquee',
			array(
				'label' => __( 'Marquee', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'direction',
			array(
				'label'                => __( 'Direction', 'elementor-addon' ),
				'type'                 => Controls_Manager::SELECT,
				'options'              => array(
					'left'  => __( 'Right to left', 'elementor-addon' ),
					'right' => __( 'Left to right', 'elementor-addon' ),
				),
				'default'              => 'left',
				'selectors_dictionary' => array(
					'left'  => 'normal',
					'right' => 'reverse',
				),
				'selectors'            => array(
					'{{WRAPPER}} .tmq-track' => 'animation-direction: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'       => __( 'Speed (px per second)', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min'  => 10,
						'max'  => 400,
						'step' => 5,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 80,
				),
				'render_type' => 'template',
			)
		);

		$this->add_control(
			'pause_on_hover',
			array(
				'label'        => __( 'Pause on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_pause_button',
			array(
				'label'        => __( 'Show Pause Button', 'elementor-addon' ),
				'description'  => __( 'Lets visitors stop the movement. Recommended for accessibility (WCAG 2.2.2).', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'fade_edges',
			array(
				'label'        => __( 'Fade Edges', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_responsive_control(
			'fade_width',
			array(
				'label'      => __( 'Edge Fade Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array(
						'min' => 2,
						'max' => 40,
					),
					'px' => array(
						'min' => 20,
						'max' => 400,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 10,
				),
				'selectors'  => array(
					'{{WRAPPER}} .tmq-marquee' => '--tmq-fade: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'fade_edges' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Text ---------------- */
		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .tmq-text',
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 300,
					),
					'em' => array(
						'min' => 0,
						'max' => 8,
						'step' => 0.1,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 40,
				),
				'selectors'  => array(
					'{{WRAPPER}} .tmq-marquee' => '--tmq-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'tabs_text_color' );

		$this->start_controls_tab(
			'tab_text_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .tmq-text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_text_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'text_color_hover',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .tmq-item:hover .tmq-text, {{WRAPPER}} .tmq-item:focus-visible .tmq-text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Text_Stroke::get_type(),
			array(
				'name'      => 'text_stroke',
				'selector'  => '{{WRAPPER}} .tmq-text',
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'text_shadow',
				'selector' => '{{WRAPPER}} .tmq-text',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Separator ---------------- */
		$this->start_controls_section(
			'section_style_separator',
			array(
				'label'     => __( 'Separator', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'separator_type!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'separator_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 200,
					),
					'em' => array(
						'min' => 0.2,
						'max' => 6,
						'step' => 0.1,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .tmq-sep' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'separator_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .tmq-sep' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = ! empty( $settings['items'] ) ? $settings['items'] : array();

		$primary = '';
		$copy    = '';
		foreach ( $items as $index => $item ) {
			$primary .= $this->get_item_html( $item, $settings, $index, false );
			$copy    .= $this->get_item_html( $item, $settings, $index, true );
		}

		if ( '' === $primary ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Add some text to start the marquee.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$speed = ! empty( $settings['speed']['size'] ) ? (float) $settings['speed']['size'] : 80;
		$speed = max( 5, $speed );

		$classes = array( 'tmq-marquee' );
		// Direction is per-device (selectors on the control). The class below is only
		// kept for widgets saved before that, so they still reverse without a CSS regeneration.
		$has_device_direction = false;
		foreach ( $settings as $key => $value ) {
			if ( 0 === strpos( $key, 'direction_' ) && '' !== $value && null !== $value ) {
				$has_device_direction = true;
				break;
			}
		}
		if ( ! $has_device_direction && 'right' === ( $settings['direction'] ?? '' ) ) {
			$classes[] = 'tmq-reverse';
		}
		if ( 'yes' === $settings['pause_on_hover'] ) {
			$classes[] = 'tmq-pause';
		}
		if ( 'yes' === $settings['fade_edges'] ) {
			$classes[] = 'tmq-fade';
		}

		// Every value below is escaped inside get_item_html() or here.
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		$show_pause = 'yes' === $settings['show_pause_button'];
		if ( $show_pause ) {
			echo '<div class="imagint-mq-wrap">';
		}
		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-speed="' . esc_attr( $speed ) . '" data-scroll-label="' . esc_attr__( 'Scrollable text list', 'elementor-addon' ) . '">';
		echo '<div class="tmq-track">';
		echo '<div class="tmq-group">' . $primary . '</div>';
		echo '<div class="tmq-group" aria-hidden="true">' . $copy . '</div>';
		echo '</div></div>';
		if ( $show_pause ) {
			printf(
				'<button type="button" class="imagint-mq-pause" aria-pressed="false" aria-label="%1$s" data-label-pause="%1$s" data-label-play="%2$s"><svg class="imagint-mq-icon-pause" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><rect x="3" y="2" width="3.5" height="12" rx="1"/><rect x="9.5" y="2" width="3.5" height="12" rx="1"/></svg><svg class="imagint-mq-icon-play" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M4 2.5v11a.8.8 0 0 0 1.2.7l9-5.5a.8.8 0 0 0 0-1.4l-9-5.5A.8.8 0 0 0 4 2.5z"/></svg></button></div>',
				esc_attr__( 'Pause animation', 'elementor-addon' ),
				esc_attr__( 'Play animation', 'elementor-addon' )
			);
		}
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Build the separator markup (shared by every item).
	 *
	 * @param array $settings Widget settings.
	 * @return string Escaped HTML, or empty string for no separator.
	 */
	private function get_separator_html( $settings ) {
		$type = isset( $settings['separator_type'] ) ? $settings['separator_type'] : 'none';

		if ( 'text' === $type ) {
			$symbol = isset( $settings['separator_text'] ) ? trim( $settings['separator_text'] ) : '';
			return '' === $symbol ? '' : '<span class="tmq-sep" aria-hidden="true">' . esc_html( $symbol ) . '</span>';
		}

		if ( 'icon' === $type && ! empty( $settings['separator_icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $settings['separator_icon'], array( 'aria-hidden' => 'true' ) );
			$icon = ob_get_clean();
			return '' === $icon ? '' : '<span class="tmq-sep" aria-hidden="true">' . $icon . '</span>';
		}

		return '';
	}

	/**
	 * Build the markup for one item (text + trailing separator).
	 *
	 * Every item carries its own separator, including the last one, so
	 * the join between the two copies of the loop looks like every other.
	 *
	 * @param array $item     Repeater row.
	 * @param array $settings Widget settings.
	 * @param int   $index    Row index.
	 * @param bool  $is_copy  True for the aria-hidden duplicate.
	 * @return string Escaped HTML, or empty string if the row has no text.
	 */
	private function get_item_html( $item, $settings, $index, $is_copy ) {
		$text = isset( $item['text'] ) ? trim( $item['text'] ) : '';
		if ( '' === $text ) {
			return '';
		}

		$inner = '<span class="tmq-text">' . esc_html( $text ) . '</span>' . $this->get_separator_html( $settings );

		if ( empty( $item['link']['url'] ) ) {
			return '<div class="tmq-item">' . $inner . '</div>';
		}

		$key = 'tmq_link_' . ( $is_copy ? 'c' : 'p' ) . '_' . $index;
		$this->add_render_attribute( $key, 'class', 'tmq-item' );
		$this->add_link_attributes( $key, $item['link'] );
		if ( $is_copy ) {
			$this->add_render_attribute( $key, 'tabindex', '-1' );
		}

		return '<a ' . $this->get_render_attribute_string( $key ) . '>' . $inner . '</a>';
	}
}
