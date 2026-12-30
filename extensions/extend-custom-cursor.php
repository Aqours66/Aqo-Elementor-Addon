<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagint Custom Cursor
 *
 * A custom mouse cursor you turn on per element, in Advanced > Custom Cursor of any widget or
 * container. It only shows while the mouse is over that element:
 *  - a dot that sticks to the pointer
 *  - a follower (ring or filled circle) that trails behind it with a smooth delay
 *  - an optional blend mode (e.g. "Difference" inverts whatever is under the cursor)
 *  - hover states: the follower grows over links and buttons, and any element inside can pick
 *    its own state (grow, shrink, text label, image or icon, hide, or the normal browser cursor)
 *
 * The look (sizes, colours, blend, delay) is set on the element that turns the cursor on, so
 * everything is in one place. Put it on a top container to cover a whole section or page.
 *
 * It only runs for visitors with a mouse (never on touch screens), never inside the Elementor
 * editor, and the markup is a few empty elements printed in the footer, only on pages that use it.
 */
class Imagint_Extend_Custom_Cursor {

	const STYLE_HANDLE  = 'imagint-custom-cursor-style';
	const SCRIPT_HANDLE = 'imagint-custom-cursor-script';

	/** @var bool Whether an element on this page turned the cursor on. */
	private $used = false;

	public function __construct() {
		// Per-element controls: widgets and containers.
		add_action( 'elementor/element/common/section_custom_css_pro/after_section_end', array( $this, 'register_controls' ), 999, 2 );
		add_action( 'elementor/element/after_section_end', array( $this, 'register_container_controls' ), 999, 2 );
		add_action( 'elementor/frontend/before_render', array( $this, 'add_attributes' ) );

		// The cursor markup (printed only when an element on the page uses it).
		add_action( 'wp_footer', array( $this, 'render' ), 5 );
	}

	/** Never inside the Elementor editor or its preview. */
	private function in_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	private function is_active() {
		return ! is_admin() && ! $this->in_editor() && ! is_customize_preview();
	}

	/* ---------------------------------------------------------------
	 * Front end
	 * ------------------------------------------------------------- */

	private function enqueue_assets() {
		wp_enqueue_style( self::STYLE_HANDLE, Assets_Loader::url( 'assets/custom-cursor/custom-cursor.css' ), array(), Assets_Loader::version( 'assets/custom-cursor/custom-cursor.css' ) );
		wp_enqueue_script( self::SCRIPT_HANDLE, Assets_Loader::url( 'assets/custom-cursor/custom-cursor.js' ), array(), Assets_Loader::version( 'assets/custom-cursor/custom-cursor.js' ), true );
	}

	public function render() {
		if ( ! $this->used || ! $this->is_active() ) {
			return;
		}

		// Empty markup: the look comes from the element the mouse is over (data attributes read by the script).
		echo '<div class="imagint-cursor imagint-cursor--ring" aria-hidden="true"><div class="imagint-cursor__dot"><span></span></div><div class="imagint-cursor__follower"><span class="imagint-cursor__ring"></span><span class="imagint-cursor__label"></span><span class="imagint-cursor__media"></span></div></div>';
	}

