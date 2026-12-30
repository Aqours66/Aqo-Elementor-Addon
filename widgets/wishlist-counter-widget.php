<?php
/**
 * Wishlist Counter Widget
 *
 * A heart icon with the number of saved items, that links to the wishlist page.
 * Made for headers. The number is filled in by wishlist.js after the page
 * loads (so it also works on cached pages) and changes the moment the visitor
 * saves or removes something with a Wishlist Button.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Wishlist_Counter_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_wishlist_counter';
	}

	public function get_title() {
		return __( 'Wishlist Counter', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-heart';
	}

	public function get_keywords() {
		return array( 'wishlist', 'wish list', 'favorite', 'favourite', 'heart', 'counter', 'count', 'header', 'woocommerce' );
	}

	public function get_script_depends() {
		return array( 'wishlist-script' );
	}

	public function get_style_depends() {
		return array( 'wishlist-style' );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_counter',
			array(
				'label' => __( 'Counter', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'link',
			array(
				'label'       => __( 'Wishlist Page', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://your-site.com/wishlist',
				'description' => __( 'The page that shows the saved items (a page with a Loop Grid whose Source is \"Wishlist\"). Leave empty to show the counter without a link.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'Leave empty for the built-in heart.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => __( 'Text (Optional)', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'       => __( 'Name For Screen Readers', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Wishlist', 'elementor-addon' ),
				'description' => __( 'Used when there is no visible text.', 'elementor-addon' ),
				'condition'   => array( 'label' => '' ),
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show The Number', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'count_style',
			array(
				'label'     => __( 'Number Style', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'badge',
				'options'   => array(
					'badge'  => __( 'Badge on the icon', 'elementor-addon' ),
					'inline' => __( 'Next to the icon', 'elementor-addon' ),
				),
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'hide_zero',
			array(
				'label'        => __( 'Hide The Number When It Is 0', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'bump',
			array(
				'label'        => __( 'Bounce When The Number Changes', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'style_counter',
			array(
				'label' => __( 'Icon And Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'elementor-addon' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .imagint-wl' => '--imagint-wl-align: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 10, 'max' => 80 ),
					'em' => array( 'min' => 0.5, 'max' => 5, 'step' => 0.1 ),
				),
				'selectors'  => array( '{{WRAPPER}} .imagint-wl-counter' => '--imagint-wl-icon: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wl-counter' => '--imagint-wl-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .imagint-wl-counter__label, {{WRAPPER}} .imagint-wl-counter--inline .imagint-wl-counter__count',
			)
		);

		$this->start_controls_tabs( 'counter_tabs' );

		$this->start_controls_tab( 'counter_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Icon And Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-wl-counter' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'counter_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'color_hover',
			array(
				'label'     => __( 'Icon And Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} a.imagint-wl-counter:hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		$this->start_controls_section(
			'style_badge',
			array(
				'label'     => __( 'Number', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'count_style' => 'badge' ),
				'selectors' => array( '{{WRAPPER}} .imagint-wl-counter--badge .imagint-wl-counter__count' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'count_style' => 'badge' ),
				'selectors' => array( '{{WRAPPER}} .imagint-wl-counter--badge .imagint-wl-counter__count' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'badge_size',
			array(
				'label'      => __( 'Badge Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 40 ) ),
				'condition'  => array( 'count_style' => 'badge' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-wl-counter--badge .imagint-wl-counter__count' => 'min-width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; line-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'badge_x',
			array(
				'label'      => __( 'Badge Position: Right', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => -30, 'max' => 30 ) ),
				'condition'  => array( 'count_style' => 'badge' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wl-counter--badge .imagint-wl-counter__count' => 'right: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'badge_y',
			array(
				'label'      => __( 'Badge Position: Top', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => -30, 'max' => 30 ) ),
				'condition'  => array( 'count_style' => 'badge' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-wl-counter--badge .imagint-wl-counter__count' => 'top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'badge_typography',
				'selector' => '{{WRAPPER}} .imagint-wl-counter__count',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$editing  = $this->is_editing();

		Imagint_Wishlist::print_config();

		$show_count = 'yes' === $settings['show_count'];
		$style      = ( isset( $settings['count_style'] ) && 'inline' === $settings['count_style'] ) ? 'inline' : 'badge';
		$label      = trim( (string) $settings['label'] );
		$has_link   = ! empty( $settings['link']['url'] );

		$classes = array( 'imagint-wl-counter', 'imagint-wl-counter--' . $style, 'is-empty' );
		if ( 'yes' === $settings['hide_zero'] ) {
			$classes[] = 'imagint-wl-counter--hide-zero';
		}
		if ( 'yes' === $settings['bump'] ) {
			$classes[] = 'imagint-wl-counter--bump';
		}

		$this->add_render_attribute( 'counter', 'class', $classes );
		if ( '' === $label ) {
			$this->add_render_attribute( 'counter', 'aria-label', (string) $settings['aria_label'] );
		}

		if ( $has_link ) {
			$this->add_link_attributes( 'counter', $settings['link'] );
		}
		$tag = $has_link ? 'a' : 'span';

		$icon = '';
		if ( is_array( $settings['icon'] ) && ! empty( $settings['icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $settings['icon'], array( 'aria-hidden' => 'true' ) );
			$icon = (string) ob_get_clean();
		} else {
			$icon = '<svg class="imagint-wl-heart" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';
		}

		$count = $show_count ? '<span class="imagint-wl-counter__count" data-count="0">0</span>' : '';

		echo '<div class="imagint-wl imagint-wl--counter">';
		echo '<' . $tag . ' ' . $this->get_render_attribute_string( 'counter' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attribute string.
		echo '<span class="imagint-wl-counter__icon">' . $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup from Elementor or the built-in SVG.
		if ( 'badge' === $style ) {
			echo $count; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup.
		}
		echo '</span>';
		if ( '' !== $label ) {
			echo '<span class="imagint-wl-counter__label">' . esc_html( $label ) . '</span>';
		}
		if ( 'inline' === $style ) {
			echo $count; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup.
		}
		echo '</' . $tag . '>';
		echo '</div>';

		if ( $editing && ! $has_link ) {
			echo '<div class="imagint-wl-notice">' . esc_html__( 'Choose the Wishlist Page in the Counter section to make the counter a link.', 'elementor-addon' ) . '</div>';
		}
	}

	private function is_editing() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}
}
