<?php
/**
 * Compare Bar Widget
 *
 * A bar that stays at the bottom (or top) of the screen and shows the
 * products the visitor picked with the Compare Button: a small picture of
 * each with a remove button, how many of the allowed products are picked, a
 * Clear all link and a button that opens the comparison page.
 *
 *  - It only appears once the visitor has picked a product, so it can be
 *    dropped in the Footer template and shows on every page.
 *  - It hides itself on the comparison page.
 *  - The page only holds an empty bar; compare.js fills it, so it also works
 *    on cached pages. In the Elementor editor it shows two sample products so
 *    it can be styled.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Compare_Bar_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_compare_bar';
	}

	public function get_title() {
		return __( 'Compare Bar', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-sticky';
	}

	public function get_keywords() {
		return array( 'compare', 'comparison', 'bar', 'floating', 'sticky', 'product', 'woocommerce', 'shop' );
	}

	public function get_script_depends() {
		return array( 'compare-script' );
	}

	public function get_style_depends() {
		return array( 'compare-style' );
	}

	/** Selector of the bar. */
	private function bar( $suffix = '' ) {
		return '{{WRAPPER}} .imagint-cmp-bar' . $suffix;
	}

	protected function register_controls() {

		/* ---------------- Content: Bar ---------------- */
		$this->start_controls_section(
			'section_bar',
			array(
				'label' => __( 'Bar', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'compare_page',
			array(
				'label'       => __( 'Compare Page', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-site.com/compare',
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'The page that has the Compare Table widget. The button of the bar opens it.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'position',
			array(
				'label'   => __( 'Position', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bottom',
				'options' => array(
					'bottom' => __( 'Bottom of the screen', 'elementor-addon' ),
					'top'    => __( 'Top of the screen', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'min_items',
			array(
				'label'   => __( 'Show The Bar From', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '1',
				'options' => array(
					'1' => __( '1 product picked', 'elementor-addon' ),
					'2' => __( '2 products picked', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'hide_on_page',
			array(
				'label'        => __( 'Hide On The Compare Page', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'The table is already there, so the bar is not needed.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'pad_page',
			array(
				'label'        => __( 'Keep The End Of The Page Clear', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Adds space at the bottom of the page while the bar is showing, so it never covers the footer.', 'elementor-addon' ),
				'condition'    => array( 'position' => 'bottom' ),
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Show Title', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'title',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Compare products', 'elementor-addon' ),
				'condition' => array( 'show_title' => 'yes' ),
			)
		);

		$this->add_control(
			'text_count',
			array(
				'label'       => __( 'Counter Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( '{n} of {max} selected', 'elementor-addon' ),
				'description' => __( '{n} is how many products are picked and {max} how many can be picked. Leave empty to hide it.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_slots',
			array(
				'label'        => __( 'Show Empty Places', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Dashed boxes for the products that can still be added.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'go_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Compare now', 'elementor-addon' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'show_clear',
			array(
				'label'        => __( 'Show "Clear All"', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'clear_text',
			array(
				'label'     => __( 'Clear All Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Clear all', 'elementor-addon' ),
				'condition' => array( 'show_clear' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Messages ---------------- */
		$this->start_controls_section(
			'section_messages',
			array(
				'label' => __( 'Messages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'msg_full',
			array(
				'label'       => __( 'Message When The List Is Full', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'You can compare up to {max} products. Remove one first.', 'elementor-addon' ),
				'description' => __( 'Shown in the bar for a few seconds when someone tries to add one more.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text_need',
			array(
				'label'       => __( 'Hint When Only 1 Is Picked', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Add at least 2 products to compare them', 'elementor-addon' ),
				'description' => __( 'The button waits until 2 products are picked. This text shows when the mouse is over it.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'aria_remove',
			array(
				'label'       => __( 'Remove Button Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Remove %s from the comparison', 'elementor-addon' ),
				'description' => __( 'What a screen reader says for the small remove button. %s becomes the product name.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'   => __( 'Bar Name', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Product comparison', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Bar ---------------- */
		$this->start_controls_section(
			'style_bar',
			array(
				'label' => __( 'Bar', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'bar_max',
			array(
				'label'      => __( 'Maximum Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 320, 'max' => 1600 ),
					'%'  => array( 'min' => 30, 'max' => 100 ),
				),
				'selectors'  => array( $this->bar() => '--imagint-cmp-bar-max: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_offset',
			array(
				'label'      => __( 'Distance From The Screen Edge', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( $this->bar() => '--imagint-cmp-offset: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'bar_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->bar() => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'bar_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->bar() => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'bar_border',
				'selector' => $this->bar(),
			)
		);

		$this->add_responsive_control(
			'bar_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $this->bar() => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $this->bar() => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'bar_shadow',
				'selector' => $this->bar(),
			)
		);

		$this->add_control(
			'bar_z',
			array(
				'label'       => __( 'Z-Index', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 999999,
				'selectors'   => array( $this->bar() => 'z-index: {{VALUE}};' ),
				'description' => __( 'Raise it if a sticky header or a chat button covers the bar.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Text ---------------- */
		$this->start_controls_section(
			'style_text',
			array(
				'label' => __( 'Title And Counter', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => __( 'Title Typography', 'elementor-addon' ),
				'selector' => $this->bar( ' .imagint-cmp-bar__title' ),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->bar( ' .imagint-cmp-bar__title' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'count_typography',
				'label'     => __( 'Counter Typography', 'elementor-addon' ),
				'selector'  => $this->bar( ' .imagint-cmp-bar__count' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'count_color',
			array(
				'label'     => __( 'Counter Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->bar( ' .imagint-cmp-bar__count' ) => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Products ---------------- */
		$this->start_controls_section(
			'style_products',
			array(
				'label' => __( 'Products', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'thumb_size',
			array(
				'label'      => __( 'Picture Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 28, 'max' => 120 ) ),
				'selectors'  => array( $this->bar() => '--imagint-cmp-thumb: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'thumb_radius',
			array(
				'label'      => __( 'Picture Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					$this->bar( ' .imagint-cmp-bar__item' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					$this->bar( ' .imagint-cmp-bar__slot' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'remove_bg',
			array(
				'label'     => __( 'Remove Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->bar( ' .imagint-cmp-bar__remove' ) => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'remove_color',
			array(
				'label'     => __( 'Remove Button Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->bar( ' .imagint-cmp-bar__remove' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Buttons ---------------- */
		$this->start_controls_section(
			'style_buttons',
			array(
				'label' => __( 'Buttons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'go_typography',
				'label'    => __( 'Button Typography', 'elementor-addon' ),
				'selector' => $this->bar( ' .imagint-cmp-bar__go' ),
			)
		);

		$this->start_controls_tabs( 'go_tabs' );

		foreach (
			array(
				'normal' => array( __( 'Normal', 'elementor-addon' ), '' ),
				'hover'  => array( __( 'Hover', 'elementor-addon' ), ':hover' ),
			) as $key => $state
		) {
			$sel = $this->bar( ' .imagint-cmp-bar__go' . $state[1] );

			$this->start_controls_tab( 'go_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'go_color_' . $key,
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'go_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'background-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'go_radius',
			array(
				'label'      => __( 'Button Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'separator'  => 'before',
				'selectors'  => array( $this->bar( ' .imagint-cmp-bar__go' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'go_padding',
			array(
				'label'      => __( 'Button Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $this->bar( ' .imagint-cmp-bar__go' ) => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'clear_color',
			array(
				'label'     => __( 'Clear All Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'condition' => array( 'show_clear' => 'yes' ),
				'selectors' => array( $this->bar( ' .imagint-cmp-bar__clear' ) => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'clear_typography',
				'label'     => __( 'Clear All Typography', 'elementor-addon' ),
				'selector'  => $this->bar( ' .imagint-cmp-bar__clear' ),
				'condition' => array( 'show_clear' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	private function is_editing() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	/** A grey sample picture for the editor preview. */
	private function sample_item() {
		return '<li class="imagint-cmp-bar__item"><span class="imagint-cmp-bar__thumb"><svg viewBox="0 0 24 24" width="100%" height="100%" aria-hidden="true" focusable="false" style="display:block;padding:25%;box-sizing:border-box;fill:none;stroke:#9ca3af;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></span>'
			. '<button type="button" class="imagint-cmp-bar__remove" tabindex="-1" aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button></li>';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$editing  = $this->is_editing();

		Imagint_Compare::print_config();

		$max      = Imagint_Compare::max_items();
		$top      = 'top' === $settings['position'];
		$has_link = ! empty( $settings['compare_page']['url'] );
		$show_slots = 'yes' === $settings['show_slots'];

		$classes = array( 'imagint-cmp-bar', $top ? 'imagint-cmp-bar--top' : 'imagint-cmp-bar--bottom' );
		if ( $editing ) {
			$classes[] = 'is-preview';
			$classes[] = 'is-visible';
		}

		$this->add_render_attribute(
			'bar',
			array(
				'class'              => $classes,
				'role'               => 'region',
				'aria-label'         => (string) $settings['aria_label'],
				'aria-hidden'        => $editing ? 'false' : 'true',
				'data-min'           => '2' === $settings['min_items'] ? '2' : '1',
				'data-slots'         => $show_slots ? '1' : '0',
				'data-pad'           => ( ! $top && 'yes' === $settings['pad_page'] ) ? '1' : '0',
				'data-hide-on-page'  => 'yes' === $settings['hide_on_page'] ? '1' : '0',
				'data-page'          => $has_link ? esc_url_raw( $settings['compare_page']['url'] ) : '',
				'data-text-count'    => (string) $settings['text_count'],
				'data-aria-remove'   => (string) $settings['aria_remove'],
				'data-msg-full'      => (string) $settings['msg_full'],
				'data-text-need'     => (string) $settings['text_need'],
			)
		);

		$go_tag = $has_link ? 'a' : 'span';
		$this->add_render_attribute( 'go', 'class', array( 'imagint-cmp-bar__go', 'is-disabled' ) );
		if ( $has_link ) {
			$this->add_link_attributes( 'go', $settings['compare_page'] );
			$this->add_render_attribute( 'go', 'aria-disabled', 'true' );
		}

		echo '<div ' . $this->get_render_attribute_string( 'bar' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attribute string.
		echo '<div class="imagint-cmp-bar__main">';

		$count_text = trim( (string) $settings['text_count'] );
		if ( ( 'yes' === $settings['show_title'] && '' !== trim( (string) $settings['title'] ) ) || '' !== $count_text ) {
			echo '<div class="imagint-cmp-bar__info">';
			if ( 'yes' === $settings['show_title'] && '' !== trim( (string) $settings['title'] ) ) {
				echo '<span class="imagint-cmp-bar__title">' . esc_html( $settings['title'] ) . '</span>';
			}
			if ( '' !== $count_text ) {
				$preview_count = str_replace( array( '{n}', '{max}' ), array( '2', (string) $max ), $count_text );
				echo '<span class="imagint-cmp-bar__count">' . esc_html( $editing ? $preview_count : '' ) . '</span>';
			}
			echo '</div>';
		}

		echo '<ul class="imagint-cmp-bar__items">';
		if ( $editing ) {
			echo $this->sample_item() . $this->sample_item(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup.
			if ( $show_slots ) {
				for ( $i = 2; $i < $max; $i++ ) {
					echo '<li class="imagint-cmp-bar__slot" aria-hidden="true"></li>';
				}
			}
		}
		echo '</ul>';

		echo '<div class="imagint-cmp-bar__actions">';
		if ( 'yes' === $settings['show_clear'] ) {
			echo '<button type="button" class="imagint-cmp-bar__clear" data-cmp-clear>' . esc_html( $settings['clear_text'] ) . '</button>';
		}
		echo '<' . $go_tag . ' ' . $this->get_render_attribute_string( 'go' ) . '>' . esc_html( $settings['go_text'] ) . '</' . $go_tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attribute string; the tag is a fixed choice.
		echo '</div>';

		echo '</div>';
		echo '<div class="imagint-cmp-bar__notice" role="status" hidden></div>';
		echo '</div>';

		if ( $editing && ! $has_link ) {
			echo '<div class="imagint-cmp-notice">' . esc_html__( 'Choose the Compare Page in the Bar section, so the button knows where to go. On the live site the bar only shows after a visitor picked a product, and stays at the edge of the screen.', 'elementor-addon' ) . '</div>';
		}
	}
}
