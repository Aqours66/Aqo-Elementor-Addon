<?php
/**
 * Nav Menu Widget
 *
 * Shows a WordPress menu (Appearance > Menus) as a horizontal or vertical
 * navigation with dropdown sub menus, hover effects and a hamburger mobile
 * menu (dropdown or slide-in panel).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Walker that adds a real <button> next to every parent link so sub menus can
 * be opened with touch, mouse and keyboard.
 */
if ( ! class_exists( 'Imagint_Nav_Walker' ) ) {
	class Imagint_Nav_Walker extends Walker_Nav_Menu {

		public function start_lvl( &$output, $depth = 0, $args = null ) {
			$output .= '<ul class="sub-menu imagint-nav__submenu imagint-nav__submenu--' . ( (int) $depth + 1 ) . '">';
		}

		public function end_lvl( &$output, $depth = 0, $args = null ) {
			$output .= '</ul>';
		}

		public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
			parent::start_el( $output, $data_object, $depth, $args, $current_object_id );

			$max = ( is_object( $args ) && isset( $args->depth ) ) ? (int) $args->depth : 0;

			if ( $this->has_children && ( 0 === $max || $max > $depth + 1 ) ) {
				$icon   = ( is_object( $args ) && isset( $args->imagint_icon ) ) ? $args->imagint_icon : 'chevron';
				$closed = ( is_object( $args ) && ! empty( $args->imagint_icon_closed ) ) ? $args->imagint_icon_closed : '';
				$open   = ( is_object( $args ) && ! empty( $args->imagint_icon_open ) ) ? $args->imagint_icon_open : '';
				$title  = isset( $data_object->title ) ? $data_object->title : '';

				$output .= self::toggle_button( $title, $icon, $closed, $open );
			}
		}

		/**
		 * The <button> that opens a sub menu. Shared with the manual menu so both
		 * menu sources produce the same markup.
		 */
		public static function toggle_button( $title, $icon = 'chevron', $closed = '', $open = '' ) {
			if ( 'custom' === $icon && '' !== $closed ) {
				$inner = '<span class="imagint-nav__icon imagint-nav__icon--closed imagint-nav__custom">' . $closed . '</span>';
				if ( '' !== $open ) {
					$inner .= '<span class="imagint-nav__icon imagint-nav__icon--open imagint-nav__custom">' . $open . '</span>';
				}
			} elseif ( 'plus' === $icon ) {
				$inner = '<span class="imagint-nav__icon imagint-nav__icon--closed"><svg viewBox="0 0 12 12" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M1.5 6h9"/><path class="imagint-nav__plus-v" d="M6 1.5v9"/></svg></span>';
			} else {
				$inner = '<span class="imagint-nav__icon imagint-nav__icon--closed"><svg viewBox="0 0 12 12" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 4.2l4 4 4-4"/></svg></span>';
			}

			$title = wp_strip_all_tags( (string) $title );

			return '<button type="button" class="imagint-nav__sub-toggle" aria-expanded="false" aria-label="'
				. esc_attr( sprintf( /* translators: %s: menu item title */ __( 'Toggle sub menu: %s', 'elementor-addon' ), $title ) )
				. '">' . $inner . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
}

class Elementor_Nav_Menu_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_nav_menu';
	}

	public function get_title() {
		return __( 'Nav Menu', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-nav-menu';
	}

	public function get_keywords() {
		return array( 'nav', 'menu', 'navigation', 'header', 'hamburger', 'mega', 'dropdown', 'links' );
	}

	public function get_script_depends(): array {
		return array( 'nav-menu-script' );
	}

	public function get_style_depends(): array {
		return array( 'nav-menu-style' );
	}

	/**
	 * Render an Elementor icon (font icon or uploaded SVG) to a string.
	 */
	private function get_icon_html( $icon ) {
		if ( empty( $icon ) || empty( $icon['value'] ) ) {
			return '';
		}
		ob_start();
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
		return trim( ob_get_clean() );
	}

	/**
	 * Menus created in Appearance > Menus (slug => name).
	 */
	private function get_available_menus() {
		$options = array();
		$menus   = wp_get_nav_menus();

		if ( is_array( $menus ) ) {
			foreach ( $menus as $menu ) {
				$options[ $menu->slug ] = $menu->name;
			}
		}

		return $options;
	}

	/**
	 * Max-width (px) of the screens that get the hamburger menu.
	 * Uses the site's real Elementor breakpoints when available.
	 */
	private function get_breakpoint_px( $key ) {
		$fallback = 'tablet' === $key ? 1024 : 767;

		try {
			$breakpoints = \Elementor\Plugin::$instance->breakpoints;
			if ( $breakpoints && method_exists( $breakpoints, 'get_active_breakpoints' ) ) {
				$bp = $breakpoints->get_active_breakpoints( 'tablet' === $key ? 'tablet' : 'mobile' );
				if ( $bp && method_exists( $bp, 'get_value' ) ) {
					$value = (int) $bp->get_value();
					if ( $value > 0 ) {
						return $value;
					}
				}
			}
		} catch ( \Throwable $e ) {
			return $fallback;
		}

		return $fallback;
	}

	protected function register_controls() {

		/* =====================================================
		 * CONTENT: Menu
		 * =================================================== */
		$this->start_controls_section(
			'section_menu',
			array(
				'label' => __( 'Menu', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'menu_source',
			array(
				'label'   => __( 'Menu Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'wp',
				'options' => array(
					'wp'     => __( 'WordPress menu (Appearance → Menus)', 'elementor-addon' ),
					'manual' => __( 'Manual (type the items here)', 'elementor-addon' ),
				),
			)
		);

		$menus = $this->get_available_menus();

		if ( ! empty( $menus ) ) {
			$this->add_control(
				'menu',
				array(
					'label'       => __( 'Menu', 'elementor-addon' ),
					'type'        => Controls_Manager::SELECT,
					'options'     => $menus,
					'default'     => array_keys( $menus )[0],
					'condition'   => array( 'menu_source' => 'wp' ),
					'save_default' => true,
					'description' => sprintf(
						/* translators: %s: link to the menus screen */
						__( 'Go to the %s to create or edit menus.', 'elementor-addon' ),
						'<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" target="_blank" rel="noopener">' . __( 'Menus screen', 'elementor-addon' ) . '</a>'
					),
				)
			);
		} else {
			$this->add_control(
				'menu_notice',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => sprintf(
						/* translators: %s: link to the menus screen */
						__( 'There are no menus yet. Go to the %s to create one, then reload the editor.', 'elementor-addon' ),
						'<a href="' . esc_url( admin_url( 'nav-menus.php?action=edit&menu=0' ) ) . '" target="_blank" rel="noopener">' . __( 'Menus screen', 'elementor-addon' ) . '</a>'
					),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
					'condition'       => array( 'menu_source' => 'wp' ),
				)
			);
		}

		$repeater = new Repeater();

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Menu item', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com  or  #section',
				'default'     => array( 'url' => '' ),
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Leave empty for an item that only opens its sub menu.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'level',
			array(
				'label'   => __( 'Level', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '1',
				'options' => array(
					'1' => __( 'Top level', 'elementor-addon' ),
					'2' => __( 'Sub menu item (under the item above)', 'elementor-addon' ),
					'3' => __( 'Sub sub menu item', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'manual_items',
			array(
				'label'       => __( 'Menu Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'title' => __( 'Home', 'elementor-addon' ),
						'link'  => array( 'url' => home_url( '/' ) ),
						'level' => '1',
					),
					array(
						'title' => __( 'Services', 'elementor-addon' ),
						'link'  => array( 'url' => '' ),
						'level' => '1',
					),
					array(
						'title' => __( 'Design', 'elementor-addon' ),
						'link'  => array( 'url' => '#' ),
						'level' => '2',
					),
					array(
						'title' => __( 'Development', 'elementor-addon' ),
						'link'  => array( 'url' => '#' ),
						'level' => '2',
					),
					array(
						'title' => __( 'Contact', 'elementor-addon' ),
						'link'  => array( 'url' => '#' ),
						'level' => '1',
					),
				),
				'title_field' => '{{{ ( level > 1 ? "— ".repeat( level - 1 ) : "" ) + title }}}',
				'condition'   => array( 'menu_source' => 'manual' ),
			)
		);

		$this->add_control(
			'manual_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'To make a sub menu, add an item and set its Level to "Sub menu item". It goes under the closest item above it that has a lower level.', 'elementor-addon' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				'condition'       => array( 'menu_source' => 'manual' ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Horizontal', 'elementor-addon' ),
					'vertical'   => __( 'Vertical (sub menus open inline)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'depth',
			array(
				'label'   => __( 'Menu Levels', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '0',
				'options' => array(
					'0' => __( 'All levels', 'elementor-addon' ),
					'1' => __( 'Top level only', 'elementor-addon' ),
					'2' => __( '2 levels', 'elementor-addon' ),
					'3' => __( '3 levels', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'pointer',
			array(
				'label'        => __( 'Hover Effect', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'underline',
				'separator'    => 'before',
				'options'      => array(
					'none'        => __( 'None', 'elementor-addon' ),
					'text'        => __( 'Text color only', 'elementor-addon' ),
					'underline'   => __( 'Underline', 'elementor-addon' ),
					'overline'    => __( 'Overline', 'elementor-addon' ),
					'double-line' => __( 'Double line', 'elementor-addon' ),
					'framed'      => __( 'Frame', 'elementor-addon' ),
					'background'  => __( 'Background', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'pointer_animation',
			array(
				'label'     => __( 'Effect Animation', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'slide',
				'options'   => array(
					'fade'  => __( 'Fade', 'elementor-addon' ),
					'slide' => __( 'Slide', 'elementor-addon' ),
					'grow'  => __( 'Grow', 'elementor-addon' ),
					'none'  => __( 'None', 'elementor-addon' ),
				),
				'condition' => array(
					'pointer!' => array( 'none', 'text' ),
				),
			)
		);

		$this->add_control(
			'pointer_active',
			array(
				'label'        => __( 'Keep Effect On Current Page', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'pointer!' => array( 'none', 'text' ),
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Sub menu
		 * =================================================== */
		$this->start_controls_section(
			'section_submenu',
			array(
				'label' => __( 'Sub Menu', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'submenu_trigger',
			array(
				'label'     => __( 'Open Sub Menu', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'hover',
				'options'   => array(
					'hover' => __( 'On hover', 'elementor-addon' ),
					'click' => __( 'On click', 'elementor-addon' ),
				),
				'condition' => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_control(
			'submenu_icon',
			array(
				'label'       => __( 'Sub Menu Indicator', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'chevron',
				'options'     => array(
					'chevron' => __( 'Chevron', 'elementor-addon' ),
					'plus'    => __( 'Plus / Minus', 'elementor-addon' ),
					'custom'  => __( 'Custom icon', 'elementor-addon' ),
					'none'    => __( 'None (desktop menu bar only)', 'elementor-addon' ),
				),
				'description' => __( 'The mobile menu always shows an indicator so sub menus can be opened.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'submenu_icon_closed',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'default'     => array(
					'value'   => 'fas fa-angle-down',
					'library' => 'fa-solid',
				),
				'skin'        => 'inline',
				'label_block' => false,
				'condition'   => array( 'submenu_icon' => 'custom' ),
			)
		);

		$this->add_control(
			'submenu_icon_open',
			array(
				'label'       => __( 'Icon When Open', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Optional. Leave empty to flip the icon upside down when open.', 'elementor-addon' ),
				'condition'   => array( 'submenu_icon' => 'custom' ),
			)
		);

		$this->add_control(
			'submenu_animation',
			array(
				'label'     => __( 'Sub Menu Animation', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'slide',
				'options'   => array(
					'fade'  => __( 'Fade', 'elementor-addon' ),
					'slide' => __( 'Fade + slide up', 'elementor-addon' ),
					'none'  => __( 'None', 'elementor-addon' ),
				),
				'condition' => array( 'layout' => 'horizontal' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Responsive / mobile menu
		 * =================================================== */
		$this->start_controls_section(
			'section_mobile',
			array(
				'label' => __( 'Mobile Menu', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'breakpoint',
			array(
				'label'   => __( 'Show Hamburger On', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'tablet',
				'options' => array(
					'mobile' => __( 'Mobile', 'elementor-addon' ),
					'tablet' => __( 'Mobile & Tablet', 'elementor-addon' ),
					'always' => __( 'All screens', 'elementor-addon' ),
					'none'   => __( 'Never (always show full menu)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'mobile_style',
			array(
				'label'     => __( 'Menu Opens As', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'dropdown',
				'options'   => array(
					'dropdown' => __( 'Dropdown under the button', 'elementor-addon' ),
					'slide'    => __( 'Slide-in panel', 'elementor-addon' ),
				),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'slide_side',
			array(
				'label'     => __( 'Panel Side', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'left',
				'options'   => array(
					'left'  => __( 'Left', 'elementor-addon' ),
					'right' => __( 'Right', 'elementor-addon' ),
				),
				'condition' => array(
					'breakpoint!'  => 'none',
					'mobile_style' => 'slide',
				),
			)
		);

		$this->add_control(
			'toggle_icon_style',
			array(
				'label'     => __( 'Button Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'bars',
				'options'   => array(
					'bars'   => __( 'Animated bars', 'elementor-addon' ),
					'custom' => __( 'Custom icon', 'elementor-addon' ),
				),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'toggle_icon',
			array(
				'label'       => __( 'Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'default'     => array(
					'value'   => 'fas fa-bars',
					'library' => 'fa-solid',
				),
				'skin'        => 'inline',
				'label_block' => false,
				'condition'   => array(
					'breakpoint!'       => 'none',
					'toggle_icon_style' => 'custom',
				),
			)
		);

		$this->add_control(
			'toggle_icon_open',
			array(
				'label'       => __( 'Icon When Open', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'default'     => array(
					'value'   => 'fas fa-times',
					'library' => 'fa-solid',
				),
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Optional. Leave empty to keep the same icon.', 'elementor-addon' ),
				'condition'   => array(
					'breakpoint!'       => 'none',
					'toggle_icon_style' => 'custom',
				),
			)
		);

		$this->add_control(
			'close_icon',
			array(
				'label'       => __( 'Close Icon (slide-in panel)', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Optional. Leave empty for the default X.', 'elementor-addon' ),
				'condition'   => array(
					'breakpoint!'  => 'none',
					'mobile_style' => 'slide',
				),
			)
		);

		$this->add_control(
			'toggle_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'placeholder' => __( 'Optional, e.g. Menu', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'toggle_align',
			array(
				'label'     => __( 'Button Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'default'   => 'flex-end',
				'selectors' => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-toggle-justify: {{VALUE}};',
				),
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Menu items (desktop)
		 * =================================================== */
		$d = '{{WRAPPER}} .imagint-nav:not(.imagint-nav--mobile)';
		$m = '{{WRAPPER}} .imagint-nav--mobile';

		$this->start_controls_section(
			'section_style_items',
			array(
				'label' => __( 'Menu Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'item_typography',
				'selector' => '{{WRAPPER}} .imagint-nav__list > li > a',
			)
		);

		$this->start_controls_tabs( 'tabs_item_color' );

		$this->start_controls_tab(
			'tab_item_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'item_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .imagint-nav__list > li > a, ' . $d . ' .imagint-nav__list > li > .imagint-nav__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_item_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'item_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .imagint-nav__list > li:hover > a, '
					. $d . ' .imagint-nav__list > li:focus-within > a, '
					. $d . ' .imagint-nav__list > li:hover > .imagint-nav__sub-toggle, '
					. $d . ' .imagint-nav__list > li:focus-within > .imagint-nav__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_item_active',
			array( 'label' => __( 'Active', 'elementor-addon' ) )
		);

		$this->add_control(
			'item_color_active',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .imagint-nav__list > li.current-menu-item > a, '
					. $d . ' .imagint-nav__list > li.current-menu-ancestor > a, '
					. $d . ' .imagint-nav__list > li.current-menu-item > .imagint-nav__sub-toggle, '
					. $d . ' .imagint-nav__list > li.current-menu-ancestor > .imagint-nav__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'item_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'separator'  => 'before',
				'selectors'  => array(
					$d . ' .imagint-nav__list > li > a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => __( 'Space Between Items', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 100 ),
					'em' => array( 'min' => 0, 'max' => 6, 'step' => 0.1 ),
				),
				'selectors'  => array(
					$d . ' .imagint-nav__list' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'bar_align',
			array(
				'label'     => __( 'Menu Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start'    => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'        => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'      => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-right',
					),
					'space-between' => array(
						'title' => __( 'Spread', 'elementor-addon' ),
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-bar-justify: {{VALUE}};',
				),
				'condition' => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_responsive_control(
			'item_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-justify: {{VALUE}};',
				),
				'condition' => array( 'layout' => 'vertical' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Hover effect
		 * =================================================== */
		$this->start_controls_section(
			'section_style_pointer',
			array(
				'label'     => __( 'Hover Effect', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'pointer!' => array( 'none', 'text' ) ),
			)
		);

		$this->add_control(
			'pointer_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-pointer-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'pointer_size',
			array(
				'label'      => __( 'Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 1, 'max' => 20 ) ),
				'default'    => array( 'size' => 2, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-pointer-size: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'pointer' => array( 'underline', 'overline', 'double-line', 'framed' ) ),
			)
		);

		$this->add_control(
			'pointer_offset',
			array(
				'label'      => __( 'Distance From Text', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => -20, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-pointer-offset: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'pointer' => array( 'underline', 'overline', 'double-line' ) ),
			)
		);

		$this->add_control(
			'pointer_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-pointer-radius: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'pointer' => array( 'framed', 'background' ) ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Sub menu (desktop)
		 * =================================================== */
		$this->start_controls_section(
			'section_style_submenu',
			array(
				'label' => __( 'Sub Menu', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sub_typography',
				'selector' => '{{WRAPPER}} .imagint-nav .sub-menu a',
			)
		);

		$this->start_controls_tabs( 'tabs_sub_color' );

		$this->start_controls_tab(
			'tab_sub_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'sub_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .sub-menu a, ' . $d . ' .sub-menu .imagint-nav__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sub_bg_item',
			array(
				'label'     => __( 'Item Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .sub-menu li' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_sub_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'sub_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .sub-menu li:hover > a, '
					. $d . ' .sub-menu li:focus-within > a, '
					. $d . ' .sub-menu li:hover > .imagint-nav__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sub_bg_hover',
			array(
				'label'     => __( 'Item Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .sub-menu li:hover, ' . $d . ' .sub-menu li:focus-within' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_sub_active',
			array( 'label' => __( 'Active', 'elementor-addon' ) )
		);

		$this->add_control(
			'sub_color_active',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .sub-menu li.current-menu-item > a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'sub_bg_active',
			array(
				'label'     => __( 'Item Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .sub-menu li.current-menu-item' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'sub_padding',
			array(
				'label'      => __( 'Item Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'separator'  => 'before',
				'selectors'  => array(
					$d . ' .sub-menu a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'sub_divider_width',
			array(
				'label'      => __( 'Divider Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'selectors'  => array(
					$d . ' .sub-menu > li:not(:last-child)' => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'sub_divider_color',
			array(
				'label'     => __( 'Divider Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .sub-menu > li:not(:last-child)' => 'border-bottom-color: {{VALUE}};',
				),
				'condition' => array( 'sub_divider_width[size]!' => '' ),
			)
		);

		$this->add_control(
			'heading_sub_box',
			array(
				'label'     => __( 'Sub Menu Box', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_control(
			'sub_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .sub-menu' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_responsive_control(
			'sub_width',
			array(
				'label'      => __( 'Minimum Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 100, 'max' => 500 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-sub-width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_control(
			'sub_offset',
			array(
				'label'      => __( 'Distance From Menu Bar', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-sub-offset: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'sub_border',
				'selector'  => $d . ' .sub-menu',
				'condition' => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_responsive_control(
			'sub_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					$d . ' .sub-menu' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'  => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'sub_shadow',
				'selector'  => $d . ' .sub-menu',
				'condition' => array( 'layout' => 'horizontal' ),
			)
		);

		$this->add_responsive_control(
			'sub_indent',
			array(
				'label'      => __( 'Sub Menu Indent', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array(
					$d . '.imagint-nav--vertical .sub-menu' => 'padding-inline-start: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'layout' => 'vertical' ),
			)
		);

		$this->add_control(
			'heading_sub_icon',
			array(
				'label'     => __( 'Indicator', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'submenu_icon!' => 'none' ),
			)
		);

		$this->add_control(
			'sub_icon_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 6, 'max' => 30 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-icon-size: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'submenu_icon!' => 'none' ),
			)
		);

		$this->add_control(
			'sub_icon_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$d . ' .imagint-nav__sub-toggle' => 'color: {{VALUE}};',
				),
				'condition' => array( 'submenu_icon!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Hamburger button
		 * =================================================== */
		$this->start_controls_section(
			'section_style_toggle',
			array(
				'label'     => __( 'Hamburger Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'toggle_typography',
				'selector'  => '{{WRAPPER}} .imagint-nav__toggle-text',
				'condition' => array( 'toggle_text!' => '' ),
			)
		);

		$this->start_controls_tabs( 'tabs_toggle' );

		$this->start_controls_tab(
			'tab_toggle_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'toggle_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-nav__toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'toggle_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-nav__toggle' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_toggle_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'toggle_color_hover',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-nav__toggle:hover, {{WRAPPER}} .imagint-nav__toggle:focus-visible, {{WRAPPER}} .imagint-nav__toggle[aria-expanded="true"]' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'toggle_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-nav__toggle:hover, {{WRAPPER}} .imagint-nav__toggle:focus-visible, {{WRAPPER}} .imagint-nav__toggle[aria-expanded="true"]' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'toggle_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 60 ) ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-toggle-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'toggle_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav__toggle' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'toggle_border',
				'selector' => '{{WRAPPER}} .imagint-nav__toggle',
			)
		);

		$this->add_responsive_control(
			'toggle_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav__toggle' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * STYLE: Mobile panel
		 * =================================================== */
		$this->start_controls_section(
			'section_style_panel',
			array(
				'label'     => __( 'Mobile Panel', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'breakpoint!' => 'none' ),
			)
		);

		$this->add_control(
			'panel_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$m . ' .imagint-nav__panel' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 200, 'max' => 800 ),
					'%'  => array( 'min' => 20, 'max' => 100 ),
					'vw' => array( 'min' => 20, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-panel-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					$m . ' .imagint-nav__panel-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					$m . ' .imagint-nav__panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'selector' => $m . ' .imagint-nav__panel',
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Overlay Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$m . ' .imagint-nav__overlay' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'mobile_style' => 'slide' ),
			)
		);

		$this->add_control(
			'close_color',
			array(
				'label'     => __( 'Close Button Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$m . ' .imagint-nav__close' => 'color: {{VALUE}};',
				),
				'condition' => array( 'mobile_style' => 'slide' ),
			)
		);

		$this->add_responsive_control(
			'close_size',
			array(
				'label'      => __( 'Close Button Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 60 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-nav' => '--imagint-close-size: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'mobile_style' => 'slide' ),
			)
		);

		$this->add_control(
			'heading_m_items',
			array(
				'label'     => __( 'Menu Items', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'm_item_typography',
				'selector' => $m . ' .imagint-nav__list > li > a',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'm_sub_typography',
				'label'    => __( 'Sub Menu Typography', 'elementor-addon' ),
				'selector' => $m . ' .sub-menu a',
			)
		);

		$this->start_controls_tabs( 'tabs_m_item' );

		$this->start_controls_tab(
			'tab_m_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'm_item_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$m . ' .imagint-nav__list a, ' . $m . ' .imagint-nav__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_m_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'm_item_color_hover',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$m . ' .imagint-nav__list li:hover > a, ' . $m . ' .imagint-nav__list li:hover > .imagint-nav__sub-toggle' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'm_item_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$m . ' .imagint-nav__list li:hover > a, ' . $m . ' .imagint-nav__list li:hover > .imagint-nav__sub-toggle' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_m_active',
			array( 'label' => __( 'Active', 'elementor-addon' ) )
		);

		$this->add_control(
			'm_item_color_active',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$m . ' .imagint-nav__list li.current-menu-item > a, ' . $m . ' .imagint-nav__list li.current-menu-ancestor > a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'm_item_bg_active',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$m . ' .imagint-nav__list li.current-menu-item > a, ' . $m . ' .imagint-nav__list li.current-menu-ancestor > a' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'm_item_padding',
			array(
				'label'      => __( 'Item Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'separator'  => 'before',
				'selectors'  => array(
					$m . ' .imagint-nav__list a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'm_sub_indent',
			array(
				'label'      => __( 'Sub Menu Indent', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array(
					$m . ' .sub-menu' => 'padding-inline-start: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'm_divider_width',
			array(
				'label'      => __( 'Divider Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 10 ) ),
				'selectors'  => array(
					$m . ' .imagint-nav__list li' => 'border-bottom-style: solid; border-bottom-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'm_divider_color',
			array(
				'label'     => __( 'Divider Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$m . ' .imagint-nav__list li' => 'border-bottom-color: {{VALUE}};',
				),
				'condition' => array( 'm_divider_width[size]!' => '' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Address of the page being shown, for marking the current menu item.
	 * Returns array( 'full' => host/path?query, 'path' => host/path ).
	 */
	private function current_page_keys() {
		$home  = wp_parse_url( home_url( '/' ) );
		$host  = isset( $home['host'] ) ? strtolower( $home['host'] ) : '';
		$uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared, never output.
		$parts = wp_parse_url( $uri );
		$path  = isset( $parts['path'] ) ? untrailingslashit( $parts['path'] ) : '';
		$query = isset( $parts['query'] ) ? $parts['query'] : '';

		return array(
			'full' => $host . $path . ( '' !== $query ? '?' . $query : '' ),
			'path' => $host . $path,
		);
	}

	/** Same shape as current_page_keys(), for a link typed in the widget. */
	private function link_key( $url ) {
		$url = trim( (string) $url );

		if ( '' === $url || '#' === $url[0] || preg_match( '#^(javascript|mailto|tel):#i', $url ) ) {
			return '';
		}

		$home = wp_parse_url( home_url( '/' ) );
		$host = isset( $home['host'] ) ? strtolower( $home['host'] ) : '';

		// "/about/" and "about/" mean a page of this site.
		if ( ! preg_match( '#^([a-z][a-z0-9+.-]*:)?//#i', $url ) ) {
			$url = '//' . $host . '/' . ltrim( $url, '/' );
		}

		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) ) {
			return '';
		}

		$path  = isset( $parts['path'] ) ? untrailingslashit( $parts['path'] ) : '';
		$query = isset( $parts['query'] ) ? $parts['query'] : '';

		return strtolower( $parts['host'] ) . $path . ( '' !== $query ? '?' . $query : '' );
	}

	/**
	 * The menu typed by hand in the widget, as the same <ul> markup that
	 * wp_nav_menu() + Imagint_Nav_Walker produce for a WordPress menu.
	 *
	 * @param array  $settings   Widget settings.
	 * @param string $list_id    id of the <ul>.
	 * @param int    $max_depth  0 = all levels (max 3), or 1 / 2 / 3.
	 * @param string $icon       Sub menu icon style.
	 * @param string $closed     Custom "closed" icon HTML.
	 * @param string $open       Custom "open" icon HTML.
	 * @return string
	 */
	private function build_manual_menu( array $settings, $list_id, $max_depth, $icon, $closed, $open ) {
		$items = isset( $settings['manual_items'] ) && is_array( $settings['manual_items'] ) ? $settings['manual_items'] : array();
		$limit = $max_depth > 0 ? min( 3, $max_depth ) : 3;

		// 1. Flat list -> kept items with a valid level (no skipped levels, no deeper than allowed).
		$kept = array();
		$prev = 0;

		foreach ( $items as $index => $item ) {
			$title = isset( $item['title'] ) ? trim( (string) $item['title'] ) : '';
			if ( '' === $title ) {
				continue;
			}

			$level = isset( $item['level'] ) ? (int) $item['level'] : 1;
			$level = max( 1, min( 3, $level ) );
			if ( $level > $prev + 1 ) {
				$level = $prev + 1;
			}
			if ( $level > $limit ) {
				continue;
			}

			$link = isset( $item['link'] ) && is_array( $item['link'] ) ? $item['link'] : array();

			$kept[] = array(
				'index'    => $index,
				'title'    => $title,
				'link'     => $link,
				'level'    => $level,
				'current'  => false,
				'ancestor' => false,
				'parent'   => false,
			);
			$prev = $level;
		}

		if ( empty( $kept ) ) {
			return '';
		}

		// 2. Which item is the page being shown, and which items contain it.
		$here = $this->current_page_keys();
		foreach ( $kept as $k => $row ) {
			$key = $this->link_key( isset( $row['link']['url'] ) ? $row['link']['url'] : '' );
			if ( '' !== $key && ( $key === $here['full'] || ( false === strpos( $key, '?' ) && $key === $here['path'] ) ) ) {
				$kept[ $k ]['current'] = true;
			}
		}
		foreach ( $kept as $k => $row ) {
			if ( ! $row['current'] ) {
				continue;
			}
			$want = $row['level'];
			for ( $j = $k - 1; $j >= 0 && $want > 1; $j-- ) {
				if ( $kept[ $j ]['level'] < $want ) {
					$kept[ $j ]['ancestor'] = true;
					if ( $want === $row['level'] ) {
						$kept[ $j ]['parent'] = true;
					}
					$want = $kept[ $j ]['level'];
				}
			}
		}

		// 3. Nested <ul> from the flat list.
		$html  = '<ul id="' . esc_attr( $list_id ) . '" class="imagint-nav__list">';
		$count = count( $kept );

		foreach ( $kept as $k => $row ) {
			$level = $row['level'];
			$next  = ( $k + 1 < $count ) ? $kept[ $k + 1 ]['level'] : 1;
			$has   = $next > $level;

			$classes = array( 'menu-item', 'menu-item-type-custom', 'menu-item-object-custom' );
			if ( $has ) {
				$classes[] = 'menu-item-has-children';
			}
			if ( $row['current'] ) {
				$classes[] = 'current-menu-item';
				$classes[] = 'current_page_item';
			}
			if ( $row['ancestor'] ) {
				$classes[] = 'current-menu-ancestor';
			}
			if ( $row['parent'] ) {
				$classes[] = 'current-menu-parent';
			}

			$attr = 'manual_link_' . $row['index'];
			if ( ! empty( $row['link']['url'] ) ) {
				$this->add_link_attributes( $attr, $row['link'] );
			} else {
				$this->add_render_attribute( $attr, 'href', '#' );
			}
			if ( $row['current'] ) {
				$this->add_render_attribute( $attr, 'aria-current', 'page' );
			}

			$html .= '<li class="' . esc_attr( implode( ' ', $classes ) ) . '">';
			$html .= '<a ' . $this->get_render_attribute_string( $attr ) . '>' . esc_html( $row['title'] ) . '</a>';

			if ( $has ) {
				$html .= Imagint_Nav_Walker::toggle_button( $row['title'], $icon, $closed, $open );
				$html .= '<ul class="sub-menu imagint-nav__submenu imagint-nav__submenu--' . (int) $level . '">';
			} else {
				$html .= '</li>';
				for ( $l = $level; $l > $next; $l-- ) {
					$html .= '</ul></li>';
				}
			}
		}

		return $html . '</ul>';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$is_edit  = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

		$source = ( isset( $settings['menu_source'] ) && 'manual' === $settings['menu_source'] ) ? 'manual' : 'wp';
		$menu   = isset( $settings['menu'] ) ? $settings['menu'] : '';

		if ( 'wp' === $source && '' === $menu ) {
			if ( $is_edit ) {
				echo '<div class="imagint-nav-notice">' . esc_html__( 'Nav Menu: choose a menu in the widget settings.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$layout     = 'vertical' === $settings['layout'] ? 'vertical' : 'horizontal';
		$icon       = in_array( $settings['submenu_icon'], array( 'chevron', 'plus', 'custom', 'none' ), true ) ? $settings['submenu_icon'] : 'chevron';
		$pointer    = in_array( $settings['pointer'], array( 'none', 'text', 'underline', 'overline', 'double-line', 'framed', 'background' ), true ) ? $settings['pointer'] : 'underline';
		$animation  = in_array( $settings['pointer_animation'], array( 'fade', 'slide', 'grow', 'none' ), true ) ? $settings['pointer_animation'] : 'slide';
		$sub_anim   = in_array( $settings['submenu_animation'], array( 'fade', 'slide', 'none' ), true ) ? $settings['submenu_animation'] : 'slide';
		$trigger    = ( 'horizontal' === $layout && 'click' === $settings['submenu_trigger'] ) ? 'click' : ( 'horizontal' === $layout ? 'hover' : 'click' );
		$mobile_sty = 'slide' === $settings['mobile_style'] ? 'slide' : 'dropdown';
		$side       = 'right' === $settings['slide_side'] ? 'right' : 'left';
		$bp_setting = $settings['breakpoint'];

		if ( 'always' === $bp_setting ) {
			$bp = 'always';
		} elseif ( 'none' === $bp_setting ) {
			$bp = 'none';
		} else {
			$bp = (string) $this->get_breakpoint_px( 'mobile' === $bp_setting ? 'mobile' : 'tablet' );
		}

		$uid      = 'imagint-nav-' . $this->get_id();
		$panel_id = $uid . '-panel';
		$depth    = isset( $settings['depth'] ) ? (int) $settings['depth'] : 0;

		$sub_closed = 'custom' === $icon ? $this->get_icon_html( isset( $settings['submenu_icon_closed'] ) ? $settings['submenu_icon_closed'] : array() ) : '';
		$sub_open   = ( 'custom' === $icon && '' !== $sub_closed ) ? $this->get_icon_html( isset( $settings['submenu_icon_open'] ) ? $settings['submenu_icon_open'] : array() ) : '';

		if ( 'manual' === $source ) {
			$menu_html = $this->build_manual_menu( $settings, $uid . '-list', $depth, $icon, $sub_closed, $sub_open );
		} else {
			$menu_html = wp_nav_menu(
				array(
					'menu'            => $menu,
					'container'       => false,
					'menu_class'      => 'imagint-nav__list',
					'menu_id'         => $uid . '-list',
					'items_wrap'      => '<ul id="%1$s" class="%2$s">%3$s</ul>',
					'echo'            => false,
					'fallback_cb'     => false,
					'depth'           => $depth,
					'item_spacing'    => 'discard',
					'walker'          => new Imagint_Nav_Walker(),
					'imagint_icon'    => $icon,
					'imagint_icon_closed' => $sub_closed,
					'imagint_icon_open'   => $sub_open,
				)
			);
		}

		if ( empty( $menu_html ) ) {
			if ( $is_edit ) {
				echo '<div class="imagint-nav-notice">' . esc_html( 'manual' === $source ? __( 'Nav Menu: add at least one item in the widget settings.', 'elementor-addon' ) : __( 'Nav Menu: the selected menu is empty or does not exist.', 'elementor-addon' ) ) . '</div>';
			}
			return;
		}

		$classes = array(
			'imagint-nav',
			'imagint-nav--' . $layout,
			'imagint-nav--pointer-' . $pointer,
			'imagint-nav--anim-' . $animation,
			'imagint-nav--sub-anim-' . $sub_anim,
			'imagint-nav--icon-' . $icon,
			'imagint-nav--mobile-' . $mobile_sty,
			'imagint-nav--slide-' . $side,
		);

		if ( '' !== $sub_open ) {
			$classes[] = 'imagint-nav--has-open-icon';
		}
		if ( 'yes' === $settings['pointer_active'] ) {
			$classes[] = 'imagint-nav--pointer-active';
		}
		if ( 'hover' === $trigger ) {
			$classes[] = 'imagint-nav--hover';
		}

		$toggle_text = isset( $settings['toggle_text'] ) ? trim( (string) $settings['toggle_text'] ) : '';
		$aria_label  = '' !== $toggle_text ? $toggle_text : __( 'Menu', 'elementor-addon' );

		echo '<nav class="' . esc_attr( implode( ' ', $classes ) ) . '"'
			. ' aria-label="' . esc_attr__( 'Main menu', 'elementor-addon' ) . '"'
			. ' data-trigger="' . esc_attr( $trigger ) . '"'
			. ' data-breakpoint="' . esc_attr( $bp ) . '"'
			. ' data-mobile-style="' . esc_attr( $mobile_sty ) . '">';

		if ( 'none' !== $bp ) {
			$tg_closed = '';
			$tg_open   = '';
			if ( isset( $settings['toggle_icon_style'] ) && 'custom' === $settings['toggle_icon_style'] ) {
				$tg_closed = $this->get_icon_html( isset( $settings['toggle_icon'] ) ? $settings['toggle_icon'] : array() );
				if ( '' !== $tg_closed ) {
					$tg_open = $this->get_icon_html( isset( $settings['toggle_icon_open'] ) ? $settings['toggle_icon_open'] : array() );
				}
			}

			echo '<button type="button" class="imagint-nav__toggle' . ( '' !== $tg_open ? ' has-open' : '' ) . '" aria-expanded="false" aria-controls="' . esc_attr( $panel_id ) . '" aria-label="' . esc_attr( $aria_label ) . '">';
			if ( '' !== $tg_closed ) {
				echo '<span class="imagint-nav__toggle-icon imagint-nav__toggle-icon--closed" aria-hidden="true">' . $tg_closed . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				if ( '' !== $tg_open ) {
					echo '<span class="imagint-nav__toggle-icon imagint-nav__toggle-icon--open" aria-hidden="true">' . $tg_open . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
			} else {
				echo '<span class="imagint-nav__bars" aria-hidden="true"><span></span><span></span><span></span></span>';
			}
			if ( '' !== $toggle_text ) {
				echo '<span class="imagint-nav__toggle-text">' . esc_html( $toggle_text ) . '</span>';
			}
			echo '</button>';
			echo '<div class="imagint-nav__overlay" aria-hidden="true"></div>';
		}

		echo '<div class="imagint-nav__panel" id="' . esc_attr( $panel_id ) . '">';
		echo '<div class="imagint-nav__panel-inner">';

		if ( 'none' !== $bp ) {
			$close_html = $this->get_icon_html( isset( $settings['close_icon'] ) ? $settings['close_icon'] : array() );
			echo '<button type="button" class="imagint-nav__close" aria-label="' . esc_attr__( 'Close menu', 'elementor-addon' ) . '">';
			if ( '' !== $close_html ) {
				echo '<span class="imagint-nav__custom" aria-hidden="true">' . $close_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo '<svg viewBox="0 0 14 14" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M2 2l10 10M12 2L2 12"/></svg>';
			}
			echo '</button>';
		}

		echo $menu_html; // phpcs:ignore WordPress.Security.EscapeOutput -- built by wp_nav_menu / our walker, already escaped.

		echo '</div></div>';
		echo '</nav>';

		// Without JavaScript keep the full menu visible instead of the hidden state.
		echo '<noscript><style>.elementor-element-' . esc_attr( $this->get_id() ) . ' .imagint-nav{visibility:visible!important}</style></noscript>';
	}
}
