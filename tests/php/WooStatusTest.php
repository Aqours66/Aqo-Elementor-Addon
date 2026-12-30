<?php
use PHPUnit\Framework\TestCase;

require_once ELEMENTOR_ADDON_PATH . 'includes/class-woo-status.php';

class WooStatusTest extends TestCase {
	public function test_cart_rules_need_setup_until_there_is_a_rule() {
		$GLOBALS['eaa_stub']['options']['imagint_cart_rules'] = array( 'rules' => array() );
		$this->assertSame( 'setup', Imagint_Woo_Status::state( 'cart-rules' ) );
		$GLOBALS['eaa_stub']['options']['imagint_cart_rules'] = array( 'rules' => array( array() ) );
		$this->assertSame( 'on', Imagint_Woo_Status::state( 'cart-rules' ) );
	}
	public function test_empty_price_boxes_are_ignored() {
		$_GET = array( 'min_price' => '', 'max_price' => '50' );
		Imagint_Theme_Builder::drop_empty_prices();
		$this->assertSame( array( 'max_price' => '50' ), $_GET );
		$_GET = array();
	}

	public function test_every_tab_is_in_exactly_one_group() {
		$grouped = array_merge( ...array_values( array_column( Imagint_Woo_Settings::tab_groups(), 1 ) ) );
		$tabs    = array_keys( Imagint_Woo_Settings::tabs() );
		sort( $grouped );
		sort( $tabs );
		$this->assertSame( $tabs, $grouped );
	}

	public function test_the_post_list_tabs_exist() {
		foreach ( array_keys( Imagint_Woo_Settings::post_tabs() ) as $tab ) {
			$this->assertArrayHasKey( $tab, Imagint_Woo_Settings::tabs() );
		}
	}
}
