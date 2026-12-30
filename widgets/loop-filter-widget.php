<?php
/**
 * Loop Taxonomy Filter Widget
 *
 * A row of buttons (one per category / tag / any public taxonomy term) that
 * filters a Loop Grid or a Loop Carousel on the same page, without reloading
 * the page - like Elementor Pro's Taxonomy Filter.
 *
 * Link it to the loop widget with a CSS ID: give the Loop Grid / Carousel a
 * CSS ID (Advanced > CSS ID) and type the same ID here. With no ID it filters
 * the first loop widget on the page.
 *
 * The browser asks the server for the filtered widget (see Imagint_Loop_Ajax);
 * the server reads the loop widget's saved settings and only adds the chosen
 * term on top of them.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Loop_Filter_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_loop_filter';
	}

	public function get_title() {
		return __( 'Loop Taxonomy Filter', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-taxonomy-filter';
	}

	public function get_keywords() {
		return array( 'loop', 'filter', 'taxonomy', 'category', 'tag', 'terms', 'grid', 'carousel', 'tabs', 'acf', 'field', 'meta', 'custom field' );
	}

	public function get_script_depends(): array {
		return array( 'loop-filter-script' );
	}

	public function get_style_depends(): array {
		return array( 'loop-filter-style' );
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

	protected function register_controls() {

		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_filter',
			array(
				'label' => __( 'Filter', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'target_id',
			array(
				'label'       => __( 'Loop Widget CSS ID', 'elementor-addon' ),
				'description' => __( 'Give your Loop Grid or Loop Carousel a CSS ID (its Advanced tab > CSS ID) and type the same ID here. Leave empty to filter the first loop widget on the page.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'my-loop',
				'label_block' => true,
			)
		);

		$this->add_control(
			'filter_by',
			array(
				'label'       => __( 'Filter By', 'elementor-addon' ),
				'description' => __( 'Taxonomy shows one button per category or tag. ACF / custom field shows one button per value of a field, for example Brand, Color or City.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'taxonomy',
				'options'     => array(
					'taxonomy' => __( 'Taxonomy (categories, tags)', 'elementor-addon' ),
					'field'    => __( 'ACF / custom field', 'elementor-addon' ),
				),
				'separator'   => 'before',
			)
		);

		$acf_fields = Imagint_Loop_Field_Filter::acf_field_choices();

		if ( $acf_fields ) {
			$this->add_control(
				'ff_acf',
				array(
					'label'       => __( 'ACF Field', 'elementor-addon' ),
					'type'        => Controls_Manager::SELECT,
					'options'     => array( '' => __( '— Select —', 'elementor-addon' ) ) + $acf_fields,
					'default'     => '',
					'label_block' => true,
					'condition'   => array( 'filter_by' => 'field' ),
				)
			);
		}

		$this->add_control(
			'ff_key',
			array(
				'label'       => $acf_fields ? __( '…or type the field / meta key', 'elementor-addon' ) : __( 'Field / Meta Key', 'elementor-addon' ),
				'description' => __( 'The field name (not the label), for example brand. Names that start with an underscore are not allowed.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'brand',
				'label_block' => true,
				'condition'   => array( 'filter_by' => 'field' ),
			)
		);

		$this->add_control(
			'ff_values',
			array(
				'label'     => __( 'Buttons Come From', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'auto',
				'options'   => array(
					'auto'   => __( 'The field (its choices, or the values your posts have)', 'elementor-addon' ),
					'manual' => __( 'A list I type', 'elementor-addon' ),
				),
				'condition' => array( 'filter_by' => 'field' ),
			)
		);

		$this->add_control(
			'ff_manual',
			array(
				'label'       => __( 'Buttons (one per line)', 'elementor-addon' ),
				'description' => __( 'Type value|Button text on each line, for example red|Red. Without the bar, the value is also the text.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'condition'   => array(
					'filter_by' => 'field',
					'ff_values' => 'manual',
				),
			)
		);

		$post_types = array( '' => __( 'All public post types', 'elementor-addon' ) );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
			if ( 'attachment' !== $slug ) {
				$post_types[ $slug ] = $obj->labels->singular_name;
			}
		}

		$this->add_control(
			'ff_post_type',
			array(
				'label'       => __( 'Read Values From', 'elementor-addon' ),
				'description' => __( 'Only used when the field has no fixed choices: the buttons are the different values found on published posts of this type.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => $post_types,
				'condition'   => array(
					'filter_by' => 'field',
					'ff_values' => 'auto',
				),
			)
		);

		$this->add_control(
			'ff_match',
			array(
				'label'       => __( 'A Post Matches When', 'elementor-addon' ),
				'description' => __( 'Automatic is right for most fields. Pick "contains" for a checkbox or multi-select field that stores several values.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array(
					'auto'     => __( 'Automatic', 'elementor-addon' ),
					'exact'    => __( 'The field equals the value', 'elementor-addon' ),
					'contains' => __( 'The field contains the value (several values)', 'elementor-addon' ),
				),
				'condition'   => array( 'filter_by' => 'field' ),
			)
		);

		$this->add_control(
			'multi_select',
			array(
				'label'        => __( 'Allow Multiple Selection', 'elementor-addon' ),
				'description'  => __( 'Visitors can pick several terms at once. Clicking a chosen term again un-picks it.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'multi_relation',
			array(
				'label'     => __( 'Posts Must Match', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'or',
				'options'   => array(
					'or'  => __( 'Any selected term', 'elementor-addon' ),
					'and' => __( 'All selected terms', 'elementor-addon' ),
				),
				'condition' => array( 'multi_select' => 'yes' ),
			)
		);

		$this->add_control(
			'url_sync',
			array(
				'label'        => __( 'Sync With URL', 'elementor-addon' ),
				'description'  => __( 'Keeps the chosen term(s) in the page address (e.g. ?cat=news,events) so a refresh or a shared link shows the same filter.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'url_param',
			array(
				'label'       => __( 'URL Parameter', 'elementor-addon' ),
				'description' => __( 'Use a different name for each filter on the same page.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'cat',
				'condition'   => array( 'url_sync' => 'yes' ),
			)
		);

		$taxes = $this->taxonomy_options();

		$this->add_control(
			'taxonomy',
			array(
				'condition' => array( 'filter_by!' => 'field' ),
				'label'   => __( 'Taxonomy', 'elementor-addon' ),
				'description' => __( 'How posts are grouped, for example Categories or Tags. Pick the group you want to use.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $taxes,
				'default' => isset( $taxes['category'] ) ? 'category' : (string) key( $taxes ),
			)
		);

		$this->add_control(
			'include_terms',
			array(
				'condition' => array( 'filter_by!' => 'field' ),
				'label'       => __( 'Only These Term Slugs', 'elementor-addon' ),
				'description' => __( 'Comma separated slugs. Leave empty for all terms.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$this->add_control(
			'exclude_terms',
			array(
				'condition' => array( 'filter_by!' => 'field' ),
				'label'       => __( 'Exclude These Term Slugs', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$this->add_control(
			'hide_empty',
			array(
				'condition' => array( 'filter_by!' => 'field' ),
				'label'        => __( 'Hide Empty Terms', 'elementor-addon' ),
				'description' => __( 'Hides categories or tags that have no posts yet.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'orderby',
			array(
				'condition' => array( 'filter_by!' => 'field' ),
				'label'   => __( 'Order By', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'name',
				'options' => array(
					'name'    => __( 'Name', 'elementor-addon' ),
					'count'   => __( 'Post Count', 'elementor-addon' ),
					'slug'    => __( 'Slug', 'elementor-addon' ),
					'term_id' => __( 'ID', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'order',
			array(
				'condition' => array( 'filter_by!' => 'field' ),
				'label'   => __( 'Order', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'ASC',
				'options' => array(
					'ASC'  => __( 'Ascending', 'elementor-addon' ),
					'DESC' => __( 'Descending', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'show_all',
			array(
				'label'        => __( 'Show "All" Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'all_label',
			array(
				'label'     => __( '"All" Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'All', 'elementor-addon' ),
				'condition' => array( 'show_all' => 'yes' ),
			)
		);

		$this->add_control(
			'show_count',
			array(
				'condition' => array( 'filter_by!' => 'field' ),
				'label'        => __( 'Show Post Count', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style_filter',
			array(
				'label' => __( 'Buttons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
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
				'selectors'            => array( '{{WRAPPER}} .ilf' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .ilf' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_typo',
				'selector' => '{{WRAPPER}} .ilf-btn',
			)
		);

		$states = array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '{{WRAPPER}} .ilf-btn' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), '{{WRAPPER}} .ilf-btn:hover, {{WRAPPER}} .ilf-btn:focus-visible' ),
			'active' => array( __( 'Active', 'elementor-addon' ), '{{WRAPPER}} .ilf-btn.is-active' ),
		);

		$this->start_controls_tabs( 'btn_tabs' );

		foreach ( $states as $key => $state ) {
			$this->start_controls_tab( 'btn_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'btn_color_' . $key,
				array(
					'label'     => __( 'Text', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'btn_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'btn_border_color_' . $key,
				array(
					'label'     => __( 'Border', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'btn_border',
				'selector'  => '{{WRAPPER}} .ilf-btn',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'btn_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ilf-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'btn_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ilf-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/** Comma separated slugs -> array of clean slugs. */
	private function slug_list( $csv ) {
		return array_values( array_filter( array_map( 'sanitize_title', explode( ',', (string) $csv ) ) ) );
	}

	/** ID of the page / template this filter is saved in (the server reads the filter's settings from there). */
	private function filter_doc_id() {
		$doc = \Elementor\Plugin::$instance->documents->get_current();
		return $doc ? (int) $doc->get_main_id() : (int) get_the_ID();
	}

	/** The buttons for "ACF / custom field" mode. */
	private function render_field_mode( array $s, $is_admin ) {
		$definition = Imagint_Loop_Field_Filter::definition( $s );

		if ( ! $definition || ! $definition['options'] ) {
			if ( $is_admin ) {
				echo '<p class="ilf-note">' . esc_html__( 'Choose an ACF field (or type a field name). A field with no choices needs published posts that already have a value in it.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$show_all  = 'yes' === ( isset( $s['show_all'] ) ? $s['show_all'] : 'yes' );
		$url_param = '';
		if ( 'yes' === ( isset( $s['url_sync'] ) ? $s['url_sync'] : '' ) ) {
			$url_param = sanitize_key( isset( $s['url_param'] ) ? $s['url_param'] : '' );
			$url_param = $url_param ? $url_param : 'cat';
		}

		$this->add_render_attribute(
			'wrap',
			array(
				'class'             => 'ilf',
				'role'              => 'group',
				'aria-label'        => __( 'Filter', 'elementor-addon' ),
				'data-target'       => isset( $s['target_id'] ) ? trim( (string) $s['target_id'] ) : '',
				'data-field-filter' => $this->get_id(),
				'data-field-doc'    => (string) $this->filter_doc_id(),
				'data-ajax-url'     => admin_url( 'admin-ajax.php' ),
				'data-multi'        => ( 'yes' === ( isset( $s['multi_select'] ) ? $s['multi_select'] : '' ) ) ? 'yes' : '',
				'data-relation'     => ( isset( $s['multi_relation'] ) && 'and' === $s['multi_relation'] ) ? 'and' : 'or',
				'data-url-param'    => $url_param,
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'wrap' ); ?>>
			<?php
			if ( $show_all ) {
				$label = ! empty( $s['all_label'] ) ? $s['all_label'] : __( 'All', 'elementor-addon' );
				echo '<button type="button" class="ilf-btn is-active" data-term="0" aria-pressed="true">' . esc_html( $label ) . '</button>';
			}

			$first = ! $show_all;
			$slugs = array();
			foreach ( $definition['options'] as $option ) {
				// The slug is what shows in the address bar (?cat=red). Same-looking values get the choice key added so each stays unique.
				$slug = sanitize_title( $option['label'] );
				if ( '' === $slug || isset( $slugs[ $slug ] ) ) {
					$slug = ( '' !== $slug ? $slug . '-' : '' ) . $option['key'];
				}
				$slugs[ $slug ] = true;

				printf(
					'<button type="button" class="ilf-btn%1$s" data-term="%2$s" data-slug="%3$s" aria-pressed="%4$s">%5$s</button>',
					$first ? ' is-active' : '',
					esc_attr( $option['key'] ),
					esc_attr( $slug ),
					$first ? 'true' : 'false',
					esc_html( $option['label'] )
				);
				$first = false;
			}
			?>
		</div>
		<?php
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$tax      = isset( $s['taxonomy'] ) ? sanitize_key( $s['taxonomy'] ) : '';
		$is_admin = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( isset( $s['filter_by'] ) && 'field' === $s['filter_by'] ) {
			$this->render_field_mode( $s, $is_admin );
			return;
		}

		if ( ! $tax || ! taxonomy_exists( $tax ) ) {
			if ( $is_admin ) {
				echo '<p class="ilf-note">' . esc_html__( 'Choose a taxonomy for the filter.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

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
			$terms = array();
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

		$show_all   = 'yes' === ( isset( $s['show_all'] ) ? $s['show_all'] : 'yes' );
		$show_count = 'yes' === ( isset( $s['show_count'] ) ? $s['show_count'] : '' );

		if ( ! $terms && ! $show_all ) {
			if ( $is_admin ) {
				echo '<p class="ilf-note">' . esc_html__( 'No terms found for this filter.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$tax_obj = get_taxonomy( $tax );

		$url_param = '';
		if ( 'yes' === ( isset( $s['url_sync'] ) ? $s['url_sync'] : '' ) ) {
			$url_param = sanitize_key( isset( $s['url_param'] ) ? $s['url_param'] : '' );
			$url_param = $url_param ? $url_param : 'cat';
		}

		$this->add_render_attribute(
			'wrap',
			array(
				'class'         => 'ilf',
				'role'          => 'group',
				'aria-label'    => $tax_obj ? $tax_obj->label : __( 'Filter', 'elementor-addon' ),
				'data-target'   => isset( $s['target_id'] ) ? trim( (string) $s['target_id'] ) : '',
				'data-tax'      => $tax,
				'data-ajax-url' => admin_url( 'admin-ajax.php' ),
				'data-multi'    => ( 'yes' === ( isset( $s['multi_select'] ) ? $s['multi_select'] : '' ) ) ? 'yes' : '',
				'data-relation' => ( isset( $s['multi_relation'] ) && 'and' === $s['multi_relation'] ) ? 'and' : 'or',
				'data-url-param' => $url_param,
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'wrap' ); ?>>
			<?php
			if ( $show_all ) {
				$label = ! empty( $s['all_label'] ) ? $s['all_label'] : __( 'All', 'elementor-addon' );
				echo '<button type="button" class="ilf-btn is-active" data-term="0" aria-pressed="true">' . esc_html( $label ) . '</button>';
			}

			$first = ! $show_all;
			foreach ( $terms as $term ) {
				printf(
					'<button type="button" class="ilf-btn%1$s" data-term="%2$d" data-slug="%6$s" aria-pressed="%3$s">%4$s%5$s</button>',
					$first ? ' is-active' : '',
					(int) $term->term_id,
					$first ? 'true' : 'false',
					esc_html( $term->name ),
					$show_count ? ' <span class="ilf-count">' . esc_html( number_format_i18n( (int) $term->count ) ) . '</span>' : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here.
					esc_attr( $term->slug )
				);
				$first = false;
			}
			?>
		</div>
		<?php
	}
}
