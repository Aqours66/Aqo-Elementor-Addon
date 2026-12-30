<?php
/**
 * Post Title Widget
 *
 * Shows the title of the current post (or of the loop post when it sits inside a
 * Loop Grid / Loop Carousel item template). Works in single, archive and loop
 * item templates without Elementor Pro.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Post_Title_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	public function get_name() {
		return 'imagint_post_title';
	}

	public function get_title() {
		return __( 'Post Title', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-post-title';
	}

	public function get_keywords() {
		return array( 'post', 'title', 'heading', 'dynamic', 'single', 'loop' );
	}

	public function get_style_depends() {
		return array( 'post-dynamic-style' );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */

		$this->start_controls_section(
			'section_title',
			array(
				'label' => __( 'Title', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'title_source',
			array(
				'label'       => __( 'Show', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'post',
				'options'     => array(
					'post'    => __( 'Title of the post', 'elementor-addon' ),
					'archive' => __( 'Archive heading (shop, category, tag ...)', 'elementor-addon' ),
				),
				'description' => __( 'Use \"Archive heading\" in a Product Archive / Shop, Product Category, Author Archive or Date Archive template, or any archive template, to show the name of the shop, category, author or date being viewed.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'html_tag',
			array(
				'label'   => __( 'HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
				),
			)
		);

		$this->add_control(
			'aria_level',
			array(
				'label'       => __( 'Heading Level For Screen Readers', 'elementor-addon' ),
				'description' => __( 'A div, span or p is not a heading on its own. This makes screen readers announce it as one, at the level you pick. Choose "Not a heading" for a title that is only decoration.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '2',
				'options'     => array(
					'0' => __( 'Not a heading', 'elementor-addon' ),
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'condition'   => array( 'html_tag' => array( 'div', 'span', 'p' ) ),
			)
		);

		$this->add_control(
			'before_text',
			array(
				'label'       => __( 'Text Before', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => __( 'Optional', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'after_text',
			array(
				'label'       => __( 'Text After', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => __( 'Optional', 'elementor-addon' ),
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
				'condition'    => array( 'link_to' => 'post' ),
			)
		);

		$this->end_controls_section();

		$this->register_preview_post_section();

		/* ---------------- Style ---------------- */

		$this->start_controls_section(
			'section_style_title',
			array(
				'label' => __( 'Title', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'    => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'   => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
					'justify' => array(
						'title' => __( 'Justified', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-title' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .imagint-post-title, {{WRAPPER}} .imagint-post-title a',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-title, {{WRAPPER}} .imagint-post-title a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_color_hover',
			array(
				'label'     => __( 'Hover Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-title a:hover, {{WRAPPER}} .imagint-post-title a:focus' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_underline_hover',
			array(
				'label'     => __( 'Underline On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::SWITCHER,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-title a:hover' => 'text-decoration: underline;',
				),
				'return_value' => 'yes',
			)
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'title_shadow',
				'selector' => '{{WRAPPER}} .imagint-post-title',
			)
		);

		$this->add_control(
			'transition',
			array(
				'label'     => __( 'Hover Transition (s)', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 2, 'step' => 0.1 ) ),
				'default'   => array( 'size' => 0.2 ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-title a' => 'transition: color {{SIZE}}s;',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$archive  = isset( $settings['title_source'] ) && 'archive' === $settings['title_source'];
		$post     = null;
		$title    = '';

		if ( $archive ) {
			$title = $this->context_archive_heading();
		} else {
			$post = $this->resolve_post( $settings );

			if ( ! $post ) {
				$this->context_notice( __( 'No post to show the title of.', 'elementor-addon' ) );
				return;
			}

			$this->with_post(
				$post,
				function () use ( $post, &$title ) {
					$title = get_the_title( $post );
				}
			);
		}

		$title = trim( (string) $title );
		if ( '' === $title ) {
			$this->context_notice( $archive ? __( 'This page has no archive heading.', 'elementor-addon' ) : __( 'This post has no title.', 'elementor-addon' ) );
			return;
		}

		$text = '';
		if ( ! empty( $settings['before_text'] ) ) {
			$text .= esc_html( $settings['before_text'] ) . ' ';
		}
		$text .= wp_kses_post( $title );
		if ( ! empty( $settings['after_text'] ) ) {
			$text .= ' ' . esc_html( $settings['after_text'] );
		}

		$allowed = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' );
		$tag     = in_array( $settings['html_tag'], $allowed, true ) ? $settings['html_tag'] : 'h2';

		if ( $post && $this->context_link_attributes( 'title_link', $settings, $post ) ) {
			$link_attrs = $this->get_render_attribute_string( 'title_link' );
			$hint       = '';
			if ( false !== strpos( $link_attrs, 'target="_blank"' ) ) {
				$hint = ' <span class="imagint-sr-only">' . esc_html__( '(opens in a new tab)', 'elementor-addon' ) . '</span>';
			}
			$text = '<a ' . $link_attrs . '>' . $text . $hint . '</a>';
		}

		// A div, span or p is not a heading to a screen reader: give it the role when asked to.
		$aria = '';
		if ( in_array( $tag, array( 'div', 'span', 'p' ), true ) ) {
			$level = isset( $settings['aria_level'] ) ? (int) $settings['aria_level'] : 2;
			if ( $level >= 1 && $level <= 6 ) {
				$aria = ' role="heading" aria-level="' . $level . '"';
			}
		}

		echo '<' . tag_escape( $tag ) . ' class="imagint-post-title"' . $aria . '>' . $text . '</' . tag_escape( $tag ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
	}
}
