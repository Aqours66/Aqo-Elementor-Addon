<?php
/**
 * Call to Action Widget
 *
 * A banner with a headline, short text and one or two buttons, on a colour, gradient or photo
 * background with an optional overlay. Three layouts: centred, left-aligned, or split with a
 * picture on one side. The background can zoom slowly on hover. Pure CSS.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Call_To_Action_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_call_to_action';
	}

	public function get_title() {
		return __( 'Call to Action', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-call-to-action';
	}

	public function get_keywords() {
		return array( 'cta', 'call to action', 'banner', 'promo', 'button', 'hero', 'offer', 'subscribe' );
	}

	public function get_style_depends(): array {
		return array( 'call-to-action-style' );
	}

	private function button_controls( $key, $label, $text, $with_icon = true ) {
		$this->add_control(
			$key . '_heading',
			array(
				'label'     => $label,
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			$key . '_text',
			array(
				'label'   => __( 'Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => $text,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			$key . '_link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'default'     => 'primary' === $key ? array( 'url' => '#' ) : array(),
				'dynamic'     => array( 'active' => true ),
			)
		);
		if ( $with_icon ) {
			$this->add_control(
				$key . '_icon',
				array(
					'label' => __( 'Icon', 'elementor-addon' ),
					'type'  => Controls_Manager::ICONS,
				)
			);
		}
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
			'layout',
			array(
				'label'        => __( 'Layout', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'center',
				'options'      => array(
					'center' => __( 'Centered', 'elementor-addon' ),
					'left'   => __( 'Left aligned', 'elementor-addon' ),
					'split'  => __( 'Split with a picture', 'elementor-addon' ),
				),
				'prefix_class' => 'icta-layout-',
			)
		);
		$this->add_control(
			'side_image',
			array(
				'label'     => __( 'Picture', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'condition' => array( 'layout' => 'split' ),
				'dynamic'   => array( 'active' => true ),
			)
		);
		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'side_image',
				'default'   => 'large',
				'condition' => array( 'layout' => 'split' ),
			)
		);
		$this->add_control(
			'image_side',
			array(
				'label'     => __( 'Picture Side', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'  => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'right' => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
				'default'   => 'right',
				'toggle'    => false,
				'prefix_class' => 'icta-img-',
				'condition' => array( 'layout' => 'split' ),
			)
		);
		$this->add_control(
			'eyebrow',
			array(
				'label'     => __( 'Small Text Above', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'placeholder' => __( 'Limited offer', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'default' => __( 'Ready to get started?', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML Tag', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h1'  => 'H1',
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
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
				'rows'    => 3,
				'default' => __( 'Join thousands of happy customers today. It takes less than two minutes to set up.', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->button_controls( 'primary', __( 'Main Button', 'elementor-addon' ), __( 'Get started', 'elementor-addon' ) );
		$this->button_controls( 'secondary', __( 'Second Button (optional)', 'elementor-addon' ), '' );
		$this->add_control(
			'ribbon',
			array(
				'label'     => __( 'Corner Ribbon', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'placeholder' => __( 'Sale', 'elementor-addon' ),
				'separator' => 'before',
				'dynamic'   => array( 'active' => true ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Box settings ---------------- */
		$this->start_controls_section(
			'section_box',
			array(
				'label' => __( 'Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_responsive_control(
			'min_height',
			array(
				'label'      => __( 'Minimum Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 150, 'max' => 900 ),
					'vh' => array( 'min' => 20, 'max' => 100 ),
				),
				'selectors'  => array( '{{WRAPPER}} .icta-box' => 'min-height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'content_width',
			array(
				'label'      => __( 'Text Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 240, 'max' => 1200 ),
					'%'  => array( 'min' => 30, 'max' => 100 ),
				),
				'selectors'  => array( '{{WRAPPER}} .icta-text-col' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'zoom_bg',
			array(
				'label'        => __( 'Slowly Zoom the Background on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'icta-zoom-',
			)
		);
		$this->add_control(
			'whole_link',
			array(
				'label'        => __( 'Make the Whole Box Clickable', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'Uses the main button link. The buttons stay as they are.', 'elementor-addon' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Style: box ---------------- */
		$this->start_controls_section(
			'style_box',
			array(
				'label' => __( 'Box & Background', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .icta-bg',
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Overlay Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .icta-overlay' => 'background-color: {{VALUE}};' ),
				'description' => __( 'A see-through colour over the background picture keeps the text readable, for example rgba(0,0,0,0.5).', 'elementor-addon' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .icta-box',
			)
		);
		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .icta-box' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .icta-box',
			)
		);
		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .icta-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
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
		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .icta-text-col' => 'text-align: {{VALUE}};',
					'{{WRAPPER}} .icta-buttons'  => 'justify-content: {{VALUE}};',
				),
			)
		);
		$this->add_text_style( 'eyebrow', __( 'Small Text Above', 'elementor-addon' ), '{{WRAPPER}} .icta-eyebrow' );
		$this->add_text_style( 'title', __( 'Title', 'elementor-addon' ), '{{WRAPPER}} .icta-title' );
		$this->add_text_style( 'desc', __( 'Description', 'elementor-addon' ), '{{WRAPPER}} .icta-text' );
		$this->add_text_style( 'ribbon', __( 'Ribbon', 'elementor-addon' ), '{{WRAPPER}} .icta-ribbon' );
		$this->add_control(
			'ribbon_bg',
			array(
				'label'     => __( 'Ribbon Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .icta-ribbon' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Style: buttons ---------------- */
		$this->start_controls_section(
			'style_primary',
			array(
				'label' => __( 'Main Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_button_style( 'primary', '{{WRAPPER}} .icta-btn-primary' );
		$this->end_controls_section();

		$this->start_controls_section(
			'style_secondary',
			array(
				'label' => __( 'Second Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_button_style( 'secondary', '{{WRAPPER}} .icta-btn-secondary' );
		$this->add_responsive_control(
			'buttons_gap',
			array(
				'label'      => __( 'Space Between Buttons', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .icta-buttons' => 'gap: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Echo one button.
	 */
	private function render_button( $s, $key, $class ) {
		if ( empty( $s[ $key . '_text' ] ) || empty( $s[ $key . '_link' ]['url'] ) ) {
			return;
		}
		$attr = 'icta_btn_' . $key;
		$this->add_render_attribute( $attr, 'class', array( 'icta-btn', $class ) );
		$this->add_link_attributes( $attr, $s[ $key . '_link' ] );
		echo '<a ' . $this->get_render_attribute_string( $attr ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! empty( $s[ $key . '_icon' ]['value'] ) ) {
			echo '<span class="icta-btn-icon">';
			Icons_Manager::render_icon( $s[ $key . '_icon' ], array( 'aria-hidden' => 'true' ) );
			echo '</span>';
		}
		echo '<span class="icta-btn-label">' . esc_html( $s[ $key . '_text' ] ) . '</span></a>';
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$layout = in_array( $s['layout'], array( 'center', 'left', 'split' ), true ) ? $s['layout'] : 'center';
		$tag    = Utils::validate_html_tag( $s['title_tag'] );
		$split  = ( 'split' === $layout && ! empty( $s['side_image']['url'] ) );

		echo '<div class="icta-box' . ( $split ? ' has-image' : '' ) . '">';
		echo '<div class="icta-bg" aria-hidden="true"></div>';
		echo '<div class="icta-overlay" aria-hidden="true"></div>';

		if ( ! empty( $s['ribbon'] ) ) {
			echo '<span class="icta-ribbon">' . esc_html( $s['ribbon'] ) . '</span>';
		}

		echo '<div class="icta-inner">';
		echo '<div class="icta-text-col">';

		if ( ! empty( $s['eyebrow'] ) ) {
			echo '<div class="icta-eyebrow">' . esc_html( $s['eyebrow'] ) . '</div>';
		}
		if ( ! empty( $s['title'] ) ) {
			echo '<' . esc_attr( $tag ) . ' class="icta-title">' . nl2br( esc_html( $s['title'] ) ) . '</' . esc_attr( $tag ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( ! empty( $s['text'] ) ) {
			echo '<p class="icta-text">' . nl2br( esc_html( $s['text'] ) ) . '</p>';
		}

		$has_buttons = ( ! empty( $s['primary_text'] ) && ! empty( $s['primary_link']['url'] ) ) || ( ! empty( $s['secondary_text'] ) && ! empty( $s['secondary_link']['url'] ) );
		if ( $has_buttons ) {
			echo '<div class="icta-buttons">';
			$this->render_button( $s, 'primary', 'icta-btn-primary' );
			$this->render_button( $s, 'secondary', 'icta-btn-secondary' );
			echo '</div>';
		}

		echo '</div>';

		if ( $split ) {
			echo '<div class="icta-media">' . Group_Control_Image_Size::get_attachment_image_html( $s, 'side_image' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}

		echo '</div>';

		// A link that covers the whole box. It comes last, is not announced twice (the buttons already
		// carry the same link) and is skipped by the keyboard.
		if ( 'yes' === $s['whole_link'] && ! empty( $s['primary_link']['url'] ) ) {
			$this->add_render_attribute( 'icta_cover', array( 'class' => 'icta-cover', 'tabindex' => '-1', 'aria-hidden' => 'true' ) );
			$this->add_link_attributes( 'icta_cover', $s['primary_link'] );
			echo '<a ' . $this->get_render_attribute_string( 'icta_cover' ) . '></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}

		echo '</div>';
	}
}
