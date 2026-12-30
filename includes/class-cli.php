<?php
/**
 * WP-CLI commands
 *
 *   wp imagint status
 *   wp imagint widget list | enable <slug>... | disable <slug>...
 *   wp imagint extension list | enable <slug>... | disable <slug>...
 *   wp imagint settings list | get <key> | set <key> <value> | export [<file>] | import <file>
 *   wp imagint cache clear [--loop] [--css]
 *   wp imagint usage [--unused] [--rescan]
 *
 * Only loaded when WP-CLI runs. Every command is a thin wrapper around Imagint_Admin_Api, the same
 * service the REST API uses.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Shared helpers for the commands below (not a command itself).
 */
abstract class Imagint_CLI_Base extends WP_CLI_Command {

	/** Prints rows in the format the user asked for (table by default). */
	protected function show( array $rows, array $fields, array $assoc_args ) {
		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
		\WP_CLI\Utils\format_items( $format, $rows, $fields );
	}

	/** Stops with the message of a WP_Error; passes anything else through. */
	protected function ok( $result ) {
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}
		return $result;
	}

	protected function yes_no( $value ) {
		return $value ? 'yes' : 'no';
	}

	/** Writes text to a file, or to the screen when no file is given. */
	protected function write_out( $text, $file ) {
		if ( '' === $file ) {
			WP_CLI::line( $text );
			return;
		}
		if ( false === file_put_contents( $file, $text . "\n" ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			WP_CLI::error( "Could not write {$file}." );
		}
		WP_CLI::success( "Written to {$file}." );
	}
}

/**
 * Imagint Addons: status of the plugin.
 */
class Imagint_CLI_Root extends Imagint_CLI_Base {

	/**
	 * Shows the plugin version, how many widgets and extensions are on, and the versions around it.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : table, json, csv or yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp imagint status
	 *     wp imagint status --format=json
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Flags.
	 */
	public function status( $args, $assoc_args ) {
		$s = Imagint_Admin_Api::status();

		if ( isset( $assoc_args['format'] ) && 'json' === $assoc_args['format'] ) {
			WP_CLI::line( wp_json_encode( $s ) );
			return;
		}

		$rows = array(
			array( 'item' => 'version', 'value' => $s['version'] ),
			array( 'item' => 'widgets', 'value' => sprintf( '%d of %d on', $s['widgets']['enabled'], $s['widgets']['total'] ) ),
			array( 'item' => 'extensions', 'value' => sprintf( '%d of %d on', $s['extensions']['enabled'], $s['extensions']['total'] ) ),
			array( 'item' => 'wordpress', 'value' => $s['wordpress'] ),
			array( 'item' => 'php', 'value' => $s['php'] ),
			array( 'item' => 'elementor', 'value' => '' === $s['elementor'] ? '-' : $s['elementor'] ),
			array( 'item' => 'woocommerce', 'value' => '' === $s['woocommerce'] ? '-' : $s['woocommerce'] ),
		);
		$this->show( $rows, array( 'item', 'value' ), $assoc_args );
	}
}

/**
 * Turns widgets or extensions on and off (the two commands share this code).
 */
abstract class Imagint_CLI_Switch extends Imagint_CLI_Base {

	/** widget | extension. */
	abstract protected function kind();

	protected function do_list( $assoc_args ) {
		$only_on  = ! empty( $assoc_args['enabled'] );
		$only_off = ! empty( $assoc_args['disabled'] );

		$rows = array();
		foreach ( Imagint_Admin_Api::switches( $this->kind() ) as $item ) {
			if ( ( $only_on && ! $item['enabled'] ) || ( $only_off && $item['enabled'] ) ) {
				continue;
			}
			$rows[] = array(
				'slug'    => $item['slug'],
				'title'   => $item['title'],
				'enabled' => $this->yes_no( $item['enabled'] ),
			);
		}
		$this->show( $rows, array( 'slug', 'title', 'enabled' ), $assoc_args );
	}

