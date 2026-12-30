<?php
/**
 * Post Excerpt Widget
 *
 * Shows the excerpt of the current post (or loop post), with an optional word
 * limit and a fallback text.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Post_Excerpt_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	public function get_name() {
		return 'imagint_post_excerpt';
	}

	public function get_title() {
		return __( 'Post Excerpt', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-post-excerpt';
	}

	public function get_keywords() {
		return array( 'post', 'excerpt', 'summary', 'intro', 'dynamic', 'loop' );
	}

	public function get_style_depends() {
		return array( 'post-dynamic-style' );
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_excerpt',
			array(
				'label' => __( 'Excerpt', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'excerpt_source',
			array(
				'label'       => __( 'Show', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'post',
				'options'     => array(
					'post'    => __( 'Excerpt of the post', 'elementor-addon' ),
					'archive' => __( 'Archive description (shop, category, tag ...)', 'elementor-addon' ),
				),
				'description' => __( 'Use \"Archive description\" in a Product Archive / Shop, Product Category or Author Archive template to show the description of the category being viewed, the author\'s biography, or the excerpt of the Shop page.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'word_limit',
			array(
				'label'       => __( 'Limit To Words', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 500,
				'default'     => 0,
				'description' => __( '0 keeps the excerpt as WordPress makes it.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'ellipsis',
			array(
				'label'   => __( 'Text At The End', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '…',
			)
		);

		$this->add_control(
			'fallback',
			array(
				'label'       => __( 'Text When There Is No Excerpt', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Leave empty to show nothing', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'html_tag',
			array(
				'label'     => __( 'HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'p',
				'separator' => 'before',
				'options'   => array(
					'p'    => 'p',
					'div'  => 'div',
					'span' => 'span',
				),
			)
		);

		$this->end_controls_section();

		$this->register_preview_post_section();

		$this->start_controls_section(
			'section_style_excerpt',
			array(
				'label' => __( 'Excerpt', 'elementor-addon' ),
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
					'{{WRAPPER}} .imagint-post-excerpt' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'excerpt_typography',
				'selector' => '{{WRAPPER}} .imagint-post-excerpt',
			)
		);

		$this->add_control(
			'excerpt_color',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-excerpt' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'max_lines',
			array(
				'label'       => __( 'Max Lines', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 20,
				'description' => __( 'Cuts the text after this many lines. 0 = no limit.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .imagint-post-excerpt' => 'display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: {{VALUE}}; overflow: hidden;',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$archive  = isset( $settings['excerpt_source'] ) && 'archive' === $settings['excerpt_source'];
		$excerpt  = '';

		if ( $archive ) {
			$excerpt = $this->context_archive_description();
		} else {
			$post = $this->resolve_post( $settings );

			if ( ! $post ) {
				$this->context_notice( __( 'No post to show the excerpt of.', 'elementor-addon' ) );
				return;
			}

			$this->with_post(
				$post,
				function () use ( $post, &$excerpt ) {
					if ( post_password_required( $post ) ) {
						$excerpt = __( 'There is no excerpt because this is a protected post.', 'elementor-addon' );
						return;
					}
					$excerpt = get_the_excerpt( $post );
				}
			);
		}

		$excerpt = trim( wp_strip_all_tags( (string) $excerpt ) );
		$limit   = isset( $settings['word_limit'] ) ? (int) $settings['word_limit'] : 0;

		if ( $limit > 0 ) {
			$more    = isset( $settings['ellipsis'] ) ? $settings['ellipsis'] : '…';
			$excerpt = wp_trim_words( $excerpt, $limit, $more );
		}

		if ( '' === $excerpt && ! empty( $settings['fallback'] ) ) {
			$excerpt = $settings['fallback'];
		}

		if ( '' === $excerpt ) {
			$this->context_notice( $archive ? __( 'This page has no description.', 'elementor-addon' ) : __( 'This post has no excerpt.', 'elementor-addon' ) );
			return;
		}

		$tag = in_array( $settings['html_tag'], array( 'p', 'div', 'span' ), true ) ? $settings['html_tag'] : 'p';

		echo '<' . tag_escape( $tag ) . ' class="imagint-post-excerpt">' . esc_html( $excerpt ) . '</' . tag_escape( $tag ) . '>';
	}
}
