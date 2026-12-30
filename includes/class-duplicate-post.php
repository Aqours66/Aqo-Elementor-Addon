<?php
/**
 * Duplicate posts, pages and custom post types
 *
 * Adds a "Duplicate" link to the list of every post type (posts, pages and custom post types), a "Duplicate"
 * bulk action, and a "Duplicate this" link in the classic editor's Publish box.
 *
 * What is copied: title, content, excerpt, parent, menu order, comment / ping settings, every custom field
 * (so Elementor layouts, ACF fields, SEO fields and the featured image come along), and every category / tag /
 * custom taxonomy term. Elementor's generated CSS is not copied; Elementor builds it again on first view.
 *
 * What is not copied: comments, revisions, attachments (the featured image is shared, not duplicated),
 * the slug (WordPress makes a new one from the title) and the publish date (the copy is dated now).
 *
 * Settings (Imagint Addons > Settings > General > "Duplicate posts & pages"), stored in the plugin settings:
 *   dup_enabled  'yes' | ''
 *   dup_off      comma list of post types that do NOT get the link (empty = every supported type)
 *   dup_status   draft | pending | same   (status of the copy)
 *   dup_suffix   text added to the title of the copy, '' for none
 *   dup_after    list | edit              (where to go after duplicating one post)
 *
 * Filters: imagint_duplicate_excluded_types, imagint_duplicate_skip_meta, imagint_duplicate_post_args.
 * Action:  imagint_duplicate_post_done( $new_id, $original_post ).
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Duplicate_Post {

	/** admin-post.php action of the single "Duplicate" link. */
	const ACTION = 'imagint_duplicate_post';

	/** Bulk action name. */
	const BULK = 'imagint_duplicate';

	/** Query args that carry the result back to the list (single copy: new post ID; bulk: how many). */
	const ARG_ONE  = 'imagint_duplicated';
	const ARG_MANY = 'imagint_duplicated_count';

	public static function init() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_single' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 20, 2 );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_actions' ), 20, 2 );
		add_action( 'admin_init', array( __CLASS__, 'register_bulk' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'post_submitbox_start', array( __CLASS__, 'submitbox_link' ) );
	}

	/* ------------------------------------------------------------
	 * Which post types
	 * ---------------------------------------------------------- */

	/** Post types that never get a Duplicate link (WooCommerce has its own for products). */
	private static function excluded() {
		$skip = array(
			'attachment',
			'revision',
			'nav_menu_item',
			'custom_css',
			'customize_changeset',
			'oembed_cache',
			'user_request',
			'wp_template',
			'wp_template_part',
			'wp_global_styles',
			'wp_navigation',
			'wp_font_family',
			'wp_font_face',
			'product',
			'product_variation',
			'shop_order',
			'shop_order_refund',
			'shop_coupon',
			'shop_subscription',
			'imagint_submission',
		);
		return (array) apply_filters( 'imagint_duplicate_excluded_types', $skip );
	}

	/**
	 * Every post type that can have the link, switched on or off. name => plural label.
	 *
	 * @return array
	 */
	public static function all_types() {
		$out  = array();
		$skip = self::excluded();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $name => $obj ) {
			if ( in_array( $name, $skip, true ) ) {
				continue;
			}
			$out[ $name ] = ! empty( $obj->labels->name ) ? $obj->labels->name : $name;
		}
		return $out;
	}

	/** True when the feature is on. */
	public static function is_enabled() {
		$s = Admin_Menu::get_settings();
		return isset( $s['dup_enabled'] ) && 'yes' === $s['dup_enabled'];
	}

	/**
	 * The post types that currently get the link (all types minus the ones switched off).
	 *
	 * @return array name => label
	 */
	public static function supported_types() {
		if ( ! self::is_enabled() ) {
			return array();
		}
		$s   = Admin_Menu::get_settings();
		$off = array_filter( array_map( 'sanitize_key', explode( ',', (string) $s['dup_off'] ) ) );
		return array_diff_key( self::all_types(), array_flip( $off ) );
	}

	/**
	 * May the current user duplicate this post?
	 *
	 * @param WP_Post $post Post.
	 * @return bool
	 */
	public static function can_duplicate( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		if ( in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
			return false;
		}
		if ( ! array_key_exists( $post->post_type, self::supported_types() ) ) {
			return false;
		}
		$obj = get_post_type_object( $post->post_type );
		if ( ! $obj ) {
			return false;
		}
		return current_user_can( 'edit_post', $post->ID ) && current_user_can( $obj->cap->create_posts );
	}

	/** Address of the single "Duplicate" link (carries its own nonce). */
	public static function link( $post_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'post'   => (int) $post_id,
				),
				admin_url( 'admin-post.php' )
			),
			'imagint_duplicate_' . (int) $post_id
		);
	}

	/* ------------------------------------------------------------
	 * Where the link shows
	 * ---------------------------------------------------------- */

	/** Row action under each title in the list (posts, pages, custom post types). */
	public static function row_actions( $actions, $post ) {
		if ( ! self::can_duplicate( $post ) ) {
			return $actions;
		}
		// Another plugin already added its own Duplicate / Clone link: do not show two.
		foreach ( array( 'clone', 'duplicate', 'duplicate_post', 'edit_as_new_draft', 'rd_duplicate' ) as $key ) {
			if ( isset( $actions[ $key ] ) ) {
				return $actions;
			}
		}

		$link = sprintf(
			'<a href="%s" aria-label="%s">%s</a>',
			esc_url( self::link( $post->ID ) ),
			/* translators: %s: post title */
			esc_attr( sprintf( __( 'Duplicate &#8220;%s&#8221;', 'elementor-addon' ), get_the_title( $post ) ) ),
			esc_html__( 'Duplicate', 'elementor-addon' )
		);

		// Put it after Quick Edit (or Edit), before Trash.
		$out    = array();
		$placed = false;
		$anchor = isset( $actions['inline hide-if-no-js'] ) ? 'inline hide-if-no-js' : 'edit';
		foreach ( $actions as $key => $html ) {
			$out[ $key ] = $html;
			if ( $key === $anchor ) {
				$out['imagint_duplicate'] = $link;
				$placed                   = true;
			}
		}
		if ( ! $placed ) {
			$out['imagint_duplicate'] = $link;
		}
		return $out;
	}

	/** "Duplicate this" in the Publish box of the classic editor. */
	public static function submitbox_link( $post = null ) {
		$post = $post ? $post : get_post();
		if ( ! self::can_duplicate( $post ) ) {
			return;
		}
		printf(
			'<div id="imagint-duplicate-action" style="padding:6px 0 0"><a href="%s">%s</a></div>',
			esc_url( self::link( $post->ID ) ),
			esc_html__( 'Duplicate this', 'elementor-addon' )
		);
	}

	/** "Duplicate" in the Bulk actions menu of every supported list. */
	public static function register_bulk() {
		foreach ( array_keys( self::supported_types() ) as $type ) {
			add_filter( "bulk_actions-edit-{$type}", array( __CLASS__, 'bulk_menu' ) );
			add_filter( "handle_bulk_actions-edit-{$type}", array( __CLASS__, 'handle_bulk' ), 10, 3 );
		}
	}

	public static function bulk_menu( $actions ) {
		$actions[ self::BULK ] = __( 'Duplicate', 'elementor-addon' );
		return $actions;
	}

	public static function handle_bulk( $redirect_to, $action, $post_ids ) {
		if ( self::BULK !== $action ) {
			return $redirect_to;
		}
		$redirect_to = remove_query_arg( array( self::ARG_ONE, self::ARG_MANY ), $redirect_to );
		$done        = 0;
		foreach ( array_map( 'absint', (array) $post_ids ) as $id ) {
			if ( $id && ! is_wp_error( self::duplicate( $id ) ) ) {
				$done++;
			}
		}
		return add_query_arg( self::ARG_MANY, $done, $redirect_to );
	}

	/* ------------------------------------------------------------
	 * The copy
	 * ---------------------------------------------------------- */

	/** Single "Duplicate" link was clicked. */
	public static function handle_single() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'imagint_duplicate_' . $id );

		$new = self::duplicate( $id );
		if ( is_wp_error( $new ) ) {
			wp_die( esc_html( $new->get_error_message() ), '', array( 'response' => 403, 'back_link' => true ) );
		}

		$s = Admin_Menu::get_settings();
		if ( 'edit' === $s['dup_after'] ) {
			$to = get_edit_post_link( $new, 'raw' );
			if ( $to ) {
				wp_safe_redirect( $to );
				exit;
			}
		}

		// Back to the list the person clicked in, with a notice.
		$back = wp_get_referer();
		if ( ! $back ) {
			$type = get_post_type( $new );
			$back = admin_url( 'post' === $type ? 'edit.php' : 'edit.php?post_type=' . $type );
		}
		$back = remove_query_arg( array( self::ARG_ONE, self::ARG_MANY, 'trashed', 'untrashed', 'deleted', 'ids', 'message' ), $back );
		wp_safe_redirect( add_query_arg( self::ARG_ONE, $new, $back ) );
		exit;
	}

	/**
	 * Make a copy of one post.
	 *
	 * @param int $id Original post ID.
	 * @return int|WP_Error New post ID.
	 */
	public static function duplicate( $id ) {
		global $wpdb;

		$post = get_post( (int) $id );
		if ( ! $post ) {
			return new WP_Error( 'imagint_dup_missing', __( 'The post to duplicate was not found.', 'elementor-addon' ) );
		}
		if ( ! self::can_duplicate( $post ) ) {
			return new WP_Error( 'imagint_dup_forbidden', __( 'You are not allowed to duplicate this.', 'elementor-addon' ) );
		}

		$s   = Admin_Menu::get_settings();
		$obj = get_post_type_object( $post->post_type );

		// Status of the copy: a draft unless the setting says otherwise, and never more than the person may publish.
		$status = 'draft';
		if ( 'pending' === $s['dup_status'] ) {
			$status = 'pending';
		} elseif ( 'same' === $s['dup_status'] && ! in_array( $post->post_status, array( 'future', 'inherit' ), true ) ) {
			$status = $post->post_status;
			if ( in_array( $status, array( 'publish', 'private' ), true ) && ! current_user_can( $obj->cap->publish_posts ) ) {
				$status = 'draft';
			}
		}

		$suffix = trim( (string) $s['dup_suffix'] );
		$title  = trim( $post->post_title . ( '' !== $suffix ? ' ' . $suffix : '' ) );

		$args = array(
			'post_type'             => $post->post_type,
			'post_status'           => $status,
			'post_title'            => $title,
			'post_content'          => $post->post_content,
			'post_content_filtered' => $post->post_content_filtered,
			'post_excerpt'          => $post->post_excerpt,
			'post_parent'           => $post->post_parent,
			'menu_order'            => $post->menu_order,
			'comment_status'        => $post->comment_status,
			'ping_status'           => $post->ping_status,
			'post_password'         => $post->post_password,
			'post_author'           => get_current_user_id(),
		);
		$args = apply_filters( 'imagint_duplicate_post_args', $args, $post );

		// wp_insert_post() expects slashed data.
		$new = wp_insert_post( wp_slash( $args ), true );
		if ( is_wp_error( $new ) ) {
			return $new;
		}

		// Custom fields, copied as they are stored (serialized values and Elementor's JSON stay untouched).
		$skip = array(
			'_edit_lock',
			'_edit_last',
			'_wp_old_slug',
			'_wp_old_date',
			'_wp_trash_meta_status',
			'_wp_trash_meta_time',
			'_wp_desired_post_slug',
			'_pingme',
			'_encloseme',
			'_elementor_css',
			'_elementor_element_cache',
			'_elementor_page_assets',
		);
		$skip = array_values( array_filter( array_map( 'strval', (array) apply_filters( 'imagint_duplicate_skip_meta', $skip, $post ) ) ) );

		$where  = 'post_id = %d AND meta_key NOT LIKE %s';
		$params = array( (int) $new, (int) $post->ID, $wpdb->esc_like( '_oembed_' ) . '%' );
		if ( $skip ) {
			$where  .= ' AND meta_key NOT IN (' . implode( ',', array_fill( 0, count( $skip ), '%s' ) ) . ')';
			$params = array_merge( $params, $skip );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- placeholders are built above.
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) SELECT %d, meta_key, meta_value FROM {$wpdb->postmeta} WHERE {$where}", $params ) );
		wp_cache_delete( $new, 'post_meta' );
		update_post_meta( $new, '_edit_last', get_current_user_id() );

		// Categories, tags and custom taxonomies.
		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			$terms = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) && $terms ) {
				wp_set_object_terms( $new, array_map( 'intval', $terms ), $taxonomy );
			}
		}

		do_action( 'imagint_duplicate_post_done', $new, $post );

		return (int) $new;
	}

	/* ------------------------------------------------------------
	 * Notice on the list
	 * ---------------------------------------------------------- */

	public static function notice() {
		// phpcs:disable WordPress.Security.NonceVerification -- only shows a message, nothing is changed.
		if ( isset( $_GET[ self::ARG_ONE ] ) ) {
			$id = absint( $_GET[ self::ARG_ONE ] );
			if ( $id && current_user_can( 'edit_post', $id ) ) {
				printf(
					'<div class="notice notice-success is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
					/* translators: %s: title of the copy */
					esc_html( sprintf( __( 'Duplicated as “%s”.', 'elementor-addon' ), get_the_title( $id ) ) ),
					esc_url( get_edit_post_link( $id, 'raw' ) ),
					esc_html__( 'Edit the copy', 'elementor-addon' )
				);
			}
		}
		if ( isset( $_GET[ self::ARG_MANY ] ) ) {
			$n = absint( $_GET[ self::ARG_MANY ] );
			printf(
				'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
				$n ? 'success' : 'warning',
				esc_html(
					$n
						/* translators: %d: number of copies made */
						? sprintf( _n( '%d item duplicated.', '%d items duplicated.', $n, 'elementor-addon' ), $n )
						: __( 'Nothing was duplicated. You may not be allowed to duplicate the selected items.', 'elementor-addon' )
				)
			);
		}
		// phpcs:enable WordPress.Security.NonceVerification
	}
}
