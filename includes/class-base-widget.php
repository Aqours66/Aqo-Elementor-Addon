<?php
/**
 * Base Widget Class
 *
 * Provides common functionality for all custom widgets
 * Reduces code duplication across multiple widget files
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Imagint_Base_Widget extends \Elementor\Widget_Base {

	/**
	 * Get widget category
	 *
	 * All Imagint widgets belong to the same category
	 */
	public function get_categories() {
		// One panel category per group (Galleries, Cards, Motion ...) so the
		// widget library is easy to scan. The group comes from the class name:
		// Elementor_Timeline_Widget => "timeline-widget".
		if ( apply_filters( 'imagint_split_widget_categories', true ) && class_exists( 'Admin_Menu' ) ) {
			$slug = strtolower( str_replace( '_', '-', preg_replace( '/^Elementor_/', '', ltrim( static::class, '\\' ) ) ) );
			return array( 'imagint-' . Admin_Menu::widget_group_key( $slug ) );
		}
		return array( 'imagint-widgets' );
	}

	/**
	 * True once the "What is this?" help box has been added to this widget.
	 *
	 * @var bool
	 */
	private $imagint_help_added = false;

	/**
	 * Adds a short "What is this?" box (what the widget does, who it is for, and
	 * how to use it) at the top of the first Content section of every Imagint
	 * widget. The text lives in Widget_Help, one place for all widgets.
	 *
	 * @param string $section_id Section id.
	 * @param array  $args       Section args.
	 */
	public function start_controls_section( $section_id, array $args = array() ) {
		parent::start_controls_section( $section_id, $args );

		if ( $this->imagint_help_added || ! class_exists( 'Widget_Help' ) ) {
			return;
		}

		$tab = isset( $args['tab'] ) ? $args['tab'] : \Elementor\Controls_Manager::TAB_CONTENT;
		if ( \Elementor\Controls_Manager::TAB_CONTENT !== $tab ) {
			return;
		}
		$this->imagint_help_added = true;

		// Elementor_Before_After_Widget => "before-after-widget".
		$slug = strtolower( str_replace( '_', '-', preg_replace( '/^Elementor_/', '', ltrim( static::class, '\\' ) ) ) );
		$html = Widget_Help::box( 'widget', $slug );
		if ( '' === $html ) {
			return;
		}

		$this->add_control(
			'imagint_help_intro',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => $html,
				'content_classes' => 'imagint-help elementor-panel-alert elementor-panel-alert-info',
			)
		);
	}

	/**
	 * Get alt text for an image
	 *
	 * Retrieves alt text from attachment metadata (empty string if none)
	 *
	 * @param array $image Image data array with 'id' and 'url'
	 * @return string Alt text
	 */
	protected function get_image_alt( $image ) {
		if ( ! empty( $image['id'] ) ) {
			$alt = get_post_meta( $image['id'], '_wp_attachment_image_alt', true );
			if ( $alt ) {
				return $alt;
			}
		}
		// Empty alt marks the image as decorative, which is better for
		// accessibility than the same generic phrase on every image.
		return '';
	}

	/**
	 * Safely render SVG icon
	 *
	 * Escapes SVG content to prevent XSS vulnerabilities
	 *
	 * @param string $svg SVG markup
	 * @return string Escaped SVG markup
	 */
	protected function render_safe_svg( $svg ) {
		// Allow SVG tags and common attributes
		$allowed_html = array(
			'svg'    => array(
				'width'      => true,
				'height'     => true,
				'viewBox'    => true,
				'fill'       => true,
				'stroke'     => true,
				'stroke-width' => true,
				'stroke-linecap' => true,
				'stroke-linejoin' => true,
				'class'      => true,
				'xmlns'      => true,
			),
			'circle' => array(
				'cx'     => true,
				'cy'     => true,
				'r'      => true,
				'fill'   => true,
				'stroke' => true,
			),
			'line'   => array(
				'x1'     => true,
				'y1'     => true,
				'x2'     => true,
				'y2'     => true,
				'stroke' => true,
			),
			'path'   => array(
				'd'      => true,
				'fill'   => true,
				'stroke' => true,
			),
			'rect'   => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'fill'   => true,
				'stroke' => true,
				'rx'     => true,
				'ry'     => true,
			),
			'polyline' => array(
				'points' => true,
				'fill'   => true,
				'stroke' => true,
			),
			'polygon' => array(
				'points' => true,
				'fill'   => true,
				'stroke' => true,
			),
		);

		return wp_kses( $svg, $allowed_html );
	}

	/**
	 * Style-tab helper: a colour + typography pair for one text element.
	 *
	 * @param string $key      Unique control prefix.
	 * @param string $label    Heading shown above the controls.
	 * @param string $selector CSS selector, e.g. '{{WRAPPER}} .xx-title'.
	 */
	protected function add_text_style( $key, $label, $selector ) {
		$this->add_control(
			$key . '_heading',
			array(
				'label'     => $label,
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			$key . '_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( $selector => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => $key . '_typography',
				'selector' => $selector,
			)
		);
	}

	/**
	 * Style-tab helper: background, border, radius, shadow and padding of one box.
	 *
	 * @param string $key      Unique control prefix.
	 * @param string $selector CSS selector of the box.
	 */
	protected function add_box_style( $key, $selector ) {
		$this->add_group_control(
			\Elementor\Group_Control_Background::get_type(),
			array(
				'name'     => $key . '_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => $selector,
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => $key . '_border',
				'selector' => $selector,
			)
		);
		$this->add_responsive_control(
			$key . '_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => $key . '_shadow',
				'selector' => $selector,
			)
		);
		$this->add_responsive_control(
			$key . '_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Style-tab helper: a button with Normal / Hover tabs, typography, radius and padding.
	 *
	 * @param string $key      Unique control prefix.
	 * @param string $selector CSS selector of the button.
	 */
	protected function add_button_style( $key, $selector ) {
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => $key . '_typography',
				'selector' => $selector,
			)
		);

		$this->start_controls_tabs( $key . '_tabs' );
		foreach ( array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), $selector ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), $selector . ':hover, ' . $selector . ':focus-visible' ),
		) as $state => $conf ) {
			$this->start_controls_tab( $key . '_tab_' . $state, array( 'label' => $conf[0] ) );
			$this->add_control(
				$key . '_color_' . $state,
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => array( $conf[1] => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				$key . '_bg_' . $state,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => array( $conf[1] => 'background-color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				$key . '_border_color_' . $state,
				array(
					'label'     => __( 'Border Color', 'elementor-addon' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => array( $conf[1] => 'border-color: {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => $key . '_border',
				'selector' => $selector,
			)
		);
		$this->add_responsive_control(
			$key . '_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			$key . '_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Get script dependencies (override in child classes)
	 *
	 * @return array Script handles this widget depends on
	 */
	public function get_script_depends() {
		return array();
	}

	/**
	 * Get style dependencies (override in child classes)
	 *
	 * @return array Style handles this widget depends on
	 */
	public function get_style_depends() {
		return array();
	}
}
