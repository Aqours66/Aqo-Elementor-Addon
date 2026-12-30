<?php
/**
 * Frequently Bought Together Widget
 *
 * Offers a few products next to the one the visitor is looking at: a row of
 * pictures with plus signs, a tick box and price for each product, the total
 * of the ticked ones and one button that puts them all in the cart.
 *
 *  - The offered products are the Upsells or Cross-sells of the product, its
 *    related products, or a list of IDs you type.
 *  - Ticking and unticking changes the total at once. The product of the page
 *    is always included.
 *  - When the product of the page is a variable product (Colour, Size ...), the
 *    visitor chooses its options in the normal form of the page and the widget
 *    uses that choice and its price.
 *  - Everything is added through WooCommerce's own add to cart, so stock,
 *    "sold individually" and every other check still apply, and the Mini Cart
 *    updates by itself.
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

class Elementor_Frequently_Bought_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;

	public function get_name() {
		return 'imagint_frequently_bought';
	}

	public function get_title() {
		return __( 'Frequently Bought Together', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-plus-circle';
	}

	public function get_keywords() {
		return array( 'bought', 'together', 'bundle', 'upsell', 'cross-sell', 'add on', 'woocommerce', 'product', 'cart', 'frequently' );
	}

	public function get_script_depends() {
		return array( 'fbt-script' );
	}

	public function get_style_depends() {
		return array( 'fbt-style' );
	}

	/** Selector inside the widget. */
	private function sel( $suffix = '' ) {
		return '{{WRAPPER}} .imagint-fbt' . $suffix;
	}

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

		$this->register_product_source_controls();

		/* ---------------- Content: Products ---------------- */
		$this->start_controls_section(
			'section_products',
			array(
				'label' => __( 'Offered Products', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'       => __( 'Offer', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'upsells',
				'options'     => array(
					'upsells'     => __( 'The Upsells of the product', 'elementor-addon' ),
					'cross_sells' => __( 'The Cross-sells of the product', 'elementor-addon' ),
					'related'     => __( 'Related products', 'elementor-addon' ),
					'manual'      => __( 'Products I choose (IDs)', 'elementor-addon' ),
				),
				'description' => __( 'Upsells and Cross-sells are set on each product, in Product data > Linked products.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'manual_ids',
			array(
				'label'       => __( 'Product IDs', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '12, 45, 78',
				'description' => __( 'Separate the IDs with commas. The ID is shown when you hover over a product in Products > All Products.', 'elementor-addon' ),
				'condition'   => array( 'source' => 'manual' ),
			)
		);

		$this->switcher(
			'fallback',
			__( 'Use Related Products If There Are None', 'elementor-addon' ),
			'yes',
			array(
				'description' => __( 'So the widget is never empty on a product that has no Upsells or Cross-sells yet.', 'elementor-addon' ),
				'condition'   => array( 'source' => array( 'upsells', 'cross_sells' ) ),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'       => __( 'How Many Products To Offer', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 2,
				'min'         => 1,
				'max'         => 5,
				'description' => __( 'Next to the product of the page. Only simple products that are in stock are offered.', 'elementor-addon' ),
			)
		);

		$this->switcher( 'checked', __( 'Tick Them From The Start', 'elementor-addon' ) );

		$this->end_controls_section();

		/* ---------------- Content: Layout and texts ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout And Texts', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->switcher( 'show_title', __( 'Show Title', 'elementor-addon' ) );

		$this->add_control(
			'title',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Frequently bought together', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'show_title' => 'yes' ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'     => __( 'Layout', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'side',
				'options'   => array(
					'side'    => __( 'Pictures on the left, list on the right', 'elementor-addon' ),
					'stacked' => __( 'Pictures above the list', 'elementor-addon' ),
				),
				'condition' => array( 'show_images' => 'yes' ),
				'separator' => 'before',
			)
		);

		$this->switcher( 'show_images', __( 'Show Pictures', 'elementor-addon' ) );
		$this->switcher( 'show_plus', __( 'Show Plus Signs Between Pictures', 'elementor-addon' ), 'yes', array( 'condition' => array( 'show_images' => 'yes' ) ) );

		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Picture Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'woocommerce_thumbnail',
				'options'   => array(
					'woocommerce_gallery_thumbnail' => __( 'Small', 'elementor-addon' ),
					'woocommerce_thumbnail'         => __( 'Medium', 'elementor-addon' ),
					'woocommerce_single'            => __( 'Large', 'elementor-addon' ),
				),
				'condition' => array( 'show_images' => 'yes' ),
			)
		);

		$this->add_control(
			'main_label',
			array(
				'label'     => __( 'Label Of The Product Of The Page', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'This item', 'elementor-addon' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'total_label',
			array(
				'label'   => __( 'Total Label', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Total price', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'       => __( 'Button Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Add {count} to cart', 'elementor-addon' ),
				'description' => __( '{count} becomes the number of ticked products.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text_choose',
			array(
				'label'       => __( 'Text When Options Are Not Chosen', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Choose the options above first', 'elementor-addon' ),
				'description' => __( 'Only for a variable product (Colour, Size ...), until the visitor has chosen its options.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text_added',
			array(
				'label'   => __( 'Message After Adding', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Added to your cart.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text_cart',
			array(
				'label'   => __( 'View Cart Link Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'View cart', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Box ---------------- */
		$this->start_controls_section(
			'style_box',
			array(
				'label' => __( 'Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'box_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel() => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => $this->sel(),
			)
		);

		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $this->sel() => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $this->sel() => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => $this->sel(),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'title_typography',
				'label'     => __( 'Title Typography', 'elementor-addon' ),
				'selector'  => $this->sel( ' .imagint-fbt__title' ),
				'condition' => array( 'show_title' => 'yes' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'show_title' => 'yes' ),
				'selectors' => array( $this->sel( ' .imagint-fbt__title' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Pictures ---------------- */
		$this->start_controls_section(
			'style_pictures',
			array(
				'label'     => __( 'Pictures', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_images' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'pic_width',
			array(
				'label'      => __( 'Picture Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 50, 'max' => 260 ) ),
				'selectors'  => array( $this->sel() => '--imagint-fbt-pic: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pic_gap',
			array(
				'label'      => __( 'Space Around The Plus Signs', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( $this->sel() => '--imagint-fbt-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pic_radius',
			array(
				'label'      => __( 'Picture Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $this->sel( ' .imagint-fbt__pic img' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'plus_color',
			array(
				'label'     => __( 'Plus Sign Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'show_plus' => 'yes' ),
				'selectors' => array( $this->sel( ' .imagint-fbt__plus' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'off_opacity',
			array(
				'label'       => __( 'Picture When Not Ticked', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
				'selectors'   => array( $this->sel( ' .imagint-fbt__pic.is-off' ) => 'opacity: {{SIZE}};' ),
				'description' => __( 'How faded the picture of an unticked product is (1 = not faded).', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: List ---------------- */
		$this->start_controls_section(
			'style_list',
			array(
				'label' => __( 'Product List', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'name_typography',
				'label'    => __( 'Name Typography', 'elementor-addon' ),
				'selector' => $this->sel( ' .imagint-fbt__name' ),
			)
		);

		$this->add_control(
			'name_color',
			array(
				'label'     => __( 'Name Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-fbt__name' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'price_typography',
				'label'     => __( 'Price Typography', 'elementor-addon' ),
				'selector'  => $this->sel( ' .imagint-fbt__price' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-fbt__price' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'check_color',
			array(
				'label'     => __( 'Tick Box Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-fbt__check' ) => 'accent-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Line Between Products', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-fbt__row' ) => 'border-bottom-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'row_padding',
			array(
				'label'      => __( 'Space Above And Below Each Product', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array(
					$this->sel( ' .imagint-fbt__row' ) => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Total and button ---------------- */
		$this->start_controls_section(
			'style_total',
			array(
				'label' => __( 'Total And Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'total_label_typography',
				'label'    => __( 'Total Label Typography', 'elementor-addon' ),
				'selector' => $this->sel( ' .imagint-fbt__total-label' ),
			)
		);

		$this->add_control(
			'total_label_color',
			array(
				'label'     => __( 'Total Label Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-fbt__total-label' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'total_typography',
				'label'     => __( 'Total Amount Typography', 'elementor-addon' ),
				'selector'  => $this->sel( ' .imagint-fbt__sum' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'total_color',
			array(
				'label'     => __( 'Total Amount Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( ' .imagint-fbt__sum' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'button_typography',
				'label'     => __( 'Button Typography', 'elementor-addon' ),
				'selector'  => $this->sel( ' .imagint-fbt__btn' ),
				'separator' => 'before',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		foreach (
			array(
				'normal' => array( __( 'Normal', 'elementor-addon' ), '' ),
				'hover'  => array( __( 'Hover', 'elementor-addon' ), ':hover' ),
			) as $key => $state
		) {
			$sel = $this->sel( ' .imagint-fbt__btn' . $state[1] );

			$this->start_controls_tab( 'button_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'button_color_' . $key,
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'button_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'background-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_control(
			'button_full',
			array(
				'label'        => __( 'Full Width Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'prefix_class' => 'imagint-fbt-btn-',
				'separator'    => 'before',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Button Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $this->sel( ' .imagint-fbt__btn' ) => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Button Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $this->sel( ' .imagint-fbt__btn' ) => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'msg_color',
			array(
				'label'     => __( 'Message Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( $this->sel( ' .imagint-fbt__msg' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	private function is_editing() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	/** The newest simple products, so the widget can be styled in the editor when nothing is offered yet. */
	private function sample_products( $main, $limit ) {
		$found = wc_get_products(
			array(
				'limit'   => $limit + 3,
				'status'  => 'publish',
				'type'    => 'simple',
				'orderby' => 'date',
				'order'   => 'DESC',
				'exclude' => array( $main->get_id() ),
				'return'  => 'objects',
			)
		);
		$out   = array();
		foreach ( (array) $found as $product ) {
			if ( Imagint_Bought_Together::offerable( $product ) ) {
				$out[] = $product;
			}
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		return $out;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$editing  = $this->is_editing();

		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
			if ( $editing ) {
				echo '<div class="imagint-fbt-notice">' . esc_html__( 'Frequently Bought Together needs WooCommerce.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$main = $this->resolve_product_for_widget( $settings );
		if ( $main && $main->is_type( 'variation' ) ) {
			$main = wc_get_product( $main->get_parent_id() );
		}
		if ( ! $main ) {
			return;
		}

		$variable = $main->is_type( 'variable' );
		if ( ! $variable && ! Imagint_Bought_Together::offerable( $main ) ) {
			if ( $editing ) {
				echo '<div class="imagint-fbt-notice">' . esc_html__( 'This product cannot be bought together with others: it is not a simple or variable product that is in stock. The widget stays hidden for it on the live site.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$limit      = max( 1, min( 5, (int) $settings['limit'] ) );
		$companions = Imagint_Bought_Together::companions(
			$main,
			array(
				'source'     => $settings['source'],
				'manual_ids' => $settings['manual_ids'],
				'fallback'   => 'yes' === $settings['fallback'],
				'limit'      => $limit,
			)
		);

		$sample = false;
		if ( ! $companions && $editing ) {
			$companions = $this->sample_products( $main, $limit );
			$sample     = (bool) $companions;
		}
		if ( ! $companions ) {
			if ( $editing ) {
				echo '<div class="imagint-fbt-notice">' . esc_html__( 'No products to offer with this one yet. Add Upsells or Cross-sells to the product (Product data > Linked products), or choose a different source above. The widget stays hidden on the live site until there are some.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		Imagint_Bought_Together::print_config();

		$show_images = 'yes' === $settings['show_images'];
		$checked     = 'yes' === $settings['checked'];
		$classes     = array( 'imagint-fbt', 'imagint-fbt--' . ( 'stacked' === $settings['layout'] ? 'stacked' : 'side' ) );
		if ( ! $show_images ) {
			$classes[] = 'imagint-fbt--no-pics';
		}
		if ( $editing ) {
			$classes[] = 'is-preview';
		}

		// The product of the page first, then the offered ones.
		$items = array();
		$items[] = array(
			'product' => $main,
			'main'    => true,
		);
		foreach ( $companions as $companion ) {
			$items[] = array(
				'product' => $companion,
				'main'    => false,
			);
		}

		$attrs = array(
			'class'            => implode( ' ', $classes ),
			'data-fbt'         => '',
			'data-main-id'     => $main->get_id(),
			'data-variable'    => $variable ? '1' : '0',
			'data-btn-text'    => (string) $settings['button_text'],
			'data-text-choose' => (string) $settings['text_choose'],
			'data-text-added'  => (string) $settings['text_added'],
			'data-text-cart'   => (string) $settings['text_cart'],
		);
		$html  = '';
		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . esc_attr( $name ) . ( '' === $value && 'data-fbt' === $name ? '' : '="' . esc_attr( (string) $value ) . '"' );
		}

		echo '<div' . $html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped above.

		if ( 'yes' === $settings['show_title'] && '' !== trim( (string) $settings['title'] ) ) {
			echo '<h3 class="imagint-fbt__title">' . esc_html( $settings['title'] ) . '</h3>';
		}

		echo '<div class="imagint-fbt__body">';

		/* ---- Pictures ---- */
		if ( $show_images ) {
			echo '<ul class="imagint-fbt__pics" aria-hidden="true">';
			foreach ( $items as $i => $item ) {
				$product = $item['product'];
				if ( $i > 0 && 'yes' === $settings['show_plus'] ) {
					echo '<li class="imagint-fbt__plus" data-plus-for="' . esc_attr( $product->get_id() ) . '">+</li>';
				}
				echo '<li class="imagint-fbt__pic" data-pic-for="' . esc_attr( $product->get_id() ) . '">';
				echo '<a href="' . esc_url( get_permalink( $product->get_id() ) ) . '" tabindex="-1">' . $product->get_image( $settings['image_size'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes the image markup.
				echo '</li>';
			}
			echo '</ul>';
		}

		/* ---- List, total, button ---- */
		echo '<div class="imagint-fbt__side">';
		echo '<ul class="imagint-fbt__list">';
		foreach ( $items as $item ) {
			$product  = $item['product'];
			$is_main  = $item['main'];
			$id       = $product->get_id();
			$variable_main = $is_main && $variable;
			$price    = $variable_main ? '' : Imagint_Bought_Together::display_price( $product );
			$input_id = 'imagint-fbt-' . $this->get_id() . '-' . $id;

			echo '<li class="imagint-fbt__row' . ( $is_main ? ' is-main' : '' ) . '">';
			echo '<input type="checkbox" class="imagint-fbt__check" id="' . esc_attr( $input_id ) . '" data-id="' . esc_attr( $id ) . '"'
				. ( '' !== $price ? ' data-price="' . esc_attr( (string) $price ) . '"' : '' )
				. ( $variable_main ? ' data-variable="1"' : '' )
				. ( $is_main ? ' data-main="1" checked disabled' : ( $checked ? ' checked' : '' ) ) . '>';
			echo '<label class="imagint-fbt__label" for="' . esc_attr( $input_id ) . '">';
			echo '<span class="imagint-fbt__name">';
			if ( $is_main && '' !== trim( (string) $settings['main_label'] ) ) {
				echo '<strong>' . esc_html( $settings['main_label'] ) . ':</strong> ';
			}
			echo esc_html( wp_strip_all_tags( $product->get_name() ) ) . '</span>';
			echo '</label>';
			echo '<span class="imagint-fbt__price">' . wp_kses_post( $product->get_price_html() ) . '</span>'; // Price of a variable product is its range until options are chosen.
			echo '</li>';
		}
		echo '</ul>';

		echo '<div class="imagint-fbt__total"><span class="imagint-fbt__total-label">' . esc_html( $settings['total_label'] ) . '</span> <span class="imagint-fbt__sum" aria-live="polite"></span></div>';
		echo '<button type="button" class="imagint-fbt__btn">' . esc_html( str_replace( '{count}', '', (string) $settings['button_text'] ) ) . '</button>';
		echo '<div class="imagint-fbt__msg" role="status"></div>';
		echo '</div>'; // side.

		echo '</div>'; // body.
		echo '</div>';

		if ( $editing ) {
			$note = $sample
				? __( 'Preview with your newest products, because this product has nothing to offer yet. On the live site the products set as Upsells, Cross-sells or related are shown.', 'elementor-addon' )
				: __( 'Preview. Ticking boxes and the total work like on the live site, but nothing is added to the cart here.', 'elementor-addon' );
			echo '<div class="imagint-fbt-notice">' . esc_html( $note ) . '</div>';
		}
	}
}
