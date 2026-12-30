<?php
/**
 * WooCommerce product dynamic tags: price, sale price, discount, SKU, stock,
 * rating, the add-to-cart link, short description, categories, tags, brand,
 * attributes, sale end date, units sold and the product gallery. They show in Elementor's dynamic (database)
 * icon of any native widget, so a Heading, Text Editor, Button or Icon List can
 * show product data without a special widget.
 *
 * Which product: the product of the page / loop item, or a Product ID typed in
 * the tag's settings. In a template (editor) the newest product is the preview.
 * Loaded by extend-acf-dynamic.php, only when WooCommerce is active.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as Tags_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Product_Tag_Trait {

	public function get_group() {
		return 'imagint-product';
	}

	protected function register_controls() {
		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product ID (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( 'Leave empty for the product of the page or of the Loop Grid card. Type an ID to always use one product.', 'elementor-addon' ),
			)
		);
		$this->register_product_tag_controls();
	}

	/** Extra settings of a tag. */
	protected function register_product_tag_controls() {}

	/**
	 * The product to read, or null.
	 *
	 * @return WC_Product|null
	 */
	protected function tag_product() {
		if ( ! Imagint_Product_Data::has_woocommerce() ) {
			return null;
		}

		$id = absint( $this->get_settings( 'product_id' ) );
		if ( $id ) {
			$p = wc_get_product( $id );
			return $p instanceof WC_Product ? $p : null;
		}

		$post = get_post();
		if ( $post && 'product' === $post->post_type ) {
			return Imagint_Product_Data::product_for_post( $post->ID );
		}

		// A template, or the editor: preview with the newest product. Visitors never get this.
		$is_tpl = $post && in_array( $post->post_type, array( 'elementor_library', 'imagint_template' ), true );
		if ( $is_tpl || Imagint_Product_Data::editing() ) {
			static $latest = null;
			if ( null === $latest ) {
				$latest = false;
				$found  = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ) );
				if ( $found ) {
					$latest = $found[0];
				}
			}
			return $latest ? $latest : null;
		}
		return null;
	}

	/** The taxonomy a brand plugin uses (WooCommerce's own Brands, Perfect Brands, YITH), or ''. */
	protected function tag_brand_taxonomy( $typed = '' ) {
		$typed = sanitize_key( (string) $typed );
		if ( '' !== $typed ) {
			return taxonomy_exists( $typed ) ? $typed : '';
		}
		$candidates = (array) apply_filters( 'imagint_product_brand_taxonomies', array( 'product_brand', 'pwb-brand', 'yith_product_brand' ) );
		foreach ( $candidates as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				return $taxonomy;
			}
		}
		return '';
	}

	/** The names (or linked names) of a product's terms in one taxonomy, joined with a separator. Already escaped. */
	protected function tag_terms_html( WC_Product $p, $taxonomy, $separator, $link ) {
		if ( '' === $taxonomy ) {
			return '';
		}
		return implode( esc_html( (string) $separator ), Imagint_Product_Data::term_items( $p, $taxonomy, $link ) );
	}

	/** A variable product shows the lowest price of its options. */
	protected function tag_price( WC_Product $p, $which ) {
		if ( $p->is_type( 'variable' ) ) {
			$method = 'sale' === $which ? 'get_variation_sale_price' : ( 'regular' === $which ? 'get_variation_regular_price' : 'get_variation_price' );
			return (string) $p->$method( 'min', false );
		}
		if ( 'sale' === $which ) {
			return $p->is_on_sale() ? (string) $p->get_sale_price() : '';
		}
		return 'regular' === $which ? (string) $p->get_regular_price() : (string) $p->get_price();
	}
}

/* ---------------- Text tags ---------------- */

class Imagint_Product_Tag_Price extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-price';
	}

	public function get_title() {
		return __( 'Product Price', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		$p = $this->tag_product();
		if ( $p ) {
			echo wp_kses_post( $p->get_price_html() );
		}
	}
}

