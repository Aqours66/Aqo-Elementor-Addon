<?php
/**
 * Video Widget
 *
 * YouTube, Vimeo or a video file, shown as a poster with a play button. Nothing from YouTube or
 * Vimeo loads until the visitor clicks play, so the page stays fast and no tracking starts early.
 * The video then plays right in the page or in a lightbox. YouTube can use its privacy
 * (youtube-nocookie.com) address. Optionally adds VideoObject structured data for search engines.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Video_Player_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_video_player';
	}

	public function get_title() {
		return __( 'Video', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-video-camera';
	}

	public function get_keywords() {
		return array( 'video', 'youtube', 'vimeo', 'player', 'lightbox', 'popup', 'mp4', 'embed', 'play' );
	}

	public function get_script_depends(): array {
		return array( 'video-player-script' );
	}

	public function get_style_depends(): array {
		return array( 'video-player-style' );
	}

	protected function register_controls() {

		/* ---------------- Video ---------------- */
		$this->start_controls_section(
			'section_video',
			array(
				'label' => __( 'Video', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'youtube',
				'options' => array(
					'youtube'  => 'YouTube',
					'vimeo'    => 'Vimeo',
					'hosted'   => __( 'Video from the Media Library', 'elementor-addon' ),
					'external' => __( 'Video file link (MP4 / WebM)', 'elementor-addon' ),
				),
			)
		);
		$this->add_control(
			'youtube_url',
			array(
				'label'       => __( 'YouTube Link', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
				'placeholder' => 'https://www.youtube.com/watch?v=...',
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'source' => 'youtube' ),
			)
		);
		$this->add_control(
			'vimeo_url',
			array(
				'label'       => __( 'Vimeo Link', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://vimeo.com/...',
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'source' => 'vimeo' ),
			)
		);
		$this->add_control(
			'hosted_video',
			array(
				'label'      => __( 'Choose Video', 'elementor-addon' ),
				'type'       => Controls_Manager::MEDIA,
				'media_types' => array( 'video' ),
				'dynamic'    => array( 'active' => true ),
				'condition'  => array( 'source' => 'hosted' ),
			)
		);
		$this->add_control(
			'external_url',
			array(
				'label'       => __( 'Video File Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com/video.mp4',
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'source' => 'external' ),
			)
		);
		$this->add_control(
			'video_title',
			array(
				'label'       => __( 'Video Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Watch the video', 'elementor-addon' ),
				'description' => __( 'Used as the name of the play button and the video frame for screen readers.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'start_time',
			array(
				'label'       => __( 'Start At (seconds)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'condition'   => array( 'source!' => 'external' ),
			)
		);
		$this->add_control(
			'end_time',
			array(
				'label'     => __( 'Stop At (seconds)', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'condition' => array( 'source' => 'youtube' ),
			)
		);
		$this->add_control(
			'play_mode',
			array(
				'label'     => __( 'Play', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'inline',
				'options'   => array(
					'inline'   => __( 'Right here in the page', 'elementor-addon' ),
					'lightbox' => __( 'In a pop-up (lightbox)', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'mute',
			array(
				'label'        => __( 'Start Muted', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_controls',
			array(
				'label'        => __( 'Player Controls', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'privacy',
			array(
				'label'        => __( 'Privacy Mode (youtube-nocookie.com)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'YouTube does not store visitor information until the video is played.', 'elementor-addon' ),
				'condition'    => array( 'source' => 'youtube' ),
			)
		);
		$this->add_control(
			'related',
			array(
				'label'        => __( 'Suggest Videos From Other Channels at the End', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'source' => 'youtube' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Chapters ---------------- */
		$this->start_controls_section(
			'section_chapters',
			array(
				'label' => __( 'Chapters', 'elementor-addon' ),
			)
		);
		$chapters = new \Elementor\Repeater();
		$chapters->add_control(
			'chapter_time',
			array(
				'label'       => __( 'Time', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '1:23',
				'description' => __( 'Minutes and seconds (1:23), hours too (1:02:03) or just seconds (83).', 'elementor-addon' ),
			)
		);
		$chapters->add_control(
			'chapter_title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'chapters',
			array(
				'label'       => __( 'Chapters', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $chapters->get_controls(),
				'title_field' => '{{{ chapter_time }}} {{{ chapter_title }}}',
				'description' => __( 'A list under the video. Clicking a chapter plays the video from that time. YouTube and Vimeo restart the player at the chosen time.', 'elementor-addon' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Mini player ---------------- */
		$this->start_controls_section(
			'section_mini',
			array(
				'label'     => __( 'Mini Player', 'elementor-addon' ),
				'condition' => array( 'play_mode' => 'inline' ),
			)
		);
		$this->add_control(
			'mini_player',
			array(
				'label'        => __( 'Keep Playing In A Corner', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'description'  => __( 'After the video has been started, scrolling past it shrinks it to a small player in a corner of the screen. It goes back in place when the visitor scrolls back up.', 'elementor-addon' ),
			)
		);
		$this->add_control(
			'mini_position',
			array(
				'label'     => __( 'Corner', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'right' => __( 'Bottom right', 'elementor-addon' ),
					'left'  => __( 'Bottom left', 'elementor-addon' ),
				),
				'condition' => array( 'mini_player' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'mini_width',
			array(
				'label'          => __( 'Width', 'elementor-addon' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', 'vw' ),
				'range'          => array(
					'px' => array( 'min' => 180, 'max' => 640 ),
					'vw' => array( 'min' => 20, 'max' => 90 ),
				),
				'default'        => array( 'size' => 340, 'unit' => 'px' ),
				'tablet_default' => array( 'size' => 300, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 220, 'unit' => 'px' ),
				'selectors'      => array( '{{WRAPPER}} .ivd-wrap' => '--ivd-mini-w: {{SIZE}}{{UNIT}};' ),
				'condition'      => array( 'mini_player' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'mini_offset',
			array(
				'label'       => __( 'Distance From The Edge', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'     => array( 'size' => 16, 'unit' => 'px' ),
				'selectors'   => array( '{{WRAPPER}} .ivd-wrap' => '--ivd-mini-gap: {{SIZE}}{{UNIT}};' ),
				'condition'   => array( 'mini_player' => 'yes' ),
			)
		);
		$this->add_control(
			'mini_phones',
			array(
				'label'        => __( 'Also On Phones', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'Off by default: on a small screen the corner player can cover the page.', 'elementor-addon' ),
				'condition'    => array( 'mini_player' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Poster ---------------- */
		$this->start_controls_section(
			'section_poster',
			array(
				'label' => __( 'Poster & Play Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'poster',
			array(
				'label'       => __( 'Poster Image', 'elementor-addon' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Optional. Empty = the thumbnail from YouTube or Vimeo.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'poster',
				'default' => 'large',
			)
		);
		$this->add_responsive_control(
			'ratio',
			array(
				'label'     => __( 'Shape', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '16 / 9',
				'options'   => array(
					'16 / 9' => '16:9',
					'21 / 9' => '21:9',
					'4 / 3'  => '4:3',
					'3 / 2'  => '3:2',
					'1 / 1'  => '1:1',
					'9 / 16' => '9:16',
				),
				'selectors' => array(
					'{{WRAPPER}} .ivd-frame' => 'aspect-ratio: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'play_style',
			array(
				'label'        => __( 'Play Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'circle',
				'options'      => array(
					'circle' => __( 'Circle', 'elementor-addon' ),
					'square' => __( 'Rounded square', 'elementor-addon' ),
					'pill'   => __( 'Pill with text', 'elementor-addon' ),
				),
				'prefix_class' => 'ivd-btn-',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'play_label',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Play video', 'elementor-addon' ),
				'condition' => array( 'play_style' => 'pill' ),
			)
		);
		$this->add_control(
			'pulse',
			array(
				'label'        => __( 'Pulse Animation', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'ivd-pulse-',
				'default'      => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------------- Schema ---------------- */
		$this->start_controls_section(
			'section_schema',
			array(
				'label' => __( 'Search Engines (Video Schema)', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'schema',
			array(
				'label'        => __( 'Add VideoObject Structured Data', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'Helps Google show the video in search results. Needs the title, a description, the upload date and a thumbnail.', 'elementor-addon' ),
			)
		);
		$this->add_control(
			'schema_description',
			array(
				'label'     => __( 'Description', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXTAREA,
				'rows'      => 3,
				'condition' => array( 'schema' => 'yes' ),
			)
		);
		$this->add_control(
			'schema_date',
			array(
				'label'          => __( 'Upload Date', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array( 'enableTime' => false ),
				'condition'      => array( 'schema' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'style_frame',
			array(
				'label' => __( 'Frame', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'frame_border',
				'selector' => '{{WRAPPER}} .ivd-frame',
			)
		);
		$this->add_responsive_control(
			'frame_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .ivd-frame' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'frame_shadow',
				'selector' => '{{WRAPPER}} .ivd-frame',
			)
		);
		$this->add_control(
			'shade_color',
			array(
				'label'       => __( 'Overlay Color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'A see-through colour over the poster, for example rgba(0,0,0,0.3).', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .ivd-shade' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'zoom_poster',
			array(
				'label'        => __( 'Zoom Poster on Hover', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'ivd-zoom-',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_play',
			array(
				'label' => __( 'Play Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'play_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 36, 'max' => 160 ) ),
				'default'    => array( 'size' => 76, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ivd-play' => '--ivd-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->start_controls_tabs( 'play_tabs' );
		foreach ( array(
			'normal' => array( __( 'Normal', 'elementor-addon' ), '{{WRAPPER}} .ivd-play' ),
			'hover'  => array( __( 'Hover', 'elementor-addon' ), '{{WRAPPER}} .ivd-play:hover, {{WRAPPER}} .ivd-play:focus-visible' ),
		) as $state => $conf ) {
			$this->start_controls_tab( 'play_tab_' . $state, array( 'label' => $conf[0] ) );
			$this->add_control(
				'play_color_' . $state,
				array(
					'label'     => __( 'Icon / Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $conf[1] => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'play_bg_' . $state,
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $conf[1] => 'background-color: {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'      => 'play_typography',
				'selector'  => '{{WRAPPER}} .ivd-play-label',
				'condition' => array( 'play_style' => 'pill' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_chapters',
			array(
				'label' => __( 'Chapters', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'chapter_typography',
				'selector' => '{{WRAPPER}} .ivd-chapter',
			)
		);
		$this->add_control(
			'chapter_color',
			array(
				'label'     => __( 'Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ivd-chapter' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'chapter_time_color',
			array(
				'label'     => __( 'Time Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ivd-chapter-time' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'chapter_hover_bg',
			array(
				'label'     => __( 'Hover Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ivd-chapter:hover, {{WRAPPER}} .ivd-chapter:focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'chapter_active_bg',
			array(
				'label'     => __( 'Playing Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ivd-chapter.is-active' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'chapter_active_color',
			array(
				'label'     => __( 'Playing Title Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ivd-chapter.is-active' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'chapter_gap',
			array(
				'label'      => __( 'Space Between Chapters', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .ivd-chapters' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'chapter_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .ivd-chapter' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'chapter_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .ivd-chapter' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Seconds from "83", "1:23" or "1:02:03". -1 when the text is not a time.
	 */
	public static function parse_time( $raw ) {
		$raw = trim( (string) $raw );
		if ( preg_match( '/^\d{1,6}$/', $raw ) ) {
			return (int) $raw;
		}
		if ( preg_match( '/^(?:(\d{1,3}):)?(\d{1,3}):(\d{2})$/', $raw, $m ) ) {
			$h = '' === $m[1] ? 0 : (int) $m[1];
			if ( (int) $m[3] > 59 || ( '' !== $m[1] && (int) $m[2] > 59 ) ) {
				return -1;
			}
			return $h * 3600 + (int) $m[2] * 60 + (int) $m[3];
		}
		return -1;
	}

	/**
	 * Seconds as "m:ss" or "h:mm:ss" for the list.
	 */
	public static function format_time( $seconds ) {
		$seconds = max( 0, (int) $seconds );
		$h       = intdiv( $seconds, 3600 );
		$m       = intdiv( $seconds % 3600, 60 );
		$sec     = $seconds % 60;
		return $h > 0 ? sprintf( '%d:%02d:%02d', $h, $m, $sec ) : sprintf( '%d:%02d', $m, $sec );
	}

	/* ------------------------------------------------------------------ */
	/* Link parsing                                                        */
	/* ------------------------------------------------------------------ */

	/**
	 * The 11-character video id from a YouTube link (watch, youtu.be, embed, shorts, live), or ''.
	 */
	public static function youtube_id( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		if ( preg_match( '/^[A-Za-z0-9_\-]{11}$/', $url ) ) {
			return $url;
		}
		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) ) {
			return '';
		}
		$host = strtolower( preg_replace( '/^www\./i', '', $parts['host'] ) );
		$path = isset( $parts['path'] ) ? $parts['path'] : '';
		$id   = '';

		if ( 'youtu.be' === $host ) {
			$id = trim( $path, '/' );
		} elseif ( in_array( $host, array( 'youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com' ), true ) ) {
			if ( ! empty( $parts['query'] ) ) {
				parse_str( $parts['query'], $q );
				if ( ! empty( $q['v'] ) && is_string( $q['v'] ) ) {
					$id = $q['v'];
				}
			}
			if ( '' === $id && preg_match( '#^/(?:embed|shorts|live|v)/([^/?&]+)#', $path, $m ) ) {
				$id = $m[1];
			}
		}
		return preg_match( '/^[A-Za-z0-9_\-]{11}$/', $id ) ? $id : '';
	}

	/**
	 * Vimeo id (and the hash of an unlisted video) from a Vimeo link.
	 *
	 * @return array{0:string,1:string} id and hash, or two empty strings.
	 */
	public static function vimeo_parts( $url ) {
		$parts = wp_parse_url( trim( (string) $url ) );
		if ( empty( $parts['host'] ) || empty( $parts['path'] ) ) {
			return array( '', '' );
		}
		$host = strtolower( preg_replace( '/^www\./i', '', $parts['host'] ) );
		if ( 'vimeo.com' !== $host && 'player.vimeo.com' !== $host ) {
			return array( '', '' );
		}
		if ( ! preg_match( '#/(?:video/)?(\d{6,12})(?:/([A-Za-z0-9]{6,16}))?#', $parts['path'], $m ) ) {
			return array( '', '' );
		}
		$hash = isset( $m[2] ) ? $m[2] : '';
		if ( '' === $hash && ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $q );
			if ( ! empty( $q['h'] ) && is_string( $q['h'] ) && preg_match( '/^[A-Za-z0-9]{6,16}$/', $q['h'] ) ) {
				$hash = $q['h'];
			}
		}
		return array( $m[1], $hash );
	}

	/**
	 * Address of the player that is loaded when the visitor clicks play.
	 */
	public static function embed_url( $source, $id, $hash, $opts ) {
		if ( 'youtube' === $source ) {
			$host   = ! empty( $opts['privacy'] ) ? 'www.youtube-nocookie.com' : 'www.youtube.com';
			$params = array(
				'autoplay'    => 1,
				'playsinline' => 1,
				'rel'         => ! empty( $opts['related'] ) ? 1 : 0,
			);
			if ( ! empty( $opts['mute'] ) ) {
				$params['mute'] = 1;
			}
			if ( ! empty( $opts['loop'] ) ) {
				$params['loop']     = 1;
				$params['playlist'] = $id;
			}
			if ( empty( $opts['controls'] ) ) {
				$params['controls'] = 0;
			}
			if ( ! empty( $opts['start'] ) ) {
				$params['start'] = (int) $opts['start'];
			}
			if ( ! empty( $opts['end'] ) ) {
				$params['end'] = (int) $opts['end'];
			}
			return 'https://' . $host . '/embed/' . rawurlencode( $id ) . '?' . http_build_query( $params, '', '&' );
		}

		// Vimeo.
		$params = array(
			'autoplay' => 1,
			'dnt'      => 1,
			'title'    => 0,
			'byline'   => 0,
			'portrait' => 0,
		);
		if ( '' !== $hash ) {
			$params['h'] = $hash;
		}
		if ( ! empty( $opts['mute'] ) ) {
			$params['muted'] = 1;
		}
		if ( ! empty( $opts['loop'] ) ) {
			$params['loop'] = 1;
		}
		if ( empty( $opts['controls'] ) ) {
			$params['controls'] = 0;
		}
		$url = 'https://player.vimeo.com/video/' . rawurlencode( $id ) . '?' . http_build_query( $params, '', '&' );
		if ( ! empty( $opts['start'] ) ) {
			$url .= '#t=' . (int) $opts['start'] . 's';
		}
		return $url;
	}

	/**
	 * Vimeo thumbnail through Vimeo's public oEmbed address (cached for a week).
	 */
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
				$thumb = esc_url_raw( $data['thumbnail_url'] );
			}
		}
		set_transient( $key, $thumb, '' === $thumb ? HOUR_IN_SECONDS : WEEK_IN_SECONDS );
		return $thumb;
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$source = in_array( $s['source'], array( 'youtube', 'vimeo', 'hosted', 'external' ), true ) ? $s['source'] : 'youtube';
		$title  = trim( (string) $s['video_title'] );
		$name   = '' !== $title ? $title : __( 'Video', 'elementor-addon' );
		$mode   = 'lightbox' === $s['play_mode'] ? 'lightbox' : 'inline';
		$opts   = array(
			'mute'     => 'yes' === $s['mute'],
			'loop'     => 'yes' === $s['loop'],
			'controls' => 'yes' === $s['show_controls'],
			'privacy'  => 'yes' === $s['privacy'],
			'related'  => 'yes' === $s['related'],
			'start'    => (int) $s['start_time'],
			'end'      => (int) $s['end_time'],
		);

		$poster   = '';
		$fallback = '';
		$embed    = '';
		$file     = '';
		$mime     = '';
		$watch    = ''; // Public page of the video, for the structured data.
		$edit     = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if ( 'youtube' === $source ) {
			$id = self::youtube_id( $s['youtube_url'] );
			if ( '' === $id ) {
				if ( $edit ) {
					echo '<p class="ivd-notice">' . esc_html__( 'Paste a valid YouTube link to see the video.', 'elementor-addon' ) . '</p>';
				}
				return;
			}
			$embed    = self::embed_url( 'youtube', $id, '', $opts );
			$poster   = 'https://i.ytimg.com/vi/' . $id . '/maxresdefault.jpg';
			$fallback = 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
			$watch    = 'https://www.youtube.com/watch?v=' . $id;
		} elseif ( 'vimeo' === $source ) {
			list( $id, $hash ) = self::vimeo_parts( $s['vimeo_url'] );
			if ( '' === $id ) {
				if ( $edit ) {
					echo '<p class="ivd-notice">' . esc_html__( 'Paste a valid Vimeo link to see the video.', 'elementor-addon' ) . '</p>';
				}
				return;
			}
			$embed = self::embed_url( 'vimeo', $id, $hash, $opts );
			$watch = 'https://vimeo.com/' . $id;
		} else {
			$file = 'hosted' === $source ? ( isset( $s['hosted_video']['url'] ) ? $s['hosted_video']['url'] : '' ) : ( isset( $s['external_url']['url'] ) ? $s['external_url']['url'] : '' );
			$file = esc_url_raw( (string) $file );
			if ( '' === $file ) {
				if ( $edit ) {
					echo '<p class="ivd-notice">' . esc_html__( 'Choose a video to see the player.', 'elementor-addon' ) . '</p>';
				}
				return;
			}
			$type = wp_check_filetype( strtok( $file, '?#' ), array(
				'mp4'  => 'video/mp4',
				'm4v'  => 'video/mp4',
				'webm' => 'video/webm',
				'ogv'  => 'video/ogg',
				'mov'  => 'video/quicktime',
			) );
			$mime  = ! empty( $type['type'] ) ? $type['type'] : 'video/mp4';
			$watch = $file;
		}

		// Custom poster wins over the service thumbnail.
		if ( ! empty( $s['poster']['url'] ) ) {
			$custom = Group_Control_Image_Size::get_attachment_image_src( $s['poster']['id'] ?? 0, 'poster', $s );
			$poster   = $custom ? $custom : $s['poster']['url'];
			$fallback = '';
		} elseif ( 'vimeo' === $source ) {
			$poster = $this->vimeo_thumbnail( $id, $hash );
		}

		$this->add_render_attribute(
			'wrap',
			array(
				'class'         => 'ivd-wrap',
				'data-mode'     => $mode,
				'data-kind'     => '' !== $file ? 'file' : 'embed',
				'data-title'    => $name,
				'data-controls' => $opts['controls'] ? 'true' : 'false',
			)
		);
		if ( '' !== $embed ) {
			$this->add_render_attribute( 'wrap', 'data-embed', $embed );
		}
		if ( 'inline' === $mode && ! empty( $s['mini_player'] ) && 'yes' === $s['mini_player'] ) {
			$this->add_render_attribute(
				'wrap',
				array(
					'data-mini'        => 'yes',
					'data-mini-pos'    => 'left' === $s['mini_position'] ? 'left' : 'right',
					'data-mini-phones' => ! empty( $s['mini_phones'] ) && 'yes' === $s['mini_phones'] ? 'yes' : 'no',
					'data-mini-close'  => __( 'Close mini player', 'elementor-addon' ),
				)
			);
		}

		echo '<div ' . $this->get_render_attribute_string( 'wrap' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="ivd-frame">';

		if ( '' !== $file ) {
			echo '<video class="ivd-video" playsinline preload="' . ( '' !== $poster ? 'none' : 'metadata' ) . '"'
				. ( '' !== $poster ? ' poster="' . esc_url( $poster ) . '"' : '' )
				. ( $opts['mute'] ? ' muted' : '' )
				. ( $opts['loop'] ? ' loop' : '' )
				. ' aria-label="' . esc_attr( $name ) . '">'
				. '<source src="' . esc_url( $file ) . ( $opts['start'] ? '#t=' . (int) $opts['start'] : '' ) . '" type="' . esc_attr( $mime ) . '" />'
				. '</video>';
		} elseif ( '' !== $poster ) {
			echo '<img class="ivd-poster" src="' . esc_url( $poster ) . '" alt=""'
				. ( '' !== $fallback ? ' data-fallback="' . esc_url( $fallback ) . '"' : '' )
				. ' loading="lazy" decoding="async" />';
		}

		echo '<span class="ivd-shade" aria-hidden="true"></span>';

		echo '<button type="button" class="ivd-play" aria-label="' . esc_attr( sprintf( /* translators: %s: video title */ __( 'Play video: %s', 'elementor-addon' ), $name ) ) . '">';
		echo '<span class="ivd-play-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" focusable="false"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg></span>';
		if ( 'pill' === $s['play_style'] && '' !== trim( (string) $s['play_label'] ) ) {
			echo '<span class="ivd-play-label">' . esc_html( $s['play_label'] ) . '</span>';
		}
		echo '</button>';

		echo '</div>';

		// VideoObject structured data (Google needs name, description, thumbnail and upload date).
		if ( 'yes' === $s['schema'] && '' !== $title && ! empty( $s['schema_description'] ) && ! empty( $s['schema_date'] ) && '' !== $poster ) {
			$ts = strtotime( (string) $s['schema_date'] );
			if ( $ts ) {
				$data = array(
					'@context'     => 'https://schema.org',
					'@type'        => 'VideoObject',
					'name'         => $title,
					'description'  => wp_strip_all_tags( $s['schema_description'] ),
					'thumbnailUrl' => array( $poster ),
					'uploadDate'   => gmdate( 'Y-m-d', $ts ),
				);
				if ( '' !== $file ) {
					$data['contentUrl'] = $file;
				} else {
					$data['embedUrl'] = ( 'youtube' === $source )
						? 'https://www.youtube.com/embed/' . self::youtube_id( $watch )
						: 'https://player.vimeo.com/video/' . preg_replace( '/\D/', '', basename( $watch ) );
				}
				echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}

		echo '</div>';

		// Chapters: a list under the video; the script finds it as the next element after the player.
		$list = array();
		if ( ! empty( $s['chapters'] ) && is_array( $s['chapters'] ) ) {
			foreach ( array_slice( $s['chapters'], 0, 80 ) as $row ) {
				$at    = self::parse_time( isset( $row['chapter_time'] ) ? $row['chapter_time'] : '' );
				$label = isset( $row['chapter_title'] ) ? trim( wp_strip_all_tags( (string) $row['chapter_title'] ) ) : '';
				if ( $at >= 0 && '' !== $label ) {
					$list[] = array( $at, $label );
				}
			}
		}
		if ( $list ) {
			echo '<ul class="ivd-chapters" aria-label="' . esc_attr__( 'Chapters', 'elementor-addon' ) . '">';
			foreach ( $list as $item ) {
				echo '<li><button type="button" class="ivd-chapter" data-time="' . (int) $item[0] . '">'
					. '<span class="ivd-chapter-time">' . esc_html( self::format_time( $item[0] ) ) . '</span>'
					. '<span class="ivd-chapter-title">' . esc_html( $item[1] ) . '</span>'
					. '</button></li>';
			}
			echo '</ul>';
		}
	}
}
