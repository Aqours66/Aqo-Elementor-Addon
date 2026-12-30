<?php
/**
 * Filterable Gallery Widget
 *
 * Image grid with category filter buttons and optional pagination.
 *
 * Source: Manual (repeater, categories typed per image) or WordPress Posts
 * (any public post type, including ACF-registered CPTs). Posts can be
 * filtered by a taxonomy or by an ACF field, can use an ACF image field,
 * and can be rendered with an Elementor Loop Item template.
 *
 * Filtering animates with GSAP Flip when it is available and falls back to
 * a plain show/hide (with a short fade) otherwise, or with reduced motion.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Filterable_Gallery_Widget extends Imagint_Base_Widget {
	use \Imagint_Lightbox_Support;


	public function get_name() {
		return 'filterable_gallery';
	}

	public function get_title() {
		return __( 'Filterable Gallery', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-posts-justified';
	}

	public function get_keywords() {
		return array( 'gallery', 'filter', 'portfolio', 'grid', 'category', 'isotope', 'image', 'lightbox' );
	}

	public function get_script_depends(): array {
		return array( 'filterable-gallery-script' );
	}

	public function get_style_depends(): array {
		return array( 'filterable-gallery-style' );
	}

	protected function register_controls() {


		/* ---------------- Content: Source ---------------- */
		$this->start_controls_section(
			'section_source',
			array(
				'label' => __( 'Source', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'manual' => __( 'Manual (repeater)', 'elementor-addon' ),
					'posts'  => __( 'WordPress Posts / ACF CPT', 'elementor-addon' ),
				),
				'default' => 'manual',
			)
		);

		$this->add_control(
			'post_type',
			array(
				'label'     => __( 'Post Type', 'elementor-addon' ),
				'description' => __( 'The kind of content to use: Posts, Pages, or a custom type such as Projects.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => $this->get_post_type_options(),
				'default'   => 'post',
				'condition' => array( 'source' => 'posts' ),
			)
		);

		$this->add_control(
			'posts_count',
			array(
				'label'     => __( 'Total Posts', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 200,
				'default'   => 12,
				'condition' => array( 'source' => 'posts' ),
			)
		);

		$this->add_control(
			'posts_orderby',
			array(
				'label'     => __( 'Order By', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'date'       => __( 'Date', 'elementor-addon' ),
					'modified'   => __( 'Last Modified', 'elementor-addon' ),
					'title'      => __( 'Title', 'elementor-addon' ),
					'menu_order' => __( 'Menu Order', 'elementor-addon' ),
					'rand'       => __( 'Random', 'elementor-addon' ),
				),
				'default'   => 'date',
				'condition' => array( 'source' => 'posts' ),
			)
		);

		$this->add_control(
			'posts_order',
			array(
				'label'     => __( 'Order', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'DESC' => __( 'Descending', 'elementor-addon' ),
					'ASC'  => __( 'Ascending', 'elementor-addon' ),
				),
				'default'   => 'DESC',
				'condition' => array( 'source' => 'posts' ),
			)
		);

		$this->add_control(
			'filter_source',
			array(
				'label'     => __( 'Build Filters From', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'taxonomy' => __( 'Taxonomy', 'elementor-addon' ),
					'acf'      => __( 'ACF Field', 'elementor-addon' ),
				),
				'default'   => 'taxonomy',
				'separator' => 'before',
				'condition' => array( 'source' => 'posts' ),
			)
		);

		$this->add_control(
			'filter_taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'elementor-addon' ),
				'description' => __( 'How posts are grouped, for example Categories or Tags. Pick the group you want to use.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => $this->get_taxonomy_options(),
				'default'   => '',
				'condition' => array(
					'source'        => 'posts',
					'filter_source' => 'taxonomy',
				),
			)
		);

		$this->add_control(
			'acf_filter_field',
			array(
				'label'       => __( 'ACF Field Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'project_type',
				'description' => __( 'Works with text (comma separated), select, checkbox and taxonomy fields.', 'elementor-addon' ),
				'condition'   => array(
					'source'        => 'posts',
					'filter_source' => 'acf',
				),
			)
		);

		$this->add_control(
			'image_source',
			array(
				'label'     => __( 'Image From', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'featured' => __( 'Featured Image', 'elementor-addon' ),
					'acf'      => __( 'ACF Image Field', 'elementor-addon' ),
				),
				'default'   => 'featured',
				'separator' => 'before',
				'condition' => array(
					'source'      => 'posts',
					'item_layout' => 'default',
				),
			)
		);

		$this->add_control(
			'acf_image_field',
			array(
				'label'       => __( 'ACF Image Field Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'gallery_image',
				'description' => __( 'Image field (returns array, ID or URL). Falls back to the featured image.', 'elementor-addon' ),
				'condition'   => array(
					'source'       => 'posts',
					'item_layout'  => 'default',
					'image_source' => 'acf',
				),
			)
		);

		$this->add_control(
			'item_layout',
			array(
				'label'     => __( 'Item Layout', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'default' => __( 'Image + Title', 'elementor-addon' ),
					'loop'    => __( 'Loop Item template', 'elementor-addon' ),
				),
				'default'   => 'default',
				'separator' => 'before',
				'condition' => array( 'source' => 'posts' ),
			)
		);

		$this->add_control(
			'loop_template',
			array(
				'label'       => __( 'Loop Item Template', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $this->get_loop_template_options(),
				'default'     => '',
				'description' => __( 'Templates of type "Loop Item" (Elementor Pro > Templates > Theme Builder > Loop Item).', 'elementor-addon' ),
				'condition'   => array(
					'source'      => 'posts',
					'item_layout' => 'loop',
				),
			)
		);

		$this->add_control(
			'post_link_to',
			array(
				'label'     => __( 'Link To', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'post'     => __( 'Post', 'elementor-addon' ),
					'lightbox' => __( 'Lightbox', 'elementor-addon' ),
					'none'     => __( 'None', 'elementor-addon' ),
				),
				'default'   => 'post',
				'condition' => array(
					'source'      => 'posts',
					'item_layout' => 'default',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'gallery_image',
				'default'   => 'large',
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Items (manual) ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label'     => __( 'Gallery', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'source' => 'manual' ),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'categories',
			array(
				'label'       => __( 'Categories', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'Branding, Web', 'elementor-addon' ),
				'description' => __( 'Separate several categories with commas.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'         => __( 'Custom Link', 'elementor-addon' ),
				'type'          => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
				'placeholder'   => 'https://your-link.com',
				'show_external' => true,
				'description'   => __( 'Used when "Link To" is set to Custom URL.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Images', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'title'      => __( 'Project one', 'elementor-addon' ),
						'categories' => 'Branding',
						'image'      => array( 'url' => Utils::get_placeholder_image_src() ),
					),
					array(
						'title'      => __( 'Project two', 'elementor-addon' ),
						'categories' => 'Web',
						'image'      => array( 'url' => Utils::get_placeholder_image_src() ),
					),
					array(
						'title'      => __( 'Project three', 'elementor-addon' ),
						'categories' => 'Branding, Print',
						'image'      => array( 'url' => Utils::get_placeholder_image_src() ),
					),
					array(
						'title'      => __( 'Project four', 'elementor-addon' ),
						'categories' => 'Print',
						'image'      => array( 'url' => Utils::get_placeholder_image_src() ),
					),
					array(
						'title'      => __( 'Project five', 'elementor-addon' ),
						'categories' => 'Web',
						'image'      => array( 'url' => Utils::get_placeholder_image_src() ),
					),
					array(
						'title'      => __( 'Project six', 'elementor-addon' ),
						'categories' => 'Web, Branding',
						'image'      => array( 'url' => Utils::get_placeholder_image_src() ),
					),
				),
				'title_field' => '{{{ title || "Image" }}} <small>{{{ categories }}}</small>',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Options ---------------- */
		$this->start_controls_section(
			'section_options',
			array(
				'label' => __( 'Options', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_all',
			array(
				'label'        => __( 'Show "All" Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'all_label',
			array(
				'label'     => __( '"All" Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'All', 'elementor-addon' ),
				'condition' => array( 'show_all' => 'yes' ),
			)
		);

		$this->add_control(
			'link_to',
			array(
				'label'     => __( 'Link To', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'lightbox' => __( 'Lightbox', 'elementor-addon' ),
					'custom'   => __( 'Custom URL', 'elementor-addon' ),
					'none'     => __( 'None', 'elementor-addon' ),
				),
				'default'   => 'lightbox',
				'separator' => 'before',
				'condition' => array( 'source' => 'manual' ),
			)
		);

		$this->add_control(
			'caption',
			array(
				'label'   => __( 'Title Display', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'hover'  => __( 'On hover', 'elementor-addon' ),
					'always' => __( 'Always', 'elementor-addon' ),
					'none'   => __( 'Hidden', 'elementor-addon' ),
				),
				'default' => 'hover',
			)
		);

		$this->add_control(
			'animate',
			array(
				'label'        => __( 'Animate Filtering', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'duration',
			array(
				'label'      => __( 'Animation Duration (s)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 0.2,
						'max'  => 1.2,
						'step' => 0.05,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 0.5,
				),
				'condition'  => array( 'animate' => 'yes' ),
			)
		);

		$this->end_controls_section();


		/* ---------------- Content: Pagination ---------------- */
		$this->start_controls_section(
			'section_pagination',
			array(
				'label' => __( 'Pagination', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'pagination_type',
			array(
				'label'   => __( 'Pagination', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'none'      => __( 'None', 'elementor-addon' ),
					'numbers'   => __( 'Numbers + Prev/Next', 'elementor-addon' ),
					'load_more' => __( 'Load More button', 'elementor-addon' ),
				),
				'default' => 'none',
			)
		);

		$this->add_control(
			'items_per_page',
			array(
				'label'     => __( 'Items Per Page', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 100,
				'default'   => 6,
				'condition' => array( 'pagination_type!' => 'none' ),
			)
		);

		$this->add_control(
			'prev_text',
			array(
				'label'     => __( 'Previous Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Prev', 'elementor-addon' ),
				'condition' => array( 'pagination_type' => 'numbers' ),
			)
		);

		$this->add_control(
			'next_text',
			array(
				'label'     => __( 'Next Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Next', 'elementor-addon' ),
				'condition' => array( 'pagination_type' => 'numbers' ),
			)
		);

		$this->add_control(
			'load_more_text',
			array(
				'label'     => __( 'Button Label', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load More', 'elementor-addon' ),
				'condition' => array( 'pagination_type' => 'load_more' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Filters ---------------- */
		$this->start_controls_section(
			'section_style_filters',
			array(
				'label' => __( 'Filter Buttons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'filters_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .lfg-filters' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'filters_gap',
			array(
				'label'      => __( 'Space Between Buttons', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-filters' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'filters_spacing',
			array(
				'label'      => __( 'Space Below Buttons', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-filters' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'filter_typography',
				'selector' => '{{WRAPPER}} .lfg-filter',
			)
		);

		$this->add_responsive_control(
			'filter_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-filter' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'filter_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-filter' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'tabs_filter_colors' );

		$states = array(
			'normal' => array(
				'label'    => __( 'Normal', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .lfg-filter',
			),
			'hover'  => array(
				'label'    => __( 'Hover', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .lfg-filter:hover',
			),
			'active' => array(
				'label'    => __( 'Active', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .lfg-filter.is-active',
			),
		);

		foreach ( $states as $state => $config ) {
			$this->start_controls_tab(
				'tab_filter_' . $state,
				array( 'label' => $config['label'] )
			);

			$this->add_control(
				'filter_color_' . $state,
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $config['selector'] => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'filter_bg_' . $state,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $config['selector'] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'filter_border_' . $state,
				array(
					'label'     => __( 'Border Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $config['selector'] => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---------------- Style: Grid ---------------- */
		$this->start_controls_section(
			'section_style_grid',
			array(
				'label' => __( 'Grid', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'masonry',
			array(
				'label'        => __( 'Masonry', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'Photos keep their own shape and stack in columns, so Image Ratio is not used.', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'elementor-addon' ),
				'type'           => Controls_Manager::SELECT,
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'selectors'      => array(
					'{{WRAPPER}} .lfg-grid' => '--lfg-cols: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'grid_gap',
			array(
				'label'      => __( 'Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 16,
				),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-grid' => '--lfg-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'aspect_ratio',
			array(
				'label'     => __( 'Image Ratio', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'1 / 1'  => __( 'Square 1:1', 'elementor-addon' ),
					'4 / 3'  => '4:3',
					'3 / 2'  => '3:2',
					'16 / 9' => '16:9',
					'3 / 4'  => __( 'Portrait 3:4', 'elementor-addon' ),
					'auto'   => __( 'Original', 'elementor-addon' ),
				),
				'default'   => '4 / 3',
				'selectors' => array(
					'{{WRAPPER}} .lfg-grid' => '--lfg-ratio: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Title ---------------- */
		$this->start_controls_section(
			'section_style_caption',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'caption!' => 'none' ),
			)
		);

		$this->add_control(
			'caption_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .lfg-caption' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'caption_overlay',
			array(
				'label'       => __( 'Overlay Color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Fades from this color to transparent behind the title.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .lfg-grid' => '--lfg-overlay: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_typography',
				'selector' => '{{WRAPPER}} .lfg-caption',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Pagination ---------------- */
		$this->start_controls_section(
			'section_style_pagination',
			array(
				'label'     => __( 'Pagination', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'pagination_type!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'pagination_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .lfg-pagination' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'pagination_gap',
			array(
				'label'      => __( 'Space Between Buttons', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-pagination' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'pagination_spacing',
			array(
				'label'      => __( 'Space Above', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 100 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-pagination' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'pagination_typography',
				'selector' => '{{WRAPPER}} .lfg-page',
			)
		);

		$this->add_responsive_control(
			'pagination_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-page' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'pagination_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .lfg-page' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'tabs_pagination_colors' );

		$page_states = array(
			'normal' => array(
				'label'    => __( 'Normal', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .lfg-page',
			),
			'hover'  => array(
				'label'    => __( 'Hover', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .lfg-page:hover:not(:disabled)',
			),
			'active' => array(
				'label'    => __( 'Active', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .lfg-page.is-active',
			),
		);

		foreach ( $page_states as $state => $config ) {
			$this->start_controls_tab(
				'tab_page_' . $state,
				array( 'label' => $config['label'] )
			);

			$this->add_control(
				'page_color_' . $state,
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $config['selector'] => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'page_bg_' . $state,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $config['selector'] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'page_border_' . $state,
				array(
					'label'     => __( 'Border Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $config['selector'] => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();

		/* ---------- Lightbox (shared module) ---------- */
		$this->register_lightbox_controls(array(
			'toggle'     => false,
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'relation' => 'and',
						'terms'    => array(
							array( 'name' => 'source', 'operator' => '==', 'value' => 'manual' ),
							array( 'name' => 'link_to', 'operator' => '==', 'value' => 'lightbox' ),
						),
					),
					array(
						'relation' => 'and',
						'terms'    => array(
							array( 'name' => 'source', 'operator' => '==', 'value' => 'posts' ),
							array( 'name' => 'post_link_to', 'operator' => '==', 'value' => 'lightbox' ),
						),
					),
				),
			),
		));
	}

	/**
	 * The lightbox follows this widget's own existing setting.
	 */
	protected function imagint_lightbox_enabled( $settings ) {
		$source = isset( $settings['source'] ) ? $settings['source'] : 'manual';
		if ( 'posts' === $source ) {
			return isset( $settings['post_link_to'] ) && 'lightbox' === $settings['post_link_to'];
		}
		return ! isset( $settings['link_to'] ) || 'lightbox' === $settings['link_to'];
	}

	/**
	 * Which elements the shared lightbox treats as gallery items.
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item' => '.lfg-link[data-lb-full]',
		);
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$is_posts = isset( $settings['source'] ) && 'posts' === $settings['source'];
		$is_loop  = $is_posts
			&& isset( $settings['item_layout'] ) && 'loop' === $settings['item_layout']
			&& ! empty( $settings['loop_template'] );

		// Build the entries and the filter list (key => label, first-seen order).
		$filters = array();
		$entries = $is_posts
			? $this->collect_post_entries( $settings, $is_loop, $filters )
			: $this->collect_manual_entries( $settings, $filters );

		if ( empty( $entries ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				$message = $is_posts
					? __( 'No posts found. Check the post type and, for ACF images, the field name.', 'elementor-addon' )
					: __( 'Add some images to the gallery.', 'elementor-addon' );
				echo '<p>' . esc_html( $message ) . '</p>';
			}
			return;
		}

		$show_all = 'yes' === $settings['show_all'];
		$active   = '*';
		if ( ! $show_all && ! empty( $filters ) ) {
			reset( $filters );
			$active = (string) key( $filters );
		}

		$caption_mode = $settings['caption'];
		$duration     = ! empty( $settings['duration']['size'] ) ? (float) $settings['duration']['size'] : 0.5;

		// Pagination.
		$pag_type = isset( $settings['pagination_type'] ) ? $settings['pagination_type'] : 'none';
		$paged    = in_array( $pag_type, array( 'numbers', 'load_more' ), true );
		$per_page = $paged ? max( 1, (int) $settings['items_per_page'] ) : 0;

		$wrap_classes = array( 'lfg-wrap', 'lfg-caption-' . sanitize_html_class( $caption_mode ) );
		if ( $is_loop ) {
			$wrap_classes[] = 'lfg-is-loop';
		}

		$this->add_render_attribute(
			'wrap',
			array(
				'class'           => $wrap_classes,
				'data-animate'    => 'yes' === $settings['animate'] ? 'yes' : 'no',
				'data-duration'   => $duration,
				/* translators: %d: number of images currently shown. */
				'data-status'     => __( 'Showing %d images', 'elementor-addon' ),
				'data-pagination' => $paged ? $pag_type : 'none',
				'data-per-page'   => $per_page,
				'data-prev'       => ! empty( $settings['prev_text'] ) ? $settings['prev_text'] : __( 'Prev', 'elementor-addon' ),
				'data-next'       => ! empty( $settings['next_text'] ) ? $settings['next_text'] : __( 'Next', 'elementor-addon' ),
				'data-more'       => ! empty( $settings['load_more_text'] ) ? $settings['load_more_text'] : __( 'Load More', 'elementor-addon' ),
				/* translators: %d: page number. */
				'data-page-label' => __( 'Page %d', 'elementor-addon' ),
			)
		);

		echo '<div ' . $this->get_render_attribute_string( 'wrap' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		// Filter bar (only when there is something to filter by).
		if ( ! empty( $filters ) ) {
			echo '<div class="lfg-filters" role="group" aria-label="' . esc_attr__( 'Filter gallery', 'elementor-addon' ) . '">';

			if ( $show_all ) {
				$label = '' !== trim( (string) $settings['all_label'] ) ? $settings['all_label'] : __( 'All', 'elementor-addon' );
				$this->render_filter_button( '*', $label, '*' === $active );
			}
			foreach ( $filters as $key => $label ) {
				$this->render_filter_button( (string) $key, $label, (string) $key === $active );
			}

			echo '</div>';
		}

		echo '<div class="lfg-grid' . ( isset( $settings['masonry'] ) && 'yes' === $settings['masonry'] ? ' lfg-grid--masonry' : '' ) . '">';

		$shown = 0;
		foreach ( $entries as $index => $entry ) {
			$matches = ( '*' === $active || in_array( $active, $entry['cats'], true ) );
			$hidden  = ! $matches;

			// Only the first page is visible on load (JS takes over from there).
			if ( $matches ) {
				$shown++;
				if ( $paged && $shown > $per_page ) {
					$hidden = true;
				}
			}

			$this->render_entry( $entry, $index, $settings, $hidden, $is_loop );
		}

		echo '</div>'; // .lfg-grid

		// Pagination container: filled in by JS because the page count depends on the filter.
		if ( $paged ) {
			echo '<nav class="lfg-pagination" aria-label="' . esc_attr__( 'Gallery pagination', 'elementor-addon' ) . '" hidden></nav>';
		}

		// Announces the result count to screen readers after a filter change.
		echo '<p class="lfg-status lfg-sr" aria-live="polite"></p>';

		echo '</div>'; // .lfg-wrap
	}

	/* ------------------------------------------------------------------
	 * Entries
	 * ---------------------------------------------------------------- */

	/**
	 * Entries from the manual repeater.
	 */
	private function collect_manual_entries( $settings, array &$filters ) {
		$items   = ! empty( $settings['items'] ) ? $settings['items'] : array();
		$entries = array();

		foreach ( $items as $item ) {
			$image_id = isset( $item['image']['id'] ) ? (int) $item['image']['id'] : 0;
			$src      = '';

			if ( $image_id ) {
				$src = Group_Control_Image_Size::get_attachment_image_src( $image_id, 'gallery_image', $settings );
			}
			if ( ! $src && ! empty( $item['image']['url'] ) ) {
				$src = $item['image']['url'];
			}
			if ( ! $src ) {
				continue;
			}

			$full = $image_id ? wp_get_attachment_url( $image_id ) : '';
			if ( ! $full && ! empty( $item['image']['url'] ) ) {
				$full = $item['image']['url'];
			}

			$link_type = 'none';
			$link_data = array();
			if ( 'lightbox' === $settings['link_to'] && $full ) {
				$link_type = 'lightbox';
			} elseif ( 'custom' === $settings['link_to'] && ! empty( $item['link']['url'] ) ) {
				$link_type = 'url';
				$link_data = $item['link'];
			}

			$entries[] = array(
				'cats'      => $this->add_categories( $this->split_labels( isset( $item['categories'] ) ? $item['categories'] : '' ), $filters ),
				'title'     => isset( $item['title'] ) ? trim( $item['title'] ) : '',
				'src'       => $src,
				'full'      => $full,
				'image_id'  => $image_id,
				'link_type' => $link_type,
				'link_data' => $link_data,
				'post'      => null,
			);
		}

		return $entries;
	}

	/**
	 * Entries from a WP_Query (any public post type, ACF CPTs included).
	 */
	private function collect_post_entries( $settings, $is_loop, array &$filters ) {
		$post_type = ( ! empty( $settings['post_type'] ) && post_type_exists( $settings['post_type'] ) ) ? $settings['post_type'] : 'post';
		$count     = max( 1, min( 200, (int) $settings['posts_count'] ) );

		$allowed_orderby = array( 'date', 'modified', 'title', 'menu_order', 'rand' );
		$orderby         = in_array( $settings['posts_orderby'], $allowed_orderby, true ) ? $settings['posts_orderby'] : 'date';
		$order           = 'ASC' === $settings['posts_order'] ? 'ASC' : 'DESC';

		$args = array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => $count,
			'orderby'             => $orderby,
			'order'               => $order,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		$current_id = get_the_ID();
		if ( $current_id ) {
			$args['post__not_in'] = array( $current_id ); // Never list the page the widget sits on.
		}

		$query = new \WP_Query( $args );

		// Filter source.
		$filter_source = isset( $settings['filter_source'] ) ? $settings['filter_source'] : 'taxonomy';
		$taxonomy      = '';
		$acf_field     = '';
		if ( 'acf' === $filter_source ) {
			$acf_field = isset( $settings['acf_filter_field'] ) ? trim( $settings['acf_filter_field'] ) : '';
		} else {
			$taxonomy = $this->resolve_taxonomy( $settings, $post_type );
		}

		$link_mode = isset( $settings['post_link_to'] ) ? $settings['post_link_to'] : 'post';

		$entries = array();

		foreach ( $query->posts as $post ) {
			$labels = ( 'acf' === $filter_source )
				? $this->get_acf_labels( $acf_field, $post->ID )
				: $this->get_term_labels( $post->ID, $taxonomy );

			$image = array(
				'src'      => '',
				'full'     => '',
				'image_id' => 0,
			);

			if ( ! $is_loop ) {
				$image = $this->get_post_image( $post, $settings );
				if ( '' === $image['src'] ) {
					continue; // Nothing to show without an image.
				}
			}

			$link_type = 'none';
			$link_data = array();
			if ( ! $is_loop ) {
				if ( 'post' === $link_mode ) {
					$link_type = 'url';
					$link_data = array( 'url' => get_permalink( $post ) );
				} elseif ( 'lightbox' === $link_mode && $image['full'] ) {
					$link_type = 'lightbox';
				}
			}

			$entries[] = array(
				'cats'      => $this->add_categories( $labels, $filters ),
				'title'     => get_the_title( $post ),
				'src'       => $image['src'],
				'full'      => $image['full'],
				'image_id'  => $image['image_id'],
				'link_type' => $link_type,
				'link_data' => $link_data,
				'post'      => $post,
			);
		}

		wp_reset_postdata();

		return $entries;
	}

	/**
	 * Featured image or ACF image field (array, ID or URL), with a featured-image fallback.
	 */
	private function get_post_image( $post, $settings ) {
		$id  = 0;
		$url = '';

		if ( isset( $settings['image_source'] ) && 'acf' === $settings['image_source'] && ! empty( $settings['acf_image_field'] ) ) {
			$value = $this->get_acf_value( trim( $settings['acf_image_field'] ), $post->ID );

			if ( is_array( $value ) ) {
				if ( ! empty( $value['ID'] ) ) {
					$id = (int) $value['ID'];
				} elseif ( ! empty( $value['id'] ) ) {
					$id = (int) $value['id'];
				} elseif ( ! empty( $value['url'] ) ) {
					$url = $value['url'];
				}
			} elseif ( is_numeric( $value ) ) {
				$id = (int) $value;
			} elseif ( is_string( $value ) && '' !== $value ) {
				$url = $value;
			}
		}

		if ( ! $id && '' === $url ) {
			$id = (int) get_post_thumbnail_id( $post );
		}

		$src  = '';
		$full = '';

		if ( $id ) {
			$src  = Group_Control_Image_Size::get_attachment_image_src( $id, 'gallery_image', $settings );
			$full = wp_get_attachment_url( $id );
		}
		if ( ! $src && '' !== $url ) {
			$src  = $url;
			$full = $url;
		}

		return array(
			'src'      => $src ? $src : '',
			'full'     => $full ? $full : '',
			'image_id' => $id,
		);
	}

	/* ------------------------------------------------------------------
	 * Item markup
	 * ---------------------------------------------------------------- */

	private function render_entry( $entry, $index, $settings, $hidden, $is_loop ) {
		$classes = 'lfg-item' . ( $is_loop ? ' lfg-item--loop' : '' ) . ( $hidden ? ' lfg-is-hidden' : '' );

		echo '<div class="' . esc_attr( $classes ) . '" data-categories="' . esc_attr( wp_json_encode( $entry['cats'] ) ) . '">';

		if ( $is_loop && $entry['post'] ) {
			$this->render_loop_item( $entry['post'], (int) $settings['loop_template'] );
			echo '</div>';
			return;
		}

		$caption_mode = $settings['caption'];
		$title        = $entry['title'];
		$image_id     = $entry['image_id'];
		$show_caption = ( 'none' !== $caption_mode && '' !== $title );

		// When the title is shown it names the link, so the image is decorative.
		$alt = '';
		if ( ! $show_caption ) {
			$alt = $image_id ? trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ) : '';
			if ( '' === $alt ) {
				$alt = $title;
			}
		}

		$link_key = 'lfg_link_' . $index;
		$this->add_render_attribute( $link_key, 'class', 'lfg-link' );
		$tag = 'div';

		if ( 'lightbox' === $entry['link_type'] && $entry['full'] ) {
			$tag = 'a';
			$this->add_render_attribute( $link_key, 'href', esc_url_raw( $entry['full'] ) );
			// Opened by the shared Imagint lightbox (assets/lightbox/).
			$this->add_render_attribute( $link_key, 'data-lb-full', esc_url_raw( $entry['full'] ) );
			// Keep Elementor's own lightbox (Site Settings > Lightbox) away from these links.
			$this->add_render_attribute( $link_key, 'data-elementor-open-lightbox', 'no' );
			if ( '' !== $title && 'none' !== $caption_mode ) {
				$this->add_render_attribute( $link_key, 'data-lb-caption', $title );
			}
		} elseif ( 'url' === $entry['link_type'] && ! empty( $entry['link_data']['url'] ) ) {
			$tag = 'a';
			$this->add_link_attributes( $link_key, $entry['link_data'] );
		}

		echo '<' . $tag . ' ' . $this->get_render_attribute_string( $link_key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<span class="lfg-thumb"><img src="' . esc_url( $entry['src'] ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async"></span>';
		if ( $show_caption ) {
			echo '<span class="lfg-caption">' . esc_html( $title ) . '</span>';
		}
		echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		echo '</div>';
	}

	/**
	 * Print an Elementor Loop Item template for one post.
	 */
	private function render_loop_item( $post, $template_id ) {
		if ( ! $template_id || 'publish' !== get_post_status( $template_id ) ) {
			return;
		}

		$original = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;

		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );

		echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( $original ) {
			$GLOBALS['post'] = $original; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $original );
		} else {
			wp_reset_postdata();
		}
	}

	private function render_filter_button( $key, $label, $is_active ) {
		printf(
			'<button type="button" class="lfg-filter%1$s" data-filter="%2$s" aria-pressed="%3$s">%4$s</button>',
			$is_active ? ' is-active' : '',
			esc_attr( $key ),
			$is_active ? 'true' : 'false',
			esc_html( $label )
		);
	}

	/* ------------------------------------------------------------------
	 * Category helpers
	 * ---------------------------------------------------------------- */

	/**
	 * Register labels in the filter list and return their keys.
	 */
	private function add_categories( array $labels, array &$filters ) {
		$keys = array();
		foreach ( $labels as $label ) {
			$label = trim( (string) $label );
			if ( '' === $label ) {
				continue;
			}
			$key          = $this->category_key( $label );
			$keys[ $key ] = true;
			if ( ! isset( $filters[ $key ] ) ) {
				$filters[ $key ] = $label;
			}
		}
		return array_keys( $keys );
	}

	private function split_labels( $text ) {
		return '' === trim( (string) $text ) ? array() : explode( ',', (string) $text );
	}

	/**
	 * Case-insensitive, unicode-safe key for a category label, so
	 * "Web" and "web" are the same filter and non-Latin labels work.
	 */
	private function category_key( $label ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $label, 'UTF-8' ) : strtolower( $label );
	}

	private function resolve_taxonomy( $settings, $post_type ) {
		if ( ! empty( $settings['filter_taxonomy'] ) && taxonomy_exists( $settings['filter_taxonomy'] ) ) {
			return $settings['filter_taxonomy'];
		}

		// Auto: first public taxonomy attached to the post type.
		foreach ( get_object_taxonomies( $post_type, 'objects' ) as $tax ) {
			if ( ! empty( $tax->public ) && 'post_format' !== $tax->name ) {
				return $tax->name;
			}
		}
		return '';
	}

	private function get_term_labels( $post_id, $taxonomy ) {
		if ( '' === $taxonomy ) {
			return array();
		}
		$names = wp_get_post_terms( $post_id, $taxonomy, array( 'fields' => 'names' ) );
		return is_wp_error( $names ) ? array() : $names;
	}

	/* ------------------------------------------------------------------
	 * ACF helpers (work without ACF too: they fall back to post meta)
	 * ---------------------------------------------------------------- */

	private function get_acf_value( $field, $post_id ) {
		if ( '' === $field ) {
			return null;
		}
		if ( function_exists( 'get_field' ) ) {
			return get_field( $field, $post_id );
		}
		return get_post_meta( $post_id, $field, true );
	}

	private function get_acf_labels( $field, $post_id ) {
		$value = $this->get_acf_value( $field, $post_id );
		if ( null === $value || false === $value || '' === $value ) {
			return array();
		}

		// Taxonomy fields set to "Term ID" return numbers: turn them back into names.
		$is_tax = false;
		if ( function_exists( 'get_field_object' ) ) {
			$object = get_field_object( $field, $post_id, false );
			$is_tax = is_array( $object ) && isset( $object['type'] ) && 'taxonomy' === $object['type'];
		}

		return $this->value_to_labels( $value, $is_tax );
	}

	private function value_to_labels( $value, $is_tax ) {
		$labels = array();

		if ( $value instanceof \WP_Term ) {
			return array( $value->name );
		}
		if ( $value instanceof \WP_Post ) {
			return array( $value->post_title );
		}
		if ( is_array( $value ) ) {
			// ACF select/checkbox with "Both (Array)" return format.
			if ( isset( $value['label'] ) && is_scalar( $value['label'] ) ) {
				return array( (string) $value['label'] );
			}
			foreach ( $value as $part ) {
				$labels = array_merge( $labels, $this->value_to_labels( $part, $is_tax ) );
			}
			return $labels;
		}
		if ( $is_tax && is_numeric( $value ) ) {
			$term = get_term( (int) $value );
			return ( $term && ! is_wp_error( $term ) ) ? array( $term->name ) : array();
		}
		if ( is_scalar( $value ) ) {
			return $this->split_labels( (string) $value );
		}

		return array();
	}

	/* ------------------------------------------------------------------
	 * Control option lists
	 * ---------------------------------------------------------------- */

	private function get_post_type_options() {
		$options = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			$options[ $type->name ] = $type->labels->singular_name . ' (' . $type->name . ')';
		}
		return $options ? $options : array( 'post' => __( 'Post', 'elementor-addon' ) );
	}

	private function get_taxonomy_options() {
		$options = array( '' => __( 'Auto (first taxonomy of the post type)', 'elementor-addon' ) );
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax ) {
			if ( 'post_format' === $tax->name ) {
				continue;
			}
			$options[ $tax->name ] = $tax->labels->singular_name . ' (' . implode( ', ', (array) $tax->object_type ) . ')';
		}
		return $options;
	}

	/**
	 * Elementor Pro "Loop Item" templates.
	 */
	private function get_loop_template_options() {
		$options = array( '' => __( '— Select a template —', 'elementor-addon' ) );

		if ( ! post_type_exists( 'elementor_library' ) ) {
			return $options;
		}

		$templates = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'meta_key'       => '_elementor_template_type', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => 'loop-item', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		foreach ( $templates as $template ) {
			$options[ $template->ID ] = $template->post_title ? $template->post_title : '#' . $template->ID;
		}

		return $options;
	}
}
