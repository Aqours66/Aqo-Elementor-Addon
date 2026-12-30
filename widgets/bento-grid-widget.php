<?php

/**
 * Bento Grid – Elementor Widget
 *
 * A plain bento-style image grid: tiles of different sizes (1x1, wide, tall, large)
 * packed into a responsive grid. No counter / "+N photos" overlay.
 */

if (!defined('ABSPATH')) exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;

class Elementor_Bento_Grid_Widget extends \Imagint_Base_Widget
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
				'tile_size' => array( 'label' => __( 'Tile Size', 'elementor-addon' ), 'type' => 'text', 'post' => '' ),
			),
		);
	}


    public function get_name()
    {
        return 'bento_grid';
    }

    public function get_title()
    {
        return __('Bento Grid', 'elementor-addon');
    }

    public function get_icon()
    {
        return 'eicon-gallery-grid';
    }

    public function get_keywords()
    {
        return ['bento', 'grid', 'gallery', 'masonry', 'mosaic', 'images', 'lightbox'];
    }

    public function get_style_depends()
    {
        return ['bento-grid-style'];
    }

    protected function register_controls()
    {
        $this->register_dynamic_source_section($this->get_dynamic_config());

        /* ---------------- Content: Images ---------------- */
        $this->start_controls_section(
            'section_images',
            ['label' => __('Images', 'elementor-addon')]
        );

        $repeater = new \Elementor\Repeater();

        $repeater->add_control('image', [
            'label'   => __('Image', 'elementor-addon'),
            'type'    => Controls_Manager::MEDIA,
            'dynamic' => array( 'active' => true ),
            'default' => ['url' => \Elementor\Utils::get_placeholder_image_src()],
        ]);

        $repeater->add_control('tile_size', [
            'label'   => __('Tile Size', 'elementor-addon'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'small',
            'options' => [
                'small' => __('Small (1 × 1)', 'elementor-addon'),
                'wide'  => __('Wide (2 × 1)', 'elementor-addon'),
                'tall'  => __('Tall (1 × 2)', 'elementor-addon'),
                'large' => __('Large (2 × 2)', 'elementor-addon'),
            ],
        ]);

        $repeater->add_control('alt', [
            'label'       => __('Alt Text', 'elementor-addon'),
            'description' => __( 'A short description of the picture, read aloud to visitors who cannot see it and used by search engines. Leave empty if the picture is only decoration.', 'elementor-addon' ),
            'type'        => Controls_Manager::TEXT,
            'placeholder' => __('Describe the image', 'elementor-addon'),
            'dynamic'     => ['active' => true],
        ]);

        $repeater->add_control('link', [
            'label'         => __('Link (optional)', 'elementor-addon'),
            'type'          => Controls_Manager::URL,
            'dynamic' => array( 'active' => true ),
            'placeholder'   => 'https://your-link.com',
            'show_external' => true,
            'default'       => ['url' => '', 'is_external' => false, 'nofollow' => false],
        ]);

        // Default: 7 tiles that fill a 4 x 3 grid exactly
        $sizes    = ['large', 'small', 'tall', 'small', 'wide', 'small', 'small'];
        $defaults = [];
        foreach ($sizes as $size) {
            $defaults[] = ['tile_size' => $size];
        }

        $this->add_control('items', [
            'type'        => Controls_Manager::REPEATER,
            'condition'   => ['dyn_source' => 'manual'],
            'fields'      => $repeater->get_controls(),
            'default'     => $defaults,
            'title_field' => '{{{ alt ? alt : "Image" }}} – {{{ tile_size }}}',
        ]);

        $this->add_group_control(Group_Control_Image_Size::get_type(), [
            'name'      => 'thumbnail',
            'default'   => 'large',
            'separator' => 'before',
        ]);

        $this->add_control('enable_lightbox', [
            'label'        => __('Open in Lightbox', 'elementor-addon'),
            'description'  => __('Images without a link open in the lightbox (see the Lightbox section for its options).', 'elementor-addon'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('Yes', 'elementor-addon'),
            'label_off'    => __('No', 'elementor-addon'),
            'return_value' => 'yes',
            'default'      => 'yes',
        ]);

        $this->end_controls_section();

        /* ---------------- Style: Layout ---------------- */
        $this->start_controls_section('section_style_layout', [
            'label' => __('Layout', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_responsive_control('columns', [
            'label'          => __('Columns', 'elementor-addon'),
            'type'           => Controls_Manager::SELECT,
            'options'        => ['2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6'],
            'default'        => '4',
            'tablet_default' => '3',
            'mobile_default' => '2',
            'selectors'      => [
                '{{WRAPPER}} .bgrid-grid' => '--bg-cols: {{VALUE}};',
            ],
        ]);

        $this->add_responsive_control('row_height', [
            'label'          => __('Row Height', 'elementor-addon'),
            'type'           => Controls_Manager::SLIDER,
            'size_units'     => ['px'],
            'range'          => ['px' => ['min' => 60, 'max' => 500]],
            'default'        => ['size' => 220, 'unit' => 'px'],
            'tablet_default' => ['size' => 180, 'unit' => 'px'],
            'mobile_default' => ['size' => 140, 'unit' => 'px'],
            'selectors'      => [
                '{{WRAPPER}} .bgrid-grid' => '--bg-row: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('gap', [
            'label'      => __('Gap', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => ['px' => ['min' => 0, 'max' => 60]],
            'default'    => ['size' => 12, 'unit' => 'px'],
            'selectors'  => [
                '{{WRAPPER}} .bgrid-grid' => '--bg-gap: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('border_radius', [
            'label'      => __('Border Radius', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => ['px' => ['min' => 0, 'max' => 60]],
            'default'    => ['size' => 16, 'unit' => 'px'],
            'selectors'  => [
                '{{WRAPPER}} .bgrid-grid .bgrid-item' => 'border-radius: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(Group_Control_Box_Shadow::get_type(), [
            'name'     => 'item_box_shadow',
            'selector' => '{{WRAPPER}} .bgrid-grid .bgrid-item',
        ]);

        $this->end_controls_section();

        /* ---------------- Style: Hover ---------------- */
        $this->start_controls_section('section_style_hover', [
            'label' => __('Hover Effect', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('enable_zoom', [
            'label'        => __('Zoom on Hover', 'elementor-addon'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('Yes', 'elementor-addon'),
            'label_off'    => __('No', 'elementor-addon'),
            'return_value' => 'yes',
            'default'      => 'yes',
        ]);

        $this->add_control('overlay_color', [
            'label'     => __('Overlay Color', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => 'rgba(0,0,0,0.25)',
            'selectors' => [
                '{{WRAPPER}} .bgrid-grid .bgrid-item::after' => 'background: {{VALUE}};',
            ],
        ]);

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
		$this->register_lightbox_controls(array(
			'toggle'    => false,
			'condition' => array( 'enable_lightbox' => 'yes' ),
		));
	}

	/**
	 * The lightbox follows this widget's own existing setting.
	 */
	protected function imagint_lightbox_enabled( $settings ) {
		return isset( $settings['enable_lightbox'] ) && 'yes' === $settings['enable_lightbox'];
	}

	/**
	 * Which elements the shared lightbox treats as gallery items.
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item' => '.bgrid-item',
			'exclude' => '.bgrid-item[href]:not([data-lb-full])',
		);
	}

    protected function render()
    {
        $settings = $this->get_settings_for_display();
        $dynamic  = $this->get_dynamic_items($settings, $this->get_dynamic_config());
        if (null !== $dynamic) {
            // Dynamic items have no per-tile size control, so repeat the same
            // 7-tile pattern the manual repeater ships with (fills a 4 x 3 grid).
            // An ACF sub-field mapped to "Tile Size" (small|wide|tall|large) wins.
            $pattern = ['large', 'small', 'tall', 'small', 'wide', 'small', 'small'];
            foreach ($dynamic as $i => $dyn_item) {
                if (empty($dyn_item['tile_size'])) {
                    $dynamic[$i]['tile_size'] = $pattern[$i % count($pattern)];
                }
            }
            $settings['items'] = $dynamic;
        }
        $items    = ! empty($settings['items']) ? $settings['items'] : [];

        if (empty($items)) {
            echo '<p>' . esc_html__('Please add some images.', 'elementor-addon') . '</p>';
            return;
        }

        $lightbox = isset($settings['enable_lightbox']) && 'yes' === $settings['enable_lightbox'];
        $classes  = 'bgrid-grid';
        if (isset($settings['enable_zoom']) && 'yes' === $settings['enable_zoom']) {
            $classes .= ' bgrid-zoom';
        }

        $group_label = (isset($settings['aria_label']) && '' !== trim((string) $settings['aria_label']))
            ? trim((string) $settings['aria_label'])
            : __('Image gallery', 'elementor-addon');

        echo '<div class="' . esc_attr($classes) . '" role="group" aria-label="' . esc_attr($group_label) . '">';

        foreach ($items as $index => $item) {
            $image_id  = isset($item['image']['id']) ? intval($item['image']['id']) : 0;
            $image_url = '';

            if ($image_id) {
                $image_url = Group_Control_Image_Size::get_attachment_image_src($image_id, 'thumbnail', $settings);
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

            $size = isset($item['tile_size']) ? $item['tile_size'] : 'small';
            if (! in_array($size, ['small', 'wide', 'tall', 'large'], true)) {
                $size = 'small';
            }

            $key = 'bg_item_' . $index;
            $this->add_render_attribute($key, 'class', ['bgrid-item', 'bgrid-' . $size]);

            $tag = 'div';
            if (! empty($item['link']['url'])) {
                // Custom link wins over the lightbox
                $tag = 'a';
                $this->add_link_attributes($key, $item['link']);
            } elseif ($lightbox) {
                $tag      = 'a';
                $full_url = $image_id ? wp_get_attachment_image_url($image_id, 'full') : '';
                // Opened by the shared Imagint lightbox (assets/lightbox/). Without JS the
                // link still goes to the full-size image.
                $lightbox_url = esc_url_raw($full_url ? $full_url : $image_url);
                $this->add_render_attribute($key, [
                    'href'                         => $lightbox_url,
                    'data-lb-full'                 => $lightbox_url,
                    // Keep Elementor's own lightbox (Site Settings > Lightbox) away from these links.
                    'data-elementor-open-lightbox' => 'no',
                    // Tells screen readers that activating the link opens the viewer, not another page.
                    'aria-haspopup'                => 'dialog',
                ]);
            }

            if ('a' === $tag && '' === trim((string) $alt)) {
                $this->add_render_attribute($key, 'aria-label', sprintf( /* translators: %d: image number */ __( 'View image %d', 'elementor-addon' ), $index + 1 ));
            }

            echo '<' . $tag . ' ' . $this->get_render_attribute_string($key) . '>';
            echo '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($alt) . '" loading="lazy" decoding="async">';
            echo '</' . $tag . '>';
        }

        echo '</div>';
    }
}
