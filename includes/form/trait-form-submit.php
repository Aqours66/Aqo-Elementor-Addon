<?php
/**
 * Form handler: the steps of one submission (see handle()).
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Form_Submit_Trait {

	/** The widget settings of the submitted form, read from the saved page (never from the browser). */
	private function form_settings_from_request( $level, $post_id, $widget_id ) {
		if ( ! $post_id || '' === $widget_id ) {
			$this->fail( $level, __( 'Something went wrong. Please reload the page and try again.', 'elementor-addon' ), 400 );
		}

		$post = get_post( $post_id );
		if ( ! $post || post_password_required( $post ) ) {
			$this->fail( $level, __( 'This form is no longer available.', 'elementor-addon' ), 404 );
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post_id ) ) {
			$this->fail( $level, __( 'This form is no longer available.', 'elementor-addon' ), 403 );
		}

		if ( ! class_exists( '\Elementor\Plugin' ) || ! class_exists( '\Elementor\Widget_Base' ) ) {
			$this->fail( $level, __( 'The form could not be processed.', 'elementor-addon' ), 500 );
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document ) {
			$this->fail( $level, __( 'This form is no longer available.', 'elementor-addon' ), 404 );
		}

		$data = $this->find_element( (array) $document->get_elements_data(), $widget_id );
		if ( ! $data || ( $data['elType'] ?? '' ) !== 'widget' || ( $data['widgetType'] ?? '' ) !== 'imagint_form' ) {
			$this->fail( $level, __( 'This form is no longer available.', 'elementor-addon' ), 404 );
		}

		require_once ELEMENTOR_ADDON_PATH . 'includes/class-base-widget.php';
		require_once ELEMENTOR_ADDON_PATH . 'widgets/form-widget.php';

		try {
			$widget   = new Elementor_Form_Widget( $data, array() );
			$settings = $widget->get_settings_for_display();
		} catch ( \Throwable $e ) {
			$this->fail( $level, __( 'The form could not be processed.', 'elementor-addon' ), 500 );
		}

		return $settings;
	}

	/** @return array( errors, values, label/value rows, checked uploads ). */
	private function validate_fields( array $fields, $msg_required, $msg_invalid ) {
		$errors = array();
		$values = array(); // key => display string.
		$rows   = array(); // label/value rows in form order.
		$pending = array(); // checked uploads, moved only once everything else passed.

		// Fields hidden by conditional logic are not checked, not stored and not mailed,
		// whatever the browser sent for them.
		$visible = self::field_visibility( $fields, self::posted_values( $fields ) );

		foreach ( $fields as $f ) {
			if ( isset( $visible[ $f['name'] ] ) && ! $visible[ $f['name'] ] ) {
				$values[ $f['key'] ] = ''; // so [key] in a template becomes empty.
				continue;
			}

			$value = $this->validate_field( $f, $msg_required, $msg_invalid, $errors, $pending );

			$values[ $f['key'] ] = $value;
			$rows[]              = array( $f['label'], $value, $f['key'], $f['type'] );
		}

		return array( $errors, $values, $rows, $pending );
	}

	/** One visible field: returns the clean value; problems go to $errors, checked files to $pending. */
	private function validate_field( array $f, $msg_required, $msg_invalid, array &$errors, array &$pending ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field type below.
		$raw   = isset( $_POST[ $f['name'] ] ) ? wp_unslash( $_POST[ $f['name'] ] ) : null;
		$value = '';

		// An image choice behaves like radio buttons, or like checkboxes when several may be picked.
		$kind = $f['type'];
		if ( 'image_choice' === $kind ) {
			$kind = $f['choice_multi'] ? 'checkbox' : 'radio';
		}

		switch ( $kind ) {

			case 'hidden':
				// Never trust a hidden field coming from the browser.
				$value = $f['default'];
				break;

			case 'acceptance':
				$checked = ! empty( $raw ) && ! is_array( $raw );
				if ( $f['required'] && ! $checked ) {
					$errors[ $f['name'] ] = $msg_required;
				}
				$value = $checked ? __( 'Yes', 'elementor-addon' ) : __( 'No', 'elementor-addon' );
				break;

			case 'signature':
				// The pad is sent as a small PNG file; it goes through the same checks as an upload.
				$res = Imagint_Form_Uploads::check( $f, $msg_required );
				if ( '' !== $res['error'] ) {
					$errors[ $f['name'] ] = $res['error'];
					break;
				}
				if ( ! empty( $res['files'] ) ) {
					$res['files'][0]['name'] = sanitize_file_name( 'signature-' . $f['key'] . '.png' );
					$pending[]               = array(
						'field' => $f,
						'files' => $res['files'],
					);
					$value                   = $res['files'][0]['name'];
				}
				break;

			case 'rating':
				$one = is_array( $raw ) ? '' : trim( sanitize_text_field( (string) $raw ) );
				if ( '' === $one ) {
					if ( $f['required'] ) {
						$errors[ $f['name'] ] = $msg_required;
					}
					break;
				}
				if ( ! ctype_digit( $one ) || (int) $one < 1 || (int) $one > (int) $f['stars'] ) {
					$errors[ $f['name'] ] = $msg_invalid;
					break;
				}
				$value = (string) (int) $one;
				break;

			case 'range':
				$one = is_array( $raw ) ? '' : trim( sanitize_text_field( (string) $raw ) );
				if ( '' === $one ) {
					break; // A slider always has a value; nothing came, so nothing is stored.
				}
				if ( ! is_numeric( $one ) || (float) $one < (float) $f['min'] || (float) $one > (float) $f['max'] ) {
					$errors[ $f['name'] ] = $msg_invalid;
					break;
				}
				$value = self::trim_number( (float) $one );
				break;

			case 'time':
				$one = is_array( $raw ) ? '' : trim( sanitize_text_field( (string) $raw ) );
				if ( '' === $one ) {
					if ( $f['required'] ) {
						$errors[ $f['name'] ] = $msg_required;
					}
					break;
				}
				if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $one, $m ) ) {
					$errors[ $f['name'] ] = $msg_invalid;
					break;
				}
				$hhmm = $m[1] . ':' . $m[2];
				$ok   = true;
				if ( '' !== $f['min'] && '' !== $f['max'] && strcmp( $f['min'], $f['max'] ) > 0 ) {
					$ok = strcmp( $hhmm, $f['min'] ) >= 0 || strcmp( $hhmm, $f['max'] ) <= 0; // Overnight window, e.g. 22:00 to 02:00.
				} else {
					$ok = ( '' === $f['min'] || strcmp( $hhmm, $f['min'] ) >= 0 ) && ( '' === $f['max'] || strcmp( $hhmm, $f['max'] ) <= 0 );
				}
				if ( $ok && '' !== $f['step'] && (int) $f['step'] > 0 ) {
					$base = '' !== $f['min'] ? ( (int) substr( $f['min'], 0, 2 ) * 60 + (int) substr( $f['min'], 3, 2 ) ) : 0;
					$mins = (int) $m[1] * 60 + (int) $m[2];
					$ok   = 0 === ( ( $mins - $base + 1440 ) % max( 1, (int) ( (int) $f['step'] / 60 ) ) );
				}
				if ( ! $ok ) {
					$errors[ $f['name'] ] = $msg_invalid;
					break;
				}
				$value = $hhmm;
				break;

			case 'password':
				// No sanitize_text_field(): it would strip characters the visitor chose on purpose.
				$one = is_array( $raw ) ? '' : preg_replace( '/[\x00-\x1F\x7F]/', '', (string) $raw );
				if ( '' === $one ) {
					if ( $f['required'] ) {
						$errors[ $f['name'] ] = $msg_required;
					}
					break;
				}
				$len = self::str_len( $one );
				if ( $len > 200 || ( $f['min_length'] > 0 && $len < $f['min_length'] ) || ( $f['max_length'] > 0 && $len > $f['max_length'] ) ) {
					$errors[ $f['name'] ] = $msg_invalid;
					break;
				}
				if ( $f['pw_confirm'] ) {
					// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared, never output.
					$again = ( isset( $_POST[ $f['name'] . '_confirm' ] ) && ! is_array( $_POST[ $f['name'] . '_confirm' ] ) ) ? preg_replace( '/[\x00-\x1F\x7F]/', '', (string) wp_unslash( $_POST[ $f['name'] . '_confirm' ] ) ) : '';
					if ( ! hash_equals( $one, $again ) ) {
						$errors[ $f['name'] . '_confirm' ] = __( 'The passwords do not match.', 'elementor-addon' );
						$errors[ $f['name'] ]              = __( 'The passwords do not match.', 'elementor-addon' );
						break;
					}
				}
				$value = $f['pw_share'] ? $one : self::PASSWORD_MASK;
				break;

			case 'phone_country':
			case 'country':
				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized on the next line.
				$cc  = ( 'phone_country' === $f['type'] && isset( $_POST[ $f['name'] . '_cc' ] ) && ! is_array( $_POST[ $f['name'] . '_cc' ] ) ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST[ $f['name'] . '_cc' ] ) ) ) : '';
				$one = is_array( $raw ) ? '' : trim( sanitize_text_field( (string) $raw ) );
				if ( 'country' === $f['type'] ) {
					$cc  = strtoupper( $one );
					$one = $cc;
				}
				if ( '' === $one ) {
					if ( $f['required'] ) {
						$errors[ $f['name'] ] = $msg_required;
					}
					break;
				}
				$country = preg_match( '/^[A-Z]{2}$/', $cc ) ? Imagint_Form_Countries::get( $cc ) : null;
				if ( ! $country || ( ! empty( $f['cc_only'] ) && ! in_array( $cc, $f['cc_only'], true ) ) ) {
					$errors[ $f['name'] ] = $msg_invalid;
					break;
				}
				if ( 'country' === $f['type'] ) {
					$value = $country['name'];
					break;
				}
				$phone = preg_match( '/^[\d\s+().\-#*]{3,30}$/', $one ) ? Imagint_Form_Countries::format_phone( $cc, $one ) : '';
				if ( '' === $phone ) {
					$errors[ $f['name'] ] = $msg_invalid;
					break;
				}
				$value = $phone;
				break;

			case 'file':
				$res = Imagint_Form_Uploads::check( $f, $msg_required );
				if ( '' !== $res['error'] ) {
					$errors[ $f['name'] ] = $res['error'];
					break;
				}
				if ( ! empty( $res['files'] ) ) {
					$pending[] = array(
						'field' => $f,
						'files' => $res['files'],
					);
				}
				$value = implode( ', ', wp_list_pluck( $res['files'], 'name' ) );
				break;

			case 'checkbox':
				$allowed = wp_list_pluck( $f['options'], 1 );
				$picked  = array();
				foreach ( (array) $raw as $one ) {
					$one = sanitize_text_field( (string) $one );
					if ( in_array( $one, $allowed, true ) && ! in_array( $one, $picked, true ) ) {
						$picked[] = $one;
					}
				}
				if ( $f['required'] && empty( $picked ) ) {
					$errors[ $f['name'] ] = $msg_required;
				}
				$value = implode( ', ', $picked );
				break;

			case 'select':
			case 'radio':
				$one = is_array( $raw ) ? '' : sanitize_text_field( (string) $raw );
				if ( '' === $one ) {
					if ( $f['required'] ) {
						$errors[ $f['name'] ] = $msg_required;
					}
				} elseif ( ! in_array( $one, wp_list_pluck( $f['options'], 1 ), true ) ) {
					$errors[ $f['name'] ] = $msg_invalid;
				} else {
					$value = $one;
				}
				break;

			default:
				$one = is_array( $raw ) ? '' : (string) $raw;
				$one = 'textarea' === $f['type'] ? sanitize_textarea_field( $one ) : sanitize_text_field( $one );
				$max = 'textarea' === $f['type'] ? 10000 : 500;
				$one = function_exists( 'mb_substr' ) ? mb_substr( $one, 0, $max ) : substr( $one, 0, $max );

				if ( '' === $one ) {
					if ( $f['required'] ) {
						$errors[ $f['name'] ] = $msg_required;
					}
					break;
				}

				if ( 'email' === $f['type'] ) {
					$one = sanitize_email( $one );
					if ( ! is_email( $one ) ) {
						$errors[ $f['name'] ] = $msg_invalid;
						break;
					}
				} elseif ( 'url' === $f['type'] ) {
					if ( ! filter_var( $one, FILTER_VALIDATE_URL ) || ! preg_match( '#^https?://#i', $one ) ) {
						$errors[ $f['name'] ] = $msg_invalid;
						break;
					}
				} elseif ( 'tel' === $f['type'] ) {
					if ( ! preg_match( '/^[\d\s+().\-#*]{5,30}$/', $one ) ) {
						$errors[ $f['name'] ] = $msg_invalid;
						break;
					}
				} elseif ( 'number' === $f['type'] ) {
					if (
						! is_numeric( $one )
						|| ( '' !== $f['min'] && (float) $one < (float) $f['min'] )
						|| ( '' !== $f['max'] && (float) $one > (float) $f['max'] )
					) {
						$errors[ $f['name'] ] = $msg_invalid;
						break;
					}
				} elseif ( 'date' === $f['type'] ) {
					$ok = preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $one, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
					if ( ! $ok ) {
						$errors[ $f['name'] ] = $msg_invalid;
						break;
					}
				}

				$len = self::str_len( $one );
				if ( ( $f['min_length'] > 0 && $len < $f['min_length'] ) || ( $f['max_length'] > 0 && $len > $f['max_length'] ) ) {
					$errors[ $f['name'] ] = $msg_invalid;
					break;
				}

				$value = $one;
				break;
		}

		return $value;
	}

	/** Stops the request when the captcha answer is not accepted. */
	private function check_captcha( $level, array $settings ) {
		/* ---------- Captcha: reCAPTCHA, Turnstile or hCaptcha (after the field checks, so the visitor sees field errors first) ---------- */
		$captcha = isset( $settings['captcha'] ) ? $settings['captcha'] : '';
		if ( Imagint_Form_Captcha::is_provider( $captcha ) && Imagint_Form_Captcha::is_configured( $captcha ) ) {
			$token     = isset( $_POST['captcha_token'] ) ? wp_unslash( $_POST['captcha_token'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sent to the captcha provider as is, never output.
			$min_score = ( isset( $settings['captcha_score'] ) && is_numeric( $settings['captcha_score'] ) ) ? (float) $settings['captcha_score'] : 0.5;

			if ( ! Imagint_Form_Captcha::verify( $captcha, $token, $min_score ) ) {
				$msg_captcha = ! empty( $settings['captcha_message'] ) ? $settings['captcha_message'] : __( 'Please confirm that you are not a robot and try again.', 'elementor-addon' );
				$this->fail( $level, $msg_captcha, 400, array( 'errors' => array( 'captcha' => $msg_captcha ) ) );
			}
		}
	}

	/** Stops the request after too many messages, otherwise counts this one. */
	private function check_rate_limit( $level, $post_id, $widget_id ) {
		/* ---------- rate limit (only valid submissions count) ---------- */
		$ip     = Imagint_Client_IP::get();
		// Older per-form filter, still honoured. New code: `imagint_client_ip`.
		$ip     = (string) apply_filters( 'imagint_form_client_ip', $ip, $post_id, $widget_id );
		$rl_key = 'imagint_form_rl_' . md5( $ip . '|' . $post_id . '|' . $widget_id );
		$count  = (int) get_transient( $rl_key );
		if ( $count >= self::RATE_LIMIT ) {
			$this->fail( $level, __( 'You have sent several messages in a short time. Please wait a few minutes and try again.', 'elementor-addon' ), 429 );
		}
		set_transient( $rl_key, $count + 1, self::RATE_WINDOW );
	}

	/** Notification, auto-reply, extra emails and the saved copy. $n comes from build_notification().
	 *
	 * @return array( mailed, saved, submission ID ). */
	private function deliver( array $settings, array $n, array $values, array $rows, array $stored, $form_name, $post_id, $page_url, $widget_id ) {
		$to         = $n['to'];
		$headers    = $n['headers'];
		$vars       = $n['vars'];
		$from_name  = $n['from_name'];
		$from_email = $n['from_email'];

		$this->mail_errors = array();

		$attach  = ( ! empty( $stored ) && 'yes' === ( isset( $settings['attach_files'] ) ? $settings['attach_files'] : 'yes' ) ) ? wp_list_pluck( $stored, 'abs' ) : array();
		$main_ok = $this->mail_with_fallback( $to, $n['subject'], $n['body'], $headers, $attach, $n['is_html'] );
		$mailed  = $main_ok;
		$saved   = false;

		// Who received the notification (shown as the Receiver column). Only addresses mail was accepted for.
		$receivers = $main_ok ? $to : array();
		$failed_to = $main_ok ? array() : $to;

		$autoreply = '';
		if ( 'yes' === ( isset( $settings['autoreply_enable'] ) ? $settings['autoreply_enable'] : '' ) ) {
			$auto_ok = $this->send_autoreply( $settings, $rows, $vars, $to[0], $from_name, $from_email );
			if ( null !== $auto_ok ) { // null = the form has no email field to answer.
				$autoreply = $auto_ok ? 'sent' : 'failed';
			}
		}

		// More emails: each row has its own recipients, subject and message. A failure here never affects the submission.
		$extra_failed = array();
		$extra_sent   = $this->send_extra_emails( $settings, $vars, $headers, $stored, $receivers, $rows, $form_name, $page_url, $extra_failed );
		if ( $extra_sent ) {
			$mailed = true;
		}
		$mail_info = $this->mail_status( $main_ok, $extra_sent, array_merge( $failed_to, $extra_failed ), $autoreply );

		$submission_id = 0;
		if ( 'yes' === ( isset( $settings['save_submissions'] ) ? $settings['save_submissions'] : 'yes' ) ) {
			$submission_id = $this->save_submission(
				$form_name,
				$post_id,
				$page_url,
				$rows,
				$stored,
				$receivers,
				array(
					'values' => $values,
					'widget' => $widget_id,
					'mail'   => $mail_info,
				)
			);
			$saved = $submission_id > 0;
		}

		return array( $mailed, $saved, $submission_id );
	}

	/** Adds the WhatsApp link to the success answer. */
	private function add_whatsapp( array $ok_payload, array $settings, array $vars ) {
		// WhatsApp: a click-to-chat link with the message already typed (the visitor sends it).
		$wa_url = $this->whatsapp_url( $settings, $vars );
		if ( '' !== $wa_url ) {
			if ( 'auto' === ( isset( $settings['wa_mode'] ) ? $settings['wa_mode'] : 'button' ) ) {
				$ok_payload['redirect'] = $wa_url;
			} else {
				$ok_payload['whatsapp_url']   = $wa_url;
				$ok_payload['whatsapp_label'] = ! empty( $settings['wa_button_text'] ) ? $this->one_line( $settings['wa_button_text'] ) : __( 'Continue on WhatsApp', 'elementor-addon' );
			}
		}

		return $ok_payload;
	}
}