class Imagint_Product_Tag_Regular_Price extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-regular-price';
	}

	public function get_title() {
		return __( 'Product Regular Price', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		$p     = $this->tag_product();
		$price = $p ? $this->tag_price( $p, 'regular' ) : '';
		if ( '' !== $price ) {
			echo wp_kses_post( wc_price( $price ) );
		}
	}
}

class Imagint_Product_Tag_Sale_Price extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-sale-price';
	}

	public function get_title() {
		return __( 'Product Sale Price', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		$p     = $this->tag_product();
		$price = $p ? $this->tag_price( $p, 'sale' ) : '';
		if ( '' !== $price ) {
			echo wp_kses_post( wc_price( $price ) );
		}
	}
}

class Imagint_Product_Tag_Discount extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-discount';
	}

	public function get_title() {
		return __( 'Product Discount (%)', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		$p       = $this->tag_product();
		$percent = $p ? (int) Imagint_Product_Data::sale_percentage( $p ) : 0;
		if ( $percent > 0 ) {
			echo esc_html( $percent . '%' );
		}
	}
}

class Imagint_Product_Tag_SKU extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-sku';
	}

	public function get_title() {
		return __( 'Product SKU', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	public function render() {
		$p = $this->tag_product();
		if ( $p ) {
			echo esc_html( (string) $p->get_sku() );
		}
	}
}

class Imagint_Product_Tag_Stock_Status extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-stock-status';
	}

	public function get_title() {
		return __( 'Product Stock Status', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_product_tag_controls() {
		$this->add_control( 'in_text', array( 'label' => __( 'In Stock Text', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'In stock', 'elementor-addon' ) ) );
		$this->add_control( 'out_text', array( 'label' => __( 'Out Of Stock Text', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Out of stock', 'elementor-addon' ) ) );
		$this->add_control( 'backorder_text', array( 'label' => __( 'On Backorder Text', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'On backorder', 'elementor-addon' ) ) );
	}

	public function render() {
		$p = $this->tag_product();
		if ( ! $p ) {
			return;
		}
		$status = $p->get_stock_status();
		$key    = 'outofstock' === $status ? 'out_text' : ( 'onbackorder' === $status ? 'backorder_text' : 'in_text' );
		echo esc_html( (string) $this->get_settings( $key ) );
	}
}

/* ---------------- Number tags (also usable in text controls) ---------------- */

class Imagint_Product_Tag_Price_Number extends Data_Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-price-number';
	}

	public function get_title() {
		return __( 'Product Price (number only)', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::NUMBER_CATEGORY, Tags_Module::TEXT_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		$p     = $this->tag_product();
		$price = $p ? $this->tag_price( $p, 'current' ) : '';
		return is_numeric( $price ) ? $price + 0 : '';
	}
}

class Imagint_Product_Tag_Stock_Qty extends Data_Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-stock-qty';
	}

	public function get_title() {
		return __( 'Product Stock Quantity', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::NUMBER_CATEGORY, Tags_Module::TEXT_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		$p = $this->tag_product();
		// Only products that manage their stock have a quantity.
		return ( $p && $p->managing_stock() && null !== $p->get_stock_quantity() ) ? (int) $p->get_stock_quantity() : '';
	}
}

class Imagint_Product_Tag_Rating extends Data_Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-rating';
	}

	public function get_title() {
		return __( 'Product Average Rating', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::NUMBER_CATEGORY, Tags_Module::TEXT_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		$p = $this->tag_product();
		return ( $p && $p->get_review_count() > 0 ) ? round( (float) $p->get_average_rating(), 1 ) : '';
	}
}

class Imagint_Product_Tag_Review_Count extends Data_Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-review-count';
	}

	public function get_title() {
		return __( 'Product Review Count', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::NUMBER_CATEGORY, Tags_Module::TEXT_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		$p = $this->tag_product();
		return $p ? (int) $p->get_review_count() : '';
	}
}

/* ---------------- URL ---------------- */

class Imagint_Product_Tag_Add_To_Cart_URL extends Data_Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-add-to-cart-url';
	}

	public function get_title() {
		return __( 'Product Add To Cart URL', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::URL_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		$p = $this->tag_product();
		return $p ? (string) $p->add_to_cart_url() : '';
	}
}

