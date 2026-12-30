<?php
/**
 * Flip Box Widget
 *
 * A card with a front and a back. The back appears on hover, keyboard focus or click/tap, with a
 * 3D flip (four directions), a fade or a slide-up. Both sides are real text in the page, so
 * screen readers and search engines read the front and then the back.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Flip_Box_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_flip_box';
	}

	public function get_title() {
		return __( 'Flip Box', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-flip-box';
	}

	public function get_keywords() {
		return array( 'flip', 'box', 'card', 'hover', 'reveal', 'front', 'back', '3d', 'rotate' );
	}

	public function get_script_depends(): array {
		return array( 'flip-box-script' );
	}

	public function get_style_depends(): array {
		return array( 'flip-box-style' );
	}

	/**
	 * Controls shared by both faces (media, title, text).
	 */
	private function face_content_controls( $side ) {
		$this->add_control(
			$side . '_media',
			array(
				'label'   => __( 'Icon or Image', 'elementor-addon' ),
				'type'    => Controls_Manager::CHOOSE,
				'options' => array(
					'none'  => array( 'title' => __( 'None', 'elementor-addon' ), 'icon' => 'eicon-ban' ),
					'icon'  => array( 'title' => __( 'Icon', 'elementor-addon' ), 'icon' => 'eicon-star' ),
					'image' => array( 'title' => __( 'Image', 'elementor-addon' ), 'icon' => 'eicon-image' ),
				),
				'default' => 'front' === $side ? 'icon' : 'none',
				'toggle'  => false,
			)
		);
		$this->add_control(
			$side . '_icon',
			array(
				'label'     => __( 'Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-star',
					'library' => 'fa-solid',
				),
				'condition' => array( $side . '_media' => 'icon' ),
			)
		);
		$this->add_control(
			$side . '_image',
			array(
				'label'     => __( 'Image', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'condition' => array( $side . '_media' => 'image' ),
				'dynamic'   => array( 'active' => true ),
			)
		);
		$this->add_control(
			$side . '_title',
			array(
				'label'   => __( 'Title', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => 'front' === $side ? __( 'Front title', 'elementor-addon' ) : __( 'Back title', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			$side . '_text',
			array(
				'label'   => __( 'Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'default' => 'front' === $side
					? __( 'Hover, focus or tap this card to see the other side.', 'elementor-addon' )
					: __( 'Use the back for the details, a short offer or a call to action.', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
	}

	protected function register_controls() {

		/* ---------------- Front ---------------- */
		$this->start_controls_section(
			'section_front',
			array(
				'label' => __( 'Front', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->face_content_controls( 'front' );
		$this->end_controls_section();

		/* ---------------- Back ---------------- */
		$this->start_controls_section(
			'section_back',
			array(
				'label' => __( 'Back', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->face_content_controls( 'back' );
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Learn more', 'elementor-addon' ),
				'separator' => 'before',
				'dynamic'   => array( 'active' => true ),
			)
		);
		$this->add_control(
			'button_link',
			array(
				'label'       => __( 'Button Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Behaviour ---------------- */
		$this->start_controls_section(
			'section_behaviour',
			array(
				'label' => __( 'Flip Settings', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Effect', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'flip-right',
				'options' => array(
					'flip-right' => __( 'Flip (turns to the right)', 'elementor-addon' ),
					'flip-left'  => __( 'Flip (turns to the left)', 'elementor-addon' ),
					'flip-up'    => __( 'Flip (turns up)', 'elementor-addon' ),
					'flip-down'  => __( 'Flip (turns down)', 'elementor-addon' ),
					'fade'       => __( 'Fade', 'elementor-addon' ),
					'slide-up'   => __( 'Slide up', 'elementor-addon' ),
				),
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'       => __( 'Show the Back On', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'hover',
				'options'     => array(
					'hover' => __( 'Hover / focus', 'elementor-addon' ),
					'click' => __( 'Click / tap', 'elementor-addon' ),
				),
				'description' => __( 'On touch screens a tap always flips the card, even in Hover mode.', 'elementor-addon' ),
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 160, 'max' => 700 ),
					'vh' => array( 'min' => 20, 'max' => 100 ),
				),
				'default'    => array( 'size' => 320, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ifb-box' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'duration',
			array(
				'label'     => __( 'Speed (ms)', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 150, 'max' => 1500, 'step' => 50 ) ),
				'default'   => array( 'size' => 600 ),
				'selectors' => array( '{{WRAPPER}} .ifb-box' => '--ifb-speed: {{SIZE}}ms;' ),
			)
		);
		$this->add_control(
			'depth',
			array(
				'label'     => __( '3D Depth', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 400, 'max' => 2500, 'step' => 50 ) ),
				'default'   => array( 'size' => 1200 ),
				'selectors' => array( '{{WRAPPER}} .ifb-box' => 'perspective: {{SIZE}}px;' ),
				'condition' => array( 'effect' => array( 'flip-right', 'flip-left', 'flip-up', 'flip-down' ) ),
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
				'default'   => 'center',
				'selectors' => array( '{{WRAPPER}} .ifb-face' => 'text-align: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'v_align',
			array(
				'label'     => __( 'Vertical Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center',
				'options'   => array(
					'flex-start' => __( 'Top', 'elementor-addon' ),
					'center'     => __( 'Middle', 'elementor-addon' ),
					'flex-end'   => __( 'Bottom', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .ifb-face' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Style: each face ---------------- */
		foreach ( array(
			'front' => __( 'Front', 'elementor-addon' ),
			'back'  => __( 'Back', 'elementor-addon' ),
		) as $side => $label ) {
			$sel = '{{WRAPPER}} .ifb-' . $side;

			$this->start_controls_section(
				'style_' . $side,
				array(
					/* translators: %s: Front or Back */
					'label' => sprintf( __( '%s Side', 'elementor-addon' ), $label ),
					'tab'   => Controls_Manager::TAB_STYLE,
				)
			);
			$this->add_box_style( $side, $sel );
			$this->add_control(
				$side . '_icon_color',
				array(
					'label'     => __( 'Icon Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'separator' => 'before',
					'selectors' => array(
						$sel . ' .ifb-icon'     => 'color: {{VALUE}};',
						$sel . ' .ifb-icon svg' => 'fill: {{VALUE}};',
					),
				)
			);
			$this->add_responsive_control(
				$side . '_icon_size',
				array(
					'label'      => __( 'Icon Size', 'elementor-addon' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array( 'px' => array( 'min' => 16, 'max' => 140 ) ),
					'default'    => array( 'size' => 48, 'unit' => 'px' ),
					'selectors'  => array(
						$sel . ' .ifb-icon' => 'font-size: {{SIZE}}{{UNIT}};',
						$sel . ' .ifb-img'  => 'width: {{SIZE}}{{UNIT}};',
					),
				)
			);
			$this->add_text_style( $side . '_title', __( 'Title', 'elementor-addon' ), $sel . ' .ifb-title' );
			$this->add_text_style( $side . '_text', __( 'Text', 'elementor-addon' ), $sel . ' .ifb-text' );
			$this->end_controls_section();
		}

		$this->start_controls_section(
			'style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_button_style( 'btn', '{{WRAPPER}} .ifb-btn' );
		$this->end_controls_section();
	}

	/**
	 * Icon or image block of one face.
	 */
	private function media_html( $s, $side ) {
		$type = isset( $s[ $side . '_media' ] ) ? $s[ $side . '_media' ] : 'none';
		if ( 'icon' === $type && ! empty( $s[ $side . '_icon' ]['value'] ) ) {
			ob_start();
			echo '<span class="ifb-icon">';
			Icons_Manager::render_icon( $s[ $side . '_icon' ], array( 'aria-hidden' => 'true' ) );
			echo '</span>';
			return ob_get_clean();
		}
		if ( 'image' === $type && ! empty( $s[ $side . '_image' ]['url'] ) ) {
			$img = $s[ $side . '_image' ];
			$alt = ! empty( $img['id'] ) ? get_post_meta( (int) $img['id'], '_wp_attachment_image_alt', true ) : '';
			return '<img class="ifb-img" src="' . esc_url( $img['url'] ) . '" alt="' . esc_attr( (string) $alt ) . '" loading="lazy" decoding="async" />';
		}
		return '';
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$effects = array( 'flip-right', 'flip-left', 'flip-up', 'flip-down', 'fade', 'slide-up' );
		$effect  = in_array( $s['effect'], $effects, true ) ? $s['effect'] : 'flip-right';
		$trigger = 'click' === $s['trigger'] ? 'click' : 'hover';

		echo '<div class="ifb-box ifb-fx-' . esc_attr( $effect ) . ' ifb-trigger-' . esc_attr( $trigger ) . '" data-trigger="' . esc_attr( $trigger ) . '" tabindex="0">';
		echo '<div class="ifb-inner">';

		foreach ( array( 'front', 'back' ) as $side ) {
			echo '<div class="ifb-face ifb-' . esc_attr( $side ) . '">';
			echo $this->media_html( $s, $side ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( ! empty( $s[ $side . '_title' ] ) ) {
				echo '<h3 class="ifb-title">' . esc_html( $s[ $side . '_title' ] ) . '</h3>';
			}
			if ( ! empty( $s[ $side . '_text' ] ) ) {
				echo '<p class="ifb-text">' . nl2br( esc_html( $s[ $side . '_text' ] ) ) . '</p>';
			}
			if ( 'back' === $side && ! empty( $s['button_text'] ) && ! empty( $s['button_link']['url'] ) ) {
				$this->add_render_attribute( 'ifb_btn', 'class', 'ifb-btn' );
				$this->add_link_attributes( 'ifb_btn', $s['button_link'] );
				echo '<a ' . $this->get_render_attribute_string( 'ifb_btn' ) . '>' . esc_html( $s['button_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
		}

		echo '</div></div>';
	}
}
