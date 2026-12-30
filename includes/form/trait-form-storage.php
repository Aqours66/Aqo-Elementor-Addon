<?php
/**
 * Form handler: saving submissions.
 *
 * @package elementor-addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Form_Storage_Trait {

	/** Valid addresses, each once (case-insensitive), in the order given. */
	private static function clean_receivers( array $receivers ) {
		$clean = array();
		foreach ( $receivers as $addr ) {
			$addr = sanitize_email( (string) $addr );
			if ( is_email( $addr ) && ! isset( $clean[ strtolower( $addr ) ] ) ) {
				$clean[ strtolower( $addr ) ] = $addr;
			}
		}
		return array_values( $clean );
	}

	/**
	 * Store the submission. $extra: values (key => value), widget (id), mail (see mail_status()).
	 *
	 * @return int The new submission's ID, or 0 on failure.
	 */
	private function save_submission( $form_name, $post_id, $page_url, array $rows, array $stored = array(), array $receivers = array(), array $extra = array() ) {
		$data   = array();
		$sender = '';
		foreach ( $rows as $row ) {
			// label, value, field key, field type (the last two let an email be built again later).
			$data[] = array( $row[0], $row[1], $row[2], $row[3] );
			if ( '' === $sender && 'email' === $row[3] && is_email( $row[1] ) ) {
				$sender = $row[1];
			}
		}

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => self::CPT,
					'post_status' => 'private',
					'post_title'  => $form_name . ' — ' . wp_date( 'Y-m-d H:i' ),
				)
			),
			true
		);

		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}

		update_post_meta( $id, '_imagint_form_data', wp_slash( $data ) );
		update_post_meta( $id, '_imagint_form_name', wp_slash( $form_name ) );
		update_post_meta( $id, '_imagint_form_page', (int) $post_id );
		update_post_meta( $id, '_imagint_form_url', wp_slash( $page_url ) );
		if ( '' !== $sender ) {
			update_post_meta( $id, '_imagint_form_email', wp_slash( $sender ) );
		}

		// Delivery tracking, so a failed email or webhook can be found and sent again.
		if ( isset( $extra['values'] ) ) {
			update_post_meta( $id, self::META_VALUES, wp_slash( $extra['values'] ) );
		}
		if ( ! empty( $extra['widget'] ) ) {
			update_post_meta( $id, self::META_WIDGET, wp_slash( (string) $extra['widget'] ) );
		}
		if ( ! empty( $extra['mail'] ) ) {
			update_post_meta( $id, self::META_MAIL, wp_slash( $extra['mail'] ) );
			self::refresh_problem( $id );
		}

		// Receivers: valid addresses, each once (case-insensitive), in the order they were mailed.
		$clean = self::clean_receivers( $receivers );
		if ( ! empty( $clean ) ) {
			update_post_meta( $id, '_imagint_form_to', wp_slash( $clean ) );
		}
		if ( ! empty( $stored ) ) {
			$files = array();
			foreach ( $stored as $file ) {
				$files[] = array(
					'label' => $file['label'],
					'name'  => $file['name'],
					'path'  => $file['path'],
					'size'  => $file['size'],
					'type'  => $file['type'],
				);
			}
			update_post_meta( $id, Imagint_Form_Uploads::META, wp_slash( $files ) );
		}

		return (int) $id;
	}

	public function register_post_type() {
		// Do NOT map the singular meta caps (edit_post / read_post / delete_post) to
		// 'manage_options': WordPress would then treat 'manage_options' itself as a
		// post meta cap and deny it to everyone, which hides admin menus site-wide.
		$admin_only = array(
			'edit_posts'             => 'manage_options',
			'edit_others_posts'      => 'manage_options',
			'delete_posts'           => 'manage_options',
			'publish_posts'          => 'manage_options',
			'read_private_posts'     => 'manage_options',
			'delete_private_posts'   => 'manage_options',
			'delete_published_posts' => 'manage_options',
			'delete_others_posts'    => 'manage_options',
			'edit_private_posts'     => 'manage_options',
			'edit_published_posts'   => 'manage_options',
			'create_posts'           => 'do_not_allow',
		);

		register_post_type(
			self::CPT,
			array(
				'labels'              => array(
					'name'               => __( 'Form Submissions', 'elementor-addon' ),
					'singular_name'      => __( 'Form Submission', 'elementor-addon' ),
					'menu_name'          => __( 'Form Submissions', 'elementor-addon' ),
					'all_items'          => __( 'All Submissions', 'elementor-addon' ),
					'edit_item'          => __( 'Submission', 'elementor-addon' ),
					'search_items'       => __( 'Search Submissions', 'elementor-addon' ),
					'not_found'          => __( 'No submissions yet.', 'elementor-addon' ),
					'not_found_in_trash' => __( 'Nothing in the trash.', 'elementor-addon' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'menu_position'       => 58,
				'menu_icon'           => 'dashicons-email-alt',
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
				'capabilities'        => $admin_only,
				'map_meta_cap'        => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
			)
		);
	}
}
