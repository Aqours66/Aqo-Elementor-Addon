<?php
/**
 * Lightbox controller
 *
 * Glue between gallery widgets that use Imagint_Lightbox_Support and the shared
 * viewer in assets/lightbox/. Before a widget prints its wrapper, this adds the
 * widget's lightbox settings to it as data-imagint-lb and loads the viewer's
 * CSS/JS (only on pages where at least one widget has the lightbox turned on).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Lightbox {

	const SCRIPT = 'imagint-lightbox-script';
	const STYLE  = 'imagint-lightbox-style';

	/** @var bool Inline translations already printed. */
	private static $i18n_done = false;

	public function init() {
		add_action( 'elementor/frontend/widget/before_render', array( $this, 'before_render' ) );

		// The editor preview needs the viewer ready (widgets are re-rendered by JS there).
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * @param \Elementor\Widget_Base $widget Widget about to render.
	 */
	public function before_render( $widget ) {
		if ( ! method_exists( $widget, 'get_imagint_lightbox_config' ) ) {
			return;
		}

		$config = $widget->get_imagint_lightbox_config();
		if ( empty( $config ) || ! is_array( $config ) ) {
			return;
		}

		$widget->add_render_attribute( '_wrapper', 'data-imagint-lb', wp_json_encode( $config ) );

		self::enqueue();
	}

	/**
	 * Load the viewer once per page, plus its translatable labels.
	 */
	public static function enqueue() {
		wp_enqueue_style( self::STYLE );
		wp_enqueue_script( self::SCRIPT );

		if ( self::$i18n_done ) {
			return;
		}
		self::$i18n_done = true;

		$strings = array(
			'dialog'         => __( 'Image viewer', 'elementor-addon' ),
			'close'          => __( 'Close', 'elementor-addon' ),
			'prev'           => __( 'Previous image', 'elementor-addon' ),
			'next'           => __( 'Next image', 'elementor-addon' ),
			'zoomIn'         => __( 'Zoom in', 'elementor-addon' ),
			'zoomOut'        => __( 'Zoom out', 'elementor-addon' ),
			'fullscreen'     => __( 'Fullscreen', 'elementor-addon' ),
			'exitFullscreen' => __( 'Exit fullscreen', 'elementor-addon' ),
			'download'       => __( 'Download image', 'elementor-addon' ),
			'play'           => __( 'Start slideshow', 'elementor-addon' ),
			'pause'          => __( 'Pause slideshow', 'elementor-addon' ),
			/* translators: 1: current image number, 2: total number of images */
			'counter'        => __( '%1 / %2', 'elementor-addon' ),
			/* translators: %d: image number */
			'thumb'          => __( 'Show image %d', 'elementor-addon' ),
			'open'           => __( 'Open image', 'elementor-addon' ),
			'error'          => __( 'This image could not be loaded.', 'elementor-addon' ),
		);

		wp_add_inline_script(
			self::SCRIPT,
			'window.imagintLightboxI18n=' . wp_json_encode( $strings ) . ';',
			'before'
		);
	}
}
