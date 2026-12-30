<?php
/**
 * Floating Social Buttons Widget
 *
 * A round button fixed to a corner of the screen (bottom right by default).
 * Clicking it opens a list of social / contact links (WhatsApp, Facebook,
 * Instagram, phone, email ...) that pop out above it. Click it again, click
 * outside, or press Escape to close.
 *
 * Tip for users: put this widget in a site-wide footer (Theme Builder) so it
 * shows on every page, and keep it out of containers that have an
 * animation / transform, because those break position: fixed.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/includes/trait-own-animation.php';

class Elementor_Social_Float_Widget extends Imagint_Base_Widget {

	use Imagint_Own_Animation;

	public function get_name() {
		return 'imagint_social_float';
	}

	public function get_title() {
		return __( 'Floating Social Buttons', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-social-icons';
	}

	public function get_keywords() {
		return array( 'social', 'floating', 'whatsapp', 'contact', 'chat', 'sticky', 'fixed', 'share', 'facebook', 'instagram', 'fab' );
	}

	public function get_script_depends(): array {
		return array( 'social-float-script' );
	}

	public function get_style_depends(): array {
		return array( 'social-float-style' );
	}

	/**
	 * Preset networks: label, icon (Font Awesome class + library) and brand colour.
	 * "x" has no Font Awesome icon in every Elementor version, so it uses an inline SVG.
	 */
	private static function networks() {
		return array(
			'whatsapp'  => array( 'label' => __( 'WhatsApp', 'elementor-addon' ), 'icon' => 'fab fa-whatsapp', 'lib' => 'fa-brands', 'color' => '#25D366' ),
			'facebook'  => array( 'label' => __( 'Facebook', 'elementor-addon' ), 'icon' => 'fab fa-facebook-f', 'lib' => 'fa-brands', 'color' => '#1877F2' ),
			'messenger' => array( 'label' => __( 'Messenger', 'elementor-addon' ), 'icon' => 'fab fa-facebook-messenger', 'lib' => 'fa-brands', 'color' => '#0084FF' ),
			'instagram' => array( 'label' => __( 'Instagram', 'elementor-addon' ), 'icon' => 'fab fa-instagram', 'lib' => 'fa-brands', 'color' => '#E4405F' ),
			'telegram'  => array( 'label' => __( 'Telegram', 'elementor-addon' ), 'icon' => 'fab fa-telegram-plane', 'lib' => 'fa-brands', 'color' => '#229ED9' ),
			'x'         => array( 'label' => __( 'X (Twitter)', 'elementor-addon' ), 'icon' => '', 'lib' => '', 'color' => '#000000' ),
			'tiktok'    => array( 'label' => __( 'TikTok', 'elementor-addon' ), 'icon' => 'fab fa-tiktok', 'lib' => 'fa-brands', 'color' => '#000000' ),
			'youtube'   => array( 'label' => __( 'YouTube', 'elementor-addon' ), 'icon' => 'fab fa-youtube', 'lib' => 'fa-brands', 'color' => '#FF0000' ),
			'linkedin'  => array( 'label' => __( 'LinkedIn', 'elementor-addon' ), 'icon' => 'fab fa-linkedin-in', 'lib' => 'fa-brands', 'color' => '#0A66C2' ),
			'line'      => array( 'label' => __( 'LINE', 'elementor-addon' ), 'icon' => 'fab fa-line', 'lib' => 'fa-brands', 'color' => '#06C755' ),
			'wechat'    => array( 'label' => __( 'WeChat', 'elementor-addon' ), 'icon' => 'fab fa-weixin', 'lib' => 'fa-brands', 'color' => '#07C160' ),
			'waze'      => array( 'label' => __( 'Waze', 'elementor-addon' ), 'icon' => 'fab fa-waze', 'lib' => 'fa-brands', 'color' => '#33CCFF' ),
			'maps'      => array( 'label' => __( 'Location / Maps', 'elementor-addon' ), 'icon' => 'fas fa-map-marker-alt', 'lib' => 'fa-solid', 'color' => '#EA4335' ),
			'phone'     => array( 'label' => __( 'Phone', 'elementor-addon' ), 'icon' => 'fas fa-phone', 'lib' => 'fa-solid', 'color' => '#16A34A' ),
			'email'     => array( 'label' => __( 'Email', 'elementor-addon' ), 'icon' => 'fas fa-envelope', 'lib' => 'fa-solid', 'color' => '#4B5563' ),
			'custom'    => array( 'label' => __( 'Custom (pick your own icon)', 'elementor-addon' ), 'icon' => 'fas fa-link', 'lib' => 'fa-solid', 'color' => '#111827' ),
		);
	}

	protected function register_controls() {

		$networks = self::networks();
		$options  = array();
		foreach ( $networks as $slug => $net ) {
			$options[ $slug ] = $net['label'];
		}

		/* ---------------- Content: Toggle button ---------------- */
		$this->start_controls_section(
			'section_toggle',
			array(
				'label' => __( 'Toggle Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'design',
			array(
				'label'   => __( 'Design', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bubbles',
				'options' => array(
					'bubbles' => __( 'Bubbles (round icons pop out above the button)', 'elementor-addon' ),
					'panel'   => __( 'Panel (one card replaces the button, label under each icon)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'panel_close',
			array(
				'label'        => __( 'Show Close Button In Panel', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'design' => 'panel' ),
				'description'  => __( 'Without it, the panel closes when you click outside or press Esc.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'toggle_icon',
			array(
				'label'   => __( 'Icon', 'elementor-addon' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-comment-dots',
					'library' => 'fa-solid',
				),
			)
		);

		$this->add_control(
			'toggle_label',
			array(
				'label'       => __( 'Accessible Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Contact us', 'elementor-addon' ),
				'description' => __( 'Read by screen readers and shown as the button tooltip.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Social links ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Social Links', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'network',
			array(
				'label'   => __( 'Network', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'whatsapp',
				'options' => $options,
			)
		);

		$repeater->add_control(
			'wa_number',
			array(
				'label'       => __( 'WhatsApp Number', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '60123456789',
				'description' => __( 'With country code, digits only. A number starting with 0 gets the default country code added.', 'elementor-addon' ),
				'condition'   => array( 'network' => 'whatsapp' ),
			)
		);

		$repeater->add_control(
			'wa_message',
			array(
				'label'       => __( 'Pre-filled Message', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'placeholder' => __( 'Hi, I would like to ask about...', 'elementor-addon' ),
				'condition'   => array( 'network' => 'whatsapp' ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'description' => __( 'For Phone / Email you can type just the number or address.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'network!' => 'whatsapp' ),
			)
		);

		$repeater->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Defaults to the network name', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'custom_icon',
			array(
				'label'       => __( 'Override Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);

		$repeater->add_control(
			'item_color',
			array(
				'label'     => __( 'Custom Background (Bubbles)', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} {{CURRENT_ITEM}} .sf-icon' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Links', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array( 'network' => 'whatsapp' ),
					array( 'network' => 'facebook', 'link' => array( 'url' => 'https://facebook.com/' ) ),
					array( 'network' => 'instagram', 'link' => array( 'url' => 'https://instagram.com/' ) ),
				),
				'title_field' => '{{{ label ? label : network.charAt(0).toUpperCase() + network.slice(1) }}}',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Behavior ---------------- */
		$this->start_controls_section(
			'section_behavior',
			array(
				'label' => __( 'Behavior', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'open_trigger',
			array(
				'label'   => __( 'Open On', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'click',
				'options' => array(
					'click' => __( 'Click', 'elementor-addon' ),
					'hover' => __( 'Hover (click on touch screens)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'close_outside',
			array(
				'label'        => __( 'Close When Clicking Outside', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'close_on_item',
			array(
				'label'        => __( 'Close After Choosing a Link', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_after_scroll',
			array(
				'label'       => __( 'Show After Scrolling (px)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 5000,
				'step'        => 50,
				'default'     => 0,
				'description' => __( '0 = always visible.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'animation',
			array(
				'label'     => __( 'Open Animation', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'pop',
				'options'   => array(
					'pop'   => __( 'Pop', 'elementor-addon' ),
					'slide' => __( 'Slide', 'elementor-addon' ),
					'fade'  => __( 'Fade', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'     => __( 'Animation Speed (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 2000,
				'step'      => 50,
				'default'   => 300,
				'selectors' => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-speed: {{VALUE}}ms;',
				),
			)
		);

		$this->add_control(
			'labels',
			array(
				'label'   => __( 'Show Labels', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'always',
				'options' => array(
					'always' => __( 'Always (when open)', 'elementor-addon' ),
					'hover'  => __( 'On hover', 'elementor-addon' ),
					'hidden' => __( 'Hidden', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'pulse',
			array(
				'label'        => __( 'Attention Pulse', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'A soft pulsing ring on the button while it is closed.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'wa_country_code',
			array(
				'label'       => __( 'Default Country Code', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '60',
				'description' => __( 'Added to WhatsApp numbers that start with 0 (60 = Malaysia).', 'elementor-addon' ),
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'editor_open',
			array(
				'label'        => __( 'Keep Open While Editing', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Only affects the Elementor editor, so you can style the links.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Position ---------------- */
		$this->start_controls_section(
			'section_position',
			array(
				'label' => __( 'Position', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'position_side',
			array(
				'label'   => __( 'Side', 'elementor-addon' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'right',
				'toggle'  => false,
				'options' => array(
					'left'  => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'right' => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
			)
		);

		$this->add_responsive_control(
			'offset_x',
			array(
				'label'      => __( 'Distance From Side', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 300 ),
					'vw' => array( 'min' => 0, 'max' => 30 ),
				),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-x: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'offset_y',
			array(
				'label'      => __( 'Distance From Bottom', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 300 ),
					'vh' => array( 'min' => 0, 'max' => 30 ),
				),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-y: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'z_index',
			array(
				'label'     => __( 'Z-Index', 'elementor-addon' ),
				'description' => __( 'Decides which element sits on top when several overlap. Raise the number if this one is hidden behind something.', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 999999,
				'default'   => 9999,
				'selectors' => array(
					'{{WRAPPER}} .sf-wrap' => 'z-index: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'position_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'To show it on every page, add this widget to your site-wide footer (Theme Builder). Avoid placing it inside a container that has an entrance animation or transform, as that stops it sticking to the screen.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Toggle button ---------------- */
		$this->start_controls_section(
			'section_style_toggle',
			array(
				'label' => __( 'Toggle Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'toggle_size',
			array(
				'label'      => __( 'Button Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 32, 'max' => 120 ) ),
				'default'    => array( 'size' => 60, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-toggle-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'toggle_icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 70 ) ),
				'default'    => array( 'size' => 26, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-toggle-icon: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'toggle_tabs' );

		$this->start_controls_tab( 'toggle_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'toggle_bg',
				'types'          => array( 'classic', 'gradient' ),
				'selector'       => '{{WRAPPER}} .sf-toggle',
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'default' => '#111827' ),
				),
			)
		);

		$this->add_control(
			'toggle_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .sf-toggle' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'toggle_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'toggle_bg_hover',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .sf-toggle:hover, {{WRAPPER}} .sf-toggle:focus-visible',
			)
		);

		$this->add_control(
			'toggle_color_hover',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sf-toggle:hover, {{WRAPPER}} .sf-toggle:focus-visible' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'toggle_border',
				'selector'  => '{{WRAPPER}} .sf-toggle',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'toggle_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'      => '50',
					'right'    => '50',
					'bottom'   => '50',
					'left'     => '50',
					'unit'     => '%',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .sf-toggle' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'toggle_shadow',
				'selector' => '{{WRAPPER}} .sf-toggle',
			)
		);

		$this->add_control(
			'pulse_color',
			array(
				'label'     => __( 'Pulse Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'pulse' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .sf-wrap' => '--sf-pulse: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Links ---------------- */
		$this->start_controls_section(
			'section_style_items',
			array(
				'label' => __( 'Social Links', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'item_size',
			array(
				'label'      => __( 'Button Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 28, 'max' => 100 ) ),
				'default'    => array( 'size' => 48, 'unit' => 'px' ),
				'condition'  => array( 'design' => 'bubbles' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-item-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 60 ) ),
				'default'    => array( 'size' => 22, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-item-icon: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => __( 'Space Between Buttons', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'condition'  => array( 'design' => 'bubbles' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'item_color_mode',
			array(
				'label'     => __( 'Colors', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'brand',
				'options'   => array(
					'brand'  => __( 'Brand colors', 'elementor-addon' ),
					'custom' => __( 'One custom color', 'elementor-addon' ),
				),
				'condition' => array( 'design' => 'bubbles' ),
				'separator' => 'before',
			)
		);

		$this->start_controls_tabs( 'item_tabs' );

		$this->start_controls_tab( 'item_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'item_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'design' => 'bubbles', 'item_color_mode' => 'custom' ),
				'selectors' => array( '{{WRAPPER}} .sf-item .sf-icon' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'item_icon_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sf-item .sf-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'item_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'item_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sf-item:hover .sf-icon, {{WRAPPER}} .sf-item:focus-visible .sf-icon' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'item_icon_color_hover',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sf-item:hover .sf-icon, {{WRAPPER}} .sf-item:focus-visible .sf-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'item_border',
				'selector'  => '{{WRAPPER}} .sf-item .sf-icon',
				'condition' => array( 'design' => 'bubbles' ),
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'item_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'condition'  => array( 'design' => 'bubbles' ),
				'default'    => array(
					'top'      => '50',
					'right'    => '50',
					'bottom'   => '50',
					'left'     => '50',
					'unit'     => '%',
					'isLinked' => true,
				),
				'selectors'  => array(
					'{{WRAPPER}} .sf-item .sf-icon' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'item_shadow',
				'condition' => array( 'design' => 'bubbles' ),
				'selector'  => '{{WRAPPER}} .sf-item .sf-icon',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Panel ---------------- */
		$this->start_controls_section(
			'section_style_panel',
			array(
				'label'     => __( 'Panel', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'design' => 'panel' ),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'panel_bg',
				'types'          => array( 'classic', 'gradient' ),
				'selector'       => '{{WRAPPER}} .sf-list',
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'default' => '#111827' ),
				),
			)
		);

		$this->add_control(
			'panel_icon_mode',
			array(
				'label'   => __( 'Icon Color', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'custom',
				'options' => array(
					'custom' => __( 'Custom (set below, white by default)', 'elementor-addon' ),
					'brand'  => __( 'Brand colors', 'elementor-addon' ),
				),
			)
		);

		$this->add_responsive_control(
			'panel_width',
			array(
				'label'      => __( 'Minimum Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 48, 'max' => 240 ) ),
				'default'    => array( 'size' => 72, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-panel-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Panel Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'default'    => array(
					'top'      => '6',
					'right'    => '8',
					'bottom'   => '6',
					'left'     => '8',
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .sf-list' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_item_padding',
			array(
				'label'      => __( 'Space Around Each Link', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'default'    => array(
					'top'      => '12',
					'right'    => '4',
					'bottom'   => '12',
					'left'     => '4',
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .sf-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array(
					'top'      => '24',
					'right'    => '24',
					'bottom'   => '24',
					'left'     => '24',
					'unit'     => 'px',
					'isLinked' => false,
				),
				'description' => __( 'Order: top-left, top-right, bottom-right, bottom-left.', 'elementor-addon' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-list' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'panel_border',
				'selector' => '{{WRAPPER}} .sf-list',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .sf-list',
			)
		);

		$this->add_control(
			'panel_divider_color',
			array(
				'label'     => __( 'Divider Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sf-wrap' => '--sf-divider: {{VALUE}};' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'panel_divider_width',
			array(
				'label'      => __( 'Divider Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 6 ) ),
				'default'    => array( 'size' => 1, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-wrap' => '--sf-divider-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Labels ---------------- */
		$this->start_controls_section(
			'section_style_labels',
			array(
				'label'     => __( 'Labels', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'labels!' => 'hidden' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .sf-label',
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sf-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'label_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sf-label' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'label_gap',
			array(
				'label'      => __( 'Space To Icon', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sf-item' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'label_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-label' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'label_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .sf-label' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'label_shadow',
				'selector' => '{{WRAPPER}} .sf-label',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Print the icon of one link (override icon > network preset).
	 */
	private function render_item_icon( $item, $networks ) {
		if ( ! empty( $item['custom_icon']['value'] ) ) {
			Icons_Manager::render_icon( $item['custom_icon'], array( 'aria-hidden' => 'true' ) );
			return;
		}

		$slug = isset( $networks[ $item['network'] ] ) ? $item['network'] : 'custom';

		if ( 'x' === $slug ) {
			echo '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>';
			return;
		}

		Icons_Manager::render_icon(
			array(
				'value'   => $networks[ $slug ]['icon'],
				'library' => $networks[ $slug ]['lib'],
			),
			array( 'aria-hidden' => 'true' )
		);
	}

	/**
	 * Work out the final URL of one link. Returns '' when the link is empty.
	 */
	private function get_item_url( $item, $country_code ) {
		$network = $item['network'];

		if ( 'whatsapp' === $network ) {
			$number = preg_replace( '/\D+/', '', isset( $item['wa_number'] ) ? (string) $item['wa_number'] : '' );
			if ( '' === $number ) {
				return '';
			}
			if ( '0' === substr( $number, 0, 1 ) && '' !== $country_code ) {
				$number = $country_code . ltrim( $number, '0' );
			}
			$url = 'https://wa.me/' . $number;
			if ( ! empty( $item['wa_message'] ) ) {
				$url .= '?text=' . rawurlencode( $item['wa_message'] );
			}
			return $url;
		}

		$url = isset( $item['link']['url'] ) ? trim( (string) $item['link']['url'] ) : '';
		if ( '' === $url ) {
			return '';
		}

		if ( 'phone' === $network && ! preg_match( '/^(tel|sms|callto):/i', $url ) ) {
			$url = 'tel:' . preg_replace( '/[^\d+]/', '', $url );
		} elseif ( 'email' === $network && ! preg_match( '/^mailto:/i', $url ) && false !== strpos( $url, '@' ) ) {
			$url = 'mailto:' . $url;
		}

		return $url;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$networks = self::networks();
		$is_edit  = \Elementor\Plugin::$instance->editor->is_edit_mode();
		$items    = ! empty( $settings['items'] ) && is_array( $settings['items'] ) ? $settings['items'] : array();
		$cc       = preg_replace( '/\D+/', '', (string) $settings['wa_country_code'] );

		// Build the links first. On the live site a link without a URL is skipped;
		// in the editor it stays visible (pointing to #) so it can still be styled.
		$built = array();
		foreach ( $items as $index => $item ) {
			$item['network'] = isset( $networks[ $item['network'] ] ) ? $item['network'] : 'custom';
			$url             = esc_url( $this->get_item_url( $item, $cc ) );

			if ( '' === $url ) {
				if ( ! $is_edit ) {
					continue;
				}
				$url = '#';
			}

			$built[] = array(
				'item'  => $item,
				'url'   => $url,
				'index' => $index,
			);
		}

		if ( empty( $built ) && ! $is_edit ) {
			// Nothing to show visitors, but tell logged-in editors why the widget is missing.
			if ( current_user_can( 'edit_posts' ) ) {
				echo '<div class="sf-editor-note" style="padding:12px 14px;border:1px dashed #9ca3af;border-radius:8px;font-size:13px;color:#6b7280;">'
					. esc_html__( 'Floating Social Buttons: none of the links has a URL / WhatsApp number yet, so nothing is shown. (Only visible to logged-in editors.)', 'elementor-addon' )
					. '</div>';
			}
			return;
		}

		$side     = 'left' === $settings['position_side'] ? 'left' : 'right';
		$anim     = in_array( $settings['animation'], array( 'pop', 'slide', 'fade' ), true ) ? $settings['animation'] : 'pop';
		$labels   = in_array( $settings['labels'], array( 'always', 'hover', 'hidden' ), true ) ? $settings['labels'] : 'always';
		$show_at  = max( 0, (int) $settings['show_after_scroll'] );
		$list_id  = 'sf-list-' . $this->get_id();
		$toggle_l = '' !== (string) $settings['toggle_label'] ? $settings['toggle_label'] : __( 'Contact us', 'elementor-addon' );
		$total    = count( $built );

		$design  = 'panel' === $settings['design'] ? 'panel' : 'bubbles';
		$classes = array( 'sf-wrap', 'sf-design-' . $design, 'sf-pos-' . $side, 'sf-anim-' . $anim, 'sf-labels-' . $labels );
		if ( 'panel' === $design && 'brand' === $settings['panel_icon_mode'] ) {
			$classes[] = 'sf-icons-brand';
		}
		if ( 'yes' === $settings['pulse'] ) {
			$classes[] = 'sf-pulse';
		}
		if ( $show_at > 0 && ! $is_edit ) {
			$classes[] = 'sf-away';
		}

		$this->add_render_attribute(
			'wrap',
			array(
				'class'                => $classes,
				'data-design'          => $design,
				'data-trigger'         => 'hover' === $settings['open_trigger'] ? 'hover' : 'click',
				'data-close-outside'   => 'yes' === $settings['close_outside'] ? 'yes' : 'no',
				'data-close-on-item'   => 'yes' === $settings['close_on_item'] ? 'yes' : 'no',
				'data-show-after'      => $show_at,
				'data-editor-open'     => 'yes' === $settings['editor_open'] ? 'yes' : 'no',
			)
		);

		if ( $is_edit ) {
			echo '<div class="sf-editor-note"><i class="eicon-social-icons" aria-hidden="true"></i> ';
			echo esc_html(
				'left' === $side
					? __( 'Floating Social Buttons — fixed to the bottom left of the page', 'elementor-addon' )
					: __( 'Floating Social Buttons — fixed to the bottom right of the page', 'elementor-addon' )
			);
			echo '</div>';
		}
		?>
		<div <?php $this->print_render_attribute_string( 'wrap' ); ?>>

			<div class="sf-list" id="<?php echo esc_attr( $list_id ); ?>">
				<?php if ( 'panel' === $design && 'yes' === $settings['panel_close'] ) : ?>
					<button type="button" class="sf-panel-close" aria-label="<?php echo esc_attr__( 'Close', 'elementor-addon' ); ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
					</button>
				<?php endif; ?>
				<?php
				foreach ( $built as $position => $row ) {
					$item   = $row['item'];
					$key    = 'sf_item_' . $row['index'];
					$slug   = $item['network'];
					$label  = isset( $item['label'] ) && '' !== trim( (string) $item['label'] ) ? $item['label'] : ( 'custom' === $slug ? '' : $networks[ $slug ]['label'] );
					$aria   = '' !== $label ? $label : __( 'Open link', 'elementor-addon' );
					$nearest = $total - 1 - $position; // 0 = the link closest to the toggle button.

					$this->add_render_attribute(
						$key,
						array(
							'class'      => array( 'sf-item', 'sf-net-' . $slug, 'elementor-repeater-item-' . $item['_id'] ),
							'href'       => $row['url'],
							'aria-label' => $aria,
							'style'      => '--sf-i:' . (int) $nearest . ';--sf-n:' . (int) $total . ';--sf-brand:' . esc_attr( $networks[ $slug ]['color'] ) . ';',
						)
					);

					if ( ! empty( $item['link']['is_external'] ) || 'whatsapp' === $slug ) {
						$this->add_render_attribute( $key, 'target', '_blank' );
						$this->add_render_attribute( $key, 'rel', 'noopener' );
					}
					if ( ! empty( $item['link']['nofollow'] ) && 'whatsapp' !== $slug ) {
						$this->add_render_attribute( $key, 'rel', 'nofollow' );
					}
					?>
					<a <?php $this->print_render_attribute_string( $key ); ?>>
						<?php if ( 'hidden' !== $labels && '' !== $label ) : ?>
							<span class="sf-label"><?php echo esc_html( $label ); ?></span>
						<?php endif; ?>
						<span class="sf-icon"><?php $this->render_item_icon( $item, $networks ); ?></span>
					</a>
					<?php
				}
				?>
			</div>

			<button type="button" class="sf-toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $list_id ); ?>" aria-label="<?php echo esc_attr( $toggle_l ); ?>" title="<?php echo esc_attr( $toggle_l ); ?>">
				<span class="sf-ico sf-ico-open">
					<?php
					if ( ! empty( $settings['toggle_icon']['value'] ) ) {
						Icons_Manager::render_icon( $settings['toggle_icon'], array( 'aria-hidden' => 'true' ) );
					} else {
						Icons_Manager::render_icon( array( 'value' => 'fas fa-comment-dots', 'library' => 'fa-solid' ), array( 'aria-hidden' => 'true' ) );
					}
					?>
				</span>
				<span class="sf-ico sf-ico-close">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
				</span>
			</button>

		</div>
		<?php
	}
}
