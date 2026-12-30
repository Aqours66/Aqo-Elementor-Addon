<?php
/**
 * Loop Grid Widget
 *
 * Shows a query (posts, the current archive, related posts, manual IDs or an
 * ACF relationship field) as a responsive grid. Every item is either one of
 * your Elementor templates (for example a Loop Item) or a built-in card.
 *
 * Pagination: none, page numbers, previous / next, a Load More button or
 * infinite scroll. Load More and infinite scroll fetch the next page over
 * AJAX (see Imagint_Loop_Ajax) and add it to the grid without reloading.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/includes/trait-own-animation.php';

class Elementor_Loop_Grid_Widget extends Imagint_Base_Widget {

	use Imagint_Own_Animation;

	use \Imagint_Loop_Query;

	public function get_name() {
		return 'imagint_loop_grid';
	}

	public function get_title() {
		return __( 'Loop Grid', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-posts-grid';
	}

	public function get_keywords() {
		return array( 'loop', 'grid', 'posts', 'query', 'archive', 'cards', 'portfolio', 'blog', 'template', 'masonry' );
	}

	public function get_script_depends(): array {
		return array( 'loop-grid-script', 'loop-recent-script', 'wishlist-script', 'back-in-stock-script' );
	}

	public function get_style_depends(): array {
		return array( 'loop-card-style', 'loop-grid-style', 'product-data-style', 'wishlist-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'elementor-addon' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .ilg-grid' => '--ilg-cols: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'column_gap',
			array(
				'label'      => __( 'Column Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'size' => 30, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ilg-grid' => '--ilg-col-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'row_gap',
			array(
				'label'      => __( 'Row Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'size' => 30, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ilg-grid' => '--ilg-row-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'masonry',
			array(
				'label'        => __( 'Masonry', 'elementor-addon' ),
				'description'  => __( 'Items keep their own height and pack together with no empty gaps.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'equal_height',
			array(
				'label'        => __( 'Equal Height Items', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'masonry!' => 'yes' ),
			)
		);

		$this->add_control(
			'animation',
			array(
				'label'     => __( 'Entrance Animation', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'options'   => array(
					'none'    => __( 'None', 'elementor-addon' ),
					'fade'    => __( 'Fade', 'elementor-addon' ),
					'fade-up' => __( 'Fade Up', 'elementor-addon' ),
					'zoom'    => __( 'Zoom In', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'stagger',
			array(
				'label'     => __( 'Stagger (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 500,
				'default'   => 80,
				'condition' => array( 'animation!' => 'none' ),
			)
		);

		$this->add_control(
			'new_animation',
			array(
				'label'       => __( 'New Items Animation', 'elementor-addon' ),
				'description' => __( 'Plays on items added by Load More / Infinite Scroll and on the list after a filter changes. For those items it replaces the Entrance Animation.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'fade-up',
				'options'     => array(
					'none'    => __( 'None', 'elementor-addon' ),
					'fade'    => __( 'Fade', 'elementor-addon' ),
					'fade-up' => __( 'Fade Up', 'elementor-addon' ),
					'zoom'    => __( 'Zoom In', 'elementor-addon' ),
				),
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'new_stagger',
			array(
				'label'     => __( 'New Items Stagger (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 500,
				'default'   => 60,
				'condition' => array( 'new_animation!' => 'none' ),
			)
		);

		$this->add_control(
			'skeleton',
			array(
				'label'        => __( 'Loading Skeleton', 'elementor-addon' ),
				'description'  => __( 'Shows shimmering placeholder cards while a filter or Load More request is running.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'skeleton_count',
			array(
				'label'       => __( 'Skeleton Items', 'elementor-addon' ),
				'description' => __( '0 = same as Items Per Page (up to 12).', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 24,
				'default'     => 0,
				'condition'   => array( 'skeleton' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Query / Item ---------------- */
		$this->register_loop_query_section( 6 );
		$this->register_loop_item_section();

		/* ---------------- Content: Pagination ---------------- */
		$this->start_controls_section(
			'section_pagination',
			array(
				'label' => __( 'Pagination', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'pagination',
			array(
				'label'       => __( 'Type', 'elementor-addon' ),
				'description' => __( 'With the "Current query" source, Load More and Infinite Scroll are replaced by page numbers.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'none',
				'options'     => array(
					'none'      => __( 'None', 'elementor-addon' ),
					'numbers'   => __( 'Page Numbers', 'elementor-addon' ),
					'prev_next' => __( 'Previous / Next', 'elementor-addon' ),
					'load_more' => __( 'Load More Button', 'elementor-addon' ),
					'infinite'  => __( 'Infinite Scroll', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'prev_text',
			array(
				'label'     => __( 'Previous Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Previous', 'elementor-addon' ),
				'condition' => array( 'pagination' => array( 'numbers', 'prev_next' ) ),
			)
		);

		$this->add_control(
			'next_text',
			array(
				'label'     => __( 'Next Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Next', 'elementor-addon' ),
				'condition' => array( 'pagination' => array( 'numbers', 'prev_next' ) ),
			)
		);

		$this->add_control(
			'more_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load more', 'elementor-addon' ),
				'condition' => array( 'pagination' => array( 'load_more', 'infinite' ) ),
			)
		);

		$this->add_control(
			'loading_text',
			array(
				'label'     => __( 'Loading Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Loading…', 'elementor-addon' ),
				'condition' => array( 'pagination' => array( 'load_more', 'infinite' ) ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Result count ---------------- */
		$this->start_controls_section(
			'section_count',
			array(
				'label' => __( 'Result Count', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show Result Count', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'count_text',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'description' => __( 'Use {from}, {to} and {total}. With Load More / Infinite Scroll the numbers update as more items load.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Showing {from}–{to} of {total} results', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'count_text_one',
			array(
				'label'       => __( 'Text For A Single Result', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( '1 result', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'count_position',
			array(
				'label'     => __( 'Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'above',
				'options'   => array(
					'above' => __( 'Above the grid', 'elementor-addon' ),
					'below' => __( 'Below the grid', 'elementor-addon' ),
				),
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->register_loop_card_style_sections();

		$this->start_controls_section(
			'section_style_count',
			array(
				'label'     => __( 'Result Count', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'count_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .ilg-count' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'count_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilg-count' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'count_typography',
				'selector' => '{{WRAPPER}} .ilg-count',
			)
		);

		$this->add_responsive_control(
			'count_space',
			array(
				'label'      => __( 'Space Between Count And Grid', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilg-count' => '--ilg-count-space: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_skeleton',
			array(
				'label'     => __( 'Loading Skeleton', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'skeleton' => 'yes' ),
			)
		);

		$this->add_control(
			'skel_color',
			array(
				'label'     => __( 'Base Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilg' => '--ilg-skel-a: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'skel_shine',
			array(
				'label'     => __( 'Shimmer Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ilg' => '--ilg-skel-b: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'skel_img_height',
			array(
				'label'      => __( 'Image Block Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 40, 'max' => 500 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilg' => '--ilg-skel-h: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'skel_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilg' => '--ilg-skel-r: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_pagination',
			array(
				'label'     => __( 'Pagination', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'pagination!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'pg_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'center',
				'selectors' => array( '{{WRAPPER}} .ilg-pg' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'pg_space',
			array(
				'label'      => __( 'Space Above', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilg-pg' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pg_gap',
			array(
				'label'      => __( 'Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilg-pg' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'pg_typo',
				'selector' => '{{WRAPPER}} .ilg-btn',
			)
		);

		$this->add_responsive_control(
			'pg_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ilg-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'pg_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilg-btn' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'pg_tabs' );

		$states = array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '{{WRAPPER}} .ilg-btn' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), '{{WRAPPER}} a.ilg-btn:hover, {{WRAPPER}} button.ilg-btn:hover, {{WRAPPER}} .ilg-btn:focus-visible' ),
			'active' => array( __( 'Current', 'elementor-addon' ), '{{WRAPPER}} .ilg-btn.is-current' ),
		);
		foreach ( $states as $key => $state ) {
			$this->start_controls_tab( 'pg_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'pg_color_' . $key,
				array(
					'label'     => __( 'Text', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'pg_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'background-color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'pg_border_' . $key,
				array(
					'label'     => __( 'Border', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Rendering
	 * ---------------------------------------------------------- */

	/** Attributes for each grid item. */
	public function grid_item_attrs( $index, $total ) {
		return ' role="listitem"';
	}

	/**
	 * Called by Imagint_Loop_Ajax to render one more page of items.
	 *
	 * @param int $page 2, 3, ...
	 * @param int $ctx  ID of the post / page the widget is on.
	 * @return array
	 */
	public function render_page_for_ajax( $page, $ctx ) {
		$s   = $this->get_settings_for_display();
		$q   = $this->get_loop_query( $s, $page, $ctx, true );
		$max = $this->loop_max_pages( $q, $s );

		ob_start();
		$this->render_loop_items( $q, $s, 'ilg-item', array( $this, 'grid_item_attrs' ) );
		$html = ob_get_clean();

		return array(
			'html'     => $html,
			'has_more' => $page < $max,
		);
	}

	/** Page numbers with "..." gaps: 1 ... 4 5 [6] 7 8 ... 20 */
	private function page_list( $current, $max ) {
		if ( $max <= 7 ) {
			return range( 1, $max );
		}
		$pages = array( 1 );
		$from  = max( 2, $current - 1 );
		$to    = min( $max - 1, $current + 1 );
		if ( $from > 2 ) {
			$pages[] = 0; // gap
		}
		for ( $i = $from; $i <= $to; $i++ ) {
			$pages[] = $i;
		}
		if ( $to < $max - 1 ) {
			$pages[] = 0;
		}
		$pages[] = $max;
		return $pages;
	}

	private function render_pagination_links( array $s, $mode, $page, $max, $is_current, $page_key, $anchor ) {
		if ( $max < 2 ) {
			return;
		}

		$url_for = function ( $n ) use ( $is_current, $page_key, $anchor ) {
			if ( $is_current ) {
				return get_pagenum_link( $n );
			}
			$url = ( $n <= 1 ) ? remove_query_arg( $page_key ) : add_query_arg( $page_key, $n );
			return $url . '#' . $anchor;
		};

		$prev = ! empty( $s['prev_text'] ) ? $s['prev_text'] : __( 'Previous', 'elementor-addon' );
		$next = ! empty( $s['next_text'] ) ? $s['next_text'] : __( 'Next', 'elementor-addon' );

		echo '<nav class="ilg-pg" aria-label="' . esc_attr__( 'Pagination', 'elementor-addon' ) . '">';

		if ( $page > 1 ) {
			echo '<a class="ilg-btn ilg-btn--prev" rel="prev" href="' . esc_url( $url_for( $page - 1 ) ) . '">' . esc_html( $prev ) . '</a>';
		} else {
			echo '<span class="ilg-btn ilg-btn--prev is-disabled" aria-disabled="true">' . esc_html( $prev ) . '</span>';
		}

		if ( 'numbers' === $mode ) {
			foreach ( $this->page_list( $page, $max ) as $n ) {
				if ( 0 === $n ) {
					echo '<span class="ilg-gap" aria-hidden="true">&hellip;</span>';
				} elseif ( $n === $page ) {
					/* translators: %s: page number */
					echo '<span class="ilg-btn is-current" aria-current="page">' . esc_html( number_format_i18n( $n ) ) . '</span>';
				} else {
					/* translators: %s: page number */
					echo '<a class="ilg-btn" href="' . esc_url( $url_for( $n ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Page %s', 'elementor-addon' ), number_format_i18n( $n ) ) ) . '">' . esc_html( number_format_i18n( $n ) ) . '</a>';
				}
			}
		}

		if ( $page < $max ) {
			echo '<a class="ilg-btn ilg-btn--next" rel="next" href="' . esc_url( $url_for( $page + 1 ) ) . '">' . esc_html( $next ) . '</a>';
		} else {
			echo '<span class="ilg-btn ilg-btn--next is-disabled" aria-disabled="true">' . esc_html( $next ) . '</span>';
		}

		echo '</nav>';
	}

	/**
	 * The "Showing 1–6 of 24 results" line.
	 *
	 * @param array    $s      Widget settings.
	 * @param WP_Query $q      The query that was just run (with the total counted).
	 * @param int      $page   Current page (page numbers / prev-next only).
	 * @param bool     $ajax   Load More / Infinite Scroll: the line starts at 1 and the script grows it.
	 * @param string   $where  'above' or 'below'.
	 */
	private function render_count( array $s, WP_Query $q, $page, $ajax, $where ) {
		$total = max( 0, (int) $q->found_posts - $this->loop_base_offset( $s ) );
		if ( $total < 1 ) {
			return;
		}

		$per  = max( 1, (int) $q->get( 'posts_per_page' ) );
		$from = $ajax ? 1 : ( max( 1, (int) $page ) - 1 ) * $per + 1;
		$to   = min( $total, $from + max( 0, (int) $q->post_count ) - 1 );

		$text = isset( $s['count_text'] ) && '' !== trim( (string) $s['count_text'] )
			? (string) $s['count_text']
			: __( 'Showing {from}–{to} of {total} results', 'elementor-addon' );
		$one  = isset( $s['count_text_one'] ) && '' !== trim( (string) $s['count_text_one'] )
			? (string) $s['count_text_one']
			: __( '1 result', 'elementor-addon' );

		$fill = function ( $tpl, $f, $t, $n ) {
			return str_replace(
				array( '{from}', '{to}', '{total}' ),
				array( number_format_i18n( $f ), number_format_i18n( $t ), number_format_i18n( $n ) ),
				$tpl
			);
		};

		$line = ( 1 === $total ) ? $one : $fill( $text, $from, $to, $total );

		printf(
			'<div class="ilg-count ilg-count--%1$s" data-total="%2$d" data-tpl="%3$s" data-tpl-one="%4$s">%5$s</div>',
			esc_attr( $where ),
			(int) $total,
			esc_attr( $text ),
			esc_attr( $one ),
			esc_html( $line )
		);
	}

	/** data-* attributes the grid script needs for the skeleton and the new-items animation. */
	private function loop_js_attrs( array $s ) {
		$attrs = array();

		if ( 'yes' === ( isset( $s['skeleton'] ) ? $s['skeleton'] : 'yes' ) ) {
			$per = max( 1, min( 100, (int) ( ! empty( $s['loop_per_page'] ) ? $s['loop_per_page'] : 6 ) ) );
			$n   = ! empty( $s['skeleton_count'] ) ? (int) $s['skeleton_count'] : min( 12, $per );

			$attrs['data-skeleton'] = max( 1, min( 24, $n ) );
		}

		$anim = isset( $s['new_animation'] ) ? $s['new_animation'] : 'fade-up';
		if ( in_array( $anim, array( 'fade', 'fade-up', 'zoom' ), true ) ) {
			$attrs['data-new-anim']    = $anim;
			$attrs['data-new-stagger'] = isset( $s['new_stagger'] ) ? max( 0, min( 500, (int) $s['new_stagger'] ) ) : 60;
		}

		return $attrs;
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$source     = isset( $s['loop_source'] ) ? $s['loop_source'] : 'posts';
		$is_current = 'current' === $source && ( is_home() || is_archive() || is_search() );
		$mode       = isset( $s['pagination'] ) ? $s['pagination'] : 'none';

		// The page's own query can't be re-run over AJAX.
		if ( $is_current && in_array( $mode, array( 'load_more', 'infinite' ), true ) ) {
			$mode = 'numbers';
		}

		// Related / Upsells / Recently viewed are short lists: no pagination.
		if ( in_array( $source, self::loop_product_sources(), true ) ) {
			$mode = 'none';
		}

		$doc_id  = $this->loop_doc_id();
		$ctx     = $this->loop_ctx_id();
		$anchor  = 'ilg-' . $this->get_id();
		$pg_key  = 'ilg_' . $this->get_id();

		// Recently viewed is different for every visitor, so the page only holds an empty shell (safe for page caches) and loop-recent.js fills it in.
		if ( $this->loop_wants_lazy_shell( $source ) ) {
			$this->loop_lazy_shell( 'ilg', $anchor, $doc_id, $ctx );
			return;
		}
		// Page numbers can't follow a filtered list (they are real page links), so a filtered list uses Load More.
		if ( $this->loop_is_filtered() && in_array( $mode, array( 'numbers', 'prev_next' ), true ) ) {
			$mode = 'load_more';
		}

		$ajax    = in_array( $mode, array( 'load_more', 'infinite' ), true );

		if ( $is_current ) {
			$page = max( 1, (int) get_query_var( 'paged' ) );
		} elseif ( in_array( $mode, array( 'numbers', 'prev_next' ), true ) && isset( $_GET[ $pg_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$page = max( 1, absint( wp_unslash( $_GET[ $pg_key ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} else {
			$page = 1;
		}

		$show_count = 'yes' === ( isset( $s['show_count'] ) ? $s['show_count'] : '' );
		$count      = 'none' !== $mode || $show_count;
		$q     = $this->get_loop_query( $s, $page, $ctx, $count );
		$max   = 'none' !== $mode ? $this->loop_max_pages( $q, $s ) : 1;

		$classes = array( 'ilg' );
		if ( 'yes' === $s['masonry'] ) {
			$classes[] = 'ilg--masonry';
		} elseif ( 'yes' === $s['equal_height'] ) {
			$classes[] = 'ilg--equal';
		}
		if ( 'none' !== $s['animation'] ) {
			$classes[] = 'ilg--anim';
			$classes[] = 'ilg--anim-' . $s['animation'];
		}

		if ( ! $q->have_posts() ) {
			wp_reset_postdata();
			echo '<div class="ilg ilg--empty" id="' . esc_attr( $anchor ) . '" data-widget-id="' . esc_attr( $this->get_id() ) . '" data-doc-id="' . (int) $doc_id . '" data-ctx="' . (int) $ctx . '"';
			foreach ( $this->loop_js_attrs( $s ) as $attr_name => $attr_value ) {
				echo ' ' . esc_attr( $attr_name ) . '="' . esc_attr( $attr_value ) . '"';
			}
			echo '>';
			$this->render_loop_empty( $s );
			echo '</div>';
			return;
		}

		$this->add_render_attribute(
			'wrap',
			array(
				'class'            => $classes,
				'id'               => $anchor,
				'data-stagger'     => (int) $s['stagger'],
				'data-pagination'  => $mode,
				'data-page'        => $page,
				'data-max-pages'   => $max,
				'data-widget-id'   => $this->get_id(),
				'data-doc-id'      => $doc_id,
				'data-ctx'         => $ctx,
				'data-lbl-loading' => ! empty( $s['loading_text'] ) ? $s['loading_text'] : __( 'Loading…', 'elementor-addon' ),
				'data-lbl-more'    => ! empty( $s['more_text'] ) ? $s['more_text'] : __( 'Load more', 'elementor-addon' ),
				'data-lbl-error'   => __( 'Could not load more items. Please try again.', 'elementor-addon' ),
				'data-lbl-done'    => __( 'More items loaded.', 'elementor-addon' ),
			)
		);
		if ( $this->loop_filter ) {
			$this->add_render_attribute(
				'wrap',
				array(
					'data-filter-tax'  => $this->loop_filter_tax,
					'data-filter-term' => $this->loop_filter_term,
				)
			);
			if ( 'and' === $this->loop_filter_rel ) {
				$this->add_render_attribute( 'wrap', 'data-filter-rel', 'and' );
			}
		}
		if ( $this->loop_mf && $this->loop_mf_ref ) {
			$this->add_render_attribute(
				'wrap',
				array(
					'data-filter-mf-doc' => (string) $this->loop_mf_ref['doc'],
					'data-filter-mf-id'  => (string) $this->loop_mf_ref['id'],
					'data-filter-mf'     => (string) $this->loop_mf_ref['keys'],
				)
			);
		}
		if ( '' !== $this->loop_sort ) {
			$this->add_render_attribute( 'wrap', 'data-filter-sort', $this->loop_sort );
		}
		if ( $this->loop_pf ) {
			$this->add_render_attribute( 'wrap', 'data-filter-pf', wp_json_encode( $this->loop_pf ) );
		}
		$this->add_render_attribute( 'wrap', $this->loop_js_attrs( $s ) );
		// Wishlist source: wishlist.js takes an item out when its heart is clicked, and shows this text when the last one is gone.
		if ( 'wc_wishlist' === $source ) {
			$this->add_render_attribute(
				'wrap',
				array(
					'data-wl-list'  => '1',
					'data-wl-empty' => isset( $s['loop_empty_text'] ) ? (string) $s['loop_empty_text'] : '',
				)
			);
			// A shared link shows somebody else's list: a heart click there must not remove the card.
			if ( class_exists( 'Imagint_Wishlist' ) && Imagint_Wishlist::is_shared_view() && ! $this->loop_is_editing() ) {
				$this->add_render_attribute( 'wrap', 'data-wl-shared', '1' );
			}
		}
		if ( $ajax ) {
			$this->add_render_attribute( 'wrap', 'data-ajax-url', admin_url( 'admin-ajax.php' ) );
		}
		?>
		<div <?php $this->print_render_attribute_string( 'wrap' ); ?>>
			<?php
			$count_pos = ( isset( $s['count_position'] ) && 'below' === $s['count_position'] ) ? 'below' : 'above';
			if ( $show_count && 'above' === $count_pos ) {
				$this->render_count( $s, $q, $page, $ajax, 'above' );
			}
			?>
			<div class="ilg-grid" role="list">
				<?php $this->render_loop_items( $q, $s, 'ilg-item', array( $this, 'grid_item_attrs' ) ); ?>
			</div>
			<?php
			if ( $show_count && 'below' === $count_pos ) {
				$this->render_count( $s, $q, $page, $ajax, 'below' );
			}
			?>

			<?php
			if ( $ajax && $max > 1 && $page < $max ) {
				echo '<div class="ilg-pg">';
				echo '<button type="button" class="ilg-btn ilg-more">' . esc_html( ! empty( $s['more_text'] ) ? $s['more_text'] : __( 'Load more', 'elementor-addon' ) ) . '</button>';
				echo '</div>';
				if ( 'infinite' === $mode ) {
					echo '<div class="ilg-sentinel" aria-hidden="true"></div>';
				}
			} elseif ( in_array( $mode, array( 'numbers', 'prev_next' ), true ) ) {
				$this->render_pagination_links( $s, $mode, $page, $max, $is_current, $pg_key, $anchor );
			}
			?>

			<div class="ilg-status elementor-screen-only" role="status" aria-live="polite"></div>
		</div>
		<?php
	}
}
