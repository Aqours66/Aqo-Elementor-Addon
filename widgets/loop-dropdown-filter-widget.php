<?php
/**
 * Loop Dropdown Filter Widget
 *
 * Dropdowns that filter and sort a Loop Grid or a Loop Carousel on the same
 * page, without reloading it:
 *  - a category (or any public taxonomy) dropdown
 *  - a sort dropdown (newest, oldest, A to Z ...)
 *
 * Link it to the loop widget with a CSS ID, exactly like the Loop Taxonomy
 * Filter: give the Loop Grid / Carousel a CSS ID (Advanced > CSS ID) and type
 * the same ID here. With no ID it controls the first loop widget on the page.
 *
 * The browser only sends the chosen term and sort key. The server reads the
 * loop widget's saved settings and applies them on top (see Imagint_Loop_Ajax).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Loop_Dropdown_Filter_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_loop_dropdown_filter';
	}

	public function get_title() {
		return __( 'Loop Dropdown Filter', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-select';
	}

	public function get_keywords() {
		return array( 'loop', 'filter', 'dropdown', 'select', 'sort', 'order', 'category', 'taxonomy', 'grid', 'carousel' );
	}

	public function get_script_depends(): array {
		return array( 'loop-dropdown-filter-script' );
	}

	public function get_style_depends(): array {
		return array( 'loop-dropdown-filter-style' );
	}

	private function taxonomy_options() {
		$options = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
			if ( 'post_format' === $slug ) {
				continue;
			}
			$options[ $slug ] = $obj->label . ' (' . $slug . ')';
		}
		return $options;
	}

	private function sort_choice_labels() {
		$labels = array();
		foreach ( Imagint_Loop_Ajax::sort_options() as $key => $row ) {
			$labels[ $key ] = $row[0];
		}
		return $labels;
	}

	protected function register_controls() {

		/* ---------------- Content: Category ---------------- */
		$this->start_controls_section(
			'section_filter',
			array(
				'label' => __( 'Category Dropdown', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'target_id',
			array(
				'label'       => __( 'Loop Widget CSS ID', 'elementor-addon' ),
				'description' => __( 'Give your Loop Grid or Loop Carousel a CSS ID (its Advanced tab > CSS ID) and type the same ID here. Leave empty to control the first loop widget on the page.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'my-loop',
				'label_block' => true,
			)
		);

		$this->add_control(
			'archive_mode',
			array(
				'label'        => __( 'Shop / Archive Page Mode', 'elementor-addon' ),
				'description'  => __( 'For a Product Archive or Product Category template whose Loop Grid uses \"Current query\". Choosing a sort order reloads the page with ?orderby=... the way WooCommerce does, and the category dropdown is hidden (use the shop\'s own category pages). Only the sort options with a Shop equivalent are shown: newest, price, popularity and rating.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'show_result_count',
			array(
				'label'        => __( 'Show Result Count', 'elementor-addon' ),
				'description'  => __( 'Prints a line like \"Showing 1-12 of 48 results\" from the page\'s own query, beside the sort dropdown.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'archive_mode' => 'yes' ),
			)
		);

		$this->add_control(
			'result_count_text',
			array(
				'label'       => __( 'Result Count Text', 'elementor-addon' ),
				'description' => __( 'Use {from}, {to} and {total}.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Showing {from}–{to} of {total} results', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'archive_mode' => 'yes', 'show_result_count' => 'yes' ),
			)
		);

		$this->add_control(
			'result_count_text_one',
			array(
				'label'       => __( 'Text For One Result', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Showing the single result', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'archive_mode' => 'yes', 'show_result_count' => 'yes' ),
			)
		);

		$this->add_control(
			'url_sync',
			array(
				'label'        => __( 'Sync With URL', 'elementor-addon' ),
				'description'  => __( 'Keeps the chosen category and sort in the page address (e.g. ?cat=news&sort=date_asc) so a refresh or a shared link shows the same list.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'url_param_term',
			array(
				'label'     => __( 'Category URL Parameter', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => 'cat',
				'condition' => array( 'url_sync' => 'yes' ),
			)
		);

		$this->add_control(
			'url_param_sort',
			array(
				'label'     => __( 'Sort URL Parameter', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => 'sort',
				'condition' => array( 'url_sync' => 'yes' ),
			)
		);

		$this->add_control(
			'show_category',
			array(
				'label'        => __( 'Show Category Dropdown', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$taxes = $this->taxonomy_options();

		$this->add_control(
			'taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'elementor-addon' ),
				'description' => __( 'How posts are grouped, for example Categories or Tags. Pick the group you want to use.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => $taxes,
				'default'   => isset( $taxes['category'] ) ? 'category' : (string) key( $taxes ),
				'condition' => array( 'show_category' => 'yes' ),
			)
		);

		$this->add_control(
			'all_label',
			array(
				'label'     => __( '"All" Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'All categories', 'elementor-addon' ),
				'condition' => array( 'show_category' => 'yes' ),
			)
		);

		$this->add_control(
			'category_label',
			array(
				'label'     => __( 'Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Category', 'elementor-addon' ),
				'condition' => array( 'show_category' => 'yes' ),
			)
		);

		$this->add_control(
			'include_terms',
			array(
				'label'       => __( 'Only These Term Slugs', 'elementor-addon' ),
				'description' => __( 'Comma separated slugs. Leave empty for all terms.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'condition'   => array( 'show_category' => 'yes' ),
			)
		);

		$this->add_control(
			'exclude_terms',
			array(
				'label'       => __( 'Exclude These Term Slugs', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'condition'   => array( 'show_category' => 'yes' ),
			)
		);

		$this->add_control(
			'hide_empty',
			array(
				'label'        => __( 'Hide Empty Terms', 'elementor-addon' ),
				'description' => __( 'Hides categories or tags that have no posts yet.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_category' => 'yes' ),
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'     => __( 'Order Terms By', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'name',
				'options'   => array(
					'name'    => __( 'Name', 'elementor-addon' ),
					'count'   => __( 'Post Count', 'elementor-addon' ),
					'slug'    => __( 'Slug', 'elementor-addon' ),
					'term_id' => __( 'ID', 'elementor-addon' ),
				),
				'condition' => array( 'show_category' => 'yes' ),
			)
		);

		$this->add_control(
			'order',
			array(
				'label'     => __( 'Term Order', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'ASC',
				'options'   => array(
					'ASC'  => __( 'Ascending', 'elementor-addon' ),
					'DESC' => __( 'Descending', 'elementor-addon' ),
				),
				'condition' => array( 'show_category' => 'yes' ),
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show Post Count', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'show_category' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Sort ---------------- */
		$this->start_controls_section(
			'section_sort',
			array(
				'label' => __( 'Sort Dropdown', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_sort',
			array(
				'label'        => __( 'Show Sort Dropdown', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'sort_default_label',
			array(
				'label'       => __( 'First Option (Loop\'s Own Order)', 'elementor-addon' ),
				'description' => __( 'Keeps the order set in the Loop Grid / Carousel Query settings.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Default order', 'elementor-addon' ),
				'condition'   => array( 'show_sort' => 'yes' ),
			)
		);

		$this->add_control(
			'sort_options',
			array(
				'label'       => __( 'Sort Options', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->sort_choice_labels(),
				'default'     => array( 'date_desc', 'date_asc', 'title_asc', 'title_desc' ),
				'condition'   => array( 'show_sort' => 'yes' ),
			)
		);

		$this->add_control(
			'sort_label',
			array(
				'label'     => __( 'Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Sort by', 'elementor-addon' ),
				'condition' => array( 'show_sort' => 'yes' ),
			)
		);

		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show Labels Above Dropdowns', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Layout ---------------- */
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
				'type'      => Controls_Manager::SELECT,
				'default'   => 'row',
				'options'   => array(
					'row'    => __( 'Row', 'elementor-addon' ),
					'column' => __( 'Column', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .ild' => 'flex-direction: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'elementor-addon' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .ild' => 'justify-content: {{VALUE}}; align-items: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .ild' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Dropdown ---------------- */
		$this->start_controls_section(
			'section_style_select',
			array(
				'label' => __( 'Dropdown', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'select_width',
			array(
				'label'      => __( 'Min Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 80, 'max' => 500 ),
					'%'  => array( 'min' => 10, 'max' => 100 ),
				),
				'selectors'  => array( '{{WRAPPER}} .ild-select' => 'min-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'select_typo',
				'selector' => '{{WRAPPER}} .ild-select',
			)
		);

		$states = array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '{{WRAPPER}} .ild-select' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), '{{WRAPPER}} .ild-select:hover' ),
			'focus'  => array( __( 'Focus', 'elementor-addon' ), '{{WRAPPER}} .ild-select:focus, {{WRAPPER}} .ild-select:focus-visible' ),
		);

		$this->start_controls_tabs( 'select_tabs' );

		foreach ( $states as $key => $state ) {
			$this->start_controls_tab( 'select_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'select_color_' . $key,
				array(
					'label'     => __( 'Text', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'select_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'select_border_color_' . $key,
				array(
					'label'     => __( 'Border', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Arrow Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .ild' => '--ild-arrow: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'select_border',
				'selector'  => '{{WRAPPER}} .ild-select',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'select_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ild-select' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'select_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ild-select' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Label ---------------- */
		$this->start_controls_section(
			'section_style_label',
			array(
				'label'     => __( 'Label', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_labels' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typo',
				'selector' => '{{WRAPPER}} .ild-label',
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ild-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'label_gap',
			array(
				'label'      => __( 'Space Below Label', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .ild-label' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/** Comma separated slugs -> array of clean slugs. */
	private function slug_list( $csv ) {
		return array_values( array_filter( array_map( 'sanitize_title', explode( ',', (string) $csv ) ) ) );
	}

	/** Terms for the category dropdown, or an empty array. */
	private function get_filter_terms( array $s, $tax ) {
		$orderby = isset( $s['orderby'] ) && in_array( $s['orderby'], array( 'name', 'count', 'slug', 'term_id' ), true ) ? $s['orderby'] : 'name';
		$order   = ( isset( $s['order'] ) && 'DESC' === $s['order'] ) ? 'DESC' : 'ASC';

		$args = array(
			'taxonomy'   => $tax,
			'hide_empty' => 'yes' === ( isset( $s['hide_empty'] ) ? $s['hide_empty'] : 'yes' ),
			'orderby'    => $orderby,
			'order'      => $order,
		);

		$include = $this->slug_list( isset( $s['include_terms'] ) ? $s['include_terms'] : '' );
		if ( $include ) {
			$args['slug'] = $include;
		}

		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) ) {
			return array();
		}

		$exclude = $this->slug_list( isset( $s['exclude_terms'] ) ? $s['exclude_terms'] : '' );
		if ( $exclude ) {
			$terms = array_filter(
				$terms,
				function ( $term ) use ( $exclude ) {
					return ! in_array( $term->slug, $exclude, true );
				}
			);
		}

		return $terms;

		/* ---------------- Style: Result count ---------------- */
		$this->start_controls_section(
			'section_style_count',
			array(
				'label'     => __( 'Result Count', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'archive_mode' => 'yes', 'show_result_count' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'result_count_typo',
				'selector' => '{{WRAPPER}} .ild-count',
			)
		);

		$this->add_control(
			'result_count_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ild-count' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The \"Showing 1-12 of 48 results\" line, read from the page's own (main) query.
	 * In the editor, or anywhere that is not a product listing, a sample line is shown so it can be styled.
	 */
	private function render_result_count( array $s, $is_editor ) {
		global $wp_query;

		$text = isset( $s['result_count_text'] ) && '' !== trim( (string) $s['result_count_text'] )
			? (string) $s['result_count_text']
			: __( 'Showing {from}–{to} of {total} results', 'elementor-addon' );
		$one  = isset( $s['result_count_text_one'] ) && '' !== trim( (string) $s['result_count_text_one'] )
			? (string) $s['result_count_text_one']
			: __( 'Showing the single result', 'elementor-addon' );

		$is_listing = ! $is_editor && $wp_query instanceof WP_Query && ( is_home() || is_archive() || is_search() );

		if ( $is_listing ) {
			$total = (int) $wp_query->found_posts;
			if ( $total < 1 ) {
				return;
			}
			$per  = max( 1, (int) $wp_query->get( 'posts_per_page' ) );
			$from = ( max( 1, (int) get_query_var( 'paged' ) ) - 1 ) * $per + 1;
			$to   = min( $total, $from + max( 0, (int) $wp_query->post_count ) - 1 );
		} elseif ( $is_editor ) {
			$total = 48;
			$from  = 1;
			$to    = 12;
		} else {
			return;
		}

		$line = ( 1 === $total ) ? $one : str_replace(
			array( '{from}', '{to}', '{total}' ),
			array( number_format_i18n( $from ), number_format_i18n( $to ), number_format_i18n( $total ) ),
			$text
		);

		echo '<p class=\"ild-count\" role=\"status\">' . esc_html( $line ) . '</p>';
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$is_admin = \Elementor\Plugin::$instance->editor->is_edit_mode();

		$show_category = 'yes' === ( isset( $s['show_category'] ) ? $s['show_category'] : 'yes' );
		$show_sort     = 'yes' === ( isset( $s['show_sort'] ) ? $s['show_sort'] : 'yes' );
		$show_labels   = 'yes' === ( isset( $s['show_labels'] ) ? $s['show_labels'] : '' );
		$show_count    = 'yes' === ( isset( $s['show_count'] ) ? $s['show_count'] : '' );

		// Shop / archive mode: the page reloads with ?orderby=..., so there is no category dropdown (the shop has its own category pages).
		$archive = 'yes' === ( isset( $s['archive_mode'] ) ? $s['archive_mode'] : '' );
		if ( $archive ) {
			$show_category = false;
		}

		$tax = isset( $s['taxonomy'] ) ? sanitize_key( $s['taxonomy'] ) : '';
		if ( $show_category && ( ! $tax || ! taxonomy_exists( $tax ) ) ) {
			$show_category = false;
		}

		$sort_choices = array();
		$shop_orderby  = ''; // What ?orderby= holds on this page (archive mode).
		if ( $show_sort ) {
			$wanted = isset( $s['sort_options'] ) ? (array) $s['sort_options'] : array();
			$all    = Imagint_Loop_Ajax::sort_options();

			if ( $archive ) {
				// Only choices that have a Shop ?orderby= value. None picked: the usual Shop list.
				$shop_keys = array();
				foreach ( $all as $key => $row ) {
					if ( '' !== $row[3] ) {
						$shop_keys[] = $key;
					}
				}
				$wanted = array_values( array_intersect( $wanted, $shop_keys ) );
				if ( ! $wanted ) {
					$wanted = array_values( array_intersect( array( 'popularity_desc', 'rating_desc', 'date_desc', 'price_asc', 'price_desc' ), $shop_keys ) );
				}
				foreach ( $all as $key => $row ) {
					if ( in_array( $key, $wanted, true ) ) {
						$sort_choices[ $row[3] ] = $row[0]; // The option value IS the Shop ?orderby= value.
					}
				}
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$shop_orderby = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
			} else {
				foreach ( $this->sort_choice_labels() as $key => $label ) {
					if ( in_array( $key, $wanted, true ) ) {
						$sort_choices[ $key ] = $label;
					}
				}
			}
		}

		$show_result_count = $archive && 'yes' === ( isset( $s['show_result_count'] ) ? $s['show_result_count'] : '' );

		if ( ! $show_category && ! $sort_choices && ! $show_result_count ) {
			if ( $is_admin ) {
				echo '<p class="ild-note">' . esc_html__( 'Turn on the category dropdown or pick at least one sort option.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$url_sync = 'yes' === ( isset( $s['url_sync'] ) ? $s['url_sync'] : '' );
		$url_term = sanitize_key( isset( $s['url_param_term'] ) ? $s['url_param_term'] : '' );
		$url_term = $url_term ? $url_term : 'cat';
		$url_sort = sanitize_key( isset( $s['url_param_sort'] ) ? $s['url_param_sort'] : '' );
		$url_sort = $url_sort ? $url_sort : 'sort';

		$this->add_render_attribute(
			'wrap',
			array(
				'class'         => 'ild',
				'data-target'   => isset( $s['target_id'] ) ? trim( (string) $s['target_id'] ) : '',
				'data-tax'      => $show_category ? $tax : '',
				'data-ajax-url' => admin_url( 'admin-ajax.php' ),
				'data-url-term' => ( $url_sync && $show_category ) ? $url_term : '',
				'data-url-sort' => ( $url_sync && $sort_choices && ! $archive ) ? $url_sort : '',
				'data-mode'     => $archive ? 'reload' : '',
			)
		);

		$uid = 'ild-' . $this->get_id();
		?>
		<div <?php $this->print_render_attribute_string( 'wrap' ); ?>>
			<?php
			if ( $show_result_count ) {
				$this->render_result_count( $s, $is_admin );
			}

			if ( $show_category ) {
				$terms     = $this->get_filter_terms( $s, $tax );
				$tax_obj   = get_taxonomy( $tax );
				$cat_label = ! empty( $s['category_label'] ) ? $s['category_label'] : ( $tax_obj ? $tax_obj->label : __( 'Category', 'elementor-addon' ) );
				$all_label = ! empty( $s['all_label'] ) ? $s['all_label'] : __( 'All', 'elementor-addon' );
				?>
				<div class="ild-field">
					<label class="ild-label<?php echo $show_labels ? '' : ' screen-reader-text'; ?>" for="<?php echo esc_attr( $uid . '-term' ); ?>"><?php echo esc_html( $cat_label ); ?></label>
					<div class="ild-select-wrap">
						<select class="ild-select" id="<?php echo esc_attr( $uid . '-term' ); ?>" data-role="term">
							<option value="0" selected="selected"><?php echo esc_html( $all_label ); ?></option>
							<?php
							foreach ( $terms as $term ) {
								$text = $term->name . ( $show_count ? ' (' . number_format_i18n( (int) $term->count ) . ')' : '' );
								printf(
									'<option value="%1$d" data-slug="%3$s">%2$s</option>',
									(int) $term->term_id,
									esc_html( $text ),
									esc_attr( $term->slug )
								);
							}
							?>
						</select>
					</div>
				</div>
				<?php
			}

			if ( $sort_choices ) {
				$sort_label = ! empty( $s['sort_label'] ) ? $s['sort_label'] : __( 'Sort by', 'elementor-addon' );
				$first      = ! empty( $s['sort_default_label'] ) ? $s['sort_default_label'] : __( 'Default order', 'elementor-addon' );
				?>
				<div class="ild-field">
					<label class="ild-label<?php echo $show_labels ? '' : ' screen-reader-text'; ?>" for="<?php echo esc_attr( $uid . '-sort' ); ?>"><?php echo esc_html( $sort_label ); ?></label>
					<div class="ild-select-wrap">
						<select class="ild-select" id="<?php echo esc_attr( $uid . '-sort' ); ?>" data-role="sort">
							<option value=""<?php selected( '' === $shop_orderby || ! isset( $sort_choices[ $shop_orderby ] ) ); ?>><?php echo esc_html( $first ); ?></option>
							<?php
							foreach ( $sort_choices as $key => $label ) {
								printf(
									'<option value="%1$s"%3$s>%2$s</option>',
									esc_attr( $key ),
									esc_html( $label ),
									( $archive && (string) $key === $shop_orderby ) ? ' selected="selected"' : ''
								);
							}
							?>
						</select>
					</div>
				</div>
				<?php
			}
			?>
		</div>
		<?php
	}
}
