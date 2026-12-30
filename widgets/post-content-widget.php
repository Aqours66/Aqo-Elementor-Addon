<?php
/**
 * Post Content Widget
 *
 * Shows the content of the current post (or of the loop post when it sits inside
 * a Loop Grid / Loop Carousel item template). Handles password protected posts,
 * multi-page posts (<!--nextpage-->), posts built with Elementor, and never
 * embeds a page inside itself.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Post_Content_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	/** @var array Post IDs whose content is being printed right now (recursion guard). */
	private static $rendering = array();

	public function get_name() {
		return 'imagint_post_content';
	}

	public function get_title() {
		return __( 'Post Content', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-post-content';
	}

	public function get_keywords() {
		return array( 'post', 'content', 'body', 'text', 'dynamic', 'single', 'loop' );
	}

	public function get_style_depends() {
		return array( 'post-dynamic-style' );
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
			'content_source',
			array(
				'label'   => __( 'Show', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'full',
				'options' => array(
					'full'    => __( 'Full content', 'elementor-addon' ),
					'trimmed' => __( 'Trimmed (first words)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'word_limit',
			array(
				'label'     => __( 'Number Of Words', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 5,
				'max'       => 1000,
				'default'   => 40,
				'condition' => array( 'content_source' => 'trimmed' ),
			)
		);

		$this->add_control(
			'show_pages',
			array(
				'label'        => __( 'Page Links (multi-page posts)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'content_source' => 'full' ),
			)
		);

		$this->end_controls_section();

		$this->register_preview_post_section();

		/* ---------------- Style ---------------- */

		$this->start_controls_section(
			'section_style_content',
			array(
				'label' => __( 'Content', 'elementor-addon' ),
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
					'{{WRAPPER}} .imagint-post-content' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'content_typography',
				'selector' => '{{WRAPPER}} .imagint-post-content',
			)
		);

		$this->add_control(
			'content_color',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-content' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-content a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'link_color_hover',
			array(
				'label'     => __( 'Link Hover Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-content a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'paragraph_spacing',
			array(
				'label'      => __( 'Paragraph Spacing', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 80 ),
					'em' => array( 'min' => 0, 'max' => 5, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-post-content p' => 'margin-block: 0 {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Max Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 200, 'max' => 1600 ),
					'%'  => array( 'min' => 10, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-post-content' => 'max-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/** Is the post built with the Elementor editor? */
	private function is_elementor_built( $post ) {
		$doc = Plugin::$instance->documents->get( $post->ID );
		return $doc && $doc->is_built_with_elementor();
	}

	/**
	 * Would printing this post's layout put a page inside itself?
	 * (A page whose own Post Content widget points at that same page.)
	 * Inside a Loop Grid item the "current document" is the loop post on
	 * purpose, so that case is not a self-embed.
	 */
	private function is_self_embed( $post ) {
		if ( ! empty( $GLOBALS['imagint_loop_item_depth'] ) ) {
			return false;
		}
		$doc = Plugin::$instance->documents->get_current();
		return $doc && (int) $doc->get_main_id() === (int) $post->ID;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$post     = $this->resolve_post( $settings );

		if ( ! $post ) {
			$this->context_notice( __( 'No post to show the content of.', 'elementor-addon' ) );
			return;
		}

		if ( isset( self::$rendering[ $post->ID ] ) ) {
			$this->context_notice( __( 'Post Content cannot show a post inside itself.', 'elementor-addon' ) );
			return;
		}

		self::$rendering[ $post->ID ] = true;

		$html = '';
		$this->with_post(
			$post,
			function () use ( $post, $settings, &$html ) {
				$html = $this->build_content( $post, $settings );
			}
		);

		unset( self::$rendering[ $post->ID ] );

		if ( '' === trim( wp_strip_all_tags( $html, true ) ) && false === strpos( $html, '<img' ) && false === strpos( $html, 'elementor' ) && false === strpos( $html, 'post-password-form' ) ) {
			$this->context_notice( __( 'This post has no content yet.', 'elementor-addon' ) );
			return;
		}

		echo '<div class="imagint-post-content">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the_content output, filtered by WordPress.
	}

	/** The HTML for one post. */
	private function build_content( $post, array $settings ) {
		if ( post_password_required( $post ) ) {
			return get_the_password_form( $post );
		}

		if ( 'trimmed' !== $settings['content_source'] && $this->is_elementor_built( $post ) && $this->is_self_embed( $post ) ) {
			return '';
		}

		$frontend = Plugin::$instance->frontend;
		$editor   = Plugin::$instance->editor;

		// Posts built with Elementor: print their layout, unless that would put
		// a page inside itself.
		if ( 'trimmed' !== $settings['content_source'] && $this->is_elementor_built( $post ) && ! $this->is_self_embed( $post ) ) {
			$was_edit = $editor->is_edit_mode();
			$editor->set_edit_mode( false );
			$built = $frontend->get_builder_content( $post->ID, true );
			$editor->set_edit_mode( $was_edit );

			if ( '' !== trim( (string) $built ) ) {
				return $built;
			}
		}

		// Normal content. Elementor's own the_content filter is paused so it
		// cannot swap this text for a page layout again.
		$frontend->remove_content_filter();

		if ( 'trimmed' === $settings['content_source'] ) {
			$raw  = strip_shortcodes( (string) $post->post_content );
			$raw  = excerpt_remove_blocks( $raw );
			$text = wp_trim_words( wp_strip_all_tags( $raw ), max( 5, (int) $settings['word_limit'] ), '…' );
			$html = '<p>' . esc_html( $text ) . '</p>';
		} else {
			$html = apply_filters( 'the_content', get_the_content( null, false, $post ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
			$html = str_replace( ']]>', ']]&gt;', $html );

			if ( 'yes' === $settings['show_pages'] ) {
				$html .= wp_link_pages(
					array(
						'before' => '<nav class="imagint-post-pages" aria-label="' . esc_attr__( 'Post pages', 'elementor-addon' ) . '">',
						'after'  => '</nav>',
						'echo'   => false,
					)
				);
			}
		}

		$frontend->add_content_filter();

		return $html;
	}
}
