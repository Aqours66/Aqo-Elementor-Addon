<?php
/**
 * Post Context trait
 *
 * Shared by the dynamic post widgets (Post Title, Post Content, Post Excerpt,
 * Featured Image, Post Meta). It answers one question: "which post should this
 * widget show?"
 *
 *  - On the front end, and inside Loop Grid / Loop Carousel item templates, it is
 *    WordPress' current post (the loop post).
 *  - While a template (Elementor library or Templates from this addon) is being
 *    designed, there is no real post, so a preview post is used instead: the one
 *    typed in "Preview post ID" (Editor Preview), or else the newest published post.
 *    Visitors never see the preview post.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Imagint_Post_Context {

	/* ------------------------------------------------------------
	 * Controls
	 * ---------------------------------------------------------- */

	/** "Editor Preview" section: lets the user pick which post a template previews. */
	protected function register_preview_post_section() {
		$this->start_controls_section(
			'section_preview_post',
			array(
				'label' => __( 'Editor Preview', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'preview_post_id',
			array(
				'label'       => __( 'Preview Post ID', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( 'Only used while you design a template in the editor. Leave empty to preview the newest published post. Visitors always see the real post.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Which post?
	 * ---------------------------------------------------------- */

	/** Post types that are templates, never real content. */
	protected function context_template_types() {
		return array(
			'elementor_library',
			class_exists( 'Imagint_Theme_Builder' ) ? Imagint_Theme_Builder::CPT : 'imagint_template',
		);
	}

	/** True inside the Elementor editor or its preview frame. */
	protected function context_is_editing() {
		return Plugin::$instance->editor->is_edit_mode() || Plugin::$instance->preview->is_preview_mode();
	}

	/**
	 * The post to show, or null when there is none.
	 *
	 * @param array $settings Widget settings.
	 * @return WP_Post|null
	 */
	protected function resolve_post( array $settings ) {
		$post        = get_post();
		$is_template = $post && in_array( $post->post_type, $this->context_template_types(), true );

		if ( $post && ! $is_template ) {
			return $post;
		}

		// A template is the "current post": only designers get a preview post.
		if ( $this->context_is_editing() || current_user_can( 'edit_posts' ) ) {
			return $this->get_preview_post( $settings );
		}

		return null;
	}

	protected function get_preview_post( array $settings ) {
		$id = isset( $settings['preview_post_id'] ) ? absint( $settings['preview_post_id'] ) : 0;

		if ( $id ) {
			$chosen = get_post( $id );
			if ( $chosen && ! in_array( $chosen->post_type, $this->context_template_types(), true ) ) {
				return $chosen;
			}
		}

		// Loop item template: the post type / post chosen in its "Template settings".
		$tpl = get_post();
		if ( $tpl && class_exists( 'Imagint_Theme_Builder' ) && Imagint_Theme_Builder::CPT === $tpl->post_type ) {
			$src = Imagint_Theme_Builder::preview_source( $tpl->ID );

			if ( $src['post'] ) {
				$picked = get_post( $src['post'] );
				if ( $picked && ! in_array( $picked->post_type, $this->context_template_types(), true ) ) {
					return $picked;
				}
			}

			if ( $src['type'] ) {
				static $by_type = array();
				if ( ! array_key_exists( $src['type'], $by_type ) ) {
					$found                   = get_posts(
						array(
							'post_type'        => $src['type'],
							'post_status'      => 'publish',
							'numberposts'      => 1,
							'orderby'          => 'date',
							'order'            => 'DESC',
							'suppress_filters' => true,
						)
					);
					$by_type[ $src['type'] ] = $found ? $found[0] : null;
				}
				if ( $by_type[ $src['type'] ] ) {
					return $by_type[ $src['type'] ];
				}
			}
		}

		static $latest = null;
		if ( null === $latest ) {
			$latest = false;
			$types  = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
			// Blog posts first, then any public type.
			foreach ( array( array( 'post' ), $types ) as $try ) {
				$found = get_posts(
					array(
						'post_type'        => $try,
						'post_status'      => 'publish',
						'numberposts'      => 1,
						'orderby'          => 'date',
						'order'            => 'DESC',
						'suppress_filters' => true,
					)
				);
				if ( $found ) {
					$latest = $found[0];
					break;
				}
			}
		}

		return $latest ? $latest : null;
	}

	/**
	 * Run a callback with $post as WordPress' current post, then put the previous
	 * one back. Safe inside Loop Grid items (it never calls wp_reset_postdata()).
	 *
	 * @param WP_Post  $post     The post.
	 * @param callable $callback What to run.
	 */
	protected function with_post( $post, $callback ) {
		$prev = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$swap = ! $prev || (int) $prev->ID !== (int) $post->ID;

		if ( $swap ) {
			$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $post );
		}

		try {
			call_user_func( $callback );
		} finally {
			if ( $swap ) {
				if ( $prev ) {
					$GLOBALS['post'] = $prev; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
					setup_postdata( $prev );
				} else {
					unset( $GLOBALS['post'] );
				}
			}
		}
	}

	/**
	 * Heading of the page being shown when it is an archive: the shop or category
	 * name, a tag, an author, a date, the blog page or a search. While a template is
	 * designed there is no archive yet, so a sample is returned instead.
	 *
	 * @return string Plain text, '' when the page is not an archive.
	 */
	protected function context_archive_heading() {
		if ( function_exists( 'is_shop' ) && ( is_shop() || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ) && function_exists( 'woocommerce_page_title' ) ) {
			return wp_strip_all_tags( woocommerce_page_title( false ) );
		}
		if ( is_search() ) {
			/* translators: %s: search words */
			return sprintf( __( 'Search results for “%s”', 'elementor-addon' ), get_search_query() );
		}
		if ( is_home() && ! is_front_page() ) {
			return wp_strip_all_tags( single_post_title( '', false ) );
		}
		if ( is_archive() ) {
			// "Category: Shoes" becomes "Shoes".
			add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
			$title = get_the_archive_title();
			remove_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
			return wp_strip_all_tags( $title );
		}

		if ( $this->context_is_editing() ) {
			$shop = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
			$name = $shop > 0 ? get_the_title( $shop ) : '';
			return '' !== $name ? $name : __( 'Archive heading', 'elementor-addon' );
		}
		return '';
	}

	/**
	 * Description of the archive being shown: the category / tag description, or the
	 * excerpt of the Shop page. A sample while a template is designed.
	 *
	 * @return string Plain text, '' when there is none.
	 */
	protected function context_archive_description() {
		$is_shop = function_exists( 'is_shop' ) && is_shop() && ! is_search();

		if ( $is_shop ) {
			if ( (int) get_query_var( 'paged' ) > 1 || ! function_exists( 'wc_get_page_id' ) ) {
				return '';
			}
			$shop = get_post( (int) wc_get_page_id( 'shop' ) );
			if ( ! $shop ) {
				return '';
			}
			if ( has_excerpt( $shop ) ) {
				return trim( wp_strip_all_tags( $shop->post_excerpt ) );
			}
			// A page designed with Elementor has no readable text of its own.
			if ( 'builder' === get_post_meta( $shop->ID, '_elementor_edit_mode', true ) ) {
				return '';
			}
			return trim( wp_strip_all_tags( strip_shortcodes( $shop->post_content ) ) );
		}

		if ( is_archive() && ! is_search() ) {
			if ( is_category() || is_tag() || is_tax() ) {
				return trim( wp_strip_all_tags( term_description() ) );
			}
			return trim( wp_strip_all_tags( get_the_archive_description() ) );
		}

		if ( $this->context_is_editing() ) {
			return __( 'The description of the shop or category is shown here.', 'elementor-addon' );
		}
		return '';
	}

	/** A small grey note, shown only in the editor. */
	protected function context_notice( $text ) {
		if ( ! $this->context_is_editing() ) {
			return;
		}
		echo '<div class="imagint-post-notice">' . esc_html( $text ) . '</div>';
	}

	/** Link target for a "link to" setting: none | post | custom. */
	protected function context_link_attributes( $key, array $settings, $post ) {
		$mode = isset( $settings['link_to'] ) ? $settings['link_to'] : 'none';

		if ( 'post' === $mode ) {
			$this->add_render_attribute( $key, 'href', esc_url( get_permalink( $post ) ) );
		} elseif ( 'custom' === $mode && ! empty( $settings['custom_link']['url'] ) ) {
			$this->add_link_attributes( $key, $settings['custom_link'] );
		} else {
			return false;
		}

		if ( 'post' === $mode && ! empty( $settings['new_tab'] ) && 'yes' === $settings['new_tab'] ) {
			$this->add_render_attribute( $key, 'target', '_blank' );
			$this->add_render_attribute( $key, 'rel', 'noopener' );
		}

		return true;
	}
}
