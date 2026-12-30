<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;

class Elementor_Side_Image_Slider_Widget extends \Imagint_Base_Widget
{

	use \Imagint_Dynamic_Source;
	use \Imagint_Lightbox_Support;

    protected function get_dynamic_config()
    {
        return [
            'manual_key' => 'slides',
            'fields'     => [
                'slide_image' => ['label' => __('Slide Image', 'elementor-addon'), 'type' => 'image', 'post' => 'image'],
                'slide_text'  => ['label' => __('Slide Text', 'elementor-addon'), 'type' => 'html', 'post' => 'title_excerpt'],
            ],
        ];
    }


    public function get_name()
    {
        return 'side-image-slider';
    }

    public function get_title()
    {
        return __('Side Image Slider', 'elementor-addon');
    }

    public function get_icon()
    {
        return 'eicon-slideshow';
    }

    protected function register_controls()
    {
		$this->register_dynamic_source_section( $this->get_dynamic_config() );

        $this->start_controls_section('slides_section', [
            'label' => __('Slides', 'elementor-addon'),
        ]);

        $repeater = new Repeater();

        $repeater->add_control('slide_image', [
            'label' => __('Slide Image', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::MEDIA,
            'dynamic' => [
                'active' => true,
            ],
            'default' => ['url' => \Elementor\Utils::get_placeholder_image_src()],
        ]);


        $repeater->add_control('slide_text', [
            'label' => __('Slide Text', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'dynamic' => [
                'active' => true,
            ],
            'default' => __('Your slide text goes here...', 'elementor-addon'),
            'placeholder' => __('Type or use dynamic tags...', 'elementor-addon'),
        ]);


        $this->add_control('slides', [
            'label' => __('Slides', 'elementor-addon'),
            'type' => Controls_Manager::REPEATER,
            'fields' => $repeater->get_controls(),
            'condition' => ['dyn_source' => 'manual'],
            'default' => [],
            'title_field' => 'Slide #{{{ slide_text }}}',
        ]);

        $this->end_controls_section();

        $this->start_controls_section('autoplay_section', [
            'label' => __('Autoplay', 'elementor-addon'),
        ]);

        $this->add_control('autoplay', [
            'label' => __('Autoplay', 'elementor-addon'),
            'type' => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);

        $this->add_control('autoplay_speed', [
            'label' => __('Autoplay Speed (seconds)', 'elementor-addon'),
            'type' => Controls_Manager::NUMBER,
            'min' => 1,
            'max' => 30,
            'step' => 0.5,
            'default' => 5,
            'condition' => ['autoplay' => 'yes'],
        ]);

        $this->add_control('pause_on_hover', [
            'label' => __('Pause on Hover / Focus', 'elementor-addon'),
            'type' => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
            'condition' => ['autoplay' => 'yes'],
        ]);

        $this->end_controls_section();

        $this->start_controls_section('slide_container_style_section', [
            'label' => __('Slide Container', 'elementor-addon'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_responsive_control('slide_height', [
            'label' => __('Slide Height', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', '%', 'vh'],
            'range' => [
                'px' => ['min' => 100, 'max' => 2000],
                '%' => ['min' => 10, 'max' => 100],
                'vh' => ['min' => 10, 'max' => 100],
            ],
            'default' => [
                'unit' => 'px',
                'size' => 500,
            ],
            'tablet_default' => [
                'unit' => 'px',
                'size' => 680,
            ],
            'mobile_default' => [
                'unit' => 'px',
                'size' => 600,
            ],
            'selectors' => [
                '{{WRAPPER}} .side-slide' => 'height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->end_controls_section();

        $this->start_controls_section('nav_style_section', [
            'label' => __('Navigation Arrows', 'elementor-addon'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        // Previous Arrow SVG or Icon
        $this->add_control('prev_arrow_type', [
            'label' => __('Previous Arrow Type', 'elementor-addon'),
            'type' => Controls_Manager::CHOOSE,
            'options' => [
                'icon' => [
                    'title' => __('Icon', 'elementor-addon'),
                    'icon' => 'eicon-star',
                ],
                'svg' => [
                    'title' => __('SVG Upload', 'elementor-addon'),
                    'icon' => 'eicon-file',
                ],
            ],
            'default' => 'icon',
            'toggle' => false,
        ]);

        $this->add_control('prev_arrow_icon', [
            'label' => __('Previous Arrow Icon', 'elementor-addon'),
            'type' => Controls_Manager::ICONS,
            'condition' => ['prev_arrow_type' => 'icon'],
        ]);

        $this->add_control('prev_arrow_svg', [
            'label' => __('Upload SVG (Prev)', 'elementor-addon'),
            'type' => Controls_Manager::MEDIA,
            'media_types' => ['image', 'svg'],
            'condition' => ['prev_arrow_type' => 'svg'],
        ]);

        // Next Arrow SVG or Icon
        $this->add_control('next_arrow_type', [
            'label' => __('Next Arrow Type', 'elementor-addon'),
            'type' => Controls_Manager::CHOOSE,
            'options' => [
                'icon' => [
                    'title' => __('Icon', 'elementor-addon'),
                    'icon' => 'eicon-star',
                ],
                'svg' => [
                    'title' => __('SVG Upload', 'elementor-addon'),
                    'icon' => 'eicon-file',
                ],
            ],
            'default' => 'icon',
            'toggle' => false,
        ]);

        $this->add_control('next_arrow_icon', [
            'label' => __('Next Arrow Icon', 'elementor-addon'),
            'type' => Controls_Manager::ICONS,
            'condition' => ['next_arrow_type' => 'icon'],
        ]);

        $this->add_control('next_arrow_svg', [
            'label' => __('Upload SVG (Next)', 'elementor-addon'),
            'type' => Controls_Manager::MEDIA,
            'media_types' => ['image', 'svg'],
            'condition' => ['next_arrow_type' => 'svg'],
        ]);

        $this->add_responsive_control('arrow_size', [
            'label' => __('Arrow Size', 'elementor-addon'),
            'type' => Controls_Manager::SLIDER,
            'range' => ['px' => ['min' => 10, 'max' => 100]],
            'selectors' => [
                '{{WRAPPER}} .side-slider-nav button svg, 
         {{WRAPPER}} .side-slider-nav button img, 
         {{WRAPPER}} .side-slider-nav button i' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('arrow_color', [
            'label' => __('Arrow Color (for icons)', 'elementor-addon'),
            'type' => Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .side-slider-nav button svg, 
         {{WRAPPER}} .side-slider-nav button i' => 'fill: {{VALUE}}; color: {{VALUE}};',
            ],
        ]);

        $this->add_control('nav_position', [
            'label' => __('Position', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'bottom-right' => __('Bottom Right', 'elementor-addon'),
                'bottom-left' => __('Bottom Left', 'elementor-addon'),
                'top-right' => __('Top Right', 'elementor-addon'),
                'top-left' => __('Top Left', 'elementor-addon'),
            ],
            'default' => 'bottom-right',
            'prefix_class' => 'nav-position-',
        ]);

        // Background Color
        $this->add_control('nav_bg_color', [
            'label' => __('Background Color', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .side-slider-nav' => 'background-color: {{VALUE}};',
            ],
        ]);

        // Border Radius
        $this->add_responsive_control('nav_border_radius', [
            'label' => __('Border Radius', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%'],
            'selectors' => [
                '{{WRAPPER}} .side-slider-nav' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        // Padding
        $this->add_responsive_control('nav_padding', [
            'label' => __('Padding', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', '%'],
            'selectors' => [
                '{{WRAPPER}} .side-slider-nav' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        // Thumb Width
        $this->add_responsive_control('thumb_width', [
            'label' => __('Thumb Width', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'range' => ['px' => ['min' => 10, 'max' => 200]],
            'selectors' => [
                '{{WRAPPER}} .side-slider-nav .thumb' => 'width: {{SIZE}}{{UNIT}};',
            ],
        ]);

        // Thumb Height
        $this->add_responsive_control('thumb_height', [
            'label' => __('Thumb Height', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'range' => ['px' => ['min' => 10, 'max' => 200]],
            'selectors' => [
                '{{WRAPPER}} .side-slider-nav .thumb' => 'height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        // Thumb Opacity
        $this->add_control('thumb_opacity', [
            'label' => __('Thumb Opacity', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'range' => ['min' => 0, 'max' => 1, 'step' => 0.01],
            'selectors' => [
                '{{WRAPPER}} .side-slider-nav .thumb' => 'opacity: {{SIZE}};',
            ],
        ]);

        // Thumb Border Radius
        $this->add_responsive_control('thumb_border_radius', [
            'label' => __('Thumb Border Radius', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'selectors' => [
                '{{WRAPPER}} .side-slider-nav .thumb' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        // Optional: Add box shadow for thumb
        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'thumb_box_shadow',
                'selector' => '{{WRAPPER}} .side-slider-nav .thumb',
            ]
        );


        $this->end_controls_section();




        $this->start_controls_section('text_style_section', [
            'label' => __('Text Style', 'elementor-addon'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('text_color', [
            'label' => __('Text Color', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .slide-text' => 'color: {{VALUE}};',
            ],
        ]);

        $this->add_control('text_bg_color', [
            'label' => __('Background Color', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .slide-text' => 'background-color: {{VALUE}};',
            ],
        ]);

        $this->add_control('text_align', [
            'label' => __('Text Alignment', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::CHOOSE,
            'options' => [
                'left' => [
                    'title' => __('Left', 'elementor-addon'),
                    'icon' => 'eicon-text-align-left',
                ],
                'center' => [
                    'title' => __('Center', 'elementor-addon'),
                    'icon' => 'eicon-text-align-center',
                ],
                'right' => [
                    'title' => __('Right', 'elementor-addon'),
                    'icon' => 'eicon-text-align-right',
                ],
            ],
            'selectors' => [
                '{{WRAPPER}} .slide-text' => 'text-align: {{VALUE}};',
            ],
        ]);

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'text_typography',
                'selector' => '{{WRAPPER}} .slide-text',
            ]
        );

        $this->add_responsive_control('text_padding', [
            'label' => __('Padding', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%', 'em'],
            'selectors' => [
                '{{WRAPPER}} .slide-text' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('text_margin', [
            'label' => __('Margin', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%', 'em'],
            'selectors' => [
                '{{WRAPPER}} .slide-text' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_control('text_border_radius', [
            'label' => __('Border Radius', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'selectors' => [
                '{{WRAPPER}} .slide-text' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'text_box_shadow',
                'selector' => '{{WRAPPER}} .slide-text',
            ]
        );

        $this->end_controls_section();


        $this->start_controls_section('image_style_section', [
            'label' => __('Image Style', 'elementor-addon'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_responsive_control('image_height', [
            'label' => __('Image Height', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', '%', 'vh'],
            'range' => [
                'px' => ['min' => 100, 'max' => 1000],
                '%' => ['min' => 10, 'max' => 100],
                'vh' => ['min' => 10, 'max' => 100],
            ],
            'selectors' => [
                '{{WRAPPER}} .slide-image' => 'height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('image_fit', [
            'label' => __('Image Fit', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'cover' => __('Cover', 'elementor-addon'),
                'contain' => __('Contain', 'elementor-addon'),
            ],
            'default' => 'cover',
            'selectors' => [
                '{{WRAPPER}} .slide-image' => 'background-size: {{VALUE}};',
            ],
        ]);

        $this->add_responsive_control('image_border_radius', [
            'label' => __('Border Radius', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%'],
            'selectors' => [
                '{{WRAPPER}} .slide-image' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'image_box_shadow',
                'selector' => '{{WRAPPER}} .slide-image',
            ]
        );

        $this->add_control('image_hover_effect', [
            'label' => __('Hover Effect', 'elementor-addon'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                '' => __('None', 'elementor-addon'),
                'hover-opacity' => __('Fade on Hover', 'elementor-addon'),
                'hover-scale' => __('Zoom on Hover', 'elementor-addon'),
            ],
            'default' => '',
            'prefix_class' => 'image-hover-',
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
			'item' => '.slide-image',
			'visibleOnly' => false,
		);
	}

    protected function render()
    {
        $settings = $this->get_settings_for_display();
		$dynamic  = $this->get_dynamic_items( $settings, $this->get_dynamic_config() );
		if ( null !== $dynamic ) {
			$settings[ 'slides' ] = $dynamic;
		}
        $slides = $settings['slides'];

        if (empty($slides)) return;

        $autoplay    = ( isset($settings['autoplay']) && 'yes' === $settings['autoplay'] ) ? 'true' : 'false';
        $speed       = ! empty($settings['autoplay_speed']) ? (float) $settings['autoplay_speed'] : 5;
        $pause_hover = ( ! isset($settings['pause_on_hover']) || 'yes' === $settings['pause_on_hover'] ) ? 'true' : 'false';

        echo '<div class="side-slider-wrapper" role="region" aria-roledescription="carousel" aria-label="' . esc_attr__('Image slider', 'elementor-addon') . '"'
            . ' data-autoplay="' . esc_attr($autoplay) . '"'
            . ' data-autoplay-speed="' . esc_attr($speed * 1000) . '"'
            . ' data-pause-hover="' . esc_attr($pause_hover) . '">';
        echo '<div class="side-slider">';

        foreach ($slides as $index => $slide) {
            echo '<div class="side-slide" role="group" aria-roledescription="slide" aria-label="' . esc_attr(sprintf(__('%1$d of %2$d', 'elementor-addon'), $index + 1, count($slides))) . '">';
            echo '<div class="slide-image" style="background-image: url(' . esc_url($slide['slide_image']['url']) . ')"></div>';
            echo '<div class="slide-text">' . wp_kses_post($slide['slide_text']) . '</div>';
            echo '</div>';
        }

        echo '</div>'; // .side-slider

        // Navigation thumbnails
        echo '<div class="side-slider-nav">';

        // Previous Button
        echo '<button type="button" class="nav-prev" aria-label="' . esc_attr__('Previous slide', 'elementor-addon') . '">';
        if ($settings['prev_arrow_type'] === 'svg' && !empty($settings['prev_arrow_svg']['url'])) {
            echo '<img src="' . esc_url($settings['prev_arrow_svg']['url']) . '" alt="" />';
        } else {
            \Elementor\Icons_Manager::render_icon($settings['prev_arrow_icon'], ['aria-hidden' => 'true']);
        }
        echo '</button>';

        // Thumbnails
        foreach ($slides as $index => $slide) {
            echo '<div class="thumb" data-index="' . esc_attr($index) . '" role="button" tabindex="0" aria-label="' . esc_attr(sprintf(__('Go to slide %d', 'elementor-addon'), $index + 1)) . '">';
            echo '<img src="' . esc_url($slide['slide_image']['url']) . '" alt="" loading="lazy" decoding="async" />';
            echo '</div>';
        }

        // Next Button
        echo '<button type="button" class="nav-next" aria-label="' . esc_attr__('Next slide', 'elementor-addon') . '">';
        if ($settings['next_arrow_type'] === 'svg' && !empty($settings['next_arrow_svg']['url'])) {
            echo '<img src="' . esc_url($settings['next_arrow_svg']['url']) . '" alt="" />';
        } else {
            \Elementor\Icons_Manager::render_icon($settings['next_arrow_icon'], ['aria-hidden' => 'true']);
        }
        echo '</button>';

        echo '</div>'; // .side-slider-nav
        echo '</div>'; // .side-slider-wrapper

    }

    public function get_style_depends()
    {
        return ['side-image-slider-style'];
    }

    public function get_script_depends()
    {
        return ['side-image-slider-script'];
    }
}
