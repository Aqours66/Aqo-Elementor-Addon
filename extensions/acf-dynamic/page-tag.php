<?php
/**
 * Page URL dynamic tag: link to a page picked from a list instead of pasting its address.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module as Tags_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Page_URL_Tag extends Data_Tag {

	public function get_name() {
		return 'imagint-page-url';
	}

	public function get_title() {
		return __( 'Page Link', 'elementor-addon' );
	}

	public function get_group() {
		return Imagint_Extend_ACF_Dynamic::GROUP;
	}

	public function get_categories() {
		return array( Tags_Module::URL_CATEGORY );
	}

	protected function register_controls() {
		$options = array( '' => __( 'Choose a page', 'elementor-addon' ) );
		foreach ( (array) get_pages( array( 'post_status' => 'publish' ) ) as $page ) {
			$options[ $page->ID ] = '' !== $page->post_title ? $page->post_title : '#' . $page->ID;
		}
		$this->add_control(
			'page_id',
			array(
				'label'   => __( 'Page', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $options,
				'default' => '',
			)
		);
	}

	protected function get_value( array $options = array() ) {
		$id = absint( $this->get_settings( 'page_id' ) );
		// A page that was unpublished or deleted gives no link rather than a broken one.
		return $id && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
	}
}
