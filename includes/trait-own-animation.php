<?php
/**
 * For widgets with their own `animation` setting.
 *
 * Elementor reads any setting called `animation` as an entrance animation and hides the
 * widget (elementor-invisible) until that animation runs, which never happens here.
 * Renaming the setting would lose the choice on saved pages, so take the class off instead.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Own_Animation {

	protected function add_render_attributes() {
		parent::add_render_attributes();

		// A real entrance animation (Advanced tab) still needs the class.
		$entrance = $this->get_settings_for_display( '_animation' );
		if ( empty( $entrance ) || 'none' === $entrance ) {
			$this->remove_render_attribute( '_wrapper', 'class', 'elementor-invisible' );
		}
	}
}
