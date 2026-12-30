<?php
/**
 * Read More Widget
 *
 * Collapses long text to a set height (or number of lines) with a fade-out and
 * a "Read More / Read Less" toggle. The toggle is hidden automatically when the
 * text is short enough to fit. Without JavaScript the full text is shown.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Read_More_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_read_more';
	}

	public function get_title() {
		return __( 'Read More', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-text';
	}

	public function get_keywords() {
		return array( 'read more', 'read less', 'text', 'expand', 'collapse', 'toggle', 'excerpt', 'show more' );
	}

	public function get_script_depends(): array {
		return array( 'read-more-script' );
	}

	public function get_style_depends(): array {
		return array( 'read-more-style' );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'content',
			array(
				'label'   => __( 'Text', 'elementor-addon' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '<p>' . __( 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.', 'elementor-addon' ) . '</p><p>' . __( 'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.', 'elementor-addon' ) . '</p><p>' . __( 'Sed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium, totam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae dicta sunt explicabo.', 'elementor-addon' ) . '</p>',
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Settings ---------------- */
		$this->start_controls_section(
			'section_settings',
			array(
				'label' => __( 'Read More Settings', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'collapse_by',
			array(
				'label'   => __( 'Collapse By', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'height',
				'options' => array(
					'height' => __( 'Height', 'elementor-addon' ),
					'lines'  => __( 'Number of Lines', 'elementor-addon' ),
				),
			)
		);

		$this->add_responsive_control(
			'collapsed_height',
			array(
				'label'      => __( 'Collapsed Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 40, 'max' => 800 ),
					'em' => array( 'min' => 2, 'max' => 40 ),
					'vh' => array( 'min' => 5, 'max' => 100 ),
				),
				'default'    => array( 'size' => 150, 'unit' => 'px' ),
				'condition'  => array( 'collapse_by' => 'height' ),
				'selectors'  => array(
					'{{WRAPPER}} .rm-wrapper' => '--rm-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'collapsed_lines',
			array(
				'label'      => __( 'Visible Lines', 'elementor-addon' ),
				'type'       => Controls_Manager::NUMBER,
				'min'        => 1,
				'max'        => 30,
				'default'    => 4,
				'condition'  => array( 'collapse_by' => 'lines' ),
				'selectors'  => array(
					'{{WRAPPER}} .rm-wrapper' => '--rm-lines: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'more_text',
			array(
				'label'   => __( 'Read More Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Read More', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'less_text',
			array(
				'label'   => __( 'Read Less Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Read Less', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'button_icon',
			array(
				'label'       => __( 'Button Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Icon Position', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'after',
				'toggle'    => false,
				'options'   => array(
					'before' => array( 'title' => __( 'Before', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'after'  => array( 'title' => __( 'After', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
				'condition' => array( 'button_icon[value]!' => '' ),
			)
		);

		$this->add_control(
			'rotate_icon',
			array(
				'label'        => __( 'Flip Icon When Expanded', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'button_icon[value]!' => '' ),
			)
		);

		$this->add_control(
			'collapse_style',
			array(
				'label'     => __( 'Collapsed Text Ending', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'fade',
				'options'   => array(
					'fade'     => __( 'Fade Out', 'elementor-addon' ),
					'ellipsis' => __( 'Ellipsis (…) at end of last line', 'elementor-addon' ),
					'none'     => __( 'None (hard cut)', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'     => __( 'Animation Speed (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 2000,
				'step'      => 50,
				'default'   => 400,
				'selectors' => array(
					'{{WRAPPER}} .rm-wrapper' => '--rm-speed: {{VALUE}}ms;',
				),
			)
		);

		$this->add_control(
			'scroll_back',
			array(
				'label'        => __( 'Scroll Back on Read Less', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'If the top of the text is off screen after collapsing, scroll back up to it.', 'elementor-addon' ),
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

		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'    => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'  => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
					'justify' => array( 'title' => __( 'Justified', 'elementor-addon' ), 'icon' => 'eicon-text-align-justify' ),
				),
				'selectors' => array( '{{WRAPPER}} .rm-content' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .rm-content' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .rm-content',
			)
		);

		$this->add_control(
			'fade_color',
			array(
				'label'     => __( 'Fade Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'description' => __( 'Match this to the background behind the text.', 'elementor-addon' ),
				'condition' => array( 'collapse_style' => 'fade' ),
				'selectors' => array( '{{WRAPPER}} .rm-wrapper' => '--rm-fade-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'fade_height',
			array(
				'label'      => __( 'Fade Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 200 ) ),
				'default'    => array( 'size' => 60, 'unit' => 'px' ),
				'condition'  => array( 'collapse_style' => 'fade' ),
				'selectors'  => array( '{{WRAPPER}} .rm-wrapper' => '--rm-fade-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Button ---------------- */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'button_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'flex-start',
				'selectors' => array( '{{WRAPPER}} .rm-toggle-wrap' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'button_spacing',
			array(
				'label'      => __( 'Space Above Button', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .rm-toggle-wrap' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .rm-toggle',
			)
		);

		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Icon Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'condition'  => array( 'button_icon[value]!' => '' ),
				'selectors'  => array( '{{WRAPPER}} .rm-toggle' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .rm-toggle' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .rm-toggle' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .rm-toggle:hover, {{WRAPPER}} .rm-toggle:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .rm-toggle:hover, {{WRAPPER}} .rm-toggle:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_border_hover',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .rm-toggle:hover, {{WRAPPER}} .rm-toggle:focus-visible' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} .rm-toggle',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .rm-toggle' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow',
				'selector' => '{{WRAPPER}} .rm-toggle',
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .rm-toggle' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Button icon markup (empty string when no icon is chosen).
	 */
	private function get_icon_markup( $icon ) {
		if ( empty( $icon['value'] ) ) {
			return '';
		}
		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		$html = ob_get_clean();
		return $html ? '<span class="rm-icon">' . $html . '</span>' : '';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		if ( empty( $settings['content'] ) ) {
			return;
		}

		$id        = 'rm-content-' . $this->get_id();
		$mode      = 'lines' === $settings['collapse_by'] ? 'lines' : 'height';
		$more      = '' !== (string) $settings['more_text'] ? $settings['more_text'] : __( 'Read More', 'elementor-addon' );
		$less      = '' !== (string) $settings['less_text'] ? $settings['less_text'] : __( 'Read Less', 'elementor-addon' );
		$icon_html = $this->get_icon_markup( isset( $settings['button_icon'] ) ? $settings['button_icon'] : array() );

		$style = isset( $settings['collapse_style'] ) ? $settings['collapse_style'] : 'fade';

		$classes = 'rm-wrapper';
		if ( 'fade' === $style ) {
			$classes .= ' rm-has-fade';
		} elseif ( 'ellipsis' === $style ) {
			$classes .= ' rm-has-ellipsis';
		}
		if ( $icon_html && 'yes' === $settings['rotate_icon'] ) {
			$classes .= ' rm-flip-icon';
		}

		echo '<div class="' . esc_attr( $classes ) . '"'
			. ' data-mode="' . esc_attr( $mode ) . '"'
			. ' data-scroll-back="' . esc_attr( 'yes' === $settings['scroll_back'] ? 'true' : 'false' ) . '">';

		echo '<div class="rm-content" id="' . esc_attr( $id ) . '"><div class="rm-inner">';
		echo $this->parse_text_editor( $settings['content'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</div></div>';

		echo '<div class="rm-toggle-wrap">';
		echo '<button type="button" class="rm-toggle" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '">';
		if ( $icon_html && 'before' === $settings['icon_position'] ) {
			echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<span class="rm-label" data-more="' . esc_attr( $more ) . '" data-less="' . esc_attr( $less ) . '">' . esc_html( $more ) . '</span>';
		if ( $icon_html && 'before' !== $settings['icon_position'] ) {
			echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</button>';
		echo '</div>';

		echo '</div>';
	}
}
