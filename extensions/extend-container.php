<?php
if (!defined('ABSPATH')) exit;

/**
 * Imagint Magic Scroll
 *
 * Scroll-linked effects (vertical, horizontal, opacity, blur, rotate, scale, skew, 3D rotate, grayscale, clip reveal, presets)
 * for widgets and containers, modelled after Premium Addons "Magic Scroll".
 */
class Imagint_Magic_Scroll
{
    public function __construct()
    {
        // Widgets (Advanced tab, under Layout)
        add_action('elementor/element/common/section_custom_css_pro/after_section_end', [$this, 'register_controls'], 999, 2);

        // Containers (Advanced tab, under Motion Effects / Custom CSS)
        add_action('elementor/element/after_section_end', [$this, 'register_container_controls'], 999, 2);

        // Load assets only where used
        add_action('elementor/frontend/widget/before_render', [$this, 'maybe_enqueue']);
        add_action('elementor/frontend/container/before_render', [$this, 'maybe_enqueue']);
        add_action('elementor/frontend/section/before_render', [$this, 'maybe_enqueue']);
        add_action('elementor/frontend/column/before_render', [$this, 'maybe_enqueue']);
        add_action('elementor/preview/enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function register_container_controls($element, $section_id)
    {
        if (!in_array($element->get_name(), ['container', 'section', 'column'], true)) return;
        if (!in_array($section_id, ['section_custom_css_pro', 'section_custom_css'], true)) return;

        $this->register_controls($element, $section_id);
    }

    public function maybe_enqueue($element)
    {
        if ('yes' === $element->get_settings('ims_enable')) {
            $this->enqueue_assets();
        }
    }

    public function enqueue_assets()
    {
        if (class_exists('Assets_Loader')) {
            Assets_Loader::enqueue_extension_assets('magic-scroll');
        }
    }

    /**
     * Add a frontend-available control (value is exposed to JS via data-settings / editor model).
     */
    private function add($element, $id, $args)
    {
        $args['frontend_available'] = true;
        $element->add_control($id, $args);
    }

    public function register_controls($element, $args)
    {
        // Register only once per element
        if (!empty($element->get_controls('ims_enable'))) return;

        $C  = \Elementor\Controls_Manager::class;
        $on = ['ims_enable' => 'yes'];

        $element->start_controls_section('imagint_magic_scroll_section', [
            'label' => __('Imagint Magic Scroll', 'elementor-addon'),
            'tab'   => $C::TAB_ADVANCED,
        ]);

        $this->add($element, 'ims_enable', [
            'label'        => __('Enable Magic Scroll', 'elementor-addon'),
            'type'         => $C::SWITCHER,
            'label_on'     => __('Yes', 'elementor-addon'),
            'label_off'    => __('No', 'elementor-addon'),
            'return_value' => 'yes',
            'default'      => '',
            'prefix_class' => 'ims-enabled-',
        ]);

        // ---------- Children (containers only) ----------
        $is_container = in_array($element->get_name(), ['container', 'section', 'column'], true);
        if ($is_container) {
            $this->add($element, 'ims_target', [
                'label'       => __('Apply To', 'elementor-addon'),
                'type'        => $C::SELECT,
                'options'     => [
                    'self'     => __('This container', 'elementor-addon'),
                    'children' => __('Its children, one by one', 'elementor-addon'),
                ],
                'default'     => 'self',
                'description' => __('"Its children" gives every widget or container inside this one the same effects, each starting a little after the previous one. The children follow this container\'s position on the screen. Do not also turn on Magic Scroll on the children.', 'elementor-addon'),
                'condition'   => $on,
            ]);
            $this->add($element, 'ims_child_lag', [
                'label'       => __('Delay Between Children (%)', 'elementor-addon'),
                'type'        => $C::SLIDER,
                'range'       => ['px' => ['min' => 0, 'max' => 40, 'step' => 1]],
                'default'     => ['size' => 10],
                'description' => __('How much later each child starts, as a share of the scroll distance. 0 = all together.', 'elementor-addon'),
                'condition'   => $on + ['ims_target' => 'children'],
            ]);
            $this->add($element, 'ims_child_selector', [
                'label'       => __('Children Selector (optional)', 'elementor-addon'),
                'type'        => $C::TEXT,
                'placeholder' => '.my-card',
                'description' => __('Leave empty to use the direct children. Or type a CSS selector, for example .my-card, to animate those elements inside this container (cards of a Loop Grid, for example).', 'elementor-addon'),
                'label_block' => true,
                'condition'   => $on + ['ims_target' => 'children'],
            ]);
        }

        // ---------- Global options ----------
        $this->add($element, 'ims_relative', [
            'label'     => __('Effects Relative To', 'elementor-addon'),
            'type'      => $C::SELECT,
            'options'   => [
                'viewport' => __('Viewport (element position)', 'elementor-addon'),
                'page'     => __('Entire Page (scroll progress)', 'elementor-addon'),
            ],
            'default'   => 'viewport',
            'condition' => $on,
        ]);

        $this->add($element, 'ims_devices', [
            'label'       => __('Apply Effects On', 'elementor-addon'),
            'type'        => $C::SELECT2,
            'multiple'    => true,
            'label_block' => true,
            'options'     => [
                'desktop' => __('Desktop', 'elementor-addon'),
                'tablet'  => __('Tablet', 'elementor-addon'),
                'mobile'  => __('Mobile', 'elementor-addon'),
            ],
            'default'     => ['desktop', 'tablet', 'mobile'],
            'condition'   => $on,
        ]);

        $this->add($element, 'ims_smoothness', [
            'label'       => __('Smoothness', 'elementor-addon'),
            'type'        => $C::SLIDER,
            'range'       => ['px' => ['min' => 0, 'max' => 10, 'step' => 0.5]],
            'default'     => ['size' => 3],
            'description' => __('0 follows the scroll exactly. Higher values add easing. Only used by the JavaScript engine.', 'elementor-addon'),
            'condition'   => $on,
        ]);

        $this->add($element, 'ims_engine', [
            'label'       => __('Engine', 'elementor-addon'),
            'type'        => $C::SELECT,
            'options'     => [
                'auto' => __('Light (scroll-driven, when supported)', 'elementor-addon'),
                'js'   => __('JavaScript (keeps Smoothness)', 'elementor-addon'),
            ],
            'default'     => 'auto',
            'description' => __('Light lets the browser play the effect with the scroll, with no script running on each frame, and follows the scroll exactly. Browsers without support, and elements inside a parent with hidden or scrolling overflow, use JavaScript automatically. The editor always uses JavaScript.', 'elementor-addon'),
            'condition'   => $on,
        ]);

        $this->add($element, 'ims_easing', [
            'label'     => __('Easing Curve', 'elementor-addon'),
            'type'      => $C::SELECT,
            'options'   => [
                'linear' => __('Linear', 'elementor-addon'),
                'smooth' => __('Smooth (soft start & end)', 'elementor-addon'),
            ],
            'default'   => 'linear',
            'condition' => $on,
        ]);

        $this->add($element, 'ims_clip_x', [
            'label'        => __('Prevent Horizontal Scrollbar', 'elementor-addon'),
            'type'         => $C::SWITCHER,
            'return_value' => 'yes',
            'default'      => '',
            'description'  => __('Clips sideways overflow on the page when effects move or rotate this element past the screen edge.', 'elementor-addon'),
            'condition'    => $on,
        ]);

        // ---------- Presets ----------
        $this->fx_heading($element, 'ims_h_preset', __('Animation Preset', 'elementor-addon'), $on);
        $this->add($element, 'ims_preset', [
            'label'       => __('Preset', 'elementor-addon'),
            'type'        => $C::SELECT,
            'options'     => [
                'none'          => __('None (use effects below)', 'elementor-addon'),
                'fade_up'       => __('Fade Up', 'elementor-addon'),
                'fade_down'     => __('Fade Down', 'elementor-addon'),
                'fade_left'     => __('Fade In From Left', 'elementor-addon'),
                'fade_right'    => __('Fade In From Right', 'elementor-addon'),
                'zoom_in'       => __('Zoom In', 'elementor-addon'),
                'zoom_out'      => __('Zoom Out', 'elementor-addon'),
                'blur_in'       => __('Blur In', 'elementor-addon'),
                'tilt_in'       => __('Tilt In (3D)', 'elementor-addon'),
                'flip_in'       => __('Flip In (3D)', 'elementor-addon'),
                'rotate_in'     => __('Rotate In', 'elementor-addon'),
                'skew_in'       => __('Skew In', 'elementor-addon'),
                'reveal_left'   => __('Reveal From Left', 'elementor-addon'),
                'reveal_up'     => __('Reveal From Bottom', 'elementor-addon'),
                'reveal_center' => __('Reveal From Center', 'elementor-addon'),
            ],
            'default'     => 'none',
            'description' => __('Ready-made animation that settles into the normal position as the element scrolls into view. Effects enabled below take priority over the preset for the same property.', 'elementor-addon'),
            'condition'   => $on,
        ]);
        $pc = $on + ['ims_preset!' => 'none'];
        $this->add($element, 'ims_preset_range', [
            'label'      => __('Preset Viewport Range (%)', 'elementor-addon'),
            'type'       => $C::SLIDER,
            'size_units' => ['%'],
            'handles'    => 'range',
            'labels'     => [__('Start', 'elementor-addon'), __('End', 'elementor-addon')],
            'scales'     => 1,
            'range'      => ['%' => ['min' => 0, 'max' => 100]],
            'default'    => ['unit' => '%', 'sizes' => ['start' => 0, 'end' => 45]],
            'description' => __('The preset finishes when the element reaches the End position (0 = enters at the bottom of the screen).', 'elementor-addon'),
            'condition'  => $pc,
        ]);
        $this->add($element, 'ims_preset_out', [
            'label'        => __('Also Animate Out', 'elementor-addon'),
            'type'         => $C::SWITCHER,
            'return_value' => 'yes',
            'default'      => '',
            'description'  => __('Plays the preset in reverse when the element leaves the top of the screen.', 'elementor-addon'),
            'condition'    => $pc,
        ]);

        // ---------- Vertical ----------
        $this->fx_heading($element, 'ims_h_vertical', __('Vertical Scroll', 'elementor-addon'), $on);
        $this->add($element, 'ims_v_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
        ]);
        $c = $on + ['ims_v_on' => 'yes'];
        $this->add($element, 'ims_v_speed', [
            'label' => __('Speed', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => 0, 'max' => 10, 'step' => 0.1]],
            'default' => ['size' => 4], 'condition' => $c,
        ]);
        $this->add($element, 'ims_v_dir', [
            'label' => __('Direction', 'elementor-addon'), 'type' => $C::SELECT,
            'options' => ['up' => __('Up', 'elementor-addon'), 'down' => __('Down', 'elementor-addon')],
            'default' => 'up', 'condition' => $c,
        ]);
        $this->range($element, 'ims_v_range', $c);

        // ---------- Horizontal ----------
        $this->fx_heading($element, 'ims_h_horizontal', __('Horizontal Scroll', 'elementor-addon'), $on);
        $this->add($element, 'ims_h_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
        ]);
        $c = $on + ['ims_h_on' => 'yes'];
        $this->add($element, 'ims_h_speed', [
            'label' => __('Speed', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => 0, 'max' => 10, 'step' => 0.1]],
            'default' => ['size' => 4], 'condition' => $c,
        ]);
        $this->add($element, 'ims_h_dir', [
            'label' => __('Direction', 'elementor-addon'), 'type' => $C::SELECT,
            'options' => ['left' => __('Left', 'elementor-addon'), 'right' => __('Right', 'elementor-addon')],
            'default' => 'left', 'condition' => $c,
        ]);
        $this->range($element, 'ims_h_range', $c);

        // ---------- Transparency ----------
        $this->fx_heading($element, 'ims_h_opacity', __('Transparency', 'elementor-addon'), $on);
        $this->add($element, 'ims_o_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
        ]);
        $c = $on + ['ims_o_on' => 'yes'];
        $this->add($element, 'ims_o_level', [
            'label' => __('Level', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => 0, 'max' => 10, 'step' => 0.1]],
            'default' => ['size' => 7], 'condition' => $c,
        ]);
        $this->add($element, 'ims_o_dir', [
            'label' => __('Direction', 'elementor-addon'), 'type' => $C::SELECT,
            'options' => [
                'in'     => __('Fade In', 'elementor-addon'),
                'out'    => __('Fade Out', 'elementor-addon'),
                'in_out' => __('Fade In & Out', 'elementor-addon'),
            ],
            'default' => 'in', 'condition' => $c,
        ]);
        $this->range($element, 'ims_o_range', $c);

        // ---------- Blur ----------
        $this->fx_heading($element, 'ims_h_blur', __('Blur', 'elementor-addon'), $on);
        $this->add($element, 'ims_b_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
        ]);
        $c = $on + ['ims_b_on' => 'yes'];
        $this->add($element, 'ims_b_level', [
            'label' => __('Blur Amount (px)', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => 0, 'max' => 30, 'step' => 0.5]],
            'default' => ['size' => 8], 'condition' => $c,
        ]);
        $this->add($element, 'ims_b_dir', [
            'label' => __('Direction', 'elementor-addon'), 'type' => $C::SELECT,
            'options' => [
                'in'     => __('Blur In (blurred to sharp)', 'elementor-addon'),
                'out'    => __('Blur Out (sharp to blurred)', 'elementor-addon'),
                'in_out' => __('Blur In & Out', 'elementor-addon'),
            ],
            'default' => 'in', 'condition' => $c,
        ]);
        $this->range($element, 'ims_b_range', $c);

        // ---------- Rotate ----------
        $this->fx_heading($element, 'ims_h_rotate', __('Rotate', 'elementor-addon'), $on);
        $this->add($element, 'ims_r_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
        ]);
        $c = $on + ['ims_r_on' => 'yes'];
        $this->add($element, 'ims_r_deg', [
            'label' => __('Total Rotation (deg)', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => 0, 'max' => 360, 'step' => 1]],
            'default' => ['size' => 45], 'condition' => $c,
        ]);
        $this->add($element, 'ims_r_dir', [
            'label' => __('Direction', 'elementor-addon'), 'type' => $C::SELECT,
            'options' => ['cw' => __('Clockwise', 'elementor-addon'), 'ccw' => __('Counter-Clockwise', 'elementor-addon')],
            'default' => 'cw', 'condition' => $c,
        ]);
        $this->range($element, 'ims_r_range', $c);

        // ---------- Scale ----------
        $this->fx_heading($element, 'ims_h_scale', __('Scale', 'elementor-addon'), $on);
        $this->add($element, 'ims_s_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
        ]);
        $c = $on + ['ims_s_on' => 'yes'];
        $this->add($element, 'ims_s_level', [
            'label' => __('Level', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => 0, 'max' => 10, 'step' => 0.1]],
            'default' => ['size' => 3], 'condition' => $c,
        ]);
        $this->add($element, 'ims_s_dir', [
            'label' => __('Direction', 'elementor-addon'), 'type' => $C::SELECT,
            'options' => ['up' => __('Scale Up', 'elementor-addon'), 'down' => __('Scale Down', 'elementor-addon')],
            'default' => 'up', 'condition' => $c,
        ]);
        $this->range($element, 'ims_s_range', $c);

        // ---------- Skew ----------
        $this->fx_heading($element, 'ims_h_skew', __('Skew', 'elementor-addon'), $on);
        $this->add($element, 'ims_k_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
        ]);
        $c = $on + ['ims_k_on' => 'yes'];
        $this->add($element, 'ims_k_x', [
            'label' => __('Skew X (deg)', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => -90, 'max' => 90, 'step' => 1]],
            'default' => ['size' => 20], 'condition' => $c,
        ]);
        $this->add($element, 'ims_k_y', [
            'label' => __('Skew Y (deg)', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => -90, 'max' => 90, 'step' => 1]],
            'default' => ['size' => 0], 'condition' => $c,
        ]);
        $this->range($element, 'ims_k_range', $c);

        // ---------- 3D Rotate ----------
        $this->fx_heading($element, 'ims_h_tilt', __('3D Rotate', 'elementor-addon'), $on);
        $this->add($element, 'ims_t_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
            'description' => __('Skew and 3D Rotate use the CSS transform property, so they replace any other transform set on this element.', 'elementor-addon'),
        ]);
        $c = $on + ['ims_t_on' => 'yes'];
        $this->add($element, 'ims_t_x', [
            'label' => __('Rotate X (deg)', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => -180, 'max' => 180, 'step' => 1]],
            'default' => ['size' => 40], 'condition' => $c,
        ]);
        $this->add($element, 'ims_t_y', [
            'label' => __('Rotate Y (deg)', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => -180, 'max' => 180, 'step' => 1]],
            'default' => ['size' => 0], 'condition' => $c,
        ]);
        $this->add($element, 'ims_t_persp', [
            'label' => __('Perspective (px)', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => 200, 'max' => 3000, 'step' => 50]],
            'default' => ['size' => 1000], 'condition' => $c,
        ]);
        $this->range($element, 'ims_t_range', $c);

        // ---------- Grayscale ----------
        $this->fx_heading($element, 'ims_h_gray', __('Grayscale', 'elementor-addon'), $on);
        $this->add($element, 'ims_g_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
        ]);
        $c = $on + ['ims_g_on' => 'yes'];
        $this->add($element, 'ims_g_level', [
            'label' => __('Level', 'elementor-addon'), 'type' => $C::SLIDER,
            'range' => ['px' => ['min' => 0, 'max' => 10, 'step' => 0.1]],
            'default' => ['size' => 10], 'condition' => $c,
        ]);
        $this->add($element, 'ims_g_dir', [
            'label' => __('Direction', 'elementor-addon'), 'type' => $C::SELECT,
            'options' => [
                'in'     => __('Gray to Color', 'elementor-addon'),
                'out'    => __('Color to Gray', 'elementor-addon'),
                'in_out' => __('Gray to Color to Gray', 'elementor-addon'),
            ],
            'default' => 'in', 'condition' => $c,
        ]);
        $this->range($element, 'ims_g_range', $c);

        // ---------- Clip Reveal ----------
        $this->fx_heading($element, 'ims_h_clip', __('Clip Reveal', 'elementor-addon'), $on);
        $this->add($element, 'ims_c_on', [
            'label' => __('Enable', 'elementor-addon'), 'type' => $C::SWITCHER,
            'return_value' => 'yes', 'default' => '', 'condition' => $on,
        ]);
        $c = $on + ['ims_c_on' => 'yes'];
        $this->add($element, 'ims_c_from', [
            'label' => __('Reveal From', 'elementor-addon'), 'type' => $C::SELECT,
            'options' => [
                'left'   => __('Left', 'elementor-addon'),
                'right'  => __('Right', 'elementor-addon'),
                'top'    => __('Top', 'elementor-addon'),
                'bottom' => __('Bottom', 'elementor-addon'),
                'center' => __('Center', 'elementor-addon'),
            ],
            'default' => 'left', 'condition' => $c,
        ]);
        $this->add($element, 'ims_c_dir', [
            'label' => __('Direction', 'elementor-addon'), 'type' => $C::SELECT,
            'options' => [
                'in'  => __('Reveal', 'elementor-addon'),
                'out' => __('Hide', 'elementor-addon'),
            ],
            'default' => 'in', 'condition' => $c,
        ]);
        $this->range($element, 'ims_c_range', $c);

        // ---------- Transform origin (rotate / scale) ----------
        $element->add_control('ims_h_origin', [
            'label'     => __('Transform Origin', 'elementor-addon'),
            'type'      => $C::HEADING,
            'separator' => 'before',
            'condition' => $on,
        ]);
        $element->add_control('ims_origin', [
            'label'     => __('Anchor Point', 'elementor-addon'),
            'type'      => $C::SELECT,
            'options'   => [
                'center center' => __('Center', 'elementor-addon'),
                'top center'    => __('Top', 'elementor-addon'),
                'bottom center' => __('Bottom', 'elementor-addon'),
                'center left'   => __('Left', 'elementor-addon'),
                'center right'  => __('Right', 'elementor-addon'),
                'top left'      => __('Top Left', 'elementor-addon'),
                'top right'     => __('Top Right', 'elementor-addon'),
                'bottom left'   => __('Bottom Left', 'elementor-addon'),
                'bottom right'  => __('Bottom Right', 'elementor-addon'),
            ],
            'default'   => 'center center',
            'selectors' => [
                '{{WRAPPER}}'                                                                   => 'transform-origin: {{VALUE}};',
                '{{WRAPPER}}.ims-enabled-yes > .elementor-element'                              => 'transform-origin: {{VALUE}};',
                '{{WRAPPER}}.ims-enabled-yes > .e-con-inner > .elementor-element'               => 'transform-origin: {{VALUE}};',
            ],
            'condition' => $on,
        ]);

        // ---------- Accessibility ----------
        $this->add($element, 'ims_respect_motion', [
            'label'        => __('Respect Reduced Motion', 'elementor-addon'),
            'type'         => $C::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
            'separator'    => 'before',
            'description'  => __('Disable effects if the visitor enabled "Reduce Motion" in their OS.', 'elementor-addon'),
            'condition'    => $on,
        ]);

        $element->end_controls_section();
    }

    private function fx_heading($element, $id, $label, $condition)
    {
        $element->add_control($id, [
            'label'     => $label,
            'type'      => \Elementor\Controls_Manager::HEADING,
            'separator' => 'before',
            'condition' => $condition,
        ]);
    }

    private function range($element, $id, $condition)
    {
        $this->add($element, $id, [
            'label'      => __('Viewport Range (%)', 'elementor-addon'),
            'type'       => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['%'],
            'handles'    => 'range',
            'labels'     => [__('Start', 'elementor-addon'), __('End', 'elementor-addon')],
            'scales'     => 1,
            'description' => __('0 = element enters at the bottom of the screen, 100 = it leaves at the top.', 'elementor-addon'),
            'range'      => ['%' => ['min' => 0, 'max' => 100]],
            'default'    => ['unit' => '%', 'sizes' => ['start' => 0, 'end' => 100]],
            'condition'  => $condition,
        ]);
    }
}

new Imagint_Magic_Scroll();
