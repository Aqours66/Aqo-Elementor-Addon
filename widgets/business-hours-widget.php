<?php
/**
 * Business Hours Widget
 *
 * A weekly opening-hours list with a live "Open now / Closing soon / Closed"
 * badge and a line such as "Closes at 6:00 PM" or "Opens tomorrow at 9:00 AM".
 *
 *  - One row can cover several days (Mon - Fri), closed days, open 24 hours,
 *    a second shift (lunch break) and hours that run past midnight.
 *  - Special days (public holidays, events) replace the weekly hours for that
 *    date and disappear from the list by themselves once the date has passed.
 *  - The status is worked out in the visitor's browser, in the business
 *    timezone, so it stays correct on a page that is cached.
 *  - Optional Schema.org opening-hours data for search engines.
 *
 * The rows themselves are printed by PHP (readable without JavaScript); the
 * status logic lives in assets/business-hours/business-hours.js.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Business_Hours_Widget extends Imagint_Base_Widget {

	public function get_name() {
		return 'imagint_business_hours';
	}

	public function get_title() {
		return __( 'Business Hours', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-clock-o';
	}

	public function get_keywords() {
		return array( 'business', 'hours', 'opening', 'open', 'closed', 'schedule', 'time', 'store', 'branch', 'clinic', 'holiday', 'now' );
	}

	public function get_script_depends(): array {
		return array( 'business-hours-script' );
	}

	public function get_style_depends(): array {
		return array( 'business-hours-style' );
	}

	/* -----------------------------------------------------------------
	 * Small helpers
	 * --------------------------------------------------------------- */

	/**
	 * Day key => weekday number (0 = Sunday, like JavaScript).
	 */
	private function day_numbers() {
		return array(
			'mon' => 1,
			'tue' => 2,
			'wed' => 3,
			'thu' => 4,
			'fri' => 5,
			'sat' => 6,
			'sun' => 0,
		);
	}

	private function weekday_name( $dow, $short = false ) {
		global $wp_locale;
		$name = $wp_locale->get_weekday( (int) $dow );
		return $short ? $wp_locale->get_weekday_abbrev( $name ) : $name;
	}

	/**
	 * "09:00" (or "9:30 AM") => minutes after midnight, or null.
	 */
	private function parse_time( $value ) {
		$value = strtolower( trim( (string) $value ) );
		if ( ! preg_match( '/^(\d{1,2})(?::(\d{2}))?\s*(am|pm)?$/', $value, $m ) ) {
			return null;
		}
		$h   = (int) $m[1];
		$min = isset( $m[2] ) && '' !== $m[2] ? (int) $m[2] : 0;
		if ( ! empty( $m[3] ) ) {
			if ( $h < 1 || $h > 12 ) {
				return null;
			}
			$h = ( $h % 12 ) + ( 'pm' === $m[3] ? 12 : 0 );
		}
		if ( $min > 59 || $h > 24 || ( 24 === $h && $min > 0 ) ) {
			return null;
		}
		return $h * 60 + $min;
	}

	/**
	 * Minutes => "6:00 PM" or "18:00".
	 */
	private function format_time( $minutes, $twelve ) {
		global $wp_locale;
		$minutes = ( ( (int) $minutes % 1440 ) + 1440 ) % 1440;
		$h       = intdiv( $minutes, 60 );
		$m       = $minutes % 60;

		if ( ! $twelve ) {
			return sprintf( '%02d:%02d', $h, $m );
		}

		$h12 = ( 0 === $h % 12 ) ? 12 : $h % 12;
		return sprintf( '%d:%02d %s', $h12, $m, $wp_locale->get_meridiem( $h < 12 ? 'AM' : 'PM' ) );
	}

	/**
	 * The opening ranges of one repeater item: array of array( open, close ).
	 * Closing at 00:00 after an opening time means midnight (1440).
	 */
	private function item_ranges( $item ) {
		$status = isset( $item['status'] ) ? $item['status'] : 'open';

		if ( 'closed' === $status ) {
			return array();
		}
		if ( '24h' === $status ) {
			return array( array( 0, 1440 ) );
		}

		$ranges = array();
		$pairs  = array( array( 'open', 'close' ) );
		if ( ! empty( $item['second'] ) && 'yes' === $item['second'] ) {
			$pairs[] = array( 'open2', 'close2' );
		}

		foreach ( $pairs as $pair ) {
			$o = isset( $item[ $pair[0] ] ) ? $this->parse_time( $item[ $pair[0] ] ) : null;
			$c = isset( $item[ $pair[1] ] ) ? $this->parse_time( $item[ $pair[1] ] ) : null;
			if ( null === $o || null === $c || $o === $c ) {
				continue;
			}
			if ( 0 === $c && $o > 0 ) {
				$c = 1440;
			}
			$ranges[] = array( $o, $c );
		}

		return $ranges;
	}

	/**
	 * "09:00 - 18:00" lines for one set of ranges.
	 */
	private function ranges_text( $ranges, $settings ) {
		$twelve = 'no' !== $settings['time_format'];
		$sep    = (string) $settings['time_separator'];
		$out    = array();

		foreach ( $ranges as $r ) {
			$out[] = $this->format_time( $r[0], $twelve ) . $sep . $this->format_time( $r[1], $twelve );
		}

		return $out;
	}

	/**
	 * "Monday - Friday", "Saturday", "Monday, Wednesday" for a list of weekday numbers.
	 */
	private function days_label( $dows, $order, $short, $every_day ) {
		$dows = array_values( array_unique( $dows ) );
		if ( empty( $dows ) ) {
			return '';
		}
		if ( 7 === count( $dows ) ) {
			return $every_day;
		}

		// Walk the week in display order and collect runs of consecutive days.
		$runs = array();
		$cur  = array();
		foreach ( $order as $dow ) {
			if ( in_array( $dow, $dows, true ) ) {
				$cur[] = $dow;
			} elseif ( ! empty( $cur ) ) {
				$runs[] = $cur;
				$cur    = array();
			}
		}
		if ( ! empty( $cur ) ) {
			$runs[] = $cur;
		}

		$parts = array();
		foreach ( $runs as $run ) {
			if ( count( $run ) >= 3 ) {
				$parts[] = $this->weekday_name( $run[0], $short ) . ' – ' . $this->weekday_name( $run[ count( $run ) - 1 ], $short );
			} else {
				foreach ( $run as $dow ) {
					$parts[] = $this->weekday_name( $dow, $short );
				}
			}
		}

		return implode( ', ', $parts );
	}

	private function valid_date( $value ) {
		$value = substr( trim( (string) $value ), 0, 10 );
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
			return '';
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
	}

	/* -----------------------------------------------------------------
	 * Controls
	 * --------------------------------------------------------------- */

	protected function register_controls() {

		$time_picker = array(
			'enableTime' => true,
			'noCalendar' => true,
			'dateFormat' => 'H:i',
			'time_24hr'  => true,
		);

		/* ---------------- Content: Weekly hours ---------------- */
		$this->start_controls_section(
			'section_hours',
			array(
				'label' => __( 'Weekly Hours', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Opening Hours', 'elementor-addon' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Title HTML Tag', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'p'    => 'p',
				),
				'condition' => array( 'title!' => '' ),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'days',
			array(
				'label'       => __( 'Days', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => array(
					'mon' => __( 'Monday', 'elementor-addon' ),
					'tue' => __( 'Tuesday', 'elementor-addon' ),
					'wed' => __( 'Wednesday', 'elementor-addon' ),
					'thu' => __( 'Thursday', 'elementor-addon' ),
					'fri' => __( 'Friday', 'elementor-addon' ),
					'sat' => __( 'Saturday', 'elementor-addon' ),
					'sun' => __( 'Sunday', 'elementor-addon' ),
				),
				'default'     => array( 'mon' ),
			)
		);

		$repeater->add_control(
			'label',
			array(
				'label'       => __( 'Custom Label (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => __( 'Leave empty to build the label from the days, for example "Monday – Friday".', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'status',
			array(
				'label'   => __( 'Status', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'open',
				'options' => array(
					'open'   => __( 'Open (set the hours)', 'elementor-addon' ),
					'24h'    => __( 'Open 24 hours', 'elementor-addon' ),
					'closed' => __( 'Closed', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'open',
			array(
				'label'          => __( 'Opens', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => $time_picker,
				'default'        => '09:00',
				'condition'      => array( 'status' => 'open' ),
			)
		);

		$repeater->add_control(
			'close',
			array(
				'label'          => __( 'Closes', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => $time_picker,
				'default'        => '18:00',
				'description'    => __( 'A closing time earlier than the opening time means the shop closes after midnight (for example 22:00 to 02:00).', 'elementor-addon' ),
				'condition'      => array( 'status' => 'open' ),
			)
		);

		$repeater->add_control(
			'second',
			array(
				'label'        => __( 'Second Shift (after a break)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'status' => 'open' ),
			)
		);

		$repeater->add_control(
			'open2',
			array(
				'label'          => __( 'Opens Again', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => $time_picker,
				'default'        => '14:00',
				'condition'      => array(
					'status' => 'open',
					'second' => 'yes',
				),
			)
		);

		$repeater->add_control(
			'close2',
			array(
				'label'          => __( 'Closes Again', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => $time_picker,
				'default'        => '18:00',
				'condition'      => array(
					'status' => 'open',
					'second' => 'yes',
				),
			)
		);

		$repeater->add_control(
			'note',
			array(
				'label'       => __( 'Note (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => __( 'A small line under the hours, for example "By appointment".', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'hours',
			array(
				'label'       => __( 'Hours', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array(
						'days'   => array( 'mon', 'tue', 'wed', 'thu', 'fri' ),
						'status' => 'open',
						'open'   => '09:00',
						'close'  => '18:00',
					),
					array(
						'days'   => array( 'sat' ),
						'status' => 'open',
						'open'   => '09:00',
						'close'  => '13:00',
					),
					array(
						'days'   => array( 'sun' ),
						'status' => 'closed',
					),
				),
				'title_field' => '{{{ label ? label : ( days && days.length ? days.join( ", " ) : "—" ) }}}',
			)
		);

		$this->add_control(
			'timezone',
			array(
				'label'       => __( 'Timezone', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'site',
				'options'     => array_merge(
					array( 'site' => __( 'Same as the website (Settings > General)', 'elementor-addon' ) ),
					array_combine( timezone_identifiers_list(), timezone_identifiers_list() )
				),
				'description' => __( 'The status is worked out in this timezone, wherever the visitor is.', 'elementor-addon' ),
				'separator'   => 'before',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Special days ---------------- */
		$this->start_controls_section(
			'section_exceptions',
			array(
				'label' => __( 'Special Days', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$ex = new Repeater();

		$ex->add_control(
			'date',
			array(
				'label'          => __( 'Date', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array(
					'enableTime' => false,
					'dateFormat' => 'Y-m-d',
				),
			)
		);

		$ex->add_control(
			'label',
			array(
				'label'       => __( 'Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'Public holiday', 'elementor-addon' ),
			)
		);

		$ex->add_control(
			'status',
			array(
				'label'   => __( 'Status', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'closed',
				'options' => array(
					'closed' => __( 'Closed', 'elementor-addon' ),
					'open'   => __( 'Special hours', 'elementor-addon' ),
					'24h'    => __( 'Open 24 hours', 'elementor-addon' ),
				),
			)
		);

		$ex->add_control(
			'open',
			array(
				'label'          => __( 'Opens', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => $time_picker,
				'default'        => '10:00',
				'condition'      => array( 'status' => 'open' ),
			)
		);

		$ex->add_control(
			'close',
			array(
				'label'          => __( 'Closes', 'elementor-addon' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => $time_picker,
				'default'        => '14:00',
				'condition'      => array( 'status' => 'open' ),
			)
		);

		$this->add_control(
			'exceptions',
			array(
				'label'       => __( 'Special Days', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $ex->get_controls(),
				'default'     => array(),
				'title_field' => '{{{ label ? label : date }}}',
				'description' => __( 'These dates replace the weekly hours. A date that has passed disappears from the list by itself.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_exceptions',
			array(
				'label'        => __( 'Show Upcoming Special Days in the List', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'exceptions_title',
			array(
				'label'     => __( 'Special Days Heading', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Special days', 'elementor-addon' ),
				'condition' => array( 'show_exceptions' => 'yes' ),
			)
		);

		$this->add_control(
			'exceptions_ahead',
			array(
				'label'       => __( 'Show Special Days Up To (days ahead)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 30,
				'min'         => 1,
				'max'         => 365,
				'condition'   => array( 'show_exceptions' => 'yes' ),
				'description' => __( 'Special days still change the open / closed status even when they are not listed yet.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: Status badge ---------------- */
		$this->start_controls_section(
			'section_status',
			array(
				'label' => __( 'Open Now Badge', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_status',
			array(
				'label'        => __( 'Show the Badge', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'text_open',
			array(
				'label'     => __( 'Open Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Open now', 'elementor-addon' ),
				'condition' => array( 'show_status' => 'yes' ),
			)
		);

		$this->add_control(
			'text_soon',
			array(
				'label'     => __( 'Closing Soon Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Closing soon', 'elementor-addon' ),
				'condition' => array( 'show_status' => 'yes' ),
			)
		);

		$this->add_control(
			'soon_minutes',
			array(
				'label'       => __( 'Closing Soon Warning (minutes)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 60,
				'min'         => 0,
				'max'         => 600,
				'description' => __( 'Show "Closing soon" when this many minutes or fewer are left. 0 turns it off.', 'elementor-addon' ),
				'condition'   => array( 'show_status' => 'yes' ),
			)
		);

		$this->add_control(
			'text_closed',
			array(
				'label'     => __( 'Closed Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Closed', 'elementor-addon' ),
				'condition' => array( 'show_status' => 'yes' ),
			)
		);

		$this->add_control(
			'show_detail',
			array(
				'label'        => __( 'Show the Detail Line', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'For example "Closes at 6:00 PM" or "Opens tomorrow at 9:00 AM".', 'elementor-addon' ),
				'condition'    => array( 'show_status' => 'yes' ),
			)
		);

		$detail_texts = array(
			'text_closes'         => array( __( 'Closes Text', 'elementor-addon' ), __( 'Closes at {time}', 'elementor-addon' ) ),
			'text_opens_today'    => array( __( 'Opens Later Today Text', 'elementor-addon' ), __( 'Opens today at {time}', 'elementor-addon' ) ),
			'text_opens_tomorrow' => array( __( 'Opens Tomorrow Text', 'elementor-addon' ), __( 'Opens tomorrow at {time}', 'elementor-addon' ) ),
			'text_opens_day'      => array( __( 'Opens On Another Day Text', 'elementor-addon' ), __( 'Opens {day} at {time}', 'elementor-addon' ) ),
			'text_reason'         => array( __( 'Closed For a Special Day Text', 'elementor-addon' ), __( 'Closed today: {reason}', 'elementor-addon' ) ),
		);

		foreach ( $detail_texts as $id => $info ) {
			$this->add_control(
				$id,
				array(
					'label'       => $info[0],
					'type'        => Controls_Manager::TEXT,
					'default'     => $info[1],
					'label_block' => true,
					'description' => __( 'Use {time}, {day} and {reason} where the value should appear.', 'elementor-addon' ),
					'condition'   => array(
						'show_status' => 'yes',
						'show_detail' => 'yes',
					),
				)
			);
		}

		$this->end_controls_section();

		/* ---------------- Content: Display ---------------- */
		$this->start_controls_section(
			'section_display',
			array(
				'label' => __( 'Display', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'time_format',
			array(
				'label'   => __( 'Time Format', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'yes',
				'options' => array(
					'yes' => __( '12-hour (9:00 AM)', 'elementor-addon' ),
					'no'  => __( '24-hour (09:00)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'time_separator',
			array(
				'label'   => __( 'Between Opening and Closing', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => ' – ',
			)
		);

		$this->add_control(
			'day_format',
			array(
				'label'   => __( 'Day Names', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'full',
				'options' => array(
					'full'  => __( 'Full (Monday)', 'elementor-addon' ),
					'short' => __( 'Short (Mon)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'week_start',
			array(
				'label'       => __( 'Week Starts On', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'mon',
				'options'     => array(
					'mon'  => __( 'Monday', 'elementor-addon' ),
					'sun'  => __( 'Sunday', 'elementor-addon' ),
					'site' => __( 'Same as the website', 'elementor-addon' ),
				),
				'description' => __( 'Only affects how day ranges such as "Monday – Friday" are worked out.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text_every_day',
			array(
				'label'   => __( 'Text For Every Day', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Every day', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text_row_closed',
			array(
				'label'   => __( 'Text For a Closed Day', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Closed', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'text_row_24h',
			array(
				'label'   => __( 'Text For Open 24 Hours', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Open 24 hours', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'highlight_today',
			array(
				'label'        => __( 'Highlight Today', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'leader',
			array(
				'label'        => __( 'Dotted Line Between Day and Time', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'prefix_class' => 'imagint-bh-leader-',
			)
		);

		$this->end_controls_section();

		/* ---------------- Content: SEO ---------------- */
		$this->start_controls_section(
			'section_schema',
			array(
				'label' => __( 'Search Engine Data (SEO)', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'schema',
			array(
				'label'        => __( 'Add Schema.org Opening Hours', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'Adds hidden structured data so search engines can read the hours. Leave it off if an SEO plugin already prints LocalBusiness data for this page, to avoid two copies.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'schema_name',
			array(
				'label'       => __( 'Business Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => get_bloginfo( 'name' ),
				'condition'   => array( 'schema' => 'yes' ),
			)
		);

		$this->add_control(
			'schema_type',
			array(
				'label'       => __( 'Business Type', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'LocalBusiness',
				'description' => __( 'A Schema.org type, for example LocalBusiness, Restaurant, Dentist, MedicalClinic or Store.', 'elementor-addon' ),
				'condition'   => array( 'schema' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Title ---------------- */
		$this->start_controls_section(
			'style_title',
			array(
				'label'     => __( 'Title', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'title!' => '' ),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bh__title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .imagint-bh__title',
			)
		);

		$this->add_responsive_control(
			'title_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .imagint-bh__title' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Badge ---------------- */
		$this->start_controls_section(
			'style_badge',
			array(
				'label'     => __( 'Open Now Badge', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_status' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'badge_typography',
				'selector' => '{{WRAPPER}} .imagint-bh__badge',
			)
		);

		$this->add_responsive_control(
			'status_align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-h-align-left' ),
					'center'     => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-h-align-center' ),
					'flex-end'   => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-h-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .imagint-bh__status' => 'justify-content: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'badge_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-bh__badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'badge_radius',
			array(
				'label'      => __( 'Corner Radius', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-bh__badge' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'hide_dot',
			array(
				'label'        => __( 'Hide the Status Dot', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'hide-dot',
				'prefix_class' => 'imagint-bh-',
			)
		);

		$this->add_control(
			'pulse',
			array(
				'label'        => __( 'Pulsing Dot When Open', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'prefix_class' => 'imagint-bh-pulse-',
				'condition'    => array( 'hide_dot' => '' ),
			)
		);

		$states = array(
			'open'   => __( 'Open', 'elementor-addon' ),
			'soon'   => __( 'Closing Soon', 'elementor-addon' ),
			'closed' => __( 'Closed', 'elementor-addon' ),
		);

		foreach ( $states as $key => $label ) {
			$this->add_control(
				'badge_' . $key . '_heading',
				array(
					'label'     => $label,
					'type'      => Controls_Manager::HEADING,
					'separator' => 'before',
				)
			);

			$this->add_control(
				'badge_' . $key . '_color',
				array(
					'label'     => __( 'Text Color', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-bh__status[data-state="' . $key . '"] .imagint-bh__badge' => 'color: {{VALUE}};' ),
				)
			);

			$this->add_control(
				'badge_' . $key . '_bg',
				array(
					'label'     => __( 'Background', 'elementor-addon' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .imagint-bh__status[data-state="' . $key . '"] .imagint-bh__badge' => 'background-color: {{VALUE}};' ),
				)
			);
		}

		$this->end_controls_section();

		/* ---------------- Style: Detail line ---------------- */
		$this->start_controls_section(
			'style_detail',
			array(
				'label'     => __( 'Detail Line', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'show_status' => 'yes',
					'show_detail' => 'yes',
				),
			)
		);

		$this->add_control(
			'detail_color',
			array(
				'label'     => __( 'Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bh__detail' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'detail_typography',
				'selector' => '{{WRAPPER}} .imagint-bh__detail',
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Rows ---------------- */
		$this->start_controls_section(
			'style_rows',
			array(
				'label' => __( 'Rows', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'day_color',
			array(
				'label'     => __( 'Day Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bh__day' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'day_typography',
				'label'    => __( 'Day Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-bh__day',
			)
		);

		$this->add_control(
			'time_color',
			array(
				'label'     => __( 'Time Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .imagint-bh__time' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'time_typography',
				'label'    => __( 'Time Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-bh__time',
			)
		);

		$this->add_control(
			'note_color',
			array(
				'label'     => __( 'Note Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bh__note' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'row_spacing',
			array(
				'label'      => __( 'Row Spacing', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'separator'  => 'before',
				'selectors'  => array( '{{WRAPPER}} .imagint-bh__row' => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'divider_color',
			array(
				'label'     => __( 'Divider Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bh__row' => 'border-bottom-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'divider_width',
			array(
				'label'      => __( 'Divider Thickness', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 8 ) ),
				'selectors'  => array( '{{WRAPPER}} .imagint-bh__row' => 'border-bottom-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'today_heading',
			array(
				'label'     => __( 'Today', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'highlight_today' => 'yes' ),
			)
		);

		$this->add_control(
			'today_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'highlight_today' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .imagint-bh__row.is-today .imagint-bh__day, {{WRAPPER}} .imagint-bh__row.is-today .imagint-bh__time' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'today_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'highlight_today' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .imagint-bh__row.is-today' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'today_weight',
			array(
				'label'     => __( 'Font Weight', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''    => __( 'Default (semi-bold)', 'elementor-addon' ),
					'400' => __( 'Normal', 'elementor-addon' ),
					'600' => __( 'Semi-bold', 'elementor-addon' ),
					'700' => __( 'Bold', 'elementor-addon' ),
				),
				'condition' => array( 'highlight_today' => 'yes' ),
				'selectors' => array( '{{WRAPPER}} .imagint-bh__row.is-today' => 'font-weight: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'today_padding',
			array(
				'label'      => __( 'Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'condition'  => array( 'highlight_today' => 'yes' ),
				'selectors'  => array( '{{WRAPPER}} .imagint-bh__row.is-today' => 'padding-left: {{LEFT}}{{UNIT}}; padding-right: {{RIGHT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Style: Special days ---------------- */
		$this->start_controls_section(
			'style_exceptions',
			array(
				'label'     => __( 'Special Days', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_exceptions' => 'yes' ),
			)
		);

		$this->add_control(
			'exceptions_title_color',
			array(
				'label'     => __( 'Heading Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bh__exceptions-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'exceptions_title_typography',
				'label'    => __( 'Heading Typography', 'elementor-addon' ),
				'selector' => '{{WRAPPER}} .imagint-bh__exceptions-title',
			)
		);

		$this->add_control(
			'exceptions_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .imagint-bh__exceptions .imagint-bh__row' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/* -----------------------------------------------------------------
	 * Render
	 * --------------------------------------------------------------- */

	protected function render() {
		$settings = $this->get_settings_for_display();
		$numbers  = $this->day_numbers();
		$short    = 'short' === $settings['day_format'];
		$twelve   = 'no' !== $settings['time_format'];

		// Week order used to find "Monday – Friday" style runs.
		$start = $settings['week_start'];
		if ( 'site' === $start ) {
			$start = 0 === (int) get_option( 'start_of_week', 1 ) ? 'sun' : 'mon';
		}
		$order = 'sun' === $start ? array( 0, 1, 2, 3, 4, 5, 6 ) : array( 1, 2, 3, 4, 5, 6, 0 );

		// Rows and the weekly schedule (a later row wins when a day is listed twice).
		$week = array();
		$rows = array();
		$hours = is_array( $settings['hours'] ) ? $settings['hours'] : array();

		foreach ( $hours as $item ) {
			$keys = isset( $item['days'] ) && is_array( $item['days'] ) ? $item['days'] : array();
			$dows = array();
			foreach ( $keys as $key ) {
				if ( isset( $numbers[ $key ] ) ) {
					$dows[] = $numbers[ $key ];
				}
			}
			if ( empty( $dows ) ) {
				continue;
			}

			$ranges = $this->item_ranges( $item );
			foreach ( $dows as $dow ) {
				$week[ $dow ] = $ranges;
			}

			$label = ! empty( $item['label'] ) ? $item['label'] : $this->days_label( $dows, $order, $short, $settings['text_every_day'] );

			if ( isset( $item['status'] ) && '24h' === $item['status'] ) {
				$lines = array( $settings['text_row_24h'] );
			} elseif ( empty( $ranges ) ) {
				$lines = array( $settings['text_row_closed'] );
			} else {
				$lines = $this->ranges_text( $ranges, $settings );
			}

			$rows[] = array(
				'dows'  => $dows,
				'label' => $label,
				'lines' => $lines,
				'note'  => isset( $item['note'] ) ? $item['note'] : '',
			);
		}

		// Special days.
		$exc      = array();
		$exc_rows = array();
		$list     = is_array( $settings['exceptions'] ) ? $settings['exceptions'] : array();

		foreach ( $list as $item ) {
			$ymd = $this->valid_date( isset( $item['date'] ) ? $item['date'] : '' );
			if ( '' === $ymd ) {
				continue;
			}
			$ranges = $this->item_ranges( $item );
			$label  = isset( $item['label'] ) ? trim( $item['label'] ) : '';

			$exc[ $ymd ] = array(
				'ranges' => $ranges,
				'label'  => $label,
			);

			if ( isset( $item['status'] ) && '24h' === $item['status'] ) {
				$lines = array( $settings['text_row_24h'] );
			} elseif ( empty( $ranges ) ) {
				$lines = array( $settings['text_row_closed'] );
			} else {
				$lines = $this->ranges_text( $ranges, $settings );
			}

			$exc_rows[] = array(
				'ymd'   => $ymd,
				'label' => $label,
				'lines' => $lines,
			);
		}
		usort(
			$exc_rows,
			function ( $a, $b ) {
				return strcmp( $a['ymd'], $b['ymd'] );
			}
		);

		// Timezone: a name if there is one, otherwise the website's fixed offset.
		$tz     = '';
		$offset = 0;
		if ( 'site' === $settings['timezone'] ) {
			$tz_name = get_option( 'timezone_string' );
			if ( $tz_name ) {
				$tz = $tz_name;
			} else {
				$offset = (int) round( ( (float) get_option( 'gmt_offset' ) ) * 60 );
			}
		} else {
			$tz = $settings['timezone'];
		}

		$t = function ( $key, $default ) use ( $settings ) {
			return isset( $settings[ $key ] ) && '' !== $settings[ $key ] ? $settings[ $key ] : $default;
		};

		global $wp_locale;
		$days_names = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$days_names[] = $wp_locale->get_weekday( $i );
		}

		$week_json = array();
		foreach ( $week as $dow => $ranges ) {
			$week_json[ $dow ] = $ranges;
		}

		$config = array(
			'tz'      => $tz,
			'offset'  => $offset,
			'week'    => (object) $week_json,
			'exc'     => (object) $exc,
			'soonMin' => max( 0, (int) $settings['soon_minutes'] ),
			'fmt12'   => $twelve,
			'excDays' => max( 1, (int) $settings['exceptions_ahead'] ),
			'days'    => $days_names,
			'txt'     => array(
				'open'          => $t( 'text_open', __( 'Open now', 'elementor-addon' ) ),
				'soon'          => $t( 'text_soon', __( 'Closing soon', 'elementor-addon' ) ),
				'closed'        => $t( 'text_closed', __( 'Closed', 'elementor-addon' ) ),
				'am'            => $wp_locale->get_meridiem( 'AM' ),
				'pm'            => $wp_locale->get_meridiem( 'PM' ),
				'closes'        => $t( 'text_closes', __( 'Closes at {time}', 'elementor-addon' ) ),
				'opensToday'    => $t( 'text_opens_today', __( 'Opens today at {time}', 'elementor-addon' ) ),
				'opensTomorrow' => $t( 'text_opens_tomorrow', __( 'Opens tomorrow at {time}', 'elementor-addon' ) ),
				'opensDay'      => $t( 'text_opens_day', __( 'Opens {day} at {time}', 'elementor-addon' ) ),
				'reason'        => $t( 'text_reason', __( 'Closed today: {reason}', 'elementor-addon' ) ),
			),
		);

		$show_status = 'yes' === $settings['show_status'];
		$show_detail = 'yes' === $settings['show_detail'];
		$today_on     = 'yes' === $settings['highlight_today'];
		$title_tag    = in_array( $settings['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $settings['title_tag'] : 'h3';
		?>
		<div class="imagint-bh"
			data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
			<?php echo $today_on ? '' : 'data-no-today="1"'; ?>>

			<?php if ( '' !== $settings['title'] ) : ?>
				<<?php echo esc_attr( $title_tag ); ?> class="imagint-bh__title"><?php echo esc_html( $settings['title'] ); ?></<?php echo esc_attr( $title_tag ); ?>>
			<?php endif; ?>

			<?php if ( $show_status ) : ?>
				<div class="imagint-bh__status" role="status" aria-live="polite" data-state="closed" hidden>
					<span class="imagint-bh__badge"><span class="imagint-bh__dot" aria-hidden="true"></span><span class="imagint-bh__badge-text"></span></span>
					<?php if ( $show_detail ) : ?>
						<span class="imagint-bh__detail" hidden></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<ul class="imagint-bh__list">
				<?php foreach ( $rows as $row ) : ?>
					<li class="imagint-bh__row" data-days="<?php echo esc_attr( implode( ',', $row['dows'] ) ); ?>">
						<span class="imagint-bh__day"><?php echo esc_html( $row['label'] ); ?></span>
						<span class="imagint-bh__leader" aria-hidden="true"></span>
						<span class="imagint-bh__time">
							<?php foreach ( $row['lines'] as $line ) : ?>
								<span class="imagint-bh__range"><?php echo esc_html( $line ); ?></span>
							<?php endforeach; ?>
							<?php if ( '' !== $row['note'] ) : ?>
								<small class="imagint-bh__note"><?php echo esc_html( $row['note'] ); ?></small>
							<?php endif; ?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( 'yes' === $settings['show_exceptions'] && ! empty( $exc_rows ) ) : ?>
				<div class="imagint-bh__exceptions" hidden>
					<?php if ( '' !== $settings['exceptions_title'] ) : ?>
						<h4 class="imagint-bh__exceptions-title"><?php echo esc_html( $settings['exceptions_title'] ); ?></h4>
					<?php endif; ?>
					<ul class="imagint-bh__list">
						<?php foreach ( $exc_rows as $row ) : ?>
							<?php
							$date_text = date_i18n( get_option( 'date_format' ), strtotime( $row['ymd'] . ' 12:00:00 UTC' ), true );
							$label     = '' !== $row['label'] ? $row['label'] . ' (' . $date_text . ')' : $date_text;
							?>
							<li class="imagint-bh__row" data-date="<?php echo esc_attr( $row['ymd'] ); ?>" hidden>
								<span class="imagint-bh__day"><?php echo esc_html( $label ); ?></span>
								<span class="imagint-bh__leader" aria-hidden="true"></span>
								<span class="imagint-bh__time">
									<?php foreach ( $row['lines'] as $line ) : ?>
										<span class="imagint-bh__range"><?php echo esc_html( $line ); ?></span>
									<?php endforeach; ?>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<?php

		if ( 'yes' === $settings['schema'] && ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$this->render_schema( $settings, $week, $exc );
		}
	}

	/**
	 * Schema.org LocalBusiness opening hours (JSON-LD).
	 *
	 * @param array $settings Widget settings.
	 * @param array $week     Weekday number => ranges.
	 * @param array $exc      Date => array( ranges, label ).
	 */
	private function render_schema( $settings, $week, $exc ) {
		$names = array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );
		$hm    = function ( $minutes ) {
			$minutes = min( 1439, max( 0, (int) $minutes ) );
			return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
		};

		// Group the days that share the same hours into one entry.
		$groups = array();
		foreach ( $week as $dow => $ranges ) {
			foreach ( $ranges as $r ) {
				$key = $r[0] . '-' . $r[1];
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = array( 'range' => $r, 'days' => array() );
				}
				$groups[ $key ]['days'][] = $names[ $dow ];
			}
		}

		$specs = array();
		foreach ( $groups as $group ) {
			$specs[] = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => $group['days'],
				'opens'     => $hm( $group['range'][0] ),
				'closes'    => $hm( $group['range'][1] ),
			);
		}

		foreach ( $exc as $ymd => $info ) {
			if ( empty( $info['ranges'] ) ) {
				$specs[] = array(
					'@type'        => 'OpeningHoursSpecification',
					'validFrom'    => $ymd,
					'validThrough' => $ymd,
					'opens'        => '00:00',
					'closes'       => '00:00',
				);
				continue;
			}
			foreach ( $info['ranges'] as $r ) {
				$specs[] = array(
					'@type'        => 'OpeningHoursSpecification',
					'validFrom'    => $ymd,
					'validThrough' => $ymd,
					'opens'        => $hm( $r[0] ),
					'closes'       => $hm( $r[1] ),
				);
			}
		}

		if ( empty( $specs ) ) {
			return;
		}

		$type = preg_replace( '/[^A-Za-z]/', '', (string) $settings['schema_type'] );
		$name = '' !== trim( (string) $settings['schema_name'] ) ? $settings['schema_name'] : get_bloginfo( 'name' );

		$data = array(
			'@context'                => 'https://schema.org',
			'@type'                   => '' !== $type ? $type : 'LocalBusiness',
			'name'                    => $name,
			'openingHoursSpecification' => $specs,
		);

		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
