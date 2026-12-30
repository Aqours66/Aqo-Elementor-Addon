<?php
/**
 * Form handler: webhooks, ready-made integrations, retries and WhatsApp.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Form_Actions_Trait {

	/* =====================================================
	 * Webhooks: signed, tracked, retried
	 * =================================================== */

	/**
	 * The key that signs every webhook request. A site owner can pin it in wp-config.php with
	 * define( 'IMAGINT_FORM_WEBHOOK_SECRET', '...' ); otherwise one is created on first use.
	 */
	public static function webhook_secret() {
		if ( defined( 'IMAGINT_FORM_WEBHOOK_SECRET' ) && '' !== (string) IMAGINT_FORM_WEBHOOK_SECRET ) {
			return (string) IMAGINT_FORM_WEBHOOK_SECRET;
		}
		$secret = get_option( self::OPTION_SECRET, '' );
		if ( ! is_string( $secret ) || strlen( $secret ) < 32 ) {
			$secret = wp_generate_password( 48, false, false );
			update_option( self::OPTION_SECRET, $secret, false );
		}
		return $secret;
	}

	/**
	 * Every webhook this form sends to: key => { label, url, format, token, sheets }.
	 * Keys are stable ("main", "extra_3", "gsheets") so a retry can find the same target again.
	 */
	private function webhook_targets( array $settings ) {
		$targets = array();

		$add = function ( $key, $label, $raw_url, $format, $token = '', $sheets = false ) use ( &$targets ) {
			$url = esc_url_raw( (string) $raw_url );
			if ( ! $url || ! wp_http_validate_url( $url ) ) {
				return;
			}
			$host = wp_parse_url( $url, PHP_URL_HOST );
			$targets[ $key ] = array(
				'label'  => '' !== trim( (string) $label ) ? $this->one_line( $label ) : (string) $host,
				'url'    => $url,
				'format' => $format,
				'token'  => $token,
				'sheets' => $sheets,
			);
		};

		if ( ! empty( $settings['webhook_url'] ) ) {
			$add( 'main', '', $settings['webhook_url'], 'json' );
		}

		if ( ! empty( $settings['extra_webhooks'] ) && is_array( $settings['extra_webhooks'] ) ) {
			$n = 0;
			foreach ( $settings['extra_webhooks'] as $row ) {
				if ( ++$n > self::MAX_ROWS ) {
					break;
				}
				if ( ! is_array( $row ) || 'yes' !== ( isset( $row['enabled'] ) ? $row['enabled'] : '' ) || empty( $row['url'] ) ) {
					continue;
				}
				$add( 'extra_' . $n, isset( $row['name'] ) ? $row['name'] : '', $row['url'], ( isset( $row['format'] ) && 'flat' === $row['format'] ) ? 'flat' : 'json' );
			}
		}

		// Google Sheets goes through an Apps Script web app: flat JSON, one key per column.
		// The token stays in the JSON body: Apps Script cannot read request headers.
		if ( 'yes' === ( isset( $settings['gsheets_enable'] ) ? $settings['gsheets_enable'] : '' ) && ! empty( $settings['gsheets_url'] ) ) {
			$host = wp_parse_url( esc_url_raw( (string) $settings['gsheets_url'] ), PHP_URL_HOST );
			if ( in_array( $host, array( 'script.google.com', 'script.googleusercontent.com' ), true ) ) {
				$add( 'gsheets', __( 'Google Sheets', 'elementor-addon' ), $settings['gsheets_url'], 'flat', isset( $settings['gsheets_token'] ) ? trim( (string) $settings['gsheets_token'] ) : '', true );
			}
		}

		// Ready-made actions (Telegram, Mailchimp, Brevo). They are delivered, retried and shown
		// in the Delivery box exactly like webhooks, but talk to each service own API.
		$yes = function ( $key ) use ( $settings ) {
			return 'yes' === ( isset( $settings[ $key ] ) ? $settings[ $key ] : '' );
		};
		$val = function ( $key ) use ( $settings ) {
			return isset( $settings[ $key ] ) ? trim( (string) $settings[ $key ] ) : '';
		};

		if ( $yes( 'tg_enable' ) && '' !== $val( 'tg_token' ) && '' !== $val( 'tg_chat_id' ) && preg_match( '/^\d{5,}:[A-Za-z0-9_-]{20,}$/', $val( 'tg_token' ) ) ) {
			$targets['telegram'] = array(
				'label'  => __( 'Telegram', 'elementor-addon' ),
				'url'    => 'https://api.telegram.org/bot' . $val( 'tg_token' ) . '/sendMessage',
				'ident'  => $val( 'tg_chat_id' ) . '|' . $val( 'tg_message' ),
				'format' => 'native',
				'token'  => '',
				'sheets' => false,
				'kind'   => 'telegram',
				'cfg'    => array(
					'chat_id' => $val( 'tg_chat_id' ),
					'message' => isset( $settings['tg_message'] ) ? (string) $settings['tg_message'] : '',
				),
			);
		}

		$mail_cfg = function ( $prefix ) use ( $val ) {
			return array(
				'email_field' => sanitize_key( $val( $prefix . '_email_field' ) ),
				'fname_field' => sanitize_key( $val( $prefix . '_fname_field' ) ),
				'lname_field' => sanitize_key( $val( $prefix . '_lname_field' ) ),
				'consent'     => sanitize_key( $val( $prefix . '_consent_field' ) ),
			);
		};

		// Mailchimp key looks like "0123456789abcdef-us21": the part after the dash is the data centre.
		if ( $yes( 'mc_enable' ) && preg_match( '/^[0-9a-f]{20,}-([a-z]{2,3}\d{1,2})$/i', $val( 'mc_api_key' ), $m ) && preg_match( '/^[0-9a-z]{4,20}$/i', $val( 'mc_list_id' ) ) ) {
			$cfg           = $mail_cfg( 'mc' );
			$cfg['key']    = $val( 'mc_api_key' );
			$cfg['list']   = $val( 'mc_list_id' );
			$cfg['status'] = ( 'pending' === $val( 'mc_status' ) ) ? 'pending' : 'subscribed';
			$cfg['tags']   = array_values( array_filter( array_map( 'trim', explode( ',', sanitize_text_field( $val( 'mc_tags' ) ) ) ) ) );
			$targets['mailchimp'] = array(
				'label'  => __( 'Mailchimp', 'elementor-addon' ),
				'url'    => 'https://' . strtolower( $m[1] ) . '.api.mailchimp.com/3.0/lists/' . $cfg['list'] . '/members/',
				'ident'  => $cfg['list'] . '|' . $cfg['status'] . '|' . implode( ',', $cfg['tags'] ),
				'format' => 'native',
				'token'  => '',
				'sheets' => false,
				'kind'   => 'mailchimp',
				'cfg'    => $cfg,
			);
		}

		if ( $yes( 'bv_enable' ) && preg_match( '/^[A-Za-z0-9_-]{20,}$/', $val( 'bv_api_key' ) ) ) {
			$ids = array_values( array_unique( array_filter( array_map( 'absint', preg_split( '/[\s,]+/', $val( 'bv_list_ids' ), -1, PREG_SPLIT_NO_EMPTY ) ) ) ) );
			if ( ! empty( $ids ) ) {
				$cfg                = $mail_cfg( 'bv' );
				$cfg['key']         = $val( 'bv_api_key' );
				$cfg['lists']       = array_slice( $ids, 0, 20 );
				$targets['brevo']   = array(
					'label'  => __( 'Brevo', 'elementor-addon' ),
					'url'    => 'https://api.brevo.com/v3/contacts',
					'ident'  => implode( ',', $cfg['lists'] ),
					'format' => 'native',
					'token'  => '',
					'sheets' => false,
					'kind'   => 'brevo',
					'cfg'    => $cfg,
				);
			}
		}

		return $targets;
	}

	/**
	 * One signed POST. Headers:
	 *   X-Imagint-Event      form.submitted
	 *   X-Imagint-Delivery   id that stays the same on every retry (use it to ignore duplicates)
	 *   X-Imagint-Timestamp  unix time of this attempt
	 *   X-Imagint-Signature  sha256=HMAC-SHA256( timestamp + "." + raw body, secret )
	 *
	 * @return array { ok: bool, code: int, error: string }
	 */
	private function deliver_webhook( array $t, $form_name, $page_url, array $values, $when, $delivery_id ) {
		if ( ! empty( $t['kind'] ) ) {
			return $this->deliver_native( $t, $form_name, $page_url, $values );
		}

		if ( 'flat' === $t['format'] ) {
			$payload = array(
				'submitted_at' => $when,
				'form'         => $form_name,
				'page'         => $page_url,
			);
			foreach ( $values as $key => $val ) {
				$payload[ isset( $payload[ $key ] ) ? 'field_' . $key : $key ] = $val;
			}
			if ( '' !== $t['token'] ) {
				$payload['token'] = $t['token'];
			}
		} else {
			$payload = array(
				'form'         => $form_name,
				'page'         => $page_url,
				'submitted_at' => $when,
				'fields'       => $values,
			);
		}

		$body = wp_json_encode( $payload );
		$ts   = (string) time();

		$response = wp_safe_remote_post(
			$t['url'],
			array(
				'timeout'     => self::WEBHOOK_TIMEOUT,
				// Apps Script answers a POST with a redirect once the script has run: do not chase it.
				'redirection' => $t['sheets'] ? 0 : 3,
				'headers'     => array(
					'Content-Type'        => 'application/json',
					'X-Imagint-Event'     => 'form.submitted',
					'X-Imagint-Delivery'  => $delivery_id,
					'X-Imagint-Timestamp' => $ts,
					'X-Imagint-Signature' => 'sha256=' . hash_hmac( 'sha256', $ts . '.' . $body, self::webhook_secret() ),
				),
				'body'        => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'    => false,
				'code'  => 0,
				'error' => self::cut( $response->get_error_message(), 300 ),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$ok   = ( $code >= 200 && $code < 300 ) || ( $t['sheets'] && $code >= 300 && $code < 400 );

		return array(
			'ok'    => $ok,
			'code'  => $code,
			/* translators: %d: HTTP status code */
			'error' => $ok ? '' : sprintf( __( 'The server answered HTTP %d.', 'elementor-addon' ), $code ),
		);
	}

	/** Stable id of a target: changes when its address or its list / chat changes (used to stop stale retries). */
	private static function target_hash( array $t ) {
		return md5( $t['url'] . ( isset( $t['ident'] ) ? '|' . $t['ident'] : '' ) );
	}

	/** The subscriber address: the chosen field, or else the first value that is an email address. */
	private static function pick_email( array $values, $field ) {
		if ( '' !== $field && isset( $values[ $field ] ) && is_email( trim( (string) $values[ $field ] ) ) ) {
			return trim( (string) $values[ $field ] );
		}
		if ( '' !== $field ) {
			return '';
		}
		foreach ( $values as $v ) {
			if ( is_scalar( $v ) && is_email( trim( (string) $v ) ) ) {
				return trim( (string) $v );
			}
		}
		return '';
	}

	/** Result array for a failed API call. 4xx answers (except 408 / 429) will not change on a retry, so they are final. */
	private static function api_result( $response, array $ok_codes, $detail_keys ) {
		if ( is_wp_error( $response ) ) {
			return array( 'ok' => false, 'code' => 0, 'error' => self::cut( $response->get_error_message(), 300 ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( in_array( $code, $ok_codes, true ) ) {
			return array( 'ok' => true, 'code' => $code, 'error' => '' );
		}
		$json   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$detail = '';
		if ( is_array( $json ) ) {
			foreach ( (array) $detail_keys as $k ) {
				if ( ! empty( $json[ $k ] ) && is_string( $json[ $k ] ) ) {
					$detail = $json[ $k ];
					break;
				}
			}
		}
		/* translators: %d: HTTP status code */
		$msg = sprintf( __( 'The server answered HTTP %d.', 'elementor-addon' ), $code );
		return array(
			'ok'    => false,
			'code'  => $code,
			'error' => self::cut( '' !== $detail ? $msg . ' ' . $detail : $msg, 300 ),
			'final' => ( $code >= 400 && $code < 500 && ! in_array( $code, array( 408, 429 ), true ) ),
		);
	}

	/** Telegram, Mailchimp and Brevo. Secrets are never put in an error message or a log. */
	private function deliver_native( array $t, $form_name, $page_url, array $values ) {
		$cfg  = isset( $t['cfg'] ) && is_array( $t['cfg'] ) ? $t['cfg'] : array();
		$kind = $t['kind'];

		if ( 'telegram' === $kind ) {
			$lines = array();
			foreach ( $values as $key => $val ) {
				if ( '' !== (string) $val ) {
					$lines[] = ucfirst( str_replace( '_', ' ', (string) $key ) ) . ': ' . $val;
				}
			}
			$vars = array(
				'[all_fields]' => implode( "\n", $lines ),
				'[form_name]'  => $form_name,
				'[page_url]'   => $page_url,
			);
			foreach ( $values as $key => $val ) {
				$vars[ '[' . $key . ']' ] = (string) $val;
			}
			$tpl  = '' !== trim( (string) $cfg['message'] ) ? (string) $cfg['message'] : "New message from [form_name]\n\n[all_fields]\n\n[page_url]";
			$text = trim( strtr( $tpl, $vars ) );
			$text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 4000 ) : substr( $text, 0, 4000 );

			$response = wp_safe_remote_post(
				$t['url'],
				array(
					'timeout' => self::WEBHOOK_TIMEOUT,
					'headers' => array( 'Content-Type' => 'application/json' ),
					'body'    => wp_json_encode(
						array(
							'chat_id'                  => $cfg['chat_id'],
							'text'                     => $text,
							'disable_web_page_preview' => true,
						)
					),
				)
			);
			return self::api_result( $response, array( 200 ), array( 'description' ) );
		}

		// Mailing lists: only people who ticked the consent field (when one is chosen) are sent.
		if ( '' !== $cfg['consent'] && empty( $values[ $cfg['consent'] ] ) ) {
			return array( 'ok' => true, 'code' => 0, 'error' => '' );
		}
		$email = self::pick_email( $values, $cfg['email_field'] );
		if ( '' === $email ) {
			return array(
				'ok'    => false,
				'code'  => 0,
				'error' => __( 'No valid email address was found in this submission.', 'elementor-addon' ),
				'final' => true,
			);
		}
		$first = ( '' !== $cfg['fname_field'] && isset( $values[ $cfg['fname_field'] ] ) ) ? (string) $values[ $cfg['fname_field'] ] : '';
		$last  = ( '' !== $cfg['lname_field'] && isset( $values[ $cfg['lname_field'] ] ) ) ? (string) $values[ $cfg['lname_field'] ] : '';

		if ( 'mailchimp' === $kind ) {
			$hash   = md5( strtolower( $email ) );
			$auth   = array(
				'Authorization' => 'Basic ' . base64_encode( 'imagint:' . $cfg['key'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				'Content-Type'  => 'application/json',
			);
			$member = array(
				'email_address' => $email,
				'status_if_new' => $cfg['status'], // An existing member keeps their current status.
			);
			$merge  = array_filter( array( 'FNAME' => $first, 'LNAME' => $last ), 'strlen' );
			if ( $merge ) {
				$member['merge_fields'] = $merge;
			}
			$res = self::api_result(
				wp_safe_remote_request(
					$t['url'] . $hash,
					array(
						'method'  => 'PUT',
						'timeout' => self::WEBHOOK_TIMEOUT,
						'headers' => $auth,
						'body'    => wp_json_encode( $member ),
					)
				),
				array( 200 ),
				array( 'detail', 'title' )
			);
			if ( $res['ok'] && ! empty( $cfg['tags'] ) ) {
				$tags = array();
				foreach ( $cfg['tags'] as $tag ) {
					$tags[] = array( 'name' => $tag, 'status' => 'active' );
				}
				$res = self::api_result(
					wp_safe_remote_post(
						$t['url'] . $hash . '/tags',
						array(
							'timeout' => self::WEBHOOK_TIMEOUT,
							'headers' => $auth,
							'body'    => wp_json_encode( array( 'tags' => $tags ) ),
						)
					),
					array( 204, 200 ),
					array( 'detail', 'title' )
				);
			}
			return $res;
		}

		// Brevo: creates the contact, or updates it when the address is already there.
		$attrs = array_filter( array( 'FIRSTNAME' => $first, 'LASTNAME' => $last ), 'strlen' );
		$body  = array(
			'email'         => $email,
			'listIds'       => $cfg['lists'],
			'updateEnabled' => true,
		);
		if ( $attrs ) {
			$body['attributes'] = $attrs;
		}
		return self::api_result(
			wp_safe_remote_post(
				$t['url'],
				array(
					'timeout' => self::WEBHOOK_TIMEOUT,
					'headers' => array(
						'api-key'      => $cfg['key'],
						'accept'       => 'application/json',
						'Content-Type' => 'application/json',
					),
					'body'    => wp_json_encode( $body ),
				)
			),
			array( 200, 201, 204 ),
			array( 'message' )
		);
	}

	/**
	 * Send the submission to every target once, remember how each went, and queue a retry for each failure.
	 * Retries need the stored submission (the data is read from it), so a form that does not save
	 * submissions gets one attempt only.
	 *
	 * @return bool True when at least one target accepted the message.
	 */
	private function run_webhooks( array $settings, $submission_id, $form_name, $page_url, array $values ) {
		$targets = $this->webhook_targets( $settings );
		if ( empty( $targets ) ) {
			return false;
		}

		$any    = false;
		$status = array();
		$when   = gmdate( 'c' );

		foreach ( $targets as $key => $t ) {
			$id  = wp_generate_uuid4();
			$res = $this->deliver_webhook( $t, $form_name, $page_url, $values, $when, $id );

			$entry = array(
				'label'    => $t['label'],
				'h'        => self::target_hash( $t ),
				'id'       => $id,
				'when'     => $when,
				'attempts' => 1,
				'code'     => $res['code'],
				'error'    => $res['error'],
				'time'     => time(),
				'status'   => $res['ok'] ? 'ok' : 'retry',
			);

			if ( $res['ok'] ) {
				$any = true;
			} elseif ( $submission_id && empty( $res['final'] ) ) {
				wp_schedule_single_event( time() + self::RETRY_DELAYS[0], self::HOOK_RETRY, array( (int) $submission_id, (string) $key ) );
			} else {
				$entry['status'] = 'failed'; // Nothing stored to retry from, or a retry cannot help.
				error_log( 'Imagint form: webhook "' . $t['label'] . '" failed (' . $res['error'] . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}

			$status[ $key ] = $entry;
		}

		if ( $submission_id ) {
			update_post_meta( $submission_id, self::META_HOOKS, wp_slash( $status ) );
			self::refresh_problem( $submission_id );
		}

		return $any;
	}

	/**
	 * Cron callback (and the "Retry webhooks" button): send one failed webhook again.
	 * Waits 1 min, 5 min, then 30 min between tries; after that it is marked failed.
	 *
	 * @param int    $submission_id Stored submission.
	 * @param string $key           Target key ("main", "extra_2", "gsheets").
	 * @param bool   $manual        True from the admin button: starts a fresh set of tries.
	 */
	public function retry_webhook( $submission_id, $key, $manual = false ) {
		$submission_id = (int) $submission_id;
		$key           = (string) $key;

		if ( self::CPT !== get_post_type( $submission_id ) ) {
			return;
		}
		$hooks = get_post_meta( $submission_id, self::META_HOOKS, true );
		if ( ! is_array( $hooks ) || empty( $hooks[ $key ] ) || ! is_array( $hooks[ $key ] ) ) {
			return;
		}

		$e = $hooks[ $key ];
		if ( ! $manual && ( empty( $e['status'] ) || 'retry' !== $e['status'] ) ) {
			return; // Already delivered, or given up.
		}
		if ( $manual ) {
			wp_clear_scheduled_hook( self::HOOK_RETRY, array( $submission_id, $key ) );
			$e['attempts'] = 0;
		}

		$settings = $this->form_settings( (int) get_post_meta( $submission_id, '_imagint_form_page', true ), (string) get_post_meta( $submission_id, self::META_WIDGET, true ) );
		$targets  = is_array( $settings ) ? $this->webhook_targets( $settings ) : array();

		if ( ! isset( $targets[ $key ] ) || empty( $e['h'] ) || self::target_hash( $targets[ $key ] ) !== $e['h'] ) {
			$e['status'] = 'failed';
			$e['error']  = __( 'The webhook was changed or removed after this message was sent, so it was not sent again.', 'elementor-addon' );
		} else {
			$values = get_post_meta( $submission_id, self::META_VALUES, true );
			$res    = $this->deliver_webhook(
				$targets[ $key ],
				(string) get_post_meta( $submission_id, '_imagint_form_name', true ),
				(string) get_post_meta( $submission_id, '_imagint_form_url', true ),
				is_array( $values ) ? $values : array(),
				isset( $e['when'] ) ? (string) $e['when'] : gmdate( 'c' ),
				isset( $e['id'] ) ? (string) $e['id'] : wp_generate_uuid4()
			);

			$e['attempts'] = (int) ( isset( $e['attempts'] ) ? $e['attempts'] : 0 ) + 1;
			$e['code']     = $res['code'];
			$e['error']    = $res['error'];
			$e['time']     = time();

			if ( $res['ok'] ) {
				$e['status'] = 'ok';
			} elseif ( $e['attempts'] <= count( self::RETRY_DELAYS ) && empty( $res['final'] ) ) {
				$e['status'] = 'retry';
				wp_schedule_single_event( time() + self::RETRY_DELAYS[ $e['attempts'] - 1 ], self::HOOK_RETRY, array( $submission_id, $key ) );
			} else {
				$e['status'] = 'failed';
			}
		}

		$hooks[ $key ] = $e;
		update_post_meta( $submission_id, self::META_HOOKS, wp_slash( $hooks ) );
		self::refresh_problem( $submission_id );
	}

	/** Keeps the "delivery problem" flag (used by the list filter) in step with the stored results. */
	public static function refresh_problem( $submission_id ) {
		$problem = false;

		$mail = get_post_meta( $submission_id, self::META_MAIL, true );
		if ( is_array( $mail ) && isset( $mail['status'] ) && in_array( $mail['status'], array( 'failed', 'partial' ), true ) ) {
			$problem = true;
		}

		$hooks = get_post_meta( $submission_id, self::META_HOOKS, true );
		if ( is_array( $hooks ) ) {
			foreach ( $hooks as $e ) {
				if ( is_array( $e ) && isset( $e['status'] ) && 'failed' === $e['status'] ) {
					$problem = true;
				}
			}
		}

		if ( $problem ) {
			update_post_meta( $submission_id, self::META_PROBLEM, '1' );
		} else {
			delete_post_meta( $submission_id, self::META_PROBLEM );
		}
	}

	/**
	 * The saved settings of one form widget, read from the Elementor data; null if the page or widget is gone.
	 * Used by retries and by "Resend email", which run outside the visitor's request.
	 */
	private function form_settings( $post_id, $widget_id ) {
		if ( ! $post_id || '' === $widget_id || ! class_exists( '\Elementor\Plugin' ) || ! class_exists( '\Elementor\Widget_Base' ) ) {
			return null;
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document ) {
			return null;
		}

		$data = $this->find_element( (array) $document->get_elements_data(), $widget_id );
		if ( ! $data || ( $data['elType'] ?? '' ) !== 'widget' || ( $data['widgetType'] ?? '' ) !== 'imagint_form' ) {
			return null;
		}

		require_once ELEMENTOR_ADDON_PATH . 'includes/class-base-widget.php';
		require_once ELEMENTOR_ADDON_PATH . 'widgets/form-widget.php';

		try {
			$widget = new Elementor_Form_Widget( $data, array() );
			return $widget->get_settings_for_display();
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/**
	 * https://wa.me/<number>?text=<message>, or '' when WhatsApp is off or the number is not usable.
	 */
	private function whatsapp_url( array $settings, array $vars ) {
		if ( 'yes' !== ( isset( $settings['wa_enable'] ) ? $settings['wa_enable'] : '' ) ) {
			return '';
		}

		$number = preg_replace( '/\D+/', '', isset( $settings['wa_number'] ) ? (string) $settings['wa_number'] : '' );
		if ( strlen( $number ) < 8 || strlen( $number ) > 15 ) {
			return '';
		}

		$tpl  = ! empty( $settings['wa_message'] ) ? $settings['wa_message'] : "[all_fields]";
		$text = trim( strtr( $tpl, $vars ) );
		if ( function_exists( 'mb_substr' ) ) {
			$text = mb_substr( $text, 0, 1500 );
		} else {
			$text = substr( $text, 0, 1500 );
		}

		return 'https://wa.me/' . $number . ( '' !== $text ? '?text=' . rawurlencode( $text ) : '' );
	}
}
