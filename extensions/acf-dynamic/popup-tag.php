<?php
/**
 * Dynamic tag "Popup" (URL controls): sets a link / button to open or close a popup
 * made in Templates (type Popup). Loaded by extend-acf-dynamic.php.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module as Tags_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Popup_Tag extends Data_Tag {

	public function get_name() {
		return 'imagint-popup';
	}

	public function get_group() {
		return 'imagint-popup';
	}

	public function get_title() {
		return __( 'Popup', 'elementor-addon' );
	}

	public function get_categories() {
		return array( Tags_Module::URL_CATEGORY );
	}

	protected function register_controls() {
		$options = array();
		if ( class_exists( 'Imagint_Theme_Builder' ) ) {
			foreach ( Imagint_Theme_Builder::get_popups() as $id => $title ) {
				/* translators: 1: popup title, 2: popup ID */
				$options[ (string) $id ] = sprintf( __( '%1$s (#%2$d)', 'elementor-addon' ), $title, $id );
			}
		}

		$options = array( '' => $options ? __( 'Select a popup', 'elementor-addon' ) : __( 'No published popups yet', 'elementor-addon' ) ) + $options;
		$options['close'] = __( 'Close the popup this button is in', 'elementor-addon' );

		$this->add_control(
			'popup',
			array(
				'label'       => __( 'Popup', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => $options,
				'description' => __( 'Opens the popup when clicked. The popup must also be set to show on this page (Templates > Where to show it). Only published popups are listed.', 'elementor-addon' ),
			)
		);
	}

	protected function get_value( array $options = array() ) {
		$s    = $this->get_settings();
		$pick = isset( $s['popup'] ) ? (string) $s['popup'] : '';

		if ( 'close' === $pick ) {
			return '#imagint-popup-close';
		}

		return ctype_digit( $pick ) && (int) $pick > 0 ? '#imagint-popup-' . (int) $pick : '';
	}
}
