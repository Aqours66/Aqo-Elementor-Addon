<?php
/**
 * Variation Swatches (WooCommerce)
 *
 * Turns the dropdowns of a variable product (Colour, Size ...) into
 * clickable swatches: round colour dots, small pictures, or text buttons.
 *
 * It works on WooCommerce's own variation form, so it shows up everywhere that
 * form does: the product page, the Add to Cart widget and the Quick View
 * popup. The real dropdown stays in the page (hidden), swatches only set it,
 * so variations, prices, stock, images and every other plugin keep working.
 *
 *  - Colour: the "Swatch colour" of the attribute term (Products > Attributes >
 *    Configure terms), or a colour name such as red, blue or navy.
 *  - Picture: the "Swatch image" of the attribute term (added here).
 *  - Text: everything else (Size, Material ...) and custom attributes.
 *
 * Turned on and styled in Settings > Variation swatches. Nothing changes on a
 * site until it is switched on.
 *
 * Filters:
 *   imagint_swatches_enabled ( bool, string $attribute, WC_Product $product )
 *                            return false to keep the dropdown of one attribute.
 *   imagint_swatches_items   ( array $items, string $attribute, WC_Product $product )
 *                            the swatches before they are printed. Each item:
 *                            value, label, color, image (URL).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Swatches {

	/** Term meta that holds the attachment ID of the swatch picture of an attribute term. */
	const IMAGE_META = 'imagint_swatch_image';

	public static function init() {
		// The picture field on the attribute term screens.
		add_action( 'admin_init', array( __CLASS__, 'register_term_fields' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );

		// The swatches. The filter is WooCommerce's own: one dropdown at a time.
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( __CLASS__, 'filter_dropdown' ), 20, 2 );
	}

	/* ------------------------------------------------------------
	 * Settings
	 * ---------------------------------------------------------- */

	/** The saved settings (see Admin_Menu::get_settings()). */
	public static function settings() {
		$s = class_exists( 'Admin_Menu' ) ? Admin_Menu::get_settings() : array();

		$shape = isset( $s['sw_shape'] ) ? $s['sw_shape'] : 'circle';
		$na    = isset( $s['sw_unavailable'] ) ? $s['sw_unavailable'] : 'cross';

		return array(
			'enabled'     => isset( $s['sw_enabled'] ) && 'yes' === $s['sw_enabled'],
			'shape'       => in_array( $shape, array( 'circle', 'rounded', 'square' ), true ) ? $shape : 'circle',
			'size'        => isset( $s['sw_size'] ) ? max( 20, min( 80, (int) $s['sw_size'] ) ) : 36,
			'selected'    => ( isset( $s['sw_selected'] ) && sanitize_hex_color( $s['sw_selected'] ) ) ? $s['sw_selected'] : '#111827',
			'unavailable' => in_array( $na, array( 'cross', 'blur', 'hide' ), true ) ? $na : 'cross',
			'tooltip'     => ! isset( $s['sw_tooltip'] ) || 'yes' === $s['sw_tooltip'],
			'labels'      => ! isset( $s['sw_labels'] ) || 'yes' === $s['sw_labels'],
			'show_value'  => ! isset( $s['sw_show_value'] ) || 'yes' === $s['sw_show_value'],
		);
	}

	/** Script handles the Add to Cart and Quick View widgets load: only when swatches are switched on. */
	public static function scripts() {
		return self::settings()['enabled'] ? array( 'swatches-script' ) : array();
	}

	/** Style handles, same rule. */
	public static function styles() {
		return self::settings()['enabled'] ? array( 'swatches-style' ) : array();
	}

	/* ------------------------------------------------------------
	 * Swatch picture on the attribute term screens
	 * ---------------------------------------------------------- */

	/** Add the "Swatch image" field to every product attribute term screen. */
	public static function register_term_fields() {
		if ( ! function_exists( 'wc_get_attribute_taxonomy_names' ) ) {
			return;
		}
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( __CLASS__, 'term_field_add' ) );
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'term_field_edit' ), 10, 1 );
			add_action( 'created_' . $taxonomy, array( __CLASS__, 'term_field_save' ), 10, 1 );
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'term_field_save' ), 10, 1 );
		}
	}

	/** The media picker only loads on term screens. */
	public static function admin_assets( $hook ) {
		if ( ! in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) ) {
			return;
		}
		$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 0 !== strpos( $taxonomy, 'pa_' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script(
			'imagint-swatches-admin',
			Assets_Loader::url( 'assets/swatches/swatches-admin.js' ),
			array( 'jquery' ),
			Assets_Loader::version( 'assets/swatches/swatches-admin.js' ),
			true
		);
		wp_localize_script(
			'imagint-swatches-admin',
			'imagintSwatchesAdmin',
			array(
				'title'  => __( 'Choose the swatch picture', 'elementor-addon' ),
				'button' => __( 'Use this picture', 'elementor-addon' ),
			)
		);
	}

	/** The field itself: a picture, a Choose button and a Remove button. */
	private static function field_html( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		$url           = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'thumbnail' ) : '';
		?>
		<div class="imagint-sw-field">
			<span class="imagint-sw-field__preview" style="display:inline-block;width:60px;height:60px;border:1px solid #c3c4c7;border-radius:4px;overflow:hidden;vertical-align:middle;background:#f6f7f7">
				<?php if ( $url ) : ?>
					<img src="<?php echo esc_url( $url ); ?>" alt="" style="width:100%;height:100%;object-fit:cover">
				<?php endif; ?>
			</span>
			<input type="hidden" name="imagint_swatch_image" value="<?php echo esc_attr( $attachment_id ? $attachment_id : '' ); ?>">
			<button type="button" class="button imagint-sw-field__choose"><?php esc_html_e( 'Choose picture', 'elementor-addon' ); ?></button>
			<button type="button" class="button imagint-sw-field__remove"<?php echo $attachment_id ? '' : ' style="display:none"'; ?>><?php esc_html_e( 'Remove', 'elementor-addon' ); ?></button>
		</div>
		<?php
	}

	public static function term_field_add() {
		?>
		<div class="form-field">
			<label><?php esc_html_e( 'Swatch image', 'elementor-addon' ); ?></label>
			<?php self::field_html( 0 ); ?>
			<p class="description"><?php esc_html_e( 'A small picture (a pattern, a fabric, a material) shown as the swatch in Variation Swatches. It is used instead of the swatch colour.', 'elementor-addon' ); ?></p>
		</div>
		<?php
	}

	public static function term_field_edit( $term ) {
		$value = ( $term && ! empty( $term->term_id ) ) ? get_term_meta( $term->term_id, self::IMAGE_META, true ) : 0;
		?>
		<tr class="form-field">
			<th scope="row"><label><?php esc_html_e( 'Swatch image', 'elementor-addon' ); ?></label></th>
			<td>
				<?php self::field_html( $value ); ?>
				<p class="description"><?php esc_html_e( 'A small picture (a pattern, a fabric, a material) shown as the swatch in Variation Swatches. It is used instead of the swatch colour.', 'elementor-addon' ); ?></p>
			</td>
		</tr>
		<?php
	}

	public static function term_field_save( $term_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress checks the nonce of the term screens before these hooks run.
		if ( ! isset( $_POST['imagint_swatch_image'] ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$id = absint( wp_unslash( $_POST['imagint_swatch_image'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $id && wp_attachment_is_image( $id ) ) {
			update_term_meta( $term_id, self::IMAGE_META, $id );
		} else {
			delete_term_meta( $term_id, self::IMAGE_META );
		}
	}

	/* ------------------------------------------------------------
	 * The swatches
	 * ---------------------------------------------------------- */

	/** The picture URL of an attribute term, or ''. */
	public static function term_image_url( $term ) {
		if ( ! $term || empty( $term->term_id ) ) {
			return '';
		}
		$id = absint( get_term_meta( $term->term_id, self::IMAGE_META, true ) );
		if ( ! $id ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $id, 'woocommerce_gallery_thumbnail' );
		return $url ? $url : '';
	}

	/**
	 * The swatches of one attribute.
	 *
	 * @param string     $attribute Attribute name (pa_color, or the name of a custom attribute).
	 * @param array      $options   The values of the dropdown (term slugs, or the custom values).
	 * @param WC_Product $product   Product.
	 * @return array[] Each: value, label, color, image.
	 */
	private static function items( $attribute, array $options, $product ) {
		$terms = array();
		if ( taxonomy_exists( $attribute ) ) {
			$found = wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) );
			if ( is_array( $found ) ) {
				foreach ( $found as $term ) {
					$terms[ $term->slug ] = $term;
				}
			}
		}

		$items = array();
		foreach ( $options as $option ) {
			$option = (string) $option;
			$item   = array(
				'value' => $option,
				'label' => $option,
				'color' => '',
				'image' => '',
			);
			if ( isset( $terms[ $option ] ) ) {
				$item['label'] = $terms[ $option ]->name;
				$item['image'] = self::term_image_url( $terms[ $option ] );
				if ( '' === $item['image'] && class_exists( 'Imagint_Product_Filter' ) ) {
					$item['color'] = Imagint_Product_Filter::swatch_color( $terms[ $option ] );
				}
			}
			$items[] = $item;
		}
		return $items;
	}

	/**
	 * WooCommerce's filter for the dropdown of one attribute: add the swatches
	 * next to the (hidden) dropdown.
	 *
	 * @param string $html Dropdown HTML.
	 * @param array  $args wc_dropdown_variation_attribute_options() arguments.
	 * @return string
	 */
	public static function filter_dropdown( $html, $args ) {
		$s = self::settings();
		if ( ! $s['enabled'] || ! is_array( $args ) || empty( $args['options'] ) || empty( $args['product'] ) || ! $args['product'] instanceof WC_Product ) {
			return $html;
		}

		$product   = $args['product'];
		$attribute = isset( $args['attribute'] ) ? (string) $args['attribute'] : '';
		if ( '' === $attribute || ! apply_filters( 'imagint_swatches_enabled', true, $attribute, $product ) ) {
			return $html;
		}

		$items = apply_filters( 'imagint_swatches_items', self::items( $attribute, (array) $args['options'], $product ), $attribute, $product );
		if ( empty( $items ) || ! is_array( $items ) ) {
			return $html;
		}

		// An attribute with no colour and no picture only becomes text buttons when that is switched on.
		$visual = false;
		foreach ( $items as $item ) {
			if ( ! empty( $item['color'] ) || ! empty( $item['image'] ) ) {
				$visual = true;
				break;
			}
		}
		if ( ! $visual && ! $s['labels'] ) {
			return $html;
		}

		if ( wp_script_is( 'swatches-script', 'registered' ) ) {
			wp_enqueue_script( 'swatches-script' );
		}
		if ( wp_style_is( 'swatches-style', 'registered' ) ) {
			wp_enqueue_style( 'swatches-style' );
		}

		$selected = isset( $args['selected'] ) ? (string) $args['selected'] : '';
		$name     = wc_attribute_label( $attribute, $product );

		$classes = array( 'imagint-sw', 'imagint-sw--' . $s['shape'], 'imagint-sw--na-' . $s['unavailable'] );
		if ( $s['tooltip'] ) {
			$classes[] = 'imagint-sw--tip';
		}

		$out  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-show-value="' . ( $s['show_value'] ? '1' : '0' ) . '" style="--imagint-sw-size:' . (int) $s['size'] . 'px;--imagint-sw-on:' . esc_attr( $s['selected'] ) . '">';
		$out .= '<div class="imagint-sw__select">' . $html . '</div>';
		$out .= '<ul class="imagint-sw__list" role="group" aria-label="' . esc_attr( $name ) . '">';

		foreach ( $items as $item ) {
			$value = isset( $item['value'] ) ? (string) $item['value'] : '';
			$label = isset( $item['label'] ) ? wp_strip_all_tags( (string) $item['label'] ) : $value;
			$color = ! empty( $item['color'] ) ? sanitize_hex_color( (string) $item['color'] ) : '';
			$image = ! empty( $item['image'] ) ? esc_url( (string) $item['image'] ) : '';

			if ( $image ) {
				$type = 'image';
			} elseif ( $color ) {
				$type = 'color';
			} else {
				$type = 'label';
			}

			$out .= '<li class="imagint-sw__li"><button type="button" class="imagint-sw__item imagint-sw__item--' . esc_attr( $type ) . '"'
				. ' data-value="' . esc_attr( $value ) . '" data-label="' . esc_attr( $label ) . '" aria-pressed="' . ( $value === $selected ? 'true' : 'false' ) . '"'
				. ( 'color' === $type ? ' style="--imagint-sw-c:' . esc_attr( $color ) . '"' : '' ) . '>';
			if ( 'image' === $type ) {
				$out .= '<img src="' . $image . '" alt="" loading="lazy">';
				$out .= '<span class="imagint-sw__sr">' . esc_html( $label ) . '</span>';
			} elseif ( 'color' === $type ) {
				$out .= '<span class="imagint-sw__dot"></span><span class="imagint-sw__sr">' . esc_html( $label ) . '</span>';
			} else {
				$out .= '<span class="imagint-sw__text">' . esc_html( $label ) . '</span>';
			}
			$out .= '</button></li>';
		}

		$out .= '</ul></div>';
		return $out;
	}
}
