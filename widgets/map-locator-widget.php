<?php
/**
 * Map Locator Widget
 *
 * A Google Map with a store / branch list next to it (like the WP Go Maps
 * "store locator" layout):
 *
 *  - Header title at the top of the list
 *  - Locations grouped under a category title (e.g. a state)
 *  - Click an item in the list (or a pin on the map) to open a tooltip card
 *    with the details and a "Get Directions" button
 *  - The list can sit on the right, left, top or bottom of the map, and the
 *    position can differ per device (desktop / tablet / mobile)
 *
 * Two map providers:
 *  - Google Maps (needs an API key, Maps JavaScript API)
 *  - OpenStreetMap through the bundled Leaflet library (free, no key). It is
 *    also the automatic fallback when Google fails to load or rejects the key.
 *
 * Locations are placed by "lat, lng" coordinates, or by address when no
 * coordinates are given (Google Geocoding API, or OpenStreetMap Nominatim;
 * results are cached in the visitor's browser). Coordinates are the reliable
 * choice, especially on OpenStreetMap.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/map-locator/trait-map-locator-content-controls.php';
require_once __DIR__ . '/map-locator/trait-map-locator-style-controls.php';

class Elementor_Map_Locator_Widget extends Imagint_Base_Widget {

	use Imagint_Map_Locator_Content_Controls;
	use Imagint_Map_Locator_Style_Controls;

	public function get_name() {
		return 'imagint_map_locator';
	}

	public function get_title() {
		return __( 'Map Locator', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-google-maps';
	}

	public function get_keywords() {
		return array( 'map', 'google', 'locator', 'store', 'branch', 'location', 'marker', 'pin', 'address', 'wpgomaps', 'directions' );
	}

	public function get_script_depends(): array {
		return array( 'map-locator-script' );
	}

	public function get_style_depends(): array {
		return array( 'map-locator-style' );
	}

	/**
	 * Parse "lat, lng" (as copied from Google Maps) into two floats.
	 *
	 * @param string $text Coordinates text.
	 * @return array|null array( lat, lng ) or null when invalid.
	 */
	private static function parse_coords( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return null;
		}
		if ( ! preg_match( '/(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)/', $text, $m ) ) {
			return null;
		}
		$lat = (float) $m[1];
		$lng = (float) $m[2];
		if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
			return null;
		}
		return array( $lat, $lng );
	}

	/**
	 * Post type choices for the "Posts" source.
	 *
	 * @return array
	 */
	private function post_type_options() {
		$options = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
			if ( 'attachment' === $slug ) {
				continue;
			}
			$options[ $slug ] = $obj->labels->singular_name ? $obj->labels->singular_name : $slug;
		}
		return $options;
	}

	/**
	 * Taxonomy choices for the "Posts" source (category grouping).
	 *
	 * @return array
	 */
	private function taxonomy_options() {
		$options = array( '' => __( 'Auto (first taxonomy of the post type)', 'elementor-addon' ) );
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
			if ( 'post_format' === $slug ) {
				continue;
			}
			$options[ $slug ] = $obj->labels->singular_name . ' (' . $slug . ')';
		}
		return $options;
	}

	/**
	 * Read a plain-text custom field.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @return string
	 */
	private static function meta_text( $post_id, $key ) {
		$key = trim( (string) $key );
		if ( '' === $key ) {
			return '';
		}
		$value = get_post_meta( $post_id, $key, true );
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Build repeater-shaped location items from posts, so the rest of render()
	 * treats both sources the same way.
	 *
	 * @param array $settings Widget settings.
	 * @return array
	 */
	private function items_from_posts( $settings ) {
		$post_type = ! empty( $settings['post_type'] ) && post_type_exists( $settings['post_type'] ) ? $settings['post_type'] : 'post';
		$per_page  = isset( $settings['posts_per_page'] ) && '' !== $settings['posts_per_page'] ? (int) $settings['posts_per_page'] : -1;
		$orderby   = ! empty( $settings['orderby'] ) ? $settings['orderby'] : 'title';
		$order     = 'DESC' === ( isset( $settings['order'] ) ? $settings['order'] : 'ASC' ) ? 'DESC' : 'ASC';
		$cat_mode  = ! empty( $settings['category_source'] ) ? $settings['category_source'] : 'taxonomy';

		$taxonomy = '';
		if ( 'taxonomy' === $cat_mode ) {
			$taxonomy = ! empty( $settings['taxonomy'] ) ? $settings['taxonomy'] : '';
			if ( '' === $taxonomy ) {
				foreach ( get_object_taxonomies( $post_type, 'objects' ) as $slug => $obj ) {
					if ( 'post_format' !== $slug && $obj->public ) {
						$taxonomy = $slug;
						break;
					}
				}
			}
			if ( '' !== $taxonomy && ! taxonomy_exists( $taxonomy ) ) {
				$taxonomy = '';
			}
		}

		$query = new \WP_Query(
			array(
				'post_type'           => $post_type,
				'posts_per_page'      => $per_page,
				'orderby'             => $orderby,
				'order'               => $order,
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);

		$items       = array();
		$show_button = 'yes' === ( isset( $settings['post_button'] ) ? $settings['post_button'] : '' );
		$button_text = isset( $settings['post_button_text'] ) ? (string) $settings['post_button_text'] : '';

		foreach ( $query->posts as $post ) {
			$id = $post->ID;

			// Category.
			$category = '';
			if ( 'meta' === $cat_mode ) {
				$category = self::meta_text( $id, isset( $settings['category_key'] ) ? $settings['category_key'] : '' );
			} elseif ( '' !== $taxonomy ) {
				$terms = get_the_terms( $id, $taxonomy );
				if ( is_array( $terms ) && ! empty( $terms ) ) {
					$category = $terms[0]->name;
				}
			}

			// Address and coordinates. Supports "lat, lng" text, separate lat / lng fields
			// and an ACF Google Map field (array with address, lat and lng).
			$address = self::meta_text( $id, isset( $settings['address_key'] ) ? $settings['address_key'] : '' );
			$coords  = '';

			$lat_key = isset( $settings['lat_key'] ) ? trim( (string) $settings['lat_key'] ) : '';
			$lng_key = isset( $settings['lng_key'] ) ? trim( (string) $settings['lng_key'] ) : '';
			if ( '' !== $lat_key && '' !== $lng_key ) {
				$lat = self::meta_text( $id, $lat_key );
				$lng = self::meta_text( $id, $lng_key );
				if ( is_numeric( $lat ) && is_numeric( $lng ) ) {
					$coords = $lat . ', ' . $lng;
				}
			}

			if ( '' === $coords ) {
				$coords_key = isset( $settings['coords_key'] ) ? trim( (string) $settings['coords_key'] ) : '';
				if ( '' !== $coords_key ) {
					$raw = get_post_meta( $id, $coords_key, true );
					if ( is_array( $raw ) && isset( $raw['lat'], $raw['lng'] ) ) {
						$coords = $raw['lat'] . ', ' . $raw['lng'];
						if ( '' === $address && ! empty( $raw['address'] ) ) {
							$address = (string) $raw['address'];
						}
					} elseif ( is_scalar( $raw ) ) {
						$coords = trim( (string) $raw );
					}
				}
			}

			$image = get_the_post_thumbnail_url( $id, 'medium_large' );

			$items[] = array(
				'category'    => $category,
				'name'        => get_the_title( $post ),
				'address'     => $address,
				'coords'      => $coords,
				'phone'       => self::meta_text( $id, isset( $settings['phone_key'] ) ? $settings['phone_key'] : '' ),
				'hours'       => self::meta_text( $id, isset( $settings['hours_key'] ) ? $settings['hours_key'] : '' ),
				'image'       => array( 'url' => $image ? $image : '' ),
				'show_popup_photo' => 'yes',
				'show_list_photo'  => 'yes',
				'button_text' => $show_button ? $button_text : '',
				'button_link' => array(
					'url'         => $show_button ? get_permalink( $id ) : '',
					'is_external' => '',
				),
				'pin_image'   => array(),
			);
		}

		return $items;
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render() {
		$settings  = $this->get_settings_for_display();
		$is_edit   = \Elementor\Plugin::$instance->editor->is_edit_mode();
		$global    = Admin_Menu::get_settings();
		$api_key   = trim( (string) $settings['api_key'] );
		if ( '' === $api_key && ! empty( $global['google_maps_api_key'] ) ) {
			$api_key = trim( (string) $global['google_maps_api_key'] );
		}

		if ( 'posts' === ( isset( $settings['source'] ) ? $settings['source'] : 'manual' ) ) {
			$raw_locations = $this->items_from_posts( $settings );
		} else {
			$raw_locations = ! empty( $settings['locations'] ) && is_array( $settings['locations'] ) ? $settings['locations'] : array();
		}

		// Clean the locations and group them by category (order of first appearance).
		$locations = array();
		$groups    = array();
		foreach ( $raw_locations as $item ) {
			$name = isset( $item['name'] ) ? trim( (string) $item['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}

			$id       = count( $locations );
			$category = isset( $item['category'] ) ? trim( (string) $item['category'] ) : '';
			$coords   = self::parse_coords( isset( $item['coords'] ) ? $item['coords'] : '' );
			$link     = ! empty( $item['button_link']['url'] ) ? esc_url_raw( $item['button_link']['url'] ) : '';

			$locations[ $id ] = array(
				'id'       => $id,
				'category' => $category,
				'name'     => $name,
				'address'  => isset( $item['address'] ) ? trim( (string) $item['address'] ) : '',
				'lat'      => $coords ? $coords[0] : null,
				'lng'      => $coords ? $coords[1] : null,
				'phone'    => isset( $item['phone'] ) ? trim( (string) $item['phone'] ) : '',
				'hours'    => isset( $item['hours'] ) ? trim( (string) $item['hours'] ) : '',
				'image'    => ! empty( $item['image']['url'] ) ? esc_url_raw( $item['image']['url'] ) : '',
				// Per-location switches (missing = on, so older saved items keep working).
				'popupPhoto' => ! isset( $item['show_popup_photo'] ) || 'yes' === $item['show_popup_photo'],
				'listPhoto'  => ! isset( $item['show_list_photo'] ) || 'yes' === $item['show_list_photo'],
				'btnText'  => isset( $item['button_text'] ) ? trim( (string) $item['button_text'] ) : '',
				'btnUrl'   => $link,
				'btnNew'   => ! empty( $item['button_link']['is_external'] ),
				'pin'      => ! empty( $item['pin_image']['url'] ) ? esc_url_raw( $item['pin_image']['url'] ) : '',
			);

			if ( ! isset( $groups[ $category ] ) ) {
				$groups[ $category ] = array();
			}
			$groups[ $category ][] = $id;
		}

		$layout = isset( $settings['list_layout'] ) && in_array( $settings['list_layout'], array( 'side', 'overlay', 'grid', 'table' ), true ) ? $settings['list_layout'] : 'side';
		if ( 'yes' !== $settings['show_panel'] ) {
			$layout = 'side';
		}
		$panel_open = 'overlay' === $layout && 'yes' === ( isset( $settings['overlay_open'] ) ? $settings['overlay_open'] : '' );

		$center = self::parse_coords( isset( $settings['center'] ) ? $settings['center'] : '' );
		$style  = isset( $settings['map_style'] ) ? $settings['map_style'] : 'default';

		$config = array(
			'provider'     => 'osm' === $settings['provider'] ? 'osm' : 'google',
			'osmFallback'  => 'yes' === $settings['osm_fallback'],
			// Load the map script only when the widget is near the screen. Always off inside the Elementor editor.
			// Return false from the imagint_map_lazy_load filter to load maps immediately everywhere.
			'lazy'         => ! $is_edit && (bool) apply_filters( 'imagint_map_lazy_load', true, $this->get_id() ),
			'leafletJs'    => ELEMENTOR_ADDON_URL . 'assets/vendor/leaflet/leaflet.js?ver=1.9.4',
			'leafletCss'   => ELEMENTOR_ADDON_URL . 'assets/vendor/leaflet/leaflet.css?ver=1.9.4',
			'apiKey'       => $api_key,
			'mapType'      => $settings['map_type'],
			'mapStyle'     => ( 'osm' === $settings['provider'] || 'roadmap' === $settings['map_type'] ) ? $style : 'default',
			'customStyle'  => 'custom' === $style ? (string) $settings['custom_style'] : '',
			'fitMode'      => $settings['fit_mode'],
			'center'       => $center,
			'zoom'         => isset( $settings['zoom']['size'] ) ? (int) $settings['zoom']['size'] : 12,
			'focusZoom'    => isset( $settings['focus_zoom']['size'] ) ? (int) $settings['focus_zoom']['size'] : 0,
			'gesture'      => $settings['gesture'],
			'showZoom'     => 'yes' === $settings['show_zoom'],
			'showFull'     => 'yes' === $settings['show_fullscreen'],
			'showMapType'  => 'yes' === $settings['show_maptype'],
			'showStreet'   => 'yes' === $settings['show_streetview'],
			'pinImage'     => ! empty( $settings['pin_image']['url'] ) ? esc_url_raw( $settings['pin_image']['url'] ) : '',
			'autoOpen'     => 'yes' === $settings['auto_open'],
			'directions'   => 'yes' === $settings['show_directions'],
			'directionsText' => (string) $settings['directions_text'],
			'directionsApp'  => isset( $settings['directions_app'] ) && in_array( $settings['directions_app'], array( 'google', 'waze', 'apple', 'osm' ), true ) ? $settings['directions_app'] : 'google',
			'directionsMode' => isset( $settings['directions_mode'] ) && in_array( $settings['directions_mode'], array( 'driving', 'walking', 'transit', 'bicycling' ), true ) ? $settings['directions_mode'] : 'driving',
			'cluster'        => 'yes' === ( isset( $settings['cluster_on'] ) ? $settings['cluster_on'] : 'yes' ),
			'clusterRadius'  => isset( $settings['cluster_radius']['size'] ) ? max( 30, min( 140, (int) $settings['cluster_radius']['size'] ) ) : 60,
			'clusterMin'     => isset( $settings['cluster_min'] ) ? max( 2, min( 20, (int) $settings['cluster_min'] ) ) : 2,
			'clusterMaxZoom' => isset( $settings['cluster_max_zoom']['size'] ) ? max( 8, min( 19, (int) $settings['cluster_max_zoom']['size'] ) ) : 16,
			'clusterLabel'   => __( '%d locations, click to zoom in', 'elementor-addon' ),
			'nearMe'         => 'yes' === ( isset( $settings['near_me'] ) ? $settings['near_me'] : 'yes' ),
			'nearMeText'     => isset( $settings['near_me_text'] ) ? (string) $settings['near_me_text'] : __( 'Near me', 'elementor-addon' ),
			'nearMeClearText' => isset( $settings['near_me_clear_text'] ) ? (string) $settings['near_me_clear_text'] : __( 'Clear location', 'elementor-addon' ),
			'nearMeBusyText' => __( 'Locating...', 'elementor-addon' ),
			'nearCount'      => isset( $settings['near_me_count'] ) ? max( 1, min( 10, (int) $settings['near_me_count'] ) ) : 3,
			'nearOpen'       => 'yes' === ( isset( $settings['near_me_open'] ) ? $settings['near_me_open'] : 'yes' ),
			'nearSort'       => 'yes' === ( isset( $settings['near_me_sort'] ) ? $settings['near_me_sort'] : 'yes' ),
			'unit'           => isset( $settings['distance_unit'] ) && 'mi' === $settings['distance_unit'] ? 'mi' : 'km',
			'unitLabel'      => isset( $settings['distance_unit'] ) && 'mi' === $settings['distance_unit'] ? __( 'mi', 'elementor-addon' ) : __( 'km', 'elementor-addon' ),
			/* translators: %s: distance such as "2.3 km" */
			'awayText'       => __( '%s away', 'elementor-addon' ),
			/* translators: %s: name of the nearest place */
			'nearestText'    => __( 'Nearest: %s', 'elementor-addon' ),
			'youText'        => __( 'You are here', 'elementor-addon' ),
			'msgGeoDenied'   => __( 'Location permission was denied. Allow location access for this site in your browser to use "Near me".', 'elementor-addon' ),
			'msgGeoFailed'   => __( 'Your location could not be found. Please try again.', 'elementor-addon' ),
			'msgGeoInsecure' => __( 'Your browser only shares your location on secure (HTTPS) pages.', 'elementor-addon' ),
			'msgGeoNone'     => __( 'Your browser does not support location.', 'elementor-addon' ),
			'msgNoneNear'    => __( 'No place with a known position is available.', 'elementor-addon' ),
			'closeText'    => (string) $settings['close_text'],
			'layout'       => $layout,
			'closeAfterSelect' => 'yes' === ( isset( $settings['overlay_close_select'] ) ? $settings['overlay_close_select'] : 'yes' ),
			'showListText' => __( 'Show locations list', 'elementor-addon' ),
			'hideListText' => __( 'Hide locations list', 'elementor-addon' ),
			'popupPhoto'   => 'yes' === ( isset( $settings['popup_photo'] ) ? $settings['popup_photo'] : 'yes' ),
			'sheet'        => 'yes' === ( isset( $settings['mobile_sheet'] ) ? $settings['mobile_sheet'] : 'yes' ),
			'highlight'    => 'yes' === ( isset( $settings['search_highlight'] ) ? $settings['search_highlight'] : 'yes' ),
			'lang'         => determine_locale(),
			'msgNoKey'     => __( 'Add a Google Maps API key in Imagint Addons > Settings (or in this widget) to show the map.', 'elementor-addon' ),
			'msgNoPins'    => __( 'No location could be placed on the map. Add coordinates (lat, lng), or check the addresses and that the Geocoding API is enabled for your key.', 'elementor-addon' ),
			'msgOsm'       => __( 'The map could not be loaded. Please check your internet connection and try again.', 'elementor-addon' ),
			'msgAuth'      => __( 'Google Maps could not load. Check that the API key is correct, the Maps JavaScript API is enabled, billing is active and this website is allowed to use the key.', 'elementor-addon' ),
		);

		$classes = 'ml-wrap';
		if ( 'yes' !== $settings['show_labels'] ) {
			$classes .= ' ml-no-labels';
		}
		if ( 'yes' !== $settings['show_panel'] ) {
			$classes .= ' ml-no-panel';
		}
		if ( 'auto' === ( isset( $settings['popup_photo_ratio'] ) ? $settings['popup_photo_ratio'] : '4 / 3' ) ) {
			$classes .= ' ml-pphoto-auto';
		}
		$classes .= ' ml-layout-' . $layout;
		if ( 'overlay' === $layout ) {
			if ( 'left' === ( isset( $settings['overlay_side'] ) ? $settings['overlay_side'] : 'right' ) ) {
				$classes .= ' ml-side-left';
			}
			if ( 'osm' !== $settings['provider'] && 'yes' === $settings['show_fullscreen'] ) {
				$classes .= ' ml-has-fs';
			}
			if ( $panel_open ) {
				$classes .= ' ml-panel-open';
			}
		}
		$panel_dom_id = 'ml-panel-' . $this->get_id();

		$show_panel = 'yes' === $settings['show_panel'];

		// Tooltip photo shape (inline, so changing it in the editor re-renders the widget).
		$pp_rat = isset( $settings['popup_photo_ratio'] ) && preg_match( '/^(auto|\d{1,2} \/ \d{1,2})$/', $settings['popup_photo_ratio'] ) ? $settings['popup_photo_ratio'] : '4 / 3';
		$pp_fit = isset( $settings['popup_photo_fit'] ) && 'contain' === $settings['popup_photo_fit'] ? 'contain' : 'cover';
		$photo_vars = '--ml-pphoto-ratio:' . $pp_rat . ';--ml-pphoto-fit:' . $pp_fit . ';';

		// Photos in the list panel.
		$list_photo_on = $show_panel && 'yes' === ( isset( $settings['list_photo'] ) ? $settings['list_photo'] : 'yes' );
		if ( $list_photo_on ) {
			$lp_pos = isset( $settings['list_photo_position'] ) && in_array( $settings['list_photo_position'], array( 'top', 'left', 'right' ), true ) ? $settings['list_photo_position'] : 'top';
			$lp_fit = isset( $settings['list_photo_fit'] ) && 'contain' === $settings['list_photo_fit'] ? 'contain' : 'cover';
			$lp_rat = isset( $settings['list_photo_ratio'] ) && preg_match( '/^(auto|\d{1,2} \/ \d{1,2})$/', $settings['list_photo_ratio'] ) ? $settings['list_photo_ratio'] : '4 / 3';
			$classes .= ' ml-list-photo ml-lphoto-' . $lp_pos . ( 'auto' === $lp_rat ? ' ml-lphoto-auto' : '' );
			$photo_vars .= '--ml-lphoto-ratio:' . $lp_rat . ';--ml-lphoto-fit:' . $lp_fit . ';';
		}
		$show_chips = $show_panel && 'yes' === ( isset( $settings['show_chips'] ) ? $settings['show_chips'] : '' ) && count( $groups ) > 1;

		if ( empty( $locations ) && ! $is_edit ) {
			if ( current_user_can( 'edit_posts' ) ) {
				echo '<div style="padding:12px 14px;border:1px dashed #9ca3af;border-radius:8px;font-size:13px;color:#6b7280;">'
					. esc_html__( 'Map Locator: add at least one location with a name. (Only visible to logged-in editors.)', 'elementor-addon' )
					. '</div>';
			}
			return;
		}
		?>
		<div class="<?php echo esc_attr( $classes ); ?>"<?php echo '' !== $photo_vars ? ' style="' . esc_attr( $photo_vars ) . '"' : ''; ?>
			data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
			data-locations="<?php echo esc_attr( wp_json_encode( array_values( $locations ) ) ); ?>">

			<div class="ml-map">
				<div class="ml-map-canvas" role="region" aria-label="<?php echo esc_attr( $show_panel && '' !== $settings['panel_title'] ? $settings['panel_title'] : __( 'Map', 'elementor-addon' ) ); ?>"></div>
				<div class="ml-map-msg" hidden></div>
			</div>

			<?php if ( $show_panel && 'overlay' === $layout ) : ?>
				<button type="button" class="ml-toggle" aria-controls="<?php echo esc_attr( $panel_dom_id ); ?>"
					aria-expanded="<?php echo $panel_open ? 'true' : 'false'; ?>"
					aria-label="<?php echo esc_attr( $panel_open ? $config['hideListText'] : $config['showListText'] ); ?>">
					<svg class="ml-ico-open" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z" fill="currentColor"/></svg>
					<svg class="ml-ico-close" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M6.4 5 5 6.4 10.6 12 5 17.6 6.4 19l5.6-5.6 5.6 5.6 1.4-1.4-5.6-5.6L19 6.4 17.6 5 12 10.6 6.4 5z" fill="currentColor"/></svg>
				</button>
			<?php endif; ?>

			<?php if ( $show_panel ) : ?>
				<?php if ( 'overlay' === $layout ) : ?>
					<div class="ml-overlay-clip">
				<?php endif; ?>
				<aside class="ml-panel" id="<?php echo esc_attr( $panel_dom_id ); ?>">
					<div class="ml-panel-inner">
					<?php if ( '' !== trim( (string) $settings['panel_title'] ) ) : ?>
						<h3 class="ml-title"><?php echo esc_html( $settings['panel_title'] ); ?></h3>
					<?php endif; ?>

					<?php if ( 'yes' === $settings['show_search'] || $show_chips ) : ?>
						<div class="ml-tools">
							<?php if ( 'yes' === $settings['show_search'] ) : ?>
								<div class="ml-search">
									<input type="search" class="ml-search-input" autocomplete="off"
										placeholder="<?php echo esc_attr( $settings['search_placeholder'] ); ?>"
										aria-label="<?php echo esc_attr( $settings['search_placeholder'] ); ?>" />
								</div>
							<?php endif; ?>

							<?php if ( $show_chips ) : ?>
								<div class="ml-chips" role="group" aria-label="<?php esc_attr_e( 'Filter by category', 'elementor-addon' ); ?>">
									<button type="button" class="ml-chip ml-chip-active" data-cat="" aria-pressed="true"><?php echo esc_html( $settings['chips_all_label'] ); ?></button>
									<?php
									$chip_i = 0;
									foreach ( array_keys( $groups ) as $chip_name ) :
										if ( '' === (string) $chip_name ) {
											++$chip_i;
											continue;
										}
										?>
										<button type="button" class="ml-chip" data-cat="<?php echo esc_attr( $chip_i ); ?>" aria-pressed="false"><?php echo esc_html( $chip_name ); ?></button>
										<?php
										++$chip_i;
									endforeach;
									?>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<div class="ml-list">
						<?php if ( 'table' === $layout ) : ?>
							<div class="ml-table-head" aria-hidden="true">
								<?php if ( $list_photo_on ) : ?><span></span><?php endif; ?>
								<span><?php echo esc_html( $settings['th_name'] ); ?></span>
								<span><?php echo esc_html( $settings['th_address'] ); ?></span>
								<span><?php echo esc_html( $settings['th_phone'] ); ?></span>
								<span><?php echo esc_html( $settings['th_hours'] ); ?></span>
							</div>
						<?php endif; ?>
						<?php
						$cat_i = -1;
						foreach ( $groups as $category => $ids ) :
							++$cat_i;
							?>
							<section class="ml-cat" data-cat="<?php echo esc_attr( $cat_i ); ?>">
								<?php if ( '' !== (string) $category ) : ?>
									<h4 class="ml-cat-title"><?php echo esc_html( $category ); ?></h4>
								<?php endif; ?>
								<ul class="ml-items">
									<?php foreach ( $ids as $id ) : ?>
										<?php $loc = $locations[ $id ]; ?>
										<li>
											<button type="button" class="ml-item<?php echo $list_photo_on && $loc['listPhoto'] && '' !== $loc['image'] ? ' ml-has-photo' : ''; ?>" data-id="<?php echo esc_attr( $id ); ?>" data-cat="<?php echo esc_attr( $cat_i ); ?>"
												data-search="<?php echo esc_attr( strtolower( $loc['name'] . ' ' . $loc['address'] . ' ' . $category . ' ' . $loc['phone'] ) ); ?>">
												<?php if ( $list_photo_on && $loc['listPhoto'] && '' !== $loc['image'] ) : ?>
													<span class="ml-item-photo"><img src="<?php echo esc_url( $loc['image'] ); ?>" alt="" loading="lazy" decoding="async" /></span>
												<?php elseif ( $list_photo_on && 'table' === $layout ) : ?>
													<span class="ml-item-photo ml-item-photo-empty" aria-hidden="true"></span>
												<?php endif; ?>
												<span class="ml-item-icon" aria-hidden="true">
													<?php
													if ( ! empty( $settings['item_icon']['value'] ) ) {
														Icons_Manager::render_icon( $settings['item_icon'], array( 'aria-hidden' => 'true' ) );
													}
													?>
												</span>
												<span class="ml-item-text">
													<strong class="ml-item-name"><?php echo esc_html( $loc['name'] ); ?></strong>
													<?php if ( '' !== $loc['address'] || 'table' === $layout ) : ?>
														<span class="ml-item-addr"><?php echo nl2br( esc_html( $loc['address'] ) ); ?></span>
													<?php endif; ?>
													<span class="ml-item-phone"><?php echo esc_html( $loc['phone'] ); ?></span>
													<span class="ml-item-hours"><?php echo esc_html( $loc['hours'] ); ?></span>
												</span>
											</button>
										</li>
									<?php endforeach; ?>
								</ul>
							</section>
						<?php endforeach; ?>

						<?php if ( 'yes' === $settings['show_search'] ) : ?>
							<p class="ml-empty" hidden><?php echo esc_html( $settings['empty_text'] ); ?></p>
						<?php endif; ?>
					</div>
					</div>
				</aside>
				<?php if ( 'overlay' === $layout ) : ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
