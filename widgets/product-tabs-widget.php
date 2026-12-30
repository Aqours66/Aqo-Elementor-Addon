<?php
/**
 * WooCommerce Product Tabs Widget
 *
 * The tabs of a product page: Description, Additional information and Reviews,
 * plus your own tabs.
 *
 *  - The standard tabs come from WooCommerce itself, so the review form, the
 *    attribute table and the tabs that other plugins add to products all work.
 *  - Custom tabs: a title with a text, or with any saved Elementor template.
 *  - Layouts: tabs on top, tabs on the side, or an accordion. The tabs can turn
 *    into an accordion on tablet or mobile.
 *  - A link to "#reviews" (for example "3 customer reviews" next to the rating)
 *    opens the Reviews tab and scrolls to it.
 *
 * Which product? The current one (product page, Single Product template, Loop
 * Grid item) or one picked by ID. See Imagint_Product_Context.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Plugin;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Product_Tabs_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;

	public function get_name() {
		return 'imagint_product_tabs';
	}

	public function get_title() {
		return __( 'WooCommerce Product Tabs', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-tabs';
	}

	public function get_keywords() {
		return array( 'product', 'tabs', 'description', 'reviews', 'additional information', 'woocommerce', 'shop', 'accordion', 'attributes' );
	}

	public function get_script_depends() {
		// wc-single-product turns the review form's rating drop-down into clickable stars.
		return array( 'product-tabs-script', 'wc-single-product' );
	}

	public function get_style_depends() {
		return array( 'product-tabs-style' );
	}

	/* ------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------- */

	/** Elementor templates for the custom tabs. */
	private function get_template_options() {
		$options = array( '' => __( '— Select a template —', 'elementor-addon' ) );

		if ( ! post_type_exists( 'elementor_library' ) ) {
			return $options;
		}

		$templates = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		foreach ( $templates as $template ) {
			$options[ $template->ID ] = $template->post_title ? $template->post_title : __( '(no title)', 'elementor-addon' );
		}

		return $options;
	}

	/** Product categories, for "Show On". */
	private function get_category_options() {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return array();
		}
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'id=>name' ) );
		return is_array( $terms ) ? $terms : array();
	}

	/** Whether a custom tab is meant for this product. */
	private function tab_is_for( array $item, $product ) {
		$mode = isset( $item['show_on'] ) ? $item['show_on'] : 'all';
		$id   = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();

		if ( 'products' === $mode ) {
			$ids = wp_parse_id_list( isset( $item['show_products'] ) ? $item['show_products'] : '' );
			return in_array( $id, $ids, true ) || in_array( $product->get_id(), $ids, true );
		}
		if ( 'categories' === $mode ) {
			$mine = array();
			foreach ( wc_get_product_term_ids( $id, 'product_cat' ) as $term_id ) {
				$mine = array_merge( $mine, array( $term_id ), get_ancestors( $term_id, 'product_cat' ) );
			}
			return (bool) array_intersect( array_map( 'intval', $mine ), array_map( 'intval', (array) ( isset( $item['show_categories'] ) ? $item['show_categories'] : array() ) ) );
		}
		return true;
	}

	/** Icon markup for a tab title, or ''. */
	private function icon_html( $icon ) {
		if ( empty( $icon['value'] ) ) {
			return '';
		}
		ob_start();
		\Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		$html = ob_get_clean();
		return $html ? '<span class="imagint-pt__icon" aria-hidden="true">' . $html . '</span>' : '';
	}

	/** Selectors for the tab buttons and the accordion headers (they share one look). */
	private function head( $suffix = '' ) {
		return '{{WRAPPER}} button.imagint-pt__tab' . $suffix . ', {{WRAPPER}} button.imagint-pt__acc' . $suffix;
	}

	private function head_active() {
		return '{{WRAPPER}} button.imagint-pt__tab[aria-selected="true"], {{WRAPPER}} button.imagint-pt__acc[aria-expanded="true"]';
	}

	/* ------------------------------------------------------------
	 * Controls
	 * ---------------------------------------------------------- */

	protected function register_controls() {

		$this->register_product_source_controls();

		/* =====================================================
		 * CONTENT: Layout
		 * =================================================== */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tabs-top',
				'options' => array(
					'tabs-top'  => __( 'Tabs on top', 'elementor-addon' ),
					'tabs-side' => __( 'Tabs on the side', 'elementor-addon' ),
					'accordion' => __( 'Accordion', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'accordion_below',
			array(
				'label'       => __( 'Turn Into An Accordion On', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'mobile',
				'options'     => array(
					'none'   => __( 'Never', 'elementor-addon' ),
					'tablet' => __( 'Tablet and mobile', 'elementor-addon' ),
					'mobile' => __( 'Mobile only', 'elementor-addon' ),
				),
				'description' => __( 'Tabs need room. On small screens an accordion (titles one under the other) is easier to use.', 'elementor-addon' ),
				'condition'   => array( 'layout!' => 'accordion' ),
			)
		);

		$this->add_control(
			'accordion_multiple',
			array(
				'label'        => __( 'Allow Several Open At Once', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'For the accordion: opening one closes the others unless this is on.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'accordion_first_open',
			array(
				'label'        => __( 'Open The First One At Start', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'For the accordion. Tabs always open the first tab.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'read_more',
			array(
				'label'        => __( 'Read More For Long Descriptions', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			)
		);

		$this->add_responsive_control(
			'read_more_height',
			array(
				'label'     => __( 'Collapsed Height', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 80, 'max' => 800 ) ),
				'default'   => array( 'size' => 220, 'unit' => 'px' ),
				'selectors' => array( '{{WRAPPER}} .imagint-pt' => '--pt-clamp: {{SIZE}}px;' ),
				'condition' => array( 'read_more' => 'yes' ),
			)
		);

		$this->add_control(
			'read_more_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Read more', 'elementor-addon' ),
				'condition' => array( 'read_more' => 'yes' ),
			)
		);

		$this->add_control(
			'read_less_text',
			array(
				'label'     => __( 'Button Text When Open', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Show less', 'elementor-addon' ),
				'condition' => array( 'read_more' => 'yes' ),
			)
		);

		$this->add_control(
			'sticky_tabs',
			array(
				'label'        => __( 'Sticky Tab Bar', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
				'prefix_class' => 'imagint-pt-sticky-',
				'description'  => __( 'The tabs stay at the top while the content scrolls. Does nothing if a parent section hides overflow.', 'elementor-addon' ),
				'condition'    => array( 'layout!' => 'accordion' ),
			)
		);

		$this->add_responsive_control(
			'sticky_top',
			array(
				'label'     => __( 'Distance From Top', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
				'selectors' => array( '{{WRAPPER}} .imagint-pt' => '--pt-top: {{SIZE}}px;' ),
				'condition' => array( 'sticky_tabs' => 'yes', 'layout!' => 'accordion' ),
			)
		);

		$this->add_control(
			'sticky_bg',
			array(
				'label'     => __( 'Sticky Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__nav' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'sticky_tabs' => 'yes', 'layout!' => 'accordion' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Standard tabs
		 * =================================================== */
		$this->start_controls_section(
			'section_standard',
			array(
				'label' => __( 'Standard Tabs', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'standard_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'These tabs come from WooCommerce. A tab only shows when the product has something for it: no description text means no Description tab. Leave a title empty to keep the WooCommerce wording.', 'elementor-addon' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$tabs = array(
			'description' => array( __( 'Description', 'elementor-addon' ), __( 'Description', 'elementor-addon' ) ),
			'additional'  => array( __( 'Additional Information', 'elementor-addon' ), __( 'Additional information', 'elementor-addon' ) ),
			'reviews'     => array( __( 'Reviews', 'elementor-addon' ), __( 'Reviews ({count})', 'elementor-addon' ) ),
		);

		foreach ( $tabs as $slug => $info ) {
			$this->add_control(
				'show_' . $slug,
				array(
					'label'        => sprintf(
						/* translators: %s: tab name */
						__( 'Show %s', 'elementor-addon' ),
						$info[0]
					),
					'type'         => Controls_Manager::SWITCHER,
					'label_on'     => __( 'Yes', 'elementor-addon' ),
					'label_off'    => __( 'No', 'elementor-addon' ),
					'return_value' => 'yes',
					'default'      => 'yes',
					'separator'    => 'description' === $slug ? 'before' : 'default',
				)
			);

			$this->add_control(
				'title_' . $slug,
				array(
					'label'       => sprintf(
						/* translators: %s: tab name */
						__( '%s Tab Title', 'elementor-addon' ),
						$info[0]
					),
					'type'        => Controls_Manager::TEXT,
					'placeholder' => $info[1],
					'dynamic'     => array( 'active' => true ),
					'description' => 'reviews' === $slug ? __( 'Type {count} where the number of reviews should show, for example: Reviews ({count}).', 'elementor-addon' ) : '',
					'condition'   => array( 'show_' . $slug => 'yes' ),
				)
			);

			$this->add_control(
				'icon_' . $slug,
				array(
					'label'     => __( 'Icon', 'elementor-addon' ),
					'type'      => Controls_Manager::ICONS,
					'condition' => array( 'show_' . $slug => 'yes' ),
				)
			);
		}

		$this->add_control(
			'show_other',
			array(
				'label'        => __( 'Show Tabs Added By Other Plugins', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Size guides, FAQs, shipping tabs and similar tabs that other plugins or your theme add to products.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'hide_panel_heading',
			array(
				'label'        => __( 'Hide The Repeated Heading In The Panel', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'WooCommerce prints "Description" again above the description text, right under the tab that already says it.', 'elementor-addon' ),
				'selectors'    => array(
					'{{WRAPPER}} .imagint-pt__panel--description > h2:first-child, {{WRAPPER}} .imagint-pt__clamp > h2:first-child, {{WRAPPER}} .imagint-pt__panel--additional_information > h2:first-child' => 'display: none;',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Custom tabs
		 * =================================================== */
		$this->start_controls_section(
			'section_custom',
			array(
				'label' => __( 'Custom Tabs', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'tab_title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Shipping & Returns', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'tab_icon',
			array(
				'label' => __( 'Icon', 'elementor-addon' ),
				'type'  => Controls_Manager::ICONS,
			)
		);

		$repeater->add_control(
			'tab_slug',
			array(
				'label'       => __( 'Link Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'shipping',
				'description' => __( 'A link to #shipping opens this tab. Empty: made from the title.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'show_on',
			array(
				'label'   => __( 'Show On', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => array(
					'all'        => __( 'All products', 'elementor-addon' ),
					'categories' => __( 'Some categories', 'elementor-addon' ),
					'products'   => __( 'Some products', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'show_categories',
			array(
				'label'       => __( 'Categories', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->get_category_options(),
				'description' => __( 'Sub-categories are included.', 'elementor-addon' ),
				'condition'   => array( 'show_on' => 'categories' ),
			)
		);

		$repeater->add_control(
			'show_products',
			array(
				'label'       => __( 'Product IDs', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '12, 48',
				'condition'   => array( 'show_on' => 'products' ),
			)
		);

		$repeater->add_control(
			'content_type',
			array(
				'label'   => __( 'Content', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'editor',
				'options' => array(
					'editor'   => __( 'Text', 'elementor-addon' ),
					'template' => __( 'A saved Elementor template', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'tab_content',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => __( 'Write the text of this tab here. You can use dynamic tags, for example a custom field of the product.', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'content_type' => 'editor' ),
			)
		);

		$repeater->add_control(
			'tab_template',
			array(
				'label'     => __( 'Template', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => $this->get_template_options(),
				'condition' => array( 'content_type' => 'template' ),
			)
		);

		$this->add_control(
			'custom_tabs',
			array(
				'label'       => __( 'Your Own Tabs', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(),
				'title_field' => '{{{ tab_title }}}',
				'description' => __( 'Add tabs of your own to every product, for example Shipping, Size guide or FAQ.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'custom_position',
			array(
				'label'     => __( 'Put Them', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'after',
				'options'   => array(
					'after'  => __( 'After the standard tabs', 'elementor-addon' ),
					'before' => __( 'Before the standard tabs', 'elementor-addon' ),
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Tab titles
		 * =================================================== */
		$this->start_controls_section(
			'style_tabs',
			array(
				'label' => __( 'Tab Titles', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'tab_look',
			array(
				'label'        => __( 'Tab Style', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'underline',
				'options'      => array(
					'underline' => __( 'Underline', 'elementor-addon' ),
					'pills'     => __( 'Pills', 'elementor-addon' ),
					'boxed'     => __( 'Boxed', 'elementor-addon' ),
				),
				'prefix_class' => 'imagint-pt-look-',
				'condition'    => array( 'layout!' => 'accordion' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tab_typography',
				'selector' => $this->head(),
			)
		);

		$this->add_responsive_control(
			'nav_align',
			array(
				'label'                => __( 'Tabs Alignment', 'elementor-addon' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'start',
				'options'              => array(
					'start'   => __( 'Start', 'elementor-addon' ),
					'center'  => __( 'Center', 'elementor-addon' ),
					'end'     => __( 'End', 'elementor-addon' ),
					'stretch' => __( 'Stretch', 'elementor-addon' ),
				),
				'selectors_dictionary' => array(
					'start'   => 'justify-content: flex-start; --pt-grow: 0;',
					'center'  => 'justify-content: center; --pt-grow: 0;',
					'end'     => 'justify-content: flex-end; --pt-grow: 0;',
					'stretch' => 'justify-content: stretch; --pt-grow: 1;',
				),
				'selectors'            => array(
					'{{WRAPPER}} .imagint-pt__nav' => '{{VALUE}}',
				),
				'condition'            => array( 'layout' => 'tabs-top' ),
			)
		);

		$this->add_responsive_control(
			'tab_gap',
			array(
				'label'      => __( 'Space Between Tabs', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'default'    => array( 'size' => 4, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pt' => '--pt-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'tab_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					$this->head() => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'tab_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} button.imagint-pt__tab' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'tab_states' );

		$this->start_controls_tab( 'tab_state_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'tab_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->head() => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tab_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->head() => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_state_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'tab_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->head( ':hover' ) . ', ' . $this->head( ':focus-visible' ) => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tab_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->head( ':hover' ) . ', ' . $this->head( ':focus-visible' ) => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_state_active', array( 'label' => __( 'Active', 'elementor-addon' ) ) );

		$this->add_control(
			'tab_color_active',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->head_active() => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tab_bg_active',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->head_active() => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tab_indicator',
			array(
				'label'     => __( 'Indicator Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pt' => '--pt-ind: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'tab_indicator_w',
			array(
				'label'      => __( 'Indicator Line Thickness', 'elementor-addon' ),
				'conditions' => array(
					'relation' => 'or',
					'terms'    => array(
						array( 'name' => 'tab_look', 'operator' => '===', 'value' => 'underline' ),
						array( 'name' => 'layout', 'operator' => '===', 'value' => 'accordion' ),
					),
				),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'default'    => array( 'size' => 2, 'unit' => 'px' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pt' => '--pt-ind-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'nav_line_color',
			array(
				'label'     => __( 'Line Along The Tabs', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pt' => '--pt-line: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Content panel
		 * =================================================== */
		$this->start_controls_section(
			'style_panel',
			array(
				'label' => __( 'Content', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'panel_typography',
				'selector' => '{{WRAPPER}} .imagint-pt__panel',
			)
		);

		$this->add_control(
			'panel_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pt__panel' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'panel_heading_color',
			array(
				'label'     => __( 'Heading Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pt__panel h1, {{WRAPPER}} .imagint-pt__panel h2, {{WRAPPER}} .imagint-pt__panel h3, {{WRAPPER}} .imagint-pt__panel h4' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'panel_link_color',
			array(
				'label'     => __( 'Link Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pt__panel a:not(.button)' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'panel_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pt__panel' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'default'    => array(
					'top'      => '24',
					'right'    => '0',
					'bottom'   => '24',
					'left'     => '0',
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pt__panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'panel_border',
				'selector' => '{{WRAPPER}} .imagint-pt__panel',
			)
		);

		$this->add_responsive_control(
			'panel_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pt__panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .imagint-pt__panel',
			)
		);

		$this->add_control(
			'star_color',
			array(
				'label'     => __( 'Review Star Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-pt__panel .star-rating span, {{WRAPPER}} .imagint-pt__panel .star-rating::before, {{WRAPPER}} .imagint-pt__panel p.stars a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'style_attributes',
			array(
				'label'     => __( 'Attribute Table', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_additional' => 'yes' ),
			)
		);

		$this->add_control(
			'attr_label_color',
			array(
				'label'     => __( 'Label Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel table.shop_attributes th' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'attr_label_bg',
			array(
				'label'     => __( 'Label Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel table.shop_attributes th' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'attr_value_color',
			array(
				'label'     => __( 'Value Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel table.shop_attributes td' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'attr_stripe_bg',
			array(
				'label'     => __( 'Striped Row Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel table.shop_attributes tr:nth-child(even) th, {{WRAPPER}} .imagint-pt__panel table.shop_attributes tr:nth-child(even) td' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'attr_line_color',
			array(
				'label'     => __( 'Row Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel table.shop_attributes th, {{WRAPPER}} .imagint-pt__panel table.shop_attributes td' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'attr_padding',
			array(
				'label'      => __( 'Cell Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pt__panel table.shop_attributes th, {{WRAPPER}} .imagint-pt__panel table.shop_attributes td' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'style_reviews',
			array(
				'label'     => __( 'Reviews & Form', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_reviews' => 'yes' ),
			)
		);

		$this->add_control(
			'review_author_color',
			array(
				'label'     => __( 'Author Name Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .woocommerce-review__author' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'review_card_bg',
			array(
				'label'     => __( 'Review Card Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-text' => 'background-color: {{VALUE}}; padding: 14px 16px;' ),
			)
		);

		$this->add_control(
			'review_card_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-text' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'review_field_heading',
			array(
				'label'     => __( 'Form Fields', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'field_text_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form textarea, {{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form input[type="text"], {{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form input[type="email"]' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'field_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form textarea, {{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form input[type="text"], {{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form input[type="email"]' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'field_border',
			array(
				'label'     => __( 'Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form textarea, {{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form input[type="text"], {{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form input[type="email"]' => 'border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'field_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form textarea, {{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form input[type="text"], {{WRAPPER}} .imagint-pt__panel .woocommerce-Reviews .comment-form input[type="email"]' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'review_button_heading',
			array(
				'label'     => __( 'Submit Button', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'submit_typography',
				'selector' => '{{WRAPPER}} .imagint-pt__panel #respond input#submit',
			)
		);

		$this->add_control(
			'submit_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel #respond input#submit' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'submit_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel #respond input#submit' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'submit_color_hover',
			array(
				'label'     => __( 'Hover Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel #respond input#submit:hover, {{WRAPPER}} .imagint-pt__panel #respond input#submit:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'submit_bg_hover',
			array(
				'label'     => __( 'Hover Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-pt__panel #respond input#submit:hover, {{WRAPPER}} .imagint-pt__panel #respond input#submit:focus-visible' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'submit_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-pt__panel #respond input#submit' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Accordion
		 * =================================================== */
		$this->start_controls_section(
			'style_accordion',
			array(
				'label' => __( 'Accordion', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'accordion_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'These settings apply when the widget is an accordion. The title colors and typography come from "Tab Titles".', 'elementor-addon' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->add_responsive_control(
			'acc_gap',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 0, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-pt__panels' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'acc_line_color',
			array(
				'label'     => __( 'Line Between Items', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pt__item' => 'border-bottom-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'acc_icon_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-pt__acc-icon' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Content
	 * ---------------------------------------------------------- */

	/**
	 * Render a saved Elementor template, guarding against a template that
	 * contains this very widget (infinite recursion).
	 *
	 * @param int $template_id Template ID.
	 * @return string
	 */
	private function template_html( $template_id ) {
		static $rendering = array();

		$template_id = absint( $template_id );

		if ( ! $template_id || in_array( $template_id, $rendering, true ) || get_the_ID() === $template_id ) {
			return '';
		}
		if ( 'publish' !== get_post_status( $template_id ) || 'elementor_library' !== get_post_type( $template_id ) ) {
			return '';
		}

		$rendering[] = $template_id;
		$html        = Plugin::$instance->frontend->get_builder_content_for_display( $template_id, Plugin::$instance->editor->is_edit_mode() );
		array_pop( $rendering );

		return (string) $html;
	}

	/**
	 * WooCommerce adds its three standard tabs through a filter that lives in its
	 * template files. They are loaded on every normal page view; this only makes
	 * sure they are there when Elementor renders the widget in an editor request.
	 */
	private function ensure_wc_tab_hooks() {
		if ( ! function_exists( 'woocommerce_default_product_tabs' ) && function_exists( 'WC' ) && method_exists( WC(), 'include_template_functions' ) ) {
			WC()->include_template_functions();
		}
		if ( function_exists( 'woocommerce_default_product_tabs' ) && false === has_filter( 'woocommerce_product_tabs', 'woocommerce_default_product_tabs' ) ) {
			add_filter( 'woocommerce_product_tabs', 'woocommerce_default_product_tabs' );
			if ( function_exists( 'woocommerce_sort_product_tabs' ) ) {
				add_filter( 'woocommerce_product_tabs', 'woocommerce_sort_product_tabs', 99 );
			}
		}
	}

	/**
	 * All tabs to show, in order: key => array( title, html, kind ).
	 * Must run with the global product set (WooCommerce tab callbacks read it).
	 *
	 * @param WC_Product $product  Product.
	 * @param array      $settings Widget settings.
	 * @return array
	 */
	private function collect_tabs( $product, array $settings ) {
		$standard = array();

		$this->ensure_wc_tab_hooks();

		$wc_tabs = apply_filters( 'woocommerce_product_tabs', array() );
		if ( ! is_array( $wc_tabs ) ) {
			$wc_tabs = array();
		}
		uasort(
			$wc_tabs,
			function ( $a, $b ) {
				$pa = isset( $a['priority'] ) ? (int) $a['priority'] : 100;
				$pb = isset( $b['priority'] ) ? (int) $b['priority'] : 100;
				return $pa <=> $pb;
			}
		);

		// WooCommerce tab key => this widget's setting name.
		$known = array(
			'description'            => 'description',
			'additional_information' => 'additional',
			'reviews'                => 'reviews',
		);

		foreach ( $wc_tabs as $key => $tab ) {
			$key = sanitize_key( $key );
			if ( '' === $key || empty( $tab['callback'] ) || ! is_callable( $tab['callback'] ) ) {
				continue;
			}

			if ( isset( $known[ $key ] ) ) {
				$slug = $known[ $key ];
				if ( 'yes' !== $settings[ 'show_' . $slug ] ) {
					continue;
				}
			} elseif ( 'yes' !== $settings['show_other'] ) {
				continue;
			}

			$title = isset( $tab['title'] ) ? $tab['title'] : $key;
			$title = apply_filters( 'woocommerce_product_' . $key . '_tab_title', $title, $key );

			if ( isset( $known[ $key ] ) ) {
				$override = trim( (string) $settings[ 'title_' . $known[ $key ] ] );
				if ( '' !== $override ) {
					$title = str_replace( '{count}', (string) $product->get_review_count(), $override );
				}
			}

			ob_start();
			call_user_func( $tab['callback'], $key, $tab );
			$html = trim( (string) ob_get_clean() );

			if ( '' === $html ) {
				continue;
			}

			$standard[ $key ] = array(
				'title' => wp_strip_all_tags( (string) $title ),
				'html'  => $html,
				'kind'  => $key,
				'icon'  => isset( $known[ $key ], $settings[ 'icon_' . $known[ $key ] ] ) ? $settings[ 'icon_' . $known[ $key ] ] : array(),
				'slug'  => str_replace( '_', '-', $key ),
			);
		}

		$custom = array();
		if ( ! empty( $settings['custom_tabs'] ) && is_array( $settings['custom_tabs'] ) ) {
			foreach ( $settings['custom_tabs'] as $item ) {
				$title = isset( $item['tab_title'] ) ? trim( (string) $item['tab_title'] ) : '';
				if ( '' === $title || ! $this->tab_is_for( $item, $product ) ) {
					continue;
				}

				if ( isset( $item['content_type'] ) && 'template' === $item['content_type'] ) {
					$html = $this->template_html( isset( $item['tab_template'] ) ? $item['tab_template'] : 0 );
				} else {
					$html = isset( $item['tab_content'] ) ? $this->parse_text_editor( $item['tab_content'] ) : '';
				}
				if ( '' === trim( wp_strip_all_tags( (string) $html, true ) ) && false === strpos( (string) $html, '<img' ) && false === strpos( (string) $html, 'elementor' ) ) {
					continue;
				}

				$id            = isset( $item['_id'] ) ? sanitize_key( $item['_id'] ) : count( $custom );
				$custom[ 'custom-' . $id ] = array(
					'title' => wp_strip_all_tags( $title ),
					'html'  => (string) $html,
					'kind'  => 'custom',
					'icon'  => isset( $item['tab_icon'] ) ? $item['tab_icon'] : array(),
					'slug'  => sanitize_title( ! empty( $item['tab_slug'] ) ? $item['tab_slug'] : $title ),
				);
			}
		}

		return isset( $settings['custom_position'] ) && 'before' === $settings['custom_position'] ? $custom + $standard : $standard + $custom;
	}

	/* ------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------- */

	protected function render() {
		$settings = $this->get_settings_for_display();
		$is_edit  = $this->product_ctx_editing();

		if ( ! $this->product_ctx_has_woocommerce() ) {
			if ( $is_edit ) {
				echo '<div class="imagint-pt-notice">' . esc_html__( 'WooCommerce Product Tabs: WooCommerce is not active. Install and activate the WooCommerce plugin to use this widget.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$product = $this->resolve_product_for_widget( $settings );

		if ( ! $product ) {
			if ( $is_edit ) {
				echo '<div class="imagint-pt-notice">' . esc_html__( 'WooCommerce Product Tabs: no product found. Use it on a product page or in a Single Product template, or choose "A specific product" and type its ID. Create a product first if your shop is empty.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$tabs = $this->run_with_product_globals(
			$product,
			function () use ( $product, $settings ) {
				return $this->collect_tabs( $product, $settings );
			}
		);

		if ( empty( $tabs ) ) {
			if ( $is_edit ) {
				echo '<div class="imagint-pt-notice">' . esc_html__( 'WooCommerce Product Tabs: this product has no tabs to show yet. Add a description, product attributes or a custom tab.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$layout   = in_array( $settings['layout'], array( 'tabs-top', 'tabs-side', 'accordion' ), true ) ? $settings['layout'] : 'tabs-top';
		$below    = in_array( $settings['accordion_below'], array( 'none', 'tablet', 'mobile' ), true ) ? $settings['accordion_below'] : 'mobile';
		$mode     = 'accordion' === $layout ? 'accordion' : 'tabs';
		$uid      = 'imagint-pt-' . $this->get_id() . '-' . $product->get_id();
		$keys     = array_keys( $tabs );
		$first    = $keys[0];

		printf(
			'<div class="imagint-pt imagint-pt--%1$s" data-layout="%1$s" data-mode="%2$s" data-accordion-below="%3$s" data-multiple="%4$s" data-first-open="%5$s">',
			esc_attr( $layout ),
			esc_attr( $mode ),
			esc_attr( 'accordion' === $layout ? 'none' : $below ),
			'yes' === $settings['accordion_multiple'] ? '1' : '0',
			'yes' === $settings['accordion_first_open'] ? '1' : '0'
		);

		/* ---- Tab list (tabs mode) ---- */
		printf(
			'<div class="imagint-pt__nav" role="tablist" aria-orientation="%s">',
			'tabs-side' === $layout ? 'vertical' : 'horizontal'
		);
		foreach ( $tabs as $key => $tab ) {
			$active = ( $key === $first );
			printf(
				'<button type="button" role="tab" class="imagint-pt__tab%1$s" id="%2$s-tab-%3$s" aria-controls="%2$s-panel-%3$s" aria-selected="%4$s" tabindex="%5$s" data-tab="%3$s">%7$s%6$s</button>',
				$active ? ' is-active' : '',
				esc_attr( $uid ),
				esc_attr( $key ),
				$active ? 'true' : 'false',
				$active ? '0' : '-1',
				esc_html( $tab['title'] ),
				$this->icon_html( $tab['icon'] ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor icon markup.
			);
		}
		echo '</div>';

		/* ---- Panels (each with an accordion header) ---- */
		echo '<div class="imagint-pt__panels">';
		foreach ( $tabs as $key => $tab ) {
			$active = ( $key === $first );
			printf(
				'<div class="imagint-pt__item%1$s" data-tab="%2$s" data-slug="%3$s">',
				$active ? ' is-active' : '',
				esc_attr( $key ),
				esc_attr( $tab['slug'] )
			);
			printf(
				'<button type="button" class="imagint-pt__acc" id="%1$s-acc-%2$s" aria-controls="%1$s-panel-%2$s" aria-expanded="%3$s" data-tab="%2$s"><span class="imagint-pt__acc-title">%5$s%4$s</span><span class="imagint-pt__acc-icon" aria-hidden="true"></span></button>',
				esc_attr( $uid ),
				esc_attr( $key ),
				$active ? 'true' : 'false',
				esc_html( $tab['title'] ),
				$this->icon_html( $tab['icon'] ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor icon markup.
			);
			printf(
				'<div class="imagint-pt__panel imagint-pt__panel--%1$s" id="%2$s-panel-%1$s" role="tabpanel" aria-labelledby="%2$s-tab-%1$s" tabindex="0"%3$s>',
				esc_attr( $key ),
				esc_attr( $uid ),
				$active ? '' : ' hidden'
			);
			$clamp = 'description' === $key && 'yes' === $settings['read_more'];
			if ( $clamp ) {
				printf( '<div class="imagint-pt__clamp" id="%s-clamp">', esc_attr( $uid ) );
			}
			echo $tab['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce / Elementor / editor output.
			if ( $clamp ) {
				printf(
					'</div><button type="button" class="imagint-pt__more" aria-controls="%1$s-clamp" aria-expanded="false" data-more="%2$s" data-less="%3$s" hidden>%2$s</button>',
					esc_attr( $uid ),
					esc_attr( $settings['read_more_text'] ),
					esc_attr( $settings['read_less_text'] )
				);
			}
			echo '</div></div>';
		}
		echo '</div>'; // panels.

		echo '</div>'; // .imagint-pt.
	}
}