	/** The element turns the cursor on: its look becomes data attributes the script reads. */
	private function add_zone_attributes( $element ) {
		$num = function ( $key, $min, $max, $default ) use ( $element ) {
			$v = $element->get_settings( $key );
			return ( '' !== $v && is_numeric( $v ) ) ? max( $min, min( $max, (float) $v ) ) : $default;
		};
		$hex = function ( $key, $default ) use ( $element ) {
			$v = $element->get_settings( $key );
			return ( is_string( $v ) && preg_match( '/^#[0-9a-fA-F]{3,8}$/', $v ) ) ? $v : $default;
		};

		$ring_style = $element->get_settings( 'imagint_cursor_ring_style' );
		$ring_style = in_array( $ring_style, array( 'ring', 'filled', 'none' ), true ) ? $ring_style : 'ring';
		$blend      = $element->get_settings( 'imagint_cursor_blend' );
		$blend      = array_key_exists( $blend, Admin_Menu::cursor_blend_modes() ) ? $blend : 'difference';

		$attrs = array(
			'data-imagint-cursor-on' => 'yes',
			'data-cc-dot'            => (string) (int) $num( 'imagint_cursor_dot_size', 0, 40, 8 ),
			'data-cc-dot-color'      => $hex( 'imagint_cursor_dot_color', '#ffffff' ),
			'data-cc-ring-style'     => $ring_style,
			'data-cc-ring'           => (string) (int) $num( 'imagint_cursor_ring_size', 16, 120, 40 ),
			'data-cc-ring-border'    => (string) (int) $num( 'imagint_cursor_ring_border', 1, 6, 2 ),
			'data-cc-ring-color'     => $hex( 'imagint_cursor_ring_color', '#ffffff' ),
			'data-cc-blend'          => $blend,
			'data-cc-delay'          => (string) $num( 'imagint_cursor_delay', 0, 10, 4 ),
			'data-cc-hover'          => 'yes' === $element->get_settings( 'imagint_cursor_hover_grow' ) ? 'yes' : 'no',
			'data-cc-hover-scale'    => (string) round( $num( 'imagint_cursor_hover_scale', 1, 5, 1.8 ), 1 ),
			'data-cc-hide-native'    => 'yes' === $element->get_settings( 'imagint_cursor_hide_native' ) ? 'yes' : 'no',
		);
		foreach ( $attrs as $name => $value ) {
			$element->add_render_attribute( '_wrapper', $name, $value );
		}

		if ( ! $this->used ) {
			$this->used = true;
			$this->enqueue_assets();
		}
	}

	/** Puts the chosen hover state on the element so the script can read it. */
	public function add_attributes( $element ) {
		if ( ! $this->is_active() ) {
			return;
		}

		if ( 'yes' === $element->get_settings( 'imagint_cursor_enable' ) ) {
			$this->add_zone_attributes( $element );
		}

		$state = $element->get_settings( 'imagint_cursor_state' );
		if ( ! in_array( $state, array( 'grow', 'shrink', 'text', 'media', 'hide', 'native' ), true ) ) {
			return;
		}

		$element->add_render_attribute( '_wrapper', 'data-imagint-cursor', $state );

		if ( 'text' === $state ) {
			$text = trim( wp_strip_all_tags( (string) $element->get_settings( 'imagint_cursor_text' ) ) );
			$element->add_render_attribute( '_wrapper', 'data-imagint-cursor-text', $text );
		}

		if ( 'media' === $state ) {
			$this->add_media_attributes( $element );
		}

		if ( in_array( $state, array( 'grow', 'shrink', 'text', 'media' ), true ) ) {
			$scale = $element->get_settings( 'imagint_cursor_scale' );
			if ( '' !== $scale && is_numeric( $scale ) ) {
				$element->add_render_attribute( '_wrapper', 'data-imagint-cursor-scale', (string) max( 0.2, min( 8, (float) $scale ) ) );
			}
		}

		if ( in_array( $state, array( 'grow', 'shrink', 'text', 'media' ), true ) ) {
			$color = $element->get_settings( 'imagint_cursor_color' );
			if ( is_string( $color ) && preg_match( '/^#[0-9a-fA-F]{3,8}$/', $color ) ) {
				$element->add_render_attribute( '_wrapper', 'data-imagint-cursor-color', $color );
			}
		}
	}

