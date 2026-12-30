<?php
/**
 * Post Featured Image Widget
 *
 * Shows the featured image of the current post (or loop post), with size,
 * link, fallback image, border, shadow and hover zoom.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Post_Featured_Image_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	public function get_name() {
		return 'imagint_post_featured_image';
	}

	public function get_title() {
		return __( 'Post Featured Image', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-featured-image';
	}

	public function get_keywords() {
		return array( 'post', 'featured', 'image', 'thumbnail', 'photo', 'dynamic', 'loop' );
	}

	public function get_style_depends() {
		return array( 'post-dynamic-style' );
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_image',
			array(
				'label' => __( 'Image', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'image_size',
				'default'   => 'large',
				'separator' => 'none',
			)
		);

		$this->add_control(
			'fallback_image',
			array(
				'label'       => __( 'Image When There Is No Featured Image', 'elementor-addon' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Leave empty to show nothing.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'link_to',
			array(
				'label'     => __( 'Link', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'separator' => 'before',
				'options'   => array(
					'none'   => __( 'None', 'elementor-addon' ),
					'post'   => __( 'Post link', 'elementor-addon' ),
					'file'   => __( 'Image file', 'elementor-addon' ),
					'custom' => __( 'Custom URL', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'custom_link',
			array(
				'label'       => __( 'Custom URL', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://example.com',
				'condition'   => array( 'link_to' => 'custom' ),
			)
		);

		$this->add_control(
			'new_tab',
			array(
				'label'        => __( 'Open In New Tab', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'link_to' => array( 'post', 'file' ) ),
			)
		);

		$this->end_controls_section();

		$this->register_preview_post_section();

		/* ---------------- Style ---------------- */

		$this->start_controls_section(
			'section_style_image',
			array(
				'label' => __( 'Image', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-image' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px', 'vw' ),
				'range'      => array(
					'%'  => array( 'min' => 1, 'max' => 100 ),
					'px' => array( 'min' => 1, 'max' => 1600 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-post-image__frame' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 20, 'max' => 1200 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-post-image__frame img' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'aspect_ratio',
			array(
				'label'     => __( 'Aspect Ratio', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''     => __( 'Original', 'elementor-addon' ),
					'1/1'  => '1:1',
					'4/3'  => '4:3',
					'3/2'  => '3:2',
					'16/9' => '16:9',
					'3/4'  => '3:4',
					'2/3'  => '2:3',
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-image__frame img' => 'aspect-ratio: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'object_fit',
			array(
				'label'     => __( 'Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'Cover', 'elementor-addon' ),
					'contain' => __( 'Contain', 'elementor-addon' ),
					'fill'    => __( 'Fill', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-image__frame img' => 'object-fit: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'image_border',
				'selector'  => '{{WRAPPER}} .imagint-post-image__frame',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'image_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-post-image__frame' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'image_shadow',
				'selector' => '{{WRAPPER}} .imagint-post-image__frame',
			)
		);

		$this->add_control(
			'hover_zoom',
			array(
				'label'     => __( 'Zoom On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'separator' => 'before',
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 1.5, 'step' => 0.01 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-image__frame:hover img' => 'transform: scale({{SIZE}});',
				),
			)
		);

		$this->add_control(
			'hover_opacity',
			array(
				'label'     => __( 'Opacity On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-image__frame:hover img' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$post     = $this->resolve_post( $settings );

		if ( ! $post ) {
			$this->context_notice( __( 'No post to show the featured image of.', 'elementor-addon' ) );
			return;
		}

		$thumb_id = (int) get_post_thumbnail_id( $post );
		$image    = array();

		if ( $thumb_id ) {
			$image = array(
				'id'  => $thumb_id,
				'url' => (string) wp_get_attachment_url( $thumb_id ),
			);
		} elseif ( ! empty( $settings['fallback_image']['url'] ) ) {
			$image = $settings['fallback_image'];
		}

		if ( empty( $image['url'] ) ) {
			$this->context_notice( __( 'This post has no featured image.', 'elementor-addon' ) );
			return;
		}

		$settings['image'] = $image;
		$html              = Group_Control_Image_Size::get_attachment_image_html( $settings, 'image_size', 'image' );

		// Posts without an alt text still get a useful one.
		if ( $thumb_id && ! get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ) {
			$html = preg_replace( '/\salt=("|\')\1/', ' alt="' . esc_attr( get_the_title( $post ) ) . '"', $html, 1 );
		}

		if ( '' === trim( (string) $html ) ) {
			return;
		}

		$mode = $settings['link_to'];
		$href = '';
		if ( 'post' === $mode ) {
			$href = get_permalink( $post );
		} elseif ( 'file' === $mode ) {
			$href = $image['url'];
		} elseif ( 'custom' === $mode && ! empty( $settings['custom_link']['url'] ) ) {
			$this->add_link_attributes( 'image_link', $settings['custom_link'] );
		}

		if ( '' !== $href ) {
			$this->add_render_attribute( 'image_link', 'href', esc_url( $href ) );
			if ( 'yes' === $settings['new_tab'] ) {
				$this->add_render_attribute( 'image_link', 'target', '_blank' );
				$this->add_render_attribute( 'image_link', 'rel', 'noopener' );
			}
		}

		$linked = '' !== $href || ( 'custom' === $mode && ! empty( $settings['custom_link']['url'] ) );

		if ( $linked ) {
			$this->add_render_attribute( 'image_link', 'aria-label', get_the_title( $post ) );
			$html = '<a ' . $this->get_render_attribute_string( 'image_link' ) . '>' . $html . '</a>';
		}

		echo '<div class="imagint-post-image"><div class="imagint-post-image__frame">' . $html . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from Elementor, link attributes escaped.
	}
}
