<?php
/**
 * Size charts (WooCommerce): write a chart once, give it to product categories or single products,
 * and a "Size chart" button appears on those product pages, just above the variation options.
 *
 * The table is typed or pasted from Excel: one row per line, cells split by a tab, "|" or a comma,
 * first row = headings. A chart picked for a product wins over a chart picked for its category.
 * Pages built without the usual product form can use the shortcode [imagint_size_chart].
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Size_Chart {

	const CPT           = 'imagint_sizechart';
	const META_TABLE    = '_imagint_size_table';
	const META_CATS     = '_imagint_size_cats';
	const META_PRODUCTS = '_imagint_size_products';
	const META_LABEL    = '_imagint_size_label';
	const NONCE         = 'imagint_size_chart_save';

	/** Charts whose popup has to be printed in the footer. */
	private static $used = array();

	private static $charts = null;

	public static function init() {
		if ( ! Imagint_Woo_Settings::is_enabled( 'size-chart' ) ) {
			return;
		}
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::CPT, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );

		add_action( 'woocommerce_before_variations_form', array( __CLASS__, 'print_for_variable' ) );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'print_for_other' ) );
		add_shortcode( 'imagint_size_chart', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_on_product' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_dialogs' ), 5 );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Size Charts', 'elementor-addon' ),
					'singular_name' => __( 'Size Chart', 'elementor-addon' ),
					'add_new_item'  => __( 'Add size chart', 'elementor-addon' ),
					'edit_item'     => __( 'Edit size chart', 'elementor-addon' ),
					'all_items'     => __( 'Size Charts', 'elementor-addon' ),
					'not_found'     => __( 'No size charts yet. Add one, then pick its categories or products.', 'elementor-addon' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => ! class_exists( 'Admin_Menu' ), // Reached from Imagint Addons > WooCommerce.
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}

	/** Text to rows of cells. */
	public static function parse_table( $text ) {
		$rows = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$sep    = false !== strpos( $line, "\t" ) ? "\t" : ( false !== strpos( $line, '|' ) ? '|' : ',' );
			$rows[] = array_slice( array_map( 'trim', explode( $sep, $line ) ), 0, 12 );
			if ( count( $rows ) >= 40 ) {
				break;
			}
		}
		return $rows;
	}

	/**
	 * Which chart a product gets.
	 *
	 * @param array $charts     array( array( 'id' => 1, 'products' => int[], 'cats' => int[] ), ... )
	 * @param int   $product_id The (parent) product.
	 * @param int[] $cat_ids    Its categories and their parents.
	 * @return int Chart id, or 0.
	 */
	public static function pick( array $charts, $product_id, array $cat_ids ) {
		foreach ( $charts as $chart ) {
			if ( in_array( (int) $product_id, $chart['products'], true ) ) {
				return (int) $chart['id'];
			}
		}
		foreach ( $charts as $chart ) {
			if ( array_intersect( $chart['cats'], $cat_ids ) ) {
				return (int) $chart['id'];
			}
		}
		return 0;
	}

	private static function charts() {
		if ( null === self::$charts ) {
			self::$charts = array();
			$ids          = get_posts(
				array(
					'post_type'      => self::CPT,
					'post_status'    => 'publish',
					'posts_per_page' => 100,
					'fields'         => 'ids',
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);
			foreach ( $ids as $id ) {
				self::$charts[] = array(
					'id'       => (int) $id,
					'products' => array_map( 'intval', (array) get_post_meta( $id, self::META_PRODUCTS, true ) ),
					'cats'     => array_filter( array_map( 'intval', (array) get_post_meta( $id, self::META_CATS, true ) ) ),
				);
			}
		}
		return self::$charts;
	}

	private static function chart_for( $product_id ) {
		$charts = self::charts();
		if ( ! $charts ) {
			return 0;
		}
		$cats = array();
		foreach ( (array) wc_get_product_term_ids( $product_id, 'product_cat' ) as $cat ) {
			$cats[] = (int) $cat;
			$cats   = array_merge( $cats, array_map( 'intval', get_ancestors( $cat, 'product_cat' ) ) );
		}
		return self::pick( $charts, $product_id, $cats );
	}

	/* ---------------- Front end ---------------- */

	private static function button( $chart_id ) {
		// Content loaded by AJAX (Quick View) has no footer to hold the popup.
		if ( ! $chart_id || wp_doing_ajax() || ! self::parse_table( get_post_meta( $chart_id, self::META_TABLE, true ) ) ) {
			return '';
		}
		self::$used[ $chart_id ] = true;
		self::enqueue();
		$label = (string) get_post_meta( $chart_id, self::META_LABEL, true );
		$label = '' !== $label ? $label : __( 'Size chart', 'elementor-addon' );
		return '<p class="imagint-size"><button type="button" class="imagint-size__open" data-imagint-size="' . (int) $chart_id . '" aria-haspopup="dialog">'
			. '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 8h18v8H3zM7 8v4M11 8v3M15 8v4M19 8v3"/></svg>'
			. esc_html( $label ) . '</button></p>';
	}

	private static function current_product() {
		global $product;
		return is_object( $product ) && method_exists( $product, 'get_id' ) ? $product : null;
	}

	public static function print_for_variable() {
		$product = self::current_product();
		if ( $product ) {
			echo self::button( self::chart_for( $product->get_id() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
		}
	}

	public static function print_for_other() {
		$product = self::current_product();
		// A variable product already has its button above the options.
		if ( $product && ! $product->is_type( 'variable' ) && ! $product->is_type( 'variation' ) ) {
			echo self::button( self::chart_for( $product->get_id() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
		}
	}

	/** [imagint_size_chart] for the product on the page, or [imagint_size_chart id="12"]. */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'imagint_size_chart' );
		$id   = absint( $atts['id'] );
		if ( $id && ( self::CPT !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) ) {
			return '';
		}
		if ( ! $id ) {
			$product = self::current_product();
			$id      = $product ? self::chart_for( $product->get_id() ) : 0;
		}
		return self::button( $id );
	}

	private static function enqueue() {
		wp_enqueue_style( 'imagint-size-chart', Assets_Loader::url( 'assets/size-chart/size-chart.css' ), array(), Assets_Loader::version( 'assets/size-chart/size-chart.css' ) );
		wp_enqueue_script( 'imagint-size-chart', Assets_Loader::url( 'assets/size-chart/size-chart.js' ), array(), Assets_Loader::version( 'assets/size-chart/size-chart.js' ), true );
	}

	public static function enqueue_on_product() {
		if ( function_exists( 'is_product' ) && is_product() && self::charts() ) {
			self::enqueue();
		}
	}

	public static function print_dialogs() {
		foreach ( array_keys( self::$used ) as $id ) {
			$rows = self::parse_table( get_post_meta( $id, self::META_TABLE, true ) );
			$head = array_shift( $rows );
			echo '<dialog class="imagint-size__dialog" id="imagint-size-' . (int) $id . '" aria-labelledby="imagint-size-title-' . (int) $id . '">';
			echo '<div class="imagint-size__head"><h2 id="imagint-size-title-' . (int) $id . '">' . esc_html( get_the_title( $id ) ) . '</h2>';
			echo '<button type="button" class="imagint-size__close" aria-label="' . esc_attr__( 'Close', 'elementor-addon' ) . '">&times;</button></div>';
			echo '<div class="imagint-size__scroll"><table><thead><tr>';
			foreach ( (array) $head as $cell ) {
				echo '<th scope="col">' . esc_html( $cell ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $rows as $row ) {
				echo '<tr>';
				foreach ( $row as $i => $cell ) {
					echo 0 === $i ? '<th scope="row">' . esc_html( $cell ) . '</th>' : '<td>' . esc_html( $cell ) . '</td>';
				}
				echo '</tr>';
			}
			echo '</tbody></table></div>';
			$notes = (string) get_post_field( 'post_content', $id );
			if ( '' !== trim( $notes ) ) {
				echo '<div class="imagint-size__notes">' . wp_kses_post( wpautop( $notes ) ) . '</div>';
			}
			echo '</dialog>';
		}
	}

	/* ---------------- Admin ---------------- */

	public static function meta_boxes() {
		add_meta_box( 'imagint-size-table', __( 'Size table and where it shows', 'elementor-addon' ), array( __CLASS__, 'render_box' ), self::CPT, 'normal', 'high' );
	}

	public static function render_box( $post ) {
		wp_nonce_field( self::NONCE, self::NONCE );
		$cats     = array_map( 'intval', (array) get_post_meta( $post->ID, self::META_CATS, true ) );
		$products = array_filter( array_map( 'intval', (array) get_post_meta( $post->ID, self::META_PRODUCTS, true ) ) );
		$terms    = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );

		echo '<p><label for="imagint_size_table"><strong>' . esc_html__( 'Table', 'elementor-addon' ) . '</strong></label></p>';
		echo '<textarea id="imagint_size_table" name="imagint_size_table" rows="8" class="large-text code" placeholder="Size | Chest (cm) | Length (cm)&#10;S | 96 | 68&#10;M | 102 | 70">' . esc_textarea( (string) get_post_meta( $post->ID, self::META_TABLE, true ) ) . '</textarea>';
		echo '<p class="description">' . esc_html__( 'One row per line, the first row is the headings. Split cells with | or a comma, or paste straight from Excel or Google Sheets.', 'elementor-addon' ) . '</p>';

		echo '<p><label for="imagint_size_label"><strong>' . esc_html__( 'Button text', 'elementor-addon' ) . '</strong></label><br><input type="text" id="imagint_size_label" name="imagint_size_label" class="regular-text" placeholder="' . esc_attr__( 'Size chart', 'elementor-addon' ) . '" value="' . esc_attr( (string) get_post_meta( $post->ID, self::META_LABEL, true ) ) . '"></p>';

		echo '<p><strong>' . esc_html__( 'Product categories', 'elementor-addon' ) . '</strong></p><div style="max-height:180px;overflow:auto;border:1px solid #dcdcde;padding:8px 12px">';
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			echo '<label style="display:block"><input type="checkbox" name="imagint_size_cats[]" value="' . (int) $term->term_id . '"' . checked( in_array( (int) $term->term_id, $cats, true ), true, false ) . '> ' . esc_html( $term->name ) . '</label>';
		}
		echo '</div><p class="description">' . esc_html__( 'Sub-categories are included.', 'elementor-addon' ) . '</p>';

		echo '<p><label for="imagint_size_products"><strong>' . esc_html__( 'Single products', 'elementor-addon' ) . '</strong></label></p>';
		echo '<select id="imagint_size_products" name="imagint_size_products[]" class="wc-product-search" multiple="multiple" style="width:100%" data-action="woocommerce_json_search_products" data-placeholder="' . esc_attr__( 'Search for a product…', 'elementor-addon' ) . '">';
		foreach ( $products as $pid ) {
			$item = wc_get_product( $pid );
			echo '<option value="' . (int) $pid . '" selected="selected">' . esc_html( $item ? wp_strip_all_tags( $item->get_formatted_name() ) : '#' . $pid ) . '</option>';
		}
		echo '</select>';
	}

	public static function admin_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::CPT === $screen->id ) {
			wp_enqueue_script( 'wc-enhanced-select' );
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$table = isset( $_POST['imagint_size_table'] ) ? (string) wp_unslash( $_POST['imagint_size_table'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below, tabs must survive.
		$table = wp_check_invalid_utf8( wp_strip_all_tags( $table ) );
		update_post_meta( $post_id, self::META_TABLE, wp_slash( $table ) );
		update_post_meta( $post_id, self::META_LABEL, isset( $_POST['imagint_size_label'] ) ? sanitize_text_field( wp_unslash( $_POST['imagint_size_label'] ) ) : '' );
		update_post_meta( $post_id, self::META_CATS, isset( $_POST['imagint_size_cats'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['imagint_size_cats'] ) ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_post_meta( $post_id, self::META_PRODUCTS, isset( $_POST['imagint_size_products'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['imagint_size_products'] ) ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		self::$charts = null;
	}
}
