<?php
/**
 * Product cards widget trait
 *
 * The controls and the output shared by the Recently Viewed Products and the
 * Cart Cross-sells widgets. Both print the same markup (see
 * Imagint_Product_Cards); only where the products come from differs.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Product_Cards_Widget {

	public function get_script_depends() {
		return array( 'product-cards-script' );
	}

	public function get_style_depends() {
		return array( 'product-cards-style' );
	}

	/** True while the page is open in the Elementor editor or its preview frame. */
	private function cards_editing() {
		return Plugin::$instance->editor->is_edit_mode() || Plugin::$instance->preview->is_preview_mode();
	}

	/**
	 * The Content and Style controls.
	 *
	 * @param array $d Defaults: heading, limit.
	 */
	protected function register_cards_controls( array $d ) {

		$this->start_controls_section(
			'section_cards',
			array(
				'label' => __( 'Products', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->register_cards_source_controls();

		$this->add_control(
			'heading',
			array(
				'label'     => __( 'Heading', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => $d['heading'],
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'     => __( 'Heading Tag', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h2',
				'options'   => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'p'   => 'p',
					'div' => 'div',
				),
				'condition' => array( 'heading!' => '' ),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'   => __( 'How Many Products', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 12,
				'default' => $d['limit'],
			)
		);

		$this->add_control(
			'show',
			array(
				'label'       => __( 'Show On Each Card', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'image', 'title', 'price', 'button' ),
				'options'     => array(
					'image'  => __( 'Picture', 'elementor-addon' ),
					'title'  => __( 'Name', 'elementor-addon' ),
					'rating' => __( 'Star rating', 'elementor-addon' ),
					'price'  => __( 'Price', 'elementor-addon' ),
					'button' => __( 'Add to cart button', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Picture Size', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'woocommerce_thumbnail',
				'options' => array(
					'woocommerce_thumbnail' => __( 'Shop thumbnail', 'elementor-addon' ),
					'medium'                => __( 'Medium', 'elementor-addon' ),
					'large'                 => __( 'Large', 'elementor-addon' ),
					'woocommerce_single'    => __( 'Product page size', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'hide_empty',
			array(
				'label'        => __( 'Hide When There Is Nothing To Show', 'elementor-addon' ),
				'description'  => __( 'The heading and the empty space disappear too. In the editor a sample is always shown so you can style it.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Layout ---------------- */
		$this->start_controls_section(
			'style_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_layout',
			array(
				'label' => __( 'Card Layout', 'elementor-addon' ),
				'type'  => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					'' => __( 'Picture on top', 'elementor-addon' ),
					'list' => __( 'Picture beside the text', 'elementor-addon' ),
					'scroll' => __( 'Sideways scrolling row', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-pc-layout-',
			)
		);

		$this->add_responsive_control(
			'media_width',
			array(
				'label' => __( 'Picture Width', 'elementor-addon' ),
				'type'  => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', '%' ),
				'range' => array( 'px' => array( 'min' => 0, 'max' => 600 ) ),
				'selectors' => array(
					'{{WRAPPER}}.imagint-pc-layout-list .imagint-pc__media' => 'flex-basis: {{SIZE}}{{UNIT}};',
				),
				'condition' => array( 'card_layout' => 'list' ),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'           => __( 'Columns', 'elementor-addon' ),
				'type'            => Controls_Manager::NUMBER,
				'min'             => 1,
				'max'             => 6,
				'default'         => 4,
				'tablet_default'  => 3,
				'mobile_default'  => 2,
				'selectors'       => array( '{{WRAPPER}} .imagint-pc__list' => '--imagint-pc-cols: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between Cards', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pc__list' => 'gap: {{SIZE}}{{UNIT}}; --imagint-pc-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label' => __( 'Widget Padding', 'elementor-addon' ),
				'type'  => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'box_bg',
			array(
				'label' => __( 'Widget Background', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Heading ---------------- */
		$this->start_controls_section(
			'style_heading',
			array(
				'label'     => __( 'Heading', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'heading!' => '' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'selector' => '{{WRAPPER}} .imagint-pc__heading',
			)
		);

		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pc__heading' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'heading_align',
			array(
				'label' => __( 'Alignment', 'elementor-addon' ),
				'type'  => Controls_Manager::CHOOSE,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__heading' => 'text-align: {{VALUE}};',
				),
				'options' => array(
					'left' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right' => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
			)
		);

		$this->add_responsive_control(
			'heading_space',
			array(
				'label'      => __( 'Space Below', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pc__heading' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Card ---------------- */
		$this->start_controls_section(
			'style_card',
			array(
				'label' => __( 'Card', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pc__card' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .imagint-pc__card',
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pc__card'  => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .imagint-pc__media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} 0 0;',
				),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Text Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pc__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'content_align',
			array(
				'label' => __( 'Text Alignment', 'elementor-addon' ),
				'type'  => Controls_Manager::CHOOSE,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__body' => '{{VALUE}}',
				),
				'options' => array(
					'left' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right' => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array( 'left' => 'text-align: left; align-items: flex-start;', 'center' => 'text-align: center; align-items: center;', 'right' => 'text-align: right; align-items: flex-end;' ),
			)
		);

		$this->add_responsive_control(
			'content_gap',
			array(
				'label' => __( 'Space Between Lines', 'elementor-addon' ),
				'type'  => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', '%' ),
				'range' => array( 'px' => array( 'min' => 0, 'max' => 600 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__body' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .imagint-pc__card',
			)
		);

		$this->add_control(
			'card_hover_bg',
			array(
				'label' => __( 'Background (Hover)', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__card:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'card_hover_border',
			array(
				'label' => __( 'Border Color (Hover)', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__card:hover' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow_hover',
				'selector' => '{{WRAPPER}} .imagint-pc__card:hover',
				'label'    => __( 'Shadow (Hover)', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'card_lift',
			array(
				'label' => __( 'Lift On Hover', 'elementor-addon' ),
				'type'  => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', '%' ),
				'range' => array( 'px' => array( 'min' => 0, 'max' => 600 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__card:hover' => 'transform: translateY(-{{SIZE}}{{UNIT}});',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'title_typography',
				'label'     => __( 'Name Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .imagint-pc__title, {{WRAPPER}} .imagint-pc__title a',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Name Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pc__title a, {{WRAPPER}} .imagint-pc__title a:hover, {{WRAPPER}} .imagint-pc__title a:focus' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'price_typography',
				'label'    => __( 'Price Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-pc__price',
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pc__price, {{WRAPPER}} .imagint-pc__price .amount' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'title_hover_color',
			array(
				'label' => __( 'Name Color (Hover)', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__title a:hover, {{WRAPPER}} .imagint-pc__title a:focus' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'old_price_color',
			array(
				'label' => __( 'Old Price Color', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__price del, {{WRAPPER}} .imagint-pc__price del .amount' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'star_color',
			array(
				'label' => __( 'Star Color', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__rating .star-rating, {{WRAPPER}} .imagint-pc__rating .star-rating span::before' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'star_size',
			array(
				'label' => __( 'Star Size', 'elementor-addon' ),
				'type'  => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', '%' ),
				'range' => array( 'px' => array( 'min' => 0, 'max' => 600 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__rating .star-rating' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Picture ---------------- */
		$this->start_controls_section(
			'style_image',
			array(
				'label' => __( 'Picture', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show' => 'image' ),
			)
		);

		$this->add_control(
			'image_ratio',
			array(
				'label' => __( 'Shape', 'elementor-addon' ),
				'type'  => Controls_Manager::SELECT,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__media img' => 'aspect-ratio: {{VALUE}}; object-fit: cover;',
				),
				'default' => '',
				'options' => array( '' => __( 'Original', 'elementor-addon' ), '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '4/3' => '4:3', '16/9' => '16:9' ),
			)
		);

		$this->add_control(
			'image_bg',
			array(
				'label' => __( 'Background', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__media' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_padding',
			array(
				'label' => __( 'Padding', 'elementor-addon' ),
				'type'  => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__media' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_radius',
			array(
				'label' => __( 'Corner Radius', 'elementor-addon' ),
				'type'  => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__media, {{WRAPPER}} .imagint-pc__media img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Button ---------------- */
		$this->start_controls_section(
			'style_button',
			array(
				'label'     => __( 'Add To Cart Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show' => 'button' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_typography',
				'selector' => '{{WRAPPER}} .imagint-pc__action .button',
			)
		);

		foreach ( array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), ':hover, {{WRAPPER}} .imagint-pc__action .button:focus-visible' ),
		) as $key => $def ) {
			$this->add_control(
				'btn_color_' . $key,
				array(
					'label'     => sprintf( /* translators: %s: Normal or Hover */ __( 'Text Color (%s)', 'elementor-addon' ), $def[0] ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-pc__action .button' . $def[1] => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'btn_bg_' . $key,
				array(
					'label'     => sprintf( /* translators: %s: Normal or Hover */ __( 'Background (%s)', 'elementor-addon' ), $def[0] ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-pc__action .button' . $def[1] => 'background-color: {{VALUE}};' ),
				)
			);
		}

		$this->add_control(
			'btn_stretch',
			array(
				'label' => __( 'Full Width', 'elementor-addon' ),
				'type'  => Controls_Manager::SWITCHER,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__action' => 'align-self: stretch;',
					'{{WRAPPER}} .imagint-pc__action .button' => 'display: block; width: 100%;',
				),
				'return_value' => 'yes',
			)
		);

		$this->add_responsive_control(
			'btn_padding',
			array(
				'label' => __( 'Padding', 'elementor-addon' ),
				'type'  => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc .imagint-pc__action .button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'btn_space',
			array(
				'label' => __( 'Space Above', 'elementor-addon' ),
				'type'  => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', '%' ),
				'range' => array( 'px' => array( 'min' => 0, 'max' => 600 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__action' => 'padding-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'btn_border',
				'selector' => '{{WRAPPER}} .imagint-pc__action .button',
			)
		);

		$this->add_control(
			'btn_border_hover',
			array(
				'label' => __( 'Border Color (Hover)', 'elementor-addon' ),
				'type'  => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pc__action .button:hover, {{WRAPPER}} .imagint-pc__action .button:focus-visible' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'btn_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pc__action .button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Print the widget.
	 *
	 * @param string $source Imagint_Product_Cards source: recent, cross, upsell or crossup.
	 * @param array  $extra  exclude (product ID to leave out), refresh (cart: ask again when the cart changes).
	 */
	protected function render_cards_widget( $source, array $extra = array() ) {
		$s       = $this->get_settings_for_display();
		$editing = $this->cards_editing();

		$show = isset( $s['show'] ) && is_array( $s['show'] ) ? $s['show'] : array();
		$args = Imagint_Product_Cards::clean_args(
			array(
				'source'  => $source,
				'limit'   => isset( $s['limit'] ) ? (int) $s['limit'] : 4,
				'show'    => $show,
				'size'    => isset( $s['image_size'] ) ? (string) $s['image_size'] : '',
				'exclude' => isset( $extra['exclude'] ) ? (int) $extra['exclude'] : 0,
			)
		);

		$hide_empty = 'yes' === ( isset( $s['hide_empty'] ) ? $s['hide_empty'] : 'yes' );
		$heading    = isset( $s['heading'] ) ? trim( (string) $s['heading'] ) : '';
		$tag        = isset( $s['heading_tag'] ) && in_array( $s['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'p', 'div' ), true ) ? $s['heading_tag'] : 'h2';

		// Recently viewed is different for every visitor, so the page prints it empty and the script fills it in.
		// The cart's cross-sells are printed now (the cart page is never cached) and refreshed when the cart changes.
		$ids = array();
		if ( $editing ) {
			$ids = Imagint_Product_Cards::sample_ids( $args['limit'] );
		} elseif ( empty( $extra['lazy'] ) ) {
			$ids = Imagint_Product_Cards::ids( $args );
		}
		$html = $ids ? Imagint_Product_Cards::cards_html( $ids, $args ) : '';

		$this->add_render_attribute(
			'wrap',
			array(
				'class'            => 'imagint-pc imagint-pc--' . $source,
				'data-imagint-pc'  => '1',
				'data-endpoint'    => Imagint_Product_Cards::endpoint(),
				'data-source'      => $args['source'],
				'data-limit'       => (string) $args['limit'],
				'data-show'        => implode( ',', $args['show'] ),
				'data-size'        => $args['size'],
				'data-exclude'     => (string) $args['exclude'],
				'data-lazy'        => ! empty( $extra['lazy'] ) ? '1' : '0',
				'data-refresh'     => ! empty( $extra['refresh'] ) ? '1' : '0',
				'data-hide-empty'  => $hide_empty ? '1' : '0',
			)
		);
		if ( ! $editing && $hide_empty && '' === $html ) {
			$this->add_render_attribute( 'wrap', 'hidden', 'hidden' );
		}

		echo '<section ' . $this->get_render_attribute_string( 'wrap' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attribute string.
		if ( '' !== $heading ) {
			echo '<' . esc_html( $tag ) . ' class="imagint-pc__heading">' . esc_html( $heading ) . '</' . esc_html( $tag ) . '>';
		}
		echo '<ul class="imagint-pc__list" role="list" aria-live="polite">' . $html . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when the cards are built.
		echo '</section>';
	}
}
