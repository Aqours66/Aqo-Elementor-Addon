<?php
/**
 * WooCommerce Product Gallery Widget
 *
 * The image gallery of ONE WooCommerce product: a large image with a row (or
 * column) of thumbnails, arrows, swipe, hover zoom and a sale badge.
 *
 *  - Images: the product image plus the product gallery images.
 *  - Variable products: choosing an option (for example a colour) shows the image
 *    of that option, and going back to "Choose an option" restores the normal one.
 *  - Lightbox: the large image opens in the shared Imagint Lightbox, with all the
 *    product images (on by default).
 *  - Thumbnails below, left, right or hidden, set separately for desktop, tablet
 *    and mobile.
 *
 * Which product? The current one (product page, Single Product template, Loop Grid
 * item) or one picked by ID. See Imagint_Product_Context.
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

class Elementor_Product_Gallery_Widget extends Imagint_Base_Widget {

	use Imagint_Lightbox_Support;
	use Imagint_Product_Context;

	public function get_name() {
		return 'imagint_product_gallery';
	}

	public function get_title() {
		return __( 'WooCommerce Product Gallery', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-images';
	}

	public function get_keywords() {
		return array( 'product', 'gallery', 'images', 'woocommerce', 'shop', 'thumbnails', 'zoom', 'slider', 'photos', 'variation' );
	}

	public function get_script_depends() {
		return array( 'product-gallery-script' );
	}

	public function get_style_depends() {
		return array( 'product-gallery-style' );
	}

	/* ------------------------------------------------------------
	 * Lightbox (shared module)
	 * ---------------------------------------------------------- */

	/**
	 * The lightbox gets the product images as a list (the images that are not
	 * visible right now are still part of the gallery), and the big image opens it.
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item'      => '.imagint-pg__slide',
			'trigger'   => '.imagint-pg__slide',
			'itemsAttr' => 'data-pg-items',
		);
	}

	/* ------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------- */

	/** Registered image sizes as select options. */
	private function size_options() {
		$options = array();
		foreach ( get_intermediate_image_sizes() as $size ) {
			$options[ $size ] = ucwords( str_replace( array( '_', '-' ), ' ', $size ) );
		}
		$options['full'] = __( 'Full', 'elementor-addon' );
		return $options;
	}

	private function default_size( $preferred, $fallback ) {
		return in_array( $preferred, get_intermediate_image_sizes(), true ) ? $preferred : $fallback;
	}

	/**
	 * Attachment IDs to show: the product image first, then the gallery images.
	 *
	 * @param WC_Product $product  Product.
	 * @param array      $settings Widget settings.
	 * @return int[]
	 */
	private function image_ids( $product, array $settings ) {
		$ids  = array();
		$main = (int) $product->get_image_id();

		if ( $main && 'yes' === $settings['include_main'] ) {
			$ids[] = $main;
		}
		foreach ( $product->get_gallery_image_ids() as $gallery_id ) {
			$gallery_id = (int) $gallery_id;
			if ( $gallery_id && ! in_array( $gallery_id, $ids, true ) ) {
				$ids[] = $gallery_id;
			}
		}

		// Only attachments that still exist.
		return array_values(
			array_filter(
				$ids,
				function ( $id ) {
					return (bool) wp_get_attachment_image_url( $id, 'full' );
				}
			)
		);
	}

	/**
	 * Biggest discount in percent (0 when there is no sale).
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	private function sale_percentage( $product ) {
		if ( $product->is_type( 'grouped' ) ) {
			return 0;
		}

		if ( $product->is_type( 'variable' ) ) {
			$best = 0;
			// A shop can have hundreds of variations: the first ones are enough for a badge.
			foreach ( array_slice( $product->get_children(), 0, 40 ) as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( $child && $child->is_on_sale() ) {
					$best = max( $best, $this->percent_off( $child ) );
				}
			}
			return $best;
		}

		return $this->percent_off( $product );
	}

	private function percent_off( $product ) {
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
		if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
			return 0;
		}
		return (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
	}

	/** Chevron icon (inline, so the widget needs no icon font). */
	private function chevron() {
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7"/></svg>';
	}

	/* ------------------------------------------------------------
	 * Controls
	 * ---------------------------------------------------------- */

	protected function register_controls() {

		$this->register_product_source_controls();

		/* =====================================================
		 * CONTENT: Images
		 * =================================================== */
		$this->start_controls_section(
			'section_images',
			array(
				'label' => __( 'Images', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'include_main',
			array(
				'label'        => __( 'Include The Main Product Image', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Switch off to show only the gallery images of the product.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'main_size',
			array(
				'label'   => __( 'Large Image Size', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $this->default_size( 'woocommerce_single', 'large' ),
				'options' => $this->size_options(),
			)
		);

		$this->add_control(
			'thumb_image_size',
			array(
				'label'   => __( 'Thumbnail Size', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $this->default_size( 'woocommerce_gallery_thumbnail', 'thumbnail' ),
				'options' => $this->size_options(),
			)
		);

		$this->add_control(
			'transition',
			array(
				'label'   => __( 'Change Image With', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fade',
				'options' => array(
					'fade'  => __( 'Fade', 'elementor-addon' ),
					'slide' => __( 'Slide', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Go Round At The End', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'After the last image the arrow goes back to the first one.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'arrows',
			array(
				'label'   => __( 'Arrows', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover'  => __( 'Show on hover (always on touch screens)', 'elementor-addon' ),
					'always' => __( 'Always show', 'elementor-addon' ),
					'none'   => __( 'Hide', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'variation_sync',
			array(
				'label'        => __( 'Show The Image Of The Chosen Option', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'For products with choices (colour, size ...): when the visitor picks an option that has its own image, the gallery shows it.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Thumbnails
		 * =================================================== */
		$this->start_controls_section(
			'section_thumbs',
			array(
				'label' => __( 'Thumbnails', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'thumbs_position',
			array(
				'label'                => __( 'Position', 'elementor-addon' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'bottom',
				'options'              => array(
					'bottom' => __( 'Below the image', 'elementor-addon' ),
					'left'   => __( 'Left of the image', 'elementor-addon' ),
					'right'  => __( 'Right of the image', 'elementor-addon' ),
					'hidden' => __( 'Hidden', 'elementor-addon' ),
				),
				'selectors_dictionary' => array(
					'bottom' => '--pg-dir: column; --pg-tdir: row; --pg-contain: none; --pg-tdisplay: block; --pg-tox: auto; --pg-toy: hidden; --pg-tw: auto;',
					'left'   => '--pg-dir: row; --pg-tdir: column; --pg-contain: size; --pg-tdisplay: block; --pg-tox: hidden; --pg-toy: auto; --pg-tw: calc(var(--pg-thumb, 80px) + 6px);',
					'right'  => '--pg-dir: row-reverse; --pg-tdir: column; --pg-contain: size; --pg-tdisplay: block; --pg-tox: hidden; --pg-toy: auto; --pg-tw: calc(var(--pg-thumb, 80px) + 6px);',
					'hidden' => '--pg-dir: column; --pg-tdir: row; --pg-contain: none; --pg-tdisplay: none; --pg-tox: auto; --pg-toy: hidden; --pg-tw: auto;',
				),
				'selectors'            => array(
					'{{WRAPPER}} .imagint-pg' => '{{VALUE}}',
				),
				'description'          => __( 'Set it for each screen size: for example on the left on desktop and below the image on mobile. With one image only, the thumbnails are hidden automatically.', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'thumb_size',
			array(
				'label'      => __( 'Thumbnail Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 40, 'max' => 200 ) ),
				'default'    => array( 'size' => 80, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg' => '--pg-thumb: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'thumb_ratio',
			array(
				'label'                => __( 'Thumbnail Shape', 'elementor-addon' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '1',
				'options'              => array(
					'1'    => __( 'Square', 'elementor-addon' ),
					'4/5'  => __( 'Portrait (4:5)', 'elementor-addon' ),
					'3/4'  => __( 'Portrait (3:4)', 'elementor-addon' ),
					'4/3'  => __( 'Landscape (4:3)', 'elementor-addon' ),
					'auto' => __( 'Original shape', 'elementor-addon' ),
				),
				'selectors'            => array(
					'{{WRAPPER}} .imagint-pg' => '--pg-tratio: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Zoom + badge
		 * =================================================== */
		$this->start_controls_section(
			'section_zoom_badge',
			array(
				'label' => __( 'Zoom & Sale Badge', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'hover_zoom',
			array(
				'label'        => __( 'Zoom On Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'On computers with a mouse the image enlarges under the pointer. Touch screens are not affected.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'zoom_scale',
			array(
				'label'      => __( 'Zoom Level', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1.2, 'max' => 4, 'step' => 0.1 ) ),
				'default'    => array( 'size' => 2, 'unit' => 'px' ),
				'condition'  => array( 'hover_zoom' => 'yes' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg' => '--pg-zoom: {{SIZE}};',
				),
			)
		);

		$this->add_control(
			'show_badge',
			array(
				'label'        => __( 'Show Sale Badge', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'A badge on the image while the product is on sale.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'badge_type',
			array(
				'label'     => __( 'Badge Shows', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'text',
				'options'   => array(
					'text'    => __( 'A word (Sale!)', 'elementor-addon' ),
					'percent' => __( 'The discount (-20%)', 'elementor-addon' ),
				),
				'condition' => array( 'show_badge' => 'yes' ),
			)
		);

		$this->add_control(
			'badge_text',
			array(
				'label'     => __( 'Badge Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Sale!', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'show_badge' => 'yes' ),
			)
		);

		$this->add_control(
			'badge_position',
			array(
				'label'     => __( 'Badge Corner', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'start',
				'options'   => array(
					'start' => __( 'Top left', 'elementor-addon' ),
					'end'   => __( 'Top right', 'elementor-addon' ),
				),
				'condition' => array( 'show_badge' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Large image
		 * =================================================== */
		$this->start_controls_section(
			'style_image',
			array(
				'label' => __( 'Large Image', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'image_ratio',
			array(
				'label'     => __( 'Shape', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'auto',
				'options'   => array(
					'auto' => __( 'Original shape', 'elementor-addon' ),
					'1'    => __( 'Square', 'elementor-addon' ),
					'4/5'  => __( 'Portrait (4:5)', 'elementor-addon' ),
					'3/4'  => __( 'Portrait (3:4)', 'elementor-addon' ),
					'4/3'  => __( 'Landscape (4:3)', 'elementor-addon' ),
					'16/9' => __( 'Wide (16:9)', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pg' => '--pg-ratio: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'image_fit',
			array(
				'label'     => __( 'Image Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'Fill the frame (crop)', 'elementor-addon' ),
					'contain' => __( 'Show the whole image', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pg' => '--pg-fit: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'image_bg',
			array(
				'label'     => __( 'Background Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pg__stage' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg__stage' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'image_border',
				'selector' => '{{WRAPPER}} .imagint-pg__stage',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'image_shadow',
				'selector' => '{{WRAPPER}} .imagint-pg__stage',
			)
		);

		$this->add_responsive_control(
			'stage_gap',
			array(
				'label'      => __( 'Space Between Image And Thumbnails', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg' => '--pg-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Thumbnails
		 * =================================================== */
		$this->start_controls_section(
			'style_thumbs',
			array(
				'label' => __( 'Thumbnails', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'thumb_gap',
			array(
				'label'      => __( 'Space Between Thumbnails', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg' => '--pg-tgap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'thumb_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg__thumb' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'thumb_fit',
			array(
				'label'     => __( 'Image Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'Fill the frame (crop)', 'elementor-addon' ),
					'contain' => __( 'Show the whole image', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pg__thumb img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->start_controls_tabs( 'thumb_tabs' );

		$this->start_controls_tab( 'thumb_tab_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'thumb_opacity',
			array(
				'label'     => __( 'Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.1, 'max' => 1, 'step' => 0.05 ) ),
				'default'   => array( 'size' => 0.65 ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pg__thumb' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'thumb_border',
				'selector' => '{{WRAPPER}} .imagint-pg__thumb',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'thumb_tab_active', array( 'label' => __( 'Active / Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'thumb_opacity_active',
			array(
				'label'     => __( 'Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.1, 'max' => 1, 'step' => 0.05 ) ),
				'default'   => array( 'size' => 1 ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pg__thumb:hover, {{WRAPPER}} .imagint-pg__thumb.is-active, {{WRAPPER}} .imagint-pg__thumb:focus-visible' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->add_control(
			'thumb_border_color_active',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pg__thumb:hover, {{WRAPPER}} .imagint-pg__thumb.is-active' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Arrows
		 * =================================================== */
		$this->start_controls_section(
			'style_arrows',
			array(
				'label'     => __( 'Arrows', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'arrows!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Button Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 80 ) ),
				'default'    => array( 'size' => 40, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg__arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; font-size: calc({{SIZE}}{{UNIT}} * 0.45);',
				),
			)
		);

		$this->start_controls_tabs( 'arrow_tabs' );

		$this->start_controls_tab( 'arrow_tab_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} button.imagint-pg__arrow' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} button.imagint-pg__arrow' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'arrow_tab_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'arrow_color_hover',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} button.imagint-pg__arrow:hover, {{WRAPPER}} button.imagint-pg__arrow:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} button.imagint-pg__arrow:hover, {{WRAPPER}} button.imagint-pg__arrow:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'arrow_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ), '%' => array( 'min' => 0, 'max' => 50 ) ),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg__arrow' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Sale badge
		 * =================================================== */
		$this->start_controls_section(
			'style_badge',
			array(
				'label'     => __( 'Sale Badge', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_badge' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'badge_typography',
				'selector' => '{{WRAPPER}} .imagint-pg__badge',
			)
		);

		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pg__badge' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pg__badge' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'badge_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg__badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'badge_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg__badge' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'badge_offset',
			array(
				'label'      => __( 'Distance From The Corner', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pg__badge' => 'inset-block-start: {{SIZE}}{{UNIT}}; inset-inline-start: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-pg__badge--end' => 'inset-inline-start: auto; inset-inline-end: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		// Lightbox sections (Content + Style tabs). On by default for this widget.
		$this->register_lightbox_controls( array( 'default' => 'yes' ) );
	}

	/* ------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------- */

	protected function render() {
		$settings = $this->get_settings_for_display();
		$is_edit  = $this->product_ctx_editing();

		if ( ! $this->product_ctx_has_woocommerce() ) {
			if ( $is_edit ) {
				echo '<div class="imagint-pg-notice">' . esc_html__( 'WooCommerce Product Gallery: WooCommerce is not active. Install and activate the WooCommerce plugin to use this widget.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$product = $this->resolve_product_for_widget( $settings );

		if ( ! $product ) {
			if ( $is_edit ) {
				echo '<div class="imagint-pg-notice">' . esc_html__( 'WooCommerce Product Gallery: no product found. Use it on a product page or in a Single Product template, or choose "A specific product" and type its ID. Create a product first if your shop is empty.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$main_size  = ! empty( $settings['main_size'] ) ? $settings['main_size'] : 'large';
		$thumb_size = ! empty( $settings['thumb_image_size'] ) ? $settings['thumb_image_size'] : 'thumbnail';
		$ids        = $this->image_ids( $product, $settings );
		$count      = count( $ids );
		$name       = $product->get_name();

		$transition = 'slide' === $settings['transition'] ? 'slide' : 'fade';
		$arrows     = in_array( $settings['arrows'], array( 'hover', 'always', 'none' ), true ) ? $settings['arrows'] : 'hover';
		$use_lb     = $this->imagint_lightbox_enabled( $settings );

		$classes = array(
			'imagint-pg',
			'imagint-pg--' . $transition,
			'imagint-pg--arrows-' . $arrows,
			1 === $count || 0 === $count ? 'imagint-pg--single' : 'imagint-pg--multi',
			$use_lb ? 'imagint-pg--lb' : '',
			'yes' === $settings['hover_zoom'] ? 'imagint-pg--zoom' : '',
		);

		$attrs = array(
			'class'              => implode( ' ', array_filter( $classes ) ),
			'role'               => 'region',
			'aria-roledescription' => 'carousel',
			/* translators: %s: product name */
			'aria-label'         => sprintf( __( '%s images', 'elementor-addon' ), $name ),
			'data-product-id'    => $product->get_id(),
			'data-transition'    => $transition,
			'data-loop'          => 'yes' === $settings['loop'] ? '1' : '0',
			'data-zoom'          => 'yes' === $settings['hover_zoom'] ? '1' : '0',
			'data-variations'    => 'yes' === $settings['variation_sync'] ? '1' : '0',
		);

		// The lightbox gets the full list (also the images that are not showing right now).
		if ( $use_lb && $count > 0 ) {
			$items = array();
			foreach ( $ids as $id ) {
				$caption = wp_get_attachment_caption( $id );
				$items[] = array(
					'src'     => wp_get_attachment_image_url( $id, 'full' ),
					'thumb'   => wp_get_attachment_image_url( $id, $thumb_size ),
					'caption' => $caption ? $caption : '',
					'alt'     => $this->image_alt( $id, $name ),
				);
			}
			$attrs['data-pg-items'] = wp_json_encode( $items );
		}

		$attr_html = '';
		foreach ( $attrs as $key => $value ) {
			$attr_html .= ' ' . $key . '="' . esc_attr( $value ) . '"';
		}

		echo '<div' . $attr_html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value escaped above.

		/* ---- Large image ---- */
		echo '<div class="imagint-pg__stage">';
		echo '<div class="imagint-pg__track" aria-live="polite">';

		if ( 0 === $count ) {
			// Product without images: WooCommerce's placeholder.
			echo '<div class="imagint-pg__slide is-active">';
			echo '<img class="imagint-pg__img" src="' . esc_url( wc_placeholder_img_src( $main_size ) ) . '" alt="' . esc_attr__( 'Awaiting product image', 'elementor-addon' ) . '" loading="eager" decoding="async">';
			echo '</div>';
		} else {
			foreach ( $ids as $i => $id ) {
				$img = wp_get_attachment_image(
					$id,
					$main_size,
					false,
					array(
						'class'     => 'imagint-pg__img',
						'alt'       => $this->image_alt( $id, $name ),
						'loading'   => 0 === $i ? 'eager' : 'lazy',
						'decoding'  => 'async',
						'draggable' => 'false',
					)
				);
				printf(
					'<div class="imagint-pg__slide%1$s" data-index="%2$d" data-image-id="%3$d" data-lb-index="%2$d" role="group" aria-roledescription="slide" aria-label="%4$s">%5$s</div>',
					0 === $i ? ' is-active' : '',
					(int) $i,
					(int) $id,
					/* translators: 1: image number, 2: number of images */
					esc_attr( sprintf( __( 'Image %1$d of %2$d', 'elementor-addon' ), $i + 1, $count ) ),
					$img // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
				);
			}
		}

		echo '</div>'; // track.

		if ( 'none' !== $arrows && $count > 1 ) {
			echo '<button type="button" class="imagint-pg__arrow imagint-pg__arrow--prev" aria-label="' . esc_attr__( 'Previous image', 'elementor-addon' ) . '">' . $this->chevron() . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			echo '<button type="button" class="imagint-pg__arrow imagint-pg__arrow--next" aria-label="' . esc_attr__( 'Next image', 'elementor-addon' ) . '">' . $this->chevron() . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		}

		// Sale badge.
		if ( 'yes' === $settings['show_badge'] && $product->is_on_sale() ) {
			$label = trim( (string) $settings['badge_text'] );
			if ( 'percent' === $settings['badge_type'] ) {
				$percent = $this->sale_percentage( $product );
				if ( $percent > 0 ) {
					$label = '-' . $percent . '%';
				}
			}
			if ( '' === $label ) {
				$label = __( 'Sale!', 'elementor-addon' );
			}
			$side = 'end' === $settings['badge_position'] ? ' imagint-pg__badge--end' : '';
			echo '<span class="imagint-pg__badge' . esc_attr( $side ) . '">' . esc_html( $label ) . '</span>';
		}

		echo '</div>'; // stage.

		/* ---- Thumbnails ---- */
		if ( $count > 1 ) {
			echo '<div class="imagint-pg__thumbs"><div class="imagint-pg__thumbs-list">';
			foreach ( $ids as $i => $id ) {
				printf(
					'<button type="button" class="imagint-pg__thumb%1$s" data-index="%2$d" data-image-id="%3$d" aria-label="%4$s"%5$s>%6$s</button>',
					0 === $i ? ' is-active' : '',
					(int) $i,
					(int) $id,
					/* translators: 1: image number, 2: number of images */
					esc_attr( sprintf( __( 'Show image %1$d of %2$d', 'elementor-addon' ), $i + 1, $count ) ),
					0 === $i ? ' aria-current="true"' : '',
					wp_get_attachment_image(
						$id,
						$thumb_size,
						false,
						array(
							'alt'       => '',
							'loading'   => 'lazy',
							'decoding'  => 'async',
							'draggable' => 'false',
						)
					) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
				);
			}
			echo '</div></div>';
		}

		echo '</div>'; // .imagint-pg.
	}

	/** Alt text of an image, falling back to the product name. */
	private function image_alt( $attachment_id, $fallback ) {
		$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
		return '' !== $alt ? $alt : $fallback;
	}
}
