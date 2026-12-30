<?php
/**
 * Post Comments Widget
 *
 * The comments of the current post (or loop post) plus the comment form, fully
 * styleable. It uses WordPress' own comment functions (wp_list_comments(),
 * comment_form()), so everything that already works on the site keeps working:
 * threaded replies, moderation, "comments are closed", login-required,
 * spam plugins, Akismet, reCAPTCHA plugins that hook the form, and so on.
 *
 * Made for Single Post templates (Imagint Addons > Templates).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Post_Comments_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	/**
	 * What the comment callback needs while wp_list_comments() runs.
	 *
	 * @var array
	 */
	private $ctx = array();

	public function get_name() {
		return 'imagint_post_comments';
	}

	public function get_title() {
		return __( 'Post Comments', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-comments';
	}

	public function get_keywords() {
		return array( 'post', 'comments', 'comment', 'reply', 'discussion', 'feedback', 'form', 'dynamic' );
	}

	public function get_style_depends() {
		return array( 'post-comments-style' );
	}

	public function get_script_depends() {
		// WordPress' own script that moves the form under a comment when
		// "Reply" is clicked. Only needed when replies are switched on.
		return get_option( 'thread_comments' ) ? array( 'comment-reply' ) : array();
	}

	/* ------------------------------------------------------------
	 * Controls
	 * ---------------------------------------------------------- */

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_preview_post_section();
		$this->register_style_controls();
	}

	private function register_content_controls() {

		/* ---- Comments list ---- */
		$this->start_controls_section(
			'section_comments',
			array(
				'label' => __( 'Comments', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_list',
			array(
				'label'        => __( 'Show The Comments', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_heading',
			array(
				'label'        => __( 'Show A Heading', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_list' => 'yes' ),
			)
		);

		$this->add_control(
			'heading_many',
			array(
				'label'       => __( 'Heading (2 Or More Comments)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( '{count} Comments', 'elementor-addon' ),
				'description' => __( '{count} becomes the number of comments. {title} becomes the post title.', 'elementor-addon' ),
				'condition'   => array(
					'show_list'    => 'yes',
					'show_heading' => 'yes',
				),
			)
		);

		$this->add_control(
			'heading_one',
			array(
				'label'     => __( 'Heading (1 Comment)', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( '1 Comment', 'elementor-addon' ),
				'condition' => array(
					'show_list'    => 'yes',
					'show_heading' => 'yes',
				),
			)
		);

		$this->add_control(
			'heading_none',
			array(
				'label'       => __( 'Heading (No Comments)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No comments yet', 'elementor-addon' ),
				'description' => __( 'Leave empty to show no heading when there are no comments.', 'elementor-addon' ),
				'condition'   => array(
					'show_list'    => 'yes',
					'show_heading' => 'yes',
				),
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'       => __( 'Heading HTML Tag', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'h2',
				'options'     => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
				'description' => __( 'It does not change how the heading looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'condition'   => array(
					'show_list'    => 'yes',
					'show_heading' => 'yes',
				),
			)
		);

		$this->add_control(
			'order',
			array(
				'label'       => __( 'Order', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'site',
				'separator'   => 'before',
				'options'     => array(
					'site' => __( 'Same as Settings > Discussion', 'elementor-addon' ),
					'asc'  => __( 'Oldest first', 'elementor-addon' ),
					'desc' => __( 'Newest first', 'elementor-addon' ),
				),
				'condition'   => array( 'show_list' => 'yes' ),
			)
		);

		$this->add_control(
			'per_page',
			array(
				'label'       => __( 'Comments Per Page', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 200,
				'default'     => 0,
				'description' => __( '0 follows Settings > Discussion ("Break comments into pages"). Enter a number to always split long discussions into pages of that size.', 'elementor-addon' ),
				'condition'   => array( 'show_list' => 'yes' ),
			)
		);

		$this->add_control(
			'show_avatar',
			array(
				'label'        => __( 'Show Avatars', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'condition'    => array( 'show_list' => 'yes' ),
			)
		);

		$this->add_control(
			'avatar_size',
			array(
				'label'      => __( 'Avatar Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 24,
						'max' => 120,
					),
				),
				'default'    => array(
					'size' => 48,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-comment__avatar img, {{WRAPPER}} .imagint-comment__avatar-placeholder' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array(
					'show_list'   => 'yes',
					'show_avatar' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_date',
			array(
				'label'        => __( 'Show The Date', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_list' => 'yes' ),
			)
		);

		$this->add_control(
			'date_format',
			array(
				'label'     => __( 'Date Style', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'date',
				'options'   => array(
					'date'     => __( 'Date (as set in Settings > General)', 'elementor-addon' ),
					'datetime' => __( 'Date and time', 'elementor-addon' ),
					'relative' => __( '2 days ago', 'elementor-addon' ),
				),
				'condition' => array(
					'show_list' => 'yes',
					'show_date' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_author_badge',
			array(
				'label'        => __( 'Mark The Post Author', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Adds a small badge next to comments written by the author of the post.', 'elementor-addon' ),
				'condition'    => array( 'show_list' => 'yes' ),
			)
		);

		$this->add_control(
			'author_badge_text',
			array(
				'label'     => __( 'Badge Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Author', 'elementor-addon' ),
				'condition' => array(
					'show_list'         => 'yes',
					'show_author_badge' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_reply',
			array(
				'label'        => __( 'Show Reply Links', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Replies to a comment (threaded comments) must be switched on in Settings > Discussion.', 'elementor-addon' ),
				'condition'    => array( 'show_list' => 'yes' ),
			)
		);

		$this->add_control(
			'reply_text',
			array(
				'label'     => __( 'Reply Link Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Reply', 'elementor-addon' ),
				'condition' => array(
					'show_list'  => 'yes',
					'show_reply' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_pings',
			array(
				'label'        => __( 'Include Pingbacks And Trackbacks', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Automatic notices from other sites that link to this post. Usually best left off.', 'elementor-addon' ),
				'condition'    => array( 'show_list' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---- Form ---- */
		$this->start_controls_section(
			'section_form',
			array(
				'label' => __( 'Comment Form', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_form',
			array(
				'label'        => __( 'Show The Comment Form', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'form_title',
			array(
				'label'     => __( 'Form Title', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Leave a Comment', 'elementor-addon' ),
				'condition' => array( 'show_form' => 'yes' ),
			)
		);

		$this->add_control(
			'form_reply_title',
			array(
				'label'       => __( 'Form Title When Replying', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Leave a Reply to %s', 'elementor-addon' ),
				'description' => __( '%s becomes the name of the person being replied to.', 'elementor-addon' ),
				'condition'   => array( 'show_form' => 'yes' ),
			)
		);

		$this->add_control(
			'submit_label',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Post Comment', 'elementor-addon' ),
				'condition' => array( 'show_form' => 'yes' ),
			)
		);

		$this->add_control(
			'hide_website',
			array(
				'label'        => __( 'Hide The Website Field', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Removes the "Website" box. It is a common source of spam comments.', 'elementor-addon' ),
				'condition'    => array( 'show_form' => 'yes' ),
			)
		);

		$this->add_control(
			'hide_cookies',
			array(
				'label'        => __( 'Hide The "Save My Details" Checkbox', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Visitors will then have to type their name and email again on every comment.', 'elementor-addon' ),
				'condition'    => array( 'show_form' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---- Messages ---- */
		$this->start_controls_section(
			'section_messages',
			array(
				'label' => __( 'Messages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_closed',
			array(
				'label'        => __( 'Show A Notice When Comments Are Closed', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Only shown when the post already has comments. A post with no comments and comments turned off shows nothing.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'closed_text',
			array(
				'label'     => __( 'Comments Closed Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Comments are closed.', 'elementor-addon' ),
				'condition' => array( 'show_closed' => 'yes' ),
			)
		);

		$this->add_control(
			'password_text',
			array(
				'label'   => __( 'Protected Post Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'This post is password protected. Enter the password to see the comments.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Typography + colour pair for one part of the widget.
	 *
	 * @param string $id       Control id prefix.
	 * @param string $label    Label of the colour control.
	 * @param string $selector CSS selector (already includes {{WRAPPER}}).
	 */
	private function text_style( $id, $label, $selector ) {
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $id . '_typography',
				'selector' => $selector,
			)
		);

		$this->add_control(
			$id . '_color',
			array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$selector => 'color: {{VALUE}};',
				),
			)
		);
	}

	private function register_style_controls() {
		$w = '{{WRAPPER}} .imagint-comments';

		/* ---- Heading ---- */
		$this->start_controls_section(
			'section_style_heading',
			array(
				'label'     => __( 'Heading', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'show_list'    => 'yes',
					'show_heading' => 'yes',
				),
			)
		);

		$this->text_style( 'heading', __( 'Text Colour', 'elementor-addon' ), $w . ' .imagint-comments__heading' );

		$this->add_responsive_control(
			'heading_gap',
			array(
				'label'      => __( 'Space Below', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'selectors'  => array(
					$w . ' .imagint-comments__heading' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---- Comment cards ---- */
		$this->start_controls_section(
			'section_style_comment',
			array(
				'label'     => __( 'Comments', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_list' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'comment_gap',
			array(
				'label'      => __( 'Space Between Comments', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'selectors'  => array(
					$w . ' .imagint-comments__list .imagint-comment + .imagint-comment' => 'margin-top: {{SIZE}}{{UNIT}};',
					$w . ' .imagint-comments__list .children' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'reply_indent',
			array(
				'label'      => __( 'Indent Of Replies', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 120,
					),
				),
				'selectors'  => array(
					$w . ' .imagint-comments__list .children' => 'margin-left: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'comment_bg',
			array(
				'label'     => __( 'Card Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					$w . ' .imagint-comment__body' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'comment_border',
				'selector' => $w . ' .imagint-comment__body',
			)
		);

		$this->add_responsive_control(
			'comment_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					$w . ' .imagint-comment__body' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'comment_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					$w . ' .imagint-comment__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'avatar_gap',
			array(
				'label'      => __( 'Space Beside The Avatar', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'selectors'  => array(
					$w . ' .imagint-comment__body' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'avatar_radius',
			array(
				'label'      => __( 'Avatar Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
					'%'  => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'default'    => array(
					'size' => 50,
					'unit' => '%',
				),
				'selectors'  => array(
					$w . ' .imagint-comment__avatar img, ' . $w . ' .imagint-comment__avatar-placeholder' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'show_avatar' => 'yes' ),
			)
		);

		$this->add_control(
			'heading_author_style',
			array(
				'label'     => __( 'Name', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->text_style( 'author', __( 'Name Colour', 'elementor-addon' ), $w . ' .imagint-comment__author, ' . $w . ' .imagint-comment__author a' );

		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Author Badge Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$w . ' .imagint-comment__badge' => 'color: {{VALUE}};',
				),
				'condition' => array( 'show_author_badge' => 'yes' ),
			)
		);

		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Author Badge Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$w . ' .imagint-comment__badge' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'show_author_badge' => 'yes' ),
			)
		);

		$this->add_control(
			'heading_date_style',
			array(
				'label'     => __( 'Date', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'show_date' => 'yes' ),
			)
		);

		$this->text_style( 'date', __( 'Date Colour', 'elementor-addon' ), $w . ' .imagint-comment__date, ' . $w . ' .imagint-comment__date a' );

		$this->add_control(
			'heading_text_style',
			array(
				'label'     => __( 'Comment Text', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->text_style( 'content', __( 'Text Colour', 'elementor-addon' ), $w . ' .imagint-comment__content, ' . $w . ' .imagint-comment__content p' );

		$this->add_control(
			'heading_reply_style',
			array(
				'label'     => __( 'Reply And Edit Links', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'reply_typography',
				'selector' => $w . ' .imagint-comment__reply a, ' . $w . ' .imagint-comment__edit a',
			)
		);

		$this->start_controls_tabs( 'reply_tabs' );

		$this->start_controls_tab( 'reply_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'reply_color',
			array(
				'label'     => __( 'Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$w . ' .imagint-comment__reply a, ' . $w . ' .imagint-comment__edit a' => 'color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'reply_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'reply_color_hover',
			array(
				'label'     => __( 'Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$w . ' .imagint-comment__reply a:hover, ' . $w . ' .imagint-comment__reply a:focus, ' . $w . ' .imagint-comment__edit a:hover, ' . $w . ' .imagint-comment__edit a:focus' => 'color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---- Form ---- */
		$this->start_controls_section(
			'section_style_form',
			array(
				'label'     => __( 'Form', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_form' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'form_gap_top',
			array(
				'label'      => __( 'Space Above The Form', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 120,
					),
				),
				'selectors'  => array(
					$w . ' .comment-respond' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'heading_form_title_style',
			array(
				'label'     => __( 'Form Title', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->text_style( 'form_title', __( 'Title Colour', 'elementor-addon' ), $w . ' .comment-reply-title' );

		$this->add_control(
			'heading_label_style',
			array(
				'label'     => __( 'Labels And Notes', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->text_style( 'label', __( 'Colour', 'elementor-addon' ), $w . ' .comment-form label, ' . $w . ' .comment-notes, ' . $w . ' .logged-in-as, ' . $w . ' .must-log-in' );

		$this->add_control(
			'heading_field_style',
			array(
				'label'     => __( 'Fields', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$fields = $w . ' .comment-form input[type="text"], ' . $w . ' .comment-form input[type="email"], ' . $w . ' .comment-form input[type="url"], ' . $w . ' .comment-form textarea';

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'field_typography',
				'selector' => $fields,
			)
		);

		$this->add_control(
			'field_color',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$fields => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'field_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$fields => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'field_border',
				'selector' => $fields,
			)
		);

		$this->add_control(
			'field_border_focus',
			array(
				'label'     => __( 'Border Colour When Typing', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$w . ' .comment-form input[type="text"]:focus, ' . $w . ' .comment-form input[type="email"]:focus, ' . $w . ' .comment-form input[type="url"]:focus, ' . $w . ' .comment-form textarea:focus' => 'border-color: {{VALUE}}; outline-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'field_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					$fields => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'field_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					$fields => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'field_gap',
			array(
				'label'      => __( 'Space Between Fields', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'selectors'  => array(
					$w . ' .comment-form > p' => 'margin-top: 0; margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---- Button ---- */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label'     => __( 'Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_form' => 'yes' ),
			)
		);

		$btn = $w . ' .imagint-comments__submit';

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => $btn,
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$btn => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$btn => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$btn . ':hover, ' . $btn . ':focus' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$btn . ':hover, ' . $btn . ':focus' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'button_border_hover',
			array(
				'label'     => __( 'Border Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$btn . ':hover, ' . $btn . ':focus' => 'border-color: {{VALUE}};',
				),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => $btn,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					$btn => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					$btn => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---- Messages and paging ---- */
		$this->start_controls_section(
			'section_style_messages',
			array(
				'label' => __( 'Messages And Pages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->text_style( 'notice', __( 'Message Colour', 'elementor-addon' ), $w . ' .imagint-comments__notice, ' . $w . ' .imagint-comment__moderation' );

		$this->add_control(
			'heading_pages_style',
			array(
				'label'     => __( 'Page Numbers', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'pages_color',
			array(
				'label'     => __( 'Link Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$w . ' .imagint-comments__pagination a.page-numbers' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'pages_current_color',
			array(
				'label'     => __( 'Current Page Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$w . ' .imagint-comments__pagination .page-numbers.current' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'pages_current_bg',
			array(
				'label'     => __( 'Current Page Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$w . ' .imagint-comments__pagination .page-numbers.current' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------- */

	protected function render() {
		$settings = $this->get_settings_for_display();
		$post     = $this->resolve_post( $settings );
		$editing  = $this->context_is_editing();

		if ( ! $post ) {
			$this->context_notice( __( 'No post to show the comments of.', 'elementor-addon' ) );
			return;
		}

		// WooCommerce shows reviews, not comments; the Product Tabs widget handles those.
		if ( 'product' === $post->post_type ) {
			$this->context_notice( __( 'Product reviews are shown by the Product Tabs widget. Use this widget in a Single Post template.', 'elementor-addon' ) );
			return;
		}

		if ( ! post_type_supports( $post->post_type, 'comments' ) ) {
			$this->context_notice( __( 'This kind of content does not have comments.', 'elementor-addon' ) );
			return;
		}

		if ( post_password_required( $post ) ) {
			$text = isset( $settings['password_text'] ) ? $settings['password_text'] : '';
			if ( '' !== trim( (string) $text ) ) {
				echo '<p class="imagint-comments__notice">' . esc_html( $text ) . '</p>';
			}
			return;
		}

		$this->with_post(
			$post,
			function () use ( $post, $settings, $editing ) {
				$this->render_comments( $post, $settings, $editing );
			}
		);
	}

	/**
	 * Everything the widget prints for one post.
	 *
	 * @param WP_Post $post     Post.
	 * @param array   $settings Widget settings.
	 * @param bool    $editing  True inside the Elementor editor.
	 */
	private function render_comments( $post, array $settings, $editing ) {
		$show_list = 'yes' === $settings['show_list'];
		$show_form = 'yes' === $settings['show_form'];
		$open      = comments_open( $post );

		$comments = array();
		if ( $show_list ) {
			$comments = $this->query_comments( $post, $settings );
		}

		echo '<div class="imagint-comments' . ( $editing ? ' is-preview' : '' ) . '"' . ( $editing ? '' : ' id="comments"' ) . '>';

		if ( $show_list ) {
			$this->render_list( $post, $settings, $comments, $editing );
		}

		if ( $show_form ) {
			if ( $open ) {
				$this->render_form( $post, $settings );
			} elseif ( 'yes' === $settings['show_closed'] && '' !== trim( (string) $settings['closed_text'] ) && ( $comments || $editing ) ) {
				echo '<p class="imagint-comments__notice imagint-comments__closed">' . esc_html( $settings['closed_text'] ) . '</p>';
			}
		}

		echo '</div>';
	}

	/** True when the list is shown newest first (own setting, or Settings > Discussion). */
	private function newest_first( array $settings ) {
		$order = isset( $settings['order'] ) ? $settings['order'] : 'site';
		if ( 'site' === $order ) {
			return 'desc' === get_option( 'comment_order' );
		}
		return 'desc' === $order;
	}

	/**
	 * Approved comments of the post (plus the visitor's own waiting ones), flat, in
	 * the chosen order. wp_list_comments() builds the reply tree from the parents.
	 *
	 * @param WP_Post $post     Post.
	 * @param array   $settings Widget settings.
	 * @return WP_Comment[]
	 */
	private function query_comments( $post, array $settings ) {
		$args = array(
			'post_id' => $post->ID,
			'status'  => 'approve',
			'orderby' => 'comment_date_gmt',
			'order'   => $this->newest_first( $settings ) ? 'DESC' : 'ASC',
			'type'    => 'yes' === $settings['show_pings'] ? '' : 'comment',
		);

		// Like WordPress itself: people see their own comment while it waits for approval.
		$user = wp_get_current_user();
		if ( $user->exists() ) {
			$args['include_unapproved'] = array( $user->ID );
		} else {
			$commenter = wp_get_current_commenter();
			if ( ! empty( $commenter['comment_author_email'] ) ) {
				$args['include_unapproved'] = array( $commenter['comment_author_email'] );
			}
		}

		$found = get_comments( $args );

		return is_array( $found ) ? $found : array();
	}

	/**
	 * Heading, the comments and the page numbers.
	 *
	 * @param WP_Post      $post     Post.
	 * @param array        $settings Widget settings.
	 * @param WP_Comment[] $comments Comments.
	 * @param bool         $editing  Editor flag.
	 */
	private function render_list( $post, array $settings, array $comments, $editing ) {
		$sample = ! $comments && $editing;

		$count = 0;
		foreach ( $comments as $comment ) {
			if ( '1' === (string) $comment->comment_approved ) {
				++$count;
			}
		}
		if ( $sample ) {
			$count = 3;
		}

		if ( 'yes' === $settings['show_heading'] ) {
			if ( 0 === $count ) {
				$text = $settings['heading_none'];
			} elseif ( 1 === $count ) {
				$text = $settings['heading_one'];
			} else {
				$text = $settings['heading_many'];
			}

			$text = trim( (string) $text );
			if ( '' !== $text ) {
				$text = str_replace(
					array( '{count}', '{title}' ),
					array( number_format_i18n( $count ), get_the_title( $post ) ),
					$text
				);
				$tag  = in_array( $settings['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $settings['heading_tag'] : 'h2';
				echo '<' . tag_escape( $tag ) . ' class="imagint-comments__heading">' . esc_html( $text ) . '</' . tag_escape( $tag ) . '>';
			}
		}

		if ( $sample ) {
			$this->render_sample_comments( $settings );
			return;
		}

		if ( ! $comments ) {
			return;
		}

		/* ---- Paging ---- */
		$threaded = (bool) get_option( 'thread_comments' );
		$per_page = (int) $settings['per_page'];
		if ( $per_page <= 0 ) {
			$per_page = get_option( 'page_comments' ) ? (int) get_option( 'comments_per_page' ) : 0;
		}

		$reverse  = $this->newest_first( $settings );
		$page     = 1;
		$max_page = 1;

		if ( $per_page > 0 ) {
			// Not get_comment_pages_count(): it answers 1 whenever the site-wide
			// "Break comments into pages" setting is off, even when this widget
			// was told to page the comments itself.
			if ( $threaded ) {
				$walker = new Walker_Comment();
				$roots  = (int) $walker->get_number_of_root_elements( $comments );
			} else {
				$roots = count( $comments );
			}
			$max_page = max( 1, (int) ceil( $roots / $per_page ) );

			$page = (int) get_query_var( 'cpage' );
			if ( $page < 1 ) {
				// "Newest page first" only applies to oldest-first lists and only when
				// the site pages its comments; a newest-first list starts on page 1.
				$last = get_option( 'page_comments' ) && 'newest' === get_option( 'default_comments_page' ) && ! $reverse;
				$page = $last ? $max_page : 1;
			}
			$page = min( $page, $max_page );
		}

		$this->ctx = array(
			'settings' => $settings,
			'post'     => $post,
		);

		echo '<ol class="imagint-comments__list">';

		wp_list_comments(
			array(
				'style'             => 'ol',
				'callback'          => array( $this, 'render_comment' ),
				'type'              => 'all',
				'avatar_size'       => 'yes' === $settings['show_avatar'] ? $this->avatar_pixels( $settings ) : 0,
				'short_ping'        => true,
				'per_page'          => $per_page > 0 ? $per_page : 0,
				'page'              => $per_page > 0 ? $page : 1,
				// The list is already in the right order. Not reverse_top_level: WordPress
				// numbers pages from the oldest and only flips each page, so page 1 of a
				// newest-first list would hold the oldest comments.
				'reverse_top_level' => false,
				// Replies still read oldest to newest under their comment.
				'reverse_children'  => $reverse,
				'reply_text'        => $settings['reply_text'],
			),
			$comments
		);

		echo '</ol>';

		if ( $max_page > 1 ) {
			$this->render_pagination( $post, $page, $max_page );
		}

		$this->ctx = array();
	}

	/** Avatar size in pixels, for the picture WordPress/Gravatar sends. */
	private function avatar_pixels( array $settings ) {
		$size = isset( $settings['avatar_size']['size'] ) ? (int) $settings['avatar_size']['size'] : 48;
		// Ask for twice the size so the picture stays sharp on high-density screens.
		return max( 24, min( 240, $size * 2 ) );
	}

	/**
	 * One comment. Called by wp_list_comments() once per comment. It must NOT
	 * print the closing </li>; WordPress does that.
	 *
	 * @param WP_Comment $comment Comment.
	 * @param array      $args    wp_list_comments() arguments.
	 * @param int        $depth   Reply depth.
	 */
	public function render_comment( $comment, $args, $depth ) {
		$settings = isset( $this->ctx['settings'] ) ? $this->ctx['settings'] : array();
		$post     = isset( $this->ctx['post'] ) ? $this->ctx['post'] : null;
		$id       = (int) $comment->comment_ID;

		$is_author = $post && (int) $comment->user_id > 0 && (int) $comment->user_id === (int) $post->post_author;

		echo '<li ';
		comment_class( ! empty( $args['has_children'] ) ? 'imagint-comment parent' : 'imagint-comment', $comment );
		echo ' id="comment-' . $id . '">';

		echo '<article id="div-comment-' . $id . '" class="imagint-comment__body">';

		if ( ! empty( $args['avatar_size'] ) && 'yes' === ( isset( $settings['show_avatar'] ) ? $settings['show_avatar'] : '' ) ) {
			$avatar = get_avatar( $comment, (int) $args['avatar_size'], '', '', array( 'loading' => 'lazy' ) );
			if ( $avatar ) {
				echo '<div class="imagint-comment__avatar">' . $avatar . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_avatar() returns escaped markup.
			}
		}

		echo '<div class="imagint-comment__main">';
		echo '<header class="imagint-comment__meta">';

		echo '<span class="imagint-comment__author">' . get_comment_author_link( $comment ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core, escaped.

		if ( $is_author && 'yes' === ( isset( $settings['show_author_badge'] ) ? $settings['show_author_badge'] : '' ) && ! empty( $settings['author_badge_text'] ) ) {
			echo ' <span class="imagint-comment__badge">' . esc_html( $settings['author_badge_text'] ) . '</span>';
		}
		echo '</span>';

		if ( 'yes' === ( isset( $settings['show_date'] ) ? $settings['show_date'] : '' ) ) {
			echo '<a class="imagint-comment__date" href="' . esc_url( get_comment_link( $comment, $args ) ) . '">';
			echo '<time datetime="' . esc_attr( get_comment_date( 'c', $comment ) ) . '">' . esc_html( $this->comment_date_text( $comment, isset( $settings['date_format'] ) ? $settings['date_format'] : 'date' ) ) . '</time>';
			echo '</a>';
		}

		echo '</header>';

		if ( '0' === (string) $comment->comment_approved ) {
			echo '<p class="imagint-comment__moderation">' . esc_html__( 'Your comment is awaiting moderation.', 'elementor-addon' ) . '</p>';
		}

		echo '<div class="imagint-comment__content">';
		comment_text( $comment );
		echo '</div>';

		$reply = '';
		if ( 'yes' === ( isset( $settings['show_reply'] ) ? $settings['show_reply'] : '' ) ) {
			$reply = get_comment_reply_link(
				array_merge(
					$args,
					array(
						'add_below' => 'div-comment',
						'depth'     => $depth,
						'max_depth' => $args['max_depth'],
						'before'    => '',
						'after'     => '',
					)
				),
				$comment
			);
		}

		$edit = '';
		if ( current_user_can( 'edit_comment', $id ) ) {
			$link = get_edit_comment_link( $comment );
			if ( $link ) {
				$edit = '<a href="' . esc_url( $link ) . '">' . esc_html__( 'Edit', 'elementor-addon' ) . '</a>';
			}
		}

		if ( $reply || $edit ) {
			echo '<footer class="imagint-comment__actions">';
			if ( $reply ) {
				echo '<span class="imagint-comment__reply">' . $reply . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core, escaped.
			}
			if ( $edit ) {
				echo '<span class="imagint-comment__edit">' . $edit . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above with esc_url / esc_html.
			}
			echo '</footer>';
		}

		echo '</div></article>';
		// No closing </li>: wp_list_comments() adds it (and the nested replies).
	}

	/** The date text of one comment, in the chosen style. */
	private function comment_date_text( $comment, $style ) {
		if ( 'relative' === $style ) {
			$stamp = strtotime( $comment->comment_date_gmt . ' UTC' );
			if ( $stamp ) {
				/* translators: %s: time since the comment, e.g. "2 days" */
				return sprintf( __( '%s ago', 'elementor-addon' ), human_time_diff( $stamp, time() ) );
			}
		}

		$format = get_option( 'date_format' );
		if ( 'datetime' === $style ) {
			/* translators: 1: date, 2: time */
			return sprintf( __( '%1$s at %2$s', 'elementor-addon' ), get_comment_date( $format, $comment ), mysql2date( get_option( 'time_format' ), $comment->comment_date ) );
		}

		return get_comment_date( $format, $comment );
	}

	/**
	 * The comment form, using WordPress' comment_form().
	 *
	 * @param WP_Post $post     Post.
	 * @param array   $settings Widget settings.
	 */
	private function render_form( $post, array $settings ) {
		$hide_site    = 'yes' === $settings['hide_website'];
		$hide_cookies = 'yes' === $settings['hide_cookies'];

		$fields = function ( $fields ) use ( $hide_site, $hide_cookies ) {
			if ( $hide_site ) {
				unset( $fields['url'] );
			}
			if ( $hide_cookies ) {
				unset( $fields['cookies'] );
			}
			return $fields;
		};

		add_filter( 'comment_form_default_fields', $fields );

		$title = trim( (string) $settings['form_title'] );
		$reply = trim( (string) $settings['form_reply_title'] );
		$label = trim( (string) $settings['submit_label'] );

		comment_form(
			array(
				'title_reply'        => esc_html( '' !== $title ? $title : __( 'Leave a Comment', 'elementor-addon' ) ),
				'title_reply_to'     => '' !== $reply ? $reply : __( 'Leave a Reply to %s', 'elementor-addon' ),
				'title_reply_before' => '<h3 id="reply-title" class="comment-reply-title imagint-comments__form-title">',
				'title_reply_after'  => '</h3>',
				'label_submit'       => '' !== $label ? $label : __( 'Post Comment', 'elementor-addon' ),
				'class_submit'       => 'submit imagint-comments__submit',
				'class_form'         => 'comment-form imagint-comments__form',
			),
			$post->ID
		);

		remove_filter( 'comment_form_default_fields', $fields );
	}

	/**
	 * Page numbers under the list. Built here (not with paginate_comments_links())
	 * because that function reads WordPress' main query, which is not always the
	 * post this widget shows.
	 *
	 * @param WP_Post $post     Post.
	 * @param int     $current  Current page.
	 * @param int     $total    Number of pages.
	 */
	private function render_pagination( $post, $current, $total ) {
		global $wp_rewrite;

		$permalink = get_permalink( $post );
		if ( ! $permalink ) {
			return;
		}

		if ( get_option( 'permalink_structure' ) && is_object( $wp_rewrite ) ) {
			$base = user_trailingslashit( trailingslashit( $permalink ) . $wp_rewrite->comments_pagination_base . '-%#%', 'commentpaged' );
		} else {
			$base = $permalink . ( false === strpos( $permalink, '?' ) ? '?' : '&' ) . 'cpage=%#%';
		}

		$links = paginate_links(
			array(
				'base'         => $base,
				'format'       => '',
				'total'        => $total,
				'current'      => $current,
				'add_fragment' => '#comments',
				'prev_text'    => __( '&laquo; Older', 'elementor-addon' ),
				'next_text'    => __( 'Newer &raquo;', 'elementor-addon' ),
			)
		);

		if ( $links ) {
			echo '<nav class="imagint-comments__pagination" aria-label="' . esc_attr__( 'Comment pages', 'elementor-addon' ) . '">' . $links . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links() escapes its own output.
		}
	}

	/**
	 * Three made-up comments (one a reply) so the design can be styled in the
	 * editor before the post has any real comment. Visitors never see them.
	 *
	 * @param array $settings Widget settings.
	 */
	private function render_sample_comments( array $settings ) {
		$first  = array(
			'name' => __( 'Alex Morgan', 'elementor-addon' ),
			'when' => __( '2 days ago', 'elementor-addon' ),
			'text' => __( 'Great article, thank you for sharing. This really helped me understand the topic.', 'elementor-addon' ),
		);
		$reply  = array(
			'name'   => __( 'Post Author', 'elementor-addon' ),
			'when'   => __( '1 day ago', 'elementor-addon' ),
			'text'   => __( 'Thanks Alex! Glad it was useful.', 'elementor-addon' ),
			'author' => true,
		);
		$second = array(
			'name' => __( 'Sam Lee', 'elementor-addon' ),
			'when' => __( '5 hours ago', 'elementor-addon' ),
			'text' => __( 'Could you write a follow-up about the next steps?', 'elementor-addon' ),
		);

		// Each sample is already escaped by sample_article().
		echo '<ol class="imagint-comments__list">';
		echo '<li class="comment imagint-comment parent">' . $this->sample_article( $first, $settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<ol class="children"><li class="comment imagint-comment">' . $this->sample_article( $reply, $settings ) . '</li></ol>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</li>';
		echo '<li class="comment imagint-comment">' . $this->sample_article( $second, $settings ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</ol>';
	}

	/**
	 * Markup of one made-up comment (same classes as a real one).
	 *
	 * @param array $sample   name, when, text, optional author flag.
	 * @param array $settings Widget settings.
	 * @return string Escaped HTML.
	 */
	private function sample_article( array $sample, array $settings ) {
		$html = '<article class="imagint-comment__body">';

		if ( 'yes' === $settings['show_avatar'] ) {
			$initial = function_exists( 'mb_substr' ) ? mb_substr( $sample['name'], 0, 1 ) : substr( $sample['name'], 0, 1 );
			$html   .= '<div class="imagint-comment__avatar"><span class="imagint-comment__avatar-placeholder" aria-hidden="true">' . esc_html( $initial ) . '</span></div>';
		}

		$html .= '<div class="imagint-comment__main"><header class="imagint-comment__meta">';
		$html .= '<span class="imagint-comment__author"><a>' . esc_html( $sample['name'] ) . '</a>';
		if ( ! empty( $sample['author'] ) && 'yes' === $settings['show_author_badge'] && '' !== trim( (string) $settings['author_badge_text'] ) ) {
			$html .= ' <span class="imagint-comment__badge">' . esc_html( $settings['author_badge_text'] ) . '</span>';
		}
		$html .= '</span>';

		if ( 'yes' === $settings['show_date'] ) {
			$html .= '<span class="imagint-comment__date"><a>' . esc_html( $sample['when'] ) . '</a></span>';
		}

		$html .= '</header><div class="imagint-comment__content"><p>' . esc_html( $sample['text'] ) . '</p></div>';

		if ( 'yes' === $settings['show_reply'] ) {
			$html .= '<footer class="imagint-comment__actions"><span class="imagint-comment__reply"><a>' . esc_html( $settings['reply_text'] ) . '</a></span></footer>';
		}

		return $html . '</div></article>';
	}
}