	protected function do_switch( array $args, array $assoc_args, $on ) {
		if ( ! empty( $assoc_args['all'] ) ) {
			$args = wp_list_pluck( Imagint_Admin_Api::switches( $this->kind() ), 'slug' );
		}
		if ( ! $args ) {
			WP_CLI::error( 'Give at least one slug, or use --all.' );
		}

		$changed = 0;
		foreach ( $args as $slug ) {
			$result = $this->ok( Imagint_Admin_Api::set_switch( $this->kind(), $slug, $on ) );
			if ( $result['changed'] ) {
				++$changed;
				WP_CLI::log( ( $on ? 'Enabled ' : 'Disabled ' ) . $result['slug'] );
			} else {
				WP_CLI::log( $result['slug'] . ' was already ' . ( $on ? 'on' : 'off' ) . '.' );
			}
		}
		WP_CLI::success( sprintf( '%d changed.', $changed ) );
	}
}

/**
 * Imagint Addons: widgets.
 */
class Imagint_CLI_Widget extends Imagint_CLI_Switch {

	protected function kind() {
		return 'widget';
	}

	/**
	 * Lists the widgets and whether each is on.
	 *
	 * ## OPTIONS
	 *
	 * [--enabled]
	 * : Only widgets that are on.
	 *
	 * [--disabled]
	 * : Only widgets that are off.
	 *
	 * [--format=<format>]
	 * : table, json, csv or yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * @subcommand list
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Flags.
	 */
	public function list_( $args, $assoc_args ) {
		$this->do_list( $assoc_args );
	}

	/**
	 * Turns widgets on.
	 *
	 * ## OPTIONS
	 *
	 * [<slug>...]
	 * : Widget slugs, as listed by `wp imagint widget list`.
	 *
	 * [--all]
	 * : Every widget.
	 *
	 * ## EXAMPLES
	 *
	 *     wp imagint widget enable bento-gallery-widget
	 *     wp imagint widget enable --all
	 *
	 * @param array $args       Slugs.
	 * @param array $assoc_args Flags.
	 */
	public function enable( $args, $assoc_args ) {
		$this->do_switch( $args, $assoc_args, true );
	}

	/**
	 * Turns widgets off.
	 *
	 * ## OPTIONS
	 *
	 * [<slug>...]
	 * : Widget slugs, as listed by `wp imagint widget list`.
	 *
	 * [--all]
	 * : Every widget.
	 *
	 * @param array $args       Slugs.
	 * @param array $assoc_args Flags.
	 */
	public function disable( $args, $assoc_args ) {
		$this->do_switch( $args, $assoc_args, false );
	}
}

/**
 * Imagint Addons: extensions.
 */
class Imagint_CLI_Extension extends Imagint_CLI_Switch {

	protected function kind() {
		return 'extension';
	}

	/**
	 * Lists the extensions and whether each is on.
	 *
	 * ## OPTIONS
	 *
	 * [--enabled]
	 * : Only extensions that are on.
	 *
	 * [--disabled]
	 * : Only extensions that are off.
	 *
	 * [--format=<format>]
	 * : table, json, csv or yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * @subcommand list
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Flags.
	 */
	public function list_( $args, $assoc_args ) {
		$this->do_list( $assoc_args );
	}

	/**
	 * Turns extensions on.
	 *
	 * ## OPTIONS
	 *
	 * [<slug>...]
	 * : Extension slugs, as listed by `wp imagint extension list`.
	 *
	 * [--all]
	 * : Every extension.
	 *
	 * ## EXAMPLES
	 *
	 *     wp imagint extension enable extend-preloader extend-magnetic
	 *
	 * @param array $args       Slugs.
	 * @param array $assoc_args Flags.
	 */
	public function enable( $args, $assoc_args ) {
		$this->do_switch( $args, $assoc_args, true );
	}

	/**
	 * Turns extensions off.
	 *
	 * ## OPTIONS
	 *
	 * [<slug>...]
	 * : Extension slugs, as listed by `wp imagint extension list`.
	 *
	 * [--all]
	 * : Every extension.
	 *
	 * @param array $args       Slugs.
	 * @param array $assoc_args Flags.
	 */
	public function disable( $args, $assoc_args ) {
		$this->do_switch( $args, $assoc_args, false );
	}
}

