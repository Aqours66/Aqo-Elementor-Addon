<?php
/**
 * Theme Builder: admin list screen
 *
 * Templates list screen: columns, type tabs and counts, body class, list filtering, screen header and admin assets.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_TB_Admin_List {

	/* ---------------------------------------------------------------
	 * Admin: list table + assets
	 * ------------------------------------------------------------- */

	public function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['imagint_tb_type']  = __( 'Type', 'elementor-addon' );
				$new['imagint_tb_where'] = __( 'Shown on', 'elementor-addon' );
				$new['imagint_tb_stats'] = __( 'Popup stats', 'elementor-addon' );
			}
		}
		return $new;
	}

	public function column_content( $column, $post_id ) {
		if ( 'imagint_tb_type' === $column ) {
			$types = self::types();
			$type  = get_post_meta( $post_id, self::META_TYPE, true );
			if ( isset( $types[ $type ] ) ) {
				echo '<span class="eaa-type eaa-type--' . esc_attr( sanitize_html_class( $type ) ) . '">' . esc_html( $types[ $type ] ) . '</span>';
			} else {
				echo '&mdash;';
			}
			return;
		}

		if ( 'imagint_tb_stats' === $column ) {
			if ( 'popup' !== get_post_meta( $post_id, self::META_TYPE, true ) ) {
				return;
			}
			$st = self::popup_stats( $post_id );
			/* translators: 1: opens, 2: clicks, 3: click rate */
			echo esc_html( sprintf( __( '%1$s opens · %2$s clicks (%3$s%%)', 'elementor-addon' ), number_format_i18n( $st['opens'] ), number_format_i18n( $st['clicks'] ), $st['rate'] ) );
			return;
		}

		if ( 'imagint_tb_where' !== $column ) {
			return;
		}

		if ( 'loop-item' === get_post_meta( $post_id, self::META_TYPE, true ) ) {
			echo '<span class="eaa-chip is-muted">' . esc_html__( 'Loop Grid / Loop Carousel (pick it under Item Template)', 'elementor-addon' ) . '</span>';
			return;
		}

		if ( 'section' === get_post_meta( $post_id, self::META_TYPE, true ) ) {
			echo '<span class="eaa-chip is-muted">' . esc_html( '[' . self::SECTION_SHORTCODE . ' id="' . (int) $post_id . '"]' ) . '</span> ';
			echo '<span class="eaa-chip is-muted">' . esc_html__( 'or the Section Template widget', 'elementor-addon' ) . '</span>';
			return;
		}

		$own_type = get_post_meta( $post_id, self::META_TYPE, true );
		if ( isset( self::fixed_locations()[ $own_type ] ) ) {
			$own_labels = array(
				'search'         => __( 'Every search results page', 'elementor-addon' ),
				'not-found'      => __( 'Every page not found (404)', 'elementor-addon' ),
				'author-archive' => __( 'Every author page', 'elementor-addon' ),
				'date-archive'   => __( 'Every year, month and day page', 'elementor-addon' ),
				'cart'           => __( 'The Cart page', 'elementor-addon' ),
				'checkout'       => __( 'The Checkout page', 'elementor-addon' ),
				'my-account'     => __( 'Every My Account page', 'elementor-addon' ),
				'order-received' => __( 'The Thank You page after an order', 'elementor-addon' ),
			);
			echo '<span class="eaa-chip is-muted">' . esc_html( $own_labels[ $own_type ] ) . '</span>';
			return;
		}

		$rows = get_post_meta( $post_id, self::META_CONDITIONS, true );
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			echo '<span class="eaa-chip is-warn">' . esc_html__( 'Nowhere yet: add a condition', 'elementor-addon' ) . '</span>';
			return;
		}

		$locations = self::flat_locations();
		$chips     = array();
		foreach ( $rows as $row ) {
			if ( ! isset( $row['loc'], $locations[ $row['loc'] ] ) ) {
				continue;
			}
			$text = $locations[ $row['loc'] ]['label'];
			if ( ! empty( $row['ids'] ) && is_array( $row['ids'] ) ) {
				$text .= ' (' . implode( ', ', array_map( 'absint', $row['ids'] ) ) . ')';
			}
			$is_exclude = isset( $row['mode'] ) && 'exclude' === $row['mode'];
			if ( $is_exclude ) {
				$text = __( 'Not', 'elementor-addon' ) . ': ' . $text;
			}
			$chips[] = '<span class="eaa-chip' . ( $is_exclude ? ' is-exclude' : '' ) . '">' . esc_html( $text ) . '</span>';
		}

		if ( $chips && 'popup' === get_post_meta( $post_id, self::META_TYPE, true ) ) {
			$triggers = self::popup_triggers();
			$ps       = self::popup_settings( $post_id );
			array_unshift( $chips, '<span class="eaa-chip is-muted">' . esc_html( $triggers[ $ps['trigger'] ] ) . '</span>' );
		}

		echo $chips ? '<span class="eaa-chips">' . implode( '', $chips ) . '</span>' : '<span class="eaa-chip is-warn">' . esc_html__( 'Nowhere yet: add a condition', 'elementor-addon' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each chip is escaped above.
	}

	/* ---------------------------------------------------------------
	 * Admin: header bar, type filter and body class
	 * ------------------------------------------------------------- */

	private function is_list_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::CPT === $screen->post_type && 'edit' === $screen->base;
	}

	private function is_edit_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && self::CPT === $screen->post_type && 'post' === $screen->base;
	}

	public function body_class( $classes ) {
		if ( $this->is_list_screen() || $this->is_edit_screen() ) {
			$classes .= ' eaa-tb-screen';
			$classes .= $this->is_list_screen() ? ' eaa-tb-list' : ' eaa-tb-edit';
		}
		return $classes;
	}

	/** Templates of each type (drafts included, trash left out), for the filter bar. */
	private static function type_counts() {
		$counts = array();
		foreach ( array_keys( self::types() ) as $slug ) {
			$q = new WP_Query(
				array(
					'post_type'              => self::CPT,
					'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'meta_key'               => self::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'             => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'fields'                 => 'ids',
					'posts_per_page'         => 1,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			$counts[ $slug ] = (int) $q->found_posts;
		}
		return $counts;
	}

	/** Type shown in the list, from ?imagint_type= (empty = all). */
	private static function requested_type() {
		$type  = isset( $_GET['imagint_type'] ) ? sanitize_key( wp_unslash( $_GET['imagint_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$types = self::types();
		return isset( $types[ $type ] ) ? $type : '';
	}

	public function filter_list_by_type( $query ) {
		global $pagenow;

		if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() || self::CPT !== $query->get( 'post_type' ) ) {
			return;
		}

		$type = self::requested_type();
		if ( '' === $type ) {
			return;
		}

		$query->set(
			'meta_query', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				array(
					'key'   => self::META_TYPE,
					'value' => $type,
				),
			)
		);
	}

	public function screen_header() {
		if ( ! class_exists( 'Admin_Menu' ) || ( ! $this->is_list_screen() && ! $this->is_edit_screen() ) ) {
			return;
		}

		if ( $this->is_list_screen() ) {
			$current = self::requested_type();
			$new_url = admin_url( 'post-new.php?post_type=' . self::CPT );
			if ( '' !== $current ) {
				$new_url = add_query_arg( 'imagint_type', $current, $new_url );
			}

			echo '<div class="eaa-tb-masthead">';
			Admin_Menu::render_masthead(
				'templates',
				__( 'Templates', 'elementor-addon' ),
				__( 'Headers, footers, loop items, single post, shop, category, search results and 404 pages, and popups, designed with Elementor and shown where you choose.', 'elementor-addon' ),
				array(
					array(
						'label'   => __( 'Add template', 'elementor-addon' ),
						'url'     => $new_url,
						'primary' => true,
					),
				)
			);

			$counts = self::type_counts();
			$all    = array_sum( $counts );
			$base   = admin_url( 'edit.php?post_type=' . self::CPT );
			?>
			<?php
			$eaa_all_types = self::types();
			// Short names for the bar (the full name stays in the list and in the type select).
			$eaa_short = array(
				'single-product'   => __( 'Single Product', 'elementor-addon' ),
				'product-archive'  => __( 'Shop', 'elementor-addon' ),
				'product-category' => __( 'Product Category', 'elementor-addon' ),
				'cart'             => __( 'Cart', 'elementor-addon' ),
				'checkout'         => __( 'Checkout', 'elementor-addon' ),
				'my-account'       => __( 'My Account', 'elementor-addon' ),
				'order-received'   => __( 'Thank You', 'elementor-addon' ),
			);
			$eaa_groups = array(
				__( 'Layout', 'elementor-addon' )      => array( 'header', 'footer', 'loop-item', 'section', 'popup' ),
				__( 'Pages', 'elementor-addon' )       => array( 'single', 'search', 'not-found', 'author-archive', 'date-archive' ),
				__( 'WooCommerce', 'elementor-addon' ) => array( 'single-product', 'product-archive', 'product-category', 'cart', 'checkout', 'my-account', 'order-received' ),
			);
			// Types added by other code (the imagint_theme_builder_types filter) go in their own row.
			$eaa_known = call_user_func_array( 'array_merge', array_values( $eaa_groups ) );
			$eaa_other = array_diff( array_keys( $eaa_all_types ), $eaa_known );
			if ( $eaa_other ) {
				$eaa_groups[ __( 'Other', 'elementor-addon' ) ] = array_values( $eaa_other );
			}
			?>
			<nav class="eaa-typebar" aria-label="<?php esc_attr_e( 'Filter by type', 'elementor-addon' ); ?>">
				<div class="eaa-typegroup">
					<span class="eaa-typegroup-label"><?php esc_html_e( 'Show', 'elementor-addon' ); ?></span>
					<div class="eaa-typegroup-links">
						<a href="<?php echo esc_url( $base ); ?>" class="eaa-typebar-link<?php echo '' === $current ? ' is-current' : ''; ?>"><?php esc_html_e( 'All', 'elementor-addon' ); ?> <span><?php echo esc_html( $all ); ?></span></a>
					</div>
				</div>
				<?php foreach ( $eaa_groups as $eaa_group_label => $eaa_group_types ) : ?>
					<?php
					$eaa_group_types = array_values( array_filter( $eaa_group_types, function ( $t ) use ( $eaa_all_types ) { return isset( $eaa_all_types[ $t ] ); } ) );
					if ( ! $eaa_group_types ) {
						continue;
					}
					?>
					<div class="eaa-typegroup">
						<span class="eaa-typegroup-label"><?php echo esc_html( $eaa_group_label ); ?></span>
						<div class="eaa-typegroup-links">
							<?php foreach ( $eaa_group_types as $slug ) : ?>
								<?php $label = isset( $eaa_short[ $slug ] ) ? $eaa_short[ $slug ] : $eaa_all_types[ $slug ]; ?>
								<a href="<?php echo esc_url( add_query_arg( 'imagint_type', $slug, $base ) ); ?>" class="eaa-typebar-link<?php echo $slug === $current ? ' is-current' : ''; ?>" title="<?php echo esc_attr( $eaa_all_types[ $slug ] ); ?>"><?php echo esc_html( $label ); ?> <span><?php echo esc_html( isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0 ); ?></span></a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</nav>
			<?php
			$this->render_transfer_bar( $current, $all );
			echo '</div>';
			return;
		}

		$screen = get_current_screen();
		$is_new = $screen && 'add' === $screen->action;

		echo '<div class="eaa-tb-masthead">';
		Admin_Menu::render_masthead(
			'templates',
			$is_new ? __( 'New template', 'elementor-addon' ) : __( 'Edit template', 'elementor-addon' ),
			__( 'Choose the type and where it shows, then design it with Elementor.', 'elementor-addon' ),
			array(
				array(
					'label'   => __( 'All templates', 'elementor-addon' ),
					'url'     => admin_url( 'edit.php?post_type=' . self::CPT ),
					'primary' => false,
				),
			)
		);
		echo '</div>';
	}

	public function admin_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) || ! $this->is_template_screen() ) {
			return;
		}

		if ( class_exists( 'Admin_Menu' ) ) {
			Admin_Menu::enqueue_shared_style();
		}
		wp_enqueue_style(
			'imagint-tb-admin',
			Assets_Loader::url( 'assets/theme-builder/admin.css' ),
			class_exists( 'Admin_Menu' ) ? array( 'elementor-addon-admin' ) : array(),
			Assets_Loader::version( 'assets/theme-builder/admin.css' )
		);
		wp_enqueue_script(
			'imagint-tb-admin',
			Assets_Loader::url( 'assets/theme-builder/admin.js' ),
			array(),
			Assets_Loader::version( 'assets/theme-builder/admin.js' ),
			true
		);
		wp_localize_script(
			'imagint-tb-admin',
			'ImagintTB',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'imagint_tb_search' ),
				'noMatch' => __( 'No results', 'elementor-addon' ),
			)
		);
	}
}
