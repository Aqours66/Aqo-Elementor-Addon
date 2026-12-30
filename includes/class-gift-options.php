<?php
/**
 * Gift Options (WooCommerce): gift wrap and a gift message at checkout
 *
 *  - Gift wrap: a tick box (or a choice between wrap styles, each with its own price) that adds a
 *    fee to the order. The fee can be free above a cart subtotal, taxable or not, and is left out
 *    when the cart has nothing to ship (virtual and downloadable products only).
 *  - Gift message: an optional "To" name and a short message, kept with the order. The shop sees
 *    them on the order screen and in the order emails, the customer on the order page.
 *
 * Both classic checkout (the [woocommerce_checkout] shortcode) and the block checkout work.
 *
 *  - Classic checkout: the box is printed by PHP after the order notes. Its fields are posted with
 *    the checkout form, and the wrap choices re-calculate the totals through WooCommerce's own
 *    update_checkout request.
 *  - Block checkout: assets/gift-options/gift-options.js draws the same box under the order notes.
 *    A wrap choice is sent to the Store API (extensionCartUpdate) so the order summary updates; the
 *    name and message travel with the Place order request (checkout extension data), so they are
 *    never lost to a race between typing and clicking the button.
 *
 * What the visitor chose is kept in the WooCommerce session until the cart is emptied. The price is
 * always worked out on the server from the saved settings, never taken from the browser.
 *
 * Order meta (written through the WC_Order API, so it works with and without HPOS):
 *   _imagint_gift_wrap     name of the chosen wrap style (empty when there is no wrap)
 *   _imagint_gift_to       the "To" name
 *   _imagint_gift_message  the message
 *
 * Settings: option imagint_gift_options, edited in Imagint Addons > WooCommerce > Gift options.
 * The feature is off until it is switched on there.
 *
 * Filters:
 *   imagint_gift_settings ( array )                       the settings after they are read.
 *   imagint_gift_fee      ( array|null $fee, array $state, array $settings, float $subtotal )
 *                         the fee array( label, amount ) before it is added; return null for no fee.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Gift_Options {

	/** Option holding the settings. */
	const OPTION = 'imagint_gift_options';

	/** WooCommerce session key. */
	const SESSION = 'imagint_gift';

	/** Store API namespace (cart update, cart data and checkout extension data). */
	const NS = 'imagint-gift';

	/** Admin form: nonce action and admin-post action. */
	const NONCE  = 'imagint_gift_save';
	const ACTION = 'imagint_gift_save';

	/** Order meta keys. */
	const META_WRAP    = '_imagint_gift_wrap';
	const META_TO      = '_imagint_gift_to';
	const META_MESSAGE = '_imagint_gift_message';

	/** Most wrap styles, longest name and "To" name, in characters. */
	const MAX_STYLES   = 6;
	const MAX_NAME     = 60;

	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_save' ) );
		}

		// Shown on orders even if the feature is switched off later: an order that was already placed keeps its gift details.
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( __CLASS__, 'print_admin_order' ), 20 );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'print_order_details' ), 20 );
		add_filter( 'woocommerce_email_order_meta_fields', array( __CLASS__, 'email_fields' ), 20, 3 );

		if ( ! self::is_enabled() ) {
			return;
		}

		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'add_fee' ), 15 );
		add_action( 'woocommerce_cart_emptied', array( __CLASS__, 'forget' ) );

		// Classic checkout.
		add_action( 'woocommerce_after_order_notes', array( __CLASS__, 'print_box' ) );
		add_action( 'woocommerce_checkout_update_order_review', array( __CLASS__, 'classic_update_review' ) );
		add_action( 'woocommerce_before_checkout_process', array( __CLASS__, 'classic_before_process' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'classic_create_order' ), 20 );

		// Block checkout.
		add_action( 'init', array( __CLASS__, 'register_store_api' ), 20 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'block_create_order' ), 20, 2 );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/* ------------------------------------------------------------
	 * Settings
	 * ---------------------------------------------------------- */

	/** The settings and what they start as. */
	public static function defaults() {
		return array(
			'enabled'       => 'no',
			'wrap'          => 'yes',
			'wrap_label'    => 'Gift wrap',
			'wrap_text'     => 'Wrap my order as a gift',
			'wrap_price'    => '5',
			'wrap_styles'   => '',
			'free_over'     => '',
			'taxable'       => 'no',
			'tax_class'     => '',
			'message'       => 'yes',
			'to_field'      => 'yes',
			'message_label' => 'Gift message',
			'max_length'    => 200,
			'title'         => 'Gift options',
			'physical_only' => 'yes',
		);
	}

	/** The saved settings, with every missing one filled in. */
	public static function settings() {
		$saved = get_option( self::OPTION, array() );
		$s     = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		/** This filter is described at the top of the file. */
		$s = apply_filters( 'imagint_gift_settings', $s );
		return is_array( $s ) ? array_merge( self::defaults(), $s ) : self::defaults();
	}

	public static function is_enabled() {
		$s = self::settings();
		return 'yes' === $s['enabled'];
	}

	/**
	 * Clean what the admin form sent.
	 *
	 * @param array $raw Unslashed form values.
	 * @return array The settings to save.
	 */
	public static function clean_settings( array $raw ) {
		$d   = self::defaults();
		$box = function ( $key ) use ( $raw ) {
			return ! empty( $raw[ $key ] ) ? 'yes' : 'no';
		};
		$txt = function ( $key, $max ) use ( $raw, $d ) {
			$v = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? trim( sanitize_text_field( (string) $raw[ $key ] ) ) : '';
			$v = '' === $v ? $d[ $key ] : $v;
			return self::cut( $v, $max );
		};

		$free = isset( $raw['free_over'] ) && is_scalar( $raw['free_over'] ) ? self::to_number( $raw['free_over'] ) : 0.0;
		$out  = array(
			'enabled'       => $box( 'enabled' ),
			'wrap'          => $box( 'wrap' ),
			'wrap_label'    => $txt( 'wrap_label', self::MAX_NAME ),
			'wrap_text'     => $txt( 'wrap_text', 120 ),
			'wrap_price'    => (string) self::to_number( isset( $raw['wrap_price'] ) && is_scalar( $raw['wrap_price'] ) ? $raw['wrap_price'] : '0' ),
			'wrap_styles'   => isset( $raw['wrap_styles'] ) && is_scalar( $raw['wrap_styles'] ) ? self::cut( sanitize_textarea_field( (string) $raw['wrap_styles'] ), 1200 ) : '',
			'free_over'     => $free > 0 ? (string) $free : '',
			'taxable'       => $box( 'taxable' ),
			'tax_class'     => isset( $raw['tax_class'] ) && is_scalar( $raw['tax_class'] ) ? sanitize_title( (string) $raw['tax_class'] ) : '',
			'message'       => $box( 'message' ),
			'to_field'      => $box( 'to_field' ),
			'message_label' => $txt( 'message_label', self::MAX_NAME ),
			'max_length'    => max( 50, min( 500, isset( $raw['max_length'] ) ? absint( $raw['max_length'] ) : $d['max_length'] ) ),
			'title'         => $txt( 'title', self::MAX_NAME ),
			'physical_only' => $box( 'physical_only' ),
		);
		return $out;
	}

	/** A price typed by a person ("5", "5.50", "5,50", "RM 5") as a number that is never below 0. */
	public static function to_number( $value ) {
		$v = trim( (string) $value );
		// "1,000.50" has both marks: the comma groups thousands. "5,50" has only a comma: it is the decimal point.
		$v = false !== strpos( $v, '.' ) ? str_replace( ',', '', $v ) : str_replace( ',', '.', $v );
		$v = preg_replace( '/[^0-9.]/', '', $v );
		if ( ! is_string( $v ) || '' === $v ) {
			return 0.0;
		}
		// Keep the first dot as the decimal point.
		$parts = explode( '.', $v );
		$v     = $parts[0] . ( isset( $parts[1] ) ? '.' . $parts[1] : '' );
		return max( 0.0, round( (float) $v, 4 ) );
	}

	/** Shorten text to a number of characters. */
	private static function cut( $text, $max ) {
		$text = (string) $text;
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/**
	 * The wrap styles.
	 *
	 * Each line of the "Wrap styles" setting is "Name | price". With no lines there is one style,
	 * named after the Gift wrap label, with the single price.
	 *
	 * @param array $s Settings.
	 * @return array[] List of array( name, price ).
	 */
	public static function styles( array $s ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $s['wrap_styles'] ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$bits  = explode( '|', $line, 2 );
			$name  = self::cut( trim( $bits[0] ), self::MAX_NAME );
			$price = isset( $bits[1] ) ? self::to_number( $bits[1] ) : self::to_number( $s['wrap_price'] );
			if ( '' === $name ) {
				continue;
			}
			$out[] = array(
				'name'  => $name,
				'price' => $price,
			);
			if ( count( $out ) >= self::MAX_STYLES ) {
				break;
			}
		}
		if ( ! $out ) {
			$out[] = array(
				'name'  => (string) $s['wrap_label'],
				'price' => self::to_number( $s['wrap_price'] ),
			);
		}
		return $out;
	}

	/* ------------------------------------------------------------
	 * What the visitor chose
	 * ---------------------------------------------------------- */

	/**
	 * A choice cleaned up: always the same four keys, every value safe to store.
	 *
	 * @param array $raw      wrap, style, to, message (any may be missing).
	 * @param array $settings Settings.
	 * @return array wrap (bool), style (int), to (string), message (string)
	 */
	public static function clean_state( array $raw, array $settings ) {
		$styles = self::styles( $settings );
		$style  = isset( $raw['style'] ) && is_numeric( $raw['style'] ) ? (int) $raw['style'] : 0;
		if ( $style < 0 || $style >= count( $styles ) ) {
			$style = 0;
		}
		$to      = isset( $raw['to'] ) && is_scalar( $raw['to'] ) ? trim( sanitize_text_field( (string) $raw['to'] ) ) : '';
		$message = isset( $raw['message'] ) && is_scalar( $raw['message'] ) ? trim( sanitize_textarea_field( (string) $raw['message'] ) ) : '';
		return array(
			'wrap'    => 'yes' === $settings['wrap'] && ! empty( $raw['wrap'] ),
			'style'   => $style,
			'to'      => 'yes' === $settings['to_field'] && 'yes' === $settings['message'] ? self::cut( $to, self::MAX_NAME ) : '',
			'message' => 'yes' === $settings['message'] ? self::cut( $message, max( 50, min( 500, (int) $settings['max_length'] ) ) ) : '',
		);
	}

	/** The choice kept in the session. */
	public static function state() {
		$raw = array();
		if ( function_exists( 'WC' ) && is_object( WC() ) && ! empty( WC()->session ) ) {
			$saved = WC()->session->get( self::SESSION );
			$raw   = is_array( $saved ) ? $saved : array();
		}
		return self::clean_state( $raw, self::settings() );
	}

	/** Keep a choice in the session. */
	private static function remember( array $state ) {
		if ( function_exists( 'WC' ) && is_object( WC() ) && ! empty( WC()->session ) ) {
			WC()->session->set( self::SESSION, self::clean_state( $state, self::settings() ) );
		}
	}

	/** Forget the choice (the cart was emptied: the order was placed, or the cart was cleared). */
	public static function forget() {
		if ( function_exists( 'WC' ) && is_object( WC() ) && ! empty( WC()->session ) ) {
			WC()->session->set( self::SESSION, null );
		}
	}

	/** A choice from form fields (the classic checkout posts them with these names). */
	public static function state_from_fields( array $fields ) {
		return self::clean_state(
			array(
				'wrap'    => ! empty( $fields['imagint_gift_wrap'] ),
				'style'   => isset( $fields['imagint_gift_style'] ) ? $fields['imagint_gift_style'] : 0,
				'to'      => isset( $fields['imagint_gift_to'] ) ? $fields['imagint_gift_to'] : '',
				'message' => isset( $fields['imagint_gift_message'] ) ? $fields['imagint_gift_message'] : '',
			),
			self::settings()
		);
	}

	/* ------------------------------------------------------------
	 * The fee
	 * ---------------------------------------------------------- */

	/** Can this cart be gift wrapped: it has something and (unless switched off) something to ship. */
	public static function cart_qualifies( $cart, array $s ) {
		if ( ! is_object( $cart ) || ! method_exists( $cart, 'is_empty' ) || $cart->is_empty() ) {
			return false;
		}
		if ( 'yes' === $s['physical_only'] && method_exists( $cart, 'needs_shipping' ) && ! $cart->needs_shipping() ) {
			return false;
		}
		return true;
	}

	/** Does the cart subtotal reach the "free above" amount? */
	public static function is_free( array $s, $subtotal ) {
		$free = self::to_number( $s['free_over'] );
		return $free > 0 && (float) $subtotal >= $free;
	}

	/**
	 * The fee for a choice.
	 *
	 * @param array $state    A cleaned choice.
	 * @param array $s        Settings.
	 * @param float $subtotal Cart subtotal.
	 * @return array|null array( label, amount ) or null for no fee.
	 */
	public static function fee_for( array $state, array $s, $subtotal ) {
		if ( 'yes' !== $s['wrap'] || empty( $state['wrap'] ) ) {
			return null;
		}
		$styles = self::styles( $s );
		$style  = isset( $styles[ $state['style'] ] ) ? $styles[ $state['style'] ] : $styles[0];
		$amount = self::is_free( $s, $subtotal ) ? 0.0 : (float) $style['price'];
		$label  = count( $styles ) > 1 ? sprintf( '%s (%s)', $s['wrap_label'], $style['name'] ) : (string) $style['name'];
		$fee    = array(
			'label'  => $label,
			'amount' => $amount,
		);
		/** This filter is described at the top of the file. */
		$fee = apply_filters( 'imagint_gift_fee', $fee, $state, $s, (float) $subtotal );
		return is_array( $fee ) && isset( $fee['label'], $fee['amount'] ) ? $fee : null;
	}

	/** woocommerce_cart_calculate_fees. A free wrap adds no line: there is nothing to charge. */
	public static function add_fee( $cart ) {
		if ( ( function_exists( 'is_admin' ) && is_admin() && ! defined( 'DOING_AJAX' ) ) || ! is_object( $cart ) ) {
			return;
		}
		$s = self::settings();
		if ( ! self::cart_qualifies( $cart, $s ) ) {
			return;
		}
		$fee = self::fee_for( self::state(), $s, (float) $cart->get_subtotal() );
		if ( ! $fee || (float) $fee['amount'] <= 0 ) {
			return;
		}
		$cart->add_fee( $fee['label'], (float) $fee['amount'], 'yes' === $s['taxable'], (string) $s['tax_class'] );
	}

	/** A price as text for the checkout ("Free" when the wrap is free). */
	public static function price_text( $amount, $free ) {
		if ( $free || (float) $amount <= 0 ) {
			return __( 'Free', 'elementor-addon' );
		}
		$html = function_exists( 'wc_price' ) ? wc_price( $amount ) : number_format_i18n( (float) $amount, 2 );
		return html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	}

	/** Price text of every style, in the order of styles(). */
	public static function price_texts( array $s ) {
		$free = false;
		if ( function_exists( 'WC' ) && is_object( WC() ) && ! empty( WC()->cart ) ) {
			$free = self::is_free( $s, (float) WC()->cart->get_subtotal() );
		}
		$out = array();
		foreach ( self::styles( $s ) as $style ) {
			$out[] = self::price_text( $style['price'], $free );
		}
		return $out;
	}

	/* ------------------------------------------------------------
	 * Classic checkout
	 * ---------------------------------------------------------- */

	/** Is the box worth showing for this cart? */
	private static function box_visible() {
		$s = self::settings();
		if ( 'yes' !== $s['wrap'] && 'yes' !== $s['message'] ) {
			return false;
		}
		return function_exists( 'WC' ) && is_object( WC() ) && ! empty( WC()->cart ) && self::cart_qualifies( WC()->cart, $s );
	}

	/** woocommerce_after_order_notes: the box, with plain form fields. */
	public static function print_box() {
		if ( ! self::box_visible() ) {
			return;
		}
		$s      = self::settings();
		$state  = self::state();
		$styles = self::styles( $s );
		$prices = self::price_texts( $s );
		$multi  = count( $styles ) > 1;
		?>
		<div class="imagint-gift update_totals_on_change" id="imagint-gift">
			<input type="hidden" name="imagint_gift_present" value="1" />
			<h3 class="imagint-gift__title"><?php echo esc_html( $s['title'] ); ?></h3>

			<?php if ( 'yes' === $s['wrap'] ) : ?>
				<label class="imagint-gift__wrap">
					<input type="checkbox" class="imagint-gift__tick" name="imagint_gift_wrap" value="1" <?php checked( $state['wrap'] ); ?> />
					<span class="imagint-gift__wrap-text"><?php echo esc_html( $s['wrap_text'] ); ?></span>
					<?php if ( ! $multi ) : ?>
						<span class="imagint-gift__price"><?php echo esc_html( $prices[0] ); ?></span>
					<?php endif; ?>
				</label>
				<?php if ( $multi ) : ?>
					<div class="imagint-gift__styles">
						<?php foreach ( $styles as $i => $style ) : ?>
							<label class="imagint-gift__style">
								<input type="radio" name="imagint_gift_style" value="<?php echo esc_attr( $i ); ?>" <?php checked( (int) $state['style'], $i ); ?> />
								<span><?php echo esc_html( $style['name'] ); ?></span>
								<span class="imagint-gift__price"><?php echo esc_html( $prices[ $i ] ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( 'yes' === $s['message'] ) : ?>
				<?php if ( 'yes' === $s['to_field'] ) : ?>
					<p class="form-row imagint-gift__field">
						<label for="imagint_gift_to"><?php esc_html_e( 'To', 'elementor-addon' ); ?></label>
						<input type="text" class="input-text" id="imagint_gift_to" name="imagint_gift_to" maxlength="<?php echo esc_attr( self::MAX_NAME ); ?>" value="<?php echo esc_attr( $state['to'] ); ?>" />
					</p>
				<?php endif; ?>
				<p class="form-row imagint-gift__field">
					<label for="imagint_gift_message"><?php echo esc_html( $s['message_label'] ); ?></label>
					<textarea class="input-text" id="imagint_gift_message" name="imagint_gift_message" rows="3" maxlength="<?php echo esc_attr( (int) $s['max_length'] ); ?>"><?php echo esc_textarea( $state['message'] ); ?></textarea>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/** woocommerce_checkout_update_order_review: the form was posted by WooCommerce's own totals refresh. */
	public static function classic_update_review( $posted ) {
		$fields = array();
		parse_str( (string) $posted, $fields );
		if ( empty( $fields['imagint_gift_present'] ) ) {
			return;
		}
		self::remember( self::state_from_fields( $fields ) );
	}

	/** woocommerce_before_checkout_process: Place order was clicked (WooCommerce has checked its nonce). */
	public static function classic_before_process() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies its checkout nonce before this action runs.
		if ( empty( $_POST['imagint_gift_present'] ) ) {
			return;
		}
		$posted = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_state() cleans every value.
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		self::remember( self::state_from_fields( is_array( $posted ) ? $posted : array() ) );
	}

	/** woocommerce_checkout_create_order: write the details to the order (WooCommerce saves it after this). */
	public static function classic_create_order( $order ) {
		self::save_to_order( $order, self::state() );
	}

	/* ------------------------------------------------------------
	 * Block checkout
	 * ---------------------------------------------------------- */

	public static function register_store_api() {
		if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			woocommerce_store_api_register_update_callback(
				array(
					'namespace' => self::NS,
					'callback'  => array( __CLASS__, 'store_api_update' ),
				)
			);
		}
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		// What the box needs to draw itself, sent with every cart response.
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'cart',
				'namespace'       => self::NS,
				'data_callback'   => array( __CLASS__, 'store_api_data' ),
				'schema_callback' => array( __CLASS__, 'store_api_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
		// The name and the message, sent with the Place order request.
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'checkout',
				'namespace'       => self::NS,
				'data_callback'   => '__return_empty_array',
				'schema_callback' => array( __CLASS__, 'store_api_checkout_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/** Cart update from the box: any of wrap, style, to, message. */
	public static function store_api_update( $data ) {
		if ( ! is_array( $data ) ) {
			return;
		}
		$state = self::state();
		foreach ( array( 'wrap', 'style', 'to', 'message' ) as $key ) {
			if ( array_key_exists( $key, $data ) ) {
				$state[ $key ] = $data[ $key ];
			}
		}
		self::remember( $state );
		if ( function_exists( 'WC' ) && is_object( WC() ) && ! empty( WC()->cart ) ) {
			WC()->cart->calculate_totals();
		}
	}

	/** Data sent with the cart: the choice, the price of each style and whether the box is shown at all. */
	public static function store_api_data() {
		$s     = self::settings();
		$state = self::state();
		return array(
			'visible' => self::box_visible(),
			'wrap'    => (bool) $state['wrap'],
			'style'   => (int) $state['style'],
			'to'      => (string) $state['to'],
			'message' => (string) $state['message'],
			'prices'  => self::price_texts( $s ),
		);
	}

	public static function store_api_schema() {
		return array(
			'visible' => array( 'type' => 'boolean', 'readonly' => true ),
			'wrap'    => array( 'type' => 'boolean', 'readonly' => true ),
			'style'   => array( 'type' => 'integer', 'readonly' => true ),
			'to'      => array( 'type' => 'string', 'readonly' => true ),
			'message' => array( 'type' => 'string', 'readonly' => true ),
			'prices'  => array(
				'type'     => 'array',
				'readonly' => true,
				'items'    => array( 'type' => 'string' ),
			),
		);
	}

	public static function store_api_checkout_schema() {
		return array(
			'to'      => array(
				'type'     => array( 'string', 'null' ),
				'readonly' => false,
			),
			'message' => array(
				'type'     => array( 'string', 'null' ),
				'readonly' => false,
			),
		);
	}

	/**
	 * woocommerce_store_api_checkout_update_order_from_request: the order of a block checkout.
	 *
	 * @param WC_Order        $order   The order, not saved yet.
	 * @param WP_REST_Request $request The Place order request.
	 */
	public static function block_create_order( $order, $request ) {
		$state = self::state();
		$ext   = is_object( $request ) && isset( $request['extensions'] ) ? $request['extensions'] : array();
		if ( is_array( $ext ) && isset( $ext[ self::NS ] ) && is_array( $ext[ self::NS ] ) ) {
			foreach ( array( 'to', 'message' ) as $key ) {
				if ( isset( $ext[ self::NS ][ $key ] ) ) {
					$state[ $key ] = $ext[ self::NS ][ $key ];
				}
			}
		}
		$state = self::clean_state( $state, self::settings() );
		self::remember( $state );
		self::save_to_order( $order, $state );
	}

	/** Script and style of the checkout box. */
	public static function assets() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
			return;
		}
		$s = self::settings();
		if ( 'yes' !== $s['wrap'] && 'yes' !== $s['message'] ) {
			return;
		}
		$css = 'assets/gift-options/gift-options.css';
		$js  = 'assets/gift-options/gift-options.js';
		wp_enqueue_style( 'imagint-gift-options', Assets_Loader::url( $css ), array(), Assets_Loader::version( $css ) );

		// The script is only for the block checkout; it waits for the checkout package, which only loads there.
		$deps = array( 'wp-data' );
		if ( wp_script_is( 'wc-blocks-checkout', 'registered' ) ) {
			$deps[] = 'wc-blocks-checkout';
		}
		wp_enqueue_script( 'imagint-gift-options', Assets_Loader::url( $js ), $deps, Assets_Loader::version( $js ), true );

		$styles = array();
		foreach ( self::styles( $s ) as $style ) {
			$styles[] = $style['name'];
		}
		wp_localize_script(
			'imagint-gift-options',
			'imagintGift',
			array(
				'ns'        => self::NS,
				'title'     => $s['title'],
				'wrapOn'    => 'yes' === $s['wrap'],
				'wrapText'  => $s['wrap_text'],
				'styles'    => $styles,
				'prices'    => self::price_texts( $s ),
				'messageOn' => 'yes' === $s['message'],
				'toOn'      => 'yes' === $s['to_field'],
				'toLabel'   => __( 'To', 'elementor-addon' ),
				'msgLabel'  => $s['message_label'],
				'max'       => (int) $s['max_length'],
				'maxTo'     => self::MAX_NAME,
				'state'     => self::state(),
				'error'     => __( 'The gift options could not be updated. Please try again.', 'elementor-addon' ),
			)
		);
	}

	/* ------------------------------------------------------------
	 * The order
	 * ---------------------------------------------------------- */

	/**
	 * Write the gift details to an order (not saved here: the checkout saves it).
	 *
	 * @param WC_Order $order Order.
	 * @param array    $state A cleaned choice.
	 */
	public static function save_to_order( $order, array $state ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'update_meta_data' ) ) {
			return;
		}
		$s    = self::settings();
		$cart = function_exists( 'WC' ) && is_object( WC() ) ? WC()->cart : null;
		if ( ! self::cart_qualifies( $cart, $s ) ) {
			return;
		}
		$styles = self::styles( $s );
		$wrap   = ! empty( $state['wrap'] ) && 'yes' === $s['wrap'];
		$name   = $wrap ? ( isset( $styles[ $state['style'] ] ) ? $styles[ $state['style'] ]['name'] : $styles[0]['name'] ) : '';

		$values = array(
			self::META_WRAP    => $name,
			self::META_TO      => (string) $state['to'],
			self::META_MESSAGE => (string) $state['message'],
		);
		foreach ( $values as $key => $value ) {
			if ( '' !== $value ) {
				$order->update_meta_data( $key, $value );
			}
		}
	}

	/**
	 * The gift details of an order.
	 *
	 * @param WC_Order $order Order.
	 * @return array Label => text, empty when the order has none.
	 */
	public static function order_details( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return array();
		}
		$out  = array();
		$wrap = (string) $order->get_meta( self::META_WRAP );
		$to   = (string) $order->get_meta( self::META_TO );
		$msg  = (string) $order->get_meta( self::META_MESSAGE );
		if ( '' !== $wrap ) {
			$out[ __( 'Gift wrap', 'elementor-addon' ) ] = $wrap;
		}
		if ( '' !== $to ) {
			$out[ __( 'Gift to', 'elementor-addon' ) ] = $to;
		}
		if ( '' !== $msg ) {
			$out[ __( 'Gift message', 'elementor-addon' ) ] = $msg;
		}
		return $out;
	}

	/** The order screen: under the shipping address, where the person who packs the parcel looks. */
	public static function print_admin_order( $order ) {
		$details = self::order_details( $order );
		if ( ! $details ) {
			return;
		}
		echo '<div class="imagint-gift-admin" style="clear:both"><h3>' . esc_html__( 'Gift', 'elementor-addon' ) . '</h3>';
		foreach ( $details as $label => $value ) {
			echo '<p><strong>' . esc_html( $label ) . ':</strong><br />' . nl2br( esc_html( $value ) ) . '</p>';
		}
		echo '</div>';
	}

	/** The order page of the customer (thank you page, My Account). */
	public static function print_order_details( $order ) {
		$details = self::order_details( $order );
		if ( ! $details ) {
			return;
		}
		echo '<section class="imagint-gift-details"><h2 class="woocommerce-column__title">' . esc_html__( 'Gift', 'elementor-addon' ) . '</h2><ul style="list-style:none;margin:0;padding:0">';
		foreach ( $details as $label => $value ) {
			echo '<li><strong>' . esc_html( $label ) . ':</strong> ' . nl2br( esc_html( $value ) ) . '</li>';
		}
		echo '</ul></section>';
	}

	/** The order emails: the shop and the customer both see the gift details. */
	public static function email_fields( $fields, $sent_to_admin, $order ) {
		$fields = is_array( $fields ) ? $fields : array();
		foreach ( self::order_details( $order ) as $label => $value ) {
			$fields[ 'imagint_gift_' . sanitize_key( $label ) ] = array(
				'label' => $label,
				'value' => $value,
			);
		}
		return $fields;
	}

	/* ------------------------------------------------------------
	 * Admin screen
	 * ---------------------------------------------------------- */

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE );
		$raw = isset( $_POST['gift'] ) && is_array( $_POST['gift'] ) ? wp_unslash( $_POST['gift'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_settings() cleans every value.
		update_option( self::OPTION, self::clean_settings( $raw ) );

		$url = class_exists( 'Imagint_Woo_Settings' )
			? Imagint_Woo_Settings::page_url( array( 'tab' => 'gift', 'gift_saved' => '1' ) )
			: admin_url( 'admin.php' );
		wp_safe_redirect( $url );
		exit;
	}

	/** The tax classes a fee can use, for the settings screen: slug => name. */
	public static function tax_classes() {
		$out = array( '' => __( 'Standard', 'elementor-addon' ) );
		if ( class_exists( 'WC_Tax' ) ) {
			$slugs = WC_Tax::get_tax_class_slugs();
			$names = WC_Tax::get_tax_classes();
			foreach ( (array) $names as $i => $name ) {
				if ( isset( $slugs[ $i ] ) ) {
					$out[ $slugs[ $i ] ] = $name;
				}
			}
		}
		return $out;
	}
}
