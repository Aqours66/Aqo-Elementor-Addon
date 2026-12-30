<?php
/**
 * Map Locator: content tab controls.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

trait Eaddon_Map_Locator_Content_Controls {

	private function register_content_controls() {

		/* =====================================================
		 * CONTENT: Locations
		 * =================================================== */
		$this->start_controls_section(
			'section_locations',
			array(
				'label' => __( 'Locations', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'manual',
				'options' => array(
					'manual' => __( 'Manual Items', 'elementor-addon' ),
					'posts'  => __( 'Posts / Custom Post Type', 'elementor-addon' ),
				),
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'category',
			array(
				'label'       => __( 'Category', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Kedah', 'elementor-addon' ),
				'description' => __( 'Locations with the same category text are grouped together under one title (for example a state or city).', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Branch name', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'address',
			array(
				'label'       => __( 'Address', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'coords',
			array(
				'label'       => __( 'Coordinates (lat, lng)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '6.4303, 100.4297',
				'description' => __( 'In Google Maps, right-click the place and click the numbers at the top of the menu to copy them, then paste here. Leave empty to find the pin from the address instead (needs the Geocoding API).', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'phone',
			array(
				'label'       => __( 'Phone', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'hours',
			array(
				'label'       => __( 'Opening Hours', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Daily 9am - 10pm', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'image',
			array(
				'label' => __( 'Photo (shown in the tooltip)', 'elementor-addon' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);

		$repeater->add_control(
			'show_popup_photo',
			array(
				'label'        => __( 'Show Photo In Tooltip', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$repeater->add_control(
			'show_list_photo',
			array(
				'label'        => __( 'Show Photo In List Panel', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$repeater->add_control(
			'button_text',
			array(
				'label'       => __( 'Extra Button Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Visit page', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'button_link',
			array(
				'label'       => __( 'Extra Button Link', 'elementor-addon' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
			)
		);

		$repeater->add_control(
			'pin_image',
			array(
				'label'       => __( 'Custom Pin Image (this location only)', 'elementor-addon' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Optional. Overrides the default pin for this location.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'locations',
			array(
				'label'       => __( 'Locations', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'condition'   => array( 'source' => 'manual' ),
				'title_field' => '{{{ category }}} - {{{ name }}}',
				'default'     => array(
					array(
						'category' => 'Kedah',
						'name'     => 'Changlun',
						'address'  => "No.68A-GF,\nLebuhraya Bukit Kayu Hitam,\nPekan Changlun\n06010 Changlun, Kedah.",
					),
					array(
						'category' => 'Kedah',
						'name'     => 'Pokok Sena',
						'address'  => "No.28, Kompleks Perniagaan Sena Sentral,\nBandar Pokok Sena, Pokok Sena,\n06400 Kedah.",
					),
					array(
						'category' => 'Kedah',
						'name'     => 'Simpang Empat',
						'address'  => "No.B-6, Tingkat Bawah,\nSusuran Lada 1,\nTaman Simpang Perdana,\n06650 Simpang Empat, Kedah.",
					),
					array(
						'category' => 'Kedah',
						'name'     => 'Gurun',
						'address'  => 'No.45, Jalan Raya, 08300 Gurun, Kedah.',
					),
				),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Posts source
		 * =================================================== */
		$this->start_controls_section(
			'section_posts_source',
			array(
				'label'     => __( 'Posts Source', 'elementor-addon' ),
				'tab'       => Controls_Manager::TAB_CONTENT,
				'condition' => array( 'source' => 'posts' ),
			)
		);

		$default_type = 'post';
		foreach ( array( 'location', 'branch', 'store', 'outlet' ) as $candidate ) {
			if ( post_type_exists( $candidate ) ) {
				$default_type = $candidate;
				break;
			}
		}

		$this->add_control(
			'post_type',
			array(
				'label'   => __( 'Post Type', 'elementor-addon' ),
				'description' => __( 'The kind of content to use: Posts, Pages, or a custom type such as Projects.', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $default_type,
				'options' => $this->post_type_options(),
			)
		);

		$this->add_control(
			'posts_per_page',
			array(
				'label'       => __( 'Number Of Locations', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => -1,
				'min'         => -1,
				'description' => __( '-1 shows all.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order By', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'title',
				'options' => array(
					'title'      => __( 'Title', 'elementor-addon' ),
					'date'       => __( 'Date', 'elementor-addon' ),
					'menu_order' => __( 'Menu Order', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'order',
			array(
				'label'   => __( 'Order', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'ASC',
				'options' => array(
					'ASC'  => __( 'Ascending', 'elementor-addon' ),
					'DESC' => __( 'Descending', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'category_source',
			array(
				'label'     => __( 'Group By', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'taxonomy',
				'separator' => 'before',
				'options'   => array(
					'taxonomy' => __( 'Taxonomy term (e.g. state / city)', 'elementor-addon' ),
					'meta'     => __( 'Custom field', 'elementor-addon' ),
					'none'     => __( 'No grouping', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'elementor-addon' ),
				'description' => __( 'How posts are grouped, for example Categories or Tags. Pick the group you want to use.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => $this->taxonomy_options(),
				'condition' => array( 'category_source' => 'taxonomy' ),
			)
		);

		$this->add_control(
			'category_key',
			array(
				'label'       => __( 'Category Field Name', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'state',
				'label_block' => true,
				'condition'   => array( 'category_source' => 'meta' ),
			)
		);

		$this->add_control(
			'heading_post_fields',
			array(
				'label'     => __( 'Custom Field Names', 'elementor-addon' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'post_fields_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'The name is the post meta key / ACF field name. Name = post title, photo = featured image. Coordinates accept "lat, lng" text or an ACF Google Map field. Or fill the Latitude and Longitude names instead.', 'elementor-addon' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_control(
			'address_key',
			array(
				'label'       => __( 'Address', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'address',
				'label_block' => true,
			)
		);

		$this->add_control(
			'coords_key',
			array(
				'label'       => __( 'Coordinates', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'coords',
				'label_block' => true,
			)
		);

		$this->add_control(
			'lat_key',
			array(
				'label'       => __( 'Latitude (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$this->add_control(
			'lng_key',
			array(
				'label'       => __( 'Longitude (optional)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);

		$this->add_control(
			'phone_key',
			array(
				'label'       => __( 'Phone', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'phone',
				'label_block' => true,
			)
		);

		$this->add_control(
			'hours_key',
			array(
				'label'       => __( 'Opening Hours', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'hours',
				'label_block' => true,
			)
		);

		$this->add_control(
			'post_button',
			array(
				'label'        => __( 'Link Button To The Post', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'post_button_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'View details', 'elementor-addon' ),
				'condition' => array( 'post_button' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Map
		 * =================================================== */
		$this->start_controls_section(
			'section_map',
			array(
				'label' => __( 'Map', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'provider',
			array(
				'label'   => __( 'Map Provider', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'google',
				'options' => array(
					'google' => __( 'Google Maps (needs an API key)', 'elementor-addon' ),
					'osm'    => __( 'OpenStreetMap (free, no API key)', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'osm_fallback',
			array(
				'label'        => __( 'Switch To OpenStreetMap If Google Fails', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Used when the API key is missing or rejected, billing or quota stops, or Google cannot be reached. Visitors then see the same map and list on OpenStreetMap.', 'elementor-addon' ),
				'condition'    => array( 'provider' => 'google' ),
			)
		);

		$this->add_control(
			'api_key',
			array(
				'label'       => __( 'Google Maps API Key (optional here)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Leave empty to use the key saved in Elementor Addon > Settings. Enable "Maps JavaScript API" (and "Geocoding API" if you use addresses without coordinates) for the key in Google Cloud.', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'provider' => 'google' ),
			)
		);

		$this->add_control(
			'map_type',
			array(
				'label'   => __( 'Map Type', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'roadmap',
				'options' => array(
					'roadmap'   => __( 'Roadmap', 'elementor-addon' ),
					'satellite' => __( 'Satellite', 'elementor-addon' ),
					'hybrid'    => __( 'Hybrid', 'elementor-addon' ),
					'terrain'   => __( 'Terrain', 'elementor-addon' ),
				),
				'condition' => array( 'provider' => 'google' ),
				'description' => __( 'Satellite and terrain are Google only. If the map falls back to OpenStreetMap, the normal street map is shown.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'map_style',
			array(
				'label'     => __( 'Map Colours', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'default',
				'options'   => array(
					'default' => __( 'Google default', 'elementor-addon' ),
					'silver'  => __( 'Silver (light grey)', 'elementor-addon' ),
					'dark'    => __( 'Dark', 'elementor-addon' ),
					'custom'  => __( 'Custom JSON (Google only)', 'elementor-addon' ),
				),
				'conditions' => array(
					'relation' => 'or',
					'terms'    => array(
						array( 'name' => 'provider', 'operator' => '===', 'value' => 'osm' ),
						array( 'name' => 'map_type', 'operator' => '===', 'value' => 'roadmap' ),
					),
				),
			)
		);

		$this->add_control(
			'custom_style',
			array(
				'label'       => __( 'Custom Style JSON', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 8,
				'description' => __( 'Paste the JSON array from a Google Maps styling tool (for example Snazzy Maps).', 'elementor-addon' ),
				'condition'   => array(
					'provider'  => 'google',
					'map_type'  => 'roadmap',
					'map_style' => 'custom',
				),
			)
		);

		$this->add_control(
			'fit_mode',
			array(
				'label'   => __( 'Starting View', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fit',
				'options' => array(
					'fit'    => __( 'Fit all pins', 'elementor-addon' ),
					'center' => __( 'Custom centre and zoom', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'center',
			array(
				'label'       => __( 'Centre (lat, lng)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '6.1248, 100.3673',
				'condition'   => array( 'fit_mode' => 'center' ),
			)
		);

		$this->add_control(
			'zoom',
			array(
				'label'       => __( 'Zoom', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 1, 'max' => 20 ) ),
				'default'     => array( 'size' => 12 ),
				'description' => __( 'Used for the custom view, and when there is only one pin.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'focus_zoom',
			array(
				'label'       => __( 'Zoom In When A Location Is Selected', 'elementor-addon' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'default'     => array( 'size' => 0 ),
				'description' => __( '0 = only move the map, never change the zoom. Otherwise the map zooms in to this level if it is further out.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'gesture',
			array(
				'label'   => __( 'Scroll Wheel', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cooperative',
				'options' => array(
					'cooperative' => __( 'Ctrl + scroll to zoom (page keeps scrolling)', 'elementor-addon' ),
					'greedy'      => __( 'Scroll always zooms the map', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'show_zoom',
			array(
				'label'        => __( 'Zoom Buttons', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_fullscreen',
			array(
				'label'        => __( 'Fullscreen Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_maptype',
			array(
				'label'        => __( 'Map / Satellite Switch', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_streetview',
			array(
				'label'        => __( 'Street View Pegman', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show Name Next To Each Pin', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'pin_image',
			array(
				'label'       => __( 'Custom Pin Image (all locations)', 'elementor-addon' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Optional. Leave empty to use the built-in pin, whose colour you can change in the Style tab.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: List panel
		 * =================================================== */
		$this->start_controls_section(
			'section_panel',
			array(
				'label' => __( 'List Panel', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_panel',
			array(
				'label'        => __( 'Show List Panel', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'list_layout',
			array(
				'label'     => __( 'List Layout', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'side',
				'options'   => array(
					'side'    => __( 'Side panel (beside / above / below the map)', 'elementor-addon' ),
					'overlay' => __( 'Overlay on the map (hamburger button)', 'elementor-addon' ),
					'grid'    => __( 'Grid cards below the map', 'elementor-addon' ),
					'table'   => __( 'Table below the map', 'elementor-addon' ),
				),
				'condition' => array( 'show_panel' => 'yes' ),
			)
		);

		$this->add_control(
			'overlay_side',
			array(
				'label'     => __( 'Overlay Side', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'right' => __( 'Right', 'elementor-addon' ),
					'left'  => __( 'Left', 'elementor-addon' ),
				),
				'condition' => array(
					'show_panel'  => 'yes',
					'list_layout' => 'overlay',
				),
			)
		);

		$this->add_control(
			'overlay_open',
			array(
				'label'        => __( 'Open The List On Load', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array(
					'show_panel'  => 'yes',
					'list_layout' => 'overlay',
				),
			)
		);

		$this->add_control(
			'overlay_close_select',
			array(
				'label'        => __( 'Close The List After Choosing A Location', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_panel'  => 'yes',
					'list_layout' => 'overlay',
				),
			)
		);

		$this->add_responsive_control(
			'grid_columns',
			array(
				'label'          => __( 'Columns', 'elementor-addon' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
				),
				'selectors'      => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-cols: {{VALUE}};',
				),
				'condition'      => array(
					'show_panel'  => 'yes',
					'list_layout' => 'grid',
				),
			)
		);

		$table_cols = array(
			'th_name'    => __( 'Name', 'elementor-addon' ),
			'th_address' => __( 'Address', 'elementor-addon' ),
			'th_phone'   => __( 'Phone', 'elementor-addon' ),
			'th_hours'   => __( 'Opening Hours', 'elementor-addon' ),
		);
		foreach ( $table_cols as $th_key => $th_label ) {
			$this->add_control(
				$th_key,
				array(
					/* translators: %s: column name */
					'label'     => sprintf( __( 'Column Title: %s', 'elementor-addon' ), $th_label ),
					'type'      => Controls_Manager::TEXT,
					'default'   => $th_label,
					'condition' => array(
						'show_panel'  => 'yes',
						'list_layout' => 'table',
					),
				)
			);
		}

		$this->add_responsive_control(
			'list_position',
			array(
				'label'              => __( 'List Position', 'elementor-addon' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'right',
				'tablet_default'     => 'right',
				'mobile_default'     => 'bottom',
				'options'            => array(
					'right'  => __( 'Right of the map', 'elementor-addon' ),
					'left'   => __( 'Left of the map', 'elementor-addon' ),
					'top'    => __( 'Above the map', 'elementor-addon' ),
					'bottom' => __( 'Below the map', 'elementor-addon' ),
				),
				// "Above" and "below" also make the panel full width.
				'selectors_dictionary' => array(
					'right'  => 'flex-direction: row; --ml-panel-w: var(--ml-panel-w-set, 340px);',
					'left'   => 'flex-direction: row-reverse; --ml-panel-w: var(--ml-panel-w-set, 340px);',
					'top'    => 'flex-direction: column-reverse; --ml-panel-w: 100%;',
					'bottom' => 'flex-direction: column; --ml-panel-w: 100%;',
				),
				'selectors'          => array(
					'{{WRAPPER}} .ml-wrap' => '{{VALUE}}',
				),
				'condition'          => array(
					'show_panel'  => 'yes',
					'list_layout' => 'side',
				),
			)
		);

		$this->add_control(
			'panel_title',
			array(
				'label'       => __( 'Header', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Alartmart Branch', 'elementor-addon' ),
				'label_block' => true,
				'condition'   => array( 'show_panel' => 'yes' ),
			)
		);

		$this->add_control(
			'show_search',
			array(
				'label'        => __( 'Search Box', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Visitors can type to filter the list and the pins on the map.', 'elementor-addon' ),
				'condition'    => array( 'show_panel' => 'yes' ),
			)
		);

		$this->add_control(
			'search_placeholder',
			array(
				'label'     => __( 'Search Placeholder', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Search branch...', 'elementor-addon' ),
				'condition' => array(
					'show_panel'  => 'yes',
					'show_search' => 'yes',
				),
			)
		);

		$this->add_control(
			'empty_text',
			array(
				'label'     => __( 'Nothing Found Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'No locations found.', 'elementor-addon' ),
				'condition' => array(
					'show_panel'  => 'yes',
					'show_search' => 'yes',
				),
			)
		);

		$this->add_control(
			'item_icon',
			array(
				'label'     => __( 'List Item Icon', 'elementor-addon' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-map-marker-alt',
					'library' => 'fa-solid',
				),
				'condition' => array( 'show_panel' => 'yes' ),
			)
		);

		$this->add_control(
			'search_highlight',
			array(
				'label'        => __( 'Highlight Matched Text', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_panel'  => 'yes',
					'show_search' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_chips',
			array(
				'label'        => __( 'Category Filter Chips', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Buttons above the list to show one category at a time (only shown when there are 2 or more categories).', 'elementor-addon' ),
				'condition'    => array( 'show_panel' => 'yes' ),
			)
		);

		$this->add_control(
			'chips_all_label',
			array(
				'label'     => __( '"All" Chip Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'All', 'elementor-addon' ),
				'condition' => array(
					'show_panel' => 'yes',
					'show_chips' => 'yes',
				),
			)
		);

		$this->add_control(
			'list_photo',
			array(
				'label'        => __( 'Show Photo In List', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Shows each location photo in the list. You can still turn it off for single locations inside the Locations repeater.', 'elementor-addon' ),
				'condition'    => array( 'show_panel' => 'yes' ),
			)
		);

		$this->add_control(
			'list_photo_position',
			array(
				'label'     => __( 'List Photo Position', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'top',
				'options'   => array(
					'top'   => __( 'Above the text', 'elementor-addon' ),
					'left'  => __( 'Left of the text (thumbnail)', 'elementor-addon' ),
					'right' => __( 'Right of the text (thumbnail)', 'elementor-addon' ),
				),
				'condition' => array(
					'show_panel' => 'yes',
					'list_photo' => 'yes',
				),
			)
		);

		$this->add_control(
			'list_photo_ratio',
			array(
				'label'     => __( 'List Photo Aspect Ratio', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '4 / 3',
				'options'   => array(
					'auto'   => __( 'Original (whole image)', 'elementor-addon' ),
					'16 / 9' => '16:9',
					'3 / 2'  => '3:2',
					'4 / 3'  => '4:3',
					'1 / 1'  => '1:1',
					'3 / 4'  => '3:4',
					'2 / 3'  => '2:3',
				),
				'condition' => array(
					'show_panel' => 'yes',
					'list_photo' => 'yes',
				),
			)
		);

		$this->add_control(
			'list_photo_fit',
			array(
				'label'     => __( 'List Photo Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'contain' => __( 'Show the whole image', 'elementor-addon' ),
					'cover'   => __( 'Fill the box (crops the edges)', 'elementor-addon' ),
				),
				'condition' => array(
					'show_panel' => 'yes',
					'list_photo' => 'yes',
				),
			)
		);

		$this->add_responsive_control(
			'list_photo_width',
			array(
				'label'      => __( 'Thumbnail Width', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 40, 'max' => 240 ),
					'%'  => array( 'min' => 10, 'max' => 60 ),
				),
				'default'    => array( 'size' => 84, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-lphoto-w: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array(
					'show_panel'          => 'yes',
					'list_photo'          => 'yes',
					'list_photo_position' => array( 'left', 'right' ),
				),
			)
		);

		$this->add_control(
			'list_photo_radius',
			array(
				'label'     => __( 'List Photo Radius', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'default'   => array( 'size' => 6 ),
				'selectors' => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-lphoto-r: {{SIZE}}{{UNIT}};',
				),
				'condition' => array(
					'show_panel' => 'yes',
					'list_photo' => 'yes',
				),
			)
		);

		$this->add_control(
			'auto_open',
			array(
				'label'        => __( 'Open The First Location On Load', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Tooltip
		 * =================================================== */
		$this->start_controls_section(
			'section_popup',
			array(
				'label' => __( 'Tooltip', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'popup_photo',
			array(
				'label'        => __( 'Show Photo In Tooltip', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'You can also turn the photo off for single locations inside the Locations repeater.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'popup_photo_ratio',
			array(
				'label'     => __( 'Photo Aspect Ratio', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '4 / 3',
				'options'   => array(
					'auto'   => __( 'Original (whole image)', 'elementor-addon' ),
					'16 / 9' => '16:9',
					'3 / 2'  => '3:2',
					'4 / 3'  => '4:3',
					'1 / 1'  => '1:1',
					'3 / 4'  => '3:4',
					'2 / 3'  => '2:3',
				),
				'condition' => array( 'popup_photo' => 'yes' ),
			)
		);

		$this->add_control(
			'popup_photo_fit',
			array(
				'label'     => __( 'Photo Fit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'contain' => __( 'Show the whole image', 'elementor-addon' ),
					'cover'   => __( 'Fill the box (crops the edges)', 'elementor-addon' ),
				),
				'condition' => array( 'popup_photo' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'popup_photo_max_h',
			array(
				'label'      => __( 'Photo Max Height', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 80, 'max' => 400 ) ),
				'default'    => array( 'size' => 180, 'unit' => 'px' ),
				'tablet_default' => array( 'size' => 160, 'unit' => 'px' ),
				'mobile_default' => array( 'size' => 150, 'unit' => 'px' ),
				'description' => __( 'Tall photos never get bigger than this, so the tooltip stays small.', 'elementor-addon' ),
				'selectors'  => array(
					'{{WRAPPER}} .ml-wrap' => '--ml-pphoto-maxh: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'popup_photo' => 'yes' ),
			)
		);

		$this->add_control(
			'show_directions',
			array(
				'label'        => __( 'Get Directions Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'directions_text',
			array(
				'label'     => __( 'Directions Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Get Directions', 'elementor-addon' ),
				'condition' => array( 'show_directions' => 'yes' ),
			)
		);

		$this->add_control(
			'mobile_sheet',
			array(
				'label'        => __( 'Bottom Sheet On Mobile', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'On phones the tooltip slides up from the bottom of the map instead of floating over the pin.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'close_text',
			array(
				'label'       => __( 'Close Button Label (screen readers)', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Close', 'elementor-addon' ),
				'label_block' => true,
			)
		);

		$this->end_controls_section();

		/* =====================================================
		 * CONTENT: Clusters, Near Me & Directions
		 * =================================================== */
		$this->start_controls_section(
			'section_locate',
			array(
				'label' => __( 'Clusters, Near Me & Directions', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'cluster_on',
			array(
				'label'        => __( 'Group Nearby Pins (Clustering)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Pins that are close together are grouped into one numbered circle. Click the circle to zoom in on them.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'cluster_radius',
			array(
				'label'      => __( 'Grouping Distance', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 30, 'max' => 140 ) ),
				'default'    => array( 'size' => 60, 'unit' => 'px' ),
				'description' => __( 'Pins closer than this on the screen are grouped. Bigger = more grouping.', 'elementor-addon' ),
				'condition'  => array( 'cluster_on' => 'yes' ),
			)
		);

		$this->add_control(
			'cluster_min',
			array(
				'label'     => __( 'Smallest Group', 'elementor-addon' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'max'       => 20,
				'default'   => 2,
				'condition' => array( 'cluster_on' => 'yes' ),
			)
		);

		$this->add_control(
			'cluster_max_zoom',
			array(
				'label'      => __( 'Stop Grouping At Zoom Level', 'elementor-addon' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 19 ) ),
				'default'    => array( 'size' => 16 ),
				'description' => __( 'From this zoom level and closer, every pin is shown on its own.', 'elementor-addon' ),
				'condition'  => array( 'cluster_on' => 'yes' ),
			)
		);

		$this->add_control(
			'near_me_hr',
			array(
				'type' => Controls_Manager::DIVIDER,
			)
		);

		$this->add_control(
			'near_me',
			array(
				'label'        => __( '"Near Me" Button', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Asks the visitor for their location, shows it on the map, and lists the distance to each place. Browsers only allow this on HTTPS sites.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'near_me_text',
			array(
				'label'     => __( 'Button Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Near me', 'elementor-addon' ),
				'condition' => array( 'near_me' => 'yes' ),
			)
		);

		$this->add_control(
			'near_me_clear_text',
			array(
				'label'     => __( 'Button Text (location on)', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Clear location', 'elementor-addon' ),
				'condition' => array( 'near_me' => 'yes' ),
			)
		);

		$this->add_control(
			'near_me_count',
			array(
				'label'       => __( 'Nearest Places To Show', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 10,
				'default'     => 3,
				'description' => __( 'The map zooms to the visitor and this many of the closest places.', 'elementor-addon' ),
				'condition'   => array( 'near_me' => 'yes' ),
			)
		);

		$this->add_control(
			'near_me_open',
			array(
				'label'        => __( 'Open The Nearest Place', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'near_me' => 'yes' ),
			)
		);

		$this->add_control(
			'near_me_sort',
			array(
				'label'        => __( 'Sort List By Distance', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Places are sorted nearest first inside each category.', 'elementor-addon' ),
				'condition'    => array( 'near_me' => 'yes' ),
			)
		);

		$this->add_control(
			'distance_unit',
			array(
				'label'     => __( 'Distance Unit', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'km',
				'options'   => array(
					'km' => __( 'Kilometres', 'elementor-addon' ),
					'mi' => __( 'Miles', 'elementor-addon' ),
				),
				'condition' => array( 'near_me' => 'yes' ),
			)
		);

		$this->add_control(
			'directions_hr',
			array(
				'type' => Controls_Manager::DIVIDER,
			)
		);

		$this->add_control(
			'directions_app',
			array(
				'label'       => __( 'Directions Open In', 'elementor-addon' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'google',
				'options'     => array(
					'google' => __( 'Google Maps', 'elementor-addon' ),
					'waze'   => __( 'Waze', 'elementor-addon' ),
					'apple'  => __( 'Apple Maps', 'elementor-addon' ),
					'osm'    => __( 'OpenStreetMap', 'elementor-addon' ),
				),
				'description' => __( 'Used by the Get Directions button in the tooltip. After a visitor uses "Near me", the route starts from their location.', 'elementor-addon' ),
				'condition'   => array( 'show_directions' => 'yes' ),
			)
		);

		$this->add_control(
			'directions_mode',
			array(
				'label'     => __( 'Travel Mode', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'driving',
				'options'   => array(
					'driving'   => __( 'Driving', 'elementor-addon' ),
					'walking'   => __( 'Walking', 'elementor-addon' ),
					'transit'   => __( 'Public transport (Google / Apple only)', 'elementor-addon' ),
					'bicycling' => __( 'Cycling (Google / OpenStreetMap only)', 'elementor-addon' ),
				),
				'condition' => array(
					'show_directions' => 'yes',
					'directions_app!' => 'waze',
				),
			)
		);

		$this->end_controls_section();
	}
}