/**
 * Imagint Addons: the Settings page values.
 */
class Imagint_CLI_Settings extends Imagint_CLI_Base {

	/**
	 * Lists the settings.
	 *
	 * ## OPTIONS
	 *
	 * [--include-secrets]
	 * : Also show captcha and social login secrets.
	 *
	 * [--format=<format>]
	 * : table, json, csv or yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * @subcommand list
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Flags.
	 */
	public function list_( $args, $assoc_args ) {
		$rows = array();
		foreach ( Imagint_Admin_Api::settings( ! empty( $assoc_args['include-secrets'] ) ) as $key => $value ) {
			$rows[] = array(
				'key'   => $key,
				'value' => is_scalar( $value ) ? (string) $value : wp_json_encode( $value ),
			);
		}
		$this->show( $rows, array( 'key', 'value' ), $assoc_args );
	}

	/**
	 * Prints one setting.
	 *
	 * ## OPTIONS
	 *
	 * <key>
	 * : The setting, for example pt_enabled.
	 *
	 * [--include-secrets]
	 * : Allow reading a secret key.
	 *
	 * @param array $args       key.
	 * @param array $assoc_args Flags.
	 */
	public function get( $args, $assoc_args ) {
		$all = Imagint_Admin_Api::settings( ! empty( $assoc_args['include-secrets'] ) );
		if ( ! array_key_exists( $args[0], $all ) ) {
			WP_CLI::error( "There is no setting called {$args[0]} (or it is a secret: add --include-secrets)." );
		}
		$value = $all[ $args[0] ];
		WP_CLI::line( is_scalar( $value ) ? (string) $value : wp_json_encode( $value ) );
	}

	/**
	 * Changes one setting. The value is cleaned like an imported file: a wrong value is refused.
	 *
	 * ## OPTIONS
	 *
	 * <key>
	 * : The setting, for example pl_enabled.
	 *
	 * <value>
	 * : The new value. Switches are yes or empty (""), numbers are plain numbers, colours are #rrggbb.
	 *
	 * ## EXAMPLES
	 *
	 *     wp imagint settings set pl_enabled yes
	 *     wp imagint settings set pl_color "#e11d48"
	 *
	 * @param array $args key and value.
	 */
	public function set( $args ) {
		$result = Imagint_Admin_Api::update_settings( array( $args[0] => $args[1] ) );
		if ( $result['rejected'] ) {
			WP_CLI::error( "{$args[0]} was not changed: unknown setting, or a value that does not fit it." );
		}
		WP_CLI::success( "{$args[0]} is now " . ( '' === (string) $result['updated'][ $args[0] ] ? '(empty)' : (string) $result['updated'][ $args[0] ] ) . '.' );
	}

	/**
	 * Writes the whole setup (which widgets and extensions are on, and the settings) as JSON.
	 *
	 * ## OPTIONS
	 *
	 * [<file>]
	 * : Where to write it. Without a file the JSON is printed.
	 *
	 * [--include-secrets]
	 * : Also export captcha and social login secrets.
	 *
	 * ## EXAMPLES
	 *
	 *     wp imagint settings export backup.json
	 *
	 * @param array $args       Optional file.
	 * @param array $assoc_args Flags.
	 */
	public function export( $args, $assoc_args ) {
		$doc = Imagint_Admin_Api::export_settings( ! empty( $assoc_args['include-secrets'] ) );
		$this->write_out( wp_json_encode( $doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), isset( $args[0] ) ? $args[0] : '' );
	}

