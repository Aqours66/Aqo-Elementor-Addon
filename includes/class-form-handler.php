<?php
/**
 * Form Handler
 *
 * Receives submissions from the Form widget.
 *
 * The browser only sends WHICH form it is (page ID + widget ID) and the field
 * values. Recipients, subject, messages, the list of fields and their rules are
 * always read from the saved Elementor data on the server, never from the
 * request, so a visitor can't redirect the email or add fields.
 *
 * Like the Loop Grid endpoint it uses no nonce, so it keeps working on cached
 * pages. Spam is handled by a hidden honeypot field, a minimum fill-in time and
 * a per-visitor rate limit.
 *
 * Submissions can also be stored (Form Submissions in the admin menu, admins
 * only) so a message is never lost if the email doesn't arrive.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ELEMENTOR_ADDON_PATH . 'includes/form/class-form-uploads.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/form/class-form-captcha.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/form/class-form-countries.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/form/trait-form-fields.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/form/trait-form-mail.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/form/trait-form-actions.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/form/trait-form-storage.php';
require_once ELEMENTOR_ADDON_PATH . 'includes/form/trait-form-submit.php';

class Imagint_Form_Handler {

	use Imagint_Form_Fields_Trait;
	use Imagint_Form_Mail_Trait;
	use Imagint_Form_Actions_Trait;
	use Imagint_Form_Storage_Trait;
	use Imagint_Form_Submit_Trait;

	const ACTION = 'imagint_form_submit';
	const CPT    = 'imagint_submission';

	/** Valid submissions one visitor may send to one form in the window below. */
	const RATE_LIMIT  = 5;
	const RATE_WINDOW = 600; // seconds.

	/** A real person needs longer than this to fill in a form. */
	const MIN_SECONDS = 2;

	/** Post meta kept on every stored submission (delivery tracking). */
	const META_MAIL    = '_imagint_form_mail';   // Result of the notification emails.
	const META_HOOKS   = '_imagint_form_hooks';  // Result of every webhook / Google Sheets target.
	const META_VALUES  = '_imagint_form_values'; // key => value, so a webhook can be re-sent.
	const META_WIDGET  = '_imagint_form_widget'; // Widget id, so the form's settings can be found again.
	const META_PROBLEM = '_imagint_form_problem'; // '1' when an email or webhook finally failed (list filter).

	/** Cron event that re-sends a failed webhook. */
	const HOOK_RETRY = 'imagint_form_webhook_retry';

	/** Seconds to wait before retry 1, 2 and 3 (after the first attempt fails). */
	const RETRY_DELAYS = array( 60, 300, 1800 );

	/** Seconds one webhook request may take. */
	const WEBHOOK_TIMEOUT = 4;

	/** Option holding the key that signs webhook requests. */
	const OPTION_SECRET = 'imagint_form_webhook_secret';

	public function init() {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( $this, 'handle' ) );

		add_action( 'init', array( $this, 'register_post_type' ) );

		// Editor-only helper: the conditional-logic "Field" box becomes a dropdown of the form's fields.
		add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'enqueue_editor_script' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'enqueue_editor_style' ) );

		// Delivery tracking: webhook retries and the admin buttons on a submission.
		add_action( self::HOOK_RETRY, array( $this, 'retry_webhook' ), 10, 2 );
		add_action( 'admin_post_imagint_form_resend', array( $this, 'handle_resend_mail' ) );
		add_action( 'admin_post_imagint_form_retry_hooks', array( $this, 'handle_retry_hooks' ) );
		add_action( 'admin_post_imagint_form_regen_secret', array( $this, 'handle_regen_secret' ) );

		Imagint_Form_Uploads::init();

		// The submissions list, the submission screen and the CSV export only exist in wp-admin,
		// so visitors' page views do not load (or parse) them.
		if ( is_admin() ) {
			require_once ELEMENTOR_ADDON_PATH . 'includes/form/class-form-export.php';
			require_once ELEMENTOR_ADDON_PATH . 'includes/form/class-form-admin.php';
			( new Imagint_Form_Export() )->init();
			( new Imagint_Form_Admin() )->init(); // list columns, submission screen, masthead and styling
		}
	}

	/**
	 * Elementor editor only: tidies the Form widget's settings panel (spacing,
	 * group headings, field cards). Styles are scoped to this widget's control ids.
	 */
	public static function enqueue_editor_style() {
		wp_enqueue_style(
			'imagint-form-editor',
			Assets_Loader::url( 'assets/form/form-editor.css' ),
			array(),
			Assets_Loader::version( 'assets/form/form-editor.css' )
		);
	}

	public static function enqueue_editor_script() {
		wp_enqueue_script(
			'imagint-form-editor',
			Assets_Loader::url( 'assets/form/form-editor.js' ),
			array( 'elementor-editor' ),
			Assets_Loader::version( 'assets/form/form-editor.js' ),
			true
		);
		wp_localize_script(
			'imagint-form-editor',
			'ImagintFormEditor',
			array(
				'choose'  => __( '— Choose a field —', 'elementor-addon' ),
				'missing' => __( '(not found)', 'elementor-addon' ),
			)
		);
	}

	/** What a masked password looks like in emails, saved entries and webhooks. */
	const PASSWORD_MASK = '********';

	/** How many conditional-logic rules one field can have. */
	const MAX_RULES = 5;

	private function fail( $level, $message, $status = 400, $extra = array() ) {
		$this->clean_output( $level );
		wp_send_json_error( array_merge( array( 'message' => $message ), $extra ), $status );
	}

	private function done( $level, $data ) {
		$this->clean_output( $level );
		wp_send_json_success( $data );
	}

	/**
	 * Same JSON answer as done(), but the script keeps running afterwards (the caller must exit).
	 * On PHP-FPM the visitor gets the answer at once; elsewhere it still works, just without the speed-up.
	 */
	private function done_early( $level, $data ) {
		$this->clean_output( $level );
		ignore_user_abort( true );

		if ( ! headers_sent() ) {
			status_header( 200 );
			header( 'Content-Type: application/json; charset=' . get_option( 'blog_charset' ) );
			nocache_headers();
		}

		echo wp_json_encode( array( 'success' => true, 'data' => $data ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON.

		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} else {
			flush();
		}
	}

	private function find_element( array $elements, $id ) {
		foreach ( $elements as $element ) {
			if ( isset( $element['id'] ) && (string) $element['id'] === (string) $id ) {
				return $element;
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$found = $this->find_element( $element['elements'], $id );
				if ( $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/** One line, no line breaks: protects email headers from injection. */
	private function one_line( $text ) {
		return trim( preg_replace( '/[\r\n\t]+/', ' ', wp_strip_all_tags( (string) $text ) ) );
	}

	/* =====================================================
	 * The submit request
	 * =================================================== */

	public function handle() {
		$level = ob_get_level();
		ob_start();

		// A body bigger than post_max_size reaches PHP with no fields at all.
		if ( empty( $_POST ) && ! empty( $_SERVER['CONTENT_LENGTH'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$this->fail( $level, __( 'The files you chose are too large to send. Please choose smaller files.', 'elementor-addon' ), 413 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form endpoint, see the class comment.
		$post_id   = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		$widget_id = isset( $_POST['widget_id'] ) ? sanitize_key( wp_unslash( $_POST['widget_id'] ) ) : '';
		$ts        = isset( $_POST['ts'] ) ? absint( wp_unslash( $_POST['ts'] ) ) : 0;
		$honeypot  = isset( $_POST['imagint_hp'] ) ? trim( (string) wp_unslash( $_POST['imagint_hp'] ) ) : '';
		// phpcs:enable

		$settings = $this->form_settings_from_request( $level, $post_id, $widget_id );

		$msg_success  = ! empty( $settings['success_message'] ) ? $settings['success_message'] : __( 'Thank you! Your message has been sent.', 'elementor-addon' );
		$msg_error    = ! empty( $settings['error_message'] ) ? $settings['error_message'] : __( 'Sorry, your message could not be sent. Please try again later.', 'elementor-addon' );
		$msg_required = ! empty( $settings['required_message'] ) ? $settings['required_message'] : __( 'This field is required.', 'elementor-addon' );
		$msg_invalid  = ! empty( $settings['invalid_message'] ) ? $settings['invalid_message'] : __( 'Please check this field.', 'elementor-addon' );

		$redirect = '';
		if ( ! empty( $settings['redirect_url']['url'] ) ) {
			$redirect = esc_url_raw( $settings['redirect_url']['url'] );
		}
		$ok_payload = array(
			'message'   => $msg_success,
			'redirect'  => $redirect,
			'hide_form' => 'yes' === ( isset( $settings['hide_on_success'] ) ? $settings['hide_on_success'] : '' ),
		);

		// Bots: a filled honeypot gets a normal-looking "success" and nothing is sent.
		if ( '' !== $honeypot ) {
			$this->done( $level, $ok_payload );
		}

		// Submitted faster than a person could type, or without the page's timestamp.
		if ( ! $ts || ( time() - $ts ) < self::MIN_SECONDS ) {
			$this->fail( $level, $msg_error, 400 );
		}

		/* ---------- validate every field ---------- */
		$fields = self::normalize_fields( isset( $settings['fields'] ) ? $settings['fields'] : array() );
		if ( empty( $fields ) ) {
			$this->fail( $level, $msg_error, 500 );
		}

		list( $errors, $values, $rows, $pending ) = $this->validate_fields( $fields, $msg_required, $msg_invalid );

		if ( ! empty( $errors ) ) {
			$this->fail( $level, __( 'Please correct the highlighted fields.', 'elementor-addon' ), 422, array( 'errors' => $errors ) );
		}

		// Captcha comes after the field checks, so the visitor sees field errors first. Only valid submissions count towards the limit.
		$this->check_captcha( $level, $settings );
		$this->check_rate_limit( $level, $post_id, $widget_id );

		/* ---------- keep the uploaded files ---------- */
		$stored = array();
		if ( ! empty( $pending ) ) {
			$stored = Imagint_Form_Uploads::store( $pending );
			if ( false === $stored ) {
				$this->fail( $level, $msg_error, 500 );
			}
		}

		/* ---------- build the message ---------- */
		$form_name = ! empty( $settings['form_name'] ) ? $this->one_line( $settings['form_name'] ) : __( 'Contact form', 'elementor-addon' );
		$page_url  = get_permalink( $post_id );
		$page_url  = $page_url ? $page_url : home_url( '/' );

		$n = $this->build_notification( $settings, $rows, $values, $form_name, $page_url, time() );

		/* ---------- do the work: email, save, webhook ---------- */
		list( $mailed, $saved, $submission_id ) = $this->deliver( $settings, $n, $values, $rows, $stored, $form_name, $post_id, $page_url, $widget_id );

		$ok_payload = $this->add_whatsapp( $ok_payload, $settings, $n['vars'] );

		/**
		 * Fires after a valid submission was processed.
		 *
		 * @param array $values   Field key => value.
		 * @param array $settings The widget settings.
		 * @param int   $post_id  The page / template that holds the form.
		 */
		do_action( 'imagint_form_submitted', $values, $settings, $post_id );

		// Files are only kept when the submission is saved in WordPress; otherwise they were just for the email.
		if ( ! empty( $stored ) && ! $saved ) {
			Imagint_Form_Uploads::delete( $stored );
		}

		// Email or a stored copy already means the message is safe: answer the visitor now and
		// send the webhooks afterwards, so a slow webhook never makes the visitor wait.
		$safe = $mailed || $saved;
		if ( $safe ) {
			$this->done_early( $level, $ok_payload );
		}

		$hooked = $this->run_webhooks( $settings, $submission_id, $form_name, $page_url, $values );

		if ( $safe ) {
			exit; // The response was already sent.
		}

		// Only a webhook could have taken the message: it has to have worked.
		if ( ! $hooked ) {
			$this->fail( $level, $msg_error, 500 );
		}

		$this->done( $level, $ok_payload );
	}

	/** Remembers the last wp_mail() failure so it can be logged. */
	private $last_mail_error = '';

	/** Errors of every email that finally failed during this request (shown on the submission). */
	private $mail_errors = array();

	/* =====================================================
	 * Extra emails, webhooks, Google Sheets, WhatsApp
	 * =================================================== */

	const MAX_ROWS = 10;

}
