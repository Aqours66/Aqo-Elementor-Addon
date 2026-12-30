<?php
if (! defined('ABSPATH')) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

require_once ELEMENTOR_ADDON_PATH . 'includes/class-base-widget.php';

class Elementor_Bento_Gallery_Widget extends Imagint_Base_Widget
{

    use \Imagint_Dynamic_Source;
    use \Imagint_Lightbox_Support;

    protected function get_dynamic_config()
    {
        return [
            'manual_key' => 'gallery_images',
            'gallery'    => true,
            'fields'     => [],
        ];
    }


    /* ===== BASICS ===== */
    public function get_name()
    {
        return 'bento_gallery';
    }
    public function get_title()
    {
        return __('Bento Gallery', 'elementor-addon');
    }
    public function get_icon()
    {
        return 'eicon-gallery-masonry';
    }
    // get_categories() inherited from base class
    public function get_keywords()
    {
        return ['gallery', 'grid', 'bento', 'images', 'lightbox'];
    }
    public function get_style_depends()
    {
        return ['bento-gallery-style'];
    }
    public function get_script_depends()
    {
        // Lightbox: shared module (assets/lightbox/), loaded by Imagint_Lightbox.
        return [];
    }

    /* ===== CONTROLS ===== */
    protected function register_controls()
    {
        $this->register_dynamic_source_section($this->get_dynamic_config());


        /* ---------- CONTENT → IMAGES ---------- */
        $this->start_controls_section(
            'section_images',
            ['label' => __('Images', 'elementor-addon')]
        );

        $this->add_control('gallery_notice', [
            'type' => Controls_Manager::RAW_HTML,
            'raw'  => __('Add 5 or more images, in order: the 1st becomes the large photo on the left, the next 4 fill the small grid on the right (2 top, 2 bottom). Any extra images stay hidden behind the bottom-right tile and open in the lightbox.', 'elementor-addon'),
            'content_classes' => 'elementor-descriptor',
        ]);

        $this->add_control('gallery_images', [
            'label'   => __('Gallery Images', 'elementor-addon'),
            'type'    => Controls_Manager::GALLERY,
            'dynamic' => array( 'active' => true ),
            'condition' => ['dyn_source' => 'manual'],
            'default' => [],
        ]);

        $this->add_control('enable_lightbox', [
            'label'        => __('Lightbox', 'elementor-addon'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('Yes', 'elementor-addon'),
            'label_off'    => __('No', 'elementor-addon'),
            'default'      => 'yes',
        ]);

        $this->end_controls_section();

        /* ---------- CONTENT → COUNT OVERLAY ---------- */
        $this->start_controls_section('section_count_overlay', [
            'label' => __('Image Count Overlay', 'elementor-addon'),
        ]);

        $this->add_control('show_count_overlay', [
            'label'        => __('Show on Bottom-Right Image', 'elementor-addon'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('Yes', 'elementor-addon'),
            'label_off'    => __('No', 'elementor-addon'),
            'default'      => 'yes',
            'description'  => __('Shown only when the gallery has more than 5 images.', 'elementor-addon'),
        ]);

        $this->add_control('count_overlay_format', [
            'label'       => __('Text Format', 'elementor-addon'),
            'type'        => Controls_Manager::TEXT,
            'default'     => __('{total} Photos', 'elementor-addon'),
            'description' => __('Use {total} for the total number of images in the gallery, and {remaining} for the number not shown on screen.', 'elementor-addon'),
            'condition'   => ['show_count_overlay' => 'yes'],
        ]);

        $this->end_controls_section();

        /* ---------- STYLE → GENERAL ---------- */
        $this->start_controls_section('section_style_general', [
            'label' => __('General', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_responsive_control('items_gap', [
            'label'      => __('Gap Between Images', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => [
                'px' => ['min' => 0, 'max' => 60],
            ],
            'default'    => ['unit' => 'px', 'size' => 12],
            'selectors'  => [
                '{{WRAPPER}} .bento-gallery-widget' => '--bento-gap: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('row_gap', [
            'label'      => __('Gap Between Top/Bottom Rows', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => [
                'px' => ['min' => 0, 'max' => 120],
            ],
            'default'    => ['unit' => 'px', 'size' => 48],
            'selectors'  => [
                '{{WRAPPER}} .bento-gallery-widget' => '--bento-row-gap: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('left_width', [
            'label'      => __('Large Image Width', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['%'],
            'range'      => [
                '%' => ['min' => 25, 'max' => 65],
            ],
            'default'    => ['unit' => '%', 'size' => 45],
            'selectors'  => [
                '{{WRAPPER}} .bento-gallery-widget' => '--bento-left-width: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('border_radius', [
            'label'      => __('Border Radius', 'elementor-addon'),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%'],
            'selectors'  => [
                '{{WRAPPER}} .bento-gallery-widget .bento-item' =>
                'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(Group_Control_Box_Shadow::get_type(), [
            'name'     => 'item_box_shadow',
            'selector' => '{{WRAPPER}} .bento-gallery-widget .bento-item',
        ]);

        $this->end_controls_section();

        /* ---------- STYLE → HOVER ---------- */
        $this->start_controls_section('section_style_hover', [
            'label' => __('Hover Effect', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('enable_zoom', [
            'label'     => __('Zoom on Hover', 'elementor-addon'),
            'type'      => Controls_Manager::SWITCHER,
            'label_on'  => __('Yes', 'elementor-addon'),
            'label_off' => __('No', 'elementor-addon'),
            'default'   => 'yes',
        ]);

        $this->add_control('overlay_color', [
            'label'     => __('Overlay Color', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => 'rgba(0,0,0,0.35)',
            'selectors' => [
                '{{WRAPPER}} .bento-gallery-widget .bento-item .bento-overlay' => 'background: {{VALUE}};',
            ],
        ]);

        $this->add_control('overlay_icon_color', [
            'label'     => __('Icon Color', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => [
                '{{WRAPPER}} .bento-gallery-widget .bento-item .bento-overlay svg' => 'stroke: {{VALUE}};',
            ],
        ]);

        $this->end_controls_section();

        /* ---------- STYLE → COUNT OVERLAY ---------- */
        $this->start_controls_section('section_style_count_overlay', [
            'label'     => __('Count Overlay', 'elementor-addon'),
            'tab'       => Controls_Manager::TAB_STYLE,
            'condition' => ['show_count_overlay' => 'yes'],
        ]);

        $this->add_control('count_overlay_bg', [
            'label'     => __('Background', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => 'rgba(0,0,0,0.55)',
            'selectors' => [
                '{{WRAPPER}} .bento-gallery-widget .bento-more-overlay' => 'background: {{VALUE}};',
            ],
        ]);

        $this->add_control('count_overlay_text_color', [
            'label'     => __('Text Color', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#ffffff',
            'selectors' => [
                '{{WRAPPER}} .bento-gallery-widget .bento-more-overlay' => 'color: {{VALUE}};',
            ],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'count_overlay_typo',
            'selector' => '{{WRAPPER}} .bento-gallery-widget .bento-more-overlay',
        ]);

        $this->end_controls_section();

		/* ---------- Lightbox (shared module) ---------- */
		$this->register_lightbox_controls(array(
			'toggle'    => false,
			'condition' => array( 'enable_lightbox' => 'yes' ),
		));
	}

	/**
	 * The lightbox follows this widget's own existing switch.
	 */
	protected function imagint_lightbox_enabled( $settings ) {
		return isset( $settings['enable_lightbox'] ) && 'yes' === $settings['enable_lightbox'];
	}

	/**
	 * Which elements the shared lightbox treats as gallery items.
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item' => '.bento-item',
			'exclude' => '.bento-placeholder',
			'itemsAttr' => 'data-lb-items',
		);
	}

    /* ===== FRONT-END RENDER ===== */
    protected function render()
    {
        $settings   = $this->get_settings_for_display();
        $dynamic    = $this->get_dynamic_items($settings, $this->get_dynamic_config());
        if (null !== $dynamic) {
            $settings['gallery_images'] = $dynamic;
        }
        $uid        = 'bg-' . $this->get_id();
        $all_images = is_array($settings['gallery_images']) ? $settings['gallery_images'] : [];
        $lightbox   = ('yes' === $settings['enable_lightbox']);

        if (empty($all_images)) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="bento-gallery-widget bento-empty">' . esc_html__('Add 5 or more images in the panel to preview the Bento Gallery.', 'elementor-addon') . '</div>';
            }
            return;
        }

        $total   = count($all_images);
        $images  = array_slice($all_images, 0, 5);

        // Pad up to 5 visible slots with the placeholder image so the grid shape never breaks.
        $placeholder = \Elementor\Utils::get_placeholder_image_src();
        while (count($images) < 5) {
            $images[] = ['id' => 0, 'url' => $placeholder];
        }

        $remaining   = max(0, $total - 5);
        $show_more   = ('yes' === $settings['show_count_overlay']) && $remaining > 0;
        $more_text   = str_replace(
            ['{total}', '{remaining}'],
            [$total, $remaining],
            $settings['count_overlay_format']
        );

        // Full list handed to JS so the lightbox can cycle through every image, not just the 5 shown.
        $lightbox_slides = array_map(function ($image) {
            $alt = $this->get_image_alt($image);
            return [
                'src'     => $image['url'],
                'alt'     => $alt,
                'caption' => $alt,
            ];
        }, $all_images);

        $zoom_class = ('yes' === $settings['enable_zoom']) ? 'bento-zoom' : '';

        // Screen readers: one named group, "opens a dialog" on the tiles that open the lightbox, and the padded
        // placeholder tiles (shown only to keep the grid shape) are hidden from them.
        $group_label = sprintf(
            /* translators: %d: number of images */
            _n('Image gallery, %d image', 'Image gallery, %d images', $total, 'elementor-addon'),
            $total
        );
        $more_label = sprintf(
            /* translators: %d: number of images */
            _n('View all %d image', 'View all %d images', $total, 'elementor-addon'),
            $total
        );
        $tile_attrs = function ($i, $is_more = false) use ($total, $lightbox, $more_label) {
            if ($i >= $total) {
                return ' aria-hidden="true"';
            }
            $out = '';
            if ($lightbox) {
                $out .= ' aria-haspopup="dialog"';
                if ($is_more) {
                    $out .= ' aria-label="' . esc_attr($more_label) . '"';
                }
            }
            return $out;
        };
?>
        <div class="bento-gallery-widget <?php echo esc_attr($zoom_class); ?>"
            id="<?php echo esc_attr($uid); ?>"
            <?php if ($lightbox) : ?>data-lb-items="<?php echo esc_attr(wp_json_encode($lightbox_slides)); ?>"<?php endif; ?>>

            <div class="bento-container" role="group" aria-label="<?php echo esc_attr($group_label); ?>">

                <div class="bento-item bento-large" data-index="0"<?php echo ($total > 0) ? ' data-lb-index="0"' : ''; ?><?php echo $tile_attrs(0); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                    <img src="<?php echo esc_url($images[0]['url']); ?>" alt="<?php echo esc_attr($this->get_image_alt($images[0])); ?>" loading="lazy" decoding="async" />
                    <span class="bento-overlay" aria-hidden="true"><?php echo $this->get_zoom_icon(); ?></span>
                </div>

                <div class="bento-right">
                    <div class="bento-row bento-row-top">
                        <?php for ($i = 1; $i <= 2; $i++) : ?>
                            <div class="bento-item bento-small<?php echo ($i >= $total) ? ' bento-placeholder' : ''; ?>" data-index="<?php echo esc_attr($i); ?>"<?php echo ($i < $total) ? ' data-lb-index="' . esc_attr($i) . '"' : ''; ?><?php echo $tile_attrs($i); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                                <img src="<?php echo esc_url($images[$i]['url']); ?>" alt="<?php echo esc_attr($this->get_image_alt($images[$i])); ?>" loading="lazy" decoding="async" />
                                <span class="bento-overlay" aria-hidden="true"><?php echo $this->get_zoom_icon(); ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <div class="bento-row bento-row-bottom">
                        <?php for ($i = 3; $i <= 4; $i++) : ?>
                            <?php $is_more_tile = ($i === 4 && $show_more); ?>
                            <div class="bento-item bento-small<?php echo $is_more_tile ? ' bento-has-more' : ''; ?><?php echo ($i >= $total) ? ' bento-placeholder' : ''; ?>" data-index="<?php echo esc_attr($i); ?>"<?php echo ($i < $total) ? ' data-lb-index="' . esc_attr($i) . '"' : ''; ?><?php echo $tile_attrs($i, $is_more_tile); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                                <img src="<?php echo esc_url($images[$i]['url']); ?>" alt="<?php echo esc_attr($this->get_image_alt($images[$i])); ?>" loading="lazy" decoding="async" />
                                <?php if ($is_more_tile) : ?>
                                    <span class="bento-more-overlay" aria-hidden="true"><?php echo esc_html($more_text); ?></span>
                                <?php else : ?>
                                    <span class="bento-overlay" aria-hidden="true"><?php echo $this->get_zoom_icon(); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

            </div>

        </div>
<?php
    }

    private function get_zoom_icon()
    {
        $svg = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>';
        return $this->render_safe_svg( $svg );
    }
}
