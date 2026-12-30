<?php
/**
 * Form widget controls: fields, button and multi-step.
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

trait Imagint_Form_Field_Controls {

	private function register_field_controls() {
		/* =====================================================
		 * CONTENT: Fields
		 * =================================================== */
		$this->start_controls_section(
			'section_fields',
			array(
				'label' => __( 'Fields', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'field_type',
			array(
				'label'   => __( 'Type', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array_merge( Imagint_Form_Handler::field_types(), array( 'step' => __( 'Step Break (starts a new step)', 'elementor-addon' ) ) ),
			)
		);

		$repeater->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'condition'   => array( 'field_type!' => array( 'hidden', 'acceptance', 'step' ) ),
			)
		);

		$repeater->add_control(
			'step_title',
			array(
				'label'       => __( 'Step Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'description' => __( 'Every field below this row, up to the next Step Break, is on this step. Turn on Multi-Step Form in the Multi-Step section.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'step' ),
			)
		);

		$repeater->add_control(
			'step_description',
			array(
				'label'       => __( 'Step Description', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'description' => __( 'Optional short text under the step title.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'step' ),
			)
		);

		$repeater->add_control(
			'acceptance_text',
			array(
				'label'       => __( 'Checkbox Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => __( 'I agree to the privacy policy.', 'elementor-addon' ),
				'description' => __( 'Links are allowed, e.g. &lt;a href="/privacy"&gt;privacy policy&lt;/a&gt;.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'acceptance' ),
			)
		);

		$repeater->add_control(
			'field_key',
			array(
				'label'       => __( 'Field Key', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'email',
				'description' => __( 'Lowercase letters, numbers and underscores. Use it in the email as [key]. Empty = made from the label.', 'elementor-addon' ),
				'condition'   => array( 'field_type!' => 'step' ),
			)
		);

		$repeater->add_control(
			'grp_hints',
			array(
				'label'     => __( 'Text & hints', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'field_type!' => array( 'hidden', 'step', 'acceptance' ) ),
			)
		);

		$repeater->add_control(
			'placeholder',
			array(
				'label'     => __( 'Placeholder', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'field_type' => array( 'text', 'email', 'tel', 'url', 'number', 'textarea', 'select', 'password', 'phone_country', 'country' ) ),
			)
		);

		$repeater->add_control(
			'help_text',
			array(
				'label'       => __( 'Help Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'description' => __( 'Small hint shown under the field. Basic links, bold and italic are allowed.', 'elementor-addon' ),
				'condition'   => array( 'field_type!' => array( 'hidden', 'step' ) ),
			)
		);

		$repeater->add_control(
			'grp_options',
			array(
				'label'     => __( 'Field settings', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'field_type' => array( 'select', 'radio', 'checkbox', 'file', 'rating', 'range', 'time', 'password', 'signature', 'image_choice', 'phone_country', 'country', 'textarea', 'number' ) ),
			)
		);

		$repeater->add_control(
			'options',
			array(
				'label'       => __( 'Options', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'default'     => "Option 1\nOption 2\nOption 3",
				'description' => __( 'One per line. To show one text and send another, write Label|value.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => array( 'select', 'radio', 'checkbox' ) ),
			)
		);

		$repeater->add_control(
			'default_value',
			array(
				'label'       => __( 'Default Value', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Hidden fields send this value (e.g. the campaign name).', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'field_type' => array( 'text', 'email', 'tel', 'url', 'number', 'textarea', 'hidden', 'date', 'range', 'time' ) ),
			)
		);

		$repeater->add_control(
			'file_exts',
			array(
				'label'       => __( 'Allowed File Types', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => Imagint_Form_Uploads::default_extensions(),
				'label_block' => true,
				'description' => __( 'File extensions separated by commas. Only types WordPress itself allows can be uploaded; scripts and HTML are always refused.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'file' ),
			)
		);

		$repeater->add_control(
			'file_max_mb',
			array(
				'label'       => __( 'Max File Size (MB)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 100,
				'default'     => 5,
				'description' => __( 'Per file. The server\'s own upload limit still applies if it is lower.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'file' ),
			)
		);

		$repeater->add_control(
			'file_multiple',
			array(
				'label'        => __( 'Allow Several Files', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'field_type' => 'file' ),
			)
		);

		$repeater->add_control(
			'file_max_files',
			array(
				'label'     => __( 'Max Number Of Files', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'max'       => 10,
				'default'   => 3,
				'condition' => array(
					'field_type'    => 'file',
					'file_multiple' => 'yes',
				),
			)
		);

		$repeater->add_control(
			'inline_options',
			array(
				'label'        => __( 'Show Options In A Row', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'field_type' => array( 'radio', 'checkbox' ) ),
			)
		);

		$repeater->add_control(
			'rows',
			array(
				'label'     => __( 'Rows', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'max'       => 20,
				'default'   => 5,
				'condition' => array( 'field_type' => 'textarea' ),
			)
		);

		/* ---------- Rating ---------- */
		$repeater->add_control(
			'rating_max',
			array(
				'label'     => __( 'Number Of Stars', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 3,
				'max'       => 10,
				'default'   => 5,
				'condition' => array( 'field_type' => 'rating' ),
			)
		);

		$repeater->add_control(
			'rating_icon',
			array(
				'label'     => __( 'Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'star',
				'options'   => array(
					'star'  => __( 'Star', 'elementor-addon' ),
					'heart' => __( 'Heart', 'elementor-addon' ),
				),
				'condition' => array( 'field_type' => 'rating' ),
			)
		);

		/* ---------- Range slider ---------- */
		$repeater->add_control(
			'range_step',
			array(
				'label'       => __( 'Step', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0.01,
				'step'        => 0.01,
				'default'     => 1,
				'description' => __( 'Minimum and Maximum Value are below. Empty = 0 to 100. The Default Value is where the handle starts.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'range' ),
			)
		);

		$repeater->add_control(
			'range_unit',
			array(
				'label'       => __( 'Unit', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '%, km, RM',
				'description' => __( 'Shown after the number next to the slider. It is not part of the value that is sent.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'range' ),
			)
		);

		/* ---------- Time ---------- */
		$repeater->add_control(
			'time_min',
			array(
				'label'       => __( 'Earliest Time', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '09:00',
				'description' => __( '24-hour HH:MM. If the earliest time is later than the latest, the window runs overnight (22:00 to 02:00).', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'time' ),
			)
		);

		$repeater->add_control(
			'time_max',
			array(
				'label'       => __( 'Latest Time', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '18:00',
				'condition'   => array( 'field_type' => 'time' ),
			)
		);

		$repeater->add_control(
			'time_step',
			array(
				'label'     => __( 'Allowed Minutes', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '0',
				'options'   => array(
					'0'  => __( 'Any minute', 'elementor-addon' ),
					'5'  => __( 'Every 5 minutes', 'elementor-addon' ),
					'10' => __( 'Every 10 minutes', 'elementor-addon' ),
					'15' => __( 'Every 15 minutes', 'elementor-addon' ),
					'30' => __( 'Every 30 minutes', 'elementor-addon' ),
					'60' => __( 'Full hours only', 'elementor-addon' ),
				),
				'condition' => array( 'field_type' => 'time' ),
			)
		);

		/* ---------- Password ---------- */
		$repeater->add_control(
			'password_confirm',
			array(
				'label'        => __( 'Ask To Repeat The Password', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'field_type' => 'password' ),
			)
		);

		$repeater->add_control(
			'password_share',
			array(
				'label'        => __( 'Send The Real Password', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Off: emails, saved entries and webhooks show ******** instead. On: the real password is emailed in plain text and stored in the database. Only turn it on if you really need it, and prefer a webhook to your own server.', 'elementor-addon' ),
				'condition'    => array( 'field_type' => 'password' ),
			)
		);

		/* ---------- Signature ---------- */
		$repeater->add_control(
			'sign_height',
			array(
				'label'       => __( 'Pad Height (px)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 100,
				'max'         => 500,
				'default'     => 180,
				'description' => __( 'The signature is sent as a PNG picture. It is saved with the entry and attached to the email (when attachments are on).', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'signature' ),
			)
		);

		/* ---------- Image choice ---------- */
		$repeater->add_control(
			'image_choices',
			array(
				'label'     => __( 'Pictures', 'elementor-addon' ),
				'type'      => Controls_Manager::GALLERY,
				'default'   => array(),
				'condition' => array( 'field_type' => 'image_choice' ),
			)
		);

		$repeater->add_control(
			'choice_labels',
			array(
				'label'       => __( 'Labels', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'description' => __( 'One per line, in the same order as the pictures. A label is what the visitor sees and what you receive. Empty line = the picture\'s caption, then its title.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => 'image_choice' ),
			)
		);

		$repeater->add_control(
			'choice_multiple',
			array(
				'label'        => __( 'Allow Several Choices', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'field_type' => 'image_choice' ),
			)
		);

		$repeater->add_control(
			'choice_cols',
			array(
				'label'     => __( 'Columns', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 6,
				'default'   => 3,
				'condition' => array( 'field_type' => 'image_choice' ),
			)
		);

		$repeater->add_control(
			'choice_show_labels',
			array(
				'label'        => __( 'Show Labels Under Pictures', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'field_type' => 'image_choice' ),
			)
		);

		/* ---------- Country / phone with flag ---------- */
		$repeater->add_control(
			'country_default',
			array(
				'label'       => __( 'Starting Country', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array_merge( array( 'auto' => __( 'Automatic (country of the site language)', 'elementor-addon' ) ), Imagint_Form_Countries::options() ),
				'description' => __( 'For a Country field, Automatic starts empty.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => array( 'phone_country', 'country' ) ),
			)
		);

		$repeater->add_control(
			'country_pref',
			array(
				'label'       => __( 'Countries At The Top', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'MY, SG, ID',
				'description' => __( 'Two-letter country codes separated by commas. They are listed first.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => array( 'phone_country', 'country' ) ),
			)
		);

		$repeater->add_control(
			'country_only',
			array(
				'label'       => __( 'Only These Countries', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'MY, SG',
				'description' => __( 'Empty = every country. Anything else is refused on the server too.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => array( 'phone_country', 'country' ) ),
			)
		);

		$repeater->add_control(
			'grp_validation',
			array(
				'label'     => __( 'Validation', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'field_type' => array( 'number', 'range', 'text', 'email', 'tel', 'url', 'textarea', 'password' ) ),
			)
		);

		$repeater->add_control(
			'num_min',
			array(
				'label'     => __( 'Minimum Value', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'condition' => array( 'field_type' => array( 'number', 'range' ) ),
			)
		);

		$repeater->add_control(
			'num_max',
			array(
				'label'     => __( 'Maximum Value', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'condition' => array( 'field_type' => array( 'number', 'range' ) ),
			)
		);

		$repeater->add_control(
			'min_length',
			array(
				'label'       => __( 'Minimum Characters', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( 'Empty = no minimum.', 'elementor-addon' ),
				'condition'   => array( 'field_type' => array( 'text', 'email', 'tel', 'url', 'textarea', 'password' ) ),
			)
		);

		$repeater->add_control(
			'max_length',
			array(
				'label'       => __( 'Maximum Characters', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( 'Empty = default limit (500, or 10,000 for a textarea).', 'elementor-addon' ),
				'condition'   => array( 'field_type' => array( 'text', 'email', 'tel', 'url', 'textarea', 'password' ) ),
			)
		);

		$repeater->add_control(
			'grp_display',
			array(
				'label'     => __( 'Behaviour & layout', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'field_type!' => array( 'hidden', 'step' ) ),
			)
		);

		$repeater->add_control(
			'required',
			array(
				'label'        => __( 'Required', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'field_type!' => array( 'hidden', 'step' ) ),
			)
		);

		$repeater->add_control(
			'field_width',
			array(
				'label'     => __( 'Column Width', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '100',
				'options'   => array(
					'100' => '100%',
					'75'  => '75%',
					'66'  => '66%',
					'50'  => '50%',
					'33'  => '33%',
					'25'  => '25%',
				),
				'condition' => array( 'field_type!' => array( 'hidden', 'step' ) ),
			)
		);

		/* ---- Conditional logic (show / hide this field depending on other fields) ---- */
		$repeater->add_control(
			'cond_heading',
			array(
				'label'     => __( 'Conditional Logic', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'field_type!' => array( 'hidden', 'step' ) ),
			)
		);

		$repeater->add_control(
			'cond_enable',
			array(
				'label'        => __( 'Use Conditional Logic', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Show or hide this field depending on what the visitor entered in other fields. Hidden fields are not checked, not saved and not emailed.', 'elementor-addon' ),
				'condition'    => array( 'field_type!' => array( 'hidden', 'step' ) ),
			)
		);

		$repeater->add_control(
			'cond_action',
			array(
				'label'     => __( 'Action', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'show',
				'options'   => array(
					'show' => __( 'Show this field if…', 'elementor-addon' ),
					'hide' => __( 'Hide this field if…', 'elementor-addon' ),
				),
				'condition' => array(
					'field_type!' => array( 'hidden', 'step' ),
					'cond_enable' => 'yes',
				),
			)
		);

		$repeater->add_control(
			'cond_match',
			array(
				'label'     => __( 'When', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'all',
				'options'   => array(
					'all' => __( 'All rules match', 'elementor-addon' ),
					'any' => __( 'Any rule matches', 'elementor-addon' ),
				),
				'condition' => array(
					'field_type!'  => array( 'hidden', 'step' ),
					'cond_enable'  => 'yes',
					'cond_field_1!' => '',
				),
			)
		);

		for ( $n = 1; $n <= Imagint_Form_Handler::MAX_RULES; $n++ ) {
			// A rule appears once the one before it names a field.
			$show_when = array(
				'field_type!' => array( 'hidden', 'step' ),
				'cond_enable' => 'yes',
			);
			if ( $n > 1 ) {
				$show_when[ 'cond_field_' . ( $n - 1 ) . '!' ] = '';
			}

			$repeater->add_control(
				'cond_field_' . $n,
				array(
					/* translators: %d: rule number */
					'label'       => sprintf( __( 'Rule %d: Field', 'elementor-addon' ), $n ),
					'type'        => Controls_Manager::TEXT, // Shown as a dropdown of this form's fields by assets/form/form-editor.js; stays a text box if that script does not run.
					'placeholder' => 'country',
					'label_block' => true,
					'classes'     => 'imagint-cond-field',
					'separator'   => $n > 1 ? 'before' : 'default',
					'description' => 1 === $n ? __( 'Choose which other field this rule looks at. The name in brackets is its Field Key, which you can set on that field.', 'elementor-addon' ) : '',
					'condition'   => $show_when,
				)
			);

			$rule_on = array_merge( $show_when, array( 'cond_field_' . $n . '!' => '' ) );

			$repeater->add_control(
				'cond_op_' . $n,
				array(
					'label'     => __( 'Operator', 'elementor-addon' ),
					'type'      => Controls_Manager::SELECT,
					'default'   => 'eq',
					'options'   => Imagint_Form_Handler::condition_operators(),
					'condition' => $rule_on,
				)
			);

			$repeater->add_control(
				'cond_value_' . $n,
				array(
					'label'       => __( 'Value', 'elementor-addon' ),
					'type'        => Controls_Manager::TEXT,
					'label_block' => true,
					'description' => 1 === $n ? __( 'For a dropdown, radio or checkbox list use the option value (the part after | if you wrote Label|value). For a single checkbox use "is not empty" to mean ticked. Not case sensitive.', 'elementor-addon' ) : '',
					'condition'   => array_merge( $rule_on, array( 'cond_op_' . $n . '!' => array( 'empty', 'nempty' ) ) ),
				)
			);
		}

		$this->add_control(
			'fields',
			array(
				'label'       => __( 'Form Fields', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'field_type'  => 'text',
						'label'       => __( 'Name', 'elementor-addon' ),
						'field_key'   => 'name',
						'placeholder' => __( 'Your name', 'elementor-addon' ),
						'required'    => 'yes',
						'field_width' => '50',
					),
					array(
						'field_type'  => 'email',
						'label'       => __( 'Email', 'elementor-addon' ),
						'field_key'   => 'email',
						'placeholder' => __( 'you@example.com', 'elementor-addon' ),
						'required'    => 'yes',
						'field_width' => '50',
					),
					array(
						'field_type'  => 'textarea',
						'label'       => __( 'Message', 'elementor-addon' ),
						'field_key'   => 'message',
						'placeholder' => __( 'How can we help?', 'elementor-addon' ),
						'required'    => 'yes',
						'field_width' => '100',
					),
				),
				'title_field' => '{{{ "step" === field_type ? ( "— " + ( step_title || "Step" ) + " —" ) : ( label || field_type ) + ( "yes" === required ? " *" : "" ) }}}',
			)
		);

		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show Labels', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Off = labels stay for screen readers only. Use placeholders then.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'required_mark',
			array(
				'label'        => __( 'Mark Required Fields With *', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'show_labels' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Button
		 * =================================================== */
		$this->start_controls_section(
			'section_button',
			array(
				'label' => __( 'Submit Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Text', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Send Message', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'button_loading_text',
			array(
				'label'   => __( 'Text While Sending', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Sending…', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'button_icon',
			array(
				'label' => __( 'Icon', 'elementor-addon' ),
				'type'  => Controls_Manager::ICONS,
			)
		);

		$this->add_control(
			'button_icon_position',
			array(
				'label'     => __( 'Icon Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'before',
				'options'   => array(
					'before' => __( 'Before text', 'elementor-addon' ),
					'after'  => __( 'After text', 'elementor-addon' ),
				),
				'condition' => array( 'button_icon[value]!' => '' ),
			)
		);

		$this->add_responsive_control(
			'button_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'flex-start',
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-form__actions' => 'justify-content: {{VALUE}};',
				),
				'condition' => array( 'button_full!' => 'yes' ),
			)
		);

		$this->add_control(
			'button_full',
			array(
				'label'        => __( 'Full Width', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'selectors'    => array(
					'{{WRAPPER}} .imagint-form__submit' => 'width: 100%;',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Multi-step
		 * =================================================== */
		$this->start_controls_section(
			'section_multistep',
			array(
				'label' => __( 'Multi-Step', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'ms_enable',
			array(
				'label'        => __( 'Multi-Step Form', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Split the form into steps. In the Fields list, add a field of type "Step Break" where each new step should start (fields above the first break form step 1). Needs at least two steps with fields. Each step is checked before the visitor can go on.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'ms_progress',
			array(
				'label'     => __( 'Progress', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'bar',
				'options'   => array(
					'bar'   => __( 'Progress bar', 'elementor-addon' ),
					'steps' => __( 'Numbered steps', 'elementor-addon' ),
					'none'  => __( 'None', 'elementor-addon' ),
				),
				'condition' => array( 'ms_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'ms_percent',
			array(
				'label'        => __( 'Show Percentage', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array(
					'ms_enable'   => 'yes',
					'ms_progress' => 'bar',
				),
			)
		);

		$this->add_control(
			'ms_count',
			array(
				'label'        => __( 'Show Step Counter', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'ms_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'ms_count_format',
			array(
				'label'       => __( 'Counter Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Step {current} of {total}', 'elementor-addon' ),
				'description' => __( 'Use {current} and {total}.', 'elementor-addon' ),
				'condition'   => array(
					'ms_enable' => 'yes',
					'ms_count'  => 'yes',
				),
			)
		);

		$this->add_control(
			'ms_show_head',
			array(
				'label'        => __( 'Show Step Title & Description', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'ms_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'ms_next_text',
			array(
				'label'     => __( 'Next Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Next', 'elementor-addon' ),
				'separator' => 'before',
				'condition' => array( 'ms_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'ms_prev_show',
			array(
				'label'        => __( 'Show Back Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'ms_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'ms_prev_text',
			array(
				'label'     => __( 'Back Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Back', 'elementor-addon' ),
				'condition' => array(
					'ms_enable'    => 'yes',
					'ms_prev_show' => 'yes',
				),
			)
		);

		$this->add_control(
			'ms_animation',
			array(
				'label'     => __( 'Step Animation', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'slide',
				'options'   => array(
					'slide' => __( 'Slide', 'elementor-addon' ),
					'fade'  => __( 'Fade', 'elementor-addon' ),
					'none'  => __( 'None', 'elementor-addon' ),
				),
				'separator' => 'before',
				'condition' => array( 'ms_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'ms_scroll',
			array(
				'label'        => __( 'Scroll Back To The Form On Step Change', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Only when the top of the form is scrolled out of view.', 'elementor-addon' ),
				'condition'    => array( 'ms_enable' => 'yes' ),
			)
		);

		$this->add_control(
			'ms_preview_step',
			array(
				'label'       => __( 'Step Shown In The Editor', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 20,
				'default'     => 1,
				'description' => __( 'Editor only, so you can style each step. On the live page the form always starts at step 1.', 'elementor-addon' ),
				'condition'   => array( 'ms_enable' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}
}
