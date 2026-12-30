<?php
/**
 * Form submissions: filters and CSV export
 *
 * On the Form Submissions screen this adds a form filter, a date range, an
 * "Export CSV" button (exports everything the current filters show, not just
 * the current page) and a bulk action to export only the ticked rows.
 *
 * The CSV has Sender and Receiver columns, then one column per field label, so submissions from different forms
 * that share a label (Name, Email...) line up. It is UTF-8 with a BOM so Excel
 * opens accents correctly, and cells that could run as spreadsheet formulas
 * are neutralised.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Form_Export {

	const ACTION = 'imagint_form_export';
	const BULK   = 'imagint_export';

	/** Safety cap so one click can never exhaust memory or time. */
	const MAX_ROWS = 50000;

	public function init() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_export' ) );
		add_action( 'restrict_manage_posts', array( $this, 'filters_ui' ), 10, 2 );
		add_action( 'pre_get_posts', array( $this, 'filter_query' ) );
		add_filter( 'bulk_actions-edit-' . Imagint_Form_Handler::CPT, array( $this, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . Imagint_Form_Handler::CPT, array( $this, 'handle_bulk' ), 10, 3 );
	}

	/* =====================================================
	 * Filters
	 * =================================================== */

	/** Reads and cleans the filter fields from a request array. */
	private static function read_filters( array $src ) {
		$date = function ( $key ) use ( $src ) {
			$v = isset( $src[ $key ] ) ? sanitize_text_field( wp_unslash( $src[ $key ] ) ) : '';
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
		};

		return array(
			'form' => isset( $src['imagint_form'] ) ? sanitize_text_field( wp_unslash( $src['imagint_form'] ) ) : '',
			'from' => $date( 'imagint_from' ),
			'to'   => $date( 'imagint_to' ),
			's'    => isset( $src['s'] ) ? sanitize_text_field( wp_unslash( $src['s'] ) ) : '',
		);
	}

	/** WP_Query arguments for a set of filters. */
	private static function query_args( array $filters ) {
		$args = array();

		if ( '' !== $filters['form'] ) {
			$args['meta_query'] = array(
				array(
					'key'   => '_imagint_form_name',
					'value' => $filters['form'],
				),
			);
		}

		$range = array();
		if ( '' !== $filters['from'] ) {
			$range['after'] = $filters['from'] . ' 00:00:00';
		}
		if ( '' !== $filters['to'] ) {
			$range['before'] = $filters['to'] . ' 23:59:59';
		}
		if ( $range ) {
			$range['inclusive'] = true;
			$args['date_query'] = array( $range );
		}

		if ( '' !== $filters['s'] ) {
			$args['s'] = $filters['s'];
		}

		return $args;
	}

	public function filter_query( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || Imagint_Form_Handler::CPT !== $query->get( 'post_type' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		$args = self::query_args( self::read_filters( $_GET ) );

		if ( isset( $args['meta_query'] ) ) {
			$query->set( 'meta_query', $args['meta_query'] );
		}
		if ( isset( $args['date_query'] ) ) {
			$query->set( 'date_query', $args['date_query'] );
		}
	}

	public function filters_ui( $post_type, $which = 'top' ) {
		if ( Imagint_Form_Handler::CPT !== $post_type || 'top' !== $which || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		global $wpdb;
		$forms = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value <> '' ORDER BY meta_value ASC LIMIT 200",
				'_imagint_form_name'
			)
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		$f = self::read_filters( $_GET );

		echo '<label class="screen-reader-text" for="imagint_form">' . esc_html__( 'Filter by form', 'elementor-addon' ) . '</label>';
		echo '<select name="imagint_form" id="imagint_form"><option value="">' . esc_html__( 'All forms', 'elementor-addon' ) . '</option>';
		foreach ( (array) $forms as $name ) {
			echo '<option value="' . esc_attr( $name ) . '"' . selected( $f['form'], $name, false ) . '>' . esc_html( $name ) . '</option>';
		}
		echo '</select> ';

		echo '<label class="screen-reader-text" for="imagint_from">' . esc_html__( 'From date', 'elementor-addon' ) . '</label>';
		echo '<input type="date" name="imagint_from" id="imagint_from" value="' . esc_attr( $f['from'] ) . '" /> ';
		echo '<label class="screen-reader-text" for="imagint_to">' . esc_html__( 'To date', 'elementor-addon' ) . '</label>';
		echo '<input type="date" name="imagint_to" id="imagint_to" value="' . esc_attr( $f['to'] ) . '" /> ';

		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action'       => self::ACTION,
					'imagint_form' => $f['form'],
					'imagint_from' => $f['from'],
					'imagint_to'   => $f['to'],
					's'            => $f['s'],
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
		echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Export CSV', 'elementor-addon' ) . '</a>';
	}

	/* =====================================================
	 * Export entry points
	 * =================================================== */

	public function bulk_actions( $actions ) {
		$actions[ self::BULK ] = __( 'Export to CSV', 'elementor-addon' );
		return $actions;
	}

	/** Bulk action: core has already checked the nonce. Streams the CSV and stops, so it never returns. */
	public function handle_bulk( $redirect_to, $action, $post_ids ) {
		if ( self::BULK !== $action ) {
			return $redirect_to;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		$this->stream( array_slice( array_map( 'absint', (array) $post_ids ), 0, self::MAX_ROWS ) );
		return $redirect_to;
	}

	/** "Export CSV" button: everything the current filters match. */
	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked just above.
		$args = self::query_args( self::read_filters( $_GET ) );

		$query = new WP_Query(
			array_merge(
				array(
					'post_type'              => Imagint_Form_Handler::CPT,
					'post_status'            => 'any',
					'fields'                 => 'ids',
					'posts_per_page'         => self::MAX_ROWS,
					'orderby'                => 'date',
					'order'                  => 'ASC',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				),
				$args
			)
		);

		$this->stream( array_map( 'intval', $query->posts ) );
	}

	/* =====================================================
	 * The CSV
	 * =================================================== */

	/** One cell: strings only, and nothing that a spreadsheet would run as a formula. */
	public static function cell( $value ) {
		$value = str_replace( "\0", '', (string) $value );

		$starts_risky = preg_match( '/^[=@\t\r]/', $value );
		// "+60 12-345 6789" and "-5" are fine; "+cmd|..." is not.
		$signed_text  = preg_match( '/^[+\-]/', $value ) && ! preg_match( '/^[+\-][\d\s().\-]*$/', $value );

		return ( $starts_risky || $signed_text ) ? "'" . $value : $value;
	}

	private function stream( array $ids ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}

		$chunks = array_chunk( $ids, 200 );

		// Pass 1: which field labels exist (one column each, in first-seen order).
		$labels = array();
		foreach ( $chunks as $chunk ) {
			update_meta_cache( 'post', $chunk );
			foreach ( $chunk as $id ) {
				foreach ( (array) get_post_meta( $id, '_imagint_form_data', true ) as $row ) {
					if ( is_array( $row ) && isset( $row[0] ) && ! in_array( (string) $row[0], $labels, true ) ) {
						$labels[] = (string) $row[0];
					}
				}
			}
		}

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="form-submissions-' . gmdate( 'Y-m-d-His' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $out, array_merge( array( 'ID', 'Date', 'Form', 'Page', 'Sender', 'Receiver' ), $labels, array( 'Status', 'Notes' ) ) );
		$state_labels = Imagint_Form_Admin::states();

		// Pass 2: the rows.
		foreach ( $chunks as $chunk ) {
			update_meta_cache( 'post', $chunk );
			foreach ( $chunk as $id ) {
				if ( Imagint_Form_Handler::CPT !== get_post_type( $id ) ) {
					continue;
				}

				$by_label = array();
				foreach ( (array) get_post_meta( $id, '_imagint_form_data', true ) as $row ) {
					if ( ! is_array( $row ) || ! isset( $row[0] ) ) {
						continue;
					}
					$label = (string) $row[0];
					$val   = isset( $row[1] ) ? (string) $row[1] : '';
					// Two fields with the same label in one form share a cell.
					$by_label[ $label ] = isset( $by_label[ $label ] ) ? $by_label[ $label ] . ' | ' . $val : $val;
				}

				$line = array(
					$id,
					get_post_field( 'post_date', $id ),
					get_post_meta( $id, '_imagint_form_name', true ),
					get_post_meta( $id, '_imagint_form_url', true ),
					get_post_meta( $id, '_imagint_form_email', true ),
					implode( ', ', Imagint_Form_Admin::receivers( $id ) ), // every address the notification was sent to
				);
				foreach ( $labels as $label ) {
					$line[] = isset( $by_label[ $label ] ) ? $by_label[ $label ] : '';
				}
				$line[] = $state_labels[ Imagint_Form_Admin::state( $id ) ]; // Unread / Read / Replied
				$line[] = get_post_meta( $id, Imagint_Form_Admin::META_NOTES, true ); // internal note

				fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $line ) );
			}
		}

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
