<?php

/**
 * Diamond Gallery – Elementor Widget
 *
 * Images are shown as interlocking diamonds. Hovering (or keyboard focusing)
 * a diamond morphs it into a full square and dims the rest.
 */

if (!defined('ABSPATH')) exit;

class Elementor_Diamond_Gallery_Widget extends \Imagint_Base_Widget
{

	use \Imagint_Dynamic_Source;
	use \Imagint_Lightbox_Support;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'items',
			'fields'     => array(
				'image' => array( 'label' => __( 'Image', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'alt' => array( 'label' => __( 'Alt Text', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
				'link' => array( 'label' => __( 'Link', 'elementor-addon' ), 'type' => 'link', 'post' => 'link' ),
			),
		);
	}


    public function get_name()
    {
        return 'diamond_gallery';
    }

    public function get_title()
    {
        return __('Diamond Gallery', 'elementor-addon');
    }

    public function get_icon()
    {
        return 'eicon-gallery-justified';
    }

    public function get_keywords()
    {
        return ['gallery', 'diamond', 'hover', 'grid', 'honeycomb', 'image', 'clip'];
    }

    public function get_style_depends()
    {
        return ['diamond-gallery-style'];
    }

    public function get_script_depends()
    {
        return ['diamond-gallery-script'];
    }

    protected function register_controls()
    {
        $this->register_dynamic_source_section($this->get_dynamic_config());

        /* ---------------- Content ---------------- */
        $this->start_controls_section(
            'section_content',
            [
                'label' => __('Images', 'elementor-addon'),
            ]
        );

        $repeater = new \Elementor\Repeater();

        $repeater->add_control(
            'image',
            [
                'label'   => __('Image', 'elementor-addon'),
                'type'    => \Elementor\Controls_Manager::MEDIA,
                'dynamic' => array( 'active' => true ),
                'default' => [
                    'url' => \Elementor\Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'alt',
            [
                'label'       => __('Alt Text', 'elementor-addon'),
                'description' => __( 'A short description of the picture, read aloud to visitors who cannot see it and used by search engines. Leave empty if the picture is only decoration.', 'elementor-addon' ),
                'type'        => \Elementor\Controls_Manager::TEXT,
                'placeholder' => __('Describe the image', 'elementor-addon'),
                'dynamic'     => ['active' => true],
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'         => __('Link (optional)', 'elementor-addon'),
                'type'          => \Elementor\Controls_Manager::URL,
                'dynamic' => array( 'active' => true ),
                'placeholder'   => 'https://your-link.com',
                'show_external' => true,
                'default'       => [
                    'url'         => '',
                    'is_external' => false,
                    'nofollow'    => false,
                ],
            ]
        );

        $this->add_control(
            'items',
            [
                'type'         => \Elementor\Controls_Manager::REPEATER,
                'fields'       => $repeater->get_controls(),
                'condition'    => ['dyn_source' => 'manual'],
                'default'      => array_fill(0, 8, []),
                'title_field'  => '{{{ alt ? alt : "Image" }}}',
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Image_Size::get_type(),
            [
                'name'      => 'thumbnail',
                'default'   => 'large',
                'separator' => 'before',
            ]
        );

        $this->end_controls_section();

        /* ---------------- Style: Layout ---------------- */
        $this->start_controls_section(
            'section_style_layout',
            [
                'label' => __('Layout', 'elementor-addon'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'diamond_fit',
            [
                'label'                => __('Width', 'elementor-addon'),
                'description'          => __('Fill container: the cell size is calculated so the gallery spans the full width of its container. Cell Size below is then ignored on that device.', 'elementor-addon'),
                'type'                 => \Elementor\Controls_Manager::SELECT,
                'default'              => 'fixed',
                'options'              => [
                    'fixed' => __('Fixed (use Cell Size)', 'elementor-addon'),
                    'fill'  => __('Fill container width (100%)', 'elementor-addon'),
                ],
                'selectors_dictionary' => [
                    'fixed' => 'initial',
                    'fill'  => 'calc((100cqw - (var(--dg-cols) - 1) * var(--dg-gap)) / var(--dg-cols))',
                ],
                'selectors'            => [
                    '{{WRAPPER}} .dg-gallery' => '--dg-fill-size: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'diamond_size',
            [
                'label'          => __('Cell Size (px)', 'elementor-addon'),
                'description'    => __('Each diamond is twice this size. A row of N diamonds is 2N cells wide, so lower the size or use fewer per row on small screens.', 'elementor-addon'),
                'type'           => \Elementor\Controls_Manager::SLIDER,
                'size_units'     => ['px'],
                'range'          => ['px' => ['min' => 30, 'max' => 300]],
                'default'        => ['size' => 100, 'unit' => 'px'],
                'tablet_default' => ['size' => 80, 'unit' => 'px'],
                'mobile_default' => ['size' => 50, 'unit' => 'px'],
                'selectors'      => [
                    '{{WRAPPER}} .dg-gallery' => '--dg-size: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'diamonds_per_row',
            [
                'label'                => __('Diamonds per Row', 'elementor-addon'),
                'description'          => __('Rows alternate between this number and one less (honeycomb). Tip: use 2 on phones with a larger Cell Size.', 'elementor-addon'),
                'type'                 => \Elementor\Controls_Manager::SELECT,
                'default'              => '3',
                'tablet_default'       => '3',
                'mobile_default'       => '3',
                'options'              => [
                    '2' => '2',
                    '3' => '3',
                    '4' => '4',
                    '5' => '5',
                ],
                'selectors_dictionary' => [
                    '2' => '4; --dg-s2: 2; --dg-s3: initial; --dg-s4: initial; --dg-s5: initial',
                    '3' => '6; --dg-s2: initial; --dg-s3: 2; --dg-s4: initial; --dg-s5: initial',
                    '4' => '8; --dg-s2: initial; --dg-s3: initial; --dg-s4: 2; --dg-s5: initial',
                    '5' => '10; --dg-s2: initial; --dg-s3: initial; --dg-s4: initial; --dg-s5: 2',
                ],
                'selectors'            => [
                    '{{WRAPPER}} .dg-gallery' => '--dg-cols: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'diamond_gap',
            [
                'label'     => __('Gap (px)', 'elementor-addon'),
                'type'      => \Elementor\Controls_Manager::SLIDER,
                'range'     => ['px' => ['min' => 0, 'max' => 30]],
                'default'   => ['size' => 5],
                'selectors' => [
                    '{{WRAPPER}} .dg-gallery' => '--dg-gap: {{SIZE}}px;',
                ],
            ]
        );

        $this->add_responsive_control(
            'gallery_align',
            [
                'label'     => __('Alignment', 'elementor-addon'),
                'type'      => \Elementor\Controls_Manager::CHOOSE,
                'options'   => [
                    'flex-start' => [
                        'title' => __('Left', 'elementor-addon'),
                        'icon'  => 'eicon-h-align-left',
                    ],
                    'center'     => [
                        'title' => __('Center', 'elementor-addon'),
                        'icon'  => 'eicon-h-align-center',
                    ],
                    'flex-end'   => [
                        'title' => __('Right', 'elementor-addon'),
                        'icon'  => 'eicon-h-align-right',
                    ],
                ],
                'default'   => 'center',
                'selectors' => [
                    '{{WRAPPER}} .dg-wrap' => 'justify-content: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        /* ---------------- Style: Hover ---------------- */
        $this->start_controls_section(
            'section_style_hover',
            [
                'label' => __('Hover Effect', 'elementor-addon'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'hover_speed',
            [
                'label'     => __('Morph Speed (s)', 'elementor-addon'),
                'type'      => \Elementor\Controls_Manager::SLIDER,
                'range'     => ['px' => ['min' => 0.1, 'max' => 1.5, 'step' => 0.05]],
                'default'   => ['size' => 0.25],
                'selectors' => [
                    '{{WRAPPER}} .dg-gallery' => '--dg-speed: {{SIZE}}s;',
                ],
            ]
        );

        $this->add_control(
            'dim_others',
            [
                'label'        => __('Dim Other Images', 'elementor-addon'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'elementor-addon'),
                'label_off'    => __('No', 'elementor-addon'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'dim_level',
            [
                'label'     => __('Dim Level', 'elementor-addon'),
                'description' => __('Lower = darker.', 'elementor-addon'),
                'type'      => \Elementor\Controls_Manager::SLIDER,
                'range'     => ['px' => ['min' => 0.1, 'max' => 1, 'step' => 0.05]],
                'default'   => ['size' => 0.5],
                'condition' => ['dim_others' => 'yes'],
                'selectors' => [
                    '{{WRAPPER}} .dg-gallery' => '--dg-dim: {{SIZE}};',
                ],
            ]
        );

        $this->end_controls_section();

        /* ---------------- Style: Container ---------------- */
        $this->start_controls_section(
            'section_style_container',
            [
                'label' => __('Container', 'elementor-addon'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Background::get_type(),
            [
                'name'     => 'container_background',
                'types'    => ['classic', 'gradient'],
                'selector' => '{{WRAPPER}} .dg-wrap',
            ]
        );

        $this->add_responsive_control(
            'container_padding',
            [
                'label'      => __('Padding', 'elementor-addon'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .dg-wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'container_radius',
            [
                'label'      => __('Border Radius', 'elementor-addon'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .dg-wrap' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        /* ---------------- Style: Images ---------------- */
        $this->start_controls_section(
            'section_style_images',
            [
                'label' => __('Images', 'elementor-addon'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'image_position',
            [
                'label'     => __('Image Position', 'elementor-addon'),
                'type'      => \Elementor\Controls_Manager::SELECT,
                'options'   => [
                    'center' => __('Center', 'elementor-addon'),
                    'top'    => __('Top', 'elementor-addon'),
                    'bottom' => __('Bottom', 'elementor-addon'),
                    'left'   => __('Left', 'elementor-addon'),
                    'right'  => __('Right', 'elementor-addon'),
                ],
                'default'   => 'center',
                'selectors' => [
                    '{{WRAPPER}} .dg-gallery .dg-item img' => 'object-position: {{VALUE}};',
                ],
            ]
        );

        $this->start_controls_tabs('image_state_tabs');

        $this->start_controls_tab('image_state_normal', ['label' => __('Normal', 'elementor-addon')]);

        $this->add_group_control(
            \Elementor\Group_Control_Css_Filter::get_type(),
            [
                'name'     => 'image_filters',
                'selector' => '{{WRAPPER}} .dg-gallery .dg-item img',
            ]
        );

        $this->end_controls_tab();

        $this->start_controls_tab('image_state_hover', ['label' => __('Hover', 'elementor-addon')]);

        $this->add_group_control(
            \Elementor\Group_Control_Css_Filter::get_type(),
            [
                'name'     => 'image_filters_hover',
                'selector' => '{{WRAPPER}} .dg-gallery .dg-item:hover img, {{WRAPPER}} .dg-gallery .dg-item:focus-visible img, {{WRAPPER}} .dg-gallery .dg-item.is-inview img',
            ]
        );

        $this->add_control(
            'image_hover_scale',
            [
                'label'     => __('Image Zoom', 'elementor-addon'),
                'type'      => \Elementor\Controls_Manager::SLIDER,
                'range'     => ['px' => ['min' => 1, 'max' => 1.5, 'step' => 0.01]],
                'selectors' => [
                    '{{WRAPPER}} .dg-gallery .dg-item:hover img, {{WRAPPER}} .dg-gallery .dg-item:focus-visible img, {{WRAPPER}} .dg-gallery .dg-item.is-inview img' => 'transform: scale({{SIZE}});',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_control(
            'focus_outline_color',
            [
                'label'     => __('Keyboard Focus Outline Color', 'elementor-addon'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'separator' => 'before',
                'selectors' => [
                    '{{WRAPPER}} .dg-gallery .dg-item:focus-visible' => 'outline-color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

		/* ---------- Accessibility ---------- */
		$this->start_controls_section(
			'section_a11y',
			[
				'label' => __('Accessibility', 'elementor-addon'),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'aria_label',
			[
				'label'       => __('Gallery Label For Screen Readers', 'elementor-addon'),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => __('Image gallery', 'elementor-addon'),
				'description' => __('Read out when a screen reader reaches the gallery, for example "Project photos". Leave empty to use "Image gallery".', 'elementor-addon'),
				'dynamic'     => ['active' => true],
			]
		);

		$this->end_controls_section();

		/* ---------- Lightbox (shared module) ---------- */
		$this->register_lightbox_controls();
	}

	/**
	 * Which elements the shared lightbox treats as gallery items.
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item' => '.dg-item',
			'exclude' => 'a.dg-item',
		);
	}

    protected function render()
    {
        $settings = $this->get_settings_for_display();
        $dynamic  = $this->get_dynamic_items($settings, $this->get_dynamic_config());
        if (null !== $dynamic) {
            $settings['items'] = $dynamic;
        }

        if (empty($settings['items'])) {
            echo '<p>' . esc_html__('Please add some images.', 'elementor-addon') . '</p>';
            return;
        }

        $gallery_class = 'dg-gallery';
        if (isset($settings['dim_others']) && 'yes' === $settings['dim_others']) {
            $gallery_class .= ' dg-dim';
        }

        $group_label = (isset($settings['aria_label']) && '' !== trim((string) $settings['aria_label']))
            ? trim((string) $settings['aria_label'])
            : __('Image gallery', 'elementor-addon');
        $has_lightbox = (null !== $this->get_imagint_lightbox_config());

        echo '<div class="dg-wrap"><div class="' . esc_attr($gallery_class) . '" role="group" aria-label="' . esc_attr($group_label) . '">';

        foreach ($settings['items'] as $index => $item) {
            $image_id  = isset($item['image']['id']) ? intval($item['image']['id']) : 0;
            $image_url = '';

            if ($image_id) {
                $image_url = \Elementor\Group_Control_Image_Size::get_attachment_image_src($image_id, 'thumbnail', $settings);
            }
            if (! $image_url && ! empty($item['image']['url'])) {
                $image_url = $item['image']['url'];
            }
            if (! $image_url) {
                continue;
            }

            $alt = isset($item['alt']) ? trim($item['alt']) : '';
            if ('' === $alt && $image_id) {
                $alt = get_post_meta($image_id, '_wp_attachment_image_alt', true);
            }

            $key = 'dg_item_' . $index;
            $this->add_render_attribute($key, 'class', 'dg-item');

            $has_link = ! empty($item['link']['url']);
            if ($has_link) {
                $this->add_link_attributes($key, $item['link']);
            } elseif ($has_lightbox) {
                // Opened by the shared lightbox, which also makes the tile focusable (role=button).
                $this->add_render_attribute($key, 'aria-haspopup', 'dialog');
            }
            $tag = $has_link ? 'a' : 'div';

            if ('a' === $tag && '' === trim((string) $alt)) {
                $this->add_render_attribute($key, 'aria-label', sprintf( __( 'View image %d', 'elementor-addon' ), $index + 1 ));
            }

            echo '<' . $tag . ' ' . $this->get_render_attribute_string($key) . '>';
            echo '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($alt) . '" loading="lazy" decoding="async">';
            echo '</' . $tag . '>';
        }

        echo '</div></div>';
    }
}
