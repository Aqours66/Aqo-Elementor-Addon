<?php
/**
 * Widgets Loader Class
 *
 * Automatically loads and registers all widgets
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widgets_Loader {

	public function register( $widgets_manager ) {
		// The base widget extends \Elementor\Widget_Base, so it can only be
		// loaded once Elementor is ready (i.e. inside this hook), never at
		// plugin load time.
		if ( ! class_exists( '\\Elementor\\Widget_Base' ) ) {
			return;
		}
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-base-widget.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/trait-dynamic-source.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/trait-lightbox.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/trait-loop-query.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/trait-post-context.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/trait-product-context.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/trait-product-cards-widget.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-product-data.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/trait-product-data-widget.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/class-person-schema.php';

		$disabled = Admin_Menu::get_disabled_widgets();

		// Widget slugs come from Admin_Menu::widgets_meta() (single source of truth).
		foreach ( array_keys( Admin_Menu::widgets_meta() ) as $widget ) {
			if ( in_array( $widget, $disabled, true ) ) {
				continue;
			}
			// Its shop feature is switched off on the WooCommerce screen.
			if ( class_exists( 'Imagint_Woo_Settings' ) && Imagint_Woo_Settings::widget_blocked( $widget ) ) {
				continue;
			}
			$this->load_widget( $widget, $widgets_manager );
		}
	}

	private function load_widget( $widget_slug, $widgets_manager ) {
		$file = ELEMENTOR_ADDON_PATH . 'widgets/' . $widget_slug . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;

			$class_name = $this->get_widget_class( $widget_slug );

			if ( class_exists( $class_name ) ) {
				$widgets_manager->register( new $class_name() );
			} else {
				// Log error if class doesn't exist
				if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
					error_log( "Elementor Addon: Widget class not found - $class_name in $file" );
				}
			}
		} else {
			// Log error if file doesn't exist
			if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
				error_log( "Elementor Addon: Widget file not found - $file" );
			}
		}
	}

	private function get_widget_class( $widget_slug ) {
		$parts = explode( '-', $widget_slug );
		$class_parts = array();

		foreach ( $parts as $part ) {
			$class_parts[] = ucfirst( $part );
		}

		// Join with underscores, e.g. "timeline-widget" => \\Elementor_Timeline_Widget.
		// Every widget file is named "<name>-widget.php" and its class follows
		// the same pattern, so no fallback is needed.
		$class      = implode( '_', $class_parts );
		$full_class = '\\Elementor_' . $class;

		return $full_class;
	}
}
