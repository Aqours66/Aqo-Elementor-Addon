<?php
/**
 * Site Logo Widget
 *
 * Shows the site logo (from Appearance > Customize > Site Identity), a custom
 * image, or the site title as text. Meant for headers built in Templates, so a
 * site works the same without Elementor Pro.
 *
 * Extra: the logo can shrink when a header from Templates is scrolled
 * (Style > "Width when header is scrolled").
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Site_Logo_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_site_logo';
	}

	public function get_title() {
		return __( 'Site Logo', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-site-logo';
	}

	public function get_keywords() {
		return array( 'logo', 'site', 'brand', 'header', 'title', 'identity' );
	}

	public function get_style_depends(): array {
		return array( 'site-logo-style' );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */

		$this->start_controls_section(
			'section_logo',
			array(
				'label' => __( 'Logo', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Logo Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'site_logo',
				'options' => array(
					'site_logo' => __( 'Site logo (from Site Identity)', 'elementor-addon' ),
					'custom'    => __( 'Custom image', 'elementor-addon' ),
					'title'     => __( 'Site title (text)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'site_logo_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to the Customizer */
					__( 'The logo is set in %s. If none is set here, the site title is shown instead.', 'elementor-addon' ),
					'<a href="' . esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Appearance → Customize → Site Identity', 'elementor-addon' ) . '</a>'
				),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				'condition'       => array( 'source' => 'site_logo' ),
			)
		);

		$this->add_control(
			'custom_image',
			array(
				'label'     => __( 'Choose Image', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
				'condition' => array( 'source' => 'custom' ),
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'logo_size',
				'default'   => 'full',
				'separator' => 'none',
				'condition' => array( 'source' => array( 'site_logo', 'custom' ) ),
			)
		);

		$this->add_control(
			'show_tagline',
			array(
				'label'        => __( 'Show Tagline', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Shows the site tagline under the site title (used when the title is shown as text).', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'link_to',
			array(
				'label'     => __( 'Link', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'home',
				'separator' => 'before',
				'options'   => array(
					'home'   => __( 'Home page', 'elementor-addon' ),
					'custom' => __( 'Custom URL', 'elementor-addon' ),
					'none'   => __( 'No link', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'custom_link',
			array(
				'label'       => __( 'Custom URL', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com',
				'condition'   => array( 'link_to' => 'custom' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: logo ---------------- */

		$this->start_controls_section(
			'section_style_logo',
			array(
				'label' => __( 'Logo', 'elementor-addon' ),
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
				'selectors' => array(
					'{{WRAPPER}} .imagint-logo' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 20, 'max' => 600 ),
					'%'  => array( 'min' => 5, 'max' => 100 ),
					'vw' => array( 'min' => 5, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-logo img' => 'width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'source' => array( 'site_logo', 'custom' ) ),
			)
		);

		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Max Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array( 'min' => 20, 'max' => 600 ),
					'%'  => array( 'min' => 5, 'max' => 100 ),
					'vw' => array( 'min' => 5, 'max' => 100 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-logo img' => 'max-width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'source' => array( 'site_logo', 'custom' ) ),
			)
		);

		$this->add_control(
			'scrolled_width',
			array(
				'label'       => __( 'Width When Header Is Scrolled', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', '%' ),
				'range'       => array(
					'px' => array( 'min' => 20, 'max' => 600 ),
					'%'  => array( 'min' => 5, 'max' => 100 ),
				),
				'description' => __( 'Makes the logo smaller (or bigger) once a header from Imagint Addons → Templates has changed on scroll. Leave empty to keep the same size.', 'elementor-addon' ),
				'selectors'   => array(
					'.imagint-tb-header.is-scrolled {{WRAPPER}} .imagint-logo img' => 'width: {{SIZE}}{{UNIT}};',
				),
				'condition'   => array( 'source' => array( 'site_logo', 'custom' ) ),
			)
		);

		$this->add_control(
			'opacity',
			array(
				'label'     => __( 'Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.1, 'max' => 1, 'step' => 0.05 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-logo img' => 'opacity: {{SIZE}};',
				),
				'condition' => array( 'source' => array( 'site_logo', 'custom' ) ),
			)
		);

		$this->add_control(
			'opacity_hover',
			array(
				'label'     => __( 'Opacity On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.1, 'max' => 1, 'step' => 0.05 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-logo__link:hover img' => 'opacity: {{SIZE}};',
				),
				'condition' => array( 'source' => array( 'site_logo', 'custom' ) ),
			)
		);

		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-logo img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'  => array( 'source' => array( 'site_logo', 'custom' ) ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: text ---------------- */

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Site Title (text)', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .imagint-logo__title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-logo__title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'title_color_hover',
			array(
				'label'     => __( 'Title Colour On Hover', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-logo__link:hover .imagint-logo__title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'tagline_typography',
				'label'     => __( 'Tagline Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .imagint-logo__tagline',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'tagline_color',
			array(
				'label'     => __( 'Tagline Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-logo__tagline' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * The <img> for the chosen source, or '' when the site title should be used.
	 */
	private function get_image_html( array $settings ) {
		if ( 'title' === $settings['source'] ) {
			return '';
		}

		if ( 'site_logo' === $settings['source'] ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
			if ( ! $logo_id ) {
				return '';
			}
			$settings['custom_image'] = array(
				'id'  => $logo_id,
				'url' => (string) wp_get_attachment_url( $logo_id ),
			);
		}

		if ( empty( $settings['custom_image']['url'] ) && empty( $settings['custom_image']['id'] ) ) {
			return '';
		}

		return Group_Control_Image_Size::get_attachment_image_html( $settings, 'logo_size', 'custom_image' );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$name     = get_bloginfo( 'name' );
		$image    = $this->get_image_html( $settings );

		if ( '' !== $image ) {
			$inner = '<span class="imagint-logo__img">' . $image . '</span>';
		} else {
			$inner = '<span class="imagint-logo__text"><span class="imagint-logo__title">' . esc_html( $name ) . '</span>';
			if ( 'yes' === $settings['show_tagline'] ) {
				$tagline = get_bloginfo( 'description' );
				if ( '' !== $tagline ) {
					$inner .= '<span class="imagint-logo__tagline">' . esc_html( $tagline ) . '</span>';
				}
			}
			$inner .= '</span>';
		}

		echo '<div class="imagint-logo">';

		if ( 'none' === $settings['link_to'] ) {
			echo '<span class="imagint-logo__link">' . $inner . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
		} else {
			$this->add_render_attribute( 'logo_link', 'class', 'imagint-logo__link' );

			if ( 'custom' === $settings['link_to'] && ! empty( $settings['custom_link']['url'] ) ) {
				$this->add_link_attributes( 'logo_link', $settings['custom_link'] );
			} else {
				$this->add_render_attribute( 'logo_link', 'href', esc_url( home_url( '/' ) ) );
				$this->add_render_attribute( 'logo_link', 'rel', 'home' );
			}

			// A logo image can have an empty alt text, so the link always has a name.
			if ( '' !== $image ) {
				$this->add_render_attribute( 'logo_link', 'aria-label', $name );
			}

			echo '<a ' . $this->get_render_attribute_string( 'logo_link' ) . '>' . $inner . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes escaped by Elementor.
		}

		echo '</div>';
	}
}
