<?php
/**
 * Share Buttons Widget
 *
 * Share links for the current post (or any URL): Facebook, X, LinkedIn, WhatsApp,
 * Telegram, Pinterest, Reddit, Email, plus "Copy link" and the device's native
 * share sheet. No external scripts or SDKs: the networks are plain share URLs and
 * the SVG icons are inline. A tiny script handles Copy link and Native share.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Share_Buttons_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	public function get_name() {
		return 'imagint_share_buttons';
	}

	public function get_title() {
		return __( 'Share Buttons', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-share';
	}

	public function get_keywords() {
		return array( 'share', 'social', 'copy link', 'facebook', 'twitter', 'x', 'linkedin', 'whatsapp', 'telegram', 'pinterest', 'reddit', 'email', 'post', 'single' );
	}

	public function get_script_depends() {
		return array( 'share-buttons-script' );
	}

	public function get_style_depends() {
		return array( 'post-dynamic-style', 'share-buttons-style' );
	}

	/** Networks: slug => default label. */
	private function networks() {
		return array(
			'facebook'  => __( 'Facebook', 'elementor-addon' ),
			'x'         => __( 'X', 'elementor-addon' ),
			'linkedin'  => __( 'LinkedIn', 'elementor-addon' ),
			'whatsapp'  => __( 'WhatsApp', 'elementor-addon' ),
			'telegram'  => __( 'Telegram', 'elementor-addon' ),
			'pinterest' => __( 'Pinterest', 'elementor-addon' ),
			'reddit'    => __( 'Reddit', 'elementor-addon' ),
			'email'     => __( 'Email', 'elementor-addon' ),
			'copy'      => __( 'Copy link', 'elementor-addon' ),
			'native'    => __( 'Share…', 'elementor-addon' ),
		);
	}

	/** Inline SVG icon of a network. Brand glyphs are filled, utility icons are stroked. Brand paths: Simple Icons (CC0); LinkedIn: Font Awesome Free Brands (CC BY 4.0). */
	private function svg( $network ) {
		$fill   = '<svg class="imagint-share__svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">';
		$stroke = '<svg class="imagint-share__svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';

		switch ( $network ) {
			case 'facebook':
				return $fill . '<path d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z"/></svg>';
			case 'x':
				return $fill . '<path d="M14.234 10.162 22.977 0h-2.072l-7.591 8.824L7.251 0H.258l9.168 13.343L.258 24H2.33l8.016-9.318L16.749 24h6.993zm-2.837 3.299-.929-1.329L3.076 1.56h3.182l5.965 8.532.929 1.329 7.754 11.09h-3.182z"/></svg>';
			case 'linkedin':
				return str_replace( 'viewBox="0 0 24 24"', 'viewBox="0 0 448 512"', $fill ) . '<path d="M100.3 448l-92.9 0 0-299.1 92.9 0 0 299.1zM53.8 108.1C24.1 108.1 0 83.5 0 53.8 0 39.5 5.7 25.9 15.8 15.8s23.8-15.8 38-15.8 27.9 5.7 38 15.8 15.8 23.8 15.8 38c0 29.7-24.1 54.3-53.8 54.3zM447.9 448l-92.7 0 0-145.6c0-34.7-.7-79.2-48.3-79.2-48.3 0-55.7 37.7-55.7 76.7l0 148.1-92.8 0 0-299.1 89.1 0 0 40.8 1.3 0c12.4-23.5 42.7-48.3 87.9-48.3 94 0 111.3 61.9 111.3 142.3l0 164.3-.1 0z"/></svg>';
			case 'whatsapp':
				return $fill . '<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>';
			case 'telegram':
				return $fill . '<path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>';
			case 'pinterest':
				return $fill . '<path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.401.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.354-.629-2.758-1.379l-.749 2.848c-.269 1.045-1.004 2.352-1.498 3.146 1.123.345 2.306.535 3.55.535 6.607 0 11.985-5.365 11.985-11.987C23.97 5.39 18.592.026 11.985.026L12.017 0z"/></svg>';
			case 'reddit':
				return $fill . '<path d="M12 0C5.373 0 0 5.373 0 12c0 3.314 1.343 6.314 3.515 8.485l-2.286 2.286C.775 23.225 1.097 24 1.738 24H12c6.627 0 12-5.373 12-12S18.627 0 12 0Zm4.388 3.199c1.104 0 1.999.895 1.999 1.999 0 1.105-.895 2-1.999 2-.946 0-1.739-.657-1.947-1.539v.002c-1.147.162-2.032 1.15-2.032 2.341v.007c1.776.067 3.4.567 4.686 1.363.473-.363 1.064-.58 1.707-.58 1.547 0 2.802 1.254 2.802 2.802 0 1.117-.655 2.081-1.601 2.531-.088 3.256-3.637 5.876-7.997 5.876-4.361 0-7.905-2.617-7.998-5.87-.954-.447-1.614-1.415-1.614-2.538 0-1.548 1.255-2.802 2.803-2.802.645 0 1.239.218 1.712.585 1.275-.79 2.881-1.291 4.64-1.365v-.01c0-1.663 1.263-3.034 2.88-3.207.188-.911.993-1.595 1.959-1.595Zm-8.085 8.376c-.784 0-1.459.78-1.506 1.797-.047 1.016.64 1.429 1.426 1.429.786 0 1.371-.369 1.418-1.385.047-1.017-.553-1.841-1.338-1.841Zm7.406 0c-.786 0-1.385.824-1.338 1.841.047 1.017.634 1.385 1.418 1.385.785 0 1.473-.413 1.426-1.429-.046-1.017-.721-1.797-1.506-1.797Zm-3.703 4.013c-.974 0-1.907.048-2.77.135-.147.015-.241.168-.183.305.483 1.154 1.622 1.964 2.953 1.964 1.33 0 2.47-.81 2.953-1.964.057-.137-.037-.29-.184-.305-.863-.087-1.795-.135-2.769-.135Z"/></svg>';
			case 'email':
				return $stroke . '<rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></svg>';
			case 'copy':
				return $stroke . '<path d="M10 13a5 5 0 0 0 7.100 0l3-3a5 5 0 0 0-7.100-7.100l-1.700 1.700"/><path d="M14 11a5 5 0 0 0-7.100 0l-3 3a5 5 0 0 0 7.100 7.100l1.700-1.700"/></svg>';
			case 'native':
				return $stroke . '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.590" y1="13.510" x2="15.420" y2="17.490"/><line x1="15.410" y1="6.510" x2="8.590" y2="10.490"/></svg>';
			case 'done':
				return $stroke . '<polyline points="20 6 9 17 4 12"/></svg>';
		}
		return '';
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */

		$this->start_controls_section(
			'section_buttons',
			array(
				'label' => __( 'Buttons', 'elementor-addon' ),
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
				'options' => $this->networks(),
			)
		);

		$repeater->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Default name', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'icon',
			array(
				'label'       => __( 'Custom Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Leave empty for the built-in icon.', 'elementor-addon' ),
			)
		);

		$defaults = array();
		foreach ( array( 'facebook', 'x', 'linkedin', 'whatsapp', 'copy' ) as $net ) {
			$defaults[] = array( 'network' => $net );
		}

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Buttons', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => $defaults,
				'title_field' => '{{{ network.charAt(0).toUpperCase() + network.slice(1) }}}',
			)
		);

		$this->add_control(
			'view',
			array(
				'label'     => __( 'Show', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'icon',
				'separator' => 'before',
				'options'   => array(
					'icon'      => __( 'Icon only', 'elementor-addon' ),
					'icon-text' => __( 'Icon and text', 'elementor-addon' ),
					'text'      => __( 'Text only', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'before_text',
			array(
				'label'       => __( 'Heading', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'For example: Share this post', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'copied_text',
			array(
				'label'     => __( 'Text After Copying', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Copied!', 'elementor-addon' ),
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_source',
			array(
				'label' => __( 'What To Share', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'url_source',
			array(
				'label'   => __( 'Link', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post',
				'options' => array(
					'post'   => __( 'Current post / page', 'elementor-addon' ),
					'custom' => __( 'Custom URL', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'custom_url',
			array(
				'label'       => __( 'Custom URL', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://example.com',
				'condition'   => array( 'url_source' => 'custom' ),
			)
		);

		$this->add_control(
			'share_text',
			array(
				'label'       => __( 'Share Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Empty = the post title', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		$this->register_preview_post_section();

		/* ---------------- Style: buttons ---------------- */

		$this->start_controls_section(
			'section_style_buttons',
			array(
				'label' => __( 'Buttons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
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
				'selectors' => array(
					'{{WRAPPER}} .imagint-share, {{WRAPPER}} .imagint-share__list' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_style',
			array(
				'label'   => __( 'Style', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'filled',
				'options' => array(
					'filled'  => __( 'Filled', 'elementor-addon' ),
					'outline' => __( 'Outline', 'elementor-addon' ),
					'minimal' => __( 'Minimal', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'shape',
			array(
				'label'   => __( 'Shape', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'rounded',
				'options' => array(
					'square'  => __( 'Square', 'elementor-addon' ),
					'rounded' => __( 'Rounded', 'elementor-addon' ),
					'pill'    => __( 'Pill / circle', 'elementor-addon' ),
				),
			)
		);

		$this->add_responsive_control(
			'button_size',
			array(
				'label'     => __( 'Button Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 24, 'max' => 90 ) ),
				'default'   => array( 'size' => 42, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-share__btn'                             => 'min-height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-share--icon .imagint-share__btn' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'     => __( 'Icon Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 10, 'max' => 48 ) ),
				'default'   => array( 'size' => 18, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-share__icon'     => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-share__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'     => __( 'Space Between Buttons', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'   => array( 'size' => 8, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-share__list' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'label_typography',
				'selector'  => '{{WRAPPER}} .imagint-share__label',
				'condition' => array( 'view!' => 'icon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: colours ---------------- */

		$this->start_controls_section(
			'section_style_colors',
			array(
				'label' => __( 'Colours', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'color_mode',
			array(
				'label'       => __( 'Colours', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'official',
				'options'     => array(
					'official' => __( 'Network colours', 'elementor-addon' ),
					'custom'   => __( 'Custom', 'elementor-addon' ),
				),
			)
		);

		$this->start_controls_tabs( 'tabs_share_colors', array( 'condition' => array( 'color_mode' => 'custom' ) ) );

		$this->start_controls_tab( 'tab_share_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'c_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array(
					'{{WRAPPER}} .imagint-share--custom .imagint-share__btn' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'c_text',
			array(
				'label'     => __( 'Text / Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .imagint-share--custom .imagint-share__btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'c_border',
			array(
				'label'     => __( 'Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-share--custom .imagint-share__btn' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_share_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'c_bg_h',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#374151',
				'selectors' => array(
					'{{WRAPPER}} .imagint-share--custom .imagint-share__btn:hover, {{WRAPPER}} .imagint-share--custom .imagint-share__btn:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'c_text_h',
			array(
				'label'     => __( 'Text / Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .imagint-share--custom .imagint-share__btn:hover, {{WRAPPER}} .imagint-share--custom .imagint-share__btn:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'c_border_h',
			array(
				'label'     => __( 'Border', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-share--custom .imagint-share__btn:hover, {{WRAPPER}} .imagint-share--custom .imagint-share__btn:focus-visible' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Heading Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-share__heading' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'label'    => __( 'Heading Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-share__heading',
			)
		);

		$this->end_controls_section();
	}

	/** URL, title and image to share. Returns null when there is nothing to share. */
	private function share_data( array $settings ) {
		$post  = null;
		$url   = '';
		$title = '';
		$image = '';

		if ( 'custom' === $settings['url_source'] && ! empty( $settings['custom_url'] ) ) {
			$url = esc_url_raw( $settings['custom_url'] );
		} else {
			$post = $this->resolve_post( $settings );
			if ( $post ) {
				$url   = get_permalink( $post );
				$title = wp_strip_all_tags( get_the_title( $post ) );
				$img   = get_the_post_thumbnail_url( $post, 'full' );
				$image = $img ? $img : '';
			}
		}

		if ( ! $url ) {
			return null;
		}

		if ( ! empty( $settings['share_text'] ) ) {
			$title = $settings['share_text'];
		} elseif ( '' === $title ) {
			$title = get_bloginfo( 'name' );
		}

		return array(
			'url'   => $url,
			'title' => html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ),
			'image' => $image,
		);
	}

	/** Share URL of one network. */
	private function network_url( $network, array $d ) {
		$u = rawurlencode( $d['url'] );
		$t = rawurlencode( $d['title'] );

		switch ( $network ) {
			case 'facebook':
				return 'https://www.facebook.com/sharer/sharer.php?u=' . $u;
			case 'x':
				return 'https://x.com/intent/post?url=' . $u . '&text=' . $t;
			case 'linkedin':
				return 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u;
			case 'whatsapp':
				return 'https://wa.me/?text=' . rawurlencode( $d['title'] . ' ' . $d['url'] );
			case 'telegram':
				return 'https://t.me/share/url?url=' . $u . '&text=' . $t;
			case 'pinterest':
				return 'https://pinterest.com/pin/create/button/?url=' . $u . ( $d['image'] ? '&media=' . rawurlencode( $d['image'] ) : '' ) . '&description=' . $t;
			case 'reddit':
				return 'https://www.reddit.com/submit?url=' . $u . '&title=' . $t;
			case 'email':
				return 'mailto:?subject=' . $t . '&body=' . $u;
		}
		return '';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = ! empty( $settings['items'] ) ? $settings['items'] : array();
		$data     = $this->share_data( $settings );

		if ( ! $data ) {
			$this->context_notice( __( 'No post or URL to share.', 'elementor-addon' ) );
			return;
		}

		$networks = $this->networks();
		$view     = in_array( $settings['view'], array( 'icon', 'icon-text', 'text' ), true ) ? $settings['view'] : 'icon';
		$editing  = $this->context_is_editing();
		$list     = '';

		foreach ( $items as $item ) {
			$net = isset( $item['network'] ) ? $item['network'] : '';
			if ( ! isset( $networks[ $net ] ) ) {
				continue;
			}

			$label = ! empty( $item['label'] ) ? $item['label'] : $networks[ $net ];

			$icon = '';
			if ( 'text' !== $view ) {
				if ( ! empty( $item['icon']['value'] ) ) {
					ob_start();
					Icons_Manager::render_icon( $item['icon'], array( 'aria-hidden' => 'true' ) );
					$glyph = ob_get_clean();
				} else {
					$glyph = $this->svg( $net );
				}
				$icon = '<span class="imagint-share__icon">' . $glyph . '</span>';
			}

			$text = '';
			if ( 'icon' !== $view ) {
				$text = '<span class="imagint-share__label">' . esc_html( $label ) . '</span>';
			}

			// Icon-only buttons still need a name for screen readers.
			$aria = ' aria-label="' . esc_attr( sprintf( /* translators: %s: network name */ __( 'Share on %s', 'elementor-addon' ), $label ) ) . '"';
			$cls  = 'imagint-share__btn imagint-share__btn--' . esc_attr( $net );

			if ( 'copy' === $net || 'native' === $net ) {
				$aria = ' aria-label="' . esc_attr( $label ) . '"';
				$attr = ' type="button" data-share-action="' . esc_attr( $net ) . '"'
					. ' data-share-url="' . esc_attr( $data['url'] ) . '"'
					. ' data-share-title="' . esc_attr( $data['title'] ) . '"';

				if ( 'copy' === $net ) {
					$done = 'text' !== $view ? '<span class="imagint-share__icon imagint-share__icon--done">' . $this->svg( 'done' ) . '</span>' : '';
					$attr .= ' data-copied-text="' . esc_attr( $settings['copied_text'] ) . '"';
					$list .= '<li class="imagint-share__item"><button class="' . $cls . '"' . $attr . $aria . '>' . $icon . $done . $text . '</button></li>';
				} else {
					// Shown by the script only where the browser has a share sheet (always shown in the editor).
					$hidden = $editing ? '' : ' hidden';
					$list  .= '<li class="imagint-share__item"><button class="' . $cls . '"' . $attr . $aria . $hidden . '>' . $icon . $text . '</button></li>';
				}
				continue;
			}

			$list .= '<li class="imagint-share__item"><a class="' . $cls . '" href="' . esc_url( $this->network_url( $net, $data ), array( 'https', 'mailto' ) ) . '" target="_blank" rel="noopener noreferrer nofollow"' . $aria . '>' . $icon . $text . '</a></li>';
		}

		if ( '' === $list ) {
			$this->context_notice( __( 'Add at least one button.', 'elementor-addon' ) );
			return;
		}

		$classes = array(
			'imagint-share',
			'imagint-share--' . ( 'custom' === $settings['color_mode'] ? 'custom' : 'official' ),
			'imagint-share--' . ( 'icon' === $view ? 'icon' : ( 'text' === $view ? 'text' : 'icon-text' ) ),
			'is-' . sanitize_html_class( $settings['button_style'] ),
			'shape-' . sanitize_html_class( $settings['shape'] ),
		);

		$heading = ! empty( $settings['before_text'] ) ? '<span class="imagint-share__heading">' . esc_html( $settings['before_text'] ) . '</span>' : '';

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">' . $heading . '<ul class="imagint-share__list">' . $list . '</ul><span class="imagint-share__status" role="status" aria-live="polite"></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped above.
	}
}
