<?php
/**
 * WP-CLI stand-ins: WP_CLI records what the commands print, and error() throws so a test can see it.
 */

namespace WP_CLI\Utils {
	function format_items( $format, $items, $fields ) {
		$GLOBALS['eaa_cli']['table'] = array( $format, $items, $fields );
	}
}

namespace {
	define( 'WP_CLI', true );

	class WP_CLI_Command {}

	class EaaCliError extends \RuntimeException {}

	class WP_CLI {
		public static $commands = array();

		public static function add_command( $name, $class, $args = array() ) {
			self::$commands[ $name ] = $class;
		}
		public static function line( $m ) {
			$GLOBALS['eaa_cli']['out'][] = $m;
		}
		public static function log( $m ) {
			$GLOBALS['eaa_cli']['out'][] = $m;
		}
		public static function success( $m ) {
			$GLOBALS['eaa_cli']['success'][] = $m;
		}
		public static function error( $m ) {
			throw new EaaCliError( $m );
		}
		public static function confirm( $m, $assoc = array() ) {
			$GLOBALS['eaa_cli']['confirm'][] = $m;
			if ( empty( $assoc['yes'] ) ) {
				throw new EaaCliError( 'declined' );
			}
		}
	}
}
