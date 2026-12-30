<?php
/**
 * Scrollytelling / Sticky Split Widget
 *
 * One side (the "stage") stays pinned while the other side's steps scroll past.
 * Whichever step crosses the trigger line becomes active and the stage swaps
 * to that step's media (image, video, or a big number / text) with a fade,
 * zoom, slide or wipe. Optional dots, progress bar or counter on the stage.
 *
 * Layout can change per screen size: media pinned left or right, media pinned
 * on top (phones), or media shown inside each step (no pinning).
 *
 * Without JavaScript the first step's media is shown (steps still read fine).
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Scrollytelling_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_scrollytelling';
	}

	public function get_title() {
		return __( 'Scrollytelling / Sticky Split', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-sticky';
	}

	public function get_keywords() {
		return array( 'scrollytelling', 'sticky', 'split', 'scroll', 'steps', 'story', 'pinned', 'storytelling', 'process', 'features' );
	}

	public function get_script_depends(): array {
		return array( 'scrollytelling-script' );
	}

	public function get_style_depends(): array {
		return array( 'scrollytelling-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: Steps ---------------- */
		$this->start_controls_section(
			'section_steps',
			array(
				'label' => __( 'Steps', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'step_eyebrow',
			array(
				'label'       => __( 'Small Label', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'Step 01', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'step_title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Step Title', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'step_text',
			array(
				'label'   => __( 'Text', 'elementor-addon' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => __( 'Describe this step. Keep it short so the story keeps moving as people scroll.', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'button_text',
			array(
				'label'       => __( 'Button Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'Learn more', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'button_link',
			array(
				'label'       => __( 'Button Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'button_text!' => '' ),
			)
		);

		$repeater->add_control(
			'media_type',
			array(
				'label'     => __( 'Media on the Pinned Side', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'image',
				'options'   => array(
					'image' => __( 'Image', 'elementor-addon' ),
					'video' => __( 'Video (self-hosted file)', 'elementor-addon' ),
					'text'  => __( 'Big number / text', 'elementor-addon' ),
					'none'  => __( 'Nothing', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$repeater->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'media_type' => 'image' ),
			)
		);

		$repeater->add_control(
			'video',
			array(
				'label'      => __( 'Video File', 'elementor-addon' ),
				'type'       => Controls_Manager::MEDIA,
				'media_type' => 'video',
				'dynamic'    => array( 'active' => true ),
				'description' => __( 'Plays muted on a loop while its step is active. Use a short, compressed MP4 or WebM.', 'elementor-addon' ),
				'condition'  => array( 'media_type' => 'video' ),
			)
		);

		$repeater->add_control(
			'video_poster',
			array(
				'label'     => __( 'Video Poster Image', 'elementor-addon' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'media_type' => 'video' ),
			)
		);

		$repeater->add_control(
			'big_text',
			array(
				'label'       => __( 'Big Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '98%',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'media_type' => 'text' ),
			)
		);

		$repeater->add_control(
			'big_caption',
			array(
				'label'       => __( 'Caption', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'media_type' => 'text' ),
			)
		);

		$repeater->add_control(
			'text_bg',
			array(
				'label'     => __( 'Background Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'media_type' => 'text' ),
				'selectors' => array(
					'{{WRAPPER}} .st-layer-text{{CURRENT_ITEM}}, {{WRAPPER}} .st-step{{CURRENT_ITEM}} .st-step-media-text' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'steps',
			array(
				'label'       => __( 'Steps', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'step_eyebrow' => __( 'Step 01', 'elementor-addon' ),
						'step_title'   => __( 'Tell the story', 'elementor-addon' ),
					),
					array(
						'step_eyebrow' => __( 'Step 02', 'elementor-addon' ),
						'step_title'   => __( 'Show the detail', 'elementor-addon' ),
					),
					array(
						'step_eyebrow' => __( 'Step 03', 'elementor-addon' ),
						'step_title'   => __( 'Make it stick', 'elementor-addon' ),
					),
				),
				'title_field' => '{{{ step_title }}}',
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Title HTML Tag', 'elementor-addon' ),
				'description' => __( 'Choose H2 or H3 for most titles. Use H1 only once per page, for the main heading. It does not change how the text looks (set that in the Style tab); it helps search engines and screen readers understand the page.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'div' => 'div',
					'p'   => 'p',
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image Size', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
				'options' => array(
					'medium_large' => __( 'Medium Large (768px)', 'elementor-addon' ),
					'large'        => __( 'Large (1024px)', 'elementor-addon' ),
					'full'         => __( 'Full', 'elementor-addon' ),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'layout_mode',
			array(
				'label'                => __( 'Layout', 'elementor-addon' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'split-left',
				'tablet_default'       => 'split-left',
				'mobile_default'       => 'sticky-top',
				'options'              => array(
					'split-left'  => __( 'Media pinned on the left', 'elementor-addon' ),
					'split-right' => __( 'Media pinned on the right', 'elementor-addon' ),
					'sticky-top'  => __( 'Media pinned on top', 'elementor-addon' ),
					'inline'      => __( 'Media inside each step (no pinning)', 'elementor-addon' ),
				),
				'selectors_dictionary' => array(
					'split-left'  => 'row; --st-stage-w: var(--st-stage-user-w, 50%); --st-stage-display: block; --st-inline-display: none; --st-steps-flex: 1 1 0%; --st-steps-w: auto; --st-dim-eff: var(--st-dim, 1); --st-stage-fill: var(--st-stage-bg, transparent); --st-vc: 1',
					'split-right' => 'row-reverse; --st-stage-w: var(--st-stage-user-w, 50%); --st-stage-display: block; --st-inline-display: none; --st-steps-flex: 1 1 0%; --st-steps-w: auto; --st-dim-eff: var(--st-dim, 1); --st-stage-fill: var(--st-stage-bg, transparent); --st-vc: 1',
					'sticky-top'  => 'column; --st-stage-w: 100%; --st-stage-display: block; --st-inline-display: none; --st-steps-flex: 0 0 auto; --st-steps-w: 100%; --st-dim-eff: var(--st-dim, 1); --st-stage-fill: var(--st-stage-bg, #fff); --st-vc: 0',
					'inline'      => 'column; --st-stage-w: 100%; --st-stage-display: none; --st-inline-display: block; --st-steps-flex: 0 0 auto; --st-steps-w: 100%; --st-dim-eff: 1; --st-stage-fill: transparent; --st-vc: 0',
				),
				'selectors'            => array(
					'{{WRAPPER}} .st-wrap' => '--st-dir: {{VALUE}};',
				),
				'description'          => __( 'Tip: on phones, "Media pinned on top" keeps the picture in view while the text scrolls under it.', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'stage_width',
			array(
				'label'       => __( 'Pinned Side Width', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%', 'px' ),
				'range'       => array(
					'%'  => array( 'min' => 25, 'max' => 75 ),
					'px' => array( 'min' => 250, 'max' => 900 ),
				),
				'default'     => array( 'size' => 50, 'unit' => '%' ),
				'description' => __( 'Used by the side-by-side layouts.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .st-wrap' => '--st-stage-user-w: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'stage_height',
			array(
				'label'          => __( 'Pinned Side Height', 'elementor-addon' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'vh', 'px' ),
				'range'          => array(
					'vh' => array( 'min' => 25, 'max' => 100 ),
					'px' => array( 'min' => 200, 'max' => 1200 ),
				),
				'default'        => array( 'size' => 80, 'unit' => 'vh' ),
				'tablet_default' => array( 'size' => 70, 'unit' => 'vh' ),
				'mobile_default' => array( 'size' => 42, 'unit' => 'vh' ),
				'selectors'      => array(
					'{{WRAPPER}} .st-wrap' => '--st-stage-h: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'stage_vcenter',
			array(
				'label'        => __( 'Center Pinned Side Vertically', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Off = it sticks to the top (below the offset).', 'elementor-addon' ),
			)
		);

		$this->add_responsive_control(
			'sticky_offset',
			array(
				'label'       => __( 'Top Offset', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 300 ) ),
				'default'     => array( 'size' => 0, 'unit' => 'px' ),
				'description' => __( 'Space kept free at the top, for example for a sticky header.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .st-wrap' => '--st-offset: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'column_gap',
			array(
				'label'      => __( 'Gap Between Sides', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 200 ) ),
				'default'        => array( 'size' => 60, 'unit' => 'px' ),
				'tablet_default' => array( 'size' => 32, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 16, 'unit' => 'px' ),
				'selectors'      => array(
					'{{WRAPPER}} .st-wrap' => '--st-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'step_min_height',
			array(
				'label'          => __( 'Scroll Distance per Step', 'elementor-addon' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'vh', 'px' ),
				'range'          => array(
					'vh' => array( 'min' => 30, 'max' => 150 ),
					'px' => array( 'min' => 200, 'max' => 1500 ),
				),
				'default'        => array( 'size' => 80, 'unit' => 'vh' ),
				'tablet_default' => array( 'size' => 70, 'unit' => 'vh' ),
				'mobile_default' => array( 'size' => 60, 'unit' => 'vh' ),
				'description'    => __( 'Minimum height of each step. Taller = more scrolling before the next step.', 'elementor-addon' ),
				'selectors'      => array(
					'{{WRAPPER}} .st-wrap' => '--st-step-h: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'step_align',
			array(
				'label'                => __( 'Step Text Position', 'elementor-addon' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'center',
				'options'              => array(
					'top'    => __( 'Top', 'elementor-addon' ),
					'center' => __( 'Middle', 'elementor-addon' ),
					'bottom' => __( 'Bottom', 'elementor-addon' ),
				),
				'selectors_dictionary' => array(
					'top'    => 'flex-start',
					'center' => 'center',
					'bottom' => 'flex-end',
				),
				'selectors'            => array(
					'{{WRAPPER}} .st-wrap' => '--st-step-justify: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'trigger_point',
			array(
				'label'       => __( 'Switch Point', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array( '%' => array( 'min' => 20, 'max' => 80 ) ),
				'default'     => array( 'size' => 50, 'unit' => '%' ),
				'description' => __( 'A step becomes active when it crosses this height on the screen (50% = middle).', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'layout_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Pinning (sticky) stops working if a parent container has Overflow set to Hidden or Auto. Leave Overflow on Default for this widget\'s parents.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Animation & Progress ---------------- */
		$this->start_controls_section(
			'section_motion',
			array(
				'label' => __( 'Animation & Progress', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'media_anim',
			array(
				'label'   => __( 'Media Change Animation', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fade',
				'options' => array(
					'fade'       => __( 'Fade', 'elementor-addon' ),
					'zoom'       => __( 'Zoom', 'elementor-addon' ),
					'slide-up'   => __( 'Slide up / down', 'elementor-addon' ),
					'slide-side' => __( 'Slide sideways', 'elementor-addon' ),
					'wipe'       => __( 'Wipe', 'elementor-addon' ),
					'none'       => __( 'None', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'anim_duration',
			array(
				'label'      => __( 'Animation Duration (ms)', 'elementor-addon' ),
				'description' => __( 'Time in milliseconds. 1000 is 1 second.', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 150, 'max' => 1600, 'step' => 50 ) ),
				'default'    => array( 'size' => 600, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .st-wrap' => '--st-speed: {{SIZE}}ms;',
				),
				'condition'  => array( 'media_anim!' => 'none' ),
			)
		);

		$this->add_control(
			'dim_steps',
			array(
				'label'        => __( 'Dim Inactive Steps', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Has no effect in the "inside each step" layout.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'dim_opacity',
			array(
				'label'      => __( 'Inactive Step Opacity', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0.1, 'max' => 0.9, 'step' => 0.05 ) ),
				'default'    => array( 'size' => 0.3, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .st-wrap' => '--st-dim: {{SIZE}};',
				),
				'condition'  => array( 'dim_steps' => 'yes' ),
			)
		);

		$this->add_control(
			'progress_type',
			array(
				'label'     => __( 'Progress Indicator', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'dots',
				'options'   => array(
					'none'    => __( 'None', 'elementor-addon' ),
					'dots'    => __( 'Dots (click to jump)', 'elementor-addon' ),
					'bar'     => __( 'Progress bar', 'elementor-addon' ),
					'counter' => __( 'Counter (01 / 05)', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Pinned Side ---------------- */
		$this->start_controls_section(
			'style_stage',
			array(
				'label' => __( 'Pinned Side', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'media_fit',
			array(
				'label'     => __( 'Image / Video Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => __( 'Cover (fill, may crop)', 'elementor-addon' ),
					'contain' => __( 'Contain (show all)', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .st-wrap' => '--st-fit: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'stage_bg',
			array(
				'label'       => __( 'Background Color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Shows behind "Contain" images. For "pinned on top" it also hides the text scrolling under the media (default white).', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .st-wrap' => '--st-stage-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'image_overlay',
			array(
				'label'     => __( 'Image Overlay Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-wrap' => '--st-overlay: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'stage_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .st-stage, {{WRAPPER}} .st-step-media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'stage_shadow',
				'selector' => '{{WRAPPER}} .st-stage, {{WRAPPER}} .st-step-media',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Steps ---------------- */
		$this->start_controls_section(
			'style_steps',
			array(
				'label' => __( 'Steps', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'step_padding',
			array(
				'label'      => __( 'Step Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .st-step' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'step_bg',
			array(
				'label'     => __( 'Step Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-step' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'step_active_bg',
			array(
				'label'     => __( 'Active Step Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-step.is-active' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'step_radius',
			array(
				'label'      => __( 'Step Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .st-step' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'heading_eyebrow',
			array(
				'label'     => __( 'Small Label', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'eyebrow_typography',
				'selector' => '{{WRAPPER}} .st-eyebrow',
			)
		);

		$this->add_control(
			'eyebrow_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-eyebrow' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'heading_title',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .st-title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'heading_text',
			array(
				'label'     => __( 'Text', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .st-text',
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-text' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Button ---------------- */
		$this->start_controls_section(
			'style_button',
			array(
				'label' => __( 'Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .st-btn',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-btn' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'button_hover_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-btn:hover, {{WRAPPER}} .st-btn:focus' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_hover_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-btn:hover, {{WRAPPER}} .st-btn:focus' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .st-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .st-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Big Text Media ---------------- */
		$this->start_controls_section(
			'style_bigtext',
			array(
				'label' => __( 'Big Number / Text', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bigtext_typography',
				'label'    => __( 'Big Text Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .st-bigtext',
			)
		);

		$this->add_control(
			'bigtext_color',
			array(
				'label'     => __( 'Big Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-bigtext' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'caption_typography',
				'label'     => __( 'Caption Typography', 'elementor-addon' ),
				'selector'  => '{{WRAPPER}} .st-caption',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'caption_color',
			array(
				'label'     => __( 'Caption Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-caption' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Progress ---------------- */
		$this->start_controls_section(
			'style_progress',
			array(
				'label'     => __( 'Progress Indicator', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'progress_type!' => 'none' ),
			)
		);

		$this->add_control(
			'progress_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-wrap' => '--st-dot: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'progress_active_color',
			array(
				'label'     => __( 'Active Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .st-wrap' => '--st-dot-active: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dot_size',
			array(
				'label'      => __( 'Dot Size / Bar Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 3, 'max' => 24 ) ),
				'default'    => array( 'size' => 10, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .st-wrap' => '--st-dot-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------
	 * Render helpers
	 * ---------------------------------------------------------------- */

	private function get_image_html( $image, $size, $lazy ) {
		if ( empty( $image['url'] ) ) {
			return '';
		}

		$alt = $this->get_image_alt( $image );

		if ( ! empty( $image['id'] ) ) {
			$attrs = array(
				'class'    => 'st-img',
				'alt'      => $alt,
				'decoding' => 'async',
			);
			if ( $lazy ) {
				$attrs['loading'] = 'lazy';
			}
			$html = wp_get_attachment_image( (int) $image['id'], $size, false, $attrs );
			if ( $html ) {
				return $html;
			}
		}

		return '<img class="st-img" src="' . esc_url( $image['url'] ) . '" alt="' . esc_attr( $alt ) . '"'
			. ( $lazy ? ' loading="lazy"' : '' ) . ' decoding="async">';
	}

	/**
	 * Inner HTML of a media block.
	 *
	 * @param array  $item    Repeater item.
	 * @param string $size    Image size.
	 * @param string $context "stage" (pinned side) or "inline" (inside the step).
	 * @param bool   $lazy    Lazy-load images.
	 */
	private function get_media_html( $item, $size, $context, $lazy ) {
		$type = isset( $item['media_type'] ) ? $item['media_type'] : 'image';

		if ( 'image' === $type ) {
			return $this->get_image_html( isset( $item['image'] ) ? $item['image'] : array(), $size, $lazy );
		}

		if ( 'video' === $type ) {
			if ( empty( $item['video']['url'] ) ) {
				return '';
			}

			$poster = ! empty( $item['video_poster']['url'] ) ? ' poster="' . esc_url( $item['video_poster']['url'] ) . '"' : '';

			if ( 'stage' === $context ) {
				return '<video class="st-video" src="' . esc_url( $item['video']['url'] ) . '"' . $poster
					. ' muted loop playsinline preload="metadata"></video>';
			}

			return '<video class="st-video" src="' . esc_url( $item['video']['url'] ) . '"' . $poster
				. ' controls playsinline preload="none"></video>';
		}

		if ( 'text' === $type ) {
			$html = '<div class="st-bigtext">' . esc_html( (string) $item['big_text'] ) . '</div>';
			if ( '' !== trim( (string) $item['big_caption'] ) ) {
				$html .= '<div class="st-caption">' . esc_html( $item['big_caption'] ) . '</div>';
			}
			return $html;
		}

		return '';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$steps    = ! empty( $settings['steps'] ) ? $settings['steps'] : array();

		if ( empty( $steps ) ) {
			return;
		}

		$count = count( $steps );

		$anim = in_array( $settings['media_anim'], array( 'fade', 'zoom', 'slide-up', 'slide-side', 'wipe', 'none' ), true ) ? $settings['media_anim'] : 'fade';
		$prog = in_array( $settings['progress_type'], array( 'none', 'dots', 'bar', 'counter' ), true ) ? $settings['progress_type'] : 'none';
		$tag  = in_array( $settings['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'div', 'p' ), true ) ? $settings['title_tag'] : 'h3';
		$size = in_array( $settings['image_size'], array( 'medium_large', 'large', 'full' ), true ) ? $settings['image_size'] : 'large';

		$trigger = isset( $settings['trigger_point']['size'] ) ? (int) $settings['trigger_point']['size'] : 50;
		$trigger = max( 10, min( 90, $trigger ) );

		$classes = 'st-wrap st-anim-' . $anim;
		if ( 'yes' === $settings['stage_vcenter'] ) {
			$classes .= ' st-vcenter';
		}
		if ( 'yes' === $settings['dim_steps'] ) {
			$classes .= ' st-dim';
		}

		echo '<div class="' . esc_attr( $classes ) . '"'
			. ' data-trigger="' . esc_attr( $trigger ) . '"'
			. ' data-progress="' . esc_attr( $prog ) . '">';

		/* ---- Pinned side ---- */
		echo '<div class="st-stage">';
		echo '<div class="st-layers">';

		foreach ( $steps as $i => $item ) {
			$type = isset( $item['media_type'] ) ? $item['media_type'] : 'image';

			echo '<div class="st-layer st-layer-' . esc_attr( $type ) . ' elementor-repeater-item-' . esc_attr( $item['_id'] ) . ( 0 === $i ? ' is-active' : '' ) . '"'
				. ' data-index="' . esc_attr( $i ) . '"' . ( 0 === $i ? '' : ' aria-hidden="true"' ) . '>';
			echo $this->get_media_html( $item, $size, 'stage', 0 !== $i ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</div>';
		}

		echo '</div>';

		if ( 'dots' === $prog && $count > 1 ) {
			echo '<div class="st-dots" role="group" aria-label="' . esc_attr__( 'Steps', 'elementor-addon' ) . '">';
			foreach ( $steps as $i => $item ) {
				$label = sprintf(
					/* translators: 1: step number, 2: step title */
					__( 'Go to step %1$d: %2$s', 'elementor-addon' ),
					$i + 1,
					wp_strip_all_tags( (string) $item['step_title'] )
				);
				echo '<button type="button" class="st-dot' . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . esc_attr( $i ) . '" aria-label="' . esc_attr( $label ) . '"></button>';
			}
			echo '</div>';
		} elseif ( 'bar' === $prog ) {
			echo '<div class="st-bar" aria-hidden="true"></div>';
		} elseif ( 'counter' === $prog ) {
			echo '<div class="st-counter" aria-hidden="true"><span class="st-counter-current">01</span> / <span class="st-counter-total">' . esc_html( sprintf( '%02d', $count ) ) . '</span></div>';
		}

		echo '</div>';

		/* ---- Steps ---- */
		echo '<div class="st-steps">';

		foreach ( $steps as $i => $item ) {
			$type = isset( $item['media_type'] ) ? $item['media_type'] : 'image';

			echo '<article class="st-step elementor-repeater-item-' . esc_attr( $item['_id'] ) . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . esc_attr( $i ) . '">';

			// Copy of the media for the "inside each step" layout (hidden otherwise).
			$inline = ( 'none' !== $type ) ? $this->get_media_html( $item, $size, 'inline', true ) : '';
			if ( '' !== $inline ) {
				echo '<div class="st-step-media st-step-media-' . esc_attr( $type ) . '">' . $inline . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			echo '<div class="st-step-body">';

			if ( '' !== trim( (string) $item['step_eyebrow'] ) ) {
				echo '<span class="st-eyebrow">' . esc_html( $item['step_eyebrow'] ) . '</span>';
			}

			if ( '' !== trim( (string) $item['step_title'] ) ) {
				echo '<' . $tag . ' class="st-title">' . esc_html( $item['step_title'] ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			if ( '' !== trim( wp_strip_all_tags( (string) $item['step_text'] ) ) ) {
				echo '<div class="st-text">' . wp_kses_post( $item['step_text'] ) . '</div>';
			}

			if ( '' !== trim( (string) $item['button_text'] ) ) {
				$key = 'st_btn_' . $i;
				$this->add_render_attribute( $key, 'class', 'st-btn' );
				if ( ! empty( $item['button_link']['url'] ) ) {
					$this->add_link_attributes( $key, $item['button_link'] );
				}
				echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $item['button_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			echo '</div>';
			echo '</article>';
		}

		echo '</div>';
		echo '</div>';
	}
}
