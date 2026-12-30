<?php
/**
 * Post Meta Widget
 *
 * A row (or column) of facts about the current post / loop post: author, date,
 * last modified, time, comments and categories / tags / any taxonomy, each with
 * an optional icon and text in front.
 *
 * @package Elementor_Addon
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Elementor_Post_Meta_Widget extends Imagint_Base_Widget {

	use Imagint_Post_Context;

	public function get_name() {
		return 'imagint_post_meta';
	}

	public function get_title() {
		return __( 'Post Meta', 'elementor-addon' );
	}

	public function get_icon() {
		return 'eicon-post-info';
	}

	public function get_keywords() {
		return array( 'post', 'meta', 'info', 'author', 'date', 'category', 'tags', 'comments', 'reading time', 'read time', 'dynamic', 'loop' );
	}

	public function get_style_depends() {
		return array( 'post-dynamic-style' );
	}

	/** Public taxonomies as slug => label. */
	private function taxonomy_options() {
		$options = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $slug => $tax ) {
			if ( 'post_format' === $slug ) {
				continue;
			}
			$options[ $slug ] = $tax->labels->singular_name;
		}
		return $options ? $options : array( 'category' => __( 'Category', 'elementor-addon' ) );
	}

	protected function register_controls() {

		/* ---------------- Content ---------------- */

		$this->start_controls_section(
			'section_meta',
			array(
				'label' => __( 'Meta Items', 'elementor-addon' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'type',
			array(
				'label'   => __( 'Show', 'elementor-addon' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'author'   => __( 'Author', 'elementor-addon' ),
					'date'     => __( 'Date', 'elementor-addon' ),
					'modified' => __( 'Last modified date', 'elementor-addon' ),
					'time'     => __( 'Time', 'elementor-addon' ),
					'reading_time' => __( 'Reading time', 'elementor-addon' ),
					'comments' => __( 'Comments', 'elementor-addon' ),
					'terms'    => __( 'Categories / Tags', 'elementor-addon' ),
				),
			)
		);

		$repeater->add_control(
			'taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'elementor-addon' ),
				'description' => __( 'How posts are grouped, for example Categories or Tags. Pick the group you want to use.', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'category',
				'options'   => $this->taxonomy_options(),
				'condition' => array( 'type' => 'terms' ),
			)
		);

		$repeater->add_control(
			'prefix',
			array(
				'label'       => __( 'Text Before', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'For example: By', 'elementor-addon' ),
			)
		);

		$repeater->add_control(
			'icon',
			array(
				'label' => __( 'Icon', 'elementor-addon' ),
				'type'  => Controls_Manager::ICONS,
			)
		);

		$repeater->add_control(
			'linked',
			array(
				'label'        => __( 'Link', 'elementor-addon' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'type!' => array( 'time', 'reading_time' ) ),
			)
		);

		$repeater->add_control(
			'date_format',
			array(
				'label'       => __( 'Date Format', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_option( 'date_format' ),
				'description' => __( 'Leave empty to use the format from Settings → General.', 'elementor-addon' ),
				'condition'   => array( 'type' => array( 'date', 'modified' ) ),
			)
		);

		$repeater->add_control(
			'time_format',
			array(
				'label'       => __( 'Time Format', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_option( 'time_format' ),
				'condition'   => array( 'type' => 'time' ),
			)
		);

		$repeater->add_control(
			'comments_none',
			array(
				'label'     => __( 'Text When There Are No Comments', 'elementor-addon' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'No comments', 'elementor-addon' ),
				'condition' => array( 'type' => 'comments' ),
			)
		);

		$repeater->add_control(
			'reading_wpm',
			array(
				'label'       => __( 'Reading Speed (words per minute)', 'elementor-addon' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 200,
				'min'         => 50,
				'max'         => 600,
				'condition'   => array( 'type' => 'reading_time' ),
			)
		);

		$repeater->add_control(
			'reading_format',
			array(
				'label'       => __( 'Text', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( '{minutes} min read', 'elementor-addon' ),
				'description' => __( 'Use {minutes} where the number should go. Leave empty for the default.', 'elementor-addon' ),
				'condition'   => array( 'type' => 'reading_time' ),
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'elementor-addon' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(
					array( 'type' => 'author', 'prefix' => __( 'By', 'elementor-addon' ) ),
					array( 'type' => 'date' ),
					array( 'type' => 'terms' ),
				),
				'title_field' => '{{{ type }}}',
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'     => __( 'Layout', 'elementor-addon' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'inline',
				'separator' => 'before',
				'options'   => array(
					'inline'  => __( 'In a row', 'elementor-addon' ),
					'stacked' => __( 'Stacked', 'elementor-addon' ),
				),
			)
		);

		$this->end_controls_section();

		$this->register_preview_post_section();

		/* ---------------- Style ---------------- */

		$this->start_controls_section(
			'section_style_meta',
			array(
				'label' => __( 'Meta', 'elementor-addon' ),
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
					'{{WRAPPER}} .imagint-post-meta' => 'justify-content: {{VALUE}};',
					'{{WRAPPER}} .imagint-post-meta.is-stacked' => 'align-items: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'meta_typography',
				'selector' => '{{WRAPPER}} .imagint-post-meta',
			)
		);

		$this->add_control(
			'meta_color',
			array(
				'label'     => __( 'Text Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-meta__item' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-meta__item a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'link_color_hover',
			array(
				'label'     => __( 'Link Hover Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-meta__item a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon Colour', 'elementor-addon' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-meta__icon' => 'color: {{VALUE}}; fill: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'     => __( 'Icon Size', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 8, 'max' => 48 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-meta__icon' => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .imagint-post-meta__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'     => __( 'Space Between Items', 'elementor-addon' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors' => array(
					'{{WRAPPER}} .imagint-post-meta' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'separator',
			array(
				'label'       => __( 'Separator', 'elementor-addon' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '•',
				'description' => __( 'Shown between items when they are in a row.', 'elementor-addon' ),
				'selectors'   => array(
					'{{WRAPPER}} .imagint-post-meta.is-inline .imagint-post-meta__item:not(:last-child)::after' => 'content: "{{VALUE}}"; margin-inline-start: 0.75em; opacity: .6;',
				),
			)
		);

		$this->end_controls_section();
	}

	/** Number of words in the post content (shortcodes and HTML tags left out). */
	private function count_words( $post ) {
		$text = wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
		$text = trim( $text );
		if ( '' === $text ) {
			return 0;
		}
		if ( function_exists( 'wp_word_count' ) ) {
			return (int) wp_word_count( $text, 'words' );
		}
		$parts = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $parts ) ? count( $parts ) : 0;
	}

	/** One item as safe HTML, or '' when there is nothing to show. */
	private function item_html( array $item, $post ) {
		$type   = isset( $item['type'] ) ? $item['type'] : 'date';
		$linked = isset( $item['linked'] ) && 'yes' === $item['linked'];
		$html   = '';

		switch ( $type ) {
			case 'author':
				$author_id = (int) $post->post_author;
				$name      = get_the_author_meta( 'display_name', $author_id );
				if ( '' === (string) $name ) {
					return '';
				}
				$html = esc_html( $name );
				if ( $linked ) {
					$html = '<a href="' . esc_url( get_author_posts_url( $author_id ) ) . '">' . $html . '</a>';
				}
				break;

			case 'date':
			case 'modified':
				$format = ! empty( $item['date_format'] ) ? $item['date_format'] : get_option( 'date_format' );
				$text   = 'modified' === $type ? get_the_modified_date( $format, $post ) : get_the_date( $format, $post );
				$iso    = 'modified' === $type ? get_the_modified_date( 'c', $post ) : get_the_date( 'c', $post );
				if ( ! $text ) {
					return '';
				}
				$html = '<time datetime="' . esc_attr( $iso ) . '">' . esc_html( $text ) . '</time>';
				if ( $linked && 'date' === $type ) {
					$html = '<a href="' . esc_url( get_day_link( get_the_date( 'Y', $post ), get_the_date( 'm', $post ), get_the_date( 'd', $post ) ) ) . '">' . $html . '</a>';
				}
				break;

			case 'time':
				$format = ! empty( $item['time_format'] ) ? $item['time_format'] : get_option( 'time_format' );
				$html   = '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_time( $format, $post ) ) . '</time>';
				break;

			case 'reading_time':
				$wpm   = isset( $item['reading_wpm'] ) ? (int) $item['reading_wpm'] : 200;
				$wpm   = $wpm >= 50 ? $wpm : 200;
				$words = $this->count_words( $post );
				if ( $words < 1 ) {
					return '';
				}
				$minutes = max( 1, (int) ceil( $words / $wpm ) );
				$format  = ! empty( $item['reading_format'] ) ? $item['reading_format'] : __( '{minutes} min read', 'elementor-addon' );
				$html    = esc_html( str_replace( '{minutes}', number_format_i18n( $minutes ), $format ) );
				break;

			case 'comments':
				$count = (int) get_comments_number( $post );
				if ( 0 === $count ) {
					$text = isset( $item['comments_none'] ) ? $item['comments_none'] : '';
					if ( '' === $text ) {
						return '';
					}
				} else {
					/* translators: %s: number of comments */
					$text = sprintf( _n( '%s comment', '%s comments', $count, 'elementor-addon' ), number_format_i18n( $count ) );
				}
				$html = esc_html( $text );
				if ( $linked && comments_open( $post ) ) {
					$html = '<a href="' . esc_url( get_comments_link( $post ) ) . '">' . $html . '</a>';
				}
				break;

			case 'terms':
				$taxonomy = ! empty( $item['taxonomy'] ) ? sanitize_key( $item['taxonomy'] ) : 'category';
				if ( ! taxonomy_exists( $taxonomy ) || ! is_object_in_taxonomy( $post->post_type, $taxonomy ) ) {
					return '';
				}
				$terms = get_the_terms( $post, $taxonomy );
				if ( ! $terms || is_wp_error( $terms ) ) {
					return '';
				}
				$parts = array();
				foreach ( $terms as $term ) {
					$name = esc_html( $term->name );
					if ( $linked ) {
						$link = get_term_link( $term );
						if ( ! is_wp_error( $link ) ) {
							$name = '<a href="' . esc_url( $link ) . '" rel="tag">' . $name . '</a>';
						}
					}
					$parts[] = $name;
				}
				$html = implode( ', ', $parts );
				break;
		}

		return $html;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$post     = $this->resolve_post( $settings );

		if ( ! $post ) {
			$this->context_notice( __( 'No post to show the meta of.', 'elementor-addon' ) );
			return;
		}

		$items = ! empty( $settings['items'] ) ? $settings['items'] : array();
		$out   = '';

		foreach ( $items as $item ) {
			$body = $this->item_html( $item, $post );
			if ( '' === $body ) {
				continue;
			}

			$icon = '';
			if ( ! empty( $item['icon']['value'] ) ) {
				ob_start();
				Icons_Manager::render_icon( $item['icon'], array( 'aria-hidden' => 'true' ) );
				$icon = '<span class="imagint-post-meta__icon">' . ob_get_clean() . '</span>';
			}

			$prefix = ! empty( $item['prefix'] ) ? '<span class="imagint-post-meta__prefix">' . esc_html( $item['prefix'] ) . '</span> ' : '';

			$out .= '<li class="imagint-post-meta__item imagint-post-meta__item--' . esc_attr( $item['type'] ) . '">' . $icon . '<span class="imagint-post-meta__text">' . $prefix . $body . '</span></li>';
		}

		if ( '' === $out ) {
			$this->context_notice( __( 'There is nothing to show for this post.', 'elementor-addon' ) );
			return;
		}

		$mode = 'stacked' === $settings['layout'] ? 'is-stacked' : 'is-inline';

		echo '<ul class="imagint-post-meta ' . esc_attr( $mode ) . '">' . $out . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped above.
	}
}
