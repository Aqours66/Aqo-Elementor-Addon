<?php
/**
 * Data Table Widget
 *
 * Builds a table from a row-by-row builder, CSV pasted into the widget (also straight from
 * Excel / Google Sheets), a CSV file from the Media Library, or a Google Sheet (shared as
 * "anyone with the link" or published to the web). The whole table is in
 * the page HTML (good for search engines and for visitors without JavaScript); the script adds
 * sorting, search and pagination on top.
 *
 * Remote files are fetched on the server with wp_safe_remote_get() (it refuses private network
 * addresses), limited to 2 MB and cached, so a visitor never waits for the sheet.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Data_Table_Widget extends Imagint_Base_Widget {

	const MAX_ROWS  = 2000;
	const MAX_COLS  = 40;
	const MAX_BYTES = 2097152; // 2 MB.

	public function get_name() {
		return 'imagint_data_table';
	}

	public function get_title() {
		return __( 'Data Table', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-table';
	}

	public function get_keywords() {
		return array( 'table', 'data', 'csv', 'spreadsheet', 'google sheet', 'sort', 'search', 'grid', 'excel' );
	}

	public function get_script_depends(): array {
		return array( 'data-table-script' );
	}

	public function get_style_depends(): array {
		return array( 'data-table-style' );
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
			'source',
			array(
				'label'   => __( 'Data From', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'manual',
				'options' => array(
					'manual'  => __( 'Typed or pasted here', 'elementor-addon' ),
					'builder' => __( 'Table builder (add rows one by one)', 'elementor-addon' ),
					'url'     => __( 'A CSV file or Google Sheet link', 'elementor-addon' ),
				),
			)
		);
		$this->add_control(
			'csv',
			array(
				'label'       => __( 'Table Data (CSV)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 10,
				'default'     => "Plan,Storage,Users,Price (RM)\nStarter,10 GB,1,19\nPro,100 GB,5,49\nBusiness,1 TB,25,99\nEnterprise,Unlimited,Unlimited,Contact us",
				'description' => __( 'One row per line, columns separated by the delimiter below. Put text that contains a comma inside double quotes. Tip: copy cells straight from Excel or Google Sheets, paste them here and set the Delimiter to "Auto-detect".', 'elementor-addon' ),
				'condition'   => array( 'source' => 'manual' ),
			)
		);
		$builder = new \Elementor\Repeater();
		$builder->add_control(
			'row_cells',
			array(
				'label'       => __( 'Cells (one per line)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'default'     => "Cell 1\nCell 2\nCell 3",
				'description' => __( 'Type each cell of this row on its own line, from left to right. A blank line makes an empty cell.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'builder_rows',
			array(
				'label'       => __( 'Rows', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $builder->get_controls(),
				'title_field' => '{{ ( row_cells || "" ).split( String.fromCharCode( 10 ) ).slice( 0, 3 ).join( " | " ) }}',
				'default'     => array(
					array( 'row_cells' => "Plan\nStorage\nUsers\nPrice (RM)" ),
					array( 'row_cells' => "Starter\n10 GB\n1\n19" ),
					array( 'row_cells' => "Pro\n100 GB\n5\n49" ),
				),
				'condition'   => array( 'source' => 'builder' ),
			)
		);
		$this->add_control(
			'builder_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'The first row is the header when "First Row Is the Header" is on. Use Duplicate on a row to copy it quickly.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'source' => 'builder' ),
			)
		);
		$this->add_control(
			'csv_url',
			array(
				'label'       => __( 'File or Sheet Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://docs.google.com/spreadsheets/d/...',
				'description' => __( 'Paste the link of a CSV file you uploaded to the Media Library, a CSV link on another site (https only), or a Google Sheet link. The sheet must be shared as "anyone with the link can view" or published to the web.', 'elementor-addon' ),
				'condition'   => array( 'source' => 'url' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'cache_minutes',
			array(
				'label'       => __( 'Refresh Remote Data Every (minutes)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 10080,
				'default'     => 60,
				'description' => __( 'Remote files are saved on your server for this long, so the page stays fast.', 'elementor-addon' ),
				'condition'   => array( 'source' => 'url' ),
			)
		);
		$this->add_control(
			'delimiter',
			array(
				'label'   => __( 'Delimiter', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => ',',
				'options' => array(
					'auto' => __( 'Auto-detect (paste from Excel / Sheets)', 'elementor-addon' ),
					','  => __( 'Comma ( , )', 'elementor-addon' ),
					';'  => __( 'Semicolon ( ; )', 'elementor-addon' ),
					'tab' => __( 'Tab', 'elementor-addon' ),
					'|'  => __( 'Pipe ( | )', 'elementor-addon' ),
				),
				'condition' => array( 'source!' => 'builder' ),
			)
		);
		$this->add_control(
			'header_row',
			array(
				'label'        => __( 'First Row Is the Header', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'       => __( 'Table Title', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Plans and prices', 'elementor-addon' ),
				'description' => __( 'Read out by screen readers and shown above the table when "Show the title" is on.', 'elementor-addon' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'show_caption',
			array(
				'label'        => __( 'Show the Title', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'caption!' => '' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Features ---------------- */
		$this->start_controls_section(
			'section_features',
			array(
				'label' => __( 'Features', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'sortable',
			array(
				'label'        => __( 'Click a Header to Sort', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'searchable',
			array(
				'label'        => __( 'Search Box', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'search_placeholder',
			array(
				'label'     => __( 'Search Placeholder', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Search...', 'elementor-addon' ),
				'condition' => array( 'searchable' => 'yes' ),
			)
		);
		$this->add_control(
			'per_page',
			array(
				'label'       => __( 'Rows Per Page (0 = all)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 500,
				'default'     => 10,
				'description' => __( 'Adds Previous / Next buttons when there are more rows than this.', 'elementor-addon' ),
			)
		);
		$this->add_control(
			'mobile_mode',
			array(
				'label'   => __( 'On Small Screens', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'scroll',
				'options' => array(
					'scroll' => __( 'Scroll sideways', 'elementor-addon' ),
					'stack'  => __( 'Stack each row as a card', 'elementor-addon' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'sticky_header',
			array(
				'label'        => __( 'Keep the Header Visible While Scrolling', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_responsive_control(
			'max_height',
			array(
				'label'      => __( 'Table Height Limit', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 150, 'max' => 1000 ),
					'vh' => array( 'min' => 20, 'max' => 100 ),
				),
				'selectors'  => array( '{{WRAPPER}} .idt-scroll' => 'max-height: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'sticky_header' => 'yes' ),
			)
		);
		$this->add_control(
			'first_col_bold',
			array(
				'label'        => __( 'Bold First Column', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'sticky_col',
			array(
				'label'       => __( 'Keep the First Column Fixed When Scrolling Sideways', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''       => __( 'Off', 'elementor-addon' ),
					'mobile' => __( 'On small screens only', 'elementor-addon' ),
					'all'    => __( 'On all screens', 'elementor-addon' ),
				),
				'description' => __( 'The first column stays in view while the visitor scrolls the table sideways. It does not apply to the "Stack each row as a card" layout.', 'elementor-addon' ),
			)
		);
		$this->add_responsive_control(
			'sticky_col_width',
			array(
				'label'      => __( 'First Column Max Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 60, 'max' => 400 ),
					'%'  => array( 'min' => 10, 'max' => 80 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .idt-table th:first-child, {{WRAPPER}} .idt-table td:first-child' => 'max-width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'sticky_col!' => '' ),
			)
		);
		$this->add_responsive_control(
			'sticky_col_other_min',
			array(
				'label'          => __( 'Other Columns Min Width', 'elementor-addon' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px' ),
				'range'          => array( 'px' => array( 'min' => 40, 'max' => 400 ) ),
				'mobile_default' => array( 'size' => 110, 'unit' => 'px' ),
				'description'    => __( 'Stops the other columns from squeezing together, so the table has room to scroll sideways.', 'elementor-addon' ),
				'selectors'      => array(
					'{{WRAPPER}} .idt-sc .idt-table th:not(:first-child), {{WRAPPER}} .idt-sc .idt-table td:not(:first-child)' => 'min-width: {{SIZE}}{{UNIT}};',
				),
				'condition'      => array( 'sticky_col!' => '' ),
			)
		);
		$this->add_control(
			'striped',
			array(
				'label'        => __( 'Striped Rows', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'align_numbers',
			array(
				'label'        => __( 'Right-align Number Columns', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------------- Style: table ---------------- */
		$this->start_controls_section(
			'style_table',
			array(
				'label' => __( 'Table', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_box_style( 'wrap', '{{WRAPPER}} .idt-scroll' );
		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Row Line Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .idt-table th, {{WRAPPER}} .idt-table td' => 'border-color: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'stripe_color',
			array(
				'label'     => __( 'Stripe Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .idt-striped .idt-table tbody tr:nth-child(even) td' => 'background-color: {{VALUE}}; --idt-stripe-c: {{VALUE}};',
				),
				'condition' => array( 'striped' => 'yes' ),
			)
		);
		$this->add_control(
			'hover_color',
			array(
				'label'     => __( 'Row Hover Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .idt-wrap .idt-table tbody tr:hover td' => 'background-color: {{VALUE}}; background-image: none; --idt-hover-c: {{VALUE}};',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_header',
			array(
				'label' => __( 'Header', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'head_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-table thead th' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'head_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .idt-table thead th, {{WRAPPER}} .idt-sort' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'head_typography',
				'selector' => '{{WRAPPER}} .idt-table thead th, {{WRAPPER}} .idt-sort',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_cells',
			array(
				'label' => __( 'Cells', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'cell_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-table tbody td' => 'background-color: {{VALUE}}; --idt-cell-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'cell_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-table tbody td' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'cell_typography',
				'selector' => '{{WRAPPER}} .idt-table tbody td',
			)
		);
		$this->add_responsive_control(
			'cell_padding',
			array(
				'label'      => __( 'Cell Padding', 'elementor-addon' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .idt-table th, {{WRAPPER}} .idt-table td' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);
		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Text Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elementor-addon' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elementor-addon' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elementor-addon' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array(
					'{{WRAPPER}} .idt-table th:not(.idt-num), {{WRAPPER}} .idt-table td:not(.idt-num)' => 'text-align: {{VALUE}};',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_rows',
			array(
				'label' => __( 'Odd & Even Rows', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'rows_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Give the 1st, 3rd, 5th... rows (odd) and the 2nd, 4th, 6th... rows (even) their own look. These win over "Stripe Color" and "Cells" colors, and the hover color still wins over them.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->start_controls_tabs( 'rows_tabs' );

		$this->start_controls_tab( 'rows_odd', array( 'label' => __( 'Odd Rows', 'elementor-addon' ) ) );
		$this->add_control(
			'odd_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-table tbody tr:nth-child(odd) td' => 'background-color: {{VALUE}}; --idt-cell-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'odd_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-table tbody tr:nth-child(odd) td' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'odd_typography',
				'selector' => '{{WRAPPER}} .idt-table tbody tr:nth-child(odd) td',
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'odd_border',
				'selector' => '{{WRAPPER}} .idt-table tbody tr:nth-child(odd) td',
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'rows_even', array( 'label' => __( 'Even Rows', 'elementor-addon' ) ) );
		$this->add_control(
			'even_bg',
			array(
				'label'     => __( 'Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-table tbody tr:nth-child(even) td' => 'background-color: {{VALUE}}; --idt-cell-bg: {{VALUE}}; --idt-stripe-c: transparent;' ),
			)
		);
		$this->add_control(
			'even_color',
			array(
				'label'     => __( 'Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-table tbody tr:nth-child(even) td' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'even_typography',
				'selector' => '{{WRAPPER}} .idt-table tbody tr:nth-child(even) td',
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'even_border',
				'selector' => '{{WRAPPER}} .idt-table tbody tr:nth-child(even) td',
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section(
			'style_tools',
			array(
				'label' => __( 'Search & Page Buttons', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'search_bg',
			array(
				'label'     => __( 'Search Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-search input' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'search_color',
			array(
				'label'     => __( 'Search Text Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-search input' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'search_border',
			array(
				'label'     => __( 'Search Border Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-search input' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'pager_color',
			array(
				'label'     => __( 'Page Button Color', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .idt-page-btn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'pager_bg',
			array(
				'label'     => __( 'Page Button Background', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .idt-page-btn' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_text_style( 'info', __( 'Info Text ("Showing 1-10 of 25")', 'elementor-addon' ), '{{WRAPPER}} .idt-info' );
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/* Data loading                                                        */
	/* ------------------------------------------------------------------ */

	/**
	 * A Google Sheets link (edit, view or publish) turned into its CSV export link.
	 */
	public static function normalize_url( $url ) {
		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) || 'docs.google.com' !== strtolower( $parts['host'] ) || empty( $parts['path'] ) ) {
			return $url;
		}

		// Already published as CSV (".../pub?output=csv").
		if ( ! empty( $parts['query'] ) && false !== strpos( $parts['query'], 'output=csv' ) ) {
			return $url;
		}

		if ( preg_match( '#^/spreadsheets/d/(e/)?([A-Za-z0-9_\-]+)#', $parts['path'], $m ) ) {
			$gid = '';
			if ( ! empty( $parts['query'] ) ) {
				parse_str( $parts['query'], $q );
				if ( ! empty( $q['gid'] ) ) {
					$gid = $q['gid'];
				}
			}
			if ( '' === $gid && ! empty( $parts['fragment'] ) && preg_match( '/gid=(\d+)/', $parts['fragment'], $g ) ) {
				$gid = $g[1];
			}
			if ( '' === $m[1] ) { // A normal sheet link.
				$out = 'https://docs.google.com/spreadsheets/d/' . $m[2] . '/export?format=csv';
				return '' !== $gid ? $out . '&gid=' . rawurlencode( $gid ) : $out;
			}
		}
		return $url;
	}

	/**
	 * Read CSV text from the Media Library (no network) or from a remote https URL (cached).
	 *
	 * @param string $url     File or sheet link.
	 * @param int    $minutes Cache time for remote files.
	 * @return string CSV text, or '' when it cannot be read.
	 */
	public static function load_remote_csv( $url, $minutes ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( '' === $url ) {
			return '';
		}

		// 1. A file in this site's uploads folder is read from disk.
		$uploads = wp_get_upload_dir();
		if ( empty( $uploads['error'] ) && 0 === strpos( $url, $uploads['baseurl'] . '/' ) ) {
			$relative = rawurldecode( strtok( substr( $url, strlen( $uploads['baseurl'] ) ), '?#' ) );
			$base     = realpath( $uploads['basedir'] );
			$file     = realpath( $uploads['basedir'] . $relative );
			if ( $base && $file && 0 === strpos( $file, $base . DIRECTORY_SEPARATOR ) && is_file( $file )
				&& preg_match( '/\.(csv|tsv|txt)$/i', $file ) && filesize( $file ) <= self::MAX_BYTES ) {
				$body = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				return false === $body ? '' : $body;
			}
			return '';
		}

		// 2. Anything else must be https, and is fetched once per cache period.
		if ( 0 !== strpos( $url, 'https://' ) ) {
			return '';
		}
		$url = self::normalize_url( $url );
		$key = 'imagint_dt_' . md5( $url );

		$cached = get_transient( $key );
		if ( is_array( $cached ) && isset( $cached['body'] ) ) {
			return (string) $cached['body'];
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 8,
				'redirection'         => 3,
				'limit_response_size' => self::MAX_BYTES,
				'headers'             => array( 'Accept' => 'text/csv,text/plain,*/*' ),
			)
		);

		$body = '';
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$body = (string) wp_remote_retrieve_body( $response );
			// A sheet that is not shared comes back as an HTML sign-in page, not CSV.
			if ( preg_match( '/^\s*<(!doctype|html)/i', $body ) ) {
				$body = '';
			}
		}

		// Failures are remembered only briefly, so a fixed sheet shows up soon.
		set_transient( $key, array( 'body' => $body ), '' === $body ? 5 * MINUTE_IN_SECONDS : max( 1, (int) $minutes ) * MINUTE_IN_SECONDS );

		return $body;
	}

	/**
	 * Guess the delimiter of pasted text: a tab (what Excel / Google Sheets / Numbers copy),
	 * otherwise the one of ; | , that appears most in the first lines outside double quotes.
	 *
	 * @param string $text CSV text.
	 * @return string One of "tab", ";", "|", ",".
	 */
	public static function detect_delimiter( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $text, 6 );
		$lines = array_slice( array_filter( (array) $lines, 'strlen' ), 0, 5 );
		$score = array(
			'tab' => 0,
			';'   => 0,
			'|'   => 0,
			','   => 0,
		);
		foreach ( $lines as $line ) {
			$plain = preg_replace( '/"[^"]*"/', '', $line ); // Ignore text inside double quotes.
			$score['tab'] += substr_count( $plain, "\t" );
			$score[';']   += substr_count( $plain, ';' );
			$score['|']   += substr_count( $plain, '|' );
			$score[',']   += substr_count( $plain, ',' );
		}
		// A tab wins whenever there is one: it is almost never part of normal text.
		if ( $score['tab'] > 0 ) {
			return 'tab';
		}
		arsort( $score );
		$best = key( $score );
		return ( $score[ $best ] > 0 ) ? $best : ',';
	}

	/**
	 * Rows typed into the Table builder (one cell per line) to a list of rows, all the same length.
	 *
	 * @param array $items Repeater items, each with a row_cells text.
	 * @return array[]
	 */
	public static function rows_from_builder( $items ) {
		$rows  = array();
		$width = 0;
		foreach ( (array) $items as $item ) {
			$text = isset( $item['row_cells'] ) ? (string) $item['row_cells'] : '';
			$text = rtrim( str_replace( array( "\r\n", "\r" ), "\n", $text ) );
			if ( '' === trim( $text ) ) {
				continue; // A row with nothing in it.
			}
			$cells  = array_slice( array_map( 'trim', explode( "\n", $text ) ), 0, self::MAX_COLS );
			$width  = max( $width, count( $cells ) );
			$rows[] = $cells;
			if ( count( $rows ) >= self::MAX_ROWS + 1 ) {
				break;
			}
		}
		foreach ( $rows as $i => $row ) {
			$rows[ $i ] = array_pad( $row, $width, '' );
		}
		return $rows;
	}

	/**
	 * CSV text to a list of rows (each a list of cells), all the same length.
	 *
	 * @param string $text      CSV text.
	 * @param string $delimiter One character.
	 * @return array[]
	 */
	public static function parse_csv( $text, $delimiter = ',' ) {
		$text = (string) $text;
		if ( '' === trim( $text ) ) {
			return array();
		}

		// Byte-order mark and Windows-1252 files saved by Excel.
		if ( 0 === strpos( $text, "\xEF\xBB\xBF" ) ) {
			$text = substr( $text, 3 );
		}
		if ( function_exists( 'mb_check_encoding' ) && ! mb_check_encoding( $text, 'UTF-8' ) && function_exists( 'mb_convert_encoding' ) ) {
			$text = mb_convert_encoding( $text, 'UTF-8', 'Windows-1252' );
		}

		if ( 'auto' === $delimiter ) {
			$delimiter = self::detect_delimiter( $text );
		}
		$delimiter = ( 'tab' === $delimiter ) ? "\t" : $delimiter;
		if ( ! in_array( $delimiter, array( ',', ';', "\t", '|' ), true ) ) {
			$delimiter = ',';
		}

		$handle = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return array();
		}
		fwrite( $handle, $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		rewind( $handle );

		$rows  = array();
		$width = 0;
		// The empty escape character keeps backslashes in the data and avoids a PHP 8.4 deprecation.
		while ( false !== ( $row = fgetcsv( $handle, 0, $delimiter, '"', '' ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			if ( null === $row || ( 1 === count( $row ) && ( null === $row[0] || '' === trim( (string) $row[0] ) ) ) ) {
				continue; // Blank line.
			}
			$row   = array_slice( array_map( 'trim', array_map( 'strval', $row ) ), 0, self::MAX_COLS );
			$width = max( $width, count( $row ) );
			$rows[] = $row;
			if ( count( $rows ) >= self::MAX_ROWS + 1 ) {
				break;
			}
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		foreach ( $rows as $i => $row ) {
			$rows[ $i ] = array_pad( $row, $width, '' );
		}
		return $rows;
	}

	/**
	 * True when every filled cell of a column looks like a number, money or a percentage.
	 */
	public static function is_numeric_column( array $cells ) {
		$seen = 0;
		foreach ( $cells as $cell ) {
			$cell = trim( (string) $cell );
			if ( '' === $cell ) {
				continue;
			}
			if ( ! preg_match( '/^[+\-]?\s?(?:RM|[$€£¥])?\s?[+\-]?[\d,]*\.?\d+\s?%?$/iu', $cell ) ) {
				return false;
			}
			$seen++;
		}
		return $seen > 0;
	}

	/**
	 * Cell text with only a few harmless tags kept.
	 */
	private function clean_cell( $value ) {
		return wp_kses(
			(string) $value,
			array(
				'a'      => array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
				),
				'strong' => array(),
				'b'      => array(),
				'em'     => array(),
				'i'      => array(),
				'br'     => array(),
				'span'   => array( 'class' => true ),
			)
		);
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$delimiter = isset( $s['delimiter'] ) ? $s['delimiter'] : ',';
		$rows       = null;
		if ( 'builder' === $s['source'] ) {
			$rows = self::rows_from_builder( isset( $s['builder_rows'] ) ? $s['builder_rows'] : array() );
			$text = '';
		} elseif ( 'url' === $s['source'] ) {
			$text = self::load_remote_csv( isset( $s['csv_url']['url'] ) ? $s['csv_url']['url'] : '', (int) $s['cache_minutes'] );
			if ( '' === trim( $text ) ) {
				if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
					echo '<p class="idt-notice">' . esc_html__( 'The table data could not be loaded. Check that the link works and that the sheet is shared as "anyone with the link can view" or published to the web.', 'elementor-addon' ) . '</p>';
				}
				return;
			}
		} else {
			$text = isset( $s['csv'] ) ? $s['csv'] : '';
		}

		if ( null === $rows ) {
			$rows = self::parse_csv( $text, $delimiter );
		}
		if ( ! $rows ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="idt-notice">' . esc_html__( 'Add some table data to see the table.', 'elementor-addon' ) . '</p>';
			}
			return;
		}

		$has_head = 'yes' === $s['header_row'];
		$head     = $has_head ? array_shift( $rows ) : array();
		$cols     = count( $has_head ? $head : $rows[0] );
		if ( ! $rows ) {
			$rows = array();
		}

		// Number columns.
		$numeric = array();
		if ( 'yes' === $s['align_numbers'] ) {
			for ( $c = 0; $c < $cols; $c++ ) {
				$numeric[ $c ] = self::is_numeric_column( array_column( $rows, $c ) );
			}
		}

		$sortable = ( 'yes' === $s['sortable'] ) && $has_head && count( $rows ) > 1;
		$search   = 'yes' === $s['searchable'];
		$per_page = max( 0, (int) $s['per_page'] );

		$classes = array( 'idt-wrap' );
		if ( 'yes' === $s['striped'] ) {
			$classes[] = 'idt-striped';
		}
		if ( 'yes' === $s['first_col_bold'] ) {
			$classes[] = 'idt-first-bold';
		}
		if ( 'yes' === $s['sticky_header'] ) {
			$classes[] = 'idt-sticky';
		}
		if ( 'stack' === $s['mobile_mode'] ) {
			$classes[] = 'idt-stack';
		}
		if ( ! empty( $s['sticky_col'] ) && in_array( $s['sticky_col'], array( 'mobile', 'all' ), true ) ) {
			$classes[] = 'idt-sc';
			$classes[] = 'idt-sc-' . $s['sticky_col'];
		}

		$config = array(
			'perPage'  => $per_page,
			'sortable' => $sortable,
			'i18n'     => array(
				'info'     => __( 'Showing {from} to {to} of {total}', 'elementor-addon' ),
				'infoAll'  => __( '{total} rows', 'elementor-addon' ),
				'none'     => __( 'No matching rows', 'elementor-addon' ),
				'prev'     => __( 'Previous', 'elementor-addon' ),
				'next'     => __( 'Next', 'elementor-addon' ),
				'sortAsc'  => __( 'sorted ascending', 'elementor-addon' ),
				'sortDesc' => __( 'sorted descending', 'elementor-addon' ),
			),
		);

		$caption = trim( (string) $s['caption'] );

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-config="' . esc_attr( wp_json_encode( $config ) ) . '">';

		if ( '' !== $caption && 'yes' === $s['show_caption'] ) {
			echo '<div class="idt-title">' . esc_html( $caption ) . '</div>';
		}

		if ( $search && $rows ) {
			echo '<div class="idt-tools"><label class="idt-search"><span class="idt-sr">' . esc_html__( 'Search the table', 'elementor-addon' ) . '</span>';
			echo '<input type="search" placeholder="' . esc_attr( $s['search_placeholder'] ) . '" autocomplete="off" /></label></div>';
		}

		echo '<div class="idt-scroll" role="region" tabindex="0" aria-label="' . esc_attr( '' !== $caption ? $caption : __( 'Data table', 'elementor-addon' ) ) . '">';
		echo '<table class="idt-table">';
		if ( '' !== $caption ) {
			echo '<caption class="idt-sr">' . esc_html( $caption ) . '</caption>';
		}

		if ( $has_head ) {
			echo '<thead><tr>';
			foreach ( $head as $c => $label ) {
				$num = ! empty( $numeric[ $c ] ) ? ' class="idt-num"' : '';
				echo '<th scope="col"' . $num . ( $sortable ? ' aria-sort="none"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				if ( $sortable ) {
					echo '<button type="button" class="idt-sort" data-col="' . (int) $c . '"><span class="idt-sort-label">' . esc_html( $label ) . '</span><span class="idt-arrow" aria-hidden="true"></span></button>';
				} else {
					echo esc_html( $label );
				}
				echo '</th>';
			}
			echo '</tr></thead>';
		}

		echo '<tbody>';
		foreach ( $rows as $row ) {
			echo '<tr>';
			foreach ( $row as $c => $cell ) {
				$label = $has_head && isset( $head[ $c ] ) ? $head[ $c ] : '';
				$num   = ! empty( $numeric[ $c ] ) ? ' class="idt-num"' : '';
				echo '<td' . $num . ' data-label="' . esc_attr( $label ) . '">' . $this->clean_cell( $cell ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';

		if ( $per_page > 0 || $search ) {
			echo '<div class="idt-foot"><span class="idt-info" aria-live="polite"></span>';
			if ( $per_page > 0 ) {
				echo '<div class="idt-pager" hidden>';
				echo '<button type="button" class="idt-page-btn idt-prev">' . esc_html__( 'Previous', 'elementor-addon' ) . '</button>';
				echo '<button type="button" class="idt-page-btn idt-next">' . esc_html__( 'Next', 'elementor-addon' ) . '</button>';
				echo '</div>';
			}
			echo '</div>';
		}

		echo '</div>';
	}
}
