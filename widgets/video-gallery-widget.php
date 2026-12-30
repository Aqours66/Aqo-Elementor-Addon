<?php
/**
 * Video Gallery & Popup Widget
 *
 * A grid of video thumbnails that open in a pop-up player (YouTube, Vimeo or a video file from the
 * Media Library), or a single button that opens the same pop-up. With several videos the pop-up has
 * previous / next, so it works as a playlist. Videos can be sorted into categories with filter
 * buttons.
 *
 * Nothing from YouTube or Vimeo loads until the visitor clicks a thumbnail: the player is created
 * inside the pop-up on click and removed when it closes (which also stops the sound). YouTube uses
 * the privacy address (youtube-nocookie.com) unless switched off. Thumbnails are picked up
 * automatically (YouTube from its image server, Vimeo through its public oEmbed address, cached for
 * a week) or chosen by hand.
 *
 * The link parsing and player addresses are shared with the Video Player widget.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Shares the link parsing and player addresses of the Video Player, even when that widget is switched off.
if ( ! class_exists( 'Elementor_Video_Player_Widget' ) ) {
	require_once ELEMENTOR_ADDON_PATH . 'widgets/video-player-widget.php';
}

class Elementor_Video_Gallery_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_video_gallery';
	}

	public function get_title() {
		return __( 'Video Gallery & Popup', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-video-playlist';
	}

	public function get_keywords() {
		return array( 'video', 'gallery', 'popup', 'pop-up', 'lightbox', 'youtube', 'vimeo', 'playlist', 'thumbnail', 'play', 'modal', 'mp4' );
	}

	public function get_script_depends(): array {
		return array( 'video-gallery-script' );
	}

	public function get_style_depends(): array {
		return array( 'video-gallery-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: videos ---------------- */
		$this->start_controls_section(
			'section_videos',
			array(
				'label' => __( 'Videos', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'youtube',
				'options' => array(
					'youtube' => 'YouTube',
					'vimeo'   => 'Vimeo',
					'hosted'  => __( 'Video file (Media Library)', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'youtube_url',
			array(
				'label'       => __( 'YouTube link', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://www.youtube.com/watch?v=...',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'source' => 'youtube' ),
			)
		);

		$repeater->add_control(
			'vimeo_url',
			array(
				'label'       => __( 'Vimeo link', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://vimeo.com/...',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'source' => 'vimeo' ),
			)
		);

		$repeater->add_control(
			'hosted_file',
			array(
				'label'      => __( 'Video file', 'elementor-addon' ),
				'type'       => Controls_Manager::MEDIA,
				'media_type' => 'video',
				'condition'  => array( 'source' => 'hosted' ),
			)
		);

		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'thumb',
			array(
				'label'       => __( 'Thumbnail (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'YouTube and Vimeo thumbnails are found automatically. A video file needs one.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'duration',
			array(
				'label'       => __( 'Length label (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '3:25',
			)
		);

		$repeater->add_control(
			'category',
			array(
				'label'       => __( 'Category (for the filter)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Tutorials', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'start_time',
			array(
				'label'       => __( 'Start at (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '1:23',
				'description' => __( 'Seconds or m:ss. Not used for video files.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'videos',
			array(
				'label'       => __( 'Videos', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title || source }}}',
				'default'     => array(
					array(
						'source'      => 'youtube',
						'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
						'title'       => __( 'Big Buck Bunny', 'elementor-addon' ),
						'duration'    => '10:34',
					),
					array(
						'source'      => 'youtube',
						'youtube_url' => 'https://www.youtube.com/watch?v=eRsGyueVLvQ',
						'title'       => __( 'Sintel', 'elementor-addon' ),
						'duration'    => '0:52',
					),
					array(
						'source'      => 'youtube',
						'youtube_url' => 'https://www.youtube.com/watch?v=TLkA0RELQ1g',
						'title'       => __( 'Elephants Dream', 'elementor-addon' ),
						'duration'    => '10:53',
					),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: layout ---------------- */
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'display',
			array(
				'label'   => __( 'Show as', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'gallery',
				'options' => array(
					'gallery' => __( 'Thumbnail gallery', 'elementor-addon' ),
					'button'  => __( 'One button (opens all videos in a pop-up)', 'elementor-addon' ),
				),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'           => __( 'Columns', 'elementor-addon' ),
				'type'            => Controls_Manager::SELECT,
				'default'         => '3',
				'tablet_default'  => '2',
				'mobile_default'  => '1',
				'options'         => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'selectors'       => array(
					'{{WRAPPER}} .imagint-vg__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				),
				'condition'       => array( 'display' => 'gallery' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Gap', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 80 ),
				),
				'default'    => array( 'size' => 20, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-vg__grid' => 'gap: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'display' => 'gallery' ),
			)
		);

		$this->add_control(
			'ratio',
			array(
				'label'     => __( 'Thumbnail shape', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '16 / 9',
				'options'   => array(
					'16 / 9' => __( 'Wide (16:9)', 'elementor-addon' ),
					'4 / 3'  => '4:3',
					'1 / 1'  => __( 'Square (1:1)', 'elementor-addon' ),
					'9 / 16' => __( 'Tall (9:16, for Shorts / Reels)', 'elementor-addon' ),
					'21 / 9' => __( 'Cinema (21:9)', 'elementor-addon' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg__thumb' => 'aspect-ratio: {{VALUE}};',
				),
				'condition' => array( 'display' => 'gallery' ),
			)
		);

		$this->add_control(
			'title_position',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'below',
				'options'   => array(
					'below'   => __( 'Below the thumbnail', 'elementor-addon' ),
					'overlay' => __( 'On the thumbnail', 'elementor-addon' ),
					'none'    => __( 'Hidden', 'elementor-addon' ),
				),
				'condition' => array( 'display' => 'gallery' ),
			)
		);

		$this->add_control(
			'show_duration',
			array(
				'label'        => __( 'Show the length label', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'display' => 'gallery' ),
			)
		);

		$this->add_control(
			'hover',
			array(
				'label'     => __( 'Hover effect', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'zoom',
				'options'   => array(
					'zoom' => __( 'Zoom', 'elementor-addon' ),
					'dim'  => __( 'Darken', 'elementor-addon' ),
					'none' => __( 'None', 'elementor-addon' ),
				),
				'condition' => array( 'display' => 'gallery' ),
			)
		);

		$this->add_control(
			'show_filter',
			array(
				'label'        => __( 'Show category filter', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'Buttons built from the Category of each video.', 'elementor-addon' ),
				'condition'    => array( 'display' => 'gallery' ),
			)
		);

		$this->add_control(
			'filter_all',
			array(
				'label'     => __( 'Text of the "all" button', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'All', 'elementor-addon' ),
				'condition' => array( 'display' => 'gallery', 'show_filter' => 'yes' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Watch the video', 'elementor-addon' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'display' => 'button' ),
			)
		);

		$this->add_control(
			'button_icon',
			array(
				'label'     => __( 'Button icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-play',
					'library' => 'fa-solid',
				),
				'condition' => array( 'display' => 'button' ),
			)
		);

		$this->add_responsive_control(
			'button_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'flex-start',
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg--button' => 'justify-content: {{VALUE}};',
				),
				'condition' => array( 'display' => 'button' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: pop-up ---------------- */
		$this->start_controls_section(
			'section_popup',
			array(
				'label' => __( 'Pop-up player', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Start playing when it opens', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'mute',
			array(
				'label'        => __( 'Start muted', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'controls',
			array(
				'label'        => __( 'Show player controls', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'privacy',
			array(
				'label'        => __( 'YouTube privacy mode (youtube-nocookie.com)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'popup_ratio',
			array(
				'label'   => __( 'Player shape', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '16 / 9',
				'options' => array(
					'16 / 9' => __( 'Wide (16:9)', 'elementor-addon' ),
					'4 / 3'  => '4:3',
					'1 / 1'  => __( 'Square (1:1)', 'elementor-addon' ),
					'9 / 16' => __( 'Tall (9:16)', 'elementor-addon' ),
					'21 / 9' => __( 'Cinema (21:9)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'popup_width',
			array(
				'label'      => __( 'Largest width (px)', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 320, 'max' => 1600, 'step' => 10 ),
				),
				'default'    => array( 'size' => 1000, 'unit' => 'px' ),
			)
		);

		$this->add_control(
			'popup_nav',
			array(
				'label'        => __( 'Previous / next buttons', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Shown when there is more than one video. The arrow keys work too.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'popup_caption',
			array(
				'label'        => __( 'Show the title under the player', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'popup_backdrop_close',
			array(
				'label'        => __( 'Close when the dark area is clicked', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'popup_backdrop',
			array(
				'label'   => __( 'Backdrop color', 'elementor-addon' ),
				'type'    => Controls_Manager::COLOR,
				'default' => 'rgba(8, 10, 16, 0.88)',
			)
		);

		$this->add_control(
			'popup_accent',
			array(
				'label'   => __( 'Buttons color', 'elementor-addon' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#ffffff',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: thumbnails ---------------- */
		$this->start_controls_section(
			'section_style_thumb',
			array(
				'label'     => __( 'Thumbnails', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'display' => 'gallery' ),
			)
		);

		$this->add_control(
			'thumb_radius',
			array(
				'label'      => __( 'Corner roundness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'size' => 12, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-vg__thumb' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'thumb_border',
				'selector' => '{{WRAPPER}} .imagint-vg__thumb',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'thumb_shadow',
				'selector' => '{{WRAPPER}} .imagint-vg__thumb',
			)
		);

		$this->add_control(
			'thumb_overlay',
			array(
				'label'     => __( 'Shade on the thumbnail', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg__thumb::after' => 'background: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'play_heading',
			array(
				'label'     => __( 'Play button', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'play_size',
			array(
				'label'     => __( 'Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 28, 'max' => 140 ) ),
				'default'   => array( 'size' => 64, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg__play' => 'width: {{SIZE}}px; height: {{SIZE}}px;',
				),
			)
		);

		$this->add_control(
			'play_color',
			array(
				'label'     => __( 'Icon color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg__play' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'play_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(255, 255, 255, 0.92)',
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg__play' => 'background: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'duration_heading',
			array(
				'label'     => __( 'Length label', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'duration_typo',
				'selector' => '{{WRAPPER}} .imagint-vg__dur',
			)
		);

		$this->add_control(
			'duration_color',
			array(
				'label'     => __( 'Text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg__dur' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'duration_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(0, 0, 0, 0.72)',
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg__dur' => 'background: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: title ---------------- */
		$this->start_controls_section(
			'section_style_title',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'display' => 'gallery', 'title_position!' => 'none' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'selector' => '{{WRAPPER}} .imagint-vg__title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg--below .imagint-vg__title' => 'color: {{VALUE}};',
				),
				'condition' => array( 'title_position' => 'below' ),
			)
		);

		$this->add_control(
			'title_overlay_color',
			array(
				'label'     => __( 'Color on the thumbnail', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg--overlay .imagint-vg__title' => 'color: {{VALUE}};',
				),
				'condition' => array( 'title_position' => 'overlay' ),
			)
		);

		$this->add_responsive_control(
			'title_space',
			array(
				'label'     => __( 'Space above the title', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'   => array( 'size' => 10, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg--below .imagint-vg__title' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
				'condition' => array( 'title_position' => 'below' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: filter ---------------- */
		$this->start_controls_section(
			'section_style_filter',
			array(
				'label'     => __( 'Filter buttons', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'display' => 'gallery', 'show_filter' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'filter_typo',
				'selector' => '{{WRAPPER}} button.imagint-vg__chip',
			)
		);

		$this->add_control(
			'filter_color',
			array(
				'label'     => __( 'Text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} button.imagint-vg__chip' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'filter_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} button.imagint-vg__chip' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'filter_active_color',
			array(
				'label'     => __( 'Selected: text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} button.imagint-vg__chip[aria-pressed="true"], {{WRAPPER}} button.imagint-vg__chip:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'filter_active_bg',
			array(
				'label'     => __( 'Selected: background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} button.imagint-vg__chip[aria-pressed="true"], {{WRAPPER}} button.imagint-vg__chip:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'filter_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-vg__filter' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: button ---------------- */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label'     => __( 'Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'display' => 'button' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typo',
				'selector' => '{{WRAPPER}} button.imagint-vg__btn',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} button.imagint-vg__btn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'button_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} button.imagint-vg__btn',
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'default' => '#111827' ),
				),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );
		$this->add_control(
			'button_hover_color',
			array(
				'label'     => __( 'Text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} button.imagint-vg__btn:hover, {{WRAPPER}} button.imagint-vg__btn:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'button_hover_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} button.imagint-vg__btn:hover, {{WRAPPER}} button.imagint-vg__btn:focus-visible',
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} button.imagint-vg__btn',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Corner roundness', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array( 'top' => 999, 'right' => 999, 'bottom' => 999, 'left' => 999, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array(
					'{{WRAPPER}} button.imagint-vg__btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array( 'top' => 14, 'right' => 26, 'bottom' => 14, 'left' => 26, 'unit' => 'px', 'isLinked' => false ),
				'selectors'  => array(
					'{{WRAPPER}} button.imagint-vg__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow',
				'selector' => '{{WRAPPER}} button.imagint-vg__btn',
			)
		);

		$this->add_responsive_control(
			'button_icon_gap',
			array(
				'label'     => __( 'Space between icon and text', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'default'   => array( 'size' => 10, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} button.imagint-vg__btn' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	/** Vimeo thumbnail through Vimeo's public oEmbed address (cached for a week, an hour when it failed). */
	private function vimeo_thumbnail( $id, $hash ) {
		$key    = 'imagint_vthumb_' . md5( $id . $hash );
		$cached = get_transient( $key );
		if ( is_string( $cached ) ) {
			return $cached;
		}

		$page = 'https://vimeo.com/' . $id . ( '' !== $hash ? '/' . $hash : '' );
		$res  = wp_safe_remote_get(
			add_query_arg(
				array(
					'url'   => $page,
					'width' => 1280,
				),
				'https://vimeo.com/api/oembed.json'
			),
			array( 'timeout' => 5 )
		);

		$thumb = '';
		if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
			$data = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( is_array( $data ) && ! empty( $data['thumbnail_url'] ) ) {
				$thumb = esc_url_raw( $data['thumbnail_url'], array( 'https' ) );
			}
		}
		set_transient( $key, $thumb, '' === $thumb ? HOUR_IN_SECONDS : WEEK_IN_SECONDS );
		return $thumb;
	}

	/** A colour from a colour control, only if it is made of colour characters (never CSS that could break out). */
	public static function safe_color( $value, $fallback ) {
		$value = trim( (string) $value );
		return '' !== $value && preg_match( '/^[#A-Za-z0-9(),.\s%\/-]{3,60}$/', $value ) ? $value : $fallback;
	}

	/** Key for a category: its slug, or a short hash for names a slug cannot hold (for example Chinese). */
	public static function category_key( $label ) {
		$label = trim( (string) $label );
		if ( '' === $label ) {
			return '';
		}
		$slug = sanitize_title( $label );
		return '' !== $slug ? $slug : 'c' . substr( md5( $label ), 0, 8 );
	}

	/**
	 * One video of the repeater, ready to print. Empty array when the link or file is not usable.
	 *
	 * @param array $item Repeater row.
	 * @param array $opts Player options.
	 * @return array
	 */
	public function build_item( array $item, array $opts ) {
		$source = isset( $item['source'] ) ? $item['source'] : 'youtube';
		$title  = isset( $item['title'] ) ? trim( wp_strip_all_tags( (string) $item['title'] ) ) : '';
		$opts['start'] = isset( $item['start_time'] ) ? max( 0, Elementor_Video_Player_Widget::parse_time( $item['start_time'] ) ) : 0;

		$thumb    = '';
		$fallback = '';
		$type     = '';
		$src      = '';

		if ( 'youtube' === $source ) {
			$id = Elementor_Video_Player_Widget::youtube_id( isset( $item['youtube_url'] ) ? $item['youtube_url'] : '' );
			if ( '' === $id ) {
				return array();
			}
			$type     = 'iframe';
			$src      = Elementor_Video_Player_Widget::embed_url( 'youtube', $id, '', $opts );
			$thumb    = 'https://i.ytimg.com/vi/' . $id . '/maxresdefault.jpg';
			$fallback = 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
		} elseif ( 'vimeo' === $source ) {
			list( $id, $hash ) = Elementor_Video_Player_Widget::vimeo_parts( isset( $item['vimeo_url'] ) ? $item['vimeo_url'] : '' );
			if ( '' === $id ) {
				return array();
			}
			$type  = 'iframe';
			$src   = Elementor_Video_Player_Widget::embed_url( 'vimeo', $id, $hash, $opts );
			$thumb = $this->vimeo_thumbnail( $id, $hash );
		} else {
			$file = isset( $item['hosted_file']['url'] ) ? esc_url_raw( $item['hosted_file']['url'], array( 'http', 'https' ) ) : '';
			if ( '' === $file ) {
				return array();
			}
			$type = 'file';
			$src  = $file;
			if ( ! empty( $opts['start'] ) ) {
				$src .= '#t=' . (int) $opts['start'];
			}
		}

		// A thumbnail chosen by hand wins over the automatic one.
		if ( ! empty( $item['thumb']['id'] ) ) {
			$own = wp_get_attachment_image_url( (int) $item['thumb']['id'], 'large' );
			if ( $own ) {
				$thumb    = $own;
				$fallback = '';
			}
		} elseif ( ! empty( $item['thumb']['url'] ) && false === strpos( (string) $item['thumb']['url'], 'placeholder.png' ) ) {
			$thumb    = esc_url_raw( $item['thumb']['url'], array( 'http', 'https' ) );
			$fallback = '';
		}

		return array(
			'type'     => $type,
			'src'      => $src,
			'title'    => $title,
			'thumb'    => $thumb,
			'fallback' => $fallback,
			'duration' => isset( $item['duration'] ) ? trim( wp_strip_all_tags( (string) $item['duration'] ) ) : '',
			'category' => isset( $item['category'] ) ? trim( wp_strip_all_tags( (string) $item['category'] ) ) : '',
		);
	}

	private function play_svg() {
		return '<svg viewBox="0 0 24 24" width="40%" height="40%" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5.5v13a1 1 0 0 0 1.53.85l10.4-6.5a1 1 0 0 0 0-1.7L9.53 4.65A1 1 0 0 0 8 5.5Z"/></svg>';
	}

	/* ------------------------------------------------------------------ */
	/* Render                                                              */
	/* ------------------------------------------------------------------ */

	protected function render() {
		$s       = $this->get_settings_for_display();
		$display = 'button' === $s['display'] ? 'button' : 'gallery';
		$ratios  = array( '16 / 9', '4 / 3', '1 / 1', '9 / 16', '21 / 9' );
		$ratio   = in_array( $s['popup_ratio'], $ratios, true ) ? $s['popup_ratio'] : '16 / 9';

		$opts = array(
			'mute'     => 'yes' === $s['mute'],
			'controls' => 'yes' === $s['controls'],
			'privacy'  => 'yes' === $s['privacy'],
			'related'  => false,
			'loop'     => false,
		);

		$items = array();
		foreach ( (array) $s['videos'] as $row ) {
			$item = $this->build_item( (array) $row, $opts );
			if ( ! empty( $item ) ) {
				$items[] = $item;
			}
		}

		if ( empty( $items ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="imagint-vg__empty">' . esc_html__( 'Add a video in the Videos list. A YouTube or Vimeo link, or a video file.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$width = isset( $s['popup_width']['size'] ) ? max( 320, min( 1600, (int) $s['popup_width']['size'] ) ) : 1000;
		$data  = array(
			'autoplay'      => 'yes' === $s['autoplay'],
			'muted'         => 'yes' === $s['mute'],
			'controls'      => 'yes' === $s['controls'],
			'ratio'         => $ratio,
			'width'         => $width,
			'nav'           => 'yes' === $s['popup_nav'],
			'caption'       => 'yes' === $s['popup_caption'],
			'backdropClose' => 'yes' === $s['popup_backdrop_close'],
			'backdrop'      => self::safe_color( $s['popup_backdrop'], 'rgba(8,10,16,.88)' ),
			'accent'        => self::safe_color( $s['popup_accent'], '#ffffff' ),
			'labels'        => array(
				'close' => __( 'Close video', 'elementor-addon' ),
				'prev'  => __( 'Previous video', 'elementor-addon' ),
				'next'  => __( 'Next video', 'elementor-addon' ),
			),
		);

		$title_pos = in_array( $s['title_position'], array( 'below', 'overlay', 'none' ), true ) ? $s['title_position'] : 'below';
		$hover     = in_array( $s['hover'], array( 'zoom', 'dim', 'none' ), true ) ? $s['hover'] : 'zoom';

		$classes = 'imagint-vg imagint-vg--' . $display;
		if ( 'gallery' === $display ) {
			$classes .= ' imagint-vg--' . $title_pos . ' imagint-vg--hover-' . $hover;
		}

		echo '<div class="' . esc_attr( $classes ) . '" data-vg="' . esc_attr( wp_json_encode( $data ) ) . '">';

		if ( 'button' === $display ) {
			$first = $items[0];
			$label = trim( (string) $s['button_text'] );
			$name  = '' !== $label ? $label : __( 'Watch the video', 'elementor-addon' );
			echo '<button type="button" class="imagint-vg__btn" data-vg-open aria-haspopup="dialog">';
			if ( ! empty( $s['button_icon']['value'] ) ) {
				echo '<span class="imagint-vg__btn-icon" aria-hidden="true">';
				Icons_Manager::render_icon( $s['button_icon'], array( 'aria-hidden' => 'true' ) );
				echo '</span>';
			}
			echo '<span class="imagint-vg__btn-text">' . esc_html( $name ) . '</span>';
			echo '</button>';

			// The videos the pop-up plays, kept out of sight.
			echo '<span hidden>';
			foreach ( $items as $item ) {
				$this->print_data_item( $item, 'span' );
			}
			echo '</span>';
			echo '</div>';
			return;
		}

		// Filter buttons from the categories (in the order they first appear).
		if ( 'yes' === $s['show_filter'] ) {
			$cats = array();
			foreach ( $items as $item ) {
				$key = self::category_key( $item['category'] );
				if ( '' !== $key && ! isset( $cats[ $key ] ) ) {
					$cats[ $key ] = $item['category'];
				}
			}
			if ( count( $cats ) > 0 ) {
				$all = trim( (string) $s['filter_all'] );
				echo '<div class="imagint-vg__filter" role="group" aria-label="' . esc_attr__( 'Filter videos', 'elementor-addon' ) . '">';
				echo '<button type="button" class="imagint-vg__chip" data-filter="*" aria-pressed="true">' . esc_html( '' !== $all ? $all : __( 'All', 'elementor-addon' ) ) . '</button>';
				foreach ( $cats as $key => $label ) {
					echo '<button type="button" class="imagint-vg__chip" data-filter="' . esc_attr( $key ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
				}
				echo '</div>';
			}
		}

		echo '<div class="imagint-vg__grid">';
		foreach ( $items as $item ) {
			$key = self::category_key( $item['category'] );
			echo '<div class="imagint-vg__cell"' . ( '' !== $key ? ' data-cat="' . esc_attr( $key ) . '"' : '' ) . '>';
			$this->print_card( $item, $title_pos, 'yes' === $s['show_duration'] );
			echo '</div>';
		}
		echo '</div></div>';
	}

	/** The data the pop-up reads from one video. */
	private function data_attrs( array $item ) {
		return ' data-vg-type="' . esc_attr( $item['type'] ) . '" data-vg-src="' . esc_url( $item['src'] ) . '" data-vg-title="' . esc_attr( $item['title'] ) . '"';
	}

	private function print_data_item( array $item, $tag ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped in data_attrs().
		echo '<' . $tag . ' class="imagint-vg__item"' . $this->data_attrs( $item ) . '></' . $tag . '>';
	}

	private function print_card( array $item, $title_pos, $show_duration ) {
		$name = '' !== $item['title'] ? $item['title'] : __( 'Video', 'elementor-addon' );
		/* translators: %s: video title */
		$label = sprintf( __( 'Play video: %s', 'elementor-addon' ), $name );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped in data_attrs().
		echo '<button type="button" class="imagint-vg__item"' . $this->data_attrs( $item ) . ' aria-haspopup="dialog" aria-label="' . esc_attr( $label ) . '">';
		echo '<span class="imagint-vg__thumb">';
		if ( '' !== $item['thumb'] ) {
			echo '<img src="' . esc_url( $item['thumb'] ) . '" alt="" loading="lazy" decoding="async"'
				. ( '' !== $item['fallback'] ? ' data-fallback="' . esc_url( $item['fallback'] ) . '"' : '' ) . ' />';
		} else {
			echo '<span class="imagint-vg__ph" aria-hidden="true"></span>';
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a fixed icon of this plugin.
		echo '<span class="imagint-vg__play" aria-hidden="true">' . $this->play_svg() . '</span>';
		if ( $show_duration && '' !== $item['duration'] ) {
			echo '<span class="imagint-vg__dur">' . esc_html( $item['duration'] ) . '</span>';
		}
		if ( 'overlay' === $title_pos && '' !== $item['title'] ) {
			echo '<span class="imagint-vg__title">' . esc_html( $item['title'] ) . '</span>';
		}
		echo '</span>';
		if ( 'below' === $title_pos && '' !== $item['title'] ) {
			echo '<span class="imagint-vg__title">' . esc_html( $item['title'] ) . '</span>';
		}
		echo '</button>';
	}
}
