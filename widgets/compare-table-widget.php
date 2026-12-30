<?php
/**
 * Compare Table Widget
 *
 * The side-by-side comparison: one column per product the visitor picked with
 * the Compare Button, one row per detail (price, rating, availability, SKU,
 * description, weight, size, every product attribute, Add to cart).
 *
 *  - Put it on a normal page (for example /compare) and link the Compare Bar
 *    to that page.
 *  - Visitors can switch on "Only show differences" to hide the rows where
 *    every product is the same, and rows that differ can be highlighted.
 *  - The page only holds an empty frame; compare.js asks the server for the
 *    table of the products picked, so it also works on cached pages and shows
 *    the current price and stock. In the Elementor editor it shows your three
 *    newest products so the table can be styled.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Compare_Table_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_compare_table';
	}

	public function get_title() {
		return __( 'Compare Table', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-table';
	}

	public function get_keywords() {
		return array( 'compare', 'comparison', 'table', 'versus', 'vs', 'product', 'woocommerce', 'shop', 'specs' );
	}

	public function get_script_depends() {
		return array( 'compare-script' );
	}

	public function get_style_depends() {
		return array( 'compare-style' );
	}

	/** Selector inside the widget. */
	private function sel( $suffix = '' ) {
		return '{{WRAPPER}} .imagint-cmp-table-wrap' . $suffix;
	}

	/** A Yes / No switch. */
	private function switcher( $id, $label, $default = 'yes', array $extra = array() ) {
		$this->add_control(
			$id,
			array_merge(
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => $default,
				),
				$extra
			)
		);
	}

	protected function register_controls() {

		/* ---------------- Content: Rows ---------------- */
		$this->start_controls_section(
			'section_rows',
			array(
				'label' => __( 'What To Show', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->switcher( 'show_image', __( 'Product Picture', 'elementor-addon' ) );
		$this->switcher( 'show_remove', __( 'Remove Button', 'elementor-addon' ) );
		$this->switcher( 'show_price', __( 'Price', 'elementor-addon' ) );
		$this->switcher( 'show_rating', __( 'Rating', 'elementor-addon' ) );
		$this->switcher( 'show_stock', __( 'Availability', 'elementor-addon' ) );
		$this->switcher( 'show_sku', __( 'SKU', 'elementor-addon' ), '' );
		$this->switcher( 'show_desc', __( 'Short Description', 'elementor-addon' ), '' );

		$this->add_control(
			'desc_words',
			array(
				'label'     => __( 'Description Length (Words)', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 20,
				'min'       => 5,
				'max'       => 80,
				'condition' => array( 'show_desc' => 'yes' ),
			)
		);

		$this->switcher( 'show_weight', __( 'Weight', 'elementor-addon' ), '' );
		$this->switcher( 'show_dims', __( 'Dimensions', 'elementor-addon' ), '' );
		$this->switcher(
			'show_attrs',
			__( 'Product Attributes', 'elementor-addon' ),
			'yes',
			array( 'description' => __( 'One row for each attribute (Colour, Size, Material ...) that the products have. Only attributes that are set to show on the product page.', 'elementor-addon' ) )
		);
		$this->switcher( 'show_cart', __( 'Add To Cart Button', 'elementor-addon' ) );

		$this->end_controls_section();

		/* ---------------- Content: Behaviour ---------------- */
		$this->start_controls_section(
			'section_behaviour',
			array(
				'label' => __( 'Behaviour', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->switcher( 'show_diff', __( 'Show "Only Show Differences"', 'elementor-addon' ), 'yes', array( 'description' => __( 'A tick box above the table. When ticked, the rows where every product is the same are hidden.', 'elementor-addon' ) ) );
		$this->switcher( 'diff_default', __( 'Start With It Ticked', 'elementor-addon' ), '', array( 'condition' => array( 'show_diff' => 'yes' ) ) );
		$this->switcher( 'highlight', __( 'Highlight Differences', 'elementor-addon' ), 'yes', array( 'description' => __( 'Gives a soft colour to the rows where the products are not the same.', 'elementor-addon' ) ) );
		$this->switcher( 'sticky_col', __( 'Keep Row Names In View On Small Screens', 'elementor-addon' ) );
		$this->switcher( 'zebra', __( 'Striped Rows', 'elementor-addon' ), '' );

		$this->end_controls_section();

		/* ---------------- Content: Texts ---------------- */
		$this->start_controls_section(
			'section_texts',
			array(
				'label' => __( 'Texts', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'diff_label',
			array(
				'label'     => __( 'Tick Box Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Only show differences', 'elementor-addon' ),
				'condition' => array( 'show_diff' => 'yes' ),
			)
		);

		$this->add_control(
			'text_none',
			array(
				'label'       => __( 'Text When Nothing Is Picked', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => __( 'You have not picked any products to compare yet.', 'elementor-addon' ),
				'description' => __( 'Shown when the visitor opens the page without any product.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'shop_text',
			array(
				'label'   => __( 'Shop Button Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Browse products', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'shop_link',
			array(
				'label'       => __( 'Shop Button Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-site.com/shop',
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Leave empty to show no button.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text_one',
			array(
				'label'     => __( 'Text When Only 1 Is Picked', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => __( 'Pick at least one more product to compare them side by side.', 'elementor-addon' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'text_error',
			array(
				'label'   => __( 'Text When The Table Cannot Load', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'The comparison could not be loaded. Please refresh the page and try again.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Table ---------------- */
		$this->start_controls_section(
			'style_table',
			array(
				'label' => __( 'Table', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'label_width',
			array(
				'label'      => __( 'Row Name Column Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 80, 'max' => 320 ) ),
				'selectors'  => array( $this->sel() => '--imagint-cmp-label-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'col_min',
			array(
				'label'       => __( 'Product Column Minimum Width', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 120, 'max' => 400 ) ),
				'selectors'   => array( $this->sel() => '--imagint-cmp-col-min: {{SIZE}}{{UNIT}};' ),
				'description' => __( 'On a small screen the table scrolls sideways when the columns do not fit.', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'cell_padding',
			array(
				'label'      => __( 'Cell Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					$this->sel( ' .imagint-cmp-table th' ) => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					$this->sel( ' .imagint-cmp-table td' ) => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'cell_typography',
				'label'    => __( 'Text Typography', 'elementor-addon' ),
				'selector' => $this->sel( ' .imagint-cmp-cell' ),
			)
		);

		$this->add_control(
			'cell_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-cmp-table' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'table_bg',
			array(
				'label'     => __( 'Cell Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-cmp-table' ) => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$this->sel( ' .imagint-cmp-table th' ) => 'border-bottom-color: {{VALUE}};',
					$this->sel( ' .imagint-cmp-table td' ) => 'border-bottom-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'label_heading',
			array(
				'label'     => __( 'Row Names', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typography',
				'selector' => $this->sel( ' .imagint-cmp-label' ),
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-cmp-label' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'label_bg',
			array(
				'label'       => __( 'Background', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => array(
					$this->sel() => '--imagint-cmp-label-bg: {{VALUE}};',
					$this->sel( ' .imagint-cmp-label' ) => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'diff_heading',
			array(
				'label'     => __( 'Highlights', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'diff_bg',
			array(
				'label'       => __( 'Rows That Differ', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => array( $this->sel() => '--imagint-cmp-diff-bg: {{VALUE}};' ),
				'condition'   => array( 'highlight' => 'yes' ),
			)
		);

		$this->add_control(
			'zebra_bg',
			array(
				'label'     => __( 'Striped Rows', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel() => '--imagint-cmp-zebra: {{VALUE}};' ),
				'condition' => array( 'zebra' => 'yes' ),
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
			'img_width',
			array(
				'label'      => __( 'Picture Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 60, 'max' => 320 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
				),
				'condition'  => array( 'show_image' => 'yes' ),
				'selectors'  => array( $this->sel() => '--imagint-cmp-img: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'img_radius',
			array(
				'label'      => __( 'Picture Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'condition'  => array( 'show_image' => 'yes' ),
				'selectors'  => array( $this->sel( ' .imagint-cmp-prod__img img' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'name_typography',
				'label'     => __( 'Name Typography', 'elementor-addon' ),
				'selector'  => $this->sel( ' .imagint-cmp-prod__name' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'name_color',
			array(
				'label'     => __( 'Name Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$this->sel( ' .imagint-cmp-prod__name' ) => 'color: {{VALUE}};',
					$this->sel( ' .imagint-cmp-prod__name:hover' ) => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'price_typography',
				'label'     => __( 'Price Typography', 'elementor-addon' ),
				'selector'  => $this->sel( ' .imagint-cmp-row--price .imagint-cmp-cell' ),
				'condition' => array( 'show_price' => 'yes' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'show_price' => 'yes' ),
				'selectors' => array( $this->sel( ' .imagint-cmp-row--price .imagint-cmp-cell' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'remove_bg',
			array(
				'label'     => __( 'Remove Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'show_remove' => 'yes' ),
				'separator' => 'before',
				'selectors' => array( $this->sel( ' .imagint-cmp-remove' ) => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'remove_color',
			array(
				'label'     => __( 'Remove Button Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'show_remove' => 'yes' ),
				'selectors' => array( $this->sel( ' .imagint-cmp-remove' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Add to cart button ---------------- */
		$this->start_controls_section(
			'style_cart',
			array(
				'label'     => __( 'Add To Cart Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_cart' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'cart_typography',
				'selector' => $this->sel( ' .imagint-cmp-table .button' ),
			)
		);

		$this->start_controls_tabs( 'cart_tabs' );

		foreach (
			array(
				'normal' => array( __( 'Normal', 'elementor-addon' ), '' ),
				'hover'  => array( __( 'Hover', 'elementor-addon' ), ':hover' ),
			) as $key => $state
		) {
			$sel = $this->sel( ' .imagint-cmp-table .button' . $state[1] );

			$this->start_controls_tab( 'cart_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'cart_color_' . $key,
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'cart_bg_' . $key,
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
			'cart_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'separator'  => 'before',
				'selectors'  => array( $this->sel( ' .imagint-cmp-table .button' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'cart_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $this->sel( ' .imagint-cmp-table .button' ) => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Empty message ---------------- */
		$this->start_controls_section(
			'style_empty',
			array(
				'label' => __( 'Messages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'empty_typography',
				'selector' => $this->sel( ' .imagint-cmp-empty' ),
			)
		);

		$this->add_control(
			'empty_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-cmp-empty' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'empty_btn_bg',
			array(
				'label'     => __( 'Shop Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-cmp-empty__btn' ) => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'empty_btn_color',
			array(
				'label'     => __( 'Shop Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-cmp-empty__btn' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	private function is_editing() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$editing  = $this->is_editing();

		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
			if ( $editing ) {
				echo '<div class="imagint-cmp-notice">' . esc_html__( 'The Compare Table needs WooCommerce.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		Imagint_Compare::print_config();

		// The Add to cart buttons of the table work without reloading the page.
		if ( wp_script_is( 'wc-add-to-cart', 'registered' ) ) {
			wp_enqueue_script( 'wc-add-to-cart' );
		}

		// Which rows the table shows.
		$flags = array(
			'image'  => 'show_image',
			'price'  => 'show_price',
			'rating' => 'show_rating',
			'stock'  => 'show_stock',
			'sku'    => 'show_sku',
			'desc'   => 'show_desc',
			'weight' => 'show_weight',
			'dims'   => 'show_dims',
			'attrs'  => 'show_attrs',
			'cart'   => 'show_cart',
		);
		$rows = array();
		foreach ( Imagint_Compare::ROWS as $key ) {
			if ( isset( $flags[ $key ] ) && 'yes' === $settings[ $flags[ $key ] ] ) {
				$rows[] = $key;
			}
		}

		$remove = 'yes' === $settings['show_remove'];
		$words  = max( 5, min( 80, (int) $settings['desc_words'] ) );

		$classes = array( 'imagint-cmp-table-wrap' );
		if ( 'yes' === $settings['highlight'] ) {
			$classes[] = 'is-highlight';
		}
		if ( 'yes' === $settings['sticky_col'] ) {
			$classes[] = 'has-sticky-col';
		}
		if ( 'yes' === $settings['zebra'] ) {
			$classes[] = 'is-zebra';
		}

		$attrs = array(
			'class'           => implode( ' ', $classes ),
			'data-cmp-table'  => '',
			'data-rows'       => implode( ',', $rows ),
			'data-remove'     => $remove ? '1' : '0',
			'data-words'      => (string) $words,
			'data-text-error' => (string) $settings['text_error'],
		);

		$products = array();
		if ( $editing ) {
			$attrs['data-preview'] = '1';
			$products              = wc_get_products(
				array(
					'limit'   => 3,
					'status'  => 'publish',
					'orderby' => 'date',
					'order'   => 'DESC',
					'return'  => 'objects',
				)
			);
		}

		$html = '';
		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . esc_attr( $name ) . ( '' === $value && 'data-cmp-table' === $name ? '' : '="' . esc_attr( (string) $value ) . '"' );
		}

		$show_diff = 'yes' === $settings['show_diff'];
		$has_shop  = ! empty( $settings['shop_link']['url'] ) && '' !== trim( (string) $settings['shop_text'] );

		if ( $has_shop ) {
			$this->add_render_attribute( 'shop', 'class', 'imagint-cmp-empty__btn' );
			$this->add_link_attributes( 'shop', $settings['shop_link'] );
		}

		echo '<div' . $html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped above.

		if ( $show_diff ) {
			echo '<div class="imagint-cmp-toolbar"' . ( $editing ? '' : ' hidden' ) . '>';
			echo '<label class="imagint-cmp-diff"><input type="checkbox" data-cmp-diff' . ( 'yes' === $settings['diff_default'] ? ' checked' : '' ) . '> <span>' . esc_html( $settings['diff_label'] ) . '</span></label>';
			echo '</div>';
		}

		echo '<div class="imagint-cmp-empty imagint-cmp-empty--none" hidden>';
		echo '<p>' . esc_html( $settings['text_none'] ) . '</p>';
		if ( $has_shop ) {
			echo '<a ' . $this->get_render_attribute_string( 'shop' ) . '>' . esc_html( $settings['shop_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attribute string.
		}
		echo '</div>';

		echo '<div class="imagint-cmp-empty imagint-cmp-empty--one" hidden><p>' . esc_html( $settings['text_one'] ) . '</p></div>';

		echo '<div class="imagint-cmp-table-body" aria-live="polite">';
		if ( $editing ) {
			if ( $products ) {
				echo Imagint_Compare::render_table( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when the table is built.
					$products,
					array(
						'rows'   => $rows,
						'remove' => $remove,
						'words'  => $words,
					)
				);
			} else {
				echo '<div class="imagint-cmp-empty"><p>' . esc_html__( 'Add some products to your shop to see a preview of the comparison table.', 'elementor-addon' ) . '</p></div>';
			}
		}
		echo '</div>';
		echo '</div>';

		if ( $editing ) {
			echo '<div class="imagint-cmp-notice">' . esc_html__( 'Preview with your 3 newest products. Visitors see the products they picked with the Compare Button.', 'elementor-addon' ) . '</div>';
		}
	}
}
