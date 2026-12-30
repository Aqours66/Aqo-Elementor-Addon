<?php
/**
 * Theme Builder: starter templates.
 *
 * A few ready-made designs for the WooCommerce pages (Cart, Checkout, My Account,
 * Thank You, Shop, Single product), so nobody has to build them from scratch. Each one is a normal
 * template in the same file format as Import / Export (includes/presets/*.json),
 * and "Add as draft" creates it on the site as a DRAFT: nothing goes live until
 * the owner has looked at it, changed the texts and published it.
 *
 * The Cart, Checkout, My Account and Thank You starters hold the WooCommerce Page widget, which prints the real cart,
 * checkout, account area or order summary. The starter designs the page around
 * it, so WooCommerce keeps doing all the work. Shop and Single product are built from product widgets.
 *
 * Used by Imagint_Theme_Builder.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_TB_Starters {

	/** Registers the admin hooks of this trait (called from Imagint_Theme_Builder::init()). */
	private function init_starters() {
		add_action( 'admin_post_imagint_tb_starter', array( $this, 'handle_starter' ) );
		add_action( 'admin_notices', array( $this, 'starter_notices' ) );
		add_action( 'parse_request', array( __CLASS__, 'drop_empty_prices' ), 1 );
		add_shortcode( 'imagint_shop_toolbar', array( __CLASS__, 'shop_toolbar' ) );
	}

	/**
	 * Price and attribute filters. A plain GET form to the page being viewed: WooCommerce reads
	 * min_price, max_price and filter_{attribute} itself, so the category stays as it is.
	 */
	private static function shop_filters() {
		$url = is_shop() ? wc_get_page_permalink( 'shop' ) : get_term_link( get_queried_object() );
		if ( is_wp_error( $url ) ) {
			return;
		}
		$get = function ( $key ) {
			return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter values.
		};
		echo '<form class="imagint-shop-filters" method="get" action="' . esc_url( $url ) . '" style="display:flex;flex-wrap:wrap;gap:8px;width:100%">';
		// A GET form drops the query part of its address (plain permalinks), and sorting and search must survive.
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $keep );
		foreach ( array( 'orderby', 's', 'post_type' ) as $k ) {
			if ( '' !== $get( $k ) ) {
				$keep[ $k ] = $get( $k );
			}
		}
		foreach ( $keep as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '" />';
		}
		foreach ( array( 'min_price' => __( 'Min price', 'elementor-addon' ), 'max_price' => __( 'Max price', 'elementor-addon' ) ) as $k => $label ) {
			echo '<input type="number" min="0" step="any" name="' . esc_attr( $k ) . '" value="' . esc_attr( $get( $k ) ) . '" placeholder="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '" style="width:120px" />';
		}
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$terms = get_terms( array( 'taxonomy' => wc_attribute_taxonomy_name( $attribute->attribute_name ), 'hide_empty' => true ) );
			if ( is_wp_error( $terms ) || ! $terms ) {
				continue;
			}
			$name  = 'filter_' . $attribute->attribute_name;
			$label = $attribute->attribute_label ? $attribute->attribute_label : $attribute->attribute_name;
			echo '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $label ) . '"><option value="">' . esc_html( $label ) . '</option>';
			foreach ( $terms as $term ) {
				echo '<option value="' . esc_attr( $term->slug ) . '"' . selected( $get( $name ), $term->slug, false ) . '>' . esc_html( $term->name ) . '</option>';
			}
			echo '</select>';
		}
		echo '<button type="submit" class="button">' . esc_html__( 'Filter', 'elementor-addon' ) . '</button> <a href="' . esc_url( $url ) . '">' . esc_html__( 'Clear', 'elementor-addon' ) . '</a></form>';
	}

	/** An empty price box sends "max_price=", which WooCommerce reads as a maximum of 0. */
	public static function drop_empty_prices() {
		foreach ( array( 'min_price', 'max_price' ) as $key ) {
			if ( isset( $_GET[ $key ] ) && '' === $_GET[ $key ] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				unset( $_GET[ $key ] );
			}
		}
	}

	/** [imagint_shop_toolbar]: filters, result count and sort menu, for the Shop template. */
	public static function shop_toolbar() {
		if ( ! function_exists( 'woocommerce_catalog_ordering' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
			return '';
		}
		ob_start();
		self::shop_filters();
		woocommerce_result_count();
		woocommerce_catalog_ordering();
		return '<div class="woocommerce imagint-shop-toolbar" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between">' . ob_get_clean() . '</div>';
	}

	/**
	 * The starter templates that ship with the plugin.
	 *
	 * @return array slug => array( label, type, text )
	 */
	public static function starters() {
		return array(
			'woo-cart'       => array(
				'label' => __( 'Cart page', 'elementor-addon' ),
				'type'  => 'cart',
				'text'  => __( 'A heading with step pills above the real cart, in soft rounded cards.', 'elementor-addon' ),
			),
			'woo-checkout'   => array(
				'label' => __( 'Checkout page', 'elementor-addon' ),
				'type'  => 'checkout',
				'text'  => __( 'A heading with step pills above the real checkout form, in soft rounded cards.', 'elementor-addon' ),
			),
			'woo-my-account' => array(
				'label' => __( 'My Account page', 'elementor-addon' ),
				'type'  => 'my-account',
				'text'  => __( 'A welcome banner above the real account area.', 'elementor-addon' ),
			),
			'woo-thank-you'  => array(
				'label' => __( 'Thank You page', 'elementor-addon' ),
				'type'  => 'order-received',
				'text'  => __( 'A thank-you message, the real order summary, "What happens next" and a Continue shopping button.', 'elementor-addon' ),
			),
			'woo-shop'       => array(
				'label' => __( 'Shop page', 'elementor-addon' ),
				'type'  => 'product-archive',
				'text'  => __( 'The page heading above a grid of product cards with price, rating and page numbers. Also used on category and tag pages.', 'elementor-addon' ),
			),
			'woo-product'    => array(
				'label' => __( 'Single product page', 'elementor-addon' ),
				'type'  => 'single-product',
				'text'  => __( 'Photo gallery beside the price and Add to cart button, then description tabs and related products.', 'elementor-addon' ),
			),
		);
	}

	/**
	 * Reads one starter file. Returns its first template entry, or null when the slug is unknown
	 * or the file is damaged.
	 *
	 * @param string $slug Starter slug (a key of starters()).
	 * @return array|null
	 */
	private static function starter_entry( $slug ) {
		$known = self::starters();
		if ( ! isset( $known[ $slug ] ) ) {
			return null;
		}

		$file = ELEMENTOR_ADDON_PATH . 'includes/presets/' . $slug . '.json';
		if ( ! is_readable( $file ) ) {
			return null;
		}

		$raw = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of this plugin, not a URL.
		$doc = is_string( $raw ) ? json_decode( $raw, true ) : null;
		if ( ! is_array( $doc ) || empty( $doc['templates'][0] ) || ! is_array( $doc['templates'][0] ) ) {
			return null;
		}

		$entry = $doc['templates'][0];
		if ( ! isset( $entry['type'] ) || $entry['type'] !== $known[ $slug ]['type'] ) {
			return null;
		}
		return $entry;
	}

	/**
	 * Creates a starter on this site as a draft.
	 *
	 * @param string $slug Starter slug.
	 * @return int New template ID, 0 when it could not be created.
	 */
	public static function install_starter( $slug ) {
		$entry = self::starter_entry( $slug );
		if ( ! $entry || empty( $entry['elementor']['data'] ) || ! is_array( $entry['elementor']['data'] ) ) {
			return 0;
		}

		// The links of a starter that point into this shop.
		$tokens = array(
			'{{shop_url}}' => function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' ),
			'{{home_url}}' => home_url( '/' ),
		);
		array_walk_recursive(
			$entry['elementor']['data'],
			function ( &$value ) use ( $tokens ) {
				if ( is_string( $value ) && false !== strpos( $value, '{{' ) ) {
					$value = strtr( $value, $tokens );
				}
			}
		);

		$changed = 0;
		return (int) self::import_template( $entry, 'draft', '', '', $changed );
	}

	/** The "Add as draft" button of a starter on the Templates screen. */
	public function handle_starter() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}
		check_admin_referer( 'imagint_tb_starter' );

		$slug = isset( $_POST['starter'] ) ? sanitize_key( wp_unslash( $_POST['starter'] ) ) : '';
		$id   = self::install_starter( $slug );

		if ( ! $id ) {
			self::transfer_back( 'starterfail' );
		}
		self::transfer_back( 'starter', array( 'imagint_tb_id' => $id ) );
	}

	/** The message after a starter was added (or could not be). */
	public function starter_notices() {
		if ( ! $this->is_list_screen() ) {
			return;
		}

		$code = isset( $_GET['imagint_tb_msg'] ) ? sanitize_key( wp_unslash( $_GET['imagint_tb_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a fixed message.
		if ( 'starterfail' === $code ) {
			printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html__( 'The starter template could not be added.', 'elementor-addon' ) );
			return;
		}
		if ( 'starter' !== $code ) {
			return;
		}

		$id = isset( $_GET['imagint_tb_id'] ) ? absint( wp_unslash( $_GET['imagint_tb_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $id || self::CPT !== get_post_type( $id ) ) {
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p>%1$s <a href="%2$s">%3$s</a> &middot; <a href="%4$s">%5$s</a></p></div>',
			esc_html__( 'Starter template added as a draft. Open it, change the texts to your own, then publish it. Until then your normal page stays as it is.', 'elementor-addon' ),
			esc_url( admin_url( 'post.php?post=' . $id . '&action=elementor' ) ),
			esc_html__( 'Edit with Elementor', 'elementor-addon' ),
			esc_url( get_edit_post_link( $id, 'raw' ) ),
			esc_html__( 'Template settings', 'elementor-addon' )
		);
	}

	/** The "Starter templates" box of the tools bar (only with WooCommerce, because they are shop pages). */
	private function render_starters_bar() {
		if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		?>
		<details class="eaa-tb-import eaa-tb-starters">
			<summary class="button button-secondary"><?php esc_html_e( 'Starter templates', 'elementor-addon' ); ?></summary>
			<div class="eaa-tb-import-form">
				<p class="description"><?php esc_html_e( 'Ready-made designs for your WooCommerce pages. Each one is added as a draft, so nothing changes on your site until you edit it and publish it. The cart, checkout and account keep working as before.', 'elementor-addon' ); ?></p>
				<ul class="eaa-tb-starter-list">
					<?php foreach ( self::starters() as $slug => $starter ) : ?>
						<li>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="imagint_tb_starter">
								<input type="hidden" name="starter" value="<?php echo esc_attr( $slug ); ?>">
								<?php wp_nonce_field( 'imagint_tb_starter' ); ?>
								<span class="eaa-tb-starter-text"><strong><?php echo esc_html( $starter['label'] ); ?></strong><br><span class="description"><?php echo esc_html( $starter['text'] ); ?></span></span>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Add as draft', 'elementor-addon' ); ?></button>
							</form>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</details>
		<?php
	}
}
