<?php
/**
 * Form handler: notification, resend and auto-reply emails.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Form_Mail_Trait {

	/* =====================================================
	 * Email look and delivery
	 * =================================================== */

	/**
	 * Everything needed to email one submission: subject, body, recipients and headers.
	 * Used for the first send and for "Resend email" (which passes the stored data and $timestamp).
	 *
	 * @param array  $settings       The widget settings (may be empty: defaults are used).
	 * @param array  $rows           Rows of array( label, value, key, type ).
	 * @param array  $values         key => value.
	 * @param string $form_name      Form name.
	 * @param string $page_url       Page the form was on.
	 * @param int    $timestamp      When the message was sent.
	 * @param string $reply_fallback Reply-To to use when no row is an email field (old stored submissions).
	 * @return array to, subject, body, headers, is_html, vars, from_name, from_email, form_name, page_url
	 */
	private function build_notification( array $settings, array $rows, array $values, $form_name, $page_url, $timestamp, $reply_fallback = '' ) {
		$all_lines = array();
		foreach ( $rows as $row ) {
			if ( 'hidden' === $row[3] && '' === $row[1] ) {
				continue;
			}
			$all_lines[] = $row[0] . ': ' . $row[1];
		}

		$vars = array(
			'[all_fields]' => implode( "\n", $all_lines ),
			'[form_name]'  => $form_name,
			'[site_name]'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'[page_url]'   => $page_url,
			'[date]'       => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp ),
		);
		foreach ( $values as $key => $val ) {
			$vars[ '[' . $key . ']' ] = $val;
		}

		$subject_tpl = ! empty( $settings['email_subject'] ) ? $settings['email_subject'] : '[form_name] — [site_name]';
		$body_tpl    = ! empty( $settings['email_message'] ) ? $settings['email_message'] : "[all_fields]\n\n--\n[form_name] / [page_url]";

		$is_html = $this->email_is_html( $settings );
		$subject = $this->one_line( strtr( $subject_tpl, $vars ) );
		$body    = $this->build_body( $is_html, $body_tpl, $vars, $rows, $form_name, $page_url );

		$to     = array();
		$to_raw = ! empty( $settings['email_to'] ) ? $settings['email_to'] : get_option( 'admin_email' );
		foreach ( explode( ',', (string) $to_raw ) as $addr ) {
			$addr = sanitize_email( trim( $addr ) );
			if ( is_email( $addr ) ) {
				$to[] = $addr;
			}
		}
		if ( empty( $to ) ) {
			$to[] = get_option( 'admin_email' );
		}

		$from_name  = ! empty( $settings['email_from_name'] ) ? $this->one_line( $settings['email_from_name'] ) : $this->one_line( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$from_email = ! empty( $settings['email_from'] ) ? sanitize_email( $settings['email_from'] ) : '';
		if ( ! is_email( $from_email ) ) {
			$from_email = get_option( 'admin_email' );
		}

		$headers   = array( $is_html ? 'Content-Type: text/html; charset=UTF-8' : 'Content-Type: text/plain; charset=UTF-8' );
		$headers[] = sprintf( 'From: %s <%s>', str_replace( array( '<', '>', '"' ), '', $from_name ), $from_email );

		// Reply goes to the first email address the visitor typed.
		$reply = '';
		foreach ( $rows as $row ) {
			if ( 'email' === $row[3] && is_email( $row[1] ) ) {
				$reply = $row[1];
				break;
			}
		}
		if ( '' === $reply && is_email( $reply_fallback ) ) {
			$reply = $reply_fallback;
		}
		if ( '' !== $reply ) {
			$headers[] = 'Reply-To: ' . $reply;
		}

		return array(
			'to'         => $to,
			'subject'    => $subject,
			'body'       => $body,
			'headers'    => $headers,
			'is_html'    => $is_html,
			'vars'       => $vars,
			'from_name'  => $from_name,
			'from_email' => $from_email,
			'form_name'  => $form_name,
			'page_url'   => $page_url,
		);
	}

	/**
	 * Result of the notification emails, kept on the submission.
	 * status: sent (the main email was accepted and no extra email failed), partial, or failed.
	 * "Accepted" means wp_mail() handed it to the mail system; it cannot tell if the inbox received it.
	 */
	private function mail_status( $main_ok, $extra_sent, array $failed, $autoreply ) {
		if ( $main_ok ) {
			$status = empty( $failed ) ? 'sent' : 'partial';
		} else {
			$status = $extra_sent ? 'partial' : 'failed';
		}

		$errors = array_values( array_unique( array_filter( $this->mail_errors ) ) );

		return array(
			'status' => $status,
			'failed' => array_values( array_unique( $failed ) ),
			'error'  => 'sent' === $status ? '' : self::cut( implode( ' | ', $errors ), 400 ),
			'auto'   => $autoreply,
			'time'   => time(),
		);
	}

	/* =====================================================
	 * Admin actions: resend the email, retry the webhooks, new signing key
	 * =================================================== */

	/**
	 * Send the notification emails of a stored submission again, using the form's current settings
	 * (or the defaults if the form no longer exists). The visitor's auto-reply is not sent again.
	 *
	 * @return array( bool $ok, string $message )
	 */
	public function resend_notification( $submission_id ) {
		$submission_id = (int) $submission_id;
		$data          = get_post_meta( $submission_id, '_imagint_form_data', true );
		if ( self::CPT !== get_post_type( $submission_id ) || ! is_array( $data ) ) {
			return array( false, __( 'This submission has no data to send.', 'elementor-addon' ) );
		}

		$values = get_post_meta( $submission_id, self::META_VALUES, true );
		$values = is_array( $values ) ? $values : array();
		$rows   = array();
		foreach ( $data as $row ) {
			if ( ! is_array( $row ) || count( $row ) < 2 ) {
				continue;
			}
			$row    = array_pad( array_values( $row ), 4, '' ); // Older submissions have no key / type.
			$rows[] = $row;
			if ( '' !== $row[2] && ! isset( $values[ $row[2] ] ) ) {
				$values[ $row[2] ] = $row[1];
			}
		}

		$settings = $this->form_settings( (int) get_post_meta( $submission_id, '_imagint_form_page', true ), (string) get_post_meta( $submission_id, self::META_WIDGET, true ) );
		$defaults = ! is_array( $settings );
		$settings = $defaults ? array() : $settings;

		$form_name = (string) get_post_meta( $submission_id, '_imagint_form_name', true );
		$form_name = '' !== $form_name ? $form_name : __( 'Contact form', 'elementor-addon' );
		$page_url  = (string) get_post_meta( $submission_id, '_imagint_form_url', true );
		$page_url  = '' !== $page_url ? $page_url : home_url( '/' );
		$when      = (int) get_post_time( 'U', true, $submission_id );

		$n = $this->build_notification( $settings, $rows, $values, $form_name, $page_url, $when ? $when : time(), (string) get_post_meta( $submission_id, '_imagint_form_email', true ) );

		$stored = array();
		$files  = get_post_meta( $submission_id, Imagint_Form_Uploads::META, true );
		if ( is_array( $files ) ) {
			foreach ( $files as $file ) {
				$abs = empty( $file['path'] ) ? '' : Imagint_Form_Uploads::resolve( $file['path'] );
				if ( '' !== $abs ) {
					$stored[] = array( 'abs' => $abs );
				}
			}
		}
		$attach = ( ! empty( $stored ) && 'yes' === ( isset( $settings['attach_files'] ) ? $settings['attach_files'] : 'yes' ) ) ? wp_list_pluck( $stored, 'abs' ) : array();

		$this->mail_errors = array();
		$main_ok           = $this->mail_with_fallback( $n['to'], $n['subject'], $n['body'], $n['headers'], $attach, $n['is_html'] );
		$receivers         = $main_ok ? $n['to'] : array();
		$extra_failed      = array();
		$extra_sent        = $this->send_extra_emails( $settings, $n['vars'], $n['headers'], $stored, $receivers, $rows, $form_name, $page_url, $extra_failed );

		$old  = get_post_meta( $submission_id, self::META_MAIL, true );
		$info = $this->mail_status( $main_ok, $extra_sent, array_merge( $main_ok ? array() : $n['to'], $extra_failed ), is_array( $old ) && isset( $old['auto'] ) ? $old['auto'] : '' );

		update_post_meta( $submission_id, self::META_MAIL, wp_slash( $info ) );
		$clean = self::clean_receivers( $receivers );
		if ( ! empty( $clean ) ) {
			update_post_meta( $submission_id, '_imagint_form_to', wp_slash( $clean ) );
		}
		self::refresh_problem( $submission_id );

		if ( 'failed' === $info['status'] ) {
			return array( false, '' !== $info['error'] ? $info['error'] : __( 'The email could not be sent.', 'elementor-addon' ) );
		}

		$message = ( 'sent' === $info['status'] )
			? __( 'The email was sent again.', 'elementor-addon' )
			: __( 'Some emails were sent again, some failed.', 'elementor-addon' );
		if ( $defaults ) {
			$message .= ' ' . __( 'The form no longer exists, so the default recipient and layout were used.', 'elementor-addon' );
		}
		return array( true, $message );
	}

	/** Back to the submission screen with a notice code. */
	private function back_to_submission( $submission_id, $notice ) {
		wp_safe_redirect( add_query_arg( 'imagint_notice', $notice, admin_url( 'post.php?post=' . (int) $submission_id . '&action=edit' ) ) );
		exit;
	}

	public function handle_resend_mail() {
		$id = isset( $_GET['submission'] ) ? absint( $_GET['submission'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'imagint_resend_' . $id );

		list( $ok ) = $this->resend_notification( $id );
		$this->back_to_submission( $id, $ok ? 'resent' : 'resend_failed' );
	}

	public function handle_retry_hooks() {
		$id = isset( $_GET['submission'] ) ? absint( $_GET['submission'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'imagint_retry_hooks_' . $id );

		$hooks = get_post_meta( $id, self::META_HOOKS, true );
		if ( self::CPT === get_post_type( $id ) && is_array( $hooks ) ) {
			foreach ( $hooks as $key => $e ) {
				if ( is_array( $e ) && isset( $e['status'] ) && in_array( $e['status'], array( 'failed', 'retry' ), true ) ) {
					$this->retry_webhook( $id, (string) $key, true );
				}
			}
		}
		$this->back_to_submission( $id, 'hooks_retried' );
	}

	/** Settings > Webhooks: make a new signing key (the old one stops matching straight away). */
	public function handle_regen_secret() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'imagint_regen_secret' );

		if ( ! ( defined( 'IMAGINT_FORM_WEBHOOK_SECRET' ) && '' !== (string) IMAGINT_FORM_WEBHOOK_SECRET ) ) {
			update_option( self::OPTION_SECRET, wp_generate_password( 48, false, false ), false );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'               => Admin_Menu::MENU_SLUG . '-settings',
					'secret_regenerated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/** HTML is the default; the widget can switch back to plain text. */
	private function email_is_html( array $settings ) {
		return 'plain' !== ( isset( $settings['email_format'] ) ? $settings['email_format'] : 'html' );
	}

	/** Escaped text with line breaks kept (single line of HTML, safe to put inside a table cell). */
	private function html_text( $text ) {
		return str_replace( array( "\r\n", "\r", "\n" ), '<br>', esc_html( (string) $text ) );
	}

	/**
	 * The message body. Plain text: the template with the [keys] filled in (as before).
	 * HTML: the same template, escaped, with [all_fields] as a small table, inside a simple card layout.
	 */
	private function build_body( $is_html, $tpl, array $vars, array $rows, $form_name, $page_url, $is_autoreply = false ) {
		if ( ! $is_html ) {
			return strtr( $tpl, $vars );
		}

		$norm = trim( str_replace( "\r\n", "\n", (string) $tpl ) );
		// The stock template ends with a "-- form / page / date" footer; the HTML layout already has one.
		if ( ! $is_autoreply && in_array( $norm, array( "[all_fields]\n\n--\n[form_name] / [page_url]\n[date]", "[all_fields]\n\n--\n[form_name] / [page_url]" ), true ) ) {
			$tpl = '[all_fields]';
		}

		$html_vars = array();
		foreach ( $vars as $key => $val ) {
			$html_vars[ $key ] = $this->html_text( $val );
		}

		$table = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">';
		foreach ( $rows as $row ) {
			if ( 'hidden' === $row[3] && '' === $row[1] ) {
				continue;
			}
			$value = $this->html_text( $row[1] );
			if ( 'email' === $row[3] && is_email( $row[1] ) ) {
				$value = '<a href="mailto:' . esc_attr( $row[1] ) . '" style="color:#2563eb;text-decoration:none;">' . $value . '</a>';
			} elseif ( 'url' === $row[3] && preg_match( '#^https?://#i', (string) $row[1] ) ) {
				$value = '<a href="' . esc_url( $row[1] ) . '" style="color:#2563eb;text-decoration:none;">' . $value . '</a>';
			}
			$table .= '<tr>'
				. '<td valign="top" style="padding:10px 12px;border-bottom:1px solid #eceff3;width:32%;font-size:13px;font-weight:600;color:#6b7280;">' . esc_html( $row[0] ) . '</td>'
				. '<td valign="top" style="padding:10px 12px;border-bottom:1px solid #eceff3;font-size:15px;color:#111827;">' . ( '' === (string) $row[1] ? '&mdash;' : $value ) . '</td>'
				. '</tr>';
		}
		$table .= '</table>';
		$html_vars['[all_fields]'] = $table;

		$inner = strtr( $this->html_text( $tpl ), $html_vars );

		$title  = $is_autoreply ? wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) : $form_name;
		$footer = $is_autoreply
			? esc_html( $form_name )
			: esc_html( $form_name ) . ' &middot; <a href="' . esc_url( $page_url ) . '" style="color:#9ca3af;">' . esc_html( $page_url ) . '</a><br>' . esc_html( $vars['[date]'] );

		return $this->email_layout( $inner, $title, $footer );
	}

	/** Simple card layout, inline CSS only (email clients ignore <style> in many cases). */
	private function email_layout( $inner_html, $title, $footer_html ) {
		$accent = (string) apply_filters( 'imagint_form_email_accent', '#2563eb' );
		$accent = preg_match( '/^#[0-9a-fA-F]{3,8}$/', $accent ) ? $accent : '#2563eb';

		$out  = '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>';
		$out .= '<body style="margin:0;padding:0;background:#f3f4f6;">';
		$out .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;"><tr><td align="center" style="padding:24px 12px;">';
		$out .= '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:8px;overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;">';
		$out .= '<tr><td style="background:' . $accent . ';padding:18px 24px;font-size:18px;font-weight:600;color:#ffffff;">' . esc_html( $title ) . '</td></tr>';
		$out .= '<tr><td style="padding:20px 24px;font-size:15px;line-height:1.6;color:#111827;">' . $inner_html . '</td></tr>';
		$out .= '<tr><td style="padding:14px 24px;background:#f9fafb;border-top:1px solid #eceff3;font-size:12px;line-height:1.5;color:#9ca3af;">' . $footer_html . '</td></tr>';
		$out .= '</table></td></tr></table></body></html>';

		return $out;
	}

	public function capture_mail_error( $error ) {
		$this->last_mail_error = ( $error instanceof WP_Error ) ? $error->get_error_message() : '';
	}

	/**
	 * wp_mail() with the attachments; if the server refuses that (size, SMTP limit, blocked file),
	 * send the same email once more without them, with a note, so the notification is never lost.
	 */
	private function mail_with_fallback( array $to, $subject, $body, array $headers, array $attach, $is_html ) {
		$this->last_mail_error = '';
		add_action( 'wp_mail_failed', array( $this, 'capture_mail_error' ) );

		$ok = wp_mail( $to, $subject, $body, $headers, $attach );

		if ( ! $ok && ! empty( $attach ) ) {
			error_log( 'Imagint form: email with attachments failed (' . $this->last_mail_error . '). Retrying without them.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			$names = implode( ', ', array_map( 'basename', $attach ) );
			$note  = sprintf(
				/* translators: %s: file names */
				__( 'The attachments could not be sent by email (%s). If "Save Submissions In WordPress" is on, download them from Form Submissions.', 'elementor-addon' ),
				$names
			);
			if ( $is_html ) {
				$note_html = '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;margin:0 auto;"><tr><td style="padding:12px 24px;background:#fef3c7;color:#92400e;font-family:Arial,sans-serif;font-size:13px;">' . esc_html( $note ) . '</td></tr></table>';
				$body      = ( false !== strpos( $body, '<body' ) ) ? preg_replace( '/(<body[^>]*>)/', '$1' . str_replace( '$', '\$', $note_html ), $body, 1 ) : $note_html . $body;
			} else {
				$body = $note . "\n\n" . $body;
			}
			$ok = wp_mail( $to, $subject, $body, $headers );
		}

		if ( ! $ok ) {
			error_log( 'Imagint form: email could not be sent (' . $this->last_mail_error . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			$this->mail_errors[] = '' !== $this->last_mail_error ? $this->last_mail_error : __( 'The mail function returned an error.', 'elementor-addon' );
		}

		remove_action( 'wp_mail_failed', array( $this, 'capture_mail_error' ) );
		return (bool) $ok;
	}

	/**
	 * One email per enabled "Extra Emails" row. Returns true when at least one was accepted for delivery.
	 * The addresses of every accepted email are added to $receivers.
	 */
	private function send_extra_emails( array $settings, array $vars, array $headers, array $stored, array &$receivers = array(), array $rows = array(), $form_name = '', $page_url = '', array &$failed = array() ) {
		if ( empty( $settings['extra_emails'] ) || ! is_array( $settings['extra_emails'] ) ) {
			return false;
		}

		$sent    = false;
		$n       = 0;
		$is_html = $this->email_is_html( $settings );
		foreach ( $settings['extra_emails'] as $row ) {
			if ( ++$n > self::MAX_ROWS ) {
				break;
			}
			if ( ! is_array( $row ) || 'yes' !== ( isset( $row['enabled'] ) ? $row['enabled'] : '' ) ) {
				continue;
			}

			$to = array();
			foreach ( explode( ',', isset( $row['to'] ) ? (string) $row['to'] : '' ) as $addr ) {
				$addr = sanitize_email( trim( $addr ) );
				if ( is_email( $addr ) ) {
					$to[] = $addr;
				}
			}
			if ( empty( $to ) ) {
				continue;
			}

			$subject_tpl = ! empty( $row['subject'] ) ? $row['subject'] : '[form_name] — [site_name]';
			$body_tpl    = ! empty( $row['message'] ) ? $row['message'] : "[all_fields]\n\n--\n[form_name] / [page_url]";
			$attach      = ( 'yes' === ( isset( $row['attach'] ) ? $row['attach'] : '' ) && ! empty( $stored ) ) ? wp_list_pluck( $stored, 'abs' ) : array();

			if ( $this->mail_with_fallback( $to, $this->one_line( strtr( $subject_tpl, $vars ) ), $this->build_body( $is_html, $body_tpl, $vars, $rows, $form_name, $page_url ), $headers, $attach, $is_html ) ) {
				$sent      = true;
				$receivers = array_merge( $receivers, $to );
			} else {
				$failed = array_merge( $failed, $to );
			}
		}

		return $sent;
	}

	/* =====================================================
	 * Stored submissions (admins only)
	 * =================================================== */

	/**
	 * Confirmation mail to the visitor (first Email field). Failure never affects the submission.
	 * Subject/body are written by the site owner; visitor text is only inserted where the owner put a [key].
	 */
	private function send_autoreply( array $settings, array $rows, array $vars, $reply_to, $from_name, $from_email ) {
		$visitor = '';
		foreach ( $rows as $row ) {
			if ( 'email' === $row[3] && is_email( $row[1] ) ) {
				$visitor = $row[1];
				break;
			}
		}
		if ( '' === $visitor ) {
			return null; // No email field: nothing to answer (not a failure).
		}

		$subject_tpl = ! empty( $settings['autoreply_subject'] ) ? $settings['autoreply_subject'] : __( 'We received your message', 'elementor-addon' );
		$body_tpl    = ! empty( $settings['autoreply_message'] ) ? $settings['autoreply_message'] : __( "Thank you for contacting us. We have received your message and will get back to you soon.\n\n[all_fields]", 'elementor-addon' );

		$is_html  = $this->email_is_html( $settings );
		$headers   = array( $is_html ? 'Content-Type: text/html; charset=UTF-8' : 'Content-Type: text/plain; charset=UTF-8' );
		$headers[] = sprintf( 'From: %s <%s>', str_replace( array( '<', '>', '"' ), '', $from_name ), $from_email );
		if ( is_email( $reply_to ) ) {
			$headers[] = 'Reply-To: ' . $reply_to;
		}

		$page_url  = isset( $vars['[page_url]'] ) ? $vars['[page_url]'] : home_url( '/' );
		$form_name = isset( $vars['[site_name]'] ) ? $vars['[site_name]'] : '';

		return wp_mail( $visitor, $this->one_line( strtr( $subject_tpl, $vars ) ), $this->build_body( $is_html, $body_tpl, $vars, $rows, $form_name, $page_url, true ), $headers );
	}
}
