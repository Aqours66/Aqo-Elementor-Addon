<?php
if (! defined('ABSPATH')) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

class Elementor_Coverflow_Gallery_Widget extends \Imagint_Base_Widget
{

	use \Imagint_Dynamic_Source;
	use \Imagint_Lightbox_Support;

	protected function get_dynamic_config() {
		return array(
			'manual_key' => 'slides',
			'fields'     => array(
				'image' => array( 'label' => __( 'Image', 'elementor-addon' ), 'type' => 'image', 'post' => 'image' ),
				'title' => array( 'label' => __( 'Title', 'elementor-addon' ), 'type' => 'text', 'post' => 'title' ),
			),
		);
	}


    /* ===== BASICS ===== */
    public function get_name()
    {
        return 'coverflow_gallery';
    }
    public function get_title()
    {
        return __('Coverflow Gallery', 'elementor-addon');
    }
    public function get_icon()
    {
        return 'eicon-carousel';
    }
    public function get_keywords()
    {
        return ['gallery', 'carousel', 'coverflow', '3d', 'slider', 'images'];
    }
    public function get_style_depends()
    {
        return ['coverflow-gallery-style'];
    }
    public function get_script_depends()
    {
        return ['coverflow-gallery-script'];
    }

    /* ===== CONTROLS ===== */
    protected function register_controls()
    {
        $this->register_dynamic_source_section($this->get_dynamic_config());

        /* ---------- CONTENT → SLIDES ---------- */
        $this->start_controls_section(
            'section_slides',
            ['label' => __('Slides', 'elementor-addon')]
        );

        $repeater = new \Elementor\Repeater();

        $repeater->add_control('image', [
            'label'   => __('Image', 'elementor-addon'),
            'type'    => Controls_Manager::MEDIA,
            'dynamic' => array( 'active' => true ),
            'default' => ['url' => \Elementor\Utils::get_placeholder_image_src()],
        ]);

        $repeater->add_control('title', [
            'label'   => __('Title', 'elementor-addon'),
            'type'    => Controls_Manager::TEXT,
            'dynamic' => array( 'active' => true ),
            'default' => __('Slide title', 'elementor-addon'),
        ]);

        $this->add_control('slides', [
            'type'        => Controls_Manager::REPEATER,
            'condition'   => ['dyn_source' => 'manual'],
            'fields'      => $repeater->get_controls(),
            'title_field' => '{{{ title }}}',
            'default'     => [
                [
                    'title' => __('Urban exploration', 'elementor-addon'),
                    'image' => ['url' => \Elementor\Utils::get_placeholder_image_src()],
                ],
                [
                    'title' => __('Night scene', 'elementor-addon'),
                    'image' => ['url' => \Elementor\Utils::get_placeholder_image_src()],
                ],
                [
                    'title' => __('Wildflowers', 'elementor-addon'),
                    'image' => ['url' => \Elementor\Utils::get_placeholder_image_src()],
                ],
                [
                    'title' => __('Street view', 'elementor-addon'),
                    'image' => ['url' => \Elementor\Utils::get_placeholder_image_src()],
                ],
                [
                    'title' => __('Train tracks', 'elementor-addon'),
                    'image' => ['url' => \Elementor\Utils::get_placeholder_image_src()],
                ],
            ],
        ]);

        $this->add_control('initial_slide', [
            'label'       => __('Initial Active Slide', 'elementor-addon'),
            'type'        => Controls_Manager::NUMBER,
            'default'     => 0,
            'min'         => 0,
            'description' => __('0-indexed. E.g. 2 starts on the 3rd slide.', 'elementor-addon'),
        ]);

        $this->end_controls_section();

        /* ---------- CONTENT → PLAYBACK ---------- */
        $this->start_controls_section('section_playback', [
            'label' => __('Playback', 'elementor-addon'),
        ]);

        $this->add_control('loop', [
            'label'       => __('Loop', 'elementor-addon'),
            'type'        => Controls_Manager::SWITCHER,
            'label_on'    => __('Yes', 'elementor-addon'),
            'label_off'   => __('No', 'elementor-addon'),
            'default'     => 'no',
            'description' => __('Wrap around from the last slide back to the first (and vice versa).', 'elementor-addon'),
        ]);

        $this->add_control('autoplay', [
            'label'     => __('Autoplay', 'elementor-addon'),
            'type'      => Controls_Manager::SWITCHER,
            'label_on'  => __('Yes', 'elementor-addon'),
            'label_off' => __('No', 'elementor-addon'),
            'default'   => 'no',
        ]);

        $this->add_control('autoplay_speed', [
            'label'     => __('Autoplay Speed (ms)', 'elementor-addon'),
            'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
            'type'      => Controls_Manager::NUMBER,
            'default'   => 3000,
            'min'       => 500,
            'step'      => 100,
            'condition' => ['autoplay' => 'yes'],
        ]);

        $this->add_control('pause_on_hover', [
            'label'     => __('Pause on Hover', 'elementor-addon'),
            'type'      => Controls_Manager::SWITCHER,
            'label_on'  => __('Yes', 'elementor-addon'),
            'label_off' => __('No', 'elementor-addon'),
            'default'   => 'yes',
            'condition' => ['autoplay' => 'yes'],
        ]);

        $this->add_control('autoplay_loop_notice', [
            'type'             => Controls_Manager::RAW_HTML,
            'raw'              => __('Autoplay will still stop at the last slide unless Loop is also turned on.', 'elementor-addon'),
            'content_classes'  => 'elementor-descriptor',
            'condition'        => ['autoplay' => 'yes', 'loop!' => 'yes'],
        ]);

        $this->end_controls_section();

        /* ---------- STYLE → SLIDES ---------- */
        $this->start_controls_section('section_style_slides', [
            'label' => __('Slides', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_responsive_control('slide_width', [
            'label'      => __('Slide Width', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => [
                'px' => ['min' => 80, 'max' => 500],
            ],
            'default'    => ['unit' => 'px', 'size' => 200],
            'tablet_default' => ['unit' => 'px', 'size' => 160],
            'mobile_default'  => ['unit' => 'px', 'size' => 120],
            'selectors'  => [
                '{{WRAPPER}} .coverflow-gallery-widget' => '--cf-slide-width: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('aspect_ratio', [
            'label'   => __('Aspect Ratio', 'elementor-addon'),
            'type'    => Controls_Manager::SELECT,
            'default' => '3/4',
            'options' => [
                '3/4'  => __('Portrait (3:4)', 'elementor-addon'),
                '1/1'  => __('Square (1:1)', 'elementor-addon'),
                '4/3'  => __('Landscape (4:3)', 'elementor-addon'),
                '16/9' => __('Widescreen (16:9)', 'elementor-addon'),
            ],
            'selectors' => [
                '{{WRAPPER}} .coverflow-gallery-widget' => '--cf-aspect-ratio: {{VALUE}};',
            ],
        ]);

        $this->add_responsive_control('slide_gap', [
            'label'      => __('Gap Between Slides', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => [
                'px' => ['min' => 0, 'max' => 80],
            ],
            'default'    => ['unit' => 'px', 'size' => 16],
            'selectors'  => [
                '{{WRAPPER}} .coverflow-gallery-widget' => '--cf-gap: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('perspective', [
            'label'      => __('3D Perspective', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => [
                'px' => ['min' => 300, 'max' => 3000],
            ],
            'default'    => ['unit' => 'px', 'size' => 1200],
            'description' => __('Lower values = stronger 3D effect.', 'elementor-addon'),
            'selectors'  => [
                '{{WRAPPER}} .coverflow-gallery-widget' => '--cf-perspective: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('rotation_angle', [
            'label'      => __('Tilt Angle (deg)', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['deg'],
            'range'      => [
                'deg' => ['min' => 0, 'max' => 90],
            ],
            'default'    => ['unit' => 'deg', 'size' => 60],
        ]);

        $this->add_control('inactive_scale', [
            'label'      => __('Inactive Slide Scale', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['%'],
            'range'      => [
                '%' => ['min' => 50, 'max' => 100, 'step' => 1],
            ],
            'default'    => ['unit' => '%', 'size' => 85],
        ]);

        $this->add_control('border_radius', [
            'label'      => __('Image Border Radius', 'elementor-addon'),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%'],
            'selectors'  => [
                '{{WRAPPER}} .coverflow-gallery-widget .cf-slide-inner img' =>
                'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(Group_Control_Box_Shadow::get_type(), [
            'name'     => 'slide_box_shadow',
            'selector' => '{{WRAPPER}} .coverflow-gallery-widget .cf-slide-inner img',
        ]);

        $this->end_controls_section();

        /* ---------- STYLE → TITLE ---------- */
        $this->start_controls_section('section_style_title', [
            'label' => __('Slide Title', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('title_color', [
            'label'     => __('Text Color', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#404040',
            'selectors' => [
                '{{WRAPPER}} .coverflow-gallery-widget .cf-title' => 'color: {{VALUE}};',
            ],
        ]);

        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name'     => 'title_typo',
            'selector' => '{{WRAPPER}} .coverflow-gallery-widget .cf-title',
        ]);

        $this->end_controls_section();

        /* ---------- STYLE → CONTROLS BAR ---------- */
        $this->start_controls_section('section_style_controls', [
            'label' => __('Controls Bar', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('controls_position', [
            'label'   => __('Position', 'elementor-addon'),
            'type'    => Controls_Manager::SELECT,
            'default' => 'inline',
            'options' => [
                'inline' => __('Below Slides (default)', 'elementor-addon'),
                'fixed'  => __('Floating, Fixed to Screen Bottom', 'elementor-addon'),
            ],
        ]);

        $this->add_control('controls_bg', [
            'label'     => __('Background', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => 'rgba(0,0,0,0.05)',
            'selectors' => [
                '{{WRAPPER}} .coverflow-gallery-widget .cf-controls' => 'background: {{VALUE}};',
            ],
        ]);

        $this->add_control('nav_color', [
            'label'     => __('Arrow / Dot Color', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => 'rgba(0,0,0,0.6)',
            'selectors' => [
                '{{WRAPPER}} .coverflow-gallery-widget .cf-nav' => 'color: {{VALUE}};',
                '{{WRAPPER}} .coverflow-gallery-widget .cf-dot' => 'background-color: {{VALUE}};',
            ],
        ]);

        $this->add_control('nav_active_color', [
            'label'     => __('Active Dot Color', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => '#1a1a1a',
            'selectors' => [
                '{{WRAPPER}} .coverflow-gallery-widget .cf-dot.active' => 'background-color: {{VALUE}};',
            ],
        ]);

        $this->end_controls_section();

		/* ---------- Lightbox (shared module) ---------- */
		$this->register_lightbox_controls();
	}

	/**
	 * Which elements the shared lightbox treats as gallery items.
	 */
	protected function imagint_lightbox_selectors() {
		return array(
			'item' => '.cf-slide img',
			'trigger' => '.cf-slide.active img',
			'visibleOnly' => false,
		);
	}

    /* ===== FRONT-END RENDER ===== */
    protected function render()
    {
        $settings = $this->get_settings_for_display();
        $dynamic  = $this->get_dynamic_items($settings, $this->get_dynamic_config());
        if (null !== $dynamic) {
            $settings['slides'] = $dynamic;
        }
        $uid      = 'cf-' . $this->get_id();
        $slides   = is_array($settings['slides']) ? $settings['slides'] : [];

        if (empty($slides)) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div class="coverflow-gallery-widget cf-empty">' . esc_html__('Add slides in the panel to preview the Coverflow Gallery.', 'elementor-addon') . '</div>';
            }
            return;
        }

        $count    = count($slides);
        $initial  = isset($settings['initial_slide']) ? intval($settings['initial_slide']) : 0;
        $initial  = max(0, min($count - 1, $initial));
        $angle    = isset($settings['rotation_angle']['size']) ? floatval($settings['rotation_angle']['size']) : 60;
        $scale    = isset($settings['inactive_scale']['size']) ? floatval($settings['inactive_scale']['size']) / 100 : 0.85;
        $position = ! empty($settings['controls_position']) ? $settings['controls_position'] : 'inline';
        $loop     = ('yes' === $settings['loop']);
        $autoplay = ('yes' === $settings['autoplay']);
        $ap_speed = isset($settings['autoplay_speed']) ? intval($settings['autoplay_speed']) : 3000;
        $pause_on_hover = ('yes' === $settings['pause_on_hover']);
?>
        <div class="coverflow-gallery-widget cf-controls-<?php echo esc_attr($position); ?>"
            id="<?php echo esc_attr($uid); ?>"
            data-active="<?php echo esc_attr($initial); ?>"
            data-angle="<?php echo esc_attr($angle); ?>"
            data-scale="<?php echo esc_attr($scale); ?>"
            data-loop="<?php echo $loop ? 'true' : 'false'; ?>"
            data-autoplay="<?php echo $autoplay ? 'true' : 'false'; ?>"
            data-autoplay-speed="<?php echo esc_attr($ap_speed); ?>"
            data-pause-hover="<?php echo $pause_on_hover ? 'true' : 'false'; ?>">

            <div class="cf-viewport">
                <div class="cf-track">
                    <?php foreach ($slides as $index => $slide) :
                        $img_url = ! empty($slide['image']['url']) ? $slide['image']['url'] : \Elementor\Utils::get_placeholder_image_src();
                        $title   = ! empty($slide['title']) ? $slide['title'] : '';
                    ?>
                        <div class="cf-slide" data-index="<?php echo esc_attr($index); ?>">
                            <div class="cf-slide-inner">
                                <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy" decoding="async" />
                                <?php if ($title) : ?>
                                    <div class="cf-title"><?php echo esc_html($title); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="cf-controls">
                <button class="cf-nav cf-prev" aria-label="<?php esc_attr_e('Previous', 'elementor-addon'); ?>">
                    <?php echo $this->get_chevron_icon('left'); ?>
                </button>
                <div class="cf-dots">
                    <?php foreach ($slides as $index => $slide) : ?>
                        <span class="cf-dot<?php echo ($index === $initial) ? ' active' : ''; ?>" data-index="<?php echo esc_attr($index); ?>" role="button" tabindex="0" aria-label="<?php echo esc_attr(sprintf(__('Go to slide %d', 'elementor-addon'), $index + 1)); ?>"></span>
                    <?php endforeach; ?>
                </div>
                <button class="cf-nav cf-next" aria-label="<?php esc_attr_e('Next', 'elementor-addon'); ?>">
                    <?php echo $this->get_chevron_icon('right'); ?>
                </button>
            </div>

        </div>
<?php
    }

    private function get_chevron_icon($direction)
    {
        if ('left' === $direction) {
            return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>';
        }
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>';
    }
}
