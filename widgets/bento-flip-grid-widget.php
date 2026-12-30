<?php
if (! defined('ABSPATH')) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Box_Shadow;

class Elementor_Bento_Flip_Grid_Widget extends \Imagint_Base_Widget
{
	use \Imagint_Lightbox_Support;


    public function get_name()
    {
        return 'bento_flip_grid';
    }

    public function get_title()
    {
        return __('Bento Flip Grid', 'elementor-addon');
    }

    public function get_icon()
    {
        return 'eicon-flip-box';
    }

    public function get_keywords()
    {
        return ['bento', 'grid', 'gallery', 'flip', 'hover', 'gsap'];
    }

    public function get_style_depends()
    {
        return ['bento-flip-grid-style'];
    }

    public function get_script_depends()
    {
        return ['gsap', 'gsap-flip', 'bento-flip-grid-script'];
    }

    protected function register_controls()
    {

        /* ---------- CONTENT ---------- */
        $this->start_controls_section('section_images', [
            'label' => __('Images', 'elementor-addon'),
        ]);

        $repeater = new Repeater();
        $repeater->add_control('image', [
            'label'   => __('Image', 'elementor-addon'),
            'type'    => Controls_Manager::MEDIA,
            'dynamic' => array( 'active' => true ),
            'default' => ['url' => \Elementor\Utils::get_placeholder_image_src()],
        ]);

        $this->add_control('grid_images', [
            'label'       => __('Grid Images', 'elementor-addon'),
            'type'        => Controls_Manager::REPEATER,
            'fields'      => $repeater->get_controls(),
            'default'     => [
                ['image' => ['url' => \Elementor\Utils::get_placeholder_image_src()]],
                ['image' => ['url' => \Elementor\Utils::get_placeholder_image_src()]],
                ['image' => ['url' => \Elementor\Utils::get_placeholder_image_src()]],
                ['image' => ['url' => \Elementor\Utils::get_placeholder_image_src()]],
                ['image' => ['url' => \Elementor\Utils::get_placeholder_image_src()]],
                ['image' => ['url' => \Elementor\Utils::get_placeholder_image_src()]],
            ],
            'title_field' => '{{{ image.url }}}',
        ]);

        $this->end_controls_section();

        /* ---------- STYLE → LAYOUT ---------- */
        $this->start_controls_section('section_style_layout', [
            'label' => __('Layout', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_responsive_control('grid_columns', [
            'label'      => __('Columns', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'range'      => ['px' => ['min' => 1, 'max' => 6]],
            'default'    => ['unit' => 'px', 'size' => 3],
            'tablet_default' => ['unit' => 'px', 'size' => 3],
            'mobile_default' => ['unit' => 'px', 'size' => 2],
            'description' => __('Number of columns in the grid. Set a different number for tablet and mobile with the device icons.', 'elementor-addon'),
            'selectors'  => [
                '{{WRAPPER}} .bfg-container' => '--bfg-columns: {{SIZE}};',
            ],
        ]);

        $this->add_responsive_control('grid_height', [
            'label'      => __('Item Height', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => [
                'px' => ['min' => 100, 'max' => 500],
            ],
            'default'    => ['unit' => 'px', 'size' => 250],
            'tablet_default' => ['unit' => 'px', 'size' => 200],
            'mobile_default' => ['unit' => 'px', 'size' => 160],
            'selectors'  => [
                '{{WRAPPER}} .bfg-container' => 'grid-auto-rows: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('grid_gap', [
            'label'      => __('Gap', 'elementor-addon'),
            'type'       => Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range'      => ['px' => ['min' => 0, 'max' => 60]],
            'default'    => ['unit' => 'px', 'size' => 15],
            'tablet_default' => ['unit' => 'px', 'size' => 12],
            'mobile_default' => ['unit' => 'px', 'size' => 10],
            'selectors'  => [
                '{{WRAPPER}} .bfg-container' => '--bfg-gap: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('expand_ratio', [
            'label'       => __('Hover Expand Ratio', 'elementor-addon'),
            'type'        => Controls_Manager::NUMBER,
            'min'         => 1,
            'max'         => 3,
            'step'        => 0.1,
            'default'     => 1.5,
            'tablet_default' => 1.3,
            'mobile_default' => 1.2,
            'description' => __('How much the hovered column and row expand (1.5 = 150% of a normal tile). Can be set per device.', 'elementor-addon'),
            'selectors'   => [
                '{{WRAPPER}} .bfg-container' => '--bfg-expand: {{VALUE}}fr;',
            ],
        ]);

        $this->add_responsive_control('border_radius', [
            'label'      => __('Border Radius', 'elementor-addon'),
            'type'       => Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%'],
            'default'    => ['top' => 12, 'right' => 12, 'bottom' => 12, 'left' => 12, 'unit' => 'px'],
            'selectors'  => [
                '{{WRAPPER}} .bfg-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(Group_Control_Box_Shadow::get_type(), [
            'name'     => 'item_box_shadow',
            'selector' => '{{WRAPPER}} .bfg-item',
        ]);

        $this->end_controls_section();

        /* ---------- STYLE → HOVER OVERLAY ---------- */
        $this->start_controls_section('section_style_overlay', [
            'label' => __('Hover Overlay', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('overlay_color', [
            'label'     => __('Idle Overlay Color', 'elementor-addon'),
            'type'      => Controls_Manager::COLOR,
            'default'   => 'rgba(51,51,51,0.35)',
            'selectors' => [
                '{{WRAPPER}} .bfg-overlay' => 'background-color: {{VALUE}};',
            ],
        ]);

        $this->add_control('animation_duration', [
            'label'   => __('Animation Duration (s)', 'elementor-addon'),
            'type'    => Controls_Manager::NUMBER,
            'min'     => 0.1,
            'max'     => 2,
            'step'    => 0.1,
            'default' => 0.4,
        ]);

        $this->end_controls_section();

        /* ---------- STYLE → PERFORMANCE ---------- */
        $this->start_controls_section('section_style_performance', [
            'label' => __('Performance', 'elementor-addon'),
            'tab'   => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('disable_mobile_animations', [
            'label'        => __('Disable Animations on Mobile', 'elementor-addon'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('Disabled', 'elementor-addon'),
            'label_off'    => __('Enabled', 'elementor-addon'),
            'return_value' => 'yes',
            'default'      => 'yes',
            'description'  => __('Phones (up to 767px). Improves performance and avoids tap problems.', 'elementor-addon'),
        ]);

        $this->add_control('disable_tablet_animations', [
            'label'        => __('Disable Animations on Tablet', 'elementor-addon'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('Disabled', 'elementor-addon'),
            'label_off'    => __('Enabled', 'elementor-addon'),
            'return_value' => 'yes',
            'default'      => '',
            'description'  => __('Tablets (768px to 1024px).', 'elementor-addon'),
        ]);

        $this->add_control('equal_tiles_when_off', [
            'label'        => __('Equal Tiles When Animations Are Off', 'elementor-addon'),
            'type'         => Controls_Manager::SWITCHER,
            'label_on'     => __('Yes', 'elementor-addon'),
            'label_off'    => __('No', 'elementor-addon'),
            'return_value' => 'yes',
            'default'      => 'yes',
            'description'  => __('Yes: all tiles are the same size. No: the middle tile stays enlarged.', 'elementor-addon'),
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
			'item' => '.bfg-item',
		);
	}

    protected function render()
    {
        $settings = $this->get_settings_for_display();
        $uid      = 'bfg-' . $this->get_id();
        $images   = is_array($settings['grid_images']) ? $settings['grid_images'] : [];
        $placeholder = \Elementor\Utils::get_placeholder_image_src();

        if (empty($images)) {
            return;
        }

        $expand_ratio = ! empty($settings['expand_ratio']) ? $settings['expand_ratio'] : 1.5;
        $duration     = ! empty($settings['animation_duration']) ? $settings['animation_duration'] : 0.4;
        $columns      = ! empty($settings['grid_columns']) ? intval($settings['grid_columns']) : 3;
        $mobile_disabled = ! empty($settings['disable_mobile_animations']) && $settings['disable_mobile_animations'] === 'yes';
        $tablet_disabled = ! empty($settings['disable_tablet_animations']) && $settings['disable_tablet_animations'] === 'yes';
        $equal_tiles     = ! empty($settings['equal_tiles_when_off']) && $settings['equal_tiles_when_off'] === 'yes';
?>
        <div class="bento-flip-grid-widget <?php echo $mobile_disabled ? 'bfg-no-mobile-anim' : ''; ?> <?php echo $tablet_disabled ? 'bfg-no-tablet-anim' : ''; ?>"
            id="<?php echo esc_attr($uid); ?>"
            data-expand-ratio="<?php echo esc_attr($expand_ratio); ?>"
            data-duration="<?php echo esc_attr($duration); ?>"
            data-columns="<?php echo esc_attr($columns); ?>"
            data-off-mobile="<?php echo $mobile_disabled ? '1' : '0'; ?>"
            data-off-tablet="<?php echo $tablet_disabled ? '1' : '0'; ?>"
            data-equal-off="<?php echo $equal_tiles ? '1' : '0'; ?>">
            <div class="bfg-container">
                <?php
                $total_images = count($images);
                foreach ($images as $index => $item) :
                    $url   = ! empty($item['image']['url']) ? $item['image']['url'] : $placeholder;
                    $alt   = $this->get_image_alt(isset($item['image']) ? $item['image'] : array());
                    $label = '' !== $alt
                        ? $alt
                        : sprintf(
                            /* translators: 1: image number, 2: total images */
                            __('Image %1$d of %2$d', 'elementor-addon'),
                            $index + 1,
                            $total_images
                        );
                ?>
                    <div class="bfg-item" data-index="<?php echo esc_attr($index); ?>" tabindex="0" role="img" aria-label="<?php echo esc_attr($label); ?>">
                        <img src="<?php echo esc_url($url); ?>" alt="" loading="lazy" decoding="async" />
                        <div class="bfg-overlay"></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
<?php
    }
}
