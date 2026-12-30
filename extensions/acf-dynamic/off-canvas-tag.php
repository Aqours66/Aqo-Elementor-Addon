<?php
/**
 * Close Off-Canvas dynamic tag: turns any link inside an Off-Canvas panel into its close button.
 *
 * @package Elementor_Addon
 */

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module as Tags_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Off_Canvas_Close_Tag extends Data_Tag {

	public function get_name() {
		return 'imagint-off-canvas-close';
	}

	public function get_title() {
		return __( 'Close Off-Canvas', 'elementor-addon' );
	}

	public function get_group() {
		return Imagint_Extend_ACF_Dynamic::GROUP;
	}

	public function get_categories() {
		return array( Tags_Module::URL_CATEGORY );
	}

	protected function get_value( array $options = array() ) {
		// off-canvas.js closes the panel this link sits in.
		return '#imagint-oc-close';
	}
}
