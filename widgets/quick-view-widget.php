<?php
/**
 * WooCommerce Quick View Widget
 *
 * A button for product cards (Loop Item templates) and product pages. It
 * opens the product in a popup, with the pictures, price, WooCommerce's own
 * add to cart form (so variations work) and a link to the full page, without
 * leaving the shop. The popup content comes from Imagint_Quick_View.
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

class Elementor_Quick_View_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;

	public function get_name() {
		return 'imagint_quick_view';
	}

	public function get_title() {
		return __( 'WooCommerce Quick View', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-search-bold';
	}

	public function get_keywords() {
		return array( 'quick view', 'quickview', 'popup', 'modal', 'product', 'preview', 'woocommerce', 'shop', 'lightbox', 'eye' );
	}

	public function get_style_depends() {
		return array_merge( array( 'quick-view-style' ), Imagint_Swatches::styles() );
	}

	public function get_script_depends() {
		return array_merge( array( 'quick-view-script' ), Imagint_Swatches::scripts() );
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
			'button_style',
			array(
				'label'   => __( 'Show', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'both',
				'options' => array(
					'both' => __( 'Icon and text', 'elementor-addon' ),
					'icon' => __( 'Icon only', 'elementor-addon' ),
					'text' => __( 'Text only', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Quick View', 'elementor-addon' ),
				'condition' => array( 'button_style!' => 'icon' ),
			)
		);

		$this->add_control(
			'button_icon',
			array(
				'label'     => __( 'Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array( 'value' => 'fas fa-eye', 'library' => 'fa-solid' ),
				'condition' => array( 'button_style!' => 'text' ),
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Icon Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'before',
				'options'   => array(
					'before' => __( 'Before the text', 'elementor-addon' ),
					'after'  => __( 'After the text', 'elementor-addon' ),
				),
				'condition' => array( 'button_style' => 'both' ),
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'       => __( 'Button Name For Screen Readers', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Quick view', 'elementor-addon' ),
				'description' => __( 'The product name is added after it, so every button has a different name.', 'elementor-addon' ),
				'condition'   => array( 'button_style' => 'icon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Popup ---------------- */
		$this->start_controls_section(
			'section_popup',
			array(
				'label' => __( 'Popup', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control( 'show_thumbs', array( 'label' => __( 'Picture Thumbnails', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_rating', array( 'label' => __( 'Star Rating', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_excerpt', array( 'label' => __( 'Short Description', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_meta', array( 'label' => __( 'SKU And Categories', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'show_details', array( 'label' => __( 'Link To The Full Product Page', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );

		$this->add_control(
			'details_text',
			array(
				'label'     => __( 'Link Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'View full details', 'elementor-addon' ),
				'condition' => array( 'show_details' => 'yes' ),
			)
		);

		$this->add_control(
			'after_add',
			array(
				'label'     => __( 'After Adding To The Cart', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'message',
				'options'   => array(
					'message' => __( 'Stay open and show a message', 'elementor-addon' ),
					'close'   => __( 'Close the popup', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'txt_view_cart',
			array(
				'label'     => __( '"View cart" Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'View cart', 'elementor-addon' ),
				'condition' => array( 'after_add' => 'message' ),
			)
		);

		$this->add_control(
			'txt_loading',
			array(
				'label'     => __( 'Loading Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Loading…', 'elementor-addon' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'txt_error',
			array(
				'label'   => __( 'Error Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Sorry, this product could not be loaded.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'txt_close',
			array(
				'label'   => __( 'Close Button Name', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Close', 'elementor-addon' ),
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
			'button_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .iqv-wrap' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .iqv-btn',
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 48 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .iqv-btn__icon' => 'font-size: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'button_style!' => 'text' ),
			)
		);

		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Space Between Icon And Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .iqv-btn' => 'gap: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'button_style' => 'both' ),
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text / Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .iqv-btn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .iqv-btn' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text / Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .iqv-btn:hover, {{WRAPPER}} .iqv-btn:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .iqv-btn:hover, {{WRAPPER}} .iqv-btn:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} .iqv-btn',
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
					'{{WRAPPER}} .iqv-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .iqv-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow',
				'selector' => '{{WRAPPER}} .iqv-btn',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Popup ---------------- */
		// The popup lives in the page body, outside this widget, so these controls
		// only set CSS variables on the widget. quick-view.js copies them onto the
		// popup when it opens, so two Quick View buttons can look different.
		$this->start_controls_section(
			'style_popup',
			array(
				'label' => __( 'Popup', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$vars = array(
			'popup_overlay'     => array( __( 'Background Behind The Popup', 'elementor-addon' ), '--iqv-overlay' ),
			'popup_bg'          => array( __( 'Popup Background', 'elementor-addon' ), '--iqv-bg' ),
			'popup_text'        => array( __( 'Text Color', 'elementor-addon' ), '--iqv-text' ),
			'popup_title_color' => array( __( 'Title Color', 'elementor-addon' ), '--iqv-title' ),
			'popup_price_color' => array( __( 'Price Color', 'elementor-addon' ), '--iqv-price' ),
			'popup_accent'      => array( __( 'Add To Cart Button Color', 'elementor-addon' ), '--iqv-accent' ),
			'popup_accent_text' => array( __( 'Add To Cart Button Text', 'elementor-addon' ), '--iqv-accent-text' ),
		);
		foreach ( $vars as $name => $def ) {
			$this->add_control(
				$name,
				array(
					'label'     => $def[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .iqv-wrap' => $def[1] . ': {{VALUE}};' ),
				)
			);
		}

		$this->add_responsive_control(
			'popup_width',
			array(
				'label'      => __( 'Maximum Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 320, 'max' => 1400 ) ),
				'selectors'  => array( '{{WRAPPER}} .iqv-wrap' => '--iqv-width: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);

		$this->add_control(
			'popup_radius',
			array(
				'label'      => __( 'Corner Roundness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .iqv-wrap' => '--iqv-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'popup_title_size',
			array(
				'label'      => __( 'Title Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 14, 'max' => 56 ) ),
				'selectors'  => array( '{{WRAPPER}} .iqv-wrap' => '--iqv-title-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'popup_price_size',
			array(
				'label'      => __( 'Price Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 48 ) ),
				'selectors'  => array( '{{WRAPPER}} .iqv-wrap' => '--iqv-price-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/** The icon: the chosen one, or a built-in eye. */
	private function icon_html( $icon ) {
		ob_start();
		if ( is_array( $icon ) && ! empty( $icon['value'] ) ) {
			Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			return ob_get_clean();
		}
		ob_end_clean();
		// Eye shape from the Feather icon set (MIT licence).
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$editing  = $this->product_ctx_editing();

		if ( ! $this->product_ctx_has_woocommerce() ) {
			if ( $editing ) {
				echo '<div class="iqv-notice iqv-notice--error">' . esc_html__( 'WooCommerce Quick View: WooCommerce is not active. Install and activate the WooCommerce plugin to use this widget.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$product = $this->resolve_product_for_widget( $settings );

		if ( ! $product && ! $editing ) {
			return;
		}

		// The variation form of WooCommerce needs its script on the page before the popup fills it.
		if ( ! $editing && wp_script_is( 'wc-add-to-cart-variation', 'registered' ) ) {
			wp_enqueue_script( 'wc-add-to-cart-variation' );
		}

		$style = in_array( $settings['button_style'], array( 'both', 'icon', 'text' ), true ) ? $settings['button_style'] : 'both';
		$text  = '' !== trim( (string) $settings['button_text'] ) ? (string) $settings['button_text'] : __( 'Quick View', 'elementor-addon' );
		$name  = 'icon' === $style ? (string) $settings['aria_label'] : $text;
		if ( '' === trim( $name ) ) {
			$name = __( 'Quick view', 'elementor-addon' );
		}
		if ( $product ) {
			$name .= ': ' . $product->get_name();
		}

		$flag = function ( $key ) use ( $settings ) {
			return 'yes' === $settings[ $key ] ? '1' : '0';
		};

		$this->add_render_attribute(
			'btn',
			array(
				'type'             => 'button',
				'class'            => array( 'iqv-btn', 'iqv-btn--' . $style, 'iqv-icon-' . ( 'after' === $settings['icon_position'] ? 'after' : 'before' ) ),
				'aria-haspopup'    => 'dialog',
				'aria-label'       => $name,
				'data-product-id'  => $product ? $product->get_id() : 0,
				'data-view-url'    => Imagint_Quick_View::endpoint( 'imagint_quick_view' ),
				'data-add-url'     => Imagint_Quick_View::endpoint( 'imagint_qv_add' ),
				'data-thumbs'      => $flag( 'show_thumbs' ),
				'data-rating'      => $flag( 'show_rating' ),
				'data-excerpt'     => $flag( 'show_excerpt' ),
				'data-meta'        => $flag( 'show_meta' ),
				'data-details'     => $flag( 'show_details' ),
				'data-details-text' => (string) $settings['details_text'],
				'data-after-add'   => 'close' === $settings['after_add'] ? 'close' : 'message',
				'data-txt-view-cart' => (string) $settings['txt_view_cart'],
				'data-txt-loading' => (string) $settings['txt_loading'],
				'data-txt-error'   => (string) $settings['txt_error'],
				'data-txt-close'   => (string) $settings['txt_close'],
			)
		);
		?>
		<div class="iqv-wrap">
			<button <?php echo $this->get_render_attribute_string( 'btn' ); ?>>
				<?php
				$icon_span = 'text' !== $style ? '<span class="iqv-btn__icon">' . $this->icon_html( $settings['button_icon'] ) . '</span>' : '';
				$text_span = 'icon' !== $style ? '<span class="iqv-btn__text">' . esc_html( $text ) . '</span>' : '';
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup from Elementor or the built-in SVG; the text is escaped above.
				echo ( 'both' === $style && 'after' === $settings['icon_position'] ) ? $text_span . $icon_span : $icon_span . $text_span;
				?>
			</button>
		</div>
		<?php
		if ( $editing && ! $product ) {
			echo '<div class="iqv-notice">' . esc_html__( 'Preview only. No product was found to show: add a product in WooCommerce, or place this widget on a product page or in a Loop Grid item that shows products.', 'elementor-addon' ) . '</div>';
		}
	}
}
