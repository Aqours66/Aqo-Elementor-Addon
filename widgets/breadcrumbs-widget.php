<?php
/**
 * Breadcrumbs Widget
 *
 * A "Home › Category › Post" trail for the current page. Works on pages, posts,
 * custom post types (with their archive and taxonomy), WooCommerce products,
 * category / tag / taxonomy / author / date archives, search results and 404.
 * Inside a Single Post template it shows the trail of the preview post while you
 * design, and the real post for visitors. Optional schema.org BreadcrumbList.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Breadcrumbs_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	public function get_name() {
		return 'imagint_breadcrumbs';
	}

	public function get_title() {
		return __( 'Breadcrumbs', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-product-breadcrumbs';
	}

	public function get_keywords() {
		return array( 'breadcrumb', 'breadcrumbs', 'trail', 'path', 'navigation', 'seo', 'single', 'post' );
	}

	public function get_style_depends() {
		return array( 'post-dynamic-style', 'post-nav-style' );
	}

	/** Public taxonomies as slug => label. */
	private function taxonomy_options() {
		$options = array( 'auto' => __( 'Automatic', 'elementor-addon' ) );
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $slug => $tax ) {
			if ( 'post_format' === $slug ) {
				continue;
			}
			$options[ $slug ] = $tax->labels->singular_name;
		}
		return $options;
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */

		$this->start_controls_section(
			'section_trail',
			array(
				'label' => __( 'Breadcrumbs', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'before_text',
			array(
				'label'       => __( 'Text Before', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'For example: You are here:', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_home',
			array(
				'label'        => __( 'Show Home', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'home_text',
			array(
				'label'     => __( 'Home Text', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Home', 'elementor-addon' ),
				'condition' => array( 'show_home' => 'yes' ),
			)
		);

		$this->add_control(
			'home_icon',
			array(
				'label'       => __( 'Home Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'condition'   => array( 'show_home' => 'yes' ),
			)
		);

		$this->add_control(
			'separator_type',
			array(
				'label'     => __( 'Separator', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'chevron',
				'separator' => 'before',
				'options'   => array(
					'chevron' => '›',
					'raquo'   => '»',
					'slash'   => '/',
					'dash'    => '–',
					'dot'     => '•',
					'arrow'   => '→',
					'icon'    => __( 'Icon', 'elementor-addon' ),
					'custom'  => __( 'Custom text', 'elementor-addon' ),
				),
			)
		);

		$this->add_control(
			'separator_text',
			array(
				'label'     => __( 'Custom Separator', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '|',
				'condition' => array( 'separator_type' => 'custom' ),
			)
		);

		$this->add_control(
			'separator_icon',
			array(
				'label'       => __( 'Separator Icon', 'elementor-addon' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'condition'   => array( 'separator_type' => 'icon' ),
			)
		);

		$this->add_control(
			'show_archive',
			array(
				'label'        => __( 'Show Posts Page / Post Type Archive', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Adds the Blog page (posts) or the archive / Shop page (custom post types, products) before the category.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'show_terms',
			array(
				'label'        => __( 'Show Category Trail', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'elementor-addon' ),
				'description' => __( 'How posts are grouped, for example Categories or Tags. Pick the group you want to use.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'auto',
				'options'   => $this->taxonomy_options(),
				'condition' => array( 'show_terms' => 'yes' ),
			)
		);

		$this->add_control(
			'show_current',
			array(
				'label'        => __( 'Show Current Page', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'current_link',
			array(
				'label'        => __( 'Link The Current Page', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'show_current' => 'yes' ),
			)
		);

		$this->add_control(
			'title_limit',
			array(
				'label'       => __( 'Shorten Titles To (characters)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( '0 or empty keeps the full title.', 'elementor-addon' ),
			)
		);

		$this->add_control(
			'schema',
			array(
				'label'        => __( 'Structured Data (schema.org)', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Adds BreadcrumbList data for search engines. Turn off if your SEO plugin already prints it.', 'elementor-addon' ),
			)
		);

		$this->end_controls_section();

		$this->register_preview_post_section();

		/* ---------------- Style ---------------- */

		$this->start_controls_section(
			'section_style_trail',
			array(
				'label' => __( 'Breadcrumbs', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'elementor-addon' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'elementor-addon' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .imagint-bc__list, {{WRAPPER}} .imagint-bc__before' => 'justify-content: {{VALUE}};',
					'{{WRAPPER}} .imagint-bc'                                          => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bc_typography',
				'selector' => '{{WRAPPER}} .imagint-bc',
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'     => __( 'Space Around Separator', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'default'   => array( 'size' => 8, 'unit' => 'px' ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-bc__list' => 'gap: 0.25em {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-bc__item' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'tabs_bc_colors' );

		$this->start_controls_tab( 'tab_bc_normal', array( 'label' => __( 'Normal', 'elementor-addon' ) ) );

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-bc__link, {{WRAPPER}} .imagint-bc__link:visited' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_bc_hover', array( 'label' => __( 'Hover', 'elementor-addon' ) ) );

		$this->add_control(
			'link_color_hover',
			array(
				'label'     => __( 'Link Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-bc__link:hover, {{WRAPPER}} .imagint-bc__link:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'link_underline_hover',
			array(
				'label'        => __( 'Underline', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'selectors'    => array(
					'{{WRAPPER}} .imagint-bc__link:hover' => 'text-decoration: underline;',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'current_color',
			array(
				'label'     => __( 'Current Page Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .imagint-bc__current' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'before_color',
			array(
				'label'     => __( 'Text Before Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-bc__before' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'separator_color',
			array(
				'label'     => __( 'Separator Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-bc__sep' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'separator_size',
			array(
				'label'     => __( 'Separator / Icon Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 6, 'max' => 40 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-bc__sep'      => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-bc__sep svg, {{WRAPPER}} .imagint-bc__home-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-bc__home-icon' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/* ------------------------------------------------------------
	 * Trail
	 * ---------------------------------------------------------- */

	/** Shorten a label to $limit characters. */
	private function shorten( $text, $limit ) {
		$text = wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) );
		if ( $limit > 0 && function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $limit ) {
			return rtrim( mb_substr( $text, 0, $limit ) ) . '…';
		}
		return $text;
	}

	/** The page that lists blog posts ("Posts page" in Settings → Reading), or null. */
	private function posts_page() {
		if ( 'page' !== get_option( 'show_on_front' ) ) {
			return null;
		}
		$id = (int) get_option( 'page_for_posts' );
		if ( ! $id ) {
			return null;
		}
		return array( get_the_title( $id ), get_permalink( $id ) );
	}

	/** Archive crumb for a post type (Blog page for posts, Shop page for products), or null. */
	private function archive_crumb( $post_type ) {
		if ( 'post' === $post_type ) {
			return $this->posts_page();
		}
		if ( 'page' === $post_type ) {
			return null;
		}
		if ( 'product' === $post_type && function_exists( 'wc_get_page_id' ) ) {
			$shop = (int) wc_get_page_id( 'shop' );
			if ( $shop > 0 ) {
				return array( get_the_title( $shop ), get_permalink( $shop ) );
			}
		}
		$obj = get_post_type_object( $post_type );
		if ( $obj && $obj->has_archive ) {
			$url = get_post_type_archive_link( $post_type );
			if ( $url ) {
				return array( $obj->labels->name, $url );
			}
		}
		return null;
	}

	/** Which taxonomy to use for a post's trail. */
	private function pick_taxonomy( $post, $wanted ) {
		if ( 'auto' !== $wanted && $wanted && taxonomy_exists( $wanted ) && is_object_in_taxonomy( $post->post_type, $wanted ) ) {
			return $wanted;
		}
		if ( 'post' === $post->post_type ) {
			return 'category';
		}
		if ( 'product' === $post->post_type && taxonomy_exists( 'product_cat' ) ) {
			return 'product_cat';
		}
		$candidates = array();
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $slug => $tax ) {
			if ( ! $tax->public || 'post_format' === $slug ) {
				continue;
			}
			// Hierarchical taxonomies (categories) make a better trail than tags.
			$candidates[ $slug ] = $tax->hierarchical ? 0 : 1;
		}
		asort( $candidates );
		foreach ( array_keys( $candidates ) as $slug ) {
			$terms = get_the_terms( $post, $slug );
			if ( $terms && ! is_wp_error( $terms ) ) {
				return $slug;
			}
		}
		return '';
	}

	/** The term that represents the post in the trail (primary term if an SEO plugin set one). */
	private function pick_term( $post, $taxonomy ) {
		$terms = get_the_terms( $post, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}

		$primary = 0;
		if ( function_exists( 'yoast_get_primary_term_id' ) ) {
			$primary = (int) yoast_get_primary_term_id( $taxonomy, $post );
		}
		if ( ! $primary && 'category' === $taxonomy ) {
			$primary = (int) get_post_meta( $post->ID, 'rank_math_primary_category', true );
		}
		if ( $primary ) {
			foreach ( $terms as $term ) {
				if ( (int) $term->term_id === $primary ) {
					return $term;
				}
			}
		}

		// Otherwise the deepest term wins (the most specific category).
		$best  = null;
		$depth = -1;
		foreach ( $terms as $term ) {
			$d = is_taxonomy_hierarchical( $taxonomy ) ? count( get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) ) : 0;
			if ( $d > $depth || ( $d === $depth && $best && $term->term_id < $best->term_id ) ) {
				$best  = $term;
				$depth = $d;
			}
		}
		return $best;
	}

	/** Crumbs for a term: its ancestors (top first) and, unless $skip_self, the term. */
	private function term_crumbs( $term, $skip_self = false ) {
		$out = array();
		if ( is_taxonomy_hierarchical( $term->taxonomy ) ) {
			foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $anc_id ) {
				$anc = get_term( $anc_id, $term->taxonomy );
				if ( $anc && ! is_wp_error( $anc ) ) {
					$out[] = array( $anc->name, get_term_link( $anc ) );
				}
			}
		}
		if ( ! $skip_self ) {
			$link  = get_term_link( $term );
			$out[] = array( $term->name, is_wp_error( $link ) ? null : $link );
		}
		return $out;
	}

	/** Trail for one post / page / product. Last crumb is the post itself. */
	private function single_crumbs( $post, array $settings ) {
		$out = array();

		if ( 'yes' === $settings['show_archive'] ) {
			$arc = $this->archive_crumb( $post->post_type );
			if ( $arc ) {
				$out[] = $arc;
			}
		}

		if ( 'yes' === $settings['show_terms'] && 'page' !== $post->post_type ) {
			$tax = $this->pick_taxonomy( $post, $settings['taxonomy'] );
			if ( $tax ) {
				$term = $this->pick_term( $post, $tax );
				if ( $term ) {
					$out = array_merge( $out, $this->term_crumbs( $term ) );
				}
			}
		}

		// Parent pages (pages, hierarchical custom post types, attachments).
		$parents = array();
		if ( 'attachment' === $post->post_type && $post->post_parent ) {
			$parents = array( (int) $post->post_parent );
		} elseif ( is_post_type_hierarchical( $post->post_type ) ) {
			$parents = array_reverse( get_post_ancestors( $post ) );
		}
		foreach ( $parents as $pid ) {
			$out[] = array( get_the_title( $pid ), get_permalink( $pid ) );
		}

		$out[] = array( get_the_title( $post ), get_permalink( $post ) );
		return $out;
	}

	/** Archive-type trails from the main query. Returns null when the page is not an archive. */
	private function archive_crumbs( array $settings ) {
		if ( is_home() && ! is_front_page() ) {
			$page = (int) get_option( 'page_for_posts' );
			return array( array( $page ? get_the_title( $page ) : __( 'Blog', 'elementor-addon' ), null ) );
		}

		if ( is_search() ) {
			/* translators: %s: search words */
			return array( array( sprintf( __( 'Search results for “%s”', 'elementor-addon' ), get_search_query() ), null ) );
		}

		if ( is_404() ) {
			return array( array( __( '404 — Page not found', 'elementor-addon' ), null ) );
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( ! $term || empty( $term->taxonomy ) ) {
				return null;
			}
			$out = array();
			if ( 'yes' === $settings['show_archive'] ) {
				$tax_obj = get_taxonomy( $term->taxonomy );
				$types   = $tax_obj ? array_values( $tax_obj->object_type ) : array();
				if ( 1 === count( $types ) || in_array( 'post', $types, true ) ) {
					$arc = $this->archive_crumb( in_array( 'post', $types, true ) ? 'post' : $types[0] );
					if ( $arc ) {
						$out[] = $arc;
					}
				}
			}
			$out = array_merge( $out, $this->term_crumbs( $term, true ) );
			$out[] = array( $term->name, null );
			return $out;
		}

		if ( is_post_type_archive() ) {
			$pt = get_query_var( 'post_type' );
			if ( is_array( $pt ) ) {
				$pt = reset( $pt );
			}
			$title = post_type_archive_title( '', false );
			if ( ! $title && $pt ) {
				$obj   = get_post_type_object( $pt );
				$title = $obj ? $obj->labels->name : '';
			}
			return array( array( $title, null ) );
		}

		if ( is_author() ) {
			$author = get_queried_object();
			/* translators: %s: author name */
			return array( array( sprintf( __( 'Author: %s', 'elementor-addon' ), $author ? $author->display_name : '' ), null ) );
		}

		if ( is_year() || is_month() || is_day() ) {
			$year  = (int) get_query_var( 'year' );
			$month = (int) get_query_var( 'monthnum' );
			$day   = (int) get_query_var( 'day' );
			$out   = array();

			if ( is_year() ) {
				$out[] = array( (string) $year, null );
			} else {
				$out[] = array( (string) $year, get_year_link( $year ) );
				if ( is_month() ) {
					$out[] = array( wp_date( 'F', mktime( 0, 0, 0, $month, 1, $year ) ), null );
				} else {
					$out[] = array( wp_date( 'F', mktime( 0, 0, 0, $month, 1, $year ) ), get_month_link( $year, $month ) );
					$out[] = array( (string) $day, null );
				}
			}
			return $out;
		}

		return null;
	}

	/**
	 * Designing a template: the trail of the preview post (or a sample for the
	 * Search Results and 404 templates).
	 */
	private function editor_crumbs( array $settings ) {
		$tpl = get_post();
		if ( $tpl && class_exists( 'Imagint_Theme_Builder' ) && Imagint_Theme_Builder::CPT === $tpl->post_type ) {
			$type = get_post_meta( $tpl->ID, Imagint_Theme_Builder::META_TYPE, true );
			if ( 'search' === $type ) {
				/* translators: %s: search words */
				return array( array( sprintf( __( 'Search results for “%s”', 'elementor-addon' ), __( 'example', 'elementor-addon' ) ), null ) );
			}
			if ( 'not-found' === $type ) {
				return array( array( __( '404 — Page not found', 'elementor-addon' ), null ) );
			}
			if ( 'product-archive' === $type ) {
				return array( array( __( 'Shop', 'elementor-addon' ), null ) );
			}
		}

		$post = $this->resolve_post( $settings );
		return $post ? $this->single_crumbs( $post, $settings ) : array();
	}

	/** Full trail as a list of array( label, url|null ). */
	private function build_trail( array $settings ) {
		$crumbs = null;

		if ( $this->context_is_editing() ) {
			$crumbs = $this->editor_crumbs( $settings );
		} elseif ( is_front_page() ) {
			$crumbs = array();
		} else {
			$crumbs = $this->archive_crumbs( $settings );

			if ( null === $crumbs ) {
				$post   = is_singular() ? get_queried_object() : null;
				$post   = ( $post instanceof WP_Post ) ? $post : $this->resolve_post( $settings );
				$crumbs = $post ? $this->single_crumbs( $post, $settings ) : array();
			}
		}

		if ( 'yes' === $settings['show_home'] ) {
			$home = ! empty( $settings['home_text'] ) ? $settings['home_text'] : __( 'Home', 'elementor-addon' );
			array_unshift( $crumbs, array( $home, home_url( '/' ), 'home' ) );
		}

		return $crumbs;
	}

	private function separator_html( array $settings ) {
		$map = array(
			'chevron' => '›',
			'raquo'   => '»',
			'slash'   => '/',
			'dash'    => '–',
			'dot'     => '•',
			'arrow'   => '→',
		);
		$type = $settings['separator_type'];

		if ( 'icon' === $type && ! empty( $settings['separator_icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $settings['separator_icon'], array( 'aria-hidden' => 'true' ) );
			return ob_get_clean();
		}
		if ( 'custom' === $type ) {
			return esc_html( $settings['separator_text'] );
		}
		return esc_html( isset( $map[ $type ] ) ? $map[ $type ] : '›' );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$trail    = $this->build_trail( $settings );

		if ( ! $trail ) {
			$this->context_notice( __( 'There are no breadcrumbs to show here (the home page has none).', 'elementor-addon' ) );
			return;
		}

		// "Show current page" off: drop the last crumb (only when more than one is left).
		if ( 'yes' !== $settings['show_current'] && count( $trail ) > 1 ) {
			array_pop( $trail );
		}

		$limit = ! empty( $settings['title_limit'] ) ? absint( $settings['title_limit'] ) : 0;
		$sep   = '<span class="imagint-bc__sep" aria-hidden="true">' . $this->separator_html( $settings ) . '</span>';
		$last  = count( $trail ) - 1;
		$items = '';
		$ld    = array();

		foreach ( $trail as $i => $crumb ) {
			$label   = $this->shorten( $crumb[0], $limit );
			$url     = ! empty( $crumb[1] ) && ! is_wp_error( $crumb[1] ) ? $crumb[1] : '';
			$is_home = isset( $crumb[2] ) && 'home' === $crumb[2];
			$is_last = ( $i === $last );

			if ( '' === $label && ! $is_home ) {
				continue;
			}

			$icon = '';
			if ( $is_home && ! empty( $settings['home_icon']['value'] ) ) {
				ob_start();
				Icons_Manager::render_icon( $settings['home_icon'], array( 'aria-hidden' => 'true' ) );
				$icon = '<span class="imagint-bc__home-icon">' . ob_get_clean() . '</span>';
			}

			$text    = '<span class="imagint-bc__text">' . esc_html( $label ) . '</span>';
			$content = $icon . $text;

			$linked = $url && ( ! $is_last || 'yes' === $settings['current_link'] );

			if ( $linked ) {
				$cls  = 'imagint-bc__link' . ( $is_last ? ' imagint-bc__current' : '' );
				$attr = $is_last ? ' aria-current="page"' : '';
				$body = '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '"' . $attr . '>' . $content . '</a>';
			} elseif ( $is_last ) {
				$body = '<span class="imagint-bc__current" aria-current="page">' . $content . '</span>';
			} else {
				$body = '<span class="imagint-bc__static">' . $content . '</span>';
			}

			$items .= '<li class="imagint-bc__item' . ( $is_last ? ' is-last' : '' ) . '">' . $body . ( $is_last ? '' : $sep ) . '</li>';

			$entry = array(
				'@type'    => 'ListItem',
				'position' => count( $ld ) + 1,
				'name'     => $label,
			);
			if ( $url ) {
				$entry['item'] = $url;
			}
			$ld[] = $entry;
		}

		if ( '' === $items ) {
			return;
		}

		$before = '';
		if ( ! empty( $settings['before_text'] ) ) {
			$before = '<span class="imagint-bc__before">' . esc_html( $settings['before_text'] ) . '</span>';
		}

		echo '<nav class="imagint-bc" aria-label="' . esc_attr__( 'Breadcrumbs', 'elementor-addon' ) . '">' . $before . '<ol class="imagint-bc__list">' . $items . '</ol></nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped above.

		// Structured data: front end only, and once per page even with several widgets.
		static $printed = false;
		if ( 'yes' === $settings['schema'] && ! $printed && ! $this->context_is_editing() && count( $ld ) > 0 ) {
			$printed = true;
			echo '<script type="application/ld+json">' . wp_json_encode(
				array(
					'@context'        => 'https://schema.org',
					'@type'           => 'BreadcrumbList',
					'itemListElement' => $ld,
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON built from data and encoded.
		}
	}
}
