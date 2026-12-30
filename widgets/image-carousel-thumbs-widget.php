<?php
/**
 * Image Carousel with Thumbnails Widget
 *
 * Large image carousel (prev/next arrows on the sides) with a strip of
 * clickable thumbnails underneath. The active thumbnail is highlighted and
 * the strip scrolls to keep it in view.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Image_Carousel_Thumbs_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;
	use \Imagint_Lightbox_Support;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'gallery',
			'gallery'    => true,
			'fields'     => array(
			),
		);
	}


	public function get_name() {
		return 'imagint_image_carousel_thumbs';
	}

	public function get_title() {
		return __( 'Image Carousel with Thumbnails', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-media-carousel';
	}

	public function get_keywords() {
		return array( 'image', 'carousel', 'slider', 'thumbnails', 'thumbs', 'gallery', 'slideshow' );
	}

	public function get_script_depends(): array {
		return array( 'image-carousel-thumbs-script' );
	}

	public function get_style_depends(): array {
		return array( 'image-carousel-thumbs-style' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );

		/* ---------------- Content: Images ---------------- */
		$this->start_controls_section(
			'section_images',
			array(
				'label' => __( 'Images', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$placeholder = array( 'id' => '', 'url' => Utils::get_placeholder_image_src() );

		$this->add_control(
			'gallery',
			array(
				'label'   => __( 'Add Images', 'elementor-addon' ),
				'type'    => Controls_Manager::GALLERY,
				'condition' => array( 'dyn_source' => 'manual' ),
				'default' => array( $placeholder, $placeholder, $placeholder, $placeholder, $placeholder, $placeholder ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'main_image',
				'label'   => __( 'Main Image Size', 'elementor-addon' ),
				'default' => 'large',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'thumb_image',
				'label'   => __( 'Thumbnail Size', 'elementor-addon' ),
				'default' => 'medium',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Settings ---------------- */
		$this->start_controls_section(
			'section_settings',
			array(
				'label' => __( 'Settings', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_arrows',
			array(
				'label'        => __( 'Show Arrows', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'prev_icon',
			array(
				'label'       => __( 'Previous Arrow Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty for the default chevron.', 'elementor-addon' ),
				'condition'   => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'next_icon',
			array(
				'label'       => __( 'Next Arrow Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty for the default chevron.', 'elementor-addon' ),
				'condition'   => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'show_thumbs',
			array(
				'label'        => __( 'Show Thumbnails', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_responsive_control(
			'thumbs_per_view',
			array(
				'label'           => __( 'Thumbnails Per View', 'elementor-addon' ),
				'type'            => Controls_Manager::NUMBER,
				'min'             => 1,
				'max'             => 12,
				'step'            => 0.5,
				'default'         => 5,
				'tablet_default'  => 4,
				'mobile_default'  => 3,
				'condition'       => array( 'show_thumbs' => 'yes' ),
				'selectors'       => array(
					'{{WRAPPER}} .ict-thumbs' => '--ict-per-view: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'transition',
			array(
				'label'   => __( 'Transition', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slide',
				'options' => array(
					'slide' => __( 'Slide', 'elementor-addon' ),
					'fade'  => __( 'Fade', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'transition_speed',
			array(
				'label'     => __( 'Transition Speed (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 100,
				'max'       => 3000,
				'step'      => 50,
				'default'   => 500,
				'selectors' => array(
					'{{WRAPPER}} .ict-wrapper' => '--ict-speed: {{VALUE}}ms;',
				),
			)
		);

		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'autoplay_speed',
			array(
				'label'     => __( 'Autoplay Delay (seconds)', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 30,
				'step'      => 0.5,
				'default'   => 5,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'pause_on_hover',
			array(
				'label'        => __( 'Pause on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'autoplay' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Main Image ---------------- */
		$this->start_controls_section(
			'section_style_main',
			array(
				'label' => __( 'Main Image', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'main_height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh', '%' ),
				'range'      => array(
					'px' => array( 'min' => 150, 'max' => 1000 ),
					'vh' => array( 'min' => 20, 'max' => 100 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
				),
				'default'    => array( 'size' => 450, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ict-main' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'main_fit',
			array(
				'label'     => __( 'Image Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'Cover', 'elementor-addon' ),
					'contain' => __( 'Contain', 'elementor-addon' ),
					'fill'    => __( 'Fill', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .ict-slide img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'main_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ict-main' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Arrows ---------------- */
		$this->start_controls_section(
			'section_style_arrows',
			array(
				'label'     => __( 'Arrows', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 80 ) ),
				'default'    => array( 'size' => 22, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ict-arrow svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ict-arrow i'   => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'arrow_box',
			array(
				'label'      => __( 'Button Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 120 ) ),
				'default'    => array( 'size' => 44, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ict-arrow' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'arrow_offset',
			array(
				'label'      => __( 'Distance From Edge', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'size' => 4, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ict-prev' => 'left: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ict-next' => 'right: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'arrow_tabs' );

		$this->start_controls_tab( 'arrow_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .ict-arrow' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ict-arrow' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'arrow_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'arrow_color_hover',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ict-arrow:hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ict-arrow:hover' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'arrow_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ), '%' => array( 'min' => 0, 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .ict-arrow' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Thumbnails ---------------- */
		$this->start_controls_section(
			'section_style_thumbs',
			array(
				'label'     => __( 'Thumbnails', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_thumbs' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'thumb_height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 40, 'max' => 400 ) ),
				'default'    => array( 'size' => 110, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ict-thumb' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'thumb_gap',
			array(
				'label'      => __( 'Gap Between Thumbnails', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ict-thumbs' => '--ict-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'thumbs_spacing',
			array(
				'label'      => __( 'Space Above Thumbnails', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ict-thumbs' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'thumb_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .ict-thumb' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'thumb_dim',
			array(
				'label'      => __( 'Inactive Brightness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => 0.2, 'max' => 1, 'step' => 0.05 ) ),
				'default'    => array( 'size' => 0.6 ),
				'selectors'  => array( '{{WRAPPER}} .ict-thumb:not(.is-active) img' => 'filter: brightness({{SIZE}});' ),
			)
		);

		$this->add_control(
			'thumb_border_color',
			array(
				'label'     => __( 'Active Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ict-thumb.is-active' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'thumb_border_width',
			array(
				'label'      => __( 'Active Border Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'default'    => array( 'size' => 0, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ict-thumb' => 'border: {{SIZE}}{{UNIT}} solid transparent;' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Lightbox (shared module) ---------- */
		$this->register_lightbox_controls();
	}

	/**
	 * Which elements the shared lightbox treats as gallery items.
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item' => '.ict-slide img',
			'visibleOnly' => false,
		);
	}

	/**
	 * Resolve an image URL for a gallery item at the given size group.
	 */
	private function get_item_url( $item, $group, $settings ) {
		if ( ! empty( $item['id'] ) ) {
			$url = Group_Control_Image_Size::get_attachment_image_src( $item['id'], $group, $settings );
			if ( $url ) {
				return $url;
			}
		}
		return ! empty( $item['url'] ) ? $item['url'] : '';
	}

	/**
	 * Arrow markup: the chosen icon, or the default inline SVG when none is set.
	 */
	private function get_arrow_markup( $icon, $fallback ) {
		if ( empty( $icon['value'] ) ) {
			return $fallback;
		}
		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		$html = ob_get_clean();
		return $html ? $html : $fallback;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic  = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['gallery'] = $dynamic;
		}
		$items    = ! empty( $settings['gallery'] ) ? $settings['gallery'] : array();

		if ( empty( $items ) ) {
			return;
		}

		$total       = count( $items );
		$show_arrows = 'yes' === $settings['show_arrows'] && $total > 1;
		$show_thumbs = 'yes' === $settings['show_thumbs'] && $total > 1;
		$transition  = 'fade' === $settings['transition'] ? 'fade' : 'slide';
		$loop        = 'yes' === $settings['loop'] ? 'true' : 'false';
		$autoplay    = ( 'yes' === $settings['autoplay'] && $total > 1 ) ? 'true' : 'false';
		$delay       = ! empty( $settings['autoplay_speed'] ) ? (float) $settings['autoplay_speed'] : 5;
		$pause       = ( ! isset( $settings['pause_on_hover'] ) || 'yes' === $settings['pause_on_hover'] ) ? 'true' : 'false';

		$arrow_prev = $this->get_arrow_markup(
			isset( $settings['prev_icon'] ) ? $settings['prev_icon'] : array(),
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>'
		);
		$arrow_next = $this->get_arrow_markup(
			isset( $settings['next_icon'] ) ? $settings['next_icon'] : array(),
			'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>'
		);

		echo '<div class="ict-wrapper ict-' . esc_attr( $transition ) . '" role="region" aria-roledescription="carousel" aria-label="' . esc_attr__( 'Image carousel', 'elementor-addon' ) . '"'
			. ' data-transition="' . esc_attr( $transition ) . '"'
			. ' data-loop="' . esc_attr( $loop ) . '"'
			. ' data-autoplay="' . esc_attr( $autoplay ) . '"'
			. ' data-autoplay-speed="' . esc_attr( $delay * 1000 ) . '"'
			. ' data-pause-hover="' . esc_attr( $pause ) . '">';

		/* Main carousel */
		echo '<div class="ict-main">';
		echo '<div class="ict-track">';
		foreach ( $items as $i => $item ) {
			$url = $this->get_item_url( $item, 'main_image', $settings );
			if ( ! $url ) {
				continue;
			}
			$alt = $this->get_image_alt( $item );
			echo '<div class="ict-slide" role="group" aria-roledescription="slide" aria-label="' . esc_attr( sprintf( __( '%1$d of %2$d', 'elementor-addon' ), $i + 1, $total ) ) . '">';
			echo '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . ( 0 === $i ? '' : ' loading="lazy"' ) . ' decoding="async" draggable="false" />';
			echo '</div>';
		}
		echo '</div>'; // .ict-track

		if ( $show_arrows ) {
			echo '<button type="button" class="ict-arrow ict-prev" aria-label="' . esc_attr__( 'Previous image', 'elementor-addon' ) . '">' . $arrow_prev . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<button type="button" class="ict-arrow ict-next" aria-label="' . esc_attr__( 'Next image', 'elementor-addon' ) . '">' . $arrow_next . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>'; // .ict-main

		/* Thumbnails */
		if ( $show_thumbs ) {
			echo '<div class="ict-thumbs"><div class="ict-thumbs-track">';
			foreach ( $items as $i => $item ) {
				$url = $this->get_item_url( $item, 'thumb_image', $settings );
				if ( ! $url ) {
					continue;
				}
				echo '<button type="button" class="ict-thumb" data-index="' . esc_attr( $i ) . '" aria-label="' . esc_attr( sprintf( /* translators: %d: image number */ __( 'Go to image %d', 'elementor-addon' ), $i + 1 ) ) . '">';
				echo '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async" draggable="false" />';
				echo '</button>';
			}
			echo '</div></div>'; // .ict-thumbs
		}

		echo '</div>'; // .ict-wrapper
	}
}