/* ---------------- Descriptions, terms and attributes ---------------- */

class Imagint_Product_Tag_Short_Description extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-short-description';
	}

	public function get_title() {
		return __( 'Product Short Description', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_product_tag_controls() {
		$this->add_control(
			'plain',
			array(
				'label'        => __( 'Plain Text (no formatting)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
	}

	public function render() {
		$p = $this->tag_product();
		if ( ! $p ) {
			return;
		}
		$text = (string) $p->get_short_description();
		if ( 'yes' === $this->get_settings( 'plain' ) ) {
			echo esc_html( wp_strip_all_tags( do_shortcode( $text ) ) );
			return;
		}
		echo wp_kses_post( wpautop( do_shortcode( $text ) ) );
	}
}

class Imagint_Product_Tag_Categories extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-categories';
	}

	public function get_title() {
		return __( 'Product Categories', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_product_tag_controls() {
		$this->add_control( 'separator', array( 'label' => __( 'Separator', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'default' => ', ' ) );
		$this->add_control( 'link', array( 'label' => __( 'Link To The Category', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes' ) );
	}

	public function render() {
		$p = $this->tag_product();
		if ( $p ) {
			echo wp_kses_post( $this->tag_terms_html( $p, 'product_cat', (string) $this->get_settings( 'separator' ), 'yes' === $this->get_settings( 'link' ) ) );
		}
	}
}

class Imagint_Product_Tag_Tags extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-tags';
	}

	public function get_title() {
		return __( 'Product Tags', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_product_tag_controls() {
		$this->add_control( 'separator', array( 'label' => __( 'Separator', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'default' => ', ' ) );
		$this->add_control( 'link', array( 'label' => __( 'Link To The Tag', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes' ) );
	}

	public function render() {
		$p = $this->tag_product();
		if ( $p ) {
			echo wp_kses_post( $this->tag_terms_html( $p, 'product_tag', (string) $this->get_settings( 'separator' ), 'yes' === $this->get_settings( 'link' ) ) );
		}
	}
}

class Imagint_Product_Tag_Brand extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-brand';
	}

	public function get_title() {
		return __( 'Product Brand', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_product_tag_controls() {
		$this->add_control(
			'taxonomy',
			array(
				'label'       => __( 'Brand Taxonomy (optional)', 'elementor-addon' ),
				'description' => __( 'Leave empty to find it automatically (WooCommerce Brands, Perfect Brands, YITH Brands).', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'product_brand',
			)
		);
		$this->add_control( 'separator', array( 'label' => __( 'Separator', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'default' => ', ' ) );
		$this->add_control( 'link', array( 'label' => __( 'Link To The Brand', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes' ) );
	}

	public function render() {
		$p = $this->tag_product();
		if ( $p ) {
			echo wp_kses_post( $this->tag_terms_html( $p, $this->tag_brand_taxonomy( $this->get_settings( 'taxonomy' ) ), (string) $this->get_settings( 'separator' ), 'yes' === $this->get_settings( 'link' ) ) );
		}
	}
}

class Imagint_Product_Tag_Attribute extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-attribute';
	}

	public function get_title() {
		return __( 'Product Attribute', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_product_tag_controls() {
		$options = array( '' => __( '— Select —', 'elementor-addon' ) );
		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( (array) wc_get_attribute_taxonomies() as $attribute ) {
				$options[ wc_attribute_taxonomy_name( $attribute->attribute_name ) ] = $attribute->attribute_label;
			}
		}
		$this->add_control( 'attribute', array( 'label' => __( 'Attribute', 'elementor-addon' ), 'type' => Controls_Manager::SELECT, 'options' => $options, 'default' => '' ) );
		$this->add_control(
			'custom_name',
			array(
				'label'       => __( '…or a custom attribute name', 'elementor-addon' ),
				'description' => __( 'For an attribute typed in on one product (not from Products > Attributes), for example Material.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
			)
		);
		$this->add_control( 'separator', array( 'label' => __( 'Separator', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'default' => ', ' ) );
	}

	public function render() {
		$p = $this->tag_product();
		if ( ! $p ) {
			return;
		}
		$name = trim( (string) $this->get_settings( 'custom_name' ) );
		if ( '' === $name ) {
			$name = (string) $this->get_settings( 'attribute' );
		}
		if ( '' === $name ) {
			return;
		}
		// WooCommerce looks the value up for both kinds of attribute and returns "Red, Blue".
		$value = (string) $p->get_attribute( $name );
		if ( '' === $value ) {
			return;
		}
		$parts = array_map( 'trim', explode( ', ', $value ) );
		echo esc_html( implode( (string) $this->get_settings( 'separator' ), $parts ) );
	}
}

class Imagint_Product_Tag_Sale_End extends Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-sale-end';
	}

	public function get_title() {
		return __( 'Product Sale End Date', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::TEXT_CATEGORY );
	}

	protected function register_product_tag_controls() {
		$this->add_control(
			'format',
			array(
				'label'       => __( 'Date Format', 'elementor-addon' ),
				'description' => __( 'PHP date format, for example j F Y. Leave empty for the format set in Settings > General.', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'j F Y',
			)
		);
	}

	public function render() {
		$p = $this->tag_product();
		if ( ! $p ) {
			return;
		}
		// Empty when the product is not on sale, has no end date or the sale is over.
		$end = Imagint_Product_Data::sale_end_timestamp( $p );
		if ( $end <= 0 ) {
			return;
		}
		$format = trim( (string) $this->get_settings( 'format' ) );
		echo esc_html( wp_date( '' !== $format ? $format : get_option( 'date_format' ), $end ) );
	}
}

/* ---------------- Number: units sold ---------------- */

class Imagint_Product_Tag_Units_Sold extends Data_Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-units-sold';
	}

	public function get_title() {
		return __( 'Product Units Sold', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::NUMBER_CATEGORY, Tags_Module::TEXT_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		$p = $this->tag_product();
		return $p ? (int) $p->get_total_sales() : '';
	}
}

/* ---------------- Gallery ---------------- */

class Imagint_Product_Tag_Gallery extends Data_Tag {
	use Imagint_Product_Tag_Trait;

	public function get_name() {
		return 'imagint-product-gallery';
	}

	public function get_title() {
		return __( 'Product Gallery', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::GALLERY_CATEGORY );
	}

	protected function register_product_tag_controls() {
		$this->add_control(
			'with_main',
			array(
				'label'        => __( 'Start With The Main Image', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
	}

	protected function get_value( array $options = array() ) {
		$p = $this->tag_product();
		if ( ! $p ) {
			return array();
		}
		$ids = array();
		if ( 'yes' === $this->get_settings( 'with_main' ) && $p->get_image_id() ) {
			$ids[] = (int) $p->get_image_id();
		}
		foreach ( (array) $p->get_gallery_image_ids() as $id ) {
			$ids[] = (int) $id;
		}
		$value = array();
		foreach ( array_unique( array_filter( $ids ) ) as $id ) {
			$value[] = array( 'id' => $id );
		}
		return $value;
	}
}

function imagint_product_tag_classes() {
	return array(
		'Imagint_Product_Tag_Price',
		'Imagint_Product_Tag_Regular_Price',
		'Imagint_Product_Tag_Sale_Price',
		'Imagint_Product_Tag_Discount',
		'Imagint_Product_Tag_SKU',
		'Imagint_Product_Tag_Stock_Status',
		'Imagint_Product_Tag_Price_Number',
		'Imagint_Product_Tag_Stock_Qty',
		'Imagint_Product_Tag_Rating',
		'Imagint_Product_Tag_Review_Count',
		'Imagint_Product_Tag_Add_To_Cart_URL',
		'Imagint_Product_Tag_Short_Description',
		'Imagint_Product_Tag_Categories',
		'Imagint_Product_Tag_Tags',
		'Imagint_Product_Tag_Brand',
		'Imagint_Product_Tag_Attribute',
		'Imagint_Product_Tag_Sale_End',
		'Imagint_Product_Tag_Units_Sold',
		'Imagint_Product_Tag_Gallery',
	);
}
