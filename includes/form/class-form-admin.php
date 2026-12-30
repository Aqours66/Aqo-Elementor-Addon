<?php
/**
 * Form submissions: admin screens
 *
 * The Form Submissions list (columns Form, Sender, Receiver, Page) and the single
 * submission screen, with the plugin's masthead and styling (assets/admin/admin.css).
 *
 * "Sender" is the first email address the visitor typed. "Receiver" is every address
 * the notification emails were sent to (the main email plus the Extra Emails rows).
 * Submissions saved before the Receiver column existed show a dash.
 *
 * Status and notes: every submission is Unread (new), Read or Replied, and can carry one internal note that
 * is never shown to the visitor or emailed. Opening a submission marks it Read. The list has a Status column,
 * Unread / Replied links, row and bulk actions, and an unread count bubble on the menu.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Form_Admin {

	/** Meta key: array of the addresses the notification was sent to. */
	const META_TO = '_imagint_form_to';

	/** Meta keys: read status (new | read | replied), who/when changed it, the internal note and who/when edited it. */
	const META_STATE     = '_imagint_form_state';
	const META_STATE_LOG = '_imagint_form_state_log';
	const META_NOTES     = '_imagint_form_notes';
	const META_NOTES_LOG = '_imagint_form_notes_log';

	/** Longest internal note, in characters. */
	const NOTES_MAX = 5000;

	/** Transient: number of unread submissions (menu bubble). */
	const UNREAD_CACHE = 'imagint_form_unread_count';

	public function init() {
		$cpt = Imagint_Form_Handler::CPT;

		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_filter( 'views_edit-' . $cpt, array( $this, 'views' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_problems' ) );

		// Read / unread / replied status and internal notes.
		add_filter( 'views_edit-' . $cpt, array( $this, 'status_views' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_state' ), 20 );
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 10, 2 );
		add_filter( 'post_class', array( $this, 'row_class' ), 10, 3 );
		add_filter( 'bulk_actions-edit-' . $cpt, array( $this, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . $cpt, array( $this, 'handle_bulk' ), 10, 3 );
		add_action( 'admin_post_imagint_form_state', array( $this, 'handle_state_link' ) );
		add_action( 'load-post.php', array( $this, 'mark_read_on_open' ) );
		add_action( 'save_post_' . $cpt, array( $this, 'save_status_box' ), 10, 1 );
		add_action( 'save_post_' . $cpt, array( __CLASS__, 'clear_unread_cache' ), 10, 0 );
		add_action( 'admin_menu', array( $this, 'menu_bubble' ), 99 );
		add_action( 'admin_notices', array( $this, 'notices' ) );
		add_filter( 'manage_' . $cpt . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . $cpt . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_filter( 'display_post_states', array( $this, 'hide_post_states' ), 10, 2 );
		add_filter( 'post_date_column_status', array( $this, 'date_column_label' ), 10, 2 );

		add_action( 'in_admin_header', array( $this, 'screen_header' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
	}

	/* =====================================================
	 * Helpers
	 * =================================================== */

	/** The addresses a submission was sent to (may be empty for older submissions). */
	public static function receivers( $post_id ) {
		$list = get_post_meta( $post_id, self::META_TO, true );
		$out  = array();
		foreach ( (array) $list as $addr ) {
			if ( is_string( $addr ) && is_email( $addr ) ) {
				$out[] = $addr;
			}
		}
		return $out;
	}

	/** Email addresses as small mailto chips; more than $max are folded into a "+N" chip. */
	private function emails_html( array $emails, $max = 2 ) {
		if ( empty( $emails ) ) {
			return '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__( 'Not recorded', 'elementor-addon' ) . '</span>';
		}

		$html = '<span class="eaa-chips">';
		foreach ( array_slice( $emails, 0, $max ) as $email ) {
			$html .= '<a class="eaa-chip eaa-chip--mail" href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
		}
		if ( count( $emails ) > $max ) {
			$rest  = array_slice( $emails, $max );
			$html .= '<span class="eaa-chip is-muted" title="' . esc_attr( implode( ', ', $rest ) ) . '">+' . (int) count( $rest ) . '</span>';
		}
		return $html . '</span>';
	}

	private function is_list_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && Imagint_Form_Handler::CPT === $screen->post_type && 'edit' === $screen->base;
	}

	private function is_edit_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && Imagint_Form_Handler::CPT === $screen->post_type && 'post' === $screen->base;
	}

	/* =====================================================
	 * List columns
	 * =================================================== */

	public function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['imagint_form_state'] = __( 'Status', 'elementor-addon' );
				$new['imagint_form_name']  = __( 'Form', 'elementor-addon' );
				$new['imagint_form_email'] = __( 'Sender', 'elementor-addon' );
				$new['imagint_form_to']    = __( 'Receiver', 'elementor-addon' );
				$new['imagint_form_status'] = __( 'Delivery', 'elementor-addon' );
				$new['imagint_form_page']  = __( 'Page', 'elementor-addon' );
			}
		}
		return $new;
	}

	/** Every submission is private, so the "— Private" suffix next to each title is only noise. */
	public function hide_post_states( $states, $post ) {
		if ( $post && Imagint_Form_Handler::CPT === $post->post_type ) {
			return array();
		}
		return $states;
	}

	/** The date column says "Received" instead of "Last Modified". */
	public function date_column_label( $status, $post ) {
		if ( $post && Imagint_Form_Handler::CPT === $post->post_type ) {
			return __( 'Received', 'elementor-addon' );
		}
		return $status;
	}

	public function column_content( $column, $post_id ) {
		if ( 'imagint_form_state' === $column ) {
			echo $this->state_chip( self::state( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in state_chip().
			$notes = (string) get_post_meta( $post_id, self::META_NOTES, true );
			if ( '' !== $notes ) {
				echo '<span class="eaa-sub-note" title="' . esc_attr( wp_html_excerpt( $notes, 160, '…' ) ) . '"><span class="dashicons dashicons-edit-page" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Has an internal note', 'elementor-addon' ) . '</span></span>';
			}
		} elseif ( 'imagint_form_name' === $column ) {
			$name = (string) get_post_meta( $post_id, '_imagint_form_name', true );
			if ( '' !== $name ) {
				echo '<span class="eaa-type">' . esc_html( $name ) . '</span>';
			}
		} elseif ( 'imagint_form_email' === $column ) {
			$email = (string) get_post_meta( $post_id, '_imagint_form_email', true );
			if ( is_email( $email ) ) {
				echo '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
			} else {
				echo '<span aria-hidden="true">&mdash;</span>';
			}
		} elseif ( 'imagint_form_to' === $column ) {
			echo $this->emails_html( self::receivers( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in emails_html().
		} elseif ( 'imagint_form_status' === $column ) {
			echo $this->delivery_chips( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in delivery_chips().
		} elseif ( 'imagint_form_page' === $column ) {
			$page = (int) get_post_meta( $post_id, '_imagint_form_page', true );
			$url  = (string) get_post_meta( $post_id, '_imagint_form_url', true );
			if ( $page && get_the_title( $page ) ) {
				echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $page ) ) . '</a>';
			} elseif ( $url ) {
				echo esc_html( $url );
			}
		}
	}

	/* =====================================================
	 * Single submission
	 * =================================================== */

	public function add_meta_box() {
		add_meta_box(
			'imagint_submission_data',
			__( 'Submitted Data', 'elementor-addon' ),
			array( $this, 'render_meta_box' ),
			Imagint_Form_Handler::CPT,
			'normal',
			'high'
		);

		add_meta_box(
			'imagint_submission_status',
			__( 'Status and notes', 'elementor-addon' ),
			array( $this, 'render_status_box' ),
			Imagint_Form_Handler::CPT,
			'side',
			'high'
		);

		add_meta_box(
			'imagint_submission_delivery',
			__( 'Delivery', 'elementor-addon' ),
			array( $this, 'render_delivery_box' ),
			Imagint_Form_Handler::CPT,
			'side',
			'high'
		);
	}

	/* =====================================================
	 * Delivery: email and webhook results
	 * =================================================== */

	/** Small status chips for the list: one for the email, one for the webhooks. */
	private function delivery_chips( $post_id ) {
		$mail  = get_post_meta( $post_id, Imagint_Form_Handler::META_MAIL, true );
		$hooks = get_post_meta( $post_id, Imagint_Form_Handler::META_HOOKS, true );
		$out   = '';

		if ( is_array( $mail ) && ! empty( $mail['status'] ) ) {
			if ( 'sent' === $mail['status'] ) {
				$out .= '<span class="eaa-chip is-ok">' . esc_html__( 'Email sent', 'elementor-addon' ) . '</span>';
			} elseif ( 'partial' === $mail['status'] ) {
				$out .= '<span class="eaa-chip is-warn">' . esc_html__( 'Email partly sent', 'elementor-addon' ) . '</span>';
			} else {
				$out .= '<span class="eaa-chip is-warn">' . esc_html__( 'Email failed', 'elementor-addon' ) . '</span>';
			}
		}

		if ( is_array( $hooks ) && ! empty( $hooks ) ) {
			$count = array( 'ok' => 0, 'retry' => 0, 'failed' => 0 );
			foreach ( $hooks as $e ) {
				$st = ( is_array( $e ) && isset( $e['status'] ) && isset( $count[ $e['status'] ] ) ) ? $e['status'] : 'failed';
				$count[ $st ]++;
			}
			if ( $count['failed'] > 0 ) {
				/* translators: %d: number of webhooks */
				$out .= '<span class="eaa-chip is-warn">' . esc_html( sprintf( _n( '%d webhook failed', '%d webhooks failed', $count['failed'], 'elementor-addon' ), $count['failed'] ) ) . '</span>';
			}
			if ( $count['retry'] > 0 ) {
				/* translators: %d: number of webhooks */
				$out .= '<span class="eaa-chip is-pending">' . esc_html( sprintf( _n( '%d webhook retrying', '%d webhooks retrying', $count['retry'], 'elementor-addon' ), $count['retry'] ) ) . '</span>';
			}
			if ( $count['ok'] > 0 ) {
				/* translators: %d: number of webhooks */
				$out .= '<span class="eaa-chip is-ok">' . esc_html( sprintf( _n( '%d webhook sent', '%d webhooks sent', $count['ok'], 'elementor-addon' ), $count['ok'] ) ) . '</span>';
			}
		}

		if ( '' === $out ) {
			return '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__( 'Not recorded', 'elementor-addon' ) . '</span>';
		}
		return '<span class="eaa-chips">' . $out . '</span>';
	}

	/** The "Delivery" box on a submission: what happened to the email and each webhook, and the buttons to try again. */
	public function render_delivery_box( $post ) {
		$id    = (int) $post->ID;
		$mail  = get_post_meta( $id, Imagint_Form_Handler::META_MAIL, true );
		$hooks = get_post_meta( $id, Imagint_Form_Handler::META_HOOKS, true );
		$time  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

		echo '<div class="eaa-delivery">';

		// Email.
		echo '<h4>' . esc_html__( 'Email', 'elementor-addon' ) . '</h4>';
		if ( is_array( $mail ) && ! empty( $mail['status'] ) ) {
			echo '<p>' . $this->delivery_chips_for( 'mail', $mail['status'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in delivery_chips_for().
			if ( ! empty( $mail['time'] ) ) {
				echo '<p class="description">' . esc_html( wp_date( $time, (int) $mail['time'] ) ) . '</p>';
			}
			if ( ! empty( $mail['failed'] ) && is_array( $mail['failed'] ) ) {
				echo '<p>' . esc_html__( 'Not accepted for:', 'elementor-addon' ) . ' ' . esc_html( implode( ', ', array_map( 'strval', $mail['failed'] ) ) ) . '</p>';
			}
			if ( ! empty( $mail['error'] ) ) {
				echo '<p class="eaa-delivery-error">' . esc_html( (string) $mail['error'] ) . '</p>';
			}
			if ( ! empty( $mail['auto'] ) ) {
				echo '<p class="description">' . esc_html( 'sent' === $mail['auto'] ? __( 'Auto-reply to the visitor: sent.', 'elementor-addon' ) : __( 'Auto-reply to the visitor: failed.', 'elementor-addon' ) ) . '</p>';
			}
		} else {
			echo '<p class="description">' . esc_html__( 'No record: this message arrived before delivery tracking was added.', 'elementor-addon' ) . '</p>';
		}

		$resend = wp_nonce_url(
			add_query_arg(
				array(
					'action'     => 'imagint_form_resend',
					'submission' => $id,
				),
				admin_url( 'admin-post.php' )
			),
			'imagint_resend_' . $id
		);
		echo '<p><a class="button" href="' . esc_url( $resend ) . '" onclick="return confirm(\'' . esc_js( __( 'Send the notification email again?', 'elementor-addon' ) ) . '\');">' . esc_html__( 'Send email again', 'elementor-addon' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( '"Sent" means the mail system accepted it. If emails never arrive, check your site\'s mail (SMTP) setup.', 'elementor-addon' ) . '</p>';

		// Webhooks.
		if ( is_array( $hooks ) && ! empty( $hooks ) ) {
			echo '<h4>' . esc_html__( 'Webhooks', 'elementor-addon' ) . '</h4><ul class="eaa-delivery-hooks">';
			$can_retry = false;
			foreach ( $hooks as $key => $e ) {
				if ( ! is_array( $e ) ) {
					continue;
				}
				$status = isset( $e['status'] ) ? (string) $e['status'] : 'failed';
				if ( in_array( $status, array( 'failed', 'retry' ), true ) ) {
					$can_retry = true;
				}

				echo '<li><strong>' . esc_html( isset( $e['label'] ) ? (string) $e['label'] : (string) $key ) . '</strong> ' . $this->delivery_chips_for( 'hook', $status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in delivery_chips_for().

				$bits = array();
				if ( ! empty( $e['attempts'] ) ) {
					/* translators: %d: number of tries */
					$bits[] = sprintf( _n( '%d try', '%d tries', (int) $e['attempts'], 'elementor-addon' ), (int) $e['attempts'] );
				}
				if ( ! empty( $e['code'] ) ) {
					$bits[] = 'HTTP ' . (int) $e['code'];
				}
				if ( ! empty( $e['time'] ) ) {
					$bits[] = wp_date( $time, (int) $e['time'] );
				}
				if ( ! empty( $bits ) ) {
					echo '<br><span class="description">' . esc_html( implode( ' · ', $bits ) ) . '</span>';
				}
				if ( 'retry' === $status ) {
					$next = wp_next_scheduled( Imagint_Form_Handler::HOOK_RETRY, array( $id, (string) $key ) );
					if ( $next ) {
						/* translators: %s: time span like "5 minutes" */
						echo '<br><span class="description">' . esc_html( sprintf( __( 'Next try in about %s.', 'elementor-addon' ), human_time_diff( time(), max( $next, time() + 1 ) ) ) ) . '</span>';
					}
				}
				if ( ! empty( $e['error'] ) && 'ok' !== $status ) {
					echo '<br><span class="eaa-delivery-error">' . esc_html( (string) $e['error'] ) . '</span>';
				}
				echo '</li>';
			}
			echo '</ul>';

			if ( $can_retry ) {
				$retry = wp_nonce_url(
					add_query_arg(
						array(
							'action'     => 'imagint_form_retry_hooks',
							'submission' => $id,
						),
						admin_url( 'admin-post.php' )
					),
					'imagint_retry_hooks_' . $id
				);
				echo '<p><a class="button" href="' . esc_url( $retry ) . '">' . esc_html__( 'Send webhooks again', 'elementor-addon' ) . '</a></p>';
			}
		}

		echo '</div>';
	}

	/** One status chip. $kind is "mail" or "hook". */
	private function delivery_chips_for( $kind, $status ) {
		$labels = array(
			'mail' => array(
				'sent'    => array( 'is-ok', __( 'Sent', 'elementor-addon' ) ),
				'partial' => array( 'is-warn', __( 'Partly sent', 'elementor-addon' ) ),
				'failed'  => array( 'is-warn', __( 'Failed', 'elementor-addon' ) ),
			),
			'hook' => array(
				'ok'     => array( 'is-ok', __( 'Delivered', 'elementor-addon' ) ),
				'retry'  => array( 'is-pending', __( 'Retrying', 'elementor-addon' ) ),
				'failed' => array( 'is-warn', __( 'Failed', 'elementor-addon' ) ),
			),
		);
		$pair = isset( $labels[ $kind ][ $status ] ) ? $labels[ $kind ][ $status ] : array( 'is-muted', $status );
		return '<span class="eaa-chip ' . esc_attr( $pair[0] ) . '">' . esc_html( $pair[1] ) . '</span>';
	}

	/** "Delivery problems (N)" link above the list. */
	public function views( $views ) {
		$q = new WP_Query(
			array(
				'post_type'      => Imagint_Form_Handler::CPT,
				'post_status'    => 'any',
				'meta_key'       => Imagint_Form_Handler::META_PROBLEM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		$active = ! empty( $_GET['imagint_problem'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		if ( 0 === (int) $q->found_posts && ! $active ) {
			return $views;
		}

		$url = add_query_arg(
			array(
				'post_type'       => Imagint_Form_Handler::CPT,
				'imagint_problem' => '1',
			),
			admin_url( 'edit.php' )
		);
		$views['imagint_problem'] = '<a href="' . esc_url( $url ) . '"' . ( $active ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html__( 'Delivery problems', 'elementor-addon' ) . ' <span class="count">(' . (int) $q->found_posts . ')</span></a>';
		return $views;
	}

	/** Applies the "Delivery problems" link. */
	public function filter_problems( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || Imagint_Form_Handler::CPT !== $query->get( 'post_type' ) || empty( $_GET['imagint_problem'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
			return;
		}
		$query->set( 'meta_key', Imagint_Form_Handler::META_PROBLEM ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$query->set( 'meta_value', '1' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	}

	/** Result of "Send email again" / "Send webhooks again". */
	public function notices() {
		if ( $this->is_list_screen() && isset( $_GET['imagint_marked'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a count.
			$n = absint( $_GET['imagint_marked'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: number of submissions */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d submission updated.', '%d submissions updated.', $n, 'elementor-addon' ), $n ) ) . '</p></div>';
			return;
		}

		if ( ! $this->is_edit_screen() || empty( $_GET['imagint_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a message.
			return;
		}
		$code = sanitize_key( wp_unslash( $_GET['imagint_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$map = array(
			'resent'        => array( 'success', __( 'The email was sent again.', 'elementor-addon' ) ),
			'resend_failed' => array( 'error', __( 'The email could not be sent. The reason is shown in the Delivery box.', 'elementor-addon' ) ),
			'hooks_retried' => array( 'info', __( 'The webhooks were sent again. The result is shown in the Delivery box.', 'elementor-addon' ) ),
		);
		if ( isset( $map[ $code ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $map[ $code ][0] ) . ' is-dismissible"><p>' . esc_html( $map[ $code ][1] ) . '</p></div>';
		}
	}

	public function render_meta_box( $post ) {
		$data   = get_post_meta( $post->ID, '_imagint_form_data', true );
		$url    = (string) get_post_meta( $post->ID, '_imagint_form_url', true );
		$form   = (string) get_post_meta( $post->ID, '_imagint_form_name', true );
		$sender = (string) get_post_meta( $post->ID, '_imagint_form_email', true );
		$when   = get_post_time( 'U', true, $post );

		// Summary: who sent it, who received it, from where.
		echo '<dl class="eaa-sub-summary">';
		echo '<div><dt>' . esc_html__( 'Form', 'elementor-addon' ) . '</dt><dd>' . ( '' !== $form ? esc_html( $form ) : '&mdash;' ) . '</dd></div>';
		echo '<div><dt>' . esc_html__( 'Received', 'elementor-addon' ) . '</dt><dd>' . ( $when ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $when ) ) : '&mdash;' ) . '</dd></div>';
		echo '<div><dt>' . esc_html__( 'Sender', 'elementor-addon' ) . '</dt><dd>' . ( is_email( $sender ) ? $this->emails_html( array( $sender ), 1 ) : '&mdash;' ) . '</dd></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in emails_html().
		echo '<div><dt>' . esc_html__( 'Receiver', 'elementor-addon' ) . '</dt><dd>' . $this->emails_html( self::receivers( $post->ID ), 50 ) . '</dd></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in emails_html().
		if ( '' !== $url ) {
			echo '<div class="eaa-sub-summary-wide"><dt>' . esc_html__( 'Sent from', 'elementor-addon' ) . '</dt><dd><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a></dd></div>';
		}
		echo '</dl>';

		echo '<table class="eaa-sub-data"><tbody>';
		foreach ( (array) $data as $row ) {
			if ( ! is_array( $row ) || count( $row ) < 2 ) {
				continue;
			}
			echo '<tr><th scope="row">' . esc_html( $row[0] ) . '</th><td>' . nl2br( esc_html( $row[1] ) ) . '</td></tr>';
		}
		echo '</tbody></table>';

		$files = get_post_meta( $post->ID, Imagint_Form_Uploads::META, true );
		if ( is_array( $files ) && ! empty( $files ) ) {
			echo '<h3 class="eaa-sub-files-title">' . esc_html__( 'Files', 'elementor-addon' ) . '</h3><ul class="eaa-sub-files">';
			foreach ( $files as $i => $file ) {
				if ( empty( $file['name'] ) ) {
					continue;
				}
				$missing = empty( $file['path'] ) || '' === Imagint_Form_Uploads::resolve( $file['path'] );
				echo '<li>';
				if ( $missing ) {
					echo esc_html( $file['name'] ) . ' <em>' . esc_html__( '(file no longer on the server)', 'elementor-addon' ) . '</em>';
				} else {
					echo '<a href="' . esc_url( Imagint_Form_Uploads::download_url( $post->ID, $i ) ) . '">' . esc_html( $file['name'] ) . '</a>';
					if ( ! empty( $file['size'] ) ) {
						echo ' <span class="eaa-sub-file-size">(' . esc_html( size_format( (int) $file['size'] ) ) . ')</span>';
					}
				}
				echo '</li>';
			}
			echo '</ul>';
		}
	}

	/* =====================================================
	 * Status (unread / read / replied) and internal notes
	 * =================================================== */

	/** The statuses, key => label. "new" is shown as Unread. */
	public static function states() {
		return array(
			'new'     => __( 'Unread', 'elementor-addon' ),
			'read'    => __( 'Read', 'elementor-addon' ),
			'replied' => __( 'Replied', 'elementor-addon' ),
		);
	}

	/** Status of a submission. Anything saved before this existed counts as new (unread). */
	public static function state( $post_id ) {
		$state = get_post_meta( $post_id, self::META_STATE, true );
		return in_array( $state, array( 'read', 'replied' ), true ) ? $state : 'new';
	}

	/** Changes the status and remembers who did it and when. Returns true when something changed. */
	public static function set_state( $post_id, $state ) {
		$states = self::states();
		if ( ! isset( $states[ $state ] ) || self::state( $post_id ) === $state ) {
			return false;
		}
		update_post_meta( $post_id, self::META_STATE, $state );
		update_post_meta(
			$post_id,
			self::META_STATE_LOG,
			array(
				'time' => time(),
				'by'   => get_current_user_id(),
			)
		);
		self::clear_unread_cache();
		return true;
	}

	/** Meta query that finds the submissions in one status (new also finds those with no status saved). */
	private static function state_meta_query( $state ) {
		if ( 'new' === $state ) {
			return array(
				'relation' => 'OR',
				array(
					'key'     => self::META_STATE,
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => self::META_STATE,
					'value' => 'new',
				),
			);
		}
		return array(
			array(
				'key'   => self::META_STATE,
				'value' => $state,
			),
		);
	}

	public static function count_state( $state ) {
		$q = new WP_Query(
			array(
				'post_type'              => Imagint_Form_Handler::CPT,
				'post_status'            => 'any',
				'fields'                 => 'ids',
				'posts_per_page'         => 1,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => self::state_meta_query( $state ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			)
		);
		return (int) $q->found_posts;
	}

	/** Unread count for the menu bubble, kept for a minute and cleared whenever a status changes. */
	public static function unread_count() {
		$n = get_transient( self::UNREAD_CACHE );
		if ( false === $n ) {
			$n = self::count_state( 'new' );
			set_transient( self::UNREAD_CACHE, $n, MINUTE_IN_SECONDS );
		}
		return (int) $n;
	}

	public static function clear_unread_cache() {
		delete_transient( self::UNREAD_CACHE );
	}

	private function state_chip( $state ) {
		$classes = array(
			'new'     => 'is-new',
			'read'    => 'is-muted',
			'replied' => 'is-ok',
		);
		$labels  = self::states();
		$state   = isset( $labels[ $state ] ) ? $state : 'new';
		return '<span class="eaa-chip ' . esc_attr( $classes[ $state ] ) . '">' . esc_html( $labels[ $state ] ) . '</span>';
	}

	/** "Changed by Name, date" line under the status or the note. $format has %1$s (name) and %2$s (date). */
	private function log_line( $log, $format, $format_no_name ) {
		if ( ! is_array( $log ) || empty( $log['time'] ) ) {
			return '';
		}
		$when = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $log['time'] );
		$user = ! empty( $log['by'] ) ? get_userdata( (int) $log['by'] ) : false;
		$text = $user ? sprintf( $format, $user->display_name, $when ) : sprintf( $format_no_name, $when );
		return '<p class="description">' . esc_html( $text ) . '</p>';
	}

	/** The "Status and notes" box on a submission. It is saved with the Update button. */
	public function render_status_box( $post ) {
		$id     = (int) $post->ID;
		$state  = self::state( $id );
		$notes  = (string) get_post_meta( $id, self::META_NOTES, true );
		$sender = (string) get_post_meta( $id, '_imagint_form_email', true );
		$form   = (string) get_post_meta( $id, '_imagint_form_name', true );

		wp_nonce_field( 'imagint_status_' . $id, 'imagint_status_nonce' );

		echo '<div class="eaa-state-box">';

		echo '<p><label for="imagint_state"><strong>' . esc_html__( 'Status', 'elementor-addon' ) . '</strong></label></p>';
		echo '<select name="imagint_state" id="imagint_state" class="widefat">';
		foreach ( self::states() as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $state, $key, false ) . '>' . esc_html( $label ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() returns a safe attribute.
		}
		echo '</select>';
		echo $this->log_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in log_line().
			get_post_meta( $id, self::META_STATE_LOG, true ),
			/* translators: 1: user name, 2: date and time */
			__( 'Status set by %1$s, %2$s.', 'elementor-addon' ),
			/* translators: %s: date and time */
			__( 'Status set %s.', 'elementor-addon' )
		);

		echo '<p><label for="imagint_notes"><strong>' . esc_html__( 'Internal notes', 'elementor-addon' ) . '</strong></label></p>';
		echo '<textarea name="imagint_notes" id="imagint_notes" class="widefat" rows="6" maxlength="' . (int) self::NOTES_MAX . '">' . esc_textarea( $notes ) . '</textarea>';
		echo '<p class="description">' . esc_html__( 'Only you and other administrators can see this. It is never shown to the visitor or sent by email.', 'elementor-addon' ) . '</p>';
		echo $this->log_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in log_line().
			get_post_meta( $id, self::META_NOTES_LOG, true ),
			/* translators: 1: user name, 2: date and time */
			__( 'Notes edited by %1$s, %2$s.', 'elementor-addon' ),
			/* translators: %s: date and time */
			__( 'Notes edited %s.', 'elementor-addon' )
		);

		if ( is_email( $sender ) ) {
			$subject = '' !== $form ? 'Re: ' . $form : 'Re: your message';
			$mailto  = 'mailto:' . $sender . '?subject=' . rawurlencode( $subject );
			echo '<p><a class="button" href="' . esc_url( $mailto ) . '">' . esc_html__( 'Reply by email', 'elementor-addon' ) . '</a></p>';
			echo '<p class="description">' . esc_html__( 'Opens your mail program. Set the status to Replied yourself once you have answered.', 'elementor-addon' ) . '</p>';
		}

		echo '<p class="description">' . esc_html__( 'Click Update to save the status and notes.', 'elementor-addon' ) . '</p>';
		echo '</div>';
	}

	/** Saves the status and the note when the Update button is used on a submission. */
	public function save_status_box( $post_id ) {
		if ( ! isset( $_POST['imagint_status_nonce'] ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['imagint_status_nonce'] ) ), 'imagint_status_' . $post_id ) ) {
			return;
		}
		if ( Imagint_Form_Handler::CPT !== get_post_type( $post_id ) ) {
			return;
		}

		if ( isset( $_POST['imagint_state'] ) ) {
			self::set_state( $post_id, sanitize_key( wp_unslash( $_POST['imagint_state'] ) ) );
		}

		if ( isset( $_POST['imagint_notes'] ) ) {
			$notes = sanitize_textarea_field( wp_unslash( $_POST['imagint_notes'] ) );
			$notes = function_exists( 'mb_substr' ) ? mb_substr( $notes, 0, self::NOTES_MAX ) : substr( $notes, 0, self::NOTES_MAX );

			if ( $notes !== (string) get_post_meta( $post_id, self::META_NOTES, true ) ) {
				if ( '' === $notes ) {
					delete_post_meta( $post_id, self::META_NOTES );
					delete_post_meta( $post_id, self::META_NOTES_LOG );
				} else {
					update_post_meta( $post_id, self::META_NOTES, wp_slash( $notes ) );
					update_post_meta(
						$post_id,
						self::META_NOTES_LOG,
						array(
							'time' => time(),
							'by'   => get_current_user_id(),
						)
					);
				}
			}
		}
	}

	/** Opening a submission marks it as read (not right after saving, so "Unread" can be set on purpose). */
	public function mark_read_on_open() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only decides whether to mark a message as read.
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! $id || ! isset( $_GET['action'] ) || 'edit' !== $_GET['action'] || isset( $_GET['message'] ) ) {
			return;
		}
		// phpcs:enable
		if ( ! current_user_can( 'manage_options' ) || Imagint_Form_Handler::CPT !== get_post_type( $id ) ) {
			return;
		}
		if ( 'new' === self::state( $id ) ) {
			self::set_state( $id, 'read' );
		}
	}

	/** Small link that changes one submission's status from the list. */
	private function state_link( $post_id, $state, $label ) {
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action'     => 'imagint_form_state',
					'submission' => $post_id,
					'state'      => $state,
				),
				admin_url( 'admin-post.php' )
			),
			'imagint_state_' . $post_id
		);
		return '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}

	/** Mark as read / unread / replied under the title in the list. */
	public function row_actions( $actions, $post ) {
		if ( ! $post || Imagint_Form_Handler::CPT !== $post->post_type || ! current_user_can( 'manage_options' ) ) {
			return $actions;
		}

		$state = self::state( $post->ID );
		if ( 'new' === $state ) {
			$actions['imagint_read'] = $this->state_link( $post->ID, 'read', __( 'Mark as read', 'elementor-addon' ) );
		} else {
			$actions['imagint_unread'] = $this->state_link( $post->ID, 'new', __( 'Mark as unread', 'elementor-addon' ) );
		}
		if ( 'replied' !== $state ) {
			$actions['imagint_replied'] = $this->state_link( $post->ID, 'replied', __( 'Mark as replied', 'elementor-addon' ) );
		}
		return $actions;
	}

	public function handle_state_link() {
		$id = isset( $_GET['submission'] ) ? absint( $_GET['submission'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'imagint_state_' . $id );

		$state = isset( $_GET['state'] ) ? sanitize_key( wp_unslash( $_GET['state'] ) ) : '';
		if ( Imagint_Form_Handler::CPT === get_post_type( $id ) ) {
			self::set_state( $id, $state );
		}

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'edit.php?post_type=' . Imagint_Form_Handler::CPT ) );
		exit;
	}

	/** Bold, tinted rows for the unread ones. */
	public function row_class( $classes, $class, $post_id ) {
		if ( is_admin() && $this->is_list_screen() && Imagint_Form_Handler::CPT === get_post_type( $post_id ) && 'new' === self::state( $post_id ) ) {
			$classes[] = 'eaa-sub-new';
		}
		return $classes;
	}

	public function bulk_actions( $actions ) {
		$actions['imagint_mark_read']    = __( 'Mark as read', 'elementor-addon' );
		$actions['imagint_mark_unread']  = __( 'Mark as unread', 'elementor-addon' );
		$actions['imagint_mark_replied'] = __( 'Mark as replied', 'elementor-addon' );
		return $actions;
	}

	/** Bulk status change: core has already checked the nonce. */
	public function handle_bulk( $redirect_to, $action, $post_ids ) {
		$map = array(
			'imagint_mark_read'    => 'read',
			'imagint_mark_unread'  => 'new',
			'imagint_mark_replied' => 'replied',
		);
		if ( ! isset( $map[ $action ] ) ) {
			return $redirect_to;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}

		$changed = 0;
		foreach ( array_map( 'absint', (array) $post_ids ) as $id ) {
			if ( Imagint_Form_Handler::CPT === get_post_type( $id ) && self::set_state( $id, $map[ $action ] ) ) {
				++$changed;
			}
		}
		return add_query_arg( 'imagint_marked', $changed, $redirect_to );
	}

	/** "Unread (N)" and "Replied (N)" links above the list. */
	public function status_views( $views ) {
		$current = isset( $_GET['imagint_state'] ) ? sanitize_key( wp_unslash( $_GET['imagint_state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.

		$labels = array(
			'new'     => __( 'Unread', 'elementor-addon' ),
			'replied' => __( 'Replied', 'elementor-addon' ),
		);
		foreach ( $labels as $state => $label ) {
			$count = self::count_state( $state );
			if ( 0 === $count && $current !== $state ) {
				continue;
			}
			$url = add_query_arg(
				array(
					'post_type'     => Imagint_Form_Handler::CPT,
					'imagint_state' => $state,
				),
				admin_url( 'edit.php' )
			);
			$views[ 'imagint_state_' . $state ] = '<a href="' . esc_url( $url ) . '"' . ( $current === $state ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="count">(' . (int) $count . ')</span></a>';
		}
		return $views;
	}

	/** Applies the "Unread" / "Replied" links (and keeps any other filter that is already on the list). */
	public function filter_state( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || Imagint_Form_Handler::CPT !== $query->get( 'post_type' ) || empty( $_GET['imagint_state'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
			return;
		}
		$state = sanitize_key( wp_unslash( $_GET['imagint_state'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! array_key_exists( $state, self::states() ) ) {
			return;
		}

		$clause   = self::state_meta_query( $state );
		$existing = $query->get( 'meta_query' );
		$query->set(
			'meta_query', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			( is_array( $existing ) && ! empty( $existing ) ) ? array( 'relation' => 'AND', $existing, $clause ) : $clause
		);
	}

	/** Unread count bubble on the Form Submissions menu item. */
	public function menu_bubble() {
		global $menu;
		if ( ! current_user_can( 'manage_options' ) || ! is_array( $menu ) ) {
			return;
		}
		$unread = self::unread_count();
		if ( $unread < 1 ) {
			return;
		}
		$slug = 'edit.php?post_type=' . Imagint_Form_Handler::CPT;
		foreach ( $menu as $key => $item ) {
			if ( isset( $item[2] ) && $slug === $item[2] ) {
				$menu[ $key ][0] .= ' <span class="awaiting-mod count-' . (int) $unread . '"><span class="pending-count">' . esc_html( number_format_i18n( $unread ) ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				break;
			}
		}
	}

	/* =====================================================
	 * Masthead, body class, styles
	 * =================================================== */

	public function body_class( $classes ) {
		if ( $this->is_list_screen() ) {
			$classes .= ' eaa-sub-screen eaa-sub-list';
		} elseif ( $this->is_edit_screen() ) {
			$classes .= ' eaa-sub-screen eaa-sub-edit';
		}
		return $classes;
	}

	public function screen_header() {
		if ( ! class_exists( 'Admin_Menu' ) || ( ! $this->is_list_screen() && ! $this->is_edit_screen() ) ) {
			return;
		}

		echo '<div class="eaa-sub-masthead">';

		if ( $this->is_list_screen() ) {
			Admin_Menu::render_masthead(
				'submissions',
				__( 'Form Submissions', 'elementor-addon' ),
				__( 'Messages sent through your forms: who sent each one, who received it and what it said.', 'elementor-addon' ),
				array(),
				false
			);
		} else {
			Admin_Menu::render_masthead(
				'submissions',
				__( 'Submission', 'elementor-addon' ),
				__( 'A message sent through one of your forms.', 'elementor-addon' ),
				array(
					array(
						'label'   => __( 'All submissions', 'elementor-addon' ),
						'url'     => admin_url( 'edit.php?post_type=' . Imagint_Form_Handler::CPT ),
						'primary' => false,
					),
				),
				false
			);
		}

		echo '</div>';
	}

	public function admin_assets( $hook ) {
		if ( ! in_array( $hook, array( 'edit.php', 'post.php' ), true ) || ( ! $this->is_list_screen() && ! $this->is_edit_screen() ) ) {
			return;
		}

		if ( class_exists( 'Admin_Menu' ) ) {
			Admin_Menu::enqueue_shared_style();
		}
	}
}
