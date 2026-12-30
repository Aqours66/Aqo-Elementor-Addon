<?php
/**
 * Table of Contents Widget
 *
 * Builds a list of links from the headings of the post content (or the whole
 * page, or any element) in the visitor's browser, so it also works with
 * Elementor templates, dynamic content and other widgets. Headings without an
 * id get one automatically.
 *
 *  - Sticky: follows the visitor while the article scrolls (per device).
 *  - Scroll-spy: highlights the section that is being read.
 *  - Collapsible: folds into a title bar on mobile (or on every screen size).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Table_Of_Contents_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_toc';
	}

	public function get_title() {
		return __( 'Table of Contents', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-table-of-contents';
	}

	public function get_keywords() {
		return array( 'table', 'contents', 'toc', 'headings', 'index', 'outline', 'anchor', 'jump', 'sticky', 'article', 'post' );
	}

	public function get_script_depends(): array {
		return array( 'toc-script' );
	}

	public function get_style_depends(): array {
		return array( 'toc-style' );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Table of Contents', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Table of Contents', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Find headings in', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'content',
				'options' => array(
					'content'  => __( 'Post content (whole page if none)', 'elementor-addon' ),
					'page'     => __( 'Whole page', 'elementor-addon' ),
					'selector' => __( 'A CSS selector', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'selector',
			array(
				'label'       => __( 'CSS selector', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '.entry-content',
				'description' => __( 'The first matching element is searched. A wrong selector falls back to the whole page.', 'elementor-addon' ),
				'condition'   => array( 'source' => 'selector' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'levels',
			array(
				'label'       => __( 'Heading levels', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'h2', 'h3' ),
				'options'     => array(
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'h6' => 'H6',
				),
			)
		);

		$this->add_control(
			'exclude',
			array(
				'label'       => __( 'Skip headings matching', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '.no-toc, .related-posts h2',
				'description' => __( 'CSS selector. Headings inside it, or matching it, are left out. You can also add the class "imagint-toc-skip" to any heading.', 'elementor-addon' ),
				'label_block' => true,
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'list_style',
			array(
				'label'   => __( 'List style', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'    => __( 'None', 'elementor-addon' ),
					'bullets' => __( 'Bullets', 'elementor-addon' ),
					'numbers' => __( 'Numbers (1, 2, 3)', 'elementor-addon' ),
					'nested'  => __( 'Nested numbers (1, 1.1, 1.2)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'nested',
			array(
				'label'        => __( 'Indent sub-headings', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Off: one flat list. Nested numbers need this on.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'min_headings',
			array(
				'label'       => __( 'Hide when fewer headings than', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 2,
				'min'         => 1,
				'max'         => 20,
				'description' => __( 'The whole widget disappears on pages that do not have enough headings. In the editor it always shows.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: behavior ---------------- */
		$this->start_controls_section(
			'section_behavior',
			array(
				'label' => __( 'Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'scroll_offset',
			array(
				'label'       => __( 'Scroll offset (px)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 100,
				'min'         => 0,
				'max'         => 500,
				'description' => __( 'Space left above a heading after a click, so a sticky header does not cover it. The WordPress admin bar is added for you.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'smooth',
			array(
				'label'        => __( 'Smooth scrolling', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Visitors who prefer reduced motion always get an instant jump.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'scrollspy',
			array(
				'label'        => __( 'Highlight the section being read', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'update_hash',
			array(
				'label'        => __( 'Update the URL after a click', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Adds #heading-id to the address so the section can be shared.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: sticky & collapse ---------------- */
		$this->start_controls_section(
			'section_sticky',
			array(
				'label' => __( 'Sticky & Collapse', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'toc_sticky',
			array(
				'label'         => __( 'Position', 'elementor-addon' ),
				'type'          => Controls_Manager::SELECT,
				'default'       => 'sticky',
				'tablet_default' => 'sticky',
				'mobile_default' => 'static',
				'options'       => array(
					'sticky' => __( 'Sticky (stays on screen)', 'elementor-addon' ),
					'static' => __( 'Normal (scrolls away)', 'elementor-addon' ),
				),
				'description'   => __( 'Sticky works inside its parent container: put the widget in a sidebar column that is as tall as the article, and make sure no parent has "Overflow: hidden".', 'elementor-addon' ),
				'selectors'     => array(
					'{{WRAPPER}}' => 'position: {{VALUE}}; height: fit-content;',
				),
			)
		);

		$this->add_responsive_control(
			'toc_sticky_top',
			array(
				'label'      => __( 'Distance from top', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 400 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 100 ),
				'selectors'  => array(
					'{{WRAPPER}}' => '--imagint-toc-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'limit_height',
			array(
				'label'        => __( 'Scroll inside when taller than the screen', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'A long list gets its own scrollbar instead of running off the screen. The active entry is kept in view.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'collapse_on',
			array(
				'label'     => __( 'Collapsible', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'mobile',
				'separator' => 'before',
				'options'   => array(
					'mobile' => __( 'On mobile only', 'elementor-addon' ),
					'all'    => __( 'On every screen size', 'elementor-addon' ),
					'never'  => __( 'Never', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'collapse_bp',
			array(
				'label'       => __( 'Mobile means up to (px)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 767,
				'min'         => 320,
				'max'         => 1920,
				'description' => __( '767 matches the Elementor mobile breakpoint. Use 1024 to include tablets.', 'elementor-addon' ),
				'condition'   => array( 'collapse_on' => 'mobile' ),
			)
		);

		$this->add_control(
			'start_collapsed',
			array(
				'label'        => __( 'Start collapsed', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'collapse_on!' => 'never' ),
			)
		);

		$this->add_control(
			'close_on_click',
			array(
				'label'        => __( 'Collapse again after choosing a link', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'collapse_on!' => 'never' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: box ---------------- */
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'box_background',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .imagint-toc',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .imagint-toc',
			)
		);

		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Border radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-toc' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .imagint-toc',
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-toc' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: title ---------------- */
		$this->start_controls_section(
			'section_style_title',
			array(
				'label' => __( 'Title', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-toc__title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .imagint-toc__title',
			)
		);

		$this->add_responsive_control(
			'title_gap',
			array(
				'label'      => __( 'Space below title', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-toc__list' => 'padding-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: links ---------------- */
		$this->start_controls_section(
			'section_style_links',
			array(
				'label' => __( 'Links', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'link_typography',
				'selector' => '{{WRAPPER}} .imagint-toc__link',
			)
		);

		$this->start_controls_tabs( 'link_tabs' );

		$this->start_controls_tab(
			'link_tab_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-toc .imagint-toc__link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'link_tab_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'link_color_hover',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-toc .imagint-toc__link:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'link_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-toc .imagint-toc__link:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'link_tab_active',
			array( 'label' => __( 'Active', 'elementor-addon' ) )
		);

		$this->add_control(
			'link_color_active',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-toc .imagint-toc__item.is-active > .imagint-toc__link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'link_bg_active',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-toc .imagint-toc__item.is-active > .imagint-toc__link' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'indicator_color',
			array(
				'label'     => __( 'Indicator line color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-toc' => '--toc-accent: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'indicator_width',
			array(
				'label'      => __( 'Indicator line width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-toc' => '--toc-ind-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'marker_color',
			array(
				'label'     => __( 'Bullet / number color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-toc' => '--toc-marker: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'link_gap',
			array(
				'label'      => __( 'Link spacing', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-toc' => '--toc-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'link_indent',
			array(
				'label'      => __( 'Sub-heading indent', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-toc' => '--toc-indent: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'link_radius',
			array(
				'label'      => __( 'Link corner radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-toc .imagint-toc__link' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: toggle ---------------- */
		$this->start_controls_section(
			'section_style_toggle',
			array(
				'label'     => __( 'Collapse Arrow', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'collapse_on!' => 'never' ),
			)
		);

		$this->add_control(
			'toggle_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-toc' => '--toc-toggle: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'toggle_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 6, 'max' => 30 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-toc' => '--toc-chev: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	private function is_editing() {
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$title = isset( $s['title'] ) ? trim( wp_strip_all_tags( $s['title'] ) ) : '';

		$source = isset( $s['source'] ) && in_array( $s['source'], array( 'content', 'page', 'selector' ), true ) ? $s['source'] : 'content';
		$select = 'selector' === $source && isset( $s['selector'] ) ? sanitize_text_field( $s['selector'] ) : '';

		$levels = array();
		if ( ! empty( $s['levels'] ) && is_array( $s['levels'] ) ) {
			foreach ( $s['levels'] as $level ) {
				if ( is_string( $level ) && preg_match( '/^h[1-6]$/', $level ) ) {
					$levels[] = $level;
				}
			}
		}
		if ( empty( $levels ) ) {
			$levels = array( 'h2', 'h3' );
		}
		$levels = array_values( array_unique( $levels ) );

		$exclude = isset( $s['exclude'] ) ? sanitize_text_field( $s['exclude'] ) : '';

		$list_style = isset( $s['list_style'] ) && in_array( $s['list_style'], array( 'none', 'bullets', 'numbers', 'nested' ), true ) ? $s['list_style'] : 'none';
		$ordered    = in_array( $list_style, array( 'numbers', 'nested' ), true );
		$nested     = ! isset( $s['nested'] ) || 'yes' === $s['nested'];

		$min    = isset( $s['min_headings'] ) && '' !== $s['min_headings'] ? max( 1, min( 20, (int) $s['min_headings'] ) ) : 2;
		$offset = isset( $s['scroll_offset'] ) && '' !== $s['scroll_offset'] ? max( 0, min( 500, (int) $s['scroll_offset'] ) ) : 100;

		$smooth = ! isset( $s['smooth'] ) || 'yes' === $s['smooth'];
		$spy    = ! isset( $s['scrollspy'] ) || 'yes' === $s['scrollspy'];
		$hash   = ! isset( $s['update_hash'] ) || 'yes' === $s['update_hash'];

		$collapse = isset( $s['collapse_on'] ) && in_array( $s['collapse_on'], array( 'mobile', 'all', 'never' ), true ) ? $s['collapse_on'] : 'mobile';
		$bp       = isset( $s['collapse_bp'] ) && '' !== $s['collapse_bp'] ? max( 320, min( 1920, (int) $s['collapse_bp'] ) ) : 767;
		$start    = ! isset( $s['start_collapsed'] ) || 'yes' === $s['start_collapsed'];
		$close    = ! isset( $s['close_on_click'] ) || 'yes' === $s['close_on_click'];
		$limit    = ! isset( $s['limit_height'] ) || 'yes' === $s['limit_height'];

		$editing = $this->is_editing();
		$body_id = 'imagint-toc-body-' . $this->get_id();

		$classes = array( 'imagint-toc', 'imagint-toc--list-' . $list_style, 'is-pending' );
		if ( $limit ) {
			$classes[] = 'imagint-toc--limit';
		}
		if ( $editing ) {
			$classes[] = 'is-editor';
		}

		$yn = function ( $value ) {
			return $value ? 'yes' : 'no';
		};

		printf(
			'<nav class="%1$s" aria-label="%2$s" data-scope="%3$s" data-selector="%4$s" data-levels="%5$s" data-exclude="%6$s" data-nested="%7$s" data-ordered="%8$s" data-offset="%9$d" data-smooth="%10$s" data-spy="%11$s" data-hash="%12$s" data-min="%13$d" data-collapse="%14$s" data-bp="%15$d" data-start="%16$s" data-close="%17$s">',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( '' !== $title ? $title : __( 'Table of Contents', 'elementor-addon' ) ),
			esc_attr( $source ),
			esc_attr( $select ),
			esc_attr( implode( ',', $levels ) ),
			esc_attr( $exclude ),
			esc_attr( $yn( $nested ) ),
			esc_attr( $yn( $ordered ) ),
			$offset,
			esc_attr( $yn( $smooth ) ),
			esc_attr( $yn( $spy ) ),
			esc_attr( $yn( $hash ) ),
			$min,
			esc_attr( $collapse ),
			$bp,
			esc_attr( $yn( $start ) ),
			esc_attr( $yn( $close ) )
		);

		echo '<div class="imagint-toc__head">';
		echo '<span class="imagint-toc__title">' . esc_html( $title ) . '</span>';
		printf(
			'<button type="button" class="imagint-toc__toggle" aria-expanded="true" aria-controls="%1$s" hidden><span class="imagint-toc__chevron" aria-hidden="true"></span><span class="imagint-toc__sr">%2$s</span></button>',
			esc_attr( $body_id ),
			esc_html__( 'Show or hide the table of contents', 'elementor-addon' )
		);
		echo '</div>';

		echo '<div class="imagint-toc__body" id="' . esc_attr( $body_id ) . '"><div class="imagint-toc__inner">';

		$tag = $ordered ? 'ol' : 'ul';
		echo '<' . $tag . ' class="imagint-toc__list">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name.

		if ( $editing ) {
			// Sample entries so the widget can be styled before the page has headings.
			// The script swaps them for the real ones as soon as it finds some.
			$demo = array(
				array( __( 'Introduction', 'elementor-addon' ), true, array() ),
				array( __( 'Getting started', 'elementor-addon' ), false, array( __( 'Requirements', 'elementor-addon' ), __( 'Installation', 'elementor-addon' ) ) ),
				array( __( 'Next steps', 'elementor-addon' ), false, array() ),
			);
			foreach ( $demo as $row ) {
				echo '<li class="imagint-toc__item' . ( $row[1] ? ' is-active' : '' ) . '"><a class="imagint-toc__link" href="#">' . esc_html( $row[0] ) . '</a>';
				if ( $nested && ! empty( $row[2] ) ) {
					echo '<' . $tag . ' class="imagint-toc__list">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					foreach ( $row[2] as $sub ) {
						echo '<li class="imagint-toc__item"><a class="imagint-toc__link" href="#">' . esc_html( $sub ) . '</a></li>';
					}
					echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				echo '</li>';
			}
		}

		echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div></div>';
		echo '</nav>';
	}
}
