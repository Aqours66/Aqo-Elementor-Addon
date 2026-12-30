<?php
/**
 * Logo Marquee Widget
 *
 * Seamless, infinite horizontal ticker for logos (or any images).
 * The markup is rendered twice (second copy is aria-hidden) so the
 * loop works even without JavaScript; the script then tops the strip
 * up with extra copies on wide screens and sets an exact duration so
 * the speed stays constant no matter how many logos there are.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Image_Size;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Logo_Marquee_Widget extends Imagint_Base_Widget {

	use \Imagint_Dynamic_Source;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'logos',
			'fields'     => array(
				'image' => array( 'label' => __( 'Image', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'alt' => array( 'label' => __( 'Alt Text', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'link' => array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
			),
		);
	}


	public function get_name() {
		return 'logo_marquee';
	}

	public function get_title() {
		return __( 'Logo Marquee', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-logo';
	}

	public function get_keywords() {
		return array( 'logo', 'marquee', 'ticker', 'clients', 'brands', 'partners', 'scroll', 'infinite' );
	}

	public function get_script_depends(): array {
		return array( 'logo-marquee-script', 'marquee-pause-script' );
	}

	public function get_style_depends(): array {
		return array( 'logo-marquee-style', 'marquee-pause-style' );
	}

	protected function register_controls() {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );

		/* ---------------- Content: Logos ---------------- */
		$this->start_controls_section(
			'section_logos',
			array(
				'label' => __( 'Logos', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
			)
		);

		$repeater->add_control(
			'alt',
			array(
				'label'       => __( 'Alt Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'label_block' => true,
				'description' => __( 'Leave empty to use the alt text from the media library.', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'         => __( 'Link', 'elementor-addon' ),
				'type'          => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
				'placeholder'   => 'https://your-link.com',
				'show_external' => true,
			)
		);

		$this->add_control(
			'logos',
			array(
				'label'       => __( 'Logos', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'dyn_source' => 'manual' ),
				'default'     => array(
					array( 'image' => array( 'url' => Utils::get_placeholder_image_src() ) ),
					array( 'image' => array( 'url' => Utils::get_placeholder_image_src() ) ),
					array( 'image' => array( 'url' => Utils::get_placeholder_image_src() ) ),
					array( 'image' => array( 'url' => Utils::get_placeholder_image_src() ) ),
					array( 'image' => array( 'url' => Utils::get_placeholder_image_src() ) ),
				),
				'title_field' => '<img src="{{ image.url }}" alt="" style="height:1.4em;width:auto;vertical-align:middle;margin-right:6px;"> {{{ alt || "Logo" }}}',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'logo',
				'default'   => 'medium',
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Marquee ---------------- */
		$this->start_controls_section(
			'section_marquee',
			array(
				'label' => __( 'Marquee', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'direction',
			array(
				'label'                => __( 'Direction', 'elementor-addon' ),
				'type'                 => Controls_Manager::SELECT,
				'options'              => array(
					'left'  => __( 'Right to left', 'elementor-addon' ),
					'right' => __( 'Left to right', 'elementor-addon' ),
				),
				'default'              => 'left',
				'selectors_dictionary' => array(
					'left'  => 'normal',
					'right' => 'reverse',
				),
				'selectors'            => array(
					'{{WRAPPER}} .lmq-track' => 'animation-direction: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'speed',
			array(
				'label'       => __( 'Speed (px per second)', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min'  => 10,
						'max'  => 300,
						'step' => 5,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 60,
				),
				'render_type' => 'template',
			)
		);

		$this->add_control(
			'pause_on_hover',
			array(
				'label'        => __( 'Pause on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_pause_button',
			array(
				'label'        => __( 'Show Pause Button', 'elementor-addon' ),
				'description'  => __( 'Lets visitors stop the movement. Recommended for accessibility (WCAG 2.2.2).', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'fade_edges',
			array(
				'label'        => __( 'Fade Edges', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Logos ---------------- */
		$this->start_controls_section(
			'section_style_logos',
			array(
				'label' => __( 'Logos', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'logo_height',
			array(
				'label'      => __( 'Logo Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 16,
						'max' => 200,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 48,
				),
				'selectors'  => array(
					'{{WRAPPER}} .lmq-marquee' => '--lmq-logo-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'logo_gap',
			array(
				'label'      => __( 'Space Between Logos', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 200,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 64,
				),
				'selectors'  => array(
					'{{WRAPPER}} .lmq-marquee' => '--lmq-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'grayscale',
			array(
				'label'        => __( 'Grayscale, Color on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			)
		);

		$this->start_controls_tabs( 'tabs_logo_opacity' );

		$this->start_controls_tab(
			'tab_logo_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'logo_opacity',
			array(
				'label'     => __( 'Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .lmq-item .lmq-img' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_logo_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'logo_opacity_hover',
			array(
				'label'     => __( 'Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .lmq-item:hover .lmq-img, {{WRAPPER}} .lmq-item:focus-visible .lmq-img' => 'opacity: {{SIZE}};',
				),
			)
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'fade_width',
			array(
				'label'      => __( 'Edge Fade Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array(
						'min' => 2,
						'max' => 40,
					),
					'px' => array(
						'min' => 20,
						'max' => 400,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 10,
				),
				'selectors'  => array(
					'{{WRAPPER}} .lmq-marquee' => '--lmq-fade: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'fade_edges' => 'yes' ),
				'separator'  => 'before',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$dynamic  = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings['logos'] = $dynamic;
		}
		$logos    = ! empty( $settings['logos'] ) ? $settings['logos'] : array();

		$primary = '';
		$copy    = '';
		foreach ( $logos as $index => $logo ) {
			$primary .= $this->get_item_html( $logo, $settings, $index, false );
			$copy    .= $this->get_item_html( $logo, $settings, $index, true );
		}

		if ( '' === $primary ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Add some logos to start the marquee.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$speed = ! empty( $settings['speed']['size'] ) ? (float) $settings['speed']['size'] : 60;
		$speed = max( 5, $speed );

		$classes = array( 'lmq-marquee' );
		// Direction is per-device (selectors on the control). The class below is only
		// kept for widgets saved before that, so they still reverse without a CSS regeneration.
		$has_device_direction = false;
		foreach ( $settings as $key => $value ) {
			if ( 0 === strpos( $key, 'direction_' ) && '' !== $value && null !== $value ) {
				$has_device_direction = true;
				break;
			}
		}
		if ( ! $has_device_direction && 'right' === ( $settings['direction'] ?? '' ) ) {
			$classes[] = 'lmq-reverse';
		}
		if ( 'yes' === $settings['pause_on_hover'] ) {
			$classes[] = 'lmq-pause';
		}
		if ( 'yes' === $settings['fade_edges'] ) {
			$classes[] = 'lmq-fade';
		}
		if ( 'yes' === $settings['grayscale'] ) {
			$classes[] = 'lmq-grayscale';
		}

		// Every value below is escaped inside get_item_html() or here.
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		$show_pause = 'yes' === $settings['show_pause_button'];
		if ( $show_pause ) {
			echo '<div class="imagint-mq-wrap">';
		}
		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-speed="' . esc_attr( $speed ) . '" data-scroll-label="' . esc_attr__( 'Scrollable logo list', 'elementor-addon' ) . '">';
		echo '<div class="lmq-track">';
		echo '<div class="lmq-group">' . $primary . '</div>';
		echo '<div class="lmq-group" aria-hidden="true">' . $copy . '</div>';
		echo '</div></div>';
		if ( $show_pause ) {
			printf(
				'<button type="button" class="imagint-mq-pause" aria-pressed="false" aria-label="%1$s" data-label-pause="%1$s" data-label-play="%2$s"><svg class="imagint-mq-icon-pause" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><rect x="3" y="2" width="3.5" height="12" rx="1"/><rect x="9.5" y="2" width="3.5" height="12" rx="1"/></svg><svg class="imagint-mq-icon-play" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M4 2.5v11a.8.8 0 0 0 1.2.7l9-5.5a.8.8 0 0 0 0-1.4l-9-5.5A.8.8 0 0 0 4 2.5z"/></svg></button></div>',
				esc_attr__( 'Pause animation', 'elementor-addon' ),
				esc_attr__( 'Play animation', 'elementor-addon' )
			);
		}
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Build the markup for one logo.
	 *
	 * @param array $logo     Repeater row.
	 * @param array $settings Widget settings.
	 * @param int   $index    Row index.
	 * @param bool  $is_copy  True for the aria-hidden duplicate.
	 * @return string Escaped HTML, or empty string if the row has no image.
	 */
	private function get_item_html( $logo, $settings, $index, $is_copy ) {
		$image_id = isset( $logo['image']['id'] ) ? (int) $logo['image']['id'] : 0;
		$src      = '';

		if ( $image_id ) {
			$src = Group_Control_Image_Size::get_attachment_image_src( $image_id, 'logo', $settings );
		}
		if ( ! $src && ! empty( $logo['image']['url'] ) ) {
			$src = $logo['image']['url'];
		}
		if ( ! $src ) {
			return '';
		}

		$url = ! empty( $logo['link']['url'] ) ? $logo['link']['url'] : '';

		// Alt text: own field, then media library. A linked logo with no
		// alt text would have no accessible name, so fall back to the host.
		$alt = isset( $logo['alt'] ) ? trim( $logo['alt'] ) : '';
		if ( '' === $alt && $image_id ) {
			$alt = trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
		}
		if ( '' === $alt && $url ) {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			$alt  = $host ? $host : '';
		}
		if ( $is_copy ) {
			$alt = '';
		}

		// Intrinsic ratio so the strip can be measured before images load.
		$size_attrs = '';
		if ( $image_id ) {
			$full = wp_get_attachment_image_src( $image_id, 'full' );
			if ( $full && ! empty( $full[1] ) && ! empty( $full[2] ) ) {
				$size_attrs = ' width="' . (int) $full[1] . '" height="' . (int) $full[2] . '"';
			}
		}

		$img = '<img class="lmq-img" src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '"' . $size_attrs . ' loading="eager" decoding="async" draggable="false">';

		if ( ! $url ) {
			return '<div class="lmq-item">' . $img . '</div>';
		}

		$key = 'lmq_link_' . ( $is_copy ? 'c' : 'p' ) . '_' . $index;
		$this->add_render_attribute( $key, 'class', 'lmq-item' );
		$this->add_link_attributes( $key, $logo['link'] );
		if ( $is_copy ) {
			$this->add_render_attribute( $key, 'tabindex', '-1' );
		}

		return '<a ' . $this->get_render_attribute_string( $key ) . '>' . $img . '</a>';
	}
}
