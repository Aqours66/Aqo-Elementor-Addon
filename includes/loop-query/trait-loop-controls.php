<?php
/**
 * Loop Query: Query and Item Template controls
 *
 * The post type / template choices and the Query and Item Template control sections.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Loop_Query_Controls {

	/* ------------------------------------------------------------
	 * Option helpers
	 * ---------------------------------------------------------- */

	protected function loop_post_type_options() {
		$options = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
			if ( 'attachment' === $slug ) {
				continue;
			}
			$options[ $slug ] = $obj->labels->singular_name;
		}
		return $options;
	}

	/**
	 * Saved Elementor templates that make sense as a loop item.
	 *
	 * @return array id => label
	 */
	protected function loop_template_options() {
		$options = array( '0' => __( 'Built-in card (no template)', 'elementor-addon' ) );

		// Loop items designed in Imagint Addons > Templates come first.
		if ( class_exists( 'Imagint_Theme_Builder' ) ) {
			foreach ( Imagint_Theme_Builder::get_loop_items() as $id => $title ) {
				$options[ (string) $id ] = sprintf(
					/* translators: %s: template title */
					__( '%s (Imagint Loop Item)', 'elementor-addon' ),
					$title
				);
			}
		}

		if ( ! post_type_exists( 'elementor_library' ) ) {
			return $options;
		}

		$labels = array(
			'loop-item' => __( 'Loop Item', 'elementor-addon' ),
			'container' => __( 'Container', 'elementor-addon' ),
			'section'   => __( 'Section', 'elementor-addon' ),
			'page'      => __( 'Page', 'elementor-addon' ),
		);

		$templates = get_posts(
			array(
				'post_type'           => 'elementor_library',
				'post_status'         => 'publish',
				'posts_per_page'      => 200,
				'orderby'             => 'title',
				'order'               => 'ASC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_elementor_template_type',
						'value'   => array_keys( $labels ),
						'compare' => 'IN',
					),
				),
			)
		);

		foreach ( $templates as $tpl ) {
			$type = get_post_meta( $tpl->ID, '_elementor_template_type', true );
			$options[ (string) $tpl->ID ] = sprintf(
				'%1$s (%2$s)',
				$tpl->post_title ? $tpl->post_title : __( '(no title)', 'elementor-addon' ),
				isset( $labels[ $type ] ) ? $labels[ $type ] : $type
			);
		}

		return $options;
	}

	/**
	 * Saved Elementor templates that can be used as a "no results" design.
	 *
	 * @return array id => label
	 */
	protected function loop_empty_template_options() {
		$options = array( '0' => __( 'Just show the message above', 'elementor-addon' ) );

		if ( ! post_type_exists( 'elementor_library' ) ) {
			return $options;
		}

		$labels = array(
			'container' => __( 'Container', 'elementor-addon' ),
			'section'   => __( 'Section', 'elementor-addon' ),
			'page'      => __( 'Page', 'elementor-addon' ),
		);

		$templates = get_posts(
			array(
				'post_type'           => 'elementor_library',
				'post_status'         => 'publish',
				'posts_per_page'      => 200,
				'orderby'             => 'title',
				'order'               => 'ASC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_elementor_template_type',
						'value'   => array_keys( $labels ),
						'compare' => 'IN',
					),
				),
			)
		);

		foreach ( $templates as $tpl ) {
			$type = get_post_meta( $tpl->ID, '_elementor_template_type', true );
			$options[ (string) $tpl->ID ] = sprintf(
				'%1$s (%2$s)',
				$tpl->post_title ? $tpl->post_title : __( '(no title)', 'elementor-addon' ),
				isset( $labels[ $type ] ) ? $labels[ $type ] : $type
			);
		}

		return $options;
	}

	/* ------------------------------------------------------------
	 * Controls: query
	 * ---------------------------------------------------------- */

	protected function register_loop_query_section( $default_per_page = 6 ) {
		$this->start_controls_section(
			'section_loop_query',
			array(
				'label' => __( 'Query', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'loop_source',
			array(
				'label'   => __( 'Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'posts',
				'options' => array(
					'posts'   => __( 'Posts (latest / filtered)', 'elementor-addon' ),
					'current' => __( 'Current query (blog, archive, search)', 'elementor-addon' ),
					'related' => __( 'Related (same categories / tags as the current post)', 'elementor-addon' ),
					'manual'  => __( 'Manual selection (post IDs)', 'elementor-addon' ),
					'acf'     => __( 'ACF relationship / post object field', 'elementor-addon' ),
				) + $this->loop_product_source_options(),
			)
		);

		$this->add_control(
			'loop_post_types',
			array(
				'label'       => __( 'Post Types', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->loop_post_type_options(),
				'default'     => array( 'post' ),
				'condition'   => array( 'loop_source' => array( 'posts', 'current' ) ),
			)
		);

		$this->add_control(
			'loop_current_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'On a blog, archive or search page this uses the page\'s own query. Anywhere else (a normal page, or the editor) it falls back to the latest posts of the post types above.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'loop_source' => 'current' ),
			)
		);

		$this->add_control(
			'loop_manual_ids',
			array(
				'label'       => __( 'Post IDs', 'elementor-addon' ),
				'description' => __( 'Comma separated, shown in this order. Example: 12, 48, 105', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => array( 'loop_source' => 'manual' ),
			)
		);

		$this->add_control(
			'loop_acf_notice',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => function_exists( 'get_field' )
					? __( 'Enter the ACF field name (not the label). The field can be a Relationship or Post Object field, with any return format.', 'elementor-addon' )
					: __( 'Advanced Custom Fields is not active, so nothing will be shown.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'loop_source' => 'acf' ),
			)
		);

		$this->add_control(
			'loop_acf_field',
			array(
				'label'       => __( 'ACF Field Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'related_items',
				'condition'   => array( 'loop_source' => 'acf' ),
			)
		);

		$this->add_control(
			'loop_acf_post_id',
			array(
				'label'       => __( 'Read Field From Post ID', 'elementor-addon' ),
				'description' => __( 'Leave empty for the current post, or enter "option" for an options page.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => array( 'loop_source' => 'acf' ),
			)
		);

		$this->register_loop_product_source_controls();

		$this->add_control(
			'loop_per_page',
			array(
				'label'     => __( 'Items Per Page', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 100,
				'default'   => $default_per_page,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'loop_offset',
			array(
				'label'     => __( 'Offset', 'elementor-addon' ),
				'description' => __( 'Skip this many posts at the start.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'default'   => 0,
				'condition' => array( 'loop_source' => 'posts' ),
			)
		);

		$this->add_control(
			'loop_orderby',
			array(
				'label'     => __( 'Order By', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'date',
				'options'   => array(
					'date'          => __( 'Date', 'elementor-addon' ),
					'modified'      => __( 'Last Modified', 'elementor-addon' ),
					'title'         => __( 'Title', 'elementor-addon' ),
					'menu_order'    => __( 'Menu Order', 'elementor-addon' ),
					'comment_count' => __( 'Comment Count', 'elementor-addon' ),
					'ID'            => __( 'ID', 'elementor-addon' ),
					'rand'          => __( 'Random', 'elementor-addon' ),
				) + ( class_exists( 'WooCommerce' ) ? array(
					'price'         => __( 'Price (WooCommerce)', 'elementor-addon' ),
					'popularity'    => __( 'Popularity / Sales (WooCommerce)', 'elementor-addon' ),
					'rating'        => __( 'Average Rating (WooCommerce)', 'elementor-addon' ),
				) : array() ),
				'description' => class_exists( 'WooCommerce' ) ? __( 'Price, Popularity and Rating only work when the loop lists products. Popularity and Rating always put the highest first.', 'elementor-addon' ) : '',
				'condition' => array( 'loop_source' => array( 'posts', 'related', 'wc_related' ) ),
			)
		);

		$this->add_control(
			'loop_order',
			array(
				'label'     => __( 'Order', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'DESC',
				'options'   => array(
					'DESC' => __( 'Descending', 'elementor-addon' ),
					'ASC'  => __( 'Ascending', 'elementor-addon' ),
				),
				'condition' => array( 'loop_source' => array( 'posts', 'related', 'wc_related' ) ),
			)
		);

		$this->add_control(
			'loop_include_terms',
			array(
				'label'       => __( 'Only These Category / Tag Slugs', 'elementor-addon' ),
				'description' => __( 'Comma separated slugs. Matches categories, tags and any other public taxonomy. Leave empty for all.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => array( 'loop_source' => 'posts' ),
			)
		);

		$this->add_control(
			'loop_exclude_terms',
			array(
				'label'       => __( 'Exclude These Category / Tag Slugs', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => array( 'loop_source' => 'posts' ),
			)
		);

		$this->add_control(
			'loop_exclude_current',
			array(
				'label'        => __( 'Exclude The Current Post', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'loop_source' => array( 'posts', 'acf' ) ),
			)
		);

		$this->add_control(
			'loop_only_thumb',
			array(
				'label'        => __( 'Only Posts With A Featured Image', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'loop_empty_text',
			array(
				'label'       => __( 'Message When Nothing Is Found', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Nothing found.', 'elementor-addon' ),
				'label_block' => true,
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'loop_empty_template',
			array(
				'label'       => __( 'No Results Template', 'elementor-addon' ),
				'description' => __( 'Design your own "nothing found" block (image, text, button) as a Container or Section in Templates > Saved Templates, then pick it here. It replaces the message above.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '0',
				'options'     => $this->loop_empty_template_options(),
				'label_block' => true,
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Controls: item template + built-in card
	 * ---------------------------------------------------------- */

	protected function register_loop_item_section() {
		$this->start_controls_section(
			'section_loop_item',
			array(
				'label' => __( 'Item Template', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'loop_template',
			array(
				'label'       => __( 'Template', 'elementor-addon' ),
				'description' => __( 'Pick a Loop Item (from Imagint Addons > Templates, or any Elementor template) to design every item yourself, or keep the built-in card.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '0',
				'options'     => $this->loop_template_options(),
				'label_block' => true,
			)
		);

		$card = array( 'loop_template' => '0' );

		$this->add_control(
			'card_show_image',
			array(
				'label'        => __( 'Image', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'condition'    => $card,
			)
		);

		$sizes = array();
		foreach ( Group_Control_Image_Size::get_all_image_sizes() as $name => $info ) {
			$sizes[ $name ] = ucwords( str_replace( array( '_', '-' ), ' ', $name ) );
		}
		$sizes['full'] = __( 'Full', 'elementor-addon' );

		$this->add_control(
			'card_image_size',
			array(
				'label'     => __( 'Image Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => isset( $sizes['medium_large'] ) ? 'medium_large' : 'large',
				'options'   => $sizes,
				'condition' => $card + array( 'card_show_image' => 'yes' ),
			)
		);

		$this->add_control(
			'card_placeholder',
			array(
				'label'        => __( 'Placeholder When There Is No Image', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $card + array( 'card_show_image' => 'yes' ),
			)
		);

		$this->add_control(
			'card_show_terms',
			array(
				'label'        => __( 'Category Badges', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_term_tax',
			array(
				'label'       => __( 'Taxonomy', 'elementor-addon' ),
				'description' => __( 'Taxonomy slug, for example product_cat for WooCommerce products. If the post has none of these, the first taxonomy with terms is used.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'category',
				'condition'   => $card + array( 'card_show_terms' => 'yes' ),
			)
		);

		$this->add_control(
			'card_show_title',
			array(
				'label'        => __( 'Title', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_title_tag',
			array(
				'label'     => __( 'Title HTML Tag', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'p'    => 'p',
				),
				'condition' => $card + array( 'card_show_title' => 'yes' ),
			)
		);

		$this->add_control(
			'card_show_meta',
			array(
				'label'        => __( 'Meta', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_meta_items',
			array(
				'label'       => __( 'Meta Items', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => array(
					'date'     => __( 'Date', 'elementor-addon' ),
					'author'   => __( 'Author', 'elementor-addon' ),
					'comments' => __( 'Comments', 'elementor-addon' ),
				),
				'default'     => array( 'date' ),
				'condition'   => $card + array( 'card_show_meta' => 'yes' ),
			)
		);

		$this->add_control(
			'card_show_excerpt',
			array(
				'label'        => __( 'Excerpt', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_excerpt_length',
			array(
				'label'     => __( 'Excerpt Length (words)', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 5,
				'max'       => 120,
				'default'   => 20,
				'condition' => $card + array( 'card_show_excerpt' => 'yes' ),
			)
		);

		$this->add_control(
			'card_product_heading',
			array(
				'label'     => __( 'WooCommerce Product Data', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $card,
			)
		);

		$this->add_control(
			'card_product_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'These lines only appear for WooCommerce products. Posts and pages are not affected.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => $card,
			)
		);

		$this->add_control(
			'card_show_price',
			array(
				'label'        => __( 'Price', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_show_rating',
			array(
				'label'        => __( 'Star Rating', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_show_sale_badge',
			array(
				'label'        => __( 'Sale Badge', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_badge_type',
			array(
				'label'     => __( 'Badge Shows', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'text',
				'options'   => array(
					'text'    => __( 'My own text', 'elementor-addon' ),
					'percent' => __( 'The discount in percent', 'elementor-addon' ),
				),
				'condition' => $card + array( 'card_show_sale_badge' => 'yes' ),
			)
		);

		$this->add_control(
			'card_badge_text',
			array(
				'label'     => __( 'Badge Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Sale!', 'elementor-addon' ),
				'condition' => $card + array( 'card_show_sale_badge' => 'yes' ),
			)
		);

		$this->add_control(
			'card_show_stock',
			array(
				'label'        => __( 'Stock Status', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_show_sku',
			array(
				'label'        => __( 'SKU', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_show_button',
			array(
				'label'        => __( 'Read More Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $card,
			)
		);

		$this->add_control(
			'card_button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Read more', 'elementor-addon' ),
				'condition' => $card + array( 'card_show_button' => 'yes' ),
			)
		);

		$this->add_control(
			'card_link_all',
			array(
				'label'        => __( 'Whole Card Is A Link', 'elementor-addon' ),
				'description'  => __( 'The title link is stretched over the card. The button then becomes plain text.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => $card,
			)
		);

		$this->end_controls_section();
	}
}
