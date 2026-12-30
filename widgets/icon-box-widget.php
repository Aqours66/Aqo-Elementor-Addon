<?php
/**
 * Icon Box Widget
 *
 * An icon (or image, or number) with a title and short text. The icon can sit on top, left or
 * right of the text. The link can be on the title, on the whole box, or on a button. Pure CSS.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Icon_Box_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_icon_box';
	}

	public function get_title() {
		return __( 'Icon Box', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-icon-box';
	}

	public function get_keywords() {
		return array( 'icon', 'box', 'feature', 'service', 'info', 'card', 'benefit', 'number', 'step' );
	}

	public function get_style_depends(): array {
		return array( 'icon-box-style' );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'media_type',
			array(
				'label'   => __( 'Show', 'elementor-addon' ),
				'type'    => Controls_Manager::CHOOSE,
				'options' => array(
					'icon'   => array( 'title' => __( 'Icon', 'elementor-addon' ), 'icon' => 'eicon-star' ),
					'image'  => array( 'title' => __( 'Image', 'elementor-addon' ), 'icon' => 'eicon-image' ),
					'number' => array( 'title' => __( 'Number', 'elementor-addon' ), 'icon' => 'eicon-number-field' ),
					'none'   => array( 'title' => __( 'Nothing', 'elementor-addon' ), 'icon' => 'eicon-ban' ),
				),
				'default' => 'icon',
				'toggle'  => false,
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-bolt',
					'library' => 'fa-solid',
				),
				'condition' => array( 'media_type' => 'icon' ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'condition' => array( 'media_type' => 'image' ),
				'dynamic'   => array( 'active' => true ),
			)
		);
		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'image',
				'default'   => 'medium',
				'condition' => array( 'media_type' => 'image' ),
			)
		);
		$this->add_control(
			'number',
			array(
				'label'     => __( 'Number / Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '01',
				'condition' => array( 'media_type' => 'number' ),
				'dynamic'   => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Fast and reliable', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'div' => 'div',
					'p'   => 'p',
				),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Description', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'default' => __( 'Explain this feature or service in one or two short sentences.', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'badge',
			array(
				'label'       => __( 'Small Badge', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'New', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Link ---------------- */
		$this->start_controls_section(
			'section_link',
			array(
				'label' => __( 'Link', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link_on',
			array(
				'label'     => __( 'Put the Link On', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'button',
				'options'   => array(
					'title'  => __( 'The title', 'elementor-addon' ),
					'box'    => __( 'The whole box', 'elementor-addon' ),
					'button' => __( 'A button', 'elementor-addon' ),
				),
				'condition' => array( 'link[url]!' => '' ),
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Learn more', 'elementor-addon' ),
				'condition' => array(
					'link[url]!' => '',
					'link_on'    => 'button',
				),
				'dynamic'   => array( 'active' => true ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_responsive_control(
			'position',
			array(
				'label'        => __( 'Icon Position', 'elementor-addon' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'left'  => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'top'   => array( 'title' => __( 'Top', 'elementor-addon' ), 'icon' => 'eicon-v-align-top' ),
					'right' => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
				'default'      => 'top',
				'mobile_default' => 'top',
				'toggle'       => false,
				'prefix_class' => 'iib-pos%s-',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'left',
				'selectors' => array(
					'{{WRAPPER}} .iib-box' => 'text-align: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'vertical',
			array(
				'label'     => __( 'Vertical Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'flex-start',
				'options'   => array(
					'flex-start' => __( 'Top', 'elementor-addon' ),
					'center'     => __( 'Middle', 'elementor-addon' ),
					'flex-end'   => __( 'Bottom', 'elementor-addon' ),
				),
				'description' => __( 'Used when the icon is on the left or right.', 'elementor-addon' ),
				'selectors' => array(
					'{{WRAPPER}} .iib-box' => '--iib-v: {{VALUE}};',
				),
			)
		);
		$this->end_controls_section();

		/* ---------------- Style: box ---------------- */
		$this->start_controls_section(
			'style_box',
			array(
				'label' => __( 'Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->start_controls_tabs( 'box_tabs' );
		foreach ( array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '{{WRAPPER}} .iib-box' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), '{{WRAPPER}} .iib-box:hover, {{WRAPPER}} a.iib-box:focus-visible' ),
		) as $state => $conf ) {
			$this->start_controls_tab( 'box_tab_' . $state, array( 'label' => $conf[0] ) );
			$this->add_group_control(
				\Elementor\Group_Control_Background::get_type(),
				array(
					'name'     => 'box_bg_' . $state,
					'types'    => array( 'classic', 'gradient' ),
					'selector' => $conf[1],
				)
			);
			$this->add_group_control(
				\Elementor\Group_Control_Box_Shadow::get_type(),
				array(
					'name'     => 'box_shadow_' . $state,
					'selector' => $conf[1],
				)
			);
			$this->add_control(
				'box_border_color_' . $state,
				array(
					'label'     => __( 'Border Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $conf[1] => 'border-color: {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .iib-box',
			)
		);
		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .iib-box' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .iib-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'hover_lift',
			array(
				'label'        => __( 'Lift on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'iib-lift-',
			)
		);
		$this->end_controls_section();

		/* ---------------- Style: icon ---------------- */
		$this->start_controls_section(
			'style_icon',
			array(
				'label'     => __( 'Icon / Image', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'media_type!' => 'none' ),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 14, 'max' => 160 ) ),
				'default'    => array( 'size' => 36, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .iib-media' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .iib-media img' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'icon_shape',
			array(
				'label'        => __( 'Shape', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'rounded',
				'options'      => array(
					'none'    => __( 'Plain', 'elementor-addon' ),
					'circle'  => __( 'Circle', 'elementor-addon' ),
					'rounded' => __( 'Rounded square', 'elementor-addon' ),
					'square'  => __( 'Square', 'elementor-addon' ),
				),
				'prefix_class' => 'iib-shape-',
			)
		);
		$this->add_responsive_control(
			'icon_padding',
			array(
				'label'      => __( 'Space Inside the Shape', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 18, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}}:not(.iib-shape-none) .iib-media' => 'padding: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'icon_shape!' => 'none' ),
			)
		);
		$this->start_controls_tabs( 'icon_tabs' );
		foreach ( array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '{{WRAPPER}} .iib-media' ),
			'hover'  => array( __( 'Box Hover', 'elementor-addon' ), '{{WRAPPER}} .iib-box:hover .iib-media, {{WRAPPER}} a.iib-box:focus-visible .iib-media' ),
		) as $state => $conf ) {
			$this->start_controls_tab( 'icon_tab_' . $state, array( 'label' => $conf[0] ) );
			$this->add_control(
				'icon_color_' . $state,
				array(
					'label'     => __( 'Icon Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array(
						$conf[1]                => 'color: {{VALUE}};',
						$conf[1] . ' svg'       => 'fill: {{VALUE}};',
					),
				)
			);
			$this->add_control(
				'icon_bg_' . $state,
				array(
					'label'     => __( 'Shape Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $conf[1] => 'background-color: {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Space to the Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 18, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .iib-box' => 'gap: {{SIZE}}{{UNIT}}; --iib-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Style: text ---------------- */
		$this->start_controls_section(
			'style_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_text_style( 'title', __( 'Title', 'elementor-addon' ), '{{WRAPPER}} .iib-title, {{WRAPPER}} .iib-title a' );
		$this->add_text_style( 'desc', __( 'Description', 'elementor-addon' ), '{{WRAPPER}} .iib-text' );
		$this->add_text_style( 'badge', __( 'Badge', 'elementor-addon' ), '{{WRAPPER}} .iib-badge' );
		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Badge Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .iib-badge' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'text_gap',
			array(
				'label'      => __( 'Space Between Texts', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .iib-content' => '--iib-text-gap: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_button',
			array(
				'label'     => __( 'Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'link_on' => 'button' ),
			)
		);
		$this->add_button_style( 'btn', '{{WRAPPER}} .iib-btn' );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$tag     = Utils::validate_html_tag( $s['title_tag'] );
		$has_url = ! empty( $s['link']['url'] );
		$link_on = $has_url && in_array( $s['link_on'], array( 'title', 'box', 'button' ), true ) ? $s['link_on'] : '';
		$type    = $s['media_type'];

		// Media block.
		$media = '';
		if ( 'icon' === $type && ! empty( $s['icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
			$media = '<span class="iib-media iib-media-icon">' . ob_get_clean() . '</span>';
		} elseif ( 'image' === $type && ! empty( $s['image']['url'] ) ) {
			$img = Group_Control_Image_Size::get_attachment_image_html( $s, 'image' );
			if ( $img ) {
				$media = '<span class="iib-media iib-media-image">' . $img . '</span>';
			}
		} elseif ( 'number' === $type && '' !== trim( (string) $s['number'] ) ) {
			$media = '<span class="iib-media iib-media-number" aria-hidden="true">' . esc_html( $s['number'] ) . '</span>';
		}

		// The box is a link only when the whole box is the link.
		$box_tag = 'div';
		if ( 'box' === $link_on ) {
			$box_tag = 'a';
			$this->add_render_attribute( 'box', 'class', 'iib-box iib-box-link' );
			$this->add_link_attributes( 'box', $s['link'] );
		} else {
			$this->add_render_attribute( 'box', 'class', 'iib-box' );
		}

		echo '<' . $box_tag . ' ' . $this->get_render_attribute_string( 'box' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

		echo $media; // phpcs:ignore WordPress.Security.EscapeOutput

		echo '<div class="iib-content">';

		if ( ! empty( $s['badge'] ) ) {
			echo '<span class="iib-badge">' . esc_html( $s['badge'] ) . '</span>';
		}

		if ( ! empty( $s['title'] ) ) {
			$title = esc_html( $s['title'] );
			if ( 'title' === $link_on ) {
				$this->add_link_attributes( 'title_link', $s['link'] );
				$title = '<a ' . $this->get_render_attribute_string( 'title_link' ) . '>' . $title . '</a>';
			}
			echo '<' . esc_attr( $tag ) . ' class="iib-title">' . $title . '</' . esc_attr( $tag ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}

		if ( ! empty( $s['text'] ) ) {
			echo '<p class="iib-text">' . nl2br( esc_html( $s['text'] ) ) . '</p>';
		}

		if ( 'button' === $link_on && ! empty( $s['button_text'] ) ) {
			$this->add_render_attribute( 'btn', 'class', 'iib-btn' );
			$this->add_link_attributes( 'btn', $s['link'] );
			echo '<a ' . $this->get_render_attribute_string( 'btn' ) . '>' . esc_html( $s['button_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}

		echo '</div>';
		echo '</' . $box_tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
