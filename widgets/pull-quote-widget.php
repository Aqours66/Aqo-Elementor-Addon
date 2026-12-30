<?php
/**
 * Pull Quote / Blockquote Widget
 *
 * A quotation set apart from the text around it: a left (or right) bar, a centered quote with a
 * big mark, a card, or a large display quote between two rules. It has an optional quote mark
 * (a typographic glyph or any icon), and an optional author with a photo, a name that can be a
 * link, and a role or source line.
 *
 * The markup is a real <figure> with a <blockquote> and a <figcaption>, and the author name is
 * wrapped in <cite>, so search engines and screen readers see a quotation. The "Source URL"
 * goes into the blockquote's cite attribute.
 *
 * Pure CSS, no script.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Pull_Quote_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_pull_quote';
	}

	public function get_title() {
		return __( 'Pull Quote', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-blockquote';
	}

	public function get_keywords() {
		return array( 'quote', 'pull quote', 'blockquote', 'citation', 'cite', 'testimonial', 'review', 'saying', 'text' );
	}

	public function get_style_depends(): array {
		return array( 'pull-quote-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Quote ---------------- */
		$this->start_controls_section(
			'section_quote',
			array(
				'label' => __( 'Quote', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'quote',
			array(
				'label'       => __( 'Quote', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'default'     => __( 'Design is not just what it looks like and feels like. Design is how it works.', 'elementor-addon' ),
				'placeholder' => __( 'Type the quote, without the quotation marks', 'elementor-addon' ),
				'description' => __( 'Do not type the quotation marks, the quote mark below adds them. A few basic tags are allowed: em, strong, mark, a and br.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'source_url',
			array(
				'label'       => __( 'Source URL', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'description' => __( 'Optional. Where the quote comes from. It is added to the quote for search engines and is not shown.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Author ---------------- */
		$this->start_controls_section(
			'section_author',
			array(
				'label' => __( 'Author', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_author',
			array(
				'label'        => __( 'Show The Author', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'author_name',
			array(
				'label'       => __( 'Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Steve Jobs', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'show_author' => 'yes' ),
			)
		);

		$this->add_control(
			'author_role',
			array(
				'label'       => __( 'Role Or Source', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Co-founder, Apple', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'show_author' => 'yes' ),
			)
		);

		$this->add_control(
			'author_link',
			array(
				'label'       => __( 'Link The Name', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'show_author' => 'yes' ),
			)
		);

		$this->add_control(
			'author_image',
			array(
				'label'     => __( 'Photo', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'show_author' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'author_image',
				'default'   => 'thumbnail',
				'exclude'   => array( 'custom' ),
				'condition' => array(
					'show_author'         => 'yes',
					'author_image[url]!'  => '',
				),
			)
		);

		$this->add_control(
			'author_position',
			array(
				'label'     => __( 'Author Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'below',
				'options'   => array(
					'below' => __( 'Below the quote', 'elementor-addon' ),
					'above' => __( 'Above the quote', 'elementor-addon' ),
				),
				'separator' => 'before',
				'condition' => array( 'show_author' => 'yes' ),
			)
		);

		$this->add_control(
			'dash',
			array(
				'label'        => __( 'Dash Before The Name', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'show_author' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Look ---------------- */
		$this->start_controls_section(
			'section_look',
			array(
				'label' => __( 'Look', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'look',
			array(
				'label'   => __( 'Style', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bar',
				'options' => array(
					'bar'      => __( 'Bar at the side', 'elementor-addon' ),
					'centered' => __( 'Centered with a big mark', 'elementor-addon' ),
					'card'     => __( 'Card', 'elementor-addon' ),
					'display'  => __( 'Large, between two lines', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'bar_side',
			array(
				'label'     => __( 'Bar Side', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'left',
				'options'   => array(
					'left'  => __( 'Left', 'elementor-addon' ),
					'right' => __( 'Right', 'elementor-addon' ),
				),
				'condition' => array( 'look' => 'bar' ),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'elementor-addon' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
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
				'selectors_dictionary' => array(
					'left'   => 'text-align: left; margin-left: 0; margin-right: auto;',
					'center' => 'text-align: center; margin-left: auto; margin-right: auto;',
					'right'  => 'text-align: right; margin-left: auto; margin-right: 0;',
				),
				'selectors'            => array(
					'{{WRAPPER}} .imagint-pquote' => '{{VALUE}}',
				),
			)
		);

		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Maximum Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 200, 'max' => 1400 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
					'vw' => array( 'min' => 20, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote' => 'max-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'mark_type',
			array(
				'label'     => __( 'Quote Mark', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'glyph',
				'options'   => array(
					'none'  => __( 'None', 'elementor-addon' ),
					'glyph' => __( 'Typographic mark (“)', 'elementor-addon' ),
					'icon'  => __( 'An icon', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'mark_icon',
			array(
				'label'     => __( 'Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-quote-left',
					'library' => 'fa-solid',
				),
				'condition' => array( 'mark_type' => 'icon' ),
			)
		);

		$this->add_control(
			'mark_position',
			array(
				'label'     => __( 'Mark Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'above',
				'options'   => array(
					'above'  => __( 'Above the quote', 'elementor-addon' ),
					'behind' => __( 'Behind the quote, faint', 'elementor-addon' ),
				),
				'condition' => array( 'mark_type!' => 'none' ),
			)
		);

		$this->add_control(
			'quote_tag',
			array(
				'label'     => __( 'Quote HTML Tag', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'p',
				'options'   => array(
					'p'    => 'p',
					'div'  => 'div',
					'h2'   => 'h2',
					'h3'   => 'h3',
					'h4'   => 'h4',
					'span' => 'span',
				),
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Quote ---------------- */
		$this->start_controls_section(
			'section_style_quote',
			array(
				'label' => __( 'Quote', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'quote_typography',
				'selector' => '{{WRAPPER}} .imagint-pquote .imagint-pquote__text',
			)
		);

		$this->add_control(
			'quote_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pquote .imagint-pquote__text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'accent_color',
			array(
				'label'       => __( 'Accent Color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'The bar, the two lines and the quote mark.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .imagint-pquote' => '--imagint-pquote-accent: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'bar_width',
			array(
				'label'      => __( 'Bar / Line Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 20 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote' => '--imagint-pquote-rule: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'look' => array( 'bar', 'display' ) ),
			)
		);

		$this->add_responsive_control(
			'bar_gap',
			array(
				'label'      => __( 'Space Beside The Bar', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 80 ),
					'em' => array( 'min' => 0, 'max' => 5, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote' => '--imagint-pquote-bar-gap: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'look' => 'bar' ),
			)
		);

		$this->add_responsive_control(
			'author_gap',
			array(
				'label'      => __( 'Space Between Quote And Author', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 80 ),
					'em' => array( 'min' => 0, 'max' => 5, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote' => '--imagint-pquote-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Quote mark ---------------- */
		$this->start_controls_section(
			'section_style_mark',
			array(
				'label'     => __( 'Quote Mark', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'mark_type!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'mark_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 16, 'max' => 300 ),
					'em' => array( 'min' => 1, 'max' => 12, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote .imagint-pquote__mark' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'mark_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pquote .imagint-pquote__mark' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'mark_opacity',
			array(
				'label'     => __( 'Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.05, 'max' => 1, 'step' => 0.05 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-pquote .imagint-pquote__mark' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->add_responsive_control(
			'mark_gap',
			array(
				'label'      => __( 'Space Under The Mark', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => -60, 'max' => 80 ),
					'em' => array( 'min' => -3, 'max' => 5, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote .imagint-pquote__mark' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'mark_position' => 'above' ),
			)
		);

		$this->add_responsive_control(
			'mark_y',
			array(
				'label'      => __( 'Move Up Or Down', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => -150, 'max' => 150 ),
					'em' => array( 'min' => -5, 'max' => 5, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote .imagint-pquote__mark' => 'transform: translateY({{SIZE}}{{UNIT}});',
				),
				'condition'  => array( 'mark_position' => 'behind' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Author ---------------- */
		$this->start_controls_section(
			'section_style_author',
			array(
				'label'     => __( 'Author', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_author' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'name_typography',
				'label'    => __( 'Name Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-pquote__name',
			)
		);

		$this->add_control(
			'name_color',
			array(
				'label'     => __( 'Name Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pquote__name, {{WRAPPER}} .imagint-pquote__name a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'name_color_hover',
			array(
				'label'     => __( 'Name Link Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pquote__name a:hover, {{WRAPPER}} .imagint-pquote__name a:focus' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'role_typography',
				'label'     => __( 'Role Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .imagint-pquote__role',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'role_color',
			array(
				'label'     => __( 'Role Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pquote__role' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'photo_size',
			array(
				'label'      => __( 'Photo Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 160 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote__photo' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
				'separator'  => 'before',
			)
		);

		$this->add_control(
			'photo_radius',
			array(
				'label'      => __( 'Photo Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote__photo' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'photo_gap',
			array(
				'label'      => __( 'Space Beside The Photo', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pquote__by' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Box ---------------- */
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'box_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} figure.imagint-pquote' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} figure.imagint-pquote',
			)
		);

		$this->add_control(
			'box_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} figure.imagint-pquote' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} figure.imagint-pquote',
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} figure.imagint-pquote' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Inline HTML allowed inside the quote.
	 *
	 * @return array
	 */
	private static function allowed_inline_html() {
		return array(
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
				'title'  => true,
			),
			'br'     => array(),
			'em'     => array(),
			'i'      => array(),
			'strong' => array(),
			'b'      => array(),
			'mark'   => array(),
			'span'   => array( 'class' => true ),
			'sup'    => array(),
			'sub'    => array(),
		);
	}

	/**
	 * Link attributes as a string, from an Elementor URL control value.
	 *
	 * @param array $link URL control value.
	 * @return string Empty when there is no URL.
	 */
	private static function link_attributes( $link ) {
		if ( empty( $link ) || empty( $link['url'] ) ) {
			return '';
		}

		$attrs = ' href="' . esc_url( $link['url'] ) . '"';

		$rel = array();
		if ( ! empty( $link['is_external'] ) ) {
			$attrs .= ' target="_blank"';
			$rel[]  = 'noopener';
		}
		if ( ! empty( $link['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}
		if ( ! empty( $rel ) ) {
			$attrs .= ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
		}

		return $attrs;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$quote = isset( $settings['quote'] ) ? trim( (string) $settings['quote'] ) : '';
		if ( '' === $quote ) {
			return;
		}

		$look       = isset( $settings['look'] ) && in_array( $settings['look'], array( 'bar', 'centered', 'card', 'display' ), true ) ? $settings['look'] : 'bar';
		$mark_type  = isset( $settings['mark_type'] ) && in_array( $settings['mark_type'], array( 'none', 'glyph', 'icon' ), true ) ? $settings['mark_type'] : 'glyph';
		$mark_pos   = isset( $settings['mark_position'] ) && 'behind' === $settings['mark_position'] ? 'behind' : 'above';
		$bar_side   = isset( $settings['bar_side'] ) && 'right' === $settings['bar_side'] ? 'right' : 'left';
		$show_by    = isset( $settings['show_author'] ) && 'yes' === $settings['show_author'];
		$by_pos     = isset( $settings['author_position'] ) && 'above' === $settings['author_position'] ? 'above' : 'below';
		$dash       = isset( $settings['dash'] ) && 'yes' === $settings['dash'];
		$tag        = isset( $settings['quote_tag'] ) && in_array( $settings['quote_tag'], array( 'p', 'div', 'h2', 'h3', 'h4', 'span' ), true ) ? $settings['quote_tag'] : 'p';

		$name = $show_by && isset( $settings['author_name'] ) ? trim( (string) $settings['author_name'] ) : '';
		$role = $show_by && isset( $settings['author_role'] ) ? trim( (string) $settings['author_role'] ) : '';

		$photo_url = '';
		$photo_alt = '';
		if ( $show_by && ! empty( $settings['author_image']['url'] ) ) {
			$photo_url = Group_Control_Image_Size::get_attachment_image_src( $settings['author_image']['id'], 'author_image', $settings );
			if ( ! $photo_url ) {
				$photo_url = $settings['author_image']['url'];
			}
			// The name is printed next to the photo, so the photo only needs its own alt text (often empty).
			$photo_alt = $this->get_image_alt( $settings['author_image'] );
		}

		$has_author = $show_by && ( '' !== $name || '' !== $role || '' !== $photo_url );

		$classes = 'imagint-pquote imagint-pquote--' . $look . ' imagint-pquote--mark-' . $mark_pos . ' imagint-pquote--author-' . $by_pos;
		if ( 'bar' === $look ) {
			$classes .= ' imagint-pquote--bar-' . $bar_side;
		}
		if ( 'none' === $mark_type ) {
			$classes .= ' imagint-pquote--no-mark';
		}

		// The quote text: a few inline tags are allowed, line breaks are kept.
		$text = nl2br( wp_kses( $quote, self::allowed_inline_html() ) );

		$cite_attr = '';
		if ( ! empty( $settings['source_url']['url'] ) ) {
			$cite_attr = ' cite="' . esc_url( $settings['source_url']['url'] ) . '"';
		}

		echo '<figure class="' . esc_attr( $classes ) . '">';

		/* ---- Quote mark (decorative) ---- */
		if ( 'glyph' === $mark_type ) {
			echo '<div class="imagint-pquote__mark imagint-pquote__mark--glyph" aria-hidden="true">&ldquo;</div>';
		} elseif ( 'icon' === $mark_type && ! empty( $settings['mark_icon']['value'] ) ) {
			echo '<div class="imagint-pquote__mark imagint-pquote__mark--icon" aria-hidden="true">';
			Icons_Manager::render_icon( $settings['mark_icon'], array( 'aria-hidden' => 'true' ) );
			echo '</div>';
		}

		/* ---- The quote ---- */
		echo '<blockquote class="imagint-pquote__quote"' . $cite_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<' . $tag . ' class="imagint-pquote__text">' . $text . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</blockquote>';

		/* ---- The author ---- */
		if ( $has_author ) {
			echo '<figcaption class="imagint-pquote__author"><span class="imagint-pquote__by">';

			if ( '' !== $photo_url ) {
				echo '<img class="imagint-pquote__photo" src="' . esc_url( $photo_url ) . '" alt="' . esc_attr( $photo_alt ) . '" loading="lazy" decoding="async">';
			}

			if ( '' !== $name || '' !== $role ) {
				echo '<span class="imagint-pquote__who">';

				if ( '' !== $name ) {
					$link_attrs = self::link_attributes( isset( $settings['author_link'] ) ? $settings['author_link'] : array() );
					$name_html  = esc_html( $name );
					if ( '' !== $link_attrs ) {
						$name_html = '<a' . $link_attrs . '>' . $name_html . '</a>';
					}
					echo '<cite class="imagint-pquote__name' . ( $dash ? ' imagint-pquote__name--dash' : '' ) . '">' . $name_html . '</cite>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}

				if ( '' !== $role ) {
					echo '<span class="imagint-pquote__role">' . esc_html( $role ) . '</span>';
				}

				echo '</span>';
			}

			echo '</span></figcaption>';
		}

		echo '</figure>';
	}
}
