<?php
if (!defined('ABSPATH')) exit;

class Imagint_Extend_Floating
{
    public function __construct()
    {
        // Add controls under Advanced tab
        add_action('elementor/element/common/section_custom_css_pro/after_section_end', [$this, 'register_controls'], 999, 2);

        // Controls are registered for widgets only, so only widgets get the attributes
        add_action('elementor/frontend/widget/before_render', [$this, 'add_floating_attributes']);

        // Make the keyframes available inside the editor preview
        add_action('elementor/preview/enqueue_scripts', function () {
            if (class_exists('Assets_Loader')) {
                Assets_Loader::enqueue_extension_assets('floating');
            }
        });
    }

    public function register_controls($element, $args)
    {
        // Register only once per element
        if (!empty($element->get_controls('imagint_enable_floating'))) return;

        $element->start_controls_section(
            'imagint_floating_section',
            [
                'label' => __('Floating Effect', 'elementor-addon'),
                'tab'   => \Elementor\Controls_Manager::TAB_ADVANCED,
            ]
        );

        // Enable Floating
        $element->add_control(
            'imagint_enable_floating',
            [
                'label'        => __('Enable Floating', 'elementor-addon'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'elementor-addon'),
                'label_off'    => __('No', 'elementor-addon'),
                'return_value' => 'yes',
                'default'      => '',
            ]
        );

        // Horizontal Floating
        $element->add_control(
            'imagint_enable_horizontal',
            [
                'label'        => __('Horizontal Floating', 'elementor-addon'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'condition'    => ['imagint_enable_floating' => 'yes'],
            ]
        );

        // Left Offset (desktop only)
        $element->add_control(
            'imagint_float_left',
            [
                'label'       => __('Left Offset (px)', 'elementor-addon'),
                'type'        => \Elementor\Controls_Manager::NUMBER,
                'default'     => 0,
                'condition'   => [
                    'imagint_enable_floating'   => 'yes',
                    'imagint_enable_horizontal' => 'yes',
                ],
            ]
        );

        // Right Offset (desktop only)
        $element->add_control(
            'imagint_float_right',
            [
                'label'       => __('Right Offset (px)', 'elementor-addon'),
                'type'        => \Elementor\Controls_Manager::NUMBER,
                'default'     => 0,
                'condition'   => [
                    'imagint_enable_floating'   => 'yes',
                    'imagint_enable_horizontal' => 'yes',
                ],
            ]
        );

        // Vertical Floating
        $element->add_control(
            'imagint_enable_vertical',
            [
                'label'        => __('Vertical Floating', 'elementor-addon'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'condition'    => ['imagint_enable_floating' => 'yes'],
            ]
        );

        // Top Offset (desktop only)
        $element->add_control(
            'imagint_float_top',
            [
                'label'       => __('Top Offset (px)', 'elementor-addon'),
                'type'        => \Elementor\Controls_Manager::NUMBER,
                'default'     => 0,
                'condition'   => [
                    'imagint_enable_floating' => 'yes',
                    'imagint_enable_vertical' => 'yes',
                ],
            ]
        );

        // Bottom Offset (desktop only)
        $element->add_control(
            'imagint_float_bottom',
            [
                'label'       => __('Bottom Offset (px)', 'elementor-addon'),
                'type'        => \Elementor\Controls_Manager::NUMBER,
                'default'     => 0,
                'condition'   => [
                    'imagint_enable_floating' => 'yes',
                    'imagint_enable_vertical' => 'yes',
                ],
            ]
        );

        // Speed
        $element->add_control(
            'imagint_float_speed',
            [
                'label'     => __('Speed (seconds)', 'elementor-addon'),
                'type'      => \Elementor\Controls_Manager::SLIDER,
                'range'     => ['px' => ['min' => 1, 'max' => 20, 'step' => 0.1]],
                'default'   => ['size' => 5],
                'condition' => ['imagint_enable_floating' => 'yes'],
            ]
        );

        // Hover Only
        $element->add_control(
            'imagint_float_hover_only',
            [
                'label'        => __('Hover Only', 'elementor-addon'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'condition'    => ['imagint_enable_floating' => 'yes'],
            ]
        );

        $element->end_controls_section();
    }

    public function add_floating_attributes($element)
    {
        // Cheap check first: most widgets do not use Floating, so do not parse all their settings for nothing.
        if ( 'yes' !== $element->get_settings( 'imagint_enable_floating' ) ) {
            return;
        }

        $settings = $element->get_settings_for_display();

        // Check if floating is enabled
        if ( empty( $settings['imagint_enable_floating'] ) || 'yes' !== $settings['imagint_enable_floating'] ) {
            return;
        }

        // Only load floating assets when feature is actually used
        if ( class_exists( 'Assets_Loader' ) ) {
            Assets_Loader::enqueue_extension_assets( 'floating' );
        }

        // Safely extract settings with proper defaults and type casting
        $left_offset   = isset( $settings['imagint_float_left'] ) ? (int) $settings['imagint_float_left'] : 0;
        $right_offset  = isset( $settings['imagint_float_right'] ) ? (int) $settings['imagint_float_right'] : 0;
        $top_offset    = isset( $settings['imagint_float_top'] ) ? (int) $settings['imagint_float_top'] : 0;
        $bottom_offset = isset( $settings['imagint_float_bottom'] ) ? (int) $settings['imagint_float_bottom'] : 0;

        // Handle speed setting which is an array with 'size' key
        $speed = '5s';
        if ( isset( $settings['imagint_float_speed'] ) && is_array( $settings['imagint_float_speed'] ) ) {
            $speed_value = isset( $settings['imagint_float_speed']['size'] ) 
                ? floatval( $settings['imagint_float_speed']['size'] ) 
                : 5;
            $speed = $speed_value . 's';
        }

        // Hover only: set the class here (the old JS looked for the class on
        // descendants of the wrapper, so it never matched the wrapper itself)
        $hover_only = isset( $settings['imagint_float_hover_only'] ) && 'yes' === $settings['imagint_float_hover_only'];

        $vars = array(
            '--float-x-start' => $left_offset . 'px',
            '--float-x-end'   => $right_offset . 'px',
            '--float-y-start' => $top_offset . 'px',
            '--float-y-end'   => $bottom_offset . 'px',
            '--float-speed'   => $speed,
        );

        $element->add_render_attribute( '_wrapper', array(
            'class' => $hover_only ? 'imagint-floating-element hover-only' : 'imagint-floating-element',
            'style' => $this->format_css_vars( $vars ),
        ) );
    }

    private function format_css_vars($vars)
    {
        $styles = array();
        foreach ($vars as $key => $val) {
            $styles[] = esc_attr($key) . ': ' . esc_attr($val);
        }
        return implode('; ', $styles) . ';';
    }
}

new Imagint_Extend_Floating();
