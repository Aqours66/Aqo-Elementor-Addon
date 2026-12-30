<?php
/**
 * Request a quote (WooCommerce)
 *
 * A "Request a quote" button for a product or for the whole cart. It opens a form (name, email, and
 * optionally phone, company and a message). The request is saved as a private "Quote request" (menu
 * Imagint Addons > WooCommerce > Quotes) with the products and quantities, the shop is emailed, and (optionally) the
 * customer gets a copy.
 *
 * Where the button shows:
 *  - on the product page, after Add to cart (setting "Product pages"),
 *  - in the cart, under the checkout button (setting "Cart page"),
 *  - anywhere, with the Request a Quote Button widget (and in block carts / custom templates).
 *
 * "Quote only" products (Product data > General): cannot be added to the cart and show no price (unless
 * the setting keeps it), only the quote button.
 *
 * What is trusted: nothing from the browser except the person's own words. Products are checked
 * against the shop and the cart items are read from the server's cart, not from the form. A hidden
 * field catches simple bots, and one address can send only a few requests an hour.
 *
 * Post type: imagint_quote. Meta (all prefixed _imagint_qt_): name, email, phone, company, message,
 * items (JSON: product_id, variation_id, qty), source (product|cart), status (new|replied|closed).
 *
 * Settings: qt_* in Imagint_Shop_Tools.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Quote {

	const POST_TYPE = 'imagint_quote';
	const ACTION    = 'imagint_quote_submit';
	const NONCE     = 'imagint_quote';
	const META_ONLY = '_imagint_quote_only';

	const RATE_LIMIT = 5;   // Requests per address per hour.
	const MAX_ITEMS  = 20;

	const STATUSES = array( 'new', 'replied', 'closed' );

	/** True once a button was printed (so the form is printed once, in the footer). */
	private static $button_printed = false;

	public static function init() {
		// The list of requests stays available when the feature is switched off, so nothing is lost.
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
			add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_status' ), 10, 2 );
			add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
			add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		}

		if ( ! Imagint_Shop_Tools::is_on( 'quote' ) ) {
			return;
		}

		// Product screen.
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'print_product_field' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_field' ) );

		// Quote-only products.
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'is_purchasable' ), 25, 2 );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 25, 2 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'print_quote_only_button' ), 35 );

		// Buttons.
		add_action( 'woocommerce_after_add_to_cart_button', array( __CLASS__, 'print_product_button' ), 20 );
		add_action( 'woocommerce_proceed_to_checkout', array( __CLASS__, 'print_cart_button' ), 25 );

		// The form, and its requests.
		add_action( 'wp_footer', array( __CLASS__, 'print_modal' ), 20 );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( __CLASS__, 'ajax_submit' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_imagint_quote_nonce', array( __CLASS__, 'ajax_nonce' ) );
		add_action( 'wp_ajax_imagint_quote_nonce', array( __CLASS__, 'ajax_nonce' ) );
	}

	/* ---------------------------------------------------------------
	 * The rules (no WordPress needed beyond the sanitize helpers)
	 * ------------------------------------------------------------- */

	/**
	 * Cleans what a visitor sent.
	 *
	 * @param array $raw      Posted fields: name, email, phone, company, message, website (the trap).
	 * @param array $settings qt_phone / qt_company switches.
	 * @return array { data: array|null, errors: array field => message key }
	 */
	public static function clean_request( array $raw, array $settings ) {
		$errors = array();

		$str = function ( $key, $max ) use ( $raw ) {
			$v = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
			$v = trim( sanitize_text_field( $v ) );
			return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
		};

		$name  = $str( 'name', 100 );
		$email = isset( $raw['email'] ) && is_scalar( $raw['email'] ) ? sanitize_email( (string) $raw['email'] ) : '';
		$phone = preg_replace( '/[^0-9+()\-\s.]/', '', $str( 'phone', 40 ) );
		$msg   = isset( $raw['message'] ) && is_scalar( $raw['message'] ) ? trim( sanitize_textarea_field( (string) $raw['message'] ) ) : '';
		$msg   = function_exists( 'mb_substr' ) ? mb_substr( $msg, 0, 2000 ) : substr( $msg, 0, 2000 );

		if ( '' !== $str( 'website', 100 ) ) {
			$errors['spam'] = 'spam'; // The hidden field is only ever filled by a bot.
		}
		if ( strlen( $name ) < 2 ) {
			$errors['name'] = 'name';
		}
		if ( ! is_email( $email ) ) {
			$errors['email'] = 'email';
		}

		return array(
			'data'   => $errors ? null : array(
				'name'    => $name,
				'email'   => $email,
				'phone'   => 'yes' === ( isset( $settings['qt_phone'] ) ? $settings['qt_phone'] : 'no' ) ? trim( $phone ) : '',
				'company' => 'yes' === ( isset( $settings['qt_company'] ) ? $settings['qt_company'] : 'no' ) ? $str( 'company', 100 ) : '',
				'message' => $msg,
			),
			'errors' => $errors,
		);
	}

	/** Messages for the keys of clean_request(). */
	public static function error_text( $key ) {
		$messages = array(
			'name'  => __( 'Please enter your name.', 'elementor-addon' ),
			'email' => __( 'Please enter a valid email address.', 'elementor-addon' ),
			'items' => __( 'There is nothing to ask a quote for.', 'elementor-addon' ),
			'rate'  => __( 'Too many requests. Please try again later.', 'elementor-addon' ),
			'spam'  => __( 'Sorry, we could not send your request.', 'elementor-addon' ),
		);
		return isset( $messages[ $key ] ) ? $messages[ $key ] : $messages['spam'];
	}

	/** Cleans the items to a list of product_id, variation_id and qty (1 to 999), no duplicates, at most MAX_ITEMS. */
	public static function clean_items( array $items ) {
		$out = array();
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['product_id'] ) ) {
				continue;
			}
			$pid = (int) $item['product_id'];
			$vid = isset( $item['variation_id'] ) ? (int) $item['variation_id'] : 0;
			$key = $pid . ':' . $vid;
			$qty = max( 1, min( 999, isset( $item['qty'] ) ? (int) $item['qty'] : 1 ) );
			if ( isset( $out[ $key ] ) ) {
				$out[ $key ]['qty'] = min( 999, $out[ $key ]['qty'] + $qty );
				continue;
			}
			$out[ $key ] = array( 'product_id' => $pid, 'variation_id' => $vid, 'qty' => $qty );
			if ( count( $out ) >= self::MAX_ITEMS ) {
				break;
			}
		}
		return array_values( $out );
	}

	/** The request as the plain text of the email to the shop. */
	public static function email_text( array $data, array $lines, $source, $edit_url ) {
		$rows   = array();
		$rows[] = sprintf( /* translators: %s: name */ __( 'New quote request from %s', 'elementor-addon' ), $data['name'] );
		$rows[] = '';
		$rows[] = __( 'Email', 'elementor-addon' ) . ': ' . $data['email'];
		if ( '' !== $data['phone'] ) {
			$rows[] = __( 'Phone', 'elementor-addon' ) . ': ' . $data['phone'];
		}
		if ( '' !== $data['company'] ) {
			$rows[] = __( 'Company', 'elementor-addon' ) . ': ' . $data['company'];
		}
		$rows[] = __( 'Asked from', 'elementor-addon' ) . ': ' . ( 'cart' === $source ? __( 'the cart', 'elementor-addon' ) : __( 'a product page', 'elementor-addon' ) );
		$rows[] = '';
		$rows[] = __( 'Products', 'elementor-addon' ) . ':';
		foreach ( $lines as $line ) {
			$rows[] = '- ' . $line;
		}
		if ( '' !== $data['message'] ) {
			$rows[] = '';
			$rows[] = __( 'Message', 'elementor-addon' ) . ':';
			$rows[] = $data['message'];
		}
		if ( '' !== $edit_url ) {
			$rows[] = '';
			$rows[] = $edit_url;
		}
		return implode( "\n", $rows );
	}

	/* ---------------------------------------------------------------
	 * Post type
	 * ------------------------------------------------------------- */

	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Quote requests', 'elementor-addon' ),
					'singular_name' => __( 'Quote request', 'elementor-addon' ),
					'menu_name'     => __( 'Quotes', 'elementor-addon' ),
					'edit_item'     => __( 'Quote request', 'elementor-addon' ),
					'search_items'  => __( 'Search quote requests', 'elementor-addon' ),
					'not_found'     => __( 'No quote requests yet.', 'elementor-addon' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => ! class_exists( 'Admin_Menu' ), // Reached from Imagint Addons > WooCommerce.
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ), // Requests come from the form, not from "Add new".
				'map_meta_cap'        => true,
			)
		);
	}

	public static function add_meta_boxes() {
		add_meta_box( 'imagint-quote-details', __( 'Request', 'elementor-addon' ), array( __CLASS__, 'render_details' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'imagint-quote-status', __( 'Status', 'elementor-addon' ), array( __CLASS__, 'render_status' ), self::POST_TYPE, 'side' );
	}

	private static function meta( $post_id, $key ) {
		return get_post_meta( $post_id, '_imagint_qt_' . $key, true );
	}

	public static function render_details( $post ) {
		$rows = array(
			__( 'Name', 'elementor-addon' )    => self::meta( $post->ID, 'name' ),
			__( 'Email', 'elementor-addon' )   => self::meta( $post->ID, 'email' ),
			__( 'Phone', 'elementor-addon' )   => self::meta( $post->ID, 'phone' ),
			__( 'Company', 'elementor-addon' ) => self::meta( $post->ID, 'company' ),
		);
		echo '<table class="form-table" role="presentation">';
		foreach ( $rows as $label => $value ) {
			if ( '' === (string) $value ) {
				continue;
			}
			echo '<tr><th>' . esc_html( $label ) . '</th><td>';
			if ( __( 'Email', 'elementor-addon' ) === $label ) {
				echo '<a href="mailto:' . esc_attr( $value ) . '">' . esc_html( $value ) . '</a>';
			} else {
				echo esc_html( $value );
			}
			echo '</td></tr>';
		}
		echo '<tr><th>' . esc_html__( 'Products', 'elementor-addon' ) . '</th><td>' . nl2br( esc_html( implode( "\n", self::item_lines( (array) json_decode( (string) self::meta( $post->ID, 'items' ), true ) ) ) ) ) . '</td></tr>';
		$message = (string) self::meta( $post->ID, 'message' );
		if ( '' !== $message ) {
			echo '<tr><th>' . esc_html__( 'Message', 'elementor-addon' ) . '</th><td>' . nl2br( esc_html( $message ) ) . '</td></tr>';
		}
		echo '</table>';
	}

	public static function render_status( $post ) {
		$status = (string) self::meta( $post->ID, 'status' );
		wp_nonce_field( 'imagint_quote_status', 'imagint_quote_status_nonce' );
		echo '<select name="imagint_quote_status">';
		foreach ( array(
			'new'     => __( 'New', 'elementor-addon' ),
			'replied' => __( 'Replied', 'elementor-addon' ),
			'closed'  => __( 'Closed', 'elementor-addon' ),
		) as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $status ? $status : 'new', $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	public static function save_status( $post_id, $post ) {
		if ( ! isset( $_POST['imagint_quote_status_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['imagint_quote_status_nonce'] ) ), 'imagint_quote_status' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$status = isset( $_POST['imagint_quote_status'] ) ? sanitize_key( wp_unslash( $_POST['imagint_quote_status'] ) ) : 'new';
		update_post_meta( $post_id, '_imagint_qt_status', in_array( $status, self::STATUSES, true ) ? $status : 'new' );
	}

	public static function columns( $columns ) {
		return array(
			'cb'       => isset( $columns['cb'] ) ? $columns['cb'] : '',
			'title'    => __( 'Request', 'elementor-addon' ),
			'customer' => __( 'Customer', 'elementor-addon' ),
			'products' => __( 'Products', 'elementor-addon' ),
			'status'   => __( 'Status', 'elementor-addon' ),
			'date'     => isset( $columns['date'] ) ? $columns['date'] : __( 'Date', 'elementor-addon' ),
		);
	}

	public static function column( $column, $post_id ) {
		if ( 'customer' === $column ) {
			echo esc_html( self::meta( $post_id, 'name' ) ) . '<br /><a href="mailto:' . esc_attr( self::meta( $post_id, 'email' ) ) . '">' . esc_html( self::meta( $post_id, 'email' ) ) . '</a>';
		} elseif ( 'products' === $column ) {
			echo esc_html( implode( ', ', array_slice( self::item_lines( (array) json_decode( (string) self::meta( $post_id, 'items' ), true ) ), 0, 3 ) ) );
		} elseif ( 'status' === $column ) {
			$status = (string) self::meta( $post_id, 'status' );
			echo esc_html( ucfirst( '' !== $status ? $status : 'new' ) );
		}
	}

	/** "Product name x 2" lines for a list of items. */
	public static function item_lines( array $items ) {
		$lines = array();
		foreach ( $items as $item ) {
			if ( empty( $item['product_id'] ) ) {
				continue;
			}
			$id      = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
			$name    = $product ? wp_strip_all_tags( $product->get_formatted_name() ) : '#' . $id;
			$lines[] = $name . ' x ' . ( isset( $item['qty'] ) ? (int) $item['qty'] : 1 );
		}
		return $lines;
	}

	/* ---------------------------------------------------------------
	 * Product screen and quote-only products
	 * ------------------------------------------------------------- */

	public static function print_product_field() {
		woocommerce_wp_checkbox(
			array(
				'id'          => self::META_ONLY,
				'label'       => __( 'Quote only', 'elementor-addon' ),
				'description' => __( 'Cannot be added to the cart. Shows a "Request a quote" button instead.', 'elementor-addon' ),
			)
		);
	}

	public static function save_product_field( $post_id ) {
		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		// WooCommerce has already checked the nonce and the capability before this action runs.
		$product->update_meta_data( self::META_ONLY, isset( $_POST[ self::META_ONLY ] ) ? 'yes' : 'no' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$product->save_meta_data();
	}

	public static function is_quote_only( $product ) {
		if ( ! $product ) {
			return false;
		}
		$src = $product->is_type( 'variation' ) && $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
		return $src && 'yes' === $src->get_meta( self::META_ONLY );
	}

	public static function is_purchasable( $purchasable, $product ) {
		return self::is_quote_only( $product ) ? false : $purchasable;
	}

	public static function price_html( $html, $product ) {
		return self::is_quote_only( $product ) && 'yes' === Imagint_Shop_Tools::get( 'qt_hide_price' ) ? '' : $html;
	}

	/* ---------------------------------------------------------------
	 * Buttons and the form
	 * ------------------------------------------------------------- */

	/** The button's HTML. $context is product or cart. */
	public static function button_html( $context, $product_id = 0, $text = '', $class = '' ) {
		self::$button_printed = true;
		self::enqueue_assets();

		$text = '' !== $text ? $text : (string) Imagint_Shop_Tools::get( 'qt_label' );
		return '<button type="button" class="button imagint-quote-btn ' . esc_attr( $class ) . '" data-imagint-quote="' . esc_attr( 'cart' === $context ? 'cart' : 'product' ) . '" data-product="' . esc_attr( (int) $product_id ) . '">' . esc_html( $text ) . '</button>';
	}

	public static function enqueue_assets() {
		wp_enqueue_style( 'imagint-quote-style' );
		wp_enqueue_script( 'imagint-quote-script' );
		static $localized = false;
		if ( ! $localized ) {
			$localized = true;
			wp_add_inline_script(
				'imagint-quote-script',
				'window.imagintQuote=' . wp_json_encode(
					array(
						'url'   => admin_url( 'admin-ajax.php' ),
						'nonce' => wp_create_nonce( self::NONCE ),
						'sending' => __( 'Sending...', 'elementor-addon' ),
						'error'   => __( 'Something went wrong. Please try again.', 'elementor-addon' ),
					)
				) . ';',
				'before'
			);
		}
	}

	public static function print_product_button() {
		global $product;
		if ( ! $product || 'yes' !== Imagint_Shop_Tools::get( 'qt_product_button' ) || self::is_quote_only( $product ) ) {
			return;
		}
		echo self::button_html( 'product', $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by button_html() from escaped parts.
	}

	public static function print_quote_only_button() {
		global $product;
		if ( $product && self::is_quote_only( $product ) ) {
			echo self::button_html( 'product', $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	public static function print_cart_button() {
		if ( 'yes' === Imagint_Shop_Tools::get( 'qt_cart_button' ) ) {
			echo self::button_html( 'cart', 0, '', 'alt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/** The form (a hidden dialog), printed once in the footer when a button was printed. */
	public static function print_modal() {
		if ( ! self::$button_printed ) {
			return;
		}
		$phone   = 'yes' === Imagint_Shop_Tools::get( 'qt_phone' );
		$company = 'yes' === Imagint_Shop_Tools::get( 'qt_company' );
		$user    = wp_get_current_user();
		?>
		<div class="imagint-quote-modal" id="imagint-quote-modal" role="dialog" aria-modal="true" aria-labelledby="imagint-quote-title" hidden>
			<div class="imagint-quote-box">
				<button type="button" class="imagint-quote-close" data-imagint-quote-close aria-label="<?php esc_attr_e( 'Close', 'elementor-addon' ); ?>">&times;</button>
				<h2 id="imagint-quote-title"><?php echo esc_html( Imagint_Shop_Tools::get( 'qt_label' ) ); ?></h2>
				<form class="imagint-quote-form" novalidate>
					<input type="hidden" name="source" value="product" />
					<input type="hidden" name="product_id" value="0" />
					<input type="hidden" name="qty" value="1" />
					<p>
						<label for="imagint-quote-name"><?php esc_html_e( 'Your name', 'elementor-addon' ); ?> *</label>
						<input type="text" id="imagint-quote-name" name="name" maxlength="100" autocomplete="name" required value="<?php echo esc_attr( trim( $user->first_name . ' ' . $user->last_name ) ); ?>" />
					</p>
					<p>
						<label for="imagint-quote-email"><?php esc_html_e( 'Email', 'elementor-addon' ); ?> *</label>
						<input type="email" id="imagint-quote-email" name="email" maxlength="190" autocomplete="email" required value="<?php echo esc_attr( $user->user_email ); ?>" />
					</p>
					<?php if ( $phone ) : ?>
						<p>
							<label for="imagint-quote-phone"><?php esc_html_e( 'Phone (optional)', 'elementor-addon' ); ?></label>
							<input type="tel" id="imagint-quote-phone" name="phone" maxlength="40" autocomplete="tel" />
						</p>
					<?php endif; ?>
					<?php if ( $company ) : ?>
						<p>
							<label for="imagint-quote-company"><?php esc_html_e( 'Company (optional)', 'elementor-addon' ); ?></label>
							<input type="text" id="imagint-quote-company" name="company" maxlength="100" autocomplete="organization" />
						</p>
					<?php endif; ?>
					<p>
						<label for="imagint-quote-message"><?php esc_html_e( 'Message (optional)', 'elementor-addon' ); ?></label>
						<textarea id="imagint-quote-message" name="message" rows="4" maxlength="2000"></textarea>
					</p>
					<p class="imagint-quote-trap" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off" /></label></p>
					<p class="imagint-quote-status" role="status" aria-live="polite"></p>
					<p><button type="submit" class="button imagint-quote-send"><?php esc_html_e( 'Send request', 'elementor-addon' ); ?></button></p>
				</form>
			</div>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------
	 * Submitting
	 * ------------------------------------------------------------- */

	public static function ajax_nonce() {
		wp_send_json_success( array( 'nonce' => wp_create_nonce( self::NONCE ) ) );
	}

	/** The items of a request, read from the server: the cart, or one real product. */
	private static function request_items( $source, $product_id, $qty ) {
		if ( 'cart' === $source ) {
			if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
				return array();
			}
			$items = array();
			foreach ( WC()->cart->get_cart() as $item ) {
				$items[] = array(
					'product_id'   => isset( $item['product_id'] ) ? $item['product_id'] : 0,
					'variation_id' => isset( $item['variation_id'] ) ? $item['variation_id'] : 0,
					'qty'          => isset( $item['quantity'] ) ? $item['quantity'] : 1,
				);
			}
			return self::clean_items( $items );
		}

		$product = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product || 'publish' !== $product->get_status() ) {
			return array();
		}
		if ( $product->is_type( 'variation' ) ) {
			return self::clean_items( array( array( 'product_id' => $product->get_parent_id(), 'variation_id' => $product->get_id(), 'qty' => $qty ) ) );
		}
		return self::clean_items( array( array( 'product_id' => $product->get_id(), 'variation_id' => 0, 'qty' => $qty ) ) );
	}

	private static function rate_limited() {
		$ip   = Imagint_Client_IP::get();
		$key  = 'imagint_qt_rl_' . md5( $ip );
		$used = (int) get_transient( $key );
		if ( $used >= self::RATE_LIMIT ) {
			return true;
		}
		set_transient( $key, $used + 1, HOUR_IN_SECONDS );
		return false;
	}

	public static function ajax_submit() {
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => self::error_text( 'spam' ), 'nonce' => true ), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_request() cleans every field.
		$raw = wp_unslash( $_POST );

		$result = self::clean_request( is_array( $raw ) ? $raw : array(), Imagint_Shop_Tools::all() );
		if ( $result['errors'] ) {
			$key = isset( $result['errors']['spam'] ) ? 'spam' : reset( $result['errors'] );
			wp_send_json_error( array( 'message' => self::error_text( $key ), 'field' => $key ), 400 );
		}
		$data = $result['data'];

		$source = isset( $raw['source'] ) && 'cart' === $raw['source'] ? 'cart' : 'product';
		$items  = self::request_items( $source, isset( $raw['product_id'] ) ? (int) $raw['product_id'] : 0, isset( $raw['qty'] ) ? (int) $raw['qty'] : 1 );
		if ( ! $items ) {
			wp_send_json_error( array( 'message' => self::error_text( 'items' ) ), 400 );
		}

		if ( self::rate_limited() ) {
			wp_send_json_error( array( 'message' => self::error_text( 'rate' ) ), 429 );
		}

		$id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				/* translators: %s: customer name */
				'post_title'  => sprintf( __( 'Quote request from %s', 'elementor-addon' ), $data['name'] ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( array( 'message' => self::error_text( 'spam' ) ), 500 );
		}

		foreach ( $data as $key => $value ) {
			update_post_meta( $id, '_imagint_qt_' . $key, $value );
		}
		update_post_meta( $id, '_imagint_qt_items', wp_json_encode( $items ) );
		update_post_meta( $id, '_imagint_qt_source', $source );
		update_post_meta( $id, '_imagint_qt_status', 'new' );

		self::notify( $id, $data, $items, $source );

		wp_send_json_success( array( 'message' => (string) Imagint_Shop_Tools::get( 'qt_success' ) ) );
	}

	private static function notify( $id, array $data, array $items, $source ) {
		$to = (string) Imagint_Shop_Tools::get( 'qt_notify' );
		if ( '' === $to ) {
			$to = get_option( 'admin_email' );
		}
		$lines = self::item_lines( $items );
		$name  = str_replace( array( "\r", "\n", '<', '>' ), '', $data['name'] );
		$shop  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		wp_mail(
			$to,
			/* translators: 1: shop name, 2: customer name */
			sprintf( __( '[%1$s] Quote request from %2$s', 'elementor-addon' ), $shop, $name ),
			self::email_text( $data, $lines, $source, get_edit_post_link( $id, 'raw' ) ),
			array( 'Reply-To: ' . $name . ' <' . $data['email'] . '>' )
		);

		if ( 'yes' === Imagint_Shop_Tools::get( 'qt_copy' ) ) {
			wp_mail(
				$data['email'],
				/* translators: %s: shop name */
				sprintf( __( 'We received your quote request (%s)', 'elementor-addon' ), $shop ),
				implode( "\n", array_merge( array( (string) Imagint_Shop_Tools::get( 'qt_success' ), '', __( 'Your request:', 'elementor-addon' ) ), array_map( function ( $l ) {
					return '- ' . $l;
				}, $lines ), '' !== $data['message'] ? array( '', $data['message'] ) : array() ) )
			);
		}
	}
}
