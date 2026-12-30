<?php
/**
 * Product Filters Widget
 *
 * A filter panel for a Loop Grid or Loop Carousel that lists WooCommerce products,
 * without reloading the page - the part of Elementor Pro's Products filtering that
 * the Loop Taxonomy Filter (terms only) does not cover:
 *
 *  - a price range slider (two handles, with min / max boxes),
 *  - product attributes (colour swatches, size buttons or a checkbox list),
 *  - "In stock only" and "On sale" switches,
 *  - live product counts next to each attribute option ("Red (12)"), worked out with every
 *    other filter applied, and
 *  - an Active Filters bar: one chip per chosen filter (click to remove it) and a "Clear all" button.
 *
 * Link it to the loop widget with a CSS ID, exactly like the Loop Taxonomy Filter:
 * give the Loop Grid / Carousel a CSS ID (Advanced > CSS ID) and type the same ID here.
 *
 * The browser only sends the chosen values. The server reads the loop widget's saved
 * settings and adds them on top (see Imagint_Loop_Ajax and Imagint_Product_Filter).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Product_Filter_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_product_filter';
	}

	public function get_title() {
		return __( 'WooCommerce Product Filters', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-filter';
	}

	public function get_keywords() {
		return array( 'product', 'filter', 'price', 'slider', 'range', 'attribute', 'color', 'size', 'swatch', 'stock', 'sale', 'woocommerce', 'shop', 'loop', 'grid' );
	}

	public function get_script_depends(): array {
		return array( 'product-filter-script' );
	}

	public function get_style_depends(): array {
		return array( 'product-filter-style' );
	}

	/** Product attributes of the shop: taxonomy slug (pa_color) => label. */
	private function attribute_options() {
		$options = array();
		if ( function_exists( 'wc_get_attribute_taxonomies' ) && function_exists( 'wc_attribute_taxonomy_name' ) ) {
			foreach ( (array) wc_get_attribute_taxonomies() as $attribute ) {
				$options[ wc_attribute_taxonomy_name( $attribute->attribute_name ) ] = $attribute->attribute_label;
			}
		}
		return $options;
	}

	protected function register_controls() {

		/* ---------------- Content: linked loop ---------------- */
		$this->start_controls_section(
			'section_target',
			array(
				'label' => __( 'Filter', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'target_id',
			array(
				'label'       => __( 'Loop Widget CSS ID', 'elementor-addon' ),
				'description' => __( 'Give your Loop Grid or Loop Carousel a CSS ID (its Advanced tab > CSS ID) and type the same ID here. Leave empty to filter the first loop widget on the page. The loop must list Products.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'my-products',
				'label_block' => true,
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: price ---------------- */
		$this->start_controls_section(
			'section_price',
			array(
				'label' => __( 'Price', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_price',
			array(
				'label'        => __( 'Show Price Slider', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'price_title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Price', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'show_price' => 'yes' ),
			)
		);

		$this->add_control(
			'price_boxes',
			array(
				'label'        => __( 'Show Min / Max Boxes', 'elementor-addon' ),
				'description'  => __( 'Number boxes visitors can type into. Off shows the chosen range as text instead.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_price' => 'yes' ),
			)
		);

		$this->add_control(
			'price_step',
			array(
				'label'       => __( 'Step', 'elementor-addon' ),
				'description' => __( 'How much one move of the slider changes the price.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 1,
				'min'         => 0.01,
				'step'        => 0.01,
				'condition'   => array( 'show_price' => 'yes' ),
			)
		);

		$this->add_control(
			'price_min',
			array(
				'label'       => __( 'Lowest Price', 'elementor-addon' ),
				'description' => __( 'Leave empty to use the cheapest product in the shop.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'condition'   => array( 'show_price' => 'yes' ),
			)
		);

		$this->add_control(
			'price_max',
			array(
				'label'       => __( 'Highest Price', 'elementor-addon' ),
				'description' => __( 'Leave empty to use the most expensive product in the shop.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'condition'   => array( 'show_price' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: stock & sale ---------------- */
		$this->start_controls_section(
			'section_avail',
			array(
				'label' => __( 'Stock & Sale', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'avail_title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Availability', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'show_stock',
			array(
				'label'        => __( 'Show "In Stock Only"', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'stock_label',
			array(
				'label'       => __( 'In Stock Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'In stock only', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'show_stock' => 'yes' ),
			)
		);

		$this->add_control(
			'show_sale',
			array(
				'label'        => __( 'Show "On Sale"', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'sale_label',
			array(
				'label'       => __( 'On Sale Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'On sale', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'show_sale' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: attributes ---------------- */
		$this->start_controls_section(
			'section_attributes',
			array(
				'label' => __( 'Attributes', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$options = $this->attribute_options();

		if ( ! $options ) {
			$this->add_control(
				'attributes_note',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => __( 'No product attributes yet. Create them in Products > Attributes (for example Color and Size), add terms, then use them on your products.', 'elementor-addon' ),
					'content_classes' => 'elementor-descriptor',
				)
			);
		}

		$repeater = new Repeater();

		$repeater->add_control(
			'attribute',
			array(
				'label'       => __( 'Attribute', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $options,
				'default'     => $options ? (string) key( $options ) : '',
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'description' => __( 'Leave empty to use the attribute name.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'display',
			array(
				'label'       => __( 'Show As', 'elementor-addon' ),
				'description' => __( 'Colour swatches need a colour on each term (Products > Attributes > Configure terms) or a colour name such as "red". A term without a colour is shown as a text button.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'buttons',
				'options'     => array(
					'swatch'   => __( 'Colour swatches', 'elementor-addon' ),
					'buttons'  => __( 'Text buttons (sizes)', 'elementor-addon' ),
					'checkbox' => __( 'Checkbox list', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'show_count',
			array(
				'label'        => __( 'Show Product Count', 'elementor-addon' ),
				'description'  => __( 'Shows how many products each option gives, for example "Red (12)". The numbers update as other filters change. Colour swatches show it as a small badge.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'attributes',
			array(
				'label'       => __( 'Attribute Filters', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title || attribute }}}',
				'prevent_empty' => false,
			)
		);

		$this->add_control(
			'hide_empty',
			array(
				'label'        => __( 'Hide Terms Without Products', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'count_style',
			array(
				'label'   => __( 'Count Format', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'paren',
				'options' => array(
					'paren' => __( 'In brackets: Red (12)', 'elementor-addon' ),
					'plain' => __( 'Plain: Red 12', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'zero_mode',
			array(
				'label'       => __( 'Options With 0 Products', 'elementor-addon' ),
				'description' => __( 'Applies to attributes that show a count. An option the visitor has already chosen always stays.', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'dim',
				'options'     => array(
					'dim'  => __( 'Dim and disable', 'elementor-addon' ),
					'hide' => __( 'Hide', 'elementor-addon' ),
					'show' => __( 'Leave as they are', 'elementor-addon' ),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: active filters ---------------- */
		$this->start_controls_section(
			'section_active',
			array(
				'label' => __( 'Active Filters', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_active',
			array(
				'label'        => __( 'Show Active Filters', 'elementor-addon' ),
				'description'  => __( 'A bar with one chip for every chosen filter (click a chip to remove it) and a Clear all button. It appears once a filter is chosen. It replaces the Reset button.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'active_title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'description' => __( 'Leave empty for no title.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Active filters', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'show_active' => 'yes' ),
			)
		);

		$this->add_control(
			'chip_group_name',
			array(
				'label'        => __( 'Show Group Name In Chips', 'elementor-addon' ),
				'description'  => __( 'On: "Color: Red". Off: "Red".', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_active' => 'yes' ),
			)
		);

		$this->add_control(
			'clear_text',
			array(
				'label'       => __( 'Clear All Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Clear all', 'elementor-addon' ),
				'condition'   => array( 'show_active' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: behaviour ---------------- */
		$this->start_controls_section(
			'section_behavior',
			array(
				'label' => __( 'Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'apply_mode',
			array(
				'label'   => __( 'Update The List', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'instant',
				'options' => array(
					'instant' => __( 'As soon as something changes', 'elementor-addon' ),
					'button'  => __( 'When the visitor clicks Apply', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'apply_text',
			array(
				'label'     => __( 'Apply Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Apply filters', 'elementor-addon' ),
				'condition' => array( 'apply_mode' => 'button' ),
			)
		);

		$this->add_control(
			'show_reset',
			array(
				'label'        => __( 'Show Reset Button', 'elementor-addon' ),
				'description'  => __( 'Appears once a filter is chosen. Not used while Active Filters is on: its Clear all button does the same.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_active!' => 'yes' ),
			)
		);

		$this->add_control(
			'reset_text',
			array(
				'label'     => __( 'Reset Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Reset filters', 'elementor-addon' ),
				'condition' => array(
					'show_reset'  => 'yes',
					'show_active!' => 'yes',
				),
			)
		);

		$this->add_control(
			'collapsible',
			array(
				'label'        => __( 'Collapsible Groups', 'elementor-addon' ),
				'description'  => __( 'Visitors can fold each group by clicking its title.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'url_sync',
			array(
				'label'        => __( 'Sync With URL', 'elementor-addon' ),
				'description'  => __( 'Keeps the chosen filters in the page address (for example ?pf_color=red&pf_max=200) so a refresh or a shared link shows the same list.', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'url_prefix',
			array(
				'label'       => __( 'URL Prefix', 'elementor-addon' ),
				'description' => __( 'Use a different prefix for each Product Filters widget on the same page.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'pf',
				'condition'   => array( 'url_sync' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Drawer on small screens ---------------- */
		$this->start_controls_section(
			'section_drawer',
			array(
				'label' => __( 'Mobile Drawer', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'mobile_drawer',
			array(
				'label'        => __( 'Filters In A Drawer On Small Screens', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'On small screens the filters hide behind a "Filters" button and slide in from the side. The list of products stays in view. The editor always shows the filters open, so you can style them.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'drawer_breakpoint',
			array(
				'label'     => __( 'Use The Drawer On', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '767',
				'options'   => array(
					'767'  => __( 'Mobile (up to 767 px)', 'elementor-addon' ),
					'1024' => __( 'Tablet and mobile (up to 1024 px)', 'elementor-addon' ),
				),
				'condition' => array( 'mobile_drawer' => 'yes' ),
			)
		);

		$this->add_control(
			'drawer_side',
			array(
				'label'     => __( 'Slides In From', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'left',
				'options'   => array(
					'left'   => __( 'The left', 'elementor-addon' ),
					'right'  => __( 'The right', 'elementor-addon' ),
					'bottom' => __( 'The bottom', 'elementor-addon' ),
				),
				'condition' => array( 'mobile_drawer' => 'yes' ),
			)
		);

		$this->add_control(
			'drawer_button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Filters', 'elementor-addon' ),
				'condition' => array( 'mobile_drawer' => 'yes' ),
			)
		);

		$this->add_control(
			'drawer_done_text',
			array(
				'label'     => __( 'Close Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Show results', 'elementor-addon' ),
				'condition' => array( 'mobile_drawer' => 'yes' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_drawer',
			array(
				'label'     => __( 'Mobile Drawer', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'mobile_drawer' => 'yes' ),
			)
		);

		$this->add_control(
			'drawer_bg',
			array(
				'label'     => __( 'Drawer Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf.is-drawer' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'drawer_btn_color',
			array(
				'label'     => __( 'Button Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf-drawer-toggle, {{WRAPPER}} .ipf-drawer-done' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'drawer_btn_bg',
			array(
				'label'     => __( 'Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf-drawer-toggle, {{WRAPPER}} .ipf-drawer-done' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'drawer_width',
			array(
				'label'      => __( 'Drawer Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 240, 'max' => 600 ),
					'vw' => array( 'min' => 50, 'max' => 100 ),
				),
				'selectors'  => array( '{{WRAPPER}} .ipf.is-drawer' => '--ipf-drawer-w: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->register_style_controls();
	}

	private function register_style_controls() {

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
				'label'     => __( 'Groups Go', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'column',
				'options'   => array(
					'column' => __( 'Top to bottom', 'elementor-addon' ),
					'row'    => __( 'Side by side', 'elementor-addon' ),
				),
				'selectors' => array( '{{WRAPPER}} .ipf' => 'flex-direction: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'group_gap',
			array(
				'label'      => __( 'Space Between Groups', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipf' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'option_gap',
			array(
				'label'      => __( 'Space Between Options', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipf-options' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: titles ---------------- */
		$this->start_controls_section(
			'section_style_titles',
			array(
				'label' => __( 'Group Titles', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'selector' => '{{WRAPPER}} .ipf-title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'title_gap',
			array(
				'label'      => __( 'Space Under Title', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipf-title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: price ---------------- */
		$this->start_controls_section(
			'section_style_price',
			array(
				'label' => __( 'Price Slider', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'track_color',
			array(
				'label'     => __( 'Track', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf' => '--ipf-track: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'range_color',
			array(
				'label'     => __( 'Chosen Range', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf' => '--ipf-range: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'thumb_color',
			array(
				'label'     => __( 'Handles', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf' => '--ipf-thumb: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'thumb_size',
			array(
				'label'      => __( 'Handle Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipf' => '--ipf-thumb-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'num_typo',
				'label'     => __( 'Values Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ipf-num, {{WRAPPER}} .ipf-out',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'num_color',
			array(
				'label'     => __( 'Values Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf-num, {{WRAPPER}} .ipf-out' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'num_bg',
			array(
				'label'     => __( 'Boxes Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf-num' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'price_boxes' => 'yes' ),
			)
		);

		$this->add_control(
			'num_border',
			array(
				'label'     => __( 'Boxes Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf-num' => 'border-color: {{VALUE}};' ),
				'condition' => array( 'price_boxes' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'num_radius',
			array(
				'label'      => __( 'Boxes Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipf-num' => 'border-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'price_boxes' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: buttons ---------------- */
		$this->start_controls_section(
			'section_style_chips',
			array(
				'label' => __( 'Option Buttons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'chip_typo',
				'selector' => '{{WRAPPER}} .ipf-chip',
			)
		);

		$states = array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '{{WRAPPER}} .ipf-chip' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), '{{WRAPPER}} .ipf-chip:hover, {{WRAPPER}} .ipf-chip:focus-visible' ),
			'active' => array( __( 'Chosen', 'elementor-addon' ), '{{WRAPPER}} .ipf-chip.is-active' ),
		);

		$this->start_controls_tabs( 'chip_tabs' );

		foreach ( $states as $key => $state ) {
			$this->start_controls_tab( 'chip_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'chip_color_' . $key,
				array(
					'label'     => __( 'Text', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'chip_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'chip_border_color_' . $key,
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
				'name'      => 'chip_border',
				'selector'  => '{{WRAPPER}} .ipf-chip',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'chip_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ipf-chip' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'chip_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ipf-chip' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: swatches ---------------- */
		$this->start_controls_section(
			'section_style_swatches',
			array(
				'label' => __( 'Colour Swatches', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'swatch_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 16, 'max' => 64 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipf' => '--ipf-sw: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'swatch_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 32 ),
					'%'  => array( 'min' => 0, 'max' => 50 ),
				),
				'selectors'  => array( '{{WRAPPER}} .ipf' => '--ipf-sw-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'swatch_border',
			array(
				'label'     => __( 'Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf' => '--ipf-sw-border: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'swatch_ring',
			array(
				'label'     => __( 'Chosen Ring', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf' => '--ipf-sw-ring: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: checkboxes ---------------- */
		$this->start_controls_section(
			'section_style_checks',
			array(
				'label' => __( 'Checkboxes', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'check_typo',
				'selector' => '{{WRAPPER}} .ipf-check',
			)
		);

		$this->add_control(
			'check_color',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf-check' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'check_accent',
			array(
				'label'     => __( 'Tick Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf-check input' => 'accent-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: action buttons ---------------- */
		$this->start_controls_section(
			'section_style_actions',
			array(
				'label' => __( 'Apply & Reset Buttons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'action_typo',
				'selector' => '{{WRAPPER}} .ipf-apply, {{WRAPPER}} .ipf-reset',
			)
		);

		$this->add_control(
			'apply_color',
			array(
				'label'     => __( 'Apply Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf .ipf-apply' => 'color: {{VALUE}};' ),
				'condition' => array( 'apply_mode' => 'button' ),
			)
		);

		$this->add_control(
			'apply_bg',
			array(
				'label'     => __( 'Apply Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf .ipf-apply' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
				'condition' => array( 'apply_mode' => 'button' ),
			)
		);

		$this->add_control(
			'reset_color',
			array(
				'label'     => __( 'Reset Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf .ipf-reset' => 'color: {{VALUE}};' ),
				'condition' => array(
					'show_reset'  => 'yes',
					'show_active!' => 'yes',
				),
			)
		);

		$this->add_responsive_control(
			'action_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipf-apply, {{WRAPPER}} .ipf-reset' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: option counts ---------------- */
		$this->start_controls_section(
			'section_style_count',
			array(
				'label' => __( 'Option Counts', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'count_typo',
				'selector' => '{{WRAPPER}} .ipf-count',
			)
		);

		$this->add_control(
			'count_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf .ipf-count:not(.ipf-count--badge)' => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);

		$this->add_control(
			'count_badge_bg',
			array(
				'label'     => __( 'Swatch Badge Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf' => '--ipf-badge-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'count_badge_color',
			array(
				'label'     => __( 'Swatch Badge Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf' => '--ipf-badge-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: active filters ---------------- */
		$this->start_controls_section(
			'section_style_active',
			array(
				'label'     => __( 'Active Filters', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_active' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'active_gap',
			array(
				'label'      => __( 'Space Between Chips', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipf-fchips' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'active_title_typo',
				'label'     => __( 'Title Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ipf-active-title',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'active_title_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf-active-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'fchip_typo',
				'label'     => __( 'Chip Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ipf .ipf-fchip',
				'separator' => 'before',
			)
		);

		$fstates = array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '{{WRAPPER}} .ipf .ipf-fchip' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), '{{WRAPPER}} .ipf .ipf-fchip:hover, {{WRAPPER}} .ipf .ipf-fchip:focus-visible' ),
		);

		$this->start_controls_tabs( 'fchip_tabs' );

		foreach ( $fstates as $key => $state ) {
			$this->start_controls_tab( 'fchip_tab_' . $key, array( 'label' => $state[0] ) );

			$this->add_control(
				'fchip_color_' . $key,
				array(
					'label'     => __( 'Text', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'fchip_bg_' . $key,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $state[1] => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'fchip_border_color_' . $key,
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
			'fchip_x_color',
			array(
				'label'     => __( 'Remove Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf .ipf-fchip-x' => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);

		$this->add_responsive_control(
			'fchip_radius',
			array(
				'label'      => __( 'Chip Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .ipf .ipf-fchip' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'fchip_padding',
			array(
				'label'      => __( 'Chip Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ipf .ipf-fchip' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'clear_typo',
				'label'     => __( 'Clear All Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .ipf .ipf-clear',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'clear_color',
			array(
				'label'     => __( 'Clear All Text', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ipf .ipf-clear' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------- */

	/** Terms of one attribute in the order WooCommerce is set to use for it. */
	private function attribute_terms( $taxonomy, $hide_empty ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => $hide_empty,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return array();
		}

		$sort = 'name';
		foreach ( (array) wc_get_attribute_taxonomies() as $attribute ) {
			if ( wc_attribute_taxonomy_name( $attribute->attribute_name ) === $taxonomy ) {
				$sort = (string) $attribute->attribute_orderby;
				break;
			}
		}

		if ( 'menu_order' === $sort ) {
			// The order set by dragging terms in Products > Attributes > Configure terms (S, M, L ...).
			usort(
				$terms,
				function ( $a, $b ) use ( $taxonomy ) {
					$oa = (int) get_term_meta( $a->term_id, 'order_' . $taxonomy, true );
					$ob = (int) get_term_meta( $b->term_id, 'order_' . $taxonomy, true );
					return ( $oa === $ob ) ? strnatcasecmp( $a->name, $b->name ) : ( $oa < $ob ? -1 : 1 );
				}
			);
		} elseif ( 'name_num' === $sort ) {
			usort(
				$terms,
				function ( $a, $b ) {
					return strnatcasecmp( $a->name, $b->name );
				}
			);
		}

		return $terms;
	}

	/** Opens a group: a <details> element (foldable) or a plain div, with its title. */
	private function open_group( $title, $collapsible, $classes, $attrs = '' ) {
		$tag = $collapsible ? 'details' : 'div';
		echo '<' . $tag . ' class="ipf-group ' . esc_attr( $classes ) . '"' . ( $collapsible ? ' open' : '' ) . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is built from escaped parts by the caller.
		if ( '' !== $title ) {
			echo '<' . ( $collapsible ? 'summary' : 'div' ) . ' class="ipf-title">' . esc_html( $title ) . '</' . ( $collapsible ? 'summary' : 'div' ) . '>';
		}
		echo '<div class="ipf-body">';
	}

	private function close_group( $collapsible ) {
		echo '</div></' . ( $collapsible ? 'details' : 'div' ) . '>';
	}

	protected function render() {
		$s       = $this->get_settings_for_display();
		$editing = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( ! class_exists( 'Imagint_Product_Filter' ) || ! Imagint_Product_Filter::is_available() ) {
			if ( $editing ) {
				echo '<p class="ipf-note">' . esc_html__( 'Product Filters need WooCommerce. Install and activate it first.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$collapsible = 'yes' === ( isset( $s['collapsible'] ) ? $s['collapsible'] : 'yes' );
		$mode        = ( isset( $s['apply_mode'] ) && 'button' === $s['apply_mode'] ) ? 'button' : 'instant';
		$hide_empty  = 'yes' === ( isset( $s['hide_empty'] ) ? $s['hide_empty'] : 'yes' );

		$url_prefix = '';
		if ( 'yes' === ( isset( $s['url_sync'] ) ? $s['url_sync'] : '' ) ) {
			$url_prefix = sanitize_key( isset( $s['url_prefix'] ) ? $s['url_prefix'] : '' );
			$url_prefix = $url_prefix ? $url_prefix : 'pf';
		}

		$symbol = wp_strip_all_tags( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) );

		// Price bounds first: the wrapper carries them for the script.
		$show_price = 'yes' === ( isset( $s['show_price'] ) ? $s['show_price'] : 'yes' );
		$step       = max( 0.01, (float) ( isset( $s['price_step'] ) && '' !== $s['price_step'] ? $s['price_step'] : 1 ) );
		$lo         = null;
		$hi         = null;
		if ( $show_price ) {
			$auto = Imagint_Product_Filter::price_bounds();
			$lo   = ( isset( $s['price_min'] ) && '' !== $s['price_min'] ) ? (float) $s['price_min'] : ( $auto ? (float) $auto[0] : null );
			$hi   = ( isset( $s['price_max'] ) && '' !== $s['price_max'] ) ? (float) $s['price_max'] : ( $auto ? (float) $auto[1] : null );
			if ( null !== $lo && null !== $hi ) {
				// Whole steps, so the handles can reach both ends.
				$lo = floor( $lo / $step ) * $step;
				$hi = ceil( $hi / $step ) * $step;
			}
			if ( null === $lo || null === $hi || $hi <= $lo ) {
				$lo = null;
				$hi = null;
			}
		}

		$count_style = ( isset( $s['count_style'] ) && 'plain' === $s['count_style'] ) ? 'plain' : 'paren';
		$zero_mode   = ( isset( $s['zero_mode'] ) && in_array( $s['zero_mode'], array( 'hide', 'show' ), true ) ) ? $s['zero_mode'] : 'dim';
		$show_active = 'yes' === ( isset( $s['show_active'] ) ? $s['show_active'] : 'yes' );
		$group_name  = 'yes' === ( isset( $s['chip_group_name'] ) ? $s['chip_group_name'] : 'yes' );

		// Words the script needs for the chips (it cannot call __()).
		$i18n = array(
			/* translators: %s: a price such as $20 */
			'from'   => __( 'From %s', 'elementor-addon' ),
			/* translators: %s: a price such as $150 */
			'upto'   => __( 'Up to %s', 'elementor-addon' ),
			/* translators: %s: the filter, for example "Color: Red" */
			'remove' => __( 'Remove filter: %s', 'elementor-addon' ),
			'price'  => ( isset( $s['price_title'] ) && '' !== trim( (string) $s['price_title'] ) ) ? (string) $s['price_title'] : __( 'Price', 'elementor-addon' ),
		);

		$this->add_render_attribute(
			'wrap',
			array(
				'class'           => array( 'ipf', 'ipf--count-' . $count_style ),
				'role'            => 'group',
				'aria-label'      => __( 'Product filters', 'elementor-addon' ),
				'data-zero'       => $zero_mode,
				'data-group-name' => $group_name ? '1' : '0',
				'data-i18n'       => wp_json_encode( $i18n ),
				'data-target'    => isset( $s['target_id'] ) ? trim( (string) $s['target_id'] ) : '',
				'data-ajax-url'  => admin_url( 'admin-ajax.php' ),
				'data-mode'      => $mode,
				'data-url-prefix' => $url_prefix,
				'data-currency'  => $symbol,
				'data-currency-pos' => (string) get_option( 'woocommerce_currency_pos', 'left' ),
			)
		);
		if ( null !== $lo ) {
			$this->add_render_attribute(
				'wrap',
				array(
					'data-min'  => $lo,
					'data-max'  => $hi,
					'data-step' => $step,
				)
			);
		}

		if ( 'yes' === ( isset( $s['mobile_drawer'] ) ? $s['mobile_drawer'] : '' ) && ! $editing ) {
			$this->add_render_attribute(
				'wrap',
				array(
					'data-drawer'       => in_array( (string) $s['drawer_breakpoint'], array( '767', '1024' ), true ) ? (string) $s['drawer_breakpoint'] : '767',
					'data-drawer-side'  => in_array( (string) $s['drawer_side'], array( 'left', 'right', 'bottom' ), true ) ? (string) $s['drawer_side'] : 'left',
					'data-drawer-label' => '' !== trim( (string) $s['drawer_button_text'] ) ? (string) $s['drawer_button_text'] : __( 'Filters', 'elementor-addon' ),
					'data-drawer-done'  => '' !== trim( (string) $s['drawer_done_text'] ) ? (string) $s['drawer_done_text'] : __( 'Show results', 'elementor-addon' ),
					'data-drawer-close' => __( 'Close filters', 'elementor-addon' ),
				)
			);
		}

		$drawn = 0;
		?>
		<div <?php $this->print_render_attribute_string( 'wrap' ); ?>>
			<?php
			/* ---------- Active filters ---------- */
			if ( $show_active ) {
				$active_title = isset( $s['active_title'] ) ? trim( (string) $s['active_title'] ) : '';
				$clear_text   = ! empty( $s['clear_text'] ) ? (string) $s['clear_text'] : __( 'Clear all', 'elementor-addon' );

				echo '<div class="ipf-active" role="group" aria-label="' . esc_attr__( 'Active filters', 'elementor-addon' ) . '"' . ( $editing ? '' : ' hidden' ) . '>';
				if ( '' !== $active_title ) {
					echo '<span class="ipf-active-title">' . esc_html( $active_title ) . '</span>';
				}
				echo '<ul class="ipf-fchips" aria-live="polite" aria-relevant="additions removals">';
				if ( $editing ) {
					// A sample so the Style tab has something to show. The script never touches it in the editor.
					foreach ( array( __( 'Color: Red', 'elementor-addon' ), __( 'Size: M', 'elementor-addon' ) ) as $sample ) {
						echo '<li><button type="button" class="ipf-fchip"><span class="ipf-fchip-t">' . esc_html( $sample ) . '</span><span class="ipf-fchip-x" aria-hidden="true"></span></button></li>';
					}
				}
				echo '</ul>';
				echo '<button type="button" class="ipf-clear">' . esc_html( $clear_text ) . '</button>';
				echo '</div>';
			}

			/* ---------- Price ---------- */
			if ( null !== $lo ) {
				++$drawn;
				$boxes = 'yes' === ( isset( $s['price_boxes'] ) ? $s['price_boxes'] : 'yes' );
				$this->open_group( isset( $s['price_title'] ) ? (string) $s['price_title'] : '', $collapsible, 'ipf-group--price' );
				?>
				<div class="ipf-range" style="--ipf-from:0%;--ipf-to:100%">
					<div class="ipf-track"><span class="ipf-fill"></span></div>
					<input type="range" class="ipf-r ipf-r--min" min="<?php echo esc_attr( $lo ); ?>" max="<?php echo esc_attr( $hi ); ?>" step="<?php echo esc_attr( $step ); ?>" value="<?php echo esc_attr( $lo ); ?>" aria-label="<?php esc_attr_e( 'Minimum price', 'elementor-addon' ); ?>">
					<input type="range" class="ipf-r ipf-r--max" min="<?php echo esc_attr( $lo ); ?>" max="<?php echo esc_attr( $hi ); ?>" step="<?php echo esc_attr( $step ); ?>" value="<?php echo esc_attr( $hi ); ?>" aria-label="<?php esc_attr_e( 'Maximum price', 'elementor-addon' ); ?>">
				</div>
				<?php if ( $boxes ) : ?>
					<div class="ipf-values">
						<label class="ipf-box"><span class="ipf-cur"><?php echo esc_html( $symbol ); ?></span><input type="number" class="ipf-num ipf-num--min" inputmode="decimal" min="<?php echo esc_attr( $lo ); ?>" max="<?php echo esc_attr( $hi ); ?>" step="<?php echo esc_attr( $step ); ?>" value="<?php echo esc_attr( $lo ); ?>" aria-label="<?php esc_attr_e( 'Minimum price', 'elementor-addon' ); ?>"></label>
						<span class="ipf-dash" aria-hidden="true">&ndash;</span>
						<label class="ipf-box"><span class="ipf-cur"><?php echo esc_html( $symbol ); ?></span><input type="number" class="ipf-num ipf-num--max" inputmode="decimal" min="<?php echo esc_attr( $lo ); ?>" max="<?php echo esc_attr( $hi ); ?>" step="<?php echo esc_attr( $step ); ?>" value="<?php echo esc_attr( $hi ); ?>" aria-label="<?php esc_attr_e( 'Maximum price', 'elementor-addon' ); ?>"></label>
					</div>
				<?php else : ?>
					<div class="ipf-out" aria-live="polite"></div>
				<?php endif; ?>
				<?php
				$this->close_group( $collapsible );
			} elseif ( $show_price && $editing ) {
				echo '<p class="ipf-note">' . esc_html__( 'The price slider appears once the shop has products with different prices.', 'elementor-addon' ) . '</p>';
			}

			/* ---------- Stock & sale ---------- */
			$show_stock = 'yes' === ( isset( $s['show_stock'] ) ? $s['show_stock'] : 'yes' );
			$show_sale  = 'yes' === ( isset( $s['show_sale'] ) ? $s['show_sale'] : 'yes' );
			if ( $show_stock || $show_sale ) {
				++$drawn;
				$this->open_group( isset( $s['avail_title'] ) ? (string) $s['avail_title'] : '', $collapsible, 'ipf-group--avail' );
				echo '<div class="ipf-options ipf-options--list">';
				if ( $show_stock ) {
					$label = ! empty( $s['stock_label'] ) ? $s['stock_label'] : __( 'In stock only', 'elementor-addon' );
					echo '<label class="ipf-check"><input type="checkbox" data-role="stock" data-label="' . esc_attr( $label ) . '"><span class="ipf-label">' . esc_html( $label ) . '</span></label>';
				}
				if ( $show_sale ) {
					$label = ! empty( $s['sale_label'] ) ? $s['sale_label'] : __( 'On sale', 'elementor-addon' );
					echo '<label class="ipf-check"><input type="checkbox" data-role="sale" data-label="' . esc_attr( $label ) . '"><span class="ipf-label">' . esc_html( $label ) . '</span></label>';
				}
				echo '</div>';
				$this->close_group( $collapsible );
			}

			/* ---------- Attributes ---------- */
			$known = wc_get_attribute_taxonomy_names();
			foreach ( (array) ( isset( $s['attributes'] ) ? $s['attributes'] : array() ) as $item ) {
				$taxonomy = isset( $item['attribute'] ) ? sanitize_key( $item['attribute'] ) : '';
				if ( ! $taxonomy || ! in_array( $taxonomy, $known, true ) ) {
					continue;
				}
				$terms = $this->attribute_terms( $taxonomy, $hide_empty );
				if ( ! $terms ) {
					if ( $editing ) {
						echo '<p class="ipf-note">' . esc_html( sprintf( /* translators: %s: attribute name */ __( 'No terms with products for "%s" yet.', 'elementor-addon' ), wc_attribute_label( $taxonomy ) ) ) . '</p>';
					}
					continue;
				}

				++$drawn;
				$display = ( isset( $item['display'] ) && in_array( $item['display'], array( 'swatch', 'buttons', 'checkbox' ), true ) ) ? $item['display'] : 'buttons';
				$counts  = 'yes' === ( isset( $item['show_count'] ) ? $item['show_count'] : '' );
				$title   = ( isset( $item['title'] ) && '' !== trim( (string) $item['title'] ) ) ? (string) $item['title'] : wc_attribute_label( $taxonomy );

				$this->open_group( $title, $collapsible, 'ipf-group--attr', ' data-attr="' . esc_attr( $taxonomy ) . '" data-display="' . esc_attr( $display ) . '" data-title="' . esc_attr( $title ) . '"' . ( $counts ? ' data-counts="1"' : '' ) );
				echo '<div class="ipf-options ipf-options--' . esc_attr( 'checkbox' === $display ? 'list' : $display ) . '">';

				foreach ( $terms as $term ) {
					$n     = number_format_i18n( (int) $term->count );
					$count = $counts ? ' <span class="ipf-count">' . esc_html( $n ) . '</span>' : '';
					$slug  = esc_attr( $term->slug );
					$label = esc_attr( $term->name );

					if ( 'checkbox' === $display ) {
						echo '<label class="ipf-check"><input type="checkbox" data-slug="' . $slug . '" data-label="' . $label . '"><span class="ipf-label">' . esc_html( $term->name ) . '</span>' . $count . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
						continue;
					}

					$color = ( 'swatch' === $display ) ? Imagint_Product_Filter::swatch_color( $term ) : '';
					if ( $color ) {
						$badge = $counts ? '<span class="ipf-count ipf-count--badge" aria-hidden="true">' . esc_html( $n ) . '</span>' : '';
						echo '<button type="button" class="ipf-swatch" data-slug="' . $slug . '" data-label="' . $label . '" aria-pressed="false" title="' . $label . '" style="--ipf-swatch:' . esc_attr( $color ) . '"><span class="ipf-sr">' . esc_html( $term->name ) . '</span>' . $badge . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					} else {
						echo '<button type="button" class="ipf-chip" data-slug="' . $slug . '" data-label="' . $label . '" aria-pressed="false">' . esc_html( $term->name ) . $count . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					}
				}

				echo '</div>';
				$this->close_group( $collapsible );
			}

			if ( ! $drawn ) {
				if ( $editing ) {
					echo '<p class="ipf-note">' . esc_html__( 'Nothing to filter by yet. Turn on the price slider, stock or sale, or add an attribute.', 'elementor-addon' ) . '</p>';
				}
				echo '</div>';
				return;
			}

			/* ---------- Buttons ---------- */
			// With the Active Filters bar on, its Clear all button takes over from the Reset button.
			$show_reset = ! $show_active && 'yes' === ( isset( $s['show_reset'] ) ? $s['show_reset'] : 'yes' );
			if ( 'button' === $mode || $show_reset ) {
				echo '<div class="ipf-actions">';
				if ( 'button' === $mode ) {
					$text = ! empty( $s['apply_text'] ) ? $s['apply_text'] : __( 'Apply filters', 'elementor-addon' );
					echo '<button type="button" class="ipf-apply">' . esc_html( $text ) . '</button>';
				}
				if ( $show_reset ) {
					$text = ! empty( $s['reset_text'] ) ? $s['reset_text'] : __( 'Reset filters', 'elementor-addon' );
					echo '<button type="button" class="ipf-reset"' . ( $editing ? '' : ' hidden' ) . '>' . esc_html( $text ) . '</button>';
				}
				echo '</div>';
			}
			?>
		</div>
		<?php
	}
}
