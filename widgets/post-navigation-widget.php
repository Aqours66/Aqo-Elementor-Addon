<?php
/**
 * Post Navigation Widget
 *
 * Previous / next post links for Single Post templates: label, title, featured
 * image and arrows, optionally limited to the same category (or any taxonomy),
 * with excluded terms and an optional "loop around" at the first / last post.
 * While you design a template it uses the preview post.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Post_Navigation_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	public function get_name() {
		return 'imagint_post_navigation';
	}

	public function get_title() {
		return __( 'Post Navigation', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-post-navigation';
	}

	public function get_keywords() {
		return array( 'post', 'navigation', 'previous', 'next', 'prev', 'adjacent', 'single', 'pagination' );
	}

	public function get_style_depends() {
		return array( 'post-dynamic-style', 'post-nav-style' );
	}

	/** Public taxonomies as slug => label. */
	private function taxonomy_options() {
		$options = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $slug => $tax ) {
			if ( 'post_format' === $slug ) {
				continue;
			}
			$options[ $slug ] = $tax->labels->singular_name;
		}
		return $options ? $options : array( 'category' => __( 'Category', 'elementor-addon' ) );
	}

	/** Registered image sizes as slug => label. */
	private function image_size_options() {
		$options = array();
		foreach ( get_intermediate_image_sizes() as $size ) {
			$options[ $size ] = ucwords( str_replace( array( '-', '_' ), ' ', $size ) );
		}
		$options['full'] = __( 'Full', 'elementor-addon' );
		return $options;
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */

		$this->start_controls_section(
			'section_nav',
			array(
				'label' => __( 'Navigation', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_label',
			array(
				'label'        => __( 'Show Label', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'prev_label',
			array(
				'label'     => __( 'Previous Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Previous', 'elementor-addon' ),
				'condition' => array( 'show_label' => 'yes' ),
			)
		);

		$this->add_control(
			'next_label',
			array(
				'label'     => __( 'Next Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Next', 'elementor-addon' ),
				'condition' => array( 'show_label' => 'yes' ),
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Show Post Title', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'title_words',
			array(
				'label'       => __( 'Shorten Title To (words)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( '0 or empty keeps the full title.', 'elementor-addon' ),
				'condition'   => array( 'show_title' => 'yes' ),
			)
		);

		$this->add_control(
			'show_image',
			array(
				'label'        => __( 'Show Featured Image', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Image Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'thumbnail',
				'options'   => $this->image_size_options(),
				'condition' => array( 'show_image' => 'yes' ),
			)
		);

		$this->add_control(
			'show_arrows',
			array(
				'label'        => __( 'Show Arrows', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'prev_icon',
			array(
				'label'       => __( 'Previous Arrow Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty for the default arrow.', 'elementor-addon' ),
				'condition'   => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'next_icon',
			array(
				'label'       => __( 'Next Arrow Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty for the default arrow.', 'elementor-addon' ),
				'condition'   => array( 'show_arrows' => 'yes' ),
			)
		);

		$this->add_control(
			'same_term',
			array(
				'label'        => __( 'Only Posts In The Same Term', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Previous / next inside the same category (or the taxonomy below) instead of all posts.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'elementor-addon' ),
				'description' => __( 'How posts are grouped, for example Categories or Tags. Pick the group you want to use.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'category',
				'options'   => $this->taxonomy_options(),
				'condition' => array( 'same_term' => 'yes' ),
			)
		);

		$this->add_control(
			'exclude_terms',
			array(
				'label'       => __( 'Exclude Term IDs', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '12, 34',
				'description' => __( 'Posts in these terms are skipped. Comma separated.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'loop_around',
			array(
				'label'        => __( 'Loop Around', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'On the first post, "Previous" goes to the newest post; on the last, "Next" goes to the oldest.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_empty',
			array(
				'label'        => __( 'Show Disabled Link When None', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'Keeps the layout steady on the first / last post.', 'elementor-addon' ),
				'condition'    => array( 'loop_around!' => 'yes' ),
			)
		);

		$this->end_controls_section();

		$this->register_preview_post_section();

		/* ---------------- Style: layout ---------------- */

		$this->start_controls_section(
			'section_style_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'direction',
			array(
				'label'     => __( 'Direction', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'row',
				'options'   => array(
					'row'    => array(
						'title' => __( 'Side by side', 'elementor-addon' ),
						'icon'  => 'eicon-arrow-right',
					),
					'column' => array(
						'title' => __( 'Stacked', 'elementor-addon' ),
						'icon'  => 'eicon-arrow-down',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav' => 'flex-direction: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'items_gap',
			array(
				'label'     => __( 'Space Between', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'default'   => array( 'size' => 16, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'inner_gap',
			array(
				'label'     => __( 'Space Inside A Link', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'   => array( 'size' => 12, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav__link' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-post-nav__link' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'item_border',
				'selector' => '{{WRAPPER}} .imagint-post-nav__link',
			)
		);

		$this->add_responsive_control(
			'item_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-post-nav__link' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: colours ---------------- */

		$this->start_controls_section(
			'section_style_colors',
			array(
				'label' => __( 'Colours', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->start_controls_tabs( 'tabs_nav_colors' );

		$this->start_controls_tab( 'tab_nav_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'bg_color',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav__link' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Label', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav__label' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav__title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Arrow', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav__arrow' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_nav_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'bg_color_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} a.imagint-post-nav__link:hover, {{WRAPPER}} a.imagint-post-nav__link:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'label_color_hover',
			array(
				'label'     => __( 'Label', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} a.imagint-post-nav__link:hover .imagint-post-nav__label, {{WRAPPER}} a.imagint-post-nav__link:focus-visible .imagint-post-nav__label' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_color_hover',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} a.imagint-post-nav__link:hover .imagint-post-nav__title, {{WRAPPER}} a.imagint-post-nav__link:focus-visible .imagint-post-nav__title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrow_color_hover',
			array(
				'label'     => __( 'Arrow', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} a.imagint-post-nav__link:hover .imagint-post-nav__arrow, {{WRAPPER}} a.imagint-post-nav__link:focus-visible .imagint-post-nav__arrow' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'border_color_hover',
			array(
				'label'     => __( 'Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} a.imagint-post-nav__link:hover, {{WRAPPER}} a.imagint-post-nav__link:focus-visible' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'transition',
			array(
				'label'     => __( 'Hover Transition (s)', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 2, 'step' => 0.1 ) ),
				'default'   => array( 'size' => 0.2 ),
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav__link, {{WRAPPER}} .imagint-post-nav__label, {{WRAPPER}} .imagint-post-nav__title, {{WRAPPER}} .imagint-post-nav__arrow' => 'transition: color {{SIZE}}s, background-color {{SIZE}}s, border-color {{SIZE}}s;',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: text ---------------- */

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typography',
				'label'    => __( 'Label Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-post-nav__label',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => __( 'Title Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-post-nav__title',
			)
		);

		$this->add_responsive_control(
			'text_gap',
			array(
				'label'     => __( 'Space Between Label And Title', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav__text' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: arrow + image ---------------- */

		$this->start_controls_section(
			'section_style_media',
			array(
				'label' => __( 'Arrow & Image', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'     => __( 'Arrow Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 8, 'max' => 60 ) ),
				'default'   => array( 'size' => 20, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav__arrow'     => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-post-nav__arrow svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'image_width',
			array(
				'label'      => __( 'Image Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 20, 'max' => 300 ),
					'%'  => array( 'min' => 5, 'max' => 50 ),
				),
				'default'    => array( 'size' => 64, 'unit' => 'px' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .imagint-post-nav__thumb' => 'width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'show_image' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'image_height',
			array(
				'label'     => __( 'Image Height', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 20, 'max' => 300 ) ),
				'default'   => array( 'size' => 64, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-nav__thumb' => 'height: {{SIZE}}{{UNIT}};',
				),
				'condition' => array( 'show_image' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'image_radius',
			array(
				'label'      => __( 'Image Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-post-nav__thumb' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'  => array( 'show_image' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Finding the neighbour
	 * ---------------------------------------------------------- */

	/** Term IDs from a "12, 34" text. */
	private function parse_ids( $text ) {
		$ids = preg_split( '/[\s,]+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY );
		return array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
	}

	/**
	 * The previous or next post, or null.
	 *
	 * @param WP_Post $post     The current post.
	 * @param bool    $previous True for previous, false for next.
	 * @param array   $settings Widget settings.
	 * @return WP_Post|null
	 */
	private function find_adjacent( $post, $previous, array $settings ) {
		$same     = 'yes' === $settings['same_term'];
		$tax      = $same && ! empty( $settings['taxonomy'] ) ? sanitize_key( $settings['taxonomy'] ) : 'category';
		$excluded = $this->parse_ids( $settings['exclude_terms'] );
		$found    = null;

		$this->with_post(
			$post,
			function () use ( &$found, $same, $excluded, $previous, $tax ) {
				$found = get_adjacent_post( $same, $excluded, $previous, $tax );
			}
		);

		if ( $found instanceof WP_Post ) {
			return $found;
		}

		if ( 'yes' !== $settings['loop_around'] ) {
			return null;
		}

		// Wrap around: previous of the oldest = the newest, next of the newest = the oldest.
		$args = array(
			'post_type'           => $post->post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => 1,
			'orderby'             => 'date',
			'order'               => $previous ? 'DESC' : 'ASC',
			'post__not_in'        => array( $post->ID ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		$tax_query = array();
		if ( $same && is_object_in_taxonomy( $post->post_type, $tax ) ) {
			$term_ids = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
			if ( $term_ids && ! is_wp_error( $term_ids ) ) {
				$tax_query[] = array(
					'taxonomy' => $tax,
					'field'    => 'term_id',
					'terms'    => $term_ids,
				);
			}
		}
		if ( $excluded && is_object_in_taxonomy( $post->post_type, $tax ) ) {
			$tax_query[] = array(
				'taxonomy' => $tax,
				'field'    => 'term_id',
				'terms'    => $excluded,
				'operator' => 'NOT IN',
			);
		}
		if ( $tax_query ) {
			$tax_query['relation'] = 'AND';
			$args['tax_query']     = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one post, only when the widget asks for same-term navigation.
		}

		$q = new WP_Query( $args );
		return $q->posts ? $q->posts[0] : null;
	}

	/* ------------------------------------------------------------
	 * Output
	 * ---------------------------------------------------------- */

	private function arrow_html( $icon, $fallback_svg ) {
		if ( ! empty( $icon['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			$html = ob_get_clean();
		} else {
			$html = $fallback_svg;
		}
		return '<span class="imagint-post-nav__arrow" aria-hidden="true">' . $html . '</span>';
	}

	/**
	 * One link (or a disabled placeholder when $target is null).
	 *
	 * @param WP_Post|null $target   Neighbour post.
	 * @param string       $dir      'prev' or 'next'.
	 * @param array        $settings Widget settings.
	 * @return string HTML.
	 */
	private function item_html( $target, $dir, array $settings ) {
		$is_prev = ( 'prev' === $dir );
		$label   = '';
		if ( 'yes' === $settings['show_label'] ) {
			$text  = $is_prev ? $settings['prev_label'] : $settings['next_label'];
			$label = '' !== (string) $text ? '<span class="imagint-post-nav__label">' . esc_html( $text ) . '</span>' : '';
		}

		$arrow = '';
		if ( 'yes' === $settings['show_arrows'] ) {
			$svg_prev = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>';
			$svg_next = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>';
			$arrow    = $is_prev
				? $this->arrow_html( isset( $settings['prev_icon'] ) ? $settings['prev_icon'] : array(), $svg_prev )
				: $this->arrow_html( isset( $settings['next_icon'] ) ? $settings['next_icon'] : array(), $svg_next );
		}

		$class = 'imagint-post-nav__item imagint-post-nav__item--' . $dir;

		// No neighbour: an inert placeholder, or nothing.
		if ( ! $target ) {
			if ( 'yes' !== $settings['show_empty'] ) {
				return '';
			}
			return '<div class="' . esc_attr( $class ) . '"><span class="imagint-post-nav__link is-disabled" aria-disabled="true">' . $arrow . ( $label ? '<span class="imagint-post-nav__text">' . $label . '</span>' : '' ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}

		$thumb = '';
		if ( 'yes' === $settings['show_image'] ) {
			$size = ! empty( $settings['image_size'] ) ? $settings['image_size'] : 'thumbnail';
			$img  = has_post_thumbnail( $target ) ? get_the_post_thumbnail( $target, $size, array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
			if ( $img ) {
				$thumb = '<span class="imagint-post-nav__thumb">' . $img . '</span>';
			}
		}

		$title = '';
		if ( 'yes' === $settings['show_title'] ) {
			$raw   = get_the_title( $target );
			$words = ! empty( $settings['title_words'] ) ? absint( $settings['title_words'] ) : 0;
			if ( $words > 0 ) {
				$raw = wp_trim_words( $raw, $words, '…' );
			}
			$title = '<span class="imagint-post-nav__title">' . esc_html( wp_strip_all_tags( $raw ) ) . '</span>';
		}

		$text = ( $label || $title ) ? '<span class="imagint-post-nav__text">' . $label . $title . '</span>' : '';

		// Without a visible label or title the link still needs a name for screen readers.
		$aria = '';
		if ( ! $label && ! $title ) {
			$aria = ' aria-label="' . esc_attr( ( $is_prev ? __( 'Previous post: ', 'elementor-addon' ) : __( 'Next post: ', 'elementor-addon' ) ) . wp_strip_all_tags( get_the_title( $target ) ) ) . '"';
		}

		return '<div class="' . esc_attr( $class ) . '"><a class="imagint-post-nav__link" href="' . esc_url( get_permalink( $target ) ) . '" rel="' . esc_attr( $dir ) . '"' . $aria . '>' . $arrow . $thumb . $text . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped above.
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$post     = $this->resolve_post( $settings );

		if ( ! $post ) {
			$this->context_notice( __( 'No post to navigate from.', 'elementor-addon' ) );
			return;
		}

		$prev = $this->find_adjacent( $post, true, $settings );
		$next = $this->find_adjacent( $post, false, $settings );

		$out = $this->item_html( $prev, 'prev', $settings ) . $this->item_html( $next, 'next', $settings );

		if ( '' === $out ) {
			$this->context_notice( __( 'There is no previous or next post for this post.', 'elementor-addon' ) );
			return;
		}

		echo '<nav class="imagint-post-nav" aria-label="' . esc_attr__( 'Post navigation', 'elementor-addon' ) . '">' . $out . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped above.
	}
}
