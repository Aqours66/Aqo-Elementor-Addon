<?php
/**
 * Product context trait
 *
 * Shared by the WooCommerce widgets that show data of ONE product (Product
 * Gallery, Product Tabs ...). It gives a widget:
 *
 *   1. register_product_source_controls()  - the "Product" section: the current
 *      product or a specific one, plus a preview product for template design.
 *   2. resolve_product_for_widget()        - the WC_Product to show, or null.
 *   3. run_with_product_globals()          - runs a callback with the global
 *      $post / $product set to that product, the way WooCommerce templates and
 *      the plugins that hook into them expect.
 *
 * "The current product" works on a product page, inside a Single Product
 * template, and inside a Loop Grid / Loop Carousel item that shows products.
 *
 * The control names (product_source, product_id, preview_product_id) match the
 * Add to Cart widget, so a page built with several of these widgets stays easy
 * to understand.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Product_Context {

	/** True while the page is open in the Elementor editor or its preview frame. */
	protected function product_ctx_editing() {
		return Plugin::$instance->editor->is_edit_mode() || Plugin::$instance->preview->is_preview_mode();
	}

	/** Post types that are templates, never real content. */
	protected function product_ctx_template_types() {
		return array(
			'elementor_library',
			class_exists( 'Imagint_Theme_Builder' ) ? Imagint_Theme_Builder::CPT : 'imagint_template',
		);
	}

	/** Is WooCommerce loaded? */
	protected function product_ctx_has_woocommerce() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
	}

	/**
	 * The "Product" section (Content tab).
	 *
	 * @param array $condition Optional Elementor condition for the whole section,
	 *                         for widgets where the product only matters in one mode
	 *                         (the Countdown Timer: array( 'mode' => 'sale' )).
	 */
	protected function register_product_source_controls( array $condition = array() ) {
		$section = array(
			'label' => __( 'Product', 'elementor-addon' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		);
		if ( ! empty( $condition ) ) {
			$section['condition'] = $condition;
		}

		$this->start_controls_section( 'section_product', $section );

		$this->add_control(
			'product_source',
			array(
				'label'       => __( 'Which Product', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'current',
				'options'     => array(
					'current'  => __( 'The current product', 'elementor-addon' ),
					'specific' => __( 'A specific product', 'elementor-addon' ),
				),
				'description' => __( '"The current product" works on a product page, in a Single Product template and inside a Loop Grid / Loop Carousel item that shows products. Choose "A specific product" to show one product anywhere, for example on a landing page.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product ID', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'The number of the product. In Products, hover over a product: its ID shows under the name.', 'elementor-addon' ),
				'condition'   => array( 'product_source' => 'specific' ),
			)
		);

		$this->add_control(
			'preview_product_id',
			array(
				'label'       => __( 'Preview Product ID', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( 'Only used while you design a template in the editor. Leave empty to preview your newest product. Visitors always see the real product.', 'elementor-addon' ),
				'condition'   => array( 'product_source' => 'current' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The product this widget instance should show, or null.
	 *
	 * @param array $settings Widget settings.
	 * @return WC_Product|null
	 */
	protected function resolve_product_for_widget( array $settings ) {
		if ( ! $this->product_ctx_has_woocommerce() ) {
			return null;
		}

		$editing = $this->product_ctx_editing();
		$source  = isset( $settings['product_source'] ) ? $settings['product_source'] : 'current';

		if ( 'specific' === $source ) {
			$id = isset( $settings['product_id'] ) ? absint( $settings['product_id'] ) : 0;
			if ( ! $id ) {
				return null;
			}
			return $this->product_ctx_usable( wc_get_product( $id ), $editing );
		}

		$post = get_post();

		if ( $post && 'product' === $post->post_type ) {
			return $this->product_ctx_usable( wc_get_product( $post->ID ), true );
		}

		// A template (or any page while editing): designers get a preview product.
		$is_template = $post && in_array( $post->post_type, $this->product_ctx_template_types(), true );
		if ( $editing || ( $is_template && current_user_can( 'edit_posts' ) ) ) {
			return $this->product_ctx_preview( $settings );
		}

		return null;
	}

	/**
	 * Only products visitors may see: published ones (drafts and private products
	 * only for people who can edit them). A variation is swapped for its parent.
	 *
	 * @param WC_Product|false|null $product Product.
	 * @param bool                  $lenient Skip the status check (the current product of the page).
	 * @return WC_Product|null
	 */
	protected function product_ctx_usable( $product, $lenient ) {
		if ( ! $product instanceof WC_Product ) {
			return null;
		}
		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
			if ( ! $product instanceof WC_Product ) {
				return null;
			}
		}
		if ( ! $lenient && 'publish' !== $product->get_status() && ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return null;
		}
		return $product;
	}

	/**
	 * The product shown while designing a template.
	 *
	 * @param array $settings Widget settings.
	 * @return WC_Product|null
	 */
	protected function product_ctx_preview( array $settings ) {
		$id = isset( $settings['preview_product_id'] ) ? absint( $settings['preview_product_id'] ) : 0;
		if ( $id ) {
			$chosen = $this->product_ctx_usable( wc_get_product( $id ), false );
			if ( $chosen ) {
				return $chosen;
			}
		}

		static $latest = null;
		if ( null === $latest ) {
			$latest = false;
			$found  = wc_get_products(
				array(
					'limit'   => 1,
					'status'  => 'publish',
					'orderby' => 'date',
					'order'   => 'DESC',
					'return'  => 'objects',
				)
			);
			if ( ! empty( $found ) ) {
				$latest = $found[0];
			}
		}
		return $latest ? $latest : null;
	}

	/**
	 * Run $callback with the global $post and $product pointing at $target.
	 * Everything is restored afterwards, so it is safe inside a Loop Grid item.
	 *
	 * @param WC_Product $target   Product.
	 * @param callable   $callback Called with no arguments.
	 * @return mixed What the callback returns.
	 */
	protected function run_with_product_globals( $target, $callback ) {
		global $post, $product, $withcomments;

		$old_post         = $post;
		$old_product      = $product;
		$old_withcomments = $withcomments;

		$target_post = get_post( $target->get_id() );
		if ( $target_post ) {
			$post = $target_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $post );
		}
		$product      = $target; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$withcomments = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- lets comments_template() run outside a single product page.

		try {
			$result = call_user_func( $callback );
		} finally {
			$post         = $old_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$product      = $old_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$withcomments = $old_withcomments; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			if ( $old_post instanceof WP_Post ) {
				setup_postdata( $old_post );
			}
		}

		return $result;
	}
}
