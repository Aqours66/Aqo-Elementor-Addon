<?php
/**
 * Compare Button Widget
 *
 * A button that adds a WooCommerce product to the visitor's comparison and
 * takes it out again. Pairs with the Compare Bar (the floating bar) and the
 * Compare Table (the side-by-side page).
 *
 *  - Works inside a Loop Item template (Loop Grid / Loop Carousel), on a
 *    product page and on a Single Product template: it uses the product of
 *    the loop.
 *  - The list is kept in a cookie (see Imagint_Compare). The page only holds
 *    a neutral button; compare.js paints the "added" state after load, so it
 *    also works on cached pages.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Compare_Button_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;

	public function get_name() {
		return 'imagint_compare_button';
	}

	public function get_title() {
		return __( 'Compare Button', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-column';
	}

	public function get_keywords() {
		return array( 'compare', 'comparison', 'versus', 'vs', 'product', 'woocommerce', 'shop', 'loop', 'button' );
	}

	public function get_script_depends() {
		return array( 'compare-script' );
	}

	public function get_style_depends() {
		return array( 'compare-style' );
	}

	/** Selector of the button. */
	private function btn( $suffix = '' ) {
		return '{{WRAPPER}} .imagint-cmp-btn' . $suffix;
	}

	protected function register_controls() {

		$this->register_product_source_controls();

		/* ---------------- Content: Button ---------------- */
		$this->start_controls_section(
			'section_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_text',
			array(
				'label'        => __( 'Show Text', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'text_add',
			array(
				'label'     => __( 'Text (Not Added)', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Compare', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'text_added',
			array(
				'label'     => __( 'Text (Added)', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Added to compare', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'Leave empty for the built-in compare icon.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'icon_active',
			array(
				'label'       => __( 'Icon When Added', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'Leave empty to use a tick (built-in icon) or the same icon as above.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Text Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'after',
				'options'   => array(
					'after'  => __( 'After the icon', 'elementor-addon' ),
					'before' => __( 'Before the icon', 'elementor-addon' ),
				),
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->add_control(
			'pop',
			array(
				'label'        => __( 'Pop Effect When Added', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Screen reader messages ---------------- */
		$this->start_controls_section(
			'section_a11y',
			array(
				'label' => __( 'Screen Reader Messages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'aria_add',
			array(
				'label'       => __( 'Button Name (Not Added)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Add to compare', 'elementor-addon' ),
				'description' => __( 'What a screen reader says for an icon-only button. When the text is shown, the text is used instead.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'aria_added',
			array(
				'label'   => __( 'Button Name (Added)', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Remove from compare', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'msg_added',
			array(
				'label'       => __( 'Message After Adding', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Added to compare', 'elementor-addon' ),
				'description' => __( 'Read out loud by screen readers. It is not shown on the screen.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'msg_removed',
			array(
				'label'   => __( 'Message After Removing', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Removed from compare', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'msg_full',
			array(
				'label'       => __( 'Message When The List Is Full', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'You can compare up to {max} products. Remove one first.', 'elementor-addon' ),
				'description' => __( '{max} becomes the number of products that can be compared (4 unless you change it with the imagint_compare_max filter). Read out loud by screen readers; the Compare Bar also shows it.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Button ---------------- */
		$this->start_controls_section(
			'style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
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
				'selectors'            => array( '{{WRAPPER}} .imagint-cmp' => '--imagint-cmp-align: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 10, 'max' => 60 ),
					'em' => array( 'min' => 0.5, 'max' => 4, 'step' => 0.1 ),
				),
				'selectors'  => array( $this->btn() => '--imagint-cmp-icon: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between Icon And Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'condition'  => array( 'show_text' => 'yes' ),
				'selectors'  => array( $this->btn() => '--imagint-cmp-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'text_typography',
				'selector'  => '{{WRAPPER}} .imagint-cmp-btn__text',
				'condition' => array( 'show_text' => 'yes' ),
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		foreach (
			array(
				'normal' => array( __( 'Normal', 'elementor-addon' ), '' ),
				'hover'  => array( __( 'Hover', 'elementor-addon' ), ':hover' ),
				'added'  => array( __( 'Added', 'elementor-addon' ), '.is-active' ),
			) as $key => $state
		) {
			$sel = $this->btn( $state[1] );

			$this->start_controls_tab( 'tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'color_' . $key,
				array(
					'label'     => __( 'Icon And Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'border_color_' . $key,
				array(
					'label'     => __( 'Border Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => $this->btn(),
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( $this->btn() => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $this->btn() => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow',
				'selector' => $this->btn(),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The icon of one state: the chosen icon, or the built-in one.
	 *
	 * @param array|null $icon  Value of an ICONS control.
	 * @param bool       $added True for the "added" state of the built-in icon (a tick).
	 */
	private function icon_html( $icon, $added ) {
		if ( is_array( $icon ) && ! empty( $icon['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			return (string) ob_get_clean();
		}

		// Feather icon set (MIT licence): "columns", and "check-square" for the added state.
		if ( $added ) {
			return '<svg class="imagint-cmp-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>';
		}
		return '<svg class="imagint-cmp-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7m0-18H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h7m0-18v18"/></svg>';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$editing  = $this->product_ctx_editing();
		$product  = $this->resolve_product_for_widget( $settings );

		if ( ! $product && ! $editing ) {
			return;
		}

		$product_id = $product ? (int) $product->get_id() : 0;

		Imagint_Compare::print_config();

		$show_text = 'yes' === $settings['show_text'];
		$text_add  = (string) $settings['text_add'];
		$text_on   = (string) $settings['text_added'];

		$classes = array( 'imagint-cmp-btn' );
		if ( 'yes' === $settings['pop'] ) {
			$classes[] = 'imagint-cmp-btn--pop';
		}
		if ( $show_text && 'before' === $settings['icon_position'] ) {
			$classes[] = 'imagint-cmp-btn--text-after';
		}

		$attrs = array(
			'type'             => 'button',
			'class'            => implode( ' ', $classes ),
			'data-cmp-id'      => $product_id,
			'aria-pressed'     => 'false',
			'data-msg-added'   => (string) $settings['msg_added'],
			'data-msg-removed' => (string) $settings['msg_removed'],
			'data-msg-full'    => (string) $settings['msg_full'],
		);

		if ( $show_text ) {
			// The visible text is the button's name.
			$attrs['data-text-add']   = $text_add;
			$attrs['data-text-added'] = $text_on;
		} else {
			$attrs['aria-label']      = (string) $settings['aria_add'];
			$attrs['data-aria-add']   = (string) $settings['aria_add'];
			$attrs['data-aria-added'] = (string) $settings['aria_added'];
		}

		$html = '';
		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
		}

		$has_off = is_array( $settings['icon'] ) && ! empty( $settings['icon']['value'] );
		$has_on  = is_array( $settings['icon_active'] ) && ! empty( $settings['icon_active']['value'] );

		$icon_off = $this->icon_html( $settings['icon'], false );
		if ( $has_on ) {
			$icon_on = $this->icon_html( $settings['icon_active'], true );
		} elseif ( $has_off ) {
			$icon_on = $icon_off;
		} else {
			$icon_on = $this->icon_html( null, true );
		}

		echo '<div class="imagint-cmp imagint-cmp--button">';
		echo '<button' . $html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped above.
		echo '<span class="imagint-cmp-btn__icon imagint-cmp-btn__icon--off">' . $icon_off . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup from Elementor or the built-in SVG.
		echo '<span class="imagint-cmp-btn__icon imagint-cmp-btn__icon--on">' . $icon_on . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $show_text ) {
			echo '<span class="imagint-cmp-btn__text">' . esc_html( $text_add ) . '</span>';
		}
		echo '</button>';
		echo '</div>';

		if ( $editing && ! $product_id ) {
			echo '<div class="imagint-cmp-notice">' . esc_html__( 'Preview only. No product was found yet: the button works on a product page, in a Loop Item template or when you type a Product ID.', 'elementor-addon' ) . '</div>';
		}
	}
}
