<?php
/**
 * Back In Stock: the admin screen
 *
 * Imagint Addons > WooCommerce > Back In Stock tab, with two sub-tabs:
 *
 *  - Subscribers: every product (or variation) that has people waiting, how many,
 *    since when, the list of addresses, and buttons to delete one address, clear a
 *    list, send the emails now, or download everything as a CSV file.
 *  - Email settings: the subject, heading, message, button and note of the email
 *    that goes out when the product is back, a preview and a test email.
 *
 * The signups themselves are stored by Imagint_Back_In_Stock (post meta
 * _imagint_bis, value "timestamp|email"). This class only reads and edits them.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Back_In_Stock_Admin {

	/** Page slug (it must contain the main menu slug so the plugin stylesheet loads). */
	const SLUG = 'elementor-addon-back-in-stock';

	/** Products listed per page. */
	const PER_PAGE = 20;

	/** Nonce action shared by every button on the screen. */
	const NONCE = 'imagint_bis_admin';

	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_init', array( __CLASS__, 'redirect_old_page' ) );

		add_action( 'admin_post_imagint_bis_delete_row', array( __CLASS__, 'handle_delete_row' ) );
		add_action( 'admin_post_imagint_bis_clear', array( __CLASS__, 'handle_clear' ) );
		add_action( 'admin_post_imagint_bis_send_now', array( __CLASS__, 'handle_send_now' ) );
		add_action( 'admin_post_imagint_bis_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_imagint_bis_save_email', array( __CLASS__, 'handle_save_email' ) );
		add_action( 'admin_post_imagint_bis_test_email', array( __CLASS__, 'handle_test_email' ) );
		add_action( 'admin_post_imagint_bis_save_cleanup', array( __CLASS__, 'handle_save_cleanup' ) );
		add_action( 'admin_post_imagint_bis_run_cleanup', array( __CLASS__, 'handle_run_cleanup' ) );
	}

	/** The screen only makes sense with WooCommerce. */
	public static function is_available() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Back In Stock lives on the WooCommerce screen (Back In Stock tab) now. The old
	 * address, still in bookmarks and in older emails, is sent there with its arguments.
	 */
	public static function redirect_old_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only a redirect, nothing is changed.
		if ( ! isset( $_GET['page'] ) || self::SLUG !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		$args = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['tab'] ) ) {
			$args['bis_tab'] = 'email' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ? 'email' : 'subscribers';
		}
		if ( isset( $_GET['product'] ) ) {
			$args['product'] = absint( $_GET['product'] );
		}
		if ( isset( $_GET['s'] ) ) {
			$args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
		}
		if ( isset( $_GET['paged'] ) ) {
			$args['paged'] = absint( $_GET['paged'] );
		}
		if ( isset( $_GET['bis_notice'] ) ) {
			$args['bis_notice'] = sanitize_key( wp_unslash( $_GET['bis_notice'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( self::page_url( $args ) );
		exit;
	}

	/* ------------------------------------------------------------
	 * Small helpers
	 * ---------------------------------------------------------- */

	/** Address of the screen (the Back In Stock tab of the WooCommerce page), with extra query arguments. */
	public static function page_url( array $args = array() ) {
		if ( class_exists( 'Imagint_Woo_Settings' ) ) {
			return Imagint_Woo_Settings::page_url( array_merge( array( 'tab' => 'back-in-stock' ), $args ) );
		}
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::SLUG ) );
	}

	/** Stop unless the person may use the screen and the nonce is right. */
	private static function guard( $method = 'POST' ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		$nonce = '';
		if ( 'GET' === $method ) {
			$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} else {
			$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			wp_die( esc_html__( 'The link has expired. Go back, reload the page and try again.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
	}

	/** Go back to the screen with a message. */
	private static function back( $notice, array $args = array() ) {
		$args['bis_notice'] = $notice;
		wp_safe_redirect( self::page_url( $args ) );
		exit;
	}

	/** Where the person was, taken from hidden fields: tab, product and search. */
	private static function return_args() {
		$args = array();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in guard().
		if ( ! empty( $_POST['ret_tab'] ) ) {
			$args['bis_tab'] = 'email' === sanitize_key( wp_unslash( $_POST['ret_tab'] ) ) ? 'email' : 'subscribers';
		}
		if ( ! empty( $_POST['ret_product'] ) ) {
			$args['product'] = absint( $_POST['ret_product'] );
		}
		if ( ! empty( $_POST['ret_s'] ) ) {
			$args['s'] = sanitize_text_field( wp_unslash( $_POST['ret_s'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		return $args;
	}

	/** Hidden fields for a button form: action, nonce and where to come back to. */
	public static function hidden( $action, array $extra = array(), array $ret = array() ) {
		$html = '<input type="hidden" name="action" value="' . esc_attr( $action ) . '" />';
		$html .= wp_nonce_field( self::NONCE, '_wpnonce', false, false );
		foreach ( $extra as $name => $value ) {
			$html .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" />';
		}
		foreach ( $ret as $name => $value ) {
			$html .= '<input type="hidden" name="ret_' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" />';
		}
		return $html; // Escaped above.
	}

	/** A button that posts to admin-post.php. Returns escaped HTML. */
	public static function button_form( $action, $label, array $extra = array(), array $ret = array(), $confirm = '', $class = 'button' ) {
		$html  = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 4px 4px 0;">';
		$html .= self::hidden( $action, $extra, $ret );
		$onclick = '' !== $confirm ? ' onclick="return confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ');"' : '';
		$html   .= '<button type="submit" class="' . esc_attr( $class ) . '"' . $onclick . '>' . esc_html( $label ) . '</button>';
		$html   .= '</form>';
		return $html;
	}

	/** Download link of the CSV file (all products, or one). */
	public static function export_url( $product_id = 0 ) {
		$args = array(
			'action'   => 'imagint_bis_export',
			'_wpnonce' => wp_create_nonce( self::NONCE ),
		);
		if ( $product_id ) {
			$args['product_id'] = (int) $product_id;
		}
		return add_query_arg( $args, admin_url( 'admin-post.php' ) );
	}

	/** Date and time of a signup, or a dash. */
	public static function format_time( $timestamp ) {
		$timestamp = (int) $timestamp;
		if ( $timestamp <= 0 ) {
			return '&ndash;';
		}
		return esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp ) );
	}

	/** "timestamp|email" into array( time, email ). */
	public static function split_row( $value ) {
		$parts = explode( '|', (string) $value, 2 );
		return array(
			isset( $parts[0] ) ? (int) $parts[0] : 0,
			isset( $parts[1] ) ? strtolower( $parts[1] ) : '',
		);
	}

	/** Name of a product or variation as shown in the lists. */
	public static function product_label( $id ) {
		$id = (int) $id;
		if ( function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $id );
			if ( $product instanceof WC_Product ) {
				return html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' );
			}
		}
		$title = get_the_title( $id );
		return '' !== $title ? $title : '#' . $id;
	}

	/** The product page to edit (the parent for a variation). */
	public static function edit_link( $id ) {
		$post = get_post( (int) $id );
		if ( $post && 'product_variation' === $post->post_type ) {
			return get_edit_post_link( (int) $post->post_parent, 'raw' );
		}
		return get_edit_post_link( (int) $id, 'raw' );
	}

	/* ------------------------------------------------------------
	 * Data
	 * ---------------------------------------------------------- */

	/** Totals: array( people, products ). */
	public static function totals() {
		global $wpdb;
		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) AS people, COUNT(DISTINCT post_id) AS products FROM {$wpdb->postmeta} WHERE meta_key = %s",
				Imagint_Back_In_Stock::META
			)
		);
		return array(
			'people'   => $row ? (int) $row->people : 0,
			'products' => $row ? (int) $row->products : 0,
		);
	}

	/**
	 * One page of products (or variations) that have people waiting.
	 *
	 * @param int $page Page number, from 1.
	 * @return object[] id, cnt, oldest.
	 */
	public static function waiting_products( $page ) {
		global $wpdb;
		$offset = max( 0, ( (int) $page - 1 ) * self::PER_PAGE );
		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT post_id AS id, COUNT(*) AS cnt, MIN( CAST( SUBSTRING_INDEX( meta_value, '|', 1 ) AS UNSIGNED ) ) AS oldest
				FROM {$wpdb->postmeta} WHERE meta_key = %s GROUP BY post_id ORDER BY cnt DESC, post_id ASC LIMIT %d OFFSET %d",
				Imagint_Back_In_Stock::META,
				self::PER_PAGE,
				$offset
			)
		);
	}

	/**
	 * The signups of one product (or variation), newest first.
	 *
	 * @param int $product_id Product or variation ID.
	 * @return object[] meta_id, post_id, meta_value.
	 */
	public static function rows_of( $product_id ) {
		global $wpdb;
		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id = %d ORDER BY meta_id DESC LIMIT 2000",
				Imagint_Back_In_Stock::META,
				(int) $product_id
			)
		);
	}

	/**
	 * Signups whose address contains a piece of text, on any product.
	 *
	 * @param string $needle Text to look for.
	 * @return object[] meta_id, post_id, meta_value.
	 */
	public static function rows_matching( $needle ) {
		global $wpdb;
		$needle = strtolower( trim( (string) $needle ) );
		if ( '' === $needle ) {
			return array();
		}
		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s ORDER BY meta_id DESC LIMIT 200",
				Imagint_Back_In_Stock::META,
				'%|%' . $wpdb->esc_like( $needle ) . '%'
			)
		);
	}

	/** Stock status of a product as a short label. */
	public static function stock_label( $id ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$product = wc_get_product( (int) $id );
		if ( ! $product instanceof WC_Product ) {
			return __( 'Missing', 'elementor-addon' );
		}
		switch ( $product->get_stock_status() ) {
			case 'instock':
				return __( 'In stock', 'elementor-addon' );
			case 'onbackorder':
				return __( 'On backorder', 'elementor-addon' );
			default:
				return __( 'Out of stock', 'elementor-addon' );
		}
	}

	/* ------------------------------------------------------------
	 * Actions
	 * ---------------------------------------------------------- */

	public static function handle_delete_row() {
		self::guard();
		$ret     = self::return_args();
		$meta_id = isset( $_POST['meta_id'] ) ? absint( $_POST['meta_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$row     = $meta_id ? get_metadata_by_mid( 'post', $meta_id ) : false;
		if ( ! $row || Imagint_Back_In_Stock::META !== $row->meta_key ) {
			self::back( 'error', $ret );
		}
		delete_metadata_by_mid( 'post', $meta_id );
		self::back( 'deleted', $ret );
	}

	public static function handle_clear() {
		self::guard();
		$ret        = self::return_args();
		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		if ( ! $product_id ) {
			self::back( 'error', $ret );
		}
		delete_post_meta( $product_id, Imagint_Back_In_Stock::META );
		unset( $ret['product'] ); // The list is gone: show the overview.
		self::back( 'cleared', $ret );
	}

	public static function handle_send_now() {
		self::guard();
		$ret        = self::return_args();
		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$product    = $product_id && function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
		if ( ! $product instanceof WC_Product ) {
			self::back( 'error', $ret );
		}
		if ( 'instock' !== $product->get_stock_status() ) {
			self::back( 'not_in_stock', $ret );
		}
		Imagint_Back_In_Stock::on_stock_status( $product_id, 'instock' );
		if ( function_exists( 'spawn_cron' ) ) {
			spawn_cron();
		}
		self::back( 'queued', $ret );
	}

	/** Stop a spreadsheet from running a cell as a formula. */
	private static function csv_safe( $value ) {
		$value = (string) $value;
		if ( '' !== $value && preg_match( '/^[=+\-@\t\r]/', $value ) ) {
			return "'" . $value;
		}
		return $value;
	}

	public static function handle_export() {
		self::guard( 'GET' );
		global $wpdb;

		$only = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in guard().

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="back-in-stock-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- byte order mark, so Excel reads UTF-8.
		fputcsv( $out, array( 'Email', 'Product', 'Product ID', 'Variation', 'Variation ID', 'Signed up' ), ',', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		$cache   = array();
		$last_id = 0;
		for ( $i = 0; $i < 400; $i++ ) { // Hard stop: never loop forever.
			$sql = "SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_id > %d";
			$arg = array( Imagint_Back_In_Stock::META, $last_id );
			if ( $only ) {
				$sql  .= ' AND post_id = %d';
				$arg[] = $only;
			}
			$sql  .= ' ORDER BY meta_id ASC LIMIT 500';
			$rows  = (array) $wpdb->get_results( $wpdb->prepare( $sql, $arg ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
			if ( empty( $rows ) ) {
				break;
			}

			foreach ( $rows as $row ) {
				$last_id = (int) $row->meta_id;
				$id      = (int) $row->post_id;

				if ( ! isset( $cache[ $id ] ) ) {
					$post  = get_post( $id );
					$entry = array( 'product' => '', 'product_id' => $id, 'variation' => '', 'variation_id' => '' );
					if ( $post && 'product_variation' === $post->post_type ) {
						$entry['product_id']   = (int) $post->post_parent;
						$entry['product']      = html_entity_decode( wp_strip_all_tags( get_the_title( (int) $post->post_parent ) ), ENT_QUOTES, 'UTF-8' );
						$entry['variation_id'] = $id;
						$variation             = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
						if ( $variation instanceof WC_Product && function_exists( 'wc_get_formatted_variation' ) ) {
							$entry['variation'] = html_entity_decode( wp_strip_all_tags( wc_get_formatted_variation( $variation, true ) ), ENT_QUOTES, 'UTF-8' );
						}
					} else {
						$entry['product'] = html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' );
					}
					$cache[ $id ] = $entry;
				}

				list( $time, $email ) = self::split_row( $row->meta_value );
				$e                    = $cache[ $id ];

				fputcsv( // phpcs:ignore WordPress.WP.AlternativeFunctions
					$out,
					array(
						self::csv_safe( $email ),
						self::csv_safe( $e['product'] ),
						$e['product_id'],
						self::csv_safe( $e['variation'] ),
						$e['variation_id'],
						$time > 0 ? wp_date( 'Y-m-d H:i:s', $time ) : '',
					),
					',',
					'"',
					''
				);
			}
		}

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	public static function handle_save_email() {
		self::guard();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in guard().
		if ( ! empty( $_POST['reset'] ) ) {
			delete_option( Imagint_Back_In_Stock::OPTION );
			self::back( 'reset', array( 'bis_tab' => 'email' ) );
		}

		$defaults = Imagint_Back_In_Stock::email_defaults();
		$color    = isset( $_POST['button_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['button_color'] ) ) : '';

		$settings = array(
			'subject'      => isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '',
			'heading'      => isset( $_POST['heading'] ) ? sanitize_text_field( wp_unslash( $_POST['heading'] ) ) : '',
			'message'      => isset( $_POST['message'] ) ? wp_kses_post( wp_unslash( $_POST['message'] ) ) : '',
			'button'       => isset( $_POST['button'] ) ? sanitize_text_field( wp_unslash( $_POST['button'] ) ) : '',
			'note'         => isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '',
			'button_color' => $color ? $color : $defaults['button_color'],
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		update_option( Imagint_Back_In_Stock::OPTION, $settings, false );
		self::back( 'saved', array( 'bis_tab' => 'email' ) );
	}

	public static function handle_save_cleanup() {
		self::guard();
		$days = isset( $_POST['keep_days'] ) ? absint( $_POST['keep_days'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		Imagint_Back_In_Stock::set_keep_days( $days );
		self::back( 'cleanup_saved', array( 'bis_tab' => 'subscribers' ) );
	}

	public static function handle_run_cleanup() {
		self::guard();
		$removed = Imagint_Back_In_Stock::cleanup();
		self::back( 'cleanup_done', array( 'bis_tab' => 'subscribers', 'n' => $removed ) );
	}

	/** A real product to use in the preview and the test email, or null when the shop has none. */
	public static function sample_product() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return null;
		}
		$found = wc_get_products(
			array(
				'limit'   => 1,
				'status'  => 'publish',
				'orderby' => 'date',
				'order'   => 'DESC',
			)
		);
		return ! empty( $found ) && $found[0] instanceof WC_Product ? $found[0] : null;
	}

	public static function handle_test_email() {
		self::guard();
		$to = isset( $_POST['test_to'] ) ? sanitize_email( wp_unslash( $_POST['test_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		if ( '' === $to || ! is_email( $to ) ) {
			self::back( 'test_bad_email', array( 'bis_tab' => 'email' ) );
		}
		$product = self::sample_product();
		if ( ! $product ) {
			self::back( 'test_no_product', array( 'bis_tab' => 'email' ) );
		}
		$mail = Imagint_Back_In_Stock::render_email( $product, $to );
		/* translators: %s: email subject */
		$subject = sprintf( __( '[Test] %s', 'elementor-addon' ), $mail['subject'] );
		$sent    = wp_mail( $to, $subject, $mail['body'], $mail['headers'] );
		self::back( $sent ? 'test_sent' : 'test_failed', array( 'bis_tab' => 'email' ) );
	}

	/* ------------------------------------------------------------
	 * The screen
	 * ---------------------------------------------------------- */

	public static function render_panel() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}
		include ELEMENTOR_ADDON_PATH . 'includes/admin-views/back-in-stock.php';
	}

	/**
	 * The text of a notice, or '' when the code is unknown.
	 *
	 * @param string $code Value of ?bis_notice=.
	 * @return array( type, text ) or empty array.
	 */
	public static function notice( $code ) {
		$map = array(
			'saved'           => array( 'success', __( 'Email settings saved.', 'elementor-addon' ) ),
			'reset'           => array( 'success', __( 'The email is back to its standard text.', 'elementor-addon' ) ),
			'deleted'         => array( 'success', __( 'That address was removed from the list.', 'elementor-addon' ) ),
			'cleared'         => array( 'success', __( 'The list was cleared.', 'elementor-addon' ) ),
			'queued'          => array( 'success', __( 'The emails are on their way. They are sent in small batches, so a long list can take a few minutes.', 'elementor-addon' ) ),
			'not_in_stock'    => array( 'error', __( 'This product is not in stock, so nothing was sent. The emails go out by themselves when it is back.', 'elementor-addon' ) ),
			'test_sent'       => array( 'success', __( 'The test email was sent. If it does not arrive, check the spam folder.', 'elementor-addon' ) ),
			'test_failed'     => array( 'error', __( 'WordPress could not send the test email. Check that your site can send email (an SMTP plugin usually fixes this).', 'elementor-addon' ) ),
			'test_bad_email'  => array( 'error', __( 'Please type a valid email address for the test.', 'elementor-addon' ) ),
			'test_no_product' => array( 'error', __( 'The shop has no published product to use in the test email yet.', 'elementor-addon' ) ),
			'cleanup_saved'   => array( 'success', __( 'Clean-up setting saved.', 'elementor-addon' ) ),
			'error'           => array( 'error', __( 'Something went wrong. Please try again.', 'elementor-addon' ) ),
		);
		return isset( $map[ $code ] ) ? $map[ $code ] : array();
	}
}
