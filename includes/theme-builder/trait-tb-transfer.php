<?php
/**
 * Theme Builder: import / export and duplicate
 *
 * - Export one, several or all templates to a JSON file (design + display conditions + settings).
 * - Import that file on this or another site (staging -> live).
 * - Duplicate a template together with its display conditions, as a draft.
 *
 * Imported and duplicated templates are drafts by default, so they never take over a
 * header, footer or page on the live site until they are published on purpose.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_TB_Transfer {

	/* ---------------------------------------------------------------
	 * Hooks
	 * ------------------------------------------------------------- */

	/** Registers the admin hooks of this trait (called from Imagint_Theme_Builder::init()). */
	private function init_transfer() {
		add_filter( 'post_row_actions', array( $this, 'transfer_row_actions' ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . self::CPT, array( $this, 'transfer_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . self::CPT, array( $this, 'transfer_handle_bulk' ), 10, 3 );
		add_action( 'admin_post_imagint_tb_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_imagint_tb_duplicate', array( $this, 'handle_duplicate' ) );
		add_action( 'admin_post_imagint_tb_import', array( $this, 'handle_import' ) );
		add_action( 'admin_notices', array( $this, 'transfer_notices' ) );
	}

	/* ---------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------- */

	/** Meta keys that are never copied to a duplicate (they are rebuilt, or belong to the original). */
	private static function duplicate_skip_keys() {
		return array(
			self::META_OPENS,
			self::META_CLICKS,
			'_edit_lock',
			'_edit_last',
			'_wp_old_slug',
			'_wp_trash_meta_status',
			'_wp_trash_meta_time',
			'_elementor_css',
			'_elementor_element_cache',
			'_elementor_page_assets',
			'_elementor_inline_svg',
			'_elementor_controls_usage',
		);
	}

	/**
	 * IDs of templates (drafts included, trash left out), optionally of one type.
	 *
	 * @param string $type Template type slug, or '' for all.
	 * @return int[]
	 */
	private static function template_ids( $type = '' ) {
		$args = array(
			'post_type'      => self::CPT,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 500,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);
		if ( '' !== $type ) {
			$args['meta_key']   = self::META_TYPE; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['meta_value'] = $type; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		}
		return array_map( 'intval', get_posts( $args ) );
	}

	/** Redirects to the Templates list with a message code (see transfer_notices()). */
	private static function transfer_back( $code, array $args = array() ) {
		$args = array_merge(
			array(
				'post_type'      => self::CPT,
				'imagint_tb_msg' => $code,
			),
			$args
		);
		wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------
	 * List screen: row actions, bulk actions, tools bar
	 * ------------------------------------------------------------- */

	public function transfer_row_actions( $actions, $post ) {
		if ( ! $post || self::CPT !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'manage_options' ) ) {
			return $actions;
		}

		$id        = (int) $post->ID;
		$duplicate = sprintf(
			'<a href="%s" aria-label="%s">%s</a>',
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=imagint_tb_duplicate&post=' . $id ), 'imagint_tb_duplicate_' . $id ) ),
			esc_attr__( 'Duplicate this template with its display conditions, as a draft', 'elementor-addon' ),
			esc_html__( 'Duplicate', 'elementor-addon' )
		);
		$export    = sprintf(
			'<a href="%s" aria-label="%s">%s</a>',
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=imagint_tb_export&post=' . $id ), 'imagint_tb_export' ) ),
			esc_attr__( 'Export this template to a JSON file', 'elementor-addon' ),
			esc_html__( 'Export', 'elementor-addon' )
		);

		$new = array();
		foreach ( $actions as $key => $link ) {
			if ( 'trash' === $key ) {
				$new['imagint_tb_duplicate'] = $duplicate;
				$new['imagint_tb_export']    = $export;
			}
			$new[ $key ] = $link;
		}
		if ( ! isset( $new['imagint_tb_duplicate'] ) ) {
			$new['imagint_tb_duplicate'] = $duplicate;
			$new['imagint_tb_export']    = $export;
		}
		return $new;
	}

	public function transfer_bulk_actions( $actions ) {
		$actions['imagint_tb_duplicate'] = __( 'Duplicate (as drafts)', 'elementor-addon' );
		$actions['imagint_tb_export']    = __( 'Export to JSON', 'elementor-addon' );
		return $actions;
	}

	public function transfer_handle_bulk( $redirect_to, $action, $post_ids ) {
		if ( ! in_array( $action, array( 'imagint_tb_duplicate', 'imagint_tb_export' ), true ) ) {
			return $redirect_to;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return $redirect_to;
		}

		$post_ids = array_filter( array_map( 'absint', (array) $post_ids ) );

		if ( 'imagint_tb_export' === $action ) {
			self::send_export( $post_ids ); // Streams the file and exits.
			return $redirect_to;
		}

		$count = 0;
		foreach ( $post_ids as $post_id ) {
			if ( self::duplicate_template( $post_id ) ) {
				++$count;
			}
		}
		return add_query_arg(
			array(
				'imagint_tb_msg' => $count ? 'duplicated' : 'dupfail',
				'imagint_tb_n'   => $count,
			),
			remove_query_arg( array( 'imagint_tb_msg', 'imagint_tb_n', 'imagint_tb_s', 'imagint_tb_c', 'imagint_tb_draft' ), $redirect_to )
		);
	}

	/** Import / Export all buttons, shown under the type filter on the Templates list. */
	private function render_transfer_bar( $current_type, $total ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$types  = self::types();
		$args   = array( 'action' => 'imagint_tb_export' );
		$label  = __( 'Export all', 'elementor-addon' );
		if ( '' !== $current_type && isset( $types[ $current_type ] ) ) {
			$args['imagint_type'] = $current_type;
			/* translators: %s: template type, e.g. Header */
			$label = sprintf( __( 'Export all: %s', 'elementor-addon' ), $types[ $current_type ] );
		}
		$export_url = wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'imagint_tb_export' );
		?>
		<div class="eaa-tb-tools">
			<details class="eaa-tb-import">
				<summary class="button button-secondary"><?php esc_html_e( 'Import templates', 'elementor-addon' ); ?></summary>
				<form class="eaa-tb-import-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="imagint_tb_import">
					<?php wp_nonce_field( 'imagint_tb_import' ); ?>
					<p>
						<label for="imagint-tb-import-file"><strong><?php esc_html_e( 'Templates file (.json)', 'elementor-addon' ); ?></strong></label><br>
						<input type="file" id="imagint-tb-import-file" name="imagint_tb_file" accept=".json,application/json" required>
					</p>
					<p>
						<label><input type="checkbox" name="as_draft" value="1" checked> <?php esc_html_e( 'Import as drafts (recommended). Nothing goes live until you publish it.', 'elementor-addon' ); ?></label><br>
						<label><input type="checkbox" name="fix_urls" value="1" checked> <?php esc_html_e( "Replace the old site's address inside the templates with this site's address.", 'elementor-addon' ); ?></label>
					</p>
					<p class="description"><?php esc_html_e( 'Images keep their original address. Conditions that point to pages or categories that do not exist on this site are dropped. Imported templates are new copies; nothing is overwritten.', 'elementor-addon' ); ?></p>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Import', 'elementor-addon' ); ?></button></p>
				</form>
			</details>
			<?php $this->render_starters_bar(); ?>
			<?php if ( $total > 0 ) : ?>
				<a class="button button-secondary" href="<?php echo esc_url( $export_url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------
	 * Notices
	 * ------------------------------------------------------------- */

	public function transfer_notices() {
		if ( ! $this->is_list_screen() ) {
			return;
		}

		$code = isset( $_GET['imagint_tb_msg'] ) ? sanitize_key( wp_unslash( $_GET['imagint_tb_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a fixed message.
		if ( '' === $code ) {
			return;
		}

		$n     = isset( $_GET['imagint_tb_n'] ) ? absint( wp_unslash( $_GET['imagint_tb_n'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$s     = isset( $_GET['imagint_tb_s'] ) ? absint( wp_unslash( $_GET['imagint_tb_s'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$c     = isset( $_GET['imagint_tb_c'] ) ? absint( wp_unslash( $_GET['imagint_tb_c'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$draft = isset( $_GET['imagint_tb_draft'] ) && '1' === $_GET['imagint_tb_draft']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$errors = array(
			'nofile'     => __( 'Choose a templates file (.json) first.', 'elementor-addon' ),
			'upload'     => __( 'The file could not be uploaded. Try again.', 'elementor-addon' ),
			'toolarge'   => __( 'That file is too large to be a templates export.', 'elementor-addon' ),
			'invalid'    => __( 'That file is not a valid Imagint Addons templates export.', 'elementor-addon' ),
			'newer'      => __( 'That file was made by a newer version of the plugin. Update this site first.', 'elementor-addon' ),
			'unfiltered' => __( 'Importing templates needs the permission to post unfiltered HTML, because Elementor templates can contain scripts. Ask an administrator who has it.', 'elementor-addon' ),
			'empty'      => __( 'Nothing was imported: the file has no usable templates.', 'elementor-addon' ),
			'noexport'   => __( 'There are no templates to export.', 'elementor-addon' ),
			'exportfail' => __( 'The export file could not be built.', 'elementor-addon' ),
			'dupfail'    => __( 'The template could not be duplicated.', 'elementor-addon' ),
		);

		$class = 'notice-success';
		$text  = '';

		if ( isset( $errors[ $code ] ) ) {
			$class = 'notice-error';
			$text  = $errors[ $code ];
		} elseif ( 'duplicated' === $code ) {
			$text = sprintf(
				/* translators: %d: number of templates */
				_n(
					'%d template duplicated as a draft, with its display conditions. Publish it when it is ready.',
					'%d templates duplicated as drafts, with their display conditions. Publish them when they are ready.',
					$n,
					'elementor-addon'
				),
				$n
			);
		} elseif ( 'imported' === $code ) {
			$text = sprintf(
				/* translators: %d: number of templates */
				_n( '%d template imported.', '%d templates imported.', $n, 'elementor-addon' ),
				$n
			);
			if ( $draft ) {
				$text .= ' ' . __( 'They are drafts: publish them when they are ready.', 'elementor-addon' );
			}
			if ( $s > 0 ) {
				/* translators: %d: number of templates */
				$text .= ' ' . sprintf( _n( '%d template was skipped (unknown type or no design).', '%d templates were skipped (unknown type or no design).', $s, 'elementor-addon' ), $s );
			}
			if ( $c > 0 ) {
				/* translators: %d: number of conditions */
				$text .= ' ' . sprintf( _n( '%d condition was dropped or trimmed because the page or term it points to does not exist on this site. Check the "Shown on" column.', '%d conditions were dropped or trimmed because the pages or terms they point to do not exist on this site. Check the "Shown on" column.', $c, 'elementor-addon' ), $c );
			}
		}

		if ( '' === $text ) {
			return;
		}

		printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $text ) );
	}

	/* ---------------------------------------------------------------
	 * Duplicate
	 * ------------------------------------------------------------- */

	/**
	 * Copies a template (design, display conditions, priority and every setting) into a new draft.
	 * Popup statistics are not copied.
	 *
	 * @param int $post_id Template to copy.
	 * @return int New template ID, 0 when it could not be copied.
	 */
	public static function duplicate_template( $post_id ) {
		$src = get_post( (int) $post_id );
		if ( ! $src || self::CPT !== $src->post_type || 'trash' === $src->post_status ) {
			return 0;
		}

		$title = '' !== $src->post_title ? $src->post_title : __( '(no title)', 'elementor-addon' );
		/* translators: %s: template title */
		$new_title = sprintf( __( '%s (copy)', 'elementor-addon' ), $title );

		$new_id = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'draft',
				'post_title'  => $new_title,
				'post_author' => get_current_user_id(),
				'menu_order'  => (int) $src->menu_order,
			),
			true
		);
		if ( is_wp_error( $new_id ) || ! $new_id ) {
			return 0;
		}

		$skip = self::duplicate_skip_keys();
		foreach ( get_post_meta( $src->ID ) as $key => $values ) {
			if ( in_array( $key, $skip, true ) ) {
				continue;
			}
			foreach ( (array) $values as $value ) {
				// get_post_meta() without a key returns raw (maybe serialized) values; add_post_meta() expects slashed data.
				add_post_meta( $new_id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}

		return (int) $new_id;
	}

	public function handle_duplicate() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		$id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;
		check_admin_referer( 'imagint_tb_duplicate_' . $id );

		if ( ! self::duplicate_template( $id ) ) {
			self::transfer_back( 'dupfail' );
		}
		self::transfer_back( 'duplicated', array( 'imagint_tb_n' => 1 ) );
	}

	/* ---------------------------------------------------------------
	 * Export
	 * ------------------------------------------------------------- */

	/**
	 * One template as a plain array for the export file.
	 *
	 * @param int $post_id Template ID.
	 * @return array|null Null when it is not a template.
	 */
	public static function export_template( $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post || self::CPT !== $post->post_type ) {
			return null;
		}
		$id   = (int) $post->ID;
		$type = (string) get_post_meta( $id, self::META_TYPE, true );

		$raw  = get_post_meta( $id, '_elementor_data', true );
		$data = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : ( is_array( $raw ) ? $raw : array() );
		$data = is_array( $data ) ? $data : array();

		$page_settings = get_post_meta( $id, '_elementor_page_settings', true );
		$conditions    = get_post_meta( $id, self::META_CONDITIONS, true );
		$prio          = get_post_meta( $id, self::META_PRIORITY, true );
		$preview_pt    = get_post_meta( $id, self::META_PREVIEW_PT, true );
		$preview_w     = get_post_meta( $id, self::META_PREVIEW_W, true );
		$scroll_at     = get_post_meta( $id, self::META_SCROLL_AT, true );
		$scroll_bg     = get_post_meta( $id, self::META_SCROLL_BG, true );

		return array(
			'title'      => $post->post_title,
			'type'       => $type,
			'status'     => $post->post_status,
			'priority'   => '' === $prio ? 10 : (int) $prio,
			'conditions' => is_array( $conditions ) ? array_values( $conditions ) : array(),
			'header'     => array(
				'sticky'        => (bool) get_post_meta( $id, self::META_STICKY, true ),
				'scroll'        => (bool) get_post_meta( $id, self::META_SCROLL, true ),
				'scroll_at'     => '' === $scroll_at ? 50 : (int) $scroll_at,
				'scroll_bg'     => is_string( $scroll_bg ) ? $scroll_bg : '',
				'scroll_shadow' => (bool) get_post_meta( $id, self::META_SCROLL_SH, true ),
			),
			'preview'    => array(
				'width'     => '' === $preview_w ? 400 : (int) $preview_w,
				'post_type' => is_string( $preview_pt ) ? $preview_pt : '',
			),
			'popup'      => 'popup' === $type ? self::popup_settings( $id ) : null,
			'elementor'  => array(
				'version'       => (string) get_post_meta( $id, '_elementor_version', true ),
				'page_settings' => is_array( $page_settings ) ? $page_settings : array(),
				'data'          => $data,
			),
		);
	}

	/**
	 * Builds the export document and sends it as a download. Exits.
	 *
	 * @param int[] $ids Template IDs.
	 */
	private static function send_export( array $ids ) {
		$templates = array();
		$first     = '';
		foreach ( $ids as $id ) {
			$one = self::export_template( $id );
			if ( $one ) {
				if ( '' === $first ) {
					$first = $one['title'];
				}
				$templates[] = $one;
			}
		}
		if ( ! $templates ) {
			self::transfer_back( 'noexport' );
		}

		$doc = array(
			'plugin'            => 'imagint-addons',
			'kind'              => 'templates',
			'format'            => self::EXPORT_FORMAT,
			'plugin_version'    => ELEMENTOR_ADDON_VERSION,
			'elementor_version' => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '',
			'site'              => untrailingslashit( home_url() ),
			'exported'          => gmdate( 'c' ),
			'templates'         => $templates,
		);

		$json = wp_json_encode( $doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( ! is_string( $json ) || '' === $json ) {
			self::transfer_back( 'exportfail' );
		}

		if ( 1 === count( $templates ) ) {
			$slug = sanitize_title( $first );
			$name = 'imagint-template-' . ( '' !== $slug ? $slug : 'untitled' ) . '-' . wp_date( 'Y-m-d' ) . '.json';
		} else {
			$name = 'imagint-templates-' . wp_date( 'Y-m-d' ) . '.json';
		}

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $name ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a JSON download, not HTML.
		exit;
	}

	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		check_admin_referer( 'imagint_tb_export' );

		if ( isset( $_GET['post'] ) ) {
			$ids = array( absint( wp_unslash( $_GET['post'] ) ) );
		} else {
			$type  = isset( $_GET['imagint_type'] ) ? sanitize_key( wp_unslash( $_GET['imagint_type'] ) ) : '';
			$types = self::types();
			$ids   = self::template_ids( isset( $types[ $type ] ) ? $type : '' );
		}

		self::send_export( $ids );
	}

	/* ---------------------------------------------------------------
	 * Import
	 * ------------------------------------------------------------- */

	/** True when a page / post / term that a condition points to exists on this site. */
	private static function imported_id_exists( $loc, $id ) {
		$tax = self::loc_taxonomy( $loc );
		if ( $tax ) {
			$term = get_term( (int) $id, $tax );
			return $term && ! is_wp_error( $term );
		}
		if ( 'singular_id' === $loc ) {
			$post = get_post( (int) $id );
			return $post && self::CPT !== $post->post_type && 'trash' !== $post->post_status;
		}
		return false;
	}

	/**
	 * Cleans the display conditions of an imported template the same way the editor does on save,
	 * and drops the IDs that do not exist on this site.
	 *
	 * @param string $type    Template type.
	 * @param mixed  $rows    Rows from the file.
	 * @param int    $changed Counts the rows dropped or trimmed (by reference).
	 * @return array
	 */
	private static function clean_imported_conditions( $type, $rows, &$changed ) {
		// Same fixed rules as save(): a loop item or a section has none; search, 404, author and date archives are matched by the page itself.
		if ( in_array( $type, array( 'loop-item', 'section' ), true ) ) {
			return array();
		}
		$fixed = self::fixed_locations();
		if ( isset( $fixed[ $type ] ) ) {
			return array(
				array(
					'mode' => 'include',
					'loc'  => $fixed[ $type ],
					'ids'  => array(),
				),
			);
		}

		$out = array();
		if ( ! is_array( $rows ) ) {
			return $out;
		}

		$locations = self::flat_locations();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['loc'] ) || ! is_string( $row['loc'] ) || ! isset( $locations[ $row['loc'] ] ) ) {
				++$changed;
				continue;
			}

			$loc = $row['loc'];
			$ids = array();
			if ( $locations[ $loc ]['ids'] ) {
				$want = isset( $row['ids'] ) && is_array( $row['ids'] )
					? array_values( array_unique( array_filter( array_map( 'absint', $row['ids'] ) ) ) )
					: array();
				foreach ( $want as $candidate ) {
					if ( self::imported_id_exists( $loc, $candidate ) ) {
						$ids[] = $candidate;
					}
				}
				if ( count( $ids ) < count( $want ) ) {
					++$changed;
				}
				if ( empty( $ids ) ) {
					continue;
				}
			}

			$out[] = array(
				'mode' => ( isset( $row['mode'] ) && 'exclude' === $row['mode'] ) ? 'exclude' : 'include',
				'loc'  => $loc,
				'ids'  => $ids,
			);
		}

		return $out;
	}

	/**
	 * Creates one template from its export entry.
	 *
	 * @param array  $t       Entry of the file.
	 * @param string $status  Post status for the new template.
	 * @param string $old_url Address of the site it came from ('' to keep addresses as they are).
	 * @param string $new_url Address of this site.
	 * @param int    $changed Counts the conditions dropped or trimmed (by reference).
	 * @return int New template ID, 0 when the entry was skipped.
	 */
	private static function import_template( array $t, $status, $old_url, $new_url, &$changed ) {
		$types = self::types();
		$type  = isset( $t['type'] ) && is_string( $t['type'] ) ? sanitize_key( $t['type'] ) : '';
		if ( ! isset( $types[ $type ] ) ) {
			return 0;
		}

		$el   = isset( $t['elementor'] ) && is_array( $t['elementor'] ) ? $t['elementor'] : array();
		$data = isset( $el['data'] ) && is_array( $el['data'] ) ? $el['data'] : array();
		if ( empty( $data ) ) {
			return 0;
		}

		if ( '' !== $old_url && $old_url !== $new_url ) {
			// The lookahead keeps "https://a.com" from also rewriting "https://a.com.my".
			$pattern = '#' . preg_quote( $old_url, '#' ) . '(?![A-Za-z0-9.\-])#';
			array_walk_recursive(
				$data,
				function ( &$value ) use ( $pattern, $new_url ) {
					if ( is_string( $value ) ) {
						$value = preg_replace_callback(
							$pattern,
							function () use ( $new_url ) {
								return $new_url;
							},
							$value
						);
					}
				}
			);
		}
		$json = wp_json_encode( $data );
		if ( ! is_string( $json ) || '' === $json ) {
			return 0;
		}

		$title = isset( $t['title'] ) && is_string( $t['title'] ) ? sanitize_text_field( $t['title'] ) : '';
		$id    = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => $status,
				'post_title'  => '' !== $title ? $title : __( '(no title)', 'elementor-addon' ),
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}

		// Elementor design.
		update_post_meta( $id, '_elementor_data', wp_slash( $json ) );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		$version = isset( $el['version'] ) && is_string( $el['version'] ) ? preg_replace( '/[^0-9A-Za-z.\-]/', '', $el['version'] ) : '';
		if ( '' === $version && defined( 'ELEMENTOR_VERSION' ) ) {
			$version = ELEMENTOR_VERSION;
		}
		if ( '' !== $version ) {
			update_post_meta( $id, '_elementor_version', $version );
		}
		if ( ! empty( $el['page_settings'] ) && is_array( $el['page_settings'] ) ) {
			update_post_meta( $id, '_elementor_page_settings', wp_slash( $el['page_settings'] ) );
		}

		// Type, conditions, priority.
		update_post_meta( $id, self::META_TYPE, $type );
		$rows = isset( $t['conditions'] ) ? $t['conditions'] : array();
		update_post_meta( $id, self::META_CONDITIONS, self::clean_imported_conditions( $type, $rows, $changed ) );
		update_post_meta( $id, self::META_PRIORITY, isset( $t['priority'] ) ? absint( $t['priority'] ) : 10 );

		// Header options (same limits as save()).
		$h = isset( $t['header'] ) && is_array( $t['header'] ) ? $t['header'] : array();
		if ( 'header' === $type && ! empty( $h['scroll'] ) ) {
			update_post_meta( $id, self::META_SCROLL, 1 );
		}
		if ( 'header' === $type && ! empty( $h['sticky'] ) ) {
			update_post_meta( $id, self::META_STICKY, 1 );
		}
		if ( ! empty( $h['scroll_shadow'] ) ) {
			update_post_meta( $id, self::META_SCROLL_SH, 1 );
		}
		$scroll_at = isset( $h['scroll_at'] ) ? absint( $h['scroll_at'] ) : 50;
		update_post_meta( $id, self::META_SCROLL_AT, max( 1, min( 2000, $scroll_at ? $scroll_at : 50 ) ) );
		$scroll_bg = isset( $h['scroll_bg'] ) && is_string( $h['scroll_bg'] ) ? sanitize_hex_color( $h['scroll_bg'] ) : '';
		update_post_meta( $id, self::META_SCROLL_BG, $scroll_bg ? $scroll_bg : '#ffffff' );

		// Editor preview (the preview post itself is site specific, so only the post type travels).
		if ( in_array( $type, array( 'loop-item', 'single', 'single-product' ), true ) ) {
			$pv       = isset( $t['preview'] ) && is_array( $t['preview'] ) ? $t['preview'] : array();
			$pv_types = get_post_types( array( 'public' => true ) );
			unset( $pv_types['attachment'], $pv_types[ self::CPT ] );
			$pt = isset( $pv['post_type'] ) && is_string( $pv['post_type'] ) ? sanitize_key( $pv['post_type'] ) : '';
			update_post_meta( $id, self::META_PREVIEW_PT, isset( $pv_types[ $pt ] ) ? $pt : '' );
			update_post_meta( $id, self::META_PREVIEW_ID, 0 );
			if ( 'loop-item' === $type ) {
				$pw = isset( $pv['width'] ) ? absint( $pv['width'] ) : 400;
				update_post_meta( $id, self::META_PREVIEW_W, max( 0, min( 1600, $pw ) ) );
			}
		}

		// Popup settings.
		if ( 'popup' === $type ) {
			$popup = isset( $t['popup'] ) && is_array( $t['popup'] ) ? $t['popup'] : array();
			update_post_meta( $id, self::META_POPUP, self::sanitize_popup( $popup ) );
		}

		return (int) $id;
	}

	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'elementor-addon' ) );
		}

		check_admin_referer( 'imagint_tb_import' );

		// A template can hold raw HTML and scripts (HTML widget, custom CSS / JS), so the same permission as writing them by hand.
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			self::transfer_back( 'unfiltered' );
		}

		$file = isset( $_FILES['imagint_tb_file'] ) && is_array( $_FILES['imagint_tb_file'] ) ? $_FILES['imagint_tb_file'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below.
		if ( ! $file || empty( $file['tmp_name'] ) || ( ! empty( $file['error'] ) && UPLOAD_ERR_NO_FILE === (int) $file['error'] ) ) {
			self::transfer_back( 'nofile' );
		}
		if ( ! empty( $file['error'] ) || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::transfer_back( 'upload' );
		}
		if ( (int) $file['size'] > self::IMPORT_MAX_BYTES ) {
			self::transfer_back( 'toolarge' );
		}

		$raw = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP_SSRF -- a local upload, not a URL.
		$doc = is_string( $raw ) ? json_decode( $raw, true ) : null;
		if ( ! is_array( $doc ) || ! isset( $doc['plugin'], $doc['kind'], $doc['templates'] ) || 'imagint-addons' !== $doc['plugin'] || 'templates' !== $doc['kind'] || ! is_array( $doc['templates'] ) ) {
			self::transfer_back( 'invalid' );
		}
		if ( isset( $doc['format'] ) && (int) $doc['format'] > self::EXPORT_FORMAT ) {
			self::transfer_back( 'newer' );
		}

		$as_draft = ! empty( $_POST['as_draft'] );
		$status   = $as_draft ? 'draft' : 'publish';

		$new_url = untrailingslashit( home_url() );
		$old_url = '';
		if ( ! empty( $_POST['fix_urls'] ) && isset( $doc['site'] ) && is_string( $doc['site'] ) ) {
			$site = untrailingslashit( esc_url_raw( $doc['site'], array( 'http', 'https' ) ) );
			if ( '' !== $site ) {
				$old_url = $site;
			}
		}

		$done    = 0;
		$skipped = 0;
		$changed = 0;
		foreach ( array_slice( $doc['templates'], 0, 200 ) as $entry ) {
			if ( ! is_array( $entry ) ) {
				++$skipped;
				continue;
			}
			if ( self::import_template( $entry, $status, $old_url, $new_url, $changed ) ) {
				++$done;
			} else {
				++$skipped;
			}
		}

		if ( 0 === $done ) {
			self::transfer_back( 'empty' );
		}

		self::transfer_back(
			'imported',
			array(
				'imagint_tb_n'     => $done,
				'imagint_tb_s'     => $skipped,
				'imagint_tb_c'     => $changed,
				'imagint_tb_draft' => $as_draft ? '1' : '0',
			)
		);
	}
}
