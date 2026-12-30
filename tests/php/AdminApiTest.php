<?php
use PHPUnit\Framework\TestCase;

/**
 * Admin service layer (what the REST API and WP-CLI both call): the status counts, switching widgets and
 * extensions, reading settings without secrets, changing settings only through the same cleaning as an
 * imported file, and importing a setup.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class AdminApiTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/feature-stubs.php';
		eaa_f_reset();
		$GLOBALS['eaa_stub']['extensions'] = array(
			'extend-preloader' => array( 'title' => 'Page Preloader' ),
			'extend-sticky'    => array( 'title' => 'Sticky' ),
		);
		require_once dirname( __DIR__, 2 ) . '/includes/class-settings-transfer.php';
		require_once dirname( __DIR__, 2 ) . '/includes/class-admin-api.php';
	}

	private function option( $key ) {
		return $GLOBALS['eaa_stub']['options'][ $key ];
	}

	public function test_status_counts_what_is_on() {
		$GLOBALS['eaa_stub']['disabled'] = array( 'beta-widget', 'removed-widget' );
		$GLOBALS['eaa_stub']['ext_off']  = array( 'extend-sticky' );

		$s = Imagint_Admin_Api::status();

		$this->assertSame( ELEMENTOR_ADDON_VERSION, $s['version'] );
		$this->assertSame( array( 'total' => 2, 'enabled' => 1, 'disabled' => 1 ), $s['widgets'], 'a disabled slug the plugin no longer has is not counted' );
		$this->assertSame( array( 'total' => 2, 'enabled' => 1, 'disabled' => 1 ), $s['extensions'] );
		$this->assertSame( PHP_VERSION, $s['php'] );
	}

	public function test_switches_list_every_slug_with_its_state() {
		$GLOBALS['eaa_stub']['disabled'] = array( 'beta-widget' );

		$this->assertSame(
			array(
				array( 'slug' => 'alpha-widget', 'title' => 'Alpha', 'enabled' => true ),
				array( 'slug' => 'beta-widget', 'title' => 'Beta', 'enabled' => false ),
			),
			Imagint_Admin_Api::switches( 'widget' )
		);
	}

	public function test_a_widget_can_be_switched_off_and_on_again() {
		$r = Imagint_Admin_Api::set_switch( 'widget', 'alpha-widget', false );
		$this->assertSame( array( 'slug' => 'alpha-widget', 'enabled' => false, 'changed' => true ), $r );
		$this->assertSame( array( 'alpha-widget' ), $this->option( Admin_Menu::OPTION_DISABLED_WIDGETS ) );

		$GLOBALS['eaa_stub']['disabled'] = array( 'alpha-widget' );
		$r                               = Imagint_Admin_Api::set_switch( 'widget', 'alpha-widget', true );
		$this->assertTrue( $r['changed'] );
		$this->assertSame( array(), $this->option( Admin_Menu::OPTION_DISABLED_WIDGETS ) );
	}

	public function test_setting_a_switch_to_the_state_it_already_has_changes_nothing() {
		$r = Imagint_Admin_Api::set_switch( 'widget', 'alpha-widget', true );
		$this->assertFalse( $r['changed'] );
		$this->assertArrayNotHasKey( Admin_Menu::OPTION_DISABLED_WIDGETS, $GLOBALS['eaa_stub']['options'], 'nothing was saved' );
	}

	public function test_extensions_are_switched_the_same_way_but_in_their_own_option() {
		$r = Imagint_Admin_Api::set_switch( 'extension', 'extend-preloader', false );
		$this->assertTrue( $r['changed'] );
		$this->assertSame( array( 'extend-preloader' ), $this->option( Admin_Menu::OPTION_DISABLED_EXTENSIONS ) );
		$this->assertArrayNotHasKey( Admin_Menu::OPTION_DISABLED_WIDGETS, $GLOBALS['eaa_stub']['options'] );
	}

	public function test_an_unknown_slug_is_refused_with_a_404() {
		$r = Imagint_Admin_Api::set_switch( 'widget', 'no-such-widget', false );
		$this->assertInstanceOf( WP_Error::class, $r );
		$this->assertSame( 404, $r->get_error_data()['status'] );
		$this->assertArrayNotHasKey( Admin_Menu::OPTION_DISABLED_WIDGETS, $GLOBALS['eaa_stub']['options'] );

		$this->assertInstanceOf( WP_Error::class, Imagint_Admin_Api::set_switch( 'extension', 'alpha-widget', false ), 'a widget slug is not an extension' );
	}

	public function test_settings_hide_secrets_and_pasted_scripts_unless_secrets_are_asked_for() {
		$GLOBALS['eaa_stub']['settings'] = array(
			'pt_enabled'             => 'yes',
			'recaptcha_v2_secret'    => 'SECRET',
			'cc_scripts_analytics'   => '<script>x()</script>',
			'delete_data_on_uninstall' => 'yes',
		);

		$plain = Imagint_Admin_Api::settings();
		$this->assertSame( array( 'pt_enabled' => 'yes' ), $plain );

		$with = Imagint_Admin_Api::settings( true );
		$this->assertSame( 'SECRET', $with['recaptcha_v2_secret'] );
		$this->assertArrayNotHasKey( 'cc_scripts_analytics', $with, 'pasted code is never listed' );
		$this->assertArrayNotHasKey( 'delete_data_on_uninstall', $with );
	}

	public function test_settings_are_changed_through_the_same_cleaning_as_an_import() {
		$GLOBALS['eaa_stub']['settings'] = array( 'pt_enabled' => '', 'keep_me' => 'yes' );

		$r = Imagint_Admin_Api::update_settings(
			array(
				'pl_enabled' => 'yes',
				'pl_min'     => '99999',
				'pl_style'   => 'dots',
				'pl_color'   => '#e11d48',
				'pl_logo'    => 'https://example.test/logo.png',
				'pl_size'    => '80',
			)
		);

		$this->assertSame( array(), $r['rejected'] );
		$this->assertSame( 'yes', $r['updated']['pl_enabled'] );
		$this->assertSame( 5000, $r['updated']['pl_min'], 'a number is kept inside its range' );
		$this->assertSame( 'dots', $r['updated']['pl_style'] );
		$this->assertSame( 80, $r['updated']['pl_size'] );

		$saved = $this->option( Admin_Menu::OPTION_SETTINGS );
		$this->assertSame( 'yes', $saved['keep_me'], 'other settings stay as they were' );
		$this->assertSame( 'yes', $saved['pl_enabled'] );
	}

	public function test_the_settings_of_a_removed_feature_are_refused() {
		$GLOBALS['eaa_stub']['settings'] = array();
		$r                               = Imagint_Admin_Api::update_settings( array( 'ab_days' => '30', 'ab_ignore_logged_in' => 'yes' ) );
		$this->assertSame( array( 'ab_days', 'ab_ignore_logged_in' ), $r['rejected'] );
		$this->assertSame( array(), $r['updated'] );
	}

	public function test_wrong_values_and_unknown_keys_are_rejected_not_guessed() {
		$GLOBALS['eaa_stub']['settings'] = array();

		$r = Imagint_Admin_Api::update_settings(
			array(
				'pl_style'            => 'confetti',
				'pl_color'            => 'red',
				'pl_logo'             => 'javascript:alert(1)',
				'no_such_setting'     => 'x',
				'cc_scripts_analytics' => '<script>x()</script>',
				'pl_enabled'          => 'yes',
			)
		);

		$this->assertSame( array( 'pl_style', 'pl_color', 'no_such_setting', 'cc_scripts_analytics' ), $r['rejected'] );
		$this->assertSame( '', $r['updated']['pl_logo'], 'a javascript: address is emptied' );
		$this->assertSame( array( 'pl_logo', 'pl_enabled' ), array_keys( $r['updated'] ) );
	}

	public function test_nothing_is_saved_when_every_value_is_refused() {
		Imagint_Admin_Api::update_settings( array( 'bogus' => '1' ) );
		$this->assertArrayNotHasKey( Admin_Menu::OPTION_SETTINGS, $GLOBALS['eaa_stub']['options'] );
	}

	public function test_a_setup_can_be_imported_and_the_unknown_parts_are_counted() {
		$GLOBALS['eaa_stub']['settings'] = array();

		$doc = array(
			'plugin' => 'imagint-addons',
			'format' => 1,
			'data'   => array(
				'widgets'    => array( 'alpha-widget' => false, 'gone-widget' => false ),
				'extensions' => array( 'extend-preloader' => false ),
				'settings'   => array( 'pt_enabled' => 'yes', 'weird' => 'x' ),
			),
		);

		$r = Imagint_Admin_Api::import_settings( $doc );

		$this->assertSame( array( 'widgets', 'extensions', 'settings' ), $r['done'] );
		$this->assertSame( 2, $r['skipped'], 'one widget and one setting this version does not have' );
		$this->assertSame( array( 'alpha-widget' ), $this->option( Admin_Menu::OPTION_DISABLED_WIDGETS ) );
		$this->assertSame( array( 'extend-preloader' ), $this->option( Admin_Menu::OPTION_DISABLED_EXTENSIONS ) );
		$this->assertSame( 'yes', $this->option( Admin_Menu::OPTION_SETTINGS )['pt_enabled'] );
	}

	public function test_only_the_asked_parts_are_imported() {
		$doc = array(
			'plugin' => 'imagint-addons',
			'data'   => array(
				'widgets'  => array( 'alpha-widget' => false ),
				'settings' => array( 'pt_enabled' => 'yes' ),
			),
		);

		$r = Imagint_Admin_Api::import_settings( $doc, array( 'settings' ) );
		$this->assertSame( array( 'settings' ), $r['done'] );
		$this->assertArrayNotHasKey( Admin_Menu::OPTION_DISABLED_WIDGETS, $GLOBALS['eaa_stub']['options'] );
	}

	public function test_a_file_that_is_not_an_export_is_refused() {
		foreach ( array( null, 'text', array(), array( 'plugin' => 'other', 'data' => array() ), array( 'plugin' => 'imagint-addons' ) ) as $bad ) {
			$r = Imagint_Admin_Api::import_settings( $bad );
			$this->assertInstanceOf( WP_Error::class, $r );
			$this->assertSame( 'imagint_import_invalid', $r->get_error_code() );
		}

		$r = Imagint_Admin_Api::import_settings( array( 'plugin' => 'imagint-addons', 'format' => 99, 'data' => array() ) );
		$this->assertSame( 'imagint_import_newer', $r->get_error_code() );

		$r = Imagint_Admin_Api::import_settings( array( 'plugin' => 'imagint-addons', 'data' => array( 'widgets' => array() ) ), array( 'settings' ) );
		$this->assertSame( 'imagint_import_nothing', $r->get_error_code(), 'asked for a part the file does not have' );
	}
}
