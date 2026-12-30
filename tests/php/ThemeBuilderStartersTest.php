<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/theme-builder-stubs.php';

/**
 * Theme Builder: the starter templates for the Cart, Checkout, My Account and
 * Thank You pages. A starter that did not hold the WooCommerce Page widget
 * would be ignored by the plugin, so every file is checked for it.
 */
class ThemeBuilderStartersTest extends TestCase {

	private function call_private( $method, array $args = array() ) {
		$ref = new ReflectionMethod( 'Imagint_Theme_Builder', $method );
		$ref->setAccessible( true );
		return $ref->invokeArgs( null, $args );
	}

	/** Every element of a design, depth first. */
	private function elements( array $list ) {
		$out = array();
		foreach ( $list as $el ) {
			$out[] = $el;
			if ( ! empty( $el['elements'] ) ) {
				$out = array_merge( $out, $this->elements( $el['elements'] ) );
			}
		}
		return $out;
	}

	public function test_there_is_a_starter_for_each_woocommerce_page() {
		$types = array();
		foreach ( Imagint_Theme_Builder::starters() as $starter ) {
			$types[] = $starter['type'];
		}
		sort( $types );
		$this->assertSame( array( 'cart', 'checkout', 'my-account', 'order-received', 'product-archive', 'single-product' ), $types );
	}

	public function test_every_starter_file_is_a_valid_template_of_its_type() {
		foreach ( Imagint_Theme_Builder::starters() as $slug => $starter ) {
			$entry = $this->call_private( 'starter_entry', array( $slug ) );
			$this->assertIsArray( $entry, $slug );
			$this->assertSame( $starter['type'], $entry['type'], $slug );
			$this->assertSame( 'draft', $entry['status'], "$slug starts as a draft" );
			$this->assertArrayHasKey( $entry['type'], Imagint_Theme_Builder::types(), $slug );
			$this->assertNotEmpty( $entry['elementor']['data'], $slug );
		}
	}

	/** The starters whose page only works with the WooCommerce Page widget. */
	private function process_starters() {
		return array( 'woo-cart', 'woo-checkout', 'woo-my-account', 'woo-thank-you' );
	}

	public function test_every_starter_holds_the_woocommerce_widget_exactly_once() {
		foreach ( $this->process_starters() as $slug ) {
			$entry = $this->call_private( 'starter_entry', array( $slug ) );
			$count = 0;
			foreach ( $this->elements( $entry['elementor']['data'] ) as $el ) {
				if ( isset( $el['widgetType'] ) && 'imagint_woo_page' === $el['widgetType'] ) {
					++$count;
				}
			}
			$this->assertSame( 1, $count, "$slug must print the real WooCommerce page once" );
		}
	}

	public function test_the_plugin_accepts_the_starters_it_ships() {
		// The same text check that decides at run time whether a template may take over a page.
		foreach ( $this->process_starters() as $slug ) {
			$entry = $this->call_private( 'starter_entry', array( $slug ) );
			$json  = json_encode( $entry['elementor']['data'] );
			$this->assertSame( 1, preg_match( '/"widgetType"\s*:\s*"imagint_woo_page"/', $json ), $slug );
		}
	}

	public function test_element_ids_are_unique_in_each_starter() {
		foreach ( array_keys( Imagint_Theme_Builder::starters() ) as $slug ) {
			$entry = $this->call_private( 'starter_entry', array( $slug ) );
			$ids   = array();
			foreach ( $this->elements( $entry['elementor']['data'] ) as $el ) {
				$this->assertArrayHasKey( 'id', $el, $slug );
				$this->assertNotContains( $el['id'], $ids, "$slug: duplicate element id" );
				$ids[] = $el['id'];
			}
		}
	}

	public function test_the_shop_toolbar_is_empty_without_woocommerce() {
		$this->assertSame( '', Imagint_Theme_Builder::shop_toolbar() );
	}

	public function test_an_unknown_starter_is_refused() {
		$this->assertNull( $this->call_private( 'starter_entry', array( '../../etc/passwd' ) ) );
		$this->assertNull( $this->call_private( 'starter_entry', array( 'nope' ) ) );
		$this->assertSame( 0, Imagint_Theme_Builder::install_starter( 'nope' ) );
	}
}
