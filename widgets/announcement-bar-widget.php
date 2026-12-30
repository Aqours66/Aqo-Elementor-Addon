<?php
/**
 * Announcement Bar Widget
 *
 * A slim strip for a short message ("Free shipping over RM150", "Closed on Monday"),
 * with an optional link or button. It can sit where it is placed, or stick to the top
 * or bottom of the screen. Several messages can rotate. The visitor can close it, and
 * the bar remembers that (for the tab session or for a number of days) so it does not
 * come back on every page. A start and an end date can switch it on and off by itself.
 *
 * Everything is decided in the browser, so it keeps working with page caching.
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

class Elementor_Announcement_Bar_Widget extends Imagint_Base_Widget {

	/** Selector of the close button. "button.class" keeps it above theme styles such as button:hover. */
	const CLOSE = '{{WRAPPER}} button.imagint-ab__close';

	public function get_name() {
		return 'imagint_announcement_bar';
	}

	public function get_title() {
		return __( 'Announcement Bar', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-alert';
	}

	public function get_keywords() {
		return array( 'announcement', 'notice', 'banner', 'bar', 'promo', 'topbar', 'top bar', 'alert', 'dismiss', 'close', 'news' );
	}

	public function get_script_depends(): array {
		return array( 'announcement-bar-script' );
	}

	public function get_style_depends(): array {
		return array( 'announcement-bar-style' );
	}

	protected function register_controls() {

		/* ---------------- Content: messages ---------------- */
		$this->start_controls_section(
			'section_messages',
			array(
				'label' => __( 'Messages', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'text',
			array(
				'label'       => __( 'Message', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Free shipping on orders over RM150', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'icon',
			array(
				'label' => __( 'Icon (optional)', 'elementor-addon' ),
				'type'  => Controls_Manager::ICONS,
			)
		);

		$repeater->add_control(
			'link_text',
			array(
				'label'       => __( 'Link text (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Shop now', 'elementor-addon' ),
				'placeholder' => __( 'Shop now', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-site.com/sale',
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'If you leave the link text empty, the whole message becomes the link.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'messages',
			array(
				'label'       => __( 'Messages', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'text'      => __( 'Free shipping on orders over RM150', 'elementor-addon' ),
						'link_text' => __( 'Shop now', 'elementor-addon' ),
					),
				),
				'title_field' => '{{{ text }}}',
			)
		);

		$this->add_control(
			'rotate_interval',
			array(
				'label'       => __( 'Change message every (seconds)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 5,
				'min'         => 2,
				'max'         => 60,
				'description' => __( 'Only used when you add more than one message. It pauses while the visitor points at the bar.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'rotate_effect',
			array(
				'label'   => __( 'Change effect', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fade',
				'options' => array(
					'fade'  => __( 'Fade', 'elementor-addon' ),
					'slide' => __( 'Slide up', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'       => __( 'Accessible name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Announcement', 'elementor-addon' ),
				'description' => __( 'Read out by screen readers.', 'elementor-addon' ),
				'separator'   => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: position ---------------- */
		$this->start_controls_section(
			'section_position',
			array(
				'label' => __( 'Position', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'placement',
			array(
				'label'   => __( 'Placement', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'inline',
				'options' => array(
					'inline' => __( 'Inline (where the widget is placed)', 'elementor-addon' ),
					'top'    => __( 'Fixed to the top of the screen', 'elementor-addon' ),
					'bottom' => __( 'Fixed to the bottom of the screen', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'push_content',
			array(
				'label'       => __( 'Push the page down', 'elementor-addon' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Adds space at the top of the page so the bar does not cover your header. It is removed again when the bar is closed.', 'elementor-addon' ),
				'condition'   => array( 'placement' => 'top' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: close button ---------------- */
		$this->start_controls_section(
			'section_close',
			array(
				'label' => __( 'Close Button', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_close',
			array(
				'label'   => __( 'Let visitors close the bar', 'elementor-addon' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'close_icon',
			array(
				'label'     => __( 'Close icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-times',
					'library' => 'fa-solid',
				),
				'condition' => array( 'show_close' => 'yes' ),
			)
		);

		$this->add_control(
			'close_label',
			array(
				'label'     => __( 'Close button name', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Close announcement', 'elementor-addon' ),
				'condition' => array( 'show_close' => 'yes' ),
			)
		);

		$this->add_control(
			'remember',
			array(
				'label'       => __( 'After it is closed', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'days',
				'options'     => array(
					'none'    => __( 'Show it again on the next page', 'elementor-addon' ),
					'session' => __( 'Keep it hidden until the browser is closed', 'elementor-addon' ),
					'days'    => __( 'Keep it hidden for a number of days', 'elementor-addon' ),
				),
				'condition'   => array( 'show_close' => 'yes' ),
				'separator'   => 'before',
			)
		);

		$this->add_control(
			'remember_days',
			array(
				'label'     => __( 'Days to keep it hidden', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 7,
				'min'       => 1,
				'max'       => 3650,
				'condition' => array(
					'show_close' => 'yes',
					'remember'   => 'days',
				),
			)
		);

		$this->add_control(
			'version',
			array(
				'label'       => __( 'Version', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '1',
				'description' => __( 'Change this (for example to 2) when you write a new announcement. Everyone who closed the old one will see the bar again.', 'elementor-addon' ),
				'condition'   => array(
					'show_close' => 'yes',
					'remember!'  => 'none',
				),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: schedule ---------------- */
		$this->start_controls_section(
			'section_schedule',
			array(
				'label' => __( 'Schedule', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'use_schedule',
			array(
				'label'       => __( 'Show only between two dates', 'elementor-addon' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => __( 'Handy for sales and holiday notices. Times use your site time zone (Settings > General). In the editor the bar always shows.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'date_from',
			array(
				'label'          => __( 'Show from', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array( 'enableTime' => true ),
				'description'    => __( 'Leave empty to start at once.', 'elementor-addon' ),
				'condition'      => array( 'use_schedule' => 'yes' ),
			)
		);

		$this->add_control(
			'date_to',
			array(
				'label'          => __( 'Hide after', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array( 'enableTime' => true ),
				'description'    => __( 'Leave empty to never end.', 'elementor-addon' ),
				'condition'      => array( 'use_schedule' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: bar ---------------- */
		$this->start_controls_section(
			'section_style_bar',
			array(
				'label' => __( 'Bar', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'bar_background',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} .imagint-ab',
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'default' => '#111827' ),
				),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .imagint-ab' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'selector' => '{{WRAPPER}} .imagint-ab__text',
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .imagint-ab__item' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'default'    => array(
					'top'      => 10,
					'right'    => 16,
					'bottom'   => 10,
					'left'     => 16,
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ab__inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between icon, text and link', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 10 ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ab__item' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'bar_border',
				'selector' => '{{WRAPPER}} .imagint-ab',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'bar_shadow',
				'selector' => '{{WRAPPER}} .imagint-ab',
			)
		);

		$this->add_control(
			'z_index',
			array(
				'label'     => __( 'Z-index', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 99970,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ab' => '--ab-z: {{VALUE}};',
				),
				'condition' => array( 'placement!' => 'inline' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: icon ---------------- */
		$this->start_controls_section(
			'section_style_icon',
			array(
				'label' => __( 'Icon', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 48 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 16 ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ab__icon' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-ab__icon' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: link ---------------- */
		$this->start_controls_section(
			'section_style_link',
			array(
				'label' => __( 'Link', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'link_style',
			array(
				'label'   => __( 'Look', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'underline',
				'options' => array(
					'underline' => __( 'Underlined text', 'elementor-addon' ),
					'plain'     => __( 'Plain text', 'elementor-addon' ),
					'button'    => __( 'Button', 'elementor-addon' ),
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'link_typography',
				'selector' => '{{WRAPPER}} a.imagint-ab__link',
			)
		);

		$this->start_controls_tabs( 'tabs_link_state' );

		$this->start_controls_tab(
			'tab_link_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} a.imagint-ab__link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'link_bg',
			array(
				'label'     => __( 'Button background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6a4df0',
				'selectors' => array(
					'{{WRAPPER}} a.imagint-ab__link--button' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'link_style' => 'button' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_link_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'link_color_hover',
			array(
				'label'     => __( 'Text color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} a.imagint-ab__link:hover, {{WRAPPER}} a.imagint-ab__link:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'link_bg_hover',
			array(
				'label'     => __( 'Button background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} a.imagint-ab__link--button:hover, {{WRAPPER}} a.imagint-ab__link--button:focus-visible' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'link_style' => 'button' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'link_padding',
			array(
				'label'      => __( 'Button padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'default'    => array(
					'top'      => 4,
					'right'    => 12,
					'bottom'   => 4,
					'left'     => 12,
					'unit'     => 'px',
					'isLinked' => false,
				),
				'selectors'  => array(
					'{{WRAPPER}} a.imagint-ab__link--button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'  => array( 'link_style' => 'button' ),
				'separator'  => 'before',
			)
		);

		$this->add_responsive_control(
			'link_radius',
			array(
				'label'      => __( 'Button corners', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 999 ),
				'selectors'  => array(
					'{{WRAPPER}} a.imagint-ab__link--button' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'link_style' => 'button' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: close button ---------------- */
		$this->start_controls_section(
			'section_style_close',
			array(
				'label'     => __( 'Close Button', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_close' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'close_size',
			array(
				'label'      => __( 'Icon size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 36 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 14 ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ab__close' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'close_edge',
			array(
				'label'      => __( 'Distance from the edge', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 8 ),
				'selectors'  => array(
					'{{WRAPPER}} .imagint-ab' => '--ab-close-x: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'tabs_close_state' );

		$this->start_controls_tab(
			'tab_close_normal',
			array( 'label' => __( 'Normal', 'elementor-addon' ) )
		);

		$this->add_control(
			'close_color',
			array(
				'label'     => __( 'Icon color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					self::CLOSE => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_close_hover',
			array( 'label' => __( 'Hover', 'elementor-addon' ) )
		);

		$this->add_control(
			'close_color_hover',
			array(
				'label'     => __( 'Icon color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					self::CLOSE . ':hover, ' . self::CLOSE . ':focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'close_bg_hover',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					self::CLOSE . ':hover, ' . self::CLOSE . ':focus-visible' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	private function is_editing() {
		$plugin = \Elementor\Plugin::$instance;
		return ( $plugin->editor && $plugin->editor->is_edit_mode() ) || ( $plugin->preview && $plugin->preview->is_preview_mode() );
	}

	/**
	 * Date picker value ("2026-12-25 09:00", in the site time zone) -> Unix time, or 0 when empty or invalid.
	 *
	 * @param mixed $value Control value.
	 * @return int
	 */
	private function to_timestamp( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return 0;
		}
		try {
			$date = new DateTimeImmutable( $value, wp_timezone() );
		} catch ( Exception $e ) {
			return 0;
		}
		return (int) $date->getTimestamp();
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$editing  = $this->is_editing();
		$messages = ! empty( $s['messages'] ) && is_array( $s['messages'] ) ? $s['messages'] : array();

		// Drop messages with no text at all.
		$messages = array_values(
			array_filter(
				$messages,
				static function ( $item ) {
					return isset( $item['text'] ) && '' !== trim( (string) $item['text'] );
				}
			)
		);

		if ( empty( $messages ) ) {
			if ( $editing ) {
				echo '<div class="imagint-ab-note">' . esc_html__( 'Announcement Bar: add a message in the Messages section.', 'elementor-addon' ) . '</div>';
			}
			return;
		}

		$placement = isset( $s['placement'] ) && in_array( $s['placement'], array( 'top', 'bottom' ), true ) ? $s['placement'] : 'inline';
		$push      = 'top' === $placement && ( ! isset( $s['push_content'] ) || 'yes' === $s['push_content'] );
		$can_close = isset( $s['show_close'] ) && 'yes' === $s['show_close'];
		$remember  = isset( $s['remember'] ) && in_array( $s['remember'], array( 'none', 'session', 'days' ), true ) ? $s['remember'] : 'days';
		if ( ! $can_close ) {
			$remember = 'none';
		}
		$days     = max( 1, min( 3650, (int) ( isset( $s['remember_days'] ) && '' !== $s['remember_days'] ? $s['remember_days'] : 7 ) ) );
		$interval = max( 2, min( 60, (int) ( isset( $s['rotate_interval'] ) && '' !== $s['rotate_interval'] ? $s['rotate_interval'] : 5 ) ) );
		$effect   = isset( $s['rotate_effect'] ) && 'slide' === $s['rotate_effect'] ? 'slide' : 'fade';
		$label    = isset( $s['aria_label'] ) && '' !== trim( (string) $s['aria_label'] ) ? trim( (string) $s['aria_label'] ) : __( 'Announcement', 'elementor-addon' );
		$link_cls = isset( $s['link_style'] ) && in_array( $s['link_style'], array( 'plain', 'button' ), true ) ? $s['link_style'] : 'underline';

		$from  = 0;
		$until = 0;
		if ( isset( $s['use_schedule'] ) && 'yes' === $s['use_schedule'] ) {
			$from  = $this->to_timestamp( isset( $s['date_from'] ) ? $s['date_from'] : '' );
			$until = $this->to_timestamp( isset( $s['date_to'] ) ? $s['date_to'] : '' );
		}

		// One storage key per widget and version: the same bar in a header template is closed on every page at once.
		$version = isset( $s['version'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $s['version'] ) : '1';
		$key     = 'imagint_ab_' . $this->get_id() . '_' . ( '' === $version ? '1' : $version );

		$classes = array( 'imagint-ab', 'imagint-ab--' . $placement, 'imagint-ab--' . $effect );
		if ( $can_close ) {
			$classes[] = 'has-close';
		}
		if ( count( $messages ) > 1 ) {
			$classes[] = 'is-rotating';
		}
		if ( $editing ) {
			$classes[] = 'is-editor';
		}

		$this->add_render_attribute(
			'bar',
			array(
				'class'         => $classes,
				'role'          => 'region',
				'aria-label'    => $label,
				'data-key'      => $key,
				'data-remember' => $remember,
				'data-days'     => $days,
				'data-interval' => $interval,
				'data-placement' => $placement,
				'data-push'     => $push ? 'yes' : 'no',
				'data-from'     => $from,
				'data-until'    => $until,
			)
		);

		if ( $editing && 'inline' !== $placement ) {
			echo '<div class="imagint-ab-note"><i class="eicon-alert" aria-hidden="true"></i> ';
			echo esc_html(
				'top' === $placement
					? __( 'Announcement Bar: on the live site it is fixed to the top of the screen. Here it shows inline so you can style it.', 'elementor-addon' )
					: __( 'Announcement Bar: on the live site it is fixed to the bottom of the screen. Here it shows inline so you can style it.', 'elementor-addon' )
			);
			echo '</div>';
		}
		?>
		<div <?php $this->print_render_attribute_string( 'bar' ); ?>>
			<div class="imagint-ab__inner">
				<div class="imagint-ab__viewport">
					<?php
					foreach ( $messages as $i => $item ) :
						$text      = wp_kses_post( $item['text'] );
						$link_text = isset( $item['link_text'] ) ? trim( (string) $item['link_text'] ) : '';
						$has_url   = ! empty( $item['link']['url'] );
						$link_key  = 'link_' . $i;

						if ( $has_url ) {
							$this->add_link_attributes( $link_key, $item['link'] );
							$this->add_render_attribute(
								$link_key,
								'class',
								'' === $link_text ? 'imagint-ab__link imagint-ab__link--text' : array( 'imagint-ab__link', 'imagint-ab__link--' . $link_cls )
							);
						}
						?>
						<div class="imagint-ab__item<?php echo 0 === $i ? ' is-active' : ''; ?>">
							<?php if ( ! empty( $item['icon']['value'] ) ) : ?>
								<span class="imagint-ab__icon"><?php Icons_Manager::render_icon( $item['icon'], array( 'aria-hidden' => 'true' ) ); ?></span>
							<?php endif; ?>

							<?php if ( $has_url && '' === $link_text ) : ?>
								<a <?php $this->print_render_attribute_string( $link_key ); ?>><span class="imagint-ab__text"><?php echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post above. ?></span></a>
							<?php else : ?>
								<span class="imagint-ab__text"><?php echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post above. ?></span>
								<?php if ( $has_url && '' !== $link_text ) : ?>
									<a <?php $this->print_render_attribute_string( $link_key ); ?>><?php echo esc_html( $link_text ); ?></a>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( $can_close ) : ?>
				<button type="button" class="imagint-ab__close" aria-label="<?php echo esc_attr( isset( $s['close_label'] ) && '' !== trim( (string) $s['close_label'] ) ? $s['close_label'] : __( 'Close announcement', 'elementor-addon' ) ); ?>">
					<?php
					if ( ! empty( $s['close_icon']['value'] ) ) {
						Icons_Manager::render_icon( $s['close_icon'], array( 'aria-hidden' => 'true' ) );
					} else {
						echo '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>';
					}
					?>
				</button>
			<?php endif; ?>
		</div>
		<?php
		// Hides the bar before the first paint when it is out of its dates or was closed earlier, so a closed bar never flashes.
		if ( ! $editing ) :
			?>
		<script>
		(function(){var s=document.currentScript,b=s&&s.previousElementSibling;if(!b||!b.hasAttribute('data-key'))return;var n=Date.now(),f=+b.getAttribute('data-from')*1000,u=+b.getAttribute('data-until')*1000;if((f&&n<f)||(u&&n>u)){b.hidden=true;return;}try{var m=b.getAttribute('data-remember'),k=b.getAttribute('data-key'),v=null;if(m==='session'){v=sessionStorage.getItem(k);}else if(m==='days'){v=localStorage.getItem(k);if(v&&+v<n){localStorage.removeItem(k);v=null;}}if(v){b.hidden=true;}}catch(e){}})();
		</script>
			<?php
		endif;
	}
}
