<?php
/**
 * Form Widget
 *
 * Build a contact / enquiry form with a repeater of fields. Submitted by AJAX
 * to Imagint_Form_Handler, which emails it, can store it (Form Submissions in
 * the admin menu) and can send it to a webhook.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ELEMENTOR_ADDON_PATH . 'includes/class-form-handler.php';
require_once ELEMENTOR_ADDON_PATH . 'widgets/form/trait-form-field-controls.php';
require_once ELEMENTOR_ADDON_PATH . 'widgets/form/trait-form-action-controls.php';
require_once ELEMENTOR_ADDON_PATH . 'widgets/form/trait-form-style-controls.php';
require_once ELEMENTOR_ADDON_PATH . 'widgets/form/trait-form-render.php';

class Elementor_Form_Widget extends Imagint_Base_Widget {

	use Imagint_Form_Field_Controls;
	use Imagint_Form_Action_Controls;
	use Imagint_Form_Style_Controls;
	use Imagint_Form_Render;

	public function get_name() {
		return 'imagint_form';
	}

	public function get_title() {
		return __( 'Form', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-form-horizontal';
	}

	public function get_keywords() {
		return array( 'form', 'contact', 'enquiry', 'email', 'input', 'subscribe', 'message', 'lead' );
	}

	public function get_script_depends() {
		return array( 'form-script' );
	}

	public function get_style_depends() {
		return array( 'form-style' );
	}

	protected function register_controls() {
		$this->register_field_controls();
		$this->register_action_controls();
		$this->register_style_controls();
	}

}
