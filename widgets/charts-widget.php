<?php
/**
 * Charts Widget
 *
 * Bar, horizontal bar, line, area, pie, doughnut, radar and polar charts drawn with Chart.js
 * (bundled with the plugin, so nothing loads from another site). The numbers come from a table pasted
 * into the widget (straight from Excel / Google Sheets), from a Google Sheet or CSV link, or from a
 * list of series typed one by one. Every chart also carries a hidden data table, so screen readers get
 * the real values.
 *
 * The chart is created when it scrolls into view, so it animates as the visitor reaches it and
 * a page with many charts stays fast.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Elementor_Data_Table_Widget' ) ) {
	require_once __DIR__ . '/data-table-widget.php'; // Only its CSV helpers are used; the widget itself is not registered here.
}

class Elementor_Charts_Widget extends Imagint_Base_Widget {

	const DEFAULT_PALETTE = '#6366f1, #22c55e, #f59e0b, #ef4444, #06b6d4, #a855f7, #ec4899, #84cc16';

	public function get_name() {
		return 'imagint_chart';
	}

	public function get_title() {
		return __( 'Chart', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-chart';
	}

	public function get_keywords() {
		return array( 'chart', 'graph', 'bar', 'line', 'pie', 'doughnut', 'donut', 'radar', 'data', 'statistics', 'area' );
	}

	public function get_script_depends(): array {
		return array( 'charts-script' );
	}

	public function get_style_depends(): array {
		return array( 'charts-style' );
	}

	protected function register_controls() {

		/* ---------------- Data ---------------- */
		$this->start_controls_section(
			'section_data',
			array(
				'label' => __( 'Data', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'chart_type',
			array(
				'label'   => __( 'Chart Type', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bar',
				'options' => array(
					'bar'      => __( 'Bar (vertical)', 'elementor-addon' ),
					'hbar'     => __( 'Bar (horizontal)', 'elementor-addon' ),
					'line'     => __( 'Line', 'elementor-addon' ),
					'area'     => __( 'Area', 'elementor-addon' ),
					'pie'      => __( 'Pie', 'elementor-addon' ),
					'doughnut' => __( 'Doughnut', 'elementor-addon' ),
					'radar'    => __( 'Radar', 'elementor-addon' ),
					'polar'    => __( 'Polar area', 'elementor-addon' ),
				),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Monthly sales', 'elementor-addon' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Title HTML Tag', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'div' => 'div',
					'p'   => 'p',
				),
				'condition' => array( 'title!' => '' ),
			)
		);
		$this->add_control(
			'description',
			array(
				'label'       => __( 'Short Description', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Sales per month, in thousands', 'elementor-addon' ),
				'description' => __( 'Shown under the title and read by screen readers.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'data_source',
			array(
				'label'     => __( 'Add Data By', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'table',
				'options'   => array(
					'table'  => __( 'Pasting a table (from Excel / Google Sheets)', 'elementor-addon' ),
					'url'    => __( 'A Google Sheet or CSV link', 'elementor-addon' ),
					'manual' => __( 'Typing labels and series one by one', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'table_data',
			array(
				'label'       => __( 'Table', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 10,
				'default'     => "Month,This year,Last year\nJan,12,8\nFeb,19,13\nMar,14,11\nApr,25,17\nMay,22,18\nJun,30,21",
				'description' => __( 'The first row holds the series names, the first column holds the labels, and the rest are the numbers. Select the cells in Excel or Google Sheets, copy, and paste here. Typing works too: one row per line, values separated by commas. Money signs, % and thousands commas are ignored; an empty cell leaves a gap.', 'elementor-addon' ),
				'condition'   => array( 'data_source' => 'table' ),
			)
		);
		$this->add_control(
			'csv_url',
			array(
				'label'       => __( 'Sheet or File Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://docs.google.com/spreadsheets/d/...',
				'description' => __( 'A Google Sheet link (shared as "anyone with the link can view" or published to the web), a CSV file from the Media Library, or a CSV link (https). Laid out like the table above: series names in the first row, labels in the first column.', 'elementor-addon' ),
				'condition'   => array( 'data_source' => 'url' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'cache_minutes',
			array(
				'label'     => __( 'Refresh Sheet Data Every (minutes)', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'default'   => 60,
				'condition' => array( 'data_source' => 'url' ),
			)
		);
		$this->add_control(
			'table_flip',
			array(
				'label'        => __( 'Series Are in Rows', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-addon' ),
				'label_off'    => __( 'No', 'elementor-addon' ),
				'return_value' => 'yes',
				'description'  => __( 'Turn on when your table has the labels across the top and one series per row (the table is turned on its side).', 'elementor-addon' ),
				'condition'    => array( 'data_source' => array( 'table', 'url' ) ),
			)
		);

		$this->add_control(
			'labels',
			array(
				'label'       => __( 'Labels (separated by commas)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 3,
				'default'     => 'Jan, Feb, Mar, Apr, May, Jun',
				'description' => __( 'The names along the bottom of a bar or line chart, or the name of each slice of a pie.', 'elementor-addon' ),
				'condition'   => array( 'data_source' => 'manual' ),
			)
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'label',
			array(
				'label'   => __( 'Series Name', 'elementor-addon' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Series', 'elementor-addon' ),
			)
		);
		$repeater->add_control(
			'data',
			array(
				'label'       => __( 'Numbers (separated by commas)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'default'     => '12, 19, 14, 25, 22, 30',
				'description' => __( 'One number for each label, in the same order. Leave a spot empty for a gap.', 'elementor-addon' ),
			)
		);
		$repeater->add_control(
			'color',
			array(
				'label'       => __( 'Color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Leave empty to use the Colors list below.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'datasets',
			array(
				'label'       => __( 'Series', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ label }}}',
				'condition'   => array( 'data_source' => 'manual' ),
				'default'     => array(
					array(
						'label' => __( 'This year', 'elementor-addon' ),
						'data'  => '12, 19, 14, 25, 22, 30',
					),
					array(
						'label' => __( 'Last year', 'elementor-addon' ),
						'data'  => '8, 13, 11, 17, 18, 21',
					),
				),
			)
		);
		$colors = new Repeater();
		$colors->add_control(
			'color',
			array(
				'label'   => __( 'Color', 'elementor-addon' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#6366f1',
			)
		);
		$default_colors = array();
		foreach ( array_map( 'trim', explode( ',', self::DEFAULT_PALETTE ) ) as $hex ) {
			$default_colors[] = array( 'color' => $hex );
		}
		$this->add_control(
			'colors',
			array(
				'label'       => __( 'Colors', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $colors->get_controls(),
				'default'     => $default_colors,
				'title_field' => '<span style="display:inline-block;width:16px;height:16px;border-radius:50%;vertical-align:middle;margin-right:8px;box-shadow:inset 0 0 0 1px rgba(128,128,128,.4);background:{{ color }}"></span>' . esc_html__( 'Color', 'elementor-addon' ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'colors_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Pick any color, or a Global Color. The 1st color goes to the 1st series (the first column of your table), the 2nd color to the 2nd series, and so on. Pie, doughnut and polar charts use one color per label, in the same order. Add more colors if you have more series or labels; they repeat when they run out.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();

		/* ---------------- Options ---------------- */
		$this->start_controls_section(
			'section_options',
			array(
				'label' => __( 'Chart Options', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'show_legend',
			array(
				'label'        => __( 'Legend', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'legend_position',
			array(
				'label'     => __( 'Legend Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'bottom',
				'options'   => array(
					'top'    => __( 'Top', 'elementor-addon' ),
					'bottom' => __( 'Bottom', 'elementor-addon' ),
					'left'   => __( 'Left', 'elementor-addon' ),
					'right'  => __( 'Right', 'elementor-addon' ),
				),
				'condition' => array( 'show_legend' => 'yes' ),
			)
		);
		$this->add_control(
			'show_grid',
			array(
				'label'        => __( 'Grid Lines', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'chart_type!' => array( 'pie', 'doughnut' ) ),
			)
		);
		$this->add_control(
			'begin_at_zero',
			array(
				'label'        => __( 'Start the Number Scale at 0', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'chart_type!' => array( 'pie', 'doughnut' ) ),
			)
		);
		$this->add_control(
			'stacked',
			array(
				'label'        => __( 'Stack the Series', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'chart_type' => array( 'bar', 'hbar', 'line', 'area' ) ),
			)
		);
		$this->add_control(
			'smooth',
			array(
				'label'        => __( 'Smooth Curves', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'chart_type' => array( 'line', 'area', 'radar' ) ),
			)
		);
		$this->add_control(
			'show_points',
			array(
				'label'        => __( 'Show Points', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'chart_type' => array( 'line', 'area', 'radar' ) ),
			)
		);
		$this->add_control(
			'fill_opacity',
			array(
				'label'     => __( 'Area Opacity', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.05, 'max' => 1, 'step' => 0.05 ) ),
				'default'   => array( 'size' => 0.25 ),
				'condition' => array( 'chart_type' => array( 'area', 'radar' ) ),
			)
		);
		$this->add_control(
			'bar_radius',
			array(
				'label'     => __( 'Bar Corner Radius (px)', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 30,
				'default'   => 6,
				'condition' => array( 'chart_type' => array( 'bar', 'hbar' ) ),
			)
		);
		$this->add_control(
			'cutout',
			array(
				'label'     => __( 'Doughnut Hole Size (%)', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 20, 'max' => 90 ) ),
				'default'   => array( 'size' => 62 ),
				'condition' => array( 'chart_type' => 'doughnut' ),
			)
		);
		$this->add_control(
			'x_title',
			array(
				'label'       => __( 'Bottom Axis Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'separator'   => 'before',
				'condition'   => array( 'chart_type' => array( 'bar', 'line', 'area' ) ),
			)
		);
		$this->add_control(
			'y_title',
			array(
				'label'     => __( 'Side Axis Title', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'chart_type' => array( 'bar', 'line', 'area' ) ),
			)
		);
		$this->add_control(
			'prefix',
			array(
				'label'       => __( 'Before Each Number', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'RM ',
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'suffix',
			array(
				'label'       => __( 'After Each Number', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '%',
			)
		);
		$this->add_control(
			'animate',
			array(
				'label'        => __( 'Animate When Scrolled Into View', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Chart Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 160, 'max' => 900 ),
					'vh' => array( 'min' => 20, 'max' => 100 ),
				),
				'default'    => array( 'size' => 360, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .ich-canvas-box' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'style_box',
			array(
				'label' => __( 'Box', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_box_style( 'box', '{{WRAPPER}} .ich-wrap' );
		$this->end_controls_section();

		$this->start_controls_section(
			'style_text',
			array(
				'label' => __( 'Text & Lines', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'       => __( 'Chart Text Color', 'elementor-addon' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Axis numbers, labels and legend. Empty = same as the page text.', 'elementor-addon' ),
				'selectors'   => array( '{{WRAPPER}} .ich-wrap' => '--ich-text: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'grid_color',
			array(
				'label'     => __( 'Grid Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ich-wrap' => '--ich-grid: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'font_size',
			array(
				'label'   => __( 'Chart Text Size (px)', 'elementor-addon' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 9,
				'max'     => 24,
				'default' => 13,
			)
		);
		$this->add_text_style( 'title', __( 'Title', 'elementor-addon' ), '{{WRAPPER}} .ich-title' );
		$this->add_text_style( 'desc', __( 'Description', 'elementor-addon' ), '{{WRAPPER}} .ich-desc' );
		$this->end_controls_section();
	}

	/**
	 * A colour value that is safe to hand to the browser: hex, rgb(a), hsl(a), a CSS variable or
	 * a plain colour name. Anything else becomes ''.
	 */
	public static function clean_color( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( preg_match( '/^(#[0-9a-f]{3,8}|(?:rgb|hsl)a?\(\s*[\d.\s,%\/deg]+\)|var\(\s*--[a-z0-9_\-]+\s*(?:,\s*[#a-z0-9(),.\s%]+)?\)|[a-z]{3,24})$/i', $value ) ) {
			return $value;
		}
		return '';
	}

	/**
	 * "12, 19; 14" to array( 12.0, 19.0, 14.0 ), with null where a spot is empty or not a number.
	 */
	public static function parse_numbers( $text, $length ) {
		$out   = array();
		$parts = preg_split( '/[,;]|\r\n|\r|\n/', (string) $text );
		foreach ( $parts as $part ) {
			$part = trim( str_replace( ' ', '', $part ) );
			$out[] = ( '' !== $part && is_numeric( $part ) ) ? (float) $part : null;
		}
		// A trailing comma should not create an extra empty value.
		while ( count( $out ) > $length && null === end( $out ) ) {
			array_pop( $out );
		}
		$out = array_slice( $out, 0, $length );
		return array_pad( $out, $length, null );
	}

	/**
	 * Where the data comes from. Charts saved before the table input existed carry typed labels or
	 * series and no data source, so they keep using those; everything else follows the control.
	 */
	protected function data_source( $settings ) {
		$raw = $this->get_data( 'settings' );
		if ( is_array( $raw ) && ! isset( $raw['data_source'] ) && ( isset( $raw['labels'] ) || isset( $raw['datasets'] ) ) ) {
			return 'manual';
		}
		$source = isset( $settings['data_source'] ) ? $settings['data_source'] : 'table';
		return in_array( $source, array( 'table', 'url', 'manual' ), true ) ? $source : 'table';
	}

	/**
	 * One spreadsheet cell to a number: "RM 1,200", "45%", "49,90" and "12.5" all work; anything else
	 * (empty, text) gives null, which the chart draws as a gap.
	 */
	public static function parse_number( $cell ) {
		$cell = trim( str_replace( array( "\xC2\xA0", ' ' ), '', (string) $cell ) );
		$cell = preg_replace( '/^([+\-]?)(RM|MYR|USD|SGD|[$€£¥])/iu', '$1', $cell );
		$cell = preg_replace( '/%$/', '', $cell );
		if ( '' === $cell ) {
			return null;
		}
		if ( preg_match( '/^[+\-]?\d{1,3}(,\d{3})+(\.\d+)?$/', $cell ) ) {
			$cell = str_replace( ',', '', $cell ); // Thousands separators.
		} elseif ( preg_match( '/^[+\-]?\d+,\d{1,2}$/', $cell ) ) {
			$cell = str_replace( ',', '.', $cell ); // Decimal comma.
		}
		return is_numeric( $cell ) ? (float) $cell : null;
	}

	/**
	 * Rows of a pasted table to chart data. The first row holds the series names and the first column
	 * the labels. When the first row is numbers (no header), the series are named "Series 1", "Series 2"...
	 *
	 * @param array[] $rows Rows of cells, all the same length.
	 * @param bool    $flip Turn the table on its side first (series in rows).
	 * @return array { labels: string[], series: array{label: string, data: (float|null)[]}[] }
	 */
	public static function parse_table( array $rows, $flip = false ) {
		$out = array(
			'labels' => array(),
			'series' => array(),
		);
		$rows = array_values( array_filter( $rows, 'is_array' ) );
		if ( ! $rows ) {
			return $out;
		}

		if ( $flip ) {
			$width   = 0;
			foreach ( $rows as $row ) {
				$width = max( $width, count( $row ) );
			}
			$turned = array();
			for ( $c = 0; $c < $width; $c++ ) {
				$line = array();
				foreach ( $rows as $row ) {
					$line[] = isset( $row[ $c ] ) ? $row[ $c ] : '';
				}
				$turned[] = $line;
			}
			$rows = $turned;
		}

		$columns = count( $rows[0] );
		if ( $columns < 2 ) {
			return $out;
		}

		// A first row of numbers is data, not names.
		$header     = $rows[0];
		$has_header = false;
		for ( $c = 1; $c < $columns; $c++ ) {
			if ( '' !== trim( (string) $header[ $c ] ) && null === self::parse_number( $header[ $c ] ) ) {
				$has_header = true;
				break;
			}
		}
		$body = $has_header ? array_slice( $rows, 1 ) : $rows;

		// Rows with nothing in them add no label.
		$body = array_values(
			array_filter(
				$body,
				function ( $row ) {
					return '' !== trim( implode( '', array_map( 'strval', $row ) ) );
				}
			)
		);
		$body = array_slice( $body, 0, 500 );
		if ( ! $body ) {
			return $out;
		}

		foreach ( $body as $row ) {
			$out['labels'][] = trim( (string) $row[0] );
		}
		for ( $c = 1; $c < min( $columns, 13 ); $c++ ) {
			$name = $has_header ? trim( (string) $header[ $c ] ) : '';
			if ( '' === $name ) {
				/* translators: %d: series number */
				$name = sprintf( __( 'Series %d', 'elementor-addon' ), $c );
			}
			$data = array();
			foreach ( $body as $row ) {
				$data[] = self::parse_number( isset( $row[ $c ] ) ? $row[ $c ] : '' );
			}
			$out['series'][] = array(
				'label' => $name,
				'data'  => $data,
			);
		}
		return $out;
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$source = $this->data_source( $s );

		if ( 'manual' === $source ) {
			$labels = array_values( array_filter( array_map( 'trim', explode( ',', (string) $s['labels'] ) ), 'strlen' ) );
			if ( ! $labels ) {
				return;
			}
			$count = count( $labels );

			$datasets = array();
			if ( ! empty( $s['datasets'] ) && is_array( $s['datasets'] ) ) {
				foreach ( $s['datasets'] as $set ) {
					$datasets[] = array(
						'label' => isset( $set['label'] ) ? (string) $set['label'] : '',
						'data'  => self::parse_numbers( isset( $set['data'] ) ? $set['data'] : '', $count ),
						'color' => self::clean_color( isset( $set['color'] ) ? $set['color'] : '' ),
					);
				}
			}
		} else {
			$text = '';
			if ( 'url' === $source ) {
				$link = isset( $s['csv_url']['url'] ) ? $s['csv_url']['url'] : '';
				$text = Elementor_Data_Table_Widget::load_remote_csv( $link, isset( $s['cache_minutes'] ) ? (int) $s['cache_minutes'] : 60 );
				if ( '' === trim( $text ) ) {
					if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
						echo '<p class="ich-notice">' . esc_html__( 'The chart data could not be loaded. Check that the link works and that the sheet is shared as "anyone with the link can view" or published to the web.', 'elementor-addon' ) . '</p>';
					}
					return;
				}
			} else {
				$text = isset( $s['table_data'] ) ? (string) $s['table_data'] : '';
			}
			$parsed   = self::parse_table( Elementor_Data_Table_Widget::parse_csv( $text, 'auto' ), 'yes' === ( isset( $s['table_flip'] ) ? $s['table_flip'] : '' ) );
			$labels   = $parsed['labels'];
			$datasets = array();
			foreach ( $parsed['series'] as $series ) {
				$series['color'] = '';
				$datasets[]      = $series;
			}
		}
		if ( ! $labels || ! $datasets ) {
			if ( 'manual' !== $source && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="ich-notice">' . esc_html__( 'Add a table with the series names in the first row and the labels in the first column.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$palette = array();
		$raw     = $this->get_data( 'settings' );
		if ( is_array( $raw ) && isset( $raw['palette'] ) && ! isset( $raw['colors'] ) ) {
			// A chart saved before the color pickers existed: its typed hex list still applies.
			foreach ( explode( ',', (string) $raw['palette'] ) as $c ) {
				$c = self::clean_color( $c );
				if ( '' !== $c ) {
					$palette[] = $c;
				}
			}
		} elseif ( ! empty( $s['colors'] ) && is_array( $s['colors'] ) ) {
			foreach ( $s['colors'] as $item ) {
				$c = self::clean_color( isset( $item['color'] ) ? $item['color'] : '' );
				if ( '' !== $c ) {
					$palette[] = $c;
				}
			}
		}
		if ( ! $palette ) {
			$palette = array_map( 'trim', explode( ',', self::DEFAULT_PALETTE ) );
		}

		$types = array( 'bar', 'hbar', 'line', 'area', 'pie', 'doughnut', 'radar', 'polar' );
		$type  = in_array( $s['chart_type'], $types, true ) ? $s['chart_type'] : 'bar';
		if ( in_array( $type, array( 'pie', 'doughnut', 'polar' ), true ) ) {
			$datasets = array( $datasets[0] );
		}

		$config = array(
			'type'     => $type,
			'labels'   => $labels,
			'datasets' => $datasets,
			'palette'  => $palette,
			'opts'     => array(
				'legend'      => 'yes' === $s['show_legend'],
				'legendPos'   => in_array( $s['legend_position'], array( 'top', 'bottom', 'left', 'right' ), true ) ? $s['legend_position'] : 'bottom',
				'grid'        => 'yes' === $s['show_grid'],
				'zero'        => 'yes' === $s['begin_at_zero'],
				'stacked'     => 'yes' === $s['stacked'],
				'smooth'      => 'yes' === $s['smooth'],
				'points'      => 'yes' === $s['show_points'],
				'fillOpacity' => isset( $s['fill_opacity']['size'] ) ? (float) $s['fill_opacity']['size'] : 0.25,
				'radius'      => max( 0, (int) $s['bar_radius'] ),
				'cutout'      => isset( $s['cutout']['size'] ) ? (int) $s['cutout']['size'] : 62,
				'xTitle'      => (string) $s['x_title'],
				'yTitle'      => (string) $s['y_title'],
				'prefix'      => (string) $s['prefix'],
				'suffix'      => (string) $s['suffix'],
				'animate'     => 'yes' === $s['animate'],
				'fontSize'    => max( 9, (int) $s['font_size'] ),
			),
		);

		$title = trim( (string) $s['title'] );
		$desc  = trim( (string) $s['description'] );
		$tag   = \Elementor\Utils::validate_html_tag( $s['title_tag'] );

		$type_names = array(
			'bar'      => __( 'Bar chart', 'elementor-addon' ),
			'hbar'     => __( 'Horizontal bar chart', 'elementor-addon' ),
			'line'     => __( 'Line chart', 'elementor-addon' ),
			'area'     => __( 'Area chart', 'elementor-addon' ),
			'pie'      => __( 'Pie chart', 'elementor-addon' ),
			'doughnut' => __( 'Doughnut chart', 'elementor-addon' ),
			'radar'    => __( 'Radar chart', 'elementor-addon' ),
			'polar'    => __( 'Polar area chart', 'elementor-addon' ),
		);
		$aria = trim( ( '' !== $title ? $title . '. ' : '' ) . $type_names[ $type ] . ( '' !== $desc ? '. ' . $desc : '' ) );

		echo '<div class="ich-wrap" data-config="' . esc_attr( wp_json_encode( $config ) ) . '">';

		if ( '' !== $title ) {
			echo '<' . esc_attr( $tag ) . ' class="ich-title">' . esc_html( $title ) . '</' . esc_attr( $tag ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( '' !== $desc ) {
			echo '<p class="ich-desc">' . esc_html( $desc ) . '</p>';
		}

		echo '<div class="ich-canvas-box"><canvas role="img" aria-label="' . esc_attr( $aria ) . '"></canvas></div>';

		// The real numbers, for screen readers and for visitors without JavaScript.
		echo '<table class="ich-sr"><caption>' . esc_html( '' !== $title ? $title : $type_names[ $type ] ) . '</caption><thead><tr><td></td>';
		foreach ( $labels as $label ) {
			echo '<th scope="col">' . esc_html( $label ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $datasets as $set ) {
			echo '<tr><th scope="row">' . esc_html( $set['label'] ) . '</th>';
			foreach ( $set['data'] as $value ) {
				echo '<td>' . ( null === $value ? '' : esc_html( $config['opts']['prefix'] . $value . $config['opts']['suffix'] ) ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';

		echo '</div>';
	}
}
