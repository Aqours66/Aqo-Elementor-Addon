<?php
/**
 * Team Member Widget
 *
 * A card for one person: photo, name, role, short bio and social links. Three layouts
 * (photo on top, photo behind the text with an overlay, photo on the side) and the social
 * icons can sit under the text or slide up over the photo on hover. Pure CSS, no script.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Team_Member_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_team_member';
	}

	public function get_title() {
		return __( 'Team Member', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_keywords() {
		return array( 'team', 'member', 'staff', 'person', 'profile', 'employee', 'about', 'social', 'bio' );
	}

	public function get_style_depends(): array {
		return array( 'team-member-style' );
	}

	protected function register_controls() {

		/* ---------------- Person ---------------- */
		$this->start_controls_section(
			'section_person',
			array(
				'label' => __( 'Person', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'image',
			array(
				'label'   => __( 'Photo', 'elementor-addon' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'image',
				'default' => 'large',
			)
		);
		$this->add_control(
			'name',
			array(
				'label'     => __( 'Name', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Alex Morgan', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'name_tag',
			array(
				'label'   => __( 'Name HTML Tag', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'p'    => 'p',
					'div'  => 'div',
				),
			)
		);
		$this->add_control(
			'role',
			array(
				'label'   => __( 'Role', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Creative Director', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'bio',
			array(
				'label'   => __( 'Short Bio', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'default' => __( 'Alex leads our design team and has spent ten years helping brands look good and work better.', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link (profile page)', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'description' => __( 'Makes the name a link. Leave empty for no link.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Social ---------------- */
		$this->start_controls_section(
			'section_social',
			array(
				'label' => __( 'Social Links', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'elementor-addon' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fab fa-linkedin-in',
					'library' => 'fa-brands',
				),
			)
		);
		$repeater->add_control(
			'label',
			array(
				'label'       => __( 'Name of the Site', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'LinkedIn',
				'description' => __( 'Read out by screen readers, for example LinkedIn.', 'elementor-addon' ),
			)
		);
		$repeater->add_control(
			'url',
			array(
				'label'   => __( 'Link', 'elementor-addon' ),
				'type'    => Controls_Manager::URL,
				'default' => array( 'url' => '#', 'is_external' => true ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'socials',
			array(
				'label'       => __( 'Links', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ label }}}',
				'default'     => array(
					array(
						'icon'  => array( 'value' => 'fab fa-linkedin-in', 'library' => 'fa-brands' ),
						'label' => 'LinkedIn',
						'url'   => array( 'url' => '#', 'is_external' => true ),
					),
					array(
						'icon'  => array( 'value' => 'fab fa-x-twitter', 'library' => 'fa-brands' ),
						'label' => 'X',
						'url'   => array( 'url' => '#', 'is_external' => true ),
					),
					array(
						'icon'  => array( 'value' => 'fas fa-envelope', 'library' => 'fa-solid' ),
						'label' => __( 'Email', 'elementor-addon' ),
						'url'   => array( 'url' => 'mailto:name@example.com' ),
					),
				),
			)
		);

		$this->add_control(
			'social_position',
			array(
				'label'     => __( 'Where to Show Them', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'below',
				'options'   => array(
					'below'   => __( 'Under the text', 'elementor-addon' ),
					'overlay' => __( 'Over the photo (on hover)', 'elementor-addon' ),
				),
				'condition' => array( 'layout!' => 'cover' ),
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Schema ---------------- */
		$this->start_controls_section(
			'section_schema',
			array(
				'label' => __( 'Search Engines (Person Schema)', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'schema',
			array(
				'label'        => __( 'Add Person Structured Data', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'Tells search engines who this person is: name, role, photo, bio, profile link and social profiles. Only what is shown on the card is used. Leave it off if an SEO plugin already prints this person.', 'elementor-addon' ),
			)
		);
		$this->add_control(
			'schema_works_for',
			array(
				'label'       => __( 'Works For (organization)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'Example Ltd',
				'description' => __( 'Optional. The company this person works for. Leave empty to leave it out.', 'elementor-addon' ),
				'condition'   => array( 'schema' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'   => __( 'Photo on top', 'elementor-addon' ),
					'cover' => __( 'Text over the photo', 'elementor-addon' ),
					'side'  => __( 'Photo on the side', 'elementor-addon' ),
				),
			)
		);
		$this->add_responsive_control(
			'ratio',
			array(
				'label'     => __( 'Photo Shape', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1 / 1',
				'options'   => array(
					'1 / 1' => __( 'Square', 'elementor-addon' ),
					'4 / 5' => __( 'Portrait (4:5)', 'elementor-addon' ),
					'3 / 4' => __( 'Portrait (3:4)', 'elementor-addon' ),
					'4 / 3' => __( 'Landscape (4:3)', 'elementor-addon' ),
					'auto'  => __( 'Original', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .itm-media' => 'aspect-ratio: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'side_width',
			array(
				'label'      => __( 'Photo Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array( 'min' => 20, 'max' => 100 ),
					'px' => array( 'min' => 100, 'max' => 600 ),
				),
				'default'        => array( 'size' => 40, 'unit' => '%' ),
				'mobile_default' => array( 'size' => 100, 'unit' => '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .itm-card.itm-layout-side .itm-media' => 'width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'layout' => 'side' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .itm-body'   => 'text-align: {{VALUE}};',
					'{{WRAPPER}} .itm-social' => 'justify-content: {{VALUE}};',
				),
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: card ---------------- */
		$this->start_controls_section(
			'style_card',
			array(
				'label' => __( 'Card', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_box_style( 'card', '{{WRAPPER}} .itm-card' );
		$this->add_responsive_control(
			'body_padding',
			array(
				'label'      => __( 'Text Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .itm-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_photo',
			array(
				'label' => __( 'Photo', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'photo_radius',
			array(
				'label'      => __( 'Photo Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .itm-media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'hover_zoom',
			array(
				'label'        => __( 'Zoom Photo on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'prefix_class' => 'itm-zoom-',
			)
		);
		$this->add_control(
			'grayscale',
			array(
				'label'        => __( 'Black & White Until Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'itm-gray-',
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'       => __( 'Overlay Color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Shown behind the text in the "Text over the photo" layout and behind the social icons on hover.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .itm-card' => '--itm-overlay: {{VALUE}};',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_text',
			array(
				'label' => __( 'Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_text_style( 'name', __( 'Name', 'elementor-addon' ), '{{WRAPPER}} .itm-name, {{WRAPPER}} .itm-name a' );
		$this->add_text_style( 'role', __( 'Role', 'elementor-addon' ), '{{WRAPPER}} .itm-role' );
		$this->add_text_style( 'bio', __( 'Bio', 'elementor-addon' ), '{{WRAPPER}} .itm-bio' );
		$this->add_responsive_control(
			'text_gap',
			array(
				'label'      => __( 'Space Between Texts', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .itm-body' => 'gap: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_social',
			array(
				'label' => __( 'Social Icons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'social_size',
			array(
				'label'      => __( 'Icon Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 40 ) ),
				'default'    => array( 'size' => 16, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .itm-social a' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'social_box',
			array(
				'label'      => __( 'Button Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 72 ) ),
				'default'    => array( 'size' => 38, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .itm-social a' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'social_gap',
			array(
				'label'      => __( 'Space Between', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .itm-social' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'social_radius',
			array(
				'label'      => __( 'Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%'  => array( 'min' => 0, 'max' => 50 ),
					'px' => array( 'min' => 0, 'max' => 40 ),
				),
				'default'    => array( 'size' => 50, 'unit' => '%' ),
				'selectors'  => array( '{{WRAPPER}} .itm-social a' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'social_tabs' );
		foreach ( array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '{{WRAPPER}} .itm-social a' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), '{{WRAPPER}} .itm-social a:hover, {{WRAPPER}} .itm-social a:focus-visible' ),
		) as $state => $conf ) {
			$this->start_controls_tab( 'social_tab_' . $state, array( 'label' => $conf[0] ) );
			$this->add_control(
				'social_color_' . $state,
				array(
					'label'     => __( 'Icon Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $conf[1] => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'social_bg_' . $state,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $conf[1] => 'background-color: {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function render_socials( $socials, $class ) {
		$rows = array();
		foreach ( $socials as $i => $item ) {
			if ( empty( $item['icon']['value'] ) || empty( $item['url']['url'] ) ) {
				continue;
			}
			$rows[] = array( $i, $item );
		}
		if ( ! $rows ) {
			return;
		}

		echo '<ul class="itm-social ' . esc_attr( $class ) . '">';
		foreach ( $rows as $row ) {
			list( $i, $item ) = $row;
			$key   = 'itm_social_' . $class . '_' . $i;
			$label = ! empty( $item['label'] ) ? $item['label'] : wp_parse_url( $item['url']['url'], PHP_URL_HOST );
			$this->add_render_attribute( $key, 'aria-label', (string) $label );
			$this->add_link_attributes( $key, $item['url'] );
			echo '<li><a ' . $this->get_render_attribute_string( $key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			Icons_Manager::render_icon( $item['icon'], array( 'aria-hidden' => 'true' ) );
			echo '</a></li>';
		}
		echo '</ul>';
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$layout   = in_array( $s['layout'], array( 'top', 'cover', 'side' ), true ) ? $s['layout'] : 'top';
		$socials  = ! empty( $s['socials'] ) && is_array( $s['socials'] ) ? $s['socials'] : array();
		$overlay  = ( 'cover' !== $layout && 'overlay' === $s['social_position'] );
		$tag      = Utils::validate_html_tag( $s['name_tag'] );
		$has_img  = ! empty( $s['image']['url'] );

		echo '<div class="itm-card itm-layout-' . esc_attr( $layout ) . ( $overlay ? ' has-social-overlay' : '' ) . '">';

		if ( $has_img ) {
			echo '<div class="itm-media">';
			echo Group_Control_Image_Size::get_attachment_image_html( $s, 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $overlay && $socials ) {
				$this->render_socials( $socials, 'itm-social-over' );
			}
			echo '</div>';
		}

		echo '<div class="itm-body">';

		if ( ! empty( $s['name'] ) ) {
			$name = esc_html( $s['name'] );
			if ( ! empty( $s['link']['url'] ) ) {
				$this->add_link_attributes( 'itm_name_link', $s['link'] );
				$name = '<a ' . $this->get_render_attribute_string( 'itm_name_link' ) . '>' . $name . '</a>';
			}
			echo '<' . esc_attr( $tag ) . ' class="itm-name">' . $name . '</' . esc_attr( $tag ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( ! empty( $s['role'] ) ) {
			echo '<div class="itm-role">' . esc_html( $s['role'] ) . '</div>';
		}
		if ( ! empty( $s['bio'] ) ) {
			echo '<p class="itm-bio">' . nl2br( esc_html( $s['bio'] ) ) . '</p>';
		}
		if ( ! $overlay && $socials ) {
			$this->render_socials( $socials, 'itm-social-below' );
		}

		echo '</div></div>';

		if ( isset( $s['schema'] ) && 'yes' === $s['schema'] && ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$this->render_person_schema( $s, $socials );
		}
	}

	/**
	 * Person structured data (JSON-LD) for the card.
	 *
	 * @param array $s       Widget settings.
	 * @param array $socials Social link rows.
	 */
	private function render_person_schema( $s, $socials ) {
		$image = '';
		if ( ! empty( $s['image']['url'] ) && Utils::get_placeholder_image_src() !== $s['image']['url'] ) {
			$image = $s['image']['url'];
			if ( ! empty( $s['image']['id'] ) ) {
				$full = wp_get_attachment_image_url( (int) $s['image']['id'], 'full' );
				if ( $full ) {
					$image = $full;
				}
			}
		}

		$links = array();
		foreach ( $socials as $item ) {
			if ( ! empty( $item['icon']['value'] ) && ! empty( $item['url']['url'] ) ) {
				$links[] = $item['url']['url'];
			}
		}

		Imagint_Person_Schema::render(
			array(
				'name'        => isset( $s['name'] ) ? $s['name'] : '',
				'job_title'   => isset( $s['role'] ) ? $s['role'] : '',
				'description' => isset( $s['bio'] ) ? $s['bio'] : '',
				'image'       => $image,
				'url'         => isset( $s['link']['url'] ) ? $s['link']['url'] : '',
				'links'       => $links,
				'works_for'   => isset( $s['schema_works_for'] ) ? $s['schema_works_for'] : '',
			)
		);
	}
}