	/** Image or icon shown in the cursor: becomes data attributes the script reads. */
	private function add_media_attributes( $element ) {
		$type = $element->get_settings( 'imagint_cursor_media_type' );
		$size = $element->get_settings( 'imagint_cursor_media_size' );
		$size = ( '' !== $size && is_numeric( $size ) ) ? max( 8, min( 400, (int) $size ) ) : 32;

		$element->add_render_attribute( '_wrapper', 'data-imagint-cursor-size', (string) $size );

		if ( 'yes' === $element->get_settings( 'imagint_cursor_media_ring' ) ) {
			$element->add_render_attribute( '_wrapper', 'data-imagint-cursor-ring', 'yes' );
		}

		if ( 'image' === $type ) {
			$image = $element->get_settings( 'imagint_cursor_image' );
			$url   = ( is_array( $image ) && ! empty( $image['url'] ) ) ? esc_url_raw( $image['url'] ) : '';
			if ( $url ) {
				$element->add_render_attribute( '_wrapper', 'data-imagint-cursor-image', $url );
			}
			return;
		}

		$icon = $element->get_settings( 'imagint_cursor_icon' );
		if ( ! is_array( $icon ) || empty( $icon['value'] ) ) {
			return;
		}

		// An uploaded SVG is shown as an image; a font icon is shown as an icon.
		if ( is_array( $icon['value'] ) ) {
			$url = ! empty( $icon['value']['url'] ) ? esc_url_raw( $icon['value']['url'] ) : '';
			if ( $url ) {
				$element->add_render_attribute( '_wrapper', 'data-imagint-cursor-image', $url );
			}
			return;
		}

		$class = trim( preg_replace( '/[^A-Za-z0-9_\- ]/', '', (string) $icon['value'] ) );
		if ( '' === $class ) {
			return;
		}
		$element->add_render_attribute( '_wrapper', 'data-imagint-cursor-icon', $class );

		$icon_color = $element->get_settings( 'imagint_cursor_icon_color' );
		if ( is_string( $icon_color ) && preg_match( '/^#[0-9a-fA-F]{3,8}$/', $icon_color ) ) {
			$element->add_render_attribute( '_wrapper', 'data-imagint-cursor-icon-color', $icon_color );
		}

		// Make sure the icon font is on the page (Elementor only loads what its own widgets use).
		$library = isset( $icon['library'] ) ? (string) $icon['library'] : '';
		$handles = array(
			'fa-solid'   => array( 'elementor-icons-shared-0', 'elementor-icons-fa-solid' ),
			'fa-regular' => array( 'elementor-icons-shared-0', 'elementor-icons-fa-regular' ),
			'fa-brands'  => array( 'elementor-icons-shared-0', 'elementor-icons-fa-brands' ),
			'eicons'     => array( 'elementor-icons' ),
		);
		if ( isset( $handles[ $library ] ) ) {
			foreach ( $handles[ $library ] as $handle ) {
				if ( wp_style_is( $handle, 'registered' ) ) {
					wp_enqueue_style( $handle );
				}
			}
		}
	}

	/* ---------------------------------------------------------------
	 * Elementor controls (Advanced > Custom Cursor)
	 * ------------------------------------------------------------- */

	public function register_container_controls( $element, $section_id ) {
		if ( 'container' !== $element->get_name() ) {
			return;
		}
		if ( ! in_array( $section_id, array( 'section_custom_css_pro', 'section_custom_css' ), true ) ) {
			return;
		}

		$this->register_controls( $element, $section_id );
	}

