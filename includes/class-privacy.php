<?php
/**
 * Personal data for form entries, quote requests, gift cards and wishlists:
 * WordPress's Export / Erase Personal Data tools, and optional auto-delete of old entries.
 * (Back in Stock and Cart recovery register their own.)
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Privacy {

	const OPTION = 'imagint_retention';
	const CRON   = 'imagint_retention_cron';
	const BATCH  = 50;

	/** Post types that hold one person's request each => meta key with their email. */
	const POSTS = array(
		'imagint_submission' => '_imagint_form_email',
		'imagint_quote'      => '_imagint_qt_email',
	);

	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ), 100 );
		add_action( self::CRON, array( __CLASS__, 'purge' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
	}

	private static function label() {
		return __( 'Form entries, quotes, gift cards and wishlist', 'elementor-addon' );
	}

	public static function register_exporter( $exporters ) {
		$exporters['imagint-entries'] = array(
			'exporter_friendly_name' => self::label(),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		// First in the list: WooCommerce's eraser removes the billing email that orders are found by.
		$mine = array(
			'imagint-entries' => array(
				'eraser_friendly_name' => self::label(),
				'callback'             => array( __CLASS__, 'erase' ),
			),
		);
		return $mine + $erasers;
	}

	private static function query( array $args ) {
		return get_posts(
			$args + array(
				// 'any' would leave out the trash.
				'post_status'      => array( 'private', 'publish', 'draft', 'pending', 'trash' ),
				'fields'           => 'ids',
				'posts_per_page'   => self::BATCH,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
	}

	private static function posts_for( $type, $email, $page = 1 ) {
		return self::query(
			array(
				'post_type'  => $type,
				'paged'      => $page,
				'meta_key'   => self::POSTS[ $type ], // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => $email, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	private static function item( $group, $label, $id, array $pairs ) {
		$data = array();
		foreach ( $pairs as $name => $value ) {
			if ( '' !== (string) $value ) {
				$data[] = array( 'name' => $name, 'value' => (string) $value );
			}
		}
		return array( 'group_id' => $group, 'group_label' => $label, 'item_id' => $group . '-' . $id, 'data' => $data );
	}

	private static function cards_for( $email ) {
		global $wpdb;
		if ( ! class_exists( 'Imagint_Gift_Card' ) || ! get_option( Imagint_Gift_Card::DB_OPTION ) ) {
			return array(); // No gift card was ever made, so there is no table.
		}
		$table = Imagint_Gift_Card::table();
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE recipient_email = %s", $email ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Form entries sent by someone else where this address is in another email field.
	 *
	 * @return array Entry ID => its saved rows.
	 */
	private static function other_mentions( $email ) {
		// shortcut: loads every matching ID at once, page it if one address is in thousands of entries.
		$ids = self::query(
			array(
				'post_type'      => 'imagint_submission',
				'posts_per_page' => -1,
				'meta_query'     => array( array( 'key' => '_imagint_form_data', 'value' => $email, 'compare' => 'LIKE' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$found = array();
		foreach ( $ids as $id ) {
			if ( 0 === strcasecmp( (string) get_post_meta( $id, '_imagint_form_email', true ), $email ) ) {
				continue; // Their own entry: exported and deleted whole.
			}
			$rows = (array) get_post_meta( $id, '_imagint_form_data', true );
			foreach ( $rows as $row ) {
				if ( isset( $row[1], $row[3] ) && 'email' === $row[3] && 0 === strcasecmp( $row[1], $email ) ) {
					$found[ $id ] = $rows;
					break;
				}
			}
		}
		return $found;
	}

	/** Takes one address out of someone else's entry; the rest of the entry is theirs and stays. */
	private static function blank_mention( $id, array $rows, $email ) {
		$values = (array) get_post_meta( $id, '_imagint_form_values', true );
		foreach ( $rows as $i => $row ) {
			if ( isset( $row[1], $row[3] ) && 'email' === $row[3] && 0 === strcasecmp( $row[1], $email ) ) {
				$rows[ $i ][1] = '';
				if ( isset( $row[2] ) ) {
					$values[ $row[2] ] = '';
				}
			}
		}
		update_post_meta( $id, '_imagint_form_data', wp_slash( $rows ) );
		update_post_meta( $id, '_imagint_form_values', wp_slash( $values ) );

		$to = (array) get_post_meta( $id, '_imagint_form_to', true );
		$to = array_values( array_filter( $to, function ( $a ) use ( $email ) {
			return 0 !== strcasecmp( (string) $a, $email );
		} ) );
		update_post_meta( $id, '_imagint_form_to', wp_slash( $to ) );
	}

	/** Gift card order items bought with this billing email: array( order, item, saved details ). */
	private static function bought_cards( $email ) {
		if ( ! function_exists( 'wc_get_orders' ) || ! class_exists( 'Imagint_Gift_Card' ) ) {
			return array();
		}
		$found = array();
		foreach ( wc_get_orders( array( 'billing_email' => $email, 'limit' => -1, 'type' => 'shop_order' ) ) as $order ) {
			foreach ( $order->get_items() as $item ) {
				$gc = json_decode( (string) $item->get_meta( Imagint_Gift_Card::ITEM_DATA ), true );
				if ( is_array( $gc ) ) {
					$found[] = array( $order, $item, $gc );
				}
			}
		}
		return $found;
	}

	private static function save_item_details( $item, array $gc, array $blank ) {
		foreach ( $blank as $key ) {
			$gc[ $key ] = '';
		}
		$item->update_meta_data( Imagint_Gift_Card::ITEM_DATA, wp_json_encode( $gc ) );
		$item->save();
	}

	/** Removes the recipient from the order a card was bought with: item details and order notes. */
	private static function scrub_order( $card, $email ) {
		if ( empty( $card->order_id ) || ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$order = wc_get_order( $card->order_id );
		if ( ! $order ) {
			return;
		}
		$item = $order->get_item( $card->item_id );
		if ( $item ) {
			// The visible "Recipient" line was saved under a translated name, so it is found by its value.
			foreach ( $item->get_meta_data() as $meta ) {
				if ( Imagint_Gift_Card::ITEM_DATA !== $meta->key && is_string( $meta->value ) && false !== stripos( $meta->value, $email ) ) {
					$item->delete_meta_data_by_mid( $meta->id );
				}
			}
			$gc = json_decode( (string) $item->get_meta( Imagint_Gift_Card::ITEM_DATA ), true );
			if ( is_array( $gc ) ) {
				self::save_item_details( $item, $gc, array( 'to_email', 'to_name', 'from_name', 'message' ) );
			} else {
				$item->save();
			}
		}
		foreach ( wc_get_order_notes( array( 'order_id' => $card->order_id ) ) as $note ) {
			if ( false !== stripos( $note->content, $email ) ) {
				wp_update_comment( array( 'comment_ID' => $note->id, 'comment_content' => str_ireplace( $email, __( '[removed]', 'elementor-addon' ), $note->content ) ) );
			}
		}
	}

	public static function export( $email, $page = 1 ) {
		$items = array();
		$done  = true;

		foreach ( array_keys( self::POSTS ) as $type ) {
			$ids  = self::posts_for( $type, $email, (int) $page );
			$done = $done && count( $ids ) < self::BATCH;
			foreach ( $ids as $id ) {
				$pairs = array( __( 'Date', 'elementor-addon' ) => get_the_date( 'Y-m-d H:i', $id ) );
				if ( 'imagint_submission' === $type ) {
					foreach ( (array) get_post_meta( $id, '_imagint_form_data', true ) as $row ) {
						if ( isset( $row[0], $row[1] ) ) {
							$pairs[ $row[0] ] = $row[1];
						}
					}
					$items[] = self::item( $type, __( 'Form entries', 'elementor-addon' ), $id, $pairs );
				} else {
					foreach ( array( 'name', 'email', 'phone', 'company', 'message' ) as $key ) {
						$pairs[ ucfirst( $key ) ] = get_post_meta( $id, '_imagint_qt_' . $key, true );
					}
					$items[] = self::item( $type, __( 'Quote requests', 'elementor-addon' ), $id, $pairs );
				}
			}
		}

		if ( 1 === (int) $page ) {
			foreach ( self::cards_for( $email ) as $card ) {
				$items[] = self::item(
					'imagint_gift_card',
					__( 'Gift cards', 'elementor-addon' ),
					$card->id,
					array(
						__( 'Code ends with', 'elementor-addon' ) => substr( $card->code, -4 ),
						__( 'Balance', 'elementor-addon' )        => trim( $card->balance . ' ' . $card->currency ),
						__( 'Recipient', 'elementor-addon' )      => $card->recipient_name,
						__( 'Sender', 'elementor-addon' )         => $card->sender_name,
						__( 'Message', 'elementor-addon' )        => $card->message,
					)
				);
			}

			foreach ( self::other_mentions( $email ) as $id => $rows ) {
				// Only their own address: the rest belongs to whoever sent the form.
				$items[] = self::item(
					'imagint_mention',
					__( 'Forms sent by others with your email', 'elementor-addon' ),
					$id,
					array(
						__( 'Date', 'elementor-addon' )  => get_the_date( 'Y-m-d H:i', $id ),
						__( 'Email', 'elementor-addon' ) => $email,
					)
				);
			}

			foreach ( self::bought_cards( $email ) as list( $order, $item, $gc ) ) {
				$items[] = self::item(
					'imagint_gift_sent',
					__( 'Gift cards you bought', 'elementor-addon' ),
					$order->get_id() . '-' . $item->get_id(),
					array(
						__( 'Recipient', 'elementor-addon' ) => trim( ( isset( $gc['to_name'] ) ? $gc['to_name'] : '' ) . ' ' . ( isset( $gc['to_email'] ) ? $gc['to_email'] : '' ) ),
						__( 'From', 'elementor-addon' )      => isset( $gc['from_name'] ) ? $gc['from_name'] : '',
						__( 'Message', 'elementor-addon' )   => isset( $gc['message'] ) ? $gc['message'] : '',
					)
				);
			}

			$user = get_user_by( 'email', $email );
			$ids  = $user ? array_filter( (array) get_user_meta( $user->ID, '_imagint_wishlist', true ) ) : array();
			if ( $ids ) {
				$items[] = self::item(
					'imagint_wishlist',
					__( 'Wishlist', 'elementor-addon' ),
					$user->ID,
					array( __( 'Products', 'elementor-addon' ) => implode( ', ', array_map( 'get_the_title', array_map( 'intval', $ids ) ) ) )
				);
			}
		}

		return array( 'data' => $items, 'done' => $done );
	}

	public static function erase( $email, $page = 1 ) {
		global $wpdb;
		$removed  = false;
		$retained = false;
		$messages = array();
		$done     = true;

		foreach ( array_keys( self::POSTS ) as $type ) {
			$ids     = self::posts_for( $type, $email ); // Always the first page: deleted rows drop out.
			$deleted = 0;
			foreach ( $ids as $id ) {
				// Uploaded files go too (Imagint_Form_Uploads::cleanup on before_delete_post).
				if ( wp_delete_post( $id, true ) ) {
					++$deleted;
				}
			}
			$removed = $removed || $deleted > 0;
			if ( $deleted < count( $ids ) ) {
				$retained   = true;
				$messages[] = __( 'Some entries could not be deleted.', 'elementor-addon' );
			} elseif ( count( $ids ) >= self::BATCH ) {
				$done = false;
			}
		}

		foreach ( self::other_mentions( $email ) as $id => $rows ) {
			self::blank_mention( $id, $rows, $email );
			$removed    = true;
			$retained   = true;
			$messages[] = __( 'Forms sent by other people were kept, with your email address removed from them.', 'elementor-addon' );
		}

		// Cards this person bought: their name and message go. The recipient's details are not theirs.
		foreach ( self::bought_cards( $email ) as list( $order, $item, $gc ) ) {
			$card_id = (int) $item->get_meta( Imagint_Gift_Card::ITEM_CARD );
			if ( ! $card_id ) {
				$retained   = true;
				$messages[] = __( 'A gift card that has not been sent yet was left as it is.', 'elementor-addon' );
				continue;
			}
			self::save_item_details( $item, $gc, array( 'from_name', 'message' ) );
			$wpdb->update( Imagint_Gift_Card::table(), array( 'sender_name' => '', 'message' => '' ), array( 'id' => $card_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$removed = true;
		}

		// Gift cards hold money: the card stays usable, the personal details go.
		foreach ( self::cards_for( $email ) as $card ) {
			self::scrub_order( $card, $email );
			$ok = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Imagint_Gift_Card::table(),
				array( 'recipient_email' => '', 'recipient_name' => '', 'sender_name' => '', 'message' => '' ),
				array( 'id' => $card->id )
			);
			$removed    = $removed || false !== $ok;
			$retained   = true;
			$messages[] = __( 'Gift card balances are kept. The names, email and message on them were removed.', 'elementor-addon' );
		}

		$user = get_user_by( 'email', $email );
		if ( $user && delete_user_meta( $user->ID, '_imagint_wishlist' ) ) {
			$removed = true;
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => $retained,
			'messages'       => array_values( array_unique( $messages ) ),
			'done'           => $done,
		);
	}

	/** @return int Days to keep entries of this type, 0 = forever. */
	public static function days( $type ) {
		$all = (array) get_option( self::OPTION, array() );
		return isset( $all[ $type ] ) ? absint( $all[ $type ] ) : 0;
	}

	public static function schedule() {
		if ( ( self::days( 'imagint_submission' ) || self::days( 'imagint_quote' ) ) && ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public static function purge() {
		foreach ( array_keys( self::POSTS ) as $type ) {
			$days = self::days( $type );
			if ( ! $days ) {
				continue;
			}
			$ids     = self::query(
				array(
					'post_type'  => $type,
					'date_query' => array(
						array(
							'column' => 'post_date_gmt',
							'before' => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
						),
					),
				)
			);
			$deleted = 0;
			foreach ( $ids as $id ) {
				if ( wp_delete_post( $id, true ) ) {
					++$deleted;
				}
			}
			// A backlog is cleared in small steps, soon after each other.
			if ( self::BATCH === $deleted ) {
				wp_schedule_single_event( time() + 60, self::CRON );
			}
		}
	}

	public static function sanitize( $input ) {
		$out = array();
		foreach ( array_keys( self::POSTS ) as $type ) {
			$out[ $type ] = isset( $input[ $type ] ) ? min( 3650, absint( $input[ $type ] ) ) : 0;
		}
		return $out;
	}

	public static function register_setting() {
		register_setting( self::OPTION, self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=imagint_submission',
			__( 'Auto-delete', 'elementor-addon' ),
			__( 'Auto-delete', 'elementor-addon' ),
			'manage_options',
			self::OPTION,
			array( __CLASS__, 'render' )
		);
	}

	public static function render() {
		$fields = array(
			'imagint_submission' => __( 'Delete form entries older than (days)', 'elementor-addon' ),
			'imagint_quote'      => __( 'Delete quote requests older than (days)', 'elementor-addon' ),
		);
		echo '<div class="wrap"><h1>' . esc_html__( 'Auto-delete', 'elementor-addon' ) . '</h1>';
		settings_errors();
		echo '<p>' . esc_html__( '0 keeps them forever. Deleted entries and their uploaded files cannot be restored. Export first if you need a copy.', 'elementor-addon' ) . '</p>';
		echo '<form method="post" action="options.php">';
		settings_fields( self::OPTION );
		echo '<table class="form-table">';
		foreach ( $fields as $type => $text ) {
			printf(
				'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="number" min="0" max="3650" id="%1$s" name="%3$s[%1$s]" value="%4$d" class="small-text"></td></tr>',
				esc_attr( $type ),
				esc_html( $text ),
				esc_attr( self::OPTION ),
				(int) self::days( $type )
			);
		}
		echo '</table>';
		submit_button();
		echo '</form></div>';
	}
}
