<?php
/**
 * Countdown Timer Widget
 *
 * Counts down to a fixed date/time (site timezone), to the end of a
 * WooCommerce product's scheduled sale, or runs an "evergreen" timer that
 * starts fresh for every visitor. Days / hours / minutes / seconds can be
 * shown or hidden, labels are editable, and when the time is up the widget can
 * show a message, hide itself, redirect, or stay at zero.
 *
 * The "Sale end date" type works on a product page, in a Single Product
 * template and inside a Loop Grid / Loop Carousel item (see
 * Imagint_Product_Context). Visitors see nothing for a product that is not on
 * sale or whose sale has no end date.
 *
 * Screen readers get a plain-text "time remaining" sentence that updates once
 * a minute instead of a ticking number.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Countdown_Timer_Widget extends Imagint_Base_Widget {

	use Imagint_Product_Context;

	public function get_name() {
		return 'imagint_countdown_timer';
	}

	public function get_title() {
		return __( 'Countdown Timer', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-countdown';
	}

	public function get_keywords() {
		return array( 'countdown', 'timer', 'clock', 'deadline', 'sale', 'offer', 'evergreen', 'launch', 'days', 'product', 'woocommerce', 'discount' );
	}

	public function get_script_depends(): array {
		return array( 'countdown-timer-script' );
	}

	public function get_style_depends(): array {
		return array( 'countdown-timer-style' );
	}

	private function get_timezone_label() {
		if ( function_exists( 'wp_timezone_string' ) ) {
			return wp_timezone_string();
		}
		$tz = get_option( 'timezone_string' );
		return $tz ? $tz : 'UTC' . ( (float) get_option( 'gmt_offset' ) >= 0 ? '+' : '' ) . (float) get_option( 'gmt_offset' );
	}

	protected function register_controls() {

		/* ---------------- Content: Countdown ---------------- */
		$this->start_controls_section(
			'section_countdown',
			array(
				'label' => __( 'Countdown', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Type', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'      => __( 'Due date', 'elementor-addon' ),
					'sale'      => __( 'Sale end date of a product (WooCommerce)', 'elementor-addon' ),
					'evergreen' => __( 'Evergreen (starts per visitor)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'sale_info',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Counts down to the end of the product\'s scheduled sale (Product data > General > Sale price > Schedule). Visitors see nothing while the product is not on sale or its sale has no end date. In a Loop Item choose "Show a message" or "Hide the widget" under When Finished: "Redirect" would send visitors away from the whole shop page.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'mode' => 'sale' ),
			)
		);

		$this->add_control(
			'due_date',
			array(
				'label'       => __( 'Due Date', 'elementor-addon' ),
				'type'        => Controls_Manager::DATE_TIME,
				'default'     => wp_date( 'Y-m-d H:i', time() + 7 * DAY_IN_SECONDS ),
				'description' => sprintf(
					/* translators: %s: site timezone */
					__( 'Uses your site timezone (%s).', 'elementor-addon' ),
					$this->get_timezone_label()
				),
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'mode' => 'date' ),
			)
		);

		$this->add_control(
			'ev_days',
			array(
				'label'     => __( 'Days', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'default'   => 1,
				'condition' => array( 'mode' => 'evergreen' ),
			)
		);

		$this->add_control(
			'ev_hours',
			array(
				'label'     => __( 'Hours', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'default'   => 0,
				'condition' => array( 'mode' => 'evergreen' ),
			)
		);

		$this->add_control(
			'ev_minutes',
			array(
				'label'     => __( 'Minutes', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'default'   => 0,
				'condition' => array( 'mode' => 'evergreen' ),
			)
		);

		$this->add_control(
			'ev_restart',
			array(
				'label'        => __( 'Restart When Finished', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Off: the timer stays expired for that visitor. On: it starts again on their next visit.', 'elementor-addon' ),
				'condition'    => array( 'mode' => 'evergreen' ),
			)
		);

		$this->add_control(
			'ev_key',
			array(
				'label'       => __( 'Reset Key', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'Optional', 'elementor-addon' ),
				'description' => __( 'Each visitor\'s timer is saved in their browser. Change this text to start everyone\'s timer over. Use the same key on several widgets to share one timer.', 'elementor-addon' ),
				'condition'   => array( 'mode' => 'evergreen' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Product (sale end date) ---------------- */
		$this->register_product_source_controls( array( 'mode' => 'sale' ) );

		/* ---------------- Content: Units ---------------- */
		$this->start_controls_section(
			'section_units',
			array(
				'label' => __( 'Units & Labels', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$units = array(
			'days'    => __( 'Days', 'elementor-addon' ),
			'hours'   => __( 'Hours', 'elementor-addon' ),
			'minutes' => __( 'Minutes', 'elementor-addon' ),
			'seconds' => __( 'Seconds', 'elementor-addon' ),
		);

		foreach ( $units as $key => $label ) {
			$this->add_control(
				'show_' . $key,
				array(
					/* translators: %s: unit name */
					'label'        => sprintf( __( 'Show %s', 'elementor-addon' ), $label ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}

		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show Labels', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		foreach ( $units as $key => $label ) {
			$this->add_control(
				'label_' . $key,
				array(
					/* translators: %s: unit name */
					'label'     => sprintf( __( '%s Label', 'elementor-addon' ), $label ),
					'type'      => Controls_Manager::TEXT,
					'default'   => $label,
					'dynamic'   => array( 'active' => true ),
					'condition' => array(
						'show_labels'    => 'yes',
						'show_' . $key   => 'yes',
					),
				)
			);
		}

		$this->add_control(
			'show_separator',
			array(
				'label'        => __( 'Show Separator', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'separator_text',
			array(
				'label'     => __( 'Separator', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => ':',
				'condition' => array( 'show_separator' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: When Finished ---------------- */
		$this->start_controls_section(
			'section_expire',
			array(
				'label' => __( 'When Finished', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'expire_action',
			array(
				'label'       => __( 'Action', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'message',
				'options'     => array(
					'zeros'    => __( 'Stay at zero', 'elementor-addon' ),
					'message'  => __( 'Show a message', 'elementor-addon' ),
					'hide'     => __( 'Hide the widget', 'elementor-addon' ),
					'redirect' => __( 'Redirect to a URL', 'elementor-addon' ),
				),
				'description' => __( 'Hide and redirect only run on the live site. In the editor the timer stays visible so you can keep styling it.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'expire_message',
			array(
				'label'     => __( 'Message', 'elementor-addon' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => __( 'This offer has ended.', 'elementor-addon' ),
				'condition' => array( 'expire_action' => 'message' ),
			)
		);

		$this->add_control(
			'expire_url',
			array(
				'label'       => __( 'Redirect URL', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-site.com/offer-ended',
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'expire_action' => 'redirect' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Layout ---------------- */
		$this->start_controls_section(
			'section_style_layout',
			array(
				'label' => __( 'Layout', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .cdt-timer' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space Between Units', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .cdt-wrapper' => '--cdt-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Boxes ---------------- */
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Boxes', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'box_width',
			array(
				'label'      => __( 'Minimum Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 300 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .cdt-box' => 'min-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'box_background',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .cdt-box',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .cdt-box',
			)
		);

		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Border Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .cdt-box' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .cdt-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .cdt-box',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Numbers ---------------- */
		$this->start_controls_section(
			'section_style_numbers',
			array(
				'label' => __( 'Numbers', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'num_typography',
				'selector' => '{{WRAPPER}} .cdt-num',
			)
		);

		$this->add_control(
			'num_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .cdt-num' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Labels ---------------- */
		$this->start_controls_section(
			'section_style_labels',
			array(
				'label'     => __( 'Labels', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_labels' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .cdt-label',
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .cdt-label' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'label_spacing',
			array(
				'label'      => __( 'Space Above Label', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .cdt-label' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Separator ---------------- */
		$this->start_controls_section(
			'section_style_separator',
			array(
				'label'     => __( 'Separator', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_separator' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'sep_size',
			array(
				'label'      => __( 'Size', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 100 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .cdt-sep' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'sep_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .cdt-sep' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Finished message ---------------- */
		$this->start_controls_section(
			'section_style_expired',
			array(
				'label'     => __( 'Finished Message', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'expire_action' => 'message' ),
			)
		);

		$this->add_responsive_control(
			'expired_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'center',
				'selectors' => array(
					'{{WRAPPER}} .cdt-expired' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'expired_typography',
				'selector' => '{{WRAPPER}} .cdt-expired',
			)
		);

		$this->add_control(
			'expired_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .cdt-expired' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Splits a number of seconds into the units that are shown. Hidden bigger
	 * units roll into the next one (no days: 30 hours instead of 1 day 6 hours).
	 */
	private function split_time( $secs, $show ) {
		$out  = array( 'days' => 0, 'hours' => 0, 'minutes' => 0, 'seconds' => 0 );
		$secs = max( 0, (int) $secs );

		if ( isset( $show['days'] ) ) {
			$out['days'] = (int) floor( $secs / DAY_IN_SECONDS );
			$secs       -= $out['days'] * DAY_IN_SECONDS;
		}
		if ( isset( $show['hours'] ) ) {
			$out['hours'] = (int) floor( $secs / HOUR_IN_SECONDS );
			$secs        -= $out['hours'] * HOUR_IN_SECONDS;
		}
		if ( isset( $show['minutes'] ) ) {
			$out['minutes'] = (int) floor( $secs / MINUTE_IN_SECONDS );
			$secs          -= $out['minutes'] * MINUTE_IN_SECONDS;
		}
		$out['seconds'] = $secs;

		return $out;
	}

	private function pad( $n ) {
		return $n < 10 ? '0' . $n : (string) $n;
	}

	/**
	 * Due date (site timezone) => unix timestamp, or 0 when it can't be read.
	 */
	private function get_due_timestamp( $due ) {
		$due = trim( (string) $due );
		if ( '' === $due ) {
			return 0;
		}

		if ( function_exists( 'wp_timezone' ) ) {
			try {
				$dt = new DateTime( $due, wp_timezone() );
				return (int) $dt->getTimestamp();
			} catch ( Exception $e ) {
				return 0;
			}
		}

		$ts = strtotime( $due . ' UTC' );
		return $ts ? (int) ( $ts - (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) : 0;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$mode = isset( $settings['mode'] ) && in_array( $settings['mode'], array( 'evergreen', 'sale' ), true ) ? $settings['mode'] : 'date';

		// Which units are shown (all of them if everything was switched off).
		$labels  = array(
			'days'    => __( 'Days', 'elementor-addon' ),
			'hours'   => __( 'Hours', 'elementor-addon' ),
			'minutes' => __( 'Minutes', 'elementor-addon' ),
			'seconds' => __( 'Seconds', 'elementor-addon' ),
		);
		$visible = array();
		foreach ( $labels as $key => $default_label ) {
			if ( 'yes' === ( isset( $settings[ 'show_' . $key ] ) ? $settings[ 'show_' . $key ] : 'yes' ) ) {
				$text            = isset( $settings[ 'label_' . $key ] ) ? (string) $settings[ 'label_' . $key ] : $default_label;
				$visible[ $key ] = $text;
			}
		}
		if ( empty( $visible ) ) {
			$visible = $labels;
		}

		// Time values.
		$end_ts   = 0;
		$duration = 0;
		$preview  = ''; // Editor-only hint, set when the sale type has nothing real to count to.
		if ( 'sale' === $mode ) {
			$product = $this->resolve_product_for_widget( $settings );
			$end_ts  = $product ? Imagint_Product_Data::sale_end_timestamp( $product ) : 0;

			if ( $end_ts <= 0 ) {
				// Not on sale / no end date: visitors get nothing, no empty box.
				if ( ! $this->product_ctx_editing() ) {
					return;
				}
				// Designers get a faded sample timer so they can still style it.
				$end_ts = time() + 3 * DAY_IN_SECONDS;
				if ( ! $this->product_ctx_has_woocommerce() ) {
					$preview = __( 'WooCommerce is not active, so there is no product sale to count down to.', 'elementor-addon' );
				} elseif ( ! $product ) {
					$preview = __( 'No product found. Place this widget on a product, in a Loop Item or Single Product template, or choose "A specific product".', 'elementor-addon' );
				} else {
					$preview = __( 'This product is not on sale, or its sale has no end date. Visitors see nothing here. The timer below is only a sample while you edit.', 'elementor-addon' );
				}
			}
			$remaining = max( 0, $end_ts - time() );
		} elseif ( 'evergreen' === $mode ) {
			$duration = (int) ( isset( $settings['ev_days'] ) ? $settings['ev_days'] : 0 ) * DAY_IN_SECONDS
				+ (int) ( isset( $settings['ev_hours'] ) ? $settings['ev_hours'] : 0 ) * HOUR_IN_SECONDS
				+ (int) ( isset( $settings['ev_minutes'] ) ? $settings['ev_minutes'] : 0 ) * MINUTE_IN_SECONDS;
			if ( $duration <= 0 ) {
				$duration = DAY_IN_SECONDS;
			}
			$remaining = $duration;
		} else {
			$end_ts    = $this->get_due_timestamp( isset( $settings['due_date'] ) ? $settings['due_date'] : '' );
			$remaining = max( 0, $end_ts - time() );
		}

		$values = $this->split_time( $remaining, $visible );

		// Finished behaviour.
		$actions = array( 'zeros', 'message', 'hide', 'redirect' );
		$action  = isset( $settings['expire_action'] ) && in_array( $settings['expire_action'], $actions, true ) ? $settings['expire_action'] : 'message';
		$message = isset( $settings['expire_message'] ) ? (string) $settings['expire_message'] : '';
		$url     = isset( $settings['expire_url']['url'] ) ? esc_url_raw( $settings['expire_url']['url'], array( 'http', 'https' ) ) : '';
		if ( 'redirect' === $action && '' === $url ) {
			$action = 'zeros';
		}
		if ( 'message' === $action && '' === trim( wp_strip_all_tags( $message ) ) ) {
			$action = 'zeros';
		}

		$show_labels = 'yes' === ( isset( $settings['show_labels'] ) ? $settings['show_labels'] : 'yes' );
		$show_sep    = 'yes' === ( isset( $settings['show_separator'] ) ? $settings['show_separator'] : '' );
		$sep_text    = isset( $settings['separator_text'] ) ? (string) $settings['separator_text'] : ':';

		$key = isset( $settings['ev_key'] ) ? trim( (string) $settings['ev_key'] ) : '';
		if ( '' === $key ) {
			$key = $this->get_id();
		}

		$data = array(
			'mode'     => $mode,
			'end'      => $end_ts * 1000,
			'duration' => $duration,
			'key'      => sanitize_key( $key ) ? sanitize_key( $key ) : $this->get_id(),
			'restart'  => 'yes' === ( isset( $settings['ev_restart'] ) ? $settings['ev_restart'] : '' ) ? 'yes' : 'no',
			'days'     => isset( $visible['days'] ) ? 'yes' : 'no',
			'hours'    => isset( $visible['hours'] ) ? 'yes' : 'no',
			'minutes'  => isset( $visible['minutes'] ) ? 'yes' : 'no',
			'seconds'  => isset( $visible['seconds'] ) ? 'yes' : 'no',
			'expire'   => $action,
			'url'      => $url,
		);

		$attrs = '';
		foreach ( $data as $name => $value ) {
			$attrs .= ' data-' . $name . '="' . esc_attr( $value ) . '"';
		}

		// Plain-text sentence for screen readers.
		$sr_parts = array();
		foreach ( $visible as $unit => $label ) {
			$sr_parts[] = $values[ $unit ] . ' ' . ( '' !== $label ? $label : $labels[ $unit ] );
		}
		$sr_text = implode( ', ', $sr_parts );

		echo '<div class="cdt-wrapper' . ( '' !== $preview ? ' cdt-wrapper--preview' : '' ) . '"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

		if ( '' !== $preview ) {
			echo '<div class="cdt-notice">' . esc_html( $preview ) . '</div>';
		}

		echo '<div class="cdt-timer" aria-hidden="true">';

		$last  = count( $visible ) - 1;
		$index = 0;
		foreach ( $visible as $unit => $label ) {
			echo '<div class="cdt-unit cdt-unit-' . esc_attr( $unit ) . '">';
			echo '<div class="cdt-box-wrap">';
			echo '<div class="cdt-box"><span class="cdt-num" data-unit="' . esc_attr( $unit ) . '">' . esc_html( $this->pad( $values[ $unit ] ) ) . '</span></div>';
			if ( $show_sep && '' !== $sep_text && $index < $last ) {
				echo '<span class="cdt-sep">' . esc_html( $sep_text ) . '</span>';
			}
			echo '</div>';
			if ( $show_labels && '' !== $label ) {
				echo '<span class="cdt-label">' . esc_html( $label ) . '</span>';
			}
			echo '</div>';
			++$index;
		}

		echo '</div>'; // .cdt-timer

		echo '<span class="cdt-sr" role="timer">' . esc_html( $sr_text ) . '</span>';

		if ( 'message' === $action ) {
			echo '<div class="cdt-expired" hidden>' . wp_kses_post( $message ) . '</div>';
		}

		echo '</div>';
	}
}