	public function register_controls( $element, $args ) {
		// Register only once per element.
		if ( ! empty( $element->get_controls( 'imagint_cursor_state' ) ) ) {
			return;
		}

		$manager = \Elementor\Controls_Manager::class;

		$element->start_controls_section(
			'imagint_cursor_section',
			array(
				'label' => __( 'Custom Cursor', 'elementor-addon' ),
				'tab'   => $manager::TAB_ADVANCED,
			)
		);

		$on = array( 'imagint_cursor_enable' => 'yes' );

		$element->add_control(
			'imagint_cursor_enable',
			array(
				'label'        => __( 'Use a custom cursor here', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Replaces the mouse pointer while it is over this element and everything inside it. To cover a whole page, switch it on for the top container. It does not show inside the Elementor editor: open the page to see it.', 'elementor-addon' ),
			)
		);

		$element->add_control(
			'imagint_cursor_dot_size',
			array(
				'label'       => __( 'Dot size (px)', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 0,
				'max'         => 40,
				'step'        => 1,
				'default'     => 8,
				'description' => __( '0 = no dot.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_cursor_dot_color',
			array(
				'label'     => __( 'Dot color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'default'   => '#ffffff',
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_cursor_ring_style',
			array(
				'label'     => __( 'Follower style', 'elementor-addon' ),
				'type'      => $manager::SELECT,
				'default'   => 'ring',
				'options'   => array(
					'ring'   => __( 'Ring', 'elementor-addon' ),
					'filled' => __( 'Filled circle', 'elementor-addon' ),
					'none'   => __( 'None (dot only)', 'elementor-addon' ),
				),
				'condition' => $on,
			)
		);

		$element->add_control(
			'imagint_cursor_ring_size',
			array(
				'label'     => __( 'Follower size (px)', 'elementor-addon' ),
				'type'      => $manager::NUMBER,
				'min'       => 16,
				'max'       => 120,
				'step'      => 1,
				'default'   => 40,
				'condition' => $on + array( 'imagint_cursor_ring_style!' => 'none' ),
			)
		);

		$element->add_control(
			'imagint_cursor_ring_border',
			array(
				'label'     => __( 'Ring thickness (px)', 'elementor-addon' ),
				'type'      => $manager::NUMBER,
				'min'       => 1,
				'max'       => 6,
				'step'      => 1,
				'default'   => 2,
				'condition' => $on + array( 'imagint_cursor_ring_style' => 'ring' ),
			)
		);

		$element->add_control(
			'imagint_cursor_ring_color',
			array(
				'label'     => __( 'Follower color', 'elementor-addon' ),
				'type'      => $manager::COLOR,
				'default'   => '#ffffff',
				'condition' => $on + array( 'imagint_cursor_ring_style!' => 'none' ),
			)
		);

		$element->add_control(
			'imagint_cursor_blend',
			array(
				'label'       => __( 'Blend mode', 'elementor-addon' ),
				'type'        => $manager::SELECT,
				'default'     => 'difference',
				'options'     => Admin_Menu::cursor_blend_modes(),
				'description' => __( 'With Difference and a white cursor, the cursor shows up on both light and dark backgrounds.', 'elementor-addon' ),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'imagint_cursor_delay',
			array(
				'label'       => __( 'Follower delay', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 0,
				'max'         => 10,
				'step'        => 1,
				'default'     => 4,
				'description' => __( '0 = the follower sticks to the dot, 10 = very lazy.', 'elementor-addon' ),
				'condition'   => $on + array( 'imagint_cursor_ring_style!' => 'none' ),
			)
		);

		$element->add_control(
			'imagint_cursor_hover_grow',
			array(
				'label'        => __( 'Grow over links and buttons', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $on,
			)
		);

		$element->add_control(
			'imagint_cursor_hover_scale',
			array(
				'label'       => __( 'Grow size (times)', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 1,
				'max'         => 5,
				'step'        => 0.1,
				'default'     => 1.8,
				'condition'   => $on + array( 'imagint_cursor_hover_grow' => 'yes' ),
			)
		);

		$element->add_control(
			'imagint_cursor_hide_native',
			array(
				'label'        => __( 'Hide the normal arrow cursor', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Text fields, video players and embedded frames always keep the normal cursor.', 'elementor-addon' ),
				'condition'    => $on,
			)
		);

		$element->add_control(
			'imagint_cursor_state',
			array(
				'label'       => __( 'Cursor over this element', 'elementor-addon' ),
				'type'        => $manager::SELECT,
				'default'     => '',
				'options'     => array(
					''       => __( 'Default', 'elementor-addon' ),
					'grow'   => __( 'Grow', 'elementor-addon' ),
					'shrink' => __( 'Shrink', 'elementor-addon' ),
					'text'   => __( 'Show a text label', 'elementor-addon' ),
					'media'  => __( 'Show an image or icon', 'elementor-addon' ),
					'hide'   => __( 'Hide the cursor', 'elementor-addon' ),
					'native' => __( 'Normal browser cursor', 'elementor-addon' ),
				),
				'description' => __( 'Only works inside an element that has "Use a custom cursor here" switched on (this one or a parent). Pick how the cursor changes while it is over this element.', 'elementor-addon' ),
			)
		);

		$element->add_control(
			'imagint_cursor_text',
			array(
				'label'       => __( 'Label', 'elementor-addon' ),
				'type'        => $manager::TEXT,
				'default'     => __( 'View', 'elementor-addon' ),
				'condition'   => array( 'imagint_cursor_state' => 'text' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$media = array( 'imagint_cursor_state' => 'media' );

		$element->add_control(
			'imagint_cursor_media_type',
			array(
				'label'     => __( 'Show', 'elementor-addon' ),
				'type'      => $manager::CHOOSE,
				'default'   => 'icon',
				'toggle'    => false,
				'options'   => array(
					'icon'  => array(
						'title' => __( 'Icon', 'elementor-addon' ),
						'icon'  => 'eicon-star',
					),
					'image' => array(
						'title' => __( 'Image', 'elementor-addon' ),
						'icon'  => 'eicon-image',
					),
				),
				'condition' => $media,
			)
		);

		$element->add_control(
			'imagint_cursor_icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => $manager::ICONS,
				'default'     => array(
					'value'   => 'fas fa-arrow-right',
					'library' => 'fa-solid',
				),
				'skin'        => 'inline',
				'label_block' => false,
				'condition'   => $media + array( 'imagint_cursor_media_type' => 'icon' ),
			)
		);

		$element->add_control(
			'imagint_cursor_icon_color',
			array(
				'label'       => __( 'Icon color', 'elementor-addon' ),
				'type'        => $manager::COLOR,
				'description' => __( 'Leave empty for white.', 'elementor-addon' ),
				'condition'   => $media + array( 'imagint_cursor_media_type' => 'icon' ),
			)
		);

		$element->add_control(
			'imagint_cursor_image',
			array(
				'label'       => __( 'Image', 'elementor-addon' ),
				'type'        => $manager::MEDIA,
				'description' => __( 'PNG, SVG or GIF with a transparent background works best.', 'elementor-addon' ),
				'condition'   => $media + array( 'imagint_cursor_media_type' => 'image' ),
			)
		);

		$element->add_control(
			'imagint_cursor_media_size',
			array(
				'label'       => __( 'Size (px)', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 8,
				'max'         => 400,
				'step'        => 1,
				'placeholder' => '32',
				'condition'   => $media,
			)
		);

		$element->add_control(
			'imagint_cursor_media_ring',
			array(
				'label'        => __( 'Keep the circle behind it', 'elementor-addon' ),
				'type'         => $manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => $media,
			)
		);

		$element->add_control(
			'imagint_cursor_scale',
			array(
				'label'       => __( 'Follower size (times)', 'elementor-addon' ),
				'type'        => $manager::NUMBER,
				'min'         => 0.2,
				'max'         => 8,
				'step'        => 0.1,
				'placeholder' => '1.8',
				'description' => __( 'Leave empty for the default: the "Grow size" when growing, 0.5 when shrinking, 2.6 for a label, 1.6 for an image or icon with the circle.', 'elementor-addon' ),
				'condition'   => array( 'imagint_cursor_state' => array( 'grow', 'shrink', 'text', 'media' ) ),
			)
		);

		$element->add_control(
			'imagint_cursor_color',
			array(
				'label'       => __( 'Circle color over this element', 'elementor-addon' ),
				'type'        => $manager::COLOR,
				'description' => __( 'Leave empty to keep the follower color of the cursor.', 'elementor-addon' ),
				'condition'   => array( 'imagint_cursor_state' => array( 'grow', 'shrink', 'text', 'media' ) ),
			)
		);

		$element->end_controls_section();
	}
}

new Imagint_Extend_Custom_Cursor();