	/**
	 * Reads a setup written by `export` (or by Export & import in wp-admin).
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : The JSON file.
	 *
	 * [--parts=<parts>]
	 * : Comma separated: widgets (widgets and extensions on / off) and settings.
	 * ---
	 * default: widgets,settings
	 * ---
	 *
	 * @param array $args       File.
	 * @param array $assoc_args Flags.
	 */
	public function import( $args, $assoc_args ) {
		if ( ! is_readable( $args[0] ) ) {
			WP_CLI::error( "Cannot read {$args[0]}." );
		}
		$raw = file_get_contents( $args[0] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$doc = is_string( $raw ) ? json_decode( $raw, true ) : null;

		$parts  = isset( $assoc_args['parts'] ) ? array_filter( array_map( 'trim', explode( ',', $assoc_args['parts'] ) ) ) : array();
		$result = $this->ok( Imagint_Admin_Api::import_settings( $doc, $parts ) );

		WP_CLI::success( 'Imported: ' . implode( ', ', $result['done'] ) . ( $result['skipped'] ? sprintf( ' (%d entries in the file were not recognised and were skipped)', $result['skipped'] ) : '' ) . '.' );
	}
}

/**
 * Imagint Addons: caches.
 */
class Imagint_CLI_Cache extends Imagint_CLI_Base {

	/**
	 * Clears the plugin's caches.
	 *
	 * ## OPTIONS
	 *
	 * [--loop]
	 * : Cached Loop Grid responses.
	 *
	 * [--css]
	 * : Elementor's generated CSS (each page rebuilds its own the next time it is opened).
	 *
	 * With neither flag both are cleared.
	 *
	 * ## EXAMPLES
	 *
	 *     wp imagint cache clear
	 *     wp imagint cache clear --css
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Flags.
	 */
	public function clear( $args, $assoc_args ) {
		$loop = ! empty( $assoc_args['loop'] );
		$css  = ! empty( $assoc_args['css'] );
		if ( ! $loop && ! $css ) {
			$loop = true;
			$css  = true;
		}

		if ( $loop ) {
			Imagint_Admin_Api::clear_loop_cache();
			WP_CLI::log( 'Loop Grid cache cleared.' );
		}
		if ( $css ) {
			$this->ok( Imagint_Admin_Api::regenerate_css() );
			WP_CLI::log( 'Elementor CSS cleared.' );
		}
		WP_CLI::success( 'Done.' );
	}
}

/**
 * Imagint Addons: which widgets the pages use.
 */
class Imagint_CLI_Usage extends Imagint_CLI_Base {

	/**
	 * Shows how many pages use each widget.
	 *
	 * ## OPTIONS
	 *
	 * [--unused]
	 * : Only widgets that are on but that no page uses.
	 *
	 * [--rescan]
	 * : Read every page again first.
	 *
	 * [--format=<format>]
	 * : table, json, csv or yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp imagint usage --unused
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Flags.
	 */
	public function __invoke( $args, $assoc_args ) {
		$usage = $this->ok( Imagint_Admin_Api::usage( ! empty( $assoc_args['rescan'] ) ) );

		$rows = array();
		foreach ( $usage['widgets'] as $slug => $count ) {
			$unused = in_array( $slug, $usage['unused'], true );
			if ( ! empty( $assoc_args['unused'] ) && ! $unused ) {
				continue;
			}
			$rows[] = array(
				'slug'  => $slug,
				'pages' => $count,
				'unused' => $this->yes_no( $unused ),
			);
		}
		$this->show( $rows, array( 'slug', 'pages', 'unused' ), $assoc_args );
	}
}

/** Registers every command. The parent command goes first. */
function imagint_register_cli_commands() {
	WP_CLI::add_command( 'imagint', 'Imagint_CLI_Root', array( 'shortdesc' => 'Manage the Imagint Elementor Addon.' ) );
	WP_CLI::add_command( 'imagint widget', 'Imagint_CLI_Widget' );
	WP_CLI::add_command( 'imagint extension', 'Imagint_CLI_Extension' );
	WP_CLI::add_command( 'imagint settings', 'Imagint_CLI_Settings' );
	WP_CLI::add_command( 'imagint cache', 'Imagint_CLI_Cache' );
	WP_CLI::add_command( 'imagint usage', 'Imagint_CLI_Usage' );
}
