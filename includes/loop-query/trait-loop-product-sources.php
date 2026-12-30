<?php
/**
 * Loop Query: WooCommerce product sources
 *
 * Four extra "Source" choices for the Loop Grid and Loop Carousel:
 *
 *   wc_related   WooCommerce's related products of a product.
 *   wc_upsells   The upsells set on a product (Linked Products tab).
 *   wc_recent    The products the visitor opened last.
 *   wc_wishlist  The items the visitor saved with the Wishlist Button (the wishlist page).
 *
 * They only decide WHICH products are listed. Everything else (your Loop Item
 * template or the built-in card, columns, pagination off, skeleton, styles)
 * is the normal Loop Grid / Loop Carousel path, so the cards look exactly the
 * same as every other loop on the site.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Loop_Query_Product_Sources {

	/** Source keys added by this trait. */
	public static function loop_product_sources() {
		return array( 'wc_related', 'wc_upsells', 'wc_recent', 'wc_wishlist' );
	}

	/** Sources whose list is different for every visitor, so it must never be cached or shared. */
	public static function loop_visitor_sources() {
		return array( 'wc_recent', 'wc_wishlist' );
	}

	/** Choices for the Source select. Empty when WooCommerce is not active. */
	protected function loop_product_source_options() {
		// The wishlist also works for plain posts, so it is offered without WooCommerce too.
		$wishlist = array( 'wc_wishlist' => __( 'Wishlist (items the visitor saved)', 'elementor-addon' ) );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $wishlist;
		}
		return array(
			'wc_related' => __( 'Related products (WooCommerce)', 'elementor-addon' ),
			'wc_upsells' => __( 'Upsells (WooCommerce)', 'elementor-addon' ),
			'wc_recent'  => __( 'Recently viewed products', 'elementor-addon' ),
		) + $wishlist;
	}

	protected function register_loop_product_source_controls() {
		$cond = array( 'loop_source' => self::loop_product_sources() );

		$this->add_control(
			'loop_wc_notice',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'Shows products with your Loop Item template or the built-in card. "Related" and "Upsells" follow the product of the page (a product page or a Single Product template). "Recently viewed" and "Wishlist" are different for every visitor and fill in after the page loads, so they also work on cached pages. Wishlist shows the items saved with the Wishlist Button (put that widget in your Loop Item template); use it on your wishlist page. Pagination is not used for these sources.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => $cond,
			)
		);

		$this->add_control(
			'loop_wc_product_id',
			array(
				'label'       => __( 'Product ID (optional)', 'elementor-addon' ),
				'description' => __( 'Leave empty to use the product of the current page. Enter an ID to show the related products or upsells of one specific product, for example on a landing page.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'loop_source' => array( 'wc_related', 'wc_upsells' ) ),
			)
		);

		$this->add_control(
			'loop_wc_preview_id',
			array(
				'label'       => __( 'Preview Product ID', 'elementor-addon' ),
				'description' => __( 'Only used in the editor, where there is no product page yet. Leave empty to preview with your newest products. Visitors always see the real list.', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'condition'   => array( 'loop_source' => array( 'wc_related', 'wc_upsells' ) ),
			)
		);
	}

	/** True while the page is open in the Elementor editor or its preview frame. */
	protected function loop_is_editing() {
		$plugin = Plugin::$instance;
		return $plugin->editor->is_edit_mode() || ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() );
	}

	/**
	 * The product whose related products / upsells are wanted.
	 *
	 * @param array $s   Widget settings.
	 * @param int   $ctx ID of the post the widget is on.
	 * @return WC_Product|null
	 */
	protected function loop_wc_product( array $s, $ctx ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		$id = isset( $s['loop_wc_product_id'] ) ? absint( $s['loop_wc_product_id'] ) : 0;
		if ( ! $id && $ctx && 'product' === get_post_type( $ctx ) ) {
			$id = (int) $ctx;
		}
		if ( ! $id && $this->loop_is_editing() ) {
			$id = isset( $s['loop_wc_preview_id'] ) ? absint( $s['loop_wc_preview_id'] ) : 0;
			if ( ! $id ) {
				$latest = get_posts(
					array(
						'post_type'      => 'product',
						'post_status'    => 'publish',
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				);
				$id = $latest ? (int) $latest[0] : 0;
			}
		}
		if ( ! $id ) {
			return null;
		}

		$product = wc_get_product( $id );
		if ( $product && $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
		}
		return $product instanceof WC_Product ? $product : null;
	}

	/**
	 * Keep only products a visitor may see (published, catalogue visibility, "hide out of stock").
	 * This is the same check WooCommerce uses for its own related / upsell sections.
	 *
	 * @param int[] $ids Product IDs.
	 * @return int[]
	 */
	protected function loop_wc_visible_ids( array $ids ) {
		$out = array();
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p && $p->is_visible() ) {
				$out[] = (int) $id;
			}
		}
		return $out;
	}

	/**
	 * Post IDs of one of the sources, in display order.
	 *
	 * @param string $source   wc_related | wc_upsells | wc_recent | wc_wishlist.
	 * @param array  $s        Widget settings.
	 * @param int    $ctx      ID of the post the widget is on.
	 * @param int    $per_page How many to return at most.
	 * @return int[]
	 */
	protected function loop_wc_source_ids( $source, array $s, $ctx, $per_page ) {
		if ( 'wc_wishlist' === $source ) {
			// Designers have no wishlist in the editor: show the newest items so the card can be styled.
			if ( $this->loop_is_editing() ) {
				$ids = get_posts(
					array(
						'post_type'      => post_type_exists( 'product' ) ? 'product' : 'post',
						'post_status'    => 'publish',
						'posts_per_page' => max( 1, (int) $per_page ),
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				);
				return array_map( 'intval', $ids );
			}
			// Opened from a shared link: show the list in the link, read-only (it is never saved to this visitor).
			$shared = Imagint_Wishlist::shared_ids();
			if ( $shared ) {
				return Imagint_Wishlist::visible_ids( $shared );
			}
			// The visitor's own list: the cookie of the request, or the account's user meta.
			return Imagint_Wishlist::visible_ids( Imagint_Wishlist::ids() );
		}

		if ( ! function_exists( 'wc_get_product' ) ) {
			return array();
		}
		$per_page = max( 1, (int) $per_page );

		if ( 'wc_recent' === $source ) {
			// Designers have no history in the editor: show the newest products so the card can be styled.
			if ( $this->loop_is_editing() ) {
				$ids = get_posts(
					array(
						'post_type'      => 'product',
						'post_status'    => 'publish',
						'posts_per_page' => $per_page,
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				);
				return array_map( 'intval', $ids );
			}
			if ( ! class_exists( 'Imagint_Recent_Products' ) ) {
				require_once ELEMENTOR_ADDON_PATH . 'includes/class-recent-products.php';
			}
			$ids = Imagint_Recent_Products::ids( 40 );
			// On a product page the product itself is not "recently viewed".
			if ( $ctx ) {
				$ids = array_values( array_diff( $ids, array( (int) $ctx ) ) );
			}
			return array_slice( $this->loop_wc_visible_ids( $ids ), 0, $per_page );
		}

		$product = $this->loop_wc_product( $s, $ctx );
		if ( ! $product ) {
			return array();
		}

		if ( 'wc_upsells' === $source ) {
			$ids = array_map( 'intval', (array) $product->get_upsell_ids() );
			return array_slice( $this->loop_wc_visible_ids( $ids ), 0, $per_page );
		}

		// wc_related: WooCommerce decides which products are related (same categories / tags, in stock, filters of other plugins).
		$ids = array_map( 'intval', (array) wc_get_related_products( $product->get_id(), $per_page ) );
		return $this->loop_wc_visible_ids( $ids );
	}

	/** The empty shell a "recently viewed" loop prints for visitors; loop-recent.js fills it in. */
	protected function loop_lazy_shell( $class, $anchor, $doc_id, $ctx ) {
		printf(
			'<div class="%1$s %1$s--lazy" id="%2$s" data-lazy="recent" data-widget-id="%3$s" data-doc-id="%4$d" data-ctx="%5$d" data-ajax-url="%6$s" aria-busy="true"></div>',
			esc_attr( $class ),
			esc_attr( $anchor ),
			esc_attr( $this->get_id() ),
			(int) $doc_id,
			(int) $ctx,
			esc_url( admin_url( 'admin-ajax.php' ) )
		);
	}

	/** Render the shell instead of the list? Only for visitors, on the first render, for a per-visitor source. */
	protected function loop_wants_lazy_shell( $source ) {
		return in_array( $source, self::loop_visitor_sources(), true )
			&& empty( $this->loop_ajax )
			&& ! $this->loop_is_editing();
	}
}
