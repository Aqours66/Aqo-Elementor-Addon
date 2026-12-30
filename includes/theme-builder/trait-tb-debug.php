<?php
/**
 * Theme Builder: "which template is active on this page" badge
 *
 * A "Templates" item in the front-end admin bar (administrators only) that shows,
 * for the page being viewed, which header, footer, page body (single post, search
 * results, 404) and popups are used, and WHY the others are not: draft, not built
 * with Elementor, conditions that do not match, excluded, or a more specific
 * template that wins.
 *
 * It only reads: it never changes what the page shows. Turn it off with
 *   add_filter( 'imagint_tb_debug_badge', '__return_false' );
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_TB_Debug {

	/** Registers the hooks of this trait (called from Imagint_Theme_Builder::init()). */
	private function init_debug() {
		add_action( 'admin_bar_menu', array( $this, 'admin_bar_badge' ), 100 );
		add_action( 'wp_head', array( $this, 'debug_badge_css' ), 99 );
	}

	/* ---------------------------------------------------------------
	 * When to show it
	 * ------------------------------------------------------------- */

	/** True inside the Elementor editor / preview frame (no admin bar is wanted there). */
	private static function in_elementor_editor() {
		if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance ) ) {
			$el = \Elementor\Plugin::$instance;
			return ( isset( $el->preview ) && $el->preview->is_preview_mode() ) || ( isset( $el->editor ) && $el->editor->is_edit_mode() );
		}
		return false;
	}

	private static function debug_badge_allowed() {
		if ( is_admin() || ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( ! did_action( 'wp' ) || is_feed() || is_embed() || is_customize_preview() ) {
			return false;
		}
		// A template's own preview page has no theme header / footer, and the editor frame has no admin bar to help.
		if ( is_singular( self::CPT ) || self::in_elementor_editor() ) {
			return false;
		}
		if ( ! apply_filters( 'imagint_tb_debug_badge', true ) ) {
			return false;
		}
		// Nothing to report on a site that has not made a template yet.
		$counts = (array) wp_count_posts( self::CPT );
		unset( $counts['trash'], $counts['auto-draft'] );
		return array_sum( array_map( 'intval', $counts ) ) > 0;
	}

	public function debug_badge_css() {
		if ( ! self::debug_badge_allowed() ) {
			return;
		}
		?>
		<style id="imagint-tb-badge-css">
			#wpadminbar .imagint-tb-badge > .ab-item .ab-icon:before { content: "\f538"; top: 2px; }
			#wpadminbar .imagint-tb-badge .ab-sub-wrapper .ab-item { height: auto; line-height: 1.6; padding-top: 4px; padding-bottom: 4px; white-space: nowrap; }
			#wpadminbar .imagint-tb-note { opacity: .7; font-size: 11px; margin-left: 4px; }
			#wpadminbar .imagint-tb-dot { display: inline-block; width: 8px; height: 8px; margin-right: 6px; border-radius: 50%; background: #8c8f94; }
			#wpadminbar .imagint-tb-dot.is-active { background: #46b450; }
			#wpadminbar .imagint-tb-dot.is-lost { background: #dba617; }
		</style>
		<?php
	}

	/* ---------------------------------------------------------------
	 * The report
	 * ------------------------------------------------------------- */

	/** The body template type that applies to this kind of page, or '' (the theme's own body is used). */
	private static function debug_body_type() {
		if ( self::product_archive_context_ok() ) {
			if ( self::product_category_context_ok() && self::get_active_id( 'product-category' ) ) {
				return 'product-category';
			}
			return self::get_active_id( 'product-archive' ) ? 'product-archive' : '';
		}
		$woo_page = self::woo_page_type();
		if ( '' !== $woo_page ) {
			return $woo_page;
		}
		if ( self::single_context_ok() ) {
			return ( self::product_context_ok() && self::get_active_id( 'single-product' ) ) ? 'single-product' : 'single';
		}
		if ( is_404() ) {
			return 'not-found';
		}
		if ( is_search() ) {
			return 'search';
		}
		if ( self::author_archive_context_ok() ) {
			return 'author-archive';
		}
		if ( self::date_archive_context_ok() ) {
			return 'date-archive';
		}
		return '';
	}

	/** Label of the most specific "include" rule of a template that matches this page. */
	private static function debug_best_rule( $rows ) {
		if ( ! is_array( $rows ) ) {
			return '';
		}
		$locations = self::flat_locations();
		$best      = -1;
		$label     = '';
		foreach ( $rows as $row ) {
			if ( ! isset( $row['loc'] ) || ( isset( $row['mode'] ) && 'include' !== $row['mode'] ) ) {
				continue;
			}
			$ids = isset( $row['ids'] ) && is_array( $row['ids'] ) ? $row['ids'] : array();
			if ( self::rule_matches( $row['loc'], $ids ) && self::score( $row['loc'] ) > $best ) {
				$best  = self::score( $row['loc'] );
				$label = isset( $locations[ $row['loc'] ] ) ? $locations[ $row['loc'] ]['label'] : $row['loc'];
			}
		}
		return $label;
	}

	/** Why a template with conditions does not apply to this page. */
	private static function debug_no_match_note( $rows ) {
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return __( 'no display conditions yet', 'elementor-addon' );
		}
		$locations = self::flat_locations();
		foreach ( $rows as $row ) {
			if ( isset( $row['mode'], $row['loc'] ) && 'exclude' === $row['mode'] ) {
				$ids = isset( $row['ids'] ) && is_array( $row['ids'] ) ? $row['ids'] : array();
				if ( self::rule_matches( $row['loc'], $ids ) ) {
					$name = isset( $locations[ $row['loc'] ] ) ? $locations[ $row['loc'] ]['label'] : $row['loc'];
					/* translators: %s: the excluded location */
					return sprintf( __( 'excluded here (Not: %s)', 'elementor-addon' ), $name );
				}
			}
		}
		return __( 'its conditions do not match this page', 'elementor-addon' );
	}

	/**
	 * What applies to this page for one template.
	 *
	 * @param WP_Post $tpl  Template post.
	 * @param string  $type Template type.
	 * @return array id, title, state (off|lost|active), matched, score, prio, rule, note
	 */
	private static function debug_candidate( $tpl, $type ) {
		$id   = (int) $tpl->ID;
		$prio = get_post_meta( $id, self::META_PRIORITY, true );
		$row  = array(
			'id'      => $id,
			'title'   => '' !== $tpl->post_title ? $tpl->post_title : __( '(no title)', 'elementor-addon' ),
			'state'   => 'off',
			'matched' => false,
			'score'   => -1,
			'prio'    => '' === $prio ? 10 : (int) $prio,
			'rule'    => '',
			'note'    => '',
		);

		if ( 'publish' !== $tpl->post_status ) {
			/* translators: %s: post status, e.g. draft */
			$row['note'] = sprintf( __( 'not published (%s)', 'elementor-addon' ), $tpl->post_status );
			return $row;
		}
		if ( 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) ) {
			$row['note'] = __( 'not designed with Elementor yet', 'elementor-addon' );
			return $row;
		}

		// Search Results, 404, Author Archive and Date Archive are matched by the page itself.
		$fixed = self::fixed_locations();
		if ( isset( $fixed[ $type ] ) ) {
			$labels = array(
				'search'         => __( 'every search results page', 'elementor-addon' ),
				'not-found'      => __( 'every page not found (404)', 'elementor-addon' ),
				'author-archive' => __( 'every author page', 'elementor-addon' ),
				'date-archive'   => __( 'every year, month and day page', 'elementor-addon' ),
				'cart'           => __( 'the Cart page', 'elementor-addon' ),
				'checkout'       => __( 'the Checkout page', 'elementor-addon' ),
				'my-account'     => __( 'every My Account page', 'elementor-addon' ),
				'order-received' => __( 'the Thank You page after an order', 'elementor-addon' ),
			);
			$row['matched'] = true;
			$row['score']   = 40;
			$row['rule']    = $labels[ $type ];
			return $row;
		}

		$conditions = get_post_meta( $id, self::META_CONDITIONS, true );
		$score      = self::evaluate( $conditions );
		if ( $score >= 0 ) {
			$row['matched'] = true;
			$row['score']   = $score;
			$row['rule']    = self::debug_best_rule( $conditions );
			return $row;
		}

		$row['note'] = self::debug_no_match_note( $conditions );
		return $row;
	}

	/** Templates of one type (drafts included), newest first. */
	private static function debug_templates( $type ) {
		return get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 100,
				'orderby'        => 'ID',
				'order'          => 'DESC',
				'no_found_rows'  => true,
				'meta_key'       => self::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $type, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
	}

	/**
	 * Header, footer or body: one winner (the real one from get_active_id()) and why the others lost or do not apply.
	 *
	 * @return array label, type, rows
	 */
	private static function debug_group( $type ) {
		$types  = self::types();
		$winner = (int) self::get_active_id( $type );
		$rows   = array();
		$win    = null;

		foreach ( self::debug_templates( $type ) as $tpl ) {
			$row = self::debug_candidate( $tpl, $type );
			if ( $winner && $winner === $row['id'] ) {
				$row['state'] = 'active';
				$win          = $row;
			}
			$rows[] = $row;
		}

		foreach ( $rows as $i => $row ) {
			if ( ! $row['matched'] || 'active' === $row['state'] ) {
				continue;
			}
			$rows[ $i ]['state'] = 'lost';
			if ( ! $win ) {
				$rows[ $i ]['note'] = __( 'matches, but is not used on this request', 'elementor-addon' );
			} elseif ( $win['score'] > $row['score'] ) {
				/* translators: 1: winning template, 2: its score, 3: this template's score */
				$rows[ $i ]['note'] = sprintf( __( 'loses: "%1$s" is more specific (%2$d vs %3$d)', 'elementor-addon' ), $win['title'], $win['score'], $row['score'] );
			} elseif ( $win['prio'] > $row['prio'] ) {
				/* translators: 1: winning priority, 2: this priority */
				$rows[ $i ]['note'] = sprintf( __( 'loses on priority (%1$d vs %2$d)', 'elementor-addon' ), $win['prio'], $row['prio'] );
			} else {
				$rows[ $i ]['note'] = __( 'same specificity and priority: the newest template wins', 'elementor-addon' );
			}
		}

		return array(
			'key'   => $type,
			'label' => isset( $types[ $type ] ) ? $types[ $type ] : $type,
			'rows'  => $rows,
		);
	}

	/** Popups: every one can show at once, so "active" means it applies to this page and visitor. */
	private static function debug_popup_group() {
		$shown = self::get_popup_ids();
		$rows  = array();

		foreach ( self::debug_templates( 'popup' ) as $tpl ) {
			$row = self::debug_candidate( $tpl, 'popup' );
			if ( $row['matched'] ) {
				if ( in_array( $row['id'], $shown, true ) ) {
					$row['state'] = 'active';
				} else {
					$row['state'] = 'off';
					$users        = self::popup_settings( $row['id'] );
					$users        = $users['users'];
					if ( 'out' === $users && is_user_logged_in() ) {
						$row['note'] = __( 'matches, but is only for logged-out visitors', 'elementor-addon' );
					} elseif ( 'in' === $users && ! is_user_logged_in() ) {
						$row['note'] = __( 'matches, but is only for logged-in visitors', 'elementor-addon' );
					} else {
						$row['note'] = __( 'matches, but is not shown on this request', 'elementor-addon' );
					}
				}
			}
			$rows[] = $row;
		}

		return array(
			'key'   => 'popup',
			'label' => __( 'Popups', 'elementor-addon' ),
			'rows'  => $rows,
		);
	}

	/**
	 * Everything the badge shows for the current page.
	 *
	 * @return array[] Groups of array( key, label, rows ).
	 */
	public static function debug_report() {
		$groups   = array();
		$groups[] = self::debug_group( 'header' );
		$groups[] = self::debug_group( 'footer' );

		$body = self::debug_body_type();
		if ( '' !== $body ) {
			$groups[] = self::debug_group( $body );
		}

		$groups[] = self::debug_popup_group();
		return $groups;
	}

	/* ---------------------------------------------------------------
	 * The admin bar item
	 * ------------------------------------------------------------- */

	/** One line of the badge: status dot, name, then the detail in a lighter colour. */
	private static function debug_line( array $row, $with_score ) {
		$detail = array();
		if ( 'off' === $row['state'] ) {
			$detail[] = $row['note'];
		} else {
			if ( '' !== $row['rule'] ) {
				$detail[] = $row['rule'];
			}
			if ( $with_score ) {
				/* translators: %d: specificity score */
				$detail[] = sprintf( __( 'score %d', 'elementor-addon' ), $row['score'] );
			}
			/* translators: %d: priority */
			$detail[] = sprintf( __( 'priority %d', 'elementor-addon' ), $row['prio'] );
			if ( 'lost' === $row['state'] ) {
				$detail[] = $row['note'];
			}
		}

		$dot = 'active' === $row['state'] ? ' is-active' : ( 'lost' === $row['state'] ? ' is-lost' : '' );

		return '<span class="imagint-tb-dot' . esc_attr( $dot ) . '"></span><strong>' . esc_html( $row['title'] ) . '</strong>'
			. '<span class="imagint-tb-note">' . esc_html( implode( ' · ', array_filter( $detail ) ) ) . '</span>';
	}

	public function admin_bar_badge( $bar ) {
		if ( ! $bar instanceof WP_Admin_Bar || ! self::debug_badge_allowed() ) {
			return;
		}

		$groups = self::debug_report();
		$active = 0;
		foreach ( $groups as $group ) {
			foreach ( $group['rows'] as $row ) {
				if ( 'active' === $row['state'] ) {
					++$active;
				}
			}
		}

		$bar->add_node(
			array(
				'id'    => 'imagint-tb',
				'title' => '<span class="ab-icon" aria-hidden="true"></span><span class="ab-label">' . esc_html(
					$active
						/* translators: %d: number of templates in use on this page */
						? sprintf( __( 'Templates: %d active', 'elementor-addon' ), $active )
						: __( 'Templates: none active', 'elementor-addon' )
				) . '</span>',
				'href'  => admin_url( 'edit.php?post_type=' . self::CPT ),
				'meta'  => array(
					'class' => 'imagint-tb-badge',
					'title' => __( 'Which Theme Builder templates are used on this page', 'elementor-addon' ),
				),
			)
		);

		foreach ( $groups as $group ) {
			$key         = sanitize_key( $group['key'] );
			$group_id    = 'imagint-tb-g-' . $key;
			$is_popups   = 'popup' === $group['key'];
			$active_rows = array_values( wp_list_filter( $group['rows'], array( 'state' => 'active' ) ) );

			if ( $is_popups ) {
				$title = $active_rows
					/* translators: %d: number of popups that apply to this page */
					? sprintf( __( 'Popups: %d here', 'elementor-addon' ), count( $active_rows ) )
					: __( 'Popups: none here', 'elementor-addon' );
				$title = esc_html( $title );
			} elseif ( $active_rows ) {
				$title = esc_html( $group['label'] ) . ': <strong>' . esc_html( $active_rows[0]['title'] ) . '</strong>';
			} else {
				$title = esc_html( $group['label'] ) . ': <span class="imagint-tb-note">' . esc_html__( "the theme's own", 'elementor-addon' ) . '</span>';
			}

			$bar->add_node(
				array(
					'id'     => $group_id,
					'parent' => 'imagint-tb',
					'title'  => $title,
					'href'   => $active_rows ? get_edit_post_link( $active_rows[0]['id'], 'raw' ) : false,
					'meta'   => array( 'title' => __( 'Click to open the active template and its conditions', 'elementor-addon' ) ),
				)
			);

			foreach ( array_slice( $group['rows'], 0, 15 ) as $row ) {
				$bar->add_node(
					array(
						'id'     => $group_id . '-' . (int) $row['id'],
						'parent' => $group_id,
						'title'  => self::debug_line( $row, ! $is_popups ),
						'href'   => get_edit_post_link( $row['id'], 'raw' ),
					)
				);
			}
		}

		$bar->add_node(
			array(
				'id'     => 'imagint-tb-manage',
				'parent' => 'imagint-tb',
				'title'  => esc_html__( 'Manage templates', 'elementor-addon' ),
				'href'   => admin_url( 'edit.php?post_type=' . self::CPT ),
			)
		);
	}
}
