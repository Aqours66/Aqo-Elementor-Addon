<?php
/**
 * Social Icons Widget
 *
 * A plain, static row of social / contact icons that sits in the page like any other
 * widget (footer, header, team card, contact page). The floating, pop-out version is the
 * separate "Floating Social Buttons" widget.
 *
 * Each icon can use the network's own colour or one colour set by the user, and can show
 * the network name next to (or under) the icon. Pure CSS, no script.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Social_Icons_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_social_icons';
	}

	public function get_title() {
		return __( 'Social Icons', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-social-icons';
	}

	public function get_keywords() {
		return array( 'social', 'icons', 'follow', 'facebook', 'instagram', 'whatsapp', 'youtube', 'linkedin', 'footer', 'contact', 'links' );
	}

	public function get_style_depends(): array {
		return array( 'social-icons-style' );
	}

	/**
	 * Preset networks: label, icon (Font Awesome class + library) and brand colour.
	 * "x" has no Font Awesome icon in every Elementor version, so it uses an inline SVG.
	 */
	private static function networks() {
		return array(
			'facebook'  => array( 'label' => __( 'Facebook', 'elementor-addon' ), 'icon' => 'fab fa-facebook-f', 'lib' => 'fa-brands', 'color' => '#1877F2' ),
			'instagram' => array( 'label' => __( 'Instagram', 'elementor-addon' ), 'icon' => 'fab fa-instagram', 'lib' => 'fa-brands', 'color' => '#E4405F' ),
			'x'         => array( 'label' => __( 'X (Twitter)', 'elementor-addon' ), 'icon' => '', 'lib' => '', 'color' => '#000000' ),
			'youtube'   => array( 'label' => __( 'YouTube', 'elementor-addon' ), 'icon' => 'fab fa-youtube', 'lib' => 'fa-brands', 'color' => '#FF0000' ),
			'tiktok'    => array( 'label' => __( 'TikTok', 'elementor-addon' ), 'icon' => 'fab fa-tiktok', 'lib' => 'fa-brands', 'color' => '#000000' ),
			'linkedin'  => array( 'label' => __( 'LinkedIn', 'elementor-addon' ), 'icon' => 'fab fa-linkedin-in', 'lib' => 'fa-brands', 'color' => '#0A66C2' ),
			'whatsapp'  => array( 'label' => __( 'WhatsApp', 'elementor-addon' ), 'icon' => 'fab fa-whatsapp', 'lib' => 'fa-brands', 'color' => '#25D366' ),
			'messenger' => array( 'label' => __( 'Messenger', 'elementor-addon' ), 'icon' => 'fab fa-facebook-messenger', 'lib' => 'fa-brands', 'color' => '#0084FF' ),
			'telegram'  => array( 'label' => __( 'Telegram', 'elementor-addon' ), 'icon' => 'fab fa-telegram-plane', 'lib' => 'fa-brands', 'color' => '#229ED9' ),
			'pinterest' => array( 'label' => __( 'Pinterest', 'elementor-addon' ), 'icon' => 'fab fa-pinterest-p', 'lib' => 'fa-brands', 'color' => '#E60023' ),
			'snapchat'  => array( 'label' => __( 'Snapchat', 'elementor-addon' ), 'icon' => 'fab fa-snapchat-ghost', 'lib' => 'fa-brands', 'color' => '#F7D200' ),
			'reddit'    => array( 'label' => __( 'Reddit', 'elementor-addon' ), 'icon' => 'fab fa-reddit-alien', 'lib' => 'fa-brands', 'color' => '#FF4500' ),
			'github'    => array( 'label' => __( 'GitHub', 'elementor-addon' ), 'icon' => 'fab fa-github', 'lib' => 'fa-brands', 'color' => '#181717' ),
			'discord'   => array( 'label' => __( 'Discord', 'elementor-addon' ), 'icon' => 'fab fa-discord', 'lib' => 'fa-brands', 'color' => '#5865F2' ),
			'twitch'    => array( 'label' => __( 'Twitch', 'elementor-addon' ), 'icon' => 'fab fa-twitch', 'lib' => 'fa-brands', 'color' => '#9146FF' ),
			'spotify'   => array( 'label' => __( 'Spotify', 'elementor-addon' ), 'icon' => 'fab fa-spotify', 'lib' => 'fa-brands', 'color' => '#1DB954' ),
			'behance'   => array( 'label' => __( 'Behance', 'elementor-addon' ), 'icon' => 'fab fa-behance', 'lib' => 'fa-brands', 'color' => '#1769FF' ),
			'dribbble'  => array( 'label' => __( 'Dribbble', 'elementor-addon' ), 'icon' => 'fab fa-dribbble', 'lib' => 'fa-brands', 'color' => '#EA4C89' ),
			'vimeo'     => array( 'label' => __( 'Vimeo', 'elementor-addon' ), 'icon' => 'fab fa-vimeo-v', 'lib' => 'fa-brands', 'color' => '#1AB7EA' ),
			'line'      => array( 'label' => __( 'LINE', 'elementor-addon' ), 'icon' => 'fab fa-line', 'lib' => 'fa-brands', 'color' => '#06C755' ),
			'wechat'    => array( 'label' => __( 'WeChat', 'elementor-addon' ), 'icon' => 'fab fa-weixin', 'lib' => 'fa-brands', 'color' => '#07C160' ),
			'waze'      => array( 'label' => __( 'Waze', 'elementor-addon' ), 'icon' => 'fab fa-waze', 'lib' => 'fa-brands', 'color' => '#33CCFF' ),
			'maps'      => array( 'label' => __( 'Location / Maps', 'elementor-addon' ), 'icon' => 'fas fa-map-marker-alt', 'lib' => 'fa-solid', 'color' => '#EA4335' ),
			'phone'     => array( 'label' => __( 'Phone', 'elementor-addon' ), 'icon' => 'fas fa-phone', 'lib' => 'fa-solid', 'color' => '#16A34A' ),
			'email'     => array( 'label' => __( 'Email', 'elementor-addon' ), 'icon' => 'fas fa-envelope', 'lib' => 'fa-solid', 'color' => '#4B5563' ),
			'rss'       => array( 'label' => __( 'RSS', 'elementor-addon' ), 'icon' => 'fas fa-rss', 'lib' => 'fa-solid', 'color' => '#F26522' ),
			'custom'    => array( 'label' => __( 'Custom (pick your own icon)', 'elementor-addon' ), 'icon' => 'fas fa-link', 'lib' => 'fa-solid', 'color' => '#111827' ),
		);
	}

	protected function register_controls() {

		$networks = self::networks();
		$options  = array();
		foreach ( $networks as $slug => $net ) {
			$options[ $slug ] = $net['label'];
		}

		/* ---------------- Content: Icons ---------------- */
		$this->start_controls_section(
			'section_items',
			array(
				'label' => __( 'Icons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'network',
			array(
				'label'   => __( 'Network', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'facebook',
				'options' => $options,
			)
		);

		$repeater->add_control(
			'wa_number',
			array(
				'label'       => __( 'WhatsApp Number', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => '60123456789',
				'description' => __( 'With the country code, digits only. A number that starts with 0 uses the country code set in Layout.', 'elementor-addon' ),
				'condition'   => array( 'network' => 'whatsapp' ),
			)
		);

		$repeater->add_control(
			'wa_message',
			array(
				'label'       => __( 'Ready-made Message', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'label_block' => true,
				'description' => __( 'Optional. Fills the message box when the visitor opens the chat.', 'elementor-addon' ),
				'condition'   => array( 'network' => 'whatsapp' ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'description' => __( 'For Phone type the number, for Email type the address; tel: and mailto: are added for you.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'network!' => 'whatsapp' ),
			)
		);

		$repeater->add_control(
			'label',
			array(
				'label'       => __( 'Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => __( 'Optional. Used by screen readers, and shown next to the icon when "Show Names" is on. Empty uses the network name.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'custom_icon',
			array(
				'label'       => __( 'Use A Different Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Optional. Replaces the network icon.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'item_color',
			array(
				'label'     => __( 'Icon Color (This One)', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .sic-icon' => 'color: {{VALUE}};' ),
			)
		);

		$repeater->add_control(
			'item_bg',
			array(
				'label'     => __( 'Background (This One)', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .sic-icon' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Icons', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array( 'network' => 'facebook', 'link' => array( 'url' => 'https://facebook.com/' ) ),
					array( 'network' => 'instagram', 'link' => array( 'url' => 'https://instagram.com/' ) ),
					array( 'network' => 'x', 'link' => array( 'url' => 'https://x.com/' ) ),
					array( 'network' => 'youtube', 'link' => array( 'url' => 'https://youtube.com/' ) ),
				),
				'title_field' => '{{{ label || network.charAt(0).toUpperCase() + network.slice(1) }}}',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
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
				'default'   => 'flex-start',
				'selectors' => array( '{{WRAPPER}} .sic-list' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_shape',
			array(
				'label'   => __( 'Icon Shape', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'circle',
				'options' => array(
					'circle'  => __( 'Circle', 'elementor-addon' ),
					'rounded' => __( 'Rounded square', 'elementor-addon' ),
					'square'  => __( 'Square', 'elementor-addon' ),
					'none'    => __( 'No background, icon only', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'show_label',
			array(
				'label'        => __( 'Show Names', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Write the network name next to the icon.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'label_position',
			array(
				'label'     => __( 'Name Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'right'  => __( 'Next to the icon', 'elementor-addon' ),
					'bottom' => __( 'Under the icon', 'elementor-addon' ),
				),
				'condition' => array( 'show_label' => 'yes' ),
			)
		);

		$this->add_control(
			'hover_effect',
			array(
				'label'   => __( 'Hover Effect', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'lift',
				'options' => array(
					'none' => __( 'None', 'elementor-addon' ),
					'lift' => __( 'Lift up', 'elementor-addon' ),
					'grow' => __( 'Grow', 'elementor-addon' ),
					'spin' => __( 'Turn a little', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'wa_country_code',
			array(
				'label'       => __( 'Country Code For WhatsApp Numbers', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '60',
				'separator'   => 'before',
				'description' => __( 'Added when a WhatsApp number starts with 0 (Malaysia is 60).', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Icons ---------------- */
		$this->start_controls_section(
			'section_style_icons',
			array(
				'label' => __( 'Icons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'color_mode',
			array(
				'label'       => __( 'Colors', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'brand_fill',
				'options'     => array(
					'brand_fill' => __( 'Network colors, filled', 'elementor-addon' ),
					'brand_icon' => __( 'Network colors, icon only', 'elementor-addon' ),
					'custom'     => __( 'My own colors', 'elementor-addon' ),
				),
				'description' => __( 'Network colors: each icon uses its brand color (Facebook blue, WhatsApp green ...).', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 8, 'max' => 80 ),
					'em' => array( 'min' => 0.5, 'max' => 5, 'step' => 0.1 ),
				),
				'default'    => array( 'size' => 18, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sic-icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'box_size',
			array(
				'label'       => __( 'Box Size', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', 'em' ),
				'range'       => array(
					'px' => array( 'min' => 16, 'max' => 140 ),
					'em' => array( 'min' => 1, 'max' => 8, 'step' => 0.1 ),
				),
				'default'     => array( 'size' => 44, 'unit' => 'px' ),
				'description' => __( 'Width and height of the colored shape behind each icon.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .sic-icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
				'condition'   => array( 'icon_shape!' => 'none' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between Icons', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 60 ),
					'em' => array( 'min' => 0, 'max' => 4, 'step' => 0.1 ),
				),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sic-list' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'tabs_icon_colors', array( 'condition' => array( 'color_mode' => 'custom' ) ) );

		$this->start_controls_tab(
			'tab_icon_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .sic-icon' => 'color: {{VALUE}};' ),
				'condition' => array( 'color_mode' => 'custom' ),
			)
		);

		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .sic-icon' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'color_mode' => 'custom', 'icon_shape!' => 'none' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_icon_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'icon_color_hover',
			array(
				'label'     => __( 'Icon Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sic-item:hover .sic-icon, {{WRAPPER}} .sic-item:focus-visible .sic-icon' => 'color: {{VALUE}};' ),
				'condition' => array( 'color_mode' => 'custom' ),
			)
		);

		$this->add_control(
			'icon_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sic-item:hover .sic-icon, {{WRAPPER}} .sic-item:focus-visible .sic-icon' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'color_mode' => 'custom', 'icon_shape!' => 'none' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'icon_border',
				'selector'  => '{{WRAPPER}} .sic-icon',
				'separator' => 'before',
				'condition' => array( 'icon_shape!' => 'none' ),
			)
		);

		$this->add_control(
			'icon_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .sic-icon' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'  => array( 'icon_shape!' => 'none' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'icon_shadow',
				'selector'  => '{{WRAPPER}} .sic-icon',
				'condition' => array( 'icon_shape!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Names ---------------- */
		$this->start_controls_section(
			'section_style_label',
			array(
				'label'     => __( 'Names', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_label' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .sic-label',
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sic-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'label_color_hover',
			array(
				'label'     => __( 'Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sic-item:hover .sic-label, {{WRAPPER}} .sic-item:focus-visible .sic-label' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'label_gap',
			array(
				'label'      => __( 'Space To Icon', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sic-item' => 'gap: {{SIZE}}{{UNIT}};' ),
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
		$cc       = preg_replace( '/\D+/', '', isset( $settings['wa_country_code'] ) ? (string) $settings['wa_country_code'] : '' );

		// On the live site an icon without a URL is skipped; in the editor it stays visible
		// (pointing to #) so it can still be styled.
		$built = array();
		foreach ( $items as $index => $item ) {
			$item['network'] = isset( $item['network'], $networks[ $item['network'] ] ) ? $item['network'] : 'custom';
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

		if ( empty( $built ) ) {
			// Nothing to show visitors, but tell logged-in editors why the widget is empty.
			if ( ! $is_edit && current_user_can( 'edit_posts' ) ) {
				echo '<div class="sic-note">' . esc_html__( 'Social Icons: none of the icons has a link yet, so nothing is shown. (Only visible to logged-in editors.)', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$mode  = ( isset( $settings['color_mode'] ) && in_array( $settings['color_mode'], array( 'brand_fill', 'brand_icon', 'custom' ), true ) ) ? $settings['color_mode'] : 'brand_fill';
		$shape = ( isset( $settings['icon_shape'] ) && in_array( $settings['icon_shape'], array( 'circle', 'rounded', 'square', 'none' ), true ) ) ? $settings['icon_shape'] : 'circle';
		$hover = ( isset( $settings['hover_effect'] ) && in_array( $settings['hover_effect'], array( 'none', 'lift', 'grow', 'spin' ), true ) ) ? $settings['hover_effect'] : 'lift';
		$names = isset( $settings['show_label'] ) && 'yes' === $settings['show_label'];

		$classes = array( 'sic', 'sic--mode-' . $mode, 'sic--shape-' . $shape, 'sic--hover-' . $hover );
		if ( $names ) {
			$classes[] = 'sic--names';
			$classes[] = ( isset( $settings['label_position'] ) && 'bottom' === $settings['label_position'] ) ? 'sic--names-bottom' : 'sic--names-right';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<ul class="sic-list">
				<?php
				foreach ( $built as $row ) :
					$item  = $row['item'];
					$slug  = $item['network'];
					$key   = 'sic_item_' . $row['index'];
					$label = ( isset( $item['label'] ) && '' !== trim( (string) $item['label'] ) ) ? $item['label'] : ( 'custom' === $slug ? '' : $networks[ $slug ]['label'] );
					$aria  = '' !== $label ? $label : __( 'Open link', 'elementor-addon' );
					$id    = isset( $item['_id'] ) ? sanitize_html_class( (string) $item['_id'] ) : (string) $row['index'];

					$this->add_render_attribute(
						$key,
						array(
							'class'      => array( 'sic-item', 'sic-net-' . $slug ),
							'href'       => $row['url'],
							'aria-label' => $aria,
							'style'      => '--sic-brand:' . esc_attr( $networks[ $slug ]['color'] ) . ';',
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
					<li class="sic-li elementor-repeater-item-<?php echo esc_attr( $id ); ?>">
						<a <?php $this->print_render_attribute_string( $key ); ?>>
							<span class="sic-icon"><?php $this->render_item_icon( $item, $networks ); ?></span>
							<?php if ( $names && '' !== $label ) : ?>
								<span class="sic-label"><?php echo esc_html( $label ); ?></span>
							<?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
