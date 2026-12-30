<?php
/**
 * Loop AJAX
 *
 * Serves the next page of a Loop Grid for "Load More" and "Infinite Scroll".
 *
 * The browser only sends WHICH widget to render (page ID + widget ID) and the
 * page number. The widget's settings are always read from the saved Elementor
 * data on the server, never from the request, so a visitor can't change the
 * query. Only published, non-password posts are ever returned.
 *
 * It's a read-only public endpoint, so it uses no nonce. That keeps it working
 * on cached pages, where a nonce would expire.
 *
 * Responses for logged-out visitors are kept in a short transient so a busy
 * page doesn't run the same WP_Query + template render for every visitor. The
 * cache is dropped whenever content changes (see invalidate_cache()), and is
 * never used for logged-in users, password-protected or non-public pages, or
 * random-order loops. The lookup happens before Elementor's page data is loaded,
 * so a cache hit costs one transient read (the key follows the page's last
 * modified time instead of a hash of the widget settings).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Loop_Ajax {

	const ACTION = 'imagint_loop_page';

	/** Option holding the cache "generation". Changing it makes every cached response unreachable. */
	const CACHE_VERSION_OPTION = 'imagint_loop_cache_ver';

	/** Transient name prefix. */
	const CACHE_PREFIX = 'imagint_loop_';

	/** Most terms a filter may combine and still be cached (stops visitors from filling the cache with endless combinations). */
	const CACHE_MAX_TERMS = 3;

	/** Set when content changed during this request; the version is bumped once, on shutdown. */
	private static $cache_dirty = false;

	/** WooCommerce sort keys the loop query hands to WooCommerce's own ordering (price, sales, rating). */
	public static function wc_order_keys() {
		return array( 'price', 'popularity', 'rating' );
	}

	/**
	 * Sort choices the Loop Dropdown Filter can ask for.
	 * key => array( label, orderby, order, WooCommerce "orderby" value or '' ). The key is what the browser sends.
	 * The 4th value is what a reloading Shop page puts in ?orderby= (empty = no Shop equivalent).
	 * Price / popularity / rating only exist when WooCommerce is active.
	 */
	public static function sort_options() {
		$options = array(
			'date_desc'     => array( __( 'Newest to oldest', 'elementor-addon' ), 'date', 'DESC', 'date' ),
			'date_asc'      => array( __( 'Oldest to newest', 'elementor-addon' ), 'date', 'ASC', '' ),
			'title_asc'     => array( __( 'Title A to Z', 'elementor-addon' ), 'title', 'ASC', '' ),
			'title_desc'    => array( __( 'Title Z to A', 'elementor-addon' ), 'title', 'DESC', '' ),
			'modified_desc' => array( __( 'Recently updated', 'elementor-addon' ), 'modified', 'DESC', '' ),
			'comments_desc' => array( __( 'Most commented', 'elementor-addon' ), 'comment_count', 'DESC', '' ),
		);

		if ( class_exists( 'WooCommerce' ) ) {
			$options['price_asc']       = array( __( 'Price: low to high', 'elementor-addon' ), 'price', 'ASC', 'price' );
			$options['price_desc']      = array( __( 'Price: high to low', 'elementor-addon' ), 'price', 'DESC', 'price-desc' );
			$options['popularity_desc'] = array( __( 'Popularity (best selling)', 'elementor-addon' ), 'popularity', 'DESC', 'popularity' );
			$options['rating_desc']     = array( __( 'Average rating', 'elementor-addon' ), 'rating', 'DESC', 'rating' );
		}

		return $options;
	}

	public function init() {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( $this, 'handle' ) );

		// Drop cached responses whenever something a loop could show has changed.
		add_action( 'wp_after_insert_post', array( __CLASS__, 'invalidate_post' ), 10, 1 );
		add_action( 'save_post', array( __CLASS__, 'invalidate_post' ), 10, 1 ); // WordPress < 5.6 has no wp_after_insert_post.
		add_action( 'deleted_post', array( __CLASS__, 'invalidate_post' ), 10, 1 );
		add_action( 'trashed_post', array( __CLASS__, 'invalidate_post' ), 10, 1 );
		add_action( 'untrashed_post', array( __CLASS__, 'invalidate_post' ), 10, 1 );
		add_action( 'wp_update_comment_count', array( __CLASS__, 'invalidate_post' ), 10, 1 );
		add_action( 'set_object_terms', array( __CLASS__, 'invalidate_cache' ), 10, 0 );
		add_action( 'created_term', array( __CLASS__, 'invalidate_cache' ), 10, 0 );
		add_action( 'edited_term', array( __CLASS__, 'invalidate_cache' ), 10, 0 );
		add_action( 'delete_term', array( __CLASS__, 'invalidate_cache' ), 10, 0 );
		add_action( 'elementor/document/after_save', array( __CLASS__, 'invalidate_cache' ), 10, 0 );
		add_action( 'added_post_meta', array( __CLASS__, 'invalidate_thumbnail_meta' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'invalidate_thumbnail_meta' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'invalidate_thumbnail_meta' ), 10, 3 );
	}

	/* ------------------------------------------------------------
	 * Response cache
	 * ---------------------------------------------------------- */

	/** Post saved / deleted / trashed / commented: ignore revisions and autosaves, then drop the cache. */
	public static function invalidate_post( $post_id = 0 ) {
		if ( $post_id && ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) ) {
			return;
		}
		self::invalidate_cache();
	}

	/** Only the featured image meta matters to a loop card; other meta changes (view counters, etc.) are ignored. */
	public static function invalidate_thumbnail_meta( $meta_id, $object_id, $meta_key ) {
		if ( '_thumbnail_id' === $meta_key ) {
			self::invalidate_post( $object_id );
		}
	}

	/**
	 * Throw away every cached loop response.
	 *
	 * The version is bumped once, on shutdown, so a bulk import that saves
	 * thousands of posts costs one option write, not thousands.
	 */
	public static function invalidate_cache() {
		if ( self::$cache_dirty ) {
			return;
		}
		self::$cache_dirty = true;
		add_action( 'shutdown', array( __CLASS__, 'bump_cache_version' ) );
	}

	public static function bump_cache_version() {
		self::$cache_dirty = false;
		update_option( self::CACHE_VERSION_OPTION, (string) microtime( true ), true );
	}

	/**
	 * Seconds to keep a response. 0 turns the cache off.
	 *
	 * Filter: imagint_loop_ajax_cache_ttl( int $ttl, int $post_id, string $widget_id ).
	 * `add_filter( 'imagint_loop_ajax_cache_ttl', '__return_zero' );` disables it.
	 */
	private function cache_ttl( $post_id, $widget_id ) {
		// Default comes from Imagint Addons > Settings > Performance; the filter can still override it.
		$default = 5 * MINUTE_IN_SECONDS;
		if ( class_exists( 'Admin_Menu' ) ) {
			$settings = Admin_Menu::get_settings();
			$default  = (int) $settings['loop_cache_ttl'];
		}
		$ttl = (int) apply_filters( 'imagint_loop_ajax_cache_ttl', $default, $post_id, $widget_id );
		return max( 0, $ttl );
	}

	/**
	 * Transient name for one exact request, or '' when this request must not be cached.
	 *
	 * Everything that changes the output is part of the name: the page's last
	 * modified time (saving the page in Elementor changes it, so edited widget
	 * settings never serve an old response), widget, page number, filter, sort,
	 * context post, language and plugin version.
	 *
	 * It does not need the widget's settings, so it can be checked before
	 * Elementor's saved data is loaded. Random-order loops are kept out of the
	 * cache when a response is stored (see is_random_order()).
	 */
	private function cache_key( $post, $widget_id, $page, $ctx, $full, $tax, array $term_ids, $term_rel, $sort, array $pf = array(), array $facets = array(), $counts_only = false, $mf_doc = 0, $mf_id = '', array $mf_keys = array() ) {
		// Logged-in users can see private content / user-specific dynamic tags.
		if ( is_user_logged_in() || 'publish' !== $post->post_status ) {
			return '';
		}

		// An unknown context post would let a visitor mint endless cache entries.
		if ( $ctx && 'publish' !== get_post_status( $ctx ) ) {
			return '';
		}

		// Same reason: don't cache huge term combinations.
		if ( count( $term_ids ) > self::CACHE_MAX_TERMS || count( $mf_keys ) > self::CACHE_MAX_TERMS ) {
			return '';
		}
		sort( $term_ids );
		sort( $mf_keys );

		// A price range can be any number, so such a response is never stored.
		if ( $pf && ! Imagint_Product_Filter::is_cacheable( $pf ) ) {
			return '';
		}

		$parts = array(
			get_option( self::CACHE_VERSION_OPTION, '0' ),
			ELEMENTOR_ADDON_VERSION,
			determine_locale(),
			(int) $post->ID,
			(string) $widget_id,
			(string) $post->post_modified_gmt,
			(int) $page,
			(int) $ctx,
			$full ? 1 : 0,
			(string) $tax,
			$term_ids,
			(string) $term_rel,
			(string) $sort,
			$pf,
			$facets,
			$counts_only ? 1 : 0,
			(int) $mf_doc,
			(string) $mf_id,
			$mf_keys,
		);

		return self::CACHE_PREFIX . md5( wp_json_encode( $parts ) );
	}

	/** True when the visitor may read this post: published and not behind a password, or one they can read as a logged-in user. */
	public static function ctx_is_readable( $ctx ) {
		$ctx_post = get_post( (int) $ctx );
		if ( ! $ctx_post || post_password_required( $ctx_post ) ) {
			return false;
		}
		return 'publish' === $ctx_post->post_status || current_user_can( 'read_post', (int) $ctx );
	}

	/** A random order must stay random, so such a response is never stored (unless a sort choice overrides it). */
	private function is_random_order( array $data, $sort ) {
		$orderby = isset( $data['settings']['loop_orderby'] ) ? $data['settings']['loop_orderby'] : 'date';
		return 'rand' === $orderby && '' === $sort;
	}

	/** Tell whoever is debugging whether the response came from the cache. */
	private function cache_header( $state ) {
		if ( ! headers_sent() ) {
			header( 'X-Imagint-Loop-Cache: ' . $state );
		}
	}

	/** Find a widget by ID anywhere in Elementor's saved element tree. */
	private function find_element( array $elements, $id ) {
		foreach ( $elements as $element ) {
			if ( isset( $element['id'] ) && (string) $element['id'] === (string) $id ) {
				return $element;
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$found = $this->find_element( $element['elements'], $id );
				if ( $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * The meta_query clause for the choices a visitor picked in a Loop Taxonomy Filter set to "ACF / custom field".
	 *
	 * Only the widget ID and short choice keys come from the browser. The page the filter is saved in must be
	 * readable by the visitor, the widget must really be a Loop Taxonomy Filter in field mode, and every key must
	 * match one of the choices that widget offers.
	 *
	 * @return array|null null when anything does not check out.
	 */
	private function field_filter_clause( $doc_id, $filter_id, array $keys ) {
		if ( ! $doc_id || '' === $filter_id ) {
			return null;
		}
		$doc_post = get_post( $doc_id );
		if ( ! $doc_post || post_password_required( $doc_post ) ) {
			return null;
		}
		if ( 'publish' !== $doc_post->post_status && ! current_user_can( 'read_post', $doc_id ) ) {
			return null;
		}

		$document = \Elementor\Plugin::$instance->documents->get( $doc_id );
		if ( ! $document ) {
			return null;
		}

		$element = $this->find_element( (array) $document->get_elements_data(), $filter_id );
		if ( ! $element || ! isset( $element['elType'], $element['widgetType'] ) || 'widget' !== $element['elType'] || 'imagint_loop_filter' !== $element['widgetType'] ) {
			return null;
		}

		$settings = ( isset( $element['settings'] ) && is_array( $element['settings'] ) ) ? $element['settings'] : array();
		if ( ! isset( $settings['filter_by'] ) || 'field' !== $settings['filter_by'] ) {
			return null;
		}

		$definition = Imagint_Loop_Field_Filter::definition( $settings );
		if ( ! $definition ) {
			return null;
		}

		$multi    = isset( $settings['multi_select'] ) && 'yes' === $settings['multi_select'];
		$relation = ( isset( $settings['multi_relation'] ) && 'and' === $settings['multi_relation'] ) ? 'AND' : 'OR';
		if ( ! $multi ) {
			$keys = array_slice( $keys, 0, 1 );
		}

		return Imagint_Loop_Field_Filter::clause( $definition, $keys, $relation );
	}

	/** Throw away anything printed so far (PHP notices, theme output) so the JSON stays valid. */
	private function clean_output( $level ) {
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}
	}

	private function fail( $level, $message, $status = 400, $detail = '' ) {
		$this->clean_output( $level );
		$payload = array( 'message' => $message );
		if ( $detail && ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || current_user_can( 'manage_options' ) ) ) {
			$payload['detail'] = $detail;
		}
		wp_send_json_error( $payload, $status );
	}

	private function done( $level, $data ) {
		$this->clean_output( $level );
		wp_send_json_success( $data );
	}

	public function handle() {
		$level = ob_get_level();
		ob_start();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- read-only public endpoint, see the class comment.
		$post_id   = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		$widget_id = isset( $_POST['widget_id'] ) ? sanitize_key( wp_unslash( $_POST['widget_id'] ) ) : '';
		$page      = isset( $_POST['page'] ) ? absint( wp_unslash( $_POST['page'] ) ) : 0;
		$ctx       = isset( $_POST['ctx'] ) ? absint( wp_unslash( $_POST['ctx'] ) ) : 0;
		// "full" = the Loop Taxonomy Filter asks for the whole widget again (page 1).
		// "counts" = the Product Filters widget only wants the option counts (no markup).
		$mode_in     = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
		$counts_only = ( 'counts' === $mode_in );
		$full        = ( 'full' === $mode_in || $counts_only );
		$tax       = isset( $_POST['tax'] ) ? sanitize_key( wp_unslash( $_POST['tax'] ) ) : '';
		// One term id, or several separated by commas (the multi-select filter).
		$term_raw  = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
		$term_ids  = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $term_raw ) ) ) ) ), 0, 20 );
		$term_rel  = ( isset( $_POST['rel'] ) && 'and' === sanitize_key( wp_unslash( $_POST['rel'] ) ) ) ? 'AND' : 'OR';
		$sort      = isset( $_POST['sort'] ) ? sanitize_key( wp_unslash( $_POST['sort'] ) ) : '';
		// Price, attributes, stock and sale from the Product Filters widget (JSON). Cleaned up before anything uses it.
		$pf        = isset( $_POST['pf'] ) ? Imagint_Product_Filter::normalize( (string) wp_unslash( $_POST['pf'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded and whitelisted in normalize().
		// Attributes the Product Filters widget wants a product count for (JSON list, whitelisted in normalize_facets()).
		$facets    = isset( $_POST['pf_facets'] ) ? Imagint_Product_Filter::normalize_facets( (string) wp_unslash( $_POST['pf_facets'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		// An ACF / custom field filter (Loop Taxonomy Filter, field mode): which filter widget (and the page it is saved in)
		// plus the short keys of the choices. The field and the allowed values are read from that widget's saved settings.
		$mf_doc  = isset( $_POST['mf_doc'] ) ? absint( wp_unslash( $_POST['mf_doc'] ) ) : 0;
		$mf_id   = isset( $_POST['mf_id'] ) ? sanitize_key( wp_unslash( $_POST['mf_id'] ) ) : '';
		$mf_raw  = isset( $_POST['mf'] ) ? sanitize_text_field( wp_unslash( $_POST['mf'] ) ) : '';
		$mf_keys = array();
		foreach ( explode( ',', $mf_raw ) as $mf_key ) {
			$mf_key = strtolower( trim( $mf_key ) );
			if ( preg_match( '/^[a-f0-9]{8}$/', $mf_key ) ) {
				$mf_keys[] = $mf_key;
			}
		}
		$mf_keys = array_slice( array_values( array_unique( $mf_keys ) ), 0, Imagint_Loop_Field_Filter::MAX_SELECTED );
		// phpcs:enable

		if ( ! $post_id || '' === $widget_id || $page < ( $full ? 1 : 2 ) || $page > 500 ) {
			$this->fail( $level, 'bad_request', 400 );
		}

		$post = get_post( $post_id );
		if ( ! $post || post_password_required( $post ) ) {
			$this->fail( $level, 'not_found', 404 );
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post_id ) ) {
			$this->fail( $level, 'forbidden', 403 );
		}

		// The page the widget sits on (ctx) feeds "related", "current" and "exclude current" loops. A visitor must not be able
		// to point it at a draft, private or password-protected post and learn from the result what that post is tagged with.
		if ( $ctx && ! self::ctx_is_readable( $ctx ) ) {
			$this->fail( $level, 'forbidden', 403 );
		}

		// Serve a recent identical response without loading the page's Elementor data, building the widget or running the query.
		// Only a response that passed every check below is ever stored, so a hit does not need them again.
		$cache_key = '';
		if ( $this->cache_ttl( $post_id, $widget_id ) > 0 ) {
			$cache_key = $this->cache_key( $post, $widget_id, $page, $ctx, $full, $tax, $term_ids, $term_rel, $sort, $pf, $facets, $counts_only, $mf_doc, $mf_id, $mf_keys );
		}
		if ( '' !== $cache_key ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) && isset( $cached['html'] ) ) {
				$this->cache_header( 'HIT' );
				$this->done( $level, $cached );
			}
		}

		if ( ! class_exists( '\Elementor\Plugin' ) || ! class_exists( '\Elementor\Widget_Base' ) ) {
			$this->fail( $level, 'no_elementor', 500 );
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document ) {
			$this->fail( $level, 'not_found', 404 );
		}

		$data = $this->find_element( (array) $document->get_elements_data(), $widget_id );

		// Only our two loop widgets can be asked for, never any other widget.
		$widgets = array(
			'imagint_loop_grid'     => array( 'Elementor_Loop_Grid_Widget', 'loop-grid-widget.php' ),
			'imagint_loop_carousel' => array( 'Elementor_Loop_Carousel_Widget', 'loop-carousel-widget.php' ),
		);
		$type    = ( $data && isset( $data['widgetType'] ) ) ? (string) $data['widgetType'] : '';

		if ( ! $data || ( isset( $data['elType'] ) ? 'widget' !== $data['elType'] : true ) || ! isset( $widgets[ $type ] ) ) {
			$this->fail( $level, 'not_found', 404 );
		}

		// "Load more" pages only exist for the grid.
		if ( ! $full && 'imagint_loop_grid' !== $type ) {
			$this->fail( $level, 'bad_request', 400 );
		}

		require_once ELEMENTOR_ADDON_PATH . 'includes/class-base-widget.php';
		require_once ELEMENTOR_ADDON_PATH . 'includes/trait-loop-query.php';
		require_once ELEMENTOR_ADDON_PATH . 'widgets/' . $widgets[ $type ][1];

		$class = '\\' . $widgets[ $type ][0];
		if ( ! class_exists( $class ) ) {
			$this->fail( $level, 'no_widget', 500 );
		}

		try {
			// Elementor throws when a full widget instance is built without an $args array.
			$widget = new $class( $data, array() );

			// Optional taxonomy filter. An unknown / non-public taxonomy or a missing term is refused.
			if ( $term_ids && ! $widget->set_loop_filter( $tax, $term_ids, $term_rel ) ) {
				$this->fail( $level, 'bad_filter', 400, sprintf( 'taxonomy "%1$s" / terms %2$s were refused (not public, or a term does not exist).', $tax, implode( ',', $term_ids ) ) );
			}

			// Optional ACF / custom field filter. The field and its allowed values come from the filter widget's saved settings.
			if ( $mf_keys ) {
				$mf_clause = $this->field_filter_clause( $mf_doc, $mf_id, $mf_keys );
				if ( ! $mf_clause ) {
					$this->fail( $level, 'bad_filter', 400, 'The field filter widget was not found, is not in field mode, or none of the choices is allowed.' );
				}
				$widget->set_loop_field_filter(
					$mf_clause,
					array(
						'doc'  => $mf_doc,
						'id'   => $mf_id,
						'keys' => implode( ',', $mf_keys ),
					)
				);
			}

			// Optional sort order from the Loop Dropdown Filter (only the keys in sort_options() are accepted).
			if ( '' !== $sort && ! $widget->set_loop_sort( $sort ) ) {
				$this->fail( $level, 'bad_filter', 400, sprintf( 'sort "%s" is not a known sort option.', $sort ) );
			}

			// Optional price / attribute / stock / sale filter from the Product Filters widget.
			if ( $pf ) {
				$widget->set_loop_product_filter( $pf );
			}

			if ( $full ) {
				$result = $widget->render_filtered_for_ajax( $post_id, $ctx, $facets, $counts_only );
			} else {
				$result = $widget->render_page_for_ajax( $page, $ctx );
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
				error_log( 'Elementor Addon loop AJAX: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			$this->fail( $level, 'server_error', 500, $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' );
		}

		if ( $counts_only && empty( $result['counts'] ) ) {
			$this->fail( $level, 'no_counts', 400, 'No attribute counts were asked for, or the list is too large to count.' );
		}
		if ( $full && ! $counts_only && '' === trim( (string) $result['html'] ) ) {
			$this->fail( $level, 'empty_render', 500, 'The widget rendered nothing.' );
		}

		// Keep it for next time. Empty pages (page number past the end) are never stored.
		// A per-visitor list (Recently viewed) must never be stored: the next visitor would get this visitor's products.
		$visitor = isset( $data['settings']['loop_source'] ) && in_array( $data['settings']['loop_source'], $class::loop_visitor_sources(), true );

		$has_output = $counts_only ? ! empty( $result['counts'] ) : '' !== trim( (string) $result['html'] );
		if ( '' !== $cache_key && ! $visitor && ! $this->is_random_order( $data, $sort ) && $has_output ) {
			set_transient( $cache_key, $result, $this->cache_ttl( $post_id, $widget_id ) );
			$this->cache_header( 'MISS' );
		}

		$this->done( $level, $result );
	}
}
