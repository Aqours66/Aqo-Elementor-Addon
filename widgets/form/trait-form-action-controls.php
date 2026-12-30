<?php
/**
 * Form widget controls: actions, emails, messages and captcha.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

trait Imagint_Form_Action_Controls {

	private function register_action_controls() {
		/* =====================================================
		 * CONTENT: After submit (email, save, webhook)
		 * =================================================== */
		$this->start_controls_section(
			'section_actions',
			array(
				'label' => __( 'Email', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'form_name',
			array(
				'label'       => __( 'Form Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Contact form', 'elementor-addon' ),
				'description' => __( 'Shown in the email and in Form Submissions. Use [form_name] in the templates.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'email_heading',
			array(
				'label'     => __( 'Email', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'email_to',
			array(
				'label'       => __( 'Send To', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_option( 'admin_email' ),
				'description' => __( 'Separate several addresses with commas. Empty = the site admin email.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'email_subject',
			array(
				'label'       => __( 'Subject', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '[form_name] — [site_name]',
				'label_block' => true,
			)
		);

		$this->add_control(
			'email_from_name',
			array(
				'label'       => __( 'From Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_bloginfo( 'name' ),
			)
		);

		$this->add_control(
			'email_from',
			array(
				'label'       => __( 'From Email', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_option( 'admin_email' ),
				'description' => __( 'Use an address on your own domain (e.g. no-reply@yoursite.com) so mail is not marked as spam. The visitor’s address is set as Reply-To automatically.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'email_format',
			array(
				'label'       => __( 'Email Format', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'html',
				'options'     => array(
					'html'  => __( 'Styled (HTML)', 'elementor-addon' ),
					'plain' => __( 'Plain text', 'elementor-addon' ),
				),
				'description' => __( 'Styled: a simple card with the fields in a table. Also used for the Extra Emails and the Auto-reply.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'email_message',
			array(
				'label'       => __( 'Message', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 8,
				'default'     => "[all_fields]\n\n--\n[form_name] / [page_url]\n[date]",
				'description' => __( 'Text only (no HTML). [all_fields] lists every field. Single fields: [key]. Also [form_name], [site_name], [page_url], [date].', 'elementor-addon' ),
			)
		);

		$extra = new Repeater();
		$extra->add_control(
			'enabled',
			array(
				'label'        => __( 'Enabled', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$extra->add_control(
			'to',
			array(
				'label'       => __( 'Send To', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => 'sales@example.com, manager@example.com',
				'description' => __( 'Separate several addresses with commas.', 'elementor-addon' ),
			)
		);
		$extra->add_control(
			'subject',
			array(
				'label'       => __( 'Subject', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => '[form_name] — [site_name]',
			)
		);
		$extra->add_control(
			'message',
			array(
				'label'       => __( 'Message', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 6,
				'default'     => "[all_fields]\n\n--\n[form_name] / [page_url]\n[date]",
			)
		);
		$extra->add_control(
			'attach',
			array(
				'label'        => __( 'Attach Uploaded Files', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'extra_emails_heading',
			array(
				'label'     => __( 'More Emails', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
		)
		);

		$this->add_control(
			'extra_emails',
			array(
				'label'       => __( 'Extra Emails', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $extra->get_controls(),
				'title_field' => '{{{ to || "(no address yet)" }}}',
				'prevent_empty' => false,
				'description' => __( 'Each row sends its own email with its own recipients, subject and message, in addition to the one above (up to 10). Same [key] shortcodes.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'attach_files',
			array(
				'label'        => __( 'Attach Uploaded Files To The Email', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Only matters when the form has a File upload field. Files are kept on the server only if "Save Submissions In WordPress" is on; otherwise they exist just for the email. Mail servers often refuse attachments over 10-20 MB in total.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_autoreply',
			array(
				'label' => __( 'Auto-reply', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'autoreply_heading',
			array(
				'label'     => __( 'Auto-reply To Visitor', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'autoreply_enable',
			array(
				'label'        => __( 'Send A Confirmation Email', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Sent to the first Email field in the form, from the From address above. Replies go to the Send To address.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'autoreply_subject',
			array(
				'label'       => __( 'Auto-reply Subject', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'We received your message', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'autoreply_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'autoreply_message',
			array(
				'label'       => __( 'Auto-reply Message', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 7,
				'default'     => __( "Hi [name],\n\nThank you for contacting us. We have received your message and will get back to you soon.\n\n[form_name] / [site_name]", 'elementor-addon' ),
				'description' => __( 'Plain text. Same [key] shortcodes as above. Only put visitor-typed fields in it that you are happy to send back to them, and avoid long free-text ones like [message].', 'elementor-addon' ),
				'condition'   => array( 'autoreply_enable' => 'yes' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_data',
			array(
				'label' => __( 'Save & Send Data', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'save_submissions',
			array(
				'label'        => __( 'Save Submissions In WordPress', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Keeps a copy under "Form Submissions" in the admin menu (administrators only), so a message is never lost if an email does not arrive. It stores what visitors type: mention it in your privacy policy.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'webhook_url',
			array(
				'label'       => __( 'Webhook URL', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://hooks.example.com/…',
				'description' => __( 'Optional. Paste the address from the app that should receive each submission, for example a Zapier or Make webhook URL. Leave it empty if you do not use one. If sending fails, the plugin tries again later, but only when "Save Submissions In WordPress" is on.', 'elementor-addon' ),
			)
		);

		$hook = new Repeater();
		$hook->add_control(
			'enabled',
			array(
				'label'        => __( 'Enabled', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$hook->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'e.g. CRM', 'elementor-addon' ),
				'description' => __( 'Only for you, to tell the rows apart.', 'elementor-addon' ),
			)
		);
		$hook->add_control(
			'url',
			array(
				'label'       => __( 'Webhook URL', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => 'https://hooks.example.com/…',
			)
		);
		$hook->add_control(
			'format',
			array(
				'label'   => __( 'Format', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'json',
				'options' => array(
					'json' => __( 'JSON (form, page, submitted_at, fields{})', 'elementor-addon' ),
					'flat' => __( 'Flat JSON (every field at the top level)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'extra_webhooks',
			array(
				'label'         => __( 'More Webhooks', 'elementor-addon' ),
				'type'          => Controls_Manager::REPEATER,
				'fields'        => $hook->get_controls(),
				'title_field'   => '{{{ name || url || "(empty)" }}}',
				'prevent_empty' => false,
				'description'   => __( 'Optional. Every submission is posted to each enabled row as well as to the Webhook URL above (up to 10).', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'gsheets_heading',
			array(
				'label'     => __( 'Google Sheets', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'gsheets_enable',
			array(
				'label'        => __( 'Add Each Submission To A Google Sheet', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'gsheets_url',
			array(
				'label'       => __( 'Apps Script Web App URL', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => 'https://script.google.com/macros/s/…/exec',
				'condition'   => array( 'gsheets_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'gsheets_token',
			array(
				'label'       => __( 'Secret Token (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'If you set the same value as TOKEN in the script, the script rejects posts that do not carry it.', 'elementor-addon' ),
				'condition'   => array( 'gsheets_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'gsheets_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => self::gsheets_help_html(),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'gsheets_enable' => 'yes' ),
			)
		);

		$this->register_native_actions();

		$this->end_controls_section();

		$this->start_controls_section(
			'section_wa',
			array(
				'label' => __( 'WhatsApp & Redirect', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'wa_heading',
			array(
				'label'     => __( 'WhatsApp', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'wa_enable',
			array(
				'label'        => __( 'Offer A WhatsApp Chat After Sending', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Opens a WhatsApp chat with your number and the message already typed. The visitor taps Send themselves, so nothing is sent without them.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'wa_number',
			array(
				'label'       => __( 'WhatsApp Number', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '60123456789',
				'description' => __( 'With the country code, digits only (no + or spaces). Example for Malaysia: 60123456789.', 'elementor-addon' ),
				'condition'   => array( 'wa_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'wa_message',
			array(
				'label'       => __( 'WhatsApp Message', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'default'     => "Hi, I just sent the form [form_name].\n\n[all_fields]",
				'description' => __( 'Same [key] shortcodes as the email. Long messages are cut at 1,500 characters.', 'elementor-addon' ),
				'condition'   => array( 'wa_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'wa_mode',
			array(
				'label'     => __( 'How To Show It', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'button',
				'options'   => array(
					'button' => __( 'A button under the success message', 'elementor-addon' ),
					'auto'   => __( 'Open WhatsApp straight away (replaces the redirect)', 'elementor-addon' ),
				),
				'condition' => array( 'wa_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'wa_button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Continue on WhatsApp', 'elementor-addon' ),
				'condition' => array(
					'wa_enable' => 'yes',
					'wa_mode'   => 'button',
				),
			)
		);

		$this->add_control(
			'redirect_url',
			array(
				'label'       => __( 'Redirect After Success', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-site.com/thank-you',
				'description' => __( 'Optional. Empty = show the success message under the form. Ignored when WhatsApp is set to open straight away.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Messages
		 * =================================================== */
		$this->start_controls_section(
			'section_messages',
			array(
				'label' => __( 'Messages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'success_message',
			array(
				'label'   => __( 'Success', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Thank you! Your message has been sent.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'hide_on_success',
			array(
				'label'        => __( 'Hide Form After Success', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Off = the form stays and is cleared. On = only the success message is left, which stops accidental double sends.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'error_message',
			array(
				'label'   => __( 'Error', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Sorry, your message could not be sent. Please try again later.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'required_message',
			array(
				'label'   => __( 'Required Field', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'This field is required.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'invalid_message',
			array(
				'label'   => __( 'Invalid Value', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Please check this field.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Spam protection
		 * =================================================== */
		$this->start_controls_section(
			'section_captcha',
			array(
				'label' => __( 'Spam Protection', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'captcha',
			array(
				'label'       => __( 'Captcha', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''          => __( 'Off', 'elementor-addon' ),
					'v2'        => __( 'Google reCAPTCHA v2 — "I\'m not a robot" checkbox', 'elementor-addon' ),
					'v3'        => __( 'Google reCAPTCHA v3 — invisible, score based', 'elementor-addon' ),
					'turnstile' => __( 'Cloudflare Turnstile', 'elementor-addon' ),
					'hcaptcha'  => __( 'hCaptcha', 'elementor-addon' ),
				),
				'description' => __( 'Add the keys for the one you pick in Imagint Addons > Settings first. The hidden trap field, minimum fill-in time and rate limit stay on either way.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'captcha_theme',
			array(
				'label'     => __( 'Theme', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'light',
				'options'   => array(
					'light' => __( 'Light', 'elementor-addon' ),
					'dark'  => __( 'Dark', 'elementor-addon' ),
				),
				'condition' => array( 'captcha' => array( 'v2', 'hcaptcha' ) ),
			)
		);

		$this->add_control(
			'captcha_size',
			array(
				'label'     => __( 'Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'normal',
				'options'   => array(
					'normal'  => __( 'Normal', 'elementor-addon' ),
					'compact' => __( 'Compact', 'elementor-addon' ),
				),
				'condition' => array( 'captcha' => array( 'v2', 'hcaptcha' ) ),
			)
		);

		$this->add_control(
			'captcha_theme_ts',
			array(
				'label'     => __( 'Theme', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'auto',
				'options'   => array(
					'auto'  => __( 'Auto (follows the visitor\'s device)', 'elementor-addon' ),
					'light' => __( 'Light', 'elementor-addon' ),
					'dark'  => __( 'Dark', 'elementor-addon' ),
				),
				'condition' => array( 'captcha' => 'turnstile' ),
			)
		);

		$this->add_control(
			'captcha_size_ts',
			array(
				'label'       => __( 'Size', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'normal',
				'options'     => array(
					'normal'   => __( 'Normal (300 px)', 'elementor-addon' ),
					'flexible' => __( 'Flexible (fills the width)', 'elementor-addon' ),
					'compact'  => __( 'Compact (150 px)', 'elementor-addon' ),
				),
				'description' => __( 'In Cloudflare\'s "Managed" mode the box may stay empty for most visitors. The widget type (Managed, Non-interactive or Invisible) is chosen in your Cloudflare dashboard.', 'elementor-addon' ),
				'condition'   => array( 'captcha' => 'turnstile' ),
			)
		);

		$this->add_control(
			'captcha_score',
			array(
				'label'       => __( 'Minimum Score', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0.1,
				'max'         => 0.9,
				'step'        => 0.1,
				'default'     => 0.5,
				'description' => __( '0.1 = very likely a bot, 0.9 = very likely human. Visitors below this score are refused. 0.5 is Google\'s default.', 'elementor-addon' ),
				'condition'   => array( 'captcha' => 'v3' ),
			)
		);

		$this->add_control(
			'captcha_message',
			array(
				'label'     => __( 'Failed Check Message', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Please confirm that you are not a robot and try again.', 'elementor-addon' ),
				'condition' => array( 'captcha!' => '' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Controls for the ready-made actions: Telegram, Mailchimp and Brevo.
	 * They sit in the same section as the webhooks and are delivered the same way
	 * (see Imagint_Form_Handler::webhook_targets()).
	 */
	private function register_native_actions() {
		$key_help = __( 'Field ID of the form field, as used in the email template (for example: email).', 'elementor-addon' );

		/* ---------- Telegram ---------- */
		$this->add_control( 'tg_heading', array( 'label' => __( 'Telegram', 'elementor-addon' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'tg_enable', array( 'label' => __( 'Send Each Submission To Telegram', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => '' ) );
		$this->add_control(
			'tg_token',
			array(
				'label'       => __( 'Bot Token', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => '123456789:AA…',
				'description' => __( 'Create a bot with @BotFather and paste the token it gives you. Add the bot to your chat or group first.', 'elementor-addon' ),
				'condition'   => array( 'tg_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'tg_chat_id',
			array(
				'label'       => __( 'Chat ID', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '-1001234567890',
				'description' => __( 'The number of your chat or group, or @channelname for a public channel.', 'elementor-addon' ),
				'condition'   => array( 'tg_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'tg_message',
			array(
				'label'       => __( 'Message (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'placeholder' => "New message from [form_name]\n\n[all_fields]",
				'description' => __( 'Plain text. You can use [all_fields], [form_name], [page_url] and any field as [field_id]. Left empty, the default above is sent.', 'elementor-addon' ),
				'condition'   => array( 'tg_enable' => 'yes' ),
			)
		);

		/* ---------- Mailchimp ---------- */
		$this->add_control( 'mc_heading', array( 'label' => __( 'Mailchimp', 'elementor-addon' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'mc_enable', array( 'label' => __( 'Add Subscribers To Mailchimp', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => '' ) );
		$this->add_control(
			'mc_api_key',
			array(
				'label'       => __( 'API Key', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => 'Paste your Mailchimp API keygit add -A',
				'description' => __( 'Mailchimp: Profile > Extras > API keys.', 'elementor-addon' ),
				'condition'   => array( 'mc_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'mc_list_id',
			array(
				'label'       => __( 'Audience ID', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Mailchimp: Audience > Settings > Audience name and defaults.', 'elementor-addon' ),
				'condition'   => array( 'mc_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'mc_status',
			array(
				'label'     => __( 'New Contacts Are', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'subscribed',
				'options'   => array(
					'subscribed' => __( 'Subscribed straight away', 'elementor-addon' ),
					'pending'    => __( 'Pending (Mailchimp sends a confirmation email)', 'elementor-addon' ),
				),
				'condition' => array( 'mc_enable' => 'yes' ),
			)
		);
		$this->add_control( 'mc_email_field', array( 'label' => __( 'Email Field ID', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'description' => $key_help . ' ' . __( 'Empty = the first email address found.', 'elementor-addon' ), 'condition' => array( 'mc_enable' => 'yes' ) ) );
		$this->add_control( 'mc_fname_field', array( 'label' => __( 'First Name Field ID', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'mc_enable' => 'yes' ) ) );
		$this->add_control( 'mc_lname_field', array( 'label' => __( 'Last Name Field ID', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'mc_enable' => 'yes' ) ) );
		$this->add_control(
			'mc_consent_field',
			array(
				'label'       => __( 'Only If This Checkbox Is Ticked', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Field ID of an Acceptance field. Visitors who leave it unticked are not added. Recommended, so people opt in.', 'elementor-addon' ),
				'condition'   => array( 'mc_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'mc_tags',
			array(
				'label'       => __( 'Tags (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Comma separated, for example: website, newsletter.', 'elementor-addon' ),
				'condition'   => array( 'mc_enable' => 'yes' ),
			)
		);

		/* ---------- Brevo ---------- */
		$this->add_control( 'bv_heading', array( 'label' => __( 'Brevo', 'elementor-addon' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'bv_enable', array( 'label' => __( 'Add Contacts To Brevo', 'elementor-addon' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => '' ) );
		$this->add_control(
			'bv_api_key',
			array(
				'label'       => __( 'API Key (v3)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => 'xkeysib-…',
				'description' => __( 'Brevo: your name > SMTP & API > API Keys.', 'elementor-addon' ),
				'condition'   => array( 'bv_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'bv_list_ids',
			array(
				'label'       => __( 'List ID(s)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '2, 7',
				'description' => __( 'Numbers from Brevo: Contacts > Lists. Comma separated. Existing contacts are updated and added to these lists.', 'elementor-addon' ),
				'condition'   => array( 'bv_enable' => 'yes' ),
			)
		);
		$this->add_control( 'bv_email_field', array( 'label' => __( 'Email Field ID', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'description' => $key_help . ' ' . __( 'Empty = the first email address found.', 'elementor-addon' ), 'condition' => array( 'bv_enable' => 'yes' ) ) );
		$this->add_control( 'bv_fname_field', array( 'label' => __( 'First Name Field ID', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'bv_enable' => 'yes' ) ) );
		$this->add_control( 'bv_lname_field', array( 'label' => __( 'Last Name Field ID', 'elementor-addon' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'bv_enable' => 'yes' ) ) );
		$this->add_control(
			'bv_consent_field',
			array(
				'label'       => __( 'Only If This Checkbox Is Ticked', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Field ID of an Acceptance field. Visitors who leave it unticked are not added.', 'elementor-addon' ),
				'condition'   => array( 'bv_enable' => 'yes' ),
			)
		);
	}

	/**
	 * Setup help shown under the Google Sheets controls (editor panel only).
	 *
	 * @return string
	 */
	private static function gsheets_help_html() {
		$script = "const TOKEN = ''; // optional: same as Secret Token in the widget\n"
			. "function doPost(e) {\n"
			. "  const data = JSON.parse(e.postData.contents);\n"
			. "  if (TOKEN && data.token !== TOKEN) return ContentService.createTextOutput('forbidden');\n"
			. "  delete data.token;\n"
			. "  const sheet = SpreadsheetApp.getActiveSpreadsheet().getSheets()[0];\n"
			. "  const cols = Math.max(sheet.getLastColumn(), 1);\n"
			. "  const headers = sheet.getRange(1, 1, 1, cols).getValues()[0].filter(String);\n"
			. "  Object.keys(data).forEach(function (k) { if (headers.indexOf(k) < 0) headers.push(k); });\n"
			. "  sheet.getRange(1, 1, 1, headers.length).setValues([headers]);\n"
			. "  sheet.appendRow(headers.map(function (h) {\n"
			. "    const v = data[h] === undefined ? '' : String(data[h]);\n"
			. '    return v.replace(/^([=+\-@])/, "\'$1");' . "\n"
			. "  }));\n"
			. "  return ContentService.createTextOutput('ok');\n"
			. "}";

		return '<details><summary style="cursor:pointer;font-weight:600">' . esc_html__( 'How to set it up', 'elementor-addon' ) . '</summary>'
			. '<ol style="margin:8px 0 0 16px;line-height:1.5">'
			. '<li>' . esc_html__( 'Create a Google Sheet. Open Extensions → Apps Script.', 'elementor-addon' ) . '</li>'
			. '<li>' . esc_html__( 'Replace the code with the script below and save.', 'elementor-addon' ) . '</li>'
			. '<li>' . esc_html__( 'Deploy → New deployment → type Web app. Execute as: Me. Who has access: Anyone.', 'elementor-addon' ) . '</li>'
			. '<li>' . esc_html__( 'Copy the Web app URL (ends with /exec) into the field above.', 'elementor-addon' ) . '</li>'
			. '</ol>'
			. '<pre style="margin:8px 0 0;padding:8px;white-space:pre-wrap;word-break:break-all;font-size:11px;user-select:all;background:rgba(127,127,127,.15)">' . esc_html( $script ) . '</pre>'
			. '<p style="margin:8px 0 0">' . esc_html__( 'The first row of the sheet becomes the column names (new fields add new columns). Values that start with = + - or @ get a leading apostrophe so they cannot run as formulas. After you change the script, deploy a new version.', 'elementor-addon' ) . '</p>'
			. '</details>';
	}
}
